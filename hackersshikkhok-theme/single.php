<?php
/**
 * Master Single Article Template - HackersShikkhok Ecosystem
 * Mobile-First · Light/Dark Auto Parity · Unified Editorial Tokens · Guarded AdSense
 * Preserves all interactive Like, Bookmark, ToC, Code Copy, Rating, Share, Follow & Report hooks.
 */

declare(strict_types=1);

get_header();

while ( have_posts() ) : the_post();
    $post_id     = (int) get_the_ID();
    $author_id   = (int) get_the_author_meta( 'ID' );
    $author_name = get_the_author();
    $author_bio  = get_the_author_meta( 'description' ) ?: 'Cybersecurity researcher, full-stack engineer, and contributing author at HackersShikkhok.';
    $categories  = get_the_category();
    $primary_cat = ! empty( $categories ) ? $categories[0] : null;
    $tags        = get_the_tags();

    if ( class_exists( '\HackersShikkhok\Theme\Modules\Platform\MetricsManager' ) ) {
        \HackersShikkhok\Theme\Modules\Platform\MetricsManager::increment_views( $post_id );
        $views_count = \HackersShikkhok\Theme\Modules\Platform\MetricsManager::get_views( $post_id );
        $likes_count = \HackersShikkhok\Theme\Modules\Platform\MetricsManager::get_likes( $post_id );
    } else {
        $views_count = (int) get_post_meta( $post_id, 'hs_views_count', true );
        $likes_count = (int) get_post_meta( $post_id, 'hs_likes_count', true );
    }
    $comm_count  = (int) get_comments_number( $post_id );

    $reading_time = function_exists( 'hs_calculate_reading_minutes' )
        ? hs_calculate_reading_minutes( get_the_content(), 200 )
        : max( 1, (int) round( str_word_count( wp_strip_all_tags( get_the_content() ) ) / 200 ) );

    $enable_toc        = (bool) hs_get_setting( 'enable_toc', true );
    $enable_dock       = (bool) hs_get_setting( 'enable_sticky_action_bar', true );
    $enable_author_box = (bool) hs_get_setting( 'enable_author_box', true );
    $enable_related    = (bool) hs_get_setting( 'enable_related_posts', true );
    $related_count     = max( 2, min( 6, (int) hs_get_setting( 'related_posts_count', 3 ) ) );
    $enable_code_copy  = (bool) hs_get_setting( 'enable_code_copy_button', true );
    $enable_report     = (bool) hs_get_setting( 'enable_report_modal', true );
    $enable_mid_ad     = (bool) hs_get_setting( 'enable_mid_article_ad', true );

    $user_id       = get_current_user_id();
    $is_liked      = false;
    $is_bookmarked = false;
    if ( $user_id > 0 ) {
        $user_likes     = (array) get_user_meta( $user_id, '_hs_liked_posts', true );
        $is_liked       = in_array( $post_id, $user_likes, true );
        $user_bookmarks = (array) get_user_meta( $user_id, '_hs_user_bookmarks', true );
        $is_bookmarked  = isset( $user_bookmarks[ (string) $post_id ] );
    } else {
        $is_liked = isset( $_COOKIE[ 'hs_liked_' . $post_id ] );
    }

    $pub_date      = get_the_date( 'M d, Y' );
    $mod_date      = get_the_modified_date( 'M d, Y' );
    $post_url      = get_permalink();
    $hs_ajax_nonce = wp_create_nonce( 'hs_ajax_nonce' );

    $author_xp = 0;
    if ( class_exists( '\HackersShikkhok\Theme\Modules\Platform\UserEcosystem' ) ) {
        $author_wallet = \HackersShikkhok\Theme\Modules\Platform\UserEcosystem::get_wallet_summary( $author_id );
        $author_xp     = (int) ( $author_wallet['points'] ?? 0 );
    } elseif ( class_exists( '\HackersShikkhok\Theme\Modules\LMS\Wallet_Economy' ) ) {
        $author_wallet = \HackersShikkhok\Theme\Modules\LMS\Wallet_Economy::get_wallet( $author_id );
        $author_xp     = (int) ( $author_wallet['xp_points'] ?? 0 );
    }
    $author_rank_info = class_exists( '\HackersShikkhok\Theme\Modules\LMS\Wallet_Economy' )
        ? \HackersShikkhok\Theme\Modules\LMS\Wallet_Economy::resolve_rank_for_xp( $author_xp )
        : array( 'level' => 1, 'title' => 'Cyber Cadet' );
    $author_level     = (int) ( $author_rank_info['level'] ?? 1 );
    $author_rank_name = (string) ( $author_rank_info['title'] ?? 'Cyber Cadet' );

    $rating_avg   = (float) get_post_meta( $post_id, '_hs_article_rating_avg', true );
    $rating_count = (int) get_post_meta( $post_id, '_hs_article_rating_count', true );
    $raw_reviews  = get_post_meta( $post_id, '_hs_article_reviews', true );
    $reviews_list = is_array( $raw_reviews ) ? array_values( array_slice( array_reverse( $raw_reviews, true ), 0, 5 ) ) : array();
    $voter_key    = $user_id > 0 ? 'u_' . $user_id : 'ip_' . md5( sanitize_text_field( (string) ( $_SERVER['REMOTE_ADDR'] ?? 'guest' ) ) );
    $my_rating    = is_array( $raw_reviews ) && isset( $raw_reviews[ $voter_key ]['rating'] ) ? (int) $raw_reviews[ $voter_key ]['rating'] : 0;

    $has_ad_engine = class_exists( '\HackersShikkhok\Theme\Modules\Monetization\AdSenseAutomationEngine' );
?>

