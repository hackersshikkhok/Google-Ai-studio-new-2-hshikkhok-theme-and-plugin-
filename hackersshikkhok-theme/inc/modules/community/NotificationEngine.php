<?php
/**
 * HackersShikkhok - Ultra-Pro Real-Time Notification Engine
 * Brand: HackersShikkhok (https://hackersshikkhok.com)
 * Handles notification storage/push dispatch, REST + AJAX polling, mark-all-as-read,
 * automatic WordPress comment/publish hooks, and interactive drawer alerts.
 */

declare(strict_types=1);

namespace HackersShikkhok\Theme\Modules\Community;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class NotificationEngine {

    public static function init(): void {
        add_action( 'wp_ajax_hs_get_notifications', array( self::class, 'ajax_get_notifications' ) );
        add_action( 'wp_ajax_hs_mark_notifications_read', array( self::class, 'ajax_mark_notifications_read' ) );
        add_action( 'wp_ajax_nopriv_hs_get_notifications', array( self::class, 'ajax_guest_notifications' ) );
        add_action( 'rest_api_init', array( self::class, 'register_rest_routes' ) );

        // Automatic platform event listeners
        add_action( 'comment_post', array( self::class, 'on_comment_posted' ), 15, 3 );
        add_action( 'transition_post_status', array( self::class, 'on_post_published_transition' ), 15, 3 );
    }

    public static function register_rest_routes(): void {
        register_rest_route( 'hackersshikkhok/v1', '/notifications', array(
            'methods'             => 'GET',
            'permission_callback' => static fn(): bool => is_user_logged_in(),
            'callback'            => array( self::class, 'rest_get_notifications' ),
        ) );

        register_rest_route( 'hackersshikkhok/v1', '/notifications/mark-read', array(
            'methods'             => 'POST',
            'permission_callback' => static fn(): bool => is_user_logged_in(),
            'callback'            => array( self::class, 'rest_mark_read' ),
        ) );
    }

    /**
     * Push a new structured alert to a specific user's inbox (capped at 40 entries).
     */
    public static function push( int $user_id, array $payload ): void {
        if ( $user_id <= 0 || ! get_userdata( $user_id ) ) {
            return;
        }

        $notis = get_user_meta( $user_id, '_hs_user_notifications', true );
        if ( ! is_array( $notis ) ) {
            $notis = array();
        }

        $now_ts  = time();
        $message = sanitize_text_field( (string) ( $payload['message'] ?? ( $payload['body'] ?? '' ) ) );
        $entry   = array(
            'id'        => sanitize_key( (string) ( $payload['id'] ?? ( 'noti_' . $now_ts . '_' . wp_rand( 100, 999 ) ) ) ),
            'icon'      => sanitize_text_field( (string) ( $payload['icon'] ?? '🔔' ) ),
            'type'      => sanitize_key( (string) ( $payload['type'] ?? 'system' ) ),
            'title'     => sanitize_text_field( (string) ( $payload['title'] ?? 'New Update' ) ),
            'message'   => $message,
            'body'      => $message,
            'read'      => false,
            'ts'        => $now_ts,
            'time_ago'  => 'Just now',
            'timestamp' => wp_date( 'M d, Y H:i', $now_ts ),
            'url'       => esc_url_raw( (string) ( $payload['url'] ?? home_url( '/profile/?ptab=notifications' ) ) ),
        );

        array_unshift( $notis, $entry );
        $notis = array_slice( array_values( $notis ), 0, 40 );

        update_user_meta( $user_id, '_hs_user_notifications', $notis );
        update_user_meta( $user_id, 'notifications', $notis );
    }

    /**
     * Push a moderation/system alert to up to 5 site administrators.
     */
    public static function notify_admins( array $payload ): void {
        $admins = get_users( array(
            'role'   => 'administrator',
            'fields' => 'ID',
            'number' => 5,
        ) );
        if ( is_array( $admins ) ) {
            foreach ( $admins as $admin_id ) {
                self::push( (int) $admin_id, $payload );
            }
        }
    }

