<?php
/**
 * CloudflareThumbnailEngine - 100% Free Tier Cloudflare Workers AI Thumbnail Generator
 *
 * Uses `@cf/black-forest-labs/flux-1-schnell` strictly inside Cloudflare's free
 * 10,000 Neurons/day allowance (resets 00:00 UTC, zero billing card required).
 * - Never blocks publishing (runs asynchronously via cron on publish or in-line with fallback).
 * - Center-crops Flux outputs cleanly to 1200x630 WebP with optional crisp editorial pill overlay.
 * - Includes UTC Neuron quota ledger, cooldown auto-halt, duplicate hash guard & masked secrets.
 */

declare(strict_types=1);

namespace HackersShikkhok\Theme\Modules\AI;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class CloudflareThumbnailEngine {

    public const MODEL_ID            = '@cf/black-forest-labs/flux-1-schnell';
    public const CRON_HOOK_GENERATE  = 'hs_cf_generate_post_thumbnail';
    private const OPT_CONFIG         = 'hs_cf_thumb_config_v1';
    private const OPT_QUOTA          = 'hs_cf_thumb_quota_v1';
    private const OPT_LOGS           = 'hs_cf_thumb_logs_v1';
    private const TRANSIENT_COOLDOWN = 'hs_cf_thumb_quota_cooldown';
    private const MAX_DAILY_NEURONS  = 9000; // Hard safety stop well below Cloudflare's 10,000 free Neurons/day

    private const TARGET_CPTS = array(
        'post',
        'tutorials',
        'cyber',
        'troubleshooting',
        'projects',
        'code',
        'device_review',
        'device_price',
        'tech_news',
        'hs_question',
    );

    public static function register(): void {
        add_action( 'transition_post_status', array( self::class, 'on_transition_post_status' ), 20, 3 );
        add_action( self::CRON_HOOK_GENERATE, array( self::class, 'cron_generate_post_thumbnail' ), 10, 1 );
        add_action( 'rest_api_init', array( self::class, 'register_rest_routes' ) );
        add_action( 'wp_ajax_hs_cf_save_config', array( self::class, 'ajax_save_config' ) );
        add_action( 'wp_ajax_hs_cf_test_connection', array( self::class, 'ajax_test_connection' ) );
        add_action( 'wp_ajax_hs_cf_regenerate_post', array( self::class, 'ajax_regenerate_post' ) );
        add_action( 'wp_ajax_hs_cf_get_status', array( self::class, 'ajax_get_status' ) );
    }

    /**
     * Load Cloudflare thumbnail configuration safely.
     *
     * @return array<string,mixed>
     */
    public static function get_config(): array {
        $defaults = array(
            'enabled'          => false,
            'account_id'       => '',
            'api_token'        => '',
            'daily_cap'        => 35,
            'steps'            => 4,
            'auto_on_publish'  => true,
            'overlay_branding' => true,
            'last_tested_at'   => '',
            'last_test_ok'     => false,
            'last_test_msg'    => '',
        );
        $raw = get_option( self::OPT_CONFIG, array() );
        if ( ! is_array( $raw ) ) {
            $raw = array();
        }
        $cfg = array_merge( $defaults, $raw );
        $cfg['enabled']          = ! empty( $cfg['enabled'] );
        $cfg['account_id']       = trim( (string) $cfg['account_id'] );
        $cfg['api_token']        = self::sanitize_token( (string) $cfg['api_token'] );
        $cfg['daily_cap']        = max( 1, min( 60, (int) $cfg['daily_cap'] ) );
        $cfg['steps']            = max( 2, min( 8, (int) $cfg['steps'] ) );
        $cfg['auto_on_publish']  = ! empty( $cfg['auto_on_publish'] );
        $cfg['overlay_branding'] = ! empty( $cfg['overlay_branding'] );
        $cfg['last_test_ok']     = ! empty( $cfg['last_test_ok'] );
        return $cfg;
    }

    /**
     * Strip accidental "Bearer " prefix, quotes, or whitespace from pasted API tokens.
     */
    private static function sanitize_token( string $raw ): string {
        $clean = trim( sanitize_text_field( $raw ) );
        $clean = trim( $clean, "\"'`" );
        if ( 1 === preg_match( '/^bearer\s+(.+)$/i', $clean, $m ) ) {
            $clean = trim( $m[1] );
        }
        return trim( $clean, "\"'` \t\n\r\0\x0B" );
    }

    /**
     * Load & reset UTC daily quota ledger automatically at 00:00 UTC.
     *
     * @return array<string,mixed>
     */
    public static function get_quota_state(): array {
        $today = gmdate( 'Y-m-d' );
        $raw   = get_option( self::OPT_QUOTA, array() );
        if ( ! is_array( $raw ) || ( $raw['utc_date'] ?? '' ) !== $today ) {
            $fresh = array(
                'utc_date'     => $today,
                'images_count' => 0,
                'neurons_est'  => 0,
                'last_run_utc' => '',
            );
            update_option( self::OPT_QUOTA, $fresh, false );
            return $fresh;
        }
        return array(
            'utc_date'     => $today,
            'images_count' => max( 0, (int) ( $raw['images_count'] ?? 0 ) ),
            'neurons_est'  => max( 0, (int) ( $raw['neurons_est'] ?? 0 ) ),
            'last_run_utc' => (string) ( $raw['last_run_utc'] ?? '' ),
        );
    }

