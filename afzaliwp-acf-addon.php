<?php
/**
 * Plugin Name:       AfzaliWP ACF Addon
 * Plugin URI:        https://afzaliwp.com
 * Description:       Modular extensions for Advanced Custom Fields. Turn each feature on or off from the AfzaliWP Addon screen under the ACF menu.
 * Version:           1.1.0
 * Requires at least: 6.5
 * Requires PHP:      8.0
 * Requires Plugins:  advanced-custom-fields
 * Author:            Mohammad Afzali
 * Author URI:        https://afzaliwp.com
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       afzaliwp-acf-addon
 * Domain Path:       /languages
 *
 * Translations load just in time through the Domain Path header (WordPress 6.5+),
 * so no explicit load_plugin_textdomain() call is needed.
 *
 * The "Requires Plugins" header is the built-in WordPress dependency check:
 * activation is refused while Advanced Custom Fields is missing or inactive, and
 * the addon is deactivated together with ACF. Plugin::boot() keeps a runtime
 * guard as a second line of defense.
 *
 * @package AfzaliWP\ACF_Addon
 */

namespace AfzaliWP\ACF_Addon;

defined( 'ABSPATH' ) || exit;

define( 'AFZALIWP_ACF_ADDON_VERSION', '1.1.0' );
define( 'AFZALIWP_ACF_ADDON_FILE', __FILE__ );
define( 'AFZALIWP_ACF_ADDON_DIR', plugin_dir_path( __FILE__ ) );
define( 'AFZALIWP_ACF_ADDON_URL', plugin_dir_url( __FILE__ ) );
define( 'AFZALIWP_ACF_ADDON_BASENAME', plugin_basename( __FILE__ ) );

/**
 * Autoloader.
 *
 * AfzaliWP\ACF_Addon\Foo\Bar_Baz => includes/foo/bar-baz.php
 * Lowercase, "_" becomes "-", "\" becomes "/". One class per file.
 */
spl_autoload_register(
	static function ( string $class ): void {
		$prefix = 'AfzaliWP\\ACF_Addon\\';

		if ( 0 !== strpos( $class, $prefix ) ) {
			return;
		}

		$relative = substr( $class, strlen( $prefix ) );
		$file     = AFZALIWP_ACF_ADDON_DIR . 'includes/' . strtolower( str_replace( array( '\\', '_' ), array( '/', '-' ), $relative ) ) . '.php';

		if ( is_file( $file ) ) {
			require_once $file;
		}
	}
);

require_once AFZALIWP_ACF_ADDON_DIR . 'includes/traits/singleton.php';

Plugin::instance();
