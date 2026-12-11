<?php
/**
 * Lark Ridge theme setup.
 *
 * Most of the design lives in theme.json and the style variations in styles/.
 * This file only does what theme.json can't: hero block styles, pattern
 * categories, a focused inserter, and a marked slot for the agent finder block.
 *
 * @package lark-ridge
 */

namespace LarkRidge;

defined( 'ABSPATH' ) || exit;

const VERSION = '0.2.4';

/**
 * Theme supports and the shared stylesheet for front end and editor.
 */
function setup(): void {
	add_editor_style( 'assets/css/theme.css' );

	// Keep the inserter to Lark Ridge's own patterns. Core and remote
	// directory patterns don't match the design and crowd out the starters.
	remove_theme_support( 'core-block-patterns' );
}
add_action( 'after_setup_theme', __NAMESPACE__ . '\setup' );

add_filter( 'should_load_remote_block_patterns', '__return_false' );

/**
 * No users sitemap: author archives aren't part of this site, and the list
 * would publish login names.
 */
add_filter(
	'wp_sitemaps_add_provider',
	static fn( $provider, $name ) => 'users' === $name ? false : $provider,
	10,
	2
);

/**
 * Front-end stylesheet (the editor gets the same file through add_editor_style).
 */
function enqueue_assets(): void {
	wp_enqueue_style(
		'lark-ridge',
		get_theme_file_uri( 'assets/css/theme.css' ),
		array(),
		VERSION
	);
}
add_action( 'wp_enqueue_scripts', __NAMESPACE__ . '\enqueue_assets' );

/**
 * Page editor only: switch a new page to the Landing page template when a
 * marketer picks one of the starter layouts (see the script for why).
 */
function enqueue_editor_assets(): void {
	$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
	if ( ! $screen || 'post' !== $screen->base || 'page' !== $screen->post_type ) {
		return;
	}

	wp_enqueue_script(
		'lark-ridge-starter-template',
		get_theme_file_uri( 'assets/js/starter-template.js' ),
		array( 'wp-blocks', 'wp-block-editor', 'wp-data', 'wp-editor', 'wp-i18n', 'wp-notices' ),
		VERSION,
		true
	);
	wp_set_script_translations( 'lark-ridge-starter-template', 'lark-ridge' );
}
add_action( 'enqueue_block_editor_assets', __NAMESPACE__ . '\enqueue_editor_assets' );

/**
 * Every block editor (pages, posts, agents, the Site Editor): the
 * "Background shapes" dropdown for Group blocks (see the script for how
 * it stores the choice).
 */
function enqueue_background_shapes_control(): void {
	wp_enqueue_script(
		'lark-ridge-background-shapes',
		get_theme_file_uri( 'assets/js/background-shapes.js' ),
		array( 'wp-hooks', 'wp-compose', 'wp-block-editor', 'wp-components', 'wp-element', 'wp-i18n' ),
		VERSION,
		true
	);
	wp_set_script_translations( 'lark-ridge-background-shapes', 'lark-ridge' );
}
add_action( 'enqueue_block_editor_assets', __NAMESPACE__ . '\enqueue_background_shapes_control' );

/**
 * Every block editor: the "Map lines" dropdown for Group blocks, below
 * Background shapes (see the script for how it stores the choice).
 */
function enqueue_map_lines_control(): void {
	wp_enqueue_script(
		'lark-ridge-map-lines',
		get_theme_file_uri( 'assets/js/map-lines.js' ),
		array( 'wp-hooks', 'wp-compose', 'wp-block-editor', 'wp-components', 'wp-element', 'wp-i18n' ),
		VERSION,
		true
	);
	wp_set_script_translations( 'lark-ridge-map-lines', 'lark-ridge' );
}
add_action( 'enqueue_block_editor_assets', __NAMESPACE__ . '\enqueue_map_lines_control' );

