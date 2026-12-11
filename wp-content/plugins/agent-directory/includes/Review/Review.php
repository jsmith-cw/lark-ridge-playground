<?php
/**
 * The review flow for pages and agent profiles.
 *
 * @package AgentDirectory
 */

namespace AgentDirectory\Review;

use WP_Post;

defined( 'ABSPATH' ) || exit;

/**
 * What core provides, and what this adds on top:
 *
 * - Notes (block comments, core since 6.9). Core turns them on for posts and
 *   pages with `'editor' => array( 'notes' => true )` in the post type's
 *   supports. The agent post type registers plain `editor`, so it gets the
 *   same flag here. Leaving, replying to and resolving notes is all core.
 * - Revisions (core). Pages and agents already support them; this makes sure.
 *   7.1 shows them right in the editor (Revisions in the document sidebar),
 *   with who saved each one and when.
 * - Ready for review is core's Pending status with a plainer name. Core's
 *   Pending already does the right things: it isn't public, people who can't
 *   publish get a Submit for Review button, and it shows in the Pages list.
 *   A custom status would need its own editor controls, since the block
 *   editor's status menu only lists core statuses.
 * - Added here: a record of who marked a draft ready and when (a status change
 *   alone makes no revision), and a review link people without a login can
 *   open (ShareView), managed from the Review panel in the editor.
 * - Also added: a Reviewer role that can open drafts and leave notes but not
 *   publish (ReviewerRole).
 */
final class Review {

	public static function register(): void {
		// After the agent post type is registered (init, 10).
		add_action( 'init', array( self::class, 'add_post_type_support' ), 20 );
		add_action( 'init', array( self::class, 'relabel_pending_status' ), 20 );
		add_filter( 'display_post_states', array( self::class, 'post_states' ), 10, 2 );
		add_action( 'load-edit.php', array( self::class, 'relabel_list_screen' ) );
		add_action( 'transition_post_status', array( self::class, 'on_status_change' ), 10, 3 );
		add_action( 'rest_api_init', array( ReviewEndpoint::class, 'register_routes' ) );
		add_action( 'enqueue_block_editor_assets', array( self::class, 'enqueue_editor' ) );

		ShareView::register();
		ReviewerRole::register();

		if ( defined( 'WP_CLI' ) && WP_CLI ) {
			\WP_CLI::add_command( 'agents seed-review', SeedReviewCommand::class );
		}
	}

	/**
	 * Notes and revisions on for every post type in the review flow.
	 */
	public static function add_post_type_support(): void {
		foreach ( ReviewState::post_types() as $type ) {
			if ( ! post_type_exists( $type ) ) {
				continue;
			}
			if ( ! self::supports_notes( $type ) ) {
				// Replaces plain `editor` support with the same flag core gives pages.
				add_post_type_support( $type, 'editor', array( 'notes' => true ) );
			}
			add_post_type_support( $type, 'revisions' );
		}
	}

	/** The same test core's comments controller makes before it accepts a note. */
	public static function supports_notes( string $type ): bool {
		$supports = get_all_post_type_supports( $type );
		if ( ! isset( $supports['editor'] ) || ! is_array( $supports['editor'] ) ) {
			return false;
		}
		foreach ( $supports['editor'] as $item ) {
			if ( is_array( $item ) && ! empty( $item['notes'] ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * "Ready for review" in admin lists (status filters, counts).
	 */
	public static function relabel_pending_status(): void {
		global $wp_post_statuses;
		if ( ! isset( $wp_post_statuses['pending'] ) ) {
			return;
		}
		$wp_post_statuses['pending']->label = __( 'Ready for review', 'agent-directory' );
		/* translators: %s: number of posts. */
		$wp_post_statuses['pending']->label_count = _n_noop( 'Ready for review <span class="count">(%s)</span>', 'Ready for review <span class="count">(%s)</span>', 'agent-directory' );
	}

	/**
	 * The label after a title in the Pages and Agents lists.
	 *
	 * @param string[] $states Post states.
	 * @param WP_Post  $post   Post.
	 */
	public static function post_states( array $states, WP_Post $post ): array {
		if ( isset( $states['pending'] ) ) {
			$states['pending'] = __( 'Ready for review', 'agent-directory' );
		}
		return $states;
	}

	/** Quick Edit's status menu on the Pages and Agents lists. */
	public static function relabel_list_screen(): void {
		add_filter(
			'gettext',
			static function ( $translation, $text, $domain ) {
				return ( 'default' === $domain && 'Pending Review' === $text ) ? __( 'Ready for review', 'agent-directory' ) : $translation;
			},
			10,
			3
		);
	}

	/**
	 * Records who marked a draft Ready for review, whichever control they used
	 * (the Review panel, core's status menu or core's Submit for Review button).
	 *
	 * @param string  $new_status New status.
	 * @param string  $old_status Old status.
	 * @param WP_Post $post       Post.
	 */
	public static function on_status_change( $new_status, $old_status, $post ): void {
		if ( $new_status === $old_status || 'pending' !== $new_status || ! $post instanceof WP_Post || ! ReviewState::supports( $post ) ) {
			return;
		}
		$user_id = get_current_user_id() ?: (int) $post->post_author;
		ReviewState::mark_ready( $post->ID, $user_id );
	}

	/**
	 * Core's editor wording for the Pending status, and what it says instead.
	 * Keys match core's own strings exactly (text domain `default`).
	 *
	 * @return array<string, string>
	 */
	public static function editor_labels(): array {
		$ready = __( 'Ready for review', 'agent-directory' );
		return array(
			'Pending'                               => $ready,
			'Pending Review'                        => $ready,
			'Pending review'                        => $ready,
			'Waiting for review before publishing.' => __( 'Done editing and waiting for reviewers. Not on the live site.', 'agent-directory' ),
			'Save as pending'                       => __( 'Save', 'agent-directory' ),
			'Submit for Review'                     => __( 'Mark ready for review', 'agent-directory' ),
			'Are you ready to submit for review?'   => __( 'Ready to send this for review?', 'agent-directory' ),
		);
	}

	/**
	 * The status relabel on every block editor screen, and the Review panel on
	 * pages and agent profiles.
	 */
	public static function enqueue_editor(): void {
		$labels = self::editor_labels();
		// Runs right after wp-i18n loads and before the editor does: some of
		// these labels are translated once, when the editor script loads.
		wp_add_inline_script(
			'wp-i18n',
			'( function ( labels ) { wp.hooks.addFilter( "i18n.gettext_default", "agent-directory/review-labels", function ( translation, text ) { return Object.prototype.hasOwnProperty.call( labels, text ) ? labels[ text ] : translation; } ); } )( ' . wp_json_encode( $labels ) . ' );'
		);

		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || ! in_array( $screen->post_type, ReviewState::post_types(), true ) ) {
			return;
		}
		$asset_file = \AgentDirectory\DIR . '/build/review/index.asset.php';
		if ( ! is_readable( $asset_file ) ) {
			return;
		}
		$asset = require $asset_file;
		wp_enqueue_script(
			'agent-directory-review',
			plugins_url( 'build/review/index.js', \AgentDirectory\FILE ),
			$asset['dependencies'],
			$asset['version'],
			array( 'in_footer' => true )
		);
		if ( is_readable( \AgentDirectory\DIR . '/build/review/index.css' ) ) {
			wp_enqueue_style(
				'agent-directory-review',
				plugins_url( 'build/review/index.css', \AgentDirectory\FILE ),
				array( 'wp-components' ),
				$asset['version']
			);
		}
	}
}
