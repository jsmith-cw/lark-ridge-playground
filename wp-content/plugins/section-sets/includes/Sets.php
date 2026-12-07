<?php
/**
 * Section sets: which pattern categories the "Add a section" box can offer.
 *
 * @package SectionSets
 */

namespace SectionSets;

defined( 'ABSPATH' ) || exit;

/**
 * A set is a core pattern category, declared as a set with the `section_sets`
 * filter. Membership is core's own: a theme or plugin pattern joins with its
 * Categories header (or `categories` in register_block_pattern()), and a
 * content manager's pattern joins when they pick the category in Site Editor >
 * Patterns. Core saves that pick as a `wp_pattern_category` term with the
 * registered category's slug, so the editor lists it in the same category.
 *
 * Declaring a set, from a theme or plugin:
 *
 *     add_filter( 'section_sets', function ( array $sets ): array {
 *         $sets['my-category'] = array(
 *             'title'        => __( 'Add a section' ),        // The box's name in the inserter and on the page.
 *             'instructions' => __( 'Pick a section to add.' ), // Optional.
 *         );
 *         return $sets;
 *     } );
 *
 * Each set becomes a variation of the box block, so editors insert "Add to this
 * profile" (or the set's own title) in one click, already pointed at its set.
 * The category has to be registered; one that isn't is left out.
 */
final class Sets {

	public const BLOCK = 'section-sets/picker';

	public static function register(): void {
		add_action( 'init', array( self::class, 'register_block' ) );
		add_filter( 'get_block_type_variations', array( self::class, 'variations' ), 10, 2 );
		add_action( 'enqueue_block_editor_assets', array( self::class, 'editor_data' ) );
	}

	public static function register_block(): void {
		$manifest = DIR . '/build/blocks-manifest.php';
		if ( ! is_readable( $manifest ) ) {
			return;
		}
		wp_register_block_types_from_metadata_collection( DIR . '/build', $manifest );
	}

	/**
	 * Declared sets whose category is registered, keyed by category slug, each
	 * with its title, instructions and the category's own label.
	 *
	 * @return array<string, array{category: string, label: string, title: string, instructions: string}>
	 */
	public static function all(): array {
		$declared   = (array) apply_filters( 'section_sets', array() );
		$categories = \WP_Block_Pattern_Categories_Registry::get_instance();
		$sets       = array();
		foreach ( $declared as $slug => $args ) {
			$category = $categories->get_registered( (string) $slug );
			if ( ! $category ) {
				continue;
			}
			$args          = is_array( $args ) ? $args : array();
			$sets[ $slug ] = array(
				'category'     => (string) $slug,
				'label'        => (string) $category['label'],
				'title'        => (string) ( $args['title'] ?? __( 'Add a section', 'section-sets' ) ),
				'instructions' => (string) ( $args['instructions'] ?? __( 'Pick a section to add it above this box. This box shows only here in the editor, never on the live page.', 'section-sets' ) ),
			);
		}
		return $sets;
	}

	/**
	 * One block variation per set, so the inserter offers each set by its own
	 * title and the box on the page shows it.
	 *
	 * @param array          $variations Variations so far.
	 * @param \WP_Block_Type $block_type The block type.
	 */
	public static function variations( array $variations, $block_type ): array {
		if ( self::BLOCK !== $block_type->name ) {
			return $variations;
		}
		foreach ( self::all() as $set ) {
			$variations[] = array(
				'name'        => $set['category'],
				'title'       => $set['title'],
				/* translators: %s: pattern category label, such as "Profile sections". */
				'description' => sprintf( __( 'Offers the sections in %s, one click each. It shows only in the editor, never on the live page.', 'section-sets' ), $set['label'] ),
				'attributes'  => array( 'category' => $set['category'] ),
				'isActive'    => array( 'category' ),
				'scope'       => array( 'inserter', 'transform' ),
			);
		}
		return $variations;
	}

	/**
	 * The sets, for the box's "Sections from" menu and the Previous and Next
	 * buttons.
	 */
	public static function editor_data(): void {
		$handle = generate_block_asset_handle( self::BLOCK, 'editorScript' );
		if ( ! wp_script_is( $handle, 'registered' ) ) {
			return;
		}
		wp_add_inline_script(
			$handle,
			'window.sectionSets = ' . wp_json_encode( array_values( self::all() ) ) . ';',
			'before'
		);
	}

	/**
	 * Markup for a box pointed at a set, for code that writes post content
	 * (such as a sync). Empty when this plugin's block isn't registered, so
	 * content never gets a block the editor can't show.
	 */
	public static function markup( string $category ): string {
		if ( ! \WP_Block_Type_Registry::get_instance()->is_registered( self::BLOCK ) ) {
			return '';
		}
		return '<!-- wp:' . self::BLOCK . ' ' . serialize_block_attributes( array( 'category' => $category ) ) . ' /-->';
	}
}
