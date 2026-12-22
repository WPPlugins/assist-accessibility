<?php
/**
 * Flags <img> and <input type="image"> elements with no alt attribute
 * at all. An *empty* alt ("") is a deliberate decorative-image signal
 * and is never flagged by this rule -- see SuspiciousAltText for the
 * "probably not meaningful" case instead.
 *
 * @package AssistPress\AssistAccessibility
 */

namespace AssistPress\AssistAccessibility\Scanner\Rules\Images;

use AssistPress\AssistAccessibility\Scanner\Rules\AbstractRule;
use AssistPress\AssistAccessibility\Scanner\Rules\Category;
use AssistPress\AssistAccessibility\Scanner\Rules\Severity;
use AssistPress\AssistAccessibility\Scanner\Engine\ScanContext;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Rule img-missing-alt: image missing alt attribute.
 */
final class MissingAlt extends AbstractRule {

	/**
	 * Define the rule's metadata.
	 */
	public function __construct() {
		parent::__construct(
			array(
				'id'                      => 'img-missing-alt',
				'title'                   => __( 'Image missing alt attribute', 'assist-accessibility' ),
				'description'             => __( 'Every <img> and image-type form input needs an alt attribute. An empty alt ("") is valid for decorative images; a missing attribute is not.', 'assist-accessibility' ),
				'category'                => Category::IMAGES,
				'severity'                => Severity::ERROR,
				'wcag_criterion'          => '1.1.1',
				'wcag_level'              => 'A',
				'remediation'             => __( 'Add an alt attribute describing the image\'s purpose, or alt="" if the image is purely decorative.', 'assist-accessibility' ),
				'automated_limitation'    => __( 'This check can tell whether an alt attribute exists, but it cannot judge whether alt text (once added) actually describes the image.', 'assist-accessibility' ),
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

		foreach ( $context->query( './/img[not(@alt)]' ) as $img ) {
			$src      = $img->getAttribute( 'src' );
			$issues[] = $this->make_issue(
				sprintf(
					/* translators: %s: image source path. */
					__( 'Image (%s) has no alt attribute.', 'assist-accessibility' ),
					$src ? $src : __( 'unknown source', 'assist-accessibility' )
				),
				'img-missing-alt|' . $src,
				$img,
				array( 'src' => $src )
			);
		}

		foreach ( $context->query( './/input[translate(@type,"IMAGE","image")="image" and not(@alt)]' ) as $input ) {
			$src      = $input->getAttribute( 'src' );
			$issues[] = $this->make_issue(
				__( 'Image input (type="image") has no alt attribute.', 'assist-accessibility' ),
				'img-input-missing-alt|' . $src,
				$input,
				array( 'src' => $src )
			);
		}

		return $issues;
	}
}
