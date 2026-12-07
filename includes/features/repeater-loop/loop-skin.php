<?php
/**
 * Elementor Pro Loop Grid / Loop Carousel skin backed by an ACF Repeater.
 *
 * @package AfzaliWP\ACF_Tweaks
 */

namespace AfzaliWP\ACF_Tweaks\Features\Repeater_Loop;

use Elementor\Controls_Manager;
use ElementorPro\Modules\LoopBuilder\Documents\Loop as Loop_Document;
use ElementorPro\Modules\LoopBuilder\Skins\Skin_Loop_Base;
use ElementorPro\Modules\LoopBuilder\Widgets\Base as Loop_Widget_Base;
use ElementorPro\Plugin as Elementor_Pro;

defined( 'ABSPATH' ) || exit;

final class Loop_Skin extends Skin_Loop_Base {

	private ?array $all_items = null;
	private $source = null;

	public function get_id(): string {
		return 'afzaliwp_acf_repeater';
	}

	public function get_title(): string {
		return __( 'ACF Repeater — AfzaliWP', 'acf-tweaks-by-afzaliwp' );
	}

	public function register_query_controls( Loop_Widget_Base $widget ): void {
		$this->parent = $widget;

		$this->add_control(
			'source_mode',
			array(
				'label'       => __( 'Repeater stored on', 'acf-tweaks-by-afzaliwp' ),
				'type'        => Controls_Manager::SELECT,
				'default'     => 'auto',
				'options'     => array(
					'auto'    => __( 'Automatic / current object', 'acf-tweaks-by-afzaliwp' ),
					'options' => __( 'ACF Options Page', 'acf-tweaks-by-afzaliwp' ),
					'custom'  => __( 'Custom ACF object ID', 'acf-tweaks-by-afzaliwp' ),
				),
				'description' => __( 'Where ACF saved the repeater values. Automatic uses the current category, Shop page, post, or page.', 'acf-tweaks-by-afzaliwp' ),
			)
		);

		$this->add_control(
			'custom_object',
			array(
				'label'       => __( 'Custom object ID / key', 'acf-tweaks-by-afzaliwp' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => '123, term_45, product_cat_45',
				'description' => __( 'The object holding the values, not the repeater name. Examples: page ID 123, term_45, product_cat_45, user_7, or option.', 'acf-tweaks-by-afzaliwp' ),
				'condition'   => array( $this->get_control_id( 'source_mode' ) => 'custom' ),
			)
		);

		$this->add_control(
			'repeater_field',
			array(
				'label'       => __( 'Repeater field', 'acf-tweaks-by-afzaliwp' ),
				'type'        => Controls_Manager::SELECT2,
				'label_block' => true,
				'options'     => Field_Registry::repeater_options(),
				'description' => __( 'Which repeater field to read from the location selected above.', 'acf-tweaks-by-afzaliwp' ),
			)
		);

		$this->add_control(
			'offset',
			array(
				'label'   => __( 'Skip rows', 'acf-tweaks-by-afzaliwp' ),
				'type'    => Controls_Manager::NUMBER,
				'default' => 0,
				'min'     => 0,
			)
		);

		$this->add_control(
			'reverse',
			array(
				'label'        => __( 'Reverse ACF order', 'acf-tweaks-by-afzaliwp' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
			)
		);

		$this->add_control(
			'note',
			array(
				'type'            => Controls_Manager::RAW_HTML,
				'raw'             => __( 'Use AfzaliWP ACF Repeater dynamic tags inside the Loop Item. For archive previews, select a sample archive in Elementor Preview Settings.', 'acf-tweaks-by-afzaliwp' ),
				'content_classes' => 'elementor-descriptor',
			)
		);
	}

	public function query_posts(): \WP_Query {
		$query                = new \WP_Query();
		$query->posts         = array();
		$query->post_count    = count( $this->items_for_page() );
		$query->found_posts   = count( $this->all_items() );
		$query->max_num_pages = $this->max_pages();
		return $query;
	}

	public function render(): void {
		$template_id     = (int) $this->parent->get_settings_for_display( 'template_id' );
		$current_document = Elementor_Pro::elementor()->documents->get_current();

		try {
			if ( ! $template_id ) {
				if ( Elementor_Pro::elementor()->editor->is_edit_mode() ) {
					$this->render_empty_view();
				}
				return;
			}

			$items = $this->items_for_page();
			if ( ! $items ) {
				$this->handle_no_posts_found();
				return;
			}

			$this->render_items( $items, $template_id );
		} finally {
			if ( $current_document ) {
				Elementor_Pro::elementor()->documents->switch_to_document( $current_document );
			}
		}
	}

	public function add_row_wrapper_attributes( array $attributes, $document ): array {
		if ( Loop_Document::DOCUMENT_TYPE !== $document::get_type() ) {
			return $attributes;
		}

		$attributes['class']       .= ' e-loop-item-' . Row_Context::data_id() . ' afzaliwp-acf-repeater-row';
		$attributes['data-acf-row'] = Row_Context::index();
		return $attributes;
	}

	private function render_items( array $items, int $template_id ): void {
		$document = Elementor_Pro::elementor()->documents->get( $template_id );

		if ( ! $document ) {
			return;
		}

		$this->enqueue_loop_document_css_meta( $template_id );
		$this->parent->before_skin_render();
		add_filter( 'elementor/document/wrapper_attributes', array( $this, 'add_row_wrapper_attributes' ), 20, 2 );
		$this->render_loop_header();

		try {
			$total = count( $this->all_items() );

			foreach ( $items as $item ) {
				$data_id = $this->data_id( $item['index'] );
				Row_Context::push( $item['row'], $this->repeater_key(), $item['index'], $total, $data_id );

				try {
					$this->print_dynamic_css( $data_id, $template_id );
					$document->print_content();
				} finally {
					Row_Context::pop();
				}
			}
		} finally {
			$this->render_loop_footer();
			remove_filter( 'elementor/document/wrapper_attributes', array( $this, 'add_row_wrapper_attributes' ), 20 );
			$this->parent->after_skin_render();
		}
	}

	private function all_items(): array {
		if ( null !== $this->all_items ) {
			return $this->all_items;
		}

		$key          = $this->repeater_key();
		$this->source = Source::resolve(
			(string) $this->get_instance_value( 'source_mode' ),
			(string) $this->get_instance_value( 'custom_object' )
		);
		$rows         = $key && $this->source ? get_field( $key, $this->source ) : array();
		$rows         = is_array( $rows ) ? array_values( array_filter( $rows, 'is_array' ) ) : array();

		if ( 'yes' === $this->get_instance_value( 'reverse' ) ) {
			$rows = array_reverse( $rows );
		}

		$offset = max( 0, (int) $this->get_instance_value( 'offset' ) );
		$rows   = array_slice( $rows, $offset );

		$this->all_items = array();
		foreach ( $rows as $index => $row ) {
			$this->all_items[] = array(
				'index' => $offset + $index + 1,
				'row'   => $row,
			);
		}

		return $this->all_items;
	}

	private function items_for_page(): array {
		$per_page = max( 1, (int) $this->parent->get_settings_for_display( 'posts_per_page' ) );
		$page     = max( 1, (int) $this->parent->get_current_page() );
		return array_slice( $this->all_items(), ( $page - 1 ) * $per_page, $per_page );
	}

	private function max_pages(): int {
		$per_page = max( 1, (int) $this->parent->get_settings_for_display( 'posts_per_page' ) );
		return max( 1, (int) ceil( count( $this->all_items() ) / $per_page ) );
	}

	private function repeater_key(): string {
		return (string) $this->get_instance_value( 'repeater_field' );
	}

	private function data_id( int $row_index ): int {
		$key = Source::key( $this->source ) . ':' . $this->repeater_key() . ':' . $row_index;
		return max( 1, (int) sprintf( '%u', crc32( $key ) ) );
	}
}
