<?php
/**
 * Canonical Release presentation data transfer object.
 *
 * @package MDS\SuiteSdk
 */

declare(strict_types=1);

namespace MDS\SuiteSdk\Presentation;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Normalizes local and transported Release data for presentation components.
 */
final class ReleaseContext {

	public const SCHEMA = 'mds-release-presentation/v1';

	/**
	 * Normalize an arbitrary presentation payload.
	 *
	 * @param mixed $value Payload.
	 * @return array<string, mixed>|null
	 */
	public static function normalize( $value ): ?array {
		if ( $value instanceof \WP_Post ) {
			return self::from_post( $value );
		}
		if ( ! is_array( $value ) ) {
			return null;
		}

		$schema = (string) ( $value['schema'] ?? '' );
		if ( '' !== $schema && self::SCHEMA !== $schema ) {
			return null;
		}

		$release_id = absint( $value['release_id'] ?? $value['releaseId'] ?? $value['source_release_id'] ?? 0 );
		$title      = sanitize_text_field( (string) ( $value['title'] ?? '' ) );
		if ( '' === $title || $release_id <= 0 ) {
			return null;
		}

		$links           = self::normalize_links( $value['streaming_links'] ?? array() );
		$buy             = self::normalize_links( $value['buy_links'] ?? array() );
		$audio           = is_array( $value['audio'] ?? null ) ? $value['audio'] : array();
		$audio_available = array_key_exists( 'available', $audio )
			? (bool) $audio['available']
			: '' !== (string) ( $audio['proxy_url'] ?? $value['audio_endpoint'] ?? $audio['preview_url'] ?? $value['preview_url'] ?? '' );
		$audio           = array(
			'transport'      => sanitize_key( (string) ( $audio['transport'] ?? 'none' ) ),
			'proxy_url'      => esc_url_raw( (string) ( $audio['proxy_url'] ?? $value['audio_endpoint'] ?? '' ) ),
			'preview_url'    => esc_url_raw( (string) ( $audio['preview_url'] ?? $value['preview_url'] ?? '' ) ),
			'available'      => $audio_available,
			'hub_release_id' => absint( $audio['hub_release_id'] ?? $release_id ),
		);

		return array(
			'schema'          => self::SCHEMA,
			'release_id'      => $release_id,
			'source_blog_id'  => absint( $value['source_blog_id'] ?? $value['hub_blog_id'] ?? 0 ),
			'product_id'      => absint( $value['product_id'] ?? 0 ),
			'title'           => $title,
			'artist'          => sanitize_text_field( (string) ( $value['artist'] ?? $value['artist_name'] ?? '' ) ),
			'upc_ean'         => preg_replace( '/\D+/', '', (string) ( $value['upc_ean'] ?? $value['upc'] ?? '' ) ),
			'catalog_number'  => sanitize_text_field( (string) ( $value['catalog_number'] ?? $value['sku'] ?? '' ) ),
			'release_date'    => sanitize_text_field( (string) ( $value['release_date'] ?? '' ) ),
			'release_year'    => sanitize_text_field( (string) ( $value['release_year'] ?? '' ) ),
			'record_label'    => sanitize_text_field( (string) ( $value['record_label'] ?? '' ) ),
			'release_type'    => self::string_list( $value['release_type'] ?? $value['types'] ?? array() ),
			'media_formats'   => self::string_list( $value['media_formats'] ?? $value['formats'] ?? array() ),
			'genres'          => self::string_list( $value['genres'] ?? array() ),
			'tags'            => self::string_list( $value['tags'] ?? array() ),
			'artwork_url'     => esc_url_raw( (string) ( $value['artwork_url'] ?? $value['cover_url'] ?? '' ) ),
			'artwork_alt'     => sanitize_text_field( (string) ( $value['artwork_alt'] ?? $title ) ),
			'streaming_links' => $links,
			'buy_links'       => $buy,
			'tracks'          => self::normalize_tracks( $value['tracks'] ?? array() ),
			'audio'           => $audio,
			'visibility'      => sanitize_key( (string) ( $value['visibility'] ?? 'public' ) ),
			'updated_at'      => absint( $value['updated_at'] ?? $value['synced_at'] ?? 0 ),
		);
	}

