<?php
/**
 * Plugin Name:       Assist Accessibility
 * Plugin URI:        https://assistpress.com/assist-accessibility/
 * Description:       Accessibility testing and remediation toolkit: WCAG 2.2-referenced content checks, media alt-text review, a manual review checklist, a contrast checker, optional front-end fixes and an accessibility statement generator. Automated checks find only some barriers.
 * Version:           0.1
 * Requires at least: 6.2
 * Requires PHP:      7.4
 * Author:            AssistPress
 * Author URI:        https://assistpress.com/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       assist-accessibility
 * Domain Path:       /languages
 *
 * @package AssistPress\AssistAccessibility
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'ASSIST_ACCESSIBILITY_VERSION', '0.1' );
define( 'ASSIST_ACCESSIBILITY_DB_VERSION', '0.1' );
define( 'ASSIST_ACCESSIBILITY_FILE', __FILE__ );
define( 'ASSIST_ACCESSIBILITY_PATH', plugin_dir_path( __FILE__ ) );
define( 'ASSIST_ACCESSIBILITY_URL', plugin_dir_url( __FILE__ ) );
define( 'ASSIST_ACCESSIBILITY_BASENAME', plugin_basename( __FILE__ ) );
define( 'ASSIST_ACCESSIBILITY_MIN_PHP', '7.4' );
define( 'ASSIST_ACCESSIBILITY_MIN_WP', '6.2' );

if ( version_compare( PHP_VERSION, ASSIST_ACCESSIBILITY_MIN_PHP, '<' ) || version_compare( get_bloginfo( 'version' ), ASSIST_ACCESSIBILITY_MIN_WP, '<' ) ) {
	add_action(
		'admin_notices',
		static function () {
			printf(
				'<div class="notice notice-error"><p>%s</p></div>',
				esc_html(
					sprintf(
						/* translators: 1: required PHP version, 2: required WordPress version. */
						__( 'Assist Accessibility requires PHP %1$s and WordPress %2$s or newer. The plugin is not running.', 'assist-accessibility' ),
						ASSIST_ACCESSIBILITY_MIN_PHP,
						ASSIST_ACCESSIBILITY_MIN_WP
					)
				)
			);
		}
	);
	return;
}

require_once ASSIST_ACCESSIBILITY_PATH . 'includes/Support/Autoloader.php';
\AssistPress\AssistAccessibility\Support\Autoloader::register( ASSIST_ACCESSIBILITY_PATH . 'includes' );

register_activation_hook( __FILE__, array( \AssistPress\AssistAccessibility\Plugin::class, 'activate' ) );
register_deactivation_hook( __FILE__, array( \AssistPress\AssistAccessibility\Plugin::class, 'deactivate' ) );

add_action(
	'plugins_loaded',
	static function () {
		\AssistPress\AssistAccessibility\Plugin::instance()->boot();
	}
);
