<?php
/**
 * Consistent Single-Line Section Header Component
 *
 * @var array<string,mixed> $args
 */

declare(strict_types=1);

$title      = (string) ( $args['title'] ?? '' );
$subtitle   = (string) ( $args['subtitle'] ?? '' );
$link_url   = (string) ( $args['link_url'] ?? '' );
$link_label = (string) ( $args['link_label'] ?? 'View All →' );
$pillar     = (string) ( $args['pillar'] ?? 'editorial' );
$icon       = (string) ( $args['icon'] ?? '' );
?>
<div class="hs-sec-head-row" data-pillar="<?php echo esc_attr( $pillar ); ?>">
    <div class="hs-sec-head-left">
        <h2 class="hs-sec-title">
            <?php if ( '' !== $icon ) : ?>
                <span class="hs-sec-title-icon" aria-hidden="true"><?php echo esc_html( $icon ); ?></span>
            <?php endif; ?>
            <span class="hs-sec-title-text"><?php echo esc_html( $title ); ?></span>
        </h2>
        <?php if ( '' !== $subtitle ) : ?>
            <p class="hs-sec-sub"><?php echo esc_html( $subtitle ); ?></p>
        <?php endif; ?>
    </div>
    <?php if ( '' !== $link_url ) : ?>
        <a href="<?php echo esc_url( $link_url ); ?>" class="hs-sec-view-link"><?php echo esc_html( $link_label ); ?></a>
    <?php endif; ?>
</div>
