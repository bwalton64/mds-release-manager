<?php
/**
 * Release Studio settings page.
 *
 * @package   MDS\ReleaseStudio
 * @copyright 2026 Musty Dungeon Studios (Walton International Business Group LLC)
 * @license   GPL-3.0-or-later
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

( static function ( array $args ): void {
	$render_tooltip = static function ( string $text ): void {
		printf(
			' <button type="button" class="mds-tooltip-trigger" aria-label="%1$s" data-tooltip="%1$s"><span class="dashicons dashicons-editor-help" aria-hidden="true"></span></button>',
			esc_attr( $text )
		);
	};

	$render_section_info = static function ( string $title, string $summary, string $impact = '' ): void {
		?>
		<div class="mds-section-info" role="note">
			<span class="dashicons dashicons-info-outline mds-section-info__icon" aria-hidden="true"></span>
			<div class="mds-section-info__body">
				<strong class="mds-section-info__title"><?php echo esc_html( $title ); ?></strong>
				<p class="mds-section-info__summary"><?php echo esc_html( $summary ); ?></p>
				<?php if ( '' !== $impact ) : ?>
					<p class="mds-section-info__inheritance"><strong><?php esc_html_e( 'Impact:', 'mds-release-studio' ); ?></strong> <?php echo esc_html( $impact ); ?></p>
				<?php endif; ?>
			</div>
		</div>
		<?php
	};
	$brand_cfg           = apply_filters( 'mds_admin_brand_config', array() );
	$brand_logo          = ( is_array( $brand_cfg ) && ! empty( $brand_cfg['logo_url'] ) ) ? esc_url( (string) $brand_cfg['logo_url'] ) : '';
	?>
<div class="wrap mds-settings-wrap">
	<div class="mds-spa">
		<header class="mds-spa-header">
			<div class="mds-spa-brand">
				<?php if ( '' !== $brand_logo ) : ?>
					<img src="<?php echo $brand_logo; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped via esc_url() above. ?>" alt="" class="mds-spa-logo-img" aria-hidden="true" />
				<?php else : ?>
					<span class="mds-brand-icon mds-spa-logo" aria-hidden="true"></span>
				<?php endif; ?>
				<div>
					<h1 class="mds-spa-title"><?php esc_html_e( 'Release Studio Settings', 'mds-release-studio' ); ?></h1>
					<p class="mds-spa-subtitle"><?php esc_html_e( 'Site-wide catalog configuration, cache management, default templates, and block styling.', 'mds-release-studio' ); ?></p>
				</div>
			</div>
			<div class="mds-spa-meta">
				<?php if ( defined( 'MDS_RS_VERSION' ) ) : ?>
					<span class="mds-spa-badge"><?php echo esc_html( 'v' . MDS_RS_VERSION ); ?></span>
				<?php endif; ?>
				<?php if ( ! empty( $args['is_multisite'] ) ) : ?>
					<span class="mds-spa-badge <?php echo ! empty( $args['is_hub'] ) ? 'mds-spa-badge--hub' : 'mds-spa-badge--spoke'; ?>">
						<?php echo ! empty( $args['is_hub'] ) ? esc_html__( 'Multisite Hub', 'mds-release-studio' ) : esc_html__( 'Multisite Spoke', 'mds-release-studio' ); ?>
					</span>
				<?php else : ?>
					<span class="mds-spa-badge mds-spa-badge--standalone"><?php esc_html_e( 'Standalone', 'mds-release-studio' ); ?></span>
				<?php endif; ?>
			</div>
		</header>

		<nav class="nav-tab-wrapper mds-spa-nav" id="mds-settings-tabs" aria-label="<?php esc_attr_e( 'Release Studio Settings Tabs', 'mds-release-studio' ); ?>">
			<a href="#tab-general-settings" class="nav-tab nav-tab-active" aria-current="page"><?php esc_html_e( 'General Settings', 'mds-release-studio' ); ?></a>
			<a href="#tab-cache-management" class="nav-tab"><?php esc_html_e( 'Cache Management', 'mds-release-studio' ); ?></a>
			<a href="#tab-default-templates" class="nav-tab"><?php esc_html_e( 'Default Templates', 'mds-release-studio' ); ?></a>
			<a href="#tab-block-defaults" class="nav-tab"><?php esc_html_e( 'Block Defaults', 'mds-release-studio' ); ?></a>
			<?php foreach ( $args['extension_tabs'] as $slug => $tab ) : ?>
				<a href="#tab-<?php echo esc_attr( $slug ); ?>" class="nav-tab"><?php echo esc_html( $tab['label'] ); ?></a>
			<?php endforeach; ?>
		</nav>

		<div class="mds-spa-body">
	<form id="mds-settings-form">
		<input type="hidden" name="mds_rs_block_defaults" id="mds-rs-block-defaults" value="<?php echo esc_attr( wp_json_encode( $args['block_defaults'] ) ); ?>" />
		<input type="hidden" name="mds_rs_template_defaults" id="mds-rs-template-defaults" value="<?php echo esc_attr( wp_json_encode( $args['template_defaults'] ) ); ?>" />
		<div id="mds-provider-fields">
			<?php foreach ( $args['providers'] as $provider ) : ?>
				<?php if ( isset( $provider['name'] ) && is_string( $provider['name'] ) && '' !== $provider['name'] ) : ?>
					<input type="hidden" name="mds_rs_providers[name][]" value="<?php echo esc_attr( $provider['name'] ); ?>" />
					<input type="hidden" name="mds_rs_providers[icon][]" value="<?php echo esc_attr( $provider['icon'] ?? '' ); ?>" />
					<input type="hidden" name="mds_rs_providers[color][]" value="<?php echo esc_attr( $provider['color'] ?? '' ); ?>" />
				<?php endif; ?>
			<?php endforeach; ?>
		</div>

		<!-- TAB 1: GENERAL SETTINGS -->
		<div id="tab-general-settings" class="mds-tab-pane active">
			<div class="mds-panel">
				<?php
				$render_section_info(
					__( 'About General Settings', 'mds-release-studio' ),
					__( 'Configure site-wide Multisite catalog topology when applicable.', 'mds-release-studio' ),
					__( 'Changes here apply site-wide and automatically purge MDS page caches on save.', 'mds-release-studio' )
				);
				?>

				<?php if ( ! empty( $args['is_multisite'] ) && ! empty( $args['is_hub'] ) ) : ?>
					<div class="mds-control-group">
						<h3 class="mds-control-group__title">
							<?php esc_html_e( 'Multisite Topology (Auto-Detected)', 'mds-release-studio' ); ?>
							<?php $render_tooltip( __( 'Designate which site acts as the writable Catalog Hub and optionally pause outbound Hub-to-Spoke sync for individual sub-sites.', 'mds-release-studio' ) ); ?>
						</h3>
						<p class="mds-control-group__description"><?php esc_html_e( 'Hub-and-Spoke synchronization activates automatically whenever Release Studio is active on 2 or more sites. Unrelated sites (such as API gateways) remain untouched.', 'mds-release-studio' ); ?></p>
						<div class="mds-control-group__fields">
							<input type="hidden" name="mds_rs_topology_present" value="1" />
							<?php if ( ! empty( $args['network_topology'] ) ) : ?>
								<table class="widefat striped mds-settings-table">
									<thead>
										<tr>
											<th scope="col"><?php esc_html_e( 'Site', 'mds-release-studio' ); ?></th>
											<th scope="col"><?php esc_html_e( 'Detected Role', 'mds-release-studio' ); ?></th>
											<th scope="col"><?php esc_html_e( 'Hub', 'mds-release-studio' ); ?></th>
											<th scope="col"><?php esc_html_e( 'Pause Spoke Sync', 'mds-release-studio' ); ?></th>
										</tr>
									</thead>
									<tbody>
										<?php
										$current_hub_id  = (int) ( $args['hub_id'] ?? 0 );
										$excluded_spokes = (array) ( $args['excluded_spokes'] ?? array() );
										foreach ( $args['network_topology'] as $site_info ) :
											$sid      = (int) ( $site_info['blog_id'] ?? 0 );
											$has_rm   = ! empty( $site_info['has_rm'] );
											$is_store = ! empty( $site_info['is_store'] );
											if ( ! $has_rm && ! $is_store ) {
												continue;
											}
											$is_current_hub = ( $sid === $current_hub_id );
											$badges         = array();
											if ( $is_current_hub ) {
												$badges[] = __( 'Hub', 'mds-release-studio' );
											} elseif ( $has_rm ) {
												$badges[] = __( 'Spoke', 'mds-release-studio' );
											}
											if ( $is_store ) {
												$badges[] = __( 'Store capability', 'mds-release-studio' );
											}
											?>
											<tr>
												<td>
													<strong><?php echo esc_html( (string) ( $site_info['name'] ?? '' ) ); ?></strong><br />
													<code><?php echo esc_html( (string) ( $site_info['url'] ?? '' ) ); ?></code>
												</td>
												<td><?php echo esc_html( implode( ' · ', $badges ) ); ?></td>
												<td>
													<?php if ( $has_rm ) : ?>
														<input type="radio" name="mds_rs_master_blog_id" value="<?php echo esc_attr( (string) $sid ); ?>" <?php checked( $is_current_hub ); ?> />
													<?php else : ?>
														<span class="description">—</span>
													<?php endif; ?>
												</td>
												<td>
													<?php if ( $has_rm && ! $is_current_hub ) : ?>
														<label>
															<input type="checkbox" name="mds_rs_excluded_spokes[]" value="<?php echo esc_attr( (string) $sid ); ?>" <?php checked( in_array( $sid, $excluded_spokes, true ) ); ?> />
															<?php esc_html_e( 'Pause', 'mds-release-studio' ); ?>
														</label>
													<?php else : ?>
														<span class="description">—</span>
													<?php endif; ?>
												</td>
											</tr>
										<?php endforeach; ?>
									</tbody>
								</table>
							<?php endif; ?>
							<?php if ( ! empty( $args['is_network_mode'] ) ) : ?>
								<div class="mds-settings-action-row">
									<button type="button" class="button button-secondary" id="mds-run-manual-sync-btn"><?php esc_html_e( 'Run Manual Sync', 'mds-release-studio' ); ?></button>
									<span id="mds-manual-sync-status" role="status" aria-live="polite"></span>
								</div>
							<?php endif; ?>
						</div>
					</div>
				<?php endif; ?>

			</div>

			<div class="mds-admin-save-actions">
				<button type="submit" class="button button-primary mds-save-settings-btn"><?php esc_html_e( 'Save Settings', 'mds-release-studio' ); ?></button>
				<span class="mds-save-status" role="status" aria-live="polite"><?php esc_html_e( 'Settings saved! Cache purged.', 'mds-release-studio' ); ?></span>
			</div>
		</div>

		<!-- TAB 2: CACHE MANAGEMENT -->
		<div id="tab-cache-management" class="mds-tab-pane">
			<div class="mds-panel">
				<?php
				$render_section_info(
					__( 'About Cache Management', 'mds-release-studio' ),
					__( 'Smart targeted Post/URL/Tag invalidation for W3 Total Cache, OpenLiteSpeed/LiteSpeed Cache, WP Rocket, SiteGround, WP Super Cache, WP Fastest Cache, FlyingPress, Breeze, and Autoptimize. MDS never modifies your cache plugin settings.', 'mds-release-studio' ),
					__( 'Targeted purges keep Release, Artist, and Archive pages fresh immediately after edits without flushing unrelated pages across your site.', 'mds-release-studio' )
				);
				$cache_diag = is_array( $args['cache_diagnostics'] ?? null ) ? $args['cache_diagnostics'] : array();
				$last_purge = is_array( $cache_diag['last_purge'] ?? null ) ? $cache_diag['last_purge'] : array();
				?>
				<input type="hidden" name="mds_rs_cache_present" value="1" />

				<div class="mds-control-group">
					<h3 class="mds-control-group__title"><?php esc_html_e( 'Runtime Environment & Diagnostics', 'mds-release-studio' ); ?></h3>
					<div class="mds-control-group__fields">
						<div class="mds-cache-diag-box">
							<strong><?php esc_html_e( 'Object Cache:', 'mds-release-studio' ); ?></strong>
							<?php
							echo ! empty( $cache_diag['persistent_object_cache'] )
								? esc_html__( 'Persistent Object Cache (Redis/Memcached) Active', 'mds-release-studio' )
								: esc_html__( 'In-Memory Object Cache Only (No Redis/Memcached Drop-in)', 'mds-release-studio' );
							?>
							&middot;
							<strong><?php esc_html_e( 'Safe Mode:', 'mds-release-studio' ); ?></strong>
							<code><?php echo esc_html( (string) ( $cache_diag['safe_mode_source'] ?? 'off' ) ); ?></code>
							<?php if ( ! empty( $last_purge['timestamp'] ) ) : ?>
								<br /><strong><?php esc_html_e( 'Last Purge:', 'mds-release-studio' ); ?></strong>
								<?php
								echo esc_html(
									sprintf(
										/* translators: 1: UTC timestamp, 2: purge scope, 3: adapter list. */
										__( '%1$s (%2$s — %3$s)', 'mds-release-studio' ),
										gmdate( 'Y-m-d H:i:s \U\T\C', (int) $last_purge['timestamp'] ),
										(string) ( $last_purge['scope'] ?? 'all' ),
										! empty( $last_purge['purged'] ) ? implode( ', ', (array) $last_purge['purged'] ) : __( 'none', 'mds-release-studio' )
									)
								);
								?>
							<?php endif; ?>
						</div>
						<?php if ( ! empty( $cache_diag['warnings'] ) && is_array( $cache_diag['warnings'] ) ) : ?>
							<?php foreach ( $cache_diag['warnings'] as $mds_cache_warn ) : ?>
								<div class="notice notice-warning inline"><p><?php echo esc_html( (string) $mds_cache_warn ); ?></p></div>
							<?php endforeach; ?>
						<?php endif; ?>
					</div>
				</div>

				<div class="mds-control-group">
					<h3 class="mds-control-group__title">
						<?php esc_html_e( 'Detected Page Cache Plugins', 'mds-release-studio' ); ?>
						<?php $render_tooltip( __( 'Choose how MDS notifies each active caching plugin when catalog content changes. Recommended mode uses targeted URL/tag invalidation when supported.', 'mds-release-studio' ) ); ?>
					</h3>
					<div class="mds-control-group__fields">
						<?php if ( ! empty( $args['detected_cache_adapters'] ) ) : ?>
							<table class="widefat striped mds-settings-table">
								<thead>
									<tr>
										<th scope="col"><?php esc_html_e( 'Detected Cache Plugin', 'mds-release-studio' ); ?></th>
										<th scope="col"><?php esc_html_e( 'Tier', 'mds-release-studio' ); ?></th>
										<th scope="col"><?php esc_html_e( 'Purge Behavior', 'mds-release-studio' ); ?></th>
									</tr>
								</thead>
								<tbody>
									<?php foreach ( $args['detected_cache_adapters'] as $slug => $adapter ) : ?>
										<tr>
											<td><strong><?php echo esc_html( $adapter['label'] ); ?></strong></td>
											<td><?php echo esc_html( $adapter['tier'] ); ?></td>
											<td>
												<label for="mds-cache-mode-<?php echo esc_attr( $slug ); ?>" class="screen-reader-text">
													<?php
													/* translators: %s: Cache plugin name. */
													echo esc_html( sprintf( __( 'Purge behavior for %s', 'mds-release-studio' ), $adapter['label'] ) );
													?>
												</label>
												<select id="mds-cache-mode-<?php echo esc_attr( $slug ); ?>" name="mds_rs_cache_plugins[<?php echo esc_attr( $slug ); ?>]">
													<?php foreach ( $adapter['modes'] as $mode_key => $mode_label ) : ?>
														<option value="<?php echo esc_attr( $mode_key ); ?>" <?php selected( $adapter['active_mode'], $mode_key ); ?>><?php echo esc_html( $mode_label ); ?></option>
													<?php endforeach; ?>
												</select>
											</td>
										</tr>
									<?php endforeach; ?>
								</tbody>
							</table>
						<?php else : ?>
							<p class="description"><em><?php esc_html_e( 'No supported cache plugin is currently active on this site (supports LiteSpeed/OpenLiteSpeed Cache, WP Rocket, W3 Total Cache, WP Fastest Cache, SiteGround Optimizer, WP Super Cache, Autoptimize, FlyingPress, and Breeze).', 'mds-release-studio' ); ?></em></p>
						<?php endif; ?>
					</div>
				</div>

				<div class="mds-control-group">
					<h3 class="mds-control-group__title"><?php esc_html_e( 'Invalidation, Object Cache & HTTP Headers', 'mds-release-studio' ); ?></h3>
					<div class="mds-control-group__fields">
						<label for="mds-rs-cache-safe-mode" class="mds-settings-checkbox-row">
							<input type="checkbox" id="mds-rs-cache-safe-mode" name="mds_rs_cache_safe_mode" value="1" <?php checked( ! empty( $args['cache_settings']['safe_mode'] ) ); ?> />
							<span>
								<strong><?php esc_html_e( 'Safe Mode (Bypass MDS Cache Integration)', 'mds-release-studio' ); ?></strong>
								<?php $render_tooltip( __( 'Instant rollback switch: pauses automatic MDS purges, object-cache read-through, and public REST/LiteSpeed headers. Can also be forced via define( "MDS_CACHE_SAFE_MODE", true ) in wp-config.php.', 'mds-release-studio' ) ); ?>
							</span>
						</label>

						<label for="mds-rs-cache-purge-on-post-save" class="mds-settings-checkbox-row">
							<input type="checkbox" id="mds-rs-cache-purge-on-post-save" name="mds_rs_cache_purge_on_post_save" value="1" <?php checked( ! empty( $args['cache_settings']['purge_on_post_save'] ) ); ?> />
							<span><?php esc_html_e( 'Purge targeted Release, Artist, and Archive URLs when Releases or Artists are saved', 'mds-release-studio' ); ?></span>
						</label>

						<label for="mds-rs-cache-object-enabled" class="mds-settings-checkbox-row">
							<input type="checkbox" id="mds-rs-cache-object-enabled" name="mds_rs_cache_object_enabled" value="1" <?php checked( ! empty( $args['cache_settings']['object_cache_enabled'] ) ); ?> />
							<span>
								<?php esc_html_e( 'Enable MDS Object Cache read-through (wp_cache_*) for hot catalog reads', 'mds-release-studio' ); ?>
								<?php $render_tooltip( __( 'Caches frequent catalog lookups in WordPress Object Cache (Redis/Memcached when available) and invalidates automatically on catalog writes.', 'mds-release-studio' ) ); ?>
							</span>
						</label>

						<div class="mds-settings-inline-row">
							<label for="mds-rs-cache-public-api-enabled" class="mds-settings-checkbox-row">
								<input type="checkbox" id="mds-rs-cache-public-api-enabled" name="mds_rs_cache_public_api_enabled" value="1" <?php checked( ! empty( $args['cache_settings']['public_api_cache_enabled'] ) ); ?> />
								<span>
									<?php esc_html_e( 'Enable HTTP caching headers on public read-only catalog REST endpoints', 'mds-release-studio' ); ?>
									<?php $render_tooltip( __( 'Private, admin, license, sync, and webhook endpoints always emit Cache-Control: no-store, private regardless of this setting.', 'mds-release-studio' ) ); ?>
								</span>
							</label>
							<label for="mds-rs-cache-public-api-ttl" class="mds-settings-ttl-label">
								<?php esc_html_e( 'TTL (seconds):', 'mds-release-studio' ); ?>
								<input type="number" id="mds-rs-cache-public-api-ttl" name="mds_rs_cache_public_api_ttl" min="0" max="86400" step="30" value="<?php echo esc_attr( (string) ( $args['cache_settings']['public_api_ttl'] ?? 300 ) ); ?>" />
							</label>
						</div>

						<label for="mds-rs-cache-litespeed-tags" class="mds-settings-checkbox-row">
							<input type="checkbox" id="mds-rs-cache-litespeed-tags" name="mds_rs_cache_litespeed_tags" value="1" <?php checked( ! empty( $args['cache_settings']['litespeed_tags_enabled'] ) ); ?> />
							<span><?php esc_html_e( 'Emit OpenLiteSpeed / LiteSpeed Cache tags (mds_rel_*, mds_art_*, mds_archive, mds_catalog)', 'mds-release-studio' ); ?></span>
						</label>
					</div>
				</div>

				<div class="mds-control-group">
					<h3 class="mds-control-group__title"><?php esc_html_e( 'Manual Cache Actions', 'mds-release-studio' ); ?></h3>
					<p class="mds-control-group__description"><?php esc_html_e( 'Run an immediate cache flush or restore default cache settings without affecting your catalog data.', 'mds-release-studio' ); ?></p>
					<div class="mds-settings-action-row">
						<button type="button" class="button button-secondary" id="mds-purge-cache-now-btn"><?php esc_html_e( 'Purge Page Caches Now', 'mds-release-studio' ); ?></button>
						<button type="button" class="button button-secondary" id="mds-purge-object-cache-btn"><?php esc_html_e( 'Purge MDS Object Cache', 'mds-release-studio' ); ?></button>
						<button type="button" class="button button-link-delete" id="mds-reset-cache-settings-btn"><?php esc_html_e( 'Reset Cache Settings to Defaults', 'mds-release-studio' ); ?></button>
						<span id="mds-purge-cache-status" role="status" aria-live="polite"></span>
					</div>
				</div>
			</div>

			<div class="mds-admin-save-actions">
				<button type="submit" class="button button-primary mds-save-settings-btn"><?php esc_html_e( 'Save Settings', 'mds-release-studio' ); ?></button>
				<span class="mds-save-status" role="status" aria-live="polite"><?php esc_html_e( 'Settings saved! Cache purged.', 'mds-release-studio' ); ?></span>
			</div>
		</div>

		<!-- TAB 3: DEFAULT TEMPLATES -->
		<div id="tab-default-templates" class="mds-tab-pane">
			<div class="mds-panel mds-panel--wide">
				<?php
				$render_section_info(
					__( 'Default Templates (Release Page, Artist Page & Release Archive)', 'mds-release-studio' ),
					__( 'Customize the automatic layouts rendered for Release, Artist, and Release Archive pages when no page builder or custom redirect is active.', 'mds-release-studio' ),
					__( 'Color overrides inherit your active theme or page-builder scheme and automatically reset whenever you switch themes or color schemes.', 'mds-release-studio' )
				);
				?>
				<div id="mds-default-templates-root"></div>
			</div>
			<div class="mds-admin-save-actions">
				<button type="submit" class="button button-primary mds-save-settings-btn"><?php esc_html_e( 'Save Settings', 'mds-release-studio' ); ?></button>
				<span class="mds-save-status" role="status" aria-live="polite"><?php esc_html_e( 'Settings saved! Cache purged.', 'mds-release-studio' ); ?></span>
			</div>
		</div>

		<!-- TAB 4: BLOCK DEFAULTS -->
		<div id="tab-block-defaults" class="mds-tab-pane">
			<div class="mds-panel mds-panel--wide">
				<?php
				$render_section_info(
					__( 'Block Defaults', 'mds-release-studio' ),
					__( 'Configure site-wide presentation defaults for the basic Release Meta, Release Links, and Artist Discography blocks.', 'mds-release-studio' ),
					__( 'Applies to all automatic Release/Artist templates and any inserted block or shortcode that does not explicitly override a setting.', 'mds-release-studio' )
				);
				?>
				<div id="mds-block-defaults-root"></div>
			</div>
			<div class="mds-admin-save-actions">
				<button type="submit" class="button button-primary mds-save-settings-btn"><?php esc_html_e( 'Save Settings', 'mds-release-studio' ); ?></button>
				<span class="mds-save-status" role="status" aria-live="polite"><?php esc_html_e( 'Settings saved! Cache purged.', 'mds-release-studio' ); ?></span>
			</div>
		</div>
	</form>
	<?php foreach ( $args['extension_tabs'] as $slug => $tab ) : ?>
		<div id="tab-<?php echo esc_attr( $slug ); ?>" class="mds-tab-pane">
			<?php
			try {
				call_user_func( $tab['render'] );
			} catch ( \Throwable $e ) {
				\MDS\ReleaseStudio\Core\Logger::report_failure(
					sprintf( 'Settings tab "%s" failed to render: %s', $slug, $e->getMessage() )
				);
				echo '<div class="notice notice-error inline"><p>' . esc_html__( 'This extension settings tab encountered an error and could not be rendered. Check the error log for details.', 'mds-release-studio' ) . '</p></div>';
			}
			?>
		</div>
	<?php endforeach; ?>
		</div>
	</div>
</div>
	<?php
} )( is_array( $args ?? null ) ? $args : array() );
