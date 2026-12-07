<?php
/**
 * ACF function stubs. Included only by tests that want ACF to be "active",
 * so the dependency guard can be exercised without them.
 *
 * @package AfzaliWP\ACF_Addon
 */

namespace {
	defined( 'ABSPATH' ) || exit;

	function acf_get_field( $key ) { return $GLOBALS['afza_test']['fields'][ $key ] ?? false; }
	function acf_get_field_groups() { return array( array( 'title' => 'Slider' ) ); }
	function acf_get_fields( $group ) { return array( $GLOBALS['afza_test']['fields']['field_repeater'] ); }
	function get_field( $key, $source = null ) {
		return 'field_repeater' === $key && 99 === $source
			? array( array( 'image' => 11 ), array( 'image' => 22 ) )
			: array();
	}
}
