<?php
/**
 * Title: Questions for this agent
 * Slug: agent-directory/profile-questions
 * Keywords: faq, questions, answers, accordion
 * Description: Three questions people ask this office, each opening on click to show the answer. Edit the questions and answers right on the page. To add or remove a question, double-click the section first.
 *
 * @package AgentDirectory
 */

defined( 'ABSPATH' ) || exit;

$question = static function ( string $q, string $a ): string {
	return '<!-- wp:details -->
<details class="wp-block-details"><summary>' . esc_html( $q ) . '</summary><!-- wp:paragraph -->
<p>' . esc_html( $a ) . '</p>
<!-- /wp:paragraph --></details>
<!-- /wp:details -->';
};
?>
<!-- wp:group {"metadata":{"name":"<?php esc_attr_e( 'Questions for this agent', 'agent-directory' ); ?>"},"style":{"spacing":{"blockGap":"var:preset|spacing|40"}},"layout":{"type":"default"}} -->
<div class="wp-block-group"><!-- wp:heading -->
<h2 class="wp-block-heading"><?php esc_html_e( 'Questions people ask us', 'agent-directory' ); ?></h2>
<!-- /wp:heading -->

<!-- wp:group {"metadata":{"name":"<?php esc_attr_e( 'Questions', 'agent-directory' ); ?>"},"style":{"spacing":{"blockGap":"0"}},"layout":{"type":"default"}} -->
<div class="wp-block-group"><?php
// phpcs:disable WordPress.Security.EscapeOutput
echo $question( __( 'Do I need an appointment?', 'agent-directory' ), __( 'No. Stop in during office hours, or call ahead if you would like a set time.', 'agent-directory' ) );
echo "\n\n";
echo $question( __( 'Can you come out to the farm?', 'agent-directory' ), __( 'Yes. For a new farm or ranch policy we like to walk the place with you, so nothing gets missed.', 'agent-directory' ) );
echo "\n\n";
echo $question( __( 'What should I do first after a storm?', 'agent-directory' ), __( 'Make sure everyone is safe, take photos of the damage, then call the office. We will help you start the claim.', 'agent-directory' ) );
// phpcs:enable
?></div>
<!-- /wp:group --></div>
<!-- /wp:group -->
