<?php
/**
 * Master Pro Header Template - HackersShikkhok (v6.0.0)
 * Brand: HackersShikkhok (https://hackersshikkhok.com)
 *
 * Features:
 * - Automatic Device Light/Dark Mode Detection (prefers-color-scheme) + Live Toggle
 * - Admin-Configurable Dismissible Top Notice Bar
 * - Clean Sticky Primary Navigation (Home, Articles, Courses, Tools Mega Menu, Q&A)
 * - Scoped Ctrl+K Global Command Search (All | Tools | Courses | Articles | Q&A)
 * - Home Icon placed cleanly to the left of HackersShikkhok Logo
 * - Logged-In Only 4-Item Member Quick Bar (Add New Post, Dashboard, Notifications, Balance)
 */
declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

$is_logged_in = is_user_logged_in();
$current_uid  = get_current_user_id();
$current_user = $is_logged_in ? wp_get_current_user() : null;
$u_name       = $is_logged_in ? ( $current_user->display_name ?: $current_user->user_login ) : '';

// Authoritative Wallet Balance
if ( $is_logged_in && class_exists( '\HackersShikkhok\Theme\Modules\Platform\UserEcosystem' ) ) {
    $wallet_data = \HackersShikkhok\Theme\Modules\Platform\UserEcosystem::get_wallet_summary( $current_uid );
    $balance     = (float) ( $wallet_data['balance_bdt'] ?? 0.0 );
} elseif ( $is_logged_in && class_exists( '\HackersShikkhok\Theme\Modules\LMS\Wallet_Economy' ) ) {
    $wallet_data = \HackersShikkhok\Theme\Modules\LMS\Wallet_Economy::get_wallet( $current_uid );
    $balance     = (float) ( $wallet_data['balance_bdt'] ?? 0.0 );
} else {
    $balance = 0.0;
}

// Notifications
$noti_enabled = (bool) hs_get_setting( 'enable_notifications_bell', true );
$noti_count   = ( $is_logged_in && $noti_enabled && class_exists( '\HackersShikkhok\Theme\Modules\Community\NotificationEngine' ) )
    ? \HackersShikkhok\Theme\Modules\Community\NotificationEngine::get_unread_count( $current_uid )
    : 0;
$user_notis   = ( $is_logged_in && $noti_enabled && class_exists( '\HackersShikkhok\Theme\Modules\Community\NotificationEngine' ) )
    ? \HackersShikkhok\Theme\Modules\Community\NotificationEngine::get_user_notifications( $current_uid )
    : array();
$hs_ajax_nonce = wp_create_nonce( 'hs_ajax_nonce' );
$search_pos    = (string) hs_get_setting( 'header_search_position', 'below_header' );
$is_top_search = ( 'top_inline' === $search_pos );
$default_mode  = in_array( (string) hs_get_setting( 'default_color_mode', 'system' ), array( 'system', 'light', 'dark' ), true )
    ? (string) hs_get_setting( 'default_color_mode', 'system' )
    : 'system';
$ssr_theme     = ( 'dark' === $default_mode ) ? 'dark' : 'light';

// Top Notice Bar Config
$notice_enabled = (bool) hs_get_setting( 'top_notice_enabled', false );
$notice_badge   = trim( (string) hs_get_setting( 'top_notice_badge', 'NEW' ) );
$notice_text    = trim( (string) hs_get_setting( 'top_notice_text', '' ) );
$notice_cta     = trim( (string) hs_get_setting( 'top_notice_cta', 'Explore →' ) );
$notice_raw_url = trim( (string) hs_get_setting( 'top_notice_url', '/tools/' ) );
$notice_url     = str_starts_with( $notice_raw_url, 'http' ) ? $notice_raw_url : home_url( $notice_raw_url ?: '/tools/' );
$notice_key     = md5( $notice_badge . '|' . $notice_text . '|' . $notice_raw_url );

// Mega Menu Tool Categories & Course Counts (Cached summary avoids loading 420KB registry on every page)
$tools_summary      = function_exists( 'hs_get_tools_catalog_summary_cached' )
    ? hs_get_tools_catalog_summary_cached()
    : array( 'verified_count' => 0, 'pillar_counts' => array(), 'mega_quick_tools' => array() );
$verified_tools_cnt = (int) ( $tools_summary['verified_count'] ?? 0 );
$tool_cat_defs      = class_exists( '\HackersShikkhok\Theme\Modules\Platform\CategoryArchitecture' )
    ? \HackersShikkhok\Theme\Modules\Platform\CategoryArchitecture::get_tool_category_definitions()
    : array();
$tool_pillar_counts = is_array( $tools_summary['pillar_counts'] ?? null ) ? $tools_summary['pillar_counts'] : array();
$mega_quick_tools   = is_array( $tools_summary['mega_quick_tools'] ?? null ) ? $tools_summary['mega_quick_tools'] : array();

$courses_published = (int) ( wp_count_posts( 'hs_course' )->publish ?? 0 );
if ( $courses_published <= 0 && class_exists( '\HackersShikkhok\Theme\Modules\LMS\VerifiedCoursesSeed' ) ) {
    $courses_published = count( \HackersShikkhok\Theme\Modules\LMS\VerifiedCoursesSeed::get_courses() );
}

