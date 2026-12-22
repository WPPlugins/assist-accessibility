<?php
/**
 * Small rendering helpers shared by the admin screens. Every helper
 * escapes its own output.
 *
 * @package AssistPress\AssistAccessibility
 */

namespace AssistPress\AssistAccessibility\Admin;

use AssistPress\AssistAccessibility\Scanner\Rules\Severity;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * View helpers.
 */
final class View {

	/**
	 * URL of a plugin admin page.
	 *
	 * @param string $slug Page slug.
	 * @param array  $args Query args.
	 * @return string
	 */
	public static function page_url( $slug, array $args = array() ) {
		return add_query_arg( array_merge( array( 'page' => $slug ), $args ), admin_url( 'admin.php' ) );
	}

	/**
	 * Severity badge. The text label is always present, so severity is
	 * never conveyed by colour alone.
	 *
	 * @param string $severity Severity key.
	 * @return string HTML.
	 */
	public static function severity_badge( $severity ) {
		$labels = Severity::labels();
		$label  = isset( $labels[ $severity ] ) ? $labels[ $severity ] : $severity;
		return sprintf(
			'<span class="assist-a11y-badge assist-a11y-badge--%1$s">%2$s</span>',
			esc_attr( sanitize_html_class( $severity ) ),
			esc_html( $label )
		);
	}

	/**
	 * Issue status labels.
	 *
	 * @return array<string,string>
	 */
	public static function status_labels() {
		return array(
			'open'      => __( 'Open', 'assist-accessibility' ),
			'dismissed' => __( 'Dismissed', 'assist-accessibility' ),
			'resolved'  => __( 'Fixed (no longer detected)', 'assist-accessibility' ),
		);
	}

	/**
	 * Dismissal reason labels.
	 *
	 * @return array<string,string>
	 */
	public static function dismissal_reason_labels() {
		return array(
			'false_positive'       => __( 'False positive', 'assist-accessibility' ),
			'remediated'           => __( 'Remediated (reopens if detected again)', 'assist-accessibility' ),
			'confirmed_accessible' => __( 'Reviewed and confirmed accessible', 'assist-accessibility' ),
			'not_applicable'       => __( 'Not applicable', 'assist-accessibility' ),
		);
	}

	/**
	 * Format a stored GMT datetime in the site's timezone.
	 *
	 * @param string|null $gmt_datetime "Y-m-d H:i:s" in GMT.
	 * @return string
	 */
	public static function datetime( $gmt_datetime ) {
		if ( empty( $gmt_datetime ) || '0000-00-00 00:00:00' === $gmt_datetime ) {
			return '—';
		}
		return get_date_from_gmt( $gmt_datetime, get_option( 'date_format' ) . ' ' . get_option( 'time_format' ) );
	}

