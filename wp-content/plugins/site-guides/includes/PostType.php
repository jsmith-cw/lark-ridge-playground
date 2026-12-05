<?php
/**
 * The `guide` post type: task guides written in the block editor.
 *
 * Guides are not public. They have no front-end URL and are read in wp-admin
 * (Start here > a guide), edited like any page, and listed under Start here >
 * Guides.
 *
 * @package SiteGuides
 */

namespace SiteGuides;

defined( 'ABSPATH' ) || exit;

final class PostType {

	public const NAME = 'guide';

	public static function register(): void {
		add_action( 'init', array( self::class, 'register_post_type' ) );
		add_filter( 'post_row_actions', array( self::class, 'row_actions' ), 10, 2 );
		add_action( 'pre_get_posts', array( self::class, 'list_order' ) );
	}

	/**
	 * Lists guides in reading order (Order, then title) unless a column is sorted.
	 */
	public static function list_order( \WP_Query $query ): void {
		if ( ! is_admin() || ! $query->is_main_query() || self::NAME !== $query->get( 'post_type' ) || $query->get( 'orderby' ) ) {
			return;
		}
		$query->set(
			'orderby',
			array(
				'menu_order' => 'ASC',
				'title'      => 'ASC',
			)
		);
	}

	public static function register_post_type(): void {
		register_post_type(
			self::NAME,
			array(
				'labels'              => array(
					'name'               => __( 'Guides', 'site-guides' ),
					'singular_name'      => __( 'Guide', 'site-guides' ),
					'all_items'          => __( 'Guides', 'site-guides' ),
					'add_new'            => __( 'Add guide', 'site-guides' ),
					'add_new_item'       => __( 'Add guide', 'site-guides' ),
					'edit_item'          => __( 'Edit guide', 'site-guides' ),
					'new_item'           => __( 'New guide', 'site-guides' ),
					'search_items'       => __( 'Search guides', 'site-guides' ),
					'not_found'          => __( 'No guides yet.', 'site-guides' ),
					'not_found_in_trash' => __( 'No guides in the trash.', 'site-guides' ),
					'item_published'     => __( 'Guide published. It now shows on Start here.', 'site-guides' ),
					'item_updated'       => __( 'Guide updated.', 'site-guides' ),
				),
				'description'         => __( 'Short how-to guides for the people who run this site, shown on Start here.', 'site-guides' ),
				'public'              => false,
				'publicly_queryable'  => false,
				'exclude_from_search' => true,
				'show_ui'             => true,
				'show_in_menu'        => StartHere::SLUG,
				'show_in_nav_menus'   => false,
				'show_in_admin_bar'   => false,
				'show_in_rest'        => true,
				'rest_base'           => 'guides',
				'has_archive'         => false,
				'rewrite'             => false,
				'query_var'           => false,
				'map_meta_cap'        => true,
				'capability_type'     => 'post',
				'supports'            => array( 'title', 'editor', 'excerpt', 'revisions', 'page-attributes' ),
				// A new guide starts with the same shape as the built-in ones.
				'template'            => array(
					array( 'core/paragraph', array( 'placeholder' => __( 'In a sentence or two: what this guide helps someone do.', 'site-guides' ) ) ),
					array( 'core/heading', array( 'content' => __( 'Steps', 'site-guides' ) ) ),
					array(
						'core/list',
						array( 'ordered' => true ),
						array( array( 'core/list-item', array( 'placeholder' => __( 'One thing to do, starting with where to click.', 'site-guides' ) ) ) ),
					),
					array( 'core/heading', array( 'content' => __( 'What you\'ll see', 'site-guides' ) ) ),
					array( 'core/paragraph', array( 'placeholder' => __( 'What changes on the screen, so the reader knows it worked.', 'site-guides' ) ) ),
					array( 'core/heading', array( 'content' => __( 'Why it matters', 'site-guides' ) ) ),
					array( 'core/paragraph', array( 'placeholder' => __( 'The reason this is set up the way it is.', 'site-guides' ) ) ),
				),
			)
		);
	}

	/**
	 * Adds "Read" to each guide in the list, since guides have no public page.
	 *
	 * @param array<string, string> $actions Row actions.
	 * @param \WP_Post              $post    The guide.
	 * @return array<string, string>
	 */
	public static function row_actions( array $actions, \WP_Post $post ): array {
		if ( self::NAME !== $post->post_type || 'trash' === $post->post_status ) {
			return $actions;
		}
		$read = sprintf(
			'<a href="%s" aria-label="%s">%s</a>',
			esc_url( Reader::url( $post ) ),
			/* translators: %s: guide title. */
			esc_attr( sprintf( __( 'Read “%s”', 'site-guides' ), get_the_title( $post ) ) ),
			esc_html__( 'Read', 'site-guides' )
		);
		return array( 'read' => $read ) + $actions;
	}

	/**
	 * Published guides in reading order.
	 *
	 * @return \WP_Post[]
	 */
	public static function published(): array {
		return get_posts(
			array(
				'post_type'      => self::NAME,
				'post_status'    => 'publish',
				'posts_per_page' => 50,
				'orderby'        => array(
					'menu_order' => 'ASC',
					'title'      => 'ASC',
				),
			)
		);
	}
}
