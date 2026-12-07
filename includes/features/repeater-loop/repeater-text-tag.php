<?php
/**
 * Dynamic tag: text-like values from the current repeater row.
 *
 * @package AfzaliWP\ACF_Tweaks
 */

namespace AfzaliWP\ACF_Tweaks\Features\Repeater_Loop;

use Elementor\Modules\DynamicTags\Module;

defined( 'ABSPATH' ) || exit;

final class Repeater_Text_Tag extends Repeater_Tag {

	public function get_name(): string {
		return 'afzaliwp-acf-repeater-text';
	}

	public function get_title(): string {
		return __( 'ACF Repeater — Text', 'acf-tweaks-by-afzaliwp' );
	}

	public function get_categories(): array {
		return array( Module::TEXT_CATEGORY, Module::NUMBER_CATEGORY, Module::POST_META_CATEGORY );
	}

	protected function supported_field_types(): array {
		return array(
			'text', 'textarea', 'wysiwyg', 'number', 'range', 'email', 'password',
			'select', 'checkbox', 'radio', 'button_group', 'true_false', 'date_picker',
			'time_picker', 'date_time_picker', 'color_picker', 'oembed', 'google_map', 'link',
		);
	}

	/**
	 * @return mixed
	 */
	public function get_value( array $options = array() ) {
		$value = $this->row_value();

		if ( is_scalar( $value ) ) {
			return wp_kses_post( (string) $value );
		}

		if ( $value instanceof \WP_Post ) {
			return get_the_title( $value );
		}

		if ( $value instanceof \WP_Term ) {
			return $value->name;
		}

		if ( is_array( $value ) ) {
			if ( isset( $value['title'] ) ) {
				return wp_kses_post( (string) $value['title'] );
			}

			$values = array_filter( $value, 'is_scalar' );
			return wp_kses_post( implode( ', ', array_map( 'strval', $values ) ) );
		}

		return '';
	}
}
