<?php
/**
 * Registers the "ACF Tweaks" submenu under ACF and loads assets only there.
 *
 * @package AfzaliWP\ACF_Tweaks
 */

namespace AfzaliWP\ACF_Tweaks\Admin;

use AfzaliWP\ACF_Tweaks\Plugin;
use AfzaliWP\ACF_Tweaks\Traits\Singleton;

defined( 'ABSPATH' ) || exit;

final class Menu {

	use Singleton;

	public const PAGE_SLUG = 'acf-tweaks-by-afzaliwp';

	private const PARENT_SLUG = 'edit.php?post_type=acf-field-group';

	private const HANDLE = 'acf-tweaks-by-afzaliwp-admin';

	private string $hook_suffix = '';

	protected function __construct() {
		add_action( 'admin_menu', array( $this, 'register' ), 20 );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue' ) );
	}

	public function register(): void {
		// Respect ACF's own "show_admin" setting: hidden ACF menu, hidden addon.
		if ( ! acf_get_setting( 'show_admin' ) ) {
			return;
		}

		$this->hook_suffix = add_submenu_page(
			self::PARENT_SLUG,
			__( 'ACF Tweaks by AfzaliWP', 'acf-tweaks-by-afzaliwp' ),
			__( 'ACF Tweaks', 'acf-tweaks-by-afzaliwp' ),
			Plugin::capability(),
			self::PAGE_SLUG,
			array( Page::instance(), 'render' )
		);
	}

	/**
	 * @param string $hook_suffix Current admin page.
	 */
	public function enqueue( string $hook_suffix ): void {
		if ( '' === $this->hook_suffix || $hook_suffix !== $this->hook_suffix ) {
			return;
		}

		wp_enqueue_style( self::HANDLE, AFZALIWP_ACF_TWEAKS_URL . 'assets/css/admin.css', array(), self::version( 'assets/css/admin.css' ) );
		wp_enqueue_script( self::HANDLE, AFZALIWP_ACF_TWEAKS_URL . 'assets/js/admin.js', array(), self::version( 'assets/js/admin.js' ), true );
		wp_add_inline_script( self::HANDLE, 'window.AfzaliWPACFTweaks = ' . wp_json_encode( Page::instance()->script_data() ) . ';', 'before' );
	}

	/**
	 * File modification time busts caches during development; the plugin
	 * version is the fallback when the file is not readable.
	 *
	 * @param string $relative Path relative to the plugin root.
	 * @return int|string
	 */
	private static function version( string $relative ) {
		$mtime = filemtime( AFZALIWP_ACF_TWEAKS_DIR . $relative );
		return $mtime ? $mtime : AFZALIWP_ACF_TWEAKS_VERSION;
	}
}
