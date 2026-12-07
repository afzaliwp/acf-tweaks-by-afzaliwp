<?php
/**
 * Repeater row context stack.
 *
 * Run: php tests/context.php
 */

namespace {
	require __DIR__ . '/stubs.php';
	require __DIR__ . '/stubs-acf.php';
	require dirname( __DIR__ ) . '/acf-tweaks-by-afzaliwp.php';

	use AfzaliWP\ACF_Tweaks\Features\Repeater_Loop\Row_Context;

	$GLOBALS['afza_test']['fields'] = array(
		'field_repeater' => array(
			'key'        => 'field_repeater',
			'type'       => 'repeater',
			'sub_fields' => array(
				array( 'key' => 'field_title', 'name' => 'title', 'type' => 'text' ),
				array( 'key' => 'field_image', 'name' => 'image', 'type' => 'image' ),
			),
		),
		'field_title'    => array( 'key' => 'field_title', 'name' => 'title', 'type' => 'text' ),
	);

	Row_Context::push(
		array( 'title' => 'Banner', 'image' => 42 ),
		'field_repeater',
		2,
		4,
		123
	);

	afza_test_assert( 'Banner' === Row_Context::value( 'field_title' ), 'text subfield' );
	afza_test_assert( 42 === Row_Context::value( 'field_image' ), 'image subfield' );
	afza_test_assert( null === Row_Context::value( 'field_unknown' ), 'unknown subfield' );
	afza_test_assert( 2 === Row_Context::index(), 'row index' );
	afza_test_assert( 123 === Row_Context::data_id(), 'row data id' );

	Row_Context::pop();
	afza_test_assert( null === Row_Context::value( 'field_title' ), 'context cleanup' );

	echo "OK repeater row context\n";
}
