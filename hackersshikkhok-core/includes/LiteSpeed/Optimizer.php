<?php
/**
 * Page Optimization, CSS/JS/HTML Minify & Combine, Defer/Delay JS,
 * Heartbeat Control, Instant Click, DNS Prefetch, and Browser Cache (.htaccess) Engine.
 *
 * @package HackersShikkhok\Core\LiteSpeed
 */

declare(strict_types=1);

namespace HackersShikkhok\Core\LiteSpeed;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Optimizer {

    private static bool $delay_loader_needed = false;

    public static function register(): void {
        // Heartbeat control applies in admin, post editor, and frontend
        add_filter( 'heartbeat_settings', array( self::class, 'filter_heartbeat_settings' ), 99 );
        add_action( 'init', array( self::class, 'maybe_disable_heartbeat' ), 99 );
        add_action( 'admin_init', array( self::class, 'maybe_sync_outdated_htaccess' ), 20 );

        if ( ! (bool) Options::get( 'enabled', true ) || is_admin() ) {
            return;
        }

        if ( (bool) Options::get( 'disable_emojis', true ) ) {
            add_action( 'init', array( self::class, 'disable_wp_emojis' ), 20 );
        }

        add_action( 'wp_head', array( self::class, 'render_resource_hints' ), 2 );

        if ( ! self::is_optimization_excluded() ) {
            add_filter( 'style_loader_tag', array( self::class, 'filter_style_tag' ), 99, 4 );
            add_filter( 'script_loader_tag', array( self::class, 'filter_script_tag' ), 99, 3 );
            add_filter( 'style_loader_src', array( self::class, 'maybe_strip_query_ver' ), 99 );
            add_filter( 'script_loader_src', array( self::class, 'maybe_strip_query_ver' ), 99 );
            add_action( 'wp_print_styles', array( self::class, 'maybe_combine_styles' ), 99 );
            add_action( 'wp_footer', array( self::class, 'render_footer_runtime' ), 999 );
        }
    }

    public static function is_optimization_excluded(): bool {
        if ( isset( $_GET['hs_preview'] ) || isset( $_GET['hs_sitemap'] ) ) {
            return true;
        }
        $uri      = isset( $_SERVER['REQUEST_URI'] ) ? (string) $_SERVER['REQUEST_URI'] : '/';
        $uri_path = trim( (string) wp_parse_url( $uri, PHP_URL_PATH ), '/' );
        if (
            'robots.txt' === $uri_path
            || str_ends_with( strtolower( $uri_path ), '.xml' )
            || str_contains( strtolower( $uri_path ), 'sitemap' )
            || preg_match( '/^[a-f0-9]{32}\.txt$/i', $uri_path )
        ) {
            return true;
        }
        foreach ( Options::get_lines( 'optm_exclude_uris' ) as $pat ) {
            if ( '' !== $pat && str_contains( $uri, $pat ) ) {
                return true;
            }
        }
        if ( is_user_logged_in() ) {
            $roles = array_filter( array_map( 'trim', explode( ',', (string) Options::get( 'optm_exclude_roles', 'administrator' ) ) ) );
            $u     = wp_get_current_user();
            if ( $u && ! empty( array_intersect( $roles, (array) $u->roles ) ) ) {
                return true;
            }
        }
        return false;
    }

    public static function disable_wp_emojis(): void {
        remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
        remove_action( 'admin_print_scripts', 'print_emoji_detection_script' );
        remove_action( 'wp_print_styles', 'print_emoji_styles' );
        remove_action( 'admin_print_styles', 'print_emoji_styles' );
        remove_filter( 'the_content_feed', 'wp_staticize_emoji' );
        remove_filter( 'comment_text_rss', 'wp_staticize_emoji' );
        remove_filter( 'wp_mail', 'wp_staticize_emoji_for_email' );
    }

    public static function render_resource_hints(): void {
        foreach ( Options::get_lines( 'preconnect_urls' ) as $url ) {
            echo '<link rel="preconnect" href="' . esc_url( $url ) . '" crossorigin />' . "\n";
        }
        foreach ( Options::get_lines( 'dns_prefetch' ) as $host ) {
            echo '<link rel="dns-prefetch" href="' . esc_attr( $host ) . '" />' . "\n";
        }
    }

    public static function maybe_strip_query_ver( string $src ): string {
        if ( (bool) Options::get( 'remove_qs_static', false ) && str_contains( $src, '?ver=' ) ) {
            $src = remove_query_arg( 'ver', $src );
        }
        return $src;
    }

