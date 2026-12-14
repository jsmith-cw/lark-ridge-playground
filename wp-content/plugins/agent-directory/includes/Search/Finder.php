<?php
/**
 * The agent finder's search service.
 *
 * @package AgentDirectory
 */

namespace AgentDirectory\Search;

use AgentDirectory\AgentMeta;
use const AgentDirectory\DIR;

defined( 'ABSPATH' ) || exit;

/**
 * One search, one answer, used by the finder block, the REST endpoint and
 * `wp agents search`, so all three always return the same thing.
 *
 * How a search is read, in order:
 *
 * 1. Empty: nothing to search yet (the block shows its prompt). A finder set
 *    to list its agents before a search ($list) lists every agent it shows,
 *    by last name, instead.
 * 2. A five-digit ZIP code (or ZIP+4): agents near that ZIP's center.
 * 3. A town name, with or without the state: agents near the town's
 *    center. A town name wins over a name search; no agent's first or last
 *    name is also a town in the demo data.
 * 4. The name of a line of business the finder knows, as its label or its
 *    slug ("farm and ranch", "farm-ranch", "business"), or several joined
 *    by "and" or "or" ("home and auto"): every agent who writes any of
 *    them, by last name, like a finder set to list its agents with that
 *    line, and a note saying why. It replaces the finder's own line filter.
 *    No other words are read as lines: "farm" alone is still a name.
 * 5. Anything else is a name, matched by NameMatcher's rules. "Olson, John"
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
 * A line of business filter (the block's setting, or ?line= in the URL)
 * narrows town and ZIP searches to agents who write any of those lines.
 * Some lines have few agents covering wide areas, so a filtered search
 * widens the same way, and when even 100 miles finds nobody it lists the
 * NEAREST_BEYOND nearest agents who write it, however far, and says so.
 * A name search with a filter lists the agents who write the line as its
 * matches, and other agents the name matches in their own group (`others`),
 * so someone looking for their own agent still finds them.
 *
 * A name with no active match that names a departed agent (exactly or by
 * nickname) says there is no current listing for them and lists agents near
 * that agent's former primary office, agents who write all of the departed
 * agent's lines first (each marked with a note), then by distance. The
 * departed profile's finder link lands on this same answer.
 *
 * Results are complete: nothing is cut off or paged.
 *
 * Search rules come first (Agents > Search rules, see MissedSearches\Rules).
 * A rule matches only the whole search, read the way names are read
 * (Text::normalize(): case, accents and punctuation don't matter), so a
 * search that matches no rule takes the path above, unchanged, and no rule
 * can change a search that already works unless someone writes one for that
 * exact phrase. A "search for instead" rule answers as if the visitor had
 * typed its target, read without rules, so a rule pointing at another
 * rule's phrase applies once and never loops. A "show an agent" rule lists
 * that one agent, whatever the finder's line filter. Every result a rule
 * produced says so in its `why`, and the answer carries `rule`.
 */
final class Finder {

	public const RADIUS_OPTIONS = array( 10, 25, 50, 100 );
	public const DEFAULT_RADIUS = 25;

	/** How many agents a filtered search lists when nobody who writes the line is within 100 miles. */
	public const NEAREST_BEYOND = 3;

	/** Longest search kept, in characters. */
	public const MAX_LENGTH = 100;

	/**
	 * @param array<int, array>    $agents   Searchable agents, from AgentIndex::all().
	 * @param Places               $places   Towns and ZIP codes.
	 * @param array<int, array>    $departed Departed agents, from AgentIndex::departed(), only to say there is no current listing for them.
	 * @param array<string, array> $rules    Search rules keyed by rule_key() of their phrase, from MissedSearches\Rules::for_finder().
	 */
	public function __construct( private array $agents, private Places $places, private array $departed = array(), private array $rules = array() ) {}

	public static function instance(): self {
		static $places = null;
		$places ??= Places::from_file( DIR . '/data/zip-centroids.json' );
		return new self( AgentIndex::all(), $places, AgentIndex::departed(), \AgentDirectory\MissedSearches\Rules::for_finder() );
	}

