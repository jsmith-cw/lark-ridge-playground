/**
 * Editor half of the `agent-directory/agent-data` Block Bindings source.
 *
 * Values come from the read-only `agent_data` REST field, which uses the same
 * PHP resolver as the front end, so the editor shows exactly what visitors
 * will see. The source has no setValues, so core shows bound blocks as
 * connected and read-only. Its label, "From agent system", is registered in PHP.
 */
import { registerBlockBindingsSource } from '@wordpress/blocks';
import { store as coreDataStore } from '@wordpress/core-data';
import { sprintf } from '@wordpress/i18n';

import './panel';
import './section-shuffle';
import './editor.css';

const settings = window.agentDirectoryBindings;

if ( settings ) {
	const { source, postType, fields, empty } = settings;

	registerBlockBindingsSource( {
		name: source,
		usesContext: [ 'postId', 'postType' ],

		getValues( { select, context, bindings } ) {
			const record =
				context?.postId && context?.postType === postType
					? select( coreDataStore ).getEditedEntityRecord(
							'postType',
							postType,
							context.postId
					  )
					: undefined;
			const data = record?.agent_data;

			const values = {};
			for ( const [ attribute, binding ] of Object.entries( bindings ) ) {
				const key = binding?.args?.key;
				const label = fields[ key ] ?? key;
				if ( ! data ) {
					// Templates and patterns have no agent: show what the block is bound to.
					values[ attribute ] = label;
				} else if ( data[ key ] ) {
					values[ attribute ] = data[ key ];
				} else {
					values[ attribute ] = sprintf( empty, label );
				}
			}
			return values;
		},

		getFieldsList( { context } ) {
			if ( context?.postType && context.postType !== postType ) {
				return [];
			}
			return Object.entries( fields ).map( ( [ key, label ] ) => ( {
				label,
				type: 'string',
				args: { key },
			} ) );
		},
	} );
}
