<?php
/**
 * Strict parsing of request input.
 *
 * @package AssistPress\AssistAccessibility
 */

namespace AssistPress\AssistAccessibility\Support;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Request helpers.
 */
final class Request {

	/**
	 * A strictly positive integer ID from request input, or 0.
	 *
	 * Unlike absint(), malformed input never becomes a different valid ID:
	 * absint( '-5' ) is 5, absint( '5abc' ) is 5, but both return 0 here.
	 *
	 * @param mixed $value Raw (unslashed) value.
	 * @return int
	 */
	public static function positive_int( $value ) {
		if ( is_int( $value ) ) {
			return $value > 0 ? $value : 0;
		}
		if ( ! is_string( $value ) ) {
			return 0;
		}
		$value = trim( $value );
		if ( '' === $value || ! ctype_digit( $value ) ) {
			return 0;
		}
		return max( 0, (int) $value );
	}
}
