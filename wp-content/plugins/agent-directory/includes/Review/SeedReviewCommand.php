<?php
/**
 * `wp agents seed-review`
 *
 * @package AgentDirectory
 */

namespace AgentDirectory\Review;

use WP_CLI;

defined( 'ABSPATH' ) || exit;

/**
 * Sets up a page that is already partway through review, so the demo can start
 * there: three fictional people (Marketing, Business, Compliance), a draft
 * page written by Marketing, two open notes from the reviewers and one reply,
 * then marked Ready for review with a working review link.
 *
 * The people have long random passwords that nobody is told; the demo signs
 * in as the site admin. No password is stored or printed. Tessa, who writes
 * the page, is an Editor. Ray and Helen are Reviewers (ReviewerRole): they can
 * leave notes on someone else's draft but can't publish, which is the point
 * the demo makes about approvals.
 */
final class SeedReviewCommand {

	/** Marks the demo page, so a rerun finds it. */
	private const DEMO_META = '_agent_directory_review_demo';

	/** Fictional people. None shares a name with an agent in data/agents.json. */
	private const PEOPLE = array(
		'marketing'  => array(
			'login' => 'tessa.lindqvist',
			'first' => 'Tessa',
			'last'  => 'Lindqvist',
			'title' => 'Marketing Director',
			'role'  => 'editor',
		),
		'business'   => array(
			'login' => 'ray.okafor',
			'first' => 'Ray',
			'last'  => 'Okafor',
			'title' => 'Farm and Ranch Business Lead',
			'role'  => ReviewerRole::ROLE,
		),
		'compliance' => array(
			'login' => 'helen.brekke',
			'first' => 'Helen',
			'last'  => 'Brekke',
			'title' => 'Compliance Officer',
			'role'  => ReviewerRole::ROLE,
		),
	);

	/**
	 * Creates demo reviewers and a draft page partway through review.
	 *
	 * Creates three fictional people if they don't exist (Tessa Lindqvist,
	 * Marketing; Ray Okafor, Business; Helen Brekke, Compliance), then a draft
	 * page "Farm and ranch insurance" by Tessa with two open notes from Ray and
	 * Helen and a reply from Tessa, marked Ready for review by Tessa. Prints
	 * the page's editor link and review link.
	 *
	 * If the demo page already exists it is left alone, unless --reset is given.
	 * People who already exist are given their role here if they have another
	 * one, so sites seeded when everyone was an Editor catch up.
	 *
	 * ## OPTIONS
	 *
	 * [--reset]
	 * : Delete the demo page and its notes first, then make them again. The
	 * people are kept.
	 *
	 * ## EXAMPLES
	 *
	 *     wp agents seed-review
	 *     wp agents seed-review --reset
	 *
	 * @param array $args       Positional arguments.
	 * @param array $assoc_args Flags.
	 */
	public function __invoke( array $args, array $assoc_args ): void { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.Found -- WP-CLI signature.
		// The role is normally added on init; make sure it's there before anyone gets it.
		ReviewerRole::maybe_add();

		$people = array();
		foreach ( self::PEOPLE as $role => $person ) {
			$people[ $role ] = $this->ensure_person( $person );
		}

		$existing = $this->demo_page();
		if ( $existing && empty( $assoc_args['reset'] ) ) {
			WP_CLI::success( sprintf( 'The demo page already exists (ID %d, %s). Left unchanged; use --reset to make it again.', $existing->ID, $existing->post_status ) );
			$this->report( $existing->ID );
			return;
		}
		if ( $existing ) {
			wp_delete_post( $existing->ID, true ); // Also deletes its notes and revisions.
			WP_CLI::log( sprintf( 'Deleted the old demo page (ID %d).', $existing->ID ) );
		}

		$previous_user = get_current_user_id();
		$kses          = false !== has_filter( 'content_save_pre', 'wp_filter_post_kses' );
		if ( $kses ) {
			// WP-CLI runs without unfiltered_html; kses would strip the block comments.
			kses_remove_filters();
		}
		try {
			$page_id = $this->seed_page( $people );
		} finally {
			if ( $kses ) {
				kses_init_filters();
			}
			wp_set_current_user( $previous_user );
		}

		WP_CLI::success( sprintf( 'Created the demo page (ID %d), with notes from Ray Okafor and Helen Brekke, marked Ready for review by Tessa Lindqvist.', $page_id ) );
		$this->report( $page_id );
	}

