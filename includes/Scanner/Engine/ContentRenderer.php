<?php
/**
 * Turns raw post_content into scannable HTML without executing any
 * third-party code (shortcodes, dynamic block render callbacks, or
 * oEmbed network lookups) as a side effect of scanning.
 *
 * Gutenberg's static blocks (paragraphs, headings, images, lists,
 * tables, galleries, buttons, columns, ...) save their real output HTML
 * in post_content wrapped only in `<!-- wp:... -->` comment delimiters,
 * so stripping those comments recovers the true markup with zero code
 * execution. Dynamic blocks and shortcodes are NOT expanded; see the
 * "Known limitations" section of readme.txt.
 *
 * @package AssistPress\AssistAccessibility
 */

namespace AssistPress\AssistAccessibility\Scanner\Engine;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Side-effect-free content rendering for the scanner.
 */
final class ContentRenderer {

	/**
	 * Render post content for scanning.
	 *
	 * @param string $post_content Raw post_content as stored in the database.
	 * @return string Scannable HTML.
	 */
	public static function render( $post_content ) {
		$post_content = (string) $post_content;
		$has_blocks   = false !== strpos( $post_content, '<!-- wp:' );

		if ( $has_blocks ) {
			$post_content = self::apply_core_render_transforms( $post_content );
		}

		$content = preg_replace( '/<!--\s*\/?wp:.*?-->/s', '', $post_content );
		if ( null === $content ) {
			$content = $post_content;
		}

		// Mirror core: wpautop() only applies to classic (non-block) content.
		if ( ! $has_blocks && function_exists( 'wpautop' ) ) {
			$content = wpautop( $content );
		}

		/**
		 * Filters the HTML used for scanning.
		 *
		 * Integrations that need shortcodes or dynamic blocks expanded can
		 * hook here. Doing so is an explicit opt-in by the site owner, since
		 * it means running third-party rendering code during scans.
		 *
		 * @param string $content      Content with block comments stripped.
		 * @param string $post_content Original raw post content.
		 */
		return (string) apply_filters( 'assist_accessibility_scan_content', $content, $post_content );
	}

	/**
	 * Apply the side-effect-free parts of core's block rendering that change
	 * what visitors receive. Currently: core/button renders nothing when the
	 * button has no text (render_block_core_button(), in recent WordPress
	 * versions), so an empty Button block is dropped before scanning, exactly
	 * when this site's WordPress would drop it. Dynamic blocks are otherwise
	 * not rendered here (see rendered-page checks).
	 *
	 * @param string $post_content Block markup.
	 * @return string
	 */
	private static function apply_core_render_transforms( $post_content ) {
		if ( ! function_exists( 'render_block_core_button' ) || ! function_exists( 'parse_blocks' ) || ! function_exists( 'serialize_blocks' ) || false === strpos( $post_content, '<!-- wp:button' ) ) {
			return $post_content;
		}

		return serialize_blocks( self::drop_empty_buttons( parse_blocks( $post_content ) ) );
	}

	/**
	 * Replace Button blocks that core would not render with empty freeform
	 * blocks (keeping each parent's innerContent placeholders aligned).
	 *
	 * @param array $blocks Parsed blocks.
	 * @return array
	 */
	private static function drop_empty_buttons( array $blocks ) {
		foreach ( $blocks as $index => $block ) {
			if ( ! empty( $block['innerBlocks'] ) ) {
				$blocks[ $index ]['innerBlocks'] = self::drop_empty_buttons( $block['innerBlocks'] );
			}
			if ( 'core/button' === $block['blockName'] && '' === trim( (string) render_block_core_button( (array) $block['attrs'], (string) $block['innerHTML'] ) ) ) {
				$blocks[ $index ] = array(
					'blockName'    => null,
					'attrs'        => array(),
					'innerBlocks'  => array(),
					'innerHTML'    => '',
					'innerContent' => array(),
				);
			}
		}
		return $blocks;
	}
}
