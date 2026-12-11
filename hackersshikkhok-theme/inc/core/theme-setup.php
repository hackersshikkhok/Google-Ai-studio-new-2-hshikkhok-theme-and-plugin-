<?php
/**
 * Theme Setup, Menus, Sidebars, Core Web Vitals Tweaks & One-Time Provisioning.
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// Completely hide WordPress Admin Bar on the frontend for a clean app-like experience
add_filter( 'show_admin_bar', '__return_false', PHP_INT_MAX );
add_action( 'after_setup_theme', static function (): void {
    show_admin_bar( false );
}, 1 );
add_action( 'init', static function (): void {
    if ( ! is_admin() ) {
        show_admin_bar( false );
    }
}, 1 );
add_action( 'get_header', static function (): void {
    remove_action( 'wp_head', '_admin_bar_bump_cb' );
} );

// Prevent zlib output compression notice (functions.php:5581) on shared hosts/cPanel
if ( ! function_exists( 'hs_theme_safe_ob_end_flush_all' ) ) {
    function hs_theme_safe_ob_end_flush_all(): void {
        if ( ! function_exists( 'ob_get_status' ) || ! function_exists( 'ob_end_flush' ) ) {
            return;
        }
        $safety = 32;
        while ( $safety-- > 0 ) {
            $statuses = ob_get_status( true );
            if ( empty( $statuses ) || ! is_array( $statuses ) ) {
                break;
            }
            $top   = end( $statuses );
            $name  = is_array( $top ) ? (string) ( $top['name'] ?? '' ) : '';
            $flags = is_array( $top ) ? (int) ( $top['flags'] ?? 0 ) : 0;
            if ( stripos( $name, 'zlib' ) !== false ) {
                break;
            }
            if ( defined( 'PHP_OUTPUT_HANDLER_REMOVABLE' ) && 0 === ( $flags & PHP_OUTPUT_HANDLER_REMOVABLE ) ) {
                break;
            }
            if ( ! @ob_end_flush() ) {
                break;
            }
        }
    }
}

add_action( 'init', static function (): void {
    remove_action( 'shutdown', 'wp_ob_end_flush_all', 1 );
    if ( ! has_action( 'shutdown', 'hs_theme_safe_ob_end_flush_all' ) ) {
        add_action( 'shutdown', 'hs_theme_safe_ob_end_flush_all', 1 );
    }

    // Optional Core Web Vitals optimization: strip WP emoji scripts/styles
    if ( hs_get_setting( 'disable_wp_emojis', true ) ) {
        remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
        remove_action( 'wp_print_styles', 'print_emoji_styles' );
    }
}, 0 );

add_action( 'admin_init', static function (): void {
    remove_action( 'shutdown', 'wp_ob_end_flush_all', 1 );
    if ( ! has_action( 'shutdown', 'hs_theme_safe_ob_end_flush_all' ) ) {
        add_action( 'shutdown', 'hs_theme_safe_ob_end_flush_all', 1 );
    }
}, 0 );

add_action( 'after_setup_theme', static function (): void {
    add_theme_support( 'title-tag' );
    add_theme_support( 'post-thumbnails' );
    add_image_size( 'hs-card-thumb', 320, 214, true );
    add_image_size( 'hs-card-thumb-md', 480, 270, true );
    add_theme_support( 'responsive-embeds' );
    add_theme_support( 'automatic-feed-links' );
    add_theme_support( 'html5', array( 'search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script' ) );

    register_nav_menus( array(
        'primary'       => __( 'Primary Cyber Header Menu', 'hackersshikkhok-theme' ),
        'mobile_drawer' => __( 'Mobile Drawer Navigation', 'hackersshikkhok-theme' ),
        'mobile_tabs'   => __( 'Bottom 5-Tab Navigation', 'hackersshikkhok-theme' ),
        'footer_legal'  => __( 'Footer Legal & Trust Menu', 'hackersshikkhok-theme' ),
    ) );
} );

add_filter( 'get_site_icon_url', static function ( string $url, int $size = 512 ): string {
    if ( class_exists( '\\HackersShikkhok\\Theme\\Modules\\SEO\\SocialShareImageEngine' ) ) {
        $override = \HackersShikkhok\Theme\Modules\SEO\SocialShareImageEngine::resolve_override_attachment( 'brand_logo' );
        if ( is_array( $override ) && ! empty( $override['url'] ) ) {
            return (string) $override['url'];
        }
    }
    if ( '' !== $url ) {
        return $url;
    }
    if ( $size >= 256 && file_exists( HS_THEME_DIR . '/assets/images/icon-512x512.png' ) ) {
        return HS_THEME_URI . '/assets/images/icon-512x512.png';
    }
    if ( $size <= 180 && $size > 64 && file_exists( HS_THEME_DIR . '/assets/images/apple-touch-icon.png' ) ) {
        return HS_THEME_URI . '/assets/images/apple-touch-icon.png';
    }
    if ( $size <= 64 && file_exists( HS_THEME_DIR . '/assets/images/favicon-48x48.png' ) ) {
        return HS_THEME_URI . '/assets/images/favicon-48x48.png';
    }
    return file_exists( HS_THEME_DIR . '/assets/images/icon-256x256.png' )
        ? HS_THEME_URI . '/assets/images/icon-256x256.png'
        : $url;
}, 10, 2 );

add_action( 'widgets_init', static function (): void {
    $sidebars = array(
        'cyber-primary-sidebar'    => array( 'Primary Cyber Sidebar', 'Appears on tutorials, single posts, and archives.' ),
        'hs-sidebar-editorial'     => array( 'Editorial Single Sidebar', 'Appears alongside articles, device reviews, prices, and tech news.' ),
        'hs-sidebar-tools'         => array( 'Tools Center Sidebar', 'Optional widgets below or beside Verified Tool pages.' ),
        'hs-sidebar-community'     => array( 'Community Q&A Sidebar', 'Appears on forum archive and single Q&A pages.' ),
    );
    foreach ( $sidebars as $id => list( $name, $desc ) ) {
        register_sidebar( array(
            'name'          => $name,
            'id'            => $id,
            'description'   => $desc,
            'before_widget' => '<div id="%1$s" class="hs-sidebar-widget hs-cyber-card %2$s" style="margin-bottom:20px;">',
            'after_widget'  => '</div>',
            'before_title'  => '<h3 class="hs-widget-title">',
            'after_title'   => '</h3>',
        ) );
    }
} );

/**
 * One-time theme provisioning: creates permanent pages & sample content ONLY on theme switch
 * (or manual sync from Admin Settings -> Performance & Maintenance), never on every request.
 */
function hs_run_one_time_theme_provisioning( bool $force = false ): void {
    if ( ! $force && get_option( 'hs_theme_provisioned_v5' ) ) {
        return;
    }

    if ( class_exists( '\\HackersShikkhok\\Theme\\Modules\\Platform\\EliteGlobalPlatformEngine' ) ) {
        \HackersShikkhok\Theme\Modules\Platform\EliteGlobalPlatformEngine::ensure_elite_footer_pages_exist();
        \HackersShikkhok\Theme\Modules\Platform\EliteGlobalPlatformEngine::ensure_sample_ecosystem_content_exists();
    }

    flush_rewrite_rules( false );
    update_option( 'hs_theme_provisioned_v5', gmdate( 'c' ) );
}

add_action( 'after_switch_theme', static function (): void {
    hs_run_one_time_theme_provisioning( true );
} );
