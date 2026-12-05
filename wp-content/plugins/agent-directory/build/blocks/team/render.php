<?php
/**
 * Our team, front end.
 *
 * @package AgentDirectory
 *
 * @var array    $attributes Block attributes.
 * @var string   $content    Rendered team members (list items).
 * @var WP_Block $block      Block instance.
 */

defined( 'ABSPATH' ) || exit;

if ( '' === trim( $content ) ) {
	return;
}

$agent_directory_heading = trim( wp_strip_all_tags( (string) ( $attributes['heading'] ?? '' ) ) );
$agent_directory_id      = wp_unique_id( 'agent-directory-team-' );
$agent_directory_label   = '' !== $agent_directory_heading
	? array( 'aria-labelledby' => $agent_directory_id )
	: array( 'aria-label' => __( 'Our team', 'agent-directory' ) );
?>
<section <?php echo get_block_wrapper_attributes( $agent_directory_label ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Core escapes wrapper attributes. ?>>
	<?php if ( '' !== $agent_directory_heading ) : ?>
		<h2 class="wp-block-agent-directory-team__heading" id="<?php echo esc_attr( $agent_directory_id ); ?>"><?php echo esc_html( $agent_directory_heading ); ?></h2>
	<?php endif; ?>
	<?php if ( '' !== trim( (string) ( $attributes['intro'] ?? '' ) ) ) : ?>
		<p class="wp-block-agent-directory-team__intro"><?php echo wp_kses( $attributes['intro'], array( 'strong' => array(), 'em' => array(), 'a' => array( 'href' => true ) ) ); ?></p>
	<?php endif; ?>
	<ul class="wp-block-agent-directory-team__grid" role="list">
		<?php echo $content; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Rendered inner blocks. ?>
	</ul>
</section>
