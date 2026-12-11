<?php
/**
 * Structured data for an agent's profile.
 *
 * @package AgentDirectory
 */

namespace AgentDirectory\Seo;

use AgentDirectory\Bindings\AgentData;
use AgentDirectory\Enrichment\Offices;

defined( 'ABSPATH' ) || exit;

/**
 * Builds the schema.org @graph for one agent's profile: the site as an
 * Organization, one InsuranceAgency per office the office map shows, and the
 * agent as a Person.
 *
 * Search engines only accept markup for what the page shows, so every value
 * comes from the same helpers the page uses (AgentData::values() for the
 * header, Offices::for_agent() for the office map), and only for the blocks
 * this profile actually has. No ratings or reviews (the rating comes from
 * another site, and self-written reviews aren't eligible) and no opening
 * hours (they're free text).
 */
final class AgentGraph {

	/** The editable title line under the agent's name (see Sync\ProfileContent::header()). */
	private const TITLE_CLASS = 'agent-profile-title';

	/**
	 * The @graph nodes for one agent.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public static function build( int $post_id ): array {
		$url    = (string) wp_get_canonical_url( $post_id );
		$values = AgentData::values( $post_id );
		$shown  = self::shown( $post_id );
		$email  = in_array( 'agent_email', $shown['keys'], true ) ? $values['agent_email'] : '';
		$phone  = in_array( 'agent_phone_display', $shown['keys'], true ) ? $values['agent_phone_display'] : '';
		$site   = array(
			'@type' => 'Organization',
			'@id'   => home_url( '/#organization' ),
			'name'  => wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ),
			'url'   => home_url( '/' ),
		);

		$graph   = array( $site );
		$offices = null === $shown['offices'] ? array() : Offices::for_agent( $post_id, 'primary' === $shown['offices'] );
		$works   = array();
		foreach ( $offices as $index => $office ) {
			// The office map heads each office with its label, or its town if it has none.
			$office_name = '' !== (string) $office['label'] ? (string) $office['label'] : (string) $office['city_state'];
			// An identifier for this node only; the page has no per-office anchors, so url is the profile itself.
			$id      = $url . '#office-' . ( $index + 1 );
			$works[] = array( '@id' => $id );
			$graph[] = array_filter(
				array(
					'@type'              => 'InsuranceAgency',
					'@id'                => $id,
					/* translators: 1: agent name, 2: site name, 3: office name, such as "Rugby office". */
					'name'               => sprintf( __( '%1$s, %2$s, %3$s', 'agent-directory' ), $values['agent_display_name'], $site['name'], $office_name ),
					'url'                => $url,
					'telephone'          => $office['phone_display'],
					'email'              => $email,
					'address'            => array_filter(
						array(
							'@type'           => 'PostalAddress',
							'streetAddress'   => (string) ( $office['street'] ?? '' ),
							'addressLocality' => (string) ( $office['city'] ?? '' ),
							'addressRegion'   => (string) ( $office['state'] ?? '' ),
							'postalCode'      => (string) ( $office['zip'] ?? '' ),
							'addressCountry'  => 'US',
						)
					),
					'geo'                => $office['has_coordinates']
						? array(
							'@type'     => 'GeoCoordinates',
							'latitude'  => (float) $office['lat'],
							'longitude' => (float) $office['lng'],
						)
						: null,
					'parentOrganization' => array( '@id' => $site['@id'] ),
				)
			);
		}

		$graph[] = array_filter(
			array(
				'@type'     => 'Person',
				'@id'       => $url . '#agent',
				'name'      => $values['agent_display_name'],
				'jobTitle'  => $shown['title'],
				'url'       => $url,
				'telephone' => $phone,
				'email'     => $email,
				'worksFor'  => $works ? $works : array( '@id' => $site['@id'] ),
			)
		);

		return $graph;
	}

	/**
	 * What this profile's blocks show: the agent data keys bound in it, the
	 * title line's text, and the office map's offices setting ("all" or
	 * "primary"; null when the profile has no office map).
	 *
	 * @return array{keys: string[], title: string, offices: ?string}
	 */
	private static function shown( int $post_id ): array {
		$shown = array(
			'keys'    => array(),
			'title'   => '',
			'offices' => null,
		);
		$walk  = static function ( array $blocks ) use ( &$walk, &$shown ): void {
			foreach ( $blocks as $block ) {
				$attrs = (array) ( $block['attrs'] ?? array() );
				if ( 'agent-directory/office-map' === ( $block['blockName'] ?? '' ) && null === $shown['offices'] ) {
					$shown['offices'] = (string) ( $attrs['offices'] ?? 'all' );
				}
				if ( '' === $shown['title'] && str_contains( ' ' . ( $attrs['className'] ?? '' ) . ' ', ' ' . self::TITLE_CLASS . ' ' ) ) {
					$shown['title'] = trim( html_entity_decode( wp_strip_all_tags( (string) $block['innerHTML'] ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
				}
				foreach ( (array) ( $attrs['metadata']['bindings'] ?? array() ) as $binding ) {
					if ( AgentData::SOURCE === ( $binding['source'] ?? '' ) ) {
						$shown['keys'][] = (string) ( $binding['args']['key'] ?? '' );
					}
				}
				$walk( (array) ( $block['innerBlocks'] ?? array() ) );
			}
		};
		$walk( parse_blocks( (string) get_post_field( 'post_content', $post_id ) ) );
		return $shown;
	}
}