    private static function url_to_local_path( string $src ): ?string {
        $clean = strtok( $src, '?' );
        if ( ! is_string( $clean ) || '' === $clean ) {
            return null;
        }
        $home_url    = rtrim( home_url(), '/' );
        $content_url = rtrim( content_url(), '/' );

        if ( str_starts_with( $clean, $content_url ) && defined( 'WP_CONTENT_DIR' ) ) {
            $rel  = substr( $clean, strlen( $content_url ) );
            $path = rtrim( WP_CONTENT_DIR, '/\\' ) . $rel;
            return file_exists( $path ) ? $path : null;
        }
        if ( str_starts_with( $clean, $home_url ) ) {
            $rel  = substr( $clean, strlen( $home_url ) );
            $path = rtrim( ABSPATH, '/\\' ) . $rel;
            return file_exists( $path ) ? $path : null;
        }
        return null;
    }

    private static function cache_url_for_asset( string $filename ): string {
        return content_url( 'cache/hs-lscache/assets/' . ltrim( $filename, '/' ) );
    }

    public static function minify_css( string $css ): string {
        $css = preg_replace( '#/\*[^*]*\*+(?:[^/*][^*]*\*+)*/#', '', $css ) ?? $css;
        $css = preg_replace( '/\s+/', ' ', $css ) ?? $css;
        $css = str_replace( array( ': ', ' :', ' {', '{ ', '; ', ' ;', ', ', ' }' ), array( ':', ':', '{', '{', ';', ';', ',', '}' ), $css );
        $css = str_replace( ';}', '}', $css );
        $fd  = (string) Options::get( 'css_font_display', 'swap' );
        if ( 'default' !== $fd && '' !== $fd && stripos( $css, '@font-face' ) !== false && stripos( $css, 'font-display' ) === false ) {
            $css = str_ireplace( '@font-face{', '@font-face{font-display:' . $fd . ';', $css );
        }
        return trim( $css );
    }

    public static function minify_js( string $js ): string {
        // Strip /* block comments */ and standalone // line comments safely without breaking URLs (https://)
        $js = preg_replace( '#/\*[\s\S]*?\*/#', '', $js ) ?? $js;
        $js = preg_replace( '/^\s*\/\/.*$/m', '', $js ) ?? $js;
        $js = preg_replace( '/\n{2,}/', "\n", $js ) ?? $js;
        return trim( $js );
    }

    public static function filter_style_tag( string $tag, string $handle, string $href, string $media ): string {
        if ( 'hs-google-fonts' === $handle || str_contains( $href, 'fonts.googleapis.com' ) ) {
            if ( str_contains( $tag, 'onload=' ) ) {
                return $tag;
            }
            $async_tag = preg_replace( '/\bmedia=([\'"])[^\'"]*\1/i', 'media="print" onload="this.onload=null;this.media=\'all\'"', $tag );
            if ( ! is_string( $async_tag ) || $async_tag === $tag ) {
                $async_tag = str_replace( '<link ', '<link media="print" onload="this.onload=null;this.media=\'all\'" ', $tag );
            }
            $noscript_tag = preg_replace( '/\bid=([\'"])[^\'"]*\1\s*/i', '', $tag ) ?? $tag;
            return $async_tag . '<noscript>' . $noscript_tag . "</noscript>\n";
        }
        if ( ! (bool) Options::get( 'css_minify', false ) ) {
            return $tag;
        }
        $excludes = Options::get_lines( 'css_excludes' );
        foreach ( $excludes as $ex ) {
            if ( $handle === $ex || str_contains( $href, $ex ) ) {
                return $tag;
            }
        }
        $local = self::url_to_local_path( $href );
        if ( null === $local || ! CacheEngine::ensure_dirs() ) {
            return $tag;
        }

        $salt    = (string) get_option( 'hs_lscache_asset_salt', '1' );
        $hash    = md5( $local . '|' . (string) @filemtime( $local ) . '|' . $salt );
        $outname = $handle . '-' . substr( $hash, 0, 12 ) . '.min.css';
        $outpath = CacheEngine::get_assets_dir() . '/' . $outname;

        if ( ! file_exists( $outpath ) ) {
            $raw = @file_get_contents( $local );
            if ( is_string( $raw ) ) {
                // Rebase relative url(...) paths against original CSS directory
                $orig_dir_url = dirname( strtok( $href, '?' ) ?: $href );
                $min          = self::minify_css( $raw );
                $min          = preg_replace_callback(
                    '/url\((["\']?)(?!data:|https?:|\/\/|\/)([^)"\']+)\1\)/i',
                    static fn( array $m ): string => 'url(' . $m[1] . $orig_dir_url . '/' . $m[2] . $m[1] . ')',
                    $min
                ) ?? $min;
                @file_put_contents( $outpath, $min );
            }
        }

        if ( file_exists( $outpath ) ) {
            $new_href = self::cache_url_for_asset( $outname );
            return str_replace( $href, esc_url( $new_href ), $tag );
        }
        return $tag;
    }

