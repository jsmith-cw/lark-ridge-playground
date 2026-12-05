<?php
/**
 * The agent finder's search service.
 *
 * @package AgentDirectory
 */

namespace AgentDirectory\Search;

use const AgentDirectory\DIR;

defined( 'ABSPATH' ) || exit;

/**
 * One search, one answer, used by the finder block, the REST endpoint and
 * `wp agents search`, so all three always return the same thing.
 *
 * How a search is read, in order:
 *
 * 1. Empty: nothing to search yet (the block shows its prompt).
 * 2. A five-digit ZIP code (or ZIP+4): agents near that ZIP's center.
 * 3. A North Dakota town name, with or without ", ND": agents near the town's
 *    center. A town name wins over a name search; no agent's first or last
 *    name is also a town in the demo data.
 * 4. Anything else is a name, matched by NameMatcher's rules. "Olson, John"
 *    is read as "John Olson". If the name alone has no possible match and it
 *    ends in a town ("john olson minot"), the town is used to sort by distance.
 *
 * Near a place, every agent with an office within the radius is listed,
 * nearest first. An agent with several offices is measured to the nearest
 * one and listed once. Distances are straight-line miles (haversine). When
 * no agent is within the chosen radius, the search widens on its own to the
 * next offered radius (25, then 50, then 100 miles) and says so; only when
 * 100 miles finds nobody is it a no-results answer.
 *
 * A name with no active match that names a departed agent (exactly or by
 * nickname) says the agent is no longer with Lark Ridge and lists agents
 * near that agent's former primary office, as the departed profile URL does.
 *
 * Results are complete: nothing is cut off or paged.
 */
final class Finder {

	public const RADIUS_OPTIONS = array( 10, 25, 50, 100 );
	public const DEFAULT_RADIUS = 25;

	/** Longest search kept, in characters. */
	public const MAX_LENGTH = 100;

	/**
	 * @param array<int, array> $agents   Searchable agents, from AgentIndex::all().
	 * @param Places            $places   Towns and ZIP codes.
	 * @param array<int, array> $departed Departed agents, from AgentIndex::departed(), only to explain that they have left.
	 */
	public function __construct( private array $agents, private Places $places, private array $departed = array() ) {}

	public static function instance(): self {
		static $places = null;
		$places ??= Places::from_file( DIR . '/data/zip-centroids.json' );
		return new self( AgentIndex::all(), $places, AgentIndex::departed() );
	}

	/**
	 * A radius from user input, snapped to one of the offered options.
	 */
	public static function radius( mixed $value, int $fallback = self::DEFAULT_RADIUS ): int {
		$value = (int) $value;
		return in_array( $value, self::RADIUS_OPTIONS, true ) ? $value : $fallback;
	}

	/**
	 * The search as it should be kept: trimmed, single-spaced, at most MAX_LENGTH characters.
	 */
	public static function clean_query( string $query ): string {
		$query = wp_strip_all_tags( $query );
		$query = trim( (string) preg_replace( '/\s+/u', ' ', $query ) );
		return mb_substr( $query, 0, self::MAX_LENGTH );
	}

	/**
	 * Runs a search.
	 *
	 * @param string $query  What the visitor typed.
	 * @param int    $radius Miles, for place searches.
	 * @return array{
	 *   query: string, mode: string, status: string, radius: int, radius_requested: int, widened: bool,
	 *   radius_options: int[], place: array|null, departed: array|null, summary: string, message: string,
	 *   results: array[], suggestions: array[], alternatives: array[]
	 * } `radius` is the distance actually searched; it is larger than `radius_requested` when the search widened.
	 */
	public function search( string $query, int $radius = self::DEFAULT_RADIUS ): array {
		$query  = self::clean_query( $query );
		$radius = self::radius( $radius );

		$answer = array(
			'query'          => $query,
			'mode'           => 'none',
			'status'         => 'empty',
			'radius'           => $radius,
			'radius_requested' => $radius,
			'widened'          => false,
			'radius_options'   => self::RADIUS_OPTIONS,
			'place'            => null,
			'departed'         => null,
			'summary'          => '',
			'message'          => '',
			'results'          => array(),
			'suggestions'      => array(),
			'alternatives'     => array(),
		);

		if ( '' === $query ) {
			return $answer;
		}

		if ( preg_match( '/^(\d{5})(?:\s*-?\s*\d{4})?$/', $query, $zip ) ) {
			$place = $this->places->zip( $zip[1] );
			if ( null === $place ) {
				$answer['mode']    = 'place';
				$answer['status']  = 'none';
				/* translators: %s: ZIP code. */
				$answer['summary'] = sprintf( __( 'We don’t have the ZIP code %s on file.', 'agent-directory' ), $zip[1] );
				$answer['message'] = __( 'Lark Ridge agents serve North Dakota. Try the name of the nearest town instead.', 'agent-directory' );
				return $answer;
			}
			return $this->near( $answer, $place, $radius );
		}

		$name_query = self::split_state( $query );
		$town = $this->places->town( $name_query );
		if ( null !== $town ) {
			return $this->near( $answer, $town, $radius );
		}

		return $this->by_name( $answer, $name_query );
	}

