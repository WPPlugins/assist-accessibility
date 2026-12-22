<?php
/**
 * Re-enables pinch zoom when the theme's viewport meta tag blocks it.
 *
 * @package AssistPress\AssistAccessibility
 */

namespace AssistPress\AssistAccessibility\Fixes\Library;

use AssistPress\AssistAccessibility\Fixes\AbstractFix;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Fix: viewport_scaling (WCAG 1.4.4 Resize Text).
 */
final class ViewportScalingFix extends AbstractFix {

	/**
	 * Register fix metadata.
	 */
	public function __construct() {
		parent::__construct(
			array(
				'id'                 => 'viewport_scaling',
				'title'              => __( 'Allow zooming on mobile', 'assist-accessibility' ),
				'description'        => __( 'Removes user-scalable=no and restrictive maximum-scale values from the viewport meta tag so people can pinch-zoom on phones and tablets.', 'assist-accessibility' ),
				'details'            => __( 'Uses the page output buffer that WordPress 6.9 and later provide for themes and plugins, and rewrites only the viewport <meta> tags in the page head; nothing else in the page is changed. Because it changes the final page output, it is marked Advanced: check your pages after enabling it, especially with caching or optimisation plugins. Removing maximum-scale=1 can also bring back iOS\'s automatic zoom on focused form fields.', 'assist-accessibility' ),
				'risk_level'         => self::RISK_ADVANCED,
				'enabled_by_default' => false,
			)
		);
	}

	/**
	 * Requires the template enhancement output buffer added in WordPress 6.9.
	 *
	 * @return bool
	 */
	public function is_available() {
		return function_exists( 'wp_start_template_enhancement_output_buffer' );
	}

	/**
	 * Reason shown when unavailable.
	 *
	 * @return string
	 */
	public function get_unavailable_reason() {
		return __( 'Requires WordPress 6.9 or later.', 'assist-accessibility' );
	}

	/**
	 * Register hooks. WordPress itself starts, finishes and closes the buffer,
	 * and passes only complete HTML template responses to this filter; the
	 * plugin opens no output buffer of its own.
	 *
	 * @return void
	 */
	public function boot() {
		if ( $this->is_available() ) {
			add_filter( 'wp_template_enhancement_output_buffer', array( $this, 'filter_output' ) );
		}
	}

	/**
	 * Filter callback for the template enhancement output buffer.
	 *
	 * @param string $html Page HTML (possibly already changed by other filters).
	 * @return string
	 */
	public function filter_output( $html ) {
		if ( is_embed() ) {
			return $html;
		}

		/**
		 * Filters whether the viewport fix changes this response.
		 *
		 * @param bool $enabled Whether to apply the fix.
		 */
		if ( ! apply_filters( 'assist_accessibility_viewport_fix_buffer', true ) ) {
			return $html;
		}

		return self::filter_html( $html );
	}

	/**
	 * Rewrite the viewport tags in a page.
	 *
	 * @param string $html Page HTML.
	 * @return string
	 */
	public static function filter_html( $html ) {
		if ( ! is_string( $html ) || false === stripos( $html, 'viewport' ) ) {
			return $html;
		}

		// Fix every viewport tag in <head>: themes and plugins sometimes print
		// more than one, and browsers apply the last. The body is untouched.
		$head_end = stripos( $html, '</head>' );
		$head     = false === $head_end ? $html : substr( $html, 0, $head_end );
		$rest     = false === $head_end ? '' : substr( $html, $head_end );

		$result = preg_replace_callback(
			'/<meta\b[^>]*\bname\s*=\s*(["\']?)viewport\1[^>]*>/i',
			function ( $matches ) {
				return self::fix_viewport_tag( $matches[0] );
			},
			$head
		);

		return is_string( $result ) ? $result . $rest : $html;
	}

	/**
	 * Rewrite the content attribute of one viewport meta tag.
	 *
	 * @param string $tag The <meta name="viewport"> tag.
	 * @return string
	 */
	public static function fix_viewport_tag( $tag ) {
		if ( ! preg_match( '/\bcontent\s*=\s*(["\'])(.*?)\1/is', $tag, $content ) ) {
			return $tag;
		}

		$kept = array();
		foreach ( preg_split( '/[,;]/', $content[2] ) as $directive ) {
			$directive = trim( $directive );
			if ( '' === $directive ) {
				continue;
			}

			$parts = array_map( 'trim', explode( '=', $directive, 2 ) );
			$key   = strtolower( $parts[0] );
			$value = isset( $parts[1] ) ? strtolower( $parts[1] ) : '';

			if ( 'user-scalable' === $key && in_array( $value, array( 'no', '0' ), true ) ) {
				continue;
			}
			if ( 'maximum-scale' === $key && is_numeric( $value ) && (float) $value < 5 ) {
				continue;
			}

			$kept[] = $directive;
		}

		$quote = $content[1];
		return str_replace( $content[0], 'content=' . $quote . implode( ', ', $kept ) . $quote, $tag );
	}
}
