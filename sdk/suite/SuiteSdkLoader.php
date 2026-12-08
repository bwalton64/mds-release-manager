<?php
/**
 * MDS Suite SDK — Highest-Version-Wins Shared Loader (`sdk/suite/`).
 *
 * Every MDS plugin bundles `sdk/suite/` (or loads it directly from `packages/mds-suite-sdk/` in Dev).
 * At runtime, `SuiteSdkLoader` tracks every registered copy and autoloads `MDS\SuiteSdk\*` classes
 * strictly from the single highest SemVer copy installed on the site.
 *
 * @package   MDS\SuiteSdk
 * @copyright 2026 Musty Dungeon Studios (Walton International Business Group LLC)
 * @license   GPL-3.0-or-later
 * @since     1.0.0
 */

declare(strict_types=1);

namespace MDS\SuiteSdk;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( __NAMESPACE__ . '\SuiteSdkLoader', false ) ) {

	/**
	 * Highest-version-wins PSR-4 loader for `MDS\SuiteSdk\*`.
	 *
	 * @since 1.0.0
	 */
	final class SuiteSdkLoader {

		public const VERSION = '1.3.0';

		/**
		 * Highest registered SemVer string.
		 *
		 * @var string
		 */
		private static string $best_version = '';

		/**
		 * Absolute path (trailing slash) to the `src/` directory of the highest copy.
		 *
		 * @var string
		 */
		private static string $best_src_path = '';

		/**
		 * Whether the SPL autoloader has been registered.
		 *
		 * @var bool
		 */
		private static bool $autoloader_registered = false;

		/**
		 * Register a bundled copy of `mds-suite-sdk`. Keeps the highest SemVer path.
		 *
		 * @param string $version  SemVer string of this copy (e.g. `1.0.0`).
		 * @param string $base_dir Absolute path to the SDK root directory containing `src/`.
		 * @return void
		 */
		public static function register( string $version, string $base_dir ): void {
			$src_dir = rtrim( str_replace( '\\', '/', $base_dir ), '/' ) . '/src/';
			if ( '' === self::$best_version || version_compare( $version, self::$best_version, '>' ) ) {
				self::$best_version  = $version;
				self::$best_src_path = $src_dir;
			}

			if ( ! self::$autoloader_registered ) {
				self::$autoloader_registered = true;
				spl_autoload_register( array( self::class, 'autoload' ) );
			}
		}

		/**
		 * Returns the active winning SDK version.
		 *
		 * @return string
		 */
		public static function active_version(): string {
			return self::$best_version;
		}

		/**
		 * PSR-4 autoloader resolving `MDS\SuiteSdk\*` from the winning SDK path.
		 *
		 * @param string $class_name Fully-qualified class name.
		 * @return void
		 */
		public static function autoload( string $class_name ): void {
			$prefix = 'MDS\\SuiteSdk\\';
			$length = strlen( $prefix );
			if ( 0 !== strncmp( $class_name, $prefix, $length ) ) {
				return;
			}

			if ( '' === self::$best_src_path ) {
				return;
			}

			$relative = substr( $class_name, $length );
			$file     = self::$best_src_path . str_replace( '\\', '/', $relative ) . '.php';
			if ( file_exists( $file ) ) {
				require_once $file;
			}
		}
	}
}
