/**
 * Quote request form: steps, attribution fields and submission.
 *
 * Attribution, filled in when the form loads:
 * - agent: from ?agent_id= in the link (the server already put it in the form).
 * - UTM tags: from this page's address, or else from where the visit started.
 * - referring page: the page that linked here (document.referrer).
 * - landing page: the first page of this visit, noted by the plugin's
 *   first-touch script in sessionStorage; this page if there isn't one.
 */
import {
	getContext,
	getElement,
	store,
	withSyncEvent,
} from '@wordpress/interactivity';

const STEPS = [ 'coverage', 'contact', 'review' ];
const UTM = [ 'source', 'medium', 'campaign', 'term', 'content' ];
const FIRST_TOUCH = 'larkRidgeFirstTouch';

function firstTouch() {
	try {
		return JSON.parse( window.sessionStorage.getItem( FIRST_TOUCH ) ) ?? {};
	} catch {
		return {};
	}
}

function show( context, step ) {
	context.step = step;
	for ( const key of [ ...STEPS, 'done' ] ) {
		context.show[ key ] = key === step;
	}
	for ( const key of STEPS ) {
		context.current[ key ] = key === step ? 'step' : null;
	}
	context.moved = true;
}

/**
 * Checks the fields in one step and points the visitor at the first problem.
 *
 * @param {HTMLFormElement} form    The quote form.
 * @param {string}          step    coverage, contact or review.
 * @param {Object}          context Block context, for messages.
 * @return {boolean} Whether the step is complete.
 */
function validStep( form, step, context ) {
	const fieldset = form.querySelector( `[data-step="${ step }"]` );
	if ( step === 'coverage' ) {
		const boxes = [ ...fieldset.querySelectorAll( 'input[name="lines"]' ) ];
		const any = boxes.some( ( box ) => box.checked );
		boxes[ 0 ]?.setCustomValidity( any ? '' : context.messages.chooseLine );
	}
	for ( const field of fieldset.querySelectorAll(
		'input, textarea, select'
	) ) {
		if ( field.type !== 'hidden' && ! field.checkValidity() ) {
			field.reportValidity();
			field.focus();
			return false;
		}
	}
	return true;
}

function campaignLabel( attribution ) {
	return UTM.map( ( key ) => attribution[ `utm_${ key }` ] )
		.filter( Boolean )
		.join( ' / ' );
}

/**
 * What the review step shows, from the form as it stands.
 *
 * @param {HTMLFormElement} form    The quote form.
 * @param {Object}          context Block context.
 */
function fillReview( form, context ) {
	const data = new FormData( form );
	const contactWays = {
		email: context.messages.byEmail,
		phone: context.messages.byPhone,
		text: context.messages.byText,
	};
	context.review.coverage = data
		.getAll( 'lines' )
		.map( ( line ) => context.lineLabels[ line ] ?? line )
		.join( ', ' );
	context.review.zip = data.get( 'zip' );
	context.review.name =
		`${ data.get( 'first_name' ) } ${ data.get( 'last_name' ) }`.trim();
	context.review.contact = [
		data.get( 'email' ),
		data.get( 'phone' ),
		contactWays[ data.get( 'preferred_contact' ) ],
	]
		.filter( Boolean )
		.join( ', ' );
	context.review.agent = context.hasAgent
		? context.agentName
		: context.messages.matched;
	context.review.campaign = campaignLabel( context.attribution );
}

function advance( context, form ) {
	if ( ! validStep( form, context.step, context ) ) {
		return;
	}
	const index = STEPS.indexOf( context.step );
	if ( STEPS[ index + 1 ] === 'review' ) {
		fillReview( form, context );
	}
	show( context, STEPS[ index + 1 ] );
}

function requestBody( form ) {
	const data = new FormData( form );
	const utm = {};
	for ( const key of UTM ) {
		utm[ key ] = data.get( `utm_${ key }` ) ?? '';
	}
	return {
		lines: data.getAll( 'lines' ),
		zip: data.get( 'zip' ),
		first_name: data.get( 'first_name' ),
		last_name: data.get( 'last_name' ),
		email: data.get( 'email' ),
		phone: data.get( 'phone' ),
		preferred_contact: data.get( 'preferred_contact' ),
		message: data.get( 'message' ),
		consent: data.get( 'consent' ) === 'yes',
		agent: data.get( 'agent' ),
		utm,
		referring_page: data.get( 'referring_page' ),
		landing_page: data.get( 'landing_page' ),
		quote_page: data.get( 'quote_page' ),
		company_website: data.get( 'company_website' ),
	};
}

/**
 * Turns the server's answer into what the confirmation shows.
 *
 * @param {Object} context  Block context, for messages.
 * @param {Object} response The endpoint's JSON.
 * @param {Object} body     What was sent.
 */
