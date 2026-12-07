<?php
/**
 * Profile section patterns: ready-made sections Marketing adds to About the agent.
 *
 * @package AgentDirectory
 */

namespace AgentDirectory\Enrichment;

use AgentDirectory\PostType;

defined( 'ABSPATH' ) || exit;

/**
 * Registers every file in the plugin's patterns/ folder as a pattern in the
 * "Profile sections" category, offered on agent profiles only.
 *
 * Files are registered in name order (01-quick-facts.php first), which is the
 * order the "Add to this profile" block shows them in.
 *
 * Each file starts with a header like a theme pattern's (Title, Slug,
 * Description, Keywords) and prints one wrapper group, so core inserts it as a
 * named, content-only section: text edits in place, and changing its layout
 * takes a double-click. The "Add to this profile" block lists this category.
 *
 * These live in a category of their own, not with the Agent header, because
 * core offers to swap a pattern for another one from the same category.
 *
 * The category is also a section set (the Section Sets plugin): the "Add to
 * this profile" box and the Previous and Next section buttons offer it, along
 * with any pattern a content manager files under Profile sections in the Site
 * Editor. Keep the slug: placed sections have it saved in their markup, and
 * the buttons find their set by it.
 */
final class ProfileSections {

	public const CATEGORY = 'agent-profile-sections';

	public static function register(): void {
		add_filter( 'section_sets', array( self::class, 'declare_set' ) );

		register_block_pattern_category(
			self::CATEGORY,
			array(
				'label'       => __( 'Profile sections', 'agent-directory' ),
				'description' => __( 'Sections Marketing can add to an agent profile, such as quick facts, client stories and questions.', 'agent-directory' ),
			)
		);

		$files = glob( \AgentDirectory\DIR . '/patterns/*.php' );
		foreach ( $files ? $files : array() as $file ) {
			$header = get_file_data(
				$file,
				array(
					'title'       => 'Title',
					'slug'        => 'Slug',
					'description' => 'Description',
					'keywords'    => 'Keywords',
				)
			);
			if ( '' === $header['slug'] || '' === $header['title'] ) {
				continue;
			}
			$content = self::render_file( $file );

			register_block_pattern(
				$header['slug'],
				array(
					'title'         => $header['title'],
					'description'   => $header['description'],
					'keywords'      => array_filter( array_map( 'trim', explode( ',', $header['keywords'] ) ) ),
					'categories'    => array( self::CATEGORY ),
					'postTypes'     => array( PostType::NAME ),
					// Previews at the theme's reading width, so their words stay legible in the
					// picker's small tiles; Wide sections show at full size once placed.
					'viewportWidth' => self::content_width(),
					'content'       => $content,
				)
			);
		}
	}

	/**
	 * Profile sections as a section set, offered by an "Add to this profile" box.
	 *
	 * @param array $sets Sets declared so far.
	 */
	public static function declare_set( array $sets ): array {
		$sets[ self::CATEGORY ] = array(
			'title'        => __( 'Add to this profile', 'agent-directory' ),
			'instructions' => __( 'Pick a section to add it above this box. This box shows only here in the editor, never on the live page.', 'agent-directory' ),
		);
		return $sets;
	}

	/**
	 * The theme's content size in pixels, read from theme.json so previews
	 * follow the theme when it changes.
	 */
	private static function content_width(): int {
		$value = (string) ( wp_get_global_settings( array( 'layout', 'contentSize' ) ) ?? '' );
		if ( ! preg_match( '/^([0-9.]+)(px|rem|em)$/', trim( $value ), $m ) ) {
			return 720;
		}
		return (int) round( 'px' === $m[2] ? (float) $m[1] : (float) $m[1] * 16 );
	}

	/**
	 * A pattern file's markup, included in a scope of its own.
	 */
	private static function render_file( string $file ): string {
		ob_start();
		include $file;
		return (string) ob_get_clean();
	}
}
