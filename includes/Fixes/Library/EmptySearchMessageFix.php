<?php
/**
 * Shows the "no results" search page for empty searches.
 *
 * @package AssistPress\AssistAccessibility
 */

namespace AssistPress\AssistAccessibility\Fixes\Library;

use AssistPress\AssistAccessibility\Fixes\AbstractFix;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Fix: empty_search_message (WCAG 3.3.1 Error Identification).
 */
final class EmptySearchMessageFix extends AbstractFix {

	/**
	 * Register fix metadata.
	 */
	public function __construct() {
		parent::__construct(
			array(
				'id'                 => 'empty_search_message',
				'title'              => __( 'Empty search feedback', 'assist-accessibility' ),
				'description'        => __( 'When someone submits the search form without typing anything, shows the search results page with a "please enter a search term" title instead of silently loading the blog home page.', 'assist-accessibility' ),
				'details'            => __( 'Hooks pre_get_posts for the main front-end query only when the s parameter is present but empty. The theme\'s own search template and "nothing found" message are used, and the page title explains what happened. Off by default because it changes how empty searches behave.', 'assist-accessibility' ),
				'risk_level'         => self::RISK_SAFE,
				'enabled_by_default' => false,
			)
		);
	}

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function boot() {
		add_action( 'pre_get_posts', array( $this, 'handle_empty_search' ) );
	}

	/**
	 * Turn an empty main-query search into a zero-result search.
	 *
	 * @param \WP_Query $query Query.
	 * @return void
	 */
	public function handle_empty_search( $query ) {
		if ( is_admin() || ! $query->is_main_query() ) {
			return;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only public search parameter; no state changes.
		if ( ! isset( $_GET['s'] ) || ! is_string( $_GET['s'] ) ) {
			return;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- See above.
		if ( '' !== trim( sanitize_text_field( wp_unslash( $_GET['s'] ) ) ) ) {
			return;
		}

		$query->is_search = true;
		$query->is_home   = false;
		$query->set( 'post__in', array( 0 ) );

		add_filter( 'document_title_parts', array( $this, 'filter_title' ) );
		add_filter( 'body_class', array( $this, 'filter_body_class' ) );
	}

	/**
	 * Explain the empty search in the document title.
	 *
	 * @param array $parts Title parts.
	 * @return array
	 */
	public function filter_title( $parts ) {
		$parts['title'] = __( 'Search: please enter a search term', 'assist-accessibility' );
		return $parts;
	}

	/**
	 * Add a body class so themes can style the state.
	 *
	 * @param string[] $classes Classes.
	 * @return string[]
	 */
	public function filter_body_class( $classes ) {
		$classes[] = 'assist-a11y-empty-search';
		return $classes;
	}
}
