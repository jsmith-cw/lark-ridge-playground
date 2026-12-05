<?php
/**
 * The demo's agent system: a bundled JSON fixture shaped like a service response.
 *
 * @package AgentDirectory
 */

namespace AgentDirectory\Source;

use AgentDirectory\AgentMeta;

defined( 'ABSPATH' ) || exit;

/**
 * Reads data/agents.json, which has the shape a real agent service would
 * return: `{ meta: {...}, data: [ {id, status, name{}, contact{}, offices[]...} ] }`.
 *
 * A real adapter would swap read() for an HTTP call (wp_remote_get with a
 * timeout, following meta.next_cursor until it's null) and keep map() as is.
 * No outbound HTTP here, so the demo also runs offline in WordPress Playground.
 */
final class MockAgentSource implements AgentSource {

	private ?array $payload = null;

	public function __construct( private readonly string $file ) {}

	public function id(): string {
		return 'mock';
	}

	public function label(): string {
		return __( 'Mock agent system (bundled JSON)', 'agent-directory' );
	}

	public function status(): array {
		try {
			$payload = $this->read();
		} catch ( SourceException $e ) {
			return array(
				'ok'      => false,
				'message' => $e->getMessage(),
				'details' => array(),
			);
		}

		$offices = 0;
		foreach ( $payload['data'] as $agent ) {
			$offices += count( $agent['offices'] ?? array() );
		}

		return array(
			'ok'      => true,
			'message' => __( 'Connected', 'agent-directory' ),
			'details' => array(
				__( 'Service', 'agent-directory' )      => (string) ( $payload['meta']['source'] ?? '' ),
				__( 'API version', 'agent-directory' )  => (string) ( $payload['meta']['api_version'] ?? '' ),
				__( 'Generated', 'agent-directory' )    => (string) ( $payload['meta']['generated_at'] ?? '' ),
				__( 'Agents', 'agent-directory' )       => (string) count( $payload['data'] ),
				__( 'Offices', 'agent-directory' )      => (string) $offices,
				__( 'Fixture file', 'agent-directory' ) => wp_basename( dirname( $this->file ) ) . '/' . wp_basename( $this->file ),
			),
		);
	}

	public function fetch(): array {
		$records = array();
		foreach ( $this->read()['data'] as $raw ) {
			$record = $this->map( $raw );
			if ( $record ) {
				$records[] = $record;
			}
		}
		return $records;
	}

	public function sample( int $limit = 1 ): array {
		return array_slice( $this->read()['data'], 0, max( 1, $limit ) );
	}

	/**
	 * @throws SourceException When the fixture is missing or malformed.
	 */
	private function read(): array {
		if ( null !== $this->payload ) {
			return $this->payload;
		}
		if ( ! is_readable( $this->file ) ) {
			throw new SourceException( __( 'The agent fixture file is missing.', 'agent-directory' ) );
		}
		$payload = json_decode( (string) file_get_contents( $this->file ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Local bundled file.
		if ( ! is_array( $payload ) || ! isset( $payload['data'] ) || ! is_array( $payload['data'] ) ) {
			throw new SourceException( __( 'The agent fixture is not valid JSON in the expected shape.', 'agent-directory' ) );
		}
		$this->payload = $payload;
		return $payload;
	}

	/**
	 * Maps one service record to an AgentRecord. Returns null for records without an ID or name.
	 */
	private function map( array $raw ): ?AgentRecord {
		$id    = trim( (string) ( $raw['id'] ?? '' ) );
		$name  = $raw['name'] ?? array();
		$first = trim( (string) ( $name['first'] ?? '' ) );
		$last  = trim( (string) ( $name['last'] ?? '' ) );
		if ( '' === $id || '' === $first || '' === $last ) {
			return null;
		}

		// The service has more statuses than the site needs: anything not active has left.
		$status = 'active' === ( $raw['status'] ?? '' ) ? 'active' : 'departed';

		$lines = array_values(
			array_intersect(
				array_map( 'strval', (array) ( $raw['lines_of_business'] ?? array() ) ),
				array_keys( AgentMeta::LINES )
			)
		);

		$offices = (array) ( $raw['offices'] ?? array() );
		// Primary office first, otherwise keep the service's order.
		usort( $offices, static fn( $a, $b ) => (int) ! empty( $b['is_primary'] ) <=> (int) ! empty( $a['is_primary'] ) );
		$offices = array_map(
			static fn( array $office ): array => array(
				'id'     => (string) ( $office['id'] ?? '' ),
				'label'  => (string) ( $office['label'] ?? '' ),
				'street' => (string) ( $office['address']['line1'] ?? '' ),
				'city'   => (string) ( $office['address']['city'] ?? '' ),
				'state'  => (string) ( $office['address']['state'] ?? '' ),
				'zip'    => (string) ( $office['address']['postal_code'] ?? '' ),
				'lat'    => (float) ( $office['geo']['lat'] ?? 0 ),
				'lng'    => (float) ( $office['geo']['lng'] ?? 0 ),
				'phone'  => (string) ( $office['phone'] ?? '' ),
				'hours'  => (string) ( $office['hours'] ?? '' ),
			),
			$offices
		);

		return new AgentRecord(
			source_id: $id,
			first_name: $first,
			middle_name: trim( (string) ( $name['middle'] ?? '' ) ),
			last_name: $last,
			preferred_name: trim( (string) ( $name['preferred'] ?? '' ) ),
			email: (string) ( $raw['contact']['email'] ?? '' ),
			phone: (string) ( $raw['contact']['phone'] ?? '' ),
			status: $status,
			lines: $lines,
			offices: $offices,
			gbp_id: (string) ( $raw['google_business_profile_id'] ?? '' ),
		);
	}
}
