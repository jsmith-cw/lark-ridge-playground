<?php
/**
 * The name matching rules.
 *
 * @package AgentDirectory
 */

namespace AgentDirectory\Search;

defined( 'ABSPATH' ) || exit;

/**
 * Decides whether one agent matches a name search, how strongly, and why.
 *
 * The search is split into words (see Text). Each word is compared with one
 * part of the agent's name, and the match is only as strong as its weakest
 * word. From strongest to weakest:
 *
 * - EXACT: the word is the name. A first-name word may be the legal first
 *   name or the name the agent goes by ("Bill"). A middle word may be the
 *   middle name or its initial ("Sarah K Lund").
 * - NICKNAME: a first-name word is a known short form (Nicknames): "Will" for William.
 * - MIDDLE_NAME: in a two-word search, the first word is the agent's middle
 *   name, for people who go by it ("Paul Solberg" finds Erik Paul Solberg).
 * - PREFIX: the name starts with the word ("jus" finds Justin, Justine and Justus).
 *   A one-letter search is a prefix search on first and last names, so it returns
 *   every agent whose first, preferred or last name starts with that letter.
 * - CLOSE: the word is within the typo threshold of the name (Text::allowed_edits).
 * - MIDDLE_DIFFERS: first and last names match exactly or by nickname, but the
 *   middle name or initial searched for is different or not on file.
 *
 * EXACT to PREFIX are "possible matches". CLOSE and MIDDLE_DIFFERS are shown
 * apart, under "Did you mean".
 *
 * Which words are compared with which part of the name:
 * - One word: first, preferred or last name. (Not the middle name alone.)
 * - Two words: first then last ("John Olson"), last then first ("Olson John"),
 *   or middle then last ("Paul Solberg"). The best reading wins.
 * - Three or more: first word is the first name, last word is the last name,
 *   the words between are the middle name or initials.
 */
final class NameMatcher {

	public const EXACT          = 60;
	public const NICKNAME       = 50;
	public const MIDDLE_NAME    = 40;
	public const PREFIX         = 30;
	public const CLOSE          = 20;
	public const MIDDLE_DIFFERS = 10;

	/** Matches at or above this level are possible matches; below it, "Did you mean". */
	public const POSSIBLE = self::PREFIX;

	public const CODES = array(
		self::EXACT          => 'exact',
		self::NICKNAME       => 'nickname',
		self::MIDDLE_NAME    => 'middle_name',
		self::PREFIX         => 'prefix',
		self::CLOSE          => 'close_spelling',
		self::MIDDLE_DIFFERS => 'middle_differs',
	);

	/**
	 * @param string[] $words Normalized search words.
	 * @param array    $agent Agent from AgentIndex (uses the n_* normalized name parts).
	 * @return array{level: int, code: string, part: array}|null The best reading, or null when nothing matches.
	 */
	public static function match( array $words, array $agent ): ?array {
		$count = count( $words );
		if ( 0 === $count ) {
			return null;
		}

		$readings = array();
		if ( 1 === $count ) {
			$readings[] = array( self::given( $words[0], $agent ) );
			$readings[] = array( self::last( $words[0], $agent ) );
		} elseif ( 2 === $count ) {
			$readings[] = array( self::given( $words[0], $agent ), self::last( $words[1], $agent ) );
			$readings[] = array( self::last( $words[0], $agent ), self::given( $words[1], $agent ) );
			$readings[] = array( self::as_middle( $words[0], $agent ), self::last( $words[1], $agent ) );
		} else {
			$given = self::given( $words[0], $agent );
			$last  = self::last( $words[ $count - 1 ], $agent );
			$parts = array( $given, $last );
			foreach ( array_slice( $words, 1, -1 ) as $word ) {
				$parts[] = self::middle( $word, $agent );
			}
			$readings[] = $parts;

			// Right person, wrong or unknown middle name: still worth offering.
			$min_names = min( $given['level'], $last['level'] );
			if ( $min_names >= self::NICKNAME && self::weakest( $parts )['level'] < self::PREFIX ) {
				$readings[] = array( $given, $last, self::part( self::MIDDLE_DIFFERS, 'middle', '', $agent['middle'] ) );
			}
		}

		$best = null;
		foreach ( $readings as $parts ) {
			$weakest = self::weakest( $parts );
			if ( $weakest['level'] <= 0 ) {
				continue;
			}
			if ( null === $best || $weakest['level'] > $best['level'] ) {
				$best = array(
					'level' => $weakest['level'],
					'code'  => self::CODES[ $weakest['level'] ],
					'part'  => self::explaining_part( $parts, $weakest ),
				);
			}
		}
		return $best;
	}

