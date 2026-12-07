<?php
/**
 * Stack of the repeater rows currently being rendered.
 *
 * Dynamic tags read the top of this stack, falling back to the editor preview row.
 *
 * @package AfzaliWP\ACF_Tweaks
 */

namespace AfzaliWP\ACF_Tweaks\Features\Repeater_Loop;

defined( 'ABSPATH' ) || exit;

final class Row_Context {

	private static array $stack = array();

	/**
	 * @param array $row Raw repeater row.
	 */
	public static function push( array $row, string $repeater_key, int $index, int $count, int $data_id ): void {
		self::$stack[] = compact( 'row', 'repeater_key', 'index', 'count', 'data_id' );
	}

	public static function pop(): void {
		array_pop( self::$stack );
	}

	/**
	 * @return mixed|null
	 */
	public static function value( string $field_key ) {
		$current = self::current( $field_key );

		if ( ! $current ) {
			return null;
		}

		$field = Field_Registry::subfield( $current['repeater_key'], $field_key );
		$name  = $field['name'] ?? '';

		return '' !== $name && array_key_exists( $name, $current['row'] )
			? $current['row'][ $name ]
			: null;
	}

	public static function data_id(): int {
		$current = self::current();
		return (int) ( $current['data_id'] ?? 0 );
	}

	public static function index(): int {
		$current = self::current();
		return (int) ( $current['index'] ?? 0 );
	}

	private static function current( string $field_key = '' ): ?array {
		$current = end( self::$stack );
		return $current ?: self::preview( $field_key );
	}

	private static function preview( string $field_key = '' ): ?array {
		if ( ! class_exists( '\Elementor\Plugin', false ) ) {
			return null;
		}

		$elementor = \Elementor\Plugin::$instance ?? null;
		if ( ! $elementor || ! isset( $elementor->documents ) ) {
			return null;
		}

		$document = $elementor->documents->get_current();

		if ( ! self::is_loop_document( $document ) && method_exists( $elementor->documents, 'get' ) ) {
			$ids = array_filter(
				array(
					self::request_id( $_GET, 'elementor-preview' ),
					self::request_id( $_GET, 'theme_template_id' ),
					self::request_id( $_POST, 'initial_document_id' ),
				)
			);

			foreach ( array_unique( $ids ) as $id ) {
				$candidate = $elementor->documents->get( $id );
				if ( self::is_loop_document( $candidate ) ) {
					$document = $candidate;
					break;
				}
			}
		}

		if ( ! self::is_loop_document( $document ) ) {
			return null;
		}

		$settings     = (array) $document->get_settings_for_display();
		$repeater_key = (string) ( $settings['afzaliwp_acf_preview_repeater'] ?? '' );

		if ( '' === $repeater_key && '' !== $field_key ) {
			$repeater_key = Field_Registry::repeater_for_subfield( $field_key );
		}

		if ( '' === $repeater_key ) {
			return null;
		}

		$source = Source::resolve(
			(string) ( $settings['afzaliwp_acf_preview_source'] ?? 'auto' ),
			(string) ( $settings['afzaliwp_acf_preview_custom_object'] ?? '' )
		);
		$rows   = get_field( $repeater_key, $source );
		$rows   = is_array( $rows ) ? array_values( array_filter( $rows, 'is_array' ) ) : array();

		if ( ! $rows ) {
			return null;
		}

		$index = min( max( 1, (int) ( $settings['afzaliwp_acf_preview_row'] ?? 1 ) ), count( $rows ) );

		return array(
			'row'          => $rows[ $index - 1 ],
			'repeater_key' => $repeater_key,
			'index'        => $index,
			'count'        => count( $rows ),
			'data_id'      => 0,
		);
	}

	private static function is_loop_document( $document ): bool {
		return is_object( $document ) && method_exists( $document, 'get_type' ) && 'loop-item' === $document::get_type();
	}

	private static function request_id( array $source, string $key ): int {
		if ( ! isset( $source[ $key ] ) || ! is_scalar( $source[ $key ] ) ) {
			return 0;
		}

		return absint( wp_unslash( (string) $source[ $key ] ) );
	}
}
