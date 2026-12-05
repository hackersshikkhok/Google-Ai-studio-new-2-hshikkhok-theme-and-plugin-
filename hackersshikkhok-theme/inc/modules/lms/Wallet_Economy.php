<?php
declare(strict_types=1);

namespace HackersShikkhok\Theme\Modules\LMS;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

use WP_REST_Request;
use WP_REST_Response;
use WP_Error;

/**
 * Class Wallet_Economy
 * 
 * MODULE 5: BDT WALLET, GAMIFIED ECONOMY & REAL PAYMENT WEBHOOKS
 * - Manages BDT Cash Balance and XP Points
 * - Reward Triggers: comments, likes, CTF solves
 * - Spend Triggers: AI power levels, terminal execution time, premium courses
 * - Real Payment Gateway Webhooks (bKash, Nagad, SSLCommerz) with HMAC signature validation
 * 
 * @package HackersShikkhok\Core\LMS
 */
final class Wallet_Economy {

    public const WEBHOOK_SECRET_KEY = 'hs_cyber_payment_hmac_secret_2026';

    public static function register(): void {
        add_action( 'rest_api_init', array( self::class, 'register_rest_endpoints' ) );
        add_action( 'comment_post', array( self::class, 'on_user_comment_posted' ), 10, 3 );
    }

    public static function register_rest_endpoints(): void {
        $namespaces = array( 'lms/v1', 'hackersshikkhok/v1' );

        foreach ( $namespaces as $ns ) {
            register_rest_route( $ns, '/wallet/me', array(
                'methods'             => 'GET',
                'permission_callback' => '__return_true',
                'callback'            => array( self::class, 'rest_get_wallet' ),
            ) );

            register_rest_route( $ns, '/wallet/spend', array(
                'methods'             => 'POST',
                'permission_callback' => array( self::class, 'check_user_auth' ),
                'callback'            => array( self::class, 'rest_spend_balance' ),
            ) );

            register_rest_route( $ns, '/payment/webhook', array(
                'methods'             => 'POST',
                'permission_callback' => '__return_true',
                'callback'            => array( self::class, 'rest_handle_payment_webhook' ),
            ) );
        }
    }

    public static function check_user_auth(): bool {
        return is_user_logged_in();
    }

    /**
     * Resolve the active wallet table with auto-healing and silent failover
     */
    private static function resolve_wallet_table(): string {
        global $wpdb;
        if ( ! $wpdb ) {
            return 'wp_user_wallet';
        }
        $suppress = $wpdb->suppress_errors( true );

        $candidates = array(
            $wpdb->prefix . 'hs_user_wallet',
            $wpdb->prefix . 'user_wallet',
            $wpdb->prefix . 'cyber_user_wallet',
        );

        foreach ( $candidates as $candidate ) {
            $found = $wpdb->get_var( $wpdb->prepare( "SHOW TABLES LIKE %s", $candidate ) );
            if ( $found === $candidate ) {
                $wpdb->suppress_errors( $suppress );
                return $candidate;
            }
        }

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        $charset_collate = $wpdb->get_charset_collate();
        $target_table = $wpdb->prefix . 'hs_user_wallet';
        $alias_table  = $wpdb->prefix . 'cyber_user_wallet';

        $sql = "CREATE TABLE {$target_table} (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            user_id BIGINT UNSIGNED NOT NULL,
            balance_bdt DECIMAL(12,2) NOT NULL DEFAULT 0.00,
            xp_points INT UNSIGNED NOT NULL DEFAULT 0,
            level INT UNSIGNED NOT NULL DEFAULT 1,
            rank_title VARCHAR(64) NOT NULL DEFAULT 'Cyber Cadet',
            power_level VARCHAR(32) NOT NULL DEFAULT 'low',
            pending_payout DECIMAL(12,2) NOT NULL DEFAULT 0.00,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY  (id),
            UNIQUE KEY uq_wallet_user (user_id)
        ) $charset_collate;
        CREATE TABLE {$alias_table} (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            user_id BIGINT UNSIGNED NOT NULL,
            balance_bdt DECIMAL(12,2) NOT NULL DEFAULT 0.00,
            xp_points INT UNSIGNED NOT NULL DEFAULT 0,
            level INT UNSIGNED NOT NULL DEFAULT 1,
            rank_title VARCHAR(64) NOT NULL DEFAULT 'Cyber Cadet',
            power_level VARCHAR(32) NOT NULL DEFAULT 'low',
            pending_payout DECIMAL(12,2) NOT NULL DEFAULT 0.00,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY  (id),
            UNIQUE KEY uq_cwallet_user (user_id)
        ) $charset_collate;";

