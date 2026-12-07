<?php
/**
 * Uninstall: removes the single autoloaded option and the usage transient.
 *
 * @package AfzaliWP\ACF_Tweaks
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

$cleanup = static function ( int $blog_id ): void {
	if ( 0 !== $blog_id ) {
		switch_to_blog( $blog_id );
	}

	delete_option( 'afzaliwp_acf_tweaks_features' );
	delete_option( 'afzaliwp_acf_addon_features' ); // Name used before 1.2.0.
	delete_transient( 'afzaliwp_acf_tweaks_in_use_repeater-loop' );
	delete_transient( 'afzaliwp_acf_tweaks_in_use_serialized-group' );

	if ( 0 !== $blog_id ) {
		restore_current_blog();
	}
};

if ( is_multisite() ) {
	foreach ( get_sites( array( 'fields' => 'ids' ) ) as $blog_id ) {
		$cleanup( (int) $blog_id );
	}
} else {
	$cleanup( 0 );
}
