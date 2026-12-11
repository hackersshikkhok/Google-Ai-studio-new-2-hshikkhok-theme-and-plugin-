<?php
/**
 * AutopilotScheduler - Unified Per-Bot Interval, Jitter, Global AdSense Cap & Topic Queue Manager
 *
 * Ensures natural, human-like publishing cadence for Google AdSense & SEO safety:
 * - Individual ON/OFF kill switch per bot + Global Emergency Kill Switch
 * - Configurable interval (minutes), daily cap per bot, and global daily cap
 * - Random ±15% natural timing jitter so posts never fire like robotic cron spikes
 * - Per-bot Topic Queue + 1-click AI Topic Cluster generator (deduplicated)
 * - Stores all heavy configs with autoload=false so public site speed stays ultra-fast
 */

declare(strict_types=1);

namespace HackersShikkhok\Theme\Modules\AI;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class AutopilotScheduler {

    public const MAX_RETRIES           = 2;
    private const OPTION_BOTS_CFG      = 'hs_autopilot_bots_config_v5';
    private const OPTION_BOT_SECRETS   = 'hs_autopilot_bots_secrets_v5';
    private const OPTION_GLOBAL_GUARD  = 'hs_autopilot_adsense_guard_v5';
    private const OPTION_TOPIC_QUEUES  = 'hs_autopilot_topic_queues_v5';
    private const OPTION_DAILY_COUNTS  = 'hs_autopilot_daily_counts_v5';
    private static string $last_topic_error = '';

    public static function should_retry( int $attempt ): bool {
        return $attempt < self::MAX_RETRIES;
    }

    public static function get_global_guard(): array {
        $defaults = array(
            'adsense_pre_approval_mode' => true,
            'global_daily_cap'          => 4,
            'jitter_minutes'            => 5,
            'enforce_thumbnail'         => true,
            'enforce_internal_links'    => true,
            'last_global_run_at'        => 0,
        );
        $saved = get_option( self::OPTION_GLOBAL_GUARD, array() );
        return is_array( $saved ) ? array_merge( $defaults, $saved ) : $defaults;
    }

    public static function update_global_guard( array $data ): void {
        $curr   = self::get_global_guard();
        $merged = array(
            'adsense_pre_approval_mode' => array_key_exists( 'adsense_pre_approval_mode', $data ) ? ! empty( $data['adsense_pre_approval_mode'] ) : ! empty( $curr['adsense_pre_approval_mode'] ),
            'global_daily_cap'          => max( 1, min( 50, (int) ( $data['global_daily_cap'] ?? $curr['global_daily_cap'] ) ) ),
            'jitter_minutes'            => max( 0, min( 60, (int) ( $data['jitter_minutes'] ?? $curr['jitter_minutes'] ) ) ),
            'enforce_thumbnail'         => array_key_exists( 'enforce_thumbnail', $data ) ? ! empty( $data['enforce_thumbnail'] ) : ! empty( $curr['enforce_thumbnail'] ),
            'enforce_internal_links'    => array_key_exists( 'enforce_internal_links', $data ) ? ! empty( $data['enforce_internal_links'] ) : ! empty( $curr['enforce_internal_links'] ),
            'last_global_run_at'        => (int) ( $data['last_global_run_at'] ?? $curr['last_global_run_at'] ),
        );
        update_option( self::OPTION_GLOBAL_GUARD, $merged, false );
    }

    public static function get_default_enabled_bot_ids(): array {
        return array(
            'bot_tutorials',
            'bot_cybersecurity',
            'bot_web_dev',
            'bot_ai_auto',
            'bot_linux_net',
            'bot_coding',
            'bot_software',
            'bot_career',
            'bot_device_review',
            'bot_device_price',
            'bot_tech_news',
            'bot_troubleshooting',
            'bot_code_library',
            'bot_projects',
            'bot_cyber_guides',
            'bot_qa_forum',
            'bot_cloud_devops',
            'bot_mobile_hardware',
            'bot_resources',
            'bot_video_briefing',
            'bot_cyber_lab',
        );
    }

