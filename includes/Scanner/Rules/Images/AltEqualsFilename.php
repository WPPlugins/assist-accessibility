<?php
/**
 * Flags images whose alt text is an unedited filename -- a strong signal
 * the alt text was auto-filled and never written to describe the image.
 *
 * To avoid false positives, a descriptive filename used as alt text
 * (alt="golden retriever puppy" for golden-retriever-puppy.jpg) is NOT
 * flagged. Only alt text that includes a file extension, or that matches
 * a filename which looks machine-generated (camera/screenshot/export
 * names, long digit runs, hash-like strings), is reported.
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
 * Rule: img-alt-equals-filename.
 */
final class AltEqualsFilename extends AbstractRule {

	/**
	 * Register rule metadata.
	 */
	public function __construct() {
		parent::__construct(
			array(
				'id'                      => 'img-alt-equals-filename',
				'title'                   => __( 'Alt text is an unedited filename', 'assist-accessibility' ),
				'description'             => __( 'The alt text is a raw filename (for example "IMG_2043.jpg" or "DSC-0042"), which usually means it was filled in automatically and never written to describe the image.', 'assist-accessibility' ),
				'category'                => Category::IMAGES,
				'severity'                => Severity::WARNING,
				'wcag_criterion'          => '1.1.1',
				'wcag_level'              => 'A',
				'remediation'             => __( 'Replace the alt text with a short description of what the image shows or does, or use alt="" if the image is purely decorative.', 'assist-accessibility' ),
				'automated_limitation'    => __( 'Descriptive filenames used as alt text are intentionally not flagged, so some weak alt text will be missed. Whether any alt text is accurate always needs a human check.', 'assist-accessibility' ),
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
			$src = trim( $img->getAttribute( 'src' ) );

			if ( ! AltTextHeuristics::is_unedited_filename( $alt, $src ) ) {
				continue;
			}

			$issues[] = $this->make_issue(
				sprintf(
					/* translators: %s: alt text. */
					__( 'Alt text "%s" looks like an unedited filename.', 'assist-accessibility' ),
					$alt
				),
				'img-alt-equals-filename|' . $src . '|' . $alt,
				$img,
				array(
					'alt' => $alt,
					'src' => $src,
				)
			);
		}

		return $issues;
	}
}
