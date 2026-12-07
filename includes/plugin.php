<?php
/**
 * Plugin root. Owns the boot sequence and the dependency guard.
 *
 * @package AfzaliWP\ACF_Addon
 */

namespace AfzaliWP\ACF_Addon;

use AfzaliWP\ACF_Addon\Admin\Menu;
use AfzaliWP\ACF_Addon\Features\Manager;
use AfzaliWP\ACF_Addon\Rest\Features_Controller;
use AfzaliWP\ACF_Addon\Traits\Singleton;

defined( 'ABSPATH' ) || exit;

final class Plugin {

	use Singleton;

	/**
	 * Option that stores the on/off state of every feature.
	 */
	public const OPTION = 'afzaliwp_acf_addon_features';

	/**
	 * Runs on plugins_loaded (priority 20) so ACF and Elementor constants and
	 * functions are available when feature requirements are checked.
	 */
	protected function __construct() {
		add_action( 'plugins_loaded', array( $this, 'boot' ), 20 );
	}

	public function boot(): void {
		if ( ! self::is_acf_active() ) {
			add_action( 'admin_notices', array( $this, 'missing_acf_notice' ) );
			return;
		}

		Features_Controller::instance();

		if ( is_admin() ) {
			Menu::instance();
		}

		Manager::instance()->boot();
	}

	/**
	 * Capability required to see the settings page and toggle features.
	 */
	public static function capability(): string {
		return (string) apply_filters( 'afzaliwp_acf_addon_capability', 'manage_options' );
	}

	public static function is_acf_active(): bool {
		return function_exists( 'acf_get_setting' ) && function_exists( 'get_field' );
	}

	/**
	 * Guard: when ACF is missing, nothing else boots and the admin learns why.
	 */
	public function missing_acf_notice(): void {
		echo '<div class="notice notice-error"><p><strong>' . esc_html__( 'AfzaliWP ACF Addon', 'afzaliwp-acf-addon' ) . '</strong> ' . esc_html__( 'needs Advanced Custom Fields to be installed and active.', 'afzaliwp-acf-addon' ) . '</p></div>';
	}
}
