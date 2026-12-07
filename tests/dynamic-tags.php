<?php
/**
 * Dynamic tags, Loop Item preview controls and the carousel handler bridge.
 *
 * Run: php tests/dynamic-tags.php
 */

namespace {
	require __DIR__ . '/stubs.php';
	require __DIR__ . '/stubs-acf.php';

	define( 'ELEMENTOR_VERSION', '4.0.0' );
	define( 'ELEMENTOR_PRO_VERSION', '4.0.0' );

	$GLOBALS['afza_test']['fields'] = array(
		'field_repeater' => array(
			'key'        => 'field_repeater',
			'label'      => 'Slides',
			'type'       => 'repeater',
			'sub_fields' => array(
				array( 'key' => 'field_image', 'name' => 'image', 'label' => 'Image', 'type' => 'image' ),
			),
		),
		'field_image'    => array( 'key' => 'field_image', 'name' => 'image', 'label' => 'Image', 'type' => 'image' ),
	);

	final class Test_Dynamic_Tags_Manager {
		public array $groups = array();
		public array $tags   = array();

		public function register_group( $name, $settings ): void { $this->groups[ $name ] = $settings; }
		public function register( $tag ): void { $this->tags[] = $tag->get_name(); }
	}

	final class Test_Document {
		public static function get_type(): string { return 'loop-item'; }

		public function get_settings_for_display(): array {
			return array(
				'afzaliwp_acf_preview_source'        => 'custom',
				'afzaliwp_acf_preview_custom_object' => '99',
				'afzaliwp_acf_preview_row'           => 2,
			);
		}
	}

	final class Test_Other_Document {
		public static function get_type(): string { return 'page'; }
	}

	final class Test_Documents {
		public function get_current(): Test_Other_Document { return new Test_Other_Document(); }
		public function get( $id ) { return 555 === (int) $id ? new Test_Document() : null; }
	}

	final class Test_Control_Document {
		public array $controls = array();
		public function add_control( $name, $settings ): void { $this->controls[ $name ] = $settings; }
	}
}

namespace Elementor {
	class Plugin {
		public static $instance;
	}

	class Widget_Base {}

	class Controls_Manager {
		public const SELECT = 'select';
		public const SELECT2 = 'select2';
		public const TEXT = 'text';
		public const NUMBER = 'number';
		public const SWITCHER = 'switcher';
		public const RAW_HTML = 'raw_html';
	}
}

namespace Elementor\Core\DynamicTags {
	abstract class Data_Tag {
		protected function add_control( $name, $settings ): void {}
		protected function get_settings( $name ) { return ''; }
	}
}

namespace Elementor\Modules\DynamicTags {
	class Module {
		public const TEXT_CATEGORY = 'text';
		public const NUMBER_CATEGORY = 'number';
		public const POST_META_CATEGORY = 'post_meta';
		public const IMAGE_CATEGORY = 'image';
		public const URL_CATEGORY = 'url';
	}
}

namespace ElementorPro\Modules\LoopBuilder\Skins {
	class Skin_Loop_Base {}
}

namespace ElementorPro\Modules\LoopBuilder\Widgets {
	class Base extends \Elementor\Widget_Base {}
}

namespace ElementorPro\Modules\LoopBuilder\Documents {
	class Loop {
		public const DOCUMENT_TYPE = 'loop-item';
	}
}

namespace {
	require dirname( __DIR__ ) . '/acf-tweaks-by-afzaliwp.php';

	\Elementor\Plugin::$instance = (object) array(
		'dynamic_tags' => new Test_Dynamic_Tags_Manager(),
		'documents'    => new Test_Documents(),
	);
	$_GET['elementor-preview'] = '555';

	afza_test_run_hook( 'plugins_loaded' );
	afza_test_run_hook( 'elementor/init' );

	$manager = \Elementor\Plugin::$instance->dynamic_tags;

	afza_test_assert( isset( $manager->groups['afzaliwp-acf-repeater'] ), 'dynamic tag group registered' );
	afza_test_assert(
		array( 'afzaliwp-acf-repeater-text', 'afzaliwp-acf-repeater-image', 'afzaliwp-acf-repeater-url' ) === $manager->tags,
		'repeater dynamic tags registered'
	);

	$image_tag = new \AfzaliWP\ACF_Tweaks\Features\Repeater_Loop\Repeater_Image_Tag();
	afza_test_assert( 'key' === $image_tag->get_panel_template_setting_key(), 'dynamic tag panel key compatible with Elementor' );

	$control_document = new Test_Control_Document();
	afza_test_run_hook( 'elementor-pro/modules/loop-builder/documents/loop/query_settings', $control_document );
	afza_test_assert( isset( $control_document->controls['afzaliwp_acf_preview_row'] ), 'Loop Item preview controls registered' );

	afza_test_run_hook( 'elementor/frontend/after_enqueue_scripts' );
	$bridge = $GLOBALS['afza_test']['inline']['pro-elements-handlers:after'] ?? '';
	afza_test_assert( str_contains( $bridge, "['loop-grid','loop-carousel']" ), 'native Loop Carousel handler bridge added' );
	afza_test_assert( str_contains( $bridge, '$scope' ) && ! str_contains( $bridge, '\$' ), 'bridge script has no leaked escapes' );

	afza_test_assert( 22 === \AfzaliWP\ACF_Tweaks\Features\Repeater_Loop\Row_Context::value( 'field_image' ), 'selected repeater preview row loaded' );

	echo "OK dynamic tags, preview controls and carousel bridge\n";
}
