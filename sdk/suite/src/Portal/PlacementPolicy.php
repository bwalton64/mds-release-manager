<?php
/**
 * Audience-aware placement policy for portal contributions.
 *
 * @package MDS\SuiteSdk
 */

declare(strict_types=1);

namespace MDS\SuiteSdk\Portal;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Resolves the principal portal where a contribution belongs.
 */
final class PlacementPolicy {

	/**
	 * Resolve the primary destination for a normalized contribution.
	 *
	 * @param array<string, mixed> $contribution Normalized contribution.
	 * @return string One of studio_home, control_center, vendor_plane, record_studio, help, or widget.
	 */
	public static function resolve( array $contribution ): string {
		$audience = (string) ( $contribution['audience'] ?? 'artist' );
		$scope    = (string) ( $contribution['scope'] ?? 'release' );
		$severity = (string) ( $contribution['severity'] ?? 'info' );

		if ( in_array( $audience, array( 'administrator', 'support' ), true ) ) {
			return 'control_center';
		}
		if ( 'vendor' === $audience || 'vendor' === $scope ) {
			return 'vendor_plane';
		}
		if ( in_array( $scope, array( 'artist', 'release' ), true ) && 'info' === $severity ) {
			return 'record_studio';
		}
		if ( in_array( $scope, array( 'roster', 'artist', 'release' ), true ) ) {
			return 'studio_home';
		}
		return 'help';
	}
}
