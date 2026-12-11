<?php
/**
 * Dedicated Category Archive Template - HackersShikkhok
 * Features: Category icon & color accent hero, post count, child category chips,
 * horizontal icon category switcher, sort tabs (Latest, Most Viewed, Top Liked, Discussed),
 * dual desktop/mobile cards, pagination, and Categories + Leaderboard sidebar.
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

get_header();

$term = get_queried_object();
if ( ! $term instanceof \WP_Term ) {
    require get_template_directory() . '/archive.php';
    return;
}

$cat_id    = (int) $term->term_id;
$cat_slug  = (string) $term->slug;
$cat_name  = (string) $term->name;
$cat_desc  = trim( wp_strip_all_tags( (string) term_description( $cat_id, 'category' ) ) );
$cat_count = (int) $term->count;

$visual = function_exists( 'hs_get_category_visual' )
    ? hs_get_category_visual( $cat_slug )
    : array( 'icon' => '📂', 'color' => '#2563EB' );

if ( '' === $cat_desc && class_exists( '\HackersShikkhok\Theme\Modules\Platform\CategoryArchitecture' ) ) {
    $defs = \HackersShikkhok\Theme\Modules\Platform\CategoryArchitecture::get_pillar_definitions();
    if ( isset( $defs[ $cat_slug ]['desc'] ) ) {
        $cat_desc = (string) $defs[ $cat_slug ]['desc'];
    }
}

$child_cats = get_categories( array(
    'parent'     => $cat_id,
    'hide_empty' => false,
) );

$all_cats = get_categories( array(
    'orderby'    => 'count',
    'order'      => 'DESC',
    'hide_empty' => true,
    'number'     => 14,
) );

$sort_key = isset( $_GET['sort'] ) ? sanitize_key( (string) wp_unslash( $_GET['sort'] ) ) : 'date';
if ( ! in_array( $sort_key, array( 'date', 'views', 'likes', 'comments' ), true ) ) {
    $sort_key = 'date';
}

$paged = max( 1, (int) get_query_var( 'paged' ) );
$q_args = array(
    'post_type'           => array( 'post', 'tutorials', 'cyber', 'troubleshooting', 'projects', 'code', 'device_review', 'tech_news' ),
    'post_status'         => 'publish',
    'cat'                 => $cat_id,
    'posts_per_page'      => 12,
    'paged'               => $paged,
    'ignore_sticky_posts' => true,
);

if ( 'views' === $sort_key ) {
    $q_args['meta_key'] = 'hs_views_count';
    $q_args['orderby']  = 'meta_value_num';
    $q_args['order']    = 'DESC';
} elseif ( 'likes' === $sort_key ) {
    $q_args['meta_key'] = 'hs_likes_count';
    $q_args['orderby']  = 'meta_value_num';
    $q_args['order']    = 'DESC';
} elseif ( 'comments' === $sort_key ) {
    $q_args['orderby'] = 'comment_count';
    $q_args['order']   = 'DESC';
} else {
    $q_args['orderby'] = 'date';
    $q_args['order']   = 'DESC';
}

$cat_query = new \WP_Query( $q_args );
$cat_url   = get_category_link( $cat_id );
if ( is_wp_error( $cat_url ) ) {
    $cat_url = home_url( '/category/' . rawurlencode( $cat_slug ) . '/' );
}
?>

<main id="primary" class="site-main hs-portal-container" style="padding-top:16px;padding-bottom:36px;">

    <!-- Dedicated Category Hero Card -->
    <section class="hs-category-hero-card" style="--hs-cat-tint: <?php echo esc_attr( $visual['color'] ); ?>;">
        <div class="hs-category-hero-top">
            <div class="hs-category-hero-brand">
                <span class="hs-category-hero-icon" aria-hidden="true"><?php echo esc_html( $visual['icon'] ); ?></span>
                <div style="min-width:0;">
                    <span class="hs-portal-kicker" style="margin-bottom:4px;">CATEGORY ARCHIVE</span>
                    <h1 class="hs-category-hero-title"><?php echo esc_html( $cat_name ); ?></h1>
                </div>
            </div>
            <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                <span class="hs-card__badge hs-tabular"><?php echo (int) $cat_count; ?> Articles</span>
                <a href="<?php echo esc_url( home_url( '/categories/' ) ); ?>" class="hs-btn-outline-secondary" style="padding:6px 12px;font-size:12px;">All Categories &rarr;</a>
            </div>
        </div>

        <?php if ( '' !== $cat_desc ) : ?>
            <p class="hs-category-hero-desc"><?php echo esc_html( $cat_desc ); ?></p>
        <?php endif; ?>

        <?php
        if ( class_exists( '\\HackersShikkhok\\Theme\\Modules\\SEO\\SocialShareImageEngine' ) ) :
            $cat_showcase = \HackersShikkhok\Theme\Modules\SEO\SocialShareImageEngine::resolve_term_og_image( $term );
            if ( ! empty( $cat_showcase['url'] ) ) :
        ?>
            <figure style="margin:12px 0 4px;max-width:380px;">
                <img src="<?php echo esc_url( (string) $cat_showcase['url'] ); ?>"
                     alt="<?php echo esc_attr( $cat_name . ' — Tutorials, Guides & Cybersecurity Articles on HackersShikkhok' ); ?>"
                     width="<?php echo (int) ( $cat_showcase['width'] ?? 1200 ); ?>"
                     height="<?php echo (int) ( $cat_showcase['height'] ?? 630 ); ?>"
                     decoding="async"
                     style="width:100%;height:auto;aspect-ratio:1200/630;border-radius:14px;object-fit:cover;display:block;border:1px solid var(--hs-border-line);" />
            </figure>
        <?php
            endif;
        endif;
        ?>

        <?php if ( ! empty( $child_cats ) ) : ?>
            <div class="hs-category-subchips" aria-label="Subcategories">
                <?php foreach ( $child_cats as $sub ) :
                    $slink = get_category_link( (int) $sub->term_id );
                ?>
                    <a href="<?php echo esc_url( is_wp_error( $slink ) ? '#' : (string) $slink ); ?>" class="hs-filter-pill" style="text-decoration:none;">
                        <?php echo esc_html( $sub->name ); ?> (<?php echo (int) $sub->count; ?>)
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

    <!-- Category Switcher & Sort Bar -->
    <div class="hs-category-toolbar">
        <?php if ( ! empty( $all_cats ) ) : ?>
            <nav class="hs-tab-pills-bar" aria-label="Switch category" style="margin-bottom:0;flex:1 1 auto;">
                <?php foreach ( $all_cats as $ac ) :
                    if ( 'uncategorized' === $ac->slug ) {
                        continue;
                    }
                    $ac_vis  = function_exists( 'hs_get_category_visual' ) ? hs_get_category_visual( $ac->slug ) : array( 'icon' => '📂' );
                    $ac_link = get_category_link( (int) $ac->term_id );
                    if ( is_wp_error( $ac_link ) ) {
                        continue;
                    }
                ?>
                    <a href="<?php echo esc_url( (string) $ac_link ); ?>"
                       class="hs-filter-pill <?php echo ( (int) $ac->term_id === $cat_id ) ? 'is-active' : ''; ?>"
                       style="text-decoration:none;">
                        <span aria-hidden="true"><?php echo esc_html( $ac_vis['icon'] ); ?></span>
                        <?php echo esc_html( $ac->name ); ?>
                    </a>
                <?php endforeach; ?>
            </nav>
        <?php endif; ?>

        <div class="hs-tab-pills-bar" aria-label="Sort articles" style="margin-bottom:0;">
            <?php
            $sort_tabs = array(
                'date'     => 'Latest',
                'views'    => 'Most Viewed',
                'likes'    => 'Top Liked',
                'comments' => 'Discussed',
            );
            foreach ( $sort_tabs as $sk => $slbl ) :
                $sort_href = add_query_arg( 'sort', $sk, (string) $cat_url );
            ?>
                <a href="<?php echo esc_url( $sort_href ); ?>"
                   class="hs-filter-pill <?php echo $sort_key === $sk ? 'is-active' : ''; ?>"
                   style="text-decoration:none;">
                    <?php echo esc_html( $slbl ); ?>
                </a>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- 2-Column Responsive Split: Category Posts + Platform Sidebar -->
    <div class="hs-editorial-70-30">
        <div class="hs-main-content-col">
            <?php if ( $cat_query->have_posts() ) : ?>
                <div class="hs-ds-grid">
                    <?php
                    $idx = 0;
                    while ( $cat_query->have_posts() ) :
                        $cat_query->the_post();
                        if ( function_exists( 'hs_render_card' ) ) {
                            hs_render_card(
                                get_post(),
                                'standard',
                                array(
                                    'priority_img' => ( $idx < 2 ),
                                )
                            );
                        }
                        $idx++;
                    endwhile;
                    wp_reset_postdata();
                    ?>
                </div>

                <?php
                if ( function_exists( 'hs_render_pagination_bar' ) ) {
                    hs_render_pagination_bar( $paged, (int) $cat_query->max_num_pages, (string) $cat_url, 'paged' );
                }
                ?>
            <?php else : ?>
                <div class="hs-surface-card" style="text-align:center;padding:34px 20px;">
                    <div style="font-size:34px;margin-bottom:8px;" aria-hidden="true"><?php echo esc_html( $visual['icon'] ); ?></div>
                    <h2 style="margin:0 0 6px;font-size:18px;color:var(--hs-text-main);">No posts in <?php echo esc_html( $cat_name ); ?> yet</h2>
                    <p style="margin:0 0 14px;font-size:13px;color:var(--hs-text-muted);">Explore another topic or publish the first guide in this category.</p>
                    <a href="<?php echo esc_url( home_url( '/categories/' ) ); ?>" class="hs-btn-solid-primary">Browse Categories &rarr;</a>
                </div>
            <?php endif; ?>
        </div>

        <?php get_sidebar(); ?>
    </div>

</main>

<?php
get_footer();
