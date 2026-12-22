<?php
/**
 * Aggregates report data from the repositories.
 *
 * @package AssistPress\AssistAccessibility
 */

namespace AssistPress\AssistAccessibility\Reports;

use AssistPress\AssistAccessibility\Media\MediaAudit;
use AssistPress\AssistAccessibility\Plugin;
use AssistPress\AssistAccessibility\Scanner\Engine\ScanScheduler;
use AssistPress\AssistAccessibility\Support\ManualReviewChecklist;
use AssistPress\AssistAccessibility\Support\Options;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Report data.
 */
final class ReportsService {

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
	 * Number of content items in the scan scope (uses core's cached
	 * wp_count_posts(), so it is cheap).
	 *
	 * @return int
	 */
	public static function items_in_scope() {
		$total = 0;
		foreach ( (array) Options::get( 'content_types', array() ) as $type ) {
			if ( ! post_type_exists( $type ) ) {
				continue;
			}
			$counts = wp_count_posts( $type );
			foreach ( ScanScheduler::statuses() as $status ) {
				$total += isset( $counts->$status ) ? (int) $counts->$status : 0;
			}
		}
		return $total;
	}

	/**
	 * Site-level summary.
	 *
	 * @return array
	 */
	public function site_summary() {
		$issues = $this->plugin->issues();
		$rules  = $this->plugin->rules();

		$by_type = array();
		foreach ( $issues->counts_by_content_type() as $row ) {
			$object    = get_post_type_object( $row->content_type );
			$by_type[] = array(
				'type'          => $row->content_type,
				'label'         => $object ? $object->labels->name : $row->content_type,
				'total'         => (int) $row->total,
				'content_items' => (int) $row->content_items,
			);
		}

		$top_rules = array();
		foreach ( $issues->top_rules( 10 ) as $row ) {
			$rule        = $rules->get( $row->rule_id );
			$top_rules[] = array(
				'rule_id'       => $row->rule_id,
				'title'         => $rule ? $rule->get_title() : $row->rule_id,
				'severity'      => $rule ? $rule->get_severity() : '',
				'wcag'          => $rule ? $rule->get_wcag_criterion() . ' (' . $rule->get_wcag_level() . ')' : '',
				'total'         => (int) $row->total,
				'content_items' => (int) $row->content_items,
			);
		}

		return array(
			'counts'    => $issues->overview_counts(),
			'scanned'   => $issues->count_scanned_content(),
			'in_scope'  => self::items_in_scope(),
			'by_type'   => $by_type,
			'top_rules' => $top_rules,
			'review'    => $this->plugin->manual_review()->summary( ManualReviewChecklist::keys() ),
			'media'     => MediaAudit::counts(),
			'last_scan' => $this->plugin->batch()->last_summary(),
		);
	}

	/**
	 * One page of per-content results.
	 *
	 * @param int $per_page Rows per page.
	 * @param int $paged    Page number.
	 * @return array items (with title/edit/view URLs), total.
	 */
	public function content_page( $per_page, $paged ) {
		$page  = $this->plugin->issues()->content_summary( $per_page, $paged );
		$items = array();

		$ids = array_map( 'intval', wp_list_pluck( $page['items'], 'content_id' ) );
		if ( $ids ) {
			_prime_post_caches( $ids, false, false );
		}

		foreach ( $page['items'] as $row ) {
			$post    = get_post( (int) $row->content_id );
			$title   = $post ? get_the_title( $post ) : '';
			$items[] = array(
				'content_id'    => (int) $row->content_id,
				'title'         => $post ? ( '' !== $title ? $title : __( '(no title)', 'assist-accessibility' ) ) : __( '(deleted content)', 'assist-accessibility' ),
				'type'          => $row->content_type,
				'edit_url'      => $post ? (string) get_edit_post_link( $post->ID, 'raw' ) : '',
				'errors'        => (int) $row->errors,
				'warnings'      => (int) $row->warnings,
				'notices'       => (int) $row->notices,
				'manual_review' => (int) $row->manual_review,
				'total'         => (int) $row->total,
				'last_detected' => $row->last_detected_at,
			);
		}

		return array(
			'items' => $items,
			'total' => (int) $page['total'],
		);
	}
}
