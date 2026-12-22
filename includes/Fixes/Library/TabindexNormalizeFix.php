<?php
/**
 * Neutralizes positive tabindex values on the front end.
 *
 * @package AssistPress\AssistAccessibility
 */

namespace AssistPress\AssistAccessibility\Fixes\Library;

use AssistPress\AssistAccessibility\Fixes\AbstractFix;
use AssistPress\AssistAccessibility\Fixes\FrontendAssets;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Fix: tabindex_normalize (WCAG 2.4.3 Focus Order).
 */
final class TabindexNormalizeFix extends AbstractFix {

	/**
	 * Register fix metadata.
	 */
	public function __construct() {
		parent::__construct(
			array(
				'id'                 => 'tabindex_normalize',
				'title'              => __( 'Remove positive tabindex', 'assist-accessibility' ),
				'description'        => __( 'Changes any tabindex greater than 0 to 0 in the browser, so the keyboard tab order follows the page\'s reading order again.', 'assist-accessibility' ),
				'details'            => __( 'Runs a small script after the page loads and on content added later. Elements stay keyboard-focusable; only their position in the tab sequence changes. Marked Caution because a site may rely on a custom tab order on purpose. The real fix is to remove positive tabindex from the markup: the scanner reports each instance under "Positive tabindex value".', 'assist-accessibility' ),
				'risk_level'         => self::RISK_CAUTION,
				'enabled_by_default' => false,
			)
		);
	}

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function boot() {
		FrontendAssets::require_feature( 'tabindex', true );
	}
}
