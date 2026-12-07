<?php
/**
 * The `agent-directory/agent-data` Block Bindings source.
 *
 * One resolver, values(), turns an agent's synced meta into the strings blocks
 * show. The front end gets them through the binding callback; the editor gets
 * the same strings through the read-only `agent_data` REST field, so both
 * always agree. There is no setValues in the editor, so bound blocks are
 * read-only there.
 *
 * @package AgentDirectory
 */

namespace AgentDirectory\Bindings;

use AgentDirectory\Review\ShareView;
use AgentDirectory\AgentMeta;
use AgentDirectory\PostType;

defined( 'ABSPATH' ) || exit;

final class AgentData {

	public const SOURCE = 'agent-directory/agent-data';

	/**
	 * Binding keys and the labels editors see. Raw keys match the synced meta
	 * names; the rest are computed from them.
	 *
	 * @return array<string, string>
	 */
	public static function fields(): array {
		return array(
			'agent_display_name'            => __( 'Display name', 'agent-directory' ),
			'agent_first_name'              => __( 'First name', 'agent-directory' ),
			'agent_preferred_name'          => __( 'Preferred name', 'agent-directory' ),
			'agent_middle_name'             => __( 'Middle name', 'agent-directory' ),
			'agent_last_name'               => __( 'Last name', 'agent-directory' ),
			'agent_phone'                   => __( 'Phone (as stored)', 'agent-directory' ),
			'agent_phone_display'           => __( 'Phone', 'agent-directory' ),
			'agent_phone_link'              => __( 'Phone link (tel:)', 'agent-directory' ),
			'agent_email'                   => __( 'Email', 'agent-directory' ),
			'agent_email_link'              => __( 'Email link (mailto:)', 'agent-directory' ),
			'agent_lines_label'             => __( 'Lines of business', 'agent-directory' ),
			'agent_primary_office_label'    => __( 'Primary office name', 'agent-directory' ),
			'agent_primary_office_city'     => __( 'Primary office town', 'agent-directory' ),
			'agent_primary_office_address'  => __( 'Primary office address', 'agent-directory' ),
			'agent_primary_office_hours'    => __( 'Primary office hours', 'agent-directory' ),
			'agent_other_offices'           => __( 'Other offices', 'agent-directory' ),
			'agent_offices_label'           => __( 'Office towns', 'agent-directory' ),
			'agent_status'                  => __( 'Status', 'agent-directory' ),
			'agent_source_id'               => __( 'Agent system ID', 'agent-directory' ),
		);
	}

	/**
	 * Every binding value for one agent.
	 *
	 * @return array<string, string>
	 */
	public static function values( int $post_id ): array {
		$meta = static fn( string $key ) => get_post_meta( $post_id, $key, true );

		$first     = (string) $meta( 'agent_first_name' );
		$preferred = (string) $meta( 'agent_preferred_name' );
		$last      = (string) $meta( 'agent_last_name' );
		$phone     = (string) $meta( 'agent_phone' );
		$email     = (string) $meta( 'agent_email' );
		$lines     = (array) $meta( 'agent_lines' );
		$offices   = array_values( (array) $meta( 'agent_offices' ) );
		$primary   = $offices[0] ?? array();

		$city_state = static fn( array $office ): string => trim(
			implode( ', ', array_filter( array( $office['city'] ?? '', $office['state'] ?? '' ) ) )
		);

		$other = array_map( static fn( $office ) => (string) ( $office['city'] ?? '' ), array_slice( $offices, 1 ) );
		$towns = array_values( array_unique( array_filter( array_map( static fn( $office ) => (string) ( $office['city'] ?? '' ), $offices ) ) ) );

		return array(
			'agent_display_name'           => trim( ( '' !== $preferred ? $preferred : $first ) . ' ' . $last ),
			'agent_first_name'             => $first,
			'agent_preferred_name'         => $preferred,
			'agent_middle_name'            => (string) $meta( 'agent_middle_name' ),
			'agent_last_name'              => $last,
			'agent_phone'                  => $phone,
			'agent_phone_display'          => self::format_phone( $phone ),
			'agent_phone_link'             => self::phone_link( $phone ),
			'agent_email'                  => $email,
			'agent_email_link'             => '' !== $email ? 'mailto:' . $email : '',
			'agent_lines_label'            => implode(
				', ',
				array_map( static fn( $line ) => AgentMeta::LINES[ $line ] ?? $line, $lines )
			),
			'agent_primary_office_label'   => (string) ( $primary['label'] ?? '' ),
			'agent_primary_office_city'    => $primary ? $city_state( $primary ) : '',
			'agent_primary_office_address' => $primary
				? trim( ( $primary['street'] ?? '' ) . ', ' . $city_state( $primary ) . ' ' . ( $primary['zip'] ?? '' ), ', ' )
				: '',
			'agent_primary_office_hours'   => (string) ( $primary['hours'] ?? '' ),
			/* translators: %s: comma-separated list of towns. */
			'agent_other_offices'          => $other ? sprintf( __( 'Also serving %s', 'agent-directory' ), implode( ', ', array_filter( $other ) ) ) : '',
			// The profile header names the towns; the office map holds the addresses and hours.
			'agent_offices_label'          => $towns
				? sprintf(
					/* translators: %s: one town, or a list of towns such as "Rugby, Towner and Bottineau". */
					_n( 'Office in %s', 'Offices in %s', count( $towns ), 'agent-directory' ),
					self::town_list( $towns )
				)
				: '',
			'agent_status'                 => (string) $meta( 'agent_status' ),
			'agent_source_id'              => (string) $meta( 'agent_source_id' ),
		);
	}

