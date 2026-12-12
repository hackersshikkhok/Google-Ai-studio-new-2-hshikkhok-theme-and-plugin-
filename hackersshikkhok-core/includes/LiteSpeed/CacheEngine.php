<?php
/**
 * Enterprise Multi-Layer Cache Storage & Server Header Engine.
 * Supports LiteSpeed/OpenLiteSpeed X-LiteSpeed-Cache-Control headers AND Native PHP Disk Cache.
 *
 * @package HackersShikkhok\Core\LiteSpeed
 */

declare(strict_types=1);

namespace HackersShikkhok\Core\LiteSpeed;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class CacheEngine {

    private static bool $buffering_started = false;
    private static string $current_cache_key = '';
    private static int $current_ttl = 604800;

    public static function register(): void {
        // Auto-purge stale disk + LiteSpeed server caches whenever theme/core versions change or after an upgrade.
        add_action( 'init', array( self::class, 'maybe_purge_on_version_change' ), 0 );

        if ( ! (bool) Options::get( 'enabled', true ) ) {
            return;
        }

        // Serve cached output early on frontend GET requests before heavy queries run.
        add_action( 'init', array( self::class, 'maybe_serve_cached_page' ), 1 );

        // Capture & cache misses on template_redirect.
        add_action( 'template_redirect', array( self::class, 'maybe_start_buffer' ), 0 );
    }

    /**
     * Automatically purge disk cache, theme transients, and send X-LiteSpeed-Purge: *
     * before headers are sent whenever the theme or core plugin version changes or an upgrade occurred.
     */
    public static function maybe_purge_on_version_change(): void {
        $theme_ver   = defined( 'HS_THEME_VERSION' ) ? (string) HS_THEME_VERSION : '0';
        $core_ver    = defined( 'HS_CORE_VERSION' ) ? (string) HS_CORE_VERSION : '0';
        $theme_mtime = ( defined( 'HS_THEME_DIR' ) && file_exists( HS_THEME_DIR . '/functions.php' ) )
            ? (string) ( @filemtime( HS_THEME_DIR . '/functions.php' ) ?: 0 )
            : '0';
        $core_mtime  = ( defined( 'HS_CORE_PATH' ) && file_exists( HS_CORE_PATH . 'hackersshikkhok-core.php' ) )
            ? (string) ( @filemtime( HS_CORE_PATH . 'hackersshikkhok-core.php' ) ?: 0 )
            : '0';
        $current_sig = $theme_ver . '|' . $core_ver . '|' . $theme_mtime . '|' . $core_mtime;

        $known_sig = (string) get_option( 'hs_lscache_known_versions', '' );
        $pending   = (string) get_option( 'hs_lscache_pending_purge', '' );

        if ( $known_sig === $current_sig && '' === $pending ) {
            return;
        }

        delete_option( 'hs_lscache_pending_purge' );
        update_option( 'hs_lscache_known_versions', $current_sig, true );

        if ( class_exists( __NAMESPACE__ . '\\PurgeEngine' ) ) {
            PurgeEngine::purge_all( 'Auto Purge on Version Change (' . $current_sig . ')' );
        } elseif ( function_exists( 'hs_purge_all_caches' ) ) {
            hs_purge_all_caches();
        }

        if ( class_exists( __NAMESPACE__ . '\\Optimizer' ) ) {
            Optimizer::maybe_sync_outdated_htaccess();
        }

        add_action( 'init', static function (): void {
            if ( function_exists( 'flush_rewrite_rules' ) ) {
                flush_rewrite_rules( false );
            }
        }, 99 );

        if ( ! headers_sent() && self::is_litespeed_server() ) {
            header( 'X-LiteSpeed-Purge: *' );
        }
    }

    public static function get_cache_root(): string {
        $base = defined( 'WP_CONTENT_DIR' ) ? WP_CONTENT_DIR : ABSPATH . 'wp-content';
        return rtrim( $base, '/\\' ) . '/cache/hs-lscache';
    }