    public static function get_all_bot_configs(): array {
        $profiles        = AutopilotRegistry::get_bot_profiles();
        $default_enabled = self::get_default_enabled_bot_ids();
        $saved           = get_option( self::OPTION_BOTS_CFG, array() );
        if ( ! is_array( $saved ) ) {
            $saved = array();
        }

        $guard           = self::get_global_guard();
        $pre_approval    = ! empty( $guard['adsense_pre_approval_mode'] );
        $merged          = array();
        foreach ( $profiles as $bot_id => $p ) {
            $cfg          = isset( $saved[ $bot_id ] ) && is_array( $saved[ $bot_id ] ) ? $saved[ $bot_id ] : array();
            $fallback_mod = $pre_approval ? 'pending' : (string) ( $p['default_mode'] ?? 'pending' );
            $raw_mode     = (string) ( $cfg['publish_mode'] ?? $fallback_mod );
            $merged[ $bot_id ] = array(
                'enabled'            => array_key_exists( 'enabled', $cfg ) ? (bool) $cfg['enabled'] : in_array( $bot_id, $default_enabled, true ),
                'interval_minutes'   => max( 15, (int) ( $cfg['interval_minutes'] ?? $p['default_interval'] ) ),
                'daily_cap'          => max( 1, min( 20, (int) ( $cfg['daily_cap'] ?? $p['default_cap'] ) ) ),
                'publish_mode'       => in_array( $raw_mode, array( 'draft', 'pending', 'schedule', 'auto_publish' ), true ) ? $raw_mode : 'pending',
                'language'           => in_array( (string) ( $cfg['language'] ?? $p['default_lang'] ), array( 'bn', 'en', 'bilingual' ), true ) ? (string) ( $cfg['language'] ?? $p['default_lang'] ) : 'bilingual',
                'min_score'          => max( 70, min( 99, (int) ( $cfg['min_score'] ?? $p['min_score'] ) ) ),
                'search_grounding'   => array_key_exists( 'search_grounding', $cfg ) ? (bool) $cfg['search_grounding'] : (bool) $p['search_grounding'],
                'key_mode'           => in_array( (string) ( $cfg['key_mode'] ?? 'shared_pool' ), array( 'shared_pool', 'pool_key', 'custom_key' ), true ) ? (string) ( $cfg['key_mode'] ?? 'shared_pool' ) : 'shared_pool',
                'pool_key_id'        => sanitize_text_field( (string) ( $cfg['pool_key_id'] ?? '' ) ),
                'dedicated_provider' => sanitize_key( (string) ( $cfg['dedicated_provider'] ?? 'auto' ) ) ?: 'auto',
                'preferred_model'    => sanitize_text_field( (string) ( $cfg['preferred_model'] ?? 'auto' ) ) ?: 'auto',
                'fallback_to_pool'   => ! array_key_exists( 'fallback_to_pool', $cfg ) || ! empty( $cfg['fallback_to_pool'] ),
                'last_run_at'        => (int) ( $cfg['last_run_at'] ?? 0 ),
                'next_jitter_sec'    => (int) ( $cfg['next_jitter_sec'] ?? 0 ),
                'last_status'        => (string) ( $cfg['last_status'] ?? 'idle' ),
                'total_generated'    => (int) ( $cfg['total_generated'] ?? 0 ),
            );
        }

        return $merged;
    }

    public static function get_bot_secret_key( string $bot_id ): string {
        $secrets = get_option( self::OPTION_BOT_SECRETS, array() );
        if ( ! is_array( $secrets ) ) {
            return '';
        }
        return trim( (string) ( $secrets[ $bot_id ] ?? '' ) );
    }

