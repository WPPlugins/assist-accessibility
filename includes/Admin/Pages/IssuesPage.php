<?php
/**
 * Content Issues: list, filter, bulk-dismiss and inspect findings.
 *
 * @package AssistPress\AssistAccessibility
 */

namespace AssistPress\AssistAccessibility\Admin\Pages;

use AssistPress\AssistAccessibility\Admin\ListTables\IssuesListTable;
use AssistPress\AssistAccessibility\Admin\View;
use AssistPress\AssistAccessibility\Scanner\Rules\Severity;
use AssistPress\AssistAccessibility\Support\Options;
use AssistPress\AssistAccessibility\Support\Request;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Issues screen.
 */
final class IssuesPage extends AbstractPage {

	/**
	 * Slug.
	 *
	 * @return string
	 */
	public function slug() {
		return 'assist-accessibility-issues';
	}

	/**
	 * Title.
	 *
	 * @return string
	 */
	public function title() {
		return __( 'Content Issues', 'assist-accessibility' );
	}

	/**
	 * Sanitized list filters from the query string.
	 *
	 * @return array
	 */
	public static function filters() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only list filters.
		$get = function ( $key ) {
			return isset( $_GET[ $key ] ) && is_string( $_GET[ $key ] ) ? sanitize_text_field( wp_unslash( $_GET[ $key ] ) ) : '';
		};
		// phpcs:enable WordPress.Security.NonceVerification.Recommended

		$status_param = sanitize_key( $get( 'status' ) );
		if ( 'all' === $status_param ) {
			$status = '';
		} elseif ( in_array( $status_param, array( 'open', 'dismissed', 'resolved' ), true ) ) {
			$status = $status_param;
		} else {
			$status = Options::get( 'hide_dismissed_by_default', true ) ? 'open' : '';
		}

		$severity = sanitize_key( $get( 'severity' ) );
		$orderby  = sanitize_key( $get( 'orderby' ) );

