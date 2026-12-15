<?php
/**
 * Wires the plugin's parts to WordPress.
 *
 * @package AgentDirectory
 */

namespace AgentDirectory;

use AgentDirectory\Admin\SyncPage;
use AgentDirectory\Bindings\AgentData;
use AgentDirectory\CLI\AgentsCommand;
use AgentDirectory\Routing\Departed;
use AgentDirectory\Routing\NotFound;
use AgentDirectory\Source\AgentSource;
use AgentDirectory\Source\MockAgentSource;
use AgentDirectory\Sync\ProfileContent;

defined( 'ABSPATH' ) || exit;

final class Plugin {

	public static function boot(): void {
		add_action( 'init', array( PostType::class, 'register' ) );
		add_action( 'init', array( AgentMeta::class, 'register' ) );
		add_action( 'init', array( AgentData::class, 'register_source' ) );
		add_action( 'init', array( ProfileContent::class, 'register_pattern' ) );
		add_action( 'init', array( self::class, 'register_blocks' ) );
		add_action( 'rest_api_init', array( AgentData::class, 'register_rest_field' ) );
		add_filter( 'render_block', array( AgentData::class, 'drop_empty_bound_block' ), 10, 3 );
		add_action( 'enqueue_block_editor_assets', array( Editor::class, 'enqueue_editor' ) );
		add_action( 'enqueue_block_assets', array( Editor::class, 'enqueue_canvas' ) );

		NotFound::register();
		Departed::register();
		Search\Hooks::register();

		if ( is_admin() ) {
			SyncPage::register();
			Admin\AgentList::register();
		}

		if ( defined( 'WP_CLI' ) && WP_CLI ) {
			\WP_CLI::add_command( 'agents', AgentsCommand::class );
		}

		// Profile enrichment blocks and quote requests. After `wp agents` so it can add `wp agents setup-pages`.
		Enrichment\Enrichment::register();
		Leads\Leads::register();
		// Review flow: Notes on agents, Ready for review, review links, `wp agents seed-review`.
		Review\Review::register();
		// Meta descriptions, and structured data on agent profiles.
		Seo\Head::register();
		// Events for a tag manager (window.dataLayer), and the ?analytics=show panel.
		Analytics\Analytics::register();
		// Job openings from the HR system's job feed, and the Careers page.
		Careers\Careers::register();
		// Agents > Missed searches and Agents > Search rules: what visitors didn't find, and what the team taught the finder.
		MissedSearches\MissedSearches::register();
	}

	/**
	 * The connector to the agent system of record.
	 *
	 * This is where a real service adapter plugs in: return an AgentSource that
	 * calls the client's API (see Source\AgentSource for the contract) from the
	 * `agent_directory_source` filter, or replace the default below. Everything
	 * downstream (sync, slugs, bindings, finder) only sees AgentRecord objects.
	 */
	public static function source(): AgentSource {
		$source = apply_filters( 'agent_directory_source', null );
		if ( $source instanceof AgentSource ) {
			return $source;
		}
		return new MockAgentSource( DIR . '/data/agents.json' );
	}

	/**
	 * The agent finder page, optionally with a search query.
	 *
	 * The finder page itself is built by the theme and the finder block; this
	 * plugin only needs to know where it is, so 404s and departed agents can
	 * send people there.
	 */
	public static function finder_url( string $query = '' ): string {
		$url = apply_filters( 'agent_directory_finder_url', home_url( '/find-an-agent/' ) );
		if ( '' !== $query ) {
			$url = add_query_arg( 'q', rawurlencode( $query ), $url );
		}
		return $url;
	}

	/**
	 * Registers every block built into build/blocks/ (their sources are under src/blocks/).
	 */
	public static function register_blocks(): void {
		$manifest = DIR . '/build/blocks-manifest.php';
		if ( ! is_readable( $manifest ) || ! is_dir( DIR . '/build/blocks' ) ) {
			return;
		}
		wp_register_block_types_from_metadata_collection( DIR . '/build/blocks', $manifest );
	}

	public static function activate(): void {
		PostType::register();
		flush_rewrite_rules();
	}

	public static function deactivate(): void {
		wp_clear_scheduled_hook( MissedSearches\MissedSearches::PURGE_EVENT );
		flush_rewrite_rules();
	}
}