<main id="primary" class="site-main hs-single-post-view hs-portal-shell">
    <div class="hs-portal-container">

        <nav class="hs-breadcrumb" aria-label="Breadcrumb">
            <a href="<?php echo esc_url( home_url( '/' ) ); ?>">Home</a>
            <span>/</span>
            <?php if ( $primary_cat ) : ?>
                <a href="<?php echo esc_url( get_category_link( $primary_cat->term_id ) ); ?>">
                    <?php echo esc_html( $primary_cat->name ); ?>
                </a>
                <span>/</span>
            <?php else : ?>
                <a href="<?php echo esc_url( home_url( '/categories/' ) ); ?>">Articles</a>
                <span>/</span>
            <?php endif; ?>
            <span style="color:var(--hs-text-main);font-weight:700;"><?php echo esc_html( wp_trim_words( get_the_title(), 8, '...' ) ); ?></span>
        </nav>

        <div class="hs-portal-split">
            <div style="min-width:0;">
                <article id="post-<?php the_ID(); ?>" <?php post_class( 'hs-article-card hs-surface-card' ); ?>>

                    <header class="hs-article-header" style="margin-bottom:24px;">
                        <div style="display:flex; align-items:center; gap:10px; margin-bottom:12px; flex-wrap:wrap;">
                            <?php if ( $primary_cat ) : ?>
                                <a href="<?php echo esc_url( get_category_link( $primary_cat->term_id ) ); ?>" class="hs-portal-kicker" style="text-decoration:none;">
                                    📁 <?php echo esc_html( $primary_cat->name ); ?>
                                </a>
                            <?php endif; ?>
                            <span style="font-size:12px; color:var(--hs-text-muted); font-family:var(--font-mono);">
                                ⏱ <?php echo esc_html( (string) $reading_time ); ?> min read
                            </span>
                        </div>

                        <h1 class="hs-portal-title" style="font-size:clamp(1.55rem, 3.6vw, 2.45rem); line-height:1.22; margin:0 0 14px; text-wrap:balance;">
                            <?php the_title(); ?>
                        </h1>

                        <?php if ( has_excerpt() ) : ?>
                            <p class="hs-portal-subtitle" style="font-size:15.5px; margin:0 0 18px; max-width:80ch;">
                                <?php echo esc_html( get_the_excerpt() ); ?>
                            </p>
                        <?php endif; ?>

                        <div class="hs-article-meta-bar hs-surface-sub" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:14px;">
                            <a href="<?php echo esc_url( get_author_posts_url( $author_id ) ); ?>" style="text-decoration:none; display:flex; align-items:center; gap:10px;">
                                <img src="<?php echo esc_url( get_avatar_url( $author_id, array( 'size' => 42 ) ) ); ?>" alt="<?php echo esc_attr( $author_name ); ?>" style="width:40px; height:40px; border-radius:50%; border:2px solid var(--hs-platform-editorial); object-fit:cover;" loading="lazy" />
                                <div>
                                    <div style="color:var(--hs-text-main); font-weight:800; font-size:14px; line-height:1.2;">
                                        <?php echo esc_html( $author_name ); ?>
                                    </div>
                                    <div style="color:var(--hs-platform-editorial); font-size:11px; font-family:var(--font-mono); margin-top:2px; font-variant-numeric:tabular-nums;">
                                        Level <?php echo esc_html( (string) $author_level ); ?> · <?php echo esc_html( $author_rank_name ); ?>
                                    </div>
                                </div>
                            </a>

                            <div style="display:flex; align-items:center; gap:14px; font-size:12px; color:var(--hs-text-muted); font-family:var(--font-mono); flex-wrap:wrap;">
                                <span title="Published Date">📅 <?php echo esc_html( $pub_date ); ?></span>
                                <?php if ( $mod_date !== $pub_date ) : ?>
                                    <span title="Last Updated">🔄 <?php echo esc_html( $mod_date ); ?></span>
                                <?php endif; ?>
                                <span title="Total Views">👁 <b id="hs-views-stat" style="color:var(--hs-text-main);"><?php echo esc_html( number_format( $views_count ) ); ?></b></span>
                                <span title="Total Likes">♥ <b id="hs-likes-stat" style="color:var(--hs-text-main);"><?php echo esc_html( number_format( $likes_count ) ); ?></b></span>
                                <a href="#comments" style="color:var(--hs-text-muted); text-decoration:none;" title="Comments">💬 <b style="color:var(--hs-text-main);"><?php echo esc_html( (string) $comm_count ); ?></b></a>
                            </div>
                        </div>

                        <?php
                        $reviewer_id   = (int) get_post_meta( $post_id, '_hs_technical_reviewer_id', true );
                        $reviewer_user = $reviewer_id > 0 ? get_userdata( $reviewer_id ) : null;
                        $reviewer_name = $reviewer_user instanceof \WP_User ? $reviewer_user->display_name : 'HackersShikkhok Editorial Desk';
                        ?>
                        <div class="hs-eeat-verify-bar" style="margin-top:10px; padding:9px 14px; border-radius:10px; background:var(--hs-bg-elevated); border:1px solid var(--hs-border-line); display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:8px; font-size:12px;">
                            <div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap; color:var(--hs-text-main);">
                                <span style="color:var(--hs-accent-emerald); font-weight:800;">✓ Fact-Checked &amp; Reviewed</span>
                                <span style="color:var(--hs-text-muted);">by</span>
                                <?php if ( $reviewer_user instanceof \WP_User ) : ?>
                                    <a href="<?php echo esc_url( get_author_posts_url( $reviewer_id ) ); ?>" style="font-weight:700; color:var(--hs-platform-editorial); text-decoration:none;"><?php echo esc_html( $reviewer_name ); ?></a>
                                <?php else : ?>
                                    <strong style="font-weight:700; color:var(--hs-text-main);"><?php echo esc_html( $reviewer_name ); ?></strong>
                                <?php endif; ?>
                            </div>
                            <a href="<?php echo esc_url( home_url( '/editorial-guidelines/' ) ); ?>" style="font-size:11.5px; font-weight:700; color:var(--hs-platform-editorial); text-decoration:none;">
                                Editorial Guidelines ➔
                            </a>
                        </div>
                    </header>

                    <?php if ( has_post_thumbnail() ) : ?>
                        <figure class="hs-featured-media-frame" style="margin:0 0 24px; border-radius:14px; overflow:hidden; border:1px solid var(--hs-border-line);">
                            <?php the_post_thumbnail( 'large', array( 'style' => 'width:100%; height:auto; display:block; aspect-ratio:16/9; object-fit:cover;', 'fetchpriority' => 'high' ) ); ?>
                        </figure>
                    <?php elseif ( class_exists( '\\HackersShikkhok\\Theme\\Modules\\SEO\\SocialShareImageEngine' ) ) :
                        $post_og = \HackersShikkhok\Theme\Modules\SEO\SocialShareImageEngine::resolve_post_og_image( (int) $post_id );
                        if ( ! empty( $post_og['url'] ) ) :
                    ?>
                        <figure class="hs-featured-media-frame" style="margin:0 0 24px; border-radius:14px; overflow:hidden; border:1px solid var(--hs-border-line);">
                            <img src="<?php echo esc_url( (string) $post_og['url'] ); ?>"
                                 alt="<?php echo esc_attr( get_the_title( $post_id ) ); ?>"
                                 width="<?php echo (int) ( $post_og['width'] ?? 1200 ); ?>"
                                 height="<?php echo (int) ( $post_og['height'] ?? 630 ); ?>"
                                 fetchpriority="high" decoding="async"
                                 style="width:100%; height:auto; display:block; aspect-ratio:1200/630; object-fit:cover;" />
                        </figure>
                    <?php endif; endif; ?>

                    <?php if ( $has_ad_engine ) : ?>
                        <?php \HackersShikkhok\Theme\Modules\Monetization\AdSenseAutomationEngine::render_ad_slot_guarded( 'single_article_top' ); ?>
                    <?php endif; ?>

                    <?php if ( $enable_dock ) : ?>
                    <div class="hs-single-action-dock hs-surface-sub" style="display:flex; justify-content:space-between; align-items:center; margin-bottom:24px; flex-wrap:wrap; gap:10px;">
                        <div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap;">
                            <button type="button" class="hs-dock-btn hs-like-btn <?php echo $is_liked ? 'is-liked' : ''; ?>" data-post-id="<?php echo $post_id; ?>" title="Like this article" aria-label="Like article" style="background:rgba(244,63,94,0.1); border:1px solid <?php echo $is_liked ? '#e11d48' : 'rgba(244,63,94,0.3)'; ?>; color:#e11d48; padding:8px 14px; border-radius:9px; font-weight:700; font-size:12.5px; display:inline-flex; align-items:center; gap:6px; cursor:pointer;">
                                <span>♥</span> <span class="hs-likes-count"><?php echo esc_html( (string) $likes_count ); ?></span> Likes
                            </button>

                            <button type="button" class="hs-dock-btn hs-bookmark-btn <?php echo $is_bookmarked ? 'is-bookmarked' : ''; ?>" data-post-id="<?php echo $post_id; ?>" title="Bookmark to Library" aria-label="Bookmark article" style="background:var(--hs-platform-editorial-soft); border:1px solid <?php echo $is_bookmarked ? 'var(--hs-platform-editorial)' : 'var(--hs-border-line)'; ?>; color:var(--hs-platform-editorial); padding:8px 14px; border-radius:9px; font-weight:700; font-size:12.5px; display:inline-flex; align-items:center; gap:6px; cursor:pointer;">
                                <span>🔖</span> <span class="hs-bookmark-txt"><?php echo $is_bookmarked ? 'Saved' : 'Bookmark'; ?></span>
                            </button>

                            <a href="#comments" class="hs-btn-ghost" style="min-height:36px; padding:7px 12px; font-size:12.5px;">
                                <span>💬</span> <?php echo esc_html( (string) $comm_count ); ?> Comments
                            </a>
                        </div>

                        <div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap;">
                            <div class="hs-share-menu-wrap" style="position:relative;">
                                <button type="button" class="hs-btn-pillar" onclick="toggleHsShareMenu(event)" title="Share Article" style="min-height:36px; padding:7px 14px; font-size:12.5px;">
                                    <span>🔗</span> Share
                                </button>
                                <div id="hs-share-dropdown" class="hs-surface-card" style="display:none; position:absolute; right:0; top:calc(100% + 8px); padding:8px; min-width:185px; z-index:50;">
                                    <a href="https://api.whatsapp.com/send?text=<?php echo rawurlencode( get_the_title() . ' ' . $post_url ); ?>" target="_blank" rel="noopener noreferrer" style="display:flex; align-items:center; gap:8px; padding:8px 10px; color:var(--hs-text-main); font-size:13px; text-decoration:none; border-radius:6px;">
                                        <span>📱</span> WhatsApp
                                    </a>
                                    <a href="https://twitter.com/intent/tweet?text=<?php echo rawurlencode( get_the_title() ); ?>&url=<?php echo rawurlencode( $post_url ); ?>&via=HackersShikkhok" target="_blank" rel="noopener noreferrer" style="display:flex; align-items:center; gap:8px; padding:8px 10px; color:var(--hs-text-main); font-size:13px; text-decoration:none; border-radius:6px;">
                                        <span>𝕏</span> Twitter / X
                                    </a>
                                    <a href="https://www.facebook.com/sharer/sharer.php?u=<?php echo rawurlencode( $post_url ); ?>" target="_blank" rel="noopener noreferrer" style="display:flex; align-items:center; gap:8px; padding:8px 10px; color:var(--hs-text-main); font-size:13px; text-decoration:none; border-radius:6px;">
                                        <span>📘</span> Facebook
                                    </a>
                                    <a href="https://t.me/share/url?url=<?php echo rawurlencode( $post_url ); ?>&text=<?php echo rawurlencode( get_the_title() ); ?>" target="_blank" rel="noopener noreferrer" style="display:flex; align-items:center; gap:8px; padding:8px 10px; color:var(--hs-text-main); font-size:13px; text-decoration:none; border-radius:6px;">
                                        <span>✈️</span> Telegram
                                    </a>
                                    <button type="button" id="hs-native-share-btn" onclick="triggerHsNativeShare(event, '<?php echo esc_js( get_the_title() ); ?>', '<?php echo esc_js( $post_url ); ?>')" style="display:none; width:100%; text-align:left; background:none; border:none; align-items:center; gap:8px; padding:8px 10px; color:var(--hs-text-main); font-size:13px; font-weight:700; cursor:pointer; border-radius:6px;">
                                        <span>📤</span> Share via Device
                                    </button>
                                    <button type="button" onclick="copyHsPostLink(event, '<?php echo esc_js( $post_url ); ?>')" style="width:100%; text-align:left; background:none; border:none; display:flex; align-items:center; gap:8px; padding:8px 10px; color:var(--hs-platform-editorial); font-size:13px; font-weight:700; cursor:pointer; border-radius:6px;">
                                        <span>📋</span> <span id="hs-copy-link-txt">Copy Link</span>
                                    </button>
                                </div>
                            </div>

                            <?php if ( $enable_report ) : ?>
                            <button type="button" onclick="openHsReportModal()" class="hs-btn-ghost" title="Report Incorrect Information" style="min-height:36px; padding:7px 11px; font-size:12px;" aria-label="Report article">
                                ⚠️ Report
                            </button>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endif; ?>

                    <?php if ( $enable_toc ) : ?>
                    <div id="hs-toc-container" class="hs-toc-box hs-surface-sub" style="display:none; padding:16px 20px; margin-bottom:26px;">
                        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:10px; cursor:pointer;" onclick="toggleHsToc()">
                            <div style="display:flex; align-items:center; gap:8px; color:var(--hs-platform-editorial); font-weight:800; font-size:13px; text-transform:uppercase; letter-spacing:0.6px;">
                                <span>📑</span> Table of Contents
                            </div>
                            <span id="hs-toc-toggle-icon" style="color:var(--hs-text-muted); font-size:12px; font-family:var(--font-mono);">[ Collapse − ]</span>
                        </div>
                        <nav id="hs-toc-list" aria-label="Table of Contents" style="font-size:14px; line-height:1.7; color:var(--hs-text-main);"></nav>
                    </div>
                    <?php endif; ?>

                    <div class="entry-content hs-article-body" style="font-size:16.5px; line-height:1.82; max-width:74ch; margin:0 auto;">
                        <?php
                        the_content();

                        wp_link_pages( array(
                            'before' => '<div class="page-links hs-surface-sub" style="margin-top:24px; font-weight:700;">' . esc_html__( 'Pages:', 'hackersshikkhok-theme' ),
                            'after'  => '</div>',
                        ) );
                        ?>
                    </div>

                    <?php if ( $has_ad_engine && $enable_mid_ad ) : ?>
                        <?php \HackersShikkhok\Theme\Modules\Monetization\AdSenseAutomationEngine::render_ad_slot_guarded( 'single_article_bottom' ); ?>
                    <?php endif; ?>

                    <?php if ( ! empty( $tags ) ) : ?>
                        <div class="hs-article-tags-wrap" style="margin-top:28px; padding-top:20px; border-top:1px solid var(--hs-border-line); display:flex; flex-wrap:wrap; gap:8px; align-items:center;">
                            <span style="font-size:12.5px; color:var(--hs-text-muted); font-weight:700; font-family:var(--font-mono);">🏷 Topics:</span>
                            <?php foreach ( $tags as $tag ) : ?>
                                <a href="<?php echo esc_url( get_tag_link( $tag->term_id ) ); ?>" style="font-size:12px; background:var(--hs-bg-elevated); color:var(--hs-text-main); padding:4px 12px; border-radius:7px; border:1px solid var(--hs-border-line); text-decoration:none; font-family:var(--font-mono);">
                                    #<?php echo esc_html( $tag->name ); ?>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>

                    <?php if ( $enable_author_box ) :
                        $author_github  = get_user_meta( $author_id, '_hs_social_github', true );
                        $author_twitter = get_user_meta( $author_id, '_hs_social_twitter', true );
                    ?>
                    <div class="hs-author-showcase-box hs-surface-sub" style="margin-top:32px; padding:22px; display:flex; gap:18px; align-items:flex-start; flex-wrap:wrap;">
                        <a href="<?php echo esc_url( get_author_posts_url( $author_id ) ); ?>" style="text-decoration:none; flex-shrink:0;">
                            <img src="<?php echo esc_url( get_avatar_url( $author_id, array( 'size' => 72 ) ) ); ?>" alt="<?php echo esc_attr( $author_name ); ?>" style="width:60px; height:60px; border-radius:50%; border:2px solid var(--hs-platform-editorial); object-fit:cover;" loading="lazy" />
                        </a>
                        <div style="flex:1; min-width:220px;">
                            <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; margin-bottom:6px;">
                                <div>
                                    <span class="hs-portal-kicker" style="font-size:10px;">Staff Author</span>
                                    <h3 style="margin:4px 0 0; font-size:1.15rem; font-weight:800; color:var(--hs-text-main);">
                                        <a href="<?php echo esc_url( get_author_posts_url( $author_id ) ); ?>" style="color:inherit; text-decoration:none;">
                                            <?php echo esc_html( $author_name ); ?>
                                        </a>
                                    </h3>
                                </div>

                                <button type="button" onclick="toggleAuthorFollow(event, <?php echo $author_id; ?>)" class="hs-follow-btn hs-btn-ghost" id="hs-follow-author-btn" style="min-height:34px; padding:6px 14px; font-size:12px;">
                                    + Follow Author
                                </button>
                            </div>

                            <p style="color:var(--hs-text-muted); font-size:13.5px; line-height:1.6; margin:0 0 10px;">
                                <?php echo esc_html( $author_bio ); ?>
                            </p>

                            <div style="display:flex; gap:12px; align-items:center; font-size:12.5px; font-family:var(--font-mono); flex-wrap:wrap;">
                                <a href="<?php echo esc_url( get_author_posts_url( $author_id ) ); ?>" style="color:var(--hs-platform-editorial); text-decoration:none; font-weight:700;">
                                    View all articles ➔
                                </a>
                                <?php if ( ! empty( $author_github ) ) : ?>
                                    <a href="https://github.com/<?php echo esc_attr( $author_github ); ?>" target="_blank" rel="noopener noreferrer" style="color:var(--hs-text-muted); text-decoration:none;">GitHub</a>
                                <?php endif; ?>
                                <?php if ( ! empty( $author_twitter ) ) : ?>
                                    <a href="https://twitter.com/<?php echo esc_attr( $author_twitter ); ?>" target="_blank" rel="noopener noreferrer" style="color:var(--hs-text-muted); text-decoration:none;">Twitter</a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>

                    <section id="hs-article-reviews" class="hs-article-reviews-card hs-surface-sub" style="margin-top:28px; padding:20px;">
                        <div style="display:flex; justify-content:space-between; align-items:flex-start; flex-wrap:wrap; gap:14px; margin-bottom:16px;">
                            <div>
                                <div style="font-size:11px; font-weight:800; color:var(--hs-platform-editorial); text-transform:uppercase; letter-spacing:0.7px; margin-bottom:4px;">Community Quality Signal</div>
                                <h3 style="margin:0; font-size:1.1rem; font-weight:800; color:var(--hs-text-main);">Rate &amp; Review This Guide</h3>
                                <p style="margin:4px 0 0; font-size:12.5px; color:var(--hs-text-muted);">Signed-in readers earn <b style="color:var(--hs-platform-editorial);">+10 Scholar XP</b> for their first verified review.</p>
                            </div>
                            <div style="text-align:right; font-variant-numeric:tabular-nums;">
                                <div style="font-size:1.45rem; font-weight:900; color:var(--hs-platform-community); line-height:1;">
                                    ★ <span id="hs-rating-avg-val"><?php echo esc_html( $rating_count > 0 ? number_format( $rating_avg, 1 ) : '—' ); ?></span>
                                    <span style="font-size:13px; color:var(--hs-text-muted); font-weight:600;">/ 5.0</span>
                                </div>
                                <div style="font-size:12px; color:var(--hs-text-muted); font-family:var(--font-mono); margin-top:4px;">
                                    <span id="hs-rating-count-val"><?php echo esc_html( (string) $rating_count ); ?></span> verified reviews
                                </div>
                            </div>
                        </div>

                        <form id="hs-article-rating-form" onsubmit="submitHsArticleRating(event, <?php echo $post_id; ?>)" style="display:flex; flex-direction:column; gap:12px;">
                            <div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap;">
                                <span style="font-size:13px; color:var(--hs-text-main); font-weight:700;">Your Rating:</span>
                                <div class="hs-star-picker" role="radiogroup" aria-label="Select 1 to 5 stars" style="display:inline-flex; gap:6px;">
                                    <?php for ( $star = 1; $star <= 5; $star++ ) :
                                        $active_star = $my_rating >= $star;
                                        $is_checked  = $my_rating === $star;
                                    ?>
                                        <button type="button" class="hs-star-btn <?php echo $active_star ? 'is-selected' : ''; ?>" role="radio" aria-checked="<?php echo $is_checked ? 'true' : 'false'; ?>" data-star="<?php echo $star; ?>" onclick="selectHsStar(<?php echo $star; ?>)" aria-label="Rate <?php echo $star; ?> star<?php echo $star > 1 ? 's' : ''; ?>" style="width:36px; height:36px; border-radius:9px; border:1px solid <?php echo $active_star ? 'var(--hs-platform-community)' : 'var(--hs-border-line)'; ?>; background:<?php echo $active_star ? 'var(--hs-platform-community-soft)' : 'var(--hs-card-bg)'; ?>; color:<?php echo $active_star ? 'var(--hs-platform-community)' : 'var(--hs-text-muted)'; ?>; font-size:18px; cursor:pointer; display:inline-flex; align-items:center; justify-content:center;">★</button>
                                    <?php endfor; ?>
                                </div>
                                <input type="hidden" id="hs-selected-rating" value="<?php echo esc_attr( (string) $my_rating ); ?>" />
                                <span id="hs-selected-rating-label" style="font-size:12px; color:var(--hs-text-muted); font-family:var(--font-mono);">
                                    <?php echo $my_rating > 0 ? esc_html( $my_rating . ' / 5 selected' ) : 'Click a star'; ?>
                                </span>
                            </div>

                            <textarea id="hs-review-note-input" rows="2" maxlength="400" placeholder="Optional: share what helped or what could be improved (up to 400 chars)..." style="width:100%; background:var(--hs-card-bg); border:1px solid var(--hs-border-line); border-radius:10px; color:var(--hs-text-main); padding:10px 14px; font-size:13px; font-family:inherit; resize:vertical; box-sizing:border-box;"></textarea>

                            <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px;">
                                <div id="hs-rating-feedback" style="font-size:13px; color:var(--hs-platform-editorial);"></div>
                                <button type="submit" id="hs-rating-submit-btn" class="hs-btn-pillar">
                                    Submit Review
                                </button>
                            </div>
                        </form>

                        <div id="hs-recent-reviews-list" style="margin-top:16px; display:flex; flex-direction:column; gap:10px;">
                            <?php foreach ( $reviews_list as $rev ) :
                                $r_stars = max( 1, min( 5, (int) ( $rev['rating'] ?? 5 ) ) );
                                $r_note  = trim( (string) ( $rev['note'] ?? '' ) );
                                if ( '' === $r_note ) {
                                    continue;
                                }
                            ?>
                                <div class="hs-surface-card" style="padding:12px 14px;">
                                    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:4px; gap:8px;">
                                        <span style="font-size:13px; font-weight:700; color:var(--hs-text-main);"><?php echo esc_html( (string) ( $rev['reviewer'] ?? 'Community Reader' ) ); ?></span>
                                        <span style="font-size:12px; color:var(--hs-platform-community); font-family:var(--font-mono);"><?php echo esc_html( str_repeat( '★', $r_stars ) . str_repeat( '☆', 5 - $r_stars ) ); ?></span>
                                    </div>
                                    <p style="margin:0; font-size:13px; color:var(--hs-text-muted); line-height:1.5;"><?php echo esc_html( $r_note ); ?></p>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </section>

                    <?php
                    if ( $enable_related ) :
                        $related_query_args = array(
                            'post__not_in'        => array( $post_id ),
                            'posts_per_page'      => $related_count,
                            'post_status'         => 'publish',
                            'ignore_sticky_posts' => true,
                            'no_found_rows'       => true,
                        );
                        if ( $primary_cat ) {
                            $related_query_args['cat'] = $primary_cat->term_id;
                        }
                        $related_query = new \WP_Query( $related_query_args );

                        if ( $related_query->have_posts() ) :
                    ?>
                    <section class="hs-related-articles-section" style="margin-top:36px; padding-top:26px; border-top:1px solid var(--hs-border-line);">
                        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:16px; flex-wrap:wrap; gap:10px;">
                            <div>
                                <div style="font-size:11px; font-weight:800; color:var(--hs-platform-editorial); text-transform:uppercase; letter-spacing:0.8px; margin-bottom:4px;">Contextual Deep Dive</div>
                                <h2 style="font-size:1.25rem; font-weight:800; color:var(--hs-text-main); margin:0;">Related Guides &amp; Tutorials</h2>
                            </div>
                            <?php if ( $primary_cat ) : ?>
                                <a href="<?php echo esc_url( get_category_link( $primary_cat->term_id ) ); ?>" style="font-size:12px; color:var(--hs-platform-editorial); font-weight:700; text-decoration:none;">
                                    Browse archive ➔
                                </a>
                            <?php endif; ?>
                        </div>

                        <div class="hs-ds-grid hs-related-grid">
                            <?php
                            while ( $related_query->have_posts() ) :
                                $related_query->the_post();
                                if ( function_exists( 'hs_render_card' ) ) {
                                    hs_render_card( get_post(), 'standard', array( 'show_cta' => false ) );
                                }
                            endwhile;
                            wp_reset_postdata();
                            ?>
                        </div>
                    </section>
                    <?php endif; endif; ?>

                    <?php
                    if ( comments_open() || get_comments_number() ) :
                        comments_template();
                    endif;
                    ?>

                </article>
            </div>

            <?php get_sidebar(); ?>
        </div>
    </div>
