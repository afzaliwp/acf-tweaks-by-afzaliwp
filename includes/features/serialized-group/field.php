<?php
/**
 * ACF field type: Serialized Group.
 *
 * Behaves like the native Group field in the editor, templates and REST, but
 * stores every sub field value inside one meta row (the parent field name)
 * instead of one row per sub field. The parent keeps its usual ACF reference
 * row, so a group with five sub fields is two rows instead of twelve.
 *
 * Stored shape (raw meta, array keys are the sub field names):
 *
 *   [ 'title' => 'Welcome', 'subtitle' => 'Discover our products', 'image' => 123, ... ]
 *
 * Lifecycle strategy: inherit everything from acf_field__group and override
 * only persistence. Values are processed with the same `acf/update_value`
 * and `acf/load_value` filter chains ACF uses for individual fields, so each
 * sub field type still applies its own storage logic, minus the meta write.
 *
 * @package AfzaliWP\ACF_Tweaks
 */

namespace AfzaliWP\ACF_Tweaks\Features\Serialized_Group;

use acf_field__group;

defined( 'ABSPATH' ) || exit;

final class Field extends acf_field__group {

	public const NAME = 'serialized_group';

	/**
	 * Field types whose children can be serialized together with the parent.
	 * A native Group nested inside a Serialized Group is stored the same way.
	 */
	private const NESTABLE_TYPES = array( 'group', self::NAME );

	/**
	 * Field types that persist their own meta rows (row counters, per-cell
	 * keys, clones). They cannot live inside the array and are refused
	 * instead of silently losing data.
	 */
	private const BLOCKED_TYPES = array( 'repeater', 'flexible_content', 'clone' );

	/**
	 * Types that go through the generic storage path but have not been validated
	 * yet (side effects such as term sync or bidirectional relationships need
	 * dedicated testing). Saved normally, flagged in the field editor.
	 */
	private const UNVALIDATED_TYPES = array( 'post_object', 'relationship', 'taxonomy', 'user', 'google_map' );

	/**
	 * Guards delete_children() against re-entering intercept_sub_delete().
	 *
	 * @var bool
	 */
	private static $deleting = false;

	/**
	 * Lazy map of DB-style sub field names (hero_title) to field keys, built once
	 * per request. Native groups resolve these through a reference meta row per
	 * sub field; the serialized layout has none, so the map fills that gap.
	 *
	 * @var array|null
	 */
	private static $reference_map = null;

	public function initialize() {
		$this->name          = self::NAME;
		$this->label         = __( 'Serialized Group', 'acf-tweaks-by-afzaliwp' );
		$this->category      = 'layout';
		$this->description   = __( 'Stores every sub field value together in one meta row instead of one row per sub field. Not queryable per sub field.', 'acf-tweaks-by-afzaliwp' );
		$this->preview_image = acf_get_url() . '/assets/images/field-type-previews/field-preview-group.png';
		$this->doc_url       = 'https://github.com/afzaliwp/acf-tweaks-by-afzaliwp/blob/main/docs/SERIALIZED-GROUP.md';
		$this->defaults      = array(
			'sub_fields' => array(),
			'layout'     => 'block',
		);
		$this->have_rows     = 'single';

		// Same export/import handling as the native Group, registered under this type name.
		$this->add_field_filter( 'acf/prepare_field_for_export', array( $this, 'prepare_field_for_export' ) );
		$this->add_field_filter( 'acf/prepare_field_for_import', array( $this, 'prepare_field_for_import' ) );

		// Direct writes to a sub field (update_field( 'hero_title' ), update_sub_field()) must
		// land inside the parent array, never in a meta row of their own.
		add_filter( 'acf/pre_update_value', array( $this, 'intercept_sub_update' ), 10, 4 );
		add_action( 'acf/delete_value', array( $this, 'intercept_sub_delete' ), 5, 3 );

		// Name-based selectors (get_field( 'hero_title' )) have no reference row to resolve through.
		add_filter( 'acf/load_reference', array( $this, 'intercept_load_reference' ), 10, 3 );
		add_filter( 'acf/pre_load_value', array( $this, 'intercept_sub_load' ), 10, 3 );
	}

