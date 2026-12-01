/**
 * MDS Backstage — Shared Unified Admin UI React Components (`window.MdsAdminUi`, v1.0.0)
 *
 * Built strictly on WordPress core globals (`wp.element`, `wp.components`, `wp.i18n`, `wp.a11y`).
 * 100% WordPress.org-pristine (zero licensing/phone-home code).
 */
( function ( wp ) {
	'use strict';

	if ( ! wp || ! wp.element ) {
		return;
	}

	const { createElement: el, Fragment, useState, useEffect, useRef } = wp.element;
	const { Button } = wp.components || {};
	const { __ } = wp.i18n || { __: ( s ) => s };

	function hexLuminance( hex ) {
		const c = String( hex || '#000000' ).replace( '#', '' ).trim();
		const full = c.length === 3 ? c.split( '' ).map( ( x ) => x + x ).join( '' ) : c;
		if ( full.length !== 6 ) {
			return 0;
		}
		const rgb = [ 0, 2, 4 ].map( ( i ) => {
			const v = parseInt( full.slice( i, i + 2 ), 16 ) / 255;
			return v <= 0.03928 ? v / 12.92 : Math.pow( ( v + 0.055 ) / 1.055, 2.4 );
		} );
		return 0.2126 * rgb[ 0 ] + 0.7152 * rgb[ 1 ] + 0.0722 * rgb[ 2 ];
	}

	function contrastRatio( bg, fg ) {
		const l1 = hexLuminance( bg );
		const l2 = hexLuminance( fg );
		return ( Math.max( l1, l2 ) + 0.05 ) / ( Math.min( l1, l2 ) + 0.05 );
	}

	function ContrastBadge( { bg, fg, label } ) {
		const ratio = contrastRatio( bg, fg );
		const grade = ratio >= 7.0 ? 'AAA' : ratio >= 4.5 ? 'AA' : 'FAIL';
		const cls = 'mds-ui-wcag-badge ' + ( grade === 'AAA' ? 'is-aaa' : grade === 'AA' ? 'is-aa' : 'is-fail' );
		return el(
			'span',
			{ className: cls, title: ( label ? label + ': ' : '' ) + ratio.toFixed( 2 ) + ':1' },
			label && el( 'span', { style: { fontWeight: 500 } }, label + ':' ),
			el( 'span', null, ratio.toFixed( 2 ) + ':1' ),
			el( 'span', null, grade === 'FAIL' ? '⚠ Low' : grade + ' ✓' )
		);
	}

	// 25 Mathematically Verified WCAG AA/AAA Theme Presets (Header & Accent pairs >= 4.5:1).
	const THEME_PRESETS = [
		// Dark Studio (7)
		{ id: 'mds-classic', group: 'Dark Studio', label: 'MDS Classic Dark', header_bg: '#1d2327', header_text: '#ffffff', accent_color: '#2271b1', accent_hover: '#135e96', surface_bg: '#ffffff', border_color: '#dcdcde', border_radius: '6px' },
		{ id: 'obsidian-cyan', group: 'Dark Studio', label: 'Obsidian Cyan', header_bg: '#0f172a', header_text: '#f8fafc', accent_color: '#0369a1', accent_hover: '#075985', surface_bg: '#ffffff', border_color: '#cbd5e1', border_radius: '6px' },
		{ id: 'midnight-indigo', group: 'Dark Studio', label: 'Midnight Indigo', header_bg: '#18183a', header_text: '#ffffff', accent_color: '#5b21b6', accent_hover: '#4c1d95', surface_bg: '#ffffff', border_color: '#dcd7f0', border_radius: '12px' },
		{ id: 'carbon-emerald', group: 'Dark Studio', label: 'Carbon Emerald', header_bg: '#111827', header_text: '#f9fafb', accent_color: '#047857', accent_hover: '#065f46', surface_bg: '#ffffff', border_color: '#d1d5db', border_radius: '6px' },
		{ id: 'console-crimson', group: 'Dark Studio', label: 'Console Crimson', header_bg: '#1f1619', header_text: '#ffffff', accent_color: '#b91c1c', accent_hover: '#991b1b', surface_bg: '#ffffff', border_color: '#e5d5d8', border_radius: '4px' },
		{ id: 'graphite-amber', group: 'Dark Studio', label: 'Graphite Amber', header_bg: '#212529', header_text: '#fffbeb', accent_color: '#92400e', accent_hover: '#78350f', surface_bg: '#ffffff', border_color: '#dee2e6', border_radius: '6px' },
		{ id: 'deep-teal', group: 'Dark Studio', label: 'Deep Teal Console', header_bg: '#0d2b2e', header_text: '#f0fdfa', accent_color: '#0f766e', accent_hover: '#115e59', surface_bg: '#ffffff', border_color: '#cce3e1', border_radius: '6px' },

		// Label & Vinyl (6)
		{ id: 'vinyl-gold', group: 'Label & Vinyl', label: 'Vinyl Gold', header_bg: '#1c1917', header_text: '#fef3c7', accent_color: '#854d0e', accent_hover: '#713f12', surface_bg: '#fffdf7', border_color: '#e7dcc6', border_radius: '4px' },
		{ id: 'analog-espresso', group: 'Label & Vinyl', label: 'Analog Espresso', header_bg: '#271a14', header_text: '#fdf6ec', accent_color: '#9a3412', accent_hover: '#7c2d12', surface_bg: '#ffffff', border_color: '#e6d8cf', border_radius: '6px' },
		{ id: 'velvet-plum', group: 'Label & Vinyl', label: 'Velvet Plum', header_bg: '#2e1036', header_text: '#faf5ff', accent_color: '#7e22ce', accent_hover: '#6b21a8', surface_bg: '#ffffff', border_color: '#e4d4eb', border_radius: '12px' },
		{ id: 'copper-tape', group: 'Label & Vinyl', label: 'Copper Tape', header_bg: '#241c17', header_text: '#ffedd5', accent_color: '#9a3412', accent_hover: '#7c2d12', surface_bg: '#fffcf9', border_color: '#e7d7cb', border_radius: '4px' },
		{ id: 'forest-mastering', group: 'Label & Vinyl', label: 'Forest Mastering', header_bg: '#14261c', header_text: '#ecfdf5', accent_color: '#15803d', accent_hover: '#166534', surface_bg: '#ffffff', border_color: '#cfe3d5', border_radius: '6px' },
		{ id: 'burgundy-press', group: 'Label & Vinyl', label: 'Burgundy Press', header_bg: '#3b0a18', header_text: '#fff1f2', accent_color: '#9f1239', accent_hover: '#881337', surface_bg: '#ffffff', border_color: '#ebd4da', border_radius: '6px' },

		// Modern High-Contrast (6)
		{ id: 'cobalt-pro', group: 'Modern High-Contrast', label: 'Cobalt Pro', header_bg: '#172554', header_text: '#ffffff', accent_color: '#1d4ed8', accent_hover: '#1e40af', surface_bg: '#ffffff', border_color: '#cbd5e1', border_radius: '6px' },
		{ id: 'electric-violet', group: 'Modern High-Contrast', label: 'Electric Violet', header_bg: '#2e1065', header_text: '#ffffff', accent_color: '#6d28d9', accent_hover: '#5b21b6', surface_bg: '#ffffff', border_color: '#ddd6fe', border_radius: '12px' },
		{ id: 'nordic-navy', group: 'Modern High-Contrast', label: 'Nordic Navy', header_bg: '#1e293b', header_text: '#f1f5f9', accent_color: '#1e40af', accent_hover: '#1e3a8a', surface_bg: '#f8fafc', border_color: '#cbd5e1', border_radius: '6px' },
		{ id: 'synth-magenta', group: 'Modern High-Contrast', label: 'Synth Magenta', header_bg: '#3b0764', header_text: '#fdf4ff', accent_color: '#a21caf', accent_hover: '#86198f', surface_bg: '#ffffff', border_color: '#f0d4f5', border_radius: '12px' },
		{ id: 'steel-sapphire', group: 'Modern High-Contrast', label: 'Steel Sapphire', header_bg: '#1e3a5f', header_text: '#ffffff', accent_color: '#0369a1', accent_hover: '#075985', surface_bg: '#ffffff', border_color: '#cddae8', border_radius: '4px' },
		{ id: 'charcoal-coral', group: 'Modern High-Contrast', label: 'Charcoal Rose', header_bg: '#18181b', header_text: '#fafafa', accent_color: '#be123c', accent_hover: '#9f1239', surface_bg: '#ffffff', border_color: '#e4e4e7', border_radius: '6px' },

		// Clean Light (6)
		{ id: 'clean-light', group: 'Clean Light', label: 'Clean Light', header_bg: '#f8fafc', header_text: '#0f172a', accent_color: '#1d4ed8', accent_hover: '#1e40af', surface_bg: '#ffffff', border_color: '#cbd5e1', border_radius: '12px' },
		{ id: 'paper-ink', group: 'Clean Light', label: 'Paper & Ink', header_bg: '#f5f5f4', header_text: '#1c1917', accent_color: '#292524', accent_hover: '#0c0a09', surface_bg: '#ffffff', border_color: '#d6d3d1', border_radius: '4px' },
		{ id: 'warm-parchment', group: 'Clean Light', label: 'Warm Parchment', header_bg: '#fef9c3', header_text: '#422006', accent_color: '#854d0e', accent_hover: '#713f12', surface_bg: '#fffdf7', border_color: '#e7dcc6', border_radius: '6px' },
		{ id: 'studio-frost', group: 'Clean Light', label: 'Studio Frost', header_bg: '#e0f2fe', header_text: '#0c4a6e', accent_color: '#0369a1', accent_hover: '#075985', surface_bg: '#ffffff', border_color: '#bae6fd', border_radius: '12px' },
		{ id: 'mint-editorial', group: 'Clean Light', label: 'Mint Editorial', header_bg: '#ecfdf5', header_text: '#064e3b', accent_color: '#047857', accent_hover: '#065f46', surface_bg: '#ffffff', border_color: '#a7f3d0', border_radius: '6px' },
		{ id: 'rose-quartz', group: 'Clean Light', label: 'Rose Quartz', header_bg: '#fff1f2', header_text: '#4c0519', accent_color: '#9f1239', accent_hover: '#881337', surface_bg: '#ffffff', border_color: '#fecdd3', border_radius: '12px' },
	];

	function PresetPicker( { value, presets, customPresets, disabled, onSelect, onDeleteCustom } ) {
		const [ open, setOpen ] = useState( false );
		const wrapRef = useRef( null );
		const builtIn = Array.isArray( presets ) && presets.length ? presets : THEME_PRESETS;
		const custom = Array.isArray( customPresets ) ? customPresets : [];
		const all = custom.concat( builtIn );

		useEffect( () => {
			if ( ! open ) return undefined;
			const onDocClick = ( e ) => {
				if ( wrapRef.current && ! wrapRef.current.contains( e.target ) ) {
					setOpen( false );
				}
			};
			document.addEventListener( 'mousedown', onDocClick );
			return () => document.removeEventListener( 'mousedown', onDocClick );
		}, [ open ] );

		const active = all.find( ( p ) => p.id === value ) || null;
		const groups = [];
		const byGroup = {};
		if ( custom.length > 0 ) {
			groups.push( 'My Saved Presets' );
			byGroup[ 'My Saved Presets' ] = custom;
		}
		builtIn.forEach( ( p ) => {
			const g = p.group || 'Presets';
			if ( ! byGroup[ g ] ) {
				groups.push( g );
				byGroup[ g ] = [];
			}
			byGroup[ g ].push( p );
		} );

		const renderSwatches = ( p ) => el(
			'span',
			{ className: 'mds-ui-swatches', 'aria-hidden': 'true' },
			el( 'span', { className: 'mds-ui-swatch', style: { background: p.header_bg || '#1d2327' } } ),
			el( 'span', { className: 'mds-ui-swatch', style: { background: p.accent_color || '#2271b1' } } ),
			el( 'span', { className: 'mds-ui-swatch', style: { background: p.surface_bg || '#ffffff' } } )
		);

		return el(
			'div',
			{ className: 'mds-ui-preset-picker', ref: wrapRef },
			el(
				'button',
				{
					type: 'button',
					className: 'mds-ui-preset-trigger',
					disabled: Boolean( disabled ),
					'aria-expanded': open ? 'true' : 'false',
					onClick: () => setOpen( ( o ) => ! o ),
				},
				el(
					'span',
					{ style: { display: 'inline-flex', alignItems: 'center', gap: '8px' } },
					active && renderSwatches( active ),
					el( 'span', null, active ? active.label : __( 'Choose a WCAG Theme Preset (25+)…', 'mds-admin-ui' ) )
				),
				el( 'span', { 'aria-hidden': 'true' }, open ? '▴' : '▾' )
			),
			open && el(
				'div',
				{ className: 'mds-ui-preset-menu', role: 'listbox' },
				groups.map( ( grp ) => el(
					Fragment,
					{ key: grp },
					el( 'div', { className: 'mds-ui-preset-group' }, grp ),
					byGroup[ grp ].map( ( p ) => {
						const r = contrastRatio( p.header_bg, p.header_text );
						const grade = r >= 7.0 ? 'AAA' : r >= 4.5 ? 'AA' : 'LOW';
						const isCustom = grp === 'My Saved Presets';
						return el(
							'div',
							{
								key: p.id,
								role: 'option',
								'aria-selected': value === p.id ? 'true' : 'false',
								className: 'mds-ui-preset-row' + ( value === p.id ? ' is-selected' : '' ),
								onClick: () => {
									if ( onSelect ) onSelect( p );
									setOpen( false );
								},
							},
							el(
								'span',
								{ style: { display: 'inline-flex', alignItems: 'center', gap: '8px' } },
								renderSwatches( p ),
								el( 'span', null, p.label )
							),
							el(
								'span',
								{ style: { display: 'inline-flex', alignItems: 'center', gap: '6px' } },
								el( 'span', { className: 'mds-ui-badge', style: { fontSize: '9.5px', padding: '1px 5px', background: grade === 'LOW' ? '#fcf0f1' : '#edfaef', color: grade === 'LOW' ? '#8a2424' : '#005c12' } }, grade ),
								isCustom && onDeleteCustom && el(
									'button',
									{
										type: 'button',
										className: 'mds-ui-preset-del',
										title: __( 'Delete preset', 'mds-admin-ui' ),
										onClick: ( e ) => {
											e.stopPropagation();
											onDeleteCustom( p.id );
										},
									},
									'×'
								)
							)
						);
					} )
				) )
			)
		);
	}

	function TierBadge( { tier, unlocked, alwaysShow, label } ) {
		if ( window.MdsTierBadge ) {
			return el( window.MdsTierBadge, {
				tier,
				unlocked,
				alwaysShow,
				label,
				classPrefix: 'mds-ui-badge',
			} );
		}
		if ( ! alwaysShow && ( unlocked || ! tier || 'free' === tier ) ) {
			return null;
		}
		return el(
			'span',
			{ className: 'mds-ui-badge mds-ui-badge--' + String( tier || 'free' ).toLowerCase() },
			label || String( tier || 'FREE' ).toUpperCase()
		);
	}

	function InfoBox( { title, text, children, style } ) {
		return el(
			'div',
			{ className: 'mds-ui-info-box', style: style || undefined },
			title && el( 'strong', null, title + ' ' ),
			text || children
		);
	}

	function ImpactBox( { title, text, children, style } ) {
		return el(
			'div',
			{ className: 'mds-ui-impact-box', role: 'note', style: style || undefined },
			el(
				'span',
				{ className: 'mds-ui-impact-icon', 'aria-hidden': 'true' },
				el(
					'svg',
					{ viewBox: '0 0 384 512', width: 16, height: 16, fill: 'currentColor' },
					el( 'path', { d: 'M272 384c9.6-31.9 29.5-59.1 49.2-86.2c5.2-7.1 10.4-14.2 15.4-21.4c19.8-28.5 31.4-63 31.4-100.3C368 78.8 289.2 0 192 0S16 78.8 16 176c0 37.3 11.6 71.9 31.4 100.3c5 7.2 10.2 14.3 15.4 21.4c19.8 27.1 39.7 54.4 49.2 86.2H272zM192 512c44.2 0 80-35.8 80-80V416H112v16c0 44.2 35.8 80 80 80zM112 176c0 8.8-7.2 16-16 16s-16-7.2-16-16c0-61.9 50.1-112 112-112c8.8 0 16 7.2 16 16s-7.2 16-16 16c-44.2 0-80 35.8-80 80z' } )
				)
			),
			el( 'div', null, title && el( 'strong', null, title + ' ' ), text || children )
		);
	}

	function FieldLabel( textOrProps, tipArg ) {
		let text = textOrProps;
		let tip = tipArg;
		if ( textOrProps && 'object' === typeof textOrProps && ! wp.element.isValidElement( textOrProps ) ) {
			text = textOrProps.label || textOrProps.text || '';
			tip = textOrProps.tooltip || textOrProps.tip || '';
		}
		if ( ! tip ) {
			return el( 'span', { className: 'mds-ui-label-tip' }, text );
		}
		return el(
			'span',
			{ className: 'mds-ui-label-tip' },
			el( 'span', null, text ),
			el(
				'span',
				{ className: 'mds-ui-tip-wrap' },
				el(
					'button',
					{
						type: 'button',
						className: 'mds-ui-tip-btn',
						'aria-label': text + ': ' + tip,
						onClick: ( e ) => e.preventDefault(),
					},
					'?'
				),
				el( 'span', { className: 'mds-ui-tip-pop', role: 'tooltip' }, tip )
			)
		);
	}

	function SubTabs( { tabs, activeTab, onChange } ) {
		return el(
			'div',
			{ className: 'mds-ui-subtabs', role: 'tablist' },
			( tabs || [] ).map( ( t ) => el(
				'button',
				{
					key: t.id,
					type: 'button',
					role: 'tab',
					'aria-selected': activeTab === t.id ? 'true' : 'false',
					className: 'mds-ui-subtab' + ( activeTab === t.id ? ' is-active' : '' ),
					onClick: () => onChange && onChange( t.id ),
				},
				t.label
			) )
		);
	}

	function SaveBar( { label, saving, disabled, status, onSave } ) {
		const Btn = Button || 'button';
		const btnProps = Button
			? { variant: 'primary', isBusy: Boolean( saving ), disabled: Boolean( saving || disabled ), onClick: onSave }
			: { type: 'button', className: 'button button-primary', disabled: Boolean( saving || disabled ), onClick: onSave };

		return el(
			'div',
			{ className: 'mds-ui-save-row' },
			el( Btn, btnProps, label || __( 'Save Settings', 'mds-admin-ui' ) ),
			status && status.text && el(
				'span',
				{ className: status.ok ? 'mds-ui-save-ok' : 'mds-ui-save-err', role: 'status' },
				( status.ok ? '✓ ' : '✕ ' ) + status.text
			)
		);
	}

	function KpiGrid( { items } ) {
		return el(
			'div',
			{ className: 'mds-ui-kpi-grid' },
			( items || [] ).map( ( k, idx ) => el(
				'div',
				{ key: k.id || idx, className: 'mds-ui-kpi' },
				el( 'span', { className: 'mds-ui-kpi-label' }, k.label ),
				el( 'strong', { className: 'mds-ui-kpi-value' }, k.value ),
				k.sub && el( 'span', { className: 'mds-ui-kpi-sub' }, k.sub )
			) )
		);
	}

	function LockedBanner( { tier, label, message, ctaLabel, onCta } ) {
		return el(
			'div',
			{ className: 'mds-ui-locked-banner' },
			el(
				'span',
				null,
				tier && el( TierBadge, { tier, alwaysShow: true } ),
				tier && ' ',
				el( 'strong', null, label ),
				' — ',
				message || __( 'Additional extension required to enable this feature.', 'mds-admin-ui' )
			),
			onCta && el(
				'button',
				{ type: 'button', className: 'button button-small button-primary', onClick: onCta },
				ctaLabel || __( 'Configure', 'mds-admin-ui' )
			)
		);
	}

	function PageShell( { title, subtitle, version, env, iconSvg, iconUrl, meta, tabs, activeTab, onTabChange, footerLeft, footerRight, style, children } ) {
		const brand = window.mdsAdminBrand || {};
		const resolvedLogo = ( brand.is_whitelabel && brand.logo_url ) ? brand.logo_url : iconUrl;
		const resolvedFooter = footerLeft
			|| ( brand.is_whitelabel && brand.footer_text
				? brand.footer_text
				: '\u00A9 2026 Musty Dungeon Studios, a wholly owned subsidiary of Walton International Business Group LLC. All rights reserved.' );
		const resolvedFooterRight = footerRight || ( version ? ( title + ' v' + version ) : null );
		const normEnv = env ? String( env ).toLowerCase() : '';
		const envLabel = 'dev' === normEnv ? 'DEV' : ( 'sqa' === normEnv || 'staging' === normEnv ? 'SQA' : ( normEnv ? 'PRODUCTION' : '' ) );
		const envClass = 'dev' === normEnv ? 'is-dev' : ( 'sqa' === normEnv || 'staging' === normEnv ? 'is-sqa' : 'is-prod' );

		return el(
			'div',
			{ className: 'mds-ui-wrap', style: style || undefined },
			el(
				'header',
				{ className: 'mds-ui-header' },
				el(
					'div',
					{ className: 'mds-ui-header-brand' },
					( brand.is_whitelabel && brand.logo_url )
						? el( 'span', { className: 'mds-ui-brand-icon', 'aria-hidden': 'true' }, el( 'img', { src: brand.logo_url, alt: '' } ) )
						: ( iconSvg
							? el( 'span', { className: 'mds-ui-brand-icon', 'aria-hidden': 'true', dangerouslySetInnerHTML: { __html: iconSvg } } )
							: ( resolvedLogo && el( 'span', { className: 'mds-ui-brand-icon', 'aria-hidden': 'true' }, el( 'img', { src: resolvedLogo, alt: '' } ) ) ) ),
					el(
						'div',
						null,
						el(
							'div',
							{ style: { display: 'flex', alignItems: 'center', gap: '8px', flexWrap: 'wrap' } },
							el( 'h1', { className: 'mds-ui-header-title' }, title ),
							version && el( 'span', { className: 'mds-ui-header-pill is-ver' }, 'v' + version )
						),
						subtitle && el( 'p', { className: 'mds-ui-header-sub' }, subtitle )
					)
				),
				el(
					'div',
					{ className: 'mds-ui-header-meta' },
					envLabel && el( 'span', { className: 'mds-ui-header-pill ' + envClass }, envLabel ),
					meta
				)
			),
			Array.isArray( tabs ) && tabs.length > 0 && el(
				'nav',
				{ className: 'mds-ui-tabs', role: 'tablist' },
				tabs.map( ( t ) => el(
					'button',
					{
						key: t.id,
						type: 'button',
						role: 'tab',
						'aria-selected': activeTab === t.id ? 'true' : 'false',
						className: 'mds-ui-tab' + ( activeTab === t.id ? ' is-active' : '' ),
						onClick: () => onTabChange && onTabChange( t.id ),
					},
					el( 'span', null, t.label ),
					t.tier && el( TierBadge, { tier: t.tier, unlocked: t.unlocked } )
				) )
			),
			children,
			el(
				'footer',
				{ className: 'mds-ui-footer' },
				el( 'span', null, resolvedFooter ),
				resolvedFooterRight && el( 'span', null, resolvedFooterRight )
			)
		);
	}

	/**
	 * Grouped Left Navigation Rail (`NavRail`) for multi-domain SPAs (e.g. MDS Backstage).
	 *
	 * @param {Object} props
	 * @param {Array<{group: string, items: Array<{id: string, label: string, icon?: string, tier?: string, unlocked?: boolean}>}>} props.groups
	 * @param {string} props.activeId
	 * @param {Function} props.onSelect
	 * @param {Object} props.children Active panel content.
	 */
	function NavRail( { groups, activeId, onSelect, children } ) {
		return el(
			'div',
			{ className: 'mds-ui-rail-layout' },
			el(
				'aside',
				{ className: 'mds-ui-rail', role: 'tablist', 'aria-orientation': 'vertical' },
				( groups || [] ).map( ( g ) => el(
					'div',
					{ key: g.group, className: 'mds-ui-rail-group' },
					el( 'div', { className: 'mds-ui-rail-group-label' }, g.group ),
					( g.items || [] ).map( ( item ) => el(
						'button',
						{
							key: item.id,
							type: 'button',
							role: 'tab',
							'aria-selected': activeId === item.id ? 'true' : 'false',
							className: 'mds-ui-rail-item' + ( activeId === item.id ? ' is-active' : '' ),
							onClick: () => onSelect && onSelect( item.id ),
						},
						item.icon && el( 'span', { className: 'dashicons ' + item.icon, 'aria-hidden': 'true' } ),
						el( 'span', { className: 'mds-ui-rail-label' }, item.label ),
						item.tier && el( TierBadge, { tier: item.tier, unlocked: item.unlocked } )
					) )
				) )
			),
			el( 'div', { className: 'mds-ui-rail-canvas', role: 'tabpanel' }, children )
		);
	}

	/**
	 * Shared cross-plugin registry for the unified `Backstage Studio` 92vw CPT App-Modal.
	 * Each active MDS plugin calls `window.MdsStudioRegistry.registerSection({...})`.
	 */
	const studioListeners = new Set();
	const studioSections  = [];
	window.MdsStudioRegistry = window.MdsStudioRegistry || {
		registerSection( section ) {
			if ( ! section || ! section.id ) {
				return;
			}
			const idx = studioSections.findIndex( ( s ) => s.id === section.id );
			if ( idx >= 0 ) {
				studioSections[ idx ] = section;
			} else {
				studioSections.push( section );
			}
			studioSections.sort( ( a, b ) => ( a.order || 50 ) - ( b.order || 50 ) );
			studioListeners.forEach( ( fn ) => fn( studioSections.slice() ) );
		},
		getSections( postType ) {
			return studioSections.filter( ( s ) => ! postType || ! Array.isArray( s.postTypes ) || s.postTypes.includes( postType ) );
		},
		subscribe( fn ) {
			studioListeners.add( fn );
			return () => studioListeners.delete( fn );
		},
	};

	/**
	 * Unified 92vw x 86vh `Backstage Studio` App-Style Modal host for Release & Artist CPT edit screens.
	 */
	function StudioModal( { isOpen, onClose, postId, postType, postTitle, upc, tierLabel, iconSvg, initialSection } ) {
		const [ sections, setSections ] = useState( () => window.MdsStudioRegistry.getSections( postType ) );
		const [ activeId, setActiveId ] = useState( initialSection || ( sections[ 0 ] ? sections[ 0 ].id : '' ) );

		useEffect( () => window.MdsStudioRegistry.subscribe( () => {
			const next = window.MdsStudioRegistry.getSections( postType );
			setSections( next );
			setActiveId( ( prev ) => prev || ( next[ 0 ] ? next[ 0 ].id : '' ) );
		} ), [ postType ] );

		useEffect( () => {
			if ( ! isOpen ) {
				return;
			}
			const onKey = ( e ) => {
				if ( 'Escape' === e.key && onClose ) {
					onClose();
				}
			};
			window.addEventListener( 'keydown', onKey );
			return () => window.removeEventListener( 'keydown', onKey );
		}, [ isOpen, onClose ] );

		if ( ! isOpen ) {
			return null;
		}

		const groupedMap = new Map();
		sections.forEach( ( s ) => {
			const g = s.group || 'STUDIO';
			if ( ! groupedMap.has( g ) ) {
				groupedMap.set( g, [] );
			}
			groupedMap.get( g ).push( s );
		} );
		const groups = Array.from( groupedMap.entries() ).map( ( [ group, items ] ) => ( { group, items } ) );
		const activeSection = sections.find( ( s ) => s.id === activeId ) || sections[ 0 ] || null;

		const decodeTitle = ( raw ) => {
			const txt = document.createElement( 'textarea' );
			txt.innerHTML = String( raw || '' );
			return txt.value;
		};

		return el(
			'div',
			{
				className: 'mds-ui-studio-backdrop',
				role: 'dialog',
				'aria-modal': 'true',
				'aria-label': 'Backstage Studio',
				onClick: ( e ) => {
					if ( e.target === e.currentTarget && onClose ) {
						onClose();
					}
				},
			},
			el(
				'div',
				{ className: 'mds-ui-studio-modal' },
				el(
					'header',
					{ className: 'mds-ui-studio-topbar' },
					el(
						'div',
						{ className: 'mds-ui-studio-title-wrap' },
						iconSvg && el( 'span', { className: 'mds-ui-studio-icon', 'aria-hidden': 'true', dangerouslySetInnerHTML: { __html: iconSvg } } ),
						el( 'strong', { className: 'mds-ui-studio-title' }, 'Backstage Studio' ),
						postTitle && el( 'span', { className: 'mds-ui-studio-post-title' }, decodeTitle( postTitle ) ),
						upc && el( 'span', { className: 'mds-ui-studio-chip' }, 'UPC: ' + upc )
					),
					el(
						'div',
						{ className: 'mds-ui-studio-actions' },
						tierLabel && el( 'span', { className: 'mds-ui-studio-tier' }, tierLabel ),
						el( 'button', { type: 'button', className: 'mds-ui-studio-close', onClick: onClose, 'aria-label': 'Close Backstage Studio' }, '\u00D7' )
					)
				),
				el(
					'div',
					{ className: 'mds-ui-studio-body' },
					el(
						NavRail,
						{ groups, activeId: activeSection ? activeSection.id : '', onSelect: setActiveId },
						activeSection && typeof activeSection.render === 'function'
							? activeSection.render( { postId, postType, postTitle: decodeTitle( postTitle ), upc, onClose } )
							: el( 'div', { className: 'mds-ui-card' }, 'No studio sections registered for this post type.' )
					)
				)
			)
		);
	}

	function DetectedPluginsTable( { title, description, plugins } ) {
		const list = Array.isArray( plugins ) ? plugins : [];
		return el(
			'div',
			{ className: 'mds-ui-card' },
			el( InfoBox, {
				title: title || 'Detected Ecosystem & Companion Plugins',
				text: description || 'Live inventory of all detected MDS Core and AddOn plugins installed on this WordPress environment along with their active status and SemVer versions.',
			} ),
			el(
				'table',
				{ className: 'widefat striped' },
				el(
					'thead',
					null,
					el(
						'tr',
						null,
						el( 'th', null, 'Plugin' ),
						el( 'th', null, 'Slug' ),
						el( 'th', null, 'Role' ),
						el( 'th', null, 'Version' ),
						el( 'th', null, 'Status' )
					)
				),
				el(
					'tbody',
					null,
					list.length === 0
						? el( 'tr', null, el( 'td', { colSpan: 5 }, 'No companion plugins detected yet.' ) )
						: list.map( ( p ) => el(
							'tr',
							{ key: p.slug },
							el( 'td', null, el( 'strong', null, p.name || p.slug ) ),
							el( 'td', null, el( 'code', null, p.slug ) ),
							el( 'td', null, p.role || 'AddOn' ),
							el( 'td', null, el( 'code', null, 'v' + ( p.version || '0.0.0' ) ) ),
							el(
								'td',
								null,
								el(
									'span',
									{
										style: {
											display: 'inline-block',
											padding: '2px 8px',
											borderRadius: '999px',
											fontSize: '11.5px',
											fontWeight: 700,
											background: p.active ? '#edfaef' : '#f0f0f1',
											color: p.active ? '#005c12' : '#50575e',
											border: '1px solid ' + ( p.active ? '#b8e6bf' : '#c3c4c7' ),
										},
									},
									p.active ? 'Active' : 'Inactive'
								)
							)
						) )
				)
			),
			el( ImpactBox, {
				text: 'Keeping all Core and companion plugins aligned on compatible SemVer releases prevents API mismatches and ensures seamless AddOn Dashboard, Settings, and Multisite integration.',
			} )
		);
	}

	/**
	 * Unified Cross-Plugin Extension Registry (`window.MdsExtensionRegistry`) for all 3 Core plugins
	 * (`release-manager`, `backstage`, `cloud-gateway`).
	 *
	 * Canonical methods:
	 * - `registerDashboardWidget( core, { id, title, icon, order, render } )`
	 * - `registerSettingsTab( core, { id, label, order, render } )`
	 * - `registerCptModal( core, { id, label, icon, order, postTypes, render } )`
	 */
	const extStore = { dashboard: {}, settings: {}, cpt: {} };
	const extListeners = new Set();
	function notifyExt() {
		extListeners.forEach( ( fn ) => fn() );
	}
	function upsertExt( bucket, core, item ) {
		if ( ! core || ! item || ! item.id ) {
			return;
		}
		if ( ! extStore[ bucket ][ core ] ) {
			extStore[ bucket ][ core ] = [];
		}
		const list = extStore[ bucket ][ core ];
		const idx = list.findIndex( ( x ) => x.id === item.id );
		if ( idx >= 0 ) {
			list[ idx ] = item;
		} else {
			list.push( item );
		}
		list.sort( ( a, b ) => ( a.order || 50 ) - ( b.order || 50 ) );
		notifyExt();
	}
	function readExt( bucket, core ) {
		return ( extStore[ bucket ][ core ] || [] ).slice();
	}

	window.MdsExtensionRegistry = window.MdsExtensionRegistry || {
		registerDashboardWidget: ( core, widget ) => upsertExt( 'dashboard', core, widget ),
		getDashboardWidgets: ( core ) => readExt( 'dashboard', core ),
		registerSettingsTab: ( core, tab ) => upsertExt( 'settings', core, tab ),
		getSettingsTabs: ( core ) => readExt( 'settings', core ),
		registerCptModal: ( core, modal ) => upsertExt( 'cpt', core, modal ),
		getCptModals: ( core, postType ) => readExt( 'cpt', core ).filter( ( m ) => ! postType || ! Array.isArray( m.postTypes ) || m.postTypes.includes( postType ) ),
		subscribe( fn ) {
			extListeners.add( fn );
			return () => extListeners.delete( fn );
		},
	};

	window.MdsAdminUi = {
		version: '2.1.0',
		PageShell,
		SubTabs,
		NavRail,
		StudioModal,
		DetectedPluginsTable,
		ExtensionRegistry: window.MdsExtensionRegistry,
		InfoBox,
		ImpactBox,
		FieldLabel,
		SaveBar,
		KpiGrid,
		TierBadge,
		LockedBanner,
		contrastRatio,
		ContrastBadge,
		THEME_PRESETS,
		PresetPicker,
	};
} )( window.wp );
