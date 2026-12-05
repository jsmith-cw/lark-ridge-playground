<?php
/**
 * Links in guide content that keep working on any copy of the site.
 *
 * Guides are stored as block content, so a link written as a full address
 * (https://lark-ridge.lndo.site/...) would break on Pantheon or in Playground,
 * where the site lives under a different address. Guides therefore link with
 * site-relative paths (`/wp-admin/edit.php?post_type=agent`,
 * `/find-an-agent/?q=minot`) and the reader resolves them against this site
 * when it shows the guide.
 *
 * Screens that need a post ID (one agent's editor, one page's editor) are
 * linked through Start here: `/wp-admin/admin.php?page=start-here&open=agent:karen-ostlie`
 * finds the post by its slug and redirects to its editor.
 *
 * @package SiteGuides
 */

namespace SiteGuides;

defined( 'ABSPATH' ) || exit;

final class Links {

	/**
	 * A site-relative path as a full URL on this site. Anything else is returned unchanged.
	 */
	public static function resolve( string $href ): string {
		if ( str_starts_with( $href, '/wp-admin/' ) ) {
			return admin_url( substr( $href, strlen( '/wp-admin/' ) ) );
		}
		if ( str_starts_with( $href, '/' ) && ! str_starts_with( $href, '//' ) ) {
			return home_url( $href );
		}
		return $href;
	}

	/**
	 * Resolves every site-relative link in rendered guide HTML.
	 */
	public static function resolve_html( string $html ): string {
		$tags = new \WP_HTML_Tag_Processor( $html );
		while ( $tags->next_tag( 'a' ) ) {
			$href = $tags->get_attribute( 'href' );
			if ( is_string( $href ) ) {
				$tags->set_attribute( 'href', self::resolve( $href ) );
			}
		}
		return $tags->get_updated_html();
	}

	/**
	 * The Start here link that opens a post's editor by slug, such as `agent:karen-ostlie`.
	 */
	public static function open( string $target ): string {
		return add_query_arg(
			array(
				'page' => StartHere::SLUG,
				'open' => $target,
			),
			admin_url( 'admin.php' )
		);
	}

	/**
	 * Where an `open` target leads, or null when its post doesn't exist (yet).
	 */
	public static function open_target( string $target ): ?string {
		[ $type, $slug ] = array_pad( explode( ':', $target, 2 ), 2, '' );
		$slug            = sanitize_title( $slug );
		if ( '' === $slug ) {
			return null;
		}

		if ( 'page' === $type ) {
			$post = get_page_by_path( $slug, OBJECT, 'page' );
		} elseif ( 'agent' === $type && post_type_exists( 'agent' ) ) {
			$found = get_posts(
				array(
					'post_type'      => 'agent',
					'name'           => $slug,
					'post_status'    => array( 'publish', 'draft', 'pending', 'private', 'future' ),
					'posts_per_page' => 1,
				)
			);
			$post  = $found[0] ?? null;
		} else {
			$post = null;
		}

		if ( ! $post instanceof \WP_Post || ! current_user_can( 'edit_post', $post->ID ) ) {
			return null;
		}
		return get_edit_post_link( $post->ID, 'raw' );
	}
}
