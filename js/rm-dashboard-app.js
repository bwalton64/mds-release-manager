/**
 * MDS Release Studio — 100% AJAX/SPA dashboard.
 *
 * One application serving Artist runway and Label reporting modes from the
 * same catalog payload. Backend identifiers remain mds-release-manager for
 * extension compatibility.
 */
( function ( wp ) {
	'use strict';

	if ( ! wp || ! wp.element || ! window.MdsAdminUi || ! window.mdsRmDashboardConfig ) {
		return;
	}

	const { createElement: el, useState, useEffect } = wp.element;
	const { PageShell, KpiGrid, GoalsCard, DashboardWidgetCard, DashboardLayout, StudioHomeShell } = window.MdsAdminUi;
	const cfg = window.mdsRmDashboardConfig;
	const ext = window.MdsExtensionRegistry;
	const MODE_STORAGE_KEY = 'mds_release_studio_mode';

	// Backwards-compatible alias delegating to canonical window.MdsExtensionRegistry.
	window.MdsRmDashboardRegistry = {
		registerWidget: ( widget ) => ext.registerDashboardWidget( 'release-manager', widget ),
		getWidgets: () => ext.getDashboardWidgets( 'release-manager' ),
		subscribe: ( fn ) => ext.subscribe( () => fn( ext.getDashboardWidgets( 'release-manager' ) ) ),
	};

	function getStoredMode() {
		try {
			const mode = window.localStorage && window.localStorage.getItem( MODE_STORAGE_KEY );
			return 'label' === mode ? 'label' : 'artist';
		} catch ( e ) {
			return 'artist';
		}
	}

	function persistMode( mode ) {
		try {
			if ( window.localStorage ) {
				window.localStorage.setItem( MODE_STORAGE_KEY, mode );
			}
		} catch ( e ) {
			// Ignore storage errors; the current view remains usable.
		}
	}

	function ReleaseStudioApp() {
		const [ data, setData ] = useState( null );
		const [ artistId, setArtistId ] = useState( 0 );
		const [ mode, setMode ] = useState( 'artist' );
		const [ addonWidgets, setAddonWidgets ] = useState( () => ext.getDashboardWidgets( 'release-manager' ) );
		const [ contributions, setContributions ] = useState( () => ext.getPortalContributions
			? ext.getPortalContributions( 'release-manager' )
			: [] );
		const [ error, setError ] = useState( '' );

		useEffect( () => ext.subscribe( () => {
			setAddonWidgets( ext.getDashboardWidgets( 'release-manager' ) );
			setContributions( ext.getPortalContributions ? ext.getPortalContributions( 'release-manager' ) : [] );
		} ), [] );

		useEffect( () => {
			let active = true;
			wp.apiFetch( { path: '/mds/v1/dashboard' } )
				.then( ( res ) => {
					if ( active ) {
						setData( res );
						setMode( res && res.canManage ? getStoredMode() : 'artist' );
					}
				} )
				.catch( ( e ) => {
					if ( active ) {
						setError( ( e && e.message ) || 'Could not load Release Studio.' );
					}
				} );
			return () => {
				active = false;
			};
		}, [] );

		const counts = ( data && data.counts ) || {};
		const portal = ( data && data.portal ) || {};
		const artists = ( data && data.artists ) || [];
		const totalPublished = Number( counts.releasesPublished || 0 );
		const totalArtists = Number( counts.artistsPublished || 0 );
		const canManage = !! ( data && data.canManage );
		const isVisible = ( item ) => ! artistId || Number( item.artist_id || 0 ) === artistId;
		const coreAttention = Array.isArray( portal.attention ) ? portal.attention.filter( isVisible ) : [];
		const externalAttention = contributions.filter( ( item ) =>
			! item.is_healthy && item.audience !== 'administrator' && isVisible( item )
		);
		const attention = coreAttention.concat( externalAttention );
		const nextAction = attention[ 0 ] || null;
		const upcoming = ( portal.upcoming || [] ).filter( isVisible );
		const recent = ( portal.recent || [] ).filter( isVisible );
		const healthy = ( portal.healthy || [] ).concat(
			contributions.filter( ( item ) => item.is_healthy && isVisible( item ) )
		);
		const active = recent[ 0 ] || null;
		const activeRecord = active ? {
			id: active.id,
			title: active.title,
			description: active.releaseState === 'preparation'
				? 'In preparation · ' + ( active.releaseDate || 'No release date set' )
				: 'Released catalog · ' + ( active.releaseState === 'upcoming' ? active.releaseDate : ( active.releaseDate || active.year || '' ) ),
			primary_action: { label: 'Continue Release', url: active.editUrl },
		} : null;

		const rawComp = ( data && data.completeness ) || { score: 0, missingCover: 0, missingUpc: 0, missingArtist: 0 };
		const comp = totalPublished === 0 ? { score: 0, missingCover: 0, missingUpc: 0, missingArtist: 0 } : rawComp;
		const reportReleases = ( data && data.recentReleases ) || [];
		const goals = totalPublished === 0
			? [
				{
					id: 'first-artist',
					label: 'Step 1: Create your Artist Profile',
					done: totalArtists > 0,
					detail: totalArtists > 0 ? 'Artist profile created' : 'Add your artist name, bio, and photo',
					href: ( cfg.adminUrls && cfg.adminUrls.addArtist ) || 'post-new.php?post_type=artist',
				},
				{
					id: 'first-release',
					label: 'Step 2: Publish your first Release with cover art & audio',
					done: false,
					detail: 'Upload artwork, tracks, and streaming links',
					href: ( cfg.adminUrls && cfg.adminUrls.addRelease ) || 'post-new.php?post_type=release',
				},
				{
					id: 'share-catalog',
					label: 'Step 3: Add a Release Player or Smart Link to your site',
					done: false,
					detail: 'Use the Release Player block or shortcode on any page',
					href: ( cfg.adminUrls && cfg.adminUrls.settings ) || 'admin.php?page=mds-rm-settings',
				},
			]
			: [
				{
					id: 'cover-art',
					label: 'Every published release has Cover Art',
					done: 0 === ( comp.missingCover || 0 ),
					detail: comp.missingCover > 0 ? comp.missingCover + ' release(s) missing cover art' : 'All published releases have artwork',
					href: 'edit.php?post_type=release',
				},
				{
					id: 'upc-ean',
					label: 'Every published release has a UPC / EAN barcode',
					done: 0 === ( comp.missingUpc || 0 ),
					detail: comp.missingUpc > 0 ? comp.missingUpc + ' release(s) missing UPC/EAN' : 'All published releases have UPC/EAN',
					href: 'edit.php?post_type=release',
				},
				{
					id: 'artist-link',
					label: 'Every published release is linked to an Artist',
					done: 0 === ( comp.missingArtist || 0 ),
					detail: comp.missingArtist > 0 ? comp.missingArtist + ' release(s) missing an Artist' : 'All published releases have an Artist',
					href: 'edit.php?post_type=release',
				},
			];

		const dashboardWidgets = [
			{
				id: 'rm-readiness-goals',
				title: 'Catalog Readiness Goals',
				render: () => el( GoalsCard, {
					title: 'Catalog Readiness Goals',
					goals,
					impactText: 'Complete artwork, UPC/EAN barcodes, and Artist links power automatic DSP audio preview matching, WooCommerce product syncing, and Google MusicAlbum structured data.',
				} ),
			},
			{
				id: 'rm-recent-releases',
				title: 'Recent Releases',
				render: () => el(
					DashboardWidgetCard,
					{
						title: 'Recent Releases',
						faIcon: 'catalog',
						actions: [ {
							label: 'View All Releases →',
							href: ( cfg.adminUrls && cfg.adminUrls.releases ) || 'edit.php?post_type=release',
						} ],
					},
					reportReleases.length === 0
						? el( 'p', null, 'No releases published yet. Click "+ Add Release" above to add your first release.' )
						: el(
							'table',
							{ className: 'widefat striped' },
							el( 'thead', null, el( 'tr', null, el( 'th', null, 'Release' ), el( 'th', null, 'UPC' ), el( 'th', null, 'Status' ), el( 'th', null, 'Actions' ) ) ),
							el(
								'tbody',
								null,
								reportReleases.map( ( release ) => el(
									'tr',
									{ key: release.id },
									el( 'td', null, el( 'strong', null, release.title ) ),
									el( 'td', null, el( 'code', null, release.upc || '—' ) ),
									el( 'td', null, release.status ),
									el( 'td', null, el( 'a', { href: release.editUrl, className: 'button button-small' }, 'Edit' ) )
								) )
							)
						)
				),
			},
			...addonWidgets.map( ( widget ) => ( {
				id: widget.id,
				title: widget.title || widget.id,
				span: widget.span,
				render: () => el( DashboardWidgetCard, {
					title: widget.title,
					faIcon: widget.faIcon,
					icon: widget.icon,
					tier: widget.tier,
					unlocked: widget.unlocked,
					description: widget.description,
					kpis: widget.kpis,
					actions: widget.actions,
					children: typeof widget.render === 'function' ? widget.render( { dashboard: data } ) : null,
				} ),
			} ) ),
		];

		const selectMode = ( nextMode ) => {
			setMode( nextMode );
			persistMode( nextMode );
			if ( wp.a11y && typeof wp.a11y.speak === 'function' ) {
				wp.a11y.speak( nextMode === 'label' ? 'Label mode selected.' : 'Artist mode selected.', 'polite' );
			}
		};

		const modeSwitch = canManage && el(
			'fieldset',
			{
				className: 'mds-ui-mode-switch',
				'aria-label': 'Release Studio view mode',
				style: { display: 'flex', alignItems: 'center', gap: '6px', border: 0, margin: 0, padding: 0 },
			},
			el( 'legend', { className: 'screen-reader-text' }, 'View mode' ),
			[ 'artist', 'label' ].map( ( modeId ) => el(
				'label',
				{
					key: modeId,
					className: 'mds-ui-ghost-btn' + ( mode === modeId ? ' is-active' : '' ),
					style: { cursor: 'pointer' },
				},
				el( 'input', {
					type: 'radio',
					name: 'mds-release-studio-mode',
					value: modeId,
					checked: mode === modeId,
					onChange: () => selectMode( modeId ),
				} ),
				modeId === 'artist' ? 'Artist' : 'Label'
			) )
		);

		return el(
			PageShell,
			{
				title: 'Release Studio',
				subtitle: mode === 'label'
					? 'Compact catalog KPIs, readiness reporting, and extension insights'
					: 'Your next action, active releases, and upcoming music work in one place',
				version: cfg.version,
				env: cfg.env,
				iconSvg: cfg.iconSvg,
				tabs: [
					{ id: 'home', label: 'Dashboard' },
					{ id: 'settings', label: 'Settings' },
				],
				activeTab: 'home',
				onTabChange: ( id ) => {
					if ( 'settings' === id && cfg.adminUrls && cfg.adminUrls.settings ) {
						window.location.href = cfg.adminUrls.settings;
					}
				},
				meta: el(
					'div',
					{ style: { display: 'flex', gap: '8px', alignItems: 'center', flexWrap: 'wrap' } },
					modeSwitch,
					el( 'a', { href: cfg.adminUrls.addRelease, className: 'mds-ui-ghost-btn' }, '+ Add Release' ),
					el( 'a', { href: cfg.adminUrls.addArtist, className: 'mds-ui-ghost-btn' }, '+ Add Artist' )
				),
			},
			error && el( 'div', { className: 'notice notice-error', role: 'alert' }, el( 'p', null, error ) ),
			! data && ! error && el( 'div', { className: 'mds-ui-card' }, el( 'p', { role: 'status' }, 'Loading Release Studio…' ) ),
			data && mode === 'artist' && el(
				'div',
				{ 'data-mode': 'artist' },
				KpiGrid && el( KpiGrid, {
					className: 'mds-ui-studio-catalog-summary',
					items: [
						{ id: 'released', label: 'Released Catalog', value: String( counts.releaseCatalog || 0 ), tone: 'success' },
						{ id: 'preparing', label: 'In Preparation', value: String( counts.releasesPreparing || 0 ), tone: Number( counts.releasesPreparing || 0 ) > 0 ? 'warn' : 'default' },
						{ id: 'upcoming', label: 'Upcoming', value: String( counts.releasesUpcoming || 0 ), tone: 'default' },
					],
				} ),
				el( StudioHomeShell, {
					artistOptions: artists,
					artistId,
					onArtistChange: setArtistId,
					nextAction,
					activeRecord,
					upcoming,
					attention: attention.slice( 1 ),
					recent: recent.slice( 1 ).map( ( item ) => Object.assign( {}, item, {
						primary_action: { label: item.title, url: item.editUrl },
					} ) ),
					healthy,
				} )
			),
			data && mode === 'label' && el(
				'div',
				{ 'data-mode': 'label' },
				el( DashboardLayout, {
					storageKey: 'release-manager',
					defaultColumns: 2,
					kpis: [
						{ label: 'Published Releases', value: String( counts.releasesPublished || 0 ), sub: ( counts.releasesDraft || 0 ) + ' drafts' },
						{ label: 'Published Artists', value: String( counts.artistsPublished || 0 ), sub: 'Active catalog roster' },
						{ label: 'Catalog Readiness', value: String( comp.score || 0 ) + '%', sub: totalPublished === 0 ? 'Add your first release to start' : 'Artwork, UPC & Artist checks' },
						{ label: 'Releases In Progress', value: String( counts.releasesDraft || 0 ), sub: 'Drafts & upcoming drops' },
					],
					infoBox: {
						title: 'Label Catalog Reporting',
						text: 'Monitor catalog completeness and review live metrics from Release Studio and active companion extensions.',
					},
					widgets: dashboardWidgets,
				} )
			)
		);
	}

	function mount() {
		const root = document.getElementById( 'mds-rm-dashboard-root' );
		if ( ! root ) {
			return;
		}
		if ( wp.element.createRoot ) {
			wp.element.createRoot( root ).render( el( ReleaseStudioApp ) );
		} else if ( wp.element.render ) {
			wp.element.render( el( ReleaseStudioApp ), root );
		}
	}

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', mount );
	} else {
		mount();
	}
} )( window.wp );
