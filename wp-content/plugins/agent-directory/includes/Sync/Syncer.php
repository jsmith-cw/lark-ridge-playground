<?php
/**
 * Syncs agents from the source into `agent` posts.
 *
 * @package AgentDirectory
 */

namespace AgentDirectory\Sync;

use AgentDirectory\AgentMeta;
use AgentDirectory\PostType;
use AgentDirectory\Source\AgentRecord;
use AgentDirectory\Source\AgentSource;

defined( 'ABSPATH' ) || exit;

/**
 * Rules:
 * - Identity is agent_source_id. Names never decide which post is which.
 * - A new agent becomes a draft (or published, with $publish, for demo resets)
 *   with the bound starter content from ProfileContent.
 * - An existing agent gets its synced meta updated. Post content is never
 *   passed to WordPress on update, so editors' work can't be overwritten.
 * - A rename in the source gives the agent a new slug from the new name; core
 *   keeps the old one in _wp_old_slug, so old links redirect.
 * - An agent missing from the source (the agent system removed their record)
 *   is counted and marked departed, as if the source had said so. Their
 *   post is never unpublished or deleted. If their record comes back, the
 *   next sync makes them active again.
 * - That step stops itself (see MAX_REMOVED_SHARE) when the source sends no
 *   agents or would remove too many at once, and the result says why.
 */
final class Syncer {

	public const LAST_SYNC_OPTION = 'agent_directory_last_sync';

	/**
	 * The largest share of existing agents one sync may mark departed for
	 * being missing from the source. A real agent system loses a handful of
	 * agents at a time; losing more than a fifth at once is far more likely a
	 * partial or broken response than a real change, and marking them would
	 * hide their profiles from the finder. Above this, nobody is marked and
	 * the result says so.
	 */
	public const MAX_REMOVED_SHARE = 0.2;

	public function __construct( private readonly AgentSource $source ) {}

