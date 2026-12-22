<?php
/**
 * Accessible names for the theme search form.
 *
 * @package AssistPress\AssistAccessibility
 */

namespace AssistPress\AssistAccessibility\Fixes\Library;

use AssistPress\AssistAccessibility\Fixes\AbstractFix;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Fix: search_field_label (WCAG 1.3.1 / 4.1.2).
 */
final class SearchFieldLabelFix extends AbstractFix {

	/**
	 * Register fix metadata.
	 */
	public function __construct() {
		parent::__construct(
			array(
				'id'                 => 'search_field_label',
				'title'              => __( 'Search form labels', 'assist-accessibility' ),
				'description'        => __( 'Gives the search field and an icon-only search button an accessible name when the theme\'s search form has none.', 'assist-accessibility' ),
				'details'            => __( 'Filters get_search_form(). Adds aria-label only when the field has no <label>, aria-label or aria-labelledby, and only to buttons with no text. WordPress\'s default search form and the Search block already have labels and are left untouched. Search forms that do not use get_search_form() are not affected.', 'assist-accessibility' ),
				'risk_level'         => self::RISK_SAFE,
				'enabled_by_default' => true,
			)
		);
	}

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function boot() {
		add_filter( 'get_search_form', array( __CLASS__, 'filter_form' ), 99 );
	}

	/**
	 * Add missing accessible names to a search form's markup.
	 *
	 * @param string $form Search form HTML.
	 * @return string
	 */
	public static function filter_form( $form ) {
		if ( ! is_string( $form ) || '' === $form ) {
			return $form;
		}

		$field_label  = _x( 'Search for:', 'search field label', 'assist-accessibility' );
		$button_label = _x( 'Search', 'search button label', 'assist-accessibility' );

		$form = (string) preg_replace_callback(
			'/<input\b[^>]*>/i',
			function ( $matches ) use ( $form, $field_label ) {
				$tag = $matches[0];

				if ( ! preg_match( '/\bname\s*=\s*(["\']?)s\1(\s|>|\/)/i', $tag ) && ! preg_match( '/\btype\s*=\s*(["\']?)search\1/i', $tag ) ) {
					return $tag;
				}
				if ( self::has_name( $tag ) || self::has_label_for( $form, $tag ) || self::has_wrapping_label( $form ) ) {
					return $tag;
				}

				return (string) preg_replace( '/^<input\b/i', '<input aria-label="' . esc_attr( $field_label ) . '"', $tag );
			},
			$form
		);

		return (string) preg_replace_callback(
			'/<button\b([^>]*)>(.*?)<\/button>/is',
			function ( $matches ) use ( $button_label ) {
				if ( self::has_name( $matches[1] ) || '' !== trim( wp_strip_all_tags( $matches[2] ) ) ) {
					return $matches[0];
				}
				return '<button aria-label="' . esc_attr( $button_label ) . '"' . $matches[1] . '>' . $matches[2] . '</button>';
			},
			$form
		);
	}

	/**
	 * Whether a tag already carries an ARIA name.
	 *
	 * @param string $tag Tag markup or attribute string.
	 * @return bool
	 */
	private static function has_name( $tag ) {
		return (bool) preg_match( '/\baria-label(ledby)?\s*=\s*(["\'])\s*\S/i', $tag );
	}

	/**
	 * Whether a <label for> in the form targets this input's id.
	 *
	 * @param string $form Form HTML.
	 * @param string $tag  Input tag.
	 * @return bool
	 */
	private static function has_label_for( $form, $tag ) {
		if ( ! preg_match( '/\bid\s*=\s*(["\'])(.*?)\1/i', $tag, $id ) || '' === $id[2] ) {
			return false;
		}
		return (bool) preg_match( '/<label\b[^>]*\bfor\s*=\s*(["\'])' . preg_quote( $id[2], '/' ) . '\1/i', $form );
	}

	/**
	 * Whether the form uses a wrapping <label> (no "for"), as core's
	 * HTML5 search form does.
	 *
	 * @param string $form Form HTML.
	 * @return bool
	 */
	private static function has_wrapping_label( $form ) {
		return (bool) preg_match( '/<label\b(?![^>]*\bfor\s*=)[^>]*>/i', $form );
	}
}