    /**
     * Check whether Cloudflare Free AI generation is armed and within safe free limits.
     */
    public static function is_ready_for_generation(): bool {
        $cfg = self::get_config();
        if ( ! $cfg['enabled'] || '' === $cfg['account_id'] || '' === $cfg['api_token'] ) {
            return false;
        }
        if ( (int) get_transient( self::TRANSIENT_COOLDOWN ) > time() ) {
            return false;
        }
        $quota = self::get_quota_state();
        if ( $quota['images_count'] >= $cfg['daily_cap'] || $quota['neurons_est'] >= self::MAX_DAILY_NEURONS ) {
            return false;
        }
        return true;
    }

    /**
     * Safe sanitized snapshot for Admin Dashboard UI (masks secret token completely).
     *
     * @return array<string,mixed>
     */
    public static function get_admin_snapshot(): array {
        $cfg   = self::get_config();
        $quota = self::get_quota_state();
        $cd_ts = (int) get_transient( self::TRANSIENT_COOLDOWN );
        $now   = time();

        $tok_len   = strlen( $cfg['api_token'] );
        $acc_len   = strlen( $cfg['account_id'] );
        $tok_mask  = $tok_len > 6 ? str_repeat( '*', 8 ) . substr( $cfg['api_token'], -4 ) : ( $tok_len > 0 ? '****' : '' );
        $acc_mask  = $acc_len > 6 ? substr( $cfg['account_id'], 0, 4 ) . '****' . substr( $cfg['account_id'], -4 ) : $cfg['account_id'];
        $next_utc  = strtotime( gmdate( 'Y-m-d', $now ) . ' 23:59:59 UTC' ) + 1;
        $secs_left = max( 0, $next_utc - $now );
        $reset_in  = sprintf( '%dh %02dm', (int) floor( $secs_left / 3600 ), (int) floor( ( $secs_left % 3600 ) / 60 ) );

        $guard_state = 'ready';
        if ( ! $cfg['enabled'] || '' === $cfg['account_id'] || '' === $cfg['api_token'] ) {
            $guard_state = 'unconfigured';
        } elseif ( $cd_ts > $now ) {
            $guard_state = 'cooldown';
        } elseif ( $quota['images_count'] >= $cfg['daily_cap'] || $quota['neurons_est'] >= self::MAX_DAILY_NEURONS ) {
            $guard_state = 'daily_cap_reached';
        }

        return array(
            'enabled'          => $cfg['enabled'],
            'configured'       => ( '' !== $cfg['account_id'] && '' !== $cfg['api_token'] ),
            'account_id_val'   => $cfg['account_id'],
            'account_masked'   => $acc_mask,
            'token_masked'     => $tok_mask,
            'has_token'        => ( '' !== $cfg['api_token'] ),
            'daily_cap'        => $cfg['daily_cap'],
            'steps'            => $cfg['steps'],
            'auto_on_publish'  => $cfg['auto_on_publish'],
            'overlay_branding' => $cfg['overlay_branding'],
            'last_tested_at'   => $cfg['last_tested_at'],
            'last_test_ok'     => $cfg['last_test_ok'],
            'last_test_msg'    => $cfg['last_test_msg'],
            'images_today'     => $quota['images_count'],
            'neurons_today'    => $quota['neurons_est'],
            'neurons_limit'    => 10000,
            'utc_date'         => $quota['utc_date'],
            'reset_in'         => $reset_in,
            'guard_state'      => $guard_state,
            'cooldown_mins'    => $cd_ts > $now ? (int) ceil( ( $cd_ts - $now ) / 60 ) : 0,
            'logs'             => self::get_logs(),
        );
    }

    /**
     * Schedule non-blocking async thumbnail generation when a post is published without a featured image.
     */
    public static function on_transition_post_status( string $new_status, string $old_status, \WP_Post $post ): void {
        if ( 'publish' !== $new_status || 'publish' === $old_status ) {
            return;
        }
        if ( wp_is_post_revision( $post->ID ) || wp_is_post_autosave( $post->ID ) ) {
            return;
        }
        if ( ! in_array( $post->post_type, self::TARGET_CPTS, true ) ) {
            return;
        }
        if ( has_post_thumbnail( $post->ID ) ) {
            return;
        }
        $cfg = self::get_config();
        if ( ! $cfg['enabled'] || ! $cfg['auto_on_publish'] || '' === $cfg['account_id'] || '' === $cfg['api_token'] ) {
            return;
        }
        if ( '1' === (string) get_post_meta( $post->ID, '_hs_cf_thumb_in_flight', true ) ) {
            return;
        }
        update_post_meta( $post->ID, '_hs_cf_thumb_in_flight', '1' );
        if ( ! wp_next_scheduled( self::CRON_HOOK_GENERATE, array( (int) $post->ID ) ) ) {
            wp_schedule_single_event( time() + 3, self::CRON_HOOK_GENERATE, array( (int) $post->ID ) );
        }
    }

