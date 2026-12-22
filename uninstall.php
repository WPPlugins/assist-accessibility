<?php
/**
 * Uninstall: removes plugin data ONLY if "Delete all data when the plugin
 * is deleted" was enabled in Settings > Advanced. Otherwise everything is
 * kept, so reinstalling restores scan history, dismissals and settings.
 *
 * @package AssistPress\AssistAccessibility
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

/**
 * Remove this site's plugin data if the owner opted in.
 *
 * @return void
 */
function assist_accessibility_uninstall_site() {
	$settings = get_option( 'assist_accessibility_settings', array() );

	if ( ! is_array( $settings ) || empty( $settings['delete_data_on_uninstall'] ) ) {
		return;
	}

	global $wpdb;

	// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange -- Removing the plugin's own tables on opt-in uninstall.
	$wpdb->query( $wpdb->prepare( 'DROP TABLE IF EXISTS %i', $wpdb->prefix . 'assist_a11y_issues' ) );
	$wpdb->query( $wpdb->prepare( 'DROP TABLE IF EXISTS %i', $wpdb->prefix . 'assist_a11y_manual_review' ) );
	// phpcs:enable

	foreach ( array( 'assist_accessibility_settings', 'assist_accessibility_db_version', 'assist_accessibility_scan_state', 'assist_accessibility_last_scan_summary', 'assist_accessibility_scan_lock', 'assist_accessibility_rendered_report' ) as $option ) {
		delete_option( $option );
	}

	delete_post_meta_by_key( '_assist_a11y_last_scan' );
	foreach ( array( 'assist_a11y_diagnostics', 'assist_a11y_issues_per_page', 'assist_a11y_media_per_page' ) as $meta_key ) {
		delete_metadata( 'user', 0, $meta_key, '', true );
	}

	foreach ( array( 'assist_accessibility_scheduled_scan', 'assist_accessibility_process_scan', 'assist_accessibility_daily_maintenance' ) as $hook ) {
		wp_clear_scheduled_hook( $hook );
	}
}

if ( is_multisite() ) {
	$assist_accessibility_sites = get_sites(
		array(
			'fields' => 'ids',
			'number' => 0,
		)
	);
	foreach ( $assist_accessibility_sites as $assist_accessibility_site_id ) {
		switch_to_blog( $assist_accessibility_site_id );
		assist_accessibility_uninstall_site();
		restore_current_blog();
	}
} else {
	assist_accessibility_uninstall_site();
}
