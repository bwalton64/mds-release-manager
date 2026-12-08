<?php
/**
 * Unified Action Scheduler & WP-Cron Queue Manager (`MDS\SuiteSdk\Queue\ActionQueueManager`).
 *
 * Powers both:
 *   - `mds-cloud-gateway` Queue Debugger (`group = 'mds-gateway'`)
 *   - `mds-backstage` Suite Queue Debugger (`group = 'mds-suite'`)
 *
 * Uses WooCommerce/standalone Action Scheduler (`as_*`) when available and falls back
 * gracefully to WP-Cron + a lightweight ledger option when Action Scheduler is absent.
 *
 * @package   MDS\SuiteSdk
 * @copyright 2026 Musty Dungeon Studios (Walton International Business Group LLC)
 * @license   GPL-3.0-or-later
 * @since     1.3.0
 */

declare(strict_types=1);

namespace MDS\SuiteSdk\Queue;

use MDS\SuiteSdk\Diagnostics\MdsLogger;
use MDS\SuiteSdk\Diagnostics\QueryMonitorBridge;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( __NAMESPACE__ . '\ActionQueueManager', false ) ) {

	/**
	 * Unified async job scheduler & debugging controller.
	 *
	 * @since 1.3.0
	 */
	final class ActionQueueManager {

		public const GROUP_GATEWAY = 'mds-gateway';
		public const GROUP_SUITE   = 'mds-suite';

		/**
		 * Enqueue an async action (runs ASAP in background via Action Scheduler or WP-Cron).
		 *
		 * @param string               $hook  Action hook name.
		 * @param array<string, mixed> $args  Hook arguments.
		 * @param string               $group Queue group (`mds-gateway` or `mds-suite`).
		 * @return int Action ID (or 0 on WP-Cron fallback).
		 */
		public static function enqueue( string $hook, array $args = array(), string $group = self::GROUP_SUITE ): int {
			$action_id = 0;
			if ( function_exists( 'as_enqueue_async_action' ) ) {
				$action_id = (int) as_enqueue_async_action( $hook, $args, $group );
			} elseif ( function_exists( 'wp_schedule_single_event' ) ) {
				wp_schedule_single_event( time() + 5, $hook, array( $args ) );
			}

			if ( class_exists( QueryMonitorBridge::class ) ) {
				QueryMonitorBridge::record_queue_dispatch( $hook, $group, 'id=' . $action_id );
			}
			return $action_id;
		}

		/**
		 * List queued/recent actions for a debugging group (`mds-gateway` or `mds-suite`).
		 *
		 * @param string $group  Queue group.
		 * @param string $status Optional status filter (`''`, `pending`, `in-progress`, `complete`, `failed`).
		 * @param int    $limit  Max rows (1..100).
		 * @return array<string, mixed>
		 */
		public static function list_actions( string $group, string $status = '', int $limit = 50 ): array {
			$limit  = max( 1, min( 100, $limit ) );
			$has_as = function_exists( 'as_get_scheduled_actions' ) && class_exists( '\\ActionScheduler_Store' );
			$items  = array();

			if ( $has_as ) {
				$query = array(
					'group'    => $group,
					'per_page' => $limit,
					'orderby'  => 'date',
					'order'    => 'DESC',
				);
				if ( '' !== $status ) {
					$query['status'] = sanitize_key( $status );
				}

				$actions = as_get_scheduled_actions( $query, OBJECT );
				$store   = \ActionScheduler_Store::instance();
				if ( is_array( $actions ) ) {
					foreach ( $actions as $action_id => $action ) {
						if ( ! is_object( $action ) ) {
							continue;
						}
						$sched   = method_exists( $action, 'get_schedule' ) ? $action->get_schedule() : null;
						$date    = ( is_object( $sched ) && method_exists( $sched, 'get_date' ) && $sched->get_date() )
							? $sched->get_date()->format( 'Y-m-d H:i:s' ) . ' UTC'
							: '';
						$items[] = array(
							'id'           => (int) $action_id,
							'hook'         => method_exists( $action, 'get_hook' ) ? (string) $action->get_hook() : '',
							'group'        => $group,
							'status'       => method_exists( $store, 'get_status' ) ? (string) $store->get_status( (int) $action_id ) : 'unknown',
							'args'         => method_exists( $action, 'get_args' ) ? (array) $action->get_args() : array(),
							'scheduled_at' => $date,
						);
					}
				}
			} elseif ( function_exists( '_get_cron_array' ) ) {
				$crons = _get_cron_array();
				if ( is_array( $crons ) ) {
					$prefix = self::GROUP_GATEWAY === $group ? 'mds_cg_' : 'mds_';
					foreach ( $crons as $ts => $hooks ) {
						if ( ! is_array( $hooks ) ) {
							continue;
						}
						foreach ( $hooks as $hook => $events ) {
							if ( 0 !== strpos( (string) $hook, $prefix ) || ! is_array( $events ) ) {
								continue;
							}
							foreach ( $events as $sig => $ev ) {
								$items[] = array(
									'id'           => (string) $sig,
									'hook'         => (string) $hook,
									'group'        => $group,
									'status'       => 'pending',
									'args'         => is_array( $ev['args'] ?? null ) ? $ev['args'] : array(),
									'scheduled_at' => gmdate( 'Y-m-d H:i:s', (int) $ts ) . ' UTC',
								);
								if ( count( $items ) >= $limit ) {
									break 3;
								}
							}
						}
					}
				}
			}

			return array(
				'engine' => $has_as ? 'action_scheduler' : 'wp_cron',
				'group'  => $group,
				'count'  => count( $items ),
				'items'  => $items,
			);
		}

		/**
		 * Execute, retry, or cancel a single queued action by ID (for Queue Debugger UI).
		 *
		 * @param string $operation `'run'`, `'retry'`, or `'cancel'`.
		 * @param int    $action_id Action Scheduler ID.
		 * @param string $group     Expected queue group.
		 * @return array{ok: bool, message: string}
		 */
		public static function manage_action( string $operation, int $action_id, string $group ): array {
			if ( $action_id <= 0 || ! class_exists( '\\ActionScheduler_Store' ) ) {
				return array(
					'ok'      => false,
					'message' => __( 'Action Scheduler is not active or invalid action ID.', 'mds-backstage' ),
				);
			}

			$store  = \ActionScheduler_Store::instance();
			$action = $store->fetch_action( $action_id );
			if ( ! is_object( $action ) || ( method_exists( $action, 'get_group' ) && $action->get_group() !== $group ) ) {
				return array(
					'ok'      => false,
					'message' => __( 'Action not found in this queue group.', 'mds-backstage' ),
				);
			}

			if ( 'cancel' === $operation ) {
				$store->cancel_action( $action_id );
				MdsLogger::info( $group, 'Canceled queued action.', array( 'action_id' => $action_id ) );
				return array(
					'ok'      => true,
					'message' => __( 'Action canceled.', 'mds-backstage' ),
				);
			}

			if ( 'retry' === $operation && function_exists( 'as_enqueue_async_action' ) ) {
				$new_id = (int) as_enqueue_async_action( $action->get_hook(), $action->get_args(), $group );
				MdsLogger::info(
					$group,
					'Re-queued action for retry.',
					array(
						'old_id' => $action_id,
						'new_id' => $new_id,
					)
				);
				return array(
					'ok'      => true,
					'message' => sprintf( 'Re-queued as action #%d.', $new_id ),
				);
			}

			if ( 'run' === $operation && class_exists( '\\ActionScheduler_QueueRunner' ) ) {
				\ActionScheduler_QueueRunner::instance()->process_action( $action_id, 'MDS Queue Debugger' );
				MdsLogger::info( $group, 'Executed queued action manually.', array( 'action_id' => $action_id ) );
				return array(
					'ok'      => true,
					'message' => __( 'Action executed immediately.', 'mds-backstage' ),
				);
			}

			return array(
				'ok'      => false,
				'message' => __( 'Unsupported queue operation.', 'mds-backstage' ),
			);
		}
	}
}
