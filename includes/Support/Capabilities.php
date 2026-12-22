<?php
/**
 * Central place for the capability checks used throughout the plugin.
 *
 * Keeping these in one class (rather than scattering current_user_can()
 * calls) makes the permission model auditable in one read, per the
 * plugin's security principles.
 *
 * @package AssistPress\AssistAccessibility
 */

namespace AssistPress\AssistAccessibility\Support;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Capability checks for every protected action in the plugin.
 */
final class Capabilities {

	/**
	 * Capability required for settings, global reports, and fix configuration.
	 *
	 * @return string
	 */
	public static function manage() {
		return apply_filters( 'assist_accessibility_manage_capability', 'manage_options' );
	}

	/**
	 * Whether the current user may manage the plugin.
	 *
	 * @return bool
	 */
	public static function current_user_can_manage() {
		return current_user_can( self::manage() );
	}

	/**
	 * Whether the current user may scan/view issues for a specific content item.
	 *
	 * @param int $post_id Post ID.
	 * @return bool
	 */
	public static function current_user_can_scan_post( $post_id ) {
		return current_user_can( 'edit_post', $post_id );
	}

	/**
	 * Whether the current user is allowed to use front-end diagnostic mode,
	 * based on the configurable role allow-list in settings.
	 *
	 * @return bool
	 */
	public static function current_user_can_use_diagnostics() {
		if ( ! is_user_logged_in() ) {
			return false;
		}

		if ( current_user_can( self::manage() ) ) {
			return true;
		}

		$allowed_roles = Options::get( 'diagnostics_roles', array( 'administrator', 'editor' ) );
		$user          = wp_get_current_user();

		if ( empty( $allowed_roles ) || empty( $user->roles ) ) {
			return false;
		}

		return (bool) array_intersect( $allowed_roles, $user->roles );
	}
}
