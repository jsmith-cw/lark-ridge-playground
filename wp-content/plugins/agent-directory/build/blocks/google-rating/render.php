<?php
/**
 * Google rating, front end. Prints nothing for agents without a rating.
 *
 * @package AgentDirectory
 *
 * @var array    $attributes Block attributes.
 * @var string   $content    Unused.
 * @var WP_Block $block      Block instance.
 */

use AgentDirectory\Enrichment\Ratings;
use AgentDirectory\PostType;

defined( 'ABSPATH' ) || exit;

$agent_directory_post_id = (int) ( $block->context['postId'] ?? 0 );
if ( ! $agent_directory_post_id || PostType::NAME !== get_post_type( $agent_directory_post_id ) ) {
	return;
}
$agent_directory_rating = Ratings::for_agent( $agent_directory_post_id );
if ( ! $agent_directory_rating ) {
	return;
}

$agent_directory_count = $agent_directory_rating['review_count'];
$agent_directory_meta  = empty( $attributes['showCount'] )
	? __( 'Google rating', 'agent-directory' )
	: sprintf(
		/* translators: %s: number of reviews. */
		_n( 'Google rating, %s review', 'Google rating, %s reviews', $agent_directory_count, 'agent-directory' ),
		number_format_i18n( $agent_directory_count )
	);
?>
<div <?php echo get_block_wrapper_attributes(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Core escapes wrapper attributes. ?>>
	<div class="wp-block-agent-directory-google-rating__badge">
	<p class="wp-block-agent-directory-google-rating__score">
		<span class="wp-block-agent-directory-google-rating__number"><?php echo esc_html( number_format_i18n( $agent_directory_rating['rating'], 1 ) ); ?></span>
		<span class="wp-block-agent-directory-google-rating__stars" style="<?php echo esc_attr( '--agent-directory-rating:' . round( $agent_directory_rating['rating'] / 5 * 100, 1 ) . '%' ); ?>" aria-hidden="true">★★★★★</span>
		<span class="agent-directory-visually-hidden"><?php esc_html_e( 'out of 5 stars', 'agent-directory' ); ?></span>
	</p>
	<p class="wp-block-agent-directory-google-rating__meta"><?php echo esc_html( $agent_directory_meta ); ?></p>
	</div>
</div>
