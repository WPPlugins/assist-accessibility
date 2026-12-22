<?php
/**
 * Composition root: builds services lazily and wires every module to
 * WordPress. No other class registers top-level hooks on its own.
 *
 * @package AssistPress\AssistAccessibility
 */

namespace AssistPress\AssistAccessibility;

use AssistPress\AssistAccessibility\Admin;
use AssistPress\AssistAccessibility\API\AjaxController;
use AssistPress\AssistAccessibility\API\RestController;
use AssistPress\AssistAccessibility\Database\Installer;
use AssistPress\AssistAccessibility\Database\IssuesRepository;
use AssistPress\AssistAccessibility\Database\ManualReviewRepository;
use AssistPress\AssistAccessibility\Diagnostics\FrontendDiagnostics;
use AssistPress\AssistAccessibility\Fixes\DefaultFixes;
use AssistPress\AssistAccessibility\Fixes\FixRegistry;
use AssistPress\AssistAccessibility\Media\MediaColumn;
use AssistPress\AssistAccessibility\Scanner\Engine\AutoScan;
use AssistPress\AssistAccessibility\Scanner\Engine\BatchRunner;
use AssistPress\AssistAccessibility\Scanner\Engine\DefaultRules;
use AssistPress\AssistAccessibility\Scanner\Engine\RuleRegistry;
use AssistPress\AssistAccessibility\Scanner\Engine\ScanScheduler;
use AssistPress\AssistAccessibility\Scanner\Engine\Scanner;
use AssistPress\AssistAccessibility\Settings\SettingsRegistry;
use AssistPress\AssistAccessibility\Support\Capabilities;
use AssistPress\AssistAccessibility\Support\Options;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The plugin container.
 */
final class Plugin {

	/**
	 * Sites handled directly during network (de)activation.
	 */
	const NETWORK_BATCH = 250;

	/**
	 * Singleton instance.
	 *
	 * @var Plugin|null
	 */
	private static $instance = null;

	/**
	 * Rule registry.
	 *
	 * @var RuleRegistry|null
	 */
	private $rules = null;

	/**
	 * Fix registry.
	 *
	 * @var FixRegistry|null
	 */
	private $fixes = null;

	/**
	 * Issues repository.
	 *
	 * @var IssuesRepository|null
	 */
	private $issues = null;

	/**
	 * Manual review repository.
	 *
	 * @var ManualReviewRepository|null
	 */
	private $manual_review = null;

	/**
	 * Scanner.
	 *
	 * @var Scanner|null
	 */
	private $scanner = null;

	/**
	 * Batch runner.
	 *
	 * @var BatchRunner|null
	 */
	private $batch = null;

	/**
	 * Admin menu (admin requests only).
	 *
	 * @var Admin\Menu|null
	 */
	private $menu = null;

	/**
	 * Get the instance.
	 *
	 * @return Plugin
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Wire everything. Called once on plugins_loaded.
	 *
	 * @return void
	 */
	public function boot() {
		if ( is_multisite() ) {
			add_action( 'wp_initialize_site', array( __CLASS__, 'initialize_site' ), 20 );
			add_filter( 'wpmu_drop_tables', array( __CLASS__, 'drop_site_tables' ), 10, 2 );
		}

		Installer::maybe_upgrade();

		add_action( 'init', array( $this, 'boot_fixes' ), 20 );

		( new AutoScan( $this ) )->register();
		( new ScanScheduler( $this ) )->register();
		( new SettingsRegistry( $this ) )->register();
		( new AjaxController( $this ) )->register();
		( new FrontendDiagnostics( $this ) )->register();

		add_action( 'rest_api_init', array( new RestController( $this ), 'register_routes' ) );

		if ( is_admin() ) {
			// admin-post.php and admin-ajax.php requests are admin context too.
			( new Admin\ActionHandler( $this ) )->register();
			$this->menu = new Admin\Menu( $this );
			$this->menu->register();
			( new Admin\Assets( $this->menu ) )->register();
			( new Admin\PostListIntegration( $this ) )->register();
			( new Admin\EditorIntegration( $this ) )->register();
			( new MediaColumn() )->register();
			add_filter( 'plugin_action_links_' . ASSIST_ACCESSIBILITY_BASENAME, array( $this, 'action_links' ) );
		}
	}


	/**
	 * Boot enabled front-end fixes. Nothing runs in wp-admin.
	 *
	 * @return void
	 */
	public function boot_fixes() {
		if ( is_admin() ) {
			return;
		}
		$this->fixes()->boot_enabled( (array) Options::get( 'fixes', array() ) );
	}

	/**
	 * Add Dashboard/Settings links on the Plugins screen.
	 *
	 * @param array $links Links.
	 * @return array
	 */
	public function action_links( $links ) {
		if ( Capabilities::current_user_can_manage() ) {
			array_unshift(
				$links,
				sprintf( '<a href="%s">%s</a>', esc_url( admin_url( 'admin.php?page=assist-accessibility-settings' ) ), esc_html__( 'Settings', 'assist-accessibility' ) ),
				sprintf( '<a href="%s">%s</a>', esc_url( admin_url( 'admin.php?page=assist-accessibility' ) ), esc_html__( 'Dashboard', 'assist-accessibility' ) )
			);
		}
		return $links;
	}

