<?php
/**
 * Holds every registered rule. The scanner engine never knows about
 * concrete rule classes -- it only talks to this registry, which is what
 * makes the rule set extensible without touching the engine.
 *
 * @package AssistPress\AssistAccessibility
 */

namespace AssistPress\AssistAccessibility\Scanner\Engine;

use AssistPress\AssistAccessibility\Scanner\Rules\RuleInterface;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registry of accessibility rules.
 */
final class RuleRegistry {

	/**
	 * Registered rules keyed by ID.
	 *
	 * @var RuleInterface[]
	 */
	private $rules = array();

	/**
	 * Register (or replace) a rule.
	 *
	 * @param RuleInterface $rule Rule instance.
	 * @return void
	 */
	public function register( RuleInterface $rule ) {
		$this->rules[ $rule->get_id() ] = $rule;
	}

	/**
	 * Remove a rule, e.g. to replace a built-in rule with a custom one.
	 *
	 * @param string $id Rule ID.
	 * @return void
	 */
	public function unregister( $id ) {
		unset( $this->rules[ $id ] );
	}

	/**
	 * Every registered rule, keyed by ID.
	 *
	 * @return RuleInterface[]
	 */
	public function all() {
		return $this->rules;
	}

	/**
	 * Look up one rule.
	 *
	 * @param string $id Rule ID.
	 * @return RuleInterface|null
	 */
	public function get( $id ) {
		return isset( $this->rules[ $id ] ) ? $this->rules[ $id ] : null;
	}

	/**
	 * Rules that should run, given the IDs disabled in settings. Storing
	 * the disabled list (rather than an enabled list) means rules added by
	 * a later version or an add-on run by default.
	 *
	 * @param string[] $disabled_ids Rule IDs disabled in settings.
	 * @return RuleInterface[]
	 */
	public function active( array $disabled_ids ) {
		return array_diff_key( $this->rules, array_flip( $disabled_ids ) );
	}

	/**
	 * Registered rules grouped by category, for the settings screen.
	 *
	 * @return array<string,RuleInterface[]>
	 */
	public function grouped_by_category() {
		$grouped = array();
		foreach ( $this->rules as $rule ) {
			$grouped[ $rule->get_category() ][] = $rule;
		}
		return $grouped;
	}
}