    public static function set_bot_secret_key( string $bot_id, string $api_key ): void {
        $secrets = get_option( self::OPTION_BOT_SECRETS, array() );
        if ( ! is_array( $secrets ) ) {
            $secrets = array();
        }
        $clean = trim( sanitize_text_field( $api_key ) );
        if ( '' === $clean ) {
            unset( $secrets[ $bot_id ] );
        } else {
            $secrets[ $bot_id ] = $clean;
        }
        update_option( self::OPTION_BOT_SECRETS, $secrets, false );
    }

    public static function get_all_bot_secret_masks(): array {
        $secrets = get_option( self::OPTION_BOT_SECRETS, array() );
        $masks   = array();
        if ( is_array( $secrets ) ) {
            foreach ( $secrets as $bid => $raw ) {
                $raw = trim( (string) $raw );
                if ( '' !== $raw ) {
                    $masks[ $bid ] = '****' . substr( $raw, -4 );
                }
            }
        }
        return $masks;
    }

    public static function build_bot_ai_options( string $bot_id, array $base_opts = array() ): array {
        $all = self::get_all_bot_configs();
        $cfg = $all[ $bot_id ] ?? array();
        $mode = (string) ( $cfg['key_mode'] ?? 'shared_pool' );
        $pref_model = trim( (string) ( $cfg['preferred_model'] ?? 'auto' ) );
        $ded_prov   = sanitize_key( (string) ( $cfg['dedicated_provider'] ?? 'auto' ) );
        $fallback   = ! array_key_exists( 'fallback_to_pool', $cfg ) || ! empty( $cfg['fallback_to_pool'] );

        if ( '' !== $pref_model && 'auto' !== $pref_model ) {
            $base_opts['preferred_model'] = $pref_model;
        }
        $base_opts['fallback_to_pool'] = $fallback;

        $secret = self::get_bot_secret_key( $bot_id );
        if ( ( 'custom_key' === $mode || '' !== $secret ) && '' !== $secret && 'shared_pool' !== $mode ) {
            $base_opts['dedicated_key']      = $secret;
            $base_opts['dedicated_provider'] = $ded_prov ?: 'auto';
            $base_opts['dedicated_label']    = 'Bot Key (' . $bot_id . ')';
        } elseif ( 'pool_key' === $mode && ! empty( $cfg['pool_key_id'] ) ) {
            $base_opts['pool_key_id'] = (string) $cfg['pool_key_id'];
        }

        return $base_opts;
    }

    public static function save_bot_config( string $bot_id, array $input ): void {
        $all = self::get_all_bot_configs();
        if ( ! isset( $all[ $bot_id ] ) ) {
            return;
        }
        $curr = $all[ $bot_id ];

        if ( ! empty( $input['clear_dedicated_key'] ) ) {
            self::set_bot_secret_key( $bot_id, '' );
            $input['key_mode'] = 'shared_pool';
        } elseif ( isset( $input['dedicated_api_key'] ) ) {
            $raw_key = trim( (string) $input['dedicated_api_key'] );
            if ( '' !== $raw_key && ! str_starts_with( $raw_key, '****' ) ) {
                self::set_bot_secret_key( $bot_id, $raw_key );
                $input['key_mode'] = 'custom_key';
            }
        }

        $key_mode = (string) ( $input['key_mode'] ?? $curr['key_mode'] );
        if ( ! in_array( $key_mode, array( 'shared_pool', 'pool_key', 'custom_key' ), true ) ) {
            $key_mode = 'shared_pool';
        }

        $all[ $bot_id ] = array_merge( $curr, array(
            'enabled'            => ! empty( $input['enabled'] ),
            'interval_minutes'   => max( 15, min( 10080, (int) ( $input['interval_minutes'] ?? $curr['interval_minutes'] ) ) ),
            'daily_cap'          => max( 1, min( 20, (int) ( $input['daily_cap'] ?? $curr['daily_cap'] ) ) ),
            'publish_mode'       => in_array( (string) ( $input['publish_mode'] ?? $curr['publish_mode'] ), array( 'draft', 'pending', 'schedule', 'auto_publish' ), true ) ? (string) $input['publish_mode'] : $curr['publish_mode'],
            'language'           => in_array( (string) ( $input['language'] ?? $curr['language'] ), array( 'bn', 'en', 'bilingual' ), true ) ? (string) $input['language'] : $curr['language'],
            'min_score'          => max( 70, min( 99, (int) ( $input['min_score'] ?? $curr['min_score'] ) ) ),
            'search_grounding'   => ! empty( $input['search_grounding'] ),
            'key_mode'           => $key_mode,
            'pool_key_id'        => isset( $input['pool_key_id'] ) ? sanitize_text_field( (string) $input['pool_key_id'] ) : $curr['pool_key_id'],
            'dedicated_provider' => isset( $input['dedicated_provider'] ) ? ( sanitize_key( (string) $input['dedicated_provider'] ) ?: 'auto' ) : $curr['dedicated_provider'],
            'preferred_model'    => isset( $input['preferred_model'] ) ? ( sanitize_text_field( (string) $input['preferred_model'] ) ?: 'auto' ) : $curr['preferred_model'],
            'fallback_to_pool'   => array_key_exists( 'fallback_to_pool', $input ) ? ! empty( $input['fallback_to_pool'] ) : $curr['fallback_to_pool'],
        ) );
        update_option( self::OPTION_BOTS_CFG, $all, false );
    }