	/**
	 * @param bool $dry_run Work out what would happen without writing anything.
	 * @param bool $publish Publish new agents instead of creating drafts.
	 * @return array{time: string, source: string, dry_run: bool, publish: bool, counts: array<string, int>, removal_stopped: string, total: int, agents: array[]}
	 * @throws \AgentDirectory\Source\SourceException When the source can't be read.
	 */
	public function run( bool $dry_run = false, bool $publish = false ): array {
		/**
		 * Filters the records a sync receives from the source. For tests: drop
		 * a record to see what a sync does when the agent system removes one.
		 *
		 * @param AgentRecord[] $records Records from the source.
		 */
		$records = (array) apply_filters( 'agent_directory_source_records', $this->source->fetch() );
		usort( $records, static fn( AgentRecord $a, AgentRecord $b ) => strnatcmp( $a->source_id, $b->source_id ) );

		$existing = self::existing_posts();
		$had      = count( $existing );
		$taken    = array();
		foreach ( $existing as $source_id => $post ) {
			if ( '' !== $post->post_name ) {
				$taken[ $post->post_name ] = (string) $source_id;
			}
		}
		$slugs = new SlugResolver( $taken );

		$counts = array(
			'created'   => 0,
			'updated'   => 0,
			'renamed'   => 0,
			'unchanged' => 0,
			'trashed'   => 0,
			'missing'   => 0,
			'removed'   => 0,
		);
		$rows   = array();
		// UTC in core's *_gmt format. Not ISO 8601 with a Z: Playground's SQLite layer
		// rewrites ISO date strings to this format anyway, dropping the Z.
		$now    = gmdate( 'Y-m-d H:i:s' );

		$kses = ! $dry_run && false !== has_filter( 'content_save_pre', 'wp_filter_post_kses' );
		if ( $kses ) {
			// Without this, saving as a user without unfiltered_html (or from WP-CLI) strips block comments.
			kses_remove_filters();
		}

		try {
			foreach ( $records as $record ) {
				$post = $existing[ $record->source_id ] ?? null;
				unset( $existing[ $record->source_id ] );

				if ( ! $post ) {
					$slug    = $slugs->claim( $record );
					$post_id = $dry_run ? 0 : $this->create( $record, $slug, $publish, $now );
					++$counts['created'];
					$rows[] = self::row( $record, 'created', $slug, $post_id );
					continue;
				}

				if ( 'trash' === $post->post_status ) {
					// Someone trashed this profile on purpose; don't bring it back.
					++$counts['trashed'];
					$rows[] = self::row( $record, 'trashed', $post->post_name, $post->ID );
					continue;
				}

				$changed = get_post_meta( $post->ID, AgentMeta::HASH_KEY, true ) !== $record->hash();
				$renamed = $changed && SlugResolver::base( $record ) !== sanitize_title(
					remove_accents( get_post_meta( $post->ID, 'agent_first_name', true ) . ' ' . get_post_meta( $post->ID, 'agent_last_name', true ) )
				);

				$slug = $post->post_name;
				if ( $renamed ) {
					$slugs->release( $slug );
					$slug = $slugs->claim( $record );
				}

				if ( ! $dry_run ) {
					$this->update( $post, $record, $slug, $changed, $now );
				}

				$action = $renamed ? 'renamed' : ( $changed ? 'updated' : 'unchanged' );
				++$counts[ $action ];
				$rows[] = self::row( $record, $action, $slug, $post->ID );
			}
		} finally {
			if ( $kses ) {
				kses_init_filters();
			}
		}

		$counts['missing'] = count( $existing );

		// Agents the source no longer sends are marked departed, unless the
		// response looks wrong. Trashed and already departed agents are left as they are.
		$removed = array_filter(
			$existing,
			static fn( \WP_Post $post ) => 'trash' !== $post->post_status && 'departed' !== get_post_meta( $post->ID, 'agent_status', true )
		);
		$stopped = '';
		if ( $removed && ! $records ) {
			$stopped = 'empty';
		} elseif ( $removed && count( $removed ) > $had * self::MAX_REMOVED_SHARE ) {
			$stopped = 'too_many';
		}
		if ( $removed && '' === $stopped ) {
			foreach ( $removed as $source_id => $post ) {
				if ( ! $dry_run ) {
					update_post_meta( $post->ID, 'agent_status', 'departed' );
					// Forget the record's hash, so if it comes back the next sync rewrites its meta (status included).
					delete_post_meta( $post->ID, AgentMeta::HASH_KEY );
				}
				++$counts['removed'];
				$rows[] = array(
					'source_id' => (string) $source_id,
					'name'      => $post->post_title,
					'status'    => 'departed',
					'action'    => 'removed',
					'slug'      => $post->post_name,
					'post_id'   => $post->ID,
				);
			}
		}

		$result = array(
			'time'            => $now,
			'source'          => $this->source->label(),
			'dry_run'         => $dry_run,
			'publish'         => $publish,
			'counts'          => $counts,
			// Why agents missing from the source were not marked departed: '' (they were, or none were missing), 'empty' or 'too_many'.
			'removal_stopped' => $stopped,
			'total'           => count( $records ),
			// Records the agent system itself sends as departed. Not in counts, which
			// say what the sync did; removed counts the agents it marked departed.
			'departed'        => count( array_filter( $records, static fn( $record ) => 'departed' === $record->status ) ),
			'agents'          => $rows,
		);

		if ( ! $dry_run ) {
			// Keep the option small: the per-agent rows are only for the caller.
			update_option( self::LAST_SYNC_OPTION, array_diff_key( $result, array( 'agents' => true ) ), false );
		}

		return $result;
	}

	/**
	 * Why a sync didn't mark agents missing from the source departed, in
	 * words for the Sync page and `wp agents sync`, or '' when it did.
	 *
	 * @param array $result A run() result, or the last sync option.
	 */
	public static function removal_note( array $result ): string {
		switch ( $result['removal_stopped'] ?? '' ) {
			case 'empty':
				return __( 'The agent system sent no agents, so nobody was marked departed. Check the agent system, then sync again.', 'agent-directory' );
			case 'too_many':
				return sprintf(
					/* translators: 1: number of agents, 2: percentage. */
					__( '%1$d agents are in WordPress but not in the agent system, more than %2$d%% of all agents, so nobody was marked departed. Check the agent system, then sync again.', 'agent-directory' ),
					$result['counts']['missing'],
					(int) round( self::MAX_REMOVED_SHARE * 100 )
				);
		}
		return '';
	}

