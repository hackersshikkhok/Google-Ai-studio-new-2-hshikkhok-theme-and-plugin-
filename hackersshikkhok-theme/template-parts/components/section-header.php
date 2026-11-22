<?php
/**
 * Consistent Section Header Component
 *
 * @var array<string,mixed> $args
 */

declare(strict_types=1);

$title      = (string) ( $args['title'] ?? '' );
$subtitle   = (string) ( $args['subtitle'] ?? '' );
$link_url   = (string) ( $args['link_url'] ?? '' );
$link_label = (string) ( $args['link_label'] ?? 'View All →' );
$pillar     = (string) ( $args['pillar'] ?? 'editorial' );
?>
<div class="hs-sec-head-row" data-pillar="<?php echo esc_attr( $pillar ); ?>">
    <div>
        <h2 class="hs-sec-title"><?php echo esc_html( $title ); ?></h2>
        <?php if ( '' !== $subtitle ) : ?>
            <p class="hs-sec-sub"><?php echo esc_html( $subtitle ); ?></p>
        <?php endif; ?>
    </div>
    <?php if ( '' !== $link_url ) : ?>
        <a href="<?php echo esc_url( $link_url ); ?>" class="hs-sec-view-link"><?php echo esc_html( $link_label ); ?></a>
    <?php endif; ?>
</div>
