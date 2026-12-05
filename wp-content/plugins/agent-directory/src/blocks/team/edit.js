import {
	InnerBlocks,
	InspectorControls,
	RichText,
	store as blockEditorStore,
	useBlockProps,
	useInnerBlocksProps,
} from '@wordpress/block-editor';
import { PanelBody, ToggleControl } from '@wordpress/components';
import { useSelect } from '@wordpress/data';
import { __, sprintf } from '@wordpress/i18n';

import { EditorNote } from '../shared/editor-note';

/** More than this and the section stops being easy to scan. */
export const MAX_PEOPLE = 10;

const TEMPLATE = [
	[ 'agent-directory/team-member', {} ],
	[ 'agent-directory/team-member', {} ],
];

export default function Edit( { attributes, setAttributes, clientId } ) {
	const { heading, intro, showPhones } = attributes;
	const count = useSelect(
		( select ) => select( blockEditorStore ).getBlockCount( clientId ),
		[ clientId ]
	);
	const full = count >= MAX_PEOPLE;

	const blockProps = useBlockProps();
	const innerBlocksProps = useInnerBlocksProps(
		{ className: 'wp-block-agent-directory-team__grid' },
		{
			template: TEMPLATE,
			orientation: 'horizontal',
			renderAppender: full ? false : InnerBlocks.ButtonBlockAppender,
		}
	);

	return (
		<>
			<InspectorControls>
				<PanelBody title={ __( 'Team', 'agent-directory' ) }>
					<ToggleControl
						__nextHasNoMarginBottom
						label={ __( 'Show phone numbers', 'agent-directory' ) }
						checked={ showPhones }
						onChange={ ( value ) =>
							setAttributes( { showPhones: value } )
						}
						help={ __(
							'Turn off to list names and roles only, for example when everyone shares the office line.',
							'agent-directory'
						) }
					/>
					<p>
						{ sprintf(
							/* translators: 1: people now, 2: the most allowed. */
							__(
								'%1$d of %2$d people. Use the + button after the last card to add someone, and drag cards to reorder them.',
								'agent-directory'
							),
							count,
							MAX_PEOPLE
						) }
					</p>
				</PanelBody>
			</InspectorControls>
			<section { ...blockProps }>
				<RichText
					tagName="h2"
					className="wp-block-agent-directory-team__heading"
					aria-label={ __( 'Team heading', 'agent-directory' ) }
					placeholder={ __( 'Our team', 'agent-directory' ) }
					value={ heading }
					onChange={ ( value ) =>
						setAttributes( { heading: value } )
					}
					allowedFormats={ [] }
					withoutInteractiveFormatting
				/>
				<RichText
					tagName="p"
					className="wp-block-agent-directory-team__intro"
					aria-label={ __( 'Team introduction', 'agent-directory' ) }
					placeholder={ __(
						'Add a sentence about the team (optional)',
						'agent-directory'
					) }
					value={ intro }
					onChange={ ( value ) => setAttributes( { intro: value } ) }
					allowedFormats={ [
						'core/bold',
						'core/italic',
						'core/link',
					] }
				/>
				<div { ...innerBlocksProps } />
				{ full && (
					<EditorNote>
						{ sprintf(
							/* translators: %d: the most people allowed. */
							__(
								"That's %d people, the most this section holds.",
								'agent-directory'
							),
							MAX_PEOPLE
						) }
					</EditorNote>
				) }
			</section>
		</>
	);
}
