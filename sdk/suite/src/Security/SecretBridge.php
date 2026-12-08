<?php
/**
 * Unified Secret & Encryption Bridge (`MDS\SuiteSdk\Security\SecretBridge`).
 *
 * Consolidates `getenv()` / `wp-config.php` constant overrides, Core Hub `SecretVault`
 * envelope encryption, and legacy libsodium/AES-256-GCM payload encryption across all
 * MDS companion plugins.
 *
 * @package   MDS\SuiteSdk
 * @copyright 2026 Musty Dungeon Studios (Walton International Business Group LLC)
 * @license   GPL-3.0-or-later
 * @since     1.0.0
 */

declare(strict_types=1);

namespace MDS\SuiteSdk\Security;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Shared secret resolution and authenticated encryption helper.
 *
 * @since 1.0.0
 */
final class SecretBridge {

	/**
	 * Resolve a secret from environment variable or `wp-config.php` constant first.
	 *
	 * @param string $constant_name Constant/env name (e.g. `MDS_PR_META_ACCESS_TOKEN`).
	 * @return string Empty string when not defined.
	 */
	public static function from_env_or_constant( string $constant_name ): string {
		$clean = preg_replace( '/[^A-Z0-9_]/', '', strtoupper( $constant_name ) ) ?? '';
		if ( '' === $clean ) {
			return '';
		}

		$env = getenv( $clean );
		if ( is_string( $env ) && '' !== trim( $env ) ) {
			return trim( $env );
		}

		if ( defined( $clean ) ) {
			$val = constant( $clean );
			return is_scalar( $val ) ? trim( (string) $val ) : '';
		}

		return '';
	}

	/**
	 * Retrieve a secret from Core's Hub `SecretVault` when available.
	 *
	 * @param string               $namespace Vault namespace (e.g. `promote_meta`).
	 * @param string               $field     Field key.
	 * @param array<string, mixed> $options   Optional `SecretVault::get()` options.
	 * @return string
	 */
	public static function get_vault_secret( string $namespace, string $field, array $options = array() ): string {
		if ( class_exists( \MDS\ReleaseManager\Core\Security\SecretVault::class ) ) {
			return trim(
				(string) \MDS\ReleaseManager\Core\Security\SecretVault::get(
					sanitize_key( $namespace ),
					sanitize_key( $field ),
					$options
				)
			);
		}
		return '';
	}

	/**
	 * Persist a secret into Core's Hub `SecretVault` when available.
	 *
	 * @param string $namespace Vault namespace.
	 * @param string $field     Field key.
	 * @param string $value     Plaintext secret value.
	 * @return bool True if stored via Core SecretVault.
	 */
	public static function set_vault_secret( string $namespace, string $field, string $value ): bool {
		if (
			class_exists( \MDS\ReleaseManager\Core\Security\SecretVault::class )
			&& method_exists( \MDS\ReleaseManager\Core\Security\SecretVault::class, 'set' )
		) {
			return (bool) \MDS\ReleaseManager\Core\Security\SecretVault::set(
				sanitize_key( $namespace ),
				sanitize_key( $field ),
				trim( $value )
			);
		}
		return false;
	}

