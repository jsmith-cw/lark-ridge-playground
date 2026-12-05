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
 * Builds the starting post content for a new agent: a group named "From agent
 * system" holding core blocks bound to agent-directory/agent-data, then an
 * empty paragraph for Marketing. It's inserted once, when the sync first
 * creates the agent, and never again; after that the content belongs to the
 * editors. The same markup is registered as a pattern so an editor can put the
 * synced section back if they delete it.
 */
final class ProfileContent {

	public const PATTERN = 'agent-directory/agent-profile';

	/**
	 * Initial content for a newly synced agent.
	 *
	 * WS4 (enrichment blocks) can append its blocks with the
	 * `agent_directory_initial_content` filter.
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
				'title'       => __( 'Agent details from agent system', 'agent-directory' ),
				'description' => __( 'Name, contact details, lines of business and office, kept up to date by the agent sync.', 'agent-directory' ),
				'categories'  => array( 'agent-directory' ),
				'postTypes'   => array( PostType::NAME ),
				'content'     => self::synced_section(),
			)
		);
	}

	public static function markup(): string {
		return self::synced_section() . "\n\n" . self::block(
			'paragraph',
			array( 'placeholder' => __( 'Introduce this agent: who they help, where, and what they are known for.', 'agent-directory' ) ),
			'<p></p>'
		);
	}

	/**
	 * The group of bound blocks. The class name lets the editor badge it "From agent system".
	 */
	private static function synced_section(): string {
		$inner = array(
			self::block(
				'heading',
				array(
					'level'    => 1,
					'metadata' => self::bind( array( 'content' => 'agent_display_name' ), __( 'Agent name (from agent system)', 'agent-directory' ) ),
				),
				'<h1 class="wp-block-heading"></h1>'
			),
			self::bound_paragraph( 'agent_primary_office_city', __( 'Town (from agent system)', 'agent-directory' ) ),
			self::bound_paragraph( 'agent_lines_label', __( 'Lines of business (from agent system)', 'agent-directory' ) ),
			self::block(
				'buttons',
				array(),
				"<div class=\"wp-block-buttons\">\n"
				. self::block(
					'button',
					array(
						// Text link (a Lark Ridge theme button style), so Get a quote is the one filled button.
						'className' => 'is-style-text',
						'metadata'  => self::bind( array( 'text' => 'agent_phone_display', 'url' => 'agent_phone_link' ), __( 'Call (from agent system)', 'agent-directory' ) ),
					),
					'<div class="wp-block-button is-style-text"><a class="wp-block-button__link wp-element-button"></a></div>'
				)
				. "\n\n"
				. self::block(
					'button',
					array(
						'className' => 'is-style-text',
						'metadata'  => self::bind( array( 'text' => 'agent_email', 'url' => 'agent_email_link' ), __( 'Email (from agent system)', 'agent-directory' ) ),
					),
					'<div class="wp-block-button is-style-text"><a class="wp-block-button__link wp-element-button"></a></div>'
				)
				. "\n</div>"
			),
			self::bound_paragraph( 'agent_primary_office_address', __( 'Office address (from agent system)', 'agent-directory' ) ),
			self::bound_paragraph( 'agent_primary_office_hours', __( 'Office hours (from agent system)', 'agent-directory' ) ),
			self::bound_paragraph( 'agent_other_offices', __( 'Other offices (from agent system)', 'agent-directory' ) ),
		);

		return self::block(
			'group',
			array(
				'metadata'  => array( 'name' => __( 'From agent system', 'agent-directory' ) ),
				'className' => 'agent-directory-synced',
				'layout'    => array( 'type' => 'constrained' ),
			),
			"<div class=\"wp-block-group agent-directory-synced\">\n" . implode( "\n\n", $inner ) . "\n</div>"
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

	private static function block( string $name, array $attrs, string $html ): string {
		// Core's serializer escapes what block comments can't hold (--, <, >, &, ").
		$json = $attrs ? ' ' . serialize_block_attributes( $attrs ) : '';
		return "<!-- wp:{$name}{$json} -->\n{$html}\n<!-- /wp:{$name} -->";
	}
}
