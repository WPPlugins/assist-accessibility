<?php
/**
 * Base class for the plugin's admin screens.
 *
 * @package AssistPress\AssistAccessibility
 */

namespace AssistPress\AssistAccessibility\Admin\Pages;

use AssistPress\AssistAccessibility\Admin\View;
use AssistPress\AssistAccessibility\Plugin;
use AssistPress\AssistAccessibility\Support\Capabilities;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * One admin screen.
 */
abstract class AbstractPage {

	/**
	 * Plugin container.
	 *
	 * @var Plugin
	 */
	protected $plugin;

	/**
	 * Hook suffix returned by add_submenu_page().
	 *
	 * @var string
	 */
	protected $hook_suffix = '';

	/**
	 * Constructor.
	 *
	 * @param Plugin $plugin Plugin container.
	 */
	public function __construct( Plugin $plugin ) {
		$this->plugin = $plugin;
	}

	/**
	 * Menu slug.
	 *
	 * @return string
	 */
	abstract public function slug();

	/**
	 * Page title.
	 *
	 * @return string
	 */
	abstract public function title();

	/**
	 * Render the page body.
	 *
	 * @return void
	 */
	abstract protected function render_body();

	/**
	 * Menu label (defaults to the title).
	 *
	 * @return string
	 */
	public function menu_title() {
		return $this->title();
	}

	/**
	 * Capability required to open the page.
	 *
	 * @return string
	 */
	public function capability() {
		return Capabilities::manage();
	}

	/**
	 * Store the hook suffix.
	 *
	 * @param string $hook_suffix Hook suffix.
	 * @return void
	 */
	public function set_hook_suffix( $hook_suffix ) {
		$this->hook_suffix = (string) $hook_suffix;
	}

	/**
	 * Hook suffix.
	 *
	 * @return string
	 */
	public function hook_suffix() {
		return $this->hook_suffix;
	}

	/**
	 * Runs on load-{hook} before output (process actions, redirect).
	 *
	 * @return void
	 */
	public function load() {}

	/**
	 * Enqueue screen-specific assets (admin.css is enqueued for all).
	 *
	 * @return void
	 */
	public function enqueue() {}

	/**
	 * Render the full page.
	 *
	 * @return void
	 */
	public function render() {
		if ( ! current_user_can( $this->capability() ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to access this page.', 'assist-accessibility' ), 403 );
		}

		echo '<div class="wrap assist-a11y-wrap">';
		echo '<h1 class="wp-heading-inline">' . esc_html( $this->title() ) . '</h1>';
		$this->header_actions();
		echo '<hr class="wp-header-end">';
		View::render_result_notice();
		settings_errors();
		$this->render_body();
		echo '</div>';
	}

	/**
	 * Optional buttons next to the page title.
	 *
	 * @return void
	 */
	protected function header_actions() {}
}
