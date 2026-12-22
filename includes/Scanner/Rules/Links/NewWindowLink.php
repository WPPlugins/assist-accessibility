<?php
/**
 * Flags links that open a new tab or window without saying so.
 *
 * Opening a new window is not in itself an accessibility failure at
 * WCAG level A or AA. Warning users in advance is advisory technique G201
 * (failure F22 applies only to the AAA criterion 3.2.5), so this is a
 * Notice, and only links whose text gives no warning are reported.
 *
 * @package AssistPress\AssistAccessibility
 */

namespace AssistPress\AssistAccessibility\Scanner\Rules\Links;

use AssistPress\AssistAccessibility\Scanner\Engine\ScanContext;
use AssistPress\AssistAccessibility\Scanner\Rules\AbstractRule;
use AssistPress\AssistAccessibility\Scanner\Rules\Category;
use AssistPress\AssistAccessibility\Scanner\Rules\Severity;
use AssistPress\AssistAccessibility\Scanner\Support\AccessibleNameCalculator;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Rule link-new-window: link opens a new window without warning.
 */
final class NewWindowLink extends AbstractRule {

	/**
	 * Define the rule's metadata.
	 */
	public function __construct() {
		parent::__construct(
			array(
				'id'                      => 'link-new-window',
				'title'                   => __( 'Link opens a new tab without warning', 'assist-accessibility' ),
				'description'             => __( 'A link opens in a new tab or window (target="_blank"), but its text does not say so. Unexpected new windows can disorient people, especially screen reader and screen magnifier users, and break the Back button.', 'assist-accessibility' ),
				'category'                => Category::LINKS,
				'severity'                => Severity::NOTICE,
				'wcag_criterion'          => '3.2.5',
				'wcag_level'              => 'AAA',
				'remediation'             => __( 'Add a warning to the link, for example "(opens in a new tab)", visible or as screen-reader-only text. Or let the link open in the same tab.', 'assist-accessibility' ),
				'automated_limitation'    => __( 'Opening a new tab is not a failure at level A or AA. The check only looks for a warning in the link\'s accessible name and description, so a warning given elsewhere nearby is not recognised.', 'assist-accessibility' ),
				'automatic_fix_available' => false,
				'documentation_url'       => 'https://www.w3.org/WAI/WCAG22/Techniques/general/G201',
			)
		);
	}

	/**
	 * Words that count as a warning (lowercase). Filterable, so sites in
	 * other languages can add their own phrasing.
	 *
	 * @return string[]
	 */
	private function warning_phrases() {
		$phrases = array(
			'new tab',
			'new window',
			'opens in',
			'external link',
			strtolower( __( 'new tab', 'assist-accessibility' ) ),
			strtolower( __( 'new window', 'assist-accessibility' ) ),
		);

		/**
		 * Filters the phrases that count as a "opens in a new tab" warning.
		 *
		 * @param string[] $phrases Lowercase phrases.
		 */
		return array_values( array_unique( array_filter( array_map( 'strval', (array) apply_filters( 'assist_accessibility_new_window_phrases', $phrases ) ) ) ) );
	}

	/**
	 * Evaluate the rule.
	 *
	 * @param ScanContext $context Scan context.
	 * @return \AssistPress\AssistAccessibility\Scanner\Result\Issue[]
	 */
	public function evaluate( ScanContext $context ) {
		$issues  = array();
		$phrases = $this->warning_phrases();

		foreach ( $context->query( './/a[@href][@target]' ) as $link ) {
			if ( '_blank' !== strtolower( trim( $link->getAttribute( 'target' ) ) ) || AccessibleNameCalculator::is_hidden( $link ) ) {
				continue;
			}

			$name = AccessibleNameCalculator::compute( $link, $context->xpath );
			if ( '' === trim( $name ) ) {
				continue; // An empty link is reported by link-empty instead.
			}

			$text = strtolower( $name . ' ' . $link->getAttribute( 'title' ) . ' ' . AccessibleNameCalculator::labelledby_text( $link, $context->xpath ) );
			foreach ( preg_split( '/\s+/', trim( $link->getAttribute( 'aria-describedby' ) ) ) as $id ) {
				if ( '' !== $id ) {
					$node  = $context->xpath->query( '//*[@id=' . AccessibleNameCalculator::xpath_literal( $id ) . ']' )->item( 0 );
					$text .= $node ? ' ' . strtolower( $node->textContent ) : '';
				}
			}

			$warned = false;
			foreach ( $phrases as $phrase ) {
				if ( '' !== $phrase && false !== strpos( $text, $phrase ) ) {
					$warned = true;
					break;
				}
			}
			if ( $warned ) {
				continue;
			}

			$issues[] = $this->make_issue(
				sprintf(
					/* translators: %s: link text. */
					__( 'Link "%s" opens in a new tab without warning.', 'assist-accessibility' ),
					$name
				),
				'link-new-window|' . $link->getAttribute( 'href' ),
				$link,
				array( 'href' => $link->getAttribute( 'href' ) )
			);
		}

		return $issues;
	}
}
