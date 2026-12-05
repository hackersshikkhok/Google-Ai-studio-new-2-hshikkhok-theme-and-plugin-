<?php
declare(strict_types=1);

namespace HackersShikkhok\Theme\Modules\AI;

/**
 * Universal Factory Architecture (11 Factories), Trend Intelligence Gate,
 * Resource Scheduler, and Global Emergency Stop Kill Switch.
 */
final class UniversalFactoryAndEmergencyManager {
    public const FACTORIES = array(
        'content_factory', 'tool_factory', 'course_factory', 'quiz_factory',
        'thumbnail_factory', 'image_factory', 'video_factory', 'document_factory',
        'plugin_factory', 'theme_factory', 'app_factory'
    );

    public static function is_emergency_stopped(): bool {
        return (bool) get_option( 'hs_global_emergency_stop_all_automation', false )
            || (bool) get_option( 'hs_emergency_kill_switch', false );
    }

    public static function set_emergency_stop( bool $stopped, int $admin_user_id = 0, string $reason = '' ): void {
        update_option( 'hs_global_emergency_stop_all_automation', $stopped );
        update_option( 'hs_emergency_kill_switch', $stopped );

        $master = get_option( 'hs_theme_master_settings', array() );
        if ( is_array( $master ) ) {
            $master['emergency_kill_switch'] = $stopped ? 1 : 0;
            update_option( 'hs_theme_master_settings', $master );
        }

        if ( $stopped ) {
            wp_clear_scheduled_hook( 'hs_core_autopilot_cron_tick' );
            wp_clear_scheduled_hook( 'hs_daily_autopilot_batch_event' );
        } elseif ( class_exists( AutopilotScheduler::class ) ) {
            AutopilotScheduler::sync_cron_schedule( true );
        }

        if ( $admin_user_id > 0 ) {
            do_action( 'hs_core_admin_audit_log', $stopped ? 'emergency_stop_activated' : 'emergency_stop_cleared', $admin_user_id, array( 'reason' => sanitize_text_field( $reason ) ) );
        }
    }

    public static function trigger_emergency_stop( int $admin_user_id, string $reason = 'Admin manual kill switch' ): void {
        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }
        self::set_emergency_stop( true, $admin_user_id, $reason );
    }
}
