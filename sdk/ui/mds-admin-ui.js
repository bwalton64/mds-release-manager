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

	const { createElement: el, Fragment } = wp.element;
	const { Button } = wp.components || {};
	const { __ } = wp.i18n || { __: ( s ) => s };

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

	function InfoBox( { title, children, style } ) {
		return el(
			'div',
			{ className: 'mds-ui-info-box', style: style || undefined },
			title && el( 'strong', null, title + ' ' ),
			children
		);
	}

	function ImpactBox( { title, children, style } ) {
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
			el( 'div', null, title && el( 'strong', null, title + ' ' ), children )
		);
	}

	function FieldLabel( text, tip ) {
		if ( ! tip ) {
			return text;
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

	function LockedBanner( { tier, label, ctaLabel, onCta } ) {
		return el(
			'div',
			{ className: 'mds-ui-locked-banner' },
			el(
				'span',
				null,
				el( TierBadge, { tier, alwaysShow: true } ),
				' ',
				el( 'strong', null, label ),
				' — ',
				__( 'Requires an active ', 'mds-admin-ui' ) + String( tier || 'PRO' ).toUpperCase() + __( ' license.', 'mds-admin-ui' )
			),
			onCta && el(
				'button',
				{ type: 'button', className: 'button button-small button-primary', onClick: onCta },
				ctaLabel || __( 'Activate License', 'mds-admin-ui' )
			)
		);
	}

	function PageShell( { title, subtitle, iconSvg, iconUrl, meta, tabs, activeTab, onTabChange, footerLeft, footerRight, style, children } ) {
		const brand = window.mdsAdminBrand || {};
		const resolvedLogo = ( brand.is_whitelabel && brand.logo_url ) ? brand.logo_url : iconUrl;
		const resolvedFooter = footerLeft
			|| ( brand.is_whitelabel && brand.footer_text
				? brand.footer_text
				: '\u00A9 2026 Musty Dungeon Studios, a wholly owned subsidiary of Walton International Business Group LLC. All rights reserved.' );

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
						el( 'h1', { className: 'mds-ui-header-title' }, title ),
						subtitle && el( 'p', { className: 'mds-ui-header-sub' }, subtitle )
					)
				),
				meta && el( 'div', { className: 'mds-ui-header-meta' }, meta )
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
				footerRight && el( 'span', null, footerRight )
			)
		);
	}

	window.MdsAdminUi = {
		version: '1.1.0',
		PageShell,
		SubTabs,
		InfoBox,
		ImpactBox,
		FieldLabel,
		SaveBar,
		KpiGrid,
		TierBadge,
		LockedBanner,
	};
} )( window.wp );
