<?php
/**
 * Flags links whose entire content is a single image, where neither
 * the link nor the image provides any accessible name -- these are
 * announced to screen reader users as a completely unlabeled link.
 *
 * @package AssistPress\AssistAccessibility
 */

namespace AssistPress\AssistAccessibility\Scanner\Rules\Images;

use AssistPress\AssistAccessibility\Scanner\Rules\AbstractRule;
use AssistPress\AssistAccessibility\Scanner\Rules\Category;
use AssistPress\AssistAccessibility\Scanner\Rules\Severity;
use AssistPress\AssistAccessibility\Scanner\Engine\ScanContext;
use AssistPress\AssistAccessibility\Scanner\Support\AccessibleNameCalculator;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Rule img-link-no-accessible-name: linked image has no accessible name.
 */
final class LinkedImageNoAccessibleName extends AbstractRule {

	/**
	 * Define the rule's metadata.
	 */
	public function __construct() {
		parent::__construct(
			array(
				'id'                      => 'img-link-no-accessible-name',
				'title'                   => __( 'Linked image has no accessible name', 'assist-accessibility' ),
				'description'             => __( 'A link containing only an image needs its accessible name to come from somewhere: the image\'s alt text, or an aria-label/aria-labelledby/title on the link itself. When none of those are present, screen reader users hear an unlabeled link.', 'assist-accessibility' ),
				'category'                => Category::IMAGES,
				'severity'                => Severity::ERROR,
				'wcag_criterion'          => '2.4.4',
				'wcag_level'              => 'A',
				'remediation'             => __( 'Add descriptive alt text to the image (describing the link\'s destination, not just the picture), or add an aria-label to the link.', 'assist-accessibility' ),
				'automated_limitation'    => __( 'This only checks whether an accessible name exists, not whether it meaningfully describes where the link goes.', 'assist-accessibility' ),
				'automatic_fix_available' => false,
				'documentation_url'       => 'https://www.w3.org/WAI/WCAG22/Techniques/failures/F89',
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

		foreach ( $context->query( './/a[@href][.//img]' ) as $link ) {
			if ( AccessibleNameCalculator::is_hidden( $link ) ) {
				continue;
			}

			// Link text, aria-label/labelledby, contained image alt text or a
			// title all give the link a name.
			if ( '' !== AccessibleNameCalculator::compute( $link, $context->xpath ) ) {
				continue;
			}

			$href     = $link->getAttribute( 'href' );
			$issues[] = $this->make_issue(
				sprintf(
					/* translators: %s: link destination URL. */
					__( 'Linked image with no accessible name (link to %s).', 'assist-accessibility' ),
					'' !== $href ? $href : __( 'unknown destination', 'assist-accessibility' )
				),
				'img-link-no-accessible-name|' . $href,
				$link,
				array( 'href' => $href )
			);
		}

		return $issues;
	}
}
