<?php
/**
 * Typed accessor around the plugin's single settings option.
 *
 * @package AssistPress\AssistAccessibility
 */

namespace AssistPress\AssistAccessibility\Support;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Reads and writes the `assist_accessibility_settings` option.
 */
final class Options {

	const OPTION_KEY = 'assist_accessibility_settings';

	/**
	 * Get the full settings array, merged over defaults so new keys
	 * introduced in later versions always have a safe value.
	 *
	 * @return array
	 */
	public static function all() {
		$stored = get_option( self::OPTION_KEY, array() );
		if ( ! is_array( $stored ) ) {
			$stored = array();
		}
		return self::merge_defaults( self::defaults(), $stored );
	}

	/**
	 * Get a single setting by dot-notated key, e.g. "fixes.skip_link".
	 *
	 * @param string $key      Dot-notated key.
	 * @param mixed  $fallback Value returned when the key does not exist.
	 * @return mixed
	 */
	public static function get( $key, $fallback = null ) {
		$cursor = self::all();

		foreach ( explode( '.', $key ) as $segment ) {
			if ( is_array( $cursor ) && array_key_exists( $segment, $cursor ) ) {
				$cursor = $cursor[ $segment ];
			} else {
				return $fallback;
			}
		}

		return $cursor;
	}

	/**
	 * Persist the full settings array. Values are always sanitized here,
	 * even outside admin requests where the Settings API sanitize callback
	 * is not registered (sanitizing is idempotent, so a second pass by
	 * that callback changes nothing).
	 *
	 * @param array $settings Settings to store.
	 * @return bool
	 */
	public static function update( array $settings ) {
		return update_option( self::OPTION_KEY, Sanitizer::settings( $settings ) );
	}

	/**
	 * Default settings used on activation and to backfill missing keys.
	 *
	 * Fix defaults are deliberately conservative: only fixes that add
	 * missing attributes or screen-reader-only text (and never change the
	 * visual design or site behaviour) start enabled. Tests assert these
	 * stay in sync with each fix's own is_enabled_by_default().
	 *
	 * @return array
	 */
	public static function defaults() {
		return array(
			// General.
			'enabled'                   => true,
			'content_types'             => array( 'post', 'page' ),
			'hide_dismissed_by_default' => true,

			// Scanner.
			'scan_on_save'              => false,
			'scan_on_publish'           => true,
			'scheduled_scan'            => '',
			'include_drafts'            => false,
			'batch_size'                => 10,
			'disabled_rules'            => array(),

			// Fixes.
			'fixes'                     => array(
				'skip_link'            => false,
				'focus_outline'        => false,
				'document_attributes'  => true,
				'search_field_label'   => true,
				'comment_field_label'  => true,
				'tabindex_normalize'   => false,
				'viewport_scaling'     => false,
				'empty_search_message' => false,
				'read_more_context'    => true,
			),
			'skip_link_target'          => '',
			'focus_outline_color'       => '#4F46E5',

			// Diagnostics.
			'diagnostics_enabled'       => true,
			'diagnostics_roles'         => array( 'administrator', 'editor' ),

			// Reports.
			'data_retention_days'       => 180,
			'export_include_dismissed'  => false,
			'export_include_resolved'   => false,

			// Accessibility statement.
			'statement'                 => array(
				'organization_name'  => '',
				'website_url'        => '',
				'contact_email'      => '',
				'contact_phone'      => '',
				'contact_other'      => '',
				'standard'           => 'wcag22',
				'target_level'       => 'AA',
				'conformance_status' => 'not_assessed',
				'assessment_methods' => array( 'self', 'automated' ),
				'known_limitations'  => '',
				'response_time'      => '',
				'statement_date'     => '',
				'additional_info'    => '',
				'page_id'            => 0,
			),

			// Advanced.
			'debug_logging'             => false,
			'delete_data_on_uninstall'  => false,
		);
	}

	/**
	 * Recursively merge stored values over defaults.
	 *
	 * Unlike array_replace_recursive(), list-style arrays (content types,
	 * roles, disabled rules) are replaced wholesale rather than merged by
	 * numeric index, so un-checking an item actually removes it.
	 *
	 * @param array $defaults Default values.
	 * @param array $stored   Stored values.
	 * @return array
	 */
	private static function merge_defaults( array $defaults, array $stored ) {
		$merged = $defaults;

		foreach ( $stored as $key => $value ) {
			if ( ! array_key_exists( $key, $defaults ) ) {
				continue;
			}

			$default_value = $defaults[ $key ];
			$is_assoc      = is_array( $default_value ) && array_keys( $default_value ) !== range( 0, count( $default_value ) - 1 );

			if ( is_array( $default_value ) && $is_assoc && is_array( $value ) && ! empty( $default_value ) ) {
				$merged[ $key ] = self::merge_defaults( $default_value, $value );
			} else {
				$merged[ $key ] = $value;
			}
		}

		return $merged;
	}
}
