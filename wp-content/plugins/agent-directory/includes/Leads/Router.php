<?php
/**
 * Decides which agent a quote request goes to, and says why in plain words.
 *
 * @package AgentDirectory
 */

namespace AgentDirectory\Leads;

use AgentDirectory\AgentMeta;

defined( 'ABSPATH' ) || exit;

/**
 * Rules, in order:
 *
 * 1. Came from an agent's profile (the Get a quote button carries their agent
 *    system ID): the request goes to that agent, as long as they're published
 *    and active. Their lines don't matter; they're the visitor's agent.
 * 2. Otherwise, round robin: active agents who write every line the visitor
 *    chose (or, if nobody does, the most of them), with an office within 50
 *    miles of the ZIP, then 100 miles, then the three nearest in the state.
 *    Among those, the agent who has waited longest since their last routed
 *    request gets it; ties go to the nearer agent.
 *
 * The rotation is the only thing routing writes: one option mapping agent
 * system IDs to a turn number. It holds no visitor data.
 */
final class Router {

	public const ROTATION_OPTION = 'agent_directory_lead_rotation';

	/** Search radii, miles, tried in order. */
	private const RADII = array( 50, 100 );

	/** How many agents share the rotation when nobody is within the largest radius. */
	private const NEAREST = 3;

	/** Most rotation rows the confirmation lists. */
	private const TABLE_ROWS = 8;