// Active route helpers
$req_uri      = isset( $_SERVER['REQUEST_URI'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '/';
$is_home_page = is_front_page() || is_home();
$is_dash       = str_contains( $req_uri, '/dashboard' );
$is_post_new   = ( $is_dash && str_contains( $req_uri, 'tab=create' ) ) || str_contains( $req_uri, '/new-post' );
$is_balance_pg = str_contains( $req_uri, '/balance' ) || str_contains( $req_uri, '/wallet' ) || str_contains( $req_uri, '/withdraw' ) || ( $is_dash && str_contains( $req_uri, 'tab=wallet' ) );
$is_noti_page  = str_contains( $req_uri, 'ptab=notifications' ) || ( $is_dash && str_contains( $req_uri, 'tab=notifications' ) );
$is_profile    = str_contains( $req_uri, '/profile' ) || is_author();
$is_tools_pg   = str_contains( $req_uri, '/tools' );
$is_courses    = str_contains( $req_uri, '/courses' ) || str_contains( $req_uri, '/academy' );
$is_forum_pg   = str_contains( $req_uri, '/forum' ) || str_contains( $req_uri, '/questions' );
$is_blog_pg    = is_category() || is_single() || str_contains( $req_uri, '/categories' ) || str_contains( $req_uri, '/tutorials' );
$noti_badge_txt = $noti_count > 9 ? '9+' : (string) $noti_count;

$global_search_endpoint = rest_url( 'hackersshikkhok/v1/global-search' );
$search_fallback_url    = home_url( '/?s=' );
?><!doctype html>
<html <?php language_attributes(); ?> prefix="og: https://ogp.me/ns#" data-theme="<?php echo esc_attr( $ssr_theme ); ?>" class="<?php echo esc_attr( $ssr_theme ); ?>">
<head>
    <meta charset="<?php bloginfo( 'charset' ); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=5, viewport-fit=cover">
    <script>
    (function(){
        try {
            var adminMode = '<?php echo esc_js( $default_mode ); ?>';
            var saved = localStorage.getItem('hs_theme_mode');
            var prefersDark = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;
            var mode;
            if (saved === 'light' || saved === 'dark') {
                mode = saved;
            } else if (adminMode === 'light' || adminMode === 'dark') {
                mode = adminMode;
            } else {
                mode = prefersDark ? 'dark' : 'light';
            }
            document.documentElement.setAttribute('data-theme', mode);
            document.documentElement.classList.remove('dark', 'light');
            document.documentElement.classList.add(mode);
            if (window.location.search && window.location.search.indexOf('_auth=') !== -1 && window.history && window.history.replaceState) {
                var cleanUrl = new URL(window.location.href);
                cleanUrl.searchParams.delete('_auth');
                window.history.replaceState(null, '', cleanUrl.pathname + cleanUrl.search + cleanUrl.hash);
            }
        } catch(e) {}
    })();
    </script>
    <?php if ( ! defined( 'HS_CORE_VERSION' ) ) : ?>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <?php endif; ?>
    <?php wp_head(); ?>
</head>
<body <?php body_class( 'hs-theme-body' ); ?>>
<?php wp_body_open(); ?>
<a class="skip-link screen-reader-text" href="#primary">Skip to content</a>
<?php if ( class_exists( '\HackersShikkhok\Theme\Core\DesignSystemManager' ) && \HackersShikkhok\Theme\Core\DesignSystemManager::is_preview_mode() ) : ?>
<div class="hs-preview-draft-bar" role="status">
    <span>🎨 Design System Draft Preview Active — Changes are visible only to Admins until published.</span>
    <span style="display:flex;gap:8px;">
        <a href="<?php echo esc_url( admin_url( 'admin.php?page=hs-theme-settings&tab=design' ) ); ?>">← Back to Control Center</a>
        <a href="<?php echo esc_url( add_query_arg( 'hs_preview', 'exit', home_url( '/' ) ) ); ?>">Exit Preview ✕</a>
    </span>
</div>
<?php endif; ?>

<!-- Admin-Configurable Dismissible Top Notice Bar -->
<?php if ( $notice_enabled && '' !== $notice_text ) : ?>
<div id="hs-top-notice-bar" class="hs-top-notice-bar" data-notice-key="<?php echo esc_attr( $notice_key ); ?>" role="region" aria-label="Announcement">
    <div class="hs-top-notice-inner">
        <?php if ( '' !== $notice_badge ) : ?>
            <span class="hs-notice-live-badge">
                <span class="hs-live-pulse-dot" aria-hidden="true"></span>
                <span><?php echo esc_html( $notice_badge ); ?></span>
            </span>
        <?php endif; ?>
        <span class="hs-notice-msg"><?php echo esc_html( $notice_text ); ?></span>
        <?php if ( '' !== $notice_cta ) : ?>
            <a href="<?php echo esc_url( $notice_url ); ?>" class="hs-notice-cta-link"><?php echo esc_html( $notice_cta ); ?></a>
        <?php endif; ?>
    </div>
    <button type="button" class="hs-notice-close-btn" onclick="dismissHsTopNotice()" aria-label="Dismiss announcement" title="Close">&times;</button>
</div>
<script>
(function(){
    try {
        var bar = document.getElementById('hs-top-notice-bar');
        if (bar && localStorage.getItem('hs_notice_dismissed_' + bar.getAttribute('data-notice-key')) === '1') {
            bar.style.display = 'none';
        }
    } catch(e) {}
})();
</script>
<?php endif; ?>

<!-- Master Sticky Responsive Header -->
<header class="hs-main-header <?php echo $is_top_search ? 'has-top-inline-search' : ''; ?>" role="banner">

    <!-- Tier 1: Logged-In Member Utility Strip (Dashboard | Profile | New Post) -->
    <?php if ( $is_logged_in ) : ?>
    <nav class="hs-member-top-strip" aria-label="Member Shortcuts">
        <div class="hs-member-top-strip-inner">
            <a href="<?php echo esc_url( home_url( '/dashboard/' ) ); ?>"
               class="hs-util-link hs-tap-red <?php echo ( $is_dash && ! $is_post_new && ! $is_balance_pg && ! $is_noti_page ) ? 'is-active' : ''; ?>">
                <span>Dashboard</span>
            </a>
            <a href="<?php echo esc_url( home_url( '/profile/' ) ); ?>"
               class="hs-util-link hs-tap-red <?php echo $is_profile ? 'is-active' : ''; ?>">
                <span>Profile</span>
            </a>
            <a href="<?php echo esc_url( home_url( '/new-post/' ) ); ?>"
               class="hs-util-link hs-tap-red <?php echo $is_post_new ? 'is-active' : ''; ?>">
                <span>New Post</span>
            </a>
        </div>
    </nav>
    <?php endif; ?>

    <!-- Tier 2: Brand Logo Left + Primary Nav Center (Desktop) + Hi/User or Login/Register Right -->
    <div class="header-top <?php echo $is_top_search ? 'header-top--inline-search' : ''; ?>">
        <!-- Left Cluster: Clean Brand Logo -->
        <div class="hs-brand-cluster">
            <div class="logo-text">
                <a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="hs-brand-logo-link hs-tap-red" title="HackersShikkhok Home">
                    <span class="hs-brand-mark" aria-hidden="true">
                        <svg viewBox="0 0 28 32" width="20" height="24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M14 2.5L24 6.6v8.1c0 6.7-4.3 12.2-10 14.8C8.3 26.9 4 21.4 4 14.7V6.6L14 2.5z" fill="currentColor" fill-opacity="0.16"/>
                            <path d="M10.5 12.6L7.8 15.5l2.7 2.9"/>
                            <path d="M17.5 12.6L20.2 15.5l-2.7 2.9"/>
                            <path d="M15.1 11.4l-2.2 8.2"/>
                        </svg>
                    </span>
                    <span class="hs-brand-wordmark">Hackers<span class="hs-brand-accent">Shikkhok</span></span>
                </a>
            </div>
        </div>

        <!-- Center Zone: Inline Top Search OR Clean Primary Navigation with Tools Mega Menu -->
        <?php if ( $is_top_search ) : ?>
            <div class="hs-top-search-inline hs-desktop-only">
                <?php get_template_part( 'template-parts/search-box', null, array( 'mode' => 'top_inline' ) ); ?>
            </div>
        <?php else : ?>
            <nav class="hs-primary-nav hs-desktop-only" aria-label="Primary Navigation">
                <a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="hs-nav-link is-pillar-editorial hs-tap-red <?php echo $is_home_page ? 'is-active' : ''; ?>">
                    <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M3 10.5L12 3l9 7.5"/><path d="M5 9.8V20a1 1 0 0 0 1 1h4.5v-5.5h3V21H18a1 1 0 0 0 1-1V9.8"/>
                    </svg>
                    <span>Home</span>
                </a>
                <a href="<?php echo esc_url( $is_home_page ? '#hs-content-feed-sec' : home_url( '/categories/' ) ); ?>" class="hs-nav-link is-pillar-editorial hs-tap-red <?php echo $is_blog_pg ? 'is-active' : ''; ?>">
                    <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M4 5a2 2 0 0 1 2-2h12a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V5z"/><path d="M8 8h8"/><path d="M8 12h8"/><path d="M8 16h5"/>
                    </svg>
                    <span>Articles</span>
                </a>

                <div class="hs-mega-wrap" id="hs-tools-mega-wrap">
                    <a href="<?php echo esc_url( home_url( '/tools/' ) ); ?>"
                       class="hs-nav-link is-pillar-tools hs-tap-red <?php echo $is_tools_pg ? 'is-active' : ''; ?>"
                       aria-haspopup="true"
                       aria-expanded="false"
                       id="hs-mega-trigger">
                        <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"/>
                        </svg>
                        <span>Tools</span>
                        <?php if ( $verified_tools_cnt > 0 ) : ?>
                            <span class="hs-nav-pill-count"><?php echo (int) $verified_tools_cnt; ?></span>
                        <?php endif; ?>
                        <span class="hs-mega-chevron" aria-hidden="true">▾</span>
                    </a>

                    <div class="hs-tools-mega-menu" role="region" aria-label="Tools Categories">
                        <div class="hs-mega-head">
                            <div>
                                <div class="hs-mega-title">Browser Developer &amp; Security Tools</div>
                                <div class="hs-mega-sub"><?php echo (int) $verified_tools_cnt; ?> client-side utilities</div>
                            </div>
                            <a href="<?php echo esc_url( home_url( '/tools/' ) ); ?>" class="hs-mega-viewall">
                                View All &rarr;
                            </a>
                        </div>

                        <div class="hs-mega-grid">
                            <?php foreach ( $tool_cat_defs as $t_slug => $t_cfg ) :
                                $t_cnt = (int) ( $tool_pillar_counts[ $t_slug ] ?? 0 );
                            ?>
                                <a href="<?php echo esc_url( home_url( '/tools/category/' . rawurlencode( (string) $t_slug ) . '/' ) ); ?>" class="hs-mega-cat-item">
                                    <div class="hs-mega-item-left">
                                        <span class="hs-mega-item-ico" aria-hidden="true"><?php echo esc_html( (string) ( $t_cfg['icon'] ?? '⚡' ) ); ?></span>
                                        <div class="hs-mega-item-title"><?php echo esc_html( (string) $t_cfg['name'] ); ?></div>
                                    </div>
                                    <span class="hs-nav-pill-count"><?php echo (int) $t_cnt; ?></span>
                                </a>
                            <?php endforeach; ?>
                        </div>

                        <?php if ( ! empty( $mega_quick_tools ) ) : ?>
                        <div class="hs-mega-footer">
                            <span class="hs-mega-footer-lbl">Quick Hubs:</span>
                            <div class="hs-mega-hub-links">
                                <a href="<?php echo esc_url( home_url( '/tools/trending/' ) ); ?>" class="hs-mega-hub-chip">🔥 Trending</a>
                                <a href="<?php echo esc_url( home_url( '/tools/popular/' ) ); ?>" class="hs-mega-hub-chip">★ Popular</a>
                                <a href="<?php echo esc_url( home_url( '/tools/latest/' ) ); ?>" class="hs-mega-hub-chip">✨ Latest</a>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>

                <a href="<?php echo esc_url( home_url( '/courses/' ) ); ?>" class="hs-nav-link is-pillar-academy hs-tap-red <?php echo $is_courses ? 'is-active' : ''; ?>">
                    <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M22 10L12 5 2 10l10 5 10-5z"/><path d="M6 12.5v5.2c0 1.7 2.7 3.3 6 3.3s6-1.6 6-3.3v-5.2"/><path d="M22 10v6"/>
                    </svg>
                    <span>Courses</span>
                    <?php if ( $courses_published > 0 ) : ?>
                        <span class="hs-nav-pill-count"><?php echo (int) $courses_published; ?></span>
                    <?php endif; ?>
                </a>

                <a href="<?php echo esc_url( home_url( '/forum/' ) ); ?>" class="hs-nav-link is-pillar-community hs-tap-red <?php echo $is_forum_pg ? 'is-active' : ''; ?>">
                    <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"/>
                    </svg>
                    <span>Q&amp;A</span>
                </a>

                <?php if ( $is_logged_in ) : ?>
                <a href="<?php echo esc_url( home_url( '/profile/' ) ); ?>" class="hs-nav-link is-pillar-profile hs-tap-red <?php echo $is_profile ? 'is-active' : ''; ?>">
                    <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="12" cy="8" r="4"/><path d="M4.5 20a7.5 7.5 0 0 1 15 0"/>
                    </svg>
                    <span>Profile</span>
                </a>
                <?php else : ?>
                <button type="button" class="hs-nav-link hs-nav-link--btn is-pillar-profile hs-tap-red" onclick="openHsAuthModal('login')">
                    <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="12" cy="8" r="4"/><path d="M4.5 20a7.5 7.5 0 0 1 15 0"/>
                    </svg>
                    <span>Profile</span>
                </button>
                <?php endif; ?>
            </nav>
        <?php endif; ?>

        <!-- Right Zone: Auth (Login + Registration) or Hi, {User}, Theme Toggle, Pro Menu -->
        <div class="hs-header-right-actions">
            <!-- Global Create Action Trigger (Desktop) -->
            <div class="hs-create-btn-wrap hs-desktop-only" id="hs-create-wrap">
                <button type="button" id="header-create-toggle" class="hs-create-header-btn hs-tap-red" onclick="toggleHeaderCreate(event)" aria-label="Create new content" aria-expanded="false">
                    <span>+</span> <span>Write</span>
                </button>
                <div id="hs-create-dropdown" class="hs-create-dropdown" role="menu">
                    <a class="hs-create-drop-item hs-tap-red" role="menuitem" href="<?php echo esc_url( home_url( '/new-post/' ) ); ?>">
                        <span>✍️</span>
                        <div>Write a Post<small>Publish tutorial or article</small></div>
                    </a>
                    <a class="hs-create-drop-item hs-tap-red" role="menuitem" href="<?php echo esc_url( home_url( '/forum/?action=ask' ) ); ?>">
                        <span>❓</span>
                        <div>Ask a Question<small>Get peer solutions</small></div>
                    </a>
                    <a class="hs-create-drop-item hs-tap-red" role="menuitem" href="<?php echo esc_url( home_url( '/tools/?action=submit' ) ); ?>">
                        <span>⚡</span>
                        <div>Submit a Tool<small>Propose a browser utility</small></div>
                    </a>
                </div>
            </div>

            <button type="button" class="hs-theme-toggle-btn hs-desktop-only hs-tap-red" onclick="toggleHsColorTheme()" title="Switch Light / Dark Mode" aria-label="Toggle color theme">
                <span id="hs-desktop-theme-icon" aria-hidden="true">🌙</span>
            </button>

            <?php if ( $is_logged_in ) : ?>
                <a href="<?php echo esc_url( home_url( '/profile/' ) ); ?>"
                   class="hs-user-hi-chip hs-tap-red <?php echo $is_profile ? 'is-active' : ''; ?>"
                   title="My Profile (<?php echo esc_attr( $u_name ); ?>)">
                    <span class="hs-hi-prefix">Hi,</span>
                    <strong class="hs-hi-username"><?php echo esc_html( $u_name ); ?></strong>
                </a>

                <div class="tool-icon-wrapper" id="hs-tools-wrapper">
                    <button type="button" id="header-tools-toggle" class="tool-icon-btn hs-three-dot-btn hs-tap-red" onclick="toggleHeaderTools(event)" title="Account &amp; Menu" aria-label="Account Menu" aria-expanded="false">
                        <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" aria-hidden="true">
                            <line x1="4" y1="6.5" x2="20" y2="6.5"/>
                            <circle cx="5.2" cy="12" r="1.4" fill="#DC2626" stroke="none"/>
                            <line x1="9" y1="12" x2="20" y2="12"/>
                            <line x1="4" y1="17.5" x2="16.5" y2="17.5"/>
                        </svg>
                    </button>
                    <div id="header-tools-dropdown" class="cyber-dropdown-menu" role="menu">
                        <div class="hs-dropdown-user-card" role="presentation">
                            <div class="hs-dropdown-user-name">Hi, <?php echo esc_html( $u_name ); ?></div>
                            <div class="hs-dropdown-user-bal">Balance: ৳ <?php echo esc_html( number_format( $balance, 2 ) ); ?></div>
                        </div>
                        <a class="dropdown-item hs-tap-red" role="menuitem" href="<?php echo esc_url( home_url( '/profile/' ) ); ?>">👤 Profile</a>
                        <a class="dropdown-item hs-tap-red" role="menuitem" href="<?php echo esc_url( home_url( '/dashboard/' ) ); ?>">📊 Dashboard</a>
                        <a class="dropdown-item hs-tap-red" role="menuitem" href="<?php echo esc_url( home_url( '/new-post/' ) ); ?>">✍️ New Post</a>
                        <a class="dropdown-item hs-tap-red" role="menuitem" href="<?php echo esc_url( home_url( '/balance/' ) ); ?>">৳ Balance &amp; Points</a>
                        <a class="dropdown-item hs-tap-red" role="menuitem" href="<?php echo esc_url( home_url( '/courses/' ) ); ?>">🎓 Courses</a>
                        <a class="dropdown-item hs-tap-red" role="menuitem" href="<?php echo esc_url( home_url( '/tools/' ) ); ?>">⚡ Browser Tools</a>
                        <a class="dropdown-item hs-tap-red" role="menuitem" href="<?php echo esc_url( home_url( '/forum/' ) ); ?>">💬 Q&amp;A Forum</a>
                        <?php if ( current_user_can( 'manage_options' ) ) : ?>
                            <a class="dropdown-item hs-tap-red" role="menuitem" href="<?php echo esc_url( admin_url( 'admin.php?page=hs-theme-settings' ) ); ?>">🛠️ Theme Settings</a>
                        <?php endif; ?>
                        <div class="hs-dropdown-divider" role="separator"></div>
                        <button type="button" id="hs-theme-toggle-btn" class="dropdown-item dropdown-item--btn hs-tap-red" role="menuitem" onclick="toggleHsColorTheme()">
                            <span id="hs-theme-toggle-icon" aria-hidden="true">🌙</span>
                            <span id="hs-theme-toggle-label">Switch Theme</span>
                        </button>
                        <a class="dropdown-item logout hs-tap-red" role="menuitem" href="<?php echo esc_url( wp_logout_url( home_url( '/' ) ) ); ?>">🚪 Log Out</a>
                    </div>
                </div>

            <?php else : ?>
                <!-- Desktop Auth Buttons -->
                <div class="hs-auth-actions-row hs-desktop-only">
                    <button type="button" class="hs-btn-auth hs-btn-login hs-tap-red" onclick="openHsAuthModal('login')">
                        Login
                    </button>
                    <button type="button" class="hs-btn-auth hs-btn-register hs-tap-red" onclick="openHsAuthModal('register')">
                        Register
                    </button>
                </div>

                <!-- Mobile Single Account Icon with Login/Register Dropdown -->
                <div class="hs-mobile-auth-wrap" id="hs-auth-dropdown-wrap">
                    <button type="button"
                            id="header-auth-toggle"
                            class="tool-icon-btn hs-auth-icon-btn hs-tap-red"
                            onclick="toggleHeaderAuthMenu(event)"
                            title="Account: Login or Register"
                            aria-label="Login or Register"
                            aria-haspopup="true"
                            aria-expanded="false">
                        <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="12" cy="12" r="9.5" stroke-opacity="0.26"/>
                            <circle cx="12" cy="9" r="3.2" fill="currentColor" fill-opacity="0.18"/>
                            <path d="M6.4 18.4a6.4 6.4 0 0 1 11.2 0" fill="currentColor" fill-opacity="0.14"/>
                        </svg>
                    </button>
                    <div id="header-auth-dropdown" class="cyber-dropdown-menu hs-auth-mini-dropdown" role="menu">
                        <button type="button" class="dropdown-item dropdown-item--btn hs-auth-drop-login hs-tap-red" role="menuitem" onclick="openHsAuthModal('login')">
                            <span aria-hidden="true">🔑</span>
                            <span>Login</span>
                        </button>
                        <button type="button" class="dropdown-item dropdown-item--btn hs-auth-drop-register hs-tap-red" role="menuitem" onclick="openHsAuthModal('register')">
                            <span aria-hidden="true">📝</span>
                            <span>Register</span>
                        </button>
                    </div>
                </div>

                <div class="tool-icon-wrapper" id="hs-tools-wrapper">
                    <button type="button" id="header-tools-toggle" class="tool-icon-btn hs-three-dot-btn hs-tap-red" onclick="toggleHeaderTools(event)" title="Navigation Menu" aria-label="Menu" aria-expanded="false">
                        <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" aria-hidden="true">
                            <line x1="4" y1="6.5" x2="20" y2="6.5"/>
                            <circle cx="5.2" cy="12" r="1.4" fill="#DC2626" stroke="none"/>
                            <line x1="9" y1="12" x2="20" y2="12"/>
                            <line x1="4" y1="17.5" x2="16.5" y2="17.5"/>
                        </svg>
                    </button>
                    <div id="header-tools-dropdown" class="cyber-dropdown-menu" role="menu">
                        <a class="dropdown-item hs-tap-red" role="menuitem" href="<?php echo esc_url( home_url( '/' ) ); ?>">🏠 Home</a>
                        <a class="dropdown-item hs-tap-red" role="menuitem" href="<?php echo esc_url( home_url( '/categories/' ) ); ?>">📰 Articles &amp; Topics</a>
                        <a class="dropdown-item hs-tap-red" role="menuitem" href="<?php echo esc_url( home_url( '/tools/' ) ); ?>">⚡ All Browser Tools</a>
                        <a class="dropdown-item hs-tap-red" role="menuitem" href="<?php echo esc_url( home_url( '/courses/' ) ); ?>">🎓 Academy Courses</a>
                        <a class="dropdown-item hs-tap-red" role="menuitem" href="<?php echo esc_url( home_url( '/forum/' ) ); ?>">💬 Q&amp;A Forum</a>
                        <a class="dropdown-item hs-tap-red" role="menuitem" href="<?php echo esc_url( home_url( '/verify-certificate/' ) ); ?>">🏅 Verify Certificate</a>
                        <a class="dropdown-item hs-tap-red" role="menuitem" href="<?php echo esc_url( home_url( '/editorial-guidelines/' ) ); ?>">🛡️ Editorial Standards</a>
                        <div class="hs-dropdown-divider" role="separator"></div>
                        <button type="button" id="hs-theme-toggle-btn" class="dropdown-item dropdown-item--btn hs-tap-red" role="menuitem" onclick="toggleHsColorTheme()">
                            <span id="hs-theme-toggle-icon" aria-hidden="true">🌙</span>
                            <span id="hs-theme-toggle-label">Switch Theme</span>
                        </button>
                        <button type="button" class="dropdown-item dropdown-item--btn hs-tap-red" role="menuitem" onclick="openHsAuthModal('login')">🔑 Login</button>
                        <button type="button" class="dropdown-item dropdown-item--btn hs-tap-red" role="menuitem" onclick="openHsAuthModal('register')">📝 Register</button>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Mobile Slide-Down Search when Admin selects 'top_inline' -->
    <?php if ( $is_top_search ) : ?>
        <div id="hs-mobile-inline-search-drawer" class="hs-mobile-inline-search-drawer hs-mobile-only" style="display:none;">
            <?php get_template_part( 'template-parts/search-box', null, array( 'mode' => 'below_header' ) ); ?>
        </div>
    <?php endif; ?>

    <!-- Tier 3: Sub-Navigation Action Bar (Left: Home + Notification [count][bell right] + Full-Width Search | Right: ৳ Balance) -->
    <nav class="hs-action-subbar" aria-label="Quick Action Navigation">
        <div class="hs-action-subbar-inner">
            <div class="hs-subbar-left">
                <a href="<?php echo esc_url( home_url( '/' ) ); ?>"
                   class="hs-subbar-item hs-tap-red <?php echo $is_home_page ? 'is-active' : ''; ?>">
                    <span>Home</span>
                </a>

                <?php if ( $is_logged_in ) : ?>
                <div class="hs-subbar-noti-anchor" id="hs-noti-wrapper">
                    <button type="button"
                            id="header-noti-toggle"
                            class="hs-subbar-item hs-subbar-noti-btn hs-tap-red <?php echo $is_noti_page ? 'is-active' : ''; ?>"
                            onclick="toggleHeaderNotis(event)"
                            aria-label="Notifications"
                            aria-expanded="false">
                        <span>Notification</span>
                        <span class="hs-noti-bell-unit" aria-hidden="true">
                            <span class="hs-noti-bell-red">
                                <svg viewBox="0 0 24 24" width="15" height="15" fill="currentColor">
                                    <path d="M12 22a2.2 2.2 0 0 0 2.2-2h-4.4A2.2 2.2 0 0 0 12 22zm6.4-6V11a6.4 6.4 0 0 0-4.9-6.2V4a1.5 1.5 0 1 0-3 0v.8A6.4 6.4 0 0 0 5.6 11v5L4 17.6V19h16v-1.4L18.4 16z"/>
                                </svg>
                            </span>
                            <span class="hs-noti-corner-badge<?php echo $noti_count > 0 ? '' : ' is-zero'; ?>" id="hs-nav-noti-badge"><?php echo $noti_count > 0 ? esc_html( $noti_badge_txt ) : '0'; ?></span>
                        </span>
                    </button>

                    <div id="header-noti-dropdown" class="cyber-noti-dropdown hs-fb-noti-dropdown" role="region" aria-label="Notifications">
                        <div class="noti-drop-header">
                            <div class="hs-fb-noti-head-title">
                                <h2>Notifications</h2>
                                <span class="hs-fb-noti-pill" id="hs-noti-count-txt"><?php echo (int) $noti_count; ?> new</span>
                            </div>
                            <div class="hs-fb-noti-head-actions">
                                <button type="button" id="hs-noti-sound-toggle" class="hs-noti-sound-btn" onclick="toggleHsNotiSound(event)" title="Toggle Notification Sound" aria-label="Toggle Notification Sound">🔊</button>
                                <button type="button" class="noti-mark-read-btn" onclick="markAllNotisRead(event)">Mark all read</button>
                            </div>
                        </div>

                        <div class="hs-fb-noti-filter-bar" role="tablist" aria-label="Filter notifications">
                            <button type="button" class="hs-fb-noti-tab is-active" role="tab" aria-selected="true" data-noti-filter="all" onclick="filterHeaderNotis('all', this)">All</button>
                            <button type="button" class="hs-fb-noti-tab" role="tab" aria-selected="false" data-noti-filter="unread" onclick="filterHeaderNotis('unread', this)">Unread</button>
                        </div>

                        <div class="noti-items-list" id="hs-noti-items-list">
                            <?php if ( ! empty( $user_notis ) ) : ?>
                                <?php foreach ( array_slice( $user_notis, 0, 10 ) as $n ) :
                                    $is_unread = empty( $n['read'] );
                                    $n_text    = $n['message'] ?? ( $n['body'] ?? '' );
                                    $n_time    = $n['time_ago'] ?? ( $n['timestamp'] ?? 'Recently' );
                                    $n_type    = $n['type'] ?? 'system';
                                ?>
                                <a href="<?php echo esc_url( $n['url'] ?? home_url( '/profile/?ptab=notifications' ) ); ?>"
                                   class="noti-item-row hs-tap-red <?php echo $is_unread ? 'unread' : ''; ?>"
                                   data-unread="<?php echo $is_unread ? '1' : '0'; ?>">
                                    <span class="noti-item-avatar noti-type--<?php echo esc_attr( sanitize_key( (string) $n_type ) ); ?>">
                                        <?php echo esc_html( $n['icon'] ?? '🔔' ); ?>
                                    </span>
                                    <div class="noti-item-content">
                                        <div class="noti-item-title"><?php echo esc_html( $n['title'] ?? 'Notification' ); ?></div>
                                        <?php if ( '' !== trim( (string) $n_text ) ) : ?>
                                            <div class="noti-item-desc"><?php echo esc_html( $n_text ); ?></div>
                                        <?php endif; ?>
                                        <div class="noti-item-time"><?php echo esc_html( $n_time ); ?></div>
                                    </div>
                                    <?php if ( $is_unread ) : ?>
                                        <span class="noti-unread-dot" aria-label="Unread"></span>
                                    <?php endif; ?>
                                </a>
                                <?php endforeach; ?>
                            <?php else : ?>
                                <div class="hs-noti-empty">You're all caught up!</div>
                            <?php endif; ?>
                        </div>
                        <div class="noti-drop-footer">
                            <a href="<?php echo esc_url( home_url( '/profile/?ptab=notifications' ) ); ?>">See all notifications ➔</a>
                        </div>
                    </div>
                </div>
                <?php else : ?>
                <button type="button"
                        class="hs-subbar-item hs-subbar-noti-btn hs-tap-red"
                        onclick="openHsAuthModal('login')"
                        aria-label="Sign in to view notifications">
                    <span>Notification</span>
                    <span class="hs-noti-bell-unit" aria-hidden="true">
                        <span class="hs-noti-bell-red">
                            <svg viewBox="0 0 24 24" width="15" height="15" fill="currentColor">
                                <path d="M12 22a2.2 2.2 0 0 0 2.2-2h-4.4A2.2 2.2 0 0 0 12 22zm6.4-6V11a6.4 6.4 0 0 0-4.9-6.2V4a1.5 1.5 0 1 0-3 0v.8A6.4 6.4 0 0 0 5.6 11v5L4 17.6V19h16v-1.4L18.4 16z"/>
                            </svg>
                        </span>
                    </span>
                </button>
                <?php endif; ?>
                <a href="<?php echo esc_url( $is_home_page ? '#hs-popular-posts-sec' : home_url( '/categories/' ) ); ?>"
                   class="hs-subbar-item hs-desktop-only hs-tap-red">
                    <span aria-hidden="true">🔥</span>
                    <span>Popular</span>
                </a>
                <a href="<?php echo esc_url( home_url( '/tutorials/' ) ); ?>"
                   class="hs-subbar-item hs-desktop-only hs-tap-red">
                    <span aria-hidden="true">📚</span>
                    <span>Tutorials</span>
                </a>
                <a href="<?php echo esc_url( home_url( '/members/' ) ); ?>"
                   class="hs-subbar-item hs-desktop-only hs-subbar-hide-md hs-tap-red">
                    <span aria-hidden="true">🏆</span>
                    <span>Leaderboard</span>
                </a>
            </div>

            <div class="hs-subbar-search-flex">
                <button type="button" class="hs-subbar-search-bar hs-tap-red" onclick="openHsCmdKModal()" title="Search (Ctrl+K)" aria-label="Search site content">
                    <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" style="flex-shrink:0;opacity:0.85;">
                        <circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/>
                    </svg>
                    <span class="hs-subbar-search-placeholder">Search<span class="hs-desktop-only"> tools, courses, articles...</span></span>
                    <kbd class="hs-subbar-kbd hs-desktop-only">Ctrl+K</kbd>
                </button>
            </div>

            <div class="hs-subbar-right">
                <a href="https://youtube.com/@HackersShikkhok"
                   target="_blank"
                   rel="noopener noreferrer"
                   class="hs-subbar-item hs-subbar-yt-link hs-desktop-only hs-tap-red"
                   title="HackersShikkhok Official YouTube Channel">
                    <span class="hs-subbar-yt-pill" aria-hidden="true">▶</span>
                    <span>YouTube</span>
                </a>
                <?php if ( $is_logged_in ) : ?>
                <a href="<?php echo esc_url( home_url( '/balance/' ) ); ?>"
                   class="hs-subbar-balance-btn hs-tap-red <?php echo $is_balance_pg ? 'is-active' : ''; ?>"
                   title="View Balance &amp; Points Breakdown">
                    <span class="hs-taka-circle" aria-hidden="true">৳</span>
                    <span class="hs-balance-amount-txt hs-tabular">BDT <?php echo esc_html( number_format( $balance, 2 ) ); ?></span>
                </a>
                <?php else : ?>
                <a href="<?php echo esc_url( home_url( '/verify-certificate/' ) ); ?>"
                   class="hs-subbar-item hs-tap-red"
                   title="Verify HackersShikkhok Academy Certificate">
                    <span aria-hidden="true">🏅</span>
                    <span>Verify Cert</span>
                </a>
                <?php endif; ?>
            </div>
        </div>
    </nav>
</header>

<?php if ( ! $is_top_search && ! $is_home_page ) : ?>
<div class="hs-header-search-shell">
    <?php get_template_part( 'template-parts/search-box', null, array( 'mode' => 'below_header' ) ); ?>
</div>
<?php endif; ?>

<!-- Scoped Ctrl+K Global Command Search Modal -->
<div id="hs-cmdk-backdrop" class="hs-cmdk-backdrop" role="dialog" aria-modal="true" aria-labelledby="hs-cmdk-input">
    <div class="hs-cmdk-dialog">
        <div class="hs-cmdk-top">
            <span style="font-size:16px;" aria-hidden="true">🔍</span>
            <input type="search" id="hs-cmdk-input" class="hs-cmdk-input" placeholder="Search articles, tools, courses, or Q&amp;A..." autocomplete="off" />
            <button type="button" onclick="closeHsCmdKModal()" style="background:transparent;border:1px solid var(--hs-border-line);color:var(--hs-text-muted);border-radius:7px;padding:4px 8px;font-size:11px;font-family:var(--font-mono);cursor:pointer;">ESC</button>
        </div>
        <div class="hs-cmdk-scopes" role="tablist" aria-label="Search Scope">
            <button type="button" class="hs-cmdk-scope-btn is-active" role="tab" aria-selected="true" data-cmdk-scope="all" onclick="setHsCmdKScope('all', this)">All</button>
            <button type="button" class="hs-cmdk-scope-btn" role="tab" aria-selected="false" data-cmdk-scope="tools" onclick="setHsCmdKScope('tools', this)">Tools</button>
            <button type="button" class="hs-cmdk-scope-btn" role="tab" aria-selected="false" data-cmdk-scope="courses" onclick="setHsCmdKScope('courses', this)">Courses</button>
            <button type="button" class="hs-cmdk-scope-btn" role="tab" aria-selected="false" data-cmdk-scope="articles" onclick="setHsCmdKScope('articles', this)">Articles</button>
            <button type="button" class="hs-cmdk-scope-btn" role="tab" aria-selected="false" data-cmdk-scope="qa" onclick="setHsCmdKScope('qa', this)">Q&amp;A</button>
        </div>
        <div id="hs-cmdk-results" class="hs-cmdk-results">
            <div style="padding:18px; text-align:center; color:var(--hs-text-muted); font-size:13px;">Type any keyword to search instantly...</div>
        </div>
    </div>
</div>

<!-- In-Page Auth Modal -->
<div id="hs-auth-modal-backdrop" class="hs-auth-modal-backdrop" style="display: none;" role="dialog" aria-modal="true" aria-labelledby="hs-auth-modal-title">
    <div class="hs-auth-modal-dialog">
        <div class="hs-auth-modal-header">
            <div class="hs-auth-modal-brand" id="hs-auth-modal-title">
                <span class="hs-auth-shield" aria-hidden="true">🛡️</span>
                <span>HackersShikkhok Access</span>
            </div>
            <button type="button" class="hs-auth-modal-close" onclick="closeHsAuthModal()" aria-label="Close modal">✕</button>
        </div>

        <div class="hs-auth-tabs">
            <button type="button" class="hs-auth-tab-btn active" id="hs-auth-tab-login" onclick="switchHsAuthTab('login')">Login</button>
            <button type="button" class="hs-auth-tab-btn" id="hs-auth-tab-register" onclick="switchHsAuthTab('register')">Register</button>
        </div>

        <?php
        $auth_return_url = ( is_front_page() || is_home() )
            ? home_url( '/' )
            : home_url( $req_uri );
        ?>
        <div id="hs-auth-status-msg" class="hs-auth-status-msg" role="alert" style="display:none;margin-bottom:12px;padding:10px 12px;border-radius:9px;font-size:12.5px;font-weight:700;line-height:1.45;"></div>

        <div class="hs-auth-pane active" id="hs-auth-pane-login">
            <form id="hs-modal-login-form" method="post" action="<?php echo esc_url( wp_login_url() ); ?>">
                <input type="hidden" name="redirect_to" id="hs-auth-redirect-to" value="<?php echo esc_url( $auth_return_url ); ?>" />
                <div class="hs-auth-field">
                    <label for="hs-login-user">Username or Email:</label>
                    <input type="text" id="hs-login-user" name="log" required autocomplete="username" />
                </div>
                <div class="hs-auth-field">
                    <label for="hs-login-pass">Password:</label>
                    <input type="password" id="hs-login-pass" name="pwd" required autocomplete="current-password" />
                </div>
                <div class="hs-auth-meta-row">
                    <label class="hs-auth-remember"><input type="checkbox" id="hs-login-remember" name="rememberme" value="forever" checked /> Remember me</label>
                    <a href="<?php echo esc_url( wp_lostpassword_url() ); ?>" class="hs-auth-forgot">Forgot password?</a>
                </div>
                <button type="submit" id="hs-login-submit-btn" class="hs-auth-submit hs-auth-submit--cyan hs-tap-red">
                    Sign In &rarr;
                </button>
            </form>
        </div>

        <div class="hs-auth-pane" id="hs-auth-pane-register">
            <form id="hs-modal-register-form" method="post" action="<?php echo esc_url( wp_registration_url() ); ?>">
                <input type="hidden" name="redirect_to" id="hs-auth-reg-redirect-to" value="<?php echo esc_url( $auth_return_url ); ?>" />
                <div class="hs-auth-field">
                    <label for="hs-reg-user">Username:</label>
                    <input type="text" id="hs-reg-user" name="user_login" required autocomplete="username" />
                </div>
                <div class="hs-auth-field">
                    <label for="hs-reg-email">Valid Email Address:</label>
                    <input type="email" id="hs-reg-email" name="user_email" required autocomplete="email" />
                </div>
                <div class="hs-auth-field">
                    <label for="hs-reg-pass">Password (min 6 characters):</label>
                    <input type="password" id="hs-reg-pass" name="user_pass" required minlength="6" autocomplete="new-password" />
                </div>
                <p class="hs-auth-bonus-note">
                    Create a free account to track course progress, save tools, and participate in Q&amp;A discussions.
                </p>
                <button type="submit" id="hs-reg-submit-btn" class="hs-auth-submit hs-auth-submit--magenta hs-tap-red">
                    Create Account &rarr;
                </button>
            </form>
        </div>
    </div>
</div>

<script>
// Sync theme toggle icon & respond automatically to Device Light/Dark changes when unset
(function() {
    function syncThemeIcon() {
        var mode = document.documentElement.getAttribute('data-theme') || 'light';
        var ico = (mode === 'dark') ? '☀️' : '🌙';
        var iconEl = document.getElementById('hs-theme-toggle-icon');
        var desktopIconEl = document.getElementById('hs-desktop-theme-icon');
        var labelEl = document.getElementById('hs-theme-toggle-label');
        if (iconEl) iconEl.textContent = ico;
        if (desktopIconEl) desktopIconEl.textContent = ico;
        if (labelEl) labelEl.textContent = (mode === 'dark') ? 'Light Mode' : 'Dark Mode';
    }
    function applyTheme(mode) {
        document.documentElement.setAttribute('data-theme', mode);
        document.documentElement.classList.remove('dark', 'light');
        document.documentElement.classList.add(mode);
        syncThemeIcon();
    }
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', syncThemeIcon);
    } else {
        syncThemeIcon();
    }
    if (window.matchMedia) {
        try {
            var mq = window.matchMedia('(prefers-color-scheme: dark)');
            mq.addEventListener('change', function(ev) {
                var saved = localStorage.getItem('hs_theme_mode');
                if (saved !== 'light' && saved !== 'dark' && '<?php echo esc_js( $default_mode ); ?>' === 'system') {
                    applyTheme(ev.matches ? 'dark' : 'light');
                }
            });
        } catch(e) {}
    }
    window.toggleHsColorTheme = function() {
        var cur = document.documentElement.getAttribute('data-theme') || 'light';
        var next = (cur === 'dark') ? 'light' : 'dark';
        applyTheme(next);
        try { localStorage.setItem('hs_theme_mode', next); } catch(e) {}
    };
})();

function dismissHsTopNotice() {
    var bar = document.getElementById('hs-top-notice-bar');
    if (!bar) return;
    bar.style.display = 'none';
    try {
        localStorage.setItem('hs_notice_dismissed_' + bar.getAttribute('data-notice-key'), '1');
    } catch(e) {}
}

(function() {
    var sel = '.hs-tap-red, .hs-util-link, .hs-subbar-item, .hs-subbar-balance-btn, .hs-user-hi-chip, .nav-link, .m-nav-item, .hs-home-logo-btn, .tool-icon-btn';
    var clearTimer = null;
    function activateTap(e) {
        var target = e.target && e.target.closest ? e.target.closest(sel) : null;
        if (!target) return;
        target.classList.add('is-tapping');
    }
    function scheduleClear() {
        if (clearTimer) clearTimeout(clearTimer);
        clearTimer = setTimeout(function() {
            document.querySelectorAll('.is-tapping').forEach(function(el) {
                if (el.getAttribute('data-hs-navigating') !== '1') {
                    el.classList.remove('is-tapping');
                }
            });
        }, 280);
    }
    function clearAllTaps() {
        document.querySelectorAll('.is-tapping').forEach(function(el) {
            el.removeAttribute('data-hs-navigating');
            el.classList.remove('is-tapping');
        });
    }
    document.addEventListener('pointerdown', activateTap, { passive: true });
    document.addEventListener('touchstart', activateTap, { passive: true });
    document.addEventListener('pointerup', scheduleClear, { passive: true });
    document.addEventListener('touchend', scheduleClear, { passive: true });
    document.addEventListener('pointercancel', clearAllTaps, { passive: true });
    document.addEventListener('click', function(e) {
        var anchor = e.target && e.target.closest ? e.target.closest('a.hs-tap-red, a.hs-util-link, a.hs-subbar-item, a.hs-subbar-balance-btn, a.hs-user-hi-chip, a.hs-bal-tx-item') : null;
        if (!anchor) return;
        var href = anchor.getAttribute('href') || '';
        var targetAttr = anchor.getAttribute('target');
        if (!href || href.charAt(0) === '#' || href.indexOf('javascript:') === 0 || targetAttr === '_blank' || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey || e.button !== 0) {
            return;
        }
        e.preventDefault();
        anchor.setAttribute('data-hs-navigating', '1');
        anchor.classList.add('is-tapping');
        setTimeout(function() {
            window.location.href = anchor.href;
        }, 90);
    });
    window.addEventListener('pageshow', clearAllTaps);
})();

function toggleMobileTopSearch(e) {
    if (e) { e.preventDefault(); e.stopPropagation(); }
    var drawer = document.getElementById('hs-mobile-inline-search-drawer');
    if (drawer) {
        var show = drawer.style.display === 'none' || drawer.style.display === '';
        drawer.style.display = show ? 'block' : 'none';
        if (show) {
            var inp = drawer.querySelector('input[type="search"]');
            if (inp) inp.focus();
        }
    }
}

function toggleHeaderAuthMenu(e) {
    if (e) { e.preventDefault(); e.stopPropagation(); }
    var authDd = document.getElementById('header-auth-dropdown');
    var authBtn = document.getElementById('header-auth-toggle');
    var toolsDd = document.getElementById('header-tools-dropdown');
    var notiDd = document.getElementById('header-noti-dropdown');
    var createDd = document.getElementById('hs-create-dropdown');
    if (toolsDd) toolsDd.style.display = 'none';
    if (notiDd) notiDd.style.display = 'none';
    if (createDd) createDd.classList.remove('is-open');
    if (authDd) {
        var open = authDd.style.display === 'block';
        authDd.style.display = open ? 'none' : 'block';
        if (authBtn) authBtn.setAttribute('aria-expanded', open ? 'false' : 'true');
    }
}

function toggleHeaderCreate(e) {
    if (e) { e.preventDefault(); e.stopPropagation(); }
    var createDd = document.getElementById('hs-create-dropdown');
    var createBtn = document.getElementById('header-create-toggle');
    var toolsDd = document.getElementById('header-tools-dropdown');
    var notiDd = document.getElementById('header-noti-dropdown');
    var authDd = document.getElementById('header-auth-dropdown');
    if (toolsDd) toolsDd.style.display = 'none';
    if (notiDd) notiDd.style.display = 'none';
    if (authDd) authDd.style.display = 'none';
    if (createDd) {
        var opened = createDd.classList.toggle('is-open');
        if (createBtn) createBtn.setAttribute('aria-expanded', opened ? 'true' : 'false');
    }
}

function toggleHeaderTools(e) {
    if (e) { e.preventDefault(); e.stopPropagation(); }
    var dd = document.getElementById('header-tools-dropdown');
    var notiDd = document.getElementById('header-noti-dropdown');
    var createDd = document.getElementById('hs-create-dropdown');
    var authDd = document.getElementById('header-auth-dropdown');
    var toggleBtn = document.getElementById('header-tools-toggle');
    var authBtn = document.getElementById('header-auth-toggle');
    if (notiDd) notiDd.style.display = 'none';
    if (authDd) authDd.style.display = 'none';
    if (authBtn) authBtn.setAttribute('aria-expanded', 'false');
    if (createDd) createDd.classList.remove('is-open');
    if (dd) {
        var open = dd.style.display === 'block';
        dd.style.display = open ? 'none' : 'block';
        if (toggleBtn) toggleBtn.setAttribute('aria-expanded', open ? 'false' : 'true');
    }
}

function toggleHeaderNotis(e) {
    if (e) { e.preventDefault(); e.stopPropagation(); }
    var notiDd = document.getElementById('header-noti-dropdown');
    var toolsDd = document.getElementById('header-tools-dropdown');
    var createDd = document.getElementById('hs-create-dropdown');
    var authDd = document.getElementById('header-auth-dropdown');
    var toggleBtn = document.getElementById('header-noti-toggle');
    if (toolsDd) toolsDd.style.display = 'none';
    if (authDd) authDd.style.display = 'none';
    if (createDd) createDd.classList.remove('is-open');
    if (notiDd) {
        var open = notiDd.style.display === 'block';
        notiDd.style.display = open ? 'none' : 'block';
        if (toggleBtn) toggleBtn.setAttribute('aria-expanded', open ? 'false' : 'true');
    }
}

function filterHeaderNotis(mode, btn) {
    document.querySelectorAll('.hs-fb-noti-tab').forEach(function(t) {
        var active = (t === btn);
        t.classList.toggle('is-active', active);
        t.setAttribute('aria-selected', active ? 'true' : 'false');
    });
    var list = document.getElementById('hs-noti-items-list');
    if (!list) return;
    var rows = list.querySelectorAll('.noti-item-row');
    var visibleCount = 0;
    rows.forEach(function(row) {
        var isUnread = row.getAttribute('data-unread') === '1' || row.classList.contains('unread');
        var show = (mode === 'all') || isUnread;
        row.style.display = show ? 'flex' : 'none';
        if (show) visibleCount++;
    });
    var emptyHint = list.querySelector('.hs-noti-filter-empty');
    if (visibleCount === 0 && rows.length > 0) {
        if (!emptyHint) {
            emptyHint = document.createElement('div');
            emptyHint.className = 'hs-noti-empty hs-noti-filter-empty';
            emptyHint.textContent = 'No unread notifications.';
            list.appendChild(emptyHint);
        }
        emptyHint.style.display = 'block';
    } else if (emptyHint) {
        emptyHint.style.display = 'none';
    }
}

function markAllNotisRead(e) {
    if (e) { e.preventDefault(); e.stopPropagation(); }
    var fd = new FormData();
    fd.append('action', 'hs_mark_notifications_read');
    fd.append('nonce', '<?php echo esc_js( $hs_ajax_nonce ); ?>');

    fetch('<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>', {
        method: 'POST',
        body: fd,
        credentials: 'same-origin'
    })
    .then(function(r) { return r.json(); })
    .then(function(res) {
        if (res && res.success) {
            var badge2 = document.getElementById('hs-nav-noti-badge');
            var countTxt = document.getElementById('hs-noti-count-txt');
            if (badge2) {
                badge2.textContent = '0';
                badge2.classList.add('is-zero');
            }
            if (countTxt) countTxt.textContent = '0 new';
            document.querySelectorAll('.noti-item-row.unread').forEach(function(el) {
                el.classList.remove('unread');
                el.setAttribute('data-unread', '0');
                var dot = el.querySelector('.noti-unread-dot');
                if (dot) dot.remove();
            });
            if (window.hsNotiLiveState) {
                window.hsNotiLiveState.unreadCount = 0;
            }
        }
    })
    .catch(function() {});
}

// Live Notification Polling (30s) + Bell Ring Animation + Subtle Web Audio Chime
(function() {
    var isLoggedIn = <?php echo $is_logged_in ? 'true' : 'false'; ?>;
    if (!isLoggedIn) return;

    var ajaxUrl = '<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>';
    var audioCtx = null;
    var activeFilter = 'all';

    window.hsNotiLiveState = {
        unreadCount: <?php echo (int) $noti_count; ?>,
        latestId: '<?php echo esc_js( ! empty( $user_notis[0]['id'] ) ? (string) $user_notis[0]['id'] : '' ); ?>'
    };

    function isMuted() {
        try { return localStorage.getItem('hs_noti_sound') === 'muted'; } catch (e) { return false; }
    }

    function syncSoundBtn() {
        var btn = document.getElementById('hs-noti-sound-toggle');
        if (!btn) return;
        var muted = isMuted();
        btn.classList.toggle('is-muted', muted);
        btn.textContent = muted ? '🔇' : '🔊';
        btn.setAttribute('title', muted ? 'Notification Sound Off (Click to Enable)' : 'Notification Sound On (Click to Mute)');
    }

    function unlockAudio() {
        if (audioCtx) {
            if (audioCtx.state === 'suspended') {
                try { audioCtx.resume(); } catch (e) {}
            }
            return;
        }
        var Ctx = window.AudioContext || window.webkitAudioContext;
        if (!Ctx) return;
        try {
            audioCtx = new Ctx();
        } catch (e) {}
    }

    function playChime() {
        if (isMuted()) return;
        unlockAudio();
        if (!audioCtx || audioCtx.state !== 'running') return;
        try {
            var now = audioCtx.currentTime;
            [880, 1318.5].forEach(function(freq, idx) {
                var osc = audioCtx.createOscillator();
                var gain = audioCtx.createGain();
                osc.type = 'sine';
                osc.frequency.setValueAtTime(freq, now + idx * 0.085);
                gain.gain.setValueAtTime(0.0001, now + idx * 0.085);
                gain.gain.exponentialRampToValueAtTime(0.08, now + idx * 0.085 + 0.015);
                gain.gain.exponentialRampToValueAtTime(0.0001, now + idx * 0.085 + 0.22);
                osc.connect(gain);
                gain.connect(audioCtx.destination);
                osc.start(now + idx * 0.085);
                osc.stop(now + idx * 0.085 + 0.24);
            });
        } catch (e) {}
    }

    function triggerBellRing() {
        var bell = document.querySelector('#header-noti-toggle .hs-noti-bell-red');
        if (!bell) return;
        bell.classList.remove('hs-bell-is-ringing');
        void bell.offsetWidth;
        bell.classList.add('hs-bell-is-ringing');
        setTimeout(function() {
            bell.classList.remove('hs-bell-is-ringing');
        }, 2000);
        playChime();
    }

    window.toggleHsNotiSound = function(e) {
        if (e) { e.preventDefault(); e.stopPropagation(); }
        var muted = isMuted();
        try { localStorage.setItem('hs_noti_sound', muted ? 'on' : 'muted'); } catch (err) {}
        syncSoundBtn();
        if (muted) {
            unlockAudio();
            playChime();
        }
    };

    function renderNotificationItems(items) {
        var list = document.getElementById('hs-noti-items-list');
        if (!list) return;
        if (!Array.isArray(items) || !items.length) {
            list.innerHTML = '<div class="hs-noti-empty">You\'re all caught up!</div>';
            return;
        }
        list.innerHTML = '';
        items.slice(0, 10).forEach(function(n) {
            var isUnread = !n.read;
            var a = document.createElement('a');
            a.href = n.url || '<?php echo esc_url( home_url( '/profile/?ptab=notifications' ) ); ?>';
            a.className = 'noti-item-row hs-tap-red' + (isUnread ? ' unread' : '');
            a.setAttribute('data-unread', isUnread ? '1' : '0');

            var avatar = document.createElement('span');
            var safeType = String(n.type || 'system').replace(/[^a-z0-9_-]/gi, '');
            avatar.className = 'noti-item-avatar noti-type--' + safeType;
            avatar.textContent = n.icon || '🔔';

            var content = document.createElement('div');
            content.className = 'noti-item-content';

            var title = document.createElement('div');
            title.className = 'noti-item-title';
            title.textContent = n.title || 'Notification';
            content.appendChild(title);

            var msgText = (n.message || n.body || '').trim();
            if (msgText) {
                var desc = document.createElement('div');
                desc.className = 'noti-item-desc';
                desc.textContent = msgText;
                content.appendChild(desc);
            }

            var timeEl = document.createElement('div');
            timeEl.className = 'noti-item-time';
            timeEl.textContent = n.time_ago || n.timestamp || 'Recently';
            content.appendChild(timeEl);

            a.appendChild(avatar);
            a.appendChild(content);

            if (isUnread) {
                var dot = document.createElement('span');
                dot.className = 'noti-unread-dot';
                dot.setAttribute('aria-label', 'Unread');
                a.appendChild(dot);
            }
            list.appendChild(a);
        });
        var activeTab = document.querySelector('.hs-fb-noti-tab.is-active');
        if (activeTab) {
            activeFilter = activeTab.getAttribute('data-noti-filter') || 'all';
            if (activeFilter === 'unread' && typeof window.filterHeaderNotis === 'function') {
                window.filterHeaderNotis('unread', activeTab);
            }
        }
    }

    function pollNotifications() {
        if (document.hidden) return;
        fetch(ajaxUrl + '?action=hs_get_notifications&_t=' + Date.now(), {
            credentials: 'same-origin'
        })
        .then(function(r) { return r.json(); })
        .then(function(res) {
            if (!res || !res.success || !res.data) return;
            var unread = parseInt(res.data.unread_count || 0, 10);
            var items = Array.isArray(res.data.notifications) ? res.data.notifications : [];
            var newestId = items.length && items[0].id ? String(items[0].id) : '';

            var badge = document.getElementById('hs-nav-noti-badge');
            var pill = document.getElementById('hs-noti-count-txt');
            if (badge) {
                badge.textContent = unread > 9 ? '9+' : String(unread);
                badge.classList.toggle('is-zero', unread <= 0);
            }
            if (pill) {
                pill.textContent = unread + ' new';
            }

            var hasNew = (unread > window.hsNotiLiveState.unreadCount) ||
                         (newestId && newestId !== window.hsNotiLiveState.latestId && items[0] && !items[0].read);
            renderNotificationItems(items);

            if (hasNew) {
                triggerBellRing();
            }
            window.hsNotiLiveState.unreadCount = unread;
            if (newestId) window.hsNotiLiveState.latestId = newestId;
        })
        .catch(function() {});
    }

    document.addEventListener('pointerdown', unlockAudio, { once: true, passive: true });
    document.addEventListener('keydown', unlockAudio, { once: true, passive: true });
    document.addEventListener('DOMContentLoaded', syncSoundBtn);
    document.addEventListener('visibilitychange', function() {
        if (!document.hidden) pollNotifications();
    });
    setInterval(pollNotifications, 30000);
})();

// Scoped Ctrl+K Global Search Controller
(function() {
    var cmdkScope = 'all';
    var cmdkTimer = null;
    var endpoint = '<?php echo esc_js( $global_search_endpoint ); ?>';
    var fallbackSearch = '<?php echo esc_js( $search_fallback_url ); ?>';

    function escHtml(s) {
        var d = document.createElement('div');
        d.textContent = s == null ? '' : String(s);
        return d.innerHTML;
    }

    function fetchCmdKResults() {
        var inp = document.getElementById('hs-cmdk-input');
        var box = document.getElementById('hs-cmdk-results');
        if (!inp || !box) return;
        var q = inp.value.trim();
        box.innerHTML = '<div class="hs-skeleton" style="height:44px;"></div><div class="hs-skeleton" style="height:44px;"></div>';

        fetch(endpoint + '?q=' + encodeURIComponent(q) + '&scope=' + encodeURIComponent(cmdkScope))
            .then(function(r) { return r.json(); })
            .then(function(data) {
                var items = (data && Array.isArray(data.items)) ? data.items : [];
                if (!items.length) {
                    box.innerHTML = '<div style="padding:18px; text-align:center; color:var(--hs-text-muted); font-size:13px;">No matching results found. Press Enter to run a full site search.</div>';
                    return;
                }
                box.innerHTML = items.map(function(it) {
                    return '<a href="' + escHtml(it.url) + '" class="hs-cmdk-row">' +
                        '<div style="min-width:0;">' +
                            '<div style="font-size:13.5px; font-weight:700; color:var(--hs-text-main); white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">' + escHtml(it.title) + '</div>' +
                            '<div style="font-size:11.5px; color:var(--hs-text-muted); white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">' + escHtml(it.sub) + '</div>' +
                        '</div>' +
                        '<span class="hs-nav-pill-count" style="flex-shrink:0;">' + escHtml(it.badge || it.scope) + '</span>' +
                    '</a>';
                }).join('');
            })
            .catch(function() {
                box.innerHTML = '<div style="padding:16px; text-align:center; color:var(--hs-text-muted); font-size:13px;">Unable to load search results right now.</div>';
            });
    }

    window.openHsCmdKModal = function(initialScope) {
        if (initialScope) cmdkScope = initialScope;
        var modal = document.getElementById('hs-cmdk-backdrop');
        var inp = document.getElementById('hs-cmdk-input');
        if (modal) {
            modal.classList.add('is-open');
            document.body.style.overflow = 'hidden';
        }
        document.querySelectorAll('.hs-cmdk-scope-btn').forEach(function(b) {
            var active = b.getAttribute('data-cmdk-scope') === cmdkScope;
            b.classList.toggle('is-active', active);
            b.setAttribute('aria-selected', active ? 'true' : 'false');
        });
        if (inp) {
            setTimeout(function() { inp.focus(); }, 30);
        }
        fetchCmdKResults();
    };

    window.closeHsCmdKModal = function() {
        var modal = document.getElementById('hs-cmdk-backdrop');
        if (modal) {
            modal.classList.remove('is-open');
            document.body.style.overflow = '';
        }
    };

    window.setHsCmdKScope = function(scope, btn) {
        cmdkScope = scope || 'all';
        document.querySelectorAll('.hs-cmdk-scope-btn').forEach(function(b) {
            var active = (b === btn);
            b.classList.toggle('is-active', active);
            b.setAttribute('aria-selected', active ? 'true' : 'false');
        });
        fetchCmdKResults();
    };

    document.addEventListener('DOMContentLoaded', function() {
        var inp = document.getElementById('hs-cmdk-input');
        var backdrop = document.getElementById('hs-cmdk-backdrop');
        if (inp) {
            inp.addEventListener('input', function() {
                clearTimeout(cmdkTimer);
                cmdkTimer = setTimeout(fetchCmdKResults, 200);
            });
            inp.addEventListener('keydown', function(e) {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    var firstRow = document.querySelector('#hs-cmdk-results .hs-cmdk-row');
                    if (firstRow && firstRow.href) {
                        window.location.href = firstRow.href;
                    } else if (inp.value.trim()) {
                        window.location.href = fallbackSearch + encodeURIComponent(inp.value.trim());
                    }
                }
            });
        }
        if (backdrop) {
            backdrop.addEventListener('click', function(e) {
                if (e.target === backdrop) closeHsCmdKModal();
            });
        }
    });
})();

