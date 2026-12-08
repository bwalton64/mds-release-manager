<?php
/**
 * Administrator-only MDS Diagnostics tray for Hub and Spoke sites.
 *
 * @package   MDS\SuiteSdk
 * @copyright 2026 Musty Dungeon Studios (Walton International Business Group LLC)
 * @license   GPL-3.0-or-later
 */

declare(strict_types=1);

namespace MDS\SuiteSdk\Diagnostics;

use MDS\SuiteSdk\Licensing\EntitlementResolver;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( __NAMESPACE__ . '\AdminBarTray', false ) ) {

	/**
	 * Shared off-canvas Diagnostics tray.
	 */
	final class AdminBarTray {

		private const STYLE_HANDLE  = 'mds-diagnostics-tray';
		private const SCRIPT_HANDLE = 'mds-diagnostics-tray';

		/**
		 * Registered tray configuration.
		 *
		 * @var array<string, mixed>
		 */
		private static array $config = array();

		/**
		 * Whether hooks have already been registered.
		 *
		 * @var bool
		 */
		private static bool $hooked = false;

		/**
		 * Register the Diagnostics tray for the current site role.
		 *
		 * @param array<string, mixed> $config Safe tray context.
		 * @return void
		 */
		public static function register( array $config ): void {
			self::$config = array_merge( self::$config, $config );
			if ( class_exists( RequestTrace::class ) ) {
				RequestTrace::register_hooks();
			}
			if ( self::$hooked ) {
				return;
			}
			self::$hooked = true;

			add_action( 'admin_bar_menu', array( self::class, 'register_admin_bar_node' ), 85 );
			add_action( 'admin_enqueue_scripts', array( self::class, 'enqueue_assets' ) );
			add_action( 'wp_enqueue_scripts', array( self::class, 'enqueue_assets' ) );
			add_action( 'admin_footer', array( self::class, 'render_tray' ) );
			add_action( 'wp_footer', array( self::class, 'render_tray' ) );
		}

		/**
		 * Add the Diagnostics launcher to the WordPress Admin Bar.
		 *
		 * @param \WP_Admin_Bar $wp_admin_bar WordPress Admin Bar object.
		 * @return void
		 */
		public static function register_admin_bar_node( \WP_Admin_Bar $wp_admin_bar ): void {
			if ( ! self::can_view() ) {
				return;
			}

			$wp_admin_bar->add_node(
				array(
					'id'     => 'mds-diagnostics-tray',
					'title'  => '<span class="ab-icon dashicons-search" aria-hidden="true"></span><span class="ab-label">' . esc_html__( 'Diagnostics', 'mds-backstage' ) . '</span>',
					'href'   => '#mds-diagnostics-panel',
					'parent' => 'top-secondary',
					'meta'   => array(
						'title' => esc_attr__( 'Open MDS Diagnostics', 'mds-backstage' ),
					),
				)
			);
		}

		/**
		 * Enqueue tray behavior only for authorized administrators.
		 *
		 * @return void
		 */
		public static function enqueue_assets(): void {
			if ( ! self::can_view() ) {
				return;
			}

			$version = class_exists( '\MDS\SuiteSdk\SuiteSdkLoader' ) ? \MDS\SuiteSdk\SuiteSdkLoader::active_version() : '1.0.0';
			wp_register_style( self::STYLE_HANDLE, false, array( 'admin-bar' ), $version );
			wp_enqueue_style( self::STYLE_HANDLE );
			wp_add_inline_style( self::STYLE_HANDLE, self::styles() );

			wp_register_script( self::SCRIPT_HANDLE, false, array( 'wp-api-fetch' ), $version, true );
			wp_enqueue_script( self::SCRIPT_HANDLE );
			wp_add_inline_script( self::SCRIPT_HANDLE, self::script(), 'after' );
		}

		/**
		 * Render the tray and safe overview data.
		 *
		 * @return void
		 */
		public static function render_tray(): void {
			if ( ! self::can_view() ) {
				return;
			}

			$overview = self::overview();
			?>
			<div id="mds-diagnostics-backdrop" class="mds-diagnostics-backdrop" hidden></div>
			<aside id="mds-diagnostics-panel" class="mds-diagnostics-tray" role="dialog" aria-modal="true" aria-labelledby="mds-diagnostics-title" tabindex="-1" data-ssot-endpoint="<?php echo esc_attr( (string) ( self::$config['ssot_endpoint'] ?? '' ) ); ?>" hidden>
				<header class="mds-diagnostics-header">
					<div>
						<p class="mds-diagnostics-eyebrow"><?php esc_html_e( 'MDS Suite', 'mds-backstage' ); ?></p>
						<h2 id="mds-diagnostics-title"><?php esc_html_e( 'Diagnostics', 'mds-backstage' ); ?></h2>
					</div>
					<button type="button" class="mds-diagnostics-close" aria-label="<?php esc_attr_e( 'Close Diagnostics', 'mds-backstage' ); ?>">&times;</button>
				</header>
				<nav class="mds-diagnostics-tabs" aria-label="<?php esc_attr_e( 'Diagnostics sections', 'mds-backstage' ); ?>">
					<button type="button" class="is-active" data-mds-diagnostics-tab="overview" aria-current="page"><?php esc_html_e( 'Overview', 'mds-backstage' ); ?></button>
					<button type="button" data-mds-diagnostics-tab="ssot" <?php disabled( empty( self::$config['ssot_endpoint'] ) ); ?>><?php esc_html_e( 'SSOT Compare', 'mds-backstage' ); ?></button>
					<button type="button" data-mds-diagnostics-tab="spy"><?php esc_html_e( 'Function Spy', 'mds-backstage' ); ?></button>
				</nav>
				<div class="mds-diagnostics-body" data-mds-diagnostics-pane="overview">
					<p class="mds-diagnostics-intro"><?php esc_html_e( 'Safe health and connection context for this site. Use SSOT Compare for read-only value and storage mapping, or Function Spy for explicitly started page-session call tracing.', 'mds-backstage' ); ?></p>
					<div class="mds-diagnostics-grid">
						<?php foreach ( $overview as $item ) : ?>
							<div class="mds-diagnostics-card">
								<span class="mds-diagnostics-label"><?php echo esc_html( (string) $item['label'] ); ?></span>
								<strong class="mds-diagnostics-value<?php echo ! empty( $item['tone'] ) ? ' is-' . esc_attr( (string) $item['tone'] ) : ''; ?>"><?php echo esc_html( (string) $item['value'] ); ?></strong>
								<?php if ( ! empty( $item['detail'] ) ) : ?>
									<span class="mds-diagnostics-detail"><?php echo esc_html( (string) $item['detail'] ); ?></span>
								<?php endif; ?>
							</div>
						<?php endforeach; ?>
					</div>
					<div class="mds-diagnostics-note">
						<strong><?php esc_html_e( 'Privacy by default', 'mds-backstage' ); ?></strong>
						<p><?php esc_html_e( 'This view does not store recordings, post values, credentials, or raw payloads. SSOT Compare exposes value names and sizes; Function Spy requires an explicit start action and clears on navigation.', 'mds-backstage' ); ?></p>
					</div>
				</div>
				<div class="mds-diagnostics-body" data-mds-diagnostics-pane="ssot" hidden>
					<p class="mds-diagnostics-intro"><?php esc_html_e( 'Compare the Distributor field across the current Release, Catalog Lookup request, Hub/Gateway SSOT, WooCommerce, and Spoke snapshots. This tool is read-only.', 'mds-backstage' ); ?></p>
					<div class="mds-diagnostics-compare-controls">
						<label>
							<span><?php esc_html_e( 'Release ID', 'mds-backstage' ); ?></span>
							<input type="number" min="1" id="mds-diagnostics-release-id" value="<?php echo esc_attr( (string) ( isset( $_GET['post'] ) ? absint( wp_unslash( $_GET['post'] ) ) : 0 ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>" />
						</label>
						<button type="button" class="button button-primary" id="mds-diagnostics-compare"><?php esc_html_e( 'Compare Current Values', 'mds-backstage' ); ?></button>
						<?php if ( 'hub' === (string) ( self::$config['role'] ?? '' ) ) : ?>
							<button type="button" class="button" id="mds-diagnostics-compare-spokes"><?php esc_html_e( 'Compare Spokes (Signed)', 'mds-backstage' ); ?></button>
						<?php endif; ?>
					</div>
					<div id="mds-diagnostics-compare-status" class="mds-diagnostics-compare-status" role="status" aria-live="polite"></div>
					<div id="mds-diagnostics-compare-results" class="mds-diagnostics-compare-results"></div>
					<div id="mds-diagnostics-meta-audit" class="mds-diagnostics-meta-audit"></div>
				</div>
				<div class="mds-diagnostics-body" data-mds-diagnostics-pane="spy" hidden>
					<p class="mds-diagnostics-intro"><?php esc_html_e( 'Record MDS-owned browser requests and server call boundaries for this page only. Payloads are redacted, capped, and discarded on navigation. Start recording before reproducing a Catalog Studio save.', 'mds-backstage' ); ?></p>
					<div class="mds-diagnostics-spy-controls">
						<button type="button" class="button button-primary" id="mds-diagnostics-spy-start"><?php esc_html_e( 'Start Recording', 'mds-backstage' ); ?></button>
						<button type="button" class="button" id="mds-diagnostics-spy-stop" disabled><?php esc_html_e( 'Stop Recording', 'mds-backstage' ); ?></button>
						<button type="button" class="button" id="mds-diagnostics-spy-clear"><?php esc_html_e( 'Clear', 'mds-backstage' ); ?></button>
						<span id="mds-diagnostics-spy-status" role="status" aria-live="polite"><?php esc_html_e( 'Not recording', 'mds-backstage' ); ?></span>
					</div>
					<ol id="mds-diagnostics-spy-events" class="mds-diagnostics-spy-events"></ol>
				</div>
			</aside>
			<?php
		}

		/**
		 * Build safe overview rows.
		 *
		 * @return array<int, array<string, string>>
		 */
		private static function overview(): array {
			$role = sanitize_key( (string) ( self::$config['role'] ?? 'site' ) );
			$role = 'hub' === $role ? __( 'Backstage Hub', 'mds-backstage' ) : ( 'spoke' === $role ? __( 'Backstage Spoke', 'mds-backstage' ) : __( 'MDS Site', 'mds-backstage' ) );

			$environment = DiagnosticsEngine::is_production_environment() ? __( 'Production', 'mds-backstage' ) : __( 'Non-Production', 'mds-backstage' );
			$status      = DiagnosticsEngine::get_debug_status();
			$mode        = ! empty( $status['enabled'] ) ? __( 'Active', 'mds-backstage' ) : __( 'Off', 'mds-backstage' );
			$health      = EntitlementResolver::get_health_state();

			$rows = array(
				array(
					'label' => __( 'Site role', 'mds-backstage' ),
					'value' => $role,
				),
				array(
					'label' => __( 'Environment', 'mds-backstage' ),
					'value' => $environment,
				),
				array(
					'label'  => __( 'Diagnostics policy', 'mds-backstage' ),
					'value'  => $mode,
					'detail' => (string) ( $status['source'] ?? 'off' ),
					'tone'   => ! empty( $status['enabled'] ) ? 'active' : 'neutral',
				),
				array(
					'label'  => __( 'Entitlement health', 'mds-backstage' ),
					'value'  => ucfirst( (string) ( $health['state'] ?? 'unseeded' ) ),
					'detail' => (string) ( $health['source'] ?? 'none' ),
					'tone'   => in_array( (string) ( $health['state'] ?? '' ), array( 'fresh', 'network_local' ), true ) ? 'active' : 'warning',
				),
				array(
					'label'  => __( 'Suite SDK', 'mds-backstage' ),
					'value'  => class_exists( '\MDS\SuiteSdk\SuiteSdkLoader' ) ? \MDS\SuiteSdk\SuiteSdkLoader::active_version() : __( 'Unavailable', 'mds-backstage' ),
					'detail' => __( 'Highest registered version', 'mds-backstage' ),
				),
				array(
					'label' => __( 'Plugin version', 'mds-backstage' ),
					'value' => (string) ( self::$config['plugin_version'] ?? 'unknown' ),
				),
			);

			$provider = self::$config['health_provider'] ?? null;
			if ( is_callable( $provider ) ) {
				$extra = call_user_func( $provider );
				if ( is_array( $extra ) ) {
					foreach ( $extra as $item ) {
						if ( ! is_array( $item ) || empty( $item['label'] ) || ! array_key_exists( 'value', $item ) ) {
							continue;
						}
						$rows[] = array(
							'label'  => sanitize_text_field( (string) $item['label'] ),
							'value'  => sanitize_text_field( (string) $item['value'] ),
							'detail' => sanitize_text_field( (string) ( $item['detail'] ?? '' ) ),
							'tone'   => sanitize_key( (string) ( $item['tone'] ?? '' ) ),
						);
					}
				}
			}

			return $rows;
		}

		/**
		 * Check if the current user can open Diagnostics.
		 *
		 * @return bool
		 */
		private static function can_view(): bool {
			return is_user_logged_in() && current_user_can( 'manage_options' ) && is_admin_bar_showing();
		}

		/**
		 * Return scoped tray styles.
		 *
		 * @return string
		 */
		private static function styles(): string {
			return <<<'CSS'
#wpadminbar #wp-admin-bar-mds-diagnostics-tray > .ab-item{display:flex!important;align-items:center;gap:3px}
.mds-diagnostics-backdrop{position:fixed;inset:0;background:rgba(0,0,0,.42);z-index:99998}
.mds-diagnostics-tray{position:fixed;top:0;right:0;bottom:0;width:min(520px,100vw);z-index:99999;background:#f0f0f1;color:#1d2327;box-shadow:-12px 0 32px rgba(0,0,0,.25);overflow:auto;font:14px/1.5 -apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif}
.mds-diagnostics-header{position:sticky;top:0;z-index:1;display:flex;align-items:center;justify-content:space-between;gap:16px;padding:18px 20px;background:#1d2327;color:#fff;border-bottom:1px solid #3c434a}
.mds-diagnostics-header h2{margin:0;color:#fff;font-size:22px;line-height:1.2}
.mds-diagnostics-eyebrow{margin:0 0 3px;color:#c3c4c7;font-size:11px;font-weight:700;letter-spacing:.08em;text-transform:uppercase}
.mds-diagnostics-close{border:0;background:transparent;color:#fff;font-size:30px;line-height:1;cursor:pointer}
.mds-diagnostics-tabs{display:flex;gap:4px;padding:10px 16px;background:#fff;border-bottom:1px solid #dcdcde;overflow:auto}
.mds-diagnostics-tabs button{flex:0 0 auto;border:0;border-radius:999px;padding:7px 11px;background:#f6f7f7;color:#3c434a;font-weight:600;cursor:pointer}
.mds-diagnostics-tabs button.is-active{background:#2271b1;color:#fff}
.mds-diagnostics-tabs button:disabled{opacity:.55;cursor:not-allowed}
.mds-diagnostics-body{padding:18px 20px 28px}
.mds-diagnostics-intro{margin:0 0 16px;color:#50575e}
.mds-diagnostics-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:10px}
.mds-diagnostics-card{display:flex;flex-direction:column;gap:4px;padding:13px;background:#fff;border:1px solid #dcdcde;border-radius:6px}
.mds-diagnostics-label{color:#646970;font-size:11px;font-weight:700;letter-spacing:.04em;text-transform:uppercase}
.mds-diagnostics-value{font-size:16px;word-break:break-word}
.mds-diagnostics-value.is-active{color:#007017}
.mds-diagnostics-value.is-warning{color:#8a5300}
.mds-diagnostics-detail{color:#646970;font-size:12px}
.mds-diagnostics-note{margin-top:16px;padding:14px;background:#f0f6fc;border-left:4px solid #2271b1;border-radius:4px}
.mds-diagnostics-note p{margin:4px 0 0}
.mds-diagnostics-compare-controls{display:flex;align-items:end;gap:8px;flex-wrap:wrap;margin-bottom:12px}
.mds-diagnostics-compare-controls label{display:flex;flex-direction:column;gap:3px;font-weight:600}
.mds-diagnostics-compare-controls input{width:110px;padding:6px 8px}
.mds-diagnostics-compare-status{min-height:22px;margin-bottom:10px;color:#50575e}
.mds-diagnostics-compare-results{display:grid;gap:10px}
.mds-diagnostics-compare-group{padding:12px;background:#fff;border:1px solid #dcdcde;border-radius:6px}
.mds-diagnostics-compare-group h3{margin:0 0 8px;font-size:14px}
.mds-diagnostics-compare-row{display:grid;grid-template-columns:minmax(120px,1fr) minmax(120px,1.2fr);gap:8px;padding:7px 0;border-top:1px solid #f0f0f1}
.mds-diagnostics-compare-row:first-child{border-top:0}
.mds-diagnostics-compare-row code{overflow-wrap:anywhere;white-space:normal}
.mds-diagnostics-compare-row.is-warning strong{color:#8a5300}
.mds-diagnostics-compare-row.is-active strong{color:#007017}
.mds-diagnostics-meta-audit{margin-top:12px;padding:12px;background:#fff;border:1px solid #dcdcde;border-radius:6px}
.mds-diagnostics-meta-audit h3{margin:0 0 8px;font-size:14px}
.mds-diagnostics-meta-summary{display:flex;gap:10px;flex-wrap:wrap;margin-bottom:10px;color:#50575e;font-size:12px}
.mds-diagnostics-meta-table{width:100%;border-collapse:collapse;font-size:12px}
.mds-diagnostics-meta-table th,.mds-diagnostics-meta-table td{padding:6px;border:1px solid #dcdcde;text-align:left}
.mds-diagnostics-meta-table th{background:#f6f7f7}
.mds-diagnostics-meta-table tr.is-warning td{background:#fff8e5}
.mds-diagnostics-spy-controls{display:flex;align-items:center;gap:8px;flex-wrap:wrap;margin-bottom:14px}
.mds-diagnostics-spy-controls span{color:#50575e;font-size:12px;font-weight:600}
.mds-diagnostics-spy-events{margin:0;padding:0;list-style:none;display:grid;gap:8px}
.mds-diagnostics-spy-event{padding:10px 12px;background:#fff;border:1px solid #dcdcde;border-left:4px solid #2271b1;border-radius:4px}
.mds-diagnostics-spy-event.is-finish{border-left-color:#007017}
.mds-diagnostics-spy-event.is-error{border-left-color:#b32d2e}
.mds-diagnostics-spy-event-head{display:flex;justify-content:space-between;gap:10px;font-weight:600}
.mds-diagnostics-spy-event pre{max-height:160px;margin:7px 0 0;padding:8px;overflow:auto;background:#f6f7f7;font-size:11px;white-space:pre-wrap;overflow-wrap:anywhere}
@media (prefers-reduced-motion:no-preference){.mds-diagnostics-tray{animation:mdsDiagnosticsIn .18s ease-out}@keyframes mdsDiagnosticsIn{from{transform:translateX(100%)}to{transform:translateX(0)}}}
CSS;
		}

		/**
		 * Return accessible open/close behavior.
		 *
		 * @return string
		 */
		private static function script(): string {
			return <<<'JS'
(function(){
	'use strict';
	var launcher = document.querySelector('#wp-admin-bar-mds-diagnostics-tray .ab-item');
	var panel = document.getElementById('mds-diagnostics-panel');
	var backdrop = document.getElementById('mds-diagnostics-backdrop');
	if (!launcher || !panel || !backdrop) { return; }
	var lastFocus = null;
	var previousOverflow = '';
	var endpoint = panel.dataset.ssotEndpoint || '';
	var spyRecording = false;
	var spyEvents = [];
	function focusables() {
		return Array.prototype.slice.call(panel.querySelectorAll('button:not([disabled]),a[href],input:not([disabled]),select:not([disabled]),textarea:not([disabled]),[tabindex]:not([tabindex="-1"])'));
	}
	function openPanel(event) {
		if (event) { event.preventDefault(); }
		lastFocus = document.activeElement;
		previousOverflow = document.body.style.overflow;
		panel.hidden = false;
		backdrop.hidden = false;
		document.body.style.overflow = 'hidden';
		launcher.setAttribute('aria-expanded', 'true');
		panel.focus();
	}
	function closePanel() {
		panel.hidden = true;
		backdrop.hidden = true;
		document.body.style.overflow = previousOverflow;
		launcher.setAttribute('aria-expanded', 'false');
		if (lastFocus && typeof lastFocus.focus === 'function') { lastFocus.focus(); }
	}
	launcher.setAttribute('aria-controls', 'mds-diagnostics-panel');
	launcher.setAttribute('aria-expanded', 'false');
	launcher.addEventListener('click', openPanel);
	panel.querySelector('.mds-diagnostics-close').addEventListener('click', closePanel);
	backdrop.addEventListener('click', closePanel);
	panel.querySelectorAll('[data-mds-diagnostics-tab]').forEach(function(button){
		button.addEventListener('click', function(){
			var target = button.dataset.mdsDiagnosticsTab;
			panel.querySelectorAll('[data-mds-diagnostics-tab]').forEach(function(tab){
				tab.classList.toggle('is-active', tab === button);
				if (tab === button) { tab.setAttribute('aria-current', 'page'); }
				else { tab.removeAttribute('aria-current'); }
			});
			panel.querySelectorAll('[data-mds-diagnostics-pane]').forEach(function(pane){
				pane.hidden = pane.dataset.mdsDiagnosticsPane !== target;
			});
		});
	});
	function addRow(group, row) {
		var item = document.createElement('div');
		item.className = 'mds-diagnostics-compare-row' + (row.tone ? ' is-' + row.tone : '');
		var label = document.createElement('span');
		label.textContent = row.label || '';
		var value = document.createElement('strong');
		value.textContent = row.value ? String(row.value) : '—';
		item.appendChild(label);
		item.appendChild(value);
		if (row.detail) {
			var detail = document.createElement('code');
			detail.style.gridColumn = '1 / -1';
			detail.textContent = row.detail;
			item.appendChild(detail);
		}
		group.appendChild(item);
	}
	function renderCompare(data) {
		var host = document.getElementById('mds-diagnostics-compare-results');
		host.textContent = '';
		[
			{ title: 'Current layers', rows: data.layers || [] },
			{ title: 'WooCommerce products', rows: data.woocommerce || [] },
			{ title: 'Spoke snapshots', rows: data.spokes || [] }
		].forEach(function(section){
			if (!section.rows.length) { return; }
			var group = document.createElement('section');
			group.className = 'mds-diagnostics-compare-group';
			var title = document.createElement('h3');
			title.textContent = section.title;
			group.appendChild(title);
			section.rows.forEach(function(row){ addRow(group, row); });
			host.appendChild(group);
		});
		if (data.spoke_limit && data.spoke_limit.truncated) {
			var spokeLimit = document.createElement('div');
			spokeLimit.className = 'notice notice-warning inline';
			spokeLimit.textContent = 'Compared the first ' + data.spoke_limit.inspected + ' Spokes. Refine the fleet or compare additional sites individually to avoid a long-running request.';
			host.appendChild(spokeLimit);
		}
		var auditHost = document.getElementById('mds-diagnostics-meta-audit');
		auditHost.textContent = '';
		if (data.meta_audit) {
			var audit = data.meta_audit;
			var auditTitle = document.createElement('h3');
			auditTitle.textContent = 'Release Post Meta Inventory';
			auditHost.appendChild(auditTitle);
			var summary = document.createElement('div');
			summary.className = 'mds-diagnostics-meta-summary';
			summary.textContent = audit.key_count + ' keys · ' + audit.mapped_count + ' mapped · ' + audit.orphan_count + ' potential orphans · ' + audit.duplicate_rows + ' duplicate rows · ' + audit.total_bytes + ' bytes';
			auditHost.appendChild(summary);
			var table = document.createElement('table');
			table.className = 'mds-diagnostics-meta-table';
			table.innerHTML = '<thead><tr><th>Meta key</th><th>Class</th><th>Rows</th><th>Bytes</th></tr></thead>';
			var tbody = document.createElement('tbody');
			(audit.rows || []).forEach(function(row){
				var tr = document.createElement('tr');
				if (row.count > 1 || row.bytes >= 10000 || row.classification === 'potential-orphan') { tr.className = 'is-warning'; }
				[row.key, row.classification, row.count, row.bytes].forEach(function(value){
					var td = document.createElement('td');
					td.textContent = String(value);
					tr.appendChild(td);
				});
				tbody.appendChild(tr);
			});
			table.appendChild(tbody);
			auditHost.appendChild(table);
		}
	}
	function compare(includeSpokes) {
		var releaseId = parseInt(document.getElementById('mds-diagnostics-release-id').value, 10) || 0;
		var status = document.getElementById('mds-diagnostics-compare-status');
		if (!releaseId || !endpoint || !window.wp || !window.wp.apiFetch) {
			status.textContent = 'Enter a valid Release ID.';
			return;
		}
		status.textContent = includeSpokes ? 'Comparing signed Spoke snapshots…' : 'Comparing current values…';
		var params = new URLSearchParams();
		var last = window.mdsDiagnosticsLastRequest || null;
		if (last && last.postId === releaseId && last.distributor) { params.set('incoming_value', last.distributor); }
		if (includeSpokes) { params.set('include_spokes', '1'); }
		window.wp.apiFetch({ path: endpoint + releaseId + (params.toString() ? '?' + params.toString() : '') })
			.then(function(data){ renderCompare(data); status.textContent = 'Comparison complete. ' + ((last && last.distributor) ? 'Catalog Lookup request captured for this page.' : 'No Catalog Lookup request captured; reload after applying a field.'); })
			.catch(function(error){ status.textContent = (error && error.message) || 'Comparison failed.'; });
	}
	var compareButton = document.getElementById('mds-diagnostics-compare');
	var compareSpokesButton = document.getElementById('mds-diagnostics-compare-spokes');
	if (compareButton) { compareButton.addEventListener('click', function(){ compare(false); }); }
	if (compareSpokesButton) { compareSpokesButton.addEventListener('click', function(){ compare(true); }); }
	function renderSpy() {
		var list = document.getElementById('mds-diagnostics-spy-events');
		var start = document.getElementById('mds-diagnostics-spy-start');
		var stop = document.getElementById('mds-diagnostics-spy-stop');
		var status = document.getElementById('mds-diagnostics-spy-status');
		start.disabled = spyRecording;
		stop.disabled = !spyRecording;
		status.textContent = spyRecording ? 'Recording (' + spyEvents.length + ' events)' : 'Not recording';
		list.textContent = '';
		var counts = {};
		spyEvents.forEach(function(event){
			if (event.phase === 'begin' || event.phase === 'event') {
				counts[event.name] = (counts[event.name] || 0) + 1;
			}
		});
		spyEvents.slice().reverse().forEach(function(event){
			var item = document.createElement('li');
			item.className = 'mds-diagnostics-spy-event is-' + (event.outcome === 'error' ? 'error' : (event.phase || 'event'));
			var head = document.createElement('div');
			head.className = 'mds-diagnostics-spy-event-head';
			var name = document.createElement('span');
			name.textContent = (event.name || 'event') + (counts[event.name] > 1 && (event.phase === 'begin' || event.phase === 'event') ? ' ×' + counts[event.name] : '');
			var timing = document.createElement('span');
			timing.textContent = event.duration_ms !== undefined ? event.duration_ms + ' ms' : (event.at ? new Date(event.at).toLocaleTimeString() : '');
			head.appendChild(name);
			head.appendChild(timing);
			item.appendChild(head);
			var detail = event.detail;
			if (detail && Object.keys(detail).length) {
				var pre = document.createElement('pre');
				pre.textContent = JSON.stringify(detail, null, 2);
				item.appendChild(pre);
			}
			list.appendChild(item);
		});
	}
	document.getElementById('mds-diagnostics-spy-start').addEventListener('click', function(){ spyRecording = true; spyEvents = []; renderSpy(); });
	document.getElementById('mds-diagnostics-spy-stop').addEventListener('click', function(){ spyRecording = false; renderSpy(); });
	document.getElementById('mds-diagnostics-spy-clear').addEventListener('click', function(){ spyEvents = []; renderSpy(); });
	if (window.wp && window.wp.apiFetch && typeof window.wp.apiFetch.use === 'function') {
		window.wp.apiFetch.use(function(options, next){
			if (!spyRecording) { return next(options); }
			var traceId = window.crypto && window.crypto.randomUUID ? window.crypto.randomUUID() : String(Date.now());
			var started = window.performance ? performance.now() : Date.now();
			options.headers = Object.assign({}, options.headers || {}, { 'X-MDS-Diagnostics-Trace': traceId });
			var requestName = (options.method || 'GET') + ' ' + (options.path || options.url || '');
			return next(options).then(function(response){
				var duration = Math.round((window.performance ? performance.now() : Date.now()) - started);
				spyEvents.push({ phase: 'finish', name: requestName, at: Date.now(), duration_ms: duration, outcome: 'success', detail: {} });
				var trace = response && response._mds_diagnostics_trace;
				if (trace && Array.isArray(trace.events)) {
					trace.events.forEach(function(event){
						spyEvents.push({
							phase: event.phase || 'event',
							name: event.name || 'Server call',
							at: event.timestamp ? event.timestamp * 1000 : Date.now(),
							duration_ms: event.duration_ms,
							outcome: event.outcome,
							detail: event.detail || {},
						});
					});
				}
				spyEvents = spyEvents.slice(-150);
				renderSpy();
				return response;
			}).catch(function(error){
				spyEvents.push({ phase: 'finish', name: requestName, at: Date.now(), duration_ms: Math.round((window.performance ? performance.now() : Date.now()) - started), outcome: 'error', detail: { message: (error && error.message) || 'Request failed' } });
				renderSpy();
				throw error;
			});
		});
	}
	renderSpy();
	document.addEventListener('keydown', function(event){
		if (panel.hidden) { return; }
		if (event.key === 'Escape') { closePanel(); return; }
		if (event.key !== 'Tab') { return; }
		var items = focusables();
		if (!items.length) { return; }
		var first = items[0];
		var last = items[items.length - 1];
		if (event.shiftKey && document.activeElement === first) { event.preventDefault(); last.focus(); }
		else if (!event.shiftKey && document.activeElement === last) { event.preventDefault(); first.focus(); }
	});
})();
JS;
		}
	}
}
