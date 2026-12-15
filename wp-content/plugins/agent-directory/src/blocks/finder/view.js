/**
 * Agent finder block: in-place search.
 *
 * The server renders every state (see render.php). Here, a new search asks
 * the Interactivity API router to fetch the finder page for that search and
 * swap in its results region, which also updates the address bar, so every
 * search keeps a shareable URL and Back works. Without JavaScript the form
 * simply submits and the page reloads with the same results.
 *
 * Results fetched while the visitor is still typing carry the
 * X-Agent-Finder-Typing header, so the server doesn't log a half-typed
 * word ("Far" on the way to Fargo) as a missed search (see
 * includes/MissedSearches). Pressing Search on results that typing brought
 * in fetches them once more without the header, so the finished search counts.
 */
import { store, getContext, getElement } from '@wordpress/interactivity';

const REGION = '[data-wp-router-region="agent-directory/finder"]';
const TYPING_DELAY = 350;

let typingTimer;
let latest = 0;
// The address the results show, or are on their way to showing. Compared
// with each new search instead of the address bar, which the router only
// updates once a page arrives: typing "Far", then back to "" before Far's
// results land, must still ask for "" so Far's late results don't win.
let current = window.location.href;
// Addresses whose results were fetched while typing, and not yet searched for.
const typed = new Set();

const { state } = store( 'agent-directory/finder', {
	state: {
		busy: false,
		announcement: '',
	},
	actions: {
		submit( event ) {
			event.preventDefault();
			window.clearTimeout( typingTimer );
			search( urlFromForm( event.target ), { replace: false } );
		},

		type( event ) {
			const { live } = getContext();
			if ( ! live ) {
				return;
			}
			const form = event.target.form;
			window.clearTimeout( typingTimer );
			// Typing replaces the history entry instead of adding one per letter.
			typingTimer = window.setTimeout(
				() =>
					search( urlFromForm( form ), {
						replace: true,
						typing: true,
					} ),
				TYPING_DELAY
			);
		},

		changeRadius( event ) {
			const form = event.target.form;
			if ( ! field( form, 'q' )?.value.trim() ) {
				return;
			}
			// Distance only changes town and ZIP code results. After a name
			// search, keep the choice for the next place search without
			// running a search (and adding a history entry) that changes nothing.
			const mode = document.querySelector( REGION )?.dataset.mode;
			if ( mode !== 'place' && mode !== 'departed' ) {
				return;
			}
			window.clearTimeout( typingTimer );
			search( urlFromForm( form ), { replace: false } );
		},

		changeLine( event ) {
			const form = event.target.form;
			// With nothing typed, keep the choice for the next search, unless
			// this finder lists its agents before a search: then list again.
			const mode = document.querySelector( REGION )?.dataset.mode;
			if ( ! field( form, 'q' )?.value.trim() && mode !== 'list' ) {
				return;
			}
			window.clearTimeout( typingTimer );
			search( urlFromForm( form ), { replace: false } );
		},

		// Links inside the results, such as "Agents near Bismarck" for a misspelled town.
		follow( event ) {
			if (
				event.button !== 0 ||
				event.metaKey ||
				event.ctrlKey ||
				event.shiftKey ||
				event.altKey
			) {
				return;
			}
			event.preventDefault();
			const { ref } = getElement();
			const url = new URL( ref.href );
			syncFields( url );
			search( url.href, { replace: false, focusSummary: true } );
		},
	},
	callbacks: {
		// Back and Forward: the router restores the results; this restores the form.
		syncFromUrl() {
			current = window.location.href;
			syncFields( new URL( window.location.href ) );
			// The router restores the results after this runs; then take
			// their line of business, as after any search.
			window.setTimeout( syncLine, 0 );
		},
	},
} );

function field( form, name ) {
	return form?.elements.namedItem( name );
}

function finderForm() {
	return document.querySelector( '.agent-finder__form' );
}

/**
 * Sets the form's line of business (the Coverage menu, or a hidden field
 * when the menu is off) from the results on screen (data-line, from
 * render.php). A search that is itself a line of business ("farm and ranch")
 * becomes the filter there, so the menu shows it and the next town or name
 * typed stays within that line. The form is outside the region the router
 * swaps, so it has to be told.
 */
