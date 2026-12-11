/**
 * Analytics events for a tag manager, and a demo view that lists them.
 *
 * Every event is pushed to window.dataLayer, the list a tag manager reads.
 * The events, and where each one comes from:
 *
 * - search: a finder search whose results have landed, on page load (a
 *   link such as /find-an-agent/?q=minot) or in place (the finder's
 *   view.js dispatches `agent-directory:finder-results`). Typing that never
 *   lands is not counted.
 * - select_item: an agent chosen from finder results or from the agents on
 *   the site's search results page.
 * - contact_click: a phone, email or Get directions link for an agent, on
 *   the agent's page or on an agent card.
 * - quote_start: the first change a visitor makes to the quote form.
 * - generate_lead: a quote request the lead system accepted (the quote
 *   form's view.js dispatches `agent-directory:quote-sent`).
 *
 * No event carries anything a visitor typed into the quote form. The only
 * visitor text in any event is the finder's search words.
 *
 * Adding ?analytics=show to an address opens a small panel listing each
 * event as it fires, for demonstrations. The choice lasts for the browser
 * tab (sessionStorage); ?analytics=hide, or the panel's Close button, turns
 * it off. Visitors who never ask for it never see it, and its styles only
 * load when it opens.
 */

// Built to build/analytics/index.css, which the panel loads when it opens.
import './panel.css';

const config = window.agentDirectoryAnalytics ?? {};
const labels = config.labels ?? {};

/** sessionStorage: "open" or "tab" while the panel is on. */
const PANEL = 'larkRidgeAnalyticsPanel';
/** sessionStorage: the last events, so the panel still shows them on the next page. */
const LOG = 'larkRidgeAnalyticsLog';
const KEEP = 20;

const REGION = '[data-wp-router-region="agent-directory/finder"]';

let panel = null;

/**
 * Sends one event to the tag manager, and to the panel when it's open.
 *
 * @param {string} event  Event name.
 * @param {Object} fields Event parameters.
 */
function track( event, fields = {} ) {
	const entry = { event, ...fields };
	window.dataLayer = window.dataLayer || [];
	window.dataLayer.push( entry );
	panel?.add( entry );
}

/**
 * The agent slug from an agent page address: the last part of its path,
 * so it also works when the site lives in a subfolder.
 *
 * @param {string} href Agent page address.
 * @return {string} Slug, or ''.
 */
function slugFrom( href ) {
	try {
		return (
			new URL( href, window.location.href ).pathname
				.split( '/' )
				.filter( Boolean )
				.pop() ?? ''
		);
	} catch {
		return '';
	}
}

/* Finder searches ------------------------------------------------------ */

/**
 * One search event for the results now on the page.
 *
 * @param {string} href The address of the search.
 */
function searchLanded( href ) {
	const region = document.querySelector( REGION );
	let term = '';
	try {
		term = new URL( href, window.location.href ).searchParams.get( 'q' );
	} catch {}
	term = ( term ?? '' ).replace( /\s+/g, ' ' ).trim().slice( 0, 100 );
	if ( ! region || ! term || region.dataset.status === 'empty' ) {
		return;
	}
	const found = region.dataset.status === 'results';
	track( 'search', {
		search_term: term,
		result_mode: found ? region.dataset.mode : 'none',
		result_count: found
			? region.querySelectorAll( ':scope > .agent-finder__list > li' )
					.length
			: 0,
	} );
}

/* Clicks: choosing an agent, and contacting one ------------------------- */

const LISTS = [
	[ '.agent-finder__results', 'Agent finder' ],
	[ '.agent-matches', 'Site search' ],
];

function contactMethod( link ) {
	const href = link.getAttribute( 'href' ) ?? '';
	if ( href.startsWith( 'tel:' ) ) {
		return 'phone';
	}
	if ( href.startsWith( 'mailto:' ) ) {
		return 'email';
	}
	if (
		link.matches( '.wp-block-agent-directory-office-map__directions' ) ||
		/google\.[a-z.]+\/maps\/dir/.test( link.href )
	) {
		return 'directions';
	}
	return '';
}

