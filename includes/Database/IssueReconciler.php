<?php
/**
 * Pure decision logic for reconciling a fresh scan against stored issues.
 *
 * Kept free of $wpdb so every state transition can be unit-tested
 * directly; IssuesRepository only executes the plan this produces.
 *
 * @package AssistPress\AssistAccessibility
 */

namespace AssistPress\AssistAccessibility\Database;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Builds the insert/reopen/refresh/touch/resolve plan for one content item.
 *
 * Transitions (keyed by fingerprint):
 * - not stored + found             => insert (status open)
 * - open + found                   => refresh (stays open, details updated)
 * - resolved + found               => reopen
 * - dismissed as "remediated" + found => reopen (the barrier came back)
 * - dismissed for any other reason + found => touch (stays dismissed)
 * - open + not found               => resolve
 * - resolved/dismissed + not found => untouched
 */
final class IssueReconciler {

	/**
	 * Build the reconciliation plan.
	 *
	 * @param array $existing_rows Stored rows (objects or arrays) with id,
	 *                             fingerprint, status, dismissal_reason.
	 * @param array $found_issues  Issues from the current scan, each an
	 *                             array with at least a `fingerprint` key.
	 * @return array{insert:array,reopen:array,refresh:array,touch:int[],resolve:int[]}
	 */
	public static function plan( array $existing_rows, array $found_issues ) {
		$plan = array(
			'insert'  => array(),
			'reopen'  => array(),
			'refresh' => array(),
			'touch'   => array(),
			'resolve' => array(),
		);

		$existing = array();
		foreach ( $existing_rows as $row ) {
			$row                             = (array) $row;
			$existing[ $row['fingerprint'] ] = $row;
		}

		$seen = array();

		foreach ( $found_issues as $issue ) {
			$fingerprint = $issue['fingerprint'];

			// Guard against a rule emitting the same fingerprint twice.
			if ( isset( $seen[ $fingerprint ] ) ) {
				continue;
			}
			$seen[ $fingerprint ] = true;

			if ( ! isset( $existing[ $fingerprint ] ) ) {
				$plan['insert'][] = $issue;
				continue;
			}

			$row = $existing[ $fingerprint ];
			$id  = (int) $row['id'];

			switch ( $row['status'] ) {
				case 'dismissed':
					if ( 'remediated' === $row['dismissal_reason'] ) {
						$plan['reopen'][] = array(
							'id'    => $id,
							'issue' => $issue,
						);
					} else {
						$plan['touch'][] = $id;
					}
					break;

				case 'resolved':
					$plan['reopen'][] = array(
						'id'    => $id,
						'issue' => $issue,
					);
					break;

				default:
					// Still open: rewrite the row only if something shown about
					// it changed; otherwise just mark it as seen (batched).
					if ( self::unchanged( $row, $issue ) ) {
						$plan['touch'][] = $id;
					} else {
						$plan['refresh'][] = array(
							'id'    => $id,
							'issue' => $issue,
						);
					}
					break;
			}
		}

		foreach ( $existing as $fingerprint => $row ) {
			if ( ! isset( $seen[ $fingerprint ] ) && 'open' === $row['status'] ) {
				$plan['resolve'][] = (int) $row['id'];
			}
		}

		return $plan;
	}

	/**
	 * Whether a stored open row already matches a newly found issue. Rows
	 * without the compared columns count as changed (safe default).
	 *
	 * @param array $row   Stored row.
	 * @param array $issue Found issue.
	 * @return bool
	 */
	private static function unchanged( array $row, array $issue ) {
		foreach ( array( 'severity', 'message', 'element_html', 'selector' ) as $key ) {
			if ( ! array_key_exists( $key, $row ) || ! array_key_exists( $key, $issue ) || (string) $row[ $key ] !== (string) $issue[ $key ] ) {
				return false;
			}
		}
		return true;
	}
}
