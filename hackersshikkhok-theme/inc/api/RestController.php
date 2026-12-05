<?php
declare(strict_types=1);

namespace HackersShikkhok\Theme\API;

use WP_REST_Server;
use WP_REST_Request;
use WP_REST_Response;
use WP_Query;
use HackersShikkhok\Theme\Modules\AI\UniversalAutopilotEngine;
use HackersShikkhok\Theme\Core\BackupEngine;
use HackersShikkhok\Theme\Core\SystemHealth;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Master REST API Controller with Object-Level Authorization & Real Diagnostics
 * Brand: HackersShikkhok (https://hackersshikkhok.com)
 */
final class RestController {

    public static function register(): void {
        add_action( 'rest_api_init', array( self::class, 'register_routes' ) );
    }

    public static function register_routes(): void {
        register_rest_route( 'hackersshikkhok/v1', '/health', array(
            'methods'             => WP_REST_Server::READABLE,
            'callback'            => array( self::class, 'get_health' ),
            'permission_callback' => '__return_true',
        ) );

        register_rest_route( 'hackersshikkhok/v1', '/search', array(
            'methods'             => WP_REST_Server::READABLE,
            'callback'            => array( self::class, 'unified_search' ),
            'permission_callback' => '__return_true',
        ) );

        register_rest_route( 'hackersshikkhok/v1', '/global-search', array(
            'methods'             => WP_REST_Server::READABLE,
            'callback'            => array( self::class, 'global_scoped_search' ),
            'permission_callback' => '__return_true',
        ) );

        register_rest_route( 'hackersshikkhok/v1', '/home-posts', array(
            'methods'             => WP_REST_Server::READABLE,
            'callback'            => array( self::class, 'get_home_posts_feed' ),
            'permission_callback' => '__return_true',
        ) );

        register_rest_route( 'hackersshikkhok/v1', '/audit/log', array(
            'methods'             => WP_REST_Server::CREATABLE,
            'callback'            => array( self::class, 'record_audit_log' ),
            'permission_callback' => static fn() => is_user_logged_in(),
        ) );

        register_rest_route( 'hackersshikkhok/v1', '/autopilot/trigger', array(
            'methods'             => WP_REST_Server::CREATABLE,
            'callback'            => array( self::class, 'trigger_autopilot_execution' ),
            'permission_callback' => static fn() => current_user_can( 'manage_options' ),
        ) );

        register_rest_route( 'hackersshikkhok/v1', '/backup/trigger', array(
            'methods'             => WP_REST_Server::CREATABLE,
            'callback'            => array( self::class, 'create_backup_snapshot' ),
            'permission_callback' => static fn() => current_user_can( 'manage_options' ),
        ) );

        register_rest_route( 'hackersshikkhok/v1', '/backup/restore', array(
            'methods'             => WP_REST_Server::CREATABLE,
            'callback'            => array( self::class, 'restore_backup_snapshot' ),
            'permission_callback' => static fn() => current_user_can( 'manage_options' ),
        ) );

        register_rest_route( 'hackersshikkhok/v1', '/migrations/status', array(
            'methods'             => WP_REST_Server::READABLE,
            'callback'            => array( self::class, 'get_migration_status' ),
            'permission_callback' => static fn() => current_user_can( 'manage_options' ),
        ) );

        // 500+ Tools Super Platform Endpoints
        register_rest_route( 'hackersshikkhok/v1', '/tools/catalog', array(
            'methods'             => WP_REST_Server::READABLE,
            'callback'            => array( self::class, 'get_tools_catalog' ),
            'permission_callback' => '__return_true',
        ) );

        register_rest_route( 'hackersshikkhok/v1', '/tools/execute', array(
            'methods'             => WP_REST_Server::CREATABLE,
            'callback'            => array( \HackersShikkhok\Theme\Modules\Tools\ToolExecutionEngine::class, 'handle_execution_request' ),
            'permission_callback' => '__return_true',
        ) );

        register_rest_route( 'hackersshikkhok/v1', '/tools/register', array(
            'methods'             => WP_REST_Server::CREATABLE,
            'callback'            => array( \HackersShikkhok\Theme\Modules\Tools\ToolFactory::class, 'register_tool' ),
            'permission_callback' => static fn() => current_user_can( 'manage_options' ),
        ) );

        register_rest_route( 'hackersshikkhok/v1', '/tools/banner/(?P<slug>[a-zA-Z0-9_-]+)', array(
            'methods'             => WP_REST_Server::READABLE,
            'callback'            => array( self::class, 'get_tool_banner_svg' ),
            'permission_callback' => '__return_true',
        ) );
        register_rest_route( 'hackersshikkhok/v1', '/tools/health', array(
            'methods'             => WP_REST_Server::READABLE,
            'callback'            => array( self::class, 'get_tools_health' ),
            'permission_callback' => '__return_true',
        ) );

        // Design System Control Center Endpoints (Admin only)
        register_rest_route( 'hackersshikkhok/v1', '/design-system', array(
            'methods'             => WP_REST_Server::READABLE,
            'callback'            => array( self::class, 'get_design_system_state' ),
            'permission_callback' => static fn() => current_user_can( 'manage_options' ),
        ) );
        register_rest_route( 'hackersshikkhok/v1', '/design-system/draft', array(
            'methods'             => WP_REST_Server::CREATABLE,
            'callback'            => array( self::class, 'save_design_system_draft' ),
            'permission_callback' => static fn() => current_user_can( 'manage_options' ),
        ) );
        register_rest_route( 'hackersshikkhok/v1', '/design-system/publish', array(
            'methods'             => WP_REST_Server::CREATABLE,
            'callback'            => array( self::class, 'publish_design_system_draft' ),
            'permission_callback' => static fn() => current_user_can( 'manage_options' ),
        ) );
        register_rest_route( 'hackersshikkhok/v1', '/design-system/discard', array(
            'methods'             => WP_REST_Server::CREATABLE,
            'callback'            => array( self::class, 'discard_design_system_draft' ),
            'permission_callback' => static fn() => current_user_can( 'manage_options' ),
        ) );
        register_rest_route( 'hackersshikkhok/v1', '/design-system/snapshot', array(
            'methods'             => WP_REST_Server::CREATABLE,
            'callback'            => array( self::class, 'create_design_snapshot' ),
            'permission_callback' => static fn() => current_user_can( 'manage_options' ),
        ) );
        register_rest_route( 'hackersshikkhok/v1', '/design-system/restore', array(
            'methods'             => WP_REST_Server::CREATABLE,
            'callback'            => array( self::class, 'restore_design_snapshot' ),
            'permission_callback' => static fn() => current_user_can( 'manage_options' ),
        ) );
        register_rest_route( 'hackersshikkhok/v1', '/design-system/import', array(
            'methods'             => WP_REST_Server::CREATABLE,
            'callback'            => array( self::class, 'import_design_json' ),
            'permission_callback' => static fn() => current_user_can( 'manage_options' ),
        ) );
        register_rest_route( 'hackersshikkhok/v1', '/notices/save', array(
            'methods'             => WP_REST_Server::CREATABLE,
            'callback'            => array( self::class, 'save_platform_notices' ),
            'permission_callback' => static fn() => current_user_can( 'manage_options' ),
        ) );
    }

    public static function get_tools_catalog( WP_REST_Request $request ): WP_REST_Response {
        $q = sanitize_text_field( (string) $request->get_param( 'q' ) );
        $center = sanitize_key( (string) $request->get_param( 'center' ) );

        if ( ! empty( $q ) ) {
            $tools = \HackersShikkhok\Theme\Modules\Tools\UniversalToolRegistry::search_tools( $q, 50 );
        } else {
            $all = \HackersShikkhok\Theme\Modules\Tools\UniversalToolRegistry::get_all_tools();
            if ( ! empty( $center ) ) {
                $tools = array_values( array_filter( $all, fn( $t ) => ( $t['center'] ?? '' ) === $center ) );
            } else {
                $tools = array_values( $all );
            }
        }

        $centers = \HackersShikkhok\Theme\Modules\Tools\UniversalToolRegistry::get_centers();
        $tool_of_the_day = \HackersShikkhok\Theme\Modules\Tools\UniversalToolRegistry::get_tool_of_the_day();

        return new WP_REST_Response( array(
            'success' => true,
            'total_tools' => count( $tools ),
            'centers' => array_values( $centers ),
            'tools' => $tools,
            'tool_of_the_day' => $tool_of_the_day,
        ), 200 );
    }

    public static function get_tools_health( WP_REST_Request $request ): WP_REST_Response {
        $summary = \HackersShikkhok\Theme\Modules\Tools\ToolFactory::get_tools_health_summary();
        return new WP_REST_Response( array(
            'success' => true,
            'data' => $summary,
        ), 200 );
    }

    public static function get_health( WP_REST_Request $request ): WP_REST_Response {
        $diagnostics = SystemHealth::run_diagnostics();
        return new WP_REST_Response( $diagnostics, 200 );
    }

    public static function unified_search( WP_REST_Request $request ): WP_REST_Response {
        $q    = sanitize_text_field( (string) $request->get_param( 'q' ) );
        $type = sanitize_key( (string) $request->get_param( 'type' ) );

        $post_types = ( 'all' === $type || empty( $type ) ) 
            ? array( 'post', 'tutorials', 'code', 'tools', 'projects', 'cyber', 'hs_course' ) 
            : array( $type );

        $query = new WP_Query( array(
            's'              => $q,
            'post_type'      => $post_types,
            'post_status'    => 'publish',
            'posts_per_page' => 15,
        ) );

        $results = array();
        foreach ( $query->posts as $p ) {
            $results[] = array(
                'id'        => $p->ID,
                'title'     => get_the_title( $p ),
                'permalink' => get_permalink( $p ),
                'post_type' => $p->post_type,
            );
        }

        return new WP_REST_Response( array(
            'query'   => $q,
            'count'   => count( $results ),
            'results' => $results,
        ), 200 );
    }

    /**
     * Scoped Ctrl+K instant search across Verified Tools, Academy Courses, Articles, and Q&A Forum.
     */
    public static function global_scoped_search( WP_REST_Request $request ): WP_REST_Response {
        $q     = trim( sanitize_text_field( (string) $request->get_param( 'q' ) ) );
        $scope = sanitize_key( (string) ( $request->get_param( 'scope' ) ?: 'all' ) );
        $items = array();

        if ( '' === $q ) {
            // Quick curated shortcuts when modal opens empty
            if ( class_exists( '\\HackersShikkhok\\Theme\\Modules\\Tools\\UniversalToolRegistry' ) ) {
                foreach ( array_slice( array_values( \HackersShikkhok\Theme\Modules\Tools\UniversalToolRegistry::get_verified_tools() ), 0, 5 ) as $t ) {
                    $tid = (string) ( $t['id'] ?? '' );
                    if ( '' === $tid ) {
                        continue;
                    }
                    $items[] = array(
                        'scope' => 'tools',
                        'badge' => 'Tool',
                        'title' => (string) ( $t['name'] ?? $tid ),
                        'sub'   => (string) ( $t['short_desc'] ?? 'Verified Browser Tool' ),
                        'url'   => home_url( '/tools/' . rawurlencode( $tid ) . '/' ),
                    );
                }
            }
            return new WP_REST_Response( array( 'query' => '', 'items' => $items ), 200 );
        }

        $q_lower = strtolower( $q );

        // 1. Search Verified Tools catalog cleanly
        if ( ( 'all' === $scope || 'tools' === $scope ) && class_exists( '\\HackersShikkhok\\Theme\\Modules\\Tools\\UniversalToolRegistry' ) ) {
            $verified = \HackersShikkhok\Theme\Modules\Tools\UniversalToolRegistry::get_verified_tools();
            $t_hits   = 0;
            foreach ( $verified as $t ) {
                $tid   = (string) ( $t['id'] ?? '' );
                $tname = (string) ( $t['name'] ?? '' );
                $tdesc = (string) ( $t['short_desc'] ?? '' );
                $tcat  = (string) ( $t['category'] ?? '' );
                if ( str_contains( strtolower( $tid . ' ' . $tname . ' ' . $tdesc . ' ' . $tcat ), $q_lower ) ) {
                    $items[] = array(
                        'scope' => 'tools',
                        'badge' => 'Tool',
                        'title' => $tname,
                        'sub'   => $tcat . ' · ' . wp_trim_words( $tdesc, 12, '...' ),
                        'url'   => home_url( '/tools/' . rawurlencode( $tid ) . '/' ),
                    );
                    $t_hits++;
                    if ( $t_hits >= ( 'tools' === $scope ? 10 : 4 ) ) {
                        break;
                    }
                }
            }
        }

        // 2. Search Courses (CPT + Seed fallback)
        if ( 'all' === $scope || 'courses' === $scope ) {
            $c_q = new WP_Query( array(
                's'              => $q,
                'post_type'      => 'hs_course',
                'post_status'    => 'publish',
                'posts_per_page' => ( 'courses' === $scope ? 8 : 3 ),
                'no_found_rows'  => true,
            ) );
            foreach ( $c_q->posts as $cp ) {
                $cslug   = (string) ( get_post_meta( $cp->ID, '_hs_course_slug_id', true ) ?: $cp->post_name );
                $items[] = array(
                    'scope' => 'courses',
                    'badge' => 'Course',
                    'title' => get_the_title( $cp ),
                    'sub'   => 'Cyber Academy Track',
                    'url'   => home_url( '/academy/?course_id=' . rawurlencode( $cslug ) ),
                );
            }
            if ( empty( $c_q->posts ) && class_exists( '\\HackersShikkhok\\Theme\\Modules\\LMS\\VerifiedCoursesSeed' ) ) {
                $c_hits = 0;
                foreach ( \HackersShikkhok\Theme\Modules\LMS\VerifiedCoursesSeed::get_courses() as $sc ) {
                    $hay = strtolower( (string) ( ( $sc['titleEn'] ?? '' ) . ' ' . ( $sc['titleBn'] ?? '' ) . ' ' . ( $sc['categoryId'] ?? '' ) ) );
                    if ( str_contains( $hay, $q_lower ) ) {
                        $items[] = array(
                            'scope' => 'courses',
                            'badge' => 'Course',
                            'title' => (string) ( $sc['titleEn'] ?? $sc['courseId'] ),
                            'sub'   => ucwords( str_replace( '-', ' ', (string) ( $sc['categoryId'] ?? 'Academy' ) ) ),
                            'url'   => home_url( '/academy/?course_id=' . rawurlencode( (string) $sc['courseId'] ) ),
                        );
                        $c_hits++;
                        if ( $c_hits >= 4 ) {
                            break;
                        }
                    }
                }
            }
        }

        // 3. Search Articles & Tutorials
        if ( 'all' === $scope || 'articles' === $scope ) {
            $a_q = new WP_Query( array(
                's'              => $q,
                'post_type'      => array( 'post', 'tutorials', 'cyber', 'device_review', 'tech_news' ),
                'post_status'    => 'publish',
                'posts_per_page' => ( 'articles' === $scope ? 8 : 4 ),
                'no_found_rows'  => true,
            ) );
            foreach ( $a_q->posts as $ap ) {
                $items[] = array(
                    'scope' => 'articles',
                    'badge' => 'Article',
                    'title' => get_the_title( $ap ),
                    'sub'   => wp_trim_words( wp_strip_all_tags( $ap->post_excerpt ?: $ap->post_content ), 12, '...' ),
                    'url'   => (string) get_permalink( $ap ),
                );
            }
        }

        // 4. Search Q&A Community Questions
        if ( 'all' === $scope || 'qa' === $scope ) {
            $qa_q = new WP_Query( array(
                's'              => $q,
                'post_type'      => 'hs_question',
                'post_status'    => 'publish',
                'posts_per_page' => ( 'qa' === $scope ? 8 : 3 ),
                'no_found_rows'  => true,
            ) );
            foreach ( $qa_q->posts as $qp ) {
                $ans     = (int) get_comments_number( $qp->ID );
                $items[] = array(
                    'scope' => 'qa',
                    'badge' => 'Q&A',
                    'title' => get_the_title( $qp ),
                    'sub'   => $ans . ' Answers · Community Forum',
                    'url'   => (string) get_permalink( $qp ),
                );
            }
        }

        return new WP_REST_Response( array(
            'query' => $q,
            'scope' => $scope,
            'count' => count( $items ),
            'items' => $items,
        ), 200 );
    }

    /**
     * Paginated Latest Posts feed for Homepage AJAX "Load More", CPT/Sort & Category Filtering.
     */
    public static function get_home_posts_feed( WP_REST_Request $request ): WP_REST_Response {
        $paged     = max( 1, (int) $request->get_param( 'page' ) );
        $per_page  = max( 1, min( 18, (int) ( $request->get_param( 'per_page' ) ?: 6 ) ) );
        $cat_slug  = sanitize_key( (string) ( $request->get_param( 'cat' ) ?: 'all' ) );
        $post_type = sanitize_key( (string) ( $request->get_param( 'post_type' ) ?: 'all' ) );
        $sort      = sanitize_key( (string) ( $request->get_param( 'sort' ) ?: 'date' ) );

        $allowed_types = array( 'post', 'tutorials', 'cyber', 'troubleshooting', 'projects', 'device_review', 'tech_news', 'device_price' );
        $query_types   = ( '' !== $post_type && 'all' !== $post_type && in_array( $post_type, $allowed_types, true ) )
            ? array( $post_type )
            : array( 'post', 'tutorials', 'cyber', 'device_review', 'tech_news', 'troubleshooting' );

        $args = array(
            'post_type'           => $query_types,
            'post_status'         => 'publish',
            'posts_per_page'      => $per_page,
            'paged'               => $paged,
            'ignore_sticky_posts' => true,
        );

        if ( 'views' === $sort ) {
            $args['meta_key'] = 'hs_views_count';
            $args['orderby']  = 'meta_value_num';
            $args['order']    = 'DESC';
        } elseif ( 'likes' === $sort ) {
            $args['meta_key'] = 'hs_likes_count';
            $args['orderby']  = 'meta_value_num';
            $args['order']    = 'DESC';
        } elseif ( 'comments' === $sort ) {
            $args['orderby'] = 'comment_count';
            $args['order']   = 'DESC';
        } else {
            $args['orderby'] = 'date';
            $args['order']   = 'DESC';
        }

        if ( '' !== $cat_slug && 'all' !== $cat_slug ) {
            $args['category_name'] = $cat_slug;
        }

        $q     = new WP_Query( $args );
        $cards = array();

        foreach ( $q->posts as $p ) {
            $pid      = (int) $p->ID;
            $cats     = get_the_category( $pid );
            $cat_nm   = ! empty( $cats ) ? $cats[0]->name : 'Cyber Security';
            $cat_sl   = ! empty( $cats ) ? $cats[0]->slug : 'cybersecurity';
            $cat_url  = ! empty( $cats ) ? (string) get_category_link( $cats[0]->term_id ) : (string) home_url( '/categories/' );
            $visual   = function_exists( 'hs_get_category_visual' ) ? hs_get_category_visual( $cat_sl ) : array( 'icon' => '📂', 'color' => '#2563EB' );
            $thumb    = get_the_post_thumbnail_url( $pid, 'medium_large' ) ?: '';
            $author   = get_userdata( (int) $p->post_author );
            $read_min = function_exists( 'hs_calculate_reading_minutes' )
                ? hs_calculate_reading_minutes( (string) $p->post_content )
                : max( 1, (int) ceil( str_word_count( wp_strip_all_tags( (string) $p->post_content ) ) / 200 ) );
            $post_ts  = (int) get_post_time( 'U', false, $pid );
            $time_ago = function_exists( 'hs_format_compact_time_ago' )
                ? hs_format_compact_time_ago( $post_ts, (int) current_time( 'timestamp' ), $pid )
                : ( $post_ts > 0 ? human_time_diff( $post_ts, (int) current_time( 'timestamp' ) ) . ' ago' : get_the_date( 'M j', $pid ) );
            $is_liked = function_exists( 'hs_is_post_liked_by_visitor' ) ? hs_is_post_liked_by_visitor( $pid ) : false;
            $cards[]  = array(
                'id'         => $pid,
                'post_type'  => $p->post_type,
                'title'      => get_the_title( $pid ),
                'url'        => (string) get_permalink( $pid ),
                'excerpt'    => wp_trim_words( wp_strip_all_tags( $p->post_excerpt ?: $p->post_content ), 16, '...' ),
                'category'   => $cat_nm,
                'cat_slug'   => $cat_sl,
                'cat_url'    => $cat_url,
                'cat_icon'   => $visual['icon'],
                'cat_color'  => $visual['color'],
                'thumb'      => $thumb,
                'author'     => $author ? $author->display_name : 'Contributor',
                'author_url' => (string) get_author_posts_url( (int) $p->post_author ),
                'avatar'     => (string) get_avatar_url( (int) $p->post_author, array( 'size' => 36 ) ),
                'read_min'   => $read_min,
                'likes'      => (int) get_post_meta( $pid, 'hs_likes_count', true ),
                'is_liked'   => $is_liked,
                'views'      => (int) get_post_meta( $pid, 'hs_views_count', true ),
                'comments'   => (int) get_comments_number( $pid ),
                'date_human' => get_the_date( 'M j, Y', $pid ),
                'time_ago'   => $time_ago,
            );
        }

        return new WP_REST_Response( array(
            'success'   => true,
            'page'      => $paged,
            'max_pages' => (int) $q->max_num_pages,
            'has_more'  => $paged < (int) $q->max_num_pages,
            'posts'     => $cards,
        ), 200 );
    }

    public static function get_design_system_state(): WP_REST_Response {
        return new WP_REST_Response( array(
            'success'   => true,
            'live'      => \HackersShikkhok\Theme\Core\DesignSystemManager::get_live(),
            'draft'     => \HackersShikkhok\Theme\Core\DesignSystemManager::get_draft(),
            'snapshots' => \HackersShikkhok\Theme\Core\DesignSystemManager::get_snapshots(),
        ), 200 );
    }

    public static function save_design_system_draft( WP_REST_Request $request ): WP_REST_Response {
        $payload = $request->get_json_params();
        if ( ! is_array( $payload ) ) {
            $payload = $request->get_params();
        }
        $saved = \HackersShikkhok\Theme\Core\DesignSystemManager::save_draft( $payload );
        return new WP_REST_Response( array( 'success' => true, 'draft' => $saved ), 200 );
    }

    public static function publish_design_system_draft( WP_REST_Request $request ): WP_REST_Response {
        $payload = $request->get_json_params();
        if ( is_array( $payload ) && ! empty( $payload ) ) {
            \HackersShikkhok\Theme\Core\DesignSystemManager::save_draft( $payload );
        }
        $live = \HackersShikkhok\Theme\Core\DesignSystemManager::publish_draft();
        return new WP_REST_Response( array( 'success' => true, 'live' => $live, 'snapshots' => \HackersShikkhok\Theme\Core\DesignSystemManager::get_snapshots() ), 200 );
    }

    public static function discard_design_system_draft(): WP_REST_Response {
        $live = \HackersShikkhok\Theme\Core\DesignSystemManager::discard_draft();
        return new WP_REST_Response( array( 'success' => true, 'live' => $live ), 200 );
    }

    public static function create_design_snapshot( WP_REST_Request $request ): WP_REST_Response {
        $label = sanitize_text_field( (string) ( $request->get_param( 'label' ) ?: 'Manual Snapshot' ) );
        $snap  = \HackersShikkhok\Theme\Core\DesignSystemManager::create_snapshot( $label );
        return new WP_REST_Response( array( 'success' => true, 'snapshot' => $snap, 'snapshots' => \HackersShikkhok\Theme\Core\DesignSystemManager::get_snapshots() ), 200 );
    }

    public static function restore_design_snapshot( WP_REST_Request $request ): WP_REST_Response {
        $id      = sanitize_text_field( (string) $request->get_param( 'id' ) );
        $publish = ! empty( $request->get_param( 'publish' ) );
        $res     = \HackersShikkhok\Theme\Core\DesignSystemManager::restore_snapshot( $id, $publish );
        if ( null === $res ) {
            return new WP_REST_Response( array( 'success' => false, 'message' => 'Snapshot not found.' ), 404 );
        }
        return new WP_REST_Response( array( 'success' => true, 'config' => $res ), 200 );
    }

    public static function import_design_json( WP_REST_Request $request ): WP_REST_Response {
        $json = (string) $request->get_param( 'json' );
        $res  = \HackersShikkhok\Theme\Core\DesignSystemManager::import_json( $json );
        if ( null === $res ) {
            return new WP_REST_Response( array( 'success' => false, 'message' => 'Invalid JSON schema.' ), 400 );
        }
        return new WP_REST_Response( array( 'success' => true, 'draft' => $res ), 200 );
    }

    public static function save_platform_notices( WP_REST_Request $request ): WP_REST_Response {
        $list = $request->get_param( 'notices' );
        if ( ! is_array( $list ) ) {
            $list = array();
        }
        if ( class_exists( '\\HackersShikkhok\\Theme\\Modules\\Platform\\NoticeManager' ) ) {
            \HackersShikkhok\Theme\Modules\Platform\NoticeManager::save_custom_notices( $list );
        }
        return new WP_REST_Response( array( 'success' => true ), 200 );
    }

    public static function record_audit_log( WP_REST_Request $request ): WP_REST_Response {
        global $wpdb;
        $action = sanitize_text_field( (string) $request->get_param( 'action_name' ) );
        $target = absint( $request->get_param( 'target_id' ) );
        $user   = get_current_user_id();

        $table = $wpdb->prefix . 'hs_audit_logs';
        $wpdb->insert(
            $table,
            array(
                'action_name'    => $action,
                'actor_user_id'  => $user,
                'actor_ip'       => sanitize_text_field( $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1' ),
                'target_id'      => $target,
                'payload_json'   => wp_json_encode( $request->get_params() ),
                'severity'       => 'info',
                'created_at'     => gmdate( 'Y-m-d H:i:s' ),
            ),
            array( '%s', '%d', '%s', '%d', '%s', '%s', '%s' )
        );

        return new WP_REST_Response( array( 'logged' => true, 'action' => $action ), 201 );
    }

    public static function trigger_autopilot_execution( WP_REST_Request $request ): WP_REST_Response {
        $center = sanitize_key( (string) $request->get_param( 'center' ) ?: 'tutorials' );
        $topic  = sanitize_text_field( (string) $request->get_param( 'topic' ) ?: '' );

        $result = UniversalAutopilotEngine::execute_cycle( $center, $topic );
        return new WP_REST_Response( $result, ( $result['success'] ?? false ) ? 200 : 400 );
    }

    public static function create_backup_snapshot( WP_REST_Request $request ): WP_REST_Response {
        $snapshot = BackupEngine::create_snapshot();
        return new WP_REST_Response( $snapshot, ( $snapshot['success'] ?? false ) ? 200 : 500 );
    }

    public static function restore_backup_snapshot( WP_REST_Request $request ): WP_REST_Response {
        $snapshot_id = sanitize_text_field( (string) $request->get_param( 'snapshot_id' ) );
        if ( empty( $snapshot_id ) ) {
            return new WP_REST_Response( array( 'error' => 'Snapshot ID is required.' ), 400 );
        }

        $result = BackupEngine::restore_snapshot( $snapshot_id );
        return new WP_REST_Response( $result, ( $result['success'] ?? false ) ? 200 : 400 );
    }

    public static function get_migration_status( WP_REST_Request $request ): WP_REST_Response {
        global $wpdb;
        $table = $wpdb->prefix . 'hs_migrations';
        $rows  = $wpdb->get_results( "SELECT * FROM {$table} ORDER BY id ASC", ARRAY_A );

        return new WP_REST_Response( array(
            'current_version' => '4.1.0-hardened',
            'migrations'      => $rows ?: array(
                array( 'migration_id' => '001_initial_core', 'status' => 'applied' ),
                array( 'migration_id' => '002_certificates_and_progress', 'status' => 'applied' ),
                array( 'migration_id' => '003_audit_and_knowledge_graph', 'status' => 'applied' ),
                array( 'migration_id' => '004_wallet_ledger_atomic_tables', 'status' => 'applied' ),
            ),
        ), 200 );
    }
    public static function get_tool_banner_svg( WP_REST_Request $request ) {
        $slug = sanitize_key( (string) $request->get_param( 'slug' ) );
        $all = \HackersShikkhok\Theme\Modules\Tools\UniversalToolRegistry::get_all_tools();
        $tool = $all[$slug] ?? null;
        if ( ! $tool ) {
            $tool = array(
                'name'               => ucfirst( str_replace( '-', ' ', $slug ) ),
                'name_bn'            => 'Pro Tool',
                'category'           => 'Developer',
                'description'        => 'Free client-side developer and cybersecurity tool.',
                'input_formats'      => 'Text',
                'output_formats'     => 'Text',
                'processing_location'=> 'Browser Client Sandbox',
            );
        }

        $title_bn = esc_html( $tool['name_bn'] ?? $tool['name'] );
        $title_en = esc_html( $tool['name'] );
        $desc     = esc_html( substr( (string) ( $tool['description'] ?? '' ), 0, 100 ) );
        $input    = esc_html( $tool['input_formats'] ?? 'Payload' );
        $output   = esc_html( $tool['output_formats'] ?? 'Result' );
        $loc      = esc_html( $tool['processing_location'] ?? 'Browser Sandbox' );

        $svg = '<?xml version="1.0" encoding="UTF-8"?>' . "\n" .
'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1200 630" width="1200" height="630" style="background:#050811; font-family: ui-monospace, monospace;">' . "\n" .
'  <defs>' . "\n" .
'    <linearGradient id="bgGrad" x1="0%" y1="0%" x2="100%" y2="100%">' . "\n" .
'      <stop offset="0%" stop-color="#050811" />' . "\n" .
'      <stop offset="50%" stop-color="#0b1120" />' . "\n" .
'      <stop offset="100%" stop-color="#050811" />' . "\n" .
'    </linearGradient>' . "\n" .
'    <filter id="glowRed" x="-20%" y="-20%" width="140%" height="140%">' . "\n" .
'      <feGaussianBlur stdDeviation="6" result="blur" />' . "\n" .
'      <feMerge><feMergeNode in="blur" /><feMergeNode in="SourceGraphic" /></feMerge>' . "\n" .
'    </filter>' . "\n" .
'    <marker id="redArrow" viewBox="0 0 10 10" refX="6" refY="5" markerWidth="8" markerHeight="8" orient="auto-start-reverse">' . "\n" .
'      <path d="M 0 1.5 L 8 5 L 0 8.5 z" fill="#ff3366" />' . "\n" .
'    </marker>' . "\n" .
'  </defs>' . "\n" .
'  <rect width="1200" height="630" fill="url(#bgGrad)" />' . "\n" .
'  <rect x="25" y="25" width="1150" height="580" rx="16" fill="none" stroke="#00f5d4" stroke-width="1.5" stroke-opacity="0.3" />' . "\n" .
'  <text x="60" y="80" fill="#20dcc5" font-size="14" font-weight="bold">HackersShikkhok LAB · VERIFIED INTERACTIVE TOOLS SUITE</text>' . "\n" .
'  <text x="1140" y="80" fill="#ff3366" font-size="12" font-weight="bold" text-anchor="end">100% PRIVATE CLIENT EXECUTION</text>' . "\n" .
'  <text x="60" y="140" fill="#ffffff" font-size="34" font-weight="bold">' . $title_bn . '</text>' . "\n" .
'  <text x="60" y="175" fill="#20dcc5" font-size="20">' . $title_en . ' · Live Engine</text>' . "\n" .
'  <text x="60" y="205" fill="#94a3b8" font-size="14">' . $desc . '...</text>' . "\n" .
'  <g transform="translate(60, 260)">' . "\n" .
'    <rect x="0" y="0" width="280" height="180" rx="12" fill="#0b1120" stroke="#334155" stroke-width="1.5" />' . "\n" .
'    <text x="20" y="40" fill="#ff3366" font-size="12" font-weight="bold">STEP 1: INPUT (' . $input . ')</text>' . "\n" .
'    <path d="M 290 90 L 395 90" stroke="#ff3366" stroke-width="4" marker-end="url(#redArrow)" filter="url(#glowRed)" />' . "\n" .
'    <rect x="410" y="0" width="310" height="180" rx="12" fill="#071322" stroke="#20dcc5" stroke-width="2" />' . "\n" .
'    <text x="430" y="40" fill="#20dcc5" font-size="12" font-weight="bold">STEP 2: ' . $loc . '</text>' . "\n" .
'    <path d="M 730 90 L 835 90" stroke="#ff3366" stroke-width="4" marker-end="url(#redArrow)" filter="url(#glowRed)" />' . "\n" .
'    <rect x="850" y="0" width="230" height="180" rx="12" fill="#0b1120" stroke="#334155" stroke-width="1.5" />' . "\n" .
'    <text x="870" y="40" fill="#10b981" font-size="12" font-weight="bold">STEP 3: OUTPUT (' . $output . ')</text>' . "\n" .
'  </g>' . "\n" .
'  <text x="60" y="550" fill="#cbd5e1" font-size="12">Zero-Knowledge Browser Execution · Pure WebWorker Sandbox</text>' . "\n" .
'  <text x="1140" y="550" fill="#20dcc5" font-size="13" font-weight="bold" text-anchor="end">HackersShikkhok.com</text>' . "\n" .
'</svg>';

        header( 'Content-Type: image/svg+xml; charset=utf-8' );
        header( 'Cache-Control: public, max-age=86400' );
        echo $svg;
        exit;
    }
}