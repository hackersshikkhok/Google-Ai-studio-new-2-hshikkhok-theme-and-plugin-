<?php
declare(strict_types=1);

namespace HackersShikkhok\Theme\Modules\Platform;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class YouTubeManager {
    public const CHANNEL_HANDLE = '@HackersShikkhok';

    public static function register(): void {
        add_shortcode( 'hs_youtube_companion', array( self::class, 'render_companion_shortcode' ) );
        add_action( 'add_meta_boxes', array( self::class, 'register_meta_box' ) );
        add_action( 'save_post', array( self::class, 'save_companion_video_meta' ) );
    }

    public static function register_meta_box(): void {
        add_meta_box(
            'hs_youtube_companion_box',
            __( 'YouTube Companion Video', 'hackersshikkhok-core' ),
            array( self::class, 'render_meta_box' ),
            array( 'tutorials', 'post', 'tools', 'cyber_guide' ),
            'side',
            'default'
        );
    }

    public static function render_meta_box( \WP_Post $post ): void {
        wp_nonce_field( 'hs_save_youtube_meta', 'hs_youtube_meta_nonce' );
        $video_id = get_post_meta( $post->ID, '_hs_youtube_video_id', true );
        ?>
        <p>
            <label for="hs_youtube_video_id"><strong><?php esc_html_e( 'YouTube Video ID or URL:', 'hackersshikkhok-core' ); ?></strong></label>
            <input type="text" id="hs_youtube_video_id" name="hs_youtube_video_id" value="<?php echo esc_attr( (string) $video_id ); ?>" class="widefat" placeholder="e.g. dQw4w9WgXcQ" />
        </p>
        <p class="description"><?php esc_html_e( 'Official Channel: @HackersShikkhok. Enter 11-char ID or full URL.', 'hackersshikkhok-core' ); ?></p>
        <?php
    }

    public static function save_companion_video_meta( int $post_id ): void {
        if ( ! isset( $_POST['hs_youtube_meta_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['hs_youtube_meta_nonce'] ), 'hs_save_youtube_meta' ) ) {
            return;
        }
        if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
            return;
        }
        if ( ! current_user_can( 'edit_post', $post_id ) ) {
            return;
        }
        if ( isset( $_POST['hs_youtube_video_id'] ) ) {
            $raw = sanitize_text_field( wp_unslash( $_POST['hs_youtube_video_id'] ) );
            if ( preg_match( '%(?:youtube(?:-nocookie)?\.com/(?:[^/]+/.+/|(?:v|e(?:mbed)?)/|.*[?&]v=)|youtu\.be/)([^"&?/\s]{11})%i', $raw, $match ) ) {
                $raw = $match[1];
            }
            update_post_meta( $post_id, '_hs_youtube_video_id', $raw );
        }
    }

    public static function render_companion_shortcode( array $atts = array() ): string {
        $post_id = get_the_ID();
        if ( ! $post_id ) {
            return '';
        }
        $meta = self::get_companion_video_meta( $post_id );
        if ( empty( $meta['video_id'] ) ) {
            return '';
        }
        $video_id = esc_attr( $meta['video_id'] );
        return '<div class="hs-yt-embed-box">'
             . '<iframe class="hs-yt-iframe" src="https://www.youtube-nocookie.com/embed/' . $video_id . '" title="YouTube companion video" frameborder="0" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share" allowfullscreen loading="lazy"></iframe>'
             . '</div>';
    }

    public static function get_companion_video_meta( int $post_id ): array {
        return array(
            'video_id' => sanitize_text_field( (string) get_post_meta( $post_id, '_hs_youtube_video_id', true ) ),
            'channel'  => self::CHANNEL_HANDLE,
        );
    }

    public static function render_channel_hub(): string {
        $cards = array(
            array(
                'badge' => 'Cybersecurity',
                'title' => 'Defensive Security & OWASP Walkthroughs',
                'desc'  => 'Practical security auditing, TLS/CSP hardening, and web defense tutorials.',
                'cta'   => 'Watch Playlist →',
            ),
            array(
                'badge' => 'Full-Stack Dev',
                'title' => 'WordPress, PHP 8.2 & TypeScript Engineering',
                'desc'  => 'Clean architecture guides, REST API design, and Core Web Vitals optimization.',
                'cta'   => 'Watch Tutorials →',
            ),
            array(
                'badge' => 'Python & Linux',
                'title' => 'Linux Administration & Automation Scripts',
                'desc'  => 'Server monitoring, firewall rules, bash workflows, and network diagnostics.',
                'cta'   => 'Watch Series →',
            ),
        );

        $cards_html = '';
        foreach ( $cards as $c ) {
            $cards_html .= '<a href="https://youtube.com/@HackersShikkhok" target="_blank" rel="noopener noreferrer" class="hs-hub-card hs-yt-clean-card" style="text-decoration:none;">'
                . '<div>'
                . '<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px;">'
                . '<span class="hs-card-badge hs-badge-red">' . esc_html( $c['badge'] ) . '</span>'
                . '<span style="font-size:11px;color:var(--hs-text-muted);font-family:var(--font-mono);">YouTube</span>'
                . '</div>'
                . '<h3 class="hs-card-title">' . esc_html( $c['title'] ) . '</h3>'
                . '<p class="hs-card-desc">' . esc_html( $c['desc'] ) . '</p>'
                . '</div>'
                . '<span class="hs-card-cta">' . esc_html( $c['cta'] ) . '</span>'
                . '</a>';
        }

        return '<div class="hs-yt-clean-wrap">'
             . '<div class="hs-sec-head-row">'
             . '<div>'
             . '<h2 class="hs-sec-title">Video Tutorials (@HackersShikkhok)</h2>'
             . '<p class="hs-sec-sub">Hands-on coding &amp; defensive security walkthroughs on YouTube.</p>'
             . '</div>'
             . '<a href="https://youtube.com/@HackersShikkhok" target="_blank" rel="noopener noreferrer" class="hs-yt-sub-cta">'
             . '<span>▶ Subscribe</span>'
             . '</a>'
             . '</div>'
             . '<div class="hs-3col-grid">' . $cards_html . '</div>'
             . '</div>';
    }
}
