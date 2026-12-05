/**
 * "Background shapes" for the Group block.
 *
 * Adds a labeled dropdown to a Group's settings sidebar: None, Fields,
 * Rooflines or Main Street. Picking one adds a has-shapes-{name} class, and
 * assets/css/theme.css draws the layered shapes in the group's top right
 * corner, in the colors of its tile or band style and of the active look.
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

	const PREFIX = 'has-shapes-';
	const OPTIONS = [
		{ value: '', label: __( 'None', 'lark-ridge' ) },
		{ value: 'fields', label: __( 'Fields', 'lark-ridge' ) },
		{ value: 'rooflines', label: __( 'Rooflines', 'lark-ridge' ) },
		{ value: 'main-street', label: __( 'Main Street', 'lark-ridge' ) },
	];

	function current( className ) {
		const match = ( className || '' ).match( /(?:^|\s)has-shapes-([a-z-]+)/ );
		return match ? match[ 1 ] : '';
	}

	function withShape( className, shape ) {
		const kept = ( className || '' )
			.split( /\s+/ )
			.filter( ( name ) => name && ! name.startsWith( PREFIX ) );
		if ( shape ) {
			kept.push( PREFIX + shape );
		}
		return kept.length ? kept.join( ' ' ) : undefined;
	}

	const withBackgroundShapes = createHigherOrderComponent(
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
							title: __( 'Background shapes', 'lark-ridge' ),
							initialOpen: !! current( attributes.className ),
						},
						el( SelectControl, {
							__nextHasNoMarginBottom: true,
							__next40pxDefaultSize: true,
							label: __( 'Shapes', 'lark-ridge' ),
							value: current( attributes.className ),
							options: OPTIONS,
							help: __(
								'Layered shapes in the top corner, drawn in this block’s colors. They look best on a Deep, Warm or Bright tile, or a Dark band. The words move below the shapes when the block is narrow, so they never sit on top of them.',
								'lark-ridge'
							),
							onChange: ( shape ) =>
								setAttributes( {
									className: withShape( attributes.className, shape ),
								} ),
						} )
					)
				)
			);
		},
		'withBackgroundShapes'
	);

	addFilter( 'editor.BlockEdit', 'lark-ridge/background-shapes', withBackgroundShapes );
} )( window.wp );
