<?php
/**
 * Resolves the object a repeater is stored on.
 *
 * @package AfzaliWP\ACF_Tweaks
 */

namespace AfzaliWP\ACF_Tweaks\Features\Repeater_Loop;

defined( 'ABSPATH' ) || exit;

final class Source {

	/**
	 * @param string $mode   auto|options|custom.
	 * @param string $custom Object ID or key for the custom mode.
	 * @return mixed Post ID, WP_Term, 'option' or a custom key.
	 */
	public static function resolve( string $mode, string $custom = '' ) {
		if ( 'options' === $mode ) {
			return 'option';
		}

		if ( 'custom' === $mode ) {
			$custom = sanitize_text_field( trim( $custom ) );
			return ctype_digit( $custom ) ? (int) $custom : $custom;
		}

		if ( function_exists( 'is_shop' ) && is_shop() ) {
			$shop_id = wc_get_page_id( 'shop' );
			if ( 0 < $shop_id ) {
				return $shop_id;
			}
		}

		$object = get_queried_object();

		if ( $object instanceof \WP_Term ) {
			return $object;
		}

		if ( $object instanceof \WP_Post ) {
			return $object->ID;
		}

		$id = get_queried_object_id();
		return 0 < $id ? $id : get_the_ID();
	}

	/**
	 * Stable string used to derive a per-row data ID.
	 *
	 * @param mixed $source
	 */
	public static function key( $source ): string {
		if ( $source instanceof \WP_Term ) {
			return 'term:' . $source->term_id;
		}

		if ( is_object( $source ) && isset( $source->ID ) ) {
			return 'post:' . $source->ID;
		}

		return (string) $source;
	}
}
