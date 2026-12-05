<?php
/**
 * ApiRotationManager - Enterprise 2D (Key x Model x Task) AI Key Pool & Quota Guard
 *
 * Calibrated directly against verified Gemini Free Tier & Pay-as-you-go limits:
 * - Free Tier Active Deep Writers (20 RPD, 5 RPM, 250K TPM per Cloud Project):
 *   gemini-4-hydrogen, gemini-3.8-flash, gemini-3.6-flash, gemini-3-flash, gemini-2.5-flash
 * - Free Tier Grounded Fact Search (1.5K RPD Search Grounding):
 *   gemini-2.5-flash with google_search tool
 * - Free Tier Fast Structure/SEO Workers (500 RPD, 10-15 RPM, 250K TPM):
 *   gemini-3.5-flash-lite, gemini-3.1-flash-lite, gemini-2.5-flash-lite
 * - Free Tier Micro Workers (14.4K RPD, 30 RPM, 16K TPM):
 *   gemma-4-31b-it, gemma-4-26b-a4b-it (short prompts only)
 * - Embeddings (1K RPD, 100 RPM): gemini-embedding-2, gemini-embedding-1
 * - Billing-only models (0/0 on Free Tier): gemini-2.5-pro, gemini-3.1-pro, nano-banana/imagen
 *   -> Automatically skipped for free keys and unlocked for keys marked `billing_enabled = true`.
 *
 * Performance & Reliability:
 * - Granular 2D cooldowns (`key_id::model_id`) so 429 on one model never locks other models on the same key.
 * - Heavy options stored with `autoload = false` so public frontend TTFB stays zero-overhead.
 * - Never masks fallback boilerplate as real AI output.
 */

declare(strict_types=1);

namespace HackersShikkhok\Theme\Modules\AI;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class ApiRotationManager {

    private const OPTION_KEY_POOLS      = 'hs_ai_key_pools_v4';
    private const OPTION_ROTATION_CFG   = 'hs_ai_rotation_config_v5';
    private const OPTION_COOLDOWNS_2D   = 'hs_ai_cooldowns_2d_v5';
    private const OPTION_DAILY_QUOTA    = 'hs_ai_daily_usage_v5';
    private const OPTION_TELEMETRY      = 'hs_ai_telemetry_v4';

    public const TASK_POOLS = array(
        'deep_writer' => array(
            'gemini-4-hydrogen',
            'gemini-3.5-flash-lite',
            'gemini-3.1-flash-lite',
            'gemini-3.8-flash',
            'gemini-3.6-flash',
            'gemini-3-flash',
            'gemma-4-31b-it',
        ),
        'grounded_fact' => array(
            'gemini-3.5-flash-lite',
            'gemini-3.1-flash-lite',
            'gemini-4-hydrogen',
            'gemini-3.8-flash',
        ),
        'fast_worker' => array(
            'gemini-3.5-flash-lite',
            'gemini-3.1-flash-lite',
            'gemma-4-31b-it',
            'gemini-4-hydrogen',
            'gemini-3.8-flash',
            'gemini-3-flash',
        ),
        'micro_worker' => array(
            'gemma-4-31b-it',
            'gemma-4-26b-a4b-it',
            'gemini-3.5-flash-lite',
            'gemini-3.1-flash-lite',
        ),
        'embedding' => array(
            'gemini-embedding-001',
            'gemini-embedding-2',
        ),
        'image' => array(
            'gemini-3.1-flash-lite-image',
            'gemini-3.1-flash-image',
            'gemini-2.5-flash-image-preview',
        ),
    );

    public const BILLING_ONLY_GEMINI_MODELS = array(
        'gemini-4-neon',
        'gemini-4-carbon',
        'gemini-4-argon',
        'gemini-3.1-pro',
        'gemini-2.5-pro',
        'gemini-3.1-flash-lite-image',
        'gemini-3.1-flash-image',
        'gemini-nano-banana-2.1',
        'gemini-2.5-flash-image-preview',
    );

    public const GEMINI_MODEL_RPD_CAPS = array(
        'gemini-4-hydrogen'             => 20,
        'gemini-3.8-flash'              => 20,
        'gemini-3.6-flash'              => 20,
        'gemini-3-flash'                => 20,
        'gemini-3.5-flash-lite'         => 500,
        'gemini-3.1-flash-lite'         => 500,
        'gemma-4-31b-it'                => 14400,
        'gemma-4-26b-a4b-it'            => 14400,
        'gemini-embedding-001'          => 1000,
        'gemini-embedding-2'            => 1000,
        'gemini-4-neon'                 => 1000,
        'gemini-3.1-pro'                => 1000,
        'gemini-2.5-pro'                => 1000,
        'gemini-3.1-flash-lite-image'   => 500,
        'gemini-3.1-flash-image'        => 500,
        'gemini-2.5-flash-image-preview'=> 500,
    );

    public const MODEL_HIERARCHIES = array(
        'gemini' => array(
            'gemini-3.5-flash-lite',
            'gemini-3.1-flash-lite',
            'gemini-4-hydrogen',
            'gemini-3.8-flash',
            'gemini-3.6-flash',
            'gemini-3-flash',
            'gemma-4-31b-it',
            'gemma-4-26b-a4b-it',
        ),
        'groq' => array(
            'llama-3.1-8b-instant',
            'meta-llama/llama-4-scout-17b-16e-instruct',
            'qwen/qwen3-32b',
            'openai/gpt-oss-120b',
            'openai/gpt-oss-20b',
            'llama-3.3-70b-versatile',
            'gemma2-9b-it',
        ),
        'openai' => array(
            'gpt-4o-mini',
            'gpt-4o',
        ),
        'claude' => array(
            'claude-sonnet-4-20250514',
            'claude-3-7-sonnet-20250219',
            'claude-3-5-haiku-20241022',
        ),
        'deepseek' => array(
            'deepseek-chat',
            'deepseek-coder',
        ),
        'mistral' => array(
            'mistral-small-latest',
            'mistral-large-latest',
        ),
    );

    public const PROVIDER_PRIORITY = array( 'gemini', 'groq', 'openai', 'claude', 'deepseek', 'mistral' );

    public static function register(): void {
        add_action( 'rest_api_init', array( self::class, 'register_rest_endpoints' ) );
        add_action( 'wp_ajax_hs_save_api_keys', array( self::class, 'ajax_save_keys' ) );
        add_action( 'wp_ajax_hs_bulk_import_keys', array( self::class, 'ajax_bulk_import_keys' ) );
        add_action( 'wp_ajax_hs_import_connector_keys', array( self::class, 'ajax_import_connector_keys' ) );
        add_action( 'wp_ajax_hs_delete_api_key', array( self::class, 'ajax_delete_key' ) );
        add_action( 'wp_ajax_hs_test_api_key', array( self::class, 'ajax_test_key' ) );
        add_action( 'wp_ajax_hs_test_all_providers', array( self::class, 'ajax_test_all_providers' ) );
        add_action( 'wp_ajax_hs_test_single_key', array( self::class, 'ajax_test_single_key' ) );
        add_action( 'wp_ajax_hs_discover_models', array( self::class, 'ajax_discover_models' ) );
        add_action( 'wp_ajax_hs_reset_telemetry', array( self::class, 'ajax_reset_telemetry' ) );
        add_action( 'wp_ajax_hs_clear_cooldowns', array( self::class, 'ajax_clear_cooldowns' ) );
        add_action( 'wp_ajax_hs_save_rotation_config', array( self::class, 'ajax_save_rotation_config' ) );
    }

    public static function get_rotation_config(): array {
        $defaults = array(
            'strategy'               => 'quality_first',
            'cooldown_minutes_rpm'   => 3,
            'cooldown_minutes_rpd'   => 120,
            'max_retries_per_call'   => 40,
            'prefer_search_grounding'=> true,
            'billing_models_enabled' => false,
        );
        $cfg = get_option( self::OPTION_ROTATION_CFG, array() );
        return is_array( $cfg ) ? array_merge( $defaults, $cfg ) : $defaults;
    }

    public static function update_rotation_config( array $new_cfg ): void {
        $merged = array_merge( self::get_rotation_config(), $new_cfg );
        update_option( self::OPTION_ROTATION_CFG, $merged, false );
    }

    public static function get_key_pools(): array {
        $pools = get_option( self::OPTION_KEY_POOLS, array() );
        if ( ! is_array( $pools ) || empty( $pools ) ) {
            $pools = self::get_initial_pools();
            update_option( self::OPTION_KEY_POOLS, $pools, false );
        }
        foreach ( self::PROVIDER_PRIORITY as $prov ) {
            if ( ! isset( $pools[ $prov ] ) || ! is_array( $pools[ $prov ] ) ) {
                $pools[ $prov ] = array( 'keys' => array(), 'rate_limit_hits' => 0 );
            }
            if ( ! isset( $pools[ $prov ]['keys'] ) || ! is_array( $pools[ $prov ]['keys'] ) ) {
                $pools[ $prov ]['keys'] = array();
            }
        }

        // Sync Settings Panel, Environment & WP Connectors API keys automatically
        $master = get_option( 'hs_theme_master_settings', array() );
        $master = is_array( $master ) ? $master : array();
        $sync_candidates = array(
            'gemini' => array(
                trim( (string) ( $master['gemini_api_key'] ?? '' ) ),
                trim( (string) get_option( 'hs_gemini_api_key', '' ) ),
                trim( (string) get_option( 'connectors_ai_google_api_key', '' ) ),
                trim( (string) ( getenv( 'GEMINI_API_KEY' ) ?: ( getenv( 'HS_AI_API_KEY' ) ?: '' ) ) ),
            ),
            'openai' => array(
                trim( (string) ( $master['openai_api_key'] ?? '' ) ),
                trim( (string) get_option( 'hs_openai_api_key', '' ) ),
                trim( (string) get_option( 'connectors_ai_openai_api_key', '' ) ),
                trim( (string) ( getenv( 'OPENAI_API_KEY' ) ?: '' ) ),
            ),
            'claude' => array(
                trim( (string) ( $master['claude_api_key'] ?? '' ) ),
                trim( (string) get_option( 'hs_anthropic_api_key', '' ) ),
                trim( (string) get_option( 'connectors_ai_anthropic_api_key', '' ) ),
                trim( (string) ( getenv( 'ANTHROPIC_API_KEY' ) ?: '' ) ),
            ),
            'mistral' => array(
                trim( (string) get_option( 'connectors_ai_mistral_api_key', '' ) ),
                trim( (string) ( getenv( 'MISTRAL_API_KEY' ) ?: '' ) ),
            ),
        );

        $dirty = false;
        foreach ( $sync_candidates as $prov => $candidates ) {
            $existing_keys = array_map(
                static fn( $row ): string => trim( (string) ( $row['key'] ?? '' ) ),
                $pools[ $prov ]['keys']
            );
            foreach ( $candidates as $idx => $cand ) {
                if ( '' !== $cand && ! in_array( $cand, $existing_keys, true ) ) {
                    $existing_keys[] = $cand;
                    $pools[ $prov ]['keys'][] = array(
                        'id'              => $prov . '-key-' . wp_generate_password( 6, false, false ),
                        'key'             => $cand,
                        'label'           => 0 === $idx ? 'Settings Panel ' . strtoupper( $prov ) . ' Key' : 'Synced ' . strtoupper( $prov ) . ' Key',
                        'status'          => 'active',
                        'billing_enabled' => false,
                        'usage_count'     => 0,
                        'error_count'     => 0,
                        'cooldown_until'  => 0,
                        'last_model'      => '',
                        'last_used_at'    => 0,
                    );
                    $dirty = true;
                }
            }
        }
        if ( $dirty ) {
            update_option( self::OPTION_KEY_POOLS, $pools, false );
        }

        return $pools;
    }

