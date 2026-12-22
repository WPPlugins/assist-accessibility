<?php
/**
 * Statement settings form (Accessibility Statement and Settings > Statement).
 *
 * @package AssistPress\AssistAccessibility
 *
 * @var array $view statement, statuses, standards, methods.
 */

use AssistPress\AssistAccessibility\Settings\SettingsRegistry;
use AssistPress\AssistAccessibility\Support\Options;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$assist_accessibility_s    = $view['statement'];
$assist_accessibility_name = Options::OPTION_KEY . '[statement]';
$assist_accessibility_val  = function ( $key ) use ( $assist_accessibility_s ) {
	return isset( $assist_accessibility_s[ $key ] ) ? $assist_accessibility_s[ $key ] : '';
};
?>
<form method="post" action="<?php echo esc_url( admin_url( 'options.php' ) ); ?>" class="assist-a11y-statement-form">
	<?php settings_fields( SettingsRegistry::GROUP ); ?>
	<input type="hidden" name="<?php echo esc_attr( Options::OPTION_KEY ); ?>[_section]" value="statement">

	<table class="form-table" role="presentation">
		<tr>
			<th scope="row"><label for="assist-a11y-st-org"><?php esc_html_e( 'Organisation name', 'assist-accessibility' ); ?></label></th>
			<td><input type="text" class="regular-text" id="assist-a11y-st-org" name="<?php echo esc_attr( $assist_accessibility_name ); ?>[organization_name]" value="<?php echo esc_attr( $assist_accessibility_val( 'organization_name' ) ); ?>" placeholder="<?php echo esc_attr( get_bloginfo( 'name' ) ); ?>" aria-describedby="assist-a11y-st-org-desc">
				<p class="description" id="assist-a11y-st-org-desc"><?php esc_html_e( 'Leave empty to use the site title.', 'assist-accessibility' ); ?></p></td>
		</tr>
		<tr>
			<th scope="row"><label for="assist-a11y-st-url"><?php esc_html_e( 'Website address', 'assist-accessibility' ); ?></label></th>
			<td><input type="url" class="regular-text code" id="assist-a11y-st-url" name="<?php echo esc_attr( $assist_accessibility_name ); ?>[website_url]" value="<?php echo esc_attr( $assist_accessibility_val( 'website_url' ) ); ?>" placeholder="<?php echo esc_attr( home_url( '/' ) ); ?>" aria-describedby="assist-a11y-st-url-desc">
				<p class="description" id="assist-a11y-st-url-desc"><?php esc_html_e( 'Leave empty to use this site\'s address.', 'assist-accessibility' ); ?></p></td>
		</tr>
		<tr>
			<th scope="row"><label for="assist-a11y-st-email"><?php esc_html_e( 'Contact email', 'assist-accessibility' ); ?></label></th>
			<td><input type="email" class="regular-text" id="assist-a11y-st-email" name="<?php echo esc_attr( $assist_accessibility_name ); ?>[contact_email]" value="<?php echo esc_attr( $assist_accessibility_val( 'contact_email' ) ); ?>" autocomplete="email"></td>
		</tr>
		<tr>
			<th scope="row"><label for="assist-a11y-st-phone"><?php esc_html_e( 'Contact phone', 'assist-accessibility' ); ?></label></th>
			<td><input type="tel" class="regular-text" id="assist-a11y-st-phone" name="<?php echo esc_attr( $assist_accessibility_name ); ?>[contact_phone]" value="<?php echo esc_attr( $assist_accessibility_val( 'contact_phone' ) ); ?>" autocomplete="tel"></td>
		</tr>
		<tr>
			<th scope="row"><label for="assist-a11y-st-other"><?php esc_html_e( 'Other ways to contact you', 'assist-accessibility' ); ?></label></th>
			<td><textarea class="large-text" rows="2" id="assist-a11y-st-other" name="<?php echo esc_attr( $assist_accessibility_name ); ?>[contact_other]" aria-describedby="assist-a11y-st-other-desc"><?php echo esc_textarea( $assist_accessibility_val( 'contact_other' ) ); ?></textarea>
				<p class="description" id="assist-a11y-st-other-desc"><?php esc_html_e( 'For example a postal address, a contact form page or a text relay service.', 'assist-accessibility' ); ?></p></td>
		</tr>
		<tr>
			<th scope="row"><label for="assist-a11y-st-standard"><?php esc_html_e( 'Standard', 'assist-accessibility' ); ?></label></th>
			<td><select id="assist-a11y-st-standard" name="<?php echo esc_attr( $assist_accessibility_name ); ?>[standard]">
				<?php foreach ( $view['standards'] as $assist_accessibility_key => $assist_accessibility_label ) : ?>
					<option value="<?php echo esc_attr( $assist_accessibility_key ); ?>" <?php selected( $assist_accessibility_val( 'standard' ), $assist_accessibility_key ); ?>><?php echo esc_html( $assist_accessibility_label ); ?></option>
				<?php endforeach; ?>
			</select></td>
		</tr>
		<tr>
			<th scope="row"><label for="assist-a11y-st-level"><?php esc_html_e( 'Target level', 'assist-accessibility' ); ?></label></th>
			<td><select id="assist-a11y-st-level" name="<?php echo esc_attr( $assist_accessibility_name ); ?>[target_level]">
				<?php foreach ( array( 'A', 'AA', 'AAA' ) as $assist_accessibility_level ) : ?>
					<option value="<?php echo esc_attr( $assist_accessibility_level ); ?>" <?php selected( $assist_accessibility_val( 'target_level' ), $assist_accessibility_level ); ?>><?php echo esc_html( $assist_accessibility_level ); ?></option>
				<?php endforeach; ?>
			</select></td>
		</tr>
		<tr>
			<th scope="row"><label for="assist-a11y-st-status"><?php esc_html_e( 'Conformance status', 'assist-accessibility' ); ?></label></th>
			<td><select id="assist-a11y-st-status" name="<?php echo esc_attr( $assist_accessibility_name ); ?>[conformance_status]" aria-describedby="assist-a11y-st-status-desc">
				<?php foreach ( $view['statuses'] as $assist_accessibility_key => $assist_accessibility_label ) : ?>
					<option value="<?php echo esc_attr( $assist_accessibility_key ); ?>" <?php selected( $assist_accessibility_val( 'conformance_status' ), $assist_accessibility_key ); ?>><?php echo esc_html( $assist_accessibility_label ); ?></option>
				<?php endforeach; ?>
			</select>
				<p class="description" id="assist-a11y-st-status-desc"><?php esc_html_e( 'Choose "Fully conformant" only if a complete evaluation, including manual testing, found no failures. Automated scans alone cannot establish conformance. This plugin does not verify the claim.', 'assist-accessibility' ); ?></p>
				<?php if ( 'full' === $assist_accessibility_val( 'conformance_status' ) ) : ?>
					<div class="notice notice-warning inline"><p><?php esc_html_e( 'You have selected "Fully conformant". Make sure a complete evaluation supports this before publishing the statement.', 'assist-accessibility' ); ?></p></div>
				<?php endif; ?>
			</td>
		</tr>
		<tr>
			<th scope="row"><?php esc_html_e( 'How accessibility was assessed', 'assist-accessibility' ); ?></th>
			<td><fieldset>
				<legend class="screen-reader-text"><?php esc_html_e( 'How accessibility was assessed', 'assist-accessibility' ); ?></legend>
				<?php foreach ( $view['methods'] as $assist_accessibility_key => $assist_accessibility_label ) : ?>
					<label><input type="checkbox" name="<?php echo esc_attr( $assist_accessibility_name ); ?>[assessment_methods][]" value="<?php echo esc_attr( $assist_accessibility_key ); ?>" <?php checked( in_array( $assist_accessibility_key, (array) $assist_accessibility_val( 'assessment_methods' ), true ) ); ?>> <?php echo esc_html( $assist_accessibility_label ); ?></label><br>
				<?php endforeach; ?>
			</fieldset></td>
		</tr>
		<tr>
			<th scope="row"><label for="assist-a11y-st-limits"><?php esc_html_e( 'Known limitations', 'assist-accessibility' ); ?></label></th>
			<td><textarea class="large-text" rows="5" id="assist-a11y-st-limits" name="<?php echo esc_attr( $assist_accessibility_name ); ?>[known_limitations]" aria-describedby="assist-a11y-st-limits-desc"><?php echo esc_textarea( $assist_accessibility_val( 'known_limitations' ) ); ?></textarea>
				<p class="description" id="assist-a11y-st-limits-desc"><?php esc_html_e( 'One per line: what does not work yet, why, and any alternative. Being specific builds trust.', 'assist-accessibility' ); ?></p></td>
		</tr>
		<tr>
			<th scope="row"><label for="assist-a11y-st-response"><?php esc_html_e( 'Response time', 'assist-accessibility' ); ?></label></th>
			<td><input type="text" class="regular-text" id="assist-a11y-st-response" name="<?php echo esc_attr( $assist_accessibility_name ); ?>[response_time]" value="<?php echo esc_attr( $assist_accessibility_val( 'response_time' ) ); ?>" aria-describedby="assist-a11y-st-response-desc">
				<p class="description" id="assist-a11y-st-response-desc"><?php esc_html_e( 'For example "within 5 business days".', 'assist-accessibility' ); ?></p></td>
		</tr>
		<tr>
			<th scope="row"><label for="assist-a11y-st-date"><?php esc_html_e( 'Statement date', 'assist-accessibility' ); ?></label></th>
			<td><input type="date" id="assist-a11y-st-date" name="<?php echo esc_attr( $assist_accessibility_name ); ?>[statement_date]" value="<?php echo esc_attr( $assist_accessibility_val( 'statement_date' ) ); ?>"></td>
		</tr>
		<tr>
			<th scope="row"><label for="assist-a11y-st-info"><?php esc_html_e( 'Additional information', 'assist-accessibility' ); ?></label></th>
			<td><textarea class="large-text" rows="3" id="assist-a11y-st-info" name="<?php echo esc_attr( $assist_accessibility_name ); ?>[additional_info]"><?php echo esc_textarea( $assist_accessibility_val( 'additional_info' ) ); ?></textarea></td>
		</tr>
	</table>

	<?php submit_button( __( 'Save statement settings', 'assist-accessibility' ), 'primary', 'submit', true, array( 'id' => 'assist-a11y-statement-submit' ) ); ?>
</form>
