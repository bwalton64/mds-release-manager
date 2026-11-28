<?php
/**
 * Release Manager settings page.
 *
 * @package MDS_Release_Manager
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

( static function ( array $args ): void {
	?>
<div class="wrap mds-settings-wrap">
	<h1><?php esc_html_e( 'Release Manager Settings', 'mds-release-manager' ); ?></h1>

	<h2 class="nav-tab-wrapper" id="mds-settings-tabs">
		<a href="#tab-general-settings" class="nav-tab nav-tab-active" aria-current="page"><?php esc_html_e( 'General Settings', 'mds-release-manager' ); ?></a>
		<a href="#tab-default-templates" class="nav-tab"><?php esc_html_e( 'Default Templates', 'mds-release-manager' ); ?></a>
		<a href="#tab-block-defaults" class="nav-tab"><?php esc_html_e( 'Block Defaults', 'mds-release-manager' ); ?></a>
		<?php foreach ( $args['extension_tabs'] as $slug => $tab ) : ?>
			<a href="#tab-<?php echo esc_attr( $slug ); ?>" class="nav-tab"><?php echo esc_html( $tab['label'] ); ?></a>
		<?php endforeach; ?>
	</h2>

	<form id="mds-settings-form">
		<input type="hidden" name="mds_rm_block_defaults" id="mds-rm-block-defaults" value="<?php echo esc_attr( wp_json_encode( $args['block_defaults'] ) ); ?>" />
		<input type="hidden" name="mds_rm_template_defaults" id="mds-rm-template-defaults" value="<?php echo esc_attr( wp_json_encode( $args['template_defaults'] ) ); ?>" />
		<div id="mds-provider-fields">
			<?php foreach ( $args['providers'] as $provider ) : ?>
				<?php if ( isset( $provider['name'] ) && is_string( $provider['name'] ) && '' !== $provider['name'] ) : ?>
					<input type="hidden" name="mds_rm_providers[name][]" value="<?php echo esc_attr( $provider['name'] ); ?>" />
					<input type="hidden" name="mds_rm_providers[icon][]" value="<?php echo esc_attr( $provider['icon'] ?? '' ); ?>" />
					<input type="hidden" name="mds_rm_providers[color][]" value="<?php echo esc_attr( $provider['color'] ?? '' ); ?>" />
				<?php endif; ?>
			<?php endforeach; ?>
		</div>
		<div id="tab-block-defaults" class="mds-tab-pane">
			<div class="mds-panel mds-panel--wide">
				<h2><?php esc_html_e( 'Block Defaults', 'mds-release-manager' ); ?></h2>
				<p class="description"><?php esc_html_e( 'Configure site-wide presentation and behavior defaults for Release Meta, Release Links, Release Player, and Artist Discography. These defaults apply to automatic fallback blocks and to inserted blocks that do not override them.', 'mds-release-manager' ); ?></p>
				<div id="mds-block-defaults-root"></div>
			</div>
			<div class="mds-admin-save-actions">
				<button type="submit" class="button button-primary mds-save-settings-btn"><?php esc_html_e( 'Save Settings', 'mds-release-manager' ); ?></button>
				<span class="mds-save-status" role="status" aria-live="polite"><?php esc_html_e( 'Settings saved! Cache purged.', 'mds-release-manager' ); ?></span>
			</div>
		</div>

		<div id="tab-general-settings" class="mds-tab-pane active">
			<div class="mds-panel">
				<h2><?php esc_html_e( 'Cache Management', 'mds-release-manager' ); ?></h2>
				<p class="description"><?php esc_html_e( 'Automatically purge page and CSS/JS caches after styling updates, syncs, and companion plugin changes (Bandcamp, WooCommerce). Purges are coalesced to run once per site at the end of a request.', 'mds-release-manager' ); ?></p>
				<input type="hidden" name="mds_rm_cache_present" value="1" />
				<?php if ( ! empty( $args['detected_cache_adapters'] ) ) : ?>
					<table class="widefat striped" style="max-width:760px;margin:12px 0;">
						<thead>
							<tr>
								<th scope="col"><?php esc_html_e( 'Detected Cache Plugin', 'mds-release-manager' ); ?></th>
								<th scope="col"><?php esc_html_e( 'Tier', 'mds-release-manager' ); ?></th>
								<th scope="col"><?php esc_html_e( 'Purge Behavior', 'mds-release-manager' ); ?></th>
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
											echo esc_html( sprintf( __( 'Purge behavior for %s', 'mds-release-manager' ), $adapter['label'] ) );
											?>
										</label>
										<select id="mds-cache-mode-<?php echo esc_attr( $slug ); ?>" name="mds_rm_cache_plugins[<?php echo esc_attr( $slug ); ?>]">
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
					<p class="description"><em><?php esc_html_e( 'No supported cache plugin is currently active on this site (supports LiteSpeed Cache, WP Rocket, W3 Total Cache, WP Fastest Cache, SiteGround Optimizer, WP Super Cache, Autoptimize, FlyingPress, and Breeze).', 'mds-release-manager' ); ?></em></p>
				<?php endif; ?>
				<p>
					<label for="mds-rm-cache-purge-on-post-save">
						<input type="checkbox" id="mds-rm-cache-purge-on-post-save" name="mds_rm_cache_purge_on_post_save" value="1" <?php checked( ! empty( $args['cache_settings']['purge_on_post_save'] ) ); ?> />
						<?php esc_html_e( 'Purge cache when individual Releases or Artists are saved', 'mds-release-manager' ); ?>
					</label>
				</p>
				<p class="description"><?php esc_html_e( 'Uncheck if your cache plugin already auto-purges on post save. Site-wide styling changes, Default Templates, and Hub-to-Spoke syncs will still trigger a purge.', 'mds-release-manager' ); ?></p>
				<p style="margin-top:12px;">
					<button type="button" class="button button-secondary" id="mds-purge-cache-now-btn"><?php esc_html_e( 'Purge Cache Now', 'mds-release-manager' ); ?></button>
					<span id="mds-purge-cache-status" role="status" style="margin-left:10px;font-weight:600;"></span>
				</p>
				<?php if ( ! empty( $args['is_multisite'] ) && ! empty( $args['is_hub'] ) ) : ?>
					<hr />
					<h2><?php esc_html_e( 'Multisite Topology (Auto-Detected)', 'mds-release-manager' ); ?></h2>
					<p class="description"><?php esc_html_e( 'Hub-and-Spoke synchronization activates automatically whenever MDS Release Manager is active on 2 or more sites — no Network Activation required. Unrelated sites (such as API gateways) remain untouched.', 'mds-release-manager' ); ?></p>
					<input type="hidden" name="mds_rm_topology_present" value="1" />
					<?php if ( ! empty( $args['network_topology'] ) ) : ?>
						<table class="widefat striped" style="max-width:860px;margin:12px 0;">
							<thead>
								<tr>
									<th scope="col"><?php esc_html_e( 'Site', 'mds-release-manager' ); ?></th>
									<th scope="col"><?php esc_html_e( 'Detected Role', 'mds-release-manager' ); ?></th>
									<th scope="col"><?php esc_html_e( 'Hub', 'mds-release-manager' ); ?></th>
									<th scope="col"><?php esc_html_e( 'Pause Spoke Sync', 'mds-release-manager' ); ?></th>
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
										$badges[] = __( 'Hub', 'mds-release-manager' );
									} elseif ( $has_rm ) {
										$badges[] = __( 'Spoke', 'mds-release-manager' );
									}
									if ( $is_store ) {
										$badges[] = ! empty( $site_info['has_mds_commerce'] )
											? __( 'Store (MDS Commerce)', 'mds-release-manager' )
											: __( 'Store (WooCommerce)', 'mds-release-manager' );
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
												<input type="radio" name="mds_rm_master_blog_id" value="<?php echo esc_attr( (string) $sid ); ?>" <?php checked( $is_current_hub ); ?> />
											<?php else : ?>
												<span class="description">—</span>
											<?php endif; ?>
										</td>
										<td>
											<?php if ( $has_rm && ! $is_current_hub ) : ?>
												<label>
													<input type="checkbox" name="mds_rm_excluded_spokes[]" value="<?php echo esc_attr( (string) $sid ); ?>" <?php checked( in_array( $sid, $excluded_spokes, true ) ); ?> />
													<?php esc_html_e( 'Pause', 'mds-release-manager' ); ?>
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
						<p>
							<button type="button" class="button button-secondary" id="mds-run-manual-sync-btn"><?php esc_html_e( 'Run Manual Sync', 'mds-release-manager' ); ?></button>
							<span id="mds-manual-sync-status"></span>
						</p>
					<?php endif; ?>
				<?php endif; ?>
				<hr />
				<h2><?php esc_html_e( 'Font Awesome Integration', 'mds-release-manager' ); ?></h2>
				<p class="description"><?php esc_html_e( 'Choose how Font Awesome icons are loaded for Release Meta and Release Links. Auto mode defers to an installed Font Awesome plugin when detected, and otherwise loads Font Awesome Free 6.7.2 from cdnjs with Subresource Integrity (SRI).', 'mds-release-manager' ); ?></p>
				<label for="mds-rm-fa-support" class="screen-reader-text"><?php esc_html_e( 'Font Awesome source', 'mds-release-manager' ); ?></label>
				<select id="mds-rm-fa-support" name="mds_rm_fa_support">
					<?php foreach ( $args['fa_sources'] as $value => $label ) : ?>
						<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $args['active_fa_source'], $value ); ?>><?php echo esc_html( $label ); ?></option>
					<?php endforeach; ?>
				</select>
				<p class="description">
					<?php if ( ! empty( $args['detected_fa_plugin'] ) ) : ?>
						<?php
						printf(
							/* translators: %s: Detected Font Awesome plugin or stylesheet name. */
							esc_html__( 'Status: Detected %s. Auto mode will use this provider and skip the public CDN.', 'mds-release-manager' ),
							'<strong>' . esc_html( $args['detected_fa_plugin'] ) . '</strong>'
						);
						?>
					<?php else : ?>
						<?php esc_html_e( 'Status: No Font Awesome plugin detected. Auto mode will load Font Awesome Free 6.7.2 from cdnjs.', 'mds-release-manager' ); ?>
					<?php endif; ?>
				</p>
				<?php if ( ! empty( $args['is_hub'] ) ) : ?>
					<hr />
					<h2><?php esc_html_e( 'Uninstall Data Cleanup', 'mds-release-manager' ); ?></h2>
					<input type="hidden" name="mds_rm_wipe_on_uninstall_present" value="1" />
					<p>
						<label for="mds-rm-wipe-on-uninstall">
							<input type="checkbox" id="mds-rm-wipe-on-uninstall" name="mds_rm_wipe_on_uninstall" value="1" <?php checked( ! empty( $args['wipe_on_uninstall'] ) ); ?> />
							<?php esc_html_e( 'Permanently delete all Releases, Artists, and plugin data when MDS Release Manager is uninstalled', 'mds-release-manager' ); ?>
						</label>
					</p>
					<p class="description"><?php esc_html_e( 'Leave unchecked to preserve your Releases and Artists in the database if you uninstall or reinstall the plugin.', 'mds-release-manager' ); ?></p>
				<?php endif; ?>
			</div>

			<div class="mds-admin-save-actions">
				<button type="submit" class="button button-primary mds-save-settings-btn"><?php esc_html_e( 'Save Settings', 'mds-release-manager' ); ?></button>
				<span class="mds-save-status" role="status" aria-live="polite"><?php esc_html_e( 'Settings saved! Cache purged.', 'mds-release-manager' ); ?></span>
			</div>
		</div>

		<div id="tab-default-templates" class="mds-tab-pane">
			<div class="mds-panel mds-panel--wide">
				<h2><?php esc_html_e( 'Default Templates', 'mds-release-manager' ); ?></h2>
				<p class="description"><?php esc_html_e( 'Customize the automatic page layouts rendered for Release, Artist, and Release Archive pages when no page builder or custom redirect is active. Color overrides reset automatically whenever you switch themes or color schemes.', 'mds-release-manager' ); ?></p>
				<div id="mds-default-templates-root"></div>
			</div>
			<div class="mds-admin-save-actions">
				<button type="submit" class="button button-primary mds-save-settings-btn"><?php esc_html_e( 'Save Settings', 'mds-release-manager' ); ?></button>
				<span class="mds-save-status" role="status"><?php esc_html_e( 'Settings saved! Cache purged.', 'mds-release-manager' ); ?></span>
			</div>
		</div>
	</form>
	<?php foreach ( $args['extension_tabs'] as $slug => $tab ) : ?>
		<div id="tab-<?php echo esc_attr( $slug ); ?>" class="mds-tab-pane">
			<?php
			try {
				call_user_func( $tab['render'] );
			} catch ( \Throwable $e ) {
				\MDS\ReleaseManager\Core\Logger::report_failure(
					sprintf( 'Settings tab "%s" failed to render: %s', $slug, $e->getMessage() )
				);
				echo '<div class="notice notice-error inline"><p>' . esc_html__( 'This extension settings tab encountered an error and could not be rendered. Check the error log for details.', 'mds-release-manager' ) . '</p></div>';
			}
			?>
		</div>
	<?php endforeach; ?>
</div>
	<?php
} )( is_array( $args ?? null ) ? $args : array() );
