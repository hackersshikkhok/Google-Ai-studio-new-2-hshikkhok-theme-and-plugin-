<?php
declare(strict_types=1);

namespace HackersShikkhok\Theme\Admin;

use HackersShikkhok\Theme\Modules\Community\NotificationEngine;
use HackersShikkhok\Theme\Modules\Monetization\PostPayCounterEngine;
use HackersShikkhok\Theme\Modules\Platform\UserEcosystem;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class PostPayCounterAdmin {
    private static bool $registered = false;

    public static function register(): void {
        if ( self::$registered ) {
            return;
        }
        self::$registered = true;

        add_action( 'admin_menu', array( __CLASS__, 'add_admin_menu' ), 20 );
        add_action( 'admin_init', array( __CLASS__, 'handle_settings_save' ) );
        add_action( 'admin_init', array( __CLASS__, 'handle_admin_actions' ) );
        add_action( 'wp_dashboard_setup', array( __CLASS__, 'register_dashboard_widget' ) );
    }

    public static function register_dashboard_widget(): void {
        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }
        wp_add_dashboard_widget(
            'hs_dashboard_balance_ppc_widget',
            '💰 Wallet Balance, PPC & Payout Queue',
            array( __CLASS__, 'render_dashboard_widget' )
        );
    }

    public static function render_dashboard_widget(): void {
        global $wpdb;
        $p = $wpdb->prefix . 'hs_';
        $ppc_table = $p . 'ppc_earnings';
        $approved_bdt = 0.0;
        $pending_bdt  = 0.0;
        $pending_cnt  = 0;

        if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $ppc_table ) ) === $ppc_table ) {
            $approved_bdt = (float) $wpdb->get_var( "SELECT SUM(amount) FROM {$ppc_table} WHERE status = 'approved'" );
            $pending_bdt  = (float) $wpdb->get_var( "SELECT SUM(amount) FROM {$ppc_table} WHERE status = 'pending'" );
            $pending_cnt  = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$ppc_table} WHERE status = 'pending'" );
        }

        $wdr_queue = get_option( 'hs_pending_withdrawals_queue', array() );
        $wdr_cnt   = 0;
        $wdr_sum   = 0.0;
        if ( is_array( $wdr_queue ) ) {
            foreach ( $wdr_queue as $w ) {
                if ( 'pending' === ( $w['status'] ?? 'pending' ) ) {
                    $wdr_cnt++;
                    $wdr_sum += (float) ( $w['amount'] ?? 0 );
                }
            }
        }
        ?>
        <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:8px;margin-bottom:12px;">
            <div style="padding:8px 10px;border-radius:8px;background:#f8fafc;border:1px solid #e2e8f0;">
                <div style="font-size:11px;color:#64748b;font-weight:600;">Approved PPC</div>
                <div style="font-size:15px;font-weight:800;color:#059669;">৳ <?php echo esc_html( number_format( $approved_bdt, 2 ) ); ?></div>
            </div>
            <div style="padding:8px 10px;border-radius:8px;background:#fffbeb;border:1px solid #fde68a;">
                <div style="font-size:11px;color:#92400e;font-weight:600;">Pending PPC (<?php echo (int) $pending_cnt; ?>)</div>
                <div style="font-size:15px;font-weight:800;color:#d97706;">৳ <?php echo esc_html( number_format( $pending_bdt, 2 ) ); ?></div>
            </div>
            <div style="padding:8px 10px;border-radius:8px;background:#fef2f2;border:1px solid #fecaca;">
                <div style="font-size:11px;color:#991b1b;font-weight:600;">Payouts (<?php echo (int) $wdr_cnt; ?>)</div>
                <div style="font-size:15px;font-weight:800;color:#dc2626;">৳ <?php echo esc_html( number_format( $wdr_sum, 2 ) ); ?></div>
            </div>
        </div>
        <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;">
            <a href="<?php echo esc_url( admin_url( 'admin.php?page=hs-ppc-calculator' ) ); ?>" class="button button-primary button-small">Manage Payouts &amp; PPC</a>
            <a href="<?php echo esc_url( admin_url( 'admin.php?page=hs-points-rewards' ) ); ?>" class="button button-small">🏆 Points &amp; Levels →</a>
        </div>
        <?php
    }

    public static function add_admin_menu(): void {
        add_submenu_page(
            'hs-theme-settings',
            'PostPay Counter & Payouts',
            '💰 PPC Earnings & Payouts',
            'manage_options',
            'hs-ppc-calculator',
            array( __CLASS__, 'render_admin_page' )
        );
    }

    public static function handle_settings_save(): void {
        if ( ! isset( $_POST['hs_ppc_settings_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( $_POST['hs_ppc_settings_nonce'] ), 'hs_ppc_save_settings' ) ) {
            return;
        }

        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }

        $settings = array(
            'enabled'          => sanitize_text_field( $_POST['enabled'] ?? 'yes' ),
            'currency'         => sanitize_text_field( $_POST['currency'] ?? 'BDT' ),
            'rate_publish'     => (float) ( $_POST['rate_publish'] ?? 50.00 ),
            'rate_view'        => (float) ( $_POST['rate_view'] ?? 0.10 ),
            'rate_visit'       => (float) ( $_POST['rate_visit'] ?? 0.05 ),
            'rate_comment'     => (float) ( $_POST['rate_comment'] ?? 2.00 ),
            'rate_share'       => (float) ( $_POST['rate_share'] ?? 5.00 ),
            'min_payout'       => (float) ( $_POST['min_payout'] ?? 500.00 ),
            'payout_methods'   => sanitize_text_field( $_POST['payout_methods'] ?? 'bKash, Nagad, Bank Transfer' ),
            'daily_author_cap' => (float) ( $_POST['daily_author_cap'] ?? 1000.00 ),
            'auto_payout_mode' => in_array( $_POST['auto_payout_mode'] ?? 'manual', array( 'manual', 'auto' ), true ) ? $_POST['auto_payout_mode'] : 'manual',
        );

        PostPayCounterEngine::update_settings( $settings );
        add_settings_error( 'hs_ppc_messages', 'settings_saved', 'PostPay Counter settings successfully updated!', 'updated' );
    }

    public static function handle_admin_actions(): void {
        if ( ! isset( $_POST['hs_ppc_action_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( $_POST['hs_ppc_action_nonce'] ), 'hs_ppc_admin_action' ) ) {
            return;
        }
        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }

        $action = sanitize_key( (string) ( $_POST['hs_action_type'] ?? '' ) );

        if ( 'approve_ppc' === $action && ! empty( $_POST['earning_id'] ) ) {
            $eid = (int) $_POST['earning_id'];
            $ok  = PostPayCounterEngine::approve_earning( $eid );
            if ( $ok && class_exists( NotificationEngine::class ) ) {
                global $wpdb;
                $row = $wpdb->get_row( $wpdb->prepare( "SELECT user_id, amount FROM {$wpdb->prefix}hs_ppc_earnings WHERE id = %d LIMIT 1", $eid ), ARRAY_A );
                if ( $row && (int) $row['user_id'] > 0 ) {
                    NotificationEngine::push( (int) $row['user_id'], array(
                        'type'    => 'wallet',
                        'icon'    => '💰',
                        'title'   => 'PPC Earning Credited',
                        'message' => 'BDT ' . number_format( (float) $row['amount'], 2 ) . ' was approved and added to your wallet.',
                        'url'     => home_url( '/balance/' ),
                    ) );
                }
            }
            add_settings_error( 'hs_ppc_messages', 'ppc_approved', $ok ? 'PPC earning approved & credited to user wallet ledger.' : 'Could not approve earning.', $ok ? 'updated' : 'error' );
        } elseif ( 'reject_ppc' === $action && ! empty( $_POST['earning_id'] ) ) {
            $ok = PostPayCounterEngine::reject_earning( (int) $_POST['earning_id'] );
            add_settings_error( 'hs_ppc_messages', 'ppc_rejected', $ok ? 'PPC earning entry rejected.' : 'Could not reject earning.', $ok ? 'updated' : 'error' );
        } elseif ( ( 'mark_wdr_paid' === $action || 'reject_wdr' === $action ) && ! empty( $_POST['ref_id'] ) ) {
            $ref_id = sanitize_text_field( (string) $_POST['ref_id'] );
            $queue  = get_option( 'hs_pending_withdrawals_queue', array() );
            if ( is_array( $queue ) ) {
                foreach ( $queue as $idx => $item ) {
                    if ( ( $item['ref_id'] ?? '' ) === $ref_id && 'pending' === ( $item['status'] ?? 'pending' ) ) {
                        $uid = (int) ( $item['user_id'] ?? 0 );
                        if ( 'mark_wdr_paid' === $action ) {
                            $queue[ $idx ]['status']     = 'paid';
                            $queue[ $idx ]['settled_at'] = current_time( 'mysql' );
                            if ( $uid > 0 && class_exists( NotificationEngine::class ) ) {
                                NotificationEngine::push( $uid, array(
                                    'type'    => 'wallet',
                                    'icon'    => '💸',
                                    'title'   => 'Withdrawal Paid (' . $ref_id . ')',
                                    'message' => 'Your payout of BDT ' . number_format( (float) ( $item['amount'] ?? 0 ), 2 ) . ' has been settled.',
                                    'url'     => home_url( '/balance/' ),
                                ) );
                            }
                            add_settings_error( 'hs_ppc_messages', 'wdr_paid', "Withdrawal {$ref_id} marked as Paid.", 'updated' );
                        } else {
                            $queue[ $idx ]['status']     = 'rejected';
                            $queue[ $idx ]['settled_at'] = current_time( 'mysql' );
                            UserEcosystem::record_ledger_transaction(
                                $uid,
                                'credit',
                                (float) $item['amount'],
                                0,
                                "Refund for rejected withdrawal {$ref_id}",
                                'REFUND-' . $ref_id
                            );
                            if ( $uid > 0 && class_exists( NotificationEngine::class ) ) {
                                NotificationEngine::push( $uid, array(
                                    'type'    => 'wallet',
                                    'icon'    => '↩️',
                                    'title'   => 'Withdrawal Refunded (' . $ref_id . ')',
                                    'message' => 'BDT ' . number_format( (float) ( $item['amount'] ?? 0 ), 2 ) . ' was returned to your wallet balance.',
                                    'url'     => home_url( '/balance/' ),
                                ) );
                            }
                            add_settings_error( 'hs_ppc_messages', 'wdr_rejected', "Withdrawal {$ref_id} rejected & refunded to user SQL ledger.", 'updated' );
                        }
                        break;
                    }
                }
                update_option( 'hs_pending_withdrawals_queue', $queue, false );
            }
        }
    }

    public static function render_admin_page(): void {
        global $wpdb;
        $settings = PostPayCounterEngine::get_settings();
        $p        = $wpdb->prefix . 'hs_';

        $total_earnings = (float) $wpdb->get_var( "SELECT SUM(amount) FROM {$p}ppc_earnings WHERE status = 'approved'" );
        $pending_total  = (float) $wpdb->get_var( "SELECT SUM(amount) FROM {$p}ppc_earnings WHERE status = 'pending'" );
        $total_views    = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$p}ppc_earnings WHERE earning_type = 'view'" );
        $total_shares   = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$p}ppc_earnings WHERE earning_type = 'share'" );

        $recent_earnings = $wpdb->get_results(
            "SELECT e.*, u.user_nicename FROM {$p}ppc_earnings e LEFT JOIN {$wpdb->users} u ON e.user_id = u.ID ORDER BY CASE WHEN e.status = 'pending' THEN 0 ELSE 1 END, e.id DESC LIMIT 40",
            ARRAY_A
        );

        $wdr_queue = get_option( 'hs_pending_withdrawals_queue', array() );
        if ( ! is_array( $wdr_queue ) ) {
            $wdr_queue = array();
        }
        ?>
        <div class="wrap" style="color: #f8fafc; font-family: Inter, sans-serif;">
            <h1 style="color: #20dcc5; font-size: 24px; font-weight: 800; margin-bottom: 20px;">
                💰 HackersShikkhok Wallet Balance, PPC &amp; Payout Ledger
            </h1>

            <?php settings_errors( 'hs_ppc_messages' ); ?>

            <!-- Stats Overview -->
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(210px, 1fr)); gap: 16px; margin-bottom: 24px;">
                <div style="background: #0b1120; border: 1px solid rgba(32,220,197,0.3); border-radius: 12px; padding: 18px;">
                    <div style="color: #94a3b8; font-size: 13px; font-weight: 600;">Approved PPC Liability</div>
                    <div style="color: #20dcc5; font-size: 26px; font-weight: 800; margin-top: 6px;">BDT <?php echo number_format( $total_earnings, 2 ); ?></div>
                </div>
                <div style="background: #0b1120; border: 1px solid rgba(251,191,36,0.3); border-radius: 12px; padding: 18px;">
                    <div style="color: #94a3b8; font-size: 13px; font-weight: 600;">Pending PPC Review</div>
                    <div style="color: #fbbf24; font-size: 26px; font-weight: 800; margin-top: 6px;">BDT <?php echo number_format( $pending_total, 2 ); ?></div>
                </div>
                <div style="background: #0b1120; border: 1px solid rgba(167,139,250,0.3); border-radius: 12px; padding: 18px;">
                    <div style="color: #94a3b8; font-size: 13px; font-weight: 600;">Monetized Views</div>
                    <div style="color: #a78bfa; font-size: 26px; font-weight: 800; margin-top: 6px;"><?php echo number_format( $total_views ); ?></div>
                </div>
                <div style="background: #0b1120; border: 1px solid rgba(56,189,248,0.3); border-radius: 12px; padding: 18px;">
                    <div style="color: #94a3b8; font-size: 13px; font-weight: 600;">Monetized Shares</div>
                    <div style="color: #38bdf8; font-size: 26px; font-weight: 800; margin-top: 6px;"><?php echo number_format( $total_shares ); ?></div>
                </div>
            </div>

            <!-- Grid -->
            <div style="display: grid; grid-template-columns: 1fr 2fr; gap: 24px; align-items: start;">
                <!-- Left column: Settings + Manual XP Adjustment -->
                <div style="display:flex; flex-direction:column; gap:20px;">
                    <div style="background: #0b1120; border: 1px solid #1e293b; border-radius: 12px; padding: 22px;">
                        <h2 style="color: #f8fafc; font-size: 17px; margin-top: 0; border-bottom: 1px solid #1e293b; padding-bottom: 10px;">⚙️ PPC Rate Settings</h2>
                        <form method="POST" action="">
                            <?php wp_nonce_field( 'hs_ppc_save_settings', 'hs_ppc_settings_nonce' ); ?>

                            <p>
                                <label style="display:block; font-weight:600; margin-bottom:4px;">Engine Status:</label>
                                <select name="enabled" style="width:100%; padding:8px; background:#020617; color:#f8fafc; border:1px solid #334155; border-radius:6px;">
                                    <option value="yes" <?php selected( $settings['enabled'], 'yes' ); ?>>Active (Earning Enabled)</option>
                                    <option value="no" <?php selected( $settings['enabled'], 'no' ); ?>>Paused / Disabled</option>
                                </select>
                            </p>

                            <p>
                                <label style="display:block; font-weight:600; margin-bottom:4px;">Payout Approval Mode:</label>
                                <select name="auto_payout_mode" style="width:100%; padding:8px; background:#020617; color:#f8fafc; border:1px solid #334155; border-radius:6px;">
                                    <option value="manual" <?php selected( $settings['auto_payout_mode'], 'manual' ); ?>>Manual Admin Approval (Recommended)</option>
                                    <option value="auto" <?php selected( $settings['auto_payout_mode'], 'auto' ); ?>>Auto-Credit Ledger Immediately</option>
                                </select>
                            </p>

                            <p>
                                <label style="display:block; font-weight:600; margin-bottom:4px;">Currency Symbol:</label>
                                <input type="text" name="currency" value="<?php echo esc_attr( $settings['currency'] ); ?>" style="width:100%; padding:8px; background:#020617; color:#f8fafc; border:1px solid #334155; border-radius:6px;" />
                            </p>

                            <p>
                                <label style="display:block; font-weight:600; margin-bottom:4px;">Publish Rate (Per Article):</label>
                                <input type="number" step="0.01" name="rate_publish" value="<?php echo esc_attr( (string) $settings['rate_publish'] ); ?>" style="width:100%; padding:8px; background:#020617; color:#f8fafc; border:1px solid #334155; border-radius:6px;" />
                            </p>

                            <p>
                                <label style="display:block; font-weight:600; margin-bottom:4px;">View Rate:</label>
                                <input type="number" step="0.01" name="rate_view" value="<?php echo esc_attr( (string) $settings['rate_view'] ); ?>" style="width:100%; padding:8px; background:#020617; color:#f8fafc; border:1px solid #334155; border-radius:6px;" />
                            </p>

                            <p>
                                <label style="display:block; font-weight:600; margin-bottom:4px;">Visit Rate:</label>
                                <input type="number" step="0.01" name="rate_visit" value="<?php echo esc_attr( (string) $settings['rate_visit'] ); ?>" style="width:100%; padding:8px; background:#020617; color:#f8fafc; border:1px solid #334155; border-radius:6px;" />
                            </p>

                            <p>
                                <label style="display:block; font-weight:600; margin-bottom:4px;">Comment Rate:</label>
                                <input type="number" step="0.01" name="rate_comment" value="<?php echo esc_attr( (string) $settings['rate_comment'] ); ?>" style="width:100%; padding:8px; background:#020617; color:#f8fafc; border:1px solid #334155; border-radius:6px;" />
                            </p>

                            <p>
                                <label style="display:block; font-weight:600; margin-bottom:4px;">Share Rate:</label>
                                <input type="number" step="0.01" name="rate_share" value="<?php echo esc_attr( (string) $settings['rate_share'] ); ?>" style="width:100%; padding:8px; background:#020617; color:#f8fafc; border:1px solid #334155; border-radius:6px;" />
                            </p>

                            <p>
                                <label style="display:block; font-weight:600; margin-bottom:4px;">Minimum Payout Threshold:</label>
                                <input type="number" step="0.01" name="min_payout" value="<?php echo esc_attr( (string) $settings['min_payout'] ); ?>" style="width:100%; padding:8px; background:#020617; color:#f8fafc; border:1px solid #334155; border-radius:6px;" />
                            </p>

                            <p>
                                <label style="display:block; font-weight:600; margin-bottom:4px;">Daily Author Cap:</label>
                                <input type="number" step="0.01" name="daily_author_cap" value="<?php echo esc_attr( (string) $settings['daily_author_cap'] ); ?>" style="width:100%; padding:8px; background:#020617; color:#f8fafc; border:1px solid #334155; border-radius:6px;" />
                            </p>

                            <p>
                                <button type="submit" class="button button-primary" style="background:#20dcc5; color:#080d17; font-weight:700; border:none; padding:10px 20px; border-radius:6px; cursor:pointer;">💾 Save PPC Settings</button>
                            </p>
                        </form>
                    </div>

                    <div style="background: #0b1120; border: 1px solid #1e293b; border-radius: 12px; padding: 22px;">
                        <h2 style="color: #a78bfa; font-size: 17px; margin-top: 0; border-bottom: 1px solid #1e293b; padding-bottom: 10px;">🏆 Scholar XP &amp; User Levels</h2>
                        <p style="color:#94a3b8;font-size:13px;line-height:1.5;margin:0 0 14px;">
                            Community XP points, Lv.1–Lv.5 user ranks, and manual XP adjustments now live in their own dedicated console.
                        </p>
                        <a href="<?php echo esc_url( admin_url( 'admin.php?page=hs-points-rewards' ) ); ?>" class="button" style="background:#8b7cff;color:#fff;border:none;padding:8px 16px;border-radius:6px;font-weight:700;text-decoration:none;display:inline-block;">
                            Open Points &amp; Levels →
                        </a>
                    </div>
                </div>

                <!-- Right column: Withdrawal Cashout Queue + PPC Earnings Approvals -->
                <div style="display:flex; flex-direction:column; gap:24px;">
                    <div style="background: #0b1120; border: 1px solid #1e293b; border-radius: 12px; padding: 22px;">
                        <h2 style="color: #f8fafc; font-size: 17px; margin-top: 0; border-bottom: 1px solid #1e293b; padding-bottom: 10px;">💸 Cashout Withdrawal Queue</h2>
                        <table class="wp-list-table widefat fixed striped" style="background: #020617; color: #f8fafc; border: 1px solid #1e293b;">
                            <thead>
                                <tr style="background: #0f172a; color: #20dcc5;">
                                    <th style="padding:10px;">Ref ID</th>
                                    <th style="padding:10px;">User</th>
                                    <th style="padding:10px;">Method / Number</th>
                                    <th style="padding:10px;">Amount</th>
                                    <th style="padding:10px;">Status</th>
                                    <th style="padding:10px;">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ( empty( $wdr_queue ) ) : ?>
                                    <tr><td colspan="6" style="padding:14px; text-align:center; color:#94a3b8;">No withdrawal requests in queue.</td></tr>
                                <?php else : ?>
                                    <?php foreach ( array_slice( $wdr_queue, 0, 25 ) as $w ) : ?>
                                        <tr style="border-bottom:1px solid #1e293b;">
                                            <td style="padding:10px; font-family:monospace; color:#38bdf8;"><?php echo esc_html( (string) ( $w['ref_id'] ?? '' ) ); ?></td>
                                            <td style="padding:10px;"><?php echo esc_html( (string) ( $w['user_login'] ?? 'User #' . (int) ( $w['user_id'] ?? 0 ) ) ); ?></td>
                                            <td style="padding:10px;"><?php echo esc_html( (string) ( $w['method'] ?? '' ) . ' (' . ( $w['acc_type'] ?? 'personal' ) . ') ' . ( $w['account_number'] ?? '' ) ); ?></td>
                                            <td style="padding:10px; font-weight:700; color:#20dcc5;">BDT <?php echo number_format( (float) ( $w['amount'] ?? 0 ), 2 ); ?></td>
                                            <td style="padding:10px;"><?php echo esc_html( strtoupper( (string) ( $w['status'] ?? 'pending' ) ) ); ?></td>
                                            <td style="padding:10px;">
                                                <?php if ( 'pending' === ( $w['status'] ?? 'pending' ) ) : ?>
                                                    <form method="POST" style="display:inline-flex; gap:6px;">
                                                        <?php wp_nonce_field( 'hs_ppc_admin_action', 'hs_ppc_action_nonce' ); ?>
                                                        <input type="hidden" name="ref_id" value="<?php echo esc_attr( (string) $w['ref_id'] ); ?>" />
                                                        <button type="submit" name="hs_action_type" value="mark_wdr_paid" style="background:#10b981; color:#020617; border:none; padding:4px 8px; border-radius:4px; font-weight:700; cursor:pointer;">Mark Paid</button>
                                                        <button type="submit" name="hs_action_type" value="reject_wdr" style="background:#ef4444; color:#fff; border:none; padding:4px 8px; border-radius:4px; font-weight:700; cursor:pointer;">Reject &amp; Refund</button>
                                                    </form>
                                                <?php else : ?>
                                                    <span style="color:#94a3b8; font-size:11px;"><?php echo esc_html( (string) ( $w['settled_at'] ?? 'Done' ) ); ?></span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>

                    <div style="background: #0b1120; border: 1px solid #1e293b; border-radius: 12px; padding: 22px;">
                        <h2 style="color: #f8fafc; font-size: 17px; margin-top: 0; border-bottom: 1px solid #1e293b; padding-bottom: 10px;">📊 Recent PPC Earnings Ledger</h2>
                        <table class="wp-list-table widefat fixed striped" style="background: #020617; color: #f8fafc; border: 1px solid #1e293b;">
                            <thead>
                                <tr style="background: #0f172a; color: #20dcc5;">
                                    <th style="padding:10px;">ID</th>
                                    <th style="padding:10px;">User</th>
                                    <th style="padding:10px;">Type</th>
                                    <th style="padding:10px;">Post</th>
                                    <th style="padding:10px;">Amount</th>
                                    <th style="padding:10px;">Status</th>
                                    <th style="padding:10px;">Review</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ( empty( $recent_earnings ) ) : ?>
                                    <tr><td colspan="7" style="padding: 15px; text-align: center; color: #94a3b8;">No earnings recorded yet.</td></tr>
                                <?php else : ?>
                                    <?php foreach ( $recent_earnings as $row ) : ?>
                                        <tr style="border-bottom: 1px solid #1e293b;">
                                            <td style="padding:10px;">#<?php echo (int) $row['id']; ?></td>
                                            <td style="padding:10px;"><?php echo esc_html( $row['user_nicename'] ?? 'User #' . $row['user_id'] ); ?></td>
                                            <td style="padding:10px;"><span style="background: rgba(32,220,197,0.1); color: #20dcc5; padding:2px 8px; border-radius:4px; font-size:11px; font-weight:600;"><?php echo esc_html( strtoupper( $row['earning_type'] ) ); ?></span></td>
                                            <td style="padding:10px;"><?php echo (int) $row['post_id'] > 0 ? '#' . (int) $row['post_id'] : '—'; ?></td>
                                            <td style="padding:10px; font-weight:700; color: #38bdf8;"><?php echo number_format( (float) $row['amount'], 2 ); ?></td>
                                            <td style="padding:10px;"><?php echo esc_html( $row['status'] ); ?></td>
                                            <td style="padding:10px;">
                                                <?php if ( 'pending' === $row['status'] ) : ?>
                                                    <form method="POST" style="display:inline-flex; gap:6px;">
                                                        <?php wp_nonce_field( 'hs_ppc_admin_action', 'hs_ppc_action_nonce' ); ?>
                                                        <input type="hidden" name="earning_id" value="<?php echo (int) $row['id']; ?>" />
                                                        <button type="submit" name="hs_action_type" value="approve_ppc" style="background:#20dcc5; color:#080d17; border:none; padding:4px 8px; border-radius:4px; font-weight:700; cursor:pointer;">Approve</button>
                                                        <button type="submit" name="hs_action_type" value="reject_ppc" style="background:#ef4444; color:#fff; border:none; padding:4px 8px; border-radius:4px; font-weight:700; cursor:pointer;">Reject</button>
                                                    </form>
                                                <?php else : ?>
                                                    <span style="color:#94a3b8; font-size:11px;"><?php echo esc_html( $row['created_at'] ); ?></span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        <?php
    }
}