<?php
/**
 * LiteSpeed-Grade Native Cache & Optimization Options Registry.
 *
 * @package HackersShikkhok\Core\LiteSpeed
 */

declare(strict_types=1);

namespace HackersShikkhok\Core\LiteSpeed;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Options {

    public const OPTION_KEY = 'hs_lscache_settings';

    private static ?array $cached = null;

    /**
     * Complete default configuration mirroring LiteSpeed Cache domains.
     *
     * @return array<string,mixed>
     */
    public static function get_defaults(): array {
        return array(
            // General
            'enabled'               => 1,
            'server_mode'           => 'auto', // auto | litespeed_headers | native_disk
            'guest_mode'            => 0,
            'debug_headers'         => 1,
            'purge_notice'          => 1,
            'auto_upgrade_sync'     => 1,

            // Cache -> Cache
            'cache_enabled'         => 1,
            'cache_logged_in'       => 0,
            'cache_commenters'      => 1,
            'cache_rest'            => 0,
            'cache_login'           => 0,
            'cache_mobile'          => 1,
            'cache_mobile_agents'   => "Mobile\nAndroid\nSilk/\nKindle\nBlackBerry\nOpera Mini\nOpera Mobi\niPhone\niPad",
            'cache_qs_drop'         => "utm_source\nutm_medium\nutm_campaign\nutm_term\nutm_content\nfbclid\ngclid\nmc_cid\nmc_eid",

            // Cache -> TTL
            'ttl_public'            => 604800,
            'ttl_private'           => 1800,
            'ttl_front'             => 604800,
            'ttl_feed'              => 604800,
            'ttl_rest'              => 3600,
            'ttl_status'            => 3600,

            // Cache -> Purge
            'purge_on_upgrade'      => 1,
            'purge_stale'           => 1,
            'purge_rule_front'      => 1,
            'purge_rule_home'       => 1,
            'purge_rule_pages'      => 0,
            'purge_rule_author'     => 1,
            'purge_rule_pt_archive' => 1,
            'purge_rule_term'       => 1,
            'purge_rule_date'       => 1,
            'scheduled_purge_urls'  => '',
            'scheduled_purge_time'  => '',

            // Cache -> Excludes
            'exclude_uris'          => "/wp-admin/\n/wp-login.php\n/dashboard/\n/cyber-command/\n/checkout/\n/cart/\n/robots.txt\n/sitemap\n.xml\nwp-sitemap",
            'exclude_qs'            => "preview\nhs_preview\nnocache\ns\nhs_sitemap",
            'exclude_cats'          => '',
            'exclude_tags'          => '',
            'exclude_cookies'       => "wp-postpass_\nwordpress_logged_in_\ncomment_author_",
            'exclude_user_agents'   => '',
            'exclude_roles'         => 'administrator',

            // Cache -> ESI / Vary
            'vary_dark_mode'        => 1,
            'esi_nonce_refresh'     => 1,

            // Cache -> Object
            'object_enabled'        => 1,
            'object_admin'          => 0,
            'object_ttl'            => 600,
            'object_bypass_groups'  => "counts\nplugins",

            // Cache -> Browser
            'browser_cache_enabled' => 1,
            'browser_cache_ttl'     => 31557600,
            'gzip_compression'      => 1,
            'htaccess_managed'      => 0,
            'htaccess_disabled'     => 0,

            // Cache -> Advanced
            'instant_click'         => 1,
            'drop_qs_enabled'       => 1,

            // CDN
            'cdn_enabled'           => 0,
            'cdn_url'               => '',
            'cdn_orig_urls'         => '',
            'cdn_inc_dirs'          => "wp-content\nwp-includes",
            'cdn_inc_exts'          => ".css\n.js\n.png\n.jpg\n.jpeg\n.webp\n.gif\n.svg\n.woff\n.woff2\n.ico",
            'cdn_exclude_paths'     => '',
            'cf_enabled'            => 0,
            'cf_email'              => '',
            'cf_api_key'            => '',
            'cf_zone_id'            => '',
            'cf_auto_purge'         => 1,

            // Image Optimization
            'img_webp_upload'       => 1,
            'img_webp_serve'        => 1,
            'img_strip_exif'        => 1,
            'img_quality'           => 82,
            'img_lazy_load'         => 1,
            'img_lcp_priority'      => 1,
            'img_missing_dims'      => 1,

            // Page Optimization -> CSS / JS / HTML / Media / Tuning
            'css_minify'            => 1,
            'css_combine'           => 0,
            'css_font_display'      => 'swap',
            'css_excludes'          => "admin-bar\ndashicons",
            'js_minify'             => 1,
            'js_combine'            => 0,
            'js_defer'              => 1,
            'js_delay'              => 0,
            'js_excludes'           => "jquery-core\njquery-migrate",
            'js_delay_excludes'     => "jquery-core",
            'html_minify'           => 1,
            'remove_qs_static'      => 0,
            'disable_emojis'        => 1,
            'dns_prefetch'          => "//fonts.googleapis.com\n//fonts.gstatic.com",
            'preconnect_urls'       => "https://fonts.googleapis.com\nhttps://fonts.gstatic.com",
            'media_lazy_iframes'    => 1,
            'optm_exclude_uris'     => "/wp-admin/\n/dashboard/\n/robots.txt\n/sitemap\n.xml\nwp-sitemap",
            'optm_exclude_roles'    => 'administrator',

            // Database Optimization
            'db_revisions_max'        => 10,
            'db_revisions_days'       => 0,
            'db_auto_clean_transients'=> 1,

            // Crawler
            'crawler_enabled'       => 0,
            'crawler_interval'      => 'daily',
            'crawler_delay_ms'      => 150,
            'crawler_limit'         => 60,
            'crawler_mobile'        => 1,
            'crawler_sitemap'       => '',

            // Toolbox & Site Health Hardening
            'heartbeat_admin'       => 'default', // default | disable | interval
            'heartbeat_admin_ttl'   => 60,
            'heartbeat_editor'      => 'default',
            'heartbeat_editor_ttl'  => 60,
            'heartbeat_frontend'    => 'disable',
            'heartbeat_frontend_ttl'=> 60,
            'debug_log_enabled'     => 1,
            'visitor_error_shield'  => 1,
        );
    }

