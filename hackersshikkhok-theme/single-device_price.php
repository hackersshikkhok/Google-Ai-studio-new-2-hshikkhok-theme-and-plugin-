<?php
/**
 * Single Device Price Template - HackersShikkhok
 * CPT: device_price (URL: /device-prices/{slug}/)
 * Mobile-First · Light/Dark Auto Parity · Unified Tokens · Guarded AdSense
 */

declare(strict_types=1);

get_header();

while ( have_posts() ) :
    the_post();
    $post_id       = (int) get_the_ID();
    $device_name   = (string) ( get_post_meta( $post_id, '_hs_price_device_name', true ) ?: get_the_title() );
    $price_bdt     = (string) ( get_post_meta( $post_id, '_hs_price_bdt', true ) ?: 'BDT 42,999' );
    $price_type    = (string) ( get_post_meta( $post_id, '_hs_price_type', true ) ?: 'Official' );
    $variants_json = (string) get_post_meta( $post_id, '_hs_price_variants_json', true );
    $availability  = (string) ( get_post_meta( $post_id, '_hs_price_availability', true ) ?: 'Available in Bangladesh' );
    $verified_date = (string) ( get_post_meta( $post_id, '_hs_price_last_verified', true ) ?: get_the_modified_date( 'Y-m-d' ) );
    $source_note   = (string) ( get_post_meta( $post_id, '_hs_price_source', true ) ?: 'Official Brand Showrooms & Authorized Outlets' );
    $quick_specs   = (string) get_post_meta( $post_id, '_hs_price_quick_specs', true );
    $review_url    = (string) get_post_meta( $post_id, '_hs_related_review_url', true );

    $variants = array();
    if ( '' !== $variants_json ) {
        $decoded = json_decode( $variants_json, true );
        if ( is_array( $decoded ) ) {
            $variants = $decoded;
        }
    }

    $brands     = get_the_terms( $post_id, 'device_brand' );
    $brand_name = ( ! empty( $brands ) && ! is_wp_error( $brands ) ) ? $brands[0]->name : 'Device';
    $read_min   = function_exists( 'hs_calculate_reading_minutes' )
        ? hs_calculate_reading_minutes( get_the_content(), 200 )
        : max( 1, (int) round( str_word_count( wp_strip_all_tags( get_the_content() ) ) / 200 ) );
    $has_ad_eng = class_exists( '\HackersShikkhok\Theme\Modules\Monetization\AdSenseAutomationEngine' );
?>

