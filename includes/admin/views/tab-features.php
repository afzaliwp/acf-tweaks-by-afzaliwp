<?php
/**
 * Features tab: guard notice, feature list with switches, turn-off dialog.
 *
 * All strings the script needs live in data attributes so everything stays
 * translatable with the regular text domain.
 *
 * @package AfzaliWP\ACF_Tweaks\Admin\Views
 *
 * @var array $features Row data from Page::render_features().
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="afza-panel__head">
	<h2 class="afza-panel__title"><?php esc_html_e( 'Features', 'acf-tweaks-by-afzaliwp' ); ?></h2>
	<p class="afza-panel__intro"><?php esc_html_e( 'Turn on what you need. Everything else stays unloaded.', 'acf-tweaks-by-afzaliwp' ); ?></p>
</div>

<div class="afza-notice">
	<span class="dashicons dashicons-warning" aria-hidden="true"></span>
	<div>
		<strong><?php esc_html_e( 'Not sure whether you use a feature? Leave it on.', 'acf-tweaks-by-afzaliwp' ); ?></strong>
		<p><?php esc_html_e( 'Turning off a feature that you have already used on this site stops everything you built with it. If you are not sure, do not turn it off.', 'acf-tweaks-by-afzaliwp' ); ?></p>
	</div>
</div>

<ul class="afza-features">
	<?php foreach ( $features as $feature ) : ?>
		<?php
		$blocked = (bool) $feature['blocked'];
		$in_use  = (bool) $feature['in_use'];
		?>
		<li class="afza-feature<?php echo $in_use ? ' is-in-use' : ''; ?><?php echo $blocked ? ' is-blocked' : ''; ?>" data-afza-feature="<?php echo esc_attr( $feature['id'] ); ?>">
			<span class="afza-feature__icon dashicons <?php echo esc_attr( $feature['icon'] ); ?>" aria-hidden="true"></span>

			<div class="afza-feature__body">
				<h3 class="afza-feature__title"><?php echo esc_html( $feature['title'] ); ?></h3>
				<p class="afza-feature__desc"><?php echo esc_html( $feature['description'] ); ?></p>

				<?php if ( $in_use || $blocked ) : ?>
					<ul class="afza-feature__meta">
						<?php if ( $in_use ) : ?>
							<li class="afza-pill afza-pill--use"><?php esc_html_e( 'In use', 'acf-tweaks-by-afzaliwp' ); ?></li>
						<?php endif; ?>
						<?php if ( $blocked ) : ?>
							<li class="afza-pill afza-pill--warn">
								<span class="dashicons dashicons-warning" aria-hidden="true"></span>
								<?php echo esc_html( sprintf( /* translators: %s: list of missing requirements. */ __( 'Requires %s', 'acf-tweaks-by-afzaliwp' ), implode( ', ', $feature['blocked'] ) ) ); ?>
							</li>
						<?php endif; ?>
					</ul>
				<?php endif; ?>
			</div>

			<div class="afza-feature__control">
				<span class="afza-feature__status" aria-live="polite"></span>
				<input
					type="checkbox"
					role="switch"
					class="afza-switch"
					id="afza-switch-<?php echo esc_attr( $feature['id'] ); ?>"
					data-afza-switch
					data-afza-endpoint="<?php echo esc_url( $feature['endpoint'] ); ?>"
					data-afza-in-use="<?php echo $in_use ? '1' : '0'; ?>"
					data-afza-dialog-title="<?php echo esc_attr( $feature['dialog_title'] ); ?>"
					data-afza-dialog-message="<?php echo esc_attr( $feature['dialog_message'] ); ?>"
					data-afza-text-saving="<?php echo esc_attr( $feature['text_saving'] ); ?>"
					data-afza-text-saved="<?php echo esc_attr( $feature['text_saved'] ); ?>"
					data-afza-text-failed="<?php echo esc_attr( $feature['text_failed'] ); ?>"
					aria-label="<?php echo esc_attr( $feature['title'] ); ?>"
					<?php disabled( $blocked ); ?>
					<?php checked( $feature['enabled'] && ! $blocked ); ?>
				/>
			</div>
		</li>
	<?php endforeach; ?>
</ul>

<dialog class="afza-dialog" aria-labelledby="afza-dialog-title" aria-describedby="afza-dialog-message">
	<form method="dialog" class="afza-dialog__form">
		<h2 class="afza-dialog__title" id="afza-dialog-title"></h2>
		<p class="afza-dialog__message" id="afza-dialog-message"></p>
		<div class="afza-dialog__actions">
			<button type="submit" class="button button-secondary" value="cancel"><?php esc_html_e( 'Cancel', 'acf-tweaks-by-afzaliwp' ); ?></button>
			<button type="submit" class="button button-primary afza-dialog__confirm" value="confirm"><?php esc_html_e( 'Turn off', 'acf-tweaks-by-afzaliwp' ); ?></button>
		</div>
	</form>
</dialog>
