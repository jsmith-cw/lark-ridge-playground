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

defined( 'ABSPATH' ) || exit;

/**
 * A departed agent keeps their URL, so bookmarks, printed cards and search
 * results still land somewhere useful. The page says the agent has left and
 * links to the finder, searching near their primary office's ZIP code. It is
 * marked noindex so search engines drop it over time. Marketing can still
 * unpublish the profile whenever they choose.
 */
final class Departed {

	public static function register(): void {
		add_filter( 'render_block_core/post-content', array( self::class, 'notice' ), 10, 3 );
		add_filter( 'wp_robots', array( self::class, 'robots' ) );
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

		$notice = sprintf(
			'<div class="agent-directory-departed" role="status"><p><strong>%1$s</strong> <a href="%2$s">%3$s</a></p></div>',
			esc_html(
				/* translators: %s: agent name. */
				sprintf( __( '%s is no longer with Lark Ridge Insurance.', 'agent-directory' ), $values['agent_display_name'] )
			),
			esc_url( Plugin::finder_url( $zip ) ),
			esc_html(
				'' !== $city
					/* translators: %s: town. */
					? sprintf( __( 'Find an agent near %s', 'agent-directory' ), $city )
					: __( 'Find an agent', 'agent-directory' )
			)
		);

		return $notice . $html;
	}

	public static function robots( array $robots ): array {
		if ( is_singular( PostType::NAME ) && self::is_departed( (int) get_queried_object_id() ) ) {
			$robots['noindex'] = true;
		}
		return $robots;
	}
}
