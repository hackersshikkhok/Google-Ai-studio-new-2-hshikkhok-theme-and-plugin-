<?php
/**
 * HackersShikkhok — Multilingual XML Sitemap Index & Child Engine
 *
 * Implements Google Search Console compliant sitemap structure with Google Image Sitemap protocol:
 * - /sitemap_index.xml (Master index)
 * - /sitemap-bn.xml (Bengali articles, courses & tools)
 * - /sitemap-en.xml (English articles, courses & tools)
 * - /sitemap-tools.xml (All 2,024+ free developer & security tools with dynamic vector SVG images)
 * - /sitemap-courses.xml (Cybersecurity Academy courses & CTF labs with SVG banners)
 * - /sitemap-cve.xml (Curated security advisories & CVE analyses)
 *
 * Excludes drafts, private posts, and non-canonical duplicates.
 *
 * @package HackersShikkhok\Core\SEO
 */

declare(strict_types=1);

namespace HackersShikkhok\Theme\Modules\SEO;

use HackersShikkhok\Theme\Modules\Platform\CategoryArchitecture;
use HackersShikkhok\Theme\Modules\SEO\TranslationLedger;
use HackersShikkhok\Theme\Modules\Tools\UniversalToolRegistry;
use HackersShikkhok\Theme\Modules\Tools\VerifiedToolsCatalog;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class MultilingualSitemapEngine {

    public static function register(): void {
        add_action( 'init', array( self::class, 'register_sitemap_rewrites' ) );
        add_filter( 'query_vars', array( self::class, 'register_query_vars' ) );
        add_action( 'template_redirect', array( self::class, 'dispatch_sitemap_request' ), 1 );
    }

    public static function register_sitemap_rewrites(): void {
        add_rewrite_rule( '^sitemap\.xml$', 'index.php?hs_sitemap=index', 'top' );
        add_rewrite_rule( '^sitemap_index\.xml$', 'index.php?hs_sitemap=index', 'top' );
        add_rewrite_rule( '^sitemap-([a-z0-9_-]+)\.xml$', 'index.php?hs_sitemap=$matches[1]', 'top' );
    }

    public static function register_query_vars( array $vars ): array {
        $vars[] = 'hs_sitemap';
        return $vars;
    }

    public static function dispatch_sitemap_request(): void {
        $type = get_query_var( 'hs_sitemap' );
        
        // Zero-Fail Direct Request-URI Inspection (Works even before rewrite flush)
        if ( empty( $type ) ) {
            $uri  = isset( $_SERVER['REQUEST_URI'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';
            $path = trim( (string) wp_parse_url( $uri, PHP_URL_PATH ), '/' );
            if ( $path === 'sitemap.xml' || $path === 'sitemap_index.xml' ) {
                $type = 'index';
            } elseif ( preg_match( '/^sitemap-([a-z0-9_-]+)\.xml$/', $path, $matches ) ) {
                $type = $matches[1];
            }
        }

        if ( empty( $type ) ) {
            return;
        }

        // Clean any output buffer to ensure pure valid XML without whitespace
        if ( ob_get_level() > 0 ) {
            ob_clean();
        }

        header( 'Content-Type: application/xml; charset=utf-8' );
        header( 'X-Robots-Tag: noindex, follow' );

        if ( 'index' === $type ) {
            self::render_sitemap_index();
        } elseif ( 'categories' === $type ) {
            self::render_categories_sitemap();
        } elseif ( 'bn' === $type || 'en' === $type ) {
            self::render_language_sitemap( $type );
        } elseif ( 'tools' === $type ) {
            self::render_tools_sitemap();
        } elseif ( 'courses' === $type ) {
            self::render_courses_sitemap();
        } elseif ( 'forum' === $type ) {
            self::render_cpt_sitemap( 'hs_question', 0.85 );
        } elseif ( 'reviews' === $type ) {
            self::render_cpt_sitemap( 'device_review', 0.90 );
        } elseif ( 'prices' === $type ) {
            self::render_cpt_sitemap( 'device_price', 0.90 );
        } elseif ( 'news' === $type ) {
            self::render_cpt_sitemap( 'tech_news', 0.90 );
        } elseif ( 'posts' === $type ) {
            self::render_cpt_sitemap( 'post', 0.85 );
        } elseif ( 'pages' === $type ) {
            self::render_cpt_sitemap( 'page', 0.80 );
        } elseif ( 'tutorials' === $type ) {
            self::render_cpt_sitemap( 'tutorials', 0.85 );
        } elseif ( 'notices' === $type ) {
            self::render_cpt_sitemap( 'hs_notice', 0.70 );
        } elseif ( 'code' === $type ) {
            self::render_cpt_sitemap( 'code', 0.80 );
        } elseif ( 'videos' === $type ) {
            self::render_cpt_sitemap( 'hs_video', 0.80 );
        } elseif ( 'resources' === $type ) {
            self::render_cpt_sitemap( 'hs_resource', 0.80 );
        } elseif ( 'cve' === $type ) {
            self::render_cve_sitemap();
        } else {
            self::render_generic_sitemap( $type );
        }
        exit;
    }

    public static function get_all_sitemap_urls(): array {
        return array(
            'Master Index'        => home_url( '/sitemap_index.xml' ),
            'Standard XML'        => home_url( '/sitemap.xml' ),
            'Pillar Categories'   => home_url( '/sitemap-categories.xml' ),
            'Articles & Posts'    => home_url( '/sitemap-posts.xml' ),
            'Core Pages & Legal'  => home_url( '/sitemap-pages.xml' ),
            'Device Reviews'      => home_url( '/sitemap-reviews.xml' ),
            'Device Prices'       => home_url( '/sitemap-prices.xml' ),
            'Tech News'           => home_url( '/sitemap-news.xml' ),
            'Verified Dev Tools'  => home_url( '/sitemap-tools.xml' ),
            'Academy Courses'     => home_url( '/sitemap-courses.xml' ),
            'Community Forum Q&A' => home_url( '/sitemap-forum.xml' ),
            'Tutorials'           => home_url( '/sitemap-tutorials.xml' ),
            'Code Library'        => home_url( '/sitemap-code.xml' ),
            'Video Briefings'     => home_url( '/sitemap-videos.xml' ),
            'Resources'           => home_url( '/sitemap-resources.xml' ),
            'Bengali Articles'    => home_url( '/sitemap-bn.xml' ),
            'English Articles'    => home_url( '/sitemap-en.xml' ),
        );
    }

    private static function render_sitemap_index(): void {
        echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        echo '<sitemapindex xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
        
        $sitemaps = array(
            'categories' => current_time( 'c' ),
            'posts'      => current_time( 'c' ),
            'pages'      => current_time( 'c' ),
            'reviews'    => current_time( 'c' ),
            'prices'     => current_time( 'c' ),
            'news'       => current_time( 'c' ),
            'tools'      => current_time( 'c' ),
            'courses'    => current_time( 'c' ),
            'forum'      => current_time( 'c' ),
            'tutorials'  => current_time( 'c' ),
            'code'       => current_time( 'c' ),
            'videos'     => current_time( 'c' ),
            'resources'  => current_time( 'c' ),
            'notices'    => current_time( 'c' ),
            'bn'         => current_time( 'c' ),
            'en'         => current_time( 'c' ),
        );

        foreach ( $sitemaps as $slug => $lastmod ) {
            echo "  <sitemap>\n";
            echo '    <loc>' . esc_url( home_url( "/sitemap-{$slug}.xml" ) ) . "</loc>\n";
            echo '    <lastmod>' . esc_html( $lastmod ) . "</lastmod>\n";
            echo "  </sitemap>\n";
        }

        echo '</sitemapindex>';
    }

    private static function render_categories_sitemap(): void {
        echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";

        $now_iso = current_time( 'c' );
        $pillars = class_exists( CategoryArchitecture::class )
            ? CategoryArchitecture::get_pillar_categories( true )
            : array();

        foreach ( $pillars as $cat ) {
            if ( empty( $cat['url'] ) || 'uncategorized' === ( $cat['slug'] ?? '' ) ) {
                continue;
            }
            echo "  <url>\n";
            echo '    <loc>' . esc_url( (string) $cat['url'] ) . "</loc>\n";
            echo '    <lastmod>' . esc_html( $now_iso ) . "</lastmod>\n";
            echo "    <changefreq>weekly</changefreq>\n";
            echo "    <priority>0.85</priority>\n";
            echo "  </url>\n";
        }

        echo '</urlset>';
    }

    private static function render_cpt_sitemap( string $cpt, float $priority = 0.85 ): void {
        echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">' . "\n";

        $args = array(
            'post_type'      => $cpt,
            'post_status'    => 'publish',
            'posts_per_page' => 500,
            'orderby'        => 'modified',
            'order'          => 'DESC',
            'no_found_rows'  => true,
            'meta_query'     => array(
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
            ),
        );

        $query = new \WP_Query( $args );
        if ( $query->have_posts() ) {
            while ( $query->have_posts() ) {
                $query->the_post();
                $post_id   = get_the_ID();
                $permalink = get_permalink();
                $lastmod   = get_the_modified_date( 'c' );
                $title     = get_the_title();
                $thumbnail = get_the_post_thumbnail_url( $post_id, 'large' );

                echo "  <url>\n";
                echo '    <loc>' . esc_url( $permalink ) . "</loc>\n";
                echo '    <lastmod>' . esc_html( $lastmod ) . "</lastmod>\n";
                echo "    <changefreq>daily</changefreq>\n";
                echo '    <priority>' . esc_html( number_format( $priority, 2 ) ) . "</priority>\n";

                if ( $thumbnail ) {
                    echo "    <image:image>\n";
                    echo '      <image:loc>' . esc_url( $thumbnail ) . "</image:loc>\n";
                    echo '      <image:title>' . esc_html( $title ) . "</image:title>\n";
                    echo "    </image:image>\n";
                }

                echo "  </url>\n";
            }
            wp_reset_postdata();
        }

        echo '</urlset>';
    }

    private static function render_language_sitemap( string $lang ): void {
        echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml" xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">' . "\n";

        // Query only published, publicly queryable posts
        $args = array(
            'post_type'      => array( 'post', 'tutorials', 'code', 'tools', 'hs_course', 'cyber', 'projects' ),
            'post_status'    => 'publish',
            'posts_per_page' => 500,
            'orderby'        => 'modified',
            'order'          => 'DESC',
            'no_found_rows'  => true,
        );

        $query = new \WP_Query( $args );

        if ( $query->have_posts() ) {
            while ( $query->have_posts() ) {
                $query->the_post();
                $post_id   = get_the_ID();
                $permalink = get_permalink();
                $lastmod   = get_the_modified_date( 'c' );
                $title     = get_the_title();

                if ( class_exists( TranslationLedger::class ) ) {
                    $alts = TranslationLedger::get_translation_alternates( (int) $post_id );
                    if ( ! empty( $alts[ $lang ] ) ) {
                        $permalink = $alts[ $lang ];
                    }
                }

                echo "  <url>\n";
                echo '    <loc>' . esc_url( $permalink ) . "</loc>\n";
                echo '    <lastmod>' . esc_html( $lastmod ) . "</lastmod>\n";
                echo "    <changefreq>weekly</changefreq>\n";
                echo "    <priority>0.8</priority>\n";

                $featured_image = get_the_post_thumbnail_url( $post_id, 'full' );
                if ( ! $featured_image && get_post_type() === 'tools' ) {
                    $featured_image = home_url( '/wp-json/hackersshikkhok/v1/tools/banner/' . sanitize_key( get_post_field( 'post_name', $post_id ) ) );
                }
                if ( $featured_image ) {
                    echo "    <image:image>\n";
                    echo '      <image:loc>' . esc_url( $featured_image ) . "</image:loc>\n";
                    echo '      <image:title>' . esc_html( $title ) . "</image:title>\n";
                    echo "    </image:image>\n";
                }

                echo "  </url>\n";
            }
            wp_reset_postdata();
        }

        echo '</urlset>';
    }

    private static function render_tools_sitemap(): void {
        echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">' . "\n";

        $now_iso       = current_time( 'c' );
        $most_used     = class_exists( VerifiedToolsCatalog::class ) ? VerifiedToolsCatalog::get_most_used_ids() : array();
        $emitted_slugs = array();

        // 0. Main Verified Tools Hub
        echo "  <url>\n";
        echo '    <loc>' . esc_url( home_url( '/tools/' ) ) . "</loc>\n";
        echo '    <lastmod>' . esc_html( $now_iso ) . "</lastmod>\n";
        echo "    <changefreq>daily</changefreq>\n";
        echo "    <priority>0.95</priority>\n";
        echo "  </url>\n";

        // 1. Output verified, indexable WordPress CPT tools
        $args = array(
            'post_type'      => 'tools',
            'post_status'    => 'publish',
            'posts_per_page' => 250,
            'orderby'        => 'title',
            'order'          => 'ASC',
            'no_found_rows'  => true,
            'meta_query'     => array(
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
            ),
        );

        $query = new \WP_Query( $args );
        if ( $query->have_posts() ) {
            while ( $query->have_posts() ) {
                $query->the_post();
                $slug = (string) get_post_field( 'post_name', get_the_ID() );
                if ( '' === $slug ) {
                    continue;
                }
                if ( class_exists( VerifiedToolsCatalog::class ) && ! VerifiedToolsCatalog::is_verified_tool( $slug ) ) {
                    continue;
                }
                $emitted_slugs[ $slug ] = true;

                $svg_banner = home_url( '/wp-json/hackersshikkhok/v1/tools/banner/' . sanitize_key( $slug ) );
                $tool_title = get_the_title();
                $prio       = in_array( $slug, $most_used, true ) ? '0.90' : '0.85';

                echo "  <url>\n";
                echo '    <loc>' . esc_url( home_url( '/tools/' . rawurlencode( $slug ) . '/' ) ) . "</loc>\n";
                echo '    <lastmod>' . esc_html( get_the_modified_date( 'c' ) ) . "</lastmod>\n";
                echo "    <changefreq>weekly</changefreq>\n";
                echo '    <priority>' . esc_html( $prio ) . "</priority>\n";
                echo "    <image:image>\n";
                echo '      <image:loc>' . esc_url( $svg_banner ) . "</image:loc>\n";
                echo '      <image:title>' . esc_html( $tool_title ) . " — HackersShikkhok Verified Tool</image:title>\n";
                echo "      <image:caption>Verified In-Browser Security &amp; Developer Utility</image:caption>\n";
                echo "    </image:image>\n";
                echo "  </url>\n";
            }
            wp_reset_postdata();
        }

        // 2. Output Verified Algorithmic Registry Tools ONLY (excludes quarantined clones)
        if ( class_exists( UniversalToolRegistry::class ) ) {
            $verified_tools = UniversalToolRegistry::get_verified_tools();
            $site_url       = home_url( '/' );

            foreach ( $verified_tools as $slug => $tool ) {
                if ( isset( $emitted_slugs[ $slug ] ) ) {
                    continue;
                }

                $tool_url   = trailingslashit( $site_url . 'tools/' . sanitize_key( (string) $slug ) );
                $tool_name  = $tool['name'] ?? ucfirst( str_replace( '-', ' ', (string) $slug ) );
                $svg_banner = home_url( '/wp-json/hackersshikkhok/v1/tools/banner/' . sanitize_key( (string) $slug ) );
                $prio       = in_array( (string) $slug, $most_used, true ) ? '0.90' : '0.85';

                echo "  <url>\n";
                echo '    <loc>' . esc_url( $tool_url ) . "</loc>\n";
                echo '    <lastmod>' . esc_html( $now_iso ) . "</lastmod>\n";
                echo "    <changefreq>weekly</changefreq>\n";
                echo '    <priority>' . esc_html( $prio ) . "</priority>\n";
                echo "    <image:image>\n";
                echo '      <image:loc>' . esc_url( $svg_banner ) . "</image:loc>\n";
                echo '      <image:title>' . esc_html( (string) $tool_name ) . " — Verified Online Developer Tool</image:title>\n";
                echo "      <image:caption>Browser-Executed Algorithmic Utility with Zero Uploads</image:caption>\n";
                echo "    </image:image>\n";
                echo "  </url>\n";
            }
        }

        echo '</urlset>';
    }

    private static function render_courses_sitemap(): void {
        echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">' . "\n";

        $args = array(
            'post_type'      => 'hs_course',
            'post_status'    => 'publish',
            'posts_per_page' => 200,
            'orderby'        => 'modified',
            'order'          => 'DESC',
            'no_found_rows'  => true,
        );

        $query = new \WP_Query( $args );
        if ( $query->have_posts() ) {
            while ( $query->have_posts() ) {
                $query->the_post();
                $post_id   = get_the_ID();
                $permalink = get_permalink();
                $lastmod   = get_the_modified_date( 'c' );
                $title     = get_the_title();
                $thumbnail = get_the_post_thumbnail_url( $post_id, 'full' );

                echo "  <url>\n";
                echo '    <loc>' . esc_url( $permalink ) . "</loc>\n";
                echo '    <lastmod>' . esc_html( $lastmod ) . "</lastmod>\n";
                echo "    <changefreq>weekly</changefreq>\n";
                echo "    <priority>0.95</priority>\n";

                if ( $thumbnail ) {
                    echo "    <image:image>\n";
                    echo '      <image:loc>' . esc_url( $thumbnail ) . "</image:loc>\n";
                    echo '      <image:title>' . esc_html( $title ) . " — Free Cybersecurity Course</image:title>\n";
                    echo "    </image:image>\n";
                }

                echo "  </url>\n";
            }
            wp_reset_postdata();
        }

        echo '</urlset>';
    }

    private static function render_cve_sitemap(): void {
        echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";

        global $wpdb;
        $table = $wpdb->prefix . 'hs_security_intelligence';
        if ( $wpdb->get_var( "SHOW TABLES LIKE '{$table}'" ) === $table ) {
            $records = $wpdb->get_results(
                "SELECT cve_id, updated_at FROM {$table} WHERE publish_status = 'published' ORDER BY updated_at DESC LIMIT 200",
                ARRAY_A
            );

            foreach ( $records as $row ) {
                echo "  <url>\n";
                echo '    <loc>' . esc_url( home_url( '/cve/' . sanitize_key( $row['cve_id'] ) . '/' ) ) . "</loc>\n";
                echo '    <lastmod>' . esc_html( gmdate( 'c', strtotime( $row['updated_at'] ) ) ) . "</lastmod>\n";
                echo "    <changefreq>weekly</changefreq>\n";
                echo "    <priority>0.7</priority>\n";
                echo "  </url>\n";
            }
        }

        echo '</urlset>';
    }

    private static function render_generic_sitemap( string $slug ): void {
        echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
        echo "  <url>\n";
        echo '    <loc>' . esc_url( home_url( '/' ) ) . "</loc>\n";
        echo '    <lastmod>' . esc_html( current_time( 'c' ) ) . "</lastmod>\n";
        echo "  </url>\n";
        echo '</urlset>';
    }
}