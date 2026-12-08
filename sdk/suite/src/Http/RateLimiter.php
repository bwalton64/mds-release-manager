<?php
/**
 * Unified per-provider rate limiter, pacing, and HTTP 429/503 cooldown engine.
 *
 * Replaces duplicated `RateLimiter.php` classes across `mds-backstage`, `mds-commerce`,
 * and `mds-promote` with a single namespaced implementation.
 *
 * @package   MDS\SuiteSdk
 * @copyright 2026 Musty Dungeon Studios (Walton International Business Group LLC)
 * @license   GPL-3.0-or-later
 * @since     1.0.0
 */

declare(strict_types=1);

namespace MDS\SuiteSdk\Http;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Shared cooldown, Retry-After inspection, sub-second pacing, and rolling window telemetry.
 *
 * @since 1.0.0
 */
final class RateLimiter {

	/**
	 * In-memory timestamp of the last request per provider for sub-second pacing.
	 *
	 * @var array<string, float>
	 */
	private static array $last_request_at = array();

	/**
	 * Records a transient cooldown window for a namespaced provider/store key.
	 *
	 * @param string $scope           Plugin scope prefix (e.g. `mds_pr_`, `mds_cm_`).
	 * @param string $key             Provider or store key.
	 * @param int    $retry_after_sec Cooldown duration in seconds (clamped 5–3600).
	 * @param string $reason          Optional diagnostic message.
	 * @param bool   $network_wide    Use site transient when true.
	 * @param string $action_hook     Optional WordPress action hook to fire on throttle.
	 * @return void
	 */
	public static function set_cooldown(
		string $scope,
		string $key,
		int $retry_after_sec = 60,
		string $reason = '',
		bool $network_wide = false,
		string $action_hook = ''
	): void {
		$ttl   = max( 5, min( 3600, $retry_after_sec ) );
		$t_key = self::transient_key( $scope, $key );
		$data  = array(
			'until'  => time() + $ttl,
			'reason' => function_exists( 'sanitize_text_field' ) ? sanitize_text_field( $reason ) : $reason,
		);

		if ( $network_wide && function_exists( 'set_site_transient' ) ) {
			set_site_transient( $t_key, $data, $ttl );
		} elseif ( function_exists( 'set_transient' ) ) {
			set_transient( $t_key, $data, $ttl );
		}

		if ( '' !== $action_hook && function_exists( 'do_action' ) ) {
			// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.DynamicHooknameFound -- Caller passes canonical prefixed hook name.
			do_action( $action_hook, $key, $ttl );
		}
	}

	/**
	 * Returns remaining cooldown seconds (0 if not cooling down).
	 *
	 * @param string $scope        Plugin scope prefix.
	 * @param string $key          Provider or store key.
	 * @param bool   $network_wide Use site transient when true.
	 * @return int
	 */
	public static function remaining_seconds( string $scope, string $key, bool $network_wide = false ): int {
		$t_key = self::transient_key( $scope, $key );
		$data  = $network_wide
			? ( function_exists( 'get_site_transient' ) ? get_site_transient( $t_key ) : false )
			: ( function_exists( 'get_transient' ) ? get_transient( $t_key ) : false );

		if ( is_numeric( $data ) ) {
			return max( 0, (int) $data - time() );
		}
		if ( ! is_array( $data ) || empty( $data['until'] ) ) {
			return 0;
		}
		return max( 0, (int) $data['until'] - time() );
	}

	/**
	 * Checks whether a provider/store key is currently throttled.
	 *
	 * @param string $scope        Plugin scope prefix.
	 * @param string $key          Provider or store key.
	 * @param bool   $network_wide Use site transient when true.
	 * @return bool
	 */
	public static function is_cooling_down( string $scope, string $key, bool $network_wide = false ): bool {
		return self::remaining_seconds( $scope, $key, $network_wide ) > 0;
	}

	/**
	 * Clears an active cooldown window.
	 *
	 * @param string $scope        Plugin scope prefix.
	 * @param string $key          Provider or store key.
	 * @param bool   $network_wide Use site transient when true.
	 * @return void
	 */
	public static function clear( string $scope, string $key, bool $network_wide = false ): void {
		$t_key = self::transient_key( $scope, $key );
		if ( $network_wide && function_exists( 'delete_site_transient' ) ) {
			delete_site_transient( $t_key );
		} elseif ( function_exists( 'delete_transient' ) ) {
			delete_transient( $t_key );
		}
	}

	/**
	 * Inspects a `wp_remote_*` response and records cooldown on HTTP 429 or 503.
	 *
	 * @param string               $scope        Plugin scope prefix.
	 * @param string               $provider     Provider slug.
	 * @param array<string, mixed> $response     WP HTTP response array.
	 * @param bool                 $network_wide Use site transient when true.
	 * @param string               $action_hook  Optional action hook name.
	 * @return bool True when rate-limited.
	 */
	public static function inspect_response(
		string $scope,
		string $provider,
		array $response,
		bool $network_wide = false,
		string $action_hook = ''
	): bool {
		$code = function_exists( 'wp_remote_retrieve_response_code' )
			? (int) wp_remote_retrieve_response_code( $response )
			: 0;
		if ( 429 !== $code && 503 !== $code ) {
			return false;
		}

		$retry_header = function_exists( 'wp_remote_retrieve_header' )
			? wp_remote_retrieve_header( $response, 'retry-after' )
			: '';
		$seconds      = is_numeric( $retry_header ) ? (int) $retry_header : 60;
		self::set_cooldown( $scope, $provider, $seconds, 'HTTP ' . $code, $network_wide, $action_hook );
		return true;
	}

	/**
	 * Enforces a minimum interval between consecutive requests to a provider (e.g. MusicBrainz 1 req/s).
	 *
	 * @param string $provider_slug    Provider slug.
	 * @param float  $min_interval_sec Minimum seconds between requests.
	 * @return void
	 */
	public static function pace( string $provider_slug, float $min_interval_sec ): void {
		if ( $min_interval_sec <= 0.0 ) {
			return;
		}
		$slug = function_exists( 'sanitize_key' ) ? sanitize_key( $provider_slug ) : strtolower( $provider_slug );
		$now  = microtime( true );
		$last = self::$last_request_at[ $slug ] ?? 0.0;

		if ( $last > 0.0 ) {
			$elapsed = $now - $last;
			if ( $elapsed < $min_interval_sec ) {
				$sleep_us = (int) round( ( $min_interval_sec - $elapsed ) * 1000000 );
				if ( $sleep_us > 0 && $sleep_us <= 2000000 ) {
					usleep( $sleep_us );
				}
			}
		}

		self::$last_request_at[ $slug ] = microtime( true );
	}

	/**
	 * Builds a bounded transient key for a scope + key pair.
	 *
	 * @param string $scope Scope prefix.
	 * @param string $key   Provider/store key.
	 * @return string
	 */
	private static function transient_key( string $scope, string $key ): string {
		return $scope . 'cd_' . md5( $key );
	}
}
