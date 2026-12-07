<?php
/**
 * Pages for lines of business, each with a filtered finder.
 *
 * @package AgentDirectory
 */

namespace AgentDirectory\Search;

defined( 'ABSPATH' ) || exit;

/**
 * The header's Home and auto and Business links need pages. On
 * `agent_directory_setup_pages` (fired by `wp agents setup-pages`), this
 * creates each page below if nothing is at its URL: the same title tile as
 * Find an agent, with an introduction and the finder docked on it, set to
 * show only agents who write that page's lines. Editors change the lines in
 * the finder's Which agents setting. Business, with few agents, also lists
 * them all before a search (the List agents before a search setting); Home
 * and auto would list nearly everyone, so it starts with the search. Like Find an agent, the pages use the
 * Lark Ridge theme's Find an agent template, which leaves out the page title
 * at the top because the tile holds it.
 *
 * Existing pages are never changed, and a page in the trash is left alone.
 * Farm and ranch isn't here: that page is the draft reviewed in the demo
 * (`wp agents seed-review`), from the theme's Farm and ranch starter.
 */
final class LinePages {

	/**
	 * @return array<string, array{title: string, intro: string, lines: string[], list: bool}> Keyed by page slug.
	 */
	public static function pages(): array {
		return array(
			'home-and-auto' => array(
				'title' => __( 'Home and auto insurance', 'agent-directory' ),
				'intro' => __( 'Your house, your cars and what’s in them, insured by an agent who lives nearby. Search by town or ZIP code to find one who writes home or auto.', 'agent-directory' ),
				'lines' => array( 'auto', 'home' ),
				'list'  => false,
			),
			'business'      => array(
				'title' => __( 'Business insurance', 'agent-directory' ),
				'intro' => __( 'From Main Street shops to trucking outfits, Lark Ridge agents insure businesses across North Dakota. Fewer of them write business coverage, so a search reaches farther to find one near you.', 'agent-directory' ),
				'lines' => array( 'business' ),
				'list'  => true,
			),
		);
	}

	/**
	 * Runs on agent_directory_setup_pages.
	 */
	public static function setup(): void {
		// The theme's no-title template for pages that start with a title tile, when the theme has it.
		$template = get_block_template( get_stylesheet() . '//page-find-an-agent' ) ? 'page-find-an-agent' : '';

		foreach ( self::pages() as $slug => $page ) {
			$existing = get_page_by_path( $slug, OBJECT, 'page' );
			if ( $existing && 'trash' !== $existing->post_status ) {
				/* translators: 1: page title, 2: page ID. */
				self::report( sprintf( __( 'The %1$s page (ID %2$d) already exists; unchanged.', 'agent-directory' ), $page['title'], $existing->ID ) );
				continue;
			}
			$id = FinderPage::save(
				array(
					'post_type'    => 'page',
					'post_status'  => 'publish',
					'post_title'   => $page['title'],
					'post_name'    => $slug,
					'post_content' => FinderPage::starting_content( $page['intro'], $page['lines'], $page['list'] ),
					'meta_input'   => $template ? array( '_wp_page_template' => $template ) : array(),
				)
			);
			if ( is_wp_error( $id ) ) {
				self::report( $id->get_error_message(), true );
				continue;
			}
			/* translators: 1: page title, 2: page ID, 3: URL path. */
			self::report( sprintf( __( 'Created the %1$s page (ID %2$d) at /%3$s/ with a finder for its lines of business.', 'agent-directory' ), $page['title'], $id, $slug ) );
		}
	}

	private static function report( string $message, bool $warn = false ): void {
		if ( defined( 'WP_CLI' ) && WP_CLI ) {
			$warn ? \WP_CLI::warning( $message ) : \WP_CLI::log( $message );
		}
	}
}
