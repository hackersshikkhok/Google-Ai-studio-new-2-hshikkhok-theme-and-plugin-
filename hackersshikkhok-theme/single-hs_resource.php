<?php
/**
 * Single Downloadable Resource Template - HackersShikkhok
 * CPT: hs_resource (Routed via router.php)
 * Mobile-First · Light/Dark Auto Parity · Verified Checksum Ledger · Guarded AdSense
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

get_header();

while ( have_posts() ) :
    the_post();
    $post_id      = (int) get_the_ID();
    $download_url = (string) get_post_meta( $post_id, '_hs_resource_url', true );
    $file_size    = (string) ( get_post_meta( $post_id, '_hs_file_size', true ) ?: 'N/A' );
    $version      = (string) ( get_post_meta( $post_id, '_hs_version', true ) ?: 'v1.0' );
    $license      = (string) ( get_post_meta( $post_id, '_hs_license', true ) ?: 'MIT / Educational' );
    $sha256       = (string) get_post_meta( $post_id, '_hs_sha256', true );
    $format       = (string) ( get_post_meta( $post_id, '_hs_resource_format', true ) ?: 'PDF / Archive' );

    if ( class_exists( '\HackersShikkhok\Theme\Modules\Platform\MetricsManager' ) ) {
        \HackersShikkhok\Theme\Modules\Platform\MetricsManager::increment_views( $post_id );
        $views_count = \HackersShikkhok\Theme\Modules\Platform\MetricsManager::get_views( $post_id );
    } else {
        $views_count = (int) get_post_meta( $post_id, 'hs_views_count', true );
    }

    $has_ad_eng = class_exists( '\HackersShikkhok\Theme\Modules\Monetization\AdSenseAutomationEngine' );
?>

<main id="primary" class="site-main hs-single-resource-page hs-portal-shell">
    <div class="hs-portal-container">

        <nav class="hs-breadcrumb" aria-label="Breadcrumb">
            <a href="<?php echo esc_url( home_url( '/' ) ); ?>">Home</a>
            <span>/</span>
            <a href="<?php echo esc_url( home_url( '/categories/' ) ); ?>">Resources &amp; Kits</a>
            <span>/</span>
            <span style="color:var(--hs-text-main);font-weight:700;"><?php echo esc_html( wp_trim_words( get_the_title(), 7, '...' ) ); ?></span>
        </nav>

        <div class="hs-portal-split">
            <div style="min-width:0;">
                <header class="hs-portal-hero" style="display:flex; justify-content:space-between; align-items:flex-start; flex-wrap:wrap; gap:18px;">
                    <div style="flex:1; min-width:240px;">
                        <div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap; margin-bottom:10px;">
                            <span class="hs-portal-kicker hs-portal-kicker--tools">📦 VERIFIED RESOURCE</span>
                            <span class="hs-portal-kicker"><?php echo esc_html( $version ); ?></span>
                            <span class="hs-portal-kicker"><?php echo esc_html( $format ); ?></span>
                        </div>
                        <h1 class="hs-portal-title"><?php the_title(); ?></h1>
                        <div style="display:flex; align-items:center; gap:12px; flex-wrap:wrap; font-size:12.5px; color:var(--hs-text-muted); font-family:var(--font-mono); margin-top:8px;">
                            <span>👤 Author: <strong style="color:var(--hs-text-main);"><?php echo esc_html( get_the_author() ); ?></strong></span>
                            <span>•</span>
                            <span>📅 <?php echo esc_html( get_the_date( 'M j, Y' ) ); ?></span>
                            <span>•</span>
                            <span>👁 <?php echo esc_html( number_format( $views_count ) ); ?> views</span>
                        </div>
                    </div>

                    <?php if ( '' !== $download_url ) : ?>
                        <div style="display:flex; flex-direction:column; gap:6px; align-items:flex-start;">
                            <a href="<?php echo esc_url( $download_url ); ?>" target="_blank" rel="noopener noreferrer" class="hs-btn-pillar hs-btn-pillar--tools">
                                ⬇ Download Resource
                            </a>
                            <span style="font-size:11px; color:var(--hs-text-muted); font-family:var(--font-mono);">Size: <?php echo esc_html( $file_size ); ?></span>
                        </div>
                    <?php endif; ?>
                </header>

                <!-- Technical Artifact Spec Table -->
                <section class="hs-surface-card" style="margin-bottom:22px;">
                    <h2 style="font-size:1.15rem; font-weight:800; color:var(--hs-text-main); margin:0 0 12px;">🔒 Artifact Verification &amp; Metadata</h2>
                    <table class="hs-specs-table">
                        <tbody>
                            <tr><th>Package Version</th><td><?php echo esc_html( $version ); ?></td></tr>
                            <tr><th>Format &amp; Type</th><td><?php echo esc_html( $format ); ?></td></tr>
                            <tr><th>File Size</th><td><?php echo esc_html( $file_size ); ?></td></tr>
                            <tr><th>License</th><td><?php echo esc_html( $license ); ?></td></tr>
                            <?php if ( '' !== $sha256 ) : ?>
                                <tr><th>SHA-256 Checksum</th><td style="font-family:var(--font-mono); font-size:12px; word-break:break-all;"><?php echo esc_html( $sha256 ); ?></td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </section>

                <?php if ( has_post_thumbnail() ) : ?>
                    <div style="margin-bottom:22px; border-radius:var(--hs-radius-lg); overflow:hidden; border:1px solid var(--hs-border-line);">
                        <?php the_post_thumbnail( 'large', array( 'style' => 'width:100%; height:auto; display:block;' ) ); ?>
                    </div>
                <?php endif; ?>

                <article class="entry-content hs-article-body hs-surface-card" style="padding:clamp(18px, 3vw, 30px); margin-bottom:24px; font-size:16px; line-height:1.8;">
                    <?php the_content(); ?>
                </article>

                <?php if ( $has_ad_eng ) : ?>
                    <?php \HackersShikkhok\Theme\Modules\Monetization\AdSenseAutomationEngine::render_ad_slot_guarded( 'single_article_bottom' ); ?>
                <?php endif; ?>

                <?php
                $related_res = new \WP_Query( array(
                    'post_type'      => 'hs_resource',
                    'post_status'    => 'publish',
                    'post__not_in'   => array( $post_id ),
                    'posts_per_page' => 3,
                    'no_found_rows'  => true,
                ) );
                if ( $related_res->have_posts() ) :
                ?>
                    <section style="margin-top:26px;">
                        <h2 style="font-size:1.2rem; font-weight:800; color:var(--hs-text-main); margin:0 0 14px;">📦 Related Developer Resources</h2>
                        <div class="hs-ds-grid hs-ds-grid--3">
                            <?php
                            while ( $related_res->have_posts() ) :
                                $related_res->the_post();
                                if ( function_exists( 'hs_render_card' ) ) {
                                    hs_render_card( get_post(), 'standard', array( 'show_cta' => true ) );
                                }
                            endwhile;
                            wp_reset_postdata();
                            ?>
                        </div>
                    </section>
                <?php endif; ?>
            </div>

            <?php get_sidebar(); ?>
        </div>

    </div>
</main>

<?php
endwhile;
get_footer();
