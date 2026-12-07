<?php
/**
 * Dynamic tag: image from the current repeater row.
 *
 * @package AfzaliWP\ACF_Tweaks
 */

namespace AfzaliWP\ACF_Tweaks\Features\Repeater_Loop;

use Elementor\Modules\DynamicTags\Module;

defined( 'ABSPATH' ) || exit;

final class Repeater_Image_Tag extends Repeater_Tag {

	public function get_name(): string {
		return 'afzaliwp-acf-repeater-image';
	}

	public function get_title(): string {
		return __( 'ACF Repeater — Image', 'acf-tweaks-by-afzaliwp' );
	}

	public function get_categories(): array {
		return array( Module::IMAGE_CATEGORY );
	}

	protected function supported_field_types(): array {
		return array( 'image' );
	}

	/**
	 * @return array{id: int, url: string}
	 */
	public function get_value( array $options = array() ): array {
		$value = $this->row_value();
		$image = array( 'id' => null, 'url' => '' );

		if ( is_numeric( $value ) ) {
			$image['id']  = (int) $value;
			$image['url'] = (string) wp_get_attachment_url( $image['id'] );
		} elseif ( is_string( $value ) ) {
			$image['url'] = esc_url_raw( $value );
		} elseif ( is_array( $value ) ) {
			$image['id']  = (int) ( $value['ID'] ?? $value['id'] ?? 0 );
			$image['url'] = esc_url_raw( (string) ( $value['url'] ?? '' ) );
		}

		return $image;
	}
}
