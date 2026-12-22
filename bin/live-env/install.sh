#!/usr/bin/env bash
set -euo pipefail

# bin/live-env/install.sh <wp-version>
#
# Installs a real WordPress + SportsPress + WooCommerce site and this
# repo's eight sportspress-* plugins into it, for the live-environment
# matrix CI job (.github/workflows/live-environment.yml). Also runnable
# by hand against any MySQL-backed host for local verification -- matching
# how scripts/release-guard.php and scripts/build-manifest.php are both CI
# steps and standalone CLI tools.
#
# Env (all optional, matching the matrix job's mysql service container):
#   WP_DB_HOST      (default 127.0.0.1)
#   WP_DB_NAME      (default wordpress)
#   WP_DB_USER      (default root)
#   WP_DB_PASSWORD  (default root)
#   WP_ROOT         (default ./wp)
#
# Usage: bin/live-env/install.sh <wp-version>
#   <wp-version>: a WordPress version string ("6.9", "7.0", "7.1"), or
#   "latest" to omit --version and let wp-cli install the newest release.

WP_VERSION="${1:?usage: install.sh <wp-version>}"
WP_ROOT="${WP_ROOT:-$(pwd)/wp}"
WP_DB_HOST="${WP_DB_HOST:-127.0.0.1}"
WP_DB_NAME="${WP_DB_NAME:-wordpress}"
WP_DB_USER="${WP_DB_USER:-root}"
WP_DB_PASSWORD="${WP_DB_PASSWORD:-root}"
REPO_ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)"

# WP-CLI 3.x runs some commands (plugin install/activate among them) in an admin
# context, where admin_init fires SportsPress's and WooCommerce's one-time
# post-activation redirects. Those exit with status 0 before the command does its
# work, so WooCommerce silently never got installed. Force the CLI context.
wp() { command wp --context=cli "$@"; }

mkdir -p "$WP_ROOT"
cd "$WP_ROOT"

echo "== core download ($WP_VERSION) =="
if [ "$WP_VERSION" = "latest" ]; then
  wp core download --allow-root
else
  wp core download --version="$WP_VERSION" --allow-root
fi

echo "== config =="
wp config create \
  --dbname="$WP_DB_NAME" --dbuser="$WP_DB_USER" --dbpass="$WP_DB_PASSWORD" --dbhost="$WP_DB_HOST" \
  --allow-root
# Without this, debug.log is never written and smoke-activation.php's
# "debug.log has no fatals" check always takes the vacuous "does not exist
# yet" branch -- the whole point of that check is to catch real fatals.
wp config set WP_DEBUG true --raw --allow-root
wp config set WP_DEBUG_LOG true --raw --allow-root

# The service container's own healthcheck gates job start, but wp-cli's first
# connection can still race the container's internal init on a cold start.
for _ in $(seq 1 30); do
  wp db check --allow-root >/dev/null 2>&1 && break
  sleep 2
done

echo "== core install =="
wp core install \
  --url="http://localhost:8080" --title="Live Environment Matrix" \
  --admin_user=admin --admin_password=admin --admin_email=admin@example.test \
  --skip-email --allow-root

echo "== pretty permalinks (a Plain-structure default install never routes"
echo "   /wp-json/... to the REST API -- SPLM_Waitlist_Offer's claim link"
echo "   depends on this) =="
wp rewrite structure '/%postname%/' --hard --allow-root
wp rewrite flush --hard --allow-root

echo "== mail: short-circuit wp_mail() (no MTA, no valid FQDN on this bare"
echo "   install -- see mu-plugin for why) =="
mkdir -p wp-content/mu-plugins
cat > wp-content/mu-plugins/live-env-mail-shim.php <<'PHP'
<?php
/**
 * The live-environment matrix installs WordPress at http://localhost:8080,
 * a single-label hostname. WordPress derives its default wp_mail() From
 * address as wordpress@<host>, which is wordpress@localhost here --
 * PHPMailer's FILTER_VALIDATE_EMAIL rejects that as invalid and wp_mail()
 * returns false before any transport is attempted. Runners also typically
 * have no MTA (sendmail/postfix) installed at all, so even a valid From
 * address wouldn't get anywhere. Short-circuit at pre_wp_mail (WP 5.7+) so
 * flows that call wp_mail() -- e.g. SPLM_Waitlist_Offer::offer() -- can be
 * verified without a real mail transport; log what would have been sent
 * for debugging.
 */
add_filter(
	'pre_wp_mail',
	static function ( $null, $atts ) {
		$to = is_array( $atts['to'] ) ? implode( ',', $atts['to'] ) : $atts['to'];
		error_log( "live-env pre_wp_mail short-circuit: to=$to subject={$atts['subject']}" );
		return true;
	},
	10,
	2
);
PHP

echo "== SportsPress + WooCommerce (wordpress.org) =="
wp plugin install sportspress --activate --allow-root
# WooCommerce raises its Requires-at-least with new releases and wp-cli then
# refuses to install it on older WordPress. Pin those cells to the newest release
# that still supports them, rather than skipping WooCommerce coverage:
# 11.0.x is the last line for 6.9, 11.3.x the last for 7.0.
case "$WP_VERSION" in
  6.9) wp plugin install woocommerce --version=11.0.0 --activate --allow-root ;;
  7.0) wp plugin install woocommerce --version=11.3.2 --activate --allow-root ;;
  *) wp plugin install woocommerce --activate --allow-root ;;
esac
# An early exit still returns 0, so set -e cannot catch it.
wp plugin is-active woocommerce --allow-root || { echo "WooCommerce is not active after install" >&2; exit 1; }

echo "== this repo's plugins, copied in (not symlinked, so build/ and every"
echo "   vendored asset comes along -- matches bulk-plugin-installer-for-wordpress) =="
for slug in sportspress-admin-tools sportspress-player-app sportspress-freescout-bridge sportspress-etransfer-automation sportspress-events-manager \
            sportspress-league-manager sportspress-player-registration sportspress-player-tools \
            sportspress-schedule-generator sportspress-score-sheets; do
  rsync -a --exclude=.git "$REPO_ROOT/$slug/" "wp-content/plugins/$slug/"
done

# Parent first, alone: every child's check_activation_requirements() does
# class_exists( 'SPAT_Plugin_Manager' ), which only resolves once the parent
# is active. Activating everything in one call races that check under
# WordPress's own undefined multi-plugin activation order.
wp plugin activate sportspress-admin-tools --allow-root
wp plugin activate \
  sportspress-player-app sportspress-freescout-bridge sportspress-etransfer-automation sportspress-events-manager sportspress-league-manager \
  sportspress-player-registration sportspress-player-tools sportspress-schedule-generator \
  sportspress-score-sheets \
  --allow-root

echo "== starting the site (wp-cli's PHP built-in server) =="
( wp server --host=127.0.0.1 --port=8080 --allow-root >/tmp/wp-server.log 2>&1 & )
for _ in $(seq 1 30); do
  curl -sf http://localhost:8080/ >/dev/null 2>&1 && break
  sleep 1
done
if ! curl -sf http://localhost:8080/ >/dev/null 2>&1; then
  echo "site did not come up; wp-server log:" >&2
  cat /tmp/wp-server.log >&2
  exit 1
fi

echo "== done: $WP_ROOT, serving at http://localhost:8080 =="
