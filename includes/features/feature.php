<?php
/**
 * Feature contract. Every addon feature implements it.
 *
 * @package AfzaliWP\ACF_Tweaks
 */

namespace AfzaliWP\ACF_Tweaks\Features;

defined( 'ABSPATH' ) || exit;

interface Feature {

	/**
	 * Unique slug. Also the key stored in the plugin option.
	 */
	public function id(): string;

	public function title(): string;

	public function description(): string;

	/**
	 * Dashicons class name shown next to the feature.
	 */
	public function icon(): string;

	/**
	 * State used when the site owner has never touched the switch.
	 */
	public function enabled_by_default(): bool;

	/**
	 * Reasons the feature cannot run on this site right now. Empty = ready.
	 *
	 * @return string[]
	 */
	public function missing_requirements(): array;

	/**
	 * Whether the site already relies on this feature. Used only to warn
	 * before turning it off; must never run on the front end.
	 */
	public function in_use(): bool;

	/**
	 * Wire the feature into WordPress. Called once, only when it is enabled
	 * and has no missing requirements.
	 */
	public function register(): void;
}
