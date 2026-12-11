<?php
/**
 * Wires the finder's search to WordPress: REST, WP-CLI, robots, caching, and the site search.
 *
 * @package AgentDirectory
 */

namespace AgentDirectory\Search;


defined( 'ABSPATH' ) || exit;

final class Hooks {

	public const REST_NAMESPACE = 'agent-directory/v1';

	public static function register(): void {
		add_action( 'rest_api_init', array( self::class, 'register_route' ) );
		add_filter( 'wp_robots', array( self::class, 'noindex_searches' ) );
		add_action( 'template_redirect', array( self::class, 'no_cache_finder_pages' ) );
		add_action( 'pre_get_posts', array( self::class, 'site_search_without_agents' ) );
		// Fired by `wp agents setup-pages`: put the finder block on the Find an agent page.
		add_action( 'agent_directory_setup_pages', array( FinderPage::class, 'setup' ), 10, 0 );
		// And the Home and auto and Business pages, each with a filtered finder.
		add_action( 'agent_directory_setup_pages', array( LinePages::class, 'setup' ), 20, 0 );

		if ( defined( 'WP_CLI' ) && WP_CLI ) {
			// Added under the `wp agents` command, which WP-CLI attaches once that exists.
			\WP_CLI::add_command( 'agents search', array( SearchCommand::class, 'search' ) );
			\WP_CLI::add_command( 'agents search-check', array( SearchCommand::class, 'check' ) );
		}
	}

	/**
	 * GET /wp-json/agent-directory/v1/search?q=justin&radius=25&line=farm-ranch
	 * (&list=1 lists every agent the finder shows when q is empty)
	 *
	 * Public and read-only: the same answer the finder block renders.
	 */
	public static function register_route(): void {
		register_rest_route(
			self::REST_NAMESPACE,
			'/search',
			array(
				'methods'             => \WP_REST_Server::READABLE,
				'permission_callback' => '__return_true',
				'callback'            => static fn( \WP_REST_Request $request ) => rest_ensure_response(
					Finder::instance()->search( (string) $request['q'], (int) $request['radius'], Finder::lines( (string) $request['line'] ), (bool) $request['list'] )
				),
				'args'                => array(
					'q'      => array(
						'description'       => __( 'An agent name, a town, or a ZIP code.', 'agent-directory' ),
						'type'              => 'string',
						'default'           => '',
						// Its own sanitizer skips core's type check, so check the type
						// here: ?q[]=x would otherwise reach clean_query() and fatal.
						'validate_callback' => 'rest_validate_request_arg',
						'sanitize_callback' => array( Finder::class, 'clean_query' ),
					),
					'radius' => array(
						'description' => __( 'Miles from a town or ZIP code.', 'agent-directory' ),
						'type'        => 'integer',
						'enum'        => Finder::RADIUS_OPTIONS,
						'default'     => Finder::DEFAULT_RADIUS,
					),
					'line'   => array(
						'description' => __( 'Only agents who write these lines of business, comma-separated: auto, home, farm-ranch, crop, business, life. Town and ZIP searches only.', 'agent-directory' ),
						'type'        => 'string',
						'default'     => '',
					),
					'list'   => array(
						'description' => __( 'With an empty search, list every agent the finder shows (by last name) instead of nothing.', 'agent-directory' ),
						'type'        => 'boolean',
						'default'     => false,
					),
				),
			)
		);
	}

	/**
	 * Search result URLs (/find-an-agent/?q=..., or ?q= on any other page
	 * with a finder, such as /business/) stay out of search engines: each
	 * agent's canonical page is /agents/{name}, and the pages themselves
	 * (without ?q=) stay indexable.
	 *
	 * @param array $robots Robots directives.
	 */
	public static function noindex_searches( array $robots ): array {
		if ( ! isset( $_GET['q'] ) || ! is_page() ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only check.
			return $robots;
		}
		if ( has_block( 'agent-directory/finder', get_queried_object_id() ) ) {
			$robots['noindex'] = true;
			$robots['follow']  = true;
		}
		return $robots;
	}

	/**
	 * Pages with the finder block are never cached, by browsers or a CDN.
	 *
	 * A search swaps the results in from a fetch of the results page, and
	 * the Interactivity router brings that page's stylesheets with it. With
	 * Pantheon's default (public, max-age of a week, sent at send_headers
	 * before the page is known), the fetch could come from a cached copy
	 * made before a deploy, whose old styles then replaced the current ones
	 * and broke the layout. Core's no-cache headers replace
	 * Pantheon's here. Searches always run PHP; with one finder page and a
	 * few dozen agents that costs nothing that matters.
	 *
	 * Detects the block in the page's own content, which is where
	 * `wp agents setup-pages` puts it. A finder placed in a template or a
	 * synced pattern isn't seen.
	 */
	public static function no_cache_finder_pages(): void {
		if ( is_singular() && has_block( 'agent-directory/finder', get_queried_object_id() ) ) {
			nocache_headers();
		}
		// Site search results too: their Agent matches section changes after a
		// sync, which purges nothing, and Pantheon's default would keep a
		// search for a week, with an agent who has since left.
		if ( is_search() ) {
			nocache_headers();
		}
	}

	/**
	 * The site's search results (/?s=) leave agents out of the main list.
	 * The search template's Agent matches block lists them instead, found
	 * by the finder's rules: core search matches words in a profile's stored
	 * content (so "quote" finds every agent) and not its towns or ZIP codes.
	 * Front end only; a search that asks for a post type keeps it.
	 *
	 * @param \WP_Query $query The query about to run.
	 */
	public static function site_search_without_agents( \WP_Query $query ): void {
		if ( is_admin() || ! $query->is_main_query() || ! $query->is_search() ) {
			return;
		}
		$type = $query->get( 'post_type' );
		if ( '' !== $type && 'any' !== $type ) {
			return;
		}
		$types = get_post_types( array( 'exclude_from_search' => false ) );
		unset( $types[ \AgentDirectory\PostType::NAME ] );
		$query->set( 'post_type', array_values( $types ) );
	}
}
