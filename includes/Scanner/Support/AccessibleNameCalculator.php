<?php
/**
 * Approximates the browser accessible-name computation algorithm
 * closely enough to detect *missing* accessible names reliably.
 *
 * This is deliberately not a full implementation of the W3C
 * accname spec -- rule classes that use it document that
 * limitation via get_automated_limitation().
 *
 * @package AssistPress\AssistAccessibility
 */

namespace AssistPress\AssistAccessibility\Scanner\Support;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Accessible name approximation for scanned markup.
 */
final class AccessibleNameCalculator {

	/**
	 * Compute a best-effort accessible name, in accname priority order:
	 * aria-labelledby, aria-label, native labelling (<label> for form
	 * controls, alt for images), name from content (for elements whose
	 * role allows it), and finally title/placeholder as a last resort.
	 *
	 * @param \DOMElement $element           Element to inspect.
	 * @param \DOMXPath   $xpath             XPath against the same document.
	 * @param bool        $allow_placeholder Whether placeholder counts as a
	 *                                       last-resort name (browsers use it;
	 *                                       the form-label rule does not).
	 * @return string Trimmed accessible name; empty string if none found.
	 */
	public static function compute( \DOMElement $element, \DOMXPath $xpath, $allow_placeholder = true ) {
		if ( '' !== trim( $element->getAttribute( 'aria-labelledby' ) ) ) {
			$text = self::labelledby_text( $element, $xpath );
			if ( '' !== $text ) {
				return $text;
			}
		}

		$aria_label = trim( $element->getAttribute( 'aria-label' ) );
		if ( '' !== $aria_label ) {
			return $aria_label;
		}

		$tag  = strtolower( $element->tagName );
		$type = 'input' === $tag ? strtolower( $element->getAttribute( 'type' ) ) : '';

		if ( in_array( $tag, array( 'input', 'select', 'textarea' ), true ) && 'image' !== $type ) {
			$label_text = self::matching_label_text( $element, $xpath );
			if ( '' !== $label_text ) {
				return $label_text;
			}
			if ( 'input' === $tag && in_array( $type, array( 'submit', 'button', 'reset' ), true ) ) {
				$value = trim( $element->getAttribute( 'value' ) );
				if ( '' !== $value ) {
					return $value;
				}
			}
		} elseif ( 'img' === $tag || 'image' === $type ) {
			// An explicitly empty alt is a deliberate decorative signal;
			// callers distinguish that from a missing attribute themselves.
			$alt = trim( $element->getAttribute( 'alt' ) );
			if ( '' !== $alt ) {
				return $alt;
			}
		} else {
			$content = self::name_from_content( $element );
			if ( '' !== $content ) {
				return $content;
			}
		}

		$title = trim( $element->getAttribute( 'title' ) );
		if ( '' !== $title ) {
			return $title;
		}

		return $allow_placeholder ? trim( $element->getAttribute( 'placeholder' ) ) : '';
	}

	/**
	 * Name-from-content, approximating accname step 2F: concatenate text
	 * nodes, use aria-label or alt for descendants that have one, and skip
	 * subtrees hidden from assistive technology (aria-hidden="true", the
	 * hidden attribute, script/style/template). CSS visibility is unknown
	 * to a static parser, so visually-hidden "screen reader text" counts,
	 * as it does in a browser.
	 *
	 * @param \DOMNode $node Element whose content to read.
	 * @param int      $depth Recursion guard.
	 * @return string
	 */
	public static function name_from_content( \DOMNode $node, $depth = 0 ) {
		if ( $depth > 50 ) {
			return '';
		}

		$parts = array();

		foreach ( $node->childNodes as $child ) {
			if ( $child instanceof \DOMText ) {
				$parts[] = $child->textContent;
				continue;
			}
			if ( ! $child instanceof \DOMElement ) {
				continue;
			}

			$tag = strtolower( $child->tagName );
			if ( in_array( $tag, array( 'script', 'style', 'template', 'noscript' ), true ) ) {
				continue;
			}
			if ( 'true' === strtolower( trim( $child->getAttribute( 'aria-hidden' ) ) ) || $child->hasAttribute( 'hidden' ) ) {
				continue;
			}

			$aria_label = trim( $child->getAttribute( 'aria-label' ) );
			if ( '' !== $aria_label ) {
				$parts[] = $aria_label;
				continue;
			}

			if ( 'img' === $tag || ( 'input' === $tag && 'image' === strtolower( $child->getAttribute( 'type' ) ) ) ) {
				$parts[] = $child->getAttribute( 'alt' );
				continue;
			}

			$parts[] = self::name_from_content( $child, $depth + 1 );
		}

		return trim( (string) preg_replace( '/\s+/u', ' ', implode( ' ', $parts ) ) );
	}

	/**
	 * Whether an element is inside an aria-hidden="true" ancestor.
	 *
	 * @param \DOMElement $element Element.
	 * @return bool
	 */
	public static function has_hidden_ancestor( \DOMElement $element ) {
		$ancestor = $element->parentNode;
		while ( $ancestor instanceof \DOMElement ) {
			if ( 'true' === strtolower( trim( $ancestor->getAttribute( 'aria-hidden' ) ) ) ) {
				return true;
			}
			$ancestor = $ancestor->parentNode;
		}
		return false;
	}

