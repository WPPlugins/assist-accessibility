<?php
/**
 * Help template.
 *
 * @package AssistPress\AssistAccessibility
 *
 * @var array $view rules, fixes, risk_labels, reasons.
 */

use AssistPress\AssistAccessibility\Admin\View;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$assist_accessibility_hooks = array(
	array( 'action', 'assist_accessibility_register_rule', '$registry', __( 'Register custom checks (implement RuleInterface or extend AbstractRule).', 'assist-accessibility' ) ),
	array( 'action', 'assist_accessibility_before_scan', '$post_id, $context', __( 'Before a content item is evaluated.', 'assist-accessibility' ) ),
	array( 'action', 'assist_accessibility_after_scan', '$post_id, $result', __( 'After results are stored for a content item.', 'assist-accessibility' ) ),
	array( 'action', 'assist_accessibility_issue_created', '$post_id, $rule_id, $issue', __( 'For each newly detected issue (not for issues already known).', 'assist-accessibility' ) ),
	array( 'action', 'assist_accessibility_issue_dismissed', '$issue_id, $reason, $note, $user_id', __( 'After an issue is dismissed.', 'assist-accessibility' ) ),
	array( 'action', 'assist_accessibility_issue_reopened', '$issue_id', __( 'After an issue is manually reopened.', 'assist-accessibility' ) ),
	array( 'action', 'assist_accessibility_fix_enabled', '$fix_id, $fix', __( 'When a fix is switched on in settings.', 'assist-accessibility' ) ),
	array( 'action', 'assist_accessibility_fix_disabled', '$fix_id, $fix', __( 'When a fix is switched off in settings.', 'assist-accessibility' ) ),
	array( 'action', 'assist_accessibility_fix_booted', '$fix_id, $fix', __( 'When an enabled fix starts on a front-end request.', 'assist-accessibility' ) ),
	array( 'filter', 'assist_accessibility_diagnostic_items', '$checks', __( 'Add or remove front-end diagnostic checks (implement new ones with AssistA11yDiagnostics.register() in JavaScript).', 'assist-accessibility' ) ),
	array( 'filter', 'assist_accessibility_scan_content', '$html, $raw_content', __( 'Change the HTML that is scanned for a content item.', 'assist-accessibility' ) ),
	array( 'filter', 'assist_accessibility_manual_review_items', '$items', __( 'Add or change manual review checklist items.', 'assist-accessibility' ) ),
	array( 'filter', 'assist_accessibility_manage_capability', '$capability', __( 'Capability required to manage the plugin (default manage_options).', 'assist-accessibility' ) ),
	array( 'filter', 'assist_accessibility_viewport_fix_buffer', '$enabled', __( 'Return false to stop the viewport fix from changing the current page.', 'assist-accessibility' ) ),
	array( 'filter', 'assist_accessibility_new_window_phrases', '$phrases', __( 'Phrases that count as an "opens in a new tab" warning (add translations for your site).', 'assist-accessibility' ) ),
	array( 'filter', 'assist_accessibility_rendered_targets', '$targets', __( 'Change the pages sampled by the rendered page check (pages on other sites are ignored).', 'assist-accessibility' ) ),
);
?>
<div class="assist-a11y-help">
	<section class="assist-a11y-panel" aria-labelledby="assist-a11y-help-what">
		<h2 id="assist-a11y-help-what"><?php esc_html_e( 'What this plugin does, and what it does not', 'assist-accessibility' ); ?></h2>
		<p><?php esc_html_e( 'Assist Accessibility is a testing and remediation toolkit. It checks your content against WCAG 2.2-referenced rules, helps you review images, guides the manual testing that no tool can do for you, offers optional fixes for common theme problems, and helps you write an honest accessibility statement.', 'assist-accessibility' ); ?></p>
		<p><?php esc_html_e( 'It is not an overlay and it does not make a site compliant. No plugin can: automated checks detect only a portion of accessibility barriers, and conformance can only be established by a complete evaluation that includes manual testing.', 'assist-accessibility' ); ?></p>
	</section>

	<section class="assist-a11y-panel" aria-labelledby="assist-a11y-help-severity">
		<h2 id="assist-a11y-help-severity"><?php esc_html_e( 'Severity levels', 'assist-accessibility' ); ?></h2>
		<dl class="assist-a11y-dl">
			<dt><?php echo View::severity_badge( 'error' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in View::severity_badge(). ?></dt>
			<dd><?php esc_html_e( 'A definite failure of the referenced success criterion that the check can detect reliably, such as an image with no alt attribute.', 'assist-accessibility' ); ?></dd>
			<dt><?php echo View::severity_badge( 'warning' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in View::severity_badge(). ?></dt>
			<dd><?php esc_html_e( 'Probably a problem, but context can make it acceptable. Review each one.', 'assist-accessibility' ); ?></dd>
			<dt><?php echo View::severity_badge( 'notice' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in View::severity_badge(). ?></dt>
			<dd><?php esc_html_e( 'Worth a look; often not a failure on its own (for example a skipped heading level).', 'assist-accessibility' ); ?></dd>
			<dt><?php echo View::severity_badge( 'manual_review' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in View::severity_badge(). ?></dt>
			<dd><?php esc_html_e( 'The check found something only a person can judge. Custom checks from other plugins may use this level.', 'assist-accessibility' ); ?></dd>
		</dl>
	</section>

	<section class="assist-a11y-panel" aria-labelledby="assist-a11y-help-status">
		<h2 id="assist-a11y-help-status"><?php esc_html_e( 'Issue statuses and dismissals', 'assist-accessibility' ); ?></h2>
		<dl class="assist-a11y-dl">
			<dt><?php esc_html_e( 'Open', 'assist-accessibility' ); ?></dt>
			<dd><?php esc_html_e( 'Detected by the latest scan of that content.', 'assist-accessibility' ); ?></dd>
			<dt><?php esc_html_e( 'Fixed (no longer detected)', 'assist-accessibility' ); ?></dt>
			<dd><?php esc_html_e( 'Not found by a later scan. This means the automated check passes now, not that a person verified the result.', 'assist-accessibility' ); ?></dd>
			<dt><?php esc_html_e( 'Dismissed', 'assist-accessibility' ); ?></dt>
			<dd>
				<?php esc_html_e( 'A person reviewed the finding and recorded a decision. Dismissals are tied to the element they were made on, so they survive most unrelated edits (reordering identical elements can move them). Reasons:', 'assist-accessibility' ); ?>
				<ul class="ul-disc">
					<?php foreach ( $view['reasons'] as $assist_accessibility_reason ) : ?>
						<li><?php echo esc_html( $assist_accessibility_reason ); ?></li>
					<?php endforeach; ?>
				</ul>
			</dd>
		</dl>
	</section>

	<section class="assist-a11y-panel" aria-labelledby="assist-a11y-help-scope">
		<h2 id="assist-a11y-help-scope"><?php esc_html_e( 'What is scanned', 'assist-accessibility' ); ?></h2>
		<p><?php esc_html_e( 'Content scans read the saved content of the selected content types, with block markup rendered to HTML. They run on publish or save, on a schedule, from the Scan screen, from the Posts and Pages lists, and from the editor.', 'assist-accessibility' ); ?></p>
		<p><?php esc_html_e( 'Not included: theme templates, headers and footers, menus, widgets, shortcodes, dynamic (server-rendered) blocks, page-level features such as the page title and language, and anything added by JavaScript. Use the rendered page check (on the Scan screen) to check a sample of complete pages as visitors receive them, or switch on front-end diagnostics to check any page in your own browser.', 'assist-accessibility' ); ?></p>
		<p><?php esc_html_e( 'All checks run on your own server and in your own browser. Content is never sent to an external service.', 'assist-accessibility' ); ?></p>
	</section>

	<section class="assist-a11y-panel" aria-labelledby="assist-a11y-help-rules">
		<h2 id="assist-a11y-help-rules"><?php esc_html_e( 'Checks', 'assist-accessibility' ); ?></h2>
		<table class="widefat striped assist-a11y-table">
			<thead>
				<tr>
					<th scope="col"><?php esc_html_e( 'Check', 'assist-accessibility' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Severity', 'assist-accessibility' ); ?></th>
					<th scope="col"><?php esc_html_e( 'WCAG', 'assist-accessibility' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Limits of the automated check', 'assist-accessibility' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( $view['rules'] as $assist_accessibility_rule ) : ?>
					<tr>
						<th scope="row"><?php echo esc_html( $assist_accessibility_rule->get_title() ); ?><br><code><?php echo esc_html( $assist_accessibility_rule->get_id() ); ?></code></th>
						<td><?php echo View::severity_badge( $assist_accessibility_rule->get_severity() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in View::severity_badge(). ?></td>
						<td><?php echo esc_html( $assist_accessibility_rule->get_wcag_criterion() . ' (' . $assist_accessibility_rule->get_wcag_level() . ')' ); ?></td>
						<td><?php echo esc_html( $assist_accessibility_rule->get_automated_limitation() ); ?></td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	</section>

	<section class="assist-a11y-panel" aria-labelledby="assist-a11y-help-fixes">
		<h2 id="assist-a11y-help-fixes"><?php esc_html_e( 'Fixes', 'assist-accessibility' ); ?></h2>
		<p><?php esc_html_e( 'Each fix is off unless you enable it, except a few invisible "Safe" fixes that only add missing information. Fixes change what visitors receive but not your stored content, so the scanner keeps reporting the underlying problem until the source is fixed.', 'assist-accessibility' ); ?></p>
		<ul class="ul-disc">
			<?php foreach ( $view['fixes'] as $assist_accessibility_fix ) : ?>
				<li>
					<strong><?php echo esc_html( $assist_accessibility_fix->get_title() ); ?></strong>
					(<?php echo esc_html( isset( $view['risk_labels'][ $assist_accessibility_fix->get_risk_level() ] ) ? $view['risk_labels'][ $assist_accessibility_fix->get_risk_level() ] : $assist_accessibility_fix->get_risk_level() ); ?>):
					<?php echo esc_html( $assist_accessibility_fix->get_description() ); ?>
				</li>
			<?php endforeach; ?>
		</ul>
	</section>

	<section class="assist-a11y-panel" aria-labelledby="assist-a11y-help-tools">
		<h2 id="assist-a11y-help-tools"><?php esc_html_e( 'Diagnostics, manual review and the statement', 'assist-accessibility' ); ?></h2>
		<p><?php esc_html_e( 'Front-end diagnostics check the rendered page in your browser and show results in a panel only you can see. The contrast part reads computed styles and cannot evaluate text over images or gradients.', 'assist-accessibility' ); ?></p>
		<p><?php esc_html_e( 'The Manual Review checklist covers what needs a person: keyboard use, focus visibility, zoom and reflow, screen reader output, media alternatives, forms and error handling, and the WCAG 2.2 additions such as target size, dragging and accessible authentication.', 'assist-accessibility' ); ?></p>
		<p><?php esc_html_e( 'The statement generator writes a statement from what you enter. It never claims conformance on your behalf; if you select "Fully conformant", that is your claim.', 'assist-accessibility' ); ?></p>
	</section>

	<section class="assist-a11y-panel" aria-labelledby="assist-a11y-help-hooks">
		<h2 id="assist-a11y-help-hooks"><?php esc_html_e( 'Developer hooks', 'assist-accessibility' ); ?></h2>
		<table class="widefat striped assist-a11y-table">
			<thead>
				<tr>
					<th scope="col"><?php esc_html_e( 'Hook', 'assist-accessibility' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Type', 'assist-accessibility' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Arguments', 'assist-accessibility' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Purpose', 'assist-accessibility' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( $assist_accessibility_hooks as $assist_accessibility_hook ) : ?>
					<tr>
						<th scope="row"><code><?php echo esc_html( $assist_accessibility_hook[1] ); ?></code></th>
						<td><?php echo 'action' === $assist_accessibility_hook[0] ? esc_html__( 'Action', 'assist-accessibility' ) : esc_html__( 'Filter', 'assist-accessibility' ); ?></td>
						<td><code><?php echo esc_html( $assist_accessibility_hook[2] ); ?></code></td>
						<td><?php echo esc_html( $assist_accessibility_hook[3] ); ?></td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
		<p><?php esc_html_e( 'REST API (namespace assist-accessibility/v1): GET posts/{id}/issues, POST posts/{id}/scan, POST issues/{id}/dismiss, POST issues/{id}/reopen, GET scan-status. Content routes require permission to edit that content.', 'assist-accessibility' ); ?></p>
	</section>

	<section class="assist-a11y-panel" aria-labelledby="assist-a11y-help-privacy">
		<h2 id="assist-a11y-help-privacy"><?php esc_html_e( 'Privacy and data', 'assist-accessibility' ); ?></h2>
		<p><?php esc_html_e( 'The plugin makes no external requests, loads nothing from a CDN, and collects no telemetry. It stores scan results and manual review answers in two database tables of its own, settings in one option, a scan summary per content item in post meta, and each user\'s diagnostics switch in user meta. Dismissals record which user made them.', 'assist-accessibility' ); ?></p>
		<p><?php esc_html_e( 'Deactivating keeps all data. Deleting the plugin removes it only if "Delete data on uninstall" is enabled in Settings > Advanced.', 'assist-accessibility' ); ?></p>
	</section>
</div>
