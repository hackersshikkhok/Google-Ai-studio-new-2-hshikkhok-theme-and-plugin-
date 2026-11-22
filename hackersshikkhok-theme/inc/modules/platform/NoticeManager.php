<?php
/**
 * Dedicated Notice Display Manager for HackersShikkhok Ecosystem.
 * Strictly decoupled from blog categories — uses `hs_notice` CPT & curated notice items
 * with urgency, placement (top_bar | home_section | archive), pinning, scheduling & CTA.
 *
 * @package HackersShikkhok\Theme\Modules\Platform
 */

declare(strict_types=1);

namespace HackersShikkhok\Theme\Modules\Platform;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class NoticeManager {

    public const OPTION_CUSTOM_NOTICES = 'hs_platform_notices';

    public static function register(): void {
        add_action( 'save_post_hs_notice', array( self::class, 'purge_notice_cache' ) );
        add_action( 'add_meta_boxes_hs_notice', array( self::class, 'register_meta_box' ) );
        add_action( 'save_post_hs_notice', array( self::class, 'save_meta_box' ) );
    }

    public static function purge_notice_cache(): void {
        delete_transient( 'hs_active_notices_v2' );
    }

    public static function register_meta_box(): void {
        add_meta_box(
            'hs_notice_settings_box',
            'Platform Notice Configuration',
            array( self::class, 'render_meta_box' ),
            'hs_notice',
            'side',
            'high'
        );
    }

    public static function render_meta_box( \WP_Post $post ): void {
        wp_nonce_field( 'hs_notice_meta_save', 'hs_notice_meta_nonce' );
        $urgency   = (string) ( get_post_meta( $post->ID, '_hs_notice_urgency', true ) ?: 'info' );
        $placement = (string) ( get_post_meta( $post->ID, '_hs_notice_placement', true ) ?: 'home_section' );
        $cta_url   = (string) get_post_meta( $post->ID, '_hs_notice_cta_url', true );
        $cta_label = (string) ( get_post_meta( $post->ID, '_hs_notice_cta_label', true ) ?: 'Read Notice →' );
        $pinned    = (string) get_post_meta( $post->ID, '_hs_notice_pinned', true );
        $expires   = (string) get_post_meta( $post->ID, '_hs_notice_expires_at', true );
        ?>
        <p>
            <label for="hs_notice_urgency"><strong>Urgency</strong></label><br>
            <select id="hs_notice_urgency" name="hs_notice_urgency" style="width:100%;">
                <option value="info" <?php selected( $urgency, 'info' ); ?>>Info / General</option>
                <option value="release" <?php selected( $urgency, 'release' ); ?>>Feature / Release</option>
                <option value="warning" <?php selected( $urgency, 'warning' ); ?>>Maintenance / Warning</option>
                <option value="urgent" <?php selected( $urgency, 'urgent' ); ?>>Urgent Alert</option>
            </select>
        </p>
        <p>
            <label for="hs_notice_placement"><strong>Placement</strong></label><br>
            <select id="hs_notice_placement" name="hs_notice_placement" style="width:100%;">
                <option value="home_section" <?php selected( $placement, 'home_section' ); ?>>Homepage Notice Strip</option>
                <option value="top_bar" <?php selected( $placement, 'top_bar' ); ?>>Global Top Announcement Bar</option>
                <option value="archive" <?php selected( $placement, 'archive' ); ?>>Notices Archive Only</option>
            </select>
        </p>
        <p>
            <label for="hs_notice_cta_url"><strong>Target URL (optional)</strong></label><br>
            <input type="url" id="hs_notice_cta_url" name="hs_notice_cta_url" value="<?php echo esc_attr( $cta_url ); ?>" style="width:100%;" placeholder="https://..." />
        </p>
        <p>
            <label for="hs_notice_cta_label"><strong>CTA Label</strong></label><br>
            <input type="text" id="hs_notice_cta_label" name="hs_notice_cta_label" value="<?php echo esc_attr( $cta_label ); ?>" style="width:100%;" />
        </p>
        <p>
            <label for="hs_notice_expires_at"><strong>Expires At (YYYY-MM-DD, optional)</strong></label><br>
            <input type="date" id="hs_notice_expires_at" name="hs_notice_expires_at" value="<?php echo esc_attr( $expires ); ?>" style="width:100%;" />
        </p>
        <p>
            <label>
                <input type="checkbox" name="hs_notice_pinned" value="1" <?php checked( $pinned, '1' ); ?> />
                Pin to Top of Notices
            </label>
        </p>
        <?php
    }

