<?php
/**
 * A one-line link to the matching guide at the top of a few admin screens.
 *
 * Added from this plugin through admin_notices, so the screens' own plugins
 * don't change. The block editor doesn't show admin notices, so editor
 * screens have no link.
 *
 * @package SiteGuides
 */

namespace SiteGuides;

defined( 'ABSPATH' ) || exit;

final class ScreenLinks {

	public static function register(): void {
		add_action( 'admin_notices', array( self::class, 'render' ) );
	}

	/**
	 * Screen ID => guide slug.
	 *
	 * @return array<string, string>
	 */
	public static function screens(): array {
		/**
		 * Filters which admin screens link to which guide.
		 *
		 * @param array<string, string> $screens Screen ID => guide slug.
		 */
		return (array) apply_filters(
			'site_guides_screen_links',
			array(
				'agent_page_agent-directory-sync' => 'sync-agents',
				'edit-agent'                      => 'enrich-an-agent-profile',
				'edit-page'                       => 'build-a-landing-page',
			)
		);
	}

	public static function render(): void {
		$screen = get_current_screen();
		$slug   = $screen ? ( self::screens()[ $screen->id ] ?? '' ) : '';
		$guide  = '' !== $slug ? Reader::find( $slug ) : null;
		if ( ! $guide || 'publish' !== $guide->post_status ) {
			return;
		}
		printf(
			'<div class="notice notice-info site-guides-screen-link"><p><span class="dashicons dashicons-welcome-learn-more" aria-hidden="true"></span> %s <a href="%s">%s</a></p></div>',
			esc_html__( 'Guide:', 'site-guides' ),
			esc_url( Reader::url( $guide ) ),
			esc_html( get_the_title( $guide ) )
		);
	}
}
