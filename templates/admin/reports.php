<?php
/**
 * Reports template.
 *
 * @package AssistPress\AssistAccessibility
 *
 * @var array $view Prepared by ReportsPage::render_body().
 */

use AssistPress\AssistAccessibility\Admin\View;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$assist_accessibility_summary = $view['summary'];
$assist_accessibility_counts  = $assist_accessibility_summary['counts'];
$assist_accessibility_review  = $assist_accessibility_summary['review'];
?>
<p><?php esc_html_e( 'A summary of automated findings and manual review progress, for tracking work and sharing with your team. It is not a conformance report: automated checks detect only some barriers.', 'assist-accessibility' ); ?></p>

<section class="assist-a11y-panel" aria-labelledby="assist-a11y-export-heading">
	<h2 id="assist-a11y-export-heading"><?php esc_html_e( 'Export', 'assist-accessibility' ); ?></h2>
	<div class="assist-a11y-export">
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="assist_a11y_export">
			<input type="hidden" name="type" value="issues">
			<?php View::nonce_fields( 'assist_a11y_export' ); ?>
			<button type="submit" class="button button-primary"><?php esc_html_e( 'Download issues (CSV)', 'assist-accessibility' ); ?></button>
		</form>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="assist_a11y_export">
			<input type="hidden" name="type" value="content">
			<?php View::nonce_fields( 'assist_a11y_export' ); ?>
			<button type="submit" class="button"><?php esc_html_e( 'Download per-content summary (CSV)', 'assist-accessibility' ); ?></button>
		</form>
	</div>
	<p class="description">
		<?php
		if ( $view['include_dismissed'] && $view['include_resolved'] ) {
			esc_html_e( 'The issues export includes open, dismissed and fixed issues.', 'assist-accessibility' );
		} elseif ( $view['include_dismissed'] ) {
			esc_html_e( 'The issues export includes open and dismissed issues.', 'assist-accessibility' );
		} elseif ( $view['include_resolved'] ) {
			esc_html_e( 'The issues export includes open and fixed issues.', 'assist-accessibility' );
		} else {
			esc_html_e( 'The issues export includes open issues only.', 'assist-accessibility' );
		}
		?>
		<a href="<?php echo esc_url( View::page_url( 'assist-accessibility-settings', array( 'tab' => 'reports' ) ) ); ?>"><?php esc_html_e( 'Change in Settings', 'assist-accessibility' ); ?></a>
	</p>
</section>

