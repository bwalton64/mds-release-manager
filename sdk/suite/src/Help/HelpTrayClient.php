<?php
/**
 * Remote & Co-Located Contextual Help Tray Client (`MDS\SuiteSdk\Help\HelpTrayClient`).
 *
 * Renders the native WordPress `WP_Screen` Contextual Help Tray and WCAG 2.2 AA
 * Help Detail Modal on customer sites running MDS Backstage without requiring
 * `mds-docs` to be installed locally. Queries `mds-cloud-gateway` via
 * `LicenseBroker::call_proxy('docs-query'|'docs-ask')` with 24h transient caching.
 *
 * @package   MDS\SuiteSdk
 * @copyright 2026 Musty Dungeon Studios (Walton International Business Group LLC)
 * @license   GPL-3.0-or-later
 * @since     1.0.0
 */

declare(strict_types=1);

namespace MDS\SuiteSdk\Help;

use WP_Error;
use WP_REST_Request;
use WP_REST_Response;
use WP_Screen;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Fallback Help Tray client when mds-docs is not locally active.
 */
final class HelpTrayClient {

	/**
	 * Active screen context.
	 *
	 * @var array<string, mixed>|null
	 */
	private static ?array $active_context = null;

	/**
	 * Registers admin Help Tray and local proxy REST endpoints (skips if mds-docs is already active).
	 *
	 * @return void
	 */
	public static function register_hooks(): void {
		if ( class_exists( '\MDS\Docs\Plugin' ) ) {
			return;
		}

		add_action( 'rest_api_init', array( self::class, 'register_local_proxy_routes' ) );

		if ( is_admin() ) {
			add_action( 'current_screen', array( self::class, 'attach_help_tabs' ), 25 );
			add_action( 'admin_enqueue_scripts', array( self::class, 'enqueue_assets' ), 25 );
		}
	}

	/**
	 * Registers admin-only local REST proxy endpoints that forward to Cloud Gateway with 24h caching.
	 *
	 * @return void
	 */
	public static function register_local_proxy_routes(): void {
		register_rest_route(
			'mds-bs/v1',
			'/help/query',
			array(
				'methods'             => 'GET',
				'callback'            => array( self::class, 'rest_query' ),
				'permission_callback' => static fn(): bool => current_user_can( 'edit_posts' ),
			)
		);

		register_rest_route(
			'mds-bs/v1',
			'/help/ask',
			array(
				'methods'             => 'POST',
				'callback'            => array( self::class, 'rest_ask' ),
				'permission_callback' => static fn(): bool => current_user_can( 'edit_posts' ),
			)
		);
	}

