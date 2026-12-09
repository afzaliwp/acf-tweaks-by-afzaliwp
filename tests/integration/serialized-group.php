<?php
/**
 * Integration test for the Serialized Group against a real WordPress + ACF.
 *
 * Creates a temporary post, attachment and options, registers a local field
 * group (never saved to the database), exercises the real ACF save/validate
 * pipeline and removes everything it created.
 *
 * Run from the plugin directory on any WP + ACF site:
 *
 *   wp eval-file tests/integration/serialized-group.php
 *
 * @package AfzaliWP\ACF_Tweaks
 */

if ( ! defined( 'ABSPATH' ) || ! function_exists( 'acf_register_field_type' ) ) {
	fwrite( STDERR, "Not a WordPress + ACF request.\n" );
	exit( 1 );
}

if ( ! class_exists( \AfzaliWP\ACF_Tweaks\Features\Serialized_Group\Field::class ) ) {
	fwrite( STDERR, "ACF Tweaks by AfzaliWP is not active, or the Serialized Group feature is off.\n" );
	exit( 1 );
}

$fail = static function ( string $message ): void {
	fwrite( STDERR, "FAILED: $message\n" );
	exit( 1 );
};

$check = static function ( bool $condition, string $message ) use ( $fail ): void {
	if ( ! $condition ) {
		$fail( $message );
	}
};

$type = \AfzaliWP\ACF_Tweaks\Features\Serialized_Group\Field::NAME;

/*
 * Field group: one Serialized Group with every Phase 1 sub field type plus two
 * nested groups, next to a native Group used as the control.
 */
acf_add_local_field_group(
	array(
		'key'    => 'group_afza_sg_test',
		'title'  => 'AfzaliWP Serialized Group test',
		'fields' => array(
			array(
				'key'          => 'field_afza_hero',
				'name'         => 'hero',
				'label'        => 'Hero',
				'type'         => $type,
				'layout'       => 'row',
				'sub_fields'   => array(), // filled below, see acf_add_local_field()
			),
			array(
				'key'          => 'field_afza_plain',
				'name'         => 'plain',
				'label'        => 'Native group (control)',
				'type'         => 'group',
			),
		),
	)
);

