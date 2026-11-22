<?php
/**
 * Single Video Showcase Template - HackersShikkhok
 * CPT: hs_video (Routed via router.php)
 * Mobile-First · Light/Dark Auto Parity · Unified Academy/Editorial Tokens · Guarded AdSense
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

get_header();

while ( have_posts() ) :
    the_post();
    $post_id    = (int) get_the_ID();
    $video_url  = (string) get_post_meta( $post_id, '_hs_video_url', true );
    $youtube_id = (string) get_post_meta( $post_id, '_hs_youtube_id', true );
    $duration   = (string) ( get_post_meta( $post_id, '_hs_video_duration', true ) ?: '12:40' );
    $speaker    = (string) ( get_post_meta( $post_id, '_hs_video_speaker', true ) ?: get_the_author() );
    $level      = (string) ( get_post_meta( $post_id, '_hs_video_level', true ) ?: 'Practical Briefing' );

    if ( '' === $youtube_id && '' !== $video_url ) {
        if ( preg_match( '#(?:youtube\.com/watch\?v=|youtu\.be/|youtube\.com/embed/)([A-Za-z0-9_-]{11})#', $video_url, $m ) ) {
            $youtube_id = $m[1];
        }
    }

    if ( class_exists( '\HackersShikkhok\Theme\Modules\Platform\MetricsManager' ) ) {
        \HackersShikkhok\Theme\Modules\Platform\MetricsManager::increment_views( $post_id );
        $views_count = \HackersShikkhok\Theme\Modules\Platform\MetricsManager::get_views( $post_id );
    } else {
        $views_count = (int) get_post_meta( $post_id, 'hs_views_count', true );
    }

    $has_ad_eng = class_exists( '\HackersShikkhok\Theme\Modules\Monetization\AdSenseAutomationEngine' );
?>

<main id="primary" class="site-main hs-single-video-page hs-portal-shell">
    <div class="hs-portal-container">

        <nav class="hs-breadcrumb" aria-label="Breadcrumb">
            <a href="<?php echo esc_url( home_url( '/' ) ); ?>">Home</a>
            <span>/</span>
            <a href="<?php echo esc_url( home_url( '/academy/' ) ); ?>">Academy &amp; Video Labs</a>
            <span>/</span>
            <span style="color:var(--hs-text-main);font-weight:700;"><?php echo esc_html( wp_trim_words( get_the_title(), 7, '...' ) ); ?></span>
        </nav>

        <div class="hs-portal-split">
            <div style="min-width:0;">
                <header class="hs-portal-hero" style="margin-bottom:20px;">
                    <div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap; margin-bottom:10px;">
                        <span class="hs-portal-kicker hs-portal-kicker--academy">🎬 VIDEO BRIEFING</span>
                        <span class="hs-portal-kicker"><?php echo esc_html( $level ); ?></span>
                        <span style="font-size:12px; color:var(--hs-text-muted); font-family:var(--font-mono);">⏱ <?php echo esc_html( $duration ); ?></span>
                    </div>

                    <h1 class="hs-portal-title"><?php the_title(); ?></h1>

                    <div style="display:flex; align-items:center; gap:14px; flex-wrap:wrap; font-size:12.5px; color:var(--hs-text-muted); font-family:var(--font-mono); margin-top:10px;">
                        <span>🎙️ Presenter: <strong style="color:var(--hs-text-main);"><?php echo esc_html( $speaker ); ?></strong></span>
                        <span>•</span>
                        <span>📅 <?php echo esc_html( get_the_date( 'M j, Y' ) ); ?></span>
                        <span>•</span>
                        <span>👁 <?php echo esc_html( number_format( $views_count ) ); ?> views</span>
                    </div>
                </header>

                <!-- Responsive 16:9 Video Stage -->
                <section class="hs-surface-card" style="padding:12px; margin-bottom:22px; overflow:hidden;">
                    <div style="position:relative; width:100%; aspect-ratio:16/9; border-radius:10px; overflow:hidden; background:#0F172A;">
                        <?php if ( '' !== $youtube_id ) : ?>
                            <iframe
                                src="https://www.youtube-nocookie.com/embed/<?php echo esc_attr( $youtube_id ); ?>?rel=0"
                                title="<?php echo esc_attr( get_the_title() ); ?>"
                                style="position:absolute; inset:0; width:100%; height:100%; border:0;"
                                allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
                                allowfullscreen
                                loading="lazy"></iframe>
                        <?php elseif ( '' !== $video_url && preg_match( '/\.(mp4|webm|ogg)(\?.*)?$/i', $video_url ) ) : ?>
                            <video controls preload="metadata" style="width:100%; height:100%; object-fit:cover;">
                                <source src="<?php echo esc_url( $video_url ); ?>" />
                            </video>
                        <?php elseif ( '' !== $video_url ) : ?>
                            <?php
                            $oembed = wp_oembed_get( $video_url );
                            if ( $oembed ) {
                                echo $oembed; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
                            } else {
                            ?>
                                <div style="display:flex; flex-direction:column; align-items:center; justify-content:center; height:100%; color:#E2E8F0; padding:24px; text-align:center;">
                                    <p style="margin:0 0 12px; font-weight:700;">External Video Resource</p>
                                    <a href="<?php echo esc_url( $video_url ); ?>" target="_blank" rel="noopener noreferrer" class="hs-btn-pillar hs-btn-pillar--academy">▶ Open Video Stream ➔</a>
                                </div>
                            <?php } ?>
                        <?php elseif ( has_post_thumbnail() ) : ?>
                            <?php the_post_thumbnail( 'large', array( 'style' => 'width:100%; height:100%; object-fit:cover;' ) ); ?>
                        <?php else : ?>
                            <div style="display:flex; align-items:center; justify-content:center; height:100%; color:#94A3B8; font-family:var(--font-mono); font-size:13px;">
                                Video stream metadata pending — see transcript &amp; lab notes below.
                            </div>
                        <?php endif; ?>
                    </div>
                </section>

                <!-- Notes, Chapters & Transcript -->
                <article class="entry-content hs-article-body hs-surface-card" style="padding:clamp(18px, 3vw, 30px); margin-bottom:24px; font-size:16px; line-height:1.8;">
                    <h2 style="margin-top:0; font-size:1.25rem; font-weight:800;">📋 Session Notes &amp; Walkthrough</h2>
                    <?php the_content(); ?>
                </article>

                <?php if ( $has_ad_eng ) : ?>
                    <?php \HackersShikkhok\Theme\Modules\Monetization\AdSenseAutomationEngine::render_ad_slot_guarded( 'single_article_bottom' ); ?>
                <?php endif; ?>

                <?php
                $related_videos = new \WP_Query( array(
                    'post_type'      => 'hs_video',
                    'post_status'    => 'publish',
                    'post__not_in'   => array( $post_id ),
                    'posts_per_page' => 3,
                    'no_found_rows'  => true,
                ) );
                if ( $related_videos->have_posts() ) :
                ?>
                    <section style="margin-top:26px;">
                        <h2 style="font-size:1.2rem; font-weight:800; color:var(--hs-text-main); margin:0 0 14px;">🎬 Related Video Briefings</h2>
                        <div class="hs-ds-grid hs-ds-grid--3">
                            <?php
                            while ( $related_videos->have_posts() ) :
                                $related_videos->the_post();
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
