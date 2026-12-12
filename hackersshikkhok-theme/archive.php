<?php
/**
 * Master Archive & Category Template - HackersShikkhok
 * Mobile-First · Light/Dark Auto Parity · Unified Editorial Cards · Guarded AdSense
 */
declare(strict_types=1);

get_header();

$sort = isset( $_GET['sort'] ) ? sanitize_key( (string) wp_unslash( $_GET['sort'] ) ) : 'latest';
if ( ! in_array( $sort, array( 'latest', 'popular', 'discussed' ), true ) ) {
    $sort = 'latest';
}

$current_paged = max( 1, (int) get_query_var( 'paged' ) );
$queried_obj   = get_queried_object();
$child_cats    = array();
if ( is_category() && $queried_obj instanceof WP_Term ) {
    $child_cats = get_categories( array( 'parent' => $queried_obj->term_id, 'hide_empty' => false ) );
}
$top_tags = get_tags( array( 'number' => 10, 'orderby' => 'count', 'order' => 'DESC' ) );

$archive_query = null;
if ( 'latest' !== $sort ) {
    global $wp_query;
    $q_args = array_merge(
        $wp_query->query_vars,
        array(
            'paged'   => $current_paged,
            'orderby' => ( 'popular' === $sort ) ? 'meta_value_num' : 'comment_count',
            'order'   => 'DESC',
        )
    );
    if ( 'popular' === $sort ) {
        $q_args['meta_key'] = 'hs_views_count';
    }
    $archive_query = new WP_Query( $q_args );
}

