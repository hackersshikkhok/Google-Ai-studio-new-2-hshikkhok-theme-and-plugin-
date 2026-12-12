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

if ( ! function_exists( 'hs_resolve_virtual_route_info' ) ) {
    /**
     * Resolve custom HackersShikkhok virtual routes so both status headers (200 OK)
     * and template_include agree without false-positive WordPress 404s.
     *
     * @return array{template:string,is_archive:bool,query_vars:array<string,mixed>}
     */
    function hs_resolve_virtual_route_info( string $path ): array {
        $result = array(
            'template'   => '',
            'is_archive' => false,
            'query_vars' => array(),
        );

        if ( is_singular() && ! is_singular( 'tools' ) && ! is_page() ) {
            return $result;
        }

        $map = array(
            'academy'              => 'page-academy.php',
            'tools'                => 'archive-tools.php',
            'platform-center'      => 'page-platform-center.php',
            'center'               => 'page-platform-center.php',
            'centers'              => 'page-platform-center.php',
            'app-maker'            => 'page-app-maker.php',
            'app-studio'           => 'page-app-maker.php',
            'cyber-command'        => 'page-cyber-command.php',
            'desktop'              => 'page-desktop.php',
            'dashboard'            => 'page-dashboard.php',
            'services'             => 'page-services.php',
            'verify-certificate'   => 'page-verify-certificate.php',
            'disclaimer'           => 'page-disclaimer.php',
            'privacy'              => 'page-privacy.php',
            'privacy-policy'       => 'page-privacy.php',
            'terms'                => 'page-terms.php',
            'terms-of-service'     => 'page-terms.php',
            'dmca'                 => 'page-dmca.php',
            'dmca-policy'          => 'page-dmca.php',
            'about-us'             => 'page-about-us.php',
            'about'                => 'page-about-us.php',
            'contact-us'           => 'page-contact-us.php',
            'contact'              => 'page-contact-us.php',
            'cookie-policy'        => 'page-cookie-policy.php',
            'cookies'              => 'page-cookie-policy.php',
            'editorial-guidelines' => 'page-editorial-guidelines.php',
            'sitemap'              => 'page-sitemap.php',
            'tools-lab'            => 'page-tools-lab.php',
            'new-post'             => 'page-new-post.php',
            'add-new-post'         => 'page-new-post.php',
            'post-new'             => 'page-new-post.php',
            'withdraw'             => 'page-withdraw.php',
            'cashout'              => 'page-withdraw.php',
            'balance'              => 'page-balance.php',
            'wallet'               => 'page-balance.php',
            'my-balance'           => 'page-balance.php',
            'forum'                => 'archive-hs_question.php',
            'forum-questions'      => 'archive-hs_question.php',
            'questions'            => 'archive-hs_question.php',
            'qa'                   => 'archive-hs_question.php',
            'community'            => 'archive-hs_question.php',
            'explore'              => 'page-platform-center.php',
            'categories'           => 'page-categories.php',
            'blog'                 => 'page-categories.php',
            'articles'             => 'page-categories.php',
            'courses'              => 'archive-hs_course.php',
            'tutorials'            => 'category.php',
            'members'              => 'page-members.php',
            'notices'              => 'archive-hs_notice.php',
            'help-center'          => 'page-services.php',
            'help'                 => 'page-services.php',
        );

        $archive_paths = array( 'tools', 'forum', 'forum-questions', 'questions', 'qa', 'community', 'courses', 'tutorials', 'notices' );

        if ( preg_match( '#^tools/(trending|popular|latest)$#', $path, $tv ) ) {
            $result['template']                   = 'archive-tools.php';
            $result['is_archive']                 = true;
            $result['query_vars']['hs_tools_view'] = sanitize_key( $tv[1] );
            return $result;
        }
        if ( preg_match( '#^tools/category/([^/]+)$#', $path, $tc ) ) {
            $result['template']                  = 'archive-tools.php';
            $result['is_archive']                = true;
            $result['query_vars']['hs_tools_cat'] = sanitize_key( $tc[1] );
            return $result;
        }
        if ( 'tools' === $path || preg_match( '#^tools/([^/]+)$#', $path, $tool_m ) ) {
            $resolved_tool_slug = '';
            if ( ! empty( $tool_m[1] ) && ! in_array( $tool_m[1], array( 'trending', 'popular', 'latest', 'category' ), true ) ) {
                $resolved_tool_slug = sanitize_key( (string) $tool_m[1] );
            } elseif ( get_query_var( 'hs_tool' ) ) {
                $resolved_tool_slug = sanitize_key( (string) get_query_var( 'hs_tool' ) );
            } elseif ( isset( $_GET['tool'] ) && '' !== trim( (string) $_GET['tool'] ) ) {
                $resolved_tool_slug = sanitize_key( (string) wp_unslash( $_GET['tool'] ) );
            }
            if ( '' !== $resolved_tool_slug ) {
                $verified = class_exists( '\\HackersShikkhok\\Theme\\Modules\\Tools\\UniversalToolRegistry' )
                    ? \HackersShikkhok\Theme\Modules\Tools\UniversalToolRegistry::get_verified_tools()
                    : array();
                if ( isset( $verified[ $resolved_tool_slug ] ) || is_singular( 'tools' ) ) {
                    $result['query_vars']['hs_tool'] = $resolved_tool_slug;
                    $result['template']              = 'archive-tools.php';
                    return $result;
                }
            } elseif ( 'tools' === $path ) {
                $result['template']   = 'archive-tools.php';
                $result['is_archive'] = true;
                return $result;
            }
        }

        if ( preg_match( '#^courses/faculty/([^/]+)$#', $path, $fm ) ) {
            $result['template']                      = 'archive-hs_course.php';
            $result['is_archive']                    = true;
            $result['query_vars']['hs_faculty_slug'] = sanitize_key( $fm[1] );
            return $result;
        }

        if ( isset( $map[ $path ] ) ) {
            $result['template']   = $map[ $path ];
            $result['is_archive'] = in_array( $path, $archive_paths, true );
            return $result;
        }

        if ( 'auth' === $path || str_starts_with( $path, 'auth/' ) || 'login' === $path || 'register' === $path ) {
            $result['template'] = 'page-dashboard.php';
            return $result;
        }

        if ( 1 === preg_match( '#^device-reviews(?:/page/[0-9]+)?$#', $path ) ) {
            $result['template']   = 'archive-device_review.php';
            $result['is_archive'] = true;
            return $result;
        }
        if ( 1 === preg_match( '#^device-prices(?:/page/[0-9]+)?$#', $path ) ) {
            $result['template']   = 'archive-device_price.php';
            $result['is_archive'] = true;
            return $result;
        }
        if ( 1 === preg_match( '#^tech-news(?:/page/[0-9]+)?$#', $path ) ) {
            $result['template']   = 'archive-tech_news.php';
            $result['is_archive'] = true;
            return $result;
        }
        if ( 1 === preg_match( '#^(?:forum|forum-questions|questions)(?:/page/[0-9]+)?$#', $path ) ) {
            $result['template']   = 'archive-hs_question.php';
            $result['is_archive'] = true;
            return $result;
        }
        if ( 1 === preg_match( '#^courses(?:/page/[0-9]+)?$#', $path ) ) {
            $result['template']   = 'archive-hs_course.php';
            $result['is_archive'] = true;
            return $result;
        }
        if ( 1 === preg_match( '#^notices(?:/page/[0-9]+)?$#', $path ) ) {
            $result['template']   = 'archive-hs_notice.php';
            $result['is_archive'] = true;
            return $result;
        }

        return $result;
    }
}

