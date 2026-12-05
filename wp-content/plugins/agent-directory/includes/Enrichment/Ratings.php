<?php
/**
 * Google ratings for agents, read from a bundled mock of the Business Profile data.
 *
 * @package AgentDirectory
 */

namespace AgentDirectory\Enrichment;

defined( 'ABSPATH' ) || exit;

/**
 * Looks up an agent's rating by `agent_gbp_id` in data/gbp-ratings.json.
 *
 * Every agent in the fixture has a profile ID, but only about 40% of the
 * profiles have ratings in the file, which stands in for "has a public
 * Business Profile with reviews". A real adapter would read the Business
 * Profile API on a schedule and cache the result; page views would still only
 * read the cache, as here.
 */
final class Ratings {

	private static ?array $profiles = null;

	/**
	 * Every rated profile, keyed by profile ID.
	 *
	 * @return array<string, array{rating: float, review_count: int, checked_at: string}>
	 */
	public static function all(): array {
		if ( null === self::$profiles ) {
			$file           = \AgentDirectory\DIR . '/data/gbp-ratings.json';
			$data           = is_readable( $file ) ? json_decode( (string) file_get_contents( $file ), true ) : null; // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Local bundled file.
			self::$profiles = is_array( $data['profiles'] ?? null ) ? $data['profiles'] : array();
		}
		return self::$profiles;
	}

	/**
	 * The rating for one agent post, or null when there is none to show.
	 *
	 * @return array{rating: float, review_count: int, checked_at: string}|null
	 */
	public static function for_agent( int $post_id ): ?array {
		$profile_id = (string) get_post_meta( $post_id, 'agent_gbp_id', true );
		if ( '' === $profile_id ) {
			return null;
		}
		$rating = self::all()[ $profile_id ] ?? null;
		if ( ! is_array( $rating ) || empty( $rating['review_count'] ) ) {
			return null;
		}
		return array(
			'rating'       => (float) $rating['rating'],
			'review_count' => (int) $rating['review_count'],
			'checked_at'   => (string) ( $rating['checked_at'] ?? '' ),
		);
	}
}
