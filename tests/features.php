<?php
/**
 * Feature manager, REST toggles and settings page render.
 *
 * Run: php tests/features.php
 */

namespace {
	require __DIR__ . '/stubs.php';
	require __DIR__ . '/stubs-acf.php';

	$GLOBALS['afza_test']['fields'] = array(
		'field_repeater' => array(
			'key'        => 'field_repeater',
			'label'      => 'Slides',
			'type'       => 'repeater',
			'sub_fields' => array(
				array( 'key' => 'field_image', 'name' => 'image', 'label' => 'Image', 'type' => 'image' ),
			),
		),
		'field_image'    => array( 'key' => 'field_image', 'name' => 'image', 'label' => 'Image', 'type' => 'image' ),
	);

	require dirname( __DIR__ ) . '/acf-tweaks-by-afzaliwp.php';

	use AfzaliWP\ACF_Tweaks\Admin\Page;
	use AfzaliWP\ACF_Tweaks\Features\Manager;
	use AfzaliWP\ACF_Tweaks\Plugin;
	use AfzaliWP\ACF_Tweaks\Rest\Features_Controller;

	afza_test_assert( empty( afza_test_hooks()['rest_api_init'] ), 'nothing should be wired before plugins_loaded' );

	afza_test_run_hook( 'plugins_loaded' );

	$manager = Manager::instance();

	// Registry.
	afza_test_assert( array( 'repeater-loop', 'serialized-group' ) === array_keys( $manager->all() ), 'bundled features registered in order' );
	afza_test_assert( $manager->is_enabled( 'repeater-loop' ) && $manager->is_enabled( 'serialized-group' ), 'features are enabled by default' );
	afza_test_assert( $manager->is_active( 'serialized-group' ) && ! empty( afza_test_hooks()['acf/include_field_types'][10] ), 'serialized group needs only ACF, so it boots' );

	// Without Elementor Pro the feature is enabled but cannot run, and nothing is hooked.
	afza_test_assert( array( 'Elementor', 'Elementor Pro' ) === $manager->get( 'repeater-loop' )->missing_requirements(), 'requirements listed' );
	afza_test_assert( ! $manager->is_active( 'repeater-loop' ), 'feature is not active without requirements' );
	afza_test_assert( empty( afza_test_hooks()['elementor/init'] ), 'no elementor/init hook without requirements' );
	afza_test_assert( ! class_exists( 'AfzaliWP\ACF_Tweaks\Features\Repeater_Loop\Loop_Skin', false ), 'Elementor classes not loaded' );

	// With Elementor Pro available the feature boots and stays lazy until elementor/init.
	define( 'ELEMENTOR_VERSION', '4.0.0' );
	define( 'ELEMENTOR_PRO_VERSION', '4.0.0' );
	$fresh = afza_test_fresh( Manager::class );
	afza_test_assert( array() === $fresh->get( 'repeater-loop' )->missing_requirements(), 'requirements met' );
	$fresh->boot();
	afza_test_assert( ! empty( afza_test_hooks()['elementor/init'][20] ), 'elementor/init initializer registered' );
	afza_test_assert( ! class_exists( 'AfzaliWP\ACF_Tweaks\Features\Repeater_Loop\Loop_Skin', false ), 'Elementor classes still deferred' );

	// Usage detection is cached and only scans meta once.
	$GLOBALS['afza_test']['found_post'] = '42';
	afza_test_assert( $fresh->get( 'repeater-loop' )->in_use(), 'usage detected' );
	afza_test_assert( $fresh->get( 'repeater-loop' )->in_use(), 'usage cached' );
	afza_test_assert( 1 === count( $GLOBALS['wpdb']->like_calls ), 'meta scanned once' );
	$GLOBALS['afza_test']['found_post'] = null;

	// REST routes.
	afza_test_run_hook( 'rest_api_init' );
	$route = $GLOBALS['afza_test']['routes']['acf-tweaks-by-afzaliwp/v1/features/(?P<id>[a-z0-9_-]+)'] ?? null;
	afza_test_assert( null !== $route && 2 === count( $route ), 'read + write routes registered' );

	$controller = Features_Controller::instance();
	$request    = new WP_REST_Request( array( 'id' => 'repeater-loop', 'enabled' => false ) );

	$result = $controller->update_item( $request );
	afza_test_assert( false === $result['enabled'] && false === $result['active'], 'turn off returns false' );
	afza_test_assert( array( 'repeater-loop' => false ) === $GLOBALS['afza_test']['options'][ Plugin::OPTION ], 'state persisted' );
	afza_test_assert( ! $manager->is_enabled( 'repeater-loop' ), 'manager sees the new state' );