<main id="primary" class="site-main hs-single-price-page hs-portal-shell">
    <div class="hs-portal-container">

        <nav class="hs-breadcrumb" aria-label="Breadcrumb">
            <a href="<?php echo esc_url( home_url( '/' ) ); ?>">Home</a>
            <span>/</span>
            <a href="<?php echo esc_url( home_url( '/device-prices/' ) ); ?>">Device Prices</a>
            <span>/</span>
            <span style="color:var(--hs-text-main);font-weight:700;"><?php echo esc_html( $device_name ); ?></span>
        </nav>

        <div class="hs-portal-split">
            <div style="min-width:0;">
                <header class="hs-portal-hero">
                    <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; margin-bottom:12px;">
                        <div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap;">
                            <span class="hs-portal-kicker hs-portal-kicker--tools"><?php echo esc_html( $brand_name ); ?> PRICE IN BD</span>
                            <span class="hs-portal-kicker"><?php echo esc_html( $price_type ); ?></span>
                            <span class="hs-portal-kicker hs-portal-kicker--community">● <?php echo esc_html( $availability ); ?></span>
                        </div>
                        <div style="font-size:12px; color:var(--hs-text-muted); font-family:var(--font-mono);">
                            Last Verified: <strong style="color:var(--hs-platform-tools);"><?php echo esc_html( $verified_date ); ?></strong>
                        </div>
                    </div>

                    <h1 class="hs-portal-title"><?php the_title(); ?></h1>

                    <div style="display:flex; align-items:center; gap:12px; color:var(--hs-text-muted); font-size:12.5px; font-family:var(--font-mono); margin:10px 0 14px; flex-wrap:wrap;">
                        <span>👤 Analyst: <a href="<?php echo esc_url( get_author_posts_url( (int) get_the_author_meta( 'ID' ) ) ); ?>" style="color:var(--hs-platform-tools); font-weight:700; text-decoration:none;"><?php echo esc_html( get_the_author() ); ?></a></span>
                        <span>•</span>
                        <span>⏱ <?php echo esc_html( (string) $read_min ); ?> min read</span>
                    </div>

                    <div class="hs-surface-sub" style="margin:14px 0; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:14px; border-left:4px solid var(--hs-platform-tools);">
                        <div>
                            <span style="font-size:11.5px; color:var(--hs-text-muted); font-weight:700; text-transform:uppercase; letter-spacing:0.4px;">Starting Verified Price</span>
                            <div style="font-size:clamp(1.75rem, 4.5vw, 2.5rem); font-weight:900; color:var(--hs-platform-tools); font-family:var(--font-mono); line-height:1.1; margin-top:4px;">
                                <?php echo esc_html( $price_bdt ); ?>
                            </div>
                            <div style="font-size:12px; color:var(--hs-text-muted); margin-top:4px;">
                                Source: <?php echo esc_html( $source_note ); ?>
                            </div>
                        </div>

                        <?php if ( '' !== $review_url ) : ?>
                            <a href="<?php echo esc_url( home_url( $review_url ) ); ?>" class="hs-btn-pillar">
                                📖 Read Full Review ➔
                            </a>
                        <?php endif; ?>
                    </div>

                    <?php if ( '' !== $quick_specs ) : ?>
                        <div class="hs-surface-sub" style="font-size:13px; font-family:var(--font-mono);">
                            <strong>Specs Snapshot:</strong> <?php echo esc_html( $quick_specs ); ?>
                        </div>
                    <?php endif; ?>
                </header>

                <?php if ( $has_ad_eng ) : ?>
                    <?php \HackersShikkhok\Theme\Modules\Monetization\AdSenseAutomationEngine::render_ad_slot_guarded( 'price_single_top' ); ?>
                <?php endif; ?>

                <?php if ( has_post_thumbnail() ) : ?>
                    <div style="margin-bottom:22px; border-radius:var(--hs-radius-lg); overflow:hidden; border:1px solid var(--hs-border-line);">
                        <?php the_post_thumbnail( 'large', array( 'style' => 'width:100%; height:auto; display:block;' ) ); ?>
                    </div>
                <?php endif; ?>

                <section class="hs-surface-card" style="margin-bottom:24px;">
                    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:14px; flex-wrap:wrap; gap:10px;">
                        <div>
                            <h2 style="font-size:1.2rem; font-weight:800; color:var(--hs-text-main); margin:0 0 4px;">📊 Available Variants &amp; Price Breakdown</h2>
                            <p style="color:var(--hs-text-muted); font-size:13px; margin:0;">
                                Official and retail prices across RAM &amp; storage configurations in Bangladesh.
                            </p>
                        </div>
                        <span class="hs-portal-kicker hs-portal-kicker--tools">BDT Verified Ledger</span>
                    </div>

                    <div style="overflow-x:auto;">
                        <table class="hs-specs-table">
                            <thead>
                                <tr>
                                    <th>Variant (RAM / Storage)</th>
                                    <th>Official Price (BDT)</th>
                                    <th>Price Status</th>
                                    <th>Availability</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ( ! empty( $variants ) ) : ?>
                                    <?php foreach ( $variants as $v ) : ?>
                                        <tr>
                                            <td style="font-weight:700; color:var(--hs-platform-editorial); font-family:var(--font-mono);"><?php echo esc_html( (string) ( $v['variant'] ?? '8GB / 128GB' ) ); ?></td>
                                            <td style="font-weight:900; color:var(--hs-platform-tools); font-family:var(--font-mono);"><?php echo esc_html( (string) ( $v['price'] ?? $price_bdt ) ); ?></td>
                                            <td><span class="hs-portal-kicker"><?php echo esc_html( (string) ( $v['type'] ?? $price_type ) ); ?></span></td>
                                            <td><?php echo esc_html( $availability ); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else : ?>
                                    <tr>
                                        <td style="font-weight:700; color:var(--hs-platform-editorial); font-family:var(--font-mono);">Base Variant</td>
                                        <td style="font-weight:900; color:var(--hs-platform-tools); font-family:var(--font-mono);"><?php echo esc_html( $price_bdt ); ?></td>
                                        <td><span class="hs-portal-kicker"><?php echo esc_html( $price_type ); ?></span></td>
                                        <td><?php echo esc_html( $availability ); ?></td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </section>

                <article class="entry-content hs-price-content hs-article-body hs-surface-card" style="padding:clamp(18px, 3vw, 32px); margin-bottom:24px; font-size:16px; line-height:1.8;">
                    <h2 style="color:var(--hs-text-main); font-size:1.3rem; font-weight:800; margin-top:0;">
                        <?php echo esc_html( $device_name ); ?> Price &amp; Market Analysis in Bangladesh
                    </h2>
                    <?php the_content(); ?>

                    <div class="hs-surface-sub" style="margin-top:22px; border-left:4px solid var(--hs-platform-tools);">
                        <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:8px;">
                            <strong style="color:var(--hs-platform-tools); font-size:13.5px;">🔍 Price Verification Policy:</strong>
                            <a href="<?php echo esc_url( home_url( '/editorial-guidelines/' ) ); ?>" style="font-size:11.5px; font-weight:700; color:var(--hs-platform-editorial); text-decoration:none;">Editorial Guidelines ➔</a>
                        </div>
                        <p style="color:var(--hs-text-muted); font-size:13px; margin:6px 0 0; line-height:1.6;">
                            HackersShikkhok regularly verifies pricing across authorized showrooms, official brand stores, and trusted retailers in Bangladesh.
                        </p>
                    </div>
                </article>

                <?php if ( '' !== $review_url ) : ?>
                    <section class="hs-surface-card" style="margin-bottom:24px; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:14px;">
                        <div>
                            <div style="color:var(--hs-platform-editorial); font-weight:800; font-size:11.5px; text-transform:uppercase;">In-Depth Analysis</div>
                            <h3 style="color:var(--hs-text-main); font-size:1.2rem; font-weight:800; margin:4px 0;">Read Full <?php echo esc_html( $device_name ); ?> Review</h3>
                            <p style="color:var(--hs-text-muted); font-size:13px; margin:0;">Camera samples, battery benchmarks, pros, cons, and final verdict.</p>
                        </div>
                        <a href="<?php echo esc_url( home_url( $review_url ) ); ?>" class="hs-btn-pillar">
                            View Full Review ➔
                        </a>
                    </section>
                <?php endif; ?>

                <?php
                $related_prices = new \WP_Query( array(
                    'post_type'           => 'device_price',
                    'post__not_in'        => array( $post_id ),
                    'posts_per_page'      => 3,
                    'post_status'         => 'publish',
                    'ignore_sticky_posts' => true,
                    'no_found_rows'       => true,
                ) );
                if ( $related_prices->have_posts() ) :
                ?>
                <section class="hs-surface-card" style="margin-bottom:24px;">
                    <h3 style="font-size:1.15rem; font-weight:800; color:var(--hs-text-main); margin:0 0 14px;">📱 Compare Recent Device Prices in Bangladesh</h3>
                    <div class="hs-ds-grid hs-ds-grid--3">
                        <?php while ( $related_prices->have_posts() ) : $related_prices->the_post();
                            $rp_id  = (int) get_the_ID();
                            $rp_bdt = (string) ( get_post_meta( $rp_id, '_hs_price_bdt', true ) ?: 'BDT TBA' );
                        ?>
                            <a href="<?php the_permalink(); ?>" class="hs-surface-sub" style="text-decoration:none; display:block;">
                                <div style="color:var(--hs-text-main); font-weight:800; font-size:13.5px; margin-bottom:4px;"><?php the_title(); ?></div>
                                <div style="color:var(--hs-platform-tools); font-weight:900; font-family:var(--font-mono); font-size:13px;"><?php echo esc_html( $rp_bdt ); ?></div>
                            </a>
                        <?php endwhile; wp_reset_postdata(); ?>
                    </div>
                </section>
                <?php endif; ?>

                <?php if ( $has_ad_eng ) : ?>
                    <?php \HackersShikkhok\Theme\Modules\Monetization\AdSenseAutomationEngine::render_ad_slot_guarded( 'price_single_bottom' ); ?>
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
