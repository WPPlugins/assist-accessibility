<?php
/**
 * Accessibility Fixes: individually toggleable front-end remediations.
 *
 * @package AssistPress\AssistAccessibility
 */

namespace AssistPress\AssistAccessibility\Admin\Pages;

use AssistPress\AssistAccessibility\Admin\View;
use AssistPress\AssistAccessibility\Fixes\FixRegistry;
use AssistPress\AssistAccessibility\Plugin;
use AssistPress\AssistAccessibility\Support\Options;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Fixes screen.
 */
final class FixesPage extends AbstractPage {

	/**
	 * Slug.
	 *
	 * @return string
	 */
	public function slug() {
		return 'assist-accessibility-fixes';
	}

	/**
	 * Title.
	 *
	 * @return string
	 */
	public function title() {
		return __( 'Accessibility Fixes', 'assist-accessibility' );
	}

	/**
	 * View data for the shared fixes form partial.
	 *
	 * @param Plugin $plugin Plugin container.
	 * @return array
	 */
	public static function form_view( Plugin $plugin ) {
		return array(
			'fixes'       => $plugin->fixes()->all(),
			'settings'    => Options::all(),
			'risk_labels' => FixRegistry::risk_labels(),
		);
	}

	/**
	 * Render.
	 *
	 * @return void
	 */
	protected function render_body() {
		echo '<p>' . esc_html__( 'Each fix addresses one common, well-understood barrier in theme or WordPress output. Every fix can be switched on or off on its own, and disabled fixes run no code at all.', 'assist-accessibility' ) . '</p>';
		echo '<p class="assist-a11y-note">' . esc_html__( 'Fixes are a safety net, not a substitute for accessible themes and content. They cannot make a site conform to WCAG on their own; fixing the source is always better, and the scanner keeps reporting source problems either way.', 'assist-accessibility' ) . '</p>';
		echo '<ul class="assist-a11y-legend">';
		echo '<li><span class="assist-a11y-risk assist-a11y-risk--safe">' . esc_html__( 'Safe', 'assist-accessibility' ) . '</span> ' . esc_html__( 'Adds missing attributes or hidden text only; no visible or behavioural change.', 'assist-accessibility' ) . '</li>';
		echo '<li><span class="assist-a11y-risk assist-a11y-risk--caution">' . esc_html__( 'Caution', 'assist-accessibility' ) . '</span> ' . esc_html__( 'Changes appearance or keyboard behaviour; check your site after enabling.', 'assist-accessibility' ) . '</li>';
		echo '<li><span class="assist-a11y-risk assist-a11y-risk--advanced">' . esc_html__( 'Advanced', 'assist-accessibility' ) . '</span> ' . esc_html__( 'Rewrites page output; may interact with caching or optimisation plugins.', 'assist-accessibility' ) . '</li>';
		echo '</ul>';

		View::template( 'fixes-form', self::form_view( $this->plugin ) );
	}
}
