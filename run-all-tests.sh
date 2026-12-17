#!/bin/bash
# Run all standalone PHP tests across all plugins
# Usage: ./run-all-tests.sh

set -e

SCRIPT_DIR="$(cd "$(dirname "$0")" && pwd)"
TOTAL_PASS=0
TOTAL_FAIL=0
FAILED_FILES=()

run_test() {
    local file="$1"
    local rel="${file#$SCRIPT_DIR/}"

    # List mode: print the registry and run nothing. run-coverage.sh sources
    # this script to learn which suites exist, so the two cannot drift apart.
    if [ -n "${SPAT_LIST_TESTS:-}" ]; then
        echo "$file"
        return 0
    fi
    echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━"
    echo "Running: $rel"
    echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━"
    
    if php "$file"; then
        TOTAL_PASS=$((TOTAL_PASS + 1))
    else
        TOTAL_FAIL=$((TOTAL_FAIL + 1))
        FAILED_FILES+=("$rel")
    fi
    echo ""
}

# Plain-node test for a front-end script. Not part of the PHP registry, so
# list mode (run-coverage.sh) skips it; skipped with a notice if node is absent.
run_node_test() {
    local file="$1"
    local rel="${file#$SCRIPT_DIR/}"

    if [[ -n "${SPAT_LIST_TESTS:-}" ]]; then
        return 0
    fi
    echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━"
    echo "Running: $rel"
    echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━"

    if ! command -v node >/dev/null 2>&1; then
        echo "SKIP: node not installed"
        echo ""
        return 0
    fi
    if node "$file"; then
        TOTAL_PASS=$((TOTAL_PASS + 1))
    else
        TOTAL_FAIL=$((TOTAL_FAIL + 1))
        FAILED_FILES+=("$rel")
    fi
    echo ""
}