	/**
	 * Format a Unix timestamp in the site's timezone.
	 *
	 * @param int $timestamp Timestamp.
	 * @return string
	 */
	public static function timestamp( $timestamp ) {
		if ( ! $timestamp ) {
			return '—';
		}
		return wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), (int) $timestamp );
	}

	/**
	 * Plain-text summary of open issue counts, e.g. "2 errors, 1 warning".
	 *
	 * @param array $counts Severity => count.
	 * @return string Empty string when there are no open issues.
	 */
	public static function counts_summary( array $counts ) {
		$parts = array();
		$map   = array(
			/* translators: %s: number of errors. */
			'error'         => _n_noop( '%s error', '%s errors', 'assist-accessibility' ),
			/* translators: %s: number of warnings. */
			'warning'       => _n_noop( '%s warning', '%s warnings', 'assist-accessibility' ),
			/* translators: %s: number of notices. */
			'notice'        => _n_noop( '%s notice', '%s notices', 'assist-accessibility' ),
			/* translators: %s: number of manual review items. */
			'manual_review' => _n_noop( '%s to review', '%s to review', 'assist-accessibility' ),
		);

		foreach ( $map as $severity => $noop ) {
			$count = isset( $counts[ $severity ] ) ? (int) $counts[ $severity ] : 0;
			if ( $count > 0 ) {
				$parts[] = sprintf( translate_nooped_plural( $noop, $count, 'assist-accessibility' ), number_format_i18n( $count ) );
			}
		}

		return implode( ', ', $parts );
	}

	/**
	 * Print an admin notice.
	 *
	 * @param string $message Message (plain text).
	 * @param string $type    success|warning|error|info.
	 * @return void
	 */
	public static function notice( $message, $type = 'success' ) {
		printf(
			'<div class="notice notice-%1$s is-dismissible"><p>%2$s</p></div>',
			esc_attr( $type ),
			esc_html( $message )
		);
	}

	/**
	 * Print the notice for a redirect result code (?assist_a11y_notice=...).
	 *
	 * @return void
	 */
	public static function render_result_notice() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Display-only: maps an allow-listed code to a message.
		$code = isset( $_GET['assist_a11y_notice'] ) ? sanitize_key( wp_unslash( $_GET['assist_a11y_notice'] ) ) : '';
		if ( '' === $code ) {
			return;
		}

		$messages = array(
			'dismissed'       => array( __( 'Issue dismissed.', 'assist-accessibility' ), 'success' ),
			'bulk_dismissed'  => array( __( 'Selected issues dismissed.', 'assist-accessibility' ), 'success' ),
			'reopened'        => array( __( 'Issue reopened.', 'assist-accessibility' ), 'success' ),
			'bulk_reopened'   => array( __( 'Selected issues reopened.', 'assist-accessibility' ), 'success' ),
			'alt_saved'       => array( __( 'Alt text saved.', 'assist-accessibility' ), 'success' ),
			'rendered_done'   => array( __( 'Rendered page check finished. Results are below.', 'assist-accessibility' ), 'success' ),
			'review_saved'    => array( __( 'Manual review saved.', 'assist-accessibility' ), 'success' ),
			'statement_page'  => array( __( 'Draft statement page created. Review and edit it before publishing.', 'assist-accessibility' ), 'success' ),
			'scanned'         => array( __( 'Scan complete.', 'assist-accessibility' ), 'success' ),
			'background'      => array( __( 'Full-site scan started in the background. It continues via WP-Cron while the site gets traffic.', 'assist-accessibility' ), 'info' ),
			'issues_reset'    => array( __( 'All scan results were deleted.', 'assist-accessibility' ), 'success' ),
			'review_reset'    => array( __( 'All manual review answers were deleted.', 'assist-accessibility' ), 'success' ),
			'settings_reset'  => array( __( 'Settings restored to their defaults.', 'assist-accessibility' ), 'success' ),
			'diagnostics_on'  => array( __( 'Front-end diagnostics turned on for your account.', 'assist-accessibility' ), 'success' ),
			'diagnostics_off' => array( __( 'Front-end diagnostics turned off for your account.', 'assist-accessibility' ), 'success' ),
			'error'           => array( __( 'The action could not be completed. Please try again.', 'assist-accessibility' ), 'error' ),
			'nothing'         => array( __( 'Nothing was selected.', 'assist-accessibility' ), 'warning' ),
		);

		if ( isset( $messages[ $code ] ) ) {
			self::notice( $messages[ $code ][0], $messages[ $code ][1] );
		}
	}

	/**
	 * Nonce + referer hidden fields WITHOUT an id attribute.
	 *
	 * WordPress's wp_nonce_field() always prints id="_wpnonce", which duplicates the id
	 * on every screen with more than one form. check_admin_referer() reads
	 * the field by name, so the id is not needed.
	 *
	 * @param string $action Nonce action.
	 * @return string HTML.
	 */
	public static function nonce_fields_html( $action ) {
		return sprintf( '<input type="hidden" name="_wpnonce" value="%s">', esc_attr( wp_create_nonce( $action ) ) )
			. wp_referer_field( false );
	}

	/**
	 * Print nonce_fields_html().
	 *
	 * @param string $action Nonce action.
	 * @return void
	 */
	public static function nonce_fields( $action ) {
		echo self::nonce_fields_html( $action ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in nonce_fields_html(); wp_referer_field() escapes its value.
	}

	/**
	 * Standard "what automated results mean" note.
	 *
	 * @return void
	 */
	public static function automated_testing_note() {
		echo '<p class="assist-a11y-note">' . esc_html__( 'Automated checks can detect only some accessibility barriers, and some findings need human judgement. A clean result does not mean content is accessible or conforms to WCAG; combine these checks with manual review and testing with assistive technology.', 'assist-accessibility' ) . '</p>';
	}

	/**
	 * Render a template from templates/admin/.
	 *
	 * @param string $name Template name without extension.
	 * @param array  $view Variables for the template (available as $view).
	 * @return void
	 */
	public static function template( $name, array $view = array() ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed -- $view is read by the included template.
		$file = ASSIST_ACCESSIBILITY_PATH . 'templates/admin/' . sanitize_file_name( $name ) . '.php';
		if ( is_readable( $file ) ) {
			include $file;
		}
	}
}
