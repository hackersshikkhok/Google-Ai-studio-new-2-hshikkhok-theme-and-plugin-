<?php
/**
 * Professional LiteSpeed-Grade Admin UI Views for HackersShikkhok Core.
 * Includes Header Dropdown Menu Bar, Quick Purge Controls, Sub-Tab Navigation,
 * Live Telemetry, Image/Crawler Progress Runners, .htaccess Manager & Toolbox.
 *
 * @package HackersShikkhok\Core\LiteSpeed
 */

declare(strict_types=1);

namespace HackersShikkhok\Core\LiteSpeed;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class AdminViews {

    public static function render_styles(): void {
        ?>
        <style>
            .hs-ls-wrap { max-width: 1240px; margin: 18px 20px 40px 2px; font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; color: #0f172a; }
            .hs-ls-wrap * { box-sizing: border-box; }
            .hs-ls-hero { background: linear-gradient(135deg, #0b1120 0%, #172554 100%); color: #f8fafc; border-radius: 16px; padding: 20px 24px; margin-bottom: 18px; border: 1px solid rgba(56, 189, 248, 0.25); display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 16px; box-shadow: 0 12px 28px rgba(15, 23, 42, 0.14); }
            .hs-ls-brand { display: flex; align-items: center; gap: 12px; }
            .hs-ls-logo { width: 42px; height: 42px; border-radius: 12px; background: linear-gradient(135deg, #00f5d4, #2563eb); color: #050811; display: grid; place-items: center; font-weight: 900; font-size: 20px; box-shadow: 0 4px 14px rgba(0, 245, 212, 0.35); }
            .hs-ls-brand h1 { margin: 0; font-size: 20px; font-weight: 800; color: #ffffff; line-height: 1.2; }
            .hs-ls-brand p { margin: 3px 0 0; font-size: 12px; color: #94a3b8; }
            .hs-ls-hero-actions { display: flex; flex-wrap: wrap; align-items: center; gap: 10px; }
            .hs-ls-dropdown { position: relative; display: inline-block; }
            .hs-ls-dd-btn { background: rgba(255,255,255,0.1); color: #fff; border: 1px solid rgba(255,255,255,0.22); border-radius: 10px; padding: 9px 14px; font-size: 13px; font-weight: 700; cursor: pointer; display: inline-flex; align-items: center; gap: 6px; }
            .hs-ls-dd-btn:hover { background: rgba(255,255,255,0.18); }
            .hs-ls-dd-menu { display: none; position: absolute; right: 0; top: calc(100% + 6px); min-width: 245px; background: #ffffff; border: 1px solid #cbd5e1; border-radius: 12px; box-shadow: 0 18px 40px rgba(15,23,42,0.2); z-index: 9999; padding: 6px; }
            .hs-ls-dropdown.is-open .hs-ls-dd-menu { display: block; }
            .hs-ls-dd-item { display: flex; align-items: center; gap: 8px; width: 100%; padding: 8px 11px; border-radius: 8px; text-decoration: none; color: #1e293b; font-size: 13px; font-weight: 600; background: transparent; border: none; text-align: left; cursor: pointer; }
            .hs-ls-dd-item:hover { background: #eff6ff; color: #1d4ed8; }
            .hs-ls-dd-sep { height: 1px; background: #e2e8f0; margin: 5px 6px; }
            .hs-ls-purge-all-btn { background: linear-gradient(135deg, #dc2626, #e11d48); color: #fff; border: none; border-radius: 10px; padding: 9px 16px; font-size: 13px; font-weight: 800; cursor: pointer; text-decoration: none; display: inline-flex; align-items: center; gap: 6px; box-shadow: 0 6px 16px rgba(225, 29, 72, 0.32); }
            .hs-ls-purge-all-btn:hover { filter: brightness(1.08); color: #fff; }
            .hs-ls-nav-tabs { display: flex; flex-wrap: wrap; gap: 6px; margin-bottom: 16px; background: #fff; padding: 8px; border-radius: 12px; border: 1px solid #e2e8f0; }
            .hs-ls-nav-tab { padding: 8px 13px; border-radius: 8px; text-decoration: none; font-size: 13px; font-weight: 700; color: #475569; border: 1px solid transparent; transition: 0.15s; }
            .hs-ls-nav-tab:hover { background: #f1f5f9; color: #0f172a; }
            .hs-ls-nav-tab.is-active { background: #2563eb; color: #fff; box-shadow: 0 3px 10px rgba(37, 99, 235, 0.25); }
            .hs-ls-subtabs { display: flex; flex-wrap: wrap; gap: 6px; margin-bottom: 16px; border-bottom: 2px solid #e2e8f0; padding-bottom: 10px; }
            .hs-ls-subtab { padding: 7px 14px; border-radius: 9px; text-decoration: none; font-size: 12.5px; font-weight: 700; color: #475569; background: #f8fafc; border: 1px solid #e2e8f0; }
            .hs-ls-subtab.is-active { background: #0f172a; color: #00f5d4; border-color: #0f172a; }
            .hs-ls-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(230px, 1fr)); gap: 14px; margin-bottom: 18px; }
            .hs-ls-stat { background: #fff; border: 1px solid #e2e8f0; border-radius: 14px; padding: 16px 18px; box-shadow: 0 2px 8px rgba(15,23,42,0.03); }
            .hs-ls-stat-lbl { font-size: 11.5px; font-weight: 700; color: #64748b; text-transform: uppercase; letter-spacing: 0.4px; }
            .hs-ls-stat-val { font-size: 24px; font-weight: 900; color: #0f172a; margin: 4px 0; font-variant-numeric: tabular-nums; }
            .hs-ls-stat-sub { font-size: 12px; color: #64748b; }
            .hs-ls-card { background: #fff; border: 1px solid #e2e8f0; border-radius: 14px; padding: 20px 22px; margin-bottom: 18px; box-shadow: 0 2px 10px rgba(15,23,42,0.04); }
            .hs-ls-card h2 { margin: 0 0 14px; font-size: 16px; font-weight: 800; color: #0f172a; padding-bottom: 10px; border-bottom: 1px solid #f1f5f9; }
            .hs-ls-row { display: grid; grid-template-columns: 280px 1fr; gap: 16px; padding: 14px 0; border-bottom: 1px solid #f1f5f9; align-items: start; }
            .hs-ls-row:last-child { border-bottom: none; }
            .hs-ls-row-label strong { display: block; font-size: 13.5px; color: #0f172a; }
            .hs-ls-row-label small { display: block; font-size: 12px; color: #64748b; margin-top: 3px; line-height: 1.45; }
            .hs-ls-switch { position: relative; display: inline-flex; align-items: center; gap: 10px; cursor: pointer; }
            .hs-ls-switch input { width: 42px; height: 22px; appearance: none; background: #cbd5e1; border-radius: 999px; position: relative; cursor: pointer; transition: 0.2s; outline: none; border: none; }
            .hs-ls-switch input::after { content: ""; position: absolute; width: 16px; height: 16px; border-radius: 50%; background: #fff; top: 3px; left: 3px; transition: 0.2s; box-shadow: 0 1px 3px rgba(0,0,0,0.2); }
            .hs-ls-switch input:checked { background: #10b981; }
            .hs-ls-switch input:checked::after { left: 23px; }
            .hs-ls-input, .hs-ls-select, .hs-ls-textarea { width: 100%; max-width: 520px; padding: 8px 11px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 13px; background: #fff; color: #0f172a; }
            .hs-ls-textarea { min-height: 92px; font-family: ui-monospace, SFMono-Regular, monospace; font-size: 12px; }
            .hs-ls-purge-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(210px, 1fr)); gap: 10px; }
            .hs-ls-purge-tile { display: flex; flex-direction: column; justify-content: space-between; gap: 10px; padding: 14px; border-radius: 12px; border: 1px solid #e2e8f0; background: #f8fafc; }
            .hs-ls-purge-tile strong { font-size: 13px; color: #0f172a; }
            .hs-ls-purge-tile small { font-size: 11.5px; color: #64748b; }
            .hs-ls-btn { display: inline-flex; align-items: center; justify-content: center; gap: 6px; padding: 8px 14px; border-radius: 9px; font-size: 12.5px; font-weight: 700; cursor: pointer; text-decoration: none; border: 1px solid #cbd5e1; background: #fff; color: #0f172a; }
            .hs-ls-btn:hover { background: #f1f5f9; }
            .hs-ls-btn-primary { background: #2563eb; border-color: #2563eb; color: #fff; }
            .hs-ls-btn-primary:hover { background: #1d4ed8; color: #fff; }
            .hs-ls-btn-danger { background: #dc2626; border-color: #dc2626; color: #fff; }
            .hs-ls-btn-danger:hover { background: #b91c1c; color: #fff; }
            .hs-ls-toast { display: none; margin-bottom: 14px; padding: 12px 16px; border-radius: 10px; font-size: 13px; font-weight: 700; background: #ecfdf5; border: 1px solid #10b981; color: #065f46; }
            .hs-ls-toast.is-show { display: block; }
            .hs-ls-progress { height: 10px; border-radius: 999px; background: #e2e8f0; overflow: hidden; margin: 10px 0; }
            .hs-ls-progress-bar { height: 100%; width: 0%; background: linear-gradient(90deg, #0ea5e9, #10b981); transition: width 0.25s; }
            @media (max-width: 782px) { .hs-ls-row { grid-template-columns: 1fr; gap: 8px; } .hs-ls-wrap { margin: 12px 10px 30px 0; } }
        </style>
        <?php
    }

    public static function render_shell_start( string $active_page, string $title, string $subtitle ): void {
        self::render_styles();
        $pages = array(
            'hs-lscache'           => '📊 Dashboard',
            'hs-lscache-general'   => '⚙️ General',
            'hs-lscache-cache'     => '⚡ Cache',
            'hs-lscache-cdn'       => '🌐 CDN',
            'hs-lscache-img-optm'  => '🖼️ Image Optm',
            'hs-lscache-page-optm' => '🚀 Page Optm',
            'hs-lscache-db-optm'   => '🗄️ Database',
            'hs-lscache-crawler'     => '🕷️ Crawler',
            'hs-lscache-toolbox'     => '🧰 Toolbox',
            'hs-lscache-site-health' => '🛡️ Site Health',
        );
        $purge_url = static fn( string $type ): string => wp_nonce_url(
            admin_url( 'admin-post.php?action=hs_lscache_purge&purge_type=' . rawurlencode( $type ) ),
            'hs_lscache_purge_' . $type
        );
        $notice = isset( $_GET['hs_ls_msg'] ) ? sanitize_text_field( wp_unslash( (string) $_GET['hs_ls_msg'] ) ) : '';
        ?>
        <div class="hs-ls-wrap">
            <div class="hs-ls-hero">
                <div class="hs-ls-brand">
                    <div class="hs-ls-logo">⚡</div>
                    <div>
                        <h1>LiteSpeed Cache Engine — <?php echo esc_html( $title ); ?></h1>
                        <p><?php echo esc_html( $subtitle ); ?> · Native Zero-Third-Party Plugin Architecture (v<?php echo esc_html( HS_CORE_VERSION ); ?>)</p>
                    </div>
                </div>
                <div class="hs-ls-hero-actions">
                    <div class="hs-ls-dropdown" id="hs-ls-action-dropdown">
                        <button type="button" class="hs-ls-dd-btn" onclick="this.parentElement.classList.toggle('is-open')">
                            <span>⚡ LiteSpeed Actions &amp; Menu</span>
                            <span>▾</span>
                        </button>
                        <div class="hs-ls-dd-menu">
                            <button type="button" class="hs-ls-dd-item hs-ls-ajax-purge" data-purge="all">🔥 Purge All (Full Site)</button>
                            <button type="button" class="hs-ls-dd-item hs-ls-ajax-purge" data-purge="pages">🧹 Purge Page Cache</button>
                            <button type="button" class="hs-ls-dd-item hs-ls-ajax-purge" data-purge="cssjs">🎨 Purge Minified CSS/JS</button>
                            <button type="button" class="hs-ls-dd-item hs-ls-ajax-purge" data-purge="object">⚡ Purge Object &amp; Transients</button>
                            <button type="button" class="hs-ls-dd-item hs-ls-ajax-purge" data-purge="opcache">🚀 Purge PHP OPcache</button>
                            <button type="button" class="hs-ls-dd-item hs-ls-ajax-purge" data-purge="front">🏠 Purge Front Page</button>
                            <div class="hs-ls-dd-sep"></div>
                            <?php foreach ( $pages as $slug => $lbl ) : ?>
                                <a class="hs-ls-dd-item" href="<?php echo esc_url( admin_url( 'admin.php?page=' . $slug ) ); ?>"><?php echo esc_html( $lbl ); ?></a>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <a href="<?php echo esc_url( $purge_url( 'all' ) ); ?>" class="hs-ls-purge-all-btn hs-ls-ajax-purge" data-purge="all">
                        🔥 Purge All
                    </a>
                </div>
            </div>

            <div class="hs-ls-nav-tabs">
                <?php foreach ( $pages as $slug => $lbl ) : ?>
                    <a href="<?php echo esc_url( admin_url( 'admin.php?page=' . $slug ) ); ?>"
                       class="hs-ls-nav-tab <?php echo $active_page === $slug ? 'is-active' : ''; ?>">
                        <?php echo esc_html( $lbl ); ?>
                    </a>
                <?php endforeach; ?>
            </div>

            <div id="hs-ls-toast" class="hs-ls-toast <?php echo '' !== $notice ? 'is-show' : ''; ?>">
                <?php echo '' !== $notice ? '✅ ' . esc_html( $notice ) : ''; ?>
            </div>
        <?php
    }

    public static function render_shell_end(): void {
        $ajax_nonce = wp_create_nonce( 'hs_lscache_ajax_nonce' );
        ?>
        </div>
        <script>
        (function(){
            document.addEventListener('click', function(e){
                var dd = document.getElementById('hs-ls-action-dropdown');
                if (dd && !dd.contains(e.target)) dd.classList.remove('is-open');

                var btn = e.target.closest ? e.target.closest('.hs-ls-ajax-purge') : null;
                if (!btn) return;
                e.preventDefault();
                var pType = btn.getAttribute('data-purge') || 'all';
                var orig = btn.innerHTML;
                btn.style.opacity = '0.7';
                btn.innerHTML = '⏳ Purging...';
                var fd = new FormData();
                fd.append('action', 'hs_lscache_ajax_purge');
                fd.append('nonce', '<?php echo esc_js( $ajax_nonce ); ?>');
                fd.append('purge_type', pType);
                fetch(ajaxurl, { method: 'POST', body: fd })
                    .then(function(r){ return r.json(); })
                    .then(function(res){
                        btn.style.opacity = '1';
                        btn.innerHTML = orig;
                        if (dd) dd.classList.remove('is-open');
                        var toast = document.getElementById('hs-ls-toast');
                        if (toast) {
                            toast.textContent = (res && res.success ? '✅ ' : '⚠️ ') + (res && res.data && res.data.message ? res.data.message : 'Purge completed.');
                            toast.classList.add('is-show');
                        }
                    })
                    .catch(function(){
                        btn.style.opacity = '1';
                        btn.innerHTML = orig;
                    });
            });
        })();
        </script>
        <?php
    }

    private static function switch_row( string $key, string $label, string $desc, array $s ): void {
        $checked = ! empty( $s[ $key ] );
        ?>
        <div class="hs-ls-row">
            <div class="hs-ls-row-label">
                <strong><?php echo esc_html( $label ); ?></strong>
                <small><?php echo esc_html( $desc ); ?></small>
            </div>
            <div>
                <label class="hs-ls-switch">
                    <input type="checkbox" name="hs_ls[<?php echo esc_attr( $key ); ?>]" value="1" <?php checked( $checked ); ?> />
                    <span style="font-size:12px;font-weight:700;color:<?php echo $checked ? '#059669' : '#64748b'; ?>;">
                        <?php echo $checked ? 'ON' : 'OFF'; ?>
                    </span>
                </label>
            </div>
        </div>
        <?php
    }

    private static function number_row( string $key, string $label, string $desc, array $s, int $min = 0, int $max = 99999999 ): void {
        ?>
        <div class="hs-ls-row">
            <div class="hs-ls-row-label">
                <strong><?php echo esc_html( $label ); ?></strong>
                <small><?php echo esc_html( $desc ); ?></small>
            </div>
            <div>
                <input type="number" class="hs-ls-input" min="<?php echo (int) $min; ?>" max="<?php echo (int) $max; ?>"
                       name="hs_ls[<?php echo esc_attr( $key ); ?>]"
                       value="<?php echo esc_attr( (string) ( $s[ $key ] ?? 0 ) ); ?>" />
            </div>
        </div>
        <?php
    }

    private static function text_row( string $key, string $label, string $desc, array $s, string $placeholder = '', string $type = 'text' ): void {
        ?>
        <div class="hs-ls-row">
            <div class="hs-ls-row-label">
                <strong><?php echo esc_html( $label ); ?></strong>
                <small><?php echo esc_html( $desc ); ?></small>
            </div>
            <div>
                <input type="<?php echo esc_attr( $type ); ?>" class="hs-ls-input"
                       name="hs_ls[<?php echo esc_attr( $key ); ?>]"
                       value="<?php echo esc_attr( (string) ( $s[ $key ] ?? '' ) ); ?>"
                       placeholder="<?php echo esc_attr( $placeholder ); ?>" />
            </div>
        </div>
        <?php
    }

    private static function textarea_row( string $key, string $label, string $desc, array $s ): void {
        ?>
        <div class="hs-ls-row">
            <div class="hs-ls-row-label">
                <strong><?php echo esc_html( $label ); ?></strong>
                <small><?php echo esc_html( $desc ); ?></small>
            </div>
            <div>
                <textarea class="hs-ls-textarea" name="hs_ls[<?php echo esc_attr( $key ); ?>]"><?php echo esc_textarea( (string) ( $s[ $key ] ?? '' ) ); ?></textarea>
            </div>
        </div>
        <?php
    }

    private static function select_row( string $key, string $label, string $desc, array $options, array $s ): void {
        $val = (string) ( $s[ $key ] ?? '' );
        ?>
        <div class="hs-ls-row">
            <div class="hs-ls-row-label">
                <strong><?php echo esc_html( $label ); ?></strong>
                <small><?php echo esc_html( $desc ); ?></small>
            </div>
            <div>
                <select class="hs-ls-select" name="hs_ls[<?php echo esc_attr( $key ); ?>]">
                    <?php foreach ( $options as $opt_val => $opt_lbl ) : ?>
                        <option value="<?php echo esc_attr( $opt_val ); ?>" <?php selected( $val, $opt_val ); ?>><?php echo esc_html( $opt_lbl ); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        <?php
    }

    private static function form_open( string $section, string $redirect_page, string $subtab = '' ): void {
        ?>
        <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
            <input type="hidden" name="action" value="hs_lscache_save" />
            <input type="hidden" name="hs_ls_section" value="<?php echo esc_attr( $section ); ?>" />
            <input type="hidden" name="hs_ls_redirect" value="<?php echo esc_attr( $redirect_page ); ?>" />
            <input type="hidden" name="hs_ls_subtab" value="<?php echo esc_attr( $subtab ); ?>" />
            <?php wp_nonce_field( 'hs_lscache_save_' . $section ); ?>
        <?php
    }

    private static function form_close( string $label = '💾 Save Changes' ): void {
        ?>
            <div style="margin-top:16px;">
                <button type="submit" class="hs-ls-btn hs-ls-btn-primary"><?php echo esc_html( $label ); ?></button>
            </div>
        </form>
        <?php
    }

    // ------------------------------------------------------------------
    // 1. DASHBOARD
    // ------------------------------------------------------------------
    public static function render_dashboard(): void {
        $s          = Options::get_all();
        $stats      = CacheEngine::get_stats();
        $media      = MediaOptimizer::get_stats();
        $db         = DatabaseOptimizer::get_audit_counts();
        $crawl      = CrawlerEngine::get_state();
        $last_purge = get_option( 'hs_lscache_last_purge', array() );

        self::render_shell_start( 'hs-lscache', 'Dashboard', 'Real-Time Cache Telemetry, Granular Purge Controls & Core Web Vitals Overview' );
        ?>
        <div class="hs-ls-grid">
            <div class="hs-ls-stat">
                <div class="hs-ls-stat-lbl">Page Cache Status</div>
                <div class="hs-ls-stat-val" style="color:<?php echo ! empty( $s['enabled'] ) && ! empty( $s['cache_enabled'] ) ? '#059669' : '#dc2626'; ?>;">
                    <?php echo ! empty( $s['enabled'] ) && ! empty( $s['cache_enabled'] ) ? 'ACTIVE' : 'PAUSED'; ?>
                </div>
                <div class="hs-ls-stat-sub">
                    <?php echo (int) $stats['page_files']; ?> HTML Snapshots · <?php echo esc_html( (string) $stats['page_size_kb'] ); ?> KB
                </div>
            </div>
            <div class="hs-ls-stat">
                <div class="hs-ls-stat-lbl">Server Engine</div>
                <div class="hs-ls-stat-val" style="font-size:18px;margin:8px 0;">
                    <?php echo $stats['litespeed_server'] ? '⚡ LiteSpeed / OLS' : '🚀 Native Disk Engine'; ?>
                </div>
                <div class="hs-ls-stat-sub">
                    Dir Writable: <?php echo $stats['cache_writable'] ? '✅ Yes' : '❌ Check Perms'; ?> ·
                    OPcache: <?php echo $stats['opcache_enabled'] ? esc_html( $stats['opcache_hit_rate'] . '%' ) : 'N/A'; ?>
                </div>
            </div>
            <div class="hs-ls-stat">
                <div class="hs-ls-stat-lbl">Image WebP Optm</div>
                <div class="hs-ls-stat-val"><?php echo (int) $media['optimized']; ?> / <?php echo (int) $media['total_images']; ?></div>
                <div class="hs-ls-stat-sub">Saved <?php echo esc_html( (string) $media['saved_kb'] ); ?> KB locally (GD/Imagick)</div>
            </div>
            <div class="hs-ls-stat">
                <div class="hs-ls-stat-lbl">Database Bloat</div>
                <div class="hs-ls-stat-val"><?php echo (int) ( ( $db['revisions'] ?? 0 ) + ( $db['auto_drafts'] ?? 0 ) + ( $db['expired_transients'] ?? 0 ) ); ?> items</div>
                <div class="hs-ls-stat-sub">Transients: <?php echo (int) ( $stats['transients_count'] ?? 0 ); ?> · Overhead: <?php echo esc_html( (string) ( $db['overhead_kb'] ?? 0 ) ); ?> KB</div>
            </div>
        </div>

        <div class="hs-ls-card">
            <h2>🔥 Instant Granular Purge Center</h2>
            <p style="color:#64748b;font-size:13px;margin:0 0 14px;">
                Last Full Purge: <strong><?php echo esc_html( (string) ( $last_purge['time'] ?? 'Never' ) ); ?></strong>
                <?php if ( ! empty( $last_purge['reason'] ) ) : ?> (<?php echo esc_html( (string) $last_purge['reason'] ); ?>)<?php endif; ?>
            </p>
            <div class="hs-ls-purge-grid">
                <div class="hs-ls-purge-tile">
                    <div><strong>🔥 Purge All</strong><br><small>Clears Page Cache, CSS/JS, Object, Transients, OPcache &amp; Cloudflare.</small></div>
                    <button type="button" class="hs-ls-btn hs-ls-btn-danger hs-ls-ajax-purge" data-purge="all">Purge All Now</button>
                </div>
                <div class="hs-ls-purge-tile">
                    <div><strong>🧹 Purge Page Cache</strong><br><small><?php echo (int) $stats['page_files']; ?> cached desktop/mobile pages (<?php echo esc_html( (string) $stats['page_size_kb'] ); ?> KB).</small></div>
                    <button type="button" class="hs-ls-btn hs-ls-ajax-purge" data-purge="pages">Purge Pages</button>
                </div>
                <div class="hs-ls-purge-tile">
                    <div><strong>🎨 Purge CSS/JS Cache</strong><br><small><?php echo (int) $stats['asset_files']; ?> minified/combined bundles (<?php echo esc_html( (string) $stats['asset_size_kb'] ); ?> KB).</small></div>
                    <button type="button" class="hs-ls-btn hs-ls-ajax-purge" data-purge="cssjs">Purge CSS/JS</button>
                </div>
                <div class="hs-ls-purge-tile">
                    <div><strong>⚡ Object &amp; Transients</strong><br><small><?php echo (int) $stats['transients_count']; ?> active transients &amp; WP object cache.</small></div>
                    <button type="button" class="hs-ls-btn hs-ls-ajax-purge" data-purge="object">Purge Object</button>
                </div>
                <div class="hs-ls-purge-tile">
                    <div><strong>🚀 PHP OPcache</strong><br><small>Flushes compiled PHP opcode memory safely.</small></div>
                    <button type="button" class="hs-ls-btn hs-ls-ajax-purge" data-purge="opcache">Reset OPcache</button>
                </div>
                <div class="hs-ls-purge-tile">
                    <div><strong>🏠 Front Page &amp; Crawler</strong><br><small>Last Crawl: <?php echo esc_html( (string) ( $crawl['last_run'] ?? 'Never' ) ); ?></small></div>
                    <button type="button" class="hs-ls-btn hs-ls-ajax-purge" data-purge="front">Purge Home</button>
                </div>
            </div>
        </div>
        <?php
        self::render_shell_end();
    }

    // ------------------------------------------------------------------
    // 2. GENERAL
    // ------------------------------------------------------------------
    public static function render_general(): void {
        $s = Options::get_all();
        self::render_shell_start( 'hs-lscache-general', 'General Settings', 'Master Cache Engine, Server Detection Mode & Debug Headers' );
        echo '<div class="hs-ls-card"><h2>General Cache Controls</h2>';
        self::form_open( 'general', 'hs-lscache-general' );
        self::switch_row( 'enabled', 'Enable Native LiteSpeed Cache Engine', 'Master switch controlling Page Cache, Optimizers, and Browser Cache.', $s );
        self::select_row( 'server_mode', 'Cache Engine Mode', 'Auto uses LiteSpeed headers when on LiteSpeed/OpenLiteSpeed AND fast PHP Disk Cache fallback on Apache/Nginx.', array(
            'auto'              => 'Auto-Detect (LiteSpeed Headers + Native PHP Disk Cache)',
            'litespeed_headers' => 'LiteSpeed Server Headers Only (X-LiteSpeed-Cache-Control)',
            'native_disk'       => 'Native High-Speed Disk Cache Only (Apache / Nginx / cPanel)',
        ), $s );
        self::switch_row( 'guest_mode', 'Guest Optimization Mode', 'Prioritizes cached response & lean asset delivery for first-time unauthenticated visitors.', $s );
        self::switch_row( 'debug_headers', 'Send X-HS-Cache Diagnostic Headers', 'Outputs X-HS-Cache: HIT | MISS | BYPASS response headers for easy DevTools testing.', $s );
        self::switch_row( 'purge_notice', 'Show Purge Feedback Notifications', 'Displays admin toast confirmations whenever caches are cleared.', $s );
        self::switch_row( 'auto_upgrade_sync', 'Auto-Sync Rules on Core Update', 'Automatically clears stale cache fragments when theme or core plugin updates.', $s );
        self::form_close();
        echo '</div>';
        self::render_shell_end();
    }

    // ------------------------------------------------------------------
    // 3. CACHE (8 SUB-TABS)
    // ------------------------------------------------------------------
    public static function render_cache(): void {
        $s      = Options::get_all();
        $sub    = isset( $_GET['subtab'] ) ? sanitize_key( wp_unslash( (string) $_GET['subtab'] ) ) : 'cache';
        $subtabs = array(
            'cache'    => 'Cache',
            'ttl'      => 'TTL',
            'purge'    => 'Purge',
            'excludes' => 'Excludes',
            'esi'      => 'ESI / Vary',
            'object'   => 'Object',
            'browser'  => 'Browser & .htaccess',
            'advanced' => 'Advanced',
        );
        if ( ! isset( $subtabs[ $sub ] ) ) {
            $sub = 'cache';
        }
        self::render_shell_start( 'hs-lscache-cache', 'Cache Settings', 'Page Cache, TTL, Auto-Purge Rules, Excludes, Object Cache, Browser Cache & Mobile Vary' );
        ?>
        <div class="hs-ls-subtabs">
            <?php foreach ( $subtabs as $k => $lbl ) : ?>
                <a class="hs-ls-subtab <?php echo $sub === $k ? 'is-active' : ''; ?>"
                   href="<?php echo esc_url( admin_url( 'admin.php?page=hs-lscache-cache&subtab=' . $k ) ); ?>">
                    <?php echo esc_html( $lbl ); ?>
                </a>
            <?php endforeach; ?>
        </div>
        <div class="hs-ls-card">
        <?php
        if ( 'cache' === $sub ) {
            echo '<h2>Page Cache Controls</h2>';
            self::form_open( 'cache_main', 'hs-lscache-cache', 'cache' );
            self::switch_row( 'cache_enabled', 'Enable Page Cache', 'Serves ultra-fast cached HTML pages to visitors.', $s );
            self::switch_row( 'cache_logged_in', 'Cache Logged-in Users (Private)', 'Keep OFF if logged-in users see live wallet balance, notifications, and private dashboard widgets.', $s );
            self::switch_row( 'cache_commenters', 'Cache Commenters', 'Caches pages for users who recently left a comment.', $s );
            self::switch_row( 'cache_rest', 'Cache REST API GET Requests', 'Caches public GET endpoints under /wp-json/.', $s );
            self::switch_row( 'cache_login', 'Cache Login Page', 'Caches wp-login.php for faster login rendering.', $s );
            self::switch_row( 'cache_mobile', 'Separate Mobile Cache Bucket', 'Essential for HackersShikkhok dual Desktop/Mobile card layouts so mobile & desktop HTML never mix.', $s );
            self::textarea_row( 'cache_mobile_agents', 'Mobile User-Agent Patterns', 'One pattern per line to detect mobile devices.', $s );
            self::textarea_row( 'cache_qs_drop', 'Drop Tracking Query Strings', 'Strips utm_*, fbclid, gclid from cache key so marketing links hit the same cached page.', $s );
            self::form_close();
        } elseif ( 'ttl' === $sub ) {
            echo '<h2>Cache Time-to-Live (Seconds)</h2>';
            self::form_open( 'cache_ttl', 'hs-lscache-cache', 'ttl' );
            self::number_row( 'ttl_public', 'Default Public Cache TTL', 'Default: 604800 seconds (7 days).', $s, 30, 31536000 );
            self::number_row( 'ttl_private', 'Default Private Cache TTL', 'Default: 1800 seconds (30 minutes).', $s, 30, 86400 );
            self::number_row( 'ttl_front', 'Default Front Page TTL', 'Default: 604800 seconds.', $s, 30, 31536000 );
            self::number_row( 'ttl_feed', 'Default Feed TTL', 'RSS/Atom feed TTL in seconds.', $s, 30, 31536000 );
            self::number_row( 'ttl_rest', 'Default REST API TTL', 'REST GET cache duration in seconds.', $s, 30, 604800 );
            self::number_row( 'ttl_status', '404 / Error Page TTL', 'Default: 3600 seconds.', $s, 30, 604800 );
            self::form_close();
        } elseif ( 'purge' === $sub ) {
            echo '<h2>Auto-Purge Rules on Publish / Update</h2>';
            self::form_open( 'cache_purge', 'hs-lscache-cache', 'purge' );
            self::switch_row( 'purge_on_upgrade', 'Purge All On Upgrade', 'Automatically purges everything when plugins, themes, or WordPress core update.', $s );
            self::switch_row( 'purge_stale', 'Serve Stale While Rebuilding', 'Serves slightly expired cache for 5 minutes while regenerating in background.', $s );
            self::switch_row( 'purge_rule_front', 'Purge Front Page', 'Purges homepage when any post is published or updated.', $s );
            self::switch_row( 'purge_rule_home', 'Purge Posts Home Page', 'Purges dedicated blog posts page.', $s );
            self::switch_row( 'purge_rule_pages', 'Purge All Pages on Post Save', 'Purges entire disk page cache on any publish (aggressive).', $s );
            self::switch_row( 'purge_rule_author', 'Purge Author Archive', 'Purges author profile posts archive.', $s );
            self::switch_row( 'purge_rule_pt_archive', 'Purge Post Type Archive', 'Purges CPT archive (e.g. /tools/, /academy/).', $s );
            self::switch_row( 'purge_rule_term', 'Purge Category & Tag Archives', 'Purges matching categories/tags when a post changes.', $s );
            self::textarea_row( 'scheduled_purge_urls', 'Scheduled Purge URLs', 'One URL per line for daily scheduled purge.', $s );
            self::text_row( 'scheduled_purge_time', 'Scheduled Purge Time (HH:MM)', '24-hour format (e.g. 03:30). Leave empty to disable.', $s, '03:30' );
            self::form_close();
        } elseif ( 'excludes' === $sub ) {
            echo '<h2>Cache Exclusion Rules</h2>';
            self::form_open( 'cache_excludes', 'hs-lscache-cache', 'excludes' );
            self::textarea_row( 'exclude_uris', 'Do Not Cache URIs', 'One path or wildcard per line (e.g. /dashboard/).', $s );
            self::textarea_row( 'exclude_qs', 'Do Not Cache Query Strings', 'Query keys that bypass cache (one per line).', $s );
            self::text_row( 'exclude_cats', 'Do Not Cache Category IDs', 'Comma-separated Category Term IDs.', $s, '12,18' );
            self::text_row( 'exclude_tags', 'Do Not Cache Tag IDs', 'Comma-separated Tag Term IDs.', $s, '4,9' );
            self::textarea_row( 'exclude_cookies', 'Do Not Cache Cookies', 'Cookie name prefixes that bypass cache (one per line).', $s );
            self::textarea_row( 'exclude_user_agents', 'Do Not Cache User Agents', 'One pattern per line.', $s );
            self::text_row( 'exclude_roles', 'Do Not Cache User Roles', 'Comma-separated roles (e.g. administrator,editor).', $s, 'administrator' );
            self::form_close();
        } elseif ( 'esi' === $sub ) {
            echo '<h2>Dynamic Fragments &amp; Vary Rules</h2>';
            self::form_open( 'cache_esi', 'hs-lscache-cache', 'esi' );
            self::switch_row( 'vary_dark_mode', 'Vary Cache by Light/Dark Theme Cookie', 'Separates cached snapshots for hs_theme=dark and hs_theme=light visitors.', $s );
            self::switch_row( 'esi_nonce_refresh', 'Dynamic Nonce & Preview Protection', 'Always bypasses cache for Draft Previews (?hs_preview=draft) and admin editors.', $s );
            self::form_close();
        } elseif ( 'object' === $sub ) {
            echo '<h2>Object &amp; Transient Cache</h2>';
            self::form_open( 'cache_object', 'hs-lscache-cache', 'object' );
            self::switch_row( 'object_enabled', 'Enable Fragment & Query Transient Cache', 'Caches expensive WordPress queries & leaderboards via WP Transients/Object Cache.', $s );
            self::switch_row( 'object_admin', 'Cache WP-Admin Object Queries', 'Experimental; keep OFF unless high admin traffic.', $s );
            self::number_row( 'object_ttl', 'Default Object Cache TTL (Seconds)', 'Recommended: 300–1800 seconds.', $s, 30, 86400 );
            self::textarea_row( 'object_bypass_groups', 'Do Not Cache Groups', 'Object cache groups excluded from caching.', $s );
            self::form_close();
        } elseif ( 'browser' === $sub ) {
            $has_hta = Optimizer::has_htaccess_rules();
            echo '<h2>Browser Cache, GZIP &amp; .htaccess Rules</h2>';
            self::form_open( 'cache_browser', 'hs-lscache-cache', 'browser' );
            self::switch_row( 'browser_cache_enabled', 'Send Cache-Control Browser Headers', 'Instructs visitor browsers to cache HTML/static files smoothly.', $s );
            self::number_row( 'browser_cache_ttl', 'Static Asset Browser Cache TTL (Seconds)', 'Default: 31557600 (1 Year).', $s, 60, 31557600 );
            self::switch_row( 'gzip_compression', 'Include GZIP / Deflate Rules in .htaccess', 'Compresses HTML, CSS, JS, JSON, and SVG payloads.', $s );
            self::form_close();
            ?>
            <hr style="margin:22px 0;border:none;border-top:1px solid #e2e8f0;" />
            <h3 style="margin:0 0 8px;">.htaccess Browser Cache &amp; LiteSpeed Rules (Status: <?php echo $has_hta ? '<span style="color:#059669;">Active in .htaccess</span>' : '<span style="color:#d97706;">Not Applied Yet</span>'; ?>)</h3>
            <pre style="background:#0f172a;color:#e2e8f0;padding:14px;border-radius:10px;overflow:auto;font-size:12px;"><?php echo esc_html( Optimizer::get_recommended_htaccess_rules() ); ?></pre>
            <div style="display:flex;gap:10px;flex-wrap:wrap;margin-top:10px;">
                <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
                    <input type="hidden" name="action" value="hs_lscache_htaccess" />
                    <input type="hidden" name="op" value="write" />
                    <?php wp_nonce_field( 'hs_lscache_htaccess_action' ); ?>
                    <button type="submit" class="hs-ls-btn hs-ls-btn-primary">✍️ Write Rules to .htaccess (With Auto Backup)</button>
                </form>
                <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
                    <input type="hidden" name="action" value="hs_lscache_htaccess" />
                    <input type="hidden" name="op" value="remove" />
                    <?php wp_nonce_field( 'hs_lscache_htaccess_action' ); ?>
                    <button type="submit" class="hs-ls-btn">🗑️ Remove Rules from .htaccess</button>
                </form>
            </div>
            <?php
        } else {
            echo '<h2>Advanced Cache Tweaks</h2>';
            self::form_open( 'cache_advanced', 'hs-lscache-cache', 'advanced' );
            self::switch_row( 'instant_click', 'Instant Click (Hover Prefetch)', 'Preloads internal links on hover/touchstart for instant page navigation.', $s );
            self::switch_row( 'drop_qs_enabled', 'Normalize Tracking Query Strings', 'Normalizes utm_*, fbclid, gclid parameters to maximize cache hit ratio.', $s );
            self::form_close();
        }
        echo '</div>';
        self::render_shell_end();
    }

    // ------------------------------------------------------------------
    // 4. CDN
    // ------------------------------------------------------------------
    public static function render_cdn(): void {
        $s = Options::get_all();
        self::render_shell_start( 'hs-lscache-cdn', 'CDN & Cloudflare', 'Static Asset CDN Rewriting & Native Cloudflare Purge Integration' );
        echo '<div class="hs-ls-card"><h2>CDN Static Asset Mapping &amp; Cloudflare API</h2>';
        self::form_open( 'cdn', 'hs-lscache-cdn' );
        self::switch_row( 'cdn_enabled', 'Enable CDN URL Rewriting', 'Rewrites local wp-content/wp-includes static assets to your CDN domain.', $s );
        self::text_row( 'cdn_url', 'CDN URL', 'Example: https://cdn.hackersshikkhok.com (no trailing slash).', $s, 'https://cdn.hackersshikkhok.com', 'url' );
        self::textarea_row( 'cdn_orig_urls', 'Original URLs to Replace', 'Leave blank to use site Home URL.', $s );
        self::textarea_row( 'cdn_inc_dirs', 'Included Directories', 'Directories mapped to CDN (one per line).', $s );
        self::textarea_row( 'cdn_inc_exts', 'Included File Extensions', 'File types served via CDN (one per line).', $s );
        self::textarea_row( 'cdn_exclude_paths', 'Exclude Paths', 'Paths excluded from CDN rewriting (one per line).', $s );
        echo '<hr style="margin:18px 0;border:none;border-top:1px solid #e2e8f0;"><h2>Cloudflare Native API</h2>';
        self::switch_row( 'cf_enabled', 'Enable Cloudflare Integration', 'Enables direct Cloudflare zone purge from WordPress.', $s );
        self::text_row( 'cf_email', 'Cloudflare Email (Blank if using API Token)', 'Leave blank if entering a scoped Bearer API Token below.', $s, 'admin@hackersshikkhok.com', 'email' );
        self::text_row( 'cf_api_key', 'Cloudflare API Token / Global Key', 'Stored securely in WordPress options.', $s, '', 'password' );
        self::text_row( 'cf_zone_id', 'Cloudflare Zone ID', '32-character Zone ID from Cloudflare dashboard.', $s );
        self::switch_row( 'cf_auto_purge', 'Auto-Purge Cloudflare on Purge All', 'Automatically clears Cloudflare whenever you click Purge All.', $s );
        self::form_close();
        ?>
        <div style="margin-top:14px;">
            <button type="button" class="hs-ls-btn hs-ls-ajax-purge" data-purge="cloudflare">☁️ Test &amp; Purge Cloudflare Cache Now</button>
        </div>
        <?php
        echo '</div>';
        self::render_shell_end();
    }

    // ------------------------------------------------------------------
    // 5. IMAGE OPTIMIZATION
    // ------------------------------------------------------------------
    public static function render_img_optm(): void {
        $s          = Options::get_all();
        $media      = MediaOptimizer::get_stats();
        $ajax_nonce = wp_create_nonce( 'hs_lscache_ajax_nonce' );

        self::render_shell_start( 'hs-lscache-img-optm', 'Image Optimization', 'Local Server-Side GD/Imagick WebP Conversion, EXIF Stripping & Lazy Load' );
        ?>
        <div class="hs-ls-grid">
            <div class="hs-ls-stat">
                <div class="hs-ls-stat-lbl">Server WebP Support</div>
                <div class="hs-ls-stat-val" style="font-size:19px;color:<?php echo $media['supports_webp'] ? '#059669' : '#dc2626'; ?>;">
                    <?php echo $media['supports_webp'] ? '✅ GD/Imagick Ready' : '❌ WebP Unavailable'; ?>
                </div>
                <div class="hs-ls-stat-sub">100% Local Processing (Zero External Cloud Fees)</div>
            </div>
            <div class="hs-ls-stat">
                <div class="hs-ls-stat-lbl">Media Library Progress</div>
                <div class="hs-ls-stat-val" id="hs-img-opt-count"><?php echo (int) $media['optimized']; ?> / <?php echo (int) $media['total_images']; ?></div>
                <div class="hs-ls-stat-sub">Pending: <span id="hs-img-pending"><?php echo (int) $media['pending']; ?></span> images</div>
            </div>
            <div class="hs-ls-stat">
                <div class="hs-ls-stat-lbl">Disk Space Saved</div>
                <div class="hs-ls-stat-val" id="hs-img-saved"><?php echo esc_html( (string) $media['saved_kb'] ); ?> KB</div>
                <div class="hs-ls-stat-sub">Served via .webp to supporting browsers</div>
            </div>
        </div>

        <div class="hs-ls-card">
            <h2>Bulk Optimize Existing Media Library</h2>
            <p style="font-size:13px;color:#64748b;margin:0 0 12px;">Converts existing JPEG/PNG uploads and thumbnails into compressed <code>.webp</code> siblings safely in batches.</p>
            <div class="hs-ls-progress"><div class="hs-ls-progress-bar" id="hs-img-progress-bar" style="width:<?php echo $media['total_images'] > 0 ? round( ( $media['optimized'] / max( 1, $media['total_images'] ) ) * 100 ) : 100; ?>%;"></div></div>
            <button type="button" id="hs-img-run-batch" class="hs-ls-btn hs-ls-btn-primary">🖼️ Optimize Pending Images Now</button>
            <span id="hs-img-batch-status" style="margin-left:10px;font-size:12.5px;font-weight:700;color:#475569;"></span>
        </div>

        <div class="hs-ls-card">
            <h2>Image Optimization Settings</h2>
            <?php
            self::form_open( 'img_optm', 'hs-lscache-img-optm' );
            self::switch_row( 'img_webp_upload', 'Auto-Generate WebP on Upload', 'Automatically creates .webp versions whenever an image is uploaded.', $s );
            self::switch_row( 'img_webp_serve', 'Serve WebP Automatically to Supported Browsers', 'Rewrites upload img src to .webp when sibling exists and browser sends image/webp.', $s );
            self::switch_row( 'img_strip_exif', 'Strip EXIF / Camera Metadata', 'Removes GPS/camera metadata for smaller files and user privacy.', $s );
            self::number_row( 'img_quality', 'WebP Compression Quality (50–98)', 'Recommended: 80–85 for crisp thumbnails & high savings.', $s, 50, 98 );
            self::switch_row( 'img_lazy_load', 'Lazy Load Below-the-Fold Images', 'Adds loading="lazy" and decoding="async" automatically.', $s );
            self::switch_row( 'img_lcp_priority', 'LCP Priority on Hero Image', 'Adds fetchpriority="high" to the first visible image on the page.', $s );
            self::form_close();
            ?>
        </div>
        <script>
        (function(){
            var btn = document.getElementById('hs-img-run-batch');
            var statusEl = document.getElementById('hs-img-batch-status');
            if (!btn) return;
            function step() {
                var fd = new FormData();
                fd.append('action', 'hs_lscache_ajax_img_batch');
                fd.append('nonce', '<?php echo esc_js( $ajax_nonce ); ?>');
                fetch(ajaxurl, { method: 'POST', body: fd })
                    .then(function(r){ return r.json(); })
                    .then(function(res){
                        if (!res || !res.success) { btn.disabled = false; return; }
                        var d = res.data;
                        var cnt = document.getElementById('hs-img-opt-count');
                        var pend = document.getElementById('hs-img-pending');
                        var saved = document.getElementById('hs-img-saved');
                        var bar = document.getElementById('hs-img-progress-bar');
                        if (cnt) cnt.textContent = d.stats.optimized + ' / ' + d.stats.total_images;
                        if (pend) pend.textContent = d.stats.pending;
                        if (saved) saved.textContent = d.stats.saved_kb + ' KB';
                        if (bar && d.stats.total_images > 0) bar.style.width = Math.round((d.stats.optimized / d.stats.total_images) * 100) + '%';
                        statusEl.textContent = 'Processed batch (' + d.batch.processed + ' converted). Remaining: ' + d.stats.pending;
                        if (d.stats.pending > 0 && d.batch.processed > 0) {
                            setTimeout(step, 250);
                        } else {
                            btn.disabled = false;
                            statusEl.textContent = '✅ All media optimization complete!';
                        }
                    })
                    .catch(function(){ btn.disabled = false; });
            }
            btn.addEventListener('click', function(){
                btn.disabled = true;
                statusEl.textContent = 'Running WebP optimizer...';
                step();
            });
        })();
        </script>
        <?php
        self::render_shell_end();
    }

    // ------------------------------------------------------------------
    // 6. PAGE OPTIMIZATION (CSS, JS, HTML, MEDIA, TUNING)
    // ------------------------------------------------------------------
    public static function render_page_optm(): void {
        $s       = Options::get_all();
        $sub     = isset( $_GET['subtab'] ) ? sanitize_key( wp_unslash( (string) $_GET['subtab'] ) ) : 'css';
        $subtabs = array(
            'css'    => 'CSS Settings',
            'js'     => 'JS Settings',
            'html'   => 'HTML & Hints',
            'media'  => 'Media Settings',
            'tuning' => 'Tuning / Excludes',
        );
        if ( ! isset( $subtabs[ $sub ] ) ) {
            $sub = 'css';
        }
        self::render_shell_start( 'hs-lscache-page-optm', 'Page Optimization', 'CSS/JS Minify & Combine, JS Defer/Delay Execution, HTML Minify & Resource Hints' );
        ?>
        <div class="hs-ls-subtabs">
            <?php foreach ( $subtabs as $k => $lbl ) : ?>
                <a class="hs-ls-subtab <?php echo $sub === $k ? 'is-active' : ''; ?>"
                   href="<?php echo esc_url( admin_url( 'admin.php?page=hs-lscache-page-optm&subtab=' . $k ) ); ?>">
                    <?php echo esc_html( $lbl ); ?>
                </a>
            <?php endforeach; ?>
        </div>
        <div class="hs-ls-card">
        <?php
        if ( 'css' === $sub ) {
            echo '<h2>CSS Optimization</h2>';
            self::form_open( 'page_optm_css', 'hs-lscache-page-optm', 'css' );
            self::switch_row( 'css_minify', 'CSS Minify', 'Strips comments and extra whitespace from local theme/plugin CSS files.', $s );
            self::switch_row( 'css_combine', 'CSS Combine', 'Bundles multiple local stylesheets into a single minified CSS file.', $s );
            self::select_row( 'css_font_display', 'Font Display Optimization', 'Prevents invisible text flash (FOIT) on custom web fonts.', array(
                'swap'     => 'Swap (Recommended)',
                'optional' => 'Optional',
                'fallback' => 'Fallback',
                'block'    => 'Block',
                'default'  => 'Default (Unmodified)',
            ), $s );
            self::textarea_row( 'css_excludes', 'CSS Excludes (Handles or Path substrings)', 'One per line.', $s );
            self::form_close();
        } elseif ( 'js' === $sub ) {
            echo '<h2>JavaScript Optimization</h2>';
            self::form_open( 'page_optm_js', 'hs-lscache-page-optm', 'js' );
            self::switch_row( 'js_minify', 'JS Minify', 'Minifies local JS scripts into cached .min.js files.', $s );
            self::switch_row( 'js_defer', 'Load JS Deferred', 'Adds defer attribute so scripts do not block HTML rendering.', $s );
            self::switch_row( 'js_delay', 'Delay JS Execution Until User Interaction', 'Loads non-critical external/plugin scripts on first scroll, click, touch, or keypress.', $s );
            self::textarea_row( 'js_excludes', 'JS Excludes (Handles / Substrings)', 'Scripts excluded from minification & defer.', $s );
            self::textarea_row( 'js_delay_excludes', 'JS Delay Excludes', 'Critical UI scripts that must execute immediately without delay.', $s );
            self::form_close();
        } elseif ( 'html' === $sub ) {
            echo '<h2>HTML Optimization &amp; Resource Hints</h2>';
            self::form_open( 'page_optm_html', 'hs-lscache-page-optm', 'html' );
            self::switch_row( 'html_minify', 'HTML Minify', 'Safely minifies HTML output while preserving pre, code, script, and style blocks.', $s );
            self::switch_row( 'remove_qs_static', 'Remove ?ver= Query Strings', 'Strips version query parameters from static CSS/JS URLs.', $s );
            self::switch_row( 'disable_emojis', 'Disable WordPress Emoji Bloat', 'Removes extra wp-emoji-release.min.js HTTP request on all pages.', $s );
            self::textarea_row( 'preconnect_urls', 'Preconnect Origins', 'One origin URL per line (e.g. https://fonts.googleapis.com).', $s );
            self::textarea_row( 'dns_prefetch', 'DNS Prefetch Domains', 'One domain per line (e.g. //fonts.gstatic.com).', $s );
            self::form_close();
        } elseif ( 'media' === $sub ) {
            echo '<h2>Media Lazy Loading</h2>';
            self::form_open( 'page_optm_media', 'hs-lscache-page-optm', 'media' );
            self::switch_row( 'img_lazy_load', 'Lazy Load Images', 'Defers offscreen images with loading="lazy".', $s );
            self::switch_row( 'media_lazy_iframes', 'Lazy Load Iframes (YouTube / Embeds)', 'Adds loading="lazy" to embedded video & sandbox iframes.', $s );
            self::switch_row( 'img_lcp_priority', 'Boost First Hero Image (fetchpriority="high")', 'Improves Largest Contentful Paint (LCP) Core Web Vital score.', $s );
            self::form_close();
        } else {
            echo '<h2>Optimization Excludes &amp; Tuning</h2>';
            self::form_open( 'page_optm_tuning', 'hs-lscache-page-optm', 'tuning' );
            self::textarea_row( 'optm_exclude_uris', 'Do Not Optimize URIs', 'One path per line where CSS/JS/HTML optimization should be skipped.', $s );
            self::text_row( 'optm_exclude_roles', 'Exclude User Roles from Optimization', 'Comma-separated roles (e.g. administrator).', $s, 'administrator' );
            self::form_close();
        }
        echo '</div>';
        self::render_shell_end();
    }

    // ------------------------------------------------------------------
    // 7. DATABASE OPTIMIZER
    // ------------------------------------------------------------------
    public static function render_db_optm(): void {
        $s  = Options::get_all();
        $db = DatabaseOptimizer::get_audit_counts();
        self::render_shell_start( 'hs-lscache-db-optm', 'Database Optimizer', 'Inspect Post Revisions, Drafts, Spam Comments, Transients, Orphaned Meta & Optimize Tables' );

        $actions = array(
            'all'                => array( '🔥 Clean All & Optimize Tables', 'Runs every safe cleanup below and optimizes all WordPress tables.', (int) ( ( $db['revisions'] ?? 0 ) + ( $db['auto_drafts'] ?? 0 ) + ( $db['trashed_posts'] ?? 0 ) + ( $db['spam_comments'] ?? 0 ) + ( $db['expired_transients'] ?? 0 ) ) . ' total' ),
            'revisions'          => array( '📝 Post Revisions', 'Old post edit revisions stored in wp_posts.', (int) ( $db['revisions'] ?? 0 ) . ' rows' ),
            'auto_drafts'        => array( '📄 Auto Drafts', 'Abandoned auto-draft posts.', (int) ( $db['auto_drafts'] ?? 0 ) . ' rows' ),
            'trashed_posts'      => array( '🗑️ Trashed Posts', 'Posts sitting in Trash.', (int) ( $db['trashed_posts'] ?? 0 ) . ' rows' ),
            'spam_comments'      => array( '🚫 Spam Comments', 'Spam comments waiting in DB.', (int) ( $db['spam_comments'] ?? 0 ) . ' rows' ),
            'trashed_comments'   => array( '🗑️ Trashed Comments', 'Comments sitting in Trash.', (int) ( $db['trashed_comments'] ?? 0 ) . ' rows' ),
            'trackbacks'         => array( '🔗 Trackbacks & Pingbacks', 'Legacy pingback/trackback rows.', (int) ( $db['trackbacks'] ?? 0 ) . ' rows' ),
            'expired_transients' => array( '⏱️ Expired Transients', 'Expired temporary cache rows.', (int) ( $db['expired_transients'] ?? 0 ) . ' rows' ),
            'all_transients'     => array( '⚡ All Transients', 'All transient cache rows in wp_options.', (int) ( $db['all_transients'] ?? 0 ) . ' rows' ),
            'orphan_postmeta'    => array( '🧩 Orphaned Post Meta', 'Metadata belonging to deleted posts.', (int) ( $db['orphan_postmeta'] ?? 0 ) . ' rows' ),
            'orphan_commentmeta' => array( '💬 Orphaned Comment Meta', 'Metadata belonging to deleted comments.', (int) ( $db['orphan_commentmeta'] ?? 0 ) . ' rows' ),
            'optimize_tables'    => array( '🛠️ Optimize DB Tables', 'Runs OPTIMIZE TABLE across WordPress tables.', esc_html( (string) ( $db['overhead_kb'] ?? 0 ) ) . ' KB free' ),
        );
        ?>
        <div class="hs-ls-card">
            <h2>Database Cleanup &amp; Table Optimization</h2>
            <div class="hs-ls-purge-grid">
                <?php foreach ( $actions as $type => list( $lbl, $desc, $badge ) ) :
                    $url = wp_nonce_url( admin_url( 'admin-post.php?action=hs_lscache_db_clean&clean_type=' . $type ), 'hs_lscache_db_' . $type );
                ?>
                    <div class="hs-ls-purge-tile">
                        <div>
                            <div style="display:flex;justify-content:space-between;align-items:center;gap:6px;">
                                <strong><?php echo esc_html( $lbl ); ?></strong>
                                <span style="font-size:11px;font-weight:800;padding:2px 7px;border-radius:999px;background:#e0f2fe;color:#0369a1;"><?php echo esc_html( $badge ); ?></span>
                            </div>
                            <small><?php echo esc_html( $desc ); ?></small>
                        </div>
                        <a href="<?php echo esc_url( $url ); ?>" class="hs-ls-btn <?php echo 'all' === $type ? 'hs-ls-btn-danger' : ''; ?>">
                            <?php echo 'all' === $type ? 'Clean All Now' : 'Clean'; ?>
                        </a>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="hs-ls-card">
            <h2>DB Optimization Settings</h2>
            <?php
            self::form_open( 'db_settings', 'hs-lscache-db-optm' );
            self::number_row( 'db_revisions_max', 'Revisions Max Number to Keep', 'Caps WordPress post revisions per article (-1 = unlimited, 10 recommended).', $s, -1, 100 );
            self::switch_row( 'db_auto_clean_transients', 'Daily Expired Transients Cleanup', 'Automatically prunes expired transients via WordPress daily cron.', $s );
            self::form_close();
            ?>
        </div>
        <?php
        self::render_shell_end();
    }

    // ------------------------------------------------------------------
    // 8. CRAWLER / CACHE WARMER
    // ------------------------------------------------------------------
    public static function render_crawler(): void {
        $s          = Options::get_all();
        $state      = CrawlerEngine::get_state();
        $ajax_nonce = wp_create_nonce( 'hs_lscache_ajax_nonce' );
        self::render_shell_start( 'hs-lscache-crawler', 'Cache Crawler', 'Automated Sitemap Warmer for Desktop & Mobile Cache Snapshots' );
        ?>
        <div class="hs-ls-card">
            <h2>Live Cache Crawler Runner</h2>
            <p style="font-size:13px;color:#64748b;margin:0 0 12px;">
                Last Crawl: <strong><?php echo esc_html( (string) ( $state['last_run'] ?? 'Never' ) ); ?></strong> ·
                Warmed Snapshots: <strong><?php echo (int) ( $state['last_count'] ?? 0 ); ?></strong>
            </p>
            <div class="hs-ls-progress"><div class="hs-ls-progress-bar" id="hs-crawl-bar"></div></div>
            <button type="button" id="hs-crawl-start" class="hs-ls-btn hs-ls-btn-primary">🕷️ Run Crawler Now (Warm Site Cache)</button>
            <span id="hs-crawl-status" style="margin-left:10px;font-size:12.5px;font-weight:700;color:#475569;"></span>
            <div id="hs-crawl-log" style="margin-top:14px;max-height:240px;overflow:auto;font-family:monospace;font-size:12px;background:#0b1120;color:#e2e8f0;padding:12px;border-radius:10px;display:none;"></div>
        </div>

        <div class="hs-ls-card">
            <h2>Crawler Settings</h2>
            <?php
            self::form_open( 'crawler', 'hs-lscache-crawler' );
            self::switch_row( 'crawler_enabled', 'Enable Scheduled Auto-Crawler', 'Automatically warms sitemap URLs in the background via WP Cron.', $s );
            self::select_row( 'crawler_interval', 'Crawl Interval', 'How often scheduled warming runs.', array(
                'hourly'     => 'Hourly',
                'twicedaily' => 'Twice Daily',
                'daily'      => 'Daily',
            ), $s );
            self::number_row( 'crawler_limit', 'Max URLs Per Run', 'Maximum sitemap/post URLs warmed per run.', $s, 5, 500 );
            self::number_row( 'crawler_delay_ms', 'Delay Between Requests (ms)', 'Throttle delay to keep server CPU usage low.', $s, 0, 5000 );
            self::switch_row( 'crawler_mobile', 'Crawl Mobile Cache Variant Too', 'Warms both Desktop and Mobile HTML snapshots when Separate Mobile Cache is ON.', $s );
            self::text_row( 'crawler_sitemap', 'Custom Sitemap XML URL', 'Leave blank to auto-use /sitemap.xml and published posts.', $s, home_url( '/sitemap.xml' ), 'url' );
            self::form_close();
            ?>
        </div>
        <script>
        (function(){
            var btn = document.getElementById('hs-crawl-start');
            var logEl = document.getElementById('hs-crawl-log');
            var statusEl = document.getElementById('hs-crawl-status');
            var bar = document.getElementById('hs-crawl-bar');
            if (!btn) return;
            btn.addEventListener('click', function(){
                btn.disabled = true;
                logEl.style.display = 'block';
                logEl.innerHTML = 'Collecting URLs from sitemap...<br>';
                statusEl.textContent = 'Starting crawler...';
                var fd = new FormData();
                fd.append('action', 'hs_lscache_ajax_crawl_urls');
                fd.append('nonce', '<?php echo esc_js( $ajax_nonce ); ?>');
                fetch(ajaxurl, { method: 'POST', body: fd })
                    .then(function(r){ return r.json(); })
                    .then(function(res){
                        if (!res || !res.success || !res.data.urls || !res.data.urls.length) {
                            statusEl.textContent = 'No URLs found.';
                            btn.disabled = false;
                            return;
                        }
                        var urls = res.data.urls;
                        var idx = 0, chunk = 4;
                        function nextBatch() {
                            if (idx >= urls.length) {
                                bar.style.width = '100%';
                                statusEl.textContent = '✅ Crawled ' + urls.length + ' URLs!';
                                btn.disabled = false;
                                return;
                            }
                            var slice = urls.slice(idx, idx + chunk);
                            var bfd = new FormData();
                            bfd.append('action', 'hs_lscache_ajax_crawl_step');
                            bfd.append('nonce', '<?php echo esc_js( $ajax_nonce ); ?>');
                            bfd.append('urls', JSON.stringify(slice));
                            fetch(ajaxurl, { method: 'POST', body: bfd })
                                .then(function(r){ return r.json(); })
                                .then(function(sr){
                                    if (sr && sr.success && sr.data.results) {
                                        sr.data.results.forEach(function(item){
                                            var line = document.createElement('div');
                                            line.textContent = '[' + item.device.toUpperCase() + '] HTTP ' + item.code + ' (' + item.status + ', ' + item.ms + 'ms) — ' + item.url;
                                            logEl.appendChild(line);
                                        });
                                        logEl.scrollTop = logEl.scrollHeight;
                                    }
                                    idx += slice.length;
                                    bar.style.width = Math.min(100, Math.round((idx / urls.length) * 100)) + '%';
                                    statusEl.textContent = 'Warming ' + Math.min(idx, urls.length) + ' / ' + urls.length + ' URLs...';
                                    nextBatch();
                                })
                                .catch(function(){ btn.disabled = false; });
                        }
                        nextBatch();
                    })
                    .catch(function(){ btn.disabled = false; });
            });
        })();
        </script>
        <?php
        self::render_shell_end();
    }

    // ------------------------------------------------------------------
    // 9. TOOLBOX (PURGE BY URL/CAT, HEARTBEAT, IMPORT/EXPORT, LOGS, REPORT)
    // ------------------------------------------------------------------
    public static function render_toolbox(): void {
        $s       = Options::get_all();
        $sub     = isset( $_GET['subtab'] ) ? sanitize_key( wp_unslash( (string) $_GET['subtab'] ) ) : 'purge';
        $subtabs = array(
            'purge'         => 'Purge by URL / Scope',
            'heartbeat'     => 'Heartbeat Control',
            'import_export' => 'Import / Export / Reset',
            'logs'          => 'Debug Log',
            'report'        => 'Environment Report',
        );
        if ( ! isset( $subtabs[ $sub ] ) ) {
            $sub = 'purge';
        }
        self::render_shell_start( 'hs-lscache-toolbox', 'Toolbox', 'Selective URL/Category Purge, Heartbeat Control, JSON Backup & Environment Report' );
        ?>
        <div class="hs-ls-subtabs">
            <?php foreach ( $subtabs as $k => $lbl ) : ?>
                <a class="hs-ls-subtab <?php echo $sub === $k ? 'is-active' : ''; ?>"
                   href="<?php echo esc_url( admin_url( 'admin.php?page=hs-lscache-toolbox&subtab=' . $k ) ); ?>">
                    <?php echo esc_html( $lbl ); ?>
                </a>
            <?php endforeach; ?>
        </div>
        <div class="hs-ls-card">
        <?php
        if ( 'purge' === $sub ) {
            $cats = get_categories( array( 'hide_empty' => false ) );
            ?>
            <h2>Selective Purge by URL, Category or Post Type</h2>
            <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="margin-bottom:20px;">
                <input type="hidden" name="action" value="hs_lscache_toolbox" />
                <input type="hidden" name="tb_op" value="purge_urls" />
                <?php wp_nonce_field( 'hs_lscache_toolbox_action' ); ?>
                <div class="hs-ls-row">
                    <div class="hs-ls-row-label"><strong>Purge Specific URLs</strong><small>Paste one full URL or path per line.</small></div>
                    <div><textarea class="hs-ls-textarea" name="urls" placeholder="<?php echo esc_attr( home_url( '/sample-post/' ) ); ?>"></textarea></div>
                </div>
                <button type="submit" class="hs-ls-btn hs-ls-btn-primary">🧹 Purge Listed URLs</button>
            </form>
            <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
                <input type="hidden" name="action" value="hs_lscache_toolbox" />
                <input type="hidden" name="tb_op" value="purge_scope" />
                <?php wp_nonce_field( 'hs_lscache_toolbox_action' ); ?>
                <div class="hs-ls-row">
                    <div class="hs-ls-row-label"><strong>Purge by Category</strong><small>Purges the category archive and its recent post caches.</small></div>
                    <div style="display:flex;gap:8px;flex-wrap:wrap;">
                        <select name="cat_id" class="hs-ls-select" style="max-width:300px;">
                            <option value="">-- Select Category --</option>
                            <?php foreach ( $cats as $c ) : ?>
                                <option value="<?php echo (int) $c->term_id; ?>"><?php echo esc_html( $c->name . ' (' . $c->count . ')' ); ?></option>
                            <?php endforeach; ?>
                        </select>
                        <button type="submit" class="hs-ls-btn">Purge Category</button>
                    </div>
                </div>
            </form>
            <?php
        } elseif ( 'heartbeat' === $sub ) {
            echo '<h2>WordPress Heartbeat API Control</h2>';
            self::form_open( 'toolbox_heartbeat', 'hs-lscache-toolbox', 'heartbeat' );
            $hb_opts = array( 'default' => 'Default (WordPress Standard)', 'interval' => 'Custom Interval', 'disable' => 'Disable Completely' );
            self::select_row( 'heartbeat_admin', 'WP-Admin Dashboard Heartbeat', 'Controls admin-ajax.php heartbeat in wp-admin.', $hb_opts, $s );
            self::number_row( 'heartbeat_admin_ttl', 'WP-Admin Heartbeat Interval (Seconds)', 'Used when Custom Interval is selected (15–300).', $s, 15, 300 );
            self::select_row( 'heartbeat_editor', 'Post Editor Heartbeat', 'Controls autosave/post-locking heartbeat in editor.', $hb_opts, $s );
            self::number_row( 'heartbeat_editor_ttl', 'Post Editor Heartbeat Interval (Seconds)', '15–300 seconds.', $s, 15, 300 );
            self::select_row( 'heartbeat_frontend', 'Frontend Heartbeat', 'Recommended: Disable on frontend to save server CPU.', $hb_opts, $s );
            self::number_row( 'heartbeat_frontend_ttl', 'Frontend Heartbeat Interval (Seconds)', '15–300 seconds.', $s, 15, 300 );
            self::switch_row( 'debug_log_enabled', 'Enable Purge & Diagnostic Log', 'Records recent purge/crawler/DB events in Toolbox Debug Log.', $s );
            self::form_close();
        } elseif ( 'import_export' === $sub ) {
            ?>
            <h2>Export, Import &amp; Reset Settings</h2>
            <p style="font-size:13px;color:#64748b;">Copy your JSON configuration below or paste an exported JSON payload to restore all LiteSpeed Cache settings.</p>
            <textarea class="hs-ls-textarea" style="min-height:170px;max-width:100%;" readonly><?php echo esc_textarea( Options::export_json() ); ?></textarea>
            <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="margin-top:16px;">
                <input type="hidden" name="action" value="hs_lscache_toolbox" />
                <input type="hidden" name="tb_op" value="import_json" />
                <?php wp_nonce_field( 'hs_lscache_toolbox_action' ); ?>
                <textarea class="hs-ls-textarea" style="max-width:100%;" name="json_payload" placeholder="Paste JSON configuration here to import..."></textarea>
                <div style="display:flex;gap:10px;margin-top:10px;flex-wrap:wrap;">
                    <button type="submit" class="hs-ls-btn hs-ls-btn-primary">⬆️ Import JSON Settings</button>
                </div>
            </form>
            <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="margin-top:14px;">
                <input type="hidden" name="action" value="hs_lscache_toolbox" />
                <input type="hidden" name="tb_op" value="reset_defaults" />
                <?php wp_nonce_field( 'hs_lscache_toolbox_action' ); ?>
                <button type="submit" class="hs-ls-btn hs-ls-btn-danger">♻️ Reset All LiteSpeed Cache Settings to Defaults</button>
            </form>
            <?php
        } elseif ( 'logs' === $sub ) {
            $logs = Logger::get_all();
            ?>
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px;">
                <h2 style="margin:0;border:none;padding:0;">Recent Cache &amp; Purge Log (Max 100 entries)</h2>
                <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
                    <input type="hidden" name="action" value="hs_lscache_toolbox" />
                    <input type="hidden" name="tb_op" value="clear_logs" />
                    <?php wp_nonce_field( 'hs_lscache_toolbox_action' ); ?>
                    <button type="submit" class="hs-ls-btn">🧹 Clear Log</button>
                </form>
            </div>
            <div style="background:#0b1120;color:#e2e8f0;padding:14px;border-radius:10px;max-height:360px;overflow:auto;font-family:monospace;font-size:12px;">
                <?php if ( empty( $logs ) ) : ?>
                    <div style="color:#94a3b8;">No events logged yet.</div>
                <?php else : foreach ( $logs as $entry ) : ?>
                    <div style="padding:4px 0;border-bottom:1px solid rgba(255,255,255,0.06);">
                        <span style="color:#38bdf8;">[<?php echo esc_html( (string) ( $entry['time'] ?? '' ) ); ?>]</span>
                        <span style="color:#00f5d4;font-weight:700;">[<?php echo esc_html( (string) ( $entry['category'] ?? '' ) ); ?>]</span>
                        <?php echo esc_html( (string) ( $entry['message'] ?? '' ) ); ?>
                        <span style="color:#94a3b8;">(by <?php echo esc_html( (string) ( $entry['user'] ?? 'system' ) ); ?>)</span>
                    </div>
                <?php endforeach; endif; ?>
            </div>
            <?php
        } else {
            $stats = CacheEngine::get_stats();
            ?>
            <h2>System Environment Report</h2>
            <table class="widefat striped" style="max-width:760px;">
                <tbody>
                    <tr><th>Core Engine Version</th><td><?php echo esc_html( HS_CORE_VERSION ); ?></td></tr>
                    <tr><th>PHP Version</th><td><?php echo esc_html( PHP_VERSION ); ?></td></tr>
                    <tr><th>Server Software</th><td><?php echo esc_html( isset( $_SERVER['SERVER_SOFTWARE'] ) ? (string) $_SERVER['SERVER_SOFTWARE'] : 'Unknown' ); ?></td></tr>
                    <tr><th>LiteSpeed SAPI Detected</th><td><?php echo $stats['litespeed_server'] ? '✅ Yes' : 'No (Using Native PHP Disk Cache)'; ?></td></tr>
                    <tr><th>Cache Directory</th><td><code><?php echo esc_html( CacheEngine::get_cache_root() ); ?></code> (<?php echo $stats['cache_writable'] ? '✅ Writable' : '❌ Not Writable'; ?>)</td></tr>
                    <tr><th>OPcache Extension</th><td><?php echo $stats['opcache_enabled'] ? '✅ Enabled (' . esc_html( (string) $stats['opcache_hit_rate'] ) . '% hit rate)' : 'Disabled'; ?></td></tr>
                    <tr><th>WebP Support (GD / Imagick)</th><td><?php echo MediaOptimizer::supports_webp() ? '✅ Supported' : '❌ Missing'; ?></td></tr>
                    <tr><th>External Object Cache</th><td><?php echo $stats['ext_object_cache'] ? '✅ Active (Redis/Memcached)' : 'Default WP Database Transients'; ?></td></tr>
                    <tr><th>.htaccess Rules</th><td><?php echo Optimizer::has_htaccess_rules() ? '✅ Active' : 'Not written'; ?></td></tr>
                </tbody>
            </table>
            <?php
        }
        echo '</div>';
        self::render_shell_end();
    }
}
