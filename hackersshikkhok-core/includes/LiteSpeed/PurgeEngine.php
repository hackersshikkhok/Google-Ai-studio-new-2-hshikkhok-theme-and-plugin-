<?php
/**
 * Granular & Full Purge Engine (Pages, CSS/JS, Object/Transients, OPcache, Cloudflare, URL/Taxonomy).
 *
 * @package HackersShikkhok\Core\LiteSpeed
 */

declare(strict_types=1);

namespace HackersShikkhok\Core\LiteSpeed;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class PurgeEngine {

    private static bool $theme_sync_lock = false;

    public static function register(): void {
        // Automatic content invalidation based on configured Purge Rules
        add_action( 'save_post', array( self::class, 'on_save_post' ), 20, 2 );
        add_action( 'deleted_post', array( self::class, 'on_deleted_post' ), 20 );
        add_action( 'wp_insert_comment', array( self::class, 'on_comment_change' ), 20, 2 );
        add_action( 'edited_term', array( self::class, 'on_term_change' ), 20, 3 );
        add_action( 'switch_theme', array( self::class, 'on_upgrade_or_switch' ) );
        add_action( 'upgrader_process_complete', array( self::class, 'on_upgrade_or_switch' ) );

        // Listen to theme's purge hook without recursion
        add_action( 'hs_lscache_external_purge_all', array( self::class, 'purge_all_from_external' ) );
    }

    public static function purge_all_from_external(): void {
        if ( self::$theme_sync_lock ) {
            return;
        }
        self::purge_pages();
        self::purge_css_js();
    }

    /**
     * Purge Everything (Page Cache + CSS/JS + Object/Transients + OPcache + Theme + Cloudflare).
     *
     * @return array<string,mixed>
     */
    public static function purge_all( string $reason = 'Manual Purge All' ): array {
        $pages_removed  = self::purge_pages( false );
        $assets_removed = self::purge_css_js( false, false );
        $trans_removed  = self::purge_object_transients( false );
        $opcache_ok     = self::purge_opcache( false );

        if ( ! headers_sent() && CacheEngine::is_litespeed_server() ) {
            header( 'X-LiteSpeed-Purge: *' );
        }

        // Sync with HackersShikkhok Theme cache helper if loaded
        self::$theme_sync_lock = true;
        if ( function_exists( 'hs_purge_all_caches' ) ) {
            hs_purge_all_caches();
        }
        self::$theme_sync_lock = false;

        $cf_result = null;
        if ( (bool) Options::get( 'cf_enabled', false ) && (bool) Options::get( 'cf_auto_purge', true ) ) {
            if ( class_exists( __NAMESPACE__ . '\\CdnEngine' ) ) {
                $cf_result = CdnEngine::purge_cloudflare_all();
            }
        }

        update_option( 'hs_lscache_last_purge', array(
            'type'   => 'all',
            'time'   => current_time( 'mysql' ),
            'reason' => $reason,
        ), false );

        Logger::add( 'PURGE', "{$reason}: {$pages_removed} pages, {$assets_removed} CSS/JS assets, {$trans_removed} transients cleared." );

        return array(
            'pages_removed'      => $pages_removed,
            'assets_removed'     => $assets_removed,
            'transients_removed' => $trans_removed,
            'opcache_reset'      => $opcache_ok,
            'cloudflare'         => $cf_result,
        );
    }

    /**
     * Purge disk page cache files.
     */
    public static function purge_pages( bool $log = true ): int {
        $dir   = CacheEngine::get_pages_dir();
        $count = self::delete_dir_files( $dir );

        if ( ! headers_sent() && CacheEngine::is_litespeed_server() ) {
            header( 'X-LiteSpeed-Purge: public,private' );
        }
        if ( $log ) {
            Logger::add( 'PURGE', "Purged Page Cache ({$count} cached HTML files)." );
        }
        return $count;
    }

    /**
     * Purge minified/combined CSS & JS cache files, rotate asset salt, and invalidate HTML referencing old hashes.
     */
    public static function purge_css_js( bool $log = true, bool $purge_html_pages = true ): int {
        $dir   = CacheEngine::get_assets_dir();
        $count = self::delete_dir_files( $dir );
        update_option( 'hs_lscache_asset_salt', substr( md5( (string) microtime( true ) ), 0, 8 ), false );

        if ( $purge_html_pages ) {
            self::purge_pages( false );
            if ( ! headers_sent() && CacheEngine::is_litespeed_server() ) {
                header( 'X-LiteSpeed-Purge: *' );
            }
        }

        if ( $log ) {
            Logger::add( 'PURGE', "Purged Minified/Combined CSS & JS Cache ({$count} files)." );
        }
        return $count;
    }

