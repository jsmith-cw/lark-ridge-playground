<?php
/**
 * Title: Audience hub: Farm and ranch
 * Slug: lark-ridge/page-farm-ranch-hub
 * Categories: lark-ridge-pages
 * Keywords: starter, audience, hub, farm, ranch, agriculture
 * Block Types: core/post-content
 * Post Types: page, wp_template
 * Viewport width: 1400
 * Description: For a page that gathers everything one audience needs, like farmers and ranchers. It has a hero, a card for each kind of coverage, a customer story, common questions and a search that shows only farm and ranch agents.
 *
 * wp_template keeps this offered when Show template is on: the page editor then asks for the template's patterns, not the page's.
 *
 * @package lark-ridge
 */

defined( 'ABSPATH' ) || exit;
?>
<!-- wp:cover {"url":"<?php echo esc_url( get_theme_file_uri( 'assets/images/prairie-sunrise.svg' ) ); ?>","alt":"Illustration of a prairie horizon at sunrise","dimRatio":0,"overlayColor":"contrast","isUserOverlayColor":true,"isDark":false,"tagName":"section","metadata":{"name":"Hero"},"align":"full","className":"is-style-hero-field-band","layout":{"type":"default"},"templateLock":"contentOnly"} -->
<section class="wp-block-cover alignfull is-light is-style-hero-field-band"><span aria-hidden="true" class="wp-block-cover__background has-contrast-background-color has-background-dim-0 has-background-dim"></span><img class="wp-block-cover__image-background" alt="Illustration of a prairie horizon at sunrise" src="<?php echo esc_url( get_theme_file_uri( 'assets/images/prairie-sunrise.svg' ) ); ?>" data-object-fit="cover"/><div class="wp-block-cover__inner-container"><!-- wp:heading {"level":1} -->
<h1 class="wp-block-heading">Farm and ranch insurance from people who know the work</h1>
<!-- /wp:heading -->

<!-- wp:paragraph {"fontSize":"large"} -->
<p class="has-large-font-size">From the shop to the shelterbelt, Lark Ridge agents cover farms and ranches across the region. Most of them grew up on one.</p>
<!-- /wp:paragraph -->

<!-- wp:buttons {"style":{"spacing":{"margin":{"top":"var:preset|spacing|50"}}}} -->
<div class="wp-block-buttons" style="margin-top:var(--wp--preset--spacing--50)"><!-- wp:button -->
<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="/find-an-agent/?line=farm-ranch">Find a farm agent</a></div>
<!-- /wp:button -->

<!-- wp:button {"className":"is-style-outline"} -->
<div class="wp-block-button is-style-outline"><a class="wp-block-button__link wp-element-button" href="/find-an-agent/">Get a quote</a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons --></div></section>
<!-- /wp:cover -->

<!-- wp:group {"tagName":"section","metadata":{"name":"Coverage for the whole operation"},"align":"full","className":"is-style-section-soft","style":{"spacing":{"padding":{"top":"var:preset|spacing|70","bottom":"var:preset|spacing|70"},"blockGap":"var:preset|spacing|50"}},"layout":{"type":"constrained","contentSize":"var(--wp--style--global--wide-size)"},"templateLock":"contentOnly"} -->
<section class="wp-block-group alignfull is-style-section-soft" style="padding-top:var(--wp--preset--spacing--70);padding-bottom:var(--wp--preset--spacing--70)"><!-- wp:group {"style":{"spacing":{"blockGap":"var:preset|spacing|30"}},"layout":{"type":"constrained","contentSize":"42rem","justifyContent":"left"}} -->
<div class="wp-block-group"><!-- wp:heading -->
<h2 class="wp-block-heading">Coverage for the whole operation</h2>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>Your agent puts these together into one plan, so the house, the shop and the cattle aren’t on three different policies with three different renewal dates.</p>
<!-- /wp:paragraph --></div>
<!-- /wp:group -->

