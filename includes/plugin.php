<?php
/**
 * Plugin root. Owns the boot sequence and the dependency guard.
 *
 * @package AfzaliWP\ACF_Tweaks
 */

namespace AfzaliWP\ACF_Tweaks;

use AfzaliWP\ACF_Tweaks\Admin\Menu;
use AfzaliWP\ACF_Tweaks\Features\Manager;
use AfzaliWP\ACF_Tweaks\Rest\Features_Controller;
use AfzaliWP\ACF_Tweaks\Traits\Singleton;

defined( 'ABSPATH' ) || exit;

final class Plugin {

	use Singleton;

	/**
	 * Option that stores the on/off state of every feature.
	 */
	public const OPTION = 'afzaliwp_acf_tweaks_features';

	/**
	 * Option name used until 1.2.0, when the plugin was still "AfzaliWP ACF Addon".
	 *
	 * @see Activation::run()
	 */
	public const LEGACY_OPTION = 'afzaliwp_acf_addon_features';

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
		return (string) apply_filters( 'afzaliwp_acf_tweaks_capability', 'manage_options' );
	}

	public static function is_acf_active(): bool {
		return function_exists( 'acf_get_setting' ) && function_exists( 'get_field' );
	}

	/**
	 * Guard: when ACF is missing, nothing else boots and the admin learns why.
	 */
	public function missing_acf_notice(): void {
		echo '<div class="notice notice-error"><p><strong>' . esc_html__( 'ACF Tweaks by AfzaliWP', 'acf-tweaks-by-afzaliwp' ) . '</strong> ' . esc_html__( 'needs Advanced Custom Fields to be installed and active.', 'acf-tweaks-by-afzaliwp' ) . '</p></div>';
	}
}
