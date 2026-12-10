<?php
/**
 * WP-CLI: wp guides seed.
 *
 * @package SiteGuides
 */

namespace SiteGuides;

defined( 'ABSPATH' ) || exit;

/**
 * Manages the built-in guides shown on Start here, and the sample photos.
 */
final class Command {

	/**
	 * Creates the built-in guides from the plugin's guides/ folder, and adds
	 * the sample photos in sample-photos/ to the Media Library.
	 *
	 * Safe to run again: guides that already exist are updated only if nobody
	 * has edited them on this site, and guides in the trash stay there. A
	 * photo already in the library is left as it is; a deleted one comes back.
	 *
	 * ## EXAMPLES
	 *
	 *     wp guides seed
	 *
	 * @param array $args       Positional arguments (none).
	 * @param array $assoc_args Associative arguments (none).
	 */
	public function seed( array $args, array $assoc_args ): void {
		$labels = array(
			Seeder::CREATED   => 'created',
			Seeder::UPDATED   => 'updated from the plugin',
			Seeder::UNCHANGED => 'already up to date',
			Seeder::KEPT      => 'kept: edited on this site',
			Seeder::TRASHED   => 'left in the trash',
		);
		$rows   = array();
		$failed = 0;
		foreach ( Seeder::seed() as $slug => $status ) {
			$failed += 'failed' === $status ? 1 : 0;
			$rows[]  = array(
				'guide'  => $slug,
				'result' => $labels[ $status ] ?? $status,
			);
		}
		\WP_CLI\Utils\format_items( 'table', $rows, array( 'guide', 'result' ) );
		if ( $failed ) {
			\WP_CLI::error( sprintf( '%d guide(s) could not be saved.', $failed ) );
		}

		$photos = Photos::seed();
		$counts = array_count_values( $photos );
		\WP_CLI::log(
			sprintf(
				'Sample photos: %d added, %d already in the Media Library.',
				$counts[ Photos::CREATED ] ?? 0,
				$counts[ Photos::UNCHANGED ] ?? 0
			)
		);
		if ( ! empty( $counts[ Photos::FAILED ] ) ) {
			\WP_CLI::error( sprintf( 'Could not add: %s.', implode( ', ', array_keys( $photos, Photos::FAILED, true ) ) ) );
		}
		\WP_CLI::success( sprintf( '%d guides checked.', count( $rows ) ) );
	}
}
