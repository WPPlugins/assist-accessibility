<?php
/**
 * Flags role="..." values that aren't valid ARIA roles at all (a
 * typo, or a leftover framework class name mistakenly used as a
 * role). Deliberately does not try to validate whether a *valid*
 * role is used correctly in context -- that requires more than a
 * static markup check can reliably determine.
 *
 * @package AssistPress\AssistAccessibility
 */

namespace AssistPress\AssistAccessibility\Scanner\Rules\Aria;

use AssistPress\AssistAccessibility\Scanner\Rules\AbstractRule;
use AssistPress\AssistAccessibility\Scanner\Rules\Category;
use AssistPress\AssistAccessibility\Scanner\Rules\Severity;
use AssistPress\AssistAccessibility\Scanner\Engine\ScanContext;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Rule aria-invalid-role: invalid ARIA role.
 */
final class InvalidAriaRole extends AbstractRule {

	/**
	 * The WAI-ARIA 1.2 role list (abstract roles excluded, since those
	 * are never valid as an author-supplied role value).
	 *
	 * @var string[]
	 */
	private $valid_roles = array(
		'alert',
		'alertdialog',
		'application',
		'article',
		'banner',
		'blockquote',
		'button',
		'caption',
		'cell',
		'checkbox',
		'code',
		'columnheader',
		'combobox',
		'complementary',
		'contentinfo',
		'definition',
		'deletion',
		'dialog',
		'directory',
		'document',
		'emphasis',
		'feed',
		'figure',
		'form',
		'generic',
		'grid',
		'gridcell',
		'group',
		'heading',
		'img',
		'insertion',
		'link',
		'list',
		'listbox',
		'listitem',
		'log',
		'main',
		'mark',
		'marquee',
		'math',
		'menu',
		'menubar',
		'menuitem',
		'menuitemcheckbox',
		'menuitemradio',
		'meter',
		'navigation',
		'none',
		'note',
		'option',
		'paragraph',
		'presentation',
		'progressbar',
		'radio',
		'radiogroup',
		'region',
		'row',
		'rowgroup',
		'rowheader',
		'scrollbar',
		'search',
		'searchbox',
		'separator',
		'slider',
		'spinbutton',
		'status',
		'strong',
		'subscript',
		'superscript',
		'switch',
		'tab',
		'table',
		'tablist',
		'tabpanel',
		'term',
		'textbox',
		'time',
		'timer',
		'toolbar',
		'tooltip',
		'tree',
		'treegrid',
		'treeitem',
	);

	/**
	 * Define the rule's metadata.
	 */
	public function __construct() {
		parent::__construct(
			array(
				'id'                      => 'aria-invalid-role',
				'title'                   => __( 'Invalid ARIA role', 'assist-accessibility' ),
				'description'             => __( 'A role="..." attribute value is not a recognized WAI-ARIA role. Assistive technology ignores unrecognized roles and falls back to the element\'s native role (or none at all).', 'assist-accessibility' ),
				'category'                => Category::ARIA,
				'severity'                => Severity::WARNING,
				'wcag_criterion'          => '4.1.2',
				'wcag_level'              => 'A',
				'remediation'             => __( 'Use a valid ARIA role, or remove the role attribute if the element\'s native semantics are already correct.', 'assist-accessibility' ),
				'automated_limitation'    => __( 'This only checks whether the role name exists in the ARIA specification, not whether it is the *appropriate* role for this element or how it is used.', 'assist-accessibility' ),
				'automatic_fix_available' => false,
				'documentation_url'       => 'https://www.w3.org/TR/wai-aria-1.2/#role_definitions',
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

		foreach ( $context->query( './/*[@role]' ) as $element ) {
			$raw_roles         = preg_split( '/\s+/', trim( $element->getAttribute( 'role' ) ) );
			$first_valid_found = false;

			foreach ( $raw_roles as $role ) {
				if ( '' === $role ) {
					continue;
				}
				if ( in_array( strtolower( $role ), $this->valid_roles, true ) ) {
					$first_valid_found = true;
					break;
				}
			}

			// The role attribute supports a fallback list; only flag when
			// *none* of the space-separated values are valid.
			if ( $first_valid_found || empty( array_filter( $raw_roles ) ) ) {
				continue;
			}

			$raw      = $element->getAttribute( 'role' );
			$issues[] = $this->make_issue(
				sprintf(
					/* translators: %s: the invalid role value. */
					__( 'role="%s" is not a recognized ARIA role.', 'assist-accessibility' ),
					$raw
				),
				'aria-invalid-role|' . $raw,
				$element,
				array( 'role' => $raw )
			);
		}

		return $issues;
	}
}
