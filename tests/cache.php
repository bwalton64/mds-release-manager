<?php
/**
 * Standalone unit tests for CachePolicy (4-layer precedence, Safe Mode kill-switch,
 * environment diagnostics & footgun warnings) and Cache (targeted Post/URL/Tag
 * coalescing, escalation to global purge, object-cache remember/flush, and mds_rm_purge_urls).
 *
 * @package MDS\ReleaseManager
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/../' );
}

$GLOBALS['mds_test_options'] = array();
$GLOBALS['mds_test_filters'] = array();
$GLOBALS['mds_test_actions'] = array();
$GLOBALS['mds_test_cache']   = array();

function get_option( string $key, mixed $default = false ): mixed {
	return array_key_exists( $key, $GLOBALS['mds_test_options'] ) ? $GLOBALS['mds_test_options'][ $key ] : $default;
}

function update_option( string $key, mixed $value, bool $autoload = true ): bool {
	unset( $autoload );
	$GLOBALS['mds_test_options'][ $key ] = $value;
	return true;
}

function delete_option( string $key ): bool {
	unset( $GLOBALS['mds_test_options'][ $key ] );
	return true;
}

function wp_cache_get( string $key, string $group = '', bool $force = false, ?bool &$found = null ): mixed {
	unset( $force );
	$k     = $group . ':' . $key;
	$found = array_key_exists( $k, $GLOBALS['mds_test_cache'] );
	return $found ? $GLOBALS['mds_test_cache'][ $k ] : false;
}

function wp_cache_set( string $key, mixed $data, string $group = '', int $expire = 0 ): bool {
	unset( $expire );
	$GLOBALS['mds_test_cache'][ $group . ':' . $key ] = $data;
	return true;
}

function wp_cache_delete( string $key, string $group = '' ): bool {
	unset( $GLOBALS['mds_test_cache'][ $group . ':' . $key ] );
	return true;
}

function sanitize_key( string $key ): string {
	return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( $key ) ) ?? '';
}

function absint( mixed $v ): int {
	return abs( (int) $v );
}

function __( string $text, string $domain = '' ): string {
	unset( $domain );
	return $text;
}

function add_filter( string $tag, callable $cb, int $priority = 10 ): void {
	unset( $priority );
	$GLOBALS['mds_test_filters'][ $tag ][] = $cb;
}

function apply_filters( string $tag, mixed $value, mixed ...$args ): mixed {
	foreach ( $GLOBALS['mds_test_filters'][ $tag ] ?? array() as $cb ) {
		$value = $cb( $value, ...$args );
	}
	return $value;
}

function add_action( string $tag, callable $cb, int $priority = 10 ): void {
	unset( $priority );
	$GLOBALS['mds_test_actions'][ $tag ][] = $cb;
}

function do_action( string $tag, mixed ...$args ): void {
	foreach ( $GLOBALS['mds_test_actions'][ $tag ] ?? array() as $cb ) {
		$cb( ...$args );
	}
}

function has_action( string $tag ): bool {
	return ! empty( $GLOBALS['mds_test_actions'][ $tag ] );
}

function is_multisite(): bool {
	return false;
}

function get_current_blog_id(): int {
	return 1;
}

require_once __DIR__ . '/../src/Core/CachePolicy.php';
require_once __DIR__ . '/../src/Core/Cache.php';

use MDS\ReleaseManager\Core\Cache;
use MDS\ReleaseManager\Core\CachePolicy;

$passed = 0;
$failed = 0;

function mds_assert( bool $cond, string $label ): void {
	global $passed, $failed;
	if ( $cond ) {
		echo "[PASS] {$label}\n";
		++$passed;
	} else {
		echo "[FAIL] {$label}\n";
		++$failed;
	}
}

// 1. Default schema.
$defaults = CachePolicy::get();
mds_assert( false === $defaults['safe_mode'], 'CachePolicy defaults safe_mode to false' );
mds_assert( 300 === $defaults['public_api_ttl'], 'CachePolicy defaults public_api_ttl to 300s' );

// 2. Layer 2 (DB settings) overrides defaults.
update_option( Cache::OPTION_NAME, array( 'public_api_ttl' => 120, 'safe_mode' => false ) );
mds_assert( 120 === CachePolicy::public_api_ttl(), 'DB setting overrides default public_api_ttl' );

// 3. Layer 3 (env var) overrides DB settings.
putenv( 'MDS_CACHE_PUBLIC_API_TTL=600' );
mds_assert( 600 === CachePolicy::public_api_ttl(), 'ENV override beats DB public_api_ttl' );
putenv( 'MDS_CACHE_PUBLIC_API_TTL' );

// 4. Safe Mode kill-switch disables public API TTL, object cache, and automatic purges.
putenv( 'MDS_CACHE_SAFE_MODE=1' );
mds_assert( true === CachePolicy::is_safe_mode(), 'ENV MDS_CACHE_SAFE_MODE activates safe mode' );
mds_assert( 0 === CachePolicy::public_api_ttl(), 'Safe Mode forces public_api_ttl to 0' );
mds_assert( false === CachePolicy::is_object_cache_enabled(), 'Safe Mode disables object cache read-through' );
$skipped_res = Cache::purge( 'post_save', array( 'post_ids' => array( 42 ) ) );
mds_assert( in_array( 'safe_mode', $skipped_res['skipped'], true ), 'Safe Mode skips automatic cache purges' );
putenv( 'MDS_CACHE_SAFE_MODE' );

// 5. Layer 4 (WP filter) overrides everything.
add_filter(
	'mds_rm_cache_policy',
	static function ( array $p ): array {
		$p['public_api_ttl'] = 45;
		return $p;
	}
);
mds_assert( 45 === CachePolicy::public_api_ttl(), 'WordPress filter overrides all lower CachePolicy layers' );
$GLOBALS['mds_test_filters'] = array();

// 6. Diagnostics footgun warnings (W3TC Disk DB Cache + W3TC/LSCWP overlap).
$diag = CachePolicy::diagnostics(
	array(
		'persistent_object_cache' => false,
		'detected_slugs'          => array( 'w3tc', 'litespeed' ),
		'w3tc_disk_db'            => true,
		'w3tc_disk_obj'           => true,
		'w3tc_pg_enabled'         => false,
	)
);
mds_assert( count( $diag['warnings'] ) === 4, 'Diagnostics flags all 4 W3TC/OpenLiteSpeed misconfiguration warnings' );

// 7. Targeted purge coalescing & mds_rm_purge_urls hook.
$captured = array();
add_action(
	'mds_rm_purge_urls',
	static function ( array $urls, array $post_ids, array $tags, int $blog_id, string $scope ) use ( &$captured ): void {
		$captured = compact( 'urls', 'post_ids', 'tags', 'blog_id', 'scope' );
	}
);

Cache::purge(
	'post_save',
	array(
		'scope'    => 'targeted',
		'post_ids' => array( 42, 7 ),
		'urls'     => array( 'http://bgw-dev.local/release/demo/' ),
		'tags'     => array( 'mds_rel_42', 'mds_art_7', 'mds_archive' ),
	)
);
Cache::flush_queued();
mds_assert( 'targeted' === ( $captured['scope'] ?? '' ), 'Targeted post_save stays scoped to targeted (no nuclear Purge All)' );
mds_assert( in_array( 42, $captured['post_ids'] ?? array(), true ), 'Targeted purge delivers post ID 42' );
mds_assert( in_array( 'mds_rel_42', $captured['tags'] ?? array(), true ), 'Targeted purge delivers OpenLiteSpeed tag mds_rel_42' );

// 8. Object cache remember() + salt rotation flush_object_cache().
$calls = 0;
$v1    = Cache::remember(
	'test_item',
	static function () use ( &$calls ): string {
		++$calls;
		return 'val_' . $calls;
	},
	60
);
$v2    = Cache::remember(
	'test_item',
	static function () use ( &$calls ): string {
		++$calls;
		return 'val_' . $calls;
	},
	60
);
mds_assert( 'val_1' === $v1 && 'val_1' === $v2 && 1 === $calls, 'Cache::remember() serves hit from wp_cache without re-running callback' );

Cache::flush_object_cache();
$v3 = Cache::remember(
	'test_item',
	static function () use ( &$calls ): string {
		++$calls;
		return 'val_' . $calls;
	},
	60
);
mds_assert( 'val_2' === $v3 && 2 === $calls, 'Cache::flush_object_cache() invalidates MDS entries via O(1) salt rotation' );

echo "\nResults: {$passed} passed, {$failed} failed.\n";
exit( $failed > 0 ? 1 : 0 );
