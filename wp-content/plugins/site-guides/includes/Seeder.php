<?php
/**
 * Creates the built-in guides from the files in guides/.
 *
 * Each file is block markup with a short header:
 *
 *     <!--
 *     Title: Sync agents from the agent system
 *     Summary: One sentence shown under the title.
 *     -->
 *
 * The file name gives the order and the slug: `01-sync-agents.html` is the
 * first guide, `sync-agents`. Runs on activation and with `wp guides seed`.
 *
 * Safe to run again. A guide someone has edited on this site is never
 * overwritten: the seeder remembers a fingerprint of what it last wrote and
 * only updates a guide that still matches it. A guide moved to the trash is
 * left there, not recreated.
 *
 * @package SiteGuides
 */

namespace SiteGuides;

defined( 'ABSPATH' ) || exit;

final class Seeder {

	private const META_SOURCE = '_site_guides_source';
	private const META_FILE   = '_site_guides_file_hash';
	private const META_SEEDED = '_site_guides_seeded_hash';

	public const CREATED   = 'created';
	public const UPDATED   = 'updated';
	public const UNCHANGED = 'unchanged';
	public const KEPT      = 'kept';
	public const TRASHED   = 'trashed';

	/**
	 * Seeds every guide file.
	 *
	 * @return array<string, string> Slug => one of the status constants.
	 */
	public static function seed(): array {
		$results = array();
		foreach ( self::files() as $guide ) {
			$results[ $guide['slug'] ] = self::seed_one( $guide );
		}
		return $results;
	}

	/**
	 * The guide files, in order.
	 *
	 * @return array<int, array{slug: string, order: int, title: string, summary: string, content: string, hash: string}>
	 */
	public static function files(): array {
		$guides = array();
		foreach ( glob( DIR . '/guides/*.html' ) ?: array() as $path ) {
			if ( ! preg_match( '/^(\d+)-([a-z0-9-]+)\.html$/', basename( $path ), $name ) ) {
				continue;
			}
			$raw = (string) file_get_contents( $path ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- A bundled file.
			if ( ! preg_match( '/^\s*<!--(.*?)-->\s*/s', $raw, $header ) ) {
				continue;
			}
			$fields = array();
			foreach ( preg_split( '/\R/', trim( $header[1] ) ) as $line ) {
				if ( str_contains( $line, ':' ) ) {
					[ $key, $value ]                     = explode( ':', $line, 2 );
					$fields[ strtolower( trim( $key ) ) ] = trim( $value );
				}
			}
			$content  = trim( substr( $raw, strlen( $header[0] ) ) );
			$guides[] = array(
				'slug'    => $name[2],
				'order'   => (int) $name[1],
				'title'   => $fields['title'] ?? $name[2],
				'summary' => $fields['summary'] ?? '',
				'content' => $content,
				'hash'    => md5( $raw ),
			);
		}
		usort( $guides, static fn( $a, $b ) => $a['order'] <=> $b['order'] );
		return $guides;
	}

	/**
	 * @param array{slug: string, order: int, title: string, summary: string, content: string, hash: string} $guide
	 */
	private static function seed_one( array $guide ): string {
		$existing = get_posts(
			array(
				'post_type'      => PostType::NAME,
				'post_status'    => array( 'publish', 'draft', 'pending', 'private', 'future', 'trash' ),
				'meta_key'       => self::META_SOURCE, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- A handful of guides.
				'meta_value'     => $guide['slug'], // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
				'posts_per_page' => 1,
			)
		);
		$post     = $existing[0] ?? null;

		if ( $post && 'trash' === $post->post_status ) {
			return self::TRASHED;
		}
		if ( $post && self::fingerprint( $post ) !== get_post_meta( $post->ID, self::META_SEEDED, true ) ) {
			return self::KEPT;
		}
		if ( $post && get_post_meta( $post->ID, self::META_FILE, true ) === $guide['hash'] ) {
			return self::UNCHANGED;
		}

		$postarr = array(
			'post_type'    => PostType::NAME,
			'post_status'  => 'publish',
			'post_name'    => $guide['slug'],
			'post_title'   => $guide['title'],
			'post_excerpt' => $guide['summary'],
			'post_content' => $guide['content'],
			'menu_order'   => $guide['order'],
		);
		if ( $post ) {
			$postarr['ID'] = $post->ID;
		}

		$id = self::save( $postarr );
		if ( ! $id ) {
			return 'failed';
		}
		update_post_meta( $id, self::META_SOURCE, $guide['slug'] );
		update_post_meta( $id, self::META_FILE, $guide['hash'] );
		update_post_meta( $id, self::META_SEEDED, self::fingerprint( get_post( $id ) ) );

		return $post ? self::UPDATED : self::CREATED;
	}

	/**
	 * Saves without kses, which would strip block comments when no one is
	 * logged in (WP-CLI), and with slashes added, as wp_insert_post() expects.
	 */
	private static function save( array $postarr ): int {
		$filtered = false !== has_filter( 'content_save_pre', 'wp_filter_post_kses' );
		kses_remove_filters();
		$id = ! empty( $postarr['ID'] )
			?wp_update_post( wp_slash( $postarr ), true )
			: wp_insert_post( wp_slash( $postarr ), true );
		if ( $filtered ) {
			kses_init_filters();
		}
		return is_wp_error( $id ) ? 0 : (int) $id;
	}

	/**
	 * What the seeder compares to tell whether someone has edited a guide.
	 */
	private static function fingerprint( \WP_Post $post ): string {
		return md5( $post->post_title . "\n" . $post->post_excerpt . "\n" . $post->post_content );
	}
}
