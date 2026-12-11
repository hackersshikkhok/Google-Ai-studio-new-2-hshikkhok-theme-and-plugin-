<?php
/**
 * Native Cache Warmer / Sitemap Crawler Engine.
 * Pre-warms Desktop & Mobile page cache buckets automatically.
 *
 * @package HackersShikkhok\Core\LiteSpeed
 */

declare(strict_types=1);

namespace HackersShikkhok\Core\LiteSpeed;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class CrawlerEngine {

    public const STATE_OPTION = 'hs_lscache_crawler_state';
    public const CRON_HOOK    = 'hs_lscache_crawler_cron';

    public static function register(): void {
        add_action( self::CRON_HOOK, array( self::class, 'run_scheduled_crawl' ) );
    }

    /**
     * Collect site URLs from sitemap or fallback to WP posts/categories.
     *
     * @return array<int,string>
     */
    public static function collect_urls( int $limit = 60 ): array {
        $urls        = array( home_url( '/' ) );
        $sitemap_url = trim( (string) Options::get( 'crawler_sitemap', '' ) );
        if ( '' === $sitemap_url ) {
            $sitemap_url = home_url( '/sitemap_index.xml' );
        }

        $child_sitemaps = array();
        $resp           = wp_remote_get( $sitemap_url, array( 'timeout' => 8, 'sslverify' => false ) );
        if ( ! is_wp_error( $resp ) && 200 === (int) wp_remote_retrieve_response_code( $resp ) ) {
            $body = (string) wp_remote_retrieve_body( $resp );
            if ( preg_match_all( '/<loc>(https?:\/\/[^<]+)<\/loc>/i', $body, $m ) && ! empty( $m[1] ) ) {
                foreach ( $m[1] as $loc ) {
                    $clean_loc = esc_url_raw( trim( $loc ) );
                    if ( '' === $clean_loc ) {
                        continue;
                    }
                    if ( str_ends_with( strtolower( $clean_loc ), '.xml' ) ) {
                        $child_sitemaps[] = $clean_loc;
                    } else {
                        $urls[] = $clean_loc;
                    }
                }
            }
        }

        if ( ! empty( $child_sitemaps ) ) {
            foreach ( array_slice( array_unique( $child_sitemaps ), 0, 8 ) as $child_xml ) {
                if ( count( $urls ) >= $limit ) {
                    break;
                }
                $cresp = wp_remote_get( $child_xml, array( 'timeout' => 8, 'sslverify' => false ) );
                if ( ! is_wp_error( $cresp ) && 200 === (int) wp_remote_retrieve_response_code( $cresp ) ) {
                    $cbody = (string) wp_remote_retrieve_body( $cresp );
                    if ( preg_match_all( '/<loc>(https?:\/\/[^<]+)<\/loc>/i', $cbody, $cm ) && ! empty( $cm[1] ) ) {
                        foreach ( $cm[1] as $cloc ) {
                            $clean_cloc = esc_url_raw( trim( $cloc ) );
                            if ( '' !== $clean_cloc && ! str_ends_with( strtolower( $clean_cloc ), '.xml' ) ) {
                                $urls[] = $clean_cloc;
                            }
                        }
                    }
                }
            }
        }

        if ( count( $urls ) < 5 ) {
            $cats = get_categories( array( 'hide_empty' => true, 'number' => 15 ) );
            foreach ( $cats as $cat ) {
                $link = get_category_link( $cat->term_id );
                if ( is_string( $link ) ) {
                    $urls[] = $link;
                }
            }
            $posts = get_posts( array(
                'post_type'      => array( 'post', 'page', 'tutorials', 'tools', 'hs_course' ),
                'post_status'    => 'publish',
                'posts_per_page' => $limit,
                'fields'         => 'ids',
                'no_found_rows'  => true,
            ) );
            foreach ( $posts as $pid ) {
                $link = get_permalink( (int) $pid );
                if ( is_string( $link ) ) {
                    $urls[] = $link;
                }
            }
        }

        $urls = array_values( array_unique( array_filter( $urls ) ) );
        return array_slice( $urls, 0, max( 5, $limit ) );
    }

    /**
     * Crawl a batch of URLs (Desktop + optional Mobile UA) to warm caches.
     *
     * @param array<int,string> $urls
     * @return array<int,array<string,mixed>>
     */
    public static function crawl_urls( array $urls ): array {
        $delay_us = max( 0, min( 2000, (int) Options::get( 'crawler_delay_ms', 150 ) ) ) * 1000;
        $mobile   = (bool) Options::get( 'crawler_mobile', true ) && (bool) Options::get( 'cache_mobile', true );
        $results  = array();

        $uas = array(
            'desktop' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) HackersShikkhokCrawler/6.0',
        );
        if ( $mobile ) {
            $uas['mobile'] = 'Mozilla/5.0 (Linux; Android 14; Mobile) HackersShikkhokCrawler/6.0';
        }

        foreach ( $urls as $url ) {
            foreach ( $uas as $device => $ua ) {
                $start = microtime( true );
                $resp  = wp_remote_get( $url, array(
                    'timeout'     => 10,
                    'sslverify'   => false,
                    'user-agent'  => $ua,
                    'redirection' => 2,
                ) );
                $ms = (int) round( ( microtime( true ) - $start ) * 1000 );
                if ( is_wp_error( $resp ) ) {
                    $results[] = array( 'url' => $url, 'device' => $device, 'code' => 0, 'status' => 'ERR', 'ms' => $ms );
                } else {
                    $code   = (int) wp_remote_retrieve_response_code( $resp );
                    $cache  = (string) wp_remote_retrieve_header( $resp, 'x-hs-cache' );
                    $ls_hdr = (string) wp_remote_retrieve_header( $resp, 'x-litespeed-cache' );
                    $status = $cache !== '' ? $cache : ( $ls_hdr !== '' ? $ls_hdr : 'WARMED' );
                    $results[] = array( 'url' => $url, 'device' => $device, 'code' => $code, 'status' => $status, 'ms' => $ms );
                }
                if ( $delay_us > 0 ) {
                    usleep( $delay_us );
                }
            }
        }

        $state = array(
            'last_run'      => current_time( 'mysql' ),
            'last_count'    => count( $results ),
            'recent'        => array_slice( $results, 0, 20 ),
        );
        update_option( self::STATE_OPTION, $state, false );
        Logger::add( 'CRAWLER', 'Warmed ' . count( $results ) . ' URL/device snapshots.' );

        return $results;
    }

    public static function run_scheduled_crawl(): void {
        if ( ! (bool) Options::get( 'crawler_enabled', false ) ) {
            return;
        }
        $limit = max( 5, (int) Options::get( 'crawler_limit', 60 ) );
        $urls  = self::collect_urls( $limit );
        self::crawl_urls( $urls );
    }

    /**
     * @return array<string,mixed>
     */
    public static function get_state(): array {
        $st = get_option( self::STATE_OPTION, array() );
        return is_array( $st ) ? $st : array();
    }
}
