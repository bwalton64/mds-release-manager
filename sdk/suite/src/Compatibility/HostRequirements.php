<?php
/**
 * Shared host dependency helpers for MDS client plugins.
 *
 * @package MDS\SuiteSdk
 */

declare(strict_types=1);

namespace MDS\SuiteSdk\Compatibility;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( __NAMESPACE__ . '\HostRequirements', false ) ) {

	/**
	 * Resolves active suite hosts and provides consistent client activation/runtime guards.
	 */
	final class HostRequirements {

		/**
		 * Normalize required host slugs.
		 *
		 * @param mixed $hosts Host slugs.
		 * @return array<int, string>
		 */
		public static function normalize( $hosts ): array {
			$hosts = is_array( $hosts ) ? $hosts : array( $hosts );
			$out   = array();
			foreach ( $hosts as $host ) {
				$slug = self::canonicalize( (string) $host );
				if ( '' !== $slug && ! in_array( $slug, $out, true ) ) {
					$out[] = $slug;
				}
			}
			return $out;
		}

		/**
		 * Return missing active hosts.
		 *
		 * @param mixed $hosts Host slugs.
		 * @return array<int, string>
		 */
		public static function missing( $hosts ): array {
			return array_values(
				array_filter(
					self::normalize( $hosts ),
					static fn( string $slug ): bool => ! self::is_active( $slug )
				)
			);
		}

		/**
		 * Determine whether one plugin slug is active on the current site or network.
		 *
		 * @param string $slug Plugin folder slug.
		 * @return bool
		 */
		public static function is_active( string $slug ): bool {
			$slug = self::canonicalize( $slug );
			if ( '' === $slug ) {
				return false;
			}
			if ( 'mds-system-manager' === $slug && class_exists( '\MDS\SystemManager\Plugin', false ) ) {
				return true;
			}
			if ( 'mds-release-studio' === $slug && class_exists( '\MDS\ReleaseStudio\Plugin', false ) ) {
				return true;
			}
			$file = self::plugin_file( $slug );
			if ( '' === $file ) {
				return false;
			}
			$active  = (array) get_option( 'active_plugins', array() );
			$network = is_multisite() ? (array) get_site_option( 'active_sitewide_plugins', array() ) : array();
			return in_array( $file, $active, true )
			|| isset( $network[ $file ] )
			|| ( function_exists( 'is_plugin_active' ) && is_plugin_active( $file ) )
			|| ( is_multisite() && function_exists( 'is_plugin_active_for_network' ) && is_plugin_active_for_network( $file ) );
		}

		/**
		 * Resolve the main plugin file for a slug.
		 *
		 * @param string $slug Plugin folder slug.
		 * @return string
		 */
		public static function plugin_file( string $slug ): string {
			$slug = self::canonicalize( $slug );
			if ( ! defined( 'WP_PLUGIN_DIR' ) ) {
				return '';
			}
			$entrypoints = array(
				$slug . '.php',
				'plugin.php',
			);
			foreach ( $entrypoints as $entrypoint ) {
				$file = trailingslashit( WP_PLUGIN_DIR ) . $slug . '/' . $entrypoint;
				if ( is_readable( $file ) ) {
					return $slug . '/' . $entrypoint;
				}
			}
			return '';
		}

		/**
		 * Fail an activation with one actionable dependency error.
		 *
		 * @param string             $client_file Client plugin basename or main file.
		 * @param string             $client_label Customer-facing client label.
		 * @param array<int, string> $required Required host slugs.
		 * @return void
		 */
		public static function activation_guard( string $client_file, string $client_label, array $required ): void {
			$missing = self::missing( $required );
			if ( array() === $missing ) {
				return;
			}
			if ( function_exists( 'deactivate_plugins' ) ) {
				deactivate_plugins( array( plugin_basename( $client_file ) ), true, is_multisite() );
			}
			$host_labels = array_map( array( self::class, 'label' ), $missing );
			wp_die(
				esc_html(
					sprintf(
						'%1$s requires %2$s. Install and activate the required host plugin(s), then activate %1$s again.',
						$client_label,
						implode( ', ', $host_labels )
					)
				),
				esc_html( sprintf( '%s dependency required', $client_label ) ),
				array( 'back_link' => true )
			);
		}

		/**
		 * Register a runtime notice and indicate whether the client may boot.
		 *
		 * @param string             $client_label Customer-facing client label.
		 * @param array<int, string> $required Required host slugs.
		 * @return bool
		 */
		public static function runtime_guard( string $client_label, array $required ): bool {
			$missing = self::missing( $required );
			if ( array() === $missing ) {
				return true;
			}
			$notice = static function () use ( $client_label, $missing ): void {
				$hosts = array_map( array( self::class, 'label' ), $missing );
				echo '<div class="notice notice-error"><p>';
				echo esc_html(
					sprintf(
						'%1$s is not running because %2$s must be active.',
						$client_label,
						implode( ', ', $hosts )
					)
				);
				echo '</p></div>';
			};
			add_action( 'admin_notices', $notice );
			add_action( 'network_admin_notices', $notice );
			return false;
		}

		/**
		 * Convert a host slug to a customer-facing label.
		 *
		 * @param string $slug Host slug.
		 * @return string
		 */
		public static function label( string $slug ): string {
			$labels = array(
				'mds-system-manager' => 'System Manager',
				'mds-release-studio' => 'Release Studio',
			);
			$slug   = self::canonicalize( $slug );
			return $labels[ $slug ] ?? ucwords( str_replace( '-', ' ', $slug ) );
		}

		/**
		 * Resolve retired package slugs to their canonical host.
		 *
		 * @param string $slug Raw host slug.
		 * @return string
		 */
		private static function canonicalize( string $slug ): string {
			$slug = sanitize_key( $slug );
			return 'mds-release-manager' === $slug ? 'mds-release-studio' : $slug;
		}
	}
}
