<?php
/**
 * Flags tables that look like genuine data tables (more than one row
 * and more than one column) but contain no <th> header cells at all,
 * so screen reader users have no row/column relationships announced.
 *
 * Deliberately does not flag single-row or single-column tables,
 * since those are frequently used for layout rather than tabular
 * data, and a missing caption is never flagged on its own -- per the
 * plugin's false-positive guidance, that alone is not a failure.
 *
 * @package AssistPress\AssistAccessibility
 */

namespace AssistPress\AssistAccessibility\Scanner\Rules\Tables;

use AssistPress\AssistAccessibility\Scanner\Rules\AbstractRule;
use AssistPress\AssistAccessibility\Scanner\Rules\Category;
use AssistPress\AssistAccessibility\Scanner\Rules\Severity;
use AssistPress\AssistAccessibility\Scanner\Engine\ScanContext;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Rule table-missing-headers: table without header cells.
 */
final class MissingHeaderCells extends AbstractRule {

	/**
	 * Define the rule's metadata.
	 */
	public function __construct() {
		parent::__construct(
			array(
				'id'                      => 'table-missing-headers',
				'title'                   => __( 'Table without header cells', 'assist-accessibility' ),
				'description'             => __( 'A table with more than one row and more than one column has no <th> header cells, so screen readers cannot announce row/column relationships as a user moves between cells.', 'assist-accessibility' ),
				'category'                => Category::TABLES,
				'severity'                => Severity::WARNING,
				'wcag_criterion'          => '1.3.1',
				'wcag_level'              => 'A',
				'remediation'             => __( 'Mark the first row and/or column as <th> header cells with an appropriate scope attribute.', 'assist-accessibility' ),
				'automated_limitation'    => __( 'This cannot reliably tell a genuine data table apart from a table used purely for visual layout, so it is a warning to review rather than an automatic error.', 'assist-accessibility' ),
				'automatic_fix_available' => false,
				'documentation_url'       => 'https://www.w3.org/WAI/WCAG22/Understanding/info-and-relationships.html',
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

		foreach ( $context->query( './/table' ) as $table ) {
			// Tables explicitly marked presentational are layout, not data.
			$role = strtolower( trim( $table->getAttribute( 'role' ) ) );
			if ( 'presentation' === $role || 'none' === $role ) {
				continue;
			}

			$rows = $table->getElementsByTagName( 'tr' );
			if ( $rows->length < 2 ) {
				continue;
			}

			$max_cols = 0;
			foreach ( $rows as $row ) {
				$cell_count = $row->getElementsByTagName( 'td' )->length + $row->getElementsByTagName( 'th' )->length;
				$max_cols   = max( $max_cols, $cell_count );
			}
			if ( $max_cols < 2 ) {
				continue;
			}

			if ( 0 === $table->getElementsByTagName( 'th' )->length ) {
				$first_row = trim( (string) preg_replace( '/\s+/u', ' ', $rows->item( 0 )->textContent ) );
				$issues[]  = $this->make_issue(
					__( 'Table has multiple rows and columns but no header cells.', 'assist-accessibility' ),
					'table-missing-headers|' . substr( md5( $first_row ), 0, 12 ),
					$table,
					array(
						'rows' => $rows->length,
						'cols' => $max_cols,
					)
				);
			}
		}

		return $issues;
	}
}
