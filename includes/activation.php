<?php
/**
 * Activation: one-time migration from the previous "AfzaliWP ACF Addon" identity.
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
}
