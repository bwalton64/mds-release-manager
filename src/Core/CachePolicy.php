<?php
/**
 * 4-Layer Cache Policy & Environment Diagnostics for MDS Release Manager.
 *
 * Precedence chain (lowest -> highest priority):
 *   1. Centralized schema defaults (`CachePolicy::defaults()`)
 *   2. Admin database settings (`wp_options`: `mds_rm_cache_settings`)
 *   3. Ops / Environment overrides (`wp-config.php` constants or `getenv()`)
 *   4. WordPress filter hook (`apply_filters( 'mds_rm_cache_policy', $policy )`)
 *
 * Never mutates third-party cache plugin settings (W3TC, LSCWP, WP Rocket, etc.).
 *
 * @package MDS\ReleaseManager
 */

declare(strict_types=1);

namespace MDS\ReleaseManager\Core;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Resolves effective cache configuration, emergency Safe Mode kill-switch,
 * and read-only cache environment diagnostics & conflict warnings.
 *
 * @since 2.3.0
 */
final class CachePolicy {

	/**
	 * Returns the single centralized default schema for MDS cache settings.
	 *
	 * @return array<string, mixed>
	 */
	public static function defaults(): array {
		return array(
			'safe_mode'                => false,
			'purge_on_post_save'       => true,
			'object_cache_enabled'     => true,
			'public_api_cache_enabled' => true,
			'public_api_ttl'           => 300,
			'public_api_swr'           => 60,
			'litespeed_tags_enabled'   => true,
			'plugins'                  => array(),
		);
	}

	/**
	 * Resolves the effective 4-layer cache policy.
	 *
	 * @return array<string, mixed>
	 */
	public static function get(): array {
		// Layer 1: Schema defaults.
		$policy = self::defaults();

		// Layer 2: Admin database settings (wp_options).
		$stored = function_exists( 'get_option' ) ? get_option( Cache::OPTION_NAME, array() ) : array();
		if ( is_array( $stored ) ) {
			if ( array_key_exists( 'safe_mode', $stored ) ) {
				$policy['safe_mode'] = (bool) $stored['safe_mode'];
			}
			if ( array_key_exists( 'purge_on_post_save', $stored ) ) {
				$policy['purge_on_post_save'] = (bool) $stored['purge_on_post_save'];
			}
			if ( array_key_exists( 'object_cache_enabled', $stored ) ) {
				$policy['object_cache_enabled'] = (bool) $stored['object_cache_enabled'];
			}
			if ( array_key_exists( 'public_api_cache_enabled', $stored ) ) {
				$policy['public_api_cache_enabled'] = (bool) $stored['public_api_cache_enabled'];
			}
			if ( array_key_exists( 'public_api_ttl', $stored ) && is_numeric( $stored['public_api_ttl'] ) ) {
				$policy['public_api_ttl'] = max( 0, min( 86400, (int) $stored['public_api_ttl'] ) );
			}
			if ( array_key_exists( 'public_api_swr', $stored ) && is_numeric( $stored['public_api_swr'] ) ) {
				$policy['public_api_swr'] = max( 0, min( 3600, (int) $stored['public_api_swr'] ) );
			}
			if ( array_key_exists( 'litespeed_tags_enabled', $stored ) ) {
				$policy['litespeed_tags_enabled'] = (bool) $stored['litespeed_tags_enabled'];
			}
			if ( isset( $stored['plugins'] ) && is_array( $stored['plugins'] ) ) {
				$policy['plugins'] = $stored['plugins'];
			}
		}

		// Layer 3: Ops / Environment overrides (wp-config.php constants or getenv()).
		$env_safe = self::read_env_bool( 'MDS_CACHE_SAFE_MODE' );
		if ( null !== $env_safe ) {
			$policy['safe_mode'] = $env_safe;
		}

		$env_obj = self::read_env_bool( 'MDS_CACHE_OBJECT_ENABLED' );
		if ( null !== $env_obj ) {
			$policy['object_cache_enabled'] = $env_obj;
		}

		$env_tags = self::read_env_bool( 'MDS_CACHE_LITESPEED_TAGS' );
		if ( null !== $env_tags ) {
			$policy['litespeed_tags_enabled'] = $env_tags;
		}

		$env_ttl = self::read_env_int( 'MDS_CACHE_PUBLIC_API_TTL' );
		if ( null !== $env_ttl ) {
			$policy['public_api_ttl']           = max( 0, min( 86400, $env_ttl ) );
			$policy['public_api_cache_enabled'] = $policy['public_api_ttl'] > 0;
		}

		// Layer 4: WordPress filter extensibility.
		if ( function_exists( 'apply_filters' ) ) {
			/**
			 * Filters the resolved MDS Release Manager cache policy.
			 *
			 * @since 2.3.0
			 * @param array<string, mixed> $policy Resolved 4-layer cache policy.
			 */
			$filtered = apply_filters( 'mds_rm_cache_policy', $policy );
			if ( is_array( $filtered ) ) {
				$policy = array_merge( $policy, $filtered );
			}
		}

		return $policy;
	}

