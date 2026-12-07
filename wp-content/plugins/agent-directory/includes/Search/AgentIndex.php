<?php
/**
 * The agents the finder searches.
 *
 * @package AgentDirectory
 */

namespace AgentDirectory\Search;

use AgentDirectory\Bindings\AgentData;
use AgentDirectory\PostType;

defined( 'ABSPATH' ) || exit;

/**
 * Loads every agent a visitor may find: published Agent posts whose agent
 * system status isn't "departed". Drafts, private, trashed and departed
 * agents never appear in results.
 *
 * Display strings (name, phone, lines of business) come from
 * AgentData::values(), the same resolver profile pages use, so search
 * results and profiles always agree.
 */
final class AgentIndex {

	/** @var array<int, array>|null */
	private static ?array $agents = null;

	/** @var array<int, array>|null */
	private static ?array $departed = null;

	/**
	 * @return array<int, array> Agents keyed by post ID.
	 */
	public static function all(): array {
		self::load();
		return self::$agents;
	}

	/**
	 * Published agents the agent system marks as departed. Never search
	 * results: the finder only uses them to say an agent has left and to
	 * search near their former office, as the departed profile page does.
	 *
	 * @return array<int, array> Agents keyed by post ID.
	 */
	public static function departed(): array {
		self::load();
		return self::$departed;
	}

	private static function load(): void {
		if ( null !== self::$agents ) {
			return;
		}

		$ids = get_posts(
			array(
				'post_type'        => PostType::NAME,
				'post_status'      => 'publish',
				'numberposts'      => -1,
				'fields'           => 'ids',
				'orderby'          => 'ID',
				'order'            => 'ASC',
				'suppress_filters' => false,
			)
		);

		self::$agents   = array();
		self::$departed = array();
		foreach ( $ids as $id ) {
			$id = (int) $id;
			if ( 'departed' === get_post_meta( $id, 'agent_status', true ) ) {
				self::$departed[ $id ] = self::agent( $id );
				continue;
			}
			self::$agents[ $id ] = self::agent( $id );
		}
	}

	/**
	 * Forget the loaded agents (after a sync in the same request, and in tests).
	 */
	public static function flush(): void {
		self::$agents   = null;
		self::$departed = null;
	}

	private static function agent( int $id ): array {
		$values  = AgentData::values( $id );
		$offices = array();
		foreach ( (array) get_post_meta( $id, 'agent_offices', true ) as $office ) {
			if ( ! is_array( $office ) ) {
				continue;
			}
			$offices[] = array(
				'label' => (string) ( $office['label'] ?? '' ),
				'city'  => (string) ( $office['city'] ?? '' ),
				'state' => (string) ( $office['state'] ?? '' ),
				'zip'   => (string) ( $office['zip'] ?? '' ),
				'lat'   => isset( $office['lat'] ) ? (float) $office['lat'] : null,
				'lng'   => isset( $office['lng'] ) ? (float) $office['lng'] : null,
			);
		}

		$first     = $values['agent_first_name'];
		$preferred = $values['agent_preferred_name'];
		$middle    = $values['agent_middle_name'];
		$last      = $values['agent_last_name'];

		return array(
			'id'          => $id,
			'source_id'   => $values['agent_source_id'],
			'name'        => $values['agent_display_name'],
			'first'       => $first,
			'preferred'   => $preferred,
			'middle'      => $middle,
			'last'        => $last,
			// Normalized for matching. Spaces are dropped so a two-word last name is one word.
			'n_first'     => str_replace( ' ', '', Text::normalize( $first ) ),
			'n_preferred' => str_replace( ' ', '', Text::normalize( $preferred ) ),
			'n_middle'    => str_replace( ' ', '', Text::normalize( $middle ) ),
			'n_last'      => str_replace( ' ', '', Text::normalize( $last ) ),
			'url'         => (string) get_permalink( $id ),
			'phone'       => $values['agent_phone_display'],
			'phone_link'  => $values['agent_phone_link'],
			'lines'       => $values['agent_lines_label'],
			// Line of business slugs (AgentMeta::LINES keys), for the finder's line filter.
			'line_slugs'  => array_values( array_map( 'strval', (array) get_post_meta( $id, 'agent_lines', true ) ) ),
			'offices'     => $offices,
		);
	}
}
