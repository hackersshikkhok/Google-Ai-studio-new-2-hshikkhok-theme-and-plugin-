<?php
/**
 * Unified 7-Variant Card Component
 * Variants: compact | standard | large | horizontal | vertical | featured | minimal
 *
 * @var array<string,mixed> $args
 */

declare(strict_types=1);

$item    = $args['item'] ?? array();
$variant = (string) ( $args['variant'] ?? 'standard' );
$opts    = is_array( $args['opts'] ?? null ) ? $args['opts'] : array();

if ( empty( $item ) ) {
    return;
}

$show_thumb   = (bool) ( $opts['show_thumb'] ?? true );
$show_excerpt = (bool) ( $opts['show_excerpt'] ?? true );
$show_author  = (bool) ( $opts['show_author'] ?? true );
$show_metrics = (bool) ( $opts['show_metrics'] ?? true );
$priority     = (bool) ( $opts['priority_img'] ?? false );
$extra_class  = sanitize_html_class( (string) ( $opts['class'] ?? '' ) );

$pillar = (string) ( $item['pillar'] ?? 'editorial' );
$thumb  = (string) ( $item['thumb'] ?? '' );
$url    = (string) ( $item['url'] ?? '#' );
$title  = (string) ( $item['title'] ?? '' );
$badge  = (string) ( $item['badge'] ?? 'Article' );
$tag    = (string) ( $item['type_tag'] ?? '' );
$extra  = is_array( $item['extra'] ?? null ) ? $item['extra'] : array();
?>
<article class="hs-card hs-card--<?php echo esc_attr( $variant ); ?> <?php echo esc_attr( $extra_class ); ?>"
         data-pillar="<?php echo esc_attr( $pillar ); ?>"
         <?php if ( ! empty( $opts['data_attrs'] ) && is_array( $opts['data_attrs'] ) ) : ?>
             <?php foreach ( $opts['data_attrs'] as $dk => $dv ) : ?>
                 data-<?php echo esc_attr( sanitize_key( (string) $dk ) ); ?>="<?php echo esc_attr( (string) $dv ); ?>"
             <?php endforeach; ?>
         <?php endif; ?>>

    <?php if ( $show_thumb && '' !== $thumb && 'minimal' !== $variant && 'compact' !== $variant ) : ?>
        <a href="<?php echo esc_url( $url ); ?>" class="hs-card__media" aria-label="<?php echo esc_attr( $title ); ?>">
            <img src="<?php echo esc_url( $thumb ); ?>"
                 alt="<?php echo esc_attr( $title ); ?>"
                 loading="<?php echo $priority ? 'eager' : 'lazy'; ?>"
                 decoding="async"
                 <?php echo $priority ? 'fetchpriority="high"' : ''; ?> />
        </a>
    <?php endif; ?>

    <div class="hs-card__main" style="display:flex;flex-direction:column;justify-content:space-between;flex:1;min-width:0;gap:6px;">
        <div>
            <div class="hs-card__top">
                <span class="hs-card__badge"><?php echo esc_html( $badge ); ?></span>
                <?php if ( ! empty( $extra['price'] ) ) : ?>
                    <span class="hs-card__type-tag" style="color:var(--hs-accent-emerald);font-weight:800;"><?php echo esc_html( (string) $extra['price'] ); ?></span>
                <?php elseif ( ! empty( $extra['score'] ) ) : ?>
                    <span class="hs-card__type-tag" style="color:var(--hs-platform-community);font-weight:800;">★ <?php echo esc_html( (string) $extra['score'] ); ?></span>
                <?php elseif ( '' !== $tag ) : ?>
                    <span class="hs-card__type-tag"><?php echo esc_html( $tag ); ?><?php echo ! empty( $item['read_min'] ) ? ' · ' . (int) $item['read_min'] . 'm' : ''; ?></span>
                <?php elseif ( ! empty( $item['read_min'] ) ) : ?>
                    <span class="hs-card__type-tag"><?php echo (int) $item['read_min']; ?>m</span>
                <?php endif; ?>
            </div>

            <h3 class="hs-card__title">
                <a href="<?php echo esc_url( $url ); ?>"><?php echo esc_html( $title ); ?></a>
            </h3>

            <?php if ( $show_excerpt && '' !== (string) ( $item['excerpt'] ?? '' ) && 'compact' !== $variant && 'minimal' !== $variant ) : ?>
                <p class="hs-card__excerpt"><?php echo esc_html( (string) $item['excerpt'] ); ?></p>
            <?php endif; ?>
        </div>

        <div class="hs-card__foot">
            <?php if ( $show_author && '' !== (string) ( $item['author'] ?? '' ) ) : ?>
                <?php if ( '' !== (string) ( $item['author_url'] ?? '' ) ) : ?>
                    <a href="<?php echo esc_url( (string) $item['author_url'] ); ?>" class="hs-card__author">
                        <?php if ( '' !== (string) ( $item['avatar'] ?? '' ) ) : ?>
                            <img src="<?php echo esc_url( (string) $item['avatar'] ); ?>" alt="<?php echo esc_attr( (string) $item['author'] ); ?>" loading="lazy" />
                        <?php endif; ?>
                        <span style="overflow:hidden;text-overflow:ellipsis;white-space:nowrap;max-width:120px;"><?php echo esc_html( (string) $item['author'] ); ?></span>
                    </a>
                <?php else : ?>
                    <span class="hs-card__author"><?php echo esc_html( (string) $item['author'] ); ?></span>
                <?php endif; ?>
            <?php elseif ( '' !== (string) ( $item['date'] ?? '' ) ) : ?>
                <span><?php echo esc_html( (string) $item['date'] ); ?></span>
            <?php endif; ?>

            <div style="display:inline-flex;align-items:center;gap:8px;margin-left:auto;">
                <?php if ( $show_metrics ) : ?>
                    <span title="Views">👁 <?php echo (int) ( $item['views'] ?? 0 ); ?></span>
                    <?php if ( isset( $item['likes'] ) && (int) $item['likes'] > 0 ) : ?>
                        <span title="Likes">♥ <?php echo (int) $item['likes']; ?></span>
                    <?php endif; ?>
                    <?php if ( isset( $item['comments'] ) && (int) $item['comments'] > 0 ) : ?>
                        <span title="Comments">💬 <?php echo (int) $item['comments']; ?></span>
                    <?php endif; ?>
                <?php endif; ?>
                <?php if ( ! empty( $opts['show_cta'] ) ) : ?>
                    <a href="<?php echo esc_url( $url ); ?>" class="hs-card__cta"><?php echo esc_html( (string) ( $item['cta_label'] ?? 'Read →' ) ); ?></a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</article>
