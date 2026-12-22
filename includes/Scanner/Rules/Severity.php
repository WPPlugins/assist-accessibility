<?php
/**
 * Severity classification constants shared by every rule.
 *
 * @package AssistPress\AssistAccessibility
 */

namespace AssistPress\AssistAccessibility\Scanner\Rules;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Issue severities.
 */
final class Severity {

	const ERROR         = 'error';
	const WARNING       = 'warning';
	const NOTICE        = 'notice';
	const MANUAL_REVIEW = 'manual_review';

	/**
	 * Human-readable, translated labels for display.
	 *
	 * @return array<string,string>
	 */
	public static function labels() {
		return array(
			self::ERROR         => __( 'Error', 'assist-accessibility' ),
			self::WARNING       => __( 'Warning', 'assist-accessibility' ),
			self::NOTICE        => __( 'Notice', 'assist-accessibility' ),
			self::MANUAL_REVIEW => __( 'Manual review', 'assist-accessibility' ),
		);
	}

	/**
	 * All valid severity values, most severe first.
	 *
	 * @return string[]
	 */
	public static function all() {
		return array( self::ERROR, self::WARNING, self::NOTICE, self::MANUAL_REVIEW );
	}
}