# Discover and run all standalone test files
run_test "$SCRIPT_DIR/tests/test-release-guard.php"
run_test "$SCRIPT_DIR/sportspress-admin-tools/tests/test-lock.php"
run_test "$SCRIPT_DIR/sportspress-admin-tools/tests/test-database.php"
run_test "$SCRIPT_DIR/sportspress-admin-tools/tests/test-health-dashboard.php"
run_test "$SCRIPT_DIR/sportspress-admin-tools/tests/test-season-helper.php"
run_test "$SCRIPT_DIR/sportspress-admin-tools/tests/test-player-helper.php"
run_test "$SCRIPT_DIR/sportspress-admin-tools/tests/test-updater.php"
run_test "$SCRIPT_DIR/sportspress-admin-tools/tests/test-manifest-builder.php"
run_test "$SCRIPT_DIR/sportspress-admin-tools/tests/test-admin-bar-node.php"
run_test "$SCRIPT_DIR/sportspress-admin-tools/tests/test-notifications-matched.php"
run_test "$SCRIPT_DIR/sportspress-admin-tools/tests/test-orphaned-freescout-cron.php"
run_test "$SCRIPT_DIR/sportspress-admin-tools/tests/test-uninstall-opt-in.php"
run_test "$SCRIPT_DIR/sportspress-etransfer-automation/tests/test-name-matcher.php"
run_test "$SCRIPT_DIR/sportspress-etransfer-automation/tests/test-etransfer-automation.php"
run_test "$SCRIPT_DIR/sportspress-etransfer-automation/tests/test-webhook-routing.php"
run_test "$SCRIPT_DIR/sportspress-etransfer-automation/tests/test-freescout-integration.php"
run_test "$SCRIPT_DIR/sportspress-etransfer-automation/tests/test-freescout-hooks.php"
run_test "$SCRIPT_DIR/sportspress-player-registration/tests/test-registration-logic.php"
run_test "$SCRIPT_DIR/sportspress-player-registration/tests/test-freescout-hooks.php"
run_test "$SCRIPT_DIR/sportspress-player-registration/tests/test-freescout-rerun.php"
run_test "$SCRIPT_DIR/sportspress-player-registration/tests/test-player-matching.php"
run_test "$SCRIPT_DIR/sportspress-player-registration/tests/test-cli-audit.php"
run_test "$SCRIPT_DIR/sportspress-player-registration/tests/test-prorated-pricing.php"
run_test "$SCRIPT_DIR/sportspress-player-registration/tests/test-prorated-pricing-admin.php"
run_test "$SCRIPT_DIR/sportspress-player-registration/tests/test-waitlist-not-registration.php"
run_test "$SCRIPT_DIR/sportspress-player-registration/tests/test-processed-marker.php"
run_test "$SCRIPT_DIR/sportspress-player-tools/tests/test-batch-list-creator.php"
run_test "$SCRIPT_DIR/sportspress-player-tools/tests/test-player-skill-level.php"
run_test "$SCRIPT_DIR/sportspress-player-tools/tests/test-email-sync.php"
run_test "$SCRIPT_DIR/sportspress-player-tools/tests/test-profile-picture-resolution.php"
run_test "$SCRIPT_DIR/sportspress-player-tools/tests/test-check-duplicate-player-name.php"
run_test "$SCRIPT_DIR/sportspress-player-tools/tests/test-duplicate-name-enqueue.php"
run_test "$SCRIPT_DIR/sportspress-player-tools/tests/test-captain-badge.php"
run_test "$SCRIPT_DIR/sportspress-player-tools/tests/test-captain-carryover.php"
run_test "$SCRIPT_DIR/sportspress-player-tools/tests/test-freescout-provider.php"
run_test "$SCRIPT_DIR/sportspress-player-tools/tests/test-freescout-player-actions.php"
run_test "$SCRIPT_DIR/sportspress-player-registration/tests/test-freescout-provider.php"
run_test "$SCRIPT_DIR/sportspress-schedule-generator/tests/test-matchup-generator.php"
run_test "$SCRIPT_DIR/sportspress-schedule-generator/tests/test-exporters.php"
run_test "$SCRIPT_DIR/sportspress-schedule-generator/tests/test-xlsx-export-dates-and-weeks.php"
run_test "$SCRIPT_DIR/sportspress-schedule-generator/tests/test-constraints.php"
run_test "$SCRIPT_DIR/sportspress-schedule-generator/tests/test-validate-cache-backtracking.php"
run_test "$SCRIPT_DIR/sportspress-schedule-generator/tests/test-engine-correctness.php"
run_test "$SCRIPT_DIR/sportspress-schedule-generator/tests/test-export-and-safety.php"
run_test "$SCRIPT_DIR/sportspress-schedule-generator/tests/test-venue-slot-grid.php"
run_test "$SCRIPT_DIR/sportspress-schedule-generator/tests/test-venue-load-balance.php"
run_test "$SCRIPT_DIR/sportspress-schedule-generator/tests/test-zero-slack-allocation.php"
run_test "$SCRIPT_DIR/sportspress-schedule-generator/tests/test-night-and-day-helpers.php"
run_test "$SCRIPT_DIR/sportspress-schedule-generator/tests/test-schedule-helper-slots-on-date.php"
run_test "$SCRIPT_DIR/sportspress-schedule-generator/tests/test-day-balance.php"
run_test "$SCRIPT_DIR/sportspress-schedule-generator/tests/test-distribution-constraint-weighted.php"
run_test "$SCRIPT_DIR/sportspress-schedule-generator/tests/test-division-grouping-weighted.php"
run_test "$SCRIPT_DIR/sportspress-schedule-generator/tests/test-season-pacing.php"
run_test "$SCRIPT_DIR/sportspress-schedule-generator/tests/test-team-name-resolution.php"
run_test "$SCRIPT_DIR/sportspress-schedule-generator/tests/test-team-name-resolution-noop.php"
run_test "$SCRIPT_DIR/sportspress-schedule-generator/tests/test-home-away-preferences-validation.php"
run_test "$SCRIPT_DIR/sportspress-schedule-generator/tests/test-venue-row-rendering.php"
run_test "$SCRIPT_DIR/sportspress-schedule-generator/tests/test-placeholder-team-parity-rounding.php"
run_test "$SCRIPT_DIR/sportspress-schedule-generator/tests/test-day-weights-idempotent-sanitize.php"
run_test "$SCRIPT_DIR/sportspress-schedule-generator/tests/test-schedule-preview-time-column.php"
run_test "$SCRIPT_DIR/sportspress-schedule-generator/tests/test-config-name-and-id.php"
run_test "$SCRIPT_DIR/sportspress-schedule-generator/tests/test-admin-config-id-resolution.php"
run_test "$SCRIPT_DIR/sportspress-schedule-generator/tests/test-admin-weight-sliders.php"
run_test "$SCRIPT_DIR/sportspress-schedule-generator/tests/test-create-postseason-config-ajax.php"
run_test "$SCRIPT_DIR/sportspress-schedule-generator/tests/test-venue-date-overrides.php"
run_test "$SCRIPT_DIR/sportspress-schedule-generator/tests/test-placeholder-team-import.php"
run_test "$SCRIPT_DIR/sportspress-schedule-generator/tests/test-placeholder-team-idempotency.php"
run_test "$SCRIPT_DIR/sportspress-schedule-generator/tests/test-postseason-pairing.php"
run_test "$SCRIPT_DIR/sportspress-schedule-generator/tests/test-postseason-config.php"
run_test "$SCRIPT_DIR/sportspress-schedule-generator/tests/test-align-postseason-lock-contention.php"
run_test "$SCRIPT_DIR/sportspress-schedule-generator/tests/test-postseason-seed-resolver.php"
run_test "$SCRIPT_DIR/sportspress-schedule-generator/tests/test-postseason-bracket-detector.php"
run_test "$SCRIPT_DIR/sportspress-schedule-generator/tests/test-postseason-matchup-builder.php"
run_test "$SCRIPT_DIR/sportspress-schedule-generator/tests/test-schedule-engine-postseason-matchups.php"
run_test "$SCRIPT_DIR/sportspress-schedule-generator/tests/test-postseason-day-constraints.php"
run_test "$SCRIPT_DIR/sportspress-schedule-generator/tests/test-postseason-week-constraint.php"
run_test "$SCRIPT_DIR/sportspress-schedule-generator/tests/test-rest-api-postseason.php"
run_test "$SCRIPT_DIR/sportspress-schedule-generator/tests/test-overlap-avoid-same-day-bonus.php"
run_test "$SCRIPT_DIR/sportspress-schedule-generator/tests/test-slot-allocator-weighted-constants.php"
run_test "$SCRIPT_DIR/sportspress-schedule-generator/tests/test-incomplete-week-detection.php"
run_test "$SCRIPT_DIR/sportspress-schedule-generator/tests/test-no-same-week-doubleheader.php"
run_test "$SCRIPT_DIR/sportspress-schedule-generator/tests/test-schedule-draft-store.php"
run_test "$SCRIPT_DIR/sportspress-schedule-generator/tests/test-schedule-draft-integration.php"
run_test "$SCRIPT_DIR/sportspress-schedule-generator/tests/test-rest-api-draft-store.php"
run_test "$SCRIPT_DIR/sportspress-schedule-generator/tests/test-statistics-calculator-balance.php"
run_test "$SCRIPT_DIR/sportspress-schedule-generator/tests/test-inter-division-string-teams.php"
run_test "$SCRIPT_DIR/sportspress-schedule-generator/tests/test-inter-division-sizing.php"
run_test "$SCRIPT_DIR/sportspress-schedule-generator/tests/test-inter-division-multi-pair-balance.php"
run_test "$SCRIPT_DIR/sportspress-schedule-generator/tests/test-configuration-manager-find.php"
run_test "$SCRIPT_DIR/sportspress-schedule-generator/tests/test-format-derived-demand.php"
run_test "$SCRIPT_DIR/sportspress-schedule-generator/tests/test-week-plan-spread.php"
run_test "$SCRIPT_DIR/sportspress-schedule-generator/tests/test-greedy-candidate-dates.php"
run_test "$SCRIPT_DIR/sportspress-schedule-generator/tests/test-custom-opponent-variety.php"
run_test "$SCRIPT_DIR/sportspress-schedule-generator/tests/test-time-window-minutes.php"
run_test "$SCRIPT_DIR/sportspress-schedule-generator/tests/test-backend-settings-sanitize.php"
run_test "$SCRIPT_DIR/sportspress-schedule-generator/tests/test-upgrader.php"
run_test "$SCRIPT_DIR/sportspress-schedule-generator/tests/test-sportspress-importer.php"
run_test "$SCRIPT_DIR/sportspress-events-manager/tests/test-events-import.php"
run_test "$SCRIPT_DIR/sportspress-events-manager/tests/test-notifications.php"
run_test "$SCRIPT_DIR/sportspress-events-manager/tests/test-rollover-teams.php"
run_test "$SCRIPT_DIR/sportspress-events-manager/tests/test-naming.php"
run_test "$SCRIPT_DIR/sportspress-events-manager/tests/test-standings-pages.php"
run_test "$SCRIPT_DIR/sportspress-events-manager/tests/test-schedule-args.php"
run_test "$SCRIPT_DIR/sportspress-events-manager/tests/test-dynamic-schedule-render.php"
run_test "$SCRIPT_DIR/sportspress-events-manager/tests/test-dynamic-schedule-ajax.php"
run_test "$SCRIPT_DIR/sportspress-events-manager/tests/test-schedule-template.php"
run_test "$SCRIPT_DIR/sportspress-events-manager/tests/test-dynamic-standings-cache.php"
run_test "$SCRIPT_DIR/sportspress-league-manager/tests/test-league-manager.php"
run_test "$SCRIPT_DIR/sportspress-league-manager/tests/test-sportspress-data-default-season.php"
run_test "$SCRIPT_DIR/sportspress-league-manager/tests/test-rest-api.php"
run_test "$SCRIPT_DIR/sportspress-league-manager/tests/test-leaders.php"
run_test "$SCRIPT_DIR/sportspress-league-manager/tests/test-team-ages.php"
run_test "$SCRIPT_DIR/sportspress-league-manager/tests/test-player-birthdates.php"
run_test "$SCRIPT_DIR/sportspress-league-manager/tests/test-player-stats-aggregator.php"
run_test "$SCRIPT_DIR/sportspress-league-manager/tests/test-penalty-watch.php"
run_test "$SCRIPT_DIR/sportspress-league-manager/tests/test-discipline-consequence.php"
run_test "$SCRIPT_DIR/sportspress-league-manager/tests/test-discipline-notice-selection.php"
run_test "$SCRIPT_DIR/sportspress-league-manager/tests/test-discipline-notice-predicate.php"
run_test "$SCRIPT_DIR/sportspress-league-manager/tests/test-discipline-notice-recipients.php"
run_test "$SCRIPT_DIR/sportspress-league-manager/tests/test-discipline-notice-body.php"
run_test "$SCRIPT_DIR/sportspress-league-manager/tests/test-discipline-notice-mode.php"
run_test "$SCRIPT_DIR/sportspress-league-manager/tests/test-discipline-infractions.php"
run_test "$SCRIPT_DIR/sportspress-league-manager/tests/test-discipline-suspension.php"
run_test "$SCRIPT_DIR/sportspress-league-manager/tests/test-discipline-suspension-body.php"
run_test "$SCRIPT_DIR/sportspress-league-manager/tests/test-discipline-eligibility.php"
run_test "$SCRIPT_DIR/sportspress-league-manager/tests/test-discipline-notice-scope.php"
run_test "$SCRIPT_DIR/sportspress-league-manager/tests/test-discipline-notice-rest-replaced.php"
run_test "$SCRIPT_DIR/sportspress-league-manager/tests/test-discipline-suspension-context.php"
run_test "$SCRIPT_DIR/sportspress-league-manager/tests/test-discipline-suspension-rest.php"
run_test "$SCRIPT_DIR/sportspress-league-manager/tests/test-discipline-notice-privacy.php"
run_test "$SCRIPT_DIR/sportspress-league-manager/tests/test-discipline-incident-games.php"
run_test "$SCRIPT_DIR/sportspress-league-manager/tests/test-discipline-notice-labels.php"
run_test "$SCRIPT_DIR/sportspress-league-manager/tests/test-discipline-infraction-rest.php"
run_test "$SCRIPT_DIR/sportspress-league-manager/tests/test-discipline-digest-reminders.php"
run_test "$SCRIPT_DIR/sportspress-league-manager/tests/test-leaders-rest-payload.php"
run_test "$SCRIPT_DIR/sportspress-league-manager/tests/test-rest-callback-arity.php"
run_test "$SCRIPT_DIR/sportspress-league-manager/tests/test-admin-settings-labels.php"
run_test "$SCRIPT_DIR/sportspress-league-manager/tests/test-discipline-infraction-admin.php"
run_test "$SCRIPT_DIR/sportspress-league-manager/tests/test-discipline-player-metabox.php"
run_test "$SCRIPT_DIR/sportspress-league-manager/tests/test-league-table-rows.php"
run_test "$SCRIPT_DIR/sportspress-league-manager/tests/test-season-audit.php"
run_test "$SCRIPT_DIR/sportspress-league-manager/tests/test-waitlist-time.php"
run_test "$SCRIPT_DIR/sportspress-league-manager/tests/test-waitlist-matcher.php"
run_test "$SCRIPT_DIR/sportspress-league-manager/tests/test-waitlist-lifecycle.php"
run_test "$SCRIPT_DIR/sportspress-league-manager/tests/test-waitlist-claim.php"
run_test "$SCRIPT_DIR/sportspress-league-manager/tests/test-waitlist-tieback.php"
run_test "$SCRIPT_DIR/sportspress-league-manager/tests/test-waitlist-gate.php"
run_test "$SCRIPT_DIR/sportspress-league-manager/tests/test-waitlist-find-active-for-email.php"
run_test "$SCRIPT_DIR/sportspress-league-manager/tests/test-waitlist-customer-status-rest.php"
run_test "$SCRIPT_DIR/sportspress-league-manager/tests/test-waitlist-notify.php"
run_test "$SCRIPT_DIR/sportspress-league-manager/tests/test-freescout-hooks.php"
run_test "$SCRIPT_DIR/sportspress-league-manager/tests/test-freescout-waitlist.php"
run_test "$SCRIPT_DIR/sportspress-league-manager/tests/test-waitlist-order-completion.php"
run_test "$SCRIPT_DIR/sportspress-league-manager/tests/test-waitlist-orders-admin.php"
run_test "$SCRIPT_DIR/sportspress-league-manager/tests/test-dashboard-nav.php"
run_test "$SCRIPT_DIR/sportspress-league-manager/tests/test-admin-freescout-secret-sanitize.php"
run_test "$SCRIPT_DIR/sportspress-league-manager/tests/test-admin-waitlist-notify-sanitize.php"
run_test "$SCRIPT_DIR/sportspress-league-manager/tests/test-admin-bar-node.php"
run_test "$SCRIPT_DIR/sportspress-league-manager/tests/test-dashboard-page.php"
run_test "$SCRIPT_DIR/sportspress-league-manager/tests/test-standings.php"
run_test "$SCRIPT_DIR/sportspress-score-sheets/tests/test-consistency-checker.php"
run_test "$SCRIPT_DIR/sportspress-score-sheets/tests/test-sportspress-writer.php"
run_test "$SCRIPT_DIR/sportspress-score-sheets/tests/test-recognition-providers.php"
run_test "$SCRIPT_DIR/sportspress-score-sheets/tests/test-roster-matcher.php"
run_test "$SCRIPT_DIR/sportspress-score-sheets/tests/test-budget.php"
run_test "$SCRIPT_DIR/sportspress-score-sheets/tests/test-settings-secrets.php"
run_test "$SCRIPT_DIR/sportspress-score-sheets/tests/test-cf-access.php"
run_test "$SCRIPT_DIR/sportspress-score-sheets/tests/test-provider-diagnostics.php"
run_test "$SCRIPT_DIR/sportspress-score-sheets/tests/test-sheet-lifecycle.php"
run_test "$SCRIPT_DIR/sportspress-score-sheets/tests/test-rest-ingest.php"
run_test "$SCRIPT_DIR/sportspress-score-sheets/tests/test-ingest-retry-failed.php"
run_test "$SCRIPT_DIR/sportspress-score-sheets/tests/test-dashboard-rest.php"
run_test "$SCRIPT_DIR/sportspress-player-app/tests/test-schema.php"
run_test "$SCRIPT_DIR/sportspress-player-app/tests/test-event-presenter.php"
run_test "$SCRIPT_DIR/sportspress-player-app/tests/test-roster-reader.php"
run_test "$SCRIPT_DIR/sportspress-player-app/tests/test-availability.php"
run_test "$SCRIPT_DIR/sportspress-player-app/tests/test-changes.php"
run_test "$SCRIPT_DIR/sportspress-player-app/tests/test-ical.php"
run_test "$SCRIPT_DIR/sportspress-player-app/tests/test-spares.php"
run_test "$SCRIPT_DIR/sportspress-player-app/tests/test-access.php"
run_test "$SCRIPT_DIR/sportspress-player-app/tests/test-game-log.php"
run_test "$SCRIPT_DIR/sportspress-player-app/tests/test-game-log-store.php"
run_test "$SCRIPT_DIR/sportspress-player-app/tests/test-result-writer.php"
run_test "$SCRIPT_DIR/sportspress-player-app/tests/test-rest.php"
run_test "$SCRIPT_DIR/sportspress-player-app/tests/test-live-rest.php"
run_test "$SCRIPT_DIR/sportspress-player-app/tests/test-app-shell.php"
run_test "$SCRIPT_DIR/sportspress-player-app/tests/test-plugin.php"
run_test "$SCRIPT_DIR/sportspress-freescout-bridge/tests/test-plugin.php"
run_test "$SCRIPT_DIR/sportspress-freescout-bridge/tests/test-settings-tab.php"
run_test "$SCRIPT_DIR/sportspress-freescout-bridge/tests/test-signed-request.php"
run_test "$SCRIPT_DIR/sportspress-freescout-bridge/tests/test-rest.php"
run_test "$SCRIPT_DIR/sportspress-freescout-bridge/tests/test-actions.php"
run_test "$SCRIPT_DIR/sportspress-freescout-bridge/tests/test-admin-secret-sanitize.php"
run_test "$SCRIPT_DIR/sportspress-freescout-bridge/tests/test-events.php"
run_test "$SCRIPT_DIR/sportspress-freescout-bridge/tests/test-cron-cleanup.php"
run_test "$SCRIPT_DIR/sportspress-freescout-bridge/tests/test-uninstall.php"
run_node_test "$SCRIPT_DIR/sportspress-events-manager/tests/dynamic-schedule-logic.test.js"

# Nothing to summarise when the run was only a registry dump.
if [ -n "${SPAT_LIST_TESTS:-}" ]; then
    exit 0
fi

echo "════════════════════════════════════════"
echo "  ALL TESTS SUMMARY"

echo "════════════════════════════════════════"
echo "  Test suites passed: $TOTAL_PASS"
echo "  Test suites failed: $TOTAL_FAIL"

if [ ${#FAILED_FILES[@]} -gt 0 ]; then
    echo ""
    echo "  Failed suites:"
    for f in "${FAILED_FILES[@]}"; do
        echo "    ✗ $f"
    done
    echo ""
    exit 1
else
    echo ""
    echo "  ✓ All test suites passed!"
    echo ""
    exit 0
fi
