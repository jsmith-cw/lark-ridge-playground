<?php
/**
 * Promotion callout, front end.
 *
 * Hides itself once the end date has passed, in the site's time zone. Pages
 * behind a full-page cache keep showing it until the cache clears.
 *
 * @package AgentDirectory
 *
 * @var array    $attributes Block attributes.
 * @var string   $content    Rendered inner blocks.
 * @var WP_Block $block      Block instance.
 */

defined( 'ABSPATH' ) || exit;

$agent_directory_kind = in_array( $attributes['kind'] ?? '', array( 'promotion', 'hiring', 'event' ), true ) ? $attributes['kind'] : 'promotion';
$agent_directory_end  = (string) ( $attributes['endDate'] ?? '' );
if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $agent_directory_end ) ) {
	$agent_directory_end = '';
}

if ( '' !== $agent_directory_end && wp_date( 'Y-m-d' ) > $agent_directory_end ) {
	return;
}

$agent_directory_labels = array(
	'promotion' => __( 'Farm and ranch promotion', 'agent-directory' ),
	'hiring'    => __( 'Now hiring', 'agent-directory' ),
	'event'     => __( 'Community event', 'agent-directory' ),
);
// Same shapes as kinds.js.
$agent_directory_icons = array(
	'promotion' => '<path d="M12 22V9"/><path d="M12 13c-2.5 0-4-1.6-4-4 2.5 0 4 1.6 4 4Zm0 0c2.5 0 4-1.6 4-4-2.5 0-4 1.6-4 4Z"/><path d="M12 9c-2.5 0-4-1.6-4-4 2.5 0 4 1.6 4 4Zm0 0c2.5 0 4-1.6 4-4-2.5 0-4 1.6-4 4Z"/><path d="M12 17c-2.5 0-4-1.6-4-4 2.5 0 4 1.6 4 4Zm0 0c2.5 0 4-1.6 4-4-2.5 0-4 1.6-4 4Z"/>',
	'hiring'    => '<rect x="3" y="7" width="18" height="13" rx="2"/><path d="M9 7V5a2 2 0 0 1 2-2h2a2 2 0 0 1 2 2v2M3 13h18"/>',
	'event'     => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/>',
);

$agent_directory_label = trim( wp_strip_all_tags( (string) ( $attributes['label'] ?? '' ) ) );
if ( '' === $agent_directory_label ) {
	$agent_directory_label = $agent_directory_labels[ $agent_directory_kind ];
}

$agent_directory_ends = '';
if ( '' !== $agent_directory_end && ! empty( $attributes['showEndDate'] ) ) {
	$agent_directory_ends = sprintf(
		/* translators: %s: date. */
		__( 'Ends %s', 'agent-directory' ),
		wp_date( get_option( 'date_format' ), strtotime( $agent_directory_end . ' 12:00:00' ) )
	);
}
?>
<aside <?php echo get_block_wrapper_attributes( array( 'class' => 'is-kind-' . $agent_directory_kind, 'aria-label' => $agent_directory_label ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Core escapes wrapper attributes. ?>>
	<p class="wp-block-agent-directory-promotion__label">
		<span class="wp-block-agent-directory-promotion__icon"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><?php echo $agent_directory_icons[ $agent_directory_kind ]; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG above. ?></svg></span>
		<span><?php echo esc_html( $agent_directory_label ); ?></span>
	</p>
	<div class="wp-block-agent-directory-promotion__body">
		<?php echo $content; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Rendered inner blocks. ?>
	</div>
	<?php if ( '' !== $agent_directory_ends ) : ?>
		<p class="wp-block-agent-directory-promotion__ends"><?php echo esc_html( $agent_directory_ends ); ?></p>
	<?php endif; ?>
</aside>