    public static function get_pages_dir(): string {
        return self::get_cache_root() . '/pages';
    }

    public static function get_assets_dir(): string {
        return self::get_cache_root() . '/assets';
    }

    public static function ensure_dirs(): bool {
        $root   = self::get_cache_root();
        $pages  = self::get_pages_dir();
        $assets = self::get_assets_dir();

        foreach ( array( $root, $pages, $assets ) as $dir ) {
            if ( ! is_dir( $dir ) ) {
                wp_mkdir_p( $dir );
            }
            if ( ! is_dir( $dir ) || ! wp_is_writable( $dir ) ) {
                return false;
            }
        }

        $index_file = $root . '/index.php';
        if ( ! file_exists( $index_file ) ) {
            @file_put_contents( $index_file, "<?php\n// Silence is golden.\n" );
        }
        $pages_hta = $pages . '/.htaccess';
        if ( ! file_exists( $pages_hta ) ) {
            @file_put_contents( $pages_hta, "Order Deny,Allow\nDeny from all\n" );
        }

        return true;
    }

    public static function is_litespeed_server(): bool {
        $sw = isset( $_SERVER['SERVER_SOFTWARE'] ) ? strtolower( (string) $_SERVER['SERVER_SOFTWARE'] ) : '';
        return defined( 'LITESPEED_ON' ) || str_contains( $sw, 'litespeed' ) || ! empty( $_SERVER['X-LSCACHE'] );
    }

    public static function is_mobile_request(): bool {
        if ( ! (bool) Options::get( 'cache_mobile', true ) ) {
            return false;
        }
        $ua = isset( $_SERVER['HTTP_USER_AGENT'] ) ? (string) $_SERVER['HTTP_USER_AGENT'] : '';
        if ( '' === $ua ) {
            return false;
        }
        $agents = Options::get_lines( 'cache_mobile_agents' );
        foreach ( $agents as $pattern ) {
            if ( '' !== $pattern && stripos( $ua, $pattern ) !== false ) {
                return true;
            }
        }
        return function_exists( 'wp_is_mobile' ) && wp_is_mobile();
    }

    public static function get_request_uri_clean(): string {
        $raw_uri = isset( $_SERVER['REQUEST_URI'] ) ? (string) $_SERVER['REQUEST_URI'] : '/';
        $parts   = wp_parse_url( $raw_uri );
        $path    = isset( $parts['path'] ) ? (string) $parts['path'] : '/';
        $query   = isset( $parts['query'] ) ? (string) $parts['query'] : '';

        if ( '' !== $query && (bool) Options::get( 'drop_qs_enabled', true ) ) {
            parse_str( $query, $qparams );
            $drop_keys = array_flip( Options::get_lines( 'cache_qs_drop' ) );
            foreach ( array_keys( $qparams ) as $qk ) {
                if ( isset( $drop_keys[ (string) $qk ] ) ) {
                    unset( $qparams[ $qk ] );
                }
            }
            $query = http_build_query( $qparams );
        }

        return '' !== $query ? $path . '?' . $query : $path;
    }

    public static function compute_cache_key(): string {
        $scheme  = is_ssl() ? 'https' : 'http';
        $host    = isset( $_SERVER['HTTP_HOST'] ) ? strtolower( (string) $_SERVER['HTTP_HOST'] ) : 'localhost';
        $uri     = self::get_request_uri_clean();
        $device  = self::is_mobile_request() ? 'mob' : 'desk';
        $theme_v = 'std';

        if ( (bool) Options::get( 'vary_dark_mode', true ) && isset( $_COOKIE['hs_theme'] ) ) {
            $theme_cookie = sanitize_key( (string) wp_unslash( $_COOKIE['hs_theme'] ) );
            if ( in_array( $theme_cookie, array( 'light', 'dark' ), true ) ) {
                $theme_v = $theme_cookie;
            }
        }

        $user_part = 'pub';
        if ( is_user_logged_in() && (bool) Options::get( 'cache_logged_in', false ) ) {
            $user_part = 'u_' . get_current_user_id();
        }

        return md5( "{$scheme}|{$host}|{$uri}|{$device}|{$theme_v}|{$user_part}" );
    }