document.addEventListener('click', function(e) {
    var createWrap = document.getElementById('hs-create-wrap');
    var toolsWrapper = document.getElementById('hs-tools-wrapper');
    var authWrapper = document.getElementById('hs-auth-dropdown-wrap');
    var notiWrapper = document.getElementById('hs-noti-wrapper');
    var megaWrap = document.getElementById('hs-tools-mega-wrap');
    var createDd = document.getElementById('hs-create-dropdown');
    var toolsDd = document.getElementById('header-tools-dropdown');
    var authDd = document.getElementById('header-auth-dropdown');
    var authBtn = document.getElementById('header-auth-toggle');
    var toolsBtn = document.getElementById('header-tools-toggle');
    var notiDd = document.getElementById('header-noti-dropdown');

    if (createWrap && !createWrap.contains(e.target) && createDd) createDd.classList.remove('is-open');
    if (toolsWrapper && !toolsWrapper.contains(e.target) && toolsDd) {
        toolsDd.style.display = 'none';
        if (toolsBtn) toolsBtn.setAttribute('aria-expanded', 'false');
    }
    if (authWrapper && !authWrapper.contains(e.target) && authDd) {
        authDd.style.display = 'none';
        if (authBtn) authBtn.setAttribute('aria-expanded', 'false');
    }
    if (notiWrapper && !notiWrapper.contains(e.target) && notiDd) notiDd.style.display = 'none';
    if (megaWrap && !megaWrap.contains(e.target)) megaWrap.classList.remove('is-open');
});

