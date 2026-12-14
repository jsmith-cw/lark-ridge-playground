<?php
/**
 * Missed searches and search rules: what visitors searched for and didn't find, and what the team taught the finder.
 *
 * @package AgentDirectory
 */

namespace AgentDirectory\MissedSearches;

use AgentDirectory\Review\ShareView;

defined( 'ABSPATH' ) || exit;

/**
 * Two screens under Agents, for Marketing:
 *
 * - Missed searches (MissedSearchesPage): searches that found no agent, and
 *   town or ZIP code searches that had to look farther than usual (a place
 *   with no agent nearby). Read from Log.
 * - Search rules (SearchRulesPage): what a whole search phrase means, either
 *   another search or one chosen agent. Kept in Rules and applied inside
 *   Search\Finder, so the finder block, site search, the REST route and
 *   `wp agents search` all give the same answer.
 *
 * A search is logged when the agent finder block or the Agent matches block
 * (site search) renders its answer for a visitor (record()). What counts is
 * decided in counts(): front-end page requests only, never the team's own
 * searches, never results fetched while someone is still typing.
 *
 * Both screens and every action need CAPABILITY, which Editors and
 * Administrators have and the Reviewer role (Review\ReviewerRole) doesn't.
 */
final class MissedSearches {

	public const CAPABILITY = 'publish_pages';

	/** The daily WP-Cron event that deletes rows older than Log::KEEP_DAYS. */
	public const PURGE_EVENT = 'agent_directory_purge_missed_searches';

	/**
	 * Sent by the finder's view.js with results it fetches while the visitor
	 * is still typing, so a half-typed word ("Far" on the way to Fargo) is
	 * never logged. See counts().
	 */
	public const TYPING_HEADER = 'HTTP_X_AGENT_FINDER_TYPING';

	public static function register(): void {
		add_action( 'init', array( Log::class, 'maybe_install' ) );
		add_action( 'init', array( self::class, 'schedule_purge' ) );
		add_action( self::PURGE_EVENT, array( Log::class, 'purge' ) );
		// Sample searches and one rule for the demo, once. After the finder pages (10, 20) and Careers (30).
		add_action( 'agent_directory_setup_pages', array( DemoData::class, 'seed' ), 40, 0 );

		if ( is_admin() ) {
			MissedSearchesPage::register();
			SearchRulesPage::register();
		}
	}

	public static function schedule_purge(): void {
		if ( ! wp_next_scheduled( self::PURGE_EVENT ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', self::PURGE_EVENT );
		}
	}

	/**
	 * Logs a search the finder answered for a visitor, when it missed or
	 * widened (Log::kind()) and this request counts. A search a rule
	 * answered isn't a miss any more, so it isn't logged.
	 *
	 * @param array  $answer From Search\Finder::search().
	 * @param string $source "finder" for the agent finder block, "site" for site search.
	 */
	public static function record( array $answer, string $source ): void {
		static $logged = array();

		$row = Log::row( $answer, $source );
		if ( null === $row || ! self::counts() ) {
			return;
		}
		// A site search counts as missed only when the whole site found
		// nothing: most site searches are for pages ("claim form"), not agents.
		if ( 'site' === $source && 'none' === $row['kind'] && ! empty( $GLOBALS['wp_query']->found_posts ) ) {
			return;
		}
		// Once per search per request, should a block render twice.
		$key = $source . '|' . $row['kind'] . '|' . $row['phrase'];
		if ( isset( $logged[ $key ] ) ) {
			return;
		}
		$logged[ $key ] = true;
		Log::insert( $row );
	}

	/**
	 * Whether a search in this request is a visitor's search.
	 *
	 * Not counted: WP-CLI (including `wp agents search-check`), cron,
	 * admin screens, Ajax and REST requests (the block editor previews the
	 * finder through REST), anyone signed in who can edit posts (the team,
	 * Reviewers included, testing the finder), preview and review links, and
	 * results fetched while typing (TYPING_HEADER).
	 *
	 * Results that appear while typing count once the visitor presses
	 * Search, follows a link in the results or changes the distance: view.js
	 * fetches the same results again then, without the header.
	 */
	public static function counts(): bool {
		if ( ( defined( 'WP_CLI' ) && WP_CLI ) || is_admin() || wp_doing_ajax() || wp_doing_cron() || wp_is_serving_rest_request() ) {
			return false;
		}
		if ( 'GET' !== ( $_SERVER['REQUEST_METHOD'] ?? 'GET' ) || ! empty( $_SERVER[ self::TYPING_HEADER ] ) ) {
			return false;
		}
		if ( current_user_can( 'edit_posts' ) ) {
			return false;
		}
		if ( is_preview() || '' !== (string) get_query_var( ShareView::QUERY_VAR ) ) {
			return false;
		}
		return true;
	}
}
