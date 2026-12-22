<?php
/**
 * Reports: site summary, per-content results and CSV export.
 *
 * @package AssistPress\AssistAccessibility
 */

namespace AssistPress\AssistAccessibility\Admin\Pages;

use AssistPress\AssistAccessibility\Admin\View;
use AssistPress\AssistAccessibility\Reports\ReportsService;
use AssistPress\AssistAccessibility\Support\Options;
use AssistPress\AssistAccessibility\Support\Request;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Reports screen.
 */
final class ReportsPage extends AbstractPage {

	const PER_PAGE = 20;

	/**
	 * Slug.
	 *
	 * @return string
	 */
	public function slug() {
		return 'assist-accessibility-reports';
	}

	/**
	 * Title.
	 *
	 * @return string
	 */
	public function title() {
		return __( 'Reports', 'assist-accessibility' );
	}

	/**
	 * Render.
	 *
	 * @return void
	 */
	protected function render_body() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only pagination.
		$paged   = isset( $_GET['paged'] ) ? max( 1, Request::positive_int( sanitize_text_field( wp_unslash( $_GET['paged'] ) ) ) ) : 1;
		$service = new ReportsService( $this->plugin );
		$content = $service->content_page( self::PER_PAGE, $paged );

		View::template(
			'reports',
			array(
				'summary'           => $service->site_summary(),
				'content'           => $content,
				'paged'             => $paged,
				'pages'             => (int) ceil( $content['total'] / self::PER_PAGE ),
				'include_dismissed' => (bool) Options::get( 'export_include_dismissed', false ),
				'include_resolved'  => (bool) Options::get( 'export_include_resolved', false ),
			)
		);
	}
}
