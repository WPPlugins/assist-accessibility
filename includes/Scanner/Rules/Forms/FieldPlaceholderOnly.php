<?php
/**
 * Flags form fields whose only label is placeholder text.
 *
 * Browsers use the placeholder as the accessible name when nothing else
 * names a field, so screen reader users usually hear it; the problem is
 * that the visible hint disappears as soon as the user types, which is a
 * weakness rather than a certain failure. Hence Warning, not Error.
 *
 * @package AssistPress\AssistAccessibility
 */

namespace AssistPress\AssistAccessibility\Scanner\Rules\Forms;

use AssistPress\AssistAccessibility\Scanner\Engine\ScanContext;
use AssistPress\AssistAccessibility\Scanner\Rules\AbstractRule;
use AssistPress\AssistAccessibility\Scanner\Rules\Category;
use AssistPress\AssistAccessibility\Scanner\Rules\Severity;
use AssistPress\AssistAccessibility\Scanner\Support\AccessibleNameCalculator;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Rule form-field-placeholder-only: field labelled only by placeholder text.
 */
final class FieldPlaceholderOnly extends AbstractRule {

	/**
	 * Define the rule's metadata.
	 */
	public function __construct() {
		parent::__construct(
			array(
				'id'                      => 'form-field-placeholder-only',
				'title'                   => __( 'Field labelled only by placeholder text', 'assist-accessibility' ),
				'description'             => __( 'A form field has placeholder text but no label. The hint disappears as soon as the user types, and placeholder text is often low contrast.', 'assist-accessibility' ),
				'category'                => Category::FORMS,
				'severity'                => Severity::WARNING,
				'wcag_criterion'          => '3.3.2',
				'wcag_level'              => 'A',
				'remediation'             => __( 'Add a visible <label> for the field. The placeholder can stay as an example of the expected input.', 'assist-accessibility' ),
				'automated_limitation'    => __( 'Browsers expose the placeholder as the accessible name, so screen readers usually announce it. The check cannot tell whether visible text next to the field already explains what to enter.', 'assist-accessibility' ),
				'automatic_fix_available' => false,
				'documentation_url'       => 'https://www.w3.org/WAI/WCAG22/Understanding/labels-or-instructions.html',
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

		foreach ( $context->query( './/input[@placeholder] | .//textarea[@placeholder]' ) as $field ) {
			if ( ! FieldMissingLabel::is_labelable_field( $field ) || AccessibleNameCalculator::is_hidden( $field ) ) {
				continue;
			}
			if ( '' === trim( $field->getAttribute( 'placeholder' ) ) || '' !== AccessibleNameCalculator::compute( $field, $context->xpath, false ) ) {
				continue;
			}

			$name     = $field->getAttribute( 'name' );
			$issues[] = $this->make_issue(
				sprintf(
					/* translators: 1: placeholder text, 2: field name attribute. */
					__( 'Field "%2$s" is labelled only by its placeholder "%1$s".', 'assist-accessibility' ),
					trim( $field->getAttribute( 'placeholder' ) ),
					'' !== $name ? $name : __( 'unnamed', 'assist-accessibility' )
				),
				'form-field-placeholder-only|' . strtolower( $field->tagName ) . '|' . $name,
				$field,
				array( 'name' => $name )
			);
		}

		return $issues;
	}
}
