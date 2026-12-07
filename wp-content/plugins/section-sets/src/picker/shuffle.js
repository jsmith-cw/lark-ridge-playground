/**
 * Previous and Next buttons on a placed section from any set: swap it in place
 * for the neighboring section in that set, at full size on the page, cycling
 * through all of them. Core 7.1's own pattern swap (Change design) only
 * appears in Zoom Out, which not every post type offers.
 *
 * A placed section is recognized the way core's Change design does it: core
 * records the pattern's name and categories on the wrapper block when it's
 * inserted. A synced pattern is placed as a reference (core/block) instead, so
 * it's looked up by its reference.
 *
 * Swapping replaces the section, words typed into it included; Undo brings
 * them back.
 *
 * The buttons use the toolbar's "other" group: for a content-only section,
 * core hides the parent, block and inline groups and shows only that one.
 */
import { __, sprintf } from '@wordpress/i18n';
import { addFilter } from '@wordpress/hooks';
import { createHigherOrderComponent } from '@wordpress/compose';
import { useDispatch, useSelect } from '@wordpress/data';
import {
	BlockControls,
	store as blockEditorStore,
} from '@wordpress/block-editor';
import { ToolbarButton, ToolbarGroup } from '@wordpress/components';
import { chevronLeft, chevronRight } from '@wordpress/icons';

import { SETS, blocksFor, useSetSections } from './sets';

const setCategory = ( categories ) =>
	SETS.find( ( set ) => categories?.includes( set.category ) )?.category;

function SectionShuffle( { clientId, category, patternName } ) {
	const rootClientId = useSelect(
		( select ) =>
			select( blockEditorStore ).getBlockRootClientId( clientId ),
		[ clientId ]
	);
	const sections = useSetSections( category, rootClientId );
	const { replaceBlocks } = useDispatch( blockEditorStore );

	const current = sections.findIndex( ( p ) => p.name === patternName );
	if ( sections.length < 2 || current < 0 ) {
		return null;
	}
	const at = ( step ) =>
		sections[ ( current + step + sections.length ) % sections.length ];
	const swap = ( pattern ) => replaceBlocks( clientId, blocksFor( pattern ) );

	const previous = at( -1 );
	const next = at( 1 );
	const label = ( template, pattern ) => sprintf( template, pattern.title );
	return (
		<BlockControls group="other">
			<ToolbarGroup>
				<ToolbarButton
					icon={ chevronLeft }
					label={ label(
						/* translators: %s: name of a section, such as "Client stories". */
						__( 'Previous section: %s', 'section-sets' ),
						previous
					) }
					onClick={ () => swap( previous ) }
				/>
				<ToolbarButton
					icon={ chevronRight }
					label={ label(
						/* translators: %s: name of a section, such as "Client stories". */
						__( 'Next section: %s', 'section-sets' ),
						next
					) }
					onClick={ () => swap( next ) }
				/>
			</ToolbarGroup>
		</BlockControls>
	);
}

/**
 * A placed synced pattern: find which set it's in from its pattern record.
 *
 * @param {Object} props            Component props.
 * @param {string} props.clientId   The placed core/block.
 * @param {number} props.patternRef The synced pattern's post ID.
 */
function SyncedSectionShuffle( { clientId, patternRef } ) {
	const patternName = `core/block/${ patternRef }`;
	const category = useSelect(
		( select ) => {
			const editor = select( blockEditorStore );
			const pattern = editor
				.__experimentalGetAllowedPatterns(
					editor.getBlockRootClientId( clientId )
				)
				?.find( ( p ) => p.name === patternName );
			return setCategory( pattern?.categories );
		},
		[ clientId, patternName ]
	);
	return category ? (
		<SectionShuffle
			clientId={ clientId }
			category={ category }
			patternName={ patternName }
		/>
	) : null;
}

const withSectionShuffle = createHigherOrderComponent(
	( BlockEdit ) => ( props ) => {
		const { name, attributes, clientId, isSelected } = props;
		let shuffle = null;
		if ( isSelected && SETS.length ) {
			if ( name === 'core/block' && attributes.ref ) {
				shuffle = (
					<SyncedSectionShuffle
						clientId={ clientId }
						patternRef={ attributes.ref }
					/>
				);
			} else if ( attributes.metadata?.patternName ) {
				const category = setCategory( attributes.metadata.categories );
				if ( category ) {
					shuffle = (
						<SectionShuffle
							clientId={ clientId }
							category={ category }
							patternName={ attributes.metadata.patternName }
						/>
					);
				}
			}
		}
		return (
			<>
				<BlockEdit { ...props } />
				{ shuffle }
			</>
		);
	},
	'withSectionShuffle'
);

addFilter(
	'editor.BlockEdit',
	'section-sets/section-shuffle',
	withSectionShuffle
);