	/**
	 * IDs of every agent post, in any status.
	 *
	 * @return int[]
	 */
	public static function all_post_ids(): array {
		return array_map(
			'intval',
			get_posts(
				array(
					'post_type'        => PostType::NAME,
					'post_status'      => 'any,trash,auto-draft',
					'numberposts'      => -1,
					'fields'           => 'ids',
					'suppress_filters' => true,
				)
			)
		);
	}

	/**
	 * Permanently deletes every agent post (with its meta and revisions) and
	 * the sync history, so a demo can start from zero. Touches nothing else.
	 * Used by `wp agents reset` and the Reset button on the Sync page.
	 *
	 * @return int How many agent posts were deleted.
	 */
	public static function reset(): int {
		$ids = self::all_post_ids();
		foreach ( $ids as $id ) {
			wp_delete_post( $id, true );
		}
		delete_option( self::LAST_SYNC_OPTION );
		return count( $ids );
	}

	/**
	 * Agent posts by source ID, including trashed ones.
	 *
	 * @return array<string, \WP_Post>
	 */
	public static function existing_posts(): array {
		$posts = get_posts(
			array(
				'post_type'        => PostType::NAME,
				'post_status'      => array( 'publish', 'future', 'draft', 'pending', 'private', 'trash' ),
				'numberposts'      => -1,
				'orderby'          => 'ID',
				'order'            => 'ASC',
				'suppress_filters' => true,
			)
		);
		$by_source = array();
		foreach ( $posts as $post ) {
			$source_id = (string) get_post_meta( $post->ID, 'agent_source_id', true );
			if ( '' !== $source_id && ! isset( $by_source[ $source_id ] ) ) {
				$by_source[ $source_id ] = $post;
			}
		}
		return $by_source;
	}

	private function create( AgentRecord $record, string $slug, bool $publish, string $now ): int {
		$post_id = wp_insert_post(
			wp_slash(
				array(
					'post_type'    => PostType::NAME,
					'post_status'  => $publish ? 'publish' : 'draft',
					'post_title'   => $record->display_name(),
					'post_name'    => $slug,
					'post_content' => ProfileContent::initial( $record ),
				)
			),
			true
		);
		if ( is_wp_error( $post_id ) ) {
			throw new \RuntimeException( esc_html( $record->source_id . ': ' . $post_id->get_error_message() ) );
		}
		$this->write_meta( $post_id, $record, $now );
		return $post_id;
	}

	private function update( \WP_Post $post, AgentRecord $record, string $slug, bool $changed, string $now ): void {
		$fields = array();
		if ( $post->post_title !== $record->display_name() ) {
			$fields['post_title'] = $record->display_name();
		}
		if ( $post->post_name !== $slug ) {
			// On a published post, core's wp_check_for_changed_slugs() stores the old slug in _wp_old_slug.
			$fields['post_name'] = $slug;
		}
		if ( $fields ) {
			// Only ID, title and slug are passed in; post_content is reloaded from the database unchanged.
			wp_update_post( wp_slash( array( 'ID' => $post->ID ) + $fields ) );
		}

		if ( $changed ) {
			$this->write_meta( $post->ID, $record, $now );
		} else {
			update_post_meta( $post->ID, 'agent_synced_at', $now );
		}
	}

	private function write_meta( int $post_id, AgentRecord $record, string $now ): void {
		foreach ( $record->to_meta() as $key => $value ) {
			update_post_meta( $post_id, $key, wp_slash( $value ) );
		}
		update_post_meta( $post_id, 'agent_synced_at', $now );
		update_post_meta( $post_id, AgentMeta::HASH_KEY, $record->hash() );
	}

	private static function row( AgentRecord $record, string $action, string $slug, int $post_id ): array {
		return array(
			'source_id' => $record->source_id,
			'name'      => $record->display_name(),
			'status'    => $record->status,
			'action'    => $action,
			'slug'      => $slug,
			'post_id'   => $post_id,
		);
	}
}
