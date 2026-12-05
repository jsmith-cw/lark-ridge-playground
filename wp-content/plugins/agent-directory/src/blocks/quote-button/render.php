<?php
/**
 * Get a quote button, front end.
 *
 * On an agent profile the link carries the agent's system ID
 * (/get-a-quote/?agent_id=AGT-1001). view.js adds the page's UTM tags in the
 * browser, so the button works the same behind a page cache.
 *
 * @package AgentDirectory
 *
 * @var array    $attributes Block attributes.
 * @var string   $content    Unused.
 * @var WP_Block $block      Block instance.
 */

use AgentDirectory\AgentMeta;
use AgentDirectory\Bindings\AgentData;
use AgentDirectory\Leads\QuotePage;
use AgentDirectory\PostType;

defined( 'ABSPATH' ) || exit;

$agent_directory_post_id = (int) ( $block->context['postId'] ?? 0 );
$agent_directory_agent   = '';
if ( $agent_directory_post_id && PostType::NAME === get_post_type( $agent_directory_post_id ) && 'active' === get_post_meta( $agent_directory_post_id, 'agent_status', true ) ) {
	$agent_directory_agent = AgentData::values( $agent_directory_post_id )['agent_source_id'];
}
$agent_directory_line = array_key_exists( $attributes['line'] ?? '', AgentMeta::LINES ) ? $attributes['line'] : '';
$agent_directory_text = trim( wp_strip_all_tags( (string) ( $attributes['text'] ?? '' ) ) );
if ( '' === $agent_directory_text ) {
	$agent_directory_text = __( 'Get a quote', 'agent-directory' );
}
$agent_directory_outline = str_contains( (string) ( $attributes['className'] ?? '' ), 'is-style-outline' );
?>
<div <?php echo get_block_wrapper_attributes(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Core escapes wrapper attributes. ?>>
	<div class="wp-block-button<?php echo $agent_directory_outline ? ' is-style-outline' : ''; ?>">
		<a class="wp-block-button__link wp-element-button" href="<?php echo esc_url( QuotePage::url( $agent_directory_agent, $agent_directory_line ) ); ?>" data-agent-directory-quote-link><?php echo esc_html( $agent_directory_text ); ?></a>
	</div>
</div>
