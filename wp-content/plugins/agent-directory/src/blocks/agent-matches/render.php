<?php
/**
 * Agent matches block: server render.
 *
 * On the search results page, runs the agent finder on the search words and
 * shows its answer the way the finder does: the same cards, with why each
 * agent matched and how far away they are, the finder's answer for an agent
 * with no current listing, and its "Did you mean". At most maxAgents cards
 * in each group, then a link to the finder with the same search, which
 * lists them all. Prints nothing on other pages, or when the finder finds
 * no agent. The card styles are the finder block's (see block.json).
 *
 * @package AgentDirectory
 *
 * @var array    $attributes Block attributes.
 * @var string   $content    Inner content (none).
 * @var WP_Block $block      Block instance.
 */

use AgentDirectory\MissedSearches\MissedSearches;
use AgentDirectory\Plugin;
use AgentDirectory\Search\AgentCard;
use AgentDirectory\Search\Finder;

defined( 'ABSPATH' ) || exit;

if ( ! is_search() ) {
	return;
}
$agent_matches_query = Finder::clean_query( get_search_query( false ) );
if ( '' === $agent_matches_query ) {
	return;
}
$agent_matches = Finder::instance()->search( $agent_matches_query );
// Agents > Missed searches: logged only if it found no agent or had to look farther, and this is a visitor's search.
MissedSearches::record( $agent_matches, 'site' );
if ( ! $agent_matches['results'] && ! $agent_matches['suggestions'] && 'departed' !== $agent_matches['mode'] ) {
	return;
}

$agent_matches_max         = max( 1, (int) ( $attributes['maxAgents'] ?? 6 ) );
$agent_matches_results     = array_slice( $agent_matches['results'], 0, $agent_matches_max );
$agent_matches_suggestions = array_slice( $agent_matches['suggestions'], 0, $agent_matches_max );
$agent_matches_id          = wp_unique_id( 'agent-matches-' );
$agent_matches_heading     = trim( (string) ( $attributes['heading'] ?? '' ) );
if ( '' === $agent_matches_heading ) {
	$agent_matches_heading = __( 'Agents', 'agent-directory' );
}

/**
 * Cards in a list, as the finder lists them.
 */
$agent_matches_list = static function ( array $items, string $tag, string $class = '' ): string {
	$html = '';
	foreach ( $items as $item ) {
		$html .= AgentCard::render( $item );
	}
	return sprintf( '<%1$s class="agent-finder__list%2$s" role="list">%3$s</%1$s>', $tag, '' === $class ? '' : ' ' . $class, $html );
};

$agent_matches_wrapper = get_block_wrapper_attributes(
	array(
		'class'           => 'agent-matches',
		'aria-labelledby' => $agent_matches_id,
	)
);
?>
<section <?php echo $agent_matches_wrapper; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Core-escaped wrapper attributes. ?>>
	<div class="agent-matches__head">
		<h2 class="agent-matches__heading" id="<?php echo esc_attr( $agent_matches_id ); ?>"><?php echo esc_html( $agent_matches_heading ); ?></h2>
		<p class="agent-matches__summary">
			<?php
			echo esc_html( $agent_matches['summary'] );
			if ( count( $agent_matches['results'] ) > $agent_matches_max ) {
				// Summaries that give a count have no period of their own.
				echo preg_match( '/[.!?]$/u', $agent_matches['summary'] ) ? '' : '.';
				/* translators: %d: number of agents shown. */
				echo ' ' . esc_html( sprintf( _n( 'Showing the first one.', 'Showing the first %d.', $agent_matches_max, 'agent-directory' ), $agent_matches_max ) );
			}
			?>
		</p>
	</div>
	<?php if ( '' !== $agent_matches['message'] && ( 'departed' === $agent_matches['mode'] || $agent_matches['widened'] || $agent_matches['beyond'] ) ) : ?>
		<p class="agent-finder__notice"><?php echo esc_html( $agent_matches['message'] ); ?></p>
	<?php elseif ( 'line' === $agent_matches['mode'] ) : ?>
		<p class="agent-finder__note"><?php echo esc_html( $agent_matches['message'] ); ?></p>
	<?php endif; ?>
	<?php if ( $agent_matches_results ) : ?>
		<?php echo $agent_matches_list( $agent_matches_results, 'ol' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in the card template. ?>
		<?php if ( $agent_matches_suggestions ) : ?>
			<section class="agent-finder__also" aria-labelledby="<?php echo esc_attr( $agent_matches_id ); ?>-also">
				<h3 class="agent-finder__subhead" id="<?php echo esc_attr( $agent_matches_id ); ?>-also"><?php esc_html_e( 'Did you mean', 'agent-directory' ); ?></h3>
				<p class="agent-finder__note"><?php esc_html_e( 'Close to what you typed, but not a match. Check the spelling or middle name before you choose.', 'agent-directory' ); ?></p>
				<?php echo $agent_matches_list( $agent_matches_suggestions, 'ul', 'agent-finder__list--suggestions' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in the card template. ?>
			</section>
		<?php endif; ?>
	<?php elseif ( $agent_matches_suggestions ) : ?>
		<?php if ( '' !== $agent_matches['message'] ) : ?>
			<p class="agent-finder__note"><?php echo esc_html( $agent_matches['message'] ); ?></p>
		<?php endif; ?>
		<?php echo $agent_matches_list( $agent_matches_suggestions, 'ul', 'agent-finder__list--suggestions' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in the card template. ?>
	<?php endif; ?>
	<?php if ( $agent_matches['alternatives'] ) : ?>
		<ul class="agent-finder__actions" role="list">
			<?php foreach ( $agent_matches['alternatives'] as $agent_matches_alternative ) : ?>
				<li><a class="wp-element-button" href="<?php echo esc_url( Plugin::finder_url( $agent_matches_alternative['query'] ) ); ?>"><?php echo esc_html( $agent_matches_alternative['label'] ); ?></a></li>
			<?php endforeach; ?>
		</ul>
	<?php endif; ?>
	<p class="agent-matches__more"><a href="<?php echo esc_url( Plugin::finder_url( $agent_matches_query ) ); ?>"><?php esc_html_e( 'See all on the agent finder', 'agent-directory' ); ?></a></p>
</section>
