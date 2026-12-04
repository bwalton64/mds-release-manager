<?php
/**
 * Centralized, multi-plugin cache manager with targeted Post/URL/Tag invalidation,
 * OpenLiteSpeed / LiteSpeed tag emission, wp_cache_* object-cache helpers,
 * request coalescing, and Multisite Hub-and-Spoke support.
 *
 * @package MDS\ReleaseManager
 */

declare(strict_types=1);

namespace MDS\ReleaseManager\Core;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Detects active WordPress cache plugins, manages per-plugin purge modes,
 * coalesces targeted/global purges to once per site at request shutdown,
 * emits OpenLiteSpeed/LiteSpeed tags, and provides a safe `wp_cache_*` layer.
 *
 * @since 1.1.0
 */
final class Cache {

	/**
	 * Site option storing cache management settings.
	 *
	 * @var string
	 */
	public const OPTION_NAME = 'mds_rm_cache_settings';

	/**
	 * Non-autoloaded option recording last purge telemetry for Admin UI diagnostics.
	 *
	 * @var string
	 */
	public const LAST_PURGE_OPTION = 'mds_rm_cache_last_purge';

	/**
	 * Non-autoloaded option storing the object-cache salt for O(1) MDS group invalidation.
	 *
	 * @var string
	 */
	public const OBJECT_SALT_OPTION = 'mds_rm_obj_cache_salt';

	/**
	 * Object cache group name for MDS Release Manager.
	 *
	 * @var string
	 */
	public const OBJECT_GROUP = 'mds_rm';

	/**
	 * Queued purge payloads keyed by blog ID.
	 *
	 * @var array<int, array{scope: string, post_ids: array<int, true>, urls: array<string, true>, tags: array<string, true>, contexts: array<string, true>}>
	 */
	private static array $queued_blogs = array();

	/**
	 * Whether the shutdown flush hook has been registered in this request.
	 *
	 * @var bool
	 */
	private static bool $shutdown_registered = false;

	/**
	 * In-request cached object-cache salt.
	 *
	 * @var string|null
	 */
	private static ?string $object_salt = null;

	/**
	 * Registers hooks for companion plugin purge actions and OpenLiteSpeed/LiteSpeed tag emission.
	 */
	public static function register_hooks(): void {
		add_action( 'mds_rm_purge_cache', array( self::class, 'handle_purge_action' ), 10, 2 );
		add_action( 'template_redirect', array( self::class, 'emit_frontend_tags' ), 20 );
	}

	/**
	 * Returns default cache settings (delegates to CachePolicy::defaults()).
	 *
	 * @return array<string, mixed>
	 */
	public static function defaults(): array {
		return CachePolicy::defaults();
	}

	/**
	 * Returns stored cache settings merged with defaults.
	 *
	 * @return array<string, mixed>
	 */
	public static function get_settings(): array {
		return CachePolicy::get();
	}

	/**
	 * Resets stored cache settings back to schema defaults.
	 *
	 * @since 2.3.0
	 * @return array<string, mixed>
	 */
	public static function reset_settings(): array {
		if ( function_exists( 'delete_option' ) ) {
			delete_option( self::OPTION_NAME );
		}
		self::flush_object_cache();
		return CachePolicy::get();
	}

	/**
	 * Validates and sanitizes submitted cache settings.
	 *
	 * @param mixed $raw Submitted settings array.
	 * @return array<string, mixed>|\WP_Error
	 */
	public static function validate_settings( mixed $raw ): array|\WP_Error {
		if ( ! is_array( $raw ) ) {
			return new \WP_Error(
				'mds_rm_invalid_cache_settings',
				__( 'The cache settings are invalid.', 'mds-release-manager' ),
				array( 'status' => 400 )
			);
		}

		$adapters = self::adapters();
		$defaults = self::defaults();
		$clean    = array(
			'safe_mode'                => ! empty( $raw['safe_mode'] ),
			'purge_on_post_save'       => array_key_exists( 'purge_on_post_save', $raw ) ? ! empty( $raw['purge_on_post_save'] ) : (bool) $defaults['purge_on_post_save'],
			'object_cache_enabled'     => array_key_exists( 'object_cache_enabled', $raw ) ? ! empty( $raw['object_cache_enabled'] ) : (bool) $defaults['object_cache_enabled'],
			'public_api_cache_enabled' => array_key_exists( 'public_api_cache_enabled', $raw ) ? ! empty( $raw['public_api_cache_enabled'] ) : (bool) $defaults['public_api_cache_enabled'],
			'public_api_ttl'           => array_key_exists( 'public_api_ttl', $raw ) && is_numeric( $raw['public_api_ttl'] )
				? max( 0, min( 86400, (int) $raw['public_api_ttl'] ) )
				: (int) $defaults['public_api_ttl'],
			'public_api_swr'           => array_key_exists( 'public_api_swr', $raw ) && is_numeric( $raw['public_api_swr'] )
				? max( 0, min( 3600, (int) $raw['public_api_swr'] ) )
				: (int) $defaults['public_api_swr'],
			'litespeed_tags_enabled'   => array_key_exists( 'litespeed_tags_enabled', $raw ) ? ! empty( $raw['litespeed_tags_enabled'] ) : (bool) $defaults['litespeed_tags_enabled'],
			'plugins'                  => array(),
		);

		$submitted_plugins = $raw['plugins'] ?? array();
		if ( ! is_array( $submitted_plugins ) ) {
			return new \WP_Error(
				'mds_rm_invalid_cache_settings',
				__( 'The cache plugin mode settings are invalid.', 'mds-release-manager' ),
				array( 'status' => 400 )
			);
		}

		foreach ( $submitted_plugins as $slug => $mode ) {
			$slug_key = sanitize_key( (string) $slug );
			if ( ! isset( $adapters[ $slug_key ] ) ) {
				continue;
			}
			$mode_str = is_scalar( $mode ) ? sanitize_key( (string) $mode ) : '';
			$allowed  = array_keys( $adapters[ $slug_key ]['modes'] );
			if ( ! in_array( $mode_str, $allowed, true ) ) {
				return new \WP_Error(
					'mds_rm_invalid_cache_settings',
					__( 'An invalid cache purge mode was selected.', 'mds-release-manager' ),
					array( 'status' => 400 )
				);
			}
			$clean['plugins'][ $slug_key ] = $mode_str;
		}

		return $clean;
	}

