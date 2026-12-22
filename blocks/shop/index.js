/* Gyftup Shop block for the block editor. Plain script, no build step, using only WordPress's own editor packages. */
( function ( blocks, blockEditor, components, element, i18n ) {
	'use strict';

	var el = element.createElement;
	var __ = i18n.__;
	var useBlockProps = blockEditor.useBlockProps;
	var InspectorControls = blockEditor.InspectorControls;
	var PanelColorSettings = blockEditor.PanelColorSettings;
	var PanelBody = components.PanelBody;
	var SelectControl = components.SelectControl;
	var ToggleControl = components.ToggleControl;
	var TextControl = components.TextControl;
	var RangeControl = components.RangeControl;
	var Placeholder = components.Placeholder;
	var Button = components.Button;
	var data = window.gyftupShop || {};

	var COLOURS = [ 'main', 'button', 'text', 'heading', 'card' ];

	/* The site-wide look, with this block's own choices on top. */
	function lookFor( a ) {
		var site = data.look || {};
		var out = {};
		COLOURS.concat( [ 'mode', 'radius', 'font' ] ).forEach( function ( k ) {
			out[ k ] = a[ k ] || site[ k ] || '';
		} );
		out.width = a.width >= 320 ? a.width : ( parseInt( site.width, 10 ) || 0 );
		return out;
	}

	/* Load Gyftup's loader into the editor's own page (the editor canvas can be a frame of its own), then show the shop. */
	function useLoader( ref, signature ) {
		element.useEffect( function () {
			var node = ref.current;
			if ( ! node || ! data.loader ) {
				return;
			}
			var doc = node.ownerDocument;
			var win = doc.defaultView;
			if ( win.__gyftupShopLoader ) {
				win.__gyftupShopLoader.scan();
				return;
			}
			if ( doc.querySelector( 'script[data-gyftup-loader]' ) ) {
				return;
			}
			var s = doc.createElement( 'script' );
			s.src = data.loader;
			s.async = true;
			s.setAttribute( 'data-gyftup-loader', '1' );
			doc.head.appendChild( s );
		}, [ signature ] );
	}

	function Preview( props ) {
		var a = props.attributes;
		var look = lookFor( a );
		var ref = element.useRef( null );
		var attrs = { 'data-gyftup-shop': data.key, className: 'gyftup-shop__frame' };
		if ( a.item > 0 ) {
			attrs[ 'data-gyftup-item' ] = String( a.item );
			if ( a.style === 'button' ) {
				attrs[ 'data-gyftup-style' ] = 'button';
			}
		}
		[ 'main', 'button', 'text', 'heading', 'card', 'radius', 'mode', 'font' ].forEach( function ( k ) {
			if ( look[ k ] ) {
				attrs[ 'data-gyftup-' + k ] = look[ k ];
			}
		} );
		var signature = JSON.stringify( attrs );
		useLoader( ref, signature );
		return el(
			'div',
			{ ref: ref, className: 'gyftup-shop gyftup-shop--editor', style: look.width ? { maxWidth: look.width + 'px' } : undefined },
			el( 'div', Object.assign( { key: signature }, attrs ), el( 'span', { className: 'gyftup-shop__link' }, __( 'Loading your shop', 'gyftup-shop' ) ) )
		);
	}

	function Edit( props ) {
		var a = props.attributes;
		var set = props.setAttributes;
		var blockProps = useBlockProps();

		if ( ! data.connected ) {
			return el(
				'div',
				blockProps,
				el(
					Placeholder,
					{ icon: 'cart', label: __( 'Gyftup Shop', 'gyftup-shop' ), instructions: __( 'Connect your Gyftup shop first. It takes one click.', 'gyftup-shop' ) },
					el( Button, { variant: 'primary', href: data.settings, target: '_blank' }, __( 'Connect Gyftup', 'gyftup-shop' ) )
				)
			);
		}

		var items = [ { label: __( 'The whole shop', 'gyftup-shop' ), value: '0' } ].concat(
			( data.items || [] ).map( function ( it ) {
				return { label: it.name, value: String( it.id ) };
			} )
		);

		var colourSettings = [
			{ key: 'main', label: __( 'Main colour', 'gyftup-shop' ) },
			{ key: 'button', label: __( 'Buttons', 'gyftup-shop' ) },
			{ key: 'text', label: __( 'Text', 'gyftup-shop' ) },
			{ key: 'heading', label: __( 'Headings', 'gyftup-shop' ) },
			{ key: 'card', label: __( 'Product cards', 'gyftup-shop' ) }
		].map( function ( c ) {
			return {
				label: c.label,
				value: a[ c.key ] || undefined,
				onChange: function ( v ) {
					var o = {};
					o[ c.key ] = v && /^#[0-9a-fA-F]{6}$/.test( v ) ? v.toLowerCase() : '';
					set( o );
				},
				enableAlpha: false
			};
		} );

		return el(
			element.Fragment,
			null,
			el(
				InspectorControls,
				null,
				el(
					PanelBody,
					{ title: __( 'What to show', 'gyftup-shop' ), initialOpen: true },
					el( SelectControl, {
						label: __( 'Show', 'gyftup-shop' ),
						value: String( a.item || 0 ),
						options: items,
						onChange: function ( v ) { set( { item: parseInt( v, 10 ) || 0 } ); },
						__nextHasNoMarginBottom: true
					} ),
					a.item > 0 ? el( SelectControl, {
						label: __( 'As', 'gyftup-shop' ),
						value: a.style || '',
						options: [
							{ label: __( 'A product card', 'gyftup-shop' ), value: '' },
							{ label: __( 'A Buy button', 'gyftup-shop' ), value: 'button' }
						],
						onChange: function ( v ) { set( { style: v } ); },
						__nextHasNoMarginBottom: true
					} ) : null
				),
				el(
					PanelBody,
					{ title: __( 'Look', 'gyftup-shop' ), initialOpen: false },
					el( SelectControl, {
						label: __( 'Match my theme', 'gyftup-shop' ),
						value: a.match,
						options: [
							{ label: __( 'As in Gyftup Shop settings', 'gyftup-shop' ), value: '' },
							{ label: __( 'Yes', 'gyftup-shop' ), value: '1' },
							{ label: __( 'No', 'gyftup-shop' ), value: '0' }
						],
						onChange: function ( v ) { set( { match: v } ); },
						__nextHasNoMarginBottom: true
					} ),
					el( SelectControl, {
						label: __( 'Light or dark', 'gyftup-shop' ),
						value: a.mode,
						options: [
							{ label: __( 'As in Gyftup Shop settings', 'gyftup-shop' ), value: '' },
							{ label: __( 'Light', 'gyftup-shop' ), value: 'light' },
							{ label: __( 'Dark', 'gyftup-shop' ), value: 'dark' }
						],
						onChange: function ( v ) { set( { mode: v } ); },
						__nextHasNoMarginBottom: true
					} ),
					el( SelectControl, {
						label: __( 'Corners', 'gyftup-shop' ),
						value: a.radius,
						options: [
							{ label: __( 'As in Gyftup Shop settings', 'gyftup-shop' ), value: '' },
							{ label: __( 'Square', 'gyftup-shop' ), value: '0' },
							{ label: __( 'Slightly rounded', 'gyftup-shop' ), value: '8' },
							{ label: __( 'Rounded', 'gyftup-shop' ), value: '16' },
							{ label: __( 'Very rounded', 'gyftup-shop' ), value: '24' }
						],
						onChange: function ( v ) { set( { radius: v } ); },
						__nextHasNoMarginBottom: true
					} ),
					el( TextControl, {
						label: __( 'Font name', 'gyftup-shop' ),
						help: __( 'Leave empty to use your theme or settings font.', 'gyftup-shop' ),
						value: a.font,
						onChange: function ( v ) { set( { font: v.replace( /[^A-Za-z0-9 \-]/g, '' ).slice( 0, 40 ) } ); },
						__nextHasNoMarginBottom: true
					} ),
					el( RangeControl, {
						label: __( 'Widest it gets, in pixels (0 fills the space)', 'gyftup-shop' ),
						value: a.width,
						min: 0,
						max: 2400,
						step: 20,
						onChange: function ( v ) { set( { width: v && v >= 320 ? v : 0 } ); },
						__nextHasNoMarginBottom: true
					} )
				),
				el( PanelColorSettings, { title: __( 'Colours', 'gyftup-shop' ), initialOpen: false, colorSettings: colourSettings } )
			),
			el( 'div', blockProps, el( Preview, { attributes: a } ) )
		);
	}

	blocks.registerBlockType( 'gyftup/shop', {
		edit: Edit,
		save: function () {
			return null;
		}
	} );
}( window.wp.blocks, window.wp.blockEditor, window.wp.components, window.wp.element, window.wp.i18n ) );
