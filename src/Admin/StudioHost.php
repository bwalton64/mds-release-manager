<?php
/**
 * Neutral, WordPress.org-Pristine CPT Studio Modal Host (`mds-release-manager`).
 *
 * Enqueues `sdk/ui` on `release` and `artist` post edit screens and fires `mds_rm_cpt_enqueue`
 * so any active companion plugin can register its own sidebar section in `window.MdsStudioRegistry`.
 * Zero licensing, zero paid plugin references, zero phone-home code.
 *
 * @package   MDS\ReleaseManager
 * @copyright 2026 Musty Dungeon Studios (Walton International Business Group LLC)
 * @license   GPL-3.0-or-later
 * @since     3.3.0
 */

declare(strict_types=1);

namespace MDS\ReleaseManager\Admin;

use MDS\AdminUi\AdminUiLoader;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Provides the neutral CPT modal enqueue bridge on `release` and `artist` edit screens.
 *
 * @since 3.3.0
 */
final class StudioHost {

	/**
	 * Register CPT edit screen hooks.
	 *
	 * @return void
	 */
	public static function register_hooks(): void {
		add_action( 'admin_enqueue_scripts', array( self::class, 'enqueue_studio' ), 15 );
	}

	/**
	 * Enqueue `sdk/ui` and fire `mds_rm_cpt_enqueue` on `release` and `artist` edit screens.
	 *
	 * @param string $hook Current WP Admin page hook.
	 * @return void
	 */
	public static function enqueue_studio( string $hook ): void {
		if ( ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) ) {
			return;
		}

		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || ! in_array( $screen->post_type, array( 'release', 'artist' ), true ) ) {
			return;
		}

		$ui_loader = MDS_RM_PATH . 'sdk/ui/AdminUiLoader.php';
		if ( ! class_exists( AdminUiLoader::class ) && is_readable( $ui_loader ) ) {
			require_once $ui_loader;
		}
		if ( class_exists( AdminUiLoader::class ) ) {
			AdminUiLoader::register( AdminUiLoader::VERSION, MDS_RM_URL . 'sdk/ui/', MDS_RM_PATH . 'sdk/ui/' );
			AdminUiLoader::enqueue();
		}

		$post_id = isset( $_GET['post'] ) ? absint( $_GET['post'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only post ID inspection.

		/**
		 * Fires on `release` and `artist` edit screens after `sdk/ui` is enqueued so neutral
		 * companion AddOns can register CPT Studio sections via `window.MdsStudioRegistry`.
		 *
		 * @since 3.3.0
		 * @param string $post_type     Active CPT slug (`release` or `artist`).
		 * @param int    $post_id       Current post ID (0 on post-new.php).
		 * @param string $script_handle Shared UI script handle.
		 */
		do_action( 'mds_rm_cpt_enqueue', (string) $screen->post_type, $post_id, AdminUiLoader::SCRIPT_HANDLE );
	}
}
