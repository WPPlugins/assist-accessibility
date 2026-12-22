<?php
/**
 * Handlers (admin-post.php) for every state-changing form in the admin UI.
 *
 * Each handler verifies a per-action (usually per-object) nonce and the
 * right capability: edit_post for content-level actions (dismissing an
 * issue, scanning an item, editing alt text) and the manage capability
 * for site-level actions (settings, reset, export, manual review).
 *
 * @package AssistPress\AssistAccessibility
 */

namespace AssistPress\AssistAccessibility\Admin;

use AssistPress\AssistAccessibility\Database\IssuesRepository;
use AssistPress\AssistAccessibility\Database\ManualReviewRepository;
use AssistPress\AssistAccessibility\Diagnostics\FrontendDiagnostics;
use AssistPress\AssistAccessibility\Plugin;
use AssistPress\AssistAccessibility\Reports\CsvExporter;
use AssistPress\AssistAccessibility\Scanner\Engine\ScanScheduler;
use AssistPress\AssistAccessibility\Statement\StatementGenerator;
use AssistPress\AssistAccessibility\Support\Capabilities;
use AssistPress\AssistAccessibility\Support\ManualReviewChecklist;
use AssistPress\AssistAccessibility\Support\Options;
use AssistPress\AssistAccessibility\Support\Request;
use AssistPress\AssistAccessibility\Scanner\Rendered\RenderedPageScanner;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Form action handlers.
 */
final class ActionHandler {

	/**
	 * Plugin container.
	 *
	 * @var Plugin
	 */
	private $plugin;

	/**
	 * Constructor.
	 *
	 * @param Plugin $plugin Plugin container.
	 */
	public function __construct( Plugin $plugin ) {
		$this->plugin = $plugin;
	}

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function register() {
		$actions = array(
			'assist_a11y_dismiss_issue'      => 'dismiss_issue',
			'assist_a11y_reopen_issue'       => 'reopen_issue',
			'assist_a11y_scan_item'          => 'scan_item',
			'assist_a11y_background_scan'    => 'background_scan',
			'assist_a11y_save_alt'           => 'save_alt',
			'assist_a11y_save_review'        => 'save_review',
			'assist_a11y_statement_page'     => 'statement_page',
			'assist_a11y_export'             => 'export',
			'assist_a11y_reset'              => 'reset',
			'assist_a11y_toggle_diagnostics' => 'toggle_diagnostics',
			'assist_a11y_rendered_scan'      => 'rendered_scan',
		);

		foreach ( $actions as $action => $method ) {
			add_action( 'admin_post_' . $action, array( $this, $method ) );
		}

		// Literal names (matching the list tables' PER_PAGE_OPTION constants)
		// so this runs without loading WP_List_Table on every request.
		foreach ( array( 'assist_a11y_issues_per_page', 'assist_a11y_media_per_page' ) as $option ) {
			add_filter( 'set_screen_option_' . $option, array( __CLASS__, 'save_per_page' ), 10, 3 );
		}
	}

	/**
	 * Persist a per-page screen option within sane bounds.
	 *
	 * @param mixed  $status Default status.
	 * @param string $option Option name.
	 * @param mixed  $value  Submitted value.
	 * @return int
	 */
	public static function save_per_page( $status, $option, $value ) {
		return max( 1, min( 200, absint( $value ) ) );
	}

	/**
	 * Dismiss one issue (issue detail form).
	 *
	 * @return void
	 */
	public function dismiss_issue() {
		$issue = $this->issue_from_request( 'assist_a11y_dismiss_issue_' );

		// phpcs:disable WordPress.Security.NonceVerification.Missing -- Verified in issue_from_request().
		$reason = isset( $_POST['reason'] ) ? sanitize_key( wp_unslash( $_POST['reason'] ) ) : '';
		$note   = isset( $_POST['note'] ) ? sanitize_textarea_field( wp_unslash( $_POST['note'] ) ) : '';
		// phpcs:enable WordPress.Security.NonceVerification.Missing

		if ( ! in_array( $reason, IssuesRepository::dismissal_reasons(), true ) ) {
			$this->redirect( $this->issue_url( $issue->id ), 'error' );
		}

		$ok = $this->plugin->issues()->dismiss( (int) $issue->id, $reason, $note, get_current_user_id() );
		$this->redirect( $this->issue_url( $issue->id ), $ok ? 'dismissed' : 'error' );
	}

	/**
	 * Reopen one issue (detail form or list row action).
	 *
	 * @return void
	 */
	public function reopen_issue() {
		$issue = $this->issue_from_request( 'assist_a11y_reopen_issue_' );
		$ok    = $this->plugin->issues()->reopen( (int) $issue->id );
		$this->redirect( $this->referer( $this->issue_url( $issue->id ) ), $ok ? 'reopened' : 'error' );
	}