</main>

<?php if ( $enable_report ) : ?>
<div id="hs-report-modal-backdrop" style="display:none; position:fixed; inset:0; background:rgba(8,13,23,0.75); backdrop-filter:blur(6px); z-index:99999; align-items:center; justify-content:center; padding:16px;">
    <div class="hs-surface-card" style="border-color:rgba(225,29,72,0.45); border-radius:18px; max-width:480px; width:100%; padding:24px; position:relative;">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:14px;">
            <div style="display:flex; align-items:center; gap:8px; color:#e11d48; font-size:16px; font-weight:800;">
                <span>⚠️</span> Report Article Content
            </div>
            <button type="button" onclick="closeHsReportModal()" style="background:none; border:none; color:var(--hs-text-muted); font-size:20px; cursor:pointer;" aria-label="Close modal">✕</button>
        </div>

        <p style="color:var(--hs-text-muted); font-size:13px; margin:0 0 16px; line-height:1.5;">
            Our editorial and technical review team inspects every reported article to maintain strict accuracy and safety standards.
        </p>

        <form id="hs-report-form" onsubmit="submitHsReport(event, <?php echo $post_id; ?>)">
            <div style="margin-bottom:16px;">
                <label style="display:block; color:var(--hs-text-main); font-size:12px; font-weight:700; margin-bottom:8px;">Reason for Report:</label>
                <div style="display:flex; flex-direction:column; gap:8px; font-size:13px; color:var(--hs-text-main);">
                    <label style="display:flex; align-items:center; gap:8px; cursor:pointer;">
                        <input type="radio" name="hs_report_reason" value="Spam or Commercial Solicitation" checked />
                        Spam or commercial advertising
                    </label>
                    <label style="display:flex; align-items:center; gap:8px; cursor:pointer;">
                        <input type="radio" name="hs_report_reason" value="False or Inaccurate Technical Info" />
                        False or inaccurate technical instructions
                    </label>
                    <label style="display:flex; align-items:center; gap:8px; cursor:pointer;">
                        <input type="radio" name="hs_report_reason" value="Broken Code or Security Vulnerability" />
                        Broken code or hazardous exploit code
                    </label>
                    <label style="display:flex; align-items:center; gap:8px; cursor:pointer;">
                        <input type="radio" name="hs_report_reason" value="Plagiarism or Copyright Infringement" />
                        Plagiarism or unauthorized copy
                    </label>
                </div>
            </div>

            <div style="margin-bottom:18px;">
                <label for="hs-report-details" style="display:block; color:var(--hs-text-main); font-size:12px; font-weight:700; margin-bottom:6px;">Additional Context (Optional):</label>
                <textarea id="hs-report-details" rows="3" placeholder="Provide additional details or link to original source..." style="width:100%; background:var(--hs-bg-elevated); border:1px solid var(--hs-border-line); border-radius:10px; color:var(--hs-text-main); padding:10px; font-size:13px; resize:vertical; font-family:inherit;"></textarea>
            </div>

            <div id="hs-report-feedback" style="display:none; padding:10px 14px; border-radius:8px; font-size:13px; margin-bottom:16px;"></div>

            <div style="display:flex; justify-content:flex-end; gap:10px;">
                <button type="button" onclick="closeHsReportModal()" class="hs-btn-ghost">Cancel</button>
                <button type="submit" id="hs-report-submit-btn" style="padding:8px 18px; border-radius:9px; background:#e11d48; border:none; color:#ffffff; font-size:13px; font-weight:800; cursor:pointer;">
                    Submit Report
                </button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<script>
