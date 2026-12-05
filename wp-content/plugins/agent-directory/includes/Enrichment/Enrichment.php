<?php
/**
 * Profile enrichment: starting blocks for new agents and editor data for the blocks.
 *
 * @package AgentDirectory
 */

namespace AgentDirectory\Enrichment;

use AgentDirectory\Source\AgentRecord;

defined( 'ABSPATH' ) || exit;

final class Enrichment {

	public static function register(): void {
		add_filter( 'agent_directory_initial_content', array( self::class, 'initial_content' ), 10, 2 );
		add_action( 'enqueue_block_editor_assets', array( self::class, 'editor_data' ) );
		add_filter( 'block_categories_all', array( self::class, 'block_category' ) );
	}

	/**
	 * One inserter group, "Agent profile", for the plugin's blocks.
	 *
	 * @param array[] $categories Registered categories.
	 */
	public static function block_category( array $categories ): array {
		if ( in_array( 'agent-directory', array_column( $categories, 'slug' ), true ) ) {
			return $categories;
		}
		$categories[] = array(
			'slug'  => 'agent-directory',
			'title' => __( 'Agent profile', 'agent-directory' ),
			'icon'  => null,
		);
		return $categories;
	}

	/**
	 * What a newly synced agent starts with after the synced details and intro:
	 * a Get a quote button and the office map. The promotion, rating and team are
	 * left for Marketing to add, so every profile doesn't look the same and the
	 * demo can show them being added.
	 *
	 * Runs only when the sync first creates the agent. After that the content
	 * is Marketing's, and a sync never changes it.
	 *
	 * @param string      $markup Starting content so far.
	 * @param AgentRecord $record The new agent.
	 */
	public static function initial_content( string $markup, AgentRecord $record ): string { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed -- Same default for every agent today.
		return $markup
			. "\n\n<!-- wp:agent-directory/quote-button /-->"
			. "\n\n<!-- wp:agent-directory/office-map /-->";
	}

	/**
	 * Gives the Google rating block the sample ratings, so the editor preview
	 * matches the front end without a request per block.
	 */
	public static function editor_data(): void {
		$handle = generate_block_asset_handle( 'agent-directory/google-rating', 'editorScript' );
		if ( ! wp_script_is( $handle, 'registered' ) ) {
			return;
		}
		wp_add_inline_script(
			$handle,
			'window.agentDirectoryRatings = ' . wp_json_encode( (object) Ratings::all() ) . ';',
			'before'
		);
	}
}
