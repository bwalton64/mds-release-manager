<?php
/**
 * Release Manager top-level admin menu and Dashboard landing page.
 *
 * Registers "Release Manager" as the top-level menu with Dashboard as the
 * default landing page at the top of the submenu, attaches Releases, Artists,
 * and Release taxonomies underneath, preserves active menu highlighting via
 * `parent_file` / `submenu_file`, and redirects legacy submenu URLs cleanly.
 *
 * @package   MDS\ReleaseManager
 * @copyright 2026 Musty Dungeon Studios (Walton International Business Group LLC)
 * @license   GPL-3.0-or-later
 * @since     2.2.0
 */

declare(strict_types=1);

namespace MDS\ReleaseManager\Admin;

use MDS\ReleaseManager\Core\BrandIcon;
use MDS\ReleaseManager\Frontend\TemplateDefaults;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Top-level Release Manager admin menu & Dashboard screen controller.
 *
 * @since 2.2.0
 */
final class Dashboard {

	/**
	 * Top-level admin menu & Dashboard page slug.
	 *
	 * @var string
	 */
	public const MENU_SLUG = 'mds-release-manager';

	/**
	 * Registers admin menu, highlighting, and legacy redirect hooks.
	 *
	 * @since 2.2.0
	 */
	public static function register_hooks(): void {
		add_action( 'admin_menu', array( self::class, 'register_menu' ), 5 );
		add_action( 'admin_init', array( self::class, 'redirect_legacy_submenu_urls' ) );
		add_filter( 'parent_file', array( self::class, 'filter_parent_file' ) );
		add_filter( 'submenu_file', array( self::class, 'filter_submenu_file' ), 10, 2 );
	}

	/**
	 * Registers the top-level "Release Manager" menu with Dashboard as the default first submenu.
	 *
	 * @since 2.2.0
	 */
	public static function register_menu(): void {
		add_menu_page(
			__( 'Release Manager', 'mds-release-manager' ),
			__( 'Release Manager', 'mds-release-manager' ),
			'edit_posts',
			self::MENU_SLUG,
			array( self::class, 'render_page' ),
			BrandIcon::data_uri(),
			25
		);

		add_submenu_page(
			self::MENU_SLUG,
			__( 'Release Manager Dashboard', 'mds-release-manager' ),
			__( 'Dashboard', 'mds-release-manager' ),
			'edit_posts',
			self::MENU_SLUG,
			array( self::class, 'render_page' )
		);

		add_submenu_page(
			self::MENU_SLUG,
			__( 'Releases', 'mds-release-manager' ),
			__( 'Releases', 'mds-release-manager' ),
			'edit_posts',
			'edit.php?post_type=release'
		);

		add_submenu_page(
			self::MENU_SLUG,
			__( 'Artists', 'mds-release-manager' ),
			__( 'Artists', 'mds-release-manager' ),
			'edit_posts',
			'edit.php?post_type=artist'
		);

		add_submenu_page(
			self::MENU_SLUG,
			__( 'Types', 'mds-release-manager' ),
			__( 'Types', 'mds-release-manager' ),
			'manage_categories',
			'edit-tags.php?taxonomy=release_type&post_type=release'
		);

		add_submenu_page(
			self::MENU_SLUG,
			__( 'Formats', 'mds-release-manager' ),
			__( 'Formats', 'mds-release-manager' ),
			'manage_categories',
			'edit-tags.php?taxonomy=release_media_format&post_type=release'
		);

		add_submenu_page(
			self::MENU_SLUG,
			__( 'Tags', 'mds-release-manager' ),
			__( 'Tags', 'mds-release-manager' ),
			'manage_categories',
			'edit-tags.php?taxonomy=release_tag&post_type=release'
		);
	}

