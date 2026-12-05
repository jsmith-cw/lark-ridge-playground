/**
 * Agent finder block: the editor view and its settings.
 *
 * Settings are written for the marketers who manage the page: each control
 * says what visitors will see. The search itself only runs on the live
 * page, so the editor shows the search box and a note about the results.
 */
import { __, sprintf } from '@wordpress/i18n';
import {
	InspectorControls,
	RichText,
	useBlockProps,
} from '@wordpress/block-editor';
import {
	PanelBody,
	SelectControl,
	TextControl,
	TextareaControl,
	ToggleControl,
} from '@wordpress/components';

const RADIUS_OPTIONS = [ 10, 25, 50, 100 ];

export default function Edit( { attributes, setAttributes } ) {
	const {
		prompt,
		label,
		buttonText,
		defaultRadius,
		showRadius,
		searchAsYouType,
		noResultsHelp,
	} = attributes;

	const blockProps = useBlockProps( { className: 'agent-finder' } );

	return (
		<>
			<InspectorControls>
				<PanelBody title={ __( 'Search box', 'agent-directory' ) }>
					<TextControl
						__next40pxDefaultSize
						__nextHasNoMarginBottom
						label={ __( 'Search box label', 'agent-directory' ) }
						help={ __(
							'Shown above the search box and read aloud by screen readers. Say what visitors can type.',
							'agent-directory'
						) }
						value={ label }
						onChange={ ( value ) =>
							setAttributes( { label: value } )
						}
					/>
					<TextControl
						__next40pxDefaultSize
						__nextHasNoMarginBottom
						label={ __( 'Button text', 'agent-directory' ) }
						value={ buttonText }
						onChange={ ( value ) =>
							setAttributes( { buttonText: value } )
						}
					/>
					<ToggleControl
						__nextHasNoMarginBottom
						label={ __(
							'Update results while visitors type',
							'agent-directory'
						) }
						help={
							searchAsYouType
								? __(
										'Results change a moment after visitors stop typing. The Search button still works.',
										'agent-directory'
								  )
								: __(
										'Results change only when visitors press Search or Enter.',
										'agent-directory'
								  )
						}
						checked={ searchAsYouType }
						onChange={ ( value ) =>
							setAttributes( { searchAsYouType: value } )
						}
					/>
				</PanelBody>
				<PanelBody title={ __( 'Distance from a town or ZIP', 'agent-directory' ) }>
					<SelectControl
						__next40pxDefaultSize
						__nextHasNoMarginBottom
						label={ __( 'Starting distance', 'agent-directory' ) }
						help={ __(
							'When visitors search for a town or ZIP code, show agents within this many miles.',
							'agent-directory'
						) }
						value={ String( defaultRadius ) }
						options={ RADIUS_OPTIONS.map( ( miles ) => ( {
							value: String( miles ),
							/* translators: %d: miles. */
							label: sprintf( __( '%d miles', 'agent-directory' ), miles ),
						} ) ) }
						onChange={ ( value ) =>
							setAttributes( { defaultRadius: Number( value ) } )
						}
					/>
					<ToggleControl
						__nextHasNoMarginBottom
						label={ __(
							'Let visitors change the distance',
							'agent-directory'
						) }
						help={ __(
							'Shows a menu with 10, 25, 50 and 100 miles next to the search box.',
							'agent-directory'
						) }
						checked={ showRadius }
						onChange={ ( value ) =>
							setAttributes( { showRadius: value } )
						}
					/>
				</PanelBody>
				<PanelBody title={ __( 'When nothing is found', 'agent-directory' ) }>
					<TextareaControl
						__nextHasNoMarginBottom
						label={ __( 'Search tips', 'agent-directory' ) }
						help={ __(
							'Shown under every "No agent found" message, after any suggestions.',
							'agent-directory'
						) }
						value={ noResultsHelp }
						onChange={ ( value ) =>
							setAttributes( { noResultsHelp: value } )
						}
					/>
				</PanelBody>
			</InspectorControls>

			<div { ...blockProps }>
				<div className="agent-finder__search">
					<RichText
						tagName="p"
						className="agent-finder__prompt"
						aria-label={ __( 'Search prompt', 'agent-directory' ) }
						placeholder={ __(
							'Tell visitors what they can search for…',
							'agent-directory'
						) }
						allowedFormats={ [] }
						withoutInteractiveFormatting
						value={ prompt }
						onChange={ ( value ) =>
							setAttributes( { prompt: value } )
						}
					/>
					<div className="agent-finder__form" aria-hidden="true">
						<div className="agent-finder__field agent-finder__field--query">
							<span className="agent-finder__label">
								{ label }
							</span>
							<span className="agent-finder__input agent-finder__input--preview" />
						</div>
						{ showRadius && (
							<div className="agent-finder__field agent-finder__field--radius">
								<span className="agent-finder__label">
									{ __( 'Distance from a town or ZIP', 'agent-directory' ) }
								</span>
								<span className="agent-finder__input agent-finder__input--preview">
									{ sprintf(
										/* translators: %d: miles. */
										__( 'Within %d miles', 'agent-directory' ),
										defaultRadius
									) }
								</span>
							</div>
						) }
						<span className="wp-element-button agent-finder__button">
							{ buttonText }
						</span>
					</div>
				</div>
				<p className="agent-finder__editor-note">
					{ __(
						'Results appear here on the live page: every possible match with the reason it matched, "Did you mean" suggestions for typos, or a no-results message with your search tips.',
						'agent-directory'
					) }
				</p>
			</div>
		</>
	);
}