    public static function import_wp_connector_keys(): int {
        $map = array(
            'gemini'  => array(
                'WP Connector Google' => trim( (string) get_option( 'connectors_ai_google_api_key', '' ) ),
                'Theme Gemini'        => trim( (string) get_option( 'hs_gemini_api_key', '' ) ),
            ),
            'openai'  => array(
                'WP Connector OpenAI' => trim( (string) get_option( 'connectors_ai_openai_api_key', '' ) ),
                'Theme OpenAI'        => trim( (string) get_option( 'hs_openai_api_key', '' ) ),
            ),
            'claude'  => array(
                'WP Connector Anthropic' => trim( (string) get_option( 'connectors_ai_anthropic_api_key', '' ) ),
                'Theme Claude'           => trim( (string) get_option( 'hs_anthropic_api_key', '' ) ),
            ),
            'mistral' => array(
                'WP Connector Mistral' => trim( (string) get_option( 'connectors_ai_mistral_api_key', '' ) ),
            ),
        );
        $added = 0;
        $pools = self::get_key_pools();
        foreach ( $map as $prov => $entries ) {
            $existing = array_map( static fn( $r ): string => trim( (string) ( $r['key'] ?? '' ) ), $pools[ $prov ]['keys'] ?? array() );
            foreach ( $entries as $lbl => $val ) {
                if ( '' !== $val && ! in_array( $val, $existing, true ) ) {
                    $existing[] = $val;
                    $pools[ $prov ]['keys'][] = array(
                        'id'              => $prov . '-key-' . wp_generate_password( 6, false, false ),
                        'key'             => $val,
                        'label'           => $lbl,
                        'status'          => 'active',
                        'billing_enabled' => false,
                        'usage_count'     => 0,
                        'error_count'     => 0,
                        'cooldown_until'  => 0,
                        'last_model'      => '',
                        'last_used_at'    => 0,
                    );
                    $added++;
                }
            }
        }
        if ( $added > 0 ) {
            update_option( self::OPTION_KEY_POOLS, $pools, false );
        }
        return $added;
    }

    public static function clear_all_cooldowns(): void {
        delete_option( self::OPTION_COOLDOWNS_2D );
        $pools = get_option( self::OPTION_KEY_POOLS, array() );
        if ( is_array( $pools ) ) {
            foreach ( $pools as $prov => $pdata ) {
                if ( ! empty( $pdata['keys'] ) && is_array( $pdata['keys'] ) ) {
                    foreach ( $pools[ $prov ]['keys'] as &$k ) {
                        $k['cooldown_until'] = 0;
                        $k['health']         = 'ok';
                        $k['last_error']     = '';
                        if ( 'cooling_down' === ( $k['status'] ?? '' ) ) {
                            $k['status'] = 'active';
                        }
                    }
                }
            }
            update_option( self::OPTION_KEY_POOLS, $pools, false );
        }
    }

    public static function detect_provider_from_key( string $api_key ): string {
        $k = trim( $api_key );
        if ( str_starts_with( $k, 'AIza' ) || str_starts_with( $k, 'AQ.' ) ) {
            return 'gemini';
        }
        if ( str_starts_with( $k, 'gsk_' ) ) {
            return 'groq';
        }
        if ( str_starts_with( $k, 'sk-ant-' ) ) {
            return 'claude';
        }
        if ( str_starts_with( $k, 'sk-' ) ) {
            return 'openai';
        }
        return 'gemini';
    }

    /**
     * Discover live runnable models for an API key (cached 30 minutes) so deprecated/unavailable models never fail with 404.
     *
     * @return array<int,string>
     */
    public static function discover_models_for_key( string $provider, string $api_key, bool $force_refresh = false ): array {
        $api_key = trim( $api_key );
        if ( '' === $api_key ) {
            return array();
        }

        $cache_key = 'hs_ai_disc_' . $provider . '_' . substr( md5( $api_key ), 0, 10 );
        if ( ! $force_refresh ) {
            $cached = get_transient( $cache_key );
            if ( is_array( $cached ) ) {
                return $cached;
            }
        }

        $discovered = array();
        if ( 'gemini' === $provider && ! str_starts_with( $api_key, 'AQ.' ) ) {
            $resp = wp_remote_get( 'https://generativelanguage.googleapis.com/v1beta/models?pageSize=100', array(
                'headers' => array( 'x-goog-api-key' => $api_key ),
                'timeout' => 10,
            ) );
            if ( ! is_wp_error( $resp ) && 200 === (int) wp_remote_retrieve_response_code( $resp ) ) {
                $json = json_decode( (string) wp_remote_retrieve_body( $resp ), true );
                foreach ( (array) ( $json['models'] ?? array() ) as $m ) {
                    $methods = (array) ( $m['supportedGenerationMethods'] ?? array() );
                    if ( ! in_array( 'generateContent', $methods, true ) ) {
                        continue;
                    }
                    $slug = preg_replace( '#^models/#', '', (string) ( $m['name'] ?? '' ) );
                    if ( '' !== $slug && ! str_contains( $slug, 'tts' ) && ! str_contains( $slug, 'live' ) && ! str_contains( $slug, 'native-audio' ) && ! str_contains( $slug, 'image' ) && ! str_contains( $slug, 'robotics' ) ) {
                        $discovered[] = $slug;
                    }
                }
            }
        } elseif ( 'groq' === $provider ) {
            $resp = wp_remote_get( 'https://api.groq.com/openai/v1/models', array(
                'headers' => array( 'Authorization' => 'Bearer ' . $api_key ),
                'timeout' => 10,
            ) );
            if ( ! is_wp_error( $resp ) && 200 === (int) wp_remote_retrieve_response_code( $resp ) ) {
                $json = json_decode( (string) wp_remote_retrieve_body( $resp ), true );
                foreach ( (array) ( $json['data'] ?? array() ) as $m ) {
                    $id = (string) ( $m['id'] ?? '' );
                    if ( '' !== $id && ! str_contains( $id, 'whisper' ) && ! str_contains( $id, 'guard' ) && ! str_contains( $id, 'tts' ) && ! str_contains( $id, 'prompt' ) ) {
                        $discovered[] = $id;
                    }
                }
            }
        }

        $discovered = array_values( array_unique( $discovered ) );
        set_transient( $cache_key, $discovered, empty( $discovered ) ? 180 : 1800 );
        return $discovered;
    }

    public static function discover_all_pool_models(): array {
        $pools   = self::get_key_pools();
        $summary = array();
        foreach ( array( 'gemini', 'groq' ) as $prov ) {
            $models = array();
            foreach ( (array) ( $pools[ $prov ]['keys'] ?? array() ) as $k ) {
                $raw = trim( (string) ( $k['key'] ?? '' ) );
                if ( '' === $raw ) {
                    continue;
                }
                if ( 'gemini' === $prov && str_starts_with( $raw, 'AQ.' ) ) {
                    continue;
                }
                $found  = self::discover_models_for_key( $prov, $raw, true );
                $models = array_values( array_unique( array_merge( $models, $found ) ) );
                if ( ! empty( $models ) ) {
                    break;
                }
            }
            $summary[ $prov ] = $models;
        }
        return $summary;
    }

    public static function upsert_key_into_pool( string $provider, string $key, string $label = '' ): void {
        $key = trim( $key );
        if ( '' === $key || ! in_array( $provider, self::PROVIDER_PRIORITY, true ) ) {
            return;
        }
        $pools = self::get_key_pools();
        foreach ( $pools[ $provider ]['keys'] as $row ) {
            if ( trim( (string) ( $row['key'] ?? '' ) ) === $key ) {
                return;
            }
        }
        $pools[ $provider ]['keys'][] = array(
            'id'              => $provider . '-key-' . wp_generate_password( 6, false, false ),
            'key'             => $key,
            'label'           => '' !== $label ? $label : 'Settings ' . strtoupper( $provider ) . ' Key',
            'status'          => 'active',
            'billing_enabled' => false,
            'usage_count'     => 0,
            'error_count'     => 0,
            'cooldown_until'  => 0,
            'last_model'      => '',
            'last_used_at'    => 0,
        );
        update_option( self::OPTION_KEY_POOLS, $pools, false );
    }

    public static function count_total_active_keys(): int {
        $pools = self::get_key_pools();
        $total = 0;
        foreach ( $pools as $p_data ) {
            foreach ( (array) ( $p_data['keys'] ?? array() ) as $k ) {
                if ( '' !== trim( (string) ( $k['key'] ?? '' ) ) && ( $k['status'] ?? 'active' ) !== 'disabled' ) {
                    $total++;
                }
            }
        }
        return $total;
    }

    private static function get_initial_pools(): array {
        $master     = get_option( 'hs_theme_master_settings', array() );
        $master     = is_array( $master ) ? $master : array();
        $gemini_env = getenv( 'GEMINI_API_KEY' ) ?: getenv( 'HS_AI_API_KEY' ) ?: (string) get_option( 'hs_gemini_api_key', '' ) ?: (string) ( $master['gemini_api_key'] ?? '' );
        $openai_env = getenv( 'OPENAI_API_KEY' ) ?: (string) get_option( 'hs_openai_api_key', '' ) ?: (string) ( $master['openai_api_key'] ?? '' );
        $claude_env = getenv( 'ANTHROPIC_API_KEY' ) ?: (string) get_option( 'hs_anthropic_api_key', '' ) ?: (string) ( $master['claude_api_key'] ?? '' );

        $make_entry = static function ( string $id, string $key, string $label ): array {
            return array(
                'id'              => $id,
                'key'             => $key,
                'label'           => $label,
                'status'          => 'active',
                'billing_enabled' => false,
                'usage_count'     => 0,
                'error_count'     => 0,
                'cooldown_until'  => 0,
                'last_model'      => '',
                'last_used_at'    => 0,
            );
        };

        return array(
            'gemini'   => array(
                'keys'            => ! empty( $gemini_env ) ? array( $make_entry( 'gemini-key-1', trim( $gemini_env ), 'Primary Gemini Key #1' ) ) : array(),
                'rate_limit_hits' => 0,
            ),
            'groq'     => array( 'keys' => array(), 'rate_limit_hits' => 0 ),
            'openai'   => array(
                'keys'            => ! empty( $openai_env ) ? array( $make_entry( 'openai-key-1', trim( $openai_env ), 'Primary OpenAI Key' ) ) : array(),
                'rate_limit_hits' => 0,
            ),
            'claude'   => array(
                'keys'            => ! empty( $claude_env ) ? array( $make_entry( 'claude-key-1', trim( $claude_env ), 'Primary Claude Key' ) ) : array(),
                'rate_limit_hits' => 0,
            ),
            'deepseek' => array( 'keys' => array(), 'rate_limit_hits' => 0 ),
            'mistral'  => array( 'keys' => array(), 'rate_limit_hits' => 0 ),
        );
    }