// Local field groups take sub fields as a flat list with "parent" set.
$sub_fields = array(
	array( 'key' => 'field_afza_title', 'name' => 'title', 'label' => 'Title', 'type' => 'text', 'required' => 1 ),
	array( 'key' => 'field_afza_textarea', 'name' => 'textarea', 'label' => 'Textarea', 'type' => 'textarea' ),
	array( 'key' => 'field_afza_number', 'name' => 'number', 'label' => 'Number', 'type' => 'number' ),
	array( 'key' => 'field_afza_range', 'name' => 'range', 'label' => 'Range', 'type' => 'range', 'default_value' => 3 ),
	array( 'key' => 'field_afza_email', 'name' => 'email', 'label' => 'Email', 'type' => 'email' ),
	array( 'key' => 'field_afza_url', 'name' => 'url', 'label' => 'URL', 'type' => 'url' ),
	array( 'key' => 'field_afza_password', 'name' => 'password', 'label' => 'Password', 'type' => 'password' ),
	array( 'key' => 'field_afza_true_false', 'name' => 'true_false', 'label' => 'True/False', 'type' => 'true_false' ),
	array( 'key' => 'field_afza_select', 'name' => 'select', 'label' => 'Select', 'type' => 'select', 'multiple' => 1, 'choices' => array( 'red' => 'Red', 'blue' => 'Blue' ) ),
	array( 'key' => 'field_afza_checkbox', 'name' => 'checkbox', 'label' => 'Checkbox', 'type' => 'checkbox', 'choices' => array( 'a' => 'A', 'b' => 'B' ) ),
	array( 'key' => 'field_afza_radio', 'name' => 'radio', 'label' => 'Radio', 'type' => 'radio', 'choices' => array( 'one' => 'One', 'two' => 'Two' ) ),
	array( 'key' => 'field_afza_button_group', 'name' => 'button_group', 'label' => 'Button Group', 'type' => 'button_group', 'choices' => array( 'sm' => 'S', 'lg' => 'L' ) ),
	array( 'key' => 'field_afza_image', 'name' => 'image', 'label' => 'Image', 'type' => 'image', 'return_format' => 'array' ),
	array( 'key' => 'field_afza_file', 'name' => 'file', 'label' => 'File', 'type' => 'file', 'return_format' => 'id' ),
	array( 'key' => 'field_afza_gallery', 'name' => 'gallery', 'label' => 'Gallery', 'type' => 'gallery', 'return_format' => 'id' ),
	array( 'key' => 'field_afza_color', 'name' => 'color', 'label' => 'Color', 'type' => 'color_picker' ),
	array( 'key' => 'field_afza_date', 'name' => 'date', 'label' => 'Date', 'type' => 'date_picker', 'return_format' => 'Ymd' ),
	array( 'key' => 'field_afza_datetime', 'name' => 'datetime', 'label' => 'Date time', 'type' => 'date_time_picker', 'return_format' => 'Y-m-d H:i:s' ),
	array( 'key' => 'field_afza_time', 'name' => 'time', 'label' => 'Time', 'type' => 'time_picker', 'return_format' => 'H:i:s' ),
	array( 'key' => 'field_afza_wysiwyg', 'name' => 'wysiwyg', 'label' => 'WYSIWYG', 'type' => 'wysiwyg' ),
	array( 'key' => 'field_afza_link', 'name' => 'link', 'label' => 'Link', 'type' => 'link', 'return_format' => 'array' ),
	array( 'key' => 'field_afza_oembed', 'name' => 'oembed', 'label' => 'oEmbed', 'type' => 'oembed' ),
	array(
		'key'   => 'field_afza_inner',
		'name'  => 'inner',
		'label' => 'Nested native group',
		'type'  => 'group',
	),
	array(
		'key'   => 'field_afza_nested',
		'name'  => 'nested',
		'label' => 'Nested serialized group',
		'type'  => $type,
	),
);

foreach ( $sub_fields as $sub_field ) {
	$sub_field['parent'] = 'field_afza_hero';
	acf_add_local_field( $sub_field );
}

// Children of the nested groups and of the control group.
acf_add_local_field( array( 'key' => 'field_afza_inner_x', 'name' => 'x', 'label' => 'X', 'type' => 'text', 'parent' => 'field_afza_inner' ) );
acf_add_local_field( array( 'key' => 'field_afza_nested_y', 'name' => 'y', 'label' => 'Y', 'type' => 'text', 'parent' => 'field_afza_nested' ) );
acf_add_local_field( array( 'key' => 'field_afza_plain_title', 'name' => 'title', 'label' => 'Title', 'type' => 'text', 'parent' => 'field_afza_plain' ) );

// Fixture post + attachment (the image/file fields attach uploads to the post, so never touch real media).
$post_id = wp_insert_post(
	array(
		'post_title'  => 'AfzaliWP Serialized Group test',
		'post_status' => 'draft',
		'post_type'   => 'post',
	),
	true
);
if ( is_wp_error( $post_id ) ) {
	$fail( 'could not create the test post: ' . $post_id->get_error_message() );
}

$upload = wp_upload_bits( 'afzaliwp-test.txt', null, 'test' );
$attachment_id = 0;
if ( empty( $upload['error'] ) ) {
	$attachment_id = wp_insert_attachment(
		array( 'post_mime_type' => 'text/plain', 'post_title' => 'AfzaliWP test', 'post_status' => 'inherit' ),
		$upload['file']
	);
}

$cleanup = static function () use ( $post_id, $attachment_id, $upload ): void {
	wp_delete_post( $post_id, true );
	wp_delete_attachment( $attachment_id, true );
	if ( ! empty( $upload['file'] ) && file_exists( $upload['file'] ) ) {
		unlink( $upload['file'] );
	}
	delete_option( 'options_hero' );
	delete_option( '_options_hero' );
	acf_remove_local_field_group( 'group_afza_sg_test' );
};

