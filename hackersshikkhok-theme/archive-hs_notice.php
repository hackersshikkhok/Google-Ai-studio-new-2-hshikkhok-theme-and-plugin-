<?php
/**
 * Platform Notices Archive & Single View (/notices/)
 */

declare(strict_types=1);

get_header();

$all_notices = class_exists( '\HackersShikkhok\Theme\Modules\Platform\NoticeManager' )
    ? \HackersShikkhok\Theme\Modules\Platform\NoticeManager::get_active_notices( 'all', 30 )
    : array();

$urgency_labels = array(
    'urgent'  => 'Urgent Alert',
    'warning' => 'Maintenance / Warning',
    'release' => 'Platform Release',
    'info'    => 'General Update',
);
?>
<main class="hs-portal-shell">
    <div class="hs-portal-container">
        <div class="hs-portal-hero">
            <div class="hs-breadcrumb">
                <a href="<?php echo esc_url( home_url( '/' ) ); ?>">Home</a>
                <span>/</span>
                <span>Platform Notices</span>
            </div>
            <span class="hs-portal-kicker">OFFICIAL ANNOUNCEMENTS</span>
            <h1 class="hs-portal-title">Platform Notices, Releases &amp; Status Advisories</h1>
            <p class="hs-portal-subtitle">Scheduled maintenance windows, new Verified Tools releases, Academy curriculum launches, and community announcements.</p>
        </div>

        <div class="hs-portal-split">
            <div style="display:flex;flex-direction:column;gap:14px;">
                <?php if ( empty( $all_notices ) ) : ?>
                    <div class="hs-surface-card" style="text-align:center;padding:36px;">
                        <h2 style="margin:0 0 8px;font-size:1.15rem;color:var(--hs-text-main);">All Systems Operational</h2>
                        <p style="margin:0;color:var(--hs-text-muted);font-size:13.5px;">No active notices or advisories at this moment.</p>
                    </div>
                <?php else : ?>
                    <?php foreach ( $all_notices as $n ) :
                        $urg = (string) ( $n['urgency'] ?? 'info' );
                    ?>
                        <article class="hs-surface-card" style="border-left:4px solid var(--hs-platform-editorial);">
                            <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;flex-wrap:wrap;margin-bottom:8px;">
                                <span class="hs-notice-badge"><?php echo esc_html( $urgency_labels[ $urg ] ?? 'Update' ); ?></span>
                                <span style="font-size:12px;color:var(--hs-text-muted);font-family:var(--font-mono);"><?php echo esc_html( (string) ( $n['date'] ?? '' ) ); ?></span>
                            </div>
                            <h2 style="margin:0 0 6px;font-size:1.15rem;font-weight:800;color:var(--hs-text-main);">
                                <a href="<?php echo esc_url( (string) ( $n['url'] ?? '#' ) ); ?>" style="color:inherit;text-decoration:none;"><?php echo esc_html( (string) $n['title'] ); ?></a>
                            </h2>
                            <?php if ( ! empty( $n['summary'] ) ) : ?>
                                <p style="margin:0 0 10px;font-size:13.5px;line-height:1.6;color:var(--hs-text-muted);"><?php echo esc_html( (string) $n['summary'] ); ?></p>
                            <?php endif; ?>
                            <a href="<?php echo esc_url( (string) ( $n['url'] ?? '#' ) ); ?>" class="hs-card__cta"><?php echo esc_html( (string) ( $n['cta_label'] ?? 'Read Full Notice →' ) ); ?></a>
                        </article>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <div><?php get_sidebar(); ?></div>
        </div>
    </div>
</main>
<?php
get_footer();