document.addEventListener('DOMContentLoaded', function() {
    var enableCodeCopy = <?php echo $enable_code_copy ? 'true' : 'false'; ?>;
    var codeBlocks = document.querySelectorAll('.hs-article-body pre');
    codeBlocks.forEach(function(pre) {
        var code = pre.querySelector('code');
        var codeText = code ? code.innerText : pre.innerText;

        var artCard = pre.closest('.hs-art-code-card');
        if (artCard) {
            if (enableCodeCopy) {
                var artHead = artCard.querySelector('.hs-art-code-head');
                if (artHead && !artHead.querySelector('.hs-art-code-copy')) {
                    var artCopyBtn = document.createElement('button');
                    artCopyBtn.type = 'button';
                    artCopyBtn.className = 'hs-art-code-copy';
                    artCopyBtn.textContent = '📋 Copy Code';
                    artCopyBtn.addEventListener('click', function() {
                        if (!navigator.clipboard) return;
                        navigator.clipboard.writeText(codeText).then(function() {
                            artCopyBtn.textContent = '✓ Copied!';
                            artCopyBtn.classList.add('is-copied');
                            setTimeout(function() {
                                artCopyBtn.textContent = '📋 Copy Code';
                                artCopyBtn.classList.remove('is-copied');
                            }, 2200);
                        }).catch(function() {});
                    });
                    artHead.appendChild(artCopyBtn);
                }
            }
            return;
        }

        if (pre.closest('.hs-code-block-wrapper')) {
            return;
        }

        var lang = 'CODE';
        if (code && code.className) {
            var match = code.className.match(/language-([a-z0-9]+)/i);
            if (match) lang = match[1].toUpperCase();
        }

        var wrapper = document.createElement('div');
        wrapper.className = 'hs-code-block-wrapper hs-code-surface';
        wrapper.style.cssText = 'position:relative; margin:22px 0; overflow:hidden;';

        var header = document.createElement('div');
        header.className = 'hs-code-header';
        header.style.cssText = 'display:flex; justify-content:space-between; align-items:center; background:rgba(15,23,42,0.92); padding:8px 14px; border-bottom:1px solid rgba(255,255,255,0.08); font-family:var(--font-mono); font-size:12px; color:#94a3b8; user-select:none;';

        header.innerHTML = '<div style="display:flex; align-items:center; gap:7px;">' +
            '<span style="display:inline-block; width:10px; height:10px; border-radius:50%; background:#ff5f56;"></span>' +
            '<span style="display:inline-block; width:10px; height:10px; border-radius:50%; background:#ffbd2e;"></span>' +
            '<span style="display:inline-block; width:10px; height:10px; border-radius:50%; background:#27c93f;"></span>' +
            '<span style="margin-left:6px; color:#38bdf8; font-weight:700;">' + lang + '</span>' +
            '</div>';

        if (enableCodeCopy) {
            var copyBtn = document.createElement('button');
            copyBtn.type = 'button';
            copyBtn.className = 'hs-code-copy-btn';
            copyBtn.innerHTML = '📋 Copy Code';
            copyBtn.style.cssText = 'background:rgba(56,189,248,0.14); border:1px solid rgba(56,189,248,0.35); color:#38bdf8; font-size:11px; font-weight:700; padding:3px 10px; border-radius:6px; cursor:pointer; font-family:inherit;';

            copyBtn.addEventListener('click', function() {
                if (!navigator.clipboard) return;
                navigator.clipboard.writeText(codeText).then(function() {
                    copyBtn.innerHTML = '✓ Copied!';
                    copyBtn.style.background = '#38bdf8';
                    copyBtn.style.color = '#080d17';
                    setTimeout(function() {
                        copyBtn.innerHTML = '📋 Copy Code';
                        copyBtn.style.background = 'rgba(56,189,248,0.14)';
                        copyBtn.style.color = '#38bdf8';
                    }, 2200);
                }).catch(function() {});
            });
            header.appendChild(copyBtn);
        }

        pre.parentNode.insertBefore(wrapper, pre);
        wrapper.appendChild(header);
        wrapper.appendChild(pre);
        pre.style.margin = '0';
        pre.style.padding = '16px';
        pre.style.background = 'transparent';
        pre.style.color = 'var(--hs-code-ink)';
    });

    var headings = document.querySelectorAll('.hs-article-body h2, .hs-article-body h3');
    var tocContainer = document.getElementById('hs-toc-container');
    var tocList = document.getElementById('hs-toc-list');

    if (headings.length >= 2 && tocContainer && tocList) {
        var ol = document.createElement('ol');
        ol.style.cssText = 'margin:0; padding-left:20px;';

        headings.forEach(function(h, i) {
            var id = h.id || ('hs-section-' + (i + 1));
            h.id = id;

            var li = document.createElement('li');
            li.style.cssText = (h.tagName.toLowerCase() === 'h3') ? 'margin-left:16px; margin-top:4px;' : 'margin-top:6px; font-weight:600;';

            var a = document.createElement('a');
            a.href = '#' + id;
            a.textContent = h.innerText.replace(/[#¶]/g, '').trim();
            a.style.cssText = 'color:var(--hs-text-main); text-decoration:none; transition:color 0.15s;';
            a.addEventListener('mouseenter', function() { a.style.color = 'var(--hs-platform-editorial)'; });
            a.addEventListener('mouseleave', function() { a.style.color = 'var(--hs-text-main)'; });

            li.appendChild(a);
            ol.appendChild(li);
        });

        tocList.appendChild(ol);
        tocContainer.style.display = 'block';
    }

    var bmarkBtn = document.querySelector('.hs-bookmark-btn');
    if (bmarkBtn) {
        bmarkBtn.addEventListener('click', function(e) {
            e.preventDefault();
            var pid = this.dataset.postId;
            var txt = this.querySelector('.hs-bookmark-txt');
            var btn = this;

            var fd = new FormData();
            fd.append('action', 'hs_bookmark_post');
            fd.append('post_id', pid);
            fd.append('nonce', '<?php echo esc_js( $hs_ajax_nonce ); ?>');

            fetch('<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>', {
                method: 'POST',
                body: fd
            })
            .then(function(r) { return r.json(); })
            .then(function(res) {
                if (res && res.success) {
                    var isB = res.data && res.data.is_bookmarked;
                    btn.classList.toggle('is-bookmarked', isB);
                    if (txt) txt.textContent = isB ? 'Saved' : 'Bookmark';
                }
            })
            .catch(function() {});
        });
    }
});

function toggleHsToc() {
    var list = document.getElementById('hs-toc-list');
    var icon = document.getElementById('hs-toc-toggle-icon');
    if (!list) return;
    var isHidden = list.style.display === 'none';
    list.style.display = isHidden ? 'block' : 'none';
    if (icon) icon.textContent = isHidden ? '[ Collapse − ]' : '[ Expand + ]';
}

function toggleHsShareMenu(e) {
    if (e) { e.preventDefault(); e.stopPropagation(); }
    var dd = document.getElementById('hs-share-dropdown');
    if (dd) {
        dd.style.display = dd.style.display === 'block' ? 'none' : 'block';
    }
}

document.addEventListener('click', function(e) {
    var dd = document.getElementById('hs-share-dropdown');
    if (dd && !e.target.closest('.hs-share-menu-wrap')) {
        dd.style.display = 'none';
    }
});

function copyHsPostLink(e, url) {
    if (e) { e.preventDefault(); e.stopPropagation(); }
    navigator.clipboard.writeText(url).then(function() {
        var txt = document.getElementById('hs-copy-link-txt');
        if (txt) txt.textContent = '✓ Link Copied!';
        setTimeout(function() {
            if (txt) txt.textContent = 'Copy Link';
            var dd = document.getElementById('hs-share-dropdown');
            if (dd) dd.style.display = 'none';
        }, 1800);
    });
}

function openHsReportModal() {
    var m = document.getElementById('hs-report-modal-backdrop');
    if (m) {
        m.style.display = 'flex';
        document.body.style.overflow = 'hidden';
    }
}

function closeHsReportModal() {
    var m = document.getElementById('hs-report-modal-backdrop');
    if (m) {
        m.style.display = 'none';
        document.body.style.overflow = '';
    }
}

function submitHsReport(e, postId) {
    e.preventDefault();
    var sel = document.querySelector('input[name="hs_report_reason"]:checked');
    var reason = sel ? sel.value : 'General Report';
    var details = document.getElementById('hs-report-details').value;
    var fb = document.getElementById('hs-report-feedback');
    var btn = document.getElementById('hs-report-submit-btn');

    if (btn) btn.disabled = true;

    var fd = new FormData();
    fd.append('action', 'hs_report_post');
    fd.append('post_id', postId);
    fd.append('reason', reason);
    fd.append('details', details);
    fd.append('nonce', '<?php echo esc_js( $hs_ajax_nonce ); ?>');

    fetch('<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>', {
        method: 'POST',
        body: fd
    })
    .then(function(r) { return r.json(); })
    .then(function(res) {
        if (fb) {
            fb.style.display = 'block';
            if (res && res.success) {
                fb.style.background = 'rgba(16,185,129,0.15)';
                fb.style.border = '1px solid #10b981';
                fb.style.color = '#10b981';
                fb.textContent = res.data && res.data.message ? res.data.message : 'Report submitted successfully.';
                setTimeout(function() { closeHsReportModal(); }, 2400);
            } else {
                fb.style.background = 'rgba(225,29,72,0.15)';
                fb.style.border = '1px solid #e11d48';
                fb.style.color = '#e11d48';
                fb.textContent = res && res.data && res.data.message ? res.data.message : 'Failed to submit report.';
                if (btn) btn.disabled = false;
            }
        }
    })
    .catch(function() {
        if (btn) btn.disabled = false;
    });
}

document.addEventListener('DOMContentLoaded', function() {
    var nativeShareBtn = document.getElementById('hs-native-share-btn');
    if (nativeShareBtn && navigator.share) {
        nativeShareBtn.style.display = 'flex';
    }
});

function triggerHsNativeShare(e, title, url) {
    if (e) { e.preventDefault(); e.stopPropagation(); }
    if (!navigator.share) return;
    navigator.share({ title: title, url: url }).catch(function() {});
}

function selectHsStar(stars) {
    var inp = document.getElementById('hs-selected-rating');
    var lbl = document.getElementById('hs-selected-rating-label');
    if (inp) inp.value = String(stars);
    if (lbl) lbl.textContent = stars + ' / 5 selected';
    document.querySelectorAll('.hs-star-btn').forEach(function(btn) {
        var s = parseInt(btn.getAttribute('data-star') || '0', 10);
        var active = s <= stars;
        btn.classList.toggle('is-selected', active);
        btn.setAttribute('aria-checked', s === stars ? 'true' : 'false');
        btn.style.borderColor = active ? 'var(--hs-platform-community)' : 'var(--hs-border-line)';
        btn.style.background = active ? 'var(--hs-platform-community-soft)' : 'var(--hs-card-bg)';
        btn.style.color = active ? 'var(--hs-platform-community)' : 'var(--hs-text-muted)';
    });
}

function submitHsArticleRating(e, postId) {
    e.preventDefault();
    var ratingVal = parseInt((document.getElementById('hs-selected-rating') || {}).value || '0', 10);
    var noteEl = document.getElementById('hs-review-note-input');
    var fb = document.getElementById('hs-rating-feedback');
    var btn = document.getElementById('hs-rating-submit-btn');

    if (ratingVal < 1 || ratingVal > 5) {
        if (fb) {
            fb.style.color = 'var(--hs-platform-community)';
            fb.textContent = 'Please select between 1 and 5 stars first.';
        }
        return;
    }

    if (btn) btn.disabled = true;

    var fd = new FormData();
    fd.append('action', 'hs_rate_article');
    fd.append('post_id', String(postId));
    fd.append('rating', String(ratingVal));
    fd.append('review_note', noteEl ? noteEl.value : '');
    fd.append('nonce', '<?php echo esc_js( $hs_ajax_nonce ); ?>');

    fetch('<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>', {
        method: 'POST',
        body: fd
    })
    .then(function(r) { return r.json(); })
    .then(function(res) {
        if (btn) btn.disabled = false;
        if (res && res.success && res.data) {
            var avgEl = document.getElementById('hs-rating-avg-val');
            var cntEl = document.getElementById('hs-rating-count-val');
            if (avgEl) avgEl.textContent = Number(res.data.avg || 0).toFixed(1);
            if (cntEl) cntEl.textContent = String(res.data.count || 0);
            if (fb) {
                fb.style.color = 'var(--hs-platform-tools)';
                fb.textContent = res.data.message || 'Review saved!';
            }
            var listEl = document.getElementById('hs-recent-reviews-list');
            if (listEl && Array.isArray(res.data.reviews_list)) {
                listEl.innerHTML = '';
                res.data.reviews_list.forEach(function(item) {
                    if (!item || !item.note) return;
                    var card = document.createElement('div');
                    card.className = 'hs-surface-card';
                    card.style.cssText = 'padding:12px 14px;';
                    var top = document.createElement('div');
                    top.style.cssText = 'display:flex; justify-content:space-between; align-items:center; margin-bottom:4px; gap:8px;';
                    var nameSpan = document.createElement('span');
                    nameSpan.style.cssText = 'font-size:13px; font-weight:700; color:var(--hs-text-main);';
                    nameSpan.textContent = item.reviewer || 'Community Reader';
                    var starSpan = document.createElement('span');
                    starSpan.style.cssText = 'font-size:12px; color:var(--hs-platform-community); font-family:var(--font-mono);';
                    var sNum = Math.max(1, Math.min(5, parseInt(item.rating || 5, 10)));
                    starSpan.textContent = '★'.repeat(sNum) + '☆'.repeat(5 - sNum);
                    top.appendChild(nameSpan);
                    top.appendChild(starSpan);
                    var p = document.createElement('p');
                    p.style.cssText = 'margin:0; font-size:13px; color:var(--hs-text-muted); line-height:1.5;';
                    p.textContent = item.note;
                    card.appendChild(top);
                    card.appendChild(p);
                    listEl.appendChild(card);
                });
            }
        } else if (fb) {
            fb.style.color = '#e11d48';
            fb.textContent = (res && res.data && res.data.message) ? res.data.message : 'Unable to save review.';
        }
    })
    .catch(function() {
        if (btn) btn.disabled = false;
        if (fb) {
            fb.style.color = '#e11d48';
            fb.textContent = 'Network error while saving rating.';
        }
    });
}

function toggleAuthorFollow(e, authorId) {
    if (e) e.preventDefault();
    var btn = document.getElementById('hs-follow-author-btn');
    if (!btn) return;

    fetch('/wp-json/hackersshikkhok/v1/user/follow', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-WP-Nonce': '<?php echo esc_js( wp_create_nonce( 'wp_rest' ) ); ?>'
        },
        body: JSON.stringify({ target_user_id: authorId })
    })
    .then(function(r) {
        if (r.status === 401 || r.status === 403) {
            if (typeof openHsAuthModal === 'function') openHsAuthModal('login');
            throw new Error('auth_required');
        }
        return r.json();
    })
    .then(function(res) {
        if (res && res.success) {
            btn.textContent = res.followed ? '✓ Following Author' : '+ Follow Author';
            btn.style.background = res.followed ? 'var(--hs-platform-editorial)' : '';
            btn.style.color = res.followed ? '#FFFFFF' : '';
        }
    })
    .catch(function() {});
}
</script>

<?php
endwhile;

get_footer();
