<?php
/**
 * WordPress Admin Bar Dropdown, Top-Level Menu, Admin-Post & AJAX Controller for LiteSpeed Cache.
 *
 * @package HackersShikkhok\Core\LiteSpeed
 */

declare(strict_types=1);

namespace HackersShikkhok\Core\LiteSpeed;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class AdminController {

    public static function register(): void {
        add_action( 'admin_menu', array( self::class, 'register_admin_menu' ), 9 );
        add_action( 'admin_bar_menu', array( self::class, 'register_admin_bar' ), 95 );

        // Secure form & action handlers
        add_action( 'admin_post_hs_lscache_save', array( self::class, 'handle_save_settings' ) );
        add_action( 'admin_post_hs_lscache_purge', array( self::class, 'handle_purge_action' ) );
        add_action( 'admin_post_hs_lscache_db_clean', array( self::class, 'handle_db_clean' ) );
        add_action( 'admin_post_hs_lscache_htaccess', array( self::class, 'handle_htaccess' ) );
        add_action( 'admin_post_hs_lscache_toolbox', array( self::class, 'handle_toolbox' ) );

        // AJAX instant endpoints
        add_action( 'wp_ajax_hs_lscache_ajax_purge', array( self::class, 'ajax_purge' ) );
        add_action( 'wp_ajax_hs_lscache_ajax_img_batch', array( self::class, 'ajax_img_batch' ) );
        add_action( 'wp_ajax_hs_lscache_ajax_crawl_urls', array( self::class, 'ajax_crawl_urls' ) );
        add_action( 'wp_ajax_hs_lscache_ajax_crawl_step', array( self::class, 'ajax_crawl_step' ) );

        add_action( 'admin_notices', array( self::class, 'render_admin_notice' ) );
        add_action( 'wp_footer', array( self::class, 'render_frontend_notice' ) );
    }

    public static function register_admin_menu(): void {
        add_menu_page(
            __( 'LiteSpeed Cache', 'hackersshikkhok-core' ),
            __( '⚡ LiteSpeed Cache', 'hackersshikkhok-core' ),
            'manage_options',
            'hs-lscache',
            array( AdminViews::class, 'render_dashboard' ),
            'dashicons-performance',
            3
        );

        $submenus = array(
            array( 'hs-lscache', 'Dashboard', array( AdminViews::class, 'render_dashboard' ) ),
            array( 'hs-lscache-general', 'General', array( AdminViews::class, 'render_general' ) ),
            array( 'hs-lscache-cache', 'Cache', array( AdminViews::class, 'render_cache' ) ),
            array( 'hs-lscache-cdn', 'CDN', array( AdminViews::class, 'render_cdn' ) ),
            array( 'hs-lscache-img-optm', 'Image Optimization', array( AdminViews::class, 'render_img_optm' ) ),
            array( 'hs-lscache-page-optm', 'Page Optimization', array( AdminViews::class, 'render_page_optm' ) ),
            array( 'hs-lscache-db-optm', 'Database', array( AdminViews::class, 'render_db_optm' ) ),
            array( 'hs-lscache-crawler', 'Crawler', array( AdminViews::class, 'render_crawler' ) ),
            array( 'hs-lscache-toolbox', 'Toolbox', array( AdminViews::class, 'render_toolbox' ) ),
            array( 'hs-lscache-site-health', 'Site Health Shield', array( SiteHealthHardening::class, 'render_admin_page' ) ),
        );

        foreach ( $submenus as $sm ) {
            add_submenu_page( 'hs-lscache', 'LiteSpeed Cache — ' . $sm[1], $sm[1], 'manage_options', $sm[0], $sm[2] );
        }
    }

