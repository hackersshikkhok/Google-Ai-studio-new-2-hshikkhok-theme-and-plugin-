<?php
declare(strict_types=1);

namespace HackersShikkhok\Theme\Modules\Community;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

use WP_REST_Request;
use WP_REST_Response;
use HackersShikkhok\Theme\Modules\Platform\UserEcosystem;

/**
 * Gamification, Achievements & Daily Challenge Engine
 * Manages learning streaks, daily missions, and badge awards with authoritative XP tracking.
 * Brand: HackersShikkhok (https://hackersshikkhok.com)
 */
final class GamificationAndChallenges {

    public static function register(): void {
        add_action( 'rest_api_init', array( self::class, 'register_rest_routes' ) );
    }

    public static function register_rest_routes(): void {
        register_rest_route( 'hackersshikkhok/v1', '/gamification/daily-challenge', array(
            'methods'             => 'GET',
            'permission_callback' => '__return_true',
            'callback'            => array( self::class, 'get_today_challenge' ),
        ) );

        register_rest_route( 'hackersshikkhok/v1', '/gamification/daily-challenge/submit', array(
            'methods'             => 'POST',
            'permission_callback' => static fn() => is_user_logged_in(),
            'callback'            => array( self::class, 'submit_daily_challenge' ),
        ) );

        register_rest_route( 'hackersshikkhok/v1', '/gamification/achievements', array(
            'methods'             => 'GET',
            'permission_callback' => static fn() => is_user_logged_in(),
            'callback'            => array( self::class, 'get_user_achievements' ),
        ) );
    }

    private static function build_today_challenge(): array {
        $today_key = gmdate( 'Y-m-d' );
        $challenges_pool = array(
            array(
                'id'           => 'dc_' . $today_key . '_sqli_guard',
                'title'        => 'SQL Injection Defense Barrier',
                'category'     => 'Defensive Security',
                'difficulty'   => 'Medium',
                'xp_reward'    => 50,
                'description'  => 'Fix the vulnerable query below using parameterized prepared statements in PHP.',
                'code_snippet' => "\$user = \$_GET['user'];\n\$sql = \"SELECT * FROM users WHERE username = '\" . \$user . \"'\";",
                'format_hint'  => 'Use $wpdb->prepare(..., $user) with %s placeholder.',
            ),
            array(
                'id'           => 'dc_' . $today_key . '_ohms_law',
                'title'        => 'Electronics Current Limiting Challenge',
                'category'     => 'Engineering',
                'difficulty'   => 'Easy',
                'xp_reward'    => 30,
                'description'  => 'Calculate required series resistor (in Ohms) for an LED (Vf = 2.0V, If = 20mA) driven by a 5.0V microcontroller pin.',
                'code_snippet' => 'R = (Vsource - Vf) / If',
                'format_hint'  => 'Enter the resistance value in Ohms.',
            ),
        );

        $day_index = (int) gmdate( 'd' ) % count( $challenges_pool );
        return array(
            'date'      => $today_key,
            'challenge' => $challenges_pool[ $day_index ],
        );
    }

    public static function get_today_challenge( WP_REST_Request $request ): WP_REST_Response {
        return new WP_REST_Response( self::build_today_challenge(), 200 );
    }

