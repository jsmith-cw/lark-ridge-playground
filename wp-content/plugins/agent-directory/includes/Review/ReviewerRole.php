<?php
/**
 * The Reviewer role: reads drafts and leaves notes, and can't publish.
 *
 * @package AgentDirectory
 */

namespace AgentDirectory\Review;

defined( 'ABSPATH' ) || exit;

/**
 * A role for people who approve changes without making them live: legal,
 * compliance, a business lead. An administrator gives it to someone under
 * Users.
 *
 * What it allows, and why each capability is there:
 *
 * - read: sign in and see the dashboard.
 * - edit_pages and edit_others_pages: open anyone's draft or Ready for review
 *   page in the editor, preview it, and leave, answer and resolve notes.
 * - edit_posts and edit_others_posts: the same for agent profiles (the agent
 *   post type uses the post capabilities). It also allows writing a draft
 *   blog post, which this site doesn't use.
 *
 * Notes need edit access to the page. In WordPress 7.2 the comments REST
 * controller checks edit_post on the page before it accepts, lists in the
 * editor, changes or resolves a note (check_target_post_permission(),
 * check_edit_permission()), and a new note is attached to its block in the
 * page's own content, so the page has to be saved. Core has no capability that
 * allows notes without editing, so a Reviewer can also change the words on a
 * draft. Every save is a revision with their name on it.
 *
 * Left out on purpose:
 *
 * - publish_pages and publish_posts: nothing a Reviewer saves goes live. The
 *   editor offers Mark ready for review instead of Publish.
 * - edit_published_pages and edit_published_posts: live pages and profiles
 *   can't be opened in the editor, so a Reviewer can't change them, or leave
 *   notes on them. Reviews happen on drafts.
 * - delete_*, upload_files, moderate_comments, unfiltered_html, and every
 *   settings, theme, plugin and user capability.
 *
 * The role is saved in the database (core keeps roles in an option), so it's
 * written only when VERSION changes or the role is missing, not on every
 * request. Change CAPS, bump VERSION, and every site updates the role on its
 * next request; people keep the role they were given.
 */
final class ReviewerRole {

	public const ROLE = 'reviewer';

	/** Bump when CAPS change. */
	private const VERSION = 1;

	/** Which VERSION of the role this site has. */
	private const OPTION = 'agent_directory_reviewer_role';

	public const CAPS = array(
		'read'              => true,
		'edit_pages'        => true,
		'edit_others_pages' => true,
		'edit_posts'        => true,
		'edit_others_posts' => true,
	);

	public static function register(): void {
		add_action( 'init', array( self::class, 'maybe_add' ) );
	}

	/**
	 * Adds the role, or replaces it with the current CAPS, when it's missing
	 * or out of date.
	 */
	public static function maybe_add(): void {
		if ( self::VERSION === (int) get_option( self::OPTION ) && get_role( self::ROLE ) ) {
			return;
		}
		remove_role( self::ROLE );
		// Stored as plain text, as core stores its own role names.
		add_role( self::ROLE, 'Reviewer', self::CAPS );
		update_option( self::OPTION, self::VERSION );
	}
}
