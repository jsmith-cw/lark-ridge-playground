<?php
/**
 * The blocks a new agent profile starts with.
 *
 * @package AgentDirectory
 */

namespace AgentDirectory\Sync;

use AgentDirectory\Bindings\AgentData;
use AgentDirectory\PostType;
use AgentDirectory\Source\AgentRecord;

defined( 'ABSPATH' ) || exit;

/**
 * Builds the starting post content for a new agent, in three sections:
 *
 * 1. Agent header (a soft band): the photo, name, title, office towns and
 *    lines of business in one row, then a contact bar across the wide width
 *    (phone and email as text links, Get a quote as the one filled button)
 *    that sits on the band's bottom edge.
 * 2. About the agent: an empty bio paragraph. Marketing adds the promotion,
 *    Google rating and Our team here. With nothing in it, the section prints
 *    nothing (see Enrichment::skip_empty_section()).
 * 3. Visit the office: the office map with addresses, hours and directions.
 *
 * The agent's details sit in groups named "From agent system", holding core
 * blocks bound to agent-directory/agent-data. The title line between them is
 * a plain paragraph Marketing can change, so it sits outside those groups.
 * Those groups are locked (templateLock "all"), so their lines and buttons
 * can't be deleted or added to, even while the header is open for editing.
 *
 * The header is written as an instance of the Agent header pattern
 * (metadata.patternName), the same markup core makes when the pattern is
 * inserted. WordPress 7.1 treats it as a content-only section: text and the
 * photo edit in place, while layout and styles take a deliberate step
 * (double-click, or Edit pattern in the toolbar).
 *
 * About the agent ends with the "Add to this profile" block, which offers the
 * profile section patterns in the editor and prints nothing on the page.
 *
 * It's inserted once, when the sync first creates the agent, and never again;
 * after that the content belongs to the editors. The header is registered as
 * a pattern so an editor can put it back if they delete it.
 */
final class ProfileContent {

	public const PATTERN = 'agent-directory/agent-profile';

	/** Class names the theme styles the three sections by. */
	public const HEADER_CLASS  = 'agent-profile-header';
	public const CONTENT_CLASS = 'agent-profile-content';
	public const OFFICE_CLASS  = 'agent-profile-office';
	public const CONTACT_CLASS = 'agent-profile-contact';

	/**
	 * Initial content for a newly synced agent.
	 *
	 * Other features can change it with the `agent_directory_initial_content` filter.
	 */
	public static function initial( AgentRecord $record ): string {
		return (string) apply_filters( 'agent_directory_initial_content', self::markup(), $record );
	}

	public static function register_pattern(): void {
		register_block_pattern_category(
			'agent-directory',
			array( 'label' => __( 'Agent profile', 'agent-directory' ) )
		);
		register_block_pattern(
			self::PATTERN,
			array(
				'title'       => __( 'Agent header', 'agent-directory' ),
				'description' => __( 'Photo, name, title, office towns, lines of business, phone, email and Get a quote. The name and contact details come from the agent system and stay up to date with each sync.', 'agent-directory' ),
				'categories'  => array( 'agent-directory' ),
				'postTypes'   => array( PostType::NAME ),
				'content'     => self::header(),
			)
		);
	}

	public static function markup(): string {
		return self::header() . "\n\n" . self::content() . "\n\n" . self::office();
	}