	/**
	 * @param array $person One of PEOPLE.
	 * @return int User ID.
	 */
	private function ensure_person( array $person ): int {
		$user = get_user_by( 'login', $person['login'] );
		if ( $user ) {
			if ( array( $person['role'] ) !== array_values( $user->roles ) ) {
				$user->set_role( $person['role'] );
				WP_CLI::log( sprintf( '%s %s already exists (user %d); role set to %s.', $person['first'], $person['last'], $user->ID, $person['role'] ) );
			} else {
				WP_CLI::log( sprintf( '%s %s already exists (user %d).', $person['first'], $person['last'], $user->ID ) );
			}
			return $user->ID;
		}
		$id = wp_insert_user(
			array(
				'user_login'   => $person['login'],
				// Nobody signs in as these people, so nobody needs the password.
				'user_pass'    => wp_generate_password( 32, true, true ),
				'user_email'   => $person['login'] . '@example.com',
				'first_name'   => $person['first'],
				'last_name'    => $person['last'],
				'display_name' => $person['first'] . ' ' . $person['last'],
				'nickname'     => $person['first'],
				'description'  => $person['title'] . ', Lark Ridge Insurance. A fictional person for the concept demo.',
				'role'         => $person['role'],
			)
		);
		if ( is_wp_error( $id ) ) {
			WP_CLI::error( sprintf( 'Could not create %s: %s', $person['login'], $id->get_error_message() ) );
		}
		WP_CLI::log( sprintf( 'Created %s %s, %s (user %d).', $person['first'], $person['last'], $person['title'], $id ) );
		return (int) $id;
	}

	private function demo_page(): ?\WP_Post {
		$ids = get_posts(
			array(
				'post_type'      => 'page',
				'post_status'    => 'any',
				'meta_key'       => self::DEMO_META, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
				'fields'         => 'ids',
				'posts_per_page' => 1,
			)
		);
		return $ids ? get_post( (int) $ids[0] ) : null;
	}

	/**
	 * @param array<string, int> $people User IDs by role.
	 */
	private function seed_page( array $people ): int {
		// 1. Tessa writes the first draft.
		wp_set_current_user( $people['marketing'] );
		$first_draft = str_replace(
			'Farm and ranch insurance from people who know the work',
			'Farm and ranch insurance',
			$this->content()
		);
		$page_id = wp_insert_post(
			wp_slash(
				array(
					'post_type'     => 'page',
					'post_status'   => 'draft',
					'post_title'    => 'Farm and ranch insurance',
					'post_name'     => 'farm-and-ranch',
					'post_author'   => $people['marketing'],
					'post_content'  => $first_draft,
					// The theme's no-title template for pages whose hero holds the H1.
					'meta_input'    => array(
						self::DEMO_META     => 1,
						'_wp_page_template' => 'page-landing',
					),
				)
			),
			true
		);
		if ( is_wp_error( $page_id ) ) {
			WP_CLI::error( $page_id->get_error_message() );
		}
		// Inserting a draft makes no revision; the editor's first save would.
		wp_save_post_revision( $page_id );

		// 2. Tessa sharpens the headline: a second revision with a visible change.
		wp_update_post(
			wp_slash(
				array(
					'ID'           => $page_id,
					'post_content' => $this->content(),
				)
			)
		);

		// 3. Tessa marks it ready (Review::on_status_change records it and makes the link).
		wp_update_post(
			array(
				'ID'          => $page_id,
				'post_status' => 'pending',
			)
		);

		// 4. Reviewers leave notes on two blocks, and Tessa replies to one.
		$blocks = parse_blocks( (string) get_post_field( 'post_content', $page_id ) );

		$compliance = $this->add_note(
			$page_id,
			$people['compliance'],
			'“Most of them grew up on one” is a claim about our agents. Can we back it up? If not, please change it to “many of them”.'
		);
		$business   = $this->add_note(
			$page_id,
			$people['business'],
			'Get a quote goes to the agent finder. Can it open the quote form with Farm and ranch already picked?'
		);
		$this->add_note(
			$page_id,
			$people['marketing'],
			'Good catch. I’ll switch it to the quote form once Helen signs off on the wording.',
			$business
		);

		$tagged = 0;
		$blocks = $this->tag_block(
			$blocks,
			static fn( array $block ) => 'core/paragraph' === $block['blockName'] && str_contains( $block['innerHTML'], 'grew up on one' ),
			$compliance,
			$tagged
		);
		$blocks = $this->tag_block(
			$blocks,
			static fn( array $block ) => 'core/button' === $block['blockName'] && str_contains( $block['innerHTML'], 'Get a quote' ),
			$business,
			$tagged
		);
		if ( 2 !== $tagged ) {
			WP_CLI::warning( 'Could not find both blocks the notes belong to; the notes are on the page but may not point at a block.' );
		}

		// Attaching a note to a block is a content change, saved by whoever left
		// the note, as it is in the editor.
		wp_set_current_user( $people['compliance'] );
		wp_update_post(
			wp_slash(
				array(
					'ID'           => $page_id,
					'post_content' => serialize_blocks( $blocks ),
				)
			)
		);

		return (int) $page_id;
	}

