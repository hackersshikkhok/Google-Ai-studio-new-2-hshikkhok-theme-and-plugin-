<?php
/**
 * VisualAssetFactory - Pro Editorial Featured Covers (1200x630 WebP), In-Article Infographics & Bulk Repair
 *
 * Designed for Google Discover, AdSense visual quality, and crisp mobile card thumbnails:
 * 1. Tier 1 (Optional Billing-Enabled AI Image): Uses Gemini Image API when billing-enabled key is present.
 * 2. Tier 2 (Pro 2x-Supersampled Studio Cover Renderer): 2400x1260 -> 1200x630 anti-aliased WebP with
 *    vibrant bright editorial gradients, frosted studio glass panels, category-bespoke vector illustrations
 *    (shield, code IDE, neural mesh, smartphone review gauge, BDT chart, radar pulse, diagnostic pipeline),
 *    and ZERO ugly bitmap micro-text. Clean TTF display only when a real system TTF exists.
 * 3. In-Article Visuals: Inline responsive SVG flowcharts, metric bar charts, comparison cards & terminal captures.
 * 4. Bulk Thumbnail Repair Engine: Batch-scans and upgrades missing or legacy dark covers across all CPTs.
 */

declare(strict_types=1);

namespace HackersShikkhok\Theme\Modules\AI;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class VisualAssetFactory {

    public const COVER_STUDIO_VERSION = '3.1';

    private const BULK_TARGET_CPTS = array(
        'post',
        'tutorials',
        'cyber',
        'troubleshooting',
        'projects',
        'code',
        'device_review',
        'device_price',
        'tech_news',
        'hs_course',
        'hs_cyber_lab',
        'hs_elite_challenge',
        'hs_question',
        'hs_tech_question',
        'hs_video',
        'hs_resource',
        'hs_notice',
    );

    /**
     * Vibrant, high-contrast studio gradients (bright/luminous jewel tones so cards pop cleanly on both light & dark UI).
     */
    private const CATEGORY_PALETTES = array(
        'cybersecurity' => array(
            'bg1'    => array( 6, 78, 59 ),     // Deep Teal Emerald
            'bg2'    => array( 13, 148, 136 ),  // Luminous Teal
            'bg3'    => array( 16, 185, 129 ),  // Bright Mint
            'accent' => array( 167, 243, 208 ),
            'chip'   => array( 5, 150, 105 ),
            'scene'  => 'shield',
            'tag'    => 'CYBERSECURITY DEFENSE',
        ),
        'cyber' => array(
            'bg1'    => array( 15, 76, 129 ),
            'bg2'    => array( 8, 145, 178 ),
            'bg3'    => array( 45, 212, 191 ),
            'accent' => array( 153, 246, 228 ),
            'chip'   => array( 13, 148, 136 ),
            'scene'  => 'shield',
            'tag'    => 'CYBER SECURITY LAB',
        ),
        'web-development' => array(
            'bg1'    => array( 30, 58, 138 ),
            'bg2'    => array( 37, 99, 235 ),
            'bg3'    => array( 56, 189, 248 ),
            'accent' => array( 186, 230, 253 ),
            'chip'   => array( 37, 99, 235 ),
            'scene'  => 'code_window',
            'tag'    => 'WEB & WORDPRESS',
        ),
        'projects' => array(
            'bg1'    => array( 49, 46, 129 ),
            'bg2'    => array( 79, 70, 229 ),
            'bg3'    => array( 96, 165, 250 ),
            'accent' => array( 199, 210, 254 ),
            'chip'   => array( 79, 70, 229 ),
            'scene'  => 'cards_stack',
            'tag'    => 'OPEN SOURCE PROJECT',
        ),
        'ai-engineering' => array(
            'bg1'    => array( 76, 29, 149 ),
            'bg2'    => array( 124, 58, 237 ),
            'bg3'    => array( 192, 132, 252 ),
            'accent' => array( 233, 213, 255 ),
            'chip'   => array( 124, 58, 237 ),
            'scene'  => 'neural',
            'tag'    => 'AI & AUTOMATION',
        ),
        'linux-networking' => array(
            'bg1'    => array( 12, 74, 110 ),
            'bg2'    => array( 2, 132, 199 ),
            'bg3'    => array( 56, 189, 248 ),
            'accent' => array( 253, 230, 138 ),
            'chip'   => array( 2, 132, 199 ),
            'scene'  => 'terminal_nodes',
            'tag'    => 'LINUX & NETWORKING',
        ),
        'cloud-devops' => array(
            'bg1'    => array( 15, 23, 42 ),
            'bg2'    => array( 14, 165, 233 ),
            'bg3'    => array( 56, 189, 248 ),
            'accent' => array( 186, 230, 253 ),
            'chip'   => array( 2, 132, 199 ),
            'scene'  => 'terminal_nodes',
            'tag'    => 'CLOUD & DEVOPS',
        ),
        'mobile-tech-apps' => array(
            'bg1'    => array( 13, 148, 136 ),
            'bg2'    => array( 20, 184, 166 ),
            'bg3'    => array( 94, 234, 212 ),
            'accent' => array( 204, 251, 241 ),
            'chip'   => array( 15, 118, 110 ),
            'scene'  => 'device_review',
            'tag'    => 'MOBILE TECH & APPS',
        ),
        'hardware-pc-builds' => array(
            'bg1'    => array( 55, 48, 163 ),
            'bg2'    => array( 79, 70, 229 ),
            'bg3'    => array( 129, 140, 248 ),
            'accent' => array( 224, 231, 255 ),
            'chip'   => array( 67, 56, 202 ),
            'scene'  => 'price_chart',
            'tag'    => 'HARDWARE & PC BUILDS',
        ),
        'coding-programming' => array(
            'bg1'    => array( 17, 94, 89 ),
            'bg2'    => array( 20, 184, 166 ),
            'bg3'    => array( 59, 130, 246 ),
            'accent' => array( 204, 251, 241 ),
            'chip'   => array( 13, 148, 136 ),
            'scene'  => 'code_window',
            'tag'    => 'CODING & DEV',
        ),
        'code' => array(
            'bg1'    => array( 30, 64, 175 ),
            'bg2'    => array( 14, 165, 233 ),
            'bg3'    => array( 52, 211, 153 ),
            'accent' => array( 224, 242, 254 ),
            'chip'   => array( 14, 116, 144 ),
            'scene'  => 'code_window',
            'tag'    => 'VERIFIED CODE VAULT',
        ),
        'tutorials' => array(
            'bg1'    => array( 29, 78, 216 ),
            'bg2'    => array( 14, 165, 233 ),
            'bg3'    => array( 45, 212, 191 ),
            'accent' => array( 224, 242, 254 ),
            'chip'   => array( 37, 99, 235 ),
            'scene'  => 'cards_stack',
            'tag'    => 'PRACTICAL GUIDE',
        ),
        'software-apps' => array(
            'bg1'    => array( 107, 33, 168 ),
            'bg2'    => array( 168, 85, 247 ),
            'bg3'    => array( 244, 114, 182 ),
            'accent' => array( 250, 232, 255 ),
            'chip'   => array( 147, 51, 234 ),
            'scene'  => 'cards_stack',
            'tag'    => 'SOFTWARE & APPS',
        ),
        'tech-career' => array(
            'bg1'    => array( 146, 64, 14 ),
            'bg2'    => array( 217, 119, 6 ),
            'bg3'    => array( 251, 191, 36 ),
            'accent' => array( 254, 243, 199 ),
            'chip'   => array( 217, 119, 6 ),
            'scene'  => 'price_chart',
            'tag'    => 'CAREER & ROADMAP',
        ),
        'device_review' => array(
            'bg1'    => array( 136, 19, 55 ),
            'bg2'    => array( 225, 29, 72 ),
            'bg3'    => array( 251, 146, 60 ),
            'accent' => array( 255, 228, 230 ),
            'chip'   => array( 225, 29, 72 ),
            'scene'  => 'device_review',
            'tag'    => 'DEVICE REVIEW',
        ),
        'device_price' => array(
            'bg1'    => array( 6, 95, 70 ),
            'bg2'    => array( 5, 150, 105 ),
            'bg3'    => array( 52, 211, 153 ),
            'accent' => array( 209, 250, 229 ),
            'chip'   => array( 5, 150, 105 ),
            'scene'  => 'price_chart',
            'tag'    => 'PRICE & SPECS BD',
        ),
        'tech_news' => array(
            'bg1'    => array( 159, 18, 57 ),
            'bg2'    => array( 234, 88, 12 ),
            'bg3'    => array( 251, 191, 36 ),
            'accent' => array( 255, 237, 213 ),
            'chip'   => array( 225, 29, 72 ),
            'scene'  => 'news_pulse',
            'tag'    => 'TECH PULSE',
        ),
        'troubleshooting' => array(
            'bg1'    => array( 180, 83, 9 ),
            'bg2'    => array( 234, 88, 12 ),
            'bg3'    => array( 245, 158, 11 ),
            'accent' => array( 254, 243, 199 ),
            'chip'   => array( 217, 119, 6 ),
            'scene'  => 'terminal_nodes',
            'tag'    => 'ROOT CAUSE FIX',
        ),
        'hs_question' => array(
            'bg1'    => array( 55, 48, 163 ),
            'bg2'    => array( 99, 102, 241 ),
            'bg3'    => array( 56, 189, 248 ),
            'accent' => array( 224, 231, 255 ),
            'chip'   => array( 79, 70, 229 ),
            'scene'  => 'qa_bubble',
            'tag'    => 'COMMUNITY Q&A SOLVED',
        ),
        'hs_tech_question' => array(
            'bg1'    => array( 30, 58, 138 ),
            'bg2'    => array( 59, 130, 246 ),
            'bg3'    => array( 45, 212, 191 ),
            'accent' => array( 191, 219, 254 ),
            'chip'   => array( 37, 99, 235 ),
            'scene'  => 'qa_bubble',
            'tag'    => 'TECH FORUM DISCUSSION',
        ),
        'hs_course' => array(
            'bg1'    => array( 49, 46, 129 ),
            'bg2'    => array( 109, 40, 217 ),
            'bg3'    => array( 56, 189, 248 ),
            'accent' => array( 221, 214, 254 ),
            'chip'   => array( 124, 58, 237 ),
            'scene'  => 'shield',
            'tag'    => 'ACADEMY COURSE',
        ),
        'hs_cyber_lab' => array(
            'bg1'    => array( 6, 78, 59 ),
            'bg2'    => array( 15, 118, 110 ),
            'bg3'    => array( 34, 211, 238 ),
            'accent' => array( 165, 243, 252 ),
            'chip'   => array( 13, 148, 136 ),
            'scene'  => 'terminal_nodes',
            'tag'    => 'HANDS-ON CYBER LAB',
        ),
        'hs_elite_challenge' => array(
            'bg1'    => array( 136, 19, 55 ),
            'bg2'    => array( 190, 24, 93 ),
            'bg3'    => array( 251, 146, 60 ),
            'accent' => array( 254, 215, 170 ),
            'chip'   => array( 225, 29, 72 ),
            'scene'  => 'shield',
            'tag'    => 'ELITE CTF CHALLENGE',
        ),
        'hs_video' => array(
            'bg1'    => array( 153, 27, 27 ),
            'bg2'    => array( 220, 38, 38 ),
            'bg3'    => array( 251, 146, 60 ),
            'accent' => array( 254, 226, 226 ),
            'chip'   => array( 220, 38, 38 ),
            'scene'  => 'news_pulse',
            'tag'    => 'VIDEO BRIEFING',
        ),
        'hs_resource' => array(
            'bg1'    => array( 14, 116, 144 ),
            'bg2'    => array( 6, 182, 212 ),
            'bg3'    => array( 52, 211, 153 ),
            'accent' => array( 207, 250, 254 ),
            'chip'   => array( 8, 145, 178 ),
            'scene'  => 'cards_stack',
            'tag'    => 'DOWNLOAD RESOURCE',
        ),
        'hs_notice' => array(
            'bg1'    => array( 146, 64, 14 ),
            'bg2'    => array( 217, 119, 6 ),
            'bg3'    => array( 253, 224, 71 ),
            'accent' => array( 254, 249, 195 ),
            'chip'   => array( 217, 119, 6 ),
            'scene'  => 'news_pulse',
            'tag'    => 'OFFICIAL NOTICE',
        ),
    );

