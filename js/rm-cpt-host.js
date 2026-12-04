/**
 * Neutral CPT Modal Host for MDS Release Manager (100% WordPress.org-pristine).
 *
 * Renders companion CPT Studio buttons registered via `window.MdsExtensionRegistry.registerCptModal()`
 * inside the shared `window.MdsAdminUi.AppModalShell` (`92vw x 86vh`) with zero knowledge of any
 * paid extension or licensing logic.
 */
( function ( wp ) {
	'use strict';

	if ( ! wp || ! wp.element || ! window.MdsAdminUi || ! window.mdsRmCptHost ) {
		return;
	}

	const { createElement: el, useState, useEffect } = wp.element;
	const { AppModalShell, StudioIcon } = window.MdsAdminUi;
	const cfg = window.mdsRmCptHost;

	function CptModalHost() {
		const [ activeId, setActiveId ] = useState( null );
		const [ activeNav, setActiveNav ] = useState( 'dashboard' );
		const [ regTick, setRegTick ] = useState( 0 );

		useEffect( () => {
			const unsub = window.MdsExtensionRegistry && window.MdsExtensionRegistry.subscribe
				? window.MdsExtensionRegistry.subscribe( () => setRegTick( ( n ) => n + 1 ) )
				: null;
			return () => {
				if ( unsub ) {
					unsub();
				}
			};
		}, [] );

		const hostNamespaces = Array.isArray( cfg.modalHosts ) && cfg.modalHosts.length
			? cfg.modalHosts
			: [ 'release-manager' ];
		const modals = window.MdsExtensionRegistry
			? hostNamespaces.reduce(
				( acc, ns ) => acc.concat( window.MdsExtensionRegistry.getCptModals( ns, cfg.postType ) ),
				[]
			)
			: [];

		// Deduplicate by modal id.
		const seen = new Set();
		const uniqueModals = modals.filter( ( m ) => {
			if ( ! m || ! m.id || seen.has( m.id ) ) {
				return false;
			}
			seen.add( m.id );
			return true;
		} );

		const activeDef = uniqueModals.find( ( m ) => m.id === activeId ) || null;
		const resolvedNavItems = activeDef
			? ( typeof activeDef.getNavItems === 'function' ? activeDef.getNavItems( cfg ) : ( Array.isArray( activeDef.navItems ) ? activeDef.navItems : null ) )
			: null;

		return el(
			wp.element.Fragment,
			null,
			uniqueModals.map( ( m ) => el(
				'button',
				{
					key: m.id,
					type: 'button',
					className: 'page-title-action mds-cr-header-btn mds-cpt-modal-trigger',
					'aria-haspopup': 'dialog',
					onClick: () => {
						const initial = ( Array.isArray( m.navItems ) && m.navItems[ 0 ] && m.navItems[ 0 ].id ) ? m.navItems[ 0 ].id : 'dashboard';
						setActiveNav( initial );
						setActiveId( m.id );
					},
					style: { display: 'inline-flex', alignItems: 'center', gap: '6px', verticalAlign: 'middle' },
				},
				m.faIcon && StudioIcon
					? el( StudioIcon, { name: m.faIcon, size: 15 } )
					: ( cfg.iconSvg
						? el( 'span', {
							'aria-hidden': 'true',
							style: { width: '15px', height: '15px', display: 'inline-flex', flexShrink: 0 },
							dangerouslySetInnerHTML: { __html: cfg.iconSvg },
						} )
						: ( m.icon && el( 'span', { className: 'dashicons ' + m.icon, 'aria-hidden': 'true', style: { fontSize: '15px', width: '15px', height: '15px' } } ) ) ),
				el( 'span', null, m.label )
			) ),
			activeDef && AppModalShell && el(
				AppModalShell,
				{
					isOpen: true,
					onClose: () => setActiveId( null ),
					title: activeDef.label,
					recordTitle: cfg.postTitle,
					upc: cfg.upc,
					version: activeDef.version || cfg.version,
					env: cfg.env,
					tier: activeDef.tier || '',
					tierLabel: activeDef.tierLabel || '',
					faIcon: activeDef.faIcon || '',
					iconSvg: cfg.iconSvg,
					navItems: resolvedNavItems,
					activeNav: activeNav,
					onNavChange: setActiveNav,
				},
				typeof activeDef.render === 'function'
					? activeDef.render( {
						postId: cfg.postId,
						postType: cfg.postType,
						postTitle: cfg.postTitle,
						upc: cfg.upc,
						activeNav: activeNav,
						onNavChange: setActiveNav,
						close: () => setActiveId( null ),
					} )
					: null
			)
		);
	}

	function mount() {
		const anchor = document.querySelector( '.wrap .page-title-action' ) || document.querySelector( '.wrap h1' );
		if ( anchor && ! document.getElementById( 'mds-rm-cpt-host-mount' ) ) {
			const host = document.createElement( 'span' );
			host.id = 'mds-rm-cpt-host-mount';
			host.style.marginLeft = '6px';
			anchor.insertAdjacentElement( 'afterend', host );

			if ( wp.element.createRoot ) {
				wp.element.createRoot( host ).render( el( CptModalHost ) );
			} else if ( wp.element.render ) {
				wp.element.render( el( CptModalHost ), host );
			}
		}

		// Block Editor support for both `release` and `artist` CPTs via PluginDocumentSettingPanel.
		const pluginsApi = wp.plugins;
		const editorApi  = wp.editor || wp.editPost;
		const Panel      = editorApi && editorApi.PluginDocumentSettingPanel;
		if ( pluginsApi && pluginsApi.registerPlugin && Panel && ! pluginsApi.getPlugin( 'mds-rm-studio-panel' ) ) {
			const studioTitle = 'artist' === cfg.postType ? 'Artist Studio' : 'Release Studio';
			pluginsApi.registerPlugin( 'mds-rm-studio-panel', {
				render: () => el(
					Panel,
					{ name: 'mds-rm-studio-panel', title: studioTitle, className: 'mds-rm-studio-doc-panel' },
					el( CptModalHost )
				),
			} );
		}
	}

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', mount );
	} else {
		mount();
	}
} )( window.wp );
