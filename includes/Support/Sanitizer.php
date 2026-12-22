<?php
/**
 * Settings sanitization and small shared sanitization helpers.
 *
 * @package AssistPress\AssistAccessibility
 */

namespace AssistPress\AssistAccessibility\Support;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Validates every settings value against an allow-list shape.
 */
final class Sanitizer {

	/**
	 * Which top-level settings keys each settings form/tab owns.
	 *
	 * Forms submit a hidden `_section` field; only that section's keys
	 * are taken from the submission, everything else is kept as stored.
	 * This is what lets unchecked checkboxes on one tab mean "off"
	 * without resetting every other tab.
	 *
	 * @return array<string,string[]>
	 */
	public static function section_keys() {
		return array(
			'general'     => array( 'enabled', 'content_types', 'hide_dismissed_by_default' ),
			'scanner'     => array( 'scan_on_save', 'scan_on_publish', 'scheduled_scan', 'include_drafts', 'batch_size', 'disabled_rules' ),
			'fixes'       => array( 'fixes', 'skip_link_target', 'focus_outline_color' ),
			'diagnostics' => array( 'diagnostics_enabled', 'diagnostics_roles' ),
			'reports'     => array( 'data_retention_days', 'export_include_dismissed', 'export_include_resolved' ),
			'statement'   => array( 'statement' ),
			'advanced'    => array( 'debug_logging', 'delete_data_on_uninstall' ),
		);
	}

	/**
	 * Merge one submitted settings section over the current settings.
	 *
	 * @param string $section Section key from section_keys().
	 * @param array  $input   Raw submitted values (unslashed by WordPress).
	 * @param array  $current Current, already-sanitized settings.
	 * @return array Complete, sanitized settings.
	 */
	public static function merge_section( $section, array $input, array $current ) {
		$sections = self::section_keys();
		if ( ! isset( $sections[ $section ] ) ) {
			return self::settings( $current );
		}

		$candidate = $current;

		foreach ( $sections[ $section ] as $key ) {
			if ( 'disabled_rules' === $key ) {
				$candidate['disabled_rules'] = self::disabled_rules_from_form( $input, isset( $current['disabled_rules'] ) ? (array) $current['disabled_rules'] : array() );
				continue;
			}

			if ( 'fixes' === $key ) {
				// Every fix checkbox on the form that is absent means "off".
				$submitted          = isset( $input['fixes'] ) && is_array( $input['fixes'] ) ? $input['fixes'] : array();
				$candidate['fixes'] = self::empty_value_for( 'fixes' );
				foreach ( $submitted as $fix_id => $value ) {
					if ( array_key_exists( $fix_id, $candidate['fixes'] ) ) {
						$candidate['fixes'][ $fix_id ] = ! empty( $value );
					}
				}
				continue;
			}

			if ( 'statement' === $key ) {
				$submitted = isset( $input['statement'] ) && is_array( $input['statement'] ) ? $input['statement'] : array();
				if ( ! isset( $submitted['assessment_methods'] ) ) {
					$submitted['assessment_methods'] = array();
				}
				// Fields not on the form (e.g. the linked page ID) are kept.
				$candidate['statement'] = array_merge( isset( $current['statement'] ) ? (array) $current['statement'] : array(), $submitted );
				continue;
			}

			// A key missing from a submitted form is an unchecked checkbox or
			// an emptied multi-select, so it maps to "off"/empty, not "unchanged".
			$candidate[ $key ] = array_key_exists( $key, $input ) ? $input[ $key ] : self::empty_value_for( $key );
		}

		return self::settings( $candidate );
	}

