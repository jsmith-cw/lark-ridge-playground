<?php
/**
 * Title: Product landing page
 * Slug: lark-ridge/page-product-landing
 * Categories: lark-ridge-pages
 * Keywords: starter, product, landing, coverage, auto
 * Block Types: core/post-content
 * Post Types: page, wp_template
 * Viewport width: 1400
 * Description: For a page about one kind of coverage, such as auto or home. It has a hero, what the coverage includes, why a local agent, common questions and a closing call to action. The sample text is about auto insurance: replace it with your product.
 *
 * wp_template keeps this offered when Show template is on: the page editor then asks for the template's patterns, not the page's.
 *
 * @package lark-ridge
 */

defined( 'ABSPATH' ) || exit;
?>
<!-- wp:cover {"url":"<?php echo esc_url( get_theme_file_uri( 'assets/images/placeholder-photo.svg' ) ); ?>","alt":"Photo placeholder","dimRatio":0,"overlayColor":"contrast","isUserOverlayColor":true,"isDark":false,"tagName":"section","metadata":{"name":"Hero"},"align":"full","className":"is-style-hero-split","layout":{"type":"default"},"templateLock":"contentOnly"} -->
<section class="wp-block-cover alignfull is-light is-style-hero-split"><span aria-hidden="true" class="wp-block-cover__background has-contrast-background-color has-background-dim-0 has-background-dim"></span><img class="wp-block-cover__image-background" alt="Photo placeholder" src="<?php echo esc_url( get_theme_file_uri( 'assets/images/placeholder-photo.svg' ) ); ?>" data-object-fit="cover"/><div class="wp-block-cover__inner-container"><!-- wp:heading {"level":1} -->
<h1 class="wp-block-heading">Auto insurance for gravel roads and highway miles</h1>
<!-- /wp:heading -->

<!-- wp:paragraph {"fontSize":"large"} -->
<p class="has-large-font-size">Coverage for the pickup, the family car and the farm truck that only runs at harvest, set up by an agent who drives the same roads you do.</p>
<!-- /wp:paragraph -->

<!-- wp:buttons {"style":{"spacing":{"margin":{"top":"var:preset|spacing|50"}}}} -->
<div class="wp-block-buttons" style="margin-top:var(--wp--preset--spacing--50)"><!-- wp:button -->
<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="/get-a-quote/">Get a quote</a></div>
<!-- /wp:button -->

<!-- wp:button {"className":"is-style-outline"} -->
<div class="wp-block-button is-style-outline"><a class="wp-block-button__link wp-element-button" href="/find-an-agent/">Find an agent</a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons --></div></section>
<!-- /wp:cover -->

<!-- wp:group {"tagName":"section","metadata":{"name":"What it covers"},"align":"full","className":"is-style-section-soft","style":{"spacing":{"padding":{"top":"var:preset|spacing|70","bottom":"var:preset|spacing|70"},"blockGap":"var:preset|spacing|50"}},"layout":{"type":"constrained","contentSize":"var(--wp--style--global--wide-size)"},"templateLock":"contentOnly"} -->
<section class="wp-block-group alignfull is-style-section-soft" style="padding-top:var(--wp--preset--spacing--70);padding-bottom:var(--wp--preset--spacing--70)"><!-- wp:heading -->
<h2 class="wp-block-heading">What it covers</h2>
<!-- /wp:heading -->

<!-- wp:group {"style":{"spacing":{"blockGap":"var:preset|spacing|50"}},"layout":{"type":"grid","minimumColumnWidth":"15rem"}} -->
<div class="wp-block-group"><!-- wp:group {"style":{"spacing":{"blockGap":"var:preset|spacing|20"}},"layout":{"type":"default"}} -->
<div class="wp-block-group"><!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading">Liability</h3>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>Pays for damage or injuries you cause to others, up to the limits on your policy.</p>
<!-- /wp:paragraph --></div>
<!-- /wp:group -->

<!-- wp:group {"style":{"spacing":{"blockGap":"var:preset|spacing|20"}},"layout":{"type":"default"}} -->
<div class="wp-block-group"><!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading">Collision</h3>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>Repairs your vehicle after a crash, whether it was a fencepost or another car.</p>
<!-- /wp:paragraph --></div>
<!-- /wp:group -->

<!-- wp:group {"style":{"spacing":{"blockGap":"var:preset|spacing|20"}},"layout":{"type":"default"}} -->
<div class="wp-block-group"><!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading">Comprehensive</h3>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>Hail, deer, fire and theft: the things that happen when you aren’t even driving.</p>
<!-- /wp:paragraph --></div>
<!-- /wp:group -->

<!-- wp:group {"style":{"spacing":{"blockGap":"var:preset|spacing|20"}},"layout":{"type":"default"}} -->
<div class="wp-block-group"><!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading">Roadside help</h3>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>A tow or a jump start when you’re thirty miles from town in January.</p>
<!-- /wp:paragraph --></div>
<!-- /wp:group --></div>
<!-- /wp:group --></section>
<!-- /wp:group -->

<!-- wp:pattern {"slug":"lark-ridge/why-local-agent"} /-->

<!-- wp:pattern {"slug":"lark-ridge/faq"} /-->

<!-- wp:pattern {"slug":"lark-ridge/cta-band"} /-->

<?php
// The "Add a section" box, offering Lark Ridge sections (Section Sets plugin). Editor only.
if ( class_exists( '\\SectionSets\\Sets' ) ) {
	echo \SectionSets\Sets::markup( 'lark-ridge-sections' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- block markup built by the plugin.
}
?>
