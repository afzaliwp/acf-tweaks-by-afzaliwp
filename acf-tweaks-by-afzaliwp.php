<?php
/**
 * Plugin Name:       ACF Tweaks by AfzaliWP
 * Plugin URI:        https://afzaliwp.com
 * Description:       Tweaks and extensions for Advanced Custom Fields. Turn each feature on or off from the ACF Tweaks screen under the ACF menu.
 * Version:           1.2.0
 * Requires at least: 6.5
 * Requires PHP:      8.0
 * Author:            Mohammad Afzali
 * Author URI:        https://afzaliwp.com
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       acf-tweaks-by-afzaliwp
 * Domain Path:       /languages
 *
 * Translations load just in time through the Domain Path header (WordPress 6.5+),
 * so no explicit load_plugin_textdomain() call is needed.
 *
 * Advanced Custom Fields (free or PRO) is required. The dependency is enforced
 * by Activation::run() instead of the "Requires Plugins" header: WordPress matches
 * that header by folder slug, which would reject ACF PRO and translated builds
 * installed under another folder name. Plugin::boot() keeps a runtime guard.
 *
 * @package AfzaliWP\ACF_Tweaks
 */

namespace AfzaliWP\ACF_Tweaks;

defined( 'ABSPATH' ) || exit;

define( 'AFZALIWP_ACF_TWEAKS_VERSION', '1.2.0' );
define( 'AFZALIWP_ACF_TWEAKS_FILE', __FILE__ );
define( 'AFZALIWP_ACF_TWEAKS_DIR', plugin_dir_path( __FILE__ ) );
define( 'AFZALIWP_ACF_TWEAKS_URL', plugin_dir_url( __FILE__ ) );
define( 'AFZALIWP_ACF_TWEAKS_BASENAME', plugin_basename( __FILE__ ) );

/**
 * Autoloader.
 *
 * AfzaliWP\ACF_Tweaks\Foo\Bar_Baz => includes/foo/bar-baz.php
 * Lowercase, "_" becomes "-", "\" becomes "/". One class per file.
 */
spl_autoload_register(
	static function ( string $class ): void {
		$prefix = 'AfzaliWP\\ACF_Tweaks\\';

		if ( 0 !== strpos( $class, $prefix ) ) {
			return;
		}

		$relative = substr( $class, strlen( $prefix ) );
		$file     = AFZALIWP_ACF_TWEAKS_DIR . 'includes/' . strtolower( str_replace( array( '\\', '_' ), array( '/', '-' ), $relative ) ) . '.php';

		if ( is_file( $file ) ) {
			require_once $file;
		}
	}
);

require_once AFZALIWP_ACF_TWEAKS_DIR . 'includes/traits/singleton.php';

register_activation_hook( AFZALIWP_ACF_TWEAKS_FILE, array( Activation::class, 'run' ) );

Plugin::instance();
