<?php
/**
 * `wp agents`: sync, status and reset.
 *
 * @package AgentDirectory
 */

namespace AgentDirectory\CLI;

use AgentDirectory\Plugin;
use AgentDirectory\Sync\Syncer;
use WP_CLI;

defined( 'ABSPATH' ) || exit;

/**
 * Syncs agents from the agent system and resets them for demo rehearsals.
 */
final class AgentsCommand {

	/**
	 * Syncs agents from the agent system into Agent profiles.
	 *
	 * New agents become drafts. Existing agents get their synced details
	 * updated; their post content is never touched.
	 *
	 * ## OPTIONS
	 *
	 * [--publish]
	 * : Publish new agents instead of creating drafts. Meant for demo resets.
	 *
	 * [--dry-run]
	 * : Show what would happen without changing anything.
	 *
	 * [--format=<format>]
	 * : Per-agent output format.
	 * ---
	 * default: summary
	 * options:
	 *   - summary
	 *   - table
	 *   - json
	 * ---
	 *
	 * ## EXAMPLES
	 *
	 *     wp agents sync
	 *     wp agents sync --dry-run --format=table
	 *
	 * @param array $args       Positional arguments.
	 * @param array $assoc_args Flags.
	 */
	public function sync( array $args, array $assoc_args ): void {
		$dry_run = (bool) WP_CLI\Utils\get_flag_value( $assoc_args, 'dry-run', false );
		$publish = (bool) WP_CLI\Utils\get_flag_value( $assoc_args, 'publish', false );
		$format  = WP_CLI\Utils\get_flag_value( $assoc_args, 'format', 'summary' );

		try {
			$result = ( new Syncer( Plugin::source() ) )->run( $dry_run, $publish );
		} catch ( \Throwable $e ) {
			WP_CLI::error( $e->getMessage() );
		}

		if ( 'summary' !== $format ) {
			WP_CLI\Utils\format_items( $format, $result['agents'], array( 'source_id', 'name', 'status', 'action', 'slug', 'post_id' ) );
		}

		$c = $result['counts'];
		WP_CLI::success(
			sprintf(
				'%s%d agents from "%s": %d created (%s), %d updated, %d renamed, %d unchanged, %d skipped in trash, %d in WordPress but not in the source (%d marked departed).',
				$dry_run ? '[dry run] ' : '',
				$result['total'],
				$result['source'],
				$c['created'],
				$publish ? 'published' : 'drafts',
				$c['updated'],
				$c['renamed'],
				$c['unchanged'],
				$c['trashed'],
				$c['missing'],
				$c['removed']
			)
		);
		if ( '' !== Syncer::removal_note( $result ) ) {
			WP_CLI::warning( Syncer::removal_note( $result ) );
		}
	}

	/**
	 * Shows the connector's status and the last sync.
	 *
	 * @param array $args       Positional arguments.
	 * @param array $assoc_args Flags.
	 */
	public function status( array $args, array $assoc_args ): void {
		$source = Plugin::source();
		$status = $source->status();
		WP_CLI::log( sprintf( 'Connector: %s (%s)', $source->label(), $status['message'] ) );
		foreach ( $status['details'] as $label => $value ) {
			WP_CLI::log( sprintf( '  %s: %s', $label, $value ) );
		}
		$last = get_option( Syncer::LAST_SYNC_OPTION );
		if ( is_array( $last ) ) {
			WP_CLI::log( sprintf( 'Last sync: %s, %d agents (%s)', $last['time'], $last['total'], wp_json_encode( $last['counts'] ) ) );
		} else {
			WP_CLI::log( 'Last sync: never' );
		}
	}

	/**
	 * Permanently deletes every Agent post and the sync history, so a demo can start from zero.
	 *
	 * Deletes all `agent` posts in any status, with their meta and revisions.
	 * It doesn't touch the agent system or any other content.
	 *
	 * ## OPTIONS
	 *
	 * [--yes]
	 * : Skip the confirmation prompt.
	 *
	 * ## EXAMPLES
	 *
	 *     wp agents reset --yes && wp agents sync
	 *
	 * @param array $args       Positional arguments.
	 * @param array $assoc_args Flags.
	 */
	public function reset( array $args, array $assoc_args ): void {
		WP_CLI::confirm( sprintf( 'Permanently delete %d agent posts and the sync history?', count( Syncer::all_post_ids() ) ), $assoc_args );

		$deleted = Syncer::reset();

		WP_CLI::success( sprintf( 'Deleted %d agent posts. Run `wp agents sync` to start again.', $deleted ) );
	}
}
