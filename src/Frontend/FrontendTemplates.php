<?php
/**
 * Renders the plugin's Release fallback content.
 *
 * @package MDS\ReleaseStudio
 */

declare(strict_types=1);

namespace MDS\ReleaseStudio\Frontend;

use WP_Block;
use WP_Post;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Renders fallback content without replacing the theme's Release template.
 *
 * @since 0.9.0
 */
final class FrontendTemplates {

	/**
	 * Registers the fallback content and Artist template hooks.
	 *
	 * @since 0.9.0
	 */
	public static function register_hooks(): void {
		add_action( 'wp_enqueue_scripts', array( self::class, 'enqueue_release_fallback_assets' ) );
		add_action( 'enqueue_block_assets', array( self::class, 'enqueue_artist_assets' ) );
		add_filter( 'the_content', array( self::class, 'filter_release_content' ), 20 );
		add_filter( 'the_content', array( self::class, 'filter_artist_content' ), 20 );
		add_filter( 'post_thumbnail_html', array( self::class, 'filter_release_featured_image' ), 10, 2 );
		add_filter( 'render_block', array( self::class, 'filter_release_author_group' ), 20, 3 );
		add_filter( 'template_include', array( self::class, 'maybe_use_catalog_archive_template' ), 20 );
		add_filter( 'get_the_archive_title', array( self::class, 'filter_release_archive_title' ), 15 );
		add_filter( 'document_title_parts', array( self::class, 'filter_release_archive_document_title' ), 15 );
	}

	/**
	 * Inherits the Designated Archive Page's title on the Release archive view.
	 *
	 * @since 2.2.0
	 * @param string $title Default archive title.
	 * @return string Archive title.
	 */
	public static function filter_release_archive_title( string $title ): string {
		if ( ! is_post_type_archive( 'release' ) ) {
			return $title;
		}
		$page_id = TemplateDefaults::get_archive_page_id();
		if ( $page_id > 0 && 'publish' === get_post_status( $page_id ) ) {
			$page_title = get_the_title( $page_id );
			if ( '' !== $page_title ) {
				return $page_title;
			}
		}
		return $title;
	}

	/**
	 * Inherits the Designated Archive Page's title in the `<title>` document tag.
	 *
	 * @since 2.2.0
	 * @param array<string, string> $parts Document title parts.
	 * @return array<string, string> Filtered document title parts.
	 */
	public static function filter_release_archive_document_title( array $parts ): array {
		if ( ! is_post_type_archive( 'release' ) ) {
			return $parts;
		}
		$page_id = TemplateDefaults::get_archive_page_id();
		if ( $page_id > 0 && 'publish' === get_post_status( $page_id ) ) {
			$page_title = get_the_title( $page_id );
			if ( '' !== $page_title ) {
				$parts['title'] = $page_title;
			}
		}
		return $parts;
	}

	/**
	 * Optionally renders the Release Archive template on Classic/Hybrid themes when enabled.
	 *
	 * On Block Themes (WordPress 6.7+ / 7.x), `BlockTemplates` registers the native
	 * `mds-release-studio//archive-release` template directly in the Site Editor.
	 *
	 * @since 2.1.0
	 * @param string $template Resolved theme template path.
	 * @return string Template path.
	 */
	public static function maybe_use_catalog_archive_template( string $template ): string {
		if ( is_admin() || ! is_post_type_archive( 'release' ) ) {
			return $template;
		}
		$archive = TemplateDefaults::get( 'archive' );
		if ( function_exists( 'wp_is_block_theme' ) && wp_is_block_theme() && function_exists( 'register_block_template' ) ) {
			return $template;
		}
		$custom = MDS_RS_PATH . 'templates/archive-release-catalog.php';
		return file_exists( $custom ) ? $custom : $template;
	}

	/** Enqueues fallback styles for eligible Artist pages. */
	public static function enqueue_artist_assets(): void {
		\MDS\ReleaseStudio\Core\TemplateLoader::enqueue_editable_style( 'mds-discography', 'css/artist-fallback.css' );
		$script = 'js/artist-frontend.js';
		if ( file_exists( MDS_RS_PATH . $script ) ) {
			wp_enqueue_script( 'mds-rs-artist-frontend', MDS_RS_URL . $script, array(), (string) filemtime( MDS_RS_PATH . $script ), true );
		}
	}

