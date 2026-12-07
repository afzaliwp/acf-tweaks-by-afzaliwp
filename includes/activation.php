<?php
/**
 * Activation: dependency check and a one-time migration from the previous
 * "AfzaliWP ACF Addon" identity.
 *
 * WordPress' "Requires Plugins" header cannot be used for the dependency: it
 * matches plugins by folder slug, and ACF ships under several names
 * (advanced-custom-fields, advanced-custom-fields-pro, translated builds in
 * other folders). The activation hook accepts any of them.
 *
 * @package AfzaliWP\ACF_Tweaks
 */

namespace AfzaliWP\ACF_Tweaks;

use AfzaliWP\ACF_Tweaks\Traits\Singleton;

defined( 'ABSPATH' ) || exit;

final class Activation {

	use Singleton;

	protected function __construct() {}

	/**
	 * Runs once per site on activation (WordPress fires it for every site of a
	 * network activation too). Safe to run repeatedly.
	 */
	public static function run(): void {
		if ( ! Plugin::is_acf_active() ) {
			self::refuse();
			return;
		}

		$saved = get_option( Plugin::OPTION, false );

		if ( false === $saved ) {
			$legacy = get_option( Plugin::LEGACY_OPTION, false );

			if ( is_array( $legacy ) ) {
				add_option( Plugin::OPTION, $legacy, '', true );
			}

			delete_option( Plugin::LEGACY_OPTION );
		}

		delete_transient( 'afzaliwp_acf_addon_in_use_repeater-loop' );
		delete_transient( 'afzaliwp_acf_addon_in_use_serialized-group' );
	}

	/**
	 * Undoes the "active" flag WordPress wrote before running this hook and
	 * stops the request with an explanation. Exits.
	 */
	private static function refuse(): void {
		$plugin = plugin_basename( AFZALIWP_ACF_TWEAKS_FILE );

		if ( is_plugin_active( $plugin ) ) {
			deactivate_plugins( $plugin, true );
		}

		$text = __( 'needs Advanced Custom Fields (free or PRO) to be installed and active. Activate ACF first, then activate this plugin again.', 'acf-tweaks-by-afzaliwp' );
		$name = __( 'ACF Tweaks by AfzaliWP', 'acf-tweaks-by-afzaliwp' );

		if ( wp_doing_ajax() ) {
			// Same shape as wp_ajax_activate_plugin() uses for its own errors.
			wp_send_json_error( array( 'error' => $name . ' ' . $text ) );
		}

		wp_die(
			wp_kses_post( '<p><strong>' . esc_html( $name ) . '</strong> ' . esc_html( $text ) . '</p>' ),
			esc_html__( 'Plugin not activated', 'acf-tweaks-by-afzaliwp' ),
			array( 'back_link' => true )
		); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- wp_die() accepts pre-escaped HTML.
	}
}