	$request['enabled'] = true;
	$result             = $controller->update_item( $request );
	afza_test_assert( 'afzaliwp_acf_tweaks_requirements' === $result->get_error_code(), 'cannot enable while requirements are missing' );
	afza_test_assert( 409 === $result->get_error_data()['status'], '409 for blocked enable' );

	$request['id']      = 'nope';
	$result             = $controller->update_item( $request );
	afza_test_assert( 'afzaliwp_acf_tweaks_unknown_feature' === $result->get_error_code(), 'unknown feature rejected' );

	// Page render smoke test (admin context).
	$GLOBALS['afza_test']['is_admin'] = true;
	ob_start();
	Page::instance()->render();
	$html = ob_get_clean();

	foreach ( array( '<div class="afza">', 'data-afza-tab="features"', 'data-afza-tab="about"', 'ACF Tweaks', 'ACF Repeater Loop', 'Serialized Group Field', 'data-afza-switch', 'class="afza-dialog"', 'afzaliwp/acf-tweaks-by-afzaliwp', 'Version ' . AFZALIWP_ACF_TWEAKS_VERSION ) as $needle ) {
		afza_test_assert( str_contains( $html, $needle ), 'page contains ' . $needle );
	}
	afza_test_assert( str_contains( $html, ' disabled=\'disabled\'' ), 'blocked switch is disabled' );
	afza_test_assert( str_contains( $html, 'Requires Elementor' ), 'requirements shown in UI' );

	// Core's notice mover (common.js) relocates every .notice after hr.wp-header-end,
	// or after the first ".wrap h1 / .wrap h2". The page offers neither, so notices
	// stay where WordPress printed them: above the header.
	$html = ltrim( $html );
	afza_test_assert( str_starts_with( $html, '<div class="afza">' ), 'root wrapper is not a .wrap' );
	afza_test_assert( ! str_contains( $html, 'wp-header-end' ), 'no core notice anchor on the page' );
	afza_test_assert( ! preg_match( '#class="[^"]*\bwrap\b[^"]*"[^>]*>\s*<h[12]#', $html ), 'no .wrap heading core could anchor notices to' );
	afza_test_assert( 1 === preg_match( '#^<div class="afza">\s*<h1 class="afza-header">.*</h1>\s*<div class="afza-layout">#s', $html ), 'h1 opens the wrapper, layout follows' );

	// No "Requires Plugins" header: WordPress matches it by folder slug and would reject ACF builds installed under another name.
	$headers = get_file_data( AFZALIWP_ACF_TWEAKS_FILE, array( 'requires_plugins' => 'Requires Plugins' ) );
	afza_test_assert( '' === $headers['requires_plugins'], 'dependency is enforced at activation, not by the folder-slug header' );

	// Activation migrates the switches saved under the pre-1.2.0 "AfzaliWP ACF Addon" option name.
	afza_test_assert( ! empty( afza_test_hooks()['register_activation_hook'][10] ), 'activation hook registered' );
	$GLOBALS['afza_test']['options'][ \AfzaliWP\ACF_Tweaks\Plugin::LEGACY_OPTION ] = array( 'repeater-loop' => false );
	unset( $GLOBALS['afza_test']['options'][ Plugin::OPTION ] );
	\AfzaliWP\ACF_Tweaks\Activation::run();
	afza_test_assert( array( 'repeater-loop' => false ) === ( $GLOBALS['afza_test']['options'][ Plugin::OPTION ] ?? null ) && ! isset( $GLOBALS['afza_test']['options'][ Plugin::LEGACY_OPTION ] ), 'legacy switches migrated once' );
	$GLOBALS['afza_test']['options'][ Plugin::OPTION ] = array( 'repeater-loop' => true, 'serialized-group' => true );
	$GLOBALS['afza_test']['options'][ Plugin::LEGACY_OPTION ] = array( 'repeater-loop' => false );
	\AfzaliWP\ACF_Tweaks\Activation::run();
	afza_test_assert( array( 'repeater-loop' => true, 'serialized-group' => true ) === $GLOBALS['afza_test']['options'][ Plugin::OPTION ], 'existing switches are never overwritten by the legacy option' );

	// WordPress only just-in-time loads {domain}-{locale}.mo from Domain Path.
	afza_test_assert( is_file( dirname( __DIR__ ) . '/languages/acf-tweaks-by-afzaliwp-fa_IR.mo' ), 'translation file is named {domain}-{locale}.mo' );

	echo "OK features, REST and page render\n";
}