    public static function submit_daily_challenge( WP_REST_Request $request ): WP_REST_Response {
        $user_id   = get_current_user_id();
        $today_cfg = self::build_today_challenge();
        $challenge = $today_cfg['challenge'];
        $canon_id  = (string) $challenge['id'];
        $xp_reward = (int) $challenge['xp_reward'];
        $answer    = trim( (string) $request->get_param( 'answer' ) );

        if ( '' === $answer ) {
            return new WP_REST_Response( array( 'success' => false, 'error' => 'Please enter your solution before submitting.' ), 400 );
        }

        // Strict server-side validation for today's active challenge
        $is_correct = false;
        if ( str_contains( $canon_id, '_ohms_law' ) ) {
            $numeric_clean = preg_replace( '/[^0-9.]/', '', $answer );
            if ( '' !== $numeric_clean && abs( (float) $numeric_clean - 150.0 ) <= 0.1 ) {
                $is_correct = true;
            }
        } elseif ( str_contains( $canon_id, '_sqli_guard' ) ) {
            $has_prepare     = (bool) preg_match( '/->\s*prepare\s*\(/i', $answer );
            $has_placeholder = (bool) preg_match( '/(%s|%d|%f|\?|\:[a-zA-Z_]+)/', $answer );
            $no_raw_concat   = ! str_contains( $answer, '$_GET[' ) && ! preg_match( '/\.\s*\$user/', $answer );
            $is_correct      = ( $has_prepare && $has_placeholder && $no_raw_concat );
        }

        if ( ! $is_correct ) {
            return new WP_REST_Response( array(
                'success' => false,
                'error'   => 'Incorrect answer. Hint: ' . (string) $challenge['format_hint'],
            ), 400 );
        }

        $completed_challenges = (array) get_user_meta( $user_id, '_hs_completed_daily_challenges', true );
        if ( in_array( $canon_id, $completed_challenges, true ) ) {
            return new WP_REST_Response( array( 'success' => false, 'error' => 'You have already completed today’s daily challenge!' ), 400 );
        }

        // Award XP and record in authoritative ledger
        $completed_challenges[] = $canon_id;
        update_user_meta( $user_id, '_hs_completed_daily_challenges', $completed_challenges );

        // Update streak
        $last_day = (string) get_user_meta( $user_id, '_hs_last_challenge_date', true );
        $today    = gmdate( 'Y-m-d' );
        $streak   = (int) get_user_meta( $user_id, '_hs_learning_streak', true );

        if ( $last_day === gmdate( 'Y-m-d', strtotime( '-1 day' ) ) ) {
            $streak++;
        } elseif ( $last_day !== $today ) {
            $streak = 1;
        }

        update_user_meta( $user_id, '_hs_last_challenge_date', $today );
        update_user_meta( $user_id, '_hs_learning_streak', $streak );

        UserEcosystem::record_ledger_transaction(
            $user_id,
            'reward',
            0.0,
            $xp_reward,
            'Completed Daily Challenge: ' . $canon_id,
            'CHALLENGE-' . $canon_id
        );

        return new WP_REST_Response( array(
            'success'      => true,
            'challenge_id' => $canon_id,
            'xp_awarded'   => $xp_reward,
            'streak'       => $streak,
            'message'      => "Challenge solved cleanly! +{$xp_reward} Scholar XP awarded.",
        ), 200 );
    }

    public static function get_user_achievements( WP_REST_Request $request ): WP_REST_Response {
        $user_id = get_current_user_id();
        $streak  = (int) get_user_meta( $user_id, '_hs_learning_streak', true );
        $xp      = (int) get_user_meta( $user_id, '_hs_learning_xp', true );

        $all_achievements = array(
            array(
                'id'       => 'ach_first_blood',
                'title'    => 'Zero-Trust Initiate',
                'desc'     => 'Completed first lesson in Cyber Academy',
                'unlocked' => $xp >= 15,
                'icon'     => '🛡️',
            ),
            array(
                'id'       => 'ach_streak_7',
                'title'    => '7-Day Cyber Persistence',
                'desc'     => 'Maintained a 7-day continuous learning streak',
                'unlocked' => $streak >= 7,
                'icon'     => '🔥',
            ),
            array(
                'id'       => 'ach_hardware_explorer',
                'title'    => 'Hardware Architect',
                'desc'     => 'Registered an IoT telemetry node or tested hardware schematic',
                'unlocked' => ! empty( get_user_meta( $user_id, '_hs_iot_devices', true ) ),
                'icon'     => '⚡',
            ),
            array(
                'id'       => 'ach_master_scholar',
                'title'    => 'Elite Cyber Scholar',
                'desc'     => 'Earned 500+ XP in cybersecurity challenges',
                'unlocked' => $xp >= 500,
                'icon'     => '👑',
            ),
        );

        return new WP_REST_Response( array(
            'streak'       => $streak,
            'total_xp'     => $xp,
            'achievements' => $all_achievements,
        ), 200 );
    }
}