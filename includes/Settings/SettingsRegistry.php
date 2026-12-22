<?php
/**
 * Registers the settings option with the WordPress Settings API and
 * reacts to changes (fix enable/disable actions, cron rescheduling).
 *
 * @package AssistPress\AssistAccessibility
 */

namespace AssistPress\AssistAccessibility\Settings;

use AssistPress\AssistAccessibility\Plugin;
use AssistPress\AssistAccessibility\Scanner\Engine\ScanScheduler;
use AssistPress\AssistAccessibility\Support\Capabilities;
use AssistPress\AssistAccessibility\Support\Options;
use AssistPress\AssistAccessibility\Support\Sanitizer;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Settings API registration.
 */
final class SettingsRegistry {

	const GROUP = 'assist_accessibility';

	/**
	 * Plugin container.
	 *
	 * @var Plugin
	 */
	private $plugin;

	/**
	 * Constructor.
	 *
	 * @param Plugin $plugin Plugin container.
	 */
	public function __construct( Plugin $plugin ) {
		$this->plugin = $plugin;
	}

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function register() {
		add_action( 'admin_init', array( $this, 'register_setting' ) );
		// options.php checks this capability before saving our group.
		add_filter( 'option_page_capability_' . self::GROUP, array( Capabilities::class, 'manage' ) );
		add_action( 'update_option_' . Options::OPTION_KEY, array( $this, 'on_update' ), 10, 2 );
		add_action( 'add_option_' . Options::OPTION_KEY, array( $this, 'on_add' ), 10, 2 );
	}

	/**
	 * Register the option.
	 *
	 * @return void
	 */
	public function register_setting() {
		register_setting(
			self::GROUP,
			Options::OPTION_KEY,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( __CLASS__, 'sanitize' ),
				// No 'default' here on purpose: a registered default makes
				// update_option() treat "stored value === default" as a
				// missing option and take the add_option() path, which skips
				// update_option_{option} (and so the schedule sync and the
				// fix_enabled/fix_disabled hooks). Options::all() merges the
				// defaults itself.
				'show_in_rest'      => false,
			)
		);
	}

	/**
	 * Sanitize callback. Forms submit a hidden `_section`, and only that
	 * section's keys are taken from the submission.
	 *
	 * @param mixed $input Submitted value.
	 * @return array
	 */
	public static function sanitize( $input ) {
		if ( ! is_array( $input ) ) {
			return Options::all();
		}

		if ( isset( $input['_section'] ) ) {
			return Sanitizer::merge_section( sanitize_key( $input['_section'] ), $input, Options::all() );
		}

		return Sanitizer::settings( $input );
	}

	/**
	 * React to saved settings.
	 *
	 * @param mixed $old_value Previous value.
	 * @param mixed $new_value New value.
	 * @return void
	 */
	public function on_update( $old_value, $new_value ) {
		$defaults  = Options::defaults();
		$old_value = is_array( $old_value ) ? $old_value : array();
		$new_value = is_array( $new_value ) ? $new_value : array();

		$this->plugin->fixes()->announce_changes(
			isset( $old_value['fixes'] ) ? (array) $old_value['fixes'] : $defaults['fixes'],
			isset( $new_value['fixes'] ) ? (array) $new_value['fixes'] : $defaults['fixes']
		);

		$old_schedule = isset( $old_value['scheduled_scan'] ) ? (string) $old_value['scheduled_scan'] : '';
		$new_schedule = isset( $new_value['scheduled_scan'] ) ? (string) $new_value['scheduled_scan'] : '';

		if ( $old_schedule !== $new_schedule || ( '' !== $new_schedule && ! wp_next_scheduled( ScanScheduler::HOOK_SCHEDULED ) ) ) {
			ScanScheduler::sync( $new_schedule );
		}
	}

	/**
	 * The option row was created (first save after a reset or when the row
	 * was missing): treat it as a change from the defaults.
	 *
	 * @param string $option Option name.
	 * @param mixed  $value  New value.
	 * @return void
	 */
	public function on_add( $option, $value ) {
		$this->on_update( Options::defaults(), $value );
	}
}
