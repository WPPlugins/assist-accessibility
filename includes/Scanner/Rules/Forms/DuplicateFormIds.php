<?php
/**
 * Flags id attributes on form controls that are reused more than
 * once within the same content item, which breaks label associations
 * and any aria-* id references pointing at whichever element the
 * browser happens to pick.
 *
 * @package AssistPress\AssistAccessibility
 */

namespace AssistPress\AssistAccessibility\Scanner\Rules\Forms;

use AssistPress\AssistAccessibility\Scanner\Rules\AbstractRule;
use AssistPress\AssistAccessibility\Scanner\Rules\Category;
use AssistPress\AssistAccessibility\Scanner\Rules\Severity;
use AssistPress\AssistAccessibility\Scanner\Engine\ScanContext;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Rule form-duplicate-ids: duplicate form control id.
 */
final class DuplicateFormIds extends AbstractRule {

	/**
	 * Define the rule's metadata.
	 */
	public function __construct() {
		parent::__construct(
			array(
				'id'                      => 'form-duplicate-ids',
				'title'                   => __( 'Duplicate form control id', 'assist-accessibility' ),
				'description'             => __( 'More than one form control (input, select, or textarea) in the content shares the same id attribute. A <label for> or aria-* reference to that id can only ever point at the first control, so the others lose their label.', 'assist-accessibility' ),
				'category'                => Category::FORMS,
				'severity'                => Severity::WARNING,
				// WCAG 2.2 removed SC 4.1.1 (Parsing); the real impact is on
				// programmatic label/relationship association (1.3.1).
				'wcag_criterion'          => '1.3.1',
				'wcag_level'              => 'A',
				'remediation'             => __( 'Give each form control a unique id.', 'assist-accessibility' ),
				'automated_limitation'    => __( 'This only sees ids inside the scanned content, not the full rendered page, so a collision with an id added by the theme or another plugin elsewhere on the page will not be caught (front-end diagnostics check the whole page). A duplicate is only a real barrier when something references the id.', 'assist-accessibility' ),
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
		$seen   = array();

		// Hidden inputs cannot be labelled, so a duplicate id on one cannot
		// break a label association (WordPress prints id="_wpnonce" on
		// every nonce field, which would otherwise be reported).
		$xpath = ".//input[@id][not(translate(@type, 'HIDEN', 'hiden') = 'hidden')] | .//select[@id] | .//textarea[@id]";

		foreach ( $context->query( $xpath ) as $field ) {
			$id = trim( $field->getAttribute( 'id' ) );
			if ( '' === $id ) {
				continue;
			}
			if ( ! isset( $seen[ $id ] ) ) {
				$seen[ $id ] = 0;
			}
			++$seen[ $id ];

			if ( $seen[ $id ] > 1 ) {
				$issues[] = $this->make_issue(
					sprintf(
						/* translators: %s: the duplicated id attribute value. */
						__( 'Duplicate form control id "%s".', 'assist-accessibility' ),
						$id
					),
					'form-duplicate-ids|' . $id . '|' . $seen[ $id ],
					$field,
					array( 'id' => $id )
				);
			}
		}

		return $issues;
	}
}
