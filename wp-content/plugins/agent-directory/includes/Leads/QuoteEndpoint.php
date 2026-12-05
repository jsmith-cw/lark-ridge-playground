<?php
/**
 * POST /agent-directory/v1/quote-requests
 *
 * @package AgentDirectory
 */

namespace AgentDirectory\Leads;

use AgentDirectory\AgentMeta;

defined( 'ABSPATH' ) || exit;

/**
 * Receives a quote request from the quote form, routes it, sends it to the
 * lead service and answers with what was sent. It writes nothing to the
 * database except the round robin turn (see Router), and logs nothing.
 */
final class QuoteEndpoint {

	public const NAMESPACE = 'agent-directory/v1';
	public const ROUTE     = '/quote-requests';

	public static function url(): string {
		return rest_url( self::NAMESPACE . self::ROUTE );
	}

	public static function register_routes(): void {
		register_rest_route(
			self::NAMESPACE,
			self::ROUTE,
			array(
				'methods'             => \WP_REST_Server::CREATABLE,
				'callback'            => array( self::class, 'create' ),
				// Public form for anonymous visitors.
				'permission_callback' => '__return_true',
				'args'                => self::args(),
			)
		);
	}

	/**
	 * Request fields. Everything is sanitized here, so create() works with clean values.
	 */
	public static function args(): array {
		// No default on required fields: a default would satisfy `required`.
		$text = static fn( int $max ) => array(
			'type'              => 'string',
			'sanitize_callback' => static fn( $value ) => mb_substr( sanitize_text_field( (string) $value ), 0, $max ),
		);
		$url  = array(
			'type'              => 'string',
			'default'           => '',
			'sanitize_callback' => static fn( $value ) => mb_substr( esc_url_raw( (string) $value, array( 'http', 'https' ) ), 0, 500 ),
		);

		return array(
			'lines'             => array(
				'type'     => 'array',
				'required' => true,
				'minItems' => 1,
				'items'    => array(
					'type' => 'string',
					'enum' => array_keys( AgentMeta::LINES ),
				),
			),
			'zip'               => array(
				'type'     => 'string',
				'required' => true,
				'pattern'  => '^[0-9]{5}$',
			),
			'first_name'        => array( 'required' => true ) + $text( 60 ),
			'last_name'         => array( 'required' => true ) + $text( 60 ),
			'email'             => array(
				'type'     => 'string',
				'required' => true,
				'format'   => 'email',
			),
			'phone'             => array( 'default' => '' ) + $text( 30 ),
			'preferred_contact' => array(
				'type'    => 'string',
				'default' => 'email',
				'enum'    => array( 'email', 'phone', 'text' ),
			),
			'message'           => array(
				'type'              => 'string',
				'default'           => '',
				'sanitize_callback' => static fn( $value ) => mb_substr( sanitize_textarea_field( (string) $value ), 0, 1000 ),
			),
			'consent'           => array(
				'type'     => 'boolean',
				'required' => true,
			),
			'agent'             => array(
				'type'              => 'string',
				'default'           => '',
				'sanitize_callback' => static fn( $value ) => Agents::clean_id( (string) $value ),
			),
			'utm'               => array(
				'type'                 => 'object',
				'default'              => array(),
				'properties'           => array_fill_keys( Leads::UTM_KEYS, array( 'type' => 'string' ) ),
				'additionalProperties' => false,
				'sanitize_callback'    => static function ( $value ) {
					$clean = array();
					foreach ( Leads::UTM_KEYS as $key ) {
						$clean[ $key ] = mb_substr( sanitize_text_field( (string) ( $value[ $key ] ?? '' ) ), 0, 200 );
					}
					return $clean;
				},
			),
			'referring_page'    => $url,
			'landing_page'      => $url,
			'quote_page'        => $url,
			// Honeypot: hidden from people, filled in by naive bots.
			'company_website'   => array( 'default' => '' ) + $text( 200 ),
		);
	}

	/**
	 * @param \WP_REST_Request $request Validated request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public static function create( \WP_REST_Request $request ) {
		if ( true !== $request['consent'] ) {
			return new \WP_Error( 'agent_directory_consent', __( 'Please agree to be contacted so an agent can send your quote.', 'agent-directory' ), array( 'status' => 400 ) );
		}
		if ( '' !== $request['company_website'] ) {
			return new \WP_Error( 'agent_directory_rejected', __( 'Your request could not be sent.', 'agent-directory' ), array( 'status' => 400 ) );
		}

		$fields = array(
			'lines'             => array_values( array_unique( (array) $request['lines'] ) ),
			'zip'               => (string) $request['zip'],
			'first_name'        => (string) $request['first_name'],
			'last_name'         => (string) $request['last_name'],
			'email'             => sanitize_email( (string) $request['email'] ),
			'phone'             => (string) $request['phone'],
			'preferred_contact' => (string) $request['preferred_contact'],
			'message'           => (string) $request['message'],
			'agent'             => (string) $request['agent'],
			'utm'               => (array) $request['utm'],
			'referring_page'    => (string) $request['referring_page'],
			'landing_page'      => (string) $request['landing_page'],
			'quote_page'        => (string) $request['quote_page'],
		);
		if ( '' === $fields['first_name'] || '' === $fields['last_name'] || ! is_email( $fields['email'] ) ) {
			return new \WP_Error( 'agent_directory_contact', __( 'Please give your name and a valid email address.', 'agent-directory' ), array( 'status' => 400 ) );
		}

		$service = Leads::service();
		$routing = ( new Router() )->route( $fields['lines'], $fields['zip'], $fields['agent'], true );
		$lead    = Leads::payload( $fields, $routing );

		try {
			$receipt = $service->send( $lead );
		} catch ( LeadException $e ) {
			return new \WP_Error( 'agent_directory_lead_service', __( 'We could not send your request just now. Please call us instead.', 'agent-directory' ), array( 'status' => 502 ) );
		}

		$response = rest_ensure_response(
			array(
				'reference' => $receipt['reference'],
				'receipt'   => $receipt,
				'routing'   => $routing,
				'lead'      => $lead,
				'stored'    => false,
			)
		);
		$response->header( 'Cache-Control', 'no-store' );
		return $response;
	}
}
