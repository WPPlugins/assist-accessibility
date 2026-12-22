<?php
/**
 * Holds every registered fix, boots the enabled ones, and announces
 * enable/disable changes when settings are saved.
 *
 * @package AssistPress\AssistAccessibility
 */

namespace AssistPress\AssistAccessibility\Fixes;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registry of automatic fixes.
 */
final class FixRegistry {

	/**
	 * Registered fixes keyed by ID.
	 *
	 * @var FixInterface[]
	 */
	private $fixes = array();

	/**
	 * Register a fix.
	 *
	 * @param FixInterface $fix Fix instance.
	 * @return void
	 */
	public function register( FixInterface $fix ) {
		$this->fixes[ $fix->get_id() ] = $fix;
	}

	/**
	 * All fixes keyed by ID.
	 *
	 * @return FixInterface[]
	 */
	public function all() {
		return $this->fixes;
	}

	/**
	 * Look up one fix.
	 *
	 * @param string $id Fix ID.
	 * @return FixInterface|null
	 */
	public function get( $id ) {
		return isset( $this->fixes[ $id ] ) ? $this->fixes[ $id ] : null;
	}

	/**
	 * Translated risk labels.
	 *
	 * @return array<string,string>
	 */
	public static function risk_labels() {
		return array(
			FixInterface::RISK_SAFE     => __( 'Safe', 'assist-accessibility' ),
			FixInterface::RISK_CAUTION  => __( 'Caution', 'assist-accessibility' ),
			FixInterface::RISK_ADVANCED => __( 'Advanced', 'assist-accessibility' ),
		);
	}

	/**
	 * Whether a fix can run here. Fixes that do not extend AbstractFix are
	 * treated as available.
	 *
	 * @param FixInterface $fix Fix.
	 * @return bool
	 */
	public static function is_available( FixInterface $fix ) {
		return ! method_exists( $fix, 'is_available' ) || $fix->is_available();
	}

	/**
	 * Boot every fix enabled in the given settings map. Disabled fixes
	 * never register a single hook.
	 *
	 * @param array<string,bool> $enabled Fix ID => enabled.
	 * @return void
	 */
	public function boot_enabled( array $enabled ) {
		foreach ( $this->fixes as $id => $fix ) {
			if ( empty( $enabled[ $id ] ) || ! self::is_available( $fix ) ) {
				continue;
			}

			$fix->boot();

			/**
			 * Fires after an enabled fix has registered its hooks for this request.
			 *
			 * @param string       $id  Fix ID.
			 * @param FixInterface $fix Fix instance.
			 */
			do_action( 'assist_accessibility_fix_booted', $id, $fix );
		}
	}

	/**
	 * Fire enable/disable actions for fixes whose state changed.
	 *
	 * @param array $old_fixes Previous fix ID => bool map.
	 * @param array $new_fixes New fix ID => bool map.
	 * @return string[][] Changed IDs: array( 'enabled' => [...], 'disabled' => [...] ).
	 */
	public function announce_changes( array $old_fixes, array $new_fixes ) {
		$changes = array(
			'enabled'  => array(),
			'disabled' => array(),
		);

		foreach ( $this->fixes as $id => $fix ) {
			$was = ! empty( $old_fixes[ $id ] );
			$is  = ! empty( $new_fixes[ $id ] );

			if ( ! $was && $is ) {
				$changes['enabled'][] = $id;

				/**
				 * Fires when a fix is switched on in settings.
				 *
				 * @param string       $id  Fix ID.
				 * @param FixInterface $fix Fix instance.
				 */
				do_action( 'assist_accessibility_fix_enabled', $id, $fix );
			} elseif ( $was && ! $is ) {
				$changes['disabled'][] = $id;

				/**
				 * Fires when a fix is switched off in settings.
				 *
				 * @param string       $id  Fix ID.
				 * @param FixInterface $fix Fix instance.
				 */
				do_action( 'assist_accessibility_fix_disabled', $id, $fix );
			}
		}

		return $changes;
	}
}
