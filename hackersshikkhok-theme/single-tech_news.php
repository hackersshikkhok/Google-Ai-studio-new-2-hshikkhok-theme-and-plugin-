<?php
/**
 * Single Tech News Template - HackersShikkhok
 * CPT: tech_news (URL: /tech-news/{slug}/)
 * Mobile-First · Light/Dark Auto Parity · Unified Editorial Tokens · Guarded AdSense
 */

declare(strict_types=1);

get_header();

while ( have_posts() ) :
    the_post();
    $post_id     = (int) get_the_ID();
    $headline    = (string) ( get_post_meta( $post_id, '_hs_news_headline', true ) ?: get_the_title() );
    $subheadline = (string) get_post_meta( $post_id, '_hs_news_subheadline', true );
    $source_name = (string) get_post_meta( $post_id, '_hs_news_source_name', true );
    $source_url  = (string) get_post_meta( $post_id, '_hs_news_source_url', true );
    $bd_date     = (string) get_post_meta( $post_id, '_hs_news_bd_launch_date', true );

    $categories = get_the_terms( $post_id, 'news_category' );
    $cat_name   = ( ! empty( $categories ) && ! is_wp_error( $categories ) ) ? $categories[0]->name : 'Tech Intelligence';
    $read_min   = function_exists( 'hs_calculate_reading_minutes' )
        ? hs_calculate_reading_minutes( get_the_content(), 200 )
        : max( 1, (int) round( str_word_count( wp_strip_all_tags( get_the_content() ) ) / 200 ) );
    $has_ad_eng = class_exists( '\HackersShikkhok\Theme\Modules\Monetization\AdSenseAutomationEngine' );
?>

