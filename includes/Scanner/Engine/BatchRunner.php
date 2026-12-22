<?php
/**
 * Drives bulk and full-site scans in small batches so no single request
 * scans a large site synchronously.
 *
 * Full-site runs are cursor-based (last processed post ID) rather than a
 * stored list of every ID, so state stays tiny on sites of any size.
 * State lives in a non-autoloaded option (not a transient) so a flushed
 * object cache cannot lose an in-progress run; that is what makes runs
 * resumable from the browser or from WP-Cron. A database lock ensures two
 * tabs (or a tab and cron) never process the same batch twice.
 *
 * @package AssistPress\AssistAccessibility
 */

namespace AssistPress\AssistAccessibility\Scanner\Engine;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Cursor paging over wp_posts and an atomic options-row lock need direct queries; caching would defeat both.

/**
 * Batched, resumable, cancellable scan runner.
 */
final class BatchRunner {

	const STATE_OPTION   = 'assist_accessibility_scan_state';
	const SUMMARY_OPTION = 'assist_accessibility_last_scan_summary';
	const LOCK_OPTION    = 'assist_accessibility_scan_lock';
	const LOCK_TIMEOUT   = 120;
	const MAX_ERRORS     = 50;

	/**
	 * Scanner used to process each item.
	 *
	 * @var Scanner
	 */
	private $scanner;

	/**
	 * Constructor.
	 *
	 * @param Scanner $scanner Scanner.
	 */
	public function __construct( Scanner $scanner ) {
		$this->scanner = $scanner;
	}

	/**
	 * Start a full-site run over the given post types and statuses,
	 * replacing any previous run.
	 *
	 * @param string[] $post_types Post types.
	 * @param string[] $statuses   Post statuses.
	 * @param string   $label      Human-readable label.
	 * @param string   $trigger    manual|scheduled.
	 * @return array Public progress.
	 */
	public function start_query( array $post_types, array $statuses, $label, $trigger = 'manual' ) {
		$post_types = array_values( array_filter( array_map( 'sanitize_key', $post_types ) ) );
		$statuses   = array_values( array_filter( array_map( 'sanitize_key', $statuses ) ) );

		$state               = $this->new_state( $label, $trigger );
		$state['mode']       = 'query';
		$state['post_types'] = $post_types;
		$state['statuses']   = $statuses;
		$state['total']      = $this->count_matching( $post_types, $statuses );
		$state['done']       = 0 === $state['total'];

		$this->save_state( $state );

		return $this->public_progress( $state );
	}

	/**
	 * Start a run over an explicit list of post IDs (e.g. a bulk action).
	 *
	 * @param int[]  $post_ids Post IDs.
	 * @param string $label    Human-readable label.
	 * @param string $trigger  Trigger name.
	 * @return array Public progress.
	 */
	public function start_ids( array $post_ids, $label, $trigger = 'bulk' ) {
		$post_ids = array_values( array_unique( array_filter( array_map( 'absint', $post_ids ) ) ) );

		$state          = $this->new_state( $label, $trigger );
		$state['mode']  = 'ids';
		$state['ids']   = $post_ids;
		$state['total'] = count( $post_ids );
		$state['done']  = empty( $post_ids );

		$this->save_state( $state );

		return $this->public_progress( $state );
	}

	/**
	 * Process the next batch of the current run.
	 *
	 * @param int $batch_size Max items to scan in this call.
	 * @return array Public progress (with 'busy' => true if another process
	 *               currently holds the lock).
	 */
	public function run_batch( $batch_size ) {
		$state = $this->load_state();

		if ( ! $state || $state['cancelled'] || $state['done'] ) {
			return $this->public_progress( $state );
		}

		if ( ! $this->acquire_lock() ) {
			$progress         = $this->public_progress( $state );
			$progress['busy'] = true;
			return $progress;
		}

		$batch_size = max( 1, (int) $batch_size );

		if ( 'ids' === $state['mode'] ) {
			$batch        = array_slice( $state['ids'], 0, $batch_size );
			$state['ids'] = array_slice( $state['ids'], $batch_size );
		} else {
			$batch = $this->next_ids( $state['post_types'], $state['statuses'], (int) $state['cursor'], $batch_size );
		}

		foreach ( $batch as $post_id ) {
			$result = $this->scanner->scan_post( $post_id );

			if ( is_wp_error( $result ) ) {
				if ( count( $state['errors'] ) < self::MAX_ERRORS ) {
					$state['errors'][] = array(
						'post_id' => (int) $post_id,
						'message' => $result->get_error_message(),
					);
				}
			} else {
				$state['new_issues']      += (int) $result['inserted'] + (int) $result['reopened'];
				$state['resolved_issues'] += (int) $result['resolved'];
			}

			++$state['processed'];
			$state['cursor'] = max( (int) $state['cursor'], (int) $post_id );
		}

		$state['updated'] = time();

		if ( 'ids' === $state['mode'] ) {
			$state['done'] = empty( $state['ids'] );
		} else {
			$state['done'] = count( $batch ) < $batch_size;
		}

		// Another request may have cancelled while this batch ran; keep that.
		$fresh = $this->load_state( true );
		if ( $fresh && $fresh['id'] === $state['id'] && $fresh['cancelled'] ) {
			$state['cancelled'] = true;
		}

		if ( $state['done'] ) {
			$state['finished'] = time();
			$this->save_summary( $state );
		}

		$this->save_state( $state );
		$this->release_lock();

		return $this->public_progress( $state );
	}

