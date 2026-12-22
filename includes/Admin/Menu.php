<?php
/**
 * Registers the "Accessibility" admin menu and its screens.
 *
 * @package AssistPress\AssistAccessibility
 */

namespace AssistPress\AssistAccessibility\Admin;

use AssistPress\AssistAccessibility\Admin\Pages;
use AssistPress\AssistAccessibility\Plugin;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Admin menu.
 */
final class Menu {

	const PARENT_SLUG = 'assist-accessibility';

	/**
	 * Plugin container.
	 *
	 * @var Plugin
	 */
	private $plugin;

	/**
	 * Page objects keyed by slug.
	 *
	 * @var Pages\AbstractPage[]
	 */
	private $pages = array();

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
		add_action( 'admin_menu', array( $this, 'add_pages' ) );
	}

	/**
	 * Page objects in menu order.
	 *
	 * @return Pages\AbstractPage[]
	 */
	public function pages() {
		if ( ! $this->pages ) {
			$classes = array(
				Pages\DashboardPage::class,
				Pages\ScanPage::class,
				Pages\IssuesPage::class,
				Pages\MediaPage::class,
				Pages\FixesPage::class,
				Pages\DiagnosticsPage::class,
				Pages\ManualReviewPage::class,
				Pages\StatementPage::class,
				Pages\SettingsPage::class,
				Pages\HelpPage::class,
				Pages\ReportsPage::class,
			);
			foreach ( $classes as $class ) {
				$page                         = new $class( $this->plugin );
				$this->pages[ $page->slug() ] = $page;
			}
		}
		return $this->pages;
	}

	/**
	 * Add the menu and submenus.
	 *
	 * @return void
	 */
	public function add_pages() {
		$pages     = $this->pages();
		$dashboard = $pages[ self::PARENT_SLUG ];

		add_menu_page(
			$dashboard->title(),
			__( 'Accessibility', 'assist-accessibility' ),
			$dashboard->capability(),
			self::PARENT_SLUG,
			array( $dashboard, 'render' ),
			'dashicons-universal-access-alt',
			80
		);

		foreach ( $pages as $slug => $page ) {
			$hook = add_submenu_page( self::PARENT_SLUG, $page->title(), $page->menu_title(), $page->capability(), $slug, array( $page, 'render' ) );
			if ( $hook ) {
				$page->set_hook_suffix( $hook );
				add_action( 'load-' . $hook, array( $page, 'load' ) );
			}
		}
	}

	/**
	 * Find the page for a hook suffix.
	 *
	 * @param string $hook_suffix Hook suffix.
	 * @return Pages\AbstractPage|null
	 */
	public function page_for_hook( $hook_suffix ) {
		foreach ( $this->pages() as $page ) {
			if ( '' !== $page->hook_suffix() && $page->hook_suffix() === $hook_suffix ) {
				return $page;
			}
		}
		return null;
	}
}
