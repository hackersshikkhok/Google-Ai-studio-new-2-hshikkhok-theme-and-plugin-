<?php
/**
 * HackersShikkhok — Multilingual XML Sitemap Index & Child Engine
 *
 * Implements strict Google Search Console, Google News, Google Video, and XML 1.0 compliant sitemaps:
 * - Disables WordPress core wp-sitemap.xml and 301-redirects /wp-sitemap*.xml to /sitemap_index.xml
 * - Forces HTTP 200, DONOTCACHEPAGE, full buffer cleaning, and application/xml headers
 * - Paginates large CPTs & Verified Tools (500 URLs/page: /sitemap-{slug}.xml, /sitemap-{slug}-2.xml)
 * - Emits Google Video Sitemap tags (<video:video>) across hs_video + course/tutorial video embeds
 * - Emits Google News Sitemap tags (<news:news>) for fresh <48h tech_news items
 * - Covers Categories, Tags & Custom Taxonomies (/sitemap-tags.xml), Authors (/sitemap-authors.xml),
 *   Courses (/sitemap-courses.xml), Forum Q&A (/sitemap-forum.xml), Tools, Reviews, Prices, CVE, BN/EN
 * - Never outputs an empty <urlset> on direct crawler fetches
 *
 * @package HackersShikkhok\Core\SEO
 */

declare(strict_types=1);

namespace HackersShikkhok\Theme\Modules\SEO;