	/**
	 * Wraps eligible Artist content in the fallback template.
	 *
	 * @param string $content The filtered post content.
	 * @return string The content with fallback components, when applicable.
	 */
	public static function filter_artist_content( $content ) {
		static $rendering = false;
		if ( $rendering ) {
			return $content;
		}
		$post = self::get_fallback_artist_post();
		if ( ! $post ) {
			return $content;
		}
		$rendering = true;
		try {
			$tpl             = TemplateDefaults::get( 'artist' );
			$visited_blocks  = array();
			$has_discography = self::content_has_component( $post->post_content, 'mds-rs/artist-discography', 'artist-discography', $visited_blocks );
			$show_portrait   = ! empty( $tpl['show_portrait'] );
			$show_discog     = ! empty( $tpl['show_discography'] );
			$show_contact    = ! empty( $tpl['show_contact'] );
			$args            = array(
				'content'             => $content,
				'image'               => $show_portrait ? wp_get_attachment_image(
					get_post_thumbnail_id( $post->ID ),
					'large',
					false,
					array(
						'class' => 'mds-artist-fallback__image',
						'alt'   => get_the_title( $post->ID ),
					)
				) : '',
				'discography'         => ( $show_discog && ! $has_discography ) ? self::render_fallback_block( 'mds-rs/artist-discography', array( 'artistId' => $post->ID ) ) : '',
				'discography_heading' => (string) ( $tpl['discography_heading'] ?? '' ),
				'contact'             => $show_contact ? get_post_meta( $post->ID, 'artist_contact', true ) : '',
				'contact_heading'     => (string) ( $tpl['contact_heading'] ?? __( 'Contact Information', 'mds-release-studio' ) ),
				'website_url'         => (string) get_post_meta( $post->ID, 'artist_homepage_url', true ),
				'store_url'           => (string) get_post_meta( $post->ID, 'artist_default_store_url', true ),
				'booking_email'       => (string) get_post_meta( $post->ID, 'artist_booking_email', true ),
				'layout'              => (string) ( $tpl['layout'] ?? 'stacked' ),
				'section_order'       => (string) ( $tpl['section_order'] ?? 'discography_first' ),
				'style'               => TemplateDefaults::get_artist_style_attribute(),
			);
			return \MDS\ReleaseStudio\Core\TemplateLoader::render( 'templates/artist-fallback.php', $args );
		} finally {
			$rendering = false;
		}
	}