	/**
	 * The part whose rule decided the match. For an exact match, prefer a
	 * first name that differs from the display name (searched "William", shown as "Bill").
	 */
	private static function explaining_part( array $parts, array $weakest ): array {
		if ( self::EXACT === $weakest['level'] ) {
			foreach ( $parts as $part ) {
				if ( 'first' === $part['field'] && '' !== $part['preferred'] ) {
					return $part;
				}
			}
		}
		return $weakest;
	}

	private static function weakest( array $parts ): array {
		$weakest = $parts[0];
		foreach ( $parts as $part ) {
			if ( $part['level'] < $weakest['level'] ) {
				$weakest = $part;
			}
		}
		return $weakest;
	}

	private static function part( int $level, string $field, string $word, string $name, string $preferred = '' ): array {
		return array(
			'level'     => $level,
			'field'     => $field,
			'word'      => $word,
			'name'      => $name,
			'preferred' => $preferred,
		);
	}

	/**
	 * A word against the legal first name and the preferred name.
	 */
	private static function given( string $word, array $agent ): array {
		$best = self::part( 0, 'first', $word, '' );
		$names = array( 'first' => $agent['n_first'] );
		if ( '' !== $agent['n_preferred'] && $agent['n_preferred'] !== $agent['n_first'] ) {
			$names['preferred'] = $agent['n_preferred'];
		}
		foreach ( $names as $field => $name ) {
			$level = match ( true ) {
				$word === $name                         => self::EXACT,
				Nicknames::equivalent( $word, $name )   => self::NICKNAME,
				str_starts_with( $name, $word )         => self::PREFIX,
				Text::is_close( $word, $name )          => self::CLOSE,
				default                                 => 0,
			};
			if ( $level > $best['level'] ) {
				$best = self::part(
					$level,
					$field,
					$word,
					'first' === $field ? $agent['first'] : $agent['preferred'],
					'first' === $field && isset( $names['preferred'] ) ? $agent['preferred'] : ''
				);
			}
		}
		return $best;
	}

	private static function last( string $word, array $agent ): array {
		$name  = $agent['n_last'];
		$level = match ( true ) {
			$word === $name                 => self::EXACT,
			str_starts_with( $name, $word ) => self::PREFIX,
			Text::is_close( $word, $name )  => self::CLOSE,
			default                         => 0,
		};
		return self::part( $level, 'last', $word, $agent['last'] );
	}

	/**
	 * A word between the first and last name: the middle name, its initial, or the start of it.
	 */
	private static function middle( string $word, array $agent ): array {
		$name  = $agent['n_middle'];
		$level = match ( true ) {
			'' === $name                    => 0,
			$word === $name                 => self::EXACT,
			1 === strlen( $word ) && str_starts_with( $name, $word ) => self::EXACT,
			str_starts_with( $name, $word ) => self::PREFIX,
			Text::is_close( $word, $name )  => self::CLOSE,
			default                         => 0,
		};
		return self::part( $level, 'middle', $word, $agent['middle'] );
	}

	/**
	 * The first word of a two-word search, read as the middle name the agent goes by.
	 */
	private static function as_middle( string $word, array $agent ): array {
		$level = '' !== $agent['n_middle'] && $word === $agent['n_middle'] ? self::MIDDLE_NAME : 0;
		return self::part( $level, 'middle', $word, $agent['middle'] );
	}
}
