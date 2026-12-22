<?php
/**
 * Context-aware check for data tables without a caption.
 *
 * Captions are a sufficient technique (H39), not a requirement, so this
 * is a Notice, and only tables where a caption would clearly help are
 * reported: data tables (header cells present, not a layout table) with
 * at least two data rows and no other name or nearby context.
 *
 * @package AssistPress\AssistAccessibility
 */

namespace AssistPress\AssistAccessibility\Scanner\Rules\Tables;

use AssistPress\AssistAccessibility\Scanner\Engine\ScanContext;
use AssistPress\AssistAccessibility\Scanner\Rules\AbstractRule;
use AssistPress\AssistAccessibility\Scanner\Rules\Category;
use AssistPress\AssistAccessibility\Scanner\Rules\Severity;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Rule table-missing-caption: data table without a caption.
 */
final class MissingCaption extends AbstractRule {

	/**
	 * Define the rule's metadata.
	 */
	public function __construct() {
		parent::__construct(
			array(
				'id'                      => 'table-missing-caption',
				'title'                   => __( 'Data table without a caption', 'assist-accessibility' ),
				'description'             => __( 'A data table has no caption or other name, so screen reader users navigating by table do not hear what it contains.', 'assist-accessibility' ),
				'category'                => Category::TABLES,
				'severity'                => Severity::NOTICE,
				'wcag_criterion'          => '1.3.1',
				'wcag_level'              => 'A',
				'remediation'             => __( 'Add a caption that says what the table contains: in the Table block, turn on the caption; in HTML, add a <caption> element as the first child of the table.', 'assist-accessibility' ),
				'automated_limitation'    => __( 'Captions are recommended, not required. Layout tables, tables named with aria-label or aria-labelledby, tables in a figure with a caption, tables directly after a heading, and tables with fewer than two data rows are not reported.', 'assist-accessibility' ),
				'automatic_fix_available' => false,
				'documentation_url'       => 'https://www.w3.org/WAI/WCAG22/Techniques/html/H39',
			)
		);
	}

	/**
	 * Evaluate the rule.
	 *
	 * @param ScanContext $context Scan context.
	 * @return \AssistPress\AssistAccessibility\Scanner\Result\Issue[]
	 */
	public function evaluate( ScanContext $context ) {
		$issues = array();
		$index  = 0;

		foreach ( $context->query( './/table' ) as $table ) {
			++$index;
			$role = strtolower( trim( $table->getAttribute( 'role' ) ) );
			if ( in_array( $role, array( 'presentation', 'none' ), true ) ) {
				continue;
			}
			// Only data tables: header cells present.
			if ( 0 === $context->xpath->query( './/th', $table )->length ) {
				continue;
			}
			// Named or captioned already.
			if ( $context->xpath->query( './caption[normalize-space(.) != ""]', $table )->length
				|| '' !== trim( $table->getAttribute( 'aria-label' ) )
				|| '' !== trim( $table->getAttribute( 'aria-labelledby' ) )
				|| '' !== trim( $table->getAttribute( 'summary' ) ) ) {
				continue;
			}
			// Table block pattern: <figure><table/><figcaption/></figure>.
			$parent = $table->parentNode;
			if ( $parent instanceof \DOMElement && 'figure' === strtolower( $parent->tagName ) && $context->xpath->query( './figcaption[normalize-space(.) != ""]', $parent )->length ) {
				continue;
			}
			// A heading directly before the table (or its figure) gives context.
			$anchor   = ( $parent instanceof \DOMElement && 'figure' === strtolower( $parent->tagName ) ) ? $parent : $table;
			$previous = $anchor->previousSibling;
			while ( $previous && ! ( $previous instanceof \DOMElement ) ) {
				$previous = $previous->previousSibling;
			}
			if ( $previous instanceof \DOMElement && preg_match( '/^h[1-6]$/i', $previous->tagName ) ) {
				continue;
			}
			// Small tables rarely need one.
			$data_rows = 0;
			foreach ( $context->xpath->query( './/tr', $table ) as $row ) {
				if ( $context->xpath->query( './td', $row )->length ) {
					++$data_rows;
				}
			}
			if ( $data_rows < 2 ) {
				continue;
			}

			$issues[] = $this->make_issue(
				__( 'Data table has no caption.', 'assist-accessibility' ),
				'table-missing-caption|' . $index,
				$table,
				array( 'rows' => $data_rows )
			);
		}

		return $issues;
	}
}
