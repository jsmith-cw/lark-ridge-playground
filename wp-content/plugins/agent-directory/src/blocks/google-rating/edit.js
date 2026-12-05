import { InspectorControls, useBlockProps } from '@wordpress/block-editor';
import { PanelBody, ToggleControl } from '@wordpress/components';
import { __, _n, sprintf } from '@wordpress/i18n';

import { EditorNote } from '../shared/editor-note';
import { useAgent } from '../shared/use-agent';

/** What templates and landing pages preview, where there's no agent. */
const SAMPLE = { rating: 4.8, review_count: 126 };

/**
 * Same markup as render.php.
 *
 * @param {Object}  props           Component props.
 * @param {number}  props.rating    Stars, 0 to 5.
 * @param {number}  props.count     Number of reviews.
 * @param {boolean} props.showCount Whether to show the number of reviews.
 */
export function Rating( { rating, count, showCount } ) {
	const value = Number( rating ).toFixed( 1 );
	return (
		<div className="wp-block-agent-directory-google-rating__badge">
			<p className="wp-block-agent-directory-google-rating__score">
				<span className="wp-block-agent-directory-google-rating__number">
					{ value }
				</span>
				<span
					className="wp-block-agent-directory-google-rating__stars"
					style={ {
						'--agent-directory-rating': `${ ( rating / 5 ) * 100 }%`,
					} }
					aria-hidden="true"
				>
					★★★★★
				</span>
				<span className="agent-directory-visually-hidden">
					{ __( 'out of 5 stars', 'agent-directory' ) }
				</span>
			</p>
			<p className="wp-block-agent-directory-google-rating__meta">
				{ showCount
					? sprintf(
							/* translators: %s: number of reviews. */
							_n(
								'Google rating, %s review',
								'Google rating, %s reviews',
								count,
								'agent-directory'
							),
							count.toLocaleString()
						)
					: __( 'Google rating', 'agent-directory' ) }
			</p>
		</div>
	);
}

export default function Edit( { attributes, setAttributes, context } ) {
	const { showCount } = attributes;
	const agent = useAgent( context );
	const ratings = window.agentDirectoryRatings ?? {};
	const profileId = agent?.meta?.agent_gbp_id ?? '';
	const rating = agent ? ratings[ profileId ] : SAMPLE;
	const blockProps = useBlockProps();

	const controls = (
		<InspectorControls>
			<PanelBody title={ __( 'Rating', 'agent-directory' ) }>
				<ToggleControl
					__nextHasNoMarginBottom
					label={ __(
						'Show the number of reviews',
						'agent-directory'
					) }
					checked={ showCount }
					onChange={ ( value ) =>
						setAttributes( { showCount: value } )
					}
				/>
				<p>
					{ __(
						"The rating comes from the agent's Google Business Profile, matched by the profile ID in the agent system. It updates on its own; there is nothing to type.",
						'agent-directory'
					) }
				</p>
			</PanelBody>
		</InspectorControls>
	);

	if ( agent && ! rating ) {
		return (
			<div { ...blockProps }>
				{ controls }
				<EditorNote tone="warning">
					{ profileId
						? __(
								"No Google rating found for this agent's profile yet, so visitors won't see this block. It appears on its own once there are reviews.",
								'agent-directory'
							)
						: __(
								"This agent has no Google Business Profile ID in the agent system, so visitors won't see this block.",
								'agent-directory'
							) }
				</EditorNote>
			</div>
		);
	}

	return (
		<div { ...blockProps }>
			{ controls }
			<span className="agent-directory-sample-badge">
				{ agent
					? __( 'Sample data', 'agent-directory' )
					: __(
							"Sample: shows the agent's own rating",
							'agent-directory'
						) }
			</span>
			<Rating
				rating={ rating.rating }
				count={ rating.review_count }
				showCount={ showCount }
			/>
		</div>
	);
}
