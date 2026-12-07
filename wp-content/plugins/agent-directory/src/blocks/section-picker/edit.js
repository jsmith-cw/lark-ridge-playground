/**
 * Legacy "Add to this profile": the profile section patterns, shown as
 * previews where the editor is working. A click inserts the section just
 * above this block, so it stays at the end of About the agent for the next one.
 *
 * Kept only for profiles synced before the Section Sets plugin, whose content
 * still holds this block. The sync now writes Section Sets' box, pointed at
 * Profile sections. Delete this block once every environment's agents have
 * been reset and synced again (`wp agents reset --yes && wp agents sync --publish`).
 */
import { __ } from '@wordpress/i18n';
import { useDispatch, useSelect } from '@wordpress/data';
import { cloneBlock } from '@wordpress/blocks';
import {
	useBlockProps,
	store as blockEditorStore,
	// Core's own pattern previews, as used by the inserter and Query Loop.
	__experimentalBlockPatternsList as BlockPatternsList,
} from '@wordpress/block-editor';
import { store as editorStore } from '@wordpress/editor';
import { Button, Placeholder } from '@wordpress/components';

import { CATEGORY, useProfileSections } from '../shared/profile-sections';

export default function Edit( { clientId } ) {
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
	const patterns = useProfileSections( rootClientId );
	const { insertBlocks } = useDispatch( blockEditorStore );
	const { setIsInserterOpened } = useDispatch( editorStore );

	const add = ( pattern ) =>
		insertBlocks(
			pattern.blocks.map( ( block ) => cloneBlock( block ) ),
			index,
			rootClientId
		);

	const browse = () =>
		setIsInserterOpened( {
			rootClientId,
			insertionIndex: index,
			tab: 'patterns',
			// The inserter expects a category object, as its own list gives it.
			category: {
				name: CATEGORY,
				label: __( 'Profile sections', 'agent-directory' ),
			},
		} );

	return (
		<div { ...useBlockProps() }>
			<Placeholder
				icon="insert"
				label={ __( 'Add to this profile', 'agent-directory' ) }
				instructions={ __(
					'Pick a section to add it above this box. This box shows only here in the editor, never on the live page.',
					'agent-directory'
				) }
				className="agent-directory-section-picker"
			>
				{ patterns.length ? (
					<BlockPatternsList
						blockPatterns={ patterns }
						onClickPattern={ add }
						label={ __( 'Profile sections', 'agent-directory' ) }
						isDraggable={ false }
					/>
				) : null }
				<Button variant="link" onClick={ browse }>
					{ __( 'Browse all patterns', 'agent-directory' ) }
				</Button>
			</Placeholder>
		</div>
	);
}
