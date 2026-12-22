<?php
/**
 * Flags heading elements (h1-h6) with no content at all -- not even a
 * child element. Distinct from HeadingNoAccessibleText, which covers
 * headings that contain markup (e.g. an icon) but still resolve to no
 * accessible text.
 *
 * @package AssistPress\AssistAccessibility
 */

namespace AssistPress\AssistAccessibility\Scanner\Rules\Headings;

use AssistPress\AssistAccessibility\Scanner\Rules\AbstractRule;
use AssistPress\AssistAccessibility\Scanner\Rules\Category;
use AssistPress\AssistAccessibility\Scanner\Rules\Severity;
use AssistPress\AssistAccessibility\Scanner\Engine\ScanContext;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Rule heading-empty: empty heading.
 */
final class EmptyHeading extends AbstractRule {

	/**
	 * Define the rule's metadata.
	 */
	public function __construct() {
		parent::__construct(
			array(
				'id'                      => 'heading-empty',
				'title'                   => __( 'Empty heading', 'assist-accessibility' ),
				'description'             => __( 'A heading element (h1-h6) has no content. Empty headings are announced by screen readers as blank landmarks, which is confusing.', 'assist-accessibility' ),
				'category'                => Category::HEADINGS,
				'severity'                => Severity::ERROR,
				'wcag_criterion'          => '2.4.6',
				'wcag_level'              => 'AA',
				'remediation'             => __( 'Add heading text, or remove the empty heading element if it isn\'t needed.', 'assist-accessibility' ),
				'automated_limitation'    => __( 'This only detects headings with zero content; it does not evaluate whether existing heading text is well-written.', 'assist-accessibility' ),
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

		$headings = $context->query( './/*[self::h1 or self::h2 or self::h3 or self::h4 or self::h5 or self::h6][normalize-space(.)="" and not(*)]' );

		foreach ( $headings as $heading ) {
			// An aria-label or aria-labelledby still gives it a name.
			if ( '' !== trim( $heading->getAttribute( 'aria-label' ) ) || '' !== trim( $heading->getAttribute( 'aria-labelledby' ) ) ) {
				continue;
			}

			$tag      = strtolower( $heading->tagName );
			$issues[] = $this->make_issue(
				sprintf(
					/* translators: %s: heading tag name, e.g. "h2". */
					__( 'Empty <%s> heading.', 'assist-accessibility' ),
					$tag
				),
				'heading-empty|' . $tag,
				$heading,
				array( 'level' => $tag )
			);
		}

		return $issues;
	}
}
