<?php
/**
 * Adds the sample photos in sample-photos/ to the Media Library.
 *
 * So people trying the site have pictures to place before they upload their
 * own. sample-photos/photos.json lists each file with its title, alt text and
 * credit. Runs with `wp guides seed` (not on activation: adding a photo makes
 * its smaller copies, which is slow in Playground).
 *
 * Each photo is added once and then left alone, so edits to its alt text or
 * caption on the site are kept. A photo deleted from the library comes back
 * on the next seed, which suits a rehearsal reset.
 *
 * Credits: CC BY photos carry theirs in the caption, which shows under the
 * picture wherever it's placed with its caption, as the license requires.
 * Unsplash asks for no credit, so theirs is in the description only.
 *
 * @package SiteGuides
 */

namespace SiteGuides;

defined( 'ABSPATH' ) || exit;

final class Photos {

	private const META_SOURCE = '_site_guides_photo';

	public const CREATED   = 'created';
	public const UNCHANGED = 'unchanged';
	public const FAILED    = 'failed';

	/**
	 * Adds every sample photo that isn't in the library yet.
	 *
	 * @return array<string, string> File name => one of the status constants.
	 */
	public static function seed(): array {
		$results = array();
		foreach ( self::manifest() as $photo ) {
			$results[ $photo['file'] ] = self::seed_one( $photo );
		}
		return $results;
	}

	/**
	 * @return array<int, array<string, string>>
	 */
	private static function manifest(): array {
		$path = DIR . '/sample-photos/photos.json';
		if ( ! is_readable( $path ) ) {
			return array();
		}
		$items = json_decode( (string) file_get_contents( $path ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- A bundled file.
		return is_array( $items ) ? array_values( array_filter( $items, static fn( $item ) => ! empty( $item['file'] ) ) ) : array();
	}

	/**
	 * @param array<string, string> $photo One manifest entry.
	 */
	private static function seed_one( array $photo ): string {
		$existing = get_posts(
			array(
				'post_type'      => 'attachment',
				'post_status'    => 'any',
				'meta_key'       => self::META_SOURCE, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- A handful of photos.
				'meta_value'     => $photo['file'], // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
				'fields'         => 'ids',
				'posts_per_page' => 1,
			)
		);
		if ( $existing ) {
			return self::UNCHANGED;
		}

		$source = DIR . '/sample-photos/' . basename( $photo['file'] );
		if ( ! is_readable( $source ) ) {
			return self::FAILED;
		}

		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';

		// The sideload moves its file into uploads, so give it a copy.
		$copy = wp_tempnam( $photo['file'] );
		if ( ! $copy || ! copy( $source, $copy ) ) {
			return self::FAILED;
		}

		$description = implode(
			"\n",
			array_filter(
				array(
					$photo['credit'] ?? $photo['caption'] ?? '',
					! empty( $photo['source'] ) ? 'Source: ' . $photo['source'] : '',
					! empty( $photo['license'] ) ? 'License: ' . $photo['license'] : '',
				)
			)
		);

		$id = media_handle_sideload(
			array(
				'name'     => basename( $photo['file'] ),
				'tmp_name' => $copy,
			),
			0,
			null,
			array(
				'post_title'   => $photo['title'] ?? '',
				'post_excerpt' => $photo['caption'] ?? '',
				'post_content' => $description,
			)
		);
		if ( is_wp_error( $id ) ) {
			wp_delete_file( $copy );
			return self::FAILED;
		}

		update_post_meta( $id, '_wp_attachment_image_alt', $photo['alt'] ?? '' );
		update_post_meta( $id, self::META_SOURCE, $photo['file'] );
		return self::CREATED;
	}
}