    /**
     * WordPress Top Admin Bar "⚡ LiteSpeed Cache" Dropdown Menu.
     */
    public static function register_admin_bar( \WP_Admin_Bar $bar ): void {
        if ( ! is_user_logged_in() || ! current_user_can( 'manage_options' ) ) {
            return;
        }

        $redirect_back = self::current_url();
        $purge_link    = static function ( string $type, string $extra_url = '' ) use ( $redirect_back ): string {
            $args = array(
                'action'      => 'hs_lscache_purge',
                'purge_type'  => $type,
                'redirect_to' => $redirect_back,
            );
            if ( '' !== $extra_url ) {
                $args['target_url'] = $extra_url;
            }
            return wp_nonce_url( add_query_arg( $args, admin_url( 'admin-post.php' ) ), 'hs_lscache_purge_' . $type );
        };

        $bar->add_node( array(
            'id'    => 'hs-litespeed-cache',
            'title' => '<span class="ab-icon dashicons dashicons-performance" style="margin-top:2px;"></span><span class="ab-label">LiteSpeed Cache</span>',
            'href'  => admin_url( 'admin.php?page=hs-lscache' ),
        ) );

        // 1. Purge actions dropdown group
        $bar->add_node( array( 'parent' => 'hs-litespeed-cache', 'id' => 'hs-ls-purge-all', 'title' => '🔥 Purge All', 'href' => $purge_link( 'all' ) ) );
        $bar->add_node( array( 'parent' => 'hs-litespeed-cache', 'id' => 'hs-ls-purge-pages', 'title' => '🧹 Purge All - LSCache Pages', 'href' => $purge_link( 'pages' ) ) );
        $bar->add_node( array( 'parent' => 'hs-litespeed-cache', 'id' => 'hs-ls-purge-cssjs', 'title' => '🎨 Purge All - CSS/JS Cache', 'href' => $purge_link( 'cssjs' ) ) );
        $bar->add_node( array( 'parent' => 'hs-litespeed-cache', 'id' => 'hs-ls-purge-object', 'title' => '⚡ Purge All - Object & Transients', 'href' => $purge_link( 'object' ) ) );
        $bar->add_node( array( 'parent' => 'hs-litespeed-cache', 'id' => 'hs-ls-purge-opcache', 'title' => '🚀 Purge All - Opcode Cache', 'href' => $purge_link( 'opcache' ) ) );
        $bar->add_node( array( 'parent' => 'hs-litespeed-cache', 'id' => 'hs-ls-purge-front', 'title' => '🏠 Purge Front Page', 'href' => $purge_link( 'front' ) ) );

        if ( ! is_admin() ) {
            $bar->add_node( array(
                'parent' => 'hs-litespeed-cache',
                'id'     => 'hs-ls-purge-current',
                'title'  => '📄 Purge This Page',
                'href'   => $purge_link( 'url', $redirect_back ),
            ) );
        }

        // 2. Settings Dropdown Shortcuts
        $settings_links = array(
            'hs-ls-go-dash'    => array( '📊 Dashboard', 'hs-lscache' ),
            'hs-ls-go-general' => array( '⚙️ General Settings', 'hs-lscache-general' ),
            'hs-ls-go-cache'   => array( '⚡ Cache Settings', 'hs-lscache-cache' ),
            'hs-ls-go-cdn'     => array( '🌐 CDN & Cloudflare', 'hs-lscache-cdn' ),
            'hs-ls-go-img'     => array( '🖼️ Image Optimization', 'hs-lscache-img-optm' ),
            'hs-ls-go-page'    => array( '🚀 Page Optimization', 'hs-lscache-page-optm' ),
            'hs-ls-go-db'      => array( '🗄️ Database Optimizer', 'hs-lscache-db-optm' ),
            'hs-ls-go-crawler' => array( '🕷️ Crawler', 'hs-lscache-crawler' ),
            'hs-ls-go-toolbox' => array( '🧰 Toolbox', 'hs-lscache-toolbox' ),
            'hs-ls-go-health'  => array( '🛡️ Site Health Shield', 'hs-lscache-site-health' ),
        );

        foreach ( $settings_links as $id => list( $label, $slug ) ) {
            $bar->add_node( array(
                'parent' => 'hs-litespeed-cache',
                'id'     => $id,
                'title'  => $label,
                'href'   => admin_url( 'admin.php?page=' . $slug ),
            ) );
        }
    }

