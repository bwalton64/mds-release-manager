<?php
/**
 * Standalone checks for block defaults. Run with PHP: php tests/block-defaults.php
 */

declare(strict_types=1);

define( 'ABSPATH', __DIR__ );

class WP_Error {
	public $code;
	public function __construct( $code, $_message, $_data ) {
		$this->code = $code;
	}
}
class MDS_RS_Logger {
	public static function diagnostic( $message ) {}
}
function __( $message, $domain ) {
	return $message;
}
function sanitize_key( $value ) {
	return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( (string) $value ) );
}
function sanitize_text_field( $value ) {
	return trim( strip_tags( $value ) );
}
function sanitize_hex_color( $value ) {
	return preg_match( '/^#(?:[0-9a-f]{3}|[0-9a-f]{6})$/i', $value ) ? $value : '';
}
function get_option( $name, $fallback = false ) {
	if ( 'mds_sm_presentation_policy' === $name ) {
		return array(
			'schema'     => 'mds-release-presentation-policy/v1',
			'components' => $GLOBALS['defaults'],
		);
	}
	return 'mds_rs_block_defaults' === $name ? $GLOBALS['defaults'] : $fallback;
}

require __DIR__ . '/../vendor/autoload.php';
use MDS\ReleaseStudio\Blocks\BlockDefaults;

function check_defaults( $condition, $message ) {
	if ( ! $condition ) {
		throw new RuntimeException( $message );
	}
}

$GLOBALS['defaults'] = array(
	'release-meta' => array(
		'metaStyles' => array( 'color' => '#123456', 'gap' => '20px', 'padding' => '10px' ),
		'items'      => array(
			array( 'field' => 'record_label', 'enabled' => true, 'icon' => '', 'title' => 'Label' ),
			array( 'field' => 'upc_ean', 'enabled' => true, 'icon' => '', 'title' => 'UPC' ),
		),
	),
	'release-links' => array( 'newTab' => false ),
	'artist-discography' => array(
		'tableStyles' => array( 'striped' => true, 'body-color' => '#123456' ),
		'style'       => array( 'color' => array( 'text' => '#123456', 'background' => '#ffffff' ), 'spacing' => array( 'padding' => '10px' ) ),
	),
);
check_defaults( true === BlockDefaults::validate( $GLOBALS['defaults'] ), 'Valid defaults must be accepted.' );
$result = BlockDefaults::resolve(
	'release-meta',
	array(
		'metaStyles'    => array( 'color' => '#ffffff', 'padding' => array( 'top' => '3px' ) ),
		'styles'        => array( 'desktop' => array( 'gap' => '7px' ) ),
		'itemOverrides' => array( 'record_label' => array( 'enabled' => false ) ),
		'itemOrder'     => array( 'upc_ean', 'record_label' ),
	)
);
check_defaults( ! isset( $result['metaStyles'] ) && ! isset( $result['styles'] ), 'Legacy MDS visual styles must be ignored at render time.' );
check_defaults( ! isset( BlockDefaults::resolve( 'release-meta', array( 'metaStyles' => array( 'color' => null ) ) )['metaStyles'] ), 'Legacy visual null overrides must be ignored.' );
check_defaults( 'upc_ean' === $result['items'][0]['field'] && false === $result['items'][1]['enabled'], 'Field order and individual overrides must be applied.' );
$legacy = array( array( 'field' => 'upc_ean', 'enabled' => false ) );
$result = BlockDefaults::resolve( 'release-meta', array( 'items' => $legacy ) );
check_defaults( $result['items'] === $legacy, 'Saved legacy lists must remain complete overrides.' );
$result = BlockDefaults::resolve( 'release-links', array( 'newTab' => true ) );
check_defaults( true === $result['newTab'], 'Explicit boolean values must win.' );
$result = BlockDefaults::resolve( 'release-links', array() );
check_defaults( false === $result['newTab'], 'Missing boolean values must inherit.' );
$result = BlockDefaults::resolve( 'release-links', array( 'itemOrder' => array( 'Spotify', 'Bandcamp' ) ) );
check_defaults( ! isset( $result['items'] ) && ! isset( $result['itemOrder'] ), 'Global provider identity owns Release Links order and appearance.' );
$result = BlockDefaults::resolve( 'artist-discography', array( 'tableStyles' => array( 'striped' => false ) ) );
check_defaults( ! isset( $result['tableStyles'] ), 'Legacy MDS discography table styles must be ignored.' );
$result = BlockDefaults::resolve( 'artist-discography', array( 'textColor' => 'accent' ) );
check_defaults( 'accent' === $result['textColor'] && ! isset( $result['style'] ), 'Native WordPress color presets must remain untouched.' );
$result = BlockDefaults::resolve( 'artist-discography', array( 'style' => array( 'spacing' => array( 'padding' => array( 'top' => '3px' ) ) ) ) );
check_defaults( array( 'top' => '3px' ) === $result['style']['spacing']['padding'], 'Native wrapper spacing must not inherit legacy site values.' );
$invalid = array( 'release-meta' => array( 'metaStyles' => array( 'color' => 'red;display:none' ) ) );
check_defaults( BlockDefaults::validate( $invalid ) instanceof WP_Error, 'Invalid style values must be rejected.' );
check_defaults( BlockDefaults::validate( array( 'release-links' => array( 'newTab' => 'false' ) ) ) instanceof WP_Error, 'Invalid boolean values must be rejected.' );
check_defaults( true === BlockDefaults::validate( array( 'release-player' => array( 'showArtwork' => true, 'showMeta' => false ) ) ), 'Baseline Release Player behavior defaults validate.' );
echo "Block defaults checks passed.\n";