    /**
     * Register AJAX, REST, and optional Cron hooks for Bulk Thumbnail Repair.
     */
    public static function register(): void {
        add_action( 'wp_ajax_hs_bulk_repair_thumbnails', array( self::class, 'ajax_bulk_repair_thumbnails' ) );
        add_action( 'wp_ajax_hs_get_thumbnail_audit', array( self::class, 'ajax_get_thumbnail_audit' ) );
        add_action( 'rest_api_init', array( self::class, 'register_rest_routes' ) );
    }

    public static function register_rest_routes(): void {
        $perm = static fn(): bool => current_user_can( 'manage_options' );
        register_rest_route( 'hackersshikkhok/v1', '/thumbnails/audit', array(
            'methods'             => 'GET',
            'callback'            => static fn() => new \WP_REST_Response( array( 'success' => true, 'data' => self::get_thumbnail_audit_stats() ), 200 ),
            'permission_callback' => $perm,
        ) );
        register_rest_route( 'hackersshikkhok/v1', '/thumbnails/bulk-repair', array(
            'methods'             => 'POST',
            'callback'            => static function ( \WP_REST_Request $req ) {
                $scope   = sanitize_key( (string) ( $req->get_param( 'scope' ) ?: 'all_unupgraded' ) );
                $limit   = max( 1, min( 20, (int) ( $req->get_param( 'limit' ) ?: 8 ) ) );
                $offset  = max( 0, (int) ( $req->get_param( 'offset' ) ?: 0 ) );
                $cf_only = ! empty( $req->get_param( 'cf_only' ) ) && '0' !== (string) $req->get_param( 'cf_only' );
                $res     = self::bulk_repair_thumbnails_batch( $scope, $limit, $offset, $cf_only );
                return new \WP_REST_Response( array( 'success' => true, 'data' => $res ), 200 );
            },
            'permission_callback' => $perm,
        ) );
    }