		return array(
			'status'       => $status,
			'severity'     => in_array( $severity, Severity::all(), true ) ? $severity : '',
			'content_type' => sanitize_key( $get( 'content_type' ) ),
			'rule_id'      => sanitize_key( $get( 'rule' ) ),
			'content_id'   => Request::positive_int( $get( 'content_id' ) ),
			'search'       => $get( 's' ),
			'orderby'      => in_array( $orderby, array( 'severity', 'content_id', 'last_detected_at' ), true ) ? $orderby : 'last_detected_at',
			'order'        => 'asc' === strtolower( $get( 'order' ) ) ? 'ASC' : 'DESC',
		);
	}

	/**
	 * Screen options and bulk actions (before any output).
	 *
	 * @return void
	 */
	public function load() {
		add_screen_option(
			'per_page',
			array(
				'label'   => __( 'Issues per page', 'assist-accessibility' ),
				'default' => 20,
				'option'  => IssuesListTable::PER_PAGE_OPTION,
			)
		);

		$action = $this->current_bulk_action();
		if ( '' === $action ) {
			return;
		}

		check_admin_referer( 'bulk-issues' );

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Nonce verified above.
		$ids      = isset( $_REQUEST['issue'] ) ? array_filter( array_map( array( Request::class, 'positive_int' ), array_map( 'sanitize_text_field', (array) wp_unslash( $_REQUEST['issue'] ) ) ) ) : array();
		$referer  = wp_get_referer();
		$redirect = remove_query_arg( array( 'action', 'action2', 'issue', '_wpnonce', '_wp_http_referer', 'assist_a11y_notice' ), $referer ? $referer : View::page_url( $this->slug() ) );

		if ( ! $ids ) {
			wp_safe_redirect( add_query_arg( 'assist_a11y_notice', 'nothing', $redirect ) );
			exit;
		}

		$repository = $this->plugin->issues();
		foreach ( $ids as $id ) {
			if ( 'reopen' === $action ) {
				$repository->reopen( $id );
			} else {
				$repository->dismiss( $id, substr( $action, strlen( 'dismiss_' ) ), '', get_current_user_id() );
			}
		}

		wp_safe_redirect( add_query_arg( 'assist_a11y_notice', 'reopen' === $action ? 'bulk_reopened' : 'bulk_dismissed', $redirect ) );
		exit;
	}

	/**
	 * The requested bulk action, if valid.
	 *
	 * @return string
	 */
	private function current_bulk_action() {
		$allowed = array( 'dismiss_false_positive', 'dismiss_confirmed_accessible', 'dismiss_not_applicable', 'dismiss_remediated', 'reopen' );
		foreach ( array( 'action', 'action2' ) as $key ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only reads the action name; the handler verifies the nonce.
			$value = isset( $_REQUEST[ $key ] ) && is_string( $_REQUEST[ $key ] ) ? sanitize_key( wp_unslash( $_REQUEST[ $key ] ) ) : '';
			if ( in_array( $value, $allowed, true ) ) {
				return $value;
			}
		}
		return '';
	}

	/**
	 * Header buttons.
	 *
	 * @return void
	 */
	protected function header_actions() {
		printf( ' <a href="%s" class="page-title-action">%s</a>', esc_url( View::page_url( 'assist-accessibility-scan' ) ), esc_html__( 'Run a scan', 'assist-accessibility' ) );
		printf( ' <a href="%s" class="page-title-action">%s</a>', esc_url( View::page_url( 'assist-accessibility-reports' ) ), esc_html__( 'Reports and export', 'assist-accessibility' ) );
	}

	/**
	 * Render list or detail.
	 *
	 * @return void
	 */
	protected function render_body() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only detail view.
		$issue_id = isset( $_GET['issue'] ) && ! is_array( $_GET['issue'] ) ? Request::positive_int( sanitize_text_field( wp_unslash( $_GET['issue'] ) ) ) : 0;

		if ( $issue_id ) {
			$this->render_detail( $issue_id );
			return;
		}

		$filters = self::filters();
		$table   = new IssuesListTable( $this->plugin, $filters );
		$table->prepare_items();

		View::automated_testing_note();

		if ( $filters['content_id'] ) {
			$post = get_post( $filters['content_id'] );
			if ( $post ) {
				echo '<p class="assist-a11y-filter-note">';
				echo esc_html(
					sprintf(
						/* translators: %s: content title. */
						__( 'Showing issues for: %s', 'assist-accessibility' ),
						get_the_title( $post )
					)
				);
				echo ' <a href="' . esc_url( View::page_url( $this->slug() ) ) . '">' . esc_html__( 'Show all content', 'assist-accessibility' ) . '</a></p>';
			}
		}

		$table->views();

		echo '<form method="get">';
		echo '<input type="hidden" name="page" value="' . esc_attr( $this->slug() ) . '">';
		if ( '' !== $filters['status'] ) {
			echo '<input type="hidden" name="status" value="' . esc_attr( $filters['status'] ) . '">';
		} else {
			echo '<input type="hidden" name="status" value="all">';
		}
		if ( $filters['content_id'] ) {
			echo '<input type="hidden" name="content_id" value="' . esc_attr( (string) $filters['content_id'] ) . '">';
		}
		$table->search_box( __( 'Search issues', 'assist-accessibility' ), 'assist-a11y-issues' );
		$table->display();
		echo '</form>';
	}

	/**
	 * Single-issue detail with dismissal controls.
	 *
	 * @param int $issue_id Issue ID.
	 * @return void
	 */
	private function render_detail( $issue_id ) {
		$issue = $this->plugin->issues()->get( $issue_id );
		if ( ! $issue ) {
			View::notice( __( 'That issue no longer exists. It may have been removed when its content was deleted.', 'assist-accessibility' ), 'warning' );
			echo '<p><a href="' . esc_url( View::page_url( $this->slug() ) ) . '">' . esc_html__( 'Back to issues', 'assist-accessibility' ) . '</a></p>';
			return;
		}

		$dismissed_by = $issue->dismissed_by ? get_userdata( (int) $issue->dismissed_by ) : false;

		View::template(
			'issue-detail',
			array(
				'issue'        => $issue,
				'rule'         => $this->plugin->rules()->get( $issue->rule_id ),
				'post'         => get_post( (int) $issue->content_id ),
				'context'      => json_decode( (string) $issue->context, true ),
				'dismissed_by' => $dismissed_by ? $dismissed_by->display_name : '',
				'back_url'     => View::page_url( $this->slug() ),
			)
		);
	}
}
