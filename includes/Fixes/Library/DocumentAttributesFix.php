<?php
/**
 * Language and text-direction fallbacks for the <html> element.
 *
 * @package AssistPress\AssistAccessibility
 */

namespace AssistPress\AssistAccessibility\Fixes\Library;

use AssistPress\AssistAccessibility\Fixes\AbstractFix;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Fix: document_attributes (WCAG 3.1.1 Language of Page).
 */
final class DocumentAttributesFix extends AbstractFix {

	/**
	 * Whether the theme printed language_attributes() in this request.
	 *
	 * @var bool
	 */
	private static $filtered = false;

	/**
	 * Register fix metadata.
	 */
	public function __construct() {
		parent::__construct(
			array(
				'id'                 => 'document_attributes',
				'title'              => __( 'Page language and direction fallback', 'assist-accessibility' ),
				'description'        => __( 'Makes sure the <html> element declares the site language (lang) and, on right-to-left sites, the text direction (dir), so screen readers use the correct pronunciation and reading order.', 'assist-accessibility' ),
				'details'            => __( 'Only adds an attribute when it is missing; it never changes a value your theme already set. Works through the language_attributes filter, with a tiny script as a fallback for themes that hard-code the <html> tag.', 'assist-accessibility' ),
				'risk_level'         => self::RISK_SAFE,
				'enabled_by_default' => true,
			)
		);
	}

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function boot() {
		add_filter( 'language_attributes', array( __CLASS__, 'filter_language_attributes' ), 20, 1 );

		// Themes that never call language_attributes() get a tiny inline
		// fallback; every other page loads nothing extra.
		add_action( 'wp_footer', array( __CLASS__, 'footer_fallback' ), 5 );
	}

	/**
	 * Add lang/dir only when missing.
	 *
	 * @param string $output Attributes string built by core.
	 * @return string
	 */
	public static function filter_language_attributes( $output ) {
		self::$filtered = true;
		$output         = (string) $output;

		if ( ! preg_match( '/(^|\s)lang\s*=/i', $output ) ) {
			$lang = (string) get_bloginfo( 'language' );
			if ( '' !== $lang ) {
				$output = trim( $output . ' lang="' . esc_attr( $lang ) . '"' );
			}
		}

		if ( is_rtl() && ! preg_match( '/(^|\s)dir\s*=/i', $output ) ) {
			$output = trim( $output . ' dir="rtl"' );
		}

		return $output;
	}

	/**
	 * Inline fallback for themes that do not call language_attributes():
	 * fills in a missing lang (and dir) attribute. Prints nothing when the
	 * theme used language_attributes(), which the filter above has handled.
	 *
	 * @return void
	 */
	public static function footer_fallback() {
		if ( self::$filtered ) {
			return;
		}
		$lang = (string) get_bloginfo( 'language' );
		$code = '(function(h){if(!h.getAttribute("lang")){h.setAttribute("lang",' . wp_json_encode( $lang ) . ');}'
			. ( is_rtl() ? 'if(!h.getAttribute("dir")){h.setAttribute("dir","rtl");}' : '' )
			. '}(document.documentElement));';
		wp_print_inline_script_tag( $code, array( 'id' => 'assist-a11y-lang-fallback' ) );
	}
}