document.addEventListener('keydown', function(e) {
    if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') {
        e.preventDefault();
        openHsCmdKModal();
        return;
    }
    if (e.key === 'Escape') {
        var createDd = document.getElementById('hs-create-dropdown');
        var toolsDd = document.getElementById('header-tools-dropdown');
        var authDd = document.getElementById('header-auth-dropdown');
        var notiDd = document.getElementById('header-noti-dropdown');
        var megaWrap = document.getElementById('hs-tools-mega-wrap');
        var authBtn = document.getElementById('header-auth-toggle');
        var toolsBtn = document.getElementById('header-tools-toggle');
        if (createDd) createDd.classList.remove('is-open');
        if (toolsDd) toolsDd.style.display = 'none';
        if (authDd) authDd.style.display = 'none';
        if (authBtn) authBtn.setAttribute('aria-expanded', 'false');
        if (toolsBtn) toolsBtn.setAttribute('aria-expanded', 'false');
        if (notiDd) notiDd.style.display = 'none';
        if (megaWrap) megaWrap.classList.remove('is-open');
        closeHsAuthModal();
        closeHsCmdKModal();
    }
});

function setHsAuthMessage(msg, isError) {
    var box = document.getElementById('hs-auth-status-msg');
    if (!box) return;
    if (!msg) {
        box.style.display = 'none';
        box.textContent = '';
        return;
    }
    box.style.display = 'block';
    box.textContent = msg;
    box.style.background = isError ? 'rgba(220, 38, 38, 0.14)' : 'rgba(16, 185, 129, 0.14)';
    box.style.color = isError ? '#FCA5A5' : '#6EE7B7';
    box.style.border = isError ? '1px solid rgba(220, 38, 38, 0.45)' : '1px solid rgba(16, 185, 129, 0.45)';
}

