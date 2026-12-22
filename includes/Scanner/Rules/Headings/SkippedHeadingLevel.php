<?php
/**
 * Flags heading level jumps of more than one within the scanned
 * content (e.g. an H2 immediately followed by an H4). Multiple H1
 * elements are never flagged by this or any other rule -- per the
 * plugin's false-positive guidance, that pattern is not automatically
 * a WCAG failure.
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
 * Rule heading-skipped-level: skipped heading level.
 */
final class SkippedHeadingLevel extends AbstractRule {

	/**
	 * Define the rule's metadata.
	 */
	public function __construct() {
		parent::__construct(
			array(
				'id'                      => 'heading-skipped-level',
				'title'                   => __( 'Skipped heading level', 'assist-accessibility' ),
				'description'             => __( 'A heading level jumps by more than one step (for example H2 directly to H4), which can make the document outline harder to follow with a screen reader.', 'assist-accessibility' ),
				'category'                => Category::HEADINGS,
				'severity'                => Severity::NOTICE,
				'wcag_criterion'          => '1.3.1',
				'wcag_level'              => 'A',
				'remediation'             => __( 'Use the next heading level down instead of skipping one, or restructure the section.', 'assist-accessibility' ),
				'automated_limitation'    => __( 'This only sees heading levels inside the scanned content, not the full page (theme header/footer headings aren\'t visible to it), and a skip is sometimes a deliberate, reasonable structural choice -- treat this as a prompt to double-check, not an automatic error.', 'assist-accessibility' ),
				'automatic_fix_available' => false,
				'documentation_url'       => 'https://www.w3.org/WAI/WCAG22/Understanding/info-and-relationships.html',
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
		$issues         = array();
		$previous_level = null;

		foreach ( $context->query( './/*[self::h1 or self::h2 or self::h3 or self::h4 or self::h5 or self::h6]' ) as $heading ) {
			$level = (int) substr( strtolower( $heading->tagName ), 1, 1 );

			if ( null !== $previous_level && $level > $previous_level + 1 ) {
				$issues[] = $this->make_issue(
					sprintf(
						/* translators: 1: previous heading level e.g. "H2", 2: current heading level e.g. "H4". */
						__( 'Heading level jumps from H%1$d to H%2$d.', 'assist-accessibility' ),
						$previous_level,
						$level
					),
					'heading-skipped-level|' . $previous_level . '-' . $level,
					$heading,
					array(
						'from' => $previous_level,
						'to'   => $level,
					)
				);
			}

			$previous_level = $level;
		}

		return $issues;
	}
}
