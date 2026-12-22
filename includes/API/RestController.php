<?php
/**
 * REST API (namespace assist-accessibility/v1), used by the block editor
 * sidebar and available to integrations.
 *
 * Content routes require permission to edit that content; the scan
 * status route requires the manage capability.
 *
 * @package AssistPress\AssistAccessibility
 */

namespace AssistPress\AssistAccessibility\API;

use AssistPress\AssistAccessibility\Database\IssuesRepository;
use AssistPress\AssistAccessibility\Plugin;
use AssistPress\AssistAccessibility\Support\Capabilities;
use AssistPress\AssistAccessibility\Support\Options;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * REST routes.
 */
final class RestController {

	const NAMESPACE_V1 = 'assist-accessibility/v1';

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
	 * Register routes (rest_api_init).
	 *
	 * @return void
	 */
	public function register_routes() {
		$id_arg = array(
			'id' => array(
				'description'       => __( 'Object ID.', 'assist-accessibility' ),
				'type'              => 'integer',
				'minimum'           => 1,
				'required'          => true,
				'sanitize_callback' => 'absint',
				'validate_callback' => 'rest_validate_request_arg',
			),
		);

		register_rest_route(
			self::NAMESPACE_V1,
			'/posts/(?P<id>\d+)/issues',
			array(
				'methods'             => \WP_REST_Server::READABLE,
				'callback'            => array( $this, 'get_post_issues' ),
				'permission_callback' => array( $this, 'can_edit_post' ),
				'args'                => array_merge(
					$id_arg,
					array(
						'status' => array(
							'description'       => __( 'Issue status to return.', 'assist-accessibility' ),
							'type'              => 'string',
							'enum'              => array( 'open', 'dismissed', 'resolved', 'all' ),
							'default'           => 'open',
							'validate_callback' => 'rest_validate_request_arg',
						),
					)
				),
			)
		);

		register_rest_route(
			self::NAMESPACE_V1,
			'/posts/(?P<id>\d+)/scan',
			array(
				'methods'             => \WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'scan_post' ),
				'permission_callback' => array( $this, 'can_edit_post' ),
				'args'                => $id_arg,
			)
		);

