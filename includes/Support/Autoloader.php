<?php
/**
 * PSR-4-style autoloader for the AssistPress\AssistAccessibility namespace.
 *
 * Shipped by the plugin itself so end users and the WordPress.org review
 * process never need to run `composer install`. composer.json still
 * declares the same PSR-4 mapping for local development tooling
 * (PHPCS, PHPUnit, IDE indexing) but the runtime never depends on it.
 *
 * @package AssistPress\AssistAccessibility
 */

namespace AssistPress\AssistAccessibility\Support;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Maps AssistPress\\AssistAccessibility\\Foo\\Bar to includes/Foo/Bar.php.
 */
final class Autoloader {

	/**
	 * Root namespace handled by this autoloader.
	 *
	 * @var string
	 */
	const NAMESPACE_PREFIX = 'AssistPress\\AssistAccessibility\\';

	/**
	 * Absolute path to the includes/ directory.
	 *
	 * @var string
	 */
	private static $base_dir = '';

	/**
	 * Register the autoloader with spl_autoload_register().
	 *
	 * @param string $base_dir Absolute path to the includes/ directory.
	 * @return void
	 */
	public static function register( $base_dir ) {
		self::$base_dir = rtrim( $base_dir, '/\\' ) . '/';
		spl_autoload_register( array( __CLASS__, 'autoload' ) );
	}

	/**
	 * Resolve a fully qualified class name to a file path and require it.
	 *
	 * @param string $class_name Fully qualified class name.
	 * @return void
	 */
	public static function autoload( $class_name ) {
		if ( 0 !== strpos( $class_name, self::NAMESPACE_PREFIX ) ) {
			return;
		}

		$relative = substr( $class_name, strlen( self::NAMESPACE_PREFIX ) );
		$relative = str_replace( '\\', '/', $relative );
		$path     = self::$base_dir . $relative . '.php';

		if ( is_readable( $path ) ) {
			require $path;
		}
	}
}
