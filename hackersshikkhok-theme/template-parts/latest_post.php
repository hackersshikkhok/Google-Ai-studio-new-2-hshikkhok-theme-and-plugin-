<?php
/**
 * Modular Latest Posts Section & Card Delegate
 * Clean card grid by default (optional category/sort pill filters controlled from Admin).
 *
 * @var array<string,mixed> $args
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

$mode = (string) ( $args['mode'] ?? '' );
if ( 'section' !== $mode && empty( $args['query'] ) ) {
    $pid  = get_the_ID();
    $opts = is_array( $args['opts'] ?? null ) ? $args['opts'] : array();
    if ( $pid && function_exists( 'hs_render_card' ) ) {
        hs_render_card( $pid, 'standard', $opts );
    }
    return;
}

$latest_query  = $args['query'] ?? null;
$lat_cnt       = max( 2, (int) ( $args['per_page'] ?? 6 ) );
$latest_paged  = max( 1, (int) ( $args['paged'] ?? 1 ) );
$active_sort   = (string) ( $args['active_sort'] ?? 'date' );
$show_filters  = ! empty( $args['show_filters'] );
$rest_endpoint = (string) ( $args['rest_endpoint'] ?? rest_url( 'hackersshikkhok/v1/home-posts' ) );
$variant       = (string) ( $args['variant'] ?? 'standard' );
$card_opts     = is_array( $args['card_opts'] ?? null ) ? $args['card_opts'] : array();
$layouts       = function_exists( 'hs_get_section_card_layout_settings' )
    ? hs_get_section_card_layout_settings( 'latest' )
    : array( 'desktop' => 'vertical_top', 'mobile' => 'spotlight_right' );

$card_opts['section_key']    = 'latest';
$card_opts['desktop_layout'] = $layouts['desktop'];
$card_opts['mobile_layout']  = $layouts['mobile'];

$filter_cats = $show_filters
    ? get_categories( array(
        'orderby'    => 'count',
        'order'      => 'DESC',
        'number'     => 8,
        'hide_empty' => true,
    ) )
    : array();
$has_more_init = ( $latest_query instanceof \WP_Query && (int) $latest_query->max_num_pages > $latest_paged );
?>
<div class="hs-sec-shell hs-sec-shell--editorial hs-latest-feed-block">
    <?php
    if ( function_exists( 'hs_render_section_header' ) ) {
        hs_render_section_header( 'Latest Posts', '', '', '', 'editorial', '📰' );
    }
    ?>

    <?php if ( $show_filters ) : ?>
        <div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:8px;margin-bottom:12px;">
            <?php if ( ! empty( $filter_cats ) ) : ?>
                <div class="hs-tab-pills-bar" id="hs-latest-filter-tabs" role="tablist" aria-label="Filter by category" style="margin-bottom:0;">
                    <button type="button" class="hs-filter-pill is-active" role="tab" aria-selected="true" data-post-cat="all" data-cat-url="<?php echo esc_url( home_url( '/categories/' ) ); ?>">All</button>
                    <?php foreach ( $filter_cats as $fc ) :
                        if ( 'uncategorized' === $fc->slug ) {
                            continue;
                        }
                        $fc_link = get_category_link( (int) $fc->term_id );
                        if ( is_wp_error( $fc_link ) ) {
                            $fc_link = home_url( '/category/' . rawurlencode( $fc->slug ) . '/' );
                        }
                        $vis = function_exists( 'hs_get_category_visual' ) ? hs_get_category_visual( $fc->slug ) : array( 'icon' => '📂' );
                    ?>
                        <button type="button" class="hs-filter-pill" role="tab" aria-selected="false" data-post-cat="<?php echo esc_attr( $fc->slug ); ?>" data-cat-url="<?php echo esc_url( (string) $fc_link ); ?>">
                            <span aria-hidden="true"><?php echo esc_html( $vis['icon'] ); ?></span> <?php echo esc_html( $fc->name ); ?>
                        </button>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <div class="hs-tab-pills-bar" id="hs-latest-sort-tabs" role="tablist" aria-label="Sort articles" style="margin-bottom:0;">
                <?php
                $sorts = array(
                    'date'     => 'Latest',
                    'views'    => 'Most Viewed',
                    'likes'    => 'Top Liked',
                    'comments' => 'Discussed',
                );
                foreach ( $sorts as $s_key => $s_lbl ) :
                ?>
                    <button type="button"
                            class="hs-filter-pill <?php echo $active_sort === $s_key ? 'is-active' : ''; ?>"
                            role="tab"
                            aria-selected="<?php echo $active_sort === $s_key ? 'true' : 'false'; ?>"
                            data-post-sort="<?php echo esc_attr( $s_key ); ?>">
                        <?php echo esc_html( $s_lbl ); ?>
                    </button>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>

    <div class="hs-ds-grid"
         id="hs-latest-feed-grid"
         data-endpoint="<?php echo esc_url( $rest_endpoint ); ?>"
         data-per-page="<?php echo (int) $lat_cnt; ?>"
         data-variant="<?php echo esc_attr( $variant ); ?>"
         data-desktop-layout="<?php echo esc_attr( $layouts['desktop'] ); ?>"
         data-mobile-layout="<?php echo esc_attr( $layouts['mobile'] ); ?>"
         data-sort="<?php echo esc_attr( $active_sort ); ?>">
        <?php
        if ( $latest_query instanceof \WP_Query && $latest_query->have_posts() ) :
            while ( $latest_query->have_posts() ) :
                $latest_query->the_post();
                if ( function_exists( 'hs_render_card' ) ) {
                    hs_render_card( get_post(), $variant, $card_opts );
                }
            endwhile;
            wp_reset_postdata();
        else :
            echo '<div class="hs-surface-card" style="grid-column:1/-1;text-align:center;color:var(--hs-text-muted);">No published articles found yet.</div>';
        endif;
        ?>
    </div>

    <?php
    if ( $latest_query instanceof \WP_Query && function_exists( 'hs_render_pagination_bar' ) ) {
        hs_render_pagination_bar( $latest_paged, (int) $latest_query->max_num_pages, home_url( '/' ), 'latest_page' );
    }
    ?>

    <div class="hs-sec-footer-cta">
        <button type="button"
                id="hs-load-more-posts-btn"
                class="hs-btn-solid-primary hs-sec-footer-btn"
                data-page="<?php echo (int) $latest_paged; ?>"
                style="<?php echo $has_more_init ? '' : 'display:none;'; ?>">
            Load More Articles &darr;
        </button>
    </div>
</div>
