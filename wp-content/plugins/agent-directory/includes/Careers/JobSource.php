<?php
/**
 * The connector boundary between WordPress and the HR system's job feed.
 *
 * @package AgentDirectory
 */

namespace AgentDirectory\Careers;

use AgentDirectory\Source\SourceException;

defined( 'ABSPATH' ) || exit;

/**
 * A source of open jobs.
 *
 * The demo ships MockJobSource, which reads a bundled JSON fixture shaped like
 * a typical HR system's job feed. A real adapter implements this same
 * interface: open_jobs() calls the feed (with a timeout, and a short cache so
 * pages don't wait on it), maps each requisition to a JobRecord, and throws
 * SourceException when the feed can't be reached. Register it with the
 * `agent_directory_job_source` filter (see Careers::source()). The Job openings
 * block and the Careers page don't change. The site only reads the feed:
 * applications happen on the HR system's own pages, so nothing is stored here.
 */
interface JobSource {

	/**
	 * Short machine name, such as "mock".
	 */
	public function id(): string;

	/**
	 * A name for people, such as "Mock HR job feed (bundled JSON)".
	 */
	public function label(): string;

	/**
	 * Every job open today, newest first. Filled and closed jobs are left out.
	 *
	 * @return JobRecord[]
	 * @throws SourceException When the feed can't be read.
	 */
	public function open_jobs(): array;
}
