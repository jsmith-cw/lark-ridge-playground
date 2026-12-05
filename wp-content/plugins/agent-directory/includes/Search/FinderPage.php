<?php
/**
 * Puts the finder block on the Find an agent page.
 *
 * @package AgentDirectory
 */

namespace AgentDirectory\Search;

use AgentDirectory\Plugin;

defined( 'ABSPATH' ) || exit;

/**
 * The finder block lives in the Find an agent page's content, so marketers
 * edit its prompt and settings with the page. On `agent_directory_setup_pages`
 * (fired by `wp agents setup-pages`), this:
 *
 * - creates the page at the finder URL with a short introduction and the
 *   finder block, if no page is there;
 * - adds the finder block to the end of that page, if the page exists and
 *   doesn't have one yet;
 * - otherwise changes nothing. Existing content is never replaced or edited.
 *   A trashed page is never restored or changed; WordPress frees its slug
 *   when it is trashed, so a new page is created.
 */
final class FinderPage {

	public const BLOCK = 'agent-directory/finder';

	/**
	 * Runs on agent_directory_setup_pages.
	 *
	 * @return string What happened: created, added, unchanged or skipped.
	 */
	public static function setup(): string {
		$path = trim( (string) wp_parse_url( Plugin::finder_url(), PHP_URL_PATH ), '/' );
		$home = trim( (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH ), '/' );
		if ( '' !== $home && str_starts_with( $path, $home . '/' ) ) {
			$path = substr( $path, strlen( $home ) + 1 );
		}
		if ( '' === $path || str_contains( $path, '/' ) ) {
			/* translators: %s: URL path. */
			return self::report( 'skipped', sprintf( __( 'The finder URL path "%s" isn’t a top-level page, so no page was created. Add the Agent finder block to that page by hand.', 'agent-directory' ), $path ), true );
		}

		$page = get_page_by_path( $path, OBJECT, 'page' );

		if ( ! $page ) {
			$id = self::save(
				array(
					'post_type'    => 'page',
					'post_status'  => 'publish',
					'post_title'   => __( 'Find an agent', 'agent-directory' ),
					'post_name'    => $path,
					'post_content' => self::starting_content(),
				)
			);
			return is_wp_error( $id )
				? self::report( 'skipped', $id->get_error_message(), true )
				/* translators: 1: page ID, 2: URL path. */
				: self::report( 'created', sprintf( __( 'Created the Find an agent page (ID %1$d) at /%2$s/ with the Agent finder block.', 'agent-directory' ), $id, $path ) );
		}

		if ( 'trash' === $page->post_status ) {
			/* translators: %d: page ID. */
			return self::report( 'skipped', sprintf( __( 'The Find an agent page (ID %d) is in the trash. Restore it or delete it, then run this again.', 'agent-directory' ), $page->ID ), true );
		}

		if ( has_block( self::BLOCK, $page ) ) {
			/* translators: %d: page ID. */
			return self::report( 'unchanged', sprintf( __( 'The Find an agent page (ID %d) already has the Agent finder block.', 'agent-directory' ), $page->ID ) );
		}

		$id = self::save(
			array(
				'ID'           => $page->ID,
				'post_content' => rtrim( $page->post_content ) . "\n\n" . self::block_markup(),
			)
		);
		return is_wp_error( $id )
			? self::report( 'skipped', $id->get_error_message(), true )
			/* translators: %d: page ID. */
			: self::report( 'added', sprintf( __( 'Added the Agent finder block to the end of the Find an agent page (ID %d). Its other content is unchanged.', 'agent-directory' ), $page->ID ) );
	}

	public static function block_markup(): string {
		return '<!-- wp:' . self::BLOCK . ' {"align":"wide"} /-->';
	}

	/**
	 * A new page's content: one editable introduction paragraph, then the finder.
	 */
	public static function starting_content(): string {
		return "<!-- wp:paragraph -->\n<p>"
			. esc_html__( 'Every Lark Ridge agent lives and works in North Dakota. Search by name, town or ZIP code to find yours.', 'agent-directory' )
			. "</p>\n<!-- /wp:paragraph -->\n\n"
			. self::block_markup();
	}

	/**
	 * Saves block markup intact: slashed (wp_insert_post unslashes), and with
	 * kses off for the write, because kses strips the block comment delimiters
	 * when no user with unfiltered_html is logged in (WP-CLI, cron).
	 *
	 * @param array $post Post fields.
	 * @return int|\WP_Error Post ID.
	 */
	private static function save( array $post ) {
		$kses = false !== has_filter( 'content_save_pre', 'wp_filter_post_kses' );
		if ( $kses ) {
			kses_remove_filters();
		}
		$id = isset( $post['ID'] ) ? wp_update_post( wp_slash( $post ), true ) : wp_insert_post( wp_slash( $post ), true );
		if ( $kses ) {
			kses_init_filters();
		}
		if ( ! is_wp_error( $id ) && get_post_field( 'post_content', $id, 'raw' ) !== $post['post_content'] ) {
			return new \WP_Error( 'agent_directory_content_changed', __( 'The page was saved, but its content came back different from what was written. Check it in the editor.', 'agent-directory' ) );
		}
		return $id;
	}

	private static function report( string $outcome, string $message, bool $warn = false ): string {
		if ( defined( 'WP_CLI' ) && WP_CLI ) {
			$warn ? \WP_CLI::warning( $message ) : \WP_CLI::log( $message );
		}
		return $outcome;
	}
}
