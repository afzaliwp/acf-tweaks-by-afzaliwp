<?php
/**
 * Dynamic tag: URL from the current repeater row.
 *
 * @package AfzaliWP\ACF_Tweaks
 */

namespace AfzaliWP\ACF_Tweaks\Features\Repeater_Loop;

use Elementor\Modules\DynamicTags\Module;

defined( 'ABSPATH' ) || exit;

final class Repeater_URL_Tag extends Repeater_Tag {

	public function get_name(): string {
		return 'afzaliwp-acf-repeater-url';
	}

	public function get_title(): string {
		return __( 'ACF Repeater — URL', 'acf-tweaks-by-afzaliwp' );
	}

	public function get_categories(): array {
		return array( Module::URL_CATEGORY );
	}

	protected function supported_field_types(): array {
		return array( 'url', 'link', 'email', 'page_link', 'file', 'image', 'post_object', 'relationship', 'taxonomy' );
	}

	/**
	 * @return mixed|string
	 */
	public function get_value( array $options = array() ): string {
		$value = $this->row_value();
		$key   = (string) ( $this->get_settings( 'key' ) ?: $this->get_settings( 'field_key' ) );
		$field = Field_Registry::field( $key );
		$type  = $field['type'] ?? '';

		if ( is_array( $value ) ) {
			if ( isset( $value['url'] ) ) {
				$value = $value['url'];
			} else {
				$value = reset( $value );
			}
		}

		if ( $value instanceof \WP_Post ) {
			$value = get_permalink( $value );
		} elseif ( $value instanceof \WP_Term ) {
			$value = get_term_link( $value );
		} elseif ( is_numeric( $value ) && in_array( $type, array( 'image', 'file' ), true ) ) {
			$value = wp_get_attachment_url( (int) $value );
		} elseif ( is_numeric( $value ) && in_array( $type, array( 'post_object', 'relationship', 'page_link' ), true ) ) {
			$value = get_permalink( (int) $value );
		}

		if ( is_wp_error( $value ) || ! is_scalar( $value ) ) {
			return '';
		}

		$value = (string) $value;
		return 'email' === $type && ! str_starts_with( $value, 'mailto:' )
			? 'mailto:' . sanitize_email( $value )
			: esc_url_raw( $value );
	}
}
