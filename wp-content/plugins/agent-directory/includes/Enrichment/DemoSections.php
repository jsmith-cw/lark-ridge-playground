<?php
/**
 * Demo content: profile sections already placed on one agent's profile.
 *
 * @package AgentDirectory
 */

namespace AgentDirectory\Enrichment;

use AgentDirectory\PostType;
use AgentDirectory\Search\FinderPage;
use WP_Block_Patterns_Registry;

defined( 'ABSPATH' ) || exit;

/**
 * Places a filled-in Find us online section on Karen Ostlie's profile, so the
 * demo can show one without anyone pasting links first. Runs on
 * agent_directory_setup_pages (fired by `wp agents setup-pages`), after the
 * agents are synced.
 *
 * The section is the registered pattern, with Karen's links in place of the
 * placeholders, saved the way core saves a pattern placed from the "Add to
 * this profile" box: just above the box, with the pattern's name and category
 * in its metadata, so it edits as a content-only section and takes Previous
 * and Next.
 *
 * Like the sync, this adds and never takes back: it runs once per profile,
 * recorded in post meta, so if Marketing removes or changes the section, a
 * later run leaves the profile alone. Nothing else in the content is changed,
 * and the save makes a revision like any other edit.
 */
final class DemoSections {

	/** The demo agent. */
	public const AGENT = 'karen-ostlie';

	public const PATTERN = 'agent-directory/profile-find-us-online';

	/** Set once the section has been placed, so it's never placed twice. */
	public const DONE_META = '_agent_directory_demo_find_us_online';

	/**
	 * Karen's links, by service. Placeholders on the reserved .example domain:
	 * there are no real pages to link to.
	 */
	private const LINKS = array(
		'facebook'  => 'https://www.facebook.example/karenostlieinsurance',
		'instagram' => 'https://www.instagram.example/karenostlieinsurance',
		'linkedin'  => 'https://www.linkedin.example/in/karen-ostlie',
		'youtube'   => 'https://www.youtube.example/@karenostlieinsurance',
	);

	/**
	 * Runs on agent_directory_setup_pages.
	 *
	 * @return string What happened: added, unchanged or skipped.
	 */
	public static function setup(): string {
		$posts = get_posts(
			array(
				'post_type'      => PostType::NAME,
				'name'           => self::AGENT,
				'post_status'    => array( 'publish', 'draft', 'pending', 'private', 'future' ),
				'posts_per_page' => 1,
				'no_found_rows'  => true,
			)
		);
		if ( ! $posts ) {
			/* translators: %s: agent slug. */
			return self::report( 'skipped', sprintf( __( 'No agent profile at /agents/%s/ yet, so no Find us online section was placed. Sync the agents, then run this again.', 'agent-directory' ), self::AGENT ), true );
		}
		$post = $posts[0];

		if ( get_post_meta( $post->ID, self::DONE_META, true ) ) {
			/* translators: %d: post ID. */
			return self::report( 'unchanged', sprintf( __( 'Karen Ostlie’s profile (ID %d) already had its Find us online section placed once. Left unchanged.', 'agent-directory' ), $post->ID ) );
		}

		$section = self::section();
		if ( null === $section ) {
			return self::report( 'skipped', __( 'The Find us online pattern isn’t registered, so no section was placed.', 'agent-directory' ), true );
		}

		$blocks = parse_blocks( $post->post_content );
		if ( ! self::insert( $blocks, $section ) ) {
			/* translators: %d: post ID. */
			return self::report( 'skipped', sprintf( __( 'Karen Ostlie’s profile (ID %d) has no About the agent section to place Find us online in. Left unchanged.', 'agent-directory' ), $post->ID ), true );
		}

		$id = FinderPage::save(
			array(
				'ID'           => $post->ID,
				'post_content' => serialize_blocks( $blocks ),
			)
		);
		if ( is_wp_error( $id ) ) {
			return self::report( 'skipped', $id->get_error_message(), true );
		}
		update_post_meta( $post->ID, self::DONE_META, gmdate( 'Y-m-d H:i:s' ) );

		/* translators: %d: post ID. */
		return self::report( 'added', sprintf( __( 'Placed a Find us online section on Karen Ostlie’s profile (ID %d), above the Add to this profile box.', 'agent-directory' ), $post->ID ) );
	}

