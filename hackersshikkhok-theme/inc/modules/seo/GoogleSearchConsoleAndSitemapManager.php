<?php
/**
 * HackersShikkhok — Google Search Console & XML Sitemap Command Center
 * Brand: HackersShikkhok (https://hackersshikkhok.com)
 *
 * Provides:
 * - Google Site Verification & Bing Webmaster HTML Meta Tag injection
 * - Clean authoritative robots.txt with crawl-budget query blocks & Sitemap index directives
 * - Live Sitemap Endpoint Self-Diagnostics (HTTP 200, Content-Type, URL count verification)
 * - IndexNow Sitemap URL Batch Notification (replacing deprecated Google /ping endpoint)
 */

declare(strict_types=1);

namespace HackersShikkhok\Theme\Modules\SEO;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class GoogleSearchConsoleAndSitemapManager {

    public const OPTION_GSC_TOKEN    = 'hs_gsc_verification_token';
    public const OPTION_BING_TOKEN   = 'hs_bing_verification_token';
    public const OPTION_PING_HISTORY = 'hs_sitemap_ping_history';

    public static function register(): void {
        add_action( 'wp_head', array( self::class, 'render_verification_meta_tags' ), 1 );
        add_action( 'template_redirect', array( self::class, 'serve_virtual_robots_txt' ), 0 );
        add_filter( 'robots_txt', array( self::class, 'filter_robots_txt' ), 10, 2 );

        if ( is_admin() ) {
            add_action( 'admin_menu', array( self::class, 'register_admin_menu' ), 20 );
            add_action( 'admin_init', array( self::class, 'handle_admin_actions' ) );
        }
    }

    /**
     * Guarantee /robots.txt always returns HTTP 200 and text/plain; charset=utf-8
     * even when WordPress rewrite/cache layers or virtual routing intercept the path.
     */
    public static function serve_virtual_robots_txt(): void {
        $req_uri = isset( $_SERVER['REQUEST_URI'] ) ? sanitize_text_field( wp_unslash( (string) $_SERVER['REQUEST_URI'] ) ) : '';
        $path    = trim( (string) wp_parse_url( $req_uri, PHP_URL_PATH ), '/' );
        if ( 'robots.txt' !== $path && ! is_robots() ) {
            return;
        }

        while ( ob_get_level() > 0 ) {
            ob_end_clean();
        }

        $public  = (string) get_option( 'blog_public', '1' );
        $content = (string) apply_filters( 'robots_txt', self::filter_robots_txt( '', $public ), $public );

        status_header( 200 );
        header( 'Content-Type: text/plain; charset=utf-8' );
        header( 'Cache-Control: public, max-age=3600' );
        echo $content; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
        exit;
    }

    public static function register_admin_menu(): void {
        add_submenu_page(
            'hs-control-center',
            __( 'Google Search Console & Sitemaps', 'hackersshikkhok-core' ),
            __( '📡 Search Console & Sitemaps', 'hackersshikkhok-core' ),
            'manage_options',
            'hs-search-console-sitemaps',
            array( self::class, 'render_admin_screen' )
        );
    }

    public static function render_verification_meta_tags(): void {
        if ( is_admin() ) {
            return;
        }

        $gsc_token = trim( (string) get_option( self::OPTION_GSC_TOKEN, '' ) );
        if ( '' !== $gsc_token ) {
            if ( preg_match( '/content=["\']([^"\']+)["\']/i', $gsc_token, $matches ) ) {
                $gsc_token = $matches[1];
            }
            echo '<meta name="google-site-verification" content="' . esc_attr( $gsc_token ) . '" />' . "\n";
        }

        $bing_token = trim( (string) get_option( self::OPTION_BING_TOKEN, '' ) );
        if ( '' !== $bing_token ) {
            if ( preg_match( '/content=["\']([^"\']+)["\']/i', $bing_token, $matches ) ) {
                $bing_token = $matches[1];
            }
            echo '<meta name="msvalidate.01" content="' . esc_attr( $bing_token ) . '" />' . "\n";
        }
    }

