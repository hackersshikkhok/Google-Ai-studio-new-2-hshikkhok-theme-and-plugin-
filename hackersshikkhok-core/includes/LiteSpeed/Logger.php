<?php
/**
 * Rolling Diagnostic & Purge Activity Logger for Native LiteSpeed Cache.
 *
 * @package HackersShikkhok\Core\LiteSpeed
 */

declare(strict_types=1);

namespace HackersShikkhok\Core\LiteSpeed;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Logger {

    public const OPTION_KEY = 'hs_lscache_logs';
    public const MAX_ITEMS  = 100;

    public static function add( string $category, string $message ): void {
        if ( ! (bool) Options::get( 'debug_log_enabled', true ) ) {
            return;
        }
        $logs = get_option( self::OPTION_KEY, array() );
        if ( ! is_array( $logs ) ) {
            $logs = array();
        }
        array_unshift(
            $logs,
            array(
                'time'     => current_time( 'mysql' ),
                'category' => strtoupper( sanitize_key( $category ) ),
                'message'  => sanitize_text_field( $message ),
                'user'     => is_user_logged_in() ? wp_get_current_user()->user_login : 'system',
            )
        );
        if ( count( $logs ) > self::MAX_ITEMS ) {
            $logs = array_slice( $logs, 0, self::MAX_ITEMS );
        }
        update_option( self::OPTION_KEY, $logs, false );
    }

    /**
     * @return array<int,array<string,string>>
     */
    public static function get_all(): array {
        $logs = get_option( self::OPTION_KEY, array() );
        return is_array( $logs ) ? $logs : array();
    }

    public static function clear(): void {
        update_option( self::OPTION_KEY, array(), false );
    }
}
