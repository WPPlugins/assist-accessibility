<?php
/**
 * Flags alt text drawn from a small, well-known list of generic,
 * non-descriptive placeholders (e.g. "image", "photo", "DSC_0001").
 *
 * @package AssistPress\AssistAccessibility
 */

namespace AssistPress\AssistAccessibility\Scanner\Rules\Images;

use AssistPress\AssistAccessibility\Scanner\Rules\AbstractRule;
use AssistPress\AssistAccessibility\Scanner\Rules\Category;
use AssistPress\AssistAccessibility\Scanner\Rules\Severity;
use AssistPress\AssistAccessibility\Scanner\Engine\ScanContext;
use AssistPress\AssistAccessibility\Scanner\Support\AltTextHeuristics;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Rule img-alt-suspicious: suspicious generic alt text.
 */
final class SuspiciousAltText extends AbstractRule {


	/**
	 * Define the rule's metadata.
	 */
	public function __construct() {
		parent::__construct(
			array(
				'id'                      => 'img-alt-suspicious',
				'title'                   => __( 'Suspicious generic alt text', 'assist-accessibility' ),
				'description'             => __( 'The alt text is a generic word like "image" or "photo", or looks like an unedited camera/export filename (e.g. "DSC_0001", "IMG_1234"), which does not describe what the image actually shows.', 'assist-accessibility' ),
				'category'                => Category::IMAGES,
				'severity'                => Severity::WARNING,
				'wcag_criterion'          => '1.1.1',
				'wcag_level'              => 'A',
				'remediation'             => __( 'Rewrite the alt text to describe the image\'s content or purpose in context.', 'assist-accessibility' ),
				'automated_limitation'    => __( 'This only matches a small known list of generic terms and filename-style patterns; it will miss vague alt text that doesn\'t match those patterns.', 'assist-accessibility' ),
				'automatic_fix_available' => false,
				'documentation_url'       => 'https://www.w3.org/WAI/WCAG22/Understanding/non-text-content.html',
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

		foreach ( $context->query( './/img[@alt and normalize-space(@alt)!=""]' ) as $img ) {
			$alt = trim( $img->getAttribute( 'alt' ) );

			// Alt text that is the image's own filename is reported by
			// img-alt-equals-filename; don't report the same image twice.
			if ( AltTextHeuristics::matches_filename( $alt, $img->getAttribute( 'src' ) ) || ! AltTextHeuristics::is_generic( $alt ) ) {
				continue;
			}

			$issues[] = $this->make_issue(
				sprintf(
					/* translators: %s: alt text. */
					__( 'Alt text "%s" is too generic to be useful.', 'assist-accessibility' ),
					$alt
				),
				'img-alt-suspicious|' . strtolower( $alt ),
				$img,
				array( 'alt' => $alt )
			);
		}

		return $issues;
	}
}
