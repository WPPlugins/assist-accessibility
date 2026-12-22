<?php
/**
 * Base implementation of RuleInterface. Concrete rules only need to
 * pass their metadata to the constructor and implement evaluate().
 *
 * @package AssistPress\AssistAccessibility
 */

namespace AssistPress\AssistAccessibility\Scanner\Rules;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Base rule: metadata storage and getters.
 */
abstract class AbstractRule implements RuleInterface {

	/**
	 * Rule ID.
	 *
	 * @var string
	 */
	protected $id;

	/**
	 * Title.
	 *
	 * @var string
	 */
	protected $title;

	/**
	 * Description.
	 *
	 * @var string
	 */
	protected $description;

	/**
	 * Category.
	 *
	 * @var string
	 */
	protected $category;

	/**
	 * Severity.
	 *
	 * @var string
	 */
	protected $severity;

	/**
	 * WCAG success criterion.
	 *
	 * @var string
	 */
	protected $wcag_criterion;

	/**
	 * WCAG level.
	 *
	 * @var string
	 */
	protected $wcag_level;

	/**
	 * How to fix.
	 *
	 * @var string
	 */
	protected $remediation;

	/**
	 * Limits of the automated check.
	 *
	 * @var string
	 */
	protected $automated_limitation;

	/**
	 * Whether an automatic fix is offered.
	 *
	 * @var bool
	 */
	protected $automatic_fix_available;

	/**
	 * Reference URL.
	 *
	 * @var string
	 */
	protected $documentation_url;

	/**
	 * Store the rule's metadata.
	 *
	 * @param array $args {
	 *     Rule metadata.
	 *
	 *     @type string $id                      Unique, stable rule ID.
	 *     @type string $title                   Short title.
	 *     @type string $description             What the rule checks.
	 *     @type string $category                Category::* constant.
	 *     @type string $severity                Severity::* constant.
	 *     @type string $wcag_criterion          WCAG success criterion, e.g. "1.1.1".
	 *     @type string $wcag_level              "A", "AA" or "AAA".
	 *     @type string $remediation             How to fix a finding.
	 *     @type string $automated_limitation    What the automated check cannot determine.
	 *     @type bool   $automatic_fix_available Optional. Default false.
	 *     @type string $documentation_url       Optional. Default empty.
	 * }
	 */
	public function __construct( array $args ) {
		$this->id                      = $args['id'];
		$this->title                   = $args['title'];
		$this->description             = $args['description'];
		$this->category                = $args['category'];
		$this->severity                = $args['severity'];
		$this->wcag_criterion          = $args['wcag_criterion'];
		$this->wcag_level              = $args['wcag_level'];
		$this->remediation             = $args['remediation'];
		$this->automated_limitation    = $args['automated_limitation'];
		$this->automatic_fix_available = isset( $args['automatic_fix_available'] ) ? (bool) $args['automatic_fix_available'] : false;
		$this->documentation_url       = isset( $args['documentation_url'] ) ? $args['documentation_url'] : '';
	}

	/**
	 * Unique, stable rule ID, e.g. "img-missing-alt". Never change it once released.
	 *
	 * @return string
	 */
	public function get_id() {
		return $this->id;
	}

	/**
	 * Short human-readable title.
	 *
	 * @return string
	 */
	public function get_title() {
		return $this->title;
	}

	/**
	 * One-paragraph description of what the rule checks.
	 *
	 * @return string
	 */
	public function get_description() {
		return $this->description;
	}

	/**
	 * Category: one of the Category::* constants.
	 *
	 * @return string
	 */
	public function get_category() {
		return $this->category;
	}

	/**
	 * Severity: one of the Severity::* constants.
	 *
	 * @return string
	 */
	public function get_severity() {
		return $this->severity;
	}

	/**
	 * WCAG success criterion reference, e.g. "1.1.1".
	 *
	 * @return string
	 */
	public function get_wcag_criterion() {
		return $this->wcag_criterion;
	}

	/**
	 * WCAG level of the criterion: "A", "AA" or "AAA".
	 *
	 * @return string
	 */
	public function get_wcag_level() {
		return $this->wcag_level;
	}

	/**
	 * Guidance on how to fix a flagged instance.
	 *
	 * @return string
	 */
	public function get_remediation() {
		return $this->remediation;
	}

	/**
	 * What automated detection cannot determine for this rule.
	 *
	 * @return string
	 */
	public function get_automated_limitation() {
		return $this->automated_limitation;
	}

	/**
	 * Whether an automatic fix is offered for this rule's findings.
	 *
	 * @return bool
	 */
	public function is_automatic_fix_available() {
		return $this->automatic_fix_available;
	}

	/**
	 * Reference URL (usually the WCAG Understanding document), or an empty string.
	 *
	 * @return string
	 */
	public function get_documentation_url() {
		return $this->documentation_url;
	}

	/**
	 * Build an Issue with this rule's message, letting the caller supply
	 * only the parts that vary per occurrence.
	 *
	 * @param string      $message   Translated, occurrence-specific message.
	 * @param string      $signature Stable signature for fingerprinting.
	 * @param \DOMElement $element   The flagged element, for snippet/selector.
	 * @param array       $context   Extra structured data.
	 * @return \AssistPress\AssistAccessibility\Scanner\Result\Issue
	 */
	protected function make_issue( $message, $signature, ?\DOMElement $element = null, array $context = array() ) {
		$snippet  = $element ? \AssistPress\AssistAccessibility\Scanner\Engine\Parser::outer_html_snippet( $element ) : '';
		$selector = $element ? $this->describe_location( $element ) : '';

		return new \AssistPress\AssistAccessibility\Scanner\Result\Issue( $message, $signature, $snippet, $selector, $context );
	}

	/**
	 * Best-effort human-readable location description (not a strict CSS
	 * selector -- good enough to help an editor find the element).
	 *
	 * @param \DOMElement $element Element to describe.
	 * @return string
	 */
	protected function describe_location( \DOMElement $element ) {
		$tag   = $element->tagName;
		$id    = $element->getAttribute( 'id' );
		$class = $element->getAttribute( 'class' );

		$descriptor = '<' . $tag;
		if ( $id ) {
			$descriptor .= '#' . $id;
		} elseif ( $class ) {
			$first_class = trim( strtok( $class, ' ' ) );
			if ( $first_class ) {
				$descriptor .= '.' . $first_class;
			}
		}
		$descriptor .= '>';

		return $descriptor;
	}

	/**
	 * Evaluate the rule against a parsed content item.
	 *
	 * @param \AssistPress\AssistAccessibility\Scanner\Engine\ScanContext $context Scan context.
	 * @return \AssistPress\AssistAccessibility\Scanner\Result\Issue[]
	 */
	abstract public function evaluate( \AssistPress\AssistAccessibility\Scanner\Engine\ScanContext $context );
}
