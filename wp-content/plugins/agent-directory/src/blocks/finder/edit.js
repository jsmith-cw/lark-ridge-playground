/**
 * Agent finder block: the editor view and its settings.
 *
 * Settings are written for the marketers who manage the page: each control
 * says what visitors will see. The search itself only runs on the live
 * page, so the editor shows the search box and a note about the results.
 */
import { __, _n, sprintf } from '@wordpress/i18n';
import { useEffect, useState } from '@wordpress/element';
import apiFetch from '@wordpress/api-fetch';
import { addQueryArgs } from '@wordpress/url';
import {
	InspectorControls,
	RichText,
	useBlockProps,
} from '@wordpress/block-editor';
import {
	CheckboxControl,
	BaseControl,
	PanelBody,
	SelectControl,
	TextControl,
	TextareaControl,
	ToggleControl,
} from '@wordpress/components';

const RADIUS_OPTIONS = [ 10, 25, 50, 100 ];

// Matches AgentMeta::LINES in PHP: the lines of business the agent system uses.
const LINES = [
	{ value: 'auto', label: __( 'Auto', 'agent-directory' ) },
	{ value: 'home', label: __( 'Home', 'agent-directory' ) },
	{ value: 'farm-ranch', label: __( 'Farm and ranch', 'agent-directory' ) },
	{ value: 'crop', label: __( 'Crop', 'agent-directory' ) },
	{ value: 'business', label: __( 'Business', 'agent-directory' ) },
	{ value: 'life', label: __( 'Life', 'agent-directory' ) },
];

/**
 * "farm and ranch", "home or auto": the same words the live page uses.
 *
 * @param {string[]} lines Line slugs, in LINES order.
 */
function linesLabel( lines ) {
	const words = LINES.filter( ( line ) => lines.includes( line.value ) ).map(
		( line ) => line.label.toLowerCase()
	);
	if ( words.length < 2 ) {
		return words[ 0 ] ?? '';
	}
	const last = words.pop();
	return sprintf(
		/* translators: 1: comma-separated lines of business, 2: the last one. */
		__( '%1$s or %2$s', 'agent-directory' ),
		words.join( ', ' ),
		last
	);
}

export default function Edit( { attributes, setAttributes } ) {
	const {
		prompt,
		label,
		buttonText,
		defaultRadius,
		showRadius,
		showCoverage,
		searchAsYouType,
		lines,
		listBeforeSearch,
		noResultsHelp,
	} = attributes;

	// How many agents the list would show today, so editors know what they turn on.
	const [ listCount, setListCount ] = useState( null );
	const linesKey = lines.join( ',' );
	useEffect( () => {
		let current = true;
		apiFetch( {
			path: addQueryArgs( '/agent-directory/v1/search', {
				list: true,
				line: linesKey,
			} ),
		} )
			.then( ( answer ) => {
				if ( current ) {
					setListCount( answer?.results?.length ?? null );
				}
			} )
			.catch( () => {} );
		return () => {
			current = false;
		};
	}, [ linesKey ] );

	const toggleLine = ( value, checked ) =>
		setAttributes( {
			lines: LINES.map( ( line ) => line.value ).filter( ( slug ) =>
				slug === value ? checked : lines.includes( slug )
			),
		} );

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
				<PanelBody title={ __( 'Which agents', 'agent-directory' ) }>
					<BaseControl
						__nextHasNoMarginBottom
						id="agent-finder-lines"
						label={ __(
							'Only agents who write',
							'agent-directory'
						) }
						help={ __(
							'Searches show agents who write one of the checked lines, and town and ZIP code searches reach farther when few agents nearby do. A name search also lists, in their own group, agents with that name who write other lines. Leave all unchecked to show everyone.',
							'agent-directory'
						) }
					>
						{ LINES.map( ( line ) => (
							<CheckboxControl
								__nextHasNoMarginBottom
								key={ line.value }
								label={ line.label }
								checked={ lines.includes( line.value ) }
								onChange={ ( checked ) =>
									toggleLine( line.value, checked )
								}
							/>
						) ) }
					</BaseControl>
					<ToggleControl
						__nextHasNoMarginBottom
						label={ __(
							'Let visitors choose coverage',
							'agent-directory'
						) }
						help={ __(
							'Shows a Coverage menu next to the search box, starting on the lines checked above, or All coverage. Visitors can change it, and searching for a line of business, such as “farm and ranch”, sets it too.',
							'agent-directory'
						) }
						checked={ showCoverage }
						onChange={ ( value ) =>
							setAttributes( { showCoverage: value } )
						}
					/>
					<ToggleControl
						__nextHasNoMarginBottom
						label={ __(
							'List agents before a search',
							'agent-directory'
						) }
						help={
							null === listCount
								? __(
										'Until someone searches, lists every agent this finder shows, by last name.',
										'agent-directory'
								  )
								: sprintf(
										/* translators: %d: number of agents. */
										_n(
											'Until someone searches, lists every agent this finder shows, by last name: %d agent today.',
											'Until someone searches, lists every agent this finder shows, by last name: %d agents today.',
											listCount,
											'agent-directory'
										),
										listCount
								  )
						}
						checked={ listBeforeSearch }
						onChange={ ( value ) =>
							setAttributes( { listBeforeSearch: value } )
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
									{ __( 'Distance', 'agent-directory' ) }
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
						{ showCoverage && (
							<div className="agent-finder__field agent-finder__field--coverage">
								<span className="agent-finder__label">
									{ __( 'Coverage', 'agent-directory' ) }
								</span>
								<span className="agent-finder__input agent-finder__input--preview">
									{ lines.length
										? linesLabel( lines ).replace( /^./, ( c ) =>
												c.toUpperCase()
										  )
										: __( 'All coverage', 'agent-directory' ) }
								</span>
							</div>
						) }
						<span className="wp-element-button agent-finder__button">
							{ buttonText }
						</span>
					</div>
				</div>
				{ lines.length > 0 && (
					<p className="agent-finder__filter">
						{ sprintf(
							/* translators: %s: lines of business, such as "farm and ranch". */
							__(
								'Showing agents who write %s insurance.',
								'agent-directory'
							),
							linesLabel( lines )
						) }
					</p>
				) }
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
