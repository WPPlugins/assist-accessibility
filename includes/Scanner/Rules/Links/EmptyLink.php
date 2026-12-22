<?php
/**
 * Flags links with no accessible name and no image content (an image
 * link with no name is handled separately by
 * Images\LinkedImageNoAccessibleName so the same element is never
 * reported twice).
 *
 * @package AssistPress\AssistAccessibility
 */

namespace AssistPress\AssistAccessibility\Scanner\Rules\Links;

use AssistPress\AssistAccessibility\Scanner\Rules\AbstractRule;
use AssistPress\AssistAccessibility\Scanner\Rules\Category;
use AssistPress\AssistAccessibility\Scanner\Rules\Severity;
use AssistPress\AssistAccessibility\Scanner\Engine\ScanContext;
use AssistPress\AssistAccessibility\Scanner\Support\AccessibleNameCalculator;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Rule link-empty: empty link.
 */
final class EmptyLink extends AbstractRule {

	/**
	 * Define the rule's metadata.
	 */
	public function __construct() {
		parent::__construct(
			array(
				'id'                      => 'link-empty',
				'title'                   => __( 'Empty link', 'assist-accessibility' ),
				'description'             => __( 'A link has no text content and no accessible name (aria-label, aria-labelledby, or title), so it announces nothing to screen reader users.', 'assist-accessibility' ),
				'category'                => Category::LINKS,
				'severity'                => Severity::ERROR,
				'wcag_criterion'          => '2.4.4',
				'wcag_level'              => 'A',
				'remediation'             => __( 'Add link text, or an aria-label describing the link\'s destination.', 'assist-accessibility' ),
				'automated_limitation'    => __( 'This checks whether any accessible name exists, not whether it meaningfully describes where the link goes.', 'assist-accessibility' ),
				'automatic_fix_available' => false,
				'documentation_url'       => 'https://www.w3.org/WAI/WCAG22/Understanding/link-purpose-in-context.html',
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

		foreach ( $context->query( './/a[@href]' ) as $link ) {
			// Linked images are reported by img-link-no-accessible-name instead.
			if ( $link->getElementsByTagName( 'img' )->length > 0 ) {
				continue;
			}
			// Hidden from assistive technology, so no name is announced anyway.
			if ( AccessibleNameCalculator::is_hidden( $link ) ) {
				continue;
			}
			if ( '' !== AccessibleNameCalculator::compute( $link, $context->xpath ) ) {
				continue;
			}

			$href     = $link->getAttribute( 'href' );
			$issues[] = $this->make_issue(
				sprintf(
					/* translators: %s: link destination URL. */
					__( 'Empty link with no accessible name (href="%s").', 'assist-accessibility' ),
					$href
				),
				'link-empty|' . $href,
				$link,
				array( 'href' => $href )
			);
		}

		return $issues;
	}
}
