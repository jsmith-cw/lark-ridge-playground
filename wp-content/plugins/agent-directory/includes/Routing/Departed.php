<?php
/**
 * What a departed agent's profile does.
 *
 * @package AgentDirectory
 */

namespace AgentDirectory\Routing;

use AgentDirectory\Bindings\AgentData;
use AgentDirectory\Plugin;
use AgentDirectory\PostType;
use AgentDirectory\Search\Finder;
use AgentDirectory\Sync\ProfileContent;

defined( 'ABSPATH' ) || exit;

/**
 * A departed agent keeps their URL, so bookmarks, printed cards and search
 * results still land somewhere useful. We don't know why an agent is gone,
 * so the page only says there is no current listing for them, and links to
 * the finder's search for their name, which lists agents near their former
 * office (see Search\Finder). The page keeps the agent's name but prints no
 * way to reach them or their office: no phone, email, office address, hours,
 * map or Get a quote button. It is marked noindex and left out of the
 * sitemap, so search engines drop it over time. Marketing can still
 * unpublish the profile whenever they choose.
 */
final class Departed {

	/** Blocks a departed profile leaves out: the quote button, the office map (addresses and hours) and Our team (phone numbers). */
	private const HIDDEN_BLOCKS = array( 'agent-directory/quote-button', 'agent-directory/office-map', 'agent-directory/team' );

	/** Agent data keys a departed profile leaves out, wherever a block is bound to them. */
	private const HIDDEN_KEYS = array( 'agent_phone', 'agent_phone_display', 'agent_phone_link', 'agent_email', 'agent_email_link', 'agent_primary_office_address', 'agent_primary_office_hours' );

	/** The profile's contact bar and Visit the office section, which hold nothing else once the above are gone. */
	private const HIDDEN_CLASSES = array( ProfileContent::CONTACT_CLASS, ProfileContent::OFFICE_CLASS );

	public static function register(): void {
		add_filter( 'render_block_core/post-content', array( self::class, 'notice' ), 10, 3 );
		add_filter( 'render_block', array( self::class, 'hide_contact' ), 10, 3 );
		add_filter( 'rest_prepare_' . PostType::NAME, array( self::class, 'rest' ), 10, 2 );
		add_filter( 'wp_robots', array( self::class, 'robots' ) );
		add_filter( 'wp_sitemaps_posts_query_args', array( self::class, 'sitemap' ), 10, 2 );
	}

	public static function is_departed( int $post_id ): bool {
		return PostType::NAME === get_post_type( $post_id ) && 'departed' === get_post_meta( $post_id, 'agent_status', true );
	}

	/**
	 * Puts the notice above the profile's content.
	 *
	 * @param string    $html     Rendered post content.
	 * @param array     $block    Parsed block.
	 * @param \WP_Block $instance Block instance.
	 */
	public static function notice( $html, $block, $instance ) {
		$post_id = (int) ( $instance->context['postId'] ?? 0 );
		if ( ! $post_id || ! self::is_departed( $post_id ) ) {
			return $html;
		}

		$values = AgentData::values( $post_id );
		$office = ( (array) get_post_meta( $post_id, 'agent_offices', true ) )[0] ?? array();
		$zip    = (string) ( $office['zip'] ?? '' );
		$city   = (string) ( $office['city'] ?? '' );

		// Search the agent's name, so this link and a name search show the same
		// answer. If the name finds someone else (an active agent with the same
		// name), search the former office's ZIP code instead.
		$query  = $values['agent_display_name'];
		$answer = Finder::instance()->search( $query );
		if ( ( $answer['departed']['source_id'] ?? '' ) !== $values['agent_source_id'] ) {
			$query = $zip;
		}

		$notice = sprintf(
			'<div class="agent-directory-departed" role="status"><p><strong>%1$s</strong> <a href="%2$s">%3$s</a></p></div>',
			esc_html(
				/* translators: %s: agent name. */
				sprintf( __( 'We couldn’t find a current listing for %s.', 'agent-directory' ), $values['agent_display_name'] )
			),
			esc_url( Plugin::finder_url( $query ) ),
			esc_html(
				'' !== $city
					/* translators: %s: town. */
					? sprintf( __( 'Find an agent near %s', 'agent-directory' ), $city )
					: __( 'Find an agent', 'agent-directory' )
			)
		);

		return $notice . $html;
	}

