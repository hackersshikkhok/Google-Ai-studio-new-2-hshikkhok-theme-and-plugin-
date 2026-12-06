<?php
/**
 * Standalone Hero Trending Spotlight Slider (TrickBD-Style Mobile + Desktop)
 * Configurable via Design System Control Center (`DesignSystemManager`) & HS Theme Settings.
 * Rendered on the homepage (front-page.php).
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

$ds_active = class_exists( '\HackersShikkhok\Theme\Core\DesignSystemManager' )
    ? \HackersShikkhok\Theme\Core\DesignSystemManager::get_active()
    : array();

$ds_vis = $ds_active['sections']['visibility'] ?? array();
if ( isset( $ds_vis['hero_trending'] ) && ! (bool) $ds_vis['hero_trending'] ) {
    return;
}

$show_slider = (bool) hs_get_setting( 'home_show_trending_slider', true );
if ( ! $show_slider ) {
    return;
}

$hero_cfg     = is_array( $ds_active['hero'] ?? null ) ? $ds_active['hero'] : array();
$slide_limit  = max( 1, min( 12, (int) ( $hero_cfg['count'] ?? hs_get_setting( 'trending_posts_count', 6 ) ) ) );
$slide_source = sanitize_key( (string) ( $hero_cfg['source'] ?? hs_get_setting( 'trending_slider_source', 'curated_fallback' ) ) );
$pt_mode      = sanitize_key( (string) hs_get_setting( 'trending_slider_post_types', 'all_editorial' ) );
$cat_slug     = sanitize_title( (string) ( $hero_cfg['category_slug'] ?? hs_get_setting( 'trending_slider_category', '' ) ) );
$curated_raw  = (string) ( $hero_cfg['curated_ids'] ?? hs_get_setting( 'trending_slider_post_ids', '' ) );
$curated_ids  = array_values( array_filter( array_map( 'intval', explode( ',', $curated_raw ) ), static fn( int $id ): bool => $id > 0 ) );
$autoplay_sec = max( 2, min( 20, (int) ( $hero_cfg['autoplay_sec'] ?? hs_get_setting( 'trending_slider_autoplay_sec', 5 ) ) ) );
$autoplay_ms  = $autoplay_sec * 1000;
$show_excerpt = ! isset( $hero_cfg['show_excerpt'] ) || (bool) $hero_cfg['show_excerpt'];
$show_metrics = ! isset( $hero_cfg['show_metrics'] ) || (bool) $hero_cfg['show_metrics'];

$w_likes = (float) hs_get_setting( 'popular_weight_likes', 1.0 );
$w_comms = (float) hs_get_setting( 'popular_weight_comments', 1.5 );
$w_views = (float) hs_get_setting( 'popular_weight_views', 0.5 );

$post_types = match ( $pt_mode ) {
    'post_only'      => array( 'post' ),
    'tutorials_only' => array( 'tutorials' ),
    default          => array( 'post', 'tutorials', 'cyber', 'device_review', 'tech_news' ),
};

$sticky_ids = array_values( array_filter( array_map( 'intval', (array) get_option( 'sticky_posts', array() ) ) ) );
$cache_key  = 'hs_hero_slider_' . md5( $slide_limit . '|' . $slide_source . '|' . $pt_mode . '|' . $cat_slug . '|' . $curated_raw . '|' . implode( ',', $sticky_ids ) );

$resolved_ids = hs_cache_remember(
    $cache_key,
    static function () use ( $slide_limit, $slide_source, $post_types, $cat_slug, $curated_ids, $sticky_ids, $w_likes, $w_comms, $w_views ): array {
        $ids = array();

        // 1. Curated / Pinned / Sticky IDs take priority in curated & curated_fallback modes
        $priority_pool = ! empty( $curated_ids ) ? $curated_ids : ( 'curated_fallback' === $slide_source ? $sticky_ids : array() );
        if ( ! empty( $priority_pool ) ) {
            $pinned_valid = get_posts( array(
                'post__in'       => $priority_pool,
                'orderby'        => 'post__in',
                'post_type'      => $post_types,
                'post_status'    => 'publish',
                'posts_per_page' => $slide_limit,
                'fields'         => 'ids',
                'no_found_rows'  => true,
            ) );
            $ids = array_map( 'intval', $pinned_valid );
            if ( 'curated' === $slide_source && count( $ids ) >= $slide_limit ) {
                return array_slice( $ids, 0, $slide_limit );
            }
        }

        $remaining = max( 0, $slide_limit - count( $ids ) );
        if ( $remaining <= 0 ) {
            return array_slice( $ids, 0, $slide_limit );
        }

        // 2. Source-Specific Selection (or popularity fallback when curated_fallback has room)
        if ( 'views' === $slide_source ) {
            $q_ids = get_posts( array(
                'post_type'      => $post_types,
                'post_status'    => 'publish',
                'posts_per_page' => $remaining,
                'post__not_in'   => $ids,
                'meta_key'       => 'hs_views_count',
                'orderby'        => 'meta_value_num',
                'order'          => 'DESC',
                'fields'         => 'ids',
                'no_found_rows'  => true,
            ) );
            $ids = array_merge( $ids, array_map( 'intval', $q_ids ) );
        } elseif ( 'likes' === $slide_source ) {
            $q_ids = get_posts( array(
                'post_type'      => $post_types,
                'post_status'    => 'publish',
                'posts_per_page' => $remaining,
                'post__not_in'   => $ids,
                'meta_key'       => 'hs_likes_count',
                'orderby'        => 'meta_value_num',
                'order'          => 'DESC',
                'fields'         => 'ids',
                'no_found_rows'  => true,
            ) );
            $ids = array_merge( $ids, array_map( 'intval', $q_ids ) );
        } elseif ( 'comments' === $slide_source ) {
            $q_ids = get_posts( array(
                'post_type'      => $post_types,
                'post_status'    => 'publish',
                'posts_per_page' => $remaining,
                'post__not_in'   => $ids,
                'orderby'        => 'comment_count',
                'order'          => 'DESC',
                'fields'         => 'ids',
                'no_found_rows'  => true,
            ) );
            $ids = array_merge( $ids, array_map( 'intval', $q_ids ) );
        } elseif ( 'category' === $slide_source && '' !== $cat_slug ) {
            $q_ids = get_posts( array(
                'post_type'      => $post_types,
                'post_status'    => 'publish',
                'posts_per_page' => $remaining,
                'post__not_in'   => $ids,
                'category_name'  => $cat_slug,
                'orderby'        => 'date',
                'order'          => 'DESC',
                'fields'         => 'ids',
                'no_found_rows'  => true,
            ) );
            $ids = array_merge( $ids, array_map( 'intval', $q_ids ) );
        } elseif ( 'score' === $slide_source || 'curated_fallback' === $slide_source ) {
            $candidate_ids = get_posts( array(
                'post_type'              => $post_types,
                'posts_per_page'         => 40,
                'post_status'            => 'publish',
                'post__not_in'           => $ids,
                'fields'                 => 'ids',
                'no_found_rows'          => true,
                'update_post_term_cache' => false,
            ) );
            if ( ! empty( $candidate_ids ) ) {
                update_meta_cache( 'post', $candidate_ids );
                $scores = array();
                foreach ( $candidate_ids as $cid ) {
                    $cid            = (int) $cid;
                    $scores[ $cid ] = ( (int) get_post_meta( $cid, 'hs_likes_count', true ) * $w_likes )
                        + ( (int) get_comments_number( $cid ) * $w_comms )
                        + ( (int) get_post_meta( $cid, 'hs_views_count', true ) * $w_views );
                }
                arsort( $scores );
                $ids = array_merge( $ids, array_slice( array_keys( $scores ), 0, $remaining ) );
            }
        }

        // 3. Top-up cleanly with latest published posts
        $remaining = max( 0, $slide_limit - count( $ids ) );
        if ( $remaining > 0 ) {
            $latest_ids = get_posts( array(
                'post_type'              => $post_types,
                'post_status'            => 'publish',
                'posts_per_page'         => $remaining,
                'post__not_in'           => $ids,
                'orderby'                => 'date',
                'order'                  => 'DESC',
                'fields'                 => 'ids',
                'no_found_rows'          => true,
                'update_post_term_cache' => false,
            ) );
            $ids = array_merge( $ids, array_map( 'intval', $latest_ids ) );
        }

        return array_slice( array_values( array_unique( array_map( 'intval', $ids ) ) ), 0, $slide_limit );
    }
);

$slider_posts = ! empty( $resolved_ids )
    ? get_posts( array(
        'post__in'            => $resolved_ids,
        'orderby'             => 'post__in',
        'post_type'           => $post_types,
        'posts_per_page'      => $slide_limit,
        'post_status'         => 'publish',
        'no_found_rows'       => true,
        'ignore_sticky_posts' => true,
    ) )
    : array();

$slides = array();
foreach ( $slider_posts as $sp ) {
    $sp_id      = (int) $sp->ID;
    $sp_cats    = get_the_category( $sp_id );
    $sp_cat     = ! empty( $sp_cats ) ? $sp_cats[0]->name : 'Featured';
    $cat_link   = ( ! empty( $sp_cats ) && ! is_wp_error( $sp_cats[0] ) ) ? get_category_link( (int) $sp_cats[0]->term_id ) : '';
    $cat_url    = is_string( $cat_link ) && '' !== $cat_link ? $cat_link : (string) get_permalink( $sp_id );
    $thumb_id   = (int) get_post_thumbnail_id( $sp_id );
    $sp_thumb   = (string) ( get_the_post_thumbnail_url( $sp_id, 'medium_large' ) ?: '' );
    $mini_thumb = (string) ( get_the_post_thumbnail_url( $sp_id, 'thumbnail' ) ?: $sp_thumb );
    $author_id  = (int) $sp->post_author;
    $author_obj = get_userdata( $author_id );
    $author_nm  = $author_obj ? ( $author_obj->display_name ?: $author_obj->user_login ) : 'HackersShikkhok';
    $author_url = $author_id > 0 ? (string) get_author_posts_url( $author_id ) : (string) get_permalink( $sp_id );
    $avatar_url = (string) get_avatar_url( $author_id, array( 'size' => 56 ) );
    $post_url   = (string) get_permalink( $sp_id );
    $timestamp  = (int) get_post_time( 'U', true, $sp_id );
    $rel_time   = $timestamp > 0 ? human_time_diff( $timestamp, time() ) . ' ago' : 'Recently';
    $excerpt    = function_exists( 'hs_extract_clean_excerpt' )
        ? hs_extract_clean_excerpt( (string) $sp->post_excerpt, (string) $sp->post_content, 22 )
        : wp_trim_words( wp_strip_all_tags( $sp->post_excerpt ?: $sp->post_content ), 22, '...' );

    $slides[] = array(
        'id'         => $sp_id,
        'title'      => get_the_title( $sp_id ),
        'desc'       => $excerpt,
        'url'        => $post_url,
        'cat'        => $sp_cat,
        'cat_url'    => $cat_url,
        'icon'       => '🛡️',
        'thumb_id'   => $thumb_id,
        'thumb'      => $sp_thumb,
        'mini_thumb' => $mini_thumb,
        'author'     => $author_nm,
        'author_url' => $author_url,
        'avatar'     => $avatar_url,
        'date'       => get_the_date( 'M j, Y', $sp_id ),
        'time_ago'   => $rel_time,
        'likes'      => (int) get_post_meta( $sp_id, 'hs_likes_count', true ),
        'views'      => (int) get_post_meta( $sp_id, 'hs_views_count', true ),
        'comments'   => (int) get_comments_number( $sp_id ),
    );
}

// Graceful starter fallback if a brand-new WP install has zero published posts yet
if ( empty( $slides ) ) {
    $verified_count = class_exists( '\HackersShikkhok\Theme\Modules\Tools\UniversalToolRegistry' )
        ? count( \HackersShikkhok\Theme\Modules\Tools\UniversalToolRegistry::get_verified_tools() )
        : 100;
    $slides = array(
        array(
            'id'         => 0,
            'title'      => 'Cybersecurity & Defensive Hardening Academy Track',
            'desc'       => 'Master OWASP Top 10, secure server configuration, and practical defense with interactive lessons and quizzes.',
            'url'        => home_url( '/courses/' ),
            'cat'        => 'CYBER ACADEMY',
            'cat_url'    => home_url( '/courses/faculty/cyber-defense/' ),
            'icon'       => '🛡️',
            'thumb_id'   => 0,
            'thumb'      => '',
            'mini_thumb' => '',
            'author'     => 'HackersShikkhok Team',
            'author_url' => home_url( '/courses/' ),
            'avatar'     => '',
            'date'       => gmdate( 'M j, Y' ),
            'time_ago'   => 'Updated Today',
            'likes'      => 124,
            'views'      => 1850,
            'comments'   => 18,
        ),
        array(
            'id'         => 0,
            'title'      => 'In-Browser Developer & Security Utilities Hub',
            'desc'       => 'Run ' . $verified_count . '+ fast, private client-side tools directly in your browser with zero server uploads.',
            'url'        => home_url( '/tools/' ),
            'cat'        => 'BROWSER TOOLS',
            'cat_url'    => home_url( '/tools/' ),
            'icon'       => '⚡',
            'thumb_id'   => 0,
            'thumb'      => '',
            'mini_thumb' => '',
            'author'     => 'Engineering Lab',
            'author_url' => home_url( '/tools/' ),
            'avatar'     => '',
            'date'       => gmdate( 'M j, Y' ),
            'time_ago'   => 'Live Tools',
            'likes'      => 96,
            'views'      => 1420,
            'comments'   => 12,
        ),
    );
}

$total_slides = count( $slides );
?>

<section class="hs-hero-cosmic-band hs-sec-hero_trending" id="hs-trending-spotlight" data-autoplay-ms="<?php echo (int) $autoplay_ms; ?>" aria-label="Trending Highlights Slider">
    <div class="hs-hero-cosmic-inner">

        <div class="hs-hero-spotlight-card">
            <!-- Active Slides Stage -->
            <div class="hs-spotlight-slides">
                <?php foreach ( $slides as $idx => $sl ) :
                    $p_url = $sl['url'];
                ?>
                <article class="hs-spotlight-slide <?php echo 0 === $idx ? 'is-active' : ''; ?>" data-slide-index="<?php echo (int) $idx; ?>">
                    <!-- Clickable Category Pill -->
                    <a href="<?php echo esc_url( (string) ( $sl['cat_url'] ?? $p_url ) ); ?>" class="hs-slide-cat-badge">
                        <span aria-hidden="true">📁</span>
                        <span><?php echo esc_html( $sl['cat'] ); ?></span>
                    </a>

                    <!-- Clickable Title -->
                    <?php if ( 0 === $idx ) : ?>
                        <h1 class="hs-slide-title">
                            <a href="<?php echo esc_url( $p_url ); ?>"><?php echo esc_html( $sl['title'] ); ?></a>
                        </h1>
                    <?php else : ?>
                        <h2 class="hs-slide-title">
                            <a href="<?php echo esc_url( $p_url ); ?>"><?php echo esc_html( $sl['title'] ); ?></a>
                        </h2>
                    <?php endif; ?>

                    <!-- Desktop Excerpt -->
                    <?php if ( $show_excerpt && '' !== trim( (string) $sl['desc'] ) ) : ?>
                        <a href="<?php echo esc_url( $p_url ); ?>" class="hs-slide-desc"><?php echo esc_html( $sl['desc'] ); ?></a>
                    <?php endif; ?>

                    <!-- Clickable Meta Bar -->
                    <?php if ( $show_metrics ) : ?>
                    <div class="hs-slide-meta-bar">
                        <a href="<?php echo esc_url( (string) ( $sl['author_url'] ?? $p_url ) ); ?>" class="hs-slide-author-chip">
                            <?php if ( '' !== $sl['avatar'] ) : ?>
                                <img src="<?php echo esc_url( $sl['avatar'] ); ?>" alt="<?php echo esc_attr( $sl['author'] ); ?>" class="hs-slide-author-avatar" width="21" height="21" loading="lazy" decoding="async" />
                            <?php else : ?>
                                <span class="hs-slide-author-avatar hs-avatar-fallback" aria-hidden="true">🛡️</span>
                            <?php endif; ?>
                            <span class="hs-slide-author-name"><?php echo esc_html( $sl['author'] ); ?></span>
                        </a>

                        <span class="hs-slide-stat-chip hs-stat-date" title="Published Date">
                            <span aria-hidden="true">📅</span>
                            <span><?php echo esc_html( $sl['date'] ); ?></span>
                        </span>

                        <span class="hs-slide-stat-chip hs-stat-views" title="Views">
                            <span aria-hidden="true">👁️</span>
                            <span><?php echo esc_html( number_format( (int) $sl['views'] ) ); ?></span>
                        </span>

                        <span class="hs-slide-stat-chip hs-stat-time" title="Time Published">
                            <span aria-hidden="true">🕒</span>
                            <span><?php echo esc_html( $sl['time_ago'] ); ?></span>
                        </span>

                        <span class="hs-slide-stat-chip hs-stat-likes" title="Likes">
                            <span aria-hidden="true">❤️</span>
                            <span><?php echo esc_html( number_format( (int) $sl['likes'] ) ); ?></span>
                        </span>

                        <a href="<?php echo esc_url( $p_url . ( str_contains( $p_url, '?' ) ? '&comments=1#comments' : '#comments' ) ); ?>" class="hs-slide-stat-chip hs-stat-comments" title="Comments" aria-label="Comments (<?php echo (int) $sl['comments']; ?>) on <?php echo esc_attr( $sl['title'] ); ?>">
                            <span aria-hidden="true">💬</span>
                            <span><?php echo esc_html( number_format( (int) $sl['comments'] ) ); ?></span>
                        </a>
                    </div>
                    <?php endif; ?>

                    <!-- Desktop CTA Pill Button -->
                    <a href="<?php echo esc_url( $p_url ); ?>" class="hs-slide-read-btn" aria-label="Read full article: <?php echo esc_attr( $sl['title'] ); ?>">
                        <span>আরও পড়ুন</span>
                        <span aria-hidden="true">&rsaquo;</span>
                    </a>

                    <!-- Clickable Thumbnail -->
                    <a href="<?php echo esc_url( $p_url ); ?>" class="hs-slide-media-col" aria-label="<?php echo esc_attr( $sl['title'] ); ?>">
                        <?php if ( ! empty( $sl['thumb_id'] ) ) : ?>
                            <?php
                            if ( 0 === $idx ) {
                                $GLOBALS['hs_lcp_card_marked'] = true;
                            }
                            echo wp_get_attachment_image(
                                (int) $sl['thumb_id'],
                                'medium',
                                false,
                                array(
                                    'class'         => 'hs-slide-media-img',
                                    'alt'           => (string) $sl['title'],
                                    'sizes'         => '(max-width: 767px) 120px, 460px',
                                    'loading'       => 0 === $idx ? 'eager' : 'lazy',
                                    'decoding'      => 0 === $idx ? 'sync' : 'async',
                                    'fetchpriority' => 0 === $idx ? 'high' : 'auto',
                                )
                            );
                            ?>
                        <?php elseif ( '' !== $sl['thumb'] ) : ?>
                            <?php if ( 0 === $idx ) { $GLOBALS['hs_lcp_card_marked'] = true; } ?>
                            <img src="<?php echo esc_url( $sl['thumb'] ); ?>"
                                 alt="<?php echo esc_attr( $sl['title'] ); ?>"
                                 class="hs-slide-media-img"
                                 width="460"
                                 height="280"
                                 loading="<?php echo 0 === $idx ? 'eager' : 'lazy'; ?>"
                                 decoding="<?php echo 0 === $idx ? 'sync' : 'async'; ?>"
                                 <?php echo 0 === $idx ? 'fetchpriority="high"' : ''; ?> />
                        <?php else : ?>
                            <div class="hs-slide-media-fallback">
                                <span class="hs-media-fallback-icon" aria-hidden="true"><?php echo esc_html( $sl['icon'] ); ?></span>
                                <span class="hs-media-fallback-cat"><?php echo esc_html( $sl['cat'] ); ?></span>
                            </div>
                        <?php endif; ?>
                    </a>
                </article>
                <?php endforeach; ?>
            </div>

            <!-- Unified Footer Controls Row -->
            <div class="hs-hero-footer-bar">
                <?php if ( $total_slides > 1 ) : ?>
                <div class="hs-spotlight-dots" id="hs-spotlight-dots" role="tablist" aria-label="Slide indicators">
                    <?php for ( $d = 0; $d < $total_slides; $d++ ) : ?>
                        <button type="button"
                                class="hs-dot-btn <?php echo 0 === $d ? 'is-active' : ''; ?>"
                                role="tab"
                                aria-selected="<?php echo 0 === $d ? 'true' : 'false'; ?>"
                                data-dot-index="<?php echo (int) $d; ?>"
                                onclick="goToHsSpotlight(<?php echo (int) $d; ?>)"
                                aria-label="Go to slide <?php echo (int) ( $d + 1 ); ?>"></button>
                    <?php endfor; ?>
                </div>
                <?php else : ?>
                    <span></span>
                <?php endif; ?>

                <div class="hs-hero-top-controls">
                    <span id="hs-spotlight-counter" class="hs-slide-counter-pill">1 / <?php echo (int) $total_slides; ?></span>
                    <?php if ( $total_slides > 1 ) : ?>
                    <button type="button" class="hs-slide-nav-btn" onclick="stepHsSpotlight(-1)" aria-label="Previous slide">&lsaquo;</button>
                    <button type="button" class="hs-slide-nav-btn" onclick="stepHsSpotlight(1)" aria-label="Next slide">&rsaquo;</button>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Bottom Mini-Card Preview Strip -->
        <?php if ( $total_slides > 1 ) : ?>
        <div class="hs-hero-mini-strip" id="hs-spotlight-mini-strip" role="tablist" aria-label="Featured Slides Preview">
            <?php foreach ( $slides as $m_idx => $sl ) : ?>
            <button type="button"
                    class="hs-mini-slide-card <?php echo 0 === $m_idx ? 'is-active' : ''; ?>"
                    role="tab"
                    aria-selected="<?php echo 0 === $m_idx ? 'true' : 'false'; ?>"
                    data-mini-index="<?php echo (int) $m_idx; ?>"
                    onclick="goToHsSpotlight(<?php echo (int) $m_idx; ?>)">
                <?php if ( ! empty( $sl['thumb_id'] ) ) : ?>
                    <?php
                    echo wp_get_attachment_image(
                        (int) $sl['thumb_id'],
                        'thumbnail',
                        false,
                        array(
                            'class'    => 'hs-mini-thumb',
                            'alt'      => '',
                            'width'    => 46,
                            'height'   => 34,
                            'loading'  => 'lazy',
                            'decoding' => 'async',
                        )
                    );
                    ?>
                <?php elseif ( '' !== ( $sl['mini_thumb'] ?? $sl['thumb'] ) ) : ?>
                    <img src="<?php echo esc_url( (string) ( $sl['mini_thumb'] ?? $sl['thumb'] ) ); ?>" alt="" class="hs-mini-thumb" width="46" height="34" loading="lazy" decoding="async" />
                <?php else : ?>
                    <span class="hs-mini-thumb" aria-hidden="true"><?php echo esc_html( $sl['icon'] ); ?></span>
                <?php endif; ?>
                <span class="hs-mini-title"><?php echo esc_html( $sl['title'] ); ?></span>
                <span class="hs-mini-progress-track" aria-hidden="true">
                    <span class="hs-mini-progress-fill" data-mini-fill="<?php echo (int) $m_idx; ?>"></span>
                </span>
            </button>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

    </div>
</section>

<script>
(function() {
    var stage = document.getElementById('hs-trending-spotlight');
    if (!stage) return;

    var slides = Array.from(stage.querySelectorAll('.hs-spotlight-slide'));
    var dots = Array.from(stage.querySelectorAll('[data-dot-index]'));
    var counter = document.getElementById('hs-spotlight-counter');
    var miniStrip = document.getElementById('hs-spotlight-mini-strip');
    var miniCards = miniStrip ? Array.from(miniStrip.querySelectorAll('[data-mini-index]')) : [];
    var fills = miniStrip ? Array.from(miniStrip.querySelectorAll('[data-mini-fill]')) : [];
    var duration = parseInt(stage.getAttribute('data-autoplay-ms') || '5000', 10);

    if (slides.length <= 1) {
        if (fills[0]) fills[0].style.transform = 'scaleX(1)';
        return;
    }

    var idx = 0;
    var paused = false;
    var elapsed = 0;
    var lastTs = null;
    var touchStartX = 0;

    function syncMiniScroll(targetIdx) {
        if (!miniStrip || !miniCards[targetIdx]) return;
        var card = miniCards[targetIdx];
        var viewLeft = miniStrip.scrollLeft;
        var viewRight = viewLeft + miniStrip.clientWidth;
        var cardLeft = card.offsetLeft;
        var cardRight = cardLeft + card.offsetWidth;
        if (cardLeft < viewLeft + 8) {
            miniStrip.scrollTo({ left: Math.max(0, cardLeft - 10), behavior: 'smooth' });
        } else if (cardRight > viewRight - 8) {
            miniStrip.scrollTo({ left: Math.max(0, cardRight - miniStrip.clientWidth + 10), behavior: 'smooth' });
        }
    }

    function renderSlide(nextIdx) {
        idx = (nextIdx + slides.length) % slides.length;
        slides.forEach(function(s, i) { s.classList.toggle('is-active', i === idx); });
        dots.forEach(function(d, i) {
            var act = (i === idx);
            d.classList.toggle('is-active', act);
            d.setAttribute('aria-selected', act ? 'true' : 'false');
        });
        miniCards.forEach(function(c, i) {
            var act = (i === idx);
            c.classList.toggle('is-active', act);
            c.setAttribute('aria-selected', act ? 'true' : 'false');
        });
        fills.forEach(function(f) { f.style.transform = 'scaleX(0)'; });
        if (counter) counter.textContent = (idx + 1) + ' / ' + slides.length;
        elapsed = 0;
        syncMiniScroll(idx);
    }

    window.goToHsSpotlight = function(targetIdx) {
        renderSlide(targetIdx);
    };

    window.stepHsSpotlight = function(delta) {
        renderSlide(idx + delta);
    };

    stage.addEventListener('mouseenter', function() { paused = true; });
    stage.addEventListener('mouseleave', function() { paused = false; });

    stage.addEventListener('touchstart', function(e) {
        if (e.changedTouches && e.changedTouches[0]) {
            touchStartX = e.changedTouches[0].clientX;
            paused = true;
        }
    }, { passive: true });

    stage.addEventListener('touchend', function(e) {
        paused = false;
        if (e.changedTouches && e.changedTouches[0]) {
            var dx = e.changedTouches[0].clientX - touchStartX;
            if (Math.abs(dx) > 42) {
                stepHsSpotlight(dx < 0 ? 1 : -1);
            }
        }
    }, { passive: true });

    function tick(ts) {
        if (lastTs === null) lastTs = ts;
        var dt = Math.min(120, Math.max(0, ts - lastTs));
        lastTs = ts;

        if (!paused) {
            elapsed += dt;
            var ratio = Math.min(1, elapsed / duration);
            if (fills[idx]) {
                fills[idx].style.transform = 'scaleX(' + ratio.toFixed(4) + ')';
            }
            if (elapsed >= duration) {
                renderSlide(idx + 1);
            }
        }
        window.requestAnimationFrame(tick);
    }

    window.requestAnimationFrame(tick);
})();
</script>
