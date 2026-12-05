import { InspectorControls, useBlockProps } from '@wordpress/block-editor';
import {
	Disabled,
	PanelBody,
	RadioControl,
	TextControl,
	ToggleControl,
} from '@wordpress/components';
import { __ } from '@wordpress/i18n';
import ServerSideRender from '@wordpress/server-side-render';

import { EditorNote } from '../shared/editor-note';
import { AGENT_POST_TYPE, useAgent } from '../shared/use-agent';

/**
 * The preview is rendered by render.php (the same code visitors get), because
 * the map drawing is computed from the offices' coordinates in PHP.
 *
 * @param {Object}   props               Block edit props.
 * @param {Object}   props.attributes    Block attributes.
 * @param {Function} props.setAttributes Attribute setter.
 * @param {Object}   props.context       Block context (postId, postType).
 */
export default function Edit( { attributes, setAttributes, context } ) {
	const { heading, offices, showHours, streetMap } = attributes;
	const agent = useAgent( context );
	const officeCount = agent?.meta?.agent_offices?.length ?? 0;
	const blockProps = useBlockProps();

	return (
		<>
			<InspectorControls>
				<PanelBody title={ __( 'Office map', 'agent-directory' ) }>
					<TextControl
						__next40pxDefaultSize
						__nextHasNoMarginBottom
						label={ __( 'Heading', 'agent-directory' ) }
						value={ heading }
						placeholder={
							officeCount > 1 && offices === 'all'
								? __( 'Visit our offices', 'agent-directory' )
								: __( 'Visit the office', 'agent-directory' )
						}
						onChange={ ( value ) =>
							setAttributes( { heading: value } )
						}
						help={ __(
							'Leave empty to use the suggested heading.',
							'agent-directory'
						) }
					/>
					<RadioControl
						label={ __( 'Offices to show', 'agent-directory' ) }
						selected={ offices }
						options={ [
							{
								label: __( 'All offices', 'agent-directory' ),
								value: 'all',
							},
							{
								label: __(
									'Main office only',
									'agent-directory'
								),
								value: 'primary',
							},
						] }
						onChange={ ( value ) =>
							setAttributes( { offices: value } )
						}
					/>
					<ToggleControl
						__nextHasNoMarginBottom
						label={ __( 'Show office hours', 'agent-directory' ) }
						checked={ showHours }
						onChange={ ( value ) =>
							setAttributes( { showHours: value } )
						}
					/>
					<ToggleControl
						__nextHasNoMarginBottom
						label={ __( 'Offer a street map', 'agent-directory' ) }
						checked={ streetMap }
						onChange={ ( value ) =>
							setAttributes( { streetMap: value } )
						}
						help={ __(
							'Adds a "Show street map" button. The map loads from OpenStreetMap only when a visitor presses it, so nothing is shared with another site before they choose to.',
							'agent-directory'
						) }
					/>
					<p>
						{ __(
							'Addresses, phone numbers, hours and map positions come from the agent system and update with each sync.',
							'agent-directory'
						) }
					</p>
				</PanelBody>
			</InspectorControls>
			<div { ...blockProps }>
				{ context?.postType !== AGENT_POST_TYPE ? (
					<EditorNote>
						{ __(
							"Office map: on an agent profile, this shows that agent's offices from the agent system.",
							'agent-directory'
						) }
					</EditorNote>
				) : (
					<Disabled>
						<ServerSideRender
							block="agent-directory/office-map"
							attributes={ attributes }
							urlQueryArgs={ { post_id: context.postId } }
							EmptyResponsePlaceholder={ () => (
								<EditorNote tone="warning">
									{ __(
										"This agent has no offices in the agent system, so visitors won't see a map.",
										'agent-directory'
									) }
								</EditorNote>
							) }
						/>
					</Disabled>
				) }
			</div>
		</>
	);
}
