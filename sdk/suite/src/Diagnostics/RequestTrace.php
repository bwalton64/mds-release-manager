<?php
/**
 * Request-bounded MDS function spy.
 *
 * Captures only explicitly requested, administrator-authorized MDS-owned call boundaries.
 * Events remain in PHP memory for the current REST request and are never persisted.
 *
 * @package   MDS\SuiteSdk
 * @copyright 2026 Musty Dungeon Studios (Walton International Business Group LLC)
 * @license   GPL-3.0-or-later
 */

declare(strict_types=1);

namespace MDS\SuiteSdk\Diagnostics;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( __NAMESPACE__ . '\RequestTrace', false ) ) {

	/**
	 * Bounded request trace recorder.
	 */
	final class RequestTrace {

		private const MAX_EVENTS = 100;
		private const HEADER_ID  = 'X-MDS-Diagnostics-Trace';

		/**
		 * Current-request event list.
		 *
		 * @var array<int, array<string, mixed>>
		 */
		private static array $events = array();

		/**
		 * Active span start times.
		 *
		 * @var array<string, float>
		 */
		private static array $starts = array();

		/**
		 * Whether REST response hooks are registered.
		 *
		 * @var bool
		 */
		private static bool $hooked = false;

		/**
		 * Register the request response injector.
		 *
		 * @return void
		 */
		public static function register_hooks(): void {
			if ( self::$hooked ) {
				return;
			}
			self::$hooked = true;
			add_filter( 'rest_post_dispatch', array( self::class, 'attach_to_response' ), 999, 3 );
		}

		/**
		 * Determine whether the current REST request explicitly requested tracing.
		 *
		 * @return bool
		 */
		public static function is_active(): bool {
			$server = isset( $_SERVER['HTTP_X_MDS_DIAGNOSTICS_TRACE'] )
				? sanitize_text_field( wp_unslash( (string) $_SERVER['HTTP_X_MDS_DIAGNOSTICS_TRACE'] ) )
				: '';

			return '' !== sanitize_key( $server )
				&& current_user_can( 'manage_options' )
				&& DiagnosticsEngine::is_debug_enabled();
		}

		/**
		 * Begin an MDS call span.
		 *
		 * @param string               $name Call or boundary name.
		 * @param array<string, mixed> $args Safe argument summary.
		 * @return string Span ID, or empty when tracing is inactive.
		 */
		public static function begin( string $name, array $args = array() ): string {
			if ( ! self::is_active() ) {
				return '';
			}
			$span_id                  = wp_generate_uuid4();
			self::$starts[ $span_id ] = microtime( true );
			self::record_event(
				'begin',
				$name,
				$span_id,
				$args
			);
			return $span_id;
		}

		/**
		 * Finish an MDS call span.
		 *
		 * @param string               $span_id Span returned by `begin()`.
		 * @param string               $name Boundary name.
		 * @param array<string, mixed> $result Safe result summary.
		 * @param string               $outcome Outcome label.
		 * @return void
		 */
		public static function finish( string $span_id, string $name, array $result = array(), string $outcome = 'success' ): void {
			if ( '' === $span_id || ! isset( self::$starts[ $span_id ] ) ) {
				return;
			}
			$duration = ( microtime( true ) - self::$starts[ $span_id ] ) * 1000;
			unset( self::$starts[ $span_id ] );
			self::record_event(
				'finish',
				$name,
				$span_id,
				$result,
				array(
					'outcome'     => sanitize_key( $outcome ),
					'duration_ms' => round( $duration, 3 ),
				)
			);
		}

		/**
		 * Record an immediate point event.
		 *
		 * @param string               $name Event name.
		 * @param array<string, mixed> $detail Safe event detail.
		 * @return void
		 */
		public static function record( string $name, array $detail = array() ): void {
			if ( self::is_active() ) {
				self::record_event( 'event', $name, wp_generate_uuid4(), $detail );
			}
		}

		/**
		 * Attach captured server events to the current traced REST response.
		 *
		 * @param \WP_REST_Response|\WP_Error|mixed $result REST result.
		 * @param \WP_REST_Server                   $server REST server.
		 * @param \WP_REST_Request                  $request REST request.
		 * @return mixed
		 */
		public static function attach_to_response( $result, $server, $request ) {
			unset( $server );
			if ( ! self::is_active() || empty( self::$events ) || ! is_object( $result ) || ! method_exists( $result, 'get_data' ) || ! method_exists( $result, 'set_data' ) ) {
				return $result;
			}
			$data = $result->get_data();
			if ( ! is_array( $data ) ) {
				return $result;
			}

			$data['_mds_diagnostics_trace'] = array(
				'trace_id' => sanitize_text_field( (string) $request->get_header( self::HEADER_ID ) ),
				'events'   => self::$events,
			);
			$result->set_data( $data );
			return $result;
		}

		/**
		 * Add one bounded and redacted event.
		 *
		 * @param string               $phase Event phase.
		 * @param string               $name Event name.
		 * @param string               $span_id Span identifier.
		 * @param array<string, mixed> $detail Event detail.
		 * @param array<string, mixed> $extra Extra timing metadata.
		 * @return void
		 */
		private static function record_event( string $phase, string $name, string $span_id, array $detail, array $extra = array() ): void {
			if ( count( self::$events ) >= self::MAX_EVENTS ) {
				return;
			}
			$clean = DiagnosticsEngine::redact( $detail );
			$json  = wp_json_encode( $clean, JSON_INVALID_UTF8_SUBSTITUTE );
			$json  = is_string( $json ) ? $json : '[]';
			if ( strlen( $json ) > 4096 ) {
				$clean = array(
					'summary' => __( 'Argument summary truncated.', 'mds-backstage' ),
					'bytes'   => strlen( $json ),
				);
			}

			self::$events[] = array_merge(
				array(
					'phase'     => sanitize_key( $phase ),
					'name'      => sanitize_text_field( $name ),
					'span_id'   => $span_id,
					'detail'    => $clean,
					'timestamp' => microtime( true ),
				),
				$extra
			);
		}
	}
}