	/**
	 * Section 1: who the agent is and how to reach them.
	 */
	private static function header(): string {
		$photo = self::block(
			'post-featured-image',
			array(
				'aspectRatio' => '1',
				'width'       => '9rem',
				'height'      => '9rem',
				'scale'       => 'cover',
				'metadata'    => array( 'name' => __( 'Agent photo (featured image)', 'agent-directory' ) ),
			)
		);

		$name = self::synced_group(
			array(
				self::block(
					'heading',
					array(
						'level'    => 1,
						'metadata' => self::bind( array( 'content' => 'agent_display_name' ), __( 'Agent name (from agent system)', 'agent-directory' ) ),
					),
					'<h1 class="wp-block-heading"></h1>'
				),
			)
		);

		$title = self::block(
			'paragraph',
			array(
				'metadata'  => array( 'name' => __( 'Title', 'agent-directory' ) ),
				'className' => 'agent-profile-title',
				'fontSize'  => 'large',
			),
			'<p class="agent-profile-title has-large-font-size">' . esc_html__( 'Insurance agent', 'agent-directory' ) . '</p>'
		);

		$details = self::synced_group(
			array(
				self::bound_paragraph( 'agent_offices_label', __( 'Office towns (from agent system)', 'agent-directory' ) ),
				self::block(
					'paragraph',
					array(
						'metadata'  => self::bind( array( 'content' => 'agent_lines_label' ), __( 'Lines of business (from agent system)', 'agent-directory' ) ),
						'className' => 'agent-profile-lines',
					),
					'<p class="agent-profile-lines"></p>'
				),
			)
		);

		$identity = self::block(
			'group',
			array(
				'metadata' => array( 'name' => __( 'Agent details', 'agent-directory' ) ),
				'style'    => array(
					'spacing' => array( 'blockGap' => 'var:preset|spacing|30' ),
					'layout'  => array(
						'selfStretch' => 'fill',
						'flexSize'    => null,
					),
				),
				'layout'   => array( 'type' => 'default' ),
			),
			"<div class=\"wp-block-group\">\n" . implode( "\n\n", array( $name, $title, $details ) ) . "\n</div>"
		);

		$who = self::block(
			'group',
			array(
				'metadata' => array( 'name' => __( 'Photo and details', 'agent-directory' ) ),
				'style'    => array( 'spacing' => array( 'blockGap' => 'var:preset|spacing|50' ) ),
				'layout'   => array(
					'type'              => 'flex',
					'flexWrap'          => 'wrap',
					'verticalAlignment' => 'center',
				),
			),
			"<div class=\"wp-block-group\">\n" . $photo . "\n\n" . $identity . "\n</div>"
		);

		// Phone and email on the left, Get a quote on the right: the contact bar docked on the band's bottom edge.
		$contact = self::block(
			'group',
			array(
				'metadata'  => array( 'name' => __( 'Contact bar', 'agent-directory' ) ),
				'className' => self::CONTACT_CLASS,
				'style'     => array( 'spacing' => array( 'blockGap' => 'var:preset|spacing|40' ) ),
				'layout'    => array(
					'type'              => 'flex',
					'flexWrap'          => 'wrap',
					'justifyContent'    => 'space-between',
					'verticalAlignment' => 'center',
				),
			),
			'<div class="wp-block-group ' . self::CONTACT_CLASS . "\">\n"
			. self::synced_group(
				array(
					self::block(
						'buttons',
						array(),
						"<div class=\"wp-block-buttons\">\n"
						. self::text_link_button( 'agent_phone_display', 'agent_phone_link', __( 'Call (from agent system)', 'agent-directory' ) )
						. "\n\n"
						. self::text_link_button( 'agent_email', 'agent_email_link', __( 'Email (from agent system)', 'agent-directory' ) )
						. "\n</div>"
					),
				)
			)
			. "\n\n<!-- wp:agent-directory/quote-button /-->\n</div>"
		);

		$row = self::block(
			'group',
			array(
				'metadata' => array( 'name' => __( 'Header row', 'agent-directory' ) ),
				'align'    => 'wide',
				'style'    => array( 'spacing' => array( 'blockGap' => 'var:preset|spacing|50' ) ),
				'layout'   => array( 'type' => 'default' ),
			),
			"<div class=\"wp-block-group alignwide\">\n" . $who . "\n\n" . $contact . "\n</div>"
		);

		return self::section(
			__( 'Agent header', 'agent-directory' ),
			'is-style-section-soft ' . self::HEADER_CLASS,
			'60',
			$row,
			'header',
			self::PATTERN
		);
	}

	/**
	 * Section 2: the bio, and where Marketing adds a promotion, rating and team.
	 *
	 * All three sections share the wide container's left edge. The inner group
	 * spans the wide width and keeps its blocks at the readable content width,
	 * aligned left; a block set to Wide width uses the whole row.
	 */
	private static function content(): string {
		$column = self::block(
			'group',
			array(
				'metadata' => array( 'name' => __( 'About the agent column', 'agent-directory' ) ),
				'align'    => 'wide',
				'style'    => array( 'spacing' => array( 'blockGap' => 'var:preset|spacing|50' ) ),
				'layout'   => array(
					'type'           => 'constrained',
					'justifyContent' => 'left',
				),
			),
			"<div class=\"wp-block-group alignwide\">\n" . self::block(
				'paragraph',
				array( 'placeholder' => __( 'Introduce this agent: who they help, where, and what they are known for.', 'agent-directory' ) ),
				'<p></p>'
			) . self::section_box() . "\n</div>"
		);
		return self::section( __( 'About the agent', 'agent-directory' ), self::CONTENT_CLASS, '70', $column );
	}

