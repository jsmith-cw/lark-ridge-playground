<?php
/**
 * The missed searches log: one table row per visitor search that missed or widened.
 *
 * @package AgentDirectory
 */

namespace AgentDirectory\MissedSearches;

use AgentDirectory\Search\Finder;

defined( 'ABSPATH' ) || exit;

/**
 * Each row holds only what the search was and what the finder found:
 *
 * - searched_at: when, in UTC.
 * - kind: "none" (no agent found) or "widened" (a town or ZIP code search
 *   that found nobody within the usual distance and looked farther).
 * - phrase: the search, read with Finder::rule_key() (lowercase, no
 *   punctuation), at most PHRASE_LENGTH characters, so rows group by phrase
 *   and compare directly with search rules.
 * - mode: the finder's reading of it (name, place, line, departed).
 * - place, radius, nearest: for a widened search, the place the finder
 *   found ("Harvey, ND 58341"), the distance it ended up searching, and the
 *   nearest agent's distance in whole miles.
 * - source: "finder" (an agent finder block) or "site" (site search).
 *
 * Nothing about the visitor is stored: no IP address, user, browser,
 * referrer or page address.
 *
 * The table is made with dbDelta when VERSION changes, the way
 * Review\ReviewerRole keeps its role up to date. The SQL is kept to plain
 * types and plain keys so it also works on SQLite (WordPress Playground).
 * Rows older than KEEP_DAYS are deleted every day (see MissedSearches), and
 * the Missed searches screen deletes them too when it opens.
 */
final class Log {

	/** Bump when the CREATE TABLE statement changes. */
	private const VERSION = 1;

	/** Which VERSION of the table this site has. */
	private const OPTION = 'agent_directory_missed_searches_db';

	public const KEEP_DAYS = 90;

	public const PHRASE_LENGTH = 100;

	public const KINDS = array( 'none', 'widened' );

	public const SOURCES = array( 'finder', 'site' );

	public static function table(): string {
		global $wpdb;
		return $wpdb->prefix . 'agent_directory_missed_searches';
	}

