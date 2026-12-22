<?php
/**
 * Flags any element with a positive tabindex value. Positive
 * tabindex overrides the document's natural focus order, which
 * almost always makes keyboard navigation harder to predict rather
 * than easier -- this checks every element, not just links, despite
 * living in the Links category.
 *
 * @package AssistPress\AssistAccessibility
 */

namespace AssistPress\AssistAccessibility\Scanner\Rules\Links;

use AssistPress\AssistAccessibility\Scanner\Rules\AbstractRule;
use AssistPress\AssistAccessibility\Scanner\Rules\Category;
use AssistPress\AssistAccessibility\Scanner\Rules\Severity;
use AssistPress\AssistAccessibility\Scanner\Engine\ScanContext;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Rule positive-tabindex: positive tabindex value.
 */
final class PositiveTabindexLink extends AbstractRule {

	/**
	 * Define the rule's metadata.
	 */
	public function __construct() {
		parent::__construct(
			array(
				'id'                      => 'positive-tabindex',
				'title'                   => __( 'Positive tabindex value', 'assist-accessibility' ),
				'description'             => __( 'An element has a tabindex greater than zero, which overrides the natural (source-order) tab sequence and typically makes keyboard navigation unpredictable.', 'assist-accessibility' ),
				'category'                => Category::LINKS,
				'severity'                => Severity::WARNING,
				'wcag_criterion'          => '2.4.3',
				'wcag_level'              => 'A',
				'remediation'             => __( 'Remove the positive tabindex and rely on source order, or restructure the markup so the natural order matches the intended focus order.', 'assist-accessibility' ),
				'automated_limitation'    => __( 'This flags the presence of a positive tabindex; it cannot determine whether the resulting tab order is actually confusing in your specific layout.', 'assist-accessibility' ),
				'automatic_fix_available' => true,
				'documentation_url'       => 'https://www.w3.org/WAI/WCAG22/Understanding/focus-order.html',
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

		foreach ( $context->query( './/*[@tabindex]' ) as $element ) {
			$raw = trim( $element->getAttribute( 'tabindex' ) );
			if ( ! preg_match( '/^-?\d+$/', $raw ) ) {
				continue;
			}
			if ( (int) $raw > 0 ) {
				$issues[] = $this->make_issue(
					sprintf(
						/* translators: 1: tag name, 2: tabindex value. */
						__( '<%1$s> has tabindex="%2$s".', 'assist-accessibility' ),
						strtolower( $element->tagName ),
						$raw
					),
					'positive-tabindex|' . strtolower( $element->tagName ) . '|' . $raw,
					$element,
					array( 'tabindex' => $raw )
				);
			}
		}

		return $issues;
	}
}