    /**
     * Async Cron Worker: generates Cloudflare AI cover or falls back smoothly to Studio WebP v3.
     */
    public static function cron_generate_post_thumbnail( int $post_id ): void {
        delete_post_meta( $post_id, '_hs_cf_thumb_in_flight' );
        $post = get_post( $post_id );
        if ( ! $post instanceof \WP_Post || 'publish' !== $post->post_status ) {
            return;
        }
        if ( has_post_thumbnail( $post_id ) ) {
            return;
        }
        $cat_key = self::resolve_category_key( $post );
        $label   = (string) get_post_meta( $post_id, '_hs_english_visual_label', true );
        VisualAssetFactory::generate_and_attach_thumbnail( $post_id, (string) $post->post_title, $cat_key, $label, false );
    }

    /**
     * Generate a 1200x630 WebP thumbnail via Cloudflare Workers AI Flux-1-Schnell and attach it.
     * Returns attachment ID (>0) on success, or 0 on skip/quota/failure so caller can invoke Studio fallback.
     */
    public static function generate_for_post(
        int $post_id,
        string $title,
        string $category_key = 'tutorials',
        string $english_visual_label = '',
        bool $force_replace = false
    ): int {
        if ( $post_id <= 0 || ! self::is_ready_for_generation() ) {
            return 0;
        }

        if ( ! $force_replace && has_post_thumbnail( $post_id ) ) {
            return (int) get_post_thumbnail_id( $post_id );
        }

        $cfg         = self::get_config();
        $prompt_hash = md5( $title . '|' . $category_key . '|' . $english_visual_label );
        $prev_hash   = (string) get_post_meta( $post_id, '_hs_cf_thumb_hash', true );
        if ( ! $force_replace && $prev_hash === $prompt_hash && has_post_thumbnail( $post_id ) ) {
            return (int) get_post_thumbnail_id( $post_id );
        }

        // Brief burst throttle lock (only for background/cron runs, max 1 Cloudflare request per 2s)
        $rate_lock = (int) get_transient( 'hs_cf_thumb_burst_lock' );
        if ( ! $force_replace && $rate_lock > time() ) {
            sleep( 1 );
        }
        set_transient( 'hs_cf_thumb_burst_lock', time() + 2, 10 );

        $post   = get_post( $post_id );
        $prompt = self::build_visual_prompt(
            $title,
            $category_key,
            $english_visual_label,
            $post instanceof \WP_Post ? (string) $post->post_excerpt : '',
            $post instanceof \WP_Post ? (string) $post->post_content : ''
        );

        $t_start  = microtime( true );
        $endpoint = sprintf(
            'https://api.cloudflare.com/client/v4/accounts/%s/ai/run/%s',
            rawurlencode( $cfg['account_id'] ),
            self::MODEL_ID
        );

        $response = wp_remote_post(
            $endpoint,
            array(
                'timeout' => 45,
                'headers' => array(
                    'Authorization' => 'Bearer ' . $cfg['api_token'],
                    'Content-Type'  => 'application/json',
                    'Accept'        => 'application/json',
                ),
                'body'    => wp_json_encode(
                    array(
                        'prompt' => $prompt,
                        'steps'  => $cfg['steps'],
                        'seed'   => wp_rand( 1, 999999 ),
                    )
                ),
            )
        );

        $duration_ms = (int) round( ( microtime( true ) - $t_start ) * 1000 );

        if ( is_wp_error( $response ) ) {
            self::append_log( $post_id, $title, 'error', 0, $duration_ms, 'WP HTTP error: ' . $response->get_error_message() );
            return 0;
        }

        $http_code = (int) wp_remote_retrieve_response_code( $response );
        $raw_body  = (string) wp_remote_retrieve_body( $response );
        $ctype     = strtolower( (string) wp_remote_retrieve_header( $response, 'content-type' ) );

        if ( 429 === $http_code || 402 === $http_code ) {
            set_transient( self::TRANSIENT_COOLDOWN, time() + ( 15 * MINUTE_IN_SECONDS ), 15 * MINUTE_IN_SECONDS );
            self::append_log( $post_id, $title, 'quota_cooldown', 0, $duration_ms, 'HTTP ' . $http_code . ' rate/neuron cap hit — paused 15m.' );
            return 0;
        }

        $raw_binary = '';
        if ( 200 === $http_code && str_starts_with( $ctype, 'image/' ) && strlen( $raw_body ) > 2000 ) {
            $raw_binary = $raw_body;
        } else {
            $decoded = json_decode( $raw_body, true );
            if ( 200 !== $http_code || ! is_array( $decoded ) || empty( $decoded['success'] ) || empty( $decoded['result']['image'] ) ) {
                $err_msg = 'HTTP ' . $http_code;
                if ( is_array( $decoded ) && ! empty( $decoded['errors'][0]['message'] ) ) {
                    $err_msg .= ': ' . sanitize_text_field( (string) $decoded['errors'][0]['message'] );
                } elseif ( '' !== $raw_body && 200 !== $http_code ) {
                    $err_msg .= ': ' . substr( sanitize_text_field( wp_strip_all_tags( $raw_body ) ), 0, 90 );
                }
                if ( str_contains( strtolower( $err_msg ), 'neuron' ) || str_contains( strtolower( $err_msg ), 'limit' ) ) {
                    set_transient( self::TRANSIENT_COOLDOWN, time() + ( 30 * MINUTE_IN_SECONDS ), 30 * MINUTE_IN_SECONDS );
                }
                self::append_log( $post_id, $title, 'error', 0, $duration_ms, $err_msg );
                return 0;
            }

            $decoded_bin = base64_decode( (string) $decoded['result']['image'], true );
            if ( is_string( $decoded_bin ) ) {
                $raw_binary = $decoded_bin;
            }
        }

        if ( strlen( $raw_binary ) < 2000 ) {
            self::append_log( $post_id, $title, 'error', 0, $duration_ms, 'Invalid or empty image payload returned from Cloudflare.' );
            return 0;
        }

        // Convert to crisp 1200x630 (16:9) WebP with optional editorial pill badge
        $webp_data = self::process_to_editorial_webp( $raw_binary, $category_key, $cfg['overlay_branding'] );
        $ext       = $webp_data['ext'] ?? 'webp';
        $final_bin = $webp_data['binary'] ?? $raw_binary;

        $att_id = VisualAssetFactory::save_binary_to_media_library( $post_id, $final_bin, $title, 'cf-ai-cover', $ext );
        if ( $att_id <= 0 ) {
            self::append_log( $post_id, $title, 'error', 0, $duration_ms, 'Failed saving generated cover into WordPress Media Library.' );
            return 0;
        }

        $est_neurons = ( $cfg['steps'] * 22 ) + 36;
        self::increment_quota( $est_neurons );

        update_post_meta( $post_id, '_hs_cf_ai_generated', '1' );
        update_post_meta( $post_id, '_hs_cf_thumb_hash', $prompt_hash );
        update_post_meta( $att_id, '_hs_auto_cover_att', '1' );

        self::append_log(
            $post_id,
            $title,
            'ok',
            $est_neurons,
            $duration_ms,
            sprintf( 'Attached 1200x630 %s (#%d)', strtoupper( $ext ), $att_id )
        );

        return $att_id;
    }

