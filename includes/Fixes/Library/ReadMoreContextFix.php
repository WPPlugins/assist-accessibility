<?php
/**
 * Adds the post title as screen-reader text to "Read more" links.
 *
 * @package AssistPress\AssistAccessibility
 */

namespace AssistPress\AssistAccessibility\Fixes\Library;

use AssistPress\AssistAccessibility\Fixes\AbstractFix;
use AssistPress\AssistAccessibility\Fixes\FrontendAssets;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Fix: read_more_context -- accessible names for WordPress's standard
 * "more" controls (WCAG 2.4.4 Link Purpose).
 */
final class ReadMoreContextFix extends AbstractFix {

	/**
	 * Register fix metadata.
	 */
	public function __construct() {
		parent::__construct(
			array(
				'id'                 => 'read_more_context',
				'title'              => __( 'Descriptive "Read more" links', 'assist-accessibility' ),
				'description'        => __( 'Adds the post title as screen-reader-only text to WordPress "(more…)" and excerpt "Read more" links, so a list of links no longer reads as "more, more, more".', 'assist-accessibility' ),
				'details'            => __( 'Filters the_content_more_link and excerpt_more. The added text is visually hidden, so the page looks the same. Links that already include the post title, screen-reader text or an ARIA name are left alone. Custom "Read more" links printed directly by a theme template are not affected.', 'assist-accessibility' ),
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
		add_filter( 'the_content_more_link', array( __CLASS__, 'filter_link' ), 20 );
		add_filter( 'excerpt_more', array( __CLASS__, 'filter_link' ), 20 );
	}

	/**
	 * Append the current post title to a more-link as SR-only text.
	 *
	 * @param string $link Link HTML (or plain excerpt-more text).
	 * @return string
	 */
	public static function filter_link( $link ) {
		if ( ! is_string( $link ) || false === stripos( $link, '<a' ) ) {
			return $link; // Plain "[…]" text: there is no link to name.
		}

		$title = trim( wp_strip_all_tags( (string) get_the_title() ) );
		return self::add_context( $link, $title );
	}

	/**
	 * Add context text before the last closing </a>, unless already present.
	 *
	 * @param string $link  Link HTML.
	 * @param string $title Plain-text post title.
	 * @return string
	 */
	public static function add_context( $link, $title ) {
		if ( '' === $title ) {
			return $link;
		}

		$already_named = false !== stripos( $link, 'screen-reader-text' )
			|| false !== stripos( $link, 'assist-a11y-sr-only' )
			|| (bool) preg_match( '/\baria-label(ledby)?\s*=/i', $link )
			|| false !== stripos( wp_strip_all_tags( $link ), $title );

		if ( $already_named ) {
			return $link;
		}

		$position = strripos( $link, '</a>' );
		if ( false === $position ) {
			return $link;
		}

		// Core's screen-reader-text class hides it at once in themes that
		// follow WordPress conventions; the plugin's stylesheet is a fallback
		// loaded only on pages where a link was actually changed.
		$context = '<span class="screen-reader-text assist-a11y-sr-only">: ' . esc_html( $title ) . '</span>';
		FrontendAssets::require_stylesheet();
		return substr( $link, 0, $position ) . $context . substr( $link, $position );
	}
}
