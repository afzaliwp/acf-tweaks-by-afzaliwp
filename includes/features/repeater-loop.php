<?php
/**
 * Feature: ACF Repeater Loop for Elementor Pro.
 *
 * The definition is cheap to load. Elementor-facing classes are only autoloaded
 * once the feature is enabled and Elementor has initialised.
 *
 * @package AfzaliWP\ACF_Tweaks
 */

namespace AfzaliWP\ACF_Tweaks\Features;

use AfzaliWP\ACF_Tweaks\Features\Repeater_Loop\Loop_Skin;
use AfzaliWP\ACF_Tweaks\Features\Repeater_Loop\Repeater_Image_Tag;
use AfzaliWP\ACF_Tweaks\Features\Repeater_Loop\Repeater_Text_Tag;
use AfzaliWP\ACF_Tweaks\Features\Repeater_Loop\Repeater_URL_Tag;
use Elementor\Controls_Manager;

defined( 'ABSPATH' ) || exit;

final class Repeater_Loop extends Abstract_Feature {

	public const SKIN_ID = 'afzaliwp_acf_repeater';

	public const TAG_GROUP = 'afzaliwp-acf-repeater';

	/**
	 * @var string[]|null
	 */
	private ?array $missing = null;

	public function id(): string {
		return 'repeater-loop';
	}

	public function title(): string {
		return __( 'ACF Repeater Loop', 'acf-tweaks-by-afzaliwp' );
	}

	public function description(): string {
		return __( 'Use ACF Repeater rows as the source of Elementor Pro Loop Grid and Loop Carousel, with dedicated dynamic tags for every subfield.', 'acf-tweaks-by-afzaliwp' );
	}

	public function icon(): string {
		return 'dashicons-controls-repeat';
	}

	/**
	 * @return string[]
	 */
	public function missing_requirements(): array {
		if ( null !== $this->missing ) {
			return $this->missing;
		}

		$missing = array();

		if ( defined( 'AFZALIWP_ACF_REPEATER_LOOP_VERSION' ) ) {
			$missing[] = __( 'The old “AfzaliWP ACF Repeater Loop” plugin is still active. Deactivate it first.', 'acf-tweaks-by-afzaliwp' );
		}

		if ( ! defined( 'ELEMENTOR_VERSION' ) ) {
			$missing[] = 'Elementor';
		}

		if ( ! defined( 'ELEMENTOR_PRO_VERSION' ) ) {
			$missing[] = 'Elementor Pro';
		}

		return $this->missing = $missing;
	}

	/**
	 * Looks for the skin or one of the dynamic tags inside saved Elementor data.
	 * Cached because it is a meta scan; only ever called from the settings page.
	 */
	public function in_use(): bool {
		$transient = 'afzaliwp_acf_tweaks_in_use_' . $this->id();
		$cached    = get_transient( $transient );

		if ( false !== $cached ) {
			return (bool) $cached;
		}

		global $wpdb;

		$found = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = %s AND ( meta_value LIKE %s OR meta_value LIKE %s ) LIMIT 1",
				'_elementor_data',
				'%' . $wpdb->esc_like( self::SKIN_ID ) . '%',
				'%' . $wpdb->esc_like( self::TAG_GROUP ) . '%'
			)
		);

		set_transient( $transient, (int) (bool) $found, 6 * HOUR_IN_SECONDS );

		return (bool) $found;
	}

	public function register(): void {
		add_action( 'elementor/init', array( $this, 'register_in_elementor' ), 20 );
		add_action( 'elementor/frontend/after_enqueue_scripts', array( $this, 'bridge_carousel_handler' ) );
		add_action( 'elementor/document/after_save', array( $this, 'flush_usage_cache' ) );
	}

	public function register_in_elementor(): void {
		$manager = \Elementor\Plugin::$instance->dynamic_tags;

		$manager->register_group(
			self::TAG_GROUP,
			array( 'title' => __( 'AfzaliWP — ACF Repeater', 'acf-tweaks-by-afzaliwp' ) )
		);

		$manager->register( new Repeater_Text_Tag() );
		$manager->register( new Repeater_Image_Tag() );
		$manager->register( new Repeater_URL_Tag() );

		add_action( 'elementor/widget/loop-grid/skins_init', array( $this, 'register_skin' ) );
		add_action( 'elementor/widget/loop-carousel/skins_init', array( $this, 'register_skin' ) );
		add_action( 'elementor-pro/modules/loop-builder/documents/loop/query_settings', array( $this, 'register_preview_controls' ) );
	}

	public function register_skin( \Elementor\Widget_Base $widget ): void {
		$widget->add_skin( new Loop_Skin( $widget ) );
	}

	/**
	 * Lets the Loop Item document pick which repeater row the editor previews.
	 *
	 * @param object $document Loop Item document.
	 */
	public function register_preview_controls( $document ): void {
		$document->add_control(
			'afzaliwp_acf_preview_source',
			array(
				'label'       => __( 'Preview repeater stored on', 'acf-tweaks-by-afzaliwp' ),
				'type'        => Controls_Manager::SELECT,
				'default'     => 'auto',
				'options'     => array(
					'auto'    => __( 'Elementor preview object', 'acf-tweaks-by-afzaliwp' ),
					'options' => __( 'ACF Options Page', 'acf-tweaks-by-afzaliwp' ),
					'custom'  => __( 'Custom ACF object ID', 'acf-tweaks-by-afzaliwp' ),
				),
				'description' => __( 'Where ACF saved the preview values. Usually use the category, post, or page selected in Elementor Preview Settings.', 'acf-tweaks-by-afzaliwp' ),
			)
		);

		$document->add_control(
			'afzaliwp_acf_preview_custom_object',
			array(
				'label'       => __( 'Custom object ID / key', 'acf-tweaks-by-afzaliwp' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => '123, term_45, product_cat_45',
				'description' => __( 'The object holding the values, not the repeater name.', 'acf-tweaks-by-afzaliwp' ),
				'condition'   => array( 'afzaliwp_acf_preview_source' => 'custom' ),
			)
		);

		$document->add_control(
			'afzaliwp_acf_preview_row',
			array(
				'label'       => __( 'Preview row number', 'acf-tweaks-by-afzaliwp' ),
				'type'        => Controls_Manager::NUMBER,
				'default'     => 1,
				'min'         => 1,
				'description' => __( 'The repeater is detected from each dynamic tag field. Starts at 1. Click Apply below.', 'acf-tweaks-by-afzaliwp' ),
			)
		);
	}

	/**
	 * Loop Carousel only initialises its JS handler for skins it knows. Reuse
	 * the native handler for our skin instead of shipping a second one.
	 */
	public function bridge_carousel_handler(): void {
		wp_add_inline_script(
			'pro-elements-handlers',
			"jQuery(window).on('elementor/frontend/init',function(){['loop-grid','loop-carousel'].forEach(function(widget){elementorFrontend.hooks.addAction('frontend/element_ready/'+widget+'." . self::SKIN_ID . "',function(\$scope,\$){elementorFrontend.hooks.doAction('frontend/element_ready/'+widget+'.post',\$scope,\$);});});});"
		);
	}

	public function flush_usage_cache(): void {
		delete_transient( 'afzaliwp_acf_tweaks_in_use_' . $this->id() );
	}
}
