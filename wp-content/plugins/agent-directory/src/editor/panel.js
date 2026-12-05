/**
 * Help for editors on an agent profile: which details come from the agent
 * system, where to change them, and when they were last synced.
 */
import {
	PluginDocumentSettingPanel,
	store as editorStore,
} from '@wordpress/editor';
import { useSelect } from '@wordpress/data';
import { store as coreDataStore } from '@wordpress/core-data';
import { registerPlugin } from '@wordpress/plugins';
import { __, sprintf } from '@wordpress/i18n';
import { dateI18n, getSettings } from '@wordpress/date';

function AgentSystemPanel() {
	const { postType, record } = useSelect( ( select ) => {
		const type = select( editorStore ).getCurrentPostType();
		const id = select( editorStore ).getCurrentPostId();
		return {
			postType: type,
			record: select( coreDataStore ).getEditedEntityRecord(
				'postType',
				type,
				id
			),
		};
	}, [] );

	if ( postType !== window.agentDirectoryBindings?.postType ) {
		return null;
	}

	const meta = record?.meta ?? {};
	const synced = meta.agent_synced_at
		? // Stored as UTC "Y-m-d H:i:s"; make that explicit before converting to site time.
			dateI18n(
				getSettings().formats.datetime,
				new Date( meta.agent_synced_at.replace( ' ', 'T' ) + 'Z' )
			)
		: __( 'never', 'agent-directory' );

	return (
		<PluginDocumentSettingPanel
			name="agent-directory-agent-system"
			title={ __( 'From agent system', 'agent-directory' ) }
		>
			<p>
				{ __(
					'The name, phone, email, offices and lines of business on this page come from the agent system. They are locked here so they always match it. To change them, update the agent system; the next sync updates this page.',
					'agent-directory'
				) }
			</p>
			<p>
				{ __(
					'Everything else on the page is yours to write and arrange. A sync never changes it.',
					'agent-directory'
				) }
			</p>
			<p>
				{ sprintf(
					/* translators: 1: agent system ID, 2: date and time. */
					__(
						'Agent system ID %1$s. Last synced %2$s.',
						'agent-directory'
					),
					meta.agent_source_id || '?',
					synced
				) }
			</p>
			{ meta.agent_status === 'departed' && (
				<p>
					<strong>
						{ __(
							'This agent has left. Visitors see a notice pointing them to the agent finder.',
							'agent-directory'
						) }
					</strong>
				</p>
			) }
		</PluginDocumentSettingPanel>
	);
}

registerPlugin( 'agent-directory-agent-system', { render: AgentSystemPanel } );
