<?php
/**
 * Settings template.
 *
 * @package AssistPress\AssistAccessibility
 *
 * @var array $view Prepared by SettingsPage::render_body().
 */

use AssistPress\AssistAccessibility\Admin\Pages\FixesPage;
use AssistPress\AssistAccessibility\Admin\Pages\StatementPage;
use AssistPress\AssistAccessibility\Admin\View;
use AssistPress\AssistAccessibility\Settings\SettingsRegistry;
use AssistPress\AssistAccessibility\Support\Options;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$assist_accessibility_settings = $view['settings'];
$assist_accessibility_name     = Options::OPTION_KEY;
$assist_accessibility_tab      = $view['tab'];

/**
 * Print a checkbox row.
 *
 * @param string $key         Setting key.
 * @param string $label       Label.
 * @param string $description Description.
 * @param array  $settings    Settings.
 * @return void
 */
$assist_accessibility_checkbox = function ( $key, $label, $description, $settings ) use ( $assist_accessibility_name ) {
	$id = 'assist-a11y-set-' . str_replace( '_', '-', $key );
	?>
	<tr>
		<th scope="row"><?php echo esc_html( $label ); ?></th>
		<td>
			<label for="<?php echo esc_attr( $id ); ?>">
				<input type="checkbox" id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $assist_accessibility_name . '[' . $key . ']' ); ?>" value="1" <?php checked( ! empty( $settings[ $key ] ) ); ?> <?php echo '' !== $description ? 'aria-describedby="' . esc_attr( $id . '-desc' ) . '"' : ''; ?>>
				<?php echo esc_html( $label ); ?>
			</label>
			<?php if ( '' !== $description ) : ?>
				<p class="description" id="<?php echo esc_attr( $id . '-desc' ); ?>"><?php echo esc_html( $description ); ?></p>
			<?php endif; ?>
		</td>
	</tr>
	<?php
};
?>
<nav class="nav-tab-wrapper" aria-label="<?php esc_attr_e( 'Settings sections', 'assist-accessibility' ); ?>">
	<?php foreach ( $view['tabs'] as $assist_accessibility_key => $assist_accessibility_label ) : ?>
		<a href="<?php echo esc_url( View::page_url( 'assist-accessibility-settings', array( 'tab' => $assist_accessibility_key ) ) ); ?>" class="nav-tab<?php echo $assist_accessibility_key === $assist_accessibility_tab ? ' nav-tab-active' : ''; ?>"<?php echo $assist_accessibility_key === $assist_accessibility_tab ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $assist_accessibility_label ); ?></a>
	<?php endforeach; ?>
</nav>

<h2 class="screen-reader-text"><?php echo esc_html( $view['tabs'][ $assist_accessibility_tab ] ); ?></h2>

<?php if ( 'fixes' === $assist_accessibility_tab ) : ?>
	<?php View::template( 'fixes-form', FixesPage::form_view( $view['plugin'] ) ); ?>
<?php elseif ( 'statement' === $assist_accessibility_tab ) : ?>
	<p><a href="<?php echo esc_url( View::page_url( 'assist-accessibility-statement' ) ); ?>"><?php esc_html_e( 'Preview the statement and create a page', 'assist-accessibility' ); ?></a></p>
	<?php View::template( 'statement-form', StatementPage::form_view() ); ?>
