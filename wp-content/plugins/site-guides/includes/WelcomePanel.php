<?php
/**
 * Replaces core's Welcome panel on the Dashboard with a short pointer to Start here.
 *
 * Core shows the panel only to people who can edit theme options, and anyone
 * can dismiss it (Screen Options brings it back). Start here stays in the menu
 * either way.
 *
 * @package SiteGuides
 */

namespace SiteGuides;

defined( 'ABSPATH' ) || exit;

final class WelcomePanel {

	public static function register(): void {
		add_action( 'load-index.php', array( self::class, 'replace' ) );
	}

	public static function replace(): void {
		remove_action( 'welcome_panel', 'wp_welcome_panel' );
		add_action( 'welcome_panel', array( self::class, 'render' ) );
	}

	public static function render(): void {
		?>
		<div class="welcome-panel-content site-guides-welcome">
			<h2><?php esc_html_e( 'Welcome to Lark Ridge Insurance', 'site-guides' ); ?></h2>
			<p><?php esc_html_e( 'A concept site: one way Lark Ridge’s marketing team could run its website in WordPress. The insurer and its agents are made up, so try anything.', 'site-guides' ); ?></p>
			<p class="site-guides-actions">
				<a class="button button-primary" href="<?php echo esc_url( StartHere::url() ); ?>"><?php esc_html_e( 'Start here', 'site-guides' ); ?></a>
				<a class="button" href="<?php echo esc_url( StartHere::url() . '#guides' ); ?>"><?php esc_html_e( 'Browse the guides', 'site-guides' ); ?></a>
			</p>
		</div>
		<?php
	}
}
