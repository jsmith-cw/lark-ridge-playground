/**
 * The "Add a section" box, and the Previous and Next section buttons that go
 * with it. The buttons ride in this block's editor script because it loads
 * in every block editor, which is where the buttons are needed.
 */
import { registerBlockType } from '@wordpress/blocks';

import metadata from './block.json';
import Edit from './edit';
import './shuffle';
import './editor.css';

registerBlockType( metadata.name, {
	edit: Edit,
	// Editor only: nothing is saved, so the live page prints nothing.
	save: () => null,
} );