	/**
	 * Scan one content item now.
	 *
	 * @return void
	 */
	public function scan_item() {
		$post_id = isset( $_REQUEST['post_id'] ) ? Request::positive_int( sanitize_text_field( wp_unslash( $_REQUEST['post_id'] ) ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Verified on the next line.
		check_admin_referer( 'assist_a11y_scan_item_' . $post_id );

		if ( ! $post_id || ! Capabilities::current_user_can_scan_post( $post_id ) ) {
			$this->forbidden();
		}

		$result = $this->plugin->scanner()->scan_post( $post_id );
		$this->redirect( $this->referer( View::page_url( 'assist-accessibility-issues', array( 'content_id' => $post_id ) ) ), is_wp_error( $result ) ? 'error' : 'scanned' );
	}

	/**
	 * Run the rendered-page check (manual only).
	 *
	 * @return void
	 */
	public function rendered_scan() {
		check_admin_referer( 'assist_a11y_rendered_scan' );
		$this->require_manage();

		( new RenderedPageScanner( $this->plugin ) )->run();

		$this->redirect( View::page_url( 'assist-accessibility-scan' ) . '#assist-a11y-rendered-heading', 'rendered_done' );
	}

	/**
	 * Start (or keep going with) a full-site scan via WP-Cron.
	 *
	 * @return void
	 */
	public function background_scan() {
		check_admin_referer( 'assist_a11y_background_scan' );
		$this->require_manage();

		$batch = $this->plugin->batch();
		if ( ! $batch->is_running() ) {
			$batch->start_query( (array) Options::get( 'content_types', array() ), ScanScheduler::statuses(), __( 'Full-site scan (background)', 'assist-accessibility' ), 'manual' );
		}
		ScanScheduler::queue_next( 0 );

		$this->redirect( View::page_url( 'assist-accessibility-scan' ), 'background' );
	}

	/**
	 * Save an image's default alt text from the Media Accessibility screen.
	 *
	 * @return void
	 */
	public function save_alt() {
		$attachment_id = isset( $_POST['attachment_id'] ) ? Request::positive_int( sanitize_text_field( wp_unslash( $_POST['attachment_id'] ) ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verified on the next line.
		check_admin_referer( 'assist_a11y_save_alt_' . $attachment_id );

		if ( ! $attachment_id || 'attachment' !== get_post_type( $attachment_id ) || ! current_user_can( 'edit_post', $attachment_id ) ) {
			$this->forbidden();
		}

		$alt = isset( $_POST['alt'] ) ? sanitize_text_field( wp_unslash( $_POST['alt'] ) ) : '';
		update_post_meta( $attachment_id, '_wp_attachment_image_alt', $alt );

		$this->redirect( $this->referer( View::page_url( 'assist-accessibility-media' ) ), 'alt_saved' );
	}

	/**
	 * Save the manual review checklist.
	 *
	 * @return void
	 */
	public function save_review() {
		check_admin_referer( 'assist_a11y_save_review' );
		$this->require_manage();

		// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Nonce verified above; each value is sanitized below.
		$submitted = isset( $_POST['review'] ) && is_array( $_POST['review'] ) ? wp_unslash( $_POST['review'] ) : array();
		$statuses  = ManualReviewRepository::statuses();

		foreach ( ManualReviewChecklist::keys() as $key ) {
			$field = str_replace( '.', '__', $key );
			if ( ! isset( $submitted[ $field ] ) || ! is_array( $submitted[ $field ] ) ) {
				continue;
			}

			$status = isset( $submitted[ $field ]['status'] ) ? sanitize_key( $submitted[ $field ]['status'] ) : 'not_reviewed';
			$note   = isset( $submitted[ $field ]['note'] ) ? sanitize_textarea_field( $submitted[ $field ]['note'] ) : '';

			if ( in_array( $status, $statuses, true ) ) {
				$this->plugin->manual_review()->set_status( $key, $status, $note, get_current_user_id() );
			}
		}

		$this->redirect( View::page_url( 'assist-accessibility-manual-review' ), 'review_saved' );
	}

	/**
	 * Create a draft page containing the generated statement.
	 *
	 * @return void
	 */
	public function statement_page() {
		check_admin_referer( 'assist_a11y_statement_page' );
		$this->require_manage();

		if ( ! current_user_can( 'edit_pages' ) ) {
			$this->forbidden();
		}

		$settings = Options::all();
		$page_id  = wp_insert_post(
			array(
				'post_type'    => 'page',
				'post_status'  => 'draft',
				'post_title'   => __( 'Accessibility Statement', 'assist-accessibility' ),
				'post_content' => StatementGenerator::to_blocks( $settings['statement'] ),
				'post_author'  => get_current_user_id(),
			),
			true
		);

		if ( is_wp_error( $page_id ) ) {
			$this->redirect( View::page_url( 'assist-accessibility-statement' ), 'error' );
		}

		$settings['statement']['page_id'] = (int) $page_id;
		Options::update( $settings );

		$this->redirect( View::page_url( 'assist-accessibility-statement' ), 'statement_page' );
	}

	/**
	 * CSV exports.
	 *
	 * @return void
	 */
	public function export() {
		check_admin_referer( 'assist_a11y_export' );
		$this->require_manage();

		$type = isset( $_REQUEST['type'] ) ? sanitize_key( wp_unslash( $_REQUEST['type'] ) ) : 'issues';

		if ( 'content' === $type ) {
			CsvExporter::stream_content_summary( $this->plugin->issues() );
		}

		$statuses = array( 'open' );
		if ( Options::get( 'export_include_dismissed', false ) ) {
			$statuses[] = 'dismissed';
		}
		if ( Options::get( 'export_include_resolved', false ) ) {
			$statuses[] = 'resolved';
		}

		CsvExporter::stream_issues( $this->plugin->issues(), $this->plugin->rules(), $statuses );
	}

	/**
	 * Settings > Advanced reset actions.
	 *
	 * @return void
	 */
	public function reset() {
		check_admin_referer( 'assist_a11y_reset' );
		$this->require_manage();

		$what = isset( $_POST['what'] ) ? sanitize_key( wp_unslash( $_POST['what'] ) ) : '';
		$url  = View::page_url( 'assist-accessibility-settings', array( 'tab' => 'advanced' ) );

		switch ( $what ) {
			case 'issues':
				$this->plugin->issues()->delete_all();
				$this->plugin->batch()->reset();
				$this->redirect( $url, 'issues_reset' );
				break;
			case 'review':
				$this->plugin->manual_review()->delete_all();
				$this->redirect( $url, 'review_reset' );
				break;
			case 'settings':
				Options::update( Options::defaults() );
				$this->redirect( $url, 'settings_reset' );
				break;
		}

		$this->redirect( $url, 'error' );
	}

	/**
	 * Turn front-end diagnostics on/off for the current user.
	 *
	 * @return void
	 */
	public function toggle_diagnostics() {
		check_admin_referer( 'assist_a11y_toggle_diagnostics' );

		if ( ! Capabilities::current_user_can_use_diagnostics() ) {
			$this->forbidden();
		}

		$enabled = ! FrontendDiagnostics::is_on_for_user( get_current_user_id() );
		FrontendDiagnostics::set_for_user( get_current_user_id(), $enabled );

		$target = isset( $_REQUEST['redirect_to'] ) ? esc_url_raw( wp_unslash( $_REQUEST['redirect_to'] ) ) : '';
		$target = wp_validate_redirect( $target, '' );

		if ( '' !== $target ) {
			wp_safe_redirect( $target );
			exit;
		}

		$this->redirect( View::page_url( 'assist-accessibility-diagnostics' ), $enabled ? 'diagnostics_on' : 'diagnostics_off' );
	}

	/**
	 * Load the issue named in the request after verifying its nonce and
	 * the user's right to edit the content it belongs to.
	 *
	 * @param string $nonce_prefix Nonce action prefix (issue ID is appended).
	 * @return object Issue row.
	 */
	private function issue_from_request( $nonce_prefix ) {
		$issue_id = isset( $_REQUEST['issue'] ) ? Request::positive_int( sanitize_text_field( wp_unslash( $_REQUEST['issue'] ) ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Verified on the next line.
		check_admin_referer( $nonce_prefix . $issue_id );

		$issue = $issue_id ? $this->plugin->issues()->get( $issue_id ) : null;
		if ( ! $issue ) {
			$this->redirect( View::page_url( 'assist-accessibility-issues' ), 'error' );
		}

		if ( ! Capabilities::current_user_can_scan_post( (int) $issue->content_id ) && ! Capabilities::current_user_can_manage() ) {
			$this->forbidden();
		}

		return $issue;
	}

	/**
	 * Detail URL of an issue.
	 *
	 * @param int $issue_id Issue ID.
	 * @return string
	 */
	private function issue_url( $issue_id ) {
		return View::page_url( 'assist-accessibility-issues', array( 'issue' => (int) $issue_id ) );
	}

	/**
	 * Referer (validated) or fallback.
	 *
	 * @param string $fallback Fallback URL.
	 * @return string
	 */
	private function referer( $fallback ) {
		$referer = wp_get_referer();
		return $referer ? remove_query_arg( array( 'assist_a11y_notice' ), $referer ) : $fallback;
	}

	/**
	 * Stop unless the user may manage the plugin.
	 *
	 * @return void
	 */
	private function require_manage() {
		if ( ! Capabilities::current_user_can_manage() ) {
			$this->forbidden();
		}
	}

	/**
	 * Stop with a 403.
	 *
	 * @return void
	 */
	private function forbidden() {
		wp_die( esc_html__( 'Sorry, you are not allowed to do that.', 'assist-accessibility' ), '', array( 'response' => 403 ) );
	}

	/**
	 * Redirect with a result code and stop.
	 *
	 * @param string $url    Target.
	 * @param string $notice Result code for View::render_result_notice().
	 * @return void
	 */
	private function redirect( $url, $notice ) {
		wp_safe_redirect( add_query_arg( 'assist_a11y_notice', $notice, $url ) );
		exit;
	}
}