    /**
     * Build a bright, cohesive English editorial art prompt tailored to topic keywords & category.
     */
    public static function build_visual_prompt(
        string $title,
        string $category_key = 'tutorials',
        string $english_visual_label = '',
        string $excerpt = '',
        string $content = ''
    ): string {
        $corpus = strtolower( trim( $title . ' ' . $english_visual_label . ' ' . wp_strip_all_tags( $excerpt ) . ' ' . mb_substr( wp_strip_all_tags( $content ), 0, 320 ) ) );

        $subject_hint = '';
        $keyword_scenes = array(
            'chrome|browser|zero-day|patch|cve|exploit|xss|csrf|sql' => 'a sleek glass browser window guarded by a glowing emerald cyber defense shield, digital lock icon, luminous circuit streams, soft coral alert accent spark',
            'firewall|waf|cloudflare|ddos|ssl|https|vpn|encryption' => 'an armored translucent crystal shield intercepting neon red threat packets over a calm teal network grid, modern cloud security illustration',
            'wordpress|plugin|theme|woocommerce|core web vitals|speed|litespeed' => 'modern floating modular web interface cards, clean browser dashboard widgets, emerald speed gauge dial, vibrant indigo and cyan studio lighting',
            'php|python|javascript|react|typescript|code|api|rest|docker' => 'isometric holographic code editor window surrounded by floating geometric nodes, glowing emerald syntax blocks, dark slate glass panel on bright studio gradient',
            'linux|ubuntu|server|nginx|apache|terminal|ssh|vps|cpanel' => 'sleek isometric cloud server rack with glowing turquoise status LEDs, terminal console card floating beside luminous fiber cables',
            'ai|gemini|llm|gpt|automation|neural|machine learning|bot' => 'crystalline glowing neural network core suspended in radiant violet and cyan space, minimalist futuristic AI automation sculpture',
            'samsung|iphone|pixel|xiaomi|oneplus|redmi|smartphone|phone|laptop|review' => 'studio product showcase of a sleek flagship smartphone angled dynamically over a vibrant neon gradient podium with camera lens ring highlights and clean minimal backdrop',
            'price|bdt|taka|specs|budget|comparison' => 'modern flagship tech hardware beside ascending luminous glass price analytics bars and glowing emerald badge, clean editorial commerce artwork',
            'career|roadmap|freelanc|salary|interview' => 'isometric glowing ascending milestone staircase leading toward a radiant golden horizon emblem and digital laptop workstation',
        );

        foreach ( $keyword_scenes as $pattern => $scene ) {
            if ( 1 === preg_match( '/(' . $pattern . ')/i', $corpus ) ) {
                $subject_hint = $scene;
                break;
            }
        }

        if ( '' === $subject_hint ) {
            $category_scenes = array(
                'cybersecurity'      => 'futuristic luminous teal cyber defense shield, encrypted hexagonal matrix, sleek glowing padlock emblem',
                'cyber'              => 'armored cyber lab security console with glowing holographic shield and crisp turquoise grid',
                'web-development'    => 'clean isometric modern web UI layers, browser mockup card, bright cobalt and cyan gradient atmosphere',
                'ai-engineering'     => 'luminous geometric AI neural core, glowing violet and electric cyan light trails',
                'linux-networking'   => 'isometric cloud server infrastructure, fiber optic light streams, sleek terminal badge',
                'coding-programming' => 'clean isometric software development workspace, floating colorful modular code blocks',
                'device_review'      => 'sleek modern consumer tech flagship device floating on luminous coral-to-amber studio backdrop',
                'device_price'       => 'sleek smartphone hardware paired with bright emerald value bar graphics in clean studio lighting',
                'tech_news'          => 'breaking tech editorial artwork with glowing digital globe pulse and vibrant orange-gold energy rings',
                'troubleshooting'    => 'precision glowing mechanical gear and diagnostic wrench inside a clean luminous glass badge',
                'hs_question'        => 'bright glowing speech and lightbulb knowledge prism connecting clean geometric nodes',
            );
            $subject_hint = $category_scenes[ $category_key ] ?? 'vibrant modern isometric tech illustration with glowing laptop core, layered glass UI panels and bright emerald-cyan atmosphere';
        }

        $ascii_context = trim( (string) preg_replace( '/\s+/', ' ', (string) preg_replace( '/[^\x20-\x7E]+/', ' ', $english_visual_label ?: $title ) ) );
        $topic_clause  = strlen( $ascii_context ) >= 6
            ? 'Conceptual theme: ' . substr( $ascii_context, 0, 110 ) . '. '
            : '';

        $prompt = sprintf(
            'High-craft vibrant modern editorial tech magazine cover illustration. %sFeatured subject: %s. Bright luminous jewel-tone color palette, clean studio lighting, smooth anti-aliased 3D glassmorphism and crisp isometric depth of field, centered balanced 16:9 composition with generous negative space. Strictly NO text, NO letters, NO numbers, NO watermarks, NO messy clutter.',
            $topic_clause,
            $subject_hint
        );

        return substr( $prompt, 0, 1800 );
    }

