<?php
/**
 * Baseline Release Player supplied by Release Studio.
 *
 * Frontstage replaces the mds-rs/release-player registration with its enhanced
 * player when active. The baseline remains available without companion plugins.
 *
 * @package MDS\ReleaseStudio
 */

declare(strict_types=1);

namespace MDS\ReleaseStudio\Blocks;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Renders a dependency-free native audio preview.
 */
final class ReleasePlayer {

	/** Enqueue baseline player assets. */
	public static function enqueue_assets(): void {
		$file = MDS_RS_PATH . 'css/release-player.css';
		if ( file_exists( $file ) ) {
			wp_enqueue_style( 'mds-rs-release-player', MDS_RS_URL . 'css/release-player.css', array(), (string) filemtime( $file ) );
		}
	}

	/**
	 * Render the baseline player for a Release.
	 *
	 * @param array<string, mixed> $attributes Block attributes.
	 * @param \WP_Block|null       $block      Current block.
	 * @param int                  $context_post_id Fallback context post ID.
	 * @return string
	 */
	public static function render( array $attributes = array(), ?\WP_Block $block = null, int $context_post_id = 0 ): string {
		$attributes = BlockDefaults::resolve( 'release-player', $attributes );
		$release = ReleaseMeta::resolve_release( $attributes, $block, $context_post_id );
		if ( ! $release instanceof \WP_Post ) {
			return '';
		}
		$preview_url = esc_url( (string) get_post_meta( $release->ID, 'audio_preview_url', true ) );
		if ( '' === $preview_url ) {
			return '';
		}
		$title = get_the_title( $release->ID );
		$artwork = has_post_thumbnail( $release->ID )
			? get_the_post_thumbnail(
				$release->ID,
				'medium',
				array(
					'alt'     => $title,
					'loading' => 'lazy',
				)
			)
			: '';
		$show_artwork = ! array_key_exists( 'showArtwork', $attributes ) || ! empty( $attributes['showArtwork'] );
		$show_meta    = ! array_key_exists( 'showMeta', $attributes ) || ! empty( $attributes['showMeta'] );
		self::enqueue_assets();

		return '<section class="mds-rs-player mds-rs-player--baseline" aria-label="'
			. esc_attr( sprintf( /* translators: %s: release title. */ __( 'Audio preview player for %s', 'mds-release-studio' ), $title ) )
			. '"><div class="mds-rs-player__main">'
			. ( $show_artwork ? $artwork : '' )
			. '<div class="mds-rs-player__body">'
			. ( $show_meta ? '<strong class="mds-rs-player__title">' . esc_html( $title ) . '</strong>' : '' )
			. '<audio class="mds-rs-player__audio" controls preload="metadata" src="' . esc_url( $preview_url ) . '"></audio>'
			. '</div></div></section>';
	}
}
