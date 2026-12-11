<?php
/**
 * Canonical V2 HMAC-SHA256 Signing & Replay-Protected Verification (`MDS\SuiteSdk\Security\HmacV2`).
 *
 * Signs: `METHOD + "\n" + ROUTE + "\n" + TIMESTAMP + "\n" + NONCE + "\n" + SHA256(BODY)`
 * Headers: `X-MDS-Timestamp`, `X-MDS-Nonce`, `X-MDS-Sig-Version: 2`, `X-MDS-Signature`.
 *
 * Prevents method/route cross-endpoint replay, empty-body GET replays, and duplicate nonce replays
 * within the 300-second clock-skew window.
 *
 * @package   MDS\SuiteSdk
 * @copyright 2026 Musty Dungeon Studios (Walton International Business Group LLC)
 * @license   GPL-3.0-or-later
 * @since     1.3.0
 */

declare(strict_types=1);

namespace MDS\SuiteSdk\Security;

use MDS\SuiteSdk\Diagnostics\DebugFlags;
use MDS\SuiteSdk\Diagnostics\MdsLogger;
use WP_Error;
use WP_REST_Request;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( __NAMESPACE__ . '\HmacV2', false ) ) {

	/**
	 * Canonical V2 HMAC signer and replay-safe verifier.
	 *
	 * @since 1.3.0
	 */
	final class HmacV2 {

		public const VERSION           = '2';
		public const DEFAULT_WINDOW    = 300;
		private const NONCE_KEY_PREFIX = 'mds_hmac_v2_n_';

		/**
		 * Normalize a REST route or URL path to its canonical `/namespace/path` form.
		 *
		 * @param string $route_or_path REST route (e.g. `/mds-system-manager/spoke/v1/system/health`) or full `/wp-json/...` path.
		 * @return string
		 */
		public static function normalize_route( string $route_or_path ): string {
			$path = (string) wp_parse_url( $route_or_path, PHP_URL_PATH );
			if ( '' === $path ) {
				$path = $route_or_path;
			}
			$pos = strpos( $path, '/wp-json/' );
			if ( false !== $pos ) {
				$path = substr( $path, $pos + 8 ); // Keep leading slash.
			}
			return '/' . ltrim( rtrim( $path, '/' ), '/' );
		}

		/**
		 * Build the canonical V2 signing payload string.
		 *
		 * @param string $method    HTTP method (`GET`, `POST`, etc.).
		 * @param string $route     Canonical REST route.
		 * @param string $timestamp Unix timestamp string.
		 * @param string $nonce     Single-use random hex nonce.
		 * @param string $raw_body  Raw HTTP body string.
		 * @return string
		 */
		public static function canonical_string( string $method, string $route, string $timestamp, string $nonce, string $raw_body ): string {
			return strtoupper( trim( $method ) ) . "\n"
				. self::normalize_route( $route ) . "\n"
				. trim( $timestamp ) . "\n"
				. trim( $nonce ) . "\n"
				. hash( 'sha256', $raw_body );
		}

		/**
		 * Build signed V2 HMAC headers for an outbound request.
		 *
		 * @param string $secret   Shared HMAC secret.
		 * @param string $method   HTTP method.
		 * @param string $route    Target REST route or `/wp-json/...` path.
		 * @param string $raw_body Raw HTTP body string.
		 * @return array<string, string>
		 */
		public static function sign_headers( string $secret, string $method, string $route, string $raw_body = '' ): array {
			$ts    = (string) time();
			$nonce = bin2hex( random_bytes( 16 ) );
			$canon = self::canonical_string( $method, $route, $ts, $nonce, $raw_body );
			$sig   = '' !== $secret ? hash_hmac( 'sha256', $canon, $secret ) : '';

			return array(
				'X-MDS-Timestamp'   => $ts,
				'X-MDS-Nonce'       => $nonce,
				'X-MDS-Sig-Version' => self::VERSION,
				'X-MDS-Signature'   => $sig,
			);
		}

		/**
		 * Verify an incoming `WP_REST_Request` signed with V2 canonical HMAC + replay nonce cache.
		 *
		 * @param WP_REST_Request $request Incoming REST request.
		 * @param string          $secret  Shared HMAC secret.
		 * @param int             $window  Allowed clock skew window in seconds (default 300).
		 * @param string          $scope   DebugFlags scope (`'backstage'` or `'gateway'`).
		 * @return true|WP_Error
		 */
		public static function verify_request( WP_REST_Request $request, string $secret, int $window = self::DEFAULT_WINDOW, string $scope = 'backstage' ) {
			if ( '' === $secret ) {
				return new WP_Error( 'mds_hmac_no_secret', __( 'HMAC secret is not configured.', 'mds-backstage' ), array( 'status' => 401 ) );
			}

			$ts    = (int) $request->get_header( 'X-MDS-Timestamp' );
			$nonce = trim( (string) $request->get_header( 'X-MDS-Nonce' ) );
			$sig   = trim( (string) $request->get_header( 'X-MDS-Signature' ) );

			if ( $ts <= 0 || '' === $sig || abs( time() - $ts ) > $window ) {
				return new WP_Error( 'mds_hmac_bad_timestamp', __( 'Missing or expired request timestamp.', 'mds-backstage' ), array( 'status' => 401 ) );
			}

			if ( '' === $nonce || strlen( $nonce ) < 16 || strlen( $nonce ) > 128 ) {
				return new WP_Error( 'mds_hmac_bad_nonce', __( 'Missing or invalid request nonce.', 'mds-backstage' ), array( 'status' => 401 ) );
			}

			$nonce_key = self::NONCE_KEY_PREFIX . hash( 'sha256', $nonce );
			if ( false !== get_transient( $nonce_key ) ) {
				return new WP_Error( 'mds_hmac_replayed', __( 'Replayed request nonce rejected.', 'mds-backstage' ), array( 'status' => 401 ) );
			}

			$method   = (string) $request->get_method();
			$route    = self::normalize_route( (string) $request->get_route() );
			$raw_body = (string) $request->get_body();
			$canon    = self::canonical_string( $method, $route, (string) $ts, $nonce, $raw_body );
			$expected = hash_hmac( 'sha256', $canon, $secret );

			if ( ! hash_equals( $expected, $sig ) ) {
				if ( class_exists( DebugFlags::class ) && DebugFlags::is_enabled( 'hmac_verbose_trace', $scope ) ) {
					MdsLogger::warning(
						$scope,
						'HMAC V2 signature mismatch.',
						array(
							'method'     => $method,
							'route'      => $route,
							'ts'         => $ts,
							'canon_hash' => hash( 'sha256', $canon ),
						)
					);
				}
				return new WP_Error( 'mds_hmac_bad_signature', __( 'Invalid V2 HMAC signature.', 'mds-backstage' ), array( 'status' => 403 ) );
			}

			set_transient( $nonce_key, 1, $window + 30 );
			return true;
		}
	}
}
