<?php
/**
 * Flags links using a javascript: URI as their href, a long-standing
 * anti-pattern that often breaks keyboard/assistive-tech expectations
 * and offers no fallback when JavaScript fails to load.
 *
 * @package AssistPress\AssistAccessibility
 */

namespace AssistPress\AssistAccessibility\Scanner\Rules\Links;

use AssistPress\AssistAccessibility\Scanner\Rules\AbstractRule;
use AssistPress\AssistAccessibility\Scanner\Rules\Category;
use AssistPress\AssistAccessibility\Scanner\Rules\Severity;
use AssistPress\AssistAccessibility\Scanner\Engine\ScanContext;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Rule link-javascript-href: javascript: link.
 */
final class JavascriptHref extends AbstractRule {

	/**
	 * Define the rule's metadata.
	 */
	public function __construct() {
		parent::__construct(
			array(
				'id'                      => 'link-javascript-href',
				'title'                   => __( 'javascript: link', 'assist-accessibility' ),
				'description'             => __( 'The link uses href="javascript:..." instead of a real URL. This is unreliable for keyboard and assistive-technology users and provides no fallback if JavaScript fails.', 'assist-accessibility' ),
				'category'                => Category::LINKS,
				'severity'                => Severity::NOTICE,
				'wcag_criterion'          => '4.1.2',
				'wcag_level'              => 'A',
				'remediation'             => __( 'Use a real href with a working fallback, or use a <button> element for actions that don\'t navigate anywhere.', 'assist-accessibility' ),
				'automated_limitation'    => __( 'A javascript: href is a strong smell rather than a guaranteed failure -- some implementations do remain keyboard-operable, so verify with a keyboard before treating this as a hard blocker.', 'assist-accessibility' ),
				'automatic_fix_available' => false,
				'documentation_url'       => 'https://www.w3.org/WAI/WCAG22/Understanding/name-role-value.html',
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
			$href = trim( $link->getAttribute( 'href' ) );
			if ( 0 === stripos( $href, 'javascript:' ) ) {
				$issues[] = $this->make_issue(
					__( 'Link uses a javascript: href instead of a real URL.', 'assist-accessibility' ),
					'link-javascript-href|' . $href,
					$link,
					array( 'href' => $href )
				);
			}
		}

		return $issues;
	}
}
