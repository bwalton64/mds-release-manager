<?php
/**
 * Standalone checks for extension tab registration.
 *
 * Run with: php tests/settings-tabs.php
 */

declare(strict_types=1);
define( 'ABSPATH', __DIR__ );

class MDS_RS_Logger {
	public static $failures = array();
	public static function report_failure( $message ) {
		self::$failures[] = $message;
	}
}
function apply_filters( $hook, $value ) {
	return $GLOBALS['tabs'][ $hook ] ?? $value;
}
function sanitize_key( $value ) {
	return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( $value ) );
}

require __DIR__ . '/../vendor/autoload.php';
use MDS\ReleaseStudio\Admin\AdminInterface;
class_alias( 'MDS_RS_Logger', 'MDS\\ReleaseStudio\\Core\\Logger' );

$render = static function () {};
$GLOBALS['tabs'] = array(
	'mds_rs_site_settings_tabs' => array(
		'example' => array( 'label' => 'Example', 'render' => $render ),
		'release-meta' => array( 'label' => 'Collision', 'render' => $render ),
		'bad slug' => array( 'label' => 'Invalid', 'render' => $render ),
		'missing' => array( 'label' => 'No callback' ),
	),
);
$site = AdminInterface::extension_tabs( 'mds_rs_site_settings_tabs', array( 'release-meta' ) );
if ( array( 'example' ) !== array_keys( $site ) || 3 !== count( MDS_RS_Logger::$failures ) ) {
	throw new RuntimeException( 'Invalid or reserved extension tabs were not rejected.' );
}
echo "Extension tab checks passed.\n";
