<?php
/**
 * Dashboard template.
 *
 * @package AssistPress\AssistAccessibility
 *
 * @var array $view Prepared by DashboardPage::render_body().
 */

use AssistPress\AssistAccessibility\Admin\View;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$assist_accessibility_counts = $view['counts'];
$assist_accessibility_cards  = array(
	'error'         => __( 'Errors', 'assist-accessibility' ),
	'warning'       => __( 'Warnings', 'assist-accessibility' ),
	'notice'        => __( 'Notices', 'assist-accessibility' ),
	'manual_review' => __( 'Manual review', 'assist-accessibility' ),
);
?>
<?php View::automated_testing_note(); ?>

<h2><?php esc_html_e( 'Open automated findings', 'assist-accessibility' ); ?></h2>
<ul class="assist-a11y-cards">
	<?php foreach ( $assist_accessibility_cards as $assist_accessibility_severity => $assist_accessibility_label ) : ?>
		<li class="assist-a11y-card assist-a11y-card--<?php echo esc_attr( $assist_accessibility_severity ); ?>">
			<a href="<?php echo esc_url( View::page_url( 'assist-accessibility-issues', array( 'severity' => $assist_accessibility_severity ) ) ); ?>">
				<span class="assist-a11y-card__value"><?php echo esc_html( number_format_i18n( $assist_accessibility_counts[ $assist_accessibility_severity ] ) ); ?></span>
				<span class="assist-a11y-card__label"><?php echo esc_html( $assist_accessibility_label ); ?></span>
			</a>
		</li>
	<?php endforeach; ?>
	<li class="assist-a11y-card assist-a11y-card--dismissed">
		<a href="<?php echo esc_url( View::page_url( 'assist-accessibility-issues', array( 'status' => 'dismissed' ) ) ); ?>">
			<span class="assist-a11y-card__value"><?php echo esc_html( number_format_i18n( $assist_accessibility_counts['dismissed'] ) ); ?></span>
			<span class="assist-a11y-card__label"><?php esc_html_e( 'Dismissed', 'assist-accessibility' ); ?></span>
		</a>
	</li>
	<li class="assist-a11y-card assist-a11y-card--resolved">
		<a href="<?php echo esc_url( View::page_url( 'assist-accessibility-issues', array( 'status' => 'resolved' ) ) ); ?>">
			<span class="assist-a11y-card__value"><?php echo esc_html( number_format_i18n( $assist_accessibility_counts['resolved'] ) ); ?></span>
			<span class="assist-a11y-card__label"><?php esc_html_e( 'Fixed (no longer detected)', 'assist-accessibility' ); ?></span>
		</a>
	</li>
</ul>

