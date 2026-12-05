/**
 * The agent being edited, for block previews.
 *
 * Blocks get postId and postType from block context. On an agent profile this
 * returns the post's synced meta and the `agent_data` display values (the same
 * strings AgentData::values() gives the front end). Anywhere else, such as a
 * template or a landing page, it returns null and blocks show a sample.
 */
import { useSelect } from '@wordpress/data';
import { store as coreStore } from '@wordpress/core-data';

export const AGENT_POST_TYPE = 'agent';

export function useAgent( context ) {
	const { postId, postType } = context ?? {};
	return useSelect(
		( select ) => {
			if ( postType !== AGENT_POST_TYPE || ! postId ) {
				return null;
			}
			const record = select( coreStore ).getEditedEntityRecord(
				'postType',
				postType,
				postId
			);
			if ( ! record ) {
				return null;
			}
			return {
				meta: record.meta ?? {},
				data: record.agent_data ?? {},
			};
		},
		[ postId, postType ]
	);
}
