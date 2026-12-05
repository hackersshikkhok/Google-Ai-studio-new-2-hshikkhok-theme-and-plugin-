<?php
/**
 * Native LiteSpeed Cache Suite Coordinator.
 *
 * @package HackersShikkhok\Core\LiteSpeed
 */

declare(strict_types=1);

namespace HackersShikkhok\Core\LiteSpeed;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Manager {

    public static function register(): void {
        CacheEngine::register();
        PurgeEngine::register();
        Optimizer::register();
        MediaOptimizer::register();
        DatabaseOptimizer::register();
        CrawlerEngine::register();
        SiteHealthHardening::register();

        AdminController::register();

        if ( is_admin() || wp_doing_cron() ) {
            add_action( 'init', array( self::class, 'sync_cron_schedules' ), 25 );
        }
    }

    public static function sync_cron_schedules(): void {
        if ( (bool) Options::get( 'db_auto_clean_transients', true ) ) {
            if ( ! wp_next_scheduled( DatabaseOptimizer::CRON_EXPIRED_TRANSIENTS ) ) {
                wp_schedule_event( time() + 120, 'daily', DatabaseOptimizer::CRON_EXPIRED_TRANSIENTS );
            }
        } else {
            wp_clear_scheduled_hook( DatabaseOptimizer::CRON_EXPIRED_TRANSIENTS );
        }

        if ( (bool) Options::get( 'crawler_enabled', false ) ) {
            $interval = (string) Options::get( 'crawler_interval', 'daily' );
            if ( ! in_array( $interval, array( 'hourly', 'twicedaily', 'daily' ), true ) ) {
                $interval = 'daily';
            }
            if ( ! wp_next_scheduled( CrawlerEngine::CRON_HOOK ) ) {
                wp_schedule_event( time() + 180, $interval, CrawlerEngine::CRON_HOOK );
            }
        } else {
            wp_clear_scheduled_hook( CrawlerEngine::CRON_HOOK );
        }
    }

    public static function clear_cron_schedules(): void {
        wp_clear_scheduled_hook( DatabaseOptimizer::CRON_EXPIRED_TRANSIENTS );
        wp_clear_scheduled_hook( CrawlerEngine::CRON_HOOK );
    }
}