function openHsAuthModal(tab) {
    var toolsDd = document.getElementById('header-tools-dropdown');
    var authDd = document.getElementById('header-auth-dropdown');
    var authBtn = document.getElementById('header-auth-toggle');
    if (toolsDd) toolsDd.style.display = 'none';
    if (authDd) authDd.style.display = 'none';
    if (authBtn) authBtn.setAttribute('aria-expanded', 'false');
    var curUrl = window.location.href;
    var rLogin = document.getElementById('hs-auth-redirect-to');
    var rReg = document.getElementById('hs-auth-reg-redirect-to');
    if (rLogin && curUrl.indexOf('wp-login') === -1) rLogin.value = curUrl;
    if (rReg && curUrl.indexOf('wp-login') === -1) rReg.value = curUrl;
    setHsAuthMessage('', false);
    var modal = document.getElementById('hs-auth-modal-backdrop');
    if (modal) {
        modal.style.display = 'flex';
        document.body.style.overflow = 'hidden';
    }
    switchHsAuthTab(tab || 'login');
}

function closeHsAuthModal() {
    var modal = document.getElementById('hs-auth-modal-backdrop');
    if (modal) {
        modal.style.display = 'none';
        document.body.style.overflow = '';
    }
}

function switchHsAuthTab(tab) {
    var isLogin = tab === 'login';
    var tLogin = document.getElementById('hs-auth-tab-login');
    var tReg = document.getElementById('hs-auth-tab-register');
    var pLogin = document.getElementById('hs-auth-pane-login');
    var pReg = document.getElementById('hs-auth-pane-register');
    if (tLogin) tLogin.classList.toggle('active', isLogin);
    if (tReg) tReg.classList.toggle('active', !isLogin);
    if (pLogin) pLogin.classList.toggle('active', isLogin);
    if (pReg) pReg.classList.toggle('active', !isLogin);
    setHsAuthMessage('', false);
}

