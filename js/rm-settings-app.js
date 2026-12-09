/**
 * MDS Release Manager Core — 100% AJAX/SPA Settings (`sdk/ui/` v2.0).
 *
 * Organized into clear, layman-friendly sub-tabs with appropriate controls,
 * InfoBoxes, (?) FieldLabel tooltips, and ImpactBoxes:
 *   - General & Catalog
 *   - Fallback Templates & Routing
 *   - AI & TDM Compliance
 *   - + Dynamic Extension Settings Sub-Tabs injected via `window.MdsRmSettingsRegistry`
 *     (zero separate extension settings pages).
 */
( function ( wp ) {
	'use strict';

	if ( ! wp || ! wp.element || ! window.MdsAdminUi || ! window.mdsRmSettingsConfig ) {
		return;
	}

	const { createElement: el, useState, useEffect } = wp.element;
	const { PageShell, SubTabs, InfoBox, ImpactBox, FieldLabel, SaveBar, DetectedPluginsTable, SettingsShell, SettingsDeck } = window.MdsAdminUi;
	const ToggleControl = wp.components && wp.components.ToggleControl;
	const cfg = window.mdsRmSettingsConfig;

	const ext = window.MdsExtensionRegistry;
	// Backwards-compatible alias delegating to canonical window.MdsExtensionRegistry.
	window.MdsRmSettingsRegistry = {
		registerSubTab: ( tab ) => ext.registerSettingsTab( 'release-manager', tab ),
		getSubTabs: () => ext.getSettingsTabs( 'release-manager' ),
		subscribe: ( fn ) => ext.subscribe( () => fn( ext.getSettingsTabs( 'release-manager' ) ) ),
	};

	function ToggleRow( { label, tip, checked, onChange, help } ) {
		return el(
			'div',
			{ style: { display: 'flex', justifyContent: 'space-between', alignItems: 'flex-start', gap: '16px', padding: '12px 0', borderBottom: '1px solid #f0f0f1' } },
			el(
				'div',
				null,
				el( FieldLabel, { label, tooltip: tip } ),
				help && el( 'p', { className: 'description', style: { margin: '4px 0 0' } }, help )
			),
			ToggleControl
				? el( ToggleControl, { label: '', 'aria-label': label, checked: !! checked, onChange: ( v ) => onChange( !! v ), __nextHasNoMarginBottom: true } )
				: el( 'input', { type: 'checkbox', 'aria-label': label, checked: !! checked, onChange: ( e ) => onChange( e.target.checked ), style: { width: '18px', height: '18px', marginTop: '3px' } } )
		);
	}

	function SettingsApp() {
		const params = new URLSearchParams( window.location.search );
		const [ activeTab, setActiveTab ] = useState( params.get( 'subtab' ) || 'general' );
		const [ injectedTabs, setInjectedTabs ] = useState( () => window.MdsRmSettingsRegistry.getSubTabs() );
		const [ settings, setSettings ] = useState( null );
		const [ saving, setSaving ] = useState( false );
		const [ notice, setNotice ] = useState( null );

		useEffect( () => window.MdsRmSettingsRegistry.subscribe( setInjectedTabs ), [] );

		useEffect( () => {
			let active = true;
			wp.apiFetch( { path: '/mds/v1/settings' } )
				.then( ( res ) => {
					if ( active ) {
						setSettings( res );
					}
				} )
				.catch( () => {
					if ( active ) {
						setNotice( { type: 'error', text: 'Could not load Release Studio settings.' } );
					}
				} );
			return () => {
				active = false;
			};
		}, [] );

		const coreTabs = [
			{ id: 'general', label: 'General & Catalog' },
			{ id: 'templates', label: 'Fallback Templates & Routing' },
			{ id: 'tdm', label: 'AI & Content Protection', ai: true },
			{ id: 'plugins', label: 'Installed Plugins' },
		];
		const allTabs = coreTabs.concat( injectedTabs.map( ( t ) => ( { id: t.id, label: t.label } ) ) );

		const updateSection = ( section, key, value ) => {
			setSettings( ( prev ) => ( {
				...prev,
				[ section ]: { ...( prev ? prev[ section ] : {} ), [ key ]: value },
			} ) );
		};

		const handleSave = () => {
			if ( ! settings ) {
				return;
			}
			setSaving( true );
			setNotice( null );
			wp.apiFetch( {
				path: '/mds/v1/settings',
				method: 'POST',
				data: {
					general: settings.general,
					templates: settings.templates,
					tdm: settings.tdm,
				},
			} )
				.then( ( res ) => {
					if ( res && res.settings ) {
						setSettings( res.settings );
					}
					setNotice( { type: 'success', text: 'Release Studio settings saved.' } );
					if ( wp.a11y && wp.a11y.speak ) {
						wp.a11y.speak( 'Release Studio settings saved.' );
					}
				} )
				.catch( ( e ) => {
					const errMsg = ( e && e.message ) || 'Save failed.';
					setNotice( { type: 'error', text: errMsg } );
					if ( wp.a11y && wp.a11y.speak ) {
						wp.a11y.speak( errMsg, 'assertive' );
					}
				} )
				.finally( () => setSaving( false ) );
		};

		const activeAddon = injectedTabs.find( ( t ) => t.id === activeTab );

		const topTabs = [
			{ id: 'dashboard', label: 'Dashboard' },
			{ id: 'settings', label: 'Settings' },
		];

		return el(
			PageShell,
			{
				title: 'Release Studio',
				subtitle: 'Configure your music catalog core and all active AddOns from one unified screen',
				version: cfg.version,
				env: cfg.env,
				iconSvg: cfg.iconSvg,
				tabs: topTabs,
				activeTab: 'settings',
				onTabChange: ( id ) => {
					if ( 'dashboard' === id ) {
						window.location.href = 'admin.php?page=mds-release-manager';
					}
				},
			},
			notice && el(
				'div',
				{
					className: 'notice ' + ( 'error' === notice.type ? 'notice-error' : 'notice-success' ) + ' is-dismissible',
					role: 'error' === notice.type ? 'alert' : 'status',
				},
				el( 'p', null, notice.text )
			),
			el(
				SettingsShell,
				{
					tabs: allTabs,
					activeTab,
					onTabChange: setActiveTab,
				},
				! settings && ! activeAddon && el( 'p', { role: 'status', 'aria-live': 'polite', style: { color: '#50575e' } }, 'Loading settings…' ),
				settings && 'general' === activeTab && el(
					'div',
					null,
					el( InfoBox, {
						title: 'General & Catalog Settings',
						text: 'Control core Release Studio catalog sorting, redirect behavior, icon library loading, and uninstall cleanup.',
					} ),
					el( SettingsDeck, {
						screenId: 'release-settings-general',
						preferencePath: '/mds/v1/settings-layout',
						columns: 2,
						sections: [
							{
								id: 'catalog-behavior',
								title: 'Catalog Behavior',
								render: () => el(
									'div',
									null,
									el( ToggleRow, {
					label: 'Redirect Single Release to Primary Buy/Stream Link',
					tip: 'When enabled, visitors opening a release permalink can be redirected directly to the release\'s configured Buy Now or streaming link.',
					checked: settings.general.global_redirect,
					onChange: ( v ) => updateSection( 'general', 'global_redirect', v ),
					help: 'Leave disabled if you want fans to view your full Release landing page on this site.',
									} ),
									el(
										'div',
										{ className: 'mds-ui-settings-field' },
										el( FieldLabel, { label: 'Default Catalog Sort Order', tooltip: 'Controls how Releases are ordered in archive listings and catalog queries by default.' } ),
										el(
											'select',
											{
												'aria-label': 'Default Catalog Sort Order',
												value: settings.general.default_sort,
												onChange: ( e ) => updateSection( 'general', 'default_sort', e.target.value ),
											},
											el( 'option', { value: 'date_desc' }, 'Newest Releases First (Release Date Descending)' ),
											el( 'option', { value: 'date_asc' }, 'Oldest Releases First (Release Date Ascending)' ),
											el( 'option', { value: 'title_asc' }, 'Alphabetical (A \u2192 Z)' ),
											el( 'option', { value: 'title_desc' }, 'Reverse Alphabetical (Z \u2192 A)' )
										)
									)
								),
							},
							{
								id: 'icon-library',
								title: 'Icon Library',
								render: () => el(
									'div',
									{ className: 'mds-ui-settings-field' },
									el( FieldLabel, { label: 'Font Awesome Icon Source', tooltip: 'Determines how streaming platform and media format icons are loaded on the frontend.' } ),
									el(
										'select',
										{
											'aria-label': 'Font Awesome Icon Source',
											value: settings.general.fa_source,
											onChange: ( e ) => updateSection( 'general', 'fa_source', e.target.value ),
										},
										el( 'option', { value: 'auto' }, 'Auto (Recommended \u2014 use active plugin if detected, no external CDN)' ),
										el( 'option', { value: 'cdn' }, 'Load Font Awesome Free via Public CDN (Opt-In)' ),
										el( 'option', { value: 'plugin' }, 'Use Existing Font Awesome Plugin' ),
										el( 'option', { value: 'theme' }, 'Use Theme-Provided Font Awesome' ),
										el( 'option', { value: 'none' }, 'Do Not Load Font Awesome' )
									),
									settings.general.detected_fa && el( 'p', { className: 'description' }, 'Detected active Font Awesome plugin: ' + settings.general.detected_fa )
								),
							},
							{
								id: 'data-retention',
								title: 'Data Retention',
								span: 'full',
								tone: 'warn',
								render: () => el( ToggleRow, {
					label: 'Wipe All Catalog Data on Plugin Uninstall',
					tip: 'Permanently deletes all Release/Artist posts and plugin options when Release Studio is removed.',
					checked: settings.general.wipe_on_uninstall,
					onChange: ( v ) => updateSection( 'general', 'wipe_on_uninstall', v ),
					help: 'Caution: Keep disabled unless you intentionally want a clean wipe when deleting the plugin.',
								} ),
							},
						],
					} ),
				el( ImpactBox, {
					text: 'Changes here affect your public Release archive ordering, frontend icon rendering speed, and data retention safety.',
				} ),
				el( SaveBar, { saving, onSave: handleSave, label: 'Save General Settings' } )
			),
			settings && 'templates' === activeTab && el(
				'div',
				null,
				el( InfoBox, {
					title: 'Fallback Templates & Routing',
					text: 'Release Studio includes clean, zero-bloat fallback templates so sites render Releases cleanly out-of-the-box. When a custom Block Theme template or extension layout is active, you can toggle fallback templates off.',
				} ),
				el( SettingsDeck, {
					screenId: 'release-settings-templates',
					preferencePath: '/mds/v1/settings-layout',
					columns: 2,
					sections: [
						{
							id: 'fallback-templates',
							title: 'Fallback Templates',
							render: () => el(
								'div',
								null,
				el( ToggleRow, {
					label: 'Enable Core Fallback Single Release Template',
					tip: 'Renders a clean cover art + metadata + tracklist layout on single release pages when your theme does not supply a custom single-release template.',
					checked: settings.templates.single_enabled,
					onChange: ( v ) => updateSection( 'templates', 'single_enabled', v ),
				} ),
				el( ToggleRow, {
					label: 'Enable Core Fallback Release Archive Template',
					tip: 'Renders a clean grid layout for your main /release/ archive page.',
					checked: settings.templates.archive_enabled,
					onChange: ( v ) => updateSection( 'templates', 'archive_enabled', v ),
								} )
							),
						},
						{
							id: 'archive-routing',
							title: 'Archive & Artist Routing',
							render: () => el(
					'div',
								null,
								el(
									'div',
									{ className: 'mds-ui-settings-field' },
					el( FieldLabel, { label: 'Custom Discography / Archive Page', tooltip: 'Optionally designate a published WordPress page as your primary Releases archive landing page.' } ),
					el(
						'select',
						{
							'aria-label': 'Custom Discography / Archive Page',
							value: String( settings.templates.archive_page_id || 0 ),
							onChange: ( e ) => updateSection( 'templates', 'archive_page_id', parseInt( e.target.value, 10 ) || 0 ),
							style: { marginTop: '6px', minWidth: '300px' },
						},
						( settings.templates.pages || [] ).map( ( p ) => el( 'option', { key: p.value, value: String( p.value ) }, p.label ) )
					)
								),
								el( ToggleRow, {
					label: 'Enable Artist Pretty Permalink Routing',
					tip: 'Automatically routes /artist/{slug}/ pages cleanly to your Artist profile records.',
					checked: settings.templates.artist_routing,
					onChange: ( v ) => updateSection( 'templates', 'artist_routing', v ),
								} )
							),
						},
					],
				} ),
				el( ImpactBox, {
					text: 'Fallback templates guarantee fans never hit a blank or broken theme layout on single Release or Archive URLs, even without a page builder.',
				} ),
				el( SaveBar, { saving, onSave: handleSave, label: 'Save Template Settings' } )
			),
			settings && 'tdm' === activeTab && el(
				'div',
				null,
				el( InfoBox, {
					ai: true,
					title: 'AI & Content Protection',
					text: 'Control whether AI training bots are permitted to scrape your lyrics, liner notes, and artwork.',
				} ),
				el( SettingsDeck, {
					screenId: 'release-settings-protection',
					preferencePath: '/mds/v1/settings-layout',
					columns: 2,
					sections: [
						{
							id: 'crawler-protection',
							title: 'Crawler Protection',
							render: () => el(
								'div',
								null,
								el( ToggleRow, {
					label: 'Protect Catalog from AI Training Crawlers',
					tip: 'Emits the standardized W3C tdm-reservation: 1 HTTP header (EU DSM Art. 4) and HTML meta tag on catalog pages.',
					checked: settings.tdm.tdm_reservation,
					onChange: ( v ) => updateSection( 'tdm', 'tdm_reservation', v ),
								} ),
								el(
									'div',
									{ className: 'mds-ui-settings-field' },
					el( FieldLabel, { label: 'AI Crawler Policy', tooltip: 'Select how AI indexing and training bots should treat your catalog lyrics, liner notes, and artwork.' } ),
					el(
						'select',
						{
							'aria-label': 'AI Crawler Policy',
							value: settings.tdm.ai_crawler_policy,
							onChange: ( e ) => updateSection( 'tdm', 'ai_crawler_policy', e.target.value ),
							style: { display: 'block', marginTop: '6px', minWidth: '300px' },
						},
						el( 'option', { value: 'opt_out' }, 'Opt Out of AI Training (Recommended)' ),
						el( 'option', { value: 'restricted' }, 'Restricted — Commercial Licensing Required' ),
						el( 'option', { value: 'allow' }, 'Allow AI Crawlers' )
					)
								)
							),
						},
						{
							id: 'licensing-policy',
							title: 'Machine-Readable Licensing',
							render: () => el(
								'div',
								{ className: 'mds-ui-settings-field' },
					el( FieldLabel, { label: 'Machine-Readable Licensing Policy URL (Optional)', tooltip: 'Optional URL pointing to your JSON/HTML licensing terms for W3C TDM tdm-policy.' } ),
					el( 'input', {
						type: 'url',
						'aria-label': 'Machine-Readable Licensing Policy URL',
						className: 'regular-text',
						value: settings.tdm.tdm_policy_url || '',
						placeholder: 'https://mydomain.com/tdm-policy.json',
						onChange: ( e ) => updateSection( 'tdm', 'tdm_policy_url', e.target.value ),
						style: { display: 'block', marginTop: '6px', width: '100%', maxWidth: '460px' },
					} )
							),
						},
					],
				} ),
				el( ImpactBox, {
					ai: true,
					text: 'Signals your AI opt-out preferences to compliant crawlers across all Release and Artist pages.',
				} ),
				el( SaveBar, { saving, onSave: handleSave, label: 'Save Protection Settings' } )
			),
			settings && 'plugins' === activeTab && el( DetectedPluginsTable, {
				title: 'Installed MDS Plugins & AddOns',
				description: 'All detected MDS Core and Release Studio AddOn plugins installed on this WordPress environment.',
				plugins: settings.detected_plugins || [],
			} ),
			activeAddon && typeof activeAddon.render === 'function' && activeAddon.render( { settings } )
			)
		);
	}

	function mount() {
		const root = document.getElementById( 'mds-rm-settings-root' );
		if ( ! root ) {
			return;
		}
		if ( wp.element.createRoot ) {
			wp.element.createRoot( root ).render( el( SettingsApp ) );
		} else if ( wp.element.render ) {
			wp.element.render( el( SettingsApp ), root );
		}
	}

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', mount );
	} else {
		mount();
	}
} )( window.wp );
