<?php
/**
 * Scan screen template.
 *
 * @package AssistPress\AssistAccessibility
 *
 * @var array $view Prepared by ScanPage::render_body().
 */

use AssistPress\AssistAccessibility\Admin\View;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$assist_accessibility_progress = $view['progress'];
?>
<?php View::automated_testing_note(); ?>

<section class="assist-a11y-panel" id="assist-a11y-scan" aria-labelledby="assist-a11y-full-scan-heading">
	<h2 id="assist-a11y-full-scan-heading"><?php esc_html_e( 'Full-site scan', 'assist-accessibility' ); ?></h2>
	<p>
		<?php
		if ( $view['types'] ) {
			echo esc_html(
				sprintf(
					/* translators: 1: content type names, 2: post statuses. */
					__( 'Scans every item of these content types: %1$s (statuses: %2$s). Change the scope in Settings.', 'assist-accessibility' ),
					implode( ', ', $view['types'] ),
					implode( ', ', $view['statuses'] )
				)
			);
		} else {
			esc_html_e( 'No content types are selected for scanning. Choose them in Settings > General.', 'assist-accessibility' );
		}
		?>
	</p>
	<p>
		<?php
		echo esc_html(
			sprintf(
				/* translators: %s: batch size. */
				__( 'Items are scanned in batches of %s so large sites never time out. You can cancel at any time; results for scanned items are kept.', 'assist-accessibility' ),
				number_format_i18n( $view['batch_size'] )
			)
		);
		?>
	</p>

	<div class="assist-a11y-scan-controls">
		<button type="button" class="button button-primary" data-assist-a11y-action="start" <?php disabled( empty( $view['types'] ) ); ?>><?php esc_html_e( 'Start full-site scan', 'assist-accessibility' ); ?></button>
		<button type="button" class="button" data-assist-a11y-action="resume" hidden><?php esc_html_e( 'Resume scan', 'assist-accessibility' ); ?></button>
		<button type="button" class="button" data-assist-a11y-action="cancel" hidden><?php esc_html_e( 'Cancel scan', 'assist-accessibility' ); ?></button>
		<button type="button" class="button" data-assist-a11y-action="background" hidden><?php esc_html_e( 'Continue in background', 'assist-accessibility' ); ?></button>
	</div>

	<div class="assist-a11y-progress" data-assist-a11y-progress <?php echo empty( $assist_accessibility_progress['active'] ) ? 'hidden' : ''; ?>>
		<label for="assist-a11y-progress-bar"><?php esc_html_e( 'Scan progress', 'assist-accessibility' ); ?></label>
		<progress id="assist-a11y-progress-bar" max="100" value="<?php echo esc_attr( (string) $assist_accessibility_progress['percent'] ); ?>"><?php echo esc_html( $assist_accessibility_progress['percent'] . '%' ); ?></progress>
		<p class="assist-a11y-progress__text" data-assist-a11y-progress-text></p>
	</div>
	<div class="screen-reader-text" role="status" aria-live="polite" data-assist-a11y-live></div>

	<noscript>
		<p><?php esc_html_e( 'JavaScript is needed to run the scan from this page. Without it, start the scan in the background:', 'assist-accessibility' ); ?></p>
	</noscript>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="assist-a11y-inline-form">
		<input type="hidden" name="action" value="assist_a11y_background_scan">
		<?php View::nonce_fields( 'assist_a11y_background_scan' ); ?>
		<button type="submit" class="button-link" <?php disabled( empty( $view['types'] ) ); ?>><?php esc_html_e( 'Run the full-site scan in the background (WP-Cron)', 'assist-accessibility' ); ?></button>
	</form>
</section>

