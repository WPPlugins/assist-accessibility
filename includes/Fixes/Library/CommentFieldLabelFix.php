<?php
/**
 * Accessible names for comment form fields.
 *
 * @package AssistPress\AssistAccessibility
 */

namespace AssistPress\AssistAccessibility\Fixes\Library;

use AssistPress\AssistAccessibility\Fixes\AbstractFix;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Fix: comment_field_label (WCAG 1.3.1 / 3.3.2).
 */
final class CommentFieldLabelFix extends AbstractFix {

	/**
	 * Register fix metadata.
	 */
	public function __construct() {
		parent::__construct(
			array(
				'id'                 => 'comment_field_label',
				'title'              => __( 'Comment form labels', 'assist-accessibility' ),
				'description'        => __( 'Gives the comment, name, email and website fields an accessible name when a theme has replaced WordPress\'s labelled fields with unlabelled ones.', 'assist-accessibility' ),
				'details'            => __( 'Filters comment_form_fields. A field is only changed when its markup has no <label> and no aria-label/aria-labelledby; core\'s default comment form is already labelled and is left as is. Visible labels are still better than aria-label, so consider fixing the theme too.', 'assist-accessibility' ),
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
		add_filter( 'comment_form_fields', array( __CLASS__, 'filter_fields' ), 99 );
	}

	/**
	 * Add aria-label to unlabelled comment fields.
	 *
	 * @param array $fields Field key => HTML.
	 * @return array
	 */
	public static function filter_fields( $fields ) {
		if ( ! is_array( $fields ) ) {
			return $fields;
		}

		$labels = array(
			'author'  => __( 'Name', 'assist-accessibility' ),
			'email'   => __( 'Email', 'assist-accessibility' ),
			'url'     => __( 'Website', 'assist-accessibility' ),
			'comment' => __( 'Comment', 'assist-accessibility' ),
		);

		foreach ( $labels as $key => $label ) {
			if ( ! isset( $fields[ $key ] ) || ! is_string( $fields[ $key ] ) ) {
				continue;
			}

			$html = $fields[ $key ];

			if ( false !== stripos( $html, '<label' ) || preg_match( '/\baria-label(ledby)?\s*=/i', $html ) ) {
				continue;
			}

			$fields[ $key ] = (string) preg_replace( '/<(input|textarea)\b/i', '<$1 aria-label="' . esc_attr( $label ) . '"', $html, 1 );
		}

		return $fields;
	}
}
