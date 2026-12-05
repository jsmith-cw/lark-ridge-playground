/**
 * Previous and Next buttons on a placed profile section (Quick facts, Client
 * stories and the rest): swap it in place for the neighboring section in the
 * "Profile sections" list, at full size on the page, cycling through all of
 * them. Core 7.1's own pattern swap (Change design) only appears in Zoom Out,
 * which agent profiles don't offer.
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
import { cloneBlock } from '@wordpress/blocks';
import {
	BlockControls,
	store as blockEditorStore,
} from '@wordpress/block-editor';
import { ToolbarButton, ToolbarGroup } from '@wordpress/components';
import { chevronLeft, chevronRight } from '@wordpress/icons';

import {
	isProfileSection,
	useProfileSections,
} from '../blocks/shared/profile-sections';

function SectionShuffle( { clientId, patternName } ) {
	const rootClientId = useSelect(
		( select ) =>
			select( blockEditorStore ).getBlockRootClientId( clientId ),
		[ clientId ]
	);
	const sections = useProfileSections( rootClientId );
	const { replaceBlocks } = useDispatch( blockEditorStore );

	const current = sections.findIndex( ( p ) => p.name === patternName );
	if ( sections.length < 2 || current < 0 ) {
		return null;
	}
	const at = ( step ) =>
		sections[ ( current + step + sections.length ) % sections.length ];
	const swap = ( pattern ) =>
		replaceBlocks(
			clientId,
			pattern.blocks.map( ( block ) => cloneBlock( block ) )
		);

	const previous = at( -1 );
	const next = at( 1 );
	const label = ( template, pattern ) => sprintf( template, pattern.title );
	return (
		<BlockControls group="other">
			<ToolbarGroup>
				<ToolbarButton
					icon={ chevronLeft }
					label={ label(
						/* translators: %s: name of a profile section, such as "Client stories". */
						__( 'Previous section: %s', 'agent-directory' ),
						previous
					) }
					onClick={ () => swap( previous ) }
				/>
				<ToolbarButton
					icon={ chevronRight }
					label={ label(
						/* translators: %s: name of a profile section, such as "Client stories". */
						__( 'Next section: %s', 'agent-directory' ),
						next
					) }
					onClick={ () => swap( next ) }
				/>
			</ToolbarGroup>
		</BlockControls>
	);
}

const withSectionShuffle = createHigherOrderComponent(
	( BlockEdit ) => ( props ) => {
		if ( ! props.isSelected || ! isProfileSection( props.attributes ) ) {
			return <BlockEdit { ...props } />;
		}
		return (
			<>
				<BlockEdit { ...props } />
				<SectionShuffle
					clientId={ props.clientId }
					patternName={ props.attributes.metadata.patternName }
				/>
			</>
		);
	},
	'withSectionShuffle'
);

addFilter(
	'editor.BlockEdit',
	'agent-directory/section-shuffle',
	withSectionShuffle
);
