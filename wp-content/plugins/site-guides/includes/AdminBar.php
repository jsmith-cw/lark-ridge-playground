<?php
/**
 * Start here in the admin bar, so the tour is one click away from any screen
 * that has the bar: the public site, wp-admin and the block editor.
 *
 * It sits right after the site name. Below 782px core shows only a few bar
 * items, as icons; assets/admin-bar.css adds this one to them, and core's
 * `.ab-label` rule keeps its name for screen readers. The link opens in the
 * same tab: in Playground on a phone, a new tab renders at desktop width.
 *
 * The site editor has no admin bar; its W button leads back to wp-admin.
 *
 * @package SiteGuides
 */

namespace SiteGuides;

defined( 'ABSPATH' ) || exit;

final class AdminBar {

	public const NODE = 'start-here';

	public static function register(): void {
		// Core adds the site name at 30 and Edit Site / Customize at 40.
		add_action( 'admin_bar_menu', array( self::class, 'node' ), 35 );
		// Fires once core has enqueued its admin-bar stylesheet.
		add_action( 'admin_bar_init', array( self::class, 'enqueue' ) );
	}

	public static function node( \WP_Admin_Bar $bar ): void {
		if ( ! current_user_can( StartHere::CAPABILITY ) ) {
			return;
		}
		$bar->add_node(
			array(
				'id'    => self::NODE,
				'title' => '<span class="ab-icon" aria-hidden="true"></span><span class="ab-label">' . esc_html__( 'Start here', 'site-guides' ) . '</span>',
				'href'  => StartHere::url(),
			)
		);
	}

	public static function enqueue(): void {
		wp_enqueue_style( 'site-guides-admin-bar', plugins_url( 'assets/admin-bar.css', FILE ), array( 'admin-bar' ), VERSION );
	}
}