function confirmation( context, response, body ) {
	const { routing, lead, receipt } = response;
	const agent = routing.agent;
	const attribution = lead.attribution;
	const none = context.messages.none;
	const utm = UTM.map( ( key ) => attribution.utm[ key ] )
		.filter( Boolean )
		.join( ' / ' );

	return {
		heading: context.messages.thanks.replace( '%s', body.first_name ),
		hasAgent: !! agent,
		agentName: agent?.name ?? '',
		agentTown: agent?.towns ?? '',
		agentPhone: agent?.phone ?? '',
		agentPhoneTo: agent?.phone_link ?? '',
		agentProfile: agent?.profile_url ?? '',
		summary: routing.summary,
		steps: routing.steps,
		pool: routing.pool,
		hasPool: routing.pool.length > 0,
		credit: [
			{
				label: context.messages.creditAgent,
				value: attribution.agent_source_id ?? none,
			},
			{ label: context.messages.creditUtm, value: utm || none },
			{
				label: context.messages.creditRef,
				value: attribution.referring_page ?? none,
			},
			{
				label: context.messages.creditLand,
				value: attribution.landing_page ?? none,
			},
			{
				label: context.messages.creditQuote,
				value: attribution.quote_page ?? none,
			},
		],
		reference: receipt.reference,
		destination: receipt.destination,
		note: `${ receipt.note } (${ receipt.reference })`,
	};
}

/**
 * A readable message from a REST error.
 *
 * @param {Object} json     The error response.
 * @param {string} fallback Message when there's nothing better.
 */
function errorMessage( json, fallback ) {
	const params = json?.data?.params;
	if ( params && typeof params === 'object' ) {
		const first = Object.values( params )[ 0 ];
		if ( first ) {
			return first;
		}
	}
	return json?.message || fallback;
}

store( 'agent-directory/quote-form', {
	actions: {
		next() {
			const context = getContext();
			advance( context, getElement().ref.closest( 'form' ) );
		},
		back() {
			const context = getContext();
			const index = STEPS.indexOf( context.step );
			context.error = '';
			show( context, STEPS[ Math.max( 0, index - 1 ) ] );
		},
		clearAgent() {
			const context = getContext();
			const form = getElement().ref.closest( 'form' );
			context.agentId = '';
			context.hasAgent = false;
			// The button is gone once hidden; continue from the first choice.
			window.requestAnimationFrame( () =>
				form.querySelector( 'input[name="lines"]' )?.focus()
			);
		},
		clearLinesError() {
			const { ref } = getElement();
			ref.querySelector( 'input[name="lines"]' )?.setCustomValidity( '' );
		},
		submit: withSyncEvent( function* ( event ) {
			event.preventDefault();
			const context = getContext();
			const form = event.target;

			// Enter in an earlier step moves on rather than sending.
			if ( context.step !== 'review' ) {
				advance( context, form );
				return;
			}
			if ( context.busy || ! validStep( form, 'review', context ) ) {
				return;
			}

			context.busy = true;
			context.error = '';
			const body = requestBody( form );
			try {
				const response = yield window.fetch( context.endpoint, {
					method: 'POST',
					credentials: 'same-origin',
					// No X-WP-Nonce: the route is public, and this page can be
					// served from a cache long after a nonce would expire, which
					// core rejects with a 403 even for logged-out visitors.
					headers: {
						'Content-Type': 'application/json',
					},
					body: JSON.stringify( body ),
				} );
				const json = yield response.json().catch( () => ( {} ) );
				if ( ! response.ok ) {
					throw new Error(
						errorMessage( json, context.messages.failed )
					);
				}
				context.result = confirmation( context, json, body );
				context.payloadJson = JSON.stringify( json.lead, null, 2 );
				show( context, 'done' );
				// For the analytics script (includes/Analytics): what was asked for, never who asked.
				document.dispatchEvent(
					new CustomEvent( 'agent-directory:quote-sent', {
						detail: {
							lines: body.lines,
							utm: body.utm,
							agentUrl: json.routing?.agent?.profile_url ?? '',
						},
					} )
				);
			} catch ( error ) {
				context.error = error.message || context.messages.failed;
			} finally {
				context.busy = false;
			}
		} ),
	},
	callbacks: {
		init() {
			const context = getContext();
			const touch = firstTouch();
			const here = new URLSearchParams( window.location.search );
			const fromLink = UTM.some( ( key ) => here.get( `utm_${ key }` ) );

			for ( const key of UTM ) {
				context.attribution[ `utm_${ key }` ] = (
					( fromLink
						? here.get( `utm_${ key }` )
						: touch.utm?.[ key ] ) ?? ''
				).slice( 0, 200 );
			}
			context.attribution.referring_page =
				document.referrer || touch.referrer || '';
			context.attribution.landing_page = withoutReviewKey(
				touch.landing_page || window.location.href
			);
			context.attribution.quote_page = withoutReviewKey(
				window.location.href
			);
		},
		// After a step change, put focus on the new step's heading so keyboard
		// and screen reader users start at the top of it.
		focusStep() {
			const context = getContext();
			const step = context.step;
			if ( ! context.moved ) {
				return;
			}
			const { ref } = getElement();
			const target =
				step === 'done'
					? ref.querySelector(
							'.wp-block-agent-directory-quote-form__done .wp-block-agent-directory-quote-form__step-heading'
						)
					: ref.querySelector(
							`[data-step="${ step }"] .wp-block-agent-directory-quote-form__step-heading`
						);
			target?.focus();
		},
	},
} );

/**
 * A page address without a review link's key, so a reviewer's working
 * review link never travels with a quote request to the lead system.
 *
 * @param {string} href Page address.
 * @return {string} The address without ?review_key=.
 */
function withoutReviewKey( href ) {
	try {
		const url = new URL( href );
		url.searchParams.delete( 'review_key' );
		return url.href;
	} catch {
		return href;
	}
}