use HackersShikkhok\Theme\Modules\LMS\VerifiedCoursesSeed;
use HackersShikkhok\Theme\Modules\Platform\CategoryArchitecture;
use HackersShikkhok\Theme\Modules\Tools\UniversalToolRegistry;
use HackersShikkhok\Theme\Modules\Tools\VerifiedToolsCatalog;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class MultilingualSitemapEngine {

    private const REWRITE_VERSION   = '8.1.0';
    private const CACHE_TRANSIENT   = 'hs_sitemap_counts_v4';
    private const MAX_URLS_PER_PAGE = 500;

    /**
     * Private/account/utility page slugs excluded from public XML sitemaps.
     *
     * @var array<int,string>
     */
    private const PRIVATE_PAGE_SLUGS = array(
        'dashboard',
        'messages',
        'notifications',
        'auth',
        'login',
        'register',
        'withdraw',
        'new-post',
        'profile',
        'my-profile',
        'balance',
        'wallet',
        'my-balance',
        'cyber-command',
        'verify-email',
        'checkout',
        'cart',
    );

    public static function register(): void {
        // Prevent WordPress Core wp-sitemap.xml from competing with our unified Master Index
        add_filter( 'wp_sitemaps_enabled', '__return_false', PHP_INT_MAX );

        add_action( 'init', array( self::class, 'register_sitemap_rewrites' ), 5 );
        add_action( 'init', array( self::class, 'maybe_auto_flush_rewrites' ), 98 );
        add_filter( 'query_vars', array( self::class, 'register_query_vars' ) );
        add_action( 'template_redirect', array( self::class, 'dispatch_sitemap_request' ), 0 );

        add_action( 'transition_post_status', array( self::class, 'invalidate_sitemap_cache' ) );
        add_action( 'deleted_post', array( self::class, 'invalidate_sitemap_cache' ) );
        add_action( 'created_term', array( self::class, 'invalidate_sitemap_cache' ) );
        add_action( 'edited_term', array( self::class, 'invalidate_sitemap_cache' ) );
        add_action( 'delete_term', array( self::class, 'invalidate_sitemap_cache' ) );
        add_action( 'wp_insert_comment', array( self::class, 'invalidate_sitemap_cache' ) );
    }

    public static function invalidate_sitemap_cache(): void {
        delete_transient( self::CACHE_TRANSIENT );
    }

    public static function register_sitemap_rewrites(): void {
        add_rewrite_rule( '^sitemap\.xml$', 'index.php?hs_sitemap=index&hs_sitemap_page=1', 'top' );
        add_rewrite_rule( '^sitemap_index\.xml$', 'index.php?hs_sitemap=index&hs_sitemap_page=1', 'top' );
        add_rewrite_rule( '^sitemap-([a-z0-9_-]+?)-([0-9]+)\.xml$', 'index.php?hs_sitemap=$matches[1]&hs_sitemap_page=$matches[2]', 'top' );
        add_rewrite_rule( '^sitemap-([a-z0-9_-]+)\.xml$', 'index.php?hs_sitemap=$matches[1]&hs_sitemap_page=1', 'top' );
    }

    public static function maybe_auto_flush_rewrites(): void {
        if ( wp_doing_ajax() || wp_doing_cron() ) {
            return;
        }
        $stored = (string) get_option( 'hs_sitemap_rewrite_ver', '' );
        if ( self::REWRITE_VERSION !== $stored ) {
            update_option( 'hs_sitemap_rewrite_ver', self::REWRITE_VERSION, false );
            self::invalidate_sitemap_cache();
            if ( function_exists( 'flush_rewrite_rules' ) ) {
                flush_rewrite_rules( false );
            }
        }
    }

    public static function register_query_vars( array $vars ): array {
        $vars[] = 'hs_sitemap';
        $vars[] = 'hs_sitemap_page';
        return $vars;
    }

    /**
     * Strict XML 1.0 text escaping (decodes HTML entities like &rsquo;/&nbsp; before XML encoding).
     */
    private static function xml_esc( string $text ): string {
        $plain   = wp_strip_all_tags( $text );
        $decoded = html_entity_decode( $plain, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
        $clean   = preg_replace( '/[^\x{0009}\x{000A}\x{000D}\x{0020}-\x{D7FF}\x{E000}-\x{FFFD}]+/u', '', $decoded ) ?? $decoded;
        return htmlspecialchars( trim( $clean ), ENT_XML1 | ENT_QUOTES, 'UTF-8' );
    }

    /**
     * Strict XML 1.0 URL escaping.
     */
    private static function xml_url( string $url ): string {
        $raw = esc_url_raw( trim( $url ) );
        return '' !== $raw ? htmlspecialchars( $raw, ENT_XML1 | ENT_QUOTES, 'UTF-8' ) : '';
    }

    /**
     * Common noindex meta query excluding items explicitly marked `_hs_seo_noindex = '1'`.
     *
     * @return array<string,mixed>
     */
    private static function get_indexable_meta_query(): array {
        return array(
            'relation' => 'OR',
            array(
                'key'     => '_hs_seo_noindex',
                'value'   => '1',
                'compare' => '!=',
            ),
            array(
                'key'     => '_hs_seo_noindex',
                'compare' => 'NOT EXISTS',
            ),
        );
    }

    /**
     * Emit one `<url>` entry safely. Skips invalid/empty URLs.
     */
    private static function emit_url_entry(
        string $loc,
        string $lastmod_iso,
        string $changefreq = 'weekly',
        string $priority = '0.80',
        string $image_loc = '',
        string $image_title = '',
        string $image_caption = ''
    ): bool {
        $safe_loc = self::xml_url( $loc );
        if ( '' === $safe_loc ) {
            return false;
        }
        $safe_lastmod = '' !== $lastmod_iso ? self::xml_esc( $lastmod_iso ) : self::xml_esc( current_time( 'c' ) );

        echo "  <url>\n";
        echo '    <loc>' . $safe_loc . "</loc>\n";
        echo '    <lastmod>' . $safe_lastmod . "</lastmod>\n";
        echo '    <changefreq>' . self::xml_esc( $changefreq ) . "</changefreq>\n";
        echo '    <priority>' . self::xml_esc( $priority ) . "</priority>\n";

        if ( '' !== $image_loc ) {
            $safe_img = self::xml_url( $image_loc );
            if ( '' !== $safe_img ) {
                echo "    <image:image>\n";
                echo '      <image:loc>' . $safe_img . "</image:loc>\n";
                if ( '' !== trim( $image_title ) ) {
                    echo '      <image:title>' . self::xml_esc( $image_title ) . "</image:title>\n";
                }
                if ( '' !== trim( $image_caption ) ) {
                    echo '      <image:caption>' . self::xml_esc( $image_caption ) . "</image:caption>\n";
                }
                echo "    </image:image>\n";
            }
        }

        echo "  </url>\n";
        return true;
    }

    /**
     * Map of sub-sitemap slugs to indexable CPT(s) and fallback archive path.
     *
     * @return array<string,array{cpts:array<int,string>,priority:float,archive:string,label:string}>
     */
    private static function get_cpt_sitemap_map(): array {
        return array(
            'posts'           => array(
                'cpts'     => array( 'post' ),
                'priority' => 0.85,
                'archive'  => '/categories/',
                'label'    => 'Blog Articles & Posts',
            ),
            'pages'           => array(
                'cpts'     => array( 'page' ),
                'priority' => 0.80,
                'archive'  => '/',
                'label'    => 'Core Pages & Legal',
            ),
            'reviews'         => array(
                'cpts'     => array( 'device_review' ),
                'priority' => 0.90,
                'archive'  => '/device-reviews/',
                'label'    => 'Device Reviews',
            ),
            'prices'          => array(
                'cpts'     => array( 'device_price' ),
                'priority' => 0.90,
                'archive'  => '/device-prices/',
                'label'    => 'Device Prices',
            ),
            'news'            => array(
                'cpts'     => array( 'tech_news' ),
                'priority' => 0.90,
                'archive'  => '/tech-news/',
                'label'    => 'Tech News (Google News)',
            ),
            'forum'           => array(
                'cpts'     => array( 'hs_question' ),
                'priority' => 0.85,
                'archive'  => '/forum/',
                'label'    => 'Community Forum & Q&A',
            ),
            'tutorials'       => array(
                'cpts'     => array( 'tutorials' ),
                'priority' => 0.85,
                'archive'  => '/tutorials/',
                'label'    => 'Tutorials',
            ),
            'cyber'           => array(
                'cpts'     => array( 'cyber' ),
                'priority' => 0.85,
                'archive'  => '/cyber/',
                'label'    => 'Cyber Guides',
            ),
            'troubleshooting' => array(
                'cpts'     => array( 'troubleshooting' ),
                'priority' => 0.80,
                'archive'  => '/troubleshooting/',
                'label'    => 'Troubleshooting Guides',
            ),
            'projects'        => array(
                'cpts'     => array( 'projects' ),
                'priority' => 0.80,
                'archive'  => '/projects/',
                'label'    => 'Open Source Projects',
            ),
            'code'            => array(
                'cpts'     => array( 'code' ),
                'priority' => 0.80,
                'archive'  => '/code/',
                'label'    => 'Code Library',
            ),
            'videos'          => array(
                'cpts'     => array( 'hs_video' ),
                'priority' => 0.85,
                'archive'  => '/courses/',
                'label'    => 'Video Briefings (Video XML)',
            ),
            'resources'       => array(
                'cpts'     => array( 'hs_resource' ),
                'priority' => 0.80,
                'archive'  => '/resources/',
                'label'    => 'Resources & Downloads',
            ),
            'labs'            => array(
                'cpts'     => array( 'hs_cyber_lab' ),
                'priority' => 0.85,
                'archive'  => '/cyber-labs/',
                'label'    => 'Cyber Labs',
            ),
            'challenges'      => array(
                'cpts'     => array( 'hs_elite_challenge' ),
                'priority' => 0.85,
                'archive'  => '/challenges/',
                'label'    => 'Elite Challenges',
            ),
            'notices'         => array(
                'cpts'     => array( 'hs_notice' ),
                'priority' => 0.70,
                'archive'  => '/notices/',
                'label'    => 'Platform Notices',
            ),
        );
    }

    /**
     * Collect all verified videos across `hs_video` CPT AND courses/tutorials embedding real videos.
     *
     * @return array<int,array<string,mixed>>
     */
    private static function collect_video_entries(): array {
        $entries = array();
        $seen    = array();
        $now_iso = current_time( 'c' );

        // 1. Dedicated hs_video CPT entries
        $vid_posts = get_posts( array(
            'post_type'      => 'hs_video',
            'post_status'    => 'publish',
            'posts_per_page' => 250,
            'orderby'        => 'modified',
            'order'          => 'DESC',
            'meta_query'     => self::get_indexable_meta_query(),
        ) );

        foreach ( $vid_posts as $vp ) {
            $pid     = (int) $vp->ID;
            $loc     = (string) get_permalink( $pid );
            $raw_url = trim( (string) get_post_meta( $pid, '_hs_video_url', true ) );
            $yt_id   = trim( (string) get_post_meta( $pid, '_hs_youtube_id', true ) );
            if ( '' === $yt_id && '' !== $raw_url && preg_match( '#(?:youtube\.com/(?:watch\?v=|embed/|shorts/)|youtu\.be/)([A-Za-z0-9_-]{11})#i', $raw_url, $m ) ) {
                $yt_id = $m[1];
            }
            if ( '' === $yt_id && '' === $raw_url ) {
                continue;
            }
            $thumb = (string) ( get_the_post_thumbnail_url( $pid, 'large' ) ?: '' );
            if ( '' === $thumb && '' !== $yt_id ) {
                $thumb = "https://i.ytimg.com/vi/{$yt_id}/hqdefault.jpg";
            }
            if ( '' === $thumb ) {
                $thumb = SocialShareImageEngine::resolve_post_og_image( $pid )['url'];
            }
            $dur_raw  = (string) ( get_post_meta( $pid, '_hs_video_duration', true ) ?: '10:00' );
            $dur_secs = self::duration_to_seconds( $dur_raw );
            $desc     = wp_strip_all_tags( (string) ( $vp->post_excerpt ?: $vp->post_content ) );
            if ( '' === trim( $desc ) ) {
                $desc = $vp->post_title . ' — Video briefing on HackersShikkhok.';
            }

            $key          = $loc . '|' . ( $yt_id ?: $raw_url );
            $seen[ $key ] = true;
            $entries[]    = array(
                'loc'         => $loc,
                'lastmod'     => (string) ( get_the_modified_date( 'c', $pid ) ?: $now_iso ),
                'pub_date'    => (string) ( get_the_date( 'c', $pid ) ?: $now_iso ),
                'title'       => (string) $vp->post_title,
                'desc'        => wp_html_excerpt( $desc, 200, '...' ),
                'thumb'       => $thumb,
                'player_loc'  => '' !== $yt_id ? ( 'https://www.youtube-nocookie.com/embed/' . $yt_id ) : '',
                'content_loc' => ( '' === $yt_id && preg_match( '/\.(mp4|webm|ogg)(\?.*)?$/i', $raw_url ) ) ? $raw_url : '',
                'duration'    => $dur_secs,
            );
        }

        // 2. Embedded YouTube/Vimeo/MP4 videos inside published courses, tutorials, and posts
        $embed_posts = get_posts( array(
            'post_type'      => array( 'hs_course', 'tutorials', 'cyber', 'post', 'device_review' ),
            'post_status'    => 'publish',
            'posts_per_page' => 200,
            'orderby'        => 'modified',
            'order'          => 'DESC',
            'meta_query'     => self::get_indexable_meta_query(),
        ) );

        foreach ( $embed_posts as $ep ) {
            $pid        = (int) $ep->ID;
            $loc        = (string) get_permalink( $pid );
            $cand_urls  = array();
            $course_vid = trim( (string) get_post_meta( $pid, '_hs_course_video_url', true ) );
            if ( '' !== $course_vid ) {
                $cand_urls[] = $course_vid;
            }
            if ( 'hs_course' === $ep->post_type ) {
                $mods_raw = (string) get_post_meta( $pid, '_hs_modules_json', true );
                if ( '' !== $mods_raw ) {
                    $mods = json_decode( $mods_raw, true );
                    if ( is_array( $mods ) ) {
                        foreach ( $mods as $m ) {
                            foreach ( (array) ( $m['lessons'] ?? array() ) as $les ) {
                                if ( ! empty( $les['videoUrl'] ) ) {
                                    $cand_urls[] = trim( (string) $les['videoUrl'] );
                                }
                            }
                        }
                    }
                }
            }
            if ( preg_match_all( '#https?://(?:www\.)?(?:youtube\.com/(?:watch\?v=|embed/|shorts/)|youtu\.be/)([A-Za-z0-9_-]{11})#i', (string) $ep->post_content, $cm ) ) {
                foreach ( $cm[0] as $found ) {
                    $cand_urls[] = $found;
                }
            }

            foreach ( array_unique( array_filter( $cand_urls ) ) as $vurl ) {
                $yt_id = '';
                if ( preg_match( '#(?:youtube\.com/(?:watch\?v=|embed/|shorts/)|youtu\.be/)([A-Za-z0-9_-]{11})#i', $vurl, $ym ) ) {
                    $yt_id = $ym[1];
                }
                if ( '' === $yt_id && ! preg_match( '/\.(mp4|webm|ogg)(\?.*)?$/i', $vurl ) ) {
                    continue;
                }
                $key = $loc . '|' . ( $yt_id ?: $vurl );
                if ( isset( $seen[ $key ] ) ) {
                    continue;
                }
                $seen[ $key ] = true;
                $thumb        = (string) ( get_the_post_thumbnail_url( $pid, 'large' ) ?: '' );
                if ( '' === $thumb && '' !== $yt_id ) {
                    $thumb = "https://i.ytimg.com/vi/{$yt_id}/hqdefault.jpg";
                }
                if ( '' === $thumb ) {
                    $thumb = SocialShareImageEngine::resolve_post_og_image( $pid )['url'];
                }
                $desc = wp_strip_all_tags( (string) ( $ep->post_excerpt ?: $ep->post_content ) );
                $entries[] = array(
                    'loc'         => $loc,
                    'lastmod'     => (string) ( get_the_modified_date( 'c', $pid ) ?: $now_iso ),
                    'pub_date'    => (string) ( get_the_date( 'c', $pid ) ?: $now_iso ),
                    'title'       => (string) $ep->post_title,
                    'desc'        => wp_html_excerpt( $desc ?: $ep->post_title, 200, '...' ),
                    'thumb'       => $thumb,
                    'player_loc'  => '' !== $yt_id ? ( 'https://www.youtube-nocookie.com/embed/' . $yt_id ) : '',
                    'content_loc' => '' === $yt_id ? $vurl : '',
                    'duration'    => 600,
                );
                break; // One primary video per page URL keeps GSC Video Indexing clean
            }
        }

        return $entries;
    }

    private static function duration_to_seconds( string $raw ): int {
        $raw = trim( $raw );
        if ( '' === $raw ) {
            return 600;
        }
        $parts = array_map( 'intval', explode( ':', $raw ) );
        if ( 3 === count( $parts ) ) {
            return max( 30, ( $parts[0] * 3600 ) + ( $parts[1] * 60 ) + $parts[2] );
        }
        if ( 2 === count( $parts ) ) {
            return max( 30, ( $parts[0] * 60 ) + $parts[1] );
        }
        return max( 60, (int) preg_replace( '/[^0-9]/', '', $raw ) * 60 );
    }

    /**
     * Collect all active tag/taxonomy archive URLs (non-empty terms only).
     *
     * @return array<int,string>
     */
    private static function collect_tag_taxonomy_urls(): array {
        $urls = array();
        $seen = array();
        $taxes = array( 'post_tag', 'hs_topic', 'hs_language', 'hs_difficulty', 'hs_platform', 'hs_security_domain', 'hs_series', 'hs_license', 'device_brand', 'device_category', 'news_category' );
        foreach ( $taxes as $tax ) {
            if ( ! taxonomy_exists( $tax ) ) {
                continue;
            }
            $terms = get_terms( array(
                'taxonomy'   => $tax,
                'hide_empty' => true,
                'number'     => 250,
            ) );
            if ( is_array( $terms ) ) {
                foreach ( $terms as $term ) {
                    if ( ! ( $term instanceof \WP_Term ) || 'uncategorized' === $term->slug ) {
                        continue;
                    }
                    $link = get_term_link( $term );
                    if ( is_string( $link ) && '' !== $link && ! isset( $seen[ $link ] ) ) {
                        $seen[ $link ] = true;
                        $urls[]        = $link;
                    }
                }
            }
        }
        return $urls;
    }

    /**
     * Collect active author/instructor profile URLs who have at least 1 published post/CPT.
     *
     * @return array<int,string>
     */
    private static function collect_active_author_urls(): array {
        global $wpdb;
        $cpts = array( 'post', 'tutorials', 'code', 'projects', 'cyber', 'troubleshooting', 'device_review', 'device_price', 'tech_news', 'hs_course', 'hs_question', 'hs_video', 'hs_resource', 'hs_cyber_lab' );
        $placeholders = implode( ',', array_fill( 0, count( $cpts ), '%s' ) );
        $sql = $wpdb->prepare(
            "SELECT DISTINCT post_author FROM {$wpdb->posts} WHERE post_status = 'publish' AND post_author > 0 AND post_type IN ({$placeholders}) LIMIT 100",
            ...$cpts
        );
        $author_ids = $wpdb->get_col( $sql );
        $urls       = array();
        if ( is_array( $author_ids ) ) {
            foreach ( $author_ids as $aid ) {
                $link = get_author_posts_url( (int) $aid );
                if ( is_string( $link ) && '' !== $link ) {
                    $urls[] = $link;
                }
            }
        }
        return array_values( array_unique( $urls ) );
    }

    /**
     * Compute active URL counts and pagination per sitemap bucket (cached 5 min) so empty CPTs stay out of sitemap_index.xml.
     *
     * @return array<string,array{has_items:bool,pages:int,lastmod:string}>
     */
    private static function get_index_buckets_status(): array {
        $cached = get_transient( self::CACHE_TRANSIENT );
        if ( is_array( $cached ) ) {
            return $cached;
        }

        $now_iso   = current_time( 'c' );
        $all_tools = class_exists( UniversalToolRegistry::class ) ? UniversalToolRegistry::get_verified_tools() : array();
        $tool_cnt  = max( 1, count( $all_tools ) + 7 );
        $tag_urls  = self::collect_tag_taxonomy_urls();
        $auth_urls = self::collect_active_author_urls();
        $vid_items = self::collect_video_entries();

        $status = array(
            'categories' => array( 'has_items' => true, 'pages' => 1, 'lastmod' => $now_iso ),
            'tools'      => array( 'has_items' => true, 'pages' => (int) max( 1, ceil( $tool_cnt / self::MAX_URLS_PER_PAGE ) ), 'lastmod' => $now_iso ),
            'courses'    => array( 'has_items' => true, 'pages' => 1, 'lastmod' => $now_iso ),
            'tags'       => array( 'has_items' => ! empty( $tag_urls ), 'pages' => (int) max( 1, ceil( max( 1, count( $tag_urls ) ) / self::MAX_URLS_PER_PAGE ) ), 'lastmod' => $now_iso ),
            'authors'    => array( 'has_items' => ! empty( $auth_urls ), 'pages' => 1, 'lastmod' => $now_iso ),
        );

        foreach ( self::get_cpt_sitemap_map() as $slug => $cfg ) {
            if ( 'videos' === $slug ) {
                $status['videos'] = array(
                    'has_items' => ! empty( $vid_items ),
                    'pages'     => (int) max( 1, ceil( max( 1, count( $vid_items ) ) / self::MAX_URLS_PER_PAGE ) ),
                    'lastmod'   => ! empty( $vid_items[0]['lastmod'] ) ? (string) $vid_items[0]['lastmod'] : $now_iso,
                );
                continue;
            }

            $args = array(
                'post_type'              => $cfg['cpts'],
                'post_status'            => 'publish',
                'posts_per_page'         => 1,
                'orderby'                => 'modified',
                'order'                  => 'DESC',
                'fields'                 => 'ids',
                'no_found_rows'          => false,
                'update_post_term_cache' => false,
                'meta_query'             => self::get_indexable_meta_query(),
            );
            if ( in_array( 'page', $cfg['cpts'], true ) ) {
                $excluded_ids = self::get_excluded_page_ids();
                if ( ! empty( $excluded_ids ) ) {
                    $args['post__not_in'] = $excluded_ids;
                }
            }
            $q     = new \WP_Query( $args );
            $found = (int) $q->found_posts;
            $lm    = ( ! empty( $q->posts ) && isset( $q->posts[0] ) ) ? ( (string) get_the_modified_date( 'c', (int) $q->posts[0] ) ?: $now_iso ) : $now_iso;
            $status[ $slug ] = array(
                'has_items' => $found > 0,
                'pages'     => (int) max( 1, ceil( max( 1, $found ) / self::MAX_URLS_PER_PAGE ) ),
                'lastmod'   => $lm,
            );
        }

        // Check CVE intelligence table
        global $wpdb;
        $cve_table = $wpdb->prefix . 'hs_security_intelligence';
        $has_cve   = false;
        $cve_lm    = $now_iso;
        if ( $wpdb->get_var( "SHOW TABLES LIKE '{$cve_table}'" ) === $cve_table ) {
            $latest_cve = $wpdb->get_var( "SELECT updated_at FROM {$cve_table} WHERE publish_status = 'published' ORDER BY updated_at DESC LIMIT 1" );
            if ( is_string( $latest_cve ) && '' !== $latest_cve ) {
                $has_cve = true;
                $ts      = strtotime( $latest_cve );
                $cve_lm  = $ts ? gmdate( 'c', $ts ) : $now_iso;
            }
        }
        $status['cve'] = array( 'has_items' => $has_cve, 'pages' => 1, 'lastmod' => $cve_lm );

        // Language sitemaps active whenever editorial or hub posts exist
        $bn_en_q = new \WP_Query( array(
            'post_type'      => array( 'post', 'tutorials', 'code', 'tools', 'hs_course', 'cyber', 'projects', 'device_review', 'device_price', 'tech_news', 'troubleshooting', 'hs_question', 'hs_resource', 'hs_cyber_lab' ),
            'post_status'    => 'publish',
            'posts_per_page' => 1,
            'fields'         => 'ids',
            'no_found_rows'  => true,
        ) );
        $has_lang     = ! empty( $bn_en_q->posts ) || class_exists( UniversalToolRegistry::class ) || class_exists( VerifiedCoursesSeed::class );
        $status['bn'] = array( 'has_items' => $has_lang, 'pages' => 1, 'lastmod' => $now_iso );
        $status['en'] = array( 'has_items' => $has_lang, 'pages' => 1, 'lastmod' => $now_iso );

        set_transient( self::CACHE_TRANSIENT, $status, 300 );
        return $status;
    }

    /**
     * Resolve IDs of private utility pages that should never be indexed.
     *
     * @return array<int,int>
     */
    private static function get_excluded_page_ids(): array {
        $ids = array();
        foreach ( self::PRIVATE_PAGE_SLUGS as $slug ) {
            $p = get_page_by_path( $slug );
            if ( $p instanceof \WP_Post ) {
                $ids[] = (int) $p->ID;
            }
        }
        return array_values( array_unique( $ids ) );
    }

    public static function dispatch_sitemap_request(): void {
        $uri  = isset( $_SERVER['REQUEST_URI'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';
        $path = trim( (string) wp_parse_url( $uri, PHP_URL_PATH ), '/' );

        // Redirect legacy WP Core wp-sitemap*.xml to our Master Index cleanly
        if ( preg_match( '#^wp-sitemap(?:-[a-z0-9_-]+)?\.xml$#i', $path ) ) {
            wp_safe_redirect( home_url( '/sitemap_index.xml' ), 301 );
            exit;
        }

        $type = (string) get_query_var( 'hs_sitemap' );
        $page = max( 1, (int) get_query_var( 'hs_sitemap_page' ) );

        if ( '' === $type ) {
            if ( 'sitemap.xml' === $path || 'sitemap_index.xml' === $path ) {
                $type = 'index';
            } elseif ( preg_match( '/^sitemap-([a-z0-9_-]+?)-([0-9]+)\.xml$/', $path, $matches ) ) {
                $type = $matches[1];
                $page = max( 1, (int) $matches[2] );
            } elseif ( preg_match( '/^sitemap-([a-z0-9_-]+)\.xml$/', $path, $matches ) ) {
                $type = $matches[1];
                $page = 1;
            }
        }

        if ( '' === $type ) {
            return;
        }

        if ( ! defined( 'DONOTCACHEPAGE' ) ) {
            define( 'DONOTCACHEPAGE', true );
        }

        global $wp_query;
        if ( $wp_query instanceof \WP_Query ) {
            $wp_query->is_404 = false;
        }
        status_header( 200 );

        while ( ob_get_level() > 0 ) {
            @ob_end_clean();
        }

        header( 'Content-Type: application/xml; charset=utf-8' );
        header( 'X-Robots-Tag: noindex, follow' );
        header( 'Cache-Control: public, max-age=300, must-revalidate' );
        header( 'X-LiteSpeed-Cache-Control: no-cache' );

        $cpt_map = self::get_cpt_sitemap_map();

        if ( 'index' === $type ) {
            self::render_sitemap_index();
        } elseif ( 'categories' === $type ) {
            self::render_categories_sitemap();
        } elseif ( 'tags' === $type ) {
            self::render_tags_sitemap( $page );
        } elseif ( 'authors' === $type ) {
            self::render_authors_sitemap();
        } elseif ( 'bn' === $type || 'en' === $type ) {
            self::render_language_sitemap( $type, $page );
        } elseif ( 'tools' === $type ) {
            self::render_tools_sitemap( $page );
        } elseif ( 'courses' === $type ) {
            self::render_courses_sitemap();
        } elseif ( 'videos' === $type ) {
            self::render_videos_sitemap( $page );
        } elseif ( 'news' === $type ) {
            self::render_news_sitemap( $page );
        } elseif ( 'cve' === $type ) {
            self::render_cve_sitemap();
        } elseif ( isset( $cpt_map[ $type ] ) ) {
            $cfg = $cpt_map[ $type ];
            self::render_cpt_sitemap( $cfg['cpts'], (float) $cfg['priority'], (string) $cfg['archive'], $page );
        } else {
            self::render_generic_sitemap();
        }
        exit;
    }

    public static function get_all_sitemap_urls(): array {
        $urls = array(
            'Master Index'       => home_url( '/sitemap_index.xml' ),
            'Standard XML'       => home_url( '/sitemap.xml' ),
            'Pillar Categories'  => home_url( '/sitemap-categories.xml' ),
            'Verified Dev Tools' => home_url( '/sitemap-tools.xml' ),
            'Academy Courses'    => home_url( '/sitemap-courses.xml' ),
        );
        $status = self::get_index_buckets_status();
        foreach ( self::get_cpt_sitemap_map() as $slug => $cfg ) {
            if ( ! empty( $status[ $slug ]['has_items'] ) ) {
                $urls[ $cfg['label'] ] = home_url( "/sitemap-{$slug}.xml" );
            }
        }
        if ( ! empty( $status['tags']['has_items'] ) ) {
            $urls['Tags & Taxonomies'] = home_url( '/sitemap-tags.xml' );
        }
        if ( ! empty( $status['authors']['has_items'] ) ) {
            $urls['Authors & Faculty'] = home_url( '/sitemap-authors.xml' );
        }
        if ( ! empty( $status['cve']['has_items'] ) ) {
            $urls['CVE & Security Intelligence'] = home_url( '/sitemap-cve.xml' );
        }
        $urls['Bengali Content'] = home_url( '/sitemap-bn.xml' );
        $urls['English Content'] = home_url( '/sitemap-en.xml' );
        return $urls;
    }

    private static function render_sitemap_index(): void {
        echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        echo '<sitemapindex xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";

        $status = self::get_index_buckets_status();
        foreach ( $status as $slug => $info ) {
            if ( empty( $info['has_items'] ) ) {
                continue;
            }
            $total_pages = max( 1, (int) ( $info['pages'] ?? 1 ) );
            for ( $p = 1; $p <= $total_pages; $p++ ) {
                $suffix = ( $p > 1 ) ? "-{$p}" : '';
                $loc    = self::xml_url( home_url( "/sitemap-{$slug}{$suffix}.xml" ) );
                if ( '' === $loc ) {
                    continue;
                }
                echo "  <sitemap>\n";
                echo '    <loc>' . $loc . "</loc>\n";
                echo '    <lastmod>' . self::xml_esc( (string) $info['lastmod'] ) . "</lastmod>\n";
                echo "  </sitemap>\n";
            }
        }

        echo '</sitemapindex>';
    }

    private static function render_categories_sitemap(): void {
        echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">' . "\n";

        $now_iso   = current_time( 'c' );
        $core_hubs = array(
            array( 'path' => '/', 'hub' => 'home', 'label' => 'HackersShikkhok Platform Homepage', 'priority' => '1.00', 'freq' => 'daily' ),
            array( 'path' => '/categories/', 'hub' => 'categories', 'label' => 'HackersShikkhok Knowledge Categories Directory', 'priority' => '0.90', 'freq' => 'daily' ),
            array( 'path' => '/tools/', 'hub' => 'tools', 'label' => 'HackersShikkhok Online Tools Center', 'priority' => '0.95', 'freq' => 'daily' ),
            array( 'path' => '/courses/', 'hub' => 'courses', 'label' => 'HackersShikkhok Cybersecurity Academy & Courses', 'priority' => '0.95', 'freq' => 'daily' ),
            array( 'path' => '/academy/', 'hub' => 'courses', 'label' => 'HackersShikkhok Interactive LMS Academy Player', 'priority' => '0.90', 'freq' => 'weekly' ),
            array( 'path' => '/forum/', 'hub' => 'forum', 'label' => 'HackersShikkhok Community Q&A & Tech Forum', 'priority' => '0.90', 'freq' => 'daily' ),
            array( 'path' => '/tech-news/', 'hub' => 'news', 'label' => 'Breaking Tech News & Security Advisories', 'priority' => '0.85', 'freq' => 'daily' ),
            array( 'path' => '/device-reviews/', 'hub' => 'reviews', 'label' => 'Hardware & Smartphone Benchmarks & Reviews', 'priority' => '0.85', 'freq' => 'daily' ),
            array( 'path' => '/device-prices/', 'hub' => 'prices', 'label' => 'Verified Bangladesh Device Prices Directory', 'priority' => '0.85', 'freq' => 'daily' ),
            array( 'path' => '/tutorials/', 'hub' => 'tutorials', 'label' => 'Step-by-Step Cybersecurity & Linux Tutorials', 'priority' => '0.85', 'freq' => 'daily' ),
            array( 'path' => '/cyber/', 'hub' => 'cyber', 'label' => 'Cybersecurity Defense & Ethical Hacking Guides', 'priority' => '0.85', 'freq' => 'daily' ),
            array( 'path' => '/code/', 'hub' => 'code', 'label' => 'Verified Code Snippets & Exploits Library', 'priority' => '0.85', 'freq' => 'daily' ),
            array( 'path' => '/projects/', 'hub' => 'projects', 'label' => 'Open-Source Developer & Security Projects', 'priority' => '0.85', 'freq' => 'weekly' ),
            array( 'path' => '/troubleshooting/', 'hub' => 'troubleshooting', 'label' => 'Linux, WordPress & Server Troubleshooting Guides', 'priority' => '0.85', 'freq' => 'weekly' ),
            array( 'path' => '/services/', 'hub' => 'home', 'label' => 'HackersShikkhok Security Audit & Services', 'priority' => '0.80', 'freq' => 'monthly' ),
            array( 'path' => '/sitemap/', 'hub' => 'home', 'label' => 'HackersShikkhok Platform Sitemap Directory', 'priority' => '0.70', 'freq' => 'weekly' ),
        );

        $seen = array();
        foreach ( $core_hubs as $hub ) {
            $u = home_url( $hub['path'] );
            if ( isset( $seen[ $u ] ) ) {
                continue;
            }
            $seen[ $u ] = true;
            $hub_img    = (string) ( SocialShareImageEngine::resolve_hub_og_image( $hub['hub'] )['url'] ?? '' );
            self::emit_url_entry( $u, $now_iso, $hub['freq'], $hub['priority'], $hub_img, $hub['label'] );
        }

        if ( class_exists( CategoryArchitecture::class ) ) {
            foreach ( CategoryArchitecture::get_pillar_categories( true ) as $cat ) {
                $url = (string) ( $cat['url'] ?? '' );
                if ( '' === $url || 'uncategorized' === ( $cat['slug'] ?? '' ) || isset( $seen[ $url ] ) ) {
                    continue;
                }
                $seen[ $url ] = true;
                $c_slug       = sanitize_key( (string) ( $cat['slug'] ?? '' ) );
                $c_term       = '' !== $c_slug ? get_term_by( 'slug', $c_slug, 'category' ) : false;
                $c_img        = ( $c_term instanceof \WP_Term )
                    ? (string) ( SocialShareImageEngine::resolve_term_og_image( $c_term )['url'] ?? '' )
                    : (string) ( SocialShareImageEngine::resolve_hub_og_image( 'categories', $c_slug )['url'] ?? '' );
                self::emit_url_entry( $url, $now_iso, 'weekly', '0.85', $c_img, (string) ( $cat['name'] ?? $c_slug ) . ' — Category Archive' );
            }

            foreach ( CategoryArchitecture::get_tool_category_definitions() as $t_slug => $t_cfg ) {
                $t_clean = sanitize_key( (string) $t_slug );
                $url     = home_url( '/tools/category/' . rawurlencode( $t_clean ) . '/' );
                if ( ! isset( $seen[ $url ] ) ) {
                    $seen[ $url ] = true;
                    $t_img        = (string) ( SocialShareImageEngine::resolve_hub_og_image( 'tools', $t_clean )['url'] ?? '' );
                    $t_title      = (string) ( $t_cfg['title_en'] ?? ( $t_cfg['name'] ?? $t_clean ) );
                    self::emit_url_entry( $url, $now_iso, 'weekly', '0.85', $t_img, $t_title . ' — Free Online Tools' );
                }
            }

            foreach ( CategoryArchitecture::get_faculty_definitions() as $f_slug => $f_cfg ) {
                $f_clean = sanitize_key( (string) $f_slug );
                $url     = home_url( '/courses/faculty/' . rawurlencode( $f_clean ) . '/' );
                if ( ! isset( $seen[ $url ] ) ) {
                    $seen[ $url ] = true;
                    $f_img        = (string) ( SocialShareImageEngine::resolve_hub_og_image( 'courses', $f_clean )['url'] ?? '' );
                    $f_title      = (string) ( $f_cfg['title_en'] ?? ( $f_cfg['name'] ?? $f_clean ) );
                    self::emit_url_entry( $url, $now_iso, 'weekly', '0.85', $f_img, $f_title . ' — Academy Faculty' );
                }
            }
        }

        // Public non-empty WordPress categories + category-like custom taxonomies
        foreach ( array( 'category', 'news_category', 'device_brand', 'device_category', 'hs_topic', 'hs_security_domain', 'hs_faculty' ) as $tax ) {
            if ( ! taxonomy_exists( $tax ) ) {
                continue;
            }
            $terms = get_terms( array( 'taxonomy' => $tax, 'hide_empty' => true, 'number' => 150 ) );
            if ( is_array( $terms ) ) {
                foreach ( $terms as $term ) {
                    if ( ! ( $term instanceof \WP_Term ) || 'uncategorized' === $term->slug ) {
                        continue;
                    }
                    $tlink = get_term_link( $term );
                    if ( is_string( $tlink ) && '' !== $tlink && ! isset( $seen[ $tlink ] ) ) {
                        $seen[ $tlink ] = true;
                        $term_img       = (string) ( SocialShareImageEngine::resolve_term_og_image( $term )['url'] ?? '' );
                        self::emit_url_entry( $tlink, $now_iso, 'weekly', '0.80', $term_img, $term->name . ' — HackersShikkhok' );
                    }
                }
            }
        }

        echo '</urlset>';
    }

    private static function render_tags_sitemap( int $page = 1 ): void {
        echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";

        $now_iso = current_time( 'c' );
        $all     = self::collect_tag_taxonomy_urls();
        $offset  = ( max( 1, $page ) - 1 ) * self::MAX_URLS_PER_PAGE;
        $slice   = array_slice( $all, $offset, self::MAX_URLS_PER_PAGE );
        $emitted = 0;

        foreach ( $slice as $t_url ) {
            if ( self::emit_url_entry( $t_url, $now_iso, 'weekly', '0.70' ) ) {
                $emitted++;
            }
        }

        if ( 0 === $emitted ) {
            self::emit_url_entry( home_url( '/categories/' ), $now_iso, 'weekly', '0.70' );
        }

        echo '</urlset>';
    }

    private static function render_authors_sitemap(): void {
        echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";

        $now_iso = current_time( 'c' );
        $authors = self::collect_active_author_urls();
        $emitted = 0;

        foreach ( $authors as $a_url ) {
            if ( self::emit_url_entry( $a_url, $now_iso, 'weekly', '0.70' ) ) {
                $emitted++;
            }
        }

        if ( 0 === $emitted ) {
            self::emit_url_entry( home_url( '/members/' ), $now_iso, 'weekly', '0.70' );
        }

        echo '</urlset>';
    }

    /**
     * Render XML sitemap for one or more CPTs with pagination. Never emits an empty <urlset>.
     *
     * @param string|array<int,string> $cpts
     */
    private static function render_cpt_sitemap( string|array $cpts, float $priority = 0.85, string $fallback_archive = '/', int $page = 1 ): void {
        echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">' . "\n";

        $cpt_list = is_array( $cpts ) ? $cpts : array( $cpts );
        $args     = array(
            'post_type'      => $cpt_list,
            'post_status'    => 'publish',
            'posts_per_page' => self::MAX_URLS_PER_PAGE,
            'paged'          => max( 1, $page ),
            'orderby'        => 'modified',
            'order'          => 'DESC',
            'no_found_rows'  => true,
            'meta_query'     => self::get_indexable_meta_query(),
        );

        if ( in_array( 'page', $cpt_list, true ) ) {
            $excluded_ids = self::get_excluded_page_ids();
            if ( ! empty( $excluded_ids ) ) {
                $args['post__not_in'] = $excluded_ids;
            }
        }

        $emitted = 0;
        $query   = new \WP_Query( $args );
        if ( $query->have_posts() ) {
            while ( $query->have_posts() ) {
                $query->the_post();
                $post_id = (int) get_the_ID();
                $slug    = (string) get_post_field( 'post_name', $post_id );
                if ( in_array( 'page', $cpt_list, true ) && in_array( $slug, self::PRIVATE_PAGE_SLUGS, true ) ) {
                    continue;
                }
                $permalink = (string) get_permalink( $post_id );
                $lastmod   = (string) ( get_the_modified_date( 'c', $post_id ) ?: current_time( 'c' ) );
                $title     = (string) get_the_title( $post_id );
                $thumbnail = (string) ( get_the_post_thumbnail_url( $post_id, 'large' ) ?: '' );
                if ( '' === $thumbnail && class_exists( SocialShareImageEngine::class ) ) {
                    $thumbnail = (string) ( SocialShareImageEngine::resolve_post_og_image( $post_id )['url'] ?? '' );
                }

                if ( self::emit_url_entry( $permalink, $lastmod, 'daily', number_format( $priority, 2, '.', '' ), $thumbnail, $title ) ) {
                    $emitted++;
                }
            }
            wp_reset_postdata();
        }

        // Guarantee valid non-empty <urlset> if GSC fetches a previously-submitted empty child sitemap
        if ( 0 === $emitted ) {
            $primary_cpt = $cpt_list[0] ?? '';
            $arch_link   = $primary_cpt ? get_post_type_archive_link( $primary_cpt ) : false;
            $safe_arch   = is_string( $arch_link ) && '' !== $arch_link ? $arch_link : home_url( $fallback_archive );
            if ( ! self::emit_url_entry( $safe_arch, current_time( 'c' ), 'weekly', '0.70' ) ) {
                self::emit_url_entry( home_url( '/' ), current_time( 'c' ), 'weekly', '0.70' );
            }
        }

        echo '</urlset>';
    }

    /**
     * Render Google News XML Sitemap for recent <48h `tech_news` + evergreen standard entries.
     */
    private static function render_news_sitemap( int $page = 1 ): void {
        echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:news="http://www.google.com/schemas/sitemap-news/0.9" xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">' . "\n";

        $args = array(
            'post_type'      => 'tech_news',
            'post_status'    => 'publish',
            'posts_per_page' => self::MAX_URLS_PER_PAGE,
            'paged'          => max( 1, $page ),
            'orderby'        => 'date',
            'order'          => 'DESC',
            'no_found_rows'  => true,
            'meta_query'     => self::get_indexable_meta_query(),
        );

        $cutoff  = time() - ( 48 * 3600 );
        $emitted = 0;
        $query   = new \WP_Query( $args );

        if ( $query->have_posts() ) {
            while ( $query->have_posts() ) {
                $query->the_post();
                $pid       = (int) get_the_ID();
                $loc       = self::xml_url( (string) get_permalink( $pid ) );
                if ( '' === $loc ) {
                    continue;
                }
                $title     = (string) get_the_title( $pid );
                $pub_iso   = (string) ( get_the_date( 'c', $pid ) ?: current_time( 'c' ) );
                $mod_iso   = (string) ( get_the_modified_date( 'c', $pid ) ?: $pub_iso );
                $pub_ts    = (int) get_the_date( 'U', $pid );
                $lang_code = preg_match( '/[\x{0980}-\x{09FF}]/u', $title ) ? 'bn' : 'en';
                $thumb     = (string) ( get_the_post_thumbnail_url( $pid, 'large' ) ?: '' );
                if ( '' === $thumb && class_exists( SocialShareImageEngine::class ) ) {
                    $thumb = (string) ( SocialShareImageEngine::resolve_post_og_image( $pid )['url'] ?? '' );
                }

                echo "  <url>\n";
                echo '    <loc>' . $loc . "</loc>\n";
                echo '    <lastmod>' . self::xml_esc( $mod_iso ) . "</lastmod>\n";
                echo "    <changefreq>hourly</changefreq>\n";
                echo "    <priority>0.90</priority>\n";

                // Google News sitemap protocol strictly requires <news:news> on articles <= 48 hours old
                if ( $pub_ts >= $cutoff ) {
                    echo "    <news:news>\n";
                    echo "      <news:publication>\n";
                    echo "        <news:name>HackersShikkhok</news:name>\n";
                    echo '        <news:language>' . self::xml_esc( $lang_code ) . "</news:language>\n";
                    echo "      </news:publication>\n";
                    echo '      <news:publication_date>' . self::xml_esc( $pub_iso ) . "</news:publication_date>\n";
                    echo '      <news:title>' . self::xml_esc( $title ) . "</news:title>\n";
                    echo "    </news:news>\n";
                }

                if ( '' !== $thumb ) {
                    $safe_img = self::xml_url( $thumb );
                    if ( '' !== $safe_img ) {
                        echo "    <image:image>\n";
                        echo '      <image:loc>' . $safe_img . "</image:loc>\n";
                        echo '      <image:title>' . self::xml_esc( $title ) . "</image:title>\n";
                        echo "    </image:image>\n";
                    }
                }
                echo "  </url>\n";
                $emitted++;
            }
            wp_reset_postdata();
        }

        if ( 0 === $emitted ) {
            self::emit_url_entry( home_url( '/tech-news/' ), current_time( 'c' ), 'daily', '0.85' );
        }

        echo '</urlset>';
    }

    /**
     * Render Google Video Sitemap XML for all video briefings + course/tutorial embedded videos.
     */
    private static function render_videos_sitemap( int $page = 1 ): void {
        echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:video="http://www.google.com/schemas/sitemap-video/1.1">' . "\n";

        $entries = self::collect_video_entries();
        $offset  = ( max( 1, $page ) - 1 ) * self::MAX_URLS_PER_PAGE;
        $slice   = array_slice( $entries, $offset, self::MAX_URLS_PER_PAGE );
        $emitted = 0;

        foreach ( $slice as $v ) {
            $loc   = self::xml_url( (string) $v['loc'] );
            $thumb = self::xml_url( (string) $v['thumb'] );
            if ( '' === $loc || '' === $thumb ) {
                continue;
            }
            $player  = self::xml_url( (string) ( $v['player_loc'] ?? '' ) );
            $content = self::xml_url( (string) ( $v['content_loc'] ?? '' ) );
            if ( '' === $player && '' === $content ) {
                continue;
            }

            echo "  <url>\n";
            echo '    <loc>' . $loc . "</loc>\n";
            echo '    <lastmod>' . self::xml_esc( (string) $v['lastmod'] ) . "</lastmod>\n";
            echo "    <video:video>\n";
            echo '      <video:thumbnail_loc>' . $thumb . "</video:thumbnail_loc>\n";
            echo '      <video:title>' . self::xml_esc( (string) $v['title'] ) . "</video:title>\n";
            echo '      <video:description>' . self::xml_esc( (string) $v['desc'] ) . "</video:description>\n";
            if ( '' !== $content ) {
                echo '      <video:content_loc>' . $content . "</video:content_loc>\n";
            }
            if ( '' !== $player ) {
                echo '      <video:player_loc>' . $player . "</video:player_loc>\n";
            }
            echo '      <video:duration>' . max( 1, (int) $v['duration'] ) . "</video:duration>\n";
            echo '      <video:publication_date>' . self::xml_esc( (string) $v['pub_date'] ) . "</video:publication_date>\n";
            echo "      <video:family_friendly>yes</video:family_friendly>\n";
            echo "    </video:video>\n";
            echo "  </url>\n";
            $emitted++;
        }

        if ( 0 === $emitted ) {
            self::emit_url_entry( home_url( '/courses/' ), current_time( 'c' ), 'weekly', '0.80' );
        }

        echo '</urlset>';
    }

    private static function render_language_sitemap( string $lang, int $page = 1 ): void {
        echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml" xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">' . "\n";

        $args = array(
            'post_type'      => array( 'post', 'tutorials', 'code', 'tools', 'hs_course', 'cyber', 'projects', 'device_review', 'device_price', 'tech_news', 'troubleshooting', 'hs_question', 'hs_resource', 'hs_cyber_lab' ),
            'post_status'    => 'publish',
            'posts_per_page' => self::MAX_URLS_PER_PAGE,
            'paged'          => max( 1, $page ),
            'orderby'        => 'modified',
            'order'          => 'DESC',
            'no_found_rows'  => true,
            'meta_query'     => self::get_indexable_meta_query(),
        );

        $emitted = 0;
        $query   = new \WP_Query( $args );

        if ( $query->have_posts() ) {
            while ( $query->have_posts() ) {
                $query->the_post();
                $post_id   = (int) get_the_ID();
                $permalink = (string) get_permalink( $post_id );
                $lastmod   = (string) ( get_the_modified_date( 'c', $post_id ) ?: current_time( 'c' ) );
                $title     = (string) get_the_title( $post_id );
                $has_bn    = ( 1 === preg_match( '/[\x{0980}-\x{09FF}]/u', $title . ' ' . wp_strip_all_tags( (string) get_post_field( 'post_excerpt', $post_id ) ) ) );

                $alts = class_exists( TranslationLedger::class )
                    ? TranslationLedger::get_translation_alternates( $post_id )
                    : array();

                if ( ! empty( $alts ) ) {
                    if ( empty( $alts[ $lang ] ) ) {
                        continue;
                    }
                    $permalink = (string) $alts[ $lang ];
                } else {
                    if ( 'bn' === $lang && ! $has_bn ) {
                        continue;
                    }
                    if ( 'en' === $lang && $has_bn && '' === (string) get_post_meta( $post_id, '_hs_title_en', true ) ) {
                        continue;
                    }
                }

                $safe_loc = self::xml_url( $permalink );
                if ( '' === $safe_loc ) {
                    continue;
                }

                echo "  <url>\n";
                echo '    <loc>' . $safe_loc . "</loc>\n";
                echo '    <lastmod>' . self::xml_esc( $lastmod ) . "</lastmod>\n";
                echo "    <changefreq>weekly</changefreq>\n";
                echo "    <priority>0.80</priority>\n";

                if ( ! empty( $alts ) ) {
                    foreach ( $alts as $alt_code => $alt_url ) {
                        $safe_alt = self::xml_url( (string) $alt_url );
                        if ( '' !== $safe_alt ) {
                            $rfc = 'bn' === $alt_code ? 'bn-BD' : ( 'en' === $alt_code ? 'en-BD' : sanitize_key( (string) $alt_code ) );
                            echo '    <xhtml:link rel="alternate" hreflang="' . self::xml_esc( $rfc ) . '" href="' . $safe_alt . "\" />\n";
                        }
                    }
                }

                $featured_image = (string) ( get_the_post_thumbnail_url( $post_id, 'large' ) ?: '' );
                if ( '' === $featured_image && 'tools' === get_post_type( $post_id ) ) {
                    $featured_image = SocialShareImageEngine::get_tool_banner_url( sanitize_key( (string) get_post_field( 'post_name', $post_id ) ) );
                } elseif ( '' === $featured_image ) {
                    $featured_image = SocialShareImageEngine::resolve_post_og_image( $post_id )['url'];
                }
                if ( '' !== $featured_image ) {
                    $safe_img = self::xml_url( $featured_image );
                    if ( '' !== $safe_img ) {
                        echo "    <image:image>\n";
                        echo '      <image:loc>' . $safe_img . "</image:loc>\n";
                        echo '      <image:title>' . self::xml_esc( $title ) . "</image:title>\n";
                        echo "    </image:image>\n";
                    }
                }

                echo "  </url>\n";
                $emitted++;
            }
            wp_reset_postdata();
        }

        if ( 0 === $emitted ) {
            self::emit_url_entry( home_url( '/' ), current_time( 'c' ), 'daily', '0.90' );
        }

        echo '</urlset>';
    }

    private static function render_tools_sitemap( int $page = 1 ): void {
        echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">' . "\n";

        $now_iso   = current_time( 'c' );
        $most_used = class_exists( VerifiedToolsCatalog::class ) ? VerifiedToolsCatalog::get_most_used_ids() : array();
        $items     = array();
        $seen_slug = array();

        $items[] = array(
            'loc'   => home_url( '/tools/' ),
            'lm'    => $now_iso,
            'freq'  => 'daily',
            'prio'  => '0.95',
            'img'   => (string) ( SocialShareImageEngine::resolve_hub_og_image( 'tools' )['url'] ?? '' ),
            'title' => 'HackersShikkhok Free Online Tools Center',
            'cap'   => 'Privacy-First Browser Developer & Cybersecurity Tools Hub',
        );

        if ( class_exists( CategoryArchitecture::class ) ) {
            foreach ( CategoryArchitecture::get_tool_category_definitions() as $t_slug => $t_cfg ) {
                $t_clean = sanitize_key( (string) $t_slug );
                $t_name  = (string) ( $t_cfg['title_en'] ?? ( $t_cfg['name'] ?? $t_clean ) );
                $items[] = array(
                    'loc'   => home_url( '/tools/category/' . rawurlencode( $t_clean ) . '/' ),
                    'lm'    => $now_iso,
                    'freq'  => 'weekly',
                    'prio'  => '0.85',
                    'img'   => (string) ( SocialShareImageEngine::resolve_hub_og_image( 'tools', $t_clean )['url'] ?? '' ),
                    'title' => $t_name . ' — Online Browser Tools',
                    'cap'   => 'Client-side privacy utilities by HackersShikkhok',
                );
            }
        }

        // Collect ALL published verified `tools` CPTs without 250-item truncation
        $db_tools = get_posts( array(
            'post_type'      => 'tools',
            'post_status'    => 'publish',
            'posts_per_page' => 2000,
            'orderby'        => 'title',
            'order'          => 'ASC',
            'meta_query'     => self::get_indexable_meta_query(),
        ) );

        foreach ( $db_tools as $tp ) {
            $pid  = (int) $tp->ID;
            $slug = (string) $tp->post_name;
            if ( '' === $slug || isset( $seen_slug[ $slug ] ) ) {
                continue;
            }
            if ( class_exists( VerifiedToolsCatalog::class ) && ! VerifiedToolsCatalog::is_verified_tool( $slug ) ) {
                continue;
            }
            $seen_slug[ $slug ] = true;
            $items[] = array(
                'loc'   => home_url( '/tools/' . rawurlencode( $slug ) . '/' ),
                'lm'    => (string) ( get_the_modified_date( 'c', $pid ) ?: $now_iso ),
                'freq'  => 'weekly',
                'prio'  => in_array( $slug, $most_used, true ) ? '0.90' : '0.85',
                'img'   => SocialShareImageEngine::get_tool_banner_url( sanitize_key( $slug ) ),
                'title' => (string) $tp->post_title . ' — HackersShikkhok Verified Tool',
                'cap'   => 'Verified In-Browser Security & Developer Utility',
            );
        }

        if ( class_exists( UniversalToolRegistry::class ) ) {
            $verified_tools = UniversalToolRegistry::get_verified_tools();
            $site_url       = home_url( '/' );
            foreach ( $verified_tools as $slug => $tool ) {
                $slug_str = (string) $slug;
                if ( '' === $slug_str || isset( $seen_slug[ $slug_str ] ) ) {
                    continue;
                }
                $seen_slug[ $slug_str ] = true;
                $tool_name = (string) ( $tool['name'] ?? ucfirst( str_replace( '-', ' ', $slug_str ) ) );
                $items[]   = array(
                    'loc'   => trailingslashit( $site_url . 'tools/' . rawurlencode( $slug_str ) ),
                    'lm'    => $now_iso,
                    'freq'  => 'weekly',
                    'prio'  => in_array( $slug_str, $most_used, true ) ? '0.90' : '0.85',
                    'img'   => SocialShareImageEngine::get_tool_banner_url( sanitize_key( $slug_str ) ),
                    'title' => $tool_name . ' — Verified Online Developer Tool',
                    'cap'   => 'Browser-Executed Algorithmic Utility with Zero Uploads',
                );
            }
        }

        $offset  = ( max( 1, $page ) - 1 ) * self::MAX_URLS_PER_PAGE;
        $slice   = array_slice( $items, $offset, self::MAX_URLS_PER_PAGE );
        $emitted = 0;

        foreach ( $slice as $it ) {
            if ( self::emit_url_entry( $it['loc'], $it['lm'], $it['freq'], $it['prio'], $it['img'], $it['title'], $it['cap'] ) ) {
                $emitted++;
            }
        }

        if ( 0 === $emitted ) {
            self::emit_url_entry( home_url( '/tools/' ), $now_iso, 'daily', '0.95' );
        }

        echo '</urlset>';
    }

    private static function render_courses_sitemap(): void {
        echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">' . "\n";

        $now_iso     = current_time( 'c' );
        $courses_img = (string) ( SocialShareImageEngine::resolve_hub_og_image( 'courses' )['url'] ?? '' );
        self::emit_url_entry( home_url( '/courses/' ), $now_iso, 'daily', '0.95', $courses_img, 'HackersShikkhok Cyber Academy & Courses' );
        self::emit_url_entry( home_url( '/academy/' ), $now_iso, 'weekly', '0.90', $courses_img, 'HackersShikkhok Interactive LMS Player' );

        if ( class_exists( CategoryArchitecture::class ) ) {
            foreach ( CategoryArchitecture::get_faculty_definitions() as $f_slug => $f_cfg ) {
                $f_clean = sanitize_key( (string) $f_slug );
                $f_img   = (string) ( SocialShareImageEngine::resolve_hub_og_image( 'courses', $f_clean )['url'] ?? '' );
                $f_title = (string) ( $f_cfg['title_en'] ?? ( $f_cfg['name'] ?? $f_clean ) );
                self::emit_url_entry(
                    home_url( '/courses/faculty/' . rawurlencode( $f_clean ) . '/' ),
                    $now_iso,
                    'weekly',
                    '0.90',
                    $f_img,
                    $f_title . ' — Academy Faculty'
                );
            }
        }

        $emitted_slugs = array();
        $args          = array(
            'post_type'      => 'hs_course',
            'post_status'    => 'publish',
            'posts_per_page' => 250,
            'orderby'        => 'modified',
            'order'          => 'DESC',
            'no_found_rows'  => true,
            'meta_query'     => self::get_indexable_meta_query(),
        );

        $query = new \WP_Query( $args );
        if ( $query->have_posts() ) {
            while ( $query->have_posts() ) {
                $query->the_post();
                $post_id   = (int) get_the_ID();
                $slug      = (string) get_post_field( 'post_name', $post_id );
                $permalink = (string) get_permalink( $post_id );
                $lastmod   = (string) ( get_the_modified_date( 'c', $post_id ) ?: $now_iso );
                $title     = (string) get_the_title( $post_id );
                $thumbnail = (string) ( get_the_post_thumbnail_url( $post_id, 'large' ) ?: '' );
                if ( '' === $thumbnail && class_exists( SocialShareImageEngine::class ) ) {
                    $thumbnail = (string) ( SocialShareImageEngine::resolve_post_og_image( $post_id )['url'] ?? '' );
                }

                if ( '' !== $slug ) {
                    $emitted_slugs[ $slug ] = true;
                }
                self::emit_url_entry(
                    $permalink,
                    $lastmod,
                    'weekly',
                    '0.95',
                    $thumbnail,
                    $title . ' — Free Cybersecurity Course'
                );
            }
            wp_reset_postdata();
        }

        if ( class_exists( VerifiedCoursesSeed::class ) ) {
            foreach ( VerifiedCoursesSeed::get_courses() as $sc ) {
                $cid = sanitize_title( (string) ( $sc['courseId'] ?? '' ) );
                if ( '' === $cid || isset( $emitted_slugs[ $cid ] ) ) {
                    continue;
                }
                $c_img = (string) ( SocialShareImageEngine::resolve_hub_og_image( 'courses', $cid )['url'] ?? '' );
                self::emit_url_entry(
                    home_url( '/courses/' . rawurlencode( $cid ) . '/' ),
                    $now_iso,
                    'weekly',
                    '0.90',
                    $c_img,
                    (string) ( $sc['titleEn'] ?? $cid ) . ' — Academy Course'
                );
            }
        }

        echo '</urlset>';
    }

    private static function render_cve_sitemap(): void {
        echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";

        global $wpdb;
        $emitted = 0;
        $table   = $wpdb->prefix . 'hs_security_intelligence';
        if ( $wpdb->get_var( "SHOW TABLES LIKE '{$table}'" ) === $table ) {
            $records = $wpdb->get_results(
                "SELECT cve_id, updated_at FROM {$table} WHERE publish_status = 'published' ORDER BY updated_at DESC LIMIT 200",
                ARRAY_A
            );

            foreach ( (array) $records as $row ) {
                $ts      = strtotime( (string) ( $row['updated_at'] ?? '' ) );
                $lastmod = $ts ? gmdate( 'c', $ts ) : current_time( 'c' );
                if ( self::emit_url_entry( home_url( '/cve/' . rawurlencode( sanitize_key( (string) $row['cve_id'] ) ) . '/' ), $lastmod, 'weekly', '0.75' ) ) {
                    $emitted++;
                }
            }
        }

        if ( 0 === $emitted ) {
            self::emit_url_entry( home_url( '/cyber/' ), current_time( 'c' ), 'weekly', '0.70' );
        }

        echo '</urlset>';
    }

    private static function render_generic_sitemap(): void {
        echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
        self::emit_url_entry( home_url( '/' ), current_time( 'c' ), 'daily', '0.80' );
        echo '</urlset>';
    }
}