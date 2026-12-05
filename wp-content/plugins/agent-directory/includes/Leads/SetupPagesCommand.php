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

		/**
		 * Fires after `wp agents setup-pages` has made sure the Get a quote page
		 * exists, so other workstreams can create their own pages the same way.
		 */
		do_action( 'agent_directory_setup_pages' );
	}
}
