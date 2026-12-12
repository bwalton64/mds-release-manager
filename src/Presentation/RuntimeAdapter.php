<?php
/**
 * Release Studio adapter for the shared presentation runtime.
 *
 * @package MDS\ReleaseStudio
 */

declare(strict_types=1);

namespace MDS\ReleaseStudio\Presentation;

use MDS\ReleaseStudio\Blocks\ReleaseLinksBlock;
use MDS\ReleaseStudio\Blocks\ReleaseMeta;
use MDS\SuiteSdk\Presentation\ReleaseContext;
use MDS\SuiteSdk\Presentation\Renderers;
use MDS\SuiteSdk\Presentation\Runtime;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Resolves local Release data and site defaults for the canonical SDK runtime.
 */
final class RuntimeAdapter {

	/**
	 * Register the local environment with the shared runtime.
	 *
	 * @return void
	 */
	public static function register(): void {
		add_filter( 'register_block_type_args', array( self::class, 'block_type_args' ), 10, 2 );
		Runtime::register( array( self::class, 'context' ), array( self::class, 'policy' ) );
	}

	/**
	 * Preserve Release Studio's editor schema while delegating registration and rendering.
	 *
	 * @param array<string, mixed> $args       SDK registration arguments.
	 * @param string               $block_name Block name.
	 * @return array<string, mixed>
	 */
	public static function block_type_args( array $args, string $block_name ): array {
		$slugs = array(
			'mds-rs/release-meta'   => 'release-meta',
			'mds-rs/release-links'  => 'release-links',
			'mds-rs/release-player' => 'release-player',
		);
		$slug  = $slugs[ $block_name ] ?? '';
		if ( '' === $slug ) {
			return $args;
		}

		$metadata = wp_json_file_decode( MDS_RS_PATH . 'blocks/' . $slug . '/block.json', array( 'associative' => true ) );
		if ( ! is_array( $metadata ) ) {
			return $args;
		}
		$block_args = $args;
		$map        = array(
			'apiVersion'   => 'api_version',
			'title'        => 'title',
			'description'  => 'description',
			'category'     => 'category',
			'textdomain'   => 'textdomain',
			'usesContext'  => 'uses_context',
			'editorScript' => 'editor_script',
			'editorStyle'  => 'editor_style',
			'style'        => 'style',
			'attributes'   => 'attributes',
			'supports'     => 'supports',
		);
		foreach ( $map as $metadata_key => $argument_key ) {
			if ( array_key_exists( $metadata_key, $metadata ) ) {
				$block_args[ $argument_key ] = $metadata[ $metadata_key ];
			}
		}
		return $block_args;
	}

	/**
	 * Resolve a local Release post into the portable presentation DTO.
	 *
	 * @param array<string, mixed> $attributes Attributes.
	 * @param \WP_Block|null       $block Block context.
	 * @param int                  $context_post_id Context post ID.
	 * @return array<string, mixed>|null
	 */
	public static function context( array $attributes, ?\WP_Block $block = null, int $context_post_id = 0 ): ?array {
		$post = $block instanceof \WP_Block
			? ReleaseLinksBlock::resolve_block_source( $attributes, $block )
			: ReleaseMeta::resolve_release( $attributes, $block, $context_post_id );
		if ( ! $post instanceof \WP_Post ) {
			return null;
		}
		$context = ReleaseContext::from_post( $post );
		if ( null === $context ) {
			return null;
		}

		$buy_links    = class_exists( \MDS\ReleaseStudio\Core\ReleaseModel::class )
			? \MDS\ReleaseStudio\Core\ReleaseModel::get_buy_now_links( $post->ID )
			: array();
		$release_type = array();
		$terms        = wp_get_post_terms( $post->ID, 'release_type', array( 'fields' => 'names' ) );
		if ( ! is_wp_error( $terms ) ) {
			$release_type = $terms;
		}
		$formats = wp_get_post_terms( $post->ID, 'release_media_format', array( 'fields' => 'names' ) );

		$context['buy_links']            = ReleaseContext::normalize(
			array_merge(
				$context,
				array(
					'buy_links' => $buy_links,
				)
			)
		)['buy_links'] ?? array();
		$context['release_type']         = is_array( $release_type ) ? $release_type : array();
		$context['media_formats']        = is_array( $formats ) ? $formats : array();
		$context['distributor']          = sanitize_text_field( (string) get_post_meta( $post->ID, 'distributor', true ) );
		$context['release_title']        = $context['title'];
		$context['release_media_format'] = $context['media_formats'];
		$context['release_tags']         = is_array( $context['tags'] ?? null ) ? $context['tags'] : array();
		$context['product_id']           = absint( $attributes['product_id'] ?? 0 );
		return $context;
	}

	/**
	 * Resolve Design Studio or standalone block defaults.
	 *
	 * @param array<string, mixed> $definition Policy request containing `component`.
	 * @param array<string, mixed> $attributes Instance attributes.
	 * @return array<string, mixed>
	 */
	public static function policy( array $definition, array $attributes ): array {
		$slug = (string) ( $definition['component'] ?? '' );
		return in_array( $slug, array( 'release-meta', 'release-links', 'release-player' ), true )
			? $attributes
			: array();
	}

	/**
	 * Resolve a Release post through the SDK for the public Extension API.
	 *
	 * @param array<string, mixed> $attributes Attributes.
	 * @param \WP_Block|null       $block Block.
	 * @param int                  $context_post_id Context post ID.
	 * @return \WP_Post|null
	 */
	public static function resolve_post( array $attributes = array(), ?\WP_Block $block = null, int $context_post_id = 0 ): ?\WP_Post {
		$context = Runtime::resolve( $attributes, $block, $context_post_id );
		$post    = $context ? get_post( (int) $context['release_id'] ) : null;
		return ReleaseMeta::can_display( $post ) ? $post : null;
	}

	/**
	 * Render a stable Release component through the SDK renderer.
	 *
	 * @param string               $slug Component slug.
	 * @param array<string, mixed> $attributes Attributes.
	 * @param int                  $context_post_id Context post ID.
	 * @return string
	 */
	public static function render( string $slug, array $attributes = array(), int $context_post_id = 0 ): string {
		$method    = str_replace( '-', '_', $slug );
		$callbacks = array(
			'release_meta'   => array( Renderers::class, 'release_meta' ),
			'release_links'  => array( Renderers::class, 'release_links' ),
			'release_player' => array( Renderers::class, 'release_player' ),
		);
		if ( ! isset( $callbacks[ $method ] ) ) {
			return '';
		}
		$context = Runtime::resolve( $attributes, null, $context_post_id );
		if ( null === $context ) {
			return '';
		}
		$attributes['releaseId'] = (int) $context['release_id'];
		return call_user_func( $callbacks[ $method ], $attributes, '', null );
	}
}