	/**
	 * Rebuilds the native shape [ sub_key => value ] from the stored array.
	 *
	 * @param mixed         $value   Raw parent meta: array keyed by sub field names.
	 * @param int|string    $post_id
	 * @param array         $field
	 * @return array
	 */
	public function load_value( $value, $post_id, $field ) {
		if ( empty( $field['sub_fields'] ) ) {
			return $value;
		}

		$field = $this->prepare_field_for_db( $field );
		$store = acf_is_array( $value ) ? $value : array();
		$value = array();

		foreach ( $field['sub_fields'] as $sub_field ) {
			$name = $sub_field['_name'];
			$raw  = array_key_exists( $name, $store ) ? $store[ $name ] : null;

			// Mirrors acf_get_value(): fall back to the default when nothing is stored.
			if ( null === $raw && isset( $sub_field['default_value'] ) ) {
				$raw = $sub_field['default_value'];
			}

			$value[ $sub_field['key'] ] = $this->load_sub_value( $raw, $post_id, $sub_field );
		}

		return $value;
	}

	/**
	 * Turns [ sub_key|sub_name => value ] into the stored array and hands it
	 * back to ACF, which persists it with one write, writes the reference and
	 * flushes the value cache (see acf_update_value()).
	 *
	 * @param mixed      $value
	 * @param int|string $post_id
	 * @param array      $field
	 * @return array|null Null tells ACF to delete the value (native behavior).
	 */
	public function update_value( $value, $post_id, $field ) {
		if ( ! acf_is_array( $value ) || empty( $field['sub_fields'] ) ) {
			return null;
		}

		$stored = $this->build_stored( $value, $post_id, $field );

		// ACF flushes only this field after persisting; sub field values live in the
		// same row, so their formatted-value caches ({post}:hero_title:formatted) go stale otherwise.
		$this->flush_sub_caches( $post_id, $field );

		return $stored;
	}

	/**
	 * Sub fields have no meta of their own, so only their type-specific cleanup
	 * needs to run. ACF then deletes the parent row and its reference.
	 *
	 * @param int|string $post_id
	 * @param string     $meta_key
	 * @param array      $field
	 * @return void
	 */
	public function delete_value( $post_id, $meta_key, $field ) {
		self::$deleting = true;

		try {
			$this->delete_children( $post_id, $field );
		} finally {
			self::$deleting = false;
		}

		$this->flush_sub_caches( $post_id, $field );
	}

	/**
	 * Native validation, plus a hard stop for sub field types that cannot be stored.
	 *
	 * @param bool   $valid
	 * @param mixed  $value
	 * @param array  $field
	 * @param string $input
	 * @return bool
	 */
	public function validate_value( $valid, $value, $field, $input ) {
		$valid = parent::validate_value( $valid, $value, $field, $input );

		foreach ( (array) ( $field['sub_fields'] ?? array() ) as $sub_field ) {
			if ( isset( $value[ $sub_field['key'] ] ) && $this->is_blocked( $sub_field ) ) {
				acf_add_validation_error(
					"{$input}[{$sub_field['key']}]",
					sprintf(
						/* translators: %s: field type label. */
						__( '%s fields cannot be stored inside a Serialized Group. Remove the field or move it out of the group.', 'acf-tweaks-by-afzaliwp' ),
						$this->type_label( $sub_field['type'] )
					)
				);
			}
		}

		return $valid;
	}

	/**
	 * Native settings (sub fields + layout) and, when needed, a warning about
	 * sub field types that will not be stored.
	 *
	 * @param array $field
	 * @return void
	 */
	public function render_field_settings( $field ) {
		parent::render_field_settings( $field );

		$blocked     = array();
		$unvalidated = array();

		foreach ( (array) ( $field['sub_fields'] ?? array() ) as $sub_field ) {
			$type = $sub_field['type'] ?? '';

			if ( $this->is_blocked( $sub_field ) ) {
				$blocked[] = $this->type_label( $type );
			} elseif ( in_array( $type, self::UNVALIDATED_TYPES, true ) ) {
				$unvalidated[] = $this->type_label( $type );
			}
		}

		if ( $blocked ) {
			$this->settings_notice(
				sprintf(
					/* translators: %s: comma separated field type labels. */
					__( 'These sub field types store their own data and will not be saved: %s. Move them out of the Serialized Group.', 'acf-tweaks-by-afzaliwp' ),
					implode( ', ', array_unique( $blocked ) )
				),
				'warning'
			);
		}

		if ( $unvalidated ) {
			$this->settings_notice(
				sprintf(
					/* translators: %s: comma separated field type labels. */
					__( 'These sub field types are saved but have not been validated with Serialized Group yet: %s.', 'acf-tweaks-by-afzaliwp' ),
					implode( ', ', array_unique( $unvalidated ) )
				),
				'info'
			);
		}
	}

	private function settings_notice( $message, $type ) {
		?>
		<div class="acf-field">
			<div class="acf-notice -<?php echo esc_attr( $type ); ?>">
				<p><?php echo esc_html( $message ); ?></p>
			</div>
		</div>
		<?php
	}

