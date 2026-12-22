<?php
/**
 * AJAX endpoints (admin-ajax.php) for the Scan screen and the classic-editor box.
 *
 * @package AssistPress\AssistAccessibility
 */

namespace AssistPress\AssistAccessibility\API;

use AssistPress\AssistAccessibility\Plugin;
use AssistPress\AssistAccessibility\Scanner\Engine\ScanScheduler;
use AssistPress\AssistAccessibility\Support\Capabilities;
use AssistPress\AssistAccessibility\Support\Options;
use AssistPress\AssistAccessibility\Support\Request;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * AJAX controller.
 */
final class AjaxController {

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
	 * Register hooks (logged-in users only; no nopriv handlers).
	 *
	 * @return void
	 */
	public function register() {
		add_action( 'wp_ajax_assist_a11y_scan_start', array( $this, 'start' ) );
		add_action( 'wp_ajax_assist_a11y_scan_batch', array( $this, 'batch' ) );
		add_action( 'wp_ajax_assist_a11y_scan_cancel', array( $this, 'cancel' ) );
		add_action( 'wp_ajax_assist_a11y_scan_status', array( $this, 'status' ) );
		add_action( 'wp_ajax_assist_a11y_scan_background', array( $this, 'background' ) );
		add_action( 'wp_ajax_assist_a11y_scan_post', array( $this, 'scan_post' ) );
	}

	/**
	 * Nonce + capability check for full-site scan actions.
	 *
	 * @return void
	 */
	private function guard() {
		check_ajax_referer( 'assist_a11y_scan' );

		if ( ! Capabilities::current_user_can_manage() ) {
			wp_send_json_error( array( 'message' => __( 'Sorry, you are not allowed to do that.', 'assist-accessibility' ) ), 403 );
		}
	}

	/**
	 * Start a full-site scan (or report the one already running).
	 *
	 * @return void
	 */
	public function start() {
		$this->guard();

		$types = (array) Options::get( 'content_types', array() );
		if ( ! $types ) {
			wp_send_json_error( array( 'message' => __( 'No content types are selected for scanning.', 'assist-accessibility' ) ), 400 );
		}

		$batch = $this->plugin->batch();
		if ( ! $batch->is_running() ) {
			$batch->start_query( $types, ScanScheduler::statuses(), __( 'Full-site scan', 'assist-accessibility' ), 'manual' );
		}

		wp_send_json_success( $batch->get_progress() );
	}

	/**
	 * Scan the next batch.
	 *
	 * @return void
	 */
	public function batch() {
		$this->guard();
		wp_send_json_success( $this->plugin->batch()->run_batch( (int) Options::get( 'batch_size', 10 ) ) );
	}

	/**
	 * Cancel the current run.
	 *
	 * @return void
	 */
	public function cancel() {
		$this->guard();
		$this->plugin->batch()->cancel();
		wp_send_json_success( $this->plugin->batch()->get_progress() );
	}

	/**
	 * Current progress.
	 *
	 * @return void
	 */
	public function status() {
		$this->guard();
		wp_send_json_success( $this->plugin->batch()->get_progress() );
	}

	/**
	 * Hand the current run to WP-Cron.
	 *
	 * @return void
	 */
	public function background() {
		$this->guard();
		if ( $this->plugin->batch()->is_running() ) {
			ScanScheduler::queue_next( 0 );
		}
		wp_send_json_success( $this->plugin->batch()->get_progress() );
	}

	/**
	 * Scan one content item (classic editor meta box).
	 *
	 * @return void
	 */
	public function scan_post() {
		check_ajax_referer( 'assist_a11y_scan_post' );

		$post_id = isset( $_POST['post_id'] ) ? Request::positive_int( sanitize_text_field( wp_unslash( $_POST['post_id'] ) ) ) : 0;
		if ( ! $post_id || ! Capabilities::current_user_can_scan_post( $post_id ) ) {
			wp_send_json_error( array( 'message' => __( 'Sorry, you are not allowed to scan this item.', 'assist-accessibility' ) ), 403 );
		}

		$result = $this->plugin->scanner()->scan_post( $post_id );
		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ), 400 );
		}

		wp_send_json_success( IssuePresenter::post_payload( $this->plugin, $post_id ) );
	}
}
