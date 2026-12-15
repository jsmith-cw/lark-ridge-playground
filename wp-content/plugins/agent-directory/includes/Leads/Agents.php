<?php
/**
 * The agents a quote request can go to.
 *
 * @package AgentDirectory
 */

namespace AgentDirectory\Leads;

use AgentDirectory\Bindings\AgentData;
use AgentDirectory\PostType;

defined( 'ABSPATH' ) || exit;

/**
 * Published, active agents, described with AgentData's display values so a
 * lead names the agent exactly as their profile does.
 */
final class Agents {

	/**
	 * The published, active agent with this agent system ID, or null.
	 */
	public static function find( string $source_id ): ?int {
		$source_id = self::clean_id( $source_id );
		if ( '' === $source_id ) {
			return null;
		}
		$ids = get_posts(
			array(
				'post_type'        => PostType::NAME,
				'post_status'      => 'publish',
				'numberposts'      => 1,
				'fields'           => 'ids',
				'suppress_filters' => true,
				// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- 61 posts; one lookup per quote request.
				'meta_query'       => array(
					array(
						'key'   => 'agent_source_id',
						'value' => $source_id,
					),
				),
			)
		);
		$id = (int) ( $ids[0] ?? 0 );
		return $id && 'active' === get_post_meta( $id, 'agent_status', true ) ? $id : null;
	}

	/**
	 * Every published, active agent's post ID.
	 *
	 * @return int[]
	 */
	public static function active(): array {
		return array_map(
			'intval',
			get_posts(
				array(
					'post_type'        => PostType::NAME,
					'post_status'      => 'publish',
					'numberposts'      => -1,
					'fields'           => 'ids',
					'orderby'          => 'ID',
					'order'            => 'ASC',
					'suppress_filters' => true,
					// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Small, fixed set of agents.
					'meta_query'       => array(
						array(
							'key'   => 'agent_status',
							'value' => 'active',
						),
					),
				)
			)
		);
	}

	/**
	 * What a lead and the confirmation say about an agent.
	 *
	 * town is the primary office ("Rugby, ND"), the one routing measures and
	 * names. towns names every office town ("Rugby, Towner and Bottineau"),
	 * for the quote form and its confirmation: a visitor sent from a profile
	 * hasn't given a ZIP yet, so no one office is "theirs".
	 *
	 * @return array{source_id: string, name: string, first_name: string, town: string, towns: string, town_count: int, phone: string, phone_link: string, email: string, profile_url: string}
	 */
	public static function summary( int $post_id ): array {
		$values  = AgentData::values( $post_id );
		$offices = array_values( (array) get_post_meta( $post_id, 'agent_offices', true ) );
		$towns   = array_values( array_unique( array_filter( array_map( static fn( $office ) => (string) ( $office['city'] ?? '' ), $offices ) ) ) );
		return array(
			'source_id'   => $values['agent_source_id'],
			'name'        => $values['agent_display_name'],
			'first_name'  => '' !== $values['agent_preferred_name'] ? $values['agent_preferred_name'] : $values['agent_first_name'],
			'town'        => $values['agent_primary_office_city'],
			'towns'       => count( $towns ) > 1 ? AgentData::town_list( $towns ) : $values['agent_primary_office_city'],
			'town_count'  => count( $towns ),
			'phone'       => $values['agent_phone_display'],
			'phone_link'  => $values['agent_phone_link'],
			'email'       => $values['agent_email'],
			'profile_url' => (string) get_permalink( $post_id ),
		);
	}

	/**
	 * Agent system IDs look like AGT-1001. Anything else is ignored.
	 */
	public static function clean_id( string $source_id ): string {
		$source_id = strtoupper( trim( $source_id ) );
		return preg_match( '/^[A-Z0-9][A-Z0-9-]{0,31}$/', $source_id ) ? $source_id : '';
	}
}