	/**
	 * Sanitize a complete settings array against the shape of
	 * Options::defaults(). Unknown keys are dropped; missing keys fall back
	 * to defaults. Idempotent: sanitizing clean output returns it unchanged.
	 *
	 * @param array $input Raw or previously-sanitized settings.
	 * @return array
	 */
	public static function settings( array $input ) {
		$defaults = Options::defaults();
		$clean    = array();

		// General.
		$clean['enabled']                   = self::bool( $input, 'enabled', $defaults );
		$clean['content_types']             = self::key_list( $input, 'content_types', $defaults, 'post_type_exists' );
		$clean['hide_dismissed_by_default'] = self::bool( $input, 'hide_dismissed_by_default', $defaults );

		// Scanner.
		$clean['scan_on_save']    = self::bool( $input, 'scan_on_save', $defaults );
		$clean['scan_on_publish'] = self::bool( $input, 'scan_on_publish', $defaults );
		$clean['scheduled_scan']  = self::choice( $input, 'scheduled_scan', array( '', 'daily', 'weekly', 'monthly' ), $defaults );
		$clean['include_drafts']  = self::bool( $input, 'include_drafts', $defaults );
		$clean['batch_size']      = isset( $input['batch_size'] ) ? max( 1, min( 50, (int) $input['batch_size'] ) ) : $defaults['batch_size'];
		$clean['disabled_rules']  = self::key_list( $input, 'disabled_rules', $defaults );

		// Fixes.
		$clean['fixes'] = array();
		foreach ( $defaults['fixes'] as $fix_id => $default_value ) {
			$clean['fixes'][ $fix_id ] = isset( $input['fixes'] ) && is_array( $input['fixes'] ) && array_key_exists( $fix_id, $input['fixes'] )
				? ! empty( $input['fixes'][ $fix_id ] )
				: (bool) $default_value;
		}
		$clean['skip_link_target']    = isset( $input['skip_link_target'] ) ? self::html_id( $input['skip_link_target'] ) : $defaults['skip_link_target'];
		$color                        = isset( $input['focus_outline_color'] ) ? sanitize_hex_color( (string) $input['focus_outline_color'] ) : '';
		$clean['focus_outline_color'] = $color ? $color : $defaults['focus_outline_color'];

		// Diagnostics.
		$clean['diagnostics_enabled'] = self::bool( $input, 'diagnostics_enabled', $defaults );
		$clean['diagnostics_roles']   = self::key_list( $input, 'diagnostics_roles', $defaults );

		// Reports.
		$clean['data_retention_days']      = isset( $input['data_retention_days'] ) ? max( 0, min( 3650, (int) $input['data_retention_days'] ) ) : $defaults['data_retention_days'];
		$clean['export_include_dismissed'] = self::bool( $input, 'export_include_dismissed', $defaults );
		$clean['export_include_resolved']  = self::bool( $input, 'export_include_resolved', $defaults );

		// Statement.
		$statement_input    = isset( $input['statement'] ) && is_array( $input['statement'] ) ? $input['statement'] : array();
		$clean['statement'] = self::statement( $statement_input, $defaults['statement'] );

		// Advanced.
		$clean['debug_logging']            = self::bool( $input, 'debug_logging', $defaults );
		$clean['delete_data_on_uninstall'] = self::bool( $input, 'delete_data_on_uninstall', $defaults );

		return $clean;
	}

	/**
	 * Sanitize the accessibility statement sub-array.
	 *
	 * @param array $input    Raw statement values.
	 * @param array $defaults Statement defaults.
	 * @return array
	 */
	public static function statement( array $input, array $defaults ) {
		$text = function ( $key ) use ( $input, $defaults ) {
			return isset( $input[ $key ] ) ? sanitize_text_field( (string) $input[ $key ] ) : $defaults[ $key ];
		};

		$textarea = function ( $key ) use ( $input, $defaults ) {
			return isset( $input[ $key ] ) ? sanitize_textarea_field( (string) $input[ $key ] ) : $defaults[ $key ];
		};

		$clean = array(
			'organization_name'  => $text( 'organization_name' ),
			'website_url'        => isset( $input['website_url'] ) ? esc_url_raw( (string) $input['website_url'] ) : $defaults['website_url'],
			'contact_email'      => isset( $input['contact_email'] ) ? sanitize_email( (string) $input['contact_email'] ) : $defaults['contact_email'],
			'contact_phone'      => $text( 'contact_phone' ),
			'contact_other'      => $textarea( 'contact_other' ),
			'standard'           => self::choice( $input, 'standard', array( 'wcag21', 'wcag22' ), $defaults ),
			'target_level'       => self::choice( $input, 'target_level', array( 'A', 'AA', 'AAA' ), $defaults ),
			'conformance_status' => self::choice( $input, 'conformance_status', array( 'full', 'partial', 'non', 'not_assessed' ), $defaults ),
			'assessment_methods' => array(),
			'known_limitations'  => $textarea( 'known_limitations' ),
			'response_time'      => $text( 'response_time' ),
			'statement_date'     => $defaults['statement_date'],
			'additional_info'    => $textarea( 'additional_info' ),
			'page_id'            => isset( $input['page_id'] ) ? absint( $input['page_id'] ) : $defaults['page_id'],
		);

		$allowed_methods = array( 'self', 'external', 'automated', 'user_testing' );
		$methods         = isset( $input['assessment_methods'] ) && is_array( $input['assessment_methods'] ) ? $input['assessment_methods'] : ( isset( $input['assessment_methods'] ) ? array() : $defaults['assessment_methods'] );
		foreach ( $methods as $method ) {
			$method = sanitize_key( $method );
			if ( in_array( $method, $allowed_methods, true ) && ! in_array( $method, $clean['assessment_methods'], true ) ) {
				$clean['assessment_methods'][] = $method;
			}
		}

		if ( isset( $input['statement_date'] ) ) {
			$date                    = sanitize_text_field( (string) $input['statement_date'] );
			$clean['statement_date'] = preg_match( '/^(\d{4})-(\d{2})-(\d{2})$/', $date, $parts ) && checkdate( (int) $parts[2], (int) $parts[3], (int) $parts[1] ) ? $date : '';
		}

		return $clean;
	}

