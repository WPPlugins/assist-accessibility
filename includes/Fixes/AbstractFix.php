<?php
/**
 * Base implementation of FixInterface.
 *
 * @package AssistPress\AssistAccessibility
 */

namespace AssistPress\AssistAccessibility\Fixes;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Holds fix metadata; subclasses implement boot().
 */
abstract class AbstractFix implements FixInterface {

	/**
	 * Fix ID.
	 *
	 * @var string
	 */
	protected $id;

	/**
	 * Title.
	 *
	 * @var string
	 */
	protected $title;

	/**
	 * Description.
	 *
	 * @var string
	 */
	protected $description;

	/**
	 * Detailed change notes.
	 *
	 * @var string
	 */
	protected $details;

	/**
	 * Risk level.
	 *
	 * @var string
	 */
	protected $risk_level;

	/**
	 * Default state.
	 *
	 * @var bool
	 */
	protected $enabled_by_default;

	/**
	 * Constructor.
	 *
	 * @param array $args {
	 *     Fix metadata.
	 *
	 *     @type string $id                 Fix ID.
	 *     @type string $title              Title.
	 *     @type string $description        Description.
	 *     @type string $details            What changes / when to avoid.
	 *     @type string $risk_level         safe|caution|advanced.
	 *     @type bool   $enabled_by_default Default state.
	 * }
	 */
	public function __construct( array $args ) {
		$this->id                 = $args['id'];
		$this->title              = $args['title'];
		$this->description        = $args['description'];
		$this->details            = isset( $args['details'] ) ? $args['details'] : '';
		$this->risk_level         = $args['risk_level'];
		$this->enabled_by_default = ! empty( $args['enabled_by_default'] );
	}

	/**
	 * Fix ID.
	 *
	 * @return string
	 */
	public function get_id() {
		return $this->id;
	}

	/**
	 * Title.
	 *
	 * @return string
	 */
	public function get_title() {
		return $this->title;
	}

	/**
	 * Description.
	 *
	 * @return string
	 */
	public function get_description() {
		return $this->description;
	}

	/**
	 * Detailed change notes.
	 *
	 * @return string
	 */
	public function get_details() {
		return $this->details;
	}

	/**
	 * Risk level.
	 *
	 * @return string
	 */
	public function get_risk_level() {
		return $this->risk_level;
	}

	/**
	 * Default state.
	 *
	 * @return bool
	 */
	public function is_enabled_by_default() {
		return $this->enabled_by_default;
	}

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	abstract public function boot();

	/**
	 * Whether the fix can run on this site (for example, the WordPress API it
	 * needs exists). Unavailable fixes are never booted and cannot be enabled.
	 *
	 * @return bool
	 */
	public function is_available() {
		return true;
	}

	/**
	 * Why the fix is unavailable, shown next to its disabled toggle.
	 *
	 * @return string
	 */
	public function get_unavailable_reason() {
		return '';
	}
}