	/**
	 * "Olson, John" becomes "John Olson"; "Minot, ND" becomes "Minot".
	 *
	 */
	private static function split_state( string $query ): string {
		if ( ! str_contains( $query, ',' ) ) {
			return $query;
		}
		[ $before, $after ] = array_map( 'trim', explode( ',', $query, 2 ) );
		$after_normalized   = Text::normalize( $after );
		if ( '' === $after_normalized || in_array( $after_normalized, array( 'nd', 'north dakota' ), true ) ) {
			return $before;
		}
		return $after . ' ' . $before;
	}

	/**
	 * Agents near a place, widening the radius until someone is found.
	 */
	private function near( array $answer, array $place, int $radius ): array {
		$answer['mode']  = 'place';
		$answer['place'] = $place;

		$all = array();
		foreach ( $this->agents as $agent ) {
			$item = $this->item( $agent, $place );
			if ( null !== $item['distance'] ) {
				$all[] = $item;
			}
		}
		usort( $all, static fn( $a, $b ) => array( $a['distance'], $a['sort_name'] ) <=> array( $b['distance'], $b['sort_name'] ) );

		$tries  = array_values( array_filter( self::RADIUS_OPTIONS, static fn( $option ) => $option >= $radius ) );
		$within = array();
		$empty  = $radius; // The widest radius that found nobody, for the note.
		foreach ( $tries as $searched ) {
			$within = array_values( array_filter( $all, static fn( $item ) => $item['distance'] <= $searched ) );
			if ( $within ) {
				break;
			}
			$empty = $searched;
		}
		$answer['radius']  = $searched;
		$answer['widened'] = $searched !== $radius;

		if ( ! $within ) {
			$answer['status'] = 'none';
			/* translators: 1: miles, 2: place. */
			$answer['summary'] = sprintf( __( 'No agents within %1$d miles of %2$s.', 'agent-directory' ), $searched, $place['label'] );
			return $answer;
		}

		foreach ( $within as &$item ) {
			$item['group'] = 'match';
			$item['match'] = 'nearby';
			/* translators: %d: miles. */
			$item['why'] = sprintf( _n( 'Within %d mile', 'Within %d miles', $searched, 'agent-directory' ), $searched );
		}
		unset( $item );

		$answer['status']  = 'results';
		$answer['results'] = self::finish( $within );
		$answer['summary'] = sprintf(
			/* translators: 1: number of agents, 2: miles, 3: place. */
			_n( '%1$d agent within %2$d miles of %3$s', '%1$d agents within %2$d miles of %3$s', count( $within ), 'agent-directory' ),
			count( $within ),
			$searched,
			$place['label']
		);
		if ( $answer['widened'] ) {
			$answer['message'] = self::widened_note( $empty, $searched );
		}
		return $answer;
	}

	private static function widened_note( int $empty, int $searched ): string {
		/* translators: 1: widest distance that found no agents, 2: distance searched in the end. */
		return sprintf( __( 'No agents within %1$d miles, so we searched within %2$d miles.', 'agent-directory' ), $empty, $searched );
	}

	/**
	 * A departed agent the words name exactly or by nickname, or null.
	 *
	 * @param string[] $words Normalized search words.
	 */
	private function departed_match( array $words ): ?array {
		$best = null;
		foreach ( $this->departed as $agent ) {
			$match = NameMatcher::match( $words, $agent );
			if ( null !== $match && $match['level'] >= NameMatcher::NICKNAME && ( null === $best || $match['level'] > $best['level'] ) ) {
				$best = array( 'level' => $match['level'] ) + $agent;
			}
		}
		return $best;
	}

