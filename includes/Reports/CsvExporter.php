<?php
/**
 * CSV export of issues and per-content summaries.
 *
 * @package AssistPress\AssistAccessibility
 */

namespace AssistPress\AssistAccessibility\Reports;

use AssistPress\AssistAccessibility\Database\IssuesRepository;
use AssistPress\AssistAccessibility\Scanner\Engine\RuleRegistry;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Streams CSV files. Every cell is protected against spreadsheet formula
 * injection, because issue messages and snippets come from post content.
 */
final class CsvExporter {

	const PAGE_SIZE = 500;

	/**
	 * Neutralize values a spreadsheet would evaluate as a formula.
	 *
	 * @param mixed $value Cell value.
	 * @return string
	 */
	public static function escape_cell( $value ) {
		$value = (string) $value;
		if ( '' !== $value && in_array( $value[0], array( '=', '+', '-', '@', "\t", "\r" ), true ) ) {
			$value = "'" . $value;
		}
		return $value;
	}

	/**
	 * Encode one row as a CSV line.
	 *
	 * @param array $cells Cells.
	 * @return string
	 */
	public static function line( array $cells ) {
		$out = array();
		foreach ( $cells as $cell ) {
			// RFC 4180: every cell quoted, embedded quotes doubled. There is no
			// backslash escape character, so a value such as \" cannot close the
			// quoted cell early and start a new (unneutralised) cell.
			$out[] = '"' . str_replace( '"', '""', self::escape_cell( $cell ) ) . '"';
		}
		return implode( ',', $out ) . "\n";
	}

	/**
	 * Column headings for the issues export.
	 *
	 * @return string[]
	 */
	public static function issue_headers() {
		return array(
			__( 'Issue ID', 'assist-accessibility' ),
			__( 'Status', 'assist-accessibility' ),
			__( 'Severity', 'assist-accessibility' ),
			__( 'Rule ID', 'assist-accessibility' ),
			__( 'Rule', 'assist-accessibility' ),
			__( 'WCAG criterion', 'assist-accessibility' ),
			__( 'WCAG level', 'assist-accessibility' ),
			__( 'Message', 'assist-accessibility' ),
			__( 'Content ID', 'assist-accessibility' ),
			__( 'Content title', 'assist-accessibility' ),
			__( 'Content type', 'assist-accessibility' ),
			__( 'URL', 'assist-accessibility' ),
			__( 'Element', 'assist-accessibility' ),
			__( 'First detected (UTC)', 'assist-accessibility' ),
			__( 'Last detected (UTC)', 'assist-accessibility' ),
			__( 'Resolved (UTC)', 'assist-accessibility' ),
			__( 'Dismissal reason', 'assist-accessibility' ),
			__( 'Dismissal note', 'assist-accessibility' ),
		);
	}

	/**
	 * Build the export row for one stored issue.
	 *
	 * @param object       $issue Issue row.
	 * @param RuleRegistry $rules Rule registry (for titles/WCAG).
	 * @param string       $title Content title.
	 * @param string       $url   Content URL.
	 * @return array
	 */
	public static function issue_row( $issue, RuleRegistry $rules, $title, $url ) {
		$rule = $rules->get( $issue->rule_id );

		return array(
			$issue->id,
			$issue->status,
			$issue->severity,
			$issue->rule_id,
			$rule ? $rule->get_title() : '',
			$rule ? $rule->get_wcag_criterion() : '',
			$rule ? $rule->get_wcag_level() : '',
			$issue->message,
			$issue->content_id,
			$title,
			$issue->content_type,
			$url,
			$issue->element_html,
			$issue->first_detected_at,
			$issue->last_detected_at,
			$issue->resolved_at,
			$issue->dismissal_reason,
			$issue->dismissal_note,
		);
	}

	/**
	 * Stream the issues CSV and exit.
	 *
	 * @param IssuesRepository $repository Repository.
	 * @param RuleRegistry     $rules      Rules.
	 * @param string[]         $statuses   Statuses to include.
	 * @return void
	 */
	public static function stream_issues( IssuesRepository $repository, RuleRegistry $rules, array $statuses ) {
		self::send_headers( 'accessibility-issues-' . gmdate( 'Y-m-d' ) . '.csv' );

		echo "\xEF\xBB\xBF"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- UTF-8 BOM so spreadsheet apps detect the encoding.
		echo self::line( self::issue_headers() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- CSV body, not HTML; cells are formula-escaped.

		foreach ( $statuses as $status ) {
			$paged = 1;
			do {
				$page = $repository->query(
					array(
						'status'   => $status,
						'orderby'  => 'content_id',
						'order'    => 'ASC',
						'per_page' => self::PAGE_SIZE,
						'paged'    => $paged,
					)
				);

				foreach ( $page['items'] as $issue ) {
					$post  = get_post( (int) $issue->content_id );
					$title = $post ? get_the_title( $post ) : '';
					$url   = $post ? (string) get_permalink( $post ) : '';
					echo self::line( self::issue_row( $issue, $rules, wp_strip_all_tags( $title ), $url ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- CSV body.
				}

				++$paged;
				$fetched = count( $page['items'] );
			} while ( self::PAGE_SIZE === $fetched );
		}

		exit;
	}

	/**
	 * Stream the per-content summary CSV and exit.
	 *
	 * @param IssuesRepository $repository Repository.
	 * @return void
	 */
	public static function stream_content_summary( IssuesRepository $repository ) {
		self::send_headers( 'accessibility-content-summary-' . gmdate( 'Y-m-d' ) . '.csv' );

		echo "\xEF\xBB\xBF"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- UTF-8 BOM.
		$header = array(
			__( 'Content ID', 'assist-accessibility' ),
			__( 'Content title', 'assist-accessibility' ),
			__( 'Content type', 'assist-accessibility' ),
			__( 'URL', 'assist-accessibility' ),
			__( 'Errors', 'assist-accessibility' ),
			__( 'Warnings', 'assist-accessibility' ),
			__( 'Notices', 'assist-accessibility' ),
			__( 'Manual review', 'assist-accessibility' ),
			__( 'Open issues', 'assist-accessibility' ),
			__( 'Last detected (UTC)', 'assist-accessibility' ),
		);
		echo self::line( $header ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- CSV output (not HTML); fields are CSV-escaped in line().

		$paged = 1;
		do {
			$page = $repository->content_summary( self::PAGE_SIZE, $paged );
			foreach ( $page['items'] as $row ) {
				$post   = get_post( (int) $row->content_id );
				$fields = array(
					$row->content_id,
					$post ? wp_strip_all_tags( get_the_title( $post ) ) : '',
					$row->content_type,
					$post ? (string) get_permalink( $post ) : '',
					$row->errors,
					$row->warnings,
					$row->notices,
					$row->manual_review,
					$row->total,
					$row->last_detected_at,
				);
				echo self::line( $fields ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- CSV output (not HTML); fields are CSV-escaped in line().
			}
			++$paged;
			$fetched = count( $page['items'] );
		} while ( self::PAGE_SIZE === $fetched );

		exit;
	}

	/**
	 * Download headers.
	 *
	 * @param string $filename File name.
	 * @return void
	 */
	private static function send_headers( $filename ) {
		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="' . sanitize_file_name( $filename ) . '"' );
		header( 'X-Content-Type-Options: nosniff' );
	}
}
