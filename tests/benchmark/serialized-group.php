<?php
/**
 * Benchmark: native Group vs Serialized Group, on real WordPress + ACF.
 *
 * Measures SQL reads/writes, meta rows, stored bytes, time and peak memory for
 * saving and for reading (cold and warm), plus a bulk read over many posts.
 * Creates temporary posts and local field groups and removes everything after.
 *
 * Run from the plugin directory on a dev site (never production):
 *
 *   wp eval-file tests/benchmark/serialized-group.php 10 20 20
 *                                                 │  │  └ posts to read in bulk (default 20)
 *                                                 │  └ saves per group (default 20)
 *                                                 └ sub fields per group (default 10)
 *
 * @package AfzaliWP\ACF_Tweaks
 */

if ( ! defined( 'ABSPATH' ) || ! function_exists( 'acf_register_field_type' ) ) {
	fwrite( STDERR, "Not a WordPress + ACF request.\n" );
	exit( 1 );
}

if ( ! class_exists( \AfzaliWP\ACF_Tweaks\Features\Serialized_Group\Field::class ) ) {
	fwrite( STDERR, "ACF Tweaks by AfzaliWP is not active, or the Serialized Group feature is off.\n" );
	exit( 1 );
}

list( $sub_count, $saves, $bulk_posts ) = array( (int) ( $args[0] ?? 10 ), (int) ( $args[1] ?? 20 ), (int) ( $args[2] ?? 20 ) );

global $wpdb;
$wpdb->save_queries = true;

$types  = array( 'group', 'serialized_group' );
$fields = array();

foreach ( $types as $type ) {
	acf_add_local_field_group(
		array(
			'key'    => "group_bm_{$type}",
			'title'  => "Benchmark {$type}",
			'fields' => array( array( 'key' => "field_bm_{$type}", 'name' => "bm_{$type}", 'label' => 'BM', 'type' => $type ) ),
		)
	);
	for ( $i = 1; $i <= $sub_count; $i++ ) {
		acf_add_local_field( array( 'key' => "field_bm_{$type}_{$i}", 'name' => "f{$i}", 'label' => "F{$i}", 'type' => 'text', 'parent' => "field_bm_{$type}" ) );
	}
	$fields[ $type ] = acf_get_field( "field_bm_{$type}" );
}

$values = static function ( string $type, int $seed ) use ( $sub_count ): array {
	$values = array();
	for ( $i = 1; $i <= $sub_count; $i++ ) {
		$values[ "field_bm_{$type}_{$i}" ] = "Value {$i} for seed {$seed} " . str_repeat( 'lorem ipsum ', 3 );
	}
	return $values;
};

$flush_caches = static function (): void {
	wp_cache_flush();
	$store = acf_get_store( 'values' );
	if ( $store && method_exists( $store, 'reset' ) ) {
		$store->reset();
	}
};

$count_queries = static function ( array $queries ): array {
	$reads = $writes = 0;
	foreach ( $queries as $query ) {
		if ( preg_match( '/^\s*(INSERT|UPDATE|DELETE|REPLACE)\b/i', $query[0] ) ) {
			++$writes;
		} else {
			++$reads;
		}
	}
	return array( $reads, $writes );
};

$rows_of = static function ( int $post_id, string $prefix ): array {
	$rows = 0;
	$bytes = 0;
	foreach ( get_post_meta( $post_id ) as $key => $meta ) {
		if ( preg_match( '/^_?' . preg_quote( $prefix, '/' ) . '($|_)/', $key ) ) {
			++$rows;
			$bytes += strlen( (string) $key ) + strlen( maybe_serialize( $meta ) );
		}
	}
	return array( $rows, $bytes );
};

$results = array();
$created = array();