    public static function maybe_combine_styles(): void {
        if ( ! (bool) Options::get( 'css_combine', false ) || ! CacheEngine::ensure_dirs() ) {
            return;
        }
        global $wp_styles;
        if ( ! ( $wp_styles instanceof \WP_Styles ) || empty( $wp_styles->queue ) ) {
            return;
        }
        $excludes   = Options::get_lines( 'css_excludes' );
        $to_combine = array();
        $sig_parts  = array();

        foreach ( $wp_styles->queue as $handle ) {
            if ( in_array( $handle, $excludes, true ) ) {
                continue;
            }
            $obj = $wp_styles->registered[ $handle ] ?? null;
            if ( ! $obj || empty( $obj->src ) || ( ! empty( $obj->args ) && 'all' !== $obj->args ) ) {
                continue;
            }
            $local = self::url_to_local_path( (string) $obj->src );
            if ( null !== $local ) {
                $to_combine[ $handle ] = array( 'path' => $local, 'src' => (string) $obj->src );
                $sig_parts[]           = $handle . ':' . (string) @filemtime( $local );
            }
        }

        if ( count( $to_combine ) < 2 ) {
            return;
        }

        $salt     = (string) get_option( 'hs_lscache_asset_salt', '1' );
        $outname  = 'bundle-' . substr( md5( implode( '|', $sig_parts ) . '|' . $salt ), 0, 14 ) . '.min.css';
        $outpath  = CacheEngine::get_assets_dir() . '/' . $outname;

        if ( ! file_exists( $outpath ) ) {
            $buf = '';
            foreach ( $to_combine as $h => $info ) {
                $raw = @file_get_contents( $info['path'] );
                if ( is_string( $raw ) ) {
                    $orig_dir_url = dirname( strtok( $info['src'], '?' ) ?: $info['src'] );
                    $min          = self::minify_css( $raw );
                    $min          = preg_replace_callback(
                        '/url\((["\']?)(?!data:|https?:|\/\/|\/)([^)"\']+)\1\)/i',
                        static fn( array $m ): string => 'url(' . $m[1] . $orig_dir_url . '/' . $m[2] . $m[1] . ')',
                        $min
                    ) ?? $min;
                    $buf .= "/* {$h} */\n" . $min . "\n";
                }
            }
            if ( '' !== $buf ) {
                @file_put_contents( $outpath, $buf );
            }
        }

        if ( file_exists( $outpath ) ) {
            $before_chunks = array();
            $after_chunks  = array();
            foreach ( array_keys( $to_combine ) as $h ) {
                $b = $wp_styles->get_data( $h, 'before' );
                if ( is_array( $b ) && ! empty( $b ) ) {
                    $before_chunks = array_merge( $before_chunks, array_filter( array_map( 'strval', $b ) ) );
                } elseif ( is_string( $b ) && '' !== $b ) {
                    $before_chunks[] = $b;
                }
                $a = $wp_styles->get_data( $h, 'after' );
                if ( is_array( $a ) && ! empty( $a ) ) {
                    $after_chunks = array_merge( $after_chunks, array_filter( array_map( 'strval', $a ) ) );
                } elseif ( is_string( $a ) && '' !== $a ) {
                    $after_chunks[] = $a;
                }
                wp_dequeue_style( $h );
            }
            wp_enqueue_style( 'hs-lscache-combined', self::cache_url_for_asset( $outname ), array(), null );
            if ( ! empty( $before_chunks ) ) {
                $wp_styles->add_data( 'hs-lscache-combined', 'before', $before_chunks );
            }
            if ( ! empty( $after_chunks ) ) {
                wp_add_inline_style( 'hs-lscache-combined', implode( "\n", $after_chunks ) );
            }
        }
    }

