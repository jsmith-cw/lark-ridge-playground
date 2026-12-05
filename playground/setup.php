<?php
/**
 * Sets up the Lark Ridge Insurance demo inside WordPress Playground.
 *
 * The blueprint runs this file twice with `wp eval-file`, because a plugin
 * activated in one WP-CLI process only registers its commands in the next:
 *
 *   wp eval-file setup.php activate          Activates the optional plugins that are present.
 *   wp eval-file setup.php content synced    Creates the demo content, with agents synced and published.
 *   wp eval-file setup.php content unsynced  The same, but leaves agents for the visitor to sync.
 *
 * Optional parts (the site-guides plugin, `wp guides seed`, `wp agents
 * seed-review`) run only when they exist, so the same blueprint works before
 * and after they are added. Any command that fails stops the blueprint with
 * its error, rather than leaving a half-built site.
 *
 * @package LarkRidgePlayground
 */

defined( 'WP_CLI' ) || exit;

$lark_phase = $args[0] ?? '';
$lark_mode  = $args[1] ?? 'synced';

/**
 * Runs a WP-CLI command in this process and stops the setup if it fails.
 */
$lark_run = static function ( string $command ): void {
	$result = WP_CLI::runcommand(
		$command,
		array(
			'return'     => 'all',
			'exit_error' => false,
			'launch'     => false,
		)
	);
	if ( 0 !== $result->return_code ) {
		WP_CLI::error( sprintf( '`wp %s` failed: %s', $command, trim( $result->stderr . ' ' . $result->stdout ) ) );
	}
	WP_CLI::log( sprintf( 'wp %s: %s', $command, trim( $result->stdout ) ) );
};

/**
 * Whether a WP-CLI command is registered, such as array( 'guides', 'seed' ).
 */
$lark_has_command = static function ( array $words ): bool {
	return is_array( WP_CLI::get_runner()->find_command_to_run( $words ) );
};

if ( 'activate' === $lark_phase ) {
	foreach ( array( 'site-guides/site-guides.php' ) as $lark_plugin ) {
		if ( file_exists( WP_PLUGIN_DIR . '/' . $lark_plugin ) ) {
			$lark_run( 'plugin activate ' . dirname( $lark_plugin ) );
		}
	}
	return;
}

if ( 'content' !== $lark_phase || ! in_array( $lark_mode, array( 'synced', 'unsynced' ), true ) ) {
	WP_CLI::error( 'Usage: wp eval-file setup.php activate | content synced|unsynced' );
}

if ( 'synced' === $lark_mode ) {
	$lark_run( 'agents sync --publish' );
}

// Get a quote and Find an agent pages.
$lark_run( 'agents setup-pages' );

if ( $lark_has_command( array( 'guides', 'seed' ) ) ) {
	$lark_run( 'guides seed' );
}
if ( $lark_has_command( array( 'agents', 'seed-review' ) ) ) {
	$lark_run( 'agents seed-review' );
}

// Every post type and route is registered by now, so the rules are complete.
$lark_run( 'rewrite flush' );
