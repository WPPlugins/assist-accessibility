<?php
/**
 * Everything a rule needs to evaluate one scanned content item. Built
 * once per scan and shared by every rule, so the document is parsed a
 * single time.
 *
 * @package AssistPress\AssistAccessibility
 */

namespace AssistPress\AssistAccessibility\Scanner\Engine;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Read-only view of a parsed content item.
 */
final class ScanContext {

	/**
	 * Post ID (0 for ad-hoc HTML evaluation).
	 *
	 * @var int
	 */
	public $post_id;

	/**
	 * Post type.
	 *
	 * @var string
	 */
	public $post_type;

	/**
	 * Post title.
	 *
	 * @var string
	 */
	public $post_title;

	/**
	 * Content type ('post', 'page', a custom post type, 'attachment').
	 *
	 * @var string
	 */
	public $content_type;

	/**
	 * Parsed document.
	 *
	 * @var \DOMDocument
	 */
	public $document;

	/**
	 * The synthetic root <div> the scanned markup was wrapped in.
	 *
	 * @var \DOMElement|null
	 */
	public $root;

	/**
	 * XPath evaluator bound to $document.
	 *
	 * @var \DOMXPath
	 */
	public $xpath;

	/**
	 * Permalink of the content item.
	 *
	 * @var string
	 */
	public $permalink;

	/**
	 * Site/content language, e.g. "en-US".
	 *
	 * @var string
	 */
	public $language;

	/**
	 * Constructor.
	 *
	 * @param int          $post_id    Post ID.
	 * @param string       $post_type  Post type.
	 * @param string       $post_title Post title.
	 * @param \DOMDocument $document   Parsed document from Parser::parse_fragment().
	 * @param string       $permalink  Permalink.
	 * @param string       $language   Content language.
	 */
	public function __construct( $post_id, $post_type, $post_title, \DOMDocument $document, $permalink, $language ) {
		$this->post_id      = (int) $post_id;
		$this->post_type    = (string) $post_type;
		$this->post_title   = (string) $post_title;
		$this->content_type = (string) $post_type;
		$this->document     = $document;
		$this->root         = Parser::root( $document );
		$this->xpath        = new \DOMXPath( $document );
		$this->permalink    = (string) $permalink;
		$this->language     = (string) $language;
	}

	/**
	 * Run an XPath query against the scanned markup.
	 *
	 * The whole document is used as the context node rather than the
	 * wrapper <div>: the document contains nothing but the scanned
	 * content, and a stray closing tag in post content can push later
	 * elements outside the wrapper (they must still be checked).
	 *
	 * @param string $query XPath expression, relative (".//img") or absolute.
	 * @return \DOMNodeList
	 */
	public function query( $query ) {
		$result = $this->xpath->query( $query, $this->document );

		if ( false === $result ) {
			// Invalid expression: return a genuine, safely iterable empty list
			// (DOMNodeList has no public constructor).
			$result = $this->xpath->query( '/descendant::*[false()]' );
		}

		return $result;
	}
}
