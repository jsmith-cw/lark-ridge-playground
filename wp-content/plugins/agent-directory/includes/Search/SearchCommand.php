<?php
/**
 * `wp agents search` and `wp agents search-check`.
 *
 * @package AgentDirectory
 */

namespace AgentDirectory\Search;

use AgentDirectory\MissedSearches\Rules;
use WP_CLI;

defined( 'ABSPATH' ) || exit;

final class SearchCommand {

	/**
	 * Searches agents the way the finder does.
	 *
	 * ## OPTIONS
	 *
	 * <query>
	 * : An agent name, a town, or a ZIP code.
	 *
	 * [--radius=<miles>]
	 * : Miles from a town or ZIP code: 10, 25, 50 or 100.
	 * ---
	 * default: 25
	 * ---
	 *
	 * [--line=<lines>]
	 * : Only agents who write these lines of business, comma-separated: auto, home, farm-ranch, crop, business, life. Town and ZIP searches only.
	 *
	 * [--list]
	 * : With an empty search (""), list every agent the finder shows, by last name.
	 *
	 * [--format=<format>]
	 * : Output format.
	 * ---
	 * default: table
	 * options:
	 *   - table
	 *   - json
	 * ---
	 *
	 * ## EXAMPLES
	 *
	 *     wp agents search "bill hagen"
	 *     wp agents search 58701 --radius=50
	 *     wp agents search Hettinger --line=business
	 *     wp agents search j --format=json
	 *
	 * @param array $args       Positional arguments.
	 * @param array $assoc_args Flags.
	 */
	public static function search( array $args, array $assoc_args ): void {
		$answer = Finder::instance()->search( (string) $args[0], (int) ( $assoc_args['radius'] ?? Finder::DEFAULT_RADIUS ), Finder::lines( (string) ( $assoc_args['line'] ?? '' ) ), ! empty( $assoc_args['list'] ) );

		if ( 'json' === ( $assoc_args['format'] ?? 'table' ) ) {
			WP_CLI::line( (string) wp_json_encode( $answer, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) );
			return;
		}

		WP_CLI::line( sprintf( '%s (mode: %s, status: %s)', $answer['summary'] ? $answer['summary'] : 'Empty search', $answer['mode'], $answer['status'] ) );
		if ( $answer['message'] ) {
			WP_CLI::line( $answer['message'] );
		}
		if ( isset( $answer['rule'] ) ) {
			WP_CLI::line( $answer['rule']['why'] . ' (Agents > Search rules)' );
		}
		$rows = array_merge( $answer['results'], array_map( static fn( $item ) => array( 'group' => 'other line' ) + $item, $answer['others'] ), $answer['suggestions'] );
		if ( $rows ) {
			WP_CLI\Utils\format_items( 'table', $rows, array( 'group', 'match', 'name', 'town', 'distance', 'why', 'url' ) );
		}
		foreach ( $answer['alternatives'] as $alternative ) {
			WP_CLI::line( '  ' . $alternative['label'] );
		}
		if ( $answer['widened'] ) {
			WP_CLI::line( sprintf( 'Radius widened from %d to %d miles.', $answer['radius_requested'], $answer['radius'] ) );
		}
	}

	/**
	 * Runs every scenario in the finder test plan and fails if any doesn't pass.
	 *
	 * The scenarios are listed in Scenarios.php. Also checks that every one-letter search, A to Z,
	 * returns every agent whose first, preferred or last name starts with
	 * that letter, and that no departed or unpublished agent ever appears.
	 *
	 * ## OPTIONS
	 *
	 * [--format=<format>]
	 * : Output format. "markdown" prints the scenario tables for the test plan.
	 * ---
	 * default: table
	 * options:
	 *   - table
	 *   - markdown
	 *   - json
	 * ---
	 *
	 * ## EXAMPLES
	 *
	 *     wp agents search-check
	 *
	 * @param array $args       Positional arguments.
	 * @param array $assoc_args Flags.
	 */
	public static function check( array $args, array $assoc_args ): void {
		$format = $assoc_args['format'] ?? 'table';
		// The search rules scenarios run on rules of their own, never the
		// site's, for the whole run (the REST route and blocks included).
		$rules = static fn(): array => Scenarios::rules();
		add_filter( Rules::FILTER, $rules, PHP_INT_MAX );
		$report = Scenarios::run( Finder::instance() );
		remove_filter( Rules::FILTER, $rules, PHP_INT_MAX );

		if ( 'markdown' === $format ) {
			WP_CLI::line( Scenarios::markdown( $report ) );
		} elseif ( 'json' === $format ) {
			WP_CLI::line( (string) wp_json_encode( $report, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) );
		} else {
			$rows = array_map(
				static fn( $row ) => array(
					'id'     => $row['id'],
					'search' => $row['query'] . ( $row['radius'] ? ' (' . $row['radius'] . ' mi)' : '' ),
					'result' => $row['pass'] ? 'PASS' : 'FAIL',
					'got'    => $row['got'],
					'notes'  => implode( '; ', $row['problems'] ),
				),
				$report['scenarios']
			);
			WP_CLI\Utils\format_items( 'table', $rows, array( 'id', 'search', 'result', 'got', 'notes' ) );
			foreach ( $report['invariants'] as $invariant ) {
				WP_CLI::line( sprintf( '%s  %s%s', $invariant['pass'] ? 'PASS' : 'FAIL', $invariant['name'], $invariant['problems'] ? ': ' . implode( '; ', $invariant['problems'] ) : '' ) );
			}
		}

		$failed = $report['failed'];
		if ( $failed ) {
			WP_CLI::error( sprintf( '%d of %d checks failed.', $failed, $report['total'] ) );
		}
		WP_CLI::success( sprintf( 'All %d checks passed.', $report['total'] ) );
	}
}