<div class="assist-a11y-grid">
	<section class="assist-a11y-panel" aria-labelledby="assist-a11y-r-summary">
		<h2 id="assist-a11y-r-summary"><?php esc_html_e( 'Automated findings', 'assist-accessibility' ); ?></h2>
		<table class="widefat striped assist-a11y-table">
			<tbody>
				<tr><th scope="row"><?php esc_html_e( 'Open errors', 'assist-accessibility' ); ?></th><td class="num"><?php echo esc_html( number_format_i18n( $assist_accessibility_counts['error'] ) ); ?></td></tr>
				<tr><th scope="row"><?php esc_html_e( 'Open warnings', 'assist-accessibility' ); ?></th><td class="num"><?php echo esc_html( number_format_i18n( $assist_accessibility_counts['warning'] ) ); ?></td></tr>
				<tr><th scope="row"><?php esc_html_e( 'Open notices', 'assist-accessibility' ); ?></th><td class="num"><?php echo esc_html( number_format_i18n( $assist_accessibility_counts['notice'] ) ); ?></td></tr>
				<tr><th scope="row"><?php esc_html_e( 'Open manual review items', 'assist-accessibility' ); ?></th><td class="num"><?php echo esc_html( number_format_i18n( $assist_accessibility_counts['manual_review'] ) ); ?></td></tr>
				<tr><th scope="row"><?php esc_html_e( 'Dismissed after review', 'assist-accessibility' ); ?></th><td class="num"><?php echo esc_html( number_format_i18n( $assist_accessibility_counts['dismissed'] ) ); ?></td></tr>
				<tr><th scope="row"><?php esc_html_e( 'Fixed (no longer detected)', 'assist-accessibility' ); ?></th><td class="num"><?php echo esc_html( number_format_i18n( $assist_accessibility_counts['resolved'] ) ); ?></td></tr>
				<tr><th scope="row"><?php esc_html_e( 'Content items scanned', 'assist-accessibility' ); ?></th><td class="num">
					<?php
					/* translators: 1: number of scanned content items, 2: number of content items in scope. */
					echo esc_html( sprintf( _x( '%1$s of %2$s', 'scanned content items', 'assist-accessibility' ), number_format_i18n( $assist_accessibility_summary['scanned'] ), number_format_i18n( $assist_accessibility_summary['in_scope'] ) ) );
					?>
				</td></tr>
			</tbody>
		</table>
	</section>

	<section class="assist-a11y-panel" aria-labelledby="assist-a11y-r-review">
		<h2 id="assist-a11y-r-review"><?php esc_html_e( 'Manual review and media', 'assist-accessibility' ); ?></h2>
		<table class="widefat striped assist-a11y-table">
			<tbody>
				<tr><th scope="row"><?php esc_html_e( 'Checklist items reviewed', 'assist-accessibility' ); ?></th><td class="num">
					<?php
					/* translators: 1: number of reviewed checklist items, 2: total checklist items. */
					echo esc_html( sprintf( _x( '%1$s of %2$s', 'reviewed checklist items', 'assist-accessibility' ), number_format_i18n( $assist_accessibility_review['total'] - $assist_accessibility_review['not_reviewed'] ), number_format_i18n( $assist_accessibility_review['total'] ) ) );
					?>
				</td></tr>
				<tr><th scope="row"><?php esc_html_e( 'Pass', 'assist-accessibility' ); ?></th><td class="num"><?php echo esc_html( number_format_i18n( $assist_accessibility_review['pass'] ) ); ?></td></tr>
				<tr><th scope="row"><?php esc_html_e( 'Needs attention', 'assist-accessibility' ); ?></th><td class="num"><?php echo esc_html( number_format_i18n( $assist_accessibility_review['needs_attention'] ) ); ?></td></tr>
				<tr><th scope="row"><?php esc_html_e( 'Not applicable', 'assist-accessibility' ); ?></th><td class="num"><?php echo esc_html( number_format_i18n( $assist_accessibility_review['not_applicable'] ) ); ?></td></tr>
				<tr><th scope="row"><?php esc_html_e( 'Images without default alt text', 'assist-accessibility' ); ?></th><td class="num">
					<?php
					/* translators: 1: number of images without alt text, 2: total images. */
					echo esc_html( sprintf( _x( '%1$s of %2$s', 'images without alt text', 'assist-accessibility' ), number_format_i18n( $assist_accessibility_summary['media']['missing'] ), number_format_i18n( $assist_accessibility_summary['media']['total'] ) ) );
					?>
				</td></tr>
			</tbody>
		</table>
	</section>
</div>

<h2><?php esc_html_e( 'Open findings by content type', 'assist-accessibility' ); ?></h2>
<?php if ( $assist_accessibility_summary['by_type'] ) : ?>
	<table class="widefat striped assist-a11y-table">
		<thead><tr>
			<th scope="col"><?php esc_html_e( 'Content type', 'assist-accessibility' ); ?></th>
			<th scope="col" class="num"><?php esc_html_e( 'Open issues', 'assist-accessibility' ); ?></th>
			<th scope="col" class="num"><?php esc_html_e( 'Content items affected', 'assist-accessibility' ); ?></th>
		</tr></thead>
		<tbody>
			<?php foreach ( $assist_accessibility_summary['by_type'] as $assist_accessibility_row ) : ?>
				<tr>
					<th scope="row"><a href="<?php echo esc_url( View::page_url( 'assist-accessibility-issues', array( 'content_type' => $assist_accessibility_row['type'] ) ) ); ?>"><?php echo esc_html( $assist_accessibility_row['label'] ); ?></a></th>
					<td class="num"><?php echo esc_html( number_format_i18n( $assist_accessibility_row['total'] ) ); ?></td>
					<td class="num"><?php echo esc_html( number_format_i18n( $assist_accessibility_row['content_items'] ) ); ?></td>
				</tr>
			<?php endforeach; ?>
		</tbody>
	</table>
<?php else : ?>
	<p><?php esc_html_e( 'No open automated findings.', 'assist-accessibility' ); ?></p>
<?php endif; ?>