<main id="primary" class="site-main hs-single-news-page hs-portal-shell">
    <div class="hs-portal-container">

        <nav class="hs-breadcrumb" aria-label="Breadcrumb">
            <a href="<?php echo esc_url( home_url( '/' ) ); ?>">Home</a>
            <span>/</span>
            <a href="<?php echo esc_url( home_url( '/tech-news/' ) ); ?>">Tech News</a>
            <span>/</span>
            <span style="color:var(--hs-text-main);font-weight:700;"><?php echo esc_html( wp_trim_words( $headline, 6, '...' ) ); ?></span>
        </nav>

        <div class="hs-portal-split">
            <div style="min-width:0;">
                <header class="hs-portal-hero">
                    <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; margin-bottom:12px;">
                        <div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap;">
                            <span class="hs-portal-kicker">📰 <?php echo esc_html( $cat_name ); ?></span>
                            <span style="background:rgba(225,29,72,0.12); color:#e11d48; border:1px solid rgba(225,29,72,0.3); font-size:11px; font-weight:800; padding:3px 9px; border-radius:7px;">● LIVE UPDATE</span>
                        </div>
                        <div style="font-size:12px; color:var(--hs-text-muted); font-family:var(--font-mono);">
                            <?php echo esc_html( get_the_date( 'd F Y, g:i A' ) ); ?>
                        </div>
                    </div>

                    <h1 class="hs-portal-title"><?php the_title(); ?></h1>

                    <?php if ( '' !== $subheadline ) : ?>
                        <p class="hs-portal-subtitle" style="font-size:15.5px; margin-bottom:14px; font-weight:600; color:var(--hs-text-main);">
                            <?php echo esc_html( $subheadline ); ?>
                        </p>
                    <?php endif; ?>

                    <div style="display:flex; align-items:center; justify-content:space-between; gap:12px; color:var(--hs-text-muted); font-size:12.5px; font-family:var(--font-mono); padding-top:12px; border-top:1px solid var(--hs-border-line); flex-wrap:wrap;">
                        <div style="display:flex; align-items:center; gap:10px; flex-wrap:wrap;">
                            <span>👤 Reporter: <a href="<?php echo esc_url( get_author_posts_url( (int) get_the_author_meta( 'ID' ) ) ); ?>" style="color:var(--hs-platform-editorial); font-weight:700; text-decoration:none;"><?php echo esc_html( get_the_author() ); ?></a></span>
                            <span>•</span>
                            <span>⏱ <?php echo esc_html( (string) $read_min ); ?> min read</span>
                        </div>
                        <a href="<?php echo esc_url( home_url( '/editorial-guidelines/' ) ); ?>" style="color:var(--hs-accent-emerald); font-weight:700; font-size:11.5px; text-decoration:none;">✓ Editorial Policy</a>
                    </div>
                </header>

                <?php if ( '' !== $source_name || '' !== $bd_date ) : ?>
                <div class="hs-ds-grid" style="margin-bottom:20px;">
                    <?php if ( '' !== $source_name ) : ?>
                        <div class="hs-surface-card" style="display:flex; align-items:center; gap:12px;">
                            <span style="font-size:22px;">🔗</span>
                            <div>
                                <div style="font-size:11px; color:var(--hs-text-muted); font-weight:700; text-transform:uppercase;">Source Attribution</div>
                                <div style="font-size:13.5px; font-weight:700; color:var(--hs-text-main); margin-top:2px;">
                                    <?php if ( '' !== $source_url ) : ?>
                                        <a href="<?php echo esc_url( $source_url ); ?>" target="_blank" rel="noopener noreferrer" style="color:var(--hs-platform-editorial); text-decoration:none;">
                                            <?php echo esc_html( $source_name ); ?> ➔
                                        </a>
                                    <?php else : ?>
                                        <?php echo esc_html( $source_name ); ?>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>

                    <?php if ( '' !== $bd_date ) : ?>
                        <div class="hs-surface-card" style="display:flex; align-items:center; gap:12px; border-left:4px solid var(--hs-platform-tools);">
                            <span style="font-size:22px;">🇧🇩</span>
                            <div>
                                <div style="font-size:11px; color:var(--hs-platform-tools); font-weight:700; text-transform:uppercase;">Bangladesh Availability</div>
                                <div style="font-size:13.5px; font-weight:700; color:var(--hs-text-main); margin-top:2px;">
                                    Expected: <strong style="color:var(--hs-platform-tools);"><?php echo esc_html( $bd_date ); ?></strong>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
                <?php endif; ?>

                <?php if ( $has_ad_eng ) : ?>
                    <?php \HackersShikkhok\Theme\Modules\Monetization\AdSenseAutomationEngine::render_ad_slot_guarded( 'news_single_top' ); ?>
                <?php endif; ?>

                <?php if ( has_post_thumbnail() ) : ?>
                    <div style="margin-bottom:22px; border-radius:var(--hs-radius-lg); overflow:hidden; border:1px solid var(--hs-border-line);">
                        <?php the_post_thumbnail( 'large', array( 'style' => 'width:100%; height:auto; display:block;' ) ); ?>
                    </div>
                <?php endif; ?>

                <article class="entry-content hs-news-content hs-article-body hs-surface-card" style="padding:clamp(18px, 3vw, 32px); margin-bottom:24px; font-size:16px; line-height:1.8;">
                    <?php the_content(); ?>
                </article>

                <section class="hs-surface-card" style="margin-bottom:24px;">
                    <h3 style="font-size:1.15rem; font-weight:800; color:var(--hs-text-main); margin:0 0 14px;">🔍 Explore More Portals</h3>
                    <div class="hs-ds-grid hs-ds-grid--3">
                        <a href="<?php echo esc_url( home_url( '/device-reviews/' ) ); ?>" class="hs-surface-sub" style="text-decoration:none; display:block;">
                            <div style="color:var(--hs-platform-editorial); font-weight:800; font-size:13.5px; margin-bottom:4px;">📱 Device Reviews</div>
                            <div style="color:var(--hs-text-muted); font-size:12px;">Hardware benchmarks &amp; reviews.</div>
                        </a>
                        <a href="<?php echo esc_url( home_url( '/device-prices/' ) ); ?>" class="hs-surface-sub" style="text-decoration:none; display:block;">
                            <div style="color:var(--hs-platform-tools); font-weight:800; font-size:13.5px; margin-bottom:4px;">💰 Device Prices</div>
                            <div style="color:var(--hs-text-muted); font-size:12px;">Verified BDT prices &amp; variants.</div>
                        </a>
                        <a href="<?php echo esc_url( home_url( '/tools/' ) ); ?>" class="hs-surface-sub" style="text-decoration:none; display:block;">
                            <div style="color:var(--hs-platform-academy); font-weight:800; font-size:13.5px; margin-bottom:4px;">⚡ Verified Tools Lab</div>
                            <div style="color:var(--hs-text-muted); font-size:12px;">Client-side developer utilities.</div>
                        </a>
                    </div>
                </section>

                <?php
                $related_news = new \WP_Query( array(
                    'post_type'           => 'tech_news',
                    'post__not_in'        => array( $post_id ),
                    'posts_per_page'      => 3,
                    'post_status'         => 'publish',
                    'ignore_sticky_posts' => true,
                    'no_found_rows'       => true,
                ) );
                if ( $related_news->have_posts() ) :
                ?>
                <section class="hs-surface-card" style="margin-bottom:24px;">
                    <h3 style="font-size:1.15rem; font-weight:800; color:var(--hs-text-main); margin:0 0 14px;">📰 More Tech Intelligence Briefs</h3>
                    <div class="hs-ds-grid hs-ds-grid--3">
                        <?php while ( $related_news->have_posts() ) : $related_news->the_post(); ?>
                            <a href="<?php the_permalink(); ?>" class="hs-surface-sub" style="text-decoration:none; display:block;">
                                <div style="color:var(--hs-text-main); font-weight:800; font-size:13.5px; margin-bottom:6px;"><?php the_title(); ?></div>
                                <div style="color:var(--hs-text-muted); font-size:11.5px; font-family:var(--font-mono);"><?php echo esc_html( get_the_date( 'd M Y' ) ); ?></div>
                            </a>
                        <?php endwhile; wp_reset_postdata(); ?>
                    </div>
                </section>
                <?php endif; ?>

                <?php if ( $has_ad_eng ) : ?>
                    <?php \HackersShikkhok\Theme\Modules\Monetization\AdSenseAutomationEngine::render_ad_slot_guarded( 'news_single_bottom' ); ?>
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