/**
 * Plain-language descriptions for the page templates, shown where a marketer
 * picks or browses templates. Custom templates have no description field in
 * theme.json, so they are added here.
 *
 * @param \WP_Block_Template[]|\WP_Block_Template|null $templates One template or a list.
 * @return \WP_Block_Template[]|\WP_Block_Template|null
 */
function describe_templates( $templates ) {
	$descriptions = array(
		'page'               => __( 'The standard page: the page title at the top, then your content. Use it for plain pages such as About or Contact.', 'lark-ridge' ),
		'page-landing'       => __( 'No page title at the top, because the hero holds it. Use it for pages built from a starter layout. New pages switch to it on their own when you pick a starter.', 'lark-ridge' ),
		'page-find-an-agent' => __( 'The agent finder page: no page title at the top, because the page content starts with its own title tile, with the agent finder docked on its bottom edge.', 'lark-ridge' ),
	);

	$list = is_array( $templates ) ? $templates : array( $templates );
	foreach ( $list as $template ) {
		if ( $template instanceof \WP_Block_Template
			&& 'wp_template' === $template->type
			&& get_stylesheet() === $template->theme
			&& isset( $descriptions[ $template->slug ] ) ) {
			$template->description = $descriptions[ $template->slug ];
		}
	}
	return $templates;
}
add_filter( 'get_block_templates', __NAMESPACE__ . '\describe_templates' );
add_filter( 'get_block_template', __NAMESPACE__ . '\describe_templates' );
add_filter( 'get_block_file_template', __NAMESPACE__ . '\describe_templates' );

/**
 * Hero styles on the Cover block. A marketer switches between them with one
 * click in the block's Styles panel. The CSS loads only on pages that use a
 * Cover block, in the editor and on the front end.
 */
function register_block_styles(): void {
	// Labels and descriptions are the help text a marketer chooses by. Core's
	// Styles panel shows the label; the description is stored with the style
	// in the block styles registry so in-site guides can show it too.
	$hero_styles = array(
		'hero-split'      => array(
			'label'       => __( 'Split', 'lark-ridge' ),
			'description' => __( 'Words on one side, the image on the other. A good choice for most pages.', 'lark-ridge' ),
			// The default style, so core's own "Default" entry doesn't show.
			'is_default'  => true,
		),
		'hero-field-band' => array(
			'label'       => __( 'Field band', 'lark-ridge' ),
			'description' => __( 'A full band of color with field rows along the bottom, and no image. Use it when you don\'t have a strong photo.', 'lark-ridge' ),
		),
		'hero-plain'      => array(
			'label'       => __( 'Plain', 'lark-ridge' ),
			'description' => __( 'Just the words, on the page color. Use it for simple pages, or when the message should stand on its own.', 'lark-ridge' ),
		),
		'hero-photo'      => array(
			'label'       => __( 'Photo', 'lark-ridge' ),
			'description' => __( 'Your photo fills the whole hero, with the words over a dark shade. Use it when you have a wide, good-quality photo, such as for a campaign.', 'lark-ridge' ),
		),
	);

	foreach ( $hero_styles as $name => $style ) {
		register_block_style(
			'core/cover',
			array(
				'name'        => $name,
				'label'       => $style['label'],
				'description' => $style['description'],
				'is_default'  => $style['is_default'] ?? false,
			)
		);
	}

	// Third button style, beside core's Fill and Outline: a quieter action next
	// to the main button. Looks live in theme.json (variations.text) and
	// assets/css/theme.css (hover).
	register_block_style(
		'core/button',
		array(
			'name'        => 'text',
			'label'       => __( 'Text link', 'lark-ridge' ),
			'description' => __( 'Looks like a link, with the same size as a button. Use it for a secondary action such as calling or emailing, so the main button stands out.', 'lark-ridge' ),
		)
	);

	// A section style beside the Soft band and Dark band (styles/blocks/), in
	// PHP because it draws with ::before and joins the hero above it, which
	// a JSON style can't express. Looks live in assets/css/theme.css.
	register_block_style(
		'core/group',
		array(
			'name'        => 'soft-panel',
			'label'       => __( 'Soft panel', 'lark-ridge' ),
			'description' => __( 'A rounded pale panel behind the top of this section. Right under a Split or Plain hero, the hero joins the panel, so the two read as one shape. Use it for the first section under the hero.', 'lark-ridge' ),
		)
	);

	// The Agent finder (agent-directory plugin) right after a filled tile,
	// such as the Find an agent page's title tile. Looks live in
	// assets/css/theme.css.
	register_block_style(
		'agent-directory/finder',
		array(
			'name'        => 'docked',
			'label'       => __( 'Docked', 'lark-ridge' ),
			'description' => __( 'The search sits on the bottom edge of the filled tile above it, as a white card, so the two read as one. Use it when the finder comes right after a Deep, Warm or Bright tile, such as the page\'s title tile.', 'lark-ridge' ),
		)
	);

	register_block_style(
		'core/site-title',
		array(
			'name'        => 'wordmark',
			'label'       => __( 'Wordmark', 'lark-ridge' ),
			'description' => __( 'Shows the site title like a logo: the last word sits on its own line beneath the rest, smaller and spaced out.', 'lark-ridge' ),
		)
	);

	wp_enqueue_block_style(
		'core/cover',
		array(
			'handle' => 'lark-ridge-hero',
			'src'    => get_theme_file_uri( 'assets/css/hero.css' ),
			'path'   => get_theme_file_path( 'assets/css/hero.css' ),
			'ver'    => VERSION,
		)
	);
}
add_action( 'init', __NAMESPACE__ . '\register_block_styles' );