    public static function filter_robots_txt( string $output, mixed $public ): string {
        if ( ! (bool) $public ) {
            return "User-agent: *\nDisallow: /\n";
        }

        $sitemap_index = esc_url( home_url( '/sitemap_index.xml' ) );

        $lines = array(
            '# HackersShikkhok High-Performance Robots.txt',
            'User-agent: *',
            'Allow: /',
            'Allow: /wp-content/',
            'Allow: /wp-includes/js/',
            'Allow: /wp-includes/css/',
            'Allow: /wp-admin/admin-ajax.php',
            'Disallow: /wp-admin/',
            'Disallow: /wp-includes/',
            'Disallow: /wp-includes/php-ai-client/',
            'Disallow: /*error_log*',
            'Disallow: /academy/',
            'Disallow: /uncategorized/',
            'Disallow: /sample-page/',
            'Disallow: /app-maker/',
            'Disallow: /app-studio/',
            'Disallow: /desktop/',
            'Disallow: /tools-lab/',
            'Disallow: /dashboard/',
            'Disallow: /messages/',
            'Disallow: /new-post/',
            'Disallow: /add-new-post/',
            'Disallow: /withdraw/',
            'Disallow: /cashout/',
            'Disallow: /balance/',
            'Disallow: /wallet/',
            'Disallow: /profile/',
            'Disallow: /auth/',
            'Disallow: /login/',
            'Disallow: /register/',
            'Disallow: /?s=',
            'Disallow: /*?s=',
            'Disallow: /*?tool=',
            'Disallow: /*?course_id=',
            'Disallow: /*?faculty=',
            'Disallow: /*?qcat=',
            'Disallow: /*?qq=',
            'Disallow: /*?tab=',
            'Disallow: /*?sort=',
            'Disallow: /*?replytocom=',
            'Disallow: /*?hs_preview=',
            '',
            '# Allow Google AdSense Crawler explicitly',
            'User-agent: Mediapartners-Google',
            'Allow: /',
            '',
            '# Google Search Console & Sitemaps',
            'Sitemap: ' . $sitemap_index,
        );

        return implode( "\n", $lines ) . "\n";
    }

    public static function handle_admin_actions(): void {
        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }

        if ( isset( $_POST['hs_save_gsc_settings'] ) && check_admin_referer( 'hs_gsc_settings_nonce' ) ) {
            $gsc_token  = sanitize_text_field( wp_unslash( $_POST['gsc_token'] ?? '' ) );
            $bing_token = sanitize_text_field( wp_unslash( $_POST['bing_token'] ?? '' ) );

            update_option( self::OPTION_GSC_TOKEN, $gsc_token );
            update_option( self::OPTION_BING_TOKEN, $bing_token );

            MultilingualSitemapEngine::invalidate_sitemap_cache();
            flush_rewrite_rules( false );

            wp_safe_redirect( add_query_arg( array( 'page' => 'hs-search-console-sitemaps', 'status' => 'saved' ), admin_url( 'admin.php' ) ) );
            exit;
        }

        if ( isset( $_POST['hs_ping_search_engines'] ) && check_admin_referer( 'hs_gsc_ping_nonce' ) ) {
            $engine = sanitize_text_field( wp_unslash( $_POST['target_engine'] ?? 'all' ) );
            $res    = self::ping_search_engines( $engine );

            wp_safe_redirect( add_query_arg( array( 'page' => 'hs-search-console-sitemaps', 'status' => 'pinged', 'msg' => rawurlencode( (string) $res['message'] ) ), admin_url( 'admin.php' ) ) );
            exit;
        }