	/**
	 * @param string[] $lines        Line slugs the visitor chose.
	 * @param string   $zip          Visitor's ZIP.
	 * @param string   $requested_id Agent system ID carried from a profile, or ''.
	 * @param bool     $commit       Advance the rotation. False to preview.
	 * @return array{method: string, agent: array|null, summary: string, steps: string[], pool: array[], zip: array|null}
	 */
	public function route( array $lines, string $zip, string $requested_id, bool $commit = true ): array {
		$lines       = array_values( array_intersect( $lines, array_keys( AgentMeta::LINES ) ) );
		$lines_label = self::lines_label( $lines );
		$place       = ZipLocator::locate( $zip );
		$steps       = array();

		if ( '' !== $requested_id ) {
			$post_id = Agents::find( $requested_id );
			if ( $post_id ) {
				$agent   = Agents::summary( $post_id );
				$missing = array_diff( $lines, (array) get_post_meta( $post_id, 'agent_lines', true ) );
				$steps[] = sprintf(
					/* translators: 1: agent name, 2: agent system ID. */
					__( 'You started from %1$s\'s profile. The Get a quote button carried their agent ID, %2$s, to this form.', 'agent-directory' ),
					$agent['name'],
					$agent['source_id']
				);
				$steps[] = sprintf(
					/* translators: %s: agent name. */
					__( 'So the request goes straight to %s. Round robin is skipped, and the lead is credited to them.', 'agent-directory' ),
					$agent['name']
				);
				if ( $missing ) {
					$steps[] = sprintf(
						/* translators: 1: agent name, 2: lines of business. */
						__( '%1$s doesn\'t write %2$s, according to the agent system. They stay your agent and can bring in a colleague for that part.', 'agent-directory' ),
						$agent['first_name'],
						self::lines_label( $missing )
					);
				}
				return array(
					'method'  => 'profile',
					'agent'   => $agent,
					/* translators: %s: agent name. */
					'summary' => sprintf( __( 'Sent to %s, the agent whose profile you came from.', 'agent-directory' ), $agent['name'] ),
					'steps'   => $steps,
					'pool'    => array(),
					'zip'     => $place,
				);
			}
			$steps[] = sprintf(
				/* translators: %s: agent system ID. */
				__( 'The link named agent %s, but that agent isn\'t active on the site, so we matched you with someone instead.', 'agent-directory' ),
				$requested_id
			);
		} else {
			$steps[] = __( 'You didn\'t come from an agent\'s profile, so we matched you with an agent.', 'agent-directory' );
		}

		$candidates = $this->candidates( $lines, $place );
		$eligible   = array_values( array_filter( $candidates, static fn( $c ) => $c['covers'] === count( $lines ) ) );
		$who        = sprintf(
			/* translators: %s: lines of business. */
			__( 'who write %s', 'agent-directory' ),
			$lines_label
		);
		if ( ! $eligible ) {
			// Nobody writes every line. Stay local: the agents within the largest
			// radius who write the most of them, or anywhere if nobody nearby does.
			$writes_some = array_filter( $candidates, static fn( $c ) => $c['covers'] > 0 );
			$nearby      = array_filter( $writes_some, static fn( $c ) => null !== $c['distance'] && $c['distance'] <= self::RADII[ count( self::RADII ) - 1 ] );
			$from        = $nearby ? $nearby : $writes_some;
			if ( $from ) {
				$best     = max( array_column( $from, 'covers' ) );
				$eligible = array_values( array_filter( $from, static fn( $c ) => $c['covers'] === $best ) );
			}
			$steps[] = sprintf(
				/* translators: %s: lines of business. */
				__( 'No active agent writes all of %s, so we looked for the agents nearby who write the most of them.', 'agent-directory' ),
				$lines_label
			);
			$who     = sprintf(
				/* translators: %s: lines of business. */
				__( 'who write the most of %s', 'agent-directory' ),
				$lines_label
			);
		}
		if ( ! $eligible ) {
			$steps[] = __( 'No active agents are published yet, so nobody could be assigned. The lead service would hold the request for the sales team.', 'agent-directory' );
			return array(
				'method'  => 'unassigned',
				'agent'   => null,
				'summary' => __( 'Not assigned: no active agents are published.', 'agent-directory' ),
				'steps'   => $steps,
				'pool'    => array(),
				'zip'     => $place,
			);
		}

		usort( $eligible, static fn( $a, $b ) => $a['distance'] <=> $b['distance'] ?: strnatcmp( $a['source_id'], $b['source_id'] ) );
		[ $pool, $where ] = $this->pool( $eligible, $place, $zip );

		$steps[] = sprintf(
			/* translators: 1: "who write farm and ranch", 2: where, such as "within 50 miles of 58501 (Bismarck)". */
			__( 'We looked for active agents %1$s %2$s.', 'agent-directory' ),
			$who,
			$where
		);

		// Longest wait first: never routed (0), then the oldest turn. Ties go to the nearer agent.
		$turns = (array) get_option( self::ROTATION_OPTION, array() );
		usort(
			$pool,
			static fn( $a, $b ) => ( (int) ( $turns[ $a['source_id'] ] ?? 0 ) <=> (int) ( $turns[ $b['source_id'] ] ?? 0 ) )
				?: ( $a['distance'] <=> $b['distance'] )
		);
		$pick  = $pool[0];
		$agent = Agents::summary( $pick['post_id'] );

		$steps[] = 1 === count( $pool )
			? __( 'Only one agent fits, so the request goes to them.', 'agent-directory' )
			: sprintf(
				/* translators: %d: number of agents, always more than one. */
				__( '%d agents qualify. They take turns: each new request goes to whoever has waited longest since their last one.', 'agent-directory' ),
				count( $pool )
			);
		$steps[] = null === $pick['distance']
			? sprintf(
				/* translators: 1: agent name, 2: town. */
				__( 'It\'s %1$s\'s turn. Their office is in %2$s.', 'agent-directory' ),
				$agent['name'],
				$pick['town']
			)
			: sprintf(
				/* translators: 1: agent name, 2: distance, 3: town. */
				__( 'It\'s %1$s\'s turn. Their office is %2$s away, in %3$s.', 'agent-directory' ),
				$agent['name'],
				self::miles_label( $pick['distance'] ),
				$pick['town']
			);

		if ( $commit ) {
			$turns[ $pick['source_id'] ] = ( $turns ? max( array_map( 'intval', $turns ) ) : 0 ) + 1;
			update_option( self::ROTATION_OPTION, $turns, false );
		}

		if ( count( $pool ) > self::TABLE_ROWS ) {
			$steps[] = sprintf(
				/* translators: %d: number of rows shown. */
				__( 'The table shows the first %d in line.', 'agent-directory' ),
				self::TABLE_ROWS
			);
		}

		$rows = array();
		foreach ( array_slice( $pool, 0, self::TABLE_ROWS ) as $index => $candidate ) {
			$rows[] = array(
				'source_id' => $candidate['source_id'],
				'name'      => $candidate['name'],
				'town'      => $candidate['town'],
				'distance'  => null === $candidate['distance'] ? '' : self::miles_label( $candidate['distance'] ),
				'queue'     => 0 === $index ? __( 'Their turn', 'agent-directory' ) : ( 1 === $index ? __( 'Next in line', 'agent-directory' ) : __( 'Waiting', 'agent-directory' ) ),
				'is_pick'   => 0 === $index,
			);
		}

		return array(
			'method'  => 'round_robin',
			'agent'   => $agent,
			/* translators: 1: agent name, 2: town. */
			'summary' => sprintf( __( 'Sent to %1$s in %2$s by round robin.', 'agent-directory' ), $agent['name'], $pick['town'] ),
			'steps'   => $steps,
			'pool'    => $rows,
			'zip'     => $place,
		);
	}

