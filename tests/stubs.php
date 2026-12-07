<?php
/**
 * Minimal WordPress stubs for the standalone tests.
 *
 * Every test is a plain PHP script: php tests/<name>.php
 *
 * @package AfzaliWP\ACF_Tweaks
 */

namespace {
	define( 'ABSPATH', __DIR__ . '/' );
	define( 'HOUR_IN_SECONDS', 3600 );

	$GLOBALS['afza_test'] = array(
		'hooks'      => array(),
		'options'    => array(),
		'transients' => array(),
		'routes'     => array(),
		'enqueued'   => array(),
		'inline'     => array(),
		'fields'     => array(),
		'meta'       => array(),
		'errors'     => array(),
		'did_wrong'  => array(),
		'flush'      => array(),
		'validated'  => array(),
		'deactivated' => array(),
	);

	/** @return array<string, array<int, array<int, callable>>> */
	function &afza_test_hooks() {
		return $GLOBALS['afza_test']['hooks'];
	}

	/**
	 * Runs every callback registered on a hook, in priority order.
	 */
	function afza_test_run_hook( string $hook, ...$args ): void {
		$hooks = afza_test_hooks();
		if ( empty( $hooks[ $hook ] ) ) {
			return;
		}
		ksort( $hooks[ $hook ] );
		foreach ( $hooks[ $hook ] as $callbacks ) {
			foreach ( $callbacks as $callback ) {
				$callback( ...$args );
			}
		}
	}

	function afza_test_reset_hooks(): void {
		$GLOBALS['afza_test']['hooks'] = array();
	}

	function plugin_dir_path( $file ) { return dirname( $file ) . '/'; }
	function plugin_dir_url( $file ) { return 'https://example.com/wp-content/plugins/' . basename( dirname( $file ) ) . '/'; }
	function plugin_basename( $file ) { return basename( dirname( $file ) ) . '/' . basename( $file ); }

	function add_action( $hook, $callback, $priority = 10, $accepted_args = 1 ) { afza_test_hooks()[ $hook ][ $priority ][] = $callback; }
	function add_filter( $hook, $callback, $priority = 10, $accepted_args = 1 ) { afza_test_hooks()[ $hook ][ $priority ][] = $callback; }
	function register_activation_hook( $file, $callback ) { afza_test_hooks()['register_activation_hook'][10][] = $callback; }
	function remove_filter( $hook, $callback, $priority = 10 ) {}
	/** Runs the callbacks registered on a filter, lowest priority first (no variation magic). */
	function apply_filters( $hook, $value, ...$args ) {
		$hooks = afza_test_hooks();
		if ( empty( $hooks[ $hook ] ) ) {
			return $value;
		}
		ksort( $hooks[ $hook ] );
		foreach ( $hooks[ $hook ] as $callbacks ) {
			foreach ( $callbacks as $callback ) {
				$value = $callback( $value, ...$args );
			}
		}
		return $value;
	}
	function do_action( $hook, ...$args ) { afza_test_run_hook( $hook, ...$args ); }
	function did_action( $hook ) { return ! empty( afza_test_hooks()[ $hook ] ) ? 1 : 0; }
	function is_admin() { return ! empty( $GLOBALS['afza_test']['is_admin'] ); }
	function current_user_can( $capability, ...$args ) { return true; }
	function is_multisite() { return false; }
	function is_plugin_active( $plugin ) { return true; }
	function deactivate_plugins( $plugins, $silent = false ) { $GLOBALS['afza_test']['deactivated'][] = $plugins; }
	function wp_doing_ajax() { return ! empty( $GLOBALS['afza_test']['doing_ajax'] ); }
	function wp_send_json_error( $data = null ) { throw new \RuntimeException( 'wp_send_json_error: ' . wp_json_encode( $data ) ); }