	/**
	 * Resolves a release `artist_id` meta value (Artist UUID string or numeric post ID) to a valid Artist post ID.
	 *
	 * @param mixed $artist_ref Raw `artist_id` post meta value.
	 * @return int Artist post ID, or 0 if unresolved.
	 */
	private static function resolve_artist_post_id( mixed $artist_ref ): int {
		if ( is_int( $artist_ref ) || ( is_string( $artist_ref ) && ctype_digit( trim( $artist_ref ) ) ) ) {
			return absint( $artist_ref );
		}
		$uuid = is_string( $artist_ref ) ? trim( $artist_ref ) : '';
		if ( '' === $uuid || ! function_exists( 'get_posts' ) ) {
			return 0;
		}
		static $cache = array();
		if ( array_key_exists( $uuid, $cache ) ) {
			return $cache[ $uuid ];
		}
		$ids            = get_posts(
			array(
				'post_type'              => 'artist',
				'post_status'            => 'any',
				'posts_per_page'         => 1,
				'meta_key'               => '_mds_artist_uuid', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- Resolve Artist UUID to post ID for cache tags.
				'meta_value'             => $uuid, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- Resolve Artist UUID to post ID for cache tags.
				'fields'                 => 'ids',
				'no_found_rows'          => true,
				'update_post_meta_cache' => false,
				'update_post_term_cache' => false,
			)
		);
		$cache[ $uuid ] = ! empty( $ids ) ? (int) $ids[0] : 0;
		return $cache[ $uuid ];
	}