    /**
     * Execute an AI request using true 2D (Key x Model x Task) rotation.
     *
     * Options supported:
     * - task: 'deep_writer' | 'grounded_fact' | 'fast_worker' | 'micro_worker' | 'embedding' | 'image'
     * - search_grounding: bool (enables google_search tool for Gemini 2.5 Flash)
     * - temperature: float
     * - max_tokens: int
     * - system_instruction: string
     * - response_mime_type: string (e.g. 'application/json')
     * - allow_local_fallback: bool (default false for Autopilot safety)
     */
    public static function execute_with_failover( string $prompt, array $options = array() ): array {
        $task                 = (string) ( $options['task'] ?? 'deep_writer' );
        $allow_local_fallback = (bool) ( $options['allow_local_fallback'] ?? false );
        $cfg                  = self::get_rotation_config();
        $strategy             = (string) ( $options['strategy'] ?? $cfg['strategy'] );
        $pools                = self::get_key_pools();
        $telemetry            = self::get_telemetry();
        $telemetry['total_requests']++;

        $start_time  = microtime( true );
        $audit_trail = array();
        $attempts    = 0;
        $max_tries   = max( 35, (int) $cfg['max_retries_per_call'] );
        $max_elapsed = (float) ( $options['max_elapsed'] ?? 55.0 );

        // 0. Per-Bot Dedicated Key / Preferred Pool Key Execution Path
        $dedicated_key      = trim( (string) ( $options['dedicated_key'] ?? '' ) );
        $dedicated_label    = (string) ( $options['dedicated_label'] ?? 'Dedicated Bot Key' );
        $dedicated_provider = sanitize_key( (string) ( $options['dedicated_provider'] ?? 'auto' ) );
        $preferred_model    = trim( (string) ( $options['preferred_model'] ?? 'auto' ) );
        $fallback_to_pool   = ! array_key_exists( 'fallback_to_pool', $options ) || ! empty( $options['fallback_to_pool'] );

        // Resolve pool_key_id if a bot is pinned to a specific pool key
        if ( '' === $dedicated_key && ! empty( $options['pool_key_id'] ) ) {
            $target_kid = sanitize_text_field( (string) $options['pool_key_id'] );
            foreach ( self::PROVIDER_PRIORITY as $p_scan ) {
                foreach ( (array) ( $pools[ $p_scan ]['keys'] ?? array() ) as $krow ) {
                    if ( (string) ( $krow['id'] ?? '' ) === $target_kid && '' !== trim( (string) ( $krow['key'] ?? '' ) ) ) {
                        $dedicated_key      = trim( (string) $krow['key'] );
                        $dedicated_provider = $p_scan;
                        $dedicated_label    = (string) ( $krow['label'] ?? 'Selected Pool Key' );
                        break 2;
                    }
                }
            }
        }

        if ( '' !== $dedicated_key && ! in_array( $task, array( 'embedding', 'image' ), true ) ) {
            $d_prov = ( '' === $dedicated_provider || 'auto' === $dedicated_provider )
                ? self::detect_provider_from_key( $dedicated_key )
                : $dedicated_provider;
            $d_models = self::resolve_models_for_provider_and_task( $d_prov, $task, $cfg, $prompt, $dedicated_key );
            if ( '' !== $preferred_model && 'auto' !== $preferred_model ) {
                array_unshift( $d_models, $preferred_model );
                $d_models = array_values( array_unique( $d_models ) );
            }
            $d_key_id = 'botkey_' . substr( md5( $dedicated_key ), 0, 8 );
            $d_tries  = 0;
            foreach ( $d_models as $d_model ) {
                if ( $d_tries >= 4 || ( microtime( true ) - $start_time ) >= $max_elapsed ) {
                    break;
                }
                if ( self::is_pair_blocked( $d_prov, $d_key_id, $d_model ) ) {
                    continue;
                }
                $attempts++;
                $d_tries++;
                $audit_trail[] = sprintf( 'Try #%d [Dedicated]: [%s / %s] via [%s]', $attempts, $d_prov, $d_model, $dedicated_label );
                $res = self::dispatch_http_request( $d_prov, $d_model, $dedicated_key, $prompt, $options );
                if ( ! empty( $res['success'] ) ) {
                    $telemetry['successful_requests']++;
                    $telemetry['provider_stats'][ $d_prov ] = ( $telemetry['provider_stats'][ $d_prov ] ?? 0 ) + 1;
                    self::update_telemetry( $telemetry );
                    return array(
                        'success'      => true,
                        'is_fallback'  => false,
                        'provider'     => $d_prov,
                        'model'        => $d_model,
                        'key_label'    => $dedicated_label,
                        'content'      => $res['content'] ?? '',
                        'vector'       => $res['vector'] ?? array(),
                        'image_b64'    => $res['image_b64'] ?? '',
                        'mime_type'    => $res['mime_type'] ?? '',
                        'grounding'    => $res['grounding'] ?? array(),
                        'audit_trail'  => $audit_trail,
                        'duration_ms'  => (int) round( ( microtime( true ) - $start_time ) * 1000 ),
                    );
                }
                $hcode = (int) ( $res['http_code'] ?? 0 );
                $emsg  = (string) ( $res['error_msg'] ?? '' );
                if ( 429 === $hcode || ! empty( $res['is_quota_error'] ) ) {
                    self::set_pair_cooldown( $d_prov, $d_key_id, $d_model, (int) $cfg['cooldown_minutes_rpm'], false, true, $emsg );
                    $audit_trail[] = sprintf( 'Dedicated key quota/billing (%d): %s', $hcode, substr( $emsg, 0, 90 ) );
                } elseif ( 401 === $hcode || 403 === $hcode || 402 === $hcode ) {
                    self::set_pair_cooldown( $d_prov, $d_key_id, $d_model, 360, true, false, $emsg );
                    $audit_trail[] = sprintf( 'Dedicated key auth/plan error (%d): %s', $hcode, substr( $emsg, 0, 90 ) );
                    break;
                } else {
                    self::set_pair_cooldown( $d_prov, $d_key_id, $d_model, 60, false, false, $emsg );
                    $audit_trail[] = sprintf( 'Dedicated model [%s] rejected (%d): %s', $d_model, $hcode, substr( $emsg, 0, 80 ) );
                }
            }
            if ( ! $fallback_to_pool ) {
                self::update_telemetry( $telemetry );
                return array(
                    'success'     => false,
                    'is_fallback' => true,
                    'provider'    => $d_prov,
                    'model'       => 'dedicated_failed',
                    'content'     => '',
                    'error'       => 'Dedicated Bot API key did not respond (Shared Pool fallback is OFF for this bot).',
                    'audit_trail' => $audit_trail,
                    'duration_ms' => (int) round( ( microtime( true ) - $start_time ) * 1000 ),
                );
            }
        }

        // 1. Shared Multi-Provider 2D Failover Pool
        foreach ( self::PROVIDER_PRIORITY as $provider ) {
            if ( ( microtime( true ) - $start_time ) >= $max_elapsed ) {
                $audit_trail[] = 'Stopped failover early to prevent PHP timeout.';
                break;
            }

            $keys = $pools[ $provider ]['keys'] ?? array();
            if ( empty( $keys ) ) {
                continue;
            }

            if ( in_array( $task, array( 'embedding', 'image' ), true ) && 'gemini' !== $provider ) {
                continue;
            }

            $sample_key = trim( (string) ( $keys[0]['key'] ?? '' ) );
            $models     = self::resolve_models_for_provider_and_task( $provider, $task, $cfg, $prompt, $sample_key );
            if ( '' !== $preferred_model && 'auto' !== $preferred_model && in_array( $preferred_model, self::MODEL_HIERARCHIES[ $provider ] ?? array(), true ) ) {
                array_unshift( $models, $preferred_model );
                $models = array_values( array_unique( $models ) );
            }
            if ( empty( $models ) ) {
                continue;
            }

            $pairs         = self::build_2d_execution_matrix( $provider, $keys, $models, $strategy, $task, $cfg );
            $prov_attempts = 0;
            $prov_cap      = ( 'gemini' === $provider ) ? ( 'embedding' === $task ? 4 : 12 ) : 6;

            foreach ( $pairs as $pair ) {
                if ( $attempts >= $max_tries ) {
                    $audit_trail[] = 'Reached global failover cap (' . $max_tries . ').';
                    break 2;
                }
                if ( $prov_attempts >= $prov_cap ) {
                    $audit_trail[] = sprintf( 'Provider [%s] cap (%d tries) reached — cascading to next provider.', $provider, $prov_cap );
                    break;
                }
                if ( ( microtime( true ) - $start_time ) >= $max_elapsed ) {
                    $audit_trail[] = 'Reached time budget (' . (int) $max_elapsed . 's).';
                    break 2;
                }

                $key_entry = $pair['key'];
                $model     = $pair['model'];
                $key_id    = (string) $key_entry['id'];
                $api_key   = trim( (string) $key_entry['key'] );

                if ( '' === $api_key ) {
                    continue;
                }

                // Skip 2D bucket if cooling down or daily RPD exhausted
                if ( self::is_pair_blocked( $provider, $key_id, $model ) ) {
                    continue;
                }

                $attempts++;
                $prov_attempts++;
                $audit_trail[] = sprintf( 'Try #%d: [%s / %s] via key [%s]', $attempts, $provider, $model, $key_entry['label'] );

                if ( 'embedding' === $task && 'gemini' === $provider ) {
                    $res = self::call_gemini_embedding( $api_key, $model, $prompt );
                } elseif ( 'image' === $task && 'gemini' === $provider ) {
                    $res = self::call_gemini_image( $api_key, $model, $prompt );
                } else {
                    $res = self::dispatch_http_request( $provider, $model, $api_key, $prompt, $options );
                }

                if ( ! empty( $res['success'] ) ) {
                    self::record_pair_success( $provider, $key_id, $model );
                    $telemetry['successful_requests']++;
                    $telemetry['provider_stats'][ $provider ] = ( $telemetry['provider_stats'][ $provider ] ?? 0 ) + 1;
                    self::update_telemetry( $telemetry );

                    return array(
                        'success'      => true,
                        'is_fallback'  => false,
                        'provider'     => $provider,
                        'model'        => $model,
                        'key_label'    => $key_entry['label'],
                        'content'      => $res['content'] ?? '',
                        'vector'       => $res['vector'] ?? array(),
                        'image_b64'    => $res['image_b64'] ?? '',
                        'mime_type'    => $res['mime_type'] ?? '',
                        'grounding'    => $res['grounding'] ?? array(),
                        'audit_trail'  => $audit_trail,
                        'duration_ms'  => (int) round( ( microtime( true ) - $start_time ) * 1000 ),
                    );
                }

                $http_code = (int) ( $res['http_code'] ?? 0 );
                $err_msg   = (string) ( $res['error_msg'] ?? '' );

                // Permanent billing / subscription / plan errors -> cool key 12h & tag 'no_billing'
                $is_billing_dead = ( 402 === $http_code )
                    || stripos( $err_msg, 'no credits' ) !== false
                    || stripos( $err_msg, 'credit balance' ) !== false
                    || stripos( $err_msg, 'need a subscription' ) !== false
                    || stripos( $err_msg, 'insufficient_quota' ) !== false
                    || stripos( $err_msg, 'billing' ) !== false;

                if ( $is_billing_dead ) {
                    self::set_pair_cooldown( $provider, $key_id, $model, 720, true, false, $err_msg, 'no_billing' );
                    $audit_trail[] = sprintf( 'Key [%s] billing/credits exhausted (%d: %s). Cooled 12h.', $key_entry['label'], $http_code, substr( $err_msg, 0, 80 ) );
                    continue;
                }

                // Auth / invalid key error -> cool down key 6 hours
                if ( 401 === $http_code || 403 === $http_code || ( 400 === $http_code && stripos( $err_msg, 'API_KEY_INVALID' ) !== false ) ) {
                    self::set_pair_cooldown( $provider, $key_id, $model, 360, true, false, $err_msg, 'invalid' );
                    $audit_trail[] = sprintf( 'Key [%s] auth error (%d: %s). Cooled 6h.', $key_entry['label'], $http_code, substr( $err_msg, 0, 80 ) );
                    continue;
                }

                // Quota / Rate limit (429 / quota / resource exhausted)
                if ( 429 === $http_code || ! empty( $res['is_quota_error'] ) ) {
                    $is_daily = stripos( $err_msg, 'day' ) !== false || stripos( $err_msg, 'RPD' ) !== false || stripos( $err_msg, 'limit: 0' ) !== false;
                    $cool_min = $is_daily ? (int) $cfg['cooldown_minutes_rpd'] : (int) $cfg['cooldown_minutes_rpm'];
                    self::set_pair_cooldown( $provider, $key_id, $model, $cool_min, false, true, $err_msg, 'cooling' );
                    $telemetry['rate_limit_hits']++;
                    $audit_trail[] = sprintf(
                        '429 Quota hit on [%s :: %s]. Cooldown %dm for this slot.',
                        $key_entry['label'],
                        $model,
                        $cool_min
                    );
                    continue;
                }

                // Model-not-found / unsupported (404 / 400) -> cool down this model slot for 60m
                if ( 404 === $http_code || 400 === $http_code ) {
                    self::set_pair_cooldown( $provider, $key_id, $model, 60, false, false, $err_msg, 'ok' );
                    $telemetry['model_failovers']++;
                    $audit_trail[] = sprintf( 'Model [%s] rejected (%d: %s). Rotating next.', $model, $http_code, substr( $err_msg, 0, 90 ) );
                    continue;
                }

                // Transient 5xx / timeout -> short 2m cooldown on this slot and rotate
                self::set_pair_cooldown( $provider, $key_id, $model, 2, false, false, $err_msg, 'ok' );
                self::record_key_error( $provider, $key_id );
                $telemetry['model_failovers']++;
                $audit_trail[] = sprintf( 'Transient error (%d): %s. Rotating.', $http_code, substr( $err_msg, 0, 90 ) );
            }
        }

        self::update_telemetry( $telemetry );

        if ( $allow_local_fallback ) {
            $telemetry['local_fallbacks']++;
            self::update_telemetry( $telemetry );
            return array(
                'success'     => true,
                'is_fallback' => true,
                'provider'    => 'local-deterministic',
                'model'       => 'hs-cyber-engine-v5',
                'content'     => '',
                'audit_trail' => $audit_trail,
                'duration_ms' => (int) round( ( microtime( true ) - $start_time ) * 1000 ),
            );
        }

        return array(
            'success'     => false,
            'is_fallback' => true,
            'provider'    => 'none',
            'model'       => 'exhausted',
            'content'     => '',
            'error'       => 'All configured API keys and models are currently cooling down or exhausted.',
            'audit_trail' => $audit_trail,
            'duration_ms' => (int) round( ( microtime( true ) - $start_time ) * 1000 ),
        );
    }