global $wp_query;
$total_pages = $archive_query ? (int) $archive_query->max_num_pages : (int) $wp_query->max_num_pages;
?>
<main id="primary" class="site-main hs-archive-page-wrap hs-portal-shell">
    <div class="hs-portal-container">

        <header class="hs-portal-hero">
            <span class="hs-portal-kicker">📁 KNOWLEDGE ARCHIVE</span>
            <h1 class="hs-portal-title"><?php the_archive_title(); ?></h1>
            <div class="hs-portal-subtitle">
                <?php the_archive_description(); ?>
            </div>

            <?php
            if ( class_exists( '\\HackersShikkhok\\Theme\\Modules\\SEO\\SocialShareImageEngine' ) ) :
                $arch_img = ( $queried_obj instanceof \WP_Term )
                    ? \HackersShikkhok\Theme\Modules\SEO\SocialShareImageEngine::resolve_term_og_image( $queried_obj )
                    : \HackersShikkhok\Theme\Modules\SEO\SocialShareImageEngine::resolve_hub_og_image( (string) ( get_post_type() ?: 'home' ) );
                if ( ! empty( $arch_img['url'] ) ) :
            ?>
                <figure style="margin:14px 0 4px;max-width:360px;">
                    <img src="<?php echo esc_url( (string) $arch_img['url'] ); ?>"
                         alt="<?php echo esc_attr( wp_strip_all_tags( get_the_archive_title() ) . ' — HackersShikkhok' ); ?>"
                         width="<?php echo (int) ( $arch_img['width'] ?? 1200 ); ?>"
                         height="<?php echo (int) ( $arch_img['height'] ?? 630 ); ?>"
                         decoding="async"
                         style="width:100%;height:auto;aspect-ratio:1200/630;border-radius:14px;object-fit:cover;display:block;border:1px solid var(--hs-border-line);" />
                </figure>
            <?php
                endif;
            endif;
            ?>

            <?php if ( ! empty( $child_cats ) ) : ?>
                <div style="display:flex; gap:8px; flex-wrap:wrap; margin-top:14px;">
                    <?php foreach ( $child_cats as $cc ) : ?>
                        <a href="<?php echo esc_url( (string) get_category_link( $cc->term_id ) ); ?>" class="hs-btn-ghost" style="min-height:32px; padding:4px 11px; font-size:12px;">
                            <?php echo esc_html( $cc->name ); ?> (<?php echo (int) $cc->count; ?>)
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <?php if ( ! empty( $top_tags ) && ! is_wp_error( $top_tags ) ) : ?>
                <div style="display:flex; gap:6px; flex-wrap:wrap; margin-top:12px; align-items:center;">
                    <span style="font-size:11px; color:var(--hs-text-muted); font-weight:700;">Popular Tags:</span>
                    <?php foreach ( $top_tags as $tg ) : ?>
                        <a href="<?php echo esc_url( (string) get_tag_link( $tg->term_id ) ); ?>" style="padding:3px 9px; background:var(--hs-bg-elevated); border:1px solid var(--hs-border-line); border-radius:6px; color:var(--hs-text-main); font-size:11px; text-decoration:none; font-family:var(--font-mono);">
                            #<?php echo esc_html( $tg->name ); ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </header>

        <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px; margin-bottom:20px;">
            <div class="hs-forum-tabs" style="margin-bottom:0;">
                <a href="<?php echo esc_url( remove_query_arg( 'sort' ) ); ?>" class="hs-forum-tab-btn <?php echo 'latest' === $sort ? 'is-active' : ''; ?>">⏱ Latest</a>
                <a href="<?php echo esc_url( add_query_arg( 'sort', 'popular' ) ); ?>" class="hs-forum-tab-btn <?php echo 'popular' === $sort ? 'is-active' : ''; ?>">🔥 Most Viewed</a>
                <a href="<?php echo esc_url( add_query_arg( 'sort', 'discussed' ) ); ?>" class="hs-forum-tab-btn <?php echo 'discussed' === $sort ? 'is-active' : ''; ?>">💬 Most Discussed</a>
            </div>
            <a href="<?php echo esc_url( home_url( '/new-post/' ) ); ?>" class="hs-btn-pillar" style="min-height:36px; padding:7px 14px; font-size:12.5px;">+ Publish Article</a>
        </div>

        <div class="hs-portal-split">
            <div style="min-width:0;">
                <?php
                $active_loop = $archive_query ?: null;
                $has_items   = $active_loop ? $active_loop->have_posts() : have_posts();
                if ( $has_items ) :
                ?>
                    <div class="hs-ds-grid">
                        <?php
                        if ( $active_loop ) {
                            while ( $active_loop->have_posts() ) {
                                $active_loop->the_post();
                                if ( function_exists( 'hs_render_card' ) ) {
                                    hs_render_card( get_post(), 'standard', array( 'show_cta' => true ) );
                                } else {
                                    get_template_part( 'template-parts/post-card' );
                                }
                            }
                            wp_reset_postdata();
                        } else {
                            while ( have_posts() ) {
                                the_post();
                                if ( function_exists( 'hs_render_card' ) ) {
                                    hs_render_card( get_post(), 'standard', array( 'show_cta' => true ) );
                                } else {
                                    get_template_part( 'template-parts/post-card' );
                                }
                            }
                        }
                        ?>
                    </div>

                    <?php
                    if ( function_exists( 'hs_render_pagination_bar' ) ) {
                        hs_render_pagination_bar( $current_paged, $total_pages );
                    } else {
                        the_posts_pagination( array(
                            'prev_text' => '&larr; Previous',
                            'next_text' => 'Next &rarr;',
                        ) );
                    }
                    ?>
                <?php else : ?>
                    <div class="hs-surface-card" style="text-align:center; padding:36px 20px;">
                        <span style="font-size:34px;">🔍</span>
                        <h3 style="color:var(--hs-text-main); margin:10px 0;">No articles published in this archive yet.</h3>
                        <p style="color:var(--hs-text-muted); font-size:14px; max-width:500px; margin:0 auto 18px;">
                            Explore our Academic Faculties or launch our Verified Browser Tools Lab below.
                        </p>
                        <div style="display:flex; gap:10px; justify-content:center; flex-wrap:wrap;">
                            <a href="<?php echo esc_url( home_url( '/courses/' ) ); ?>" class="hs-btn-pillar hs-btn-pillar--academy">🎓 Explore Academy</a>
                            <a href="<?php echo esc_url( home_url( '/tools/' ) ); ?>" class="hs-btn-pillar hs-btn-pillar--tools">⚡ Verified Tools</a>
                            <a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="hs-btn-ghost">🏠 Home</a>
                        </div>
                    </div>
                <?php endif; ?>

                <?php if ( class_exists( '\HackersShikkhok\Theme\Modules\Monetization\AdSenseAutomationEngine' ) ) : ?>
                    <?php \HackersShikkhok\Theme\Modules\Monetization\AdSenseAutomationEngine::render_ad_slot_guarded( 'archive_footer' ); ?>
                <?php endif; ?>
            </div>

            <?php get_sidebar(); ?>
        </div>

    </div>
</main>

<?php
get_footer();