<!-- wp:group {"style":{"spacing":{"blockGap":"var:preset|spacing|40"}},"layout":{"type":"grid","minimumColumnWidth":"20rem"}} -->
<div class="wp-block-group"><!-- wp:group {"className":"is-style-card","style":{"spacing":{"blockGap":"var:preset|spacing|20"}},"layout":{"type":"default"}} -->
<div class="wp-block-group is-style-card"><!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading">Farm property and buildings</h3>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>The house, barns, shops, bins and the contents inside them.</p>
<!-- /wp:paragraph -->

<!-- wp:paragraph -->
<p><a href="/get-a-quote/?line=farm-ranch">Get a quote</a></p>
<!-- /wp:paragraph --></div>
<!-- /wp:group -->

<!-- wp:group {"className":"is-style-card","style":{"spacing":{"blockGap":"var:preset|spacing|20"}},"layout":{"type":"default"}} -->
<div class="wp-block-group is-style-card"><!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading">Equipment and machinery</h3>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>Tractors, combines, sprayers and the tools in the shop, owned or rented.</p>
<!-- /wp:paragraph -->

<!-- wp:paragraph -->
<p><a href="/get-a-quote/?line=farm-ranch">Get a quote</a></p>
<!-- /wp:paragraph --></div>
<!-- /wp:group -->

<!-- wp:group {"className":"is-style-card","style":{"spacing":{"blockGap":"var:preset|spacing|20"}},"layout":{"type":"default"}} -->
<div class="wp-block-group is-style-card"><!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading">Livestock</h3>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>Cattle, horses and other animals, in the pasture or on the road to the sale barn.</p>
<!-- /wp:paragraph -->

<!-- wp:paragraph -->
<p><a href="/get-a-quote/?line=farm-ranch">Get a quote</a></p>
<!-- /wp:paragraph --></div>
<!-- /wp:group -->

<!-- wp:group {"className":"is-style-card","style":{"spacing":{"blockGap":"var:preset|spacing|20"}},"layout":{"type":"default"}} -->
<div class="wp-block-group is-style-card"><!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading">Crop insurance</h3>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>Protection for your yield and revenue when the weather doesn’t cooperate.</p>
<!-- /wp:paragraph -->

<!-- wp:paragraph -->
<p><a href="/get-a-quote/?line=crop">Get a quote</a></p>
<!-- /wp:paragraph --></div>
<!-- /wp:group -->

<!-- wp:group {"className":"is-style-card","style":{"spacing":{"blockGap":"var:preset|spacing|20"}},"layout":{"type":"default"}} -->
<div class="wp-block-group is-style-card"><!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading">Farm and ranch liability</h3>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>For the neighbor who slips in the yard, custom work and hired help.</p>
<!-- /wp:paragraph -->

<!-- wp:paragraph -->
<p><a href="/get-a-quote/?line=farm-ranch">Get a quote</a></p>
<!-- /wp:paragraph --></div>
<!-- /wp:group --></div>
<!-- /wp:group --></section>
<!-- /wp:group -->

<!-- wp:pattern {"slug":"lark-ridge/testimonial"} /-->

<!-- wp:group {"tagName":"section","metadata":{"name":"Farm and ranch questions"},"align":"full","style":{"spacing":{"padding":{"top":"var:preset|spacing|70","bottom":"var:preset|spacing|70"},"blockGap":"var:preset|spacing|50"}},"layout":{"type":"constrained","contentSize":"48rem"},"templateLock":"contentOnly"} -->
<section class="wp-block-group alignfull" style="padding-top:var(--wp--preset--spacing--70);padding-bottom:var(--wp--preset--spacing--70)"><!-- wp:heading -->
<h2 class="wp-block-heading">Farm and ranch questions</h2>
<!-- /wp:heading -->

<!-- wp:accordion -->
<div role="group" class="wp-block-accordion"><!-- wp:accordion-item -->
<div class="wp-block-accordion-item"><!-- wp:accordion-heading -->
<h3 class="wp-block-accordion-heading has-icon has-icon-right"><button type="button" class="wp-block-accordion-heading__toggle"><span class="wp-block-accordion-heading__toggle-title">Is my house covered under my farm policy?</span><span class="wp-block-accordion-heading__toggle-icon" aria-hidden="true">+</span></button></h3>
<!-- /wp:accordion-heading -->

