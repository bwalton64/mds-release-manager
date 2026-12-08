<?php
/**
 * Versioned portal contribution normalizer.
 *
 * @package MDS\SuiteSdk
 */

declare(strict_types=1);

namespace MDS\SuiteSdk\Portal;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Normalizes action, health, and deadline contributions from suite extensions.
 */
final class Contribution {

	public const SCHEMA_VERSION = 1;

	public const AUDIENCES  = array( 'artist', 'manager', 'administrator', 'vendor', 'support' );
	public const SCOPES     = array( 'roster', 'artist', 'release', 'site', 'network', 'vendor' );
	public const SEVERITIES = array( 'info', 'attention', 'warning', 'critical' );

	/**
	 * Normalize a contribution while preserving unknown extension fields.
	 *
	 * @param array<string, mixed> $input Raw contribution.
	 * @return array<string, mixed>|null Normalized contribution, or null when invalid.
	 */
	public static function normalize( array $input ): ?array {
		$id    = sanitize_key( str_replace( ' ', '-', (string) ( $input['id'] ?? '' ) ) );
		$title = trim( (string) ( $input['title'] ?? '' ) );
		if ( '' === $id || '' === $title ) {
			return null;
		}

		$audience = sanitize_key( (string) ( $input['audience'] ?? 'artist' ) );
		$scope    = sanitize_key( (string) ( $input['scope'] ?? 'release' ) );
		$severity = sanitize_key( (string) ( $input['severity'] ?? 'info' ) );
		if ( ! in_array( $audience, self::AUDIENCES, true ) ) {
			$audience = 'artist';
		}
		if ( ! in_array( $scope, self::SCOPES, true ) ) {
			$scope = 'release';
		}
		if ( ! in_array( $severity, self::SEVERITIES, true ) ) {
			$severity = 'info';
		}

		$action    = self::normalize_action( $input['primary_action'] ?? null );
		$secondary = array();
		if ( isset( $input['secondary_actions'] ) && is_array( $input['secondary_actions'] ) ) {
			foreach ( $input['secondary_actions'] as $candidate ) {
				$normalized = is_array( $candidate ) ? self::normalize_action( $candidate ) : null;
				if ( null !== $normalized ) {
					$secondary[] = $normalized;
				}
			}
		}

		return array_merge(
			$input,
			array(
				'schema_version'    => self::SCHEMA_VERSION,
				'id'                => $id,
				'audience'          => $audience,
				'scope'             => $scope,
				'severity'          => $severity,
				'title'             => sanitize_text_field( $title ),
				'description'       => sanitize_text_field( (string) ( $input['description'] ?? '' ) ),
				'entity_type'       => sanitize_key( (string) ( $input['entity_type'] ?? '' ) ),
				'entity_id'         => absint( $input['entity_id'] ?? 0 ),
				'due_at'            => self::normalize_timestamp( $input['due_at'] ?? null ),
				'is_healthy'        => ! empty( $input['is_healthy'] ),
				'primary_action'    => $action,
				'secondary_actions' => $secondary,
				'expires_at'        => self::normalize_timestamp( $input['expires_at'] ?? null ),
			)
		);
	}

	/**
	 * Normalize an action destination.
	 *
	 * @param mixed $input Candidate action.
	 * @return array<string, mixed>|null Normalized action.
	 */
	private static function normalize_action( $input ): ?array {
		if ( ! is_array( $input ) ) {
			return null;
		}

		$label     = sanitize_text_field( (string) ( $input['label'] ?? '' ) );
		$url       = esc_url_raw( (string) ( $input['url'] ?? '' ) );
		$event     = sanitize_key( (string) ( $input['event'] ?? '' ) );
		$placement = sanitize_key( (string) ( $input['placement'] ?? 'page' ) );
		$placement = in_array( $placement, array( 'page', 'drawer', 'modal' ), true ) ? $placement : 'page';

		if ( '' === $label || ( '' === $url && '' === $event ) ) {
			return null;
		}

		return array(
			'label'     => $label,
			'url'       => $url,
			'event'     => $event,
			'placement' => $placement,
		);
	}

	/**
	 * Normalize a Unix timestamp or date value.
	 *
	 * @param mixed $value Date or timestamp.
	 * @return int Unix timestamp, or zero.
	 */
	private static function normalize_timestamp( $value ): int {
		if ( is_int( $value ) || is_float( $value ) ) {
			return max( 0, (int) $value );
		}
		if ( is_string( $value ) && '' !== trim( $value ) ) {
			return max( 0, (int) strtotime( $value ) );
		}
		return 0;
	}
}
