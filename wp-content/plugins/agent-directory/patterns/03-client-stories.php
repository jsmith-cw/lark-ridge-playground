<?php
/**
 * Title: Client stories
 * Slug: agent-directory/profile-client-stories
 * Keywords: testimonial, review, quote, customer, story
 * Description: Two customers in their own words, with a name and where they live. Replace the sample quotes with real ones, and get each customer's OK before you publish.
 *
 * @package AgentDirectory
 */

defined( 'ABSPATH' ) || exit;

$story = static function ( string $quote, string $who ): string {
	return '<!-- wp:quote -->
<blockquote class="wp-block-quote"><!-- wp:paragraph -->
<p>' . esc_html( $quote ) . '</p>
<!-- /wp:paragraph --><cite>' . esc_html( $who ) . '</cite></blockquote>
<!-- /wp:quote -->';
};
?>
<!-- wp:group {"metadata":{"name":"<?php esc_attr_e( 'Client stories', 'agent-directory' ); ?>"},"align":"wide","style":{"spacing":{"blockGap":"var:preset|spacing|40"}},"layout":{"type":"default"}} -->
<div class="wp-block-group alignwide"><!-- wp:heading -->
<h2 class="wp-block-heading"><?php esc_html_e( 'What clients say', 'agent-directory' ); ?></h2>
<!-- /wp:heading -->

<!-- wp:group {"metadata":{"name":"<?php esc_attr_e( 'Stories', 'agent-directory' ); ?>"},"style":{"spacing":{"blockGap":"var:preset|spacing|50"}},"layout":{"type":"grid","columnCount":2,"minimumColumnWidth":"16rem"}} -->
<div class="wp-block-group"><?php
// phpcs:disable WordPress.Security.EscapeOutput
echo $story( __( 'When the hail came through in July, the office called us before we called them. The adjuster was out that week.', 'agent-directory' ), __( 'Marit and Joe, farm customers', 'agent-directory' ) );
echo "\n\n";
echo $story( __( 'We moved our home and both cars over in one visit. Every question got a straight answer.', 'agent-directory' ), __( 'Sam R., home and auto customer', 'agent-directory' ) );
// phpcs:enable
?></div>
<!-- /wp:group --></div>
<!-- /wp:group -->
