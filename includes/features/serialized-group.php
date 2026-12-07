<?php
/**
 * Feature: Serialized Group field type for ACF.
 *
 * @package AfzaliWP\ACF_Tweaks
 */

namespace AfzaliWP\ACF_Tweaks\Features;

use AfzaliWP\ACF_Tweaks\Features\Serialized_Group\Field;

defined( 'ABSPATH' ) || exit;

final class Serialized_Group extends Abstract_Feature {

	public function id(): string {
		return 'serialized-group';
	}

	public function title(): string {
		return __( 'Serialized Group Field', 'acf-tweaks-by-afzaliwp' );
	}

	public function description(): string {
		return __( 'An ACF Group field that stores every sub field value in one meta row instead of one row per sub field. Same editor and template tags, far fewer database writes.', 'acf-tweaks-by-afzaliwp' );
	}

	public function icon(): string {
		return 'dashicons-archive';
	}

	/**
	 * True when any field group contains a Serialized Group (top level or nested).
	 */
	public function in_use(): bool {
		$transient = 'afzaliwp_acf_tweaks_in_use_' . $this->id();
		$cached    = get_transient( $transient );

		if ( false !== $cached ) {
			return (bool) $cached;
		}

		$found = false;

		foreach ( (array) acf_get_field_groups() as $group ) {
			if ( $this->contains_serialized_group( (array) acf_get_fields( $group ) ) ) {
				$found = true;
				break;
			}
		}

		set_transient( $transient, (int) $found, 6 * HOUR_IN_SECONDS );

		return $found;
	}

	public function register(): void {
		add_action( 'acf/include_field_types', array( $this, 'register_type' ) );
		add_action( 'acf/save_field_group', array( $this, 'flush_usage_cache' ) );
		add_action( 'acf/delete_field_group', array( $this, 'flush_usage_cache' ) );
	}

	public function register_type(): void {
		acf_register_field_type( Field::class );
	}

	public function flush_usage_cache(): void {
		delete_transient( 'afzaliwp_acf_tweaks_in_use_' . $this->id() );
	}

	private function contains_serialized_group( array $fields ): bool {
		foreach ( $fields as $field ) {
			if ( Field::NAME === ( $field['type'] ?? '' ) ) {
				return true;
			}

			if ( ! empty( $field['sub_fields'] ) && $this->contains_serialized_group( (array) $field['sub_fields'] ) ) {
				return true;
			}
		}

		return false;
	}
}