    public static function save_all_bot_configs( array $bulk_inputs ): void {
        $all = self::get_all_bot_configs();
        foreach ( $bulk_inputs as $bot_id => $input ) {
            $bot_id = sanitize_key( (string) $bot_id );
            if ( ! isset( $all[ $bot_id ] ) || ! is_array( $input ) ) {
                continue;
            }
            $curr = $all[ $bot_id ];

            if ( ! empty( $input['clear_dedicated_key'] ) ) {
                self::set_bot_secret_key( $bot_id, '' );
                $input['key_mode'] = 'shared_pool';
            } elseif ( isset( $input['dedicated_api_key'] ) ) {
                $raw_key = trim( (string) $input['dedicated_api_key'] );
                if ( '' !== $raw_key && ! str_starts_with( $raw_key, '****' ) ) {
                    self::set_bot_secret_key( $bot_id, $raw_key );
                    $input['key_mode'] = 'custom_key';
                }
            }

            $key_mode = (string) ( $input['key_mode'] ?? $curr['key_mode'] );
            if ( ! in_array( $key_mode, array( 'shared_pool', 'pool_key', 'custom_key' ), true ) ) {
                $key_mode = 'shared_pool';
            }

            $all[ $bot_id ] = array_merge( $curr, array(
                'enabled'            => ! empty( $input['enabled'] ),
                'interval_minutes'   => max( 15, min( 10080, (int) ( $input['interval_minutes'] ?? $curr['interval_minutes'] ) ) ),
                'daily_cap'          => max( 1, min( 20, (int) ( $input['daily_cap'] ?? $curr['daily_cap'] ) ) ),
                'publish_mode'       => in_array( (string) ( $input['publish_mode'] ?? $curr['publish_mode'] ), array( 'draft', 'pending', 'schedule', 'auto_publish' ), true ) ? (string) $input['publish_mode'] : $curr['publish_mode'],
                'language'           => in_array( (string) ( $input['language'] ?? $curr['language'] ), array( 'bn', 'en', 'bilingual' ), true ) ? (string) $input['language'] : $curr['language'],
                'min_score'          => max( 70, min( 99, (int) ( $input['min_score'] ?? $curr['min_score'] ) ) ),
                'search_grounding'   => ! empty( $input['search_grounding'] ),
                'key_mode'           => $key_mode,
                'pool_key_id'        => isset( $input['pool_key_id'] ) ? sanitize_text_field( (string) $input['pool_key_id'] ) : $curr['pool_key_id'],
                'dedicated_provider' => isset( $input['dedicated_provider'] ) ? ( sanitize_key( (string) $input['dedicated_provider'] ) ?: 'auto' ) : $curr['dedicated_provider'],
                'preferred_model'    => isset( $input['preferred_model'] ) ? ( sanitize_text_field( (string) $input['preferred_model'] ) ?: 'auto' ) : $curr['preferred_model'],
                'fallback_to_pool'   => array_key_exists( 'fallback_to_pool', $input ) ? ! empty( $input['fallback_to_pool'] ) : $curr['fallback_to_pool'],
            ) );
            if ( isset( $input['topic_queue'] ) ) {
                $lines = preg_split( '/\r\n|\r|\n/', wp_unslash( (string) $input['topic_queue'] ) ) ?: array();
                self::save_topic_queue( $bot_id, $lines );
            }
        }
        update_option( self::OPTION_BOTS_CFG, $all, false );
    }