	/**
	 * Finds the Artist post eligible for fallback rendering.
	 *
	 * @return WP_Post|false The eligible Artist, or false.
	 */
	private static function get_fallback_artist_post(): WP_Post|false {
		if ( is_admin() || is_feed() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) || ! is_singular( 'artist' ) || ! in_the_loop() || ! is_main_query() ) {
			return false;
		}
		$post = get_post();
		if ( ! $post instanceof WP_Post || 'artist' !== $post->post_type || \MDS\ReleaseStudio\Core\BuilderDetection::detect_builder( $post->ID ) ) {
			return false;
		}
		return $post;
	}

	/**
	 * Enqueues the fallback stylesheet before the theme renders its header.
	 *
	 * @since 0.9.0
	 */
	public static function enqueue_release_fallback_assets(): void {
		$post_id = get_queried_object_id();
		if (
			! is_singular( 'release' )
			|| is_admin()
			|| ! $post_id
			|| '' !== ArtistRouting::resolve_release_redirect( $post_id )
			|| \MDS\ReleaseStudio\Core\BuilderDetection::detect_builder( $post_id )
		) {
			return;
		}

		\MDS\ReleaseStudio\Core\TemplateLoader::enqueue_editable_style( 'mds-release-fallback', 'css/release-fallback.css' );
	}

	/**
	 * Adds the default Release fallback components to the main singular content.
	 *
	 * @since 0.9.0
	 * @param string $content The filtered post content.
	 * @return string The content with fallback components, when applicable.
	 */
	public static function filter_release_content( $content ) {
		static $rendering = false;
		if ( $rendering ) {
			return $content;
		}
		$post = self::get_fallback_release_post();
		if ( ! $post instanceof WP_Post ) {
			return $content;
		}

		$rendering = true;
		try {
			$tpl            = TemplateDefaults::get( 'release' );
			$visited_blocks = array();
			$has_meta       = self::content_has_component( $post->post_content, 'mds-rs/release-meta', 'release-meta', $visited_blocks );
			$visited_blocks = array();
			$has_player     = self::content_has_component( $post->post_content, 'mds-rs/release-player', 'release-player', $visited_blocks );
			$visited_blocks = array();
			$has_links      = self::content_has_component( $post->post_content, 'mds-rs/release-links', 'release-links', $visited_blocks );
			$layout         = (string) ( $tpl['layout'] ?? 'split' );
			if ( ! in_array( $layout, array( 'split', 'stacked' ), true ) ) {
				$layout = 'split';
			}

			$args = array(
				'content'         => $content,
				'image'           => ! empty( $tpl['show_image'] ) ? self::get_release_image( $post ) : '',
				'layout'          => $layout,
				'image_position'  => (string) ( $tpl['image_position'] ?? 'left' ),
				'sticky_image'    => ! empty( $tpl['sticky_image'] ),
				'mobile_order'    => (string) ( $tpl['mobile_order'] ?? 'image_first' ),
				'component_order' => TemplateDefaults::normalize_release_component_order( $tpl['component_order'] ?? null ),
				'style'           => TemplateDefaults::get_release_style_attribute(),
				'meta_html'       => ( ! empty( $tpl['show_meta'] ) && ! $has_meta ) ? self::render_fallback_block( 'mds-rs/release-meta', array( 'releaseId' => $post->ID ) ) : '',
				'player_html'     => ( ! empty( $tpl['show_player'] ) && ! $has_player ) ? self::render_basic_audio( $post->ID ) : '',
				'links_html'      => ( ! empty( $tpl['show_links'] ) && ! $has_links ) ? self::render_fallback_block( 'mds-rs/release-links', array( 'releaseId' => $post->ID ) ) : '',
			);

			return \MDS\ReleaseStudio\Core\TemplateLoader::render( 'templates/release-fallback.php', $args );
		} finally {
			$rendering = false;
		}
	}

	/**
	 * Renders an automatic component with the same defaults and block supports as an inserted block.
	 *
	 * @param string               $name       Registered block name.
	 * @param array<string, mixed> $attributes Block attributes.
	 * @return string Rendered block HTML.
	 */
	private static function render_fallback_block( string $name, array $attributes ): string {
		return render_block(
			array(
				'blockName'    => $name,
				'attrs'        => $attributes,
				'innerBlocks'  => array(),
				'innerHTML'    => '',
				'innerContent' => array(),
			)
		);
	}

	/**
	 * Render the baseline WordPress-native audio preview.
	 *
	 * @param int $post_id Release post ID.
	 * @return string
	 */
	private static function render_basic_audio( int $post_id ): string {
		$audio_url = esc_url( (string) get_post_meta( $post_id, 'audio_preview_url', true ) );
		if ( '' === $audio_url ) {
			return '';
		}
		return sprintf(
			'<audio class="mds-release-audio" controls preload="metadata" src="%s"></audio>',
			$audio_url
		);
	}

	/**
	 * Removes theme author blocks and the Twenty Twenty-Five byline pattern.
	 *
	 * @since 0.9.0
	 * @param string   $block_content The rendered block HTML.
	 * @param array    $block         The parsed block.
	 * @param WP_Block $instance      The rendered block instance.
	 * @return string The block HTML, or an empty string for the byline.
	 */
	public static function filter_release_author_group( $block_content, $block, $instance ) {
		if (
			is_admin()
			|| is_feed()
			|| doing_filter( 'the_content' )
			|| ( defined( 'REST_REQUEST' ) && REST_REQUEST )
			|| ! is_singular( array( 'release', 'artist' ) )
			|| ! is_array( $block )
			|| (
				! in_array( $block['blockName'], array( 'core/post-author-name', 'core/post-author' ), true )
				&& ! self::is_theme_byline( $block )
			)
		) {
			return $block_content;
		}

		$post_id = get_queried_object_id();
		if (
			\MDS\ReleaseStudio\Core\BuilderDetection::detect_builder( $post_id )
			|| (
				$instance instanceof WP_Block
				&& isset( $instance->context['postId'] )
				&& absint( $instance->context['postId'] ) !== $post_id
			)
		) {
			return $block_content;
		}

		return '';
	}

	/**
	 * Identifies the theme's complete byline, including its text labels.
	 *
	 * @param array $block The parsed block.
	 * @return bool Whether this is the Twenty Twenty-Five byline pattern.
	 */
	private static function is_theme_byline( $block ): bool {
		if ( 'twentytwentyfive' !== get_template() || 'core/group' !== $block['blockName'] || ! isset( $block['innerBlocks'] ) || 4 !== count( $block['innerBlocks'] ) ) {
			return false;
		}

		$children = $block['innerBlocks'];
		if (
			'core/paragraph' !== $children[0]['blockName']
			|| 'core/post-author-name' !== $children[1]['blockName']
			|| 'core/paragraph' !== $children[2]['blockName']
			|| 'core/post-terms' !== $children[3]['blockName']
			|| 'category' !== ( isset( $children[3]['attrs']['term'] ) ? $children[3]['attrs']['term'] : '' )
		) {
			return false;
		}

		// Compare against the theme's translations, not the plugin's translations.
		// phpcs:ignore WordPress.WP.I18n.TextDomainMismatch -- This text is rendered by Twenty Twenty-Five.
		$written_by = __( 'Written by ', 'twentytwentyfive' );
		// phpcs:ignore WordPress.WP.I18n.TextDomainMismatch -- This text is rendered by Twenty Twenty-Five.
		$in = __( 'in', 'twentytwentyfive' );

		return trim( wp_strip_all_tags( $children[0]['innerHTML'] ) ) === trim( $written_by )
			&& trim( wp_strip_all_tags( $children[2]['innerHTML'] ) ) === trim( $in );
	}

	/**
	 * Hides the theme's own thumbnail when the fallback renders that image.
	 *
	 * @since 0.9.0
	 * @param string $html The theme-generated thumbnail markup.
	 * @param int    $post_id The post ID.
	 * @return string The thumbnail markup, or an empty string when duplicated.
	 */
	public static function filter_release_featured_image( $html, $post_id ) {
		$artist = self::get_fallback_artist_post();
		if ( $artist && absint( $post_id ) === $artist->ID ) {
			$artist_tpl = TemplateDefaults::get( 'artist' );
			if ( ! empty( $artist_tpl['show_portrait'] ) && wp_get_attachment_image( get_post_thumbnail_id( $post_id ), 'large' ) ) {
				return '';
			}
			return $html;
		}
		$post = self::get_fallback_release_post( $post_id );
		if ( ! $post instanceof WP_Post || '' === $html ) {
			return $html;
		}
		$release_tpl = TemplateDefaults::get( 'release' );
		if ( empty( $release_tpl['show_image'] ) || '' === self::get_release_image( $post ) ) {
			return $html;
		}

		return '';
	}

	/**
	 * Resolves the Release only when fallback composition is permitted.
	 *
	 * @param int $post_id Optional post ID being filtered.
	 * @return WP_Post|false The eligible Release, or false.
	 */
	private static function get_fallback_release_post( $post_id = 0 ): WP_Post|false {
		if (
			is_admin()
			|| is_feed()
			|| ( defined( 'REST_REQUEST' ) && REST_REQUEST )
			|| ! is_singular( 'release' )
			|| ! in_the_loop()
			|| ! is_main_query()
		) {
			return false;
		}

		$post = get_post();
		if (
			! $post instanceof WP_Post
			|| 'release' !== $post->post_type
			|| ( $post_id && absint( $post_id ) !== $post->ID )
			|| '' !== ArtistRouting::resolve_release_redirect( $post->ID )
			|| \MDS\ReleaseStudio\Core\BuilderDetection::detect_builder( $post->ID )
		) {
			return false;
		}

		return $post;
	}

	/**
	 * Checks post content and referenced synced patterns for an existing component.
	 *
	 * @param string $content        The serialized post content.
	 * @param string $block_name     The registered block name.
	 * @param string $shortcode_name The shortcode name.
	 * @param array  $visited_blocks  Referenced synced patterns already inspected.
	 * @return bool Whether the component is already present.
	 */
	private static function content_has_component( $content, string $block_name, string $shortcode_name, array &$visited_blocks ): bool {
		if ( has_block( $block_name, $content ) || has_shortcode( $content, $shortcode_name ) ) {
			return true;
		}
		if ( false === strpos( $content, '<!-- wp:block ' ) ) {
			return false;
		}

		return self::block_tree_has_component(
			parse_blocks( $content ),
			$block_name,
			$shortcode_name,
			$visited_blocks
		);
	}

	/**
	 * Searches nested blocks for synced patterns containing the component.
	 *
	 * @param array  $blocks         The parsed block tree.
	 * @param string $block_name     The registered block name.
	 * @param string $shortcode_name The shortcode name.
	 * @param array  $visited_blocks  Referenced synced patterns already inspected.
	 * @return bool Whether the component is already present.
	 */
	private static function block_tree_has_component( array $blocks, string $block_name, string $shortcode_name, array &$visited_blocks ): bool {
		foreach ( $blocks as $block ) {
			if ( 'core/block' !== $block['blockName'] || empty( $block['attrs']['ref'] ) ) {
				if (
					! empty( $block['innerBlocks'] )
					&& self::block_tree_has_component( $block['innerBlocks'], $block_name, $shortcode_name, $visited_blocks )
				) {
					return true;
				}
				continue;
			}

			$reference = absint( $block['attrs']['ref'] );
			if ( $reference && ! isset( $visited_blocks[ $reference ] ) ) {
				$visited_blocks[ $reference ] = true;
				$reusable_block               = get_post( $reference );
				if (
					$reusable_block instanceof WP_Post
					&& 'wp_block' === $reusable_block->post_type
					&& self::content_has_component( $reusable_block->post_content, $block_name, $shortcode_name, $visited_blocks )
				) {
					return true;
				}
			}
			if (
				! empty( $block['innerBlocks'] )
				&& self::block_tree_has_component( $block['innerBlocks'], $block_name, $shortcode_name, $visited_blocks )
			) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Renders a responsive featured image, preserving the legacy URL fallback.
	 *
	 * @since 0.9.0
	 * @param WP_Post $post The Release post.
	 * @return string The image markup, or an empty string.
	 */
	private static function get_release_image( WP_Post $post ): string {
		$image_url = get_post_meta( $post->ID, 'featured_image_url', true );
		if ( ! is_string( $image_url ) || '' === esc_url( $image_url ) ) {
			$image_url = '';
		}
		$attachment_id = $image_url ? attachment_url_to_postid( $image_url ) : get_post_thumbnail_id( $post->ID );

		if ( $attachment_id ) {
			$image = wp_get_attachment_image(
				$attachment_id,
				'large',
				false,
				array(
					'class' => 'mds-release-fallback__image',
					'sizes' => '(max-width: 767px) 100vw, (max-width: 1200px) 45vw, 540px',
					'alt'   => get_the_title( $post->ID ),
				)
			);
			if ( $image ) {
				return $image;
			}
		}

		if ( '' === $image_url ) {
			$image_url = get_the_post_thumbnail_url( $post->ID, 'large' );
		}
		if ( ! is_string( $image_url ) || '' === esc_url( $image_url ) ) {
			return '';
		}

		return sprintf(
			'<img class="mds-release-fallback__image" src="%1$s" alt="%2$s" loading="lazy" decoding="async">',
			esc_url( $image_url ),
			esc_attr( get_the_title( $post->ID ) )
		);
	}
}
