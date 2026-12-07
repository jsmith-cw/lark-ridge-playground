/**
 * The profile section patterns (Quick facts, Client stories and the rest), as
 * the editor knows them, for the legacy "Add to this profile" block. New
 * profiles get the Section Sets plugin's box instead, which also does the
 * Previous and Next section buttons.
 */
import { useMemo } from '@wordpress/element';
import { useSelect } from '@wordpress/data';
import { store as blockEditorStore } from '@wordpress/block-editor';

// Matches ProfileSections::CATEGORY in PHP.
export const CATEGORY = 'agent-profile-sections';

/**
 * The profile section patterns allowed at a spot, in registration order.
 *
 * @param {string} rootClientId Parent block of the spot.
 */
export function useProfileSections( rootClientId ) {
	const allowed = useSelect(
		( select ) =>
			// Core's own source for the inserter's pattern list.
			select( blockEditorStore ).__experimentalGetAllowedPatterns(
				rootClientId
			),
		[ rootClientId ]
	);
	return useMemo(
		() =>
			( allowed || [] ).filter( ( pattern ) =>
				pattern.categories?.includes( CATEGORY )
			),
		[ allowed ]
	);
}
