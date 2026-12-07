/**
 * "Add a section": the patterns in one set, shown as previews where the editor
 * is working. A click inserts the section just above this block, so the box
 * stays in place for the next one.
 */
import { __ } from '@wordpress/i18n';
import { useDispatch, useSelect } from '@wordpress/data';
import {
	InspectorControls,
	useBlockProps,
	useBlockDisplayInformation,
	store as blockEditorStore,
	// Core's own pattern previews, as used by the inserter and Query Loop.
	__experimentalBlockPatternsList as BlockPatternsList,
} from '@wordpress/block-editor';
import { store as editorStore } from '@wordpress/editor';
import {
	Button,
	PanelBody,
	Placeholder,
	SelectControl,
} from '@wordpress/components';

import { SETS, blocksFor, getSet, useSetSections } from './sets';

function SetMenu( { value, onChange, help } ) {
	return (
		<SelectControl
			__next40pxDefaultSize
			label={ __( 'Sections from', 'section-sets' ) }
			value={ value }
			help={ help }
			options={ [
				{ value: '', label: __( 'Choose a set', 'section-sets' ) },
				...SETS.map( ( set ) => ( {
					value: set.category,
					label: set.label,
				} ) ),
			] }
			onChange={ onChange }
		/>
	);
}

export default function Edit( { clientId, attributes, setAttributes } ) {
	const set = getSet( attributes.category );
	const { rootClientId, index } = useSelect(
		( select ) => {
			const editor = select( blockEditorStore );
			return {
				rootClientId: editor.getBlockRootClientId( clientId ),
				index: editor.getBlockIndex( clientId ),
			};
		},
		[ clientId ]
	);
	const patterns = useSetSections( set?.category, rootClientId );
	const { insertBlocks } = useDispatch( blockEditorStore );
	const { setIsInserterOpened } = useDispatch( editorStore );
	// The set's own title, such as "Add to this profile", from its variation.
	const title =
		useBlockDisplayInformation( clientId )?.title ||
		__( 'Add a section', 'section-sets' );

	const choose = ( category ) => setAttributes( { category } );
	const add = ( pattern ) =>
		insertBlocks( blocksFor( pattern ), index, rootClientId );
	const browse = () =>
		setIsInserterOpened( {
			rootClientId,
			insertionIndex: index,
			tab: 'patterns',
			// The inserter expects a category object, as its own list gives it.
			category: { name: set.category, label: set.label },
		} );

	return (
		<div { ...useBlockProps() }>
			<InspectorControls>
				<PanelBody title={ __( 'Sections', 'section-sets' ) }>
					<SetMenu
						value={ set ? set.category : '' }
						onChange={ choose }
						help={ __(
							'The pattern category this box offers. Add a pattern to the set by choosing this category for it in Appearance > Editor > Patterns.',
							'section-sets'
						) }
					/>
				</PanelBody>
			</InspectorControls>
			<Placeholder
				icon="insert"
				label={ title }
				instructions={
					set
						? set.instructions
						: __(
								'Choose which set of sections this box offers.',
								'section-sets'
							)
				}
				className="section-sets-picker"
			>
				{ ! set && <SetMenu value="" onChange={ choose } /> }
				{ set && patterns.length > 0 && (
					<BlockPatternsList
						blockPatterns={ patterns }
						onClickPattern={ add }
						label={ set.label }
						isDraggable={ false }
					/>
				) }
				{ set && (
					<Button variant="link" onClick={ browse }>
						{ __( 'Browse all patterns', 'section-sets' ) }
					</Button>
				) }
			</Placeholder>
		</div>
	);
}