    /**
     * Purge WP Object Cache & Transients.
     */
    public static function purge_object_transients( bool $log = true, bool $expired_only = false ): int {
        global $wpdb;
        $deleted = 0;

        if ( $wpdb ) {
            if ( $expired_only ) {
                $now     = time();
                $deleted = (int) $wpdb->query(
                    $wpdb->prepare(
                        "DELETE a, b FROM {$wpdb->options} a
                         INNER JOIN {$wpdb->options} b ON b.option_name = REPLACE(a.option_name, '_transient_timeout_', '_transient_')
                         WHERE a.option_name LIKE '\_transient\_timeout\_%' AND CAST(a.option_value AS UNSIGNED) < %d",
                        $now
                    )
                );
            } else {
                $deleted = (int) $wpdb->query(
                    "DELETE FROM {$wpdb->options}
                     WHERE option_name LIKE '\_transient\_%'
                        OR option_name LIKE '\_site\_transient\_%'"
                );
            }
        }

        if ( class_exists( __NAMESPACE__ . '\\SiteHealthHardening' ) ) {
            $deleted += SiteHealthHardening::flush_disk_object_cache();
        }
        wp_cache_flush();

        if ( $log ) {
            $mode = $expired_only ? 'Expired Transients' : 'Object Cache & All Transients';
            Logger::add( 'PURGE', "Purged {$mode} ({$deleted} DB rows flushed)." );
        }
        return $deleted;
    }

    /**
     * Reset PHP OPcache safely if available.
     */
    public static function purge_opcache( bool $log = true ): bool {
        $ok = false;
        if ( function_exists( 'opcache_reset' ) ) {
            $ok = (bool) @opcache_reset();
        }
        if ( $log ) {
            Logger::add( 'PURGE', $ok ? 'PHP OPcache reset successfully.' : 'PHP OPcache reset unavailable or disabled on server.' );
        }
        return $ok;
    }

    /**
     * Purge a specific URL (all device & dark-mode variants).
     */
    public static function purge_url( string $url ): int {
        $parsed = wp_parse_url( $url );
        if ( ! is_array( $parsed ) || empty( $parsed['path'] ) ) {
            $path = '/';
        } else {
            $path = (string) $parsed['path'];
            if ( ! empty( $parsed['query'] ) ) {
                $path .= '?' . $parsed['query'];
            }
        }

        $pages_dir = CacheEngine::get_pages_dir();
        $removed   = 0;

        if ( is_dir( $pages_dir ) ) {
            foreach ( glob( $pages_dir . '/*.meta.json' ) ?: array() as $meta_file ) {
                $raw  = @file_get_contents( $meta_file );
                $meta = is_string( $raw ) ? json_decode( $raw, true ) : null;
                if ( is_array( $meta ) && isset( $meta['uri'] ) && $meta['uri'] === $path ) {
                    $base = substr( $meta_file, 0, -9 ); // strip .meta.json
                    @unlink( $meta_file );
                    if ( file_exists( $base . '.html' ) ) {
                        @unlink( $base . '.html' );
                        $removed++;
                    }
                }
            }
        }

        if ( ! headers_sent() && CacheEngine::is_litespeed_server() ) {
            header( 'X-LiteSpeed-Purge: ' . $path );
        }

        if ( (bool) Options::get( 'cf_enabled', false ) && (bool) Options::get( 'cf_auto_purge', true ) && class_exists( __NAMESPACE__ . '\\CdnEngine' ) ) {
            CdnEngine::purge_cloudflare_urls( array( $url ) );
        }

        Logger::add( 'PURGE', "Purged URL {$path} ({$removed} variants)." );
        return $removed;
    }

    public static function purge_front_page(): int {
        return self::purge_url( home_url( '/' ) );
    }

