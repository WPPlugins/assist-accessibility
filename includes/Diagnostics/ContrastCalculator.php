<?php
/**
 * WCAG 2.x contrast ratio math, computed locally (no external API).
 * Mirrors assets/js/contrast-core.js, and the tests check both against
 * the same reference values.
 *
 * @package AssistPress\AssistAccessibility
 */

namespace AssistPress\AssistAccessibility\Diagnostics;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Relative luminance and contrast ratio per the WCAG definitions.
 */
final class ContrastCalculator {

	/**
	 * Parse #rgb or #rrggbb into 0-255 channels.
	 *
	 * @param string $hex Colour.
	 * @return int[]|null array( r, g, b ) or null if invalid.
	 */
	public static function parse_hex( $hex ) {
		$hex = ltrim( trim( (string) $hex ), '#' );

		if ( preg_match( '/^[0-9a-f]{3}$/i', $hex ) ) {
			$hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
		}
		if ( ! preg_match( '/^[0-9a-f]{6}$/i', $hex ) ) {
			return null;
		}

		return array(
			hexdec( substr( $hex, 0, 2 ) ),
			hexdec( substr( $hex, 2, 2 ) ),
			hexdec( substr( $hex, 4, 2 ) ),
		);
	}

	/**
	 * WCAG relative luminance of an sRGB colour.
	 *
	 * @param int[] $rgb array( r, g, b ), 0-255.
	 * @return float 0 (black) to 1 (white).
	 */
	public static function relative_luminance( array $rgb ) {
		$channels = array();
		foreach ( $rgb as $value ) {
			$c          = $value / 255;
			$channels[] = $c <= 0.04045 ? $c / 12.92 : pow( ( $c + 0.055 ) / 1.055, 2.4 );
		}
		return 0.2126 * $channels[0] + 0.7152 * $channels[1] + 0.0722 * $channels[2];
	}

	/**
	 * Contrast ratio between two colours (order does not matter).
	 *
	 * @param string $foreground Hex colour.
	 * @param string $background Hex colour.
	 * @return float|null 1 to 21, unrounded; null if a colour is invalid.
	 */
	public static function ratio( $foreground, $background ) {
		$fg = self::parse_hex( $foreground );
		$bg = self::parse_hex( $background );
		if ( null === $fg || null === $bg ) {
			return null;
		}

		$l1 = self::relative_luminance( $fg );
		$l2 = self::relative_luminance( $bg );

		return ( max( $l1, $l2 ) + 0.05 ) / ( min( $l1, $l2 ) + 0.05 );
	}

	/**
	 * Evaluate a colour pair against the WCAG thresholds. Comparisons use
	 * the unrounded ratio: WCAG does not allow rounding up (4.499:1 fails).
	 *
	 * @param string $foreground Hex colour.
	 * @param string $background Hex colour.
	 * @return array|null
	 */
	public static function evaluate( $foreground, $background ) {
		$ratio = self::ratio( $foreground, $background );
		if ( null === $ratio ) {
			return null;
		}

		return array(
			'ratio'      => $ratio,
			'display'    => self::format( $ratio ),
			'aa_normal'  => $ratio >= 4.5,   // SC 1.4.3.
			'aa_large'   => $ratio >= 3.0,   // SC 1.4.3, large text.
			'aaa_normal' => $ratio >= 7.0,   // SC 1.4.6.
			'aaa_large'  => $ratio >= 4.5,   // SC 1.4.6, large text.
			'non_text'   => $ratio >= 3.0,   // SC 1.4.11.
		);
	}

	/**
	 * Format a ratio for display, truncating (never rounding up).
	 *
	 * @param float $ratio Ratio.
	 * @return string e.g. "4.49:1".
	 */
	public static function format( $ratio ) {
		return number_format( floor( $ratio * 100 ) / 100, 2 ) . ':1';
	}
}