    private static function resolve_models_for_provider_and_task( string $provider, string $task, array $cfg, string $prompt, string $sample_key = '' ): array {
        if ( 'gemini' !== $provider ) {
            $base = self::MODEL_HIERARCHIES[ $provider ] ?? array();
            if ( 'groq' === $provider && '' !== $sample_key ) {
                $live = self::discover_models_for_key( 'groq', $sample_key, false );
                if ( ! empty( $live ) ) {
                    $preferred = array_values( array_intersect( $base, $live ) );
                    $rest      = array_values( array_diff( $live, $preferred ) );
                    return array_values( array_unique( array_merge( $preferred, $rest, $base ) ) );
                }
            }
            return $base;
        }

        $models = self::TASK_POOLS[ $task ] ?? self::TASK_POOLS['deep_writer'];

        // Respect Gemma 4 16K TPM cap: if prompt is long (>18,000 chars), exclude Gemma models cleanly
        if ( in_array( $task, array( 'micro_worker', 'deep_writer', 'fast_worker' ), true ) && strlen( $prompt ) > 18000 ) {
            $models = array_values( array_filter( $models, static fn( string $m ): bool => ! str_starts_with( $m, 'gemma-' ) ) );
        }

        // Prepend Pro tier only if global billing toggle is explicitly enabled
        if ( ! empty( $cfg['billing_models_enabled'] ) && 'deep_writer' === $task ) {
            array_unshift( $models, 'gemini-4-neon', 'gemini-3.1-pro' );
        }

        // Boost models confirmed live via Gemini API discovery if available (non-blocking)
        if ( '' !== $sample_key && ! in_array( $task, array( 'embedding', 'image' ), true ) ) {
            $live = self::discover_models_for_key( 'gemini', $sample_key, false );
            if ( ! empty( $live ) ) {
                $known_live = array_values( array_intersect( $models, $live ) );
                $extra_live = array_values( array_filter( $live, static function ( string $slug ): bool {
                    return str_contains( $slug, 'flash' ) || str_contains( $slug, 'hydrogen' ) || str_starts_with( $slug, 'gemma-4-' );
                } ) );
                $models = array_merge( $known_live, $models, $extra_live );
            }
        }

        return array_values( array_unique( $models ) );
    }

    private static function build_2d_execution_matrix( string $provider, array $keys, array $models, string $strategy, string $task, array $cfg ): array {
        // Filter active keys and sort least-recently-used first for even load balancing
        $active_keys = array_values( array_filter( $keys, static fn( array $k ): bool => ( $k['status'] ?? 'active' ) !== 'disabled' ) );
        usort( $active_keys, static function ( array $a, array $b ): int {
            return ( (int) ( $a['last_used_at'] ?? 0 ) ) <=> ( (int) ( $b['last_used_at'] ?? 0 ) );
        } );

        $pairs = array();
        if ( 'key_first' === $strategy ) {
            foreach ( $active_keys as $k ) {
                foreach ( $models as $m ) {
                    if ( self::key_allows_model( $provider, $k, $m, $cfg ) ) {
                        $pairs[] = array( 'key' => $k, 'model' => $m );
                    }
                }
            }
        } else {
            // Default: quality_first (Try best model across ALL keys 1..10, then cascade to next model)
            foreach ( $models as $m ) {
                foreach ( $active_keys as $k ) {
                    if ( self::key_allows_model( $provider, $k, $m, $cfg ) ) {
                        $pairs[] = array( 'key' => $k, 'model' => $m );
                    }
                }
            }
        }

        return $pairs;
    }

    private static function key_allows_model( string $provider, array $key_entry, string $model, array $cfg ): bool {
        if ( 'gemini' !== $provider ) {
            return true;
        }
        $key_val = trim( (string) ( $key_entry['key'] ?? '' ) );
        if ( str_starts_with( $key_val, 'AQ.' ) && str_starts_with( $model, 'gemma-' ) ) {
            // Vertex AI Express Mode (/publishers/google/models) does not host Gemma models
            return false;
        }
        if ( in_array( $model, self::BILLING_ONLY_GEMINI_MODELS, true ) ) {
            return ! empty( $key_entry['billing_enabled'] ) || ! empty( $cfg['billing_models_enabled'] );
        }
        return true;
    }

    private static function get_2d_cooldowns(): array {
        $data = get_option( self::OPTION_COOLDOWNS_2D, array() );
        return is_array( $data ) ? $data : array();
    }

    public static function get_daily_usage(): array {
        $today = gmdate( 'Y-m-d' );
        $data  = get_option( self::OPTION_DAILY_QUOTA, array() );
        if ( ! is_array( $data ) || ( $data['date'] ?? '' ) !== $today ) {
            return array( 'date' => $today, 'counts' => array() );
        }
        return $data;
    }

    private static function bucket_key( string $provider, string $key_id, string $model ): string {
        return $provider . '::' . $key_id . '::' . $model;
    }

    public static function is_pair_blocked( string $provider, string $key_id, string $model ): bool {
        $bucket    = self::bucket_key( $provider, $key_id, $model );
        $cooldowns = self::get_2d_cooldowns();
        if ( ! empty( $cooldowns[ $bucket ] ) && (int) $cooldowns[ $bucket ] > time() ) {
            return true;
        }

        // Check soft RPD ledger for Gemini free-tier models (leave safety guard)
        if ( 'gemini' === $provider && isset( self::GEMINI_MODEL_RPD_CAPS[ $model ] ) ) {
            $usage = self::get_daily_usage();
            $used  = (int) ( $usage['counts'][ $bucket ] ?? 0 );
            if ( $used >= (int) self::GEMINI_MODEL_RPD_CAPS[ $model ] ) {
                return true;
            }
        }

        return false;
    }

    private static function set_pair_cooldown( string $provider, string $key_id, string $model, int $minutes, bool $entire_key = false, bool $is_quota = false, string $err_msg = '', string $health = '' ): void {
        $cooldowns = self::get_2d_cooldowns();
        $until     = time() + ( max( 1, $minutes ) * 60 );
        $now       = time();

        // Garbage-collect expired cooldowns
        foreach ( $cooldowns as $b => $ts ) {
            if ( (int) $ts <= $now ) {
                unset( $cooldowns[ $b ] );
            }
        }

        if ( $entire_key ) {
            $models = self::MODEL_HIERARCHIES[ $provider ] ?? array( $model );
            if ( 'gemini' === $provider ) {
                foreach ( self::TASK_POOLS as $tp_models ) {
                    $models = array_merge( $models, $tp_models );
                }
                $models = array_values( array_unique( $models ) );
            }
            foreach ( $models as $m ) {
                $cooldowns[ self::bucket_key( $provider, $key_id, $m ) ] = $until;
            }
        } else {
            $cooldowns[ self::bucket_key( $provider, $key_id, $model ) ] = $until;
        }

        update_option( self::OPTION_COOLDOWNS_2D, $cooldowns, false );

        $pools = self::get_key_pools();
        if ( isset( $pools[ $provider ] ) ) {
            if ( $is_quota ) {
                $pools[ $provider ]['rate_limit_hits'] = (int) ( $pools[ $provider ]['rate_limit_hits'] ?? 0 ) + 1;
            }
            foreach ( $pools[ $provider ]['keys'] as &$k ) {
                if ( $k['id'] === $key_id ) {
                    $k['error_count'] = (int) ( $k['error_count'] ?? 0 ) + 1;
                    if ( '' !== $health ) {
                        $k['health'] = $health;
                    }
                    if ( '' !== $err_msg ) {
                        $k['last_error'] = substr( sanitize_text_field( $err_msg ), 0, 140 );
                    }
                    break;
                }
            }
            update_option( self::OPTION_KEY_POOLS, $pools, false );
        }
    }

