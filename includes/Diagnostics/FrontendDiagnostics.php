<?php
/**
 * Front-end diagnostics mode: an in-browser panel that checks the fully
 * rendered page. Only loads for signed-in users whose role is allowed AND
 * who switched it on for themselves; visitors never receive any of it.
 *
 * @package AssistPress\AssistAccessibility
 */

namespace AssistPress\AssistAccessibility\Diagnostics;

use AssistPress\AssistAccessibility\Plugin;
use AssistPress\AssistAccessibility\Support\Capabilities;
use AssistPress\AssistAccessibility\Support\Options;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Diagnostics panel loader.
 */
final class FrontendDiagnostics {

	const USER_META = 'assist_a11y_diagnostics';

	/**
	 * How long diagnostics stay on after being switched on (8 hours).
	 */
	const DURATION = 28800;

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
		add_action( 'admin_bar_menu', array( $this, 'admin_bar' ), 100 );
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue' ) );
	}

	/**
	 * Whether diagnostics are switched on for a user.
	 *
	 * @param int $user_id User ID.
	 * @return bool
	 */
	public static function is_on_for_user( $user_id ) {
		if ( $user_id <= 0 ) {
			return false;
		}
		$until = (int) get_user_meta( (int) $user_id, self::USER_META, true );
		if ( $until > time() ) {
			return true;
		}
		if ( $until ) {
			// Expired: diagnostics are a temporary tool, never a permanent mode.
			delete_user_meta( (int) $user_id, self::USER_META );
		}
		return false;
	}

	/**
	 * Switch diagnostics on/off for a user.
	 *
	 * @param int  $user_id User ID.
	 * @param bool $enabled On or off.
	 * @return void
	 */
	public static function set_for_user( $user_id, $enabled ) {
		if ( $enabled ) {
			update_user_meta( (int) $user_id, self::USER_META, time() + self::DURATION );
		} else {
			delete_user_meta( (int) $user_id, self::USER_META );
		}
	}

	/**
	 * Whether the panel should load for the current request.
	 *
	 * @return bool
	 */
	public static function is_active() {
		return ! is_admin()
			&& Options::get( 'diagnostics_enabled', true )
			&& Capabilities::current_user_can_use_diagnostics()
			&& self::is_on_for_user( get_current_user_id() );
	}

	/**
	 * Checks run by the panel. Third parties can add items with the
	 * filter and implement them in JS via AssistA11yDiagnostics.register().
	 *
	 * @return array[] Each: id, label, severity (error|warning|notice), wcag.
	 */
	public static function checks() {
		$checks = array(
			array(
				'id'       => 'document-lang',
				'label'    => __( 'Page language is declared', 'assist-accessibility' ),
				'severity' => 'error',
				'wcag'     => '3.1.1',
			),
			array(
				'id'       => 'document-title',
				'label'    => __( 'Page has a title', 'assist-accessibility' ),
				'severity' => 'error',
				'wcag'     => '2.4.2',
			),
			array(
				'id'       => 'viewport-zoom',
				'label'    => __( 'Zoom is not disabled', 'assist-accessibility' ),
				'severity' => 'error',
				'wcag'     => '1.4.4',
			),
			array(
				'id'       => 'landmarks',
				'label'    => __( 'Main landmark present', 'assist-accessibility' ),
				'severity' => 'notice',
				'wcag'     => '1.3.1',
			),
			array(
				'id'       => 'images-alt',
				'label'    => __( 'Images have an alt attribute', 'assist-accessibility' ),
				'severity' => 'error',
				'wcag'     => '1.1.1',
			),
			array(
				'id'       => 'links-name',
				'label'    => __( 'Links have an accessible name', 'assist-accessibility' ),
				'severity' => 'error',
				'wcag'     => '2.4.4',
			),
			array(
				'id'       => 'buttons-name',
				'label'    => __( 'Buttons have an accessible name', 'assist-accessibility' ),
				'severity' => 'error',
				'wcag'     => '4.1.2',
			),
			array(
				'id'       => 'form-labels',
				'label'    => __( 'Form fields have labels', 'assist-accessibility' ),
				'severity' => 'error',
				'wcag'     => '1.3.1',
			),
			array(
				'id'       => 'form-placeholder',
				'label'    => __( 'Fields not labelled only by placeholder text', 'assist-accessibility' ),
				'severity' => 'warning',
				'wcag'     => '3.3.2',
			),
			array(
				'id'       => 'headings-order',
				'label'    => __( 'Heading outline', 'assist-accessibility' ),
				'severity' => 'notice',
				'wcag'     => '1.3.1',
			),
			array(
				'id'       => 'duplicate-ids',
				'label'    => __( 'Referenced IDs are unique', 'assist-accessibility' ),
				'severity' => 'warning',
				'wcag'     => '1.3.1',
			),
			array(
				'id'       => 'positive-tabindex',
				'label'    => __( 'No positive tabindex', 'assist-accessibility' ),
				'severity' => 'warning',
				'wcag'     => '2.4.3',
			),
			array(
				'id'       => 'iframe-title',
				'label'    => __( 'Frames have a title', 'assist-accessibility' ),
				'severity' => 'error',
				'wcag'     => '4.1.2',
			),
			array(
				'id'       => 'aria-hidden-focus',
				'label'    => __( 'Hidden content is not focusable', 'assist-accessibility' ),
				'severity' => 'error',
				'wcag'     => '4.1.2',
			),
			array(
				'id'       => 'contrast',
				'label'    => __( 'Text contrast (approximate)', 'assist-accessibility' ),
				'severity' => 'warning',
				'wcag'     => '1.4.3',
			),
		);

		/**
		 * Filters the front-end diagnostic checks.
		 *
		 * @param array[] $checks Each: id, label, severity, wcag.
		 */
		$checks = apply_filters( 'assist_accessibility_diagnostic_items', $checks );

		$clean = array();
		foreach ( (array) $checks as $check ) {
			if ( ! is_array( $check ) || empty( $check['id'] ) ) {
				continue;
			}
			$clean[] = array(
				'id'       => sanitize_key( $check['id'] ),
				'label'    => isset( $check['label'] ) ? wp_strip_all_tags( (string) $check['label'] ) : (string) $check['id'],
				'severity' => isset( $check['severity'] ) && in_array( $check['severity'], array( 'error', 'warning', 'notice' ), true ) ? $check['severity'] : 'notice',
				'wcag'     => isset( $check['wcag'] ) ? sanitize_text_field( (string) $check['wcag'] ) : '',
			);
		}

		return $clean;
	}

	/**
	 * URL that toggles diagnostics and comes back to the current page.
	 *
	 * @return string
	 */
	private static function toggle_url() {
		$current = isset( $_SERVER['REQUEST_URI'] ) ? esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '/';

		return wp_nonce_url(
			add_query_arg(
				array(
					'action'      => 'assist_a11y_toggle_diagnostics',
					'redirect_to' => rawurlencode( $current ),
				),
				admin_url( 'admin-post.php' )
			),
			'assist_a11y_toggle_diagnostics'
		);
	}

	/**
	 * Admin bar (Toolbar) toggle on the front end.
	 *
	 * @param \WP_Admin_Bar $bar Admin bar.
	 * @return void
	 */
	public function admin_bar( $bar ) {
		if ( is_admin() || ! Options::get( 'diagnostics_enabled', true ) || ! Capabilities::current_user_can_use_diagnostics() ) {
			return;
		}

		$on = self::is_on_for_user( get_current_user_id() );

		$bar->add_node(
			array(
				'id'    => 'assist-a11y-diagnostics',
				'title' => $on ? __( 'Accessibility diagnostics: on', 'assist-accessibility' ) : __( 'Accessibility diagnostics: off', 'assist-accessibility' ),
				'href'  => self::toggle_url(),
				'meta'  => array(
					'title' => $on ? __( 'Turn off accessibility diagnostics', 'assist-accessibility' ) : __( 'Turn on accessibility diagnostics (only you will see them)', 'assist-accessibility' ),
				),
			)
		);
	}

	/**
	 * Enqueue the panel.
	 *
	 * @return void
	 */
	public function enqueue() {
		if ( ! self::is_active() ) {
			return;
		}

		wp_enqueue_style( 'assist-accessibility-diagnostics', ASSIST_ACCESSIBILITY_URL . 'assets/css/diagnostics.css', array(), ASSIST_ACCESSIBILITY_VERSION );
		wp_enqueue_script( 'assist-accessibility-contrast-core', ASSIST_ACCESSIBILITY_URL . 'assets/js/contrast-core.js', array(), ASSIST_ACCESSIBILITY_VERSION, true );
		wp_enqueue_script( 'assist-accessibility-diagnostics', ASSIST_ACCESSIBILITY_URL . 'assets/js/diagnostics.js', array( 'assist-accessibility-contrast-core' ), ASSIST_ACCESSIBILITY_VERSION, true );

		wp_localize_script(
			'assist-accessibility-diagnostics',
			'assistA11yDiagnostics',
			array(
				'checks'    => self::checks(),
				'toggleUrl' => self::toggle_url(),
				'i18n'      => array(
					'title'            => __( 'Accessibility diagnostics', 'assist-accessibility' ),
					'hide'             => __( 'Hide', 'assist-accessibility' ),
					'show'             => __( 'Show', 'assist-accessibility' ),
					'note'             => __( 'Automated checks of this rendered page. They find only some barriers, and some findings need human judgement. Only you can see this panel, and it switches itself off after 8 hours.', 'assist-accessibility' ),
					/* translators: 1: errors, 2: warnings, 3: notices. */
					'summary'          => __( 'Findings: %1$s errors, %2$s warnings, %3$s notices.', 'assist-accessibility' ),
					'rerun'            => __( 'Run checks again', 'assist-accessibility' ),
					'turnOff'          => __( 'Turn off diagnostics', 'assist-accessibility' ),
					'highlight'        => __( 'Highlight', 'assist-accessibility' ),
					'clear'            => __( 'Clear highlight', 'assist-accessibility' ),
					'highlighted'      => __( 'Element highlighted on the page.', 'assist-accessibility' ),
					/* translators: %s: number of checks. */
					'passed'           => __( 'No findings from %s checks', 'assist-accessibility' ),
					'error'            => __( 'Error', 'assist-accessibility' ),
					'warning'          => __( 'Warning', 'assist-accessibility' ),
					'notice'           => __( 'Notice', 'assist-accessibility' ),
					'noLang'           => __( 'The <html> element has no lang attribute.', 'assist-accessibility' ),
					'noTitle'          => __( 'The page has an empty <title>.', 'assist-accessibility' ),
					'zoomBlocked'      => __( 'The viewport meta tag prevents or limits zooming.', 'assist-accessibility' ),
					'noMain'           => __( 'No <main> element or role="main" landmark was found.', 'assist-accessibility' ),
					'imgNoAlt'         => __( 'Image has no alt attribute.', 'assist-accessibility' ),
					'linkNoName'       => __( 'Link has no accessible name.', 'assist-accessibility' ),
					'buttonNoName'     => __( 'Button has no accessible name.', 'assist-accessibility' ),
					'fieldNoLabel'     => __( 'Form field has no label.', 'assist-accessibility' ),
					'fieldPlaceholder' => __( 'Form field relies on placeholder text instead of a label.', 'assist-accessibility' ),
					'headingEmpty'     => __( 'Heading has no text.', 'assist-accessibility' ),
					/* translators: 1: previous level, 2: current level. */
					'headingSkip'      => __( 'Heading level jumps from %1$s to %2$s.', 'assist-accessibility' ),
					'noH1'             => __( 'The page has no level 1 heading.', 'assist-accessibility' ),
					/* translators: 1: id value, 2: number of elements. */
					'duplicateId'      => __( 'id "%1$s" is used by %2$s elements and is referenced by a label or ARIA attribute.', 'assist-accessibility' ),
					/* translators: %s: tabindex value. */
					'positiveTabindex' => __( 'Element has tabindex="%s".', 'assist-accessibility' ),
					'iframeNoTitle'    => __( 'Frame has no title.', 'assist-accessibility' ),
					'hiddenFocusable'  => __( 'Keyboard-focusable element is hidden from assistive technology (aria-hidden).', 'assist-accessibility' ),
					/* translators: 1: measured ratio, 2: required ratio. */
					'lowContrast'      => __( 'Text contrast %1$s is below the required %2$s.', 'assist-accessibility' ),
				),
			)
		);
	}
}