	/**
	 * Writes to a sub field are merged into the parent array instead of a new meta row.
	 *
	 * @param null|mixed   $pre     Short-circuit value (always null on entry).
	 * @param mixed        $value   New sub field value; null deletes it.
	 * @param int|string   $post_id
	 * @param array        $field   The sub field being updated.
	 * @return null|bool   null = not ours; true = handled.
	 */
	public function intercept_sub_update( $pre, $value, $post_id, $field ) {
		$field  = (array) $field;
		$target = $this->resolve_target( $field );
		if ( ! $target ) {
			return $pre;
		}

		if ( $this->is_blocked( $field ) ) {
			$this->blocked_notice( $field );
			return false;
		}

		list( $root, $path ) = $target;
		$stored              = $this->stored( $post_id, $root );

		if ( null === $value ) {
			$this->path_remove( $stored, $path );
		} elseif ( in_array( $field['type'], self::NESTABLE_TYPES, true ) ) {
			// A nested group written directly is serialized like any other level.
			$current = $this->path_get( $stored, $path );
			$this->path_set( $stored, $path, $this->build_stored( acf_is_array( $value ) ? $value : array(), $post_id, $field, is_array( $current ) ? $current : array() ) );
		} else {
			$this->path_set( $stored, $path, $this->process_sub_value( $value, $post_id, $field ) );
		}

		$this->persist( $stored, $post_id, $root );
		acf_flush_value_cache( $post_id, $root['name'] . '_' . implode( '_', $path ) );
		return true;
	}

	/**
	 * Resolves a DB-style sub field name to its key when no reference meta exists.
	 *
	 * @param string|null $reference
	 * @param string      $field_name
	 * @param int|string  $post_id
	 * @return string|null
	 */
	public function intercept_load_reference( $reference, $field_name, $post_id ) {
		if ( $reference || ! is_string( $field_name ) || false === strpos( $field_name, '_' ) ) {
			return $reference;
		}

		$map = $this->reference_map();
		return $map[ $field_name ] ?? $reference;
	}

	/**
	 * Reads a sub field straight from the parent array (no meta row exists).
	 *
	 * @param null|mixed $value    Short-circuit value (always null on entry).
	 * @param int|string $post_id
	 * @param array      $field    The sub field being loaded.
	 * @return mixed      null = not ours (or nothing stored), otherwise the value.
	 */
	public function intercept_sub_load( $value, $post_id, $field ) {
		$field = (array) $field;
		if ( empty( $field['parent'] ) ) {
			return $value;
		}

		$target = $this->resolve_target( $field );
		if ( ! $target ) {
			return $value;
		}

		list( $root, $path ) = $target;
		$raw                 = $this->path_get( $this->stored( $post_id, $root ), $path );

		if ( null === $raw && isset( $field['default_value'] ) ) {
			$raw = $field['default_value'];
		}

		if ( null === $raw ) {
			return null; // Let ACF take its normal path; it finds nothing either.
		}

		return $this->load_sub_value( $raw, $post_id, $field );
	}

	/**
	 * Deleting a sub field removes its key from the parent array. The action
	 * continues so the sub field type can still run its own cleanup.
	 *
	 * @param int|string $post_id
	 * @param string     $meta_key
	 * @param array      $field
	 * @return void
	 */
	public function intercept_sub_delete( $post_id, $meta_key, $field ) {
		if ( self::$deleting || $this->is_blocked( $field ) ) {
			return;
		}

		$target = $this->resolve_target( (array) $field );
		if ( ! $target ) {
			return;
		}

		list( $root, $path ) = $target;
		$stored              = $this->stored( $post_id, $root );
		$this->path_remove( $stored, $path );
		$this->persist( $stored, $post_id, $root );
		acf_flush_value_cache( $post_id, $root['name'] . '_' . implode( '_', $path ) );
	}

