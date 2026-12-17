<?php
/**
 * Admin tab for the prorated late-registration game-night calendar
 *
 * Lets an admin enter, per season code, the first and last regular-season game
 * nights and any skipped (holiday) nights, and previews what each season is
 * currently priced from. Loaded only while the prorated_late_registration
 * module is enabled.
 *
 * @author Cody (lusky3)
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class SPPR_Prorated_Pricing_Admin {

	const GROUP = 'sppr_proration_settings';

	/** Blank rows offered below the saved ones. */
	const BLANK_ROWS = 2;

	/** @var SPPR_Prorated_Pricing */
	private $pricing;

	/**
	 * @param SPPR_Prorated_Pricing $pricing Pricing engine, for the live preview.
	 */
	public function __construct( SPPR_Prorated_Pricing $pricing ) {
		$this->pricing = $pricing;
		add_action( 'spat_admin_init_settings', array( $this, 'register_settings' ) );
		add_action( 'spat_admin_page_tabs', array( $this, 'add_admin_tab' ) );
		add_action( 'spat_admin_page_content', array( $this, 'add_admin_content' ) );
	}

	public function register_settings() {
		register_setting(
			self::GROUP,
			SPPR_Proration_Calendar::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( 'SPPR_Proration_Calendar', 'sanitize' ),
				'default'           => array(),
			)
		);
	}

	public function add_admin_tab() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		echo '<a href="#late-registration-pricing" class="nav-tab">' . esc_html__( 'Late Registration Pricing', 'sportspress-player-registration' ) . '</a>';
	}

	public function add_admin_content() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		echo '<div id="late-registration-pricing" class="tab-content" style="display:none;">';
		$this->render_form();
		$this->render_preview();
		echo '</div>';
	}

	private function render_form() {
		$rows = get_option( SPPR_Proration_Calendar::OPTION, array() );
		$rows = is_array( $rows ) ? $rows : array();
		?>
		<p><?php esc_html_e( 'A simple product tagged "Late Registration" is priced at its regular price multiplied by the share of game nights still to come. Enter each season\'s game nights here and the price counts down from them automatically; once the SportsPress schedule covers the last game night, the schedule takes over.', 'sportspress-player-registration' ); ?></p>
		<form action="options.php" method="post">
			<input type="hidden" name="current_tab" value="late-registration-pricing">
			<?php settings_fields( self::GROUP ); ?>
			<table class="widefat striped" style="max-width:900px;">
				<thead><tr>
					<th><?php esc_html_e( 'Season code', 'sportspress-player-registration' ); ?></th>
					<th><?php esc_html_e( 'First game night', 'sportspress-player-registration' ); ?></th>
					<th><?php esc_html_e( 'Last game night', 'sportspress-player-registration' ); ?></th>
					<th><?php esc_html_e( 'Skipped nights (one per line, YYYY-MM-DD)', 'sportspress-player-registration' ); ?></th>
				</tr></thead>
				<tbody>
				<?php
				$index = 0;
				foreach ( $rows as $code => $row ) {
					$this->render_row( $index++, (string) $code, (array) $row );
				}
				for ( $i = 0; $i < self::BLANK_ROWS; $i++ ) {
					$this->render_row( $index++, '', array() );
				}
				?>
				</tbody>
			</table>
			<p class="description"><?php esc_html_e( 'Season codes look like W2026-27 or S2027. Game nights repeat weekly from the first to the last night; a skipped night must fall on that weekly pattern. Clear a row\'s season code to remove it.', 'sportspress-player-registration' ); ?></p>
			<?php submit_button(); ?>
		</form>
		<?php
	}

	/**
	 * @param int    $index Row index, used in the field names.
	 * @param string $code  Season code ('' for a blank row).
	 * @param array  $row   Stored calendar for the season.
	 */
	private function render_row( $index, $code, array $row ) {
		$name = SPPR_Proration_Calendar::OPTION . '[' . (int) $index . ']';
		$id   = 'sppr_cal_' . (int) $index;
		$skip = isset( $row['skip'] ) && is_array( $row['skip'] ) ? implode( "\n", $row['skip'] ) : '';
		?>
		<tr>
			<td><?php if ( '' !== $code ) : ?>
				<input type="hidden" name="<?php echo esc_attr( $name ); ?>[original]" value="<?php echo esc_attr( $code ); ?>" />
				<?php endif; ?>
				<label class="screen-reader-text" for="<?php echo esc_attr( $id ); ?>_season"><?php echo esc_html( sprintf( /* translators: %d: row number */ __( 'Season code, row %d', 'sportspress-player-registration' ), $index + 1 ) ); ?></label>
				<input type="text" id="<?php echo esc_attr( $id ); ?>_season" name="<?php echo esc_attr( $name ); ?>[season]" value="<?php echo esc_attr( $code ); ?>" size="10" placeholder="W2026-27" /></td>
			<td><label class="screen-reader-text" for="<?php echo esc_attr( $id ); ?>_first"><?php echo esc_html( sprintf( /* translators: %d: row number */ __( 'First game night, row %d', 'sportspress-player-registration' ), $index + 1 ) ); ?></label>
				<input type="date" id="<?php echo esc_attr( $id ); ?>_first" name="<?php echo esc_attr( $name ); ?>[first]" value="<?php echo esc_attr( $row['first'] ?? '' ); ?>" /></td>
			<td><label class="screen-reader-text" for="<?php echo esc_attr( $id ); ?>_last"><?php echo esc_html( sprintf( /* translators: %d: row number */ __( 'Last game night, row %d', 'sportspress-player-registration' ), $index + 1 ) ); ?></label>
				<input type="date" id="<?php echo esc_attr( $id ); ?>_last" name="<?php echo esc_attr( $name ); ?>[last]" value="<?php echo esc_attr( $row['last'] ?? '' ); ?>" /></td>
			<td><label class="screen-reader-text" for="<?php echo esc_attr( $id ); ?>_skip"><?php echo esc_html( sprintf( /* translators: %d: row number */ __( 'Skipped nights, row %d', 'sportspress-player-registration' ), $index + 1 ) ); ?></label>
				<textarea id="<?php echo esc_attr( $id ); ?>_skip" name="<?php echo esc_attr( $name ); ?>[skip]" rows="2" cols="14"><?php echo esc_textarea( $skip ); ?></textarea></td>
		</tr>
		<?php
	}

	private function render_preview() {
		$rows = get_option( SPPR_Proration_Calendar::OPTION, array() );
		if ( ! is_array( $rows ) || array() === $rows ) {
			return;
		}
		echo '<h3>' . esc_html__( 'Current pricing source', 'sportspress-player-registration' ) . '</h3>';
		echo '<table class="widefat striped" style="max-width:900px;"><thead><tr>';
		$labels = array(
			__( 'Season', 'sportspress-player-registration' ),
			__( 'Using', 'sportspress-player-registration' ),
			__( 'Game nights', 'sportspress-player-registration' ),
			__( 'Remaining', 'sportspress-player-registration' ),
			__( 'Price today (% of regular)', 'sportspress-player-registration' ),
		);
		foreach ( $labels as $label ) {
			echo '<th>' . esc_html( $label ) . '</th>';
		}
		echo '</tr></thead><tbody>';
		foreach ( array_keys( $rows ) as $code ) {
			$d = $this->pricing->describe_season( (string) $code );
			printf(
				'<tr><td>%s</td><td>%s</td><td>%d</td><td>%d</td><td>%s%%</td></tr>',
				esc_html( (string) $code ),
				esc_html( $d['source'] ),
				(int) $d['total'],
				(int) $d['remaining'],
				esc_html( number_format( $this->pricing->proration_for_season( (string) $code ) * 100, 1 ) )
			);
		}
		echo '</tbody></table>';
	}
}