	/**
	 * "Dale Kvamme is no longer with Lark Ridge Insurance", then agents near that agent's former office.
	 */
	private function departed( array $answer, array $agent ): ?array {
		$office = $agent['offices'][0] ?? null;
		if ( null === $office || null === $office['lat'] || null === $office['lng'] ) {
			return null;
		}
		$place = array(
			'label' => trim( $office['city'] . ', ' . $office['state'], ', ' ),
			'kind'  => 'office',
			'zip'   => $office['zip'],
			'lat'   => $office['lat'],
			'lng'   => $office['lng'],
		);

		$answer = $this->near( $answer, $place, $answer['radius_requested'] );

		$answer['mode']     = 'departed';
		$answer['departed'] = array(
			'name'      => $agent['name'],
			'source_id' => $agent['source_id'],
			'town'      => $place['label'],
			'zip'       => $place['zip'],
		);
		/* translators: %s: agent name. */
		$answer['summary'] = sprintf( __( '%s is no longer with Lark Ridge Insurance.', 'agent-directory' ), $agent['name'] );

		if ( $answer['results'] ) {
			/* translators: %s: town. */
			$lines = array( sprintf( __( 'Here are agents near %s, where their office was.', 'agent-directory' ), $place['label'] ) );
			if ( $answer['widened'] ) {
				$lines[] = $answer['message']; // The widened note from near().
			}
		} else {
			/* translators: 1: miles, 2: town. */
			$lines = array( sprintf( __( 'We found no agents within %1$d miles of %2$s, where their office was.', 'agent-directory' ), $answer['radius'], $place['label'] ) );
		}
		$answer['message'] = implode( ' ', $lines );
		return $answer;
	}

	private function by_name( array $answer, string $query ): array {
		$answer['mode'] = 'name';
		$words          = Text::tokens( $query );
		$items          = $this->match_names( $words, null );

		if ( ! self::has_possible( $items ) ) {
			// "john olson minot": try the name without the town, nearest that town first.
			$split = count( $words ) > 1 ? $this->places->trailing_town( $words ) : null;
			if ( null !== $split ) {
				$near_items = $this->match_names( $split[0], $split[1] );
				if ( $near_items ) {
					$items           = $near_items;
					$answer['place'] = $split[1];
				}
			}
		}

		if ( ! self::has_possible( $items ) ) {
			// No active agent by that name, but a departed one: say so and show who is near their office.
			$gone = $this->departed_match( $words );
			if ( null !== $gone ) {
				$departed = $this->departed( $answer, $gone );
				if ( null !== $departed ) {
					return $departed;
				}
			}
		}

		$results     = array_values( array_filter( $items, static fn( $item ) => 'match' === $item['group'] ) );
		$suggestions = array_values( array_filter( $items, static fn( $item ) => 'suggestion' === $item['group'] ) );

		$answer['results']     = self::finish( $results );
		$answer['suggestions'] = self::finish( $suggestions );

		if ( $results ) {
			$answer['status']  = 'results';
			$answer['summary'] = null !== $answer['place']
				? sprintf(
					/* translators: 1: number of agents, 2: search, 3: place. */
					_n( '%1$d possible match for “%2$s”, nearest %3$s first', '%1$d possible matches for “%2$s”, nearest %3$s first', count( $results ), 'agent-directory' ),
					count( $results ),
					$query,
					$answer['place']['label']
				)
				: sprintf(
					/* translators: 1: number of agents, 2: search. */
					_n( '%1$d possible match for “%2$s”', '%1$d possible matches for “%2$s”', count( $results ), 'agent-directory' ),
					count( $results ),
					$query
				);
			return $answer;
		}

		$answer['status'] = $suggestions ? 'suggestions' : 'none';
		/* translators: %s: search. */
		$answer['summary'] = sprintf( __( 'No agent found for “%s”.', 'agent-directory' ), $query );

		foreach ( $this->places->similar_towns( $query ) as $town ) {
			$answer['alternatives'][] = array(
				/* translators: %s: town name. */
				'label' => sprintf( __( 'Agents near %s', 'agent-directory' ), $town ),
				'query' => $town,
			);
		}
		if ( $suggestions || $answer['alternatives'] ) {
			$answer['message'] = __( 'Did you mean:', 'agent-directory' );
		}
		return $answer;
	}

	/**
	 * @param string[]   $words Normalized words.
	 * @param array|null $place Sort by distance from here, when the search named a town.
	 */
	private function match_names( array $words, ?array $place ): array {
		$items = array();
		foreach ( $this->agents as $agent ) {
			$match = NameMatcher::match( $words, $agent );
			if ( null === $match ) {
				continue;
			}
			$item          = $this->item( $agent, $place );
			$item['group'] = $match['level'] >= NameMatcher::POSSIBLE ? 'match' : 'suggestion';
			$item['match'] = $match['code'];
			$item['why']   = self::why( $match, implode( ' ', $words ) );
			$item['level'] = $match['level'];
			$items[]       = $item;
		}
		usort(
			$items,
			static fn( $a, $b ) => array( -$a['level'], $a['distance'] ?? 0, $a['sort_name'] ) <=> array( -$b['level'], $b['distance'] ?? 0, $b['sort_name'] )
		);
		return $items;
	}