	/**
	 * Creates or updates the table when it's missing or out of date.
	 */
	public static function maybe_install(): void {
		if ( self::VERSION === (int) get_option( self::OPTION ) ) {
			return;
		}
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		$table   = self::table();
		$charset = $wpdb->get_charset_collate();
		// dbDelta's format: two spaces after PRIMARY KEY, one column or key per line.
		dbDelta(
			"CREATE TABLE {$table} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  searched_at datetime NOT NULL,
  kind varchar(10) NOT NULL default '',
  phrase varchar(100) NOT NULL default '',
  mode varchar(20) NOT NULL default '',
  place varchar(100) NOT NULL default '',
  radius bigint(20) NOT NULL default 0,
  nearest bigint(20) NOT NULL default 0,
  source varchar(10) NOT NULL default '',
  PRIMARY KEY  (id),
  KEY searched_at (searched_at),
  KEY kind_phrase (kind,phrase)
) {$charset};"
		);
		update_option( self::OPTION, self::VERSION );
	}

	/**
	 * What kind of miss an answer is: "none", "widened", or '' when the
	 * search found what it should.
	 *
	 * - none: no agent and nothing under Did you mean or Also matching. A
	 *   ZIP code that isn't on file counts.
	 * - widened: a town or ZIP code search, with no line of business filter,
	 *   that found nobody within the usual distance (the one asked for, and
	 *   at least the finder's default) and had to look farther. A filtered
	 *   search widens because few agents write that line, which says
	 *   nothing about the place.
	 *
	 * @param array $answer From Finder::search().
	 */
	public static function kind( array $answer ): string {
		if ( isset( $answer['rule'] ) || '' === (string) $answer['query'] ) {
			return '';
		}
		if ( 'none' === $answer['status'] && ! $answer['others'] && ! $answer['suggestions'] ) {
			return 'none';
		}
		if ( 'place' === $answer['mode'] && 'results' === $answer['status'] && $answer['widened'] && ! $answer['lines']
			&& $answer['radius'] > max( (int) $answer['radius_requested'], Finder::DEFAULT_RADIUS ) ) {
			return 'widened';
		}
		return '';
	}

	/**
	 * The row an answer would be stored as, or null when it isn't a miss.
	 *
	 * @param array  $answer From Finder::search().
	 * @param string $source "finder" or "site".
	 * @param int    $time   When, as a Unix time. Now by default.
	 */
	public static function row( array $answer, string $source, int $time = 0 ): ?array {
		$kind = self::kind( $answer );
		if ( '' === $kind || ! in_array( $source, self::SOURCES, true ) ) {
			return null;
		}
		$phrase = mb_substr( Finder::rule_key( (string) $answer['query'] ), 0, self::PHRASE_LENGTH );
		if ( '' === $phrase ) {
			return null;
		}
		$widened = 'widened' === $kind;
		$nearest = $widened && isset( $answer['results'][0]['distance'] ) ? (int) round( (float) $answer['results'][0]['distance'] ) : 0;
		return array(
			'searched_at' => gmdate( 'Y-m-d H:i:s', $time ? $time : time() ),
			'kind'        => $kind,
			'phrase'      => $phrase,
			'mode'        => substr( (string) $answer['mode'], 0, 20 ),
			'place'       => $widened ? mb_substr( (string) ( $answer['place']['label'] ?? '' ), 0, 100 ) : '',
			'radius'      => $widened ? (int) $answer['radius'] : 0,
			'nearest'     => $nearest,
			'source'      => $source,
		);
	}

	public static function insert( array $row ): bool {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- A custom table; insert() prepares the values.
		return (bool) $wpdb->insert( self::table(), $row, array( '%s', '%s', '%s', '%s', '%s', '%d', '%d', '%s' ) );
	}

	/**
	 * Deletes rows older than KEEP_DAYS.
	 *
	 * @return int Rows deleted.
	 */
	public static function purge(): int {
		global $wpdb;
		$table = self::table();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- A custom table; the name is ours.
		return (int) $wpdb->query( $wpdb->prepare( "DELETE FROM {$table} WHERE searched_at < %s", self::since( self::KEEP_DAYS ) ) );
	}

	/**
	 * Missed searches of one kind from the last KEEP_DAYS, grouped by phrase
	 * (and by place, for widened searches), most searched first.
	 *
	 * @param string $kind "none" or "widened".
	 * @return array<int, array{phrase: string, place: string, searches: int, recent: int, before: int, first_seen: string, last_seen: string, radius: int, nearest: int, finder: int, site: int}>
	 */
	public static function grouped( string $kind ): array {
		global $wpdb;
		$table  = self::table();
		$recent = self::since( 30 );
		$before = self::since( 60 );
		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- A custom table; the name is ours, the values are prepared.
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT phrase, place, COUNT(*) AS searches,
					SUM(CASE WHEN searched_at >= %s THEN 1 ELSE 0 END) AS recent,
					SUM(CASE WHEN searched_at >= %s AND searched_at < %s THEN 1 ELSE 0 END) AS before_recent,
					MIN(searched_at) AS first_seen, MAX(searched_at) AS last_seen,
					MAX(radius) AS radius, MIN(nearest) AS nearest,
					SUM(CASE WHEN source = 'finder' THEN 1 ELSE 0 END) AS finder,
					SUM(CASE WHEN source = 'site' THEN 1 ELSE 0 END) AS site
				FROM {$table}
				WHERE kind = %s AND searched_at >= %s
				GROUP BY phrase, place
				ORDER BY searches DESC, last_seen DESC",
				$recent,
				$before,
				$recent,
				$kind,
				self::since( self::KEEP_DAYS )
			),
			ARRAY_A
		);
		// phpcs:enable
		return array_map(
			static fn( $row ) => array(
				'phrase'     => (string) $row['phrase'],
				'place'      => (string) $row['place'],
				'searches'   => (int) $row['searches'],
				'recent'     => (int) $row['recent'],
				'before'     => (int) $row['before_recent'],
				'first_seen' => (string) $row['first_seen'],
				'last_seen'  => (string) $row['last_seen'],
				'radius'     => (int) $row['radius'],
				'nearest'    => (int) $row['nearest'],
				'finder'     => (int) $row['finder'],
				'site'       => (int) $row['site'],
			),
			is_array( $rows ) ? $rows : array()
		);
	}

	/**
	 * A UTC datetime some days ago, as the table stores it.
	 */
	private static function since( int $days ): string {
		return gmdate( 'Y-m-d H:i:s', time() - $days * DAY_IN_SECONDS );
	}
}
