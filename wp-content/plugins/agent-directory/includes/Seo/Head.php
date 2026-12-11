<?php
/**
 * Meta descriptions and agent structured data in the page head.
 *
 * @package AgentDirectory
 */

namespace AgentDirectory\Seo;

use AgentDirectory\AgentMeta;
use AgentDirectory\Bindings\AgentData;
use AgentDirectory\PostType;
use AgentDirectory\Routing\Departed;

defined( 'ABSPATH' ) || exit;

/**
 * Prints a meta description where there's a good one to give:
 *
 * - The front page: the site's tagline (Settings > General).
 * - An agent's profile: one sentence from the synced data, such as "Karen
 *   Ostlie is a Lark Ridge Insurance agent with offices in Rugby, Towner and
 *   Bottineau, writing auto, home, and farm and ranch insurance."
 * - A page: its excerpt, if an editor wrote one. Otherwise nothing, and
 *   search engines pick text from the page.
 *
 * Nothing on a departed agent's profile or a finder search (?q=, which is
 * noindex). An active agent's profile also gets its structured data (see
 * AgentGraph), and any page with a question list gets FAQ structured data
 * (see FaqGraph). Nothing else on the site prints a description: if an SEO
 * plugin is added later, remove this so pages don't get two.
 */
final class Head {

	/** Search results show about this many characters of a description. */
	private const MAX_LENGTH = 155;

	public static function register(): void {
		add_action( 'wp_head', array( self::class, 'output' ), 2 );
		// Question lists on any page, as FAQ structured data.
		FaqGraph::register();
	}

	public static function output(): void {
		$description = self::description();
		if ( '' !== $description ) {
			printf( "<meta name=\"description\" content=\"%s\" />\n", esc_attr( $description ) );
		}

		$post_id = (int) get_queried_object_id();
		if ( self::is_active_profile( $post_id ) ) {
			// JSON_HEX_TAG writes < and > as < and >, so no value can close the script tag.
			printf(
				"<script type=\"application/ld+json\">%s</script>\n",
				wp_json_encode(
					array(
						'@context' => 'https://schema.org',
						'@graph'   => AgentGraph::build( $post_id ),
					),
					JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG
				)
			);
		}
	}

	public static function description(): string {
		if ( is_front_page() ) {
			return wp_specialchars_decode( get_bloginfo( 'description' ), ENT_QUOTES );
		}
		$post_id = (int) get_queried_object_id();
		if ( is_singular( PostType::NAME ) ) {
			return self::is_active_profile( $post_id ) ? self::agent_description( $post_id ) : '';
		}
		if ( is_page() && ! isset( $_GET['q'] ) && has_excerpt( $post_id ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only check.
			return trim( wp_strip_all_tags( get_the_excerpt( $post_id ) ) );
		}
		return '';
	}

	private static function is_active_profile( int $post_id ): bool {
		return is_singular( PostType::NAME ) && ! Departed::is_departed( $post_id ) && ! post_password_required( $post_id );
	}

	/**
	 * "{Name} is a {site} agent with offices in {towns}, writing {lines} insurance."
	 * Towns are listed as the profile header lists them (no serial comma);
	 * lines of business take one, as the office map's lists do, because
	 * "farm and ranch" has its own "and". If the sentence runs long, lines
	 * are dropped from the end ("and other insurance"), then the lines part,
	 * so it stays true and under MAX_LENGTH.
	 */
	private static function agent_description( int $post_id ): string {
		$values  = AgentData::values( $post_id );
		$site    = wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );
		$offices = array_values( (array) get_post_meta( $post_id, 'agent_offices', true ) );
		$towns   = array_values( array_unique( array_filter( array_map( static fn( $office ) => (string) ( $office['city'] ?? '' ), $offices ) ) ) );
		$lines   = array_map(
			static fn( $line ) => mb_strtolower( AgentMeta::LINES[ $line ] ?? (string) $line ),
			array_values( (array) get_post_meta( $post_id, 'agent_lines', true ) )
		);

		$who = $towns
			? sprintf(
				/* translators: 1: agent name, 2: site name, 3: one town, or a list such as "Rugby, Towner and Bottineau". */
				_n( '%1$s is a %2$s agent with an office in %3$s', '%1$s is a %2$s agent with offices in %3$s', count( $towns ), 'agent-directory' ),
				$values['agent_display_name'],
				$site,
				self::town_list( $towns )
			)
			/* translators: 1: agent name, 2: site name. */
			: sprintf( __( '%1$s is a %2$s agent', 'agent-directory' ), $values['agent_display_name'], $site );

		for ( $count = count( $lines ); $count > 0; $count-- ) {
			$shown = array_slice( $lines, 0, $count );
			if ( $count < count( $lines ) ) {
				$shown[] = __( 'other', 'agent-directory' );
			}
			/* translators: 1: who the agent is, 2: lines of business, such as "auto, home, and farm and ranch". */
			$text = sprintf( __( '%1$s, writing %2$s insurance.', 'agent-directory' ), $who, wp_sprintf_l( '%l', $shown ) );
			if ( mb_strlen( $text ) <= self::MAX_LENGTH ) {
				return $text;
			}
		}
		return $who . '.';
	}

	/**
	 * "Rugby, Towner and Bottineau": no serial comma, as the profile header lists towns (see AgentData).
	 *
	 * @param string[] $towns Town names.
	 */
	private static function town_list( array $towns ): string {
		$last = array_pop( $towns );
		/* translators: 1: towns before the last, comma-separated, 2: the last town. */
		return $towns ? sprintf( __( '%1$s and %2$s', 'agent-directory' ), implode( ', ', $towns ), $last ) : (string) $last;
	}
}