	/**
	 * Emits OpenLiteSpeed / LiteSpeed Cache tags on public Release, Artist, and Release Archive views.
	 *
	 * @since 2.3.0
	 * @return void
	 */
	public static function emit_frontend_tags(): void {
		if ( is_admin() || ! CachePolicy::is_litespeed_tags_enabled() ) {
			return;
		}
		if ( ! defined( 'LSCWP_V' ) && ! ( function_exists( 'has_action' ) && has_action( 'litespeed_tag_add' ) ) ) {
			return;
		}

		$tags = array();
		if ( function_exists( 'is_singular' ) && is_singular( 'release' ) ) {
			$rid    = (int) get_queried_object_id();
			$tags[] = 'mds_catalog';
			if ( $rid > 0 ) {
				$tags[]    = 'mds_rel_' . $rid;
				$artist_id = self::resolve_artist_post_id( get_post_meta( $rid, 'artist_id', true ) );
				if ( $artist_id > 0 ) {
					$tags[] = 'mds_art_' . $artist_id;
				}
			}
		} elseif ( function_exists( 'is_singular' ) && is_singular( 'artist' ) ) {
			$aid    = (int) get_queried_object_id();
			$tags[] = 'mds_catalog';
			if ( $aid > 0 ) {
				$tags[] = 'mds_art_' . $aid;
			}
		} elseif ( function_exists( 'is_post_type_archive' ) && is_post_type_archive( 'release' ) ) {
			$tags[] = 'mds_archive';
			$tags[] = 'mds_catalog';
		}

		foreach ( array_unique( $tags ) as $tag ) {
			do_action( 'litespeed_tag_add', $tag ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Third-party LiteSpeed Cache hook.
		}
	}

	/**
	 * Returns the registry of supported WordPress cache plugin adapters.
	 *
	 * Every adapter supports Smart Targeted (`targeted`) Post/URL/Tag invalidation
	 * alongside full (`all`), assets-only (`assets`), and `disabled` modes.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function adapters(): array {
		$wpfc_premium = class_exists( 'WpFastestCachePremium' ) || defined( 'WPFC_PREMIUM_VERSION' );

		$adapters = array(
			'litespeed'        => array(
				'slug'         => 'litespeed',
				'label'        => __( 'LiteSpeed / OpenLiteSpeed Cache', 'mds-release-manager' ),
				'tier'         => __( 'Free', 'mds-release-manager' ),
				'detect'       => static fn(): bool => defined( 'LSCWP_V' ) || ( function_exists( 'has_action' ) && (bool) has_action( 'litespeed_purge_all' ) ),
				'default_mode' => 'targeted',
				'modes'        => array(
					'targeted' => __( 'Smart Targeted (Posts / Tags — Recommended)', 'mds-release-manager' ),
					'all'      => __( 'Purge All (Pages + CSS/JS)', 'mds-release-manager' ),
					'assets'   => __( 'Purge CSS & JS Only', 'mds-release-manager' ),
					'disabled' => __( 'Disabled (let LiteSpeed auto-purge)', 'mds-release-manager' ),
				),
				'purge'        => static function ( string $mode, int $blog_id, array $target = array() ): bool {
					unset( $blog_id );
					if ( 'assets' === $mode ) {
						do_action( 'litespeed_purge_cssjs' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Third-party LiteSpeed Cache hook.
						return true;
					}
					$scope = (string) ( $target['scope'] ?? 'all' );
					if ( 'targeted' === $mode && 'targeted' === $scope ) {
						$did = false;
						foreach ( (array) ( $target['post_ids'] ?? array() ) as $pid ) {
							do_action( 'litespeed_purge_single_post', (int) $pid ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Third-party LiteSpeed Cache hook.
							$did = true;
						}
						foreach ( (array) ( $target['tags'] ?? array() ) as $tag ) {
							do_action( 'litespeed_purge_tag', (string) $tag ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Third-party LiteSpeed Cache hook.
							$did = true;
						}
						if ( $did ) {
							return true;
						}
					}
					if ( 'all' === $mode || 'targeted' === $mode ) {
						do_action( 'litespeed_purge_all' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Third-party LiteSpeed Cache hook.
						return true;
					}
					return false;
				},
			),
			'wp_rocket'        => array(
				'slug'         => 'wp_rocket',
				'label'        => __( 'WP Rocket', 'mds-release-manager' ),
				'tier'         => __( 'Paid', 'mds-release-manager' ),
				'detect'       => static fn(): bool => defined( 'WP_ROCKET_VERSION' ) || function_exists( 'rocket_clean_domain' ),
				'default_mode' => 'targeted',
				'modes'        => array(
					'targeted' => __( 'Smart Targeted (Posts / URLs — Recommended)', 'mds-release-manager' ),
					'all'      => __( 'Purge All (Pages + Minified CSS/JS)', 'mds-release-manager' ),
					'assets'   => __( 'Purge Minified CSS & JS Only', 'mds-release-manager' ),
					'disabled' => __( 'Disabled (let WP Rocket auto-purge)', 'mds-release-manager' ),
				),
				'purge'        => static function ( string $mode, int $blog_id, array $target = array() ): bool {
					unset( $blog_id );
					if ( 'assets' === $mode && function_exists( 'rocket_clean_minify' ) ) {
						rocket_clean_minify();
						return true;
					}
					$scope = (string) ( $target['scope'] ?? 'all' );
					if ( 'targeted' === $mode && 'targeted' === $scope ) {
						$did = false;
						if ( function_exists( 'rocket_clean_post' ) ) {
							foreach ( (array) ( $target['post_ids'] ?? array() ) as $pid ) {
								rocket_clean_post( (int) $pid );
								$did = true;
							}
						}
						$urls = (array) ( $target['urls'] ?? array() );
						if ( ! empty( $urls ) && function_exists( 'rocket_clean_files' ) ) {
							rocket_clean_files( $urls );
							$did = true;
						}
						if ( $did ) {
							return true;
						}
					}
					if ( 'all' === $mode || 'targeted' === $mode ) {
						$did = false;
						if ( function_exists( 'rocket_clean_domain' ) ) {
							rocket_clean_domain();
							$did = true;
						}
						if ( function_exists( 'rocket_clean_minify' ) ) {
							rocket_clean_minify();
							$did = true;
						}
						return $did;
					}
					return false;
				},
			),
			'w3tc'             => array(
				'slug'         => 'w3tc',
				'label'        => __( 'W3 Total Cache', 'mds-release-manager' ),
				'tier'         => __( 'Free / Pro', 'mds-release-manager' ),
				'detect'       => static fn(): bool => defined( 'W3TC' ) || function_exists( 'w3tc_flush_all' ) || function_exists( 'w3tc_minify_flush' ),
				'default_mode' => 'targeted',
				'modes'        => array(
					'targeted' => __( 'Smart Targeted (Posts / URLs — Recommended)', 'mds-release-manager' ),
					'all'      => __( 'Purge All Caches (Pages + Minify)', 'mds-release-manager' ),
					'assets'   => __( 'Purge Minified CSS & JS Only', 'mds-release-manager' ),
					'disabled' => __( 'Disabled (let W3 Total Cache auto-purge)', 'mds-release-manager' ),
				),
				'purge'        => static function ( string $mode, int $blog_id, array $target = array() ): bool {
					unset( $blog_id );
					if ( 'assets' === $mode && function_exists( 'w3tc_minify_flush' ) ) {
						w3tc_minify_flush();
						return true;
					}
					$scope = (string) ( $target['scope'] ?? 'all' );
					if ( 'targeted' === $mode && 'targeted' === $scope ) {
						$did = false;
						if ( function_exists( 'w3tc_flush_post' ) ) {
							foreach ( (array) ( $target['post_ids'] ?? array() ) as $pid ) {
								w3tc_flush_post( (int) $pid );
								$did = true;
							}
						}
						if ( function_exists( 'w3tc_flush_url' ) ) {
							foreach ( (array) ( $target['urls'] ?? array() ) as $url ) {
								w3tc_flush_url( (string) $url );
								$did = true;
							}
						}
						if ( $did ) {
							return true;
						}
					}
					if ( 'all' === $mode || 'targeted' === $mode ) {
						if ( function_exists( 'w3tc_pgcache_flush' ) ) {
							w3tc_pgcache_flush();
							if ( function_exists( 'w3tc_minify_flush' ) ) {
								w3tc_minify_flush();
							}
							return true;
						}
						if ( function_exists( 'w3tc_flush_all' ) ) {
							w3tc_flush_all();
							return true;
						}
						if ( class_exists( '\\W3TC\\Dispatcher' ) ) {
							$flush = \W3TC\Dispatcher::component( 'CacheFlush' );
							if ( is_object( $flush ) && method_exists( $flush, 'flush_all' ) ) {
								$flush->flush_all();
								return true;
							}
						}
					}
					return false;
				},
			),
			'wp_fastest_cache' => array(
				'slug'         => 'wp_fastest_cache',
				'label'        => $wpfc_premium ? __( 'WP Fastest Cache (Premium)', 'mds-release-manager' ) : __( 'WP Fastest Cache', 'mds-release-manager' ),
				'tier'         => $wpfc_premium ? __( 'Premium', 'mds-release-manager' ) : __( 'Free', 'mds-release-manager' ),
				'detect'       => static fn(): bool => class_exists( 'WpFastestCache' ),
				'default_mode' => 'targeted',
				'modes'        => $wpfc_premium
					? array(
						'targeted' => __( 'Smart Targeted (Posts — Recommended)', 'mds-release-manager' ),
						'all'      => __( 'Purge All (HTML + Minified CSS/JS)', 'mds-release-manager' ),
						'html'     => __( 'Purge HTML Cache Only', 'mds-release-manager' ),
						'disabled' => __( 'Disabled (let WP Fastest Cache auto-purge)', 'mds-release-manager' ),
					)
					: array(
						'targeted' => __( 'Smart Targeted (Posts — Recommended)', 'mds-release-manager' ),
						'all'      => __( 'Purge All Cache', 'mds-release-manager' ),
						'disabled' => __( 'Disabled (let WP Fastest Cache auto-purge)', 'mds-release-manager' ),
					),
				'purge'        => static function ( string $mode, int $blog_id, array $target = array() ): bool {
					unset( $blog_id );
					$scope = (string) ( $target['scope'] ?? 'all' );
					if ( 'targeted' === $mode && 'targeted' === $scope && function_exists( 'wpfc_clear_post_cache_by_id' ) ) {
						$did = false;
						foreach ( (array) ( $target['post_ids'] ?? array() ) as $pid ) {
							wpfc_clear_post_cache_by_id( (int) $pid );
							$did = true;
						}
						if ( $did ) {
							return true;
						}
					}
					if ( ! class_exists( 'WpFastestCache' ) ) {
						return false;
					}
					$wpfc = new \WpFastestCache();
					if ( 'html' === $mode && method_exists( $wpfc, 'deleteCache' ) ) {
						$wpfc->deleteCache( false );
						return true;
					}
					if ( ( 'all' === $mode || 'targeted' === $mode ) && method_exists( $wpfc, 'deleteCache' ) ) {
						$wpfc->deleteCache( true );
						return true;
					}
					return false;
				},
			),
			'sg_optimizer'     => array(
				'slug'         => 'sg_optimizer',
				'label'        => __( 'SiteGround Speed Optimizer', 'mds-release-manager' ),
				'tier'         => __( 'Free', 'mds-release-manager' ),
				'detect'       => static fn(): bool => function_exists( 'sg_cachepress_purge_cache' ) || function_exists( 'sg_cachepress_purge_everything' ),
				'default_mode' => 'targeted',
				'modes'        => array(
					'targeted' => __( 'Smart Targeted (URLs — Recommended)', 'mds-release-manager' ),
					'all'      => __( 'Purge All (Dynamic + Assets)', 'mds-release-manager' ),
					'disabled' => __( 'Disabled (let SG Optimizer auto-purge)', 'mds-release-manager' ),
				),
				'purge'        => static function ( string $mode, int $blog_id, array $target = array() ): bool {
					unset( $blog_id );
					$scope = (string) ( $target['scope'] ?? 'all' );
					if ( 'targeted' === $mode && 'targeted' === $scope && function_exists( 'sg_cachepress_purge_cache' ) ) {
						$urls = (array) ( $target['urls'] ?? array() );
						if ( ! empty( $urls ) ) {
							foreach ( $urls as $url ) {
								sg_cachepress_purge_cache( (string) $url );
							}
							return true;
						}
					}
					if ( 'all' !== $mode && 'targeted' !== $mode ) {
						return false;
					}
					if ( function_exists( 'sg_cachepress_purge_everything' ) ) {
						sg_cachepress_purge_everything();
						return true;
					}
					if ( function_exists( 'sg_cachepress_purge_cache' ) ) {
						sg_cachepress_purge_cache();
						return true;
					}
					return false;
				},
			),
			'wp_super_cache'   => array(
				'slug'         => 'wp_super_cache',
				'label'        => __( 'WP Super Cache', 'mds-release-manager' ),
				'tier'         => __( 'Free', 'mds-release-manager' ),
				'detect'       => static fn(): bool => function_exists( 'wp_cache_clear_cache' ),
				'default_mode' => 'targeted',
				'modes'        => array(
					'targeted' => __( 'Smart Targeted (Posts — Recommended)', 'mds-release-manager' ),
					'all'      => __( 'Purge All Cache', 'mds-release-manager' ),
					'disabled' => __( 'Disabled (let WP Super Cache auto-purge)', 'mds-release-manager' ),
				),
				'purge'        => static function ( string $mode, int $blog_id, array $target = array() ): bool {
					$scope = (string) ( $target['scope'] ?? 'all' );
					if ( 'targeted' === $mode && 'targeted' === $scope && function_exists( 'wpsc_delete_post_cache' ) ) {
						$did = false;
						foreach ( (array) ( $target['post_ids'] ?? array() ) as $pid ) {
							wpsc_delete_post_cache( (int) $pid );
							$did = true;
						}
						if ( $did ) {
							return true;
						}
					}
					if ( ( 'all' !== $mode && 'targeted' !== $mode ) || ! function_exists( 'wp_cache_clear_cache' ) ) {
						return false;
					}
					wp_cache_clear_cache( $blog_id );
					return true;
				},
			),
			'autoptimize'      => array(
				'slug'         => 'autoptimize',
				'label'        => __( 'Autoptimize', 'mds-release-manager' ),
				'tier'         => __( 'Free', 'mds-release-manager' ),
				'detect'       => static fn(): bool => class_exists( 'autoptimizeCache' ),
				'default_mode' => 'assets',
				'modes'        => array(
					'assets'   => __( 'Purge Aggregated CSS & JS Cache', 'mds-release-manager' ),
					'disabled' => __( 'Disabled', 'mds-release-manager' ),
				),
				'purge'        => static function ( string $mode, int $blog_id, array $target = array() ): bool {
					unset( $blog_id );
					if ( 'assets' !== $mode || ! class_exists( 'autoptimizeCache' ) ) {
						return false;
					}
					// Only clear Autoptimize on global/asset changes, never on single post saves.
					if ( 'targeted' === (string) ( $target['scope'] ?? 'all' ) ) {
						return false;
					}
					\autoptimizeCache::clearall();
					return true;
				},
			),
			'flying_press'     => array(
				'slug'         => 'flying_press',
				'label'        => __( 'FlyingPress', 'mds-release-manager' ),
				'tier'         => __( 'Paid', 'mds-release-manager' ),
				'detect'       => static fn(): bool => class_exists( '\\FlyingPress\\Purge' ),
				'default_mode' => 'targeted',
				'modes'        => array(
					'targeted' => __( 'Smart Targeted (URLs — Recommended)', 'mds-release-manager' ),
					'all'      => __( 'Purge Everything', 'mds-release-manager' ),
					'disabled' => __( 'Disabled (let FlyingPress auto-purge)', 'mds-release-manager' ),
				),
				'purge'        => static function ( string $mode, int $blog_id, array $target = array() ): bool {
					unset( $blog_id );
					if ( ! class_exists( '\\FlyingPress\\Purge' ) ) {
						return false;
					}
					$scope = (string) ( $target['scope'] ?? 'all' );
					$urls  = (array) ( $target['urls'] ?? array() );
					if ( 'targeted' === $mode && 'targeted' === $scope && ! empty( $urls ) && method_exists( '\\FlyingPress\\Purge', 'purge_urls' ) ) {
						\FlyingPress\Purge::purge_urls( $urls );
						return true;
					}
					if ( 'all' !== $mode && 'targeted' !== $mode ) {
						return false;
					}
					\FlyingPress\Purge::purge_everything();
					return true;
				},
			),
			'breeze'           => array(
				'slug'         => 'breeze',
				'label'        => __( 'Breeze (Cloudways)', 'mds-release-manager' ),
				'tier'         => __( 'Free', 'mds-release-manager' ),
				'detect'       => static fn(): bool => defined( 'BREEZE_VERSION' ) || ( function_exists( 'has_action' ) && (bool) has_action( 'breeze_clear_all_cache' ) ),
				'default_mode' => 'targeted',
				'modes'        => array(
					'targeted' => __( 'Smart Targeted (Varnish / URLs — Recommended)', 'mds-release-manager' ),
					'all'      => __( 'Purge All Cache', 'mds-release-manager' ),
					'disabled' => __( 'Disabled (let Breeze auto-purge)', 'mds-release-manager' ),
				),
				'purge'        => static function ( string $mode, int $blog_id, array $target = array() ): bool {
					unset( $blog_id );
					$scope = (string) ( $target['scope'] ?? 'all' );
					$urls  = (array) ( $target['urls'] ?? array() );
					if ( 'targeted' === $mode && 'targeted' === $scope && ! empty( $urls ) && function_exists( 'has_action' ) && has_action( 'breeze_clear_varnish' ) ) {
						do_action( 'breeze_clear_varnish' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Third-party Breeze Cache hook.
						return true;
					}
					if ( 'all' !== $mode && 'targeted' !== $mode ) {
						return false;
					}
					do_action( 'breeze_clear_all_cache' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Third-party Breeze Cache hook.
					return true;
				},
			),
		);

		/**
		 * Filters the registered cache manager adapters.
		 *
		 * @since 1.1.0
		 * @param array<string, array<string, mixed>> $adapters Keyed cache adapter definitions.
		 */
		$filtered = apply_filters( 'mds_rm_cache_adapters', $adapters );
		return is_array( $filtered ) ? $filtered : $adapters;
	}

