<?php
/**
 * Automatic scan triggers: on publish/update and on save.
 *
 * @package AssistPress\AssistAccessibility
 */

namespace AssistPress\AssistAccessibility\Scanner\Engine;

use AssistPress\AssistAccessibility\Plugin;
use AssistPress\AssistAccessibility\Support\Options;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Hooks content saves to single-item scans.
 */
final class AutoScan {

	/**
	 * Plugin container.
	 *
	 * @var Plugin
	 */
	private $plugin;

	/**
	 * Content already scanned in this request, as post ID => content hash.
	 * Block editor saves can fire the hook more than once for the same
	 * content; a later change to the same post in the same request (an
	 * import, a CLI script) is still scanned.
	 *
	 * @var array<int,string>
	 */
	private $scanned = array();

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
		// wp_after_insert_post fires once meta and terms are saved too
		// (including block editor REST saves and scheduled publishing).
		add_action( 'wp_after_insert_post', array( $this, 'maybe_scan' ), 20, 2 );
		add_action( 'deleted_post', array( $this, 'forget' ), 10, 2 );
		add_action( 'trashed_post', array( $this, 'on_trash' ), 10, 1 );
	}

	/**
	 * Decide whether a saved item should be scanned, and scan it.
	 *
	 * @param int      $post_id Post ID.
	 * @param \WP_Post $post    Post object.
	 * @return void
	 */
	public function maybe_scan( $post_id, $post ) {
		if ( ! $post instanceof \WP_Post || ( isset( $this->scanned[ $post_id ] ) && md5( $post->post_content ) === $this->scanned[ $post_id ] ) ) {
			return;
		}
		if ( ! Options::get( 'enabled', true ) ) {
			return;
		}
		if ( wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) {
			return;
		}
		if ( in_array( $post->post_status, array( 'auto-draft', 'trash', 'inherit' ), true ) ) {
			return;
		}
		if ( ! in_array( $post->post_type, (array) Options::get( 'content_types', array() ), true ) ) {
			return;
		}
		if ( ! self::should_scan( $post->post_status, (bool) Options::get( 'scan_on_publish', true ), (bool) Options::get( 'scan_on_save', false ) ) ) {
			return;
		}

		$this->scanned[ $post_id ] = md5( $post->post_content );
		$this->plugin->scanner()->scan_post( $post_id );
	}

	/**
	 * Trigger policy. "Scan on publish" covers publishing and updating
	 * published content; "scan on save" adds drafts and other statuses.
	 *
	 * @param string $status     Post status after the save.
	 * @param bool   $on_publish scan_on_publish setting.
	 * @param bool   $on_save    scan_on_save setting.
	 * @return bool
	 */
	public static function should_scan( $status, $on_publish, $on_save ) {
		if ( 'publish' === $status ) {
			return $on_publish || $on_save;
		}
		return $on_save;
	}

	/**
	 * Remove stored issues for deleted or trashed content. Restored items
	 * get fresh results on their next scan.
	 *
	 * @param int           $post_id Post ID.
	 * @param \WP_Post|null $post    Post object (deleted_post, WP 5.5+).
	 * @return void
	 */
	public function forget( $post_id, $post = null ) {
		if ( $post instanceof \WP_Post && 'revision' === $post->post_type ) {
			return;
		}
		$this->plugin->issues()->delete_for_content( (int) $post_id );
	}

	/**
	 * A trashed item leaves the scan scope: drop its open and fixed
	 * results, but keep dismissals (with their notes) so review decisions
	 * survive if the item is restored and scanned again.
	 *
	 * @param int $post_id Post ID.
	 * @return void
	 */
	public function on_trash( $post_id ) {
		$this->plugin->issues()->delete_for_content( (int) $post_id, true );
	}
}
