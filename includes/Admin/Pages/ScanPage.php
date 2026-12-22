<?php
/**
 * Accessibility Scan: full-site (batched) and single-item scans.
 *
 * @package AssistPress\AssistAccessibility
 */

namespace AssistPress\AssistAccessibility\Admin\Pages;

use AssistPress\AssistAccessibility\Admin\View;
use AssistPress\AssistAccessibility\Database\IssuesRepository;
use AssistPress\AssistAccessibility\Scanner\Engine\ScanScheduler;
use AssistPress\AssistAccessibility\Support\Options;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Scan screen.
 */
final class ScanPage extends AbstractPage {

	/**
	 * Slug.
	 *
	 * @return string
	 */
	public function slug() {
		return 'assist-accessibility-scan';
	}

	/**
	 * Title.
	 *
	 * @return string
	 */
	public function title() {
		return __( 'Accessibility Scan', 'assist-accessibility' );
	}

	/**
	 * Enqueue the scan driver.
	 *
	 * @return void
	 */
	public function enqueue() {
		wp_enqueue_script( 'assist-accessibility-scan', ASSIST_ACCESSIBILITY_URL . 'assets/js/admin-scan.js', array(), ASSIST_ACCESSIBILITY_VERSION, true );
		wp_localize_script(
			'assist-accessibility-scan',
			'assistA11yScan',
			array(
				'ajaxUrl'   => admin_url( 'admin-ajax.php' ),
				'nonce'     => wp_create_nonce( 'assist_a11y_scan' ),
				'progress'  => $this->plugin->batch()->get_progress(),
				// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only UI flag set by our own bulk-action redirect.
				'autoStart' => isset( $_GET['autostart'] ) && '1' === $_GET['autostart'],
				'issuesUrl' => View::page_url( 'assist-accessibility-issues' ),
				'i18n'      => array(
					'starting'   => __( 'Starting scan…', 'assist-accessibility' ),
					/* translators: 1: processed items, 2: total items, 3: percent. */
					'progress'   => __( 'Scanned %1$s of %2$s items (%3$s%%).', 'assist-accessibility' ),
					/* translators: 1: processed items, 2: new or reopened issues, 3: issues no longer detected. */
					'done'       => __( 'Scan complete: %1$s items scanned, %2$s new or reopened issues, %3$s issues no longer detected.', 'assist-accessibility' ),
					'cancelled'  => __( 'Scan cancelled. Results for items already scanned are kept.', 'assist-accessibility' ),
					'busy'       => __( 'Another scan batch is running (another tab or WP-Cron). Waiting…', 'assist-accessibility' ),
					'background' => __( 'The scan will continue in the background via WP-Cron. You can leave this page.', 'assist-accessibility' ),
					'error'      => __( 'The scan request failed. You can resume it, or continue it in the background.', 'assist-accessibility' ),
					'viewIssues' => __( 'View issues', 'assist-accessibility' ),
				),
			)
		);
	}

	/**
	 * Render.
	 *
	 * @return void
	 */
	protected function render_body() {
		$types = array();
		foreach ( (array) Options::get( 'content_types', array() ) as $type ) {
			$object = get_post_type_object( $type );
			if ( $object ) {
				$types[] = $object->labels->name;
			}
		}

		$recent = new \WP_Query(
			array(
				'post_type'           => (array) Options::get( 'content_types', array() ),
				'post_status'         => ScanScheduler::statuses(),
				'posts_per_page'      => 10,
				'orderby'             => 'modified',
				'order'               => 'DESC',
				'no_found_rows'       => true,
				'ignore_sticky_posts' => true,
			)
		);

		View::template(
			'scan',
			array(
				'types'      => $types,
				'statuses'   => ScanScheduler::statuses(),
				'progress'   => $this->plugin->batch()->get_progress(),
				'last_scan'  => $this->plugin->batch()->last_summary(),
				'recent'     => $recent->posts,
				'scan_meta'  => IssuesRepository::META_LAST_SCAN,
				'batch_size' => (int) Options::get( 'batch_size', 10 ),
				'rendered'   => \AssistPress\AssistAccessibility\Scanner\Rendered\RenderedPageScanner::report(),
			)
		);
	}
}
