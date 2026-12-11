<?php
/**
 * Profile enrichment: the block category, editor data for the rating block, and two
 * front-end touches on the profile layout (an initials photo, an About section that
 * prints nothing while empty).
 *
 * @package AgentDirectory
 */

namespace AgentDirectory\Enrichment;

use AgentDirectory\Bindings\AgentData;
use AgentDirectory\PostType;
use AgentDirectory\Sync\ProfileContent;

defined( 'ABSPATH' ) || exit;

final class Enrichment {

	public static function register(): void {
		add_filter( 'render_block_core/post-featured-image', array( self::class, 'initials_fallback' ), 10, 3 );
		add_filter( 'render_block_core/group', array( self::class, 'skip_empty_section' ), 10, 2 );
		add_action( 'enqueue_block_editor_assets', array( self::class, 'editor_data' ) );
		add_filter( 'block_categories_all', array( self::class, 'block_category' ) );
		add_action( 'init', array( ProfileSections::class, 'register' ) );
		// Demo content: a filled-in Find us online section on Karen Ostlie's profile, on `wp agents setup-pages`.
		add_action( 'agent_directory_setup_pages', array( DemoSections::class, 'setup' ), 30, 0 );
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
	 * An agent with no photo yet shows their initials in the header's photo
	 * spot, like Our team does, so a profile looks finished without one.
	 * Setting a featured image replaces it. Front end only: the editor shows
	 * core's "set featured image" placeholder instead.
	 *
	 * @param string    $content  Rendered block, empty when there is no featured image.
	 * @param array     $block    Parsed block.
	 * @param \WP_Block $instance Block instance.
	 */
	public static function initials_fallback( string $content, array $block, \WP_Block $instance ): string {
		$post_id = (int) ( $instance->context['postId'] ?? 0 );
		if ( '' !== trim( $content ) || ! $post_id || PostType::NAME !== get_post_type( $post_id ) ) {
			return $content;
		}
		$name     = AgentData::values( $post_id )['agent_display_name'];
		$words    = preg_split( '/\s+/', $name, -1, PREG_SPLIT_NO_EMPTY );
		$initials = $words ? mb_strtoupper( mb_substr( $words[0], 0, 1 ) . ( count( $words ) > 1 ? mb_substr( end( $words ), 0, 1 ) : '' ) ) : '';
		if ( '' === $initials ) {
			return $content;
		}
		$attrs = $block['attrs'] ?? array();
		$style = '';
		foreach ( array( 'width', 'height' ) as $side ) {
			if ( ! empty( $attrs[ $side ] ) && preg_match( '/^[0-9.]+(px|rem|em|%|vw)$/', (string) $attrs[ $side ] ) ) {
				$style .= "{$side}:{$attrs[ $side ]};";
			}
		}
		return sprintf(
			'<figure class="wp-block-post-featured-image agent-directory-initials"%s><span aria-hidden="true">%s</span></figure>',
			'' !== $style ? ' style="' . esc_attr( $style ) . '"' : '',
			esc_html( $initials )
		);
	}

	/**
	 * The profile's "About the agent" section prints nothing until it holds
	 * something to show (a bio, a promotion, a rating, a team), so a bare
	 * profile goes straight from the header to the office map. Empty
	 * paragraphs inside it are dropped too, so they add no gap.
	 *
	 * @param string $content Rendered group.
	 * @param array  $block   Parsed block.
	 */
	public static function skip_empty_section( string $content, array $block ): string {
		$classes = ' ' . ( $block['attrs']['className'] ?? '' ) . ' ';
		if ( ! str_contains( $classes, ' ' . ProfileContent::CONTENT_CLASS . ' ' ) ) {
			return $content;
		}
		$content = (string) preg_replace( '#<p(\s[^>]*)?>\s*</p>\s*#', '', $content );
		if ( '' === trim( wp_strip_all_tags( $content ) ) && ! preg_match( '#<(img|svg|iframe|video)\b#i', $content ) ) {
			return '';
		}
		return $content;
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
