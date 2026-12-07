<?php
/**
 * Singleton trait.
 *
 * Each class using the trait gets its own instance. Constructors stay protected
 * so the only entry point is Class::instance().
 *
 * @package AfzaliWP\ACF_Tweaks
 */

namespace AfzaliWP\ACF_Tweaks\Traits;

defined( 'ABSPATH' ) || exit;

trait Singleton {

	/**
	 * @var static|null
	 */
	private static $instance = null;

	/**
	 * @return static
	 */
	final public static function instance() {
		if ( null === static::$instance ) {
			static::$instance = new static();
		}

		return static::$instance;
	}

	private function __clone() {}

	public function __wakeup() {
		throw new \RuntimeException( 'Cannot unserialize a singleton.' );
	}
}
