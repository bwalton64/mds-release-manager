<?php
/**
 * Standalone checks for the Release Studio presentation runtime adapter.
 *
 * Run with: php tests/presentation-runtime.php
 */

declare(strict_types=1);

namespace MDS\SuiteSdk\Presentation {
	final class Runtime {
		public static $context_resolver;
		public static $policy_resolver;

		public static function register( callable $context_resolver, callable $policy_resolver ): void {
			self::$context_resolver = $context_resolver;
			self::$policy_resolver  = $policy_resolver;
		}

		public static function resolve( array $attributes, ?\WP_Block $block = null, int $context_post_id = 0 ): ?array {
			return call_user_func( self::$context_resolver, $attributes, $block, $context_post_id );
		}
	}

	final class ReleaseContext {
		public static function from_post( \WP_Post $post ): ?array {
			return array(
				'schema'      => 'mds-release-presentation/v1',
				'release_id'  => $post->ID,
				'title'       => $post->post_title,
				'audio'       => array(
					'transport'   => 'local',
					'preview_url' => 'https://example.test/preview.mp3',
					'available'   => true,
				),
				'buy_links'   => array(),
			);
		}

		public static function normalize( $value ): ?array {
			return is_array( $value ) ? $value : null;
		}
	}

	final class Renderers {
		public static function release_meta( array $attributes = array(), string $content = '', ?\WP_Block $block = null ): string {
			return 'meta:' . (string) $attributes['releaseId'];
		}

		public static function release_links( array $attributes = array(), string $content = '', ?\WP_Block $block = null ): string {
			return 'links:' . (string) $attributes['releaseId'];
		}

		public static function release_player( array $attributes = array(), string $content = '', ?\WP_Block $block = null ): string {
			return 'player:' . (string) $attributes['releaseId'];
		}
	}
}

namespace MDS\ReleaseStudio\Blocks {
	final class BlockDefaults {
		public static function resolve( string $slug, array $attributes ): array {
			$attributes['policy'] = $slug;
			return $attributes;
		}
	}

	final class ReleaseMeta {
		public static function resolve_release( array $attributes = array(), ?\WP_Block $block = null, int|string $context_post_id = 0 ): ?\WP_Post {
			return $GLOBALS['presentation_post'];
		}

		public static function can_display( $post ): bool {
			return $post instanceof \WP_Post;
		}
	}

	final class ReleaseLinksBlock {
		public static function resolve_block_source( array $attributes, \WP_Block $block ): ?\WP_Post {
			return $GLOBALS['presentation_post'];
		}
	}
}

namespace {
	define( 'ABSPATH', __DIR__ );
	define( 'MDS_RS_PATH', dirname( __DIR__ ) . DIRECTORY_SEPARATOR );

	class WP_Post {
		public int $ID = 42;
		public string $post_type = 'release';
		public string $post_status = 'publish';
		public string $post_title = 'Test Release';
	}

	class WP_Block {
		public array $context = array( 'postId' => 42 );
	}

	class WP_Error {}

	function add_filter( $hook, $callback, $priority = 10, $accepted_args = 1 ): void {
		$GLOBALS['filters'][] = array( $hook, $callback );
	}

	function wp_json_file_decode( $filename, $args = array() ) {
		return json_decode( (string) file_get_contents( $filename ), true );
	}

	function wp_get_post_terms( $post_id, $taxonomy, $args = array() ) {
		return 'release_type' === $taxonomy ? array( 'Album' ) : array( 'Vinyl' );
	}

	function is_wp_error( $value ): bool {
		return false;
	}

	function absint( $value ): int {
		return abs( (int) $value );
	}

	function get_post( $post_id ) {
		return 42 === (int) $post_id ? $GLOBALS['presentation_post'] : null;
	}

	function get_post_meta( $post_id, $key, $single = false ) {
		return 'distributor' === $key ? 'Test Distribution' : '';
	}

	function sanitize_text_field( $value ): string {
		return trim( strip_tags( (string) $value ) );
	}

	function check( bool $condition, string $message ): void {
		if ( ! $condition ) {
			throw new RuntimeException( $message );
		}
	}

	$GLOBALS['presentation_post'] = new WP_Post();
	require dirname( __DIR__ ) . '/src/Presentation/RuntimeAdapter.php';

	\MDS\ReleaseStudio\Presentation\RuntimeAdapter::register();
	check( is_callable( \MDS\SuiteSdk\Presentation\Runtime::$context_resolver ), 'Runtime context resolver must be registered.' );
	check( is_callable( \MDS\SuiteSdk\Presentation\Runtime::$policy_resolver ), 'Runtime policy resolver must be registered.' );

	$args = \MDS\ReleaseStudio\Presentation\RuntimeAdapter::block_type_args(
		array( 'render_callback' => 'sdk-renderer' ),
		'mds-rs/release-player'
	);
	check( 'sdk-renderer' === $args['render_callback'], 'SDK render callback must remain authoritative.' );
	check( 'mds-rs-release-player-editor' === $args['editor_script'], 'Editor catalog metadata must be preserved.' );
	check( 'mds-release-studio' === $args['category'], 'Stable block category must be preserved.' );
	check( 1 === count( array_filter( $GLOBALS['filters'], static fn( array $filter ): bool => 'register_block_type_args' === $filter[0] ) ), 'Block metadata must be adapted without another registrar.' );

	$policy = \MDS\ReleaseStudio\Presentation\RuntimeAdapter::policy( array( 'component' => 'release-links' ), array( 'newTab' => true ) );
	check( true === $policy['newTab'], 'Release Studio contributes instance attributes without a competing policy owner.' );

	$context = \MDS\ReleaseStudio\Presentation\RuntimeAdapter::context( array( 'product_id' => 7 ) );
	check( 'local' === $context['audio']['transport'] && true === $context['audio']['available'], 'Native local MP3 data must survive context normalization.' );
	check( 7 === $context['product_id'], 'Resolved product identity must survive context normalization.' );

	check( 'meta:42' === \MDS\ReleaseStudio\Presentation\RuntimeAdapter::render( 'release-meta', array(), 42 ), 'Extension rendering must delegate to the SDK renderer.' );
	$post = \MDS\ReleaseStudio\Presentation\RuntimeAdapter::resolve_post( array( 'releaseId' => 42 ) );
	check( $post instanceof WP_Post && 42 === $post->ID, 'Extension resolution must delegate through the SDK runtime.' );

	echo "Presentation runtime checks passed.\n";
}
