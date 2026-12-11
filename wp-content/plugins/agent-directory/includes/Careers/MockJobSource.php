<?php
/**
 * The demo's HR system: a bundled JSON fixture shaped like a job feed.
 *
 * @package AgentDirectory
 */

namespace AgentDirectory\Careers;

use AgentDirectory\Source\SourceException;

defined( 'ABSPATH' ) || exit;

/**
 * Reads data/jobs.json, which has the shape a typical HR system's job feed
 * returns: `{ meta: {...}, requisitions: [ {requisition_id, status, title,
 * department{}, location{}, employment_type, compensation{}, ...} ] }`.
 *
 * A real adapter would swap read() for an HTTP call to the feed (following
 * meta.next_page until it's null, and caching the result for a few minutes)
 * and keep map() as is. No outbound HTTP here, so the demo also runs offline
 * in WordPress Playground.
 */
final class MockJobSource implements JobSource {

	private ?array $payload = null;

	public function __construct( private readonly string $file ) {}

	public function id(): string {
		return 'mock';
	}

	public function label(): string {
		return __( 'Mock HR job feed (bundled JSON)', 'agent-directory' );
	}

	public function open_jobs(): array {
		$jobs = array();
		foreach ( $this->read()['requisitions'] as $raw ) {
			$job = $this->map( $raw );
			if ( $job ) {
				$jobs[] = $job;
			}
		}
		usort( $jobs, static fn( JobRecord $a, JobRecord $b ) => strcmp( $b->posted, $a->posted ) );
		return $jobs;
	}

	/**
	 * @throws SourceException When the fixture is missing or malformed.
	 */
	private function read(): array {
		if ( null !== $this->payload ) {
			return $this->payload;
		}
		if ( ! is_readable( $this->file ) ) {
			throw new SourceException( __( 'The job feed fixture file is missing.', 'agent-directory' ) );
		}
		$payload = json_decode( (string) file_get_contents( $this->file ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Local bundled file.
		if ( ! is_array( $payload ) || ! isset( $payload['requisitions'] ) || ! is_array( $payload['requisitions'] ) ) {
			throw new SourceException( __( 'The job feed fixture is not valid JSON in the expected shape.', 'agent-directory' ) );
		}
		$this->payload = $payload;
		return $payload;
	}

	/**
	 * Maps one requisition to a JobRecord. Returns null for jobs that aren't
	 * open, or that lack an ID, a title or a link to apply.
	 */
	private function map( array $raw ): ?JobRecord {
		$id    = trim( (string) ( $raw['requisition_id'] ?? '' ) );
		$title = trim( (string) ( $raw['title'] ?? '' ) );
		$apply = esc_url_raw( (string) ( $raw['apply_url'] ?? '' ), array( 'https' ) );
		if ( 'open' !== ( $raw['status'] ?? '' ) || '' === $id || '' === $title || '' === $apply ) {
			return null;
		}

		$workplace = (string) ( $raw['location']['workplace'] ?? '' );
		$type      = strtolower( (string) ( $raw['employment_type'] ?? '' ) );
		$interval  = strtolower( (string) ( $raw['compensation']['interval'] ?? '' ) );
		$posted    = (string) ( $raw['posted_date'] ?? '' );

		return new JobRecord(
			id: $id,
			title: $title,
			department: trim( (string) ( $raw['department']['name'] ?? '' ) ),
			town: trim( (string) ( $raw['location']['city'] ?? '' ) ),
			workplace: in_array( $workplace, array( 'on_site', 'hybrid', 'remote' ), true ) ? $workplace : 'on_site',
			employment_type: in_array( $type, array( 'full_time', 'part_time', 'seasonal', 'temporary' ), true ) ? $type : 'full_time',
			pay_min: (int) ( $raw['compensation']['min'] ?? 0 ),
			pay_max: (int) ( $raw['compensation']['max'] ?? 0 ),
			pay_interval: in_array( $interval, array( 'hour', 'year' ), true ) ? $interval : '',
			posted: preg_match( '/^\d{4}-\d{2}-\d{2}$/', $posted ) ? $posted : '',
			summary: trim( (string) ( $raw['summary'] ?? '' ) ),
			apply_url: $apply,
		);
	}
}