(function() {
    var loginRestUrl = '<?php echo esc_url_raw( rest_url( 'hackersshikkhok/v1/auth/login' ) ); ?>';
    var regRestUrl = '<?php echo esc_url_raw( rest_url( 'hackersshikkhok/v1/auth/register' ) ); ?>';

    function redirectAfterAuth(targetUrl) {
        try {
            var u = new URL(targetUrl || window.location.href, window.location.origin);
            u.searchParams.set('_auth', String(Date.now()));
            window.location.replace(u.toString());
        } catch (err) {
            window.location.reload();
        }
    }

    document.addEventListener('DOMContentLoaded', function() {
        var loginForm = document.getElementById('hs-modal-login-form');
        var regForm = document.getElementById('hs-modal-register-form');

        if (loginForm) {
            loginForm.addEventListener('submit', function(e) {
                e.preventDefault();
                var userEl = document.getElementById('hs-login-user');
                var passEl = document.getElementById('hs-login-pass');
                var remEl = document.getElementById('hs-login-remember');
                var redirEl = document.getElementById('hs-auth-redirect-to');
                var btn = document.getElementById('hs-login-submit-btn');
                var origTxt = btn ? btn.textContent : 'Sign In';

                setHsAuthMessage('', false);
                if (btn) { btn.disabled = true; btn.textContent = 'Signing in...'; }

                fetch(loginRestUrl, {
                    method: 'POST',
                    credentials: 'same-origin',
                    cache: 'no-store',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        username: userEl ? userEl.value.trim() : '',
                        password: passEl ? passEl.value : '',
                        remember: remEl ? !!remEl.checked : true,
                        redirect_to: redirEl ? redirEl.value : window.location.href
                    })
                })
                .then(function(r) { return r.json().then(function(d) { return { ok: r.ok, data: d }; }); })
                .then(function(res) {
                    if (res.data && res.data.success) {
                        setHsAuthMessage('Signed in as ' + (res.data.display_name || 'Member') + '. Loading your session...', false);
                        redirectAfterAuth(res.data.redirect_url);
                        return;
                    }
                    if (btn) { btn.disabled = false; btn.textContent = origTxt; }
                    setHsAuthMessage((res.data && res.data.message) ? res.data.message : 'Invalid username or password.', true);
                })
                .catch(function() {
                    if (btn) { btn.disabled = false; btn.textContent = origTxt; }
                    loginForm.submit();
                });
            });
        }

        if (regForm) {
            regForm.addEventListener('submit', function(e) {
                e.preventDefault();
                var userEl = document.getElementById('hs-reg-user');
                var emailEl = document.getElementById('hs-reg-email');
                var passEl = document.getElementById('hs-reg-pass');
                var redirEl = document.getElementById('hs-auth-reg-redirect-to');
                var btn = document.getElementById('hs-reg-submit-btn');
                var origTxt = btn ? btn.textContent : 'Create Account';

                setHsAuthMessage('', false);
                if (btn) { btn.disabled = true; btn.textContent = 'Creating account...'; }

                fetch(regRestUrl, {
                    method: 'POST',
                    credentials: 'same-origin',
                    cache: 'no-store',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        username: userEl ? userEl.value.trim() : '',
                        email: emailEl ? emailEl.value.trim() : '',
                        password: passEl ? passEl.value : '',
                        redirect_to: redirEl ? redirEl.value : window.location.href
                    })
                })
                .then(function(r) { return r.json().then(function(d) { return { ok: r.ok, data: d }; }); })
                .then(function(res) {
                    if (res.data && res.data.success) {
                        setHsAuthMessage('Account created! Signing you in...', false);
                        redirectAfterAuth(res.data.redirect_url);
                        return;
                    }
                    if (btn) { btn.disabled = false; btn.textContent = origTxt; }
                    setHsAuthMessage((res.data && res.data.message) ? res.data.message : 'Could not create account. Please check your details.', true);
                })
                .catch(function() {
                    if (btn) { btn.disabled = false; btn.textContent = origTxt; }
                    regForm.submit();
                });
            });
        }
    });
})();
</script>