	/**
	 * Every active agent with how many of the lines they write and their nearest office's distance.
	 * town is the office that distance was measured to, so the explanation and
	 * the table never pair one office's distance with another office's town;
	 * with no ZIP to measure from, it is the primary office.
	 *
	 * @param string[]   $lines Chosen lines.
	 * @param array|null $place Located ZIP.
	 * @return array[]
	 */
	private function candidates( array $lines, ?array $place ): array {
		$out = array();
		foreach ( Agents::active() as $post_id ) {
			$values   = \AgentDirectory\Bindings\AgentData::values( $post_id );
			$offices  = (array) get_post_meta( $post_id, 'agent_offices', true );
			$distance = null;
			$town     = $values['agent_primary_office_city'];
			if ( $place ) {
				foreach ( $offices as $office ) {
					if ( empty( $office['lat'] ) || empty( $office['lng'] ) ) {
						continue;
					}
					$miles = ZipLocator::miles( $place['lat'], $place['lng'], (float) $office['lat'], (float) $office['lng'] );
					if ( null === $distance || $miles < $distance ) {
						$distance = $miles;
						$town     = implode( ', ', array_filter( array( $office['city'] ?? '', $office['state'] ?? '' ) ) );
					}
				}
			}
			$out[] = array(
				'post_id'   => $post_id,
				'source_id' => $values['agent_source_id'],
				'name'      => $values['agent_display_name'],
				'town'      => $town,
				'covers'    => count( array_intersect( $lines, (array) get_post_meta( $post_id, 'agent_lines', true ) ) ),
				'distance'  => $distance,
			);
		}
		return $out;
	}

	/**
	 * The agents who share this request's rotation, and how to describe where they are.
	 *
	 * @param array[]    $eligible Sorted nearest first.
	 * @param array|null $place    Located ZIP.
	 * @param string     $zip      ZIP as entered.
	 * @return array{0: array[], 1: string}
	 */
	private function pool( array $eligible, ?array $place, string $zip ): array {
		if ( ! $place ) {
			return array(
				$eligible,
				/* translators: %s: ZIP code. */
				sprintf( __( 'anywhere in the state, because we couldn\'t place ZIP %s', 'agent-directory' ), $zip )
			);
		}
		$label = $place['city'] ? sprintf( '%s (%s)', $place['zip'], $place['city'] ) : $place['zip'];
		foreach ( self::RADII as $radius ) {
			$pool = array_values( array_filter( $eligible, static fn( $c ) => null !== $c['distance'] && $c['distance'] <= $radius ) );
			if ( $pool ) {
				/* translators: 1: miles, 2: ZIP and town. */
				return array( $pool, sprintf( __( 'within %1$d miles of %2$s', 'agent-directory' ), $radius, $label ) );
			}
		}
		$nearest = array_slice( $eligible, 0, self::NEAREST );
		$radius  = self::RADII[ count( self::RADII ) - 1 ];
		return array(
			$nearest,
			1 === count( $nearest )
				/* translators: 1: largest radius in miles, 2: ZIP and town. */
				? sprintf( __( 'near %2$s. Nobody is within %1$d miles, so the nearest one gets it', 'agent-directory' ), $radius, $label )
				/* translators: 1: largest radius in miles, 2: ZIP and town, 3: number of agents. */
				: sprintf( __( 'near %2$s. Nobody is within %1$d miles, so the %3$d nearest share the rotation', 'agent-directory' ), $radius, $label, count( $nearest ) ),
		);
	}

	/**
	 * "farm and ranch and auto", lower case, joined the way core lists things.
	 *
	 * @param string[] $lines Line slugs.
	 */
	public static function lines_label( array $lines ): string {
		$labels = array_map( static fn( $line ) => strtolower( AgentMeta::LINES[ $line ] ?? $line ), $lines );
		return $labels ? wp_sprintf_l( '%l', $labels ) : __( 'any line', 'agent-directory' );
	}

	private static function miles_label( ?float $miles ): string {
		if ( null === $miles ) {
			return __( 'an unknown distance', 'agent-directory' );
		}
		$rounded = max( 1, (int) round( $miles ) );
		/* translators: %d: miles. */
		return sprintf( _n( '%d mile', '%d miles', $rounded, 'agent-directory' ), $rounded );
	}
}
