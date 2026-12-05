<?php
/**
 * The boundary between the site and wherever leads are worked.
 *
 * @package AgentDirectory
 */

namespace AgentDirectory\Leads;

defined( 'ABSPATH' ) || exit;

/**
 * A destination for quote requests.
 *
 * WordPress never stores a request: the quote form hands it to a LeadService
 * and forgets it. The demo ships MockLeadService, which accepts the lead and
 * returns a receipt without sending or saving anything. A real adapter posts
 * the same payload to the client's CRM or lead platform over HTTPS and
 * returns that system's reference. Register it with the
 * `agent_directory_lead_service` filter (see Leads::service()).
 */
interface LeadService {

	/**
	 * Short machine name, such as "mock".
	 */
	public function id(): string;

	/**
	 * Plain-language name of the destination, shown on the demo confirmation.
	 */
	public function label(): string;

	/**
	 * Sends one lead.
	 *
	 * @param array $lead The payload (see Leads::payload()).
	 * @return array{accepted: bool, reference: string, destination: string, note: string}
	 * @throws LeadException When the destination refuses the lead or can't be reached.
	 */
	public function send( array $lead ): array;
}
