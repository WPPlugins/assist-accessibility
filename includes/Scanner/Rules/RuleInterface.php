<?php
/**
 * Contract every accessibility rule must implement. New rules can be
 * added (by this plugin or by third-party code via the
 * `assist_accessibility_register_rule` action) without ever touching
 * the scanner engine itself.
 *
 * @package AssistPress\AssistAccessibility
 */

namespace AssistPress\AssistAccessibility\Scanner\Rules;

use AssistPress\AssistAccessibility\Scanner\Engine\ScanContext;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Accessibility rule contract.
 */
interface RuleInterface {

	/**
	 * Unique, stable rule ID, e.g. "img-missing-alt". Never change it once released.
	 *
	 * @return string
	 */
	public function get_id();

	/**
	 * Short human-readable title.
	 *
	 * @return string
	 */
	public function get_title();

	/**
	 * One-paragraph description of what the rule checks.
	 *
	 * @return string
	 */
	public function get_description();

	/**
	 * Category: one of the Category::* constants.
	 *
	 * @return string
	 */
	public function get_category();

	/**
	 * Severity: one of the Severity::* constants.
	 *
	 * @return string
	 */
	public function get_severity();

	/**
	 * WCAG success criterion reference, e.g. "1.1.1".
	 *
	 * @return string
	 */
	public function get_wcag_criterion();

	/**
	 * WCAG level of the criterion: "A", "AA" or "AAA".
	 *
	 * @return string
	 */
	public function get_wcag_level();

	/**
	 * Guidance on how to fix a flagged instance.
	 *
	 * @return string
	 */
	public function get_remediation();

	/**
	 * What automated detection cannot determine for this rule.
	 *
	 * @return string
	 */
	public function get_automated_limitation();

	/**
	 * Whether an automatic fix is offered for this rule's findings.
	 *
	 * @return bool
	 */
	public function is_automatic_fix_available();

	/**
	 * Reference URL (usually the WCAG Understanding document), or an empty string.
	 *
	 * @return string
	 */
	public function get_documentation_url();

	/**
	 * Evaluate this rule against a parsed content item.
	 *
	 * @param ScanContext $context Parsed document plus content metadata.
	 * @return \AssistPress\AssistAccessibility\Scanner\Result\Issue[]
	 */
	public function evaluate( ScanContext $context );
}
