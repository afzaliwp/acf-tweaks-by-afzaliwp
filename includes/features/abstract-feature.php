<?php
/**
 * Base class for bundled features.
 *
 * @package AfzaliWP\ACF_Tweaks
 */

namespace AfzaliWP\ACF_Tweaks\Features;

defined( 'ABSPATH' ) || exit;

abstract class Abstract_Feature implements Feature {

	public function icon(): string {
		return 'dashicons-admin-plugins';
	}

	public function enabled_by_default(): bool {
		return true;
	}

	public function missing_requirements(): array {
		return array();
	}

	public function in_use(): bool {
		return false;
	}
}
