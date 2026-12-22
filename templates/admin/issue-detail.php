<?php
/**
 * Issue detail template.
 *
 * @package AssistPress\AssistAccessibility
 *
 * @var array $view Prepared by IssuesPage::render_detail().
 */

use AssistPress\AssistAccessibility\Admin\View;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$assist_accessibility_issue   = $view['issue'];
$assist_accessibility_rule    = $view['rule'];
$assist_accessibility_post    = $view['post'];
$assist_accessibility_status  = View::status_labels();
$assist_accessibility_reasons = View::dismissal_reason_labels();
?>
<p><a href="<?php echo esc_url( $view['back_url'] ); ?>">&larr; <?php esc_html_e( 'Back to issues', 'assist-accessibility' ); ?></a></p>

<div class="assist-a11y-detail">
	<section class="assist-a11y-panel" aria-labelledby="assist-a11y-issue-heading">
		<h2 id="assist-a11y-issue-heading"><?php echo esc_html( $assist_accessibility_issue->message ); ?></h2>
		<p><?php echo View::severity_badge( $assist_accessibility_issue->severity ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in View::severity_badge(). ?>
			<span class="assist-a11y-muted"><?php echo esc_html( isset( $assist_accessibility_status[ $assist_accessibility_issue->status ] ) ? $assist_accessibility_status[ $assist_accessibility_issue->status ] : $assist_accessibility_issue->status ); ?></span>
		</p>

		<dl class="assist-a11y-dl">
			<dt><?php esc_html_e( 'Content', 'assist-accessibility' ); ?></dt>
			<dd>
				<?php if ( $assist_accessibility_post ) : ?>
					<?php echo esc_html( get_the_title( $assist_accessibility_post ) ); ?>
					<?php $assist_accessibility_edit = get_edit_post_link( $assist_accessibility_post->ID ); ?>
					<?php if ( $assist_accessibility_edit ) : ?>
						&middot; <a href="<?php echo esc_url( $assist_accessibility_edit ); ?>"><?php esc_html_e( 'Edit', 'assist-accessibility' ); ?></a>
					<?php endif; ?>
					&middot; <a href="<?php echo esc_url( get_permalink( $assist_accessibility_post ) ); ?>"><?php esc_html_e( 'View', 'assist-accessibility' ); ?></a>
				<?php else : ?>
					<?php esc_html_e( '(deleted content)', 'assist-accessibility' ); ?>
				<?php endif; ?>
			</dd>

			<?php if ( $assist_accessibility_rule ) : ?>
				<dt><?php esc_html_e( 'Check', 'assist-accessibility' ); ?></dt>
				<dd><?php echo esc_html( $assist_accessibility_rule->get_title() ); ?> <code><?php echo esc_html( $assist_accessibility_rule->get_id() ); ?></code></dd>
				<dt><?php esc_html_e( 'WCAG 2.2 reference', 'assist-accessibility' ); ?></dt>
				<dd>
					<?php
					/* translators: 1: success criterion number, 2: level. */
					echo esc_html( sprintf( __( 'Success criterion %1$s (level %2$s)', 'assist-accessibility' ), $assist_accessibility_rule->get_wcag_criterion(), $assist_accessibility_rule->get_wcag_level() ) );
					?>
					<?php if ( $assist_accessibility_rule->get_documentation_url() ) : ?>
						&middot; <a href="<?php echo esc_url( $assist_accessibility_rule->get_documentation_url() ); ?>"><?php esc_html_e( 'Understanding this criterion (W3C)', 'assist-accessibility' ); ?></a>
					<?php endif; ?>
				</dd>
			<?php endif; ?>

			<dt><?php esc_html_e( 'Element', 'assist-accessibility' ); ?></dt>
			<dd>
				<?php if ( '' !== (string) $assist_accessibility_issue->element_html ) : ?>
					<pre class="assist-a11y-code"><code><?php echo esc_html( $assist_accessibility_issue->element_html ); ?></code></pre>
				<?php else : ?>
					&mdash;
				<?php endif; ?>
				<?php if ( '' !== (string) $assist_accessibility_issue->selector ) : ?>
					<span class="assist-a11y-muted">
						<?php
						/* translators: %s: element descriptor like <img.hero>. */
						echo esc_html( sprintf( __( 'Location hint: %s', 'assist-accessibility' ), $assist_accessibility_issue->selector ) );
						?>
					</span>
				<?php endif; ?>
			</dd>

			<dt><?php esc_html_e( 'First detected', 'assist-accessibility' ); ?></dt>
			<dd><?php echo esc_html( View::datetime( $assist_accessibility_issue->first_detected_at ) ); ?></dd>
			<dt><?php esc_html_e( 'Last detected', 'assist-accessibility' ); ?></dt>
			<dd><?php echo esc_html( View::datetime( $assist_accessibility_issue->last_detected_at ) ); ?></dd>
			<?php if ( 'resolved' === $assist_accessibility_issue->status ) : ?>
				<dt><?php esc_html_e( 'No longer detected since', 'assist-accessibility' ); ?></dt>
				<dd><?php echo esc_html( View::datetime( $assist_accessibility_issue->resolved_at ) ); ?></dd>
			<?php endif; ?>
			<?php if ( 'dismissed' === $assist_accessibility_issue->status ) : ?>
				<dt><?php esc_html_e( 'Dismissed', 'assist-accessibility' ); ?></dt>
				<dd>
					<?php echo esc_html( isset( $assist_accessibility_reasons[ $assist_accessibility_issue->dismissal_reason ] ) ? $assist_accessibility_reasons[ $assist_accessibility_issue->dismissal_reason ] : (string) $assist_accessibility_issue->dismissal_reason ); ?>
					<span class="assist-a11y-muted">
						<?php
						/* translators: 1: user name, 2: date. */
						echo esc_html( sprintf( __( 'by %1$s on %2$s', 'assist-accessibility' ), '' !== $view['dismissed_by'] ? $view['dismissed_by'] : __( 'unknown user', 'assist-accessibility' ), View::datetime( $assist_accessibility_issue->dismissed_at ) ) );
						?>
					</span>
					<?php if ( '' !== (string) $assist_accessibility_issue->dismissal_note ) : ?>
						<br><?php echo esc_html( $assist_accessibility_issue->dismissal_note ); ?>
					<?php endif; ?>
				</dd>
			<?php endif; ?>
		</dl>
	</section>

	<?php if ( $assist_accessibility_rule ) : ?>
		<section class="assist-a11y-panel" aria-labelledby="assist-a11y-guidance-heading">
			<h2 id="assist-a11y-guidance-heading"><?php esc_html_e( 'What this means and how to fix it', 'assist-accessibility' ); ?></h2>
			<p><?php echo esc_html( $assist_accessibility_rule->get_description() ); ?></p>
			<h3><?php esc_html_e( 'How to fix', 'assist-accessibility' ); ?></h3>
			<p><?php echo esc_html( $assist_accessibility_rule->get_remediation() ); ?></p>
			<h3><?php esc_html_e( 'Limits of this automated check', 'assist-accessibility' ); ?></h3>
			<p><?php echo esc_html( $assist_accessibility_rule->get_automated_limitation() ); ?></p>
		</section>
	<?php endif; ?>

	<section class="assist-a11y-panel" id="assist-a11y-dismiss" aria-labelledby="assist-a11y-actions-heading">
		<h2 id="assist-a11y-actions-heading"><?php esc_html_e( 'Review decision', 'assist-accessibility' ); ?></h2>
		<?php if ( 'open' === $assist_accessibility_issue->status ) : ?>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="assist_a11y_dismiss_issue">
				<input type="hidden" name="issue" value="<?php echo esc_attr( (string) $assist_accessibility_issue->id ); ?>">
				<?php View::nonce_fields( 'assist_a11y_dismiss_issue_' . $assist_accessibility_issue->id ); ?>
				<fieldset>
					<legend><?php esc_html_e( 'Why are you dismissing this issue?', 'assist-accessibility' ); ?></legend>
					<?php foreach ( $assist_accessibility_reasons as $assist_accessibility_reason => $assist_accessibility_label ) : ?>
						<p>
							<label>
								<input type="radio" name="reason" value="<?php echo esc_attr( $assist_accessibility_reason ); ?>" required <?php checked( 'false_positive', $assist_accessibility_reason ); ?>>
								<?php echo esc_html( $assist_accessibility_label ); ?>
							</label>
						</p>
					<?php endforeach; ?>
				</fieldset>
				<p class="description"><?php esc_html_e( 'Dismissed issues stay dismissed on later scans, except "Remediated", which reopens automatically if the problem is detected again.', 'assist-accessibility' ); ?></p>
				<p>
					<label for="assist-a11y-note"><?php esc_html_e( 'Note (optional)', 'assist-accessibility' ); ?></label><br>
					<textarea id="assist-a11y-note" name="note" rows="3" class="large-text"></textarea>
				</p>
				<?php submit_button( __( 'Dismiss issue', 'assist-accessibility' ), 'primary', 'submit', false, array( 'id' => 'assist-a11y-dismiss-submit' ) ); ?>
			</form>
		<?php else : ?>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="assist_a11y_reopen_issue">
				<input type="hidden" name="issue" value="<?php echo esc_attr( (string) $assist_accessibility_issue->id ); ?>">
				<?php View::nonce_fields( 'assist_a11y_reopen_issue_' . $assist_accessibility_issue->id ); ?>
				<p><?php esc_html_e( 'Reopening puts this issue back on the open list. A later scan resolves it again if the problem is no longer detected.', 'assist-accessibility' ); ?></p>
				<?php submit_button( __( 'Reopen issue', 'assist-accessibility' ), 'secondary', 'submit', false, array( 'id' => 'assist-a11y-reopen-submit' ) ); ?>
			</form>
		<?php endif; ?>
	</section>
</div>
