<?php
/**
 * Safe HTML-fragment parsing for scanned content.
 *
 * Input comes from ContentRenderer (block delimiters stripped, no
 * shortcodes or dynamic blocks executed). DOMDocument only ever reads
 * the markup; nothing in it is executed or fetched.
 *
 * @package AssistPress\AssistAccessibility
 */

namespace AssistPress\AssistAccessibility\Scanner\Engine;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * DOMDocument wrapper tuned for messy real-world post content.
 */
final class Parser {

	const ROOT_ID = 'assist-a11y-scan-root';

	/**
	 * Parse an HTML fragment into a DOMDocument wrapped in a root <div>.
	 *
	 * Malformed markup is tolerated: libxml errors are suppressed and
	 * cleared rather than surfaced, since post content is routinely not
	 * strictly valid HTML. Note that an unbalanced closing tag can move
	 * later content outside the wrapper, which is why ScanContext queries
	 * the whole document rather than only the wrapper.
	 *
	 * @param string $html Raw HTML.
	 * @return \DOMDocument
	 */
	public static function parse_fragment( $html ) {
		$dom = new \DOMDocument();

		$previous_setting = libxml_use_internal_errors( true );

		// The XML declaration makes libxml treat the input as UTF-8 so
		// multibyte characters survive; it never reaches the element tree.
		$wrapped = '<?xml encoding="utf-8"?><div id="' . self::ROOT_ID . '">' . $html . '</div>';

		$dom->loadHTML( $wrapped, LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD | LIBXML_NONET );

		libxml_clear_errors();
		libxml_use_internal_errors( $previous_setting );

		return $dom;
	}

	/**
	 * Locate the synthetic root element created by parse_fragment().
	 *
	 * @param \DOMDocument $dom Parsed document.
	 * @return \DOMElement|null
	 */
	public static function root( \DOMDocument $dom ) {
		return $dom->getElementById( self::ROOT_ID );
	}

	/**
	 * Short outer-HTML snippet of an element for storage/display. The
	 * snippet keeps markup; callers must escape it on output.
	 *
	 * @param \DOMElement $element Element to render.
	 * @param int         $length  Max length.
	 * @return string
	 */
	public static function outer_html_snippet( \DOMElement $element, $length = 300 ) {
		$html = $element->ownerDocument->saveHTML( $element );
		if ( ! is_string( $html ) ) {
			return '';
		}

		$html = trim( (string) preg_replace( '/\s+/u', ' ', $html ) );

		if ( function_exists( 'mb_strlen' ) ) {
			if ( mb_strlen( $html ) > $length ) {
				$html = mb_substr( $html, 0, $length ) . '…';
			}
		} elseif ( strlen( $html ) > $length ) {
			$html = substr( $html, 0, $length ) . '…';
		}

		return $html;
	}
}
