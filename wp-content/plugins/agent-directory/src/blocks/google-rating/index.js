import { registerBlockType } from '@wordpress/blocks';

import metadata from './block.json';
import Edit from './edit';
import './style.css';
import '../shared/editor.css';

registerBlockType( metadata.name, {
	edit: Edit,
	save: () => null,
} );
