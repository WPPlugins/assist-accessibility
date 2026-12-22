<?php
/**
 * All read/write access to the assist_a11y_issues table lives here.
 *
 * Centralizing the SQL in one repository (rather than scattering $wpdb
 * calls through admin pages) keeps every query prepared and reviewable
 * in one place. All timestamps are stored in GMT.
 *
 * @package AssistPress\AssistAccessibility
 */

namespace AssistPress\AssistAccessibility\Database;

use AssistPress\AssistAccessibility\Scanner\Rules\Severity;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Every query targets the plugin's own custom table; results change on every scan, so they are read fresh.

/**
 * Repository for detected accessibility issues.
 */
final class IssuesRepository {

	const META_LAST_SCAN = '_assist_a11y_last_scan';

	/**
	 * Allowed dismissal reasons.
	 *
	 * @return string[]
	 */
	public static function dismissal_reasons() {
		return array( 'false_positive', 'remediated', 'confirmed_accessible', 'not_applicable' );
	}

	/**
	 * Reconcile the issues found in a fresh scan against what is already
	 * stored for this content item, for the set of rules that were
	 * actually evaluated. See IssueReconciler for the transition table.
	 *
	 * @param int    $content_id         Post/attachment ID that was scanned.
	 * @param string $content_type       'post', 'page', a custom post type, etc.
	 * @param array  $found_issues       List of assoc arrays: rule_id, severity,
	 *                                   message, element_html, selector,
	 *                                   context (array), fingerprint.
	 * @param array  $evaluated_rule_ids Rule IDs that ran in this scan; only
	 *                                   rows for these rules can be resolved.
	 * @return array{inserted:int,reopened:int,resolved:int,unchanged:int,inserted_fingerprints:string[]}
	 */
	public function sync_content_issues( $content_id, $content_type, array $found_issues, array $evaluated_rule_ids ) {
		global $wpdb;

		$table  = Installer::issues_table();
		$now    = current_time( 'mysql', true );
		$result = array(
			'inserted'              => 0,
			'reopened'              => 0,
			'resolved'              => 0,
			'unchanged'             => 0,
			'inserted_fingerprints' => array(),
		);

		$content_id         = (int) $content_id;
		$evaluated_rule_ids = array_values( array_unique( array_map( 'strval', $evaluated_rule_ids ) ) );

		if ( empty( $evaluated_rule_ids ) ) {
			$this->write_last_scan_meta( $content_id );
			return $result;
		}

		$existing_rows = $wpdb->get_results(
			$wpdb->prepare(
				'SELECT id, fingerprint, status, dismissal_reason, severity, message, element_html, selector FROM %i WHERE content_id = %d AND rule_id IN (' . implode( ',', array_fill( 0, count( $evaluated_rule_ids ), '%s' ) ) . ')',
				array_merge( array( $table, $content_id ), $evaluated_rule_ids )
			),
			ARRAY_A
		);

		$plan = IssueReconciler::plan( is_array( $existing_rows ) ? $existing_rows : array(), $found_issues );

		foreach ( $plan['insert'] as $issue ) {
			$inserted = $wpdb->insert(
				$table,
				array(
					'rule_id'           => $issue['rule_id'],
					'content_id'        => $content_id,
					'content_type'      => $content_type,
					'severity'          => $issue['severity'],
					'message'           => $issue['message'],
					'element_html'      => $issue['element_html'],
					'selector'          => $issue['selector'],
					'context'           => wp_json_encode( $issue['context'] ),
					'fingerprint'       => $issue['fingerprint'],
					'status'            => 'open',
					'first_detected_at' => $now,
					'last_detected_at'  => $now,
				),
				array( '%s', '%d', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s' )
			);
			if ( $inserted ) {
				++$result['inserted'];
				$result['inserted_fingerprints'][] = $issue['fingerprint'];
			}
		}

		foreach ( $plan['reopen'] as $item ) {
			$wpdb->update(
				$table,
				array(
					'status'           => 'open',
					'severity'         => $item['issue']['severity'],
					'dismissal_reason' => null,
					'dismissal_note'   => null,
					'dismissed_by'     => null,
					'dismissed_at'     => null,
					'resolved_at'      => null,
					'last_detected_at' => $now,
					'message'          => $item['issue']['message'],
					'element_html'     => $item['issue']['element_html'],
					'selector'         => $item['issue']['selector'],
					'context'          => wp_json_encode( $item['issue']['context'] ),
				),
				array( 'id' => $item['id'] ),
				array( '%s', '%s', '%s', '%s', '%d', '%s', '%s', '%s', '%s', '%s', '%s', '%s' ),
				array( '%d' )
			);
			++$result['reopened'];
		}

		foreach ( $plan['refresh'] as $item ) {
			$wpdb->update(
				$table,
				array(
					'severity'         => $item['issue']['severity'],
					'last_detected_at' => $now,
					'message'          => $item['issue']['message'],
					'element_html'     => $item['issue']['element_html'],
					'selector'         => $item['issue']['selector'],
					'context'          => wp_json_encode( $item['issue']['context'] ),
				),
				array( 'id' => $item['id'] ),
				array( '%s', '%s', '%s', '%s', '%s', '%s' ),
				array( '%d' )
			);
			++$result['unchanged'];
		}

		// Same values for every row: one query per 500 IDs instead of one per issue.
		foreach ( array_chunk( array_map( 'intval', $plan['touch'] ), 500 ) as $chunk ) {
			$in = implode( ',', array_fill( 0, count( $chunk ), '%d' ) );
			// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber -- $in holds only %d placeholders; replacements passed as one array.
			$wpdb->query( $wpdb->prepare( "UPDATE %i SET last_detected_at = %s WHERE id IN ($in)", array_merge( array( $table, $now ), $chunk ) ) );
			$result['unchanged'] += count( $chunk );
		}

		foreach ( array_chunk( array_map( 'intval', $plan['resolve'] ), 500 ) as $chunk ) {
			$in = implode( ',', array_fill( 0, count( $chunk ), '%d' ) );
			// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber -- $in holds only %d placeholders; replacements passed as one array.
			$wpdb->query( $wpdb->prepare( "UPDATE %i SET status = 'resolved', resolved_at = %s WHERE id IN ($in)", array_merge( array( $table, $now ), $chunk ) ) );
			$result['resolved'] += count( $chunk );
		}

		$this->write_last_scan_meta( $content_id );

		return $result;
	}

	/**
	 * Query issues with list-table style filters.
	 *
	 * @param array $args {
	 *     Optional. Query arguments.
	 *
	 *     @type string $severity     error|warning|notice|manual_review or ''.
	 *     @type string $rule_id      Specific rule ID or ''.
	 *     @type string $content_type Post type or ''.
	 *     @type int    $content_id   Specific content item, or 0.
	 *     @type string $status       open|resolved|dismissed or '' for all.
	 *     @type string $search       Free-text search against message and content title.
	 *     @type string $orderby      Column to sort by.
	 *     @type string $order        ASC|DESC.
	 *     @type int    $per_page     Rows per page.
	 *     @type int    $paged        1-based page number.
	 * }
	 * @return array{items:array,total:int}
	 */
	public function query( array $args = array() ) {
		global $wpdb;

		$args = array_merge(
			array(
				'severity'     => '',
				'rule_id'      => '',
				'content_type' => '',
				'content_id'   => 0,
				'status'       => 'open',
				'search'       => '',
				'orderby'      => 'last_detected_at',
				'order'        => 'DESC',
				'per_page'     => 20,
				'paged'        => 1,
			),
			$args
		);

		list( $where_sql, $params ) = $this->build_where( $args );

		$order = 'ASC' === strtoupper( (string) $args['order'] ) ? 'ASC' : 'DESC';
		switch ( $args['orderby'] ) {
			case 'severity':
				// Rank by impact rather than alphabetically.
				$order_sql = "FIELD(severity, 'error', 'warning', 'notice', 'manual_review') {$order}, id DESC";
				break;
			case 'first_detected_at':
			case 'rule_id':
			case 'content_id':
				$order_sql = "{$args['orderby']} {$order}, id DESC";
				break;
			default:
				$order_sql = "last_detected_at {$order}, id DESC";
		}

		$per_page = max( 1, min( 500, (int) $args['per_page'] ) );
		$offset   = max( 0, ( max( 1, (int) $args['paged'] ) - 1 ) * $per_page );

		$table = Installer::issues_table();

		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber, PluginCheck.Security.DirectDB.UnescapedDBParameter -- $where_sql contains only %-placeholders built by build_where(); $order_sql is assembled from allow-listed tokens above; replacements are passed as one merged array.
		$total = (int) $wpdb->get_var(
			$wpdb->prepare( "SELECT COUNT(*) FROM %i WHERE {$where_sql}", array_merge( array( $table ), $params ) )
		);

		$items = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM %i WHERE {$where_sql} ORDER BY {$order_sql} LIMIT %d OFFSET %d",
				array_merge( array( $table ), $params, array( $per_page, $offset ) )
			)
		);
		// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber, PluginCheck.Security.DirectDB.UnescapedDBParameter