	/**
	 * Builds the stored array for one group level.
	 *
	 * Sub fields missing from $value keep their stored value, exactly like the
	 * native Group leaves untouched inputs alone (conditional logic, partial
	 * programmatic updates). Keys of sub fields that no longer exist are dropped.
	 *
	 * @param array      $value    [ sub_key => v ] and/or [ sub_name => v ].
	 * @param int|string $post_id
	 * @param array      $field
	 * @return array
	 */
	private function build_stored( array $value, $post_id, array $field, ?array $previous = null ) {
		$field = $this->prepare_field_for_db( $field );

		// Root level reads the meta row; nested levels reuse the parent's array (no extra read).
		$stored = null !== $previous ? $previous : $this->stored( $post_id, $field );

		// Drop keys of sub fields that were removed from the field definition.
		$stored = array_intersect_key( $stored, array_flip( wp_list_pluck( $field['sub_fields'], '_name' ) ) );

		foreach ( $field['sub_fields'] as $sub_field ) {
			$name = $sub_field['_name'];

			if ( isset( $value[ $sub_field['key'] ] ) ) {
				$raw = $value[ $sub_field['key'] ];
			} elseif ( isset( $value[ $name ] ) ) {
				$raw = $value[ $name ];
			} else {
				continue; // Not part of this update: keep the stored value.
			}

			if ( $this->is_blocked( $sub_field ) ) {
				$this->blocked_notice( $sub_field );
				continue; // Keep whatever is stored; never write rows for it.
			}

			if ( in_array( $sub_field['type'], self::NESTABLE_TYPES, true ) ) {
				$nested_previous = isset( $stored[ $name ] ) && is_array( $stored[ $name ] ) ? $stored[ $name ] : array();
				$this->path_assign( $stored, $name, acf_is_array( $raw ) ? $this->build_stored( $raw, $post_id, $sub_field, $nested_previous ) : null );
				continue;
			}

			$this->path_assign( $stored, $name, $this->process_sub_value( $raw, $post_id, $sub_field ) );
		}

		return $stored;
	}

	/**
	 * Runs the sub field's own `acf/update_value` chain (type, name, key and
	 * generic callbacks) without the meta write that acf_update_value() does.
	 *
	 * @param mixed      $value
	 * @param int|string $post_id
	 * @param array      $sub_field
	 * @return mixed|null Null means "delete this value".
	 */
	private function process_sub_value( $value, $post_id, array $sub_field ) {
		return apply_filters( 'acf/update_value', $value, $post_id, $sub_field, $value );
	}

	/**
	 * Loads one sub field from the stored array.
	 *
	 * @param mixed      $raw
	 * @param int|string $post_id
	 * @param array      $sub_field
	 * @return mixed
	 */
	private function load_sub_value( $raw, $post_id, array $sub_field ) {
		if ( in_array( $sub_field['type'], self::NESTABLE_TYPES, true ) ) {
			// Nested groups are stored as arrays at every level: convert, don't read meta.
			return $this->load_value( $raw, $post_id, $sub_field );
		}

		// Same chain acf_get_value() runs for an individual field, minus the meta read.
		return apply_filters( 'acf/load_value', $raw, $post_id, $sub_field );
	}

	/**
	 * Forwards the delete action to leaf sub fields with their DB-style names,
	 * so type-specific cleanup (terms, relationships, ...) still runs.
	 *
	 * @param int|string $post_id
	 * @param array      $field
	 * @return void
	 */
	private function delete_children( $post_id, array $field ) {
		if ( empty( $field['sub_fields'] ) ) {
			return;
		}

		$field = $this->prepare_field_for_db( $field );

		foreach ( $field['sub_fields'] as $sub_field ) {
			if ( in_array( $sub_field['type'], self::NESTABLE_TYPES, true ) ) {
				$this->delete_children( $post_id, $sub_field );
				continue;
			}

			do_action( 'acf/delete_value', $post_id, $sub_field['name'], $sub_field );
		}
	}

	/**
	 * Finds the Serialized Group a sub field belongs to.
	 *
	 * @param array $field
	 * @return array|null [ root field, path of sub field names from the root ]
	 */
	private function resolve_target( array $field ) {
		if ( empty( $field['parent'] ) ) {
			return null;
		}

		$path  = array( $field['_name'] );
		$guard = 0;

		while ( ! empty( $field['parent'] ) && $guard++ < 10 ) {
			$parent = acf_get_field( $field['parent'] );
			if ( ! $parent ) {
				return null;
			}

			if ( self::NAME === ( $parent['type'] ?? '' ) ) {
				return array( $parent, $path );
			}

			if ( ! in_array( $parent['type'] ?? '', self::NESTABLE_TYPES, true ) ) {
				return null;
			}

			array_unshift( $path, $parent['_name'] );
			$field = $parent;
		}

		return null;
	}

	private function is_blocked( array $field ): bool {
		return in_array( $field['type'] ?? '', self::BLOCKED_TYPES, true );
	}