    /**
     * Center-crop raw square/rectangular AI image cleanly into 1200x630 WebP with optional subtle editorial badge.
     *
     * @return array{binary:string,ext:string}
     */
    private static function process_to_editorial_webp( string $raw_binary, string $category_key, bool $overlay_branding ): array {
        if ( ! function_exists( 'imagecreatefromstring' ) ) {
            return array( 'binary' => $raw_binary, 'ext' => 'jpg' );
        }

        $src = @imagecreatefromstring( $raw_binary );
        if ( ! $src ) {
            return array( 'binary' => $raw_binary, 'ext' => 'jpg' );
        }

        $sw = imagesx( $src );
        $sh = imagesy( $src );
        $tw = 1200;
        $th = 630;

        if ( $sw <= 0 || $sh <= 0 ) {
            imagedestroy( $src );
            return array( 'binary' => $raw_binary, 'ext' => 'jpg' );
        }

        // Compute upper-center 1200:630 crop box inside source image
        $target_ratio = $tw / $th;
        $src_ratio    = $sw / $sh;

        if ( $src_ratio > $target_ratio ) {
            $crop_h = $sh;
            $crop_w = (int) round( $sh * $target_ratio );
            $src_x  = (int) max( 0, floor( ( $sw - $crop_w ) / 2 ) );
            $src_y  = 0;
        } else {
            $crop_w = $sw;
            $crop_h = (int) round( $sw / $target_ratio );
            $src_x  = 0;
            $src_y  = (int) max( 0, floor( ( $sh - $crop_h ) * 0.44 ) );
        }

        $dst = imagecreatetruecolor( $tw, $th );
        if ( ! $dst ) {
            imagedestroy( $src );
            return array( 'binary' => $raw_binary, 'ext' => 'jpg' );
        }

        imagealphablending( $dst, true );
        imagecopyresampled( $dst, $src, 0, 0, $src_x, $src_y, $tw, $th, $crop_w, $crop_h );
        imagedestroy( $src );

        // Optional clean magazine pill + subtle corner brand mark using bundled TTF font
        if ( $overlay_branding && function_exists( 'imagettftext' ) ) {
            $font = VisualAssetFactory::find_ttf_font( false );
            if ( '' !== $font ) {
                $labels = array(
                    'cybersecurity'      => 'CYBERSECURITY',
                    'cyber'              => 'CYBER LAB',
                    'web-development'    => 'WEB & WP',
                    'ai-engineering'     => 'AI & AUTOMATION',
                    'linux-networking'   => 'LINUX & NET',
                    'coding-programming' => 'CODING & DEV',
                    'code'               => 'CODE VAULT',
                    'projects'           => 'PROJECT LAB',
                    'device_review'      => 'TECH REVIEW',
                    'device_price'       => 'PRICE & SPECS',
                    'tech_news'          => 'TECH PULSE',
                    'troubleshooting'    => 'ROOT CAUSE FIX',
                    'hs_question'        => 'COMMUNITY Q&A',
                    'tutorials'          => 'TUTORIAL GUIDE',
                );
                $badge_txt = $labels[ $category_key ] ?? 'EDITORIAL GUIDE';

                // Subtle bottom gradient edge scrim for brand readability
                for ( $y = $th - 72; $y < $th; $y++ ) {
                    $alpha = (int) round( 126 - ( ( $y - ( $th - 72 ) ) / 72 ) * 52 );
                    $scrim = imagecolorallocatealpha( $dst, 8, 15, 30, max( 40, min( 126, $alpha ) ) );
                    imageline( $dst, 0, $y, $tw, $y, $scrim );
                }

                // Crisp upper-left frosted dark pill
                $bbox   = @imagettfbbox( 14, 0, $font, $badge_txt );
                $txt_w  = is_array( $bbox ) ? abs( $bbox[4] - $bbox[0] ) : 140;
                $pill_w = $txt_w + 34;
                $pill_bg = imagecolorallocatealpha( $dst, 8, 15, 30, 28 );
                $pill_bd = imagecolorallocatealpha( $dst, 56, 189, 248, 35 );
                $white   = imagecolorallocate( $dst, 248, 250, 252 );
                $mint    = imagecolorallocate( $dst, 16, 185, 129 );

                imagefilledrectangle( $dst, 26, 24, 26 + $pill_w, 58, $pill_bg );
                imagerectangle( $dst, 26, 24, 26 + $pill_w, 58, $pill_bd );
                imagefilledellipse( $dst, 42, 41, 9, 9, $mint );
                @imagettftext( $dst, 13.5, 0, 54, 47, $white, $font, $badge_txt );

                // Subtle bottom-right publication watermark
                $brand_str = 'HACKERSSHIKKHOK.COM';
                $b_box     = @imagettfbbox( 12, 0, $font, $brand_str );
                $b_w       = is_array( $b_box ) ? abs( $b_box[4] - $b_box[0] ) : 170;
                $soft_w    = imagecolorallocatealpha( $dst, 248, 250, 252, 22 );
                @imagettftext( $dst, 12, 0, $tw - $b_w - 26, $th - 22, $soft_w, $font, $brand_str );
            }
        }

        ob_start();
        $ext = 'png';
        if ( function_exists( 'imagewebp' ) ) {
            imagewebp( $dst, null, 88 );
            $ext = 'webp';
        } else {
            imagepng( $dst, null, 6 );
        }
        $bin = (string) ob_get_clean();
        imagedestroy( $dst );

        if ( '' === $bin ) {
            return array( 'binary' => $raw_binary, 'ext' => 'jpg' );
        }
        return array( 'binary' => $bin, 'ext' => $ext );
    }

