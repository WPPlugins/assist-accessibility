<?php
/**
 * Builds an accessibility statement from the site owner's answers.
 *
 * The wording follows the structure of the W3C WAI statement guidance.
 * It only states what the owner selected: it never claims legal
 * compliance (ADA, EN 301 549, etc.), and "fully conformant" appears only
 * if the owner explicitly chose that status.
 *
 * @package AssistPress\AssistAccessibility
 */

namespace AssistPress\AssistAccessibility\Statement;

use AssistPress\AssistAccessibility\Support\Options;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Accessibility statement text generator.
 */
final class StatementGenerator {

	/**
	 * Conformance status labels.
	 *
	 * @return array<string,string>
	 */
	public static function status_labels() {
		return array(
			'not_assessed' => __( 'Not yet assessed', 'assist-accessibility' ),
			'partial'      => __( 'Partially conformant', 'assist-accessibility' ),
			'non'          => __( 'Not conformant', 'assist-accessibility' ),
			'full'         => __( 'Fully conformant', 'assist-accessibility' ),
		);
	}

	/**
	 * Standard labels.
	 *
	 * @return array<string,string>
	 */
	public static function standard_labels() {
		return array(
			'wcag22' => 'WCAG 2.2',
			'wcag21' => 'WCAG 2.1',
		);
	}

	/**
	 * Assessment method labels.
	 *
	 * @return array<string,string>
	 */
	public static function method_labels() {
		return array(
			'self'         => __( 'Self-evaluation by our own team', 'assist-accessibility' ),
			'external'     => __( 'Evaluation by an external accessibility specialist', 'assist-accessibility' ),
			'automated'    => __( 'Automated testing tools, which can detect only some types of accessibility barriers', 'assist-accessibility' ),
			'user_testing' => __( 'Testing with people with disabilities', 'assist-accessibility' ),
		);
	}

	/**
	 * Generate the statement as an ordered list of sections.
	 *
	 * @param array $s Sanitized statement settings.
	 * @return array[] Each: array( 'heading' => string, 'paragraphs' => string[], 'list' => string[] ).
	 */
	public static function sections( array $s ) {
		$s            = array_merge( Options::defaults()['statement'], $s );
		$organization = '' !== trim( (string) $s['organization_name'] ) ? $s['organization_name'] : (string) get_bloginfo( 'name' );
		$website      = '' !== trim( (string) $s['website_url'] ) ? $s['website_url'] : home_url( '/' );
		$standards    = self::standard_labels();
		$standard     = isset( $standards[ $s['standard'] ] ) ? $standards[ $s['standard'] ] : 'WCAG 2.2';
		$level        = in_array( $s['target_level'], array( 'A', 'AA', 'AAA' ), true ) ? $s['target_level'] : 'AA';
		$sections     = array();

		$sections[] = array(
			'heading'    => __( 'Our commitment', 'assist-accessibility' ),
			'paragraphs' => array(
				sprintf(
					/* translators: 1: organization name, 2: website address. */
					__( '%1$s is committed to making %2$s accessible to as many people as possible, including people with disabilities.', 'assist-accessibility' ),
					$organization,
					$website
				),
			),
			'list'       => array(),
		);

		switch ( $s['conformance_status'] ) {
			case 'full':
				/* translators: 1: website, 2: standard, e.g. "WCAG 2.2", 3: level, e.g. "AA". */
				$status_text = __( '%1$s is fully conformant with %2$s level %3$s. Fully conformant means that the content fully conforms to the standard without any exceptions.', 'assist-accessibility' );
				break;
			case 'partial':
				/* translators: 1: website, 2: standard, 3: level. */
				$status_text = __( '%1$s is partially conformant with %2$s level %3$s. Partially conformant means that some parts of the content do not fully conform to the standard.', 'assist-accessibility' );
				break;
			case 'non':
				/* translators: 1: website, 2: standard, 3: level. */
				$status_text = __( '%1$s is not yet conformant with %2$s level %3$s. Some content does not conform to the standard, and we are working to fix this.', 'assist-accessibility' );
				break;
			default:
				/* translators: 1: website, 2: standard, 3: level. */
				$status_text = __( 'The conformance of %1$s with %2$s level %3$s has not yet been fully assessed. We are working towards meeting this standard.', 'assist-accessibility' );
		}

		$sections[] = array(
			'heading'    => __( 'Conformance status', 'assist-accessibility' ),
			'paragraphs' => array(
				sprintf(
					/* translators: %s: standard name, e.g. "WCAG 2.2". */
					__( 'The Web Content Accessibility Guidelines (%s) define requirements for designers and developers to improve accessibility for people with disabilities.', 'assist-accessibility' ),
					$standard
				),
				sprintf( $status_text, $website, $standard, $level ),
			),
			'list'       => array(),
		);

		$limitations = self::lines( $s['known_limitations'] );
		if ( $limitations ) {
			$sections[] = array(
				'heading'    => __( 'Known limitations', 'assist-accessibility' ),
				'paragraphs' => array( __( 'Despite our efforts, some content may not yet be fully accessible. These are the known limitations:', 'assist-accessibility' ) ),
				'list'       => $limitations,
			);
		}

		$method_labels = self::method_labels();
		$methods       = array();
		foreach ( (array) $s['assessment_methods'] as $method ) {
			if ( isset( $method_labels[ $method ] ) ) {
				$methods[] = $method_labels[ $method ];
			}
		}
		if ( $methods ) {
			$sections[] = array(
				'heading'    => __( 'How we assessed accessibility', 'assist-accessibility' ),
				'paragraphs' => array( __( 'We assessed the accessibility of this website using the following approaches:', 'assist-accessibility' ) ),
				'list'       => $methods,
			);
		}

		$contact = array();
		if ( '' !== (string) $s['contact_email'] ) {
			/* translators: %s: email address. */
			$contact[] = sprintf( __( 'Email: %s', 'assist-accessibility' ), $s['contact_email'] );
		}
		if ( '' !== (string) $s['contact_phone'] ) {
			/* translators: %s: phone number. */
			$contact[] = sprintf( __( 'Phone: %s', 'assist-accessibility' ), $s['contact_phone'] );
		}
		foreach ( self::lines( $s['contact_other'] ) as $line ) {
			$contact[] = $line;
		}

		$feedback = array( __( 'We welcome your feedback on the accessibility of this website. If you encounter an accessibility barrier, please let us know:', 'assist-accessibility' ) );
		if ( ! $contact ) {
			$feedback = array( __( 'We welcome your feedback on the accessibility of this website. If you encounter an accessibility barrier, please contact us.', 'assist-accessibility' ) );
		}
		if ( '' !== (string) $s['response_time'] ) {
			$feedback[] = sprintf(
				/* translators: %s: response time, e.g. "5 business days". */
				__( 'We try to respond to feedback within %s.', 'assist-accessibility' ),
				$s['response_time']
			);
		}

		$sections[] = array(
			'heading'    => __( 'Feedback', 'assist-accessibility' ),
			'paragraphs' => $feedback,
			'list'       => $contact,
		);

		$extra = self::lines( $s['additional_info'] );
		if ( $extra ) {
			$sections[] = array(
				'heading'    => __( 'Additional information', 'assist-accessibility' ),
				'paragraphs' => $extra,
				'list'       => array(),
			);
		}

		if ( '' !== (string) $s['statement_date'] ) {
			$timestamp  = strtotime( $s['statement_date'] . ' 12:00:00' );
			$sections[] = array(
				'heading'    => __( 'Date of this statement', 'assist-accessibility' ),
				'paragraphs' => array(
					sprintf(
						/* translators: %s: date. */
						__( 'This statement was last reviewed on %s.', 'assist-accessibility' ),
						$timestamp ? wp_date( (string) get_option( 'date_format', 'F j, Y' ), $timestamp ) : $s['statement_date']
					),
				),
				'list'       => array(),
			);
		}

		return $sections;
	}

