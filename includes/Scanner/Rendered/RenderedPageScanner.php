<?php
/**
 * Rendered-page check: fetches a small, fixed sample of the site's pages
 * the way an anonymous visitor receives them and checks the full markup
 * (theme templates, menus, widgets, shortcodes and dynamic blocks
 * included), plus page-level features.
 *
 * Safety: the URL list is built from WordPress data (never user input)
 * and limited to this site's host; requests are anonymous (no cookies),
 * so nothing private is fetched; wp_safe_remote_get() with a timeout, a
 * response size cap, no automatic redirects (same-host only, followed
 * once) and an overall time budget. Runs only when an administrator
 * starts it, and stores one report, separate from content issues.
 *
 * @package AssistPress\AssistAccessibility
 */

namespace AssistPress\AssistAccessibility\Scanner\Rendered;

use AssistPress\AssistAccessibility\Plugin;
use AssistPress\AssistAccessibility\Support\Options;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Rendered-page scanner.
 */
final class RenderedPageScanner {

	const REPORT_OPTION = 'assist_accessibility_rendered_report';
	const MAX_URLS      = 8;
	const TIMEOUT       = 8;
	const BUDGET        = 40;
	const MAX_BYTES     = 2097152;
	const MAX_FINDINGS  = 300;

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
	 * The fixed sample of URLs to check, each with a label and the HTTP
	 * status expected (the 404 target must return 404).
	 *
	 * @return array[] label, url, expect.
	 */
	public function targets() {
		$targets = array(
			array(
				'label'  => __( 'Home page', 'assist-accessibility' ),
				'url'    => home_url( '/' ),
				'expect' => 200,
				'kind'   => 'listing',
			),
		);

		$posts_page = (int) get_option( 'page_for_posts' );
		if ( $posts_page && 'page' === get_option( 'show_on_front' ) ) {
			$targets[] = array(
				'label'  => __( 'Posts page', 'assist-accessibility' ),
				'url'    => get_permalink( $posts_page ),
				'expect' => 200,
				'kind'   => 'listing',
			);
		}

		foreach ( (array) Options::get( 'content_types', array() ) as $type ) {
			$object = get_post_type_object( $type );
			if ( ! $object || ! $object->public ) {
				continue;
			}
			$latest = get_posts(
				array(
					'post_type'        => $type,
					'post_status'      => 'publish',
					'has_password'     => false,
					'posts_per_page'   => 1,
					'orderby'          => 'date',
					'order'            => 'DESC',
					'suppress_filters' => false,
				)
			);
			if ( $latest ) {
				$targets[] = array(
					/* translators: %s: content type name, e.g. "Post". */
					'label'  => sprintf( __( 'Latest %s', 'assist-accessibility' ), $object->labels->singular_name ),
					'url'    => get_permalink( $latest[0] ),
					'expect' => 200,
					'kind'   => 'single',
				);
			}
		}

		// Archives of scanned custom content types (for example the WooCommerce
		// shop page), where plugin-generated listing markup appears.
		foreach ( (array) Options::get( 'content_types', array() ) as $type ) {
			$object = get_post_type_object( $type );
			if ( ! $object || ! $object->public || in_array( $type, array( 'post', 'page' ), true ) ) {
				continue;
			}
			$archive = get_post_type_archive_link( $type );
			if ( $archive ) {
				$targets[] = array(
					/* translators: %s: content type name, e.g. "Products". */
					'label'  => sprintf( __( '%s archive', 'assist-accessibility' ), $object->labels->name ),
					'url'    => $archive,
					'expect' => 200,
					'kind'   => 'listing',
				);
			}
		}

		$category = get_categories(
			array(
				'number'     => 1,
				'orderby'    => 'count',
				'order'      => 'DESC',
				'hide_empty' => true,
			)
		);
		if ( $category ) {
			$targets[] = array(
				'label'  => __( 'Category archive', 'assist-accessibility' ),
				'url'    => get_category_link( $category[0] ),
				'expect' => 200,
				'kind'   => 'listing',
			);
		}

		$targets[] = array(
			'label'  => __( 'Search results', 'assist-accessibility' ),
			'url'    => add_query_arg( 's', 'a', home_url( '/' ) ),
			'expect' => 200,
			'kind'   => 'listing',
		);
		$targets[] = array(
			'label'  => __( 'Page not found (404)', 'assist-accessibility' ),
			'url'    => home_url( '/assist-a11y-missing-page-check/' ),
			'expect' => 404,
			'kind'   => 'notfound',
		);

		/**
		 * Filters the rendered-page sample. URLs outside this site are dropped.
		 *
		 * @param array[] $targets label, url, expect.
		 */
		$targets = (array) apply_filters( 'assist_accessibility_rendered_targets', $targets );

		$seen = array();
		$out  = array();
		$host = wp_parse_url( home_url(), PHP_URL_HOST );
		foreach ( $targets as $target ) {
			$url = isset( $target['url'] ) ? strtok( (string) $target['url'], '#' ) : '';
			if ( '' === $url || wp_parse_url( $url, PHP_URL_HOST ) !== $host ) {
				continue;
			}
			$key = untrailingslashit( $url );
			if ( isset( $seen[ $key ] ) ) {
				continue;
			}
			$seen[ $key ] = true;
			$out[]        = array(
				'label'  => isset( $target['label'] ) ? sanitize_text_field( $target['label'] ) : $url,
				'url'    => $url,
				'expect' => isset( $target['expect'] ) && 404 === (int) $target['expect'] ? 404 : 200,
				'kind'   => isset( $target['kind'] ) && in_array( $target['kind'], array( 'listing', 'single', 'notfound' ), true ) ? $target['kind'] : 'single',
			);
			if ( count( $out ) >= self::MAX_URLS ) {
				break;
			}
		}

		return $out;
	}