	/**
	 * Whether emergency Safe Mode (bypass MDS cache integration) is active.
	 *
	 * @return bool
	 */
	public static function is_safe_mode(): bool {
		return ! empty( self::get()['safe_mode'] );
	}

	/**
	 * Whether MDS object-cache read-through should be used on this request.
	 *
	 * @return bool
	 */
	public static function is_object_cache_enabled(): bool {
		$policy = self::get();
		if ( ! empty( $policy['safe_mode'] ) ) {
			return false;
		}
		return ! empty( $policy['object_cache_enabled'] );
	}

	/**
	 * Returns effective public read-only REST API TTL in seconds (0 = disabled).
	 *
	 * @return int
	 */
	public static function public_api_ttl(): int {
		$policy = self::get();
		if ( ! empty( $policy['safe_mode'] ) || empty( $policy['public_api_cache_enabled'] ) ) {
			return 0;
		}
		return max( 0, min( 86400, (int) ( $policy['public_api_ttl'] ?? 0 ) ) );
	}

	/**
	 * Returns effective `stale-while-revalidate` window in seconds for public REST APIs.
	 *
	 * @return int
	 */
	public static function public_api_swr(): int {
		$policy = self::get();
		if ( ! empty( $policy['safe_mode'] ) || empty( $policy['public_api_cache_enabled'] ) ) {
			return 0;
		}
		return max( 0, min( 3600, (int) ( $policy['public_api_swr'] ?? 0 ) ) );
	}

	/**
	 * Whether LiteSpeed / OpenLiteSpeed `X-LiteSpeed-Tag` / `litespeed_tag_add` emission is active.
	 *
	 * @return bool
	 */
	public static function is_litespeed_tags_enabled(): bool {
		$policy = self::get();
		if ( ! empty( $policy['safe_mode'] ) ) {
			return false;
		}
		return ! empty( $policy['litespeed_tags_enabled'] );
	}

