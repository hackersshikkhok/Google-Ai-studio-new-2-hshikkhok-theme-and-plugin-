<?php
/**
 * Clean Theme Router & View Counter Engine.
 * Guarantees zero-404 resolution for all permanent HackersShikkhok endpoints,
 * including Tools sub-routes (/tools/trending|popular|latest|category/{slug}/),
 * Academy faculty routes (/courses/faculty/{slug}/), and Notices (/notices/).
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

add_action( 'init', static function (): void {
    add_rewrite_rule( '^cyber-command/?$', 'index.php?hs_cyber_command=1', 'top' );
    add_rewrite_rule( '^cyber-command/target/([^/]+)/?$', 'index.php?hs_cyber_command=1&hs_target_id=$matches[1]', 'top' );
    add_rewrite_rule( '^cyber-command/report/([^/]+)/?$', 'index.php?hs_cyber_command=1&hs_report_id=$matches[1]', 'top' );

    // Tools Center sub-routes MUST precede generic single-tool wildcard
    add_rewrite_rule( '^tools/(trending|popular|latest)/?$', 'index.php?post_type=tools&hs_tools_view=$matches[1]', 'top' );
    add_rewrite_rule( '^tools/category/([^/]+)/?$', 'index.php?post_type=tools&hs_tools_cat=$matches[1]', 'top' );
    add_rewrite_rule( '^tools/([^/]+)/?$', 'index.php?hs_tool=$matches[1]', 'top' );

    // Academy Faculty sub-routes
    add_rewrite_rule( '^courses/faculty/([^/]+)/?$', 'index.php?post_type=hs_course&hs_faculty_slug=$matches[1]', 'top' );
    add_rewrite_rule( '^notices/?$', 'index.php?post_type=hs_notice', 'top' );
}, 10 );

add_filter( 'query_vars', static function ( array $vars ): array {
    $vars[] = 'hs_cyber_command';
    $vars[] = 'hs_target_id';
    $vars[] = 'hs_report_id';
    $vars[] = 'hs_tool';
    $vars[] = 'hs_tools_view';
    $vars[] = 'hs_tools_cat';
    $vars[] = 'hs_faculty_slug';
    return $vars;
} );

// Support toggling Design System draft preview cookie safely for admins
add_action( 'init', static function (): void {
    if ( ! is_user_logged_in() || ! current_user_can( 'manage_options' ) ) {
        return;
    }
    if ( isset( $_GET['hs_preview'] ) ) {
        $pv = sanitize_key( wp_unslash( (string) $_GET['hs_preview'] ) );
        if ( 'draft' === $pv ) {
            setcookie( 'hs_design_preview', 'draft', time() + 3600, '/' );
        } elseif ( 'exit' === $pv || 'live' === $pv ) {
            setcookie( 'hs_design_preview', '', time() - 3600, '/' );
        }
    }
}, 5 );

add_filter( 'template_include', static function ( string $template ): string {
    $request_uri = isset( $_SERVER['REQUEST_URI'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';
    $path        = trim( (string) wp_parse_url( $request_uri, PHP_URL_PATH ), '/' );

    // Protect /wp-admin access for non-admin users cleanly
    if ( 'wp-admin' === $path ) {
        if ( ! is_user_logged_in() ) {
            wp_safe_redirect( wp_login_url( admin_url() ) );
            exit;
        }
        if ( current_user_can( 'manage_options' ) ) {
            wp_safe_redirect( admin_url() );
            exit;
        }
        wp_safe_redirect( home_url( '/' ) );
        exit;
    }

    if ( get_query_var( 'hs_cyber_command' ) ) {
        $cand = HS_THEME_DIR . '/page-cyber-command.php';
        if ( file_exists( $cand ) ) {
            return $cand;
        }
    }

    $map = array(
        'academy'            => 'page-academy.php',
        'tools'              => 'archive-tools.php',
        'platform-center'    => 'page-platform-center.php',
        'center'             => 'page-platform-center.php',
        'centers'            => 'page-platform-center.php',
        'app-maker'          => 'page-app-maker.php',
        'app-studio'         => 'page-app-maker.php',
        'cyber-command'      => 'page-cyber-command.php',
        'desktop'            => 'page-desktop.php',
        'dashboard'          => 'page-dashboard.php',
        'services'           => 'page-services.php',
        'verify-certificate' => 'page-verify-certificate.php',
        'disclaimer'         => 'page-disclaimer.php',
        'privacy'            => 'page-privacy.php',
        'privacy-policy'     => 'page-privacy.php',
        'terms'              => 'page-terms.php',
        'terms-of-service'   => 'page-terms.php',
        'dmca'               => 'page-dmca.php',
        'dmca-policy'        => 'page-dmca.php',
        'about-us'           => 'page-about-us.php',
        'about'              => 'page-about-us.php',
        'contact-us'         => 'page-contact-us.php',
        'contact'            => 'page-contact-us.php',
        'cookie-policy'      => 'page-cookie-policy.php',
        'cookies'            => 'page-cookie-policy.php',
        'editorial-guidelines' => 'page-editorial-guidelines.php',
        'sitemap'            => 'page-sitemap.php',
        'tools-lab'          => 'page-tools-lab.php',
        'new-post'           => 'page-new-post.php',
        'add-new-post'       => 'page-new-post.php',
        'post-new'           => 'page-new-post.php',
        'withdraw'           => 'page-withdraw.php',
        'cashout'            => 'page-withdraw.php',
        'balance'            => 'page-balance.php',
        'wallet'             => 'page-balance.php',
        'my-balance'         => 'page-balance.php',
        'forum'              => 'archive-hs_question.php',
        'forum-questions'    => 'archive-hs_question.php',
        'questions'          => 'archive-hs_question.php',
        'qa'                 => 'archive-hs_question.php',
        'community'          => 'archive-hs_question.php',
        'explore'            => 'page-platform-center.php',
        'categories'         => 'page-categories.php',
        'blog'               => 'page-categories.php',
        'articles'           => 'page-categories.php',
        'courses'            => 'archive-hs_course.php',
        'tutorials'          => 'category.php',
        'members'            => 'page-members.php',
        'notices'            => 'archive-hs_notice.php',
        'help-center'        => 'page-services.php',
        'help'               => 'page-services.php',
    );

    if ( 'profile' === $path || 'my-profile' === $path ) {
        if ( is_user_logged_in() ) {
            set_query_var( 'author', get_current_user_id() );
            $cand = HS_THEME_DIR . '/author.php';
            if ( file_exists( $cand ) ) {
                return $cand;
            }
        } else {
            wp_safe_redirect( wp_login_url( home_url( '/profile/' ) ) );
            exit;
        }
    }

    // Handle Tools sub-views (/tools/trending|popular|latest/), category (/tools/category/{slug}/), and single tool (/tools/{slug}/)
    if ( preg_match( '#^tools/(trending|popular|latest)$#', $path, $tv ) ) {
        set_query_var( 'hs_tools_view', sanitize_key( $tv[1] ) );
        if ( file_exists( HS_THEME_DIR . '/archive-tools.php' ) ) {
            return HS_THEME_DIR . '/archive-tools.php';
        }
    }
    if ( preg_match( '#^tools/category/([^/]+)$#', $path, $tc ) ) {
        set_query_var( 'hs_tools_cat', sanitize_key( $tc[1] ) );
        if ( file_exists( HS_THEME_DIR . '/archive-tools.php' ) ) {
            return HS_THEME_DIR . '/archive-tools.php';
        }
    }
    if ( 'tools' === $path || preg_match( '#^tools/([^/]+)$#', $path, $tool_m ) || is_post_type_archive( 'tools' ) ) {
        $resolved_tool_slug = '';
        if ( ! empty( $tool_m[1] ) && ! in_array( $tool_m[1], array( 'trending', 'popular', 'latest', 'category' ), true ) ) {
            $resolved_tool_slug = sanitize_key( (string) $tool_m[1] );
        } elseif ( get_query_var( 'hs_tool' ) ) {
            $resolved_tool_slug = sanitize_key( (string) get_query_var( 'hs_tool' ) );
        } elseif ( isset( $_GET['tool'] ) && '' !== trim( (string) $_GET['tool'] ) ) {
            $resolved_tool_slug = sanitize_key( (string) wp_unslash( $_GET['tool'] ) );
        }
        if ( '' !== $resolved_tool_slug ) {
            set_query_var( 'hs_tool', $resolved_tool_slug );
        }
        if ( file_exists( HS_THEME_DIR . '/archive-tools.php' ) ) {
            return HS_THEME_DIR . '/archive-tools.php';
        }
    }

    // Handle clean /courses/faculty/{slug}/
    if ( preg_match( '#^courses/faculty/([^/]+)$#', $path, $fm ) ) {
        set_query_var( 'hs_faculty_slug', sanitize_key( $fm[1] ) );
        if ( file_exists( HS_THEME_DIR . '/archive-hs_course.php' ) ) {
            return HS_THEME_DIR . '/archive-hs_course.php';
        }
    }

    if ( isset( $map[ $path ] ) ) {
        $cand = HS_THEME_DIR . '/' . $map[ $path ];
        if ( file_exists( $cand ) ) {
            return $cand;
        }
    }

    // Auth routes
    if ( 'auth' === $path || str_starts_with( $path, 'auth/' ) || 'login' === $path || 'register' === $path ) {
        $cand = HS_THEME_DIR . '/page-dashboard.php';
        if ( file_exists( $cand ) ) {
            return $cand;
        }
    }

    // CPT Single & Archive routes
    $singular_map = array(
        'device_review' => 'single-device_review.php',
        'device_price'  => 'single-device_price.php',
        'tech_news'     => 'single-tech_news.php',
        'tools'         => 'single-tools.php',
        'hs_course'     => 'single-hs_course.php',
        'hs_question'   => 'single-hs_question.php',
        'hs_video'      => 'single-hs_video.php',
        'hs_resource'   => 'single-hs_resource.php',
        'hs_notice'     => 'archive-hs_notice.php',
    );

    foreach ( $singular_map as $cpt => $file ) {
        if ( is_singular( $cpt ) && file_exists( HS_THEME_DIR . '/' . $file ) ) {
            return HS_THEME_DIR . '/' . $file;
        }
    }

    if ( 'device-reviews' === $path || str_starts_with( $path, 'device-reviews/' ) || is_post_type_archive( 'device_review' ) ) {
        if ( file_exists( HS_THEME_DIR . '/archive-device_review.php' ) ) {
            return HS_THEME_DIR . '/archive-device_review.php';
        }
    }

    if ( 'device-prices' === $path || str_starts_with( $path, 'device-prices/' ) || is_post_type_archive( 'device_price' ) ) {
        if ( file_exists( HS_THEME_DIR . '/archive-device_price.php' ) ) {
            return HS_THEME_DIR . '/archive-device_price.php';
        }
    }

    if ( 'tech-news' === $path || str_starts_with( $path, 'tech-news/' ) || is_post_type_archive( 'tech_news' ) || is_tax( 'news_category' ) ) {
        if ( file_exists( HS_THEME_DIR . '/archive-tech_news.php' ) ) {
            return HS_THEME_DIR . '/archive-tech_news.php';
        }
    }

    if ( ( is_post_type_archive( 'hs_course' ) || is_tax( 'hs_faculty' ) ) && file_exists( HS_THEME_DIR . '/archive-hs_course.php' ) ) {
        return HS_THEME_DIR . '/archive-hs_course.php';
    }

    if ( ( 'forum' === $path || str_starts_with( $path, 'forum/' ) || is_post_type_archive( 'hs_question' ) ) && file_exists( HS_THEME_DIR . '/archive-hs_question.php' ) ) {
        return HS_THEME_DIR . '/archive-hs_question.php';
    }

    if ( ( 'notices' === $path || is_post_type_archive( 'hs_notice' ) ) && file_exists( HS_THEME_DIR . '/archive-hs_notice.php' ) ) {
        return HS_THEME_DIR . '/archive-hs_notice.php';
    }

    return $template;
} );

// Track singular post views safely (skipping admin, REST, cron, and known bots)
add_action( 'template_redirect', static function (): void {
    if ( ! is_singular() || is_admin() || wp_doing_ajax() || wp_is_json_request() ) {
        return;
    }

    $ua = isset( $_SERVER['HTTP_USER_AGENT'] ) ? strtolower( (string) wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) : '';
    if ( '' !== $ua && preg_match( '/bot|crawl|spider|slurp|lighthouse|pagespeed/i', $ua ) ) {
        return;
    }

    $post_id = (int) get_queried_object_id();
    if ( $post_id > 0 && class_exists( '\\HackersShikkhok\\Theme\\Modules\\Platform\\MetricsManager' ) ) {
        \HackersShikkhok\Theme\Modules\Platform\MetricsManager::increment_views( $post_id );
    }
} );

// Serve /llms.txt for AI Search & LLM Citation Engines (ChatGPT, Gemini, Perplexity, Claude)
add_action( 'template_redirect', static function (): void {
    $req_uri = isset( $_SERVER['REQUEST_URI'] ) ? (string) wp_unslash( $_SERVER['REQUEST_URI'] ) : '';
    $path    = trim( (string) wp_parse_url( $req_uri, PHP_URL_PATH ), '/' );
    if ( 'llms.txt' !== $path ) {
        return;
    }

    $cached = get_transient( 'hs_llms_txt_cache_v1' );
    if ( ! is_string( $cached ) || '' === $cached ) {
        $site_url = home_url( '/' );
        $tools    = class_exists( '\\HackersShikkhok\\Theme\\Modules\\Tools\\UniversalToolRegistry' )
            ? \HackersShikkhok\Theme\Modules\Tools\UniversalToolRegistry::get_verified_tools()
            : array();
        $count    = count( $tools );

        $lines   = array();
        $lines[] = '# HackersShikkhok — Cybersecurity Academy & Verified Developer Tools Hub';
        $lines[] = '> Independent technical education portal, defensive security academy, community Q&A forum, and ' . $count . '+ verified free browser-native developer utilities.';
        $lines[] = '';
        $lines[] = 'Site: ' . $site_url;
        $lines[] = 'Sitemap Index: ' . home_url( '/sitemap_index.xml' );
        $lines[] = 'Tools Sitemap: ' . home_url( '/sitemap-tools.xml' );
        $lines[] = '';
        $lines[] = '## Core Architecture & Privacy Guarantees';
        $lines[] = '- Zero-Upload Execution: Client-native tools execute locally in browser RAM via WebCrypto, DOMParser, TextEncoder, and Blob URLs.';
        $lines[] = '- Full UTF-8 Support: English, Bengali (বাংলা), and structured configuration files.';
        $lines[] = '- Free Forever: No login wall, no watermarks, no usage caps.';
        $lines[] = '';
        $lines[] = '## Primary Platform Sections';
        $lines[] = '- [All Verified Tools Hub](' . home_url( '/tools/' ) . '): Interactive browser developer & cybersecurity tools.';
        $lines[] = '- [Cyber Academy Courses](' . home_url( '/courses/' ) . '): Structured cybersecurity, coding, and networking tracks.';
        $lines[] = '- [Community Q&A Forum](' . home_url( '/forum/' ) . '): Peer-reviewed developer and security troubleshooting threads.';
        $lines[] = '- [Tutorials & Articles](' . home_url( '/categories/' ) . '): Long-form engineering guides and research.';
        $lines[] = '';
        $lines[] = '## Verified Interactive Tools Directory (' . $count . ' Active)';
        foreach ( array_slice( $tools, 0, 250, true ) as $slug => $t ) {
            $tname = (string) ( $t['name'] ?? $slug );
            $tdesc = wp_strip_all_tags( (string) ( $t['short_desc'] ?? 'Browser developer utility' ) );
            $turl  = home_url( '/tools/' . rawurlencode( (string) $slug ) . '/' );
            $lines[] = '- [' . $tname . '](' . $turl . '): ' . $tdesc;
        }
        $cached = implode( "\n", $lines ) . "\n";
        set_transient( 'hs_llms_txt_cache_v1', $cached, 6 * HOUR_IN_SECONDS );
    }

    status_header( 200 );
    header( 'Content-Type: text/plain; charset=utf-8' );
    header( 'X-Robots-Tag: noindex, follow' );
    echo $cached;
    exit;
}, 1 );
