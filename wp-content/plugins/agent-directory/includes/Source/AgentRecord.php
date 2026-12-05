<?php
/**
 * One agent, normalized from whatever shape the source returns.
 *
 * @package AgentDirectory
 */

namespace AgentDirectory\Source;

defined( 'ABSPATH' ) || exit;

final class AgentRecord {

	/**
	 * @param string   $source_id      ID in the system of record.
	 * @param string   $first_name     Legal first name.
	 * @param string   $middle_name    Middle name, or ''.
	 * @param string   $last_name      Last name.
	 * @param string   $preferred_name First name the agent goes by, or ''.
	 * @param string   $email          Email address.
	 * @param string   $phone          Direct phone, as stored.
	 * @param string   $status         'active' or 'departed'.
	 * @param string[] $lines          Line-of-business slugs (see AgentMeta::LINES).
	 * @param array[]  $offices        Offices, primary first. Keys: id, label, street, city, state, zip, lat, lng, phone, hours.
	 * @param string   $gbp_id         Google Business Profile ID, or ''.
	 */
	public function __construct(
		public readonly string $source_id,
		public readonly string $first_name,
		public readonly string $middle_name,
		public readonly string $last_name,
		public readonly string $preferred_name,
		public readonly string $email,
		public readonly string $phone,
		public readonly string $status,
		public readonly array $lines,
		public readonly array $offices,
		public readonly string $gbp_id,
	) {}

	/**
	 * The name people know the agent by: "Bill Hagen" for William "Bill" Hagen.
	 */
	public function display_name(): string {
		$first = '' !== $this->preferred_name ? $this->preferred_name : $this->first_name;
		return trim( $first . ' ' . $this->last_name );
	}

	/**
	 * @return array|null The primary office, or null when the agent has none.
	 */
	public function primary_office(): ?array {
		return $this->offices[0] ?? null;
	}

	/**
	 * The record as synced meta, keyed by the contract's meta names.
	 * agent_synced_at is added by the sync, not here, so the hash only changes when the data does.
	 */
	public function to_meta(): array {
		return array(
			'agent_source_id'      => $this->source_id,
			'agent_first_name'     => $this->first_name,
			'agent_middle_name'    => $this->middle_name,
			'agent_last_name'      => $this->last_name,
			'agent_preferred_name' => $this->preferred_name,
			'agent_email'          => $this->email,
			'agent_phone'          => $this->phone,
			'agent_status'         => $this->status,
			'agent_lines'          => $this->lines,
			'agent_offices'        => $this->offices,
			'agent_gbp_id'         => $this->gbp_id,
		);
	}

	public function hash(): string {
		return md5( (string) wp_json_encode( $this->to_meta() ) );
	}
}
