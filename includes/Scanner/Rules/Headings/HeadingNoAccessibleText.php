<?php
/**
 * Flags headings that contain markup (an icon, an image) but still
 * resolve to no accessible text -- e.g. <h3><img src="star.png"></h3>
 * with no alt attribute on the image.
 *
 * @package AssistPress\AssistAccessibility
 */

namespace AssistPress\AssistAccessibility\Scanner\Rules\Headings;

use AssistPress\AssistAccessibility\Scanner\Rules\AbstractRule;
use AssistPress\AssistAccessibility\Scanner\Rules\Category;
use AssistPress\AssistAccessibility\Scanner\Rules\Severity;
use AssistPress\AssistAccessibility\Scanner\Engine\ScanContext;
use AssistPress\AssistAccessibility\Scanner\Support\AccessibleNameCalculator;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Rule heading-no-accessible-text: heading has no accessible text.
 */
final class HeadingNoAccessibleText extends AbstractRule {

	/**
	 * Define the rule's metadata.
	 */
	public function __construct() {
		parent::__construct(
			array(
				'id'                      => 'heading-no-accessible-text',
				'title'                   => __( 'Heading has no accessible text', 'assist-accessibility' ),
				'description'             => __( 'The heading contains only non-text content (such as an icon or an image with no alt text), so it announces nothing to screen reader users even though it isn\'t literally empty.', 'assist-accessibility' ),
				'category'                => Category::HEADINGS,
				'severity'                => Severity::ERROR,
				'wcag_criterion'          => '2.4.6',
				'wcag_level'              => 'AA',
				'remediation'             => __( 'Add visible heading text, alt text on a contained image, or an aria-label on the heading.', 'assist-accessibility' ),
				'automated_limitation'    => __( 'This checks whether any accessible text is present, not whether it accurately summarizes the section.', 'assist-accessibility' ),
				'automatic_fix_available' => false,
				'documentation_url'       => 'https://www.w3.org/WAI/WCAG22/Understanding/headings-and-labels.html',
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

		// Headings with child elements; empty childless headings are
		// reported by heading-empty instead.
		$candidates = $context->query( './/*[self::h1 or self::h2 or self::h3 or self::h4 or self::h5 or self::h6][*]' );

		foreach ( $candidates as $heading ) {
			if ( AccessibleNameCalculator::is_hidden( $heading ) ) {
				continue;
			}
			if ( '' !== AccessibleNameCalculator::compute( $heading, $context->xpath ) ) {
				continue;
			}

			$tag      = strtolower( $heading->tagName );
			$issues[] = $this->make_issue(
				sprintf(
					/* translators: %s: heading tag name, e.g. "h2". */
					__( '<%s> heading has no accessible text.', 'assist-accessibility' ),
					$tag
				),
				'heading-no-accessible-text|' . $tag,
				$heading,
				array( 'level' => $tag )
			);
		}

		return $issues;
	}
}