	/**
	 * "Rugby, Towner and Bottineau": the site's house style has no serial comma.
	 *
	 * @param string[] $towns Town names.
	 */
	private static function town_list( array $towns ): string {
		$last = array_pop( $towns );
		/* translators: 1: towns before the last, comma-separated, 2: the last town. */
		return $towns ? sprintf( __( '%1$s and %2$s', 'agent-directory' ), implode( ', ', $towns ), $last ) : (string) $last;
	}

	/**
	 * "(701) 555-0142" from any ten-digit US number; anything else is returned as is.
	 */
	public static function format_phone( string $phone ): string {
		$digits = preg_replace( '/\D+/', '', $phone );
		if ( 11 === strlen( $digits ) && str_starts_with( $digits, '1' ) ) {
			$digits = substr( $digits, 1 );
		}
		if ( 10 !== strlen( $digits ) ) {
			return $phone;
		}
		return sprintf( '(%s) %s-%s', substr( $digits, 0, 3 ), substr( $digits, 3, 3 ), substr( $digits, 6 ) );
	}

	public static function phone_link( string $phone ): string {
		$digits = preg_replace( '/\D+/', '', $phone );
		if ( 10 === strlen( $digits ) ) {
			$digits = '1' . $digits;
		}
		return '' !== $digits ? 'tel:+' . $digits : '';
	}

	public static function register_source(): void {
		register_block_bindings_source(
			self::SOURCE,
			array(
				'label'              => __( 'From agent system', 'agent-directory' ),
				'get_value_callback' => array( self::class, 'get_value' ),
				'uses_context'       => array( 'postId', 'postType' ),
			)
		);
	}

	/**
	 * Binding callback. Mirrors core/post-meta's visibility checks.
	 *
	 * @param array     $source_args Binding args; `key` names the field.
	 * @param \WP_Block $block       The bound block.
	 * @return string|null Null leaves the block's saved value in place.
	 */
	public static function get_value( array $source_args, $block ): ?string {
		$key     = (string) ( $source_args['key'] ?? '' );
		$post_id = (int) ( $block->context['postId'] ?? 0 );
		if ( '' === $key || ! $post_id || PostType::NAME !== get_post_type( $post_id ) ) {
			return null;
		}
		$post = get_post( $post_id );
		// A review link shows its draft to someone without a login.
		$readable = is_post_publicly_viewable( $post ) || current_user_can( 'read_post', $post_id ) || ShareView::serving( $post_id );
		if ( ! $readable || post_password_required( $post ) ) {
			return null;
		}
		$values = self::values( $post_id );
		return $values[ $key ] ?? null;
	}

	/**
	 * Read-only `agent_data` on /wp/v2/agents: what the editor shows in bound blocks.
	 */
	public static function register_rest_field(): void {
		register_rest_field(
			PostType::NAME,
			'agent_data',
			array(
				'get_callback' => static fn( array $post ) => (object) self::values( (int) $post['id'] ),
				'schema'       => array(
					'description' => __( 'Agent details from the agent system, as bound blocks show them.', 'agent-directory' ),
					'type'        => 'object',
					'readonly'    => true,
					'context'     => array( 'view', 'edit' ),
				),
			)
		);
	}

	/**
	 * Drops a block whose only content is agent data that's empty for this
	 * agent, such as "Other offices" for a single-office agent, so the page
	 * doesn't render an empty paragraph. Off an agent profile there is no
	 * agent data at all, so a bound block placed on a page (the Now hiring
	 * promotion's email button) is dropped instead of rendering a button
	 * with no link.
	 *
	 * @param string         $html     Rendered block.
	 * @param array          $block    Parsed block.
	 * @param \WP_Block|null $instance Block instance.
	 */
	public static function drop_empty_bound_block( $html, $block, $instance = null ) {
		$bindings = $block['attrs']['metadata']['bindings'] ?? null;
		if ( ! is_array( $bindings ) || ! $bindings || ! $instance instanceof \WP_Block ) {
			return $html;
		}
		$post_id = (int) ( $instance->context['postId'] ?? 0 );
		if ( ! $post_id ) {
			return $html;
		}
		$is_agent = PostType::NAME === get_post_type( $post_id );
		$values   = null;
		foreach ( $bindings as $binding ) {
			if ( self::SOURCE !== ( $binding['source'] ?? '' ) ) {
				return $html;
			}
			$values ??= $is_agent ? self::values( $post_id ) : array();
			if ( '' !== ( $values[ $binding['args']['key'] ?? '' ] ?? '' ) ) {
				return $html;
			}
		}
		return '';
	}
}