	/**
	 * The same finder with no search rules: what a search finds on its own.
	 */
	public function without_rules(): self {
		$plain        = clone $this;
		$plain->rules = array();
		return $plain;
	}

	/**
	 * How a search is compared with a rule's phrase: cleaned as the finder
	 * keeps it, then read as names are (lowercase, no accents, punctuation as
	 * spaces). "  Crop-Hail! " and "crop hail" are the same phrase.
	 */
	public static function rule_key( string $query ): string {
		return Text::normalize( self::clean_query( $query ) );
	}

	/**
	 * A radius from user input, snapped to one of the offered options.
	 */
	public static function radius( mixed $value, int $fallback = self::DEFAULT_RADIUS ): int {
		$value = (int) $value;
		return in_array( $value, self::RADIUS_OPTIONS, true ) ? $value : $fallback;
	}

	/**
	 * Line of business slugs from a setting or the URL ("farm-ranch",
	 * "home,auto" or an array): known lines only, in AgentMeta::LINES order.
	 *
	 * @return string[]
	 */
	public static function lines( mixed $value ): array {
		$given = is_array( $value ) ? $value : explode( ',', (string) $value );
		$given = array_map( static fn( $slug ) => sanitize_key( (string) $slug ), $given );
		return array_values( array_intersect( array_keys( AgentMeta::LINES ), $given ) );
	}

