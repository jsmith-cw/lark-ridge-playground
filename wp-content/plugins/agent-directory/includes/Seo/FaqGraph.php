<?php
/**
 * Structured data for the question lists on a page.
 *
 * @package AgentDirectory
 */

namespace AgentDirectory\Seo;

use AgentDirectory\PostType;
use AgentDirectory\Routing\Departed;

defined( 'ABSPATH' ) || exit;

/**
 * Prints schema.org FAQPage JSON-LD for a page that shows questions and
 * answers: the theme's Questions and answers section, the farm hub's
 * questions, or an agent's Questions for this agent. All three are core
 * Accordion blocks, so this reads every Accordion item the page renders: the
 * heading is the question, the panel is the answer, both as plain text.
 * Every question list on the page goes into one FAQPage, printed once.
 *
 * The questions come from the rendered blocks, not from the saved content, so
 * the markup matches what visitors see: a list placed through a synced
 * pattern or a template counts, and a block that prints nothing doesn't.
 * Block themes render the whole template before wp_head, but classic themes
 * render content after it, so this prints in wp_footer, which is right for both.
 *
 * Only on published pages that search engines may index: nothing on drafts,
 * review links, password-protected pages, noindex pages (finder searches)
 * or a departed agent's profile, the same rules as AgentGraph.
 *
 * Search engines show FAQ rich results (the questions under the search result)
 * for only a few kinds of sites today, such as government and health sites.
 * The markup still tells search engines, and the AI tools built on them,
 * which questions the page answers and what the answers are.
 *
 * On this site Accordion is used only for question lists. If a real build
 * uses it for other content, limit this to the question sections, for
 * example by the patternName core saves on a placed section.
 */
final class FaqGraph {

	/**
	 * Questions rendered so far in this request.
	 *
	 * @var array<string, string> Question => answer.
	 */
	private static array $questions = array();

	public static function register(): void {
		add_filter( 'render_block_core/accordion-item', array( self::class, 'collect' ), 10, 1 );
		add_action( 'wp_footer', array( self::class, 'output' ), 20 );
	}

	/**
	 * Notes one rendered Accordion item's question and answer. Returns the
	 * block unchanged.
	 *
	 * @param string $content Rendered Accordion item.
	 */
	public static function collect( $content ): string {
		$content = (string) $content;
		// The heading holds the question; its +/× icon is aria-hidden, so it's left out like a screen reader leaves it out.
		if ( ! preg_match( '#<(h[1-6])\b[^>]*\bwp-block-accordion-heading\b[^>]*>(.*?)</\1>#s', $content, $heading, PREG_OFFSET_CAPTURE ) ) {
			return $content;
		}
		$question = self::text( preg_replace( '#<span\b[^>]*aria-hidden="true"[^>]*>.*?</span>#s', '', $heading[2][0] ) );
		// Everything after the heading is the answer panel.
		$answer = self::text( substr( $content, $heading[0][1] + strlen( $heading[0][0] ) ) );
		if ( '' !== $question && '' !== $answer && ! isset( self::$questions[ $question ] ) ) {
			self::$questions[ $question ] = $answer;
		}
		return $content;
	}

	public static function output(): void {
		if ( ! self::$questions || ! self::is_indexable_page() ) {
			return;
		}
		$entities = array();
		foreach ( self::$questions as $question => $answer ) {
			$entities[] = array(
				'@type'          => 'Question',
				'name'           => $question,
				'acceptedAnswer' => array(
					'@type' => 'Answer',
					'text'  => $answer,
				),
			);
		}
		// JSON_HEX_TAG writes < and > as < and >, so no value can close the script tag.
		printf(
			"<script type=\"application/ld+json\">%s</script>\n",
			wp_json_encode(
				array(
					'@context'   => 'https://schema.org',
					'@type'      => 'FAQPage',
					'url'        => (string) wp_get_canonical_url( get_queried_object_id() ),
					'mainEntity' => $entities,
				),
				JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG
			)
		);
	}

	/**
	 * A published page or profile that search engines may index.
	 */
	private static function is_indexable_page(): bool {
		if ( ! is_singular() ) {
			return false;
		}
		$post = get_queried_object();
		if ( ! $post instanceof \WP_Post || 'publish' !== $post->post_status || post_password_required( $post ) ) {
			return false;
		}
		if ( PostType::NAME === $post->post_type && Departed::is_departed( $post->ID ) ) {
			return false;
		}
		// The same robots rules the page prints (core's, finder searches, review links, departed agents).
		$robots = (array) apply_filters( 'wp_robots', array() );
		return empty( $robots['noindex'] );
	}

	/**
	 * Plain text from rendered HTML, on one line.
	 */
	private static function text( string $html ): string {
		$text = html_entity_decode( wp_strip_all_tags( $html ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
		return trim( (string) preg_replace( '/[\s\x{00A0}]+/u', ' ', $text ) );
	}
}