    /**
     * Check whether current request is cache-eligible.
     */
    public static function is_request_cacheable( string &$reason = '' ): bool {
        if ( ! (bool) Options::get( 'enabled', true ) || ! (bool) Options::get( 'cache_enabled', true ) ) {
            $reason = 'disabled';
            return false;
        }
        if ( defined( 'DONOTCACHEPAGE' ) && DONOTCACHEPAGE ) {
            $reason = 'donotcachepage';
            return false;
        }
        if ( is_admin() || wp_doing_ajax() || wp_doing_cron() || ( defined( 'XMLRPC_REQUEST' ) && XMLRPC_REQUEST ) ) {
            $reason = 'system-context';
            return false;
        }
        $method = isset( $_SERVER['REQUEST_METHOD'] ) ? strtoupper( (string) $_SERVER['REQUEST_METHOD'] ) : 'GET';
        if ( 'GET' !== $method && 'HEAD' !== $method ) {
            $reason = 'method-' . $method;
            return false;
        }
        if ( is_user_logged_in() ) {
            if ( ! (bool) Options::get( 'cache_logged_in', false ) ) {
                $reason = 'logged-in';
                return false;
            }
            $excluded_roles = array_filter( array_map( 'trim', explode( ',', (string) Options::get( 'exclude_roles', 'administrator' ) ) ) );
            $user = wp_get_current_user();
            if ( $user && ! empty( array_intersect( $excluded_roles, (array) $user->roles ) ) ) {
                $reason = 'excluded-role';
                return false;
            }
        }

        // Design Studio draft preview must never be cached
        if ( isset( $_GET['hs_preview'] ) || ( isset( $_COOKIE['hs_design_preview'] ) && 'draft' === $_COOKIE['hs_design_preview'] ) ) {
            $reason = 'design-preview';
            return false;
        }

        $raw_uri  = isset( $_SERVER['REQUEST_URI'] ) ? (string) $_SERVER['REQUEST_URI'] : '/';
        $uri_path = trim( (string) wp_parse_url( $raw_uri, PHP_URL_PATH ), '/' );
        if (
            isset( $_GET['hs_sitemap'] )
            || 'robots.txt' === $uri_path
            || str_ends_with( strtolower( $uri_path ), '.xml' )
            || str_contains( strtolower( $uri_path ), 'sitemap' )
            || preg_match( '/^[a-f0-9]{32}\.txt$/i', $uri_path )
        ) {
            $reason = 'system-xml-or-txt';
            return false;
        }
        if ( str_contains( $raw_uri, '/wp-json/' ) && ! (bool) Options::get( 'cache_rest', false ) ) {
            $reason = 'rest-disabled';
            return false;
        }
        if ( str_contains( $raw_uri, 'wp-login.php' ) && ! (bool) Options::get( 'cache_login', false ) ) {
            $reason = 'login-page';
            return false;
        }

        // Exclude URI patterns
        foreach ( Options::get_lines( 'exclude_uris' ) as $pattern ) {
            $regex = '#^' . str_replace( '\*', '.*', preg_quote( $pattern, '#' ) ) . '#i';
            if ( str_contains( $raw_uri, $pattern ) || preg_match( $regex, $raw_uri ) ) {
                $reason = 'excluded-uri';
                return false;
            }
        }

        // Exclude query strings
        if ( ! empty( $_GET ) ) {
            foreach ( Options::get_lines( 'exclude_qs' ) as $qs_key ) {
                if ( isset( $_GET[ $qs_key ] ) ) {
                    $reason = 'excluded-qs:' . $qs_key;
                    return false;
                }
            }
        }

        if ( isset( $_GET['_auth'] ) || isset( $_GET['loggedout'] ) ) {
            $reason = 'auth-transition';
            return false;
        }

        // Fast cookie check before user state so logged-in sessions never receive guest HTML
        if ( ! empty( $_COOKIE ) ) {
            $cache_logged_in = (bool) Options::get( 'cache_logged_in', false );
            foreach ( array_keys( $_COOKIE ) as $ck ) {
                $ck_str = (string) $ck;
                if ( ! $cache_logged_in && ( str_starts_with( $ck_str, 'wordpress_logged_in_' ) || str_starts_with( $ck_str, 'wordpress_sec_' ) || 'hs_logged_in' === $ck_str ) ) {
                    $reason = 'logged-in-cookie';
                    return false;
                }
            }
            foreach ( Options::get_lines( 'exclude_cookies' ) as $cookie_prefix ) {
                if ( 'wordpress_logged_in_' === $cookie_prefix && $cache_logged_in ) {
                    continue;
                }
                if ( str_starts_with( $cookie_prefix, 'comment_author_' ) && (bool) Options::get( 'cache_commenters', true ) ) {
                    continue;
                }
                foreach ( array_keys( $_COOKIE ) as $ck ) {
                    if ( str_starts_with( (string) $ck, $cookie_prefix ) ) {
                        $reason = 'excluded-cookie';
                        return false;
                    }
                }
            }
        }

        // Exclude User Agents
        $ua = isset( $_SERVER['HTTP_USER_AGENT'] ) ? (string) $_SERVER['HTTP_USER_AGENT'] : '';
        if ( '' !== $ua ) {
            foreach ( Options::get_lines( 'exclude_user_agents' ) as $ua_pat ) {
                if ( stripos( $ua, $ua_pat ) !== false ) {
                    $reason = 'excluded-ua';
                    return false;
                }
            }
        }

        return true;
    }