/**
 * Wordmark style for the Site Title block: wrap the last word of the title
 * in its own span so CSS can set it beneath the rest ("Lark Ridge" over
 * "Insurance"). The text still comes from Settings > General, and the
 * link's text, and so its accessible name, is unchanged.
 *
 * @param string $content Rendered block.
 * @param array  $block   Parsed block.
 * @return string
 */
function site_title_wordmark( string $content, array $block ): string {
	if ( ! str_contains( $block['attrs']['className'] ?? '', 'is-style-wordmark' ) ) {
		return $content;
	}

	return preg_replace_callback(
		'#(<a\b[^>]*>)([^<]+)(</a>)#',
		static function ( array $m ): string {
			$title = trim( $m[2] );
			$split = strrpos( $title, ' ' );
			if ( false === $split ) {
				return $m[0];
			}
			return $m[1]
				. '<span class="lark-ridge-wordmark__name">' . substr( $title, 0, $split ) . '</span> '
				. '<span class="lark-ridge-wordmark__last">' . substr( $title, $split + 1 ) . '</span>'
				. $m[3];
		},
		$content,
		1
	) ?? $content;
}
add_filter( 'render_block_core/site-title', __NAMESPACE__ . '\site_title_wordmark', 10, 2 );

/**
 * Pattern categories so starters and sections are easy to find.
 */
function register_pattern_categories(): void {
	register_block_pattern_category(
		'lark-ridge-pages',
		array(
			'label'       => __( 'Lark Ridge pages', 'lark-ridge' ),
			'description' => __( 'Starting layouts for a whole page.', 'lark-ridge' ),
		)
	);
	register_block_pattern_category(
		'lark-ridge-sections',
		array(
			'label'       => __( 'Lark Ridge sections', 'lark-ridge' ),
			'description' => __( 'Sections to add to any page.', 'lark-ridge' ),
		)
	);
	// Holds the Affiliation disclosure synced pattern (see below). Core lists
	// a synced pattern under a registered category when its
	// wp_pattern_category term has the same slug.
	register_block_pattern_category(
		DISCLOSURES_CATEGORY,
		array(
			'label'       => __( 'Disclosures', 'lark-ridge' ),
			'description' => __( 'Required wording that appears across the site, such as the affiliation disclosure in the footer.', 'lark-ridge' ),
		)
	);
}
add_action( 'init', __NAMESPACE__ . '\register_pattern_categories', 9 );

