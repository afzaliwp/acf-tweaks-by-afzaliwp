<?php
/**
 * Feature registry and on/off state.
 *
 * The registry is a filterable list of class names. Instances are created once,
 * on demand, and only enabled + runnable features are wired into WordPress.
 *
 * @package AfzaliWP\ACF_Tweaks
 */

namespace AfzaliWP\ACF_Tweaks\Features;

use AfzaliWP\ACF_Tweaks\Plugin;
use AfzaliWP\ACF_Tweaks\Traits\Singleton;

defined( 'ABSPATH' ) || exit;

final class Manager {

	use Singleton;

	/**
	 * Bundled features, in display order.
	 */
	private const DEFAULT_FEATURES = array(
		Repeater_Loop::class,
		Serialized_Group::class,
	);

	/**
	 * @var array<string, Feature>|null
	 */
	private ?array $features = null;

	/**
	 * @var array<string, bool>|null Effective state (defaults merged).
	 */
	private ?array $state = null;

	protected function __construct() {}

	/**
	 * Registers every feature that is both enabled and runnable.
	 */
	public function boot(): void {
		foreach ( $this->all() as $feature ) {
			if ( $this->is_active( $feature->id() ) ) {
				$feature->register();
			}
		}
	}

	/**
	 * @return array<string, Feature> Instances keyed by id.
	 */
	public function all(): array {
		if ( null !== $this->features ) {
			return $this->features;
		}

		$classes         = (array) apply_filters( 'afzaliwp_acf_tweaks_features', self::DEFAULT_FEATURES );
		$this->features = array();

		foreach ( array_unique( $classes ) as $class ) {
			if ( ! is_string( $class ) || ! is_subclass_of( $class, Feature::class ) ) {
				continue;
			}

			$feature = new $class();

			$this->features[ $feature->id() ] = $feature;
		}

		return $this->features;
	}

	public function get( string $id ): ?Feature {
		return $this->all()[ $id ] ?? null;
	}

	/**
	 * The site owner's choice, falling back to the feature default.
	 */
	public function is_enabled( string $id ): bool {
		return (bool) ( $this->state()[ $id ] ?? false );
	}

	/**
	 * Enabled AND runnable. This is what boot() and the REST layer agree on.
	 */
	public function is_active( string $id ): bool {
		$feature = $this->get( $id );

		return $feature && $this->is_enabled( $id ) && ! $feature->missing_requirements();
	}

	/**
	 * @return bool False when the feature is unknown or the option failed to save.
	 */
	public function set_enabled( string $id, bool $enabled ): bool {
		if ( ! $this->get( $id ) ) {
			return false;
		}

		$saved = $this->raw_state();

		if ( array_key_exists( $id, $saved ) && (bool) $saved[ $id ] === $enabled ) {
			return true;
		}

		$saved[ $id ] = $enabled;

		$updated     = update_option( Plugin::OPTION, $saved, true );
		$this->state = null;

		return $updated;
	}

	/**
	 * @return array<string, bool>
	 */
	private function state(): array {
		if ( null !== $this->state ) {
			return $this->state;
		}

		$saved        = $this->raw_state();
		$this->state = array();

		foreach ( $this->all() as $id => $feature ) {
			$this->state[ $id ] = array_key_exists( $id, $saved ) ? (bool) $saved[ $id ] : $feature->enabled_by_default();
		}

		return $this->state;
	}

	/**
	 * @return array<string, mixed>
	 */
	private function raw_state(): array {
		$saved = get_option( Plugin::OPTION, array() );

		return is_array( $saved ) ? $saved : array();
	}
}
