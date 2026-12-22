<?php
/**
 * Settings: tabbed forms, each saving only its own section.
 *
 * @package AssistPress\AssistAccessibility
 */

namespace AssistPress\AssistAccessibility\Admin\Pages;

use AssistPress\AssistAccessibility\Admin\View;
use AssistPress\AssistAccessibility\Scanner\Rules\Category;
use AssistPress\AssistAccessibility\Support\Options;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Settings screen.
 */
final class SettingsPage extends AbstractPage {

	/**
	 * Slug.
	 *
	 * @return string
	 */
	public function slug() {
		return 'assist-accessibility-settings';
	}

	/**
	 * Title.
	 *
	 * @return string
	 */
	public function title() {
		return __( 'Settings', 'assist-accessibility' );
	}

	/**
	 * Tabs in display order.
	 *
	 * @return array<string,string>
	 */
	public static function tabs() {
		return array(
			'general'     => __( 'General', 'assist-accessibility' ),
			'scanner'     => __( 'Scanner', 'assist-accessibility' ),
			'fixes'       => __( 'Fixes', 'assist-accessibility' ),
			'diagnostics' => __( 'Diagnostics', 'assist-accessibility' ),
			'reports'     => __( 'Reports', 'assist-accessibility' ),
			'statement'   => __( 'Statement', 'assist-accessibility' ),
			'advanced'    => __( 'Advanced', 'assist-accessibility' ),
		);
	}

	/**
	 * Render.
	 *
	 * @return void
	 */
	protected function render_body() {
		$tabs = self::tabs();
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only tab selection.
		$tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'general';
		$tab = isset( $tabs[ $tab ] ) ? $tab : 'general';

		$post_types = get_post_types(
			array(
				'public'  => true,
				'show_ui' => true,
			),
			'objects'
		);
		unset( $post_types['attachment'] );

		$roles = wp_roles()->get_names();

		View::template(
			'settings',
			array(
				'tab'        => $tab,
				'tabs'       => $tabs,
				'settings'   => Options::all(),
				'post_types' => $post_types,
				'roles'      => $roles,
				'rules'      => $this->plugin->rules()->grouped_by_category(),
				'categories' => Category::labels(),
				'plugin'     => $this->plugin,
			)
		);
	}
}
