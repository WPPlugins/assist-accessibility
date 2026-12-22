<?php
/**
 * Shared alt-text heuristics used by both the content scanner rules and
 * the Media Accessibility screen, so the two always agree.
 *
 * @package AssistPress\AssistAccessibility
 */

namespace AssistPress\AssistAccessibility\Scanner\Support;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Conservative checks for alt text that is present but probably unhelpful.
 */
final class AltTextHeuristics {

	const IMAGE_EXTENSIONS = 'jpe?g|png|gif|webp|avif|svg|bmp|tiff?|heic';

	/**
	 * Generic words that carry no description on their own. Kept small on
	 * purpose to avoid flagging short but accurate alt text.
	 *
	 * @return string[]
	 */
	public static function generic_terms() {
		return array( 'image', 'photo', 'picture', 'graphic', 'img', 'icon', 'photograph', 'untitled', 'placeholder', 'spacer', 'blank', 'logo' );
	}

	/**
	 * Whether alt text is a generic word, a bare number, or a camera-style
	 * name ("DSC_0042", "IMG 1234").
	 *
	 * @param string $alt Alt text.
	 * @return bool
	 */
	public static function is_generic( $alt ) {
		$alt   = trim( (string) $alt );
		$lower = strtolower( $alt );

		return in_array( $lower, self::generic_terms(), true )
			|| (bool) preg_match( '/^(img|dsc|dscn|image|photo|pic)[\s_-]?\d+$/i', $alt )
			|| (bool) preg_match( '/^\d+$/', $alt );
	}

	/**
	 * Whether alt text looks like an unedited filename: it carries an
	 * image extension, or it equals a filename that looks machine-generated.
	 * A descriptive filename used as alt ("golden retriever puppy") passes.
	 *
	 * @param string $alt      Alt text.
	 * @param string $filename File name or URL/path of the image.
	 * @return bool
	 */
	public static function is_unedited_filename( $alt, $filename ) {
		$alt = trim( (string) $alt );
		if ( '' === $alt ) {
			return false;
		}

		if ( preg_match( '/\.(' . self::IMAGE_EXTENSIONS . ')$/i', $alt ) ) {
			return true;
		}

		$base = self::base_filename( $filename );
		return '' !== $base
			&& self::normalize( $base ) === self::normalize( $alt )
			&& self::looks_machine_generated( $base );
	}

	/**
	 * Whether alt text is the same as the image's own filename (normalized).
	 *
	 * @param string $alt      Alt text.
	 * @param string $filename File name or URL/path.
	 * @return bool
	 */
	public static function matches_filename( $alt, $filename ) {
		$base = self::base_filename( $filename );
		return '' !== $base && self::normalize( $base ) === self::normalize( $alt );
	}

	/**
	 * Filename without directory, extension or WordPress size suffixes.
	 *
	 * @param string $filename File name, path or URL.
	 * @return string
	 */
	public static function base_filename( $filename ) {
		$path = (string) wp_parse_url( (string) $filename, PHP_URL_PATH );
		$base = (string) pathinfo( $path, PATHINFO_FILENAME );
		return (string) preg_replace( '/-(\d+x\d+|scaled|rotated)$/i', '', $base );
	}

	/**
	 * Normalize for comparison: lowercase, strip extension, separators to spaces.
	 *
	 * @param string $value Value.
	 * @return string
	 */
	public static function normalize( $value ) {
		$value = strtolower( trim( (string) $value ) );
		$value = (string) preg_replace( '/\.(' . self::IMAGE_EXTENSIONS . ')$/', '', $value );
		$value = str_replace( array( '-', '_', '.' ), ' ', $value );
		return trim( (string) preg_replace( '/\s+/', ' ', $value ) );
	}

	/**
	 * Whether a filename looks auto-generated rather than descriptive.
	 *
	 * @param string $filename Filename without extension.
	 * @return bool
	 */
	public static function looks_machine_generated( $filename ) {
		$name = strtolower( (string) $filename );

		if ( preg_match( '/\d{3,}/', $name ) ) {
			return true;
		}
		if ( preg_match( '/^(img|dsc|dscn|dscf|pxl|mvimg|image|photo|pic|picture|screenshot|screen[\s_-]?shot|capture|scan|untitled|unnamed|download|wp[\s_-]?image)([\s_-]|$)/', $name ) ) {
			return true;
		}

		return (bool) preg_match( '/^[a-f0-9]{12,}$/', str_replace( array( '-', '_' ), '', $name ) );
	}
}