	/**
	 * Rule registry (built on first use, after translations are available).
	 *
	 * @return RuleRegistry
	 */
	public function rules() {
		if ( null === $this->rules ) {
			$this->rules = new RuleRegistry();
			DefaultRules::register( $this->rules );
		}
		return $this->rules;
	}

	/**
	 * Fix registry.
	 *
	 * @return FixRegistry
	 */
	public function fixes() {
		if ( null === $this->fixes ) {
			$this->fixes = new FixRegistry();
			DefaultFixes::register( $this->fixes );
		}
		return $this->fixes;
	}

	/**
	 * Issues repository.
	 *
	 * @return IssuesRepository
	 */
	public function issues() {
		if ( null === $this->issues ) {
			$this->issues = new IssuesRepository();
		}
		return $this->issues;
	}

	/**
	 * Manual review repository.
	 *
	 * @return ManualReviewRepository
	 */
	public function manual_review() {
		if ( null === $this->manual_review ) {
			$this->manual_review = new ManualReviewRepository();
		}
		return $this->manual_review;
	}

	/**
	 * Scanner.
	 *
	 * @return Scanner
	 */
	public function scanner() {
		if ( null === $this->scanner ) {
			$this->scanner = new Scanner( $this->rules(), $this->issues() );
		}
		return $this->scanner;
	}

	/**
	 * Batch runner.
	 *
	 * @return BatchRunner
	 */
	public function batch() {
		if ( null === $this->batch ) {
			$this->batch = new BatchRunner( $this->scanner() );
		}
		return $this->batch;
	}

	/**
	 * Activation: create tables, seed options, schedule maintenance.
	 *
	 * @param bool $network_wide Whether the plugin is network-activated.
	 * @return void
	 */
	public static function activate( $network_wide = false ) {
		self::for_each_site( $network_wide, array( __CLASS__, 'activate_site' ) );
	}

	/**
	 * Activation work for the current site: tables, maintenance event and
	 * (if configured) the scheduled scan.
	 *
	 * @return void
	 */
	public static function activate_site() {
		Installer::install();
		ScanScheduler::ensure_maintenance();

		$schedule = (string) Options::get( 'scheduled_scan', '' );
		if ( '' !== $schedule ) {
			// The monthly recurrence is registered via a filter.
			add_filter( 'cron_schedules', array( ScanScheduler::class, 'add_schedules' ) ); // phpcs:ignore WordPress.WP.CronInterval.ChangeDetected -- Adds a 30-day interval (ScanScheduler::add_schedules()).
			ScanScheduler::sync( $schedule );
		}
	}

	/**
	 * Run a per-site callback for the current site, or for each site when a
	 * plugin is network-(de)activated. Very large networks are capped; any
	 * remaining site is set up on its first request (Installer::maybe_upgrade()
	 * and ScanScheduler::ensure_events()).
	 *
	 * @param bool     $network_wide Network-wide (de)activation.
	 * @param callable $callback     Per-site callback.
	 * @return void
	 */
	private static function for_each_site( $network_wide, $callback ) {
		if ( ! $network_wide || ! is_multisite() ) {
			call_user_func( $callback );
			return;
		}

		foreach ( get_sites(
			array(
				'fields' => 'ids',
				'number' => self::NETWORK_BATCH,
			)
		) as $site_id ) {
			switch_to_blog( (int) $site_id );
			call_user_func( $callback );
			restore_current_blog();
		}
	}

	/**
	 * A site created while the plugin is network-active gets its tables and
	 * events at once (wp_initialize_site).
	 *
	 * @param \WP_Site $site New site.
	 * @return void
	 */
	public static function initialize_site( $site ) {
		if ( ! function_exists( 'is_plugin_active_for_network' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}
		if ( ! is_plugin_active_for_network( ASSIST_ACCESSIBILITY_BASENAME ) ) {
			return;
		}
		switch_to_blog( (int) $site->blog_id );
		self::activate_site();
		restore_current_blog();
	}

	/**
	 * Drop this plugin's tables along with a deleted site's own tables.
	 *
	 * @param string[] $tables  Tables core will drop.
	 * @param int      $site_id Site being deleted.
	 * @return string[]
	 */
	public static function drop_site_tables( $tables, $site_id ) {
		global $wpdb;
		$prefix   = $wpdb->get_blog_prefix( (int) $site_id );
		$tables[] = $prefix . 'assist_a11y_issues';
		$tables[] = $prefix . 'assist_a11y_manual_review';
		return $tables;
	}

	/**
	 * Deactivation: remove scheduled events. Data is kept; see uninstall.php.
	 *
	 * @param bool $network_wide Whether the plugin is network-deactivated.
	 * @return void
	 */
	public static function deactivate( $network_wide = false ) {
		self::for_each_site( $network_wide, array( ScanScheduler::class, 'unschedule_all' ) );
	}
}
