<?php
/**
 * Archive Device Price Template - HackersShikkhok
 * URL: /device-prices/
 * Mobile-First · Light/Dark Auto Parity · Unified Tokens · Guarded AdSense
 */

declare(strict_types=1);

get_header();

$brands = get_terms( array(
    'taxonomy'   => 'device_brand',
    'hide_empty' => false,
) );
global $wp_query;
$current_paged = max( 1, (int) get_query_var( 'paged' ) );
$total_pages   = (int) $wp_query->max_num_pages;
?>

<main id="primary" class="site-main hs-archive-prices-page hs-portal-shell">
    <div class="hs-portal-container">

        <nav class="hs-breadcrumb" aria-label="Breadcrumb">
            <a href="<?php echo esc_url( home_url( '/' ) ); ?>">Home</a>
            <span>/</span>
            <span style="color:var(--hs-text-main);font-weight:700;">Device Prices</span>
        </nav>

        <header class="hs-portal-hero">
            <span class="hs-portal-kicker hs-portal-kicker--tools">💰 BANGLADESH BDT PRICING DIRECTORY</span>
            <h1 class="hs-portal-title">Mobile &amp; Hardware Prices in Bangladesh</h1>
            <p class="hs-portal-subtitle" style="max-width:74ch;">
                Check verified BDT prices, official vs retail market variants, RAM &amp; storage options, and showroom availability across Bangladesh.
            </p>
            <?php
            if ( class_exists( '\\HackersShikkhok\\Theme\\Modules\\SEO\\SocialShareImageEngine' ) ) :
                $price_og = \HackersShikkhok\Theme\Modules\SEO\SocialShareImageEngine::resolve_hub_og_image( 'prices' );
                if ( ! empty( $price_og['url'] ) ) :
            ?>
                <figure style="margin:14px 0 0;max-width:360px;">
                    <img src="<?php echo esc_url( (string) $price_og['url'] ); ?>"
                         alt="Mobile &amp; Hardware Prices in Bangladesh — HackersShikkhok"
                         width="<?php echo (int) ( $price_og['width'] ?? 1200 ); ?>"
                         height="<?php echo (int) ( $price_og['height'] ?? 630 ); ?>"
                         decoding="async"
                         style="width:100%;height:auto;aspect-ratio:1200/630;border-radius:14px;object-fit:cover;display:block;border:1px solid var(--hs-border-line);" />
                </figure>
            <?php endif; endif; ?>
        </header>

        <?php if ( ! empty( $brands ) && ! is_wp_error( $brands ) ) : ?>
            <div style="display:flex; gap:8px; flex-wrap:wrap; margin-bottom:22px; align-items:center;">
                <span style="font-size:12px; font-weight:700; color:var(--hs-text-muted); margin-right:4px;">Filter by Brand:</span>
                <a href="<?php echo esc_url( home_url( '/device-prices/' ) ); ?>" class="hs-btn-pillar hs-btn-pillar--tools" style="min-height:32px; padding:4px 12px; font-size:12px;">All Brands</a>
                <?php foreach ( $brands as $b ) : ?>
                    <a href="<?php echo esc_url( get_term_link( $b ) ); ?>" class="hs-btn-ghost" style="min-height:32px; padding:4px 12px; font-size:12px;">
                        <?php echo esc_html( $b->name ); ?>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <div class="hs-portal-split">
            <div style="min-width:0;">
                <?php if ( have_posts() ) : ?>
                    <div class="hs-ds-grid">
                        <?php while ( have_posts() ) : the_post();
                            if ( function_exists( 'hs_render_card' ) ) {
                                hs_render_card( get_post(), 'standard', array( 'show_cta' => true ) );
                            }
                        endwhile; ?>
                    </div>

                    <?php
                    if ( function_exists( 'hs_render_pagination_bar' ) ) {
                        hs_render_pagination_bar( $current_paged, $total_pages );
                    } else {
                        the_posts_pagination( array( 'mid_size' => 2 ) );
                    }
                    ?>
                <?php else : ?>
                    <div class="hs-surface-card" style="text-align:center; padding:32px; color:var(--hs-text-muted);">
                        <p style="font-size:15px; margin:0 0 12px;">No published price listings found yet.</p>
                        <a href="<?php echo esc_url( home_url( '/new-post/' ) ); ?>" class="hs-btn-pillar hs-btn-pillar--tools">+ Add Price Listing</a>
                    </div>
                <?php endif; ?>

                <?php if ( class_exists( '\HackersShikkhok\Theme\Modules\Monetization\AdSenseAutomationEngine' ) ) : ?>
                    <?php \HackersShikkhok\Theme\Modules\Monetization\AdSenseAutomationEngine::render_ad_slot_guarded( 'archive_footer' ); ?>
                <?php endif; ?>
            </div>

            <?php get_sidebar(); ?>
        </div>

    </div>
</main>

<?php
get_footer();