	/**
	 * Fetch one page (same-host redirect followed once).
	 *
	 * @param string $url URL.
	 * @return array status, html, error, final_url.
	 */
	public function fetch( $url ) {
		$host = wp_parse_url( home_url(), PHP_URL_HOST );
		$args = array(
			'timeout'             => self::TIMEOUT,
			'redirection'         => 0,
			'limit_response_size' => self::MAX_BYTES,
			'headers'             => array( 'Accept' => 'text/html' ),
			'user-agent'          => 'AssistAccessibility/' . ASSIST_ACCESSIBILITY_VERSION . ' (rendered page check; ' . home_url( '/' ) . ')',
			'cookies'             => array(),
		);

		for ( $hop = 0; $hop < 2; $hop++ ) {
			$response = wp_safe_remote_get( $url, $args );
			if ( is_wp_error( $response ) ) {
				return array(
					'status' => 0,
					'html'   => '',
					'error'  => $response->get_error_message(),
					'url'    => $url,
				);
			}
			$code     = (int) wp_remote_retrieve_response_code( $response );
			$location = (string) wp_remote_retrieve_header( $response, 'location' );
			if ( $code >= 300 && $code < 400 && '' !== $location && 0 === $hop ) {
				$next = \WP_Http::make_absolute_url( $location, $url );
				if ( wp_parse_url( $next, PHP_URL_HOST ) !== $host ) {
					return array(
						'status' => $code,
						'html'   => '',
						'error'  => __( 'Redirects to another site; not checked.', 'assist-accessibility' ),
						'url'    => $url,
					);
				}
				$url = $next;
				continue;
			}
			$type = strtolower( (string) wp_remote_retrieve_header( $response, 'content-type' ) );
			if ( '' !== $type && false === strpos( $type, 'text/html' ) && false === strpos( $type, 'application/xhtml' ) ) {
				return array(
					'status' => $code,
					'html'   => '',
					/* translators: %s: content type. */
					'error'  => sprintf( __( 'Not an HTML page (%s); not checked.', 'assist-accessibility' ), $type ),
					'url'    => $url,
				);
			}
			return array(
				'status' => $code,
				'html'   => (string) wp_remote_retrieve_body( $response ),
				'error'  => '',
				'url'    => $url,
			);
		}

		return array(
			'status' => 0,
			'html'   => '',
			'error'  => __( 'Too many redirects; not checked.', 'assist-accessibility' ),
			'url'    => $url,
		);
	}

