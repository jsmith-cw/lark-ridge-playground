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
 */
final class ProfileSections {

	public const CATEGORY = 'agent-profile-sections';

	public static function register(): void {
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
					// About the agent is about this wide, so previews show the real proportions.
					'viewportWidth' => 720,
					'content'       => $content,
				)
			);
		}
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