    public static function on_comment_posted( int $comment_id, int|string $approved, array $commentdata ): void {
        if ( 1 !== (int) $approved && 'approve' !== $approved ) {
            return;
        }
        $post_id = (int) ( $commentdata['comment_post_ID'] ?? 0 );
        $actor   = (int) ( $commentdata['user_id'] ?? 0 );
        $post    = $post_id > 0 ? get_post( $post_id ) : null;
        if ( ! $post ) {
            return;
        }

        // Skip redundant comment notification on hs_question (ForumManager::rest_submit_answer dispatches Q&A notification directly)
        if ( 'hs_question' === $post->post_type ) {
            return;
        }

        $author_name = sanitize_text_field( (string) ( $commentdata['comment_author'] ?? 'Someone' ) );
        $post_author = (int) $post->post_author;
        $parent_id   = (int) ( $commentdata['comment_parent'] ?? 0 );
        $notified    = array();

        if ( $parent_id > 0 ) {
            $parent_comment = get_comment( $parent_id );
            $parent_uid     = $parent_comment ? (int) $parent_comment->user_id : 0;
            if ( $parent_uid > 0 && $parent_uid !== $actor ) {
                self::push( $parent_uid, array(
                    'type'    => 'reply',
                    'icon'    => '↩️',
                    'title'   => $author_name . ' replied to your comment',
                    'message' => wp_trim_words( wp_strip_all_tags( (string) ( $commentdata['comment_content'] ?? '' ) ), 14, '...' ),
                    'url'     => get_comment_link( $comment_id ) ?: get_permalink( $post_id ),
                ) );
                $notified[] = $parent_uid;
            }
        }

        if ( $post_author > 0 && $post_author !== $actor && ! in_array( $post_author, $notified, true ) ) {
            self::push( $post_author, array(
                'type'    => 'comment',
                'icon'    => '💬',
                'title'   => 'New Comment on Your Post',
                'message' => $author_name . ' commented on "' . wp_trim_words( $post->post_title, 10, '...' ) . '"',
                'url'     => get_comment_link( $comment_id ) ?: get_permalink( $post_id ),
            ) );
        }
    }

    public static function on_post_published_transition( string $new_status, string $old_status, \WP_Post $post ): void {
        if ( 'publish' !== $new_status || 'publish' === $old_status ) {
            return;
        }
        $eligible = array( 'post', 'tutorials', 'code', 'projects', 'cyber', 'device_review', 'device_price', 'tech_news', 'troubleshooting', 'hs_question' );
        if ( ! in_array( $post->post_type, $eligible, true ) ) {
            return;
        }
        $author_id = (int) $post->post_author;
        if ( $author_id <= 0 ) {
            return;
        }
        if ( in_array( $old_status, array( 'pending', 'draft', 'future' ), true ) && ! get_post_meta( $post->ID, '_hs_pub_notified', true ) ) {
            update_post_meta( $post->ID, '_hs_pub_notified', 1 );
            self::push( $author_id, array(
                'type'    => 'publish',
                'icon'    => '🚀',
                'title'   => 'Published Live!',
                'message' => '"' . wp_trim_words( $post->post_title, 11, '...' ) . '" is now published on HackersShikkhok.',
                'url'     => get_permalink( $post->ID ) ?: home_url( '/' ),
            ) );
        }
    }

    public static function rest_get_notifications(): \WP_REST_Response {
        $uid   = get_current_user_id();
        $notis = self::get_user_notifications( $uid );
        $unread = count( array_filter( $notis, static fn( $n ) => empty( $n['read'] ) ) );

        return new \WP_REST_Response( array(
            'unread_count'  => $unread,
            'notifications' => array_slice( $notis, 0, 15 ),
        ), 200 );
    }

