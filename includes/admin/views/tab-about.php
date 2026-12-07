<?php
/**
 * About tab: developer card and project facts.
 *
 * @package AfzaliWP\ACF_Tweaks\Admin\Views
 *
 * @var array $profile Developer profile (see Developer::profile()).
 */

defined( 'ABSPATH' ) || exit;

$headers = get_file_data(
	AFZALIWP_ACF_TWEAKS_FILE,
	array(
		'requires'     => 'Requires at least',
		'requires_php' => 'Requires PHP',
	)
);

$project = (string) ( $profile['project'] ?? '' );

$links = array();
$pairs = array(
	'website' => array( __( 'Website', 'acf-tweaks-by-afzaliwp' ), 'site' ),
	'github'  => array( __( 'GitHub', 'acf-tweaks-by-afzaliwp' ), 'github' ),
	'donate'  => array( __( 'Donate', 'acf-tweaks-by-afzaliwp' ), 'heart' ),
	'contact' => array( __( 'Contact', 'acf-tweaks-by-afzaliwp' ), 'feedback' ),
);

foreach ( $pairs as $key => $meta ) {
	if ( ! empty( $profile[ $key ] ) ) {
		$links[] = array(
			'label' => $meta[0],
			'url'   => (string) $profile[ $key ],
			'icon'  => $meta[1],
		);
	}
}

foreach ( (array) ( $profile['links'] ?? array() ) as $link ) {
	if ( ! empty( $link['label'] ) && ! empty( $link['url'] ) ) {
		$links[] = array(
			'label' => (string) $link['label'],
			'url'   => (string) $link['url'],
			'icon'  => (string) ( $link['icon'] ?? 'admin-links' ),
		);
	}
}

$github_icon = '<svg class="afza-link__icon" viewBox="0 0 16 16" width="16" height="16" aria-hidden="true" focusable="false"><path fill="currentColor" fill-rule="evenodd" d="M8 0C3.58 0 0 3.58 0 8c0 3.54 2.29 6.53 5.47 7.59.4.07.55-.17.55-.38 0-.19-.01-.82-.01-1.49-2.01.37-2.53-.49-2.69-.94-.09-.23-.48-.94-.82-1.13-.28-.15-.68-.52-.01-.53.63-.01 1.08.58 1.23.82.72 1.21 1.87.87 2.33.66.07-.52.28-.87.51-1.07-1.78-.2-3.64-.89-3.64-3.95 0-.87.31-1.59.82-2.15-.08-.2-.36-1.02.08-2.12 0 0 .67-.21 2.2.82.64-.18 1.32-.27 2-.27s1.36.09 2 .27c1.53-1.04 2.2-.82 2.2-.82.44 1.1.16 1.92.08 2.12.51.56.82 1.27.82 2.15 0 3.07-1.87 3.75-3.65 3.95.29.25.54.73.54 1.48 0 1.07-.01 1.93-.01 2.2 0 .21.15.46.55.38A8.01 8.01 0 0 0 16 8c0-4.42-3.58-8-8-8Z"/></svg>';
?>
<div class="afza-panel__head">
	<h2 class="afza-panel__title"><?php esc_html_e( 'About', 'acf-tweaks-by-afzaliwp' ); ?></h2>
	<p class="afza-panel__intro"><?php esc_html_e( 'Who builds ACF Tweaks and where the project lives.', 'acf-tweaks-by-afzaliwp' ); ?></p>
</div>

