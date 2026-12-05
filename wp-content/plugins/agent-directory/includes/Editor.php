<?php
/**
 * Editor assets: the client half of the agent-data binding source.
 *
 * @package AgentDirectory
 */

namespace AgentDirectory;

use AgentDirectory\Bindings\AgentData;

defined( 'ABSPATH' ) || exit;

final class Editor {

	private const HANDLE = 'agent-directory-editor';

	public static function enqueue_editor(): void {
		$asset_file = DIR . '/build/editor/index.asset.php';
		if ( ! is_readable( $asset_file ) ) {
			return;
		}
		$asset = require $asset_file;

		wp_enqueue_script(
			self::HANDLE,
			plugins_url( 'build/editor/index.js', FILE ),
			$asset['dependencies'],
			$asset['version'],
			array( 'in_footer' => false )
		);
		wp_add_inline_script(
			self::HANDLE,
			'window.agentDirectoryBindings = ' . wp_json_encode(
				array(
					'source'   => AgentData::SOURCE,
					'postType' => PostType::NAME,
					'fields'   => AgentData::fields(),
					/* translators: %s: field label, such as "Other offices". */
					'empty'    => __( '%s (empty in agent system)', 'agent-directory' ),
				)
			) . ';',
			'before'
		);
	}

	/**
	 * Badges the synced section "From agent system" inside the editor canvas only.
	 */
	public static function enqueue_canvas(): void {
		if ( ! is_admin() || ! is_readable( DIR . '/build/editor/index.css' ) ) {
			return;
		}
		$asset = require DIR . '/build/editor/index.asset.php';
		wp_enqueue_style( self::HANDLE, plugins_url( 'build/editor/index.css', FILE ), array(), $asset['version'] );
		wp_add_inline_style(
			self::HANDLE,
			'.agent-directory-synced::before{content:' . wp_json_encode( __( 'From agent system', 'agent-directory' ) ) . '}'
		);
	}
}