    public static function maybe_serve_cached_page(): void {
        $server_mode = (string) Options::get( 'server_mode', 'auto' );
        if ( 'litespeed_headers' === $server_mode ) {
            return;
        }

        $reason = '';
        if ( ! self::is_request_cacheable( $reason ) ) {
            if ( ! headers_sent() && str_contains( $reason, 'logged-in' ) ) {
                nocache_headers();
                header( 'Cache-Control: no-store, no-cache, must-revalidate, max-age=0, private' );
                header( 'Vary: Cookie' );
                if ( self::is_litespeed_server() ) {
                    header( 'X-LiteSpeed-Cache-Control: no-cache' );
                }
            }
            return;
        }

        $key       = self::compute_cache_key();
        $pages_dir = self::get_pages_dir();
        $html_file = $pages_dir . '/' . $key . '.html';
        $meta_file = $pages_dir . '/' . $key . '.meta.json';

        if ( ! file_exists( $html_file ) || ! file_exists( $meta_file ) ) {
            return;
        }

        $meta_raw = @file_get_contents( $meta_file );
        $meta     = is_string( $meta_raw ) ? json_decode( $meta_raw, true ) : null;
        if ( ! is_array( $meta ) ) {
            return;
        }

        $expires_at = (int) ( $meta['expires_at'] ?? 0 );
        $now        = time();
        $serve_stale = (bool) Options::get( 'purge_stale', true );

        if ( $expires_at > 0 && $now > $expires_at ) {
            if ( ! $serve_stale || $now > ( $expires_at + 300 ) ) {
                @unlink( $html_file );
                @unlink( $meta_file );
                return;
            }
        }

        if ( ! headers_sent() ) {
            $ctype = (string) ( $meta['content_type'] ?? 'text/html; charset=UTF-8' );
            header( 'Content-Type: ' . $ctype );
            if ( (bool) Options::get( 'debug_headers', true ) ) {
                header( 'X-HS-Cache: HIT' );
                header( 'X-HS-Cache-Key: ' . $key );
                header( 'X-HS-Cache-Age: ' . max( 0, $now - (int) ( $meta['created_at'] ?? $now ) ) );
            }
            // HTML documents must revalidate via origin so login/session changes take effect immediately
            header( 'Cache-Control: private, no-cache, must-revalidate, max-age=0' );
            header( 'Vary: Cookie, Accept-Encoding' );
        }

        readfile( $html_file );
        exit;
    }

