<?php
/**
 * The `agent` post type.
 *
 * @package AgentDirectory
 */

namespace AgentDirectory;

defined( 'ABSPATH' ) || exit;

final class PostType {

	public const NAME = 'agent';

	public static function register(): void {
		register_post_type(
			self::NAME,
			array(
				'labels'          => array(
					'name'               => __( 'Agents', 'agent-directory' ),
					'singular_name'      => __( 'Agent', 'agent-directory' ),
					'menu_name'          => __( 'Agents', 'agent-directory' ),
					'all_items'          => __( 'All agents', 'agent-directory' ),
					'edit_item'          => __( 'Edit agent profile', 'agent-directory' ),
					'view_item'          => __( 'View agent profile', 'agent-directory' ),
					'search_items'       => __( 'Search agents', 'agent-directory' ),
					'not_found'          => __( 'No agents yet. Run a sync from Agents > Sync.', 'agent-directory' ),
					'not_found_in_trash' => __( 'No agents in the trash.', 'agent-directory' ),
					'item_published'     => __( 'Agent profile published.', 'agent-directory' ),
					'item_updated'       => __( 'Agent profile updated.', 'agent-directory' ),
				),
				'description'     => __( 'Local agents, synced from the agent system of record.', 'agent-directory' ),
				'public'          => true,
				'show_in_rest'    => true,
				'rest_base'       => 'agents',
				'menu_icon'       => 'dashicons-id-alt',
				'menu_position'   => 20,
				// The finder page replaces the archive.
				'has_archive'     => false,
				'rewrite'         => array(
					'slug'       => 'agents',
					'with_front' => false,
				),
				// custom-fields is required for registered meta to appear in REST.
				'supports'        => array( 'title', 'editor', 'revisions', 'custom-fields', 'thumbnail' ),
				// Agents come from the system of record, so there is no "Add New":
				// a profile only exists once the sync has created it.
				'capability_type' => 'post',
				'map_meta_cap'    => true,
				'capabilities'    => array(
					'create_posts' => 'do_not_allow',
				),
			)
		);
	}
}
