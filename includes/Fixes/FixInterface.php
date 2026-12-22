<?php
/**
 * Contract every automatic accessibility fix implements.
 *
 * @package AssistPress\AssistAccessibility
 */

namespace AssistPress\AssistAccessibility\Fixes;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * An individually toggleable front-end remediation.
 */
interface FixInterface {

	const RISK_SAFE     = 'safe';
	const RISK_CAUTION  = 'caution';
	const RISK_ADVANCED = 'advanced';

	/**
	 * Unique, stable fix ID matching a key under settings['fixes'].
	 *
	 * @return string
	 */
	public function get_id();

	/**
	 * Short human-readable title.
	 *
	 * @return string
	 */
	public function get_title();

	/**
	 * One-paragraph description of what the fix does.
	 *
	 * @return string
	 */
	public function get_description();

	/**
	 * Exactly what markup/behaviour changes and when to avoid enabling it.
	 *
	 * @return string
	 */
	public function get_details();

	/**
	 * Risk level: one of the RISK_* constants.
	 *
	 * @return string
	 */
	public function get_risk_level();

	/**
	 * Whether this fix ships enabled by default. Only fixes that add
	 * missing attributes or screen-reader-only text (and change nothing
	 * visible or behavioural) may default to enabled.
	 *
	 * @return bool
	 */
	public function is_enabled_by_default();

	/**
	 * Register this fix's hooks. Only called when the fix is enabled.
	 *
	 * @return void
	 */
	public function boot();
}
