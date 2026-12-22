<?php
/**
 * Alt-text audit for Media Library images.
 *
 * @package AssistPress\AssistAccessibility
 */

namespace AssistPress\AssistAccessibility\Media;

use AssistPress\AssistAccessibility\Scanner\Support\AltTextHeuristics;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// phpcs:disable WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- The missing-alt count needs a meta query; it runs only on the plugin's own admin screens.

/**
 * Evaluates the default alt text stored on image attachments.
 *
 * The Media Library alt text is only a default: the alt used where an
 * image is inserted can differ, and an empty default is fine for purely
 * decorative images. So media findings are prompts to review, never
 * automatic failures.
 */
final class MediaAudit {

	const MISSING  = 'missing';
	const FILENAME = 'filename';
	const GENERIC  = 'generic';
	const LONG     = 'long';

	const LONG_THRESHOLD = 150;

	/**
	 * Finding labels and descriptions.
	 *
	 * @return array<string,array{label:string,description:string}>
	 */
	public static function labels() {
		return array(
			self::MISSING  => array(
				'label'       => __( 'No alt text', 'assist-accessibility' ),
				'description' => __( 'Add alt text unless every use of this image is purely decorative.', 'assist-accessibility' ),
			),
			self::FILENAME => array(
				'label'       => __( 'Unedited filename', 'assist-accessibility' ),
				'description' => __( 'The alt text looks like the file name rather than a description.', 'assist-accessibility' ),
			),
			self::GENERIC  => array(
				'label'       => __( 'Too generic', 'assist-accessibility' ),
				'description' => __( 'Words like "image" or "photo" do not describe what the image shows.', 'assist-accessibility' ),
			),
			self::LONG     => array(
				'label'       => __( 'Very long', 'assist-accessibility' ),
				'description' => __( 'Long alt text is hard to listen to. Consider a shorter alt plus a caption or nearby text for detail.', 'assist-accessibility' ),
			),
		);
	}

	/**
	 * Evaluate an alt text value for a given file.
	 *
	 * @param string $alt      Alt text.
	 * @param string $filename File name or path.
	 * @return string[] Finding codes; empty means nothing to review.
	 */
	public static function evaluate( $alt, $filename ) {
		$alt = trim( (string) $alt );

		if ( '' === $alt ) {
			return array( self::MISSING );
		}

		$findings = array();
		if ( AltTextHeuristics::is_unedited_filename( $alt, $filename ) ) {
			$findings[] = self::FILENAME;
		} elseif ( AltTextHeuristics::is_generic( $alt ) ) {
			$findings[] = self::GENERIC;
		}

		$length = function_exists( 'mb_strlen' ) ? mb_strlen( $alt ) : strlen( $alt );
		if ( $length > self::LONG_THRESHOLD ) {
			$findings[] = self::LONG;
		}

		return $findings;
	}

	/**
	 * Evaluate an attachment.
	 *
	 * @param int $attachment_id Attachment ID.
	 * @return string[]
	 */
	public static function for_attachment( $attachment_id ) {
		$file = get_attached_file( $attachment_id );
		return self::evaluate(
			(string) get_post_meta( $attachment_id, '_wp_attachment_image_alt', true ),
			$file ? $file : (string) wp_get_attachment_url( $attachment_id )
		);
	}

	/**
	 * Query args for image attachments, optionally only those with no alt.
	 *
	 * @param bool $missing_only Restrict to images with empty/no alt.
	 * @return array WP_Query args.
	 */
	public static function query_args( $missing_only = false ) {
		$args = array(
			'post_type'      => 'attachment',
			'post_status'    => 'inherit',
			'post_mime_type' => 'image',
		);

		if ( $missing_only ) {
			$args['meta_query'] = array(
				'relation' => 'OR',
				array(
					'key'     => '_wp_attachment_image_alt',
					'compare' => 'NOT EXISTS',
				),
				array(
					'key'   => '_wp_attachment_image_alt',
					'value' => '',
				),
			);
		}

		return $args;
	}

	/**
	 * Count images, and images with no alt text.
	 *
	 * @return array{total:int,missing:int}
	 */
	public static function counts() {
		$total   = new \WP_Query(
			array_merge(
				self::query_args( false ),
				array(
					'posts_per_page' => 1,
					'fields'         => 'ids',
					'no_found_rows'  => false,
				)
			)
		);
		$missing = new \WP_Query(
			array_merge(
				self::query_args( true ),
				array(
					'posts_per_page' => 1,
					'fields'         => 'ids',
					'no_found_rows'  => false,
				)
			)
		);

		return array(
			'total'   => (int) $total->found_posts,
			'missing' => (int) $missing->found_posts,
		);
	}
}
