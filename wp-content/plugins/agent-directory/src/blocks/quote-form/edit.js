import { InspectorControls, useBlockProps } from '@wordpress/block-editor';
import {
	CheckboxControl,
	Disabled,
	PanelBody,
	ToggleControl,
} from '@wordpress/components';
import { __ } from '@wordpress/i18n';

import { EditorNote } from '../shared/editor-note';

/** Same labels as AgentMeta::LINES. */
const LINES = {
	auto: __( 'Auto', 'agent-directory' ),
	home: __( 'Home', 'agent-directory' ),
	'farm-ranch': __( 'Farm and ranch', 'agent-directory' ),
	crop: __( 'Crop', 'agent-directory' ),
	business: __( 'Business', 'agent-directory' ),
	life: __( 'Life', 'agent-directory' ),
};

export default function Edit( { attributes, setAttributes } ) {
	const { lines, showPayload } = attributes;
	const offered = lines.length ? lines : Object.keys( LINES );
	const blockProps = useBlockProps();

	const toggleLine = ( line, checked ) => {
		const next = Object.keys( LINES ).filter( ( key ) =>
			key === line ? checked : offered.includes( key )
		);
		// All six ticked is stored as "all", so new lines would show up too.
		setAttributes( {
			lines: next.length === Object.keys( LINES ).length ? [] : next,
		} );
	};

	return (
		<>
			<InspectorControls>
				<PanelBody
					title={ __( 'Coverage to offer', 'agent-directory' ) }
				>
					<p>
						{ __(
							'Untick a kind of coverage to leave it off this form, for example on a farm and ranch landing page. Keep at least one.',
							'agent-directory'
						) }
					</p>
					{ Object.entries( LINES ).map( ( [ key, label ] ) => (
						<CheckboxControl
							key={ key }
							__nextHasNoMarginBottom
							label={ label }
							checked={ offered.includes( key ) }
							disabled={
								offered.length === 1 && offered.includes( key )
							}
							onChange={ ( checked ) =>
								toggleLine( key, checked )
							}
						/>
					) ) }
				</PanelBody>
				<PanelBody title={ __( 'Confirmation', 'agent-directory' ) }>
					<ToggleControl
						__nextHasNoMarginBottom
						label={ __(
							'Show what was sent (demo)',
							'agent-directory'
						) }
						checked={ showPayload }
						onChange={ ( value ) =>
							setAttributes( { showPayload: value } )
						}
						help={ __(
							'After sending, show how the agent was chosen, who gets credit, and the exact lead sent to the lead service. Turn off on a live site.',
							'agent-directory'
						) }
					/>
				</PanelBody>
			</InspectorControls>
			<div { ...blockProps }>
				<EditorNote>
					{ __(
						'Visitors see three steps: coverage and ZIP code, their details, then review and consent. Requests go to the lead service, credited to the agent whose profile they came from or matched to a nearby agent. Nothing is saved in WordPress.',
						'agent-directory'
					) }
				</EditorNote>
				<Disabled>
					<div className="wp-block-agent-directory-quote-form__form">
						<fieldset className="wp-block-agent-directory-quote-form__step">
							<legend>
								<h2 className="wp-block-agent-directory-quote-form__step-heading">
									{ __(
										'What would you like to cover?',
										'agent-directory'
									) }
								</h2>
							</legend>
							<fieldset className="wp-block-agent-directory-quote-form__choices">
								<legend>
									{ __(
										'Coverage (choose one or more)',
										'agent-directory'
									) }
								</legend>
								{ offered.map( ( key ) => (
									<label
										key={ key }
										htmlFor={ `agent-directory-quote-preview-${ key }` }
										className="wp-block-agent-directory-quote-form__choice"
									>
										<input
											id={ `agent-directory-quote-preview-${ key }` }
											type="checkbox"
											readOnly
										/>
										<span>{ LINES[ key ] }</span>
									</label>
								) ) }
							</fieldset>
							<div className="wp-block-agent-directory-quote-form__field">
								<label htmlFor="agent-directory-quote-preview-zip">
									{ __( 'ZIP code', 'agent-directory' ) }
								</label>
								<input
									id="agent-directory-quote-preview-zip"
									type="text"
									className="is-short"
									readOnly
								/>
							</div>
							<div className="wp-block-agent-directory-quote-form__nav">
								<span className="wp-element-button">
									{ __( 'Continue', 'agent-directory' ) }
								</span>
							</div>
						</fieldset>
					</div>
				</Disabled>
			</div>
		</>
	);
}