<h2><?php esc_html_e( 'Most frequent open findings', 'assist-accessibility' ); ?></h2>
<?php if ( $assist_accessibility_summary['top_rules'] ) : ?>
	<table class="widefat striped assist-a11y-table">
		<thead><tr>
			<th scope="col"><?php esc_html_e( 'Check', 'assist-accessibility' ); ?></th>
			<th scope="col"><?php esc_html_e( 'Severity', 'assist-accessibility' ); ?></th>
			<th scope="col"><?php esc_html_e( 'WCAG', 'assist-accessibility' ); ?></th>
			<th scope="col" class="num"><?php esc_html_e( 'Open issues', 'assist-accessibility' ); ?></th>
			<th scope="col" class="num"><?php esc_html_e( 'Content items', 'assist-accessibility' ); ?></th>
		</tr></thead>
		<tbody>
			<?php foreach ( $assist_accessibility_summary['top_rules'] as $assist_accessibility_row ) : ?>
				<tr>
					<th scope="row"><a href="<?php echo esc_url( View::page_url( 'assist-accessibility-issues', array( 'rule' => $assist_accessibility_row['rule_id'] ) ) ); ?>"><?php echo esc_html( $assist_accessibility_row['title'] ); ?></a></th>
					<td><?php echo View::severity_badge( $assist_accessibility_row['severity'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in View::severity_badge(). ?></td>
					<td><?php echo esc_html( $assist_accessibility_row['wcag'] ); ?></td>
					<td class="num"><?php echo esc_html( number_format_i18n( $assist_accessibility_row['total'] ) ); ?></td>
					<td class="num"><?php echo esc_html( number_format_i18n( $assist_accessibility_row['content_items'] ) ); ?></td>
				</tr>
			<?php endforeach; ?>
		</tbody>
	</table>
<?php else : ?>
	<p><?php esc_html_e( 'No open automated findings.', 'assist-accessibility' ); ?></p>
<?php endif; ?>

<h2 id="assist-a11y-r-content"><?php esc_html_e( 'Content with open findings', 'assist-accessibility' ); ?></h2>
<?php if ( $view['content']['items'] ) : ?>
	<table class="widefat striped assist-a11y-table" aria-labelledby="assist-a11y-r-content">
		<thead><tr>
			<th scope="col"><?php esc_html_e( 'Content', 'assist-accessibility' ); ?></th>
			<th scope="col" class="num"><?php esc_html_e( 'Errors', 'assist-accessibility' ); ?></th>
			<th scope="col" class="num"><?php esc_html_e( 'Warnings', 'assist-accessibility' ); ?></th>
			<th scope="col" class="num"><?php esc_html_e( 'Notices', 'assist-accessibility' ); ?></th>
			<th scope="col" class="num"><?php esc_html_e( 'Manual review', 'assist-accessibility' ); ?></th>
			<th scope="col"><?php esc_html_e( 'Last detected', 'assist-accessibility' ); ?></th>
		</tr></thead>
		<tbody>
			<?php foreach ( $view['content']['items'] as $assist_accessibility_row ) : ?>
				<tr>
					<th scope="row">
						<a href="<?php echo esc_url( View::page_url( 'assist-accessibility-issues', array( 'content_id' => $assist_accessibility_row['content_id'] ) ) ); ?>"><?php echo esc_html( $assist_accessibility_row['title'] ); ?></a>
						<?php if ( '' !== $assist_accessibility_row['edit_url'] ) : ?>
							<span class="assist-a11y-muted">&middot; <a href="<?php echo esc_url( $assist_accessibility_row['edit_url'] ); ?>"><?php esc_html_e( 'Edit', 'assist-accessibility' ); ?><span class="screen-reader-text">: <?php echo esc_html( $assist_accessibility_row['title'] ); ?></span></a></span>
						<?php endif; ?>
					</th>
					<td class="num"><?php echo esc_html( number_format_i18n( $assist_accessibility_row['errors'] ) ); ?></td>
					<td class="num"><?php echo esc_html( number_format_i18n( $assist_accessibility_row['warnings'] ) ); ?></td>
					<td class="num"><?php echo esc_html( number_format_i18n( $assist_accessibility_row['notices'] ) ); ?></td>
					<td class="num"><?php echo esc_html( number_format_i18n( $assist_accessibility_row['manual_review'] ) ); ?></td>
					<td><?php echo esc_html( View::datetime( $assist_accessibility_row['last_detected'] ) ); ?></td>
				</tr>
			<?php endforeach; ?>
		</tbody>
	</table>
	<?php if ( $view['pages'] > 1 ) : ?>
		<nav class="assist-a11y-pagination" aria-label="<?php esc_attr_e( 'Content results pages', 'assist-accessibility' ); ?>">
			<?php
			echo wp_kses_post(
				paginate_links(
					array(
						'base'      => add_query_arg( 'paged', '%#%', View::page_url( 'assist-accessibility-reports' ) ),
						'format'    => '',
						'current'   => $view['paged'],
						'total'     => $view['pages'],
						'prev_text' => __( '&laquo; Previous', 'assist-accessibility' ),
						'next_text' => __( 'Next &raquo;', 'assist-accessibility' ),
					)
				)
			);
			?>
		</nav>
	<?php endif; ?>
<?php else : ?>
	<p><?php esc_html_e( 'No content has open automated findings.', 'assist-accessibility' ); ?></p>
<?php endif; ?>
