<?php
/**
 * PointsRewardsAdmin - Dedicated Scholar XP Points & User Levels Management + Dashboard Widget
 *
 * Strictly separated from financial BDT Wallet Balance & PostPay Counter payouts so
 * community gamification (XP points & Lv.1–Lv.5 tiers) has its own admin workspace and widget.
 */

declare(strict_types=1);

namespace HackersShikkhok\Theme\Admin;

use HackersShikkhok\Theme\Modules\Community\NotificationEngine;
use HackersShikkhok\Theme\Modules\LMS\Wallet_Economy;
use HackersShikkhok\Theme\Modules\Platform\UserEcosystem;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class PointsRewardsAdmin {

    private static bool $registered = false;

    public static function register(): void {
        if ( self::$registered ) {
            return;
        }
        self::$registered = true;

        add_action( 'admin_menu', array( __CLASS__, 'add_admin_menu' ), 21 );
        add_action( 'admin_init', array( __CLASS__, 'handle_admin_actions' ) );
        add_action( 'wp_dashboard_setup', array( __CLASS__, 'register_dashboard_widget' ) );
    }

    public static function add_admin_menu(): void {
        add_submenu_page(
            'hs-theme-settings',
            'Community Points, XP & User Levels',
            '🏆 Points & Levels',
            'manage_options',
            'hs-points-rewards',
            array( __CLASS__, 'render_admin_page' )
        );
    }

    public static function register_dashboard_widget(): void {
        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }
        wp_add_dashboard_widget(
            'hs_dashboard_points_widget',
            '🏆 Community Points, XP & User Levels',
            array( __CLASS__, 'render_dashboard_widget' )
        );
    }

    public static function render_dashboard_widget(): void {
        $leaders = function_exists( 'hs_get_points_leaderboard' ) ? hs_get_points_leaderboard( 6 ) : array();
        if ( empty( $leaders ) ) {
            echo '<p style="margin:0;color:#64748b;">No community XP data recorded yet.</p>';
        } else {
            echo '<table class="widefat striped" style="margin-bottom:10px;">';
            echo '<thead><tr><th>#</th><th>User</th><th>Level</th><th style="text-align:right;">XP Points</th></tr></thead><tbody>';
            foreach ( $leaders as $row ) {
                $lv_badge = (string) ( $row['level_badge'] ?? 'Lv.1' );
                $lv_title = (string) ( $row['rank_title'] ?? 'Cyber Cadet' );
                echo '<tr>';
                echo '<td><strong>#' . (int) $row['rank'] . '</strong></td>';
                echo '<td>' . esc_html( (string) $row['name'] ) . '</td>';
                echo '<td><span style="display:inline-block;padding:2px 6px;border-radius:4px;background:#eef2ff;color:#4338ca;font-size:11px;font-weight:700;">' . esc_html( $lv_badge . ' · ' . $lv_title ) . '</span></td>';
                echo '<td style="text-align:right;font-weight:700;">' . esc_html( number_format( (int) $row['xp'] ) ) . ' PTS</td>';
                echo '</tr>';
            }
            echo '</tbody></table>';
        }
        echo '<div style="display:flex;justify-content:space-between;align-items:center;gap:8px;">';
        echo '<a href="' . esc_url( admin_url( 'admin.php?page=hs-points-rewards' ) ) . '" class="button button-primary button-small">Open Points &amp; Levels</a>';
        echo '<a href="' . esc_url( admin_url( 'admin.php?page=hs-ppc-calculator' ) ) . '" class="button button-small">BDT Wallet &amp; PPC →</a>';
        echo '</div>';
    }

    public static function handle_admin_actions(): void {
        if ( ! isset( $_POST['hs_points_action_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( (string) $_POST['hs_points_action_nonce'] ) ), 'hs_points_admin_action' ) ) {
            return;
        }
        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }

        $action = sanitize_key( (string) ( $_POST['hs_action_type'] ?? '' ) );
        if ( 'adjust_xp' === $action ) {
            $target_user = (int) ( $_POST['target_user_id'] ?? 0 );
            $xp_delta    = (int) ( $_POST['xp_delta'] ?? 0 );
            $note        = sanitize_text_field( wp_unslash( (string) ( $_POST['xp_note'] ?? 'Admin Scholar XP Adjustment' ) ) );

            if ( $target_user > 0 && 0 !== $xp_delta && get_userdata( $target_user ) ) {
                UserEcosystem::record_ledger_transaction( $target_user, 'adjustment', 0.0, $xp_delta, $note );
                if ( class_exists( Wallet_Economy::class ) ) {
                    Wallet_Economy::recalculate_rank( $target_user );
                }
                if ( $xp_delta > 0 && class_exists( NotificationEngine::class ) ) {
                    $summary = UserEcosystem::get_wallet_summary( $target_user );
                    $tier    = function_exists( 'hs_resolve_user_level' ) ? hs_resolve_user_level( (int) ( $summary['points'] ?? 0 ) ) : array();
                    NotificationEngine::push( $target_user, array(
                        'type'    => 'xp',
                        'icon'    => '🏆',
                        'title'   => '+' . $xp_delta . ' Scholar XP Awarded',
                        'message' => trim( $note . ( ! empty( $tier['level_badge'] ) ? ' · Current Rank: ' . $tier['level_badge'] . ' (' . $tier['rank_title'] . ')' : '' ) ),
                        'url'     => home_url( '/profile/?ptab=rewards' ),
                    ) );
                }
                add_settings_error( 'hs_points_messages', 'xp_adjusted', "Adjusted {$xp_delta} Scholar XP for User #{$target_user}.", 'updated' );
            } else {
                add_settings_error( 'hs_points_messages', 'xp_err', 'Valid User ID and non-zero XP delta are required.', 'error' );
            }
        }
    }

    public static function render_admin_page(): void {
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( esc_html__( 'Unauthorized access.', 'hackersshikkhok-theme' ) );
        }

        $leaders   = function_exists( 'hs_get_points_leaderboard' ) ? hs_get_points_leaderboard( 25 ) : array();
        $total_xp  = 0;
        $top_level = 'Lv.1 · Cyber Cadet';
        foreach ( $leaders as $idx => $row ) {
            $total_xp += (int) $row['xp'];
            if ( 0 === $idx ) {
                $top_level = (string) ( ( $row['level_badge'] ?? 'Lv.1' ) . ' · ' . ( $row['rank_title'] ?? 'Cyber Cadet' ) );
            }
        }

        $tiers = array(
            array( 'badge' => 'Lv.1', 'title' => 'Cyber Cadet',         'range' => '0 – 499 XP',     'color' => '#059669' ),
            array( 'badge' => 'Lv.2', 'title' => 'Junior Defender',     'range' => '500 – 999 XP',   'color' => '#0EA5E9' ),
            array( 'badge' => 'Lv.3', 'title' => 'Cyber Operative',     'range' => '1,000 – 2,499 XP','color' => '#6366F1' ),
            array( 'badge' => 'Lv.4', 'title' => 'Red Team Specialist', 'range' => '2,500 – 4,999 XP','color' => '#EC4899' ),
            array( 'badge' => 'Lv.5', 'title' => 'Cyber Overlord',      'range' => '5,000+ XP',      'color' => '#F59E0B' ),
        );
        ?>
        <div class="wrap" style="color:#f8fafc;font-family:Inter,sans-serif;max-width:1200px;">
            <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;margin-bottom:20px;">
                <div>
                    <h1 style="color:#a78bfa;font-size:24px;font-weight:800;margin:0 0 4px;">🏆 Community Points, XP &amp; User Levels</h1>
                    <p style="color:#94a3b8;font-size:13px;margin:0;">Manage non-monetary Scholar XP points &amp; Lv.1–Lv.5 contributor ranks (separated cleanly from BDT payouts).</p>
                </div>
                <a href="<?php echo esc_url( admin_url( 'admin.php?page=hs-ppc-calculator' ) ); ?>" class="button button-secondary">💰 Open BDT Balance &amp; PPC →</a>
            </div>

            <?php settings_errors( 'hs_points_messages' ); ?>

            <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:16px;margin-bottom:24px;">
                <div style="background:#0b1120;border:1px solid rgba(167,139,250,0.35);border-radius:12px;padding:18px;">
                    <div style="color:#94a3b8;font-size:13px;font-weight:600;">Active Ranked Scholars</div>
                    <div style="color:#a78bfa;font-size:26px;font-weight:800;margin-top:6px;"><?php echo (int) count( $leaders ); ?></div>
                </div>
                <div style="background:#0b1120;border:1px solid rgba(16,185,129,0.35);border-radius:12px;padding:18px;">
                    <div style="color:#94a3b8;font-size:13px;font-weight:600;">Top Leaderboard Cumulative XP</div>
                    <div style="color:#10b981;font-size:26px;font-weight:800;margin-top:6px;"><?php echo esc_html( number_format( $total_xp ) ); ?> PTS</div>
                </div>
                <div style="background:#0b1120;border:1px solid rgba(245,158,11,0.35);border-radius:12px;padding:18px;">
                    <div style="color:#94a3b8;font-size:13px;font-weight:600;">Highest Active Rank</div>
                    <div style="color:#fbbf24;font-size:20px;font-weight:800;margin-top:8px;"><?php echo esc_html( $top_level ); ?></div>
                </div>
            </div>

            <div style="display:grid;grid-template-columns:1fr 2fr;gap:24px;align-items:start;">
                <div style="display:flex;flex-direction:column;gap:20px;">
                    <div style="background:#0b1120;border:1px solid #1e293b;border-radius:12px;padding:22px;">
                        <h2 style="color:#a78bfa;font-size:17px;margin-top:0;border-bottom:1px solid #1e293b;padding-bottom:10px;">⚡ Adjust Scholar XP</h2>
                        <form method="POST" action="">
                            <?php wp_nonce_field( 'hs_points_admin_action', 'hs_points_action_nonce' ); ?>
                            <input type="hidden" name="hs_action_type" value="adjust_xp" />
                            <p>
                                <label style="display:block;font-weight:600;margin-bottom:4px;">Target User ID:</label>
                                <input type="number" name="target_user_id" min="1" required style="width:100%;padding:8px;background:#020617;color:#f8fafc;border:1px solid #334155;border-radius:6px;" />
                            </p>
                            <p>
                                <label style="display:block;font-weight:600;margin-bottom:4px;">XP Delta (+/-):</label>
                                <input type="number" name="xp_delta" required placeholder="e.g. 150 or -50" style="width:100%;padding:8px;background:#020617;color:#f8fafc;border:1px solid #334155;border-radius:6px;" />
                            </p>
                            <p>
                                <label style="display:block;font-weight:600;margin-bottom:4px;">Ledger Note:</label>
                                <input type="text" name="xp_note" value="Admin Scholar XP Adjustment" style="width:100%;padding:8px;background:#020617;color:#f8fafc;border:1px solid #334155;border-radius:6px;" />
                            </p>
                            <button type="submit" class="button" style="background:#8b7cff;color:#fff;border:none;padding:9px 18px;border-radius:6px;font-weight:700;cursor:pointer;">Apply XP Adjustment</button>
                        </form>
                    </div>

                    <div style="background:#0b1120;border:1px solid #1e293b;border-radius:12px;padding:22px;">
                        <h2 style="color:#f8fafc;font-size:17px;margin-top:0;border-bottom:1px solid #1e293b;padding-bottom:10px;">🎖️ User Level Tiers</h2>
                        <div style="display:flex;flex-direction:column;gap:8px;">
                            <?php foreach ( $tiers as $t ) : ?>
                                <div style="display:flex;justify-content:space-between;align-items:center;padding:8px 10px;border-radius:8px;background:#020617;border:1px solid #1e293b;">
                                    <span style="font-weight:800;color:<?php echo esc_attr( $t['color'] ); ?>;"><?php echo esc_html( $t['badge'] . ' · ' . $t['title'] ); ?></span>
                                    <span style="font-family:monospace;font-size:12px;color:#94a3b8;"><?php echo esc_html( $t['range'] ); ?></span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>

                <div style="background:#0b1120;border:1px solid #1e293b;border-radius:12px;padding:22px;">
                    <h2 style="color:#f8fafc;font-size:17px;margin-top:0;border-bottom:1px solid #1e293b;padding-bottom:10px;">🏆 Top Points &amp; Level Leaderboard</h2>
                    <table class="wp-list-table widefat fixed striped" style="background:#020617;color:#f8fafc;border:1px solid #1e293b;">
                        <thead>
                            <tr style="background:#0f172a;color:#a78bfa;">
                                <th style="padding:10px;width:55px;">Rank</th>
                                <th style="padding:10px;">User (ID)</th>
                                <th style="padding:10px;">Level &amp; Title</th>
                                <th style="padding:10px;width:75px;">Posts</th>
                                <th style="padding:10px;width:110px;">Total XP</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ( empty( $leaders ) ) : ?>
                                <tr><td colspan="5" style="padding:16px;text-align:center;color:#94a3b8;">No contributor XP points found yet.</td></tr>
                            <?php else : ?>
                                <?php foreach ( $leaders as $row ) :
                                    $lv_badge = (string) ( $row['level_badge'] ?? 'Lv.1' );
                                    $lv_title = (string) ( $row['rank_title'] ?? 'Cyber Cadet' );
                                    $lv_color = (string) ( $row['level_color'] ?? '#059669' );
                                ?>
                                    <tr style="border-bottom:1px solid #1e293b;">
                                        <td style="padding:10px;font-weight:800;">#<?php echo (int) $row['rank']; ?></td>
                                        <td style="padding:10px;">
                                            <strong><?php echo esc_html( (string) $row['name'] ); ?></strong>
                                            <small style="color:#94a3b8;font-family:monospace;"> (#<?php echo (int) $row['user_id']; ?>)</small>
                                        </td>
                                        <td style="padding:10px;">
                                            <span style="display:inline-block;padding:2px 8px;border-radius:6px;font-size:11px;font-weight:800;color:<?php echo esc_attr( $lv_color ); ?>;background:rgba(255,255,255,0.06);border:1px solid <?php echo esc_attr( $lv_color ); ?>;">
                                                <?php echo esc_html( $lv_badge . ' · ' . $lv_title ); ?>
                                            </span>
                                        </td>
                                        <td style="padding:10px;font-family:monospace;"><?php echo (int) $row['posts']; ?></td>
                                        <td style="padding:10px;font-weight:800;color:#20dcc5;font-family:monospace;"><?php echo esc_html( number_format( (int) $row['xp'] ) ); ?> PTS</td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <?php
    }
}