    /**
     * Retrieve all merged settings.
     *
     * @return array<string,mixed>
     */
    public static function get_all( bool $force_refresh = false ): array {
        if ( null !== self::$cached && ! $force_refresh ) {
            return self::$cached;
        }
        $defaults = self::get_defaults();
        $saved    = get_option( self::OPTION_KEY, array() );
        if ( ! is_array( $saved ) ) {
            $saved = array();
        }
        self::$cached = wp_parse_args( $saved, $defaults );
        return self::$cached;
    }

    public static function get( string $key, mixed $fallback = null ): mixed {
        $all = self::get_all();
        if ( array_key_exists( $key, $all ) ) {
            return $all[ $key ];
        }
        return $fallback;
    }

    /**
     * Save partial settings cleanly, preserving keys outside the submitted group.
     *
     * @param array<string,mixed> $updates
     */
    public static function update_many( array $updates ): bool {
        $current = self::get_all( true );
        $merged  = array_merge( $current, $updates );
        $ok      = update_option( self::OPTION_KEY, $merged, false );
        self::$cached = $merged;
        return $ok || $merged === $current;
    }

    public static function reset(): void {
        $defaults = self::get_defaults();
        update_option( self::OPTION_KEY, $defaults, false );
        self::$cached = $defaults;
    }

    public static function export_json(): string {
        return (string) wp_json_encode( self::get_all( true ), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES );
    }

