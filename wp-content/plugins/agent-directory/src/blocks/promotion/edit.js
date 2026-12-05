import {
	InspectorControls,
	RichText,
	useBlockProps,
	useInnerBlocksProps,
} from '@wordpress/block-editor';
import {
	Button,
	PanelBody,
	SelectControl,
	TextControl,
	ToggleControl,
} from '@wordpress/components';
import { date, dateI18n, getSettings } from '@wordpress/date';
import { __, sprintf } from '@wordpress/i18n';

import { EditorNote } from '../shared/editor-note';
import {
	ALLOWED_BLOCKS,
	ICONS,
	KIND_OPTIONS,
	LABELS,
	TEMPLATES,
} from './kinds';

/**
 * "December 31, 2026" in the site's date format.
 *
 * @param {string} day Date as "2026-12-31".
 */
function formatDay( day ) {
	return dateI18n( getSettings().formats.date, `${ day }T12:00:00` );
}

export default function Edit( { attributes, setAttributes } ) {
	const { kind, label, endDate, showEndDate } = attributes;
	const today = date( 'Y-m-d' ); // Site time zone, like the PHP check.
	const ended = !! endDate && endDate < today;

	const blockProps = useBlockProps( {
		className: `is-kind-${ kind }${ ended ? ' is-ended' : '' }`,
	} );
	const innerBlocksProps = useInnerBlocksProps(
		{ className: 'wp-block-agent-directory-promotion__body' },
		{ allowedBlocks: ALLOWED_BLOCKS, template: TEMPLATES[ kind ] }
	);

	return (
		<>
			<InspectorControls>
				<PanelBody title={ __( 'Callout', 'agent-directory' ) }>
					<SelectControl
						__next40pxDefaultSize
						__nextHasNoMarginBottom
						label={ __( 'Kind of callout', 'agent-directory' ) }
						value={ kind }
						options={ KIND_OPTIONS }
						onChange={ ( value ) =>
							setAttributes( { kind: value } )
						}
						help={ __(
							'Sets the icon and the small label above the heading. Your words stay as they are. For a different look, pick a style under Styles.',
							'agent-directory'
						) }
					/>
				</PanelBody>
				<PanelBody title={ __( 'Schedule', 'agent-directory' ) }>
					<TextControl
						__next40pxDefaultSize
						__nextHasNoMarginBottom
						type="date"
						label={ __( 'Hide after', 'agent-directory' ) }
						value={ endDate }
						min={ today }
						onChange={ ( value ) =>
							setAttributes( { endDate: value } )
						}
						help={ __(
							'Leave empty to keep showing it. The day after this date it disappears from the page on its own. It stays here in the editor, so you can update the date and reuse it.',
							'agent-directory'
						) }
					/>
					{ endDate && (
						<>
							<ToggleControl
								__nextHasNoMarginBottom
								label={ __(
									'Tell visitors when it ends',
									'agent-directory'
								) }
								checked={ showEndDate }
								onChange={ ( value ) =>
									setAttributes( { showEndDate: value } )
								}
							/>
							<Button
								variant="link"
								onClick={ () =>
									setAttributes( { endDate: '' } )
								}
							>
								{ __(
									'Remove the end date',
									'agent-directory'
								) }
							</Button>
						</>
					) }
				</PanelBody>
			</InspectorControls>

			<aside { ...blockProps }>
				{ ended && (
					<EditorNote tone="warning">
						{ sprintf(
							/* translators: %s: date. */
							__(
								'This ended on %s. Visitors no longer see it. Change or remove the date under Schedule to show it again.',
								'agent-directory'
							),
							formatDay( endDate )
						) }
					</EditorNote>
				) }
				<p className="wp-block-agent-directory-promotion__label">
					<span className="wp-block-agent-directory-promotion__icon">
						{ ICONS[ kind ] }
					</span>
					<RichText
						tagName="span"
						aria-label={ __( 'Callout label', 'agent-directory' ) }
						placeholder={ LABELS[ kind ] }
						value={ label }
						onChange={ ( value ) =>
							setAttributes( { label: value } )
						}
						allowedFormats={ [] }
						withoutInteractiveFormatting
					/>
				</p>
				<div { ...innerBlocksProps } />
				{ endDate && showEndDate && ! ended && (
					<p className="wp-block-agent-directory-promotion__ends">
						{ sprintf(
							/* translators: %s: date. */
							__( 'Ends %s', 'agent-directory' ),
							formatDay( endDate )
						) }
					</p>
				) }
			</aside>
		</>
	);
}
