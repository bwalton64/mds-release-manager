/**
 * MDS Release Manager Core — 100% AJAX/SPA Settings (`sdk/ui/` v2.0).
 *
 * Organized into clear, layman-friendly sub-tabs with appropriate controls,
 * InfoBoxes, (?) FieldLabel tooltips, and ImpactBoxes:
 *   - General & Catalog
 *   - Fallback Templates & Routing
 *   - AI & TDM Compliance
 *   - + Dynamic AddOn Settings Sub-Tabs injected via `window.MdsRmSettingsRegistry`
 *     (Audiohead, Commerce, Artist Profiles, Promote — zero separate AddOn settings pages!).
 */
( function ( wp ) {
	'use strict';

	if ( ! wp || ! wp.element || ! window.MdsAdminUi || ! window.mdsRmSettingsConfig ) {
		return;
	}

	const { createElement: el, useState, useEffect } = wp.element;
	const { PageShell, SubTabs, InfoBox, ImpactBox, FieldLabel, SaveBar, DetectedPluginsTable } = window.MdsAdminUi;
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
		const [ notice, setNotice ] = useState( '' );

		useEffect( () => window.MdsRmSettingsRegistry.subscribe( setInjectedTabs ), [] );

		useEffect( () => {
			wp.apiFetch( { path: '/mds/v1/settings' } )
				.then( setSettings )
				.catch( () => setNotice( 'Could not load Release Manager settings.' ) );
		}, [] );

		const coreTabs = [
			{ id: 'general', label: 'General & Catalog' },
			{ id: 'templates', label: 'Fallback Templates & Routing' },
			{ id: 'tdm', label: 'AI & TDM Compliance', ai: true },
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
			setNotice( '' );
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
					setNotice( 'Release Manager settings saved.' );
					if ( wp.a11y && wp.a11y.speak ) {
						wp.a11y.speak( 'Release Manager settings saved.' );
					}
				} )
				.catch( ( e ) => {
					const errMsg = ( e && e.message ) || 'Save failed.';
					setNotice( errMsg );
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
				title: 'Release Manager',
				subtitle: 'Configure your Music Catalog core and all active Release Manager AddOns from one unified screen',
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
				meta: settings && settings.backstage_active && el(
					'a',
					{ href: settings.backstage_url, className: 'mds-ui-ghost-btn' },
					'MDS Backstage \u2192'
				),
			},
			notice && el( 'div', { className: 'notice notice-success is-dismissible', role: 'status' }, el( 'p', null, notice ) ),
			el(
				'div',
				{ className: 'mds-ui-card' },
				el( SubTabs, { tabs: allTabs, activeTab, onChange: setActiveTab } ),
				! settings && ! activeAddon && el( 'p', { role: 'status', 'aria-live': 'polite', style: { color: '#50575e' } }, 'Loading settings…' ),
				settings && 'general' === activeTab && el(
					'div',
					null,
				el( InfoBox, {
					title: 'General & Catalog Settings',
					text: 'Control core Release Manager catalog sorting, redirect behavior, icon library loading, and uninstall cleanup. Infrastructure settings (Multisite, Cache, Secrets Vault, Licensing) live in MDS Backstage.',
				} ),
				el( ToggleRow, {
					label: 'Redirect Single Release to Primary Buy/Stream Link',
					tip: 'When enabled, visitors opening a release permalink can be redirected directly to the release\'s configured Buy Now or streaming link.',
					checked: settings.general.global_redirect,
					onChange: ( v ) => updateSection( 'general', 'global_redirect', v ),
					help: 'Leave disabled if you want fans to view your full Release landing page on this site.',
				} ),
				el(
					'div',
					{ style: { padding: '12px 0', borderBottom: '1px solid #f0f0f1' } },
					el( 'div', { style: { marginBottom: '6px' } }, el( FieldLabel, { label: 'Default Catalog Sort Order', tooltip: 'Controls how Releases are ordered in archive listings and catalog queries by default.' } ) ),
					el(
						'select',
						{
							'aria-label': 'Default Catalog Sort Order',
							value: settings.general.default_sort,
							onChange: ( e ) => updateSection( 'general', 'default_sort', e.target.value ),
							style: { display: 'block', width: '100%', maxWidth: '460px' },
						},
						el( 'option', { value: 'date_desc' }, 'Newest Releases First (Release Date Descending)' ),
						el( 'option', { value: 'date_asc' }, 'Oldest Releases First (Release Date Ascending)' ),
						el( 'option', { value: 'title_asc' }, 'Alphabetical (A \u2192 Z)' ),
						el( 'option', { value: 'title_desc' }, 'Reverse Alphabetical (Z \u2192 A)' )
					)
				),
				el(
					'div',
					{ style: { padding: '12px 0', borderBottom: '1px solid #f0f0f1' } },
					el( 'div', { style: { marginBottom: '6px' } }, el( FieldLabel, { label: 'Font Awesome Icon Source', tooltip: 'Determines how streaming platform and media format icons are loaded on the frontend.' } ) ),
					el(
						'select',
						{
							'aria-label': 'Font Awesome Icon Source',
							value: settings.general.fa_source,
							onChange: ( e ) => updateSection( 'general', 'fa_source', e.target.value ),
							style: { display: 'block', width: '100%', maxWidth: '460px' },
						},
						el( 'option', { value: 'auto' }, 'Auto (Recommended \u2014 use active plugin if detected, else CDN)' ),
						el( 'option', { value: 'cdn' }, 'Load Font Awesome Free via Public CDN' ),
						el( 'option', { value: 'plugin' }, 'Use Existing Font Awesome Plugin' ),
						el( 'option', { value: 'theme' }, 'Use Theme-Provided Font Awesome' ),
						el( 'option', { value: 'none' }, 'Do Not Load Font Awesome' )
					),
					settings.general.detected_fa && el( 'p', { className: 'description' }, 'Detected active Font Awesome plugin: ' + settings.general.detected_fa )
				),
				el( ToggleRow, {
					label: 'Wipe All Catalog Data on Plugin Uninstall',
					tip: 'Permanently deletes all Release/Artist posts and plugin options when MDS Release Manager is deleted.',
					checked: settings.general.wipe_on_uninstall,
					onChange: ( v ) => updateSection( 'general', 'wipe_on_uninstall', v ),
					help: 'Caution: Keep disabled unless you intentionally want a clean wipe when deleting the plugin.',
				} ),
				el( ImpactBox, {
					text: 'Changes here affect your public Release archive ordering, frontend icon rendering speed, and data retention safety.',
				} ),
				el( SaveBar, { saving, onSave: handleSave, label: 'Save General Settings' } )
			),
			settings && 'templates' === activeTab && el(
				'div',
				{ className: 'mds-ui-card' },
				el( InfoBox, {
					title: 'Fallback Templates & Routing',
					text: 'Release Manager includes clean, zero-bloat fallback templates so solo WordPress.org sites render Releases cleanly out-of-the-box. When MDS Audiohead or a custom Block Theme template is active, you can toggle fallback templates off.',
				} ),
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
				} ),
				el(
					'div',
					{ style: { padding: '12px 0', borderBottom: '1px solid #f0f0f1' } },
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
				} ),
				el( ImpactBox, {
					text: 'Fallback templates guarantee fans never hit a blank or broken theme layout on single Release or Archive URLs, even without a page builder.',
				} ),
				el( SaveBar, { saving, onSave: handleSave, label: 'Save Template Settings' } )
			),
			settings && 'tdm' === activeTab && el(
				'div',
				{ className: 'mds-ui-card' },
				el( InfoBox, {
					ai: true,
					title: 'AI & Text-and-Data-Mining (TDM) Compliance',
					text: 'Declare machine-readable W3C TDM Reservation Protocol headers and meta tags on your Release and Artist pages to signal your rights regarding AI training crawlers.',
				} ),
				el( ToggleRow, {
					label: 'Send W3C TDM Reservation Header (EU DSM Art. 4)',
					tip: 'Emits the standardized tdm-reservation: 1 HTTP header and HTML meta tag on catalog pages.',
					checked: settings.tdm.tdm_reservation,
					onChange: ( v ) => updateSection( 'tdm', 'tdm_reservation', v ),
				} ),
				el(
					'div',
					{ style: { padding: '12px 0', borderBottom: '1px solid #f0f0f1' } },
					el( FieldLabel, { label: 'AI Crawler Policy', tooltip: 'Select how AI indexing and training bots should treat your catalog lyrics, liner notes, and artwork.' } ),
					el(
						'select',
						{
							'aria-label': 'AI Crawler Policy',
							value: settings.tdm.ai_crawler_policy,
							onChange: ( e ) => updateSection( 'tdm', 'ai_crawler_policy', e.target.value ),
							style: { marginTop: '6px', minWidth: '280px' },
						},
						el( 'option', { value: 'opt_out' }, 'Opt Out of AI Training (Recommended for Rights Holders)' ),
						el( 'option', { value: 'restricted' }, 'Restricted — Commercial Licensing Required' ),
						el( 'option', { value: 'allow' }, 'Allow AI Crawlers' )
					)
				),
				el(
					'div',
					{ style: { padding: '12px 0' } },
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
				el( ImpactBox, {
					ai: true,
					text: 'Publishing standardized TDM headers protects your catalog\'s lyrics, liner notes, and metadata under EU DSM Article 4 and modern AI crawler opt-out frameworks.',
				} ),
				el( SaveBar, { saving, onSave: handleSave, label: 'Save TDM Compliance Settings' } )
			),
			settings && 'plugins' === activeTab && el( DetectedPluginsTable, {
				title: 'Installed MDS Plugins & AddOns',
				description: 'All detected MDS Core and Release Manager AddOn plugins installed on this WordPress environment.',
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
