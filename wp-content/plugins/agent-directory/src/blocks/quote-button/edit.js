import {
	InspectorControls,
	RichText,
	useBlockProps,
} from '@wordpress/block-editor';
import { PanelBody, SelectControl } from '@wordpress/components';
import { __, sprintf } from '@wordpress/i18n';

import { useAgent } from '../shared/use-agent';

/** Same labels as AgentMeta::LINES. */
const LINES = [
	{ value: '', label: __( 'Let the visitor choose', 'agent-directory' ) },
	{ value: 'auto', label: __( 'Auto', 'agent-directory' ) },
	{ value: 'home', label: __( 'Home', 'agent-directory' ) },
	{ value: 'farm-ranch', label: __( 'Farm and ranch', 'agent-directory' ) },
	{ value: 'crop', label: __( 'Crop', 'agent-directory' ) },
	{ value: 'business', label: __( 'Business', 'agent-directory' ) },
	{ value: 'life', label: __( 'Life', 'agent-directory' ) },
];

export default function Edit( {
	attributes,
	setAttributes,
	className,
	context,
} ) {
	const { text, line } = attributes;
	const agent = useAgent( context );
	const outline = ( className ?? '' ).includes( 'is-style-outline' );
	const blockProps = useBlockProps();

	const credit = agent?.data?.agent_source_id
		? sprintf(
				/* translators: 1: agent name, 2: agent system ID. */
				__(
					"Sends visitors to the Get a quote page with %1$s's agent ID (%2$s), so the request is credited to them. Campaign tags on this page's address go along too.",
					'agent-directory'
				),
				agent.data.agent_display_name,
				agent.data.agent_source_id
			)
		: __(
				'Sends visitors to the Get a quote page. Off an agent profile there is no agent to credit, so the request is matched to a nearby agent by ZIP code, taking turns.',
				'agent-directory'
			);

	return (
		<>
			<InspectorControls>
				<PanelBody title={ __( 'Quote', 'agent-directory' ) }>
					<SelectControl
						__next40pxDefaultSize
						__nextHasNoMarginBottom
						label={ __(
							'Start the quote with',
							'agent-directory'
						) }
						value={ line }
						options={ LINES }
						onChange={ ( value ) =>
							setAttributes( { line: value } )
						}
						help={ __(
							'Ticks this kind of coverage on the form for the visitor. They can still change it.',
							'agent-directory'
						) }
					/>
					<p>{ credit }</p>
				</PanelBody>
			</InspectorControls>
			<div { ...blockProps }>
				<div
					className={ `wp-block-button${ outline ? ' is-style-outline' : '' }` }
				>
					<RichText
						tagName="span"
						className="wp-block-button__link wp-element-button"
						aria-label={ __( 'Button text', 'agent-directory' ) }
						placeholder={ __( 'Get a quote', 'agent-directory' ) }
						value={ text }
						onChange={ ( value ) =>
							setAttributes( { text: value } )
						}
						allowedFormats={ [] }
						withoutInteractiveFormatting
					/>
				</div>
			</div>
		</>
	);
}