	private static function has_possible( array $items ): bool {
		foreach ( $items as $item ) {
			if ( 'match' === $item['group'] ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Why an agent matched, in words a visitor understands.
	 */
	private static function why( array $match, string $searched ): string {
		$part = $match['part'];
		switch ( $match['code'] ) {
			case 'exact':
				if ( 'first' === $part['field'] && '' !== $part['preferred'] ) {
					/* translators: 1: legal first name, 2: name the agent goes by. */
					return sprintf( __( 'Exact match: legal first name %1$s, goes by %2$s', 'agent-directory' ), $part['name'], $part['preferred'] );
				}
				return __( 'Exact match', 'agent-directory' );
			case 'nickname':
				// Short form first, whichever side typed it: "Will for William", "Cassie for Cassandra".
				$searched_name = ucfirst( $part['word'] );
				[ $short, $formal ] = Nicknames::is_formal( $part['word'] ) ? array( $part['name'], $searched_name ) : array( $searched_name, $part['name'] );
				/* translators: 1: short form of a first name, 2: the formal name. */
				return sprintf( __( 'Nickname: %1$s for %2$s', 'agent-directory' ), $short, $formal );
			case 'middle_name':
				/* translators: %s: middle name. */
				return sprintf( __( 'Matches middle name %s', 'agent-directory' ), $part['name'] );
			case 'prefix':
				/* translators: %s: what the visitor typed. */
				return sprintf( __( 'Name starts with “%s”', 'agent-directory' ), $searched );
			case 'close_spelling':
				return __( 'Similar spelling', 'agent-directory' );
			case 'middle_differs':
				return '' === $part['name']
					? __( 'No middle name on file', 'agent-directory' )
					/* translators: %s: middle name. */
					: sprintf( __( 'Different middle name: %s', 'agent-directory' ), $part['name'] );
		}
		return '';
	}

	/**
	 * One agent as a result row, measured from a place when there is one.
	 */
	private function item( array $agent, ?array $place ): array {
		$offices = $agent['offices'];
		$nearest = $offices[0] ?? null;
		$miles   = null;
		if ( null !== $place ) {
			foreach ( $offices as $office ) {
				if ( null === $office['lat'] || null === $office['lng'] ) {
					continue;
				}
				$d = Places::miles( $place['lat'], $place['lng'], $office['lat'], $office['lng'] );
				if ( null === $miles || $d < $miles ) {
					$miles   = $d;
					$nearest = $office;
				}
			}
		}

		$other_towns = array();
		foreach ( $offices as $office ) {
			if ( $office !== $nearest && '' !== $office['city'] ) {
				$other_towns[] = $office['city'];
			}
		}

		return array(
			'id'             => $agent['id'],
			'source_id'      => $agent['source_id'],
			'name'           => $agent['name'],
			'url'            => $agent['url'],
			'group'          => '',
			'match'          => '',
			'why'            => '',
			'town'           => $nearest ? trim( $nearest['city'] . ', ' . $nearest['state'], ', ' ) : '',
			'primary_town'   => $offices ? $offices[0]['city'] : '',
			'office'         => $nearest['label'] ?? '',
			'other_towns'    => $other_towns,
			'distance'       => null === $miles ? null : round( $miles, 1 ),
			'distance_label' => null === $miles ? '' : self::miles_label( round( $miles, 1 ) ),
			'lines'          => $agent['lines'],
			'phone'          => $agent['phone'],
			'phone_link'     => $agent['phone_link'],
			'sort_name'      => Text::normalize( $agent['last'] . ' ' . $agent['name'] . ' ' . ( $offices[0]['city'] ?? '' ) ),
			'level'          => 0,
		);
	}

	public static function miles_label( float $miles ): string {
		if ( $miles < 1 ) {
			return __( 'Under 1 mile away', 'agent-directory' );
		}
		$rounded = (int) round( $miles );
		/* translators: %d: miles. */
		return sprintf( _n( '%d mile away', '%d miles away', $rounded, 'agent-directory' ), $rounded );
	}

	/**
	 * Drops sorting-only keys.
	 */
	private static function finish( array $items ): array {
		return array_map(
			static function ( $item ) {
				unset( $item['sort_name'], $item['level'] );
				return $item;
			},
			array_values( $items )
		);
	}
}
