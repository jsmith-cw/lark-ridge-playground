<?php
/**
 * The demo's lead service: accepts every lead and keeps nothing.
 *
 * @package AgentDirectory
 */

namespace AgentDirectory\Leads;

defined( 'ABSPATH' ) || exit;

/**
 * Stands in for the client's CRM or lead platform. send() checks the payload
 * has what a real service would require, then returns a receipt. Nothing is
 * written to the database, the filesystem or a log, and nothing leaves the
 * site, so the demo runs offline in WordPress Playground.
 *
 * A real adapter keeps this signature and replaces the body with one
 * wp_remote_post() to the service, mapping its response to the receipt.
 */
final class MockLeadService implements LeadService {

	public function id(): string {
		return 'mock';
	}

	public function label(): string {
		return __( 'Mock lead service (nothing leaves this site)', 'agent-directory' );
	}

	public function send( array $lead ): array {
		foreach ( array( 'lead_id', 'coverage', 'contact', 'assigned_agent', 'attribution' ) as $key ) {
			if ( empty( $lead[ $key ] ) ) {
				throw new LeadException( esc_html( sprintf( 'The lead is missing %s.', $key ) ) );
			}
		}

		return array(
			'accepted'    => true,
			'reference'   => (string) $lead['lead_id'],
			'destination' => $this->label(),
			'note'        => __( 'Accepted by the mock lead service. In production this payload is posted to the lead system, which notifies the assigned agent.', 'agent-directory' ),
		);
	}
}