	/**
	 * Render as plain HTML (for the preview and copy box).
	 *
	 * @param array $s Statement settings.
	 * @return string Escaped HTML.
	 */
	public static function to_html( array $s ) {
		$html = '';
		foreach ( self::sections( $s ) as $section ) {
			$html .= '<h2>' . esc_html( $section['heading'] ) . "</h2>\n";
			foreach ( $section['paragraphs'] as $paragraph ) {
				$html .= '<p>' . esc_html( $paragraph ) . "</p>\n";
			}
			if ( $section['list'] ) {
				$html .= "<ul>\n";
				foreach ( $section['list'] as $item ) {
					$html .= '<li>' . esc_html( $item ) . "</li>\n";
				}
				$html .= "</ul>\n";
			}
		}
		return $html;
	}

	/**
	 * Render as serialized block markup, so the created draft page is
	 * editable block by block in the editor.
	 *
	 * @param array $s Statement settings.
	 * @return string
	 */
	public static function to_blocks( array $s ) {
		$blocks = array();
		foreach ( self::sections( $s ) as $section ) {
			$blocks[] = "<!-- wp:heading -->\n<h2 class=\"wp-block-heading\">" . esc_html( $section['heading'] ) . "</h2>\n<!-- /wp:heading -->";
			foreach ( $section['paragraphs'] as $paragraph ) {
				$blocks[] = "<!-- wp:paragraph -->\n<p>" . esc_html( $paragraph ) . "</p>\n<!-- /wp:paragraph -->";
			}
			if ( $section['list'] ) {
				$items = array();
				foreach ( $section['list'] as $item ) {
					$items[] = "<!-- wp:list-item -->\n<li>" . esc_html( $item ) . "</li>\n<!-- /wp:list-item -->";
				}
				$blocks[] = "<!-- wp:list -->\n<ul class=\"wp-block-list\">" . implode( "\n", $items ) . "</ul>\n<!-- /wp:list -->";
			}
		}
		return implode( "\n\n", $blocks );
	}

	/**
	 * Split a textarea value into non-empty trimmed lines.
	 *
	 * @param string $text Text.
	 * @return string[]
	 */
	private static function lines( $text ) {
		return array_values( array_filter( array_map( 'trim', preg_split( '/\r\n|\r|\n/', (string) $text ) ) ) );
	}
}
