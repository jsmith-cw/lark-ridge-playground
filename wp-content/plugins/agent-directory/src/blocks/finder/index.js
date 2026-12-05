/**
 * Agent finder block: registration.
 *
 * The block is dynamic: render.php draws the search form and the results on
 * the server, and view.js updates the results in place.
 */
import { registerBlockType } from '@wordpress/blocks';

import metadata from './block.json';
import Edit from './edit';
import './style.scss';

registerBlockType( metadata.name, {
	edit: Edit,
	save: () => null,
} );
