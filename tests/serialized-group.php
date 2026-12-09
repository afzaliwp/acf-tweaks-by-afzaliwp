<?php
/**
 * Serialized Group storage logic against the ACF stubs (no WordPress, no ACF).
 *
 * Run: php tests/serialized-group.php
 */

namespace {
	require __DIR__ . '/stubs.php';
	require __DIR__ . '/stubs-acf.php';
	require dirname( __DIR__ ) . '/acf-tweaks-by-afzaliwp.php';

	use AfzaliWP\ACF_Tweaks\Features\Serialized_Group\Field;

	$GLOBALS['afza_test']['fields'] = array(
		'field_hero'   => array(
			'ID'         => 101,
			'key'        => 'field_hero',
			'name'       => 'hero',
			'_name'      => 'hero',
			'type'       => Field::NAME,
			'sub_fields' => array(
				array( 'key' => 'field_title', 'name' => 'title', '_name' => 'title', 'type' => 'text', 'parent' => 'field_hero' ),
				array( 'key' => 'field_count', 'name' => 'count', '_name' => 'count', 'type' => 'number', 'parent' => 'field_hero' ),
				array(
					'key'        => 'field_inner',
					'name'       => 'inner',
					'_name'      => 'inner',
					'type'       => 'group', // native Group nested inside the serialized one
					'parent'     => 'field_hero',
					'sub_fields' => array( array( 'key' => 'field_x', 'name' => 'x', '_name' => 'x', 'type' => 'text', 'parent' => 'field_inner' ) ),
				),
			),
		),
		'field_title' => array( 'key' => 'field_title', 'name' => 'title', '_name' => 'title', 'type' => 'text', 'parent' => 'field_hero' ),
		'field_inner' => array( 'ID' => 102, 'key' => 'field_inner', 'name' => 'inner', '_name' => 'inner', 'type' => 'group', 'parent' => 'field_hero', 'sub_fields' => array( array( 'key' => 'field_x', 'name' => 'x', '_name' => 'x', 'type' => 'text', 'parent' => 'field_inner' ) ) ),
		'field_count' => array( 'key' => 'field_count', 'name' => 'count', '_name' => 'count', 'type' => 'number', 'parent' => 'field_hero' ),
		'field_x'     => array( 'key' => 'field_x', 'name' => 'x', '_name' => 'x', 'type' => 'text', 'parent' => 'field_inner' ),
	);

	// Field types apply their own storage logic through this chain (ACF variations).
	add_filter(
		'acf/update_value',
		static function ( $value, $post_id, $sub_field ) {
			return 'number' === $sub_field['type'] ? ( (int) $value ) * 10 : $value;
		},
		10,
		3
	);

	$type  = new Field();
	$hero  = $GLOBALS['afza_test']['fields']['field_hero'];
	$title = $GLOBALS['afza_test']['fields']['field_title'];
	$x     = $GLOBALS['afza_test']['fields']['field_x'];
	$meta  = array();

	afza_test_assert( Field::NAME === $type->name && 'layout' === $type->category, 'registered under its own name in the layout category' );

	// 1. Saving returns one array keyed by sub field names; nothing is written by the field itself.
	$stored = $type->update_value(
		array( 'field_title' => 'Hello', 'field_count' => '2', 'field_inner' => array( 'field_x' => 'deep' ) ),
		5,
		$hero
	);
	afza_test_assert( array( 'title' => 'Hello', 'count' => 20, 'inner' => array( 'x' => 'deep' ) ) === $stored, 'one array keyed by sub field names, types processed' );
	afza_test_assert( array() === $GLOBALS['afza_test']['meta'], 'update_value does not write meta itself (ACF persists the return value)' );
	$flushed = $GLOBALS['afza_test']['flush'];
	afza_test_assert( in_array( '5:hero_title', $flushed, true ) && in_array( '5:hero_inner_x', $flushed, true ) && in_array( '5:hero_inner', $flushed, true ), 'formatted-value caches of sub fields (nested included) are flushed' );

	// ACF core persists the return value + reference.
	acf_update_metadata( 5, 'hero', $stored );
	acf_update_metadata( 5, 'hero', 'field_hero', true );

	// 2. Loading rebuilds the native [ sub_key => value ] shape, nested group included.
	$loaded = $type->load_value( acf_get_metadata( 5, 'hero' ), 5, $hero );
	afza_test_assert( array( 'field_title' => 'Hello', 'field_count' => 20, 'field_inner' => array( 'field_x' => 'deep' ) ) === $loaded, 'load_value returns the native key-based shape' );

	// 3. Partial update (names instead of keys) keeps untouched sub fields.
	$GLOBALS['afza_test']['meta']['5:hero']['old'] = 'stale';
	$stored = $type->update_value( array( 'title' => 'Changed' ), 5, $hero );
	afza_test_assert( array( 'title' => 'Changed', 'count' => 20, 'inner' => array( 'x' => 'deep' ) ) === $stored, 'absent sub fields keep their value, removed sub field keys are dropped' );

	// 4. Non-array input means "delete" (native behavior).
	afza_test_assert( null === $type->update_value( '', 5, $hero ), 'non-array value asks ACF to delete' );

	// 5. Direct sub field writes are merged into the parent array, never into their own meta row.
	afza_test_assert( true === apply_filters( 'acf/pre_update_value', null, 'Direct', 5, $title ), 'direct sub field update intercepted' );
	afza_test_assert( 'Direct' === acf_get_metadata( 5, 'hero' )['title'], 'merged into the parent array' );
	afza_test_assert( 'field_hero' === acf_get_metadata( 5, 'hero', true ), 'reference kept in sync' );
	afza_test_assert( ! isset( $GLOBALS['afza_test']['meta']['5:hero_title'] ) && ! isset( $GLOBALS['afza_test']['meta']['5:_hero_title'] ), 'no own meta rows for the sub field' );