    public static function sync_cron_schedule( bool $trigger_catchup = false ): void {
        $active = (bool) get_option( 'hs_enable_ai_autopilot', true )
            && ! UniversalFactoryAndEmergencyManager::is_emergency_stopped();

        if ( ! $active ) {
            wp_clear_scheduled_hook( 'hs_core_autopilot_cron_tick' );
            wp_clear_scheduled_hook( 'hs_daily_autopilot_batch_event' );
            return;
        }

        if ( ! wp_next_scheduled( 'hs_core_autopilot_cron_tick' ) ) {
            wp_schedule_event( time() + 60, 'hs_every_15_mins', 'hs_core_autopilot_cron_tick' );
        }
        if ( $trigger_catchup ) {
            wp_schedule_single_event( time() + 10, 'hs_core_autopilot_cron_tick' );
        }
    }

    public static function mark_bot_executed( string $bot_id, string $status, bool $counted_as_post = false ): void {
        $all   = self::get_all_bot_configs();
        $guard = self::get_global_guard();
        if ( isset( $all[ $bot_id ] ) ) {
            $jitter_max = max( 0, (int) $guard['jitter_minutes'] ) * 60;
            $all[ $bot_id ]['last_run_at']     = time();
            $all[ $bot_id ]['next_jitter_sec'] = $jitter_max > 0 ? wp_rand( 0, $jitter_max ) : 0;
            $all[ $bot_id ]['last_status']     = $status;
            if ( $counted_as_post ) {
                $all[ $bot_id ]['total_generated']++;
                self::increment_daily_counter( $bot_id );
                self::update_global_guard( array( 'last_global_run_at' => time() ) );
            }
            update_option( self::OPTION_BOTS_CFG, $all, false );
        }
    }

    public static function get_daily_counts(): array {
        $today = gmdate( 'Y-m-d' );
        $data  = get_option( self::OPTION_DAILY_COUNTS, array() );
        if ( ! is_array( $data ) || ( $data['date'] ?? '' ) !== $today ) {
            return array( 'date' => $today, 'total' => 0, 'bots' => array() );
        }
        return array(
            'date'  => $today,
            'total' => (int) ( $data['total'] ?? 0 ),
            'bots'  => is_array( $data['bots'] ?? null ) ? $data['bots'] : array(),
        );
    }

    private static function increment_daily_counter( string $bot_id ): void {
        $counts = self::get_daily_counts();
        $counts['total']++;
        $counts['bots'][ $bot_id ] = (int) ( $counts['bots'][ $bot_id ] ?? 0 ) + 1;
        update_option( self::OPTION_DAILY_COUNTS, $counts, false );
    }

