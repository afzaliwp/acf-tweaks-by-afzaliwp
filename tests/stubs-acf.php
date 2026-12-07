<?php
/**
 * ACF function and field-class stubs. Included only by tests that want ACF to
 * be "active", so the dependency guard can be exercised without them.
 *
 * The two field classes mirror the real acf_field / acf_field__group logic for
 * the methods the Serialized Group relies on (prepare_field_for_db, format_value,
 * validate_value, render_field_settings). Values live in a fake meta table.
 *
 * @package AfzaliWP\ACF_Tweaks
 */

namespace {
	defined( 'ABSPATH' ) || exit;

	function acf_get_field( $key ) { return $GLOBALS['afza_test']['fields'][ $key ] ?? false; }
	function acf_get_field_groups() { return $GLOBALS['afza_test']['groups'] ?? array( array( 'title' => 'Slider' ) ); }
	function acf_get_fields( $group ) { return $group['fields'] ?? array( $GLOBALS['afza_test']['fields']['field_repeater'] ); }
	function get_field( $key, $source = null ) {
		return 'field_repeater' === $key && 99 === $source
			? array( array( 'image' => 11 ), array( 'image' => 22 ) )
			: array();
	}
	function acf_get_url() { return 'https://example.com/wp-content/plugins/acf/'; }
	function acf_is_array( $mixed ) { return is_array( $mixed ); }
	function acf_get_field_type( $name ) { return (object) array( 'name' => $name, 'label' => ucfirst( str_replace( '_', ' ', $name ) ) ); }
	function acf_extract_var( &$array, $key, $default = null ) {
		if ( ! is_array( $array ) || ! isset( $array[ $key ] ) ) { return $default; }
		$value = $array[ $key ];
		unset( $array[ $key ] );
		return $value;
	}
	function acf_register_field_type( $class ) { $GLOBALS['afza_test']['field_types'][] = $class; }
	function acf_flush_value_cache( $post_id = 0, $field_name = '' ) { $GLOBALS['afza_test']['flush'][] = "$post_id:$field_name"; }
	function acf_add_validation_error( $input, $message = '' ) { $GLOBALS['afza_test']['errors'][ $input ] = $message; }
	function _doing_it_wrong( $function, $message, $version = '' ) { $GLOBALS['afza_test']['did_wrong'][] = "$function: $message"; }

	function afza_test_meta_key( $post_id, $name, $hidden = false ) { return "$post_id:" . ( $hidden ? '_' : '' ) . $name; }

	function acf_get_metadata( $post_id = 0, $name = '', $hidden = false ) { return $GLOBALS['afza_test']['meta'][ afza_test_meta_key( $post_id, $name, $hidden ) ] ?? null; }
	function acf_update_metadata( $post_id = 0, $name = '', $value = '', $hidden = false ) { $GLOBALS['afza_test']['meta'][ afza_test_meta_key( $post_id, $name, $hidden ) ] = $value; return true; }
	function acf_delete_metadata( $post_id = 0, $name = '', $hidden = false ) { unset( $GLOBALS['afza_test']['meta'][ afza_test_meta_key( $post_id, $name, $hidden ) ] ); return true; }

	/** Minimal replica of ACF's field type base class. */
	if ( ! class_exists( 'acf_field', false ) ) {
		#[\AllowDynamicProperties]
		abstract class acf_field {
			public $name = '';
			public $label = '';
			public $category = '';
			public $description = '';
			public $preview_image = '';
			public $doc_url = '';
			public $defaults = array();
			public $have_rows = 'single';

			public function __construct() { $this->initialize(); }
			abstract public function initialize();

			public function add_filter( $tag = '', $function_to_add = '', $priority = 10, $accepted_args = 1 ) { add_filter( $tag, $function_to_add, $priority, $accepted_args ); }
			public function add_action( $tag = '', $function_to_add = '', $priority = 10, $accepted_args = 1 ) { add_action( $tag, $function_to_add, $priority, $accepted_args ); }
			public function add_field_filter( $tag = '', $function_to_add = '', $priority = 10, $accepted_args = 1 ) { $this->add_filter( $tag . '/type=' . $this->name, $function_to_add, $priority, $accepted_args ); }
			public function add_field_action( $tag = '', $function_to_add = '', $priority = 10, $accepted_args = 1 ) { $this->add_action( $tag . '/type=' . $this->name, $function_to_add, $priority, $accepted_args ); }
		}
	}

	/** Minimal replica of the native Group field: same shape handling, per-field meta writes. */
	if ( ! class_exists( 'acf_field__group', false ) ) {
		#[\AllowDynamicProperties]
		class acf_field__group extends acf_field {
			public function initialize() {
				$this->name     = 'group';
				$this->label    = 'Group';
				$this->defaults = array( 'sub_fields' => array(), 'layout' => 'block' );
			}

			public function load_value( $value, $post_id, $field ) {
				if ( empty( $field['sub_fields'] ) ) { return $value; }
				$field = $this->prepare_field_for_db( $field );
				$value = array();
				foreach ( $field['sub_fields'] as $sub_field ) { $value[ $sub_field['key'] ] = acf_get_metadata( $post_id, $sub_field['name'] ); }
				return $value;
			}

			public function format_value( $value, $post_id, $field, $escape_html = false ) {
				if ( empty( $value ) ) { return false; }
				$field = $this->prepare_field_for_db( $field );
				foreach ( $field['sub_fields'] as $sub_field ) { $value[ $sub_field['_name'] ] = acf_extract_var( $value, $sub_field['key'] ); }
				return $value;
			}

			public function update_value( $value, $post_id, $field ) {
				if ( ! acf_is_array( $value ) || empty( $field['sub_fields'] ) ) { return null; }
				$field = $this->prepare_field_for_db( $field );
				foreach ( $field['sub_fields'] as $sub_field ) {
					if ( isset( $value[ $sub_field['key'] ] ) ) { $v = $value[ $sub_field['key'] ]; } elseif ( isset( $value[ $sub_field['_name'] ] ) ) { $v = $value[ $sub_field['_name'] ]; } else { continue; }
					acf_update_metadata( $post_id, $sub_field['name'], $v );
					acf_update_metadata( $post_id, $sub_field['name'], $sub_field['key'], true );
				}
				return '';
			}

			public function delete_value( $post_id, $meta_key, $field ) {
				if ( empty( $field['sub_fields'] ) ) { return; }
				$field = $this->prepare_field_for_db( $field );
				foreach ( $field['sub_fields'] as $sub_field ) { do_action( 'acf/delete_value', $post_id, $sub_field['name'], $sub_field ); }
			}

			public function validate_value( $valid, $value, $field, $input ) {
				if ( empty( $value ) || empty( $field['sub_fields'] ) ) { return $valid; }
				foreach ( $field['sub_fields'] as $sub_field ) { if ( isset( $value[ $sub_field['key'] ] ) ) { $GLOBALS['afza_test']['validated'][] = $sub_field['key']; } }
				return $valid;
			}

			public function prepare_field_for_db( $field ) {
				if ( empty( $field['sub_fields'] ) ) { return $field; }
				foreach ( $field['sub_fields'] as &$sub_field ) { $sub_field['name'] = $field['name'] . '_' . $sub_field['_name']; }
				return $field;
			}

			public function render_field_settings( $field ) { echo '<div class="acf-field-setting-sub_fields" data-setting="group"></div>'; }
		}
	}
}