    private static function record_pair_success( string $provider, string $key_id, string $model ): void {
        $usage  = self::get_daily_usage();
        $bucket = self::bucket_key( $provider, $key_id, $model );
        $usage['counts'][ $bucket ] = (int) ( $usage['counts'][ $bucket ] ?? 0 ) + 1;
        update_option( self::OPTION_DAILY_QUOTA, $usage, false );

        $pools = self::get_key_pools();
        if ( isset( $pools[ $provider ]['keys'] ) ) {
            foreach ( $pools[ $provider ]['keys'] as &$k ) {
                if ( $k['id'] === $key_id ) {
                    $k['status']       = 'active';
                    $k['health']       = 'ok';
                    $k['last_error']   = '';
                    $k['usage_count']  = (int) ( $k['usage_count'] ?? 0 ) + 1;
                    $k['last_model']   = $model;
                    $k['last_used_at'] = time();
                    break;
                }
            }
            update_option( self::OPTION_KEY_POOLS, $pools, false );
        }
    }

    private static function record_key_error( string $provider, string $key_id ): void {
        $pools = self::get_key_pools();
        if ( isset( $pools[ $provider ]['keys'] ) ) {
            foreach ( $pools[ $provider ]['keys'] as &$k ) {
                if ( $k['id'] === $key_id ) {
                    $k['error_count'] = (int) ( $k['error_count'] ?? 0 ) + 1;
                    break;
                }
            }
            update_option( self::OPTION_KEY_POOLS, $pools, false );
        }
    }

    private static function dispatch_http_request( string $provider, string $model, string $api_key, string $prompt, array $options ): array {
        switch ( $provider ) {
            case 'gemini':
                return self::call_gemini( $api_key, $model, $prompt, $options );
            case 'openai':
                return self::call_openai( $api_key, $model, $prompt, $options );
            case 'claude':
                return self::call_claude( $api_key, $model, $prompt, $options );
            case 'groq':
                return self::call_groq( $api_key, $model, $prompt, $options );
            case 'deepseek':
                return self::call_deepseek( $api_key, $model, $prompt, $options );
            case 'mistral':
                return self::call_mistral( $api_key, $model, $prompt, $options );
            default:
                return array( 'success' => false, 'http_code' => 400, 'error_msg' => 'Unsupported provider', 'is_quota_error' => false );
        }
    }

    private static function call_gemini( string $api_key, string $model, string $prompt, array $options ): array {
        $is_aq_key = str_starts_with( $api_key, 'AQ.' );
        $temp      = isset( $options['temperature'] ) ? (float) $options['temperature'] : 0.65;
        $max_tok   = isset( $options['max_tokens'] ) ? (int) $options['max_tokens'] : 7168;
        $timeout   = isset( $options['timeout'] ) ? (int) $options['timeout'] : 55;

        $payload = array(
            'contents'         => array(
                array(
                    'role'  => 'user',
                    'parts' => array( array( 'text' => $prompt ) ),
                ),
            ),
            'generationConfig' => array(
                'temperature'     => $temp,
                'maxOutputTokens' => $max_tok,
            ),
        );

        if ( ! empty( $options['system_instruction'] ) && ! str_starts_with( $model, 'gemma-' ) ) {
            $payload['systemInstruction'] = array(
                'parts' => array( array( 'text' => (string) $options['system_instruction'] ) ),
            );
        }

        if ( ! empty( $options['response_mime_type'] ) && empty( $options['search_grounding'] ) && ! str_starts_with( $model, 'gemma-' ) ) {
            $payload['generationConfig']['responseMimeType'] = (string) $options['response_mime_type'];
        }

        // Enable Google Search Grounding when explicitly requested on non-AQ Gemini keys
        if ( ! empty( $options['search_grounding'] ) && ! $is_aq_key && ! str_starts_with( $model, 'gemma-' ) ) {
            $payload['tools'] = array(
                array( 'google_search' => new \stdClass() ),
            );
        }

        $vertex_url = 'https://aiplatform.googleapis.com/v1/publishers/google/models/' . rawurlencode( $model ) . ':generateContent';
        $studio_url = 'https://generativelanguage.googleapis.com/v1beta/models/' . rawurlencode( $model ) . ':generateContent';

        // AQ. keys belong to Google Cloud / Vertex AI Express Mode -> try Vertex endpoint FIRST, AI Studio SECOND
        $endpoints = $is_aq_key ? array( $vertex_url, $studio_url ) : array( $studio_url );

        $last_result = array(
            'success'        => false,
            'http_code'      => 500,
            'error_msg'      => 'Gemini API Error',
            'is_quota_error' => false,
        );

        foreach ( $endpoints as $idx => $url ) {
            $attempts_for_url = array( $payload );
            // If payload uses tools/responseMimeType, prepare a clean fallback payload in case Vertex Express returns 400
            if ( ! empty( $payload['tools'] ) || ! empty( $payload['generationConfig']['responseMimeType'] ) ) {
                $clean_payload = $payload;
                unset( $clean_payload['tools'], $clean_payload['generationConfig']['responseMimeType'] );
                $attempts_for_url[] = $clean_payload;
            }

            $stop_all = false;
            foreach ( $attempts_for_url as $p_idx => $req_payload ) {
                $response = wp_remote_post( $url, array(
                    'headers' => array(
                        'Content-Type'   => 'application/json',
                        'x-goog-api-key' => $api_key,
                    ),
                    'body'    => wp_json_encode( $req_payload ),
                    'timeout' => $timeout,
                ) );

                if ( is_wp_error( $response ) ) {
                    $last_result = array(
                        'success'        => false,
                        'http_code'      => 500,
                        'error_msg'      => $response->get_error_message(),
                        'is_quota_error' => false,
                    );
                    break;
                }

                $code = (int) wp_remote_retrieve_response_code( $response );
                $json = json_decode( (string) wp_remote_retrieve_body( $response ), true );

                if ( 200 === $code && ! empty( $json['candidates'][0]['content']['parts'][0]['text'] ) ) {
                    $text_parts = array();
                    foreach ( (array) ( $json['candidates'][0]['content']['parts'] ?? array() ) as $part ) {
                        if ( ! empty( $part['text'] ) ) {
                            $text_parts[] = (string) $part['text'];
                        }
                    }
                    $grounding_sources = array();
                    $chunks = $json['candidates'][0]['groundingMetadata']['groundingChunks'] ?? array();
                    if ( is_array( $chunks ) ) {
                        foreach ( array_slice( $chunks, 0, 5 ) as $ch ) {
                            if ( ! empty( $ch['web']['uri'] ) ) {
                                $grounding_sources[] = array(
                                    'title' => sanitize_text_field( (string) ( $ch['web']['title'] ?? 'Source' ) ),
                                    'url'   => esc_url_raw( (string) $ch['web']['uri'] ),
                                );
                            }
                        }
                    }

                    return array(
                        'success'        => true,
                        'http_code'      => 200,
                        'content'        => implode( "\n", $text_parts ),
                        'grounding'      => $grounding_sources,
                        'is_quota_error' => false,
                    );
                }

                $error_msg = (string) ( $json['error']['message'] ?? 'Gemini API Error' );
                $is_quota  = ( 429 === $code ) || ( stripos( $error_msg, 'quota' ) !== false ) || ( stripos( $error_msg, 'rate limit' ) !== false ) || ( stripos( $error_msg, 'RESOURCE_EXHAUSTED' ) !== false );

                $last_result = array(
                    'success'        => false,
                    'http_code'      => $code,
                    'error_msg'      => $error_msg,
                    'is_quota_error' => $is_quota,
                );

                // If first payload used optional tools/responseMimeType and failed, retry clean payload on same endpoint
                if ( 0 === $p_idx && count( $attempts_for_url ) > 1 && ( 400 === $code || ( ! empty( $req_payload['tools'] ) && in_array( $code, array( 403, 429 ), true ) ) ) && stripos( $error_msg, 'API_KEY_INVALID' ) === false ) {
                    continue;
                }

                if ( $is_quota ) {
                    $stop_all = true;
                    break;
                }
                break;
            }

            if ( $stop_all ) {
                break;
            }

            // Try secondary endpoint only on endpoint/auth/not-found errors
            if ( 0 === $idx && count( $endpoints ) > 1 && in_array( $last_result['http_code'], array( 400, 401, 403, 404 ), true ) ) {
                continue;
            }
            break;
        }

        return $last_result;
    }

    private static function call_gemini_embedding( string $api_key, string $model, string $text ): array {
        $url  = 'https://generativelanguage.googleapis.com/v1beta/models/' . rawurlencode( $model ) . ':embedContent';
        $body = wp_json_encode( array(
            'model'   => 'models/' . $model,
            'content' => array(
                'parts' => array( array( 'text' => substr( $text, 0, 4000 ) ) ),
            ),
        ) );

        $response = wp_remote_post( $url, array(
            'headers' => array(
                'Content-Type'   => 'application/json',
                'x-goog-api-key' => $api_key,
            ),
            'body'    => $body,
            'timeout' => 20,
        ) );

        if ( is_wp_error( $response ) ) {
            return array( 'success' => false, 'http_code' => 500, 'error_msg' => $response->get_error_message(), 'is_quota_error' => false );
        }

        $code = (int) wp_remote_retrieve_response_code( $response );
        $json = json_decode( (string) wp_remote_retrieve_body( $response ), true );
        if ( 200 === $code && ! empty( $json['embedding']['values'] ) && is_array( $json['embedding']['values'] ) ) {
            return array(
                'success'        => true,
                'http_code'      => 200,
                'vector'         => $json['embedding']['values'],
                'is_quota_error' => false,
            );
        }

        $error_msg = (string) ( $json['error']['message'] ?? 'Embedding Error' );
        return array(
            'success'        => false,
            'http_code'      => $code,
            'error_msg'      => $error_msg,
            'is_quota_error' => ( 429 === $code ) || ( stripos( $error_msg, 'quota' ) !== false ),
        );
    }