	/**
	 * Returns only the cache adapters currently detected as active on this site.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function detected_adapters(): array {
		$detected = array();
		$settings = self::get_settings();

		foreach ( self::adapters() as $slug => $adapter ) {
			if ( empty( $adapter['detect'] ) || ! is_callable( $adapter['detect'] ) ) {
				continue;
			}
			if ( ! (bool) call_user_func( $adapter['detect'] ) ) {
				continue;
			}
			$mode = $settings['plugins'][ $slug ] ?? (string) ( $adapter['default_mode'] ?? 'targeted' );
			if ( ! isset( $adapter['modes'][ $mode ] ) ) {
				$mode = (string) ( $adapter['default_mode'] ?? 'targeted' );
			}
			$adapter['active_mode'] = $mode;
			$detected[ $slug ]      = $adapter;
		}

		return $detected;
	}

	/**
	 * Read-through object cache helper (`wp_cache_get` / `wp_cache_set`) with Safe Mode awareness.
	 *
	 * Uses a versioned salt so `flush_object_cache()` invalidates MDS entries in O(1)
	 * without ever calling global `wp_cache_flush()`.
	 *
	 * @since 2.3.0
	 * @param string   $key      Cache key.
	 * @param callable $callback Value producer on cache miss.
	 * @param int      $ttl      Expiration in seconds.
	 * @param string   $group    Cache group (defaults to `mds_rm`).
	 * @return mixed
	 */
	public static function remember( string $key, callable $callback, int $ttl = 300, string $group = self::OBJECT_GROUP ): mixed {
		if ( ! CachePolicy::is_object_cache_enabled() || ! function_exists( 'wp_cache_get' ) ) {
			return $callback();
		}

		$salted = self::object_salt() . ':' . $key;
		$found  = false;
		$cached = wp_cache_get( $salted, $group, false, $found );
		if ( $found ) {
			return $cached;
		}

		$value = $callback();
		if ( function_exists( 'wp_cache_set' ) ) {
			wp_cache_set( $salted, $value, $group, max( 1, $ttl ) );
		}
		return $value;
	}

