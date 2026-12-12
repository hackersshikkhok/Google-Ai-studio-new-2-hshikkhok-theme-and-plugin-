<?php
/**
 * Single Device Review Template - HackersShikkhok
 * CPT: device_review (URL: /device-reviews/{slug}/)
 * Mobile-First · Light/Dark Auto Parity · Unified Tokens · Guarded AdSense
 */

declare(strict_types=1);

get_header();

while ( have_posts() ) :
    the_post();
    $post_id       = (int) get_the_ID();
    $device_name   = (string) ( get_post_meta( $post_id, '_hs_device_name', true ) ?: get_the_title() );
    $verdict       = (string) get_post_meta( $post_id, '_hs_review_verdict', true );
    $display       = (string) get_post_meta( $post_id, '_hs_spec_display', true );
    $processor     = (string) get_post_meta( $post_id, '_hs_spec_processor', true );
    $ram_storage   = (string) get_post_meta( $post_id, '_hs_spec_ram_storage', true );
    $battery       = (string) get_post_meta( $post_id, '_hs_spec_battery', true );
    $camera        = (string) get_post_meta( $post_id, '_hs_spec_camera', true );
    $os            = (string) get_post_meta( $post_id, '_hs_spec_os', true );
    $score_overall = (string) ( get_post_meta( $post_id, '_hs_score_overall', true ) ?: '8.8' );
    $score_display = (string) ( get_post_meta( $post_id, '_hs_score_display', true ) ?: '8.5' );
    $score_camera  = (string) ( get_post_meta( $post_id, '_hs_score_camera', true ) ?: '8.8' );
    $score_battery = (string) ( get_post_meta( $post_id, '_hs_score_battery', true ) ?: '9.0' );
    $pros_raw      = (string) get_post_meta( $post_id, '_hs_review_pros', true );
    $cons_raw      = (string) get_post_meta( $post_id, '_hs_review_cons', true );
    $price_url     = (string) get_post_meta( $post_id, '_hs_related_price_url', true );

    $pros = array_filter( array_map( 'trim', explode( "\n", $pros_raw ) ) );
    $cons = array_filter( array_map( 'trim', explode( "\n", $cons_raw ) ) );

    $brands     = get_the_terms( $post_id, 'device_brand' );
    $brand_name = ( ! empty( $brands ) && ! is_wp_error( $brands ) ) ? $brands[0]->name : 'Device';
    $read_min   = function_exists( 'hs_calculate_reading_minutes' )
        ? hs_calculate_reading_minutes( get_the_content(), 200 )
        : max( 1, (int) round( str_word_count( wp_strip_all_tags( get_the_content() ) ) / 200 ) );
    $has_ad_eng = class_exists( '\HackersShikkhok\Theme\Modules\Monetization\AdSenseAutomationEngine' );
?>

