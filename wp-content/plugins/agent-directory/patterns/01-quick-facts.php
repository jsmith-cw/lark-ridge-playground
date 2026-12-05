<?php
/**
 * Title: Quick facts
 * Slug: agent-directory/profile-quick-facts
 * Keywords: facts, languages, license, years, community
 * Description: Four short facts a visitor scans first: how long the agent has served the area, the lines they are licensed for (from the agent system), languages spoken and license number. Change the words right on the page.
 *
 * @package AgentDirectory
 */

defined( 'ABSPATH' ) || exit;

$fact = static function ( string $label, string $value ): string {
	return '<!-- wp:group {"metadata":{"name":"' . esc_attr__( 'Fact', 'agent-directory' ) . '"},"style":{"spacing":{"blockGap":"var:preset|spacing|20"}},"layout":{"type":"default"}} -->
<div class="wp-block-group"><!-- wp:paragraph {"className":"is-style-tag"} -->
<p class="is-style-tag">' . esc_html( $label ) . '</p>
<!-- /wp:paragraph -->

<!-- wp:paragraph {"fontSize":"large"} -->
<p class="has-large-font-size">' . esc_html( $value ) . '</p>
<!-- /wp:paragraph --></div>
<!-- /wp:group -->';
};
?>
<!-- wp:group {"metadata":{"name":"<?php esc_attr_e( 'Quick facts', 'agent-directory' ); ?>"},"align":"wide","className":"is-style-card","style":{"spacing":{"blockGap":"var:preset|spacing|40"}},"layout":{"type":"default"}} -->
<div class="wp-block-group alignwide is-style-card"><!-- wp:heading -->
<h2 class="wp-block-heading"><?php esc_html_e( 'Quick facts', 'agent-directory' ); ?></h2>
<!-- /wp:heading -->

<!-- wp:group {"metadata":{"name":"<?php esc_attr_e( 'Facts', 'agent-directory' ); ?>"},"style":{"spacing":{"blockGap":"var:preset|spacing|40"}},"layout":{"type":"grid","columnCount":4,"minimumColumnWidth":"11rem"}} -->
<div class="wp-block-group"><?php echo $fact( __( 'Serving the area since', 'agent-directory' ), '2004' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>

<!-- wp:group {"metadata":{"name":"<?php esc_attr_e( 'From agent system', 'agent-directory' ); ?>"},"className":"agent-directory-synced","style":{"spacing":{"blockGap":"var:preset|spacing|20"}},"layout":{"type":"default"},"templateLock":"all"} -->
<div class="wp-block-group agent-directory-synced"><!-- wp:paragraph {"className":"is-style-tag"} -->
<p class="is-style-tag"><?php esc_html_e( 'Licensed for', 'agent-directory' ); ?></p>
<!-- /wp:paragraph -->

<!-- wp:paragraph {"metadata":{"bindings":{"content":{"source":"agent-directory/agent-data","args":{"key":"agent_lines_label"}}},"name":"<?php esc_attr_e( 'Lines of business (from agent system)', 'agent-directory' ); ?>"},"fontSize":"large"} -->
<p class="has-large-font-size"></p>
<!-- /wp:paragraph --></div>
<!-- /wp:group -->

<?php echo $fact( __( 'Languages', 'agent-directory' ), __( 'English and Norwegian', 'agent-directory' ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?>

<?php echo $fact( __( 'License number', 'agent-directory' ), 'ND 2004-1187' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
<!-- /wp:group --></div>
<!-- /wp:group -->
