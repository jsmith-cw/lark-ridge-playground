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
 * - Agents missing from the source are left alone and counted.
 */
final class Syncer {

	public const LAST_SYNC_OPTION = 'agent_directory_last_sync';

	public function __construct( private readonly AgentSource $source ) {}

	/**
	 * @param bool $dry_run Work out what would happen without writing anything.
	 * @param bool $publish Publish new agents instead of creating drafts.
	 * @return array{time: string, source: string, dry_run: bool, counts: array<string, int>, agents: array[]}
	 * @throws \AgentDirectory\Source\SourceException When the source can't be read.
	 */
	public function run( bool $dry_run = false, bool $publish = false ): array {
		$records = $this->source->fetch();
		usort( $records, static fn( AgentRecord $a, AgentRecord $b ) => strnatcmp( $a->source_id, $b->source_id ) );

		$existing = self::existing_posts();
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

		$result = array(
			'time'    => $now,
			'source'  => $this->source->label(),
			'dry_run' => $dry_run,
			'publish' => $publish,
			'counts'  => $counts,
			'total'   => count( $records ),
			'agents'  => $rows,
		);

		if ( ! $dry_run ) {
			// Keep the option small: the per-agent rows are only for the caller.
			update_option( self::LAST_SYNC_OPTION, array_diff_key( $result, array( 'agents' => true ) ), false );
		}

		return $result;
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