    /**
     * Selective purge by post_type or taxonomy term.
     */
    public static function purge_by_scope( string $scope, string $value ): int {
        $removed = 0;
        if ( 'post_type' === $scope && '' !== $value ) {
            $archive = get_post_type_archive_link( $value );
            if ( is_string( $archive ) ) {
                $removed += self::purge_url( $archive );
            }
            $ids = get_posts( array(
                'post_type'      => sanitize_key( $value ),
                'post_status'    => 'publish',
                'posts_per_page' => 100,
                'fields'         => 'ids',
                'no_found_rows'  => true,
            ) );
            foreach ( $ids as $pid ) {
                $link = get_permalink( (int) $pid );
                if ( is_string( $link ) ) {
                    $removed += self::purge_url( $link );
                }
            }
        } elseif ( 'category' === $scope || 'post_tag' === $scope ) {
            $term = is_numeric( $value )
                ? get_term( (int) $value, $scope )
                : get_term_by( 'slug', sanitize_title( $value ), $scope );
            if ( $term instanceof \WP_Term ) {
                $tlink = get_term_link( $term );
                if ( is_string( $tlink ) ) {
                    $removed += self::purge_url( $tlink );
                }
                $ids = get_posts( array(
                    'post_type'      => 'any',
                    'post_status'    => 'publish',
                    'posts_per_page' => 80,
                    'fields'         => 'ids',
                    'tax_query'      => array( array( 'taxonomy' => $scope, 'terms' => $term->term_id ) ),
                    'no_found_rows'  => true,
                ) );
                foreach ( $ids as $pid ) {
                    $link = get_permalink( (int) $pid );
                    if ( is_string( $link ) ) {
                        $removed += self::purge_url( $link );
                    }
                }
            }
        }
        return $removed;
    }

    public static function on_save_post( int $post_id, \WP_Post $post ): void {
        if ( wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) {
            return;
        }
        if ( 'publish' !== $post->post_status ) {
            return;
        }

        if ( (bool) Options::get( 'purge_rule_pages', false ) ) {
            self::purge_pages( false );
            Logger::add( 'PURGE', "Auto-purged All Pages on save_post #{$post_id}." );
            return;
        }

        $link = get_permalink( $post_id );
        if ( is_string( $link ) ) {
            self::purge_url( $link );
        }
        if ( (bool) Options::get( 'purge_rule_front', true ) ) {
            self::purge_front_page();
        }
        if ( (bool) Options::get( 'purge_rule_home', true ) ) {
            $posts_page_id = (int) get_option( 'page_for_posts' );
            if ( $posts_page_id > 0 ) {
                $hp = get_permalink( $posts_page_id );
                if ( is_string( $hp ) ) {
                    self::purge_url( $hp );
                }
            }
        }
        if ( (bool) Options::get( 'purge_rule_author', true ) ) {
            $author_url = get_author_posts_url( (int) $post->post_author );
            if ( '' !== $author_url ) {
                self::purge_url( $author_url );
            }
        }
        if ( (bool) Options::get( 'purge_rule_pt_archive', true ) ) {
            $pt_link = get_post_type_archive_link( $post->post_type );
            if ( is_string( $pt_link ) ) {
                self::purge_url( $pt_link );
            }
        }
        if ( (bool) Options::get( 'purge_rule_term', true ) ) {
            $taxes = get_object_taxonomies( $post->post_type );
            foreach ( $taxes as $tx ) {
                $terms = get_the_terms( $post_id, $tx );
                if ( is_array( $terms ) ) {
                    foreach ( $terms as $term ) {
                        $tlink = get_term_link( $term );
                        if ( is_string( $tlink ) ) {
                            self::purge_url( $tlink );
                        }
                    }
                }
            }
        }
    }

    public static function on_deleted_post( int $post_id ): void {
        if ( (bool) Options::get( 'purge_rule_front', true ) ) {
            self::purge_front_page();
        }
    }

    public static function on_comment_change( int $comment_id, \WP_Comment $comment ): void {
        if ( 1 === (int) $comment->comment_approved ) {
            $link = get_permalink( (int) $comment->comment_post_ID );
            if ( is_string( $link ) ) {
                self::purge_url( $link );
            }
        }
    }

    public static function on_term_change( int $term_id, int $tt_id, string $taxonomy ): void {
        $link = get_term_link( $term_id, $taxonomy );
        if ( is_string( $link ) ) {
            self::purge_url( $link );
        }
    }

    public static function on_upgrade_or_switch(): void {
        update_option( 'hs_lscache_pending_purge', '1', false );
        if ( (bool) Options::get( 'purge_on_upgrade', true ) ) {
            self::purge_all( 'Auto Purge on Upgrade / Theme Switch' );
        }
    }

    private static function delete_dir_files( string $dir ): int {
        if ( ! is_dir( $dir ) ) {
            return 0;
        }
        $count = 0;
        foreach ( scandir( $dir ) ?: array() as $item ) {
            if ( '.' === $item || '..' === $item || '.htaccess' === $item || 'index.php' === $item ) {
                continue;
            }
            $path = $dir . '/' . $item;
            if ( is_file( $path ) ) {
                if ( @unlink( $path ) ) {
                    $count++;
                }
            }
        }
        return $count;
    }
}