	/**
	 * Deletes a single key from the MDS object cache group.
	 *
	 * @since 2.3.0
	 * @param string $key   Cache key.
	 * @param string $group Cache group.
	 * @return void
	 */
	public static function forget( string $key, string $group = self::OBJECT_GROUP ): void {
		if ( function_exists( 'wp_cache_delete' ) ) {
			wp_cache_delete( self::object_salt() . ':' . $key, $group );
		}
	}

	/**
	 * Rotates the MDS object-cache salt so all MDS object-cache entries expire immediately
	 * without flushing unrelated WordPress/WooCommerce object cache keys.
	 *
	 * @since 2.3.0
	 * @return string New salt value.
	 */
	public static function flush_object_cache(): string {
		$salt              = (string) time() . '_' . substr( md5( uniqid( '', true ) ), 0, 6 );
		self::$object_salt = $salt;
		if ( function_exists( 'update_option' ) ) {
			update_option( self::OBJECT_SALT_OPTION, $salt, false );
		}
		return $salt;
	}

	/**
	 * Returns the current MDS object-cache salt.
	 *
	 * @return string
	 */
	private static function object_salt(): string {
		if ( null === self::$object_salt ) {
			$stored            = function_exists( 'get_option' ) ? (string) get_option( self::OBJECT_SALT_OPTION, '' ) : '';
			self::$object_salt = '' !== $stored ? $stored : 'v1';
		}
		return self::$object_salt;
	}

