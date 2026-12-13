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
	return '<!-- wp:accordion-item -->
<div class="wp-block-accordion-item"><!-- wp:accordion-heading -->
<h3 class="wp-block-accordion-heading has-icon has-icon-right"><button type="button" class="wp-block-accordion-heading__toggle"><span class="wp-block-accordion-heading__toggle-title">' . esc_html( $q ) . '</span><span class="wp-block-accordion-heading__toggle-icon" aria-hidden="true">+</span></button></h3>
<!-- /wp:accordion-heading -->

<!-- wp:accordion-panel -->
<div role="region" class="wp-block-accordion-panel"><!-- wp:paragraph -->
<p>' . esc_html( $a ) . '</p>
<!-- /wp:paragraph --></div>
<!-- /wp:accordion-panel --></div>
<!-- /wp:accordion-item -->';
};
?>
<!-- wp:group {"metadata":{"name":"<?php esc_attr_e( 'Questions for this agent', 'agent-directory' ); ?>"},"align":"wide","style":{"spacing":{"blockGap":"var:preset|spacing|40"}},"layout":{"type":"default"}} -->
<div class="wp-block-group alignwide"><!-- wp:heading -->
<h2 class="wp-block-heading"><?php esc_html_e( 'Questions people ask us', 'agent-directory' ); ?></h2>
<!-- /wp:heading -->

<!-- wp:accordion {"metadata":{"name":"<?php esc_attr_e( 'Questions', 'agent-directory' ); ?>"}} -->
<div role="group" class="wp-block-accordion"><?php
// phpcs:disable WordPress.Security.EscapeOutput
echo $question( __( 'Do I need an appointment?', 'agent-directory' ), __( 'No. Stop in during office hours, or call ahead if you would like a set time.', 'agent-directory' ) );
echo "\n\n";
echo $question( __( 'Can you come out to the farm?', 'agent-directory' ), __( 'Yes. For a new farm or ranch policy we like to walk the place with you, so nothing gets missed.', 'agent-directory' ) );
echo "\n\n";
echo $question( __( 'What should I do first after a storm?', 'agent-directory' ), __( 'Make sure everyone is safe, take photos of the damage, then call the office. We will help you start the claim.', 'agent-directory' ) );
// phpcs:enable
?></div>
<!-- /wp:accordion --></div>
<!-- /wp:group -->
