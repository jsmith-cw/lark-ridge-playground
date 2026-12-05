<?php
/**
 * Team member, front end: one list item in the Our team grid.
 *
 * @package AgentDirectory
 *
 * @var array    $attributes Block attributes.
 * @var string   $content    Unused.
 * @var WP_Block $block      Block instance.
 */

use AgentDirectory\Bindings\AgentData;

defined( 'ABSPATH' ) || exit;

$agent_directory_name = trim( wp_strip_all_tags( (string) ( $attributes['name'] ?? '' ) ) );
if ( '' === $agent_directory_name ) {
	return;
}
$agent_directory_role  = trim( wp_strip_all_tags( (string) ( $attributes['role'] ?? '' ) ) );
$agent_directory_phone = trim( wp_strip_all_tags( (string) ( $attributes['phone'] ?? '' ) ) );
$agent_directory_show  = (bool) ( $block->context['agent-directory/showPhones'] ?? true );

// Initials: first letter of the first and last words, as in edit.js.
$agent_directory_words    = preg_split( '/\s+/', $agent_directory_name );
$agent_directory_initials = mb_strtoupper(
	mb_substr( $agent_directory_words[0], 0, 1 ) . ( count( $agent_directory_words ) > 1 ? mb_substr( end( $agent_directory_words ), 0, 1 ) : '' )
);

$agent_directory_image = '';
if ( ! empty( $attributes['mediaId'] ) ) {
	// Decorative: the name is right below it.
	$agent_directory_image = wp_get_attachment_image( (int) $attributes['mediaId'], 'medium', false, array( 'alt' => '', 'loading' => 'lazy' ) );
}
if ( '' === $agent_directory_image && ! empty( $attributes['mediaUrl'] ) ) {
	$agent_directory_image = sprintf( '<img src="%s" alt="" loading="lazy" />', esc_url( $attributes['mediaUrl'] ) );
}
?>
<li <?php echo get_block_wrapper_attributes(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Core escapes wrapper attributes. ?>>
	<div class="wp-block-agent-directory-team-member__portrait">
		<?php if ( '' !== $agent_directory_image ) : ?>
			<?php echo $agent_directory_image; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Core image markup or escaped above. ?>
		<?php else : ?>
			<span aria-hidden="true"><?php echo esc_html( $agent_directory_initials ); ?></span>
		<?php endif; ?>
	</div>
	<h3 class="wp-block-agent-directory-team-member__name"><?php echo esc_html( $agent_directory_name ); ?></h3>
	<?php if ( '' !== $agent_directory_role ) : ?>
		<p class="wp-block-agent-directory-team-member__role"><?php echo esc_html( $agent_directory_role ); ?></p>
	<?php endif; ?>
	<?php if ( $agent_directory_show && '' !== $agent_directory_phone ) : ?>
		<p class="wp-block-agent-directory-team-member__phone">
			<a href="<?php echo esc_url( AgentData::phone_link( $agent_directory_phone ), array( 'tel' ) ); ?>"><?php echo esc_html( AgentData::format_phone( $agent_directory_phone ) ); ?></a>
		</p>
	<?php endif; ?>
</li>
