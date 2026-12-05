<?php
/**
 * No 404 guessing: unmatched short paths become a finder search.
 *
 * @package AgentDirectory
 */

namespace AgentDirectory\Routing;

use AgentDirectory\Plugin;

defined( 'ABSPATH' ) || exit;

/**
 * Out of the box, WordPress answers a 404 for /justin by redirecting to the
 * closest slug it can find, which might be /agents/justine-thorson: the wrong
 * agent. That guess is turned off here. Instead, a path that is one segment
 * (/justin) or an unknown agent slug (/agents/justin-b) goes to the finder
 * with the words as the search, so the visitor sees every match and picks.
 *
 * Runs after core's own template_redirect handlers, so canonical redirects and
 * old-slug redirects for renamed agents still win.
 */
final class NotFound {

	public static function register(): void {
		add_filter( 'do_redirect_guess_404_permalink', '__return_false' );
		add_action( 'template_redirect', array( self::class, 'redirect' ), 20 );
	}

	public static function redirect(): void {
		if ( ! is_404() || ! in_array( $_SERVER['REQUEST_METHOD'] ?? 'GET', array( 'GET', 'HEAD' ), true ) ) {
			return;
		}

		$query = self::query_for_path( self::request_path() );
		if ( null === $query ) {
			return;
		}

		wp_safe_redirect( Plugin::finder_url( $query ), 302, 'Agent Directory' );
		exit;
	}

	/**
	 * The search a 404 path should become, or null to leave it a 404.
	 *
	 * @param string $path Request path relative to the site root, without slashes at either end.
	 */
	public static function query_for_path( string $path ): ?string {
		$finder = trim( (string) wp_parse_url( Plugin::finder_url(), PHP_URL_PATH ), '/' );
		if ( '' === $path || $path === $finder ) {
			// Never redirect the finder to itself if its page doesn't exist yet.
			return null;
		}

		$segments = explode( '/', $path );

		if ( array( 'agents' ) === $segments ) {
			// The agent archive is off; the finder is the list of agents.
			return '';
		}

		if ( 1 === count( $segments ) ) {
			$term = $segments[0];
		} elseif ( 2 === count( $segments ) && 'agents' === $segments[0] ) {
			$term = $segments[1];
		} else {
			return null;
		}

		// Leave requests for files (favicon.ico, sitemap.xml) as plain 404s.
		if ( preg_match( '/\.[a-z0-9]{2,5}$/i', $term ) ) {
			return null;
		}

		$term = sanitize_text_field( str_replace( array( '-', '_', '+' ), ' ', rawurldecode( $term ) ) );
		$term = trim( preg_replace( '/\s+/', ' ', $term ) );

		return '' === $term ? null : mb_substr( $term, 0, 100 );
	}

	private static function request_path(): string {
		$path = (string) wp_parse_url( wp_unslash( $_SERVER['REQUEST_URI'] ?? '' ), PHP_URL_PATH ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Only compared and sanitized below.
		$home = (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH );
		if ( '' !== $home && '/' !== $home && str_starts_with( $path, $home ) ) {
			$path = substr( $path, strlen( $home ) );
		}
		return trim( $path, '/' );
	}
}
