<?php
/**
 * AllContentCommandHub - Unified All-CPT Content & Autopilot Pipeline Command Center
 *
 * Solves WordPress core `edit.php` (Posts -> All Posts) silo fragmentation by unifying every
 * editorial, tutorial, review, price, tech news, course, resource, video, lab, challenge, notice,
 * and Q&A CPT into one high-speed filterable admin table with 1-click Publish/Draft/Trash/
 * Thumbnail Regen, Bulk Actions, Duplicate Q&A Consolidation, and Live Autopilot Telemetry.
 */

declare(strict_types=1);

namespace HackersShikkhok\Theme\Admin;

use HackersShikkhok\Theme\Modules\AI\AutopilotRegistry;
use HackersShikkhok\Theme\Modules\AI\AutopilotScheduler;
use HackersShikkhok\Theme\Modules\AI\VisualAssetFactory;
use HackersShikkhok\Theme\Modules\SEO\GlobalTechnicalSeoEngine;
use HackersShikkhok\Theme\Modules\SEO\MultilingualSitemapEngine;
use WP_Post;
use WP_Term;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class AllContentCommandHub {

    public const PAGE_SLUG = 'hs-all-content';

    /**
     * Authoritative list of editorial & community CPTs surfaced in the unified grid.
     * Excludes 2,024 `tools` inventory (managed in `hs-tools-publisher`).
     *
     * @return array<string,array{label:string,icon:string,color:string}>
     */
    public static function get_content_cpts(): array {
        return array(
            'post'               => array( 'label' => 'Articles (post)', 'icon' => '📝', 'color' => '#38bdf8' ),
            'tutorials'          => array( 'label' => 'Tutorials', 'icon' => '📘', 'color' => '#3b82f6' ),
            'cyber'              => array( 'label' => 'Cyber Guides', 'icon' => '🛡️', 'color' => '#10b981' ),
            'troubleshooting'    => array( 'label' => 'Troubleshooting', 'icon' => '🔧', 'color' => '#f59e0b' ),
            'code'               => array( 'label' => 'Code Library', 'icon' => '💻', 'color' => '#06b6d4' ),
            'projects'           => array( 'label' => 'Projects', 'icon' => '🚀', 'color' => '#8b5cf6' ),
            'tech_news'          => array( 'label' => 'Tech News', 'icon' => '📰', 'color' => '#f97316' ),
            'device_review'      => array( 'label' => 'Device Reviews', 'icon' => '📱', 'color' => '#ec4899' ),
            'device_price'       => array( 'label' => 'BD Device Prices', 'icon' => '🏷️', 'color' => '#10b981' ),
            'hs_resource'        => array( 'label' => 'Resources & Kits', 'icon' => '📦', 'color' => '#14b8a6' ),
            'hs_video'           => array( 'label' => 'Video Briefings', 'icon' => '🎬', 'color' => '#ef4444' ),
            'hs_cyber_lab'       => array( 'label' => 'Cyber Labs', 'icon' => '🧪', 'color' => '#00f5d4' ),
            'hs_course'          => array( 'label' => 'Academy Courses', 'icon' => '🎓', 'color' => '#a78bfa' ),
            'hs_question'        => array( 'label' => 'Q&A Forum', 'icon' => '💬', 'color' => '#6366f1' ),
            'hs_elite_challenge' => array( 'label' => 'CTF Challenges', 'icon' => '🏆', 'color' => '#eab308' ),
            'hs_notice'          => array( 'label' => 'Notices', 'icon' => '📢', 'color' => '#facc15' ),
        );
    }

    public static function register(): void {
        add_action( 'admin_menu', array( self::class, 'register_menu' ), 12 );
        add_action( 'admin_notices', array( self::class, 'render_edit_php_jump_bar' ) );
        add_action( 'wp_ajax_hs_hub_item_action', array( self::class, 'ajax_item_action' ) );
        add_action( 'wp_ajax_hs_hub_bulk_action', array( self::class, 'ajax_bulk_action' ) );
    }

    public static function register_menu(): void {
        add_submenu_page(
            'hs-theme-settings',
            __( 'All Platform Content Hub', 'hackersshikkhok-theme' ),
            __( '📰 All Platform Content', 'hackersshikkhok-theme' ),
            'manage_options',
            self::PAGE_SLUG,
            array( self::class, 'render_screen' )
        );
    }

    /**
     * Show a slim dark command bar on WP core `edit.php` so admins immediately see why
     * CPT articles live under their respective CPT menus & the unified Command Hub.
     */
    public static function render_edit_php_jump_bar(): void {
        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }
        $screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
        if ( ! $screen || 'edit' !== $screen->base ) {
            return;
        }

        $counts = self::get_cpt_matrix_counts();
        $total_pub = 0;
        $total_pen = 0;
        foreach ( $counts as $row ) {
            $total_pub += (int) $row['publish'];
            $total_pen += (int) $row['pending'];
        }
        $hub_url = admin_url( 'admin.php?page=' . self::PAGE_SLUG );
        ?>
        <div class="notice" style="background:#0b1120;border:1px solid #00f5d4;border-left:4px solid #00f5d4;color:#e2e8f0;padding:10px 14px;border-radius:8px;margin:12px 0;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:10px;">
            <div style="font-size:12.5px;">
                <strong style="color:#00f5d4;">HackersShikkhok Unified Command:</strong>
                <span>Autopilot &amp; CPT articles span <strong><?php echo count( $counts ); ?></strong> custom post types (<strong><?php echo number_format( $total_pub ); ?></strong> Published, <strong><?php echo number_format( $total_pen ); ?></strong> Pending Review).</span>
            </div>
            <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;">
                <a href="<?php echo esc_url( $hub_url ); ?>" style="background:#00f5d4;color:#050811;padding:5px 12px;border-radius:6px;font-weight:700;text-decoration:none;font-size:12px;">📰 Open All Content Hub</a>
                <a href="<?php echo esc_url( add_query_arg( array( 'status' => 'pending' ), $hub_url ) ); ?>" style="background:#1e293b;color:#fbbf24;padding:5px 10px;border-radius:6px;font-weight:600;text-decoration:none;font-size:12px;">⏳ Pending Queue (<?php echo number_format( $total_pen ); ?>)</a>
                <a href="<?php echo esc_url( admin_url( 'admin.php?page=hs-autopilot-bots' ) ); ?>" style="background:#1e293b;color:#38bdf8;padding:5px 10px;border-radius:6px;font-weight:600;text-decoration:none;font-size:12px;">🤖 Autopilots</a>
            </div>
        </div>
        <?php
    }

    /**
     * Collect live SQL status counts + missing thumbnail / low quality alerts across all content CPTs.
     *
     * @return array<string,array<string,mixed>>
     */
    public static function get_cpt_matrix_counts(): array {
        global $wpdb;
        $cpts = self::get_content_cpts();
        $keys = array_keys( $cpts );
        $ph   = implode( ',', array_fill( 0, count( $keys ), '%s' ) );

        $rows = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT post_type, post_status, COUNT(ID) AS cnt
                 FROM {$wpdb->posts}
                 WHERE post_type IN ({$ph})
                   AND post_status IN ('publish','pending','draft','future')
                 GROUP BY post_type, post_status",
                ...$keys
            ),
            ARRAY_A
        );

        $matrix = array();
        foreach ( $cpts as $cpt => $meta ) {
            $matrix[ $cpt ] = array(
                'label'   => $meta['label'],
                'icon'    => $meta['icon'],
                'color'   => $meta['color'],
                'publish' => 0,
                'pending' => 0,
                'draft'   => 0,
                'future'  => 0,
                'total'   => 0,
            );
        }

        foreach ( (array) $rows as $r ) {
            $pt  = (string) ( $r['post_type'] ?? '' );
            $st  = (string) ( $r['post_status'] ?? '' );
            $cnt = (int) ( $r['cnt'] ?? 0 );
            if ( isset( $matrix[ $pt ], $matrix[ $pt ][ $st ] ) ) {
                $matrix[ $pt ][ $st ] = $cnt;
                $matrix[ $pt ]['total'] += $cnt;
            }
        }

        return $matrix;
    }

    /**
     * Collect global health alerts (missing thumbnails, low quality scores, uncategorized, deprecated Q&A CPT).
     *
     * @return array<string,int>
     */
    public static function get_health_alerts(): array {
        global $wpdb;
        $keys = array_keys( self::get_content_cpts() );
        $ph   = implode( ',', array_fill( 0, count( $keys ), '%s' ) );

        $missing_thumb = (int) $wpdb->get_var(
            $wpdb->prepare(
                "SELECT COUNT(p.ID) FROM {$wpdb->posts} p
                 LEFT JOIN {$wpdb->postmeta} pt ON p.ID = pt.post_id AND pt.meta_key = '_thumbnail_id' AND pt.meta_value <> '' AND pt.meta_value <> '0'
                 WHERE p.post_type IN ({$ph}) AND p.post_status IN ('publish','pending') AND pt.meta_id IS NULL",
                ...$keys
            )
        );

        $low_quality = (int) $wpdb->get_var(
            $wpdb->prepare(
                "SELECT COUNT(p.ID) FROM {$wpdb->posts} p
                 INNER JOIN {$wpdb->postmeta} qm ON p.ID = qm.post_id AND qm.meta_key = '_hs_quality_score'
                 WHERE p.post_type IN ({$ph}) AND p.post_status IN ('publish','pending','draft') AND CAST(qm.meta_value AS UNSIGNED) > 0 AND CAST(qm.meta_value AS UNSIGNED) < 80",
                ...$keys
            )
        );

        $legacy_tech_q = (int) $wpdb->get_var(
            "SELECT COUNT(ID) FROM {$wpdb->posts} WHERE post_type = 'hs_tech_question' AND post_status IN ('publish','pending','draft','future')"
        );

        $ai_generated = (int) $wpdb->get_var(
            $wpdb->prepare(
                "SELECT COUNT(DISTINCT p.ID) FROM {$wpdb->posts} p
                 INNER JOIN {$wpdb->postmeta} am ON p.ID = am.post_id AND am.meta_key = '_hs_ai_generated' AND am.meta_value = '1'
                 WHERE p.post_type IN ({$ph}) AND p.post_status IN ('publish','pending','draft','future')",
                ...$keys
            )
        );

        return array(
            'missing_thumb' => $missing_thumb,
            'low_quality'   => $low_quality,
            'legacy_tech_q' => $legacy_tech_q,
            'ai_generated'  => $ai_generated,
        );
    }

    public static function render_screen(): void {
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( esc_html__( 'Unauthorized access.', 'hackersshikkhok-theme' ) );
        }

        $cpts        = self::get_content_cpts();
        $matrix      = self::get_cpt_matrix_counts();
        $alerts      = self::get_health_alerts();
        $filter_cpt  = isset( $_GET['cpt'] ) ? sanitize_key( (string) wp_unslash( $_GET['cpt'] ) ) : 'all';
        $filter_stat = isset( $_GET['status'] ) ? sanitize_key( (string) wp_unslash( $_GET['status'] ) ) : 'all';
        $filter_src  = isset( $_GET['source'] ) ? sanitize_key( (string) wp_unslash( $_GET['source'] ) ) : 'all';
        $filter_thmb = isset( $_GET['thumb'] ) ? sanitize_key( (string) wp_unslash( $_GET['thumb'] ) ) : 'all';
        $filter_qual = isset( $_GET['quality'] ) ? sanitize_key( (string) wp_unslash( $_GET['quality'] ) ) : 'all';
        $search_q    = isset( $_GET['s'] ) ? sanitize_text_field( (string) wp_unslash( $_GET['s'] ) ) : '';
        $paged       = max( 1, (int) ( $_GET['paged'] ?? 1 ) );
        $per_page    = 25;

        if ( 'all' !== $filter_cpt && ! isset( $cpts[ $filter_cpt ] ) && 'hs_tech_question' !== $filter_cpt ) {
            $filter_cpt = 'all';
        }

        $query_types = ( 'all' === $filter_cpt ) ? array_keys( $cpts ) : array( $filter_cpt );
        $query_stats = ( 'all' === $filter_stat ) ? array( 'publish', 'pending', 'draft', 'future' ) : array( $filter_stat );

        $args = array(
            'post_type'      => $query_types,
            'post_status'    => $query_stats,
            'posts_per_page' => $per_page,
            'paged'          => $paged,
            'orderby'        => 'date',
            'order'          => 'DESC',
        );

        if ( '' !== $search_q ) {
            $args['s'] = $search_q;
        }

        $meta_query = array();
        if ( 'ai' === $filter_src ) {
            $meta_query[] = array( 'key' => '_hs_ai_generated', 'value' => '1', 'compare' => '=' );
        } elseif ( 'human' === $filter_src ) {
            $meta_query[] = array( 'key' => '_hs_ai_generated', 'compare' => 'NOT EXISTS' );
        }

        if ( 'missing' === $filter_thmb ) {
            $meta_query[] = array( 'key' => '_thumbnail_id', 'compare' => 'NOT EXISTS' );
        } elseif ( 'ok' === $filter_thmb ) {
            $meta_query[] = array( 'key' => '_thumbnail_id', 'compare' => 'EXISTS' );
        }

        if ( 'low' === $filter_qual ) {
            $meta_query[] = array( 'key' => '_hs_quality_score', 'value' => 80, 'type' => 'NUMERIC', 'compare' => '<' );
        } elseif ( 'high' === $filter_qual ) {
            $meta_query[] = array( 'key' => '_hs_quality_score', 'value' => 85, 'type' => 'NUMERIC', 'compare' => '>=' );
        }

        if ( ! empty( $meta_query ) ) {
            if ( count( $meta_query ) > 1 ) {
                $meta_query['relation'] = 'AND';
            }
            $args['meta_query'] = $meta_query;
        }

        $q           = new \WP_Query( $args );
        $total_found = (int) $q->found_posts;
        $total_pages = max( 1, (int) $q->max_num_pages );
        $base_url    = admin_url( 'admin.php?page=' . self::PAGE_SLUG );
        $nonce       = wp_create_nonce( 'hs_hub_cmd_nonce' );
        $bot_nonce   = wp_create_nonce( 'hs_bot_admin_nonce' );

        $total_pub_all = array_sum( array_column( $matrix, 'publish' ) );
        $total_pen_all = array_sum( array_column( $matrix, 'pending' ) );
        $total_dft_all = array_sum( array_column( $matrix, 'draft' ) );

        $bots_cfg   = class_exists( AutopilotScheduler::class ) ? AutopilotScheduler::get_all_bot_configs() : array();
        $profiles   = class_exists( AutopilotRegistry::class ) ? AutopilotRegistry::get_bot_profiles() : array();
        $last_diag  = get_option( 'hs_autopilot_last_diag_v5', array() );
        ?>
        <div class="wrap hs-hub-wrap" style="max-width:1360px;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,sans-serif;">

            <!-- Header Hero -->
            <div style="background:linear-gradient(135deg,#050811 0%,#0b1120 100%);border:1px solid #00f5d4;border-radius:16px;padding:22px 24px;color:#e2e8f0;margin-bottom:18px;">
                <div style="display:flex;justify-content:space-between;align-items:flex-start;flex-wrap:wrap;gap:14px;">
                    <div>
                        <span style="display:inline-block;padding:3px 10px;border-radius:999px;background:rgba(0,245,212,0.14);color:#00f5d4;font-size:11px;font-weight:800;letter-spacing:.05em;margin-bottom:6px;">UNIFIED EDITORIAL &amp; CPT COMMAND HUB</span>
                        <h1 style="color:#ffffff;margin:0 0 6px;font-size:24px;font-weight:800;">📰 All Platform Content Command Hub</h1>
                        <p style="color:#94a3b8;margin:0;font-size:13px;">
                            Every article, tutorial, cyber guide, code snippet, tech news brief, device review, BD price sheet, video briefing, lab, resource, and forum Q&amp;A in one unified workspace.
                        </p>
                    </div>
                    <div style="display:flex;gap:8px;flex-wrap:wrap;">
                        <a href="<?php echo esc_url( admin_url( 'admin.php?page=hs-autopilot-bots' ) ); ?>" class="button" style="background:#00f5d4;border-color:#00f5d4;color:#050811;font-weight:700;">🤖 Manage Autopilots</a>
                        <a href="<?php echo esc_url( admin_url( 'admin.php?page=hs-tools-publisher' ) ); ?>" class="button" style="background:#1e293b;border-color:#334155;color:#a78bfa;font-weight:600;">🧰 Tools Inventory</a>
                        <a href="<?php echo esc_url( admin_url( 'admin.php?page=hs-search-console-sitemaps' ) ); ?>" class="button" style="background:#1e293b;border-color:#334155;color:#38bdf8;font-weight:600;">📡 Sitemaps &amp; GSC</a>
                    </div>
                </div>

                <!-- Summary Telemetry Cards -->
                <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:10px;margin-top:16px;font-variant-numeric:tabular-nums;">
                    <div style="background:#050811;border:1px solid #1e293b;border-radius:10px;padding:12px;">
                        <span style="display:block;font-size:11px;color:#94a3b8;">Published Content CPTs</span>
                        <strong style="font-size:20px;color:#10b981;"><?php echo number_format( $total_pub_all ); ?></strong>
                    </div>
                    <div style="background:#050811;border:1px solid <?php echo $total_pen_all > 0 ? '#f59e0b' : '#1e293b'; ?>;border-radius:10px;padding:12px;">
                        <span style="display:block;font-size:11px;color:#94a3b8;">Pending AdSense Review</span>
                        <strong style="font-size:20px;color:#fbbf24;"><?php echo number_format( $total_pen_all ); ?></strong>
                    </div>
                    <div style="background:#050811;border:1px solid #1e293b;border-radius:10px;padding:12px;">
                        <span style="display:block;font-size:11px;color:#94a3b8;">Drafts &amp; Scheduled</span>
                        <strong style="font-size:20px;color:#38bdf8;"><?php echo number_format( $total_dft_all ); ?></strong>
                    </div>
                    <div style="background:#050811;border:1px solid #1e293b;border-radius:10px;padding:12px;">
                        <span style="display:block;font-size:11px;color:#94a3b8;">AI-Synthesized Items</span>
                        <strong style="font-size:20px;color:#00f5d4;"><?php echo number_format( $alerts['ai_generated'] ); ?></strong>
                    </div>
                    <div style="background:#050811;border:1px solid <?php echo $alerts['missing_thumb'] > 0 ? '#ef4444' : '#1e293b'; ?>;border-radius:10px;padding:12px;">
                        <span style="display:block;font-size:11px;color:#94a3b8;">Missing Thumbnails</span>
                        <strong style="font-size:20px;color:<?php echo $alerts['missing_thumb'] > 0 ? '#f87171' : '#10b981'; ?>;"><?php echo number_format( $alerts['missing_thumb'] ); ?></strong>
                    </div>
                    <div style="background:#050811;border:1px solid <?php echo $alerts['low_quality'] > 0 ? '#f97316' : '#1e293b'; ?>;border-radius:10px;padding:12px;">
                        <span style="display:block;font-size:11px;color:#94a3b8;">Quality Score &lt; 80</span>
                        <strong style="font-size:20px;color:<?php echo $alerts['low_quality'] > 0 ? '#fb923c' : '#10b981'; ?>;"><?php echo number_format( $alerts['low_quality'] ); ?></strong>
                    </div>
                </div>

                <?php if ( $alerts['legacy_tech_q'] > 0 ) : ?>
                    <div style="margin-top:14px;background:rgba(245,158,11,0.14);border:1px solid #f59e0b;border-radius:10px;padding:12px 14px;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:10px;">
                        <div style="font-size:13px;color:#fef3c7;">
                            ⚠️ <strong>Duplicate Q&amp;A CPT Detected:</strong> <strong><?php echo number_format( $alerts['legacy_tech_q'] ); ?></strong> items exist in deprecated <code>hs_tech_question</code>. Consolidate them cleanly into <code>hs_question</code> (Forum) with 301 preservation.
                        </div>
                        <button type="button" id="hs-consolidate-techq-btn" class="button" style="background:#f59e0b;border-color:#f59e0b;color:#050811;font-weight:700;">🔀 Consolidate to Forum Q&amp;A</button>
                    </div>
                <?php endif; ?>
            </div>

            <!-- CPT Matrix Strip -->
            <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(175px,1fr));gap:8px;margin-bottom:18px;">
                <a href="<?php echo esc_url( $base_url ); ?>" style="text-decoration:none;background:<?php echo 'all' === $filter_cpt ? '#0f172a' : '#0b1120'; ?>;border:1px solid <?php echo 'all' === $filter_cpt ? '#00f5d4' : '#1e293b'; ?>;border-radius:10px;padding:10px 12px;color:#fff;display:block;">
                    <div style="font-size:12px;font-weight:700;color:#00f5d4;">🌐 ALL CONTENT</div>
                    <div style="font-size:11px;color:#94a3b8;margin-top:3px;"><?php echo number_format( $total_pub_all ); ?> pub · <?php echo number_format( $total_pen_all ); ?> pend</div>
                </a>
                <?php foreach ( $matrix as $cpt_slug => $info ) :
                    $is_active = ( $filter_cpt === $cpt_slug );
                    $tile_url  = add_query_arg( array( 'cpt' => $cpt_slug, 'status' => $filter_stat ), $base_url );
                ?>
                    <a href="<?php echo esc_url( $tile_url ); ?>" style="text-decoration:none;background:<?php echo $is_active ? '#0f172a' : '#0b1120'; ?>;border:1px solid <?php echo $is_active ? $info['color'] : '#1e293b'; ?>;border-radius:10px;padding:10px 12px;color:#fff;display:block;">
                        <div style="font-size:12px;font-weight:700;color:<?php echo esc_attr( $info['color'] ); ?>;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">
                            <?php echo esc_html( $info['icon'] . ' ' . $info['label'] ); ?>
                        </div>
                        <div style="font-size:11px;color:#94a3b8;margin-top:3px;">
                            <strong style="color:#e2e8f0;"><?php echo number_format( (int) $info['publish'] ); ?></strong> pub
                            <?php if ( (int) $info['pending'] > 0 ) : ?>
                                · <span style="color:#fbbf24;"><?php echo number_format( (int) $info['pending'] ); ?> pend</span>
                            <?php endif; ?>
                            <?php if ( (int) $info['draft'] > 0 ) : ?>
                                · <span style="color:#38bdf8;"><?php echo number_format( (int) $info['draft'] ); ?> dft</span>
                            <?php endif; ?>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>

            <!-- Filter Bar -->
            <form method="get" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>" style="background:#0b1120;border:1px solid #1e293b;border-radius:12px;padding:12px 14px;margin-bottom:14px;display:flex;gap:8px;flex-wrap:wrap;align-items:center;color:#e2e8f0;">
                <input type="hidden" name="page" value="<?php echo esc_attr( self::PAGE_SLUG ); ?>" />
                <select name="cpt" style="background:#050811;color:#e2e8f0;border:1px solid #334155;border-radius:6px;padding:4px 8px;">
                    <option value="all" <?php selected( $filter_cpt, 'all' ); ?>>All Post Types (16)</option>
                    <?php foreach ( $cpts as $slug => $meta ) : ?>
                        <option value="<?php echo esc_attr( $slug ); ?>" <?php selected( $filter_cpt, $slug ); ?>><?php echo esc_html( $meta['icon'] . ' ' . $meta['label'] ); ?></option>
                    <?php endforeach; ?>
                </select>
                <select name="status" style="background:#050811;color:#e2e8f0;border:1px solid #334155;border-radius:6px;padding:4px 8px;">
                    <option value="all" <?php selected( $filter_stat, 'all' ); ?>>All Statuses</option>
                    <option value="publish" <?php selected( $filter_stat, 'publish' ); ?>>Published</option>
                    <option value="pending" <?php selected( $filter_stat, 'pending' ); ?>>Pending Review</option>
                    <option value="draft" <?php selected( $filter_stat, 'draft' ); ?>>Draft</option>
                    <option value="future" <?php selected( $filter_stat, 'future' ); ?>>Scheduled</option>
                </select>
                <select name="source" style="background:#050811;color:#e2e8f0;border:1px solid #334155;border-radius:6px;padding:4px 8px;">
                    <option value="all" <?php selected( $filter_src, 'all' ); ?>>AI + Human</option>
                    <option value="ai" <?php selected( $filter_src, 'ai' ); ?>>Autopilot AI Only</option>
                    <option value="human" <?php selected( $filter_src, 'human' ); ?>>Editorial / Human</option>
                </select>
                <select name="thumb" style="background:#050811;color:#e2e8f0;border:1px solid #334155;border-radius:6px;padding:4px 8px;">
                    <option value="all" <?php selected( $filter_thmb, 'all' ); ?>>Any Thumbnail</option>
                    <option value="missing" <?php selected( $filter_thmb, 'missing' ); ?>>Missing Thumbnail</option>
                    <option value="ok" <?php selected( $filter_thmb, 'ok' ); ?>>Has Thumbnail</option>
                </select>
                <select name="quality" style="background:#050811;color:#e2e8f0;border:1px solid #334155;border-radius:6px;padding:4px 8px;">
                    <option value="all" <?php selected( $filter_qual, 'all' ); ?>>All Quality Scores</option>
                    <option value="low" <?php selected( $filter_qual, 'low' ); ?>>Score &lt; 80</option>
                    <option value="high" <?php selected( $filter_qual, 'high' ); ?>>Score &ge; 85</option>
                </select>
                <input type="search" name="s" value="<?php echo esc_attr( $search_q ); ?>" placeholder="Search title or keyword..." style="background:#050811;color:#e2e8f0;border:1px solid #334155;border-radius:6px;padding:5px 10px;min-width:210px;" />
                <button type="submit" class="button button-primary" style="background:#00f5d4;border-color:#00f5d4;color:#050811;font-weight:700;">Apply Filter</button>
                <a href="<?php echo esc_url( $base_url ); ?>" class="button" style="background:#1e293b;border-color:#334155;color:#cbd5e1;">Reset</a>
                <span style="margin-left:auto;font-size:12px;color:#94a3b8;">Showing <strong><?php echo number_format( $total_found ); ?></strong> items</span>
            </form>

            <!-- Bulk Actions Bar -->
            <div style="background:#0b1120;border:1px solid #1e293b;border-radius:10px;padding:10px 14px;margin-bottom:10px;display:flex;gap:10px;align-items:center;flex-wrap:wrap;color:#e2e8f0;">
                <select id="hs-hub-bulk-op" style="background:#050811;color:#e2e8f0;border:1px solid #334155;border-radius:6px;padding:4px 8px;">
                    <option value="">Bulk Actions...</option>
                    <option value="publish">Publish Selected</option>
                    <option value="pending">Move to Pending Review</option>
                    <option value="draft">Move to Draft</option>
                    <option value="regen_thumb">Regenerate 1200×630 Thumbnails</option>
                    <option value="trash">Move Selected to Trash</option>
                </select>
                <button type="button" id="hs-hub-bulk-apply" class="button" style="background:#1e293b;border-color:#38bdf8;color:#38bdf8;font-weight:600;">Apply Bulk</button>
                <span id="hs-hub-feedback" style="font-size:12.5px;font-weight:600;color:#00f5d4;"></span>
            </div>

            <!-- Unified Table -->
            <div style="background:#0b1120;border:1px solid #1e293b;border-radius:12px;overflow-x:auto;margin-bottom:20px;">
                <table class="wp-list-table widefat fixed striped" style="background:#0b1120;color:#e2e8f0;border:none;">
                    <thead>
                        <tr style="background:#050811;">
                            <th style="width:32px;padding:10px;"><input type="checkbox" id="hs-hub-check-all" /></th>
                            <th style="width:76px;color:#94a3b8;">Cover</th>
                            <th style="color:#94a3b8;">Title &amp; Categories</th>
                            <th style="width:130px;color:#94a3b8;">Post Type</th>
                            <th style="width:95px;color:#94a3b8;">Status</th>
                            <th style="width:110px;color:#94a3b8;">Quality &amp; Words</th>
                            <th style="width:120px;color:#94a3b8;">Source / Bot</th>
                            <th style="width:230px;color:#94a3b8;">Quick Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if ( $q->have_posts() ) : ?>
                        <?php while ( $q->have_posts() ) :
                            $q->the_post();
                            $p         = get_post();
                            $pid       = (int) $p->ID;
                            $pt        = (string) $p->post_type;
                            $pt_meta   = $cpts[ $pt ] ?? array( 'label' => $pt, 'icon' => '📄', 'color' => '#94a3b8' );
                            $thumb_url = (string) ( get_the_post_thumbnail_url( $pid, 'thumbnail' ) ?: '' );
                            $q_score   = (int) get_post_meta( $pid, '_hs_quality_score', true );
                            $bot_id    = (string) get_post_meta( $pid, '_hs_autopilot_bot_id', true );
                            $is_ai     = ( '1' === (string) get_post_meta( $pid, '_hs_ai_generated', true ) );
                            $grounded  = ( '1' === (string) get_post_meta( $pid, '_hs_search_grounded', true ) );
                            $layout    = (string) get_post_meta( $pid, '_hs_layout_topology', true );
                            $word_cnt  = count( preg_split( '/\s+/u', trim( wp_strip_all_tags( (string) $p->post_content ) ), -1, PREG_SPLIT_NO_EMPTY ) ?: array() );

                            $tax_badges = array();
                            foreach ( array( 'category', 'news_category', 'device_category', 'hs_faculty', 'hs_forum_category', 'hs_difficulty' ) as $tx ) {
                                $tlist = get_the_terms( $pid, $tx );
                                if ( ! empty( $tlist ) && ! is_wp_error( $tlist ) ) {
                                    foreach ( array_slice( $tlist, 0, 2 ) as $term ) {
                                        if ( $term instanceof WP_Term && 'uncategorized' !== $term->slug ) {
                                            $tax_badges[] = $term->name;
                                        }
                                    }
                                }
                            }
                            $stat_colors = array(
                                'publish' => '#10b981',
                                'pending' => '#fbbf24',
                                'draft'   => '#38bdf8',
                                'future'  => '#a78bfa',
                            );
                            $st_color = $stat_colors[ $p->post_status ] ?? '#94a3b8';
                        ?>
                        <tr id="hs-hub-row-<?php echo $pid; ?>" style="background:#0b1120;border-bottom:1px solid #1e293b;">
                            <td style="padding:10px;"><input type="checkbox" class="hs-hub-row-chk" value="<?php echo $pid; ?>" /></td>
                            <td style="padding:8px;">
                                <?php if ( '' !== $thumb_url ) : ?>
                                    <img src="<?php echo esc_url( $thumb_url ); ?>" alt="" style="width:64px;height:36px;object-fit:cover;border-radius:6px;border:1px solid #334155;display:block;" />
                                <?php else : ?>
                                    <span style="display:inline-block;padding:4px 6px;border-radius:6px;background:rgba(239,68,68,0.16);color:#f87171;font-size:10px;font-weight:700;">NO IMG</span>
                                <?php endif; ?>
                            </td>
                            <td style="padding:8px;">
                                <a href="<?php echo esc_url( get_edit_post_link( $pid ) ?: '#' ); ?>" style="color:#f8fafc;font-weight:700;font-size:13px;text-decoration:none;">
                                    <?php echo esc_html( get_the_title() ?: '(Untitled #' . $pid . ')' ); ?>
                                </a>
                                <div style="font-size:11px;color:#94a3b8;margin-top:3px;">
                                    #<?php echo $pid; ?> · <?php echo esc_html( get_the_date( 'M j, Y H:i' ) ); ?>
                                    <?php if ( ! empty( $tax_badges ) ) : ?>
                                        · <span style="color:#cbd5e1;"><?php echo esc_html( implode( ', ', array_slice( array_unique( $tax_badges ), 0, 4 ) ) ); ?></span>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td style="padding:8px;">
                                <span style="display:inline-block;padding:3px 8px;border-radius:6px;background:#050811;border:1px solid <?php echo esc_attr( $pt_meta['color'] ); ?>;color:<?php echo esc_attr( $pt_meta['color'] ); ?>;font-size:11px;font-weight:700;">
                                    <?php echo esc_html( $pt_meta['icon'] . ' ' . $pt ); ?>
                                </span>
                            </td>
                            <td style="padding:8px;">
                                <span class="hs-hub-status-badge" style="color:<?php echo esc_attr( $st_color ); ?>;font-weight:700;font-size:11.5px;text-transform:uppercase;">
                                    ● <?php echo esc_html( $p->post_status ); ?>
                                </span>
                            </td>
                            <td style="padding:8px;font-variant-numeric:tabular-nums;">
                                <?php if ( $q_score > 0 ) : ?>
                                    <strong style="color:<?php echo $q_score >= 82 ? '#10b981' : '#f59e0b'; ?>;font-size:12.5px;"><?php echo $q_score; ?>/100</strong>
                                <?php else : ?>
                                    <span style="color:#64748b;font-size:11px;">Editorial</span>
                                <?php endif; ?>
                                <div style="font-size:11px;color:#94a3b8;"><?php echo number_format( $word_cnt ); ?> words</div>
                            </td>
                            <td style="padding:8px;font-size:11px;">
                                <?php if ( $is_ai ) : ?>
                                    <span style="color:#00f5d4;font-weight:700;"><?php echo esc_html( $bot_id ?: 'AI Autopilot' ); ?></span>
                                    <?php if ( $grounded ) : ?>
                                        <div style="color:#38bdf8;">✓ Search Grounded</div>
                                    <?php endif; ?>
                                    <?php if ( '' !== $layout ) : ?>
                                        <div style="color:#94a3b8;"><?php echo esc_html( $layout ); ?></div>
                                    <?php endif; ?>
                                <?php else : ?>
                                    <span style="color:#cbd5e1;">👤 <?php echo esc_html( get_the_author() ); ?></span>
                                <?php endif; ?>
                            </td>
                            <td style="padding:8px;">
                                <div style="display:flex;gap:5px;flex-wrap:wrap;">
                                    <?php if ( 'publish' !== $p->post_status ) : ?>
                                        <button type="button" class="button button-small hs-hub-act" data-id="<?php echo $pid; ?>" data-act="publish" style="background:#10b981;border-color:#10b981;color:#050811;font-weight:700;">Publish</button>
                                    <?php else : ?>
                                        <button type="button" class="button button-small hs-hub-act" data-id="<?php echo $pid; ?>" data-act="draft" style="background:#1e293b;border-color:#334155;color:#cbd5e1;">Draft</button>
                                    <?php endif; ?>
                                    <button type="button" class="button button-small hs-hub-act" data-id="<?php echo $pid; ?>" data-act="regen_thumb" style="background:#1e293b;border-color:#a78bfa;color:#a78bfa;">🖼️ Cover</button>
                                    <a href="<?php echo esc_url( get_permalink( $pid ) ?: '#' ); ?>" target="_blank" rel="noopener noreferrer" class="button button-small" style="background:#1e293b;border-color:#334155;color:#38bdf8;">View</a>
                                    <a href="<?php echo esc_url( get_edit_post_link( $pid ) ?: '#' ); ?>" class="button button-small" style="background:#1e293b;border-color:#334155;color:#e2e8f0;">Edit</a>
                                    <button type="button" class="button button-small hs-hub-act" data-id="<?php echo $pid; ?>" data-act="trash" style="background:rgba(239,68,68,0.15);border-color:#ef4444;color:#f87171;">Trash</button>
                                </div>
                            </td>
                        </tr>
                        <?php endwhile; wp_reset_postdata(); ?>
                    <?php else : ?>
                        <tr>
                            <td colspan="8" style="padding:28px;text-align:center;color:#94a3b8;">No matching content found for the active filters.</td>
                        </tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <?php if ( $total_pages > 1 ) : ?>
                <div style="display:flex;gap:6px;flex-wrap:wrap;margin-bottom:24px;">
                    <?php
                    echo wp_kses_post( (string) paginate_links( array(
                        'base'      => add_query_arg( 'paged', '%#%' ),
                        'format'    => '',
                        'current'   => $paged,
                        'total'     => $total_pages,
                        'prev_text' => '← Prev',
                        'next_text' => 'Next →',
                    ) ) );
                    ?>
                </div>
            <?php endif; ?>

            <!-- Live Bot Pipeline Telemetry & Diagnostics -->
            <div style="background:#0b1120;border:1px solid #334155;border-radius:14px;padding:18px;color:#e2e8f0;">
                <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;margin-bottom:12px;">
                    <div>
                        <h2 style="color:#fff;margin:0;font-size:17px;">🤖 Live Autopilot Pipeline Telemetry &amp; Error Log</h2>
                        <?php if ( is_array( $last_diag ) && ! empty( $last_diag['time'] ) ) : ?>
                            <div style="font-size:12px;color:#94a3b8;margin-top:4px;">
                                Last Engine Cycle: <strong style="color:#00f5d4;"><?php echo esc_html( (string) ( $last_diag['bot_id'] ?? '' ) ); ?></strong>
                                — <strong><?php echo esc_html( (string) ( $last_diag['status'] ?? '' ) ); ?></strong>
                                (<?php echo esc_html( (string) ( $last_diag['message'] ?? $last_diag['reason'] ?? '' ) ); ?>) at <?php echo esc_html( (string) $last_diag['time'] ); ?>
                            </div>
                        <?php endif; ?>
                    </div>
                    <button type="button" id="hs-hub-run-due-btn" class="button" style="background:#00f5d4;border-color:#00f5d4;color:#050811;font-weight:700;">⚡ Run Due Autopilot Now</button>
                </div>
                <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(265px,1fr));gap:10px;">
                    <?php foreach ( $bots_cfg as $bid => $bcfg ) :
                        $prof        = is_array( $profiles[ $bid ] ?? null ) ? $profiles[ $bid ] : array();
                        $is_en       = ! empty( $bcfg['enabled'] );
                        $last_status = (string) ( $bcfg['last_status'] ?? 'idle' );
                        $last_ts     = (int) ( $bcfg['last_run_at'] ?? 0 );
                        $last_run    = $last_ts > 0 ? gmdate( 'M j H:i', $last_ts ) . ' UTC' : 'Never';
                        $tot_gen     = (int) ( $bcfg['total_generated'] ?? 0 );
                        $ok_badge    = in_array( $last_status, array( 'publish', 'pending', 'draft', 'future', 'published', 'pending_review', 'idle', 'ok' ), true );
                    ?>
                        <div style="background:#050811;border:1px solid <?php echo $is_en ? '#1e293b' : '#334155'; ?>;border-radius:10px;padding:11px 12px;">
                            <div style="display:flex;justify-content:space-between;align-items:center;gap:6px;">
                                <strong style="color:#fff;font-size:12.5px;"><?php echo esc_html( (string) ( $prof['name'] ?? $bid ) ); ?></strong>
                                <span style="font-size:10px;font-weight:700;padding:2px 6px;border-radius:5px;background:<?php echo $is_en ? 'rgba(16,185,129,0.16)' : 'rgba(148,163,184,0.16)'; ?>;color:<?php echo $is_en ? '#10b981' : '#94a3b8'; ?>;">
                                    <?php echo $is_en ? 'ACTIVE' : 'OFF'; ?>
                                </span>
                            </div>
                            <div style="font-size:11px;color:#94a3b8;margin-top:5px;">
                                CPT: <code><?php echo esc_html( (string) ( $prof['target_cpt'] ?? 'post' ) ); ?></code> · Generated: <strong style="color:#00f5d4;"><?php echo $tot_gen; ?></strong>
                            </div>
                            <div style="font-size:11px;margin-top:4px;color:<?php echo $ok_badge ? '#38bdf8' : '#f87171'; ?>;">
                                Last: <?php echo esc_html( $last_status ); ?> (<?php echo esc_html( $last_run ); ?>)
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <script>
        (function(){
            var ajaxUrl  = '<?php echo esc_js( admin_url( 'admin-ajax.php' ) ); ?>';
            var nonce    = '<?php echo esc_js( $nonce ); ?>';
            var botNonce = '<?php echo esc_js( $bot_nonce ); ?>';
            var fb       = document.getElementById('hs-hub-feedback');

            function setFeedback(msg, ok) {
                if (!fb) return;
                fb.style.color = ok ? '#00f5d4' : '#f87171';
                fb.textContent = msg;
            }

            var checkAll = document.getElementById('hs-hub-check-all');
            if (checkAll) {
                checkAll.addEventListener('change', function(){
                    document.querySelectorAll('.hs-hub-row-chk').forEach(function(cb){ cb.checked = checkAll.checked; });
                });
            }

            document.querySelectorAll('.hs-hub-act').forEach(function(btn){
                btn.addEventListener('click', function(){
                    var id  = btn.getAttribute('data-id');
                    var act = btn.getAttribute('data-act');
                    if (act === 'trash' && !window.confirm('Move post #' + id + ' to Trash?')) return;
                    btn.disabled = true;
                    var fd = new FormData();
                    fd.append('action', 'hs_hub_item_action');
                    fd.append('nonce', nonce);
                    fd.append('post_id', id);
                    fd.append('act', act);
                    fetch(ajaxUrl, { method: 'POST', body: fd })
                        .then(function(r){ return r.json(); })
                        .then(function(res){
                            setFeedback((res && res.data && res.data.message) ? res.data.message : 'Updated.', !!(res && res.success));
                            if (res && res.success) {
                                setTimeout(function(){ window.location.reload(); }, 450);
                            }
                        })
                        .finally(function(){ btn.disabled = false; });
                });
            });

            var bulkBtn = document.getElementById('hs-hub-bulk-apply');
            if (bulkBtn) {
                bulkBtn.addEventListener('click', function(){
                    var op  = (document.getElementById('hs-hub-bulk-op') || {}).value || '';
                    var ids = [];
                    document.querySelectorAll('.hs-hub-row-chk:checked').forEach(function(cb){ ids.push(cb.value); });
                    if (!op || !ids.length) {
                        setFeedback('Select items and a bulk action first.', false);
                        return;
                    }
                    bulkBtn.disabled = true;
                    var fd = new FormData();
                    fd.append('action', 'hs_hub_bulk_action');
                    fd.append('nonce', nonce);
                    fd.append('act', op);
                    fd.append('post_ids', ids.join(','));
                    fetch(ajaxUrl, { method: 'POST', body: fd })
                        .then(function(r){ return r.json(); })
                        .then(function(res){
                            setFeedback((res && res.data && res.data.message) ? res.data.message : 'Bulk action complete.', !!(res && res.success));
                            if (res && res.success) {
                                setTimeout(function(){ window.location.reload(); }, 600);
                            }
                        })
                        .finally(function(){ bulkBtn.disabled = false; });
                });
            }

            var consBtn = document.getElementById('hs-consolidate-techq-btn');
            if (consBtn) {
                consBtn.addEventListener('click', function(){
                    consBtn.disabled = true;
                    var fd = new FormData();
                    fd.append('action', 'hs_hub_bulk_action');
                    fd.append('nonce', nonce);
                    fd.append('act', 'consolidate_tech_q');
                    fetch(ajaxUrl, { method: 'POST', body: fd })
                        .then(function(r){ return r.json(); })
                        .then(function(res){
                            setFeedback((res && res.data && res.data.message) ? res.data.message : 'Consolidated.', !!(res && res.success));
                            if (res && res.success) {
                                setTimeout(function(){ window.location.reload(); }, 700);
                            }
                        })
                        .finally(function(){ consBtn.disabled = false; });
                });
            }

            var runDue = document.getElementById('hs-hub-run-due-btn');
            if (runDue) {
                runDue.addEventListener('click', function(){
                    runDue.disabled = true;
                    setFeedback('Running next due Autopilot pipeline...', true);
                    var fd = new FormData();
                    fd.append('action', 'hs_run_due_now');
                    fd.append('nonce', botNonce);
                    fetch(ajaxUrl, { method: 'POST', body: fd })
                        .then(function(r){ return r.json(); })
                        .then(function(res){
                            var msg = (res && res.data && (res.data.message || res.data.reason))
                                ? (res.data.message || res.data.reason)
                                : ((res && res.success && res.data && res.data.title) ? ('Generated: ' + res.data.title) : 'Cycle executed.');
                            setFeedback(msg, !!(res && res.success));
                            if (res && res.success) {
                                setTimeout(function(){ window.location.reload(); }, 800);
                            }
                        })
                        .finally(function(){ runDue.disabled = false; });
                });
            }
        })();
        </script>
        <?php
    }

    public static function ajax_item_action(): void {
        check_ajax_referer( 'hs_hub_cmd_nonce', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => 'Unauthorized' ), 403 );
        }
        $pid = (int) ( $_POST['post_id'] ?? 0 );
        $act = sanitize_key( (string) ( $_POST['act'] ?? '' ) );
        $p   = $pid > 0 ? get_post( $pid ) : null;
        if ( ! $p instanceof WP_Post ) {
            wp_send_json_error( array( 'message' => 'Post not found.' ), 404 );
        }

        if ( in_array( $act, array( 'publish', 'pending', 'draft' ), true ) ) {
            wp_update_post( array( 'ID' => $pid, 'post_status' => $act ) );
            if ( class_exists( MultilingualSitemapEngine::class ) ) {
                MultilingualSitemapEngine::invalidate_sitemap_cache();
            }
            wp_send_json_success( array( 'message' => sprintf( 'Post #%d updated to %s.', $pid, $act ) ) );
        }

        if ( 'trash' === $act ) {
            wp_trash_post( $pid );
            if ( class_exists( MultilingualSitemapEngine::class ) ) {
                MultilingualSitemapEngine::invalidate_sitemap_cache();
            }
            wp_send_json_success( array( 'message' => sprintf( 'Post #%d moved to Trash.', $pid ) ) );
        }

        if ( 'regen_thumb' === $act && class_exists( VisualAssetFactory::class ) ) {
            $cat_key = VisualAssetFactory::resolve_palette_key_for_post( $p );
            $label   = (string) get_post_meta( $pid, '_hs_english_visual_label', true );
            $att_id  = VisualAssetFactory::generate_and_attach_thumbnail( $pid, (string) $p->post_title, $cat_key, $label, true, true );
            if ( $att_id > 0 ) {
                wp_send_json_success( array( 'message' => sprintf( 'Regenerated 1200x630 thumbnail (#%d) for post #%d.', $att_id, $pid ) ) );
            }
            wp_send_json_error( array( 'message' => 'Thumbnail generation failed (check GD/uploads).' ) );
        }

        wp_send_json_error( array( 'message' => 'Unknown action.' ) );
    }

    public static function ajax_bulk_action(): void {
        check_ajax_referer( 'hs_hub_cmd_nonce', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => 'Unauthorized' ), 403 );
        }

        $act = sanitize_key( (string) ( $_POST['act'] ?? '' ) );
        if ( 'consolidate_tech_q' === $act ) {
            $migrated = class_exists( GlobalTechnicalSeoEngine::class )
                ? GlobalTechnicalSeoEngine::consolidate_legacy_tech_questions( true )
                : 0;
            wp_send_json_success( array( 'message' => sprintf( 'Consolidated %d legacy Q&A items into Forum Q&A (hs_question).', $migrated ) ) );
        }

        $raw_ids = sanitize_text_field( (string) ( $_POST['post_ids'] ?? '' ) );
        $ids     = array_values( array_filter( array_map( 'intval', explode( ',', $raw_ids ) ), static fn( int $v ): bool => $v > 0 ) );
        if ( empty( $ids ) ) {
            wp_send_json_error( array( 'message' => 'No valid post IDs selected.' ) );
        }

        $done = 0;
        foreach ( array_slice( $ids, 0, 50 ) as $pid ) {
            $p = get_post( $pid );
            if ( ! $p instanceof WP_Post ) {
                continue;
            }
            if ( in_array( $act, array( 'publish', 'pending', 'draft' ), true ) ) {
                wp_update_post( array( 'ID' => $pid, 'post_status' => $act ) );
                $done++;
            } elseif ( 'trash' === $act ) {
                wp_trash_post( $pid );
                $done++;
            } elseif ( 'regen_thumb' === $act && class_exists( VisualAssetFactory::class ) ) {
                $cat_key = VisualAssetFactory::resolve_palette_key_for_post( $p );
                $label   = (string) get_post_meta( $pid, '_hs_english_visual_label', true );
                $att_id  = VisualAssetFactory::generate_and_attach_thumbnail( $pid, (string) $p->post_title, $cat_key, $label, true, true );
                if ( $att_id > 0 ) {
                    $done++;
                }
            }
        }

        if ( $done > 0 && class_exists( MultilingualSitemapEngine::class ) ) {
            MultilingualSitemapEngine::invalidate_sitemap_cache();
        }
        wp_send_json_success( array( 'message' => sprintf( 'Bulk action (%s) completed on %d items.', $act, $done ) ) );
    }
}
