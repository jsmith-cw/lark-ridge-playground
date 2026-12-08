<?php
/**
 * Title: Campaign page
 * Slug: lark-ridge/page-campaign
 * Categories: lark-ridge-pages
 * Keywords: starter, campaign, promotion, seasonal, offer
 * Block Types: core/post-content
 * Post Types: page, wp_template
 * Viewport width: 1400
 * Description: For a seasonal push or promotion with one clear ask, like booking a checkup. It has a photo hero, the steps, what is included, a customer story and a closing call to action. Replace [campaign dates] before you publish.
 *
 * wp_template keeps this offered when Show template is on: the page editor then asks for the template's patterns, not the page's.
 *
 * @package lark-ridge
 */

defined( 'ABSPATH' ) || exit;
?>
<!-- wp:cover {"url":"<?php echo esc_url( get_theme_file_uri( 'assets/images/placeholder-wide.svg' ) ); ?>","alt":"Photo placeholder","dimRatio":0,"overlayColor":"contrast","isUserOverlayColor":true,"isDark":false,"tagName":"section","metadata":{"name":"Hero"},"align":"full","className":"is-style-hero-photo","layout":{"type":"default"},"templateLock":"contentOnly"} -->
<section class="wp-block-cover alignfull is-light is-style-hero-photo"><span aria-hidden="true" class="wp-block-cover__background has-contrast-background-color has-background-dim-0 has-background-dim"></span><img class="wp-block-cover__image-background" alt="Photo placeholder" src="<?php echo esc_url( get_theme_file_uri( 'assets/images/placeholder-wide.svg' ) ); ?>" data-object-fit="cover"/><div class="wp-block-cover__inner-container"><!-- wp:heading {"level":1} -->
<h1 class="wp-block-heading">Before you plant, sit down with your agent for ten minutes</h1>
<!-- /wp:heading -->

<!-- wp:paragraph {"fontSize":"large"} -->
<p class="has-large-font-size">New equipment, more acres, a rented quarter section. The spring checkup makes sure your coverage grew along with your operation.</p>
<!-- /wp:paragraph -->

<!-- wp:buttons {"style":{"spacing":{"margin":{"top":"var:preset|spacing|50"}}}} -->
<div class="wp-block-buttons" style="margin-top:var(--wp--preset--spacing--50)"><!-- wp:button -->
<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="/find-an-agent/">Book a spring checkup</a></div>
<!-- /wp:button -->

<!-- wp:button {"className":"is-style-outline"} -->
<div class="wp-block-button is-style-outline"><a class="wp-block-button__link wp-element-button" href="#what-we-review">See what we review</a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons --></div></section>
<!-- /wp:cover -->

<!-- wp:group {"tagName":"section","metadata":{"name":"How it works"},"align":"full","style":{"spacing":{"padding":{"top":"var:preset|spacing|70","bottom":"var:preset|spacing|70"},"blockGap":"var:preset|spacing|50"}},"layout":{"type":"constrained","contentSize":"var(--wp--style--global--wide-size)"},"templateLock":"contentOnly"} -->
<section class="wp-block-group alignfull" style="padding-top:var(--wp--preset--spacing--70);padding-bottom:var(--wp--preset--spacing--70)"><!-- wp:heading -->
<h2 class="wp-block-heading">How the checkup works</h2>
<!-- /wp:heading -->

<!-- wp:group {"style":{"spacing":{"blockGap":"var:preset|spacing|40"}},"layout":{"type":"grid","columnCount":3,"minimumColumnWidth":"16rem"}} -->
<div class="wp-block-group"><!-- wp:group {"metadata":{"name":"Step 1"},"className":"is-style-tile-deep","style":{"spacing":{"blockGap":"var:preset|spacing|20"}},"layout":{"type":"default"}} -->
<div class="wp-block-group is-style-tile-deep"><!-- wp:paragraph {"fontSize":"xx-large","style":{"typography":{"lineHeight":"1"}}} -->
<p class="has-xx-large-font-size" style="line-height:1">1</p>
<!-- /wp:paragraph -->

<!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading">Pick a time</h3>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>Call your agent or request a time online. Mornings, evenings and rainy days all work.</p>
<!-- /wp:paragraph --></div>
<!-- /wp:group -->

<!-- wp:group {"metadata":{"name":"Step 2"},"className":"is-style-tile-warm","style":{"spacing":{"blockGap":"var:preset|spacing|20"}},"layout":{"type":"default"}} -->
<div class="wp-block-group is-style-tile-warm"><!-- wp:paragraph {"fontSize":"xx-large","style":{"typography":{"lineHeight":"1"}}} -->
<p class="has-xx-large-font-size" style="line-height:1">2</p>
<!-- /wp:paragraph -->

