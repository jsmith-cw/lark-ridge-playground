<?php
/**
 * One agent card, as the finder shows it.
 *
 * @package AgentDirectory
 */

namespace AgentDirectory\Search;

defined( 'ABSPATH' ) || exit;

/**
 * The agent finder block and the Agent matches block (on the site's search
 * results) draw the same card, so an agent looks the same in both. The card
 * is a list item; the caller wraps the cards in a list. Its styles are the
 * finder block's (style.scss), which the Agent matches block loads too.
 */
final class AgentCard {

	/**
	 * @param array $item A result row from Finder::search().
	 */
	public static function render( array $item ): string {
		// Near a place, the distance is the reason; for a name, the matching rule is.
		$by_place = 'nearby' === $item['match'];
		$badge    = $by_place ? $item['distance_label'] : $item['why'];
		$place    = $item['town'];
		if ( ! $by_place && '' !== $item['distance_label'] ) {
			$place .= ' · ' . $item['distance_label'];
		}

		ob_start();
		?>
	<li class="agent-card agent-card--<?php echo esc_attr( $item['match'] ); ?>">
		<h3 class="agent-card__name">
			<a href="<?php echo esc_url( $item['url'] ); ?>"><?php echo esc_html( $item['name'] ); ?><span class="agent-finder__sr-only">, <?php echo esc_html( $item['town'] ); ?></span></a>
		</h3>
		<?php if ( '' !== $badge ) : ?>
			<p class="agent-card__why"><span class="agent-card__badge"><?php echo esc_html( $badge ); ?></span></p>
		<?php endif; ?>
		<?php if ( '' !== $item['note'] ) : ?>
			<p class="agent-card__note"><?php echo esc_html( $item['note'] ); ?></p>
		<?php endif; ?>
		<p class="agent-card__place"><?php echo esc_html( $place ); ?></p>
		<?php if ( $item['other_towns'] ) : ?>
			<p class="agent-card__also">
				<?php
				/* translators: %s: comma-separated list of towns. */
				echo esc_html( sprintf( __( 'Also in %s', 'agent-directory' ), implode( ', ', $item['other_towns'] ) ) );
				?>
			</p>
		<?php endif; ?>
		<?php if ( '' !== $item['lines'] ) : ?>
			<p class="agent-card__lines"><span class="agent-finder__sr-only"><?php esc_html_e( 'Lines of business:', 'agent-directory' ); ?> </span><?php echo esc_html( $item['lines'] ); ?></p>
		<?php endif; ?>
		<?php if ( '' !== $item['phone_link'] ) : ?>
			<p class="agent-card__phone"><a href="<?php echo esc_url( $item['phone_link'], array( 'tel' ) ); ?>"><?php echo esc_html( $item['phone'] ); ?></a></p>
		<?php endif; ?>
	</li>
	<?php
		return (string) ob_get_clean();
	}
}