    public static function filter_script_tag( string $tag, string $handle, string $src ): string {
        $excludes       = Options::get_lines( 'js_excludes' );
        $delay_excludes = Options::get_lines( 'js_delay_excludes' );

        $is_excluded = false;
        foreach ( $excludes as $ex ) {
            if ( $handle === $ex || str_contains( $src, $ex ) ) {
                $is_excluded = true;
                break;
            }
        }

        if ( ! $is_excluded && (bool) Options::get( 'js_minify', false ) ) {
            $local = self::url_to_local_path( $src );
            if ( null !== $local && CacheEngine::ensure_dirs() ) {
                $salt    = (string) get_option( 'hs_lscache_asset_salt', '1' );
                $hash    = md5( $local . '|' . (string) @filemtime( $local ) . '|' . $salt );
                $outname = $handle . '-' . substr( $hash, 0, 12 ) . '.min.js';
                $outpath = CacheEngine::get_assets_dir() . '/' . $outname;
                if ( ! file_exists( $outpath ) ) {
                    $raw = @file_get_contents( $local );
                    if ( is_string( $raw ) ) {
                        @file_put_contents( $outpath, self::minify_js( $raw ) );
                    }
                }
                if ( file_exists( $outpath ) ) {
                    $tag = str_replace( $src, esc_url( self::cache_url_for_asset( $outname ) ), $tag );
                }
            }
        }

        if ( (bool) Options::get( 'js_delay', false ) ) {
            $skip_delay = false;
            foreach ( $delay_excludes as $dex ) {
                if ( $handle === $dex || str_contains( $src, $dex ) ) {
                    $skip_delay = true;
                    break;
                }
            }
            if ( ! $skip_delay && str_contains( $tag, ' src=' ) ) {
                self::$delay_loader_needed = true;
                $tag = preg_replace( '/\ssrc=(["\'])([^"\']+)\1/', ' type="hs-delayed-js" data-hs-src="$2"', $tag ) ?? $tag;
                return $tag;
            }
        }

        if ( ! $is_excluded && (bool) Options::get( 'js_defer', true ) && ! str_contains( $tag, ' defer' ) && ! str_contains( $tag, ' async' ) ) {
            $tag = str_replace( '<script ', '<script defer ', $tag );
        }

        return $tag;
    }

    public static function optimize_html( string $html ): string {
        if ( ! (bool) Options::get( 'html_minify', false ) || self::is_optimization_excluded() ) {
            return $html;
        }
        $placeholders = array();
        $html = preg_replace_callback(
            '/<(pre|code|textarea|script|style)\b[^>]*>[\s\S]*?<\/\1>/i',
            static function ( array $m ) use ( &$placeholders ): string {
                $key = '%%HS_BLK_' . count( $placeholders ) . '%%';
                $placeholders[ $key ] = $m[0];
                return $key;
            },
            $html
        ) ?? $html;

        $html = preg_replace( '/<!--(?!\[if|\s*#)(?:(?!-->)[\s\S])*-->/', '', $html ) ?? $html;
        $html = preg_replace( '/>\s{2,}</', '> <', $html ) ?? $html;
        $html = preg_replace( '/\s{2,}/', ' ', $html ) ?? $html;

        if ( ! empty( $placeholders ) ) {
            $html = strtr( $html, $placeholders );
        }
        return $html;
    }

    public static function render_footer_runtime(): void {
        if ( self::$delay_loader_needed ) {
            echo '<script>(function(){var d=false;function load(){if(d)return;d=true;document.querySelectorAll("script[type=\'hs-delayed-js\']").forEach(function(s){var n=document.createElement("script");n.src=s.getAttribute("data-hs-src");n.defer=true;document.body.appendChild(n);s.remove();});}["scroll","mousemove","touchstart","keydown","click"].forEach(function(e){window.addEventListener(e,load,{once:true,passive:true});});setTimeout(load,4500);})();</script>' . "\n";
        }
        if ( (bool) Options::get( 'instant_click', true ) ) {
            echo '<script>(function(){var p=new Set();function pre(a){if(!a||!a.href||p.has(a.href))return;try{var u=new URL(a.href,location.href);if(u.origin!==location.origin||u.pathname.indexOf("/wp-admin")===0||u.hash&&u.pathname===location.pathname)return;p.add(a.href);var l=document.createElement("link");l.rel="prefetch";l.href=a.href;document.head.appendChild(l);}catch(e){}}document.addEventListener("mouseover",function(e){var a=e.target&&e.target.closest?e.target.closest("a"):null;if(a)pre(a);},{passive:true});document.addEventListener("touchstart",function(e){var a=e.target&&e.target.closest?e.target.closest("a"):null;if(a)pre(a);},{passive:true});})();</script>' . "\n";
        }
    }

