import { InspectorControls, useBlockProps } from '@wordpress/block-editor';
import { PanelBody, RangeControl, TextControl } from '@wordpress/components';
import { __ } from '@wordpress/i18n';

import { EditorNote } from '../shared/editor-note';

/**
 * The agents depend on what a visitor searched, so the editor shows the
 * heading and a note instead of real results.
 *
 * @param {Object}   props               Block edit props.
 * @param {Object}   props.attributes    Block attributes.
 * @param {Function} props.setAttributes Attribute setter.
 */
export default function Edit( { attributes, setAttributes } ) {
	const { heading, maxAgents } = attributes;
	const blockProps = useBlockProps( { className: 'agent-matches' } );

	return (
		<>
			<InspectorControls>
				<PanelBody title={ __( 'Agent matches', 'agent-directory' ) }>
					<TextControl
						__next40pxDefaultSize
						__nextHasNoMarginBottom
						label={ __( 'Heading', 'agent-directory' ) }
						value={ heading }
						onChange={ ( value ) =>
							setAttributes( { heading: value } )
						}
					/>
					<RangeControl
						__next40pxDefaultSize
						__nextHasNoMarginBottom
						label={ __(
							'Show up to this many agents',
							'agent-directory'
						) }
						help={ __(
							'The link to the agent finder lists them all.',
							'agent-directory'
						) }
						value={ maxAgents }
						min={ 1 }
						max={ 24 }
						onChange={ ( value ) =>
							setAttributes( { maxAgents: value ?? 6 } )
						}
					/>
				</PanelBody>
			</InspectorControls>
			<section { ...blockProps }>
				<h2 className="agent-matches__heading">
					{ heading || __( 'Agents', 'agent-directory' ) }
				</h2>
				<EditorNote>
					{ __(
						'On the search results page, agents who match the search words show here as cards, found the same way as the agent finder. When no agent matches, nothing shows.',
						'agent-directory'
					) }
				</EditorNote>
			</section>
		</>
	);
}
