<?php
/**
 * Platform Notices Strip Component
 * Renders official notices from NoticeManager without polluting blog categories.
 *
 * @var array<string,mixed> $args
 */

declare(strict_types=1);

$placement = (string) ( $args['placement'] ?? 'home_section' );
$limit     = (int) ( $args['limit'] ?? (int) hs_get_setting( 'featured_notices_count', 2 ) );

if ( ! class_exists( '\HackersShikkhok\Theme\Modules\Platform\NoticeManager' ) ) {
    return;
}

$notices = \HackersShikkhok\Theme\Modules\Platform\NoticeManager::get_active_notices( $placement, max( 1, $limit ) );
if ( empty( $notices ) ) {
    return;
}

$badge_labels = array(
    'urgent'  => 'ALERT',
    'warning' => 'NOTICE',
    'release' => 'NEW',
    'info'    => 'UPDATE',
);
?>
<section class="hs-hub-section hs-sec-notice_bar" aria-label="Official Platform Notices">
    <div class="hs-notice-strip">
        <?php foreach ( $notices as $n ) :
            $nid     = (string) ( $n['id'] ?? '' );
            $urgency = (string) ( $n['urgency'] ?? 'info' );
            $label   = $badge_labels[ $urgency ] ?? 'UPDATE';
        ?>
            <div class="hs-notice-card hs-notice-card--<?php echo esc_attr( $urgency ); ?>" data-hs-notice-id="<?php echo esc_attr( $nid ); ?>">
                <div style="display:flex;align-items:center;gap:10px;min-width:0;flex:1;">
                    <span class="hs-notice-badge">
                        <?php if ( ! empty( $n['pinned'] ) ) : ?>📌 <?php endif; ?>
                        <?php echo esc_html( $label ); ?>
                    </span>
                    <a href="<?php echo esc_url( (string) ( $n['url'] ?? home_url( '/notices/' ) ) ); ?>" class="hs-notice-title" style="text-decoration:none;color:inherit;">
                        <?php echo esc_html( (string) $n['title'] ); ?>
                    </a>
                </div>
                <div style="display:flex;align-items:center;gap:8px;flex-shrink:0;">
                    <a href="<?php echo esc_url( (string) ( $n['url'] ?? home_url( '/notices/' ) ) ); ?>" class="hs-card__cta">
                        <?php echo esc_html( (string) ( $n['cta_label'] ?? 'Read →' ) ); ?>
                    </a>
                    <button type="button"
                            class="hs-notice-dismiss"
                            aria-label="Dismiss notice"
                            onclick="(function(b){var c=b.closest('[data-hs-notice-id]');if(c){try{localStorage.setItem('hs_dismissed_notice_'+c.getAttribute('data-hs-notice-id'),'1');}catch(e){}c.remove();}})(this);">✕</button>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
    <script>
    (function(){
        document.querySelectorAll('[data-hs-notice-id]').forEach(function(el){
            try {
                if (localStorage.getItem('hs_dismissed_notice_' + el.getAttribute('data-hs-notice-id')) === '1') {
                    el.remove();
                }
            } catch(e){}
        });
    })();
    </script>
</section>