    public static function maybe_start_buffer(): void {
        if ( self::$buffering_started ) {
            return;
        }

        $reason = '';
        if ( ! self::is_request_cacheable( $reason ) ) {
            if ( ! headers_sent() ) {
                if ( (bool) Options::get( 'debug_headers', true ) ) {
                    header( 'X-HS-Cache: BYPASS (' . $reason . ')' );
                }
                if ( str_contains( $reason, 'logged-in' ) || 'auth-transition' === $reason || 'excluded-role' === $reason ) {
                    nocache_headers();
                    header( 'Cache-Control: no-store, no-cache, must-revalidate, max-age=0, private' );
                    header( 'Vary: Cookie' );
                }
                if ( self::is_litespeed_server() ) {
                    header( 'X-LiteSpeed-Cache-Control: no-cache' );
                }
            }
            return;
        }

        // Check excluded category / tag queries
        $ex_cats = array_filter( array_map( 'intval', explode( ',', (string) Options::get( 'exclude_cats', '' ) ) ) );
        if ( ! empty( $ex_cats ) && is_category( $ex_cats ) ) {
            if ( (bool) Options::get( 'debug_headers', true ) && ! headers_sent() ) {
                header( 'X-HS-Cache: BYPASS (excluded-cat)' );
            }
            return;
        }
        $ex_tags = array_filter( array_map( 'intval', explode( ',', (string) Options::get( 'exclude_tags', '' ) ) ) );
        if ( ! empty( $ex_tags ) && is_tag( $ex_tags ) ) {
            if ( (bool) Options::get( 'debug_headers', true ) && ! headers_sent() ) {
                header( 'X-HS-Cache: BYPASS (excluded-tag)' );
            }
            return;
        }

        // Determine contextual TTL
        $ttl = (int) Options::get( 'ttl_public', 604800 );
        if ( is_front_page() || is_home() ) {
            $ttl = (int) Options::get( 'ttl_front', 604800 );
        } elseif ( is_feed() ) {
            $ttl = (int) Options::get( 'ttl_feed', 604800 );
        } elseif ( is_404() ) {
            $ttl = (int) Options::get( 'ttl_status', 3600 );
        } elseif ( is_user_logged_in() ) {
            $ttl = (int) Options::get( 'ttl_private', 1800 );
        }

        self::$current_ttl       = max( 30, $ttl );
        self::$current_cache_key = self::compute_cache_key();

        if ( ! headers_sent() ) {
            if ( (bool) Options::get( 'debug_headers', true ) ) {
                header( 'X-HS-Cache: MISS' );
            }
            if ( self::is_litespeed_server() || 'litespeed_headers' === Options::get( 'server_mode', 'auto' ) ) {
                $scope = is_user_logged_in() ? 'private' : 'public';
                header( "X-LiteSpeed-Cache-Control: {$scope},max-age=" . self::$current_ttl );
                if ( is_singular() ) {
                    header( 'X-LiteSpeed-Tag: post_' . get_queried_object_id() );
                }
            }
        }

        self::$buffering_started = true;
        ob_start( array( self::class, 'process_output_buffer' ) );
    }

