<?php
/**
 * The /get-a-quote/ page.
 *
 * @package AgentDirectory
 */

namespace AgentDirectory\Leads;

defined( 'ABSPATH' ) || exit;

final class QuotePage {

	public const SLUG = 'get-a-quote';

	/**
	 * The quote page, optionally carrying an agent and a line to start with.
	 *
	 * The agent goes in `agent_id`, not `agent`: `agent` is the Agent post
	 * type's query var, so ?agent=AGT-1001 would make WordPress look for an
	 * agent post with that slug and 404.
	 *
	 * @param string $agent_source_id Agent system ID to credit, or ''.
	 * @param string $line            Line slug to preselect, or ''.
	 */
	public static function url( string $agent_source_id = '', string $line = '' ): string {
		$url  = (string) apply_filters( 'agent_directory_quote_url', home_url( '/' . self::SLUG . '/' ) );
		$args = array_filter(
			array(
				'agent_id' => $agent_source_id,
				'line'  => $line,
			)
		);
		return $args ? add_query_arg( array_map( 'rawurlencode', $args ), $url ) : $url;
	}

	/**
	 * Creates the quote page if there isn't one at /get-a-quote/.
	 *
	 * @return array{id: int, created: bool, status: string}
	 */
	public static function ensure(): array {
		$page = get_page_by_path( self::SLUG, OBJECT, 'page' );
		if ( $page instanceof \WP_Post && 'trash' !== $page->post_status ) {
			return array(
				'id'      => $page->ID,
				'created' => false,
				'status'  => $page->post_status,
			);
		}

		$kses = false !== has_filter( 'content_save_pre', 'wp_filter_post_kses' );
		if ( $kses ) {
			// WP-CLI runs without unfiltered_html; kses would strip the block comments.
			kses_remove_filters();
		}
		try {
			$id = wp_insert_post(
				wp_slash(
					array(
						'post_type'     => 'page',
						'post_status'   => 'publish',
						'post_title'    => __( 'Get a quote', 'agent-directory' ),
						'post_name'     => self::SLUG,
						'post_content'  => self::content(),
						// No page_template: the theme's default page template shows the title.
					)
				),
				true
			);
		} finally {
			if ( $kses ) {
				kses_init_filters();
			}
		}
		if ( is_wp_error( $id ) ) {
			throw new \RuntimeException( esc_html( $id->get_error_message() ) );
		}
		return array(
			'id'      => (int) $id,
			'created' => true,
			'status'  => 'publish',
		);
	}

	/**
	 * Starting content: a short intro Marketing can rewrite, then the form.
	 */
	private static function content(): string {
		$intro = __( 'Tell us what you would like to cover. A local Lark Ridge agent will get back to you, usually within one business day.', 'agent-directory' );
		return "<!-- wp:paragraph -->\n<p>" . esc_html( $intro ) . "</p>\n<!-- /wp:paragraph -->\n\n<!-- wp:agent-directory/quote-form /-->";
	}
}
