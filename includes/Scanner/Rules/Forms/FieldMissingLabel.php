<?php
/**
 * Flags text-entry-style form controls (text/email/password/number/
 * checkbox/radio/etc. inputs, textareas, selects) with no associated
 * label and no aria-label/aria-labelledby. Button-like inputs
 * (submit/button/reset/image) and hidden inputs are excluded here --
 * see ButtonNoAccessibleName for those.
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
 * Rule form-field-missing-label: form field missing a label.
 */
final class FieldMissingLabel extends AbstractRule {

	/**
	 * Define the rule's metadata.
	 */
	public function __construct() {
		parent::__construct(
			array(
				'id'                      => 'form-field-missing-label',
				'title'                   => __( 'Form field missing a label', 'assist-accessibility' ),
				'description'             => __( 'A text field, textarea, select, checkbox, or radio control has no associated <label>, aria-label, or aria-labelledby, so screen reader users aren\'t told what to enter.', 'assist-accessibility' ),
				'category'                => Category::FORMS,
				'severity'                => Severity::ERROR,
				'wcag_criterion'          => '1.3.1',
				'wcag_level'              => 'A',
				'remediation'             => __( 'Add a <label for="..."> that matches the field\'s id, or an aria-label attribute.', 'assist-accessibility' ),
				'automated_limitation'    => __( 'Fields labelled only by placeholder text are reported separately, as a warning. A title attribute is accepted as a name, though a visible label is still better. Fields hidden with inline styles or aria-hidden (for example anti-spam honeypots) are skipped; fields hidden by a stylesheet cannot be detected and may be reported.', 'assist-accessibility' ),
				'automatic_fix_available' => false,
				'documentation_url'       => 'https://www.w3.org/WAI/WCAG22/Understanding/info-and-relationships.html',
			)
		);
	}

	/**
	 * Whether a field is a form control that needs a label: text-entry,
	 * choice and select controls; not hidden, submit, reset, image or
	 * plain buttons, which are named by their value or alt text.
	 *
	 * @param \DOMElement $field Field.
	 * @return bool
	 */
	public static function is_labelable_field( \DOMElement $field ) {
		if ( 'input' !== strtolower( $field->tagName ) ) {
			return true;
		}
		return ! in_array( strtolower( trim( $field->getAttribute( 'type' ) ) ), array( 'hidden', 'submit', 'button', 'reset', 'image' ), true );
	}

	/**
	 * Evaluate the rule.
	 *
	 * @param ScanContext $context Scan context.
	 * @return \AssistPress\AssistAccessibility\Scanner\Result\Issue[]
	 */
	public function evaluate( ScanContext $context ) {
		$issues = array();

		foreach ( $context->query( './/input | .//textarea | .//select' ) as $field ) {
			if ( ! self::is_labelable_field( $field ) ) {
				continue;
			}

			// Honeypot and other fields no user can reach.
			if ( AccessibleNameCalculator::is_hidden( $field ) ) {
				continue;
			}

			// A label, aria-label/labelledby or title all name the field.
			if ( '' !== AccessibleNameCalculator::compute( $field, $context->xpath, false ) ) {
				continue;
			}

			$tag = strtolower( $field->tagName );

			// Placeholder-only fields do get a browser-computed name; they
			// are reported by form-field-placeholder-only as a warning.
			if ( 'select' !== $tag && '' !== trim( $field->getAttribute( 'placeholder' ) ) ) {
				continue;
			}

			$type     = 'input' === $tag ? strtolower( trim( $field->getAttribute( 'type' ) ) ) : '';
			$name     = $field->getAttribute( 'name' );
			$type_str = 'input' === $tag ? ( '' !== $type ? $type : 'text' ) : $tag;

			$issues[] = $this->make_issue(
				sprintf(
					/* translators: 1: field type/tag, 2: field name attribute. */
					__( '%1$s field "%2$s" has no label.', 'assist-accessibility' ),
					$type_str,
					'' !== $name ? $name : __( 'unnamed', 'assist-accessibility' )
				),
				'form-field-missing-label|' . $tag . '|' . $name,
				$field,
				array(
					'name' => $name,
					'type' => $type_str,
				)
			);
		}

		return $issues;
	}
}
