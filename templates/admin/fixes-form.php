<?php
/**
 * Fix toggles form (used by Accessibility Fixes and Settings > Fixes).
 *
 * @package AssistPress\AssistAccessibility
 *
 * @var array $view fixes, settings, risk_labels.
 */

use AssistPress\AssistAccessibility\Settings\SettingsRegistry;
use AssistPress\AssistAccessibility\Support\Options;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$assist_accessibility_name = Options::OPTION_KEY;
?>
<form method="post" action="<?php echo esc_url( admin_url( 'options.php' ) ); ?>" class="assist-a11y-fixes-form">
	<?php settings_fields( SettingsRegistry::GROUP ); ?>
	<input type="hidden" name="<?php echo esc_attr( $assist_accessibility_name ); ?>[_section]" value="fixes">

	<?php foreach ( $view['fixes'] as $assist_accessibility_id => $assist_accessibility_fix ) : ?>
		<?php
		$assist_accessibility_field = 'assist-a11y-fix-' . $assist_accessibility_id;
		$assist_accessibility_risk  = $assist_accessibility_fix->get_risk_level();
		$assist_accessibility_avail = \AssistPress\AssistAccessibility\Fixes\FixRegistry::is_available( $assist_accessibility_fix );
		$assist_accessibility_descs = $assist_accessibility_field . '-desc' . ( $assist_accessibility_avail ? '' : ' ' . $assist_accessibility_field . '-unavailable' );
		?>
		<div class="assist-a11y-fix">
			<p class="assist-a11y-fix__toggle">
				<input type="checkbox" id="<?php echo esc_attr( $assist_accessibility_field ); ?>" name="<?php echo esc_attr( $assist_accessibility_name ); ?>[fixes][<?php echo esc_attr( $assist_accessibility_id ); ?>]" value="1" aria-describedby="<?php echo esc_attr( $assist_accessibility_descs ); ?>" <?php checked( $assist_accessibility_avail && ! empty( $view['settings']['fixes'][ $assist_accessibility_id ] ) ); ?> <?php disabled( ! $assist_accessibility_avail ); ?>>
				<label for="<?php echo esc_attr( $assist_accessibility_field ); ?>"><strong><?php echo esc_html( $assist_accessibility_fix->get_title() ); ?></strong></label>
				<span class="assist-a11y-risk assist-a11y-risk--<?php echo esc_attr( $assist_accessibility_risk ); ?>">
					<?php echo esc_html( isset( $view['risk_labels'][ $assist_accessibility_risk ] ) ? $view['risk_labels'][ $assist_accessibility_risk ] : $assist_accessibility_risk ); ?>
				</span>
				<?php if ( $assist_accessibility_fix->is_enabled_by_default() ) : ?>
					<span class="assist-a11y-muted"><?php esc_html_e( '(on by default)', 'assist-accessibility' ); ?></span>
				<?php endif; ?>
			</p>
			<?php if ( ! $assist_accessibility_avail ) : ?>
				<p id="<?php echo esc_attr( $assist_accessibility_field . '-unavailable' ); ?>"><strong><?php esc_html_e( 'Not available on this site:', 'assist-accessibility' ); ?></strong> <?php echo esc_html( $assist_accessibility_fix->get_unavailable_reason() ); ?></p>
			<?php endif; ?>
			<p id="<?php echo esc_attr( $assist_accessibility_field . '-desc' ); ?>"><?php echo esc_html( $assist_accessibility_fix->get_description() ); ?></p>
			<details>
				<summary><?php esc_html_e( 'What exactly changes', 'assist-accessibility' ); ?></summary>
				<p><?php echo esc_html( $assist_accessibility_fix->get_details() ); ?></p>
			</details>
		</div>
	<?php endforeach; ?>

	<h2><?php esc_html_e( 'Fix options', 'assist-accessibility' ); ?></h2>
	<table class="form-table" role="presentation">
		<tr>
			<th scope="row"><label for="assist-a11y-skip-target"><?php esc_html_e( 'Skip link target ID', 'assist-accessibility' ); ?></label></th>
			<td>
				<input type="text" class="regular-text code" id="assist-a11y-skip-target" name="<?php echo esc_attr( $assist_accessibility_name ); ?>[skip_link_target]" value="<?php echo esc_attr( $view['settings']['skip_link_target'] ); ?>" aria-describedby="assist-a11y-skip-target-desc">
				<p class="description" id="assist-a11y-skip-target-desc"><?php esc_html_e( 'The id of your theme\'s main content element, without "#". Leave empty to use the first <main> element or a common id such as "content" or "main".', 'assist-accessibility' ); ?></p>
			</td>
		</tr>
		<tr>
			<th scope="row"><label for="assist-a11y-focus-color"><?php esc_html_e( 'Focus outline colour', 'assist-accessibility' ); ?></label></th>
			<td>
				<input type="text" class="small-text code" id="assist-a11y-focus-color" name="<?php echo esc_attr( $assist_accessibility_name ); ?>[focus_outline_color]" value="<?php echo esc_attr( $view['settings']['focus_outline_color'] ); ?>" pattern="#([0-9a-fA-F]{3}){1,2}" aria-describedby="assist-a11y-focus-color-desc">
				<p class="description" id="assist-a11y-focus-color-desc"><?php esc_html_e( 'Hex colour such as #4F46E5. It needs at least 3:1 contrast against the backgrounds it appears on (check with the Contrast Checker).', 'assist-accessibility' ); ?></p>
			</td>
		</tr>
	</table>

	<?php submit_button( __( 'Save fixes', 'assist-accessibility' ), 'primary', 'submit', true, array( 'id' => 'assist-a11y-fixes-submit' ) ); ?>
</form>