    public static function rest_mark_read(): \WP_REST_Response {
        $uid = get_current_user_id();
        $notis = self::get_user_notifications( $uid );
        foreach ( $notis as &$n ) {
            $n['read'] = true;
        }
        update_user_meta( $uid, '_hs_user_notifications', $notis );
        update_user_meta( $uid, 'notifications', $notis );
        return new \WP_REST_Response( array( 'success' => true, 'unread_count' => 0 ), 200 );
    }

    /**
     * Get user notifications with refreshed human time_ago labels.
     */
    public static function get_user_notifications( int $user_id ): array {
        if ( $user_id <= 0 ) {
            return array();
        }

        $notis = get_user_meta( $user_id, '_hs_user_notifications', true );
        if ( empty( $notis ) || ! is_array( $notis ) ) {
            $alt = get_user_meta( $user_id, 'notifications', true );
            if ( ! empty( $alt ) && is_array( $alt ) ) {
                $notis = $alt;
            }
        }

        if ( empty( $notis ) ) {
            $notis = array(
                array(
                    'id'        => 'noti_welcome',
                    'icon'      => '🛡️',
                    'type'      => 'security',
                    'title'     => 'Welcome to HackersShikkhok!',
                    'message'   => 'Explore verified client-side tools, Cyber Academy courses, and Q&A community.',
                    'body'      => 'Explore verified client-side tools, Cyber Academy courses, and Q&A community.',
                    'read'      => false,
                    'ts'        => time(),
                    'time_ago'  => 'Just now',
                    'timestamp' => gmdate( 'M d, Y' ),
                    'url'       => home_url( '/academy/' ),
                ),
            );
            update_user_meta( $user_id, '_hs_user_notifications', $notis );
        }

        $now   = time();
        $clean = array();
        foreach ( (array) $notis as $item ) {
            if ( ! is_array( $item ) ) {
                continue;
            }
            if ( ! empty( $item['ts'] ) && is_numeric( $item['ts'] ) ) {
                $ts = (int) $item['ts'];
                $item['time_ago'] = ( $now - $ts ) < 60 ? 'Just now' : human_time_diff( $ts, $now ) . ' ago';
            }
            $clean[] = $item;
        }

        return $clean;
    }

    /**
     * Get unread count
     */
    public static function get_unread_count( int $user_id ): int {
        if ( $user_id <= 0 ) {
            return 0;
        }
        $notis = self::get_user_notifications( $user_id );
        return count( array_filter( $notis, static fn( $n ) => empty( $n['read'] ) ) );
    }

    public static function ajax_get_notifications(): void {
        $user_id = get_current_user_id();
        if ( ! $user_id ) {
            wp_send_json_error( array( 'message' => 'Unauthorized' ) );
        }
        $notis  = self::get_user_notifications( $user_id );
        $unread = count( array_filter( $notis, static fn( $n ) => empty( $n['read'] ) ) );
        wp_send_json_success( array(
            'unread_count'  => $unread,
            'notifications' => array_slice( $notis, 0, 10 ),
        ) );
    }

    public static function ajax_guest_notifications(): void {
        wp_send_json_success( array(
            'unread_count'  => 0,
            'notifications' => array(),
        ) );
    }

    public static function ajax_mark_notifications_read(): void {
        check_ajax_referer( 'hs_ajax_nonce', 'nonce' );
        $user_id = get_current_user_id();
        if ( ! $user_id ) {
            wp_send_json_error();
        }
        $notis = self::get_user_notifications( $user_id );
        foreach ( $notis as &$n ) {
            $n['read'] = true;
        }
        update_user_meta( $user_id, '_hs_user_notifications', $notis );
        update_user_meta( $user_id, 'notifications', $notis );

        wp_send_json_success( array(
            'success'      => true,
            'unread_count' => 0,
            'message'      => 'All notifications marked as read.',
        ) );
    }
}