    /**
     * Live connection verification endpoint (0 Neurons consumed via Workers AI model catalog query).
     *
     * @return array<string,mixed>
     */
    public static function test_connection( string $account_id = '', string $api_token = '' ): array {
        $cfg     = self::get_config();
        $acc_raw = trim( $account_id );
        $acc_id  = '' !== $acc_raw ? (string) preg_replace( '/[^a-zA-Z0-9_-]/', '', $acc_raw ) : $cfg['account_id'];
        $tok_raw = self::sanitize_token( $api_token );
        $token   = '' !== $tok_raw ? $tok_raw : $cfg['api_token'];

        if ( '' === $acc_id || '' === $token ) {
            return array(
                'success' => false,
                'message' => 'Enter both Cloudflare Account ID and Workers AI Token first.',
            );
        }

        $t0  = microtime( true );
        $url = sprintf(
            'https://api.cloudflare.com/client/v4/accounts/%s/ai/models/search?search=flux-1-schnell',
            rawurlencode( $acc_id )
        );

        $res = wp_remote_get(
            $url,
            array(
                'timeout' => 20,
                'headers' => array(
                    'Authorization' => 'Bearer ' . $token,
                    'Accept'        => 'application/json',
                ),
            )
        );
        $ms = (int) round( ( microtime( true ) - $t0 ) * 1000 );

        if ( is_wp_error( $res ) ) {
            $msg = 'Network error: ' . $res->get_error_message();
            self::save_test_result( false, $msg );
            return array( 'success' => false, 'message' => $msg, 'duration_ms' => $ms );
        }

        $code = (int) wp_remote_retrieve_response_code( $res );
        $body = json_decode( (string) wp_remote_retrieve_body( $res ), true );

        if ( 200 === $code && is_array( $body ) && ! empty( $body['success'] ) ) {
            $found = false;
            foreach ( (array) ( $body['result'] ?? array() ) as $m ) {
                if ( isset( $m['name'] ) && str_contains( (string) $m['name'], 'flux-1-schnell' ) ) {
                    $found = true;
                    break;
                }
            }
            $msg = $found
                ? sprintf( 'Connected! @cf/black-forest-labs/flux-1-schnell verified in %dms (0 Neurons used).', $ms )
                : sprintf( 'Authenticated with Cloudflare Workers AI (%dms). Free tier ready.', $ms );
            self::save_test_result( true, $msg );
            return array( 'success' => true, 'message' => $msg, 'duration_ms' => $ms );
        }

        $err = 'HTTP ' . $code;
        if ( is_array( $body ) && ! empty( $body['errors'][0]['message'] ) ) {
            $err .= ': ' . sanitize_text_field( (string) $body['errors'][0]['message'] );
        }
        self::save_test_result( false, $err );
        return array( 'success' => false, 'message' => $err, 'duration_ms' => $ms );
    }

