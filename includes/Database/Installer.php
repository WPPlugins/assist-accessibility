<?php
/**
 * Creates/upgrades the plugin's custom tables and seeds default options.
 *
 * @package AssistPress\AssistAccessibility
 */

namespace AssistPress\AssistAccessibility\Database;

use AssistPress\AssistAccessibility\Support\Options;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Schema management for the issues and manual-review tables.
 */
final class Installer {

	const DB_VERSION_OPTION = 'assist_accessibility_db_version';

	/**
	 * Run on activation. Idempotent, so it doubles as the upgrade routine
	 * whenever the stored schema version is behind the code.
	 *
	 * @return void
	 */
	public static function install() {
		self::create_tables();

		if ( false === get_option( Options::OPTION_KEY, false ) ) {
			add_option( Options::OPTION_KEY, Options::defaults() );
		}

		update_option( self::DB_VERSION_OPTION, ASSIST_ACCESSIBILITY_DB_VERSION );
	}

	/**
	 * Re-run the schema routine if the stored version differs from the
	 * code's, so updates (including auto-updates) never need a manual
	 * deactivate/reactivate cycle.
	 *
	 * @return void
	 */
	public static function maybe_upgrade() {
		if ( get_option( self::DB_VERSION_OPTION, '' ) !== ASSIST_ACCESSIBILITY_DB_VERSION ) {
			self::install();
		}
	}

	/**
	 * Create or update both tables with dbDelta().
	 *
	 * Timestamps (first/last detected, resolved, dismissed, updated) are
	 * stored in GMT and converted for display with get_date_from_gmt().
	 *
	 * @return void
	 */
	private static function create_tables() {
		global $wpdb;

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$charset_collate = $wpdb->get_charset_collate();
		$issues_table    = self::issues_table();
		$review_table    = self::manual_review_table();

		dbDelta(
			"CREATE TABLE {$issues_table} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			rule_id varchar(100) NOT NULL,
			content_id bigint(20) unsigned NOT NULL,
			content_type varchar(20) NOT NULL DEFAULT 'post',
			severity varchar(20) NOT NULL,
			message text NOT NULL,
			element_html text NULL,
			selector varchar(255) NULL,
			context longtext NULL,
			fingerprint char(64) NOT NULL,
			status varchar(20) NOT NULL DEFAULT 'open',
			dismissal_reason varchar(30) NULL,
			dismissal_note text NULL,
			dismissed_by bigint(20) unsigned NULL,
			dismissed_at datetime NULL,
			first_detected_at datetime NOT NULL,
			last_detected_at datetime NOT NULL,
			resolved_at datetime NULL,
			PRIMARY KEY  (id),
			UNIQUE KEY fingerprint (fingerprint),
			KEY content_status (content_id,status),
			KEY status_severity (status,severity),
			KEY rule_id (rule_id)
			) {$charset_collate};"
		);

		dbDelta(
			"CREATE TABLE {$review_table} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			item_key varchar(100) NOT NULL,
			status varchar(20) NOT NULL DEFAULT 'not_reviewed',
			note text NULL,
			updated_by bigint(20) unsigned NULL,
			updated_at datetime NOT NULL,
			PRIMARY KEY  (id),
			UNIQUE KEY item_key (item_key)
			) {$charset_collate};"
		);
	}

	/**
	 * Fully prefixed issues table name.
	 *
	 * @return string
	 */
	public static function issues_table() {
		global $wpdb;
		return $wpdb->prefix . 'assist_a11y_issues';
	}

	/**
	 * Fully prefixed manual review table name.
	 *
	 * @return string
	 */
	public static function manual_review_table() {
		global $wpdb;
		return $wpdb->prefix . 'assist_a11y_manual_review';
	}

	/**
	 * Drop both tables. Only called from uninstall.php, and only when the
	 * "delete data on uninstall" setting is enabled.
	 *
	 * @return void
	 */
	public static function drop_tables() {
		global $wpdb;
		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange -- Uninstall-only removal of the plugin's own tables.
		$wpdb->query( $wpdb->prepare( 'DROP TABLE IF EXISTS %i', self::issues_table() ) );
		$wpdb->query( $wpdb->prepare( 'DROP TABLE IF EXISTS %i', self::manual_review_table() ) );
		// phpcs:enable
	}
}