function onClick( event ) {
	const link = event.target.closest?.( 'a[href]' );
	if ( ! link ) {
		return;
	}
	const card = link.closest( '.agent-card' );

	if ( card && link.closest( '.agent-card__name' ) ) {
		for ( const [ selector, name ] of LISTS ) {
			const list = card.closest( selector );
			if ( list ) {
				const cards = [ ...list.querySelectorAll( '.agent-card' ) ];
				track( 'select_item', {
					item_list_name: name,
					items: [
						{
							item_id: slugFrom( link.href ),
							index: cards.indexOf( card ) + 1,
						},
					],
				} );
				return;
			}
		}
		return;
	}

	const method = contactMethod( link );
	if ( ! method ) {
		return;
	}
	// On an agent card, the card's agent; otherwise the agent whose page this is.
	const agent = card
		? slugFrom( card.querySelector( '.agent-card__name a' )?.href ?? '' )
		: ( config.agent ?? '' );
	if ( agent ) {
		track( 'contact_click', { method, agent_slug: agent } );
	}
}

/* The quote form ------------------------------------------------------- */

let quoteStarted = false;

function onQuoteInput( event ) {
	const form = event.target.closest?.(
		'.wp-block-agent-directory-quote-form'
	);
	// The hidden spam trap is never a visitor's first step.
	if ( quoteStarted || ! form || event.target.name === 'company_website' ) {
		return;
	}
	quoteStarted = true;
	track( 'quote_start', config.agent ? { agent_slug: config.agent } : {} );
}

function onQuoteSent( { detail = {} } ) {
	const fields = {};
	const agent = detail.agentUrl ? slugFrom( detail.agentUrl ) : '';
	if ( agent ) {
		fields.agent_slug = agent;
	}
	fields.coverage = ( detail.lines ?? [] ).join( ',' );
	for ( const key of [ 'source', 'medium', 'campaign' ] ) {
		if ( detail.utm?.[ key ] ) {
			fields[ `utm_${ key }` ] = detail.utm[ key ];
		}
	}
	track( 'generate_lead', fields );
}

/* The demo panel ------------------------------------------------------- */

function storage( key, value ) {
	try {
		if ( value === undefined ) {
			return window.sessionStorage.getItem( key );
		}
		if ( value === null ) {
			window.sessionStorage.removeItem( key );
		} else {
			window.sessionStorage.setItem( key, value );
		}
	} catch {}
	return null;
}

/**
 * Whether the panel is on for this tab, and how it starts: "open" or "tab".
 *
 * @return {string} "open", "tab" or ''.
 */
function panelState() {
	const asked = new URLSearchParams( window.location.search ).get(
		'analytics'
	);
	if ( asked === 'hide' ) {
		storage( PANEL, null );
		storage( LOG, null );
		return '';
	}
	const saved = storage( PANEL );
	if ( saved === 'open' || saved === 'tab' ) {
		return saved;
	}
	if ( asked !== 'show' ) {
		return '';
	}
	// On a phone it starts as a small tab, so it never covers the page.
	const first = window.matchMedia( '(max-width: 37.5em)' ).matches
		? 'tab'
		: 'open';
	storage( PANEL, first );
	return first;
}

function el( tag, attributes = {}, text = '' ) {
	const node = document.createElement( tag );
	for ( const [ name, value ] of Object.entries( attributes ) ) {
		node.setAttribute( name, value );
	}
	if ( text ) {
		node.textContent = text;
	}
	return node;
}

/**
 * A field's value as one line: lists of items become "item_id value, index 1".
 *
 * @param {*} value Field value.
 * @return {string} The value as text.
 */
function show( value ) {
	if ( Array.isArray( value ) ) {
		return value
			.map( ( item ) =>
				item && typeof item === 'object'
					? Object.entries( item )
							.map( ( [ key, part ] ) => `${ key } ${ part }` )
							.join( ', ' )
					: String( item )
			)
			.join( '; ' );
	}
	return String( value );
}

