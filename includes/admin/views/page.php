<?php
/**
 * Settings page shell: brand header, vertical tab rail, active panel.
 *
 * Every panel is rendered so the admin script can switch tabs instantly; the
 * inactive ones carry the hidden attribute and the links still work without JS.
 *
 * @package AfzaliWP\ACF_Tweaks\Admin\Views
 *
 * @var array      $tabs    Tab links: id => [label, url].
 * @var string     $current Active tab id.
 * @var array      $panels  Panel render callbacks: id => callable.
 * @var string     $logo    Logo URL.
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="afza">
	<?php
	/*
	 * Deliberately NOT a .wrap container and without <hr class="wp-header-end">.
	 * WordPress core (common.js) moves every admin notice after hr.wp-header-end,
	 * or after the first `.wrap h1 / .wrap h2` when the marker is missing. With
	 * neither on the page, notices stay where WordPress printed them: above this
	 * wrapper. Keep this class-less root and keep every heading inside it.
	 */
	?>
	<h1 class="afza-header">
		<img class="afza-header__logo" src="<?php echo esc_url( $logo ); ?>" alt="" width="72" height="42" />
		<span class="afza-header__text">
			<span class="afza-header__title"><?php esc_html_e( 'ACF Tweaks by AfzaliWP', 'acf-tweaks-by-afzaliwp' ); ?></span>
			<span class="afza-header__sub">
				<?php esc_html_e( 'Tweaks and extensions for Advanced Custom Fields', 'acf-tweaks-by-afzaliwp' ); ?>
				<span class="afza-header__sep" aria-hidden="true">&middot;</span>
				<?php
				echo esc_html(
					sprintf(
						/* translators: %s: version number. */
						__( 'Version %s', 'acf-tweaks-by-afzaliwp' ),
						AFZALIWP_ACF_TWEAKS_VERSION
					)
				);
				?>
			</span>
		</span>
	</h1>

	<div class="afza-layout">
		<nav class="afza-tabs" role="tablist" aria-orientation="vertical" aria-label="<?php esc_attr_e( 'Tweaks sections', 'acf-tweaks-by-afzaliwp' ); ?>">
			<?php foreach ( $tabs as $id => $tab ) : ?>
				<?php $is_active = ( $current === $id ); ?>
				<a
					id="afza-tab-<?php echo esc_attr( $id ); ?>"
					class="afza-tab<?php echo $is_active ? ' is-active' : ''; ?>"
					role="tab"
					data-afza-tab="<?php echo esc_attr( $id ); ?>"
					href="<?php echo esc_url( $tab['url'] ); ?>"
					aria-controls="afza-panel-<?php echo esc_attr( $id ); ?>"
					aria-selected="<?php echo $is_active ? 'true' : 'false'; ?>"
				>
					<?php echo esc_html( $tab['label'] ); ?>
				</a>
			<?php endforeach; ?>
		</nav>

		<?php foreach ( $panels as $id => $render ) : ?>
			<?php $is_active = ( $current === $id ); ?>
			<section
				id="afza-panel-<?php echo esc_attr( $id ); ?>"
				class="afza-panel"
				role="tabpanel"
				aria-labelledby="afza-tab-<?php echo esc_attr( $id ); ?>"
				tabindex="0"
				<?php echo $is_active ? '' : 'hidden'; ?>
			>
				<?php call_user_func( $render ); ?>
			</section>
		<?php endforeach; ?>
	</div>
</div>
