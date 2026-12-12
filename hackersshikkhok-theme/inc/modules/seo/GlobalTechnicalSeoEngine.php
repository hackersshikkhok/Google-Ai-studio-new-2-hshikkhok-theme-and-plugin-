<?php
/**
 * HackersShikkhok — Global Technical SEO & Schema Verification Engine
 *
 * Implements strict Google Rich Result compliant Structured Data:
 * - Device Reviews: Product + Review Schema with ratings, pros/cons, and specs
 * - Device Prices: Product + Offer Schema with BDT currency, variants, and stock
 * - Tech News: Google NewsArticle Schema with publisher, author, and timestamp
 * - Verified Tools (/tools/{slug}/ & /tools/): SoftwareApplication + HowTo + FAQPage + CollectionPage
 * - Community Forum (hs_question): QAPage Schema with acceptedAnswer & suggestedAnswers
 * - Academy Courses (hs_course): Course + EducationalOccupationalCredential
 * - Editorial Articles & Tutorials: TechArticle Schema
 * - Automatic BreadcrumbList schema across all content layers
 * - Valid Canonical & Reciprocal hreflang tags (en-BD, bn-BD, en, x-default)
 *
 * @package HackersShikkhok\Theme\Modules\SEO
 */

declare(strict_types=1);

namespace HackersShikkhok\Theme\Modules\SEO;

