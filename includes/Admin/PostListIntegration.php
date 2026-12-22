<?php
/**
 * Posts/Pages list integration: "Accessibility" column, a "Scan
 * accessibility" row action, and a bulk scan action.
 *
 * @package AssistPress\AssistAccessibility
 */

namespace AssistPress\AssistAccessibility\Admin;

use AssistPress\AssistAccessibility\Database\IssuesRepository;
use AssistPress\AssistAccessibility\Plugin;
use AssistPress\AssistAccessibility\Support\Capabilities;
use AssistPress\AssistAccessibility\Support\Options;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * List screen integration.
 */
final class PostListIntegration {

	/**
	 * Bulk scans up to this many items run immediately; larger selections
	 * are handed to the batch runner on the Scan screen.
	 */
	const SYNC_LIMIT = 20;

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
		add_action( 'admin_init', array( $this, 'setup' ) );
		add_action( 'admin_notices', array( $this, 'bulk_notice' ) );
		add_filter( 'removable_query_args', array( $this, 'removable_args' ) );
	}

	/**
	 * Hook per enabled content type.
	 *
	 * @return void
	 */
	public function setup() {
		foreach ( (array) Options::get( 'content_types', array() ) as $type ) {
			add_filter( "manage_{$type}_posts_columns", array( $this, 'add_column' ) );
			add_action( "manage_{$type}_posts_custom_column", array( $this, 'render_column' ), 10, 2 );
			add_filter( "bulk_actions-edit-{$type}", array( $this, 'add_bulk_action' ) );
			add_filter( "handle_bulk_actions-edit-{$type}", array( $this, 'handle_bulk_action' ), 10, 3 );
		}

		add_filter( 'post_row_actions', array( $this, 'row_action' ), 10, 2 );
		add_filter( 'page_row_actions', array( $this, 'row_action' ), 10, 2 );
	}

	/**
	 * Add the column.
	 *
	 * @param array $columns Columns.
	 * @return array
	 */
	public function add_column( $columns ) {
		$columns['assist_a11y'] = __( 'Accessibility', 'assist-accessibility' );
		return $columns;
	}

	/**
	 * Render the column from the cached last-scan meta (no extra queries:
	 * list tables prime the post meta cache).
	 *
	 * @param string $column  Column key.
	 * @param int    $post_id Post ID.
	 * @return void
	 */
	public function render_column( $column, $post_id ) {
		if ( 'assist_a11y' !== $column ) {
			return;
		}

		$meta = get_post_meta( $post_id, IssuesRepository::META_LAST_SCAN, true );
		if ( ! is_array( $meta ) ) {
			echo '<span class="assist-a11y-muted">' . esc_html__( 'Not scanned', 'assist-accessibility' ) . '</span>';
			return;
		}

		$summary = View::counts_summary( isset( $meta['counts'] ) ? (array) $meta['counts'] : array() );
		if ( '' === $summary ) {
			echo esc_html__( 'No automated issues found', 'assist-accessibility' );
			return;
		}

		if ( Capabilities::current_user_can_manage() ) {
			printf( '<a href="%s">%s</a>', esc_url( View::page_url( 'assist-accessibility-issues', array( 'content_id' => (int) $post_id ) ) ), esc_html( $summary ) );
		} else {
			echo esc_html( $summary );
		}
	}

	/**
	 * Row action "Scan accessibility".
	 *
	 * @param array    $actions Actions.
	 * @param \WP_Post $post    Post.
	 * @return array
	 */
	public function row_action( $actions, $post ) {
		if ( ! in_array( $post->post_type, (array) Options::get( 'content_types', array() ), true ) || 'trash' === $post->post_status || ! Capabilities::current_user_can_scan_post( $post->ID ) ) {
			return $actions;
		}

		$url = wp_nonce_url(
			add_query_arg(
				array(
					'action'  => 'assist_a11y_scan_item',
					'post_id' => (int) $post->ID,
				),
				admin_url( 'admin-post.php' )
			),
			'assist_a11y_scan_item_' . $post->ID
		);

		$actions['assist_a11y_scan'] = sprintf(
			'<a href="%1$s">%2$s<span class="screen-reader-text"> %3$s</span></a>',
			esc_url( $url ),
			esc_html__( 'Scan accessibility', 'assist-accessibility' ),
			/* translators: %s: post title. */
			esc_html( sprintf( __( 'of "%s"', 'assist-accessibility' ), get_the_title( $post ) ) )
		);

		return $actions;
	}

	/**
	 * Bulk action (plugin managers only; editors use the row action).
	 *
	 * @param array $actions Bulk actions.
	 * @return array
	 */
	public function add_bulk_action( $actions ) {
		if ( Capabilities::current_user_can_manage() ) {
			$actions['assist_a11y_scan'] = __( 'Scan for accessibility issues', 'assist-accessibility' );
		}
		return $actions;
	}

	/**
	 * Handle the bulk action. WordPress has already verified the list
	 * table nonce (bulk-posts) before this filter runs.
	 *
	 * @param string $redirect Redirect URL.
	 * @param string $action   Action.
	 * @param int[]  $post_ids Selected IDs.
	 * @return string
	 */
	public function handle_bulk_action( $redirect, $action, $post_ids ) {
		if ( 'assist_a11y_scan' !== $action || ! Capabilities::current_user_can_manage() ) {
			return $redirect;
		}

		$ids = array_values( array_filter( array_map( 'absint', (array) $post_ids ), array( Capabilities::class, 'current_user_can_scan_post' ) ) );
		if ( ! $ids ) {
			return $redirect;
		}

		if ( count( $ids ) <= self::SYNC_LIMIT ) {
			$new = 0;
			foreach ( $ids as $id ) {
				$result = $this->plugin->scanner()->scan_post( $id );
				if ( ! is_wp_error( $result ) ) {
					$new += (int) $result['inserted'] + (int) $result['reopened'];
				}
			}

			return add_query_arg(
				array(
					'assist_a11y_bulk_scanned' => count( $ids ),
					'assist_a11y_bulk_new'     => $new,
				),
				$redirect
			);
		}

		$batch = $this->plugin->batch();
		if ( $batch->is_running() ) {
			return add_query_arg( 'assist_a11y_bulk_busy', 1, $redirect );
		}

		/* translators: %s: number of items. */
		$batch->start_ids( $ids, sprintf( __( 'Bulk scan of %s items', 'assist-accessibility' ), number_format_i18n( count( $ids ) ) ), 'bulk' );

		return View::page_url( 'assist-accessibility-scan', array( 'autostart' => 1 ) );
	}

	/**
	 * Result notice on the list screen.
	 *
	 * @return void
	 */
	public function bulk_notice() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || ! in_array( $screen->base, array( 'edit', 'post' ), true ) ) {
			return;
		}

		// Row-action and meta-box scans redirect back here with a result code.
		View::render_result_notice();

		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Display-only counts from our own redirect.
		if ( isset( $_GET['assist_a11y_bulk_busy'] ) ) {
			View::notice( __( 'Another scan is already running. Wait for it to finish (see Accessibility > Accessibility Scan), then try again.', 'assist-accessibility' ), 'warning' );
			return;
		}

		if ( ! isset( $_GET['assist_a11y_bulk_scanned'] ) ) {
			return;
		}

		$scanned = absint( $_GET['assist_a11y_bulk_scanned'] );
		$new     = isset( $_GET['assist_a11y_bulk_new'] ) ? absint( $_GET['assist_a11y_bulk_new'] ) : 0;
		// phpcs:enable WordPress.Security.NonceVerification.Recommended

		View::notice(
			sprintf(
				/* translators: 1: scanned items, 2: new or reopened issues. */
				_n( 'Scanned %1$s item: %2$s new or reopened issues.', 'Scanned %1$s items: %2$s new or reopened issues.', $scanned, 'assist-accessibility' ),
				number_format_i18n( $scanned ),
				number_format_i18n( $new )
			)
		);
	}

	/**
	 * Strip our result args from the URL after display.
	 *
	 * @param string[] $args Removable args.
	 * @return string[]
	 */
	public function removable_args( $args ) {
		return array_merge( $args, array( 'assist_a11y_bulk_scanned', 'assist_a11y_bulk_new', 'assist_a11y_bulk_busy', 'assist_a11y_notice' ) );
	}
}
