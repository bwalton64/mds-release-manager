<?php
/**
 * Shared rendering and configuration for the Release Links Block.
 *
 * @package MDS\ReleaseStudio
 */

declare(strict_types=1);

namespace MDS\ReleaseStudio\Blocks;

use WP_Post;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Shared rendering and configuration for the Release Links Block.
 */
final class ReleaseLinks {
	/**
	 * Return the configurable style fields for the block.
	 *
	 * @return array<string, array{label: string, type: string}>
	 */
	public static function style_fields(): array {
		return array(
			'background'          => array(
				'label' => 'Background Color',
				'type'  => 'color',
			),
			'gap'                 => array(
				'label' => 'Gap',
				'type'  => 'length',
			),
			'align'               => array(
				'label' => 'Main-axis Alignment',
				'type'  => 'align',
			),
			'vertical_align'      => array(
				'label' => 'Cross-axis Alignment',
				'type'  => 'vertical_align',
			),
			'direction'           => array(
				'label' => 'Direction',
				'type'  => 'direction',
			),
			'wrap'                => array(
				'label' => 'Wrapping',
				'type'  => 'wrap',
			),
			'width'               => array(
				'label' => 'Width',
				'type'  => 'width',
			),
			'padding'             => array(
				'label' => 'Padding',
				'type'  => 'spacing',
			),
			'margin'              => array(
				'label' => 'Margin',
				'type'  => 'spacing',
			),
			'border_width'        => array(
				'label' => 'Border Width',
				'type'  => 'spacing',
			),
			'border_style'        => array(
				'label' => 'Border Style',
				'type'  => 'border_style',
			),
			'border_color'        => array(
				'label' => 'Border Color',
				'type'  => 'color',
			),
			'radius'              => array(
				'label' => 'Border Radius',
				'type'  => 'spacing',
			),
			'link_gap'            => array(
				'label' => 'Link Gap',
				'type'  => 'length',
			),
			'button_size'         => array(
				'label' => 'Link Button Size',
				'type'  => 'length',
			),
			'button_font_size'    => array(
				'label' => 'Link Label Font Size',
				'type'  => 'font_size',
			),
			'button_radius'       => array(
				'label' => 'Link Button Radius',
				'type'  => 'spacing',
			),
			'button_color'        => array(
				'label' => 'Link Icon Color',
				'type'  => 'color',
			),
			'button_background'   => array(
				'label' => 'Link Background Override',
				'type'  => 'color',
			),
			'button_border_width' => array(
				'label' => 'Link Border Width',
				'type'  => 'spacing',
			),
			'button_border_style' => array(
				'label' => 'Link Border Style',
				'type'  => 'border_style',
			),
			'button_border_color' => array(
				'label' => 'Link Border Color',
				'type'  => 'color',
			),
			'icon_size'           => array(
				'label' => 'Icon Size',
				'type'  => 'length',
			),
			'hover_opacity'       => array(
				'label' => 'Hover Opacity',
				'type'  => 'opacity',
			),
		);
	}

	/**
	 * Get the default streaming providers.
	 *
	 * @return array Default streaming providers.
	 */
	public static function providers(): array {
		return \MDS\ReleaseStudio\Core\Providers::defaults();
	}

	/** Enqueues the frontend Release Links stylesheet. */
	public static function enqueue_assets(): void {
		wp_enqueue_style( 'mds-release-links-block', MDS_RS_URL . 'css/release-links.css', array( 'dashicons' ), filemtime( MDS_RS_PATH . 'css/release-links.css' ) );
		\MDS\ReleaseStudio\Frontend\Assets::enqueue_font_awesome();
	}

