<?php
/**
 * Manual review checklist template.
 *
 * @package AssistPress\AssistAccessibility
 *
 * @var array $view Prepared by ManualReviewPage::render_body().
 */

use AssistPress\AssistAccessibility\Admin\View;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$assist_accessibility_statuses = array(
	'not_reviewed'    => __( 'Not reviewed', 'assist-accessibility' ),
	'pass'            => __( 'Pass', 'assist-accessibility' ),
	'needs_attention' => __( 'Needs attention', 'assist-accessibility' ),
	'not_applicable'  => __( 'Not applicable', 'assist-accessibility' ),
);
$assist_accessibility_summary  = $view['summary'];
?>
<p><?php esc_html_e( 'Many accessibility requirements can only be checked by a person: using a keyboard, zooming, listening with a screen reader, watching media. Record the result of each check here; the progress feeds the Dashboard and Reports.', 'assist-accessibility' ); ?></p>
<p>
	<?php
	echo esc_html(
		sprintf(
			/* translators: 1: reviewed, 2: total, 3: pass, 4: needs attention, 5: not applicable. */
			__( 'Progress: %1$s of %2$s reviewed (pass %3$s, needs attention %4$s, not applicable %5$s).', 'assist-accessibility' ),
			number_format_i18n( $assist_accessibility_summary['total'] - $assist_accessibility_summary['not_reviewed'] ),
			number_format_i18n( $assist_accessibility_summary['total'] ),
			number_format_i18n( $assist_accessibility_summary['pass'] ),
			number_format_i18n( $assist_accessibility_summary['needs_attention'] ),
			number_format_i18n( $assist_accessibility_summary['not_applicable'] )
		)
	);
	?>
</p>

<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="assist-a11y-review">
	<input type="hidden" name="action" value="assist_a11y_save_review">
	<?php View::nonce_fields( 'assist_a11y_save_review' ); ?>

	<?php foreach ( $view['categories'] as $assist_accessibility_category => $assist_accessibility_category_label ) : ?>
		<?php
		if ( empty( $view['items'][ $assist_accessibility_category ] ) ) {
			continue;
		}
		?>
		<section class="assist-a11y-panel" aria-labelledby="<?php echo esc_attr( 'assist-a11y-cat-' . $assist_accessibility_category ); ?>">
			<h2 id="<?php echo esc_attr( 'assist-a11y-cat-' . $assist_accessibility_category ); ?>"><?php echo esc_html( $assist_accessibility_category_label ); ?></h2>

			<?php foreach ( $view['items'][ $assist_accessibility_category ] as $assist_accessibility_item ) : ?>
				<?php
				$assist_accessibility_key    = $assist_accessibility_item['key'];
				$assist_accessibility_field  = str_replace( '.', '__', $assist_accessibility_key );
				$assist_accessibility_row    = isset( $view['stored'][ $assist_accessibility_key ] ) ? $view['stored'][ $assist_accessibility_key ] : null;
				$assist_accessibility_status = $assist_accessibility_row ? $assist_accessibility_row->status : 'not_reviewed';
				$assist_accessibility_dom_id = 'assist-a11y-review-' . sanitize_html_class( $assist_accessibility_field );
				?>
				<fieldset class="assist-a11y-review__item" aria-describedby="<?php echo esc_attr( $assist_accessibility_dom_id . '-help' ); ?>">
					<legend>
						<strong><?php echo esc_html( $assist_accessibility_item['label'] ); ?></strong>
						<span class="assist-a11y-muted">
							<?php
							/* translators: 1: success criterion, 2: level. */
							echo esc_html( sprintf( __( 'WCAG %1$s (%2$s)', 'assist-accessibility' ), $assist_accessibility_item['wcag'], $assist_accessibility_item['level'] ) );
							?>
						</span>
					</legend>
					<p class="description" id="<?php echo esc_attr( $assist_accessibility_dom_id . '-help' ); ?>"><?php echo esc_html( $assist_accessibility_item['help'] ); ?></p>
					<div class="assist-a11y-review__options">
						<?php foreach ( $assist_accessibility_statuses as $assist_accessibility_value => $assist_accessibility_label ) : ?>
							<label>
								<input type="radio" name="review[<?php echo esc_attr( $assist_accessibility_field ); ?>][status]" value="<?php echo esc_attr( $assist_accessibility_value ); ?>" <?php checked( $assist_accessibility_status, $assist_accessibility_value ); ?>>
								<?php echo esc_html( $assist_accessibility_label ); ?>
							</label>
						<?php endforeach; ?>
					</div>
					<p>
						<label for="<?php echo esc_attr( $assist_accessibility_dom_id . '-note' ); ?>"><?php esc_html_e( 'Notes', 'assist-accessibility' ); ?><span class="screen-reader-text">: <?php echo esc_html( $assist_accessibility_item['label'] ); ?></span></label><br>
						<textarea id="<?php echo esc_attr( $assist_accessibility_dom_id . '-note' ); ?>" name="review[<?php echo esc_attr( $assist_accessibility_field ); ?>][note]" rows="2" class="large-text"><?php echo esc_textarea( $assist_accessibility_row ? $assist_accessibility_row->note : '' ); ?></textarea>
					</p>
					<?php if ( $assist_accessibility_row && 'not_reviewed' !== $assist_accessibility_row->status ) : ?>
						<p class="assist-a11y-muted">
							<?php
							echo esc_html(
								sprintf(
									/* translators: 1: user, 2: date. */
									__( 'Last updated by %1$s on %2$s', 'assist-accessibility' ),
									isset( $view['users'][ $assist_accessibility_row->updated_by ] ) && '' !== $view['users'][ $assist_accessibility_row->updated_by ] ? $view['users'][ $assist_accessibility_row->updated_by ] : __( 'unknown user', 'assist-accessibility' ),
									View::datetime( $assist_accessibility_row->updated_at )
								)
							);
							?>
						</p>
					<?php endif; ?>
				</fieldset>
			<?php endforeach; ?>
		</section>
	<?php endforeach; ?>

	<?php submit_button( __( 'Save manual review', 'assist-accessibility' ), 'primary', 'submit', true, array( 'id' => 'assist-a11y-review-submit' ) ); ?>
</form>