try {
	foreach ( $types as $type ) {
		$post_id = wp_insert_post( array( 'post_title' => "Benchmark {$type}", 'post_status' => 'draft' ), true );
		if ( is_wp_error( $post_id ) ) {
			throw new RuntimeException( $post_id->get_error_message() );
		}
		$created[] = $post_id;

		// --- Save: $saves full updates of the group.
		$flush_caches();
		$wpdb->queries = array();
		$start = microtime( true );
		wp_raise_memory_limit();
		$peak_start = memory_get_usage();
		for ( $s = 1; $s <= $saves; $s++ ) {
			acf_update_value( $values( $type, $s ), $post_id, $fields[ $type ] );
		}
		$save_time = microtime( true ) - $start;
		list( $save_reads, $save_writes ) = $count_queries( $wpdb->queries );
		$save_peak = memory_get_peak_usage() - $peak_start;

		list( $rows, $bytes ) = $rows_of( $post_id, "bm_{$type}" );

		// --- Read: one get_field() call, cold then warm.
		$flush_caches();
		$wpdb->queries = array();
		$start = microtime( true );
		$value = get_field( "bm_{$type}", $post_id );
		$cold_time = microtime( true ) - $start;
		list( $cold_reads, $cold_writes ) = $count_queries( $wpdb->queries );
		if ( ! is_array( $value ) || count( $value ) < $sub_count ) {
			throw new RuntimeException( "get_field() returned unexpected data for {$type}" );
		}

		$wpdb->queries = array();
		$start = microtime( true );
		get_field( "bm_{$type}", $post_id );
		$warm_time = microtime( true ) - $start;
		list( $warm_reads, $warm_writes ) = $count_queries( $wpdb->queries );

		// --- Bulk: $bulk_posts posts filled, then read all at once (cold then warm).
		$bulk_ids = array();
		for ( $p = 1; $p <= $bulk_posts; $p++ ) {
			$bulk_id = wp_insert_post( array( 'post_title' => "BM {$type} {$p}", 'post_status' => 'draft' ), true );
			if ( is_wp_error( $bulk_id ) ) {
				throw new RuntimeException( $bulk_id->get_error_message() );
			}
			$created[] = (int) $bulk_id;
			$bulk_ids[] = (int) $bulk_id;
			acf_update_value( $values( $type, $p ), (int) $bulk_id, $fields[ $type ] );
		}

		$flush_caches();
		$wpdb->queries = array();
		$start = microtime( true );
		foreach ( $bulk_ids as $bulk_id ) {
			get_field( "bm_{$type}", $bulk_id );
		}
		$bulk_cold_time = microtime( true ) - $start;
		list( $bulk_cold_reads, $bulk_cold_writes ) = $count_queries( $wpdb->queries );

		$flush_caches();
		foreach ( $bulk_ids as $bulk_id ) {
			get_post_meta( $bulk_id ); // WordPress primes all meta of a post in one query, like a real page would.
		}
		$wpdb->queries = array();
		$start = microtime( true );
		foreach ( $bulk_ids as $bulk_id ) {
			get_field( "bm_{$type}", $bulk_id );
		}
		$bulk_warm_time = microtime( true ) - $start;
		list( $bulk_warm_reads, $bulk_warm_writes ) = $count_queries( $wpdb->queries );

		$results[ $type ] = array(
			'save'       => array( $save_reads, $save_writes, $save_time, $save_peak ),
			'rows'       => $rows,
			'bytes'      => $bytes,
			'cold'       => array( $cold_reads, $cold_time ),
			'warm'       => array( $warm_reads, $warm_time ),
			'bulk_cold'  => array( $bulk_cold_reads, $bulk_cold_time ),
			'bulk_warm'  => array( $bulk_warm_reads, $bulk_warm_time ),
		);
	}
} catch ( Throwable $e ) {
	foreach ( $created as $id ) {
		wp_delete_post( $id, true );
	}
	foreach ( $types as $type ) {
		acf_remove_local_field_group( "group_bm_{$type}" );
	}
	fwrite( STDERR, 'FAILED: ' . $e->getMessage() . "\n" );
	exit( 1 );
}

foreach ( $created as $id ) {
	wp_delete_post( $id, true );
}
foreach ( $types as $type ) {
	acf_remove_local_field_group( "group_bm_{$type}" );
}

$label = array( 'group' => 'Native Group', 'serialized_group' => 'Serialized Group' );
$line  = static function ( string $metric, string $unit, callable $value ): void {
	global $label, $results;
	$a = $value( $results['group'] );
	$b = $value( $results['serialized_group'] );
	printf( "%-44s %14s %18s   %s\n", $metric, round( (float) $a, 3 ) . " {$unit}", round( (float) $b, 3 ) . " {$unit}", $a > 0 ? round( ( $b / $a ) * 100 ) . '%' : '' );
};

echo "WordPress " . get_bloginfo( 'version' ) . ", ACF " . ACF_VERSION . ", PHP " . PHP_VERSION . ", {$sub_count} sub fields, {$saves} saves, {$bulk_posts} posts in bulk\n";
echo str_repeat( '-', 100 ) . "\n";
printf( "%-44s %18s %18s   %s\n", 'Metric', 'Native Group', 'Serialized Group', 'ratio' );
$line( 'Meta rows for the group', '', static fn( $r ) => $r['rows'] );
$line( 'Stored bytes (keys + serialized values)', 'B', static fn( $r ) => $r['bytes'] );
$line( "Save {$saves}x: SQL reads", 'q', static fn( $r ) => $r['save'][0] );
$line( "Save {$saves}x: SQL writes", 'q', static fn( $r ) => $r['save'][1] );
$line( "Save {$saves}x: time", 's', static fn( $r ) => $r['save'][2] );
$line( "Save {$saves}x: peak memory", 'B', static fn( $r ) => $r['save'][3] );
$line( 'Read 1 post, cold cache: SQL reads', 'q', static fn( $r ) => $r['cold'][0] );
$line( 'Read 1 post, cold cache: time', 's', static fn( $r ) => $r['cold'][1] );
$line( 'Read 1 post, warm cache: SQL reads', 'q', static fn( $r ) => $r['warm'][0] );
$line( 'Read 1 post, warm cache: time', 's', static fn( $r ) => $r['warm'][1] );
$line( "Read {$bulk_posts} posts, cold: SQL reads", 'q', static fn( $r ) => $r['bulk_cold'][0] );
$line( "Read {$bulk_posts} posts, cold: time", 's', static fn( $r ) => $r['bulk_cold'][1] );
$line( "Read {$bulk_posts} posts, meta primed: SQL reads", 'q', static fn( $r ) => $r['bulk_warm'][0] );
$line( "Read {$bulk_posts} posts, meta primed: time", 's', static fn( $r ) => $r['bulk_warm'][1] );
echo str_repeat( '-', 100 ) . "\n";
echo "Test posts removed.\n";