function syncLine() {
	const line = field( finderForm(), 'line' );
	const region = document.querySelector( REGION );
	const value = region?.dataset.line;
	if ( ! line || undefined === value ) {
		return;
	}
	// A combination the menu doesn't list yet, such as a search for "home and auto".
	if ( line.options && ! [ ...line.options ].some( ( o ) => o.value === value ) ) {
		line.add( new Option( region.dataset.lineLabel || value, value ), 1 );
	}
	line.value = value;
}

function urlFromForm( form ) {
	const url = new URL( form.action, window.location.href );
	// Keep the page's own address (?page_id= on a draft, ?review_key= on a
	// review copy) and replace only the search.
	[ 'q', 'radius', 'line' ].forEach( ( key ) =>
		url.searchParams.delete( key )
	);
	const query = field( form, 'q' )?.value.trim() ?? '';
	const radius = field( form, 'radius' )?.value;
	// A line of business filter from the URL (or "all"), kept for every search.
	const line = field( form, 'line' )?.value ?? '';
	const { defaultRadius } = JSON.parse(
		form.closest( '[data-wp-context]' )?.dataset.wpContext ?? '{}'
	);
	if ( query ) {
		url.searchParams.set( 'q', query );
	}
	if ( query && radius && Number( radius ) !== Number( defaultRadius ) ) {
		url.searchParams.set( 'radius', radius );
	}
	if ( line ) {
		url.searchParams.set( 'line', line );
	}
	return url.href;
}

function syncFields( url ) {
	const form = finderForm();
	const input = field( form, 'q' );
	const select = field( form, 'radius' );
	const line = field( form, 'line' );
	if ( input ) {
		input.value = url.searchParams.get( 'q' ) ?? '';
	}
	if ( line ) {
		line.value = url.searchParams.get( 'line' ) ?? '';
	}
	if ( select ) {
		const { defaultRadius } = JSON.parse(
			form.closest( '[data-wp-context]' )?.dataset.wpContext ?? '{}'
		);
		select.value = url.searchParams.get( 'radius' ) ?? String( defaultRadius );
	}
}

/**
 * Fetches a finder page while the visitor is still typing, marked so the
 * server doesn't count it as a finished search.
 *
 * @param {string} href The search's address.
 * @return {Promise<string>} The page's HTML.
 */
async function fetchWhileTyping( href ) {
	const response = await window.fetch( href, {
		headers: { 'X-Agent-Finder-Typing': '1' },
	} );
	const type = response.headers.get( 'content-type' ) ?? '';
	if ( ! response.ok || ! type.includes( 'text/html' ) ) {
		throw new Error( 'Not a finder page' );
	}
	return response.text();
}

async function search(
	href,
	{ replace, focusSummary = false, typing = false }
) {
	// A search for results that typing already brought in: fetch them again,
	// unmarked, so the server counts the finished search once.
	const recount = ! typing && typed.has( href );
	if ( href === current && ! focusSummary && ! recount ) {
		return;
	}
	current = href;
	const id = ++latest;
	state.busy = true;
	try {
		const { actions: router } = await import(
			'@wordpress/interactivity-router'
		);
		const options = { replace, screenReaderAnnouncement: false };
		if ( recount ) {
			options.force = true;
			typed.delete( href );
		} else if ( typing && ! typed.has( href ) ) {
			// The router uses this HTML instead of fetching the page itself.
			options.html = await fetchWhileTyping( href );
			options.force = true;
			typed.add( href );
		}
		await router.navigate( href, options );
	} catch ( error ) {
		// If in-place navigation fails for any reason, load the page normally.
		window.location.assign( href );
		return;
	}
	if ( id !== latest ) {
		return; // A newer search is on its way; let it speak.
	}
	state.busy = false;
	syncLine();
	const region = document.querySelector( REGION );
	const summary = region?.querySelector( '[data-finder-summary]' );
	// A recount brings back the results already on screen: nothing new to track or announce.
	if ( ! recount ) {
		// For the analytics script (includes/Analytics): this search's results have landed.
		document.dispatchEvent(
			new CustomEvent( 'agent-directory:finder-results', {
				detail: { href },
			} )
		);
		const text = region?.dataset.announce?.trim() ?? '';
		// Repeat announcements must differ, or screen readers stay silent.
		state.announcement = text === state.announcement ? `${ text } ` : text;
	}
	if ( focusSummary && summary ) {
		summary.focus();
	}
}
