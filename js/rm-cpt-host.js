/**
 * Thin Release/Artist Toolkit adapter.
 *
 * Generic registry, trigger, modal, navigation, decks, and persistence behavior
 * are owned by window.MdsAdminUi.RecordToolkit.
 */
( function ( wp ) {
	'use strict';

	if ( ! wp || ! wp.element || ! window.MdsAdminUi || ! window.mdsRmCptHost ) {
		return;
	}

	const { createElement: el } = wp.element;
	const cfg = window.mdsRmCptHost;
	const RecordToolkit = window.MdsAdminUi.RecordToolkit;

	function mount() {
		if ( ! RecordToolkit ) {
			return;
		}
		const anchor = document.querySelector( '.wrap .page-title-action' ) || document.querySelector( '.wrap h1' );
		if ( anchor && ! document.getElementById( 'mds-rm-cpt-host-mount' ) ) {
			const host = document.createElement( 'span' );
			host.id = 'mds-rm-cpt-host-mount';
			anchor.insertAdjacentElement( 'afterend', host );
			const app = el( RecordToolkit, {
				hostNamespaces: Array.isArray( cfg.modalHosts ) && cfg.modalHosts.length
					? cfg.modalHosts
					: [ 'release-manager' ],
				postId: cfg.postId,
				postType: cfg.postType,
				postTitle: cfg.postTitle,
				upc: cfg.upc,
				iconSvg: cfg.iconSvg,
				overview: cfg.overview,
				triggerLabel: 'MDS Toolkit',
			} );
			wp.element.createRoot ? wp.element.createRoot( host ).render( app ) : wp.element.render( app, host );
		}

		const moveChecklistInline = () => {
			const strip = document.getElementById( 'mds-editor-readiness-strip' );
			const wrap = document.querySelector( '.wrap' );
			const headerEnd = wrap && wrap.querySelector( '.wp-header-end' );
			if ( strip && headerEnd && strip.parentNode !== wrap ) {
				wrap.insertBefore( strip, headerEnd );
			}
		};
		window.requestAnimationFrame( () => window.setTimeout( moveChecklistInline, 50 ) );

		const pluginsApi = wp.plugins;
		const editorApi = wp.editor || wp.editPost;
		const Panel = editorApi && editorApi.PluginDocumentSettingPanel;
		if ( pluginsApi && pluginsApi.registerPlugin && Panel && ! pluginsApi.getPlugin( 'mds-rm-studio-panel' ) ) {
			pluginsApi.registerPlugin( 'mds-rm-studio-panel', {
				render: () => el(
					Panel,
					{
						name: 'mds-rm-studio-panel',
						title: 'MDS Toolkit',
						className: 'mds-rm-studio-doc-panel',
					},
					el( RecordToolkit, {
						hostNamespaces: Array.isArray( cfg.modalHosts ) && cfg.modalHosts.length ? cfg.modalHosts : [ 'release-manager' ],
						postId: cfg.postId,
						postType: cfg.postType,
						postTitle: cfg.postTitle,
						upc: cfg.upc,
						iconSvg: cfg.iconSvg,
						overview: cfg.overview,
						triggerLabel: 'MDS Toolkit',
					} )
				),
			} );
		}
	}

	'loading' === document.readyState ? document.addEventListener( 'DOMContentLoaded', mount ) : mount();
} )( window.wp );
