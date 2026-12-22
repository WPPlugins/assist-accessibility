<?php
/**
 * Help: how the plugin works, what results mean, hooks and privacy.
 *
 * @package AssistPress\AssistAccessibility
 */

namespace AssistPress\AssistAccessibility\Admin\Pages;

use AssistPress\AssistAccessibility\Admin\View;
use AssistPress\AssistAccessibility\Fixes\FixRegistry;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Help screen.
 */
final class HelpPage extends AbstractPage {

	/**
	 * Slug.
	 *
	 * @return string
	 */
	public function slug() {
		return 'assist-accessibility-help';
	}

	/**
	 * Title.
	 *
	 * @return string
	 */
	public function title() {
		return __( 'Help', 'assist-accessibility' );
	}

	/**
	 * Render.
	 *
	 * @return void
	 */
	protected function render_body() {
		View::template(
			'help',
			array(
				'rules'       => $this->plugin->rules()->all(),
				'fixes'       => $this->plugin->fixes()->all(),
				'risk_labels' => FixRegistry::risk_labels(),
				'reasons'     => View::dismissal_reason_labels(),
			)
		);
	}
}
