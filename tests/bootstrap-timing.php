<?php
/**
 * Boot timing and dependency guards.
 *
 * Run: php tests/bootstrap-timing.php
 */

namespace {
	require __DIR__ . '/stubs.php';

	require dirname( __DIR__ ) . '/acf-tweaks-by-afzaliwp.php';

	afza_test_assert( ! class_exists( 'AfzaliWP\ACF_Tweaks\Features\Repeater_Loop\Loop_Skin', false ), 'nothing loaded at file include' );
	afza_test_assert( ! empty( afza_test_hooks()['plugins_loaded'][20] ), 'boot deferred to plugins_loaded' );

	use AfzaliWP\ACF_Tweaks\Features\Manager;
	use AfzaliWP\ACF_Tweaks\Plugin;

	// No ACF: activation is refused, the "active" flag is rolled back and the request stops.
	$GLOBALS['afza_test']['deactivated'] = array();
	try {
		\AfzaliWP\ACF_Tweaks\Activation::run();
		afza_test_assert( false, 'activation without ACF must not succeed' );
	} catch ( \RuntimeException $e ) {
		afza_test_assert( str_starts_with( $e->getMessage(), 'wp_die:' ), 'activation without ACF stops with wp_die' );
	}
	afza_test_assert( array( 'acf-tweaks-by-afzaliwp/acf-tweaks-by-afzaliwp.php' ) === $GLOBALS['afza_test']['deactivated'], 'plugin deactivated again before stopping' );

	// No ACF: the guard must stop the boot and schedule an admin notice instead.
	Plugin::instance()->boot();
	afza_test_assert( ! empty( afza_test_hooks()['admin_notices'][10] ), 'missing-ACF notice scheduled' );
	afza_test_assert( empty( afza_test_hooks()['rest_api_init'] ), 'REST not registered without ACF' );
	afza_test_assert( empty( afza_test_hooks()['elementor/init'] ), 'features not booted without ACF' );

	// With ACF present but no Elementor Pro: wired, still deferred.
	afza_test_reset_hooks();
	afza_test_reset_singleton( Plugin::class );
	require __DIR__ . '/stubs-acf.php';
	Plugin::instance()->boot();
	afza_test_assert( ! empty( afza_test_hooks()['rest_api_init'] ), 'REST registered' );
	afza_test_assert( empty( afza_test_hooks()['elementor/init'] ), 'no elementor/init without Elementor Pro' );

	// Elementor Pro present: the feature registers on elementor/init and stays lazy.
	define( 'ELEMENTOR_VERSION', '4.0.0' );
	define( 'ELEMENTOR_PRO_VERSION', '4.0.0' );
	afza_test_reset_hooks();
	afza_test_reset_singleton( Plugin::class );
	afza_test_reset_singleton( Manager::class );
	Plugin::instance()->boot();
	afza_test_assert( ! empty( afza_test_hooks()['elementor/init'][20] ), 'elementor/init initializer registered' );
	afza_test_assert( ! class_exists( 'AfzaliWP\ACF_Tweaks\Features\Repeater_Loop\Loop_Skin', false ), 'Elementor skin still not loaded' );

	// The legacy plugin still being active blocks the feature.
	define( 'AFZALIWP_ACF_REPEATER_LOOP_VERSION', '0.1.9' );
	afza_test_reset_hooks();
	afza_test_reset_singleton( Plugin::class );
	afza_test_reset_singleton( Manager::class );
	Plugin::instance()->boot();
	afza_test_assert( empty( afza_test_hooks()['elementor/init'] ), 'legacy plugin conflict blocks the feature' );
	afza_test_assert(
		str_contains( Manager::instance()->get( 'repeater-loop' )->missing_requirements()[0], 'AfzaliWP ACF Repeater Loop' ),
		'conflict message names the legacy plugin'
	);

	echo "OK deferred bootstrap and dependency guards\n";
}
