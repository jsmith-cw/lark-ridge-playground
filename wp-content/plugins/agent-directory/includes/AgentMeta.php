<?php
/**
 * Synced agent meta: the fields the agent system of record owns.
 *
 * Every key here is written only by the sync. REST exposes them with typed
 * schemas but refuses writes (auth_callback false), so the editor can read
 * them and nobody can change them in WordPress. Editorial content lives in
 * post content, never here, which is why a sync can't overwrite it.
 *
 * @package AgentDirectory
 */

namespace AgentDirectory;

defined( 'ABSPATH' ) || exit;

final class AgentMeta {

	/** Lines of business the agent system uses, with display labels. */
	public const LINES = array(
		'auto'       => 'Auto',
		'home'       => 'Home',
		'farm-ranch' => 'Farm and ranch',
		'crop'       => 'Crop',
		'business'   => 'Business',
		'life'       => 'Life',
	);

	public const STATUSES = array( 'active', 'departed' );

	/** Private bookkeeping: hash of the last synced record, to tell updated from unchanged. */
	public const HASH_KEY = '_agent_source_hash';

	/**
	 * Synced meta keys and their REST schemas.
	 *
	 * @return array<string, array{description: string, schema: array}>
	 */
	public static function fields(): array {
		$string = array( 'type' => 'string' );

		return array(
			'agent_source_id'      => array(
				'description' => 'Agent ID in the agent system of record. The identity key for sync.',
				'schema'      => $string,
			),
			'agent_first_name'     => array(
				'description' => 'Legal first name.',
				'schema'      => $string,
			),
			'agent_middle_name'    => array(
				'description' => 'Middle name.',
				'schema'      => $string,
			),
			'agent_last_name'      => array(
				'description' => 'Last name.',
				'schema'      => $string,
			),
			'agent_preferred_name' => array(
				'description' => 'The first name the agent goes by, when it differs from the legal one.',
				'schema'      => $string,
			),
			'agent_email'          => array(
				'description' => 'Email address.',
				'schema'      => $string,
			),
			'agent_phone'          => array(
				'description' => 'Direct phone number as the agent system stores it.',
				'schema'      => $string,
			),
			'agent_status'         => array(
				'description' => 'Active, or departed when the agent has left.',
				'schema'      => $string + array( 'enum' => self::STATUSES ),
			),
			'agent_lines'          => array(
				'description' => 'Lines of business the agent writes.',
				'schema'      => array(
					'type'  => 'array',
					'items' => array(
						'type' => 'string',
						'enum' => array_keys( self::LINES ),
					),
				),
			),
			'agent_offices'        => array(
				'description' => 'Offices, primary first.',
				'schema'      => array(
					'type'  => 'array',
					'items' => array(
						'type'                 => 'object',
						'additionalProperties' => false,
						'properties'           => array(
							'id'     => $string,
							'label'  => $string,
							'street' => $string,
							'city'   => $string,
							'state'  => $string,
							'zip'    => $string,
							'lat'    => array( 'type' => 'number' ),
							'lng'    => array( 'type' => 'number' ),
							'phone'  => $string,
							'hours'  => $string,
						),
					),
				),
			),
			'agent_gbp_id'         => array(
				'description' => 'Google Business Profile ID (mocked in the demo).',
				'schema'      => $string,
			),
			'agent_synced_at'      => array(
				'description' => 'When the sync last received this agent from the agent system, in UTC as Y-m-d H:i:s (like post_date_gmt).',
				'schema'      => $string,
			),
		);
	}

	public static function register(): void {
		foreach ( self::fields() as $key => $field ) {
			$default = match ( true ) {
				'array' === $field['schema']['type'] => array(),
				isset( $field['schema']['enum'] )    => $field['schema']['enum'][0],
				default                               => '',
			};
			register_post_meta(
				PostType::NAME,
				$key,
				array(
					'type'          => $field['schema']['type'],
					'description'   => $field['description'],
					'single'        => true,
					'default'       => $default,
					'show_in_rest'  => array( 'schema' => $field['schema'] ),
					// Read-only everywhere but the sync, which writes with update_post_meta().
					'auth_callback' => '__return_false',
				)
			);
		}
	}
}
