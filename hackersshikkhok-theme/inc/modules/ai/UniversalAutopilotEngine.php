<?php
/**
 * UniversalAutopilotEngine - 4-Pass Humanized Editorial & AdSense Pipeline
 *
 * Orchestrates:
 * 1. Topic Queue & Semantic Duplicate Guard (DB + Gemini Embedding 2)
 * 2. Optional Real-Time Google Search Grounding (Gemini 2.5 Flash — 1.5K RPD)
 * 3. Multi-Structure Deep Editorial Synthesis (4 distinct human article structures)
 * 4. Anti-AI-Slop Scrubbing + Inline SVG Diagrams + Terminal Captures + Tables + FAQ
 * 5. Contextual Internal Linking (Posts + Tools + Courses)
 * 6. 100-Point AdSense UTF-8 Quality Gate + 1200x630 WebP Thumbnail Factory
 * 7. Category & CPT Metadata Population (including Device Review & Device Price meta)
 */

declare(strict_types=1);

namespace HackersShikkhok\Theme\Modules\AI;

use HackersShikkhok\Theme\Modules\Platform\CategoryArchitecture;
use HackersShikkhok\Theme\Modules\SEO\InternalLinker;
use WP_Term;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class UniversalAutopilotEngine {

    private const OPTION_DEFAULT_SEED  = 'hs_autopilot_defaults_seeded_v730';
    private const OPTION_V740_SEED     = 'hs_autopilot_v740_16bots_seeded';
    private const OPTION_V750_MIGRATED = 'hs_autopilot_v750_migrated';
    private const OPTION_V760_MIGRATED = 'hs_autopilot_v760_migrated';
    private const OPTION_V800_MIGRATED = 'hs_autopilot_v800_migrated';
    private const OPTION_LAST_DIAG     = 'hs_autopilot_last_diag_v5';

    public static function register(): void {
        add_filter( 'cron_schedules', array( self::class, 'register_custom_cron_schedules' ) );
        add_action( 'init', array( self::class, 'ensure_default_autopilot_state' ), 15 );
        add_action( 'rest_api_init', array( self::class, 'register_rest_endpoints' ) );
        add_action( 'hs_core_autopilot_cron_tick', array( self::class, 'process_next_job' ) );
        add_action( 'hs_trigger_autopilot_cycle', array( self::class, 'execute_bot_cycle' ), 10, 2 );
        add_action( 'wp_ajax_hs_run_bot_now', array( self::class, 'ajax_run_bot_now' ) );
        add_action( 'wp_ajax_hs_run_due_now', array( self::class, 'ajax_run_due_now' ) );
        add_action( 'wp_ajax_hs_generate_bot_topics', array( self::class, 'ajax_generate_bot_topics' ) );
        add_action( 'wp_ajax_hs_save_bot_settings', array( self::class, 'ajax_save_bot_settings' ) );
        add_action( 'wp_ajax_hs_save_all_bots', array( self::class, 'ajax_save_all_bots' ) );
        add_action( 'wp_ajax_hs_save_global_guard', array( self::class, 'ajax_save_global_guard' ) );
        add_action( 'wp_ajax_hs_toggle_emergency_kill', array( self::class, 'ajax_toggle_emergency_kill' ) );
        add_action( 'wp_ajax_hs_review_queue_action', array( self::class, 'ajax_review_queue_action' ) );
    }

    public static function register_custom_cron_schedules( array $schedules ): array {
        if ( ! isset( $schedules['hs_every_15_mins'] ) ) {
            $schedules['hs_every_15_mins'] = array(
                'interval' => 900,
                'display'  => 'Every 15 Minutes (HackersShikkhok Autopilot Tick)',
            );
        }
        return $schedules;
    }

    /**
     * One-time out-of-the-box default bootstrap + v7.4.0 16-pipeline upgrade activator.
     */
    public static function ensure_default_autopilot_state(): void {
        if ( ! get_option( self::OPTION_DEFAULT_SEED ) ) {
            update_option( 'hs_enable_ai_autopilot', true );
            update_option( 'hs_autopilot_enabled', true );
            update_option( 'hs_emergency_kill_switch', false );
            update_option( 'hs_global_emergency_stop_all_automation', false );
            update_option( 'hs_autopilot_publishing_mode', 'pending' );
            update_option( 'hs_autopilot_min_quality_score', 82 );

            $master = get_option( 'hs_theme_master_settings', array() );
            if ( ! is_array( $master ) ) {
                $master = array();
            }
            $master['enable_ai_autopilot']       = 1;
            $master['emergency_kill_switch']     = 0;
            $master['autopilot_publishing_mode'] = 'pending';
            $master['autopilot_min_quality']     = 82;
            update_option( 'hs_theme_master_settings', $master );

            AutopilotScheduler::update_global_guard( array(
                'adsense_pre_approval_mode' => true,
                'global_daily_cap'          => 4,
                'jitter_minutes'            => 5,
                'enforce_thumbnail'         => true,
                'enforce_internal_links'    => true,
            ) );

            $bots    = AutopilotScheduler::get_all_bot_configs();
            $enabled = AutopilotScheduler::get_default_enabled_bot_ids();
            $seed    = array();
            foreach ( $bots as $bid => $cfg ) {
                $seed[ $bid ] = array(
                    'enabled'          => in_array( $bid, $enabled, true ) ? 1 : ( ! empty( $cfg['enabled'] ) ? 1 : 0 ),
                    'interval_minutes' => (int) $cfg['interval_minutes'],
                    'daily_cap'        => (int) $cfg['daily_cap'],
                    'publish_mode'     => 'pending',
                    'language'         => (string) $cfg['language'],
                    'min_score'        => min( 84, (int) $cfg['min_score'] ),
                    'search_grounding' => ! empty( $cfg['search_grounding'] ) ? 1 : 0,
                );
            }
            AutopilotScheduler::save_all_bot_configs( $seed );
            update_option( self::OPTION_DEFAULT_SEED, gmdate( 'c' ), false );
            update_option( self::OPTION_V740_SEED, gmdate( 'c' ), false );
            AutopilotScheduler::sync_cron_schedule( true );
            return;
        }

        if ( ! get_option( self::OPTION_V740_SEED ) ) {
            $saved_raw = get_option( 'hs_autopilot_bots_config_v5', array() );
            $saved_raw = is_array( $saved_raw ) ? $saved_raw : array();
            $all_bots  = AutopilotScheduler::get_all_bot_configs();
            $new_ids   = array( 'bot_code_library', 'bot_projects', 'bot_cyber_guides', 'bot_qa_forum' );
            $add_cfg   = array();
            foreach ( $new_ids as $nid ) {
                if ( ! isset( $saved_raw[ $nid ] ) && isset( $all_bots[ $nid ] ) ) {
                    $c = $all_bots[ $nid ];
                    $add_cfg[ $nid ] = array(
                        'enabled'          => 1,
                        'interval_minutes' => (int) $c['interval_minutes'],
                        'daily_cap'        => (int) $c['daily_cap'],
                        'publish_mode'     => 'pending',
                        'language'         => (string) $c['language'],
                        'min_score'        => (int) $c['min_score'],
                        'search_grounding' => ! empty( $c['search_grounding'] ) ? 1 : 0,
                    );
                }
            }
            if ( ! empty( $add_cfg ) ) {
                AutopilotScheduler::save_all_bot_configs( $add_cfg );
            }
            update_option( self::OPTION_V740_SEED, gmdate( 'c' ), false );
        }

        if ( ! get_option( self::OPTION_V750_MIGRATED ) ) {
            if ( class_exists( ApiRotationManager::class ) ) {
                ApiRotationManager::clear_all_cooldowns();
                ApiRotationManager::import_wp_connector_keys();
            }
            update_option( self::OPTION_V750_MIGRATED, gmdate( 'c' ), false );
        }

        if ( ! get_option( self::OPTION_V760_MIGRATED ) ) {
            if ( class_exists( ApiRotationManager::class ) ) {
                ApiRotationManager::clear_all_cooldowns();
                ApiRotationManager::import_wp_connector_keys();
                $rcfg = ApiRotationManager::get_rotation_config();
                if ( empty( $rcfg['billing_models_enabled'] ) ) {
                    $saved_bots = get_option( 'hs_autopilot_bots_config_v5', array() );
                    if ( is_array( $saved_bots ) && ! empty( $saved_bots ) ) {
                        foreach ( $saved_bots as $bid => $bcfg ) {
                            if ( is_array( $bcfg ) && ! empty( $bcfg['search_grounding'] ) ) {
                                $saved_bots[ $bid ]['search_grounding'] = false;
                            }
                        }
                        update_option( 'hs_autopilot_bots_config_v5', $saved_bots, false );
                    }
                }
            }
            update_option( self::OPTION_V760_MIGRATED, gmdate( 'c' ), false );
        }

        if ( ! get_option( self::OPTION_V800_MIGRATED ) ) {
            $saved_bots = get_option( 'hs_autopilot_bots_config_v5', array() );
            $saved_bots = is_array( $saved_bots ) ? $saved_bots : array();
            $all_bots   = AutopilotScheduler::get_all_bot_configs();
            $enable_v8  = array(
                'bot_linux_net',
                'bot_coding',
                'bot_software',
                'bot_career',
                'bot_device_review',
                'bot_device_price',
                'bot_cloud_devops',
                'bot_mobile_hardware',
                'bot_resources',
                'bot_video_briefing',
                'bot_cyber_lab',
            );
            $grounded_bots = array( 'bot_device_review', 'bot_device_price', 'bot_tech_news', 'bot_cloud_devops' );
            $patch_cfg     = array();
            foreach ( $enable_v8 as $bid ) {
                if ( isset( $all_bots[ $bid ] ) ) {
                    $curr              = is_array( $saved_bots[ $bid ] ?? null ) ? $saved_bots[ $bid ] : $all_bots[ $bid ];
                    $curr['enabled']   = 1;
                    $patch_cfg[ $bid ] = $curr;
                }
            }
            foreach ( $grounded_bots as $gid ) {
                if ( isset( $all_bots[ $gid ] ) ) {
                    $curr                      = $patch_cfg[ $gid ] ?? ( is_array( $saved_bots[ $gid ] ?? null ) ? $saved_bots[ $gid ] : $all_bots[ $gid ] );
                    $curr['search_grounding']  = 1;
                    $patch_cfg[ $gid ]         = $curr;
                }
            }
            if ( ! empty( $patch_cfg ) ) {
                AutopilotScheduler::save_all_bot_configs( $patch_cfg );
            }
            update_option( self::OPTION_V800_MIGRATED, gmdate( 'c' ), false );
            AutopilotScheduler::sync_cron_schedule( true );
        }

        if ( is_admin() || wp_doing_cron() ) {
            AutopilotScheduler::sync_cron_schedule( false );
        }
    }

    public static function get_last_diag(): array {
        $d = get_option( self::OPTION_LAST_DIAG, array() );
        return is_array( $d ) ? $d : array();
    }

    private static function record_last_diag( string $bot_id, bool $success, string $status, string $message ): void {
        update_option( self::OPTION_LAST_DIAG, array(
            'time'    => gmdate( 'Y-m-d H:i:s' ),
            'bot_id'  => $bot_id,
            'success' => $success,
            'status'  => $status,
            'message' => substr( sanitize_text_field( $message ), 0, 260 ),
        ), false );
    }

    /**
     * Backward-compatible alias for legacy cron/manual callers.
     */
    public static function execute_cycle( string $center_slug = 'tutorials', string $topic = '' ): array {
        $map = array(
            'cyber'           => 'bot_cybersecurity',
            'cyber-guides'    => 'bot_cyber_guides',
            'web-dev'         => 'bot_web_dev',
            'ai-engineering'  => 'bot_ai_auto',
            'linux-networking'=> 'bot_linux_net',
            'code'            => 'bot_coding',
            'code-library'    => 'bot_code_library',
            'projects'        => 'bot_projects',
            'tutorials'       => 'bot_tutorials',
            'software-apps'   => 'bot_software',
            'tech-career'     => 'bot_career',
            'device-reviews'  => 'bot_device_review',
            'device-prices'   => 'bot_device_price',
            'tech-news'       => 'bot_tech_news',
            'troubleshooting' => 'bot_troubleshooting',
            'qa-forum'        => 'bot_qa_forum',
            'cloud-devops'    => 'bot_cloud_devops',
            'mobile-hardware' => 'bot_mobile_hardware',
            'resources'       => 'bot_resources',
            'videos'          => 'bot_video_briefing',
            'cyber-labs'      => 'bot_cyber_lab',
        );
        $bot_id = $map[ $center_slug ] ?? 'bot_tutorials';
        return self::execute_bot_cycle( $bot_id, $topic, true );
    }

    /**
     * Cron entry point: checks AutopilotScheduler and executes 1 due bot safely.
     */
    public static function process_next_job(): array {
        $due_bot = AutopilotScheduler::pick_next_due_bot();
        if ( null === $due_bot ) {
            $reason = 'No pipeline due right now (interval/daily cap active or autopilot paused).';
            self::record_last_diag( 'scheduler', false, 'idle', $reason );
            return array( 'success' => false, 'status' => 'idle', 'reason' => $reason );
        }
        return self::execute_bot_cycle( $due_bot, '', false );
    }

    /**
     * Execute full 4-pass generation cycle for a specific modular bot.
     */
    public static function execute_bot_cycle( string $bot_id = 'bot_tutorials', string $manual_topic = '', bool $ignore_kill_check = false ): array {
        global $wpdb;
        @set_time_limit( 120 );

        if ( UniversalFactoryAndEmergencyManager::is_emergency_stopped() ) {
            $reason = 'Emergency Kill Switch is ACTIVE (Automation Paused). Click "RESUME AUTOMATION" above to re-enable.';
            self::record_last_diag( $bot_id, false, 'aborted', $reason );
            return array(
                'success' => false,
                'status'  => 'aborted',
                'reason'  => $reason,
            );
        }

        if ( ! $ignore_kill_check && ! (bool) get_option( 'hs_enable_ai_autopilot', true ) ) {
            $reason = 'Global AI Autopilot switch is currently OFF.';
            self::record_last_diag( $bot_id, false, 'disabled', $reason );
            return array(
                'success' => false,
                'status'  => 'disabled',
                'reason'  => $reason,
            );
        }

        $has_bot_key = ( '' !== AutopilotScheduler::get_bot_secret_key( $bot_id ) );
        if ( ! $has_bot_key && class_exists( ApiRotationManager::class ) && ApiRotationManager::count_total_active_keys() <= 0 ) {
            $reason = 'No AI API keys found. Add an API key in API Key Pool or inside this Bot\'s Dedicated Key box.';
            self::record_last_diag( $bot_id, false, 'no_keys', $reason );
            return array(
                'success' => false,
                'status'  => 'no_keys',
                'reason'  => $reason,
            );
        }

        $profiles = AutopilotRegistry::get_bot_profiles();
        $configs  = AutopilotScheduler::get_all_bot_configs();
        if ( ! isset( $profiles[ $bot_id ] ) || ! isset( $configs[ $bot_id ] ) ) {
            self::record_last_diag( $bot_id, false, 'invalid_bot', 'Unknown bot profile.' );
            return array( 'success' => false, 'status' => 'invalid_bot', 'reason' => 'Unknown bot profile.' );
        }

        $profile = $profiles[ $bot_id ];
        $cfg     = $configs[ $bot_id ];
        $guard   = AutopilotScheduler::get_global_guard();
        $start   = microtime( true );

        // Pass 1A: Resolve topic (with optional verified YouTube RSS check for hs_video)
        $matched_yt_id = '';
        $post_type     = (string) $profile['target_cpt'];
        if ( 'hs_video' === $post_type && '' === trim( $manual_topic ) ) {
            $rss_match = self::fetch_real_youtube_rss_item();
            if ( ! empty( $rss_match['title'] ) && ! empty( $rss_match['youtube_id'] ) ) {
                $topic         = sanitize_text_field( (string) $rss_match['title'] );
                $matched_yt_id = sanitize_text_field( (string) $rss_match['youtube_id'] );
            } else {
                $topic = AutopilotScheduler::pop_next_fresh_topic( $bot_id );
            }
        } else {
            $topic = '' !== trim( $manual_topic )
                ? sanitize_text_field( $manual_topic )
                : AutopilotScheduler::pop_next_fresh_topic( $bot_id );
        }

        if ( '' === $topic ) {
            AutopilotScheduler::mark_bot_executed( $bot_id, 'queue_empty', false );
            $extra = AutopilotScheduler::get_last_topic_error();
            $msg   = 'Topic queue empty / all topics already published, and AI topic replenishment could not reach a working key.' . ( '' !== $extra ? ' (' . $extra . ')' : '' );
            self::record_last_diag( $bot_id, false, 'queue_empty', $msg );
            return array( 'success' => false, 'status' => 'queue_empty', 'reason' => $msg );
        }

        $budget            = self::get_cpt_word_budget( $post_type );
        $resolved_cat_slug = (string) ( $profile['target_category'] ?? '' );
        if ( 'bot_mobile_hardware' === $bot_id && preg_match( '/(laptop|pc build|desktop|nvme|ssd|workstation|ram|gpu|ryzen|intel|router|ল্যাপটপ|পিসি|এসএসডি)/iu', $topic ) ) {
            $resolved_cat_slug = 'hardware-pc-builds';
        }
        $topology          = self::resolve_layout_topology( $post_type, $resolved_cat_slug );
        $allow_code        = QualityGate::is_code_appropriate( $post_type, $resolved_cat_slug, $topic );

        // Pass 1B: Exact & Semantic Duplicate Guard
        $existing_dup = $wpdb->get_var( $wpdb->prepare(
            "SELECT ID FROM {$wpdb->posts} WHERE post_title = %s AND post_status IN ('publish','draft','pending','future') LIMIT 1",
            $topic
        ) );
        if ( $existing_dup ) {
            AutopilotScheduler::mark_bot_executed( $bot_id, 'skipped_duplicate', false );
            return array( 'success' => false, 'status' => 'skipped_duplicate', 'reason' => 'Exact title already exists: ' . $topic );
        }

        $recent_titles = $wpdb->get_col(
            $wpdb->prepare(
                "SELECT post_title FROM {$wpdb->posts} WHERE post_type = %s AND post_status IN ('publish','pending','future') ORDER BY ID DESC LIMIT 15",
                $post_type
            )
        );
        $semantic_sim = class_exists( InternalLinker::class )
            ? InternalLinker::compute_semantic_similarity( $topic, is_array( $recent_titles ) ? $recent_titles : array() )
            : 0.0;

        if ( $semantic_sim >= 0.86 ) {
            AutopilotScheduler::mark_bot_executed( $bot_id, 'skipped_semantic_dup', false );
            return array( 'success' => false, 'status' => 'skipped_duplicate', 'reason' => sprintf( 'Skipped near-duplicate topic (Embedding similarity %.2f): %s', $semantic_sim, $topic ) );
        }

        // Pass 1C: Optional Real-Time Google Search Grounding Fact Brief
        $grounded_brief    = '';
        $grounding_sources = array();
        if ( ! empty( $cfg['search_grounding'] ) ) {
            $fact_prompt = sprintf(
                "Search the web and provide a strictly factual, verified technical brief (specs, current 2026 official prices in BDT/USD if a device, latest versions, release notes, and real pros/cons) for: \"%s\". Be concise and factual only.",
                $topic
            );
            $fact_res = ApiRotationManager::execute_with_failover( $fact_prompt, AutopilotScheduler::build_bot_ai_options( $bot_id, array(
                'task'                 => 'grounded_fact',
                'search_grounding'     => true,
                'temperature'          => 0.2,
                'max_tokens'           => 2048,
                'allow_local_fallback' => false,
            ) ) );
            if ( ! empty( $fact_res['success'] ) && ! empty( $fact_res['content'] ) ) {
                $grounded_brief    = (string) $fact_res['content'];
                $grounding_sources = (array) ( $fact_res['grounding'] ?? array() );
            }
        }

        // Pass 2: Deep Human-Like Multi-Structure Content Generation
        $style_variants = array(
            'problem_first_engineer' => 'Start immediately with a real-world scenario or specific concrete reader question, avoid generic fluff intros, and use crisp cause-and-effect explanations.',
            'verdict_first_analyst'  => 'Lead with the core conclusion/verdict in the first 2 paragraphs, followed by structured evidence, comparison tables, and practical edge cases.',
            'hands_on_lab_mentor'    => 'Write like an experienced Bangladeshi mentor guiding a colleague step-by-step through practical verification, common pitfalls, and clear actionable steps.',
            'myth_vs_reality_deep'   => 'Contrast common misconceptions against verified reality, backing every claim with real-world benchmarks, comparisons, or measurable facts.',
        );
        $variant_key  = array_rand( $style_variants );
        $variant_rule = $style_variants[ $variant_key ];

        $effective_profile                    = $profile;
        $effective_profile['target_category'] = $resolved_cat_slug;

        $is_qa_mode    = ( 'hs_question' === $post_type );
        $writer_prompt = $is_qa_mode
            ? self::build_qa_json_prompt( $topic, $effective_profile, (string) $cfg['language'], $grounded_brief )
            : self::build_enterprise_json_prompt(
                $topic,
                $effective_profile,
                (string) $cfg['language'],
                $variant_rule,
                $grounded_brief
            );

        $gen_res = ApiRotationManager::execute_with_failover( $writer_prompt, AutopilotScheduler::build_bot_ai_options( $bot_id, array(
            'task'                 => 'deep_writer',
            'temperature'          => 0.72,
            'max_tokens'           => $is_qa_mode ? 4608 : 8192,
            'timeout'              => 75,
            'response_mime_type'   => 'application/json',
            'system_instruction'   => sprintf(
                'You are an experienced senior cybersecurity engineer, hardware analyst, and technical author writing original, authoritative %d-%d word articles for HackersShikkhok.com. Never use robotic AI clichés or shallow filler.',
                $budget['min'],
                $budget['max']
            ),
            'allow_local_fallback' => false,
        ) ) );

        if ( empty( $gen_res['success'] ) || ! empty( $gen_res['is_fallback'] ) || empty( $gen_res['content'] ) ) {
            if ( '' === trim( $manual_topic ) && '' === $matched_yt_id ) {
                AutopilotScheduler::push_topic_to_front( $bot_id, $topic );
            }
            AutopilotScheduler::mark_bot_executed( $bot_id, 'api_exhausted', false );
            $trail      = (array) ( $gen_res['audit_trail'] ?? array() );
            $last_step  = ! empty( $trail ) ? ' | Last: ' . end( $trail ) : '';
            $err_reason = (string) ( $gen_res['error'] ?? 'No live AI API keys responded.' ) . $last_step;
            self::record_last_diag( $bot_id, false, 'api_exhausted', $err_reason );
            return array(
                'success'     => false,
                'status'      => 'api_exhausted',
                'reason'      => $err_reason,
                'audit_trail' => $trail,
            );
        }

        $provider = (string) $gen_res['provider'];
        $model    = (string) $gen_res['model'];

        if ( $is_qa_mode ) {
            $parsed      = self::parse_structured_qa_payload( (string) $gen_res['content'], $topic, $effective_profile );
            $final_title = $parsed['title'] ?: $topic;
            $excerpt     = wp_trim_words( wp_strip_all_tags( (string) $parsed['question_body_html'] ), 28, '...' );
            $html_body   = QualityGate::scrub_ai_slop( wp_kses_post( (string) $parsed['question_body_html'] ) );
            $ans_html    = QualityGate::scrub_ai_slop( wp_kses_post( (string) $parsed['verified_answer_html'] ) );
            $eval_body   = $html_body . "\n" . $ans_html;
        } else {
            $parsed = self::parse_structured_article_payload( (string) $gen_res['content'], $topic, $effective_profile );
            if ( '' !== $matched_yt_id ) {
                $parsed['matched_youtube_id'] = $matched_yt_id;
            }
            $final_title = $parsed['title'] ?: $topic;
            $excerpt     = $parsed['excerpt'] ?: wp_trim_words( wp_strip_all_tags( $parsed['intro'] ), 28, '...' );
            $html_body   = self::compose_rich_editorial_html( $parsed, $effective_profile, $grounding_sources, $topology, $allow_code );
            $html_body   = QualityGate::scrub_ai_slop( $html_body );

            // Pass 2B: Intent-Aware Depth Expansion to meet CPT-specific minimum word budget
            $current_words = QualityGate::count_utf8_words( wp_strip_all_tags( $html_body ) );
            $target_mid    = (int) round( ( $budget['min'] + $budget['max'] ) / 2 );
            if ( $current_words < (int) $budget['min'] ) {
                $blueprint       = self::get_cpt_editorial_blueprint( $post_type, $resolved_cat_slug );
                $needed_words    = max( 420, min( 1250, $target_mid - $current_words ) );
                $expand_lang_msg = 'bn' === (string) $cfg['language']
                    ? 'Write in fluent, authoritative Bengali with clean English technical terms.'
                    : ( 'en' === (string) $cfg['language'] ? 'Write in crisp engineering English.' : 'Write natural Bengali prose with consistent, clean headings.' );
                $no_code_note    = ! $allow_code
                    ? 'CRITICAL: Do NOT output any <pre>, <code>, terminal outputs, or bash/PHP/Python code snippets.'
                    : '';

                $expand_prompt = sprintf(
                    "The article titled \"%s\" (Category/CPT: %s, Blueprint: %s, Target Word Range: %d-%d) currently has %d words. Expand its practical depth by writing %d–%d MORE original words structured as 2 new detailed HTML sections (<h2>...</h2>, <h3>...</h3>, <p>...</p>, <ul>/<li>, or practical scenarios/edge cases) that DO NOT repeat existing headings.\n\nLanguage: %s\n%s\nStrict Rules: Zero AI clichés, zero intro/conclusion wrappers, return ONLY clean HTML starting with <h2>.\n\nExisting headings to avoid repeating:\n%s",
                    $final_title,
                    $profile['name'],
                    $blueprint['blueprint_name'],
                    $budget['min'],
                    $budget['max'],
                    $current_words,
                    $needed_words,
                    $needed_words + 200,
                    $expand_lang_msg,
                    $no_code_note,
                    implode( ' | ', array_map( static fn( $s ) => (string) ( $s['heading'] ?? '' ), (array) ( $parsed['sections'] ?? array() ) ) )
                );

                $exp_res = ApiRotationManager::execute_with_failover( $expand_prompt, AutopilotScheduler::build_bot_ai_options( $bot_id, array(
                    'task'                 => 'deep_writer',
                    'temperature'          => 0.68,
                    'max_tokens'           => 4096,
                    'timeout'              => 65,
                    'system_instruction'   => 'Write deep, real-world editorial sections without fluff. Return raw HTML sections only.',
                    'allow_local_fallback' => false,
                ) ) );

                if ( ! empty( $exp_res['success'] ) && ! empty( $exp_res['content'] ) ) {
                    $exp_html = trim( (string) $exp_res['content'] );
                    if ( str_starts_with( $exp_html, '```' ) ) {
                        $exp_html = (string) preg_replace( '/^```[a-zA-Z]*\s*|\s*```$/', '', $exp_html );
                    }
                    $exp_html = QualityGate::scrub_ai_slop( wp_kses_post( $exp_html ) );
                    if ( ! $allow_code ) {
                        $exp_html = self::sanitize_non_code_html( $exp_html );
                    }
                    if ( QualityGate::count_utf8_words( wp_strip_all_tags( $exp_html ) ) >= 180 ) {
                        $html_body = self::inject_expansion_before_faq( $html_body, $exp_html );
                    }
                }
            }

            if ( ! $allow_code ) {
                $html_body = self::sanitize_non_code_html( $html_body );
            }
            $eval_body = $html_body;
            $ans_html  = '';
        }

        // Pass 3B: Contextual Internal Linker (Articles + Tools + Courses)
        $links_added = 0;
        if ( ! $is_qa_mode && ! empty( $guard['enforce_internal_links'] ) && class_exists( InternalLinker::class ) ) {
            $linked      = InternalLinker::inject_contextual_links( $html_body, $final_title, 0, $topic );
            $html_body   = $linked['html'];
            $links_added = (int) $linked['links_added'];
            $eval_body   = $html_body;
        }

        // Pass 4A: 100-Point AdSense UTF-8 Quality Gate v2
        $eval = QualityGate::evaluate_content( $final_title, $eval_body, $post_type, array(
            'grounded'            => ! empty( $grounded_brief ) || $is_qa_mode,
            'internal_links'      => $links_added,
            'semantic_similarity' => $semantic_sim,
            'category_slug'       => $resolved_cat_slug,
            'allow_code_blocks'   => $allow_code,
        ) );

        $retries   = 0;
        $min_score = (int) $cfg['min_score'];
        if ( ! $is_qa_mode && $eval['policy_safe'] && $eval['total_score'] < $min_score ) {
            $retries++;
            $repair_code_rule = ! $allow_code ? ' NEVER include <pre>, <code>, or shell command blocks.' : '';
            $repair_prompt    = sprintf(
                "Expand and deepen the following article HTML to reach %d–%d words while keeping a natural human tone, concrete practical details, edge-case warnings, and removing any filler.%s Return ONLY the improved article HTML:\n\n%s",
                $budget['min'],
                $budget['max'],
                $repair_code_rule,
                substr( $html_body, 0, 20000 )
            );
            $repair = ApiRotationManager::execute_with_failover( $repair_prompt, AutopilotScheduler::build_bot_ai_options( $bot_id, array(
                'task'                 => 'fast_worker',
                'temperature'          => 0.65,
                'max_tokens'           => 8192,
                'timeout'              => 70,
                'allow_local_fallback' => false,
            ) ) );
            if ( ! empty( $repair['success'] ) && ! empty( $repair['content'] ) && strlen( (string) $repair['content'] ) > strlen( $html_body ) ) {
                $html_body = QualityGate::scrub_ai_slop( (string) $repair['content'] );
                if ( ! $allow_code ) {
                    $html_body = self::sanitize_non_code_html( $html_body );
                }
                $eval = QualityGate::evaluate_content( $final_title, $html_body, $post_type, array(
                    'grounded'            => ! empty( $grounded_brief ),
                    'internal_links'      => $links_added,
                    'semantic_similarity' => $semantic_sim,
                    'category_slug'       => $resolved_cat_slug,
                    'allow_code_blocks'   => $allow_code,
                ) );
            }
        }

        // Select realistic Author Persona (rotate existing admins/authors naturally if available)
        $author_id = self::select_editorial_author_id();

        // Determine initial safe status (never publish before thumbnail & AdSense pre-approval verification)
        $desired_mode    = (string) $cfg['publish_mode'];
        $is_volatile_cpt = in_array( $post_type, array( 'device_price', 'device_review', 'tech_news' ), true );
        $post_status     = 'draft';
        if ( ! $eval['policy_safe'] ) {
            $post_status = 'draft';
        } elseif ( $eval['total_score'] >= $min_score ) {
            if ( 'auto_publish' === $desired_mode ) {
                if ( ! empty( $guard['adsense_pre_approval_mode'] ) && ( (int) $eval['total_score'] < 88 || ( $is_volatile_cpt && empty( $grounded_brief ) ) ) ) {
                    $post_status = 'pending';
                } else {
                    $post_status = 'publish';
                }
            } elseif ( 'schedule' === $desired_mode ) {
                $post_status = 'future';
            } elseif ( 'pending' === $desired_mode ) {
                $post_status = 'pending';
            }
        } elseif ( $eval['total_score'] >= QualityGate::THRESHOLD_REVIEW ) {
            $post_status = 'pending';
        }

        // Insert as pending/draft first so we can attach Featured Image & Terminal Screenshots before publishing!
        $insert_data = array(
            'post_title'     => wp_strip_all_tags( $final_title ),
            'post_content'   => $html_body,
            'post_excerpt'   => sanitize_text_field( $excerpt ),
            'post_type'      => $post_type,
            'post_status'    => 'draft',
            'post_author'    => $author_id,
            'comment_status' => 'open',
        );
        if ( 'future' === $post_status ) {
            $offset_mins = wp_rand( 45, 180 );
            $future_gmt  = gmdate( 'Y-m-d H:i:s', time() + ( $offset_mins * 60 ) );
            $insert_data['post_date_gmt'] = $future_gmt;
            $insert_data['post_date']     = get_date_from_gmt( $future_gmt );
        }

        $post_id = wp_insert_post( $insert_data );
        if ( is_wp_error( $post_id ) || ! $post_id ) {
            AutopilotScheduler::mark_bot_executed( $bot_id, 'insert_error', false );
            return array( 'success' => false, 'status' => 'insert_error', 'reason' => is_wp_error( $post_id ) ? $post_id->get_error_message() : 'Failed wp_insert_post' );
        }

        // Assign full multi-taxonomy matrix + clean post tags
        CategoryArchitecture::auto_assign_full_taxonomy_matrix(
            (int) $post_id,
            $resolved_cat_slug,
            is_array( $parsed ) ? $parsed : array()
        );
        if ( is_object_in_taxonomy( $post_type, 'post_tag' ) ) {
            $raw_tags = ! empty( $parsed['tags'] ) && is_array( $parsed['tags'] )
                ? array_slice( array_map( 'sanitize_text_field', $parsed['tags'] ), 0, 6 )
                : array();
            if ( count( $raw_tags ) < 2 ) {
                $kw_parts = preg_split( '/[\s,:\-–—\/]+/u', wp_strip_all_tags( $final_title ), -1, PREG_SPLIT_NO_EMPTY ) ?: array();
                foreach ( $kw_parts as $kwp ) {
                    if ( mb_strlen( $kwp, 'UTF-8' ) >= 4 && count( $raw_tags ) < 5 ) {
                        $raw_tags[] = $kwp;
                    }
                }
            }
            $raw_tags = array_values( array_unique( array_filter( $raw_tags ) ) );
            if ( ! empty( $raw_tags ) ) {
                wp_set_post_tags( (int) $post_id, $raw_tags, false );
            }
        }

        // Populate CPT-specific meta (Device Review, Device Price, Resources, Videos, Cyber Labs & Q&A Solution Comments)
        self::persist_cpt_structured_meta( (int) $post_id, $post_type, $parsed, $final_title, $author_id );

        // Attach High-Quality 1200x630 WebP Studio v3 Featured Thumbnail
        $thumb_key    = 'post' === $post_type ? $resolved_cat_slug : $post_type;
        $visual_label = (string) ( $parsed['english_visual_label'] ?? '' );
        if ( '' !== trim( $visual_label ) ) {
            update_post_meta( (int) $post_id, '_hs_english_visual_label', sanitize_text_field( $visual_label ) );
        }
        $thumb_id = VisualAssetFactory::generate_and_attach_thumbnail(
            (int) $post_id,
            $final_title,
            $thumb_key,
            $visual_label
        );

        // Optional In-Article Terminal Capture Screenshot ONLY across code/CLI-appropriate technical pillars
        $terminal_pillars = array( 'cybersecurity', 'cyber', 'linux-networking', 'cloud-devops', 'troubleshooting', 'coding-programming', 'code', 'projects', 'web-development', 'ai-engineering', 'tutorials', 'hs_cyber_lab', 'hs_resource' );
        if ( $allow_code && ! $is_qa_mode && ! empty( $parsed['terminal_cmd'] ) && in_array( $thumb_key, $terminal_pillars, true ) ) {
            $fig_html = VisualAssetFactory::generate_terminal_screenshot_html(
                (int) $post_id,
                'Verified Diagnostic Output — ' . ( $visual_label ?: $post_type ),
                (string) $parsed['terminal_cmd'],
                (string) ( $parsed['terminal_output'] ?? '' )
            );
            if ( '' !== $fig_html ) {
                $html_body = str_replace( '<!-- HS_TERMINAL_SLOT -->', $fig_html, $html_body );
                wp_update_post( array( 'ID' => $post_id, 'post_content' => $html_body ) );
            }
        }
        if ( str_contains( $html_body, '<!-- HS_TERMINAL_SLOT -->' ) ) {
            $html_body = str_replace( '<!-- HS_TERMINAL_SLOT -->', '', $html_body );
            wp_update_post( array( 'ID' => $post_id, 'post_content' => $html_body ) );
        }

        // Final status transition: enforce thumbnail + AdSense volatile-CPT grounding verification
        if ( ! empty( $guard['enforce_thumbnail'] ) && $thumb_id <= 0 && in_array( $post_status, array( 'publish', 'future' ), true ) ) {
            $post_status = 'pending';
        }
        $is_volatile_cpt = in_array( $post_type, array( 'device_price', 'device_review', 'tech_news' ), true );
        if ( $is_volatile_cpt && empty( $grounded_brief ) ) {
            update_post_meta( $post_id, '_hs_needs_fact_verification', '1' );
        }
        if ( ! empty( $guard['adsense_pre_approval_mode'] ) && $is_volatile_cpt && empty( $grounded_brief ) && in_array( $post_status, array( 'publish', 'future' ), true ) ) {
            $post_status = 'pending';
        }
        if ( 'draft' !== $post_status ) {
            wp_update_post( array( 'ID' => $post_id, 'post_status' => $post_status ) );
        }

        // SEO Meta & Provenance Metadata (E-E-A-T & Layout Telemetry)
        $duration_ms = (int) round( ( microtime( true ) - $start ) * 1000 );
        $meta_desc   = sanitize_text_field( (string) ( $parsed['meta_description'] ?? $excerpt ) );
        $reviewer_id = ( ! empty( $grounded_brief ) || (int) $eval['total_score'] >= 88 )
            ? self::select_technical_reviewer_id( $author_id )
            : 0;
        update_post_meta( $post_id, '_hs_meta_description', $meta_desc );
        update_post_meta( $post_id, '_yoast_wpseo_metadesc', $meta_desc );
        update_post_meta( $post_id, '_hs_ai_generated', 1 );
        update_post_meta( $post_id, '_hs_autopilot_bot_id', $bot_id );
        update_post_meta( $post_id, '_hs_quality_score', (int) $eval['total_score'] );
        update_post_meta( $post_id, '_hs_quality_breakdown', $eval['breakdown'] );
        update_post_meta( $post_id, '_hs_search_grounded', ! empty( $grounded_brief ) ? 1 : 0 );
        update_post_meta( $post_id, '_hs_layout_topology', $topology );
        if ( $reviewer_id > 0 ) {
            update_post_meta( $post_id, '_hs_technical_reviewer_id', $reviewer_id );
        }
        update_post_meta( $post_id, '_hs_provenance_provider', $provider );
        update_post_meta( $post_id, '_hs_provenance_model', $model );
        update_post_meta( $post_id, '_hs_word_count', (int) $eval['word_count'] );
        update_post_meta( $post_id, '_hs_generation_duration_ms', $duration_ms );
        update_post_meta( $post_id, '_hs_generated_at', gmdate( 'Y-m-d H:i:s' ) );
        if ( class_exists( ProvenanceManager::class ) ) {
            ProvenanceManager::record_generation_meta( (int) $post_id, $provider . ':' . $model, (int) $eval['total_score'] );
        }

        // Persist Job Ledger Row safely if table exists
        $jobs_table = $wpdb->prefix . 'hs_ai_jobs';
        if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $jobs_table ) ) === $jobs_table ) {
            $wpdb->insert(
                $jobs_table,
                array(
                    'job_type'      => $bot_id,
                    'center_slug'   => (string) $profile['centerSlug'],
                    'target_cpt'    => $post_type,
                    'post_id'       => $post_id,
                    'status'        => $post_status,
                    'retry_count'   => $retries,
                    'quality_score' => (int) $eval['total_score'],
                    'payload'       => wp_json_encode( array(
                        'topic'           => $final_title,
                        'provider'        => $provider,
                        'model'           => $model,
                        'word_count'      => $eval['word_count'],
                        'thumb_id'        => $thumb_id,
                        'links_added'     => $links_added,
                        'grounded'        => ! empty( $grounded_brief ),
                        'layout_topology' => $topology,
                        'duration_ms'     => $duration_ms,
                    ) ),
                    'created_at'    => gmdate( 'Y-m-d H:i:s' ),
                ),
                array( '%s', '%s', '%s', '%d', '%s', '%d', '%d', '%s', '%s' )
            );
        }

        AutopilotScheduler::mark_bot_executed( $bot_id, $post_status, true );
        $thumb_src = ( '1' === (string) get_post_meta( $post_id, '_hs_cf_ai_generated', true ) ) ? 'CF-AI' : 'Studio-v3';
        $log_line  = sprintf( 'Generated [%s] "%s" · Score: %d/100 · Words: %d · Model: %s · Thumb: #%d (%s)', $post_status, $final_title, $eval['total_score'], $eval['word_count'], $model, $thumb_id, $thumb_src );
        BotEcosystem::log_activity( $bot_id, (string) $profile['name'], $log_line, $duration_ms );
        self::record_last_diag( $bot_id, true, $post_status, $log_line );

        return array(
            'success'           => true,
            'post_id'           => $post_id,
            'bot_id'            => $bot_id,
            'title'             => $final_title,
            'post_status'       => $post_status,
            'quality_score'     => (int) $eval['total_score'],
            'quality_breakdown' => $eval['breakdown'],
            'word_count'        => (int) $eval['word_count'],
            'thumbnail_id'      => $thumb_id,
            'thumb_source'      => $thumb_src,
            'links_added'       => $links_added,
            'provider'          => $provider,
            'model'             => $model,
            'duration_ms'       => $duration_ms,
            'edit_url'          => get_edit_post_link( $post_id, 'raw' ),
            'view_url'          => get_permalink( $post_id ),
        );
    }

    public static function get_cpt_word_budget( string $post_type ): array {
        return QualityGate::get_cpt_word_budget( $post_type );
    }

    private static function resolve_layout_topology( string $post_type, string $cat_slug = '' ): string {
        if ( 'tech_news' === $post_type ) {
            return 'news_brief';
        }
        if ( in_array( $post_type, array( 'device_review', 'device_price' ), true ) || in_array( $cat_slug, array( 'mobile-tech-apps', 'hardware-pc-builds' ), true ) ) {
            return 'hardware_lab';
        }
        if ( in_array( $post_type, array( 'troubleshooting', 'hs_cyber_lab', 'cyber' ), true ) || in_array( $cat_slug, array( 'linux-networking', 'cloud-devops', 'cybersecurity' ), true ) ) {
            return 'cli_runbook';
        }
        if ( in_array( $post_type, array( 'hs_resource', 'code' ), true ) || 'coding-programming' === $cat_slug ) {
            return 'cheatsheet_vault';
        }
        return 'pillar_deep';
    }

    /**
     * Fetch one unpublished verified video item from configured YouTube channel RSS feed (if set).
     *
     * @return array{title?:string,youtube_id?:string}
     */
    private static function fetch_real_youtube_rss_item(): array {
        global $wpdb;
        $channel_id = trim( (string) get_option( 'hs_youtube_channel_id', '' ) );
        if ( '' === $channel_id || ! preg_match( '/^[A-Za-z0-9_-]{12,48}$/', $channel_id ) ) {
            return array();
        }
        $cache_key = 'hs_yt_rss_items_' . md5( $channel_id );
        $items     = get_transient( $cache_key );
        if ( ! is_array( $items ) ) {
            $resp = wp_remote_get( 'https://www.youtube.com/feeds/videos.xml?channel_id=' . rawurlencode( $channel_id ), array( 'timeout' => 8 ) );
            if ( is_wp_error( $resp ) || 200 !== (int) wp_remote_retrieve_response_code( $resp ) ) {
                return array();
            }
            $xml_str = (string) wp_remote_retrieve_body( $resp );
            $items   = array();
            if ( '' !== $xml_str && function_exists( 'simplexml_load_string' ) ) {
                libxml_use_internal_errors( true );
                $xml = simplexml_load_string( $xml_str );
                if ( $xml instanceof \SimpleXMLElement && isset( $xml->entry ) ) {
                    foreach ( $xml->entry as $entry ) {
                        $ns_yt = $entry->children( 'http://www.youtube.com/xml/schemas/2015' );
                        $vid   = trim( (string) ( $ns_yt->videoId ?? '' ) );
                        $vtit  = trim( (string) ( $entry->title ?? '' ) );
                        if ( preg_match( '/^[A-Za-z0-9_-]{11}$/', $vid ) && '' !== $vtit ) {
                            $items[] = array( 'youtube_id' => $vid, 'title' => $vtit );
                        }
                    }
                }
                libxml_clear_errors();
            }
            set_transient( $cache_key, $items, HOUR_IN_SECONDS );
        }

        foreach ( $items as $it ) {
            $vid = (string) ( $it['youtube_id'] ?? '' );
            if ( '' === $vid ) {
                continue;
            }
            $exists = $wpdb->get_var(
                $wpdb->prepare(
                    "SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = '_hs_youtube_id' AND meta_value = %s LIMIT 1",
                    $vid
                )
            );
            if ( ! $exists ) {
                return $it;
            }
        }
        return array();
    }

    /**
     * Distinct architectural blueprint per CPT & Pillar so every content type feels uniquely designed & authoritative.
     *
     * @return array{blueprint_name:string,section_outline:string,table_hint:string,accent:string}
     */
    private static function get_cpt_editorial_blueprint( string $post_type, string $cat_slug ): array {
        $key = ( 'post' === $post_type || '' === $post_type ) ? ( $cat_slug ?: 'tutorials' ) : $post_type;

        $map = array(
            'device_review' => array(
                'blueprint_name'  => 'Hands-On Hardware Lab Review Blueprint',
                'section_outline' => "1) Design, Ergonomics & Build Quality\n2) Display Brightness, Colorimetry & PWM Eye Comfort\n3) SoC Sustained Benchmarks, Gaming & Thermal Throttling\n4) Camera Pipeline (Daylight, Low-Light, Portrait & Video Stabilization)\n5) Battery Endurance (Screen-On Time) & Charging Curve\n6) Software Experience, Bloatware Audit & OS Update Policy\n7) Rivals Comparison & Who Should Buy / Skip",
                'table_hint'      => 'Hardware Specs vs Top Direct Rivals in Bangladesh',
                'accent'          => '#2563EB',
            ),
            'device_price' => array(
                'blueprint_name'  => 'Bangladesh Market Valuation & Buyer Intelligence Blueprint',
                'section_outline' => "1) Official vs Unofficial Market Pricing Landscape in Bangladesh\n2) RAM & Storage Variant Value-for-Money Breakdown\n3) Retail Showroom Availability, Warranty & Verification Guide\n4) Competing Phones/Devices in This Exact Price Bracket\n5) Hidden Costs, Tax/BTRC Rules & Best Buying Timing",
                'table_hint'      => 'Variant Pricing, Official Warranty & Competitor Value Matrix',
                'accent'          => '#0D9488',
            ),
            'tech_news' => array(
                'blueprint_name'  => 'Investigative Tech Intelligence & Impact Briefing',
                'section_outline' => "1) Core Announcement & Verified Timeline\n2) Under the Hood: Technical Architecture & What Actually Changed\n3) Real-World Impact on Bangladeshi Users, Startups & Developers\n4) Security, Compatibility & Migration Checklist\n5) Strategic Industry Outlook (Next 6–12 Months)",
                'table_hint'      => 'Previous Generation / Policy vs New Release Breakdown',
                'accent'          => '#E11D48',
            ),
            'troubleshooting' => array(
                'blueprint_name'  => 'Production Triage & Root-Cause Engineering Playbook',
                'section_outline' => "1) Exact Error Symptoms & Underlying System Architecture\n2) Why Common Quick-Fixes Fail (True Root Cause)\n3) Step-by-Step Diagnostic Verification Commands\n4) Primary Safe Resolution (With Rollback Steps)\n5) Secondary Fix for Edge-Case Environments\n6) Permanent Prevention, Monitoring & Hardening Checklist",
                'table_hint'      => 'Symptom-to-Root-Cause Diagnostic Matrix',
                'accent'          => '#D97706',
            ),
            'code' => array(
                'blueprint_name'  => 'Clean Architecture & Production Code Walkthrough',
                'section_outline' => "1) Problem Statement & System Data-Flow Design\n2) Environment Setup & Dependency Hygiene\n3) Production Code Walkthrough (Step-by-Step Modules)\n4) Security Validation, Error Handling & Edge Cases\n5) Performance Profiling, Caching & Complexity Analysis\n6) Unit Testing & Zero-Downtime Deployment",
                'table_hint'      => 'Approach / Library Trade-Off Comparison Matrix',
                'accent'          => '#4F46E5',
            ),
            'projects' => array(
                'blueprint_name'  => 'End-to-End Engineering Project Build Blueprint',
                'section_outline' => "1) Real-World Problem & Architecture Topology\n2) Hardware / Cloud Stack & Budget Breakdown\n3) Core Module Implementation & API Wiring\n4) Telemetry, Error Resilience & Testing Lab\n5) Scaling Strategy, Cost Control & GitHub Portfolio Tips",
                'table_hint'      => 'Component Stack, Alternatives & Monthly Cost Table',
                'accent'          => '#7C3AED',
            ),
            'cyber' => array(
                'blueprint_name'  => 'Defensive Cybersecurity & SOC Audit Blueprint',
                'section_outline' => "1) Threat Model & Real-World Attack Surface\n2) Anatomy of an Attack Scenario (Defensive Analysis)\n3) Layered Hardening Controls & Configuration\n4) Automated Detection, Log Auditing & Verification Commands\n5) Incident Containment & Compliance Checklist",
                'table_hint'      => 'Vulnerability Vector, Risk Severity & Mitigation Matrix',
                'accent'          => '#DC2626',
            ),
            'cybersecurity' => array(
                'blueprint_name'  => 'Defensive Cybersecurity & SOC Audit Blueprint',
                'section_outline' => "1) Threat Model & Real-World Attack Surface\n2) Anatomy of an Attack Scenario (Defensive Analysis)\n3) Layered Hardening Controls & Configuration\n4) Automated Detection, Log Auditing & Verification Commands\n5) Incident Containment & Compliance Checklist",
                'table_hint'      => 'Vulnerability Vector, Risk Severity & Mitigation Matrix',
                'accent'          => '#DC2626',
            ),
            'web-development' => array(
                'blueprint_name'  => 'Modern Full-Stack & Core Web Vitals Architecture Blueprint',
                'section_outline' => "1) Architectural Pattern & Rendering Strategy\n2) Backend API & Database Indexing Design\n3) Frontend Speed, Core Web Vitals & Caching Pipeline\n4) Security Hardening (Auth, CSRF, Validation, Headers)\n5) Real-World Pitfalls & Production Launch Checklist",
                'table_hint'      => 'Stack Option / Rendering Strategy Benchmark Table',
                'accent'          => '#2563EB',
            ),
            'ai-engineering' => array(
                'blueprint_name'  => 'Applied AI Pipeline, RAG & Cost-Control Blueprint',
                'section_outline' => "1) Use-Case Architecture & Model Selection Criteria\n2) Context Engineering, Chunking & Retrieval Pipeline\n3) Latency, Token Cost & Accuracy Benchmarks\n4) Guardrails, Prompt Injection Defense & Evaluation Harness\n5) Production Deployment, Fallback & Caching Strategy",
                'table_hint'      => 'Model Tier / Pipeline Trade-Off Benchmark Table',
                'accent'          => '#7C3AED',
            ),
            'linux-networking' => array(
                'blueprint_name'  => 'Linux Systems & Network Infrastructure Engineering Guide',
                'section_outline' => "1) Kernel / Protocol Mechanics Explained Simply\n2) Topology, Interface & Service Configuration\n3) Live Diagnostics (`ss`, `tcpdump`, `journalctl` / logs)\n4) Firewall, Performance Tuning & Automation Hardening\n5) Failure Recovery & Operational Runbook",
                'table_hint'      => 'Networking / Daemon Tooling & Flag Reference Matrix',
                'accent'          => '#0F766E',
            ),
            'cloud-devops' => array(
                'blueprint_name'  => 'Cloud Infrastructure, Docker & CI/CD Security Blueprint',
                'section_outline' => "1) Target Architecture & Zero-Trust Edge Topology\n2) Container / IaC Declarative Configuration\n3) Secrets Management, Least-Privilege IAM & Resource Quotas\n4) Health Checks, Blue-Green Rollout & Observability\n5) Production Cost Optimization & Failover Checklist",
                'table_hint'      => 'Container / Cloud Runtime Configuration Trade-Off Matrix',
                'accent'          => '#0284C7',
            ),
            'mobile-tech-apps' => array(
                'blueprint_name'  => 'Mobile Security, Android Architecture & Hardware Efficiency Analysis',
                'section_outline' => "1) Chipset, OS Architecture & Real-World Efficiency Gains\n2) Display, Connectivity (5G/Wi-Fi) & Thermal Reality\n3) Privacy Permissions Audit & Utility Workflows\n4) Benchmarks vs Direct Generation Alternatives\n5) Long-Term Usability, Battery Health & Value Verdict",
                'table_hint'      => 'Specification, Privacy & Real-World Performance Comparison',
                'accent'          => '#0D9488',
            ),
            'hardware-pc-builds' => array(
                'blueprint_name'  => 'PC Workstation & Developer Hardware Engineering Blueprint',
                'section_outline' => "1) Workload Bottleneck Analysis (CPU, RAM, NVMe, GPU)\n2) Verified Component Selection & Motherboard VRM Match\n3) Airflow, Thermal Paste & PSU Headroom Design\n4) Bangladesh Market Availability & Fake/Refurb Checks\n5) BIOS Tuning, Stress Testing & Upgrade Roadmap",
                'table_hint'      => 'Component Pick, BDT Price Estimate & Upgrade Path Matrix',
                'accent'          => '#4F46E5',
            ),
            'hs_resource' => array(
                'blueprint_name'  => 'Production Cheat-Sheet, Template & Hardening Vault Kit',
                'section_outline' => "1) What This Resource Kit Solves & Verified Scope\n2) Copy-Ready Templates, Config Snippets & Command Matrix\n3) Safe Deployment Steps & Checksum Hygiene\n4) Customization Pitfalls & Compliance Notes",
                'table_hint'      => 'Command / Flag / Policy Rule Quick-Reference Sheet',
                'accent'          => '#0891B2',
            ),
            'hs_video' => array(
                'blueprint_name'  => 'Structured Video Briefing & Hands-On Companion Lab Notes',
                'section_outline' => "1) Key Session Takeaways & Concept Summary\n2) Command & Workflow Walkthrough Timestamps\n3) Practical Practice Exercises & Verification\n4) Next Recommended Modules & Pitfall Checklist",
                'table_hint'      => 'Video Section Breakdown & Practice Takeaways Matrix',
                'accent'          => '#DC2626',
            ),
            'hs_cyber_lab' => array(
                'blueprint_name'  => 'Interactive Hands-On Cybersecurity Lab & Defense Arena',
                'section_outline' => "1) Lab Scenario Briefing, Target Scope & Defensive Objective\n2) Safe Sandbox Environment Provisioning\n3) Step-by-Step Telemetry Inspection & Root Cause Analysis\n4) Defensive Remediation Patch & Verification Proof\n5) Automated Detection Rule (SIEM / WAF) & Post-Mortem",
                'table_hint'      => 'Lab Attack Vector, Telemetry Artifact & Blue-Team Patch Matrix',
                'accent'          => '#059669',
            ),
            'software-apps' => array(
                'blueprint_name'  => 'In-Depth Software Productivity & Privacy Evaluation',
                'section_outline' => "1) Core Workflow Architecture & Ideal Use Cases\n2) Deep Feature Testing & Real-World Speed Audit\n3) Privacy, Telemetry & Open-Source / Licensing Review\n4) Power-User Shortcuts & Automation Recipes\n5) Free vs Paid Tiers & Best Alternatives",
                'table_hint'      => 'Feature, Pricing & Privacy Comparison vs Top Alternatives',
                'accent'          => '#9333EA',
            ),
            'tech-career' => array(
                'blueprint_name'  => 'Career Roadmap, Compensation & Portfolio Playbook',
                'section_outline' => "1) 2026 Industry Demand & Remote/Local Salary Reality\n2) Core Skill Tree (Foundation -> Production -> Senior)\n3) Portfolio Projects That Pass Technical Screening\n4) System Design & Coding Interview Strategy\n5) Common Career Mistakes & 90-Day Execution Plan",
                'table_hint'      => 'Experience Tier, Required Stack & Salary Range Matrix',
                'accent'          => '#B45309',
            ),
        );

        return $map[ $key ] ?? array(
            'blueprint_name'  => 'Comprehensive Step-by-Step Engineering Tutorial',
            'section_outline' => "1) Core Concept & Real-World Mental Model\n2) Prerequisites & Clean Lab Setup\n3) Step-by-Step Hands-On Implementation\n4) Testing, Debugging & Common Errors\n5) Optimization, Security & Best Practices Checklist",
            'table_hint'      => 'Method / Configuration Options Comparison Matrix',
            'accent'          => '#0284C7',
        );
    }

    private static function inject_expansion_before_faq( string $html_body, string $exp_html ): string {
        $faq_pos = strpos( $html_body, '<section class="hs-art-faq">' );
        if ( false !== $faq_pos ) {
            return substr( $html_body, 0, $faq_pos ) . "\n" . $exp_html . "\n" . substr( $html_body, $faq_pos );
        }
        $close_pos = strrpos( $html_body, '</div>' );
        if ( false !== $close_pos ) {
            return substr( $html_body, 0, $close_pos ) . "\n" . $exp_html . "\n</div>";
        }
        return $html_body . "\n" . $exp_html;
    }

    private static function build_enterprise_json_prompt( string $topic, array $profile, string $lang, string $variant_rule, string $grounded_brief ): string {
        $lang_rule = match ( $lang ) {
            'bn'    => 'Write prose, headings, takeaways, table labels, callouts, and FAQ in natural, fluent, authoritative Bengali (keep standard technical terms like API, Firewall, RAM, AMOLED, Nginx cleanly alongside Bengali explanations).',
            'en'    => 'Write in crisp, practical, high-authority technical English.',
            default => 'Write fluent, natural Bengali prose with consistent, cleanly phrased headings (use natural Bengali headings with short English technical nouns in parentheses where helpful — never half-translated hybrid sentences).',
        };

        $cpt         = (string) $profile['target_cpt'];
        $cat_slug    = (string) ( $profile['target_category'] ?? '' );
        $blueprint   = self::get_cpt_editorial_blueprint( $cpt, $cat_slug );
        $topology    = self::resolve_layout_topology( $cpt, $cat_slug );
        $allow_code  = QualityGate::is_code_appropriate( $cpt, $cat_slug, $topic );
        $budget      = self::get_cpt_word_budget( $cpt );
        $sec_count   = max( 4, (int) $budget['sections'] );
        $per_sec_w   = max( 140, (int) round( $budget['min'] / $sec_count ) );
        $per_sec_max = $per_sec_w + 120;

        $cpt_extra = '';
        if ( 'device_review' === $cpt ) {
            $cpt_extra = "\nExtra JSON field `device_meta` REQUIRED: {\"device_name\":\"...\",\"brand\":\"...\",\"verdict\":\"2 sentence verdict\",\"display\":\"...\",\"processor\":\"...\",\"ram_storage\":\"...\",\"battery\":\"...\",\"camera\":\"...\",\"os\":\"...\",\"score_overall\":\"8.8\",\"score_display\":\"8.7\",\"score_camera\":\"8.6\",\"score_battery\":\"9.0\",\"pros\":[\"point 1\",\"point 2\",\"point 3\",\"point 4\"],\"cons\":[\"point 1\",\"point 2\",\"point 3\"]}";
        } elseif ( 'device_price' === $cpt ) {
            $cpt_extra = "\nExtra JSON field `price_meta` REQUIRED: {\"device_name\":\"...\",\"brand\":\"...\",\"price_bdt\":\"BDT ...\",\"price_type\":\"Official / Unofficial\",\"availability\":\"Available in Bangladesh\",\"quick_specs\":\"...\",\"variants\":[{\"variant\":\"8GB / 128GB\",\"price\":\"BDT ...\",\"status\":\"Official\",\"availability\":\"In Stock\"},{\"variant\":\"12GB / 256GB\",\"price\":\"BDT ...\",\"status\":\"Official\",\"availability\":\"In Stock\"}]}";
        } elseif ( 'hs_resource' === $cpt ) {
            $cpt_extra = "\nExtra JSON field `resource_meta` REQUIRED: {\"version\":\"v1.0\",\"format\":\"Markdown / CLI Cheat Sheet\",\"file_size\":\"24 KB\",\"license\":\"MIT / Educational\",\"difficulty\":\"intermediate\"}";
        } elseif ( 'hs_video' === $cpt ) {
            $cpt_extra = "\nExtra JSON field `video_meta` REQUIRED: {\"duration\":\"14:30\",\"level\":\"Intermediate Workshop\",\"speaker\":\"HackersShikkhok Faculty\"}";
        } elseif ( 'hs_cyber_lab' === $cpt ) {
            $cpt_extra = "\nExtra JSON field `lab_meta` REQUIRED: {\"difficulty\":\"intermediate\",\"objective\":\"1-sentence measurable defensive lab objective\",\"environment\":\"Ubuntu 24.04 / Docker Sandbox\"}";
        }

        $facts_section = '' !== trim( $grounded_brief )
            ? "\n\nVERIFIED GROUNDED DATA (Use ONLY these verified facts, prices, specs & versions — do NOT invent fake prices or unverified benchmarks):\n" . substr( $grounded_brief, 0, 4200 )
            : '';

        $non_code_rule = ! $allow_code
            ? "\nCRITICAL NON-CODE POLICY: This is an editorial/consumer/news/strategy article where shell scripts or code dumps DO NOT belong. NEVER output <pre>, <code>, bash/PHP/Python code blocks, or fake terminal logs inside intro, sections, or FAQ. Focus instead on concrete buying/decision metrics, step-by-step practical workflows, and verified facts."
            : "\nTechnical Verification Rule: Include realistic, production-safe code/configuration snippets and verification commands strictly relevant to the topic (never fake placeholder commands).";

        $visual_schema_fields = match ( $topology ) {
            'news_brief' => <<<'JSON'
  "metric_bars": [
    {"label": "Impact Metric 1 ASCII", "score": 90},
    {"label": "Impact Metric 2 ASCII", "score": 82},
    {"label": "Impact Metric 3 ASCII", "score": 86}
  ],
JSON,
            'hardware_lab' => <<<'JSON'
  "callout_cards": [
    {"tag": "HIGHLIGHT 1", "title": "Short ASCII Title 1", "note": "Max 26 chars concise note"},
    {"tag": "HIGHLIGHT 2", "title": "Short ASCII Title 2", "note": "Max 26 chars concise note"},
    {"tag": "HIGHLIGHT 3", "title": "Short ASCII Title 3", "note": "Max 26 chars concise note"}
  ],
  "metric_bars": [
    {"label": "Metric 1 ASCII label", "score": 92},
    {"label": "Metric 2 ASCII label", "score": 86},
    {"label": "Metric 3 ASCII label", "score": 89},
    {"label": "Metric 4 ASCII label", "score": 78}
  ],
JSON,
            'cheatsheet_vault' => <<<'JSON'
  "callout_cards": [
    {"tag": "STAGE 1", "title": "Short ASCII Title 1", "note": "Max 26 chars concise note"},
    {"tag": "STAGE 2", "title": "Short ASCII Title 2", "note": "Max 26 chars concise note"},
    {"tag": "STAGE 3", "title": "Short ASCII Title 3", "note": "Max 26 chars concise note"}
  ],
JSON,
            default => <<<'JSON'
  "diagram_steps": ["Step 1 short ASCII", "Step 2 short ASCII", "Step 3 short ASCII", "Step 4 short ASCII"],
  "metric_bars": [
    {"label": "Metric 1 ASCII label", "score": 92},
    {"label": "Metric 2 ASCII label", "score": 86},
    {"label": "Metric 3 ASCII label", "score": 89},
    {"label": "Metric 4 ASCII label", "score": 78}
  ],
JSON,
        };

        $code_or_checklist_fields = $allow_code
            ? <<<'JSON'
  "terminal_cmd": "Practical verification command or config inspect snippet (plain text, realistic only)",
  "terminal_output": "Realistic expected diagnostic output (2-4 lines)",
  "code_block": {"lang": "php|bash|python|js", "title": "Filename or Command Title", "code": "Clean production snippet"},
JSON
            : <<<'JSON'
  "checklist_items": [
    "Practical verification or decision step 1",
    "Practical verification or decision step 2",
    "Practical verification or decision step 3",
    "Practical verification or decision step 4",
    "Practical verification or decision step 5"
  ],
JSON;

        return <<<PROMPT
Create a deeply researched, authoritative, {$budget['min']}–{$budget['max']} word AdSense-ready editorial article for HackersShikkhok.com on the topic:
"{$topic}"

Category / Pillar: {$profile['name']} ({$profile['outputType']})
Layout Topology: {$topology} | Blueprint: {$blueprint['blueprint_name']}
Mandatory Section Flow (write {$sec_count} focused, dense sections, ~{$per_sec_w}–{$per_sec_max} words EACH with concrete examples, <h3> sub-sections, real-world scenarios, and clear steps — match the {$budget['min']}-{$budget['max']} word budget accurately):
{$blueprint['section_outline']}

Editorial Voice: {$variant_rule}
Language Rule: {$lang_rule}
Strict Safety & Quality Rule: Zero illegal hacking, zero piracy/cracked software, zero robotic AI clichés ("In today's fast-paced digital world", "Without further ado", "At the end of the day", "Game-changer", "পরিশেষে বলা যায় যে", "আধুনিক ডিজিটাল যুগে").{$non_code_rule}
{$facts_section}{$cpt_extra}

Return ONLY a valid JSON object (no markdown fences outside JSON) matching this exact schema:
{
  "title": "Refined natural SEO title",
  "english_visual_label": "Short 4-7 word ASCII English cover title for thumbnail",
  "meta_description": "145-155 char compelling search snippet",
  "excerpt": "2 concise summary sentences",
  "quick_verdict": "2 crisp answer-first sentences summarizing the direct solution, verdict, or key recommendation for readers and AI summaries.",
  "tags": ["Tag1", "Tag2", "Tag3", "Tag4"],
  "intro": "2-3 engaging human paragraphs directly addressing reader intent (<p>...</p><p>...</p>)",
  "takeaways": ["Actionable takeaway 1", "Actionable takeaway 2", "Actionable takeaway 3", "Actionable takeaway 4"],
{$visual_schema_fields}
  "sections": [
    {"heading": "H2 Section 1 Title", "html": "<p>Detailed analysis...</p><h3>Sub-topic</h3><p>...</p><ul><li>...</li></ul>"},
    {"heading": "H2 Section 2 Title", "html": "<p>Deep dive...</p><h3>Sub-topic</h3><p>...</p>"},
    {"heading": "H2 Section 3 Title", "html": "<p>Step-by-step practical guide...</p><ol><li>...</li></ol>"},
    {"heading": "H2 Section 4 Title", "html": "<p>Comparison, edge cases & metrics...</p>"}
  ],
  "comparison_table": {
    "caption": "{$blueprint['table_hint']}",
    "headers": ["Parameter / Criterion", "Standard Option", "Recommended / Pro Option", "Notes / Trade-off"],
    "rows": [["Row 1", "Val A", "Val B", "Note 1"], ["Row 2", "Val A", "Val B", "Note 2"], ["Row 3", "Val A", "Val B", "Note 3"], ["Row 4", "Val A", "Val B", "Note 4"]]
  },
  "pro_tip": "1 crisp, high-value practical field tip for readers (2-3 sentences)",
  "warning_note": "1 realistic mistake or risk readers must avoid (2-3 sentences)",
{$code_or_checklist_fields}
  "official_references": [
    {"title": "Official Documentation or Standards Body Name", "url": "https://..."}
  ],
  "faq": [
    {"q": "Real user question 1?", "a": "Thorough 2-3 sentence practical answer."},
    {"q": "Real user question 2?", "a": "Thorough 2-3 sentence practical answer."},
    {"q": "Real user question 3?", "a": "Thorough 2-3 sentence practical answer."},
    {"q": "Real user question 4?", "a": "Thorough 2-3 sentence practical answer."}
  ]
}
PROMPT;
    }

    private static function build_qa_json_prompt( string $topic, array $profile, string $lang, string $grounded_brief ): string {
        $lang_rule = match ( $lang ) {
            'bn'    => 'Write question details and verified answer in natural Bengali with English technical commands/terms.',
            'en'    => 'Write in clear, concise developer English.',
            default => 'Write natural Bengali + English bilingual developer community style.',
        };
        $facts_section = '' !== trim( $grounded_brief )
            ? "\n\nVERIFIED REFERENCE FACTS:\n" . substr( $grounded_brief, 0, 2200 )
            : '';

        return <<<PROMPT
Create a realistic, high-value developer Q&A thread and verified solution for the HackersShikkhok.com Q&A Forum on:
"{$topic}"

Language Rule: {$lang_rule}
Safety Rule: Zero illegal hacking or piracy; focus on legitimate security, debugging, DevOps, and programming.{$facts_section}

Return ONLY a valid JSON object matching this exact schema:
{
  "title": "Clear developer question headline ending with a question mark",
  "question_category": "Cybersecurity|Web Development|Linux & Server|AI & Python|Networking & DNS",
  "english_visual_label": "Short 4-6 word ASCII summary",
  "meta_description": "145-155 char concise Q&A search snippet",
  "question_body_html": "<p>Realistic problem statement, environment stack, error log or symptom, and what was tried so far.</p><pre><code>Optional concise config/error snippet</code></pre>",
  "verified_answer_html": "<p>Clear root cause explanation followed by step-by-step verified solution.</p><ul><li>Step 1</li><li>Step 2</li><li>Step 3</li></ul><pre><code>Working command or fix snippet</code></pre>",
  "followup_tip_html": "<p>Short helpful peer tip about edge cases, caching, or security verification.</p>"
}
PROMPT;
    }

    private static function parse_structured_qa_payload( string $raw, string $fallback_topic, array $profile ): array {
        $trimmed = trim( $raw );
        if ( str_starts_with( $trimmed, '```' ) ) {
            $trimmed = (string) preg_replace( '/^```[a-zA-Z]*\s*|\s*```$/', '', $trimmed );
        }
        $first_brace = strpos( $trimmed, '{' );
        $last_brace  = strrpos( $trimmed, '}' );
        if ( false !== $first_brace && false !== $last_brace && $last_brace > $first_brace ) {
            $decoded = json_decode( substr( $trimmed, $first_brace, $last_brace - $first_brace + 1 ), true );
            if ( is_array( $decoded ) && ! empty( $decoded['verified_answer_html'] ) ) {
                return $decoded;
            }
        }
        return array(
            'title'                => $fallback_topic,
            'question_category'    => 'Cybersecurity',
            'english_visual_label' => $profile['name'],
            'meta_description'     => wp_trim_words( wp_strip_all_tags( $raw ), 24, '' ),
            'question_body_html'   => '<p>' . esc_html( $fallback_topic ) . '</p>',
            'verified_answer_html' => wp_kses_post( $raw ),
            'followup_tip_html'    => '',
        );
    }

    private static function parse_structured_article_payload( string $raw, string $fallback_topic, array $profile ): array {
        $trimmed = trim( $raw );
        if ( str_starts_with( $trimmed, '```' ) ) {
            $trimmed = (string) preg_replace( '/^```[a-zA-Z]*\s*|\s*```$/', '', $trimmed );
        }
        $first_brace = strpos( $trimmed, '{' );
        $last_brace  = strrpos( $trimmed, '}' );
        if ( false !== $first_brace && false !== $last_brace && $last_brace > $first_brace ) {
            $json_slice = substr( $trimmed, $first_brace, $last_brace - $first_brace + 1 );
            $decoded    = json_decode( $json_slice, true );
            if ( is_array( $decoded ) && ! empty( $decoded['sections'] ) ) {
                return $decoded;
            }
        }

        // Graceful fallback if LLM returned HTML directly
        return array(
            'title'                => $fallback_topic,
            'english_visual_label' => $profile['name'],
            'meta_description'     => wp_trim_words( wp_strip_all_tags( $raw ), 24, '' ),
            'excerpt'              => wp_trim_words( wp_strip_all_tags( $raw ), 28, '...' ),
            'intro'                => '',
            'raw_html'             => wp_kses_post( $raw ),
        );
    }

    /**
     * Strip accidental <pre> blocks or code cards from non-code articles deterministically.
     */
    private static function sanitize_non_code_html( string $html ): string {
        $clean = (string) preg_replace( '/<div[^>]*class="[^"]*hs-art-code-card[^"]*"[^>]*>.*?<\/div>/is', '', $html );
        $clean = (string) preg_replace( '/<pre\b[^>]*>.*?<\/pre>/is', '', $clean );
        return str_replace( '<!-- HS_TERMINAL_SLOT -->', '', $clean );
    }

    /**
     * Validate model-suggested external reference links strictly against authoritative HTTPS domains and merge curated fallback citations.
     *
     * @return array<int,array{title:string,url:string}>
     */
    private static function validate_and_merge_official_references( array $grounding_sources, array $model_refs, string $post_type, string $cat_slug ): array {
        $merged    = array();
        $seen_urls = array();

        foreach ( $grounding_sources as $src ) {
            $url   = esc_url_raw( (string) ( $src['url'] ?? '' ) );
            $title = sanitize_text_field( (string) ( $src['title'] ?? '' ) );
            if ( '' !== $url && str_starts_with( $url, 'https://' ) && ! isset( $seen_urls[ $url ] ) ) {
                $seen_urls[ $url ] = true;
                $merged[]          = array( 'title' => $title ?: $url, 'url' => $url );
            }
        }

        $trusted_hosts = array(
            'owasp.org', 'nvd.nist.gov', 'cve.org', 'cisa.gov', 'nist.gov',
            'developer.mozilla.org', 'php.net', 'wordpress.org', 'developer.wordpress.org',
            'developers.google.com', 'support.google.com', 'docs.docker.com', 'kubernetes.io',
            'nginx.org', 'cloudflare.com', 'developers.cloudflare.com', 'ubuntu.com',
            'docs.python.org', 'typescriptlang.org', 'react.dev', 'learn.microsoft.com',
            'github.com', 'gsmarena.com', 'btrc.gov.bd', 'bitwarden.com', 'keepassxc.org',
            'roadmap.sh', 'portswigger.net', 'letsencrypt.org', 'android.com', 'support.apple.com',
        );

        foreach ( $model_refs as $ref ) {
            if ( ! is_array( $ref ) ) {
                continue;
            }
            $url   = esc_url_raw( (string) ( $ref['url'] ?? '' ) );
            $title = sanitize_text_field( (string) ( $ref['title'] ?? '' ) );
            $host  = strtolower( (string) wp_parse_url( $url, PHP_URL_HOST ) );
            $path  = (string) wp_parse_url( $url, PHP_URL_PATH );
            if ( '' === $url || ! str_starts_with( $url, 'https://' ) || '' === $host || isset( $seen_urls[ $url ] ) ) {
                continue;
            }
            // Reject obviously deep fabricated query strings or unknown domains
            $host_ok = false;
            foreach ( $trusted_hosts as $th ) {
                if ( $host === $th || str_ends_with( $host, '.' . $th ) ) {
                    $host_ok = true;
                    break;
                }
            }
            if ( $host_ok && strlen( $path ) <= 90 ) {
                $seen_urls[ $url ] = true;
                $merged[]          = array( 'title' => $title ?: $host, 'url' => $url );
            }
        }

        if ( empty( $merged ) ) {
            $merged = self::get_curated_official_references( $post_type, $cat_slug );
        }

        return array_slice( $merged, 0, 4 );
    }

    /**
     * Authoritative verified documentation references per CPT / category pillar (zero hallucinated URLs).
     *
     * @return array<int,array{title:string,url:string}>
     */
    private static function get_curated_official_references( string $post_type, string $cat_slug ): array {
        $key = ( 'post' === $post_type || '' === $post_type ) ? ( $cat_slug ?: 'tutorials' ) : $post_type;
        $map = array(
            'cybersecurity' => array(
                array( 'title' => 'OWASP Top 10 & Application Security Standards', 'url' => 'https://owasp.org/www-project-top-ten/' ),
                array( 'title' => 'NIST National Vulnerability Database (NVD)', 'url' => 'https://nvd.nist.gov/' ),
                array( 'title' => 'CISA Cybersecurity Best Practices', 'url' => 'https://www.cisa.gov/topics/cybersecurity-best-practices' ),
            ),
            'cyber' => array(
                array( 'title' => 'OWASP Cheat Sheet Series', 'url' => 'https://cheatsheetseries.owasp.org/' ),
                array( 'title' => 'PortSwigger Web Security Academy', 'url' => 'https://portswigger.net/web-security' ),
            ),
            'hs_cyber_lab' => array(
                array( 'title' => 'OWASP Testing Guide & Defensive Controls', 'url' => 'https://owasp.org/www-project-web-security-testing-guide/' ),
                array( 'title' => 'NIST Computer Security Resource Center', 'url' => 'https://csrc.nist.gov/' ),
            ),
            'web-development' => array(
                array( 'title' => 'Google web.dev Core Web Vitals Documentation', 'url' => 'https://web.dev/explore/learn-core-web-vitals' ),
                array( 'title' => 'WordPress Developer Resources', 'url' => 'https://developer.wordpress.org/' ),
                array( 'title' => 'PHP Official Security & Language Manual', 'url' => 'https://www.php.net/manual/en/' ),
            ),
            'ai-engineering' => array(
                array( 'title' => 'OWASP Top 10 for Large Language Model Applications', 'url' => 'https://owasp.org/www-project-top-10-for-large-language-model-applications/' ),
                array( 'title' => 'Google AI Developer Documentation', 'url' => 'https://ai.google.dev/docs' ),
            ),
            'linux-networking' => array(
                array( 'title' => 'Ubuntu Server Official Documentation', 'url' => 'https://ubuntu.com/server/docs' ),
                array( 'title' => 'Cloudflare Learning Center (DNS, TLS & Security)', 'url' => 'https://www.cloudflare.com/learning/' ),
            ),
            'cloud-devops' => array(
                array( 'title' => 'Docker Official Security Documentation', 'url' => 'https://docs.docker.com/engine/security/' ),
                array( 'title' => 'Cloudflare Zero Trust Docs', 'url' => 'https://developers.cloudflare.com/cloudflare-one/' ),
            ),
            'coding-programming' => array(
                array( 'title' => 'MDN Web Docs Reference', 'url' => 'https://developer.mozilla.org/en-US/' ),
                array( 'title' => 'Python Official Documentation', 'url' => 'https://docs.python.org/3/' ),
            ),
            'code' => array(
                array( 'title' => 'MDN Web Docs & Web Standards', 'url' => 'https://developer.mozilla.org/en-US/' ),
                array( 'title' => 'PHP Official Documentation', 'url' => 'https://www.php.net/docs.php' ),
            ),
            'software-apps' => array(
                array( 'title' => 'Bitwarden Security & Open-Source Whitepaper', 'url' => 'https://bitwarden.com/help/bitwarden-security-white-paper/' ),
                array( 'title' => 'KeePassXC Official Documentation', 'url' => 'https://keepassxc.org/docs/' ),
            ),
            'tech-career' => array(
                array( 'title' => 'roadmap.sh Developer & Security Career Roadmaps', 'url' => 'https://roadmap.sh/' ),
                array( 'title' => 'Google Search Central Quality Guidelines', 'url' => 'https://developers.google.com/search/docs/fundamentals/creating-helpful-content' ),
            ),
            'device_review' => array(
                array( 'title' => 'GSMArena Official Hardware Database', 'url' => 'https://www.gsmarena.com/' ),
                array( 'title' => 'Android Official Security Bulletin', 'url' => 'https://source.android.com/docs/security/bulletin' ),
            ),
            'device_price' => array(
                array( 'title' => 'Bangladesh Telecommunication Regulatory Commission (BTRC)', 'url' => 'https://btrc.gov.bd/' ),
                array( 'title' => 'GSMArena Official Specifications Archive', 'url' => 'https://www.gsmarena.com/' ),
            ),
            'tech_news' => array(
                array( 'title' => 'CISA Known Exploited Vulnerabilities & Advisories', 'url' => 'https://www.cisa.gov/news-events/cybersecurity-advisories' ),
                array( 'title' => 'WordPress Official News & Security Releases', 'url' => 'https://wordpress.org/news/' ),
            ),
            'mobile-tech-apps' => array(
                array( 'title' => 'Android Privacy & Permissions Best Practices', 'url' => 'https://developer.android.com/privacy-and-security/security-best-practices' ),
                array( 'title' => 'Apple Platform Security Guide', 'url' => 'https://support.apple.com/guide/security/welcome/web' ),
            ),
            'hardware-pc-builds' => array(
                array( 'title' => 'Ubuntu Hardware Certification & Linux Support', 'url' => 'https://ubuntu.com/certified' ),
                array( 'title' => 'PCI-SIG & NVMe Engineering Standards Overview', 'url' => 'https://pcisig.com/' ),
            ),
            'tutorials' => array(
                array( 'title' => 'Google Search Essentials & AdSense Quality Policy', 'url' => 'https://developers.google.com/search/docs/essentials' ),
                array( 'title' => 'Cloudflare DNS & SSL Learning Guides', 'url' => 'https://www.cloudflare.com/learning/ssl/what-is-ssl/' ),
            ),
        );

        return $map[ $key ] ?? array(
            array( 'title' => 'Google Search Central Technical Documentation', 'url' => 'https://developers.google.com/search/docs' ),
            array( 'title' => 'OWASP Security Knowledge Framework', 'url' => 'https://owasp.org/' ),
        );
    }

    private static function compose_rich_editorial_html( array $data, array $profile, array $grounding_sources, string $topology = 'pillar_deep', ?bool $allow_code = null ): string {
        $cpt      = (string) ( $profile['target_cpt'] ?? 'post' );
        $cat_slug = (string) ( $profile['target_category'] ?? '' );
        if ( null === $allow_code ) {
            $allow_code = QualityGate::is_code_appropriate( $cpt, $cat_slug, (string) ( $data['title'] ?? '' ) );
        }

        $pillar_key = sanitize_html_class( ( 'post' === $cpt || '' === $cpt ) ? ( $cat_slug ?: 'tutorials' ) : $cpt );
        if ( ! empty( $data['raw_html'] ) ) {
            $raw_body = (string) $data['raw_html'];
            if ( ! $allow_code ) {
                $raw_body = self::sanitize_non_code_html( $raw_body );
            }
            return '<div class="hs-art-wrap hs-art-layout--' . esc_attr( $topology ) . ' hs-art-pillar--' . esc_attr( $pillar_key ) . '" data-hs-layout="' . esc_attr( $topology ) . '">' . $raw_body . '</div>';
        }

        $blueprint  = self::get_cpt_editorial_blueprint( $cpt, $cat_slug );
        $accent_hex = $blueprint['accent'];
        $visual_lbl = (string) ( $data['english_visual_label'] ?? $profile['name'] );
        $out        = array( '<div class="hs-art-wrap hs-art-layout--' . esc_attr( $topology ) . ' hs-art-pillar--' . esc_attr( $pillar_key ) . '" data-hs-layout="' . esc_attr( $topology ) . '">' );

        // Answer-first verdict block for featured snippets & Gemini AI Overview citability
        $verdict_html = '';
        if ( ! empty( $data['quick_verdict'] ) ) {
            $verdict_html = '<aside class="hs-art-verdict" aria-label="Quick Summary"><div class="hs-art-verdict-label">🎯 Quick Answer &amp; Core Verdict</div><p>' . esc_html( (string) $data['quick_verdict'] ) . '</p></aside>';
        }

        // Reusable blocks built once and composed dynamically per topology
        $intro_html = '';
        if ( ! empty( $data['intro'] ) ) {
            $intro = (string) $data['intro'];
            if ( ! str_contains( $intro, '<p' ) ) {
                $intro = '<p>' . esc_html( $intro ) . '</p>';
            }
            if ( ! $allow_code ) {
                $intro = self::sanitize_non_code_html( $intro );
            }
            $intro_html = '<div class="hs-art-intro">' . wp_kses_post( $intro ) . '</div>';
        }

        $takeaways_html = '';
        if ( ! empty( $data['takeaways'] ) && is_array( $data['takeaways'] ) ) {
            $items = '';
            foreach ( $data['takeaways'] as $tk ) {
                $items .= '<li>' . esc_html( (string) $tk ) . '</li>';
            }
            $box_label      = ( 'news_brief' === $topology ) ? '⚡ Executive Briefing Highlights' : ( ( 'cheatsheet_vault' === $topology ) ? '📦 Kit Scope & Quick Highlights' : '✨ Key Takeaways' );
            $takeaways_html = '<section class="hs-art-takeaways" aria-label="Key Takeaways"><div class="hs-art-box-title">' . esc_html( $box_label ) . '</div><ul>' . $items . '</ul></section>';
        }

        $diagram_svg = ( ! empty( $data['diagram_steps'] ) && is_array( $data['diagram_steps'] ) )
            ? VisualAssetFactory::build_inline_svg_diagram( $visual_lbl, $data['diagram_steps'], $accent_hex )
            : '';

        $callout_svg = ( ! empty( $data['callout_cards'] ) && is_array( $data['callout_cards'] ) )
            ? VisualAssetFactory::build_inline_callout_infographic_svg( $visual_lbl, $data['callout_cards'], $accent_hex )
            : '';

        $metric_bars = ( ! empty( $data['metric_bars'] ) && is_array( $data['metric_bars'] ) ) ? $data['metric_bars'] : array();
        if ( empty( $metric_bars ) && ! empty( $data['device_meta'] ) && is_array( $data['device_meta'] ) ) {
            $dm          = $data['device_meta'];
            $metric_bars = array(
                array( 'label' => 'Overall Score', 'score' => (int) round( (float) ( $dm['score_overall'] ?? 8.8 ) * 10 ) ),
                array( 'label' => 'Display Quality', 'score' => (int) round( (float) ( $dm['score_display'] ?? 8.7 ) * 10 ) ),
                array( 'label' => 'Camera Optics', 'score' => (int) round( (float) ( $dm['score_camera'] ?? 8.5 ) * 10 ) ),
                array( 'label' => 'Battery Endurance', 'score' => (int) round( (float) ( $dm['score_battery'] ?? 9.0 ) * 10 ) ),
            );
        }
        $metrics_svg = ! empty( $metric_bars )
            ? VisualAssetFactory::build_inline_metric_bars_svg( $visual_lbl, $metric_bars, $accent_hex )
            : '';

        $checklist_html = '';
        if ( ! empty( $data['checklist_items'] ) && is_array( $data['checklist_items'] ) ) {
            $chk_li = '';
            foreach ( $data['checklist_items'] as $ci ) {
                $ci_str = trim( (string) $ci );
                if ( '' !== $ci_str ) {
                    $chk_li .= '<li><span class="hs-art-chk-box" aria-hidden="true">✓</span><span>' . esc_html( $ci_str ) . '</span></li>';
                }
            }
            if ( '' !== $chk_li ) {
                $checklist_html = '<section class="hs-art-checklist" aria-label="Practical Verification Checklist"><div class="hs-art-box-title">✅ Practical Action &amp; Verification Checklist</div><ul>' . $chk_li . '</ul></section>';
            }
        }

        $code_html = '';
        if ( $allow_code && ! empty( $data['code_block']['code'] ) ) {
            $lang      = sanitize_key( (string) ( $data['code_block']['lang'] ?? 'bash' ) );
            $ctitl     = esc_html( (string) ( $data['code_block']['title'] ?? 'Production Snippet' ) );
            $code      = esc_html( (string) $data['code_block']['code'] );
            $code_html = sprintf(
                '<div class="hs-art-code-card"><div class="hs-art-code-head"><span>%s</span><span class="hs-art-code-lang">%s</span></div><pre><code class="language-%s">%s</code></pre></div>',
                $ctitl,
                strtoupper( $lang ),
                esc_attr( $lang ),
                $code
            );
        }

        $table_html = ! empty( $data['comparison_table']['rows'] )
            ? self::render_responsive_table( (array) $data['comparison_table'] )
            : '';

        $pro_tip_html = ! empty( $data['pro_tip'] )
            ? '<div class="hs-art-callout hs-art-callout--tip"><strong>💡 Practical Field Tip</strong>' . esc_html( (string) $data['pro_tip'] ) . '</div>'
            : '';

        $warn_html = ! empty( $data['warning_note'] )
            ? '<div class="hs-art-callout hs-art-callout--warn"><strong>⚠️ Watch Out (Common Mistake)</strong>' . esc_html( (string) $data['warning_note'] ) . '</div>'
            : '';

        $proscons_html = '';
        if ( ! empty( $data['device_meta']['pros'] ) || ! empty( $data['device_meta']['cons'] ) ) {
            $pros_li = '';
            foreach ( (array) ( $data['device_meta']['pros'] ?? array() ) as $p ) {
                $pros_li .= '<li>✓ ' . esc_html( (string) $p ) . '</li>';
            }
            $cons_li = '';
            foreach ( (array) ( $data['device_meta']['cons'] ?? array() ) as $c ) {
                $cons_li .= '<li>✕ ' . esc_html( (string) $c ) . '</li>';
            }
            $proscons_html = '<div class="hs-art-proscons">' .
                             '<div class="hs-art-pros"><h3>👍 Strengths (Pros)</h3><ul>' . $pros_li . '</ul></div>' .
                             '<div class="hs-art-cons"><h3>⚠️ Limitations (Cons)</h3><ul>' . $cons_li . '</ul></div>' .
                             '</div>';
        }

        $merged_sources = self::validate_and_merge_official_references(
            $grounding_sources,
            is_array( $data['official_references'] ?? null ) ? $data['official_references'] : array(),
            $cpt,
            $cat_slug
        );
        $sources_html = '';
        if ( ! empty( $merged_sources ) ) {
            $src_li = '';
            foreach ( $merged_sources as $src ) {
                $src_li .= sprintf(
                    '<li><a href="%s" target="_blank" rel="noopener noreferrer nofollow">%s</a></li>',
                    esc_url( (string) $src['url'] ),
                    esc_html( (string) $src['title'] )
                );
            }
            $sources_html = '<aside class="hs-art-sources" aria-label="Verified References"><strong>🔍 Verified Official References &amp; Standards:</strong><ul>' . $src_li . '</ul></aside>';
        }

        $sections  = is_array( $data['sections'] ?? null ) ? $data['sections'] : array();
        $total_sec = count( $sections );

        if ( '' !== $verdict_html ) {
            $out[] = $verdict_html;
        }
        if ( '' !== $intro_html ) {
            $out[] = $intro_html;
        }

        $render_section_html = static function ( array $sec ) use ( $allow_code ): string {
            $sec_html = wp_kses_post( (string) ( $sec['html'] ?? '' ) );
            return $allow_code ? $sec_html : self::sanitize_non_code_html( $sec_html );
        };

        if ( 'news_brief' === $topology ) {
            // Inverted pyramid: Executive Briefing Highlights + Sources up front, concise table mid-way, metric bar snapshot (no code blocks)
            if ( '' !== $takeaways_html ) {
                $out[] = $takeaways_html;
            }
            if ( '' !== $sources_html ) {
                $out[] = $sources_html;
            }
            foreach ( $sections as $idx => $sec ) {
                $out[] = '<h2>' . esc_html( (string) ( $sec['heading'] ?? 'Update' ) ) . '</h2>';
                $out[] = $render_section_html( $sec );
                if ( 0 === $idx && '' !== $warn_html ) {
                    $out[]     = $warn_html;
                    $warn_html = '';
                }
                if ( 1 === $idx && '' !== $table_html ) {
                    $out[]      = $table_html;
                    $table_html = '';
                }
                if ( 2 === $idx && '' !== $metrics_svg ) {
                    $out[]       = $metrics_svg;
                    $metrics_svg = '';
                }
            }
            if ( '' !== $checklist_html ) {
                $out[] = $checklist_html;
            }
            if ( '' !== $table_html ) {
                $out[] = $table_html;
            }
        } elseif ( 'hardware_lab' === $topology ) {
            // Hardware Lab: Metric Scores + Pros/Cons early -> sections -> spec table -> buyer checklist + 3-card callout (ZERO terminal/code!)
            if ( '' !== $metrics_svg ) {
                $out[] = $metrics_svg;
            }
            if ( '' !== $proscons_html ) {
                $out[]         = $proscons_html;
                $proscons_html = '';
            }
            foreach ( $sections as $idx => $sec ) {
                $out[] = '<h2>' . esc_html( (string) ( $sec['heading'] ?? 'Benchmark' ) ) . '</h2>';
                $out[] = $render_section_html( $sec );
                if ( 0 === $idx && '' !== $takeaways_html ) {
                    $out[] = $takeaways_html;
                }
                if ( 1 === $idx && '' !== $table_html ) {
                    $out[]      = $table_html;
                    $table_html = '';
                }
                if ( 2 === $idx && '' !== $callout_svg ) {
                    $out[]       = $callout_svg;
                    $callout_svg = '';
                }
                if ( 3 === $idx && '' !== $pro_tip_html ) {
                    $out[] = $pro_tip_html;
                }
            }
            if ( '' !== $checklist_html ) {
                $out[] = $checklist_html;
            }
            if ( '' !== $table_html ) {
                $out[] = $table_html;
            }
            if ( '' !== $warn_html ) {
                $out[] = $warn_html;
            }
        } elseif ( 'cli_runbook' === $topology ) {
            // CLI Runbook: Warnings + Terminal Capture & Code Command up front -> diagnostic table -> step-by-step sections -> flow SVG
            if ( '' !== $takeaways_html ) {
                $out[] = $takeaways_html;
            }
            if ( '' !== $code_html ) {
                $out[] = $code_html;
            }
            if ( $allow_code ) {
                $out[] = '<!-- HS_TERMINAL_SLOT -->';
            }
            if ( '' !== $table_html ) {
                $out[]      = $table_html;
                $table_html = '';
            }
            foreach ( $sections as $idx => $sec ) {
                $out[] = '<h2>' . esc_html( (string) ( $sec['heading'] ?? 'Diagnostic Step' ) ) . '</h2>';
                $out[] = $render_section_html( $sec );
                if ( 0 === $idx && '' !== $diagram_svg ) {
                    $out[] = $diagram_svg;
                }
                if ( 1 === $idx && '' !== $warn_html ) {
                    $out[]     = $warn_html;
                    $warn_html = '';
                }
                if ( $total_sec >= 3 && ( $total_sec - 1 ) === $idx && '' !== $pro_tip_html ) {
                    $out[] = $pro_tip_html;
                }
            }
        } elseif ( 'cheatsheet_vault' === $topology ) {
            // Cheat-sheet / Resource Vault: Highlights + Code/Templates up front -> Reference Matrix -> deep usage sections -> Pro Tip
            if ( '' !== $takeaways_html ) {
                $out[] = $takeaways_html;
            }
            if ( '' !== $code_html ) {
                $out[] = $code_html;
            }
            if ( '' !== $table_html ) {
                $out[]      = $table_html;
                $table_html = '';
            }
            foreach ( $sections as $idx => $sec ) {
                $out[] = '<h2>' . esc_html( (string) ( $sec['heading'] ?? 'Reference Guide' ) ) . '</h2>';
                $out[] = $render_section_html( $sec );
                if ( 0 === $idx ) {
                    if ( $allow_code ) {
                        $out[] = '<!-- HS_TERMINAL_SLOT -->';
                    }
                    if ( '' !== $callout_svg ) {
                        $out[] = $callout_svg;
                    }
                }
                if ( 1 === $idx && '' !== $pro_tip_html ) {
                    $out[] = $pro_tip_html;
                }
            }
            if ( '' !== $warn_html ) {
                $out[] = $warn_html;
            }
        } else {
            // Editorial Pillar (`pillar_deep`): cleanly alternates between code-pillar vs career/software non-code flow
            if ( '' !== $takeaways_html ) {
                $out[] = $takeaways_html;
            }
            if ( '' !== $diagram_svg ) {
                $out[] = $diagram_svg;
            }
            $terminal_put = false;
            $table_put    = false;
            foreach ( $sections as $idx => $sec ) {
                $out[] = '<h2>' . esc_html( (string) ( $sec['heading'] ?? 'Overview' ) ) . '</h2>';
                $out[] = $render_section_html( $sec );

                if ( 0 === $idx ) {
                    if ( $allow_code && '' !== $code_html ) {
                        $out[] = $code_html;
                    } elseif ( ! $allow_code && '' !== $checklist_html ) {
                        $out[]          = $checklist_html;
                        $checklist_html = '';
                    }
                }
                if ( ! $terminal_put && 1 === $idx ) {
                    if ( $allow_code ) {
                        $out[] = '<!-- HS_TERMINAL_SLOT -->';
                    }
                    $terminal_put = true;
                    if ( '' !== $pro_tip_html ) {
                        $out[] = $pro_tip_html;
                    }
                }
                if ( 2 === $idx && '' !== $metrics_svg ) {
                    $out[] = $metrics_svg;
                }
                $table_idx = max( 1, (int) floor( $total_sec / 2 ) );
                if ( ! $table_put && $table_idx === $idx && '' !== $table_html ) {
                    $out[]     = $table_html;
                    $table_put = true;
                }
                if ( $total_sec >= 4 && ( $total_sec - 2 ) === $idx && '' !== $warn_html ) {
                    $out[] = $warn_html;
                }
            }
            if ( ! $table_put && '' !== $table_html ) {
                $out[] = $table_html;
            }
            if ( '' !== $checklist_html ) {
                $out[] = $checklist_html;
            }
            if ( $allow_code && ! $terminal_put ) {
                $out[] = '<!-- HS_TERMINAL_SLOT -->';
            }
        }

        if ( '' !== $proscons_html ) {
            $out[] = $proscons_html;
        }

        // FAQ Accordion (Zero-JS native <details> for 100/100 Core Web Vitals!)
        if ( ! empty( $data['faq'] ) && is_array( $data['faq'] ) ) {
            $faq_items = '';
            foreach ( $data['faq'] as $f ) {
                if ( empty( $f['q'] ) || empty( $f['a'] ) ) {
                    continue;
                }
                $faq_items .= sprintf(
                    '<details class="hs-art-faq-item"><summary>%s</summary><p>%s</p></details>',
                    esc_html( (string) $f['q'] ),
                    esc_html( (string) $f['a'] )
                );
            }
            if ( '' !== $faq_items ) {
                $out[] = '<section class="hs-art-faq"><h2>❓ Frequently Asked Questions</h2>' . $faq_items . '</section>';
            }
        }

        if ( 'news_brief' !== $topology && '' !== $sources_html ) {
            $out[] = $sources_html;
        }

        $out[] = '</div>';
        return implode( "\n", $out );
    }

    private static function render_responsive_table( array $table ): string {
        $headers = (array) ( $table['headers'] ?? array() );
        $rows    = (array) ( $table['rows'] ?? array() );
        if ( empty( $headers ) || empty( $rows ) ) {
            return '';
        }
        $caption = ! empty( $table['caption'] ) ? '<caption>' . esc_html( (string) $table['caption'] ) . '</caption>' : '';
        $ths     = '';
        foreach ( $headers as $h ) {
            $ths .= '<th>' . esc_html( (string) $h ) . '</th>';
        }
        $trs = '';
        foreach ( $rows as $row ) {
            if ( ! is_array( $row ) ) {
                continue;
            }
            $tds = '';
            foreach ( $row as $cell ) {
                $tds .= '<td>' . esc_html( (string) $cell ) . '</td>';
            }
            $trs .= '<tr>' . $tds . '</tr>';
        }
        return '<div class="hs-art-table-scroll"><table class="hs-art-table">' . $caption . '<thead><tr>' . $ths . '</tr></thead><tbody>' . $trs . '</tbody></table></div>';
    }

    private static function persist_cpt_structured_meta( int $post_id, string $post_type, array $parsed, string $fallback_title, int $question_author_id = 1 ): void {
        if ( 'hs_question' === $post_type ) {
            $q_cat = sanitize_text_field( (string) ( $parsed['question_category'] ?? 'Cybersecurity' ) );
            update_post_meta( $post_id, '_hs_question_category', $q_cat ?: 'Cybersecurity' );
            update_post_meta( $post_id, '_hs_question_type', 'question' );
            update_post_meta( $post_id, '_hs_question_votes', wp_rand( 2, 6 ) );

            $ans_html = trim( wp_kses_post( (string) ( $parsed['verified_answer_html'] ?? '' ) ) );
            if ( '' !== $ans_html ) {
                $responder_id = self::select_editorial_author_id( $question_author_id );
                $responder    = get_userdata( $responder_id );
                $ans_cid      = wp_insert_comment( array(
                    'comment_post_ID'      => $post_id,
                    'comment_author'       => $responder ? ( $responder->display_name ?: $responder->user_login ) : 'Senior Engineer',
                    'comment_author_email' => $responder ? $responder->user_email : '',
                    'comment_content'      => $ans_html,
                    'user_id'              => $responder_id,
                    'comment_approved'     => 1,
                ) );
                if ( $ans_cid && ! is_wp_error( $ans_cid ) ) {
                    update_post_meta( $post_id, '_hs_accepted_answer_id', (int) $ans_cid );
                    update_post_meta( $post_id, '_hs_question_solved', 1 );
                    update_comment_meta( (int) $ans_cid, '_hs_is_accepted_solution', 1 );
                    update_comment_meta( (int) $ans_cid, '_hs_answer_votes', wp_rand( 3, 9 ) );
                }
            }

            $tip_html = trim( wp_kses_post( (string) ( $parsed['followup_tip_html'] ?? '' ) ) );
            if ( '' !== $tip_html ) {
                $peer_id = self::select_editorial_author_id( $question_author_id );
                $peer    = get_userdata( $peer_id );
                $tip_cid = wp_insert_comment( array(
                    'comment_post_ID'      => $post_id,
                    'comment_author'       => $peer ? ( $peer->display_name ?: $peer->user_login ) : 'Community Reviewer',
                    'comment_author_email' => $peer ? $peer->user_email : '',
                    'comment_content'      => $tip_html,
                    'user_id'              => $peer_id,
                    'comment_approved'     => 1,
                ) );
                if ( $tip_cid && ! is_wp_error( $tip_cid ) ) {
                    update_comment_meta( (int) $tip_cid, '_hs_answer_votes', wp_rand( 1, 3 ) );
                }
            }
            return;
        }

        if ( 'device_review' === $post_type && ! empty( $parsed['device_meta'] ) && is_array( $parsed['device_meta'] ) ) {
            $dm = $parsed['device_meta'];
            update_post_meta( $post_id, '_hs_device_name', sanitize_text_field( (string) ( $dm['device_name'] ?? $fallback_title ) ) );
            update_post_meta( $post_id, '_hs_review_verdict', sanitize_text_field( (string) ( $dm['verdict'] ?? '' ) ) );
            update_post_meta( $post_id, '_hs_spec_display', sanitize_text_field( (string) ( $dm['display'] ?? '' ) ) );
            update_post_meta( $post_id, '_hs_spec_processor', sanitize_text_field( (string) ( $dm['processor'] ?? '' ) ) );
            update_post_meta( $post_id, '_hs_spec_ram_storage', sanitize_text_field( (string) ( $dm['ram_storage'] ?? '' ) ) );
            update_post_meta( $post_id, '_hs_spec_battery', sanitize_text_field( (string) ( $dm['battery'] ?? '' ) ) );
            update_post_meta( $post_id, '_hs_spec_camera', sanitize_text_field( (string) ( $dm['camera'] ?? '' ) ) );
            update_post_meta( $post_id, '_hs_spec_os', sanitize_text_field( (string) ( $dm['os'] ?? '' ) ) );
            update_post_meta( $post_id, '_hs_score_overall', sanitize_text_field( (string) ( $dm['score_overall'] ?? '8.8' ) ) );
            update_post_meta( $post_id, '_hs_score_display', sanitize_text_field( (string) ( $dm['score_display'] ?? '8.7' ) ) );
            update_post_meta( $post_id, '_hs_score_camera', sanitize_text_field( (string) ( $dm['score_camera'] ?? '8.6' ) ) );
            update_post_meta( $post_id, '_hs_score_battery', sanitize_text_field( (string) ( $dm['score_battery'] ?? '9.0' ) ) );
            update_post_meta( $post_id, '_hs_review_pros', sanitize_textarea_field( implode( "\n", (array) ( $dm['pros'] ?? array() ) ) ) );
            update_post_meta( $post_id, '_hs_review_cons', sanitize_textarea_field( implode( "\n", (array) ( $dm['cons'] ?? array() ) ) ) );

            if ( ! empty( $dm['brand'] ) && taxonomy_exists( 'device_brand' ) ) {
                wp_set_object_terms( $post_id, sanitize_text_field( (string) $dm['brand'] ), 'device_brand', false );
            }
        } elseif ( 'device_price' === $post_type && ! empty( $parsed['price_meta'] ) && is_array( $parsed['price_meta'] ) ) {
            $pm = $parsed['price_meta'];
            update_post_meta( $post_id, '_hs_price_device_name', sanitize_text_field( (string) ( $pm['device_name'] ?? $fallback_title ) ) );
            update_post_meta( $post_id, '_hs_price_bdt', sanitize_text_field( (string) ( $pm['price_bdt'] ?? 'BDT TBA' ) ) );
            update_post_meta( $post_id, '_hs_price_type', sanitize_text_field( (string) ( $pm['price_type'] ?? 'Official' ) ) );
            update_post_meta( $post_id, '_hs_price_availability', sanitize_text_field( (string) ( $pm['availability'] ?? 'Available in Bangladesh' ) ) );
            update_post_meta( $post_id, '_hs_price_last_verified', current_time( 'Y-m-d' ) );
            update_post_meta( $post_id, '_hs_price_source', 'Official Brand Announcements & Authorized Retail Showrooms' );
            update_post_meta( $post_id, '_hs_price_quick_specs', sanitize_text_field( (string) ( $pm['quick_specs'] ?? '' ) ) );
            update_post_meta( $post_id, '_hs_price_variants_json', wp_json_encode( (array) ( $pm['variants'] ?? array() ) ) );

            if ( ! empty( $pm['brand'] ) && taxonomy_exists( 'device_brand' ) ) {
                wp_set_object_terms( $post_id, sanitize_text_field( (string) $pm['brand'] ), 'device_brand', false );
            }
        } elseif ( 'hs_resource' === $post_type ) {
            $rm = is_array( $parsed['resource_meta'] ?? null ) ? $parsed['resource_meta'] : array();
            update_post_meta( $post_id, '_hs_version', sanitize_text_field( (string) ( $rm['version'] ?? 'v1.0' ) ) );
            update_post_meta( $post_id, '_hs_resource_format', sanitize_text_field( (string) ( $rm['format'] ?? 'Markdown / CLI Cheat Sheet' ) ) );
            update_post_meta( $post_id, '_hs_file_size', sanitize_text_field( (string) ( $rm['file_size'] ?? '24 KB' ) ) );
            update_post_meta( $post_id, '_hs_license', sanitize_text_field( (string) ( $rm['license'] ?? 'MIT / Educational' ) ) );
            update_post_meta( $post_id, '_hs_resource_url', '' );
        } elseif ( 'hs_video' === $post_type ) {
            $vm = is_array( $parsed['video_meta'] ?? null ) ? $parsed['video_meta'] : array();
            update_post_meta( $post_id, '_hs_video_duration', sanitize_text_field( (string) ( $vm['duration'] ?? '12:40' ) ) );
            update_post_meta( $post_id, '_hs_video_level', sanitize_text_field( (string) ( $vm['level'] ?? 'Practical Briefing' ) ) );
            $author_user = get_userdata( $question_author_id );
            $def_speaker = $author_user ? ( $author_user->display_name ?: $author_user->user_login ) : 'HackersShikkhok Faculty';
            update_post_meta( $post_id, '_hs_video_speaker', sanitize_text_field( (string) ( $vm['speaker'] ?? $def_speaker ) ) );
            $yt_id = sanitize_text_field( (string) ( $parsed['matched_youtube_id'] ?? '' ) );
            if ( preg_match( '/^[A-Za-z0-9_-]{11}$/', $yt_id ) ) {
                update_post_meta( $post_id, '_hs_youtube_id', $yt_id );
                update_post_meta( $post_id, '_hs_video_url', 'https://www.youtube.com/watch?v=' . $yt_id );
            }
        } elseif ( 'hs_cyber_lab' === $post_type ) {
            $lm = is_array( $parsed['lab_meta'] ?? null ) ? $parsed['lab_meta'] : array();
            update_post_meta( $post_id, '_hs_lab_difficulty', sanitize_key( (string) ( $lm['difficulty'] ?? 'intermediate' ) ) );
            update_post_meta( $post_id, '_hs_lab_objective', sanitize_text_field( (string) ( $lm['objective'] ?? $fallback_title ) ) );
            update_post_meta( $post_id, '_hs_lab_environment', sanitize_text_field( (string) ( $lm['environment'] ?? 'Linux Sandbox' ) ) );
        }
    }

    private static function select_editorial_author_id( int $exclude_id = 0 ): int {
        $authors = get_users( array(
            'role__in' => array( 'administrator', 'editor', 'author' ),
            'fields'   => 'ID',
            'number'   => 12,
        ) );
        if ( is_array( $authors ) && ! empty( $authors ) ) {
            $candidates = array_values( array_filter( array_map( 'intval', $authors ), static fn( int $id ): bool => $id > 0 && $id !== $exclude_id ) );
            if ( empty( $candidates ) ) {
                $candidates = array_map( 'intval', $authors );
            }
            $bio_rich = array();
            foreach ( $candidates as $uid ) {
                $bio = trim( wp_strip_all_tags( (string) get_the_author_meta( 'description', $uid ) ) );
                if ( mb_strlen( $bio, 'UTF-8' ) >= 20 ) {
                    $bio_rich[] = $uid;
                }
            }
            $pool = ! empty( $bio_rich ) ? $bio_rich : $candidates;
            if ( ! empty( $pool ) ) {
                return (int) $pool[ array_rand( $pool ) ];
            }
        }
        return 1;
    }

    private static function select_technical_reviewer_id( int $author_id ): int {
        $editors = get_users( array(
            'role__in' => array( 'administrator', 'editor' ),
            'fields'   => 'ID',
            'number'   => 8,
        ) );
        if ( is_array( $editors ) && ! empty( $editors ) ) {
            $pool = array_values( array_filter( array_map( 'intval', $editors ), static fn( int $id ): bool => $id > 0 && $id !== $author_id ) );
            if ( ! empty( $pool ) ) {
                return (int) $pool[ array_rand( $pool ) ];
            }
        }
        return 0;
    }

    /* =====================================================================
       WP REST API & ADMIN AJAX ENDPOINTS (WAF-Safe JSON + Form Fallback)
       ===================================================================== */

    public static function register_rest_endpoints(): void {
        $perm = static fn(): bool => current_user_can( 'manage_options' );

        register_rest_route( 'hackersshikkhok/v1', '/autopilot/run-bot', array(
            'methods'             => 'POST',
            'callback'            => static function ( \WP_REST_Request $req ) {
                $bot_id = sanitize_key( (string) ( $req->get_param( 'bot_id' ) ?: 'bot_tutorials' ) );
                $topic  = sanitize_text_field( (string) ( $req->get_param( 'topic' ) ?: '' ) );
                $res    = self::execute_bot_cycle( $bot_id, $topic, true );
                return new \WP_REST_Response( array( 'success' => ! empty( $res['success'] ), 'data' => $res ), 200 );
            },
            'permission_callback' => $perm,
        ) );

        register_rest_route( 'hackersshikkhok/v1', '/autopilot/run-due', array(
            'methods'             => 'POST',
            'callback'            => static function () {
                $res = self::handle_run_due_now();
                return new \WP_REST_Response( array( 'success' => ! empty( $res['success'] ), 'data' => $res ), 200 );
            },
            'permission_callback' => $perm,
        ) );

        register_rest_route( 'hackersshikkhok/v1', '/autopilot/gen-topics', array(
            'methods'             => 'POST',
            'callback'            => static function ( \WP_REST_Request $req ) {
                $bot_id = sanitize_key( (string) ( $req->get_param( 'bot_id' ) ?: 'bot_tutorials' ) );
                $res    = self::handle_generate_topics( $bot_id );
                return new \WP_REST_Response( $res, 200 );
            },
            'permission_callback' => $perm,
        ) );

        register_rest_route( 'hackersshikkhok/v1', '/autopilot/save-bot', array(
            'methods'             => 'POST',
            'callback'            => static function ( \WP_REST_Request $req ) {
                $params = $req->get_json_params();
                if ( ! is_array( $params ) || empty( $params ) ) {
                    $params = $req->get_params();
                }
                $res = self::handle_save_bot_settings( $params );
                return new \WP_REST_Response( array( 'success' => true, 'data' => $res ), 200 );
            },
            'permission_callback' => $perm,
        ) );

        register_rest_route( 'hackersshikkhok/v1', '/autopilot/save-all', array(
            'methods'             => 'POST',
            'callback'            => static function ( \WP_REST_Request $req ) {
                $params = $req->get_json_params();
                if ( ! is_array( $params ) || empty( $params ) ) {
                    $params = $req->get_params();
                }
                $res = self::handle_save_all_bots( $params );
                return new \WP_REST_Response( array( 'success' => true, 'data' => $res ), 200 );
            },
            'permission_callback' => $perm,
        ) );

        register_rest_route( 'hackersshikkhok/v1', '/autopilot/save-guard', array(
            'methods'             => 'POST',
            'callback'            => static function ( \WP_REST_Request $req ) {
                $params = $req->get_json_params();
                if ( ! is_array( $params ) || empty( $params ) ) {
                    $params = $req->get_params();
                }
                $res = self::handle_save_global_guard( $params );
                return new \WP_REST_Response( array( 'success' => true, 'data' => $res ), 200 );
            },
            'permission_callback' => $perm,
        ) );

        register_rest_route( 'hackersshikkhok/v1', '/autopilot/toggle-kill', array(
            'methods'             => 'POST',
            'callback'            => static function ( \WP_REST_Request $req ) {
                $stop = ! empty( $req->get_param( 'stop' ) ) && '0' !== (string) $req->get_param( 'stop' );
                self::apply_master_automation_state( ! $stop, get_current_user_id() );
                return new \WP_REST_Response( array( 'success' => true, 'data' => array( 'stopped' => $stop, 'running' => ! $stop ) ), 200 );
            },
            'permission_callback' => $perm,
        ) );

        register_rest_route( 'hackersshikkhok/v1', '/autopilot/review-action', array(
            'methods'             => 'POST',
            'callback'            => static function ( \WP_REST_Request $req ) {
                $post_id = (int) $req->get_param( 'post_id' );
                $act     = sanitize_key( (string) $req->get_param( 'act' ) );
                $res     = self::handle_review_queue_action( $post_id, $act );
                return new \WP_REST_Response( $res, 200 );
            },
            'permission_callback' => $perm,
        ) );
    }

    public static function apply_master_automation_state( bool $run_automation, int $user_id = 0 ): void {
        update_option( 'hs_enable_ai_autopilot', $run_automation );
        update_option( 'hs_autopilot_enabled', $run_automation );
        $master = get_option( 'hs_theme_master_settings', array() );
        if ( is_array( $master ) ) {
            $master['enable_ai_autopilot']   = $run_automation ? 1 : 0;
            $master['emergency_kill_switch'] = $run_automation ? 0 : 1;
            update_option( 'hs_theme_master_settings', $master );
        }
        UniversalFactoryAndEmergencyManager::set_emergency_stop(
            ! $run_automation,
            $user_id,
            $run_automation ? 'Master Switch Turned ON' : 'Master Switch Turned OFF'
        );
    }

    private static function handle_run_due_now(): array {
        @set_time_limit( 120 );
        $due = AutopilotScheduler::pick_next_due_bot();
        if ( null === $due ) {
            $all = AutopilotScheduler::get_all_bot_configs();
            foreach ( $all as $bid => $bcfg ) {
                if ( ! empty( $bcfg['enabled'] ) ) {
                    $due = $bid;
                    break;
                }
            }
        }
        $bot_id = $due ?: 'bot_tutorials';
        return self::execute_bot_cycle( $bot_id, '', true );
    }

    private static function handle_generate_topics( string $bot_id ): array {
        @set_time_limit( 90 );
        $topics = AutopilotScheduler::generate_ai_topics_for_bot( $bot_id, 12 );
        if ( empty( $topics ) ) {
            $extra = AutopilotScheduler::get_last_topic_error();
            return array( 'success' => false, 'data' => array( 'message' => 'Topic AI Error: ' . ( $extra ?: 'Check active AI keys & cooldowns.' ) ) );
        }
        $existing = AutopilotScheduler::get_topic_queue( $bot_id );
        $merged   = array_values( array_unique( array_merge( $existing, $topics ) ) );
        AutopilotScheduler::save_topic_queue( $bot_id, $merged );
        return array( 'success' => true, 'data' => array( 'topics' => $merged, 'added' => count( $topics ) ) );
    }

    private static function handle_save_bot_settings( array $input ): array {
        $bot_id = sanitize_key( (string) ( $input['bot_id'] ?? '' ) );
        $save_args = array(
            'enabled'            => ! empty( $input['enabled'] ),
            'interval_minutes'   => (int) ( $input['interval_minutes'] ?? 180 ),
            'daily_cap'          => (int) ( $input['daily_cap'] ?? 2 ),
            'publish_mode'       => sanitize_key( (string) ( $input['publish_mode'] ?? 'auto_publish' ) ),
            'language'           => sanitize_key( (string) ( $input['language'] ?? 'bilingual' ) ),
            'min_score'          => (int) ( $input['min_score'] ?? 82 ),
            'search_grounding'   => ! empty( $input['search_grounding'] ),
            'key_mode'           => sanitize_key( (string) ( $input['key_mode'] ?? 'shared_pool' ) ),
            'pool_key_id'        => sanitize_text_field( (string) ( $input['pool_key_id'] ?? '' ) ),
            'dedicated_provider' => sanitize_key( (string) ( $input['dedicated_provider'] ?? 'auto' ) ),
            'preferred_model'    => sanitize_text_field( (string) ( $input['preferred_model'] ?? 'auto' ) ),
            'fallback_to_pool'   => ! array_key_exists( 'fallback_to_pool', $input ) || ! empty( $input['fallback_to_pool'] ),
            'clear_dedicated_key'=> ! empty( $input['clear_dedicated_key'] ),
        );
        if ( isset( $input['dedicated_api_key'] ) ) {
            $save_args['dedicated_api_key'] = (string) $input['dedicated_api_key'];
        }

        AutopilotScheduler::save_bot_config( $bot_id, $save_args );

        if ( isset( $input['topic_queue'] ) ) {
            $lines = preg_split( '/\r\n|\r|\n/', (string) $input['topic_queue'] ) ?: array();
            AutopilotScheduler::save_topic_queue( $bot_id, $lines );
        }

        AutopilotScheduler::sync_cron_schedule( ! empty( $input['enabled'] ) );
        $mask = AutopilotScheduler::get_all_bot_secret_masks()[ $bot_id ] ?? '';
        return array( 'message' => 'Bot settings, API routing & topic queue saved.', 'custom_key_masked' => $mask );
    }

    private static function handle_save_all_bots( array $input ): array {
        $enabled = ! empty( $input['enable_ai_autopilot'] );
        self::apply_master_automation_state( $enabled, get_current_user_id() );

        AutopilotScheduler::update_global_guard( array(
            'adsense_pre_approval_mode' => ! empty( $input['adsense_pre_approval_mode'] ),
            'global_daily_cap'          => (int) ( $input['global_daily_cap'] ?? 6 ),
            'jitter_minutes'            => (int) ( $input['jitter_minutes'] ?? 5 ),
            'enforce_thumbnail'         => ! empty( $input['enforce_thumbnail'] ),
            'enforce_internal_links'    => ! empty( $input['enforce_internal_links'] ),
        ) );

        $decoded = array();
        if ( isset( $input['bots'] ) && is_array( $input['bots'] ) ) {
            $decoded = $input['bots'];
        } elseif ( isset( $input['bots_json'] ) ) {
            $decoded = json_decode( (string) $input['bots_json'], true );
        }

        $saved_n = 0;
        if ( is_array( $decoded ) && ! empty( $decoded ) ) {
            AutopilotScheduler::save_all_bot_configs( $decoded );
            $saved_n = count( $decoded );
        }

        AutopilotScheduler::sync_cron_schedule( $enabled );
        return array(
            'message'   => sprintf( 'Saved Global Settings + %d Autopilot Pipelines & synchronized Cron schedule!', $saved_n ),
            'running'   => $enabled,
            'bot_masks' => AutopilotScheduler::get_all_bot_secret_masks(),
        );
    }

    private static function handle_save_global_guard( array $input ): array {
        $enabled = ! empty( $input['enable_ai_autopilot'] );
        self::apply_master_automation_state( $enabled, get_current_user_id() );

        AutopilotScheduler::update_global_guard( array(
            'adsense_pre_approval_mode' => ! empty( $input['adsense_pre_approval_mode'] ),
            'global_daily_cap'          => (int) ( $input['global_daily_cap'] ?? 6 ),
            'jitter_minutes'            => (int) ( $input['jitter_minutes'] ?? 5 ),
            'enforce_thumbnail'         => ! empty( $input['enforce_thumbnail'] ),
            'enforce_internal_links'    => ! empty( $input['enforce_internal_links'] ),
        ) );

        AutopilotScheduler::sync_cron_schedule( $enabled );
        return array(
            'message' => 'Global AdSense Shield & Autopilot Schedule saved.',
            'running' => $enabled,
        );
    }

    private static function handle_review_queue_action( int $post_id, string $act ): array {
        if ( $post_id <= 0 ) {
            return array( 'success' => false, 'data' => array( 'message' => 'Invalid post ID.' ) );
        }
        if ( 'publish' === $act ) {
            wp_update_post( array( 'ID' => $post_id, 'post_status' => 'publish' ) );
            return array( 'success' => true, 'data' => array( 'message' => 'Post published live!' ) );
        } elseif ( 'trash' === $act ) {
            wp_trash_post( $post_id );
            return array( 'success' => true, 'data' => array( 'message' => 'Post moved to Trash.' ) );
        }
        return array( 'success' => false, 'data' => array( 'message' => 'Unknown action.' ) );
    }

    public static function ajax_run_bot_now(): void {
        check_ajax_referer( 'hs_bot_admin_nonce', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => 'Unauthorized' ), 403 );
        }
        $bot_id = sanitize_key( (string) ( $_POST['bot_id'] ?? 'bot_tutorials' ) );
        $topic  = sanitize_text_field( (string) ( $_POST['topic'] ?? '' ) );
        $res    = self::execute_bot_cycle( $bot_id, $topic, true );
        if ( ! empty( $res['success'] ) ) {
            wp_send_json_success( $res );
        }
        wp_send_json_error( $res );
    }

    public static function ajax_run_due_now(): void {
        check_ajax_referer( 'hs_bot_admin_nonce', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => 'Unauthorized' ), 403 );
        }
        $res = self::handle_run_due_now();
        if ( ! empty( $res['success'] ) ) {
            wp_send_json_success( $res );
        }
        wp_send_json_error( $res );
    }

    public static function ajax_generate_bot_topics(): void {
        check_ajax_referer( 'hs_bot_admin_nonce', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => 'Unauthorized' ), 403 );
        }
        $bot_id = sanitize_key( (string) ( $_POST['bot_id'] ?? 'bot_tutorials' ) );
        $res    = self::handle_generate_topics( $bot_id );
        if ( ! empty( $res['success'] ) ) {
            wp_send_json_success( $res['data'] );
        }
        wp_send_json_error( $res['data'] );
    }

    public static function ajax_save_bot_settings(): void {
        check_ajax_referer( 'hs_bot_admin_nonce', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => 'Unauthorized' ), 403 );
        }
        $input = wp_unslash( $_POST );
        wp_send_json_success( self::handle_save_bot_settings( is_array( $input ) ? $input : array() ) );
    }

    public static function ajax_save_all_bots(): void {
        check_ajax_referer( 'hs_bot_admin_nonce', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => 'Unauthorized' ), 403 );
        }
        $input = wp_unslash( $_POST );
        wp_send_json_success( self::handle_save_all_bots( is_array( $input ) ? $input : array() ) );
    }

    public static function ajax_save_global_guard(): void {
        check_ajax_referer( 'hs_bot_admin_nonce', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => 'Unauthorized' ), 403 );
        }
        $input = wp_unslash( $_POST );
        wp_send_json_success( self::handle_save_global_guard( is_array( $input ) ? $input : array() ) );
    }

    public static function ajax_toggle_emergency_kill(): void {
        check_ajax_referer( 'hs_bot_admin_nonce', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => 'Unauthorized' ), 403 );
        }
        $stop = ! empty( $_POST['stop'] ) && '0' !== (string) $_POST['stop'];
        self::apply_master_automation_state( ! $stop, get_current_user_id() );
        wp_send_json_success( array( 'stopped' => $stop, 'running' => ! $stop ) );
    }

    public static function ajax_review_queue_action(): void {
        check_ajax_referer( 'hs_bot_admin_nonce', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => 'Unauthorized' ), 403 );
        }
        $post_id = (int) ( $_POST['post_id'] ?? 0 );
        $act     = sanitize_key( (string) ( $_POST['act'] ?? '' ) );
        $res     = self::handle_review_queue_action( $post_id, $act );
        if ( ! empty( $res['success'] ) ) {
            wp_send_json_success( $res['data'] );
        }
        wp_send_json_error( $res['data'] );
    }
}