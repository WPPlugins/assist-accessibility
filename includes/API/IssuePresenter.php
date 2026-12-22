<?php
/**
 * Shapes stored issues for JSON responses (REST, AJAX, editor UIs).
 *
 * The element_html field is returned raw: it is a snippet of the scanned markup,
 * and every client in this plugin renders it as text, never as HTML.
 *
 * @package AssistPress\AssistAccessibility
 */

namespace AssistPress\AssistAccessibility\API;

use AssistPress\AssistAccessibility\Admin\View;
use AssistPress\AssistAccessibility\Database\IssuesRepository;
use AssistPress\AssistAccessibility\Plugin;
use AssistPress\AssistAccessibility\Scanner\Engine\RuleRegistry;
use AssistPress\AssistAccessibility\Scanner\Rules\Severity;
use AssistPress\AssistAccessibility\Support\Capabilities;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Issue presenter.
 */
final class IssuePresenter {

	/**
	 * One issue row as an array.
	 *
	 * @param object       $row   Issue row.
	 * @param RuleRegistry $rules Rules.
	 * @return array
	 */
	public static function issue( $row, RuleRegistry $rules ) {
		$rule   = $rules->get( $row->rule_id );
		$labels = Severity::labels();

		return array(
			'id'                => (int) $row->id,
			'content_id'        => (int) $row->content_id,
			'rule_id'           => (string) $row->rule_id,
			'rule_title'        => $rule ? $rule->get_title() : (string) $row->rule_id,
			'severity'          => (string) $row->severity,
			'severity_label'    => isset( $labels[ $row->severity ] ) ? $labels[ $row->severity ] : (string) $row->severity,
			'message'           => (string) $row->message,
			'element_html'      => (string) $row->element_html,
			'selector'          => (string) $row->selector,
			'status'            => (string) $row->status,
			'wcag'              => $rule ? $rule->get_wcag_criterion() : '',
			'wcag_level'        => $rule ? $rule->get_wcag_level() : '',
			'remediation'       => $rule ? $rule->get_remediation() : '',
			'documentation_url' => $rule ? $rule->get_documentation_url() : '',
			'dismissal_reason'  => (string) $row->dismissal_reason,
			'dismissal_note'    => (string) $row->dismissal_note,
			'first_detected'    => self::iso( $row->first_detected_at ),
			'last_detected'     => self::iso( $row->last_detected_at ),
			'detail_url'        => Capabilities::current_user_can_manage() ? View::page_url( 'assist-accessibility-issues', array( 'issue' => (int) $row->id ) ) : '',
		);
	}

	/**
	 * Issues and last-scan summary for one content item.
	 *
	 * @param Plugin $plugin  Plugin container.
	 * @param int    $post_id Post ID.
	 * @param string $status  open|dismissed|resolved|all.
	 * @return array
	 */
	public static function post_payload( Plugin $plugin, $post_id, $status = 'open' ) {
		$meta   = get_post_meta( (int) $post_id, IssuesRepository::META_LAST_SCAN, true );
		$result = $plugin->issues()->query(
			array(
				'content_id' => (int) $post_id,
				'status'     => 'all' === $status ? '' : $status,
				'orderby'    => 'severity',
				'order'      => 'ASC',
				'per_page'   => 500,
				'paged'      => 1,
			)
		);

		$issues = array();
		foreach ( $result['items'] as $row ) {
			$issues[] = self::issue( $row, $plugin->rules() );
		}

		return array(
			'post_id'   => (int) $post_id,
			'last_scan' => is_array( $meta ) ? array(
				'timestamp' => isset( $meta['timestamp'] ) ? (int) $meta['timestamp'] : 0,
				'counts'    => isset( $meta['counts'] ) ? array_map( 'intval', (array) $meta['counts'] ) : array(),
			) : null,
			'total'     => (int) $result['total'],
			'issues'    => $issues,
		);
	}

	/**
	 * GMT MySQL datetime to ISO 8601.
	 *
	 * @param string|null $gmt GMT datetime.
	 * @return string
	 */
	private static function iso( $gmt ) {
		if ( empty( $gmt ) || '0000-00-00 00:00:00' === $gmt ) {
			return '';
		}
		$time = strtotime( $gmt . ' UTC' );
		return false === $time ? '' : gmdate( 'c', $time );
	}
}
