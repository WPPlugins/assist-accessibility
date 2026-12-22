<?php
/**
 * Editor integration: a block editor sidebar and, for the classic
 * editor, a meta box. Both scan the saved content on demand and list the
 * item's open issues.
 *
 * @package AssistPress\AssistAccessibility
 */

namespace AssistPress\AssistAccessibility\Admin;

use AssistPress\AssistAccessibility\API\RestController;
use AssistPress\AssistAccessibility\Database\IssuesRepository;
use AssistPress\AssistAccessibility\Plugin;
use AssistPress\AssistAccessibility\Support\Capabilities;
use AssistPress\AssistAccessibility\Support\Options;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Editor integration.
 */
final class EditorIntegration {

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
	 * Register hooks.
	 *
	 * @return void
	 */
	public function register() {
		add_action( 'enqueue_block_editor_assets', array( $this, 'enqueue_block_editor' ) );
		add_action( 'add_meta_boxes', array( $this, 'add_meta_box' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_classic' ) );
	}

	/**
	 * Whether a post type is selected for scanning.
	 *
	 * @param string $post_type Post type.
	 * @return bool
	 */
	private function is_enabled_type( $post_type ) {
		return in_array( (string) $post_type, (array) Options::get( 'content_types', array() ), true );
	}

	/**
	 * Block editor sidebar (post editor only, not the site editor).
	 *
	 * @return void
	 */
	public function enqueue_block_editor() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || 'post' !== $screen->base || ! $this->is_enabled_type( $screen->post_type ) ) {
			return;
		}

		wp_enqueue_script(
			'assist-accessibility-editor',
			ASSIST_ACCESSIBILITY_URL . 'assets/js/editor-sidebar.js',
			array( 'wp-plugins', 'wp-edit-post', 'wp-element', 'wp-components', 'wp-data', 'wp-api-fetch', 'wp-i18n', 'wp-a11y' ),
			ASSIST_ACCESSIBILITY_VERSION,
			true
		);
		wp_set_script_translations( 'assist-accessibility-editor', 'assist-accessibility', ASSIST_ACCESSIBILITY_PATH . 'languages' );
		wp_localize_script(
			'assist-accessibility-editor',
			'assistA11yEditor',
			array(
				'namespace' => RestController::NAMESPACE_V1,
				'reasons'   => View::dismissal_reason_labels(),
			)
		);
		wp_enqueue_style( 'assist-accessibility-editor', ASSIST_ACCESSIBILITY_URL . 'assets/css/editor.css', array(), ASSIST_ACCESSIBILITY_VERSION );
	}

	/**
	 * Classic editor meta box. __back_compat_meta_box hides it in the
	 * block editor, where the sidebar replaces it.
	 *
	 * @param string $post_type Post type.
	 * @return void
	 */
	public function add_meta_box( $post_type ) {
		if ( ! $this->is_enabled_type( $post_type ) ) {
			return;
		}

		add_meta_box(
			'assist-a11y-metabox',
			__( 'Accessibility', 'assist-accessibility' ),
			array( $this, 'render_meta_box' ),
			$post_type,
			'side',
			'default',
			array( '__back_compat_meta_box' => true )
		);
	}

	/**
	 * Render the meta box.
	 *
	 * @param \WP_Post $post Post.
	 * @return void
	 */
	public function render_meta_box( $post ) {
		$meta    = get_post_meta( $post->ID, IssuesRepository::META_LAST_SCAN, true );
		$counts  = is_array( $meta ) && isset( $meta['counts'] ) ? (array) $meta['counts'] : array();
		$summary = View::counts_summary( $counts );
		$issues  = array();

		if ( is_array( $meta ) && '' !== $summary ) {
			$result = $this->plugin->issues()->query(
				array(
					'content_id' => $post->ID,
					'status'     => 'open',
					'orderby'    => 'severity',
					'order'      => 'ASC',
					'per_page'   => 10,
				)
			);
			$issues = $result['items'];
		}

		if ( ! is_array( $meta ) ) {
			$text = __( 'Not scanned yet.', 'assist-accessibility' );
		} elseif ( '' === $summary ) {
			$text = __( 'No automated issues found in the last scan.', 'assist-accessibility' );
		} else {
			/* translators: %s: counts such as "2 errors, 1 warning". */
			$text = sprintf( __( 'Open issues: %s.', 'assist-accessibility' ), $summary );
		}
		?>
		<div class="assist-a11y-metabox" data-post-id="<?php echo esc_attr( (string) $post->ID ); ?>">
			<p class="assist-a11y-metabox__summary" role="status"><?php echo esc_html( $text ); ?></p>
			<ul class="assist-a11y-metabox__list">
				<?php foreach ( $issues as $issue ) : ?>
					<li><?php echo View::severity_badge( $issue->severity ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in View::severity_badge(). ?> <?php echo esc_html( $issue->message ); ?></li>
				<?php endforeach; ?>
			</ul>
			<?php if ( Capabilities::current_user_can_scan_post( $post->ID ) && 'auto-draft' !== $post->post_status ) : ?>
				<p>
					<button type="button" class="button" data-assist-a11y-metabox-scan><?php esc_html_e( 'Scan now', 'assist-accessibility' ); ?></button>
					<span class="spinner" style="float:none"></span>
				</p>
				<p class="description"><?php esc_html_e( 'Scans the last saved version. Save your changes first.', 'assist-accessibility' ); ?></p>
			<?php elseif ( 'auto-draft' === $post->post_status ) : ?>
				<p class="description"><?php esc_html_e( 'Save a draft to scan this content.', 'assist-accessibility' ); ?></p>
			<?php endif; ?>
			<?php if ( Capabilities::current_user_can_manage() ) : ?>
				<p><a href="<?php echo esc_url( View::page_url( 'assist-accessibility-issues', array( 'content_id' => $post->ID ) ) ); ?>"><?php esc_html_e( 'View all issues for this item', 'assist-accessibility' ); ?></a></p>
			<?php endif; ?>
			<p class="assist-a11y-muted"><?php esc_html_e( 'Automated checks find only some barriers.', 'assist-accessibility' ); ?></p>
		</div>
		<?php
	}

	/**
	 * Classic editor assets.
	 *
	 * @param string $hook_suffix Hook suffix.
	 * @return void
	 */
	public function enqueue_classic( $hook_suffix ) {
		if ( 'post.php' !== $hook_suffix && 'post-new.php' !== $hook_suffix ) {
			return;
		}

		$screen = get_current_screen();
		if ( ! $screen || ! $this->is_enabled_type( $screen->post_type ) || ( method_exists( $screen, 'is_block_editor' ) && $screen->is_block_editor() ) ) {
			return;
		}

		wp_enqueue_style( 'assist-accessibility-admin', ASSIST_ACCESSIBILITY_URL . 'assets/css/admin.css', array(), ASSIST_ACCESSIBILITY_VERSION );
		wp_enqueue_script( 'assist-accessibility-metabox', ASSIST_ACCESSIBILITY_URL . 'assets/js/classic-editor-metabox.js', array( 'wp-i18n' ), ASSIST_ACCESSIBILITY_VERSION, true );
		wp_set_script_translations( 'assist-accessibility-metabox', 'assist-accessibility', ASSIST_ACCESSIBILITY_PATH . 'languages' );
		wp_localize_script(
			'assist-accessibility-metabox',
			'assistA11yMetabox',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'assist_a11y_scan_post' ),
			)
		);
	}
}