	/**
	 * The "Add to this profile" box (the Section Sets plugin's box, pointed at
	 * Profile sections), or nothing when that plugin isn't active, so a profile
	 * never holds a block the editor can't show.
	 */
	private static function section_box(): string {
		if ( ! class_exists( \SectionSets\Sets::class ) ) {
			return '';
		}
		$box = \SectionSets\Sets::markup( \AgentDirectory\Enrichment\ProfileSections::CATEGORY );
		return '' === $box ? '' : "\n\n" . $box;
	}

	/**
	 * Section 3: where the offices are.
	 */
	private static function office(): string {
		return self::section(
			__( 'Visit the office', 'agent-directory' ),
			self::OFFICE_CLASS,
			'70',
			'<!-- wp:agent-directory/office-map {"align":"wide"} /-->'
		);
	}

	/**
	 * A full-width section group with even top and bottom padding.
	 *
	 * @param string $name      List View name.
	 * @param string $classes   Class names (a theme section style and the profile hook).
	 * @param string $space     Spacing preset for the padding.
	 * @param string $inner     Inner blocks.
	 * @param string $tag_name  HTML element.
	 * @param string $pattern   Pattern this section is an instance of, making it content-only in the editor.
	 */
	private static function section( string $name, string $classes, string $space, string $inner, string $tag_name = 'div', string $pattern = '' ): string {
		$metadata = array( 'name' => $name );
		if ( '' !== $pattern ) {
			$metadata['patternName'] = $pattern;
		}
		$attrs = array(
			'metadata'  => $metadata,
			'align'     => 'full',
			'className' => $classes,
			'style'     => array(
				'spacing' => array(
					'padding' => array(
						'top'    => "var:preset|spacing|{$space}",
						'bottom' => "var:preset|spacing|{$space}",
					),
				),
			),
			'layout'    => array( 'type' => 'constrained' ),
		);
		if ( 'div' !== $tag_name ) {
			$attrs = array( 'tagName' => $tag_name ) + $attrs;
		}
		$style = "padding-top:var(--wp--preset--spacing--{$space});padding-bottom:var(--wp--preset--spacing--{$space})";
		return self::block(
			'group',
			$attrs,
			"<{$tag_name} class=\"wp-block-group alignfull {$classes}\" style=\"{$style}\">\n{$inner}\n</{$tag_name}>"
		);
	}

	/**
	 * A group of bound blocks. The class name lets the editor badge it "From agent system".
	 * Locked, so its lines can't be deleted or added to in the editor.
	 *
	 * @param string[] $inner Inner blocks.
	 */
	private static function synced_group( array $inner ): string {
		return self::block(
			'group',
			array(
				'metadata'     => array( 'name' => __( 'From agent system', 'agent-directory' ) ),
				'className'    => 'agent-directory-synced',
				'style'        => array( 'spacing' => array( 'blockGap' => 'var:preset|spacing|20' ) ),
				'layout'       => array( 'type' => 'default' ),
				'templateLock' => 'all',
			),
			"<div class=\"wp-block-group agent-directory-synced\">\n" . implode( "\n\n", $inner ) . "\n</div>"
		);
	}

	/**
	 * Phone or email as a Text link button (a Lark Ridge theme button style), so Get a quote is the one filled button.
	 */
	private static function text_link_button( string $text_key, string $url_key, string $name ): string {
		return self::block(
			'button',
			array(
				'className' => 'is-style-text',
				'metadata'  => self::bind( array( 'text' => $text_key, 'url' => $url_key ), $name ),
			),
			'<div class="wp-block-button is-style-text"><a class="wp-block-button__link wp-element-button"></a></div>'
		);
	}

	private static function bound_paragraph( string $key, string $name ): string {
		return self::block( 'paragraph', array( 'metadata' => self::bind( array( 'content' => $key ), $name ) ), '<p></p>' );
	}

	/**
	 * Block metadata binding attributes to agent-data keys, with a List View name.
	 *
	 * @param array<string, string> $attributes Attribute => binding key.
	 */
	private static function bind( array $attributes, string $name ): array {
		$bindings = array();
		foreach ( $attributes as $attribute => $key ) {
			$bindings[ $attribute ] = array(
				'source' => AgentData::SOURCE,
				'args'   => array( 'key' => $key ),
			);
		}
		return array(
			'bindings' => $bindings,
			'name'     => $name,
		);
	}

	private static function block( string $name, array $attrs, string $html = '' ): string {
		// Core's serializer escapes what block comments can't hold (--, <, >, &, ").
		$json = $attrs ? ' ' . serialize_block_attributes( $attrs ) : '';
		if ( '' === $html ) {
			return "<!-- wp:{$name}{$json} /-->";
		}
		return "<!-- wp:{$name}{$json} -->\n{$html}\n<!-- /wp:{$name} -->";
	}
}