	/**
	 * Builds a targeted purge payload for a saved Release or Artist post and queues it.
	 *
	 * @since 2.3.0
	 * @param int    $post_id   Saved post ID.
	 * @param string $post_type Post type (`release` or `artist`).
	 * @return array{queued: bool, purged: string[], skipped: string[], blog_id: int}
	 */
	public static function purge_post( int $post_id, string $post_type = '' ): array {
		$post_id = absint( $post_id );
		if ( $post_id <= 0 ) {
			return self::purge( 'post_save' );
		}

		if ( '' === $post_type && function_exists( 'get_post_type' ) ) {
			$post_type = (string) get_post_type( $post_id );
		}

		$post_ids = array( $post_id );
		$urls     = array();
		$tags     = array( 'mds_catalog', 'mds_archive' );

		if ( function_exists( 'get_permalink' ) ) {
			$permalink = get_permalink( $post_id );
			if ( is_string( $permalink ) && '' !== $permalink ) {
				$urls[] = $permalink;
			}
		}

		if ( 'release' === $post_type ) {
			$tags[] = 'mds_rel_' . $post_id;
			self::forget( 'release_' . $post_id );
			$artist_id = function_exists( 'get_post_meta' ) ? self::resolve_artist_post_id( get_post_meta( $post_id, 'artist_id', true ) ) : 0;
			if ( $artist_id > 0 ) {
				$post_ids[] = $artist_id;
				$tags[]     = 'mds_art_' . $artist_id;
				self::forget( 'artist_releases_' . $artist_id );
				if ( function_exists( 'get_permalink' ) ) {
					$artist_url = get_permalink( $artist_id );
					if ( is_string( $artist_url ) && '' !== $artist_url ) {
						$urls[] = $artist_url;
					}
				}
			}
		} elseif ( 'artist' === $post_type ) {
			$tags[] = 'mds_art_' . $post_id;
			self::forget( 'artist_releases_' . $post_id );
		}

		if ( function_exists( 'get_post_type_archive_link' ) ) {
			$archive_url = get_post_type_archive_link( 'release' );
			if ( is_string( $archive_url ) && '' !== $archive_url ) {
				$urls[] = $archive_url;
			}
		}

		if ( function_exists( 'home_url' ) ) {
			$urls[] = home_url( '/' );
		}

		return self::purge(
			'post_save',
			array(
				'scope'    => 'targeted',
				'post_ids' => array_values( array_unique( $post_ids ) ),
				'urls'     => array_values( array_unique( $urls ) ),
				'tags'     => array_values( array_unique( $tags ) ),
			)
		);
	}