	/**
	 * Compute the disabled-rules list from a rules form submission.
	 *
	 * The form lists every rule it rendered in `rules_present[]` and every
	 * checked (enabled) rule in `enabled_rules[]`. Rules that were not on
	 * the form (e.g. registered by an add-on that is currently inactive)
	 * keep whatever state they had.
	 *
	 * @param array    $input            Raw form input.
	 * @param string[] $current_disabled Currently disabled rule IDs.
	 * @return string[]
	 */
	public static function disabled_rules_from_form( array $input, array $current_disabled ) {
		$present = isset( $input['rules_present'] ) && is_array( $input['rules_present'] ) ? array_map( 'sanitize_key', $input['rules_present'] ) : array();
		$enabled = isset( $input['enabled_rules'] ) && is_array( $input['enabled_rules'] ) ? array_map( 'sanitize_key', $input['enabled_rules'] ) : array();

		$kept     = array_diff( array_map( 'sanitize_key', $current_disabled ), $present );
		$disabled = array_diff( $present, $enabled );

		return array_values( array_unique( array_filter( array_merge( $kept, $disabled ) ) ) );
	}

	/**
	 * Normalize a raw HTML snippet for storage: collapse whitespace and
	 * truncate. The markup itself is intentionally kept (an <img> with no
	 * alt has no text, so stripping tags would leave nothing to show).
	 * Every template and API response escapes it on output.
	 *
	 * @param string $html   Raw HTML snippet.
	 * @param int    $length Max length before truncation.
	 * @return string
	 */
	public static function snippet( $html, $length = 300 ) {
		$html = trim( (string) preg_replace( '/\s+/u', ' ', (string) $html ) );

		if ( function_exists( 'mb_strlen' ) ) {
			if ( mb_strlen( $html ) > $length ) {
				$html = mb_substr( $html, 0, $length ) . '…';
			}
		} elseif ( strlen( $html ) > $length ) {
			$html = substr( $html, 0, $length ) . '…';
		}

		return $html;
	}

	/**
	 * Sanitize a value intended for an HTML id attribute (no leading "#").
	 *
	 * @param string $value Raw value.
	 * @return string
	 */
	public static function html_id( $value ) {
		$value = ltrim( trim( (string) $value ), '#' );
		return (string) preg_replace( '/[^A-Za-z0-9\-_:.]/', '', $value );
	}

	/**
	 * Empty value used when a section key is absent from a submission.
	 *
	 * @param string $key Settings key.
	 * @return mixed
	 */
	private static function empty_value_for( $key ) {
		$defaults = Options::defaults();
		if ( ! array_key_exists( $key, $defaults ) ) {
			return null;
		}
		if ( is_bool( $defaults[ $key ] ) ) {
			return false;
		}
		if ( 'fixes' === $key ) {
			return array_fill_keys( array_keys( $defaults['fixes'] ), false );
		}
		if ( is_array( $defaults[ $key ] ) ) {
			return array();
		}
		return $defaults[ $key ];
	}

	/**
	 * Boolean setting with default fallback.
	 *
	 * @param array  $input    Input.
	 * @param string $key      Key.
	 * @param array  $defaults Defaults.
	 * @return bool
	 */
	private static function bool( array $input, $key, array $defaults ) {
		return array_key_exists( $key, $input ) ? ! empty( $input[ $key ] ) : (bool) $defaults[ $key ];
	}

	/**
	 * Enumerated setting constrained to an allow-list.
	 *
	 * @param array    $input    Input.
	 * @param string   $key      Key.
	 * @param string[] $allowed  Allowed values.
	 * @param array    $defaults Defaults.
	 * @return string
	 */
	private static function choice( array $input, $key, array $allowed, array $defaults ) {
		if ( isset( $input[ $key ] ) && in_array( (string) $input[ $key ], $allowed, true ) ) {
			return (string) $input[ $key ];
		}
		return $defaults[ $key ];
	}

	/**
	 * List of sanitize_key()'d strings, optionally validated.
	 *
	 * @param array         $input     Input.
	 * @param string        $key       Key.
	 * @param array         $defaults  Defaults.
	 * @param callable|null $validator Optional validator, e.g. post_type_exists.
	 * @return string[]
	 */
	private static function key_list( array $input, $key, array $defaults, $validator = null ) {
		if ( ! isset( $input[ $key ] ) ) {
			return $defaults[ $key ];
		}
		if ( ! is_array( $input[ $key ] ) ) {
			return array();
		}

		$values = array_filter( array_map( 'sanitize_key', $input[ $key ] ) );
		if ( $validator ) {
			$values = array_filter( $values, $validator );
		}

		return array_values( array_unique( $values ) );
	}
}
