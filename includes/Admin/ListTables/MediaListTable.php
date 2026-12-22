<?php
/**
 * List table for the Media Accessibility screen.
 *
 * @package AssistPress\AssistAccessibility
 */

namespace AssistPress\AssistAccessibility\Admin\ListTables;

use AssistPress\AssistAccessibility\Admin\View;
use AssistPress\AssistAccessibility\Media\MediaAudit;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'WP_List_Table' ) ) {
	require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
}

/**
 * Image attachments with editable default alt text.
 *
 * Each row's alt field and Save button belong (via the HTML form
 * attribute) to a small per-row form printed after the table, because
 * the table itself sits inside the GET search/pagination form and forms
 * cannot be nested.
 */
final class MediaListTable extends \WP_List_Table {

	const PER_PAGE_OPTION = 'assist_a11y_media_per_page';

	/**
	 * Show only images without alt text.
	 *
	 * @var bool
	 */
	private $missing_only;

	/**
	 * Search term.
	 *
	 * @var string
	 */
	private $search;

	/**
	 * Constructor.
	 *
	 * @param bool   $missing_only Missing-alt view.
	 * @param string $search       Search term.
	 */
	public function __construct( $missing_only, $search ) {
		$this->missing_only = (bool) $missing_only;
		$this->search       = (string) $search;

		parent::__construct(
			array(
				'singular' => 'image',
				'plural'   => 'images',
				'ajax'     => false,
			)
		);
	}

	/**
	 * Columns.
	 *
	 * @return array
	 */
	public function get_columns() {
		return array(
			'thumbnail' => '<span class="screen-reader-text">' . esc_html__( 'Thumbnail', 'assist-accessibility' ) . '</span>',
			'file'      => __( 'Image', 'assist-accessibility' ),
			'alt'       => __( 'Default alt text', 'assist-accessibility' ),
			'review'    => __( 'Review', 'assist-accessibility' ),
			'date'      => __( 'Uploaded', 'assist-accessibility' ),
		);
	}

	/**
	 * Primary column.
	 *
	 * @return string
	 */
	protected function get_default_primary_column_name() {
		return 'file';
	}

	/**
	 * Views.
	 *
	 * @return array
	 */
	protected function get_views() {
		$counts = MediaAudit::counts();
		$views  = array();
		$items  = array(
			'all'     => array( __( 'All images', 'assist-accessibility' ), $counts['total'], ! $this->missing_only ),
			'missing' => array( __( 'No alt text', 'assist-accessibility' ), $counts['missing'], $this->missing_only ),
		);

		foreach ( $items as $key => $item ) {
			$views[ $key ] = sprintf(
				'<a href="%1$s"%2$s>%3$s <span class="count">(%4$s)</span></a>',
				esc_url( View::page_url( 'assist-accessibility-media', 'missing' === $key ? array( 'view' => 'missing' ) : array() ) ),
				$item[2] ? ' class="current" aria-current="page"' : '',
				esc_html( $item[0] ),
				esc_html( number_format_i18n( $item[1] ) )
			);
		}

		return $views;
	}

	/**
	 * Load items.
	 *
	 * @return void
	 */
	public function prepare_items() {
		// Set the column headers explicitly: the table is built while the page
		// renders, after Screen Options has already cached get_column_headers()
		// for this screen (an empty set, which rendered empty rows).
		$this->_column_headers = array(
			$this->get_columns(),
			get_hidden_columns( $this->screen ),
			$this->get_sortable_columns(),
			$this->get_default_primary_column_name(),
		);

		$per_page = $this->get_items_per_page( self::PER_PAGE_OPTION, 20 );
		$args     = array_merge(
			MediaAudit::query_args( $this->missing_only ),
			array(
				'posts_per_page' => $per_page,
				'paged'          => $this->get_pagenum(),
				'orderby'        => 'date',
				'order'          => 'DESC',
			)
		);

		if ( '' !== $this->search ) {
			$args['s'] = $this->search;
		}

		$query       = new \WP_Query( $args );
		$this->items = $query->posts;

		$this->set_pagination_args(
			array(
				'total_items' => (int) $query->found_posts,
				'per_page'    => $per_page,
			)
		);
	}

	/**
	 * Empty message.
	 *
	 * @return void
	 */
	public function no_items() {
		if ( $this->missing_only ) {
			esc_html_e( 'Every image in the Media Library has default alt text.', 'assist-accessibility' );
		} else {
			esc_html_e( 'No images found.', 'assist-accessibility' );
		}
	}

