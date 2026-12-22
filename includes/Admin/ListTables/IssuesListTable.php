<?php
/**
 * List table for the Content Issues screen.
 *
 * @package AssistPress\AssistAccessibility
 */

namespace AssistPress\AssistAccessibility\Admin\ListTables;

use AssistPress\AssistAccessibility\Admin\View;
use AssistPress\AssistAccessibility\Plugin;
use AssistPress\AssistAccessibility\Scanner\Rules\Severity;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'WP_List_Table' ) ) {
	require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
}

/**
 * Issues list table.
 */
final class IssuesListTable extends \WP_List_Table {

	const PER_PAGE_OPTION = 'assist_a11y_issues_per_page';

	/**
	 * Plugin container.
	 *
	 * @var Plugin
	 */
	private $plugin;

	/**
	 * Active filters.
	 *
	 * @var array
	 */
	private $filters;

	/**
	 * Constructor.
	 *
	 * @param Plugin $plugin  Plugin container.
	 * @param array  $filters Sanitized filters from IssuesPage::filters().
	 */
	public function __construct( Plugin $plugin, array $filters ) {
		$this->plugin  = $plugin;
		$this->filters = $filters;

		parent::__construct(
			array(
				'singular' => 'issue',
				'plural'   => 'issues',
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
			'cb'       => '<input type="checkbox" />',
			'issue'    => __( 'Issue', 'assist-accessibility' ),
			'severity' => __( 'Severity', 'assist-accessibility' ),
			'content'  => __( 'Content', 'assist-accessibility' ),
			'wcag'     => __( 'WCAG', 'assist-accessibility' ),
			'element'  => __( 'Element', 'assist-accessibility' ),
			'status'   => __( 'Status', 'assist-accessibility' ),
			'detected' => __( 'Last detected', 'assist-accessibility' ),
		);
	}

	/**
	 * Sortable columns.
	 *
	 * @return array
	 */
	protected function get_sortable_columns() {
		return array(
			// WordPress 6.3+ reads the extra elements: the screen-reader text that
			// announces the current order, and which column is sorted when the
			// URL has no orderby (the default: last detected, newest first), so
			// aria-sort is exposed on first load too. Older versions ignore them.
			'severity' => array( 'severity', false, '', __( 'Table ordered by severity.', 'assist-accessibility' ) ),
			'content'  => array( 'content_id', false, '', __( 'Table ordered by content.', 'assist-accessibility' ) ),
			'detected' => array( 'last_detected_at', true, '', __( 'Table ordered by date last detected.', 'assist-accessibility' ), 'desc' ),
		);
	}

	/**
	 * Primary column (row actions live here).
	 *
	 * @return string
	 */
	protected function get_default_primary_column_name() {
		return 'issue';
	}

	/**
	 * Bulk actions.
	 *
	 * @return array
	 */
	protected function get_bulk_actions() {
		return array(
			'dismiss_false_positive'       => __( 'Dismiss as false positive', 'assist-accessibility' ),
			'dismiss_confirmed_accessible' => __( 'Dismiss as reviewed and accessible', 'assist-accessibility' ),
			'dismiss_not_applicable'       => __( 'Dismiss as not applicable', 'assist-accessibility' ),
			'dismiss_remediated'           => __( 'Mark as remediated', 'assist-accessibility' ),
			'reopen'                       => __( 'Reopen', 'assist-accessibility' ),
		);
	}

	/**
	 * Status views with counts.
	 *
	 * @return array
	 */
	protected function get_views() {
		$counts  = $this->plugin->issues()->count_by_status( $this->filters );
		$labels  = array(
			'open'      => __( 'Open', 'assist-accessibility' ),
			'dismissed' => __( 'Dismissed', 'assist-accessibility' ),
			'resolved'  => __( 'Fixed', 'assist-accessibility' ),
			'all'       => __( 'All', 'assist-accessibility' ),
		);
		$current = '' === $this->filters['status'] ? 'all' : $this->filters['status'];
		$views   = array();

		foreach ( $labels as $status => $label ) {
			$url              = View::page_url( 'assist-accessibility-issues', array_filter( array_merge( $this->filter_args(), array( 'status' => $status ) ) ) );
			$views[ $status ] = sprintf(
				'<a href="%1$s"%2$s>%3$s <span class="count">(%4$s)</span></a>',
				esc_url( $url ),
				$current === $status ? ' class="current" aria-current="page"' : '',
				esc_html( $label ),
				esc_html( number_format_i18n( $counts[ $status ] ) )
			);
		}

		return $views;
	}

	/**
	 * Filter controls above the table.
	 *
	 * @param string $which top|bottom.
	 * @return void
	 */
	protected function extra_tablenav( $which ) {
		if ( 'top' !== $which ) {
			return;
		}

		$rules = $this->plugin->rules()->all();
		uasort(
			$rules,
			function ( $a, $b ) {
				return strcasecmp( $a->get_title(), $b->get_title() );
			}
		);

		echo '<div class="alignleft actions">';

		echo '<label class="screen-reader-text" for="assist-a11y-filter-severity">' . esc_html__( 'Filter by severity', 'assist-accessibility' ) . '</label>';
		echo '<select name="severity" id="assist-a11y-filter-severity"><option value="">' . esc_html__( 'All severities', 'assist-accessibility' ) . '</option>';
		foreach ( Severity::labels() as $value => $label ) {
			printf( '<option value="%1$s"%2$s>%3$s</option>', esc_attr( $value ), selected( $this->filters['severity'], $value, false ), esc_html( $label ) );
		}
		echo '</select>';

		echo '<label class="screen-reader-text" for="assist-a11y-filter-type">' . esc_html__( 'Filter by content type', 'assist-accessibility' ) . '</label>';
		echo '<select name="content_type" id="assist-a11y-filter-type"><option value="">' . esc_html__( 'All content types', 'assist-accessibility' ) . '</option>';
		foreach ( get_post_types( array( 'show_ui' => true ), 'objects' ) as $type ) {
			printf( '<option value="%1$s"%2$s>%3$s</option>', esc_attr( $type->name ), selected( $this->filters['content_type'], $type->name, false ), esc_html( $type->labels->singular_name ) );
		}
		echo '</select>';

		echo '<label class="screen-reader-text" for="assist-a11y-filter-rule">' . esc_html__( 'Filter by check', 'assist-accessibility' ) . '</label>';
		echo '<select name="rule" id="assist-a11y-filter-rule"><option value="">' . esc_html__( 'All checks', 'assist-accessibility' ) . '</option>';
		foreach ( $rules as $rule ) {
			printf( '<option value="%1$s"%2$s>%3$s</option>', esc_attr( $rule->get_id() ), selected( $this->filters['rule_id'], $rule->get_id(), false ), esc_html( $rule->get_title() ) );
		}
		echo '</select>';

		submit_button( __( 'Filter', 'assist-accessibility' ), '', 'filter_action', false );
		echo '</div>';
	}

	/**
	 * Load the page of items.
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
		$result   = $this->plugin->issues()->query(
			array_merge(
				$this->filters,
				array(
					'per_page' => $per_page,
					'paged'    => $this->get_pagenum(),
				)
			)
		);

		$this->items = $result['items'];

		// Prime the post cache for the content column in one query.
		$ids = array_unique( array_map( 'intval', wp_list_pluck( $this->items, 'content_id' ) ) );
		if ( $ids ) {
			_prime_post_caches( $ids, false, false );
		}

		$this->set_pagination_args(
			array(
				'total_items' => $result['total'],
				'per_page'    => $per_page,
			)
		);
	}

	/**
	 * Message when empty.
	 *
	 * @return void
	 */
	public function no_items() {
		if ( 'open' === $this->filters['status'] ) {
			esc_html_e( 'No open issues match these filters. Automated checks cover only some barriers, so manual review is still needed.', 'assist-accessibility' );
		} else {
			esc_html_e( 'No issues match these filters.', 'assist-accessibility' );
		}
	}

	/**
	 * Checkbox column.
	 *
	 * @param object $item Row.
	 * @return string
	 */
	protected function column_cb( $item ) {
		return sprintf(
			'<label class="screen-reader-text" for="assist-a11y-issue-%1$d">%2$s</label><input type="checkbox" id="assist-a11y-issue-%1$d" name="issue[]" value="%1$d">',
			(int) $item->id,
			/* translators: %s: issue message. */
			esc_html( sprintf( __( 'Select issue: %s', 'assist-accessibility' ), wp_strip_all_tags( $item->message ) ) )
		);
	}

	/**
	 * Issue column with row actions.
	 *
	 * @param object $item Row.
	 * @return string
	 */
	protected function column_issue( $item ) {
		$rule       = $this->plugin->rules()->get( $item->rule_id );
		$detail_url = View::page_url( 'assist-accessibility-issues', array( 'issue' => (int) $item->id ) );
		$actions    = array(
			'details' => sprintf( '<a href="%s">%s</a>', esc_url( $detail_url ), esc_html__( 'Details', 'assist-accessibility' ) ),
		);

		$edit_link = get_edit_post_link( (int) $item->content_id );
		if ( $edit_link ) {
			$actions['edit'] = sprintf( '<a href="%s">%s</a>', esc_url( $edit_link ), esc_html__( 'Edit content', 'assist-accessibility' ) );
		}

		if ( 'dismissed' === $item->status || 'resolved' === $item->status ) {
			$actions['reopen'] = sprintf(
				'<a href="%s">%s</a>',
				esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=assist_a11y_reopen_issue&issue=' . (int) $item->id ), 'assist_a11y_reopen_issue_' . (int) $item->id ) ),
				esc_html__( 'Reopen', 'assist-accessibility' )
			);
		} else {
			$actions['dismiss'] = sprintf( '<a href="%s">%s</a>', esc_url( $detail_url . '#assist-a11y-dismiss' ), esc_html__( 'Dismiss…', 'assist-accessibility' ) );
		}

		return sprintf(
			'<a class="row-title" href="%1$s">%2$s</a><br><span class="assist-a11y-muted">%3$s</span>%4$s',
			esc_url( $detail_url ),
			esc_html( $item->message ),
			esc_html( $rule ? $rule->get_title() : $item->rule_id ),
			$this->row_actions( $actions )
		);
	}

	/**
	 * Severity column.
	 *
	 * @param object $item Row.
	 * @return string
	 */
	protected function column_severity( $item ) {
		return View::severity_badge( $item->severity );
	}

	/**
	 * Content column.
	 *
	 * @param object $item Row.
	 * @return string
	 */
	protected function column_content( $item ) {
		$post = get_post( (int) $item->content_id );
		if ( ! $post ) {
			return esc_html__( '(deleted content)', 'assist-accessibility' );
		}

		$title = get_the_title( $post );
		$type  = get_post_type_object( $post->post_type );

		return sprintf(
			'<a href="%1$s">%2$s</a><br><span class="assist-a11y-muted">%3$s</span>',
			esc_url( View::page_url( 'assist-accessibility-issues', array( 'content_id' => $post->ID ) ) ),
			esc_html( '' !== $title ? $title : __( '(no title)', 'assist-accessibility' ) ),
			esc_html( $type ? $type->labels->singular_name : $post->post_type )
		);
	}

	/**
	 * WCAG column.
	 *
	 * @param object $item Row.
	 * @return string
	 */
	protected function column_wcag( $item ) {
		$rule = $this->plugin->rules()->get( $item->rule_id );
		if ( ! $rule ) {
			return '&mdash;';
		}
		return esc_html( $rule->get_wcag_criterion() . ' (' . $rule->get_wcag_level() . ')' );
	}

	/**
	 * Element column: stored snippet, escaped.
	 *
	 * @param object $item Row.
	 * @return string
	 */
	protected function column_element( $item ) {
		if ( '' === (string) $item->element_html ) {
			return '&mdash;';
		}
		return '<code class="assist-a11y-snippet">' . esc_html( $item->element_html ) . '</code>';
	}

	/**
	 * Status column.
	 *
	 * @param object $item Row.
	 * @return string
	 */
	protected function column_status( $item ) {
		$labels = View::status_labels();
		$out    = esc_html( isset( $labels[ $item->status ] ) ? $labels[ $item->status ] : $item->status );

		if ( 'dismissed' === $item->status && $item->dismissal_reason ) {
			$reasons = View::dismissal_reason_labels();
			$out    .= '<br><span class="assist-a11y-muted">' . esc_html( isset( $reasons[ $item->dismissal_reason ] ) ? $reasons[ $item->dismissal_reason ] : $item->dismissal_reason ) . '</span>';
		}

		return $out;
	}

	/**
	 * Detected column.
	 *
	 * @param object $item Row.
	 * @return string
	 */
	protected function column_detected( $item ) {
		return esc_html( View::datetime( $item->last_detected_at ) );
	}

	/**
	 * Filters as URL args (for view links).
	 *
	 * @return array
	 */
	private function filter_args() {
		return array(
			'severity'     => $this->filters['severity'],
			'content_type' => $this->filters['content_type'],
			'rule'         => $this->filters['rule_id'],
			'content_id'   => $this->filters['content_id'] ? $this->filters['content_id'] : '',
			's'            => $this->filters['search'],
		);
	}
}
