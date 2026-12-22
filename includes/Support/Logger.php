<?php
/**
 * Opt-in debug logging.
 *
 * @package AssistPress\AssistAccessibility
 */

namespace AssistPress\AssistAccessibility\Support;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Writes to the PHP error log only when the "debug logging" setting is on
 * AND WP_DEBUG_LOG is enabled. Never logs content or personal data --
 * only IDs, rule IDs and exception messages.
 */
final class Logger {

	/**
	 * Log a message if debug logging is enabled.
	 *
	 * @param string $message Message.
	 * @return void
	 */
	public static function log( $message ) {
		if ( ! defined( 'WP_DEBUG_LOG' ) || ! WP_DEBUG_LOG ) {
			return;
		}
		if ( ! Options::get( 'debug_logging', false ) ) {
			return;
		}

		// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- Opt-in debug logging, gated on WP_DEBUG_LOG and a setting.
		error_log( '[Assist Accessibility] ' . $message );
	}
}
