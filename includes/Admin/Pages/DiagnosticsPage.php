<?php
/**
 * Diagnostic Tools: Contrast Checker and front-end diagnostics mode.
 *
 * @package AssistPress\AssistAccessibility
 */

namespace AssistPress\AssistAccessibility\Admin\Pages;

use AssistPress\AssistAccessibility\Admin\View;
use AssistPress\AssistAccessibility\Diagnostics\ContrastCalculator;
use AssistPress\AssistAccessibility\Diagnostics\FrontendDiagnostics;
use AssistPress\AssistAccessibility\Support\Capabilities;
use AssistPress\AssistAccessibility\Support\Options;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Diagnostics screen.
 */
final class DiagnosticsPage extends AbstractPage {

	/**
	 * Slug.
	 *
	 * @return string
	 */
	public function slug() {
		return 'assist-accessibility-diagnostics';
	}

	/**
	 * Title.
	 *
	 * @return string
	 */
	public function title() {
		return __( 'Diagnostic Tools', 'assist-accessibility' );
	}

	/**
	 * Enqueue the contrast checker.
	 *
	 * @return void
	 */
	public function enqueue() {
		wp_enqueue_script( 'assist-accessibility-contrast-core', ASSIST_ACCESSIBILITY_URL . 'assets/js/contrast-core.js', array(), ASSIST_ACCESSIBILITY_VERSION, true );
		wp_enqueue_script( 'assist-accessibility-contrast-checker', ASSIST_ACCESSIBILITY_URL . 'assets/js/contrast-checker.js', array( 'assist-accessibility-contrast-core' ), ASSIST_ACCESSIBILITY_VERSION, true );
		wp_localize_script(
			'assist-accessibility-contrast-checker',
			'assistA11yContrastI18n',
			array(
				'pass'    => __( 'Pass', 'assist-accessibility' ),
				'fail'    => __( 'Fail', 'assist-accessibility' ),
				'invalid' => __( 'Enter two valid hex colours, for example #1E1B4B and #FFFFFF.', 'assist-accessibility' ),
				/* translators: %s: contrast ratio, e.g. "4.54:1". */
				'ratio'   => __( 'Contrast ratio %s', 'assist-accessibility' ),
			)
		);
	}

	/**
	 * Render.
	 *
	 * @return void
	 */
	protected function render_body() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only colour inputs for a calculation.
		$foreground = isset( $_GET['fg'] ) && is_string( $_GET['fg'] ) ? sanitize_hex_color( '#' . ltrim( sanitize_text_field( wp_unslash( $_GET['fg'] ) ), '#' ) ) : '';
		$background = isset( $_GET['bg'] ) && is_string( $_GET['bg'] ) ? sanitize_hex_color( '#' . ltrim( sanitize_text_field( wp_unslash( $_GET['bg'] ) ), '#' ) ) : '';
		// phpcs:enable WordPress.Security.NonceVerification.Recommended

		$foreground = $foreground ? $foreground : '#1E1B4B';
		$background = $background ? $background : '#FFFFFF';

		View::template(
			'diagnostics',
			array(
				'foreground'   => $foreground,
				'background'   => $background,
				'result'       => ContrastCalculator::evaluate( $foreground, $background ),
				'enabled'      => (bool) Options::get( 'diagnostics_enabled', true ),
				'allowed'      => Capabilities::current_user_can_use_diagnostics(),
				'on_for_me'    => FrontendDiagnostics::is_on_for_user( get_current_user_id() ),
				'checks'       => FrontendDiagnostics::checks(),
				'settings_url' => View::page_url( 'assist-accessibility-settings', array( 'tab' => 'diagnostics' ) ),
			)
		);
	}
}
