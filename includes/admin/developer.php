<?php
/**
 * Developer / brand profile shown on the About tab.
 *
 * Every value is filterable with `afzaliwp_acf_tweaks_developer_profile`, so
 * a donation link, email or contact form can be added later without touching
 * the view. Empty values are simply not rendered.
 *
 * @package AfzaliWP\ACF_Tweaks
 */

namespace AfzaliWP\ACF_Tweaks\Admin;

use AfzaliWP\ACF_Tweaks\Traits\Singleton;

defined( 'ABSPATH' ) || exit;

final class Developer {

	use Singleton;

	protected function __construct() {}

	/**
	 * @return array{name: string, tagline: string, website: string, github: string, project: string, donate: string, email: string, contact: string, links: array<int, array{label: string, url: string}>}
	 */
	public function profile(): array {
		$profile = array(
			'name'     => __( 'Mohammad Afzali', 'acf-tweaks-by-afzaliwp' ),
			'tagline'  => __( 'Independent WordPress developer behind AfzaliWP.', 'acf-tweaks-by-afzaliwp' ),
			'website'  => 'https://afzaliwp.com',
			'github'   => 'https://github.com/afzaliwp',
			'project'  => 'https://github.com/afzaliwp/acf-tweaks-by-afzaliwp',
			'donate'   => '',
			'email'    => '',
			'contact'  => '',
			'links'    => array(),
		);

		/**
		 * @param array $profile
		 */
		return (array) apply_filters( 'afzaliwp_acf_tweaks_developer_profile', $profile );
	}
}
