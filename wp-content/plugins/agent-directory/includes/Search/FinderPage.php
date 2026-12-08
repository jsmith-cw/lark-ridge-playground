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
 * - creates the page at the finder URL, if no page is there: a title tile
 *   (the Lark Ridge theme's Deep tile, holding the page title and a short
 *   introduction), then the finder block with the theme's Docked style,
 *   which sets its search on the tile's bottom edge. The finder's own
 *   prompt is left empty, because the introduction says what to search by;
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
	 * A new page's content: the title tile, then the finder docked on it
	 * with no prompt of its own (the introduction gives the instruction).
	 * LinePages uses it too, with its own introduction and a line filter.
	 *
	 * The tile can't be moved or deleted, so the finder stays docked on it;
	 * its words, its tile color and its background shapes stay editable.
	 * The classes are the Lark Ridge theme's Deep tile and Fields shapes;
	 * under another theme the tile is a plain group.
	 */
	public static function starting_content( string $intro = '', array $lines = array(), bool $list = false ): string {
		if ( '' === $intro ) {
			$intro = __( 'Every Lark Ridge agent lives and works in the community they serve. Search by name, town or ZIP code to find yours.', 'agent-directory' );
		}
		$finder = array(
			'prompt'    => '',
			'align'     => 'wide',
			'className' => 'is-style-docked',
		);
		if ( $list ) {
			$finder = array( 'listBeforeSearch' => true ) + $finder;
		}
		if ( $lines ) {
			$finder = array( 'lines' => array_values( $lines ) ) + $finder;
		}
		return '<!-- wp:group {"metadata":{"name":"Page header"},"align":"wide","className":"is-style-tile-deep has-shapes-fields","style":{"spacing":{"padding":{"top":"var:preset|spacing|70","bottom":"var:preset|spacing|70"}}},"lock":{"move":true,"remove":true},"layout":{"type":"default"}} -->' . "\n"
			. '<div class="wp-block-group alignwide is-style-tile-deep has-shapes-fields" style="padding-top:var(--wp--preset--spacing--70);padding-bottom:var(--wp--preset--spacing--70)"><!-- wp:group {"layout":{"type":"constrained","contentSize":"40rem","justifyContent":"left"}} -->' . "\n"
			. '<div class="wp-block-group"><!-- wp:post-title {"level":1} /-->' . "\n\n"
			. '<!-- wp:paragraph {"fontSize":"large"} -->' . "\n"
			. '<p class="has-large-font-size">' . esc_html( $intro ) . '</p>' . "\n"
			. '<!-- /wp:paragraph --></div>' . "\n"
			. '<!-- /wp:group --></div>' . "\n"
			. '<!-- /wp:group -->' . "\n\n"
			. '<!-- wp:' . self::BLOCK . ' ' . wp_json_encode( $finder, JSON_UNESCAPED_SLASHES ) . ' /-->';
	}

	/**
	 * Saves block markup intact: slashed (wp_insert_post unslashes), and with
	 * kses off for the write, because kses strips the block comment delimiters
	 * when no user with unfiltered_html is logged in (WP-CLI, cron).
	 *
	 * @param array $post Post fields.
	 * @return int|\WP_Error Post ID.
	 */
	public static function save( array $post ) {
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
