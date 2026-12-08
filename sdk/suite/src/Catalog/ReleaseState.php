<?php
/**
 * Canonical business release state.
 *
 * @package MDS\SuiteSdk
 */

declare(strict_types=1);

namespace MDS\SuiteSdk\Catalog;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Resolves release state independently from WordPress post visibility.
 */
final class ReleaseState {

	public const PREPARATION = 'preparation';
	public const RELEASED    = 'released';
	public const UPCOMING    = 'upcoming';

	/**
	 * Determine whether a normalized UPC exists.
	 *
	 * @param mixed $upc Candidate UPC/EAN.
	 * @return bool True when the release has a normalized UPC.
	 */
	public static function is_released( $upc ): bool {
		return '' !== UpcNormalizer::normalize( $upc );
	}

	/**
	 * Resolve the business state of a release.
	 *
	 * A future release date is a presentation qualifier for a released item;
	 * it never overrides UPC presence as the release-state authority.
	 *
	 * @param mixed           $upc       Candidate UPC/EAN.
	 * @param string|int|null $release_date Release date in a parseable form.
	 * @param int|null        $now        Current Unix timestamp for deterministic tests.
	 * @return string One of the class state constants.
	 */
	public static function resolve( $upc, $release_date = null, ?int $now = null ): string {
		if ( ! self::is_released( $upc ) ) {
			return self::PREPARATION;
		}

		$timestamp = 0;
		if ( is_int( $release_date ) ) {
			$timestamp = $release_date;
		} elseif ( is_string( $release_date ) && '' !== trim( $release_date ) ) {
			$timestamp = (int) strtotime( $release_date );
		}

		$now = null === $now ? time() : $now;
		return $timestamp > $now ? self::UPCOMING : self::RELEASED;
	}
}
