<?php
/**
 * Where a page or agent profile stands in review, and its review link.
 *
 * @package AgentDirectory
 */

namespace AgentDirectory\Review;

use AgentDirectory\PostType;
use WP_Post;

defined( 'ABSPATH' ) || exit;

/**
 * Review data lives in protected post meta (the leading underscore keeps it
 * out of the Custom Fields box and out of REST):
 *
 * - who marked the draft Ready for review, and when. Core records who saved
 *   each revision, but a status change alone makes no revision, so without
 *   this nobody could tell who sent the page for review.
 * - the review link: a random token, who made it and when, and when it stops
 *   working. The token is stored as is, not hashed, so the editor can show the
 *   same link again; anyone who can read this meta can edit the post anyway.
 *
 * Times are stored in core's `_gmt` format (`Y-m-d H:i:s`, UTC), which
 * survives MySQL and Playground's SQLite alike.
 */
final class ReviewState {

	public const TOKEN    = '_agent_directory_review_token';
	public const EXPIRES  = '_agent_directory_review_expires';
	public const LINK_BY  = '_agent_directory_review_link_by';
	public const LINK_AT  = '_agent_directory_review_link_at';
	public const READY_BY = '_agent_directory_review_ready_by';
	public const READY_AT = '_agent_directory_review_ready_at';

	/** Statuses a review link works for. Once a post is published (or private), its link stops working. */
	public const OPEN_STATUSES = array( 'draft', 'pending', 'future' );

	/** Days a new review link works for. */
	public const DEFAULT_DAYS = 14;

	/**
	 * Post types with the review flow: pages and agent profiles.
	 *
	 * @return string[]
	 */
	public static function post_types(): array {
		return (array) apply_filters( 'agent_directory_review_post_types', array( 'page', PostType::NAME ) );
	}

	public static function supports( WP_Post $post ): bool {
		return in_array( $post->post_type, self::post_types(), true );
	}

	public static function link_days(): int {
		return max( 1, (int) apply_filters( 'agent_directory_review_link_days', self::DEFAULT_DAYS ) );
	}

	/**
	 * Records who marked the post Ready for review, and makes a review link if
	 * there isn't a working one. An existing working link is kept, so people who
	 * already have it don't need a new one.
	 */
	public static function mark_ready( int $post_id, int $user_id ): void {
		update_post_meta( $post_id, self::READY_BY, $user_id );
		update_post_meta( $post_id, self::READY_AT, gmdate( 'Y-m-d H:i:s' ) );

		$post = get_post( $post_id );
		if ( $post && '' !== self::link_problem( $post ) ) {
			self::create_link( $post_id, $user_id );
		}
	}

	/**
	 * Makes a new review link, replacing any earlier one (which stops working).
	 *
	 * @return string The new token.
	 */
	public static function create_link( int $post_id, int $user_id ): string {
		$token = bin2hex( random_bytes( 20 ) );
		update_post_meta( $post_id, self::TOKEN, $token );
		update_post_meta( $post_id, self::LINK_BY, $user_id );
		update_post_meta( $post_id, self::LINK_AT, gmdate( 'Y-m-d H:i:s' ) );
		update_post_meta( $post_id, self::EXPIRES, gmdate( 'Y-m-d H:i:s', time() + self::link_days() * DAY_IN_SECONDS ) );
		return $token;
	}

	/** Turns the review link off. Anyone who has it sees a "no longer works" message. */
	public static function revoke_link( int $post_id ): void {
		foreach ( array( self::TOKEN, self::EXPIRES, self::LINK_BY, self::LINK_AT ) as $key ) {
			delete_post_meta( $post_id, $key );
		}
	}

	public static function url( string $token ): string {
		return add_query_arg( ShareView::QUERY_VAR, $token, home_url( '/' ) );
	}

	/** A token has the exact shape create_link() makes; anything else is never looked up. */
	public static function is_token( string $token ): bool {
		return 1 === preg_match( '/^[a-f0-9]{40}$/', $token );
	}