<?php else : ?>
	<form method="post" action="<?php echo esc_url( admin_url( 'options.php' ) ); ?>">
		<?php settings_fields( SettingsRegistry::GROUP ); ?>
		<input type="hidden" name="<?php echo esc_attr( $assist_accessibility_name ); ?>[_section]" value="<?php echo esc_attr( $assist_accessibility_tab ); ?>">

		<?php if ( 'general' === $assist_accessibility_tab ) : ?>
			<table class="form-table" role="presentation">
				<?php $assist_accessibility_checkbox( 'enabled', __( 'Automatic scanning', 'assist-accessibility' ), __( 'Run scans automatically on publish/save and on the schedule. Manual scans and stored results are always available.', 'assist-accessibility' ), $assist_accessibility_settings ); ?>
				<tr>
					<th scope="row"><?php esc_html_e( 'Content types to scan', 'assist-accessibility' ); ?></th>
					<td>
						<fieldset>
							<legend class="screen-reader-text"><?php esc_html_e( 'Content types to scan', 'assist-accessibility' ); ?></legend>
							<?php foreach ( $view['post_types'] as $assist_accessibility_type ) : ?>
								<label><input type="checkbox" name="<?php echo esc_attr( $assist_accessibility_name ); ?>[content_types][]" value="<?php echo esc_attr( $assist_accessibility_type->name ); ?>" <?php checked( in_array( $assist_accessibility_type->name, (array) $assist_accessibility_settings['content_types'], true ) ); ?>> <?php echo esc_html( $assist_accessibility_type->labels->name ); ?></label><br>
							<?php endforeach; ?>
						</fieldset>
					</td>
				</tr>
				<?php $assist_accessibility_checkbox( 'hide_dismissed_by_default', __( 'Issue list', 'assist-accessibility' ), __( 'Show only open issues by default (dismissed and fixed issues stay one click away).', 'assist-accessibility' ), $assist_accessibility_settings ); ?>
			</table>

		<?php elseif ( 'scanner' === $assist_accessibility_tab ) : ?>
			<table class="form-table" role="presentation">
				<?php $assist_accessibility_checkbox( 'scan_on_publish', __( 'Scan on publish', 'assist-accessibility' ), __( 'Scan content when it is published and whenever published content is updated.', 'assist-accessibility' ), $assist_accessibility_settings ); ?>
				<?php $assist_accessibility_checkbox( 'scan_on_save', __( 'Scan on every save', 'assist-accessibility' ), __( 'Also scan drafts and pending content each time it is saved.', 'assist-accessibility' ), $assist_accessibility_settings ); ?>
				<tr>
					<th scope="row"><label for="assist-a11y-set-schedule"><?php esc_html_e( 'Scheduled full-site scan', 'assist-accessibility' ); ?></label></th>
					<td>
						<select id="assist-a11y-set-schedule" name="<?php echo esc_attr( $assist_accessibility_name ); ?>[scheduled_scan]" aria-describedby="assist-a11y-set-schedule-desc">
							<option value="" <?php selected( $assist_accessibility_settings['scheduled_scan'], '' ); ?>><?php esc_html_e( 'Off', 'assist-accessibility' ); ?></option>
							<option value="daily" <?php selected( $assist_accessibility_settings['scheduled_scan'], 'daily' ); ?>><?php esc_html_e( 'Daily', 'assist-accessibility' ); ?></option>
							<option value="weekly" <?php selected( $assist_accessibility_settings['scheduled_scan'], 'weekly' ); ?>><?php esc_html_e( 'Weekly', 'assist-accessibility' ); ?></option>
							<option value="monthly" <?php selected( $assist_accessibility_settings['scheduled_scan'], 'monthly' ); ?>><?php esc_html_e( 'Every 30 days', 'assist-accessibility' ); ?></option>
						</select>
						<p class="description" id="assist-a11y-set-schedule-desc"><?php esc_html_e( 'Runs through WP-Cron in small batches, so it depends on site traffic or a real cron job.', 'assist-accessibility' ); ?></p>
					</td>
				</tr>
				<?php $assist_accessibility_checkbox( 'include_drafts', __( 'Full-site scan scope', 'assist-accessibility' ), __( 'Include drafts, pending and scheduled content in full-site scans (published and private content is always included).', 'assist-accessibility' ), $assist_accessibility_settings ); ?>
				<tr>
					<th scope="row"><label for="assist-a11y-set-batch"><?php esc_html_e( 'Batch size', 'assist-accessibility' ); ?></label></th>
					<td>
						<input type="number" class="small-text" id="assist-a11y-set-batch" name="<?php echo esc_attr( $assist_accessibility_name ); ?>[batch_size]" value="<?php echo esc_attr( (string) $assist_accessibility_settings['batch_size'] ); ?>" min="1" max="50" step="1" aria-describedby="assist-a11y-set-batch-desc">
						<p class="description" id="assist-a11y-set-batch-desc"><?php esc_html_e( 'Items scanned per request during a full-site scan (1-50). Lower it on slow hosting.', 'assist-accessibility' ); ?></p>
					</td>
				</tr>
			</table>

			<h2><?php esc_html_e( 'Checks', 'assist-accessibility' ); ?></h2>
			<p><?php esc_html_e( 'Turn off checks that do not fit your site. Existing results of a disabled check stay as they are until the content is scanned again.', 'assist-accessibility' ); ?></p>
			<?php foreach ( $view['rules'] as $assist_accessibility_category => $assist_accessibility_rules ) : ?>
				<table class="widefat striped assist-a11y-table assist-a11y-rules">
					<caption><?php echo esc_html( isset( $view['categories'][ $assist_accessibility_category ] ) ? $view['categories'][ $assist_accessibility_category ] : $assist_accessibility_category ); ?></caption>
					<thead>
						<tr>
							<th scope="col"><?php esc_html_e( 'Enabled', 'assist-accessibility' ); ?></th>
							<th scope="col"><?php esc_html_e( 'Check', 'assist-accessibility' ); ?></th>
							<th scope="col"><?php esc_html_e( 'Severity', 'assist-accessibility' ); ?></th>
							<th scope="col"><?php esc_html_e( 'WCAG', 'assist-accessibility' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $assist_accessibility_rules as $assist_accessibility_rule ) : ?>
							<?php $assist_accessibility_rule_id = 'assist-a11y-rule-' . $assist_accessibility_rule->get_id(); ?>
							<tr>
								<td>
									<input type="hidden" name="<?php echo esc_attr( $assist_accessibility_name ); ?>[rules_present][]" value="<?php echo esc_attr( $assist_accessibility_rule->get_id() ); ?>">
									<input type="checkbox" id="<?php echo esc_attr( $assist_accessibility_rule_id ); ?>" name="<?php echo esc_attr( $assist_accessibility_name ); ?>[enabled_rules][]" value="<?php echo esc_attr( $assist_accessibility_rule->get_id() ); ?>" aria-describedby="<?php echo esc_attr( $assist_accessibility_rule_id . '-desc' ); ?>" <?php checked( ! in_array( $assist_accessibility_rule->get_id(), (array) $assist_accessibility_settings['disabled_rules'], true ) ); ?>>
								</td>
								<td>
									<label for="<?php echo esc_attr( $assist_accessibility_rule_id ); ?>"><strong><?php echo esc_html( $assist_accessibility_rule->get_title() ); ?></strong></label>
									<p class="assist-a11y-muted" id="<?php echo esc_attr( $assist_accessibility_rule_id . '-desc' ); ?>"><?php echo esc_html( $assist_accessibility_rule->get_description() ); ?></p>
								</td>
								<td><?php echo View::severity_badge( $assist_accessibility_rule->get_severity() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in View::severity_badge(). ?></td>
								<td><?php echo esc_html( $assist_accessibility_rule->get_wcag_criterion() . ' (' . $assist_accessibility_rule->get_wcag_level() . ')' ); ?></td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			<?php endforeach; ?>

		<?php elseif ( 'diagnostics' === $assist_accessibility_tab ) : ?>
			<table class="form-table" role="presentation">
				<?php $assist_accessibility_checkbox( 'diagnostics_enabled', __( 'Front-end diagnostics', 'assist-accessibility' ), __( 'Allow permitted users to switch on the diagnostics panel for themselves: a temporary checking tool that only they see and that switches itself off after 8 hours. Visitors never see it.', 'assist-accessibility' ), $assist_accessibility_settings ); ?>
				<tr>
					<th scope="row"><?php esc_html_e( 'Roles that may use diagnostics', 'assist-accessibility' ); ?></th>
					<td>
						<fieldset aria-describedby="assist-a11y-set-roles-desc">
							<legend class="screen-reader-text"><?php esc_html_e( 'Roles that may use diagnostics', 'assist-accessibility' ); ?></legend>
							<?php foreach ( $view['roles'] as $assist_accessibility_role => $assist_accessibility_role_name ) : ?>
								<label><input type="checkbox" name="<?php echo esc_attr( $assist_accessibility_name ); ?>[diagnostics_roles][]" value="<?php echo esc_attr( $assist_accessibility_role ); ?>" <?php checked( in_array( $assist_accessibility_role, (array) $assist_accessibility_settings['diagnostics_roles'], true ) ); ?>> <?php echo esc_html( translate_user_role( $assist_accessibility_role_name ) ); ?></label><br>
							<?php endforeach; ?>
						</fieldset>
						<p class="description" id="assist-a11y-set-roles-desc"><?php esc_html_e( 'Users who can manage this plugin always have access.', 'assist-accessibility' ); ?></p>
					</td>
				</tr>
			</table>

		<?php elseif ( 'reports' === $assist_accessibility_tab ) : ?>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="assist-a11y-set-retention"><?php esc_html_e( 'Keep fixed issues for', 'assist-accessibility' ); ?></label></th>
					<td>
						<input type="number" class="small-text" id="assist-a11y-set-retention" name="<?php echo esc_attr( $assist_accessibility_name ); ?>[data_retention_days]" value="<?php echo esc_attr( (string) $assist_accessibility_settings['data_retention_days'] ); ?>" min="0" max="3650" step="1" aria-describedby="assist-a11y-set-retention-desc">
						<?php esc_html_e( 'days', 'assist-accessibility' ); ?>
						<p class="description" id="assist-a11y-set-retention-desc"><?php esc_html_e( 'Issues no longer detected are deleted after this many days; 0 keeps them forever. Open and dismissed issues are never deleted automatically, so review decisions are kept.', 'assist-accessibility' ); ?></p>
					</td>
				</tr>
				<?php $assist_accessibility_checkbox( 'export_include_dismissed', __( 'Issues CSV export', 'assist-accessibility' ), __( 'Include dismissed issues (with reason and note).', 'assist-accessibility' ), $assist_accessibility_settings ); ?>
				<?php $assist_accessibility_checkbox( 'export_include_resolved', __( 'Issues CSV export: fixed issues', 'assist-accessibility' ), __( 'Include issues that are no longer detected.', 'assist-accessibility' ), $assist_accessibility_settings ); ?>
			</table>

		<?php elseif ( 'advanced' === $assist_accessibility_tab ) : ?>
			<table class="form-table" role="presentation">
				<?php $assist_accessibility_checkbox( 'debug_logging', __( 'Debug logging', 'assist-accessibility' ), __( 'Write scan errors to the PHP error log. Only works when WP_DEBUG_LOG is enabled.', 'assist-accessibility' ), $assist_accessibility_settings ); ?>
				<?php $assist_accessibility_checkbox( 'delete_data_on_uninstall', __( 'Delete data on uninstall', 'assist-accessibility' ), __( 'When the plugin is deleted, remove all scan results, manual review answers and settings. Leave unchecked to keep them for a reinstall.', 'assist-accessibility' ), $assist_accessibility_settings ); ?>
			</table>
		<?php endif; ?>

		<?php submit_button( null, 'primary', 'submit', true, array( 'id' => 'assist-a11y-settings-submit' ) ); ?>
	</form>

	<?php if ( 'advanced' === $assist_accessibility_tab ) : ?>
		<section class="assist-a11y-panel assist-a11y-danger" aria-labelledby="assist-a11y-danger-heading">
			<h2 id="assist-a11y-danger-heading"><?php esc_html_e( 'Reset data', 'assist-accessibility' ); ?></h2>
			<p><?php esc_html_e( 'These actions cannot be undone.', 'assist-accessibility' ); ?></p>
			<?php
			$assist_accessibility_resets = array(
				'issues'   => array( __( 'Delete all scan results', 'assist-accessibility' ), __( 'Removes every issue, including dismissals and their notes.', 'assist-accessibility' ) ),
				'review'   => array( __( 'Delete manual review answers', 'assist-accessibility' ), __( 'Resets every checklist item to "not reviewed".', 'assist-accessibility' ) ),
				'settings' => array( __( 'Restore default settings', 'assist-accessibility' ), __( 'Resets all settings, including fixes and statement details.', 'assist-accessibility' ) ),
			);
			foreach ( $assist_accessibility_resets as $assist_accessibility_what => $assist_accessibility_reset ) :
				$assist_accessibility_confirm_id = 'assist-a11y-reset-confirm-' . $assist_accessibility_what;
				?>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="assist-a11y-reset">
					<input type="hidden" name="action" value="assist_a11y_reset">
					<input type="hidden" name="what" value="<?php echo esc_attr( $assist_accessibility_what ); ?>">
					<?php View::nonce_fields( 'assist_a11y_reset' ); ?>
					<h3><?php echo esc_html( $assist_accessibility_reset[0] ); ?></h3>
					<p><?php echo esc_html( $assist_accessibility_reset[1] ); ?></p>
					<p>
						<input type="checkbox" id="<?php echo esc_attr( $assist_accessibility_confirm_id ); ?>" required>
						<label for="<?php echo esc_attr( $assist_accessibility_confirm_id ); ?>"><?php esc_html_e( 'I understand this cannot be undone', 'assist-accessibility' ); ?></label>
					</p>
					<?php submit_button( $assist_accessibility_reset[0], 'delete', 'submit', false, array( 'id' => 'assist-a11y-reset-' . $assist_accessibility_what . '-submit' ) ); ?>
				</form>
			<?php endforeach; ?>
		</section>
	<?php endif; ?>
<?php endif; ?>