	/**
	 * Action callback for `do_action( 'mds_rm_purge_cache', $context, $args )`.
	 *
	 * @param string               $context Context label (e.g. 'bandcamp_settings', 'woocommerce_sync').
	 * @param array<string, mixed> $args    Optional arguments (`immediate`, `force`, `blog_id`, `scope`, `post_ids`, `urls`, `tags`).
	 */
	public static function handle_purge_action( string $context = 'external', array $args = array() ): void {
		self::purge( $context, $args );
	}

	/**
	 * Requests a cache purge for the current (or specified) site.
	 *
	 * Unless `$args['immediate']` is true, purges are coalesced so each site is
	 * flushed at most once at PHP request `shutdown`.
	 *
	 * @param string               $context Context identifier ('post_save', 'settings', 'sync', 'manual', or companion slug).
	 * @param array<string, mixed> $args    Optional flags: `immediate`, `force`, `blog_id`, `scope`, `post_ids`, `urls`, `tags`.
	 * @return array{queued: bool, purged: string[], skipped: string[], blog_id: int}
	 */
	public static function purge( string $context = 'general', array $args = array() ): array {
		$blog_id  = isset( $args['blog_id'] ) ? absint( $args['blog_id'] ) : ( function_exists( 'get_current_blog_id' ) ? (int) get_current_blog_id() : 1 );
		$force    = ! empty( $args['force'] );
		$settings = self::get_settings();

		// Emergency Safe Mode kill-switch (bypass automatic purges; allow explicit manual force).
		if ( ! $force && ! empty( $settings['safe_mode'] ) ) {
			return array(
				'queued'  => false,
				'purged'  => array(),
				'skipped' => array( 'safe_mode' ),
				'blog_id' => $blog_id,
			);
		}

		if ( 'post_save' === $context && ! $force && empty( $settings['purge_on_post_save'] ) ) {
			return array(
				'queued'  => false,
				'purged'  => array(),
				'skipped' => array( 'post_save_disabled' ),
				'blog_id' => $blog_id,
			);
		}

		$post_ids = array_values( array_filter( array_map( 'absint', (array) ( $args['post_ids'] ?? array() ) ) ) );
		$urls     = array_values( array_filter( array_map( 'strval', (array) ( $args['urls'] ?? array() ) ) ) );
		$tags     = array_values( array_filter( array_map( 'strval', (array) ( $args['tags'] ?? array() ) ) ) );
		$scope    = isset( $args['scope'] ) && in_array( $args['scope'], array( 'targeted', 'all' ), true )
			? (string) $args['scope']
			: ( ( ! empty( $post_ids ) || ! empty( $urls ) || ! empty( $tags ) ) ? 'targeted' : 'all' );

		$target = array(
			'scope'    => $scope,
			'post_ids' => $post_ids,
			'urls'     => $urls,
			'tags'     => $tags,
		);

		if ( ! empty( $args['immediate'] ) ) {
			return self::execute_for_blog( $blog_id, $context, $target );
		}

		self::queue_blog( $blog_id, $target, $context );

		return array(
			'queued'  => true,
			'purged'  => array(),
			'skipped' => array(),
			'blog_id' => $blog_id,
		);
	}

	/**
	 * Queues a blog ID (with optional targeted post IDs/URLs/tags) to be purged once at request shutdown.
	 *
	 * @param int                  $blog_id Site ID to flush.
	 * @param array<string, mixed> $target  Optional targeted payload (`scope`, `post_ids`, `urls`, `tags`).
	 * @param string               $context Trigger context label.
	 */
	public static function queue_blog( int $blog_id, array $target = array(), string $context = 'general' ): void {
		$blog_id = max( 1, $blog_id );
		$scope   = isset( $target['scope'] ) && 'targeted' === $target['scope'] ? 'targeted' : 'all';

		if ( ! isset( self::$queued_blogs[ $blog_id ] ) ) {
			self::$queued_blogs[ $blog_id ] = array(
				'scope'    => $scope,
				'post_ids' => array(),
				'urls'     => array(),
				'tags'     => array(),
				'contexts' => array(),
			);
		}

		// Escalate to 'all' if any global purge is queued in the same request.
		if ( 'all' === $scope ) {
			self::$queued_blogs[ $blog_id ]['scope'] = 'all';
		}

		self::$queued_blogs[ $blog_id ]['contexts'][ $context ] = true;
		foreach ( (array) ( $target['post_ids'] ?? array() ) as $pid ) {
			$pid = absint( $pid );
			if ( $pid > 0 ) {
				self::$queued_blogs[ $blog_id ]['post_ids'][ $pid ] = true;
			}
		}
		foreach ( (array) ( $target['urls'] ?? array() ) as $url ) {
			if ( is_string( $url ) && '' !== $url ) {
				self::$queued_blogs[ $blog_id ]['urls'][ $url ] = true;
			}
		}
		foreach ( (array) ( $target['tags'] ?? array() ) as $tag ) {
			if ( is_string( $tag ) && '' !== $tag ) {
				self::$queued_blogs[ $blog_id ]['tags'][ $tag ] = true;
			}
		}

		if ( ! self::$shutdown_registered && function_exists( 'add_action' ) ) {
			self::$shutdown_registered = true;
			add_action( 'shutdown', array( self::class, 'flush_queued' ), 99 );
		}
	}

