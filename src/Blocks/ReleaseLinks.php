<?php
/**
 * Shared provider and style configuration for the Release Links Block.
 *
 * @package MDS\ReleaseStudio
 */

declare(strict_types=1);

namespace MDS\ReleaseStudio\Blocks;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Shared provider and style configuration for the Release Links Block.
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
}
