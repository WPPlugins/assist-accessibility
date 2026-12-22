<?php
/**
 * Manual Review: checklist for what automated checks cannot verify.
 *
 * @package AssistPress\AssistAccessibility
 */

namespace AssistPress\AssistAccessibility\Admin\Pages;

use AssistPress\AssistAccessibility\Admin\View;
use AssistPress\AssistAccessibility\Support\ManualReviewChecklist;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Manual review screen.
 */
final class ManualReviewPage extends AbstractPage {

	/**
	 * Slug.
	 *
	 * @return string
	 */
	public function slug() {
		return 'assist-accessibility-manual-review';
	}

	/**
	 * Title.
	 *
	 * @return string
	 */
	public function title() {
		return __( 'Manual Review', 'assist-accessibility' );
	}

	/**
	 * Render.
	 *
	 * @return void
	 */
	protected function render_body() {
		$stored = $this->plugin->manual_review()->all();
		$users  = array();

		foreach ( $stored as $row ) {
			if ( $row->updated_by && ! isset( $users[ $row->updated_by ] ) ) {
				$user                      = get_userdata( (int) $row->updated_by );
				$users[ $row->updated_by ] = $user ? $user->display_name : '';
			}
		}

		View::template(
			'manual-review',
			array(
				'categories' => ManualReviewChecklist::categories(),
				'items'      => ManualReviewChecklist::items(),
				'stored'     => $stored,
				'users'      => $users,
				'summary'    => $this->plugin->manual_review()->summary( ManualReviewChecklist::keys() ),
			)
		);
	}
}