	/**
	 * Whether an element (or an ancestor) is hidden from all users by
	 * markup alone: aria-hidden="true", the hidden attribute, or an inline
	 * display:none / visibility:hidden style. Used to skip anti-spam
	 * honeypot fields and similar markup that no user ever interacts with.
	 * Stylesheet-based hiding cannot be seen by a static parser.
	 *
	 * @param \DOMElement $element Element.
	 * @return bool
	 */
	public static function is_hidden( \DOMElement $element ) {
		$node = $element;
		while ( $node instanceof \DOMElement ) {
			if ( 'true' === strtolower( trim( $node->getAttribute( 'aria-hidden' ) ) ) || $node->hasAttribute( 'hidden' ) ) {
				return true;
			}
			$style = strtolower( (string) preg_replace( '/\s+/', '', $node->getAttribute( 'style' ) ) );
			if ( false !== strpos( $style, 'display:none' ) || false !== strpos( $style, 'visibility:hidden' ) ) {
				return true;
			}
			$node = $node->parentNode;
		}
		return false;
	}

	/**
	 * Resolve aria-labelledby references to their text.
	 *
	 * @param \DOMElement $element Element with aria-labelledby.
	 * @param \DOMXPath   $xpath   XPath bound to the same document.
	 * @return string
	 */
	public static function labelledby_text( \DOMElement $element, \DOMXPath $xpath ) {
		$text = '';
		foreach ( preg_split( '/\s+/', trim( $element->getAttribute( 'aria-labelledby' ) ) ) as $ref_id ) {
			if ( '' === $ref_id ) {
				continue;
			}
			$referenced = $xpath->query( '//*[@id=' . self::xpath_literal( $ref_id ) . ']' );
			if ( $referenced && $referenced->length > 0 ) {
				$text .= ' ' . $referenced->item( 0 )->textContent;
			}
		}
		return trim( (string) preg_replace( '/\s+/u', ' ', $text ) );
	}

	/**
	 * Find the text of a <label for="id"> matching this control, or an
	 * ancestor <label> wrapping it.
	 *
	 * @param \DOMElement $element Form control.
	 * @param \DOMXPath   $xpath   XPath against the same document.
	 * @return string
	 */
	public static function matching_label_text( \DOMElement $element, \DOMXPath $xpath ) {
		$id = $element->getAttribute( 'id' );
		if ( $id ) {
			$labels = $xpath->query( '//label[@for=' . self::xpath_literal( $id ) . ']' );
			if ( $labels && $labels->length > 0 ) {
				$text = trim( preg_replace( '/\s+/', ' ', $labels->item( 0 )->textContent ) );
				if ( '' !== $text ) {
					return $text;
				}
			}
		}

		$ancestor = $element->parentNode;
		while ( $ancestor instanceof \DOMElement ) {
			if ( 'label' === strtolower( $ancestor->tagName ) ) {
				$text = trim( preg_replace( '/\s+/', ' ', $ancestor->textContent ) );
				if ( '' !== $text ) {
					return $text;
				}
				break;
			}
			$ancestor = $ancestor->parentNode;
		}

		return '';
	}

	/**
	 * Whether an element is a standard focusable interactive element.
	 * Used by the aria-hidden-focusable rule; intentionally
	 * conservative (only well-known cases) to avoid false positives.
	 *
	 * @param \DOMElement $element Element to check.
	 * @return bool
	 */
	public static function is_focusable( \DOMElement $element ) {
		$tag = strtolower( $element->tagName );

		// tabindex="-1" removes an element from the sequential tab order,
		// which is exactly how themes correctly hide duplicate links.
		if ( $element->hasAttribute( 'tabindex' ) ) {
			$tabindex = trim( $element->getAttribute( 'tabindex' ) );
			if ( is_numeric( $tabindex ) && (int) $tabindex < 0 ) {
				return false;
			}
		}

		if ( 'a' === $tag && '' !== trim( $element->getAttribute( 'href' ) ) ) {
			return true;
		}

		if ( in_array( $tag, array( 'button', 'select', 'textarea' ), true ) ) {
			return ! $element->hasAttribute( 'disabled' );
		}

		if ( 'input' === $tag ) {
			$type = strtolower( $element->getAttribute( 'type' ) );
			return 'hidden' !== $type && ! $element->hasAttribute( 'disabled' );
		}

		if ( $element->hasAttribute( 'tabindex' ) ) {
			return (int) $element->getAttribute( 'tabindex' ) >= 0;
		}

		if ( $element->hasAttribute( 'contenteditable' ) ) {
			$value = strtolower( $element->getAttribute( 'contenteditable' ) );
			return '' === $value || 'true' === $value;
		}

		return false;
	}

	/**
	 * Escape a string as an XPath 1.0 string literal, handling values
	 * that contain both single and double quotes via concat().
	 *
	 * @param string $value Raw value.
	 * @return string XPath literal expression.
	 */
	public static function xpath_literal( $value ) {
		if ( false === strpos( $value, "'" ) ) {
			return "'" . $value . "'";
		}
		if ( false === strpos( $value, '"' ) ) {
			return '"' . $value . '"';
		}
		$parts   = explode( "'", $value );
		$escaped = "concat('" . implode( "', \"'\", '", $parts ) . "')";
		return $escaped;
	}
}
