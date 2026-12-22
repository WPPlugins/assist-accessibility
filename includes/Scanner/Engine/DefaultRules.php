<?php
/**
 * Instantiates and registers every rule the plugin ships, then fires
 * the extensibility action so third-party code can register more.
 *
 * @package AssistPress\AssistAccessibility
 */

namespace AssistPress\AssistAccessibility\Scanner\Engine;

use AssistPress\AssistAccessibility\Scanner\Rules\Images;
use AssistPress\AssistAccessibility\Scanner\Rules\Headings;
use AssistPress\AssistAccessibility\Scanner\Rules\Links;
use AssistPress\AssistAccessibility\Scanner\Rules\Tables;
use AssistPress\AssistAccessibility\Scanner\Rules\Forms;
use AssistPress\AssistAccessibility\Scanner\Rules\Iframes;
use AssistPress\AssistAccessibility\Scanner\Rules\Aria;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers the built-in rules.
 */
final class DefaultRules {

	/**
	 * Register the built-in rules, then let other code add its own.
	 *
	 * @param RuleRegistry $registry Registry to populate.
	 * @return void
	 */
	public static function register( RuleRegistry $registry ) {
		$registry->register( new Images\MissingAlt() );
		$registry->register( new Images\AltEqualsFilename() );
		$registry->register( new Images\SuspiciousAltText() );
		$registry->register( new Images\LinkedImageNoAccessibleName() );

		$registry->register( new Headings\EmptyHeading() );
		$registry->register( new Headings\SkippedHeadingLevel() );
		$registry->register( new Headings\HeadingNoAccessibleText() );

		$registry->register( new Links\EmptyLink() );
		$registry->register( new Links\GenericLinkText() );
		$registry->register( new Links\UrlAsLinkText() );
		$registry->register( new Links\JavascriptHref() );
		$registry->register( new Links\NewWindowLink() );
		$registry->register( new Links\PositiveTabindexLink() );

		$registry->register( new Tables\MissingHeaderCells() );
		$registry->register( new Tables\EmptyHeaderCell() );
		$registry->register( new Tables\MissingCaption() );

		$registry->register( new Forms\FieldMissingLabel() );
		$registry->register( new Forms\FieldPlaceholderOnly() );
		$registry->register( new Forms\OrphanedLabel() );
		$registry->register( new Forms\ButtonNoAccessibleName() );
		$registry->register( new Forms\DuplicateFormIds() );

		$registry->register( new Iframes\MissingTitle() );

		$registry->register( new Aria\AriaHiddenFocusable() );
		$registry->register( new Aria\InvalidAriaRole() );

		/**
		 * Fires once after the built-in rules are registered, so
		 * third-party code can register additional rules on the same
		 * registry instance.
		 *
		 * @param RuleRegistry $registry
		 */
		do_action( 'assist_accessibility_register_rule', $registry );
	}
}
