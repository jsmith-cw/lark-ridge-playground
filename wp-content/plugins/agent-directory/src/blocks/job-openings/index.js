/**
 * Job openings block: registration.
 *
 * The block is dynamic: render.php lists the jobs from the HR system's feed.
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
