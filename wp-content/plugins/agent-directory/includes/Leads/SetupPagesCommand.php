<?php
/**
 * `wp agents setup-pages`
 *
 * @package AgentDirectory
 */

namespace AgentDirectory\Leads;

use WP_CLI;

defined( 'ABSPATH' ) || exit;

final class SetupPagesCommand {

	/**
	 * Creates the pages the agent profiles link to, if they're missing.
	 *
	 * This command creates the Get a quote page at /get-a-quote/, with the quote
	 * request form. An existing page at that address is left as it is. Then
	 * it fires `agent_directory_setup_pages` so other parts of the plugin can
	 * add their pages (the finder adds Find an agent). The hook fires on every
	 * run, so a hooked callback should also skip a page that already exists.
	 * WP-CLI runs without unfiltered_html: a callback that saves block
	 * markup must lift kses around wp_insert_post(), as QuotePage::ensure() does.
	 *
	 * ## EXAMPLES
	 *
	 *     wp agents setup-pages
	 *
	 * @param array $args       Positional arguments.
	 * @param array $assoc_args Flags.
	 */
	public function __invoke( array $args, array $assoc_args ): void { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.Found -- WP-CLI signature.
		try {
			$page = QuotePage::ensure();
		} catch ( \Throwable $e ) {
			WP_CLI::error( $e->getMessage() );
		}
		if ( $page['created'] ) {
			WP_CLI::success( sprintf( 'Created the Get a quote page (ID %d) at %s', $page['id'], get_permalink( $page['id'] ) ) );
		} else {
			WP_CLI::success( sprintf( 'The Get a quote page already exists (ID %d, %s). Left unchanged.', $page['id'], $page['status'] ) );
		}

		foreach ( self::trash_starter_content() as $title ) {
			WP_CLI::log( sprintf( 'Moved WordPress’s starter %s to the trash.', $title ) );
		}

		/**
		 * Fires after `wp agents setup-pages` has made sure the Get a quote page
		 * exists, so other workstreams can create their own pages the same way.
		 */
		do_action( 'agent_directory_setup_pages' );
	}

	/**
	 * Moves the sample page and first post that WordPress installs to the
	 * trash, so they don't show in the sitemap or site search. Only if no
	 * one has edited them since install; the trash keeps them recoverable.
	 *
	 * @return string[] What was moved, for the command's output.
	 */
	private static function trash_starter_content(): array {
		$moved = array();
		foreach ( array( 'page' => 'sample-page', 'post' => 'hello-world' ) as $type => $slug ) {
			$found = get_posts(
				array(
					'post_type'   => $type,
					'name'        => $slug,
					'post_status' => 'publish',
					'numberposts' => 1,
				)
			);
			$post  = $found[0] ?? null;
			if ( $post && $post->post_modified_gmt === $post->post_date_gmt && wp_trash_post( $post->ID ) ) {
				$moved[] = 'page' === $type ? 'Sample Page' : 'Hello world post';
			}
		}
		return $moved;
	}
}