<!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading">Bring your list</h3>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>Anything you bought, built, sold or rented since last spring. A rough list is plenty.</p>
<!-- /wp:paragraph --></div>
<!-- /wp:group -->

<!-- wp:group {"metadata":{"name":"Step 3"},"className":"is-style-tile-bright","style":{"spacing":{"blockGap":"var:preset|spacing|20"}},"layout":{"type":"default"}} -->
<div class="wp-block-group is-style-tile-bright"><!-- wp:paragraph {"fontSize":"xx-large","style":{"typography":{"lineHeight":"1"}}} -->
<p class="has-xx-large-font-size" style="line-height:1">3</p>
<!-- /wp:paragraph -->

<!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading">Leave with a plan</h3>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>Your agent tells you what changed, what it costs and what you can skip. No pressure to buy.</p>
<!-- /wp:paragraph --></div>
<!-- /wp:group --></div>
<!-- /wp:group --></section>
<!-- /wp:group -->

<!-- wp:group {"tagName":"section","metadata":{"name":"What we review"},"anchor":"what-we-review","align":"full","className":"is-style-section-soft","style":{"spacing":{"padding":{"top":"var:preset|spacing|70","bottom":"var:preset|spacing|70"}}},"layout":{"type":"constrained","contentSize":"var(--wp--style--global--wide-size)"},"templateLock":"contentOnly"} -->
<section id="what-we-review" class="wp-block-group alignfull is-style-section-soft" style="padding-top:var(--wp--preset--spacing--70);padding-bottom:var(--wp--preset--spacing--70)"><!-- wp:columns {"style":{"spacing":{"blockGap":{"top":"var:preset|spacing|40","left":"var:preset|spacing|60"}}}} -->
<div class="wp-block-columns"><!-- wp:column {"width":"40%"} -->
<div class="wp-block-column" style="flex-basis:40%"><!-- wp:heading -->
<h2 class="wp-block-heading">What we review</h2>
<!-- /wp:heading --></div>
<!-- /wp:column -->

<!-- wp:column -->
<div class="wp-block-column"><!-- wp:list -->
<ul class="wp-block-list"><!-- wp:list-item -->
<li>Buildings, and anything you added or took down since last spring</li>
<!-- /wp:list-item -->

<!-- wp:list-item -->
<li>Equipment you bought, sold or rent</li>
<!-- /wp:list-item -->

<!-- wp:list-item -->
<li>Acres you added, and ground you rent out</li>
<!-- /wp:list-item -->

<!-- wp:list-item -->
<li>Liability for custom work and hired help</li>
<!-- /wp:list-item -->

<!-- wp:list-item -->
<li>Your home and vehicles, so nothing falls between policies</li>
<!-- /wp:list-item --></ul>
<!-- /wp:list --></div>
<!-- /wp:column --></div>
<!-- /wp:columns --></section>
<!-- /wp:group -->

<!-- wp:pattern {"slug":"lark-ridge/testimonial"} /-->

<!-- wp:group {"tagName":"section","metadata":{"name":"Call to action"},"align":"full","className":"is-style-section-dark","style":{"spacing":{"padding":{"top":"var:preset|spacing|70","bottom":"var:preset|spacing|70"},"blockGap":"var:preset|spacing|40"}},"layout":{"type":"constrained","contentSize":"var(--wp--style--global--wide-size)"},"templateLock":"contentOnly"} -->
<section class="wp-block-group alignfull is-style-section-dark" style="padding-top:var(--wp--preset--spacing--70);padding-bottom:var(--wp--preset--spacing--70)"><!-- wp:group {"style":{"spacing":{"blockGap":"var:preset|spacing|30"}},"layout":{"type":"constrained","contentSize":"40rem","justifyContent":"left"}} -->
<div class="wp-block-group"><!-- wp:heading -->
<h2 class="wp-block-heading">Book your spring checkup</h2>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>Checkups run [campaign dates]. Call your agent, or find one near you and request a time.</p>
<!-- /wp:paragraph --></div>
<!-- /wp:group -->

<!-- wp:buttons -->
<div class="wp-block-buttons"><!-- wp:button -->
<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="/find-an-agent/">Find your agent</a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons --></section>
<!-- /wp:group -->

<?php
// The "Add a section" box, offering Lark Ridge sections (Section Sets plugin). Editor only.
if ( class_exists( '\\SectionSets\\Sets' ) ) {
	echo \SectionSets\Sets::markup( 'lark-ridge-sections' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- block markup built by the plugin.
}
?>