    public static function process_output_buffer( string $html ): string {
        if ( strlen( $html ) < 256 ) {
            return $html;
        }

        // Apply Page Optimization, CDN Rewrite, and Media Lazy/WebP only on full HTML docs
        if ( stripos( $html, '<html' ) !== false && stripos( $html, '</html>' ) !== false ) {
            if ( class_exists( __NAMESPACE__ . '\\MediaOptimizer' ) ) {
                $html = MediaOptimizer::filter_html( $html );
            }
            if ( class_exists( __NAMESPACE__ . '\\CdnEngine' ) ) {
                $html = CdnEngine::rewrite_html( $html );
            }
            if ( class_exists( __NAMESPACE__ . '\\Optimizer' ) ) {
                $html = Optimizer::optimize_html( $html );
            }
        }

        $server_mode = (string) Options::get( 'server_mode', 'auto' );
        if ( 'litespeed_headers' !== $server_mode && '' !== self::$current_cache_key && ! is_404() ) {
            $http_code = function_exists( 'http_response_code' ) ? (int) http_response_code() : 200;
            if ( $http_code >= 200 && $http_code < 400 && self::ensure_dirs() ) {
                $pages_dir = self::get_pages_dir();
                $key       = self::$current_cache_key;
                $uri       = self::get_request_uri_clean();
                $meta      = array(
                    'uri'          => $uri,
                    'created_at'   => time(),
                    'expires_at'   => time() + self::$current_ttl,
                    'mobile'       => self::is_mobile_request() ? 1 : 0,
                    'content_type' => 'text/html; charset=UTF-8',
                );
                $tmp_html = $pages_dir . '/' . $key . '.html.tmp.' . getmypid();
                $tmp_meta = $pages_dir . '/' . $key . '.meta.tmp.' . getmypid();
                if ( false !== @file_put_contents( $tmp_html, $html ) ) {
                    @rename( $tmp_html, $pages_dir . '/' . $key . '.html' );
                }
                if ( false !== @file_put_contents( $tmp_meta, wp_json_encode( $meta ) ) ) {
                    @rename( $tmp_meta, $pages_dir . '/' . $key . '.meta.json' );
                }
            }
        }

        return $html;
    }

    /**
     * Collect live telemetry for Dashboard & Toolbox.
     *
     * @return array<string,mixed>
     */
    public static function get_stats(): array {
        $pages_dir  = self::get_pages_dir();
        $assets_dir = self::get_assets_dir();

        $page_count  = 0;
        $page_bytes  = 0;
        $asset_count = 0;
        $asset_bytes = 0;

        if ( is_dir( $pages_dir ) ) {
            foreach ( glob( $pages_dir . '/*.html' ) ?: array() as $f ) {
                if ( is_file( $f ) ) {
                    $page_count++;
                    $page_bytes += (int) filesize( $f );
                }
            }
        }
        if ( is_dir( $assets_dir ) ) {
            foreach ( glob( $assets_dir . '/*' ) ?: array() as $f ) {
                if ( is_file( $f ) ) {
                    $asset_count++;
                    $asset_bytes += (int) filesize( $f );
                }
            }
        }

        global $wpdb;
        $transients = 0;
        if ( $wpdb ) {
            $transients = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->options} WHERE option_name LIKE '\_transient\_%' AND option_name NOT LIKE '\_transient\_timeout\_%'" );
        }

        $opcache_enabled = function_exists( 'opcache_get_status' );
        $opcache_hits    = 0.0;
        if ( $opcache_enabled ) {
            $st = @opcache_get_status( false );
            if ( is_array( $st ) && isset( $st['opcache_statistics']['opcache_hit_rate'] ) ) {
                $opcache_hits = round( (float) $st['opcache_statistics']['opcache_hit_rate'], 2 );
            } else {
                $opcache_enabled = false;
            }
        }

        return array(
            'page_files'       => $page_count,
            'page_size_kb'     => round( $page_bytes / 1024, 1 ),
            'asset_files'      => $asset_count,
            'asset_size_kb'    => round( $asset_bytes / 1024, 1 ),
            'total_size_kb'    => round( ( $page_bytes + $asset_bytes ) / 1024, 1 ),
            'transients_count' => $transients,
            'opcache_enabled'  => $opcache_enabled,
            'opcache_hit_rate' => $opcache_hits,
            'litespeed_server' => self::is_litespeed_server(),
            'cache_writable'   => self::ensure_dirs(),
            'ext_object_cache' => (bool) wp_using_ext_object_cache(),
        );
    }
}
