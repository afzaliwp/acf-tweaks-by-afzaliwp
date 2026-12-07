<?php
/**
 * REST endpoint for the feature switches.
 *
 * GET  /acf-tweaks-by-afzaliwp/v1/features/{id}
 * PUT  /acf-tweaks-by-afzaliwp/v1/features/{id}  { "enabled": true|false }
 *
 * @package AfzaliWP\ACF_Tweaks
 */

namespace AfzaliWP\ACF_Tweaks\Rest;

use AfzaliWP\ACF_Tweaks\Features\Feature;
use AfzaliWP\ACF_Tweaks\Features\Manager;
use AfzaliWP\ACF_Tweaks\Plugin;
use AfzaliWP\ACF_Tweaks\Traits\Singleton;
use WP_Error;
use WP_REST_Request;
use WP_REST_Server;

defined( 'ABSPATH' ) || exit;

final class Features_Controller {

	use Singleton;

	public const ROUTE_ROOT = 'acf-tweaks-by-afzaliwp/v1';

	protected function __construct() {
		add_action( 'rest_api_init', array( $this, 'register_routes' ) );
	}

	public function register_routes(): void {
		register_rest_route(
			self::ROUTE_ROOT,
			'/features/(?P<id>[a-z0-9_-]+)',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( $this, 'get_item' ),
					'permission_callback' => array( $this, 'can_manage' ),
				),
				array(
					'methods'             => WP_REST_Server::EDITABLE,
					'callback'            => array( $this, 'update_item' ),
					'permission_callback' => array( $this, 'can_manage' ),
					'args'                => array(
						'enabled' => array(
							'type'     => 'boolean',
							'required' => true,
						),
					),
				),
			)
		);
	}

	public function can_manage(): bool {
		return current_user_can( Plugin::capability() );
	}

	/**
	 * @return WP_Error|\WP_REST_Response
	 */
	public function get_item( WP_REST_Request $request ) {
		$feature = Manager::instance()->get( (string) $request['id'] );

		if ( ! $feature ) {
			return $this->unknown_feature();
		}

		return rest_ensure_response( $this->payload( $feature ) );
	}

	/**
	 * @return WP_Error|\WP_REST_Response
	 */
	public function update_item( WP_REST_Request $request ) {
		$manager  = Manager::instance();
		$feature  = $manager->get( (string) $request['id'] );
		$enabled  = (bool) $request['enabled'];

		if ( ! $feature ) {
			return $this->unknown_feature();
		}

		if ( $enabled && $feature->missing_requirements() ) {
			return new WP_Error(
				'afzaliwp_acf_tweaks_requirements',
				__( 'This feature cannot be turned on until its requirements are met.', 'acf-tweaks-by-afzaliwp' ),
				array( 'status' => 409 )
			);
		}

		if ( ! $manager->set_enabled( $feature->id(), $enabled ) ) {
			return new WP_Error(
				'afzaliwp_acf_tweaks_save_failed',
				__( 'The setting could not be saved.', 'acf-tweaks-by-afzaliwp' ),
				array( 'status' => 500 )
			);
		}

		return rest_ensure_response( $this->payload( $feature ) );
	}

	private function unknown_feature(): WP_Error {
		return new WP_Error(
			'afzaliwp_acf_tweaks_unknown_feature',
			__( 'Unknown feature.', 'acf-tweaks-by-afzaliwp' ),
			array( 'status' => 404 )
		);
	}

	/**
	 * @return array{id: string, enabled: bool, active: bool}
	 */
	private function payload( Feature $feature ): array {
		$manager = Manager::instance();

		return array(
			'id'      => $feature->id(),
			'enabled' => $manager->is_enabled( $feature->id() ),
			'active'  => $manager->is_active( $feature->id() ),
		);
	}
}