	/**
	 * A note, the way the editor saves one: comment type `note`, status `hold`.
	 * For notes, "approved" means resolved, so an open note is held.
	 */
	private function add_note( int $page_id, int $user_id, string $text, int $parent = 0 ): int {
		$user = get_userdata( $user_id );
		$id   = wp_insert_comment(
			wp_slash(
				array(
					'comment_post_ID'      => $page_id,
					'comment_content'      => $text,
					'comment_type'         => 'note',
					'comment_approved'     => '0',
					'comment_parent'       => $parent,
					'user_id'              => $user_id,
					'comment_author'       => $user->display_name,
					'comment_author_email' => $user->user_email,
				)
			)
		);
		if ( ! $id ) {
			WP_CLI::error( 'Could not add a note.' );
		}
		return (int) $id;
	}

	/**
	 * Points the first matching block at a note (`metadata.noteId`, as the editor stores it).
	 *
	 * @param array    $blocks  Parsed blocks.
	 * @param callable $matches Test for the block.
	 * @param int      $note_id Note (comment) ID.
	 * @param int      $tagged  Count of blocks tagged so far.
	 */
	private function tag_block( array $blocks, callable $matches, int $note_id, int &$tagged ): array {
		$done = false;
		$walk = static function ( array $list ) use ( &$walk, $matches, $note_id, &$done ): array {
			foreach ( $list as $i => $block ) {
				if ( $done ) {
					break;
				}
				if ( $block['blockName'] && $matches( $block ) ) {
					$ids                                    = (array) ( $block['attrs']['metadata']['noteId'] ?? array() );
					$ids[]                                  = $note_id;
					$list[ $i ]['attrs']['metadata']['noteId'] = array_values( array_unique( array_map( 'intval', $ids ) ) );
					$done                                   = true;
					break;
				}
				if ( ! empty( $block['innerBlocks'] ) ) {
					$list[ $i ]['innerBlocks'] = $walk( $block['innerBlocks'] );
				}
			}
			return $list;
		};
		$blocks = $walk( $blocks );
		if ( $done ) {
			++$tagged;
		}
		return $blocks;
	}

	/**
	 * The theme's Farm and ranch starter layout, so the page looks like the
	 * rest of the site. A plain fallback keeps the command working without it.
	 */
	private function content(): string {
		$pattern = \WP_Block_Patterns_Registry::get_instance()->get_registered( 'lark-ridge/page-farm-ranch-hub' );
		if ( $pattern && ! empty( $pattern['content'] ) ) {
			return $pattern['content'];
		}
		return '<!-- wp:heading {"level":1} -->
<h1 class="wp-block-heading">Farm and ranch insurance from people who know the work</h1>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>From the shop to the shelterbelt, Lark Ridge agents cover farms and ranches across the region. Most of them grew up on one.</p>
<!-- /wp:paragraph -->

<!-- wp:buttons -->
<div class="wp-block-buttons"><!-- wp:button -->
<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="/find-an-agent/">Get a quote</a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons -->';
	}

	private function report( int $page_id ): void {
		$post  = get_post( $page_id );
		$state = ReviewState::for_editor( $post );
		WP_CLI::log( 'Edit:   ' . admin_url( 'post.php?post=' . $page_id . '&action=edit' ) );
		if ( $state['link'] && $state['link']['works'] ) {
			WP_CLI::log( 'Review: ' . $state['link']['url'] . ' (works until ' . $state['link']['expires_at'] . ')' );
		} else {
			WP_CLI::log( 'Review: no working review link. Make one from the Review panel in the editor.' );
		}
	}
}
