<?php
/**
 * Renders the settings page: header, vertical tabs and the active tab panel.
 *
 * Tabs are server-rendered from ?tab= so the page works without JavaScript.
 * The admin script then upgrades the links to instant client-side switches.
 *
 * @package AfzaliWP\ACF_Tweaks
 */

namespace AfzaliWP\ACF_Tweaks\Admin;

use AfzaliWP\ACF_Tweaks\Features\Manager;
use AfzaliWP\ACF_Tweaks\Plugin;
use AfzaliWP\ACF_Tweaks\Rest\Features_Controller;
use AfzaliWP\ACF_Tweaks\Traits\Singleton;

defined( 'ABSPATH' ) || exit;

final class Page {

	use Singleton;

	private const VIEW_DIR = AFZALIWP_ACF_TWEAKS_DIR . 'includes/admin/views/';

	protected function __construct() {}

	public function render(): void {
		if ( ! current_user_can( Plugin::capability() ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to access this page.', 'acf-tweaks-by-afzaliwp' ) );
		}

		$tabs    = $this->tabs();
		$current = $this->current_tab( $tabs );

		$this->view(
			'page',
			array(
				'tabs'    => $this->tab_links( $tabs ),
				'current' => $current,
				'panels'  => wp_list_pluck( $tabs, 'render' ),
				'logo'    => AFZALIWP_ACF_TWEAKS_URL . 'assets/images/logo-colored-small.png',
			)
		);
	}

	/**
	 * Data the admin script needs. Strings stay in the DOM, so no JS i18n files.
	 *
	 * @return array{root: string, nonce: string, tabUrl: string}
	 */
	public function script_data(): array {
		return array(
			'root'   => esc_url_raw( rest_url( Features_Controller::ROUTE_ROOT ) ),
			'nonce'  => wp_create_nonce( 'wp_rest' ),
			'tabUrl' => add_query_arg( 'tab', '__tab__', menu_page_url( Menu::PAGE_SLUG, false ) ),
		);
	}

	/**
	 * @return array<string, array{label: string, render: callable}>
	 */
	private function tabs(): array {
		$tabs = array(
			'features' => array(
				'label'  => __( 'Features', 'acf-tweaks-by-afzaliwp' ),
				'render' => array( $this, 'render_features' ),
			),
			'about'    => array(
				'label'  => __( 'About', 'acf-tweaks-by-afzaliwp' ),
				'render' => array( $this, 'render_about' ),
			),
		);

		/**
		 * @param array $tabs
		 */
		return (array) apply_filters( 'afzaliwp_acf_tweaks_tabs', $tabs );
	}

	/**
	 * @param array<string, array{label: string, render: callable}> $tabs
	 */
	private function current_tab( array $tabs ): string {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only tab selection.
		$requested = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : '';
		// phpcs:enable

		return '' !== $requested && isset( $tabs[ $requested ] ) ? $requested : (string) key( $tabs );
	}

	/**
	 * @param array<string, array{label: string, render: callable}> $tabs
	 * @return array<string, array{label: string, url: string}>
	 */
	private function tab_links( array $tabs ): array {
		$links = array();
		$base  = menu_page_url( Menu::PAGE_SLUG, false );

		foreach ( $tabs as $id => $tab ) {
			$links[ $id ] = array(
				'label' => $tab['label'],
				'url'   => add_query_arg( 'tab', $id, $base ),
			);
		}

		return $links;
	}

	public function render_features(): void {
		$manager  = Manager::instance();
		$features = array();

		foreach ( $manager->all() as $id => $feature ) {
			$in_use  = $feature->in_use();
			$missing = $feature->missing_requirements();

			$features[] = array(
				'id'             => $id,
				'title'          => $feature->title(),
				'description'    => $feature->description(),
				'icon'           => $feature->icon(),
				'enabled'        => $manager->is_enabled( $id ),
				'blocked'        => $missing,
				'in_use'         => $in_use,
				'endpoint'       => rest_url( Features_Controller::ROUTE_ROOT . '/features/' . $id ),
				'dialog_title'   => sprintf(
					/* translators: %s: feature name. */
					__( 'Turn off “%s”?', 'acf-tweaks-by-afzaliwp' ),
					$feature->title()
				),
				'dialog_message' => $in_use
					? __( 'This feature is in use on your site. Turning it off stops everything you built with it until you turn it back on.', 'acf-tweaks-by-afzaliwp' )
					: __( 'We could not find this feature in use on your site, but that check can miss things. If you are not sure whether you use it, turning it off is not safe.', 'acf-tweaks-by-afzaliwp' ),
				'text_saving'    => __( 'Saving…', 'acf-tweaks-by-afzaliwp' ),
				'text_saved'     => __( 'Saved', 'acf-tweaks-by-afzaliwp' ),
				'text_failed'    => __( 'Could not save. Please try again.', 'acf-tweaks-by-afzaliwp' ),
			);
		}

		$this->view( 'tab-features', array( 'features' => $features ) );
	}

	public function render_about(): void {
		$this->view( 'tab-about', array( 'profile' => Developer::instance()->profile() ) );
	}

	/**
	 * @param string $name View file name without extension.
	 * @param array  $data Variables exposed in the view.
	 */
	private function view( string $name, array $data ): void {
		extract( $data, EXTR_SKIP ); // phpcs:ignore WordPress.PHP.DontExtract.extract_extract -- Simple, controlled template scope.
		require self::VIEW_DIR . $name . '.php';
	}
}
