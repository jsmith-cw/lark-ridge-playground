<?php
/**
 * The review copy a review link opens, for people without a login.
 *
 * @package AgentDirectory
 */

namespace AgentDirectory\Review;

use WP_Post;

defined( 'ABSPATH' ) || exit;

/**
 * A review link is the home URL with `?review_key=<token>`. When the token
 * matches a draft whose link still works, the request is rewritten to show
 * that one draft through the normal theme templates, so reviewers see the page
 * as it will look, with a "Review copy, not published" banner on top. The
 * draft is never public otherwise: WP_Query only lets an unpublished post
 * through here because the status is named in the query vars.
 *
 * A query var (not a pretty path) works with any permalink setting and in
 * WordPress Playground, and needs no rewrite flush.
 *
 * The review copy is not indexed, not cached, and sends no referrer, so the
 * token doesn't leak to sites the page links to.
 */
final class ShareView {

	public const QUERY_VAR = 'review_key';

	/** The draft being shown, once the token checks out. */
	private static ?WP_Post $post = null;

	/** Why the link didn't work: 'off', 'expired' or 'published'. */
	private static string $problem = '';

	/** The post behind a link that no longer works, when it still exists. */
	private static ?WP_Post $stale = null;

	public static function register(): void {
		add_filter( 'query_vars', array( self::class, 'query_vars' ) );
		add_filter( 'request', array( self::class, 'route' ) );
		// Before core's redirect_canonical (10) and the finder's 404 handler (20).
		add_action( 'template_redirect', array( self::class, 'prepare' ), 0 );
	}

	/**
	 * Whether this request is a working review link showing that post. Lets
	 * code that hides drafts from visitors (such as the agent data bindings)
	 * show the draft the link was made for.
	 */
	public static function serving( int $post_id ): bool {
		return null !== self::$post && self::$post->ID === $post_id && '' === self::$problem;
	}

	public static function query_vars( array $vars ): array {
		$vars[] = self::QUERY_VAR;
		return $vars;
	}

	/**
	 * Points the main query at the draft when the review link works.
	 *
	 * @param array $vars Parsed query vars.
	 */
	public static function route( array $vars ): array {
		if ( empty( $vars[ self::QUERY_VAR ] ) || ! is_string( $vars[ self::QUERY_VAR ] ) ) {
			return $vars;
		}
		$token = strtolower( $vars[ self::QUERY_VAR ] );
		$post  = ReviewState::find_by_token( $token );
		if ( ! $post ) {
			self::$problem = 'off';
			return $vars;
		}
		$problem = ReviewState::link_problem( $post );
		if ( '' !== $problem ) {
			self::$problem = $problem;
			self::$stale   = $post;
			return $vars;
		}

		self::$post = $post;
		$id_var     = 'page' === $post->post_type ? 'page_id' : 'p';
		return array(
			$id_var           => $post->ID,
			'post_type'       => $post->post_type,
			'post_status'     => ReviewState::OPEN_STATUSES,
			self::QUERY_VAR   => $token,
		);
	}

	public static function prepare(): void {
		if ( '' !== self::$problem ) {
			self::refuse();
		}
		if ( ! self::$post ) {
			return;
		}
		if ( get_queried_object_id() !== self::$post->ID ) {
			self::$problem = 'off';
			self::refuse();
		}

		nocache_headers();
		header( 'X-Robots-Tag: noindex, nofollow' );
		header( 'Referrer-Policy: no-referrer' );

		remove_action( 'template_redirect', 'redirect_canonical' );
		remove_action( 'wp_head', 'rel_canonical' );
		remove_action( 'wp_head', 'wp_shortlink_wp_head', 10 );
		remove_action( 'template_redirect', 'wp_shortlink_header', 11 );
		add_filter( 'wp_robots', array( self::class, 'robots' ) );
		add_filter( 'body_class', array( self::class, 'body_class' ) );
		add_filter( 'document_title_parts', array( self::class, 'title' ) );
		add_action( 'wp_enqueue_scripts', array( self::class, 'styles' ) );
		add_action( 'wp_body_open', array( self::class, 'banner' ), 0 );
	}