	/**
	 * Renders the enabled audio preview for a release.
	 *
	 * @param int|string $post_id    Release post ID.
	 * @param array      $attributes Release Links block attributes.
	 * @return string Audio markup, or an empty string when unavailable.
	 */
	/**
	 * Renders streaming links and Buy Now buttons for a release.
	 *
	 * @param array      $attributes      Link and style overrides.
	 * @param int|string $context_post_id Post ID to use when no UPC is supplied.
	 * @return string The release links markup, or an empty string.
	 */
	public static function render( $attributes = array(), $context_post_id = 0 ): string {
		$release_id = isset( $attributes['release_id'] ) ? $attributes['release_id'] : ( isset( $attributes['releaseId'] ) ? $attributes['releaseId'] : 0 );
		$upc        = isset( $attributes['upc'] ) ? $attributes['upc'] : '';
		$post       = ReleaseMeta::resolve_source( $release_id, $upc, $context_post_id );
		return $post ? self::render_post( $post, $attributes ) : '';
	}

	/**
	 * Renders the links for an already resolved, readable Release.
	 *
	 * @param WP_Post $post       Resolved Release.
	 * @param array   $attributes Link, audio, and style overrides.
	 * @return string Rendered links and audio.
	 */
	public static function render_post( WP_Post $post, array $attributes ): string {
		$stored = get_post_meta( $post->ID, 'streaming_links', true );
		$links  = json_decode( is_string( $stored ) ? $stored : '', true );
		if ( ! is_array( $links ) ) {
			if ( ! empty( $stored ) ) {
				\MDS\ReleaseStudio\Core\Logger::report_failure( 'Invalid streaming links for release ' . $post->ID );
			}
			$links = array();
		}
		$available = array();
		foreach ( $links as $name => $url ) {
			if ( is_string( $name ) && is_string( $url ) && '' !== esc_url( $url ) ) {
				$available[ $name ] = array(
					'url'   => $url,
					'icon'  => 'fas fa-link',
					'color' => '',
				);
			} elseif ( ! empty( $url ) ) {
				\MDS\ReleaseStudio\Core\Logger::report_failure( 'Invalid streaming link for release ' . $post->ID );
			}
		}
		foreach ( self::providers() as $provider ) {
			if ( ! isset( $provider['name'] ) || ! is_string( $provider['name'] ) ) {
				continue;
			}
			foreach ( $available as $name => &$link ) {
				$provider_key = strtolower( preg_replace( '/[^a-z0-9]+/i', '', (string) $provider['name'] ) ?? '' );
				$link_key     = strtolower( preg_replace( '/[^a-z0-9]+/i', '', (string) $name ) ?? '' );
				if ( '' !== $provider_key && $provider_key === $link_key ) {
					$link['icon']    = ! empty( $provider['icon'] ) ? $provider['icon'] : 'fas fa-link';
					$link['color']   = isset( $provider['color'] ) ? $provider['color'] : '';
					$link['title']   = ! empty( $provider['label'] ) ? (string) $provider['label'] : self::provider_label( (string) $provider['name'] );
					$link['text']    = isset( $provider['text'] ) ? (string) $provider['text'] : '';
					$link['show_text'] = ! isset( $provider['show_text'] ) || ! empty( $provider['show_text'] );
					$link['visible'] = ! isset( $provider['visible'] ) || ! empty( $provider['visible'] );
				}
			}
			unset( $link );
		}
		$extended_providers = array(
			'deezer'   => array(
				'title' => 'Deezer',
				'icon'  => 'fab fa-deezer',
				'color' => '#A238FF',
			),
			'bandcamp' => array(
				'title' => 'Bandcamp',
				'icon'  => 'fab fa-bandcamp',
				'color' => '#1DA0C3',
			),
			'tidal'    => array(
				'title' => 'TIDAL',
				'icon'  => 'fas fa-water',
				'color' => '#000000',
			),
		);
		foreach ( $available as $name => &$link ) {
			$key = strtolower( preg_replace( '/[^a-z0-9]+/i', '', (string) $name ) ?? '' );
			if ( isset( $extended_providers[ $key ] ) ) {
				$link = array_merge( $link, $extended_providers[ $key ] );
			}
		}
		unset( $link );
		$buy_now_links = class_exists( 'MDS\ReleaseStudio\Core\ReleaseModel' ) ? \MDS\ReleaseStudio\Core\ReleaseModel::get_buy_now_links( $post->ID ) : array();
		$buy_url       = class_exists( 'MDS\ReleaseStudio\Core\ReleaseModel' ) ? \MDS\ReleaseStudio\Core\ReleaseModel::get_primary_buy_now_url( $post->ID ) : (string) get_post_meta( $post->ID, 'buy_now_link', true );
		$release_mode  = get_post_meta( $post->ID, 'buy_now_mode', true );
		if ( is_string( $release_mode ) && in_array( $release_mode, array( 'picker', 'direct' ), true ) ) {
			$buy_mode = $release_mode;
		} else {
			$buy_mode = isset( $attributes['buyNowMode'] ) && in_array( $attributes['buyNowMode'], array( 'picker', 'direct' ), true )
				? $attributes['buyNowMode']
				: 'picker';
		}
		/**
		 * Filters how the Buy Now button behaves when multiple media formats exist.
		 *
		 * Extensions (such as MDS WooCommerce Integration) can return `'direct'`
		 * when a unified White-Label product URL handles format selection.
		 *
		 * @since 1.1.0
		 * @param string $buy_mode      Display mode (`picker` or `direct`).
		 * @param int    $post_id       Release post ID.
		 * @param array  $buy_now_links Normalized Buy Now offers for the release.
		 */
		$buy_mode      = (string) apply_filters( 'mds_rs_buy_now_display_mode', $buy_mode, $post->ID, $buy_now_links );
		$use_buy_modal = 'picker' === $buy_mode && count( $buy_now_links ) >= 2;
		$buy_dialog_id = $use_buy_modal ? 'mds-buy-now-dialog-' . $post->ID : '';

		if ( '' !== $buy_url && '' !== esc_url( $buy_url ) ) {
			$available['__buy_now'] = array(
				'url'   => $buy_url,
				'icon'  => 'fas fa-cart-shopping',
				'color' => '',
				'text'  => '',
			);
		}
		$provider_ordered = array();
		foreach ( self::providers() as $provider ) {
			$provider_name = (string) ( $provider['name'] ?? '' );
			$provider_key  = strtolower( preg_replace( '/[^a-z0-9]+/i', '', $provider_name ) ?? '' );
			foreach ( $available as $name => $link ) {
				$link_key = strtolower( preg_replace( '/[^a-z0-9]+/i', '', (string) $name ) ?? '' );
				if ( '' !== $provider_key && $provider_key === $link_key && ! array_key_exists( $name, $provider_ordered ) ) {
					$provider_ordered[ $name ] = $link;
				}
			}
		}
		foreach ( $available as $name => $link ) {
			if ( ! array_key_exists( $name, $provider_ordered ) ) {
				$provider_ordered[ $name ] = $link;
			}
		}
		$available = $provider_ordered;
		$ordered   = array();
		$overrides = isset( $attributes['items'] ) && is_array( $attributes['items'] ) ? $attributes['items'] : array();
		foreach ( $overrides as $item ) {
			if ( ! is_array( $item ) || empty( $item['name'] ) || ! is_string( $item['name'] ) ) {
				\MDS\ReleaseStudio\Core\Logger::diagnostic( 'Invalid Release Links provider override.' );
				continue;
			}
			foreach ( $available as $name => $link ) {
				if ( 0 !== strcasecmp( $item['name'], $name ) || array_key_exists( $name, $ordered ) ) {
					continue;
				}
				if ( ! isset( $item['enabled'] ) || $item['enabled'] ) {
					foreach ( array( 'icon', 'title' ) as $key ) {
						if ( isset( $item[ $key ] ) && is_string( $item[ $key ] ) && '' !== trim( $item[ $key ] ) ) {
							$link[ $key ] = $item[ $key ];
						}
					}
					$ordered[ $name ] = $link;
				} else {
					$ordered[ $name ] = null;
				}
				break;
			}
		}
		foreach ( $available as $name => $link ) {
			if ( ! array_key_exists( $name, $ordered ) ) {
				$ordered[ $name ] = $link;
			}
		}
		$new_tab = ! isset( $attributes['newTab'] ) || $attributes['newTab'];
		$output  = '';
		foreach ( $ordered as $name => $link ) {
			if ( ! $link || ( isset( $link['visible'] ) && ! $link['visible'] ) ) {
				continue;
			}
			$label = '__buy_now' === $name ? __( 'Buy Now', 'mds-release-studio' ) : self::provider_label( $name );
			$title = isset( $link['title'] ) && is_string( $link['title'] ) && '' !== $link['title'] ? $link['title'] : $label;
			$icon  = isset( $link['icon'] ) && is_string( $link['icon'] ) ? trim( $link['icon'] ) : '';
			if ( ! preg_match( '/^(?:dashicons dashicons-[a-z0-9-]+|(?:fa[srbl]|fa-(?:solid|regular|brands|light)) fa-[a-z0-9-]+)$/D', $icon ) ) {
				\MDS\ReleaseStudio\Core\Logger::diagnostic( 'Invalid Release Links icon for ' . $label );
				$icon = 'fas fa-link';
			}
			$color      = isset( $link['color'] ) ? ReleaseMeta::valid_style( $link['color'], 'color' ) : '';
			$text_color = isset( $link['text'] ) ? ReleaseMeta::valid_style( $link['text'], 'color' ) : '';
			$text_color = '' === $text_color && '' !== $color ? self::contrast_text_color( $color ) : $text_color;
			$label_class = 'mds-release-links__label' . ( isset( $link['show_text'] ) && ! $link['show_text'] ? ' screen-reader-text' : '' );
			if ( '' === $color && ! empty( $link['color'] ) ) {
				\MDS\ReleaseStudio\Core\Logger::diagnostic( 'Invalid Release Links provider color for ' . $label );
			}
			$modal_attrs = ( '__buy_now' === $name && $use_buy_modal )
				? ' data-mds-buy-now-modal="' . esc_attr( $buy_dialog_id ) . '" aria-haspopup="dialog" aria-controls="' . esc_attr( $buy_dialog_id ) . '"'
				: '';
			$classes     = 'mds-release-links__link' . ( '__buy_now' === $name ? ' mds-release-links__link--buy' : '' );
			$output     .= '<a class="' . esc_attr( $classes ) . '" href="' . esc_url( $link['url'] ) . '" aria-label="' . esc_attr( $title ) . '" title="' . esc_attr( $title ) . '"' .
				( $new_tab ? ' target="_blank" rel="noopener noreferrer"' : '' ) .
				( $color || $text_color ? ' style="' . ( $color ? '--mds-links-provider-background:' . esc_attr( $color ) . ';' : '' ) . ( $text_color ? '--mds-links-provider-text:' . esc_attr( $text_color ) . ';' : '' ) . '"' : '' ) .
				$modal_attrs .
				'><i class="' . esc_attr( $icon ) . '" aria-hidden="true"></i><span class="' . esc_attr( $label_class ) . '">' . esc_html( $title ) . '</span></a>';
		}
		$modal_html = '';
		if ( $use_buy_modal && ! empty( $ordered['__buy_now'] ) ) {
			if ( function_exists( 'wp_enqueue_script' ) && defined( 'MDS_RS_URL' ) && defined( 'MDS_RS_PATH' ) && is_readable( MDS_RS_PATH . 'js/buy-now-modal.js' ) ) {
				wp_enqueue_script( 'mds-buy-now-modal', MDS_RS_URL . 'js/buy-now-modal.js', array(), filemtime( MDS_RS_PATH . 'js/buy-now-modal.js' ), true );
			}
			$items_html = '';
			foreach ( $buy_now_links as $offer ) {
				$offer_icon = isset( $offer['icon'] ) && is_string( $offer['icon'] ) ? trim( $offer['icon'] ) : '';
				if ( ! preg_match( '/^(?:dashicons dashicons-[a-z0-9-]+|(?:fa[srbl]|fa-(?:solid|regular|brands|light)) fa-[a-z0-9-]+)$/D', $offer_icon ) ) {
					$offer_icon = 'fas fa-cart-shopping';
				}
				$store_html  = ! empty( $offer['store'] )
					? '<span class="mds-buy-now-dialog__store">' . esc_html( (string) $offer['store'] ) . '</span>'
					: '';
				$items_html .= '<li><a class="mds-buy-now-dialog__option" href="' . esc_url( (string) $offer['url'] ) . '"' .
					( $new_tab ? ' target="_blank" rel="noopener noreferrer"' : '' ) . '>' .
					'<span class="mds-buy-now-dialog__icon"><i class="' . esc_attr( $offer_icon ) . '" aria-hidden="true"></i></span>' .
					'<span class="mds-buy-now-dialog__text"><span class="mds-buy-now-dialog__format">' . esc_html( (string) $offer['label'] ) . '</span>' . $store_html . '</span>' .
					'<span class="mds-buy-now-dialog__cta">' . esc_html__( 'Buy', 'mds-release-studio' ) . ' →</span>' .
					'</a></li>';
			}
			$modal_html = '<dialog id="' . esc_attr( $buy_dialog_id ) . '" class="mds-buy-now-dialog" aria-labelledby="' . esc_attr( $buy_dialog_id . '-title' ) . '">' .
				'<div class="mds-buy-now-dialog__header">' .
				'<h3 id="' . esc_attr( $buy_dialog_id . '-title' ) . '" class="mds-buy-now-dialog__title">' . esc_html__( 'Choose a Format', 'mds-release-studio' ) . '</h3>' .
				'<button type="button" class="mds-buy-now-dialog__close" aria-label="' . esc_attr__( 'Close', 'mds-release-studio' ) . '">&times;</button>' .
				'</div>' .
				'<ul class="mds-buy-now-dialog__list">' . $items_html . '</ul>' .
				'</dialog>';
		}
		if ( '' === $output ) {
			return '';
		}
		self::enqueue_assets();
		$style = ReleaseMeta::style_attribute( isset( $attributes['styles'] ) ? $attributes['styles'] : array(), self::style_fields(), 'links' );
		return '<section class="mds-release-links" aria-label="' . esc_attr__( 'Listen and buy this release', 'mds-release-studio' ) . '"' . ( $style ? ' style="' . esc_attr( $style ) . '"' : '' ) . '>' .
			'<div class="mds-release-links__buttons">' . $output . '</div>' .
			$modal_html . '</section>';
	}

