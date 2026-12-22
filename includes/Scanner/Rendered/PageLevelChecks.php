<?php
/**
 * Checks that only make sense on a complete rendered page (content scans
 * see fragments, so they never run these).
 *
 * @package AssistPress\AssistAccessibility
 */

namespace AssistPress\AssistAccessibility\Scanner\Rendered;

use AssistPress\AssistAccessibility\Scanner\Rules\Severity;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Page-level checks.
 */
final class PageLevelChecks {

	/**
	 * Check metadata: id => title, severity, WCAG criterion, level.
	 *
	 * @return array<string,array>
	 */
	public static function definitions() {
		return array(
			'page-title-missing'    => array( __( 'Page has no title', 'assist-accessibility' ), Severity::ERROR, '2.4.2', 'A' ),
			'page-lang-missing'     => array( __( 'Page language not set', 'assist-accessibility' ), Severity::ERROR, '3.1.1', 'A' ),
			'page-zoom-disabled'    => array( __( 'Zoom disabled by the viewport tag', 'assist-accessibility' ), Severity::ERROR, '1.4.4', 'AA' ),
			'page-no-main-landmark' => array( __( 'No main landmark', 'assist-accessibility' ), Severity::WARNING, '1.3.1', 'A' ),
		);
	}

	/**
	 * Run the checks on a parsed document.
	 *
	 * @param \DOMDocument $doc Document.
	 * @return array[] Findings: rule_id, severity, message, element_html, wcag, wcag_level.
	 */
	public static function evaluate( \DOMDocument $doc ) {
		$xpath    = new \DOMXPath( $doc );
		$findings = array();

		$title = $xpath->query( '//head/title' )->item( 0 );
		if ( ! $title || '' === trim( $title->textContent ) ) {
			$findings[] = self::finding( 'page-title-missing', __( 'The page has no title (or an empty one), so browser tabs, history and screen readers cannot identify it.', 'assist-accessibility' ), '<title>' );
		}

		$html = $doc->documentElement;
		if ( $html && '' === trim( $html->getAttribute( 'lang' ) ) && '' === trim( $html->getAttributeNS( 'http://www.w3.org/XML/1998/namespace', 'lang' ) ) ) {
			$findings[] = self::finding( 'page-lang-missing', __( 'The html element has no lang attribute, so screen readers may read the page with the wrong pronunciation.', 'assist-accessibility' ), '<html>' );
		}

		// Browsers apply the last viewport tag.
		$viewports = $xpath->query( '//meta[translate(@name, "VIEWPORT", "viewport") = "viewport"]' );
		if ( $viewports->length ) {
			$content = strtolower( (string) $viewports->item( $viewports->length - 1 )->getAttribute( 'content' ) );
			$blocked = preg_match( '/user-scalable\s*=\s*(no|0)\b/', $content ) || ( preg_match( '/maximum-scale\s*=\s*([\d.]+)/', $content, $m ) && (float) $m[1] < 2 );
			if ( $blocked ) {
				$findings[] = self::finding( 'page-zoom-disabled', __( 'The viewport tag prevents or limits zooming (user-scalable=no or a low maximum-scale).', 'assist-accessibility' ), '<meta name="viewport" content="' . esc_attr( $content ) . '">' );
			}
		}

		if ( 0 === $xpath->query( '//main | //*[@role="main"]' )->length ) {
			$findings[] = self::finding( 'page-no-main-landmark', __( 'The page has no main landmark (<main> or role="main"), so screen reader users cannot jump to the content.', 'assist-accessibility' ), '<body>' );
		}

		return $findings;
	}

	/**
	 * Build one finding.
	 *
	 * @param string $id      Check ID.
	 * @param string $message Message.
	 * @param string $snippet Snippet.
	 * @return array
	 */
	private static function finding( $id, $message, $snippet ) {
		$def = self::definitions()[ $id ];
		return array(
			'rule_id'      => $id,
			'title'        => $def[0],
			'severity'     => $def[1],
			'message'      => $message,
			'element_html' => $snippet,
			'wcag'         => $def[2],
			'wcag_level'   => $def[3],
		);
	}
}