	function get_option( $name, $default = false ) { return array_key_exists( $name, $GLOBALS['afza_test']['options'] ) ? $GLOBALS['afza_test']['options'][ $name ] : $default; }
	function update_option( $name, $value, $autoload = null ) { $GLOBALS['afza_test']['options'][ $name ] = $value; return true; }
	function delete_option( $name ) { unset( $GLOBALS['afza_test']['options'][ $name ] ); return true; }
	function add_option( $name, $value = '', $deprecated = '', $autoload = null ) { $GLOBALS['afza_test']['options'][ $name ] = $value; return true; }
	function get_transient( $name ) { return $GLOBALS['afza_test']['transients'][ $name ] ?? false; }
	function set_transient( $name, $value, $expiration = 0 ) { $GLOBALS['afza_test']['transients'][ $name ] = $value; return true; }
	function delete_transient( $name ) { unset( $GLOBALS['afza_test']['transients'][ $name ] ); return true; }

	/** Translation lookup: empty map (default) returns the original string. */
	function afza_test_t( $text ) { return $GLOBALS['afza_test']['l10n'][ $text ] ?? $text; }

	function __( $text, $domain = 'default' ) { return afza_test_t( $text ); }
	function _e( $text, $domain = 'default' ) { echo afza_test_t( $text ); }
	function _x( $text, $context, $domain = 'default' ) { return afza_test_t( $text ); }
	function esc_html( $text ) { return htmlspecialchars( (string) $text, ENT_QUOTES, 'UTF-8' ); }
	function esc_attr( $text ) { return htmlspecialchars( (string) $text, ENT_QUOTES, 'UTF-8' ); }
	function esc_url( $url ) { return (string) $url; }
	function esc_url_raw( $url ) { return (string) $url; }
	function esc_html__( $text, $domain = 'default' ) { return afza_test_t( $text ); }
	function esc_attr__( $text, $domain = 'default' ) { return afza_test_t( $text ); }
	function esc_html_e( $text, $domain = 'default' ) { echo afza_test_t( $text ); }
	function esc_attr_e( $text, $domain = 'default' ) { echo afza_test_t( $text ); }
	function wp_unslash( $value ) { return $value; }
	function absint( $value ) { return abs( (int) $value ); }
	function sanitize_key( $key ) { return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( (string) $key ) ); }
	function sanitize_text_field( $str ) { return trim( strip_tags( (string) $str ) ); }
	function sanitize_email( $email ) { return filter_var( $email, FILTER_SANITIZE_EMAIL ); }
	function wp_kses_post( $text ) { return $text; }
	function is_wp_error( $thing ) { return $thing instanceof \WP_Error; }
	function wp_die( $message ) { throw new \RuntimeException( 'wp_die: ' . $message ); }
	function wp_json_encode( $value ) { return json_encode( $value ); }
	function trailingslashit( $string ) { return rtrim( (string) $string, '/\\' ) . '/'; }
	function antispambot( $email ) { return $email; }
	function checked( $checked, $current = true ) { if ( (string) $checked === (string) $current ) { echo " checked='checked'"; } }
	function disabled( $disabled, $current = true ) { if ( (string) $disabled === (string) $current ) { echo " disabled='disabled'"; } }
	function wp_list_pluck( $list, $field ) { return array_map( static fn( $item ) => $item[ $field ], $list ); }
	function wp_create_nonce( $action = -1 ) { return 'test-nonce'; }

	function get_file_data( $file, $default_headers ) {
		$data   = array();
		$source = file_get_contents( $file );
		foreach ( $default_headers as $field => $regex ) {
			if ( preg_match( '/^(?:[ \t]*<\?php)?[ \t\/*#@]*' . preg_quote( $regex, '/' ) . ':(.*)$/mi', $source, $match ) ) {
				$data[ $field ] = trim( $match[1] );
			} else {
				$data[ $field ] = '';
			}
		}
		return $data;
	}

	function add_query_arg( ...$args ) {
		if ( is_array( $args[0] ) ) {
			$params = $args[0];
			$url    = $args[1];
		} else {
			$params = array( $args[0] => $args[1] );
			$url    = $args[2] ?? '';
		}
		return $url . ( str_contains( $url, '?' ) ? '&' : '?' ) . http_build_query( $params );
	}
	function admin_url( $path = '' ) { return 'https://example.com/wp-admin/' . $path; }
	function rest_url( $path = '' ) { return 'https://example.com/wp-json/' . $path; }
	function menu_page_url( $menu_slug, $echo = true ) { return $echo ? '' : 'https://example.com/wp-admin/admin.php?page=' . $menu_slug; }

	function register_rest_route( $namespace, $route, $args = array(), $override = false ) { $GLOBALS['afza_test']['routes'][ $namespace . $route ] = $args; }
	function rest_ensure_response( $response ) { return $response; }

	function wp_enqueue_style( $handle, $src = '', $deps = array(), $ver = false, $media = 'all' ) { $GLOBALS['afza_test']['enqueued'][ $handle ] = $src; }
	function wp_enqueue_script( $handle, $src = '', $deps = array(), $ver = false, $in_footer = false ) { $GLOBALS['afza_test']['enqueued'][ $handle ] = $src; }
	function wp_add_inline_script( $handle, $data, $position = 'after' ) { $GLOBALS['afza_test']['inline'][ $handle . ':' . $position ] = $data; }

	function acf_get_setting( $name, $value = null ) { return 'manage_options'; }

	/** Assert helper shared by all tests. */
	function afza_test_assert( bool $condition, string $message ): void {
		if ( ! $condition ) {
			throw new \RuntimeException( 'FAILED: ' . $message );
		}
	}

	/** A fresh instance without touching the loaded singleton. */
	function afza_test_fresh( string $class ) {
		return ( new \ReflectionClass( $class ) )->newInstanceWithoutConstructor();
	}

	/** Drops a singleton so the next instance() call boots from scratch. */
	function afza_test_reset_singleton( string $class ): void {
		$property = new \ReflectionProperty( $class, 'instance' );
		$property->setAccessible( true );
		$property->setValue( null, null );
	}

	/** Tiny wpdb double: only what the usage scan needs. */
	final class Afza_Test_Wpdb {
		public $postmeta = 'wp_postmeta';
		public $like_calls = array();

		public function prepare( $query, ...$args ) { return vsprintf( str_replace( '%s', "'%s'", $query ), $args ); }
		public function esc_like( $text ) { return $text; }
		public function get_var( $query ) { $this->like_calls[] = $query; return $GLOBALS['afza_test']['found_post'] ?? null; }
	}

	$GLOBALS['wpdb'] = new Afza_Test_Wpdb();
}