use HackersShikkhok\Theme\Modules\LMS\VerifiedCoursesSeed;
use HackersShikkhok\Theme\Modules\Platform\CategoryArchitecture;
use HackersShikkhok\Theme\Modules\Tools\ToolFactory;
use HackersShikkhok\Theme\Modules\Tools\UniversalToolRegistry;
use HackersShikkhok\Theme\Modules\Tools\VerifiedToolsCatalog;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class GlobalTechnicalSeoEngine {

    public static function register(): void {
        add_action( 'init', array( self::class, 'maybe_auto_consolidate_tech_questions' ), 99 );
        add_action( 'template_redirect', array( self::class, 'handle_301_consolidations_and_410_detox' ), 0 );
        add_action( 'template_redirect', array( self::class, 'redirect_legacy_questions_cpt_to_forum' ), 1 );
        add_action( 'pre_get_posts', array( self::class, 'expand_archive_queries_for_cpts' ) );
        add_action( 'wp', array( self::class, 'disable_core_duplicate_robots_tag' ), 99 );
        add_action( 'wp_head', array( self::class, 'render_canonical_and_hreflang' ), 2 );
        add_action( 'wp_head', array( self::class, 'render_meta_and_opengraph' ), 3 );
        add_action( 'wp_head', array( self::class, 'render_google_compliant_schema' ), 4 );
        add_filter( 'document_title_parts', array( self::class, 'optimize_high_intent_search_title' ), 20 );
    }

    /**
     * Prevent WordPress Core wp_robots() from emitting a second competing <meta name="robots"> tag.
     */
    public static function disable_core_duplicate_robots_tag(): void {
        if ( is_admin() || is_feed() || is_trackback() ) {
            return;
        }
        if ( class_exists( __NAMESPACE__ . '\SeoEngine' ) && SeoEngine::has_external_seo_plugin() ) {
            return;
        }
        remove_action( 'wp_head', 'wp_robots', 1 );
        add_filter( 'wp_robots', '__return_empty_array', PHP_INT_MAX );
    }

    /**
     * One-time safe consolidation of legacy `hs_tech_question` posts into `hs_question`.
     */
    public static function maybe_auto_consolidate_tech_questions(): void {
        if ( wp_doing_ajax() || wp_doing_cron() || get_option( 'hs_consolidated_tech_q_v1', false ) ) {
            return;
        }
        self::consolidate_legacy_tech_questions( false );
    }

    /**
     * Migrate legacy `hs_tech_question` posts cleanly to consolidated `hs_question` forum CPT.
     */
    public static function consolidate_legacy_tech_questions( bool $force = false ): int {
        if ( ! $force && get_option( 'hs_consolidated_tech_q_v1', false ) ) {
            return 0;
        }
        $legacy = get_posts( array(
            'post_type'      => 'hs_tech_question',
            'post_status'    => array( 'publish', 'pending', 'draft', 'future', 'private' ),
            'posts_per_page' => 250,
            'no_found_rows'  => true,
        ) );
        $migrated = 0;
        foreach ( $legacy as $lp ) {
            if ( ! $lp instanceof \WP_Post ) {
                continue;
            }
            $pid = (int) $lp->ID;
            if ( '' !== $lp->post_name && '' === (string) get_post_meta( $pid, '_hs_migrated_from_slug', true ) ) {
                update_post_meta( $pid, '_hs_migrated_from_slug', $lp->post_name );
            }
            if ( set_post_type( $pid, 'hs_question' ) ) {
                $migrated++;
                if ( class_exists( CategoryArchitecture::class ) && method_exists( CategoryArchitecture::class, 'auto_assign_full_taxonomy_matrix' ) ) {
                    CategoryArchitecture::auto_assign_full_taxonomy_matrix( $pid );
                }
            }
        }
        update_option( 'hs_consolidated_tech_q_v1', 1, false );
        if ( $migrated > 0 && class_exists( MultilingualSitemapEngine::class ) ) {
            MultilingualSitemapEngine::invalidate_sitemap_cache();
        }
        return $migrated;
    }

    /**
     * Redirect legacy `/questions/{slug}/` & `/questions/` URLs to consolidated `/forum/` Q&A cleanly with 301.
     */
    public static function redirect_legacy_questions_cpt_to_forum(): void {
        if ( is_admin() || wp_doing_ajax() || wp_doing_cron() ) {
            return;
        }
        $req_uri = isset( $_SERVER['REQUEST_URI'] ) ? sanitize_text_field( wp_unslash( (string) $_SERVER['REQUEST_URI'] ) ) : '';
        $path    = trim( (string) wp_parse_url( $req_uri, PHP_URL_PATH ), '/' );
        if ( '' === $path ) {
            return;
        }
        if ( preg_match( '#^questions/([^/]+)$#', $path, $m ) ) {
            $slug  = sanitize_title( $m[1] );
            $match = get_posts( array(
                'post_type'      => 'hs_question',
                'post_status'    => 'publish',
                'posts_per_page' => 1,
                'fields'         => 'ids',
                'meta_key'       => '_hs_migrated_from_slug',
                'meta_value'     => $slug,
                'no_found_rows'  => true,
            ) );
            if ( empty( $match ) ) {
                $by_name = get_page_by_path( $slug, OBJECT, 'hs_question' );
                if ( $by_name instanceof \WP_Post && 'publish' === $by_name->post_status ) {
                    $match = array( (int) $by_name->ID );
                }
            }
            $target = ! empty( $match[0] ) ? (string) get_permalink( (int) $match[0] ) : home_url( '/forum/' );
            wp_safe_redirect( $target ?: home_url( '/forum/' ), 301 );
            exit;
        }
        if ( 'questions' === $path ) {
            wp_safe_redirect( home_url( '/forum/' ), 301 );
            exit;
        }
    }

    /**
     * GSC Index Detox: consolidate duplicate query/legacy URLs with 301 and return 410 Gone for dead/quarantined URLs.
     */
    public static function handle_301_consolidations_and_410_detox(): void {
        if ( is_admin() || wp_doing_ajax() || wp_doing_cron() ) {
            return;
        }

        $req_uri = isset( $_SERVER['REQUEST_URI'] ) ? sanitize_text_field( wp_unslash( (string) $_SERVER['REQUEST_URI'] ) ) : '';
        $path    = trim( (string) wp_parse_url( $req_uri, PHP_URL_PATH ), '/' );

        // 1. `/tools/?tool={slug}` -> 301 `/tools/{slug}/` if verified, else 410 Gone
        if ( isset( $_GET['tool'] ) && '' !== trim( (string) $_GET['tool'] ) ) {
            $slug     = sanitize_key( wp_unslash( (string) $_GET['tool'] ) );
            $verified = class_exists( UniversalToolRegistry::class ) ? UniversalToolRegistry::get_verified_tools() : array();
            if ( '' !== $slug && isset( $verified[ $slug ] ) ) {
                wp_safe_redirect( home_url( '/tools/' . rawurlencode( $slug ) . '/' ), 301 );
                exit;
            }
            self::send_410_gone( 'This legacy tool URL has been retired.' );
        }

        // 2. Quarantined `/tools/{slug}/` that does not belong to VerifiedToolsCatalog
        if ( preg_match( '#^tools/([^/]+)$#', $path, $tm ) && ! in_array( $tm[1], array( 'trending', 'popular', 'latest', 'category' ), true ) ) {
            $tool_ctx = self::resolve_active_tool_context();
            if ( ! empty( $tool_ctx['is_quarantined'] ) ) {
                self::send_410_gone( 'This deprecated tool route is no longer active.' );
            }
        }

        // 3. `/forum-questions/*` -> 301 `/forum/*`
        if ( 'forum-questions' === $path || str_starts_with( $path, 'forum-questions/' ) ) {
            $sub = trim( substr( $path, strlen( 'forum-questions' ) ), '/' );
            $dst = '' !== $sub ? home_url( '/forum/' . $sub . '/' ) : home_url( '/forum/' );
            wp_safe_redirect( $dst, 301 );
            exit;
        }

        // 4. `/faculty/{slug}/` -> 301 `/courses/faculty/{slug}/`
        if ( preg_match( '#^faculty/([^/]+)$#', $path, $fm ) ) {
            wp_safe_redirect( home_url( '/courses/faculty/' . rawurlencode( sanitize_title( $fm[1] ) ) . '/' ), 301 );
            exit;
        }

        // 5. `/academy/?course_id=` or `/academy/?faculty=` -> 301 canonical course/faculty URL
        if ( 'academy' === $path || is_page( 'academy' ) ) {
            if ( ! empty( $_GET['course_id'] ) || ! empty( $_GET['faculty'] ) ) {
                $target = self::resolve_academy_or_query_canonical();
                if ( '' !== $target ) {
                    wp_safe_redirect( $target, 301 );
                    exit;
                }
            }
        }

        // 6. Legacy duplicate static pages consolidation
        $static_redirects = array(
            'privacy-policy'   => '/privacy/',
            'terms-of-service' => '/terms/',
            'dmca-policy'      => '/dmca/',
            'about'            => '/about-us/',
            'contact'          => '/contact-us/',
            'cookies'          => '/cookie-policy/',
            'help-center'      => '/services/',
            'help'             => '/services/',
            'sitemap-hub'      => '/sitemap/',
        );
        if ( isset( $static_redirects[ $path ] ) ) {
            wp_safe_redirect( home_url( $static_redirects[ $path ] ), 301 );
            exit;
        }

        // 7. Attachment pages & empty `/uncategorized/` consolidation
        if ( is_attachment() ) {
            $parent_id = (int) wp_get_post_parent_id( (int) get_queried_object_id() );
            $dest      = $parent_id > 0 ? (string) get_permalink( $parent_id ) : home_url( '/' );
            wp_safe_redirect( $dest ?: home_url( '/' ), 301 );
            exit;
        }
        if ( is_category( 'uncategorized' ) && ! have_posts() ) {
            wp_safe_redirect( home_url( '/categories/' ), 301 );
            exit;
        }

        // 8. Date-cloned 404 URLs (e.g. `-2026-11-18`) & legacy `/sample-page/` -> 410 Gone
        if ( 'sample-page' === $path || str_contains( $path, 'wp-includes/php-ai-client' ) ) {
            self::send_410_gone( 'This resource has been permanently removed.' );
        }
        if ( is_404() && preg_match( '#-\d{4}-\d{2}-\d{2}(?:-\d+)?$#', $path ) ) {
            self::send_410_gone( 'Duplicate dated archive URL permanently retired.' );
        }
    }

    private static function send_410_gone( string $message ): void {
        status_header( 410 );
        nocache_headers();
        if ( ! headers_sent() ) {
            header( 'X-Robots-Tag: noindex, noarchive, nosnippet' );
            header( 'Content-Type: text/plain; charset=utf-8' );
        }
        echo '410 Gone — ' . esc_html( $message );
        exit;
    }

    /**
     * Include custom post types on author, category, tag, and hs_topic archives so links never return empty Soft-404s.
     */
    public static function expand_archive_queries_for_cpts( \WP_Query $query ): void {
        if ( is_admin() || ! $query->is_main_query() ) {
            return;
        }
        if ( $query->is_author() || $query->is_category() || $query->is_tag() || $query->is_tax( 'hs_topic' ) ) {
            $pt = $query->get( 'post_type' );
            if ( empty( $pt ) || 'post' === $pt ) {
                $query->set( 'post_type', array(
                    'post',
                    'tutorials',
                    'code',
                    'projects',
                    'cyber',
                    'troubleshooting',
                    'device_review',
                    'device_price',
                    'tech_news',
                    'hs_course',
                    'hs_question',
                    'hs_video',
                    'hs_resource',
                    'hs_cyber_lab',
                    'hs_elite_challenge',
                ) );
            }
        }
    }

    /**
     * Resolve whether current request targets a dedicated tool workspace, Tools Hub, or quarantined slug.
     *
     * @return array{is_hub:bool,is_single_tool:bool,is_quarantined:bool,slug:string,tool:array<string,mixed>|null,url:string}
     */
    private static function resolve_active_tool_context(): array {
        $ctx = array(
            'is_hub'         => false,
            'is_single_tool' => false,
            'is_quarantined' => false,
            'hub_view'       => '',
            'hub_cat'        => '',
            'slug'           => '',
            'tool'           => null,
            'url'            => '',
        );

        $uri_path = '';
        if ( isset( $_SERVER['REQUEST_URI'] ) ) {
            $uri_path = trim( (string) wp_parse_url( sanitize_text_field( wp_unslash( (string) $_SERVER['REQUEST_URI'] ) ), PHP_URL_PATH ), '/' );
        }

        // Check Tools sub-views (/tools/trending|popular|latest/) & category routes (/tools/category/{slug}/)
        $hub_view = sanitize_key( (string) get_query_var( 'hs_tools_view' ) );
        $hub_cat  = sanitize_key( (string) get_query_var( 'hs_tools_cat' ) );
        if ( '' === $hub_cat && isset( $_GET['cat'] ) && ( 'tools' === $uri_path || is_post_type_archive( 'tools' ) ) ) {
            $hub_cat = sanitize_key( wp_unslash( (string) $_GET['cat'] ) );
        }
        if ( '' === $hub_view && preg_match( '#^tools/(trending|popular|latest)$#', $uri_path, $tvm ) ) {
            $hub_view = sanitize_key( (string) $tvm[1] );
        }
        if ( '' === $hub_cat && preg_match( '#^tools/category/([^/]+)$#', $uri_path, $tcm ) ) {
            $hub_cat = sanitize_key( (string) $tcm[1] );
        }
        if ( '' !== $hub_view ) {
            $ctx['is_hub']   = true;
            $ctx['hub_view'] = $hub_view;
            $ctx['url']      = home_url( '/tools/' . $hub_view . '/' );
            return $ctx;
        }
        if ( '' !== $hub_cat ) {
            $ctx['is_hub']  = true;
            $ctx['hub_cat'] = $hub_cat;
            $ctx['url']     = home_url( '/tools/category/' . rawurlencode( $hub_cat ) . '/' );
            return $ctx;
        }

        $requested_slug = sanitize_key( (string) get_query_var( 'hs_tool' ) );
        if ( '' === $requested_slug && isset( $_GET['tool'] ) ) {
            $requested_slug = sanitize_key( wp_unslash( (string) $_GET['tool'] ) );
        }
        if ( '' === $requested_slug && preg_match( '#^tools/([^/]+)$#', $uri_path, $m ) ) {
            if ( ! in_array( $m[1], array( 'trending', 'popular', 'latest', 'category' ), true ) ) {
                $requested_slug = sanitize_key( (string) $m[1] );
            }
        }
        if ( '' === $requested_slug && is_singular( 'tools' ) ) {
            $requested_slug = sanitize_key( (string) get_post_field( 'post_name', get_the_ID() ) );
        }

        if ( '' !== $requested_slug ) {
            $verified = class_exists( UniversalToolRegistry::class )
                ? UniversalToolRegistry::get_verified_tools()
                : array();
            if ( isset( $verified[ $requested_slug ] ) ) {
                $ctx['is_single_tool'] = true;
                $ctx['slug']           = $requested_slug;
                $ctx['tool']           = $verified[ $requested_slug ];
                $ctx['url']            = home_url( '/tools/' . rawurlencode( $requested_slug ) . '/' );
                return $ctx;
            }
            foreach ( $verified as $vt ) {
                $vid = (string) ( $vt['id'] ?? '' );
                if ( $vid === $requested_slug || sanitize_title( (string) ( $vt['name'] ?? '' ) ) === $requested_slug ) {
                    $ctx['is_single_tool'] = true;
                    $ctx['slug']           = $vid;
                    $ctx['tool']           = $vt;
                    $ctx['url']            = home_url( '/tools/' . rawurlencode( $vid ) . '/' );
                    return $ctx;
                }
            }
            if ( is_singular( 'tools' ) ) {
                $pid  = (int) get_the_ID();
                $name = (string) get_the_title( $pid );
                $desc = wp_strip_all_tags( (string) get_the_excerpt( $pid ) );
                $ctx['is_single_tool'] = true;
                $ctx['slug']           = $requested_slug;
                $ctx['tool']           = array(
                    'id'         => $requested_slug,
                    'name'       => $name,
                    'short_desc' => $desc ?: 'In-browser engineering utility by HackersShikkhok.',
                    'category'   => (string) ( get_post_meta( $pid, '_hs_tool_category', true ) ?: 'Developer Utilities' ),
                );
                $ctx['url'] = home_url( '/tools/' . rawurlencode( $requested_slug ) . '/' );
                return $ctx;
            }
            $ctx['is_quarantined'] = true;
            $ctx['slug']           = $requested_slug;
            $ctx['url']            = home_url( '/tools/' );
            return $ctx;
        }

        if ( 'tools' === $uri_path || 'tools-lab' === $uri_path || is_post_type_archive( 'tools' ) || is_page( array( 'tools', 'tools-lab' ) ) ) {
            $ctx['is_hub'] = true;
            $ctx['url']    = home_url( '/tools/' );
        }

        return $ctx;
    }

    /**
     * Resolve canonical URL override for Academy course_id/faculty query links so /academy/?course_id= consolidates to /courses/{slug}/.
     */
    private static function resolve_academy_or_query_canonical(): string {
        $req_path = trim( (string) ( $GLOBALS['wp']->request ?? '' ), '/' );
        if ( 'academy' === $req_path || is_page( 'academy' ) ) {
            if ( ! empty( $_GET['course_id'] ) ) {
                $cslug = sanitize_title( wp_unslash( (string) $_GET['course_id'] ) );
                if ( '' !== $cslug ) {
                    $matches = get_posts( array(
                        'post_type'      => 'hs_course',
                        'post_status'    => 'publish',
                        'posts_per_page' => 1,
                        'fields'         => 'ids',
                        'meta_key'       => '_hs_course_slug_id',
                        'meta_value'     => $cslug,
                        'no_found_rows'  => true,
                    ) );
                    if ( empty( $matches ) ) {
                        $by_name = get_page_by_path( $cslug, OBJECT, 'hs_course' );
                        if ( $by_name instanceof \WP_Post && 'publish' === $by_name->post_status ) {
                            $matches = array( (int) $by_name->ID );
                        }
                    }
                    if ( ! empty( $matches[0] ) ) {
                        $p = get_permalink( (int) $matches[0] );
                        if ( $p ) {
                            return (string) $p;
                        }
                    }
                    return home_url( '/courses/' . rawurlencode( $cslug ) . '/' );
                }
            }
            if ( ! empty( $_GET['faculty'] ) ) {
                $fac = sanitize_key( wp_unslash( (string) $_GET['faculty'] ) );
                if ( '' !== $fac ) {
                    return home_url( '/courses/faculty/' . rawurlencode( $fac ) . '/' );
                }
            }
        }
        return '';
    }

    /**
     * Render verified canonical, robots, Google Search Console verification, and valid hreflang tags.
     */
    public static function render_canonical_and_hreflang(): void {
        if ( is_admin() || is_feed() || is_trackback() ) {
            return;
        }
        if ( class_exists( __NAMESPACE__ . '\SeoEngine' ) && SeoEngine::has_external_seo_plugin() ) {
            return;
        }

        $post_id  = is_singular() ? (int) get_the_ID() : 0;
        $tool_ctx = self::resolve_active_tool_context();

        $req_uri_path = isset( $_SERVER['REQUEST_URI'] )
            ? trim( (string) wp_parse_url( sanitize_text_field( wp_unslash( (string) $_SERVER['REQUEST_URI'] ) ), PHP_URL_PATH ), '/' )
            : trim( (string) ( $GLOBALS['wp']->request ?? '' ), '/' );
        $private_virtual_slugs = array(
            'dashboard', 'messages', 'notifications', 'auth', 'login', 'register',
            'withdraw', 'cashout', 'new-post', 'add-new-post', 'post-new',
            'profile', 'my-profile', 'balance', 'wallet', 'my-balance',
            'cyber-command', 'verify-email', 'tools-lab', 'desktop',
            'app-maker', 'app-studio', 'academy', 'sample-page', 'explore',
            'platform-center', 'center', 'centers',
        );
        $is_private_virtual = in_array( $req_uri_path, $private_virtual_slugs, true )
            || str_starts_with( $req_uri_path, 'auth/' )
            || str_starts_with( $req_uri_path, 'cyber-command/' );

        $is_private = is_search()
            || is_404()
            || is_attachment()
            || is_paged()
            || is_date()
            || is_category( 'uncategorized' )
            || $is_private_virtual
            || is_singular( array( 'hs_platform_center', 'hs_generated_app', 'hs_tech_question' ) )
            || is_post_type_archive( array( 'hs_platform_center', 'hs_generated_app', 'hs_tech_question' ) )
            || is_page( $private_virtual_slugs );
        $noindex    = $post_id ? ( '1' === (string) get_post_meta( $post_id, '_hs_seo_noindex', true ) ) : false;

        $has_filter_qs = isset( $_GET['s'] )
            || isset( $_GET['qcat'] )
            || isset( $_GET['qq'] )
            || isset( $_GET['tab'] )
            || isset( $_GET['sort'] )
            || isset( $_GET['action'] )
            || isset( $_GET['course_id'] )
            || isset( $_GET['tool'] )
            || isset( $_GET['hs_preview'] )
            || isset( $_GET['replytocom'] )
            || isset( $_GET['tier'] )
            || ( is_page( 'academy' ) && isset( $_GET['faculty'] ) )
            || ( is_post_type_archive( 'tools' ) && isset( $_GET['cat'] ) );

        $is_empty_archive = ( is_author() || is_category() || is_tag() || is_tax() || is_date() ) && ! have_posts();

        $is_untranslated_prefix = false;
        $req_lang_var           = sanitize_key( (string) get_query_var( 'hs_lang' ) );
        if ( '' !== $req_lang_var && 'bn' !== $req_lang_var && $post_id > 0 && class_exists( TranslationLedger::class ) ) {
            if ( method_exists( TranslationLedger::class, 'has_post_translation' ) && ! TranslationLedger::has_post_translation( $post_id, $req_lang_var ) ) {
                $is_untranslated_prefix = true;
            }
        }

        if ( $noindex || $is_private || $tool_ctx['is_quarantined'] || $has_filter_qs || $is_empty_archive || $is_untranslated_prefix ) {
            echo '<meta name="robots" content="noindex, follow, noarchive" />' . "\n";
            if ( $noindex || is_404() ) {
                return;
            }
        } else {
            echo '<meta name="robots" content="index, follow, max-image-preview:large, max-video-preview:-1, max-snippet:-1" />' . "\n";
        }

        $current_url = self::resolve_academy_or_query_canonical();
        if ( '' === $current_url ) {
            if ( $tool_ctx['is_single_tool'] || $tool_ctx['is_hub'] ) {
                $current_url = $tool_ctx['url'];
            } else {
                $req_path    = trim( (string) ( $GLOBALS['wp']->request ?? '' ), '/' );
                $current_url = '' !== $req_path ? home_url( '/' . $req_path . '/' ) : home_url( '/' );
                if ( $post_id ) {
                    $custom_canonical = get_post_meta( $post_id, '_hs_seo_canonical_url', true );
                    if ( ! empty( $custom_canonical ) ) {
                        $current_url = (string) $custom_canonical;
                    } else {
                        $permalink = get_permalink( $post_id );
                        if ( $permalink ) {
                            $current_url = (string) $permalink;
                        }
                    }
                }
            }
        }

        echo '<link rel="canonical" href="' . esc_url( $current_url ) . '" />' . "\n";

        if ( is_singular() && $post_id && class_exists( TranslationLedger::class ) ) {
            $alternates = TranslationLedger::get_translation_alternates( $post_id );
            if ( ! empty( $alternates ) ) {
                foreach ( $alternates as $lang => $url ) {
                    $hreflang_code = TranslationLedger::SUPPORTED_LANGUAGES[ $lang ]['locale'] ?? $lang;
                    $rfc_code      = str_replace( '_', '-', $hreflang_code );
                    echo '<link rel="alternate" hreflang="' . esc_attr( $rfc_code ) . '" href="' . esc_url( $url ) . '" />' . "\n";
                }
                $x_default = $alternates['en'] ?? ( $alternates['bn'] ?? $current_url );
                echo '<link rel="alternate" hreflang="x-default" href="' . esc_url( $x_default ) . '" />' . "\n";
                return;
            }
        }

        $lang_code = self::detect_content_language( $post_id );
        $rfc_lang  = ( 'bn' === $lang_code ) ? 'bn-BD' : 'en';
        echo '<link rel="alternate" hreflang="' . esc_attr( $rfc_lang ) . '" href="' . esc_url( $current_url ) . '" />' . "\n";
        echo '<link rel="alternate" hreflang="x-default" href="' . esc_url( $current_url ) . '" />' . "\n";
    }

    /**
     * Render Google Rich-Result compliant JSON-LD schemas (Single Unified @graph in `<head>`).
     */
    public static function render_google_compliant_schema(): void {
        if ( is_admin() || is_feed() || is_trackback() ) {
            return;
        }
        if ( class_exists( __NAMESPACE__ . '\SeoEngine' ) && SeoEngine::has_external_seo_plugin() ) {
            return;
        }

        $site_url   = home_url( '/' );
        $logo_obj   = class_exists( SocialShareImageEngine::class )
            ? SocialShareImageEngine::get_brand_logo_object()
            : array(
                'url'    => $site_url . 'wp-content/themes/hackersshikkhok-theme/assets/images/icon-512x512.png',
                'width'  => 512,
                'height' => 512,
                'mime'   => 'image/png',
            );
        $logo_url   = (string) $logo_obj['url'];
        $og_default = class_exists( SocialShareImageEngine::class )
            ? SocialShareImageEngine::get_default_brand_og_url()
            : $site_url . 'wp-content/themes/hackersshikkhok-theme/assets/images/og-preview.png';
        $tool_ctx   = self::resolve_active_tool_context();
        $post_id    = is_singular() ? (int) get_the_ID() : 0;

        $org_id        = $site_url . '#organization';
        $website_id    = $site_url . '#website';
        $current_url   = self::resolve_current_canonical_url( $tool_ctx, $post_id, $site_url );
        $webpage_id    = $current_url . '#webpage';
        $breadcrumb_id = $current_url . '#breadcrumb';

        $graph = array();

        // 1. Organization Node
        $graph[] = array(
            '@type'         => 'Organization',
            '@id'           => $org_id,
            'name'          => 'HackersShikkhok',
            'alternateName' => 'HackersShikkhok Cybersecurity Academy & Developer Tools',
            'url'           => $site_url,
            'logo'          => self::build_licensed_image_object(
                $logo_url,
                (int) ( $logo_obj['width'] ?? 512 ),
                (int) ( $logo_obj['height'] ?? 512 ),
                'HackersShikkhok Official Logo',
                $site_url . '#logo',
                (string) ( $logo_obj['mime'] ?? 'image/png' )
            ),
            'image'         => array( '@id' => $site_url . '#logo' ),
            'sameAs'        => array(
                'https://youtube.com/@HackersShikkhok',
                'https://github.com/HackersShikkhok',
                'https://facebook.com/HackersShikkhokOfficial',
            ),
            'contactPoint'         => array(
                '@type'       => 'ContactPoint',
                'email'       => 'hshikkhok@gmail.com',
                'contactType' => 'customer support',
            ),
            'publishingPrinciples' => $site_url . 'editorial-guidelines/',
            'ethicsPolicy'         => $site_url . 'disclaimer/',
            'correctionsPolicy'    => $site_url . 'editorial-guidelines/#corrections',
        );

        // 2. WebSite Node with SearchAction
        $graph[] = array(
            '@type'           => 'WebSite',
            '@id'             => $website_id,
            'url'             => $site_url,
            'name'            => 'HackersShikkhok',
            'inLanguage'      => array( 'en', 'bn' ),
            'publisher'       => array( '@id' => $org_id ),
            'potentialAction' => array(
                '@type'       => 'SearchAction',
                'target'      => array(
                    '@type'       => 'EntryPoint',
                    'urlTemplate' => $site_url . '?s={search_term_string}',
                ),
                'query-input' => 'required name=search_term_string',
            ),
        );

        // 3. BreadcrumbList Node
        $breadcrumbs = self::build_breadcrumbs_schema( $tool_ctx, $breadcrumb_id );
        if ( ! empty( $breadcrumbs ) ) {
            unset( $breadcrumbs['@context'] );
            $graph[] = $breadcrumbs;
        }

        // 4. WebPage / CollectionPage / AboutPage / ContactPage Node
        $webpage_type = 'WebPage';
        if ( is_page( 'about-us' ) ) {
            $webpage_type = 'AboutPage';
        } elseif ( is_page( 'contact-us' ) ) {
            $webpage_type = 'ContactPage';
        } elseif ( ! empty( $tool_ctx['is_hub'] ) || is_front_page() || is_home() || is_archive() || is_category() || is_tag() || is_tax() || '' !== sanitize_key( (string) get_query_var( 'hs_faculty_slug' ) ) ) {
            $webpage_type = 'CollectionPage';
        }

        $webpage_node = array(
            '@type'      => $webpage_type,
            '@id'        => $webpage_id,
            'url'        => $current_url,
            'name'       => wp_get_document_title(),
            'isPartOf'   => array( '@id' => $website_id ),
            'inLanguage' => self::detect_content_language( $post_id ),
        );
        if ( ! empty( $breadcrumbs ) ) {
            $webpage_node['breadcrumb'] = array( '@id' => $breadcrumb_id );
        }
        if ( 'AboutPage' === $webpage_type || 'ContactPage' === $webpage_type ) {
            $webpage_node['mainEntity'] = array( '@id' => $org_id );
        }
        if ( $post_id ) {
            $webpage_node['datePublished'] = get_the_date( 'c', $post_id );
            $webpage_node['dateModified']  = get_the_modified_date( 'c', $post_id );
        }

        // 5. Device Review: Product + Review Schema (+ verified real Offer if linked price exists)
        if ( is_singular( 'device_review' ) && $post_id ) {
            $device_name = (string) ( get_post_meta( $post_id, '_hs_device_name', true ) ?: get_the_title( $post_id ) );
            $verdict     = (string) ( get_post_meta( $post_id, '_hs_review_verdict', true ) ?: wp_strip_all_tags( get_the_excerpt( $post_id ) ) );
            $score       = (float) ( get_post_meta( $post_id, '_hs_score_overall', true ) ?: 8.8 );
            $pros_raw    = (string) get_post_meta( $post_id, '_hs_review_pros', true );
            $cons_raw    = (string) get_post_meta( $post_id, '_hs_review_cons', true );

            $pros_items = array_values( array_filter( array_map( 'trim', explode( "\n", $pros_raw ) ) ) );
            $cons_items = array_values( array_filter( array_map( 'trim', explode( "\n", $cons_raw ) ) ) );

            $brands     = get_the_terms( $post_id, 'device_brand' );
            $brand_name = ( ! empty( $brands ) && ! is_wp_error( $brands ) ) ? (string) $brands[0]->name : 'Technology';
            $author_id  = (int) get_post_field( 'post_author', $post_id );
            $img_obj    = self::resolve_post_image_object( $post_id, $og_default );
            $product_id = $current_url . '#product';

            $review_node = array(
                '@type'         => 'Review',
                '@id'           => $current_url . '#review',
                'name'          => get_the_title( $post_id ),
                'reviewRating'  => array(
                    '@type'       => 'Rating',
                    'ratingValue' => number_format( max( 1.0, min( 10.0, $score ) ), 1, '.', '' ),
                    'bestRating'  => '10',
                    'worstRating' => '1',
                ),
                'author'        => self::resolve_person_node( $author_id, 'HackersShikkhok Editorial Team', $site_url ),
                'publisher'     => array( '@id' => $org_id ),
                'datePublished' => get_the_date( 'c', $post_id ),
                'dateModified'  => get_the_modified_date( 'c', $post_id ),
                'reviewBody'    => $verdict ?: wp_strip_all_tags( get_the_content( null, false, $post_id ) ),
            );
            $rev_reviewer_id = (int) get_post_meta( $post_id, '_hs_technical_reviewer_id', true );
            if ( $rev_reviewer_id > 0 ) {
                $review_node['reviewedBy'] = self::resolve_person_node( $rev_reviewer_id, 'Senior Hardware Reviewer', $site_url );
            }
            if ( ! empty( $pros_items ) ) {
                $review_node['positiveNotes'] = array(
                    '@type'           => 'ItemList',
                    'itemListElement' => array_map(
                        static fn( string $text, int $idx ): array => array( '@type' => 'ListItem', 'position' => $idx + 1, 'name' => $text ),
                        $pros_items,
                        array_keys( $pros_items )
                    ),
                );
            }
            if ( ! empty( $cons_items ) ) {
                $review_node['negativeNotes'] = array(
                    '@type'           => 'ItemList',
                    'itemListElement' => array_map(
                        static fn( string $text, int $idx ): array => array( '@type' => 'ListItem', 'position' => $idx + 1, 'name' => $text ),
                        $cons_items,
                        array_keys( $cons_items )
                    ),
                );
            }

            $product_schema = array(
                '@type'       => 'Product',
                '@id'         => $product_id,
                'name'        => $device_name,
                'brand'       => array( '@type' => 'Brand', 'name' => $brand_name ),
                'category'    => self::resolve_article_section( $post_id, 'Consumer Electronics' ),
                'description' => $verdict ?: "In-depth technical review of {$device_name} by HackersShikkhok.",
                'image'       => array( $img_obj['url'] ),
                'url'         => $current_url,
                'review'      => $review_node,
            );

            // Attach genuine BDT Offer only when real pricing exists on review or matching device_price post
            $linked_price_id  = (int) get_post_meta( $post_id, '_hs_related_price_id', true );
            $review_bdt_raw   = (string) get_post_meta( $post_id, '_hs_price_bdt', true );
            $clean_rev_price  = (int) ( preg_replace( '/[^0-9]/', '', $review_bdt_raw ) ?: '0' );
            if ( $clean_rev_price <= 0 && '' !== $device_name ) {
                if ( $linked_price_id <= 0 ) {
                    $price_posts = get_posts( array(
                        'post_type'      => 'device_price',
                        'post_status'    => 'publish',
                        'posts_per_page' => 1,
                        'fields'         => 'ids',
                        'meta_key'       => '_hs_price_device_name',
                        'meta_value'     => $device_name,
                        'no_found_rows'  => true,
                    ) );
                    if ( ! empty( $price_posts[0] ) ) {
                        $linked_price_id = (int) $price_posts[0];
                    }
                }
                if ( $linked_price_id > 0 && 'publish' === get_post_status( $linked_price_id ) ) {
                    $clean_rev_price = (int) ( preg_replace( '/[^0-9]/', '', (string) get_post_meta( $linked_price_id, '_hs_price_bdt', true ) ) ?: '0' );
                }
            }
            if ( $clean_rev_price > 0 ) {
                $offer_url                = $linked_price_id > 0 ? ( (string) get_permalink( $linked_price_id ) ?: $current_url ) : $current_url;
                $product_schema['offers'] = array(
                    '@type'           => 'Offer',
                    'price'           => (string) $clean_rev_price,
                    'priceCurrency'   => 'BDT',
                    'priceValidUntil' => gmdate( 'Y-m-d', strtotime( '+30 days' ) ),
                    'availability'    => 'https://schema.org/InStock',
                    'itemCondition'   => 'https://schema.org/NewCondition',
                    'url'             => $offer_url,
                );
            }

            $graph[]                    = $product_schema;
            $webpage_node['mainEntity'] = array( '@id' => $product_id );
        }

        // 6. Device Price: Product + Offer Schema
        elseif ( is_singular( 'device_price' ) && $post_id ) {
            $device_name   = (string) ( get_post_meta( $post_id, '_hs_price_device_name', true ) ?: get_the_title( $post_id ) );
            $raw_bdt       = (string) get_post_meta( $post_id, '_hs_price_bdt', true );
            $clean_price   = preg_replace( '/[^0-9]/', '', $raw_bdt ) ?: '0';
            $availability  = (string) get_post_meta( $post_id, '_hs_price_availability', true );
            $verified_date = (string) ( get_post_meta( $post_id, '_hs_price_last_verified', true ) ?: current_time( 'Y-m-d' ) );
            $source_note   = (string) ( get_post_meta( $post_id, '_hs_price_source', true ) ?: 'Official Brand Retail Outlets' );
            $quick_specs   = (string) get_post_meta( $post_id, '_hs_price_quick_specs', true );

            $brands       = get_the_terms( $post_id, 'device_brand' );
            $brand_name   = ( ! empty( $brands ) && ! is_wp_error( $brands ) ) ? (string) $brands[0]->name : 'Technology';
            $stock_schema = ( false !== stripos( $availability, 'out of stock' ) ) ? 'https://schema.org/OutOfStock' : 'https://schema.org/InStock';
            $img_obj      = self::resolve_post_image_object( $post_id, $og_default );
            $product_id   = $current_url . '#product';

            $price_product = array(
                '@type'       => 'Product',
                '@id'         => $product_id,
                'name'        => $device_name . ' Price in Bangladesh',
                'brand'       => array( '@type' => 'Brand', 'name' => $brand_name ),
                'category'    => self::resolve_article_section( $post_id, 'Device Pricing' ),
                'description' => $quick_specs ?: "Verified price for {$device_name} in Bangladesh.",
                'image'       => array( $img_obj['url'] ),
                'url'         => $current_url,
            );
            if ( (int) $clean_price > 0 ) {
                $price_product['offers'] = array(
                    '@type'           => 'Offer',
                    'price'           => $clean_price,
                    'priceCurrency'   => 'BDT',
                    'priceValidUntil' => gmdate( 'Y-m-d', strtotime( '+30 days' ) ),
                    'availability'    => $stock_schema,
                    'itemCondition'   => 'https://schema.org/NewCondition',
                    'url'             => $current_url,
                    'seller'          => array( '@type' => 'Organization', 'name' => $source_note ),
                    'description'     => "Verified price: {$raw_bdt} as of {$verified_date} via {$source_note}.",
                );
            }

            $graph[]                    = $price_product;
            $webpage_node['mainEntity'] = array( '@id' => $product_id );
        }

        // 7. Tech News: NewsArticle Schema
        elseif ( is_singular( 'tech_news' ) && $post_id ) {
            $headline    = (string) ( get_post_meta( $post_id, '_hs_news_headline', true ) ?: get_the_title( $post_id ) );
            $subheadline = (string) ( get_post_meta( $post_id, '_hs_news_subheadline', true ) ?: wp_strip_all_tags( get_the_excerpt( $post_id ) ) );
            $author_id   = (int) get_post_field( 'post_author', $post_id );
            $img_obj     = self::resolve_post_image_object( $post_id, $og_default );
            $news_id     = $current_url . '#newsarticle';

            $news_raw_body = (string) get_post_field( 'post_content', $post_id );
            $news_node = array(
                '@type'               => 'NewsArticle',
                '@id'                 => $news_id,
                'headline'            => wp_html_excerpt( $headline, 110, '' ),
                'description'         => $subheadline ?: $headline,
                'image'               => array( $img_obj ),
                'datePublished'       => get_the_date( 'c', $post_id ),
                'dateModified'        => get_the_modified_date( 'c', $post_id ),
                'articleSection'      => self::resolve_article_section( $post_id, 'Tech News' ),
                'wordCount'           => str_word_count( wp_strip_all_tags( $news_raw_body ) ),
                'inLanguage'          => self::detect_content_language( $post_id ),
                'isAccessibleForFree' => true,
                'mainEntityOfPage'    => array( '@id' => $webpage_id ),
                'author'              => self::resolve_person_node( $author_id, 'HackersShikkhok Tech Intelligence', $site_url ),
                'publisher'           => array( '@id' => $org_id ),
                'speakable'           => array(
                    '@type'       => 'SpeakableSpecification',
                    'cssSelector' => array( '.hs-art-verdict', '.hs-art-hero-lead', '.hs-article-lead', '.hs-news-summary' ),
                ),
            );
            $news_citations = self::extract_verified_citations_from_html( $news_raw_body );
            if ( ! empty( $news_citations ) ) {
                $news_node['citation'] = $news_citations;
            }
            $news_reviewer_id = (int) get_post_meta( $post_id, '_hs_technical_reviewer_id', true );
            if ( $news_reviewer_id > 0 ) {
                $news_node['reviewedBy'] = self::resolve_person_node( $news_reviewer_id, 'Senior Newsroom Editor', $site_url );
            }
            $graph[]                    = $news_node;
            $webpage_node['mainEntity'] = array( '@id' => $news_id );

            $news_faq = self::extract_faq_schema_from_html( $news_raw_body, $current_url );
            if ( null !== $news_faq ) {
                $graph[] = $news_faq;
            }
        }

        // 8A. Single Dedicated Tool Schema (SoftwareApplication + HowTo + FAQPage)
        elseif ( ! empty( $tool_ctx['is_single_tool'] ) && ! empty( $tool_ctx['tool'] ) ) {
            $tool       = $tool_ctx['tool'];
            $tool_slug  = (string) $tool_ctx['slug'];
            $tool_name  = (string) ( $tool['name'] ?? 'Developer Tool' );
            $tool_desc  = (string) ( $tool['short_desc'] ?? 'Privacy-first browser tool by HackersShikkhok.' );
            $docs       = VerifiedToolsCatalog::get_tool_documentation( $tool );
            $svg_banner = class_exists( SocialShareImageEngine::class )
                ? SocialShareImageEngine::get_tool_banner_url( $tool_slug )
                : home_url( '/wp-json/hackersshikkhok/v1/tools/banner/' . sanitize_key( $tool_slug ) );
            $rev        = class_exists( ToolFactory::class ) ? ToolFactory::get_tool_reviews( $tool_slug ) : array( 'avg_rating' => 0, 'review_count' => 0 );
            $app_id     = $tool_ctx['url'] . '#software';

            $aliases_list = ! empty( $docs['aliases'] ) && is_array( $docs['aliases'] )
                ? array_values( array_slice( array_filter( array_map( 'strval', $docs['aliases'] ) ), 0, 6 ) )
                : array();
            $raw_kw_str   = (string) ( $tool['keywords'] ?? '' );
            $kw_merged    = trim( $raw_kw_str . ( ! empty( $aliases_list ) ? ( '' !== $raw_kw_str ? ', ' : '' ) . implode( ', ', $aliases_list ) : '' ) );
            $std_body     = trim( (string) ( $docs['standards_body'] ?? ( $docs['rfc'] ?? '' ) ) );

            $app_schema = array(
                '@type'                  => array( 'SoftwareApplication', 'WebApplication' ),
                '@id'                    => $app_id,
                'name'                   => (string) ( $docs['hero_title'] ?? $tool_name ),
                'url'                    => $tool_ctx['url'],
                'applicationCategory'    => 'DeveloperApplication',
                'applicationSubCategory' => VerifiedToolsCatalog::get_pillar_label( VerifiedToolsCatalog::resolve_pillar_slug( $tool_slug, (string) ( $tool['category'] ?? '' ) ) ),
                'operatingSystem'        => 'All Modern Web Browsers (Android, iOS, Windows, macOS, Linux)',
                'browserRequirements'    => 'Requires JavaScript and HTML5.',
                'softwareVersion'        => '2026.3',
                'description'            => $tool_desc,
                'isAccessibleForFree'    => true,
                'image'                  => $svg_banner,
                'screenshot'             => $svg_banner,
                'featureList'            => (array) ( $docs['specs'] ?? array( '100% Free Online Utility', 'Zero Server Uploads', 'UTF-8 Supported' ) ),
                'offers'                 => array(
                    '@type'         => 'Offer',
                    'price'         => '0',
                    'priceCurrency' => 'USD',
                    'availability'  => 'https://schema.org/InStock',
                ),
                'author'                 => array( '@id' => $org_id ),
                'publisher'              => array( '@id' => $org_id ),
                'mainEntityOfPage'       => array( '@id' => $webpage_id ),
            );
            if ( ! empty( $aliases_list ) ) {
                $app_schema['alternateName'] = array_slice( $aliases_list, 0, 4 );
            }
            if ( '' !== $kw_merged ) {
                $app_schema['keywords'] = $kw_merged;
            }
            if ( ! empty( $rev['review_count'] ) && (int) $rev['review_count'] > 0 ) {
                $app_schema['aggregateRating'] = array(
                    '@type'       => 'AggregateRating',
                    'ratingValue' => (string) $rev['avg_rating'],
                    'reviewCount' => (string) $rev['review_count'],
                    'bestRating'  => '5',
                    'worstRating' => '1',
                );
                if ( ! empty( $rev['reviews'] ) && is_array( $rev['reviews'] ) ) {
                    $rev_nodes = array();
                    foreach ( array_slice( $rev['reviews'], 0, 5 ) as $rv_item ) {
                        if ( ! is_array( $rv_item ) || empty( $rv_item['review'] ) ) {
                            continue;
                        }
                        $rev_nodes[] = array(
                            '@type'        => 'Review',
                            'author'       => array(
                                '@type' => 'Person',
                                'name'  => (string) ( $rv_item['author_name'] ?? 'Verified Engineer' ),
                            ),
                            'reviewRating' => array(
                                '@type'       => 'Rating',
                                'ratingValue' => (string) max( 1, min( 5, (int) ( $rv_item['rating'] ?? 5 ) ) ),
                                'bestRating'  => '5',
                                'worstRating' => '1',
                            ),
                            'reviewBody'   => (string) $rv_item['review'],
                        );
                    }
                    if ( ! empty( $rev_nodes ) ) {
                        $app_schema['review'] = $rev_nodes;
                    }
                }
            }

            $tool_img_id = $tool_ctx['url'] . '#thumbnail';
            $graph[]     = self::build_licensed_image_object(
                $svg_banner,
                1200,
                630,
                $tool_name . ' — Free Online Privacy-First Browser Tool Architecture & Workspace Preview on HackersShikkhok',
                $tool_img_id,
                'image/png'
            );
            $app_schema['image']        = array( '@id' => $tool_img_id );
            $graph[]                    = $app_schema;
            $webpage_node['primaryImageOfPage'] = array( '@id' => $tool_img_id );
            $webpage_node['mainEntity']         = array( '@id' => $app_id );

            $deep_guide = isset( $docs['deep_guide'] ) && is_array( $docs['deep_guide'] ) ? $docs['deep_guide'] : array();
            $guide_wc   = ! empty( $deep_guide ) ? max( 2100, str_word_count( wp_json_encode( $deep_guide ) ?: '' ) ) : 2100;
            $guide_node = array(
                '@type'               => 'TechArticle',
                '@id'                 => $tool_ctx['url'] . '#guide',
                'headline'            => $tool_name . ' — Complete Technical Reference, Pipeline Architecture & Engineering Guide',
                'description'         => $tool_desc,
                'wordCount'           => $guide_wc,
                'inLanguage'          => array( 'en-US', 'bn-BD' ),
                'isAccessibleForFree' => true,
                'about'               => array(
                    '@type' => 'Thing',
                    'name'  => '' !== $std_body ? "{$tool_name} ({$std_body})" : $tool_name,
                ),
                'image'               => array( '@id' => $tool_img_id ),
                'author'              => array( '@id' => $org_id ),
                'publisher'           => array( '@id' => $org_id ),
                'mainEntityOfPage'    => array( '@id' => $webpage_id ),
                'speakable'           => array(
                    '@type'       => 'SpeakableSpecification',
                    'cssSelector' => array( '.hs-tool-answer-box', '.hs-tool-what-is', '.hs-tool-quick-facts' ),
                ),
            );
            if ( '' !== $kw_merged ) {
                $guide_node['keywords'] = $kw_merged;
            }
            $graph[] = $guide_node;

            if ( ! empty( $docs['how_to_steps'] ) && is_array( $docs['how_to_steps'] ) ) {
                $steps = array();
                foreach ( array_values( $docs['how_to_steps'] ) as $s_i => $step_txt ) {
                    $steps[] = array(
                        '@type'    => 'HowToStep',
                        'position' => $s_i + 1,
                        'text'     => $step_txt,
                    );
                }
                $graph[] = array(
                    '@type'       => 'HowTo',
                    '@id'         => $tool_ctx['url'] . '#howto',
                    'name'        => 'How to Use ' . $tool_name,
                    'description' => $tool_desc,
                    'image'       => array( '@id' => $tool_img_id ),
                    'step'        => $steps,
                );
            }

            if ( ! empty( $docs['faqs'] ) && is_array( $docs['faqs'] ) ) {
                $graph[] = array(
                    '@type'      => 'FAQPage',
                    '@id'        => $tool_ctx['url'] . '#faq',
                    'mainEntity' => array_map( static fn( array $fq ) => array(
                        '@type'          => 'Question',
                        'name'           => $fq['q'],
                        'acceptedAnswer' => array( '@type' => 'Answer', 'text' => $fq['a'] ),
                    ), $docs['faqs'] ),
                );
            }
        }

        // 8B. Tools Hub Directory Schema (CollectionPage + ItemList + FAQPage)
        elseif ( ! empty( $tool_ctx['is_hub'] ) ) {
            $verified   = class_exists( UniversalToolRegistry::class ) ? UniversalToolRegistry::get_verified_tools() : array();
            $tool_count = count( $verified );
            $list_items = array();
            $pos        = 1;
            foreach ( VerifiedToolsCatalog::get_most_used_ids() as $mid ) {
                if ( isset( $verified[ $mid ] ) ) {
                    $list_items[] = array(
                        '@type'    => 'ListItem',
                        'position' => $pos++,
                        'name'     => (string) ( $verified[ $mid ]['name'] ?? $mid ),
                        'url'      => home_url( '/tools/' . rawurlencode( $mid ) . '/' ),
                    );
                }
            }

            $webpage_node['name']        = "HackersShikkhok Tools — {$tool_count} Free Online Developer & Security Utilities";
            $webpage_node['description'] = "Free online developer and cybersecurity toolbox with {$tool_count} browser-native utilities, zero signup, and UTF-8 support.";
            $webpage_node['mainEntity']  = array(
                '@type'           => 'ItemList',
                'numberOfItems'   => $tool_count,
                'itemListElement' => $list_items,
            );

            $graph[] = array(
                '@type'      => 'FAQPage',
                '@id'        => $current_url . '#faq',
                'mainEntity' => array(
                    array( '@type' => 'Question', 'name' => 'Are HackersShikkhok tools completely free to use?', 'acceptedAnswer' => array( '@type' => 'Answer', 'text' => "Yes. All {$tool_count} verified tools are 100% free with unlimited runs and zero paywalls." ) ),
                    array( '@type' => 'Question', 'name' => 'Does HackersShikkhok upload my files or text to any server?', 'acceptedAnswer' => array( '@type' => 'Answer', 'text' => 'No. Text, JSON, passwords, hashes, Base64, CIDR subnets, and .txt creation execute locally in browser RAM.' ) ),
                    array( '@type' => 'Question', 'name' => 'Do these tools support Bengali text and Unicode?', 'acceptedAnswer' => array( '@type' => 'Answer', 'text' => 'Yes. All text and file creation tools support full UTF-8 across English and Bengali.' ) ),
                ),
            );
        }

        // 8C. Generated Apps & Browser Projects CPT (WebApplication)
        elseif ( is_singular( 'hs_generated_app' ) && $post_id ) {
            $author_id = (int) get_post_field( 'post_author', $post_id );
            $img_obj   = self::resolve_post_image_object( $post_id, $og_default );
            $app_id    = $current_url . '#webapp';

            $graph[] = array(
                '@type'               => 'WebApplication',
                '@id'                 => $app_id,
                'name'                => get_the_title( $post_id ),
                'url'                 => $current_url,
                'description'         => wp_strip_all_tags( get_the_excerpt( $post_id ) ) ?: get_the_title( $post_id ),
                'applicationCategory' => 'UtilitiesApplication',
                'operatingSystem'     => 'All Modern Web Browsers',
                'isAccessibleForFree' => true,
                'image'               => $img_obj['url'],
                'datePublished'       => get_the_date( 'c', $post_id ),
                'dateModified'        => get_the_modified_date( 'c', $post_id ),
                'offers'              => array(
                    '@type'         => 'Offer',
                    'price'         => '0',
                    'priceCurrency' => 'USD',
                    'availability'  => 'https://schema.org/InStock',
                ),
                'author'              => self::resolve_person_node( $author_id, 'HackersShikkhok App Studio', $site_url ),
                'publisher'           => array( '@id' => $org_id ),
            );
            $webpage_node['mainEntity'] = array( '@id' => $app_id );
        }

        // 9. Community Forum Discussions & Q&A (Clean separation: QAPage for answered Q&A vs DiscussionForumPosting for Forum threads)
        elseif ( is_singular( 'hs_question' ) && $post_id ) {
            $q_title   = get_the_title( $post_id );
            $q_body    = wp_strip_all_tags( (string) get_post_field( 'post_content', $post_id ) );
            $q_votes   = (int) ( get_post_meta( $post_id, '_hs_question_votes', true ) ?: 0 );
            $q_views   = (int) ( get_post_meta( $post_id, 'hs_views_count', true ) ?: 0 );
            $q_type    = (string) ( get_post_meta( $post_id, '_hs_question_type', true ) ?: 'question' );
            $q_cat     = (string) ( get_post_meta( $post_id, '_hs_question_category', true ) ?: self::resolve_article_section( $post_id, 'Community Forum' ) );
            $accepted  = (int) get_post_meta( $post_id, '_hs_accepted_answer_id', true );
            $author_id = (int) get_post_field( 'post_author', $post_id );
            $comments  = get_comments( array(
                'post_id' => $post_id,
                'status'  => 'approve',
                'orderby' => 'comment_date',
                'order'   => 'ASC',
            ) );

            $discussion_comments = array();
            $accepted_schema     = null;
            $suggested_schema    = array();

            foreach ( $comments as $cm ) {
                $cm_id      = (int) $cm->comment_ID;
                $cm_uid     = (int) $cm->user_id;
                $cm_author  = $cm->comment_author ?: 'Community Member';
                $cm_votes   = max( 0, (int) ( get_comment_meta( $cm_id, '_hs_answer_votes', true ) ?: 0 ) );
                $cm_url     = get_comment_link( $cm );
                $cm_date    = gmdate( 'c', strtotime( (string) ( $cm->comment_date_gmt ?: $cm->comment_date ) ) ?: time() );
                $cm_text    = wp_strip_all_tags( (string) $cm->comment_content );
                $cm_person  = self::resolve_person_node( $cm_uid, $cm_author, $site_url );
                if ( $cm_uid <= 0 && ! empty( $cm->comment_author_url ) ) {
                    $cm_person['url'] = esc_url_raw( (string) $cm->comment_author_url );
                }

                $discussion_comments[] = array(
                    '@type'                => 'Comment',
                    'url'                  => $cm_url,
                    'text'                 => $cm_text,
                    'datePublished'        => $cm_date,
                    'author'               => $cm_person,
                    'interactionStatistic' => array(
                        '@type'                => 'InteractionCounter',
                        'interactionType'      => 'https://schema.org/LikeAction',
                        'userInteractionCount' => $cm_votes,
                    ),
                );

                $ans = array(
                    '@type'       => 'Answer',
                    'text'        => $cm_text,
                    'dateCreated' => $cm_date,
                    'upvoteCount' => $cm_votes,
                    'url'         => $cm_url,
                    'author'      => $cm_person,
                );
                if ( $cm_id === $accepted && null === $accepted_schema ) {
                    $accepted_schema = $ans;
                } else {
                    $suggested_schema[] = $ans;
                }
            }

            // Emit QAPage strictly for answered questions; emit DiscussionForumPosting for discussions or open unanswered threads
            if ( 'discussion' !== $q_type && ( null !== $accepted_schema || ! empty( $suggested_schema ) ) ) {
                $qa_id  = $current_url . '#qapage';
                $main_q = array(
                    '@type'        => 'Question',
                    'name'         => $q_title,
                    'text'         => $q_body ?: $q_title,
                    'url'          => $current_url,
                    'answerCount'  => count( $comments ),
                    'upvoteCount'  => max( 0, $q_votes ),
                    'dateCreated'  => get_the_date( 'c', $post_id ),
                    'dateModified' => get_the_modified_date( 'c', $post_id ),
                    'author'       => self::resolve_person_node( $author_id, 'Community Member', $site_url ),
                );
                if ( null !== $accepted_schema ) {
                    $main_q['acceptedAnswer'] = $accepted_schema;
                }
                if ( ! empty( $suggested_schema ) ) {
                    $main_q['suggestedAnswer'] = array_slice( $suggested_schema, 0, 8 );
                }
                $graph[] = array(
                    '@type'            => 'QAPage',
                    '@id'              => $qa_id,
                    'url'              => $current_url,
                    'mainEntityOfPage' => array( '@id' => $webpage_id ),
                    'mainEntity'       => $main_q,
                );
                $webpage_node['mainEntity'] = array( '@id' => $qa_id );
            } else {
                $forum_id   = $current_url . '#discussion';
                $forum_node = array(
                    '@type'                => 'DiscussionForumPosting',
                    '@id'                  => $forum_id,
                    'headline'             => $q_title,
                    'text'                 => $q_body ?: $q_title,
                    'url'                  => $current_url,
                    'datePublished'        => get_the_date( 'c', $post_id ),
                    'dateModified'         => get_the_modified_date( 'c', $post_id ),
                    'articleSection'       => $q_cat,
                    'inLanguage'           => self::detect_content_language( $post_id ),
                    'isAccessibleForFree'  => true,
                    'isPartOf'             => array(
                        '@type' => 'CollectionPage',
                        '@id'   => home_url( '/forum/' ),
                        'name'  => 'HackersShikkhok Community Forum',
                        'url'   => home_url( '/forum/' ),
                    ),
                    'author'               => self::resolve_person_node( $author_id, 'Community Member', $site_url ),
                    'publisher'            => array( '@id' => $org_id ),
                    'mainEntityOfPage'     => array( '@id' => $webpage_id ),
                    'interactionStatistic' => array(
                        array(
                            '@type'                => 'InteractionCounter',
                            'interactionType'      => 'https://schema.org/LikeAction',
                            'userInteractionCount' => max( 0, $q_votes ),
                        ),
                        array(
                            '@type'                => 'InteractionCounter',
                            'interactionType'      => 'https://schema.org/CommentAction',
                            'userInteractionCount' => count( $comments ),
                        ),
                        array(
                            '@type'                => 'InteractionCounter',
                            'interactionType'      => 'https://schema.org/WatchAction',
                            'userInteractionCount' => max( 0, $q_views ),
                        ),
                    ),
                );
                if ( has_post_thumbnail( $post_id ) ) {
                    $forum_node['image'] = self::resolve_post_image_object( $post_id, $og_default );
                }
                if ( ! empty( $discussion_comments ) ) {
                    $forum_node['comment'] = array_slice( $discussion_comments, 0, 15 );
                }
                $graph[]                    = $forum_node;
                $webpage_node['mainEntity'] = array( '@id' => $forum_id );
            }
        }

        // 10. Academy Courses, Cyber Labs & Challenges (Course + CourseInstance + Syllabus + Lesson hasPart + VideoObject)
        elseif ( is_singular( array( 'hs_course', 'hs_cyber_lab', 'hs_elite_challenge' ) ) && $post_id ) {
            $pt          = (string) get_post_type( $post_id );
            $course_name = get_the_title( $post_id );
            $course_desc = wp_strip_all_tags( get_the_excerpt( $post_id ) )
                ?: 'Hands-on practical cybersecurity, coding & defensive engineering track by HackersShikkhok.';
            $duration_wk = max( 1, (int) ( get_post_meta( $post_id, '_hs_duration_weeks', true ) ?: 4 ) );
            $price_bdt   = (float) get_post_meta( $post_id, '_hs_price_bdt', true );
            $author_id   = (int) get_post_field( 'post_author', $post_id );
            $img_obj     = self::resolve_post_image_object( $post_id, $og_default );
            $course_id   = $current_url . '#course';

            $course_node = array(
                '@type'                        => 'Course',
                '@id'                          => $course_id,
                'name'                         => $course_name,
                'description'                  => $course_desc,
                'url'                          => $current_url,
                'image'                        => $img_obj['url'],
                'provider'                     => array( '@id' => $org_id ),
                'educationalCredentialAwarded' => 'hs_course' === $pt ? 'HackersShikkhok Certified Academy Completion Certificate' : 'HackersShikkhok Practical Lab Achievement',
                'educationalLevel'             => 'Beginner to Advanced Professional',
                'inLanguage'                   => array( 'bn', 'en' ),
                'isAccessibleForFree'          => $price_bdt <= 0,
                'hasCourseInstance'            => array(
                    '@type'          => 'CourseInstance',
                    'courseMode'     => 'online',
                    'courseWorkload' => 'P' . $duration_wk . 'W',
                    'instructor'     => self::resolve_person_node( $author_id, 'HackersShikkhok Faculty', $site_url ),
                ),
                'offers'                       => array(
                    '@type'         => 'Offer',
                    'category'      => $price_bdt <= 0 ? 'Free' : 'Paid',
                    'price'         => $price_bdt > 0 ? number_format( $price_bdt, 2, '.', '' ) : '0',
                    'priceCurrency' => 'BDT',
                    'availability'  => 'https://schema.org/InStock',
                ),
            );

            $detected_video_url = trim( (string) get_post_meta( $post_id, '_hs_course_video_url', true ) );
            $raw_mods           = get_post_meta( $post_id, '_hs_modules_json', true );
            if ( ! empty( $raw_mods ) ) {
                $mods = json_decode( (string) $raw_mods, true );
                if ( is_array( $mods ) && ! empty( $mods ) ) {
                    $syllabus     = array();
                    $course_parts = array();
                    $l_pos        = 1;
                    foreach ( array_slice( $mods, 0, 12 ) as $mod ) {
                        $m_title = (string) ( $mod['moduleTitleEn'] ?? ( $mod['moduleTitle'] ?? ( $mod['title'] ?? '' ) ) );
                        if ( '' !== $m_title ) {
                            $syllabus[] = array(
                                '@type' => 'Syllabus',
                                'name'  => $m_title,
                            );
                        }
                        if ( ! empty( $mod['lessons'] ) && is_array( $mod['lessons'] ) ) {
                            foreach ( $mod['lessons'] as $lsn ) {
                                if ( '' === $detected_video_url && ! empty( $lsn['videoUrl'] ) ) {
                                    $detected_video_url = trim( (string) $lsn['videoUrl'] );
                                }
                                if ( count( $course_parts ) < 36 ) {
                                    $l_title = (string) ( $lsn['titleEn'] ?? ( $lsn['title'] ?? ( $lsn['name'] ?? '' ) ) );
                                    if ( '' !== $l_title ) {
                                        $part = array(
                                            '@type'    => 'LearningResource',
                                            'name'     => $l_title,
                                            'position' => $l_pos++,
                                        );
                                        if ( ! empty( $lsn['duration'] ) ) {
                                            $part['timeRequired'] = self::to_iso8601_duration( (string) $lsn['duration'] );
                                        }
                                        $course_parts[] = $part;
                                    }
                                }
                            }
                        }
                    }
                    if ( ! empty( $syllabus ) ) {
                        $course_node['syllabusSections'] = $syllabus;
                    }
                    if ( ! empty( $course_parts ) ) {
                        $course_node['hasPart'] = $course_parts;
                    }
                }
            }

            if ( '' !== $detected_video_url && preg_match( '#(?:youtube\.com/watch\?v=|youtu\.be/|youtube\.com/embed/)([A-Za-z0-9_-]{11})#', $detected_video_url, $cvm ) ) {
                $cvid    = $current_url . '#video';
                $yt_code = $cvm[1];
                $clips   = self::build_video_key_moments( $current_url, $syllabus ?? array() );
                $cv_node = array(
                    '@type'               => 'VideoObject',
                    '@id'                 => $cvid,
                    'name'                => $course_name,
                    'description'         => $course_desc,
                    'thumbnailUrl'        => array(
                        "https://i.ytimg.com/vi/{$yt_code}/maxresdefault.jpg",
                        "https://i.ytimg.com/vi/{$yt_code}/hqdefault.jpg",
                        $img_obj['url'],
                    ),
                    'uploadDate'          => get_the_date( 'c', $post_id ),
                    'duration'            => 'PT15M',
                    'embedUrl'            => 'https://www.youtube-nocookie.com/embed/' . $yt_code,
                    'contentUrl'          => esc_url_raw( $detected_video_url ),
                    'isAccessibleForFree' => $price_bdt <= 0,
                    'publisher'           => array( '@id' => $org_id ),
                    'isPartOf'            => array( '@id' => $course_id ),
                    'potentialAction'     => array(
                        '@type'             => 'SeekToAction',
                        'target'            => $current_url . '?t={seek_to_second_number}',
                        'startOffset-input' => 'required name=seek_to_second_number',
                    ),
                );
                if ( ! empty( $clips ) ) {
                    $cv_node['hasPart'] = $clips;
                }
                $graph[]              = $cv_node;
                $course_node['video'] = array( '@id' => $cvid );
            }

            $course_ctx = array(
                'slug'          => (string) ( get_post_meta( $post_id, '_hs_course_slug_id', true ) ?: get_post_field( 'post_name', $post_id ) ),
                'categoryId'    => sanitize_key( (string) ( get_post_meta( $post_id, '_hs_category_id', true ) ?: 'cyber-defense' ) ),
                'titleEn'       => $course_name,
                'total_lessons' => max( 1, (int) ( get_post_meta( $post_id, '_hs_curriculum_total_lessons', true ) ?: 6 ) ),
                'duration'      => $duration_wk,
            );
            if ( 'hs_course' === $pt && class_exists( VerifiedCoursesSeed::class ) ) {
                $outcomes = VerifiedCoursesSeed::get_course_outcomes( $course_ctx );
                if ( ! empty( $outcomes ) ) {
                    $course_node['teaches'] = array_values( array_map( 'wp_strip_all_tags', $outcomes ) );
                }
            }

            $graph[]                    = $course_node;
            $webpage_node['mainEntity'] = array( '@id' => $course_id );

            if ( 'hs_course' === $pt && class_exists( VerifiedCoursesSeed::class ) ) {
                $course_faqs = VerifiedCoursesSeed::get_course_faqs( $course_ctx );
                if ( ! empty( $course_faqs ) ) {
                    $faq_entities = array();
                    foreach ( $course_faqs as $cfq ) {
                        $fq_q = trim( wp_strip_all_tags( (string) ( $cfq['q'] ?? '' ) ) );
                        $fq_a = trim( wp_strip_all_tags( (string) ( $cfq['a'] ?? '' ) ) );
                        if ( '' !== $fq_q && '' !== $fq_a ) {
                            $faq_entities[] = array(
                                '@type'          => 'Question',
                                'name'           => $fq_q,
                                'acceptedAnswer' => array(
                                    '@type' => 'Answer',
                                    'text'  => $fq_a,
                                ),
                            );
                        }
                    }
                    if ( ! empty( $faq_entities ) ) {
                        $graph[] = array(
                            '@type'      => 'FAQPage',
                            '@id'        => $current_url . '#faq',
                            'mainEntity' => $faq_entities,
                        );
                    }
                }
            }
        }

        // 11. Video Resources (VideoObject Schema)
        elseif ( is_singular( 'hs_video' ) && $post_id ) {
            $video_url  = (string) get_post_meta( $post_id, '_hs_video_url', true );
            $youtube_id = (string) get_post_meta( $post_id, '_hs_youtube_id', true );
            if ( '' === $youtube_id && '' !== $video_url && preg_match( '#(?:youtube\.com/watch\?v=|youtu\.be/|youtube\.com/embed/)([A-Za-z0-9_-]{11})#', $video_url, $vm ) ) {
                $youtube_id = $vm[1];
            }
            $duration_raw = (string) ( get_post_meta( $post_id, '_hs_video_duration', true ) ?: '10:00' );
            $iso_duration = self::to_iso8601_duration( $duration_raw );
            $img_obj      = self::resolve_post_image_object( $post_id, '' !== $youtube_id ? "https://i.ytimg.com/vi/{$youtube_id}/hqdefault.jpg" : $og_default );
            $video_id     = $current_url . '#video';
            $thumb_list   = array( $img_obj['url'] );
            if ( '' !== $youtube_id ) {
                array_unshift( $thumb_list, "https://i.ytimg.com/vi/{$youtube_id}/maxresdefault.jpg", "https://i.ytimg.com/vi/{$youtube_id}/hqdefault.jpg" );
                $thumb_list = array_values( array_unique( $thumb_list ) );
            }

            $video_node = array(
                '@type'                => 'VideoObject',
                '@id'                  => $video_id,
                'name'                 => get_the_title( $post_id ),
                'description'          => wp_strip_all_tags( get_the_excerpt( $post_id ) ) ?: get_the_title( $post_id ),
                'thumbnailUrl'         => $thumb_list,
                'uploadDate'           => get_the_date( 'c', $post_id ),
                'duration'             => $iso_duration,
                'isAccessibleForFree'  => true,
                'publisher'            => array( '@id' => $org_id ),
                'potentialAction'      => array(
                    '@type'             => 'SeekToAction',
                    'target'            => $current_url . '?t={seek_to_second_number}',
                    'startOffset-input' => 'required name=seek_to_second_number',
                ),
                'hasPart'              => self::build_video_key_moments( $current_url ),
                'interactionStatistic' => array(
                    '@type'                => 'InteractionCounter',
                    'interactionType'      => array( '@type' => 'WatchAction' ),
                    'userInteractionCount' => max( 0, (int) get_post_meta( $post_id, 'hs_views_count', true ) ),
                ),
            );
            if ( '' !== $youtube_id ) {
                $video_node['embedUrl'] = 'https://www.youtube-nocookie.com/embed/' . $youtube_id;
            }
            if ( '' !== $video_url ) {
                $video_node['contentUrl'] = esc_url_raw( $video_url );
            }
            $graph[]                    = $video_node;
            $webpage_node['mainEntity'] = array( '@id' => $video_id );
        }

        // 12. Downloadable Resources (DigitalDocument + Free Offer)
        elseif ( is_singular( 'hs_resource' ) && $post_id ) {
            $format    = (string) ( get_post_meta( $post_id, '_hs_resource_format', true ) ?: 'PDF / Archive' );
            $file_size = (string) get_post_meta( $post_id, '_hs_file_size', true );
            $version   = (string) ( get_post_meta( $post_id, '_hs_version', true ) ?: 'v1.0' );
            $license   = (string) ( get_post_meta( $post_id, '_hs_license', true ) ?: 'MIT / Educational' );
            $author_id = (int) get_post_field( 'post_author', $post_id );
            $img_obj   = self::resolve_post_image_object( $post_id, $og_default );
            $doc_id    = $current_url . '#resource';

            $doc_node = array(
                '@type'               => 'DigitalDocument',
                '@id'                 => $doc_id,
                'name'                => get_the_title( $post_id ),
                'description'         => wp_strip_all_tags( get_the_excerpt( $post_id ) ) ?: get_the_title( $post_id ),
                'url'                 => $current_url,
                'image'               => $img_obj['url'],
                'encodingFormat'      => $format,
                'version'             => $version,
                'license'             => $license,
                'datePublished'       => get_the_date( 'c', $post_id ),
                'dateModified'        => get_the_modified_date( 'c', $post_id ),
                'isAccessibleForFree' => true,
                'offers'              => array(
                    '@type'         => 'Offer',
                    'price'         => '0',
                    'priceCurrency' => 'USD',
                    'availability'  => 'https://schema.org/InStock',
                ),
                'author'              => self::resolve_person_node( $author_id, 'HackersShikkhok Resources', $site_url ),
                'publisher'           => array( '@id' => $org_id ),
            );
            if ( '' !== $file_size ) {
                $doc_node['contentSize'] = $file_size;
            }
            $graph[]                    = $doc_node;
            $webpage_node['mainEntity'] = array( '@id' => $doc_id );
        }

        // 13. Editorial Articles, Code Snippets, Tutorials, Cyber Guides, Troubleshooting, Projects & Notices
        elseif ( is_singular( array( 'post', 'tutorials', 'cyber', 'troubleshooting', 'projects', 'code', 'hs_notice', 'hs_platform_center' ) ) && $post_id ) {
            $pt          = (string) get_post_type( $post_id );
            $author_id   = (int) get_post_field( 'post_author', $post_id );
            $img_obj     = self::resolve_post_image_object( $post_id, $og_default );
            $article_id  = $current_url . '#article';
            $schema_type = in_array( $pt, array( 'tutorials', 'cyber', 'troubleshooting', 'projects', 'code' ), true ) ? 'TechArticle' : 'Article';
            $raw_content = (string) get_post_field( 'post_content', $post_id );

            $article_schema = array(
                '@type'               => $schema_type,
                '@id'                 => $article_id,
                'headline'            => wp_html_excerpt( get_the_title( $post_id ), 110, '' ),
                'description'         => wp_strip_all_tags( get_the_excerpt( $post_id ) ) ?: get_the_title( $post_id ),
                'image'               => array( $img_obj ),
                'datePublished'       => get_the_date( 'c', $post_id ),
                'dateModified'        => get_the_modified_date( 'c', $post_id ),
                'articleSection'      => self::resolve_article_section( $post_id, 'hs_notice' === $pt ? 'Official Notice' : 'Cybersecurity & Engineering' ),
                'wordCount'           => str_word_count( wp_strip_all_tags( $raw_content ) ),
                'inLanguage'          => self::detect_content_language( $post_id ),
                'isAccessibleForFree' => true,
                'mainEntityOfPage'    => array( '@id' => $webpage_id ),
                'author'              => self::resolve_person_node( $author_id, 'HackersShikkhok Editorial', $site_url ),
                'publisher'           => array( '@id' => $org_id ),
                'speakable'           => array(
                    '@type'       => 'SpeakableSpecification',
                    'cssSelector' => array( '.hs-art-verdict', '.hs-art-hero-lead', '.hs-article-lead' ),
                ),
            );
            $art_citations = self::extract_verified_citations_from_html( $raw_content );
            if ( ! empty( $art_citations ) ) {
                $article_schema['citation'] = $art_citations;
            }
            $art_reviewer_id = (int) get_post_meta( $post_id, '_hs_technical_reviewer_id', true );
            if ( $art_reviewer_id > 0 ) {
                $article_schema['reviewedBy'] = self::resolve_person_node( $art_reviewer_id, 'Senior Technical Reviewer', $site_url );
            }

            $embedded_vid = trim( (string) get_post_meta( $post_id, '_hs_video_url', true ) );
            $yt_id        = trim( (string) get_post_meta( $post_id, '_hs_youtube_id', true ) );
            if ( '' === $yt_id && '' !== $embedded_vid && preg_match( '#(?:youtube\.com/watch\?v=|youtu\.be/|youtube\.com/embed/)([A-Za-z0-9_-]{11})#', $embedded_vid, $evm ) ) {
                $yt_id = $evm[1];
            }
            if ( '' === $yt_id && preg_match( '#https?://(?:www\.)?(?:youtube\.com/watch\?v=|youtu\.be/|youtube\.com/embed/)([A-Za-z0-9_-]{11})#', $raw_content, $cvm ) ) {
                $yt_id        = $cvm[1];
                $embedded_vid = 'https://www.youtube.com/watch?v=' . $yt_id;
            }
            if ( '' !== $yt_id ) {
                $art_vid_id = $current_url . '#video';
                $graph[]    = array(
                    '@type'               => 'VideoObject',
                    '@id'                 => $art_vid_id,
                    'name'                => get_the_title( $post_id ),
                    'description'         => wp_strip_all_tags( get_the_excerpt( $post_id ) ) ?: get_the_title( $post_id ),
                    'thumbnailUrl'        => array_values( array_unique( array(
                        "https://i.ytimg.com/vi/{$yt_id}/maxresdefault.jpg",
                        "https://i.ytimg.com/vi/{$yt_id}/hqdefault.jpg",
                        $img_obj['url'],
                    ) ) ),
                    'uploadDate'          => get_the_date( 'c', $post_id ),
                    'duration'            => 'PT10M',
                    'embedUrl'            => 'https://www.youtube-nocookie.com/embed/' . $yt_id,
                    'contentUrl'          => esc_url_raw( $embedded_vid ?: 'https://www.youtube.com/watch?v=' . $yt_id ),
                    'isAccessibleForFree' => true,
                    'publisher'           => array( '@id' => $org_id ),
                    'isPartOf'            => array( '@id' => $article_id ),
                    'potentialAction'     => array(
                        '@type'             => 'SeekToAction',
                        'target'            => $current_url . '?t={seek_to_second_number}',
                        'startOffset-input' => 'required name=seek_to_second_number',
                    ),
                    'hasPart'             => self::build_video_key_moments( $current_url ),
                );
                $article_schema['video'] = array( '@id' => $art_vid_id );
            }

            $graph[]                    = $article_schema;
            $webpage_node['mainEntity'] = array( '@id' => $article_id );

            $art_faq = self::extract_faq_schema_from_html( $raw_content, $current_url );
            if ( null !== $art_faq ) {
                $graph[] = $art_faq;
            }

            if ( 'code' === $pt ) {
                $graph[] = array(
                    '@type'               => 'SoftwareSourceCode',
                    '@id'                 => $current_url . '#sourcecode',
                    'name'                => get_the_title( $post_id ),
                    'description'         => wp_strip_all_tags( get_the_excerpt( $post_id ) ) ?: get_the_title( $post_id ),
                    'codeRepository'      => $current_url,
                    'programmingLanguage' => self::resolve_article_section( $post_id, 'Multi-Language' ),
                    'isAccessibleForFree' => true,
                    'author'              => self::resolve_person_node( $author_id, 'HackersShikkhok Code Library', $site_url ),
                );
            }
        }

        // 13b. Courses & Faculty Hub Archives (`ItemList` + Academy `FAQPage`)
        elseif ( is_post_type_archive( 'hs_course' ) || is_tax( 'hs_faculty' ) || '' !== sanitize_key( (string) get_query_var( 'hs_faculty_slug' ) ) ) {
            $fac_slug_schema = sanitize_key( (string) get_query_var( 'hs_faculty_slug' ) );
            if ( '' === $fac_slug_schema && is_tax( 'hs_faculty' ) ) {
                $q_term = get_queried_object();
                if ( $q_term instanceof \WP_Term ) {
                    $fac_slug_schema = sanitize_key( $q_term->slug );
                }
            }
            $course_query_args = array(
                'post_type'      => 'hs_course',
                'post_status'    => 'publish',
                'posts_per_page' => 24,
                'orderby'        => 'date',
                'order'          => 'ASC',
                'no_found_rows'  => true,
            );
            if ( '' !== $fac_slug_schema && 'all' !== $fac_slug_schema ) {
                $course_query_args['meta_key']   = '_hs_category_id';
                $course_query_args['meta_value'] = $fac_slug_schema;
            }
            $course_posts = get_posts( $course_query_args );
            if ( empty( $course_posts ) && '' !== $fac_slug_schema ) {
                $course_posts = get_posts( array(
                    'post_type'      => 'hs_course',
                    'post_status'    => 'publish',
                    'posts_per_page' => 24,
                    'no_found_rows'  => true,
                    'tax_query'      => array(
                        array(
                            'taxonomy' => 'hs_faculty',
                            'field'    => 'slug',
                            'terms'    => $fac_slug_schema,
                        ),
                    ),
                ) );
            }
            $list_items = array();
            $pos        = 1;
            foreach ( $course_posts as $cp ) {
                if ( $cp instanceof \WP_Post ) {
                    $list_items[] = array(
                        '@type'    => 'ListItem',
                        'position' => $pos++,
                        'name'     => get_the_title( $cp->ID ),
                        'url'      => get_permalink( $cp->ID ),
                    );
                }
            }
            if ( ! empty( $list_items ) ) {
                $webpage_node['mainEntity'] = array(
                    '@type'           => 'ItemList',
                    'numberOfItems'   => count( $list_items ),
                    'itemListElement' => $list_items,
                );
            }
            if ( class_exists( VerifiedCoursesSeed::class ) ) {
                $hub_faqs = VerifiedCoursesSeed::get_academy_hub_faqs();
                if ( ! empty( $hub_faqs ) ) {
                    $faq_entities = array();
                    foreach ( $hub_faqs as $hfq ) {
                        $hq = trim( wp_strip_all_tags( (string) ( $hfq['q'] ?? '' ) ) );
                        $ha = trim( wp_strip_all_tags( (string) ( $hfq['a'] ?? '' ) ) );
                        if ( '' !== $hq && '' !== $ha ) {
                            $faq_entities[] = array(
                                '@type'          => 'Question',
                                'name'           => $hq,
                                'acceptedAnswer' => array(
                                    '@type' => 'Answer',
                                    'text'  => $ha,
                                ),
                            );
                        }
                    }
                    if ( ! empty( $faq_entities ) ) {
                        $graph[] = array(
                            '@type'      => 'FAQPage',
                            '@id'        => $current_url . '#faq',
                            'mainEntity' => $faq_entities,
                        );
                    }
                }
            }
        }

        // 14. Archives, Category Hubs & Homepage ItemList (when not already populated)
        elseif ( empty( $webpage_node['mainEntity'] ) && ( is_front_page() || is_home() || is_archive() || is_category() || is_tag() || is_tax() ) ) {
            global $wp_query;
            $list_items = array();
            if ( $wp_query instanceof \WP_Query && ! empty( $wp_query->posts ) ) {
                $pos = 1;
                foreach ( array_slice( $wp_query->posts, 0, 12 ) as $qp ) {
                    if ( $qp instanceof \WP_Post ) {
                        $list_items[] = array(
                            '@type'    => 'ListItem',
                            'position' => $pos++,
                            'name'     => get_the_title( $qp->ID ),
                            'url'      => get_permalink( $qp->ID ),
                        );
                    }
                }
            }
            if ( ! empty( $list_items ) ) {
                $webpage_node['mainEntity'] = array(
                    '@type'           => 'ItemList',
                    'numberOfItems'   => count( $list_items ),
                    'itemListElement' => $list_items,
                );
            }
        }

        // Ensure every single WebPage/CollectionPage has its unique primaryImageOfPage ImageObject
        if ( empty( $webpage_node['primaryImageOfPage'] ) ) {
            $primary_img_obj = self::resolve_current_primary_image_object( $tool_ctx, $post_id, $og_default, $current_url . '#primaryimage', (string) $webpage_node['name'] );
            $graph[]         = $primary_img_obj;
            $webpage_node['primaryImageOfPage'] = array( '@id' => $primary_img_obj['@id'] );
        }

        // Insert WebPage node cleanly right after Organization/WebSite
        array_splice( $graph, 2, 0, array( $webpage_node ) );

        $payload = array(
            '@context' => 'https://schema.org',
            '@graph'   => $graph,
        );

        echo '<script type="application/ld+json">' . wp_json_encode( $payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . "</script>\n";
    }

    /**
     * Build a Google Image License compliant ImageObject node.
     *
     * @return array<string,mixed>
     */
    private static function build_licensed_image_object(
        string $url,
        int $width = 1200,
        int $height = 630,
        string $caption = 'HackersShikkhok Visual Card',
        string $id = '',
        string $mime = 'image/png'
    ): array {
        $site_url = home_url( '/' );
        $node     = array(
            '@type'              => 'ImageObject',
            'url'                => $url,
            'contentUrl'         => $url,
            'width'              => max( 256, $width ),
            'height'             => max( 200, $height ),
            'encodingFormat'     => $mime ?: 'image/png',
            'caption'            => $caption,
            'creditText'         => 'HackersShikkhok',
            'copyrightNotice'    => '© ' . gmdate( 'Y' ) . ' HackersShikkhok',
            'creator'            => array( '@id' => $site_url . '#organization' ),
            'license'            => home_url( '/terms/' ),
            'acquireLicensePage' => home_url( '/contact-us/' ),
        );
        if ( '' !== $id ) {
            $node['@id'] = $id;
        }
        return $node;
    }

    /**
     * Build structured Clip key moments for Google VideoObject Key Moments compliance.
     *
     * @param array<int,array<string,string>> $syllabus
     * @return array<int,array<string,mixed>>
     */
    private static function build_video_key_moments( string $base_url, array $syllabus = array() ): array {
        $clips = array();
        if ( ! empty( $syllabus ) ) {
            $offset = 0;
            foreach ( array_slice( $syllabus, 0, 5 ) as $sec ) {
                $name = trim( (string) ( $sec['name'] ?? '' ) );
                if ( '' === $name ) {
                    continue;
                }
                $clips[] = array(
                    '@type'       => 'Clip',
                    'name'        => $name,
                    'startOffset' => $offset,
                    'endOffset'   => $offset + 180,
                    'url'         => $base_url . '?t=' . $offset,
                );
                $offset += 180;
            }
            if ( ! empty( $clips ) ) {
                return $clips;
            }
        }
        return array(
            array( '@type' => 'Clip', 'name' => 'Overview & Core Concepts', 'startOffset' => 0, 'endOffset' => 180, 'url' => $base_url . '?t=0' ),
            array( '@type' => 'Clip', 'name' => 'Practical Walkthrough & Security Demo', 'startOffset' => 180, 'endOffset' => 420, 'url' => $base_url . '?t=180' ),
            array( '@type' => 'Clip', 'name' => 'Verification & Key Takeaways', 'startOffset' => 420, 'endOffset' => 600, 'url' => $base_url . '?t=420' ),
        );
    }

    /**
     * Resolve current request's dedicated primaryImageOfPage ImageObject across Homepage, Hubs, Terms & Archives.
     *
     * @param array<string,mixed> $tool_ctx
     * @return array<string,mixed>
     */
    private static function resolve_current_primary_image_object( array $tool_ctx, int $post_id, string $fallback_url, string $node_id, string $caption ): array {
        if ( $post_id > 0 && ! is_front_page() && ! is_home() ) {
            $img = self::resolve_post_image_object( $post_id, $fallback_url );
            $img['@id']     = $node_id;
            $img['caption'] = get_the_title( $post_id ) . ' — HackersShikkhok';
            return $img;
        }
        $has_og = class_exists( SocialShareImageEngine::class );
        if ( $has_og ) {
            $fac_primary = sanitize_key( (string) get_query_var( 'hs_faculty_slug' ) );
            if ( ! empty( $tool_ctx['is_single_tool'] ) && ! empty( $tool_ctx['slug'] ) ) {
                $t_url  = SocialShareImageEngine::get_tool_banner_url( (string) $tool_ctx['slug'] );
                $og_arr = array( 'url' => $t_url, 'width' => 1200, 'height' => 630, 'mime' => 'image/png' );
            } elseif ( ! empty( $tool_ctx['is_hub'] ) ) {
                $sub    = (string) ( $tool_ctx['hub_cat'] ?: $tool_ctx['hub_view'] );
                $og_arr = SocialShareImageEngine::resolve_hub_og_image( 'tools', $sub );
            } elseif ( is_tax( 'hs_faculty' ) || '' !== $fac_primary ) {
                $fac_term = is_tax( 'hs_faculty' ) ? get_queried_object() : get_term_by( 'slug', $fac_primary, 'hs_faculty' );
                $og_arr   = ( $fac_term instanceof \WP_Term )
                    ? SocialShareImageEngine::resolve_term_og_image( $fac_term )
                    : SocialShareImageEngine::resolve_hub_og_image( 'courses', $fac_primary );
            } elseif ( is_category() || is_tag() || is_tax() ) {
                $term = get_queried_object();
                if ( $term instanceof \WP_Term ) {
                    $og_arr = SocialShareImageEngine::resolve_term_og_image( $term );
                }
            } elseif ( is_post_type_archive() ) {
                $pt_obj = get_queried_object();
                $pt_key = ( $pt_obj instanceof \WP_Post_Type ) ? $pt_obj->name : '';
                $map    = array(
                    'hs_course'          => 'courses',
                    'hs_cyber_lab'       => 'courses',
                    'hs_elite_challenge' => 'courses',
                    'hs_question'        => 'forum',
                    'device_review'      => 'reviews',
                    'device_price'       => 'prices',
                    'tech_news'          => 'news',
                );
                $og_arr = SocialShareImageEngine::resolve_hub_og_image( $map[ $pt_key ] ?? ( $pt_key ?: 'home' ) );
            } elseif ( is_author() ) {
                $author = get_queried_object();
                $og_arr = SocialShareImageEngine::resolve_hub_og_image( 'author', ( $author instanceof \WP_User ) ? (string) $author->user_nicename : '' );
            } elseif ( is_front_page() || is_home() ) {
                $og_arr = SocialShareImageEngine::resolve_hub_og_image( 'home' );
            } else {
                $req_path = trim( (string) ( $GLOBALS['wp']->request ?? '' ), '/' );
                $hub      = 'home';
                if ( str_starts_with( $req_path, 'courses' ) || str_starts_with( $req_path, 'academy' ) || 'verify-certificate' === $req_path ) {
                    $hub = 'courses';
                } elseif ( str_starts_with( $req_path, 'forum' ) ) {
                    $hub = 'forum';
                } elseif ( 'categories' === $req_path ) {
                    $hub = 'categories';
                } elseif ( in_array( $req_path, array( 'tutorials', 'cyber', 'code', 'projects', 'troubleshooting' ), true ) ) {
                    $hub = $req_path;
                } elseif ( 'device-reviews' === $req_path ) {
                    $hub = 'reviews';
                } elseif ( 'device-prices' === $req_path ) {
                    $hub = 'prices';
                } elseif ( 'tech-news' === $req_path ) {
                    $hub = 'news';
                }
                $og_arr = SocialShareImageEngine::resolve_hub_og_image( $hub );
            }
            return self::build_licensed_image_object(
                (string) ( $og_arr['url'] ?? $fallback_url ),
                (int) ( $og_arr['width'] ?? 1200 ),
                (int) ( $og_arr['height'] ?? 630 ),
                $caption ?: 'HackersShikkhok Visual Showcase',
                $node_id,
                (string) ( $og_arr['mime'] ?? 'image/png' )
            );
        }
        return self::build_licensed_image_object( $fallback_url, 1200, 630, $caption ?: 'HackersShikkhok Visual Showcase', $node_id, 'image/png' );
    }

    private static function resolve_current_canonical_url( array $tool_ctx, int $post_id, string $site_url ): string {
        $academy_canonical = self::resolve_academy_or_query_canonical();
        if ( '' !== $academy_canonical ) {
            return $academy_canonical;
        }
        if ( ! empty( $tool_ctx['is_single_tool'] ) || ! empty( $tool_ctx['is_hub'] ) ) {
            return (string) $tool_ctx['url'];
        }
        if ( $post_id ) {
            $custom = (string) get_post_meta( $post_id, '_hs_seo_canonical_url', true );
            if ( '' !== $custom ) {
                return $custom;
            }
            $permalink = get_permalink( $post_id );
            if ( $permalink ) {
                return (string) $permalink;
            }
        }
        $req_path = trim( (string) ( $GLOBALS['wp']->request ?? '' ), '/' );
        return '' !== $req_path ? home_url( '/' . $req_path . '/' ) : $site_url;
    }

    private static function resolve_post_image_object( int $post_id, string $fallback_url ): array {
        $caption = $post_id > 0 ? get_the_title( $post_id ) . ' — HackersShikkhok' : 'HackersShikkhok Visual Cover';
        if ( $post_id > 0 && class_exists( SocialShareImageEngine::class ) ) {
            $og_img = SocialShareImageEngine::resolve_post_og_image( $post_id );
            if ( ! empty( $og_img['url'] ) ) {
                return self::build_licensed_image_object(
                    (string) $og_img['url'],
                    max( 300, (int) ( $og_img['width'] ?? 1200 ) ),
                    max( 200, (int) ( $og_img['height'] ?? 630 ) ),
                    $caption,
                    '',
                    (string) ( $og_img['mime'] ?? 'image/png' )
                );
            }
        }
        $thumb_id = $post_id ? (int) get_post_thumbnail_id( $post_id ) : 0;
        if ( $thumb_id > 0 ) {
            $src = wp_get_attachment_image_src( $thumb_id, 'large' );
            if ( is_array( $src ) && ! empty( $src[0] ) && ! str_ends_with( strtolower( (string) $src[0] ), '.svg' ) ) {
                return self::build_licensed_image_object(
                    (string) $src[0],
                    max( 300, (int) ( $src[1] ?? 1200 ) ),
                    max( 200, (int) ( $src[2] ?? 630 ) ),
                    $caption,
                    '',
                    (string) ( get_post_mime_type( $thumb_id ) ?: 'image/jpeg' )
                );
            }
        }
        return self::build_licensed_image_object( $fallback_url, 1200, 630, $caption, '', 'image/png' );
    }

    private static function resolve_person_node( int $author_id, string $fallback_name, string $site_url ): array {
        $name = $author_id > 0 ? (string) get_the_author_meta( 'display_name', $author_id ) : '';
        if ( '' === $name ) {
            $name = $fallback_name;
        }
        $url  = $author_id > 0 ? (string) get_author_posts_url( $author_id ) : $site_url;
        $node = array(
            '@type' => 'Person',
            'name'  => $name,
            'url'   => $url ?: $site_url,
        );
        if ( $author_id > 0 ) {
            $job_title = trim( (string) get_user_meta( $author_id, '_hs_work_title', true ) );
            if ( '' === $job_title ) {
                $user_obj = get_userdata( $author_id );
                $roles    = ( $user_obj instanceof \WP_User ) ? (array) $user_obj->roles : array();
                $job_title = in_array( 'administrator', $roles, true )
                    ? 'Principal Security Researcher'
                    : ( in_array( 'editor', $roles, true ) ? 'Senior Technical Editor' : 'Technical Contributor' );
            }
            $node['jobTitle'] = $job_title;

            $bio = trim( wp_strip_all_tags( (string) get_user_meta( $author_id, 'description', true ) ) );
            if ( '' !== $bio ) {
                $node['description'] = wp_html_excerpt( $bio, 260, '...' );
            }

            $same_as = array();
            $u_url   = trim( (string) get_the_author_meta( 'user_url', $author_id ) );
            if ( '' !== $u_url ) {
                $same_as[] = esc_url_raw( $u_url );
            }
            foreach ( array( '_hs_social_github', '_hs_social_twitter', '_hs_social_youtube', '_hs_social_linkedin' ) as $sm_key ) {
                $sm_val = trim( (string) get_user_meta( $author_id, $sm_key, true ) );
                if ( '' !== $sm_val && filter_var( $sm_val, FILTER_VALIDATE_URL ) ) {
                    $same_as[] = esc_url_raw( $sm_val );
                }
            }
            $same_as = array_values( array_unique( array_filter( $same_as ) ) );
            if ( ! empty( $same_as ) ) {
                $node['sameAs'] = $same_as;
            }
        }
        return $node;
    }

    private static function resolve_article_section( int $post_id, string $default_section ): string {
        if ( ! $post_id ) {
            return $default_section;
        }
        foreach ( array( 'category', 'news_category', 'hs_faculty', 'hs_topic', 'device_brand' ) as $tax ) {
            $terms = get_the_terms( $post_id, $tax );
            if ( ! empty( $terms ) && ! is_wp_error( $terms ) && isset( $terms[0] ) && 'uncategorized' !== $terms[0]->slug ) {
                return (string) $terms[0]->name;
            }
        }
        return $default_section;
    }

    private static function detect_content_language( int $post_id ): string {
        if ( ! $post_id ) {
            return 'en';
        }
        $lang = (string) get_post_meta( $post_id, '_hs_language', true );
        if ( '' !== $lang ) {
            return $lang;
        }
        $title = (string) get_the_title( $post_id );
        return preg_match( '/[\x{0980}-\x{09FF}]/u', $title ) ? 'bn' : 'en';
    }

    private static function to_iso8601_duration( string $raw ): string {
        $raw = trim( $raw );
        if ( '' === $raw ) {
            return 'PT10M';
        }
        if ( str_starts_with( strtoupper( $raw ), 'PT' ) ) {
            return strtoupper( $raw );
        }
        $parts = array_map( 'intval', explode( ':', $raw ) );
        if ( 3 === count( $parts ) ) {
            return sprintf( 'PT%dH%dM%dS', max( 0, $parts[0] ), max( 0, $parts[1] ), max( 0, $parts[2] ) );
        }
        if ( 2 === count( $parts ) ) {
            return sprintf( 'PT%dM%dS', max( 0, $parts[0] ), max( 0, $parts[1] ) );
        }
        $mins = max( 1, (int) preg_replace( '/[^0-9]/', '', $raw ) );
        return 'PT' . $mins . 'M';
    }

    /**
     * Extract verified official external source URLs from editorial `.hs-art-sources` blocks for Schema `citation`.
     *
     * @return array<int,string>
     */
    private static function extract_verified_citations_from_html( string $html ): array {
        if ( '' === $html || ! str_contains( $html, 'hs-art-sources' ) ) {
            return array();
        }
        $urls = array();
        if ( preg_match( '#<aside[^>]*hs-art-sources[^>]*>.*?</aside>#is', $html, $sec ) ) {
            if ( preg_match_all( '#href=["\'](https://[^"\']+)["\']#i', $sec[0], $links ) ) {
                foreach ( array_unique( $links[1] ) as $u ) {
                    $clean = esc_url_raw( $u );
                    if ( '' !== $clean && ! str_contains( $clean, 'hackersshikkhok.com' ) ) {
                        $urls[] = $clean;
                    }
                    if ( count( $urls ) >= 4 ) {
                        break;
                    }
                }
            }
        }
        return $urls;
    }

    /**
     * Extract structured FAQPage JSON-LD from editorial `<details>` / `.hs-art-faq` Q&A sections (min 2 pairs).
     *
     * @return array<string,mixed>|null
     */
    private static function extract_faq_schema_from_html( string $html, string $current_url ): ?array {
        if ( '' === $html || ( ! str_contains( $html, '<details' ) && ! str_contains( $html, 'hs-art-faq' ) ) ) {
            return null;
        }
        $entities = array();
        if ( preg_match_all( '#<details[^>]*>\s*<summary[^>]*>(.*?)</summary>(.*?)</details>#is', $html, $matches, PREG_SET_ORDER ) ) {
            foreach ( array_slice( $matches, 0, 6 ) as $m ) {
                $q = trim( html_entity_decode( wp_strip_all_tags( $m[1] ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
                $a = trim( html_entity_decode( wp_strip_all_tags( $m[2] ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
                if ( mb_strlen( $q ) >= 10 && mb_strlen( $a ) >= 20 ) {
                    $entities[] = array(
                        '@type'          => 'Question',
                        'name'           => $q,
                        'acceptedAnswer' => array(
                            '@type' => 'Answer',
                            'text'  => wp_html_excerpt( $a, 600, '...' ),
                        ),
                    );
                }
            }
        }
        if ( count( $entities ) < 2 ) {
            return null;
        }
        return array(
            '@type'      => 'FAQPage',
            '@id'        => $current_url . '#faq',
            'mainEntity' => $entities,
        );
    }

    /**
     * Build Google BreadcrumbList Schema across ALL CPTs, tools, archives & taxonomies.
     *
     * @param array<string,mixed> $tool_ctx
     */
    private static function build_breadcrumbs_schema( array $tool_ctx, string $breadcrumb_id = '' ): array {
        $site_url = home_url( '/' );
        $items    = array(
            array(
                '@type'    => 'ListItem',
                'position' => 1,
                'name'     => 'Home',
                'item'     => $site_url,
            ),
        );

        $cpt_hubs = array(
            'device_review'      => array( 'Device Reviews', 'device-reviews/' ),
            'device_price'       => array( 'Device Prices', 'device-prices/' ),
            'tech_news'          => array( 'Tech News', 'tech-news/' ),
            'hs_course'          => array( 'Academy Courses', 'courses/' ),
            'hs_cyber_lab'       => array( 'Cyber Labs', 'cyber-labs/' ),
            'hs_elite_challenge' => array( 'Elite Challenges', 'challenges/' ),
            'hs_question'        => array( 'Community Forum', 'forum/' ),
            'tutorials'          => array( 'Tutorials', 'tutorials/' ),
            'cyber'              => array( 'Cyber Guides', 'cyber/' ),
            'troubleshooting'    => array( 'Troubleshooting', 'troubleshooting/' ),
            'projects'           => array( 'Projects', 'projects/' ),
            'code'               => array( 'Code Library', 'code/' ),
            'hs_video'           => array( 'Video Briefings', 'videos/' ),
            'hs_resource'        => array( 'Resources', 'resources/' ),
            'hs_notice'          => array( 'Notices', 'notices/' ),
            'hs_generated_app'   => array( 'App Studio', 'app-project/' ),
        );

        if ( ! empty( $tool_ctx['is_single_tool'] ) && ! empty( $tool_ctx['tool'] ) ) {
            $t_id   = (string) $tool_ctx['slug'];
            $t_name = (string) ( $tool_ctx['tool']['name'] ?? $t_id );
            $pillar = VerifiedToolsCatalog::resolve_pillar_slug( $t_id, (string) ( $tool_ctx['tool']['category'] ?? '' ) );
            $p_lbl  = VerifiedToolsCatalog::get_pillar_label( $pillar );

            $items[] = array( '@type' => 'ListItem', 'position' => 2, 'name' => 'Tools', 'item' => $site_url . 'tools/' );
            $items[] = array( '@type' => 'ListItem', 'position' => 3, 'name' => $p_lbl, 'item' => $site_url . 'tools/category/' . rawurlencode( $pillar ) . '/' );
            $items[] = array( '@type' => 'ListItem', 'position' => 4, 'name' => $t_name, 'item' => $tool_ctx['url'] );
        } elseif ( ! empty( $tool_ctx['is_hub'] ) ) {
            $items[] = array( '@type' => 'ListItem', 'position' => 2, 'name' => 'Tools', 'item' => $site_url . 'tools/' );
            if ( ! empty( $tool_ctx['hub_cat'] ) ) {
                $items[] = array( '@type' => 'ListItem', 'position' => 3, 'name' => ucwords( str_replace( '-', ' ', (string) $tool_ctx['hub_cat'] ) ), 'item' => $tool_ctx['url'] );
            } elseif ( ! empty( $tool_ctx['hub_view'] ) ) {
                $items[] = array( '@type' => 'ListItem', 'position' => 3, 'name' => ucfirst( (string) $tool_ctx['hub_view'] ), 'item' => $tool_ctx['url'] );
            }
        } elseif ( is_singular() ) {
            $pid = (int) get_the_ID();
            $pt  = (string) get_post_type( $pid );
            if ( isset( $cpt_hubs[ $pt ] ) ) {
                $items[] = array( '@type' => 'ListItem', 'position' => 2, 'name' => $cpt_hubs[ $pt ][0], 'item' => $site_url . $cpt_hubs[ $pt ][1] );
                $items[] = array( '@type' => 'ListItem', 'position' => 3, 'name' => get_the_title( $pid ), 'item' => get_permalink( $pid ) );
            } elseif ( 'post' === $pt ) {
                $cats = get_the_category( $pid );
                $pos  = 2;
                if ( ! empty( $cats ) && ! is_wp_error( $cats[0] ) && 'uncategorized' !== $cats[0]->slug ) {
                    $c_link = get_category_link( (int) $cats[0]->term_id );
                    if ( ! is_wp_error( $c_link ) ) {
                        $items[] = array( '@type' => 'ListItem', 'position' => $pos++, 'name' => $cats[0]->name, 'item' => (string) $c_link );
                    }
                }
                $items[] = array( '@type' => 'ListItem', 'position' => $pos, 'name' => get_the_title( $pid ), 'item' => get_permalink( $pid ) );
            } elseif ( 'page' === $pt && ! is_front_page() ) {
                $ancestors = array_reverse( get_post_ancestors( $pid ) );
                $pos       = 2;
                foreach ( $ancestors as $anc_id ) {
                    $items[] = array( '@type' => 'ListItem', 'position' => $pos++, 'name' => get_the_title( $anc_id ), 'item' => get_permalink( $anc_id ) );
                }
                $items[] = array( '@type' => 'ListItem', 'position' => $pos, 'name' => get_the_title( $pid ), 'item' => get_permalink( $pid ) );
            }
        } elseif ( is_tax( 'hs_faculty' ) || '' !== sanitize_key( (string) get_query_var( 'hs_faculty_slug' ) ) ) {
            $fac_bc_slug = sanitize_key( (string) get_query_var( 'hs_faculty_slug' ) );
            $fac_bc_name = '' !== $fac_bc_slug ? ucwords( str_replace( array( '-', '_' ), ' ', $fac_bc_slug ) ) : 'Faculty';
            if ( is_tax( 'hs_faculty' ) ) {
                $term = get_queried_object();
                if ( $term instanceof \WP_Term ) {
                    $fac_bc_slug = sanitize_key( $term->slug );
                    $fac_bc_name = $term->name;
                }
            }
            $items[] = array( '@type' => 'ListItem', 'position' => 2, 'name' => 'Academy Courses', 'item' => $site_url . 'courses/' );
            if ( '' !== $fac_bc_slug ) {
                $items[] = array( '@type' => 'ListItem', 'position' => 3, 'name' => $fac_bc_name, 'item' => $site_url . 'courses/faculty/' . rawurlencode( $fac_bc_slug ) . '/' );
            }
        } elseif ( is_category() || is_tag() || is_tax() ) {
            $term = get_queried_object();
            if ( $term instanceof \WP_Term ) {
                $tlink   = get_term_link( $term );
                $items[] = array( '@type' => 'ListItem', 'position' => 2, 'name' => 'Categories', 'item' => $site_url . 'categories/' );
                if ( ! is_wp_error( $tlink ) ) {
                    $items[] = array( '@type' => 'ListItem', 'position' => 3, 'name' => $term->name, 'item' => (string) $tlink );
                }
            }
        } elseif ( is_post_type_archive() ) {
            $pt_obj = get_queried_object();
            $pt_key = ( $pt_obj instanceof \WP_Post_Type ) ? $pt_obj->name : '';
            if ( '' !== $pt_key && isset( $cpt_hubs[ $pt_key ] ) ) {
                $items[] = array( '@type' => 'ListItem', 'position' => 2, 'name' => $cpt_hubs[ $pt_key ][0], 'item' => $site_url . $cpt_hubs[ $pt_key ][1] );
            }
        }

        if ( count( $items ) <= 1 ) {
            return array();
        }

        $schema = array(
            '@type'           => 'BreadcrumbList',
            'itemListElement' => $items,
        );
        if ( '' !== $breadcrumb_id ) {
            $schema['@id'] = $breadcrumb_id;
        }
        return $schema;
    }

    /**
     * Render complete OpenGraph, Twitter/X & Meta Description Tags with universal 1200x630 PNG thumbnails.
     */
    public static function render_meta_and_opengraph(): void {
        if ( is_admin() || is_feed() || is_trackback() ) {
            return;
        }
        if ( class_exists( __NAMESPACE__ . '\SeoEngine' ) && SeoEngine::has_external_seo_plugin() ) {
            return;
        }

        $tool_count = 118;
        if ( function_exists( 'hs_get_tools_catalog_summary_cached' ) ) {
            $summary    = hs_get_tools_catalog_summary_cached();
            $tool_count = max( 1, (int) ( $summary['verified_count'] ?? 118 ) );
        } elseif ( class_exists( UniversalToolRegistry::class ) && ( '' !== get_query_var( 'hs_tool' ) || str_starts_with( ltrim( (string) ( $GLOBALS['wp']->request ?? '' ), '/' ), 'tools' ) ) ) {
            $tool_count = max( 1, count( UniversalToolRegistry::get_verified_tools() ) );
        }

        $has_og_engine = class_exists( SocialShareImageEngine::class );
        $tool_ctx      = self::resolve_active_tool_context();
        $post_id       = is_singular() ? (int) get_the_ID() : 0;
        $site_name     = 'HackersShikkhok';
        $og_title      = wp_get_document_title();
        $og_type       = 'website';
        $meta_desc     = "HackersShikkhok — Bangladesh's Cybersecurity Academy, Community Q&A, Device Reviews, and {$tool_count} Free Browser Developer Tools.";
        $req_path      = trim( (string) ( $GLOBALS['wp']->request ?? '' ), '/' );
        $current_url   = self::resolve_current_canonical_url( $tool_ctx, $post_id, home_url( '/' ) );
        $og_data       = array(
            'url'    => $has_og_engine ? SocialShareImageEngine::get_default_brand_og_url() : home_url( '/wp-content/themes/hackersshikkhok-theme/assets/images/og-preview.png' ),
            'width'  => 1200,
            'height' => 630,
            'mime'   => 'image/png',
        );
        $pub_time        = '';
        $mod_time        = '';
        $article_section = '';
        $meta_keywords   = '';

        $fac_slug     = sanitize_key( (string) get_query_var( 'hs_faculty_slug' ) );
        $course_q     = ( 'academy' === $req_path || is_page( 'academy' ) ) && ! empty( $_GET['course_id'] )
            ? sanitize_title( wp_unslash( (string) $_GET['course_id'] ) )
            : '';
        $faculty_q    = ( 'academy' === $req_path || is_page( 'academy' ) ) && ! empty( $_GET['faculty'] )
            ? sanitize_key( wp_unslash( (string) $_GET['faculty'] ) )
            : $fac_slug;

        $hub_page_map = array(
            'courses'         => 'courses',
            'academy'         => 'courses',
            'forum'           => 'forum',
            'questions'       => 'forum',
            'categories'      => 'categories',
            'device-reviews'  => 'reviews',
            'device-prices'   => 'prices',
            'tech-news'       => 'news',
            'cyber'           => 'cyber',
            'tutorials'       => 'tutorials',
            'troubleshooting' => 'troubleshooting',
            'code'            => 'code',
            'projects'        => 'projects',
        );

        $trust_seo_map = array(
            'verify-certificate'   => array(
                'Verify Academy Certificate (HMAC-SHA256) | ' . $site_name,
                'Cryptographically verify HackersShikkhok Cyber Academy certificates and issued credential hashes using HMAC-SHA256 instant verification.',
                'courses',
            ),
            'about-us'             => array(
                'About HackersShikkhok — Cybersecurity Academy & Open Engineering Hub',
                "Learn about HackersShikkhok: independent ethical cybersecurity education, {$tool_count}+ zero-upload browser tools, engineering guides, and editorial governance.",
                'home',
            ),
            'contact-us'           => array(
                'Contact HackersShikkhok — Support, Editorial & Security Desk',
                'Reach HackersShikkhok editorial, technical support, responsible security disclosure, DMCA, or partnership desks via instant REST dispatch or email.',
                'home',
            ),
            'privacy'              => array(
                'Privacy Policy & Zero-Telemetry Architecture | ' . $site_name,
                'Read HackersShikkhok privacy protections: client-side browser sandbox processing, GDPR/CCPA rights, and Google AdSense transparency.',
                'home',
            ),
            'terms'                => array(
                'Terms of Service & White-Hat Ethical Charter | ' . $site_name,
                'Terms governing HackersShikkhok Cyber Academy courses, HMAC certificates, browser developer tools, and authorized ethical security learning.',
                'home',
            ),
            'cookie-policy'        => array(
                'Cookie & Local Storage Policy + Browser Controls | ' . $site_name,
                'Inspect and clear local browser storage keys anytime and review essential session cookies and Google AdSense disclosures on HackersShikkhok.',
                'home',
            ),
            'disclaimer'           => array(
                'Legal Disclaimer & Defensive Fair Use Policy | ' . $site_name,
                'Ethical cybersecurity scope, authorized testing rules, Bangladesh hardware market pricing disclaimer, and sandbox verification guidance.',
                'home',
            ),
            'dmca'                 => array(
                'DMCA & Intellectual Property Notice Protocol | ' . $site_name,
                'Submit copyright and DMCA notices to HackersShikkhok with structured 24-48 hour review and remediation procedures.',
                'home',
            ),
            'editorial-guidelines' => array(
                'Editorial Guidelines, Review Standards & Corrections Policy | ' . $site_name,
                'How HackersShikkhok authors, verifies, peer-reviews, and corrects cybersecurity tutorials, code guides, hardware reviews, and browser tools.',
                'home',
            ),
        );

        // 1. Single Tool Page (`/tools/{slug}/`)
        if ( ! empty( $tool_ctx['is_single_tool'] ) && ! empty( $tool_ctx['tool'] ) ) {
            $slug        = (string) $tool_ctx['slug'];
            $t_name      = (string) ( $tool_ctx['tool']['name'] ?? $slug );
            $t_desc      = (string) ( $tool_ctx['tool']['short_desc'] ?? '' );
            $t_docs      = VerifiedToolsCatalog::get_tool_documentation( $tool_ctx['tool'] );
            $t_aliases   = ! empty( $t_docs['aliases'] ) && is_array( $t_docs['aliases'] )
                ? array_values( array_slice( array_filter( array_map( 'strval', $t_docs['aliases'] ) ), 0, 6 ) )
                : array();
            $t_kw        = trim( (string) ( $tool_ctx['tool']['keywords'] ?? '' ) );
            $meta_keywords = trim( $t_kw . ( ! empty( $t_aliases ) ? ( '' !== $t_kw ? ', ' : '' ) . implode( ', ', $t_aliases ) : '' ) );
            $current_url = (string) $tool_ctx['url'];
            $og_type     = 'website';
            $og_data['url'] = $has_og_engine
                ? SocialShareImageEngine::get_tool_banner_url( $slug )
                : home_url( '/wp-json/hackersshikkhok/v1/tools/banner/' . sanitize_key( $slug ) );
            $og_title    = $t_name . ' — Free Online Developer Tool | ' . $site_name;
            if ( 'text-to-file' === $slug ) {
                $meta_desc = 'Make and download a .txt file online directly in your browser. Zero server uploads, auto-saved drafts, full UTF-8 Bengali & English support.';
            } else {
                $meta_desc = $t_desc ?: "Use {$t_name} online for free inside your browser with zero uploads and instant deterministic results on HackersShikkhok.";
            }
        }
        // 2. Tools Hub, Views (`/tools/popular|trending|latest/`), & Category Filter (`/tools/category/{slug}/`)
        elseif ( ! empty( $tool_ctx['is_hub'] ) ) {
            $sub         = (string) ( $tool_ctx['hub_cat'] ?: $tool_ctx['hub_view'] );
            $current_url = (string) ( $tool_ctx['url'] ?: home_url( '/tools/' ) );
            if ( $has_og_engine ) {
                $og_data = SocialShareImageEngine::resolve_hub_og_image( 'tools', $sub );
            }
            if ( ! empty( $tool_ctx['hub_cat'] ) ) {
                $cat_lbl   = ucwords( str_replace( array( '-', '_' ), ' ', (string) $tool_ctx['hub_cat'] ) );
                $og_title  = "{$cat_lbl} — Free Online Browser Tools | {$site_name}";
                $meta_desc = "Browse verified {$cat_lbl} online tools on HackersShikkhok. Runs locally in browser RAM with zero server uploads.";
            } elseif ( ! empty( $tool_ctx['hub_view'] ) ) {
                $view_lbl  = ucfirst( (string) $tool_ctx['hub_view'] );
                $og_title  = "{$view_lbl} Online Developer Tools ({$tool_count}+) | {$site_name}";
                $meta_desc = "Discover {$view_lbl} client-side developer, encoding, network, and cybersecurity tools on HackersShikkhok.";
            } else {
                $og_title  = "HackersShikkhok Tools Center — {$tool_count}+ Free Online Developer & Cyber Tools";
                $meta_desc = "Explore {$tool_count} free online developer, text, encoding, network, and cybersecurity tools on HackersShikkhok. Runs locally in your browser with zero uploads.";
            }
        }
        // 3. Academy Course Query (`/academy/?course_id=slug`)
        elseif ( '' !== $course_q ) {
            $found_id = 0;
            $matches  = get_posts( array(
                'post_type'      => 'hs_course',
                'post_status'    => 'publish',
                'posts_per_page' => 1,
                'fields'         => 'ids',
                'meta_key'       => '_hs_course_slug_id',
                'meta_value'     => $course_q,
                'no_found_rows'  => true,
            ) );
            if ( ! empty( $matches[0] ) ) {
                $found_id = (int) $matches[0];
            } else {
                $by_slug = get_page_by_path( $course_q, OBJECT, 'hs_course' );
                if ( $by_slug instanceof \WP_Post && 'publish' === $by_slug->post_status ) {
                    $found_id = (int) $by_slug->ID;
                }
            }
            if ( $found_id > 0 ) {
                $og_type         = 'article';
                $og_title        = get_the_title( $found_id ) . ' — Cybersecurity Academy | ' . $site_name;
                $meta_desc       = wp_strip_all_tags( (string) get_the_excerpt( $found_id ) ) ?: $meta_desc;
                $pub_time        = (string) get_the_date( 'c', $found_id );
                $mod_time        = (string) get_the_modified_date( 'c', $found_id );
                $article_section = self::resolve_article_section( $found_id, 'Cybersecurity Academy' );
                if ( $has_og_engine ) {
                    $og_data = SocialShareImageEngine::resolve_post_og_image( $found_id );
                }
            } else {
                $c_label   = ucwords( str_replace( '-', ' ', $course_q ) );
                $og_type   = 'article';
                $og_title  = "{$c_label} — Cybersecurity Academy Course | {$site_name}";
                $meta_desc = "Learn {$c_label} with structured modules, interactive cyber labs, and verified certificates on HackersShikkhok Academy.";
                if ( $has_og_engine ) {
                    $og_data = SocialShareImageEngine::resolve_hub_og_image( 'courses', $course_q );
                }
            }
        }
        // 4. Academy Faculty Route (`/courses/faculty/{slug}/` or `/academy/?faculty={slug}`)
        elseif ( '' !== $faculty_q ) {
            $fac_term  = get_term_by( 'slug', $faculty_q, 'hs_faculty' );
            $fac_label = ( $fac_term instanceof \WP_Term ) ? (string) $fac_term->name : ucwords( str_replace( array( '-', '_' ), ' ', $faculty_q ) );
            $og_title  = "{$fac_label} Courses — Cybersecurity Academy | {$site_name}";
            $meta_desc = "Structured practical labs, video tracks, and verifiable certification courses in {$fac_label} at HackersShikkhok Academy.";
            if ( $has_og_engine ) {
                $og_data = ( $fac_term instanceof \WP_Term )
                    ? SocialShareImageEngine::resolve_term_og_image( $fac_term )
                    : SocialShareImageEngine::resolve_hub_og_image( 'courses', $faculty_q );
            }
        }
        // 5. Category, Tag, Topic, Faculty, News Category, Device Brand Archives
        elseif ( is_category() || is_tag() || is_tax() ) {
            $term = get_queried_object();
            if ( $term instanceof \WP_Term ) {
                $tlink = get_term_link( $term );
                if ( ! is_wp_error( $tlink ) ) {
                    $current_url = (string) $tlink;
                }
                $t_desc = trim( wp_strip_all_tags( (string) term_description( $term->term_id, $term->taxonomy ) ) );
                $og_title  = $term->name . ' — Articles, Guides & Labs | ' . $site_name;
                $meta_desc = '' !== $t_desc
                    ? $t_desc
                    : "Explore verified tutorials, engineering articles, and cybersecurity guides under {$term->name} on HackersShikkhok.";
                if ( $has_og_engine ) {
                    $og_data = SocialShareImageEngine::resolve_term_og_image( $term );
                }
            }
        }
        // 6. CPT Archives (`/courses/`, `/forum/`, `/questions/`, `/device-reviews/`, `/device-prices/`, `/tech-news/`, etc.)
        elseif ( is_post_type_archive() ) {
            $pt_obj = get_queried_object();
            $pt_key = ( $pt_obj instanceof \WP_Post_Type ) ? $pt_obj->name : '';
            $pt_hub_map = array(
                'hs_course'          => array( 'courses', 'HackersShikkhok Cybersecurity Academy & Courses', 'Structured hands-on cybersecurity, Linux, networking & full-stack courses with interactive labs and certificates.' ),
                'hs_cyber_lab'       => array( 'courses', 'Interactive Cyber Defense Labs | ' . $site_name, 'Practice ethical hacking, packet analysis & secure engineering in interactive labs.' ),
                'hs_elite_challenge' => array( 'courses', 'Elite CTF & Security Challenges | ' . $site_name, 'Test real-world exploitation defense and debugging challenges on HackersShikkhok.' ),
                'hs_question'        => array( 'forum', 'Community Q&A & Tech Forum | ' . $site_name, 'Ask technical cybersecurity & programming questions and learn from verified community solutions.' ),
                'device_review'      => array( 'reviews', 'Independent Tech & Hardware Reviews | ' . $site_name, 'In-depth benchmarks, pros/cons breakdowns, and real-world reviews for laptops & phones.' ),
                'device_price'       => array( 'prices', 'Verified Device Prices in Bangladesh | ' . $site_name, 'Latest BDT prices, variants, retail availability, and technical specs across Bangladesh.' ),
                'tech_news'          => array( 'news', 'Tech News & Cybersecurity Briefings | ' . $site_name, 'Breaking security advisories, zero-day alerts, AI engineering updates, and tech news.' ),
                'tutorials'          => array( 'tutorials', 'Practical Cybersecurity, Linux & Dev Tutorials | ' . $site_name, 'Step-by-step engineering tutorials, server hardening guides & practical workshops.' ),
                'cyber'              => array( 'cyber', 'Cybersecurity Defense & Ethical Hacking Guides | ' . $site_name, 'OWASP Top 10 defense, SOC workflows & ethical cybersecurity guides.' ),
                'code'               => array( 'code', 'Verified Code Vault & Snippets Library | ' . $site_name, 'Audited PHP, Python, Bash & TypeScript snippets reviewed for production security.' ),
                'projects'           => array( 'projects', 'Open Source Engineering & Security Projects | ' . $site_name, 'Practical open-source cybersecurity & software engineering project architectures.' ),
                'troubleshooting'    => array( 'troubleshooting', 'Server, Linux & WordPress Troubleshooting Fixes | ' . $site_name, 'Root-cause diagnostics and production fixes for Linux, DNS, SSL & WordPress.' ),
            );
            $hub_id = $pt_hub_map[ $pt_key ][0] ?? ( $pt_key ?: 'home' );
            if ( isset( $pt_hub_map[ $pt_key ] ) ) {
                $og_title  = $pt_hub_map[ $pt_key ][1];
                $meta_desc = $pt_hub_map[ $pt_key ][2];
            }
            if ( $has_og_engine ) {
                $og_data = SocialShareImageEngine::resolve_hub_og_image( $hub_id );
            }
        }
        // 7. Author Archives
        elseif ( is_author() ) {
            $author = get_queried_object();
            if ( $author instanceof \WP_User ) {
                $current_url = (string) get_author_posts_url( (int) $author->ID );
                $og_title    = $author->display_name . ' — Author & Instructor Profile | ' . $site_name;
                $bio         = trim( wp_strip_all_tags( (string) get_user_meta( (int) $author->ID, 'description', true ) ) );
                $meta_desc   = '' !== $bio ? $bio : "Read published cybersecurity guides, coding tutorials, and community answers by {$author->display_name} on HackersShikkhok.";
                if ( $has_og_engine ) {
                    $og_data = SocialShareImageEngine::resolve_hub_og_image( 'author', (string) $author->user_nicename );
                }
            }
        }
        // 8. Front Page / Home
        elseif ( is_front_page() || is_home() ) {
            $current_url = home_url( '/' );
            $og_title    = "HackersShikkhok — Cybersecurity Academy, {$tool_count}+ Free Dev Tools, Q&A Forum & Tech Portal";
            $meta_desc   = "Learn ethical cybersecurity & software engineering in Bengali & English, run {$tool_count}+ zero-upload browser tools, join Q&A discussions, and check verified device benchmarks.";
            if ( $has_og_engine ) {
                $og_data = SocialShareImageEngine::resolve_hub_og_image( 'home' );
            }
        }
        // 9. Singular Posts, Courses, Q&As, Reviews, Prices, News & Pages
        elseif ( $post_id ) {
            $pt = (string) get_post_type( $post_id );
            if ( 'page' === $pt && isset( $trust_seo_map[ $req_path ] ) ) {
                $og_title  = $trust_seo_map[ $req_path ][0];
                $meta_desc = $trust_seo_map[ $req_path ][1];
                if ( $has_og_engine && ! has_post_thumbnail( $post_id ) ) {
                    $og_data = SocialShareImageEngine::resolve_hub_og_image( $trust_seo_map[ $req_path ][2] );
                }
            } elseif ( 'page' === $pt && isset( $hub_page_map[ $req_path ] ) && ! has_post_thumbnail( $post_id ) ) {
                $hub_slug = $hub_page_map[ $req_path ];
                if ( $has_og_engine ) {
                    $og_data = SocialShareImageEngine::resolve_hub_og_image( $hub_slug );
                }
                if ( 'courses' === $hub_slug ) {
                    $meta_desc = 'Master practical cybersecurity, Linux, networking, and full-stack coding with structured video courses, labs & certificates.';
                } elseif ( 'forum' === $hub_slug ) {
                    $meta_desc = 'Ask technical questions, solve real bugs, and earn reputation in Bangladesh\'s Cybersecurity & Developer Forum.';
                } elseif ( 'categories' === $hub_slug ) {
                    $meta_desc = 'Browse all knowledge categories, cybersecurity pillars, Linux tutorials, coding vault & device intelligence guides.';
                }
            } else {
                $custom_desc = get_post_meta( $post_id, '_hs_seo_custom_desc', true );
                if ( ! empty( $custom_desc ) ) {
                    $meta_desc = (string) $custom_desc;
                } elseif ( has_excerpt( $post_id ) ) {
                    $meta_desc = wp_strip_all_tags( (string) get_the_excerpt( $post_id ) );
                } else {
                    $body_snippet = wp_strip_all_tags( (string) get_post_field( 'post_content', $post_id ) );
                    if ( '' !== trim( $body_snippet ) ) {
                        $meta_desc = wp_html_excerpt( preg_replace( '/\s+/', ' ', trim( $body_snippet ) ), 160, '...' );
                    }
                }

                if ( $has_og_engine ) {
                    $og_data = SocialShareImageEngine::resolve_post_og_image( $post_id );
                } elseif ( has_post_thumbnail( $post_id ) ) {
                    $thumb = get_the_post_thumbnail_url( $post_id, 'large' );
                    if ( $thumb ) {
                        $og_data['url'] = (string) $thumb;
                    }
                }

                if ( 'device_price' === $pt ) {
                    $og_type = 'product';
                } elseif ( 'page' !== $pt ) {
                    $og_type         = 'article';
                    $pub_time        = (string) get_the_date( 'c', $post_id );
                    $mod_time        = (string) get_the_modified_date( 'c', $post_id );
                    $article_section = self::resolve_article_section( $post_id, 'Cybersecurity & Engineering' );
                }
            }
        }
        // 10. Custom Rewrite Hubs Without Matching WP Query Post (e.g. `/courses/`, `/forum/`, `/categories/`, trust pages)
        elseif ( isset( $trust_seo_map[ $req_path ] ) ) {
            $og_title  = $trust_seo_map[ $req_path ][0];
            $meta_desc = $trust_seo_map[ $req_path ][1];
            if ( $has_og_engine ) {
                $og_data = SocialShareImageEngine::resolve_hub_og_image( $trust_seo_map[ $req_path ][2] );
            }
        } elseif ( isset( $hub_page_map[ $req_path ] ) ) {
            $hub_slug = $hub_page_map[ $req_path ];
            if ( $has_og_engine ) {
                $og_data = SocialShareImageEngine::resolve_hub_og_image( $hub_slug );
            }
            if ( 'courses' === $hub_slug ) {
                $og_title  = "HackersShikkhok Cybersecurity Academy & Courses | {$site_name}";
                $meta_desc = 'Hands-on cybersecurity, Linux, networking & coding courses with interactive labs and verified certificates.';
            } elseif ( 'forum' === $hub_slug ) {
                $og_title  = "Community Q&A & Tech Forum | {$site_name}";
                $meta_desc = 'Ask technical questions, share verified fixes, and collaborate with Bangladesh cybersecurity & coding learners.';
            } elseif ( 'categories' === $hub_slug ) {
                $og_title  = "Knowledge Pillars & Category Directory | {$site_name}";
                $meta_desc = 'Explore all engineering categories, cyber tutorials, troubleshooting playbooks & code libraries on HackersShikkhok.';
            }
        }

        $clean_desc   = wp_trim_words( wp_strip_all_tags( $meta_desc ), 28, '...' );
        $og_url_raw   = (string) ( $og_data['url'] ?? '' );
        $og_secure    = ( str_starts_with( home_url( '/' ), 'https://' ) && str_starts_with( $og_url_raw, 'http://' ) )
            ? preg_replace( '#^http://#i', 'https://', $og_url_raw )
            : $og_url_raw;
        $og_mime      = (string) ( $og_data['mime'] ?? 'image/png' );
        $og_w         = max( 300, (int) ( $og_data['width'] ?? 1200 ) );
        $og_h         = max( 200, (int) ( $og_data['height'] ?? 630 ) );
        $lang         = self::detect_content_language( $post_id );
        $og_locale    = ( 'bn' === $lang ) ? 'bn_BD' : 'en_US';
        $og_alt_loc   = ( 'bn' === $lang ) ? 'en_US' : 'bn_BD';

        echo '<meta name="description" content="' . esc_attr( $clean_desc ) . '" />' . "\n";
        if ( '' !== $meta_keywords ) {
            echo '<meta name="keywords" content="' . esc_attr( $meta_keywords ) . '" />' . "\n";
        }
        echo '<meta property="og:locale" content="' . esc_attr( $og_locale ) . '" />' . "\n";
        echo '<meta property="og:locale:alternate" content="' . esc_attr( $og_alt_loc ) . '" />' . "\n";
        echo '<meta property="og:type" content="' . esc_attr( $og_type ) . '" />' . "\n";
        echo '<meta property="og:title" content="' . esc_attr( $og_title ) . '" />' . "\n";
        echo '<meta property="og:description" content="' . esc_attr( $clean_desc ) . '" />' . "\n";
        echo '<meta property="og:url" content="' . esc_url( $current_url ) . '" />' . "\n";
        echo '<meta property="og:site_name" content="' . esc_attr( $site_name ) . '" />' . "\n";
        echo '<meta property="og:image" content="' . esc_url( $og_url_raw ) . '" />' . "\n";
        echo '<meta property="og:image:secure_url" content="' . esc_url( (string) $og_secure ) . '" />' . "\n";
        echo '<meta property="og:image:type" content="' . esc_attr( $og_mime ) . '" />' . "\n";
        echo '<meta property="og:image:width" content="' . esc_attr( (string) $og_w ) . '" />' . "\n";
        echo '<meta property="og:image:height" content="' . esc_attr( (string) $og_h ) . '" />' . "\n";
        echo '<meta property="og:image:alt" content="' . esc_attr( $og_title ) . '" />' . "\n";
        if ( 'article' === $og_type && '' !== $pub_time ) {
            echo '<meta property="article:published_time" content="' . esc_attr( $pub_time ) . '" />' . "\n";
            echo '<meta property="article:modified_time" content="' . esc_attr( $mod_time ?: $pub_time ) . '" />' . "\n";
            if ( '' !== $article_section ) {
                echo '<meta property="article:section" content="' . esc_attr( $article_section ) . '" />' . "\n";
            }
        }
        echo '<meta name="twitter:card" content="summary_large_image" />' . "\n";
        echo '<meta name="twitter:site" content="@HackersShikkhok" />' . "\n";
        echo '<meta name="twitter:title" content="' . esc_attr( $og_title ) . '" />' . "\n";
        echo '<meta name="twitter:description" content="' . esc_attr( $clean_desc ) . '" />' . "\n";
        echo '<meta name="twitter:image" content="' . esc_url( $og_url_raw ) . '" />' . "\n";
        echo '<meta name="twitter:image:alt" content="' . esc_attr( $og_title ) . '" />' . "\n";

        $brand_icon = $has_og_engine ? SocialShareImageEngine::get_brand_logo_url() : HS_THEME_URI . '/assets/images/icon-512x512.png';
        $fav_48     = file_exists( HS_THEME_DIR . '/assets/images/favicon-48x48.png' ) ? HS_THEME_URI . '/assets/images/favicon-48x48.png' : $brand_icon;
        $apple_180  = file_exists( HS_THEME_DIR . '/assets/images/apple-touch-icon.png' ) ? HS_THEME_URI . '/assets/images/apple-touch-icon.png' : $brand_icon;
        if ( $has_og_engine && SocialShareImageEngine::resolve_override_attachment( 'brand_logo' ) ) {
            $fav_48    = $brand_icon;
            $apple_180 = $brand_icon;
        }
        echo '<link rel="icon" type="image/png" sizes="48x48" href="' . esc_url( $fav_48 ) . '" />' . "\n";
        echo '<link rel="icon" type="image/png" sizes="512x512" href="' . esc_url( $brand_icon ) . '" />' . "\n";
        echo '<link rel="apple-touch-icon" sizes="180x180" href="' . esc_url( $apple_180 ) . '" />' . "\n";
    }

    /**
     * High-Intent SEO Title Optimizer
     */
    public static function optimize_high_intent_search_title( array $title_parts ): array {
        $site_name = 'HackersShikkhok';
        $tool_ctx  = self::resolve_active_tool_context();

        // Guard against legacy 280-char GPT/earn-money blogdescription leaking into document <title>
        if ( isset( $title_parts['tagline'] ) ) {
            $tl = strtolower( (string) $title_parts['tagline'] );
            if ( str_contains( $tl, 'earn money' ) || str_contains( $tl, 'rewards' ) || mb_strlen( (string) $title_parts['tagline'] ) > 75 ) {
                unset( $title_parts['tagline'] );
            }
        }

        if ( $tool_ctx['is_single_tool'] && ! empty( $tool_ctx['tool'] ) ) {
            $slug = $tool_ctx['slug'];
            if ( 'text-to-file' === $slug ) {
                $title_parts['title'] = 'Make a TXT File in Your Browser — Free Online TXT File Maker | ' . $site_name;
            } else {
                $docs  = VerifiedToolsCatalog::get_tool_documentation( $tool_ctx['tool'] );
                $ht    = (string) ( $docs['hero_title'] ?? ( $tool_ctx['tool']['name'] ?? 'Developer Tool' ) );
                $title_parts['title'] = $ht . ' — Free Online Tool (100% Browser Privacy) | ' . $site_name;
            }
            unset( $title_parts['site'], $title_parts['tagline'] );
            return $title_parts;
        }

        if ( $tool_ctx['is_hub'] ) {
            $tool_count = class_exists( UniversalToolRegistry::class )
                ? max( 1, count( UniversalToolRegistry::get_verified_tools() ) )
                : 118;
            if ( ! empty( $tool_ctx['hub_view'] ) ) {
                $view_label = ucfirst( (string) $tool_ctx['hub_view'] );
                $title_parts['title'] = "{$view_label} Online Developer Tools ({$tool_count}+) | " . $site_name;
            } elseif ( ! empty( $tool_ctx['hub_cat'] ) ) {
                $cat_label = ucwords( str_replace( array( '-', '_' ), ' ', (string) $tool_ctx['hub_cat'] ) );
                $title_parts['title'] = "{$cat_label} — Free Online Browser Tools | " . $site_name;
            } else {
                $title_parts['title'] = "HackersShikkhok Tools — {$tool_count} Free Online Tools (Bangladesh & Global) | " . $site_name;
            }
            unset( $title_parts['site'], $title_parts['tagline'] );
            return $title_parts;
        }

        $fac_slug = sanitize_key( (string) get_query_var( 'hs_faculty_slug' ) );
        if ( '' !== $fac_slug ) {
            $fac_label = ucwords( str_replace( array( '-', '_' ), ' ', $fac_slug ) );
            $title_parts['title'] = "{$fac_label} Courses — Cybersecurity Academy | " . $site_name;
            unset( $title_parts['site'], $title_parts['tagline'] );
            return $title_parts;
        }

        if ( is_front_page() || is_home() ) {
            $title_parts['title'] = 'HackersShikkhok — Cybersecurity Academy, Free Browser Tools & Guides';
            unset( $title_parts['site'], $title_parts['tagline'] );
            return $title_parts;
        }

        $post_id = is_singular() ? (int) get_the_ID() : 0;

        if ( $post_id ) {
            $custom_title = get_post_meta( $post_id, '_hs_seo_custom_title', true );
            if ( ! empty( $custom_title ) ) {
                $title_parts['title'] = (string) $custom_title;
                unset( $title_parts['site'], $title_parts['tagline'] );
                return $title_parts;
            }
        }

        if ( is_singular( 'device_review' ) && $post_id ) {
            $dev_name             = get_post_meta( $post_id, '_hs_device_name', true ) ?: get_the_title( $post_id );
            $tpl                  = get_option( 'hs_seo_title_review', '{name} Review: Features, Pros, Cons & Verdict | ' . $site_name );
            $title_parts['title'] = str_replace( array( '{name}', '{site_name}' ), array( $dev_name, $site_name ), $tpl );
            unset( $title_parts['site'] );
        } elseif ( is_singular( 'device_price' ) && $post_id ) {
            $dev_name             = get_post_meta( $post_id, '_hs_price_device_name', true ) ?: get_the_title( $post_id );
            $bdt                  = (string) get_post_meta( $post_id, '_hs_price_bdt', true ) ?: '';
            $tpl                  = get_option( 'hs_seo_title_price', '{name} Price in Bangladesh: Variants & Specs | ' . $site_name );
            $title_parts['title'] = str_replace( array( '{name}', '{price}', '{site_name}' ), array( $dev_name, $bdt, $site_name ), $tpl );
            unset( $title_parts['site'] );
        } elseif ( is_singular( 'tech_news' ) && $post_id ) {
            $headline = get_the_title( $post_id );
            $tpl      = (string) get_option( 'hs_seo_title_news', '' );
            if ( '' === trim( $tpl ) || str_contains( $tpl, 'Features & Launch Details' ) || str_contains( $tpl, 'Features &amp; Launch Details' ) ) {
                $tpl = '{title} | Tech & Cybersecurity News | ' . $site_name;
            }
            $title_parts['title'] = str_replace( array( '{title}', '{site_name}', 'Hackers শিক্ষক' ), array( $headline, $site_name, $site_name ), $tpl );
            unset( $title_parts['site'] );
        } elseif ( is_singular( 'tutorials' ) && $post_id ) {
            $t                    = get_the_title( $post_id );
            $tpl                  = (string) get_option( 'hs_seo_title_tutorial', '{title}: Beginner\'s Guide | ' . $site_name );
            $title_parts['title'] = str_replace( array( '{title}', '{site_name}', 'Hackers শিক্ষক' ), array( $t, $site_name, $site_name ), $tpl );
            unset( $title_parts['site'] );
        } elseif ( is_singular( 'hs_course' ) ) {
            $title_parts['title'] = ( $title_parts['title'] ?? '' ) . ' — Free Cybersecurity Academy Course';
        } elseif ( is_singular( 'hs_question' ) ) {
            $title_parts['title'] = ( $title_parts['title'] ?? '' ) . ' — Community Q&A | ' . $site_name;
            unset( $title_parts['site'] );
        } else {
            $req_title_path = trim( (string) ( $GLOBALS['wp']->request ?? '' ), '/' );
            if ( is_post_type_archive() ) {
                $pt_obj         = get_queried_object();
                $pt_key         = ( $pt_obj instanceof \WP_Post_Type ) ? $pt_obj->name : '';
                $archive_titles = array(
                    'hs_course'          => 'Cybersecurity Academy & Free Hands-On Courses | ' . $site_name,
                    'hs_cyber_lab'       => 'Interactive Cyber Defense Labs | ' . $site_name,
                    'hs_elite_challenge' => 'Elite CTF & Security Challenges | ' . $site_name,
                    'hs_question'        => 'Community Q&A & Cybersecurity Forum | ' . $site_name,
                    'device_review'      => 'Independent Tech & Hardware Reviews | ' . $site_name,
                    'device_price'       => 'Verified Device Prices in Bangladesh (BDT) | ' . $site_name,
                    'tech_news'          => 'Tech News & Cybersecurity Briefings | ' . $site_name,
                    'tutorials'          => 'Practical Cybersecurity, Linux & Dev Tutorials | ' . $site_name,
                    'cyber'              => 'Cybersecurity Defense & Ethical Hacking Guides | ' . $site_name,
                    'code'               => 'Verified Code Vault & Snippets Library | ' . $site_name,
                    'projects'           => 'Open Source Engineering & Security Projects | ' . $site_name,
                    'troubleshooting'    => 'Server, Linux & WordPress Troubleshooting Fixes | ' . $site_name,
                    'hs_resource'        => 'Cybersecurity Checklists & Engineering Resources | ' . $site_name,
                    'hs_notice'          => 'Platform Announcements & Security Notices | ' . $site_name,
                );
                if ( '' !== $pt_key && isset( $archive_titles[ $pt_key ] ) ) {
                    $title_parts['title'] = $archive_titles[ $pt_key ];
                    unset( $title_parts['site'] );
                }
            } else {
                $trust_title_map = array(
                    'verify-certificate'   => 'Verify Academy Certificate (HMAC-SHA256) | ' . $site_name,
                    'about-us'             => 'About HackersShikkhok — Cybersecurity Academy & Open Engineering Hub',
                    'contact-us'           => 'Contact HackersShikkhok — Support, Editorial & Security Desk',
                    'privacy'              => 'Privacy Policy & Zero-Telemetry Architecture | ' . $site_name,
                    'terms'                => 'Terms of Service & White-Hat Ethical Charter | ' . $site_name,
                    'cookie-policy'        => 'Cookie & Local Storage Policy + Browser Controls | ' . $site_name,
                    'disclaimer'           => 'Legal Disclaimer & Defensive Fair Use Policy | ' . $site_name,
                    'dmca'                 => 'DMCA & Intellectual Property Notice Protocol | ' . $site_name,
                    'editorial-guidelines' => 'Editorial Guidelines, Review Standards & Corrections Policy | ' . $site_name,
                    'affiliate-disclosure' => 'Advertising & Editorial Independence Disclosure | ' . $site_name,
                    'security-bounty'      => 'Responsible Security Disclosure & Bug Bounty | ' . $site_name,
                    'categories'           => 'All Article Categories & Tech Pillars | ' . $site_name,
                    'courses'              => 'Cybersecurity Academy & Free Hands-On Courses | ' . $site_name,
                    'forum'                => 'Community Q&A & Cybersecurity Forum | ' . $site_name,
                    'device-reviews'       => 'Independent Tech & Hardware Reviews | ' . $site_name,
                    'device-prices'        => 'Verified Device Prices in Bangladesh (BDT) | ' . $site_name,
                    'tech-news'            => 'Tech News & Cybersecurity Briefings | ' . $site_name,
                    'academy'              => 'Cyber Defense Academy & LMS Hub | ' . $site_name,
                    'services'             => 'Cybersecurity Advisory & Auditing Services | ' . $site_name,
                    'members'              => 'Verified Instructors & Community Contributors | ' . $site_name,
                    'sitemap'              => 'Complete Platform Sitemap & Index | ' . $site_name,
                    'dashboard'            => 'Student Learning Portal & Activity Dashboard | ' . $site_name,
                    'balance'              => 'Member Reputation Points & Activity Ledger | ' . $site_name,
                    'new-post'             => 'Submit Technical Guide or Tutorial | ' . $site_name,
                    'profile'              => 'Member Profile & Progress | ' . $site_name,
                );
                if ( isset( $trust_title_map[ $req_title_path ] ) ) {
                    $title_parts['title'] = $trust_title_map[ $req_title_path ];
                    unset( $title_parts['site'] );
                }
            }
        }

        if ( isset( $title_parts['site'] ) ) {
            $title_parts['site'] = $site_name;
        }
        if ( ! empty( $title_parts['title'] ) ) {
            $title_parts['title'] = str_ireplace(
                array( 'Hackers শিক্ষক', 'Wallet Dashboard' ),
                array( $site_name, 'Activity Dashboard' ),
                (string) $title_parts['title']
            );
        }

        return $title_parts;
    }
}