	/**
	 * Queries documentation via Cloud Gateway proxy (24h transient cached).
	 *
	 * @param WP_REST_Request $request REST request.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function rest_query( WP_REST_Request $request ) {
		$params = array(
			'plugin'     => sanitize_key( (string) $request->get_param( 'plugin' ) ),
			'tab'        => sanitize_key( (string) ( $request->get_param( 'tab' ) ?? 'manual' ) ),
			'section'    => sanitize_title( (string) ( $request->get_param( 'section' ) ?? '' ) ),
			'heading'    => sanitize_title( (string) ( $request->get_param( 'heading' ) ?? '' ) ),
			'paragraphs' => sanitize_text_field( (string) ( $request->get_param( 'paragraphs' ) ?? '' ) ),
			'format'     => sanitize_key( (string) ( $request->get_param( 'format' ) ?? 'html' ) ),
		);

		$cache_key = 'mds_sdk_hq_' . substr( hash( 'sha256', (string) wp_json_encode( $params ) ), 0, 24 );
		$cached    = get_transient( $cache_key );
		if ( is_array( $cached ) ) {
			return new WP_REST_Response( $cached, 200 );
		}

		$resp = self::call_gateway_proxy( 'docs-query', $params );
		if ( is_wp_error( $resp ) ) {
			return $resp;
		}

		set_transient( $cache_key, $resp, DAY_IN_SECONDS );
		return new WP_REST_Response( $resp, 200 );
	}

	/**
	 * Runs AI documentation Q&A via Cloud Gateway proxy.
	 *
	 * @param WP_REST_Request $request REST request.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function rest_ask( WP_REST_Request $request ) {
		$payload = array(
			'question'       => sanitize_text_field( (string) $request->get_param( 'question' ) ),
			'plugin'         => sanitize_key( (string) ( $request->get_param( 'plugin' ) ?? '' ) ),
			'screen_context' => sanitize_text_field( (string) ( $request->get_param( 'screen_context' ) ?? '' ) ),
		);

		$resp = self::call_gateway_proxy( 'docs-ask', $payload );
		if ( is_wp_error( $resp ) ) {
			return $resp;
		}

		return new WP_REST_Response( $resp, 200 );
	}

	/**
	 * Attaches native WP_Screen help tabs on MDS admin screens.
	 *
	 * @param WP_Screen $screen Active screen.
	 * @return void
	 */
	public static function attach_help_tabs( WP_Screen $screen ): void {
		if ( ! current_user_can( 'edit_posts' ) || class_exists( '\MDS\Docs\Plugin' ) ) {
			return;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only screen slug detection.
		$page_slug = isset( $_GET['page'] ) ? sanitize_key( (string) wp_unslash( $_GET['page'] ) ) : '';
		$post_type = (string) $screen->post_type;

		$plugin = '';
		$label  = '';
		if ( str_starts_with( $page_slug, 'mds-system-manager' ) ) {
			$plugin = 'mds-system-manager';
			$label  = __( 'System Manager', 'mds-system-manager' );
		} elseif ( str_starts_with( $page_slug, 'mds-backstage' ) ) {
			$plugin = 'mds-backstage';
			$label  = __( 'MDS Backstage', 'mds-backstage' );
		} elseif ( str_starts_with( $page_slug, 'mds-release' ) || in_array( $post_type, array( 'release', 'artist' ), true ) ) {
			$plugin = 'mds-release-manager';
			$label  = __( 'MDS Release Manager', 'mds-backstage' );
		} elseif ( str_starts_with( $page_slug, 'mds-frontstage' ) ) {
			$plugin = 'mds-frontstage';
			$label  = __( 'MDS Frontstage', 'mds-backstage' );
		} elseif ( str_starts_with( $page_slug, 'mds-commerce' ) ) {
			$plugin = 'mds-commerce';
			$label  = __( 'MDS Commerce', 'mds-backstage' );
		} elseif ( str_starts_with( $page_slug, 'mds-promote' ) ) {
			$plugin = 'mds-promote';
			$label  = __( 'MDS Promote', 'mds-backstage' );
		}

		if ( '' === $plugin ) {
			return;
		}

		self::$active_context = array(
			'plugin'       => $plugin,
			'screen_label' => $label,
		);

		$screen->add_help_tab(
			array(
				'id'       => 'mds-sdk-context-topics',
				'title'    => __( 'This Screen', 'mds-backstage' ),
				'callback' => array( self::class, 'render_topics_tab' ),
			)
		);

		$screen->add_help_tab(
			array(
				'id'       => 'mds-sdk-ai-search',
				'title'    => __( 'Ask Docs (AI)', 'mds-backstage' ),
				'callback' => array( self::class, 'render_ai_tab' ),
			)
		);
	}

	/**
	 * Renders the contextual topics tab.
	 *
	 * @return void
	 */
	public static function render_topics_tab(): void {
		$plugin = (string) ( self::$active_context['plugin'] ?? '' );
		$label  = (string) ( self::$active_context['screen_label'] ?? '' );
		$topics = array(
			'overview-getting-started' => __( 'Overview & Getting Started', 'mds-backstage' ),
			'core-workflows'           => __( 'Core Workflows', 'mds-backstage' ),
			'settings-customization'   => __( 'Settings & Customization', 'mds-backstage' ),
			'troubleshooting-faq'      => __( 'Troubleshooting & FAQ', 'mds-backstage' ),
		);

		echo '<div class="mds-docs-tray"><p>' . esc_html( $label ) . '</p><ul class="mds-docs-tray__list">';
		foreach ( $topics as $sec_slug => $sec_label ) {
			printf(
				'<li class="mds-docs-tray__item"><button type="button" class="button-link mds-docs-help-open" data-plugin="%1$s" data-tab="manual" data-section="%2$s" data-heading="">%3$s</button></li>',
				esc_attr( $plugin ),
				esc_attr( $sec_slug ),
				esc_html( $sec_label )
			);
		}
		echo '</ul></div>';
	}

	/**
	 * Renders the AI Ask Docs tab.
	 *
	 * @return void
	 */
	public static function render_ai_tab(): void {
		?>
		<div class="mds-docs-tray mds-docs-tray--ai">
			<form id="mds-docs-tray-ai-form">
				<label for="mds-docs-tray-question"><?php esc_html_e( 'Ask a plain-English question:', 'mds-backstage' ); ?></label>
				<div class="mds-docs-tray__row">
					<input type="search" id="mds-docs-tray-question" class="regular-text" minlength="2" required />
					<button type="submit" class="button button-primary"><?php esc_html_e( 'Ask Docs', 'mds-backstage' ); ?></button>
				</div>
				<label class="mds-docs-tray__scope">
					<input type="checkbox" id="mds-docs-tray-scope-all" />
					<span><?php esc_html_e( 'Search across all MDS plugins', 'mds-backstage' ); ?></span>
				</label>
			</form>
			<div id="mds-docs-tray-results" role="status" aria-live="polite"></div>
		</div>
		<?php
	}

	/**
	 * Enqueues minimal inline modal/tray config on matched screens when mds-docs is remote.
	 *
	 * @return void
	 */
	public static function enqueue_assets(): void {
		if ( null === self::$active_context || class_exists( '\MDS\Docs\Plugin' ) ) {
			return;
		}

		wp_enqueue_script( 'wp-api-fetch' );
		wp_enqueue_script( 'wp-a11y' );

		$config = array(
			'queryEndpoint' => '/mds-bs/v1/help/query',
			'askEndpoint'   => '/mds-bs/v1/help/ask',
			'defaultPlugin' => (string) ( self::$active_context['plugin'] ?? '' ),
			'screenLabel'   => (string) ( self::$active_context['screen_label'] ?? '' ),
		);

		wp_add_inline_script(
			'wp-api-fetch',
			'window.MdsDocsHelpConfig = ' . wp_json_encode( $config ) . ';',
			'after'
		);
	}

	/**
	 * Dispatches a proxy call via MDS Backstage LicenseBroker (in-process on Multisite, HTTPS remotely).
	 *
	 * @param string               $service Proxy service slug (`docs-query` or `docs-ask`).
	 * @param array<string, mixed> $payload Request payload.
	 * @return array<string, mixed>|WP_Error
	 */
	private static function call_gateway_proxy( string $service, array $payload ) {
		if ( class_exists( '\MDS\Backstage\Api\LicenseBroker' ) && method_exists( '\MDS\Backstage\Api\LicenseBroker', 'call_proxy' ) ) {
			$res = \MDS\Backstage\Api\LicenseBroker::call_proxy( $service, $payload );
			if ( is_array( $res ) ) {
				return $res;
			}
			if ( is_wp_error( $res ) ) {
				return $res;
			}
		}

		return new WP_Error(
			'mds_sdk_help_unavailable',
			__( 'Contextual help proxy is unavailable. Ensure MDS Cloud Gateway is connected.', 'mds-backstage' ),
			array( 'status' => 503 )
		);
	}
}
