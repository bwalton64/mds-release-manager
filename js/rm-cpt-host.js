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

	const { createElement: el, useState, useEffect, useRef } = wp.element;
	const { AppModalShell, StudioIcon } = window.MdsAdminUi;
	const cfg = window.mdsRmCptHost;

	function CptModalHost() {
		const [ activeId, setActiveId ] = useState( null );
		const [ activeNav, setActiveNav ] = useState( 'dashboard' );
		const [ menuOpen, setMenuOpen ] = useState( false );
		const [ regTick, setRegTick ] = useState( 0 );
		const menuWrapRef = useRef( null );
		const triggerBtnRef = useRef( null );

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

		useEffect( () => {
			if ( ! menuOpen ) {
				return;
			}
			const onDocClick = ( e ) => {
				if ( menuWrapRef.current && ! menuWrapRef.current.contains( e.target ) ) {
					setMenuOpen( false );
				}
			};
			const onKeyDown = ( e ) => {
				if ( 'Escape' === e.key ) {
					setMenuOpen( false );
					if ( triggerBtnRef.current ) {
						triggerBtnRef.current.focus();
					}
				}
			};
			document.addEventListener( 'mousedown', onDocClick );
			document.addEventListener( 'keydown', onKeyDown );
			return () => {
				document.removeEventListener( 'mousedown', onDocClick );
				document.removeEventListener( 'keydown', onKeyDown );
			};
		}, [ menuOpen ] );

		const hostNamespaces = Array.isArray( cfg.modalHosts ) && cfg.modalHosts.length
			? cfg.modalHosts
			: [ 'release-manager' ];
		const modals = window.MdsExtensionRegistry
			? hostNamespaces.reduce(
				( acc, ns ) => acc.concat( window.MdsExtensionRegistry.getCptModals( ns, cfg.postType ) ),
				[]
			)
			: [];

		// Deduplicate by modal id and sort by optional priority (Catalog Studio first).
		const seen = new Set();
		const uniqueModals = modals
			.filter( ( m ) => {
				if ( ! m || ! m.id || seen.has( m.id ) ) {
					return false;
				}
				seen.add( m.id );
				return true;
			} )
			.sort( ( a, b ) => ( a.priority || 50 ) - ( b.priority || 50 ) );

		const isRecordStudio = '__record-studio__' === activeId;
		const selectedModalId = isRecordStudio && activeNav.includes( ':' ) ? activeNav.split( ':' )[ 0 ] : activeId;
		const activeDef = uniqueModals.find( ( m ) => m.id === selectedModalId ) || null;
		const resolvedNavItems = activeDef && typeof activeDef.getNavItems === 'function'
			? activeDef.getNavItems( cfg )
			: ( activeDef && Array.isArray( activeDef.navItems ) ? activeDef.navItems : null );
		const recordNavGroups = uniqueModals
			.map( ( modal ) => {
				const items = typeof modal.getNavItems === 'function'
					? modal.getNavItems( cfg )
					: ( Array.isArray( modal.navItems ) ? modal.navItems : [] );
				return {
					heading: modal.label,
					items: items.map( ( item ) => Object.assign( {}, item, { id: modal.id + ':' + item.id } ) ),
				};
			} )
			.filter( ( group ) => group.items.length > 0 );

		const openStudio = ( m ) => {
			setMenuOpen( false );
			if ( typeof m.onTrigger === 'function' ) {
				m.onTrigger( cfg );
				return;
			}
			const navItems = typeof m.getNavItems === 'function'
				? m.getNavItems( cfg )
				: ( Array.isArray( m.navItems ) ? m.navItems : [] );
			const initial = ( navItems[ 0 ] && navItems[ 0 ].id ) ? navItems[ 0 ].id : 'dashboard';
			setActiveNav( m.id + ':' + initial );
			setActiveId( '__record-studio__' );
		};

		return el(
			wp.element.Fragment,
			null,
			uniqueModals.length > 0 && el(
				'span',
				{
					ref: menuWrapRef,
					className: 'mds-cpt-studios-dropdown',
				},
				el(
					'button',
					{
						ref: triggerBtnRef,
						type: 'button',
						className: 'page-title-action mds-cpt-studios-trigger' + ( menuOpen ? ' is-open' : '' ),
						'aria-haspopup': 'menu',
						'aria-expanded': menuOpen ? 'true' : 'false',
						onClick: () => setMenuOpen( ( o ) => ! o ),
					},
					cfg.iconSvg
						? el( 'span', {
							className: 'mds-cpt-toolkit-icon',
							'aria-hidden': 'true',
							dangerouslySetInnerHTML: { __html: cfg.iconSvg },
						} )
						: el( 'span', { className: 'dashicons dashicons-admin-generic', 'aria-hidden': 'true' } ),
					el( 'span', null, 'MDS Toolkit' ),
					el( 'span', { className: 'mds-cpt-studios-caret', 'aria-hidden': 'true' }, menuOpen ? '▴' : '▾' )
				),
				menuOpen && el(
					'div',
					{
						className: 'mds-cpt-studios-menu',
						role: 'menu',
						'aria-label': 'MDS Toolkit',
					},
					uniqueModals.map( ( m ) => el(
						'button',
						{
							key: m.id,
							type: 'button',
							role: 'menuitem',
							className: 'mds-cpt-studios-item mds-cpt-modal-trigger',
							onClick: () => openStudio( m ),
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
					) )
				)
			),
			activeDef && AppModalShell && el(
				AppModalShell,
				{
					isOpen: true,
					onClose: () => setActiveId( null ),
					title: 'MDS Toolkit',
					recordTitle: cfg.postTitle,
					upc: cfg.upc,
					version: activeDef.version || cfg.version,
					env: cfg.env,
					tier: activeDef.tier || '',
					tierLabel: activeDef.tierLabel || '',
					faIcon: activeDef.faIcon || '',
					iconSvg: cfg.iconSvg,
					navItems: null,
					navGroups: recordNavGroups,
					activeNav: activeNav,
					onNavChange: ( next ) => {
						setActiveNav( next );
					},
				},
				typeof activeDef.render === 'function'
					? activeDef.render( {
						postId: cfg.postId,
						postType: cfg.postType,
						postTitle: cfg.postTitle,
						upc: cfg.upc,
						activeNav: activeNav.includes( ':' ) ? activeNav.split( ':' ).slice( 1 ).join( ':' ) : activeNav,
						onNavChange: ( next ) => setActiveNav( activeDef.id + ':' + next ),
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

		// Move the compact Readiness Checklist strip inline onto the Edit Release / Edit Artist header line.
		const moveChecklistInline = () => {
			const strip = document.getElementById( 'mds-editor-readiness-strip' );
			const wrap = document.querySelector( '.wrap' );
			const headerEnd = wrap && wrap.querySelector( '.wp-header-end' );
			if ( strip && headerEnd && strip.parentNode !== wrap ) {
				wrap.insertBefore( strip, headerEnd );
			}
		};
		window.requestAnimationFrame( () => window.setTimeout( moveChecklistInline, 50 ) );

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