    /**
     * WordPress Heartbeat API Filter.
     *
     * @param array<string,mixed> $settings
     * @return array<string,mixed>
     */
    public static function filter_heartbeat_settings( array $settings ): array {
        if ( is_admin() ) {
            $screen_edit = isset( $_SERVER['REQUEST_URI'] ) && ( str_contains( (string) $_SERVER['REQUEST_URI'], 'post.php' ) || str_contains( (string) $_SERVER['REQUEST_URI'], 'post-new.php' ) );
            if ( $screen_edit && 'interval' === Options::get( 'heartbeat_editor', 'default' ) ) {
                $settings['interval'] = max( 15, (int) Options::get( 'heartbeat_editor_ttl', 60 ) );
            } elseif ( ! $screen_edit && 'interval' === Options::get( 'heartbeat_admin', 'default' ) ) {
                $settings['interval'] = max( 15, (int) Options::get( 'heartbeat_admin_ttl', 60 ) );
            }
        } elseif ( 'interval' === Options::get( 'heartbeat_frontend', 'disable' ) ) {
            $settings['interval'] = max( 15, (int) Options::get( 'heartbeat_frontend_ttl', 60 ) );
        }
        return $settings;
    }

    public static function maybe_disable_heartbeat(): void {
        if ( is_admin() ) {
            $uri         = isset( $_SERVER['REQUEST_URI'] ) ? (string) $_SERVER['REQUEST_URI'] : '';
            $screen_edit = str_contains( $uri, 'post.php' ) || str_contains( $uri, 'post-new.php' );
            if ( $screen_edit && 'disable' === Options::get( 'heartbeat_editor', 'default' ) ) {
                wp_deregister_script( 'heartbeat' );
            } elseif ( ! $screen_edit && 'disable' === Options::get( 'heartbeat_admin', 'default' ) ) {
                wp_deregister_script( 'heartbeat' );
            }
        } elseif ( 'disable' === Options::get( 'heartbeat_frontend', 'disable' ) ) {
            wp_deregister_script( 'heartbeat' );
        }
    }

    public static function get_recommended_htaccess_rules(): string {
        $ttl  = max( 60, (int) Options::get( 'browser_cache_ttl', 31557600 ) );
        $gzip = (bool) Options::get( 'gzip_compression', true );

        $lines   = array();
        $lines[] = '# BEGIN HS_LSCACHE';
        $lines[] = '# HS_LSCACHE_V3';
        $lines[] = '<IfModule LiteSpeed>';
        $lines[] = '    CacheLookup on';
        $lines[] = '    RewriteEngine On';
        $lines[] = '    RewriteCond %{HTTP_COOKIE} (wordpress_logged_in_|wordpress_sec_|hs_logged_in|wp-postpass_|hs_design_preview=draft) [NC]';
        $lines[] = '    RewriteRule .* - [E=Cache-Control:no-cache]';
        $lines[] = '</IfModule>';
        if ( (bool) Options::get( 'browser_cache_enabled', true ) ) {
            $lines[] = '<IfModule mod_expires.c>';
            $lines[] = '    ExpiresActive On';
            $lines[] = '    ExpiresByType text/css "access plus ' . $ttl . ' seconds"';
            $lines[] = '    ExpiresByType application/javascript "access plus ' . $ttl . ' seconds"';
            $lines[] = '    ExpiresByType text/javascript "access plus ' . $ttl . ' seconds"';
            $lines[] = '    ExpiresByType image/webp "access plus ' . $ttl . ' seconds"';
            $lines[] = '    ExpiresByType image/avif "access plus ' . $ttl . ' seconds"';
            $lines[] = '    ExpiresByType image/jpeg "access plus ' . $ttl . ' seconds"';
            $lines[] = '    ExpiresByType image/png "access plus ' . $ttl . ' seconds"';
            $lines[] = '    ExpiresByType image/svg+xml "access plus ' . $ttl . ' seconds"';
            $lines[] = '    ExpiresByType font/woff2 "access plus ' . $ttl . ' seconds"';
            $lines[] = '    ExpiresByType application/font-woff2 "access plus ' . $ttl . ' seconds"';
            $lines[] = '</IfModule>';
            $lines[] = '<IfModule mod_headers.c>';
            $lines[] = '    <FilesMatch "\.(css|js|webp|avif|jpg|jpeg|png|gif|svg|woff|woff2|ttf|otf|ico)$">';
            $lines[] = '        Header set Cache-Control "public, max-age=' . $ttl . ', immutable"';
            $lines[] = '    </FilesMatch>';
            $lines[] = '</IfModule>';
        }
        if ( $gzip ) {
            $lines[] = '<IfModule mod_deflate.c>';
            $lines[] = '    AddOutputFilterByType DEFLATE text/html text/plain text/xml text/css application/javascript text/javascript application/json image/svg+xml font/woff2 application/font-woff2';
            $lines[] = '</IfModule>';
        }
        $lines[] = '<FilesMatch "^(wp-config\.php|wp-config\.php\.hs-bak.*|debug\.log|\.htaccess)">';
        $lines[] = '    <IfModule mod_authz_core.c>';
        $lines[] = '        Require all denied';
        $lines[] = '    </IfModule>';
        $lines[] = '    <IfModule !mod_authz_core.c>';
        $lines[] = '        Order allow,deny';
        $lines[] = '        Deny from all';
        $lines[] = '    </IfModule>';
        $lines[] = '</FilesMatch>';
        $lines[] = '# END HS_LSCACHE';
        return implode( "\n", $lines );
    }