	// 6. Nested sub field (inside a native Group) is addressed through its path.
	apply_filters( 'acf/pre_update_value', null, 'Deeper', 5, $x );
	afza_test_assert( 'Deeper' === acf_get_metadata( 5, 'hero' )['inner']['x'], 'nested path written inside the array' );

	// 7. Null deletes the key.
	apply_filters( 'acf/pre_update_value', null, null, 5, $title );
	afza_test_assert( ! array_key_exists( 'title', acf_get_metadata( 5, 'hero' ) ), 'null removes the key' );

	// 8. delete_field( 'hero_inner_x' ) removes only that key, and sub field types still get their cleanup action.
	$cleanup = array();
	add_action( 'acf/delete_value', static function ( $post_id, $name, $field ) use ( &$cleanup ) { $cleanup[] = $name; }, 10, 3 );
	do_action( 'acf/delete_value', 5, 'hero_inner_x', $x );
	afza_test_assert( ! array_key_exists( 'x', acf_get_metadata( 5, 'hero' )['inner'] ), 'delete on a sub field removes its key' );

	// 9. Deleting the group forwards the action to leaf sub fields with DB-style names, not to nested groups.
	$cleanup = array();
	$type->delete_value( 5, 'hero', $hero );
	afza_test_assert( array( 'hero_title', 'hero_count', 'hero_inner_x' ) === $cleanup, 'leaf sub fields receive acf/delete_value once, nested groups do not' );

	// 10. Sub fields with own persistence (repeater) are refused, not silently lost.
	$GLOBALS['afza_test']['meta']       = array();
	$GLOBALS['afza_test']['did_wrong']  = array();
	$GLOBALS['afza_test']['errors']     = array();
	$repeater                           = array( 'key' => 'field_rep', 'name' => 'hero_rep', '_name' => 'rep', 'type' => 'repeater', 'parent' => 'field_hero' );
	$GLOBALS['afza_test']['fields']['field_rep'] = $repeater;

	afza_test_assert( false === apply_filters( 'acf/pre_update_value', null, array( array( 'a' => 1 ) ), 5, $repeater ), 'blocked type: update short-circuited' );
	afza_test_assert( array() === $GLOBALS['afza_test']['meta'], 'blocked type wrote nothing' );
	afza_test_assert( 1 === count( $GLOBALS['afza_test']['did_wrong'] ), 'blocked type reported via _doing_it_wrong' );

	$hero_with_repeater                       = $hero;
	$hero_with_repeater['sub_fields']['rep']  = $repeater;
	$GLOBALS['afza_test']['validated']        = array();
	$type->validate_value( true, array( 'field_title' => 'a', 'field_rep' => array( array( 'a' => 1 ) ) ), $hero_with_repeater, 'acf[field_hero]' );
	afza_test_assert( isset( $GLOBALS['afza_test']['errors']['acf[field_hero][field_rep]'] ) && in_array( 'field_title', $GLOBALS['afza_test']['validated'], true ), 'validation blocks the repeater and still validates the other sub fields' );

	// 11. Native groups are untouched by the interception (their parent is not serialized).
	$GLOBALS['afza_test']['meta'] = array();
	$native_child                 = array( 'key' => 'field_native_child', 'name' => 'native_child', '_name' => 'child', 'type' => 'text', 'parent' => 'field_native' );
	$GLOBALS['afza_test']['fields']['field_native'] = array( 'key' => 'field_native', 'name' => 'native', '_name' => 'native', 'type' => 'group' );
	afza_test_assert( null === apply_filters( 'acf/pre_update_value', null, 'x', 5, $native_child ), 'sub field of a native group passes through' );
	afza_test_assert( null === apply_filters( 'acf/pre_update_value', null, 'x', 5, array( 'key' => 'field_top', 'name' => 'top', '_name' => 'top', 'type' => 'text' ) ), 'top-level fields pass through without a field lookup' );

	// 12. Name-based selectors: DB-style names resolve through a request map, values come from the array.
	$GLOBALS['afza_test']['groups']       = array( array( 'key' => 'group_1', 'title' => 'Test', 'fields' => array( $hero ) ) );
	$GLOBALS['afza_test']['meta']['5:hero'] = array( 'title' => 'From array', 'inner' => array( 'x' => 'nested' ) );
	$inner                                  = $GLOBALS['afza_test']['fields']['field_inner'];

	afza_test_assert( 'field_title' === apply_filters( 'acf/load_reference', null, 'hero_title', 5 ), 'db-style name resolves to the field key' );
	afza_test_assert( 'field_x' === apply_filters( 'acf/load_reference', null, 'hero_inner_x', 5 ), 'nested db-style name resolves too' );
	$unknown  = apply_filters( 'acf/load_reference', null, 'unknown_name', 5 );
	$existing = apply_filters( 'acf/load_reference', 'field_existing', 'hero_title', 5 );
	afza_test_assert( null === $unknown && 'field_existing' === $existing, 'unknown names and existing references are untouched' );

	afza_test_assert( 'From array' === apply_filters( 'acf/pre_load_value', null, 5, $title ), 'sub field value read from the parent array' );
	afza_test_assert( array( 'field_x' => 'nested' ) === apply_filters( 'acf/pre_load_value', null, 5, $inner ), 'nested group sub field is converted to the key-based shape' );
	afza_test_assert( null === apply_filters( 'acf/pre_load_value', null, 5, $native_child ), 'sub field of a native group is left to ACF' );

	echo "OK serialized group storage\n";
}