	/**
	 * Redirects legacy `edit.php?post_type=release&page=mds-release-*` URLs to `admin.php?page=...`.
	 *
	 * @since 2.2.0
	 */
	public static function redirect_legacy_submenu_urls(): void {
		global $pagenow;
		if ( 'edit.php' !== $pagenow ) {
			return;
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only admin navigation redirect.
		$post_type = isset( $_GET['post_type'] ) ? sanitize_key( (string) wp_unslash( $_GET['post_type'] ) ) : '';
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only admin navigation redirect.
		$page = isset( $_GET['page'] ) ? sanitize_key( (string) wp_unslash( $_GET['page'] ) ) : '';

		if ( 'release' === $post_type && 'mds-release-settings' === $page ) {
			wp_safe_redirect( admin_url( 'admin.php?page=' . $page ) );
			exit;
		}
	}

	/**
	 * Keeps the "Release Manager" top-level menu expanded on Release, Artist, and taxonomy screens.
	 *
	 * @since 2.2.0
	 *
	 * @param string $parent_file Current parent menu file.
	 * @return string Filtered parent menu file.
	 */
	public static function filter_parent_file( string $parent_file ): string {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen ) {
			return $parent_file;
		}

		$post_types = apply_filters( 'mds_rm_parent_menu_post_types', array( 'release', 'artist' ) );
		if ( is_array( $post_types ) && in_array( $screen->post_type, $post_types, true ) ) {
			return self::MENU_SLUG;
		}
		if ( in_array( $screen->taxonomy, array( 'release_type', 'release_media_format', 'release_tag' ), true ) ) {
			return self::MENU_SLUG;
		}

		return $parent_file;
	}

	/**
	 * Highlights the exact active submenu item under "Release Manager".
	 *
	 * @since 2.2.0
	 *
	 * @param string|null $submenu_file Current submenu file.
	 * @param string      $parent_file  Current parent menu file.
	 * @return string|null Filtered submenu file.
	 */
	public static function filter_submenu_file( ?string $submenu_file, string $parent_file ): ?string {
		if ( self::MENU_SLUG !== $parent_file ) {
			return $submenu_file;
		}

		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen ) {
			return $submenu_file;
		}

		if ( in_array( $screen->taxonomy, array( 'release_type', 'release_media_format', 'release_tag' ), true ) ) {
			return 'edit-tags.php?taxonomy=' . $screen->taxonomy . '&post_type=release';
		}
		if ( 'artist' === $screen->post_type ) {
			return 'edit.php?post_type=artist';
		}
		if ( 'release' === $screen->post_type ) {
			return 'edit.php?post_type=release';
		}

