<?php
/**
 * Storage for manual accessibility review checklist state.
 *
 * The checklist items themselves (label, category, help text) are
 * defined in code by Support\ManualReviewChecklist so they stay
 * translatable; this repository only persists status + note per item.
 *
 * @package AssistPress\AssistAccessibility
 */

namespace AssistPress\AssistAccessibility\Database;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Queries target the plugin's own custom table.

/**
 * Repository for manual review answers.
 */
final class ManualReviewRepository {

	/**
	 * Allowed review statuses.
	 *
	 * @return string[]
	 */
	public static function statuses() {
		return array( 'not_reviewed', 'pass', 'needs_attention', 'not_applicable' );
	}

	/**
	 * Stored status/note for every item, keyed by item_key.
	 *
	 * @return array<string,object>
	 */
	public function all() {
		global $wpdb;

		$rows   = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM %i', Installer::manual_review_table() ) );
		$by_key = array();

		foreach ( (array) $rows as $row ) {
			$by_key[ $row->item_key ] = $row;
		}

		return $by_key;
	}

	/**
	 * Insert or update the status/note for one checklist item.
	 *
	 * @param string $item_key Stable key, e.g. "keyboard.focus_order".
	 * @param string $status   One of statuses().
	 * @param string $note     Optional free-text note.
	 * @param int    $user_id  Acting user ID.
	 * @return bool
	 */
	public function set_status( $item_key, $status, $note, $user_id ) {
		global $wpdb;

		if ( ! in_array( $status, self::statuses(), true ) ) {
			return false;
		}

		$table    = Installer::manual_review_table();
		$existing = $wpdb->get_row( $wpdb->prepare( 'SELECT id, status, note FROM %i WHERE item_key = %s', $table, $item_key ) );

		if ( $existing && $existing->status === $status && (string) $existing->note === (string) $note ) {
			return true; // Nothing changed; keep the original reviewer and date.
		}

		$data   = array(
			'status'     => $status,
			'note'       => (string) $note,
			'updated_by' => (int) $user_id,
			'updated_at' => current_time( 'mysql', true ),
		);
		$format = array( '%s', '%s', '%d', '%s' );

		if ( $existing ) {
			return false !== $wpdb->update( $table, $data, array( 'id' => (int) $existing->id ), $format, array( '%d' ) );
		}

		$data['item_key'] = $item_key;
		$format[]         = '%s';

		return (bool) $wpdb->insert( $table, $data, $format );
	}

	/**
	 * Summary counts for the dashboard and reports.
	 *
	 * @param string[] $valid_keys Item keys currently defined in code; stored
	 *                             answers for removed items are ignored.
	 * @return array{pass:int,needs_attention:int,not_applicable:int,not_reviewed:int,total:int}
	 */
	public function summary( array $valid_keys ) {
		$all    = $this->all();
		$counts = array(
			'pass'            => 0,
			'needs_attention' => 0,
			'not_applicable'  => 0,
		);

		foreach ( $valid_keys as $key ) {
			if ( isset( $all[ $key ] ) && isset( $counts[ $all[ $key ]->status ] ) ) {
				++$counts[ $all[ $key ]->status ];
			}
		}

		$reviewed               = $counts['pass'] + $counts['needs_attention'] + $counts['not_applicable'];
		$counts['not_reviewed'] = max( 0, count( $valid_keys ) - $reviewed );
		$counts['total']        = count( $valid_keys );

		return $counts;
	}

	/**
	 * Delete every stored answer.
	 *
	 * @return void
	 */
	public function delete_all() {
		global $wpdb;
		$wpdb->query( $wpdb->prepare( 'DELETE FROM %i', Installer::manual_review_table() ) );
	}
}