	/**
	 * Flushes all queued sites once at request shutdown.
	 *
	 * @return array<int, array{queued: bool, purged: string[], skipped: string[], blog_id: int}>
	 */
	public static function flush_queued(): array {
		if ( empty( self::$queued_blogs ) ) {
			return array();
		}

		$queue              = self::$queued_blogs;
		self::$queued_blogs = array();
		$results            = array();

		$current_blog = function_exists( 'get_current_blog_id' ) ? (int) get_current_blog_id() : 1;
		$is_multisite = function_exists( 'is_multisite' ) && is_multisite();

		foreach ( $queue as $blog_id => $entry ) {
			$target  = array(
				'scope'    => $entry['scope'],
				'post_ids' => array_keys( $entry['post_ids'] ),
				'urls'     => array_keys( $entry['urls'] ),
				'tags'     => array_keys( $entry['tags'] ),
			);
			$raw_ctx = implode( ',', array_keys( $entry['contexts'] ) );
			$context = '' !== $raw_ctx ? $raw_ctx : 'shutdown';

			if ( $is_multisite && $blog_id !== $current_blog ) {
				switch_to_blog( $blog_id );
				try {
					$results[ $blog_id ] = self::execute_for_blog( $blog_id, $context, $target );
				} finally {
					restore_current_blog();
				}
			} else {
				$results[ $blog_id ] = self::execute_for_blog( $blog_id, $context, $target );
			}
		}

		return $results;
	}

	/**
	 * Executes configured purge callbacks for every detected active adapter on the current blog.
	 *
	 * @param int                  $blog_id Active blog ID.
	 * @param string               $context Trigger context.
	 * @param array<string, mixed> $target  Targeted purge payload (`scope`, `post_ids`, `urls`, `tags`).
	 * @return array{queued: bool, purged: string[], skipped: string[], blog_id: int}
	 */
	private static function execute_for_blog( int $blog_id, string $context, array $target = array() ): array {
		$purged   = array();
		$skipped  = array();
		$detected = self::detected_adapters();
		$scope    = (string) ( $target['scope'] ?? 'all' );
		$post_ids = (array) ( $target['post_ids'] ?? array() );
		$urls     = (array) ( $target['urls'] ?? array() );
		$tags     = (array) ( $target['tags'] ?? array() );

		if ( 'all' === $scope ) {
			self::flush_object_cache();
		}

		foreach ( $detected as $slug => $adapter ) {
			$mode = (string) ( $adapter['active_mode'] ?? 'targeted' );
			if ( 'disabled' === $mode || empty( $adapter['purge'] ) || ! is_callable( $adapter['purge'] ) ) {
				$skipped[] = $slug;
				continue;
			}

			try {
				$did_purge = (bool) call_user_func( $adapter['purge'], $mode, $blog_id, $target );
				if ( $did_purge ) {
					$purged[] = (string) $adapter['label'];
				} else {
					$skipped[] = $slug;
				}
			} catch ( \Throwable $e ) {
				$skipped[] = $slug;
				if ( class_exists( 'MDS\ReleaseManager\Core\Logger' ) ) {
					Logger::report_failure( sprintf( 'Cache purge failed for %s: %s', $slug, $e->getMessage() ) );
				}
			}
		}

		if ( function_exists( 'do_action' ) ) {
			/**
			 * Extensible CDN / reverse-proxy purge hook (Cloudflare APO, Nginx FastCGI, Varnish).
			 *
			 * @since 2.3.0
			 * @param string[] $urls     Targeted URLs to purge.
			 * @param int[]    $post_ids Targeted post IDs.
			 * @param string[] $tags     Targeted cache tags.
			 * @param int      $blog_id  Site ID.
			 * @param string   $scope    Purge scope (`targeted` or `all`).
			 */
			do_action( 'mds_rm_purge_urls', $urls, $post_ids, $tags, $blog_id, $scope );

			/**
			 * Fires after MDS Release Manager executes a cache purge for a site.
			 *
			 * @since 1.1.0
			 * @param string[] $purged  Labels of cache plugins purged.
			 * @param string[] $skipped Slugs of detected cache plugins skipped.
			 * @param int      $blog_id Site ID.
			 * @param string   $context Trigger context.
			 */
			do_action( 'mds_rm_after_cache_purge', $purged, $skipped, $blog_id, $context );
		}

		if ( function_exists( 'update_option' ) ) {
			update_option(
				self::LAST_PURGE_OPTION,
				array(
					'timestamp'  => time(),
					'context'    => $context,
					'scope'      => $scope,
					'purged'     => $purged,
					'urls_count' => count( $urls ),
					'tags_count' => count( $tags ),
				),
				false
			);
		}

		return array(
			'queued'  => false,
			'purged'  => $purged,
			'skipped' => $skipped,
			'blog_id' => $blog_id,
		);
	}
}
