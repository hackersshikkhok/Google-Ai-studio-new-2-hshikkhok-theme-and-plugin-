<?php
declare(strict_types=1);

namespace HackersShikkhok\Theme\Admin;

use HackersShikkhok\Theme\Core\Settings;
use HackersShikkhok\Theme\Core\SystemHealth;
use HackersShikkhok\Theme\Modules\AI\BotEcosystem;
use HackersShikkhok\Theme\Modules\AI\ApiRotationManager;
use HackersShikkhok\Theme\Modules\AI\AutopilotRegistry;
use HackersShikkhok\Theme\Modules\AI\AutopilotScheduler;
use HackersShikkhok\Theme\Modules\AI\CloudflareThumbnailEngine;
use HackersShikkhok\Theme\Modules\AI\UniversalAutopilotEngine;
use HackersShikkhok\Theme\Modules\AI\UniversalFactoryAndEmergencyManager;
use HackersShikkhok\Theme\Modules\AI\VisualAssetFactory;
use HackersShikkhok\Theme\Modules\LMS\VerifiedCoursesSeed;
use HackersShikkhok\Theme\Modules\Platform\CategoryArchitecture;
use HackersShikkhok\Theme\Modules\SEO\SocialShareImageEngine;
use HackersShikkhok\Theme\Modules\Tools\ToolsPublishingScheduler;
use HackersShikkhok\Theme\Modules\Tools\UniversalToolRegistry;
use HackersShikkhok\Theme\Modules\Tools\VerifiedToolsCatalog;
use WP_Term;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class ControlCenter {
    public static function register(): void {
        add_action( 'admin_menu', array( self::class, 'register_menus' ) );
        add_action( 'admin_enqueue_scripts', array( self::class, 'enqueue_media_assets' ) );
    }

    public static function enqueue_media_assets(): void {
        if ( isset( $_GET['page'] ) && 'hs-image-seo-studio' === sanitize_key( (string) $_GET['page'] ) ) {
            wp_enqueue_media();
        }
    }

    public static function register_menus(): void {
        add_submenu_page( 'hs-theme-settings', 'Control Center Overview', '🛡️ Control Overview', 'manage_options', 'hs-control-center', array( self::class, 'render_dashboard' ) );
        add_submenu_page( 'hs-theme-settings', 'Image SEO & Social Studio', '🖼️ Image SEO Studio', 'manage_options', 'hs-image-seo-studio', array( self::class, 'render_image_seo_studio_screen' ) );
        add_submenu_page( 'hs-theme-settings', 'Autopilots & Bots', '🤖 Autopilots & Bots', 'manage_options', 'hs-autopilot-bots', array( self::class, 'render_autopilot_bots_screen' ) );
        add_submenu_page( 'hs-theme-settings', 'API Rotation & Quota Guard', '🔑 API Rotation & Quota Guard', 'manage_options', 'hs-api-rotator', array( self::class, 'render_api_rotator_screen' ) );
        add_submenu_page( 'hs-theme-settings', 'Homepage Posts Manager', '📰 Homepage Posts & Ranking', 'manage_options', 'hs-homepage-posts', array( self::class, 'render_homepage_posts_screen' ) );
        add_submenu_page( 'hs-theme-settings', 'Tools Publisher & Drip Scheduler', '🧰 Tools Publisher & Drip', 'manage_options', 'hs-tools-publisher', array( self::class, 'render_tools_publisher_screen' ) );
        add_submenu_page( 'hs-theme-settings', 'Moderation & Reports Queue', '🚩 Moderation & Reports', 'manage_options', 'hs-moderation-queue', array( self::class, 'render_moderation_screen' ) );
        add_submenu_page( 'hs-theme-settings', 'Platform Analytics Overview', '📊 Platform Analytics', 'manage_options', 'hs-platform-analytics', array( self::class, 'render_analytics_screen' ) );
        add_submenu_page( 'hs-theme-settings', 'Performance & Cache Manager', '⚡ Performance & Cache', 'manage_options', 'hs-performance-cache', array( self::class, 'render_performance_screen' ) );
    }

    public static function render_dashboard(): void {
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( esc_html__( 'Unauthorized access.', 'hackersshikkhok-theme' ) );
        }
        $switches   = Settings::get_master_switches();
        $banner_url = esc_url( HS_THEME_URI . '/assets/images/banner-772x250.png' );
        $tool_stats = class_exists( UniversalToolRegistry::class )
            ? UniversalToolRegistry::get_quarantine_stats()
            : array( 'total_raw' => 0, 'verified_active' => 0, 'quarantined_clones' => 0 );
        $tool_inv   = class_exists( ToolsPublishingScheduler::class )
            ? ToolsPublishingScheduler::get_inventory_summary()
            : array( 'raw_registry_total' => (int) $tool_stats['total_raw'], 'published_live' => (int) $tool_stats['verified_active'], 'unpublished_backlog' => 0, 'quarantined_manual' => (int) $tool_stats['quarantined_clones'] );
        $all_matrix    = class_exists( AllContentCommandHub::class ) ? AllContentCommandHub::get_cpt_matrix_counts() : array();
        $pub_posts     = ! empty( $all_matrix ) ? array_sum( array_column( $all_matrix, 'publish' ) ) : (int) ( wp_count_posts( 'post' )->publish ?? 0 );
        $pending_all   = ! empty( $all_matrix ) ? array_sum( array_column( $all_matrix, 'pending' ) ) : 0;
        $draft_posts   = ! empty( $all_matrix ) ? array_sum( array_column( $all_matrix, 'draft' ) ) : (int) ( wp_count_posts( 'post' )->draft ?? 0 );
        $uncat_term    = get_category_by_slug( 'uncategorized' );
        $uncat_count   = ( $uncat_term instanceof WP_Term ) ? (int) $uncat_term->count : 0;
        $course_counts = wp_count_posts( 'hs_course' );
        $pub_courses   = (int) ( $course_counts->publish ?? 0 );
        ?>
        <div class="wrap hs-admin-wrap" style="max-width:1200px;">
            <div style="background:#0b1120;color:#e2e8f0;padding:24px;border-radius:14px;border:1px solid #00f5d4;margin-bottom:20px;">
                <img src="<?php echo $banner_url; ?>" alt="HackersShikkhok Banner" style="max-width:100%;height:auto;border-radius:10px;margin-bottom:14px;display:block;" onerror="this.style.display='none'" />
                <h1 style="color:#ffffff;margin:0 0 8px;"><?php echo esc_html__( 'HackersShikkhok Master Control Center', 'hackersshikkhok-theme' ); ?></h1>
                <p style="color:#94a3b8;margin:0 0 12px;"><?php echo esc_html__( 'Developed by HackersShikkhok — Official Documentation: https://hackersshikkhok.com', 'hackersshikkhok-theme' ); ?></p>
                <div style="display:grid;grid-template-columns:repeat(auto-fit, minmax(180px, 1fr));gap:12px;margin-top:14px;font-variant-numeric:tabular-nums;">
                    <div style="background:#050811;border:1px solid #1e293b;border-radius:10px;padding:12px;">
                        <span style="display:block;font-size:11px;color:#94a3b8;">Live Tools / Backlog / Total</span>
                        <strong style="font-size:18px;color:#00f5d4;"><?php echo number_format( (int) $tool_inv['published_live'] ); ?> / <?php echo number_format( (int) $tool_inv['unpublished_backlog'] ); ?> / <?php echo number_format( (int) $tool_inv['raw_registry_total'] ); ?></strong>
                    </div>
                    <div style="background:#050811;border:1px solid #1e293b;border-radius:10px;padding:12px;">
                        <span style="display:block;font-size:11px;color:#94a3b8;">All CPT Published / Pending / Draft</span>
                        <strong style="font-size:18px;color:#38bdf8;"><?php echo number_format( $pub_posts ); ?> / <?php echo number_format( $pending_all ); ?> / <?php echo number_format( $draft_posts ); ?></strong>
                    </div>
                    <div style="background:#050811;border:1px solid <?php echo $uncat_count > 0 ? '#f59e0b' : '#1e293b'; ?>;border-radius:10px;padding:12px;">
                        <span style="display:block;font-size:11px;color:#94a3b8;">Uncategorized Posts</span>
                        <strong style="font-size:18px;color:<?php echo $uncat_count > 0 ? '#fbbf24' : '#10b981'; ?>;"><?php echo number_format( $uncat_count ); ?></strong>
                    </div>
                    <div style="background:#050811;border:1px solid #1e293b;border-radius:10px;padding:12px;">
                        <span style="display:block;font-size:11px;color:#94a3b8;">Published Academy Courses</span>
                        <strong style="font-size:18px;color:#a78bfa;"><?php echo number_format( $pub_courses ); ?></strong>
                    </div>
                </div>
            </div>

            <div style="display:grid;grid-template-columns:repeat(auto-fill, minmax(260px, 1fr));gap:16px;">
                <a href="<?php echo esc_url( admin_url( 'admin.php?page=hs-all-content' ) ); ?>" style="text-decoration:none;">
                    <div style="background:#0b1120;border:1px solid #00f5d4;border-radius:12px;padding:18px;color:#fff;transition:0.2s;">
                        <span style="font-size:24px;">📰</span>
                        <h3 style="color:#00f5d4;margin:6px 0;">All Platform Content Hub</h3>
                        <p style="font-size:12px;color:#94a3b8;margin:0;">Unified grid across all 16 CPTs: filter AI vs Human, publish pending queue, regen covers &amp; inspect bot telemetry.</p>
                    </div>
                </a>

                <a href="<?php echo esc_url( admin_url( 'admin.php?page=hs-search-console-sitemaps' ) ); ?>" style="text-decoration:none;">
                    <div style="background:#0b1120;border:1px solid #38bdf8;border-radius:12px;padding:18px;color:#fff;transition:0.2s;">
                        <span style="font-size:24px;">📡</span>
                        <h3 style="color:#38bdf8;margin:6px 0;">Search Console &amp; Sitemaps</h3>
                        <p style="font-size:12px;color:#94a3b8;margin:0;">/sitemap_index.xml, /sitemap.xml, site verification tokens, and 1-click search engine ping.</p>
                    </div>
                </a>

                <a href="<?php echo esc_url( admin_url( 'admin.php?page=hs-adsense-automation' ) ); ?>" style="text-decoration:none;">
                    <div style="background:#0b1120;border:1px solid #eab308;border-radius:12px;padding:18px;color:#fff;transition:0.2s;">
                        <span style="font-size:24px;">💰</span>
                        <h3 style="color:#eab308;margin:6px 0;">Google AdSense Automation</h3>
                        <p style="font-size:12px;color:#94a3b8;margin:0;">1-click auto-connect with Publisher ID, automatic /ads.txt generation, and pre-approval audit.</p>
                    </div>
                </a>

                <a href="<?php echo esc_url( admin_url( 'admin.php?page=hs-instant-indexing' ) ); ?>" style="text-decoration:none;">
                    <div style="background:#0b1120;border:1px solid #f43f5e;border-radius:12px;padding:18px;color:#fff;transition:0.2s;">
                        <span style="font-size:24px;">⚡</span>
                        <h3 style="color:#f43f5e;margin:6px 0;">Instant Google Indexing</h3>
                        <p style="font-size:12px;color:#94a3b8;margin:0;">Google Indexing API &amp; IndexNow protocol for zero-wait crawling on new post publication.</p>
                    </div>
                </a>

                <a href="<?php echo esc_url( admin_url( 'admin.php?page=hs-autopilot-bots' ) ); ?>" style="text-decoration:none;">
                    <div style="background:#0b1120;border:1px solid #00f5d4;border-radius:12px;padding:18px;color:#fff;transition:0.2s;">
                        <span style="font-size:24px;">🤖</span>
                        <h3 style="color:#00f5d4;margin:6px 0;">Autopilot Pipelines &amp; Daemons</h3>
                        <p style="font-size:12px;color:#94a3b8;margin:0;">Unified command hub with per-bot dedicated API keys, schedules, and quality gates.</p>
                    </div>
                </a>

                <a href="<?php echo esc_url( admin_url( 'admin.php?page=hs-api-rotator' ) ); ?>" style="text-decoration:none;">
                    <div style="background:#0b1120;border:1px solid #10b981;border-radius:12px;padding:18px;color:#fff;transition:0.2s;">
                        <span style="font-size:24px;">🔑</span>
                        <h3 style="color:#10b981;margin:6px 0;">API Rotation &amp; Quota Guard</h3>
                        <p style="font-size:12px;color:#94a3b8;margin:0;">Gemini, Gemma, Groq, Claude &amp; OpenAI multi-key rotation &amp; live model discovery.</p>
                    </div>
                </a>

                <a href="<?php echo esc_url( admin_url( 'admin.php?page=hs-tools-publisher' ) ); ?>" style="text-decoration:none;">
                    <div style="background:#0b1120;border:1px solid #a78bfa;border-radius:12px;padding:18px;color:#fff;transition:0.2s;">
                        <span style="font-size:24px;">🧰</span>
                        <h3 style="color:#a78bfa;margin:6px 0;">Tools Publisher &amp; Drip (<?php echo number_format( (int) $tool_inv['raw_registry_total'] ); ?>)</h3>
                        <p style="font-size:12px;color:#94a3b8;margin:0;">Daily SEO drip scheduler, batch publishing, per-tool publish/quarantine &amp; IndexNow ping.</p>
                    </div>
                </a>

                <a href="<?php echo esc_url( admin_url( 'admin.php?page=hs-image-seo-studio' ) ); ?>" style="text-decoration:none;">
                    <div style="background:#0b1120;border:1px solid #ec4899;border-radius:12px;padding:18px;color:#fff;transition:0.2s;">
                        <span style="font-size:24px;">🖼️</span>
                        <h3 style="color:#f472b6;margin:6px 0;">Image SEO &amp; Social Studio</h3>
                        <p style="font-size:12px;color:#94a3b8;margin:0;">Customize Website Logo, Hubs, Tool Categories, Course Faculties, Categories &amp; 1-click Featured Image backfill.</p>
                    </div>
                </a>
            </div>

            <h3 style="color:#fff;margin:24px 0 12px;">Master System Feature Switches (Feature Toggles)</h3>
            <div class="hs-admin-grid" style="display:grid;grid-template-columns:repeat(auto-fill, minmax(260px, 1fr));gap:10px;">
                <?php foreach ( $switches as $key => $enabled ) : ?>
                    <div class="hs-switch-card" style="background:#0b1120;color:#fff;padding:12px 16px;border-radius:10px;border:1px solid #1e293b;display:flex;justify-content:space-between;align-items:center;">
                        <strong style="font-size:12px;"><?php echo esc_html( strtoupper( str_replace( '_', ' ', $key ) ) ); ?></strong>
                        <span style="color:<?php echo $enabled ? '#00f5d4' : '#f43f5e'; ?>;font-weight:700;font-size:12px;padding:2px 8px;border-radius:6px;background:rgba(0,245,212,0.1);"><?php echo $enabled ? 'ACTIVE' : 'OFF'; ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php
    }

    /**
     * Render Autopilot & Unified Command Center (defaults to Bots tab)
     */
    public static function render_autopilot_bots_screen(): void {
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( esc_html__( 'Unauthorized access.', 'hackersshikkhok-theme' ) );
        }
        $req_tab = isset( $_GET['tab'] ) ? sanitize_key( (string) wp_unslash( $_GET['tab'] ) ) : 'bots';
        if ( ! in_array( $req_tab, array( 'bots', 'keys', 'hygiene' ), true ) ) {
            $req_tab = 'bots';
        }
        self::render_unified_automation_hub( $req_tab, 'hs-autopilot-bots' );
    }

    /**
     * Render API Rotation & Live Models Screen (opens Unified Hub on Keys tab)
     */
    public static function render_api_rotator_screen(): void {
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( esc_html__( 'Unauthorized access.', 'hackersshikkhok-theme' ) );
        }
        $req_tab = isset( $_GET['tab'] ) ? sanitize_key( (string) wp_unslash( $_GET['tab'] ) ) : 'keys';
        if ( ! in_array( $req_tab, array( 'bots', 'keys', 'hygiene' ), true ) ) {
            $req_tab = 'keys';
        }
        self::render_unified_automation_hub( $req_tab, 'hs-api-rotator' );
    }

    /**
     * Unified 3-Tab Modular AI Autopilot + API Rotation Command Center (v7.6.0)
     */
    private static function render_unified_automation_hub( string $active_tab = 'bots', string $current_page = 'hs-autopilot-bots' ): void {
        global $wpdb;
        $cleanup_msg = '';
        $page_url    = admin_url( 'admin.php?page=' . $current_page );

        if ( isset( $_POST['hs_form_toggle_kill'] ) && check_admin_referer( 'hs_cleanup_autopilot_nonce' ) ) {
            $next_stop = ( '1' === (string) $_POST['hs_form_toggle_kill'] );
            UniversalAutopilotEngine::apply_master_automation_state( ! $next_stop, get_current_user_id() );
            $cleanup_msg = $next_stop
                ? '<div class="notice notice-warning is-dismissible"><p><strong>🔴 MASTER AUTOMATION TURNED OFF — All crons &amp; bots paused cleanly.</strong></p></div>'
                : '<div class="notice notice-success is-dismissible"><p><strong>🟢 MASTER AUTOMATION TURNED ON — WP Cron &amp; all enabled bots are ACTIVE!</strong></p></div>';
        }

        if ( isset( $_POST['hs_form_clear_cooldowns'] ) && check_admin_referer( 'hs_cleanup_autopilot_nonce' ) ) {
            ApiRotationManager::clear_all_cooldowns();
            $cleanup_msg = '<div class="notice notice-success is-dismissible"><p><strong>✓ All 2D AI Key × Model cooldowns cleared! Ready for live generation.</strong></p></div>';
        }

        if ( isset( $_POST['hs_kill_autopilot_crons'] ) && check_admin_referer( 'hs_cleanup_autopilot_nonce' ) ) {
            UniversalAutopilotEngine::apply_master_automation_state( false, get_current_user_id() );
            $cleanup_msg = '<div class="notice notice-warning is-dismissible"><p><strong>🔴 All automated post-generation crons cleared &amp; Master Automation turned OFF.</strong></p></div>';
        }

        if ( isset( $_POST['hs_trash_thin_autoposts'] ) && check_admin_referer( 'hs_cleanup_autopilot_nonce' ) ) {
            $batch_ids = get_posts( array(
                'post_type'      => array( 'post', 'tutorials', 'hs_question' ),
                'post_status'    => array( 'publish', 'draft', 'pending' ),
                'posts_per_page' => 250,
                'fields'         => 'ids',
                'meta_query'     => array(
                    array(
                        'key'     => '_hs_ai_generated',
                        'compare' => 'EXISTS',
                    ),
                ),
            ) );
            $trashed_count = 0;
            foreach ( $batch_ids as $pid ) {
                if ( ! has_post_thumbnail( (int) $pid ) ) {
                    wp_trash_post( (int) $pid );
                    $trashed_count++;
                }
            }
            $cleanup_msg = '<div class="notice notice-success is-dismissible"><p><strong>✓ Moved ' . (int) $trashed_count . ' auto-generated thin/no-thumbnail posts to Trash.</strong></p></div>';
        }

        if ( isset( $_POST['hs_trash_timestamped_drafts'] ) && check_admin_referer( 'hs_cleanup_autopilot_nonce' ) ) {
            $candidates = $wpdb->get_results(
                "SELECT ID, post_title, post_status FROM {$wpdb->posts}
                 WHERE post_type IN ('post', 'tutorials')
                 AND post_status IN ('publish', 'draft', 'pending')
                 LIMIT 600",
                ARRAY_A
            );
            $trashed_ts = 0;
            if ( is_array( $candidates ) ) {
                foreach ( $candidates as $row ) {
                    if ( $trashed_ts >= 250 ) {
                        break;
                    }
                    $pid   = (int) ( $row['ID'] ?? 0 );
                    $title = trim( (string) ( $row['post_title'] ?? '' ) );
                    $is_timestamped_spam = ( 1 === preg_match( '/[-–—]\s*20\d{2}-\d{2}-\d{2}(\s+\d{2}:\d{2})?$/u', $title ) );
                    $is_ai_draft = ( 'draft' === (string) ( $row['post_status'] ?? '' ) && '' !== (string) get_post_meta( $pid, '_hs_ai_generated', true ) );
                    if ( $pid > 0 && ( $is_timestamped_spam || $is_ai_draft ) ) {
                        wp_trash_post( $pid );
                        $trashed_ts++;
                    }
                }
            }
            $cleanup_msg = '<div class="notice notice-success is-dismissible"><p><strong>✓ Moved ' . (int) $trashed_ts . ' timestamped duplicate / AI draft spam posts safely to Trash!</strong></p></div>';
        }

        if ( isset( $_POST['hs_auto_classify_uncat'] ) && check_admin_referer( 'hs_cleanup_autopilot_nonce' ) ) {
            $cls_result  = class_exists( CategoryArchitecture::class )
                ? CategoryArchitecture::auto_classify_uncategorized_posts( 150 )
                : array( 'processed' => 0, 'reassigned' => 0 );
            $cleanup_msg = '<div class="notice notice-success is-dismissible"><p><strong>✓ Processed ' . (int) $cls_result['processed'] . ' Uncategorized posts and assigned ' . (int) $cls_result['reassigned'] . ' into verified Pillar Categories!</strong></p></div>';
        }

        if ( isset( $_POST['hs_seed_verified_courses'] ) && check_admin_referer( 'hs_cleanup_autopilot_nonce' ) ) {
            $seed_res = class_exists( VerifiedCoursesSeed::class )
                ? VerifiedCoursesSeed::seed_verified_courses_into_cpt( true )
                : array( 'created' => 0, 'updated' => 0, 'total' => 0 );
            $cleanup_msg = '<div class="notice notice-success is-dismissible"><p><strong>✓ Synchronized ' . (int) $seed_res['total'] . ' Verified Bilingual Courses (Created: ' . (int) $seed_res['created'] . ', Updated: ' . (int) $seed_res['updated'] . ').</strong></p></div>';
        }

        $ai_no_thumb_count = (int) $wpdb->get_var(
            "SELECT COUNT(DISTINCT p.ID) FROM {$wpdb->posts} p
             INNER JOIN {$wpdb->postmeta} pm ON p.ID = pm.post_id AND pm.meta_key = '_hs_ai_generated'
             LEFT JOIN {$wpdb->postmeta} pt ON p.ID = pt.post_id AND pt.meta_key = '_thumbnail_id'
             WHERE p.post_status IN ('publish','draft','pending') AND pt.meta_id IS NULL"
        );
        $timestamped_spam_count = (int) $wpdb->get_var(
            "SELECT COUNT(ID) FROM {$wpdb->posts}
             WHERE post_type IN ('post', 'tutorials')
             AND post_status IN ('publish', 'draft', 'pending')
             AND post_title REGEXP '20[0-9]{2}-[0-9]{2}-[0-9]{2}'"
        );
        $uncat_term  = get_category_by_slug( 'uncategorized' );
        $uncat_count = ( $uncat_term instanceof WP_Term ) ? (int) $uncat_term->count : 0;

        $bots           = BotEcosystem::get_all_bots();
        $profiles       = AutopilotRegistry::get_bot_profiles();
        $bot_cfgs       = AutopilotScheduler::get_all_bot_configs();
        $bot_masks      = AutopilotScheduler::get_all_bot_secret_masks();
        $guard          = AutopilotScheduler::get_global_guard();
        $daily          = AutopilotScheduler::get_daily_counts();
        $logs           = BotEcosystem::get_logs();
        $is_killed      = UniversalFactoryAndEmergencyManager::is_emergency_stopped();
        $ap_enabled     = (bool) get_option( 'hs_enable_ai_autopilot', true );
        $is_running     = ( ! $is_killed && $ap_enabled );
        $bot_nonce      = wp_create_nonce( 'hs_bot_admin_nonce' );
        $api_nonce      = wp_create_nonce( 'hs_api_admin_nonce' );
        $rest_nonce     = wp_create_nonce( 'wp_rest' );
        $active_key_cnt = ApiRotationManager::count_total_active_keys();
        $next_cron_ts   = (int) wp_next_scheduled( 'hs_core_autopilot_cron_tick' );
        $last_diag      = UniversalAutopilotEngine::get_last_diag();
        $thumb_audit    = VisualAssetFactory::get_thumbnail_audit_stats();
        $cf_snap        = class_exists( CloudflareThumbnailEngine::class ) ? CloudflareThumbnailEngine::get_admin_snapshot() : array();

        $snap           = ApiRotationManager::get_matrix_snapshot();
        $pools          = $snap['pools'];
        $telemetry      = $snap['telemetry'];
        $rot_cfg        = $snap['config'];
        $cooldowns      = $snap['cooldowns'];
        $usage          = $snap['usage'];
        $now            = time();

        // Build safe masked dropdown choices for Pool Key Selector inside bots
        $pool_key_options = array();
        foreach ( $pools as $p_slug => $p_data ) {
            foreach ( (array) ( $p_data['keys'] ?? array() ) as $pk ) {
                $kid   = (string) ( $pk['id'] ?? '' );
                $last4 = substr( (string) ( $pk['key'] ?? '' ), -4 );
                $hlth  = (string) ( $pk['health'] ?? 'ok' );
                if ( '' !== $kid ) {
                    $pool_key_options[ $kid ] = sprintf(
                        '[%s] %s (****%s)%s',
                        strtoupper( $p_slug ),
                        (string) ( $pk['label'] ?? 'Key' ),
                        $last4,
                        'no_billing' === $hlth ? ' - NO CREDITS' : ''
                    );
                }
            }
        }

        $preferred_models_list = array(
            'auto'                                       => 'Auto-Select Best Active Model (Recommended)',
            'gemini-3.5-flash-lite'                      => 'Gemini 3.5 Flash-Lite (500 RPD · Fast & Reliable)',
            'gemini-3.1-flash-lite'                      => 'Gemini 3.1 Flash-Lite (500 RPD · High Quota)',
            'gemini-4-hydrogen'                          => 'Gemini 4 Hydrogen (20 RPD · Flagship Quality)',
            'gemini-3.8-flash'                           => 'Gemini 3.8 Flash (20 RPD · Deep Writer)',
            'gemini-3-flash'                             => 'Gemini 3 Flash (20 RPD · Balanced)',
            'gemma-4-31b-it'                             => 'Gemma 4 31B IT (14.4K RPD · AIza Key Only)',
            'llama-3.1-8b-instant'                       => 'Groq Llama 3.1 8B Instant (Ultra-Fast Backup)',
            'meta-llama/llama-4-scout-17b-16e-instruct'  => 'Groq Llama 4 Scout 17B',
            'qwen/qwen3-32b'                             => 'Groq Qwen 3 32B',
        );

        $pending_ai_posts = get_posts( array(
            'post_type'      => array( 'post', 'tutorials', 'code', 'projects', 'cyber', 'device_review', 'device_price', 'tech_news', 'troubleshooting', 'hs_question' ),
            'post_status'    => array( 'pending', 'draft' ),
            'posts_per_page' => 25,
            'meta_query'     => array( array( 'key' => '_hs_ai_generated', 'compare' => 'EXISTS' ) ),
            'orderby'        => 'date',
            'order'          => 'DESC',
        ) );
        $bot_total_cnt = count( $profiles );
        ?>
        <style>
            .hs-admin-wrap,.hs-admin-wrap *{box-sizing:border-box}
            .hs-switch-row{display:flex;align-items:center;justify-content:space-between;gap:10px;cursor:pointer;user-select:none}
            .hs-switch{position:relative;display:inline-block;width:46px;height:25px;flex-shrink:0}
            .hs-switch input{opacity:0;width:0;height:0;position:absolute}
            .hs-slider{position:absolute;inset:0;background:#475569;border-radius:999px;transition:.2s;border:1px solid #64748b}
            .hs-slider:before{content:"";position:absolute;height:19px;width:19px;left:2px;top:2px;background:#f8fafc;border-radius:50%;transition:.2s}
            .hs-switch input:checked + .hs-slider{background:#10b981;border-color:#34d399;box-shadow:0 0 10px rgba(16,185,129,.45)}
            .hs-switch input:checked + .hs-slider:before{transform:translateX(21px);background:#050811}
            .hs-state-badge{font-size:10.5px;font-weight:800;letter-spacing:.04em;padding:3px 8px;border-radius:6px;text-transform:uppercase;display:inline-flex;align-items:center;gap:4px}
            .hs-state-badge.is-on{background:rgba(16,185,129,.18);color:#34d399;border:1px solid rgba(16,185,129,.5)}
            .hs-state-badge.is-off{background:rgba(239,68,68,.18);color:#fca5a5;border:1px solid rgba(239,68,68,.45)}
            .hs-hub-tabs{display:flex;gap:8px;flex-wrap:wrap;margin:16px 0}
            .hs-hub-tab-btn{padding:10px 16px;border-radius:10px;border:1px solid #1e293b;background:#0b1120;color:#cbd5e1;font-weight:700;font-size:13px;cursor:pointer;transition:.15s;display:inline-flex;align-items:center;gap:7px}
            .hs-hub-tab-btn:hover{border-color:#00f5d4;color:#fff}
            .hs-hub-tab-btn.is-active{background:#00f5d4;color:#050811;border-color:#00f5d4;font-weight:800}
            .hs-tab-panel{display:none}
            .hs-tab-panel.is-active{display:block}
            .hs-bot-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(min(100%,310px),1fr));gap:14px;margin-bottom:24px}
            .hs-two-col{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,300px),1fr));gap:14px;margin-bottom:20px}
            .hs-pool-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(min(100%,300px),1fr));gap:14px}
            .hs-bot-key-box{background:#050811;border:1px solid #1e293b;border-radius:9px;padding:10px;display:flex;flex-direction:column;gap:7px}
            .hs-bot-key-box summary{cursor:pointer;font-size:11.5px;font-weight:700;color:#38bdf8;list-style:none;display:flex;justify-content:space-between;align-items:center;gap:8px}
            .hs-bot-key-box summary::-webkit-details-marker{display:none}
            .hs-health-ok{background:rgba(16,185,129,.16);color:#34d399;border:1px solid rgba(16,185,129,.4)}
            .hs-health-cool{background:rgba(245,158,11,.18);color:#fcd34d;border:1px solid rgba(245,158,11,.45)}
            .hs-health-dead{background:rgba(239,68,68,.2);color:#fca5a5;border:1px solid rgba(239,68,68,.5)}
            .hs-master-paused-note{display:<?php echo $is_running ? 'none' : 'inline-block'; ?>;font-size:10px;font-weight:700;color:#fca5a5;background:rgba(239,68,68,.16);border:1px solid rgba(239,68,68,.35);padding:2px 6px;border-radius:5px}
        </style>

        <div class="wrap hs-admin-wrap" style="max-width:1240px;color:#e2e8f0;">
            <?php echo $cleanup_msg; ?>

            <!-- MASTER AUTOMATION POWER BAR (CRYSTAL-CLEAR ON / OFF GREEN-RED INDICATOR) -->
            <div id="hs-master-bar" style="background:#0b1120;padding:18px;border-radius:14px;border:2px solid <?php echo $is_running ? '#10b981' : '#ef4444'; ?>;margin-bottom:16px;">
                <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:14px;margin-bottom:14px;">
                    <div>
                        <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;margin-bottom:8px;">
                            <span id="hs-master-status-pill" style="display:inline-flex;align-items:center;gap:7px;padding:5px 12px;border-radius:8px;font-size:12px;font-weight:800;background:<?php echo $is_running ? 'rgba(16,185,129,0.2)' : 'rgba(239,68,68,0.22)'; ?>;color:<?php echo $is_running ? '#34d399' : '#fca5a5'; ?>;border:1px solid <?php echo $is_running ? '#10b981' : '#ef4444'; ?>;">
                                <?php echo $is_running ? '🟢 MASTER AUTOMATION: ON & ACTIVE' : '🔴 MASTER AUTOMATION: OFF / PAUSED'; ?>
                            </span>
                            <span style="font-size:11px;color:#94a3b8;font-family:monospace;">Theme v<?php echo esc_html( HS_THEME_VERSION ); ?></span>
                        </div>
                        <h1 style="color:#fff;margin:0 0 6px;font-size:20px;">🤖 Unified AI Autopilot &amp; API Key Command Center</h1>
                        <p style="color:#94a3b8;font-size:12.5px;margin:0;font-variant-numeric:tabular-nums;">
                            Today: <strong style="color:#00f5d4;"><?php echo (int) $daily['total']; ?> / <?php echo (int) $guard['global_daily_cap']; ?> posts</strong>
                            · Pool Keys: <strong style="color:<?php echo $active_key_cnt > 0 ? '#10b981' : '#f43f5e'; ?>;"><?php echo (int) $active_key_cnt; ?></strong>
                            · Dedicated Bot Keys: <strong style="color:#38bdf8;"><?php echo count( $bot_masks ); ?></strong>
                            · Next Cron: <strong id="hs-next-cron-label" style="color:#38bdf8;"><?php echo ( $is_running && $next_cron_ts > 0 ) ? esc_html( gmdate( 'H:i:s', $next_cron_ts ) . ' UTC' ) : 'Paused / Not Scheduled'; ?></strong>
                        </p>
                    </div>

                    <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;">
                        <label style="display:inline-flex;align-items:center;gap:8px;background:#050811;padding:7px 12px;border-radius:10px;border:1px solid #1e293b;cursor:pointer;">
                            <span style="font-size:11.5px;font-weight:800;color:#e2e8f0;">Master Power</span>
                            <span id="hs-master-power-badge" class="hs-state-badge <?php echo $is_running ? 'is-on' : 'is-off'; ?>"><?php echo $is_running ? 'ON' : 'OFF'; ?></span>
                            <span class="hs-switch">
                                <input type="checkbox" id="hs-master-power-switch" <?php checked( $is_running ); ?> />
                                <span class="hs-slider"></span>
                            </span>
                        </label>

                        <button type="button" id="hs-master-power-btn" data-running="<?php echo $is_running ? '1' : '0'; ?>"
                            style="padding:9px 16px;border-radius:10px;border:none;font-weight:800;cursor:pointer;background:<?php echo $is_running ? '#ef4444' : '#10b981'; ?>;color:<?php echo $is_running ? '#ffffff' : '#050811'; ?>;">
                            <?php echo $is_running ? '🔴 Turn OFF Automation' : '🟢 Turn ON Automation'; ?>
                        </button>

                        <form method="post" action="<?php echo esc_url( $page_url ); ?>" style="display:inline-block;margin:0;">
                            <?php wp_nonce_field( 'hs_cleanup_autopilot_nonce' ); ?>
                            <button type="submit" name="hs_form_clear_cooldowns" value="1" class="button button-secondary">🔄 Reset Cooldowns</button>
                        </form>
                    </div>
                </div>

                <?php if ( ! empty( $last_diag['message'] ) ) : ?>
                    <div style="margin-bottom:12px;padding:9px 12px;border-radius:8px;background:#050811;border:1px solid <?php echo ! empty( $last_diag['success'] ) ? '#10b981' : '#f59e0b'; ?>;font-size:12px;color:#cbd5e1;">
                        <strong>Last Engine Log (<?php echo esc_html( (string) ( $last_diag['bot_id'] ?? 'cron' ) ); ?> @ <?php echo esc_html( (string) ( $last_diag['time'] ?? '' ) ); ?> UTC):</strong>
                        <?php echo esc_html( (string) $last_diag['message'] ); ?>
                    </div>
                <?php endif; ?>

                <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,205px),1fr));gap:10px;background:#050811;padding:12px;border-radius:10px;border:1px solid #1e293b;">
                    <label class="hs-switch-row" style="font-size:12px;color:#e2e8f0;">
                        <span><strong>Auto-Cron Schedule</strong></span>
                        <span style="display:inline-flex;align-items:center;gap:6px;">
                            <span class="hs-state-badge <?php echo $is_running ? 'is-on' : 'is-off'; ?>"><?php echo $is_running ? 'ON' : 'OFF'; ?></span>
                            <span class="hs-switch"><input type="checkbox" class="hs-toggle-watch" id="hs-ap-global-enable" <?php checked( $is_running ); ?> /><span class="hs-slider"></span></span>
                        </span>
                    </label>
                    <label class="hs-switch-row" style="font-size:12px;color:#e2e8f0;">
                        <span><strong>AdSense Shield</strong></span>
                        <span style="display:inline-flex;align-items:center;gap:6px;">
                            <span class="hs-state-badge <?php echo ! empty( $guard['adsense_pre_approval_mode'] ) ? 'is-on' : 'is-off'; ?>"><?php echo ! empty( $guard['adsense_pre_approval_mode'] ) ? 'ON' : 'OFF'; ?></span>
                            <span class="hs-switch"><input type="checkbox" class="hs-toggle-watch" id="hs-ap-pre-approval" <?php checked( ! empty( $guard['adsense_pre_approval_mode'] ) ); ?> /><span class="hs-slider"></span></span>
                        </span>
                    </label>
                    <label class="hs-switch-row" style="font-size:12px;color:#e2e8f0;">
                        <span>WebP Thumbnail</span>
                        <span style="display:inline-flex;align-items:center;gap:6px;">
                            <span class="hs-state-badge <?php echo ! empty( $guard['enforce_thumbnail'] ) ? 'is-on' : 'is-off'; ?>"><?php echo ! empty( $guard['enforce_thumbnail'] ) ? 'ON' : 'OFF'; ?></span>
                            <span class="hs-switch"><input type="checkbox" class="hs-toggle-watch" id="hs-ap-req-thumb" <?php checked( ! empty( $guard['enforce_thumbnail'] ) ); ?> /><span class="hs-slider"></span></span>
                        </span>
                    </label>
                    <label class="hs-switch-row" style="font-size:12px;color:#e2e8f0;">
                        <span>Auto Internal Links</span>
                        <span style="display:inline-flex;align-items:center;gap:6px;">
                            <span class="hs-state-badge <?php echo ! empty( $guard['enforce_internal_links'] ) ? 'is-on' : 'is-off'; ?>"><?php echo ! empty( $guard['enforce_internal_links'] ) ? 'ON' : 'OFF'; ?></span>
                            <span class="hs-switch"><input type="checkbox" class="hs-toggle-watch" id="hs-ap-req-links" <?php checked( ! empty( $guard['enforce_internal_links'] ) ); ?> /><span class="hs-slider"></span></span>
                        </span>
                    </label>
                    <label style="font-size:11.5px;color:#94a3b8;">
                        Global Daily Cap
                        <input type="number" id="hs-ap-global-cap" min="1" max="50" value="<?php echo (int) $guard['global_daily_cap']; ?>" style="width:100%;margin-top:3px;background:#0b1120;color:#fff;border:1px solid #334155;border-radius:6px;padding:4px 8px;" />
                    </label>
                    <label style="font-size:11.5px;color:#94a3b8;">
                        Jitter Window (±Mins)
                        <input type="number" id="hs-ap-jitter" min="0" max="60" value="<?php echo (int) $guard['jitter_minutes']; ?>" style="width:100%;margin-top:3px;background:#0b1120;color:#fff;border:1px solid #334155;border-radius:6px;padding:4px 8px;" />
                    </label>
                </div>

                <div style="margin-top:12px;display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                    <button type="button" id="hs-save-all-bots-btn" class="button button-primary" style="background:#00f5d4;border-color:#00f5d4;color:#050811;font-weight:800;">💾 Save All Settings &amp; <?php echo (int) $bot_total_cnt; ?> Bots</button>
                    <button type="button" id="hs-save-global-guard-btn" class="button button-secondary">💾 Save Global Only</button>
                    <button type="button" id="hs-run-due-now-btn" class="button button-primary" style="background:#10b981;border-color:#10b981;color:#050811;font-weight:800;">⚡ Run Next Due Pipeline Now</button>
                    <form method="post" action="<?php echo esc_url( $page_url ); ?>" style="display:inline-block;margin:0;">
                        <?php wp_nonce_field( 'hs_cleanup_autopilot_nonce' ); ?>
                        <button type="submit" name="hs_form_toggle_kill" value="<?php echo $is_running ? '1' : '0'; ?>" class="button button-secondary" title="Direct server form toggle if needed">
                            <?php echo $is_running ? '⛔ Force Pause (POST)' : '▶ Force Resume (POST)'; ?>
                        </button>
                    </form>
                    <span id="hs-global-guard-msg" style="font-size:12.5px;font-weight:700;color:#10b981;"></span>
                </div>
            </div>

            <!-- MODULAR 3-TAB BAR -->
            <div class="hs-hub-tabs" role="tablist">
                <button type="button" class="hs-hub-tab-btn <?php echo 'bots' === $active_tab ? 'is-active' : ''; ?>" role="tab" aria-selected="<?php echo 'bots' === $active_tab ? 'true' : 'false'; ?>" data-tab="bots">
                    🤖 <?php echo (int) $bot_total_cnt; ?> Autopilot Bots
                </button>
                <button type="button" class="hs-hub-tab-btn <?php echo 'keys' === $active_tab ? 'is-active' : ''; ?>" role="tab" aria-selected="<?php echo 'keys' === $active_tab ? 'true' : 'false'; ?>" data-tab="keys">
                    🔑 API Key Pool &amp; Live Models (<?php echo (int) $active_key_cnt; ?>)
                </button>
                <button type="button" class="hs-hub-tab-btn <?php echo 'hygiene' === $active_tab ? 'is-active' : ''; ?>" role="tab" aria-selected="<?php echo 'hygiene' === $active_tab ? 'true' : 'false'; ?>" data-tab="hygiene">
                    🎨 Thumbnails (<?php echo (int) $thumb_audit['needs_upgrade']; ?>), Hygiene &amp; Logs
                </button>
            </div>

            <!-- TAB 1: 16 MODULAR AUTOPILOT BOTS + PER-BOT DEDICATED API KEY -->
            <div class="hs-tab-panel <?php echo 'bots' === $active_tab ? 'is-active' : ''; ?>" data-panel="bots">
                <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px;margin-bottom:12px;">
                    <h2 style="color:#00f5d4;margin:0;">⚡ <?php echo (int) $bot_total_cnt; ?> Modular Autopilot Bots (Per-Bot Dedicated Key, Model &amp; Schedule)</h2>
                    <span style="font-size:12px;color:#94a3b8;">Each bot can use the Shared Rotation Pool OR its own Dedicated API Key &amp; Model.</span>
                </div>
                <div class="hs-bot-grid">
                    <?php foreach ( $profiles as $bot_id => $p ) :
                        $cfg       = $bot_cfgs[ $bot_id ];
                        $queue     = AutopilotScheduler::get_topic_queue( $bot_id );
                        $today_cnt = (int) ( $daily['bots'][ $bot_id ] ?? 0 );
                        $bot_on    = ! empty( $cfg['enabled'] );
                        $key_mode  = (string) ( $cfg['key_mode'] ?? 'shared_pool' );
                        $pool_kid  = (string) ( $cfg['pool_key_id'] ?? '' );
                        $ded_prov  = (string) ( $cfg['dedicated_provider'] ?? 'auto' );
                        $pref_mdl  = (string) ( $cfg['preferred_model'] ?? 'auto' );
                        $fallback  = ! array_key_exists( 'fallback_to_pool', $cfg ) || ! empty( $cfg['fallback_to_pool'] );
                        $bot_mask  = (string) ( $bot_masks[ $bot_id ] ?? '' );

                        $route_badge_text = 'Shared Pool (Auto)';
                        $route_badge_cls  = '#38bdf8';
                        if ( 'custom_key' === $key_mode && '' !== $bot_mask ) {
                            $route_badge_text = 'Dedicated Key (' . $bot_mask . ')';
                            $route_badge_cls  = '#34d399';
                        } elseif ( 'pool_key' === $key_mode && '' !== $pool_kid ) {
                            $route_badge_text = 'Locked Pool Key';
                            $route_badge_cls  = '#a78bfa';
                        } elseif ( '' !== $bot_mask ) {
                            $route_badge_text = 'Key Saved (' . $bot_mask . ')';
                            $route_badge_cls  = '#34d399';
                        }
                    ?>
                        <div class="hs-bot-card" data-bot-id="<?php echo esc_attr( $bot_id ); ?>" style="background:#0b1120;border:1px solid <?php echo $bot_on ? '#10b981' : '#1e293b'; ?>;border-radius:12px;padding:14px;display:flex;flex-direction:column;gap:9px;">
                            <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:8px;">
                                <div style="min-width:0;">
                                    <div style="font-size:14px;font-weight:800;color:#fff;"><?php echo esc_html( $p['icon'] . ' ' . $p['name'] ); ?></div>
                                    <div style="font-size:11.5px;color:#94a3b8;"><?php echo esc_html( $p['nameBn'] ); ?></div>
                                    <div style="font-size:11px;font-family:monospace;color:#38bdf8;margin-top:3px;">
                                        CPT: <?php echo esc_html( $p['target_cpt'] ); ?><?php echo $p['target_category'] ? ' · ' . esc_html( $p['target_category'] ) : ''; ?> · <?php echo $today_cnt; ?>/<?php echo (int) $cfg['daily_cap']; ?> today
                                    </div>
                                </div>
                                <div style="display:flex;flex-direction:column;align-items:flex-end;gap:4px;flex-shrink:0;">
                                    <label style="display:inline-flex;align-items:center;gap:6px;cursor:pointer;">
                                        <span class="hs-state-badge <?php echo $bot_on ? 'is-on' : 'is-off'; ?>"><?php echo $bot_on ? 'ON' : 'OFF'; ?></span>
                                        <span class="hs-switch">
                                            <input type="checkbox" class="hs-bot-enabled hs-toggle-watch" <?php checked( $bot_on ); ?> />
                                            <span class="hs-slider"></span>
                                        </span>
                                    </label>
                                    <span class="hs-master-paused-note">⏸ Master OFF</span>
                                </div>
                            </div>

                            <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:7px;font-size:11px;">
                                <label style="color:#94a3b8;">Interval (m)
                                    <input type="number" class="hs-bot-interval" min="15" max="10080" value="<?php echo (int) $cfg['interval_minutes']; ?>" style="width:100%;margin-top:2px;background:#050811;color:#fff;border:1px solid #334155;border-radius:6px;padding:4px 6px;" />
                                </label>
                                <label style="color:#94a3b8;">Daily Cap
                                    <input type="number" class="hs-bot-cap" min="1" max="20" value="<?php echo (int) $cfg['daily_cap']; ?>" style="width:100%;margin-top:2px;background:#050811;color:#fff;border:1px solid #334155;border-radius:6px;padding:4px 6px;" />
                                </label>
                                <label style="color:#94a3b8;">Min Score
                                    <input type="number" class="hs-bot-score" min="70" max="99" value="<?php echo (int) $cfg['min_score']; ?>" style="width:100%;margin-top:2px;background:#050811;color:#fff;border:1px solid #334155;border-radius:6px;padding:4px 6px;" />
                                </label>
                            </div>

                            <div style="display:grid;grid-template-columns:1fr 1fr;gap:7px;font-size:11px;">
                                <label style="color:#94a3b8;">Publish Mode
                                    <select class="hs-bot-mode" style="width:100%;margin-top:2px;background:#050811;color:#fff;border:1px solid #334155;border-radius:6px;padding:4px 6px;">
                                        <option value="pending" <?php selected( $cfg['publish_mode'], 'pending' ); ?>>Pending Review</option>
                                        <option value="draft" <?php selected( $cfg['publish_mode'], 'draft' ); ?>>Draft Only</option>
                                        <option value="schedule" <?php selected( $cfg['publish_mode'], 'schedule' ); ?>>Schedule Staggered</option>
                                        <option value="auto_publish" <?php selected( $cfg['publish_mode'], 'auto_publish' ); ?>>Auto-Publish (≥ Score)</option>
                                    </select>
                                </label>
                                <label style="color:#94a3b8;">Language
                                    <select class="hs-bot-lang" style="width:100%;margin-top:2px;background:#050811;color:#fff;border:1px solid #334155;border-radius:6px;padding:4px 6px;">
                                        <option value="bn" <?php selected( $cfg['language'], 'bn' ); ?>>বাংলা (Tech Bangla)</option>
                                        <option value="bilingual" <?php selected( $cfg['language'], 'bilingual' ); ?>>Bilingual (BN + EN)</option>
                                        <option value="en" <?php selected( $cfg['language'], 'en' ); ?>>English (Global SEO)</option>
                                    </select>
                                </label>
                            </div>

                            <!-- PER-BOT DEDICATED API KEY & MODEL OVERRIDE -->
                            <details class="hs-bot-key-box" <?php echo ( 'shared_pool' !== $key_mode || '' !== $bot_mask || 'auto' !== $pref_mdl ) ? 'open' : ''; ?>>
                                <summary>
                                    <span>🔑 Bot API Key &amp; Model</span>
                                    <span class="hs-bot-route-badge" style="color:<?php echo esc_attr( $route_badge_cls ); ?>;font-family:monospace;font-size:10.5px;"><?php echo esc_html( $route_badge_text ); ?></span>
                                </summary>
                                <div style="display:flex;flex-direction:column;gap:6px;margin-top:6px;">
                                    <label style="font-size:11px;color:#94a3b8;">Key Routing Mode
                                        <select class="hs-bot-key-mode" style="width:100%;margin-top:2px;background:#0b1120;color:#fff;border:1px solid #334155;border-radius:6px;padding:4px 6px;">
                                            <option value="shared_pool" <?php selected( $key_mode, 'shared_pool' ); ?>>Shared Rotation Pool (Auto-Failover)</option>
                                            <option value="pool_key" <?php selected( $key_mode, 'pool_key' ); ?>>Pick Specific Key from Pool</option>
                                            <option value="custom_key" <?php selected( $key_mode, 'custom_key' ); ?>>Dedicated Custom API Key (This Bot Only)</option>
                                        </select>
                                    </label>

                                    <div class="hs-bot-pool-wrap" style="display:<?php echo 'pool_key' === $key_mode ? 'block' : 'none'; ?>;">
                                        <label style="font-size:11px;color:#94a3b8;">Pool Key
                                            <select class="hs-bot-pool-id" style="width:100%;margin-top:2px;background:#0b1120;color:#fff;border:1px solid #334155;border-radius:6px;padding:4px 6px;">
                                                <option value="">-- Select Pool Key --</option>
                                                <?php foreach ( $pool_key_options as $pk_id => $pk_label ) : ?>
                                                    <option value="<?php echo esc_attr( $pk_id ); ?>" <?php selected( $pool_kid, $pk_id ); ?>><?php echo esc_html( $pk_label ); ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </label>
                                    </div>

                                    <div class="hs-bot-custom-wrap" style="display:<?php echo ( 'custom_key' === $key_mode || '' !== $bot_mask ) ? 'flex' : 'none'; ?>;flex-direction:column;gap:5px;">
                                        <div style="display:flex;gap:5px;align-items:center;">
                                            <input type="password" autocomplete="new-password" class="hs-bot-custom-key" value=""
                                                placeholder="<?php echo '' !== $bot_mask ? esc_attr( 'Saved: ' . $bot_mask . ' (paste new to replace)' ) : 'Paste AIzaSy..., AQ...., gsk_...'; ?>"
                                                style="flex:1;min-width:0;background:#0b1120;color:#fff;border:1px solid #334155;border-radius:6px;padding:4px 7px;font-size:11px;font-family:monospace;" />
                                            <button type="button" class="button button-small hs-btn-clear-bot-key" style="display:<?php echo '' !== $bot_mask ? 'inline-block' : 'none'; ?>;color:#fca5a5;">Clear</button>
                                        </div>
                                        <label style="font-size:11px;color:#94a3b8;">Dedicated Provider
                                            <select class="hs-bot-ded-provider" style="width:100%;margin-top:2px;background:#0b1120;color:#fff;border:1px solid #334155;border-radius:6px;padding:4px 6px;">
                                                <option value="auto" <?php selected( $ded_prov, 'auto' ); ?>>Auto-Detect from Key Prefix</option>
                                                <option value="gemini" <?php selected( $ded_prov, 'gemini' ); ?>>Google Gemini (AIza / AQ.)</option>
                                                <option value="groq" <?php selected( $ded_prov, 'groq' ); ?>>Groq (gsk_)</option>
                                                <option value="openai" <?php selected( $ded_prov, 'openai' ); ?>>OpenAI</option>
                                                <option value="claude" <?php selected( $ded_prov, 'claude' ); ?>>Anthropic Claude</option>
                                                <option value="deepseek" <?php selected( $ded_prov, 'deepseek' ); ?>>DeepSeek</option>
                                                <option value="mistral" <?php selected( $ded_prov, 'mistral' ); ?>>Mistral AI</option>
                                            </select>
                                        </label>
                                    </div>

                                    <label style="font-size:11px;color:#94a3b8;">Preferred Model
                                        <select class="hs-bot-pref-model" style="width:100%;margin-top:2px;background:#0b1120;color:#fff;border:1px solid #334155;border-radius:6px;padding:4px 6px;">
                                            <?php foreach ( $preferred_models_list as $m_slug => $m_lbl ) : ?>
                                                <option value="<?php echo esc_attr( $m_slug ); ?>" <?php selected( $pref_mdl, $m_slug ); ?>><?php echo esc_html( $m_lbl ); ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </label>

                                    <label style="display:flex;align-items:center;gap:6px;font-size:11px;color:#cbd5e1;">
                                        <input type="checkbox" class="hs-bot-fallback" <?php checked( $fallback ); ?> />
                                        Fallback to Shared Pool if dedicated key hits 429 limit
                                    </label>
                                </div>
                            </details>

                            <label style="display:flex;align-items:center;gap:6px;font-size:11px;color:#94a3b8;">
                                <input type="checkbox" class="hs-bot-grounding" <?php checked( $cfg['search_grounding'] ); ?> />
                                Google Search Grounding (Off recommended on free tier)
                            </label>

                            <label style="font-size:11px;color:#94a3b8;">Topic Queue (<?php echo count( $queue ); ?> queued — 1 per line)
                                <textarea class="hs-bot-queue" rows="2" style="width:100%;margin-top:3px;background:#050811;color:#e2e8f0;border:1px solid #334155;border-radius:6px;padding:6px;font-size:11.5px;"><?php echo esc_textarea( implode( "\n", $queue ) ); ?></textarea>
                            </label>

                            <div style="display:flex;gap:6px;flex-wrap:wrap;">
                                <button type="button" class="button button-small hs-btn-save-bot">💾 Save</button>
                                <button type="button" class="button button-small hs-btn-gen-topics">✨ +12 Topics</button>
                                <button type="button" class="button button-primary button-small hs-btn-run-bot" style="background:#10b981;border-color:#10b981;color:#050811;font-weight:700;">▶ Run 1 Cycle</button>
                            </div>
                            <div class="hs-bot-feedback" style="font-size:11px;font-family:monospace;color:#00f5d4;min-height:14px;">
                                Last: <?php echo $cfg['last_run_at'] ? esc_html( gmdate( 'Y-m-d H:i', $cfg['last_run_at'] ) . ' (' . $cfg['last_status'] . ')' ) : 'Idle'; ?> · Total: <?php echo (int) $cfg['total_generated']; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- TAB 2: API KEY POOL, LIVE MODEL DISCOVERY & PER-KEY DIAGNOSTICS -->
            <div class="hs-tab-panel <?php echo 'keys' === $active_tab ? 'is-active' : ''; ?>" data-panel="keys">
                <div style="background:#0b1120;border:1px solid #38bdf8;border-radius:12px;padding:14px;margin-bottom:16px;font-size:12.5px;color:#cbd5e1;">
                    <strong style="color:#00f5d4;">✅ Active 2026 Models &amp; Quota Note:</strong>
                    Active Free-Tier Gemini models: <code>gemini-3.5-flash-lite</code> (500 RPD), <code>gemini-3.1-flash-lite</code> (500 RPD), <code>gemini-4-hydrogen</code> (20 RPD), <code>gemma-4-31b-it</code> (14.4K RPD).
                    <span style="color:#fbbf24;">Important:</span> Creating multiple API keys inside the <em>same</em> Google Cloud Project shares one daily quota — keys from <em>separate</em> Google Cloud Projects give separate 500 + 500 RPD limits!
                </div>

                <!-- LIVE TELEMETRY -->
                <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,170px),1fr));gap:10px;margin-bottom:16px;">
                    <div style="background:#0b1120;border:1px solid #1e293b;padding:12px;border-radius:10px;">
                        <span style="font-size:11px;color:#94a3b8;display:block;">Total API Requests</span>
                        <strong style="font-size:20px;color:#00f5d4;"><?php echo number_format( (int) $telemetry['total_requests'] ); ?></strong>
                    </div>
                    <div style="background:#0b1120;border:1px solid #1e293b;padding:12px;border-radius:10px;">
                        <span style="font-size:11px;color:#94a3b8;display:block;">Successful Calls</span>
                        <strong style="font-size:20px;color:#10b981;"><?php echo number_format( (int) $telemetry['successful_requests'] ); ?></strong>
                    </div>
                    <div style="background:#0b1120;border:1px solid #1e293b;padding:12px;border-radius:10px;">
                        <span style="font-size:11px;color:#94a3b8;display:block;">429 Slot Rotations</span>
                        <strong style="font-size:20px;color:#f59e0b;"><?php echo number_format( (int) $telemetry['rate_limit_hits'] ); ?></strong>
                    </div>
                    <div style="background:#0b1120;border:1px solid #1e293b;padding:12px;border-radius:10px;">
                        <span style="font-size:11px;color:#94a3b8;display:block;">Active 2D Cooldowns</span>
                        <strong style="font-size:20px;color:#a78bfa;"><?php echo count( array_filter( $cooldowns, static fn( $ts ) => (int) $ts > $now ) ); ?></strong>
                    </div>
                </div>

                <div class="hs-two-col">
                    <div style="background:#0b1120;border:1px solid #1e293b;border-radius:12px;padding:16px;">
                        <h2 style="color:#00f5d4;margin:0 0 8px;font-size:15px;">📥 Bulk Import API Keys (1 Per Line)</h2>
                        <p style="font-size:12px;color:#94a3b8;margin:0 0 8px;">Format: <code>AIzaSy...</code> or <code>Project-A | AIzaSy...</code></p>
                        <select id="hs-bulk-provider" style="width:100%;margin-bottom:8px;background:#050811;color:#fff;border:1px solid #334155;border-radius:6px;padding:6px;">
                            <option value="gemini">Google Gemini (AIzaSy &amp; AQ.)</option>
                            <option value="groq">Groq (gsk_ Llama / Qwen)</option>
                            <option value="openai">OpenAI (Paid Credits Required)</option>
                            <option value="claude">Anthropic Claude (Paid Credits Required)</option>
                            <option value="deepseek">DeepSeek</option>
                            <option value="mistral">Mistral AI</option>
                        </select>
                        <textarea id="hs-bulk-keys" rows="4" placeholder="Project-1 | AIzaSy...&#10;Project-2 | AQ.Ab8..." style="width:100%;background:#050811;color:#e2e8f0;border:1px solid #334155;border-radius:8px;padding:8px;font-family:monospace;font-size:12px;margin-bottom:8px;"></textarea>
                        <label style="display:flex;align-items:center;gap:6px;font-size:12px;margin-bottom:10px;color:#cbd5e1;">
                            <input type="checkbox" id="hs-bulk-billing" /> Keys have Pay-as-you-go Billing enabled (unlocks Pro / Imagen)
                        </label>
                        <div style="display:flex;gap:8px;flex-wrap:wrap;">
                            <button type="button" id="hs-btn-bulk-import" class="button button-primary" style="background:#10b981;border-color:#10b981;color:#050811;font-weight:800;">➕ Import Keys</button>
                            <button type="button" id="hs-btn-import-connectors" class="button button-secondary">🔌 Import WP Connectors</button>
                        </div>
                        <span id="hs-api-msg" style="display:block;margin-top:8px;font-size:12px;color:#00f5d4;"></span>
                    </div>

                    <div style="background:#0b1120;border:1px solid #1e293b;border-radius:12px;padding:16px;">
                        <h2 style="color:#38bdf8;margin:0 0 8px;font-size:15px;">⚙️ 2D Failover Strategy &amp; Live Diagnostics</h2>
                        <label style="display:block;font-size:12px;color:#94a3b8;margin-bottom:8px;">Rotation Priority Mode
                            <select id="hs-rot-strategy" style="width:100%;margin-top:4px;background:#050811;color:#fff;border:1px solid #334155;border-radius:6px;padding:6px;">
                                <option value="quality_first" <?php selected( $rot_cfg['strategy'], 'quality_first' ); ?>>Quality-First: Rotate All Keys on Best Model, then Next Model</option>
                                <option value="key_first" <?php selected( $rot_cfg['strategy'], 'key_first' ); ?>>Key-First: Exhaust All Models on Key #1, then Key #2</option>
                            </select>
                        </label>
                        <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;margin-bottom:8px;">
                            <label style="font-size:12px;color:#94a3b8;">RPM Cooldown (Min)
                                <input type="number" id="hs-rot-rpm" value="<?php echo (int) $rot_cfg['cooldown_minutes_rpm']; ?>" style="width:100%;margin-top:3px;background:#050811;color:#fff;border:1px solid #334155;border-radius:6px;padding:5px;" />
                            </label>
                            <label style="font-size:12px;color:#94a3b8;">RPD Cooldown (Min)
                                <input type="number" id="hs-rot-rpd" value="<?php echo (int) $rot_cfg['cooldown_minutes_rpd']; ?>" style="width:100%;margin-top:3px;background:#050811;color:#fff;border:1px solid #334155;border-radius:6px;padding:5px;" />
                            </label>
                        </div>
                        <label style="display:flex;align-items:center;gap:6px;font-size:12px;margin-bottom:10px;color:#cbd5e1;">
                            <input type="checkbox" id="hs-rot-billing" <?php checked( ! empty( $rot_cfg['billing_models_enabled'] ) ); ?> /> Enable Billing-Only Models Globally (Gemini 3.1/4 Pro)
                        </label>
                        <div style="display:flex;gap:6px;flex-wrap:wrap;">
                            <button type="button" id="hs-btn-save-rot" class="button button-primary">💾 Save Strategy</button>
                            <button type="button" id="hs-btn-test-matrix" class="button button-secondary">⚡ Test Live Matrix</button>
                            <button type="button" id="hs-btn-test-all" class="button button-secondary" style="border-color:#00f5d4;color:#00f5d4;">🧪 Test Every Provider</button>
                            <button type="button" id="hs-btn-discover-models" class="button button-secondary" style="border-color:#38bdf8;color:#38bdf8;">🔍 Auto-Discover Live Models</button>
                            <button type="button" id="hs-btn-clear-cd" class="button button-secondary">🔄 Clear Cooldowns</button>
                        </div>
                        <pre id="hs-test-output" style="margin-top:10px;background:#050811;padding:10px;border-radius:6px;font-size:11px;color:#94a3b8;max-height:175px;overflow:auto;white-space:pre-wrap;">Click "Test Every Provider" or "Auto-Discover Live Models" to inspect active models &amp; quota health.</pre>
                    </div>
                </div>

                <!-- CONFIGURED API KEY POOLS -->
                <h2 style="color:#fff;margin-bottom:10px;">🔑 Configured API Key Pools (UTC: <?php echo esc_html( (string) $usage['date'] ); ?>)</h2>
                <div class="hs-pool-grid">
                    <?php foreach ( $pools as $provider => $pool_data ) : ?>
                        <div style="background:#0b1120;border:1px solid #1e293b;border-radius:12px;padding:14px;">
                            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px;border-bottom:1px solid #1e293b;padding-bottom:8px;">
                                <strong style="color:#00f5d4;font-size:14px;text-transform:uppercase;"><?php echo esc_html( $provider ); ?> POOL</strong>
                                <span style="font-size:11px;font-family:monospace;color:#94a3b8;"><?php echo count( $pool_data['keys'] ?? array() ); ?> Keys</span>
                            </div>
                            <?php if ( empty( $pool_data['keys'] ) ) : ?>
                                <p style="font-size:12px;color:#64748b;margin:0;">No keys configured. Add via Bulk Import above or assign per-bot keys in Tab 1.</p>
                            <?php else : ?>
                                <div style="display:flex;flex-direction:column;gap:8px;">
                                    <?php foreach ( $pool_data['keys'] as $k ) :
                                        $kid        = (string) ( $k['id'] ?? '' );
                                        $k_health   = (string) ( $k['health'] ?? 'ok' );
                                        $last_err   = trim( (string) ( $k['last_error'] ?? '' ) );
                                        $primary_m  = 'gemini' === $provider ? 'gemini-3.5-flash-lite' : ( ApiRotationManager::MODEL_HIERARCHIES[ $provider ][0] ?? '' );
                                        $is_cooling = $kid && $primary_m ? ApiRotationManager::is_pair_blocked( $provider, $kid, $primary_m ) : false;
                                        if ( 'no_billing' === $k_health || 'invalid' === $k_health ) {
                                            $h_cls = 'hs-health-dead';
                                            $h_txt = 'no_billing' === $k_health ? '🔴 NO CREDITS' : '🔴 INVALID';
                                        } elseif ( $is_cooling ) {
                                            $h_cls = 'hs-health-cool';
                                            $h_txt = '🟡 COOLING';
                                        } else {
                                            $h_cls = 'hs-health-ok';
                                            $h_txt = '🟢 OK';
                                        }
                                    ?>
                                        <div class="hs-pool-key-card" style="background:#050811;border:1px solid #1e293b;border-radius:8px;padding:9px;font-size:12px;">
                                            <div style="display:flex;justify-content:space-between;align-items:center;gap:6px;flex-wrap:wrap;">
                                                <div style="display:flex;align-items:center;gap:6px;flex-wrap:wrap;">
                                                    <strong style="color:#fff;"><?php echo esc_html( (string) ( $k['label'] ?? 'Key' ) ); ?></strong>
                                                    <span class="hs-state-badge <?php echo esc_attr( $h_cls ); ?>"><?php echo esc_html( $h_txt ); ?></span>
                                                </div>
                                                <div style="display:flex;gap:5px;">
                                                    <button type="button" class="button button-small hs-btn-test-key" data-provider="<?php echo esc_attr( $provider ); ?>" data-id="<?php echo esc_attr( $kid ); ?>">🧪 Test</button>
                                                    <button type="button" class="button button-small hs-btn-del-key" data-provider="<?php echo esc_attr( $provider ); ?>" data-id="<?php echo esc_attr( $kid ); ?>" style="color:#fb7185;">Remove</button>
                                                </div>
                                            </div>
                                            <div style="font-family:monospace;color:#64748b;font-size:11px;margin-top:4px;">
                                                ****<?php echo esc_html( substr( (string) ( $k['key'] ?? '' ), -4 ) ); ?> · Calls: <?php echo (int) ( $k['usage_count'] ?? 0 ); ?> · Last: <?php echo esc_html( (string) ( ! empty( $k['last_model'] ) ? $k['last_model'] : 'none' ) ); ?>
                                            </div>
                                            <?php if ( '' !== $last_err ) : ?>
                                                <div style="font-size:10.5px;color:#fbbf24;margin-top:3px;word-break:break-word;"><?php echo esc_html( $last_err ); ?></div>
                                            <?php endif; ?>
                                            <div class="hs-single-key-res" style="font-size:11px;font-family:monospace;margin-top:4px;display:none;"></div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- TAB 3: REVIEW QUEUE, CONTENT HYGIENE, DAEMONS & LOGS -->
            <div class="hs-tab-panel <?php echo 'hygiene' === $active_tab ? 'is-active' : ''; ?>" data-panel="hygiene">
                <h2 style="color:#a78bfa;margin:0 0 10px;">📝 AI Review Queue (Pending / Draft Posts)</h2>
                <div style="background:#0b1120;border:1px solid #1e293b;border-radius:12px;overflow-x:auto;margin-bottom:24px;">
                    <table style="width:100%;border-collapse:collapse;font-size:12px;text-align:left;min-width:640px;">
                        <thead>
                            <tr style="background:#050811;color:#a78bfa;border-bottom:1px solid #1e293b;">
                                <th style="padding:10px 14px;">Title</th>
                                <th style="padding:10px 14px;">Type / Status</th>
                                <th style="padding:10px 14px;">Quality</th>
                                <th style="padding:10px 14px;">Words / Img</th>
                                <th style="padding:10px 14px;">Model</th>
                                <th style="padding:10px 14px;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ( empty( $pending_ai_posts ) ) : ?>
                                <tr><td colspan="6" style="padding:16px;color:#64748b;">No pending AI-generated posts waiting for review right now.</td></tr>
                            <?php else : ?>
                                <?php foreach ( $pending_ai_posts as $p_item ) :
                                    $pid    = (int) $p_item->ID;
                                    $qscore = (int) get_post_meta( $pid, '_hs_quality_score', true );
                                    $wcnt   = (int) get_post_meta( $pid, '_hs_word_count', true );
                                    $mdl    = (string) get_post_meta( $pid, '_hs_provenance_model', true );
                                    $has_th = has_post_thumbnail( $pid );
                                ?>
                                    <tr id="hs-qrow-<?php echo $pid; ?>" style="border-bottom:1px solid #1e293b;color:#cbd5e1;">
                                        <td style="padding:10px 14px;font-weight:700;color:#fff;"><?php echo esc_html( $p_item->post_title ); ?></td>
                                        <td style="padding:10px 14px;font-family:monospace;"><?php echo esc_html( $p_item->post_type . ' · ' . $p_item->post_status ); ?></td>
                                        <td style="padding:10px 14px;font-weight:800;color:<?php echo $qscore >= 90 ? '#10b981' : '#f59e0b'; ?>;"><?php echo $qscore; ?>/100</td>
                                        <td style="padding:10px 14px;"><?php echo $wcnt; ?>w · <?php echo $has_th ? '🖼️ WebP OK' : '❌ No Img'; ?></td>
                                        <td style="padding:10px 14px;font-family:monospace;font-size:11px;"><?php echo esc_html( $mdl ); ?></td>
                                        <td style="padding:10px 14px;display:flex;gap:6px;flex-wrap:wrap;">
                                            <a href="<?php echo esc_url( get_edit_post_link( $pid ) ?: '#' ); ?>" target="_blank" class="button button-small">WP Edit</a>
                                            <a href="<?php echo esc_url( add_query_arg( 'edit', $pid, home_url( '/new-post/' ) ) ); ?>" target="_blank" class="button button-small">Studio Edit</a>
                                            <button type="button" class="button button-primary button-small hs-q-act" data-id="<?php echo $pid; ?>" data-act="publish" style="background:#10b981;border-color:#10b981;color:#050811;">Approve &amp; Publish</button>
                                            <button type="button" class="button button-small hs-q-act" data-id="<?php echo $pid; ?>" data-act="trash">Trash</button>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <!-- CLOUDFLARE WORKERS AI FREE THUMBNAIL ENGINE (10,000 NEURONS/DAY) -->
                <?php
                    $cf_enabled = ! empty( $cf_snap['enabled'] );
                    $cf_guard   = (string) ( $cf_snap['guard_state'] ?? 'unconfigured' );
                    $cf_img_td  = (int) ( $cf_snap['images_today'] ?? 0 );
                    $cf_cap     = (int) ( $cf_snap['daily_cap'] ?? 35 );
                    $cf_neu_td  = (int) ( $cf_snap['neurons_today'] ?? 0 );
                    $cf_neu_pct = min( 100, (int) round( ( $cf_neu_td / 10000 ) * 100 ) );
                    $cf_logs    = is_array( $cf_snap['logs'] ?? null ) ? array_slice( $cf_snap['logs'], 0, 12 ) : array();
                    $cf_pill_bg = 'ready' === $cf_guard ? 'rgba(16,185,129,0.18)' : ( 'unconfigured' === $cf_guard ? 'rgba(148,163,184,0.16)' : 'rgba(245,158,11,0.18)' );
                    $cf_pill_fg = 'ready' === $cf_guard ? '#34d399' : ( 'unconfigured' === $cf_guard ? '#cbd5e1' : '#fbbf24' );
                    $cf_pill_tx = 'ready' === $cf_guard ? '🟢 FREE TIER READY' : ( 'unconfigured' === $cf_guard ? '⚪ SETUP REQUIRED' : ( 'cooldown' === $cf_guard ? '🟡 COOLDOWN (' . (int) ( $cf_snap['cooldown_mins'] ?? 10 ) . 'm)' : '🟠 DAILY CAP REACHED' ) );
                ?>
                <div style="background:#0b1120;padding:20px;border-radius:12px;border:1.5px solid #f97316;margin-bottom:24px;">
                    <div style="display:flex;justify-content:space-between;align-items:flex-start;flex-wrap:wrap;gap:12px;margin-bottom:14px;">
                        <div>
                            <h2 style="color:#fb923c;margin:0 0 6px;">☁️ Cloudflare Free AI Thumbnail Studio (<code>flux-1-schnell</code>)</h2>
                            <p style="color:#94a3b8;font-size:12.5px;margin:0;">100% Free Tier (10,000 Neurons/day resetting 00:00 UTC · Zero Billing Card). Auto-crops outputs to crisp 1200×630 WebP &amp; safely falls back to Studio v3 if cap is reached.</p>
                        </div>
                        <span id="hs-cf-guard-pill" style="padding:5px 12px;border-radius:8px;font-size:11.5px;font-weight:800;background:<?php echo esc_attr( $cf_pill_bg ); ?>;color:<?php echo esc_attr( $cf_pill_fg ); ?>;border:1px solid <?php echo esc_attr( $cf_pill_fg ); ?>;">
                            <?php echo esc_html( $cf_pill_tx ); ?>
                        </span>
                    </div>

                    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,220px),1fr));gap:12px;margin-bottom:14px;">
                        <label style="font-size:12px;color:#cbd5e1;font-weight:700;">
                            Cloudflare Account ID
                            <input type="text" id="hs-cf-account-id" value="<?php echo esc_attr( (string) ( $cf_snap['account_id_val'] ?? '' ) ); ?>" placeholder="32-char Cloudflare Account ID" style="width:100%;margin-top:4px;background:#050811;color:#fff;border:1px solid #334155;border-radius:7px;padding:7px 10px;font-family:monospace;font-size:12px;" />
                        </label>
                        <label style="font-size:12px;color:#cbd5e1;font-weight:700;">
                            Workers AI API Token (Masked Server-Side)
                            <input type="password" id="hs-cf-api-token" value="" autocomplete="new-password" placeholder="<?php echo ! empty( $cf_snap['has_token'] ) ? esc_attr( 'Saved: ' . (string) $cf_snap['token_masked'] . ' (leave blank to keep)' ) : 'Paste Cloudflare Workers AI Token'; ?>" style="width:100%;margin-top:4px;background:#050811;color:#fff;border:1px solid #334155;border-radius:7px;padding:7px 10px;font-family:monospace;font-size:12px;" />
                        </label>
                        <label style="font-size:12px;color:#cbd5e1;font-weight:700;">
                            Daily Free Cap (Images / Day)
                            <input type="number" id="hs-cf-daily-cap" min="1" max="60" value="<?php echo (int) $cf_cap; ?>" style="width:100%;margin-top:4px;background:#050811;color:#fff;border:1px solid #334155;border-radius:7px;padding:7px 10px;font-variant-numeric:tabular-nums;" />
                        </label>
                        <label style="font-size:12px;color:#cbd5e1;font-weight:700;">
                            Flux Steps (2–6 · 4 Recommended)
                            <input type="number" id="hs-cf-steps" min="2" max="8" value="<?php echo (int) ( $cf_snap['steps'] ?? 4 ); ?>" style="width:100%;margin-top:4px;background:#050811;color:#fff;border:1px solid #334155;border-radius:7px;padding:7px 10px;font-variant-numeric:tabular-nums;" />
                        </label>
                    </div>

                    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,210px),1fr));gap:10px;background:#050811;padding:12px;border-radius:10px;border:1px solid #1e293b;margin-bottom:14px;">
                        <label class="hs-switch-row" style="font-size:12px;color:#e2e8f0;">
                            <span><strong>Enable Cloudflare AI</strong></span>
                            <span style="display:inline-flex;align-items:center;gap:6px;">
                                <span class="hs-state-badge <?php echo $cf_enabled ? 'is-on' : 'is-off'; ?>"><?php echo $cf_enabled ? 'ON' : 'OFF'; ?></span>
                                <span class="hs-switch"><input type="checkbox" class="hs-toggle-watch" id="hs-cf-enabled" <?php checked( $cf_enabled ); ?> /><span class="hs-slider"></span></span>
                            </span>
                        </label>
                        <label class="hs-switch-row" style="font-size:12px;color:#e2e8f0;">
                            <span>Auto-Generate on Publish</span>
                            <span style="display:inline-flex;align-items:center;gap:6px;">
                                <span class="hs-state-badge <?php echo ! empty( $cf_snap['auto_on_publish'] ) ? 'is-on' : 'is-off'; ?>"><?php echo ! empty( $cf_snap['auto_on_publish'] ) ? 'ON' : 'OFF'; ?></span>
                                <span class="hs-switch"><input type="checkbox" class="hs-toggle-watch" id="hs-cf-auto-pub" <?php checked( ! empty( $cf_snap['auto_on_publish'] ) ); ?> /><span class="hs-slider"></span></span>
                            </span>
                        </label>
                        <label class="hs-switch-row" style="font-size:12px;color:#e2e8f0;">
                            <span>Editorial Category Pill</span>
                            <span style="display:inline-flex;align-items:center;gap:6px;">
                                <span class="hs-state-badge <?php echo ! empty( $cf_snap['overlay_branding'] ) ? 'is-on' : 'is-off'; ?>"><?php echo ! empty( $cf_snap['overlay_branding'] ) ? 'ON' : 'OFF'; ?></span>
                                <span class="hs-switch"><input type="checkbox" class="hs-toggle-watch" id="hs-cf-overlay" <?php checked( ! empty( $cf_snap['overlay_branding'] ) ); ?> /><span class="hs-slider"></span></span>
                            </span>
                        </label>
                    </div>

                    <!-- Live UTC Neuron & Cap Meter -->
                    <div style="background:#050811;border:1px solid #1e293b;border-radius:10px;padding:12px;margin-bottom:14px;font-variant-numeric:tabular-nums;">
                        <div style="display:flex;justify-content:space-between;flex-wrap:wrap;gap:8px;font-size:12px;color:#cbd5e1;margin-bottom:6px;">
                            <span>Images Today: <strong id="hs-cf-img-today" style="color:#fb923c;"><?php echo (int) $cf_img_td; ?> / <?php echo (int) $cf_cap; ?></strong></span>
                            <span>Est. Neurons: <strong id="hs-cf-neu-today" style="color:#38bdf8;">~<?php echo number_format( $cf_neu_td ); ?> / 10,000</strong></span>
                            <span>UTC Reset in: <strong style="color:#10b981;"><?php echo esc_html( (string) ( $cf_snap['reset_in'] ?? '—' ) ); ?></strong></span>
                        </div>
                        <div style="height:8px;border-radius:999px;background:#1e293b;overflow:hidden;">
                            <div id="hs-cf-neu-bar" style="height:100%;width:<?php echo (int) $cf_neu_pct; ?>%;background:linear-gradient(90deg,#10b981,#fb923c);"></div>
                        </div>
                    </div>

                    <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;margin-bottom:14px;">
                        <button type="button" id="hs-cf-save-btn" class="button button-primary" style="background:#fb923c;border-color:#fb923c;color:#050811;font-weight:800;">💾 Save Cloudflare AI Settings</button>
                        <button type="button" id="hs-cf-test-btn" class="button button-secondary" style="border-color:#38bdf8;color:#38bdf8;">🔌 Test Connection (0 Neurons)</button>
                        <div style="display:inline-flex;align-items:center;gap:6px;margin-left:auto;flex-wrap:wrap;">
                            <input type="number" id="hs-cf-manual-pid" placeholder="Post ID (e.g. 1234)" min="1" style="width:150px;background:#050811;color:#fff;border:1px solid #334155;border-radius:7px;padding:5px 9px;" />
                            <button type="button" id="hs-cf-regen-one-btn" class="button button-secondary" style="border-color:#10b981;color:#34d399;font-weight:700;">✨ Generate Cover for Post</button>
                        </div>
                    </div>
                    <div id="hs-cf-status-msg" style="font-size:12.5px;font-weight:700;color:#cbd5e1;margin-bottom:8px;"><?php if ( ! empty( $cf_snap['last_test_msg'] ) ) { echo esc_html( 'Last Test (' . $cf_snap['last_tested_at'] . ' UTC): ' . $cf_snap['last_test_msg'] ); } ?></div>
                    <div id="hs-cf-single-preview" style="margin-bottom:12px;display:none;"></div>

                    <?php if ( ! empty( $cf_logs ) ) : ?>
                        <details style="background:#050811;border:1px solid #1e293b;border-radius:8px;padding:8px 12px;">
                            <summary style="cursor:pointer;font-size:12px;font-weight:700;color:#94a3b8;">📜 Recent Cloudflare AI Cover Logs (<?php echo count( $cf_logs ); ?>)</summary>
                            <div style="overflow-x:auto;margin-top:8px;">
                                <table style="width:100%;border-collapse:collapse;font-size:11.5px;text-align:left;min-width:540px;">
                                    <thead>
                                        <tr style="color:#64748b;border-bottom:1px solid #1e293b;">
                                            <th style="padding:5px 8px;">UTC</th>
                                            <th style="padding:5px 8px;">Post</th>
                                            <th style="padding:5px 8px;">Status</th>
                                            <th style="padding:5px 8px;">Neurons</th>
                                            <th style="padding:5px 8px;">Time</th>
                                            <th style="padding:5px 8px;">Detail</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ( $cf_logs as $cl ) : ?>
                                            <tr style="border-bottom:1px solid #0f172a;color:#cbd5e1;">
                                                <td style="padding:5px 8px;font-family:monospace;"><?php echo esc_html( (string) ( $cl['time_utc'] ?? '' ) ); ?></td>
                                                <td style="padding:5px 8px;">#<?php echo (int) ( $cl['post_id'] ?? 0 ); ?> · <?php echo esc_html( (string) ( $cl['title'] ?? '' ) ); ?></td>
                                                <td style="padding:5px 8px;font-weight:700;color:<?php echo 'ok' === ( $cl['status'] ?? '' ) ? '#34d399' : '#fbbf24'; ?>;"><?php echo esc_html( strtoupper( (string) ( $cl['status'] ?? '' ) ) ); ?></td>
                                                <td style="padding:5px 8px;font-family:monospace;"><?php echo (int) ( $cl['neurons'] ?? 0 ); ?></td>
                                                <td style="padding:5px 8px;font-family:monospace;"><?php echo (int) ( $cl['duration_ms'] ?? 0 ); ?>ms</td>
                                                <td style="padding:5px 8px;color:#94a3b8;"><?php echo esc_html( (string) ( $cl['message'] ?? '' ) ); ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </details>
                    <?php endif; ?>
                </div>

                <!-- PRO FEATURED THUMBNAIL STUDIO v3 & BULK REPAIR ENGINE -->
                <div style="background:#0b1120;padding:20px;border-radius:12px;border:1.5px solid #38bdf8;margin-bottom:24px;">
                    <div style="display:flex;justify-content:space-between;align-items:flex-start;flex-wrap:wrap;gap:12px;margin-bottom:14px;">
                        <div>
                            <h2 style="color:#38bdf8;margin:0 0 6px;">🎨 Pro Featured Thumbnail Studio (v3.0) &amp; Bulk Repair Engine</h2>
                            <p style="color:#94a3b8;font-size:13px;margin:0;">Upgrade dark/broken or missing thumbnails across ALL published Articles &amp; CPTs using Cloudflare Free AI (when active &amp; within daily cap) + crisp Studio v3 WebP fallback.</p>
                        </div>
                        <span id="hs-thumb-v2-pill" style="padding:5px 12px;border-radius:8px;font-size:11.5px;font-weight:800;background:rgba(56,189,248,0.16);border:1px solid #38bdf8;color:#7dd3fc;">
                            Studio v3 / AI Ready: <strong id="hs-stat-v2"><?php echo (int) $thumb_audit['upgraded_v2']; ?></strong> / <span id="hs-stat-total"><?php echo (int) $thumb_audit['total_published']; ?></span>
                        </span>
                    </div>

                    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:10px;margin-bottom:14px;font-variant-numeric:tabular-nums;">
                        <div style="background:#050811;border:1px solid #1e293b;border-radius:8px;padding:10px;">
                            <span style="font-size:11px;color:#94a3b8;display:block;">Published Content</span>
                            <strong style="font-size:20px;color:#fff;"><?php echo number_format( (int) $thumb_audit['total_published'] ); ?></strong>
                        </div>
                        <div style="background:#050811;border:1px solid #1e293b;border-radius:8px;padding:10px;">
                            <span style="font-size:11px;color:#94a3b8;display:block;">Missing Thumbnail</span>
                            <strong id="hs-stat-missing" style="font-size:20px;color:#f43f5e;"><?php echo number_format( (int) $thumb_audit['missing_thumb'] ); ?></strong>
                        </div>
                        <div style="background:#050811;border:1px solid #1e293b;border-radius:8px;padding:10px;">
                            <span style="font-size:11px;color:#94a3b8;display:block;">Old / Dark Covers</span>
                            <strong id="hs-stat-legacy" style="font-size:20px;color:#fbbf24;"><?php echo number_format( (int) $thumb_audit['legacy_or_dark'] ); ?></strong>
                        </div>
                        <div style="background:#050811;border:1px solid #1e293b;border-radius:8px;padding:10px;">
                            <span style="font-size:11px;color:#94a3b8;display:block;">Studio v2 Ready</span>
                            <strong id="hs-stat-ready" style="font-size:20px;color:#10b981;"><?php echo number_format( (int) $thumb_audit['upgraded_v2'] ); ?></strong>
                        </div>
                    </div>

                    <?php
                        $cf_rem_today = max( 0, $cf_cap - $cf_img_td );
                        $banner_bg    = 'ready' === $cf_guard ? 'rgba(16,185,129,0.12)' : 'rgba(245,158,11,0.12)';
                        $banner_bd    = 'ready' === $cf_guard ? 'rgba(16,185,129,0.45)' : 'rgba(245,158,11,0.45)';
                        $banner_fg    = 'ready' === $cf_guard ? '#34d399' : '#fbbf24';
                        $banner_tx    = 'ready' === $cf_guard
                            ? sprintf( '☁️ Active Engine: Cloudflare Flux-1-Schnell AI (%d remaining today / %d cap) · Studio v3.1 fallback ready.', $cf_rem_today, $cf_cap )
                            : sprintf( '🎨 Active Engine: Studio v3.1 Full-Bleed Artwork — Cloudflare AI is %s. Enable Cloudflare AI above & Save to generate Flux AI covers.', strtoupper( str_replace( '_', ' ', $cf_guard ) ) );
                    ?>
                    <div id="hs-bulk-engine-banner" style="background:<?php echo esc_attr( $banner_bg ); ?>;border:1px solid <?php echo esc_attr( $banner_bd ); ?>;color:<?php echo esc_attr( $banner_fg ); ?>;border-radius:8px;padding:9px 12px;font-size:12.5px;font-weight:700;margin-bottom:12px;">
                        <?php echo esc_html( $banner_tx ); ?>
                    </div>

                    <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;margin-bottom:12px;">
                        <label style="font-size:12px;color:#cbd5e1;font-weight:700;">
                            Scope:
                            <select id="hs-thumb-repair-scope" style="margin-left:6px;background:#050811;color:#fff;border:1px solid #334155;border-radius:7px;padding:6px 10px;">
                                <option value="all_unupgraded" selected>Upgrade Missing + All Old/Dark Covers (Recommended)</option>
                                <option value="missing_only">Repair Missing Thumbnails Only</option>
                                <option value="force_all">Force Regenerate Every Published Post</option>
                            </select>
                        </label>
                        <label style="display:inline-flex;align-items:center;gap:6px;font-size:12px;color:#e2e8f0;background:#050811;border:1px solid #334155;padding:6px 10px;border-radius:7px;cursor:pointer;">
                            <input type="checkbox" id="hs-thumb-cf-only" />
                            <span>Cloudflare AI Only (pause if OFF/cap hit)</span>
                        </label>
                        <button type="button" id="hs-start-thumb-repair" class="button button-primary" style="background:#38bdf8;border-color:#38bdf8;color:#050811;font-weight:800;">
                            🚀 Start Bulk Thumbnail Repair &amp; Upgrade
                        </button>
                        <button type="button" id="hs-stop-thumb-repair" class="button button-secondary" style="display:none;color:#fb7185;">
                            ⏹ Pause Batch
                        </button>
                        <span id="hs-thumb-repair-status" style="font-size:12.5px;font-weight:700;color:#7dd3fc;"></span>
                    </div>

                    <div id="hs-thumb-progress-wrap" style="display:none;background:#050811;border:1px solid #1e293b;border-radius:8px;padding:10px;margin-bottom:10px;">
                        <div style="display:flex;justify-content:space-between;font-size:11.5px;color:#cbd5e1;margin-bottom:6px;font-family:monospace;">
                            <span id="hs-thumb-prog-label">Starting batch...</span>
                            <span id="hs-thumb-prog-pct">0%</span>
                        </div>
                        <div style="height:10px;border-radius:999px;background:#1e293b;overflow:hidden;">
                            <div id="hs-thumb-prog-bar" style="height:100%;width:0%;background:linear-gradient(90deg,#38bdf8,#10b981);transition:width .25s ease;"></div>
                        </div>
                    </div>

                    <div id="hs-thumb-preview-strip" style="display:grid;grid-template-columns:repeat(auto-fill,minmax(160px,1fr));gap:10px;"></div>
                </div>

                <div style="background:#0b1120;padding:18px;border-radius:12px;border:1px solid #f43f5e;margin-bottom:24px;">
                    <h2 style="color:#fb7185;margin:0 0 8px;">Content Hygiene, Taxonomy &amp; Anti-Spam Studio</h2>
                    <p style="color:#94a3b8;font-size:13px;margin:0 0 12px;font-variant-numeric:tabular-nums;">
                        Detected <strong style="color:#fff;"><?php echo number_format( $timestamped_spam_count ); ?></strong> timestamped duplicate posts,
                        <strong style="color:#fff;"><?php echo number_format( $ai_no_thumb_count ); ?></strong> AI posts without featured images, and
                        <strong style="color:#fbbf24;"><?php echo number_format( $uncat_count ); ?></strong> Uncategorized posts.
                    </p>
                    <form method="post" action="<?php echo esc_url( $page_url ); ?>" style="display:flex;gap:10px;flex-wrap:wrap;">
                        <?php wp_nonce_field( 'hs_cleanup_autopilot_nonce' ); ?>
                        <button type="submit" name="hs_kill_autopilot_crons" value="1" class="button button-secondary">⛔ Stop All Autopilot Crons</button>
                        <button type="submit" name="hs_auto_classify_uncat" value="1" class="button button-primary" style="background:#0284c7;border-color:#0284c7;">📂 Auto-Classify Uncategorized (150)</button>
                        <button type="submit" name="hs_trash_timestamped_drafts" value="1" class="button button-primary" style="background:#d97706;border-color:#d97706;">🧹 Trash Timestamped Spam (250)</button>
                        <?php if ( $ai_no_thumb_count > 0 ) : ?>
                            <button type="submit" name="hs_trash_thin_autoposts" value="1" class="button button-primary" style="background:#ef4444;border-color:#ef4444;">🗑️ Trash Thin No-Image AI Posts</button>
                        <?php endif; ?>
                        <button type="submit" name="hs_seed_verified_courses" value="1" class="button button-primary" style="background:#10b981;border-color:#10b981;color:#060911;font-weight:700;">🎓 Sync Verified Courses</button>
                    </form>
                </div>

                <h2 style="color:#00f5d4;margin-bottom:10px;">🛡️ Background Maintenance Daemons</h2>
                <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(min(100%,210px),1fr));gap:12px;margin-bottom:24px;">
                    <?php foreach ( $bots as $b ) : ?>
                        <div style="background:#0b1120;border:1px solid #1e293b;border-radius:10px;padding:12px;">
                            <strong style="color:#00f5d4;font-size:13px;display:block;"><?php echo esc_html( $b['nameEn'] ); ?></strong>
                            <span style="font-size:11px;color:#94a3b8;display:block;margin:4px 0;"><?php echo esc_html( $b['frequency'] ); ?> · <?php echo esc_html( $b['lastRun'] ); ?></span>
                            <span style="font-size:11px;color:#cbd5e1;">Processed: <?php echo (int) $b['itemsProcessed']; ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>

                <h2 style="color:#f59e0b;margin-bottom:10px;">📋 Real Execution &amp; Audit Telemetry</h2>
                <div style="background:#050811;border:1px solid #1e293b;border-radius:12px;padding:14px;max-height:240px;overflow-y:auto;font-family:monospace;font-size:12px;">
                    <?php if ( empty( $logs ) ) : ?>
                        <div style="color:#64748b;">No autopilot executions recorded yet.</div>
                    <?php else : ?>
                        <?php foreach ( $logs as $l ) : ?>
                            <div style="padding:6px 0;border-bottom:1px solid #111827;display:flex;gap:12px;flex-wrap:wrap;">
                                <span style="color:#64748b;">[<?php echo esc_html( $l['timestamp'] ); ?>]</span>
                                <strong style="color:#00f5d4;"><?php echo esc_html( $l['bot_name'] ); ?>:</strong>
                                <span style="color:#e2e8f0;"><?php echo esc_html( $l['details'] ); ?></span>
                                <span style="color:#a78bfa;margin-left:auto;"><?php echo esc_html( (string) $l['duration_ms'] ); ?>ms</span>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <script>
        (function(){
            const restBase  = <?php echo wp_json_encode( untrailingslashit( rest_url( 'hackersshikkhok/v1' ) ) ); ?>;
            const restNonce = <?php echo wp_json_encode( $rest_nonce ); ?>;
            const ajaxUrl   = <?php echo wp_json_encode( admin_url( 'admin-ajax.php' ) ); ?>;
            const botNonce  = <?php echo wp_json_encode( $bot_nonce ); ?>;
            const apiNonce  = <?php echo wp_json_encode( $api_nonce ); ?>;
            const botCount  = <?php echo (int) $bot_total_cnt; ?>;

            function cleanErrText(txt, status){
                const clean = String(txt || '').replace(/<[^>]*>/g, ' ').replace(/\s+/g, ' ').trim();
                return 'HTTP ' + status + (clean ? ': ' + clean.slice(0, 140) : '');
            }

            async function postUnified(restPath, ajaxAction, nonceVal, data){
                try {
                    const r = await fetch(restBase + restPath, {
                        method: 'POST',
                        credentials: 'same-origin',
                        headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': restNonce },
                        body: JSON.stringify(data || {})
                    });
                    const txt = await r.text();
                    try {
                        const parsed = JSON.parse(txt);
                        if (parsed && typeof parsed.success !== 'undefined') return parsed;
                    } catch (_) {}
                    if (r.status !== 403 && r.status !== 404) {
                        return { success: false, data: { message: cleanErrText(txt, r.status) } };
                    }
                } catch (_) {}

                try {
                    const params = new URLSearchParams();
                    params.append('action', ajaxAction);
                    params.append('nonce', nonceVal);
                    Object.keys(data || {}).forEach(k => {
                        const val = data[k];
                        params.append(k, (val && typeof val === 'object') ? JSON.stringify(val) : String(val ?? ''));
                    });
                    const r2 = await fetch(ajaxUrl, {
                        method: 'POST',
                        credentials: 'same-origin',
                        headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
                        body: params.toString()
                    });
                    const txt2 = await r2.text();
                    try {
                        return JSON.parse(txt2);
                    } catch (_) {
                        return { success: false, data: { message: cleanErrText(txt2, r2.status) } };
                    }
                } catch (err) {
                    return { success: false, data: { message: err?.message || 'Network error' } };
                }
            }

            const postAutopilot = (restPath, ajaxAction, data) => postUnified(restPath, ajaxAction, botNonce, data);
            const postApi       = (restPath, ajaxAction, data) => postUnified(restPath, ajaxAction, apiNonce, data);

            // Tabs
            document.querySelectorAll('.hs-hub-tab-btn').forEach(btn => {
                btn.addEventListener('click', () => {
                    const target = btn.dataset.tab;
                    document.querySelectorAll('.hs-hub-tab-btn').forEach(b => b.classList.toggle('is-active', b.dataset.tab === target));
                    document.querySelectorAll('.hs-tab-panel').forEach(p => p.classList.toggle('is-active', p.dataset.panel === target));
                });
            });

            function syncSwitchVisual(cb){
                const wrap = cb.closest('label');
                const badge = wrap ? wrap.querySelector('.hs-state-badge') : null;
                if (badge) {
                    badge.textContent = cb.checked ? 'ON' : 'OFF';
                    badge.classList.toggle('is-on', cb.checked);
                    badge.classList.toggle('is-off', !cb.checked);
                }
                const card = cb.closest('.hs-bot-card');
                if (card && cb.classList.contains('hs-bot-enabled')) {
                    card.style.borderColor = cb.checked ? '#10b981' : '#1e293b';
                }
            }

            function applyMasterVisualState(running){
                const bar     = document.getElementById('hs-master-bar');
                const pill    = document.getElementById('hs-master-status-pill');
                const pBadge  = document.getElementById('hs-master-power-badge');
                const pSwitch = document.getElementById('hs-master-power-switch');
                const pBtn    = document.getElementById('hs-master-power-btn');
                const cronCb  = document.getElementById('hs-ap-global-enable');
                const cronLbl = document.getElementById('hs-next-cron-label');

                if (bar) bar.style.borderColor = running ? '#10b981' : '#ef4444';
                if (pill) {
                    pill.textContent = running ? '🟢 MASTER AUTOMATION: ON & ACTIVE' : '🔴 MASTER AUTOMATION: OFF / PAUSED';
                    pill.style.background = running ? 'rgba(16,185,129,0.2)' : 'rgba(239,68,68,0.22)';
                    pill.style.color = running ? '#34d399' : '#fca5a5';
                    pill.style.borderColor = running ? '#10b981' : '#ef4444';
                }
                if (pBadge) {
                    pBadge.textContent = running ? 'ON' : 'OFF';
                    pBadge.classList.toggle('is-on', running);
                    pBadge.classList.toggle('is-off', !running);
                }
                if (pSwitch) pSwitch.checked = running;
                if (pBtn) {
                    pBtn.dataset.running = running ? '1' : '0';
                    pBtn.textContent = running ? '🔴 Turn OFF Automation' : '🟢 Turn ON Automation';
                    pBtn.style.background = running ? '#ef4444' : '#10b981';
                    pBtn.style.color = running ? '#ffffff' : '#050811';
                }
                if (cronCb) {
                    cronCb.checked = running;
                    syncSwitchVisual(cronCb);
                }
                if (cronLbl) {
                    cronLbl.textContent = running ? 'Scheduled (Every 15m)' : 'Paused / Not Scheduled';
                }
                document.querySelectorAll('.hs-master-paused-note').forEach(el => {
                    el.style.display = running ? 'none' : 'inline-block';
                });
            }

            const globalMsg = document.getElementById('hs-global-guard-msg');

            function setMasterPower(targetRun){
                const pBtn = document.getElementById('hs-master-power-btn');
                if (pBtn) pBtn.disabled = true;
                globalMsg.style.color = '#38bdf8';
                globalMsg.textContent = targetRun ? 'Turning ON Master Automation & scheduling WP Cron...' : 'Turning OFF Master Automation & pausing crons...';
                postAutopilot('/autopilot/toggle-kill', 'hs_toggle_emergency_kill', { stop: targetRun ? 0 : 1 }).then(res => {
                    if (pBtn) pBtn.disabled = false;
                    if (res.success) {
                        const nowRunning = !!(res.data?.running ?? targetRun);
                        applyMasterVisualState(nowRunning);
                        globalMsg.style.color = nowRunning ? '#10b981' : '#f59e0b';
                        globalMsg.textContent = nowRunning ? '🟢 Master Automation is now ON & ACTIVE!' : '🔴 Master Automation is now OFF / PAUSED.';
                    } else {
                        globalMsg.style.color = '#f43f5e';
                        globalMsg.textContent = '✕ ' + (res.data?.message || 'Toggle failed');
                    }
                });
            }

            const masterSwitch = document.getElementById('hs-master-power-switch');
            const masterBtn    = document.getElementById('hs-master-power-btn');
            if (masterSwitch) {
                masterSwitch.addEventListener('change', () => setMasterPower(masterSwitch.checked));
            }
            if (masterBtn) {
                masterBtn.addEventListener('click', () => setMasterPower(masterBtn.dataset.running !== '1'));
            }

            document.querySelectorAll('.hs-toggle-watch').forEach(cb => {
                cb.addEventListener('change', () => {
                    syncSwitchVisual(cb);
                    if (cb.id === 'hs-ap-global-enable') {
                        setMasterPower(cb.checked);
                    }
                });
            });

            function collectGlobalFields(){
                const masterOn = document.getElementById('hs-master-power-switch')?.checked ? 1 : 0;
                return {
                    enable_ai_autopilot: masterOn,
                    adsense_pre_approval_mode: document.getElementById('hs-ap-pre-approval').checked ? 1 : 0,
                    enforce_thumbnail: document.getElementById('hs-ap-req-thumb').checked ? 1 : 0,
                    enforce_internal_links: document.getElementById('hs-ap-req-links').checked ? 1 : 0,
                    global_daily_cap: document.getElementById('hs-ap-global-cap').value,
                    jitter_minutes: document.getElementById('hs-ap-jitter').value
                };
            }

            function collectBotPayload(card){
                const keyInput = card.querySelector('.hs-bot-custom-key');
                const payload = {
                    enabled: card.querySelector('.hs-bot-enabled').checked ? 1 : 0,
                    interval_minutes: card.querySelector('.hs-bot-interval').value,
                    daily_cap: card.querySelector('.hs-bot-cap').value,
                    min_score: card.querySelector('.hs-bot-score').value,
                    publish_mode: card.querySelector('.hs-bot-mode').value,
                    language: card.querySelector('.hs-bot-lang').value,
                    search_grounding: card.querySelector('.hs-bot-grounding').checked ? 1 : 0,
                    key_mode: card.querySelector('.hs-bot-key-mode').value,
                    pool_key_id: card.querySelector('.hs-bot-pool-id').value,
                    dedicated_provider: card.querySelector('.hs-bot-ded-provider').value,
                    preferred_model: card.querySelector('.hs-bot-pref-model').value,
                    fallback_to_pool: card.querySelector('.hs-bot-fallback').checked ? 1 : 0,
                    topic_queue: card.querySelector('.hs-bot-queue').value
                };
                if (keyInput && keyInput.value.trim() !== '') {
                    payload.dedicated_api_key = keyInput.value.trim();
                }
                return payload;
            }

            function updateBotKeyUI(card, masked){
                const keyInput  = card.querySelector('.hs-bot-custom-key');
                const clearBtn  = card.querySelector('.hs-btn-clear-bot-key');
                const badge     = card.querySelector('.hs-bot-route-badge');
                const mode      = card.querySelector('.hs-bot-key-mode').value;
                if (keyInput) {
                    keyInput.value = '';
                    keyInput.placeholder = masked ? ('Saved: ' + masked + ' (paste new to replace)') : 'Paste AIzaSy..., AQ...., gsk_...';
                }
                if (clearBtn) clearBtn.style.display = masked ? 'inline-block' : 'none';
                if (badge) {
                    if (mode === 'custom_key' && masked) {
                        badge.textContent = 'Dedicated Key (' + masked + ')';
                        badge.style.color = '#34d399';
                    } else if (mode === 'pool_key' && card.querySelector('.hs-bot-pool-id').value) {
                        badge.textContent = 'Locked Pool Key';
                        badge.style.color = '#a78bfa';
                    } else if (masked) {
                        badge.textContent = 'Key Saved (' + masked + ')';
                        badge.style.color = '#34d399';
                    } else {
                        badge.textContent = 'Shared Pool (Auto)';
                        badge.style.color = '#38bdf8';
                    }
                }
            }

            const saveAllBtn = document.getElementById('hs-save-all-bots-btn');
            if(saveAllBtn){
                saveAllBtn.addEventListener('click', function(){
                    saveAllBtn.disabled = true;
                    globalMsg.style.color = '#38bdf8';
                    globalMsg.textContent = 'Saving all ' + botCount + ' bots, dedicated keys & cron schedule...';
                    const botsPayload = {};
                    document.querySelectorAll('.hs-bot-card').forEach(card => {
                        botsPayload[card.dataset.botId] = collectBotPayload(card);
                    });
                    const payload = Object.assign(collectGlobalFields(), { bots: botsPayload, bots_json: JSON.stringify(botsPayload) });
                    postAutopilot('/autopilot/save-all', 'hs_save_all_bots', payload).then(res => {
                        saveAllBtn.disabled = false;
                        if(res.success){
                            globalMsg.style.color = '#10b981';
                            globalMsg.textContent = '✓ ' + (res.data?.message || 'All pipelines saved!');
                            document.querySelectorAll('.hs-bot-enabled').forEach(cb => syncSwitchVisual(cb));
                            const masks = res.data?.bot_masks || {};
                            document.querySelectorAll('.hs-bot-card').forEach(card => {
                                updateBotKeyUI(card, masks[card.dataset.botId] || '');
                            });
                            if (typeof res.data?.running === 'boolean') applyMasterVisualState(res.data.running);
                        } else {
                            globalMsg.style.color = '#f43f5e';
                            globalMsg.textContent = '✕ ' + (res.data?.message || 'Save failed');
                        }
                    });
                });
            }

            const saveGuardBtn = document.getElementById('hs-save-global-guard-btn');
            if(saveGuardBtn){
                saveGuardBtn.addEventListener('click', function(){
                    saveGuardBtn.disabled = true;
                    globalMsg.style.color = '#38bdf8';
                    globalMsg.textContent = 'Saving Global Guard...';
                    postAutopilot('/autopilot/save-guard', 'hs_save_global_guard', collectGlobalFields()).then(res => {
                        saveGuardBtn.disabled = false;
                        globalMsg.style.color = res.success ? '#10b981' : '#f43f5e';
                        globalMsg.textContent = res.success ? '✓ ' + res.data.message : ('✕ ' + (res.data?.message || 'Error saving'));
                    });
                });
            }

            const runDueBtn = document.getElementById('hs-run-due-now-btn');
            if(runDueBtn){
                runDueBtn.addEventListener('click', function(){
                    runDueBtn.disabled = true;
                    globalMsg.style.color = '#38bdf8';
                    globalMsg.textContent = 'Running 4-pass AI Autopilot cycle now (may take 15-45s)...';
                    postAutopilot('/autopilot/run-due', 'hs_run_due_now', {}).then(res => {
                        runDueBtn.disabled = false;
                        if(res.success){
                            globalMsg.style.color = '#10b981';
                            globalMsg.textContent = '✓ Generated [' + res.data.post_status + '] "' + res.data.title + '" (Score: ' + res.data.quality_score + '/100)';
                        } else {
                            globalMsg.style.color = '#f43f5e';
                            globalMsg.textContent = '✕ ' + (res.data?.reason || res.data?.message || 'Execution failed');
                        }
                    });
                });
            }

            document.querySelectorAll('.hs-bot-card').forEach(card => {
                const botId     = card.dataset.botId;
                const fb        = card.querySelector('.hs-bot-feedback');
                const modeSel   = card.querySelector('.hs-bot-key-mode');
                const poolWrap  = card.querySelector('.hs-bot-pool-wrap');
                const custWrap  = card.querySelector('.hs-bot-custom-wrap');
                const clearBtn  = card.querySelector('.hs-btn-clear-bot-key');

                if (modeSel) {
                    modeSel.addEventListener('change', () => {
                        if (poolWrap) poolWrap.style.display = modeSel.value === 'pool_key' ? 'block' : 'none';
                        if (custWrap) custWrap.style.display = modeSel.value === 'custom_key' ? 'flex' : 'none';
                    });
                }

                if (clearBtn) {
                    clearBtn.addEventListener('click', () => {
                        fb.textContent = 'Removing dedicated bot key...';
                        postAutopilot('/autopilot/save-bot', 'hs_save_bot_settings', Object.assign({ bot_id: botId, clear_dedicated_key: 1 }, collectBotPayload(card))).then(res => {
                            if (res.success) {
                                modeSel.value = 'shared_pool';
                                if (poolWrap) poolWrap.style.display = 'none';
                                if (custWrap) custWrap.style.display = 'none';
                                updateBotKeyUI(card, '');
                                fb.textContent = '✓ Dedicated key cleared (now using Shared Pool)';
                            } else {
                                fb.textContent = '✕ ' + (res.data?.message || 'Failed to clear');
                            }
                        });
                    });
                }

                card.querySelector('.hs-btn-save-bot').addEventListener('click', () => {
                    fb.textContent = 'Saving bot settings & routing...';
                    postAutopilot('/autopilot/save-bot', 'hs_save_bot_settings', Object.assign({ bot_id: botId }, collectBotPayload(card))).then(res => {
                        if (res.success) {
                            updateBotKeyUI(card, res.data?.custom_key_masked || '');
                            fb.textContent = '✓ Saved settings, API routing & topic queue';
                        } else {
                            fb.textContent = '✕ ' + (res.data?.message || 'Save failed');
                        }
                    });
                });

                card.querySelector('.hs-btn-gen-topics').addEventListener('click', () => {
                    fb.textContent = 'Generating 12 fresh SEO topics...';
                    postAutopilot('/autopilot/gen-topics', 'hs_generate_bot_topics', { bot_id: botId }).then(res => {
                        if(res.success){
                            card.querySelector('.hs-bot-queue').value = res.data.topics.join('\n');
                            fb.textContent = '✓ Added ' + res.data.added + ' fresh topics';
                        } else {
                            fb.textContent = '✕ ' + (res.data?.message || 'Failed');
                        }
                    });
                });

                card.querySelector('.hs-btn-run-bot').addEventListener('click', () => {
                    fb.textContent = 'Running 4-Pass Pipeline (Write + Link + Quality + WebP)...';
                    postAutopilot('/autopilot/run-bot', 'hs_run_bot_now', { bot_id: botId }).then(res => {
                        if(res.success){
                            fb.textContent = '✓ [' + res.data.post_status + '] "' + res.data.title + '" · Score ' + res.data.quality_score + '/100 (' + res.data.model + ')';
                        } else {
                            fb.textContent = '✕ ' + (res.data?.reason || res.data?.message || 'Execution halted');
                        }
                    });
                });
            });

            // API Keys & Discovery handlers
            const bulkBtn = document.getElementById('hs-btn-bulk-import');
            if (bulkBtn) {
                bulkBtn.addEventListener('click', () => {
                    postApi('/ai/bulk-import', 'hs_bulk_import_keys', {
                        provider: document.getElementById('hs-bulk-provider').value,
                        keys_bulk: document.getElementById('hs-bulk-keys').value,
                        billing_enabled: document.getElementById('hs-bulk-billing').checked ? 1 : 0
                    }).then(res => {
                        document.getElementById('hs-api-msg').textContent = res.data?.message || 'Done';
                        if(res.success) setTimeout(() => location.reload(), 600);
                    });
                });
            }

            const connBtn = document.getElementById('hs-btn-import-connectors');
            if (connBtn) {
                connBtn.addEventListener('click', () => {
                    document.getElementById('hs-api-msg').textContent = 'Scanning WP Connectors & Theme options...';
                    postApi('/ai/import-connectors', 'hs_import_connector_keys', {}).then(res => {
                        document.getElementById('hs-api-msg').textContent = res.data?.message || 'Scan complete';
                        if(res.success && (res.added || res.data?.added)) setTimeout(() => location.reload(), 700);
                    });
                });
            }

            const rotBtn = document.getElementById('hs-btn-save-rot');
            if (rotBtn) {
                rotBtn.addEventListener('click', () => {
                    postApi('/ai/save-config', 'hs_save_rotation_config', {
                        strategy: document.getElementById('hs-rot-strategy').value,
                        cooldown_minutes_rpm: document.getElementById('hs-rot-rpm').value,
                        cooldown_minutes_rpd: document.getElementById('hs-rot-rpd').value,
                        billing_models_enabled: document.getElementById('hs-rot-billing').checked ? 1 : 0
                    }).then(res => {
                        document.getElementById('hs-test-output').textContent = res.data?.message || 'Saved';
                    });
                });
            }

            const matrixBtn = document.getElementById('hs-btn-test-matrix');
            if (matrixBtn) {
                matrixBtn.addEventListener('click', () => {
                    const out = document.getElementById('hs-test-output');
                    out.textContent = 'Testing 2D rotation matrix...';
                    postApi('/ai/test-matrix', 'hs_test_api_key', { task: 'fast_worker' }).then(res => {
                        out.textContent = JSON.stringify(res, null, 2);
                    });
                });
            }

            const allProvBtn = document.getElementById('hs-btn-test-all');
            if (allProvBtn) {
                allProvBtn.addEventListener('click', () => {
                    const out = document.getElementById('hs-test-output');
                    out.textContent = 'Testing 1 key from every provider (Gemini, Groq, OpenAI, Claude, DeepSeek, Mistral)...';
                    postApi('/ai/test-providers', 'hs_test_all_providers', {}).then(res => {
                        const provs = res.data?.providers;
                        if (!provs) {
                            out.textContent = JSON.stringify(res, null, 2);
                            return;
                        }
                        const lines = Object.entries(provs).map(([p, info]) => {
                            if (info.status === 'no_keys') return p.toUpperCase() + ': — (No keys configured)';
                            if (info.status === 'ok') return '✓ ' + p.toUpperCase() + ' [' + info.model + '] OK (' + info.duration_ms + 'ms): ' + info.output;
                            return '✕ ' + p.toUpperCase() + ' [' + info.model + '] HTTP ' + info.http_code + ' (' + info.duration_ms + 'ms): ' + info.output;
                        });
                        out.textContent = lines.join('\n');
                    });
                });
            }

            const discBtn = document.getElementById('hs-btn-discover-models');
            if (discBtn) {
                discBtn.addEventListener('click', () => {
                    const out = document.getElementById('hs-test-output');
                    out.textContent = 'Querying live Google Gemini & Groq model registries for your configured keys...';
                    postApi('/ai/discover-models', 'hs_discover_models', {}).then(res => {
                        const models = res.data?.models;
                        if (!models) {
                            out.textContent = JSON.stringify(res, null, 2);
                            return;
                        }
                        const lines = Object.entries(models).map(([p, list]) => {
                            const arr = Array.isArray(list) ? list : [];
                            return p.toUpperCase() + ' (' + arr.length + ' live models):\n  ' + (arr.length ? arr.join(', ') : 'None found (check AIza / gsk_ key)');
                        });
                        out.textContent = lines.join('\n\n');
                    });
                });
            }

            const clearCdBtn = document.getElementById('hs-btn-clear-cd');
            if (clearCdBtn) {
                clearCdBtn.addEventListener('click', () => {
                    postApi('/ai/clear-cooldowns', 'hs_clear_cooldowns', {}).then(() => location.reload());
                });
            }

            document.querySelectorAll('.hs-btn-test-key').forEach(btn => {
                btn.addEventListener('click', () => {
                    const card = btn.closest('.hs-pool-key-card');
                    const resBox = card ? card.querySelector('.hs-single-key-res') : null;
                    if (resBox) {
                        resBox.style.display = 'block';
                        resBox.style.color = '#38bdf8';
                        resBox.textContent = 'Testing live models for this key...';
                    }
                    postApi('/ai/test-single-key', 'hs_test_single_key', { provider: btn.dataset.provider, key_id: btn.dataset.id }).then(res => {
                        const d = res.data || {};
                        if (resBox) {
                            if (res.success || d.status === 'ok') {
                                resBox.style.color = '#34d399';
                                resBox.textContent = '✓ OK [' + (d.model || '') + '] (' + (d.duration_ms || 0) + 'ms): ' + (d.output || 'Ready');
                            } else {
                                resBox.style.color = '#fca5a5';
                                resBox.textContent = '✕ HTTP ' + (d.http_code || '?') + ' [' + (d.model || '') + ']: ' + (d.output || 'Failed');
                            }
                        }
                    });
                });
            });

            document.querySelectorAll('.hs-btn-del-key').forEach(btn => {
                btn.addEventListener('click', () => {
                    postApi('/ai/delete-key', 'hs_delete_api_key', { provider: btn.dataset.provider, key_id: btn.dataset.id }).then(() => location.reload());
                });
            });

            document.querySelectorAll('.hs-q-act').forEach(btn => {
                btn.addEventListener('click', () => {
                    const pid = btn.dataset.id;
                    const act = btn.dataset.act;
                    postAutopilot('/autopilot/review-action', 'hs_review_queue_action', { post_id: pid, act: act }).then(res => {
                        if(res.success){
                            const row = document.getElementById('hs-qrow-' + pid);
                            if(row) row.remove();
                        }
                    });
                });
            });

            // Bulk Featured Thumbnail Studio v2 Batch Repair Runner
            const startThumbBtn = document.getElementById('hs-start-thumb-repair');
            const stopThumbBtn  = document.getElementById('hs-stop-thumb-repair');
            if (startThumbBtn) {
                let thumbPaused = false;
                if (stopThumbBtn) {
                    stopThumbBtn.addEventListener('click', () => {
                        thumbPaused = true;
                        stopThumbBtn.disabled = true;
                    });
                }
                startThumbBtn.addEventListener('click', async () => {
                    thumbPaused = false;
                    const scopeSel = document.getElementById('hs-thumb-repair-scope');
                    const scope    = scopeSel ? scopeSel.value : 'all_unupgraded';
                    const statusEl = document.getElementById('hs-thumb-repair-status');
                    const progWrap = document.getElementById('hs-thumb-progress-wrap');
                    const progLbl  = document.getElementById('hs-thumb-prog-label');
                    const progPct  = document.getElementById('hs-thumb-prog-pct');
                    const progBar  = document.getElementById('hs-thumb-prog-bar');
                    const strip    = document.getElementById('hs-thumb-preview-strip');

                    startThumbBtn.disabled = true;
                    if (stopThumbBtn) { stopThumbBtn.style.display = 'inline-block'; stopThumbBtn.disabled = false; }
                    if (progWrap) progWrap.style.display = 'block';
                    if (strip) strip.innerHTML = '';

                    let offset = 0;
                    let totalUpgraded = 0;
                    let totalGoal = 0;

                    const cfOnly   = document.getElementById('hs-thumb-cf-only')?.checked ? 1 : 0;

                    while (!thumbPaused) {
                        statusEl.style.color = '#38bdf8';
                        statusEl.textContent = (cfOnly ? 'Running Cloudflare AI batch...' : 'Processing batch of 8 covers...') + ' (' + totalUpgraded + ' upgraded so far)';
                        const res = await postAutopilot('/thumbnails/bulk-repair', 'hs_bulk_repair_thumbnails', { scope: scope, limit: 8, offset: offset, cf_only: cfOnly });
                        const d = res?.data || {};
                        if (!res?.success) {
                            statusEl.style.color = '#f43f5e';
                            statusEl.textContent = '✕ Batch error: ' + (d.message || 'Check permissions');
                            break;
                        }

                        if (d.cf_snapshot) {
                            refreshCfSnapshotUI(d.cf_snapshot);
                        }

                        totalUpgraded += Number(d.upgraded || 0);
                        offset = Number(d.next_offset || 0);
                        const rem = Number(d.remaining || 0);
                        if (totalGoal === 0) totalGoal = totalUpgraded + rem;
                        const pct = totalGoal > 0 ? Math.min(100, Math.round((totalUpgraded / totalGoal) * 100)) : 100;

                        if (progBar) progBar.style.width = pct + '%';
                        if (progPct) progPct.textContent = pct + '%';
                        if (progLbl) progLbl.textContent = 'Upgraded ' + totalUpgraded + ' posts · Remaining: ' + rem;

                        if (d.audit) {
                            const sMiss = document.getElementById('hs-stat-missing');
                            const sLeg  = document.getElementById('hs-stat-legacy');
                            const sRdy  = document.getElementById('hs-stat-ready');
                            const sV2   = document.getElementById('hs-stat-v2');
                            if (sMiss) sMiss.textContent = d.audit.missing_thumb;
                            if (sLeg)  sLeg.textContent  = d.audit.legacy_or_dark;
                            if (sRdy)  sRdy.textContent  = d.audit.upgraded_v2;
                            if (sV2)   sV2.textContent   = d.audit.upgraded_v2;
                        }

                        if (Array.isArray(d.items) && strip) {
                            d.items.slice(0, 8).forEach(it => {
                                const card = document.createElement('div');
                                card.style.cssText = 'background:#050811;border:1px solid #1e293b;border-radius:8px;overflow:hidden;font-size:11px;';
                                const img = document.createElement('img');
                                img.src = it.thumb_url || '';
                                img.alt = it.title || '';
                                img.style.cssText = 'width:100%;height:84px;object-fit:cover;display:block;';
                                const cap = document.createElement('div');
                                cap.style.cssText = 'padding:6px 8px;color:#e2e8f0;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;';
                                cap.textContent = '#' + it.id + ' (' + (it.source || 'v3.1') + ') · ' + (it.title || '');
                                card.appendChild(img);
                                card.appendChild(cap);
                                strip.prepend(card);
                                while (strip.children.length > 12) strip.removeChild(strip.lastElementChild);
                            });
                        }

                        if (d.halted_reason) {
                            statusEl.style.color = '#fbbf24';
                            statusEl.textContent = '⏸ Paused (' + String(d.halted_reason).replace(/_/g, ' ') + '): upgraded ' + totalUpgraded + ' covers with Cloudflare AI. Remaining: ' + rem + '.';
                            break;
                        }

                        if (d.done) {
                            statusEl.style.color = '#10b981';
                            statusEl.textContent = '✓ Completed! Upgraded ' + totalUpgraded + ' featured covers to WebP & purged site caches.';
                            if (progBar) progBar.style.width = '100%';
                            if (progPct) progPct.textContent = '100%';
                            break;
                        }
                    }

                    if (thumbPaused) {
                        statusEl.style.color = '#fbbf24';
                        statusEl.textContent = '⏸ Paused after upgrading ' + totalUpgraded + ' covers. Click Start again anytime to continue.';
                    }

                    startThumbBtn.disabled = false;
                    if (stopThumbBtn) stopThumbBtn.style.display = 'none';
                });
            }

            // Cloudflare Workers AI Free Thumbnail Studio Controls
            const cfSaveBtn  = document.getElementById('hs-cf-save-btn');
            const cfTestBtn  = document.getElementById('hs-cf-test-btn');
            const cfRegenBtn = document.getElementById('hs-cf-regen-one-btn');
            const cfStatus   = document.getElementById('hs-cf-status-msg');
            const cfPreview  = document.getElementById('hs-cf-single-preview');
            const cfAccIn    = document.getElementById('hs-cf-account-id');
            const cfTokIn    = document.getElementById('hs-cf-api-token');
            const cfEnCb     = document.getElementById('hs-cf-enabled');

            if (cfAccIn && cfTokIn && cfEnCb) {
                const autoArmSwitch = () => {
                    const hasAcc = cfAccIn.value.trim().length > 8;
                    const hasTok = cfTokIn.value.trim().length > 8 || (cfTokIn.placeholder || '').indexOf('Saved:') === 0;
                    if (hasAcc && hasTok && !cfEnCb.checked) {
                        cfEnCb.checked = true;
                        syncSwitchVisual(cfEnCb);
                    }
                };
                cfAccIn.addEventListener('input', autoArmSwitch);
                cfTokIn.addEventListener('input', autoArmSwitch);
            }

            function refreshCfSnapshotUI(snap){
                if (!snap) return;
                const imgTd  = document.getElementById('hs-cf-img-today');
                const neuTd  = document.getElementById('hs-cf-neu-today');
                const neuBar = document.getElementById('hs-cf-neu-bar');
                const pill   = document.getElementById('hs-cf-guard-pill');
                const tokIn  = document.getElementById('hs-cf-api-token');
                const enCb   = document.getElementById('hs-cf-enabled');
                const banner = document.getElementById('hs-bulk-engine-banner');
                const capVal = Number(snap.daily_cap || 35);
                const imgVal = Number(snap.images_today || 0);
                if (imgTd) imgTd.textContent = imgVal + ' / ' + capVal;
                if (neuTd) neuTd.textContent = '~' + Number(snap.neurons_today || 0).toLocaleString() + ' / 10,000';
                if (neuBar) neuBar.style.width = Math.min(100, Math.round((Number(snap.neurons_today || 0) / 10000) * 100)) + '%';
                if (enCb && typeof snap.enabled === 'boolean') {
                    enCb.checked = snap.enabled;
                    syncSwitchVisual(enCb);
                }
                if (tokIn && snap.token_masked) {
                    tokIn.value = '';
                    tokIn.placeholder = 'Saved: ' + snap.token_masked + ' (leave blank to keep)';
                }
                const g = snap.guard_state || 'unconfigured';
                if (pill) {
                    pill.textContent = g === 'ready' ? '🟢 FREE TIER READY' : (g === 'unconfigured' ? '⚪ SETUP REQUIRED' : (g === 'cooldown' ? '🟡 COOLDOWN' : '🟠 DAILY CAP REACHED'));
                    pill.style.background = g === 'ready' ? 'rgba(16,185,129,0.18)' : (g === 'unconfigured' ? 'rgba(148,163,184,0.16)' : 'rgba(245,158,11,0.18)');
                    pill.style.color = g === 'ready' ? '#34d399' : (g === 'unconfigured' ? '#cbd5e1' : '#fbbf24');
                    pill.style.borderColor = g === 'ready' ? '#34d399' : (g === 'unconfigured' ? '#cbd5e1' : '#fbbf24');
                }
                if (banner) {
                    const rem = Math.max(0, capVal - imgVal);
                    banner.style.background = g === 'ready' ? 'rgba(16,185,129,0.12)' : 'rgba(245,158,11,0.12)';
                    banner.style.borderColor = g === 'ready' ? 'rgba(16,185,129,0.45)' : 'rgba(245,158,11,0.45)';
                    banner.style.color = g === 'ready' ? '#34d399' : '#fbbf24';
                    banner.textContent = g === 'ready'
                        ? ('☁️ Active Engine: Cloudflare Flux-1-Schnell AI (' + rem + ' remaining today / ' + capVal + ' cap) · Studio v3.1 fallback ready.')
                        : ('🎨 Active Engine: Studio v3.1 Full-Bleed Artwork — Cloudflare AI is ' + String(g).replace(/_/g, ' ').toUpperCase() + '. Enable Cloudflare AI above & Save to generate Flux AI covers.');
                }
            }

            if (cfSaveBtn) {
                cfSaveBtn.addEventListener('click', () => {
                    cfSaveBtn.disabled = true;
                    cfStatus.style.color = '#38bdf8';
                    cfStatus.textContent = 'Saving Cloudflare Free AI settings...';
                    const rawTok = document.getElementById('hs-cf-api-token')?.value?.trim() || '';
                    const payload = {
                        enabled: document.getElementById('hs-cf-enabled')?.checked ? 1 : 0,
                        auto_enable: rawTok.length > 0 ? 1 : 0,
                        auto_on_publish: document.getElementById('hs-cf-auto-pub')?.checked ? 1 : 0,
                        overlay_branding: document.getElementById('hs-cf-overlay')?.checked ? 1 : 0,
                        account_id: document.getElementById('hs-cf-account-id')?.value?.trim() || '',
                        api_token: rawTok,
                        daily_cap: document.getElementById('hs-cf-daily-cap')?.value || 35,
                        steps: document.getElementById('hs-cf-steps')?.value || 4
                    };
                    postAutopilot('/cf-thumbnails/save', 'hs_cf_save_config', payload).then(res => {
                        cfSaveBtn.disabled = false;
                        if (res.success) {
                            refreshCfSnapshotUI(res.data);
                            cfStatus.style.color = '#34d399';
                            cfStatus.textContent = '✓ Saved Cloudflare AI Thumbnail settings safely!';
                        } else {
                            cfStatus.style.color = '#f43f5e';
                            cfStatus.textContent = '✕ ' + (res.data?.message || 'Save failed');
                        }
                    });
                });
            }

            if (cfTestBtn) {
                cfTestBtn.addEventListener('click', () => {
                    cfTestBtn.disabled = true;
                    cfStatus.style.color = '#38bdf8';
                    cfStatus.textContent = 'Verifying Cloudflare Workers AI access (0 Neurons)...';
                    postAutopilot('/cf-thumbnails/test', 'hs_cf_test_connection', {
                        account_id: document.getElementById('hs-cf-account-id')?.value?.trim() || '',
                        api_token: document.getElementById('hs-cf-api-token')?.value?.trim() || ''
                    }).then(res => {
                        cfTestBtn.disabled = false;
                        const d = res.data || {};
                        if (d.snapshot) refreshCfSnapshotUI(d.snapshot);
                        cfStatus.style.color = res.success ? '#34d399' : '#fca5a5';
                        cfStatus.textContent = (res.success ? '✓ ' : '✕ ') + (d.message || 'Verification complete');
                    });
                });
            }

            if (cfRegenBtn) {
                cfRegenBtn.addEventListener('click', () => {
                    const pid = Number(document.getElementById('hs-cf-manual-pid')?.value || 0);
                    if (!pid) {
                        cfStatus.style.color = '#fbbf24';
                        cfStatus.textContent = 'Please enter a valid numeric Post ID.';
                        return;
                    }
                    cfRegenBtn.disabled = true;
                    cfStatus.style.color = '#38bdf8';
                    cfStatus.textContent = 'Generating 1200×630 WebP cover via Cloudflare Flux-1-Schnell for Post #' + pid + '...';
                    postAutopilot('/cf-thumbnails/regenerate-post', 'hs_cf_regenerate_post', { post_id: pid }).then(res => {
                        cfRegenBtn.disabled = false;
                        const d = res.data || {};
                        if (d.snapshot) refreshCfSnapshotUI(d.snapshot);
                        cfStatus.style.color = res.success ? '#34d399' : '#fca5a5';
                        cfStatus.textContent = (res.success ? '✓ ' : '✕ ') + (d.message || 'Failed');
                        if (res.success && d.thumb_url && cfPreview) {
                            cfPreview.style.display = 'block';
                            cfPreview.innerHTML = '';
                            const box = document.createElement('div');
                            box.style.cssText = 'display:inline-flex;align-items:center;gap:12px;background:#050811;border:1px solid #10b981;border-radius:10px;padding:8px;';
                            const im = document.createElement('img');
                            im.src = d.thumb_url;
                            im.style.cssText = 'width:180px;height:95px;object-fit:cover;border-radius:6px;';
                            const info = document.createElement('div');
                            info.style.cssText = 'font-size:12px;color:#e2e8f0;';
                            info.textContent = 'Post #' + pid + ' Cover · ' + (d.source || 'Cloudflare AI');
                            box.appendChild(im);
                            box.appendChild(info);
                            cfPreview.appendChild(box);
                        }
                    });
                });
            }
        })();
        </script>
        <?php
    }

    public static function render_homepage_posts_screen(): void {
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( esc_html__( 'Unauthorized access.', 'hackersshikkhok-core' ) );
        }

        $section_labels = array(
            'hero_shortcuts'        => '01. 4 Core Pillars Hero Shortcuts',
            'trending_slider'       => '02. Trending Posts Slider',
            'featured_notices'      => '03. Featured Notices & Bulletins',
            'categories'            => '04. Knowledge Faculties & Categories',
            'latest_feed'           => '05. Latest Posts Feed & Filter Tabs',
            'popular_posts'         => '06. Popular & High Engagement Posts',
            'qa_showcase'           => '07. Community Q&A Showcase',
            'featured_tools'        => '08. Essential Featured Tools',
            'tools_gateway'         => '09. Explore Verified Tools Gateway',
            'academy_courses'       => '10. Featured Academy Courses',
            'tutorials'             => '11. Latest Tutorials & Guides',
            'video_hub'             => '12. Video Learning Center',
            'community_leaderboard' => '13. Top Contributors Leaderboard',
        );

        if ( isset( $_POST['hs_save_homepage_settings'] ) && check_admin_referer( 'hs_homepage_settings_nonce' ) ) {
            $feat_cat_val    = sanitize_text_field( wp_unslash( $_POST['hs_featured_category'] ?? 'notice' ) );
            $curated_ids_val = sanitize_text_field( wp_unslash( $_POST['hs_curated_post_ids'] ?? '' ) );
            $w_likes_val     = floatval( $_POST['hs_popular_weight_likes'] ?? 1.0 );
            $w_comms_val     = floatval( $_POST['hs_popular_weight_comments'] ?? 1.5 );
            $w_views_val     = floatval( $_POST['hs_popular_weight_views'] ?? 0.5 );
            $pop_cnt_val     = intval( $_POST['hs_popular_posts_count'] ?? 6 );
            $lat_cnt_val     = intval( $_POST['hs_latest_posts_count'] ?? 8 );

            $raw_order   = isset( $_POST['hs_section_order'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['hs_section_order'] ) ) : '';
            $order_parts = array_filter( array_map( 'sanitize_key', explode( ',', $raw_order ) ) );
            $clean_order = array();
            foreach ( $order_parts as $sk ) {
                if ( isset( $section_labels[ $sk ] ) && ! in_array( $sk, $clean_order, true ) ) {
                    $clean_order[] = $sk;
                }
            }
            foreach ( array_keys( $section_labels ) as $sk ) {
                if ( ! in_array( $sk, $clean_order, true ) ) {
                    $clean_order[] = $sk;
                }
            }

            update_option( 'hs_featured_category', $feat_cat_val );
            update_option( 'hs_popular_weight_likes', $w_likes_val );
            update_option( 'hs_popular_weight_comments', $w_comms_val );
            update_option( 'hs_popular_weight_views', $w_views_val );
            update_option( 'hs_popular_posts_count', $pop_cnt_val );
            update_option( 'hs_latest_posts_count', $lat_cnt_val );

            if ( function_exists( 'hs_get_all_settings' ) && defined( 'HS_MASTER_SETTINGS_OPTION' ) ) {
                $master = hs_get_all_settings( true );
                $master['featured_category']       = $feat_cat_val;
                $master['home_curated_post_ids']   = $curated_ids_val;
                $master['home_section_order']      = $clean_order;
                $master['popular_weight_likes']    = $w_likes_val;
                $master['popular_weight_comments'] = $w_comms_val;
                $master['popular_weight_views']    = $w_views_val;
                $master['popular_posts_count']     = $pop_cnt_val;
                $master['latest_posts_count']      = $lat_cnt_val;
                foreach ( array_keys( $section_labels ) as $sk ) {
                    $val = isset( $_POST[ 'hs_show_' . $sk ] ) ? 1 : 0;
                    if ( 'community_leaderboard' === $sk ) {
                        $master['home_show_leaderboard_section'] = $val;
                    } else {
                        $master[ 'home_show_' . $sk ] = $val;
                    }
                }
                update_option( HS_MASTER_SETTINGS_OPTION, $master );
            }
            if ( class_exists( '\HackersShikkhok\Theme\Core\DesignSystemManager' ) ) {
                $ds = \HackersShikkhok\Theme\Core\DesignSystemManager::get_live();
                $ds['sections']['visibility']['community_leaderboard'] = isset( $_POST['hs_show_community_leaderboard'] ) ? 1 : 0;
                $ds['sections']['order'] = $clean_order;
                foreach ( array_keys( \HackersShikkhok\Theme\Core\DesignSystemManager::get_section_registry() ) as $rk ) {
                    if ( ! in_array( $rk, $ds['sections']['order'], true ) ) {
                        $ds['sections']['order'][] = $rk;
                    }
                }
                update_option( \HackersShikkhok\Theme\Core\DesignSystemManager::OPT_LIVE, $ds, true );
            }
            if ( function_exists( 'hs_purge_all_caches' ) ) {
                hs_purge_all_caches();
            }

            echo '<div class="notice notice-success is-dismissible"><p><strong>✓ Homepage section order, curated posts &amp; ranking settings saved successfully!</strong></p></div>';
        }

        $master      = function_exists( 'hs_get_all_settings' ) ? hs_get_all_settings( true ) : array();
        $feat_cat    = get_option( 'hs_featured_category', 'notice' );
        $curated_ids = (string) ( $master['home_curated_post_ids'] ?? '' );
        $w_likes     = get_option( 'hs_popular_weight_likes', 1.0 );
        $w_comms     = get_option( 'hs_popular_weight_comments', 1.5 );
        $w_views     = get_option( 'hs_popular_weight_views', 0.5 );
        $pop_cnt     = get_option( 'hs_popular_posts_count', 6 );
        $lat_cnt     = get_option( 'hs_latest_posts_count', 8 );
        $saved_order = ! empty( $master['home_section_order'] ) && is_array( $master['home_section_order'] )
            ? $master['home_section_order']
            : array_keys( $section_labels );
        ?>
        <div class="wrap hs-admin-wrap" style="max-width:1050px; color:#e2e8f0;">
            <div style="background:#0b1120; padding:24px; border-radius:14px; border:1px solid #00f5d4; margin-bottom:20px;">
                <h1 style="color:#fff; margin:0 0 8px;">📰 Homepage Layout, Curated Posts &amp; Ranking Manager</h1>
                <p style="color:#94a3b8; margin:0; font-size:13px;">Reorder homepage sections dynamically, pin curated editorial Post IDs, toggle individual sections, and tune engagement ranking weights.</p>
            </div>

            <form method="post" action="" style="background:#0b1120; padding:24px; border-radius:14px; border:1px solid #1e293b;">
                <?php wp_nonce_field( 'hs_homepage_settings_nonce' ); ?>
                <input type="hidden" name="hs_section_order" id="hs-section-order-input" value="<?php echo esc_attr( implode( ',', $saved_order ) ); ?>" />

                <table class="form-table" style="color:#fff;">
                    <tr>
                        <th scope="row"><label for="hs_featured_category" style="color:#00f5d4; font-weight:700;">Featured Posts Category (Notice):</label></th>
                        <td>
                            <input type="text" name="hs_featured_category" id="hs_featured_category" value="<?php echo esc_attr( (string) $feat_cat ); ?>" style="width:100%; max-width:400px; background:#050811; border:1px solid #38bdf8; color:#fff; padding:8px 12px; border-radius:6px;" />
                            <p class="description" style="color:#94a3b8; font-size:12px;">Category slug for Featured Notices displayed on the home page.</p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="hs_curated_post_ids" style="color:#00f5d4; font-weight:700;">Pinned Curated Post IDs (Optional):</label></th>
                        <td>
                            <input type="text" name="hs_curated_post_ids" id="hs_curated_post_ids" value="<?php echo esc_attr( $curated_ids ); ?>" placeholder="e.g. 142, 198, 205" style="width:100%; max-width:400px; background:#050811; border:1px solid #38bdf8; color:#fff; padding:8px 12px; border-radius:6px;" />
                            <p class="description" style="color:#94a3b8; font-size:12px;">Comma-separated Post IDs to force-pin in the Featured Notices showcase before fallback category posts.</p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label style="color:#eab308; font-weight:700;">Popular Posts Ranking Formula Weights:</label></th>
                        <td>
                            <div style="display:flex; gap:16px; align-items:center; flex-wrap:wrap;">
                                <div>
                                    <label style="display:block; font-size:11px; color:#94a3b8;">Likes Weight</label>
                                    <input type="number" step="0.1" name="hs_popular_weight_likes" value="<?php echo esc_attr( (string) $w_likes ); ?>" style="width:80px; background:#050811; border:1px solid #eab308; color:#fff; padding:6px; border-radius:6px;" />
                                </div>
                                <div>
                                    <label style="display:block; font-size:11px; color:#94a3b8;">Comments Weight</label>
                                    <input type="number" step="0.1" name="hs_popular_weight_comments" value="<?php echo esc_attr( (string) $w_comms ); ?>" style="width:80px; background:#050811; border:1px solid #eab308; color:#fff; padding:6px; border-radius:6px;" />
                                </div>
                                <div>
                                    <label style="display:block; font-size:11px; color:#94a3b8;">Views Weight</label>
                                    <input type="number" step="0.1" name="hs_popular_weight_views" value="<?php echo esc_attr( (string) $w_views ); ?>" style="width:80px; background:#050811; border:1px solid #eab308; color:#fff; padding:6px; border-radius:6px;" />
                                </div>
                            </div>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="hs_popular_posts_count" style="color:#eab308; font-weight:700;">Popular / Latest Counts:</label></th>
                        <td>
                            <div style="display:flex; gap:16px; flex-wrap:wrap;">
                                <label style="color:#94a3b8; font-size:12px;">Popular: <input type="number" name="hs_popular_posts_count" id="hs_popular_posts_count" value="<?php echo esc_attr( (string) $pop_cnt ); ?>" style="width:80px; background:#050811; border:1px solid #eab308; color:#fff; padding:6px; border-radius:6px;" /></label>
                                <label style="color:#94a3b8; font-size:12px;">Latest: <input type="number" name="hs_latest_posts_count" id="hs_latest_posts_count" value="<?php echo esc_attr( (string) $lat_cnt ); ?>" style="width:80px; background:#050811; border:1px solid #10b981; color:#fff; padding:6px; border-radius:6px;" /></label>
                            </div>
                        </td>
                    </tr>
                </table>

                <h3 style="color:#00f5d4; margin:24px 0 10px;">🔀 Homepage Section Order &amp; Visibility</h3>
                <div id="hs-section-order-list" style="display:flex; flex-direction:column; gap:8px; max-width:720px;">
                    <?php foreach ( $saved_order as $sk ) :
                        if ( ! isset( $section_labels[ $sk ] ) ) continue;
                        $enabled = ! isset( $master[ 'home_show_' . $sk ] ) || ! empty( $master[ 'home_show_' . $sk ] );
                    ?>
                        <div class="hs-order-row" data-sec="<?php echo esc_attr( $sk ); ?>" style="background:#050811; border:1px solid #1e293b; border-radius:10px; padding:10px 14px; display:flex; align-items:center; justify-content:space-between; gap:12px;">
                            <label style="display:flex; align-items:center; gap:10px; color:#e2e8f0; font-weight:700; font-size:13px; cursor:pointer;">
                                <input type="checkbox" name="hs_show_<?php echo esc_attr( $sk ); ?>" value="1" <?php checked( $enabled ); ?> />
                                <span><?php echo esc_html( $section_labels[ $sk ] ); ?></span>
                            </label>
                            <div style="display:flex; gap:6px;">
                                <button type="button" class="button hs-move-up" title="Move Up">↑</button>
                                <button type="button" class="button hs-move-down" title="Move Down">↓</button>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <p class="submit" style="margin-top:24px;">
                    <input type="submit" name="hs_save_homepage_settings" id="hs_save_homepage_settings" class="button button-primary" value="Save Homepage Configuration" style="background:#00f5d4; color:#050811; font-weight:800; border:none; padding:10px 20px; border-radius:8px; cursor:pointer;" />
                </p>
            </form>
        </div>
        <script>
        (function(){
            var list = document.getElementById('hs-section-order-list');
            var hidden = document.getElementById('hs-section-order-input');
            if (!list || !hidden) return;
            function syncOrder(){
                var keys = Array.from(list.querySelectorAll('.hs-order-row')).map(function(el){ return el.getAttribute('data-sec'); });
                hidden.value = keys.join(',');
            }
            list.addEventListener('click', function(e){
                var row = e.target.closest('.hs-order-row');
                if (!row) return;
                if (e.target.classList.contains('hs-move-up') && row.previousElementSibling) {
                    list.insertBefore(row, row.previousElementSibling);
                    syncOrder();
                } else if (e.target.classList.contains('hs-move-down') && row.nextElementSibling) {
                    list.insertBefore(row.nextElementSibling, row);
                    syncOrder();
                }
            });
        })();
        </script>
        <?php
    }

    public static function render_moderation_screen(): void {
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( esc_html__( 'Unauthorized access.', 'hackersshikkhok-theme' ) );
        }

        $queue = get_option( '_hs_reported_content_queue', array() );
        if ( ! is_array( $queue ) ) {
            $queue = array();
        }

        if ( isset( $_POST['hs_mod_action'], $_POST['hs_mod_index'] ) && check_admin_referer( 'hs_moderation_nonce' ) ) {
            $idx    = (int) $_POST['hs_mod_index'];
            $action = sanitize_key( (string) $_POST['hs_mod_action'] );
            if ( isset( $queue[ $idx ] ) ) {
                $target_post_id = (int) ( $queue[ $idx ]['post_id'] ?? ( $queue[ $idx ]['target_id'] ?? 0 ) );
                $tool_slug      = sanitize_key( (string) ( $queue[ $idx ]['tool_slug'] ?? ( $queue[ $idx ]['target_slug'] ?? '' ) ) );
                if ( 'trash_post' === $action && $target_post_id > 0 ) {
                    wp_trash_post( $target_post_id );
                    $queue[ $idx ]['status'] = 'trashed';
                } elseif ( 'quarantine_tool' === $action && '' !== $tool_slug && class_exists( ToolsPublishingScheduler::class ) ) {
                    ToolsPublishingScheduler::quarantine_tools( array( $tool_slug ) );
                    $queue[ $idx ]['status'] = 'quarantined';
                } elseif ( 'resolve' === $action ) {
                    $queue[ $idx ]['status'] = 'resolved';
                } elseif ( 'dismiss' === $action ) {
                    unset( $queue[ $idx ] );
                    $queue = array_values( $queue );
                }
                update_option( '_hs_reported_content_queue', $queue );
                echo '<div class="notice notice-success is-dismissible"><p><strong>✓ Moderation queue updated.</strong></p></div>';
            }
        }
        $open_reports_cnt = 0;
        foreach ( $queue as $q_item ) {
            if ( 'open' === ( $q_item['status'] ?? 'open' ) ) {
                $open_reports_cnt++;
            }
        }
        ?>
        <div class="wrap hs-admin-wrap" style="max-width:1150px; color:#e2e8f0;">
            <div style="background:#0b1120; padding:22px; border-radius:14px; border:1px solid #f43f5e; margin-bottom:20px; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px;">
                <div>
                    <h1 style="color:#fff; margin:0 0 6px;">🚩 Content Moderation &amp; Reported Items Queue</h1>
                    <p style="color:#94a3b8; margin:0; font-size:13px;">Review articles, Q&amp;A topics, and developer tools flagged by the community — inspect live pages or quarantine broken tools in 1 click.</p>
                </div>
                <span style="padding:6px 14px; border-radius:999px; background:<?php echo $open_reports_cnt > 0 ? 'rgba(244,63,94,0.18)' : 'rgba(16,185,129,0.15)'; ?>; border:1px solid <?php echo $open_reports_cnt > 0 ? '#f43f5e' : '#10b981'; ?>; color:<?php echo $open_reports_cnt > 0 ? '#fda4af' : '#6ee7b7'; ?>; font-weight:800; font-size:12.5px;">
                    <?php echo (int) $open_reports_cnt; ?> Open Reports
                </span>
            </div>

            <div style="background:#0b1120; border:1px solid #1e293b; border-radius:12px; padding:20px;">
                <?php if ( empty( $queue ) ) : ?>
                    <p style="color:#10b981; font-weight:700; margin:0;">✓ All clear! No pending moderation reports in the queue.</p>
                <?php else : ?>
                    <table style="width:100%; border-collapse:collapse; font-size:13px; text-align:left;">
                        <thead>
                            <tr style="border-bottom:1px solid #1e293b; color:#00f5d4;">
                                <th style="padding:10px;">Type / Target</th>
                                <th style="padding:10px;">Reason &amp; Details</th>
                                <th style="padding:10px;">Reporter</th>
                                <th style="padding:10px;">Status</th>
                                <th style="padding:10px;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ( $queue as $idx => $item ) :
                                $pid       = (int) ( $item['post_id'] ?? ( $item['target_id'] ?? 0 ) );
                                $uid       = (int) ( $item['user_id'] ?? ( $item['reporter_id'] ?? 0 ) );
                                $st        = (string) ( $item['status'] ?? 'open' );
                                $t_slug    = sanitize_key( (string) ( $item['tool_slug'] ?? ( $item['target_slug'] ?? '' ) ) );
                                $live_link = (string) ( $item['target_url'] ?? '' );
                                if ( '' === $live_link && '' !== $t_slug ) {
                                    $live_link = home_url( '/tools/' . rawurlencode( $t_slug ) . '/' );
                                } elseif ( '' === $live_link && $pid > 0 ) {
                                    $live_link = (string) get_permalink( $pid );
                                }
                            ?>
                                <tr style="border-bottom:1px solid #1e293b; color:#cbd5e1;">
                                    <td style="padding:10px;">
                                        <strong><?php echo esc_html( (string) ( $item['target_label'] ?? ( $pid ? get_the_title( $pid ) : 'Content #' . $pid ) ) ); ?></strong>
                                        <?php if ( '' !== $t_slug ) : ?>
                                            <div style="font-family:monospace; color:#94a3b8; font-size:11px; margin-top:2px;">/tools/<?php echo esc_html( $t_slug ); ?>/</div>
                                        <?php endif; ?>
                                        <?php if ( '' !== $live_link ) : ?>
                                            <div style="margin-top:4px;"><a href="<?php echo esc_url( $live_link ); ?>" target="_blank" rel="noopener" style="color:#38bdf8; font-size:11.5px; font-weight:700; text-decoration:none;">View Live <?php echo '' !== $t_slug ? 'Tool' : 'Page'; ?> ↗</a></div>
                                        <?php endif; ?>
                                    </td>
                                    <td style="padding:10px;">
                                        <span style="color:#f59e0b; font-weight:700;"><?php echo esc_html( (string) ( $item['reason'] ?? 'Flagged' ) ); ?></span>
                                        <div style="color:#94a3b8; font-size:12px;"><?php echo esc_html( (string) ( $item['details'] ?? '' ) ); ?></div>
                                    </td>
                                    <td style="padding:10px; font-family:monospace;"><?php echo $uid > 0 ? 'User #' . $uid : 'Guest'; ?><br><small><?php echo esc_html( (string) ( $item['reported_at'] ?? '' ) ); ?></small></td>
                                    <td style="padding:10px;"><span style="padding:2px 8px; border-radius:4px; background:#1e293b; color:<?php echo 'quarantined' === $st ? '#fbbf24' : '#00f5d4'; ?>; font-size:11px; font-weight:700;"><?php echo esc_html( strtoupper( $st ) ); ?></span></td>
                                    <td style="padding:10px;">
                                        <form method="post" style="display:flex; gap:6px; flex-wrap:wrap;">
                                            <?php wp_nonce_field( 'hs_moderation_nonce' ); ?>
                                            <input type="hidden" name="hs_mod_index" value="<?php echo (int) $idx; ?>" />
                                            <button type="submit" name="hs_mod_action" value="resolve" class="button button-small">✓ Resolve</button>
                                            <?php if ( '' !== $t_slug && 'quarantined' !== $st ) : ?>
                                                <button type="submit" name="hs_mod_action" value="quarantine_tool" class="button button-small" style="color:#fbbf24; border-color:#f59e0b;">⏸ Quarantine Tool</button>
                                            <?php endif; ?>
                                            <?php if ( $pid > 0 ) : ?>
                                                <button type="submit" name="hs_mod_action" value="trash_post" class="button button-small" style="color:#f43f5e;">🗑 Trash Post</button>
                                            <?php endif; ?>
                                            <button type="submit" name="hs_mod_action" value="dismiss" class="button button-small">✕ Dismiss</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
        </div>
        <?php
    }

    /**
     * Render Tools Publisher, Exact Inventory Audit & Daily Drip Scheduler Screen.
     */
    public static function render_tools_publisher_screen(): void {
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( esc_html__( 'Unauthorized access.', 'hackersshikkhok-theme' ) );
        }

        $notice_html = '';

        if ( isset( $_POST['hs_tp_action'] ) && check_admin_referer( 'hs_tools_publisher_nonce' ) ) {
            $action = sanitize_key( (string) $_POST['hs_tp_action'] );

            if ( 'save_drip' === $action ) {
                $drip_on   = isset( $_POST['hs_tools_drip_enabled'] ) && '1' === (string) $_POST['hs_tools_drip_enabled'];
                $drip_rate = max( 1, min( 200, (int) ( $_POST['hs_tools_drip_per_day'] ?? 10 ) ) );
                update_option( ToolsPublishingScheduler::OPT_DRIP_ENABLED, $drip_on ? 1 : 0 );
                update_option( ToolsPublishingScheduler::OPT_DRIP_RATE, $drip_rate );
                ToolsPublishingScheduler::ensure_cron_scheduled();
                $notice_html = '<div class="notice notice-success is-dismissible"><p><strong>✓ Drip Scheduler updated: ' . ( $drip_on ? 'ENABLED (' . $drip_rate . ' tools/day via WP-Cron)' : 'PAUSED' ) . '.</strong></p></div>';
            } elseif ( 'publish_batch' === $action ) {
                $batch_size = max( 1, min( 500, (int) ( $_POST['hs_batch_size'] ?? 10 ) ) );
                $res        = ToolsPublishingScheduler::publish_batch( $batch_size, 'admin_batch' );
                $notice_html = '<div class="notice notice-success is-dismissible"><p><strong>✓ Published ' . (int) $res['published_count'] . ' new tools, purged sitemaps, and pinged IndexNow! (' . number_format( (int) $res['remaining'] ) . ' remaining in backlog)</strong></p></div>';
            } elseif ( 'publish_all' === $action ) {
                $res         = ToolsPublishingScheduler::publish_batch( 3000, 'admin_bulk_all' );
                $notice_html = '<div class="notice notice-success is-dismissible"><p><strong>✓ Bulk-activated ' . (int) $res['published_count'] . ' tools across the entire registry and refreshed /sitemap-tools.xml + /llms.txt!</strong></p></div>';
            } elseif ( 'publish_single' === $action ) {
                $slug = sanitize_key( (string) ( $_POST['tool_slug'] ?? '' ) );
                if ( '' !== $slug ) {
                    ToolsPublishingScheduler::publish_tools( array( $slug ) );
                    $notice_html = '<div class="notice notice-success is-dismissible"><p><strong>✓ Published &amp; indexed tool: <code>' . esc_html( $slug ) . '</code></strong></p></div>';
                }
            } elseif ( 'quarantine_single' === $action ) {
                $slug = sanitize_key( (string) ( $_POST['tool_slug'] ?? '' ) );
                if ( '' !== $slug ) {
                    ToolsPublishingScheduler::quarantine_tools( array( $slug ) );
                    $notice_html = '<div class="notice notice-warning is-dismissible"><p><strong>⏸ Quarantined (noindex + removed from sitemap): <code>' . esc_html( $slug ) . '</code></strong></p></div>';
                }
            } elseif ( 'restore_single' === $action ) {
                $slug = sanitize_key( (string) ( $_POST['tool_slug'] ?? '' ) );
                if ( '' !== $slug ) {
                    ToolsPublishingScheduler::restore_tool( $slug );
                    $notice_html = '<div class="notice notice-success is-dismissible"><p><strong>✓ Restored tool back to public live catalog: <code>' . esc_html( $slug ) . '</code></strong></p></div>';
                }
            }
        }

        $inv         = ToolsPublishingScheduler::get_inventory_summary();
        $all_tools   = UniversalToolRegistry::get_all_tools();
        $live_map    = UniversalToolRegistry::get_verified_tools();
        $quar_map    = array_flip( ToolsPublishingScheduler::get_quarantined_ids() );
        $base_map    = array_flip( VerifiedToolsCatalog::get_verified_ids() );
        $extra_map   = array_flip( ToolsPublishingScheduler::get_published_extra_ids() );
        $file_counts = is_array( $inv['file_raw_counts'] ?? null ) ? $inv['file_raw_counts'] : array();
        $last_run    = is_array( $inv['last_run'] ?? null ) ? $inv['last_run'] : array();
        $next_cron   = (int) ( $inv['next_cron_ts'] ?? 0 );

        // Filter + Search + Pagination
        $filter_status = isset( $_GET['filter'] ) ? sanitize_key( (string) wp_unslash( $_GET['filter'] ) ) : 'all';
        if ( ! in_array( $filter_status, array( 'all', 'published', 'unpublished', 'quarantined' ), true ) ) {
            $filter_status = 'all';
        }
        $search_q   = isset( $_GET['s'] ) ? strtolower( sanitize_text_field( (string) wp_unslash( $_GET['s'] ) ) ) : '';
        $paged      = max( 1, (int) ( $_GET['paged'] ?? 1 ) );
        $per_page   = 40;

        $filtered_rows = array();
        foreach ( $all_tools as $slug => $tool ) {
            $key = sanitize_key( (string) $slug );
            if ( '' === $key || ! is_array( $tool ) ) {
                continue;
            }
            $is_quar = isset( $quar_map[ $key ] );
            $is_live = isset( $live_map[ $key ] ) && ! $is_quar;
            $status  = $is_quar ? 'quarantined' : ( $is_live ? 'published' : 'unpublished' );

            if ( 'all' !== $filter_status && $status !== $filter_status ) {
                continue;
            }
            $title = (string) ( $tool['name'] ?? ( $tool['title'] ?? $key ) );
            $cat   = (string) ( $tool['category'] ?? 'general' );
            if ( '' !== $search_q ) {
                $haystack = strtolower( $key . ' ' . $title . ' ' . $cat );
                if ( false === strpos( $haystack, $search_q ) ) {
                    continue;
                }
            }

            $ver    = (string) ( $tool['version'] ?? '1.0.0' );
            $origin = isset( $base_map[ $key ] )
                ? 'Core Verified'
                : ( '2.0.0' === $ver ? 'Extra 500' : ( '2.5.0' === $ver ? 'Master 1,000' : ( '3.0.0' === $ver ? 'NextGen 498' : 'Core Pattern' ) ) );

            $filtered_rows[] = array(
                'slug'   => $key,
                'title'  => $title,
                'cat'    => $cat,
                'origin' => $origin,
                'status' => $status,
                'is_drip'=> isset( $extra_map[ $key ] ),
            );
        }

        $total_filtered = count( $filtered_rows );
        $total_pages    = max( 1, (int) ceil( $total_filtered / $per_page ) );
        $paged          = min( $paged, $total_pages );
        $page_rows      = array_slice( $filtered_rows, ( $paged - 1 ) * $per_page, $per_page );
        $base_url       = admin_url( 'admin.php?page=hs-tools-publisher' );
        ?>
        <div class="wrap hs-admin-wrap" style="max-width:1240px; color:#e2e8f0;">
            <?php echo $notice_html; ?>
            <div style="background:#0b1120; padding:24px; border-radius:14px; border:1px solid #a78bfa; margin-bottom:18px;">
                <h1 style="color:#fff; margin:0 0 6px;">🧰 Tools Catalog Publisher, Exact Inventory &amp; Daily SEO Drip</h1>
                <p style="color:#94a3b8; margin:0; font-size:13px;">
                    Registry Breakdown: <strong><?php echo (int) ( $file_counts['core_registry'] ?? 541 ); ?></strong> Core Registry +
                    <strong><?php echo (int) ( $file_counts['extra_500'] ?? 500 ); ?></strong> Extra +
                    <strong><?php echo (int) ( $file_counts['master_1000'] ?? 1000 ); ?></strong> Master1000 +
                    <strong><?php echo (int) ( $file_counts['nextgen_498'] ?? 498 ); ?></strong> NextGen498 =
                    <strong style="color:#00f5d4;"><?php echo number_format( (int) ( $inv['raw_registry_total'] ?? 2539 ) ); ?> Total Deduplicated Tools</strong>.
                </p>

                <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(210px, 1fr)); gap:12px; margin-top:16px; font-variant-numeric:tabular-nums;">
                    <div style="background:#050811; border:1px solid #1e293b; border-radius:10px; padding:14px;">
                        <span style="display:block; font-size:11px; color:#94a3b8;">Total Catalog Inventory</span>
                        <strong style="font-size:24px; color:#fff;"><?php echo number_format( (int) $inv['raw_registry_total'] ); ?></strong>
                    </div>
                    <div style="background:#050811; border:1px solid #10b981; border-radius:10px; padding:14px;">
                        <span style="display:block; font-size:11px; color:#94a3b8;">Published &amp; Indexed Live</span>
                        <strong style="font-size:24px; color:#10b981;"><?php echo number_format( (int) $inv['published_live'] ); ?></strong>
                        <span style="display:block; font-size:11px; color:#64748b;"><?php echo (int) $inv['baseline_verified']; ?> Core + <?php echo (int) $inv['drip_extra_active']; ?> Drip/Batch</span>
                    </div>
                    <div style="background:#050811; border:1px solid #38bdf8; border-radius:10px; padding:14px;">
                        <span style="display:block; font-size:11px; color:#94a3b8;">Unpublished Queue (Ready)</span>
                        <strong style="font-size:24px; color:#38bdf8;"><?php echo number_format( (int) $inv['unpublished_backlog'] ); ?></strong>
                    </div>
                    <div style="background:#050811; border:1px solid #f59e0b; border-radius:10px; padding:14px;">
                        <span style="display:block; font-size:11px; color:#94a3b8;">Quarantined (Noindex)</span>
                        <strong style="font-size:24px; color:#fbbf24;"><?php echo number_format( (int) $inv['quarantined_manual'] ); ?></strong>
                    </div>
                </div>
            </div>

            <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(min(100%, 300px), 1fr)); gap:16px; margin-bottom:20px;">
                <div style="background:#0b1120; border:1px solid #1e293b; border-radius:12px; padding:20px;">
                    <h2 style="color:#00f5d4; margin:0 0 10px; font-size:16px;">⏱ Automated Daily SEO Drip Scheduler (WP-Cron)</h2>
                    <p style="color:#94a3b8; font-size:12.5px; margin:0 0 14px;">Gradually publishes new tools daily, clears XML sitemaps, updates <code>/llms.txt</code>, and pings IndexNow automatically.</p>
                    <form method="post" style="display:flex; flex-direction:column; gap:12px;">
                        <?php wp_nonce_field( 'hs_tools_publisher_nonce' ); ?>
                        <input type="hidden" name="hs_tp_action" value="save_drip" />
                        <label style="display:flex; align-items:center; gap:8px; color:#e2e8f0; font-weight:600; cursor:pointer;">
                            <input type="checkbox" name="hs_tools_drip_enabled" value="1" <?php checked( ! empty( $inv['drip_enabled'] ) ); ?> />
                            Enable Daily Automated Tool Publishing
                        </label>
                        <div style="display:flex; align-items:center; gap:10px; flex-wrap:wrap;">
                            <label for="hs_tools_drip_per_day" style="color:#cbd5e1; font-size:13px;">Tools Per Day (1–200):</label>
                            <input id="hs_tools_drip_per_day" type="number" min="1" max="200" name="hs_tools_drip_per_day" value="<?php echo (int) ( $inv['drip_rate'] ?? 10 ); ?>" style="width:90px; background:#050811; color:#fff; border:1px solid #334155; border-radius:6px; padding:6px 10px;" />
                            <button type="submit" class="button button-primary">Save Drip Schedule</button>
                        </div>
                        <div style="font-size:12px; color:#94a3b8; padding-top:6px; border-top:1px solid #1e293b;">
                            Next WP-Cron Run: <strong><?php echo $next_cron > 0 ? esc_html( wp_date( 'Y-m-d H:i', $next_cron ) ) : 'Paused / Not Scheduled'; ?></strong>
                            <?php if ( ! empty( $last_run['at'] ) ) : ?>
                                <br>Last Batch: <strong><?php echo (int) ( $last_run['count'] ?? 0 ); ?> tools</strong> at <?php echo esc_html( (string) $last_run['at'] ); ?> (<?php echo esc_html( (string) ( $last_run['source'] ?? 'cron' ) ); ?>)
                            <?php endif; ?>
                        </div>
                    </form>
                </div>

                <div style="background:#0b1120; border:1px solid #1e293b; border-radius:12px; padding:20px;">
                    <h2 style="color:#38bdf8; margin:0 0 10px; font-size:16px;">🚀 Manual Batch Publishing &amp; AdSense Crawl Safety</h2>
                    <p style="color:#94a3b8; font-size:12.5px; margin:0 0 12px;">
                        <strong style="color:#fbbf24;">SEO &amp; AdSense Tip:</strong> During AdSense review, drip-publish <strong>5–10 tools/day</strong> so Google indexes every 2,200+ word page cleanly without sudden URL spikes.
                    </p>
                    <div style="display:flex; gap:8px; flex-wrap:wrap; margin-bottom:12px;">
                        <?php foreach ( array( 5, 10, 25, 50 ) as $b_sz ) : ?>
                            <form method="post" style="margin:0;">
                                <?php wp_nonce_field( 'hs_tools_publisher_nonce' ); ?>
                                <input type="hidden" name="hs_tp_action" value="publish_batch" />
                                <input type="hidden" name="hs_batch_size" value="<?php echo (int) $b_sz; ?>" />
                                <button type="submit" class="button button-secondary">+ Publish Next <?php echo (int) $b_sz; ?></button>
                            </form>
                        <?php endforeach; ?>
                    </div>
                    <form method="post" style="padding-top:10px; border-top:1px solid #1e293b; display:flex; align-items:center; gap:10px; flex-wrap:wrap;">
                        <?php wp_nonce_field( 'hs_tools_publisher_nonce' ); ?>
                        <input type="hidden" name="hs_tp_action" value="publish_all" />
                        <button type="submit" class="button" style="background:#7c3aed; border-color:#8b5cf6; color:#fff; font-weight:700;" onclick="return confirm('Publish ALL remaining tools immediately into live catalog and /sitemap-tools.xml? Recommended only after initial AdSense approval.');">⚡ Bulk Activate All Remaining (<?php echo number_format( (int) $inv['unpublished_backlog'] ); ?>)</button>
                        <a href="<?php echo esc_url( home_url( '/sitemap-tools.xml' ) ); ?>" target="_blank" rel="noopener" style="color:#00f5d4; font-size:12px;">Open /sitemap-tools.xml ↗</a>
                        <a href="<?php echo esc_url( home_url( '/llms.txt' ) ); ?>" target="_blank" rel="noopener" style="color:#a78bfa; font-size:12px;">Open /llms.txt ↗</a>
                    </form>
                </div>
            </div>

            <div style="background:#0b1120; border:1px solid #1e293b; border-radius:12px; padding:20px;">
                <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px; margin-bottom:14px;">
                    <div style="display:flex; gap:6px; flex-wrap:wrap;">
                        <?php
                        $tabs = array(
                            'all'         => 'All (' . number_format( (int) $inv['raw_registry_total'] ) . ')',
                            'published'   => 'Published (' . number_format( (int) $inv['published_live'] ) . ')',
                            'unpublished' => 'Unpublished (' . number_format( (int) $inv['unpublished_backlog'] ) . ')',
                            'quarantined' => 'Quarantined (' . number_format( (int) $inv['quarantined_manual'] ) . ')',
                        );
                        foreach ( $tabs as $t_key => $t_lbl ) :
                            $active = ( $t_key === $filter_status );
                            $t_url  = add_query_arg( array( 'filter' => $t_key, 's' => $search_q ), $base_url );
                        ?>
                            <a href="<?php echo esc_url( $t_url ); ?>" class="button <?php echo $active ? 'button-primary' : 'button-secondary'; ?>"><?php echo esc_html( $t_lbl ); ?></a>
                        <?php endforeach; ?>
                    </div>
                    <form method="get" style="display:flex; gap:6px;">
                        <input type="hidden" name="page" value="hs-tools-publisher" />
                        <input type="hidden" name="filter" value="<?php echo esc_attr( $filter_status ); ?>" />
                        <input type="search" name="s" value="<?php echo esc_attr( $search_q ); ?>" placeholder="Search tool slug, title or category..." style="width:240px; background:#050811; color:#fff; border:1px solid #334155; border-radius:6px; padding:5px 10px;" />
                        <button type="submit" class="button">Filter</button>
                    </form>
                </div>

                <table style="width:100%; border-collapse:collapse; font-size:13px; text-align:left;">
                    <thead>
                        <tr style="border-bottom:1px solid #1e293b; color:#00f5d4;">
                            <th style="padding:10px;">Tool Name &amp; Slug</th>
                            <th style="padding:10px;">Category</th>
                            <th style="padding:10px;">Registry Source</th>
                            <th style="padding:10px;">Status</th>
                            <th style="padding:10px;">SEO Links &amp; Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ( empty( $page_rows ) ) : ?>
                            <tr><td colspan="5" style="padding:18px; color:#94a3b8; text-align:center;">No tools matched this filter/search query.</td></tr>
                        <?php else : ?>
                            <?php foreach ( $page_rows as $row ) :
                                $live_url   = home_url( '/tools/' . rawurlencode( $row['slug'] ) . '/' );
                                $banner_url = rest_url( 'hackersshikkhok/v1/tools/banner/' . rawurlencode( $row['slug'] ) );
                            ?>
                                <tr style="border-bottom:1px solid #1e293b; color:#cbd5e1;">
                                    <td style="padding:10px;">
                                        <strong style="color:#fff;"><?php echo esc_html( $row['title'] ); ?></strong>
                                        <div style="font-family:monospace; color:#94a3b8; font-size:11px;">/tools/<?php echo esc_html( $row['slug'] ); ?>/</div>
                                    </td>
                                    <td style="padding:10px;"><?php echo esc_html( strtoupper( $row['cat'] ) ); ?></td>
                                    <td style="padding:10px; font-size:12px; color:#94a3b8;"><?php echo esc_html( $row['origin'] ); ?></td>
                                    <td style="padding:10px;">
                                        <?php if ( 'published' === $row['status'] ) : ?>
                                            <span style="padding:2px 8px; border-radius:4px; background:rgba(16,185,129,0.16); color:#6ee7b7; font-size:11px; font-weight:700;">LIVE</span>
                                        <?php elseif ( 'quarantined' === $row['status'] ) : ?>
                                            <span style="padding:2px 8px; border-radius:4px; background:rgba(245,158,11,0.16); color:#fbbf24; font-size:11px; font-weight:700;">QUARANTINED</span>
                                        <?php else : ?>
                                            <span style="padding:2px 8px; border-radius:4px; background:#1e293b; color:#94a3b8; font-size:11px; font-weight:700;">QUEUED</span>
                                        <?php endif; ?>
                                    </td>
                                    <td style="padding:10px;">
                                        <div style="display:flex; gap:6px; align-items:center; flex-wrap:wrap;">
                                            <a href="<?php echo esc_url( $live_url ); ?>" target="_blank" rel="noopener" class="button button-small">Open Tool ↗</a>
                                            <a href="<?php echo esc_url( $banner_url ); ?>" target="_blank" rel="noopener" class="button button-small">PNG Social Card ↗</a>
                                            <form method="post" style="margin:0;">
                                                <?php wp_nonce_field( 'hs_tools_publisher_nonce' ); ?>
                                                <input type="hidden" name="tool_slug" value="<?php echo esc_attr( $row['slug'] ); ?>" />
                                                <?php if ( 'quarantined' === $row['status'] ) : ?>
                                                    <input type="hidden" name="hs_tp_action" value="restore_single" />
                                                    <button type="submit" class="button button-small" style="color:#10b981;">✓ Restore Live</button>
                                                <?php elseif ( 'published' === $row['status'] ) : ?>
                                                    <input type="hidden" name="hs_tp_action" value="quarantine_single" />
                                                    <button type="submit" class="button button-small" style="color:#f59e0b;">⏸ Quarantine</button>
                                                <?php else : ?>
                                                    <input type="hidden" name="hs_tp_action" value="publish_single" />
                                                    <button type="submit" class="button button-small button-primary">Publish Now</button>
                                                <?php endif; ?>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>

                <?php if ( $total_pages > 1 ) : ?>
                    <div style="display:flex; justify-content:space-between; align-items:center; margin-top:14px; font-size:12.5px; color:#94a3b8;">
                        <span>Showing page <?php echo (int) $paged; ?> of <?php echo (int) $total_pages; ?> (<?php echo number_format( $total_filtered ); ?> matching tools)</span>
                        <div style="display:flex; gap:6px;">
                            <?php if ( $paged > 1 ) : ?>
                                <a class="button button-small" href="<?php echo esc_url( add_query_arg( array( 'filter' => $filter_status, 's' => $search_q, 'paged' => $paged - 1 ), $base_url ) ); ?>">← Prev</a>
                            <?php endif; ?>
                            <?php if ( $paged < $total_pages ) : ?>
                                <a class="button button-small" href="<?php echo esc_url( add_query_arg( array( 'filter' => $filter_status, 's' => $search_q, 'paged' => $paged + 1 ), $base_url ) ); ?>">Next →</a>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        <?php
    }

    public static function render_analytics_screen(): void {
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( esc_html__( 'Unauthorized access.', 'hackersshikkhok-theme' ) );
        }
        global $wpdb;

        $posts_count     = (int) ( wp_count_posts( 'post' )->publish ?? 0 ) + (int) ( wp_count_posts( 'tutorials' )->publish ?? 0 );
        $pending_posts   = (int) ( wp_count_posts( 'post' )->pending ?? 0 ) + (int) ( wp_count_posts( 'tools' )->pending ?? 0 );
        $qa_count        = (int) ( wp_count_posts( 'hs_question' )->publish ?? 0 );
        $courses_count   = (int) ( wp_count_posts( 'hs_course' )->publish ?? 0 );
        $users_count     = (int) ( count_users()['total_users'] ?? 0 );
        $comments_count  = (int) ( wp_count_comments()->approved ?? 0 );
        $certs_table     = $wpdb->prefix . 'hs_certificates';
        $certs_issued    = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $certs_table ) ) ? (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$certs_table}" ) : 0;
        $tools_stats     = class_exists( UniversalToolRegistry::class )
            ? UniversalToolRegistry::get_quarantine_stats()
            : array( 'verified_active' => 0, 'quarantined_clones' => 0 );
        $tools_count     = (int) $tools_stats['verified_active'];
        ?>
        <div class="wrap hs-admin-wrap" style="max-width:1150px; color:#e2e8f0;">
            <div style="background:#0b1120; padding:22px; border-radius:14px; border:1px solid #00f5d4; margin-bottom:20px;">
                <h1 style="color:#fff; margin:0 0 6px;">📊 HackersShikkhok Platform Analytics &amp; Quick Admin</h1>
                <p style="color:#94a3b8; margin:0; font-size:13px;">Live database counts across Articles, Q&amp;A Forum, Verified Tools, Academy LMS &amp; Members.</p>
            </div>

            <div style="display:grid; grid-template-columns:repeat(auto-fill, minmax(220px, 1fr)); gap:14px; margin-bottom:24px; font-variant-numeric:tabular-nums;">
                <div style="background:#0b1120; border:1px solid #1e293b; border-radius:12px; padding:16px;"><span style="color:#94a3b8; font-size:12px;">Published Posts &amp; Tutorials</span><strong style="display:block; font-size:26px; color:#00f5d4;"><?php echo number_format( $posts_count ); ?></strong></div>
                <div style="background:#0b1120; border:1px solid #1e293b; border-radius:12px; padding:16px;"><span style="color:#94a3b8; font-size:12px;">Q&amp;A Topics Published</span><strong style="display:block; font-size:26px; color:#fbbf24;"><?php echo number_format( $qa_count ); ?></strong></div>
                <div style="background:#0b1120; border:1px solid #1e293b; border-radius:12px; padding:16px;"><span style="color:#94a3b8; font-size:12px;">Verified Tools (<?php echo (int) $tools_stats['quarantined_clones']; ?> Quarantined)</span><strong style="display:block; font-size:26px; color:#10b981;"><?php echo number_format( $tools_count ); ?></strong></div>
                <div style="background:#0b1120; border:1px solid #1e293b; border-radius:12px; padding:16px;"><span style="color:#94a3b8; font-size:12px;">Academy Courses &amp; Certs</span><strong style="display:block; font-size:26px; color:#a78bfa;"><?php echo number_format( $courses_count ); ?> / <?php echo number_format( $certs_issued ); ?></strong></div>
                <div style="background:#0b1120; border:1px solid #1e293b; border-radius:12px; padding:16px;"><span style="color:#94a3b8; font-size:12px;">Registered Members</span><strong style="display:block; font-size:26px; color:#38bdf8;"><?php echo number_format( $users_count ); ?></strong></div>
                <div style="background:#0b1120; border:1px solid #1e293b; border-radius:12px; padding:16px;"><span style="color:#94a3b8; font-size:12px;">Pending Submissions / Comments</span><strong style="display:block; font-size:26px; color:#f43f5e;"><?php echo number_format( $pending_posts ); ?> / <?php echo number_format( $comments_count ); ?></strong></div>
            </div>

            <div style="background:#0b1120; border:1px solid #1e293b; border-radius:12px; padding:20px;">
                <h2 style="color:#fff; margin:0 0 14px;">⚡ Direct Content &amp; Ecosystem Management Links</h2>
                <div style="display:flex; gap:10px; flex-wrap:wrap;">
                    <a class="button button-primary" href="<?php echo esc_url( admin_url( 'edit.php' ) ); ?>">Manage Posts</a>
                    <a class="button button-secondary" href="<?php echo esc_url( admin_url( 'edit.php?post_type=hs_question' ) ); ?>">Manage Q&amp;A</a>
                    <a class="button button-secondary" href="<?php echo esc_url( admin_url( 'edit.php?post_type=tools' ) ); ?>">Manage Pending Tools</a>
                    <a class="button button-secondary" href="<?php echo esc_url( admin_url( 'edit.php?post_type=hs_course' ) ); ?>">Manage Courses</a>
                    <a class="button button-secondary" href="<?php echo esc_url( admin_url( 'edit-comments.php' ) ); ?>">Comments &amp; Reviews</a>
                    <a class="button button-secondary" href="<?php echo esc_url( admin_url( 'users.php' ) ); ?>">Manage Members</a>
                    <a class="button button-secondary" href="<?php echo esc_url( admin_url( 'edit-tags.php?taxonomy=category' ) ); ?>">Categories</a>
                    <a class="button button-secondary" href="<?php echo esc_url( admin_url( 'admin.php?page=hs-moderation-queue' ) ); ?>">Moderation Queue</a>
                </div>
            </div>
        </div>
        <?php
    }

    public static function render_performance_screen(): void {
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( esc_html__( 'Unauthorized access.', 'hackersshikkhok-core' ) );
        }

        $msg = '';
        if ( isset( $_POST['hs_purge_cache'] ) && check_admin_referer( 'hs_purge_cache_nonce' ) ) {
            \HackersShikkhok\Theme\Core\CacheCompatibilityManager::purge_all();
            $msg = '<div class="notice notice-success is-dismissible"><p><strong>✓ All site caches, transients, object cache, and 1200×630 social preview cards purged successfully!</strong></p></div>';
        } elseif ( isset( $_POST['hs_purge_og_only'] ) && check_admin_referer( 'hs_purge_og_nonce' ) ) {
            $removed = class_exists( '\\HackersShikkhok\\Theme\\Modules\\SEO\\SocialShareImageEngine' )
                ? \HackersShikkhok\Theme\Modules\SEO\SocialShareImageEngine::invalidate_all_cache()
                : 0;
            $msg = '<div class="notice notice-success is-dismissible"><p><strong>✓ Social OG PNG Cache cleared (' . (int) $removed . ' images removed). Fresh 1200×630 cards will regenerate automatically on next visit/share.</strong></p></div>';
        }

        $og_stats = class_exists( '\\HackersShikkhok\\Theme\\Modules\\SEO\\SocialShareImageEngine' )
            ? \HackersShikkhok\Theme\Modules\SEO\SocialShareImageEngine::get_cache_stats()
            : array( 'count' => 0, 'bytes' => 0 );
        $home_enc = rawurlencode( home_url( '/' ) );
        ?>
        <div class="wrap hs-admin-wrap" style="max-width:960px; color:#e2e8f0;">
            <div style="background:#0b1120; padding:24px; border-radius:14px; border:1px solid #00f5d4; margin-bottom:20px;">
                <h1 style="color:#fff; margin:0 0 8px;">⚡ Performance, Cache &amp; Social OG Manager</h1>
                <p style="color:#94a3b8; margin:0; font-size:13px;">Manage site caching, regenerate 1200×630 social preview cards for Facebook/TikTok/WhatsApp, and inspect live meta tags.</p>
            </div>
            <?php echo $msg; ?>
            <div style="display:grid; grid-template-columns:repeat(auto-fit,minmax(min(100%, 300px),1fr)); gap:18px; margin-bottom:20px;">
                <div style="background:#0b1120; padding:24px; border-radius:14px; border:1px solid #1e293b; text-align:center;">
                    <form method="post" action="">
                        <?php wp_nonce_field( 'hs_purge_cache_nonce' ); ?>
                        <h2 style="color:#fff; margin-top:0;">Purge All Site Caches</h2>
                        <p style="color:#94a3b8; margin-bottom:20px; font-size:13px;">Clear transients, object cache, LiteSpeed page cache, and cached social OG PNG thumbnails.</p>
                        <input type="submit" name="hs_purge_cache" class="button button-primary button-hero" value="Purge Site Cache Now" style="background:#f43f5e; border-color:#f43f5e; color:#fff; font-weight:800; padding:10px 22px; border-radius:8px; cursor:pointer;" />
                    </form>
                    <div style="margin-top:16px; padding-top:14px; border-top:1px solid #1e293b;">
                        <a href="<?php echo esc_url( admin_url( 'admin.php?page=hs-lscache' ) ); ?>" class="button button-secondary" style="font-weight:700;">
                            ⚡ Native LiteSpeed Cache Suite →
                        </a>
                    </div>
                </div>
                <div style="background:#0b1120; padding:24px; border-radius:14px; border:1px solid #1e293b;">
                    <h2 style="color:#fff; margin-top:0;">🖼️ Social Share Card Cache (1200×630 PNG)</h2>
                    <p style="color:#94a3b8; font-size:13px; margin-bottom:14px;">
                        Cached Cards: <strong style="color:#00f5d4;"><?php echo esc_html( (string) (int) ( $og_stats['count'] ?? 0 ) ); ?></strong>
                        &nbsp;·&nbsp; Size: <strong style="color:#38bdf8;"><?php echo esc_html( size_format( (int) ( $og_stats['bytes'] ?? 0 ) ) ); ?></strong>
                    </p>
                    <form method="post" action="" style="margin-bottom:14px;">
                        <?php wp_nonce_field( 'hs_purge_og_nonce' ); ?>
                        <input type="submit" name="hs_purge_og_only" class="button button-secondary" value="Clear &amp; Rebuild Social PNG Cards" style="font-weight:700;" />
                    </form>
                    <div style="border-top:1px solid #1e293b; padding-top:12px; display:flex; gap:8px; flex-wrap:wrap;">
                        <a href="<?php echo esc_url( 'https://developers.facebook.com/tools/debug/?q=' . $home_enc ); ?>" target="_blank" rel="noopener" class="button button-small">Facebook Sharing Debugger ↗</a>
                        <a href="<?php echo esc_url( 'https://www.linkedin.com/post-inspector/inspect/' . $home_enc ); ?>" target="_blank" rel="noopener" class="button button-small">LinkedIn Inspector ↗</a>
                        <a href="<?php echo esc_url( 'https://cards-dev.twitter.com/validator' ); ?>" target="_blank" rel="noopener" class="button button-small">X Card Validator ↗</a>
                    </div>
                </div>
            </div>
            <div style="background:#0b1120; padding:20px; border-radius:14px; border:1px solid #1e293b;">
                <h3 style="color:#fff; margin:0 0 12px;">Live Hub Preview Cards (1200×630 PNG Verification)</h3>
                <div style="display:grid; grid-template-columns:repeat(auto-fit,minmax(200px,1fr)); gap:12px;">
                    <?php
                    $hubs = array(
                        'Homepage'       => home_url( '/wp-content/themes/hackersshikkhok-theme/assets/images/og-preview.png' ),
                        'Tools Center'   => rest_url( 'hackersshikkhok/v1/og/hub/tools' ),
                        'Courses Hub'    => rest_url( 'hackersshikkhok/v1/og/hub/courses' ),
                        'Forum Center'   => rest_url( 'hackersshikkhok/v1/og/hub/forum' ),
                        'Categories Dir' => rest_url( 'hackersshikkhok/v1/og/hub/categories' ),
                        'Tech News Hub'  => rest_url( 'hackersshikkhok/v1/og/hub/news' ),
                    );
                    foreach ( $hubs as $label => $img_src ) :
                    ?>
                    <a href="<?php echo esc_url( $img_src ); ?>" target="_blank" rel="noopener" style="display:block; background:#020617; border:1px solid #1e293b; border-radius:10px; overflow:hidden; text-decoration:none; color:#e2e8f0;">
                        <img src="<?php echo esc_url( $img_src ); ?>" alt="<?php echo esc_attr( $label ); ?>" style="width:100%; height:auto; aspect-ratio:1200/630; object-fit:cover; display:block;" loading="lazy" />
                        <div style="padding:8px 10px; font-size:12px; font-weight:700;"><?php echo esc_html( $label ); ?> ↗</div>
                    </a>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
        <?php
    }

    /**
     * Render Image SEO & Social Studio Admin Page
     * Customize Website Logo, Hub Banners, Tool Category Banners, Course Faculty Banners & Category Thumbnails,
     * configure auto-featured-image on publish, and batch-assign missing thumbnails across all published CPTs.
     */
    public static function render_image_seo_studio_screen(): void {
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( esc_html__( 'Unauthorized access.', 'hackersshikkhok-theme' ) );
        }

        $notice_html = '';

        if ( isset( $_POST['hs_studio_action'] ) && check_admin_referer( 'hs_image_seo_studio_nonce' ) ) {
            $action = sanitize_key( (string) wp_unslash( $_POST['hs_studio_action'] ) );

            if ( 'save_studio_settings' === $action ) {
                // 1. Save auto_featured_image_on_publish setting in Tab 4 option
                $master_opt = get_option( 'hs_theme_master_settings', array() );
                if ( ! is_array( $master_opt ) ) {
                    $master_opt = array();
                }
                $master_opt['auto_featured_image_on_publish'] = ! empty( $_POST['auto_featured_image_on_publish'] ) ? 1 : 0;
                update_option( 'hs_theme_master_settings', $master_opt );

                // 2. Save Brand Logo + Hubs + Tool Categories + Course Faculties Attachment Overrides
                $posted_overrides = isset( $_POST['hs_overrides'] ) && is_array( $_POST['hs_overrides'] ) ? wp_unslash( $_POST['hs_overrides'] ) : array();
                $new_overrides    = array();
                foreach ( $posted_overrides as $k => $val ) {
                    $key = sanitize_key( (string) $k );
                    $id  = absint( $val );
                    if ( '' !== $key && $id > 0 ) {
                        $new_overrides[ $key ] = $id;
                    }
                }
                SocialShareImageEngine::save_image_overrides( $new_overrides );

                // 3. Save Taxonomy Term Custom Images (`_hs_term_image_id`)
                $posted_terms = isset( $_POST['hs_term_images'] ) && is_array( $_POST['hs_term_images'] ) ? wp_unslash( $_POST['hs_term_images'] ) : array();
                foreach ( $posted_terms as $term_id_raw => $att_raw ) {
                    $tid = absint( $term_id_raw );
                    $aid = absint( $att_raw );
                    if ( $tid <= 0 ) {
                        continue;
                    }
                    if ( $aid > 0 ) {
                        update_term_meta( $tid, SocialShareImageEngine::TERM_IMAGE_META, $aid );
                    } else {
                        delete_term_meta( $tid, SocialShareImageEngine::TERM_IMAGE_META );
                    }
                }

                SocialShareImageEngine::invalidate_all_cache();
                if ( class_exists( '\\HackersShikkhok\\Theme\\Core\\CacheCompatibilityManager' ) ) {
                    \HackersShikkhok\Theme\Core\CacheCompatibilityManager::purge_all();
                }

                $notice_html = '<div class="notice notice-success is-dismissible"><p><strong>✓ Saved Image SEO Studio overrides, auto-featured-image rule, and term thumbnails! Fresh 1200×630 cards are active immediately.</strong></p></div>';
            } elseif ( 'rebuild_social_cache' === $action ) {
                $removed = SocialShareImageEngine::invalidate_all_cache();
                $notice_html = '<div class="notice notice-success is-dismissible"><p><strong>✓ Cleared ' . (int) $removed . ' cached PNG social cards. Every URL will render a crisp v3 card on next request or share.</strong></p></div>';
            }
        }

        $overrides   = SocialShareImageEngine::get_image_overrides();
        $auto_feat   = function_exists( 'hs_get_setting' ) ? (bool) hs_get_setting( 'auto_featured_image_on_publish', true ) : true;
        $audit       = class_exists( VisualAssetFactory::class )
            ? VisualAssetFactory::get_thumbnail_audit_stats()
            : array( 'total_published' => 0, 'missing_thumb' => 0, 'legacy_or_dark' => 0, 'needs_upgrade' => 0, 'upgraded_v2' => 0 );
        $og_stats    = SocialShareImageEngine::get_cache_stats();
        $bot_nonce   = wp_create_nonce( 'hs_bot_admin_nonce' );
        $ajax_url    = admin_url( 'admin-ajax.php' );
        $brand_logo  = SocialShareImageEngine::get_brand_logo_object();
        $home_enc    = rawurlencode( home_url( '/' ) );

        $hub_defs = array(
            'home'       => array( 'label' => 'Homepage Banner (/)', 'url' => home_url( '/' ) ),
            'tools'      => array( 'label' => 'Tools Center (/tools/)', 'url' => home_url( '/tools/' ) ),
            'courses'    => array( 'label' => 'Course Center (/courses/)', 'url' => home_url( '/courses/' ) ),
            'forum'      => array( 'label' => 'Forum Center (/forum/)', 'url' => home_url( '/forum/' ) ),
            'categories' => array( 'label' => 'Categories Directory (/categories/)', 'url' => home_url( '/categories/' ) ),
            'news'       => array( 'label' => 'Tech News Hub (/tech-news/)', 'url' => home_url( '/tech-news/' ) ),
            'reviews'    => array( 'label' => 'Device Reviews (/device-reviews/)', 'url' => home_url( '/device-reviews/' ) ),
            'prices'     => array( 'label' => 'Device Prices (/device-prices/)', 'url' => home_url( '/device-prices/' ) ),
        );

        $tool_cats = class_exists( CategoryArchitecture::class )
            ? CategoryArchitecture::get_tool_category_definitions()
            : array();
        $faculties = class_exists( CategoryArchitecture::class )
            ? CategoryArchitecture::get_faculty_definitions()
            : array();

        $term_rows = array();
        foreach ( array( 'category', 'news_category', 'device_brand' ) as $tax_slug ) {
            if ( ! taxonomy_exists( $tax_slug ) ) {
                continue;
            }
            $terms = get_terms( array(
                'taxonomy'   => $tax_slug,
                'hide_empty' => false,
                'number'     => 60,
            ) );
            if ( is_array( $terms ) ) {
                foreach ( $terms as $term ) {
                    if ( ! ( $term instanceof WP_Term ) || 'uncategorized' === $term->slug ) {
                        continue;
                    }
                    $term_rows[] = $term;
                }
            }
        }
        ?>
        <div class="wrap hs-admin-wrap" style="max-width:1240px;color:#e2e8f0;">
            <div style="background:linear-gradient(135deg,#0b1120,#0f172a);border:1px solid #ec4899;border-radius:16px;padding:24px;margin-bottom:20px;">
                <div style="display:flex;justify-content:space-between;align-items:flex-start;flex-wrap:wrap;gap:14px;">
                    <div>
                        <h1 style="color:#fff;margin:0 0 6px;font-size:24px;">🖼️ Image SEO, Featured Thumbnails &amp; Social Share Studio</h1>
                        <p style="color:#94a3b8;margin:0;font-size:13.5px;">Every Logo, Hub, Tool Category, Individual Tool, Course Faculty, Course, Post Category &amp; Article has its own unique 1200×630 PNG visual card + real Media Library Featured Image.</p>
                    </div>
                    <form method="post" style="margin:0;">
                        <?php wp_nonce_field( 'hs_image_seo_studio_nonce' ); ?>
                        <input type="hidden" name="hs_studio_action" value="rebuild_social_cache" />
                        <button type="submit" class="button button-secondary" style="font-weight:700;">♻️ Rebuild Cached Social PNGs (<?php echo (int) ( $og_stats['count'] ?? 0 ); ?>)</button>
                    </form>
                </div>

                <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(175px,1fr));gap:12px;margin-top:18px;font-variant-numeric:tabular-nums;">
                    <div style="background:#050811;border:1px solid #1e293b;border-radius:10px;padding:12px;">
                        <span style="display:block;font-size:11px;color:#94a3b8;">Published Articles / Courses / Q&amp;A</span>
                        <strong style="font-size:20px;color:#38bdf8;"><?php echo number_format( (int) $audit['total_published'] ); ?></strong>
                    </div>
                    <div style="background:#050811;border:1px solid <?php echo (int) $audit['missing_thumb'] > 0 ? '#f43f5e' : '#10b981'; ?>;border-radius:10px;padding:12px;">
                        <span style="display:block;font-size:11px;color:#94a3b8;">Missing Featured Images</span>
                        <strong id="hs-studio-stat-missing" style="font-size:20px;color:<?php echo (int) $audit['missing_thumb'] > 0 ? '#f43f5e' : '#10b981'; ?>;"><?php echo number_format( (int) $audit['missing_thumb'] ); ?></strong>
                    </div>
                    <div style="background:#050811;border:1px solid #1e293b;border-radius:10px;padding:12px;">
                        <span style="display:block;font-size:11px;color:#94a3b8;">Studio Covers Ready</span>
                        <strong id="hs-studio-stat-ready" style="font-size:20px;color:#00f5d4;"><?php echo number_format( (int) $audit['upgraded_v2'] ); ?></strong>
                    </div>
                    <div style="background:#050811;border:1px solid #1e293b;border-radius:10px;padding:12px;">
                        <span style="display:block;font-size:11px;color:#94a3b8;">Cached 1200×630 PNGs</span>
                        <strong style="font-size:20px;color:#a78bfa;"><?php echo number_format( (int) ( $og_stats['count'] ?? 0 ) ); ?> (<?php echo esc_html( size_format( (int) ( $og_stats['bytes'] ?? 0 ) ) ); ?>)</strong>
                    </div>
                </div>
            </div>

            <?php echo $notice_html; ?>

            <!-- 1-Click Missing Featured Image Backfill + Validation Tools -->
            <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%, 300px),1fr));gap:16px;margin-bottom:20px;">
                <div style="background:#0b1120;border:1px solid #1e293b;border-radius:14px;padding:20px;">
                    <h2 style="color:#00f5d4;margin:0 0 8px;font-size:16px;">⚡ 1-Click Missing Featured Image Backfill</h2>
                    <p style="color:#94a3b8;font-size:12.5px;margin:0 0 12px;">Generates real bespoke WordPress Media Library Featured Images (<code>_thumbnail_id</code>) for every published Post, Course, Q&amp;A, Review &amp; Price that currently lacks one.</p>
                    <div style="display:flex;gap:10px;flex-wrap:wrap;align-items:center;">
                        <button type="button" id="hs-studio-backfill-btn" class="button button-primary" style="background:#00f5d4;color:#020617;border-color:#00f5d4;font-weight:800;">✨ Generate Missing Featured Images (<?php echo (int) $audit['missing_thumb']; ?>)</button>
                        <button type="button" id="hs-studio-upgrade-all-btn" class="button button-secondary">🔄 Refresh All Legacy Covers (<?php echo (int) $audit['needs_upgrade']; ?>)</button>
                        <button type="button" id="hs-studio-stop-btn" class="button" style="display:none;color:#f43f5e;">⏹ Stop</button>
                    </div>
                    <div id="hs-studio-progress-wrap" style="display:none;margin-top:12px;">
                        <div style="display:flex;justify-content:space-between;font-size:12px;color:#cbd5e1;margin-bottom:4px;">
                            <span id="hs-studio-progress-lbl">Starting...</span>
                            <span id="hs-studio-progress-pct">0%</span>
                        </div>
                        <div style="height:8px;background:#020617;border-radius:99px;overflow:hidden;border:1px solid #1e293b;">
                            <div id="hs-studio-progress-bar" style="height:100%;width:0%;background:linear-gradient(90deg,#00f5d4,#38bdf8);transition:width 0.25s;"></div>
                        </div>
                    </div>
                    <div id="hs-studio-backfill-status" style="margin-top:8px;font-size:12.5px;color:#94a3b8;"></div>
                </div>

                <div style="background:#0b1120;border:1px solid #1e293b;border-radius:14px;padding:20px;">
                    <h2 style="color:#38bdf8;margin:0 0 8px;font-size:16px;">🔍 Google 2026 Image, Video &amp; Social Checkers</h2>
                    <p style="color:#94a3b8;font-size:12.5px;margin:0 0 12px;">Verify Google Rich Results, XML Image Sitemaps, Video Sitemaps, and Facebook/LinkedIn OpenGraph preview scraping.</p>
                    <div style="display:flex;gap:8px;flex-wrap:wrap;">
                        <a href="<?php echo esc_url( 'https://search.google.com/test/rich-results?url=' . $home_enc ); ?>" target="_blank" rel="noopener" class="button button-small">Google Rich Results ↗</a>
                        <a href="<?php echo esc_url( 'https://developers.facebook.com/tools/debug/?q=' . $home_enc ); ?>" target="_blank" rel="noopener" class="button button-small">Facebook Share Debugger ↗</a>
                        <a href="<?php echo esc_url( home_url( '/sitemap-categories.xml' ) ); ?>" target="_blank" rel="noopener" class="button button-small">/sitemap-categories.xml ↗</a>
                        <a href="<?php echo esc_url( home_url( '/sitemap-tools.xml' ) ); ?>" target="_blank" rel="noopener" class="button button-small">/sitemap-tools.xml ↗</a>
                        <a href="<?php echo esc_url( home_url( '/sitemap-courses.xml' ) ); ?>" target="_blank" rel="noopener" class="button button-small">/sitemap-courses.xml ↗</a>
                        <a href="<?php echo esc_url( home_url( '/sitemap-videos.xml' ) ); ?>" target="_blank" rel="noopener" class="button button-small">/sitemap-videos.xml ↗</a>
                    </div>
                </div>
            </div>

            <form method="post" action="">
                <?php wp_nonce_field( 'hs_image_seo_studio_nonce' ); ?>
                <input type="hidden" name="hs_studio_action" value="save_studio_settings" />

                <!-- Automation Toggle + Save Bar -->
                <div style="background:#0b1120;border:1px solid #00f5d4;border-radius:14px;padding:18px;margin-bottom:20px;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:14px;">
                    <label style="display:flex;align-items:center;gap:10px;font-size:13.5px;color:#fff;cursor:pointer;">
                        <input type="checkbox" name="auto_featured_image_on_publish" value="1" <?php checked( $auto_feat ); ?> />
                        <span><strong>Auto-Generate Unique Featured Image on Publish</strong> (Automatically attaches a category-bespoke cover whenever any post, course, Q&amp;A, review, or news item is published without a manual thumbnail)</span>
                    </label>
                    <button type="submit" class="button button-primary button-large" style="background:#ec4899;border-color:#ec4899;font-weight:800;">💾 Save All Image Overrides &amp; Settings</button>
                </div>

                <!-- Section A: Website Brand Logo & Search Icon -->
                <div style="background:#0b1120;border:1px solid #1e293b;border-radius:14px;padding:20px;margin-bottom:20px;">
                    <h2 style="color:#fff;margin:0 0 6px;font-size:17px;">1. Website Brand Logo &amp; Google Search / App Icon (512×512 PNG)</h2>
                    <p style="color:#94a3b8;font-size:12.5px;margin:0 0 14px;">Used across Google Search Site Icon, Organization Schema logo, Apple Touch Icon (180×180), and Android PWA manifest.</p>
                    <?php
                    $logo_override_id = (int) ( $overrides['brand_logo'] ?? 0 );
                    $logo_default_url = file_exists( HS_THEME_DIR . '/assets/images/icon-512x512.png' )
                        ? HS_THEME_URI . '/assets/images/icon-512x512.png'
                        : HS_THEME_URI . '/assets/images/icon-256x256.png';
                    ?>
                    <div class="hs-studio-slot" style="display:flex;align-items:center;gap:16px;flex-wrap:wrap;background:#050811;border:1px solid #1e293b;border-radius:12px;padding:14px;max-width:620px;">
                        <img class="hs-studio-preview" data-default-src="<?php echo esc_url( $logo_default_url ); ?>" src="<?php echo esc_url( $brand_logo['url'] ); ?>" alt="Website Brand Logo" style="width:96px;height:96px;border-radius:14px;object-fit:cover;background:#020617;border:1px solid #334155;" />
                        <div style="flex:1;min-width:220px;">
                            <strong style="color:#fff;display:block;margin-bottom:4px;">HackersShikkhok Official Logo / Favicon</strong>
                            <span style="font-size:11.5px;color:#94a3b8;display:block;margin-bottom:8px;">Active: <?php echo (int) $brand_logo['width']; ?>×<?php echo (int) $brand_logo['height']; ?> PNG <?php echo $logo_override_id > 0 ? '(Custom Media #' . $logo_override_id . ')' : '(Built-in 512×512 Vector Logo)'; ?></span>
                            <input type="hidden" class="hs-studio-input" name="hs_overrides[brand_logo]" value="<?php echo $logo_override_id; ?>" />
                            <button type="button" class="button button-small hs-studio-pick-btn">📁 Choose Custom Logo</button>
                            <button type="button" class="button button-small hs-studio-reset-btn">↺ Reset Default</button>
                        </div>
                    </div>
                </div>

                <!-- Section B: Platform Hubs -->
                <div style="background:#0b1120;border:1px solid #1e293b;border-radius:14px;padding:20px;margin-bottom:20px;">
                    <h2 style="color:#fff;margin:0 0 6px;font-size:17px;">2. Platform Hubs (Homepage, Tools Center, Course Center, Forum, Categories, News, Reviews, Prices)</h2>
                    <p style="color:#94a3b8;font-size:12.5px;margin:0 0 14px;">Every hub displays its own distinct 1200×630 PNG social card and hero graphic automatically — or upload your own custom artwork below.</p>
                    <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(260px,1fr));gap:14px;">
                        <?php foreach ( $hub_defs as $hub_key => $hub_meta ) :
                            $auto_card = rest_url( 'hackersshikkhok/v1/og/hub/' . $hub_key );
                            $live_card = SocialShareImageEngine::resolve_hub_og_image( $hub_key );
                            $ov_id     = (int) ( $overrides[ $hub_key ] ?? 0 );
                        ?>
                            <div class="hs-studio-slot" style="background:#050811;border:1px solid #1e293b;border-radius:12px;overflow:hidden;">
                                <img class="hs-studio-preview" data-default-src="<?php echo esc_url( $auto_card ); ?>" src="<?php echo esc_url( $live_card['url'] ); ?>" alt="<?php echo esc_attr( $hub_meta['label'] ); ?>" style="width:100%;height:auto;aspect-ratio:1200/630;object-fit:cover;display:block;background:#020617;" loading="lazy" />
                                <div style="padding:12px;">
                                    <strong style="color:#fff;display:block;font-size:13px;margin-bottom:4px;"><?php echo esc_html( $hub_meta['label'] ); ?></strong>
                                    <input type="hidden" class="hs-studio-input" name="hs_overrides[<?php echo esc_attr( $hub_key ); ?>]" value="<?php echo $ov_id; ?>" />
                                    <div style="display:flex;gap:6px;flex-wrap:wrap;margin-top:8px;">
                                        <button type="button" class="button button-small hs-studio-pick-btn">📁 Custom</button>
                                        <button type="button" class="button button-small hs-studio-reset-btn">↺ Auto</button>
                                        <a href="<?php echo esc_url( $live_card['url'] ); ?>" target="_blank" rel="noopener" class="button button-small">↗</a>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Section C: Tool Categories -->
                <?php if ( ! empty( $tool_cats ) ) : ?>
                <div style="background:#0b1120;border:1px solid #1e293b;border-radius:14px;padding:20px;margin-bottom:20px;">
                    <h2 style="color:#fff;margin:0 0 6px;font-size:17px;">3. Tool Categories (<?php echo count( $tool_cats ); ?> Unique Tool Category Cards)</h2>
                    <p style="color:#94a3b8;font-size:12.5px;margin:0 0 14px;">Used on <code>/tools/category/{slug}/</code>, OpenGraph cards, and Google Image Sitemaps. Every individual tool (118+) also renders its own dedicated banner.</p>
                    <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(260px,1fr));gap:14px;">
                        <?php foreach ( $tool_cats as $tc_slug => $tc_cfg ) :
                            $tc_slug_clean = sanitize_key( (string) $tc_slug );
                            $ov_key        = 'tools_' . $tc_slug_clean;
                            $auto_card     = rest_url( 'hackersshikkhok/v1/og/hub/tools/' . $tc_slug_clean );
                            $live_card     = SocialShareImageEngine::resolve_hub_og_image( 'tools', $tc_slug_clean );
                            $ov_id         = (int) ( $overrides[ $ov_key ] ?? 0 );
                        ?>
                            <div class="hs-studio-slot" style="background:#050811;border:1px solid #1e293b;border-radius:12px;overflow:hidden;">
                                <img class="hs-studio-preview" data-default-src="<?php echo esc_url( $auto_card ); ?>" src="<?php echo esc_url( $live_card['url'] ); ?>" alt="<?php echo esc_attr( (string) ( $tc_cfg['title_en'] ?? $tc_slug_clean ) ); ?>" style="width:100%;height:auto;aspect-ratio:1200/630;object-fit:cover;display:block;background:#020617;" loading="lazy" />
                                <div style="padding:12px;">
                                    <strong style="color:#fff;display:block;font-size:13px;"><?php echo esc_html( (string) ( $tc_cfg['title_en'] ?? $tc_slug_clean ) ); ?></strong>
                                    <span style="color:#94a3b8;font-size:11px;display:block;margin-bottom:6px;">/tools/category/<?php echo esc_html( $tc_slug_clean ); ?>/</span>
                                    <input type="hidden" class="hs-studio-input" name="hs_overrides[<?php echo esc_attr( $ov_key ); ?>]" value="<?php echo $ov_id; ?>" />
                                    <div style="display:flex;gap:6px;flex-wrap:wrap;">
                                        <button type="button" class="button button-small hs-studio-pick-btn">📁 Custom</button>
                                        <button type="button" class="button button-small hs-studio-reset-btn">↺ Auto</button>
                                        <a href="<?php echo esc_url( $live_card['url'] ); ?>" target="_blank" rel="noopener" class="button button-small">↗</a>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Section D: Course Faculties -->
                <?php if ( ! empty( $faculties ) ) : ?>
                <div style="background:#0b1120;border:1px solid #1e293b;border-radius:14px;padding:20px;margin-bottom:20px;">
                    <h2 style="color:#fff;margin:0 0 6px;font-size:17px;">4. Academy Course Faculties (<?php echo count( $faculties ); ?> Unique Faculty Cards)</h2>
                    <p style="color:#94a3b8;font-size:12.5px;margin:0 0 14px;">Displayed across <code>/courses/faculty/{slug}/</code>, Course Center cards, and social previews. Each course post also has its own individual Featured Image.</p>
                    <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(260px,1fr));gap:14px;">
                        <?php foreach ( $faculties as $fac_slug => $fac_cfg ) :
                            $fac_clean = sanitize_key( (string) $fac_slug );
                            $ov_key    = 'courses_' . $fac_clean;
                            $auto_card = rest_url( 'hackersshikkhok/v1/og/hub/courses/' . $fac_clean );
                            $live_card = SocialShareImageEngine::resolve_hub_og_image( 'courses', $fac_clean );
                            $ov_id     = (int) ( $overrides[ $ov_key ] ?? 0 );
                        ?>
                            <div class="hs-studio-slot" style="background:#050811;border:1px solid #1e293b;border-radius:12px;overflow:hidden;">
                                <img class="hs-studio-preview" data-default-src="<?php echo esc_url( $auto_card ); ?>" src="<?php echo esc_url( $live_card['url'] ); ?>" alt="<?php echo esc_attr( (string) ( $fac_cfg['title_en'] ?? $fac_clean ) ); ?>" style="width:100%;height:auto;aspect-ratio:1200/630;object-fit:cover;display:block;background:#020617;" loading="lazy" />
                                <div style="padding:12px;">
                                    <strong style="color:#fff;display:block;font-size:13px;"><?php echo esc_html( (string) ( $fac_cfg['title_en'] ?? $fac_clean ) ); ?></strong>
                                    <span style="color:#94a3b8;font-size:11px;display:block;margin-bottom:6px;">/courses/faculty/<?php echo esc_html( $fac_clean ); ?>/</span>
                                    <input type="hidden" class="hs-studio-input" name="hs_overrides[<?php echo esc_attr( $ov_key ); ?>]" value="<?php echo $ov_id; ?>" />
                                    <div style="display:flex;gap:6px;flex-wrap:wrap;">
                                        <button type="button" class="button button-small hs-studio-pick-btn">📁 Custom</button>
                                        <button type="button" class="button button-small hs-studio-reset-btn">↺ Auto</button>
                                        <a href="<?php echo esc_url( $live_card['url'] ); ?>" target="_blank" rel="noopener" class="button button-small">↗</a>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Section E: Post & Content Categories -->
                <?php if ( ! empty( $term_rows ) ) : ?>
                <div style="background:#0b1120;border:1px solid #1e293b;border-radius:14px;padding:20px;margin-bottom:20px;">
                    <h2 style="color:#fff;margin:0 0 6px;font-size:17px;">5. Post Categories, News Sections &amp; Device Brands (<?php echo count( $term_rows ); ?> Unique Cards)</h2>
                    <p style="color:#94a3b8;font-size:12.5px;margin:0 0 14px;">Every category generates its own distinct color palette &amp; illustration automatically. You can also upload a custom SEO image per category here or from <em>Posts → Categories</em>.</p>
                    <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(240px,1fr));gap:14px;">
                        <?php foreach ( $term_rows as $term ) :
                            $tid       = (int) $term->term_id;
                            $t_att     = (int) get_term_meta( $tid, SocialShareImageEngine::TERM_IMAGE_META, true );
                            $auto_card = rest_url( 'hackersshikkhok/v1/og/term/' . rawurlencode( $term->slug ) );
                            $live_card = SocialShareImageEngine::resolve_term_og_image( $term );
                        ?>
                            <div class="hs-studio-slot" style="background:#050811;border:1px solid #1e293b;border-radius:12px;overflow:hidden;">
                                <img class="hs-studio-preview" data-default-src="<?php echo esc_url( $auto_card ); ?>" src="<?php echo esc_url( $live_card['url'] ); ?>" alt="<?php echo esc_attr( $term->name ); ?>" style="width:100%;height:auto;aspect-ratio:1200/630;object-fit:cover;display:block;background:#020617;" loading="lazy" />
                                <div style="padding:12px;">
                                    <strong style="color:#fff;display:block;font-size:13px;"><?php echo esc_html( $term->name ); ?></strong>
                                    <span style="color:#94a3b8;font-size:11px;display:block;margin-bottom:6px;"><?php echo esc_html( $term->taxonomy . ' · ' . (int) $term->count . ' items' ); ?></span>
                                    <input type="hidden" class="hs-studio-input" name="hs_term_images[<?php echo $tid; ?>]" value="<?php echo $t_att; ?>" />
                                    <div style="display:flex;gap:6px;flex-wrap:wrap;">
                                        <button type="button" class="button button-small hs-studio-pick-btn">📁 Custom</button>
                                        <button type="button" class="button button-small hs-studio-reset-btn">↺ Auto</button>
                                        <a href="<?php echo esc_url( $live_card['url'] ); ?>" target="_blank" rel="noopener" class="button button-small">↗</a>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>

                <div style="text-align:right;margin-top:16px;">
                    <button type="submit" class="button button-primary button-hero" style="background:#ec4899;border-color:#ec4899;font-weight:800;">💾 Save All Image Overrides &amp; Settings</button>
                </div>
            </form>
        </div>

        <script>
        (function(){
            // 1. WP Media Uploader integration for all Studio Slots
            document.addEventListener('click', function(e) {
                var pickBtn = e.target.closest('.hs-studio-pick-btn');
                if (pickBtn) {
                    e.preventDefault();
                    var slot = pickBtn.closest('.hs-studio-slot');
                    if (!slot || typeof wp === 'undefined' || !wp.media) return;
                    var frame = wp.media({
                        title: 'Select Custom SEO Image (1200×630 Recommended)',
                        button: { text: 'Use This Image' },
                        library: { type: 'image' },
                        multiple: false
                    });
                    frame.on('select', function() {
                        var att = frame.state().get('selection').first().toJSON();
                        var input = slot.querySelector('.hs-studio-input');
                        var img   = slot.querySelector('.hs-studio-preview');
                        if (input && att.id) input.value = att.id;
                        if (img && att.url) img.src = att.url;
                    });
                    frame.open();
                    return;
                }

                var resetBtn = e.target.closest('.hs-studio-reset-btn');
                if (resetBtn) {
                    e.preventDefault();
                    var slot = resetBtn.closest('.hs-studio-slot');
                    if (!slot) return;
                    var input = slot.querySelector('.hs-studio-input');
                    var img   = slot.querySelector('.hs-studio-preview');
                    if (input) input.value = '0';
                    if (img && img.dataset.defaultSrc) img.src = img.dataset.defaultSrc;
                }
            });

            // 2. Live 1-Click Missing Featured Image Backfill Engine
            var ajaxUrl = <?php echo wp_json_encode( $ajax_url ); ?>;
            var nonce   = <?php echo wp_json_encode( $bot_nonce ); ?>;
            var btnMiss = document.getElementById('hs-studio-backfill-btn');
            var btnAll  = document.getElementById('hs-studio-upgrade-all-btn');
            var btnStop = document.getElementById('hs-studio-stop-btn');
            var wrap    = document.getElementById('hs-studio-progress-wrap');
            var lbl     = document.getElementById('hs-studio-progress-lbl');
            var pctEl   = document.getElementById('hs-studio-progress-pct');
            var bar     = document.getElementById('hs-studio-progress-bar');
            var statusEl = document.getElementById('hs-studio-backfill-status');
            var paused  = false;

            if (btnStop) {
                btnStop.addEventListener('click', function() {
                    paused = true;
                    btnStop.disabled = true;
                });
            }

            async function runBatchBackfill(scope) {
                paused = false;
                if (btnMiss) btnMiss.disabled = true;
                if (btnAll)  btnAll.disabled  = true;
                if (btnStop) { btnStop.style.display = 'inline-block'; btnStop.disabled = false; }
                if (wrap)    wrap.style.display = 'block';

                var offset = 0;
                var totalDone = 0;
                var totalGoal = 0;

                while (!paused) {
                    if (statusEl) {
                        statusEl.style.color = '#38bdf8';
                        statusEl.textContent = 'Generating unique Media Library Featured Images... (' + totalDone + ' completed)';
                    }
                    var fd = new FormData();
                    fd.append('action', 'hs_bulk_repair_thumbnails');
                    fd.append('nonce', nonce);
                    fd.append('scope', scope);
                    fd.append('limit', '8');
                    fd.append('offset', String(offset));
                    fd.append('cf_only', '0');

                    var res = await fetch(ajaxUrl, { method: 'POST', body: fd, credentials: 'same-origin' });
                    var json = await res.json();
                    if (!json || !json.success) {
                        if (statusEl) {
                            statusEl.style.color = '#f43f5e';
                            statusEl.textContent = 'Error: ' + (json && json.data && json.data.message ? json.data.message : 'Batch request failed.');
                        }
                        break;
                    }
                    var d = json.data || {};
                    totalDone += Number(d.upgraded || 0);
                    offset = Number(d.next_offset || 0);
                    var rem = Number(d.remaining || 0);
                    if (totalGoal === 0) totalGoal = totalDone + rem;
                    var pct = totalGoal > 0 ? Math.min(100, Math.round((totalDone / totalGoal) * 100)) : 100;

                    if (bar) bar.style.width = pct + '%';
                    if (pctEl) pctEl.textContent = pct + '%';
                    if (lbl) lbl.textContent = 'Processed ' + totalDone + ' items · Remaining: ' + rem;

                    if (d.audit) {
                        var sM = document.getElementById('hs-studio-stat-missing');
                        var sR = document.getElementById('hs-studio-stat-ready');
                        if (sM) sM.textContent = d.audit.missing_thumb;
                        if (sR) sR.textContent = d.audit.upgraded_v2;
                    }

                    if (rem <= 0 || Number(d.processed || 0) === 0) {
                        if (statusEl) {
                            statusEl.style.color = '#10b981';
                            statusEl.textContent = '✓ Completed! Assigned unique Media Library Featured Images to ' + totalDone + ' items.';
                        }
                        break;
                    }
                }

                if (paused && statusEl) {
                    statusEl.style.color = '#fbbf24';
                    statusEl.textContent = 'Paused after ' + totalDone + ' items.';
                }
                if (btnMiss) btnMiss.disabled = false;
                if (btnAll)  btnAll.disabled  = false;
                if (btnStop) btnStop.style.display = 'none';
            }

            if (btnMiss) btnMiss.addEventListener('click', function() { runBatchBackfill('missing_only'); });
            if (btnAll)  btnAll.addEventListener('click',  function() { runBatchBackfill('all_unupgraded'); });
        })();
        </script>
        <?php
    }
}