	/** A plain page that says the link no longer works, and why when we know. */
	private static function refuse(): void {
		$messages = array(
			'expired'   => __( 'This review link has expired. Ask the person who sent it for a new one.', 'agent-directory' ),
			'published' => __( 'This page has been published, so its review link no longer works.', 'agent-directory' ),
			'off'       => __( 'This review link no longer works. It may have been turned off or replaced with a new one. Ask the person who sent it for a new link.', 'agent-directory' ),
		);
		$message = '<h1>' . esc_html__( 'Review link not available', 'agent-directory' ) . '</h1>';
		$message .= '<p>' . esc_html( $messages[ self::$problem ] ?? $messages['off'] ) . '</p>';

		if ( 'published' === self::$problem && self::$stale && 'publish' === self::$stale->post_status ) {
			$message .= '<p><a href="' . esc_url( get_permalink( self::$stale ) ) . '">' . esc_html__( 'See the published page', 'agent-directory' ) . '</a></p>';
		}

		nocache_headers();
		header( 'X-Robots-Tag: noindex, nofollow' );
		wp_die(
			wp_kses_post( $message ),
			esc_html__( 'Review link not available', 'agent-directory' ),
			array( 'response' => 410 )
		);
	}

	/**
	 * Same as the X-Robots-Tag header: not indexed, links not followed.
	 *
	 * @param array $robots Robots directives.
	 */
	public static function robots( array $robots ): array {
		return array(
			'noindex'  => true,
			'nofollow' => true,
		);
	}

	public static function body_class( array $classes ): array {
		$classes[] = 'is-review-copy';
		return $classes;
	}

	/**
	 * Starts the browser tab title with "Review copy" so it is never mistaken for the live page.
	 *
	 * @param array $parts Title parts.
	 */
	public static function title( array $parts ): array {
		/* translators: %s: page title. */
		$parts['title'] = sprintf( __( 'Review copy: %s', 'agent-directory' ), $parts['title'] ?? '' );
		return $parts;
	}

	public static function styles(): void {
		wp_register_style( 'agent-directory-review-banner', false, array(), \AgentDirectory\VERSION );
		wp_enqueue_style( 'agent-directory-review-banner' );
		wp_add_inline_style(
			'agent-directory-review-banner',
			// Sticky only where there is room for it; on phones it would cover a third of the screen.
			'.agent-directory-review-banner{'
			. 'background:var(--wp--preset--color--accent-2);color:var(--wp--preset--color--contrast);'
			. 'border-bottom:3px solid var(--wp--preset--color--contrast);'
			. 'font-family:var(--wp--preset--font-family--body);font-size:var(--wp--preset--font-size--small);line-height:1.5;'
			. 'padding:var(--wp--preset--spacing--30) var(--wp--preset--spacing--40)}'
			. '.agent-directory-review-banner__inner{max-width:var(--wp--style--global--wide-size,75rem);margin:0 auto;display:flex;flex-wrap:wrap;gap:var(--wp--preset--spacing--20) var(--wp--preset--spacing--40);align-items:baseline}'
			. '.agent-directory-review-banner p{margin:0}'
			. '.agent-directory-review-banner__title{font-weight:700;font-size:var(--wp--preset--font-size--medium)}'
			. '.agent-directory-review-banner a{color:inherit;text-decoration:underline}'
			. '@media (min-width:782px){.agent-directory-review-banner{position:sticky;top:var(--wp-admin--admin-bar--height,0);z-index:100}}'
		);
	}

	/** The banner across the top of every review copy. */
	public static function banner(): void {
		$post  = self::$post;
		$ready = ReviewState::ready_summary( $post );
		$kind  = 'page' === $post->post_type ? __( 'page', 'agent-directory' ) : __( 'agent profile', 'agent-directory' );

		$details = array(
			sprintf(
				/* translators: %s: "page" or "agent profile". */
				__( 'This %s is a draft shared for review. Site visitors can’t see it; only people with this link can.', 'agent-directory' ),
				$kind
			),
		);
		if ( $ready ) {
			$details[] = sprintf(
				/* translators: 1: person's name, 2: date and time. */
				__( 'Marked ready for review by %1$s on %2$s.', 'agent-directory' ),
				$ready['by'],
				$ready['at']
			);
		}
		$details[] = sprintf(
			/* translators: %s: date. */
			__( 'The link stops working on %s, or as soon as this is published.', 'agent-directory' ),
			ReviewState::expires_display( $post )
		);
		?>
		<div class="agent-directory-review-banner" role="region" aria-label="<?php esc_attr_e( 'Review copy', 'agent-directory' ); ?>">
			<div class="agent-directory-review-banner__inner">
				<p class="agent-directory-review-banner__title"><?php esc_html_e( 'Review copy, not published', 'agent-directory' ); ?></p>
				<p><?php echo esc_html( implode( ' ', $details ) ); ?></p>
				<p><a href="<?php echo esc_url( get_edit_post_link( $post->ID, 'url' ) ?? admin_url( 'post.php?post=' . $post->ID . '&action=edit' ) ); ?>"><?php echo esc_html( sprintf( /* translators: %s: site name. */ __( 'Have a %s login? Leave notes in the editor', 'agent-directory' ), get_bloginfo( 'name' ) ) ); ?></a></p>
			</div>
		</div>
		<?php
	}
}