	/** The post a review link points to, whether or not the link still works. */
	public static function find_by_token( string $token ): ?WP_Post {
		if ( ! self::is_token( $token ) ) {
			return null;
		}
		$ids = get_posts(
			array(
				'post_type'        => self::post_types(),
				'post_status'      => 'any',
				'meta_key'         => self::TOKEN, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- one indexed lookup per review view.
				'meta_value'       => $token, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
				'fields'           => 'ids',
				'posts_per_page'   => 1,
				'no_found_rows'    => true,
				'suppress_filters' => true,
			)
		);
		if ( ! $ids ) {
			return null;
		}
		$post = get_post( (int) $ids[0] );
		// Compare in constant time, in case the database matched loosely.
		if ( ! $post || ! hash_equals( (string) get_post_meta( $post->ID, self::TOKEN, true ), $token ) ) {
			return null;
		}
		return $post;
	}

	/**
	 * Why the post's review link doesn't work, or '' when it does.
	 *
	 * @return string '' | 'off' (no link) | 'expired' | 'published' (published, private or trashed).
	 */
	public static function link_problem( WP_Post $post ): string {
		if ( '' === (string) get_post_meta( $post->ID, self::TOKEN, true ) ) {
			return 'off';
		}
		if ( ! in_array( $post->post_status, self::OPEN_STATUSES, true ) ) {
			return 'published';
		}
		$expires = self::timestamp( (string) get_post_meta( $post->ID, self::EXPIRES, true ) );
		if ( ! $expires || $expires <= time() ) {
			return 'expired';
		}
		return '';
	}

	/**
	 * Everything the editor's Review panel shows.
	 */
	public static function for_editor( WP_Post $post ): array {
		$ready_at = self::timestamp( (string) get_post_meta( $post->ID, self::READY_AT, true ) );
		$token    = (string) get_post_meta( $post->ID, self::TOKEN, true );
		$problem  = self::link_problem( $post );

		$link = null;
		if ( '' !== $token ) {
			$expires = self::timestamp( (string) get_post_meta( $post->ID, self::EXPIRES, true ) );
			$link    = array(
				'url'        => self::url( $token ),
				'works'      => '' === $problem,
				'problem'    => $problem,
				'created_by' => self::user_name( (int) get_post_meta( $post->ID, self::LINK_BY, true ) ),
				'created_at' => self::display_time( self::timestamp( (string) get_post_meta( $post->ID, self::LINK_AT, true ) ) ),
				'expires_at' => self::display_date( $expires ),
			);
		}

		return array(
			'post_id' => $post->ID,
			'status'  => $post->post_status,
			'ready'   => $ready_at ? array(
				'by' => self::user_name( (int) get_post_meta( $post->ID, self::READY_BY, true ) ),
				'at' => self::display_time( $ready_at ),
			) : null,
			'link'    => $link,
			'days'    => self::link_days(),
		);
	}

	/** Who marked the post ready, and when, for the review banner. Null if nobody has. */
	public static function ready_summary( WP_Post $post ): ?array {
		$at = self::timestamp( (string) get_post_meta( $post->ID, self::READY_AT, true ) );
		if ( ! $at ) {
			return null;
		}
		return array(
			'by' => self::user_name( (int) get_post_meta( $post->ID, self::READY_BY, true ) ),
			'at' => self::display_time( $at ),
		);
	}

	public static function expires_display( WP_Post $post ): string {
		return self::display_date( self::timestamp( (string) get_post_meta( $post->ID, self::EXPIRES, true ) ) );
	}

	public static function user_name( int $user_id ): string {
		$user = $user_id ? get_userdata( $user_id ) : false;
		return $user ? $user->display_name : __( 'someone no longer on the site', 'agent-directory' );
	}

	/** A stored UTC time as a Unix timestamp, or 0. */
	private static function timestamp( string $gmt ): int {
		if ( '' === $gmt ) {
			return 0;
		}
		$time = strtotime( $gmt . ' UTC' );
		return false === $time ? 0 : $time;
	}

	/** "December 4, 2026 at 10:12 am", in the site's time zone and formats. */
	private static function display_time( int $timestamp ): string {
		if ( ! $timestamp ) {
			return '';
		}
		return sprintf(
			/* translators: 1: date, 2: time. */
			__( '%1$s at %2$s', 'agent-directory' ),
			wp_date( (string) get_option( 'date_format' ), $timestamp ),
			wp_date( (string) get_option( 'time_format' ), $timestamp )
		);
	}

	private static function display_date( int $timestamp ): string {
		return $timestamp ? (string) wp_date( (string) get_option( 'date_format' ), $timestamp ) : '';
	}
}
