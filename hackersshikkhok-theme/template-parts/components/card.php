<?php
/**
 * Unified Dual-Responsive Post & Content Card Component
 * Desktop Layout options: vertical_top (default) | horizontal_left | spotlight_left | spotlight_right | compact | minimal | featured
 * Mobile Layout options:  horizontal_left (default) | vertical_top | spotlight_left | spotlight_right | compact | minimal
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

$desktop_layout = (string) ( $opts['desktop_layout'] ?? 'vertical_top' );
$mobile_layout  = (string) ( $opts['mobile_layout'] ?? 'spotlight_right' );

$show_thumb   = (bool) ( $opts['show_thumb'] ?? true );
$show_excerpt = (bool) ( $opts['show_excerpt'] ?? true );
$show_author  = (bool) ( $opts['show_author'] ?? true );
$show_metrics = (bool) ( $opts['show_metrics'] ?? true );
$priority     = (bool) ( $opts['priority_img'] ?? false );
$extra_class  = sanitize_html_class( (string) ( $opts['class'] ?? '' ) );

$pid       = (int) ( $item['id'] ?? 0 );
$pillar    = (string) ( $item['pillar'] ?? 'editorial' );
$thumb     = (string) ( $item['thumb'] ?? '' );
$thumb_id  = (int) ( $item['thumb_id'] ?? 0 );
$url       = (string) ( $item['url'] ?? '#' );
$title     = (string) ( $item['title'] ?? '' );
$badge     = (string) ( $item['badge'] ?? 'Article' );
$cat_url   = (string) ( $item['cat_url'] ?? home_url( '/categories/' ) );
$cat_icon  = (string) ( $item['cat_icon'] ?? '📂' );
$cat_color = (string) ( $item['cat_color'] ?? '#2563EB' );
$tag       = (string) ( $item['type_tag'] ?? '' );
$date_str  = (string) ( $item['date'] ?? '' );
$time_ago  = (string) ( $item['time_ago'] ?? $date_str );
$cta_label = (string) ( $item['cta_label'] ?? 'Read →' );
$views     = (int) ( $item['views'] ?? 0 );
$likes     = (int) ( $item['likes'] ?? 0 );
$is_liked  = ! empty( $item['is_liked'] );
$comments  = (int) ( $item['comments'] ?? 0 );
$extra     = is_array( $item['extra'] ?? null ) ? $item['extra'] : array();

$uses_spotlight = in_array( $desktop_layout, array( 'spotlight_left', 'spotlight_right' ), true )
    || in_array( $mobile_layout, array( 'spotlight_left', 'spotlight_right' ), true );

$render_media        = $show_thumb && ( ( 'minimal' !== $variant && 'compact' !== $variant ) || $uses_spotlight );
$compact_excerpt_cls = ( 'compact' === $variant || 'minimal' === $variant ) ? ' hs-card__excerpt--spotlight-only' : '';
$spotlight_media_cls = ( 'compact' === $variant || 'minimal' === $variant ) ? ' hs-card__media--spotlight-only' : '';
?>
<article class="hs-card hs-post-card hs-card--<?php echo esc_attr( $variant ); ?> <?php echo esc_attr( $extra_class ); ?>"
         data-pillar="<?php echo esc_attr( $pillar ); ?>"
         data-desktop-layout="<?php echo esc_attr( $desktop_layout ); ?>"
         data-mobile-layout="<?php echo esc_attr( $mobile_layout ); ?>"
         style="--hs-cat-tint: <?php echo esc_attr( $cat_color ); ?>;"
         <?php if ( ! empty( $opts['data_attrs'] ) && is_array( $opts['data_attrs'] ) ) : ?>
             <?php foreach ( $opts['data_attrs'] as $dk => $dv ) : ?>
                 data-<?php echo esc_attr( sanitize_key( (string) $dk ) ); ?>="<?php echo esc_attr( (string) $dv ); ?>"
             <?php endforeach; ?>
         <?php endif; ?>>

    <?php if ( $render_media ) : ?>
        <a href="<?php echo esc_url( $url ); ?>" class="hs-card__media<?php echo esc_attr( $spotlight_media_cls ); ?>" aria-label="<?php echo esc_attr( $title ); ?>">
            <?php if ( $thumb_id > 0 ) : ?>
                <?php
                echo wp_get_attachment_image(
                    $thumb_id,
                    'medium',
                    false,
                    array(
                        'alt'           => $title,
                        'sizes'         => '(max-width: 767px) 136px, 340px',
                        'loading'       => $priority ? 'eager' : 'lazy',
                        'decoding'      => $priority ? 'sync' : 'async',
                        'fetchpriority' => $priority ? 'high' : 'auto',
                    )
                );
                ?>
            <?php elseif ( '' !== $thumb ) : ?>
                <img src="<?php echo esc_url( $thumb ); ?>"
                     alt="<?php echo esc_attr( $title ); ?>"
                     width="300"
                     height="169"
                     loading="<?php echo $priority ? 'eager' : 'lazy'; ?>"
                     decoding="<?php echo $priority ? 'sync' : 'async'; ?>"
                     <?php echo $priority ? 'fetchpriority="high"' : ''; ?> />
            <?php else : ?>
                <div class="hs-card__thumb-fallback">
                    <span class="hs-card__thumb-fallback-icon" aria-hidden="true"><?php echo esc_html( $cat_icon ); ?></span>
                    <span class="hs-card__thumb-fallback-label"><?php echo esc_html( $badge ); ?></span>
                </div>
            <?php endif; ?>

            <span class="hs-card__cat-overlay">
                <span aria-hidden="true"><?php echo esc_html( $cat_icon ); ?></span>
                <span><?php echo esc_html( $badge ); ?></span>
            </span>
        </a>
    <?php endif; ?>

    <div class="hs-card__main">
        <div class="hs-card__content-top">
            <?php
            $has_inline_meta  = ! empty( $extra['price'] ) || ! empty( $extra['score'] );
            $top_spotlight    = $render_media && ! $has_inline_meta;
            if ( ! $render_media || $has_inline_meta || '' !== $badge ) :
            ?>
                <div class="hs-card__top<?php echo $top_spotlight ? ' hs-card__top--spotlight-only' : ''; ?>">
                    <?php if ( '' !== $badge ) : ?>
                        <a href="<?php echo esc_url( $cat_url ); ?>" class="hs-card__badge<?php echo $render_media ? ' hs-card__badge--spotlight-only' : ''; ?>">
                            <span aria-hidden="true"><?php echo esc_html( $cat_icon ); ?></span> <?php echo esc_html( $badge ); ?>
                        </a>
                    <?php endif; ?>
                    <?php if ( ! empty( $extra['price'] ) ) : ?>
                        <span class="hs-card__type-tag" style="color:var(--hs-accent-emerald);font-weight:800;"><?php echo esc_html( (string) $extra['price'] ); ?></span>
                    <?php elseif ( ! empty( $extra['score'] ) ) : ?>
                        <span class="hs-card__type-tag" style="color:var(--hs-platform-community);font-weight:800;">★ <?php echo esc_html( (string) $extra['score'] ); ?></span>
                    <?php elseif ( ! $render_media && '' !== $tag ) : ?>
                        <span class="hs-card__type-tag"><?php echo esc_html( $tag ); ?><?php echo ! empty( $item['read_min'] ) ? ' · ' . (int) $item['read_min'] . 'm' : ''; ?></span>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <h3 class="hs-card__title">
                <a href="<?php echo esc_url( $url ); ?>"><?php echo esc_html( $title ); ?></a>
            </h3>

            <?php if ( $show_excerpt && '' !== (string) ( $item['excerpt'] ?? '' ) && ( ( 'compact' !== $variant && 'minimal' !== $variant ) || $uses_spotlight ) ) : ?>
                <p class="hs-card__excerpt<?php echo esc_attr( $compact_excerpt_cls ); ?>"><?php echo esc_html( (string) $item['excerpt'] ); ?></p>
            <?php endif; ?>
        </div>

        <div class="hs-card__foot">
            <div class="hs-card__byline">
                <?php if ( $show_author && '' !== (string) ( $item['author'] ?? '' ) ) : ?>
                    <?php if ( '' !== (string) ( $item['author_url'] ?? '' ) ) : ?>
                        <a href="<?php echo esc_url( (string) $item['author_url'] ); ?>" class="hs-card__author" title="<?php echo esc_attr( (string) $item['author'] ); ?>">
                            <?php if ( '' !== (string) ( $item['avatar'] ?? '' ) ) : ?>
                                <img src="<?php echo esc_url( (string) $item['avatar'] ); ?>" alt="<?php echo esc_attr( (string) $item['author'] ); ?>" class="hs-card__avatar" width="20" height="20" loading="lazy" decoding="async" />
                            <?php endif; ?>
                            <span class="hs-card__author-name"><?php echo esc_html( (string) $item['author'] ); ?></span>
                        </a>
                    <?php else : ?>
                        <span class="hs-card__author"><span class="hs-card__author-name"><?php echo esc_html( (string) $item['author'] ); ?></span></span>
                    <?php endif; ?>
                <?php endif; ?>

                <?php if ( '' !== $date_str ) : ?>
                    <span class="hs-card__date hs-card__date--spotlight-only" title="Published Date"><span aria-hidden="true">📅</span><span><?php echo esc_html( $date_str ); ?></span></span>
                <?php endif; ?>

                <?php if ( '' !== $time_ago ) : ?>
                    <span class="hs-card__time" title="<?php echo esc_attr( $date_str ); ?>"><span class="hs-card__time-ico" aria-hidden="true">🕒</span><span><?php echo esc_html( $time_ago ); ?></span></span>
                <?php endif; ?>
            </div>

            <?php if ( $show_metrics ) : ?>
                <div class="hs-card__metrics">
                    <?php if ( $pid > 0 ) : ?>
                        <button type="button"
                                class="hs-like-btn hs-card__like-btn <?php echo $is_liked ? 'is-liked' : ''; ?>"
                                data-post-id="<?php echo (int) $pid; ?>"
                                aria-pressed="<?php echo $is_liked ? 'true' : 'false'; ?>"
                                aria-label="Like <?php echo esc_attr( $title ); ?> (<?php echo (int) $likes; ?>)"
                                title="Like">
                            <span class="hs-like-heart" aria-hidden="true">❤️</span>
                            <span class="hs-likes-count hs-tabular"><?php echo (int) $likes; ?></span>
                        </button>
                    <?php else : ?>
                        <span class="hs-card__stat hs-tabular" title="Likes">❤️ <?php echo (int) $likes; ?></span>
                    <?php endif; ?>

                    <span class="hs-card__stat hs-tabular" title="Views">👁 <?php echo (int) $views; ?></span>
                    <span class="hs-card__stat hs-tabular" title="Comments">💬 <?php echo (int) $comments; ?></span>
                </div>
            <?php endif; ?>

            <?php $cta_bar_cls = ! empty( $opts['show_cta'] ) ? 'hs-card__cta-bar' : 'hs-card__cta-bar hs-card__cta--spotlight-only'; ?>
            <div class="<?php echo esc_attr( $cta_bar_cls ); ?>">
                <a href="<?php echo esc_url( $url ); ?>" class="hs-card__cta" aria-label="<?php echo esc_attr( $cta_label . ': ' . $title ); ?>"><?php echo esc_html( $cta_label ); ?></a>
                <?php if ( ! empty( $item['read_min'] ) ) : ?>
                    <span class="hs-card__read-time">⏱ <?php echo (int) $item['read_min']; ?> min read</span>
                <?php endif; ?>
            </div>
        </div>
    </div>
</article>