	/**
	 * Run the check and store the report.
	 *
	 * @return array Report.
	 */
	public function run() {
		$started = microtime( true );
		$pages   = array();
		$groups  = array();

		foreach ( $this->targets() as $target ) {
			$page = array(
				'label'    => $target['label'],
				'url'      => $target['url'],
				'status'   => 0,
				'error'    => '',
				'findings' => 0,
			);

			if ( microtime( true ) - $started > self::BUDGET ) {
				$page['error'] = __( 'Not checked: the time budget for this run was used up.', 'assist-accessibility' );
				$pages[]       = $page;
				continue;
			}

			$fetched        = $this->fetch( $target['url'] );
			$page['status'] = $fetched['status'];
			$page['error']  = $fetched['error'];
			if ( '' === $page['error'] && $fetched['status'] !== $target['expect'] ) {
				/* translators: 1: HTTP status received, 2: status expected. */
				$page['error'] = sprintf( __( 'Unexpected HTTP status %1$d (expected %2$d).', 'assist-accessibility' ), $fetched['status'], $target['expect'] );
			}

			// Never evaluate a response that is not the expected page (for example
			// a firewall's 403 body instead of the theme's 404 page): findings
			// from it would describe the block page, not the site.
			if ( '' === $fetched['html'] || '' !== $page['error'] ) {
				$pages[] = $page;
				continue;
			}

			foreach ( $this->evaluate_document( $fetched['html'] ) as $finding ) {
				$key = $finding['rule_id'] . '|' . md5( preg_replace( '/\s+/', ' ', $finding['element_html'] ) );
				if ( ! isset( $groups[ $key ] ) ) {
					$groups[ $key ]          = $finding;
					$groups[ $key ]['pages'] = array();
				}
				$groups[ $key ]['pages'][ $target['url'] ] = $target['label'];
				$groups[ $key ]['kinds'][]                 = $target['kind'];
				++$page['findings'];
			}
			$pages[] = $page;
		}

		$checked = count(
			array_filter(
				$pages,
				function ( $p ) {
					return $p['status'] > 0 && '' === $p['error'];
				}
			)
		);
		$items   = array_values( $groups );
		foreach ( $items as $i => $item ) {
			$kinds                     = array_count_values( $item['kinds'] );
			$items[ $i ]['page_count'] = count( $item['pages'] );
			// Template output: on the 404 page AND at least one other page, or on
			// two different single items. Some themes list posts or products on
			// their 404 page, so a finding seen only there is not site-wide; post
			// content repeated on listing pages (home, archives, search) is not
			// site-wide either.
			$items[ $i ]['site_wide'] = ( ! empty( $kinds['notfound'] ) && count( $item['pages'] ) >= 2 ) || ( isset( $kinds['single'] ) && $kinds['single'] >= 2 );
			$items[ $i ]['pages']     = array_slice( $item['pages'], 0, 10, true );
			unset( $items[ $i ]['kinds'] );
		}
		usort(
			$items,
			function ( $a, $b ) {
				return array( $b['site_wide'], $b['page_count'] ) <=> array( $a['site_wide'], $a['page_count'] );
			}
		);

		$report = array(
			'generated' => time(),
			'duration'  => round( microtime( true ) - $started, 1 ),
			'pages'     => $pages,
			'checked'   => $checked,
			'findings'  => array_slice( $items, 0, self::MAX_FINDINGS ),
			'truncated' => count( $items ) > self::MAX_FINDINGS,
		);

		update_option( self::REPORT_OPTION, $report, false );
		return $report;
	}

	/**
	 * Content rules plus page-level checks on one full document.
	 *
	 * @param string $html Full HTML document.
	 * @return array[]
	 */
	public function evaluate_document( $html ) {
		$findings = array();
		$rules    = $this->plugin->rules();

		foreach ( $this->plugin->scanner()->evaluate_html( $html, 0 )['issues'] as $issue ) {
			$issue      = (array) $issue;
			$rule       = $rules->get( $issue['rule_id'] );
			$findings[] = array(
				'rule_id'      => $issue['rule_id'],
				'title'        => $rule ? $rule->get_title() : $issue['rule_id'],
				'severity'     => $issue['severity'],
				'message'      => $issue['message'],
				'element_html' => (string) $issue['element_html'],
				'wcag'         => $rule ? $rule->get_wcag_criterion() : '',
				'wcag_level'   => $rule ? $rule->get_wcag_level() : '',
			);
		}

		$previous = libxml_use_internal_errors( true );
		$doc      = new \DOMDocument();
		$loaded   = $doc->loadHTML( '<?xml encoding="utf-8"?>' . $html, LIBXML_NONET );
		libxml_clear_errors();
		libxml_use_internal_errors( $previous );
		if ( $loaded ) {
			$findings = array_merge( $findings, PageLevelChecks::evaluate( $doc ) );
		}

		return $findings;
	}

	/**
	 * The stored report, or null.
	 *
	 * @return array|null
	 */
	public static function report() {
		$report = get_option( self::REPORT_OPTION, null );
		return is_array( $report ) ? $report : null;
	}
}
