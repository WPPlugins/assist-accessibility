<?php
/**
 * Dashboard: overview of automated results, coverage and manual review.
 *
 * @package AssistPress\AssistAccessibility
 */

namespace AssistPress\AssistAccessibility\Admin\Pages;

use AssistPress\AssistAccessibility\Admin\View;
use AssistPress\AssistAccessibility\Media\MediaAudit;
use AssistPress\AssistAccessibility\Reports\ReportsService;
use AssistPress\AssistAccessibility\Support\ManualReviewChecklist;
use AssistPress\AssistAccessibility\Support\Options;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Dashboard screen.
 */
final class DashboardPage extends AbstractPage {

	/**
	 * Slug.
	 *
	 * @return string
	 */
	public function slug() {
		return 'assist-accessibility';
	}

	/**
	 * Title.
	 *
	 * @return string
	 */
	public function title() {
		return __( 'Accessibility Dashboard', 'assist-accessibility' );
	}

	/**
	 * Menu title.
	 *
	 * @return string
	 */
	public function menu_title() {
		return __( 'Dashboard', 'assist-accessibility' );
	}

	/**
	 * Render.
	 *
	 * @return void
	 */
	protected function render_body() {
		$rules     = $this->plugin->rules();
		$top_rules = array();
		foreach ( $this->plugin->issues()->top_rules( 5 ) as $row ) {
			$rule        = $rules->get( $row->rule_id );
			$top_rules[] = array(
				'rule_id'       => $row->rule_id,
				'title'         => $rule ? $rule->get_title() : $row->rule_id,
				'severity'      => $rule ? $rule->get_severity() : '',
				'total'         => (int) $row->total,
				'content_items' => (int) $row->content_items,
			);
		}

		$enabled_fixes = array_filter( (array) Options::get( 'fixes', array() ) );

		View::template(
			'dashboard',
			array(
				'counts'        => $this->plugin->issues()->overview_counts(),
				'scanned'       => $this->plugin->issues()->count_scanned_content(),
				'in_scope'      => ReportsService::items_in_scope(),
				'last_scan'     => $this->plugin->batch()->last_summary(),
				'progress'      => $this->plugin->batch()->get_progress(),
				'review'        => $this->plugin->manual_review()->summary( ManualReviewChecklist::keys() ),
				'media'         => MediaAudit::counts(),
				'fixes_enabled' => count( $enabled_fixes ),
				'fixes_total'   => count( $this->plugin->fixes()->all() ),
				'top_rules'     => $top_rules,
				'statement_id'  => (int) Options::get( 'statement.page_id', 0 ),
			)
		);
	}
}
