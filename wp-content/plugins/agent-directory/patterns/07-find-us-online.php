<?php
/**
 * Title: Find us online
 * Slug: agent-directory/profile-find-us-online
 * Keywords: social, facebook, instagram, linkedin, youtube, links, follow
 * Description: Links to this office's pages on Facebook, Instagram, LinkedIn and YouTube. Click an icon to paste the office's own link. To add or remove a site, double-click the section first.
 *
 * @package AgentDirectory
 */

defined( 'ABSPATH' ) || exit;

/*
 * Core Social Icons. Each link's name for screen readers is the site's name
 * ("Facebook"), printed in the link with the icon marked hidden; showLabels
 * also shows that name beside the icon. A link with no address prints
 * nothing on the page. The addresses below are placeholders on the reserved
 * .example domain, for Marketing to replace with each office's own.
 */
$link = static function ( string $service, string $url ): string {
	return '<!-- wp:social-link ' . wp_json_encode(
		array(
			'url'     => esc_url_raw( $url ),
			'service' => $service,
		),
		JSON_UNESCAPED_SLASHES
	) . ' /-->';
};
?>
<!-- wp:group {"metadata":{"name":"<?php esc_attr_e( 'Find us online', 'agent-directory' ); ?>"},"style":{"spacing":{"blockGap":"var:preset|spacing|40"}},"layout":{"type":"default"}} -->
<div class="wp-block-group"><!-- wp:heading -->
<h2 class="wp-block-heading"><?php esc_html_e( 'Find us online', 'agent-directory' ); ?></h2>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p><?php esc_html_e( 'Follow the office for storm updates, community news and photos from local events.', 'agent-directory' ); ?></p>
<!-- /wp:paragraph -->

<!-- wp:social-links {"iconColor":"base","iconColorValue":"#ffffff","iconBackgroundColor":"contrast","iconBackgroundColorValue":"#19273a","showLabels":true,"metadata":{"name":"<?php esc_attr_e( 'Social links', 'agent-directory' ); ?>"}} -->
<ul class="wp-block-social-links has-visible-labels has-icon-color has-icon-background-color"><?php
// phpcs:disable WordPress.Security.EscapeOutput
echo $link( 'facebook', 'https://www.facebook.example/your-office' );
echo $link( 'instagram', 'https://www.instagram.example/your-office' );
echo $link( 'linkedin', 'https://www.linkedin.example/company/your-office' );
echo $link( 'youtube', 'https://www.youtube.example/@your-office' );
// phpcs:enable
?></ul>
<!-- /wp:social-links --></div>
<!-- /wp:group -->
