<?php
/**
 * Collects the small CSS/JS needs of enabled fixes into one stylesheet
 * and one script, so enabling several fixes never means several requests.
 * Everything is served locally from the plugin; nothing loads from a CDN.
 *
 * @package AssistPress\AssistAccessibility
 */

namespace AssistPress\AssistAccessibility\Fixes;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Front-end asset aggregator for fixes.
 */
final class FrontendAssets {

	const HANDLE = 'assist-accessibility-fixes';

	/**
	 * Script feature config, keyed by feature name.
	 *
	 * @var array
	 */
	private static $features = array();

	/**
	 * Extra CSS rules.
	 *
	 * @var string[]
	 */
	private static $css = array();

	/**
	 * Whether the enqueue hook is registered.
	 *
	 * @var bool
	 */
	private static $hooked = false;

	/**
	 * Whether assets/css/fixes.css is needed.
	 *
	 * @var bool
	 */
	private static $stylesheet = false;

	/**
	 * Ask for assets/css/fixes.css (skip link and screen-reader-only styles).
	 *
	 * @return void
	 */
	public static function require_stylesheet() {
		self::$stylesheet = true;
		self::hook();
		self::maybe_enqueue_late();
	}

	/**
	 * Requested after wp_enqueue_scripts (for example while content is
	 * rendered): enqueue at once. WordPress prints late assets in the footer.
	 *
	 * @return void
	 */
	private static function maybe_enqueue_late() {
		if ( did_action( 'wp_enqueue_scripts' ) && ! doing_action( 'wp_enqueue_scripts' ) ) {
			self::enqueue();
		}
	}

	/**
	 * Ask for a feature of assets/js/fixes.js to run, with its config.
	 *
	 * @param string $feature Feature key read by fixes.js.
	 * @param mixed  $config  JSON-serialisable config.
	 * @return void
	 */
	public static function require_feature( $feature, $config = true ) {
		self::$features[ $feature ] = $config;
		self::hook();
		self::maybe_enqueue_late();
	}

	/**
	 * Add CSS to the fixes stylesheet.
	 *
	 * @param string $css CSS rules (must already be safe; never user HTML).
	 * @return void
	 */
	public static function add_css( $css ) {
		self::$css[]      = (string) $css;
		self::$stylesheet = true;
		self::hook();
		self::maybe_enqueue_late();
	}

	/**
	 * Register the enqueue callback once.
	 *
	 * @return void
	 */
	private static function hook() {
		if ( self::$hooked ) {
			return;
		}
		self::$hooked = true;
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue' ), 20 );
	}

	/**
	 * Enqueue the collected assets.
	 *
	 * @return void
	 */
	public static function enqueue() {
		if ( self::$stylesheet ) {
			wp_register_style( self::HANDLE, ASSIST_ACCESSIBILITY_URL . 'assets/css/fixes.css', array(), ASSIST_ACCESSIBILITY_VERSION );
			wp_enqueue_style( self::HANDLE );

			if ( self::$css ) {
				wp_add_inline_style( self::HANDLE, implode( "\n", self::$css ) );
			}
		}

		if ( self::$features ) {
			wp_register_script( self::HANDLE, ASSIST_ACCESSIBILITY_URL . 'assets/js/fixes.js', array(), ASSIST_ACCESSIBILITY_VERSION, true );
			wp_add_inline_script( self::HANDLE, 'window.assistA11yFixes = ' . wp_json_encode( self::$features ) . ';', 'before' );
			wp_enqueue_script( self::HANDLE );
		}
	}

	/**
	 * Reset collected state (tests).
	 *
	 * @return void
	 */
	public static function reset() {
		self::$features   = array();
		self::$css        = array();
		self::$hooked     = false;
		self::$stylesheet = false;
	}

	/**
	 * Collected features (tests/diagnostics).
	 *
	 * @return array
	 */
	public static function features() {
		return self::$features;
	}
}
