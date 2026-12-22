<?php
/**
 * Adds a "Skip to content" link as the first focusable element.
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
 * Fix: skip_link (WCAG 2.4.1 Bypass Blocks).
 */
final class SkipLinkFix extends AbstractFix {

	/**
	 * Register fix metadata.
	 */
	public function __construct() {
		parent::__construct(
			array(
				'id'                 => 'skip_link',
				'title'              => __( 'Skip link', 'assist-accessibility' ),
				'description'        => __( 'Adds a "Skip to content" link that becomes visible when it receives keyboard focus, so keyboard and screen reader users can jump past the header and menus.', 'assist-accessibility' ),
				'details'            => __( 'The link is printed at wp_body_open (or inserted by a small script if the theme does not call wp_body_open). It targets the element ID set in Settings > Fixes, otherwise the first main landmark found. It removes itself if the theme already has a skip link or no target exists, and is not added on block themes, where WordPress core adds its own.', 'assist-accessibility' ),
				'risk_level'         => self::RISK_SAFE,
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
		// Block themes: WordPress 6.4+ core prints its own skip link.
		if ( function_exists( 'wp_is_block_theme' ) && wp_is_block_theme() && function_exists( 'wp_enqueue_block_template_skip_link' ) ) {
			return;
		}

		add_action( 'wp_body_open', array( $this, 'render' ), 1 );
		FrontendAssets::require_stylesheet();

		FrontendAssets::require_feature(
			'skipLink',
			array(
				'target' => (string) Options::get( 'skip_link_target', '' ),
				'label'  => __( 'Skip to content', 'assist-accessibility' ),
			)
		);
	}

	/**
	 * Print the link.
	 *
	 * @return void
	 */
	public function render() {
		$target = (string) Options::get( 'skip_link_target', '' );
		printf(
			'<a class="assist-a11y-skip-link" href="#%1$s">%2$s</a>',
			esc_attr( '' !== $target ? $target : 'assist-a11y-main' ),
			esc_html__( 'Skip to content', 'assist-accessibility' )
		);
	}
}
