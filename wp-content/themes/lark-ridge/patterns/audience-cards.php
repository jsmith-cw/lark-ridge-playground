<?php
/**
 * Title: Audience cards
 * Slug: lark-ridge/audience-cards
 * Categories: lark-ridge-sections
 * Keywords: audience, cards, farm, ranch, home, auto, business
 * Viewport width: 1400
 * Description: Three doorways into the site: Farm and ranch (the largest), Home and auto, and Business. Use it on the home page or anywhere visitors need to choose their path.
 *
 * @package lark-ridge
 */

?>
<!-- wp:group {"tagName":"section","metadata":{"name":"Who we cover"},"align":"full","className":"is-style-section-soft","style":{"spacing":{"padding":{"top":"var:preset|spacing|70","bottom":"var:preset|spacing|70"},"blockGap":"var:preset|spacing|50"}},"layout":{"type":"constrained","contentSize":"75rem"},"templateLock":"contentOnly"} -->
<section class="wp-block-group alignfull is-style-section-soft" style="padding-top:var(--wp--preset--spacing--70);padding-bottom:var(--wp--preset--spacing--70)"><!-- wp:heading -->
<h2 class="wp-block-heading">Who we cover</h2>
<!-- /wp:heading -->

<!-- wp:columns {"style":{"spacing":{"blockGap":{"top":"var:preset|spacing|40","left":"var:preset|spacing|40"}}}} -->
<div class="wp-block-columns"><!-- wp:column {"width":"58%","className":"is-style-card","style":{"spacing":{"blockGap":"var:preset|spacing|30"}}} -->
<div class="wp-block-column is-style-card" style="flex-basis:58%"><!-- wp:image {"sizeSlug":"full","linkDestination":"none"} -->
<figure class="wp-block-image size-full"><img src="<?php echo esc_url( get_theme_file_uri( 'assets/images/farm-yard.svg' ) ); ?>" alt="Illustration of a barn and grain bin on the horizon"/></figure>
<!-- /wp:image -->

<!-- wp:heading {"level":3,"fontSize":"x-large"} -->
<h3 class="wp-block-heading has-x-large-font-size">Farm and ranch</h3>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>Equipment, outbuildings, livestock and the house in the middle of it all, written by an agent who has walked a yard like yours.</p>
<!-- /wp:paragraph -->

<!-- wp:paragraph -->
<p><a href="/farm-and-ranch/">Farm and ranch coverage</a></p>
<!-- /wp:paragraph --></div>
<!-- /wp:column -->

<!-- wp:column {"style":{"spacing":{"blockGap":"var:preset|spacing|40"}}} -->
<div class="wp-block-column"><!-- wp:group {"className":"is-style-card","style":{"spacing":{"blockGap":"var:preset|spacing|30"}},"layout":{"type":"default"}} -->
<div class="wp-block-group is-style-card"><!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading">Home and auto</h3>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>One agent for the house, the pickup and the teenager learning to drive it.</p>
<!-- /wp:paragraph -->

<!-- wp:paragraph -->
<p><a href="/home-and-auto/">Home and auto coverage</a></p>
<!-- /wp:paragraph --></div>
<!-- /wp:group -->

<!-- wp:group {"className":"is-style-card","style":{"spacing":{"blockGap":"var:preset|spacing|30"}},"layout":{"type":"default"}} -->
<div class="wp-block-group is-style-card"><!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading">Business</h3>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>Main Street shops, contractors and co-ops, covered the way you actually work.</p>
<!-- /wp:paragraph -->

<!-- wp:paragraph -->
<p><a href="/business/">Business coverage</a></p>
<!-- /wp:paragraph --></div>
<!-- /wp:group --></div>
<!-- /wp:column --></div>
<!-- /wp:columns --></section>
<!-- /wp:group -->
