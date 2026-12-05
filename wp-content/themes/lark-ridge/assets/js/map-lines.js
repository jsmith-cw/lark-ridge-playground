/**
 * "Map lines" for the Group block.
 *
 * Adds a labeled dropdown to a Group's settings sidebar, under Background
 * shapes: None or Section-line route. Picking one adds a has-map-{name}
 * class, and assets/css/theme.css draws a faint grid of section-line roads
 * behind the group, with one route that starts behind the block above it.
 * Editors never type the class; the dropdown sets and removes it.
 *
 * The choice is stored in the block's className, so the saved markup is
 * plain core Group markup and still renders if this script is gone.
 */
( function ( wp ) {
	const { addFilter } = wp.hooks;
	const { createHigherOrderComponent } = wp.compose;
	const { InspectorControls } = wp.blockEditor;
	const { PanelBody, SelectControl } = wp.components;
	const { createElement: el, Fragment } = wp.element;
	const { __ } = wp.i18n;

	const PREFIX = 'has-map-';
	const OPTIONS = [
		{ value: '', label: __( 'None', 'lark-ridge' ) },
		{ value: 'section-route', label: __( 'Section-line route', 'lark-ridge' ) },
	];

	function current( className ) {
		const match = ( className || '' ).match( /(?:^|\s)has-map-([a-z-]+)/ );
		return match ? match[ 1 ] : '';
	}

	function withMap( className, map ) {
		const kept = ( className || '' )
			.split( /\s+/ )
			.filter( ( name ) => name && ! name.startsWith( PREFIX ) );
		if ( map ) {
			kept.push( PREFIX + map );
		}
		return kept.length ? kept.join( ' ' ) : undefined;
	}

	const withMapLines = createHigherOrderComponent(
		( BlockEdit ) => ( props ) => {
			if ( props.name !== 'core/group' ) {
				return el( BlockEdit, props );
			}
			const { attributes, setAttributes } = props;

			return el(
				Fragment,
				null,
				el( BlockEdit, props ),
				el(
					InspectorControls,
					null,
					el(
						PanelBody,
						{
							title: __( 'Map lines', 'lark-ridge' ),
							initialOpen: !! current( attributes.className ),
						},
						el( SelectControl, {
							__nextHasNoMarginBottom: true,
							__next40pxDefaultSize: true,
							label: __( 'Lines', 'lark-ridge' ),
							value: current( attributes.className ),
							options: OPTIONS,
							help: __(
								'A faint grid of country roads behind this section, with one route in color that starts behind the block above it and leads into this one. It looks best on a section with a plain background, right under a filled tile or band.',
								'lark-ridge'
							),
							onChange: ( map ) =>
								setAttributes( {
									className: withMap( attributes.className, map ),
								} ),
						} )
					)
				)
			);
		},
		'withMapLines'
	);

	addFilter( 'editor.BlockEdit', 'lark-ridge/map-lines', withMapLines );
} )( window.wp );
