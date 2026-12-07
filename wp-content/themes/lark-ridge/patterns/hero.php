<?php
/**
 * Title: Hero
 * Slug: lark-ridge/hero
 * Categories: lark-ridge-sections, banner
 * Keywords: hero, banner, cover, header
 * Viewport width: 1400
 * Description: The big opening section at the top of a page: a headline, a short introduction and two buttons. Use one per page, at the very top. To change its look, select it and choose Split, Field band, Plain or Photo under Styles.
 *
 * @package lark-ridge
 */

defined( 'ABSPATH' ) || exit;
?>
<!-- wp:cover {"url":"<?php echo esc_url( get_theme_file_uri( 'assets/images/prairie-sunrise.svg' ) ); ?>","alt":"Illustration of a prairie horizon at sunrise","dimRatio":0,"overlayColor":"contrast","isUserOverlayColor":true,"isDark":false,"tagName":"section","metadata":{"name":"Hero"},"align":"full","className":"is-style-hero-split","layout":{"type":"default"},"templateLock":"contentOnly"} -->
<section class="wp-block-cover alignfull is-light is-style-hero-split"><span aria-hidden="true" class="wp-block-cover__background has-contrast-background-color has-background-dim-0 has-background-dim"></span><img class="wp-block-cover__image-background" alt="Illustration of a prairie horizon at sunrise" src="<?php echo esc_url( get_theme_file_uri( 'assets/images/prairie-sunrise.svg' ) ); ?>" data-object-fit="cover"/><div class="wp-block-cover__inner-container"><!-- wp:heading {"level":1} -->
<h1 class="wp-block-heading">Coverage from someone who knows your road.</h1>
<!-- /wp:heading -->

<!-- wp:paragraph {"fontSize":"large"} -->
<p class="has-large-font-size">Lark Ridge insures homes, farms and businesses through local agents in towns across North Dakota. Find the one near you and talk it through in person.</p>
<!-- /wp:paragraph -->

<!-- wp:buttons {"style":{"spacing":{"margin":{"top":"var:preset|spacing|50"}}}} -->
<div class="wp-block-buttons" style="margin-top:var(--wp--preset--spacing--50)"><!-- wp:button -->
<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="/find-an-agent/">Find an agent</a></div>
<!-- /wp:button -->

<!-- wp:button {"className":"is-style-outline"} -->
<div class="wp-block-button is-style-outline"><a class="wp-block-button__link wp-element-button" href="/get-a-quote/">Get a quote</a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons --></div></section>
<!-- /wp:cover -->
