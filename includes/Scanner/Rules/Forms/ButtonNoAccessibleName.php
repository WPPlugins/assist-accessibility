<?php
/**
 * Flags <button> elements, submit/button/reset/image inputs, and any
 * element with role="button" that have no accessible name -- these
 * are announced as unlabeled "button" controls with no indication of
 * what they do.
 *
 * @package AssistPress\AssistAccessibility
 */

namespace AssistPress\AssistAccessibility\Scanner\Rules\Forms;

use AssistPress\AssistAccessibility\Scanner\Rules\AbstractRule;
use AssistPress\AssistAccessibility\Scanner\Rules\Category;
use AssistPress\AssistAccessibility\Scanner\Rules\Severity;
use AssistPress\AssistAccessibility\Scanner\Engine\ScanContext;
use AssistPress\AssistAccessibility\Scanner\Support\AccessibleNameCalculator;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Rule form-button-no-accessible-name: button has no accessible name.
 */
final class ButtonNoAccessibleName extends AbstractRule {

	/**
	 * Define the rule's metadata.
	 */
	public function __construct() {
		parent::__construct(
			array(
				'id'                      => 'form-button-no-accessible-name',
				'title'                   => __( 'Button has no accessible name', 'assist-accessibility' ),
				'description'             => __( 'A <button>, submit/reset/image input, or role="button" element has no text, value, alt, aria-label, or title, so it announces only as an unlabeled "button".', 'assist-accessibility' ),
				'category'                => Category::FORMS,
				'severity'                => Severity::ERROR,
				'wcag_criterion'          => '4.1.2',
				'wcag_level'              => 'A',
				'remediation'             => __( 'Add visible button text, a value attribute (for input buttons), or an aria-label.', 'assist-accessibility' ),
				'automated_limitation'    => __( 'This checks whether any accessible name exists, not whether it clearly describes what the button does.', 'assist-accessibility' ),
				'automatic_fix_available' => false,
				'documentation_url'       => 'https://www.w3.org/WAI/WCAG22/Understanding/name-role-value.html',
			)
		);
	}

	/**
	 * Evaluate the rule.
	 *
	 * @param ScanContext $context Scan context.
	 * @return \AssistPress\AssistAccessibility\Scanner\Result\Issue[]
	 */
	public function evaluate( ScanContext $context ) {
		$issues = array();

		foreach ( $context->query( './/button | .//input | .//*[@role="button"]' ) as $element ) {
			$tag  = strtolower( $element->tagName );
			$type = 'input' === $tag ? strtolower( trim( $element->getAttribute( 'type' ) ) ) : '';

			$is_button_like = 'button' === $tag
				|| ( 'input' === $tag && in_array( $type, array( 'submit', 'button', 'reset', 'image' ), true ) )
				|| 'button' === strtolower( trim( $element->getAttribute( 'role' ) ) );

			if ( ! $is_button_like || AccessibleNameCalculator::is_hidden( $element ) ) {
				continue;
			}

			// An image input with no alt attribute at all is reported by
			// img-missing-alt; don't report the same control twice.
			if ( 'image' === $type && ! $element->hasAttribute( 'alt' ) ) {
				continue;
			}

			if ( '' !== $this->accessible_name( $element, $tag, $type, $context ) ) {
				continue;
			}

			$descriptor = 'input' === $tag ? 'input[type=' . $type . ']' : $tag;
			$issues[]   = $this->make_issue(
				sprintf(
					/* translators: %s: element descriptor, e.g. "button" or "input[type=button]". */
					__( '%s has no accessible name.', 'assist-accessibility' ),
					$descriptor
				),
				'form-button-no-accessible-name|' . $descriptor,
				$element,
				array( 'element' => $descriptor )
			);
		}

		return $issues;
	}

	/**
	 * Button-specific accessible name, following how browsers compute it.
	 *
	 * @param \DOMElement $element Candidate element.
	 * @param string      $tag     Lowercase tag name.
	 * @param string      $type    Lowercase input type, if applicable.
	 * @param ScanContext $context Scan context.
	 * @return string
	 */
	private function accessible_name( \DOMElement $element, $tag, $type, ScanContext $context ) {
		if ( '' !== trim( $element->getAttribute( 'aria-labelledby' ) ) ) {
			$text = AccessibleNameCalculator::labelledby_text( $element, $context->xpath );
			if ( '' !== $text ) {
				return $text;
			}
		}

		$aria_label = trim( $element->getAttribute( 'aria-label' ) );
		if ( '' !== $aria_label ) {
			return $aria_label;
		}

		if ( 'input' === $tag ) {
			if ( 'image' === $type ) {
				$alt = trim( $element->getAttribute( 'alt' ) );
				if ( '' !== $alt ) {
					return $alt;
				}
			} else {
				$value = trim( $element->getAttribute( 'value' ) );
				if ( '' !== $value ) {
					return $value;
				}
				// Browsers render default text ("Submit"/"Reset") for these
				// types when value is missing, and that text is the name.
				if ( 'submit' === $type || 'reset' === $type ) {
					return $type;
				}
			}
		} else {
			$content = AccessibleNameCalculator::name_from_content( $element );
			if ( '' !== $content ) {
				return $content;
			}
		}

		return trim( $element->getAttribute( 'title' ) );
	}
}