	/**
	 * Returns read-only environment diagnostics and automatic misconfiguration/conflict warnings.
	 *
	 * @param array<string, mixed>|null $overrides Optional overrides for deterministic unit testing.
	 * @return array{
	 *   persistent_object_cache: bool,
	 *   wp_cache_constant: bool,
	 *   safe_mode_source: string,
	 *   is_litespeed_server: bool,
	 *   detected_count: int,
	 *   warnings: array<int, string>,
	 *   last_purge: array<string, mixed>
	 * }
	 */
	public static function diagnostics( ?array $overrides = null ): array {
		$ov                  = is_array( $overrides ) ? $overrides : array();
		$ext_object_cache    = array_key_exists( 'persistent_object_cache', $ov )
			? (bool) $ov['persistent_object_cache']
			: ( function_exists( 'wp_using_ext_object_cache' ) && (bool) wp_using_ext_object_cache() );
		$wp_cache_const      = array_key_exists( 'wp_cache_constant', $ov )
			? (bool) $ov['wp_cache_constant']
			: ( defined( 'WP_CACHE' ) && WP_CACHE );
		$raw_srv_sw          = isset( $_SERVER['SERVER_SOFTWARE'] ) ? sanitize_text_field( wp_unslash( (string) $_SERVER['SERVER_SOFTWARE'] ) ) : '';
		$server_software     = (string) ( $ov['server_software'] ?? $raw_srv_sw );
		$is_litespeed_server = false !== stripos( $server_software, 'litespeed' ) || defined( 'LSCWP_V' );

		$detected      = array_key_exists( 'detected_slugs', $ov ) && is_array( $ov['detected_slugs'] )
			? $ov['detected_slugs']
			: array_keys( Cache::detected_adapters() );
		$warnings      = array();
		$has_w3tc      = in_array( 'w3tc', $detected, true );
		$has_litespeed = in_array( 'litespeed', $detected, true );
		$w3tc_disk_db  = array_key_exists( 'w3tc_disk_db', $ov ) ? (bool) $ov['w3tc_disk_db'] : false;
		$w3tc_disk_obj = array_key_exists( 'w3tc_disk_obj', $ov ) ? (bool) $ov['w3tc_disk_obj'] : false;
		$w3tc_pg_on    = array_key_exists( 'w3tc_pg_enabled', $ov ) ? (bool) $ov['w3tc_pg_enabled'] : null;

		if ( $has_w3tc && null === $w3tc_pg_on && class_exists( '\\W3TC\\Dispatcher' ) ) {
			try {
				$cfg = \W3TC\Dispatcher::config();
				if ( is_object( $cfg ) && method_exists( $cfg, 'get_boolean' ) && method_exists( $cfg, 'get_string' ) ) {
					$w3tc_pg_on    = (bool) $cfg->get_boolean( 'pgcache.enabled' );
					$w3tc_disk_db  = (bool) $cfg->get_boolean( 'dbcache.enabled' ) && 'file' === (string) $cfg->get_string( 'dbcache.engine' );
					$w3tc_disk_obj = (bool) $cfg->get_boolean( 'objectcache.enabled' ) && 'file' === (string) $cfg->get_string( 'objectcache.engine' );
				}
			} catch ( \Throwable $e ) {
				// Non-fatal diagnostic probe.
				unset( $e );
			}
		}

		if ( $has_w3tc && $has_litespeed ) {
			$warnings[] = __( 'Both W3 Total Cache and LiteSpeed Cache are active. On OpenLiteSpeed / LiteSpeed hosts, disable W3TC Page Cache so LiteSpeed Cache handles full-page caching natively without double-caching.', 'mds-release-manager' );
		}
		if ( $w3tc_disk_db ) {
			$warnings[] = __( 'W3 Total Cache Disk-based Database Cache is enabled. Disk DB caching is slower than MySQL and can cause lock contention — disable Database Cache and use Redis/Memcached Object Cache instead.', 'mds-release-manager' );
		}
		if ( $w3tc_disk_obj ) {
			$warnings[] = __( 'W3 Total Cache Disk-based Object Cache is enabled. Only enable Object Cache when backed by Redis or Memcached in RAM.', 'mds-release-manager' );
		}
		if ( $has_w3tc && false === $w3tc_pg_on ) {
			$warnings[] = __( 'W3 Total Cache is active, but Page Cache is currently disabled. Enable Page Cache (Disk: Enhanced) with logged-in users and /wp-json/mds* excluded for full-page caching.', 'mds-release-manager' );
		}

		$safe_source = 'off';
		$env_safe    = self::read_env_bool( 'MDS_CACHE_SAFE_MODE' );
		if ( true === $env_safe ) {
			$safe_source = 'wp-config / env';
		} elseif ( self::is_safe_mode() ) {
			$safe_source = 'admin';
		}

		$last_purge = function_exists( 'get_option' ) ? get_option( Cache::LAST_PURGE_OPTION, array() ) : array();

		return array(
			'persistent_object_cache' => $ext_object_cache,
			'wp_cache_constant'       => $wp_cache_const,
			'safe_mode_source'        => $safe_source,
			'is_litespeed_server'     => $is_litespeed_server,
			'detected_count'          => count( $detected ),
			'warnings'                => $warnings,
			'last_purge'              => is_array( $last_purge ) ? $last_purge : array(),
		);
	}

	/**
	 * Reads an optional boolean override from a PHP constant or environment variable.
	 *
	 * @param string $name Constant / env var name.
	 * @return bool|null
	 */
	private static function read_env_bool( string $name ): ?bool {
		if ( defined( $name ) ) {
			return (bool) constant( $name );
		}
		$val = getenv( $name );
		if ( false !== $val && '' !== $val ) {
			return in_array( strtolower( trim( (string) $val ) ), array( '1', 'true', 'yes', 'on' ), true );
		}
		return null;
	}

	/**
	 * Reads an optional integer override from a PHP constant or environment variable.
	 *
	 * @param string $name Constant / env var name.
	 * @return int|null
	 */
	private static function read_env_int( string $name ): ?int {
		if ( defined( $name ) && is_numeric( constant( $name ) ) ) {
			return (int) constant( $name );
		}
		$val = getenv( $name );
		if ( false !== $val && is_numeric( $val ) ) {
			return (int) $val;
		}
		return null;
	}
}
