import { InspectorControls, useBlockProps } from '@wordpress/block-editor';
import {
	Disabled,
	PanelBody,
	RangeControl,
	SelectControl,
	TextControl,
	ToggleControl,
} from '@wordpress/components';
import { __ } from '@wordpress/i18n';
import ServerSideRender from '@wordpress/server-side-render';

import metadata from './block.json';
import { EditorNote } from '../shared/editor-note';

/**
 * The jobs come from the HR system's feed, so the editor shows the same
 * list visitors see (rendered by render.php) and the settings that shape it.
 *
 * @param {Object}   props               Block edit props.
 * @param {Object}   props.attributes    Block attributes.
 * @param {Function} props.setAttributes Attribute setter.
 */
export default function Edit( { attributes, setAttributes } ) {
	const { heading, department, maxJobs, showFilter } = attributes;
	const blockProps = useBlockProps();
	const departments = window.agentDirectoryCareers?.departments ?? [];

	return (
		<>
			<InspectorControls>
				<PanelBody title={ __( 'Job openings', 'agent-directory' ) }>
					<TextControl
						__next40pxDefaultSize
						__nextHasNoMarginBottom
						label={ __( 'Heading', 'agent-directory' ) }
						help={ __(
							'Leave empty when the page already says what the list is.',
							'agent-directory'
						) }
						value={ heading }
						onChange={ ( value ) =>
							setAttributes( { heading: value } )
						}
					/>
					<SelectControl
						__next40pxDefaultSize
						__nextHasNoMarginBottom
						label={ __( 'Department', 'agent-directory' ) }
						help={ __(
							'Only departments with open jobs are listed.',
							'agent-directory'
						) }
						value={ department }
						options={ [
							{
								value: '',
								label: __(
									'All departments',
									'agent-directory'
								),
							},
							...departments,
						] }
						onChange={ ( value ) =>
							setAttributes( { department: value } )
						}
					/>
					<RangeControl
						__next40pxDefaultSize
						__nextHasNoMarginBottom
						label={ __(
							'Show up to this many jobs',
							'agent-directory'
						) }
						help={ __(
							'Newest first. When there are more, a link goes to the Careers page.',
							'agent-directory'
						) }
						value={ maxJobs }
						min={ 1 }
						max={ 24 }
						onChange={ ( value ) =>
							setAttributes( { maxJobs: value ?? 10 } )
						}
					/>
					{ ! department && (
						<ToggleControl
							__nextHasNoMarginBottom
							label={ __(
								'Let visitors choose a department',
								'agent-directory'
							) }
							checked={ showFilter }
							onChange={ ( value ) =>
								setAttributes( { showFilter: value } )
							}
						/>
					) }
				</PanelBody>
			</InspectorControls>
			<div { ...blockProps }>
				<Disabled>
					<ServerSideRender
						block={ metadata.name }
						attributes={ attributes }
						skipBlockSupportAttributes
					/>
				</Disabled>
				<EditorNote>
					{ __(
						'These jobs come from the HR system’s job feed. To add, change or close a job, update it there, and this list follows.',
						'agent-directory'
					) }
				</EditorNote>
			</div>
		</>
	);
}
