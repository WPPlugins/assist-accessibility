<?php
/**
 * Flags <label for="..."> elements whose "for" attribute doesn't
 * match the id of any element in the scanned content -- the
 * association is broken, so the label isn't programmatically
 * connected to any control even though it looks connected visually.
 *
 * @package AssistPress\AssistAccessibility
 */

namespace AssistPress\AssistAccessibility\Scanner\Rules\Forms;

use AssistPress\AssistAccessibility\Scanner\Rules\AbstractRule;
use AssistPress\AssistAccessibility\Scanner\Rules\Category;
use AssistPress\AssistAccessibility\Scanner\Rules\Severity;
use AssistPress\AssistAccessibility\Scanner\Engine\ScanContext;
use AssistPress\AssistAccessibility\Scanner\Support\AccessibleNameCalculator;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Rule form-orphaned-label: label not connected to a field.
 */
final class OrphanedLabel extends AbstractRule {

	/**
	 * Define the rule's metadata.
	 */
	public function __construct() {
		parent::__construct(
			array(
				'id'                      => 'form-orphaned-label',
				'title'                   => __( 'Label not connected to a field', 'assist-accessibility' ),
				'description'             => __( 'A <label for="..."> attribute references an id that doesn\'t exist in the content, so the label is not programmatically associated with any form control.', 'assist-accessibility' ),
				'category'                => Category::FORMS,
				'severity'                => Severity::WARNING,
				'wcag_criterion'          => '1.3.1',
				'wcag_level'              => 'A',
				'remediation'             => __( 'Fix the "for" attribute so it matches the target field\'s id, or wrap the field inside the <label> element instead.', 'assist-accessibility' ),
				'automated_limitation'    => __( 'This only sees ids inside the scanned content; if the target field genuinely lives elsewhere on the rendered page (e.g. injected by a widget), this may be a false positive.', 'assist-accessibility' ),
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
		$issues = array();

		foreach ( $context->query( './/label[@for and normalize-space(@for)!=""]' ) as $label ) {
			$target_id = trim( $label->getAttribute( 'for' ) );
			$target    = $context->xpath->query( '//*[@id=' . AccessibleNameCalculator::xpath_literal( $target_id ) . ']' );

			if ( $target && $target->length > 0 ) {
				continue;
			}

			$issues[] = $this->make_issue(
				sprintf(
					/* translators: %s: the "for" attribute value that doesn't match any id. */
					__( 'Label references missing field id "%s".', 'assist-accessibility' ),
					$target_id
				),
				'form-orphaned-label|' . $target_id,
				$label,
				array( 'for' => $target_id )
			);
		}

		return $issues;
	}
}
