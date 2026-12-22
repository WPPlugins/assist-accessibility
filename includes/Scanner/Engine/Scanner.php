<?php
/**
 * Orchestrates a content item's scan: render safely, parse once, run
 * every active rule against the same document, then hand the results to
 * the repository to reconcile against what is already stored.
 *
 * @package AssistPress\AssistAccessibility
 */

namespace AssistPress\AssistAccessibility\Scanner\Engine;

use AssistPress\AssistAccessibility\Database\IssuesRepository;
use AssistPress\AssistAccessibility\Scanner\Result\Fingerprint;
use AssistPress\AssistAccessibility\Support\Logger;
use AssistPress\AssistAccessibility\Support\Options;
use AssistPress\AssistAccessibility\Support\Sanitizer;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The scan orchestrator.
 */
final class Scanner {

	/**
	 * Rule registry.
	 *
	 * @var RuleRegistry
	 */
	private $registry;

	/**
	 * Issues repository.
	 *
	 * @var IssuesRepository|null
	 */
	private $repository;

	/**
	 * Constructor.
	 *
	 * @param RuleRegistry          $registry   Rule registry.
	 * @param IssuesRepository|null $repository Issues repository (optional for
	 *                                          storage-free evaluation/tests).
	 */
	public function __construct( RuleRegistry $registry, ?IssuesRepository $repository = null ) {
		$this->registry   = $registry;
		$this->repository = $repository;
	}

	/**
	 * Scan a single post/page/custom post type item and persist results.
	 *
	 * @param int $post_id Post ID.
	 * @return array|\WP_Error Sync summary: inserted/reopened/resolved/unchanged counts.
	 */
	public function scan_post( $post_id ) {
		$post = get_post( $post_id );
		if ( ! $post ) {
			return new \WP_Error( 'assist_accessibility_invalid_post', __( 'Content item not found.', 'assist-accessibility' ) );
		}
		if ( ! $this->repository ) {
			return new \WP_Error( 'assist_accessibility_no_storage', __( 'Scan results cannot be stored.', 'assist-accessibility' ) );
		}

		$context = new ScanContext(
			$post->ID,
			$post->post_type,
			$post->post_title,
			Parser::parse_fragment( ContentRenderer::render( $post->post_content ) . self::excerpt_html( $post ) ),
			(string) get_permalink( $post ),
			get_bloginfo( 'language' )
		);

		/**
		 * Fires before rules run against a content item.
		 *
		 * @param int         $post_id Post ID.
		 * @param ScanContext $context Scan context.
		 */
		do_action( 'assist_accessibility_before_scan', $post->ID, $context );

		$evaluation = $this->evaluate( $context, Options::get( 'disabled_rules', array() ) );

		$result = $this->repository->sync_content_issues(
			$post->ID,
			$post->post_type,
			$evaluation['issues'],
			$evaluation['evaluated_rule_ids']
		);

		if ( ! empty( $result['inserted_fingerprints'] ) ) {
			$new = array_flip( $result['inserted_fingerprints'] );
			foreach ( $evaluation['issues'] as $issue ) {
				if ( isset( $new[ $issue['fingerprint'] ] ) ) {
					/**
					 * Fires once for every issue that is new in this scan (not
					 * for issues that were already stored).
					 *
					 * @param int    $post_id Post ID.
					 * @param string $rule_id Rule ID.
					 * @param array  $issue   Stored issue data.
					 */
					do_action( 'assist_accessibility_issue_created', $post->ID, $issue['rule_id'], $issue );
				}
			}
		}

		$result['failed_rules'] = $evaluation['failed_rule_ids'];

		/**
		 * Fires after a scan completes and results are persisted.
		 *
		 * @param int   $post_id Post ID.
		 * @param array $result  Sync summary (inserted/reopened/resolved/unchanged).
		 */
		do_action( 'assist_accessibility_after_scan', $post->ID, $result );

		return $result;
	}

	/**
	 * Run the active rules over an already-built context without storing
	 * anything. Used by scan_post() and by tests.
	 *
	 * Each rule is isolated: if one throws, it is logged and skipped, and it
	 * is left out of evaluated_rule_ids so its previously stored issues are
	 * not wrongly marked resolved.
	 *
	 * @param ScanContext $context      Scan context.
	 * @param string[]    $disabled_ids Disabled rule IDs.
	 * @return array{issues:array,evaluated_rule_ids:string[],failed_rule_ids:string[]}
	 */
	public function evaluate( ScanContext $context, array $disabled_ids = array() ) {
		$issues      = array();
		$evaluated   = array();
		$failed      = array();
		$occurrences = array();

		foreach ( $this->registry->active( $disabled_ids ) as $rule ) {
			$rule_id = $rule->get_id();

			try {
				$rule_issues = $rule->evaluate( $context );
			} catch ( \Throwable $e ) {
				$failed[] = $rule_id;
				Logger::log( sprintf( 'Rule %s failed on content %d: %s', $rule_id, $context->post_id, $e->getMessage() ) );
				continue;
			}

			$evaluated[] = $rule_id;

			foreach ( (array) $rule_issues as $issue ) {
				// Identical signatures within one item (e.g. the same image
				// twice) are numbered by occurrence, so fingerprints stay
				// stable when unrelated content is added or removed.
				$signature = (string) $issue->signature;
				$key       = $rule_id . '|' . $signature;

				$occurrences[ $key ] = isset( $occurrences[ $key ] ) ? $occurrences[ $key ] + 1 : 1;

				$issues[] = array(
					'rule_id'      => $rule_id,
					'severity'     => $rule->get_severity(),
					'message'      => (string) $issue->message,
					'element_html' => Sanitizer::snippet( $issue->element_html ),
					'selector'     => Sanitizer::snippet( $issue->selector, 250 ),
					'context'      => (array) $issue->context,
					'fingerprint'  => Fingerprint::generate( $context->post_id, $rule_id, $signature . '#' . $occurrences[ $key ] ),
				);
			}
		}

		return array(
			'issues'             => $issues,
			'evaluated_rule_ids' => $evaluated,
			'failed_rule_ids'    => $failed,
		);
	}

	/**
	 * Evaluate a raw HTML string (no storage). Convenience for tests and
	 * integrations.
	 *
	 * @param string $html    HTML to evaluate.
	 * @param int    $post_id Optional post ID used for fingerprints.
	 * @return array{issues:array,evaluated_rule_ids:string[],failed_rule_ids:string[]}
	 */
	public function evaluate_html( $html, $post_id = 0 ) {
		$context = new ScanContext( $post_id, 'post', '', Parser::parse_fragment( $html ), '', '' );
		return $this->evaluate( $context );
	}

	/**
	 * The excerpt, when the content type shows one and it contains markup.
	 * WooCommerce stores a product's short description here, and visitors see
	 * it on the product page; plain-text excerpts (the usual case) add nothing.
	 *
	 * @param \WP_Post $post Post.
	 * @return string
	 */
	private static function excerpt_html( $post ) {
		$excerpt = (string) $post->post_excerpt;
		if ( '' === trim( $excerpt ) || ! post_type_supports( $post->post_type, 'excerpt' ) || wp_strip_all_tags( $excerpt ) === $excerpt ) {
			return '';
		}
		return "\n" . '<div data-assist-a11y-part="excerpt">' . wpautop( $excerpt ) . '</div>';
	}
}
