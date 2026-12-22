<?php
/**
 * Flags <th> header cells with no text content -- an empty header
 * provides no relationship information to screen reader users
 * navigating the table by cell.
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
 * Rule table-empty-header-cell: empty table header cell.
 */
final class EmptyHeaderCell extends AbstractRule {

	/**
	 * Define the rule's metadata.
	 */
	public function __construct() {
		parent::__construct(
			array(
				'id'                      => 'table-empty-header-cell',
				'title'                   => __( 'Empty table header cell', 'assist-accessibility' ),
				'description'             => __( 'A <th> header cell has no text content, so it announces nothing when a screen reader reports the row/column heading for a data cell.', 'assist-accessibility' ),
				'category'                => Category::TABLES,
				'severity'                => Severity::WARNING,
				'wcag_criterion'          => '1.3.1',
				'wcag_level'              => 'A',
				'remediation'             => __( 'Add header text, or use a <td> instead if the cell genuinely has no heading role.', 'assist-accessibility' ),
				'automated_limitation'    => __( 'An empty header is visually empty too, so sighted users also get no header for that column or row: a usability problem more than a mismatch between what is seen and what is announced, hence a warning. The top-left corner cell of a two-way table is not reported. Confirm the column or row needs a header before adding one.', 'assist-accessibility' ),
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

		foreach ( $context->query( './/th[normalize-space(.)="" and not(*)]' ) as $cell ) {
			if ( '' !== trim( $cell->getAttribute( 'aria-label' ) ) || '' !== trim( $cell->getAttribute( 'title' ) ) ) {
				continue;
			}

			$row       = $cell->parentNode;
			$row_index = 0;
			$col_index = 0;

			if ( $row instanceof \DOMElement ) {
				foreach ( $row->childNodes as $sibling ) {
					if ( $sibling === $cell ) {
						break;
					}
					if ( $sibling instanceof \DOMElement && in_array( strtolower( $sibling->tagName ), array( 'td', 'th' ), true ) ) {
						++$col_index;
					}
				}
				// Row position relative to the whole table (thead + tbody + tfoot).
				$table = $row->parentNode;
				while ( $table && ! ( $table instanceof \DOMElement && 'table' === strtolower( $table->tagName ) ) ) {
					$table = $table->parentNode;
				}
				if ( $table instanceof \DOMElement ) {
					foreach ( $table->getElementsByTagName( 'tr' ) as $table_row ) {
						if ( $table_row === $row ) {
							break;
						}
						++$row_index;
					}
				}
			}

			// The top-left "corner" cell of a two-way table is commonly and
			// legitimately empty; flagging it would be noise.
			if ( 0 === $row_index && 0 === $col_index ) {
				continue;
			}

			$issues[] = $this->make_issue(
				__( 'Empty table header cell.', 'assist-accessibility' ),
				'table-empty-header-cell|r' . $row_index . 'c' . $col_index,
				$cell
			);
		}

		return $issues;
	}
}
