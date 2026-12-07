<?php
/**
 * Base for the repeater dynamic tags.
 *
 * @package AfzaliWP\ACF_Tweaks
 */

namespace AfzaliWP\ACF_Tweaks\Features\Repeater_Loop;

use Elementor\Controls_Manager;
use Elementor\Core\DynamicTags\Data_Tag;

defined( 'ABSPATH' ) || exit;

abstract class Repeater_Tag extends Data_Tag {

	/**
	 * @return string[] ACF field types this tag can read.
	 */
	abstract protected function supported_field_types(): array;

	public function get_group(): string {
		return 'afzaliwp-acf-repeater';
	}

	public function get_panel_template_setting_key(): string {
		return 'key';
	}

	protected function register_controls(): void {
		$this->add_control(
			'key',
			array(
				'label'  => __( 'Repeater field', 'acf-tweaks-by-afzaliwp' ),
				'type'   => Controls_Manager::SELECT,
				'groups' => Field_Registry::subfield_groups( $this->supported_field_types() ),
			)
		);
	}

	/**
	 * @return mixed|null
	 */
	protected function row_value() {
		$key = (string) $this->get_settings( 'key' );

		// Keep tags saved before 0.1.3 working.
		if ( '' === $key ) {
			$key = (string) $this->get_settings( 'field_key' );
		}

		return Row_Context::value( $key );
	}
}