namespace {
	// Silence "class already declared" when a test includes this file twice.
	if ( ! class_exists( 'WP_Error', false ) ) {
		final class WP_Error {
			public function __construct( private string $code = '', private string $message = '', private array $data = array() ) {}
			public function get_error_code(): string { return $this->code; }
			public function get_error_message(): string { return $this->message; }
			public function get_error_data() { return $this->data; }
		}
	}

	if ( ! class_exists( 'WP_REST_Server', false ) ) {
		final class WP_REST_Server {
			public const READABLE = 'GET';
			public const EDITABLE = 'POST, PUT, PATCH';
		}
	}

	if ( ! class_exists( 'WP_REST_Request', false ) ) {
		final class WP_REST_Request implements \ArrayAccess {
			private array $params;
			public function __construct( array $params = array() ) { $this->params = $params; }
			public function offsetExists( $offset ): bool { return isset( $this->params[ $offset ] ); }
			#[\ReturnTypeWillChange]
			public function offsetGet( $offset ) { return $this->params[ $offset ] ?? null; }
			#[\ReturnTypeWillChange]
			public function offsetSet( $offset, $value ) { $this->params[ $offset ] = $value; }
			public function offsetUnset( $offset ): void { unset( $this->params[ $offset ] ); }
		}
	}
}
