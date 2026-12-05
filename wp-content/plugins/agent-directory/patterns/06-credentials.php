<?php
/**
 * Title: Credentials and awards
 * Slug: agent-directory/profile-credentials
 * Keywords: credentials, designations, awards, license, certified
 * Description: Professional designations, licenses and awards as a short list. Add or remove lines right on the page.
 *
 * @package AgentDirectory
 */

defined( 'ABSPATH' ) || exit;

$item = static function ( string $text ): string {
	return '<!-- wp:list-item -->
<li>' . esc_html( $text ) . '</li>
<!-- /wp:list-item -->';
};
?>
<!-- wp:group {"metadata":{"name":"<?php esc_attr_e( 'Credentials and awards', 'agent-directory' ); ?>"},"style":{"spacing":{"blockGap":"var:preset|spacing|30"}},"layout":{"type":"default"}} -->
<div class="wp-block-group"><!-- wp:heading -->
<h2 class="wp-block-heading"><?php esc_html_e( 'Credentials and awards', 'agent-directory' ); ?></h2>
<!-- /wp:heading -->

<!-- wp:list -->
<ul class="wp-block-list"><?php
// phpcs:disable WordPress.Security.EscapeOutput
echo $item( __( 'Certified Insurance Counselor (CIC)', 'agent-directory' ) );
echo "\n\n";
echo $item( __( 'Licensed in North Dakota for property, casualty and life', 'agent-directory' ) );
echo "\n\n";
echo $item( __( 'Lark Ridge Agency of the Year, 2025', 'agent-directory' ) );
// phpcs:enable
?></ul>
<!-- /wp:list --></div>
<!-- /wp:group -->
