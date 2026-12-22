<?php
/**
 * Enqueues admin assets on the plugin's own screens only.
 *
 * @package AssistPress\AssistAccessibility
 */

namespace AssistPress\AssistAccessibility\Admin;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Admin asset loading.
 */
final class Assets {

	/**
	 * Admin menu.
	 *
	 * @var Menu
	 */
	private $menu;

	/**
	 * Constructor.
	 *
	 * @param Menu $menu Admin menu.
	 */
	public function __construct( Menu $menu ) {
		$this->menu = $menu;
	}

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function register() {
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue' ) );
	}

	/**
	 * Enqueue for the current screen.
	 *
	 * @param string $hook_suffix Hook suffix.
	 * @return void
	 */
	public function enqueue( $hook_suffix ) {
		$page = $this->menu->page_for_hook( (string) $hook_suffix );
		if ( ! $page ) {
			return;
		}

		wp_enqueue_style( 'assist-accessibility-admin', ASSIST_ACCESSIBILITY_URL . 'assets/css/admin.css', array(), ASSIST_ACCESSIBILITY_VERSION );
		$page->enqueue();
	}
}