        dbDelta( $sql );
        $wpdb->suppress_errors( $suppress );
        return $target_table;
    }

    /**
     * Compute deterministic level and rank title from Scholar XP
     */
    public static function resolve_rank_for_xp( int $xp ): array {
        if ( $xp >= 5000 ) {
            return array( 'level' => max( 5, (int) floor( $xp / 500 ) + 1 ), 'rank_title' => 'Cyber Overlord (Master)' );
        }
        if ( $xp >= 2500 ) {
            return array( 'level' => max( 4, (int) floor( $xp / 500 ) + 1 ), 'rank_title' => 'Red Team Specialist' );
        }
        if ( $xp >= 1000 ) {
            return array( 'level' => 3, 'rank_title' => 'Cyber Operative' );
        }
        if ( $xp >= 500 ) {
            return array( 'level' => 2, 'rank_title' => 'Junior Defender' );
        }
        return array( 'level' => 1, 'rank_title' => 'Cyber Cadet' );
    }

    /**
     * Get user wallet row synchronized with the authoritative SQL ledger
     */
    public static function get_wallet( int $user_id ): array {
        if ( $user_id <= 0 ) {
            return array(
                'id'             => 0,
                'user_id'        => 0,
                'balance_bdt'    => 0.00,
                'xp_points'      => 0,
                'level'          => 1,
                'rank_title'     => 'Guest Visitor',
                'power_level'    => 'low',
                'pending_payout' => 0.00,
            );
        }

        global $wpdb;
        $suppress     = $wpdb->suppress_errors( true );
        $wallet_table = self::resolve_wallet_table();

        $row = $wpdb->get_row(
            $wpdb->prepare( "SELECT * FROM {$wallet_table} WHERE user_id = %d LIMIT 1", $user_id ),
            ARRAY_A
        );

        // Read authoritative ledger totals when UserEcosystem is active
        $ledger_summary = class_exists( '\HackersShikkhok\Theme\Modules\Platform\UserEcosystem' )
            ? \HackersShikkhok\Theme\Modules\Platform\UserEcosystem::get_wallet_summary( $user_id )
            : null;

        $auth_bdt = $ledger_summary ? (float) $ledger_summary['balance_bdt'] : (float) ( $row['balance_bdt'] ?? 0.00 );
        $auth_xp  = $ledger_summary ? (int) $ledger_summary['points'] : (int) ( $row['xp_points'] ?? 0 );
        $tier     = self::resolve_rank_for_xp( $auth_xp );

        if ( ! $row ) {
            $initial_data = array(
                'user_id'        => $user_id,
                'balance_bdt'    => $auth_bdt,
                'xp_points'      => $auth_xp,
                'level'          => $tier['level'],
                'rank_title'     => $tier['rank_title'],
                'power_level'    => 'low',
                'pending_payout' => 0.00,
            );
            $wpdb->insert( $wallet_table, $initial_data );
            $row       = $initial_data;
            $row['id'] = (int) $wpdb->insert_id;
        } else {
            $row['balance_bdt'] = $auth_bdt;
            $row['xp_points']   = $auth_xp;
            $row['level']       = $tier['level'];
            $row['rank_title']  = $tier['rank_title'];
        }

        $wpdb->suppress_errors( $suppress );
        return $row;
    }

    /**
     * Award non-monetary Scholar XP points cleanly via the authoritative SQL ledger.
     */
    public static function award_xp( int $user_id, int $xp_points, string $reason = '' ): bool {
        if ( $user_id <= 0 || $xp_points <= 0 ) {
            return false;
        }
        return self::credit( $user_id, 0.00, $xp_points, $reason ?: 'Scholar XP Achievement' );
    }

    /**
     * Credit funds and/or XP into the authoritative ledger and sync summary cache
     */
    public static function credit( int $user_id, float $amount_bdt, int $xp_points, string $reason = '' ): bool {
        if ( $user_id <= 0 ) {
            return false;
        }

        if ( class_exists( '\HackersShikkhok\Theme\Modules\Platform\UserEcosystem' ) ) {
            $tx = \HackersShikkhok\Theme\Modules\Platform\UserEcosystem::record_ledger_transaction(
                $user_id,
                $amount_bdt > 0 ? 'credit' : 'reward',
                max( 0.0, $amount_bdt ),
                $xp_points,
                $reason ?: 'Platform Credit'
            );
            if ( empty( $tx['success'] ) ) {
                return false;
            }
        }

        global $wpdb;
        $suppress     = $wpdb->suppress_errors( true );
        $wallet_table = self::resolve_wallet_table();
        $summary      = self::get_wallet( $user_id );
        $tier         = self::resolve_rank_for_xp( (int) $summary['xp_points'] );

        $wpdb->query( $wpdb->prepare(
            "UPDATE {$wallet_table}
             SET balance_bdt = %f,
                 xp_points = %d,
                 level = %d,
                 rank_title = %s,
                 updated_at = NOW()
             WHERE user_id = %d",
            (float) $summary['balance_bdt'],
            (int) $summary['xp_points'],
            (int) $tier['level'],
            (string) $tier['rank_title'],
            $user_id
        ) );

        $wpdb->suppress_errors( $suppress );

        if ( $xp_points > 0 && class_exists( '\HackersShikkhok\Theme\Modules\Community\NotificationEngine' ) ) {
            $prev_notified_lv = (int) get_user_meta( $user_id, '_hs_last_notified_level', true );
            $new_lv           = (int) $tier['level'];
            if ( $new_lv > max( 1, $prev_notified_lv ) ) {
                update_user_meta( $user_id, '_hs_last_notified_level', $new_lv );
                \HackersShikkhok\Theme\Modules\Community\NotificationEngine::push( $user_id, array(
                    'type'    => 'level_up',
                    'icon'    => '🎖️',
                    'title'   => 'Level Up! Reached Lv.' . $new_lv,
                    'message' => 'You unlocked the "' . (string) $tier['rank_title'] . '" rank (' . number_format( (int) $summary['xp_points'] ) . ' XP)!',
                    'url'     => home_url( '/profile/?ptab=rewards' ),
                ) );
            }
        }

        return true;
    }

    /**
     * Debit monetary balance atomically through SQL ledger
     */
    public static function debit( int $user_id, float $amount_bdt, int $xp_points = 0, string $reason = '' ): bool {
        if ( $user_id <= 0 || $amount_bdt < 0 ) {
            return false;
        }

        if ( class_exists( '\HackersShikkhok\Theme\Modules\Platform\UserEcosystem' ) ) {
            $tx = \HackersShikkhok\Theme\Modules\Platform\UserEcosystem::record_ledger_transaction(
                $user_id,
                'debit',
                $amount_bdt,
                -$xp_points,
                $reason ?: 'Platform Debit'
            );
            if ( empty( $tx['success'] ) ) {
                return false;
            }
        }

        global $wpdb;
        $suppress     = $wpdb->suppress_errors( true );
        $wallet_table = self::resolve_wallet_table();
        $summary      = self::get_wallet( $user_id );
        $tier         = self::resolve_rank_for_xp( (int) $summary['xp_points'] );

        $wpdb->query( $wpdb->prepare(
            "UPDATE {$wallet_table}
             SET balance_bdt = %f,
                 xp_points = %d,
                 level = %d,
                 rank_title = %s,
                 updated_at = NOW()
             WHERE user_id = %d",
            (float) $summary['balance_bdt'],
            (int) $summary['xp_points'],
            (int) $tier['level'],
            (string) $tier['rank_title'],
            $user_id
        ) );

        $wpdb->suppress_errors( $suppress );
        return true;
    }

    /**
     * Recalculate rank based on XP
     */
    public static function recalculate_rank( int $user_id ): void {
        if ( $user_id <= 0 ) {
            return;
        }
        global $wpdb;
        $suppress     = $wpdb->suppress_errors( true );
        $wallet_table = self::resolve_wallet_table();
        $summary      = self::get_wallet( $user_id );
        $tier         = self::resolve_rank_for_xp( (int) $summary['xp_points'] );

        $wpdb->query( $wpdb->prepare(
            "UPDATE {$wallet_table} SET rank_title = %s, level = %d WHERE user_id = %d",
            $tier['rank_title'],
            $tier['level'],
            $user_id
        ) );
        $wpdb->suppress_errors( $suppress );
    }

    /**
     * Reward registered user with Scholar XP only on approved comments (anti-spam rate limit)
     */
    public static function on_user_comment_posted( int $comment_id, int|string $approved, array $commentdata ): void {
        if ( 1 !== (int) $approved && 'approve' !== $approved ) {
            return;
        }
        $user_id = (int) ( $commentdata['user_id'] ?? 0 );
        $post_id = (int) ( $commentdata['comment_post_ID'] ?? 0 );
        if ( $user_id <= 0 || $post_id <= 0 ) {
            return;
        }
        $rate_key = 'hs_comm_xp_' . $user_id . '_' . $post_id;
        if ( get_transient( $rate_key ) ) {
            return;
        }
        set_transient( $rate_key, 1, 5 * MINUTE_IN_SECONDS );
        self::award_xp( $user_id, 10, 'Community Discussion Contribution #' . $comment_id );
    }

    /**
     * REST endpoint to get current user's authoritative wallet status
     */
    public static function rest_get_wallet( WP_REST_Request $request ): WP_REST_Response {
        $user_id = get_current_user_id();
        $wallet  = self::get_wallet( $user_id );

        return new WP_REST_Response( array(
            'success'     => true,
            'logged_in'   => $user_id > 0,
            'user_id'     => $user_id,
            'balance_bdt' => floatval( $wallet['balance_bdt'] ),
            'xp_points'   => intval( $wallet['xp_points'] ),
            'level'       => intval( $wallet['level'] ),
            'rank_title'  => $wallet['rank_title'],
            'power_level' => $wallet['power_level'] ?? 'low',
        ), 200 );
    }

    /**
     * REST endpoint to spend wallet balance
     */
    public static function rest_spend_balance( WP_REST_Request $request ): WP_REST_Response {
        $user_id = get_current_user_id();
        if ( $user_id <= 0 ) {
            return new WP_REST_Response( array( 'success' => false, 'message' => 'Authentication required.' ), 401 );
        }

        $params     = $request->get_json_params() ?: $request->get_params();
        $purpose    = sanitize_text_field( $params['purpose'] ?? 'power_level_upgrade' );
        $amount_bdt = round( floatval( $params['amount_bdt'] ?? 0.0 ), 2 );

        if ( $amount_bdt <= 0 ) {
            return new WP_REST_Response( array( 'success' => false, 'message' => 'Invalid spend amount.' ), 400 );
        }

        $success = self::debit( $user_id, $amount_bdt, 0, $purpose );
        if ( ! $success ) {
            return new WP_REST_Response( array(
                'success' => false,
                'message' => 'Insufficient balance! Please earn or deposit BDT before proceeding.',
            ), 400 );
        }

        if ( false !== strpos( $purpose, 'power_level' ) ) {
            $target_power = sanitize_key( (string) ( $params['target_power'] ?? 'high' ) );
            update_user_meta( $user_id, 'hs_cyber_power_level', $target_power );
        }

        $updated = self::get_wallet( $user_id );
        return new WP_REST_Response( array(
            'success'         => true,
            'message'         => 'Transaction successfully completed!',
            'new_balance_bdt' => floatval( $updated['balance_bdt'] ),
            'xp_points'       => intval( $updated['xp_points'] ),
        ), 200 );
    }

    /**
     * Real Payment Gateway Webhook (bKash, Nagad, SSLCommerz) with strict HMAC SHA-256 verification
     */
    public static function rest_handle_payment_webhook( WP_REST_Request $request ): WP_REST_Response {
        global $wpdb;
        $headers   = $request->get_headers();
        $params    = $request->get_json_params() ?: $request->get_params();

        $gateway   = sanitize_key( (string) ( $params['gateway'] ?? 'bkash' ) );
        $trx_id    = sanitize_text_field( (string) ( $params['trx_id'] ?? ( $params['paymentID'] ?? '' ) ) );
        $amount    = round( floatval( $params['amount'] ?? 0.0 ), 2 );
        $user_id   = intval( $params['user_id'] ?? ( $params['customer_id'] ?? 0 ) );
        $signature = sanitize_text_field( (string) ( $headers['x_signature'][0] ?? ( $params['signature'] ?? '' ) ) );

        if ( empty( $trx_id ) || $amount <= 0 || $user_id <= 0 || ! get_userdata( $user_id ) ) {
            return new WP_REST_Response( array(
                'success' => false,
                'message' => 'Missing or invalid transaction parameters.',
            ), 400 );
        }

        $secret_key   = (string) get_option( 'hs_payment_webhook_secret', self::WEBHOOK_SECRET_KEY );
        $expected_sig = hash_hmac( 'sha256', $trx_id . '|' . number_format( $amount, 2, '.', '' ), $secret_key );

        if ( empty( $signature ) || ! hash_equals( $expected_sig, $signature ) ) {
            return new WP_REST_Response( array(
                'success' => false,
                'message' => 'Invalid HMAC Signature. Verification failed.',
            ), 403 );
        }

        $pay_table = $wpdb->prefix . 'payment_transactions';
        $existing  = $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$pay_table} WHERE trx_id = %s LIMIT 1", $trx_id ) );

        if ( $existing ) {
            return new WP_REST_Response( array(
                'success' => true,
                'message' => 'Transaction already processed.',
                'trx_id'  => $trx_id,
            ), 200 );
        }

        $wpdb->insert(
            $pay_table,
            array(
                'user_id'        => $user_id,
                'gateway'        => $gateway,
                'trx_id'         => $trx_id,
                'amount_bdt'     => $amount,
                'status'         => 'completed',
                'signature_hash' => $signature,
                'payload_json'   => wp_json_encode( $params ),
                'created_at'     => current_time( 'mysql' ),
            ),
            array( '%d', '%s', '%s', '%f', '%s', '%s', '%s', '%s' )
        );

        self::credit( $user_id, $amount, 0, "Payment Gateway Topup via {$gateway} (TRX: {$trx_id})" );

        return new WP_REST_Response( array(
            'success'    => true,
            'message'    => "Payment successfully credited via {$gateway}!",
            'trx_id'     => $trx_id,
            'amount_bdt' => $amount,
            'status'     => 'completed',
        ), 200 );
    }
}