	/**
	 * Thumbnail. Decorative here (the file name next to it identifies the
	 * image), so alt is empty.
	 *
	 * @param \WP_Post $item Attachment.
	 * @return string
	 */
	protected function column_thumbnail( $item ) {
		return wp_get_attachment_image( $item->ID, array( 60, 60 ), true, array( 'alt' => '' ) );
	}

	/**
	 * File column.
	 *
	 * @param \WP_Post $item Attachment.
	 * @return string
	 */
	protected function column_file( $item ) {
		$file    = get_attached_file( $item->ID );
		$actions = array();
		$edit    = get_edit_post_link( $item->ID );

		if ( $edit ) {
			$actions['edit'] = sprintf( '<a href="%s">%s</a>', esc_url( $edit ), esc_html__( 'Edit in Media Library', 'assist-accessibility' ) );
		}

		return sprintf(
			'<strong>%1$s</strong><br><span class="assist-a11y-muted">%2$s</span>%3$s',
			esc_html( get_the_title( $item ) ),
			esc_html( $file ? wp_basename( $file ) : '' ),
			$this->row_actions( $actions )
		);
	}

	/**
	 * Editable alt text.
	 *
	 * @param \WP_Post $item Attachment.
	 * @return string
	 */
	protected function column_alt( $item ) {
		if ( ! current_user_can( 'edit_post', $item->ID ) ) {
			return esc_html( (string) get_post_meta( $item->ID, '_wp_attachment_image_alt', true ) );
		}

		$form_id  = 'assist-a11y-alt-form-' . $item->ID;
		$input_id = 'assist-a11y-alt-' . $item->ID;

		return sprintf(
			'<label class="screen-reader-text" for="%1$s">%2$s</label><input type="text" class="regular-text" id="%1$s" name="alt" form="%3$s" value="%4$s"> <button type="submit" class="button button-small" form="%3$s">%5$s<span class="screen-reader-text">: %6$s</span></button>',
			esc_attr( $input_id ),
			/* translators: %s: attachment title. */
			esc_html( sprintf( __( 'Alt text for %s', 'assist-accessibility' ), get_the_title( $item ) ) ),
			esc_attr( $form_id ),
			esc_attr( (string) get_post_meta( $item->ID, '_wp_attachment_image_alt', true ) ),
			esc_html__( 'Save', 'assist-accessibility' ),
			esc_html( get_the_title( $item ) )
		);
	}

	/**
	 * Review findings.
	 *
	 * @param \WP_Post $item Attachment.
	 * @return string
	 */
	protected function column_review( $item ) {
		$findings = MediaAudit::for_attachment( $item->ID );
		if ( ! $findings ) {
			return esc_html__( 'No automated concerns', 'assist-accessibility' );
		}

		$labels = MediaAudit::labels();
		$out    = '<ul class="assist-a11y-findings">';
		foreach ( $findings as $finding ) {
			$out .= sprintf(
				'<li><span class="assist-a11y-badge assist-a11y-badge--%1$s">%2$s</span> <span class="assist-a11y-muted">%3$s</span></li>',
				esc_attr( MediaAudit::MISSING === $finding ? 'warning' : 'notice' ),
				esc_html( $labels[ $finding ]['label'] ),
				esc_html( $labels[ $finding ]['description'] )
			);
		}
		return $out . '</ul>';
	}

	/**
	 * Upload date.
	 *
	 * @param \WP_Post $item Attachment.
	 * @return string
	 */
	protected function column_date( $item ) {
		return esc_html( get_the_date( '', $item ) );
	}

	/**
	 * Print the per-row save forms (outside the table's GET form).
	 *
	 * @return void
	 */
	public function print_row_forms() {
		foreach ( (array) $this->items as $item ) {
			if ( ! current_user_can( 'edit_post', $item->ID ) ) {
				continue;
			}
			printf(
				'<form id="%1$s" method="post" action="%2$s" hidden><input type="hidden" name="action" value="assist_a11y_save_alt"><input type="hidden" name="attachment_id" value="%3$d">%4$s</form>',
				esc_attr( 'assist-a11y-alt-form-' . $item->ID ),
				esc_url( admin_url( 'admin-post.php' ) ),
				(int) $item->ID,
				View::nonce_fields_html( 'assist_a11y_save_alt_' . $item->ID ) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in View::nonce_fields_html().
			);
		}
	}
}
