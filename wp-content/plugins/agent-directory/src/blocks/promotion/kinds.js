/**
 * The three kinds of callout: their icon, default label and starting content.
 * render.php has the same labels and icons for the front end.
 */
import { __ } from '@wordpress/i18n';

const ICON_PROPS = {
	xmlns: 'http://www.w3.org/2000/svg',
	viewBox: '0 0 24 24',
	width: 24,
	height: 24,
	fill: 'none',
	stroke: 'currentColor',
	strokeWidth: 1.75,
	strokeLinecap: 'round',
	strokeLinejoin: 'round',
	'aria-hidden': true,
	focusable: false,
};

export const ICONS = {
	// A stalk of wheat.
	promotion: (
		<svg { ...ICON_PROPS }>
			<path d="M12 22V9" />
			<path d="M12 13c-2.5 0-4-1.6-4-4 2.5 0 4 1.6 4 4Zm0 0c2.5 0 4-1.6 4-4-2.5 0-4 1.6-4 4Z" />
			<path d="M12 9c-2.5 0-4-1.6-4-4 2.5 0 4 1.6 4 4Zm0 0c2.5 0 4-1.6 4-4-2.5 0-4 1.6-4 4Z" />
			<path d="M12 17c-2.5 0-4-1.6-4-4 2.5 0 4 1.6 4 4Zm0 0c2.5 0 4-1.6 4-4-2.5 0-4 1.6-4 4Z" />
		</svg>
	),
	// A briefcase.
	hiring: (
		<svg { ...ICON_PROPS }>
			<rect x="3" y="7" width="18" height="13" rx="2" />
			<path d="M9 7V5a2 2 0 0 1 2-2h2a2 2 0 0 1 2 2v2M3 13h18" />
		</svg>
	),
	// A calendar.
	event: (
		<svg { ...ICON_PROPS }>
			<rect x="3" y="5" width="18" height="16" rx="2" />
			<path d="M3 10h18M8 3v4M16 3v4" />
		</svg>
	),
};

export const LABELS = {
	promotion: __( 'Farm and ranch promotion', 'agent-directory' ),
	hiring: __( 'Now hiring', 'agent-directory' ),
	event: __( 'Community event', 'agent-directory' ),
};

export const KIND_OPTIONS = [
	{ value: 'promotion', label: __( 'Promotion', 'agent-directory' ) },
	{ value: 'hiring', label: __( 'Now hiring', 'agent-directory' ) },
	{ value: 'event', label: __( 'Event', 'agent-directory' ) },
];

const heading = ( content ) => [
	'core/heading',
	{ level: 2, fontSize: 'large', content },
];
const paragraph = ( content ) => [ 'core/paragraph', { content } ];

/** Starting content for each kind. Editors rewrite all of it. */
export const TEMPLATES = {
	promotion: [
		heading(
			__( 'Bundle the farm, the house and the pickup', 'agent-directory' )
		),
		paragraph(
			__(
				'Talk through your whole operation with someone who knows ag, and see what you could save by bundling.',
				'agent-directory'
			)
		),
		[
			'agent-directory/quote-button',
			{
				text: __( 'Get a farm and ranch quote', 'agent-directory' ),
				line: 'farm-ranch',
			},
		],
	],
	// A getter, so the Careers page address (added to the editor by
	// includes/Careers/Careers.php) is read when the block is inserted.
	get hiring() {
		const careers = window.agentDirectoryCareers?.pageUrl;
		return [
			heading( __( 'Join our office', 'agent-directory' ) ),
			paragraph(
				__(
					'We are hiring a customer service representative. Full time, in the office, with training provided.',
					'agent-directory'
				)
			),
			[
				'core/buttons',
				{},
				[
					[
						'core/button',
						{
							text: __(
								'Email us about the job',
								'agent-directory'
							),
							metadata: {
								name: __(
									'Email the agent (from agent system)',
									'agent-directory'
								),
								bindings: {
									url: {
										source: 'agent-directory/agent-data',
										args: { key: 'agent_email_link' },
									},
								},
							},
						},
					],
					// Every open job at Lark Ridge, when the site has a Careers page.
					...( careers
						? [
								[
									'core/button',
									{
										text: __(
											'See all Lark Ridge jobs',
											'agent-directory'
										),
										url: careers,
										className: 'is-style-text',
									},
								],
							]
						: [] ),
				],
			],
		];
	},
	event: [
		heading( __( 'Customer appreciation lunch', 'agent-directory' ) ),
		paragraph(
			__(
				'Stop by the office for lunch on us, and bring a neighbor. Saturday from 11 to 1.',
				'agent-directory'
			)
		),
	],
};

export const ALLOWED_BLOCKS = [
	'core/heading',
	'core/paragraph',
	'core/list',
	'core/image',
	'core/buttons',
	'agent-directory/quote-button',
];