    private static function save_test_result( bool $ok, string $msg ): void {
        $cfg = self::get_config();
        $cfg['last_tested_at'] = gmdate( 'Y-m-d H:i:s' );
        $cfg['last_test_ok']   = $ok;
        $cfg['last_test_msg']  = substr( sanitize_text_field( $msg ), 0, 220 );
        update_option( self::OPT_CONFIG, $cfg, false );
    }

    /**
     * Save settings safely. Preserves existing API token when token field is left empty.
     *
     * @param array<string,mixed> $input
     * @return array<string,mixed>
     */
    public static function save_config( array $input ): array {
        $cfg               = self::get_config();
        $fresh_token_saved = false;

        if ( isset( $input['enabled'] ) ) {
            $cfg['enabled'] = ! empty( $input['enabled'] ) && '0' !== (string) $input['enabled'];
        }
        if ( isset( $input['account_id'] ) ) {
            $cfg['account_id'] = (string) preg_replace( '/[^a-zA-Z0-9_-]/', '', trim( (string) $input['account_id'] ) );
        }
        if ( isset( $input['api_token'] ) && '' !== trim( (string) $input['api_token'] ) ) {
            $new_tok = self::sanitize_token( (string) $input['api_token'] );
            if ( '' !== $new_tok && ! str_starts_with( $new_tok, '****' ) ) {
                $cfg['api_token']    = $new_tok;
                $fresh_token_saved   = true;
            }
        }
        if ( ( $fresh_token_saved || ( ! empty( $input['auto_enable'] ) && '0' !== (string) $input['auto_enable'] ) ) && '' !== $cfg['account_id'] && '' !== $cfg['api_token'] ) {
            $cfg['enabled'] = true;
        }
        if ( isset( $input['clear_token'] ) && ! empty( $input['clear_token'] ) ) {
            $cfg['api_token'] = '';
            $cfg['enabled']   = false;
        }
        if ( isset( $input['daily_cap'] ) ) {
            $cfg['daily_cap'] = max( 1, min( 60, (int) $input['daily_cap'] ) );
        }
        if ( isset( $input['steps'] ) ) {
            $cfg['steps'] = max( 2, min( 8, (int) $input['steps'] ) );
        }
        if ( isset( $input['auto_on_publish'] ) ) {
            $cfg['auto_on_publish'] = ! empty( $input['auto_on_publish'] ) && '0' !== (string) $input['auto_on_publish'];
        }
        if ( isset( $input['overlay_branding'] ) ) {
            $cfg['overlay_branding'] = ! empty( $input['overlay_branding'] ) && '0' !== (string) $input['overlay_branding'];
        }

        delete_transient( self::TRANSIENT_COOLDOWN );
        update_option( self::OPT_CONFIG, $cfg, false );
        return self::get_admin_snapshot();
    }

