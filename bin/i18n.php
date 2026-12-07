<?php
/**
 * Translation tooling without wp-cli.
 *
 *   php bin/i18n.php            # regenerate POT, merge into every PO, compile MO
 *   php bin/i18n.php pot        # only regenerate the POT
 *   php bin/i18n.php merge      # only merge the POT into *.po
 *   php bin/i18n.php compile    # only compile *.po -> *.mo (+ .l10n.php when wp-cli exists)
 *
 * Needs the gettext tools on the PATH: xgettext, msgmerge, msgfmt.
 * wp-cli is optional and adds the faster {domain}-{locale}.l10n.php files.
 *
 * @package AfzaliWP\ACF_Tweaks
 */

declare( strict_types=1 );

if ( PHP_SAPI !== 'cli' ) {
	exit( "CLI only.\n" );
}

$root    = dirname( __DIR__ );
$domain  = 'acf-tweaks-by-afzaliwp';
$langDir = $root . '/languages';
$pot     = "$langDir/$domain.pot";
$mode    = $argv[1] ?? 'all';

$run = static function ( string $cmd ): void {
	exec( $cmd, $output, $code );
	if ( 0 !== $code ) {
		fwrite( STDERR, "Command failed ($code): $cmd\n" . implode( "\n", $output ) . "\n" );
		exit( $code );
	}
};

if ( in_array( $mode, array( 'all', 'pot' ), true ) ) {
	// 1. Extract every translatable string from the plugin sources.
	$files = array();
	$it    = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $root, FilesystemIterator::SKIP_DOTS ) );
	foreach ( $it as $file ) {
		$path = $file->getPathname();
		if ( 'php' !== $file->getExtension() || str_contains( $path, '/tests/' ) || str_contains( $path, '/bin/' ) ) {
			continue;
		}
		$files[] = escapeshellarg( $path );
	}

	$tmp = $langDir . '/.extract.pot';
	$run(
		'xgettext --language=PHP --from-code=UTF-8 --no-wrap --no-location --sort-output '
		. '--add-comments=translators: '
		. '--keyword=__ --keyword=_e --keyword=_x:1,2c --keyword=_ex:1,2c --keyword=_n:1,2 --keyword=_nx:1,2,4c '
		. '--keyword=esc_html__ --keyword=esc_html_e --keyword=esc_html_x:1,2c --keyword=esc_attr__ --keyword=esc_attr_e --keyword=esc_attr_x:1,2c '
		. '--keyword=_n_noop:1,2 --keyword=_nx_noop:1,2,3c --keyword=_x_noop:1,2c '
		. '--output=' . escapeshellarg( $tmp ) . ' ' . implode( ' ', $files )
	);

	if ( ! is_file( $tmp ) ) {
		fwrite( STDERR, "xgettext extracted no strings. Nothing written.\n" );
		exit( 1 );
	}

	// 2. Plugin header strings, emitted first like wp.org's make-pot does.
	$main_file = $root . '/' . $domain . '.php';
	preg_match_all( '/^[ \t\/*#@]*(Plugin Name|Plugin URI|Description|Version|Author|Author URI):\s*(.+)$/mi', (string) file_get_contents( $main_file ), $matches, PREG_SET_ORDER );
	$headers = array();
	foreach ( $matches as $match ) {
		$headers[ $match[1] ] = trim( $match[2] );
	}

	// 3. Split the extraction into entries and drop its generated header entry.
	$body    = (string) file_get_contents( $tmp );
	$entries = array_values( array_filter( array_map( 'trim', explode( "\n\n", $body ) ) ) );
	$entries = array_values(
		array_filter(
			$entries,
			static fn( string $entry ): bool => ! str_contains( $entry, '"Project-Id-Version:' )
		)
	);
	unlink( $tmp );

	$version = $headers['Version'] ?? '0.0.0';
	$pot_out = "# Copyright (C) " . date( 'Y' ) . " Mohammad Afzali\n"
		. "# This file is distributed under the same license as the ACF Tweaks by AfzaliWP package.\n"
		. "msgid \"\"\n"
		. "msgstr \"\"\n"
		. "\"Project-Id-Version: ACF Tweaks by AfzaliWP {$version}\\n\"\n"
		. "\"Report-Msgid-Bugs-To: https://github.com/afzaliwp/acf-tweaks-by-afzaliwp/issues\\n\"\n"
		. "\"Last-Translator: FULL NAME <EMAIL@ADDRESS>\\n\"\n"
		. "\"Language-Team: LANGUAGE <LL@li.org>\\n\"\n"
		. "\"Language: \\n\"\n"
		. "\"MIME-Version: 1.0\\n\"\n"
		. "\"Content-Type: text/plain; charset=UTF-8\\n\"\n"
		. "\"Content-Transfer-Encoding: 8bit\\n\"\n"
		. "\"PO-Revision-Date: YEAR-MO-DA HO:MI+ZONE\\n\"\n"
		. "\"X-Generator: php bin/i18n.php\\n\"\n"
		. "\"X-Domain: {$domain}\\n\"\n\n";

	// One entry per unique header value (Plugin URI and Author URI are often the same URL).
	$by_value = array();
	foreach ( array( 'Plugin Name', 'Plugin URI', 'Description', 'Author', 'Author URI' ) as $label ) {
		if ( isset( $headers[ $label ] ) ) {
			$by_value[ $headers[ $label ] ][] = $label;
		}
	}

	$leading = array();
	foreach ( $by_value as $value => $labels ) {
		$msgid = 'msgid "' . addcslashes( $value, "\\\"\n" ) . '"';
		$entry = null;

		foreach ( $entries as $i => $candidate ) {
			if ( str_starts_with( $candidate, $msgid . "\n" ) ) {
				$entry = $candidate;
				unset( $entries[ $i ] );
				break;
			}
		}

		$comments = implode( '', array_map( static fn( $label ) => "#. {$label} of the plugin\n", $labels ) );
		$leading[] = $comments . ( $entry ?? $msgid . "\nmsgstr \"\"" );
	}

	$pot_out .= implode( "\n\n", array_merge( $leading, array_values( $entries ) ) ) . "\n";
	file_put_contents( $pot, $pot_out );
	echo "POT: $pot\n";
}

