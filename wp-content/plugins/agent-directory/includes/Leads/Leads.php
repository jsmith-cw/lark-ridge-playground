<?php
/**
 * Quote requests: attribution, routing and hand-off to the lead service.
 *
 * @package AgentDirectory
 */

namespace AgentDirectory\Leads;

defined( 'ABSPATH' ) || exit;

/**
 * How a quote request travels:
 *
 * 1. Any page: a tiny first-party script notes where this visit started (the
 *    landing page, the outside referrer and any UTM tags) in sessionStorage,
 *    once per browser tab. No cookie, nothing sent anywhere.
 * 2. Agent profile: the Get a quote button links to /get-a-quote/?agent_id=AGT-1001
 *    and copies the page's UTM tags onto that link.
 * 3. Quote page: the form puts the agent ID, UTM tags, referring page and
 *    landing page in hidden fields, and posts to /agent-directory/v1/quote-requests.
 * 4. Server: Router picks the agent, payload() builds the lead, and the
 *    LeadService sends it. Nothing is saved in WordPress; the response is
 *    shown on the confirmation screen and then gone.
 */
final class Leads {

	public static function register(): void {
		add_action( 'rest_api_init', array( QuoteEndpoint::class, 'register_routes' ) );
		add_action( 'wp_head', array( self::class, 'print_first_touch_script' ), 1 );

		if ( defined( 'WP_CLI' ) && WP_CLI ) {
			\WP_CLI::add_command( 'agents setup-pages', SetupPagesCommand::class );
		}
	}

	/**
	 * Where leads go. A real adapter plugs in through `agent_directory_lead_service`.
	 */
	public static function service(): LeadService {
		$service = apply_filters( 'agent_directory_lead_service', null );
		return $service instanceof LeadService ? $service : new MockLeadService();
	}

	/**
	 * The consent statement shown beside the checkbox and sent with the lead.
	 *
	 * It's legal copy, so it lives here (filterable) rather than in the block,
	 * where it could be edited per page.
	 */
	public static function consent_text(): string {
		return (string) apply_filters(
			'agent_directory_quote_consent_text',
			__( 'I agree that Lark Ridge Insurance and its local agent may contact me by phone, text or email about this quote. Consent is not a condition of purchase.', 'agent-directory' )
		);
	}

	/** UTM tags the form carries, without the utm_ prefix. */
	public const UTM_KEYS = array( 'source', 'medium', 'campaign', 'term', 'content' );

	/**
	 * The lead as the lead service receives it.
	 *
	 * @param array $request Sanitized request fields (see QuoteEndpoint::args()).
	 * @param array $routing Router::route() result.
	 */
	public static function payload( array $request, array $routing ): array {
		$now = gmdate( 'Y-m-d\TH:i:s\Z' );
		$utm = array();
		foreach ( self::UTM_KEYS as $key ) {
			$utm[ $key ] = '' !== ( $request['utm'][ $key ] ?? '' ) ? $request['utm'][ $key ] : null;
		}

		return array(
			'lead_id'        => 'LR-' . strtoupper( substr( str_replace( '-', '', wp_generate_uuid4() ), 0, 10 ) ),
			'submitted_at'   => $now,
			'coverage'       => $request['lines'],
			'zip'            => $request['zip'],
			'contact'        => array(
				'first_name'        => $request['first_name'],
				'last_name'         => $request['last_name'],
				'email'             => $request['email'],
				'phone'             => $request['phone'],
				'preferred_contact' => $request['preferred_contact'],
			),
			'message'        => $request['message'],
			'consent'        => array(
				'agreed'    => true,
				'statement' => self::consent_text(),
				'agreed_at' => $now,
			),
			'assigned_agent' => $routing['agent']
				? array(
					'source_id'   => $routing['agent']['source_id'],
					'name'        => $routing['agent']['name'],
					'assigned_by' => $routing['method'],
				)
				: array(
					'source_id'   => null,
					'name'        => null,
					'assigned_by' => $routing['method'],
				),
			'attribution'    => array(
				'agent_source_id' => '' !== $request['agent'] ? $request['agent'] : null,
				'utm'             => $utm,
				'referring_page'  => $request['referring_page'] ?: null,
				'landing_page'    => $request['landing_page'] ?: null,
				'quote_page'      => $request['quote_page'] ?: null,
			),
			'site'           => array(
				'name' => get_bloginfo( 'name' ),
				'url'  => home_url( '/' ),
			),
		);
	}

	/**
	 * Notes where this visit started, for the quote form's landing page and
	 * UTM fields. A link with different campaign tags starts a new visit (as
	 * analytics tools count it), so the landing page always matches the
	 * campaign. First-party sessionStorage only: no cookie, cleared when the
	 * tab closes, never sent anywhere except with a quote request the visitor
	 * submits. A review link's key is left out of the landing page, so a
	 * reviewer's working link never reaches the lead system.
	 */
	public static function print_first_touch_script(): void {
		if ( is_admin() || is_feed() ) {
			return;
		}
		$script = <<<'JS'
(function(){try{var k='larkRidgeFirstTouch',p=new URLSearchParams(location.search),u={};['source','medium','campaign','term','content'].forEach(function(n){var v=p.get('utm_'+n);if(v)u[n]=v.slice(0,200);});var s=JSON.parse(sessionStorage.getItem(k)||'null');if(s&&(!Object.keys(u).length||JSON.stringify(s.utm)===JSON.stringify(u)))return;var r=document.referrer;if(r&&new URL(r).host===location.host)r='';var l=new URL(location.href);l.searchParams.delete('review_key');sessionStorage.setItem(k,JSON.stringify({landing_page:l.href.slice(0,500),referrer:r.slice(0,500),utm:u}));}catch(e){}})();
JS;
		wp_print_inline_script_tag( $script, array( 'id' => 'agent-directory-first-touch' ) );
	}
}
