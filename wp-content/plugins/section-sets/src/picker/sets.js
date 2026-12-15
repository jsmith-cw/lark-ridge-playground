/**
 * Section sets as the editor knows them, for the "Add a section" box.
 *
 * A set is a pattern category declared with the `section_sets` PHP filter
 * (see includes/Sets.php). Its sections are whatever core lists in that
 * category: theme and plugin patterns, and patterns a content manager filed
 * under it in Site Editor > Patterns.
 */
import { __, sprintf } from '@wordpress/i18n';
import { useMemo } from '@wordpress/element';
import { useSelect } from '@wordpress/data';
import { cloneBlock, createBlock, parse } from '@wordpress/blocks';
import { store as blockEditorStore } from '@wordpress/block-editor';
import { store as coreStore } from '@wordpress/core-data';
import { store as editorStore } from '@wordpress/editor';

/** @type {Array<{category: string, label: string, title: string, instructions: string}>} */
export const SETS = window.sectionSets || [];

export const getSet = ( category ) =>
	SETS.find( ( set ) => set.category === category );

// Patterns made in the Site Editor carry a numeric post ID; theme and plugin
// patterns don't.
const isUserPattern = ( pattern ) => typeof pattern.id === 'number';

// A user pattern is synced unless its sync status says "unsynced" (core
// stores an empty status for synced ones).
export const isSyncedPattern = ( pattern ) =>
	isUserPattern( pattern ) && pattern.syncStatus !== 'unsynced';

// A registered pattern from the REST list, with its blocks parsed once, on
// first use, like the ones core's allowed-pattern list hands out.
const withBlocks = new WeakMap();
const parsed = ( pattern ) => {
	if ( ! withBlocks.has( pattern ) ) {
		let blocks;
		withBlocks.set( pattern, {
			...pattern,
			get blocks() {
				blocks ??= parse( pattern.content, {
					__unstableSkipMigrationLogs: true,
				} );
				return blocks;
			},
		} );
	}
	return withBlocks.get( pattern );
};

/**
 * The patterns in one set, allowed at a spot: theme and plugin patterns first,
 * in registration order, then the content team's, so the designed sections
 * keep their order. Core lists the content team's first. Synced patterns are
 * included, with "(synced)" in their title, since editing one changes it
 * everywhere it's used.
 *
 * @param {string} category     The set's pattern category slug.
 * @param {string} rootClientId Parent block of the spot.
 */
export function useSetSections( category, rootClientId ) {
	const allowed = useSelect(
		( select ) =>
			category
				? // Core's own source for the inserter's pattern list.
					select( blockEditorStore ).__experimentalGetAllowedPatterns(
						rootClientId
					)
				: null,
		[ category, rootClientId ]
	);
	// With "Show template" on, core filters patterns by the template's post
	// type (wp_template), not the post being edited, so sections registered
	// for one post type (the agent profile set) drop out of the list above.
	// The REST list of registered patterns isn't filtered that way, so the
	// box adds back the set's patterns meant for the post being edited.
	const { registered, postType } = useSelect(
		( select ) =>
			category
				? {
						registered: select( coreStore ).getBlockPatterns(),
						postType: select( editorStore ).getCurrentPostType(),
					}
				: {},
		[ category ]
	);
	return useMemo( () => {
		const inSet = ( allowed || [] ).filter( ( pattern ) =>
			pattern.categories?.includes( category )
		);
		const designed = inSet.filter(
			( pattern ) => ! isUserPattern( pattern )
		);
		const byName = new Map(
			designed.map( ( pattern ) => [ pattern.name, pattern ] )
		);
		// Registration order, from the REST list, with core's own entry when
		// it allowed the pattern; then any it allowed that the list lacks.
		const ordered = ( registered || [] )
			.filter( ( pattern ) => pattern.categories?.includes( category ) )
			.map( ( pattern ) => {
				if ( byName.has( pattern.name ) ) {
					return byName.get( pattern.name );
				}
				const forThisPost =
					pattern.inserter !== false &&
					Array.isArray( pattern.postTypes ) &&
					pattern.postTypes.includes( postType );
				return forThisPost ? parsed( pattern ) : null;
			} )
			.filter( Boolean );
		const listed = new Set( ordered.map( ( pattern ) => pattern.name ) );
		return [
			...ordered,
			...designed.filter( ( pattern ) => ! listed.has( pattern.name ) ),
			...inSet.filter( isUserPattern ),
		].map( ( pattern ) =>
			isSyncedPattern( pattern )
				? {
						...pattern,
						title: sprintf(
							/* translators: %s: pattern name. */
							__( '%s (synced)', 'section-sets' ),
							pattern.title
						),
						description: __(
							'Synced: editing it changes it on every page that uses it.',
							'section-sets'
						),
					}
				: pattern
		);
	}, [ allowed, category, registered, postType ] );
}

/**
 * The blocks to place for a pattern. A synced pattern is placed as a
 * reference to it, as core's inserter does; any other is copied.
 *
 * @param {Object} pattern A pattern from useSetSections().
 */
export const blocksFor = ( pattern ) =>
	isSyncedPattern( pattern )
		? [ createBlock( 'core/block', { ref: pattern.id } ) ]
		: pattern.blocks.map( ( block ) => cloneBlock( block ) );
