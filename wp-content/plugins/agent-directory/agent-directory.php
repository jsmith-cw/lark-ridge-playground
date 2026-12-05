<?php
/**
 * Plugin Name:       Agent Directory
 * Description:       Syncs agents from the agent system of record into an Agent post type, with profiles built from core blocks bound to that data. Lark Ridge Insurance concept demo.
 * Version:           0.1.0
 * Requires at least: 6.9
 * Requires PHP:      8.1
 * Author:            Clockwork
 * License:           GPL-2.0-or-later
 * Text Domain:       agent-directory
 *
 * @package AgentDirectory
 */

namespace AgentDirectory;

defined( 'ABSPATH' ) || exit;

const VERSION = '0.1.0';
const FILE    = __FILE__;
const DIR     = __DIR__;

// Classes map to includes/: AgentDirectory\Source\MockAgentSource is includes/Source/MockAgentSource.php.
spl_autoload_register(
	static function ( string $class_name ): void {
		if ( ! str_starts_with( $class_name, __NAMESPACE__ . '\\' ) ) {
			return;
		}
		$relative = str_replace( '\\', '/', substr( $class_name, strlen( __NAMESPACE__ ) + 1 ) );
		$file     = DIR . '/includes/' . $relative . '.php';
		if ( is_readable( $file ) ) {
			require $file;
		}
	}
);

Plugin::boot();

register_activation_hook( FILE, array( Plugin::class, 'activate' ) );
register_deactivation_hook( FILE, array( Plugin::class, 'deactivate' ) );
