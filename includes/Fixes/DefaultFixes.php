<?php
/**
 * Registers the fixes that ship with the plugin.
 *
 * @package AssistPress\AssistAccessibility
 */

namespace AssistPress\AssistAccessibility\Fixes;

use AssistPress\AssistAccessibility\Fixes\Library;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Built-in fix catalogue.
 */
final class DefaultFixes {

	/**
	 * Populate a registry with the built-in fixes.
	 *
	 * @param FixRegistry $registry Registry.
	 * @return void
	 */
	public static function register( FixRegistry $registry ) {
		$registry->register( new Library\SkipLinkFix() );
		$registry->register( new Library\FocusOutlineFix() );
		$registry->register( new Library\DocumentAttributesFix() );
		$registry->register( new Library\SearchFieldLabelFix() );
		$registry->register( new Library\CommentFieldLabelFix() );
		$registry->register( new Library\TabindexNormalizeFix() );
		$registry->register( new Library\ViewportScalingFix() );
		$registry->register( new Library\EmptySearchMessageFix() );
		$registry->register( new Library\ReadMoreContextFix() );
	}
}
