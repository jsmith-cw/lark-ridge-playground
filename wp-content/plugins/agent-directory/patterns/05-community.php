<?php
/**
 * Title: In the community
 * Slug: agent-directory/profile-community
 * Keywords: community, sponsor, volunteer, 4-H, fair, local
 * Description: A photo and a few sentences about the teams, fairs and causes this office supports. Replace the photo placeholder with your own picture and change the words on the page.
 *
 * @package AgentDirectory
 */

defined( 'ABSPATH' ) || exit;

$photo = get_theme_file_path( 'assets/images/placeholder-photo.svg' );
$photo = is_readable( $photo ) ? get_theme_file_uri( 'assets/images/placeholder-photo.svg' ) : '';
?>
<!-- wp:media-text {"metadata":{"name":"<?php esc_attr_e( 'In the community', 'agent-directory' ); ?>"},"align":"wide","mediaType":"image","mediaWidth":40,"verticalAlignment":"center"} -->
<div class="wp-block-media-text alignwide is-stacked-on-mobile is-vertically-aligned-center" style="grid-template-columns:40% auto"><figure class="wp-block-media-text__media"><img src="<?php echo esc_url( $photo ); ?>" alt="<?php esc_attr_e( 'Photo placeholder', 'agent-directory' ); ?>"/></figure><div class="wp-block-media-text__content"><!-- wp:heading -->
<h2 class="wp-block-heading"><?php esc_html_e( 'In the community', 'agent-directory' ); ?></h2>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p><?php esc_html_e( 'We sponsor the county 4-H livestock show, help run the fall fire department pancake feed, and cheer for the high school team on Friday nights.', 'agent-directory' ); ?></p>
<!-- /wp:paragraph --></div></div>
<!-- /wp:media-text -->
