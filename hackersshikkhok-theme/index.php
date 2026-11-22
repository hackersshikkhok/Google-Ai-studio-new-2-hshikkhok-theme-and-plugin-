<?php
/**
 * Default Fallback Index Template - HackersShikkhok
 * Mobile-First · Light/Dark Auto Parity · Unified Cards
 */
declare(strict_types=1);

get_header();

global $wp_query;
$current_paged = max( 1, (int) get_query_var( 'paged' ) );
$total_pages   = (int) $wp_query->max_num_pages;
?>
<main id="primary" class="site-main hs-portal-shell">
    <div class="hs-portal-container">
        <?php
        if ( ( is_home() || is_front_page() ) && ! is_paged() ) {
            get_template_part( 'template-parts/hero-trending-slider' );
        }
        ?>

        <div class="hs-portal-split">
            <div style="min-width:0;">
                <?php if ( have_posts() ) : ?>
                    <div class="hs-ds-grid">
                        <?php while ( have_posts() ) : the_post();
                            if ( function_exists( 'hs_render_card' ) ) {
                                hs_render_card( get_post(), 'standard', array( 'show_cta' => true ) );
                            } else {
                                get_template_part( 'template-parts/post-card' );
                            }
                        endwhile; ?>
                    </div>
                    <?php
                    if ( function_exists( 'hs_render_pagination_bar' ) ) {
                        hs_render_pagination_bar( $current_paged, $total_pages );
                    } else {
                        the_posts_pagination();
                    }
                    ?>
                <?php else : ?>
                    <div class="hs-surface-card" style="text-align:center; padding:32px; color:var(--hs-text-muted);">
                        No content found.
                    </div>
                <?php endif; ?>
            </div>

            <?php get_sidebar(); ?>
        </div>
    </div>
</main>
<?php
get_footer();