    /**
     * Import settings safely from JSON string.
     */
    public static function import_json( string $json ): bool {
        $decoded = json_decode( $json, true );
        if ( ! is_array( $decoded ) ) {
            return false;
        }
        $defaults = self::get_defaults();
        $clean    = array();
        foreach ( $defaults as $k => $def_val ) {
            if ( ! array_key_exists( $k, $decoded ) ) {
                $clean[ $k ] = $def_val;
                continue;
            }
            if ( is_int( $def_val ) ) {
                $clean[ $k ] = (int) $decoded[ $k ];
            } else {
                $clean[ $k ] = sanitize_textarea_field( (string) $decoded[ $k ] );
            }
        }
        update_option( self::OPTION_KEY, $clean, false );
        self::$cached = $clean;
        return true;
    }

    /**
     * Convert newline-delimited textarea setting to trimmed array.
     *
     * @return array<int,string>
     */
    public static function get_lines( string $key ): array {
        $raw = (string) self::get( $key, '' );
        if ( '' === trim( $raw ) ) {
            return array();
        }
        $lines = preg_split( '/\r\n|\r|\n/', $raw ) ?: array();
        $out   = array();
        foreach ( $lines as $line ) {
            $t = trim( $line );
            if ( '' !== $t ) {
                $out[] = $t;
            }
        }
        return $out;
    }

    /**
     * Sanitize and save a specific admin section form submission.
     *
     * @param string              $section
     * @param array<string,mixed> $raw
     */
    public static function save_section( string $section, array $raw ): void {
        $section_map = self::get_section_field_schema();
        $schema      = $section_map[ $section ] ?? null;
        if ( ! is_array( $schema ) ) {
            return;
        }

        $updates = array();
        foreach ( $schema as $field => $meta ) {
            $type = $meta['type'] ?? 'text';
            if ( 'bool' === $type ) {
                $updates[ $field ] = ! empty( $raw[ $field ] ) ? 1 : 0;
            } elseif ( 'int' === $type ) {
                $min = (int) ( $meta['min'] ?? 0 );
                $max = (int) ( $meta['max'] ?? 99999999 );
                $val = isset( $raw[ $field ] ) ? (int) $raw[ $field ] : (int) self::get( $field, 0 );
                $updates[ $field ] = max( $min, min( $max, $val ) );
            } elseif ( 'select' === $type ) {
                $allowed = (array) ( $meta['options'] ?? array() );
                $val     = isset( $raw[ $field ] ) ? sanitize_key( wp_unslash( (string) $raw[ $field ] ) ) : (string) self::get( $field, '' );
                if ( in_array( $val, $allowed, true ) ) {
                    $updates[ $field ] = $val;
                }
            } elseif ( 'url' === $type ) {
                $val = isset( $raw[ $field ] ) ? esc_url_raw( trim( wp_unslash( (string) $raw[ $field ] ) ) ) : '';
                $updates[ $field ] = rtrim( $val, '/' );
            } elseif ( 'textarea' === $type ) {
                $updates[ $field ] = isset( $raw[ $field ] )
                    ? sanitize_textarea_field( wp_unslash( (string) $raw[ $field ] ) )
                    : '';
            } else {
                $updates[ $field ] = isset( $raw[ $field ] )
                    ? sanitize_text_field( wp_unslash( (string) $raw[ $field ] ) )
                    : '';
            }
        }

        self::update_many( $updates );
    }

