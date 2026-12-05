<?php
/**
 * WordPress Site Health Hardening, Native Persistent Object Cache Drop-in (APCu / Disk),
 * WP_DEBUG_DISPLAY Production Shield, Inactive Plugin Auditor & OPcache Diagnostics.
 *
 * @package HackersShikkhok\Core\LiteSpeed
 */

declare(strict_types=1);

namespace HackersShikkhok\Core\LiteSpeed;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class SiteHealthHardening {

    public const DROPIN_MARKER = 'HS_LSCACHE_OBJECT_CACHE';

    public static function register(): void {
        // Runtime visitor protection: never leak PHP notices/warnings to frontend visitors
        if ( ! is_admin() && ! wp_doing_cron() && ( ! defined( 'WP_CLI' ) || ! WP_CLI ) && (bool) Options::get( 'visitor_error_shield', true ) ) {
            @ini_set( 'display_errors', '0' );
            @ini_set( 'display_startup_errors', '0' );
        }

        add_action( 'admin_post_hs_lscache_site_health', array( self::class, 'handle_action' ) );
        add_action( 'wp_dashboard_setup', array( self::class, 'register_dashboard_widget' ) );
        add_filter( 'site_status_tests', array( self::class, 'register_site_health_test' ) );
    }

    public static function register_dashboard_widget(): void {
        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }
        wp_add_dashboard_widget(
            'hs_lscache_health_widget',
            '⚡ LiteSpeed Cache &amp; Site Health Shield',
            array( self::class, 'render_dashboard_widget' )
        );
    }

    public static function render_dashboard_widget(): void {
        $diag      = self::get_diagnostics();
        $ls_stats  = CacheEngine::get_stats();
        $purge_url = wp_nonce_url(
            admin_url( 'admin-post.php?action=hs_lscache_purge&purge_type=all&redirect_to=' . rawurlencode( admin_url( 'index.php' ) ) ),
            'hs_lscache_purge_all'
        );
        ?>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;margin-bottom:12px;">
            <div style="padding:10px;border-radius:8px;background:#f8fafc;border:1px solid #e2e8f0;">
                <div style="font-size:11px;color:#64748b;font-weight:700;">CACHED PAGES</div>
                <div style="font-size:18px;font-weight:800;color:#0f172a;"><?php echo (int) $ls_stats['page_count']; ?></div>
            </div>
            <div style="padding:10px;border-radius:8px;background:#f8fafc;border:1px solid #e2e8f0;">
                <div style="font-size:11px;color:#64748b;font-weight:700;">OBJECT CACHE</div>
                <div style="font-size:13px;font-weight:800;color:<?php echo $diag['object_cache_ext'] ? '#047857' : '#b45309'; ?>;">
                    <?php echo $diag['object_cache_ext'] ? '✅ Active (' . esc_html( $diag['object_backend'] ) . ')' : '⚠️ Inactive'; ?>
                </div>
            </div>
            <div style="padding:10px;border-radius:8px;background:#f8fafc;border:1px solid #e2e8f0;">
                <div style="font-size:11px;color:#64748b;font-weight:700;">DEBUG DISPLAY</div>
                <div style="font-size:13px;font-weight:800;color:<?php echo ! $diag['debug_exposed'] ? '#047857' : '#dc2626'; ?>;">
                    <?php echo ! $diag['debug_exposed'] ? '✅ Safe (Hidden)' : '❌ Exposed to Visitors'; ?>
                </div>
            </div>
            <div style="padding:10px;border-radius:8px;background:#f8fafc;border:1px solid #e2e8f0;">
                <div style="font-size:11px;color:#64748b;font-weight:700;">OPCODE / PLUGINS</div>
                <div style="font-size:12px;font-weight:700;color:#0f172a;">
                    OPcache: <?php echo $diag['opcache_enabled'] ? '✅' : '⚠️ Off'; ?> · Inactive: <?php echo (int) count( $diag['inactive_plugins'] ); ?>
                </div>
            </div>
        </div>
        <div style="display:flex;gap:8px;flex-wrap:wrap;">
            <a class="button button-primary" href="<?php echo esc_url( $purge_url ); ?>">🔥 Purge All Cache</a>
            <a class="button" href="<?php echo esc_url( admin_url( 'admin.php?page=hs-lscache-site-health' ) ); ?>">🛡️ Site Health Shield</a>
            <a class="button" href="<?php echo esc_url( admin_url( 'admin.php?page=hs-lscache' ) ); ?>">⚡ LiteSpeed Dashboard</a>
        </div>
        <?php
    }

    /**
     * Register direct health test inside WordPress Tools -> Site Health.
     *
     * @param array<string,mixed> $tests
     * @return array<string,mixed>
     */
    public static function register_site_health_test( array $tests ): array {
        $tests['direct']['hs_lscache_suite_health'] = array(
            'label' => __( 'HackersShikkhok LiteSpeed & Hardening', 'hackersshikkhok-core' ),
            'test'  => array( self::class, 'run_wp_site_health_test' ),
        );
        return $tests;
    }

    /**
     * @return array<string,mixed>
     */
    public static function run_wp_site_health_test(): array {
        $diag   = self::get_diagnostics();
        $issues = array();

        if ( $diag['debug_exposed'] ) {
            $issues[] = 'WP_DEBUG / WP_DEBUG_DISPLAY is enabled.';
        }
        if ( ! $diag['object_cache_ext'] ) {
            $issues[] = 'Persistent Object Cache drop-in is not active yet.';
        }
        if ( ! empty( $diag['inactive_plugins'] ) ) {
            $issues[] = count( $diag['inactive_plugins'] ) . ' inactive plugin(s) installed.';
        }

        $is_good = empty( $issues );
        return array(
            'label'       => $is_good
                ? __( 'LiteSpeed Cache & Production Shield are optimal', 'hackersshikkhok-core' )
                : __( 'LiteSpeed Site Health Shield has recommendations', 'hackersshikkhok-core' ),
            'status'      => $is_good ? 'good' : 'recommended',
            'badge'       => array(
                'label' => __( 'Performance & Security', 'hackersshikkhok-core' ),
                'color' => $is_good ? 'green' : 'orange',
            ),
            'description' => '<p>' . ( $is_good
                ? esc_html__( 'Page cache, persistent object cache, and production error shielding are active.', 'hackersshikkhok-core' )
                : esc_html( implode( ' ', $issues ) ) ) . '</p>',
            'actions'     => '<p><a class="button button-primary" href="' . esc_url( admin_url( 'admin.php?page=hs-lscache-site-health' ) ) . '">' . esc_html__( 'Open LiteSpeed Site Health Shield', 'hackersshikkhok-core' ) . '</a></p>',
            'test'        => 'hs_lscache_suite_health',
        );
    }

    public static function get_wp_config_path(): string {
        $primary = rtrim( ABSPATH, '/\\' ) . '/wp-config.php';
        if ( file_exists( $primary ) ) {
            return $primary;
        }
        $parent = dirname( rtrim( ABSPATH, '/\\' ) ) . '/wp-config.php';
        if ( file_exists( $parent ) && ! file_exists( dirname( rtrim( ABSPATH, '/\\' ) ) . '/wp-settings.php' ) ) {
            return $parent;
        }
        return '';
    }

    public static function get_dropin_path(): string {
        $content_dir = defined( 'WP_CONTENT_DIR' ) ? WP_CONTENT_DIR : rtrim( ABSPATH, '/\\' ) . '/wp-content';
        return rtrim( $content_dir, '/\\' ) . '/object-cache.php';
    }

    public static function get_object_cache_dir(): string {
        return CacheEngine::get_cache_root() . '/object';
    }

    public static function is_our_dropin_installed(): bool {
        $p = self::get_dropin_path();
        if ( ! file_exists( $p ) || ! is_readable( $p ) ) {
            return false;
        }
        $c = @file_get_contents( $p );
        return is_string( $c ) && str_contains( $c, self::DROPIN_MARKER );
    }

    /**
     * Collect full live diagnostic state matching WordPress Site Health checks.
     *
     * @return array<string,mixed>
     */
    public static function get_diagnostics(): array {
        $wp_config_path     = self::get_wp_config_path();
        $wp_config_writable = '' !== $wp_config_path && is_writable( $wp_config_path );
        $wp_debug           = defined( 'WP_DEBUG' ) && WP_DEBUG;
        $wp_debug_display   = defined( 'WP_DEBUG_DISPLAY' ) ? (bool) WP_DEBUG_DISPLAY : true;
        $wp_debug_log       = defined( 'WP_DEBUG_LOG' ) && WP_DEBUG_LOG;
        $php_display_errors = filter_var( (string) @ini_get( 'display_errors' ), FILTER_VALIDATE_BOOLEAN );
        $debug_exposed      = ( $wp_debug && $wp_debug_display ) || $php_display_errors;

        // Inactive plugins check
        if ( ! function_exists( 'get_plugins' ) && file_exists( ABSPATH . 'wp-admin/includes/plugin.php' ) ) {
            require_once ABSPATH . 'wp-admin/includes/plugin.php';
        }
        $all_plugins      = function_exists( 'get_plugins' ) ? get_plugins() : array();
        $active_plugins   = (array) get_option( 'active_plugins', array() );
        $network_active   = is_multisite() ? array_keys( (array) get_site_option( 'active_sitewide_plugins', array() ) ) : array();
        $active_lookup    = array_flip( array_merge( $active_plugins, $network_active ) );
        $inactive_plugins = array();
        foreach ( $all_plugins as $file => $pdata ) {
            if ( ! isset( $active_lookup[ $file ] ) ) {
                $inactive_plugins[ $file ] = (string) ( $pdata['Name'] ?? $file );
            }
        }

        // OPcache check
        $opcache_enabled = false;
        $opcache_rate    = 0.0;
        if ( function_exists( 'opcache_get_status' ) ) {
            $st = @opcache_get_status( false );
            if ( is_array( $st ) && ! empty( $st['opcache_enabled'] ) ) {
                $opcache_enabled = true;
                $opcache_rate    = round( (float) ( $st['opcache_statistics']['opcache_hit_rate'] ?? 0 ), 1 );
            }
        }

        // Object cache check
        $dropin_path    = self::get_dropin_path();
        $dropin_exists  = file_exists( $dropin_path );
        $ours_installed = self::is_our_dropin_installed();
        $ext_obj        = function_exists( 'wp_using_ext_object_cache' ) && wp_using_ext_object_cache();
        $apcu_ready     = ( function_exists( 'apcu_enabled' ) && apcu_enabled() )
            || ( function_exists( 'apcu_store' ) && filter_var( (string) @ini_get( 'apc.enabled' ), FILTER_VALIDATE_BOOLEAN ) );
        $redis_ready    = class_exists( '\Redis' );
        $memcached_ok   = class_exists( '\Memcached' );

        $backend_label = 'Database Default';
        if ( $ext_obj ) {
            if ( $ours_installed ) {
                $backend_label = $apcu_ready ? 'HS APCu RAM' : 'HS Persistent Disk';
            } else {
                $backend_label = 'External Drop-in';
            }
        }

        return array(
            'wp_config_path'     => $wp_config_path,
            'wp_config_writable' => $wp_config_writable,
            'wp_debug'           => $wp_debug,
            'wp_debug_display'   => $wp_debug_display,
            'wp_debug_log'       => $wp_debug_log,
            'php_display_errors' => $php_display_errors,
            'debug_exposed'      => $debug_exposed,
            'visitor_shield'     => (bool) Options::get( 'visitor_error_shield', true ),
            'total_plugins'      => count( $all_plugins ),
            'inactive_plugins'   => $inactive_plugins,
            'opcache_enabled'    => $opcache_enabled,
            'opcache_hit_rate'   => $opcache_rate,
            'object_cache_ext'   => $ext_obj,
            'object_backend'     => $backend_label,
            'dropin_exists'      => $dropin_exists,
            'ours_installed'     => $ours_installed,
            'dropin_writable'    => is_writable( dirname( $dropin_path ) ),
            'apcu_ready'         => $apcu_ready,
            'redis_ready'        => $redis_ready,
            'memcached_ready'    => $memcached_ok,
        );
    }

    public static function handle_action(): void {
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( 'Unauthorized' );
        }
        check_admin_referer( 'hs_lscache_site_health_action' );

        $op  = isset( $_POST['sh_op'] ) ? sanitize_key( wp_unslash( (string) $_POST['sh_op'] ) ) : '';
        $msg = 'Action completed.';

        if ( 'harden_wp_config' === $op ) {
            $res = self::harden_wp_config();
            $msg = $res['message'];
        } elseif ( 'toggle_visitor_shield' === $op ) {
            $next = ! empty( $_POST['visitor_error_shield'] ) ? 1 : 0;
            Options::update_many( array( 'visitor_error_shield' => $next ) );
            $msg = $next ? 'Frontend Visitor Error Shield enabled.' : 'Frontend Visitor Error Shield disabled.';
        } elseif ( 'install_object_cache' === $op ) {
            $force = ! empty( $_POST['replace_existing'] );
            $res   = self::install_object_cache_dropin( $force );
            $msg   = $res['message'];
        } elseif ( 'uninstall_object_cache' === $op ) {
            $res = self::uninstall_object_cache_dropin();
            $msg = $res['message'];
        } elseif ( 'flush_object_cache' === $op ) {
            $removed = self::flush_disk_object_cache();
            wp_cache_flush();
            $msg = "Persistent Object Cache flushed ({$removed} disk entries cleared).";
        }

        wp_safe_redirect( add_query_arg( array( 'page' => 'hs-lscache-site-health', 'hs_ls_msg' => $msg ), admin_url( 'admin.php' ) ) );
        exit;
    }

    /**
     * Safely back up wp-config.php and set WP_DEBUG / WP_DEBUG_DISPLAY / WP_DEBUG_LOG = false and WP_CACHE = true.
     *
     * @return array{ok:bool,message:string}
     */
    public static function harden_wp_config(): array {
        $path = self::get_wp_config_path();
        if ( '' === $path || ! is_readable( $path ) || ! is_writable( $path ) ) {
            return array(
                'ok'      => false,
                'message' => 'wp-config.php is missing or read-only on disk. Copy the manual snippet from Site Health Shield into cPanel File Manager.',
            );
        }

        $content = @file_get_contents( $path );
        if ( ! is_string( $content ) || '' === $content ) {
            return array( 'ok' => false, 'message' => 'Could not read wp-config.php cleanly.' );
        }

        $backup = $path . '.hs-bak-' . gmdate( 'Ymd-His' );
        if ( false === @file_put_contents( $backup, $content ) ) {
            return array( 'ok' => false, 'message' => 'Failed to create wp-config.php backup before editing.' );
        }

        $constants = array(
            'WP_DEBUG'         => 'false',
            'WP_DEBUG_DISPLAY' => 'false',
            'WP_DEBUG_LOG'     => 'false',
            'WP_CACHE'         => 'true',
        );

        $to_insert = array();
        foreach ( $constants as $name => $val_literal ) {
            $pattern = '/^([ \t]*)define\s*\(\s*([\'"])' . preg_quote( $name, '/' ) . '\2\s*,[\s\S]*?\)\s*;/mi';
            if ( preg_match( $pattern, $content ) ) {
                $content = preg_replace(
                    $pattern,
                    '$1define( \'' . $name . '\', ' . $val_literal . ' );',
                    $content
                ) ?? $content;
            } else {
                $to_insert[] = "define( '{$name}', {$val_literal} );";
            }
        }

        if ( ! empty( $to_insert ) ) {
            $block  = "// Added by HackersShikkhok Site Health Production Shield\n" . implode( "\n", $to_insert ) . "\n";
            $marker = "/* That's all, stop editing!";
            if ( str_contains( $content, $marker ) ) {
                $content = str_replace( $marker, $block . "\n" . $marker, $content );
            } elseif ( preg_match( '/^.*wp-settings\.php.*$/mi', $content, $m ) ) {
                $content = str_replace( $m[0], $block . "\n" . $m[0], $content );
            } else {
                $content .= "\n" . $block;
            }
        }

        if ( false === @file_put_contents( $path, $content, LOCK_EX ) ) {
            return array( 'ok' => false, 'message' => 'Failed writing updated wp-config.php. Backup kept cleanly.' );
        }

        Logger::add( 'HEALTH', 'Hardened wp-config.php production flags (WP_DEBUG=false, WP_DEBUG_DISPLAY=false, WP_CACHE=true).' );
        return array(
            'ok'      => true,
            'message' => 'wp-config.php hardened cleanly (WP_DEBUG=false, WP_DEBUG_DISPLAY=false, WP_CACHE=true). Backup saved.',
        );
    }

    /**
     * Install native APCu + Atomic Disk Persistent Object Cache drop-in into wp-content/object-cache.php.
     *
     * @return array{ok:bool,message:string}
     */
    public static function install_object_cache_dropin( bool $replace_existing = false ): array {
        $dropin_path = self::get_dropin_path();
        $obj_dir     = self::get_object_cache_dir();

        if ( ! is_writable( dirname( $dropin_path ) ) ) {
            return array( 'ok' => false, 'message' => 'wp-content directory is not writable by PHP.' );
        }

        if ( ! is_dir( $obj_dir ) ) {
            wp_mkdir_p( $obj_dir );
        }
        if ( is_dir( $obj_dir ) ) {
            $hta = $obj_dir . '/.htaccess';
            if ( ! file_exists( $hta ) ) {
                @file_put_contents( $hta, "<IfModule mod_authz_core.c>\nRequire all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\nOrder allow,deny\nDeny from all\n</IfModule>\n" );
            }
            $idx = $obj_dir . '/index.php';
            if ( ! file_exists( $idx ) ) {
                @file_put_contents( $idx, "<?php\n// Silence is golden.\n" );
            }
        }

        if ( file_exists( $dropin_path ) ) {
            $existing = (string) @file_get_contents( $dropin_path );
            if ( ! str_contains( $existing, self::DROPIN_MARKER ) ) {
                if ( ! $replace_existing ) {
                    return array(
                        'ok'      => false,
                        'message' => 'Another third-party object-cache.php already exists. Tick "Backup & Replace" if you intend to replace it.',
                    );
                }
                @file_put_contents( $dropin_path . '.hs-bak-' . gmdate( 'Ymd-His' ), $existing );
            }
        }

        $code = self::build_object_cache_dropin_source();
        if ( false === @file_put_contents( $dropin_path, $code, LOCK_EX ) ) {
            return array( 'ok' => false, 'message' => 'Failed writing wp-content/object-cache.php.' );
        }

        Logger::add( 'CACHE', 'Installed Native Persistent Object Cache drop-in (wp-content/object-cache.php).' );
        return array(
            'ok'      => true,
            'message' => 'Persistent Object Cache (object-cache.php) installed cleanly!',
        );
    }

    /**
     * Uninstall our object-cache.php drop-in ONLY if it carries our marker.
     *
     * @return array{ok:bool,message:string}
     */
    public static function uninstall_object_cache_dropin(): array {
        $dropin_path = self::get_dropin_path();
        if ( ! file_exists( $dropin_path ) ) {
            self::flush_disk_object_cache();
            return array( 'ok' => true, 'message' => 'No object-cache.php drop-in present.' );
        }
        $existing = (string) @file_get_contents( $dropin_path );
        if ( ! str_contains( $existing, self::DROPIN_MARKER ) ) {
            return array( 'ok' => false, 'message' => 'Existing object-cache.php belongs to another plugin; skipped removal.' );
        }

        $ok = @unlink( $dropin_path );
        self::flush_disk_object_cache();
        if ( function_exists( 'apcu_clear_cache' ) ) {
            @apcu_clear_cache();
        }
        Logger::add( 'CACHE', 'Removed Native Persistent Object Cache drop-in.' );
        return array(
            'ok'      => (bool) $ok,
            'message' => $ok ? 'Removed HS Object Cache drop-in cleanly.' : 'Could not delete wp-content/object-cache.php.',
        );
    }

    public static function flush_disk_object_cache(): int {
        $dir = self::get_object_cache_dir();
        if ( ! is_dir( $dir ) ) {
            return 0;
        }
        $removed = 0;
        foreach ( glob( $dir . '/*.obj' ) ?: array() as $f ) {
            if ( is_file( $f ) && @unlink( $f ) ) {
                $removed++;
            }
        }
        foreach ( glob( $dir . '/*.tmp*' ) ?: array() as $tmp ) {
            if ( is_file( $tmp ) ) {
                @unlink( $tmp );
            }
        }
        return $removed;
    }

    public static function render_admin_page(): void {
        AdminViews::render_shell_start(
            'hs-lscache-site-health',
            'Site Health Hardening',
            'Fix WP_DEBUG Exposure, Inactive Plugins, OPcache & Persistent Object Cache'
        );

        $d = self::get_diagnostics();
        ?>
        <div class="hs-ls-grid">
            <div class="hs-ls-stat">
                <div class="hs-ls-stat-lbl">Visitor Error Exposure</div>
                <div class="hs-ls-stat-val" style="color:<?php echo ! $d['debug_exposed'] ? '#047857' : '#dc2626'; ?>;">
                    <?php echo ! $d['debug_exposed'] ? 'Safe' : 'Exposed'; ?>
                </div>
                <div class="hs-ls-stat-sub">
                    WP_DEBUG: <?php echo $d['wp_debug'] ? 'ON' : 'OFF'; ?> · DISPLAY: <?php echo $d['wp_debug_display'] ? 'ON' : 'OFF'; ?>
                </div>
            </div>
            <div class="hs-ls-stat">
                <div class="hs-ls-stat-lbl">Persistent Object Cache</div>
                <div class="hs-ls-stat-val" style="font-size:18px;color:<?php echo $d['object_cache_ext'] ? '#047857' : '#b45309'; ?>;">
                    <?php echo esc_html( $d['object_backend'] ); ?>
                </div>
                <div class="hs-ls-stat-sub">
                    APCu: <?php echo $d['apcu_ready'] ? 'Yes' : 'No'; ?> · Redis: <?php echo $d['redis_ready'] ? 'Yes' : 'No'; ?>
                </div>
            </div>
            <div class="hs-ls-stat">
                <div class="hs-ls-stat-lbl">PHP OPcache Engine</div>
                <div class="hs-ls-stat-val" style="color:<?php echo $d['opcache_enabled'] ? '#047857' : '#b45309'; ?>;">
                    <?php echo $d['opcache_enabled'] ? 'Enabled' : 'Disabled'; ?>
                </div>
                <div class="hs-ls-stat-sub">
                    <?php echo $d['opcache_enabled'] ? 'Hit rate: ' . esc_html( (string) $d['opcache_hit_rate'] ) . '%' : 'Enable in cPanel MultiPHP INI'; ?>
                </div>
            </div>
            <div class="hs-ls-stat">
                <div class="hs-ls-stat-lbl">Inactive Plugins</div>
                <div class="hs-ls-stat-val" style="color:<?php echo empty( $d['inactive_plugins'] ) ? '#047857' : '#b45309'; ?>;">
                    <?php echo (int) count( $d['inactive_plugins'] ); ?>
                </div>
                <div class="hs-ls-stat-sub">
                    Total installed: <?php echo (int) $d['total_plugins']; ?> plugins
                </div>
            </div>
        </div>

        <!-- 1. Critical Fix: WP_DEBUG_DISPLAY & Production Config -->
        <div class="hs-ls-card">
            <h2>1. Critical Fix: Stop Displaying PHP Errors to Site Visitors</h2>
            <p style="font-size:13px;color:#475569;margin-top:0;">
                WordPress Site Health marks your site <strong>Critical</strong> whenever <code>WP_DEBUG</code> &amp; <code>WP_DEBUG_DISPLAY</code> (or PHP <code>display_errors</code>) can expose errors to visitors.
            </p>
            <div style="display:flex;gap:12px;flex-wrap:wrap;align-items:center;margin-bottom:14px;">
                <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
                    <input type="hidden" name="action" value="hs_lscache_site_health" />
                    <input type="hidden" name="sh_op" value="harden_wp_config" />
                    <?php wp_nonce_field( 'hs_lscache_site_health_action' ); ?>
                    <button type="submit" class="hs-ls-btn hs-ls-btn-primary" <?php echo ! $d['wp_config_writable'] ? 'disabled' : ''; ?>>
                        🛡️ Auto-Harden wp-config.php (Creates Backup First)
                    </button>
                </form>

                <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:flex;gap:8px;align-items:center;">
                    <input type="hidden" name="action" value="hs_lscache_site_health" />
                    <input type="hidden" name="sh_op" value="toggle_visitor_shield" />
                    <?php wp_nonce_field( 'hs_lscache_site_health_action' ); ?>
                    <label class="hs-ls-switch">
                        <input type="checkbox" name="visitor_error_shield" value="1" <?php checked( $d['visitor_shield'] ); ?> />
                        <span style="font-size:12.5px;font-weight:700;">Runtime Frontend Error Shield</span>
                    </label>
                    <button type="submit" class="hs-ls-btn">Save Shield</button>
                </form>
            </div>
            <?php if ( $d['php_display_errors'] ) : ?>
                <div style="padding:10px 14px;background:#fffbeb;border:1px solid #f59e0b;border-radius:8px;font-size:12.5px;color:#92400e;margin-bottom:10px;">
                    <strong>Server php.ini Note:</strong> Your PHP runtime currently reports <code>display_errors = On</code>. Go to <strong>cPanel → MultiPHP INI Editor</strong> and set <code>display_errors = Off</code>.
                </div>
            <?php endif; ?>
            <details>
                <summary style="cursor:pointer;font-size:12.5px;font-weight:700;color:#1d4ed8;">Manual wp-config.php Snippet (if host locks file writes)</summary>
                <pre style="background:#0b1120;color:#e2e8f0;padding:12px;border-radius:8px;font-size:12px;overflow:auto;margin-top:8px;">define( 'WP_DEBUG', false );
define( 'WP_DEBUG_DISPLAY', false );
define( 'WP_DEBUG_LOG', false );
define( 'WP_CACHE', true );</pre>
            </details>
        </div>

        <!-- 2. Persistent Object Cache Drop-in -->
        <div class="hs-ls-card">
            <h2>2. Persistent Object Cache (APCu RAM / Atomic Disk Drop-in)</h2>
            <p style="font-size:13px;color:#475569;margin-top:0;">
                Installs a clean, WordPress-native <code>wp-content/object-cache.php</code> drop-in (preferring shared <strong>APCu RAM</strong> if active, with automatic atomic file-cache fallback) so repeated DB queries load instantly and Site Health passes the Object Cache check.
            </p>
            <div style="display:flex;gap:10px;flex-wrap:wrap;align-items:center;">
                <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:flex;gap:10px;align-items:center;flex-wrap:wrap;">
                    <input type="hidden" name="action" value="hs_lscache_site_health" />
                    <input type="hidden" name="sh_op" value="install_object_cache" />
                    <?php wp_nonce_field( 'hs_lscache_site_health_action' ); ?>
                    <?php if ( $d['dropin_exists'] && ! $d['ours_installed'] ) : ?>
                        <label style="font-size:12px;color:#b45309;font-weight:700;">
                            <input type="checkbox" name="replace_existing" value="1" />
                            Backup &amp; replace third-party object-cache.php
                        </label>
                    <?php endif; ?>
                    <button type="submit" class="hs-ls-btn hs-ls-btn-primary" <?php echo ! $d['dropin_writable'] ? 'disabled' : ''; ?>>
                        ⚡ <?php echo $d['ours_installed'] ? 'Reinstall / Update Object Cache Drop-in' : 'Install Native Object Cache Drop-in'; ?>
                    </button>
                </form>

                <?php if ( $d['object_cache_ext'] ) : ?>
                    <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
                        <input type="hidden" name="action" value="hs_lscache_site_health" />
                        <input type="hidden" name="sh_op" value="flush_object_cache" />
                        <?php wp_nonce_field( 'hs_lscache_site_health_action' ); ?>
                        <button type="submit" class="hs-ls-btn">🧹 Flush Object Cache</button>
                    </form>
                <?php endif; ?>

                <?php if ( $d['ours_installed'] ) : ?>
                    <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
                        <input type="hidden" name="action" value="hs_lscache_site_health" />
                        <input type="hidden" name="sh_op" value="uninstall_object_cache" />
                        <?php wp_nonce_field( 'hs_lscache_site_health_action' ); ?>
                        <button type="submit" class="hs-ls-btn hs-ls-btn-danger">Remove HS Drop-in</button>
                    </form>
                <?php endif; ?>
            </div>
        </div>

        <!-- 3. Inactive Plugins Auditor -->
        <div class="hs-ls-card">
            <h2>3. Inactive Plugins Auditor</h2>
            <?php if ( empty( $d['inactive_plugins'] ) ) : ?>
                <p style="font-size:13px;color:#047857;font-weight:700;margin:0;">✅ Zero inactive plugins found. Your plugin footprint is clean.</p>
            <?php else : ?>
                <p style="font-size:13px;color:#475569;margin-top:0;">
                    Found <strong><?php echo (int) count( $d['inactive_plugins'] ); ?> inactive plugin(s)</strong>. Removing unused plugins clears the WordPress Site Health warning and reduces disk attack surface:
                </p>
                <ul style="margin:0 0 12px 18px;font-size:13px;color:#0f172a;">
                    <?php foreach ( $d['inactive_plugins'] as $slug => $name ) : ?>
                        <li><strong><?php echo esc_html( $name ); ?></strong> <code style="color:#64748b;"><?php echo esc_html( $slug ); ?></code></li>
                    <?php endforeach; ?>
                </ul>
                <a class="hs-ls-btn hs-ls-btn-primary" href="<?php echo esc_url( admin_url( 'plugins.php?plugin_status=inactive' ) ); ?>">
                    🧹 Manage &amp; Delete Inactive Plugins
                </a>
            <?php endif; ?>
        </div>

        <!-- 4. PHP OPcache Server Check -->
        <div class="hs-ls-card">
            <h2>4. PHP OPcache Server Diagnostic</h2>
            <?php if ( $d['opcache_enabled'] ) : ?>
                <p style="font-size:13px;color:#047857;font-weight:700;margin:0;">
                    ✅ PHP OPcache is active on this server (Hit Rate: <?php echo esc_html( (string) $d['opcache_hit_rate'] ); ?>%).
                </p>
            <?php else : ?>
                <p style="font-size:13px;color:#92400e;margin-top:0;">
                    ⚠️ <strong>PHP OPcache is currently disabled at the server/cPanel level.</strong> WordPress plugins cannot turn on a disabled PHP engine extension via code—enable it in hosting:
                </p>
                <ol style="font-size:13px;color:#334155;line-height:1.6;margin:0;">
                    <li>Open <strong>cPanel → Select PHP Version</strong> (CloudLinux) or <strong>MultiPHP INI Editor</strong>.</li>
                    <li>Enable the <code>opcache</code> extension (and optionally <code>apcu</code> for RAM object caching).</li>
                    <li>Ensure <code>opcache.enable = 1</code> and <code>opcache.memory_consumption = 128</code>, then save.</li>
                </ol>
            <?php endif; ?>
        </div>
        <?php
        AdminViews::render_shell_end();
    }

    private static function build_object_cache_dropin_source(): string {
        return <<<'PHP'
<?php
/**
 * HackersShikkhok Native Persistent Object Cache Drop-in (APCu RAM + Atomic Disk Fallback).
 * Managed cleanly from LiteSpeed Cache -> Site Health Shield.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

if ( ! defined( 'HS_LSCACHE_OBJECT_CACHE' ) ) {
    define( 'HS_LSCACHE_OBJECT_CACHE', true );
}

function wp_cache_init(): void {
    $GLOBALS['wp_object_cache'] = new WP_Object_Cache();
}

function wp_cache_add( int|string $key, mixed $data, string $group = '', int $expire = 0 ): bool {
    return $GLOBALS['wp_object_cache']->add( $key, $data, $group, $expire );
}

function wp_cache_add_multiple( array $data, string $group = '', int $expire = 0 ): array {
    return $GLOBALS['wp_object_cache']->add_multiple( $data, $group, $expire );
}

function wp_cache_replace( int|string $key, mixed $data, string $group = '', int $expire = 0 ): bool {
    return $GLOBALS['wp_object_cache']->replace( $key, $data, $group, $expire );
}

function wp_cache_set( int|string $key, mixed $data, string $group = '', int $expire = 0 ): bool {
    return $GLOBALS['wp_object_cache']->set( $key, $data, $group, $expire );
}

function wp_cache_set_multiple( array $data, string $group = '', int $expire = 0 ): array {
    return $GLOBALS['wp_object_cache']->set_multiple( $data, $group, $expire );
}

function wp_cache_get( int|string $key, string $group = '', bool $force = false, ?bool &$found = null ): mixed {
    return $GLOBALS['wp_object_cache']->get( $key, $group, $force, $found );
}

function wp_cache_get_multiple( array $keys, string $group = '', bool $force = false ): array {
    return $GLOBALS['wp_object_cache']->get_multiple( $keys, $group, $force );
}

function wp_cache_delete( int|string $key, string $group = '' ): bool {
    return $GLOBALS['wp_object_cache']->delete( $key, $group );
}

function wp_cache_delete_multiple( array $keys, string $group = '' ): array {
    return $GLOBALS['wp_object_cache']->delete_multiple( $keys, $group );
}

function wp_cache_incr( int|string $key, int $offset = 1, string $group = '' ): int|false {
    return $GLOBALS['wp_object_cache']->incr( $key, $offset, $group );
}

function wp_cache_decr( int|string $key, int $offset = 1, string $group = '' ): int|false {
    return $GLOBALS['wp_object_cache']->decr( $key, $offset, $group );
}

function wp_cache_flush(): bool {
    return $GLOBALS['wp_object_cache']->flush();
}

function wp_cache_flush_runtime(): bool {
    return $GLOBALS['wp_object_cache']->flush_runtime();
}

function wp_cache_flush_group( string $group ): bool {
    return $GLOBALS['wp_object_cache']->flush_group( $group );
}

function wp_cache_supports( string $feature ): bool {
    return in_array( $feature, array( 'add_multiple', 'set_multiple', 'get_multiple', 'delete_multiple', 'flush_runtime', 'flush_group' ), true );
}

function wp_cache_close(): bool {
    return true;
}

function wp_cache_add_global_groups( string|array $groups ): void {
    $GLOBALS['wp_object_cache']->add_global_groups( $groups );
}

function wp_cache_add_non_persistent_groups( string|array $groups ): void {
    $GLOBALS['wp_object_cache']->add_non_persistent_groups( $groups );
}

function wp_cache_switch_to_blog( int $blog_id ): void {
    $GLOBALS['wp_object_cache']->switch_to_blog( $blog_id );
}

if ( ! function_exists( 'wp_cache_reset' ) ) {
    function wp_cache_reset(): void {
        $GLOBALS['wp_object_cache']->flush_runtime();
    }
}

class WP_Object_Cache {
    private array $cache = array();
    private array $global_groups = array();
    private array $non_persistent_groups = array( 'counts' => true, 'plugins' => true, 'themes' => true );
    private bool $multisite = false;
    private int|string $blog_prefix = '';
    private bool $use_apcu = false;
    private string $disk_dir = '';
    private string $site_salt = 'hs';

    public int $cache_hits = 0;
    public int $cache_misses = 0;

    public function __construct() {
        $this->multisite   = is_multisite();
        $this->blog_prefix = $this->multisite ? (int) get_current_blog_id() . ':' : '';
        $this->site_salt   = substr( md5( defined( 'ABSPATH' ) ? ABSPATH : __DIR__ ), 0, 8 );
        $this->use_apcu    = ( function_exists( 'apcu_enabled' ) && apcu_enabled() )
            || ( function_exists( 'apcu_store' ) && filter_var( (string) @ini_get( 'apc.enabled' ), FILTER_VALIDATE_BOOLEAN ) );

        if ( ! $this->use_apcu ) {
            $base = defined( 'WP_CONTENT_DIR' ) ? WP_CONTENT_DIR : dirname( __FILE__ );
            $this->disk_dir = rtrim( $base, '/\\' ) . '/cache/hs-lscache/object';
            if ( ! is_dir( $this->disk_dir ) ) {
                @mkdir( $this->disk_dir, 0755, true );
            }
        }
    }

    private function group_key( int|string $key, string $group ): array {
        if ( '' === $group ) {
            $group = 'default';
        }
        $prefix = isset( $this->global_groups[ $group ] ) ? '' : $this->blog_prefix;
        return array( $group, $prefix . (string) $key );
    }

    private function is_persistent( string $group ): bool {
        if ( '' === $group ) {
            $group = 'default';
        }
        return ! isset( $this->non_persistent_groups[ $group ] );
    }

    private function pkey( string $group, string $id ): string {
        return 'hs_oc_' . $this->site_salt . '_' . md5( $group . '|' . $id );
    }

    private function disk_file( string $pkey ): string {
        return $this->disk_dir . '/' . $pkey . '.obj';
    }

    private function persist_get( string $group, string $id, bool &$hit ): mixed {
        $hit = false;
        if ( ! $this->is_persistent( $group ) ) {
            return false;
        }
        $pk = $this->pkey( $group, $id );
        if ( $this->use_apcu ) {
            $ok  = false;
            $val = apcu_fetch( $pk, $ok );
            if ( $ok ) {
                $hit = true;
                return is_object( $val ) ? clone $val : $val;
            }
            return false;
        }
        if ( '' === $this->disk_dir || ! is_dir( $this->disk_dir ) ) {
            return false;
        }
        $file = $this->disk_file( $pk );
        if ( ! is_file( $file ) || ! is_readable( $file ) ) {
            return false;
        }
        $raw = @file_get_contents( $file );
        if ( ! is_string( $raw ) || '' === $raw ) {
            return false;
        }
        $pkg = @unserialize( $raw );
        if ( ! is_array( $pkg ) || ! array_key_exists( 'v', $pkg ) ) {
            @unlink( $file );
            return false;
        }
        $exp = (int) ( $pkg['e'] ?? 0 );
        if ( $exp > 0 && time() > $exp ) {
            @unlink( $file );
            return false;
        }
        $hit = true;
        $val = $pkg['v'];
        return is_object( $val ) ? clone $val : $val;
    }

    private function persist_set( string $group, string $id, mixed $data, int $expire ): void {
        if ( ! $this->is_persistent( $group ) ) {
            return;
        }
        $ttl = $expire > 0 ? $expire : 3600;
        $pk  = $this->pkey( $group, $id );
        if ( $this->use_apcu ) {
            @apcu_store( $pk, is_object( $data ) ? clone $data : $data, $ttl );
            return;
        }
        if ( '' === $this->disk_dir || ! is_writable( $this->disk_dir ) ) {
            return;
        }
        $payload = @serialize( array( 'v' => $data, 'e' => time() + $ttl ) );
        if ( ! is_string( $payload ) || strlen( $payload ) > 524288 ) {
            return;
        }
        $file = $this->disk_file( $pk );
        $tmp  = $file . '.tmp.' . uniqid( '', true );
        if ( false !== @file_put_contents( $tmp, $payload, LOCK_EX ) ) {
            @rename( $tmp, $file );
        } else {
            @unlink( $tmp );
        }
    }

    private function persist_delete( string $group, string $id ): void {
        if ( ! $this->is_persistent( $group ) ) {
            return;
        }
        $pk = $this->pkey( $group, $id );
        if ( $this->use_apcu ) {
            @apcu_delete( $pk );
            return;
        }
        if ( '' !== $this->disk_dir ) {
            $file = $this->disk_file( $pk );
            if ( is_file( $file ) ) {
                @unlink( $file );
            }
        }
    }

    public function add( int|string $key, mixed $data, string $group = 'default', int $expire = 0 ): bool {
        if ( wp_suspend_cache_addition() ) {
            return false;
        }
        $found = null;
        $this->get( $key, $group, false, $found );
        if ( $found ) {
            return false;
        }
        return $this->set( $key, $data, $group, $expire );
    }

    public function add_multiple( array $data, string $group = '', int $expire = 0 ): array {
        $values = array();
        foreach ( $data as $k => $v ) {
            $values[ $k ] = $this->add( $k, $v, $group, $expire );
        }
        return $values;
    }

    public function replace( int|string $key, mixed $data, string $group = 'default', int $expire = 0 ): bool {
        $found = null;
        $this->get( $key, $group, false, $found );
        if ( ! $found ) {
            return false;
        }
        return $this->set( $key, $data, $group, $expire );
    }

    public function set( int|string $key, mixed $data, string $group = 'default', int $expire = 0 ): bool {
        list( $grp, $id ) = $this->group_key( $key, $group );
        $stored = is_object( $data ) ? clone $data : $data;
        $this->cache[ $grp ][ $id ] = $stored;
        $this->persist_set( $grp, $id, $stored, $expire );
        return true;
    }

    public function set_multiple( array $data, string $group = '', int $expire = 0 ): array {
        $values = array();
        foreach ( $data as $k => $v ) {
            $values[ $k ] = $this->set( $k, $v, $group, $expire );
        }
        return $values;
    }

    public function get( int|string $key, string $group = 'default', bool $force = false, ?bool &$found = null ): mixed {
        list( $grp, $id ) = $this->group_key( $key, $group );
        if ( ! $force && isset( $this->cache[ $grp ] ) && array_key_exists( $id, $this->cache[ $grp ] ) ) {
            $found = true;
            $this->cache_hits++;
            $v = $this->cache[ $grp ][ $id ];
            return is_object( $v ) ? clone $v : $v;
        }
        $hit = false;
        $pv  = $this->persist_get( $grp, $id, $hit );
        if ( $hit ) {
            $found = true;
            $this->cache_hits++;
            $this->cache[ $grp ][ $id ] = is_object( $pv ) ? clone $pv : $pv;
            return $pv;
        }
        $found = false;
        $this->cache_misses++;
        return false;
    }

    public function get_multiple( array $keys, string $group = 'default', bool $force = false ): array {
        $values = array();
        foreach ( $keys as $k ) {
            $found = null;
            $val   = $this->get( $k, $group, $force, $found );
            $values[ $k ] = $found ? $val : false;
        }
        return $values;
    }

    public function delete( int|string $key, string $group = 'default' ): bool {
        list( $grp, $id ) = $this->group_key( $key, $group );
        $existed = isset( $this->cache[ $grp ] ) && array_key_exists( $id, $this->cache[ $grp ] );
        unset( $this->cache[ $grp ][ $id ] );
        $this->persist_delete( $grp, $id );
        return $existed || $this->is_persistent( $grp );
    }

    public function delete_multiple( array $keys, string $group = '' ): array {
        $values = array();
        foreach ( $keys as $k ) {
            $values[ $k ] = $this->delete( $k, $group );
        }
        return $values;
    }

    public function incr( int|string $key, int $offset = 1, string $group = 'default' ): int|false {
        $found = null;
        $val   = $this->get( $key, $group, false, $found );
        if ( ! $found ) {
            return false;
        }
        $next = max( 0, (int) $val + $offset );
        $this->set( $key, $next, $group );
        return $next;
    }

    public function decr( int|string $key, int $offset = 1, string $group = 'default' ): int|false {
        return $this->incr( $key, -$offset, $group );
    }

    public function flush_runtime(): bool {
        $this->cache = array();
        return true;
    }

    public function flush_group( string $group ): bool {
        $grp = '' === $group ? 'default' : $group;
        if ( isset( $this->cache[ $grp ] ) ) {
            foreach ( array_keys( $this->cache[ $grp ] ) as $id ) {
                $this->persist_delete( $grp, (string) $id );
            }
            unset( $this->cache[ $grp ] );
        }
        return true;
    }

    public function flush(): bool {
        $this->cache = array();
        if ( $this->use_apcu && function_exists( 'apcu_clear_cache' ) ) {
            @apcu_clear_cache();
        }
        if ( '' !== $this->disk_dir && is_dir( $this->disk_dir ) ) {
            foreach ( glob( $this->disk_dir . '/*.obj' ) ?: array() as $f ) {
                if ( is_file( $f ) ) {
                    @unlink( $f );
                }
            }
        }
        return true;
    }

    public function add_global_groups( string|array $groups ): void {
        foreach ( (array) $groups as $g ) {
            $this->global_groups[ (string) $g ] = true;
        }
    }

    public function add_non_persistent_groups( string|array $groups ): void {
        foreach ( (array) $groups as $g ) {
            $this->non_persistent_groups[ (string) $g ] = true;
        }
    }

    public function switch_to_blog( int $blog_id ): void {
        $this->blog_prefix = $this->multisite ? $blog_id . ':' : '';
    }
}
PHP;
    }
}