    private static function call_gemini_image( string $api_key, string $model, string $prompt ): array {
        if ( str_starts_with( $model, 'imagen-' ) ) {
            $url  = 'https://generativelanguage.googleapis.com/v1beta/models/' . rawurlencode( $model ) . ':predict';
            $body = wp_json_encode( array(
                'instances'  => array( array( 'prompt' => $prompt ) ),
                'parameters' => array( 'sampleCount' => 1, 'aspectRatio' => '16:9' ),
            ) );
            $resp = wp_remote_post( $url, array(
                'headers' => array(
                    'Content-Type'   => 'application/json',
                    'x-goog-api-key' => $api_key,
                ),
                'body'    => $body,
                'timeout' => 45,
            ) );
            if ( is_wp_error( $resp ) ) {
                return array( 'success' => false, 'http_code' => 500, 'error_msg' => $resp->get_error_message(), 'is_quota_error' => false );
            }
            $code = (int) wp_remote_retrieve_response_code( $resp );
            $json = json_decode( (string) wp_remote_retrieve_body( $resp ), true );
            $b64  = $json['predictions'][0]['bytesBase64Encoded'] ?? '';
            if ( 200 === $code && '' !== $b64 ) {
                return array( 'success' => true, 'http_code' => 200, 'image_b64' => $b64, 'mime_type' => 'image/png', 'is_quota_error' => false );
            }
            return array( 'success' => false, 'http_code' => $code, 'error_msg' => (string) ( $json['error']['message'] ?? 'Imagen Error' ), 'is_quota_error' => ( 429 === $code ) );
        }

        $url  = 'https://generativelanguage.googleapis.com/v1beta/models/' . rawurlencode( $model ) . ':generateContent';
        $body = wp_json_encode( array(
            'contents'         => array( array( 'parts' => array( array( 'text' => $prompt ) ) ) ),
            'generationConfig' => array( 'responseModalities' => array( 'IMAGE' ) ),
        ) );
        $resp = wp_remote_post( $url, array(
            'headers' => array(
                'Content-Type'   => 'application/json',
                'x-goog-api-key' => $api_key,
            ),
            'body'    => $body,
            'timeout' => 45,
        ) );
        if ( is_wp_error( $resp ) ) {
            return array( 'success' => false, 'http_code' => 500, 'error_msg' => $resp->get_error_message(), 'is_quota_error' => false );
        }
        $code  = (int) wp_remote_retrieve_response_code( $resp );
        $json  = json_decode( (string) wp_remote_retrieve_body( $resp ), true );
        $parts = $json['candidates'][0]['content']['parts'] ?? array();
        foreach ( (array) $parts as $p ) {
            if ( ! empty( $p['inlineData']['data'] ) ) {
                return array(
                    'success'        => true,
                    'http_code'      => 200,
                    'image_b64'      => (string) $p['inlineData']['data'],
                    'mime_type'      => (string) ( $p['inlineData']['mimeType'] ?? 'image/png' ),
                    'is_quota_error' => false,
                );
            }
        }
        $err = (string) ( $json['error']['message'] ?? 'Gemini Image Error' );
        return array( 'success' => false, 'http_code' => $code, 'error_msg' => $err, 'is_quota_error' => ( 429 === $code ) || ( stripos( $err, 'quota' ) !== false ) );
    }

    private static function call_openai( string $api_key, string $model, string $prompt, array $options ): array {
        $url  = 'https://api.openai.com/v1/chat/completions';
        $sys  = (string) ( $options['system_instruction'] ?? 'You are a senior technical writer and cybersecurity architect.' );
        $body = wp_json_encode( array(
            'model'       => $model,
            'messages'    => array(
                array( 'role' => 'system', 'content' => $sys ),
                array( 'role' => 'user', 'content' => $prompt ),
            ),
            'temperature' => (float) ( $options['temperature'] ?? 0.65 ),
            'max_tokens'  => min( 8192, max( 64, (int) ( $options['max_tokens'] ?? 7168 ) ) ),
        ) );

        $response = wp_remote_post( $url, array(
            'headers' => array( 'Content-Type' => 'application/json', 'Authorization' => 'Bearer ' . $api_key ),
            'body'    => $body,
            'timeout' => isset( $options['timeout'] ) ? (int) $options['timeout'] : 60,
        ) );

        if ( is_wp_error( $response ) ) {
            return array( 'success' => false, 'http_code' => 500, 'error_msg' => $response->get_error_message(), 'is_quota_error' => false );
        }
        $code = (int) wp_remote_retrieve_response_code( $response );
        $json = json_decode( (string) wp_remote_retrieve_body( $response ), true );
        if ( 200 === $code && ! empty( $json['choices'][0]['message']['content'] ) ) {
            return array( 'success' => true, 'http_code' => 200, 'content' => (string) $json['choices'][0]['message']['content'], 'is_quota_error' => false );
        }
        $err = (string) ( $json['error']['message'] ?? 'OpenAI API Error' );
        return array( 'success' => false, 'http_code' => $code, 'error_msg' => $err, 'is_quota_error' => ( 429 === $code ) || ( stripos( $err, 'quota' ) !== false ) || ( stripos( $err, 'rate limit' ) !== false ) );
    }

    private static function call_claude( string $api_key, string $model, string $prompt, array $options ): array {
        $url     = 'https://api.anthropic.com/v1/messages';
        $payload = array(
            'model'      => $model,
            'max_tokens' => min( 8192, max( 64, (int) ( $options['max_tokens'] ?? 7168 ) ) ),
            'messages'   => array( array( 'role' => 'user', 'content' => $prompt ) ),
        );
        if ( ! empty( $options['system_instruction'] ) ) {
            $payload['system'] = (string) $options['system_instruction'];
        }
        $response = wp_remote_post( $url, array(
            'headers' => array(
                'Content-Type'      => 'application/json',
                'x-api-key'         => $api_key,
                'anthropic-version' => '2023-06-01',
            ),
            'body'    => wp_json_encode( $payload ),
            'timeout' => isset( $options['timeout'] ) ? (int) $options['timeout'] : 60,
        ) );
        if ( is_wp_error( $response ) ) {
            return array( 'success' => false, 'http_code' => 500, 'error_msg' => $response->get_error_message(), 'is_quota_error' => false );
        }
        $code = (int) wp_remote_retrieve_response_code( $response );
        $json = json_decode( (string) wp_remote_retrieve_body( $response ), true );
        if ( 200 === $code && ! empty( $json['content'][0]['text'] ) ) {
            return array( 'success' => true, 'http_code' => 200, 'content' => (string) $json['content'][0]['text'], 'is_quota_error' => false );
        }
        $err = (string) ( $json['error']['message'] ?? 'Claude API Error' );
        return array(
            'success'        => false,
            'http_code'      => $code,
            'error_msg'      => $err,
            'is_quota_error' => ( 429 === $code || 529 === $code || stripos( $err, 'credit' ) !== false || stripos( $err, 'rate' ) !== false ),
        );
    }

    private static function call_groq( string $api_key, string $model, string $prompt, array $options ): array {
        $url      = 'https://api.groq.com/openai/v1/chat/completions';
        $sys      = (string) ( $options['system_instruction'] ?? 'You are a senior technical writer and cybersecurity architect.' );
        $max_tok  = min( 7168, max( 64, (int) ( $options['max_tokens'] ?? 4096 ) ) );
        $body     = wp_json_encode( array(
            'model'       => $model,
            'messages'    => array(
                array( 'role' => 'system', 'content' => $sys ),
                array( 'role' => 'user', 'content' => $prompt ),
            ),
            'temperature' => (float) ( $options['temperature'] ?? 0.65 ),
            'max_tokens'  => $max_tok,
        ) );
        $response = wp_remote_post( $url, array(
            'headers' => array( 'Content-Type' => 'application/json', 'Authorization' => 'Bearer ' . $api_key ),
            'body'    => $body,
            'timeout' => isset( $options['timeout'] ) ? (int) $options['timeout'] : 45,
        ) );
        if ( is_wp_error( $response ) ) {
            return array( 'success' => false, 'http_code' => 500, 'error_msg' => $response->get_error_message(), 'is_quota_error' => false );
        }
        $code = (int) wp_remote_retrieve_response_code( $response );
        $json = json_decode( (string) wp_remote_retrieve_body( $response ), true );
        if ( 200 === $code && ! empty( $json['choices'][0]['message']['content'] ) ) {
            return array( 'success' => true, 'http_code' => 200, 'content' => (string) $json['choices'][0]['message']['content'], 'is_quota_error' => false );
        }
        $err = (string) ( $json['error']['message'] ?? 'Groq Error' );
        return array(
            'success'        => false,
            'http_code'      => $code,
            'error_msg'      => $err,
            'is_quota_error' => ( 429 === $code || 413 === $code || stripos( $err, 'rate limit' ) !== false || stripos( $err, 'TPM' ) !== false ),
        );
    }

    private static function call_deepseek( string $api_key, string $model, string $prompt, array $options ): array {
        $url  = 'https://api.deepseek.com/chat/completions';
        $sys  = (string) ( $options['system_instruction'] ?? 'You are a senior technical writer and cybersecurity architect.' );
        $body = wp_json_encode( array(
            'model'       => $model,
            'messages'    => array(
                array( 'role' => 'system', 'content' => $sys ),
                array( 'role' => 'user', 'content' => $prompt ),
            ),
            'temperature' => (float) ( $options['temperature'] ?? 0.65 ),
            'max_tokens'  => min( 8192, max( 64, (int) ( $options['max_tokens'] ?? 7168 ) ) ),
        ) );
        $response = wp_remote_post( $url, array(
            'headers' => array( 'Content-Type' => 'application/json', 'Authorization' => 'Bearer ' . $api_key ),
            'body'    => $body,
            'timeout' => isset( $options['timeout'] ) ? (int) $options['timeout'] : 60,
        ) );
        if ( is_wp_error( $response ) ) {
            return array( 'success' => false, 'http_code' => 500, 'error_msg' => $response->get_error_message(), 'is_quota_error' => false );
        }
        $code = (int) wp_remote_retrieve_response_code( $response );
        $json = json_decode( (string) wp_remote_retrieve_body( $response ), true );
        if ( 200 === $code && ! empty( $json['choices'][0]['message']['content'] ) ) {
            return array( 'success' => true, 'http_code' => 200, 'content' => (string) $json['choices'][0]['message']['content'], 'is_quota_error' => false );
        }
        $err = (string) ( $json['error']['message'] ?? 'DeepSeek Error' );
        return array( 'success' => false, 'http_code' => $code, 'error_msg' => $err, 'is_quota_error' => ( 429 === $code ) || ( stripos( $err, 'balance' ) !== false ) || ( stripos( $err, 'quota' ) !== false ) );
    }

    private static function call_mistral( string $api_key, string $model, string $prompt, array $options ): array {
        $url  = 'https://api.mistral.ai/v1/chat/completions';
        $sys  = (string) ( $options['system_instruction'] ?? 'You are a senior technical writer and cybersecurity architect.' );
        $body = wp_json_encode( array(
            'model'       => $model,
            'messages'    => array(
                array( 'role' => 'system', 'content' => $sys ),
                array( 'role' => 'user', 'content' => $prompt ),
            ),
            'temperature' => (float) ( $options['temperature'] ?? 0.65 ),
            'max_tokens'  => min( 4096, max( 64, (int) ( $options['max_tokens'] ?? 3200 ) ) ),
        ) );
        $response = wp_remote_post( $url, array(
            'headers' => array( 'Content-Type' => 'application/json', 'Authorization' => 'Bearer ' . $api_key ),
            'body'    => $body,
            'timeout' => isset( $options['timeout'] ) ? (int) $options['timeout'] : 35,
        ) );
        if ( is_wp_error( $response ) ) {
            return array( 'success' => false, 'http_code' => 500, 'error_msg' => $response->get_error_message(), 'is_quota_error' => false );
        }
        $code = (int) wp_remote_retrieve_response_code( $response );
        $json = json_decode( (string) wp_remote_retrieve_body( $response ), true );
        if ( 200 === $code && ! empty( $json['choices'][0]['message']['content'] ) ) {
            return array( 'success' => true, 'http_code' => 200, 'content' => (string) $json['choices'][0]['message']['content'], 'is_quota_error' => false );
        }
        $err = (string) ( $json['error']['message'] ?? ( $json['message'] ?? 'Mistral Error' ) );
        return array( 'success' => false, 'http_code' => $code, 'error_msg' => $err, 'is_quota_error' => ( 429 === $code ) || ( stripos( $err, 'rate' ) !== false ) );
    }

