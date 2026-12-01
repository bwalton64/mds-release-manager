/**
 * MDS Release Manager Core — 100% AJAX/SPA Dashboard (`sdk/ui/` v2.0).
 *
 * Displays live catalog KPIs, Catalog Completeness Goals, Recent Releases,
 * and a live AddOn Dashboard Widget Slot (`window.MdsRmDashboardRegistry`)
 * where Audiohead, Commerce, Artist Profiles, and Promote inject their cards.
 */
( function ( wp ) {
	'use strict';

	if ( ! wp || ! wp.element || ! window.MdsAdminUi || ! window.mdsRmDashboardConfig ) {
		return;
	}

	const { createElement: el, useState, useEffect } = wp.element;
	const { PageShell, KpiGrid, InfoBox, ImpactBox } = window.MdsAdminUi;
	const cfg = window.mdsRmDashboardConfig;

	// Neutral AddOn Dashboard Widget Registry (zero coupling from Core to AddOns).
	const listeners = new Set();
	const widgets   = [];
	window.MdsRmDashboardRegistry = window.MdsRmDashboardRegistry || {
		registerWidget( widget ) {
			if ( ! widget || ! widget.id ) {
				return;
			}
			const idx = widgets.findIndex( ( w ) => w.id === widget.id );
			if ( idx >= 0 ) {
				widgets[ idx ] = widget;
			} else {
				widgets.push( widget );
			}
			widgets.sort( ( a, b ) => ( a.order || 50 ) - ( b.order || 50 ) );
			listeners.forEach( ( fn ) => fn( widgets.slice() ) );
		},
		getWidgets() {
			return widgets.slice();
		},
		subscribe( fn ) {
			listeners.add( fn );
			return () => listeners.delete( fn );
		},
	};

	function DashboardApp() {
		const [ data, setData ] = useState( null );
		const [ addonWidgets, setAddonWidgets ] = useState( () => window.MdsRmDashboardRegistry.getWidgets() );
		const [ error, setError ] = useState( '' );

		useEffect( () => window.MdsRmDashboardRegistry.subscribe( setAddonWidgets ), [] );

		useEffect( () => {
			wp.apiFetch( { path: '/mds/v1/dashboard' } )
				.then( setData )
				.catch( ( e ) => setError( ( e && e.message ) || 'Could not load dashboard metrics.' ) );
		}, [] );

		const counts = ( data && data.counts ) || {};
		const comp   = ( data && data.completeness ) || { score: 100, missingCover: 0, missingUpc: 0, missingArtist: 0 };
		const recent = ( data && data.recentReleases ) || [];

		const goals = [
			{
				label: 'Every published release has Cover Art',
				done: 0 === ( comp.missingCover || 0 ),
				detail: comp.missingCover > 0 ? comp.missingCover + ' release(s) missing cover art' : 'All published releases have artwork',
			},
			{
				label: 'Every published release has a UPC / EAN barcode',
				done: 0 === ( comp.missingUpc || 0 ),
				detail: comp.missingUpc > 0 ? comp.missingUpc + ' release(s) missing UPC/EAN' : 'All published releases have UPC/EAN',
			},
			{
				label: 'Every published release is linked to an Artist',
				done: 0 === ( comp.missingArtist || 0 ),
				detail: comp.missingArtist > 0 ? comp.missingArtist + ' release(s) missing an Artist' : 'All published releases have an Artist',
			},
		];

		return el(
			PageShell,
			{
				title: 'Release Manager',
				subtitle: 'Catalog Dashboard · Releases, Artists, Taxonomies & Active AddOn Insights',
				version: cfg.version,
				env: cfg.env,
				iconSvg: cfg.iconSvg,
				meta: el(
					'div',
					{ style: { display: 'flex', gap: '8px', alignItems: 'center' } },
					el( 'a', { href: cfg.adminUrls.addRelease, className: 'button button-primary' }, '+ Add Release' ),
					el( 'a', { href: cfg.adminUrls.addArtist, className: 'button' }, '+ Add Artist' ),
					el( 'a', { href: cfg.adminUrls.settings, className: 'button' }, 'Settings' )
				),
			},
			error && el( 'div', { className: 'notice notice-error' }, el( 'p', null, error ) ),
			el( InfoBox, {
				title: 'Music Catalog Command Center',
				text: 'Monitor your catalog completeness, jump straight into Releases and Artists, and review live metrics injected by your active Release Manager AddOns (Audiohead, Commerce, Artist Profiles, Promote).',
			} ),
			el( KpiGrid, {
				items: [
					{ label: 'Published Releases', value: String( counts.releasesPublished || 0 ), sub: ( counts.releasesDraft || 0 ) + ' drafts' },
					{ label: 'Published Artists', value: String( counts.artistsPublished || 0 ), sub: 'Active catalog roster' },
					{ label: 'Catalog Readiness', value: String( comp.score || 0 ) + '%', sub: 'Artwork, UPC & Artist checks' },
					{ label: 'Active AddOn Widgets', value: String( addonWidgets.length ), sub: 'Injected into this dashboard' },
				],
			} ),
			el(
				'div',
				{ style: { display: 'grid', gridTemplateColumns: 'repeat(auto-fit, minmax(340px, 1fr))', gap: '18px', marginBottom: '18px' } },
				el(
					'div',
					{ className: 'mds-ui-card' },
					el( 'h2', { style: { marginTop: 0 } }, 'Catalog Readiness Goals' ),
					el(
						'ul',
						{ style: { listStyle: 'none', padding: 0, margin: '0 0 12px 0', display: 'flex', flexDirection: 'column', gap: '10px' } },
						goals.map( ( g, i ) => el(
							'li',
							{ key: i, style: { display: 'flex', alignItems: 'flex-start', gap: '10px', padding: '10px', borderRadius: '6px', background: g.done ? '#edfaef' : '#fcf9e8', border: '1px solid ' + ( g.done ? '#b8e6bf' : '#f0d5a8' ) } },
							el( 'span', { className: 'dashicons ' + ( g.done ? 'dashicons-yes-alt' : 'dashicons-warning' ), style: { color: g.done ? '#00a32a' : '#b7791f', marginTop: '2px' } } ),
							el(
								'div',
								null,
								el( 'strong', { style: { display: 'block' } }, g.label ),
								el( 'span', { style: { fontSize: '12px', color: '#50575e' } }, g.detail )
							)
						) )
					),
					el( ImpactBox, {
						text: 'Complete artwork, UPC/EAN barcodes, and Artist links power automatic DSP audio preview matching, WooCommerce product syncing, and Google MusicAlbum structured data.',
					} )
				),
				el(
					'div',
					{ className: 'mds-ui-card' },
					el( 'h2', { style: { marginTop: 0 } }, 'Recent Releases' ),
					recent.length === 0
						? el( 'p', null, 'No releases published yet. Click "+ Add Release" above to add your first release.' )
						: el(
							'table',
							{ className: 'widefat striped' },
							el( 'thead', null, el( 'tr', null, el( 'th', null, 'Release' ), el( 'th', null, 'UPC' ), el( 'th', null, 'Status' ), el( 'th', null, 'Actions' ) ) ),
							el(
								'tbody',
								null,
								recent.map( ( r ) => el(
									'tr',
									{ key: r.id },
									el( 'td', null, el( 'strong', null, r.title ) ),
									el( 'td', null, el( 'code', null, r.upc || '—' ) ),
									el( 'td', null, r.status ),
									el( 'td', null, el( 'a', { href: r.editUrl, className: 'button button-small' }, 'Edit' ) )
								) )
							)
						)
				)
			),
			addonWidgets.length > 0 && el(
				'div',
				{ style: { display: 'grid', gridTemplateColumns: 'repeat(auto-fit, minmax(340px, 1fr))', gap: '18px', marginBottom: '18px' } },
				addonWidgets.map( ( w ) => el(
					'div',
					{ key: w.id, className: 'mds-ui-card' },
					el( 'h2', { style: { marginTop: 0, display: 'flex', alignItems: 'center', gap: '8px' } },
						w.icon && el( 'span', { className: 'dashicons ' + w.icon } ),
						el( 'span', null, w.title )
					),
					typeof w.render === 'function' ? w.render( { dashboard: data } ) : null
				) )
			)
		);
	}

	function mount() {
		const root = document.getElementById( 'mds-rm-dashboard-root' );
		if ( ! root ) {
			return;
		}
		if ( wp.element.createRoot ) {
			wp.element.createRoot( root ).render( el( DashboardApp ) );
		} else if ( wp.element.render ) {
			wp.element.render( el( DashboardApp ), root );
		}
	}

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', mount );
	} else {
		mount();
	}
} )( window.wp );
