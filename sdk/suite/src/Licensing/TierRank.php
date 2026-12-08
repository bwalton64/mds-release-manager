<?php
/**
 * Canonical License Tier Rank & Comparison Utility for the MDS Unified Suite.
 *
 * Single source of truth for tier rank ordering across all MDS plugins so custom
 * tier slugs (such as `enterprise` or `pro-cat`) never silently fall back to `free`.
 *
 * @package   MDS\SuiteSdk
 * @copyright 2026 Musty Dungeon Studios (Walton International Business Group LLC)
 * @license   GPL-3.0-or-later
 * @since     1.1.0
 */

declare(strict_types=1);

namespace MDS\SuiteSdk\Licensing;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Canonical tier-rank resolution and comparison helpers.
 *
 * @since 1.1.0
 */
final class TierRank {

	/**
	 * Ordered canonical tier access levels.
	 *
	 * @var array<string, int>
	 */
	public const MAP = array(
		'none'       => 0,
		'free'       => 0,
		'pro'        => 1,
		'label'      => 2,
		'agency'     => 3,
		'enterprise' => 3,
	);

	/**
	 * Normalize a tier slug safely.
	 *
	 * @param string $slug Raw tier slug.
	 * @return string
	 */
	public static function normalize( string $slug ): string {
		$clean = strtolower( trim( $slug ) );
		return (string) preg_replace( '/[^a-z0-9_\-]/', '', $clean );
	}

	/**
	 * Return the numeric rank for a tier slug (unknown slugs return 0).
	 *
	 * @param string $slug Tier or access_level slug.
	 * @return int
	 */
	public static function rank( string $slug ): int {
		$key = self::normalize( $slug );
		return self::MAP[ $key ] ?? 0;
	}

	/**
	 * Check whether an active tier satisfies a required minimum tier.
	 *
	 * @param string $active_tier   Active tier or access_level slug.
	 * @param string $required_tier Required minimum tier slug.
	 * @return bool
	 */
	public static function satisfies( string $active_tier, string $required_tier ): bool {
		$req_rank = self::rank( $required_tier );
		if ( 0 === $req_rank && in_array( self::normalize( $required_tier ), array( '', 'none', 'free' ), true ) ) {
			return true;
		}
		return self::rank( $active_tier ) >= $req_rank;
	}

	/**
	 * Resolve the canonical effective tier from a status/lease payload (prefers `access_level` over `tier`).
	 *
	 * @param array<string, mixed> $status License status payload.
	 * @return string
	 */
	public static function resolve_from_status( array $status ): string {
		$active = ! empty( $status['active'] ) || ! empty( $status['activated'] ) || 'active' === (string) ( $status['status'] ?? '' );
		if ( ! $active ) {
			return 'free';
		}

		$access = self::normalize( (string) ( $status['access_level'] ?? '' ) );
		if ( '' !== $access && isset( self::MAP[ $access ] ) ) {
			return $access;
		}

		$tier = self::normalize( (string) ( $status['tier'] ?? 'free' ) );
		if ( isset( self::MAP[ $tier ] ) ) {
			return $tier;
		}

		return 'free';
	}
}
