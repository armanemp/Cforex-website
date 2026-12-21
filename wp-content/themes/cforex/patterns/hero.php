<?php
/**
 * Title: CFOREX Atlas Hero
 * Slug: cforex/hero
 * Categories: cforex, featured
 * Viewport Width: 1480
 * Description: Responsive Atlas hero with an animated illustrative MetaTrader-style chart.
 */
?>
<!-- wp:group {"align":"full","className":"cf-hero","layout":{"type":"constrained"}} -->
<div class="wp-block-group alignfull cf-hero">
	<!-- wp:columns {"verticalAlignment":"center","className":"cf-hero-grid"} -->
	<div class="wp-block-columns are-vertically-aligned-center cf-hero-grid">
		<!-- wp:column {"verticalAlignment":"center","width":"42%"} -->
		<div class="wp-block-column is-vertically-aligned-center" style="flex-basis:42%">
			<!-- wp:paragraph {"className":"cf-eyebrow"} -->
			<p class="cf-eyebrow">CFOREX ATLAS · METATRADER 5</p>
			<!-- /wp:paragraph -->
			<!-- wp:heading {"level":1,"className":"cf-display-title"} -->
			<h1 class="wp-block-heading cf-display-title">Trade smarter. Read the market with clarity.</h1>
			<!-- /wp:heading -->
			<!-- wp:paragraph {"className":"cf-lead"} -->
			<p class="cf-lead">The right tools make analysis clearer. Supply-and-demand knowledge, price confirmation and risk management make decisions stronger.</p>
			<!-- /wp:paragraph -->
			<!-- wp:buttons {"className":"cf-hero-actions"} -->
			<div class="wp-block-buttons cf-hero-actions">
				<!-- wp:button {"className":"cf-button-primary"} -->
				<div class="wp-block-button cf-button-primary"><a class="wp-block-button__link wp-element-button" href="#bundle">Explore CFOREX Atlas</a></div>
				<!-- /wp:button -->
				<!-- wp:button {"className":"is-style-outline cf-button-outline"} -->
				<div class="wp-block-button is-style-outline cf-button-outline"><a class="wp-block-button__link wp-element-button" href="#features">Discover features</a></div>
				<!-- /wp:button -->
			</div>
			<!-- /wp:buttons -->
		</div>
		<!-- /wp:column -->
		<!-- wp:column {"verticalAlignment":"center","width":"58%"} -->
		<div class="wp-block-column is-vertically-aligned-center" style="flex-basis:58%">
			<!-- wp:group {"className":"cf-visual-panel cf-chart-panel","layout":{"type":"constrained"}} -->
			<div class="wp-block-group cf-visual-panel cf-chart-panel">
				<!-- wp:shortcode -->
				[cforex_hero_chart]
				<!-- /wp:shortcode -->
			</div>
			<!-- /wp:group -->
		</div>
		<!-- /wp:column -->
	</div>
	<!-- /wp:columns -->
</div>
<!-- /wp:group -->