<section class="assist-a11y-panel" aria-labelledby="assist-a11y-last-scan-heading">
	<h2 id="assist-a11y-last-scan-heading"><?php esc_html_e( 'Last completed run', 'assist-accessibility' ); ?></h2>
	<?php if ( $view['last_scan'] ) : ?>
		<?php $assist_accessibility_last = $view['last_scan']; ?>
		<dl class="assist-a11y-dl">
			<dt><?php esc_html_e( 'Run', 'assist-accessibility' ); ?></dt>
			<dd><?php echo esc_html( $assist_accessibility_last['label'] ); ?><?php echo $assist_accessibility_last['cancelled'] ? ' ' . esc_html__( '(cancelled)', 'assist-accessibility' ) : ''; ?></dd>
			<dt><?php esc_html_e( 'Finished', 'assist-accessibility' ); ?></dt>
			<dd><?php echo esc_html( View::timestamp( $assist_accessibility_last['finished'] ) ); ?></dd>
			<dt><?php esc_html_e( 'Items scanned', 'assist-accessibility' ); ?></dt>
			<dd><?php echo esc_html( number_format_i18n( $assist_accessibility_last['processed'] ) ); ?></dd>
			<dt><?php esc_html_e( 'New or reopened issues', 'assist-accessibility' ); ?></dt>
			<dd><?php echo esc_html( number_format_i18n( $assist_accessibility_last['new_issues'] ) ); ?></dd>
			<dt><?php esc_html_e( 'Issues no longer detected', 'assist-accessibility' ); ?></dt>
			<dd><?php echo esc_html( number_format_i18n( $assist_accessibility_last['resolved_issues'] ) ); ?></dd>
			<dt><?php esc_html_e( 'Items that could not be scanned', 'assist-accessibility' ); ?></dt>
			<dd><?php echo esc_html( number_format_i18n( $assist_accessibility_last['error_count'] ) ); ?></dd>
		</dl>
	<?php else : ?>
		<p><?php esc_html_e( 'No full-site scan has finished yet.', 'assist-accessibility' ); ?></p>
	<?php endif; ?>
	<?php if ( ! empty( $assist_accessibility_progress['errors'] ) ) : ?>
		<h3><?php esc_html_e( 'Items with scan errors', 'assist-accessibility' ); ?></h3>
		<ul>
			<?php foreach ( $assist_accessibility_progress['errors'] as $assist_accessibility_error ) : ?>
				<li>
					<?php
					/* translators: 1: post ID, 2: error message. */
					echo esc_html( sprintf( __( 'ID %1$d: %2$s', 'assist-accessibility' ), $assist_accessibility_error['post_id'], $assist_accessibility_error['message'] ) );
					?>
				</li>
			<?php endforeach; ?>
		</ul>
	<?php endif; ?>
</section>

