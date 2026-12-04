<?php
/**
 * Registers the Elementor dynamic tag for release metadata.
 *
 * @package MDS\ReleaseManager
 */

declare(strict_types=1);

namespace MDS\ReleaseManager\Integrations\Elementor;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Exposes release metadata as an Elementor dynamic tag.
 *
 * @since 0.9.0
 */
class ReleaseMetaTag extends \Elementor\Core\DynamicTags\Data_Tag {

	/**
	 * Returns the dynamic tag identifier.
	 *
	 * @since 0.9.0
	 * @return string The dynamic tag identifier.
	 */
	public function get_name() {
		return 'mds_release_meta';
	}

	/**
	 * Returns the dynamic tag title.
	 *
	 * @since 0.9.0
	 * @return string The dynamic tag title.
	 */
	public function get_title() {
		return 'Release Metadata';
	}

	/**
	 * Returns the Elementor group for the dynamic tag.
	 *
	 * @since 0.9.0
	 * @return string The Elementor group identifier.
	 */
	public function get_group() {
		return 'post';
	}

	/**
	 * Returns the categories supported by the dynamic tag.
	 *
	 * @since 0.9.0
	 * @return string[] The supported dynamic tag categories.
	 */
	public function get_categories() {
		return array(
			\Elementor\Modules\DynamicTags\Module::TEXT_CATEGORY,
			\Elementor\Modules\DynamicTags\Module::URL_CATEGORY,
			\Elementor\Modules\DynamicTags\Module::IMAGE_CATEGORY,
		);
	}

	/**
	 * Registers the metadata selector control.
	 *
	 * @since 0.9.0
	 */
	protected function register_controls() {
		$this->add_control(
			'mds_meta_key',
			array(
				'label'   => 'Select Field',
				'type'    => \Elementor\Controls_Manager::SELECT,
				'options' => array(
					'upc_ean'              => 'UPC/EAN',
					'release_year'         => 'Release Year (Derived)',
					'record_label'         => 'Record Label',
					'distributor'          => 'Distributor',
					'release_type'         => 'Release Type',
					'release_media_format' => 'Media Formats',
					'release_tags'         => 'Release Tags',
					'buy_now_link'         => 'Buy Now Link (Primary)',
					'featured_image_url'   => 'Featured Image URL',
					'stream_Spotify'       => 'Spotify Link',
					'stream_Apple Music'   => 'Apple Music Link',
					'stream_Amazon Music'  => 'Amazon Music Link',
					'stream_YouTube Music' => 'YouTube Music Link',
					'stream_Soundcloud'    => 'Soundcloud Link',
				),
			)
		);
	}

	/**
	 * Returns the selected release metadata value.
	 *
	 * @since 0.9.0
	 * @param array $options Dynamic tag options.
	 * @return mixed The selected metadata value, which can include structured image data.
	 */
	public function get_value( array $options = array() ) {
		$key = $this->get_settings( 'mds_meta_key' );
		if ( empty( $key ) ) {
			return '';
		}

		$post_id = get_the_ID();
		if ( ! $post_id ) {
			return '';
		}

		if ( 0 === strpos( $key, 'stream_' ) ) {
			$provider = str_replace( 'stream_', '', $key );
			$json     = get_post_meta( $post_id, 'streaming_links', true );
			$links    = is_string( $json ) && '' !== $json ? json_decode( $json, true ) : array();
			return is_array( $links ) && isset( $links[ $provider ] ) ? $links[ $provider ] : '';
		}

		if ( 'release_type' === $key || 'release_format' === $key ) {
			$format = \MDS\ReleaseManager\Core\ReleaseModel::format_name( $post_id );
			if ( is_wp_error( $format ) ) {
				\MDS\ReleaseManager\Core\Logger::report_failure( 'Release ' . $post_id . ': ' . $format->get_error_message() );
				return '';
			}
			return $format;
		}

		if ( 'release_media_format' === $key ) {
			$terms = wp_get_post_terms( $post_id, 'release_media_format', array( 'fields' => 'names' ) );
			return ! is_wp_error( $terms ) && ! empty( $terms ) ? implode( ', ', $terms ) : '';
		}

		if ( 'buy_now_link' === $key ) {
			return \MDS\ReleaseManager\Core\ReleaseModel::get_primary_buy_now_url( (int) $post_id );
		}

		if ( 'release_tags' === $key ) {
			$tags = get_post_meta( $post_id, 'release_tags', true );
			if ( $tags ) {
				return $tags;
			}

			$terms = wp_get_post_terms( $post_id, 'release_tag', array( 'fields' => 'names' ) );
			return ! is_wp_error( $terms ) && ! empty( $terms ) ? implode( ', ', $terms ) : $tags;
		}

		if ( 'release_year' === $key ) {
			$date = get_post_field( 'post_date', $post_id );
			return ( ! empty( $date ) && '0000-00-00 00:00:00' !== $date ) ? gmdate( 'Y', strtotime( $date ) ) : '';
		}

		if ( 'featured_image_url' === $key ) {
			$image = get_post_meta( $post_id, 'featured_image_url', true );
			return array(
				'id'  => '',
				'url' => $image ? $image : '',
			);
		}

		$allowed_meta_keys = array( 'upc_ean', 'record_label', 'distributor', 'audio_preview_url', 'artist_contact' );
		if ( is_protected_meta( $key, 'post' ) || ! in_array( $key, $allowed_meta_keys, true ) ) {
			return '';
		}

		$value = get_post_meta( $post_id, $key, true );
		return $value ? $value : '';
	}
}