		register_rest_route(
			self::NAMESPACE_V1,
			'/issues/(?P<id>\d+)/dismiss',
			array(
				'methods'             => \WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'dismiss_issue' ),
				'permission_callback' => array( $this, 'can_edit_issue' ),
				'args'                => array_merge(
					$id_arg,
					array(
						'reason' => array(
							'description'       => __( 'Dismissal reason.', 'assist-accessibility' ),
							'type'              => 'string',
							'enum'              => IssuesRepository::dismissal_reasons(),
							'required'          => true,
							'validate_callback' => 'rest_validate_request_arg',
						),
						'note'   => array(
							'description'       => __( 'Optional note.', 'assist-accessibility' ),
							'type'              => 'string',
							'default'           => '',
							'sanitize_callback' => 'sanitize_textarea_field',
							'validate_callback' => 'rest_validate_request_arg',
						),
					)
				),
			)
		);

		register_rest_route(
			self::NAMESPACE_V1,
			'/issues/(?P<id>\d+)/reopen',
			array(
				'methods'             => \WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'reopen_issue' ),
				'permission_callback' => array( $this, 'can_edit_issue' ),
				'args'                => $id_arg,
			)
		);

		register_rest_route(
			self::NAMESPACE_V1,
			'/scan-status',
			array(
				'methods'             => \WP_REST_Server::READABLE,
				'callback'            => array( $this, 'scan_status' ),
				'permission_callback' => array( $this, 'can_manage' ),
			)
		);
	}

	/**
	 * Permission: edit the post in the route.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return true|\WP_Error
	 */
	public function can_edit_post( $request ) {
		$post_id = (int) $request['id'];

		if ( ! get_post( $post_id ) ) {
			return new \WP_Error( 'rest_post_invalid_id', __( 'Invalid content ID.', 'assist-accessibility' ), array( 'status' => 404 ) );
		}

		return Capabilities::current_user_can_scan_post( $post_id ) ? true : $this->forbidden();
	}

	/**
	 * Permission: edit the content an issue belongs to.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return true|\WP_Error
	 */
	public function can_edit_issue( $request ) {
		$issue = $this->plugin->issues()->get( (int) $request['id'] );

		if ( ! $issue ) {
			return new \WP_Error( 'assist_accessibility_invalid_issue', __( 'Invalid issue ID.', 'assist-accessibility' ), array( 'status' => 404 ) );
		}

		if ( Capabilities::current_user_can_scan_post( (int) $issue->content_id ) || Capabilities::current_user_can_manage() ) {
			return true;
		}

		return $this->forbidden();
	}

	/**
	 * Permission: manage the plugin.
	 *
	 * @return true|\WP_Error
	 */
	public function can_manage() {
		return Capabilities::current_user_can_manage() ? true : $this->forbidden();
	}

	/**
	 * GET /posts/{id}/issues
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response
	 */
	public function get_post_issues( $request ) {
		return rest_ensure_response( IssuePresenter::post_payload( $this->plugin, (int) $request['id'], (string) $request['status'] ) );
	}

	/**
	 * POST /posts/{id}/scan
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function scan_post( $request ) {
		$post_id = (int) $request['id'];

		if ( ! in_array( get_post_type( $post_id ), (array) Options::get( 'content_types', array() ), true ) ) {
			return new \WP_Error( 'assist_accessibility_type_not_scanned', __( 'This content type is not selected for scanning in the plugin settings.', 'assist-accessibility' ), array( 'status' => 400 ) );
		}

		$result = $this->plugin->scanner()->scan_post( $post_id );
		if ( is_wp_error( $result ) ) {
			$result->add_data( array( 'status' => 500 ) );
			return $result;
		}

		$payload           = IssuePresenter::post_payload( $this->plugin, $post_id );
		$payload['result'] = array(
			'inserted' => (int) $result['inserted'],
			'reopened' => (int) $result['reopened'],
			'resolved' => (int) $result['resolved'],
		);

		return rest_ensure_response( $payload );
	}

	/**
	 * POST /issues/{id}/dismiss
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function dismiss_issue( $request ) {
		$id = (int) $request['id'];

		if ( ! $this->plugin->issues()->dismiss( $id, (string) $request['reason'], (string) $request['note'], get_current_user_id() ) ) {
			return new \WP_Error( 'assist_accessibility_dismiss_failed', __( 'The issue could not be dismissed.', 'assist-accessibility' ), array( 'status' => 500 ) );
		}

		return rest_ensure_response( IssuePresenter::issue( $this->plugin->issues()->get( $id ), $this->plugin->rules() ) );
	}

	/**
	 * POST /issues/{id}/reopen
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function reopen_issue( $request ) {
		$id = (int) $request['id'];

		if ( ! $this->plugin->issues()->reopen( $id ) ) {
			return new \WP_Error( 'assist_accessibility_reopen_failed', __( 'The issue could not be reopened.', 'assist-accessibility' ), array( 'status' => 500 ) );
		}

		return rest_ensure_response( IssuePresenter::issue( $this->plugin->issues()->get( $id ), $this->plugin->rules() ) );
	}

	/**
	 * GET /scan-status
	 *
	 * @return \WP_REST_Response
	 */
	public function scan_status() {
		return rest_ensure_response( $this->plugin->batch()->get_progress() );
	}

	/**
	 * Standard forbidden error.
	 *
	 * @return \WP_Error
	 */
	private function forbidden() {
		return new \WP_Error( 'rest_forbidden', __( 'Sorry, you are not allowed to do that.', 'assist-accessibility' ), array( 'status' => rest_authorization_required_code() ) );
	}
}
