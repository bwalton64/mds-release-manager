<?php
/**
 * MDS Admin UI — PHP Screen Meta Dropdown Tray Registry (`sdk/ui/`).
 *
 * Allows any PHP-rendered WordPress admin screen to register custom dropdown
 * trays into the unified `#screen-meta` / `#screen-meta-links` coordinator
 * alongside React-mounted trays (`AI Studio`, `Screen Options`) and WordPress
 * Core's native `Help` tray.
 *
 * 100% WordPress.org-pristine (zero licensing or phone-home code).
 *
 * @package   MDS\AdminUi
 * @copyright 2026 Musty Dungeon Studios (Walton International Business Group LLC)
 * @license   GPL-3.0-or-later
 */

declare(strict_types=1);

namespace MDS\AdminUi;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( __NAMESPACE__ . '\ScreenMetaRegistry', false ) ) {

	/**
	 * Server-side registry for custom `#screen-meta` dropdown trays.
	 *
	 * @since 2.9.0
	 */
	final class ScreenMetaRegistry {

		/**
		 * Registered tray definitions keyed by unique tray ID.
		 *
		 * @var array<string, array<string, mixed>>
		 */
		private static array $trays = array();

		/**
		 * Whether the `admin_enqueue_scripts` hook has been attached.
		 *
		 * @var bool
		 */
		private static bool $hooked = false;

		/**
		 * Attach the admin enqueue hook once.
		 *
		 * @return void
		 */
		public static function init(): void {
			if ( self::$hooked ) {
				return;
			}
			self::$hooked = true;
			add_action( 'admin_enqueue_scripts', array( self::class, 'output_boot_payload' ), 99 );
		}

		/**
		 * Register a custom dropdown tray for `#screen-meta` / `#screen-meta-links`.
		 *
		 * Custom trays are ordered left-to-right by `priority` (clamped `10`–`79`),
		 * keeping `Screen Options` (`90`) and WordPress `Help` (`100`) pinned right.
		 *
		 * @param array<string, mixed> $args {
		 *     Tray registration arguments.
		 *
		 *     @type string        $id           Unique tray slug (required).
		 *     @type string        $label        Button label text (required).
		 *     @type int           $priority     Optional sort order (`10`–`79`, default `50`).
		 *     @type string        $html         Optional static HTML body (sanitized with `wp_kses_post`).
		 *     @type callable|null $callback     Optional callable returning panel HTML.
		 *     @type array<string> $screens      Optional list of screen IDs or `page` slugs to scope this tray.
		 *     @type string        $button_class Optional extra CSS class for the toggle button.
		 *     @type string        $panel_class  Optional extra CSS class for the tray panel.
		 * }
		 * @return void
		 */
		public static function register_tray( array $args ): void {
			$id    = sanitize_key( (string) ( $args['id'] ?? '' ) );
			$label = trim( sanitize_text_field( (string) ( $args['label'] ?? '' ) ) );

			if ( '' === $id || '' === $label ) {
				return;
			}

			$priority = (int) ( $args['priority'] ?? 50 );
			$priority = max( 10, min( 79, $priority ) );

			self::$trays[ $id ] = array(
				'id'           => $id,
				'label'        => $label,
				'priority'     => $priority,
				'html'         => (string) ( $args['html'] ?? '' ),
				'callback'     => isset( $args['callback'] ) && is_callable( $args['callback'] ) ? $args['callback'] : null,
				'screens'      => isset( $args['screens'] ) && is_array( $args['screens'] ) ? array_values( array_map( 'strval', $args['screens'] ) ) : array(),
				'button_class' => sanitize_html_class( (string) ( $args['button_class'] ?? '' ) ),
				'panel_class'  => sanitize_html_class( (string) ( $args['panel_class'] ?? '' ) ),
			);

			self::init();
		}

		/**
		 * Unregister a previously registered tray by ID.
		 *
		 * @param string $id Tray slug.
		 * @return void
		 */
		public static function unregister_tray( string $id ): void {
			unset( self::$trays[ sanitize_key( $id ) ] );
		}

		/**
		 * Output matching screen trays to `mds-admin-ui-js` via `wp_add_inline_script()`.
		 *
		 * @return void
		 */
		public static function output_boot_payload(): void {
			if ( empty( self::$trays ) || ! wp_script_is( AdminUiLoader::SCRIPT_HANDLE, 'enqueued' ) ) {
				return;
			}

			$screen    = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
			$screen_id = $screen ? (string) $screen->id : '';
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only admin page slug check.
			$page_slug = isset( $_GET['page'] ) ? sanitize_key( (string) wp_unslash( $_GET['page'] ) ) : '';

			$payload = array();
			foreach ( self::$trays as $tray ) {
				if ( ! empty( $tray['screens'] ) ) {
					$matched = in_array( $screen_id, $tray['screens'], true )
						|| ( '' !== $page_slug && in_array( $page_slug, $tray['screens'], true ) );
					if ( ! $matched ) {
						continue;
					}
				}

				$html = $tray['html'];
				if ( null !== $tray['callback'] ) {
					ob_start();
					$returned = call_user_func( $tray['callback'], $screen );
					$buffered = (string) ob_get_clean();
					if ( is_string( $returned ) && '' !== $returned ) {
						$html = $returned;
					} elseif ( '' !== $buffered ) {
						$html = $buffered;
					}
				}

				$payload[] = array(
					'id'          => $tray['id'],
					'label'       => $tray['label'],
					'priority'    => $tray['priority'],
					'html'        => wp_kses_post( $html ),
					'buttonClass' => $tray['button_class'],
					'panelClass'  => $tray['panel_class'],
				);
			}

			if ( empty( $payload ) ) {
				return;
			}

			wp_add_inline_script(
				AdminUiLoader::SCRIPT_HANDLE,
				'window.mdsScreenMetaTraysBoot = (window.mdsScreenMetaTraysBoot || []).concat(' . wp_json_encode( $payload ) . ');',
				'before'
			);
		}
	}
}
