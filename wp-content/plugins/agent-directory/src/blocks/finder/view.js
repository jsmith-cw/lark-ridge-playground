/**
 * Agent finder block: in-place search.
 *
 * The server renders every state (see render.php). Here, a new search asks
 * the Interactivity API router to fetch the finder page for that search and
 * swap in its results region, which also updates the address bar, so every
 * search keeps a shareable URL and Back works. Without JavaScript the form
 * simply submits and the page reloads with the same results.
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
				() => search( urlFromForm( form ), { replace: true } ),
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
		},
	},
} );

function field( form, name ) {
	return form?.elements.namedItem( name );
}

function finderForm() {
	return document.querySelector( '.agent-finder__form' );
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

async function search( href, { replace, focusSummary = false } ) {
	if ( href === current && ! focusSummary ) {
		return;
	}
	current = href;
	const id = ++latest;
	state.busy = true;
	try {
		const { actions: router } = await import(
			'@wordpress/interactivity-router'
		);
		await router.navigate( href, {
			replace,
			screenReaderAnnouncement: false,
		} );
	} catch ( error ) {
		// If in-place navigation fails for any reason, load the page normally.
		window.location.assign( href );
		return;
	}
	if ( id !== latest ) {
		return; // A newer search is on its way; let it speak.
	}
	state.busy = false;
	// For the analytics script (includes/Analytics): this search's results have landed.
	document.dispatchEvent(
		new CustomEvent( 'agent-directory:finder-results', {
			detail: { href },
		} )
	);

	const region = document.querySelector( REGION );
	const summary = region?.querySelector( '[data-finder-summary]' );
	const text = region?.dataset.announce?.trim() ?? '';
	// Repeat announcements must differ, or screen readers stay silent.
	state.announcement =
		text === state.announcement ? `${ text } ` : text;
	if ( focusSummary && summary ) {
		summary.focus();
	}
}