	/**
	 * On a departed agent's profile, drops every block that shows a way to
	 * reach the agent or their office (see the constants above).
	 *
	 * Keyed on the agent the block belongs to, not the page being shown, so
	 * the same blocks rendered anywhere else (the REST API's rendered
	 * content, for one) leave the contact details out too.
	 *
	 * @param string         $html     Rendered block.
	 * @param array          $block    Parsed block.
	 * @param \WP_Block|null $instance Block instance.
	 */
	public static function hide_contact( $html, $block, $instance = null ) {
		$post_id = (int) ( $instance->context['postId'] ?? 0 );
		if ( ! $post_id && is_singular( PostType::NAME ) ) {
			$post_id = (int) get_queried_object_id();
		}
		if ( '' === $html || ! $post_id || ! self::is_departed( $post_id ) ) {
			return $html;
		}
		if ( in_array( $block['blockName'] ?? '', self::HIDDEN_BLOCKS, true ) ) {
			return '';
		}
		$classes = ' ' . ( $block['attrs']['className'] ?? '' ) . ' ';
		foreach ( self::HIDDEN_CLASSES as $class ) {
			if ( str_contains( $classes, ' ' . $class . ' ' ) ) {
				return '';
			}
		}
		foreach ( (array) ( $block['attrs']['metadata']['bindings'] ?? array() ) as $binding ) {
			if ( AgentData::SOURCE === ( $binding['source'] ?? '' ) && in_array( $binding['args']['key'] ?? '', self::HIDDEN_KEYS, true ) ) {
				return '';
			}
		}
		return $html;
	}

	/** Synced fields a departed agent's REST response leaves out for people who can't edit the agent. */
	private const HIDDEN_REST_META = array( 'agent_email', 'agent_phone', 'agent_offices' );

	/**
	 * Leaves a departed agent's contact details out of the REST API too, so
	 * the data matches the page. Editors still get everything.
	 *
	 * @param \WP_REST_Response $response Response.
	 * @param \WP_Post          $post     Agent post.
	 */
	public static function rest( $response, $post ) {
		if ( ! self::is_departed( $post->ID ) || current_user_can( 'edit_post', $post->ID ) ) {
			return $response;
		}
		$data = $response->get_data();
		foreach ( self::HIDDEN_REST_META as $key ) {
			unset( $data['meta'][ $key ] );
		}
		if ( isset( $data['agent_data'] ) ) {
			$agent_data = (array) $data['agent_data'];
			foreach ( array_merge( self::HIDDEN_KEYS, array( 'agent_other_offices' ) ) as $key ) {
				unset( $agent_data[ $key ] );
			}
			$data['agent_data'] = $agent_data;
		}
		$response->set_data( $data );
		return $response;
	}

	public static function robots( array $robots ): array {
		if ( is_singular( PostType::NAME ) && self::is_departed( (int) get_queried_object_id() ) ) {
			$robots['noindex'] = true;
		}
		return $robots;
	}

	/**
	 * Leaves departed agents out of the core sitemap.
	 *
	 * @param array  $args      WP_Query arguments.
	 * @param string $post_type Post type of this sitemap.
	 */
	public static function sitemap( array $args, string $post_type ): array {
		if ( PostType::NAME !== $post_type ) {
			return $args;
		}
		$args['meta_query']   = (array) ( $args['meta_query'] ?? array() ); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Sitemap pages only.
		$args['meta_query'][] = array(
			'relation' => 'OR',
			array(
				'key'     => 'agent_status',
				'value'   => 'departed',
				'compare' => '!=',
			),
			array(
				'key'     => 'agent_status',
				'compare' => 'NOT EXISTS',
			),
		);
		return $args;
	}
}
