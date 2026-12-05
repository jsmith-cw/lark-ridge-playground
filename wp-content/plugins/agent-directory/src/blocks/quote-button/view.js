/**
 * Copies the page's UTM tags onto Get a quote links, so a visitor who
 * arrived from a campaign keeps its tags when they go to the quote page.
 * Tags already on the link win.
 */
const KEYS = [ 'source', 'medium', 'campaign', 'term', 'content' ];
const here = new URLSearchParams( window.location.search );

if ( KEYS.some( ( key ) => here.has( `utm_${ key }` ) ) ) {
	document
		.querySelectorAll( 'a[data-agent-directory-quote-link]' )
		.forEach( ( link ) => {
			const url = new URL( link.href, window.location.href );
			KEYS.forEach( ( key ) => {
				const value = here.get( `utm_${ key }` );
				if ( value && ! url.searchParams.has( `utm_${ key }` ) ) {
					url.searchParams.set( `utm_${ key }`, value );
				}
			} );
			link.href = url.toString();
		} );
}
