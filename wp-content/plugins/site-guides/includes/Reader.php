<?php
/**
 * Reads a guide in wp-admin: Start here > a guide (admin.php?page=start-here&guide=<slug>).
 *
 * Guides have no public page, so this is where they are read. The guide's
 * blocks render as they would on a page, with site-relative links resolved
 * against this site (see Links), followed by a link to edit it and the next
 * guide.
 *
 * @package SiteGuides
 */

namespace SiteGuides;

defined( 'ABSPATH' ) || exit;

final class Reader {

	public static function url( \WP_Post $guide ): string {
		return StartHere::url( array( 'guide' => $guide->post_name ) );
	}

	/**
	 * A guide by slug. Published only, unless the current user can edit it.
	 */
	public static function find( string $slug ): ?\WP_Post {
		$found = get_posts(
			array(
				'post_type'      => PostType::NAME,
				'name'           => $slug,
				'post_status'    => array( 'publish', 'draft', 'pending', 'private', 'future' ),
				'posts_per_page' => 1,
			)
		);
		$guide = $found[0] ?? null;
		if ( ! $guide ) {
			return null;
		}
		if ( 'publish' !== $guide->post_status && ! current_user_can( 'edit_post', $guide->ID ) ) {
			return null;
		}
		return $guide;
	}

	/**
	 * Puts the guide's title in the browser tab while it's being read.
	 */
	public static function admin_title( string $title ): string {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Display only.
		$guide = isset( $_GET['guide'] ) ? self::find( sanitize_title( wp_unslash( $_GET['guide'] ) ) ) : null;
		if ( ! $guide ) {
			return $title;
		}
		/* translators: 1: guide title, 2: site name. */
		return sprintf( __( '%1$s ‹ Guides ‹ %2$s', 'site-guides' ), get_the_title( $guide ), get_bloginfo( 'name' ) );
	}

	public static function render( string $slug ): void {
		$guide = self::find( $slug );
		?>
		<div class="wrap site-guides site-guides-reader">
			<p class="site-guides-back">
				<a href="<?php echo esc_url( StartHere::url() ); ?>"><?php esc_html_e( 'Start here', 'site-guides' ); ?></a>
				<span aria-hidden="true">/</span>
				<a href="<?php echo esc_url( StartHere::url() . '#guides' ); ?>"><?php esc_html_e( 'Guides', 'site-guides' ); ?></a>
			</p>
			<?php if ( ! $guide ) : ?>
				<h1><?php esc_html_e( 'Guide not found', 'site-guides' ); ?></h1>
				<p><?php esc_html_e( 'This guide may have been renamed or moved to the trash.', 'site-guides' ); ?></p>
				<p><a class="button" href="<?php echo esc_url( StartHere::url() . '#guides' ); ?>"><?php esc_html_e( 'See all guides', 'site-guides' ); ?></a></p>
			<?php else : ?>
				<?php self::article( $guide ); ?>
			<?php endif; ?>
		</div>
		<?php
	}

	private static function article( \WP_Post $guide ): void {
		?>
			<h1><?php echo esc_html( get_the_title( $guide ) ); ?></h1>
			<?php if ( 'publish' !== $guide->post_status ) : ?>
				<div class="notice notice-info inline"><p><?php esc_html_e( 'Not published yet, so it isn’t listed on Start here. Only people who can edit guides see it.', 'site-guides' ); ?></p></div>
			<?php endif; ?>
			<?php if ( has_excerpt( $guide ) ) : ?>
				<p class="site-guides-lead"><?php echo esc_html( get_the_excerpt( $guide ) ); ?></p>
			<?php endif; ?>

			<div class="site-guides-article">
				<?php echo self::content( $guide ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Post content, rendered as on the front end. ?>
			</div>

			<div class="site-guides-reader-footer">
				<?php $next = self::next( $guide ); ?>
				<?php if ( $next ) : ?>
					<p>
						<?php esc_html_e( 'Next guide:', 'site-guides' ); ?>
						<a href="<?php echo esc_url( self::url( $next ) ); ?>"><?php echo esc_html( get_the_title( $next ) ); ?></a>
					</p>
				<?php endif; ?>
				<?php if ( current_user_can( 'edit_post', $guide->ID ) ) : ?>
					<p>
						<a class="button" href="<?php echo esc_url( (string) get_edit_post_link( $guide->ID ) ); ?>"><?php esc_html_e( 'Edit this guide', 'site-guides' ); ?></a>
						<span class="description"><?php esc_html_e( 'Guides are written in the block editor, like any page.', 'site-guides' ); ?></span>
					</p>
				<?php endif; ?>
			</div>
		<?php
	}

	/**
	 * The guide's blocks as HTML, with site-relative links pointing at this site.
	 */
	private static function content( \WP_Post $guide ): string {
		$html = do_blocks( $guide->post_content );
		$html = wptexturize( $html );
		return Links::resolve_html( $html );
	}

	private static function next( \WP_Post $guide ): ?\WP_Post {
		$guides = PostType::published();
		foreach ( $guides as $index => $candidate ) {
			if ( $candidate->ID === $guide->ID ) {
				return $guides[ $index + 1 ] ?? null;
			}
		}
		return null;
	}
}
