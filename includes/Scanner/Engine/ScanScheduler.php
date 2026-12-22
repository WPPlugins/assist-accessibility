<?php
/**
 * WP-Cron integration: scheduled full-site scans, background batch
 * processing, and daily data-retention maintenance.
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
 * Cron hooks and schedules.
 */
final class ScanScheduler {

	const HOOK_SCHEDULED   = 'assist_accessibility_scheduled_scan';
	const HOOK_PROCESS     = 'assist_accessibility_process_scan';
	const HOOK_MAINTENANCE = 'assist_accessibility_daily_maintenance';
	const MONTHLY          = 'assist_a11y_monthly';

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
		add_filter( 'cron_schedules', array( __CLASS__, 'add_schedules' ) ); // phpcs:ignore WordPress.WP.CronInterval.CronSchedulesInterval -- 30-day interval, not a short one.
		add_action( self::HOOK_SCHEDULED, array( $this, 'start_scheduled_scan' ) );
		add_action( self::HOOK_PROCESS, array( $this, 'process_batch' ) );
		add_action( self::HOOK_MAINTENANCE, array( $this, 'maintenance' ) );
		add_action( 'admin_init', array( __CLASS__, 'ensure_events' ) );
	}

	/**
	 * Add a monthly recurrence (core has hourly/twicedaily/daily/weekly).
	 *
	 * @param array $schedules Schedules.
	 * @return array
	 */
	public static function add_schedules( $schedules ) {
		$schedules[ self::MONTHLY ] = array(
			'interval' => 30 * DAY_IN_SECONDS,
			'display'  => __( 'Once every 30 days', 'assist-accessibility' ),
		);
		return $schedules;
	}

	/**
	 * Post statuses covered by full-site scans.
	 *
	 * @return string[]
	 */
	public static function statuses() {
		return Options::get( 'include_drafts', false )
			? array( 'publish', 'private', 'future', 'draft', 'pending' )
			: array( 'publish', 'private' );
	}

	/**
	 * (Re)schedule the recurring scan for a frequency setting.
	 *
	 * @param string $frequency '', daily, weekly or monthly.
	 * @return void
	 */
	public static function sync( $frequency ) {
		wp_clear_scheduled_hook( self::HOOK_SCHEDULED );

		$recurrences = array(
			'daily'   => 'daily',
			'weekly'  => 'weekly',
			'monthly' => self::MONTHLY,
		);

		if ( isset( $recurrences[ $frequency ] ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, $recurrences[ $frequency ], self::HOOK_SCHEDULED );
		}
	}

	/**
	 * Make sure the daily maintenance event exists.
	 *
	 * @return void
	 */
	public static function ensure_maintenance() {
		if ( ! wp_next_scheduled( self::HOOK_MAINTENANCE ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', self::HOOK_MAINTENANCE );
		}
	}

	/**
	 * Re-create missing events: the daily maintenance event, and the
	 * scheduled scan if one is configured. Plugin updates do not run the
	 * activation hook, and cron entries can be lost, so this runs on
	 * admin_init (a cheap check against the autoloaded cron option).
	 *
	 * @return void
	 */
	public static function ensure_events() {
		self::ensure_maintenance();

		$schedule = (string) Options::get( 'scheduled_scan', '' );
		if ( '' !== $schedule && ! wp_next_scheduled( self::HOOK_SCHEDULED ) ) {
			self::sync( $schedule );
		}
	}

	/**
	 * Remove every event this plugin scheduled (deactivation).
	 *
	 * @return void
	 */
	public static function unschedule_all() {
		wp_clear_scheduled_hook( self::HOOK_SCHEDULED );
		wp_clear_scheduled_hook( self::HOOK_PROCESS );
		wp_clear_scheduled_hook( self::HOOK_MAINTENANCE );
	}

	/**
	 * Queue the next background batch.
	 *
	 * @param int $delay Seconds from now.
	 * @return void
	 */
	public static function queue_next( $delay = 30 ) {
		if ( ! wp_next_scheduled( self::HOOK_PROCESS ) ) {
			wp_schedule_single_event( time() + max( 0, (int) $delay ), self::HOOK_PROCESS );
		}
	}

	/**
	 * Cron: begin a scheduled full-site scan.
	 *
	 * @return void
	 */
	public function start_scheduled_scan() {
		if ( ! Options::get( 'enabled', true ) ) {
			return;
		}

		$batch = $this->plugin->batch();

		// Never interrupt a run in progress; help it finish instead.
		if ( ! $batch->is_running() ) {
			$batch->start_query(
				(array) Options::get( 'content_types', array() ),
				self::statuses(),
				__( 'Scheduled full-site scan', 'assist-accessibility' ),
				'scheduled'
			);
		}

		self::queue_next( 0 );
	}

	/**
	 * Cron: process one batch, re-queueing until the run is finished.
	 *
	 * @return void
	 */
	public function process_batch() {
		$progress = $this->plugin->batch()->run_batch( max( 10, (int) Options::get( 'batch_size', 10 ) * 2 ) );

		if ( ! empty( $progress['active'] ) ) {
			self::queue_next( empty( $progress['busy'] ) ? 15 : 60 );
		}
	}

	/**
	 * Cron: daily data-retention pruning of resolved issues.
	 *
	 * @return void
	 */
	public function maintenance() {
		$this->plugin->issues()->prune( (int) Options::get( 'data_retention_days', 180 ) );
	}
}