    public static function save_meta_box( int $post_id ): void {
        if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
            return;
        }
        if ( ! isset( $_POST['hs_notice_meta_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( (string) $_POST['hs_notice_meta_nonce'] ) ), 'hs_notice_meta_save' ) ) {
            return;
        }
        if ( ! current_user_can( 'edit_post', $post_id ) ) {
            return;
        }

        $urgency   = sanitize_key( (string) ( $_POST['hs_notice_urgency'] ?? 'info' ) );
        $placement = sanitize_key( (string) ( $_POST['hs_notice_placement'] ?? 'home_section' ) );
        $cta_url   = esc_url_raw( wp_unslash( (string) ( $_POST['hs_notice_cta_url'] ?? '' ) ) );
        $cta_label = sanitize_text_field( wp_unslash( (string) ( $_POST['hs_notice_cta_label'] ?? 'Read Notice →' ) ) );
        $expires   = sanitize_text_field( wp_unslash( (string) ( $_POST['hs_notice_expires_at'] ?? '' ) ) );
        $pinned    = isset( $_POST['hs_notice_pinned'] ) ? '1' : '0';

        update_post_meta( $post_id, '_hs_notice_urgency', $urgency );
        update_post_meta( $post_id, '_hs_notice_placement', $placement );
        update_post_meta( $post_id, '_hs_notice_cta_url', $cta_url );
        update_post_meta( $post_id, '_hs_notice_cta_label', $cta_label );
        update_post_meta( $post_id, '_hs_notice_expires_at', $expires );
        update_post_meta( $post_id, '_hs_notice_pinned', $pinned );
        self::purge_notice_cache();
    }

    /**
     * Get active non-expired notices from hs_notice CPT + curated quick notices.
     *
     * @return array<int,array<string,mixed>>
     */
    public static function get_active_notices( string $placement = 'all', int $limit = 4 ): array {
        $today = current_time( 'Y-m-d' );
        $items = array();

        // 1. Custom quick notices from Control Center Notice Composer
        $custom = get_option( self::OPTION_CUSTOM_NOTICES, array() );
        if ( is_array( $custom ) ) {
            foreach ( $custom as $cn ) {
                if ( empty( $cn['enabled'] ) || empty( $cn['title'] ) ) {
                    continue;
                }
                $exp = (string) ( $cn['expires_at'] ?? '' );
                if ( '' !== $exp && $exp < $today ) {
                    continue;
                }
                $c_place = (string) ( $cn['placement'] ?? 'home_section' );
                if ( 'all' !== $placement && $c_place !== $placement ) {
                    continue;
                }
                $items[] = array(
                    'id'        => (string) ( $cn['id'] ?? md5( (string) $cn['title'] ) ),
                    'title'     => (string) $cn['title'],
                    'summary'   => (string) ( $cn['summary'] ?? '' ),
                    'urgency'   => (string) ( $cn['urgency'] ?? 'info' ),
                    'placement' => $c_place,
                    'pinned'    => ! empty( $cn['pinned'] ),
                    'url'       => ! empty( $cn['url'] ) ? (string) $cn['url'] : home_url( '/notices/' ),
                    'cta_label' => (string) ( $cn['cta_label'] ?? 'Details →' ),
                    'date'      => (string) ( $cn['created_at'] ?? $today ),
                );
            }
        }

        // 2. Published `hs_notice` CPT posts
        $q = new \WP_Query( array(
            'post_type'      => 'hs_notice',
            'post_status'    => 'publish',
            'posts_per_page' => max( $limit * 2, 8 ),
            'orderby'        => 'date',
            'order'          => 'DESC',
            'no_found_rows'  => true,
        ) );

        foreach ( $q->posts as $p ) {
            $exp = (string) get_post_meta( $p->ID, '_hs_notice_expires_at', true );
            if ( '' !== $exp && $exp < $today ) {
                continue;
            }
            $n_place = (string) ( get_post_meta( $p->ID, '_hs_notice_placement', true ) ?: 'home_section' );
            if ( 'all' !== $placement && $n_place !== $placement ) {
                continue;
            }
            $cta_url = (string) get_post_meta( $p->ID, '_hs_notice_cta_url', true );
            $items[] = array(
                'id'        => 'post_' . $p->ID,
                'title'     => get_the_title( $p->ID ),
                'summary'   => wp_trim_words( wp_strip_all_tags( $p->post_excerpt ?: $p->post_content ), 18, '...' ),
                'urgency'   => (string) ( get_post_meta( $p->ID, '_hs_notice_urgency', true ) ?: 'info' ),
                'placement' => $n_place,
                'pinned'    => '1' === (string) get_post_meta( $p->ID, '_hs_notice_pinned', true ),
                'url'       => '' !== $cta_url ? $cta_url : (string) get_permalink( $p->ID ),
                'cta_label' => (string) ( get_post_meta( $p->ID, '_hs_notice_cta_label', true ) ?: 'Read →' ),
                'date'      => get_the_date( 'M j, Y', $p->ID ),
            );
        }

        // Sort pinned first
        usort( $items, static fn( array $a, array $b ): int => (int) ! empty( $b['pinned'] ) <=> (int) ! empty( $a['pinned'] ) );

        return array_slice( $items, 0, $limit );
    }

    /**
     * Save custom notice list from Control Center.
     *
     * @param array<int,array<string,mixed>> $raw_list
     */
    public static function save_custom_notices( array $raw_list ): void {
        $clean = array();
        foreach ( $raw_list as $row ) {
            if ( ! is_array( $row ) ) {
                continue;
            }
            $title = sanitize_text_field( (string) ( $row['title'] ?? '' ) );
            if ( '' === $title ) {
                continue;
            }
            $urgency   = sanitize_key( (string) ( $row['urgency'] ?? 'info' ) );
            $placement = sanitize_key( (string) ( $row['placement'] ?? 'home_section' ) );
            $clean[] = array(
                'id'         => sanitize_key( (string) ( $row['id'] ?? ( 'n_' . wp_generate_password( 6, false ) ) ) ),
                'title'      => $title,
                'summary'    => sanitize_text_field( (string) ( $row['summary'] ?? '' ) ),
                'urgency'    => in_array( $urgency, array( 'info', 'release', 'warning', 'urgent' ), true ) ? $urgency : 'info',
                'placement'  => in_array( $placement, array( 'home_section', 'top_bar', 'archive' ), true ) ? $placement : 'home_section',
                'url'        => esc_url_raw( (string) ( $row['url'] ?? '' ) ),
                'cta_label'  => sanitize_text_field( (string) ( $row['cta_label'] ?? 'Details →' ) ),
                'expires_at' => sanitize_text_field( (string) ( $row['expires_at'] ?? '' ) ),
                'pinned'     => ! empty( $row['pinned'] ) ? 1 : 0,
                'enabled'    => ! empty( $row['enabled'] ) ? 1 : 0,
                'created_at' => sanitize_text_field( (string) ( $row['created_at'] ?? current_time( 'Y-m-d' ) ) ),
            );
        }
        update_option( self::OPTION_CUSTOM_NOTICES, $clean, false );
        self::purge_notice_cache();
    }
}
