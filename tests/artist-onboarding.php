<?php
/**
 * Standalone checks for the Artist onboarding state contract.
 *
 * Run with: php tests/artist-onboarding.php
 */

declare(strict_types=1);

define( 'ABSPATH', __DIR__ );

function sanitize_key( $value ) {
	return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( (string) $value ) );
}

function absint( $value ) {
	return abs( (int) $value );
}

function add_action( $hook, $callback ) {
	$GLOBALS['hooks'][ $hook ][] = $callback;
}

function register_rest_route( $namespace, $route, $args ) {
	$GLOBALS['routes'][ $namespace . $route ] = $args;
}

function current_user_can( $capability ) {
	return 'edit_posts' === $capability;
}

function __( $message, $domain ) {
	return $message;
}

require __DIR__ . '/../src/Admin/ArtistOnboarding.php';

use MDS\ReleaseManager\Admin\ArtistOnboarding;

$state = ArtistOnboarding::normalize_state(
	array(
		'step'           => 'untrusted',
		'artist_id'      => '42',
		'release_id'     => -2,
		'release_method' => 'provider-secret',
		'completed'      => '1',
		'dismissed'      => false,
		'artist_name'    => 'Must not persist',
	)
);

if ( 42 !== $state['artist_id'] || 2 !== $state['release_id'] || true !== $state['completed'] || 'complete' !== $state['step'] ) {
	throw new RuntimeException( 'Progress must normalize typed, whitelisted state.' );
}
if ( isset( $state['artist_name'] ) || '' !== $state['release_method'] ) {
	throw new RuntimeException( 'Neutral state must not retain user content or provider choices.' );
}

$fresh = ArtistOnboarding::normalize_state(
	array(
		'step'           => 'import',
		'artist_id'      => 0,
		'release_id'     => 9,
		'release_method' => 'import',
		'completed'      => true,
	)
);
if ( 'artist' !== $fresh['step'] || 0 !== $fresh['release_id'] || false !== $fresh['completed'] || '' !== $fresh['release_method'] ) {
	throw new RuntimeException( 'A missing Artist must reset Release progress safely.' );
}

$import = ArtistOnboarding::normalize_state(
	array(
		'step'           => 'artist',
		'artist_id'      => 7,
		'release_id'     => 0,
		'release_method' => 'import',
		'completed'      => false,
	)
);
if ( 'import' !== $import['step'] ) {
	throw new RuntimeException( 'Import handoff progress must remain resumable.' );
}

ArtistOnboarding::register_rest_routes();
$route = $GLOBALS['routes']['mds/v1/release-studio/onboarding'] ?? array();
if ( 2 !== count( $route ) || 'GET' !== $route[0]['methods'] || 'POST' !== $route[1]['methods'] ) {
	throw new RuntimeException( 'Onboarding must expose capability-gated GET and POST routes.' );
}
if ( ! $route[0]['permission_callback']() || ! $route[1]['permission_callback']() ) {
	throw new RuntimeException( 'The REST contract must gate access with the edit_posts capability.' );
}

echo "Artist onboarding checks passed.\n";
