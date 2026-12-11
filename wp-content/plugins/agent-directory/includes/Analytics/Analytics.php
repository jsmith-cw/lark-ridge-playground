<?php
/**
 * Analytics events for a tag manager, and the ?analytics=show demo panel.
 *
 * @package AgentDirectory
 */

namespace AgentDirectory\Analytics;

use AgentDirectory\Leads\Agents;
use AgentDirectory\PostType;

defined( 'ABSPATH' ) || exit;

/**
 * Loads one small script on every front-end page (src/analytics/index.js).
 * It pushes search, select_item, contact_click, quote_start and
 * generate_lead events to window.dataLayer, where a tag manager reads them.
 * The site loads no tag manager itself: adding one is a setting in a real
 * build, and the events are already there for it.
 *
 * The finder and the quote form each tell the script one thing with a
 * browser event: `agent-directory:finder-results` when a search's results
 * land, and `agent-directory:quote-sent` when the lead system accepts a
 * request. Everything else (clicks, the first change to the quote form) the
 * script notices on its own.
 *
 * What's passed to the page: the slug of the agent the page is about (an
 * agent profile, or the quote page's ?agent_id=), the panel's words, and
 * where the panel's styles are.
 */
final class Analytics {

	private const HANDLE = 'agent-directory-analytics';

	public static function register(): void {
		add_action( 'wp_enqueue_scripts', array( self::class, 'enqueue' ) );
	}

	public static function enqueue(): void {
		$asset_file = \AgentDirectory\DIR . '/build/analytics/index.asset.php';
		if ( ! is_readable( $asset_file ) ) {
			return;
		}
		$asset = require $asset_file;

		wp_enqueue_script(
			self::HANDLE,
			plugins_url( 'build/analytics/index.js', \AgentDirectory\FILE ),
			$asset['dependencies'],
			$asset['version'],
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);
		wp_add_inline_script(
			self::HANDLE,
			'window.agentDirectoryAnalytics = ' . wp_json_encode(
				array(
					'agent'  => self::agent_slug(),
					'style'  => add_query_arg( 'ver', $asset['version'], plugins_url( 'build/analytics/index.css', \AgentDirectory\FILE ) ),
					'labels' => array(
						'title'      => __( 'Analytics events (demo view)', 'agent-directory' ),
						'intro'      => __( 'What your tag manager would receive. Visitors don’t see this panel.', 'agent-directory' ),
						'empty'      => __( 'No events yet. Search for an agent, choose one, or start a quote.', 'agent-directory' ),
						'minimize'   => __( 'Minimize', 'agent-directory' ),
						'close'      => __( 'Close', 'agent-directory' ),
						'closeLabel' => __( 'Close the analytics events panel', 'agent-directory' ),
						'tab'        => __( 'Analytics events', 'agent-directory' ),
						/* translators: 1: number of events, 2: the latest event's name. */
						'tabLatest'  => __( 'Analytics events: %1$d, latest %2$s', 'agent-directory' ),
						/* translators: %s: page path, such as /find-an-agent/. */
						'onPage'     => __( 'on %s', 'agent-directory' ),
						/* translators: %s: event name. */
						'announce'   => __( 'Analytics event: %s', 'agent-directory' ),
					),
				)
			) . ';',
			'before'
		);
	}

	/**
	 * The agent this page is about: the profile's own agent, or the agent a
	 * quote page link carries in ?agent_id=. '' on any other page.
	 */
	private static function agent_slug(): string {
		if ( is_singular( PostType::NAME ) ) {
			return (string) get_post_field( 'post_name', get_queried_object_id() );
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only link parameter, as the quote form reads it.
		$requested = isset( $_GET['agent_id'] ) && is_string( $_GET['agent_id'] ) ? Agents::clean_id( sanitize_text_field( wp_unslash( $_GET['agent_id'] ) ) ) : '';
		$post_id   = '' !== $requested ? Agents::find( $requested ) : null;
		return $post_id ? (string) get_post_field( 'post_name', $post_id ) : '';
	}
}
