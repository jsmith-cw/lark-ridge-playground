import { registerBlockType } from '@wordpress/blocks';

import metadata from './block.json';
import Edit from './edit';
import './editor.css';

registerBlockType( metadata.name, {
	edit: Edit,
	// Editor only: nothing is saved, so the live page prints nothing.
	save: () => null,
} );