/*
 * Affiliation disclosure: one synced pattern (a wp_block post), shown in the
 * footer on every page. Editing it once under Appearance > Editor > Patterns
 * changes it everywhere, and it can also be placed on any page from the
 * inserter, under Disclosures.
 *
 * A synced pattern's post ID differs per site, so the footer can't name it.
 * Instead parts/footer.html places the theme pattern
 * lark-ridge/affiliation-disclosure, whose file looks the post up by its
 * fixed slug and prints a reference to it. Core includes a pattern file when
 * its content is first needed in a request, so the lookup runs on the front
 * end and when the Site Editor loads the footer (which shows the synced
 * pattern itself, ready to edit).
 *
 * The post is created by `wp agents setup-pages` (agent-directory plugin), on
 * its agent_directory_setup_pages hook. Until then the footer shows no
 * disclosure: the wording lives only in the post, so there is never a
 * second copy in code to fall out of step with what was approved.
 */

/** The synced pattern's post slug, which never changes when it's renamed or edited. */
const AFFILIATION_DISCLOSURE_SLUG = 'affiliation-disclosure';

/** Pattern category for site-wide required wording. */
const DISCLOSURES_CATEGORY = 'lark-ridge-disclosures';

/**
 * The published Affiliation disclosure synced pattern's ID, or 0 if there isn't one.
 */
function affiliation_disclosure_id(): int {
	$ids = get_posts(
		array(
			'post_type'      => 'wp_block',
			'name'           => AFFILIATION_DISCLOSURE_SLUG,
			'post_status'    => 'publish',
			'posts_per_page' => 1,
			'fields'         => 'ids',
			'no_found_rows'  => true,
		)
	);
	return $ids ? (int) $ids[0] : 0;
}

/**
 * Creates the Affiliation disclosure synced pattern if the site has none, filed
 * under Disclosures. Never changes or restores an existing one, including one
 * in the trash, so edits made on the site always stand.
 *
 * Runs on agent_directory_setup_pages, fired by `wp agents setup-pages`.
 */
