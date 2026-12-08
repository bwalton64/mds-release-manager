<?php
/**
 * Plugin Name: MDS Release Manager
 * Plugin URI: https://mustydungeon.com
 * Description: Comprehensive Artist Release Manager.
 * Version: 3.2.1
 * Requires at least: 7.0
 * Requires PHP: 8.0
 * Author: Musty Dungeon Studios
 * Author URI: https://mustydungeon.com
 * License: GPL-3.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-3.0.html
 * Text Domain: mds-release-manager
 * Domain Path: /languages
 *
 * @package   MDS\ReleaseManager
 * @copyright 2026 Musty Dungeon Studios (Walton International Business Group LLC)
 * @license   GPL-3.0-or-later
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! defined( 'MDS_RM_VERSION' ) ) {
	define( 'MDS_RM_VERSION', '3.2.1' );
}
if ( ! defined( 'MDS_RM_API_VERSION' ) ) {
	define( 'MDS_RM_API_VERSION', '3.0.0' );
}
if ( ! defined( 'MDS_RM_FILE' ) ) {
	define( 'MDS_RM_FILE', __FILE__ );
}
if ( ! defined( 'MDS_RM_PATH' ) ) {
	define( 'MDS_RM_PATH', plugin_dir_path( __FILE__ ) );
}
if ( ! defined( 'MDS_RM_URL' ) ) {
	define( 'MDS_RM_URL', plugin_dir_url( __FILE__ ) );
}
if ( ! defined( 'MDS_RM_BASENAME' ) ) {
	define( 'MDS_RM_BASENAME', plugin_basename( __FILE__ ) );
}

// Legacy bootstrap constant aliases retained for companion-plugin compatibility.
if ( ! defined( 'MDS_RELEASE_MANAGER_VERSION' ) ) {
	// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound -- Legacy BC constant alias.
	define( 'MDS_RELEASE_MANAGER_VERSION', MDS_RM_VERSION ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound -- Legacy backward-compatibility alias.
}
if ( ! defined( 'MDS_RM_MAIN_FILE' ) ) {
	define( 'MDS_RM_MAIN_FILE', MDS_RM_FILE );
}

$mds_rm_autoload = MDS_RM_PATH . 'vendor/autoload.php';
if ( is_readable( $mds_rm_autoload ) ) {
	require_once $mds_rm_autoload;
}

$mds_rm_suite_sdk    = MDS_RM_PATH . 'sdk/suite';
$mds_rm_suite_loader = $mds_rm_suite_sdk . '/SuiteSdkLoader.php';
if ( is_readable( $mds_rm_suite_loader ) ) {
	require_once $mds_rm_suite_loader;
	if ( class_exists( '\MDS\SuiteSdk\SuiteSdkLoader' ) ) {
		$mds_rm_sdk_version_file = $mds_rm_suite_sdk . '/version.php';
		$mds_rm_sdk_version      = is_readable( $mds_rm_sdk_version_file ) ? (string) require $mds_rm_sdk_version_file : '1.0.0';
		\MDS\SuiteSdk\SuiteSdkLoader::register( $mds_rm_sdk_version, $mds_rm_suite_sdk );
	}
}

if ( class_exists( \MDS\ReleaseManager\Plugin::class ) ) {
	\MDS\ReleaseManager\Plugin::register_hooks();
}