	/**
	 * Choose readable text for a provider color.
	 *
	 * @param string $color Hex provider color.
	 * @return string
	 */
	private static function contrast_text_color( string $color ): string {
		$hex = ltrim( $color, '#' );
		if ( ! preg_match( '/^(?:[0-9a-f]{3}|[0-9a-f]{6})$/iD', $hex ) ) {
			return '';
		}
		$rgb       = 3 === strlen( $hex )
			? array_map( static fn( string $part ): int => hexdec( str_repeat( $part, 2 ) ), str_split( $hex ) )
			: array_map( 'hexdec', str_split( $hex, 2 ) );
		$linear    = array_map(
			static function ( int $channel ): float {
				$value = $channel / 255;
				return $value <= 0.03928 ? $value / 12.92 : ( ( $value + 0.055 ) / 1.055 ) ** 2.4;
			},
			$rgb
		);
		$luminance = ( 0.2126 * $linear[0] ) + ( 0.7152 * $linear[1] ) + ( 0.0722 * $linear[2] );
		return ( $luminance + 0.05 ) / 0.05 >= 4.5 ? '#111827' : '#ffffff';
	}

	/**
	 * Returns a fan-facing label for stored provider identifiers.
	 *
	 * @param string $name Stored provider key or display name.
	 * @return string Display label.
	 */
	private static function provider_label( string $name ): string {
		$labels = array(
			'applemusic'   => 'Apple Music',
			'amazonmusic'  => 'Amazon Music',
			'youtubemusic' => 'YouTube Music',
			'soundcloud'   => 'SoundCloud',
			'spotify'      => 'Spotify',
			'deezer'       => 'Deezer',
			'bandcamp'     => 'Bandcamp',
			'tidal'        => 'TIDAL',
		);
		$key    = strtolower( preg_replace( '/[^a-z0-9]+/i', '', $name ) ?? '' );
		return $labels[ $key ] ?? ucwords( str_replace( array( '_', '-' ), ' ', $name ) );
	}
}