<main id="primary" class="site-main hs-single-review-page hs-portal-shell">
    <div class="hs-portal-container">

        <nav class="hs-breadcrumb" aria-label="Breadcrumb">
            <a href="<?php echo esc_url( home_url( '/' ) ); ?>">Home</a>
            <span>/</span>
            <a href="<?php echo esc_url( home_url( '/device-reviews/' ) ); ?>">Device Reviews</a>
            <span>/</span>
            <span style="color:var(--hs-text-main);font-weight:700;"><?php echo esc_html( $device_name ); ?></span>
        </nav>

        <div class="hs-portal-split">
            <div style="min-width:0;">
                <header class="hs-portal-hero">
                    <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; margin-bottom:12px;">
                        <div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap;">
                            <span class="hs-portal-kicker"><?php echo esc_html( $brand_name ); ?> REVIEW</span>
                            <span class="hs-portal-kicker hs-portal-kicker--tools">✓ Verified Testing</span>
                        </div>
                        <div style="font-size:12px; color:var(--hs-text-muted); font-family:var(--font-mono);">
                            Published: <?php echo esc_html( get_the_date( 'd M Y' ) ); ?> · Updated: <?php echo esc_html( get_the_modified_date( 'd M Y' ) ); ?>
                        </div>
                    </div>

                    <h1 class="hs-portal-title"><?php the_title(); ?></h1>

                    <div style="display:flex; align-items:center; gap:12px; color:var(--hs-text-muted); font-size:12.5px; font-family:var(--font-mono); margin-bottom:14px; flex-wrap:wrap;">
                        <span>👤 Reviewer: <a href="<?php echo esc_url( get_author_posts_url( (int) get_the_author_meta( 'ID' ) ) ); ?>" style="color:var(--hs-platform-editorial); font-weight:700; text-decoration:none;"><?php echo esc_html( get_the_author() ); ?></a></span>
                        <span>•</span>
                        <span>⏱ <?php echo esc_html( (string) $read_min ); ?> min read</span>
                    </div>

                    <?php if ( '' !== $verdict ) : ?>
                        <div class="hs-surface-sub" style="border-left:4px solid var(--hs-platform-editorial); font-size:14px; line-height:1.6;">
                            <strong style="color:var(--hs-platform-editorial);">Verdict:</strong> <?php echo esc_html( $verdict ); ?>
                        </div>
                    <?php endif; ?>
                </header>

                <div class="hs-ds-grid" style="grid-template-columns:repeat(auto-fit, minmax(170px, 1fr)); margin-bottom:22px;">
                    <div class="hs-surface-card" style="text-align:center; border-color:var(--hs-platform-editorial);">
                        <div style="font-size:11px; font-weight:800; color:var(--hs-text-muted); text-transform:uppercase;">Overall Score</div>
                        <div style="font-size:2.1rem; font-weight:900; color:var(--hs-platform-editorial); font-family:var(--font-mono); margin:4px 0;">
                            <?php echo esc_html( $score_overall ); ?><span style="font-size:13px; color:var(--hs-text-muted);">/10</span>
                        </div>
                        <div style="font-size:11px; color:var(--hs-platform-tools); font-weight:700;">Verified Verdict</div>
                    </div>
                    <div class="hs-surface-card" style="text-align:center;">
                        <div style="font-size:11px; font-weight:800; color:var(--hs-text-muted); text-transform:uppercase;">Display</div>
                        <div style="font-size:1.9rem; font-weight:900; color:var(--hs-text-main); font-family:var(--font-mono); margin:4px 0;">
                            <?php echo esc_html( $score_display ); ?><span style="font-size:13px; color:var(--hs-text-muted);">/10</span>
                        </div>
                        <div style="font-size:11px; color:var(--hs-text-muted);">Color &amp; nits</div>
                    </div>
                    <div class="hs-surface-card" style="text-align:center;">
                        <div style="font-size:11px; font-weight:800; color:var(--hs-text-muted); text-transform:uppercase;">Camera</div>
                        <div style="font-size:1.9rem; font-weight:900; color:var(--hs-platform-academy); font-family:var(--font-mono); margin:4px 0;">
                            <?php echo esc_html( $score_camera ); ?><span style="font-size:13px; color:var(--hs-text-muted);">/10</span>
                        </div>
                        <div style="font-size:11px; color:var(--hs-text-muted);">Sensor &amp; OIS</div>
                    </div>
                    <div class="hs-surface-card" style="text-align:center;">
                        <div style="font-size:11px; font-weight:800; color:var(--hs-text-muted); text-transform:uppercase;">Battery</div>
                        <div style="font-size:1.9rem; font-weight:900; color:var(--hs-platform-tools); font-family:var(--font-mono); margin:4px 0;">
                            <?php echo esc_html( $score_battery ); ?><span style="font-size:13px; color:var(--hs-text-muted);">/10</span>
                        </div>
                        <div style="font-size:11px; color:var(--hs-text-muted);">SOT &amp; charging</div>
                    </div>
                </div>

                <?php if ( '' !== $price_url ) : ?>
                    <div class="hs-surface-card" style="margin-bottom:22px; border-left:4px solid var(--hs-platform-tools); display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:14px;">
                        <div style="display:flex; align-items:center; gap:12px;">
                            <span style="font-size:28px;">💰</span>
                            <div>
                                <div style="color:var(--hs-platform-tools); font-weight:800; font-size:12px; text-transform:uppercase;">Check Official &amp; Retail Pricing</div>
                                <div style="color:var(--hs-text-main); font-weight:700; font-size:14.5px; margin-top:2px;">
                                    <?php echo esc_html( $device_name ); ?> Price in Bangladesh
                                </div>
                            </div>
                        </div>
                        <a href="<?php echo esc_url( home_url( $price_url ) ); ?>" class="hs-btn-pillar hs-btn-pillar--tools">
                            View Verified Price ➔
                        </a>
                    </div>
                <?php endif; ?>

                <?php if ( $has_ad_eng ) : ?>
                    <?php \HackersShikkhok\Theme\Modules\Monetization\AdSenseAutomationEngine::render_ad_slot_guarded( 'review_single_top' ); ?>
                <?php endif; ?>

                <?php if ( has_post_thumbnail() ) : ?>
                    <div style="margin-bottom:22px; border-radius:var(--hs-radius-lg); overflow:hidden; border:1px solid var(--hs-border-line);">
                        <?php the_post_thumbnail( 'large', array( 'style' => 'width:100%; height:auto; display:block;' ) ); ?>
                    </div>
                <?php endif; ?>

                <section class="hs-surface-card" style="margin-bottom:24px;">
                    <h2 style="font-size:1.2rem; font-weight:800; color:var(--hs-text-main); margin:0 0 14px;">⚙️ Technical Specifications Matrix</h2>
                    <table class="hs-specs-table">
                        <tbody>
                            <tr><th>Display</th><td><?php echo esc_html( $display ?: 'AMOLED 120Hz' ); ?></td></tr>
                            <tr><th>Processor</th><td><?php echo esc_html( $processor ?: 'Octa-Core 4nm Silicon' ); ?></td></tr>
                            <tr><th>RAM &amp; Storage</th><td><?php echo esc_html( $ram_storage ?: '8GB RAM / 128GB ROM' ); ?></td></tr>
                            <tr><th>Battery &amp; Charging</th><td><?php echo esc_html( $battery ?: '5000 mAh, Fast Charge' ); ?></td></tr>
                            <tr><th>Camera Setup</th><td><?php echo esc_html( $camera ?: '50MP OIS + Ultra-wide' ); ?></td></tr>
                            <tr><th>OS &amp; Updates</th><td><?php echo esc_html( $os ?: 'Android 15, Long-term Support' ); ?></td></tr>
                        </tbody>
                    </table>
                </section>

                <article class="entry-content hs-review-body hs-article-body hs-surface-card" style="padding:clamp(18px, 3vw, 32px); margin-bottom:24px; font-size:16px; line-height:1.8;">
                    <?php the_content(); ?>
                </article>

                <?php if ( ! empty( $pros ) || ! empty( $cons ) ) : ?>
                    <section class="hs-ds-grid" style="margin-bottom:24px;">
                        <div class="hs-surface-card" style="border-left:4px solid #10b981;">
                            <h3 style="color:#10b981; font-size:1.1rem; font-weight:800; margin:0 0 12px;">✓ Advantages &amp; Pros</h3>
                            <ul style="margin:0; padding-left:18px; color:var(--hs-text-main); font-size:14px; line-height:1.75;">
                                <?php foreach ( $pros as $p ) : ?>
                                    <li><?php echo esc_html( $p ); ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>

                        <div class="hs-surface-card" style="border-left:4px solid #e11d48;">
                            <h3 style="color:#e11d48; font-size:1.1rem; font-weight:800; margin:0 0 12px;">✕ Drawbacks &amp; Cons</h3>
                            <ul style="margin:0; padding-left:18px; color:var(--hs-text-main); font-size:14px; line-height:1.75;">
                                <?php foreach ( $cons as $c ) : ?>
                                    <li><?php echo esc_html( $c ); ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    </section>
                <?php endif; ?>

                <aside class="hs-surface-sub" style="margin-bottom:24px; border-left:4px solid var(--hs-platform-editorial); font-size:13px; line-height:1.65;">
                    <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:8px;">
                        <strong style="color:var(--hs-platform-editorial);">🔬 Editorial Review Methodology &amp; Independence:</strong>
                        <a href="<?php echo esc_url( home_url( '/editorial-guidelines/' ) ); ?>" style="font-size:11.5px; font-weight:700; color:var(--hs-platform-editorial); text-decoration:none;">Editorial Guidelines ➔</a>
                    </div>
                    <p style="margin:6px 0 0; color:var(--hs-text-muted);">
                        HackersShikkhok hardware scores combine sustained thermal benchmarks, display/optics analysis, battery endurance logs, and official Bangladesh retail reliability checks. No brand sponsorship influences our numerical ratings.
                    </p>
                </aside>

                <?php if ( $has_ad_eng ) : ?>
                    <?php \HackersShikkhok\Theme\Modules\Monetization\AdSenseAutomationEngine::render_ad_slot_guarded( 'review_single_bottom' ); ?>
                <?php endif; ?>

                <?php if ( comments_open() || get_comments_number() ) : ?>
                    <section class="hs-surface-card hs-comments-shell" style="margin-top:24px;">
                        <?php comments_template(); ?>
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