<section class="afza-card afza-developer" aria-labelledby="afza-developer-name">
	<img class="afza-developer__logo" src="<?php echo esc_url( AFZALIWP_ACF_TWEAKS_URL . 'assets/images/logo-colored-small.png' ); ?>" alt="" width="120" height="70" />
	<div class="afza-developer__body">
		<h3 class="afza-developer__name" id="afza-developer-name"><?php echo esc_html( (string) ( $profile['name'] ?? '' ) ); ?></h3>
		<?php if ( ! empty( $profile['tagline'] ) ) : ?>
			<p class="afza-developer__tagline"><?php echo esc_html( (string) $profile['tagline'] ); ?></p>
		<?php endif; ?>

		<?php if ( $links ) : ?>
			<ul class="afza-links">
				<?php foreach ( $links as $link ) : ?>
					<li>
						<a class="afza-link" href="<?php echo esc_url( $link['url'] ); ?>" target="_blank" rel="noopener noreferrer">
							<?php if ( 'github' === $link['icon'] ) : ?>
								<?php echo $github_icon; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG markup. ?>
							<?php else : ?>
								<span class="dashicons dashicons-<?php echo esc_attr( $link['icon'] ); ?>" aria-hidden="true"></span>
							<?php endif; ?>
							<span><?php echo esc_html( $link['label'] ); ?></span>
							<span class="screen-reader-text"><?php esc_html_e( '(opens in a new tab)', 'acf-tweaks-by-afzaliwp' ); ?></span>
						</a>
					</li>
				<?php endforeach; ?>
				<?php if ( ! empty( $profile['email'] ) ) : ?>
					<li>
						<a class="afza-link" href="<?php echo esc_url( 'mailto:' . antispambot( (string) $profile['email'] ) ); ?>">
							<span class="dashicons dashicons-email-alt" aria-hidden="true"></span>
							<span><?php echo esc_html( antispambot( (string) $profile['email'] ) ); ?></span>
						</a>
					</li>
				<?php endif; ?>
			</ul>
		<?php endif; ?>
	</div>
</section>

<section class="afza-card" aria-labelledby="afza-project-title">
	<h3 class="afza-card__title" id="afza-project-title"><?php esc_html_e( 'Project', 'acf-tweaks-by-afzaliwp' ); ?></h3>
	<dl class="afza-facts">
		<dt><?php esc_html_e( 'Version', 'acf-tweaks-by-afzaliwp' ); ?></dt>
		<dd><?php echo esc_html( AFZALIWP_ACF_TWEAKS_VERSION ); ?></dd>

		<dt><?php esc_html_e( 'License', 'acf-tweaks-by-afzaliwp' ); ?></dt>
		<dd><?php esc_html_e( 'GNU General Public License v2.0 or later', 'acf-tweaks-by-afzaliwp' ); ?></dd>

		<dt><?php esc_html_e( 'Requires', 'acf-tweaks-by-afzaliwp' ); ?></dt>
		<dd>
			<?php
			echo esc_html(
				sprintf(
					/* translators: 1: WordPress version, 2: PHP version. */
					__( 'WordPress %1$s+ and PHP %2$s+', 'acf-tweaks-by-afzaliwp' ),
					$headers['requires'],
					$headers['requires_php']
				)
			);
			?>
			&middot; <?php esc_html_e( 'Advanced Custom Fields', 'acf-tweaks-by-afzaliwp' ); ?>
		</dd>

		<?php if ( '' !== $project ) : ?>
			<dt><?php esc_html_e( 'Source code', 'acf-tweaks-by-afzaliwp' ); ?></dt>
			<dd><a href="<?php echo esc_url( $project ); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html( preg_replace( '#^https?://#', '', $project ) ); ?><span class="screen-reader-text"><?php esc_html_e( '(opens in a new tab)', 'acf-tweaks-by-afzaliwp' ); ?></span></a></dd>

			<dt><?php esc_html_e( 'Feedback', 'acf-tweaks-by-afzaliwp' ); ?></dt>
			<dd>
				<a href="<?php echo esc_url( trailingslashit( $project ) . 'issues' ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Report an issue', 'acf-tweaks-by-afzaliwp' ); ?><span class="screen-reader-text"><?php esc_html_e( '(opens in a new tab)', 'acf-tweaks-by-afzaliwp' ); ?></span></a>
				&middot;
				<a href="<?php echo esc_url( trailingslashit( $project ) . 'releases' ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Changelog', 'acf-tweaks-by-afzaliwp' ); ?><span class="screen-reader-text"><?php esc_html_e( '(opens in a new tab)', 'acf-tweaks-by-afzaliwp' ); ?></span></a>
			</dd>
		<?php endif; ?>
	</dl>
</section>