		return $submenu_file;
	}

	/**
	 * Collects fast KPI metrics, catalog completeness counts, recent releases, and site status.
	 *
	 * @since 2.2.0
	 *
	 * @return array<string, mixed> Serializable dashboard payload.
	 */
	public static function get_data(): array {
		$release_counts = wp_count_posts( 'release' );
		$artist_counts  = wp_count_posts( 'artist' );

		$published_releases = (int) ( $release_counts->publish ?? 0 );
		$draft_releases     = (int) ( $release_counts->draft ?? 0 );
		$published_artists  = (int) ( $artist_counts->publish ?? 0 );
		$post_statuses      = array_diff( array_keys( get_post_stati() ), array( 'auto-draft', 'inherit', 'trash' ) );
		$all_releases       = get_posts(
			array(
				'post_type'              => 'release',
				'post_status'            => $post_statuses,
				'posts_per_page'         => -1,
				'orderby'                => 'modified',
				'order'                  => 'DESC',
				'no_found_rows'          => true,
				'update_post_meta_cache' => true,
				'update_post_term_cache' => false,
			)
		);

		$artist_posts = get_posts(
			array(
				'post_type'      => 'artist',
				'post_status'    => $post_statuses,
				'posts_per_page' => -1,
				'orderby'        => 'title',
				'fields'         => 'ids',
				'order'          => 'DESC',
				'no_found_rows'  => true,
			)
		);

		$released_count    = 0;
		$upcoming_count    = 0;
		$preparation_count = 0;
		$missing_cover     = 0;
		$missing_upc       = 0;
		$missing_artist    = 0;
		$recent            = array();
		$attention         = array();
		$healthy           = array();
		$upcoming          = array();

		foreach ( $all_releases as $post ) {
			$upc           = \MDS\ReleaseManager\Core\ReleaseModel::normalize_upc( get_post_meta( $post->ID, 'upc_ean', true ) );
			$release_date  = (string) get_post_meta( $post->ID, 'release_date', true );
			$release_date  = '' !== $release_date ? $release_date : substr( (string) $post->post_date, 0, 10 );
			$release_state = class_exists( '\MDS\SuiteSdk\Catalog\ReleaseState' )
				? \MDS\SuiteSdk\Catalog\ReleaseState::resolve( $upc, $release_date )
				: ( '' !== $upc ? 'released' : 'preparation' );
			$has_cover     = has_post_thumbnail( $post->ID );
			$has_artist    = '' !== trim( (string) get_post_meta( $post->ID, 'artist_id', true ) );
			$artist_id     = absint( get_post_meta( $post->ID, 'artist_id', true ) );
			$thumb_url     = get_the_post_thumbnail_url( $post->ID, 'thumbnail' );

			if ( 'released' === $release_state || 'upcoming' === $release_state ) {
				++$released_count;
			} else {
				++$preparation_count;
				++$missing_upc;
			}
			if ( 'upcoming' === $release_state ) {
				++$upcoming_count;
				$upcoming[] = array(
					'id'             => 'release-' . $post->ID,
					'artist_id'      => $artist_id,
					'title'          => (string) $post->post_title,
					'dueLabel'       => $release_date,
					'primary_action' => array(
						'label' => __( 'Open Release', 'mds-release-manager' ),
						'url'   => (string) get_edit_post_link( $post->ID, 'raw' ),
					),
				);
			}
			if ( ! $has_cover ) {
				++$missing_cover;
				$attention[] = self::build_attention_item( $post, 'cover', __( 'Add release artwork', 'mds-release-manager' ), __( 'Artwork is needed for presentation and downstream catalog services.', 'mds-release-manager' ), 'attention' );
			}
			if ( ! $has_artist ) {
				++$missing_artist;
				$attention[] = self::build_attention_item( $post, 'artist', __( 'Connect an artist', 'mds-release-manager' ), __( 'Link this release to the correct artist profile.', 'mds-release-manager' ), 'attention' );
			}
			if ( '' === $upc ) {
				$attention[] = self::build_attention_item( $post, 'upc', __( 'Add the UPC / EAN', 'mds-release-manager' ), __( 'A UPC changes this catalog record from in preparation to released.', 'mds-release-manager' ), 'warning' );
			}
			if ( '' !== $upc && $has_cover && $has_artist ) {
				$healthy[] = array(
					'id'         => 'release-ready-' . $post->ID,
					'title'      => sprintf( '%s %s', (string) $post->post_title, __( 'is ready', 'mds-release-manager' ) ),
					'artist_id'  => $artist_id,
					'is_healthy' => true,
				);
			}

			$recent[] = array(
				'id'           => (int) $post->ID,
				'artist_id'    => $artist_id,
				'title'        => (string) $post->post_title,
				'status'       => (string) $post->post_status,
				'releaseState' => $release_state,
				'releaseDate'  => $release_date,
				'year'         => (string) get_the_date( 'Y', $post->ID ),
				'upc'          => $upc,
				'thumbUrl'     => is_string( $thumb_url ) ? $thumb_url : '',
				'editUrl'      => (string) get_edit_post_link( $post->ID, 'raw' ),
				'viewUrl'      => (string) get_permalink( $post->ID ),
			);
		}

		$total_checks = max( 0, count( $all_releases ) * 3 );
		$passed       = max( 0, $total_checks - ( $missing_cover + $missing_upc + $missing_artist ) );
		$health_score = $total_checks > 0 ? (int) round( ( $passed / $total_checks ) * 100 ) : 100;
		$recent       = array_slice( $recent, 0, 5 );
		$upcoming     = array_slice( $upcoming, 0, 5 );
		$attention    = array_values( array_slice( $attention, 0, 12 ) );
		$artists      = array_map(
			static function ( int $artist_id ): array {
				return array(
					'id'   => $artist_id,
					'name' => (string) get_the_title( $artist_id ),
				);
			},
			array_map( 'absint', $artist_posts )
		);

		$archive         = TemplateDefaults::get( 'archive' );
		$archive_page_id = TemplateDefaults::get_archive_page_id();
		$archive_title   = ( $archive_page_id > 0 && 'publish' === get_post_status( $archive_page_id ) )
			? (string) get_the_title( $archive_page_id )
			: __( 'Default (/release/)', 'mds-release-manager' );

		$is_multisite = is_multisite();
		$is_hub       = \MDS\ReleaseManager\Api\ExtensionApi::is_hub();
		$hub_id       = \MDS\ReleaseManager\Api\ExtensionApi::hub_id();

		return array(
			'version'        => MDS_RM_VERSION,
			'canManage'      => current_user_can( 'manage_options' ),
			'counts'         => array(
				'releasesPublished' => $published_releases,
				'releasesDraft'     => $draft_releases,
				'releaseCatalog'    => $released_count,
				'releasesPreparing' => $preparation_count,
				'releasesUpcoming'  => $upcoming_count,
				'artistsPublished'  => $published_artists,
			),
			'completeness'   => array(
				'score'         => $health_score,
				'missingCover'  => $missing_cover,
				'missingUpc'    => $missing_upc,
				'missingArtist' => $missing_artist,
			),
			'recentReleases' => $recent,
			'artists'        => $artists,
			'portal'         => array(
				'nextAction'   => $attention[0] ?? null,
				'activeRecord' => $recent[0] ?? null,
				'upcoming'     => $upcoming,
				'attention'    => $attention,
				'healthy'      => $healthy,
				'recent'       => $recent,
			),
			'archive'        => array(
				'enabled'     => ! empty( $archive['enabled'] ),
				'pageId'      => $archive_page_id,
				'pageTitle'   => $archive_title,
				'url'         => (string) get_post_type_archive_link( 'release' ),
				'editPageUrl' => $archive_page_id > 0 ? (string) get_edit_post_link( $archive_page_id, 'raw' ) : '',
			),
			'multisite'      => array(
				'isMultisite' => $is_multisite,
				'isHub'       => $is_hub,
				'hubId'       => $hub_id,
			),
			'urls'           => array(
				'addRelease'  => admin_url( 'post-new.php?post_type=release' ),
				'addArtist'   => admin_url( 'post-new.php?post_type=artist' ),
				'allReleases' => admin_url( 'edit.php?post_type=release' ),
				'allArtists'  => admin_url( 'edit.php?post_type=artist' ),
				'settings'    => admin_url( 'admin.php?page=mds-release-settings' ),
			),
		);
	}

	/**
	 * Build a plain-language attention contribution for Studio Home.
	 *
	 * @param \WP_Post $post        Release post.
	 * @param string   $condition   Stable condition identifier.
	 * @param string   $title       User-facing title.
	 * @param string   $description User-facing explanation.
	 * @param string   $severity    Contribution severity.
	 * @return array<string, mixed> Normalized attention contribution.
	 */
	private static function build_attention_item( \WP_Post $post, string $condition, string $title, string $description, string $severity ): array {
		$item = array(
			'id'             => 'release-' . $post->ID . '-' . $condition,
			'audience'       => 'artist',
			'scope'          => 'release',
			'severity'       => $severity,
			'title'          => sprintf( '%s: %s', (string) $post->post_title, $title ),
			'description'    => $description,
			'entity_type'    => 'release',
			'entity_id'      => (int) $post->ID,
			'artist_id'      => absint( get_post_meta( $post->ID, 'artist_id', true ) ),
			'is_healthy'     => false,
			'primary_action' => array(
				'label'     => __( 'Open Release', 'mds-release-manager' ),
				'url'       => (string) get_edit_post_link( $post->ID, 'raw' ),
				'placement' => 'page',
			),
		);

		return class_exists( '\MDS\SuiteSdk\Portal\Contribution' )
			? (array) \MDS\SuiteSdk\Portal\Contribution::normalize( $item )
			: $item;
	}

	/**
	 * Renders the Dashboard root container.
	 *
	 * @since 2.2.0
	 */
	public static function render_page(): void {
		echo '<div class="wrap mds-dashboard-wrap">';
		echo '<div id="mds-rm-dashboard-root"></div>';

		/**
		 * Neutral extension hook rendered below the Release Manager Dashboard root.
		 *
		 * Companion plugins may mount additional status cards here without Core
		 * referencing or coupling to any paid extension.
		 *
		 * @since 2.2.0
		 */
		do_action( 'mds_rm_dashboard_after_root' );

		echo '</div>';
	}
}
