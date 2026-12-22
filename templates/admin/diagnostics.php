<?php
/**
 * Diagnostic Tools template.
 *
 * @package AssistPress\AssistAccessibility
 *
 * @var array $view Prepared by DiagnosticsPage::render_body().
 */

use AssistPress\AssistAccessibility\Admin\View;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$assist_accessibility_result = $view['result'];
$assist_accessibility_rows   = array(
	'aa_normal'  => array( __( 'Normal text', 'assist-accessibility' ), 'AA', '4.5:1', '1.4.3' ),
	'aa_large'   => array( __( 'Large text', 'assist-accessibility' ), 'AA', '3:1', '1.4.3' ),
	'aaa_normal' => array( __( 'Normal text', 'assist-accessibility' ), 'AAA', '7:1', '1.4.6' ),
	'aaa_large'  => array( __( 'Large text', 'assist-accessibility' ), 'AAA', '4.5:1', '1.4.6' ),
	'non_text'   => array( __( 'User interface components and graphics', 'assist-accessibility' ), 'AA', '3:1', '1.4.11' ),
);
?>
<section class="assist-a11y-panel" aria-labelledby="assist-a11y-contrast-heading">
	<h2 id="assist-a11y-contrast-heading"><?php esc_html_e( 'Contrast Checker', 'assist-accessibility' ); ?></h2>
	<p><?php esc_html_e( 'Calculates the WCAG contrast ratio between two colours. Everything is computed on this site; no colours are sent anywhere.', 'assist-accessibility' ); ?></p>

	<form method="get" class="assist-a11y-contrast" data-assist-a11y-contrast>
		<input type="hidden" name="page" value="assist-accessibility-diagnostics">
		<div class="assist-a11y-contrast__inputs">
			<p>
				<label for="assist-a11y-fg"><?php esc_html_e( 'Text colour', 'assist-accessibility' ); ?></label><br>
				<input type="text" id="assist-a11y-fg" name="fg" class="code" value="<?php echo esc_attr( $view['foreground'] ); ?>" pattern="#?([0-9a-fA-F]{3}){1,2}" spellcheck="false" autocomplete="off" data-assist-a11y-color="fg">
				<input type="color" value="<?php echo esc_attr( strlen( $view['foreground'] ) === 7 ? $view['foreground'] : '#1e1b4b' ); ?>" data-assist-a11y-picker="fg" aria-label="<?php esc_attr_e( 'Pick text colour', 'assist-accessibility' ); ?>">
			</p>
			<p>
				<label for="assist-a11y-bg"><?php esc_html_e( 'Background colour', 'assist-accessibility' ); ?></label><br>
				<input type="text" id="assist-a11y-bg" name="bg" class="code" value="<?php echo esc_attr( $view['background'] ); ?>" pattern="#?([0-9a-fA-F]{3}){1,2}" spellcheck="false" autocomplete="off" data-assist-a11y-color="bg">
				<input type="color" value="<?php echo esc_attr( strlen( $view['background'] ) === 7 ? $view['background'] : '#ffffff' ); ?>" data-assist-a11y-picker="bg" aria-label="<?php esc_attr_e( 'Pick background colour', 'assist-accessibility' ); ?>">
			</p>
			<p><button type="submit" class="button"><?php esc_html_e( 'Check contrast', 'assist-accessibility' ); ?></button></p>
		</div>

		<div class="assist-a11y-contrast__preview" data-assist-a11y-preview style="<?php echo esc_attr( 'color:' . $view['foreground'] . ';background-color:' . $view['background'] ); ?>">
			<p class="assist-a11y-contrast__sample-normal"><?php esc_html_e( 'Normal text sample (16px)', 'assist-accessibility' ); ?></p>
			<p class="assist-a11y-contrast__sample-large"><?php esc_html_e( 'Large text sample (24px)', 'assist-accessibility' ); ?></p>
		</div>

		<p class="assist-a11y-contrast__ratio" data-assist-a11y-ratio aria-live="polite">
			<?php
			if ( $assist_accessibility_result ) {
				/* translators: %s: contrast ratio, e.g. "4.54:1". */
				echo esc_html( sprintf( __( 'Contrast ratio %s', 'assist-accessibility' ), $assist_accessibility_result['display'] ) );
			} else {
				esc_html_e( 'Enter two valid hex colours, for example #1E1B4B and #FFFFFF.', 'assist-accessibility' );
			}
			?>
		</p>

		<table class="widefat striped assist-a11y-table assist-a11y-contrast__results">
			<caption class="screen-reader-text"><?php esc_html_e( 'WCAG contrast requirements for this colour pair', 'assist-accessibility' ); ?></caption>
			<thead>
				<tr>
					<th scope="col"><?php esc_html_e( 'Content', 'assist-accessibility' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Level', 'assist-accessibility' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Required', 'assist-accessibility' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Criterion', 'assist-accessibility' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Result', 'assist-accessibility' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( $assist_accessibility_rows as $assist_accessibility_key => $assist_accessibility_row ) : ?>
					<?php $assist_accessibility_pass = $assist_accessibility_result && $assist_accessibility_result[ $assist_accessibility_key ]; ?>
					<tr>
						<th scope="row"><?php echo esc_html( $assist_accessibility_row[0] ); ?></th>
						<td><?php echo esc_html( $assist_accessibility_row[1] ); ?></td>
						<td><?php echo esc_html( $assist_accessibility_row[2] ); ?></td>
						<td><?php echo esc_html( $assist_accessibility_row[3] ); ?></td>
						<td data-assist-a11y-result="<?php echo esc_attr( $assist_accessibility_key ); ?>">
							<span class="assist-a11y-result assist-a11y-result--<?php echo $assist_accessibility_pass ? 'pass' : 'fail'; ?>">
								<?php $assist_accessibility_pass ? esc_html_e( 'Pass', 'assist-accessibility' ) : esc_html_e( 'Fail', 'assist-accessibility' ); ?>
							</span>
						</td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
		<p class="description"><?php esc_html_e( 'Large text means at least 24px, or at least 18.66px (14pt) bold. Ratios are truncated, never rounded up: 4.49:1 fails a 4.5:1 requirement. Colours over images or gradients must be checked at their worst point.', 'assist-accessibility' ); ?></p>
	</form>
</section>

<section class="assist-a11y-panel" aria-labelledby="assist-a11y-frontend-heading">
	<h2 id="assist-a11y-frontend-heading"><?php esc_html_e( 'Front-end diagnostics', 'assist-accessibility' ); ?></h2>
	<p><?php esc_html_e( 'Runs checks in your browser on the fully rendered page, including the theme header, menus, widgets, shortcodes and dynamic blocks that content scans cannot see. Results appear in a panel that only you can see; visitors are never affected, and nothing is stored or sent anywhere.', 'assist-accessibility' ); ?></p>

	<?php if ( ! $view['enabled'] ) : ?>
		<p>
			<?php esc_html_e( 'Front-end diagnostics are turned off for this site.', 'assist-accessibility' ); ?>
			<a href="<?php echo esc_url( $view['settings_url'] ); ?>"><?php esc_html_e( 'Change this in Settings.', 'assist-accessibility' ); ?></a>
		</p>
	<?php elseif ( ! $view['allowed'] ) : ?>
		<p><?php esc_html_e( 'Your user role is not allowed to use front-end diagnostics.', 'assist-accessibility' ); ?></p>
	<?php else : ?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="assist_a11y_toggle_diagnostics">
			<?php View::nonce_fields( 'assist_a11y_toggle_diagnostics' ); ?>
			<p>
				<?php if ( $view['on_for_me'] ) : ?>
					<strong><?php esc_html_e( 'Diagnostics are on for your account.', 'assist-accessibility' ); ?></strong>
					<a class="button button-primary" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Open the site', 'assist-accessibility' ); ?></a>
					<button type="submit" class="button"><?php esc_html_e( 'Turn off diagnostics', 'assist-accessibility' ); ?></button>
				<?php else : ?>
					<button type="submit" class="button button-primary"><?php esc_html_e( 'Turn on diagnostics for my account', 'assist-accessibility' ); ?></button>
				<?php endif; ?>
			</p>
		</form>
		<p class="description"><?php esc_html_e( 'You can also switch diagnostics on and off from the admin bar (Toolbar) while viewing the site.', 'assist-accessibility' ); ?></p>
	<?php endif; ?>

	<h3><?php esc_html_e( 'What the front-end checks look at', 'assist-accessibility' ); ?></h3>
	<ul class="ul-disc">
		<?php foreach ( $view['checks'] as $assist_accessibility_check ) : ?>
			<li><?php echo esc_html( $assist_accessibility_check['label'] . ' (WCAG ' . $assist_accessibility_check['wcag'] . ')' ); ?></li>
		<?php endforeach; ?>
	</ul>
	<p class="assist-a11y-note"><?php esc_html_e( 'The contrast check reads computed styles and cannot see text over images or gradients, so it is an approximation. Like every automated check, these find only some barriers.', 'assist-accessibility' ); ?></p>
</section>
