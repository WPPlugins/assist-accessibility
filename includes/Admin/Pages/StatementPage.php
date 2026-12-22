<?php
/**
 * Accessibility Statement: generator, preview and draft page creation.
 *
 * @package AssistPress\AssistAccessibility
 */

namespace AssistPress\AssistAccessibility\Admin\Pages;

use AssistPress\AssistAccessibility\Admin\View;
use AssistPress\AssistAccessibility\Statement\StatementGenerator;
use AssistPress\AssistAccessibility\Support\Options;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Statement screen.
 */
final class StatementPage extends AbstractPage {

	/**
	 * Slug.
	 *
	 * @return string
	 */
	public function slug() {
		return 'assist-accessibility-statement';
	}

	/**
	 * Title.
	 *
	 * @return string
	 */
	public function title() {
		return __( 'Accessibility Statement', 'assist-accessibility' );
	}

	/**
	 * View data for the shared statement form partial.
	 *
	 * @return array
	 */
	public static function form_view() {
		return array(
			'statement' => (array) Options::get( 'statement', array() ),
			'statuses'  => StatementGenerator::status_labels(),
			'standards' => StatementGenerator::standard_labels(),
			'methods'   => StatementGenerator::method_labels(),
		);
	}

	/**
	 * Render.
	 *
	 * @return void
	 */
	protected function render_body() {
		$statement = (array) Options::get( 'statement', array() );
		$page_id   = isset( $statement['page_id'] ) ? (int) $statement['page_id'] : 0;
		$page      = $page_id ? get_post( $page_id ) : null;

		echo '<p>' . esc_html__( 'An accessibility statement tells visitors how accessible your site is, what you know does not work yet, and how to reach you. Describe your real situation: the generator never claims conformance you have not established.', 'assist-accessibility' ) . '</p>';
		echo '<p class="assist-a11y-note">' . esc_html__( 'This is not legal advice. Requirements differ by country and sector; check which rules apply to your organisation.', 'assist-accessibility' ) . '</p>';

		View::template( 'statement-form', self::form_view() );

		echo '<section class="assist-a11y-panel" aria-labelledby="assist-a11y-preview-heading">';
		echo '<h2 id="assist-a11y-preview-heading">' . esc_html__( 'Preview', 'assist-accessibility' ) . '</h2>';
		echo '<p class="description">' . esc_html__( 'Generated from the saved settings above. Save your changes first to update it.', 'assist-accessibility' ) . '</p>';
		echo '<div class="assist-a11y-statement-preview">';
		echo wp_kses_post( StatementGenerator::to_html( $statement ) );
		echo '</div>';

		echo '<h3>' . esc_html__( 'Publish it', 'assist-accessibility' ) . '</h3>';
		if ( $page && 'trash' !== $page->post_status ) {
			$status = get_post_status_object( $page->post_status );
			echo '<p>' . esc_html(
				sprintf(
					/* translators: 1: page title, 2: status label. */
					__( 'Linked page: "%1$s" (%2$s). Creating a new draft does not change it.', 'assist-accessibility' ),
					get_the_title( $page ),
					$status ? $status->label : $page->post_status
				)
			);
			$edit = get_edit_post_link( $page->ID );
			if ( $edit ) {
				echo ' <a href="' . esc_url( $edit ) . '">' . esc_html__( 'Edit page', 'assist-accessibility' ) . '</a>';
			}
			echo '</p>';
		}

		if ( current_user_can( 'edit_pages' ) ) {
			echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
			echo '<input type="hidden" name="action" value="assist_a11y_statement_page">';
			View::nonce_fields( 'assist_a11y_statement_page' );
			submit_button( __( 'Create a draft page with this statement', 'assist-accessibility' ), 'secondary', 'submit', false, array( 'id' => 'assist-a11y-statement-page-submit' ) );
			echo '</form>';
		}

		echo '<p><label for="assist-a11y-statement-html">' . esc_html__( 'Or copy the HTML', 'assist-accessibility' ) . '</label></p>';
		echo '<textarea id="assist-a11y-statement-html" class="large-text code" rows="10" readonly>' . esc_textarea( StatementGenerator::to_html( $statement ) ) . '</textarea>';
		echo '</section>';
	}
}
