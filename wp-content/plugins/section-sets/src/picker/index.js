/**
 * The "Add a section" box.
 *
 * There are no buttons to swap a placed section for another in its set: in
 * testing, people read Previous and Next arrows on a section as a way to move
 * it, and lost the words they'd typed when it was replaced. To try a
 * different section, Undo or remove it and click another in the box.
 */
import { registerBlockType } from '@wordpress/blocks';

import metadata from './block.json';
import Edit from './edit';
import './editor.css';

registerBlockType( metadata.name, {
	edit: Edit,
	// Editor only: nothing is saved, so the live page prints nothing.
	save: () => null,
} );
