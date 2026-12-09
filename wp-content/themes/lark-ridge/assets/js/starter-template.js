/**
 * Starter layouts use the Landing page template.
 *
 * The Pages template shows the page title as the H1. The three starter
 * layouts (patterns/page-*.php) bring a hero whose heading is the H1, so a
 * page built from one would show two. When a marketer picks a starter in the
 * new-page modal, this switches that page to the Landing page template (no
 * title) and says so in a snackbar. Picking a starter from the inserter's
 * Patterns tab on an empty new page does the same; that's the only way in on
 * the public Playground, which switches the new-page modal off. They can
 * change it back in the Template panel; this only runs once, on a new page
 * whose template is still the default.
 *
 * Core's modal replaces the page's blocks with the chosen pattern's blocks in
 * one edit and adds no marker, so a starter is recognised by its content:
 * the page goes from empty to blocks whose first block matches the first
 * block of a Lark Ridge starter.
 */
( function ( wp ) {
	const { select, dispatch, subscribe } = wp.data;
	const { serialize } = wp.blocks;
	const { __ } = wp.i18n;

	const LANDING_TEMPLATE = 'page-landing';
	const STARTER_PREFIX = 'lark-ridge/page-';

	let wasEmpty = null;

	function starterFirstBlocks() {
		const blockEditor = select( 'core/block-editor' );
		const rootClientId =
			select( 'core/editor' ).getRenderingMode() === 'post-only'
				? ''
				: blockEditor.getBlocksByName( 'core/post-content' )?.[ 0 ];
		return blockEditor
			.getPatternsByBlockTypes( 'core/post-content', rootClientId )
			.filter( ( pattern ) => pattern.name?.startsWith( STARTER_PREFIX ) )
			.map( ( pattern ) => pattern.blocks?.[ 0 ] )
			.filter( Boolean )
			.map( ( block ) => serialize( block ) );
	}

	const unsubscribe = subscribe( () => {
		const editor = select( 'core/editor' );
		if ( editor.getCurrentPostType() !== 'page' ) {
			return;
		}
		if ( ! editor.isEditedPostNew() ) {
			unsubscribe();
			return;
		}

		const isEmpty = editor.isEditedPostEmpty();
		if ( wasEmpty === null || isEmpty ) {
			wasEmpty = isEmpty;
			return;
		}
		if ( ! wasEmpty ) {
			return;
		}
		// The page just went from empty to having content: decide once.
		wasEmpty = false;
		unsubscribe();

		if ( editor.getEditedPostAttribute( 'template' ) ) {
			return;
		}
		const templates = editor.getEditorSettings().availableTemplates || {};
		if ( ! templates[ LANDING_TEMPLATE ] ) {
			return;
		}
		const firstBlock = editor.getEditorBlocks()[ 0 ];
		if ( ! firstBlock || ! starterFirstBlocks().includes( serialize( firstBlock ) ) ) {
			return;
		}

		dispatch( 'core/editor' ).editPost( { template: LANDING_TEMPLATE } );
		dispatch( 'core/notices' ).createInfoNotice(
			__(
				'This page now uses the Landing page template, so the hero holds the page title. You can change it in the Template panel.',
				'lark-ridge'
			),
			{ type: 'snackbar', id: 'lark-ridge-landing-template' }
		);
	} );
} )( window.wp );