    public static function render_admin_notice(): void {
        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }
        if ( isset( $_GET['hs_ls_bar_msg'] ) ) {
            $msg = sanitize_text_field( wp_unslash( (string) $_GET['hs_ls_bar_msg'] ) );
            if ( '' !== $msg ) {
                echo '<div class="notice notice-success is-dismissible"><p><strong>⚡ LiteSpeed Cache:</strong> ' . esc_html( $msg ) . '</p></div>';
            }
        }
    }

    public static function render_frontend_notice(): void {
        if ( ! is_user_logged_in() || ! current_user_can( 'manage_options' ) ) {
            return;
        }
        if ( isset( $_GET['hs_ls_bar_msg'] ) ) {
            $msg = sanitize_text_field( wp_unslash( (string) $_GET['hs_ls_bar_msg'] ) );
            if ( '' !== $msg ) {
                echo '<div id="hs-ls-front-toast" style="position:fixed;bottom:24px;right:24px;z-index:999999;background:#0b1120;color:#00f5d4;border:1px solid #00f5d4;padding:12px 18px;border-radius:12px;font-size:13px;font-weight:700;box-shadow:0 12px 30px rgba(0,0,0,0.45);">⚡ LiteSpeed Cache: ' . esc_html( $msg ) . '</div><script>setTimeout(function(){var el=document.getElementById("hs-ls-front-toast");if(el)el.remove();},5000);</script>';
            }
        }
    }

    public static function handle_save_settings(): void {
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( 'Unauthorized' );
        }
        $section  = isset( $_POST['hs_ls_section'] ) ? sanitize_key( wp_unslash( (string) $_POST['hs_ls_section'] ) ) : 'general';
        $redirect = isset( $_POST['hs_ls_redirect'] ) ? sanitize_key( wp_unslash( (string) $_POST['hs_ls_redirect'] ) ) : 'hs-lscache';
        $subtab   = isset( $_POST['hs_ls_subtab'] ) ? sanitize_key( wp_unslash( (string) $_POST['hs_ls_subtab'] ) ) : '';
        check_admin_referer( 'hs_lscache_save_' . $section );

        $raw = isset( $_POST['hs_ls'] ) && is_array( $_POST['hs_ls'] ) ? wp_unslash( $_POST['hs_ls'] ) : array();
        Options::save_section( $section, $raw );
        PurgeEngine::purge_pages( false );
        if ( str_starts_with( $section, 'page_optm_' ) ) {
            PurgeEngine::purge_css_js( false );
        }
        Manager::sync_cron_schedules();
        Logger::add( 'SETTINGS', "Saved [{$section}] settings and refreshed affected cache." );

        $args = array(
            'page'      => $redirect,
            'hs_ls_msg' => 'Settings saved and affected cache refreshed.',
        );
        if ( '' !== $subtab ) {
            $args['subtab'] = $subtab;
        }
        wp_safe_redirect( add_query_arg( $args, admin_url( 'admin.php' ) ) );
        exit;
    }

    public static function handle_purge_action(): void {
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( 'Unauthorized' );
        }
        $type = isset( $_GET['purge_type'] ) ? sanitize_key( wp_unslash( (string) $_GET['purge_type'] ) ) : 'all';
        check_admin_referer( 'hs_lscache_purge_' . $type );

        $target_url = isset( $_GET['target_url'] ) ? esc_url_raw( wp_unslash( (string) $_GET['target_url'] ) ) : '';
        $msg        = self::execute_purge( $type, $target_url );

        $back = isset( $_GET['redirect_to'] ) ? wp_validate_redirect( wp_unslash( (string) $_GET['redirect_to'] ), admin_url( 'admin.php?page=hs-lscache' ) ) : admin_url( 'admin.php?page=hs-lscache' );
        $param = str_contains( $back, 'page=hs-lscache' ) ? 'hs_ls_msg' : 'hs_ls_bar_msg';
        wp_safe_redirect( add_query_arg( $param, $msg, $back ) );
        exit;
    }

    public static function ajax_purge(): void {
        check_ajax_referer( 'hs_lscache_ajax_nonce', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => 'Unauthorized' ), 403 );
        }
        $type = isset( $_POST['purge_type'] ) ? sanitize_key( wp_unslash( (string) $_POST['purge_type'] ) ) : 'all';
        $url  = isset( $_POST['target_url'] ) ? esc_url_raw( wp_unslash( (string) $_POST['target_url'] ) ) : '';
        $msg  = self::execute_purge( $type, $url );
        wp_send_json_success( array( 'message' => $msg, 'stats' => CacheEngine::get_stats() ) );
    }

    private static function execute_purge( string $type, string $target_url = '' ): string {
        switch ( $type ) {
            case 'pages':
                $n = PurgeEngine::purge_pages();
                return "Purged Page Cache ({$n} files).";
            case 'cssjs':
                $n = PurgeEngine::purge_css_js();
                return "Purged Minified/Combined CSS & JS Cache ({$n} files).";
            case 'object':
                $n = PurgeEngine::purge_object_transients();
                return "Purged WP Object Cache & Transients ({$n} rows).";
            case 'opcache':
                $ok = PurgeEngine::purge_opcache();
                return $ok ? 'PHP OPcache reset successfully.' : 'OPcache extension is disabled or restricted by host.';
            case 'front':
                PurgeEngine::purge_front_page();
                return 'Front Page cache purged.';
            case 'url':
                if ( '' !== $target_url ) {
                    PurgeEngine::purge_url( $target_url );
                    return 'Purged URL: ' . $target_url;
                }
                PurgeEngine::purge_front_page();
                return 'Front Page cache purged.';
            case 'cloudflare':
                $res = CdnEngine::purge_cloudflare_all();
                return (string) ( $res['message'] ?? 'Cloudflare purge executed.' );
            case 'all':
            default:
                $r = PurgeEngine::purge_all( 'Purge All' );
                return sprintf(
                    'Purged All: %d pages, %d CSS/JS files, %d transients cleared.',
                    (int) $r['pages_removed'],
                    (int) $r['assets_removed'],
                    (int) $r['transients_removed']
                );
        }
    }

    public static function handle_db_clean(): void {
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( 'Unauthorized' );
        }
        $type = isset( $_GET['clean_type'] ) ? sanitize_key( wp_unslash( (string) $_GET['clean_type'] ) ) : 'expired_transients';
        check_admin_referer( 'hs_lscache_db_' . $type );
        $msg = DatabaseOptimizer::clean( $type );
        wp_safe_redirect( add_query_arg( array( 'page' => 'hs-lscache-db-optm', 'hs_ls_msg' => $msg ), admin_url( 'admin.php' ) ) );
        exit;
    }

    public static function handle_htaccess(): void {
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( 'Unauthorized' );
        }
        check_admin_referer( 'hs_lscache_htaccess_action' );
        $op = isset( $_POST['op'] ) ? sanitize_key( wp_unslash( (string) $_POST['op'] ) ) : 'write';
        if ( 'remove' === $op ) {
            $ok  = Optimizer::remove_htaccess_rules();
            $msg = $ok ? 'Removed HS_LSCACHE rules from .htaccess.' : 'Could not modify .htaccess (check file permissions).';
        } else {
            $ok  = Optimizer::write_htaccess_rules();
            $msg = $ok ? '.htaccess Browser Cache & GZIP rules written safely (backup saved as .htaccess.hs-bak).' : 'Could not write .htaccess (check file permissions).';
        }
        wp_safe_redirect( add_query_arg( array( 'page' => 'hs-lscache-cache', 'subtab' => 'browser', 'hs_ls_msg' => $msg ), admin_url( 'admin.php' ) ) );
        exit;
    }

    public static function handle_toolbox(): void {
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( 'Unauthorized' );
        }
        check_admin_referer( 'hs_lscache_toolbox_action' );
        $op     = isset( $_POST['tb_op'] ) ? sanitize_key( wp_unslash( (string) $_POST['tb_op'] ) ) : '';
        $subtab = 'purge';
        $msg    = 'Done.';

        if ( 'purge_urls' === $op ) {
            $raw   = isset( $_POST['urls'] ) ? wp_unslash( (string) $_POST['urls'] ) : '';
            $lines = array_filter( array_map( 'trim', preg_split( '/\r\n|\r|\n/', $raw ) ?: array() ) );
            $cnt   = 0;
            foreach ( $lines as $u ) {
                PurgeEngine::purge_url( $u );
                $cnt++;
            }
            $msg = "Purged {$cnt} listed URL(s).";
        } elseif ( 'purge_scope' === $op ) {
            $cat_id = isset( $_POST['cat_id'] ) ? (int) $_POST['cat_id'] : 0;
            if ( $cat_id > 0 ) {
                $n   = PurgeEngine::purge_by_scope( 'category', (string) $cat_id );
                $msg = "Purged category #{$cat_id} and {$n} cached pages.";
            }
        } elseif ( 'import_json' === $op ) {
            $subtab  = 'import_export';
            $payload = isset( $_POST['json_payload'] ) ? wp_unslash( (string) $_POST['json_payload'] ) : '';
            $ok      = Options::import_json( $payload );
            $msg     = $ok ? 'Imported LiteSpeed Cache configuration successfully.' : 'Invalid JSON configuration payload.';
        } elseif ( 'reset_defaults' === $op ) {
            $subtab = 'import_export';
            Options::reset();
            PurgeEngine::purge_all( 'Reset Defaults' );
            $msg = 'Settings reset to recommended defaults and caches purged.';
        } elseif ( 'clear_logs' === $op ) {
            $subtab = 'logs';
            Logger::clear();
            $msg = 'Debug logs cleared.';
        }

        wp_safe_redirect( add_query_arg( array( 'page' => 'hs-lscache-toolbox', 'subtab' => $subtab, 'hs_ls_msg' => $msg ), admin_url( 'admin.php' ) ) );
        exit;
    }

    public static function ajax_img_batch(): void {
        check_ajax_referer( 'hs_lscache_ajax_nonce', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => 'Unauthorized' ), 403 );
        }
        $batch = MediaOptimizer::optimize_batch( 8 );
        $stats = MediaOptimizer::get_stats();
        wp_send_json_success( array( 'batch' => $batch, 'stats' => $stats ) );
    }

    public static function ajax_crawl_urls(): void {
        check_ajax_referer( 'hs_lscache_ajax_nonce', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => 'Unauthorized' ), 403 );
        }
        $limit = max( 5, (int) Options::get( 'crawler_limit', 60 ) );
        $urls  = CrawlerEngine::collect_urls( $limit );
        wp_send_json_success( array( 'urls' => $urls ) );
    }

    public static function ajax_crawl_step(): void {
        check_ajax_referer( 'hs_lscache_ajax_nonce', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => 'Unauthorized' ), 403 );
        }
        $raw     = isset( $_POST['urls'] ) ? wp_unslash( (string) $_POST['urls'] ) : '[]';
        $decoded = json_decode( $raw, true );
        $urls    = is_array( $decoded ) ? array_values( array_filter( array_map( 'esc_url_raw', $decoded ) ) ) : array();
        $results = CrawlerEngine::crawl_urls( $urls );
        wp_send_json_success( array( 'results' => $results ) );
    }

    private static function current_url(): string {
        $scheme = is_ssl() ? 'https://' : 'http://';
        $host   = isset( $_SERVER['HTTP_HOST'] ) ? (string) $_SERVER['HTTP_HOST'] : 'localhost';
        $uri    = isset( $_SERVER['REQUEST_URI'] ) ? (string) $_SERVER['REQUEST_URI'] : '/';
        return esc_url_raw( $scheme . $host . $uri );
    }
}
