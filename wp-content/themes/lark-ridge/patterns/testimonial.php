<?php
/**
 * Title: Testimonial
 * Slug: lark-ridge/testimonial
 * Categories: lark-ridge-sections, testimonials
 * Keywords: testimonial, quote, review, customer
 * Viewport width: 1400
 * Description: One customer in their own words, with their name and a portrait placeholder. Use it to back up a page with a real story. Replace the portrait with the customer’s photo.
 *
 * @package lark-ridge
 */

defined( 'ABSPATH' ) || exit;
?>
<!-- wp:group {"tagName":"section","metadata":{"name":"Testimonial"},"align":"full","className":"is-style-section-soft","style":{"spacing":{"padding":{"top":"var:preset|spacing|70","bottom":"var:preset|spacing|70"}}},"layout":{"type":"constrained","contentSize":"56rem"},"templateLock":"contentOnly"} -->
<section class="wp-block-group alignfull is-style-section-soft" style="padding-top:var(--wp--preset--spacing--70);padding-bottom:var(--wp--preset--spacing--70)"><!-- wp:columns {"verticalAlignment":"center","style":{"spacing":{"blockGap":{"top":"var:preset|spacing|40","left":"var:preset|spacing|60"}}}} -->
<div class="wp-block-columns are-vertically-aligned-center"><!-- wp:column {"verticalAlignment":"center","width":"9rem"} -->
<div class="wp-block-column is-vertically-aligned-center" style="flex-basis:9rem"><!-- wp:image {"width":"144px","height":"144px","scale":"cover","sizeSlug":"full","linkDestination":"none","style":{"border":{"radius":"999px"}}} -->
<figure class="wp-block-image size-full is-resized has-custom-border"><img src="<?php echo esc_url( get_theme_file_uri( 'assets/images/placeholder-portrait.svg' ) ); ?>" alt="Portrait placeholder" style="border-radius:999px;object-fit:cover;width:144px;height:144px"/></figure>
<!-- /wp:image --></div>
<!-- /wp:column -->

<!-- wp:column {"verticalAlignment":"center"} -->
<div class="wp-block-column is-vertically-aligned-center"><!-- wp:quote -->
<blockquote class="wp-block-quote"><!-- wp:paragraph -->
<p>When the hail came through in July, our agent was in the yard the next morning. We never once had to explain where we live.</p>
<!-- /wp:paragraph --><cite>Ruth and Arne, farm near Langdon</cite></blockquote>
<!-- /wp:quote --></div>
<!-- /wp:column --></div>
<!-- /wp:columns --></section>
<!-- /wp:group -->
