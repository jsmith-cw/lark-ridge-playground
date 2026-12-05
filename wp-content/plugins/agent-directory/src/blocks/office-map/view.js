/**
 * Office map: loads the street map only when a visitor asks for it.
 */
import { getContext, getElement, store } from '@wordpress/interactivity';

store( 'agent-directory/office-map', {
	actions: {
		load() {
			const context = getContext();
			context.src = context.url;
			context.loaded = true;
		},
	},
	callbacks: {
		// Move focus to the map once it's shown, since the button that had focus is gone.
		focusMap() {
			const context = getContext();
			if ( context.loaded ) {
				getElement().ref?.focus();
			}
		},
	},
} );