	/**
	 * Encrypt an arbitrary plaintext payload using XChaCha20-Poly1305 (libsodium) or OpenSSL AES-256-GCM.
	 *
	 * @param string $plaintext Plaintext string or JSON.
	 * @param string $key       32-byte binary key.
	 * @param string $aad       Optional Hub SecretVault AAD context; when non-empty and SecretVault is active, uses `encrypt_envelope()`.
	 * @return string Version-prefixed ciphertext or empty string on failure.
	 */
	public static function encrypt_payload( string $plaintext, string $key, string $aad = '' ): string {
		if ( '' === $plaintext ) {
			return '';
		}

		if ( '' !== $aad && class_exists( \MDS\ReleaseManager\Core\Security\SecretVault::class ) ) {
			return \MDS\ReleaseManager\Core\Security\SecretVault::encrypt_envelope( $plaintext, $aad );
		}

		if ( function_exists( 'sodium_crypto_aead_xchacha20poly1305_ietf_encrypt' ) ) {
			$nonce  = random_bytes( SODIUM_CRYPTO_AEAD_XCHACHA20POLY1305_IETF_NPUBBYTES );
			$cipher = sodium_crypto_aead_xchacha20poly1305_ietf_encrypt( $plaintext, '', $nonce, $key );
			return 'v1s:' . base64_encode( $nonce . $cipher ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode
		}

		if ( function_exists( 'openssl_encrypt' ) ) {
			$iv     = random_bytes( 12 );
			$tag    = '';
			$cipher = openssl_encrypt( $plaintext, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag );
			if ( is_string( $cipher ) ) {
				return 'v1o:' . base64_encode( $iv . $tag . $cipher ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode
			}
		}

		return '';
	}

	/**
	 * Decrypt a payload produced by `encrypt_payload()` (or legacy `mds_v2:` / `mds_sodium_v1:` / `mds_openssl_v1:` formats).
	 *
	 * @param string $encoded Encoded ciphertext.
	 * @param string $key     32-byte binary key.
	 * @param string $aad     Optional Hub SecretVault AAD context.
	 * @return string Plaintext or empty string on failure.
	 */
	public static function decrypt_payload( string $encoded, string $key, string $aad = '' ): string {
		if ( '' === $encoded ) {
			return '';
		}

		if ( str_starts_with( $encoded, 'mds_v2:' ) && '' !== $aad && class_exists( \MDS\ReleaseManager\Core\Security\SecretVault::class ) ) {
			$opened = \MDS\ReleaseManager\Core\Security\SecretVault::decrypt_envelope( $encoded, $aad );
			return null !== $opened ? (string) ( $opened['plaintext'] ?? '' ) : '';
		}

		if ( str_starts_with( $encoded, 'v1s:' ) && function_exists( 'sodium_crypto_aead_xchacha20poly1305_ietf_decrypt' ) ) {
			$bin = base64_decode( substr( $encoded, 4 ), true ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode
			if ( ! is_string( $bin ) || strlen( $bin ) <= SODIUM_CRYPTO_AEAD_XCHACHA20POLY1305_IETF_NPUBBYTES ) {
				return '';
			}
			$nonce  = substr( $bin, 0, SODIUM_CRYPTO_AEAD_XCHACHA20POLY1305_IETF_NPUBBYTES );
			$cipher = substr( $bin, SODIUM_CRYPTO_AEAD_XCHACHA20POLY1305_IETF_NPUBBYTES );
			$plain  = sodium_crypto_aead_xchacha20poly1305_ietf_decrypt( $cipher, '', $nonce, $key );
			return is_string( $plain ) ? $plain : '';
		}

		if ( str_starts_with( $encoded, 'v1o:' ) && function_exists( 'openssl_decrypt' ) ) {
			return self::decrypt_openssl_gcm( substr( $encoded, 4 ), $key );
		}

		if ( str_starts_with( $encoded, 'mds_sodium_v1:' ) && function_exists( 'sodium_crypto_secretbox_open' ) ) {
			$raw = base64_decode( substr( $encoded, 14 ), true ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode
			if ( ! is_string( $raw ) || strlen( $raw ) <= SODIUM_CRYPTO_SECRETBOX_NONCEBYTES ) {
				return '';
			}
			$nonce  = substr( $raw, 0, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES );
			$cipher = substr( $raw, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES );
			$plain  = sodium_crypto_secretbox_open( $cipher, $nonce, $key );
			return is_string( $plain ) ? $plain : '';
		}

		if ( str_starts_with( $encoded, 'mds_openssl_v1:' ) && function_exists( 'openssl_decrypt' ) ) {
			return self::decrypt_openssl_gcm( substr( $encoded, 15 ), $key );
		}

		return '';
	}

	/**
	 * Derives a deterministic 32-byte key from WordPress auth salts + optional domain salt.
	 *
	 * @param string $domain_salt Optional domain prefix (e.g. `mds_commerce_vault|`).
	 * @return string 32-byte binary key.
	 */
	public static function derive_key( string $domain_salt = '' ): string {
		$wp_auth = defined( 'AUTH_KEY' ) ? (string) AUTH_KEY : '';
		$wp_sec  = defined( 'SECURE_AUTH_KEY' ) ? (string) SECURE_AUTH_KEY : '';
		$wp_log  = defined( 'LOGGED_IN_SALT' ) ? (string) LOGGED_IN_SALT : '';

		if ( '' !== $domain_salt ) {
			$salt = function_exists( 'wp_salt' ) ? wp_salt( 'auth' ) : ( '' !== $wp_auth ? $wp_auth : self::get_or_create_site_salt() );
			return hash( 'sha256', $domain_salt . $salt, true );
		}

		$material = $wp_auth . $wp_sec . $wp_log;
		if ( '' === $material ) {
			$material = self::get_or_create_site_salt();
		}

		return hash( 'sha256', $material, true );
	}

	/**
	 * Generates and persists a cryptographically random per-site fallback salt when WP salts are undefined.
	 *
	 * @return string
	 */
	private static function get_or_create_site_salt(): string {
		static $ephemeral = '';
		if ( function_exists( 'get_option' ) && function_exists( 'update_option' ) ) {
			$stored = (string) get_option( 'mds_suite_ephemeral_salt', '' );
			if ( strlen( $stored ) >= 32 ) {
				return $stored;
			}
			$stored = bin2hex( random_bytes( 32 ) );
			update_option( 'mds_suite_ephemeral_salt', $stored, false );
			return $stored;
		}
		if ( '' === $ephemeral ) {
			$ephemeral = bin2hex( random_bytes( 32 ) );
		}
		return $ephemeral;
	}

	/**
	 * Decrypts base64-encoded IV (12) + Tag (16) + AES-256-GCM ciphertext.
	 *
	 * @param string $base64_payload Base64 ciphertext payload.
	 * @param string $key            32-byte binary key.
	 * @return string
	 */
	private static function decrypt_openssl_gcm( string $base64_payload, string $key ): string {
		$bin = base64_decode( $base64_payload, true ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode
		if ( ! is_string( $bin ) || strlen( $bin ) <= 28 ) {
			return '';
		}
		$iv     = substr( $bin, 0, 12 );
		$tag    = substr( $bin, 12, 16 );
		$cipher = substr( $bin, 28 );
		$plain  = openssl_decrypt( $cipher, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag );
		return is_string( $plain ) ? $plain : '';
	}
}
