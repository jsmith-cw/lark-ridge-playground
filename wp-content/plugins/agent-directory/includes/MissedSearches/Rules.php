<?php
/**
 * Search rules: what a whole search phrase means, kept in one option.
 *
 * @package AgentDirectory
 */

namespace AgentDirectory\MissedSearches;

use AgentDirectory\Search\Finder;

defined( 'ABSPATH' ) || exit;

/**
 * A rule is one row:
 *
 * - phrase: the whole search it answers, stored as Finder::rule_key() reads
 *   it (lowercase, no punctuation), so "Crop Hail!" and "crop hail" are one rule.
 * - type: "search" (answer as if the visitor had typed `target`) or
 *   "agent" (list the agent whose agent system ID is `agent`).
 * - target, agent: whichever the type uses; the other is ''.
 * - id: a short random key for the edit and delete links.
 * - added: when it was saved, as a UTC date (Y-m-d).
 *
 * Why an option and not a table: a site has a few dozen rules at most, the
 * team edits them by hand, and the finder reads all of them on every
 * search. An autoloaded option is already in memory for that read, needs
 * no schema or upgrade step, and moves with the rest of the site's
 * settings (including into WordPress Playground). The missed searches log,
 * which grows with traffic, is the part that gets a table (see Log).
 *
 * The `agent_directory_search_rules` filter can replace the rows for a
 * request. `wp agents search-check` uses it to run its rule checks on rules
 * of its own, so deleting or adding a rule here can't fail the check.
 */
final class Rules {

	public const OPTION = 'agent_directory_search_rules';

	public const FILTER = 'agent_directory_search_rules';

	public const TYPES = array( 'search', 'agent' );

	/**
	 * Every rule, in the order they were added.
	 *
	 * @return array<int, array{id: string, phrase: string, type: string, target: string, agent: string, added: string}>
	 */
	public static function all(): array {
		$stored = get_option( self::OPTION, array() );
		$rows   = apply_filters( self::FILTER, is_array( $stored ) ? $stored : array() );
		$rules  = array();
		foreach ( is_array( $rows ) ? $rows : array() as $row ) {
			$rule = self::clean( is_array( $row ) ? $row : array() );
			if ( null !== $rule ) {
				$rules[] = $rule;
			}
		}
		return $rules;
	}

	/**
	 * The rules as the finder reads them: keyed by phrase, the first rule for a phrase winning.
	 *
	 * @return array<string, array>
	 */
	public static function for_finder(): array {
		$keyed = array();
		foreach ( self::all() as $rule ) {
			$keyed[ $rule['phrase'] ] ??= $rule;
		}
		return $keyed;
	}

	/**
	 * The rule for a phrase (in any case or punctuation), or null.
	 */
	public static function for_phrase( string $phrase ): ?array {
		return self::for_finder()[ Finder::rule_key( $phrase ) ] ?? null;
	}

	public static function get( string $id ): ?array {
		foreach ( self::stored() as $rule ) {
			if ( $rule['id'] === $id ) {
				return $rule;
			}
		}
		return null;
	}

	/**
	 * Adds a rule, or replaces the one with the same id.
	 *
	 * @param array $rule A row; `phrase` is read with Finder::rule_key().
	 * @return array|null The saved row, or null when it isn't a usable rule.
	 */
	public static function save( array $rule ): ?array {
		$rule['id']    = '' !== (string) ( $rule['id'] ?? '' ) ? (string) $rule['id'] : strtolower( wp_generate_password( 8, false ) );
		$rule['added'] = '' !== (string) ( $rule['added'] ?? '' ) ? (string) $rule['added'] : gmdate( 'Y-m-d' );
		$rule          = self::clean( $rule );
		if ( null === $rule ) {
			return null;
		}
		$rules    = self::stored();
		$replaced = false;
		foreach ( $rules as $index => $existing ) {
			if ( $existing['id'] === $rule['id'] ) {
				$rules[ $index ] = $rule;
				$replaced        = true;
			}
		}
		if ( ! $replaced ) {
			$rules[] = $rule;
		}
		update_option( self::OPTION, array_values( $rules ), true );
		return $rule;
	}

	public static function delete( string $id ): bool {
		$rules = self::stored();
		$kept  = array_values( array_filter( $rules, static fn( $rule ) => $rule['id'] !== $id ) );
		if ( count( $kept ) === count( $rules ) ) {
			return false;
		}
		update_option( self::OPTION, $kept, true );
		return true;
	}

	/**
	 * The saved rules, without the filter: what the Search rules screen edits.
	 *
	 * @return array<int, array>
	 */
	public static function stored(): array {
		$stored = get_option( self::OPTION, array() );
		$rules  = array();
		foreach ( is_array( $stored ) ? $stored : array() as $row ) {
			$rule = self::clean( is_array( $row ) ? $row : array() );
			if ( null !== $rule ) {
				$rules[] = $rule;
			}
		}
		return $rules;
	}

	/**
	 * A row in its stored shape, or null when it can't work as a rule.
	 */
	private static function clean( array $row ): ?array {
		$type   = in_array( $row['type'] ?? '', self::TYPES, true ) ? $row['type'] : '';
		$phrase = Finder::rule_key( (string) ( $row['phrase'] ?? '' ) );
		$target = 'search' === $type ? Finder::clean_query( (string) ( $row['target'] ?? '' ) ) : '';
		$agent  = 'agent' === $type ? sanitize_text_field( (string) ( $row['agent'] ?? '' ) ) : '';
		if ( '' === $type || '' === $phrase || ( 'search' === $type && ( '' === $target || Finder::rule_key( $target ) === $phrase ) ) || ( 'agent' === $type && '' === $agent ) ) {
			return null;
		}
		return array(
			'id'     => sanitize_key( (string) ( $row['id'] ?? '' ) ),
			'phrase' => $phrase,
			'type'   => $type,
			'target' => $target,
			'agent'  => $agent,
			'added'  => preg_match( '/^\d{4}-\d{2}-\d{2}$/', (string) ( $row['added'] ?? '' ) ) ? (string) $row['added'] : '',
		);
	}
}
