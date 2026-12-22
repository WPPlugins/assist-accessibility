<?php
/**
 * Media Accessibility: review and edit default alt text for images.
 *
 * @package AssistPress\AssistAccessibility
 */

namespace AssistPress\AssistAccessibility\Admin\Pages;

use AssistPress\AssistAccessibility\Admin\ListTables\MediaListTable;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Media Accessibility screen.
 */
final class MediaPage extends AbstractPage {

	/**
	 * Slug.
	 *
	 * @return string
	 */
	public function slug() {
		return 'assist-accessibility-media';
	}

	/**
	 * Title.
	 *
	 * @return string
	 */
	public function title() {
		return __( 'Media Accessibility', 'assist-accessibility' );
	}

	/**
	 * Only people who can upload files work with the Media Library.
	 *
	 * @return string
	 */
	public function capability() {
		return 'upload_files';
	}

	/**
	 * Screen options.
	 *
	 * @return void
	 */
	public function load() {
		add_screen_option(
			'per_page',
			array(
				'label'   => __( 'Images per page', 'assist-accessibility' ),
				'default' => 20,
				'option'  => MediaListTable::PER_PAGE_OPTION,
			)
		);
	}

	/**
	 * Render.
	 *
	 * @return void
	 */
	protected function render_body() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only view and search parameters.
		$missing_only = isset( $_GET['view'] ) && 'missing' === $_GET['view'];
		$search       = isset( $_GET['s'] ) && is_string( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '';
		// phpcs:enable WordPress.Security.NonceVerification.Recommended

		$table = new MediaListTable( $missing_only, $search );
		$table->prepare_items();

		echo '<p>' . esc_html__( 'This is the default alt text stored with each image. WordPress uses it when an image is inserted, but the alt text in each post can differ, so post content is checked separately by the scanner. An empty default is fine for purely decorative images.', 'assist-accessibility' ) . '</p>';
		echo '<p class="assist-a11y-note">' . esc_html__( 'Automated checks can only spot missing, filename-like, generic or very long alt text. Whether alt text actually describes the image always needs a person.', 'assist-accessibility' ) . '</p>';

		$table->views();

		echo '<form method="get">';
		echo '<input type="hidden" name="page" value="' . esc_attr( $this->slug() ) . '">';
		if ( $missing_only ) {
			echo '<input type="hidden" name="view" value="missing">';
		}
		$table->search_box( __( 'Search images', 'assist-accessibility' ), 'assist-a11y-media' );
		$table->display();
		echo '</form>';

		$table->print_row_forms();
	}
}
