<?php
/**
 * Standalone checks for the private Label Release pipeline contract.
 *
 * Run with: php tests/release-pipeline-api.php
 */

declare(strict_types=1);

define( 'ABSPATH', __DIR__ );

function add_action( $hook, $callback ): void {
	$GLOBALS['hooks'][ $hook ][] = $callback;
}

function register_rest_route( $namespace, $route, $args ): void {
	$GLOBALS['routes'][ $namespace . $route ] = $args;
}

function current_user_can( $capability ): bool {
	return 'manage_options' === $capability;
}

function sanitize_key( $value ): string {
	return (string) preg_replace( '/[^a-z0-9_\-]/', '', strtolower( (string) $value ) );
}

function sanitize_text_field( $value ): string {
	return trim( strip_tags( (string) $value ) );
}

function __( $message, $domain ): string {
	return $message;
}

function get_post_stati(): array {
	return array(
		'publish'    => 'publish',
		'draft'      => 'draft',
		'pending'    => 'pending',
		'future'     => 'future',
		'private'    => 'private',
		'trash'      => 'trash',
		'auto-draft' => 'auto-draft',
		'inherit'    => 'inherit',
	);
}

function get_post_status_object( $status ) {
	return (object) array( 'label' => ucfirst( (string) $status ) );
}

require __DIR__ . '/../src/Admin/ReleasePipelineApi.php';

use MDS\ReleaseManager\Admin\ReleasePipelineApi;

ReleasePipelineApi::register_rest_routes();

$pipeline_route = $GLOBALS['routes']['mds/v1/release-studio/pipeline'] ?? array();
if ( 'GET' !== ( $pipeline_route['methods'] ?? '' ) || ! $pipeline_route['permission_callback']() ) {
	throw new RuntimeException( 'The pipeline must expose a capability-gated GET route.' );
}
if ( ! isset( $pipeline_route['args']['search'], $pipeline_route['args']['per_page'] ) ) {
	throw new RuntimeException( 'The pipeline route must declare its query controls.' );
}

$views_route = $GLOBALS['routes']['mds/v1/release-studio/pipeline/views'] ?? array();
if ( 2 !== count( $views_route ) || 'GET' !== $views_route[0]['methods'] || 'POST' !== $views_route[1]['methods'] ) {
	throw new RuntimeException( 'Private views must expose GET and POST state operations.' );
}
if ( ! $views_route[0]['permission_callback']() || ! $views_route[1]['permission_callback']() ) {
	throw new RuntimeException( 'Private views must use the Label dashboard capability.' );
}

$query = ReleasePipelineApi::normalize_query(
	array(
		'search'   => '  Midnight <b>Sky</b> ',
		'status'   => 'trash',
		'stage'    => 'provider-only',
		'artist'   => '42',
		'page'     => -4,
		'per_page' => 500,
		'orderby'  => 'readinessScore',
		'order'    => 'ASC',
	)
);
if ( 'Midnight Sky' !== $query['search'] || 'trash' !== $query['status'] || '' !== $query['stage'] ) {
	throw new RuntimeException( 'Query normalization must preserve supported core filters and reject provider state.' );
}
if ( 1 !== $query['page'] || 100 !== $query['per_page'] || 'readinessScore' !== $query['orderby'] || 'asc' !== $query['order'] ) {
	throw new RuntimeException( 'Query normalization must bound pagination and whitelist sorting.' );
}

$state = ReleasePipelineApi::normalize_view_state(
	array(
		'selected' => 'needs-work',
		'views'    => array(
			array(
				'id'       => 'needs-work',
				'name'     => 'Needs work',
				'view'     => array( 'stage' => 'preparation', 'provider' => 'secret' ),
				'product'  => 'must-not-survive',
			),
			array( 'id' => '', 'name' => 'Ignored' ),
		),
	)
);
if ( 1 !== count( $state['views'] ) || 'needs-work' !== $state['selected'] ) {
	throw new RuntimeException( 'Saved-view state must remain normalized and per-view.' );
}
if ( isset( $state['views'][0]['product'] ) || isset( $state['views'][0]['view']['provider'] ) ) {
	throw new RuntimeException( 'Saved views must not persist product or provider data.' );
}

echo "Release pipeline API checks passed.\n";
