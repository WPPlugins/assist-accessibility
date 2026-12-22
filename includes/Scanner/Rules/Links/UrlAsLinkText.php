<?php
/**
 * Flags links whose visible text is a raw URL, which screen readers
 * typically read out character by character or as an unpronounceable
 * string.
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
 * Rule link-url-as-text: raw URL used as link text.
 */
final class UrlAsLinkText extends AbstractRule {

	/**
	 * Define the rule's metadata.
	 */
	public function __construct() {
		parent::__construct(
			array(
				'id'                      => 'link-url-as-text',
				'title'                   => __( 'Raw URL used as link text', 'assist-accessibility' ),
				'description'             => __( 'The link\'s visible text is a raw URL rather than a description, which is often read out character-by-character by screen readers.', 'assist-accessibility' ),
				'category'                => Category::LINKS,
				'severity'                => Severity::NOTICE,
				'wcag_criterion'          => '2.4.4',
				'wcag_level'              => 'A',
				'remediation'             => __( 'Replace the URL with descriptive text about the link\'s destination, where the context allows it.', 'assist-accessibility' ),
				'automated_limitation'    => __( 'A raw URL is sometimes exactly what should be shown (e.g. telling a reader what address to type); this is a low-severity notice, not a hard error, for that reason.', 'assist-accessibility' ),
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

		foreach ( $context->query( './/a[@href][normalize-space(.)!=""]' ) as $link ) {
			$text = trim( preg_replace( '/\s+/', ' ', $link->textContent ) );

			if ( preg_match( '#^(https?://|www\.)\S+$#i', $text ) ) {
				$issues[] = $this->make_issue(
					sprintf(
						/* translators: %s: the URL used as link text. */
						__( 'Link text is a raw URL: "%s".', 'assist-accessibility' ),
						$text
					),
					'link-url-as-text|' . $text,
					$link,
					array( 'text' => $text )
				);
			}
		}

		return $issues;
	}
}