	/**
	 * Create a context from a local Release Studio post.
	 *
	 * @param \WP_Post $post Release post.
	 * @return array<string, mixed>|null
	 */
	public static function from_post( \WP_Post $post ): ?array {
		if ( 'release' !== $post->post_type || ( 'publish' !== $post->post_status && ! current_user_can( 'read_post', $post->ID ) ) ) {
			return null;
		}

		$artist = '';
		if ( class_exists( \MDS\SuiteSdk\Catalog\EntityResolver::class ) ) {
			$artist = \MDS\SuiteSdk\Catalog\EntityResolver::resolve_artist_name_for_release( (int) $post->ID );
		}
		$links   = get_post_meta( $post->ID, 'streaming_links', true );
		$tracks  = get_post_meta( $post->ID, '_mds_rs_tracklist', true );
		$preview = get_post_meta( $post->ID, 'audio_preview_url', true );

		return self::normalize(
			array(
				'schema'          => self::SCHEMA,
				'release_id'      => (int) $post->ID,
				'source_blog_id'  => (int) get_current_blog_id(),
				'title'           => (string) $post->post_title,
				'artist'          => $artist,
				'upc_ean'         => (string) get_post_meta( $post->ID, 'upc_ean', true ),
				'catalog_number'  => (string) get_post_meta( $post->ID, 'catalog_number', true ),
				'release_date'    => (string) get_post_meta( $post->ID, 'release_date', true ),
				'release_year'    => '0000' !== substr( (string) $post->post_date, 0, 4 ) ? substr( (string) $post->post_date, 0, 4 ) : '',
				'record_label'    => (string) get_post_meta( $post->ID, 'record_label', true ),
				'genres'          => wp_get_post_terms( $post->ID, 'release_tag', array( 'fields' => 'names' ) ),
				'tags'            => wp_get_post_terms( $post->ID, 'release_tag', array( 'fields' => 'names' ) ),
				'artwork_url'     => (string) get_the_post_thumbnail_url( $post->ID, 'large' ),
				'streaming_links' => $links,
				'tracks'          => is_string( $tracks ) ? json_decode( $tracks, true ) : $tracks,
				'audio'           => array(
					'transport'   => '' !== (string) $preview ? 'local' : 'none',
					'preview_url' => (string) $preview,
					'available'   => '' !== (string) $preview,
				),
				'updated_at'      => (int) get_post_modified_time( 'U', true, $post ),
			)
		);
	}

	/**
	 * Normalize link descriptors.
	 *
	 * @param mixed $raw Links.
	 * @return array<int, array<string, string>>
	 */
	private static function normalize_links( $raw ): array {
		$decoded = is_string( $raw ) ? json_decode( $raw, true ) : $raw;
		if ( ! is_array( $decoded ) ) {
			return array();
		}
		$out = array();
		foreach ( $decoded as $key => $link ) {
			if ( ! is_array( $link ) && ! is_string( $link ) ) {
				continue;
			}
			$data = is_array( $link ) ? $link : array( 'url' => $link );
			$url  = esc_url_raw( (string) ( $data['url'] ?? $data['link'] ?? '' ) );
			if ( '' === $url ) {
				continue;
			}
			$name  = sanitize_text_field( (string) ( $data['name'] ?? $data['label'] ?? $key ?? '' ) );
			$out[] = array(
				'name'     => $name,
				'key'      => sanitize_key( (string) ( $data['key'] ?? $key ?? $name ) ),
				'url'      => $url,
				'icon'     => preg_replace( '/[^a-zA-Z0-9 _-]/', '', (string) ( $data['icon'] ?? '' ) ),
				'color'    => preg_match( '/^#([0-9a-f]{3,8})$/iD', (string) ( $data['color'] ?? '' ) ) ? (string) $data['color'] : '',
				'store'    => sanitize_text_field( (string) ( $data['store'] ?? '' ) ),
				'is_offer' => ! empty( $data['is_offer'] ),
			);
		}
		return $out;
	}

	/**
	 * Normalize track data for the shared player.
	 *
	 * @param mixed $raw Tracks.
	 * @return array<int, array<string, mixed>>
	 */
	private static function normalize_tracks( $raw ): array {
		$raw = is_string( $raw ) ? json_decode( $raw, true ) : $raw;
		if ( ! is_array( $raw ) ) {
			return array();
		}
		return array_values(
			array_filter(
				array_map(
					static fn( $track ): array => is_array( $track ) ? array(
						'title'    => sanitize_text_field( (string) ( $track['title'] ?? '' ) ),
						'duration' => max( 0, (int) ( $track['duration'] ?? 0 ) ),
						'index'    => max( 1, (int) ( $track['index'] ?? 1 ) ),
					) : array(),
					$raw
				),
				static fn( array $track ): bool => '' !== (string) ( $track['title'] ?? '' )
			)
		);
	}

	/**
	 * Normalize taxonomy-like string lists.
	 *
	 * @param mixed $raw Terms.
	 * @return array<int, string>
	 */
	private static function string_list( $raw ): array {
		if ( is_string( $raw ) ) {
			$raw = array( $raw );
		}
		if ( ! is_array( $raw ) || ( function_exists( 'is_wp_error' ) && is_wp_error( $raw ) ) ) {
			return array();
		}
		return array_values( array_filter( array_map( 'sanitize_text_field', $raw ) ) );
	}
}
