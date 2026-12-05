<?php
/**
 * Title: What we help with
 * Slug: agent-directory/profile-help-with
 * Keywords: coverage, lines, products, home, auto, farm, ranch
 * Description: A card for each kind of coverage this agent writes, each with a link to its product page. Change the words and the link on the page. To remove a card or add one, double-click the section first.
 *
 * @package AgentDirectory
 */

defined( 'ABSPATH' ) || exit;

$card = static function ( string $title, string $text, string $link, string $path ): string {
	return '<!-- wp:group {"metadata":{"name":"' . esc_attr( $title ) . '"},"className":"is-style-card","style":{"spacing":{"blockGap":"var:preset|spacing|20"}},"layout":{"type":"default"}} -->
<div class="wp-block-group is-style-card"><!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading">' . esc_html( $title ) . '</h3>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>' . esc_html( $text ) . '</p>
<!-- /wp:paragraph -->

<!-- wp:buttons -->
<div class="wp-block-buttons"><!-- wp:button {"className":"is-style-text"} -->
<div class="wp-block-button is-style-text"><a class="wp-block-button__link wp-element-button" href="' . esc_url( home_url( $path ) ) . '">' . esc_html( $link ) . '</a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons --></div>
<!-- /wp:group -->';
};
?>
<!-- wp:group {"metadata":{"name":"<?php esc_attr_e( 'What we help with', 'agent-directory' ); ?>"},"align":"wide","style":{"spacing":{"blockGap":"var:preset|spacing|40"}},"layout":{"type":"default"}} -->
<div class="wp-block-group alignwide"><!-- wp:heading -->
<h2 class="wp-block-heading"><?php esc_html_e( 'What we help with', 'agent-directory' ); ?></h2>
<!-- /wp:heading -->

<!-- wp:group {"metadata":{"name":"<?php esc_attr_e( 'Cards', 'agent-directory' ); ?>"},"style":{"spacing":{"blockGap":"var:preset|spacing|40"}},"layout":{"type":"grid","columnCount":3,"minimumColumnWidth":"12rem"}} -->
<div class="wp-block-group"><?php
// phpcs:disable WordPress.Security.EscapeOutput
echo $card( __( 'Home', 'agent-directory' ), __( 'Your house and what is in it, with coverage written by someone who knows the weather here.', 'agent-directory' ), __( 'Home insurance', 'agent-directory' ), '/home-insurance/' );
echo "\n\n";
echo $card( __( 'Auto', 'agent-directory' ), __( 'Cars, pickups and a new driver in the family, with a local agent to call after a fender bender.', 'agent-directory' ), __( 'Auto insurance', 'agent-directory' ), '/auto-insurance/' );
echo "\n\n";
echo $card( __( 'Farm and ranch', 'agent-directory' ), __( 'Buildings, equipment and livestock, on a policy built around how your operation runs.', 'agent-directory' ), __( 'Farm and ranch insurance', 'agent-directory' ), '/farm-ranch-insurance/' );
// phpcs:enable
?></div>
<!-- /wp:group --></div>
<!-- /wp:group -->
