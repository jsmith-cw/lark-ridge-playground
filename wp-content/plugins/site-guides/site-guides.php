<?php
/**
 * Plugin Name:       Site Guides
 * Description:       A Start here page in wp-admin and short task guides, written in the block editor, for people trying the Lark Ridge concept site on their own.
 * Version:           0.1.0
 * Requires at least: 6.9
 * Requires PHP:      8.1
 * Author:            Clockwork
 * Text Domain:       site-guides
 *
 * @package SiteGuides
 */

namespace SiteGuides;

defined( 'ABSPATH' ) || exit;

const FILE    = __FILE__;
const DIR     = __DIR__;
const VERSION = '0.1.0';

require_once DIR . '/includes/PostType.php';
require_once DIR . '/includes/Links.php';
require_once DIR . '/includes/Seeder.php';
require_once DIR . '/includes/StartHere.php';
require_once DIR . '/includes/Reader.php';
require_once DIR . '/includes/WelcomePanel.php';
require_once DIR . '/includes/ScreenLinks.php';
require_once DIR . '/includes/AdminBar.php';

PostType::register();
StartHere::register();
WelcomePanel::register();
ScreenLinks::register();
AdminBar::register();

if ( defined( 'WP_CLI' ) && WP_CLI ) {
	require_once DIR . '/includes/Command.php';
	require_once DIR . '/includes/Photos.php';
	\WP_CLI::add_command( 'guides', Command::class );
}

/*
 * Guides ship as files in guides/ and become posts on activation, so they
 * exist in Playground without manual steps. `wp guides seed` does the same.
 */
register_activation_hook(
	FILE,
	static function (): void {
		PostType::register_post_type();
		Seeder::seed();
	}
);
