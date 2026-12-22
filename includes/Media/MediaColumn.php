<?php
/**
 * "Alt text" column in the Media Library list view.
 *
 * @package AssistPress\AssistAccessibility
 */

namespace AssistPress\AssistAccessibility\Media;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Media Library column.
 */
final class MediaColumn {

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function register() {
		add_filter( 'manage_media_columns', array( $this, 'add_column' ) );
		add_action( 'manage_media_custom_column', array( $this, 'render_column' ), 10, 2 );
	}

	/**
	 * Add the column.
	 *
	 * @param array $columns Columns.
	 * @return array
	 */
	public function add_column( $columns ) {
		$columns['assist_a11y_alt'] = __( 'Alt text', 'assist-accessibility' );
		return $columns;
	}

	/**
	 * Render the column.
	 *
	 * @param string $column        Column key.
	 * @param int    $attachment_id Attachment ID.
	 * @return void
	 */
	public function render_column( $column, $attachment_id ) {
		if ( 'assist_a11y_alt' !== $column ) {
			return;
		}
		if ( ! wp_attachment_is_image( $attachment_id ) ) {
			echo '&mdash;';
			return;
		}

		$findings = MediaAudit::for_attachment( $attachment_id );
		if ( ! $findings ) {
			esc_html_e( 'Set', 'assist-accessibility' );
			return;
		}

		$labels = MediaAudit::labels();
		$names  = array();
		foreach ( $findings as $finding ) {
			$names[] = $labels[ $finding ]['label'];
		}
		echo '<span class="assist-a11y-media-flag">' . esc_html( implode( ', ', $names ) ) . '</span>';
	}
}