add_action( 'template_redirect', static function (): void {
    if ( is_admin() || wp_doing_ajax() || wp_is_json_request() ) {
        return;
    }
    $request_uri = isset( $_SERVER['REQUEST_URI'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';
    $path        = trim( (string) wp_parse_url( $request_uri, PHP_URL_PATH ), '/' );
    if ( '' === $path ) {
        return;
    }

    if ( 'profile' === $path || 'my-profile' === $path ) {
        if ( is_user_logged_in() ) {
            global $wp_query;
            if ( $wp_query instanceof \WP_Query ) {
                $wp_query->is_404    = false;
                $wp_query->is_author = true;
            }
            set_query_var( 'author', get_current_user_id() );
            status_header( 200 );
        } else {
            wp_safe_redirect( wp_login_url( home_url( '/profile/' ) ) );
            exit;
        }
        return;
    }

    if ( get_query_var( 'hs_cyber_command' ) ) {
        global $wp_query;
        if ( $wp_query instanceof \WP_Query ) {
            $wp_query->is_404 = false;
        }
        status_header( 200 );
        return;
    }

    $resolved = hs_resolve_virtual_route_info( $path );
    if ( '' !== $resolved['template'] && file_exists( HS_THEME_DIR . '/' . $resolved['template'] ) ) {
        foreach ( $resolved['query_vars'] as $qk => $qv ) {
            set_query_var( $qk, $qv );
        }
        if ( is_404() ) {
            global $wp_query;
            if ( $wp_query instanceof \WP_Query ) {
                $wp_query->is_404     = false;
                $wp_query->is_archive = (bool) $resolved['is_archive'];
                $wp_query->is_page    = ! $resolved['is_archive'];
            }
            status_header( 200 );
        }
    }
}, 2 );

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

    $resolved = hs_resolve_virtual_route_info( $path );
    if ( '' !== $resolved['template'] ) {
        foreach ( $resolved['query_vars'] as $qk => $qv ) {
            set_query_var( $qk, $qv );
        }
        $cand = HS_THEME_DIR . '/' . $resolved['template'];
        if ( file_exists( $cand ) ) {
            return $cand;
        }
    }

    if ( is_post_type_archive( 'tools' ) && file_exists( HS_THEME_DIR . '/archive-tools.php' ) ) {
        return HS_THEME_DIR . '/archive-tools.php';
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

    if ( is_post_type_archive( 'device_review' ) && file_exists( HS_THEME_DIR . '/archive-device_review.php' ) ) {
        return HS_THEME_DIR . '/archive-device_review.php';
    }
    if ( is_post_type_archive( 'device_price' ) && file_exists( HS_THEME_DIR . '/archive-device_price.php' ) ) {
        return HS_THEME_DIR . '/archive-device_price.php';
    }
    if ( ( is_post_type_archive( 'tech_news' ) || is_tax( 'news_category' ) ) && file_exists( HS_THEME_DIR . '/archive-tech_news.php' ) ) {
        return HS_THEME_DIR . '/archive-tech_news.php';
    }
    if ( ( is_post_type_archive( 'hs_course' ) || is_tax( 'hs_faculty' ) ) && file_exists( HS_THEME_DIR . '/archive-hs_course.php' ) ) {
        return HS_THEME_DIR . '/archive-hs_course.php';
    }
    if ( is_post_type_archive( 'hs_question' ) && file_exists( HS_THEME_DIR . '/archive-hs_question.php' ) ) {
        return HS_THEME_DIR . '/archive-hs_question.php';
    }
    if ( is_post_type_archive( 'hs_notice' ) && file_exists( HS_THEME_DIR . '/archive-hs_notice.php' ) ) {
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

// Serve /llms.txt and /llms-full.txt for AI Search & Gemini / LLM Citation Engines
add_action( 'transition_post_status', static function (): void {
    delete_transient( 'hs_llms_txt_cache_v2' );
    delete_transient( 'hs_llms_full_txt_cache_v2' );
} );

add_action( 'template_redirect', static function (): void {
    $req_uri = isset( $_SERVER['REQUEST_URI'] ) ? sanitize_text_field( wp_unslash( (string) $_SERVER['REQUEST_URI'] ) ) : '';
    $path    = trim( (string) wp_parse_url( $req_uri, PHP_URL_PATH ), '/' );
    if ( 'llms.txt' !== $path && 'llms-full.txt' !== $path ) {
        return;
    }

    $is_full   = ( 'llms-full.txt' === $path );
    $cache_key = $is_full ? 'hs_llms_full_txt_cache_v2' : 'hs_llms_txt_cache_v2';
    $cached    = get_transient( $cache_key );

    if ( ! is_string( $cached ) || '' === $cached ) {
        $site_url = home_url( '/' );
        $tools    = class_exists( '\\HackersShikkhok\\Theme\\Modules\\Tools\\UniversalToolRegistry' )
            ? \HackersShikkhok\Theme\Modules\Tools\UniversalToolRegistry::get_verified_tools()
            : array();
        $count    = count( $tools );

        $lines   = array();
        $lines[] = '# HackersShikkhok — Cybersecurity Academy, Editorial Engineering Hub & Developer Tools';
        $lines[] = '> Independent bilingual (English & Bengali) cybersecurity academy, verified hardware/software intelligence publication, peer-reviewed Q&A forum, and ' . $count . '+ zero-upload browser developer tools.';
        $lines[] = '';
        $lines[] = 'Site: ' . $site_url;
        $lines[] = 'Sitemap Index: ' . home_url( '/sitemap_index.xml' );
        $lines[] = 'Tools Sitemap: ' . home_url( '/sitemap-tools.xml' );
        $lines[] = 'Full LLM Context: ' . home_url( '/llms-full.txt' );
        $lines[] = '';
        $lines[] = '## Editorial Authority, Governance & Trust Policies (E-E-A-T)';
        $lines[] = '- [About HackersShikkhok](' . home_url( '/about-us/' ) . '): Mission, editorial leadership, and independent security education standards.';
        $lines[] = '- [Editorial Guidelines & Fact-Checking](' . home_url( '/editorial-guidelines/' ) . '): Human technical review, no-AI-slop policy, and corrections workflow.';
        $lines[] = '- [Verify Certificate (HMAC-SHA256)](' . home_url( '/verify-certificate/' ) . '): Public cryptographic verification of Academy credentials.';
        $lines[] = '- [Contact Editorial & Security Desk](' . home_url( '/contact-us/' ) . '): Direct editorial, DMCA, and responsible disclosure contact.';
        $lines[] = '- [Privacy Policy](' . home_url( '/privacy/' ) . ') | [Terms of Service](' . home_url( '/terms/' ) . ') | [Disclaimer](' . home_url( '/disclaimer/' ) . ')';
        $lines[] = '';
        $lines[] = '## Core Architecture & Privacy Guarantees';
        $lines[] = '- Zero-Upload Execution: Client-native developer tools execute locally in browser RAM via WebCrypto, DOMParser, TextEncoder, and Blob URLs.';
        $lines[] = '- Code vs Editorial Discipline: Engineering and CLI articles use audited blocks; Tech News, Device Reviews, and Market Guides remain strictly clean editorial prose and comparison tables.';
        $lines[] = '- Bilingual Coverage: Verified technical tutorials, device specs, and utilities serving both global English and Bangladesh Bengali readers.';
        $lines[] = '';
        $lines[] = '## Primary Knowledge & Intelligence Hubs';
        $lines[] = '- [Free Online Tools Center](' . home_url( '/tools/' ) . '): ' . $count . '+ verified browser-native developer, crypto, DNS & formatting utilities.';
        $lines[] = '- [Cybersecurity Academy & Courses](' . home_url( '/courses/' ) . '): Hands-on structured courses, interactive labs & verified certificates.';
        $lines[] = '- [Community Tech Q&A Forum](' . home_url( '/forum/' ) . '): Peer-reviewed coding & security troubleshooting threads.';
        $lines[] = '- [Tech News & Security Advisories](' . home_url( '/tech-news/' ) . '): Breaking AI, software, and cybersecurity briefings.';
        $lines[] = '- [Hardware & Device Reviews](' . home_url( '/device-reviews/' ) . '): Independent laptop, smartphone & workstation benchmarks.';
        $lines[] = '- [Verified Bangladesh Device Prices](' . home_url( '/device-prices/' ) . '): Real-time retail prices, specs, and variant availability.';
        $lines[] = '- [Cybersecurity & Defense Guides](' . home_url( '/cyber/' ) . ') | [Tutorials](' . home_url( '/tutorials/' ) . ') | [Troubleshooting](' . home_url( '/troubleshooting/' ) . ')';
        $lines[] = '- [Knowledge Categories Directory](' . home_url( '/categories/' ) . '): Complete topic and engineering taxonomy map.';
        $lines[] = '';

        // Active Academy Courses
        $course_posts = get_posts( array(
            'post_type'      => 'hs_course',
            'post_status'    => 'publish',
            'posts_per_page' => $is_full ? 100 : 25,
            'orderby'        => 'menu_order date',
            'order'          => 'ASC',
            'no_found_rows'  => true,
        ) );
        if ( ! empty( $course_posts ) ) {
            $lines[] = '## Academy Courses (' . count( $course_posts ) . ' Listed)';
            foreach ( $course_posts as $cp ) {
                $cdesc = wp_html_excerpt( wp_strip_all_tags( (string) ( $cp->post_excerpt ?: $cp->post_content ) ), 140, '...' );
                $lines[] = '- [' . (string) $cp->post_title . '](' . (string) get_permalink( $cp->ID ) . ')' . ( '' !== $cdesc ? ': ' . $cdesc : '' );
            }
            $lines[] = '';
        }

        // Recent High-Signal Research, Tutorials, Reviews & News
        $recent_posts = get_posts( array(
            'post_type'      => array( 'post', 'tutorials', 'cyber', 'device_review', 'device_price', 'tech_news', 'troubleshooting', 'projects', 'code' ),
            'post_status'    => 'publish',
            'posts_per_page' => $is_full ? 150 : 30,
            'orderby'        => 'modified',
            'order'          => 'DESC',
            'no_found_rows'  => true,
        ) );
        if ( ! empty( $recent_posts ) ) {
            $lines[] = '## Recent Verified Guides, News & Benchmarks (' . count( $recent_posts ) . ' Featured)';
            foreach ( $recent_posts as $rp ) {
                $rdesc = wp_html_excerpt( wp_strip_all_tags( (string) ( $rp->post_excerpt ?: $rp->post_content ) ), 130, '...' );
                $lines[] = '- [' . (string) $rp->post_title . '](' . (string) get_permalink( $rp->ID ) . ')' . ( '' !== $rdesc ? ': ' . $rdesc : '' );
            }
            $lines[] = '';
        }

        $tool_slice = $is_full ? $tools : array_slice( $tools, 0, 120, true );
        $lines[]    = '## Verified Interactive Tools Directory (' . count( $tool_slice ) . ' of ' . $count . ' Active)';
        foreach ( $tool_slice as $slug => $t ) {
            $tname   = (string) ( $t['name'] ?? $slug );
            $tdesc   = wp_strip_all_tags( (string) ( $t['short_desc'] ?? 'Browser developer utility' ) );
            $turl    = home_url( '/tools/' . rawurlencode( (string) $slug ) . '/' );
            $lines[] = '- [' . $tname . '](' . $turl . '): ' . $tdesc;
        }
        $cached = implode( "\n", $lines ) . "\n";
        set_transient( $cache_key, $cached, 6 * HOUR_IN_SECONDS );
    }

    if ( ! defined( 'DONOTCACHEPAGE' ) ) {
        define( 'DONOTCACHEPAGE', true );
    }
    status_header( 200 );
    header( 'Content-Type: text/plain; charset=utf-8' );
    header( 'X-Robots-Tag: noindex, follow' );
    header( 'Cache-Control: public, max-age=1800' );
    echo $cached;
    exit;
}, 1 );
