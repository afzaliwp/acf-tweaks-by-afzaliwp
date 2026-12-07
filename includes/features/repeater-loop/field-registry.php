<?php
/**
 * Cached index of every ACF repeater and its subfields.
 *
 * @package AfzaliWP\ACF_Tweaks
 */

namespace AfzaliWP\ACF_Tweaks\Features\Repeater_Loop;

defined( 'ABSPATH' ) || exit;

final class Field_Registry {

	private static ?array $repeaters = null;

	/**
	 * Options for the "Repeater field" control.
	 */
	public static function repeater_options(): array {
		$options = array();

		foreach ( self::repeaters() as $field ) {
			$options[ $field['key'] ] = $field['group_label'] . ' — ' . $field['label'];
		}

		return $options;
	}

	/**
	 * Subfields of the given types, grouped by repeater, for SELECT controls.
	 */
	public static function subfield_groups( array $types ): array {
		$groups = array();

		foreach ( self::repeaters() as $repeater ) {
			$options = array();

			foreach ( $repeater['sub_fields'] as $field ) {
				if ( in_array( $field['type'] ?? '', $types, true ) ) {
					$options[ $field['key'] ] = $field['label'];
				}
			}

			if ( $options ) {
				$groups[] = array(
					'label'   => $repeater['group_label'] . ' — ' . $repeater['label'],
					'options' => $options,
				);
			}
		}

		return $groups;
	}

	public static function field( string $field_key ): ?array {
		$field = function_exists( 'acf_get_field' ) ? acf_get_field( $field_key ) : false;
		return is_array( $field ) ? $field : null;
	}

	public static function subfield( string $repeater_key, string $field_key ): ?array {
		$repeater = self::repeaters()[ $repeater_key ] ?? self::field( $repeater_key );

		foreach ( (array) ( $repeater['sub_fields'] ?? array() ) as $field ) {
			if ( $field_key === ( $field['key'] ?? '' ) ) {
				return $field;
			}
		}

		return null;
	}

	public static function repeater_for_subfield( string $field_key ): string {
		foreach ( self::repeaters() as $repeater_key => $repeater ) {
			foreach ( (array) ( $repeater['sub_fields'] ?? array() ) as $field ) {
				if ( $field_key === ( $field['key'] ?? '' ) ) {
					return $repeater_key;
				}
			}
		}

		return '';
	}

	private static function repeaters(): array {
		if ( null !== self::$repeaters ) {
			return self::$repeaters;
		}

		self::$repeaters = array();

		if ( ! function_exists( 'acf_get_field_groups' ) ) {
			return self::$repeaters;
		}

		foreach ( (array) acf_get_field_groups() as $group ) {
			$fields = acf_get_fields( $group );

			foreach ( is_array( $fields ) ? $fields : array() as $field ) {
				if ( 'repeater' !== ( $field['type'] ?? '' ) || empty( $field['key'] ) ) {
					continue;
				}

				$field['group_label']              = $group['title'] ?? 'ACF';
				self::$repeaters[ $field['key'] ] = $field;
			}
		}

		return self::$repeaters;
	}
}
