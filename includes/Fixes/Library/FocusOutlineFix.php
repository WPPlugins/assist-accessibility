<?php
/**
 * Forces a visible keyboard focus indicator.
 *
 * @package AssistPress\AssistAccessibility
 */

namespace AssistPress\AssistAccessibility\Fixes\Library;

use AssistPress\AssistAccessibility\Fixes\AbstractFix;
use AssistPress\AssistAccessibility\Fixes\FrontendAssets;
use AssistPress\AssistAccessibility\Support\Options;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Fix: focus_outline (WCAG 2.4.7 Focus Visible).
 */
final class FocusOutlineFix extends AbstractFix {

	/**
	 * Register fix metadata.
	 */
	public function __construct() {
		parent::__construct(
			array(
				'id'                 => 'focus_outline',
				'title'              => __( 'Visible focus outline', 'assist-accessibility' ),
				'description'        => __( 'Adds a clear outline around links, buttons and form fields when they receive keyboard focus, overriding themes that remove the browser default.', 'assist-accessibility' ),
				'details'            => __( 'Uses :focus-visible, so mouse clicks do not show the outline in modern browsers. The CSS uses !important to beat themes that set "outline: none", which is why this is marked Caution: it deliberately overrides your theme\'s focus styling. The colour is set in Settings > Fixes; check it has at least 3:1 contrast against your backgrounds with the Contrast Checker.', 'assist-accessibility' ),
				'risk_level'         => self::RISK_CAUTION,
				'enabled_by_default' => false,
			)
		);
	}

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function boot() {
		FrontendAssets::add_css( self::css( (string) Options::get( 'focus_outline_color', '#4F46E5' ) ) );
	}

	/**
	 * Build the CSS for a colour.
	 *
	 * @param string $color Hex colour.
	 * @return string
	 */
	public static function css( $color ) {
		$color = sanitize_hex_color( $color );
		if ( ! $color ) {
			$color = '#4F46E5';
		}

		$selectors = array( 'a', 'button', 'input', 'select', 'textarea', 'summary', 'iframe', '[tabindex]:not([tabindex="-1"])', '[contenteditable="true"]' );
		$scoped    = array();
		foreach ( $selectors as $selector ) {
			$scoped[] = 'html body ' . $selector . ':focus-visible';
		}

		return implode( ",\n", $scoped ) . " {\n\toutline: 3px solid {$color} !important;\n\toutline-offset: 2px !important;\n}\n"
			. "@media (forced-colors: active) {\n\t" . implode( ",\n\t", $scoped ) . " {\n\t\toutline-color: Highlight !important;\n\t}\n}";
	}
}