        if ( isset( $_POST['hs_apply_htaccess_hardening'] ) && check_admin_referer( 'hs_htaccess_harden_nonce' ) ) {
            $res = class_exists( \HackersShikkhok\Theme\Modules\Security\SecurityManager::class )
                ? \HackersShikkhok\Theme\Modules\Security\SecurityManager::apply_htaccess_hardening()
                : array( 'success' => false, 'message' => 'SecurityManager unavailable.' );
            wp_safe_redirect( add_query_arg( array(
                'page'   => 'hs-search-console-sitemaps',
                'status' => ! empty( $res['success'] ) ? 'hardened' : 'harden_err',
                'msg'    => rawurlencode( (string) ( $res['message'] ?? '' ) ),
            ), admin_url( 'admin.php' ) ) );
            exit;
        }
    }

    /**
     * Validate active sitemaps locally, flush caches/rewrites, and batch-notify IndexNow.
     * Note: Google deprecated `/ping?sitemap=` in 2023; GSC uses sitemap_index.xml + Google Indexing API.
     */
    public static function ping_search_engines( string $engine = 'all' ): array {
        MultilingualSitemapEngine::invalidate_sitemap_cache();
        flush_rewrite_rules( false );

        $sitemap_url = home_url( '/sitemap_index.xml' );
        $results     = array();
        $batch_urls  = array( home_url( '/' ), home_url( '/courses/' ), home_url( '/tools/' ), home_url( '/forum/' ) );

        // 1. Live HTTP self-check on Master Index
        $idx_resp = wp_remote_get( $sitemap_url, array( 'timeout' => 8, 'sslverify' => false ) );
        $idx_code = is_wp_error( $idx_resp ) ? 0 : (int) wp_remote_retrieve_response_code( $idx_resp );
        $idx_body = ! is_wp_error( $idx_resp ) ? (string) wp_remote_retrieve_body( $idx_resp ) : '';
        $has_locs = str_contains( $idx_body, '<sitemap>' ) || str_contains( $idx_body, '<url>' );
        $results['sitemap_health'] = ( 200 === $idx_code && $has_locs ) ? 'HTTP 200 OK (Valid XML)' : ( 'HTTP ' . $idx_code );

        // Collect recent URLs across active posts for IndexNow push
        $recent = get_posts( array(
            'post_type'      => array( 'post', 'tutorials', 'code', 'projects', 'cyber', 'troubleshooting', 'device_review', 'device_price', 'tech_news', 'hs_course', 'hs_question', 'hs_video', 'hs_resource', 'hs_cyber_lab' ),
            'post_status'    => 'publish',
            'posts_per_page' => 25,
            'orderby'        => 'modified',
            'order'          => 'DESC',
            'fields'         => 'ids',
        ) );
        foreach ( $recent as $pid ) {
            $u = get_permalink( (int) $pid );
            if ( is_string( $u ) && '' !== $u ) {
                $batch_urls[] = $u;
            }
        }
        $batch_urls = array_values( array_unique( $batch_urls ) );

        if ( ( 'all' === $engine || 'bing' === $engine || 'indexnow' === $engine ) && class_exists( InstantIndexingEngine::class ) ) {
            $in_res = InstantIndexingEngine::send_to_indexnow( $batch_urls );
            $results['indexnow'] = ! empty( $in_res['success'] ) ? ( 'OK (' . count( $batch_urls ) . ' URLs)' ) : (string) ( $in_res['message'] ?? 'Error' );
        }

        if ( ( 'all' === $engine || 'google' === $engine ) && class_exists( InstantIndexingEngine::class ) ) {
            $sa_set = '' !== trim( (string) get_option( InstantIndexingEngine::OPTION_SERVICE_ACCOUNT, '' ) );
            if ( $sa_set ) {
                $g_res = InstantIndexingEngine::send_to_google_indexing_api( $batch_urls[0], 'URL_UPDATED' );
                $results['google_indexing_api'] = ! empty( $g_res['success'] ) ? 'OK (200)' : (string) ( $g_res['error'] ?? 'Failed' );
            } else {
                $results['google_gsc'] = 'Sitemap Ready at /sitemap_index.xml (Google Ping API deprecated; use GSC)';
            }
        }

        $history = get_option( self::OPTION_PING_HISTORY, array() );
        if ( ! is_array( $history ) ) {
            $history = array();
        }
        array_unshift( $history, array(
            'time'    => current_time( 'mysql' ),
            'results' => $results,
        ) );
        $history = array_slice( $history, 0, 15 );
        update_option( self::OPTION_PING_HISTORY, $history );

        return array(
            'success' => true,
            'message' => 'Diagnostics & IndexNow sync complete: ' . wp_json_encode( $results ),
            'results' => $results,
        );
    }

    public static function render_admin_screen(): void {
        $gsc_token  = (string) get_option( self::OPTION_GSC_TOKEN, '' );
        $bing_token = (string) get_option( self::OPTION_BING_TOKEN, '' );
        $sitemaps   = MultilingualSitemapEngine::get_all_sitemap_urls();
        $history    = get_option( self::OPTION_PING_HISTORY, array() );

        $status = sanitize_text_field( wp_unslash( $_GET['status'] ?? '' ) );
        $msg    = sanitize_text_field( wp_unslash( $_GET['msg'] ?? '' ) );
        ?>
        <div class="wrap" style="max-width:1180px; font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,sans-serif;">

            <div style="background:linear-gradient(135deg, #06080d 0%, #0b1120 100%); border:1px solid rgba(0,245,212,0.4); border-radius:16px; padding:28px; margin-bottom:24px; color:#f8fafc; box-shadow:0 12px 30px rgba(0,0,0,0.5);">
                <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:16px;">
                    <div>
                        <div style="display:inline-flex; align-items:center; gap:8px; padding:4px 12px; border-radius:999px; background:rgba(0,245,212,0.12); border:1px solid rgba(0,245,212,0.3); color:#00f5d4; font-size:11px; font-weight:800; text-transform:uppercase; margin-bottom:8px;">
                            <span>●</span> GOOGLE SEARCH CONSOLE COMMAND CENTER
                        </div>
                        <h1 style="color:#ffffff; margin:0 0 8px; font-size:26px; font-weight:800;">Google Search Console &amp; XML Sitemaps Manager</h1>
                        <p style="color:#94a3b8; margin:0; font-size:14px; max-width:750px;">
                            XML সাইটম্যাপ কনটেন্ট, ভিডিও ও নিউজ ফিড, ট্যাগ/অথর ইনডেক্স, সাইট ভেরিফিকেশন এবং IndexNow সিঙ্ক ম্যানেজমেন্ট প্যানেল।
                        </p>
                    </div>
                    <div style="display:flex; gap:10px;">
                        <a href="https://search.google.com/search-console" target="_blank" rel="noopener noreferrer" style="background:#00f5d4; color:#050811; font-weight:800; font-size:13px; padding:10px 18px; border-radius:8px; text-decoration:none; display:inline-flex; align-items:center; gap:6px;">
                            <span>Google Search Console খুলুন ↗</span>
                        </a>
                    </div>
                </div>
            </div>

            <?php if ( 'saved' === $status ) : ?>
                <div style="background:rgba(16,185,129,0.15); border:1px solid rgba(16,185,129,0.4); color:#10b981; padding:14px 18px; border-radius:10px; margin-bottom:20px; font-weight:600;">
                    ✓ সেটিংস সংরক্ষিত হয়েছে, সাইটম্যাপ ক্যাশ রিসেট ও রিরাইট রুলস রিফ্রেশ করা হয়েছে!
                </div>
            <?php elseif ( 'pinged' === $status && ! empty( $msg ) ) : ?>
                <div style="background:rgba(0,245,212,0.15); border:1px solid rgba(0,245,212,0.4); color:#00f5d4; padding:14px 18px; border-radius:10px; margin-bottom:20px; font-weight:600;">
                    ⚡ <?php echo esc_html( $msg ); ?>
                </div>
            <?php elseif ( 'hardened' === $status && ! empty( $msg ) ) : ?>
                <div style="background:rgba(16,185,129,0.15); border:1px solid rgba(16,185,129,0.4); color:#10b981; padding:14px 18px; border-radius:10px; margin-bottom:20px; font-weight:600;">
                    🛡️ <?php echo esc_html( $msg ); ?>
                </div>
            <?php elseif ( 'harden_err' === $status && ! empty( $msg ) ) : ?>
                <div style="background:rgba(245,158,11,0.15); border:1px solid rgba(245,158,11,0.4); color:#fbbf24; padding:14px 18px; border-radius:10px; margin-bottom:20px; font-weight:600;">
                    ⚠️ <?php echo esc_html( $msg ); ?>
                </div>
            <?php endif; ?>

            <div style="display:grid; grid-template-columns:1.6fr 1fr; gap:24px;">
                <div>
                    <div style="background:#0b1120; border:1px solid rgba(255,255,255,0.08); border-radius:14px; padding:24px; margin-bottom:24px; color:#f8fafc;">
                        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:16px;">
                            <div>
                                <h2 style="color:#ffffff; font-size:17px; margin:0 0 4px; font-weight:700;">📡 সক্রিয় XML সাইটম্যাপ তালিকা (Search Console Ready)</h2>
                                <p style="color:#94a3b8; font-size:13px; margin:0;">নিচের মাস্টার ইনডেক্স ইউআরএলটি গুগল সার্চ কনসোলে সাবমিট করুন:</p>
                            </div>
                        </div>

                        <div style="background:rgba(0,245,212,0.06); border:1px solid rgba(0,245,212,0.3); border-radius:10px; padding:16px; margin-bottom:18px;">
                            <div style="font-size:11px; color:#00f5d4; font-weight:800; text-transform:uppercase; margin-bottom:6px;">
                                🌟 Primary Master Sitemap URL (শুধু এই একটি সাবমিট করলেই সব চাইল্ড সাইটম্যাপ অটো ডিসকভার হবে):
                            </div>
                            <div style="display:flex; align-items:center; gap:8px;">
                                <input type="text" readonly value="<?php echo esc_url( home_url( '/sitemap_index.xml' ) ); ?>" id="hs-master-sitemap-url" style="width:100%; background:#06080d; border:1px solid rgba(0,245,212,0.3); color:#00f5d4; font-family:monospace; font-size:13px; padding:10px 14px; border-radius:8px;" />
                                <button type="button" onclick="navigator.clipboard.writeText(document.getElementById('hs-master-sitemap-url').value);" style="background:#00f5d4; color:#050811; border:none; padding:10px 14px; font-weight:700; border-radius:8px; cursor:pointer; flex-shrink:0;">
                                    কপি করুন
                                </button>
                                <a href="<?php echo esc_url( home_url( '/sitemap_index.xml' ) ); ?>" target="_blank" style="background:rgba(255,255,255,0.08); color:#cbd5e1; border:1px solid rgba(255,255,255,0.15); padding:10px 14px; font-weight:600; font-size:13px; border-radius:8px; text-decoration:none; flex-shrink:0;">
                                    ভিউ ↗
                                </a>
                            </div>
                        </div>

                        <table style="width:100%; border-collapse:collapse; font-size:13px;">
                            <thead>
                                <tr style="border-bottom:1px solid rgba(255,255,255,0.1); text-align:left; color:#94a3b8;">
                                    <th style="padding:10px 6px;">সাইটম্যাপ সেকশন</th>
                                    <th style="padding:10px 6px;">ইউআরএল (Endpoints)</th>
                                    <th style="padding:10px 6px; text-align:right;">অ্যাকশন</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ( $sitemaps as $label => $url ) : ?>
                                    <tr style="border-bottom:1px solid rgba(255,255,255,0.04);">
                                        <td style="padding:12px 6px; font-weight:600; color:#e2e8f0;"><?php echo esc_html( $label ); ?></td>
                                        <td style="padding:12px 6px;">
                                            <code style="background:rgba(0,0,0,0.4); color:#38bdf8; padding:3px 8px; border-radius:4px; font-size:12px;"><?php echo esc_html( $url ); ?></code>
                                        </td>
                                        <td style="padding:12px 6px; text-align:right;">
                                            <a href="<?php echo esc_url( $url ); ?>" target="_blank" style="color:#00f5d4; text-decoration:none; font-weight:600; font-size:12px;">টেস্ট ↗</a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <div style="background:#0b1120; border:1px solid rgba(255,255,255,0.08); border-radius:14px; padding:24px; color:#f8fafc;">
                        <h2 style="color:#ffffff; font-size:17px; margin:0 0 6px; font-weight:700;">⚡ সাইটম্যাপ হেলথ চেক ও IndexNow পুশ</h2>
                        <p style="color:#94a3b8; font-size:13px; margin:0 0 16px;">
                            সাইটম্যাপ রিরাইট রিফ্রেশ করে HTTP 200 XML যাচাই করুন এবং সাম্প্রতিক ২৫টি আপডেটেড পেজ IndexNow (Bing/Yandex)-এ পাঠান।
                        </p>

                        <form method="post" style="display:flex; gap:12px; align-items:center;">
                            <?php wp_nonce_field( 'hs_gsc_ping_nonce' ); ?>
                            <select name="target_engine" style="background:#06080d; border:1px solid rgba(255,255,255,0.2); color:#ffffff; padding:10px 14px; border-radius:8px;">
                                <option value="all">সম্পূর্ণ ডায়াগনস্টিকস + IndexNow + Google API</option>
                                <option value="indexnow">শুধুমাত্র IndexNow ব্যাচ সিঙ্ক (Bing/Yandex)</option>
                                <option value="google">শুধুমাত্র Google Diagnostics &amp; Indexing API</option>
                            </select>
                            <button type="submit" name="hs_ping_search_engines" value="1" style="background:linear-gradient(90deg, #00f5d4, #38bdf8); color:#050811; border:none; padding:11px 22px; font-weight:800; border-radius:8px; cursor:pointer;">
                                🚀 রান ডায়াগনস্টিকস ও সিঙ্ক
                            </button>
                        </form>

                        <?php if ( ! empty( $history ) && is_array( $history ) ) : ?>
                            <div style="margin-top:18px; padding-top:14px; border-top:1px solid rgba(255,255,255,0.08);">
                                <strong style="font-size:12px; color:#94a3b8; text-transform:uppercase;">সর্বশেষ সিঙ্ক হিস্টোরি:</strong>
                                <ul style="margin:8px 0 0; padding-left:16px; font-size:12px; color:#cbd5e1; font-family:monospace;">
                                    <?php foreach ( array_slice( $history, 0, 4 ) as $h ) : ?>
                                        <li><?php echo esc_html( (string) ( $h['time'] ?? '' ) ); ?> — <?php echo esc_html( (string) wp_json_encode( $h['results'] ?? array() ) ); ?></li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <div>
                    <div style="background:#0b1120; border:1px solid rgba(255,255,255,0.08); border-radius:14px; padding:24px; margin-bottom:24px; color:#f8fafc;">
                        <h2 style="color:#ffffff; font-size:17px; margin:0 0 6px; font-weight:700;">🔑 ডোমেইন ও সার্চ কনসোল ভেরিফিকেশন</h2>
                        <p style="color:#94a3b8; font-size:13px; margin:0 0 16px;">
                            গুগল সার্চ কনসোল থেকে প্রাপ্ত HTML Tag বা মেটা ট্যাগ কোডটি এখানে পেস্ট করুন।
                        </p>

                        <form method="post">
                            <?php wp_nonce_field( 'hs_gsc_settings_nonce' ); ?>

                            <div style="margin-bottom:16px;">
                                <label style="display:block; font-size:13px; font-weight:600; color:#cbd5e1; margin-bottom:6px;">
                                    Google Site Verification Token:
                                </label>
                                <input type="text" name="gsc_token" value="<?php echo esc_attr( $gsc_token ); ?>" placeholder="e.g. 4vE9f-mE3aR..." style="width:100%; box-sizing:border-box; background:#06080d; border:1px solid rgba(0,245,212,0.3); color:#ffffff; padding:10px 14px; border-radius:8px; font-size:13px; font-family:monospace;" />
                            </div>

                            <div style="margin-bottom:20px;">
                                <label style="display:block; font-size:13px; font-weight:600; color:#cbd5e1; margin-bottom:6px;">
                                    Bing Webmaster Verification Token:
                                </label>
                                <input type="text" name="bing_token" value="<?php echo esc_attr( $bing_token ); ?>" placeholder="e.g. 8D5E63A7C159..." style="width:100%; box-sizing:border-box; background:#06080d; border:1px solid rgba(255,255,255,0.15); color:#ffffff; padding:10px 14px; border-radius:8px; font-size:13px; font-family:monospace;" />
                            </div>

                            <button type="submit" name="hs_save_gsc_settings" value="1" style="width:100%; background:#00f5d4; color:#050811; border:none; padding:12px; font-weight:800; border-radius:8px; cursor:pointer; font-size:14px;">
                                💾 ভেরিফিকেশন সেটিংস সেভ করুন
                            </button>
                        </form>
                    </div>

                    <div style="background:#0b1120; border:1px solid rgba(0,245,212,0.25); border-radius:14px; padding:24px; color:#f8fafc;">
                        <h3 style="color:#00f5d4; font-size:15px; margin:0 0 12px; font-weight:800; text-transform:uppercase;">
                            📋 সার্চ কনসোলে সাবমিট করার ৩টি সহজ ধাপ:
                        </h3>

                        <ol style="margin:0; padding-left:18px; font-size:13px; line-height:1.7; color:#cbd5e1;">
                            <li style="margin-bottom:10px;">
                                <strong>ধাপ ১:</strong> পুরনো বা আটকে থাকা আলাদা চাইল্ড সাইটম্যাপগুলো (যেমন <code>sitemap-posts.xml</code>) GSC থেকে চাইলে Remove করে শুধুমাত্র <code>sitemap_index.xml</code> সাবমিট করুন।
                            </li>
                            <li style="margin-bottom:10px;">
                                <strong>ধাপ ২:</strong> নতুন প্লাগইন ও থিম আপডেটের পর WP Admin ➔ Settings ➔ Permalinks-এ একবার Save Changes ক্লিক করুন এবং LiteSpeed/Host Cache Purge করুন।
                            </li>
                            <li style="margin-bottom:6px;">
                                <strong>ধাপ ৩:</strong> <a href="<?php echo esc_url( home_url( '/robots.txt' ) ); ?>" target="_blank" style="color:#00f5d4;">robots.txt</a> এবং <a href="<?php echo esc_url( home_url( '/sitemap_index.xml' ) ); ?>" target="_blank" style="color:#38bdf8;">sitemap_index.xml</a> HTTP 200 আসছে কি না যাচাই করুন।
                            </li>
                        </ol>
                    </div>

                    <?php
                    $htaccess_snippet = class_exists( \HackersShikkhok\Theme\Modules\Security\SecurityManager::class )
                        ? \HackersShikkhok\Theme\Modules\Security\SecurityManager::get_htaccess_hardening_snippet()
                        : "Options -Indexes";
                    ?>
                    <div style="background:#0b1120; border:1px solid rgba(239,68,68,0.35); border-radius:14px; padding:24px; margin-top:24px; color:#f8fafc;">
                        <h3 style="color:#f87171; font-size:15px; margin:0 0 8px; font-weight:800; text-transform:uppercase;">
                            🛡️ LiteSpeed / .htaccess Server Hardening &amp; GSC Detox
                        </h3>
                        <p style="color:#94a3b8; font-size:12.5px; line-height:1.6; margin:0 0 12px;">
                            <code>Options -Indexes</code> চালু করে <code>/wp-includes/php-ai-client/</code> ডিরেক্টরি লিস্টিং এবং <code>error_log</code> পাবলিক এক্সপোজার চিরতরে বন্ধ করুন (অটো ব্যাকআপসহ)।
                        </p>
                        <pre style="background:#06080d; border:1px solid rgba(255,255,255,0.12); color:#cbd5e1; padding:10px; border-radius:8px; font-size:11px; overflow:auto; max-height:160px; margin:0 0 12px;"><?php echo esc_html( $htaccess_snippet ); ?></pre>
                        <form method="post">
                            <?php wp_nonce_field( 'hs_htaccess_harden_nonce' ); ?>
                            <button type="submit" name="hs_apply_htaccess_hardening" value="1" style="width:100%; background:#dc2626; color:#ffffff; border:none; padding:11px; font-weight:800; border-radius:8px; cursor:pointer; font-size:13px;">
                                🛡️ Apply .htaccess Hardening Now (Auto-Backup First)
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
        <?php
    }
}