    public static function test_single_key( string $provider, string $key_id ): array {
        $pools = self::get_key_pools();
        foreach ( (array) ( $pools[ $provider ]['keys'] ?? array() ) as $k ) {
            if ( (string) ( $k['id'] ?? '' ) !== $key_id ) {
                continue;
            }
            $api_key = trim( (string) ( $k['key'] ?? '' ) );
            $models  = self::resolve_models_for_provider_and_task( $provider, 'fast_worker', self::get_rotation_config(), 'Reply strictly with: OK', $api_key );
            $t0      = microtime( true );
            $last    = array();
            foreach ( array_slice( $models, 0, 4 ) as $model ) {
                $res = self::dispatch_http_request( $provider, $model, $api_key, 'Reply strictly with: OK', array(
                    'max_tokens'  => 64,
                    'temperature' => 0.1,
                    'timeout'     => 15,
                ) );
                $last = array(
                    'status'      => ! empty( $res['success'] ) ? 'ok' : 'error',
                    'provider'    => $provider,
                    'key_label'   => (string) ( $k['label'] ?? '' ),
                    'model'       => $model,
                    'http_code'   => (int) ( $res['http_code'] ?? 0 ),
                    'duration_ms' => (int) round( ( microtime( true ) - $t0 ) * 1000 ),
                    'output'      => ! empty( $res['success'] ) ? substr( wp_strip_all_tags( (string) $res['content'] ), 0, 80 ) : substr( (string) ( $res['error_msg'] ?? 'Failed' ), 0, 150 ),
                );
                if ( ! empty( $res['success'] ) ) {
                    self::record_pair_success( $provider, $key_id, $model );
                    return $last;
                }
                if ( in_array( (int) ( $res['http_code'] ?? 0 ), array( 401, 402, 403 ), true ) || stripos( (string) ( $res['error_msg'] ?? '' ), 'no credits' ) !== false || stripos( (string) ( $res['error_msg'] ?? '' ), 'credit balance' ) !== false ) {
                    break;
                }
            }
            return $last ?: array( 'status' => 'error', 'output' => 'No candidate models available.' );
        }
        return array( 'status' => 'error', 'output' => 'Key not found in pool.' );
    }

    public static function test_all_providers(): array {
        $pools   = self::get_key_pools();
        $results = array();
        $cfg     = self::get_rotation_config();
        foreach ( self::PROVIDER_PRIORITY as $provider ) {
            $keys = $pools[ $provider ]['keys'] ?? array();
            if ( empty( $keys ) ) {
                $results[ $provider ] = array( 'status' => 'no_keys', 'message' => 'No keys configured' );
                continue;
            }
            $test_key = (array) $keys[0];
            $api_key  = trim( (string) ( $test_key['key'] ?? '' ) );
            $models   = self::resolve_models_for_provider_and_task( $provider, 'fast_worker', $cfg, 'Reply strictly with: OK', $api_key );
            $t0       = microtime( true );
            $final    = null;
            foreach ( array_slice( $models, 0, 4 ) as $model ) {
                $res = self::dispatch_http_request( $provider, $model, $api_key, 'Reply strictly with: OK', array(
                    'max_tokens'  => 64,
                    'temperature' => 0.1,
                    'timeout'     => 15,
                ) );
                $final = array(
                    'status'      => ! empty( $res['success'] ) ? 'ok' : 'error',
                    'key_label'   => (string) ( $test_key['label'] ?? '' ),
                    'model'       => $model,
                    'http_code'   => (int) ( $res['http_code'] ?? 0 ),
                    'duration_ms' => (int) round( ( microtime( true ) - $t0 ) * 1000 ),
                    'output'      => ! empty( $res['success'] ) ? substr( wp_strip_all_tags( (string) $res['content'] ), 0, 60 ) : substr( (string) ( $res['error_msg'] ?? 'Failed' ), 0, 140 ),
                );
                if ( ! empty( $res['success'] ) ) {
                    self::record_pair_success( $provider, (string) ( $test_key['id'] ?? '' ), $model );
                    break;
                }
                if ( in_array( (int) ( $res['http_code'] ?? 0 ), array( 401, 402, 403 ), true ) || stripos( (string) ( $res['error_msg'] ?? '' ), 'no credits' ) !== false || stripos( (string) ( $res['error_msg'] ?? '' ), 'credit balance' ) !== false ) {
                    break;
                }
            }
            $results[ $provider ] = $final ?? array( 'status' => 'error', 'model' => 'none', 'http_code' => 0, 'duration_ms' => 0, 'output' => 'No candidate models' );
        }
        return $results;
    }

    public static function get_telemetry(): array {
        $default = array(
            'total_requests'      => 0,
            'successful_requests' => 0,
            'rate_limit_hits'     => 0,
            'model_failovers'     => 0,
            'local_fallbacks'     => 0,
            'provider_stats'      => array(
                'gemini'   => 0,
                'groq'     => 0,
                'openai'   => 0,
                'claude'   => 0,
                'deepseek' => 0,
                'mistral'  => 0,
            ),
        );
        $t = get_option( self::OPTION_TELEMETRY, $default );
        return is_array( $t ) ? array_merge( $default, $t ) : $default;
    }

    public static function update_telemetry( array $telemetry ): void {
        update_option( self::OPTION_TELEMETRY, $telemetry, false );
    }

    public static function get_matrix_snapshot(): array {
        return array(
            'pools'     => self::get_key_pools(),
            'cooldowns' => self::get_2d_cooldowns(),
            'usage'     => self::get_daily_usage(),
            'config'    => self::get_rotation_config(),
            'telemetry' => self::get_telemetry(),
        );
    }

    public static function get_masked_matrix_snapshot(): array {
        $snap = self::get_matrix_snapshot();
        foreach ( $snap['pools'] as $prov => $pdata ) {
            if ( empty( $pdata['keys'] ) || ! is_array( $pdata['keys'] ) ) {
                continue;
            }
            foreach ( $snap['pools'][ $prov ]['keys'] as &$k ) {
                $raw = (string) ( $k['key'] ?? '' );
                $k['key'] = '****' . substr( $raw, -4 );
            }
        }
        return $snap;
    }

    public static function register_rest_endpoints(): void {
        $perm = static fn(): bool => current_user_can( 'manage_options' );

        register_rest_route( 'hackersshikkhok/v1', '/ai/pools', array(
            'methods'             => 'GET',
            'callback'            => static fn() => new \WP_REST_Response( array_merge( array( 'success' => true ), self::get_masked_matrix_snapshot() ), 200 ),
            'permission_callback' => $perm,
        ) );

        register_rest_route( 'hackersshikkhok/v1', '/ai/bulk-import', array(
            'methods'             => 'POST',
            'callback'            => static function ( \WP_REST_Request $req ) {
                $res = self::handle_bulk_import(
                    (string) $req->get_param( 'provider' ),
                    (string) $req->get_param( 'keys_bulk' ),
                    ! empty( $req->get_param( 'billing_enabled' ) )
                );
                return new \WP_REST_Response( $res, ! empty( $res['success'] ) ? 200 : 400 );
            },
            'permission_callback' => $perm,
        ) );

        register_rest_route( 'hackersshikkhok/v1', '/ai/import-connectors', array(
            'methods'             => 'POST',
            'callback'            => static function () {
                $added = self::import_wp_connector_keys();
                return new \WP_REST_Response( array(
                    'success' => true,
                    'added'   => $added,
                    'data'    => array( 'message' => sprintf( 'Scanned WP Connectors & Theme Settings — imported %d new key(s).', $added ) ),
                ), 200 );
            },
            'permission_callback' => $perm,
        ) );

        register_rest_route( 'hackersshikkhok/v1', '/ai/delete-key', array(
            'methods'             => 'POST',
            'callback'            => static function ( \WP_REST_Request $req ) {
                $provider = sanitize_key( (string) $req->get_param( 'provider' ) );
                $key_id   = sanitize_text_field( (string) $req->get_param( 'key_id' ) );
                self::delete_key_from_pool( $provider, $key_id );
                return new \WP_REST_Response( array( 'success' => true, 'data' => array( 'message' => 'API key removed from pool.' ) ), 200 );
            },
            'permission_callback' => $perm,
        ) );

        register_rest_route( 'hackersshikkhok/v1', '/ai/clear-cooldowns', array(
            'methods'             => 'POST',
            'callback'            => static function () {
                self::clear_all_cooldowns();
                return new \WP_REST_Response( array( 'success' => true, 'data' => array( 'message' => 'All 2D (Key x Model) cooldown timers reset.' ) ), 200 );
            },
            'permission_callback' => $perm,
        ) );

        register_rest_route( 'hackersshikkhok/v1', '/ai/save-config', array(
            'methods'             => 'POST',
            'callback'            => static function ( \WP_REST_Request $req ) {
                $strategy = sanitize_key( (string) ( $req->get_param( 'strategy' ) ?: 'quality_first' ) );
                if ( ! in_array( $strategy, array( 'quality_first', 'key_first' ), true ) ) {
                    $strategy = 'quality_first';
                }
                self::update_rotation_config( array(
                    'strategy'               => $strategy,
                    'cooldown_minutes_rpm'   => max( 1, min( 60, (int) ( $req->get_param( 'cooldown_minutes_rpm' ) ?: 3 ) ) ),
                    'cooldown_minutes_rpd'   => max( 15, min( 1440, (int) ( $req->get_param( 'cooldown_minutes_rpd' ) ?: 120 ) ) ),
                    'billing_models_enabled' => ! empty( $req->get_param( 'billing_models_enabled' ) ),
                ) );
                return new \WP_REST_Response( array( 'success' => true, 'data' => array( 'message' => 'Rotation strategy updated.' ) ), 200 );
            },
            'permission_callback' => $perm,
        ) );

        register_rest_route( 'hackersshikkhok/v1', '/ai/test-matrix', array(
            'methods'             => 'POST',
            'callback'            => static function ( \WP_REST_Request $req ) {
                @set_time_limit( 90 );
                $task = sanitize_key( (string) ( $req->get_param( 'task' ) ?: 'fast_worker' ) );
                $res  = self::execute_with_failover( 'Reply strictly with: OK_MATRIX_READY', array(
                    'task'                 => $task,
                    'max_tokens'           => 64,
                    'temperature'          => 0.1,
                    'allow_local_fallback' => false,
                ) );
                if ( ! empty( $res['success'] ) ) {
                    return new \WP_REST_Response( array(
                        'success' => true,
                        'data'    => array(
                            'provider'    => $res['provider'],
                            'model'       => $res['model'],
                            'key_label'   => $res['key_label'] ?? '',
                            'duration_ms' => $res['duration_ms'],
                            'output'      => substr( wp_strip_all_tags( (string) $res['content'] ), 0, 120 ),
                            'audit_trail' => $res['audit_trail'],
                        ),
                    ), 200 );
                }
                return new \WP_REST_Response( array(
                    'success' => false,
                    'data'    => array(
                        'message'     => $res['error'] ?? 'All keys/models failed.',
                        'audit_trail' => $res['audit_trail'] ?? array(),
                    ),
                ), 200 );
            },
            'permission_callback' => $perm,
        ) );

        register_rest_route( 'hackersshikkhok/v1', '/ai/test-providers', array(
            'methods'             => 'POST',
            'callback'            => static function () {
                @set_time_limit( 90 );
                $matrix = self::test_all_providers();
                return new \WP_REST_Response( array( 'success' => true, 'data' => array( 'providers' => $matrix ) ), 200 );
            },
            'permission_callback' => $perm,
        ) );

        register_rest_route( 'hackersshikkhok/v1', '/ai/test-single-key', array(
            'methods'             => 'POST',
            'callback'            => static function ( \WP_REST_Request $req ) {
                @set_time_limit( 60 );
                $provider = sanitize_key( (string) $req->get_param( 'provider' ) );
                $key_id   = sanitize_text_field( (string) $req->get_param( 'key_id' ) );
                $res      = self::test_single_key( $provider, $key_id );
                return new \WP_REST_Response( array( 'success' => ( 'ok' === ( $res['status'] ?? '' ) ), 'data' => $res ), 200 );
            },
            'permission_callback' => $perm,
        ) );

        register_rest_route( 'hackersshikkhok/v1', '/ai/discover-models', array(
            'methods'             => 'POST',
            'callback'            => static function () {
                @set_time_limit( 45 );
                $found = self::discover_all_pool_models();
                return new \WP_REST_Response( array( 'success' => true, 'data' => array( 'models' => $found ) ), 200 );
            },
            'permission_callback' => $perm,
        ) );

        register_rest_route( 'hackersshikkhok/v1', '/ai/reset-telemetry', array(
            'methods'             => 'POST',
            'callback'            => static function () {
                delete_option( self::OPTION_TELEMETRY );
                delete_option( self::OPTION_DAILY_QUOTA );
                return new \WP_REST_Response( array( 'success' => true, 'data' => array( 'message' => 'Telemetry and daily RPD counters reset.' ) ), 200 );
            },
            'permission_callback' => $perm,
        ) );
    }

