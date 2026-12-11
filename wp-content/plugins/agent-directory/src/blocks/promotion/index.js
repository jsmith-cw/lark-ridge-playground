import { registerBlockType } from '@wordpress/blocks';
import { InnerBlocks } from '@wordpress/block-editor';
import { __ } from '@wordpress/i18n';

import metadata from './block.json';
import Edit from './edit';
import { ICONS, TEMPLATES } from './kinds';
import './style.css';
import '../shared/editor.css';
import './editor.css';

/**
 * A block template entry as an example inner block, nested ones included.
 *
 * @param {Array} entry [ name, attributes, inner blocks ].
 */
const toExample = ( entry ) => {
	const [ name, attributes = {}, inner = [] ] = entry;
	return {
		name,
		attributes,
		innerBlocks: inner.map( toExample ),
	};
};

/**
 * Inserter preview for a kind: its starting content.
 *
 * @param {string} kind promotion, hiring or event.
 */
const example = ( kind ) => ( {
	attributes: { kind },
	innerBlocks: TEMPLATES[ kind ].map( toExample ),
} );

registerBlockType( metadata.name, {
	edit: Edit,
	// Rendered in PHP (so it can hide itself after the end date); only the inner blocks are saved.
	save: () => <InnerBlocks.Content />,
	variations: [
		{
			name: 'farm-ranch-promotion',
			title: __( 'Farm and ranch promotion', 'agent-directory' ),
			description: __(
				'A seasonal offer with a Get a quote button that starts on farm and ranch coverage.',
				'agent-directory'
			),
			icon: ICONS.promotion,
			attributes: { kind: 'promotion' },
			example: example( 'promotion' ),
			isDefault: true,
			isActive: [ 'kind' ],
			scope: [ 'inserter', 'transform' ],
		},
		{
			name: 'now-hiring',
			title: __( 'Now hiring', 'agent-directory' ),
			description: __(
				'A job opening at this agency, with a button that emails the agent and, when the site has a Careers page, a link to it.',
				'agent-directory'
			),
			icon: ICONS.hiring,
			attributes: { kind: 'hiring' },
			example: example( 'hiring' ),
			isActive: [ 'kind' ],
			scope: [ 'inserter', 'transform' ],
		},
		{
			name: 'community-event',
			title: __( 'Community event', 'agent-directory' ),
			description: __(
				'An open house, a lunch or a sponsorship. Set an end date and it disappears afterward.',
				'agent-directory'
			),
			icon: ICONS.event,
			attributes: { kind: 'event' },
			example: example( 'event' ),
			isActive: [ 'kind' ],
			scope: [ 'inserter', 'transform' ],
		},
	],
} );