    private static function increment_quota( int $neurons ): void {
        $q = self::get_quota_state();
        $q['images_count'] = (int) $q['images_count'] + 1;
        $q['neurons_est']  = (int) $q['neurons_est'] + max( 50, $neurons );
        $q['last_run_utc'] = gmdate( 'H:i:s' );
        update_option( self::OPT_QUOTA, $q, false );
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    public static function get_logs(): array {
        $logs = get_option( self::OPT_LOGS, array() );
        return is_array( $logs ) ? $logs : array();
    }

    private static function append_log( int $post_id, string $title, string $status, int $neurons, int $duration_ms, string $msg ): void {
        $logs = self::get_logs();
        array_unshift(
            $logs,
            array(
                'time_utc'    => gmdate( 'm-d H:i:s' ),
                'post_id'     => $post_id,
                'title'       => wp_trim_words( sanitize_text_field( $title ), 6, '...' ),
                'status'      => sanitize_key( $status ),
                'neurons'     => $neurons,
                'duration_ms' => $duration_ms,
                'message'     => substr( sanitize_text_field( $msg ), 0, 140 ),
            )
        );
        update_option( self::OPT_LOGS, array_slice( $logs, 0, 40 ), false );
    }

    private static function resolve_category_key( \WP_Post $post ): string {
        $ptype = (string) $post->post_type;
        if ( 'post' !== $ptype ) {
            return $ptype;
        }
        $cats = get_the_category( (int) $post->ID );
        if ( ! empty( $cats ) && isset( $cats[0]->slug ) ) {
            return (string) $cats[0]->slug;
        }
        return 'tutorials';
    }

    /* -------------------------------------------------------------------------
     * REST & AJAX Endpoints (Strict manage_options + Nonce + Throttle)
     * ---------------------------------------------------------------------- */

    public static function register_rest_routes(): void {
        $perm = static fn(): bool => current_user_can( 'manage_options' );

        register_rest_route( 'hackersshikkhok/v1', '/cf-thumbnails/status', array(
            'methods'             => 'GET',
            'callback'            => static fn() => new \WP_REST_Response( array( 'success' => true, 'data' => self::get_admin_snapshot() ), 200 ),
            'permission_callback' => $perm,
        ) );

        register_rest_route( 'hackersshikkhok/v1', '/cf-thumbnails/save', array(
            'methods'             => 'POST',
            'callback'            => static function ( \WP_REST_Request $req ) {
                $params = $req->get_json_params();
                if ( ! is_array( $params ) || empty( $params ) ) {
                    $params = $req->get_params();
                }
                return new \WP_REST_Response( array( 'success' => true, 'data' => self::save_config( $params ) ), 200 );
            },
            'permission_callback' => $perm,
        ) );

        register_rest_route( 'hackersshikkhok/v1', '/cf-thumbnails/test', array(
            'methods'             => 'POST',
            'callback'            => static function ( \WP_REST_Request $req ) {
                $acc = sanitize_text_field( (string) ( $req->get_param( 'account_id' ) ?: '' ) );
                $tok = sanitize_text_field( (string) ( $req->get_param( 'api_token' ) ?: '' ) );
                $res = self::test_connection( $acc, $tok );
                $res['snapshot'] = self::get_admin_snapshot();
                return new \WP_REST_Response( array( 'success' => ! empty( $res['success'] ), 'data' => $res ), 200 );
            },
            'permission_callback' => $perm,
        ) );

        register_rest_route( 'hackersshikkhok/v1', '/cf-thumbnails/regenerate-post', array(
            'methods'             => 'POST',
            'callback'            => static function ( \WP_REST_Request $req ) {
                $pid = (int) $req->get_param( 'post_id' );
                $res = self::handle_manual_regenerate( $pid );
                return new \WP_REST_Response( array( 'success' => ! empty( $res['success'] ), 'data' => $res ), 200 );
            },
            'permission_callback' => $perm,
        ) );
    }

    public static function ajax_get_status(): void {
        check_ajax_referer( 'hs_bot_admin_nonce', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => 'Unauthorized' ), 403 );
        }
        wp_send_json_success( self::get_admin_snapshot() );
    }

    public static function ajax_save_config(): void {
        check_ajax_referer( 'hs_bot_admin_nonce', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => 'Unauthorized' ), 403 );
        }
        $input = wp_unslash( $_POST );
        wp_send_json_success( self::save_config( is_array( $input ) ? $input : array() ) );
    }

    public static function ajax_test_connection(): void {
        check_ajax_referer( 'hs_bot_admin_nonce', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => 'Unauthorized' ), 403 );
        }
        $acc = sanitize_text_field( wp_unslash( (string) ( $_POST['account_id'] ?? '' ) ) );
        $tok = sanitize_text_field( wp_unslash( (string) ( $_POST['api_token'] ?? '' ) ) );
        $res = self::test_connection( $acc, $tok );
        $res['snapshot'] = self::get_admin_snapshot();
        if ( ! empty( $res['success'] ) ) {
            wp_send_json_success( $res );
        }
        wp_send_json_error( $res );
    }

    public static function ajax_regenerate_post(): void {
        check_ajax_referer( 'hs_bot_admin_nonce', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => 'Unauthorized' ), 403 );
        }
        $pid = (int) ( $_POST['post_id'] ?? 0 );
        $res = self::handle_manual_regenerate( $pid );
        if ( ! empty( $res['success'] ) ) {
            wp_send_json_success( $res );
        }
        wp_send_json_error( $res );
    }

    /**
     * Execute manual single-post thumbnail generation from Admin Panel.
     *
     * @return array<string,mixed>
     */
    public static function handle_manual_regenerate( int $post_id ): array {
        if ( $post_id <= 0 ) {
            return array( 'success' => false, 'message' => 'Enter a valid numeric Post ID.' );
        }
        $post = get_post( $post_id );
        if ( ! $post instanceof \WP_Post ) {
            return array( 'success' => false, 'message' => 'Post #' . $post_id . ' not found.' );
        }
        if ( ! self::is_ready_for_generation() ) {
            $snap = self::get_admin_snapshot();
            return array(
                'success'  => false,
                'message'  => 'Cloudflare AI guard active (' . $snap['guard_state'] . '). Enable & add Account ID + Token or wait for UTC reset.',
                'snapshot' => $snap,
            );
        }

        $cat_key = self::resolve_category_key( $post );
        $label   = (string) get_post_meta( $post_id, '_hs_english_visual_label', true );
        $att_id  = VisualAssetFactory::generate_and_attach_thumbnail( $post_id, (string) $post->post_title, $cat_key, $label, true );
        $used_cf = ( '1' === (string) get_post_meta( $post_id, '_hs_cf_ai_generated', true ) );

        return array(
            'success'   => $att_id > 0,
            'post_id'   => $post_id,
            'att_id'    => $att_id,
            'source'    => $used_cf ? 'Cloudflare Flux-1-Schnell (Free)' : 'Studio v3 WebP',
            'thumb_url' => $att_id > 0 ? (string) ( wp_get_attachment_image_url( $att_id, 'medium_large' ) ?: wp_get_attachment_url( $att_id ) ) : '',
            'message'   => $att_id > 0
                ? sprintf( 'Generated #%d cover (%s) for Post #%d!', $att_id, $used_cf ? 'Cloudflare Flux-1-Schnell' : 'Studio Fallback', $post_id )
                : 'Failed to generate cover.',
            'snapshot'  => self::get_admin_snapshot(),
        );
    }
}
