<?php
/**
 * Generates the stable hash used to deduplicate the same finding
 * across repeated scans.
 *
 * @package AssistPress\AssistAccessibility
 */

namespace AssistPress\AssistAccessibility\Scanner\Result;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Stable issue fingerprints.
 */
final class Fingerprint {

	/**
	 * Build the fingerprint for one issue occurrence.
	 *
	 * @param int    $content_id Post/attachment ID.
	 * @param string $rule_id    Rule that produced the issue.
	 * @param string $signature  Issue::$signature for the specific occurrence.
	 * @return string 64-character SHA-256 hex digest.
	 */
	public static function generate( $content_id, $rule_id, $signature ) {
		return hash( 'sha256', $content_id . '|' . $rule_id . '|' . $signature );
	}
}