	/**
	 * @return array [ db-style name => field key ] for every sub field of every Serialized Group.
	 */
	private function reference_map(): array {
		if ( null !== self::$reference_map ) {
			return self::$reference_map;
		}

		self::$reference_map = array();

		foreach ( (array) acf_get_field_groups() as $group ) {
			foreach ( (array) acf_get_fields( $group ) as $field ) {
				if ( self::NAME === ( $field['type'] ?? '' ) && ! empty( $field['sub_fields'] ) ) {
					$this->map_group( $field, self::$reference_map );
				}
			}
		}

		return self::$reference_map;
	}

	private function map_group( array $field, array &$map ) {
		$field = $this->prepare_field_for_db( $field );

		foreach ( $field['sub_fields'] as $sub_field ) {
			$map[ $sub_field['name'] ] = $sub_field['key'];

			if ( ! empty( $sub_field['sub_fields'] ) ) {
				$this->map_group( $sub_field, $map );
			}
		}
	}

	private function path_get( array $stored, array $path ) {
		$key = array_shift( $path );

		if ( ! isset( $stored[ $key ] ) ) {
			return null;
		}

		return $path ? ( is_array( $stored[ $key ] ) ? $this->path_get( $stored[ $key ], $path ) : null ) : $stored[ $key ];
	}

	private function type_label( string $type ): string {
		$type_object = acf_get_field_type( $type );
		return $type_object && ! empty( $type_object->label ) ? $type_object->label : $type;
	}

	private function blocked_notice( array $field ) {
		_doing_it_wrong(
			'update_field(' . ( $field['name'] ?? 'field' ) . ')',
			sprintf(
				/* translators: %s: field type label. */
				__( '%s fields cannot be stored inside a Serialized Group. The value was not saved.', 'acf-tweaks-by-afzaliwp' ),
				$this->type_label( $field['type'] )
			),
			'1.1.0'
		);
	}

	/**
	 * @return array Raw stored array keyed by sub field names.
	 */
	private function stored( $post_id, array $field ): array {
		$raw = self::get_meta( $post_id, $field );
		return acf_is_array( $raw ) ? $raw : array();
	}

	/**
	 * Persists the parent array, writes the ACF reference and flushes ACF's
	 * value cache: the tail of acf_update_value(), without re-processing values.
	 */
	private function persist( array $value, $post_id, array $field ) {
		$return = self::update_meta( $post_id, $field, $value );
		self::update_meta( $post_id, $field, $field['key'], true );
		acf_flush_value_cache( $post_id, $field['name'] );
		return $return;
	}

	private function path_assign( array &$stored, string $key, $value ) {
		if ( null === $value ) {
			unset( $stored[ $key ] );
		} else {
			$stored[ $key ] = $value;
		}
	}

	private function path_set( array &$stored, array $path, $value ) {
		$key = array_shift( $path );

		if ( $path ) {
			if ( ! isset( $stored[ $key ] ) || ! is_array( $stored[ $key ] ) ) {
				$stored[ $key ] = array();
			}
			$this->path_set( $stored[ $key ], $path, $value );
			return;
		}

		$stored[ $key ] = $value;
	}

	private function path_remove( array &$stored, array $path ) {
		$key = array_shift( $path );

		if ( ! isset( $stored[ $key ] ) ) {
			return;
		}

		if ( $path ) {
			if ( is_array( $stored[ $key ] ) ) {
				$this->path_remove( $stored[ $key ], $path );
			}
			return;
		}

		unset( $stored[ $key ] );
	}

	/**
	 * Clears ACF's in-request formatted-value cache of every sub field (memory only).
	 */
	private function flush_sub_caches( $post_id, array $field ) {
		if ( empty( $field['sub_fields'] ) ) {
			return;
		}

		$field = $this->prepare_field_for_db( $field );

		foreach ( $field['sub_fields'] as $sub_field ) {
			acf_flush_value_cache( $post_id, $sub_field['name'] );

			if ( ! empty( $sub_field['sub_fields'] ) ) {
				$this->flush_sub_caches( $post_id, $sub_field );
			}
		}
	}

	/** ACF 6.4+ routes meta through MetaLocation helpers; older versions use the name-based ones. */

	private static function get_meta( $post_id, array $field, $hidden = false ) {
		return function_exists( 'acf_get_metadata_by_field' )
			? acf_get_metadata_by_field( $post_id, $field, $hidden )
			: acf_get_metadata( $post_id, $field['name'], $hidden );
	}

	private static function update_meta( $post_id, array $field, $value, $hidden = false ) {
		return function_exists( 'acf_update_metadata_by_field' )
			? acf_update_metadata_by_field( $post_id, $field, $value, $hidden )
			: acf_update_metadata( $post_id, $field['name'], $value, $hidden );
	}
}