function createPanel( opening ) {
	let log = [];
	try {
		log = JSON.parse( storage( LOG ) ?? '[]' );
	} catch {}

	const root = el( 'div', { class: 'agent-directory-analytics' } );
	const section = el( 'section', {
		class: 'agent-directory-analytics__panel',
		'aria-labelledby': 'agent-directory-analytics-title',
		id: 'agent-directory-analytics-panel',
	} );
	const head = el( 'div', { class: 'agent-directory-analytics__head' } );
	const title = el(
		'h2',
		{
			class: 'agent-directory-analytics__title',
			id: 'agent-directory-analytics-title',
		},
		labels.title
	);
	const minimize = el(
		'button',
		{
			type: 'button',
			class: 'agent-directory-analytics__button',
			'aria-expanded': 'true',
			'aria-controls': 'agent-directory-analytics-panel',
		},
		labels.minimize
	);
	const close = el(
		'button',
		{
			type: 'button',
			class: 'agent-directory-analytics__button',
			'aria-label': labels.closeLabel,
		},
		labels.close
	);
	const intro = el(
		'p',
		{ class: 'agent-directory-analytics__intro' },
		labels.intro
	);
	const empty = el(
		'p',
		{ class: 'agent-directory-analytics__empty' },
		labels.empty
	);
	const list = el( 'ol', {
		class: 'agent-directory-analytics__list',
		role: 'list',
	} );
	const tab = el( 'button', {
		type: 'button',
		class: 'agent-directory-analytics__tab',
		'aria-expanded': 'false',
		'aria-controls': 'agent-directory-analytics-panel',
	} );
	const status = el( 'p', {
		class: 'agent-directory-analytics__sr-only',
		'aria-live': 'polite',
	} );

	head.append( title, minimize, close );
	section.append( head, intro, empty, list );
	root.append( section, tab, status );

	function item( entry ) {
		const li = el( 'li', { class: 'agent-directory-analytics__event' } );
		const name = el(
			'p',
			{ class: 'agent-directory-analytics__name' },
			entry.event
		);
		const meta = [ entry.time ];
		if ( entry.page && entry.page !== window.location.pathname ) {
			meta.push( labels.onPage.replace( '%s', entry.page ) );
		}
		name.append(
			el(
				'span',
				{ class: 'agent-directory-analytics__time' },
				meta.join( ' ' )
			)
		);
		li.append( name );
		const fields = Object.entries( entry.fields );
		if ( fields.length ) {
			const dl = el( 'dl', {
				class: 'agent-directory-analytics__fields',
			} );
			for ( const [ key, value ] of fields ) {
				dl.append( el( 'dt', {}, key ), el( 'dd', {}, show( value ) ) );
			}
			li.append( dl );
		}
		return li;
	}

	function render() {
		empty.hidden = log.length > 0;
		tab.textContent = log.length
			? labels.tabLatest
					.replace( '%1$d', log.length )
					.replace( '%2$s', log[ 0 ].event )
			: labels.tab;
	}

	function setOpen( open ) {
		section.hidden = ! open;
		tab.hidden = open;
		storage( PANEL, open ? 'open' : 'tab' );
		( open ? minimize : tab ).focus();
	}

	minimize.addEventListener( 'click', () => setOpen( false ) );
	tab.addEventListener( 'click', () => setOpen( true ) );
	close.addEventListener( 'click', () => {
		storage( PANEL, null );
		storage( LOG, null );
		root.remove();
		panel = null;
	} );

	section.hidden = opening !== 'open';
	tab.hidden = opening === 'open';
	list.append( ...log.map( item ) );
	render();

	// The styles load only when the panel is on.
	if (
		config.style &&
		! document.getElementById( 'agent-directory-analytics-css' )
	) {
		document.head.append(
			el( 'link', {
				rel: 'stylesheet',
				id: 'agent-directory-analytics-css',
				href: config.style,
			} )
		);
	}
	document.body.append( root );

	return {
		add( entry ) {
			const { event, ...fields } = entry;
			const logged = {
				event,
				fields,
				time: new Date().toLocaleTimeString(),
				page: window.location.pathname,
			};
			log = [ logged, ...log ].slice( 0, KEEP );
			storage( LOG, JSON.stringify( log ) );
			list.prepend( item( logged ) );
			while ( list.children.length > KEEP ) {
				list.lastElementChild.remove();
			}
			render();
			status.textContent = labels.announce.replace( '%s', event );
		},
	};
}

/* Start ---------------------------------------------------------------- */

function start() {
	const state = panelState();
	if ( state ) {
		panel = createPanel( state );
	}
	document.addEventListener( 'click', onClick, true );
	document.addEventListener( 'input', onQuoteInput, true );
	document.addEventListener( 'change', onQuoteInput, true );
	document.addEventListener( 'agent-directory:finder-results', ( event ) =>
		searchLanded( event.detail?.href ?? window.location.href )
	);
	document.addEventListener( 'agent-directory:quote-sent', onQuoteSent );
	// A finder page opened with a search in its address already shows results.
	searchLanded( window.location.href );
}

if ( document.readyState === 'loading' ) {
	document.addEventListener( 'DOMContentLoaded', start );
} else {
	start();
}