	/**
	 * Current progress, safe to send to the browser.
	 *
	 * @return array
	 */
	public function get_progress() {
		return $this->public_progress( $this->load_state() );
	}

	/**
	 * Whether a run is in progress (started, not finished or cancelled).
	 *
	 * @return bool
	 */
	public function is_running() {
		$state = $this->load_state();
		return $state && ! $state['done'] && ! $state['cancelled'];
	}

	/**
	 * Cancel the current run; no further batches will process it.
	 *
	 * @return array Public progress.
	 */
	public function cancel() {
		$state = $this->load_state( true );
		if ( $state && ! $state['done'] ) {
			$state['cancelled'] = true;
			$state['updated']   = time();
			$state['finished']  = time();
			$this->save_state( $state );
			$this->save_summary( $state );
		}
		return $this->public_progress( $state );
	}

	/**
	 * Summary of the most recently finished (or cancelled) run.
	 *
	 * @return array|null
	 */
	public function last_summary() {
		$summary = get_option( self::SUMMARY_OPTION, null );
		return is_array( $summary ) ? $summary : null;
	}

	/**
	 * Delete run state and summary (Settings > Advanced reset, uninstall).
	 *
	 * @return void
	 */
	public function reset() {
		delete_option( self::STATE_OPTION );
		delete_option( self::SUMMARY_OPTION );
		$this->release_lock();
	}

	/**
	 * Fresh state skeleton.
	 *
	 * @param string $label   Label.
	 * @param string $trigger Trigger.
	 * @return array
	 */
	private function new_state( $label, $trigger ) {
		return array(
			'id'              => function_exists( 'wp_generate_uuid4' ) ? wp_generate_uuid4() : uniqid( 'scan', true ),
			'label'           => (string) $label,
			'trigger'         => sanitize_key( $trigger ),
			'mode'            => 'query',
			'post_types'      => array(),
			'statuses'        => array(),
			'cursor'          => 0,
			'ids'             => array(),
			'total'           => 0,
			'processed'       => 0,
			'new_issues'      => 0,
			'resolved_issues' => 0,
			'errors'          => array(),
			'started'         => time(),
			'updated'         => time(),
			'finished'        => 0,
			'cancelled'       => false,
			'done'            => false,
		);
	}

	/**
	 * Load the run state.
	 *
	 * @param bool $fresh Bypass the options cache (to see a concurrent cancel).
	 * @return array|null
	 */
	private function load_state( $fresh = false ) {
		if ( $fresh ) {
			wp_cache_delete( self::STATE_OPTION, 'options' );
		}
		$state = get_option( self::STATE_OPTION, null );
		return is_array( $state ) && isset( $state['id'] ) ? $state : null;
	}

	/**
	 * Persist the run state (never autoloaded).
	 *
	 * @param array $state State.
	 * @return void
	 */
	private function save_state( array $state ) {
		update_option( self::STATE_OPTION, $state, false );
	}

	/**
	 * Store the summary shown on the dashboard and scan screen.
	 *
	 * @param array $state Finished state.
	 * @return void
	 */
	private function save_summary( array $state ) {
		update_option(
			self::SUMMARY_OPTION,
			array(
				'label'           => $state['label'],
				'trigger'         => $state['trigger'],
				'started'         => $state['started'],
				'finished'        => $state['finished'] ? $state['finished'] : time(),
				'processed'       => $state['processed'],
				'total'           => $state['total'],
				'new_issues'      => $state['new_issues'],
				'resolved_issues' => $state['resolved_issues'],
				'error_count'     => count( $state['errors'] ),
				'cancelled'       => (bool) $state['cancelled'],
			),
			false
		);
	}

