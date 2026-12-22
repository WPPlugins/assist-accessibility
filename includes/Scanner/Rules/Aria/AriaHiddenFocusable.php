<?php
/**
 * Flags aria-hidden="true" applied to an element that is itself
 * focusable, or that contains a focusable descendant -- keyboard
 * users can still tab to the element, but assistive technology is
 * told to ignore it, producing a confusing, invisible-to-AT focus
 * stop.
 *
 * @package AssistPress\AssistAccessibility
 */

namespace AssistPress\AssistAccessibility\Scanner\Rules\Aria;

use AssistPress\AssistAccessibility\Scanner\Rules\AbstractRule;
use AssistPress\AssistAccessibility\Scanner\Rules\Category;
use AssistPress\AssistAccessibility\Scanner\Rules\Severity;
use AssistPress\AssistAccessibility\Scanner\Engine\ScanContext;
use AssistPress\AssistAccessibility\Scanner\Support\AccessibleNameCalculator;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Rule aria-hidden-focusable: aria-hidden on focusable content.
 */
final class AriaHiddenFocusable extends AbstractRule {

	/**
	 * Define the rule's metadata.
	 */
	public function __construct() {
		parent::__construct(
			array(
				'id'                      => 'aria-hidden-focusable',
				'title'                   => __( 'aria-hidden on focusable content', 'assist-accessibility' ),
				'description'             => __( 'An element with aria-hidden="true" is focusable, or contains a focusable descendant (a link, button, or form field). Keyboard users can still tab to it, but screen readers are told to skip it entirely -- an invisible, confusing focus stop.', 'assist-accessibility' ),
				'category'                => Category::ARIA,
				'severity'                => Severity::ERROR,
				'wcag_criterion'          => '4.1.2',
				'wcag_level'              => 'A',
				'remediation'             => __( 'Remove aria-hidden from the element (or from its focusable descendant), or also remove the descendant from the tab order (e.g. tabindex="-1") if it is genuinely meant to be hidden from everyone.', 'assist-accessibility' ),
				'automated_limitation'    => __( 'Focusability is determined from static markup only; a descendant made focusable purely by JavaScript at runtime will not be detected here. Closed modal dialogs (role="dialog" or aria-modal="true") are not reported, because they are normally hidden by a stylesheet until opened; the check cannot read stylesheets, so use the diagnostics panel to confirm on a live page.', 'assist-accessibility' ),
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

		foreach ( $context->query( './/*[@aria-hidden="true"]' ) as $element ) {
			// Nested hidden containers are covered by the outermost one.
			if ( AccessibleNameCalculator::has_hidden_ancestor( $element ) ) {
				continue;
			}
			// A closed modal dialog is conventionally aria-hidden and hidden by a
			// stylesheet until it opens (for example WooCommerce's PhotoSwipe
			// gallery). A static check cannot see stylesheets, so it is skipped.
			$role = strtolower( trim( $element->getAttribute( 'role' ) ) );
			if ( in_array( $role, array( 'dialog', 'alertdialog' ), true ) || 'true' === strtolower( trim( $element->getAttribute( 'aria-modal' ) ) ) ) {
				continue;
			}

			if ( AccessibleNameCalculator::is_focusable( $element ) ) {
				$tag      = strtolower( $element->tagName );
				$issues[] = $this->make_issue(
					sprintf(
						/* translators: %s: tag name. */
						__( '<%s> is focusable but has aria-hidden="true".', 'assist-accessibility' ),
						$tag
					),
					'aria-hidden-focusable|self|' . $tag,
					$element
				);
				continue;
			}

			foreach ( $element->getElementsByTagName( '*' ) as $descendant ) {
				if ( AccessibleNameCalculator::is_focusable( $descendant ) ) {
					$tag      = strtolower( $descendant->tagName );
					$issues[] = $this->make_issue(
						sprintf(
							/* translators: %s: tag name of the focusable descendant. */
							__( 'Focusable <%s> is inside an aria-hidden="true" container.', 'assist-accessibility' ),
							$tag
						),
						'aria-hidden-focusable|descendant|' . $tag,
						$descendant
					);
					break; // One report per hidden container is enough to prompt a review.
				}
			}
		}

		return $issues;
	}
}