    /**
     * Pick the next due bot honoring Global Kill Switch, Global Daily Cap, Bot Interval + Jitter, and Bot Daily Cap.
     */
    public static function pick_next_due_bot(): ?string {
        if ( UniversalFactoryAndEmergencyManager::is_emergency_stopped() ) {
            return null;
        }
        if ( ! (bool) get_option( 'hs_enable_ai_autopilot', true ) ) {
            return null;
        }

        $guard  = self::get_global_guard();
        $daily  = self::get_daily_counts();
        if ( $daily['total'] >= (int) $guard['global_daily_cap'] ) {
            return null;
        }

        // Minimum 5-minute spacing between consecutive global runs so 15-min WP-Cron ticks never deadlock
        $last_global = (int) ( $guard['last_global_run_at'] ?? 0 );
        if ( $last_global > 0 && ( time() - $last_global ) < 300 ) {
            return null;
        }

        $configs = self::get_all_bot_configs();
        $now     = time();
        $due     = array();

        foreach ( $configs as $bot_id => $cfg ) {
            if ( empty( $cfg['enabled'] ) ) {
                continue;
            }
            $bot_today = (int) ( $daily['bots'][ $bot_id ] ?? 0 );
            if ( $bot_today >= (int) $cfg['daily_cap'] ) {
                continue;
            }
            $wait_seconds = ( (int) $cfg['interval_minutes'] * 60 ) + (int) ( $cfg['next_jitter_sec'] ?? 0 );
            $elapsed      = $now - (int) $cfg['last_run_at'];
            if ( 0 === (int) $cfg['last_run_at'] || $elapsed >= $wait_seconds ) {
                // Prioritize least-recently-run bots
                $due[ $bot_id ] = (int) $cfg['last_run_at'];
            }
        }

        if ( empty( $due ) ) {
            return null;
        }

        asort( $due );
        return (string) array_key_first( $due );
    }

    /**
     * Get Topic Queue for a bot (auto-seeded from AutopilotRegistry on first access).
     */
    public static function get_topic_queue( string $bot_id ): array {
        $queues   = get_option( self::OPTION_TOPIC_QUEUES, array() );
        $profiles = AutopilotRegistry::get_bot_profiles();

        if ( ! is_array( $queues ) ) {
            $queues = array();
        }
        if ( ! isset( $queues[ $bot_id ] ) && isset( $profiles[ $bot_id ]['seed_topics'] ) ) {
            return array_values( (array) $profiles[ $bot_id ]['seed_topics'] );
        }
        return array_values( array_filter( array_map( 'trim', (array) ( $queues[ $bot_id ] ?? array() ) ) ) );
    }

    public static function save_topic_queue( string $bot_id, array $topics ): void {
        $queues = get_option( self::OPTION_TOPIC_QUEUES, array() );
        if ( ! is_array( $queues ) ) {
            $queues = array();
        }
        $clean = array();
        foreach ( $topics as $t ) {
            $t = trim( sanitize_text_field( (string) $t ) );
            if ( '' !== $t && ! in_array( $t, $clean, true ) ) {
                $clean[] = $t;
            }
        }
        $queues[ $bot_id ] = $clean;
        update_option( self::OPTION_TOPIC_QUEUES, $queues, false );
    }

    public static function push_topic_to_front( string $bot_id, string $topic ): void {
        $topic = trim( sanitize_text_field( $topic ) );
        if ( '' === $topic ) {
            return;
        }
        $queue = self::get_topic_queue( $bot_id );
        if ( ! in_array( $topic, $queue, true ) ) {
            array_unshift( $queue, $topic );
            self::save_topic_queue( $bot_id, $queue );
        }
    }

    public static function get_last_topic_error(): string {
        return self::$last_topic_error;
    }

    public static function pop_next_fresh_topic( string $bot_id ): string {
        global $wpdb;
        self::$last_topic_error = '';
        $queue = self::get_topic_queue( $bot_id );

        while ( ! empty( $queue ) ) {
            $candidate = array_shift( $queue );
            $exists    = $wpdb->get_var( $wpdb->prepare(
                "SELECT ID FROM {$wpdb->posts} WHERE post_title = %s AND post_status IN ('publish','draft','pending','future') LIMIT 1",
                $candidate
            ) );
            if ( ! $exists ) {
                self::save_topic_queue( $bot_id, $queue );
                return $candidate;
            }
        }

        self::save_topic_queue( $bot_id, array() );

        // Queue empty or all existing: replenish 10 fresh topics automatically via Fast-Lite AI
        $generated = self::generate_ai_topics_for_bot( $bot_id, 10 );
        if ( ! empty( $generated ) ) {
            $first = array_shift( $generated );
            self::save_topic_queue( $bot_id, $generated );
            return $first;
        }

        return '';
    }