    public static function ajax_get_thumbnail_audit(): void {
        check_ajax_referer( 'hs_bot_admin_nonce', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => 'Unauthorized' ), 403 );
        }
        wp_send_json_success( self::get_thumbnail_audit_stats() );
    }

    public static function ajax_bulk_repair_thumbnails(): void {
        check_ajax_referer( 'hs_bot_admin_nonce', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => 'Unauthorized' ), 403 );
        }
        $scope   = sanitize_key( (string) ( $_POST['scope'] ?? 'all_unupgraded' ) );
        $limit   = max( 1, min( 20, (int) ( $_POST['limit'] ?? 8 ) ) );
        $offset  = max( 0, (int) ( $_POST['offset'] ?? 0 ) );
        $cf_only = ! empty( $_POST['cf_only'] ) && '0' !== (string) $_POST['cf_only'];
        wp_send_json_success( self::bulk_repair_thumbnails_batch( $scope, $limit, $offset, $cf_only ) );
    }

    /**
     * Audit thumbnail coverage & Studio v2 upgrade state across all published content CPTs.
     *
     * @return array<string,int>
     */
    public static function get_thumbnail_audit_stats(): array {
        global $wpdb;
        $placeholders = implode( ',', array_fill( 0, count( self::BULK_TARGET_CPTS ), '%s' ) );

        $total_published = (int) $wpdb->get_var( $wpdb->prepare(
            "SELECT COUNT(ID) FROM {$wpdb->posts} WHERE post_type IN ({$placeholders}) AND post_status = 'publish'",
            ...self::BULK_TARGET_CPTS
        ) );

        $missing_thumb = (int) $wpdb->get_var( $wpdb->prepare(
            "SELECT COUNT(p.ID) FROM {$wpdb->posts} p
             LEFT JOIN {$wpdb->postmeta} pt ON p.ID = pt.post_id AND pt.meta_key = '_thumbnail_id' AND pt.meta_value <> '' AND pt.meta_value <> '0'
             WHERE p.post_type IN ({$placeholders}) AND p.post_status = 'publish' AND pt.meta_id IS NULL",
            ...self::BULK_TARGET_CPTS
        ) );

        $upgraded_v2 = (int) $wpdb->get_var( $wpdb->prepare(
            "SELECT COUNT(DISTINCT p.ID) FROM {$wpdb->posts} p
             INNER JOIN {$wpdb->postmeta} pt ON p.ID = pt.post_id AND pt.meta_key = '_thumbnail_id' AND pt.meta_value <> '' AND pt.meta_value <> '0'
             LEFT JOIN {$wpdb->postmeta} sv ON p.ID = sv.post_id AND sv.meta_key = '_hs_thumb_studio_ver' AND sv.meta_value = %s
             LEFT JOIN {$wpdb->postmeta} cf ON p.ID = cf.post_id AND cf.meta_key = '_hs_cf_ai_generated' AND cf.meta_value = '1'
             WHERE p.post_type IN ({$placeholders}) AND p.post_status = 'publish' AND (sv.meta_id IS NOT NULL OR cf.meta_id IS NOT NULL)",
            self::COVER_STUDIO_VERSION,
            ...self::BULK_TARGET_CPTS
        ) );

        $legacy_or_dark = max( 0, $total_published - $missing_thumb - $upgraded_v2 );

        return array(
            'total_published' => $total_published,
            'missing_thumb'   => $missing_thumb,
            'legacy_or_dark'  => $legacy_or_dark,
            'needs_upgrade'   => $missing_thumb + $legacy_or_dark,
            'upgraded_v2'     => $upgraded_v2,
        );
    }

    /**
     * Batch-upgrade or repair featured thumbnails across published posts & CPTs cleanly without PHP timeouts.
     *
     * @return array<string,mixed>
     */
    public static function bulk_repair_thumbnails_batch( string $scope = 'all_unupgraded', int $limit = 8, int $offset = 0, bool $cf_only = false ): array {
        global $wpdb;
        @set_time_limit( 90 );

        $placeholders = implode( ',', array_fill( 0, count( self::BULK_TARGET_CPTS ), '%s' ) );

        if ( 'missing_only' === $scope ) {
            $sql_where  = "LEFT JOIN {$wpdb->postmeta} pt ON p.ID = pt.post_id AND pt.meta_key = '_thumbnail_id' AND pt.meta_value <> '' AND pt.meta_value <> '0'
                           WHERE p.post_type IN ({$placeholders}) AND p.post_status = 'publish' AND pt.meta_id IS NULL";
            $params     = self::BULK_TARGET_CPTS;
            $use_offset = 0;
        } elseif ( 'force_all' === $scope ) {
            $sql_where  = "WHERE p.post_type IN ({$placeholders}) AND p.post_status = 'publish'";
            $params     = self::BULK_TARGET_CPTS;
            $use_offset = $offset;
        } else {
            $sql_where  = "LEFT JOIN {$wpdb->postmeta} sv ON p.ID = sv.post_id AND sv.meta_key = '_hs_thumb_studio_ver' AND sv.meta_value = %s
                           LEFT JOIN {$wpdb->postmeta} cf ON p.ID = cf.post_id AND cf.meta_key = '_hs_cf_ai_generated' AND cf.meta_value = '1'
                           WHERE p.post_type IN ({$placeholders}) AND p.post_status = 'publish' AND sv.meta_id IS NULL AND cf.meta_id IS NULL";
            $params     = array_merge( array( self::COVER_STUDIO_VERSION ), self::BULK_TARGET_CPTS );
            $use_offset = 0;
        }

        $total_matching = (int) $wpdb->get_var( $wpdb->prepare(
            "SELECT COUNT(DISTINCT p.ID) FROM {$wpdb->posts} p {$sql_where}",
            ...$params
        ) );

        $query_params = array_merge( $params, array( $limit, $use_offset ) );
        $post_ids     = $wpdb->get_col( $wpdb->prepare(
            "SELECT DISTINCT p.ID FROM {$wpdb->posts} p {$sql_where} ORDER BY p.ID DESC LIMIT %d OFFSET %d",
            ...$query_params
        ) );

        $processed     = 0;
        $upgraded      = 0;
        $failed        = 0;
        $halted_reason = '';
        $items         = array();

        foreach ( (array) $post_ids as $raw_id ) {
            $pid = (int) $raw_id;
            if ( $pid <= 0 ) {
                continue;
            }
            if ( $cf_only && ( ! class_exists( CloudflareThumbnailEngine::class ) || ! CloudflareThumbnailEngine::is_ready_for_generation() ) ) {
                $cf_snap_now   = class_exists( CloudflareThumbnailEngine::class ) ? CloudflareThumbnailEngine::get_admin_snapshot() : array();
                $halted_reason = (string) ( $cf_snap_now['guard_state'] ?? 'unconfigured' );
                break;
            }

            $processed++;
            $p = get_post( $pid );
            if ( ! $p instanceof \WP_Post ) {
                $failed++;
                continue;
            }

            $cat_key = self::resolve_palette_key_for_post( $p );
            $label   = (string) get_post_meta( $pid, '_hs_english_visual_label', true );
            $att_id  = self::generate_and_attach_thumbnail( $pid, (string) $p->post_title, $cat_key, $label, true, ! $cf_only );

            if ( $att_id > 0 ) {
                $upgraded++;
                $used_cf = ( '1' === (string) get_post_meta( $pid, '_hs_cf_ai_generated', true ) );
                $items[] = array(
                    'id'        => $pid,
                    'title'     => wp_trim_words( $p->post_title, 7, '...' ),
                    'post_type' => $p->post_type,
                    'palette'   => $cat_key,
                    'source'    => $used_cf ? 'CF AI' : 'Studio v3.1',
                    'thumb_url' => (string) ( wp_get_attachment_image_url( $att_id, 'medium' ) ?: wp_get_attachment_url( $att_id ) ),
                );
            } else {
                $failed++;
                if ( $cf_only ) {
                    if ( ! class_exists( CloudflareThumbnailEngine::class ) || ! CloudflareThumbnailEngine::is_ready_for_generation() ) {
                        $cf_snap_now   = class_exists( CloudflareThumbnailEngine::class ) ? CloudflareThumbnailEngine::get_admin_snapshot() : array();
                        $halted_reason = (string) ( $cf_snap_now['guard_state'] ?? 'error' );
                        break;
                    }
                } else {
                    update_post_meta( $pid, '_hs_thumb_studio_ver', self::COVER_STUDIO_VERSION );
                }
            }
        }

        if ( 'force_all' === $scope ) {
            $next_offset = $use_offset + $processed;
            $remaining   = max( 0, $total_matching - $next_offset );
        } else {
            $next_offset = 0;
            $remaining   = max( 0, $total_matching - $upgraded );
        }

        $done = ( '' !== $halted_reason || 0 === $processed || $remaining <= 0 );
        if ( $done && $upgraded > 0 && function_exists( 'hs_purge_all_caches' ) ) {
            hs_purge_all_caches();
        }

        return array(
            'processed'     => $processed,
            'upgraded'      => $upgraded,
            'failed'        => $failed,
            'remaining'     => $remaining,
            'next_offset'   => $next_offset,
            'done'          => $done,
            'halted_reason' => $halted_reason,
            'items'         => $items,
            'audit'         => self::get_thumbnail_audit_stats(),
            'cf_snapshot'   => class_exists( CloudflareThumbnailEngine::class ) ? CloudflareThumbnailEngine::get_admin_snapshot() : array(),
        );
    }

    public static function resolve_palette_key_for_post( \WP_Post $post ): string {
        $ptype = (string) $post->post_type;
        if ( 'hs_course' === $ptype ) {
            $fac = (string) get_post_meta( (int) $post->ID, '_hs_category_id', true );
            $fac_map = array(
                'cyber-defense'       => 'cybersecurity',
                'fullstack-wordpress' => 'web-development',
                'python-automation'   => 'linux-networking',
                'ai-systems'          => 'ai-engineering',
            );
            if ( isset( $fac_map[ $fac ] ) ) {
                return $fac_map[ $fac ];
            }
            return 'hs_course';
        }
        if ( 'post' !== $ptype && isset( self::CATEGORY_PALETTES[ $ptype ] ) ) {
            return $ptype;
        }
        foreach ( array( 'category', 'news_category', 'hs_faculty', 'hs_topic' ) as $tax ) {
            $terms = get_the_terms( (int) $post->ID, $tax );
            if ( ! empty( $terms ) && ! is_wp_error( $terms ) && isset( $terms[0]->slug ) ) {
                $slug = (string) $terms[0]->slug;
                if ( isset( self::CATEGORY_PALETTES[ $slug ] ) ) {
                    return $slug;
                }
            }
        }
        if ( 'tech_news' === $ptype ) {
            return 'tech_news';
        }
        return 'tutorials';
    }

    /**
     * Generate and attach a bright, magazine-grade 1200x630 WebP Featured Image to a post.
     */
    public static function generate_and_attach_thumbnail( int $post_id, string $title, string $category_key = 'tutorials', string $english_visual_label = '', bool $force_replace = false, bool $allow_studio_fallback = true ): int {
        if ( $post_id <= 0 ) {
            return 0;
        }

        $existing_thumb_id = (int) get_post_thumbnail_id( $post_id );
        if ( ! $force_replace && $existing_thumb_id > 0 ) {
            return $existing_thumb_id;
        }

        // Priority 1: 100% Free Tier Cloudflare Workers AI (@cf/black-forest-labs/flux-1-schnell)
        if ( class_exists( CloudflareThumbnailEngine::class ) && CloudflareThumbnailEngine::is_ready_for_generation() ) {
            $cf_att_id = CloudflareThumbnailEngine::generate_for_post( $post_id, $title, $category_key, $english_visual_label, $force_replace );
            if ( $cf_att_id > 0 ) {
                self::commit_post_thumbnail( $post_id, $cf_att_id, $existing_thumb_id );
                return $cf_att_id;
            }
        }

        if ( ! $allow_studio_fallback ) {
            return 0;
        }

        // Priority 2: Guaranteed 2x-Supersampled Full-Bleed Editorial Artwork (2400x1260 -> 1200x630 WebP)
        $att_id = self::render_editorial_cover_attachment( $post_id, $title, $category_key, $english_visual_label );
        if ( $att_id > 0 ) {
            delete_post_meta( $post_id, '_hs_cf_ai_generated' );
            self::commit_post_thumbnail( $post_id, $att_id, $existing_thumb_id );
        }
        return $att_id;
    }

    private static function commit_post_thumbnail( int $post_id, int $new_att_id, int $old_att_id ): void {
        set_post_thumbnail( $post_id, $new_att_id );
        update_post_meta( $post_id, '_hs_thumb_studio_ver', self::COVER_STUDIO_VERSION );
        update_post_meta( $new_att_id, '_hs_auto_cover_att', '1' );

        // Clean up previous auto-generated cover only so human-uploaded media stays safe
        if ( $old_att_id > 0 && $old_att_id !== $new_att_id ) {
            $is_auto = ( '1' === (string) get_post_meta( $old_att_id, '_hs_auto_cover_att', true ) );
            $file    = (string) get_attached_file( $old_att_id );
            if ( $is_auto || str_contains( $file, '-editorial-cover-' ) || str_contains( $file, '-ai-cover-' ) || str_contains( $file, '-cf-ai-cover-' ) ) {
                wp_delete_attachment( $old_att_id, true );
            }
        }
    }

    /**
     * Render a luminous, anti-aliased 2x-supersampled 1200x630 WebP studio editorial cover.
     * Produces vibrant layered vector scenes that remain crisp even at 88px mobile card scale.
     */
    private static function render_editorial_cover_attachment( int $post_id, string $title, string $category_key, string $english_visual_label ): int {
        if ( ! function_exists( 'imagecreatetruecolor' ) ) {
            return 0;
        }

        // Render at 2x HiDPI (2400x1260) then bicubic-downsample to 1200x630 WebP
        $sw = 2400;
        $sh = 1260;
        $tw = 1200;
        $th = 630;

        $src = imagecreatetruecolor( $sw, $sh );
        if ( ! $src ) {
            return 0;
        }
        imagealphablending( $src, true );
        if ( function_exists( 'imageantialias' ) ) {
            @imageantialias( $src, true );
        }

        $pal     = self::CATEGORY_PALETTES[ $category_key ] ?? self::CATEGORY_PALETTES['tutorials'];
        $variant = abs( $post_id ) % 4;

        // 1. Rich Multi-Stop Jewel Gradient Canvas (bg1 -> bg2 -> bg3)
        for ( $y = 0; $y < $sh; $y += 4 ) {
            $t = $y / $sh;
            if ( $t < 0.52 ) {
                $k  = $t / 0.52;
                $cA = $pal['bg1'];
                $cB = $pal['bg2'];
            } else {
                $k  = ( $t - 0.52 ) / 0.48;
                $cA = $pal['bg2'];
                $cB = $pal['bg3'];
            }
            $r = (int) round( $cA[0] + ( $cB[0] - $cA[0] ) * $k );
            $g = (int) round( $cA[1] + ( $cB[1] - $cA[1] ) * $k );
            $b = (int) round( $cA[2] + ( $cB[2] - $cA[2] ) * $k );
            $col = imagecolorallocate( $src, max( 0, min( 255, $r ) ), max( 0, min( 255, $g ) ), max( 0, min( 255, $b ) ) );
            imagefilledrectangle( $src, 0, $y, $sw, $y + 4, $col );
        }

        // 2. Diagonal Translucent Light Shafts & Radial Spotlights (varies gently per post_id)
        $beam_col = imagecolorallocatealpha( $src, 255, 255, 255, 114 );
        $beam_pts = array(
            array( 280 + ( $variant * 180 ), 0, 820 + ( $variant * 180 ), 0, 1460 + ( $variant * 120 ), $sh, 920 + ( $variant * 120 ), $sh ),
            array( 1380 - ( $variant * 90 ), 0, 1740 - ( $variant * 90 ), 0, 2240 - ( $variant * 70 ), $sh, 1880 - ( $variant * 70 ), $sh ),
        );
        foreach ( $beam_pts as $poly ) {
            imagefilledpolygon( $src, $poly, $beam_col );
        }

        $glow_spots = array(
            array( 1200, 620 ),
            array( 1520, 460 ),
            array( 900, 480 ),
            array( 1260, 720 ),
        );
        list( $glow_cx, $glow_cy ) = $glow_spots[ $variant ];
        for ( $s = 16; $s >= 1; $s-- ) {
            $dia  = $s * 108;
            $alph = (int) min( 126, 108 + $s );
            $gcol = imagecolorallocatealpha( $src, 255, 255, 255, $alph );
            imagefilledellipse( $src, $glow_cx, $glow_cy, $dia, $dia, $gcol );
        }
        for ( $s = 10; $s >= 1; $s-- ) {
            $dia  = $s * 92;
            $alph = (int) min( 126, 112 + $s );
            $acol = imagecolorallocatealpha( $src, $pal['accent'][0], $pal['accent'][1], $pal['accent'][2], $alph );
            imagefilledellipse( $src, 360 + ( $variant * 140 ), 980, $dia, $dia, $acol );
        }

        // 3. Subtle Architectural Tech Grid + Dot Texture
        $grid_col = imagecolorallocatealpha( $src, 255, 255, 255, 118 );
        imagesetthickness( $src, 2 );
        for ( $gx = 160; $gx < $sw; $gx += 240 ) {
            imageline( $src, $gx, 0, $gx, $sh, $grid_col );
        }
        for ( $gy = 140; $gy < $sh; $gy += 240 ) {
            imageline( $src, 0, $gy, $sw, $gy, $grid_col );
        }
        imagesetthickness( $src, 1 );

        $dot_col = imagecolorallocatealpha( $src, 255, 255, 255, 102 );
        for ( $gx = 160; $gx < $sw - 80; $gx += 120 ) {
            for ( $gy = 140; $gy < $sh - 80; $gy += 120 ) {
                imagefilledellipse( $src, $gx, $gy, 7, 7, $dot_col );
            }
        }

        // 4. Full-Canvas Frosted Glass Frame (Zero white text box, zero cut-off headlines)
        $glass_shadow = imagecolorallocatealpha( $src, 8, 15, 30, 96 );
        $glass_fill   = imagecolorallocatealpha( $src, 255, 255, 255, 108 );
        $glass_border = imagecolorallocatealpha( $src, 255, 255, 255, 72 );
        $chip_bg      = imagecolorallocatealpha( $src, 8, 15, 30, 38 );
        $chip_border  = imagecolorallocatealpha( $src, $pal['accent'][0], $pal['accent'][1], $pal['accent'][2], 46 );
        $pure_white   = imagecolorallocate( $src, 255, 255, 255 );
        $accent_col   = imagecolorallocate( $src, $pal['accent'][0], $pal['accent'][1], $pal['accent'][2] );
        $mint_col     = imagecolorallocate( $src, $pal['bg3'][0], $pal['bg3'][1], $pal['bg3'][2] );
        $chip_col     = imagecolorallocate( $src, $pal['chip'][0], $pal['chip'][1], $pal['chip'][2] );

        self::draw_rounded_rect( $src, 84, 78, $sw - 68, $sh - 64, 46, $glass_shadow );
        self::draw_rounded_rect( $src, 72, 66, $sw - 80, $sh - 76, 46, $glass_fill );
        self::stroke_rounded_rect( $src, 72, 66, $sw - 80, $sh - 76, 46, 3, $glass_border );

        // 5. Symmetrical Frosted Ambient UI Bars Flanking the Vector Centerpiece
        $ui_dark_card = imagecolorallocatealpha( $src, 15, 23, 42, 48 );
        $ui_line_dim  = imagecolorallocatealpha( $src, 255, 255, 255, 86 );
        if ( 0 === $variant % 2 ) {
            // Left telemetry stack + Right node cluster
            self::draw_rounded_rect( $src, 160, 410, 560, 740, 28, $ui_dark_card );
            self::stroke_rounded_rect( $src, 160, 410, 560, 740, 28, 2, $glass_border );
            imagefilledellipse( $src, 214, 470, 26, 26, $mint_col );
            self::draw_rounded_rect( $src, 248, 458, 490, 482, 10, $accent_col );
            self::draw_rounded_rect( $src, 200, 535, 515, 562, 10, $ui_line_dim );
            self::draw_rounded_rect( $src, 200, 595, 430, 622, 10, $ui_line_dim );
            self::draw_rounded_rect( $src, 200, 655, 475, 682, 10, $chip_col );

            self::draw_rounded_rect( $src, 1840, 490, 2230, 820, 28, $ui_dark_card );
            self::stroke_rounded_rect( $src, 1840, 490, 2230, 820, 28, 2, $glass_border );
            self::draw_rounded_rect( $src, 1890, 545, 2170, 576, 12, $pure_white );
            self::draw_rounded_rect( $src, 1890, 610, 2100, 636, 10, $accent_col );
            self::draw_rounded_rect( $src, 1890, 668, 2140, 694, 10, $ui_line_dim );
            self::draw_rounded_rect( $src, 1890, 728, 2020, 754, 10, $mint_col );
        } else {
            // Diagonal balanced floating glass badges
            self::draw_rounded_rect( $src, 165, 660, 545, 920, 28, $ui_dark_card );
            self::stroke_rounded_rect( $src, 165, 660, 545, 920, 28, 2, $glass_border );
            imagefilledellipse( $src, 222, 724, 30, 30, $accent_col );
            self::draw_rounded_rect( $src, 260, 710, 480, 738, 12, $pure_white );
            self::draw_rounded_rect( $src, 208, 780, 498, 808, 10, $ui_line_dim );
            self::draw_rounded_rect( $src, 208, 836, 420, 864, 10, $mint_col );

            self::draw_rounded_rect( $src, 1855, 280, 2235, 535, 28, $ui_dark_card );
            self::stroke_rounded_rect( $src, 1855, 280, 2235, 535, 28, 2, $glass_border );
            self::draw_rounded_rect( $src, 1900, 336, 2180, 366, 12, $accent_col );
            self::draw_rounded_rect( $src, 1900, 400, 2120, 426, 10, $ui_line_dim );
            self::draw_rounded_rect( $src, 1900, 456, 2060, 482, 10, $mint_col );
        }

        // 6. Hero Vector Centerpiece Illustration (Crisp at both 1200x630 & 108px mobile thumbs)
        self::draw_category_vector_scene( $src, (string) $pal['scene'], 1200, 628, 1.44, $pal );

        // 7. Subtle Bottom Edge Scrim & Clean ASCII Category Pill + Domain Mark (zero broken glyphs or truncated titles)
        for ( $y = $sh - 160; $y < $sh; $y += 2 ) {
            $alpha = (int) round( 125 - ( ( $y - ( $sh - 160 ) ) / 160 ) * 55 );
            $scrim = imagecolorallocatealpha( $src, 8, 15, 30, max( 44, min( 126, $alpha ) ) );
            imagefilledrectangle( $src, 0, $y, $sw, $y + 2, $scrim );
        }

        $ttf_latin = self::find_ttf_font( false );
        if ( '' !== $ttf_latin && function_exists( 'imagettftext' ) ) {
            $tag_txt = (string) $pal['tag'];
            $bbox    = @imagettfbbox( 25, 0, $ttf_latin, $tag_txt );
            $txt_w   = is_array( $bbox ) ? abs( $bbox[4] - $bbox[0] ) : 280;
            $pill_x1 = 128;
            $pill_y1 = 114;
            $pill_x2 = $pill_x1 + $txt_w + 92;
            $pill_y2 = 186;

            self::draw_rounded_rect( $src, $pill_x1, $pill_y1, $pill_x2, $pill_y2, 36, $chip_bg );
            self::stroke_rounded_rect( $src, $pill_x1, $pill_y1, $pill_x2, $pill_y2, 36, 2, $chip_border );
            imagefilledellipse( $src, $pill_x1 + 36, 150, 18, 18, $mint_col );
            @imagettftext( $src, 24, 0, $pill_x1 + 60, 159, $pure_white, $ttf_latin, $tag_txt );

            $brand_str = 'HACKERSSHIKKHOK.COM';
            $b_box     = @imagettfbbox( 23, 0, $ttf_latin, $brand_str );
            $b_w       = is_array( $b_box ) ? abs( $b_box[4] - $b_box[0] ) : 340;
            $soft_w    = imagecolorallocatealpha( $src, 248, 250, 252, 22 );
            @imagettftext( $src, 23, 0, $sw - $b_w - 120, $sh - 102, $soft_w, $ttf_latin, $brand_str );
        }

        // 8. Bicubic downsample 2400x1260 -> 1200x630 WebP
        $dst = imagecreatetruecolor( $tw, $th );
        if ( ! $dst ) {
            imagedestroy( $src );
            return 0;
        }
        imagecopyresampled( $dst, $src, 0, 0, 0, 0, $tw, $th, $sw, $sh );
        imagedestroy( $src );

        ob_start();
        $ext = 'png';
        if ( function_exists( 'imagewebp' ) ) {
            imagewebp( $dst, null, 88 );
            $ext = 'webp';
        } else {
            imagepng( $dst, null, 6 );
        }
        $binary = (string) ob_get_clean();
        imagedestroy( $dst );

        if ( '' === $binary ) {
            return 0;
        }

        return self::save_binary_to_media_library( $post_id, $binary, $title, 'editorial-cover', $ext );
    }

    /**
     * Draw category-bespoke anti-aliased vector artwork inside the 2x supersampled canvas.
     */
    private static function draw_category_vector_scene( \GdImage $im, string $scene, int $cx, int $cy, float $s, array $pal ): void {
        $white     = imagecolorallocate( $im, 255, 255, 255 );
        $soft_w    = imagecolorallocatealpha( $im, 255, 255, 255, 36 );
        $slate     = imagecolorallocate( $im, 15, 23, 42 );
        $slate_mid = imagecolorallocate( $im, 51, 65, 85 );
        $primary   = imagecolorallocate( $im, $pal['bg2'][0], $pal['bg2'][1], $pal['bg2'][2] );
        $bright    = imagecolorallocate( $im, $pal['bg3'][0], $pal['bg3'][1], $pal['bg3'][2] );
        $accent    = imagecolorallocate( $im, $pal['accent'][0], $pal['accent'][1], $pal['accent'][2] );
        $amber     = imagecolorallocate( $im, 251, 191, 36 );
        $rose      = imagecolorallocate( $im, 244, 63, 94 );
        $emerald   = imagecolorallocate( $im, 16, 185, 129 );

        // Decorative orbital rings behind every vector hero
        imagesetthickness( $im, (int) round( 4 * $s ) );
        imageellipse( $im, $cx, $cy, (int) round( 540 * $s ), (int) round( 540 * $s ), $soft_w );
        imageellipse( $im, $cx, $cy, (int) round( 400 * $s ), (int) round( 400 * $s ), $soft_w );

        if ( 'shield' === $scene ) {
            // Security Shield + Checkmark + Orbiting Nodes
            $pts = array(
                $cx, (int) round( $cy - 210 * $s ),
                (int) round( $cx + 185 * $s ), (int) round( $cy - 140 * $s ),
                (int) round( $cx + 165 * $s ), (int) round( $cy + 65 * $s ),
                $cx, (int) round( $cy + 220 * $s ),
                (int) round( $cx - 165 * $s ), (int) round( $cy + 65 * $s ),
                (int) round( $cx - 185 * $s ), (int) round( $cy - 140 * $s ),
            );
            imagefilledpolygon( $im, $pts, $white );
            $inner = array(
                $cx, (int) round( $cy - 168 * $s ),
                (int) round( $cx + 144 * $s ), (int) round( $cy - 110 * $s ),
                (int) round( $cx + 128 * $s ), (int) round( $cy + 48 * $s ),
                $cx, (int) round( $cy + 174 * $s ),
                (int) round( $cx - 128 * $s ), (int) round( $cy + 48 * $s ),
                (int) round( $cx - 144 * $s ), (int) round( $cy - 110 * $s ),
            );
            imagefilledpolygon( $im, $inner, $primary );
            imagesetthickness( $im, (int) round( 22 * $s ) );
            imageline( $im, (int) round( $cx - 58 * $s ), (int) round( $cy + 8 * $s ), (int) round( $cx - 10 * $s ), (int) round( $cy + 58 * $s ), $white );
            imageline( $im, (int) round( $cx - 10 * $s ), (int) round( $cy + 58 * $s ), (int) round( $cx + 76 * $s ), (int) round( $cy - 44 * $s ), $accent );
        } elseif ( 'code_window' === $scene ) {
            $x1 = (int) round( $cx - 250 * $s );
            $y1 = (int) round( $cy - 170 * $s );
            $x2 = (int) round( $cx + 250 * $s );
            $y2 = (int) round( $cy + 170 * $s );
            self::draw_rounded_rect( $im, $x1, $y1, $x2, $y2, (int) round( 26 * $s ), $slate );
            self::draw_rounded_rect( $im, $x1, $y1, $x2, (int) round( $y1 + 56 * $s ), (int) round( 20 * $s ), $slate_mid );
            imagefilledellipse( $im, (int) round( $x1 + 36 * $s ), (int) round( $y1 + 28 * $s ), (int) round( 18 * $s ), (int) round( 18 * $s ), $rose );
            imagefilledellipse( $im, (int) round( $x1 + 68 * $s ), (int) round( $y1 + 28 * $s ), (int) round( 18 * $s ), (int) round( 18 * $s ), $amber );
            imagefilledellipse( $im, (int) round( $x1 + 100 * $s ), (int) round( $y1 + 28 * $s ), (int) round( 18 * $s ), (int) round( 18 * $s ), $emerald );
            $bars = array(
                array( 40, 140, 86, $bright ),
                array( 198, 320, 86, $accent ),
                array( 72, 260, 130, $amber ),
                array( 276, 420, 130, $white ),
                array( 72, 210, 174, $emerald ),
                array( 226, 390, 174, $bright ),
                array( 40, 180, 218, $rose ),
                array( 40, 310, 262, $accent ),
            );
            foreach ( $bars as $b ) {
                self::draw_rounded_rect( $im, (int) round( $x1 + $b[0] * $s ), (int) round( $y1 + $b[2] * $s ), (int) round( $x1 + $b[1] * $s ), (int) round( $y1 + ( $b[2] + 22 ) * $s ), (int) round( 10 * $s ), $b[3] );
            }
        } elseif ( 'device_review' === $scene ) {
            // Smartphone + Score Ring Badge
            $px1 = (int) round( $cx - 125 * $s );
            $py1 = (int) round( $cy - 220 * $s );
            $px2 = (int) round( $cx + 125 * $s );
            $py2 = (int) round( $cy + 220 * $s );
            self::draw_rounded_rect( $im, $px1, $py1, $px2, $py2, (int) round( 36 * $s ), $slate );
            self::draw_rounded_rect( $im, (int) round( $px1 + 16 * $s ), (int) round( $py1 + 16 * $s ), (int) round( $px2 - 16 * $s ), (int) round( $py2 - 16 * $s ), (int) round( 26 * $s ), $primary );
            self::draw_rounded_rect( $im, (int) round( $cx - 38 * $s ), (int) round( $py1 + 28 * $s ), (int) round( $cx + 38 * $s ), (int) round( $py1 + 44 * $s ), (int) round( 8 * $s ), $slate );
            // Floating verdict badge
            imagefilledellipse( $im, (int) round( $cx + 115 * $s ), (int) round( $cy + 95 * $s ), (int) round( 170 * $s ), (int) round( 170 * $s ), $white );
            imagesetthickness( $im, (int) round( 14 * $s ) );
            imagearc( $im, (int) round( $cx + 115 * $s ), (int) round( $cy + 95 * $s ), (int) round( 130 * $s ), (int) round( 130 * $s ), 0, 315, $emerald );
            imagefilledellipse( $im, (int) round( $cx + 115 * $s ), (int) round( $cy + 95 * $s ), (int) round( 64 * $s ), (int) round( 64 * $s ), $bright );
        } elseif ( 'price_chart' === $scene ) {
            // Valuation / Price Tag Bar Chart Card
            self::draw_rounded_rect( $im, (int) round( $cx - 240 * $s ), (int) round( $cy - 175 * $s ), (int) round( $cx + 240 * $s ), (int) round( $cy + 175 * $s ), (int) round( 30 * $s ), $white );
            $cols = array( 110, 175, 145, 225, 265 );
            foreach ( $cols as $i => $h_val ) {
                $bx1 = (int) round( $cx - 190 * $s + ( $i * 80 * $s ) );
                $bx2 = (int) round( $bx1 + 52 * $s );
                $by2 = (int) round( $cy + 125 * $s );
                $by1 = (int) round( $by2 - $h_val * $s );
                self::draw_rounded_rect( $im, $bx1, $by1, $bx2, $by2, (int) round( 12 * $s ), $i === 4 ? $emerald : $primary );
            }
            imagefilledellipse( $im, (int) round( $cx + 165 * $s ), (int) round( $cy - 135 * $s ), (int) round( 92 * $s ), (int) round( 92 * $s ), $amber );
        } elseif ( 'neural' === $scene ) {
            $nodes = array(
                array( -190, -110 ), array( -190, 110 ),
                array( 0, -180 ), array( 0, 0 ), array( 0, 180 ),
                array( 190, -100 ), array( 190, 100 ),
            );
            $edges = array( array( 0, 2 ), array( 0, 3 ), array( 1, 3 ), array( 1, 4 ), array( 2, 5 ), array( 3, 5 ), array( 3, 6 ), array( 4, 6 ), array( 2, 3 ), array( 3, 4 ) );
            imagesetthickness( $im, (int) round( 6 * $s ) );
            foreach ( $edges as $e ) {
                $a = $nodes[ $e[0] ];
                $b = $nodes[ $e[1] ];
                imageline( $im, (int) round( $cx + $a[0] * $s ), (int) round( $cy + $a[1] * $s ), (int) round( $cx + $b[0] * $s ), (int) round( $cy + $b[1] * $s ), $accent );
            }
            foreach ( $nodes as $idx => $n ) {
                $rad = ( 3 === $idx ? 82 : 48 ) * $s;
                imagefilledellipse( $im, (int) round( $cx + $n[0] * $s ), (int) round( $cy + $n[1] * $s ), (int) round( $rad + 14 * $s ), (int) round( $rad + 14 * $s ), $white );
                imagefilledellipse( $im, (int) round( $cx + $n[0] * $s ), (int) round( $cy + $n[1] * $s ), (int) round( $rad - 10 * $s ), (int) round( $rad - 10 * $s ), 3 === $idx ? $amber : $primary );
            }
        } elseif ( 'news_pulse' === $scene ) {
            self::draw_rounded_rect( $im, (int) round( $cx - 245 * $s ), (int) round( $cy - 165 * $s ), (int) round( $cx + 245 * $s ), (int) round( $cy + 165 * $s ), (int) round( 30 * $s ), $white );
            imagesetthickness( $im, (int) round( 14 * $s ) );
            $pts = array( -190, 20, -120, 20, -80, -70, -35, 85, 15, -100, 65, 55, 110, -15, 190, -15 );
            for ( $i = 0; $i < count( $pts ) - 2; $i += 2 ) {
                imageline( $im, (int) round( $cx + $pts[ $i ] * $s ), (int) round( $cy + $pts[ $i + 1 ] * $s ), (int) round( $cx + $pts[ $i + 2 ] * $s ), (int) round( $cy + $pts[ $i + 3 ] * $s ), $rose );
            }
            imagefilledellipse( $im, (int) round( $cx + 190 * $s ), (int) round( $cy - 15 * $s ), (int) round( 34 * $s ), (int) round( 34 * $s ), $amber );
        } elseif ( 'terminal_nodes' === $scene ) {
            self::draw_rounded_rect( $im, (int) round( $cx - 235 * $s ), (int) round( $cy - 155 * $s ), (int) round( $cx + 235 * $s ), (int) round( $cy + 155 * $s ), (int) round( 28 * $s ), $slate );
            imagesetthickness( $im, (int) round( 14 * $s ) );
            imageline( $im, (int) round( $cx - 170 * $s ), (int) round( $cy - 60 * $s ), (int) round( $cx - 118 * $s ), (int) round( $cy - 20 * $s ), $emerald );
            imageline( $im, (int) round( $cx - 118 * $s ), (int) round( $cy - 20 * $s ), (int) round( $cx - 170 * $s ), (int) round( $cy + 20 * $s ), $emerald );
            self::draw_rounded_rect( $im, (int) round( $cx - 86 * $s ), (int) round( $cy - 34 * $s ), (int) round( $cx + 140 * $s ), (int) round( $cy - 8 * $s ), (int) round( 10 * $s ), $white );
            self::draw_rounded_rect( $im, (int) round( $cx - 170 * $s ), (int) round( $cy + 58 * $s ), (int) round( $cx + 90 * $s ), (int) round( $cy + 84 * $s ), (int) round( 10 * $s ), $accent );
        } else {
            // cards_stack / qa_bubble
            self::draw_rounded_rect( $im, (int) round( $cx - 210 * $s ), (int) round( $cy - 165 * $s ), (int) round( $cx + 140 * $s ), (int) round( $cy + 100 * $s ), (int) round( 28 * $s ), $soft_w );
            self::draw_rounded_rect( $im, (int) round( $cx - 150 * $s ), (int) round( $cy - 105 * $s ), (int) round( $cx + 210 * $s ), (int) round( $cy + 165 * $s ), (int) round( 28 * $s ), $white );
            self::draw_rounded_rect( $im, (int) round( $cx - 100 * $s ), (int) round( $cy - 52 * $s ), (int) round( $cx + 150 * $s ), (int) round( $cy - 18 * $s ), (int) round( 12 * $s ), $primary );
            self::draw_rounded_rect( $im, (int) round( $cx - 100 * $s ), (int) round( $cy + 8 * $s ), (int) round( $cx + 95 * $s ), (int) round( $cy + 36 * $s ), (int) round( 10 * $s ), $slate_mid );
            self::draw_rounded_rect( $im, (int) round( $cx - 100 * $s ), (int) round( $cy + 62 * $s ), (int) round( $cx + 160 * $s ), (int) round( $cy + 90 * $s ), (int) round( 10 * $s ), $bright );
        }

        imagesetthickness( $im, 1 );
    }

    private static function draw_rounded_rect( \GdImage $im, int $x1, int $y1, int $x2, int $y2, int $r, int $color ): void {
        $r = max( 0, min( $r, (int) ( ( $x2 - $x1 ) / 2 ), (int) ( ( $y2 - $y1 ) / 2 ) ) );
        imagefilledrectangle( $im, $x1 + $r, $y1, $x2 - $r, $y2, $color );
        imagefilledrectangle( $im, $x1, $y1 + $r, $x2, $y2 - $r, $color );
        if ( $r > 0 ) {
            $d = $r * 2;
            imagefilledellipse( $im, $x1 + $r, $y1 + $r, $d, $d, $color );
            imagefilledellipse( $im, $x2 - $r, $y1 + $r, $d, $d, $color );
            imagefilledellipse( $im, $x1 + $r, $y2 - $r, $d, $d, $color );
            imagefilledellipse( $im, $x2 - $r, $y2 - $r, $d, $d, $color );
        }
    }

    private static function stroke_rounded_rect( \GdImage $im, int $x1, int $y1, int $x2, int $y2, int $r, int $thick, int $color ): void {
        imagesetthickness( $im, $thick );
        imageline( $im, $x1 + $r, $y1, $x2 - $r, $y1, $color );
        imageline( $im, $x1 + $r, $y2, $x2 - $r, $y2, $color );
        imageline( $im, $x1, $y1 + $r, $x1, $y2 - $r, $color );
        imageline( $im, $x2, $y1 + $r, $x2, $y2 - $r, $color );
        if ( $r > 0 ) {
            $d = $r * 2;
            imagearc( $im, $x1 + $r, $y1 + $r, $d, $d, 180, 270, $color );
            imagearc( $im, $x2 - $r, $y1 + $r, $d, $d, 270, 360, $color );
            imagearc( $im, $x1 + $r, $y2 - $r, $d, $d, 90, 180, $color );
            imagearc( $im, $x2 - $r, $y2 - $r, $d, $d, 0, 90, $color );
        }
        imagesetthickness( $im, 1 );
    }

    /**
     * Generate a clean Terminal / Code Screenshot WebP/PNG attachment to embed inside articles.
     */
    public static function generate_terminal_screenshot_html( int $post_id, string $caption, string $command_line, string $output_sample = '' ): string {
        if ( ! function_exists( 'imagecreatetruecolor' ) || '' === trim( $command_line ) ) {
            return '';
        }

        $w  = 960;
        $h  = 340;
        $im = imagecreatetruecolor( $w, $h );
        if ( ! $im ) {
            return '';
        }

        $bg      = imagecolorallocate( $im, 11, 17, 32 );
        $bar     = imagecolorallocate( $im, 30, 41, 59 );
        $border  = imagecolorallocate( $im, 51, 65, 85 );
        $dot_r   = imagecolorallocate( $im, 244, 63, 94 );
        $dot_y   = imagecolorallocate( $im, 245, 158, 11 );
        $dot_g   = imagecolorallocate( $im, 16, 185, 129 );
        $prompt  = imagecolorallocate( $im, 16, 185, 129 );
        $txt     = imagecolorallocate( $im, 226, 232, 240 );
        $sub_txt = imagecolorallocate( $im, 148, 163, 184 );

        imagefilledrectangle( $im, 0, 0, $w, $h, $bg );
        imagefilledrectangle( $im, 0, 0, $w, 42, $bar );
        imagerectangle( $im, 0, 0, $w - 1, $h - 1, $border );

        imagefilledellipse( $im, 24, 21, 12, 12, $dot_r );
        imagefilledellipse( $im, 46, 21, 12, 12, $dot_y );
        imagefilledellipse( $im, 68, 21, 12, 12, $dot_g );

        $safe_cap = preg_replace( '/[^\x20-\x7E]/', '', $caption ) ?: 'bash — terminal-verification';
        imagestring( $im, 3, 92, 14, substr( $safe_cap, 0, 75 ), $sub_txt );

        $cmd_clean = preg_replace( '/[^\x20-\x7E\n]/', '', $command_line );
        $cmd_lines = array_slice( explode( "\n", str_replace( "\r", '', (string) $cmd_clean ) ), 0, 4 );
        $y = 70;
        foreach ( $cmd_lines as $i => $ln ) {
            $prefix = ( 0 === $i ) ? '$ ' : '  ';
            imagestring( $im, 4, 26, $y, substr( $prefix . $ln, 0, 96 ), 0 === $i ? $prompt : $txt );
            $y += 28;
        }

        if ( '' !== trim( $output_sample ) ) {
            $out_clean = preg_replace( '/[^\x20-\x7E\n]/', '', $output_sample );
            $out_lines = array_slice( explode( "\n", str_replace( "\r", '', (string) $out_clean ) ), 0, 5 );
            $y += 10;
            foreach ( $out_lines as $ln ) {
                imagestring( $im, 3, 26, $y, substr( $ln, 0, 102 ), $sub_txt );
                $y += 22;
            }
        }

        ob_start();
        $ext = 'png';
        if ( function_exists( 'imagewebp' ) ) {
            imagewebp( $im, null, 85 );
            $ext = 'webp';
        } else {
            imagepng( $im, null, 6 );
        }
        $binary = (string) ob_get_clean();
        imagedestroy( $im );

        if ( '' === $binary ) {
            return '';
        }

        $att_id = self::save_binary_to_media_library( $post_id, $binary, $caption, 'terminal-capture', $ext );
        if ( $att_id <= 0 ) {
            return '';
        }

        $url = wp_get_attachment_url( $att_id );
        if ( ! $url ) {
            return '';
        }

        return sprintf(
            '<figure class="hs-art-figure"><img src="%s" alt="%s" width="960" height="340" loading="lazy" decoding="async" /><figcaption>%s</figcaption></figure>',
            esc_url( $url ),
            esc_attr( $caption ),
            esc_html( $caption )
        );
    }

    /**
     * Build a crisp, zero-HTTP Light/Dark Adaptive Inline SVG Architecture Flowchart (< 2.5KB).
     */
    public static function build_inline_svg_diagram( string $diagram_title, array $steps, string $accent = '#10B981' ): string {
        $steps = array_values( array_filter( array_map( static function ( string $s ): string {
            $clean = trim( (string) preg_replace( '/[^\x20-\x7E]/', '', $s ) );
            return substr( $clean, 0, 22 );
        }, $steps ) ) );

        if ( count( $steps ) < 2 ) {
            $steps = array( '1. Input & Intent', '2. Security Check', '3. Core Execution', '4. Verified Output' );
        }
        $steps = array_slice( $steps, 0, 4 );
        $count = count( $steps );

        $box_w   = 180;
        $gap     = 36;
        $total_w = ( $count * $box_w ) + ( ( $count - 1 ) * $gap ) + 48;
        $title   = esc_html( substr( preg_replace( '/[^\x20-\x7E]/', '', $diagram_title ) ?: 'System Workflow Architecture', 0, 64 ) );
        $acc     = esc_attr( $accent );

        $nodes_svg = '';
        for ( $i = 0; $i < $count; $i++ ) {
            $x     = 24 + ( $i * ( $box_w + $gap ) );
            $label = esc_html( $steps[ $i ] );
            $nodes_svg .= sprintf(
                '<g><rect class="hs-svg-node" x="%d" y="44" width="%d" height="58" rx="10" fill="#FFFFFF" stroke="%s" stroke-width="1.6"/>' .
                '<text class="hs-svg-ink" x="%d" y="78" text-anchor="middle" fill="#0F172A" font-size="12.5" font-weight="700" font-family="ui-monospace,SFMono-Regular,Menlo,monospace">%s</text></g>',
                $x,
                $box_w,
                $acc,
                $x + (int) ( $box_w / 2 ),
                $label
            );
            if ( $i < $count - 1 ) {
                $ax1 = $x + $box_w + 4;
                $ax2 = $x + $box_w + $gap - 4;
                $nodes_svg .= sprintf(
                    '<line x1="%d" y1="73" x2="%d" y2="73" stroke="%s" stroke-width="2" stroke-dasharray="4 3"/>' .
                    '<polygon points="%d,68 %d,73 %d,78" fill="%s"/>',
                    $ax1,
                    $ax2 - 6,
                    $acc,
                    $ax2 - 7,
                    $ax2,
                    $ax2 - 7,
                    $acc
                );
            }
        }

        return sprintf(
            '<figure class="hs-art-diagram"><svg viewBox="0 0 %d 126" width="%d" height="126" style="display:block;width:100%%;max-width:100%%;height:auto;" role="img" aria-label="%s" xmlns="http://www.w3.org/2000/svg">' .
            '<rect class="hs-svg-canvas" width="%d" height="126" rx="14" fill="#F8FAFC" stroke="#CBD5E1" stroke-width="1.2"/>' .
            '<text class="hs-svg-accent" x="24" y="26" fill="%s" font-size="11.5" font-weight="800" font-family="ui-monospace,monospace">ARCHITECTURE FLOW · %s</text>%s</svg></figure>',
            $total_w,
            $total_w,
            esc_attr( $title ),
            $total_w,
            $acc,
            strtoupper( $title ),
            $nodes_svg
        );
    }

    /**
     * Build a responsive Light/Dark Adaptive Inline SVG Benchmark / Metric Bar Chart Graphic (< 2.5KB).
     *
     * @param string                         $chart_title
     * @param array<int,array<string,mixed>> $bars [ ['label' => '...', 'score' => 88] ]
     */
    public static function build_inline_metric_bars_svg( string $chart_title, array $bars, string $accent = '#38BDF8' ): string {
        $clean_bars = array();
        foreach ( array_slice( $bars, 0, 5 ) as $b ) {
            if ( ! is_array( $b ) ) {
                continue;
            }
            $lbl = trim( (string) preg_replace( '/[^\x20-\x7E]/', '', (string) ( $b['label'] ?? '' ) ) );
            $val = max( 10, min( 100, (int) ( $b['score'] ?? 80 ) ) );
            if ( '' !== $lbl ) {
                $clean_bars[] = array( 'label' => substr( $lbl, 0, 26 ), 'score' => $val );
            }
        }
        if ( count( $clean_bars ) < 2 ) {
            return '';
        }

        $w      = 760;
        $row_h  = 34;
        $h      = 56 + ( count( $clean_bars ) * $row_h );
        $title  = esc_html( substr( preg_replace( '/[^\x20-\x7E]/', '', $chart_title ) ?: 'Performance & Capability Matrix', 0, 56 ) );
        $acc    = esc_attr( $accent );

        $rows_svg = '';
        foreach ( $clean_bars as $idx => $item ) {
            $y     = 48 + ( $idx * $row_h );
            $bar_w = (int) round( 380 * ( $item['score'] / 100 ) );
            $rows_svg .= sprintf(
                '<text class="hs-svg-ink" x="24" y="%d" fill="#0F172A" font-size="12" font-weight="700" font-family="ui-monospace,monospace">%s</text>' .
                '<rect class="hs-svg-track" x="250" y="%d" width="380" height="14" rx="7" fill="#E2E8F0"/>' .
                '<rect class="hs-svg-bar" x="250" y="%d" width="%d" height="14" rx="7" fill="%s"/>' .
                '<text class="hs-svg-accent" x="646" y="%d" fill="%s" font-size="12" font-weight="800" font-family="ui-monospace,monospace">%d%%</text>',
                $y + 11,
                esc_html( $item['label'] ),
                $y,
                $y,
                $bar_w,
                $acc,
                $y + 11,
                $acc,
                $item['score']
            );
        }

        return sprintf(
            '<figure class="hs-art-diagram"><svg viewBox="0 0 %d %d" width="%d" height="%d" style="display:block;width:100%%;max-width:100%%;height:auto;" role="img" aria-label="%s" xmlns="http://www.w3.org/2000/svg">' .
            '<rect class="hs-svg-canvas" width="%d" height="%d" rx="14" fill="#F8FAFC" stroke="#CBD5E1" stroke-width="1.2"/>' .
            '<text class="hs-svg-accent" x="24" y="28" fill="%s" font-size="11.5" font-weight="800" font-family="ui-monospace,monospace">BENCHMARK &amp; METRIC MATRIX · %s</text>%s</svg></figure>',
            $w,
            $h,
            $w,
            $h,
            esc_attr( $title ),
            $w,
            $h,
            $acc,
            strtoupper( $title ),
            $rows_svg
        );
    }

    /**
     * Build a Light/Dark Adaptive 3-pillar visual matrix card SVG for checklists, comparison breakdowns, or decision tiers.
     *
     * @param string                         $title
     * @param array<int,array<string,string>> $cards [ ['tag' => '...', 'title' => '...', 'note' => '...'] ]
     */
    public static function build_inline_callout_infographic_svg( string $title, array $cards, string $accent = '#10B981' ): string {
        $clean = array();
        foreach ( array_slice( $cards, 0, 3 ) as $c ) {
            if ( ! is_array( $c ) ) {
                continue;
            }
            $tag  = substr( trim( (string) preg_replace( '/[^\x20-\x7E]/', '', (string) ( $c['tag'] ?? 'TIER' ) ) ), 0, 14 );
            $head = substr( trim( (string) preg_replace( '/[^\x20-\x7E]/', '', (string) ( $c['title'] ?? '' ) ) ), 0, 22 );
            $note = substr( trim( (string) preg_replace( '/[^\x20-\x7E]/', '', (string) ( $c['note'] ?? '' ) ) ), 0, 28 );
            if ( '' !== $head ) {
                $clean[] = array( 'tag' => $tag ?: 'STEP', 'title' => $head, 'note' => $note );
            }
        }
        if ( count( $clean ) < 2 ) {
            return '';
        }

        $w     = 760;
        $cw    = 224;
        $gap   = 20;
        $acc   = esc_attr( $accent );
        $t_str = esc_html( substr( preg_replace( '/[^\x20-\x7E]/', '', $title ) ?: 'Decision Summary', 0, 56 ) );

        $cards_svg = '';
        foreach ( $clean as $i => $item ) {
            $x = 24 + ( $i * ( $cw + $gap ) );
            $cards_svg .= sprintf(
                '<rect class="hs-svg-node" x="%d" y="44" width="%d" height="86" rx="10" fill="#FFFFFF" stroke="#CBD5E1" stroke-width="1.2"/>' .
                '<text class="hs-svg-accent" x="%d" y="64" fill="%s" font-size="10.5" font-weight="800" font-family="ui-monospace,monospace">%s</text>' .
                '<text class="hs-svg-ink" x="%d" y="88" fill="#0F172A" font-size="13" font-weight="800" font-family="ui-sans-serif,system-ui,sans-serif">%s</text>' .
                '<text class="hs-svg-muted" x="%d" y="110" fill="#475569" font-size="11" font-family="ui-sans-serif,system-ui,sans-serif">%s</text>',
                $x,
                $cw,
                $x + 14,
                $acc,
                esc_html( strtoupper( $item['tag'] ) ),
                $x + 14,
                esc_html( $item['title'] ),
                $x + 14,
                esc_html( $item['note'] )
            );
        }

        return sprintf(
            '<figure class="hs-art-diagram"><svg viewBox="0 0 %d 148" width="%d" height="148" style="display:block;width:100%%;max-width:100%%;height:auto;" role="img" aria-label="%s" xmlns="http://www.w3.org/2000/svg">' .
            '<rect class="hs-svg-canvas" width="%d" height="148" rx="14" fill="#F8FAFC" stroke="#CBD5E1" stroke-width="1.2"/>' .
            '<text class="hs-svg-accent" x="24" y="27" fill="%s" font-size="11.5" font-weight="800" font-family="ui-monospace,monospace">VISUAL SNAPSHOT · %s</text>%s</svg></figure>',
            $w,
            $w,
            esc_attr( $t_str ),
            $w,
            $acc,
            strtoupper( $t_str ),
            $cards_svg
        );
    }

    public static function save_binary_to_media_library( int $post_id, string $binary, string $title, string $prefix = 'cover', string $ext = 'webp' ): int {
        require_once ABSPATH . 'wp-admin/includes/file.php';
        require_once ABSPATH . 'wp-admin/includes/media.php';
        require_once ABSPATH . 'wp-admin/includes/image.php';

        $slug = sanitize_title( $title );
        if ( '' === $slug ) {
            $slug = 'article-' . $post_id;
        }
        $filename = substr( $slug, 0, 48 ) . '-' . $prefix . '-' . $post_id . '-' . wp_rand( 100, 999 ) . '.' . $ext;
        $upload   = wp_upload_bits( $filename, null, $binary );
        if ( ! empty( $upload['error'] ) || empty( $upload['file'] ) ) {
            return 0;
        }

        $filetype   = wp_check_filetype( $upload['file'], null );
        $mime       = $filetype['type'] ?: ( 'webp' === $ext ? 'image/webp' : 'image/png' );
        $attachment = array(
            'post_mime_type' => $mime,
            'post_title'     => sanitize_text_field( $title ),
            'post_content'   => '',
            'post_status'    => 'inherit',
        );

        $attach_id = wp_insert_attachment( $attachment, $upload['file'], $post_id );
        if ( is_wp_error( $attach_id ) || ! $attach_id ) {
            return 0;
        }

        $attach_data = wp_generate_attachment_metadata( $attach_id, $upload['file'] );
        if ( is_array( $attach_data ) ) {
            wp_update_attachment_metadata( $attach_id, $attach_data );
        }
        update_post_meta( $attach_id, '_wp_attachment_image_alt', sanitize_text_field( $title ) );

        return (int) $attach_id;
    }

    public static function find_ttf_font( bool $bengali = false ): string {
        $candidates = $bengali ? array(
            HS_THEME_DIR . '/assets/fonts/HindSiliguri-Bold.ttf',
            HS_THEME_DIR . '/assets/fonts/NotoSansBengali-Bold.ttf',
            '/usr/share/fonts/truetype/noto/NotoSansBengali-Bold.ttf',
            '/usr/share/fonts/truetype/noto/NotoSansBengali-Regular.ttf',
        ) : array(
            HS_THEME_DIR . '/assets/fonts/DejaVuSans-Bold.ttf',
            HS_THEME_DIR . '/assets/fonts/JetBrainsMono-Bold.ttf',
            HS_THEME_DIR . '/assets/fonts/Inter-Bold.ttf',
            '/usr/share/fonts/truetype/dejavu/DejaVuSans-Bold.ttf',
            '/usr/share/fonts/truetype/liberation/LiberationSans-Bold.ttf',
            '/usr/share/fonts/truetype/freefont/FreeSansBold.ttf',
        );

        foreach ( $candidates as $path ) {
            if ( file_exists( $path ) && is_readable( $path ) ) {
                return $path;
            }
        }
        return '';
    }

    private static function wrap_text_lines( string $text, int $max_chars, int $max_lines ): array {
        $words = preg_split( '/\s+/u', trim( $text ) ) ?: array();
        $lines = array();
        $curr  = '';

        foreach ( $words as $word ) {
            $try = '' === $curr ? $word : $curr . ' ' . $word;
            if ( mb_strlen( $try, 'UTF-8' ) <= $max_chars ) {
                $curr = $try;
            } else {
                if ( '' !== $curr ) {
                    $lines[] = $curr;
                }
                $curr = $word;
                if ( count( $lines ) >= $max_lines - 1 ) {
                    break;
                }
            }
        }
        if ( '' !== $curr && count( $lines ) < $max_lines ) {
            $lines[] = $curr;
        }
        if ( count( $lines ) === $max_lines && count( $words ) > 1 ) {
            $last_idx = $max_lines - 1;
            if ( mb_strlen( $lines[ $last_idx ], 'UTF-8' ) > $max_chars - 3 ) {
                $lines[ $last_idx ] = mb_substr( $lines[ $last_idx ], 0, $max_chars - 3, 'UTF-8' ) . '...';
            }
        }
        return $lines;
    }
}