	/**
	 * Strip internal fields and add derived ones for the UI.
	 *
	 * @param array|null $state State.
	 * @return array
	 */
	private function public_progress( $state ) {
		if ( ! $state ) {
			return array(
				'active'          => false,
				'label'           => '',
				'total'           => 0,
				'processed'       => 0,
				'percent'         => 0,
				'new_issues'      => 0,
				'resolved_issues' => 0,
				'errors'          => array(),
				'done'            => true,
				'cancelled'       => false,
				'started'         => 0,
				'updated'         => 0,
				'trigger'         => '',
			);
		}

		$total   = max( (int) $state['total'], (int) $state['processed'] );
		$percent = $state['done'] ? 100 : ( $total > 0 ? (int) floor( ( $state['processed'] / $total ) * 100 ) : 0 );

		return array(
			'active'          => ! $state['done'] && ! $state['cancelled'],
			'label'           => $state['label'],
			'total'           => $total,
			'processed'       => (int) $state['processed'],
			'percent'         => min( 100, $percent ),
			'new_issues'      => (int) $state['new_issues'],
			'resolved_issues' => (int) $state['resolved_issues'],
			'errors'          => array_values( $state['errors'] ),
			'done'            => (bool) $state['done'],
			'cancelled'       => (bool) $state['cancelled'],
			'started'         => (int) $state['started'],
			'updated'         => (int) $state['updated'],
			'trigger'         => $state['trigger'],
		);
	}

	/**
	 * Count items a query-mode run will cover.
	 *
	 * @param string[] $post_types Post types.
	 * @param string[] $statuses   Statuses.
	 * @return int
	 */
	private function count_matching( array $post_types, array $statuses ) {
		global $wpdb;

		if ( empty( $post_types ) || empty( $statuses ) ) {
			return 0;
		}

		return (int) $wpdb->get_var(
			$wpdb->prepare(
				'SELECT COUNT(*) FROM %i WHERE post_type IN (' . implode( ',', array_fill( 0, count( $post_types ), '%s' ) ) . ') AND post_status IN (' . implode( ',', array_fill( 0, count( $statuses ), '%s' ) ) . ')',
				array_merge( array( $wpdb->posts ), $post_types, $statuses )
			)
		);
	}

	/**
	 * Next page of IDs after the cursor.
	 *
	 * @param string[] $post_types Post types.
	 * @param string[] $statuses   Statuses.
	 * @param int      $cursor     Last processed ID.
	 * @param int      $limit      Page size.
	 * @return int[]
	 */
	private function next_ids( array $post_types, array $statuses, $cursor, $limit ) {
		global $wpdb;

		if ( empty( $post_types ) || empty( $statuses ) ) {
			return array();
		}

		$ids = $wpdb->get_col(
			$wpdb->prepare(
				'SELECT ID FROM %i WHERE post_type IN (' . implode( ',', array_fill( 0, count( $post_types ), '%s' ) ) . ') AND post_status IN (' . implode( ',', array_fill( 0, count( $statuses ), '%s' ) ) . ') AND ID > %d ORDER BY ID ASC LIMIT %d',
				array_merge( array( $wpdb->posts ), $post_types, $statuses, array( (int) $cursor, (int) $limit ) )
			)
		);

		return array_map( 'intval', (array) $ids );
	}

	/**
	 * Take the batch lock (same INSERT IGNORE technique as core's
	 * WP_Upgrader::create_lock()).
	 *
	 * @param bool $retry Whether a stale lock may be broken and retried.
	 * @return bool
	 */
	private function acquire_lock( $retry = true ) {
		global $wpdb;

		$inserted = $wpdb->query(
			$wpdb->prepare(
				"INSERT IGNORE INTO %i ( option_name, option_value, autoload ) VALUES ( %s, %s, 'no' ) /* LOCK */",
				$wpdb->options,
				self::LOCK_OPTION,
				(string) time()
			)
		);

		if ( $inserted ) {
			return true;
		}

		$locked_at = (int) $wpdb->get_var(
			$wpdb->prepare( 'SELECT option_value FROM %i WHERE option_name = %s', $wpdb->options, self::LOCK_OPTION )
		);

		if ( $retry && $locked_at < time() - self::LOCK_TIMEOUT ) {
			$this->release_lock();
			return $this->acquire_lock( false );
		}

		return false;
	}

	/**
	 * Release the batch lock.
	 *
	 * @return void
	 */
	private function release_lock() {
		global $wpdb;
		$wpdb->delete( $wpdb->options, array( 'option_name' => self::LOCK_OPTION ), array( '%s' ) );
		wp_cache_delete( self::LOCK_OPTION, 'options' );
	}
}