try {
	$image = $attachment_id ? $attachment_id : 0;

	// What the ACF form posts: parent key => [ sub field key => value ].
	$input = array(
		'field_afza_hero'  => array(
			'field_afza_title'        => 'Welcome',
			'field_afza_textarea'     => "Line one\nLine two",
			'field_afza_number'       => '1,250',
			'field_afza_range'        => '7',
			'field_afza_email'        => 'hello@example.com',
			'field_afza_url'          => 'https://afzaliwp.com',
			'field_afza_password'     => 'secret',
			'field_afza_true_false'   => '1',
			'field_afza_select'       => array( 'red', 'blue' ),
			'field_afza_checkbox'     => array( 'b' ),
			'field_afza_radio'        => 'two',
			'field_afza_button_group' => 'lg',
			'field_afza_image'        => (string) $image,
			'field_afza_file'         => (string) $image,
			'field_afza_gallery'      => array( (string) $image ),
			'field_afza_color'        => '#611dd0',
			'field_afza_date'         => '20260105',
			'field_afza_datetime'     => '2026-01-05 10:30:00',
			'field_afza_time'         => '10:30:00',
			'field_afza_wysiwyg'      => '<p>Body</p>',
			'field_afza_link'         => array( 'title' => 'Shop', 'url' => 'https://afzaliwp.com/shop', 'target' => '' ),
			'field_afza_oembed'       => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
			'field_afza_inner'        => array( 'field_afza_inner_x' => 'inner value' ),
			'field_afza_nested'       => array( 'field_afza_nested_y' => 'nested value' ),
		),
		'field_afza_plain' => array( 'field_afza_plain_title' => 'Native title' ),
	);

	// 1. The real form pipeline: validate, then save.
	$_POST['acf'] = $input;
	acf_validate_save_post( false );
	$check( empty( acf_get_validation_errors() ), 'validation passes for every Phase 1 sub field type: ' . wp_json_encode( acf_get_validation_errors() ) );
	acf_save_post( $post_id );
	unset( $_POST['acf'] );

	// 2. Row count: 2 for 23 serialized sub fields (+2 nested groups), 4 for the native control group.
	$all_meta = get_post_meta( $post_id );
	$acf_rows = static function ( array $meta, array $prefixes ): int {
		$count = 0;
		foreach ( array_keys( $meta ) as $key ) {
			foreach ( $prefixes as $prefix ) {
				if ( $key === $prefix || 0 === strpos( $key, $prefix ) || 0 === strpos( $key, '_' . $prefix ) ) {
					++$count;
					continue 2;
				}
			}
		}
		return $count;
	};
	$check( 2 === $acf_rows( $all_meta, array( 'hero' ) ), 'serialized group with 23 sub fields uses exactly 2 meta rows, got ' . $acf_rows( $all_meta, array( 'hero' ) ) . ': ' . implode( ', ', array_keys( $all_meta ) ) );
	$check( 4 === $acf_rows( $all_meta, array( 'plain' ) ), 'native control group with 1 sub field uses 4 meta rows' );

	// 3. Raw storage is one array keyed by sub field names, no meta_query-style rows for sub fields.
	$raw = get_post_meta( $post_id, 'hero', true );
	$check( is_array( $raw ) && 'Welcome' === ( $raw['title'] ?? null ), 'get_post_meta returns the raw array keyed by names' );
	$check( 'field_afza_hero' === get_post_meta( $post_id, '_hero', true ), 'reference row points to the field key' );
	$check( 1250 === (int) ( $raw['number'] ?? 0 ) && array( 'red', 'blue' ) === ( $raw['select'] ?? null ) && 'two' === ( $raw['radio'] ?? null ), 'sub field types applied their own storage logic (number, select, radio)' );
	$check( $image === (int) ( $raw['image'] ?? 0 ) && $image === (int) ( $raw['file'] ?? 0 ) && array( $image ) === array_map( 'intval', (array) ( $raw['gallery'] ?? array() ) ), 'image, file and gallery stored as attachment IDs' );
	$check( array( 'title' => 'Shop', 'url' => 'https://afzaliwp.com/shop', 'target' => '' ) === ( $raw['link'] ?? null ), 'link stored as array' );
	$check( 'inner value' === ( $raw['inner']['x'] ?? null ) && 'nested value' === ( $raw['nested']['y'] ?? null ), 'nested native and nested serialized groups stored inside the same row' );

	// 4. Formatted values through the public API.
	$hero = get_field( 'hero', $post_id );
	$check( is_array( $hero ) && 'Welcome' === ( $hero['title'] ?? null ), 'get_field returns an array keyed by names' );
	$check( $image === ( $hero['image']['ID'] ?? 0 ) && ! empty( $hero['image']['url'] ), 'image honours its return format (array)' );
	$check( 'Shop' === ( $hero['link']['title'] ?? null ) && is_array( $hero['select'] ?? null ), 'link and select formatted like native fields' );
	// Date output depends on locale plugins (Jalali, ...), so compare against ACF's own formatter.
	$date_field = acf_get_field( 'field_afza_date' );
	$check( ! empty( $hero['date'] ) && acf_format_value( $raw['date'], $post_id, $date_field ) === $hero['date'] && ! empty( $hero['time'] ) && ! empty( $hero['wysiwyg'] ) && 'https://www.youtube.com/watch?v=dQw4w9WgXcQ' === ( $raw['oembed'] ?? null ), 'date, time, wysiwyg and oembed are formatted exactly like native fields' );
	$check( '7' === (string) ( $hero['range'] ?? '' ), 'range has its submitted value' );
	$check( 'inner value' === ( $hero['inner']['x'] ?? null ) && 'nested value' === ( $hero['nested']['y'] ?? null ), 'nested groups format recursively' );

	// 5. get_field with format_value = false returns raw values, keyed by field keys like the native Group.
	$raw_api = get_field( 'hero', $post_id, false );
	$check( (string) $image === (string) ( $raw_api['field_afza_image'] ?? '' ) && 'two' === ( $raw_api['field_afza_radio'] ?? null ) && ! isset( $raw_api['image'] ), 'get_field( $selector, $post_id, false ) returns raw values keyed by field keys' );

	// 6. Other ACF APIs.
	$fields = get_fields( $post_id );
	$check( isset( $fields['hero'], $fields['plain'] ), 'get_fields() lists the serialized group next to the native one' );

	$object = get_field_object( 'hero', $post_id );
	$check( 'Welcome' === ( $object['value']['title'] ?? null ) && ! empty( $object['sub_fields'] ), 'get_field_object() exposes value and sub_fields' );

	$rows = 0;
	$sub  = null;
	while ( have_rows( 'hero', $post_id ) ) {
		the_row();
		$sub = get_sub_field( 'title' );
		++$rows;
	}
	$check( 1 === $rows && 'Welcome' === $sub, 'have_rows()/the_row()/get_sub_field() loop over the group exactly once' );

	$schema = acf_get_field_rest_schema( $object );
	$check( isset( $schema['properties']['title'], $schema['properties']['image'], $schema['properties']['nested'] ), 'REST schema describes the sub fields' );

	$rest = acf_format_value_for_rest( get_field( 'hero', $post_id, false ), $post_id, $object );
	$check( 'Welcome' === ( $rest['title'] ?? null ) && 'two' === ( $rest['radio'] ?? null ), 'REST formatting maps sub fields to their names: ' . wp_json_encode( is_array( $rest ) ? array_keys( $rest ) : $rest ) );
	$check( ! empty( $rest['image'] ) && ! empty( $rest['nested']['y'] ), 'REST formatting applies sub field return formats, nested included: ' . wp_json_encode( $rest['image'] ?? null ) );

	// 7. Programmatic updates by key and by name.
	update_field( 'field_afza_hero', array( 'field_afza_title' => 'By key' ), $post_id );
	$check( 'By key' === get_field( 'hero', $post_id )['title'] && 'hello@example.com' === get_field( 'hero', $post_id )['email'], 'update_field() by key, partial, keeps the other sub fields' );

	update_field( 'hero', array( 'title' => 'By name', 'inner' => array( 'x' => 'inner 2' ) ), $post_id );
	$check( 'By name' === get_field( 'hero', $post_id )['title'] && 'inner 2' === get_field( 'hero', $post_id )['inner']['x'], 'update_field() by name with nested group' );

	// 8. Direct sub field writes never create their own rows.
	update_field( 'field_afza_title', 'Direct', $post_id );
	update_field( 'hero_url', 'https://afzaliwp.com/direct', $post_id );
	update_field( 'field_afza_radio', 'one', $post_id ); // update_sub_field() is repeater-only in ACF (needs a row index); sub fields of groups are updated by key or name.
	update_field( 'field_afza_inner_x', 'deep', $post_id );
	update_field( 'hero_number', '42', $post_id );
	$check( 'Direct' === get_field( 'hero', $post_id )['title'] && 'https://afzaliwp.com/direct' === get_field( 'hero', $post_id )['url'] && 'one' === get_field( 'hero', $post_id )['radio'] && 'deep' === get_field( 'hero', $post_id )['inner']['x'] && 42 === (int) get_field( 'hero', $post_id )['number'], 'update_field()/update_sub_field() on sub fields update the array' );
	$check( 'Direct' === get_field( 'hero_title', $post_id ) && 'deep' === get_field( 'hero_inner_x', $post_id ) && 'Shop' === get_field( 'hero_link', $post_id )['title'], 'get_field() by db-style sub field name reads from the array' );
	$all_meta = get_post_meta( $post_id );
	$check( 2 === $acf_rows( $all_meta, array( 'hero' ) ), 'still exactly 2 rows after direct sub field writes, got ' . implode( ', ', array_keys( $all_meta ) ) );

	// 9. Deleting a sub field (by key and by name) removes just its key.
	delete_field( 'field_afza_title', $post_id );
	delete_field( 'hero_url', $post_id );
	$raw = get_post_meta( $post_id, 'hero', true );
	$check( ! array_key_exists( 'title', $raw ) && ! array_key_exists( 'url', $raw ) && null === get_field( 'hero', $post_id )['title'], 'delete_field() on a sub field removes the key' );
	$check( 2 === $acf_rows( get_post_meta( $post_id ), array( 'hero' ) ), 'still 2 rows after deleting a sub field' );

	// 10. Deleting the group leaves nothing behind.
	delete_field( 'hero', $post_id );
	$all_meta = get_post_meta( $post_id );
	$check( ! isset( $all_meta['hero'], $all_meta['_hero'] ) && 0 === $acf_rows( $all_meta, array( 'hero' ) ), 'delete_field() removes the value and reference rows' );
	$check( 4 === $acf_rows( $all_meta, array( 'plain' ) ), 'the native control group is unaffected' );

	// 11. Options pages use the same two-row layout.
	update_field( 'field_afza_hero', array( 'field_afza_title' => 'Option title' ), 'option' );
	$check( 'Option title' === get_field( 'hero', 'option' )['title'], 'get_field() on an options page' );
	$check( false !== get_option( 'options_hero' ) && 'field_afza_hero' === get_option( '_options_hero' ) && false === get_option( 'options_hero_title' ), 'options page stores options_hero + _options_hero only' );
} catch ( Throwable $e ) {
	$cleanup();
	fwrite( STDERR, 'FAILED: ' . $e->getMessage() . "\n" . $e->getTraceAsString() . "\n" );
	exit( 1 );
}

$cleanup();

// Sanity check that cleanup worked.
$check( null === get_post( $post_id ) && false === get_option( 'options_hero' ), 'cleanup removed the test post, attachment and options' );

echo "OK serialized group (WordPress " . get_bloginfo( 'version' ) . ', ACF ' . ACF_VERSION . ")\n";