<!-- wp:accordion-panel -->
<div role="region" class="wp-block-accordion-panel"><!-- wp:paragraph -->
<p>It can be. Most farm policies include the farmhouse along with the outbuildings, so you deal with one agent and one renewal.</p>
<!-- /wp:paragraph --></div>
<!-- /wp:accordion-panel --></div>
<!-- /wp:accordion-item -->

<!-- wp:accordion-item -->
<div class="wp-block-accordion-item"><!-- wp:accordion-heading -->
<h3 class="wp-block-accordion-heading has-icon has-icon-right"><button type="button" class="wp-block-accordion-heading__toggle"><span class="wp-block-accordion-heading__toggle-title">Do you cover rented ground and equipment?</span><span class="wp-block-accordion-heading__toggle-icon" aria-hidden="true">+</span></button></h3>
<!-- /wp:accordion-heading -->

<!-- wp:accordion-panel -->
<div role="region" class="wp-block-accordion-panel"><!-- wp:paragraph -->
<p>Yes. Tell your agent what you own, rent and borrow, and they will make sure nothing falls through the gaps.</p>
<!-- /wp:paragraph --></div>
<!-- /wp:accordion-panel --></div>
<!-- /wp:accordion-item -->

<!-- wp:accordion-item -->
<div class="wp-block-accordion-item"><!-- wp:accordion-heading -->
<h3 class="wp-block-accordion-heading has-icon has-icon-right"><button type="button" class="wp-block-accordion-heading__toggle"><span class="wp-block-accordion-heading__toggle-title">When should I review my crop coverage?</span><span class="wp-block-accordion-heading__toggle-icon" aria-hidden="true">+</span></button></h3>
<!-- /wp:accordion-heading -->

<!-- wp:accordion-panel -->
<div role="region" class="wp-block-accordion-panel"><!-- wp:paragraph -->
<p>Before the sales closing date for your crops, which is usually early spring. Your agent will remind you when it’s coming up.</p>
<!-- /wp:paragraph --></div>
<!-- /wp:accordion-panel --></div>
<!-- /wp:accordion-item --></div>
<!-- /wp:accordion --></section>
<!-- /wp:group -->

<?php
/*
 * The agent finder, set to farm and ranch agents (its Which agents setting),
 * docked on a Bright tile. Without the agent directory plugin, the plain
 * Find an agent band instead.
 */
if ( class_exists( '\\AgentDirectory\\Plugin' ) ) :
	?>
<!-- wp:group {"tagName":"section","metadata":{"name":"Find a farm and ranch agent"},"align":"full","style":{"spacing":{"padding":{"top":"var:preset|spacing|70","bottom":"var:preset|spacing|70"},"blockGap":"0"}},"layout":{"type":"constrained","contentSize":"var(--wp--style--global--wide-size)"}} -->
<section class="wp-block-group alignfull" style="padding-top:var(--wp--preset--spacing--70);padding-bottom:var(--wp--preset--spacing--70)"><!-- wp:group {"metadata":{"name":"Tile"},"className":"is-style-tile-bright has-shapes-fields","style":{"spacing":{"blockGap":"var:preset|spacing|20"}},"layout":{"type":"constrained","contentSize":"36rem","justifyContent":"left"}} -->
<div class="wp-block-group is-style-tile-bright has-shapes-fields"><!-- wp:heading -->
<h2 class="wp-block-heading">Find a farm and ranch agent</h2>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>Search by town or ZIP code to see the agents who write farm and ranch coverage, nearest first.</p>
<!-- /wp:paragraph --></div>
<!-- /wp:group -->

<!-- wp:agent-directory/finder {"prompt":"","lines":["farm-ranch"],"className":"is-style-docked"} /--></section>
<!-- /wp:group -->
<?php else : ?>
<!-- wp:pattern {"slug":"lark-ridge/find-an-agent-band"} /-->
<?php endif; ?>

<?php
// The "Add a section" box, offering Lark Ridge sections (Section Sets plugin). Editor only.
if ( class_exists( '\\SectionSets\\Sets' ) ) {
	echo \SectionSets\Sets::markup( 'lark-ridge-sections' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- block markup built by the plugin.
}
?>