    /**
     * Schema mapping per section/subtab so untouched settings are never wiped.
     *
     * @return array<string,array<string,array<string,mixed>>>
     */
    public static function get_section_field_schema(): array {
        return array(
            'general' => array(
                'enabled'           => array( 'type' => 'bool' ),
                'server_mode'       => array( 'type' => 'select', 'options' => array( 'auto', 'litespeed_headers', 'native_disk' ) ),
                'guest_mode'        => array( 'type' => 'bool' ),
                'debug_headers'     => array( 'type' => 'bool' ),
                'purge_notice'      => array( 'type' => 'bool' ),
                'auto_upgrade_sync' => array( 'type' => 'bool' ),
            ),
            'cache_main' => array(
                'cache_enabled'       => array( 'type' => 'bool' ),
                'cache_logged_in'     => array( 'type' => 'bool' ),
                'cache_commenters'    => array( 'type' => 'bool' ),
                'cache_rest'          => array( 'type' => 'bool' ),
                'cache_login'         => array( 'type' => 'bool' ),
                'cache_mobile'        => array( 'type' => 'bool' ),
                'cache_mobile_agents' => array( 'type' => 'textarea' ),
                'cache_qs_drop'       => array( 'type' => 'textarea' ),
            ),
            'cache_ttl' => array(
                'ttl_public'  => array( 'type' => 'int', 'min' => 30, 'max' => 31536000 ),
                'ttl_private' => array( 'type' => 'int', 'min' => 30, 'max' => 86400 ),
                'ttl_front'   => array( 'type' => 'int', 'min' => 30, 'max' => 31536000 ),
                'ttl_feed'    => array( 'type' => 'int', 'min' => 30, 'max' => 31536000 ),
                'ttl_rest'    => array( 'type' => 'int', 'min' => 30, 'max' => 604800 ),
                'ttl_status'  => array( 'type' => 'int', 'min' => 30, 'max' => 604800 ),
            ),
            'cache_purge' => array(
                'purge_on_upgrade'      => array( 'type' => 'bool' ),
                'purge_stale'           => array( 'type' => 'bool' ),
                'purge_rule_front'      => array( 'type' => 'bool' ),
                'purge_rule_home'       => array( 'type' => 'bool' ),
                'purge_rule_pages'      => array( 'type' => 'bool' ),
                'purge_rule_author'     => array( 'type' => 'bool' ),
                'purge_rule_pt_archive' => array( 'type' => 'bool' ),
                'purge_rule_term'       => array( 'type' => 'bool' ),
                'purge_rule_date'       => array( 'type' => 'bool' ),
                'scheduled_purge_urls'  => array( 'type' => 'textarea' ),
                'scheduled_purge_time'  => array( 'type' => 'text' ),
            ),
            'cache_excludes' => array(
                'exclude_uris'        => array( 'type' => 'textarea' ),
                'exclude_qs'          => array( 'type' => 'textarea' ),
                'exclude_cats'        => array( 'type' => 'text' ),
                'exclude_tags'        => array( 'type' => 'text' ),
                'exclude_cookies'     => array( 'type' => 'textarea' ),
                'exclude_user_agents' => array( 'type' => 'textarea' ),
                'exclude_roles'       => array( 'type' => 'text' ),
            ),
            'cache_esi' => array(
                'vary_dark_mode'    => array( 'type' => 'bool' ),
                'esi_nonce_refresh' => array( 'type' => 'bool' ),
            ),
            'cache_object' => array(
                'object_enabled'       => array( 'type' => 'bool' ),
                'object_admin'         => array( 'type' => 'bool' ),
                'object_ttl'           => array( 'type' => 'int', 'min' => 30, 'max' => 86400 ),
                'object_bypass_groups' => array( 'type' => 'textarea' ),
            ),
            'cache_browser' => array(
                'browser_cache_enabled' => array( 'type' => 'bool' ),
                'browser_cache_ttl'     => array( 'type' => 'int', 'min' => 60, 'max' => 31557600 ),
                'gzip_compression'      => array( 'type' => 'bool' ),
            ),
            'cache_advanced' => array(
                'instant_click'   => array( 'type' => 'bool' ),
                'drop_qs_enabled' => array( 'type' => 'bool' ),
            ),
            'cdn' => array(
                'cdn_enabled'       => array( 'type' => 'bool' ),
                'cdn_url'           => array( 'type' => 'url' ),
                'cdn_orig_urls'     => array( 'type' => 'textarea' ),
                'cdn_inc_dirs'      => array( 'type' => 'textarea' ),
                'cdn_inc_exts'      => array( 'type' => 'textarea' ),
                'cdn_exclude_paths' => array( 'type' => 'textarea' ),
                'cf_enabled'        => array( 'type' => 'bool' ),
                'cf_email'          => array( 'type' => 'text' ),
                'cf_api_key'        => array( 'type' => 'text' ),
                'cf_zone_id'        => array( 'type' => 'text' ),
                'cf_auto_purge'     => array( 'type' => 'bool' ),
            ),
            'img_optm' => array(
                'img_webp_upload'  => array( 'type' => 'bool' ),
                'img_webp_serve'   => array( 'type' => 'bool' ),
                'img_strip_exif'   => array( 'type' => 'bool' ),
                'img_quality'      => array( 'type' => 'int', 'min' => 50, 'max' => 98 ),
                'img_lazy_load'    => array( 'type' => 'bool' ),
                'img_lcp_priority' => array( 'type' => 'bool' ),
                'img_missing_dims' => array( 'type' => 'bool' ),
            ),
            'page_optm_css' => array(
                'css_minify'       => array( 'type' => 'bool' ),
                'css_combine'      => array( 'type' => 'bool' ),
                'css_font_display' => array( 'type' => 'select', 'options' => array( 'default', 'swap', 'optional', 'fallback', 'block' ) ),
                'css_excludes'     => array( 'type' => 'textarea' ),
            ),
            'page_optm_js' => array(
                'js_minify'         => array( 'type' => 'bool' ),
                'js_combine'        => array( 'type' => 'bool' ),
                'js_defer'          => array( 'type' => 'bool' ),
                'js_delay'          => array( 'type' => 'bool' ),
                'js_excludes'       => array( 'type' => 'textarea' ),
                'js_delay_excludes' => array( 'type' => 'textarea' ),
            ),
            'page_optm_html' => array(
                'html_minify'      => array( 'type' => 'bool' ),
                'remove_qs_static' => array( 'type' => 'bool' ),
                'disable_emojis'   => array( 'type' => 'bool' ),
                'dns_prefetch'     => array( 'type' => 'textarea' ),
                'preconnect_urls'  => array( 'type' => 'textarea' ),
            ),
            'page_optm_media' => array(
                'img_lazy_load'      => array( 'type' => 'bool' ),
                'media_lazy_iframes' => array( 'type' => 'bool' ),
                'img_lcp_priority'   => array( 'type' => 'bool' ),
            ),
            'page_optm_tuning' => array(
                'optm_exclude_uris'  => array( 'type' => 'textarea' ),
                'optm_exclude_roles' => array( 'type' => 'text' ),
            ),
            'db_settings' => array(
                'db_revisions_max'         => array( 'type' => 'int', 'min' => -1, 'max' => 100 ),
                'db_revisions_days'        => array( 'type' => 'int', 'min' => 0, 'max' => 3650 ),
                'db_auto_clean_transients' => array( 'type' => 'bool' ),
            ),
            'crawler' => array(
                'crawler_enabled'  => array( 'type' => 'bool' ),
                'crawler_interval' => array( 'type' => 'select', 'options' => array( 'hourly', 'twicedaily', 'daily' ) ),
                'crawler_delay_ms' => array( 'type' => 'int', 'min' => 0, 'max' => 5000 ),
                'crawler_limit'    => array( 'type' => 'int', 'min' => 5, 'max' => 500 ),
                'crawler_mobile'   => array( 'type' => 'bool' ),
                'crawler_sitemap'  => array( 'type' => 'url' ),
            ),
            'toolbox_heartbeat' => array(
                'heartbeat_admin'        => array( 'type' => 'select', 'options' => array( 'default', 'disable', 'interval' ) ),
                'heartbeat_admin_ttl'    => array( 'type' => 'int', 'min' => 15, 'max' => 300 ),
                'heartbeat_editor'       => array( 'type' => 'select', 'options' => array( 'default', 'disable', 'interval' ) ),
                'heartbeat_editor_ttl'   => array( 'type' => 'int', 'min' => 15, 'max' => 300 ),
                'heartbeat_frontend'     => array( 'type' => 'select', 'options' => array( 'default', 'disable', 'interval' ) ),
                'heartbeat_frontend_ttl' => array( 'type' => 'int', 'min' => 15, 'max' => 300 ),
                'debug_log_enabled'      => array( 'type' => 'bool' ),
            ),
        );
    }
}