    /**
     * Generate non-overlapping SEO/AdSense-safe subtopics for a bot using active Fast-Lite / Dedicated AI key.
     */
    public static function generate_ai_topics_for_bot( string $bot_id, int $count = 12 ): array {
        self::$last_topic_error = '';
        $profiles = AutopilotRegistry::get_bot_profiles();
        if ( ! isset( $profiles[ $bot_id ] ) ) {
            return array();
        }
        $profile = $profiles[ $bot_id ];
        $configs = self::get_all_bot_configs();
        $lang    = $configs[ $bot_id ]['language'] ?? $profile['default_lang'];

        global $wpdb;
        $recent_titles = $wpdb->get_col(
            $wpdb->prepare(
                "SELECT post_title FROM {$wpdb->posts} WHERE post_type = %s AND post_status IN ('publish','draft','pending','future') ORDER BY ID DESC LIMIT 40",
                $profile['target_cpt']
            )
        );
        $avoid_list = ! empty( $recent_titles ) ? implode( "\n- ", array_slice( $recent_titles, 0, 25 ) ) : 'None yet';

        $lang_instruction = match ( $lang ) {
            'bn'    => 'Write the article titles in natural, professional Bengali (with standard English tech keywords like Linux, WordPress, Cloud, API where natural).',
            'en'    => 'Write the article titles in crisp, high-CTR SEO English.',
            default => 'Write clear technical English titles suitable for bilingual Bengali + English readers.',
        };

        $prompt = sprintf(
            "You are the Editorial Planner for HackersShikkhok.com.\n" .
            "Generate %d unique, high-value, Google AdSense-safe article topics strictly for the category '%s' (%s).\n" .
            "%s\n" .
            "Strict Rules:\n" .
            "1. ZERO illegal hacking, cracking, piracy, carding, or malware-creation topics.\n" .
            "2. Do NOT duplicate or paraphrase any of these existing titles:\n- %s\n" .
            "3. Output ONLY a plain list of %d titles, one per line, no numbering, no quotes, no markdown bullets.",
            $count,
            $profile['name'],
            $profile['outputType'],
            $lang_instruction,
            $avoid_list,
            $count
        );

        $opts = self::build_bot_ai_options( $bot_id, array(
            'task'                 => 'fast_worker',
            'temperature'          => 0.85,
            'max_tokens'           => 1024,
            'allow_local_fallback' => false,
        ) );

        $res = ApiRotationManager::execute_with_failover( $prompt, $opts );

        if ( empty( $res['success'] ) || empty( $res['content'] ) ) {
            $trail = (array) ( $res['audit_trail'] ?? array() );
            $last  = ! empty( $trail ) ? end( $trail ) : '';
            self::$last_topic_error = trim( (string) ( $res['error'] ?? 'AI API failed' ) . ( $last ? ' | Last: ' . $last : '' ) );
            return array();
        }

        $lines = preg_split( '/\r\n|\r|\n/', (string) $res['content'] ) ?: array();
        $new_topics = array();
        foreach ( $lines as $line ) {
            $clean = trim( (string) preg_replace( '/^\s*[-*•\d.)]+\s*/', '', trim( $line ) ), " \"'" );
            if ( mb_strlen( $clean, 'UTF-8' ) >= 14 && ! in_array( $clean, $recent_titles, true ) ) {
                $new_topics[] = $clean;
            }
        }

        return array_slice( array_values( array_unique( $new_topics ) ), 0, $count );
    }
}
