<?php
/**
 * The connector boundary between WordPress and the agent system of record.
 *
 * @package AgentDirectory
 */

namespace AgentDirectory\Source;

defined( 'ABSPATH' ) || exit;

/**
 * A source of agents.
 *
 * The demo ships MockAgentSource, which reads a bundled JSON fixture. A real
 * adapter for the client's service implements this same interface: fetch()
 * calls the API (paginating as needed), maps each record to an AgentRecord,
 * and throws SourceException when the service can't be reached. Register it
 * with the `agent_directory_source` filter (see Plugin::source()). Nothing else
 * in the plugin changes.
 */
interface AgentSource {

	/**
	 * Short machine name, such as "mock".
	 */
	public function id(): string;

	/**
	 * Name shown on the Sync page, such as "Mock agent system (bundled JSON)".
	 */
	public function label(): string;

	/**
	 * A cheap health check for the Sync page.
	 *
	 * @return array{ok: bool, message: string, details: array<string, string>}
	 */
	public function status(): array;

	/**
	 * Every agent the system of record knows about, active and departed.
	 *
	 * @return AgentRecord[]
	 * @throws SourceException When the source can't be read.
	 */
	public function fetch(): array;

	/**
	 * Raw records exactly as the service returns them, for the Sync page preview.
	 *
	 * @param int $limit How many records to return.
	 * @return array[]
	 * @throws SourceException When the source can't be read.
	 */
	public function sample( int $limit = 1 ): array;
}