    public static function maybe_sync_outdated_htaccess(): void {
        if ( (bool) Options::get( 'htaccess_disabled', 0 ) || ! (bool) Options::get( 'browser_cache_enabled', 1 ) ) {
            return;
        }
        $p = self::get_htaccess_path();
        if ( ! file_exists( $p ) || ! is_writable( $p ) ) {
            return;
        }
        $current = @file_get_contents( $p );
        if ( is_string( $current ) && ! str_contains( $current, '# HS_LSCACHE_V3' ) ) {
            self::write_htaccess_rules();
        }
    }

    public static function get_htaccess_path(): string {
        return rtrim( ABSPATH, '/\\' ) . '/.htaccess';
    }

    public static function has_htaccess_rules(): bool {
        $p = self::get_htaccess_path();
        if ( ! file_exists( $p ) ) {
            return false;
        }
        $c = @file_get_contents( $p );
        return is_string( $c ) && str_contains( $c, '# BEGIN HS_LSCACHE' );
    }

    public static function write_htaccess_rules(): bool {
        $p = self::get_htaccess_path();
        if ( file_exists( $p ) && ! is_writable( $p ) ) {
            return false;
        }
        if ( ! file_exists( $p ) && ! is_writable( dirname( $p ) ) ) {
            return false;
        }
        $current = file_exists( $p ) ? (string) @file_get_contents( $p ) : '';
        if ( '' !== $current ) {
            @file_put_contents( $p . '.hs-bak', $current );
        }
        $cleaned = preg_replace( '/# BEGIN HS_LSCACHE[\s\S]*?# END HS_LSCACHE\s*/', '', $current ) ?? $current;
        $new     = self::get_recommended_htaccess_rules() . "\n\n" . ltrim( $cleaned );
        $ok      = false !== @file_put_contents( $p, $new );
        if ( $ok ) {
            Options::update_many( array(
                'htaccess_managed'  => 1,
                'htaccess_disabled' => 0,
            ) );
            Logger::add( 'CACHE', 'Browser Cache & GZIP .htaccess rules applied cleanly.' );
        }
        return $ok;
    }

    public static function remove_htaccess_rules(): bool {
        $p = self::get_htaccess_path();
        if ( ! file_exists( $p ) || ! is_writable( $p ) ) {
            return false;
        }
        $current = (string) @file_get_contents( $p );
        $cleaned = preg_replace( '/# BEGIN HS_LSCACHE[\s\S]*?# END HS_LSCACHE\s*/', '', $current ) ?? $current;
        $ok      = false !== @file_put_contents( $p, ltrim( $cleaned ) );
        if ( $ok ) {
            Options::update_many( array(
                'htaccess_managed'  => 0,
                'htaccess_disabled' => 1,
            ) );
            Logger::add( 'CACHE', 'Removed # BEGIN HS_LSCACHE rules from .htaccess.' );
        }
        return $ok;
    }
}
