<?php
/**
 * Flags link text drawn from a well-known list of generic phrases
 * ("click here", "read more", "here") that don't describe the link's
 * destination out of context.
 *
 * @package AssistPress\AssistAccessibility
 */

namespace AssistPress\AssistAccessibility\Scanner\Rules\Links;

use AssistPress\AssistAccessibility\Scanner\Rules\AbstractRule;
use AssistPress\AssistAccessibility\Scanner\Rules\Category;
use AssistPress\AssistAccessibility\Scanner\Rules\Severity;
use AssistPress\AssistAccessibility\Scanner\Engine\ScanContext;
use AssistPress\AssistAccessibility\Scanner\Support\AccessibleNameCalculator;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Rule link-generic-text: generic link text.
 */
final class GenericLinkText extends AbstractRule {

	/**
	 * Exact-match phrases (after trim and lowercase) considered generic.
	 *
	 * @var string[]
	 */
	private $generic_phrases = array(
		'click here',
		'here',
		'click',
		'read more',
		'more',
		'learn more',
		'more info',
		'more information',
		'this link',
		'link',
		'details',
		'continue reading',
		'go',
	);

	/**
	 * Define the rule's metadata.
	 */
	public function __construct() {
		parent::__construct(
			array(
				'id'                      => 'link-generic-text',
				'title'                   => __( 'Generic link text', 'assist-accessibility' ),
				'description'             => __( 'The link text (e.g. "click here" or "read more") doesn\'t describe where the link goes. Screen reader users often navigate by pulling up a list of links out of context, where generic text like this is meaningless.', 'assist-accessibility' ),
				'category'                => Category::LINKS,
				'severity'                => Severity::WARNING,
				'wcag_criterion'          => '2.4.4',
				'wcag_level'              => 'A',
				'remediation'             => __( 'Rewrite the link text to describe its destination (e.g. "Read the full accessibility report" instead of "read more"), or add visually-hidden context text inside the link.', 'assist-accessibility' ),
				'automated_limitation'    => __( 'This only matches a fixed list of common generic phrases; other vague link text will not be caught, and context provided outside the link itself cannot be evaluated.', 'assist-accessibility' ),
				'automatic_fix_available' => false,
				'documentation_url'       => 'https://www.w3.org/WAI/WCAG22/Understanding/link-purpose-in-context.html',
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

		foreach ( $context->query( './/a[@href]' ) as $link ) {
			// aria-describedby supplies programmatic context (SC 2.4.4 allows it).
			if ( '' !== trim( $link->getAttribute( 'aria-describedby' ) ) ) {
				continue;
			}

			$name       = AccessibleNameCalculator::compute( $link, $context->xpath );
			$normalized = strtolower( (string) preg_replace( '/^[^\p{L}\p{N}]+|[^\p{L}\p{N}]+$/u', '', $name ) );

			if ( '' === $normalized || ! in_array( $normalized, $this->generic_phrases, true ) ) {
				continue;
			}

			$issues[] = $this->make_issue(
				sprintf(
					/* translators: %s: the generic link text found. */
					__( 'Generic link text: "%s".', 'assist-accessibility' ),
					$name
				),
				'link-generic-text|' . $normalized . '|' . $link->getAttribute( 'href' ),
				$link,
				array( 'text' => $name )
			);
		}

		return $issues;
	}
}