		return array(
			'items' => $items ? $items : array(),
			'total' => $total,
		);
	}

	/**
	 * Issue counts per status for the same filters (list-table views).
	 *
	 * @param array $args Same filters as query(); status is ignored.
	 * @return array<string,int> open/dismissed/resolved/all counts.
	 */
	public function count_by_status( array $args = array() ) {
		global $wpdb;

		$args = array_merge(
			array(
				'severity'     => '',
				'rule_id'      => '',
				'content_type' => '',
				'content_id'   => 0,
				'search'       => '',
			),
			$args
		);

		$args['status'] = '';

		list( $where_sql, $params ) = $this->build_where( $args );

		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- $where_sql holds only placeholders built by build_where().
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT status, COUNT(*) AS total FROM %i WHERE {$where_sql} GROUP BY status", array_merge( array( Installer::issues_table() ), $params ) ) );
		// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter

		$counts = array(
			'open'      => 0,
			'dismissed' => 0,
			'resolved'  => 0,
			'all'       => 0,
		);
		foreach ( (array) $rows as $row ) {
			if ( isset( $counts[ $row->status ] ) ) {
				$counts[ $row->status ] = (int) $row->total;
			}
			$counts['all'] += (int) $row->total;
		}

		return $counts;
	}

	/**
	 * Build a prepared-placeholder WHERE clause from query() arguments.
	 *
	 * @param array $args Arguments.
	 * @return array{0:string,1:array} SQL fragment and its parameters.
	 */
	private function build_where( array $args ) {
		global $wpdb;

		$where  = array( '1=1' );
		$params = array();

		if ( '' !== (string) $args['severity'] && in_array( $args['severity'], Severity::all(), true ) ) {
			$where[]  = 'severity = %s';
			$params[] = $args['severity'];
		}
		if ( '' !== (string) $args['rule_id'] ) {
			$where[]  = 'rule_id = %s';
			$params[] = (string) $args['rule_id'];
		}
		if ( '' !== (string) $args['content_type'] ) {
			$where[]  = 'content_type = %s';
			$params[] = (string) $args['content_type'];
		}
		if ( (int) $args['content_id'] > 0 ) {
			$where[]  = 'content_id = %d';
			$params[] = (int) $args['content_id'];
		}
		if ( in_array( $args['status'], array( 'open', 'resolved', 'dismissed' ), true ) ) {
			$where[]  = 'status = %s';
			$params[] = $args['status'];
		}
		if ( '' !== (string) $args['search'] ) {
			$like     = '%' . $wpdb->esc_like( (string) $args['search'] ) . '%';
			$where[]  = '( message LIKE %s OR element_html LIKE %s OR content_id IN ( SELECT ID FROM %i WHERE post_title LIKE %s ) )';
			$params[] = $like;
			$params[] = $like;
			$params[] = $wpdb->posts;
			$params[] = $like;
		}

		return array( implode( ' AND ', $where ), $params );
	}

	/**
	 * Get one issue row.
	 *
	 * @param int $id Row ID.
	 * @return object|null
	 */
	public function get( $id ) {
		global $wpdb;
		return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM %i WHERE id = %d', Installer::issues_table(), (int) $id ) );
	}

	/**
	 * Dismiss an issue with a reason and optional note.
	 *
	 * @param int    $id      Row ID.
	 * @param string $reason  One of dismissal_reasons().
	 * @param string $note    Optional free-text note.
	 * @param int    $user_id Acting user ID.
	 * @return bool
	 */
	public function dismiss( $id, $reason, $note, $user_id ) {
		global $wpdb;

		if ( ! in_array( $reason, self::dismissal_reasons(), true ) ) {
			return false;
		}

		$updated = $wpdb->update(
			Installer::issues_table(),
			array(
				'status'           => 'dismissed',
				'dismissal_reason' => $reason,
				'dismissal_note'   => (string) $note,
				'dismissed_by'     => (int) $user_id,
				'dismissed_at'     => current_time( 'mysql', true ),
			),
			array( 'id' => (int) $id ),
			array( '%s', '%s', '%s', '%d', '%s' ),
			array( '%d' )
		);

		if ( 0 === $updated ) {
			// Nothing changed: already dismissed the same way (idempotent).
			$current = $this->get( $id );
			return $current && 'dismissed' === $current->status && $reason === $current->dismissal_reason;
		}

		if ( $updated ) {
			$this->refresh_meta_for_issue( $id );

			/**
			 * Fires after an issue is dismissed (any screen, REST or AJAX).
			 *
			 * @param int    $id      Issue ID.
			 * @param string $reason  Dismissal reason.
			 * @param string $note    Note.
			 * @param int    $user_id Acting user.
			 */
			do_action( 'assist_accessibility_issue_dismissed', (int) $id, $reason, (string) $note, (int) $user_id );
		}

		return (bool) $updated;
	}

	/**
	 * Reopen a previously dismissed or resolved issue.
	 *
	 * @param int $id Row ID.
	 * @return bool
	 */
	public function reopen( $id ) {
		global $wpdb;

		$updated = $wpdb->update(
			Installer::issues_table(),
			array(
				'status'           => 'open',
				'dismissal_reason' => null,
				'dismissal_note'   => null,
				'dismissed_by'     => null,
				'dismissed_at'     => null,
				'resolved_at'      => null,
			),
			array( 'id' => (int) $id ),
			array( '%s', '%s', '%s', '%d', '%s', '%s' ),
			array( '%d' )
		);

		if ( 0 === $updated ) {
			// Nothing changed: the issue is already open (idempotent).
			$current = $this->get( $id );
			return $current && 'open' === $current->status;
		}

		if ( $updated ) {
			$this->refresh_meta_for_issue( $id );

			/**
			 * Fires after an issue is manually reopened.
			 *
			 * @param int $id Issue ID.
			 */
			do_action( 'assist_accessibility_issue_reopened', (int) $id );
		}

		return (bool) $updated;
	}

	/**
	 * Aggregate counts for the dashboard/reports overview.
	 *
	 * @return array<string,int>
	 */
	public function overview_counts() {
		global $wpdb;

		$rows = $wpdb->get_results(
			$wpdb->prepare( 'SELECT status, severity, COUNT(*) AS total FROM %i GROUP BY status, severity', Installer::issues_table() )
		);

		$counts = array(
			'error'         => 0,
			'warning'       => 0,
			'notice'        => 0,
			'manual_review' => 0,
			'dismissed'     => 0,
			'resolved'      => 0,
			'open_total'    => 0,
		);

		foreach ( (array) $rows as $row ) {
			if ( 'dismissed' === $row->status ) {
				$counts['dismissed'] += (int) $row->total;
			} elseif ( 'resolved' === $row->status ) {
				$counts['resolved'] += (int) $row->total;
			} elseif ( 'open' === $row->status && isset( $counts[ $row->severity ] ) ) {
				$counts[ $row->severity ] += (int) $row->total;
				$counts['open_total']     += (int) $row->total;
			}
		}

		return $counts;
	}

	/**
	 * Open-issue severity breakdown for a single content item.
	 *
	 * @param int $content_id Post ID.
	 * @return array<string,int>
	 */
	public function severity_counts_for_content( $content_id ) {
		global $wpdb;

		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT severity, COUNT(*) AS total FROM %i WHERE content_id = %d AND status = 'open' GROUP BY severity",
				Installer::issues_table(),
				(int) $content_id
			)
		);

		$counts = array_fill_keys( Severity::all(), 0 );
		foreach ( (array) $rows as $row ) {
			if ( isset( $counts[ $row->severity ] ) ) {
				$counts[ $row->severity ] = (int) $row->total;
			}
		}

		return $counts;
	}

	/**
	 * Rules producing the most open issues.
	 *
	 * @param int $limit Max rows.
	 * @return array
	 */
	public function top_rules( $limit = 10 ) {
		global $wpdb;

		return (array) $wpdb->get_results(
			$wpdb->prepare(
				"SELECT rule_id, COUNT(*) AS total, COUNT(DISTINCT content_id) AS content_items FROM %i WHERE status = 'open' GROUP BY rule_id ORDER BY total DESC LIMIT %d",
				Installer::issues_table(),
				max( 1, (int) $limit )
			)
		);
	}

	/**
	 * Open issue counts grouped by content type.
	 *
	 * @return array
	 */
	public function counts_by_content_type() {
		global $wpdb;

		return (array) $wpdb->get_results(
			$wpdb->prepare(
				"SELECT content_type, COUNT(*) AS total, COUNT(DISTINCT content_id) AS content_items FROM %i WHERE status = 'open' GROUP BY content_type ORDER BY total DESC",
				Installer::issues_table()
			)
		);
	}

	/**
	 * Per-content-item open issue counts, most errors first.
	 *
	 * @param int $per_page Rows per page.
	 * @param int $paged    1-based page.
	 * @return array{items:array,total:int}
	 */
	public function content_summary( $per_page = 20, $paged = 1 ) {
		global $wpdb;

		$table    = Installer::issues_table();
		$per_page = max( 1, min( 1000, (int) $per_page ) );
		$offset   = max( 0, ( max( 1, (int) $paged ) - 1 ) * $per_page );

		$total = (int) $wpdb->get_var(
			$wpdb->prepare( "SELECT COUNT(DISTINCT content_id) FROM %i WHERE status = 'open'", $table )
		);

		$items = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT content_id, content_type,
					SUM( severity = 'error' ) AS errors,
					SUM( severity = 'warning' ) AS warnings,
					SUM( severity = 'notice' ) AS notices,
					SUM( severity = 'manual_review' ) AS manual_review,
					COUNT(*) AS total,
					MAX( last_detected_at ) AS last_detected_at
				FROM %i
				WHERE status = 'open'
				GROUP BY content_id, content_type
				ORDER BY errors DESC, warnings DESC, total DESC, content_id ASC
				LIMIT %d OFFSET %d",
				$table,
				$per_page,
				$offset
			)
		);

		return array(
			'items' => $items ? $items : array(),
			'total' => $total,
		);
	}

	/**
	 * Number of content items that have been scanned at least once.
	 *
	 * @return int
	 */
	public function count_scanned_content() {
		global $wpdb;

		return (int) $wpdb->get_var(
			$wpdb->prepare( 'SELECT COUNT(DISTINCT post_id) FROM %i WHERE meta_key = %s', $wpdb->postmeta, self::META_LAST_SCAN )
		);
	}

	/**
	 * Delete resolved rows older than the retention window.
	 *
	 * Only resolved rows are pruned. Open rows are real, current barriers,
	 * and dismissed rows record a human decision -- deleting them would make
	 * a dismissed issue reappear as brand new on the next scan.
	 *
	 * @param int $days Retention window in days; 0 disables pruning.
	 * @return int Rows deleted.
	 */
	public function prune( $days ) {
		global $wpdb;

		$days = (int) $days;
		if ( $days <= 0 ) {
			return 0;
		}

		$cutoff = gmdate( 'Y-m-d H:i:s', time() - ( $days * DAY_IN_SECONDS ) );

		return (int) $wpdb->query(
			$wpdb->prepare(
				"DELETE FROM %i WHERE status = 'resolved' AND resolved_at IS NOT NULL AND resolved_at < %s",
				Installer::issues_table(),
				$cutoff
			)
		);
	}

	/**
	 * Delete the stored issues of one content item.
	 *
	 * @param int  $content_id     Post ID.
	 * @param bool $keep_dismissed Keep dismissed issues, so review decisions
	 *                             survive a trash/restore cycle.
	 * @return void
	 */
	public function delete_for_content( $content_id, $keep_dismissed = false ) {
		global $wpdb;

		if ( ! $keep_dismissed ) {
			$wpdb->delete( Installer::issues_table(), array( 'content_id' => (int) $content_id ), array( '%d' ) );
			return;
		}

		$wpdb->query(
			$wpdb->prepare(
				"DELETE FROM %i WHERE content_id = %d AND status <> 'dismissed'",
				Installer::issues_table(),
				(int) $content_id
			)
		);
	}

	/**
	 * Delete every stored issue and per-post scan summary (Settings >
	 * Advanced > reset). Manual review answers are not touched.
	 *
	 * @return void
	 */
	public function delete_all() {
		global $wpdb;
		$wpdb->query( $wpdb->prepare( 'DELETE FROM %i', Installer::issues_table() ) );
		delete_post_meta_by_key( self::META_LAST_SCAN );
	}

	/**
	 * Cache the latest per-item summary in post meta, for list columns and
	 * the editor panels (avoids a table query per row).
	 *
	 * @param int $content_id Post ID.
	 * @return void
	 */
	private function write_last_scan_meta( $content_id ) {
		update_post_meta(
			$content_id,
			self::META_LAST_SCAN,
			array(
				'timestamp' => time(),
				'counts'    => $this->severity_counts_for_content( $content_id ),
			)
		);
	}

	/**
	 * Keep the cached post-meta counts accurate after a dismiss/reopen.
	 *
	 * @param int $issue_id Issue row ID.
	 * @return void
	 */
	private function refresh_meta_for_issue( $issue_id ) {
		$row = $this->get( $issue_id );
		if ( ! $row ) {
			return;
		}

		$meta = get_post_meta( (int) $row->content_id, self::META_LAST_SCAN, true );
		if ( is_array( $meta ) ) {
			$meta['counts'] = $this->severity_counts_for_content( (int) $row->content_id );
			update_post_meta( (int) $row->content_id, self::META_LAST_SCAN, $meta );
		}
	}
}