	/**
	 * Lines in words, for "agents who write ___ insurance": "farm and ranch", "home or auto".
	 *
	 * @param string[] $lines Slugs from lines().
	 */
	public static function lines_label( array $lines ): string {
		$words = array_map( static fn( $slug ) => strtolower( AgentMeta::LINES[ $slug ] ?? $slug ), $lines );
		if ( count( $words ) < 2 ) {
			return (string) ( $words[0] ?? '' );
		}
		$last = array_pop( $words );
		/* translators: 1: comma-separated lines of business, 2: the last one. */
		return sprintf( __( '%1$s or %2$s', 'agent-directory' ), implode( ', ', $words ), $last );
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
	 * @param int      $radius Miles, for place searches.
	 * @param string[] $lines  Only agents who write any of these lines (slugs). Empty for everyone.
	 * @param bool     $list   With nothing typed, list every agent the finder shows instead of nothing.
	 * @return array{
	 *   query: string, mode: string, status: string, radius: int, radius_requested: int, widened: bool,
	 *   lines: string[], lines_label: string, beyond: bool, others: array[],
	 *   radius_options: int[], place: array|null, departed: array|null, summary: string, message: string,
	 *   results: array[], suggestions: array[], alternatives: array[]
	 * } `radius` is the distance actually searched; it is larger than `radius_requested` when the search widened.
	 * `beyond` is true when a filtered search found nobody within 100 miles and lists the nearest instead.
	 * `others` are agents a filtered name search matched who don't write the line.
	 * `rule` (phrase, type, target, why) is there only when a search rule answered; see by_rule().
	 */
	public function search( string $query, int $radius = self::DEFAULT_RADIUS, array $lines = array(), bool $list = false ): array {
		$ruled = $this->rules ? $this->by_rule( $query, $radius, $lines, $list ) : null;
		if ( null !== $ruled ) {
			return $ruled;
		}

		$query  = self::clean_query( $query );
		$radius = self::radius( $radius );
		$lines  = self::lines( $lines );

		$answer = array(
			'query'          => $query,
			'mode'           => 'none',
			'status'         => 'empty',
			'radius'           => $radius,
			'radius_requested' => $radius,
			'widened'          => false,
			'lines'            => $lines,
			'lines_label'      => self::lines_label( $lines ),
			'beyond'           => false,
			'others'           => array(),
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
			return $list ? $this->listing( $answer ) : $answer;
		}

		if ( preg_match( '/^(\d{5})(?:\s*-?\s*\d{4})?$/', $query, $zip ) ) {
			$place = $this->places->zip( $zip[1] );
			if ( null === $place ) {
				$answer['mode']    = 'place';
				$answer['status']  = 'none';
				/* translators: %s: ZIP code. */
				$answer['summary'] = sprintf( __( 'We don’t have the ZIP code %s on file.', 'agent-directory' ), $zip[1] );
				$answer['message'] = __( 'It may be outside the area Lark Ridge agents serve. Try the name of the nearest town instead.', 'agent-directory' );
				return $answer;
			}
			return $this->near( $answer, $place, $radius );
		}

		$name_query = $this->split_state( $query );
		$town = $this->places->town( $name_query );
		if ( null !== $town ) {
			return $this->near( $answer, $town, $radius );
		}

		$named = self::line_names( $query );
		if ( $named ) {
			return $this->by_line( $answer, $named );
		}

		return $this->by_name( $answer, $name_query );
	}

	/**
	 * The answer from a search rule for the whole search, or null when no
	 * rule matches (or a "show an agent" rule's agent isn't listed now), so
	 * the search goes on as usual.
	 *
	 * @param string[] $lines Line slugs.
	 */
	private function by_rule( string $query, int $radius, array $lines, bool $list ): ?array {
		$rule = $this->rules[ self::rule_key( $query ) ] ?? null;
		if ( null === $rule ) {
			return null;
		}
		$plain  = $this->without_rules();
		$phrase = (string) $rule['phrase'];

		if ( 'agent' === $rule['type'] ) {
			$agent = null;
			foreach ( $this->agents as $candidate ) {
				if ( '' !== (string) $rule['agent'] && $candidate['source_id'] === $rule['agent'] ) {
					$agent = $candidate;
					break;
				}
			}
			if ( null === $agent ) {
				return null;
			}
			/* translators: %s: the search phrase a rule answers. */
			$why           = sprintf( __( 'Search rule: chosen for “%s”', 'agent-directory' ), $phrase );
			$item          = $this->item( $agent, null );
			$item['group'] = 'match';
			$item['match'] = 'rule';
			$item['why']   = $why;

			// The empty answer's shape, without a line filter: the chosen agent is shown whatever lines they write.
			$answer            = $plain->search( '', $radius );
			$answer['query']   = self::clean_query( $query );
			$answer['mode']    = 'rule';
			$answer['status']  = 'results';
			$answer['results'] = self::finish( array( $item ) );
			/* translators: %s: what the visitor searched for. */
			$answer['summary'] = sprintf( __( 'The agent for “%s”', 'agent-directory' ), $answer['query'] );
		} else {
			$target = (string) $rule['target'];
			/* translators: 1: the search phrase a rule answers, 2: the search it stands for. */
			$why    = sprintf( __( 'Search rule: %1$s means %2$s', 'agent-directory' ), $phrase, $target );
			$answer = $plain->search( $target, $radius, $lines, $list );
			foreach ( array( 'results', 'others' ) as $group ) {
				foreach ( $answer[ $group ] as &$item ) {
					$item['why'] = $why;
				}
				unset( $item );
			}
		}

		$answer['rule'] = array(
			'phrase' => $phrase,
			'type'   => 'agent' === $rule['type'] ? 'agent' : 'search',
			'target' => 'agent' === $rule['type'] ? (string) $rule['agent'] : (string) $rule['target'],
			'why'    => $why,
		);
		return $answer;
	}

	/**
	 * The lines of business a search names, or none. Each line counts by its
	 * label or its slug, read like any search (so "Farm and ranch" and
	 * "farm-ranch" both work), and several may be joined by "and" or "or".
	 * Any other word means it isn't a line name.
	 *
	 * @return string[] Slugs, in AgentMeta::LINES order.
	 */
	public static function line_names( string $query ): array {
		$forms = array();
		foreach ( AgentMeta::LINES as $slug => $label ) {
			$forms[ Text::normalize( $label ) ] = $slug;
			$forms[ Text::normalize( $slug ) ]  = $slug;
		}
		// Longest first, so "farm and ranch" is one line, not "farm", "and", "ranch".
		uksort( $forms, static fn( $a, $b ) => strlen( $b ) <=> strlen( $a ) );

		$rest  = Text::normalize( $query );
		$named = array();
		while ( '' !== $rest ) {
			$found = null;
			foreach ( $forms as $form => $slug ) {
				if ( $rest === $form || str_starts_with( $rest, $form . ' ' ) ) {
					$found = $form;
					break;
				}
			}
			if ( null === $found ) {
				return array();
			}
			$named[] = $forms[ $found ];
			$rest    = ltrim( substr( $rest, strlen( $found ) ) );
			if ( '' !== $rest ) {
				$rest = (string) preg_replace( '/^(?:and|or) /', '', $rest );
			}
		}
		return self::lines( $named );
	}

	/**
	 * Every agent who writes the lines a search named, by last name, with a note saying why.
	 *
	 * @param string[] $lines Slugs from line_names().
	 */
	private function by_line( array $answer, array $lines ): array {
		$answer['lines']       = $lines;
		$answer['lines_label'] = self::lines_label( $lines );
		$answer                = $this->listing( $answer );
		$answer['mode']        = 'line';
		$answer['message']     = _n(
			'That’s a line of business, so here is every agent who writes it, by last name.',
			'Those are lines of business, so here is every agent who writes one of them, by last name.',
			count( $lines ),
			'agent-directory'
		);
		return $answer;
	}

	/**
	 * Every agent the finder shows (those who write its lines, if it has
	 * any), by last name, before anyone searches.
	 */
	private function listing( array $answer ): array {
		$items = array();
		foreach ( $this->agents as $agent ) {
			if ( ! self::writes( $agent, $answer['lines'] ) ) {
				continue;
			}
			$item          = $this->item( $agent, null );
			$item['group'] = 'match';
			$item['match'] = 'listed';
			$items[]       = $item;
		}
		usort( $items, static fn( $a, $b ) => $a['sort_name'] <=> $b['sort_name'] );

		$count            = count( $items );
		$answer['mode']   = 'list';
		$answer['status'] = $items ? 'results' : 'none';
		$answer['results'] = self::finish( $items );
		$answer['summary'] = $answer['lines']
			/* translators: 1: number of agents, 2: lines of business, such as "farm and ranch". */
			? sprintf( _n( '%1$d agent who writes %2$s insurance', '%1$d agents who write %2$s insurance', $count, 'agent-directory' ), $count, $answer['lines_label'] )
			/* translators: %d: number of agents. */
			: sprintf( _n( '%d agent', '%d agents', $count, 'agent-directory' ), $count );
		return $answer;
	}

	/**
	 * Whether an agent writes any of the lines (always, with no lines).
	 *
	 * @param string[] $lines Line slugs.
	 */
	private static function writes( array $agent, array $lines ): bool {
		return ! $lines || (bool) array_intersect( $lines, $agent['line_slugs'] ?? array() );
	}

	/**
	 * Reads a comma. "Olson, John" becomes "John Olson"; "Minot, ND" and
	 * "Bismarck, ND 58501" become the town; "John Olson, Minot" (a name,
	 * then a town) becomes "John Olson Minot", which the name search reads
	 * as a name near a town.
	 */
	private function split_state( string $query ): string {
		if ( ! str_contains( $query, ',' ) ) {
			return $query;
		}
		[ $before, $after ] = array_map( 'trim', explode( ',', $query, 2 ) );
		$after_normalized   = Text::normalize( $after );
		if ( '' === $after_normalized || preg_match( '/^(?:nd|north dakota)(?:\s+\d{5}(?:\s*-?\s*\d{4})?)?$/', $after_normalized ) ) {
			return $before;
		}
		if ( null !== $this->places->town( $after ) ) {
			return $before . ' ' . $after;
		}
		return $after . ' ' . $before;
	}

	/**
	 * Agents near a place, widening the radius until someone is found.
	 */
	private function near( array $answer, array $place, int $radius ): array {
		$answer['mode']  = 'place';
		$answer['place'] = $place;

		$lines = $answer['lines'];
		$all   = array();
		foreach ( $this->agents as $agent ) {
			if ( ! self::writes( $agent, $lines ) ) {
				continue;
			}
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
		$label             = $answer['lines_label'];

		if ( ! $within && $lines && $all ) {
			// Few agents write this line here: list the nearest ones, however far.
			$within           = array_slice( $all, 0, self::NEAREST_BEYOND );
			$answer['beyond'] = true;
		}

		if ( ! $within ) {
			$answer['status']  = 'none';
			$answer['summary'] = $lines
				/* translators: 1: miles, 2: place, 3: lines of business, such as "farm and ranch". */
				? sprintf( __( 'No agents who write %3$s insurance within %1$d miles of %2$s.', 'agent-directory' ), $searched, $place['label'], $label )
				/* translators: 1: miles, 2: place. */
				: sprintf( __( 'No agents within %1$d miles of %2$s.', 'agent-directory' ), $searched, $place['label'] );
			return $answer;
		}

		foreach ( $within as &$item ) {
			$item['group'] = 'match';
			$item['match'] = 'nearby';
			$item['why']   = $answer['beyond']
				? __( 'Among the nearest', 'agent-directory' )
				/* translators: %d: miles. */
				: sprintf( _n( 'Within %d mile', 'Within %d miles', $searched, 'agent-directory' ), $searched );
		}
		unset( $item );

		$answer['status']  = 'results';
		$answer['results'] = self::finish( $within );
		$count             = count( $within );
		if ( $answer['beyond'] ) {
			$answer['summary'] = sprintf(
				/* translators: 1: number of agents, 2: lines of business, 3: place. */
				_n( 'The nearest agent who writes %2$s insurance to %3$s', 'The %1$d nearest agents who write %2$s insurance to %3$s', $count, 'agent-directory' ),
				$count,
				$label,
				$place['label']
			);
			/* translators: %s: lines of business. */
			$answer['message'] = sprintf( __( 'No agents who write %s insurance within 100 miles, so these are the nearest.', 'agent-directory' ), $label );
			return $answer;
		}
		$answer['summary'] = $lines
			? sprintf(
				/* translators: 1: number of agents, 2: miles, 3: place, 4: lines of business, such as "farm and ranch". */
				_n( '%1$d agent who writes %4$s insurance within %2$d miles of %3$s', '%1$d agents who write %4$s insurance within %2$d miles of %3$s', $count, 'agent-directory' ),
				$count,
				$searched,
				$place['label'],
				$label
			)
			: sprintf(
				/* translators: 1: number of agents, 2: miles, 3: place. */
				_n( '%1$d agent within %2$d miles of %3$s', '%1$d agents within %2$d miles of %3$s', $count, 'agent-directory' ),
				$count,
				$searched,
				$place['label']
			);
		if ( $answer['widened'] ) {
			$answer['message'] = self::widened_note( $empty, $searched, $label );
		}
		return $answer;
	}

	private static function widened_note( int $empty, int $searched, string $label = '' ): string {
		return '' !== $label
			/* translators: 1: widest distance that found no agents, 2: distance searched in the end, 3: lines of business. */
			? sprintf( __( 'No agents who write %3$s insurance within %1$d miles, so we searched within %2$d miles.', 'agent-directory' ), $empty, $searched, $label )
			/* translators: 1: widest distance that found no agents, 2: distance searched in the end. */
			: sprintf( __( 'No agents within %1$d miles, so we searched within %2$d miles.', 'agent-directory' ), $empty, $searched );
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
	 * "We couldn’t find a current listing for Dale Kvamme", then agents near
	 * that agent's former office, those who write all of the same lines first.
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
			'name'        => $agent['name'],
			'source_id'   => $agent['source_id'],
			'town'        => $place['label'],
			'zip'         => $place['zip'],
			'lines'       => $agent['line_slugs'],
			'lines_label' => $agent['lines'],
		);
		/* translators: %s: agent name. */
		$answer['summary'] = sprintf( __( 'We couldn’t find a current listing for %s.', 'agent-directory' ), $agent['name'] );

		// Agents who write every line the departed agent wrote first, then by distance as before (usort is stable).
		if ( $agent['line_slugs'] && $answer['results'] ) {
			$writes = array_column( $this->agents, 'line_slugs', 'id' );
			foreach ( $answer['results'] as &$item ) {
				if ( ! array_diff( $agent['line_slugs'], $writes[ $item['id'] ] ?? array() ) ) {
					/* translators: %s: agent name. */
					$item['note'] = sprintf( __( 'Writes the same lines as %s', 'agent-directory' ), $agent['name'] );
				}
			}
			unset( $item );
			usort( $answer['results'], static fn( $a, $b ) => ( '' === $a['note'] ) <=> ( '' === $b['note'] ) );
		}

		$town = '' !== $office['city'] ? $office['city'] : $place['label'];
		if ( $answer['results'] ) {
			/* translators: %s: town. */
			$lines = array( sprintf( __( 'Here are agents near %s.', 'agent-directory' ), $town ) );
			if ( $answer['widened'] ) {
				$lines[] = $answer['message']; // The widened note from near().
			}
		} else {
			/* translators: 1: miles, 2: town. */
			$lines = array( sprintf( __( 'We found no agents within %1$d miles of %2$s.', 'agent-directory' ), $answer['radius'], $town ) );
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
			// No active agent by that name, but a departed one: say there's no current listing and show who is near their office.
			$gone = $this->departed_match( $words );
			if ( null !== $gone ) {
				$departed = $this->departed( $answer, $gone );
				if ( null !== $departed ) {
					return $departed;
				}
			}
		}

		$lines       = $answer['lines'];
		$label       = $answer['lines_label'];
		$matches     = array_values( array_filter( $items, static fn( $item ) => 'match' === $item['group'] ) );
		$results     = array_values( array_filter( $matches, static fn( $item ) => self::writes( $item, $lines ) ) );
		$others      = array_values( array_filter( $matches, static fn( $item ) => ! self::writes( $item, $lines ) ) );
		$suggestions = array_values( array_filter( $items, static fn( $item ) => 'suggestion' === $item['group'] ) );

		$answer['results']     = self::finish( $results );
		$answer['others']      = self::finish( $others );
		$answer['suggestions'] = self::finish( $suggestions );

		if ( $results && $lines ) {
			$answer['status']  = 'results';
			$answer['summary'] = sprintf(
				/* translators: 1: number of agents, 2: search, 3: lines of business, such as "farm and ranch". */
				_n( '%1$d possible match for “%2$s” who writes %3$s insurance', '%1$d possible matches for “%2$s” who write %3$s insurance', count( $results ), 'agent-directory' ),
				count( $results ),
				$query,
				$label
			);
			return $answer;
		}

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

		$answer['status']  = $suggestions ? 'suggestions' : 'none';
		$answer['summary'] = $others
			/* translators: 1: search, 2: lines of business, such as "farm and ranch". */
			? sprintf( __( 'No agent who writes %2$s insurance found for “%1$s”.', 'agent-directory' ), $query, $label )
			/* translators: %s: search. */
			: sprintf( __( 'No agent found for “%s”.', 'agent-directory' ), $query );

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
			'note'           => '', // "Writes the same lines as ...", only after a departed agent's name.
			'town'           => $nearest ? trim( $nearest['city'] . ', ' . $nearest['state'], ', ' ) : '',
			'primary_town'   => $offices ? $offices[0]['city'] : '',
			'office'         => $nearest['label'] ?? '',
			'other_towns'    => $other_towns,
			'distance'       => null === $miles ? null : round( $miles, 1 ),
			'distance_label' => null === $miles ? '' : self::miles_label( round( $miles, 1 ) ),
			'lines'          => $agent['lines'],
			'line_slugs'     => $agent['line_slugs'] ?? array(),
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
				unset( $item['sort_name'], $item['level'], $item['line_slugs'] );
				return $item;
			},
			array_values( $items )
		);
	}
}