if ( in_array( $mode, array( 'all', 'merge' ), true ) ) {
	foreach ( glob( $langDir . '/*.po' ) as $po ) {
		$run( 'msgmerge --no-fuzzy-matching --no-location --no-wrap --backup=none --update ' . escapeshellarg( $po ) . ' ' . escapeshellarg( $pot ) );
		// Drop strings that no longer exist in the code instead of keeping them as "#~" fossils.
		$clean = $langDir . '/.merge.po';
		$run( 'msgattrib --no-obsolete --no-location --no-wrap --output-file=' . escapeshellarg( $clean ) . ' ' . escapeshellarg( $po ) );
		rename( $clean, $po );
		echo "Merged: $po\n";
	}
}

if ( in_array( $mode, array( 'all', 'merge', 'compile' ), true ) ) {
	foreach ( glob( $langDir . '/*.po' ) as $po ) {
		$mo = substr( $po, 0, -3 ) . '.mo';
		$run( 'msgfmt --check-format --check-header --output-file=' . escapeshellarg( $mo ) . ' ' . escapeshellarg( $po ) );
		echo "Compiled: $mo\n";
	}
}

// Optional: WP 6.5+ prefers an opcache-friendly {domain}-{locale}.l10n.php over the
// .mo file when both exist. Needs wp-cli (ships its own PHP parser, no DB required).
if ( in_array( $mode, array( 'all', 'merge', 'compile', 'php' ), true ) && glob( $langDir . '/*.mo' ) ) {
	$wp = (string) shell_exec( 'command -v wp 2>/dev/null' );

	if ( '' === trim( $wp ) ) {
		echo "Skipped .l10n.php files: wp-cli not installed (optional, .mo is enough).\n";
	} else {
		exec( 'wp i18n make-php ' . escapeshellarg( $langDir ) . ' 2>&1', $output, $code );
		echo 0 === $code ? "PHP translation files generated in $langDir\n" : "Skipped .l10n.php files: " . implode( "\n", $output ) . "\n";
	}
}
