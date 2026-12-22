<?php
/**
 * Value object for a single finding produced by a rule's evaluate().
 *
 * @package AssistPress\AssistAccessibility
 */

namespace AssistPress\AssistAccessibility\Scanner\Result;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * One finding produced by a rule (before storage).
 */
final class Issue {

	/**
	 * Human-readable, translated finding.
	 *
	 * @var string
	 */
	public $message;

	/**
	 * Signature of this occurrence, used to build the stored fingerprint.
	 *
	 * @var string
	 */
	public $signature;

	/**
	 * Short HTML snippet of the element. The markup is kept (an image
	 * without alt has no text) and escaped wherever it is displayed.
	 *
	 * @var string
	 */
	public $element_html;

	/**
	 * Best-effort description of where the element is.
	 *
	 * @var string
	 */
	public $selector;

	/**
	 * Extra structured data (for example the occurrence index).
	 *
	 * @var array
	 */
	public $context;

	/**
	 * Constructor.
	 *
	 * @param string $message      Human-readable finding, translated.
	 * @param string $signature    Occurrence signature (tag + key attrs + index).
	 * @param string $element_html Short raw-ish snippet (will be sanitized before storage).
	 * @param string $selector     Best-effort location description.
	 * @param array  $context      Extra structured data.
	 */
	public function __construct( $message, $signature, $element_html = '', $selector = '', array $context = array() ) {
		$this->message      = $message;
		$this->signature    = $signature;
		$this->element_html = $element_html;
		$this->selector     = $selector;
		$this->context      = $context;
	}
}
