<?php
/**
 * Dev tool: renders the real settings page into static HTML files so it can be
 * inspected in a browser (or screenshot with headless Chrome) without a running
 * WordPress.
 *
 *   php tests/preview.php <output-dir> [wordpress-root]
 *   php tests/preview.php <output-dir> [wordpress-root] blocked   # render the "requires Elementor Pro" state
 *
 *   google-chrome --headless --screenshot=/tmp/afza/en-ltr-features.png --window-size=1280,900 file:///tmp/afza/en-ltr-features.html
 *
 * @package AfzaliWP\ACF_Tweaks
 */

namespace {
	require __DIR__ . '/stubs.php';
	require __DIR__ . '/stubs-acf.php';

	$out     = rtrim( $argv[1] ?? sys_get_temp_dir() . '/afza-preview', '/\\' );
	$wp_root = isset( $argv[2] ) && 'blocked' !== $argv[2] ? rtrim( $argv[2], '/\\' ) : '';
	$blocked = in_array( 'blocked', $argv, true );

	if ( ! is_dir( $out ) && ! mkdir( $out, 0777, true ) ) {
		throw new RuntimeException( "Cannot create $out" );
	}

	$GLOBALS['afza_test']['is_admin'] = true;

	if ( ! $blocked ) {
		define( 'ELEMENTOR_VERSION', '4.0.0' );
		define( 'ELEMENTOR_PRO_VERSION', '4.0.0' );
	}

	require dirname( __DIR__ ) . '/acf-tweaks-by-afzaliwp.php';
	\AfzaliWP\ACF_Tweaks\Plugin::instance()->boot();

	$load_mo = static function ( string $mo ): array {
		$data = (string) file_get_contents( $mo );
		if ( 0x950412de !== unpack( 'V', substr( $data, 0, 4 ) )[1] ) {
			throw new RuntimeException( "Not a little-endian MO file: $mo" );
		}
		$count = unpack( 'V', substr( $data, 8, 4 ) )[1];
		$orig  = unpack( 'V', substr( $data, 12, 4 ) )[1];
		$trans = unpack( 'V', substr( $data, 16, 4 ) )[1];
		$map   = array();
		for ( $i = 0; $i < $count; $i++ ) {
			$o_len = unpack( 'V', substr( $data, $orig + $i * 8, 4 ) )[1];
			$o_off = unpack( 'V', substr( $data, $orig + $i * 8 + 4, 4 ) )[1];
			$t_len = unpack( 'V', substr( $data, $trans + $i * 8, 4 ) )[1];
			$t_off = unpack( 'V', substr( $data, $trans + $i * 8 + 4, 4 ) )[1];
			if ( '' !== $source = substr( $data, $o_off, $o_len ) ) {
				$map[ $source ] = substr( $data, $t_off, $t_len );
			}
		}
		return $map;
	};

	$farsi = $load_mo( getcwd() . '/languages/acf-tweaks-by-afzaliwp-fa_IR.mo' );

	$render = static function ( string $tab, array $l10n, string $dir, string $lang, bool $in_use = false, bool $dialog = false, bool $notice = false ) use ( $out, $wp_root ): string {
		$_GET['tab']                        = $tab;
		$GLOBALS['afza_test']['l10n']       = $l10n;
		$GLOBALS['afza_test']['transients'] = array();
		$GLOBALS['afza_test']['found_post'] = $in_use ? '42' : null;

		$links  = '';
		if ( '' !== $wp_root ) {
			$suffix = 'rtl' === $dir ? '-rtl' : '';
			foreach ( array( 'wp-includes/css/dashicons.css', 'wp-admin/css/common%s.css', 'wp-admin/css/forms%s.css', 'wp-includes/css/buttons%s.css', 'wp-admin/css/l10n%s.css' ) as $file ) {
				$links .= '<link rel="stylesheet" href="file://' . $wp_root . '/' . sprintf( $file, $suffix ) . '">';
			}
		}

		ob_start();
		\AfzaliWP\ACF_Tweaks\Admin\Page::instance()->render();
		$page = str_replace( 'https://example.com/wp-content/plugins/acf-tweaks-by-afzaliwp/', 'file://' . getcwd() . '/', ob_get_clean() );

		// Simulate an admin notice printed by WordPress before the page markup. Core's
		// notice mover finds no anchor on this page, so it stays above the header.
		if ( $notice ) {
			$page = preg_replace( '#^\s*<div class="afza">#', "<div class=\"notice notice-error\"><p>Simulated admin notice: stays above the AfzaliWP header.</p></div>\n<div class=\"afza\">", $page, 1 );
		}

		$name = $lang . '-' . $dir . '-' . $tab . ( $in_use ? '-inuse' : '' ) . ( $dialog ? '-dialog' : '' ) . ( $notice ? '-notice' : '' ) . '.html';
		file_put_contents(
			"$out/$name",
			'<!doctype html><html dir="' . $dir . '" lang="' . $lang . '"><head><meta charset="utf-8">'
			. '<meta name="viewport" content="width=device-width, initial-scale=1"><title>ACF Tweaks</title>'
			. $links
			. '<link rel="stylesheet" href="file://' . getcwd() . '/assets/css/admin.css">'
			. '<style>body{background:#f0f0f1}#wpcontent{padding:20px;margin-inline-start:160px;background:#f0f0f1;min-height:100vh}'
			. '#adminmenuback{position:fixed;inset-block:0;inset-inline-start:0;width:160px;background:#1d2327}</style>'
			. '</head><body class="wp-admin wp-core-ui"><div id="adminmenuback"></div><div id="wpcontent">'
			. $page
			. '</div><script>window.AfzaliWPACFTweaks={root:"/wp-json/acf-tweaks-by-afzaliwp/v1",nonce:"x",tabUrl:"?page=acf-tweaks-by-afzaliwp&tab=__tab__"};</script>'
			. '<script src="file://' . getcwd() . '/assets/js/admin.js"></script>'
			. ( $dialog ? '<script>(function(){var i=document.querySelector("[data-afza-switch]"),d=document.querySelector(".afza-dialog");d.querySelector(".afza-dialog__title").textContent=i.getAttribute("data-afza-dialog-title");d.querySelector(".afza-dialog__message").textContent=i.getAttribute("data-afza-dialog-message");d.showModal();})();</script>' : '' )
			. '</body></html>'
		);
		return $name;
	};

	$written = array();
	foreach ( array( 'features', 'about' ) as $tab ) {
		$written[] = $render( $tab, array(), 'ltr', 'en' );
		$written[] = $render( $tab, array(), 'rtl', 'en' );
		$written[] = $render( $tab, $farsi, 'rtl', 'fa' );
		$written[] = $render( $tab, $farsi, 'rtl', 'fa', false, false, true );
		$written[] = $render( $tab, array(), 'ltr', 'en', false, false, true );
	}
	if ( ! $blocked ) {
		$written[] = $render( 'features', array(), 'ltr', 'en', true );
		$written[] = $render( 'features', array(), 'ltr', 'en', true, true );
		$written[] = $render( 'features', $farsi, 'rtl', 'fa', true, true );
	}

	echo "Written to $out:\n  " . implode( "\n  ", $written ) . "\n";
	if ( '' === $wp_root ) {
		echo "Note: pass the WordPress root as the 2nd argument to include wp-admin CSS.\n";
	}
}