<div class="assist-a11y-grid">
	<section class="assist-a11y-panel" aria-labelledby="assist-a11y-coverage-heading">
		<h2 id="assist-a11y-coverage-heading"><?php esc_html_e( 'Scan coverage', 'assist-accessibility' ); ?></h2>
		<p>
			<?php
			echo esc_html(
				sprintf(
					/* translators: 1: number of scanned items, 2: number of items in scope. */
					__( '%1$s of %2$s content items in scope have been scanned at least once.', 'assist-accessibility' ),
					number_format_i18n( $view['scanned'] ),
					number_format_i18n( $view['in_scope'] )
				)
			);
			?>
		</p>
		<?php if ( ! empty( $view['progress']['active'] ) ) : ?>
			<p>
				<?php
				echo esc_html(
					sprintf(
						/* translators: 1: processed count, 2: total count. */
						__( 'A scan is in progress: %1$s of %2$s items processed.', 'assist-accessibility' ),
						number_format_i18n( $view['progress']['processed'] ),
						number_format_i18n( $view['progress']['total'] )
					)
				);
				?>
			</p>
		<?php elseif ( $view['last_scan'] ) : ?>
			<p>
				<?php
				echo esc_html(
					sprintf(
						/* translators: 1: scan label, 2: date/time, 3: items processed. */
						__( 'Last run: %1$s, finished %2$s (%3$s items).', 'assist-accessibility' ),
						$view['last_scan']['label'],
						View::timestamp( $view['last_scan']['finished'] ),
						number_format_i18n( $view['last_scan']['processed'] )
					)
				);
				if ( ! empty( $view['last_scan']['cancelled'] ) ) {
					echo ' ' . esc_html__( '(cancelled before completion)', 'assist-accessibility' );
				}
				?>
			</p>
		<?php else : ?>
			<p><?php esc_html_e( 'No full-site scan has been run yet.', 'assist-accessibility' ); ?></p>
		<?php endif; ?>
		<p class="assist-a11y-note"><?php esc_html_e( 'Content scans cover post content only. Theme templates, menus, widgets, shortcodes and dynamic blocks are not included; use front-end diagnostics to check a full rendered page.', 'assist-accessibility' ); ?></p>
		<p><a class="button button-primary" href="<?php echo esc_url( View::page_url( 'assist-accessibility-scan' ) ); ?>"><?php esc_html_e( 'Go to Accessibility Scan', 'assist-accessibility' ); ?></a></p>
	</section>

	<section class="assist-a11y-panel" aria-labelledby="assist-a11y-review-heading">
		<h2 id="assist-a11y-review-heading"><?php esc_html_e( 'Manual review', 'assist-accessibility' ); ?></h2>
		<?php $assist_accessibility_review = $view['review']; ?>
		<p>
			<?php
			echo esc_html(
				sprintf(
					/* translators: 1: reviewed items, 2: total items. */
					__( '%1$s of %2$s checklist items reviewed.', 'assist-accessibility' ),
					number_format_i18n( $assist_accessibility_review['total'] - $assist_accessibility_review['not_reviewed'] ),
					number_format_i18n( $assist_accessibility_review['total'] )
				)
			);
			?>
		</p>
		<ul class="assist-a11y-inline-stats">
			<li>
				<?php
				/* translators: %s: count. */
				echo esc_html( sprintf( __( 'Pass: %s', 'assist-accessibility' ), number_format_i18n( $assist_accessibility_review['pass'] ) ) );
				?>
			</li>
			<li>
				<?php
				/* translators: %s: count. */
				echo esc_html( sprintf( __( 'Needs attention: %s', 'assist-accessibility' ), number_format_i18n( $assist_accessibility_review['needs_attention'] ) ) );
				?>
			</li>
			<li>
				<?php
				/* translators: %s: count. */
				echo esc_html( sprintf( __( 'Not applicable: %s', 'assist-accessibility' ), number_format_i18n( $assist_accessibility_review['not_applicable'] ) ) );
				?>
			</li>
		</ul>
		<p><a class="button" href="<?php echo esc_url( View::page_url( 'assist-accessibility-manual-review' ) ); ?>"><?php esc_html_e( 'Open the checklist', 'assist-accessibility' ); ?></a></p>
	</section>

	<section class="assist-a11y-panel" aria-labelledby="assist-a11y-media-heading">
		<h2 id="assist-a11y-media-heading"><?php esc_html_e( 'Media Library', 'assist-accessibility' ); ?></h2>
		<p>
			<?php
			echo esc_html(
				sprintf(
					/* translators: 1: images without alt, 2: total images. */
					__( '%1$s of %2$s images have no default alt text.', 'assist-accessibility' ),
					number_format_i18n( $view['media']['missing'] ),
					number_format_i18n( $view['media']['total'] )
				)
			);
			?>
		</p>
		<p><a class="button" href="<?php echo esc_url( View::page_url( 'assist-accessibility-media' ) ); ?>"><?php esc_html_e( 'Review image alt text', 'assist-accessibility' ); ?></a></p>
	</section>

	<section class="assist-a11y-panel" aria-labelledby="assist-a11y-tools-heading">
		<h2 id="assist-a11y-tools-heading"><?php esc_html_e( 'Fixes and statement', 'assist-accessibility' ); ?></h2>
		<p>
			<?php
			echo esc_html(
				sprintf(
					/* translators: 1: enabled fixes, 2: available fixes. */
					__( '%1$s of %2$s automatic fixes are enabled.', 'assist-accessibility' ),
					number_format_i18n( $view['fixes_enabled'] ),
					number_format_i18n( $view['fixes_total'] )
				)
			);
			?>
		</p>
		<p>
			<?php
			$assist_accessibility_status = $view['statement_id'] ? get_post_status_object( (string) get_post_status( $view['statement_id'] ) ) : null;
			if ( $assist_accessibility_status ) {
				echo esc_html(
					sprintf(
						/* translators: %s: post status label, e.g. "Draft". */
						__( 'Accessibility statement page: %s.', 'assist-accessibility' ),
						$assist_accessibility_status->label
					)
				);
			} else {
				esc_html_e( 'No accessibility statement page yet.', 'assist-accessibility' );
			}
			?>
		</p>
		<p>
			<a class="button" href="<?php echo esc_url( View::page_url( 'assist-accessibility-fixes' ) ); ?>"><?php esc_html_e( 'Accessibility fixes', 'assist-accessibility' ); ?></a>
			<a class="button" href="<?php echo esc_url( View::page_url( 'assist-accessibility-statement' ) ); ?>"><?php esc_html_e( 'Accessibility statement', 'assist-accessibility' ); ?></a>
		</p>
	</section>
</div>

<h2><?php esc_html_e( 'Most frequent open findings', 'assist-accessibility' ); ?></h2>
<?php if ( $view['top_rules'] ) : ?>
	<table class="widefat striped assist-a11y-table">
		<thead>
			<tr>
				<th scope="col"><?php esc_html_e( 'Check', 'assist-accessibility' ); ?></th>
				<th scope="col"><?php esc_html_e( 'Severity', 'assist-accessibility' ); ?></th>
				<th scope="col" class="num"><?php esc_html_e( 'Open issues', 'assist-accessibility' ); ?></th>
				<th scope="col" class="num"><?php esc_html_e( 'Content items', 'assist-accessibility' ); ?></th>
			</tr>
		</thead>
		<tbody>
			<?php foreach ( $view['top_rules'] as $assist_accessibility_row ) : ?>
				<tr>
					<th scope="row"><a href="<?php echo esc_url( View::page_url( 'assist-accessibility-issues', array( 'rule' => $assist_accessibility_row['rule_id'] ) ) ); ?>"><?php echo esc_html( $assist_accessibility_row['title'] ); ?></a></th>
					<td><?php echo View::severity_badge( $assist_accessibility_row['severity'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in View::severity_badge(). ?></td>
					<td class="num"><?php echo esc_html( number_format_i18n( $assist_accessibility_row['total'] ) ); ?></td>
					<td class="num"><?php echo esc_html( number_format_i18n( $assist_accessibility_row['content_items'] ) ); ?></td>
				</tr>
			<?php endforeach; ?>
		</tbody>
	</table>
<?php else : ?>
	<p><?php esc_html_e( 'No open automated findings. That is a good sign, but it is not proof of accessibility: keep going with the manual review checklist.', 'assist-accessibility' ); ?></p>
<?php endif; ?>