    private static function handle_bulk_import( string $provider, string $raw_keys, bool $billing ): array {
        $provider = sanitize_key( $provider );
        if ( ! in_array( $provider, self::PROVIDER_PRIORITY, true ) ) {
            return array( 'success' => false, 'data' => array( 'message' => 'Invalid provider.' ) );
        }
        $lines         = preg_split( '/\r\n|\r|\n/', $raw_keys );
        $pools         = self::get_key_pools();
        $existing_vals = array_column( $pools[ $provider ]['keys'], 'key' );
        $added         = 0;

        foreach ( (array) $lines as $line ) {
            $line = trim( sanitize_text_field( (string) $line ) );
            if ( '' === $line || str_starts_with( $line, '#' ) ) {
                continue;
            }
            $label = strtoupper( $provider ) . ' Project Key #' . ( count( $pools[ $provider ]['keys'] ) + 1 );
            $key   = $line;
            if ( str_contains( $line, '|' ) ) {
                list( $custom_label, $custom_key ) = array_map( 'trim', explode( '|', $line, 2 ) );
                if ( '' !== $custom_key ) {
                    $label = $custom_label ?: $label;
                    $key   = $custom_key;
                }
            }
            if ( in_array( $key, $existing_vals, true ) ) {
                continue;
            }
            $existing_vals[] = $key;
            $pools[ $provider ]['keys'][] = array(
                'id'              => $provider . '-key-' . wp_generate_password( 6, false, false ),
                'key'             => $key,
                'label'           => $label,
                'status'          => 'active',
                'billing_enabled' => $billing,
                'usage_count'     => 0,
                'error_count'     => 0,
                'cooldown_until'  => 0,
                'last_model'      => '',
                'last_used_at'    => 0,
            );
            $added++;
        }

        update_option( self::OPTION_KEY_POOLS, $pools, false );
        return array(
            'success' => true,
            'data'    => array(
                'message' => sprintf( 'Imported %d new API key(s) into %s pool.', $added, strtoupper( $provider ) ),
                'added'   => $added,
            ),
        );
    }

    private static function delete_key_from_pool( string $provider, string $key_id ): void {
        $pools = self::get_key_pools();
        if ( isset( $pools[ $provider ]['keys'] ) ) {
            $pools[ $provider ]['keys'] = array_values( array_filter(
                $pools[ $provider ]['keys'],
                static fn( array $k ): bool => ( $k['id'] ?? '' ) !== $key_id
            ) );
            update_option( self::OPTION_KEY_POOLS, $pools, false );
        }
    }

    public static function ajax_save_keys(): void {
        check_ajax_referer( 'hs_api_admin_nonce', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => 'Unauthorized' ), 403 );
        }

        $provider = sanitize_key( (string) ( $_POST['provider'] ?? 'gemini' ) );
        $key_val  = trim( sanitize_text_field( (string) ( $_POST['key'] ?? '' ) ) );
        $label    = sanitize_text_field( (string) ( $_POST['label'] ?? 'API Key' ) );
        $billing  = ! empty( $_POST['billing_enabled'] );

        if ( '' === $key_val || ! in_array( $provider, self::PROVIDER_PRIORITY, true ) ) {
            wp_send_json_error( array( 'message' => 'Valid provider and API key are required.' ) );
        }

        $pools = self::get_key_pools();
        foreach ( $pools[ $provider ]['keys'] as $existing ) {
            if ( ( $existing['key'] ?? '' ) === $key_val ) {
                wp_send_json_error( array( 'message' => 'This API key already exists in the pool.' ) );
            }
        }

        $id = $provider . '-key-' . wp_generate_password( 6, false, false );
        $pools[ $provider ]['keys'][] = array(
            'id'              => $id,
            'key'             => $key_val,
            'label'           => $label ?: strtoupper( $provider ) . ' Key #' . ( count( $pools[ $provider ]['keys'] ) + 1 ),
            'status'          => 'active',
            'billing_enabled' => $billing,
            'usage_count'     => 0,
            'error_count'     => 0,
            'cooldown_until'  => 0,
            'last_model'      => '',
            'last_used_at'    => 0,
        );

        update_option( self::OPTION_KEY_POOLS, $pools, false );
        wp_send_json_success( array( 'message' => 'Key added to 2D rotation pool.', 'id' => $id ) );
    }

    public static function ajax_bulk_import_keys(): void {
        check_ajax_referer( 'hs_api_admin_nonce', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => 'Unauthorized' ), 403 );
        }
        $res = self::handle_bulk_import(
            (string) ( $_POST['provider'] ?? 'gemini' ),
            wp_unslash( (string) ( $_POST['keys_bulk'] ?? '' ) ),
            ! empty( $_POST['billing_enabled'] )
        );
        if ( ! empty( $res['success'] ) ) {
            wp_send_json_success( $res['data'] );
        }
        wp_send_json_error( $res['data'] );
    }

    public static function ajax_import_connector_keys(): void {
        check_ajax_referer( 'hs_api_admin_nonce', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => 'Unauthorized' ), 403 );
        }
        $added = self::import_wp_connector_keys();
        wp_send_json_success( array(
            'added'   => $added,
            'message' => sprintf( 'Scanned WP Connectors & Theme Settings — imported %d new key(s).', $added ),
        ) );
    }

    public static function ajax_delete_key(): void {
        check_ajax_referer( 'hs_api_admin_nonce', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => 'Unauthorized' ), 403 );
        }
        $provider = sanitize_key( (string) ( $_POST['provider'] ?? 'gemini' ) );
        $key_id   = sanitize_text_field( (string) ( $_POST['key_id'] ?? '' ) );
        self::delete_key_from_pool( $provider, $key_id );
        wp_send_json_success( array( 'message' => 'API key removed from pool.' ) );
    }

    public static function ajax_clear_cooldowns(): void {
        check_ajax_referer( 'hs_api_admin_nonce', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => 'Unauthorized' ), 403 );
        }
        self::clear_all_cooldowns();
        wp_send_json_success( array( 'message' => 'All 2D (Key x Model) cooldown timers reset.' ) );
    }

    public static function ajax_save_rotation_config(): void {
        check_ajax_referer( 'hs_api_admin_nonce', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => 'Unauthorized' ), 403 );
        }

        $strategy = sanitize_key( (string) ( $_POST['strategy'] ?? 'quality_first' ) );
        if ( ! in_array( $strategy, array( 'quality_first', 'key_first' ), true ) ) {
            $strategy = 'quality_first';
        }

        self::update_rotation_config( array(
            'strategy'                => $strategy,
            'cooldown_minutes_rpm'    => max( 1, min( 60, (int) ( $_POST['cooldown_minutes_rpm'] ?? 3 ) ) ),
            'cooldown_minutes_rpd'    => max( 15, min( 1440, (int) ( $_POST['cooldown_minutes_rpd'] ?? 120 ) ) ),
            'billing_models_enabled'  => ! empty( $_POST['billing_models_enabled'] ),
        ) );

        wp_send_json_success( array( 'message' => 'Rotation strategy updated.' ) );
    }

    public static function ajax_test_key(): void {
        check_ajax_referer( 'hs_api_admin_nonce', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => 'Unauthorized' ), 403 );
        }
        @set_time_limit( 90 );

        $task = sanitize_key( (string) ( $_POST['task'] ?? 'fast_worker' ) );
        $res  = self::execute_with_failover( 'Reply strictly with: OK_MATRIX_READY', array(
            'task'                 => $task,
            'max_tokens'           => 64,
            'temperature'          => 0.1,
            'allow_local_fallback' => false,
        ) );

        if ( ! empty( $res['success'] ) ) {
            wp_send_json_success( array(
                'provider'    => $res['provider'],
                'model'       => $res['model'],
                'key_label'   => $res['key_label'] ?? '',
                'duration_ms' => $res['duration_ms'],
                'output'      => substr( wp_strip_all_tags( (string) $res['content'] ), 0, 120 ),
                'audit_trail' => $res['audit_trail'],
            ) );
        }

        wp_send_json_error( array(
            'message'     => $res['error'] ?? 'All keys/models failed.',
            'audit_trail' => $res['audit_trail'] ?? array(),
        ) );
    }

    public static function ajax_test_all_providers(): void {
        check_ajax_referer( 'hs_api_admin_nonce', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => 'Unauthorized' ), 403 );
        }
        @set_time_limit( 90 );
        wp_send_json_success( array( 'providers' => self::test_all_providers() ) );
    }

    public static function ajax_test_single_key(): void {
        check_ajax_referer( 'hs_api_admin_nonce', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => 'Unauthorized' ), 403 );
        }
        @set_time_limit( 60 );
        $provider = sanitize_key( (string) ( $_POST['provider'] ?? 'gemini' ) );
        $key_id   = sanitize_text_field( (string) ( $_POST['key_id'] ?? '' ) );
        $res      = self::test_single_key( $provider, $key_id );
        if ( 'ok' === ( $res['status'] ?? '' ) ) {
            wp_send_json_success( $res );
        }
        wp_send_json_error( $res );
    }

    public static function ajax_discover_models(): void {
        check_ajax_referer( 'hs_api_admin_nonce', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => 'Unauthorized' ), 403 );
        }
        @set_time_limit( 45 );
        wp_send_json_success( array( 'models' => self::discover_all_pool_models() ) );
    }

    public static function ajax_reset_telemetry(): void {
        check_ajax_referer( 'hs_api_admin_nonce', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => 'Unauthorized' ), 403 );
        }

        delete_option( self::OPTION_TELEMETRY );
        delete_option( self::OPTION_DAILY_QUOTA );
        wp_send_json_success( array( 'message' => 'Telemetry and daily RPD counters reset.' ) );
    }
}