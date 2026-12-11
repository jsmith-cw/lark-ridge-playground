/**
 * Agent matches block: registration.
 *
 * The block is dynamic: render.php draws it on the search results page.
 */
import { registerBlockType } from '@wordpress/blocks';

import metadata from './block.json';
import Edit from './edit';
import './style.css';
import '../shared/editor.css';

registerBlockType( metadata.name, {
	edit: Edit,
	save: () => null,
} );
