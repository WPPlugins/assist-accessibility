<?php
/**
 * Rule category constants, used to group rules in the admin UI and
 * settings screen.
 *
 * @package AssistPress\AssistAccessibility
 */

namespace AssistPress\AssistAccessibility\Scanner\Rules;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Rule categories.
 */
final class Category {

	const IMAGES   = 'images';
	const HEADINGS = 'headings';
	const LINKS    = 'links';
	const TABLES   = 'tables';
	const FORMS    = 'forms';
	const IFRAMES  = 'iframes';
	const ARIA     = 'aria';

	/**
	 * Translated category labels.
	 *
	 * @return array<string,string> Category key => label.
	 */
	public static function labels() {
		return array(
			self::IMAGES   => __( 'Images', 'assist-accessibility' ),
			self::HEADINGS => __( 'Headings', 'assist-accessibility' ),
			self::LINKS    => __( 'Links', 'assist-accessibility' ),
			self::TABLES   => __( 'Tables', 'assist-accessibility' ),
			self::FORMS    => __( 'Forms', 'assist-accessibility' ),
			self::IFRAMES  => __( 'Iframes', 'assist-accessibility' ),
			self::ARIA     => __( 'ARIA', 'assist-accessibility' ),
		);
	}
}