function ensure_affiliation_disclosure(): void {
	$existing = get_posts(
		array(
			'post_type'      => 'wp_block',
			'name'           => AFFILIATION_DISCLOSURE_SLUG,
			'post_status'    => array( 'publish', 'draft', 'pending', 'private', 'future', 'trash' ),
			'posts_per_page' => 1,
			'no_found_rows'  => true,
		)
	);
	if ( $existing ) {
		$message = 'trash' === $existing[0]->post_status
			/* translators: %d: post ID. */
			? sprintf( __( 'The Affiliation disclosure pattern (ID %d) is in the trash, so the footer shows none. Restore it under Appearance > Editor > Patterns.', 'lark-ridge' ), $existing[0]->ID )
			/* translators: %d: post ID. */
			: sprintf( __( 'The Affiliation disclosure pattern already exists (ID %d). Left unchanged.', 'lark-ridge' ), $existing[0]->ID );
		setup_log( $message, 'trash' === $existing[0]->post_status );
		return;
	}

	// Fictional wording for the concept demo, standing in for an insurer's required disclosure.
	$text    = __( 'Lark Ridge Insurance is owned by its members through the Lark Ridge Growers Association. Some coverage requires association membership.', 'lark-ridge' );
	$content = '<!-- wp:paragraph {"metadata":{"name":"' . esc_attr__( 'Affiliation disclosure', 'lark-ridge' ) . '"},"className":"is-style-muted","fontSize":"small"} -->' . "\n"
		. '<p class="is-style-muted has-small-font-size">' . esc_html( $text ) . '</p>' . "\n"
		. '<!-- /wp:paragraph -->';

	// WP-CLI runs without unfiltered_html, and kses would alter the block comment.
	$kses = false !== has_filter( 'content_save_pre', 'wp_filter_post_kses' );
	if ( $kses ) {
		kses_remove_filters();
	}
	try {
		$id = wp_insert_post(
			wp_slash(
				array(
					'post_type'    => 'wp_block',
					'post_status'  => 'publish',
					'post_title'   => __( 'Affiliation disclosure', 'lark-ridge' ),
					'post_name'    => AFFILIATION_DISCLOSURE_SLUG,
					'post_content' => $content,
					// No wp_pattern_sync_status meta: core treats a pattern without it as synced.
				)
			),
			true
		);
	} finally {
		if ( $kses ) {
			kses_init_filters();
		}
	}
	if ( is_wp_error( $id ) ) {
		setup_log( $id->get_error_message(), true );
		return;
	}

	// The term's slug matches the registered category, so the inserter and
	// Site Editor list the pattern under Disclosures.
	if ( ! term_exists( DISCLOSURES_CATEGORY, 'wp_pattern_category' ) ) {
		wp_insert_term( __( 'Disclosures', 'lark-ridge' ), 'wp_pattern_category', array( 'slug' => DISCLOSURES_CATEGORY ) );
	}
	wp_set_object_terms( $id, DISCLOSURES_CATEGORY, 'wp_pattern_category' );

	/* translators: %d: post ID. */
	setup_log( sprintf( __( 'Created the Affiliation disclosure synced pattern (ID %d). The footer shows it on every page.', 'lark-ridge' ), $id ) );
}
add_action( 'agent_directory_setup_pages', __NAMESPACE__ . '\ensure_affiliation_disclosure', 10, 0 );

/**
 * A line in the setup command's output; nothing outside WP-CLI.
 */
function setup_log( string $message, bool $warn = false ): void {
	if ( defined( 'WP_CLI' ) && WP_CLI ) {
		$warn ? \WP_CLI::warning( $message ) : \WP_CLI::log( $message );
	}
}

/**
 * Lark Ridge sections as a section set (the Section Sets plugin), so an "Add a
 * section" box on a page offers them one click each, and a placed section
 * gets Previous and Next buttons to flip through the others. The starter
 * pages end with that box. A pattern a content manager files under Lark Ridge
 * sections in the Site Editor joins the set too. Without the plugin, nothing
 * changes.
 *
 * @param array $sets Sets declared so far.
 */
function declare_section_set( array $sets ): array {
	$sets['lark-ridge-sections'] = array(
		'title' => __( 'Add a section', 'lark-ridge' ),
	);
	return $sets;
}
add_filter( 'section_sets', __NAMESPACE__ . '\declare_section_set' );

/**
 * Marked slot for the agent finder.
 *
 * The finder page template and the front page place the agent-directory
 * finder block. Until that block is registered (it ships with the
 * agent-directory plugin), show a clearly labeled placeholder instead of
 * nothing, so the layout reads correctly during the build.
 *
 * @param string|null $pre_render Short-circuit output, or null to render normally.
 * @param array       $block      Parsed block.
 * @return string|null
 */
function finder_slot( $pre_render, array $block ) {
	if ( 'agent-directory/finder' !== ( $block['blockName'] ?? '' ) ) {
		return $pre_render;
	}
	if ( \WP_Block_Type_Registry::get_instance()->is_registered( 'agent-directory/finder' ) ) {
		return $pre_render;
	}

	return sprintf(
		'<div class="lark-ridge-slot" role="note"><strong>%1$s</strong><span>%2$s</span></div>',
		esc_html__( 'Agent finder goes here', 'lark-ridge' ),
		esc_html__( 'The finder block from the agent-directory plugin renders in this spot once the plugin is active.', 'lark-ridge' )
	);
}
add_filter( 'pre_render_block', __NAMESPACE__ . '\finder_slot', 10, 2 );
