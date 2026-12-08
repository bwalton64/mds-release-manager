<?php
/**
 * Canonical UPC/EAN normalization shared by the MDS suite.
 *
 * @package MDS\SuiteSdk
 */

declare(strict_types=1);

namespace MDS\SuiteSdk\Catalog;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Normalizes product identifiers without losing leading zeroes.
 */
final class UpcNormalizer {

	/**
	 * Return the digits in a UPC/EAN value.
	 *
	 * @param mixed $value Candidate UPC/EAN.
	 * @return string Normalized digits, or an empty string for unsupported values.
	 */
	public static function normalize( $value ): string {
		if ( ! is_scalar( $value ) ) {
			return '';
		}

		return (string) preg_replace( '/[^0-9]/', '', (string) $value );
	}
}
