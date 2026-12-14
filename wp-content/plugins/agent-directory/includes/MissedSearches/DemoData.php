<?php
/**
 * Sample missed searches and one search rule, so the two screens have something to show in the demo.
 *
 * @package AgentDirectory
 */

namespace AgentDirectory\MissedSearches;

use AgentDirectory\Search\Finder;

defined( 'ABSPATH' ) || exit;

/**
 * Runs on agent_directory_setup_pages (`wp agents setup-pages`), once per
 * site: SEEDED_OPTION records that it ran, so clearing the log or deleting
 * the rule never brings them back.
 *
 * Every sample search is run through the finder (without rules) and stored
 * the way a visitor's would be (Log::row()), so each row is a real miss
 * today: other lines of business, everyday terms for lines the agents do
 * write, a misspelled agent and town, nicknames the finder doesn't know, and
 * towns and ZIP codes with no agent within 25 miles. A search that no longer
 * misses (after a data change) is skipped. The dates are spread over the
 * last eight weeks, so the trend columns show something.
 *
 * The one rule, "car insurance" means "auto", shows a "Rule added" row.
 * "crop hail" is left without a rule, at the top of the list, to add live.
 */
final class DemoData {

	public const SEEDED_OPTION = 'agent_directory_missed_searches_seeded';

	/** Sample searches and how many times each was searched. */
	private const SEARCHES = array(
		'crop hail'            => 9,
		'crop insurance'       => 7,
		'car insurance'        => 6,
		'harvey'               => 5,
		'home insurance'       => 4,
		'renters insurance'    => 4,
		'ashley'               => 4,
		'boat insurance'       => 3,
		'karen ostley'         => 3,
		'58341'                => 3,
		'glen ullin'           => 3,
		'motorcycle insurance' => 2,
		'umbrella policy'      => 2,
		'flood insurance'      => 2,
		'nell gunderson'       => 2,
		'manot'                => 2,
		'58793'                => 2,
		'gackle'               => 2,
		'kristy dahl'          => 1,
		'jamestwn'             => 1,
	);

	/** The seeded rule. Its phrase is in no search-check scenario (Search\Scenarios). */
	private const RULE = array(
		'phrase' => 'car insurance',
		'type'   => 'search',
		'target' => 'auto',
	);

	public static function seed(): void {
		if ( get_option( self::SEEDED_OPTION ) ) {
			self::report( __( 'Sample missed searches were already added once; unchanged.', 'agent-directory' ) );
			return;
		}
		Log::maybe_install();

		$finder = Finder::instance()->without_rules();
		$now    = time();
		$count  = 0;
		$index  = 0;
		foreach ( self::SEARCHES as $phrase => $times ) {
			$answer = $finder->search( $phrase );
			for ( $i = 0; $i < $times; $i++ ) {
				// Spread over eight weeks, some recent and some older, the same on every site.
				$days = ( $index * 7 + $i * 11 + $times * 3 ) % 56;
				$time = $now - $days * DAY_IN_SECONDS - ( ( $index * 13 + $i * 5 ) % 24 ) * HOUR_IN_SECONDS;
				$row  = Log::row( $answer, 0 === ( $index + $i ) % 5 ? 'site' : 'finder', $time );
				if ( null !== $row && Log::insert( $row ) ) {
					++$count;
				}
			}
			++$index;
		}

		$rule = null === Rules::for_phrase( self::RULE['phrase'] ) ? Rules::save( self::RULE ) : null;
		update_option( self::SEEDED_OPTION, gmdate( 'Y-m-d H:i:s' ), false );

		/* translators: %d: number of sample searches. */
		self::report( sprintf( __( 'Added %d sample missed searches from the last eight weeks (Agents > Missed searches).', 'agent-directory' ), $count ) );
		if ( null !== $rule ) {
			/* translators: 1: search phrase, 2: the search it stands for. */
			self::report( sprintf( __( 'Added the search rule “%1$s” means “%2$s” (Agents > Search rules).', 'agent-directory' ), $rule['phrase'], $rule['target'] ) );
		}
	}

	private static function report( string $message ): void {
		if ( defined( 'WP_CLI' ) && WP_CLI ) {
			\WP_CLI::log( $message );
		}
	}
}
