<?php
/**
 * Conditional & Performance-Optimized Asset Enqueue Engine.
 * Loads CSS and JS strictly on templates/pages where each module is active.
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

add_action( 'wp_enqueue_scripts', static function (): void {
    $conditional_only = (bool) hs_get_setting( 'conditional_assets_only', true );
    $defer_js         = (bool) hs_get_setting( 'defer_non_critical_js', true );

    $asset_ver = static function ( string $rel_path ): string {
        $full_path = HS_THEME_DIR . $rel_path;
        if ( file_exists( $full_path ) ) {
            $mtime = @filemtime( $full_path );
            if ( false !== $mtime ) {
                return HS_THEME_VERSION . '.' . (string) $mtime;
            }
        }
        return HS_THEME_VERSION;
    };

    $style_ver = HS_THEME_VERSION;
    $style_file = HS_THEME_DIR . '/style.css';
    if ( file_exists( $style_file ) ) {
        $mtime = @filemtime( $style_file );
        if ( false !== $mtime ) {
            $style_ver = HS_THEME_VERSION . '.' . (string) $mtime;
        }
    }

    // Base Typography & Core Theme Styles (Trim unused weights for faster font load)
    wp_enqueue_style(
        'hs-google-fonts',
        'https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@400;600;700&family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@500;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap',
        array(),
        null
    );
    wp_enqueue_style( 'hs-theme-style', get_stylesheet_uri(), array(), $style_ver );
    wp_enqueue_style( 'hs-theme-layout', HS_THEME_URI . '/assets/css/theme.css', array(), $asset_ver( '/assets/css/theme.css' ) );
    wp_enqueue_style( 'hs-hub-2040', HS_THEME_URI . '/assets/css/hs-2040-hub.css', array(), $asset_ver( '/assets/css/hs-2040-hub.css' ) );
    wp_enqueue_style( 'hs-design-tokens', HS_THEME_URI . '/assets/css/hs-design-tokens.css', array( 'hs-hub-2040' ), $asset_ver( '/assets/css/hs-design-tokens.css' ) );

    // Strip unused WordPress Block / Global CSS bloat on custom hub & app templates
    $uses_block_content = is_singular( array( 'post', 'page', 'tutorials', 'cyber', 'device_review', 'device_price', 'tech_news', 'troubleshooting', 'code', 'projects', 'hs_resource', 'hs_notice' ) )
        && ! is_front_page();
    if ( ! $uses_block_content ) {
        wp_dequeue_style( 'wp-block-library' );
        wp_dequeue_style( 'wp-block-library-theme' );
        wp_dequeue_style( 'wc-blocks-style' );
        wp_dequeue_style( 'classic-theme-styles' );
        wp_dequeue_style( 'global-styles' );
    }

    // Strip unused WordPress frontend JS overhead (wp-embed, comment-reply off single posts, jquery-migrate)
    wp_deregister_script( 'wp-embed' );
    if ( ! is_singular() ) {
        wp_dequeue_script( 'comment-reply' );
    }
    if ( ! is_customize_preview() ) {
        $wp_scripts = wp_scripts();
        if ( isset( $wp_scripts->registered['jquery'] ) && is_array( $wp_scripts->registered['jquery']->deps ) ) {
            $wp_scripts->registered['jquery']->deps = array_diff(
                $wp_scripts->registered['jquery']->deps,
                array( 'jquery-migrate' )
            );
        }
    }

    // Inject dynamic theme & Design System variables onto critical hs-hub-2040 handle (so hs-design-tokens can load async on homepage)
    if ( class_exists( '\HackersShikkhok\Theme\Core\DesignSystemManager' ) ) {
        wp_add_inline_style(
            'hs-hub-2040',
            \HackersShikkhok\Theme\Core\DesignSystemManager::get_inline_css_variables()
        );
    } else {
        $primary   = sanitize_hex_color( (string) hs_get_setting( 'primary_color', '#2563EB' ) ) ?: '#2563EB';
        $secondary = sanitize_hex_color( (string) hs_get_setting( 'secondary_color', '#4F46E5' ) ) ?: '#4F46E5';
        $accent    = sanitize_hex_color( (string) hs_get_setting( 'accent_color', '#0F766E' ) ) ?: '#0F766E';
        wp_add_inline_style(
            'hs-hub-2040',
            ":root{--hs-neon:{$primary};--hs-secondary:{$secondary};--hs-neon-blue:{$accent};}"
        );
    }

    // Core Interactive Scripts (footer-loaded + deferred cleanly)
    wp_enqueue_script( 'hs-theme-script', HS_THEME_URI . '/assets/js/theme.js', array(), $asset_ver( '/assets/js/theme.js' ), true );
    wp_enqueue_script( 'hs-ui-script', HS_THEME_URI . '/assets/js/hs-ui.js', array(), $asset_ver( '/assets/js/hs-ui.js' ), true );
    wp_enqueue_script( 'hs-i18n-engine', HS_THEME_URI . '/assets/js/i18n-engine.js', array(), $asset_ver( '/assets/js/i18n-engine.js' ), true );

    // Conditional LMS Styles & Terminal Engine
    $is_lms_context = is_page_template( array( 'page-academy.php', 'page-dashboard.php', 'page-cyber-command.php', 'page-desktop.php' ) )
        || is_page( array( 'academy', 'dashboard', 'cyber-command', 'desktop' ) )
        || is_singular( array( 'hs_course', 'hs_cyber_lab', 'hs_elite_challenge' ) )
        || is_post_type_archive( 'hs_course' )
        || is_tax( 'hs_faculty' );

    if ( ! $conditional_only || $is_lms_context ) {
        wp_enqueue_style( 'hs-cyber-lms', HS_THEME_URI . '/assets/css/cyber-lms.css', array( 'hs-design-tokens' ), $asset_ver( '/assets/css/cyber-lms.css' ) );
        wp_enqueue_script( 'hs-theming-engine', HS_THEME_URI . '/assets/js/theming-engine.js', array(), $asset_ver( '/assets/js/theming-engine.js' ), true );
        wp_enqueue_script( 'hs-terminal-engine', HS_THEME_URI . '/assets/js/terminal-engine.js', array(), $asset_ver( '/assets/js/terminal-engine.js' ), true );
    }

    // Conditional Cyber Command Assets
    $is_command_context = is_page_template( 'page-cyber-command.php' ) || is_page( 'cyber-command' ) || (bool) get_query_var( 'hs_cyber_command' );
    if ( $is_command_context && hs_is_module_enabled( 'mod_security_saas' ) ) {
        wp_enqueue_style( 'hs-cyber-command', HS_THEME_URI . '/assets/css/cyber-command.css', array( 'hs-design-tokens' ), $asset_ver( '/assets/css/cyber-command.css' ) );
        wp_enqueue_script( 'hs-cyber-command-js', HS_THEME_URI . '/assets/js/cyber-command.js', array(), $asset_ver( '/assets/js/cyber-command.js' ), true );
    }

    // Conditional Tools Engine Assets (Verified Working Tools & CSS/RGB Lab)
    $req_path = isset( $_SERVER['REQUEST_URI'] ) ? strtolower( (string) wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';
    $is_tools_context = is_page_template( array( 'page-tools-lab.php', 'page-platform-center.php', 'page-center.php' ) )
        || is_page( array( 'tools', 'tools-lab', 'platform-center', 'center' ) )
        || is_singular( 'tools' )
        || is_post_type_archive( 'tools' )
        || str_starts_with( ltrim( $req_path, '/' ), 'tools' );

    if ( $is_tools_context && hs_is_module_enabled( 'mod_tools_engine' ) ) {
        wp_enqueue_style( 'hs-tools-engine', HS_THEME_URI . '/assets/css/tools-engine.css', array( 'hs-design-tokens' ), $asset_ver( '/assets/css/tools-engine.css' ) );
        wp_enqueue_script( 'hs-tools-engine', HS_THEME_URI . '/assets/js/tools-engine.js', array(), $asset_ver( '/assets/js/tools-engine.js' ), true );
        wp_enqueue_script( 'hs-verified-tools-runtime', HS_THEME_URI . '/assets/js/hs-verified-tools-runtime.js', array(), $asset_ver( '/assets/js/hs-verified-tools-runtime.js' ), true );
    }

    // Conditional Code Library & Editor Assets
    $is_code_context = is_singular( 'code' )
        || is_post_type_archive( 'code' )
        || is_page_template( array( 'page-tools-lab.php', 'page-app-maker.php', 'page-academy.php' ) )
        || is_page( array( 'tools-lab', 'app-maker', 'app-studio', 'academy' ) );

    if ( $is_code_context && hs_is_module_enabled( 'mod_code_library' ) ) {
        wp_enqueue_style( 'hs-code-library', HS_THEME_URI . '/assets/css/code-library.css', array( 'hs-design-tokens' ), $asset_ver( '/assets/css/code-library.css' ) );
        wp_enqueue_script( 'hs-code-editor', HS_THEME_URI . '/assets/js/code-editor.js', array(), $asset_ver( '/assets/js/code-editor.js' ), true );
    }

    // Conditional Live Demo Sandbox Assets
    $is_demo_context = is_singular( array( 'projects', 'code' ) )
        || is_page_template( array( 'page-app-maker.php', 'page-platform-center.php', 'page-tools-lab.php' ) )
        || is_page( array( 'app-maker', 'app-studio', 'platform-center', 'tools-lab' ) );

    if ( $is_demo_context && hs_is_module_enabled( 'mod_live_demo' ) ) {
        wp_enqueue_style( 'hs-live-demo', HS_THEME_URI . '/assets/css/live-demo.css', array( 'hs-design-tokens' ), $asset_ver( '/assets/css/live-demo.css' ) );
        wp_enqueue_script( 'hs-live-demo', HS_THEME_URI . '/assets/js/live-demo.js', array(), $asset_ver( '/assets/js/live-demo.js' ), true );
    }

    // Conditional Editorial Article Blocks CSS (loaded ONLY on single post/CPT pages — 0 bytes on homepage!)
    if ( is_singular( array( 'post', 'tutorials', 'cyber', 'device_review', 'device_price', 'tech_news', 'troubleshooting', 'code', 'projects' ) ) ) {
        wp_enqueue_style( 'hs-article-blocks', HS_THEME_URI . '/assets/css/hs-article-blocks.css', array( 'hs-design-tokens' ), $asset_ver( '/assets/css/hs-article-blocks.css' ) );
    }

    // Unified Runtime Payload
    $payload = array(
        'ajax_url'          => admin_url( 'admin-ajax.php' ),
        'ajax_nonce'        => wp_create_nonce( 'hs_ajax_nonce' ),
        'rest_url'          => esc_url_raw( rest_url( 'hackersshikkhok/v1/' ) ),
        'rest_nonce'        => wp_create_nonce( 'wp_rest' ),
        'site_url'          => home_url( '/' ),
        'theme_url'         => HS_THEME_URI,
        'is_user_logged_in' => is_user_logged_in(),
        'current_user_id'   => get_current_user_id(),
        'official_brand'    => (string) hs_get_setting( 'brand_name', 'HackersShikkhok' ),
        'official_site_url' => 'https://hackersshikkhok.com',
    );

    wp_localize_script( 'hs-theme-script', 'hsThemeData', $payload );
    wp_localize_script( 'hs-i18n-engine', 'hsI18nData', $payload );
    if ( wp_script_is( 'hs-terminal-engine', 'enqueued' ) ) {
        wp_localize_script( 'hs-terminal-engine', 'hsTerminalData', $payload );
    }
    if ( wp_script_is( 'hs-cyber-command-js', 'enqueued' ) ) {
        wp_localize_script( 'hs-cyber-command-js', 'hsCommandData', $payload );
    }

    // Apply defer strategy across all interactive theme scripts to remove main-thread blocking
    if ( $defer_js ) {
        $defer_handles = array(
            'hs-theme-script',
            'hs-ui-script',
            'hs-theming-engine',
            'hs-i18n-engine',
            'hs-terminal-engine',
            'hs-cyber-command-js',
            'hs-tools-engine',
            'hs-verified-tools-runtime',
            'hs-code-editor',
            'hs-live-demo',
        );
        foreach ( $defer_handles as $handle ) {
            if ( wp_script_is( $handle, 'enqueued' ) ) {
                wp_script_add_data( $handle, 'strategy', 'defer' );
            }
        }
    }
} );

// Load Admin Settings CSS & Control Center JS strictly on HackersShikkhok admin screens
add_action( 'admin_enqueue_scripts', static function ( string $hook ): void {
    if ( str_contains( $hook, 'hs-' ) || str_contains( $hook, 'hackersshikkhok' ) ) {
        $admin_css_ver = HS_THEME_VERSION . '.' . ( file_exists( HS_THEME_DIR . '/assets/css/admin-settings.css' ) ? (string) @filemtime( HS_THEME_DIR . '/assets/css/admin-settings.css' ) : '1' );
        $admin_js_ver  = HS_THEME_VERSION . '.' . ( file_exists( HS_THEME_DIR . '/assets/js/admin-control-center.js' ) ? (string) @filemtime( HS_THEME_DIR . '/assets/js/admin-control-center.js' ) : '1' );
        wp_enqueue_style( 'hs-admin-settings', HS_THEME_URI . '/assets/css/admin-settings.css', array(), $admin_css_ver );
        wp_enqueue_script( 'hs-admin-control-center', HS_THEME_URI . '/assets/js/admin-control-center.js', array(), $admin_js_ver, true );
        wp_localize_script( 'hs-admin-control-center', 'hsAdminControl', array(
            'rest_url' => esc_url_raw( rest_url( 'hackersshikkhok/v1/' ) ),
            'nonce'    => wp_create_nonce( 'wp_rest' ),
            'home_url' => home_url( '/' ),
        ) );
    }
} );

// Preload homepage hero & singular LCP featured image early in <head> for instant FCP/LCP
add_action( 'wp_head', static function (): void {
    if ( is_admin() || is_feed() ) {
        return;
    }
    if ( is_front_page() ) {
        $lcp_url = function_exists( 'hs_cache_remember' )
            ? hs_cache_remember(
                'home_lcp_thumb_v1',
                static function (): string {
                    $post_types = array( 'post', 'tutorials', 'cyber', 'device_review', 'tech_news' );
                    $sticky     = array_values( array_filter( array_map( 'intval', (array) get_option( 'sticky_posts', array() ) ) ) );
                    $pids       = ! empty( $sticky ) ? get_posts( array(
                        'post__in'       => $sticky,
                        'orderby'        => 'post__in',
                        'post_type'      => $post_types,
                        'post_status'    => 'publish',
                        'posts_per_page' => 1,
                        'fields'         => 'ids',
                        'no_found_rows'  => true,
                    ) ) : array();
                    if ( empty( $pids ) ) {
                        $pids = get_posts( array(
                            'post_type'      => $post_types,
                            'post_status'    => 'publish',
                            'posts_per_page' => 1,
                            'orderby'        => 'date',
                            'order'          => 'DESC',
                            'fields'         => 'ids',
                            'no_found_rows'  => true,
                        ) );
                    }
                    $first_id = ! empty( $pids ) ? (int) $pids[0] : 0;
                    return $first_id > 0 ? (string) get_the_post_thumbnail_url( $first_id, 'medium_large' ) : '';
                },
                600
            )
            : '';
        if ( is_string( $lcp_url ) && '' !== $lcp_url ) {
            echo '<link rel="preload" as="image" href="' . esc_url( $lcp_url ) . '" fetchpriority="high" />' . "\n";
        }
        return;
    }
    if ( ! is_singular() ) {
        return;
    }
    $pid      = (int) get_the_ID();
    $thumb_id = $pid ? (int) get_post_thumbnail_id( $pid ) : 0;
    if ( $thumb_id > 0 ) {
        $src = wp_get_attachment_image_src( $thumb_id, 'large' );
        if ( is_array( $src ) && ! empty( $src[0] ) ) {
            echo '<link rel="preload" as="image" href="' . esc_url( (string) $src[0] ) . '" fetchpriority="high" />' . "\n";
        }
    }
}, 3 );

// Make Google Fonts + legacy theme stylesheets non-render-blocking (on homepage hs-design-tokens also loads async since hs-hub-2040 covers shell tokens)
add_filter( 'style_loader_tag', static function ( string $tag, string $handle, string $href ): string {
    if ( is_admin() ) {
        return $tag;
    }
    $async_handles = array( 'hs-google-fonts', 'hs-theme-style', 'hs-theme-layout', 'hs-cyber-lms' );
    if ( is_front_page() ) {
        $async_handles[] = 'hs-design-tokens';
    }
    if ( in_array( $handle, $async_handles, true ) || str_contains( $href, 'fonts.googleapis.com' ) ) {
        if ( str_contains( $tag, 'onload=' ) ) {
            return $tag;
        }
        $async_tag = preg_replace( '/\bmedia=([\'"])[^\'"]*\1/i', 'media="print" onload="this.onload=null;this.media=\'all\'"', $tag );
        if ( ! is_string( $async_tag ) || $async_tag === $tag ) {
            $async_tag = str_replace( '<link ', '<link media="print" onload="this.onload=null;this.media=\'all\'" ', $tag );
        }
        return $async_tag . '<noscript>' . $tag . "</noscript>\n";
    }
    return $tag;
}, 10, 3 );