<section class="assist-a11y-panel" aria-labelledby="assist-a11y-rendered-heading">
	<h2 id="assist-a11y-rendered-heading"><?php esc_html_e( 'Rendered page check', 'assist-accessibility' ); ?></h2>
	<p><?php esc_html_e( 'Content scans read what is stored in the editor. This check downloads a few pages the way a visitor receives them (theme templates, menus, widgets, shortcodes and dynamic blocks included) and checks the complete markup, including the page title, language, zoom and main landmark.', 'assist-accessibility' ); ?></p>
	<p class="description"><?php esc_html_e( 'Up to 8 pages from this site only: the home page, the latest item of each content type selected for scanning, one archive, search results and the "page not found" page. Pages are fetched as a logged-out visitor, so private content is never included, and page caching can affect what is checked. It runs only when you start it and may take up to a minute. Results are kept separately from content issues.', 'assist-accessibility' ); ?></p>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<input type="hidden" name="action" value="assist_a11y_rendered_scan">
		<?php View::nonce_fields( 'assist_a11y_rendered_scan' ); ?>
		<?php submit_button( __( 'Check rendered pages', 'assist-accessibility' ), 'secondary', 'submit', false, array( 'id' => 'assist-a11y-rendered-submit' ) ); ?>
	</form>
	<?php $assist_accessibility_rendered = $view['rendered']; ?>
	<?php if ( $assist_accessibility_rendered ) : ?>
		<p>
			<?php
			echo esc_html(
				sprintf(
					/* translators: 1: date and time, 2: pages checked, 3: pages in the sample, 4: seconds. */
					__( 'Last check: %1$s. %2$d of %3$d pages checked in %4$s seconds.', 'assist-accessibility' ),
					wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), (int) $assist_accessibility_rendered['generated'] ),
					(int) $assist_accessibility_rendered['checked'],
					count( $assist_accessibility_rendered['pages'] ),
					number_format_i18n( (float) $assist_accessibility_rendered['duration'], 1 )
				)
			);
			?>
		</p>
		<table class="widefat striped assist-a11y-table">
			<caption><?php esc_html_e( 'Pages checked', 'assist-accessibility' ); ?></caption>
			<thead><tr>
				<th scope="col"><?php esc_html_e( 'Page', 'assist-accessibility' ); ?></th>
				<th scope="col"><?php esc_html_e( 'Result', 'assist-accessibility' ); ?></th>
				<th scope="col" class="num"><?php esc_html_e( 'Findings', 'assist-accessibility' ); ?></th>
			</tr></thead>
			<tbody>
				<?php foreach ( $assist_accessibility_rendered['pages'] as $assist_accessibility_page ) : ?>
					<tr>
						<th scope="row"><a href="<?php echo esc_url( $assist_accessibility_page['url'] ); ?>"><?php echo esc_html( $assist_accessibility_page['label'] ); ?></a></th>
						<td>
							<?php
							if ( '' !== $assist_accessibility_page['error'] ) {
								echo esc_html( $assist_accessibility_page['error'] );
							} else {
								/* translators: %d: HTTP status code. */
								echo esc_html( sprintf( __( 'Checked (HTTP %d)', 'assist-accessibility' ), (int) $assist_accessibility_page['status'] ) );
							}
							?>
						</td>
						<td class="num"><?php echo esc_html( number_format_i18n( (int) $assist_accessibility_page['findings'] ) ); ?></td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
		<h3><?php esc_html_e( 'Findings on rendered pages', 'assist-accessibility' ); ?></h3>
		<?php if ( ! $assist_accessibility_rendered['findings'] ) : ?>
			<p><?php esc_html_e( 'No automated findings on the checked pages. Automated checks find only some barriers; test the pages with a keyboard and a screen reader too.', 'assist-accessibility' ); ?></p>
		<?php else : ?>
			<table class="widefat striped assist-a11y-table">
				<caption><?php esc_html_e( 'Findings, site-wide first (site-wide: also on the "page not found" page or on several different items, so it comes from the theme or a plugin)', 'assist-accessibility' ); ?></caption>
				<thead><tr>
					<th scope="col"><?php esc_html_e( 'Check', 'assist-accessibility' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Severity', 'assist-accessibility' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Where', 'assist-accessibility' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Example', 'assist-accessibility' ); ?></th>
				</tr></thead>
				<tbody>
					<?php foreach ( $assist_accessibility_rendered['findings'] as $assist_accessibility_finding ) : ?>
						<tr>
							<th scope="row">
								<?php echo esc_html( $assist_accessibility_finding['title'] ); ?>
								<?php if ( '' !== $assist_accessibility_finding['wcag'] ) : ?>
									<br><span class="assist-a11y-muted"><?php echo esc_html( 'WCAG ' . $assist_accessibility_finding['wcag'] . ' (' . $assist_accessibility_finding['wcag_level'] . ')' ); ?></span>
								<?php endif; ?>
							</th>
							<td><?php echo View::severity_badge( $assist_accessibility_finding['severity'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in View::severity_badge(). ?></td>
							<td>
								<?php if ( $assist_accessibility_finding['site_wide'] ) : ?>
									<?php
									/* translators: %d: number of pages. */
									echo esc_html( sprintf( _n( 'Site-wide (%d page)', 'Site-wide (%d pages)', (int) $assist_accessibility_finding['page_count'], 'assist-accessibility' ), (int) $assist_accessibility_finding['page_count'] ) );
									?>
								<?php else : ?>
									<?php
									$assist_accessibility_links = array();
									foreach ( $assist_accessibility_finding['pages'] as $assist_accessibility_url => $assist_accessibility_label ) {
										$assist_accessibility_links[] = '<a href="' . esc_url( $assist_accessibility_url ) . '">' . esc_html( $assist_accessibility_label ) . '</a>';
									}
									echo wp_kses_post( implode( ', ', $assist_accessibility_links ) );
									?>
								<?php endif; ?>
							</td>
							<td><code class="assist-a11y-snippet"><?php echo esc_html( $assist_accessibility_finding['element_html'] ); ?></code><br><?php echo esc_html( $assist_accessibility_finding['message'] ); ?></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
			<?php if ( ! empty( $assist_accessibility_rendered['truncated'] ) ) : ?>
				<p class="description"><?php esc_html_e( 'Only the first 300 findings are shown.', 'assist-accessibility' ); ?></p>
			<?php endif; ?>
		<?php endif; ?>
	<?php endif; ?>
</section>

<section class="assist-a11y-panel" aria-labelledby="assist-a11y-single-heading">
	<h2 id="assist-a11y-single-heading"><?php esc_html_e( 'Scan a single item', 'assist-accessibility' ); ?></h2>
	<p><?php esc_html_e( 'Recently modified content in scope. Any item can also be scanned from its row in the Posts/Pages list or from the editor.', 'assist-accessibility' ); ?></p>
	<?php if ( $view['recent'] ) : ?>
		<table class="widefat striped assist-a11y-table">
			<thead>
				<tr>
					<th scope="col"><?php esc_html_e( 'Title', 'assist-accessibility' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Type', 'assist-accessibility' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Last scan', 'assist-accessibility' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Open issues', 'assist-accessibility' ); ?></th>
					<th scope="col"><span class="screen-reader-text"><?php esc_html_e( 'Actions', 'assist-accessibility' ); ?></span></th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( $view['recent'] as $assist_accessibility_post ) : ?>
					<?php
					$assist_accessibility_meta  = get_post_meta( $assist_accessibility_post->ID, $view['scan_meta'], true );
					$assist_accessibility_total = is_array( $assist_accessibility_meta ) ? array_sum( (array) $assist_accessibility_meta['counts'] ) : null;
					$assist_accessibility_title = get_the_title( $assist_accessibility_post );
					$assist_accessibility_type  = get_post_type_object( $assist_accessibility_post->post_type );
					?>
					<tr>
						<th scope="row"><?php echo esc_html( '' !== $assist_accessibility_title ? $assist_accessibility_title : __( '(no title)', 'assist-accessibility' ) ); ?></th>
						<td><?php echo esc_html( $assist_accessibility_type ? $assist_accessibility_type->labels->singular_name : $assist_accessibility_post->post_type ); ?></td>
						<td><?php echo esc_html( is_array( $assist_accessibility_meta ) ? View::timestamp( $assist_accessibility_meta['timestamp'] ) : __( 'Not scanned', 'assist-accessibility' ) ); ?></td>
						<td>
							<?php if ( null === $assist_accessibility_total ) : ?>
								&mdash;
							<?php else : ?>
								<a href="<?php echo esc_url( View::page_url( 'assist-accessibility-issues', array( 'content_id' => $assist_accessibility_post->ID ) ) ); ?>"><?php echo esc_html( number_format_i18n( $assist_accessibility_total ) ); ?></a>
							<?php endif; ?>
						</td>
						<td>
							<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
								<input type="hidden" name="action" value="assist_a11y_scan_item">
								<input type="hidden" name="post_id" value="<?php echo esc_attr( (string) $assist_accessibility_post->ID ); ?>">
								<?php View::nonce_fields( 'assist_a11y_scan_item_' . $assist_accessibility_post->ID ); ?>
								<button type="submit" class="button button-small">
									<?php esc_html_e( 'Scan now', 'assist-accessibility' ); ?>
									<span class="screen-reader-text">: <?php echo esc_html( $assist_accessibility_title ); ?></span>
								</button>
							</form>
						</td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	<?php else : ?>
		<p><?php esc_html_e( 'No content found in the scan scope.', 'assist-accessibility' ); ?></p>
	<?php endif; ?>
</section>