	/**
	 * The pattern as a placed section: Karen's links, and the metadata core
	 * saves when a pattern is inserted.
	 *
	 * @return array|null Parsed block, or null if the pattern isn't registered.
	 */
	private static function section(): ?array {
		$pattern = WP_Block_Patterns_Registry::get_instance()->get_registered( self::PATTERN );
		if ( ! $pattern ) {
			return null;
		}
		$blocks = array_values(
			array_filter( parse_blocks( $pattern['content'] ), static fn( $block ) => null !== $block['blockName'] )
		);
		if ( ! $blocks ) {
			return null;
		}
		$section = $blocks[0];

		$section['attrs']['metadata'] = array_merge(
			(array) ( $section['attrs']['metadata'] ?? array() ),
			array(
				'categories'  => array( ProfileSections::CATEGORY ),
				'patternName' => self::PATTERN,
			)
		);
		self::fill_links( $section );
		return $section;
	}

	/**
	 * Swaps the placeholder addresses for Karen's, by service.
	 *
	 * @param array $block Parsed block, changed in place.
	 */
	private static function fill_links( array &$block ): void {
		if ( 'core/social-link' === $block['blockName'] && isset( self::LINKS[ $block['attrs']['service'] ?? '' ] ) ) {
			$block['attrs']['url'] = self::LINKS[ $block['attrs']['service'] ];
		}
		foreach ( $block['innerBlocks'] as &$inner ) {
			self::fill_links( $inner );
		}
	}

	/**
	 * Puts the section just above the "Add to this profile" box, where a click
	 * in the box puts it; or, if the box was removed, at the end of the About
	 * the agent column.
	 *
	 * @param array[] $blocks  Parsed blocks, changed in place.
	 * @param array   $section Parsed block to insert.
	 * @return bool Whether it was inserted.
	 */
	private static function insert( array &$blocks, array $section ): bool {
		foreach ( $blocks as &$block ) {
			if ( 'core/group' !== $block['blockName'] ) {
				continue;
			}
			if ( 'About the agent column' === ( $block['attrs']['metadata']['name'] ?? '' ) ) {
				$at = count( $block['innerBlocks'] );
				foreach ( $block['innerBlocks'] as $index => $inner ) {
					if ( 'section-sets/picker' === $inner['blockName'] ) {
						$at = $index;
						break;
					}
				}
				self::insert_inner( $block, $at, $section );
				return true;
			}
			if ( self::insert( $block['innerBlocks'], $section ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Inserts an inner block at a position, keeping the parent's innerContent
	 * (its markup between inner blocks) in step, so serialize_blocks() writes
	 * the parent's own markup back unchanged.
	 *
	 * @param array $parent  Parsed block, changed in place.
	 * @param int   $at      Index among its inner blocks.
	 * @param array $section Parsed block to insert.
	 */
	private static function insert_inner( array &$parent, int $at, array $section ): void {
		// innerContent holds the parent's own markup, with null where each inner block goes.
		if ( $at >= count( $parent['innerBlocks'] ) ) {
			// At the end: before the parent's closing markup.
			$closing = array_pop( $parent['innerContent'] );
			array_push( $parent['innerContent'], "\n\n", null, $closing );
		} else {
			$seen = 0;
			foreach ( $parent['innerContent'] as $index => $chunk ) {
				if ( null !== $chunk ) {
					continue;
				}
				if ( $seen === $at ) {
					array_splice( $parent['innerContent'], $index, 0, array( null, "\n\n" ) );
					break;
				}
				++$seen;
			}
		}
		array_splice( $parent['innerBlocks'], $at, 0, array( $section ) );
	}

	private static function report( string $outcome, string $message, bool $warn = false ): string {
		if ( defined( 'WP_CLI' ) && WP_CLI ) {
			$warn ? \WP_CLI::warning( $message ) : \WP_CLI::log( $message );
		}
		return $outcome;
	}
}
