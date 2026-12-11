<?php
/**
 * Unified Deterministic Image Preset Cropper (`MDS\SuiteSdk\Media\ImageCropper`).
 *
 * Uses WordPress native `wp_get_image_editor()` to generate cached platfors-ready crops
 * (social covers, press photos, Spotify/Bandcamp banners, promo assets) across MDS plugins.
 *
 * @package   MDS\SuiteSdk
 * @copyright 2026 Musty Dungeon Studios (Walton International Business Group LLC)
 * @license   GPL-3.0-or-later
 * @since     1.0.0
 */

declare(strict_types=1);

namespace MDS\SuiteSdk\Media;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Shared cached `wp_get_image_editor()` preset cropper.
 *
 * @since 1.0.0
 */
final class ImageCropper {

	/**
	 * Generates or returns a cached cropped copy of a WordPress attachment.
	 *
	 * @param int    $attachment_id WordPress media attachment ID.
	 * @param string $preset_slug   Safe preset identifier (e.g. `avatar_square`, `spotify_header`).
	 * @param int    $width         Target width in pixels.
	 * @param int    $height        Target height in pixels.
	 * @param string $cache_subdir  Subdirectory under `wp-content/uploads/` (default `mds-crops`).
	 * @return array{path: string, url: string, width: int, height: int}|null
	 */
	public static function crop_attachment(
		int $attachment_id,
		string $preset_slug,
		int $width,
		int $height,
		string $cache_subdir = 'mds-crops'
	): ?array {
		if ( $attachment_id <= 0 || $width <= 0 || $height <= 0 ) {
			return null;
		}
		if ( ! function_exists( 'get_attached_file' ) || ! function_exists( 'wp_get_image_editor' ) || ! function_exists( 'wp_upload_dir' ) ) {
			return null;
		}

		$source_path = (string) get_attached_file( $attachment_id );
		if ( '' === $source_path || ! is_readable( $source_path ) ) {
			return null;
		}

		$uploads = wp_upload_dir();
		if ( ! empty( $uploads['error'] ) ) {
			return null;
		}

		$clean_sub  = sanitize_file_name( $cache_subdir );
		$clean_pre  = sanitize_key( $preset_slug );
		$target_dir = trailingslashit( (string) $uploads['basedir'] ) . $clean_sub . '/';
		$target_url = trailingslashit( (string) $uploads['baseurl'] ) . $clean_sub . '/';

		if ( ! is_dir( $target_dir ) && function_exists( 'wp_mkdir_p' ) ) {
			wp_mkdir_p( $target_dir );
		}

		$mtime    = (int) @filemtime( $source_path ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
		$filename = sprintf( 'att-%d-%s-%dx%d-%d.jpg', $attachment_id, $clean_pre, $width, $height, $mtime );
		$dest     = $target_dir . $filename;

		if ( is_readable( $dest ) ) {
			return array(
				'path'   => $dest,
				'url'    => $target_url . $filename,
				'width'  => $width,
				'height' => $height,
			);
		}

		$editor = wp_get_image_editor( $source_path );
		if ( is_wp_error( $editor ) ) {
			return null;
		}

		$editor->set_quality( 90 );
		$resized = $editor->resize( $width, $height, true );
		if ( is_wp_error( $resized ) ) {
			return null;
		}

		$saved = $editor->save( $dest, 'image/jpeg' );
		if ( is_wp_error( $saved ) || empty( $saved['path'] ) ) {
			return null;
		}

		return array(
			'path'   => (string) $saved['path'],
			'url'    => $target_url . basename( (string) $saved['path'] ),
			'width'  => (int) ( $saved['width'] ?? $width ),
			'height' => (int) ( $saved['height'] ?? $height ),
		);
	}
}
