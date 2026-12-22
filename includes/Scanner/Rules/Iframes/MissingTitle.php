<?php
/**
 * Flags <iframe> elements with no title attribute, or a title that is
 * present but empty -- screen reader users rely on the title to know
 * what an embedded frame contains before deciding whether to enter it.
 *
 * @package AssistPress\AssistAccessibility
 */

namespace AssistPress\AssistAccessibility\Scanner\Rules\Iframes;

use AssistPress\AssistAccessibility\Scanner\Rules\AbstractRule;
use AssistPress\AssistAccessibility\Scanner\Rules\Category;
use AssistPress\AssistAccessibility\Scanner\Rules\Severity;
use AssistPress\AssistAccessibility\Scanner\Engine\ScanContext;
use AssistPress\AssistAccessibility\Scanner\Support\AccessibleNameCalculator;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Rule iframe-missing-title: iframe missing a title.
 */
final class MissingTitle extends AbstractRule {

	/**
	 * Define the rule's metadata.
	 */
	public function __construct() {
		parent::__construct(
			array(
				'id'                      => 'iframe-missing-title',
				'title'                   => __( 'Iframe missing a title', 'assist-accessibility' ),
				'description'             => __( 'An <iframe> has no title attribute, or the title attribute is empty, so screen reader users have no description of the embedded content before entering the frame.', 'assist-accessibility' ),
				'category'                => Category::IFRAMES,
				'severity'                => Severity::ERROR,
				'wcag_criterion'          => '4.1.2',
				'wcag_level'              => 'A',
				'remediation'             => __( 'Add a short, descriptive title attribute, e.g. title="YouTube video: product demo".', 'assist-accessibility' ),
				'automated_limitation'    => __( 'This checks whether a title attribute is present and non-empty, not whether its wording accurately describes the embedded content.', 'assist-accessibility' ),
				'automatic_fix_available' => false,
				'documentation_url'       => 'https://www.w3.org/WAI/WCAG22/Techniques/html/H64',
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

		foreach ( $context->query( './/iframe[not(@title) or normalize-space(@title)=""]' ) as $iframe ) {
			if ( 'true' === strtolower( trim( $iframe->getAttribute( 'aria-hidden' ) ) ) ) {
				continue;
			}
			if ( '' !== trim( $iframe->getAttribute( 'aria-label' ) ) || '' !== AccessibleNameCalculator::labelledby_text( $iframe, $context->xpath ) ) {
				continue;
			}

			$src      = $iframe->getAttribute( 'src' );
			$issues[] = $this->make_issue(
				sprintf(
					/* translators: %s: iframe source URL. */
					__( 'Iframe (%s) has no title.', 'assist-accessibility' ),
					'' !== $src ? $src : __( 'unknown source', 'assist-accessibility' )
				),
				'iframe-missing-title|' . $src,
				$iframe,
				array( 'src' => $src )
			);
		}

		return $issues;
	}
}
