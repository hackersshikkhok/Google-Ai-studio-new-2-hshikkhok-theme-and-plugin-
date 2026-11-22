<?php
/**
 * Master Architecture Front Page Template - HackersShikkhok (v7.0.0)
 * Brand: HackersShikkhok (https://hackersshikkhok.com)
 *
 * Mobile-First · Light/Dark System Auto Parity · 4-Pillar Ecosystem
 * Powered dynamically by DesignSystemManager (Draft Preview / Published Live Config)
 * while maintaining full backwards-compatibility with hs_theme_master_settings.
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

get_header();

$ds_cfg = class_exists( '\HackersShikkhok\Theme\Core\DesignSystemManager' )
    ? \HackersShikkhok\Theme\Core\DesignSystemManager::get_active()
    : array();

$ds_sections = is_array( $ds_cfg['sections'] ?? null ) ? $ds_cfg['sections'] : array();
$ds_vis      = is_array( $ds_sections['visibility'] ?? null ) ? $ds_sections['visibility'] : array();
$ds_counts   = is_array( $ds_sections['counts'] ?? null ) ? $ds_sections['counts'] : array();
$ds_cards    = is_array( $ds_cfg['cards'] ?? null ) ? $ds_cfg['cards'] : array();
$ds_resp     = is_array( $ds_cfg['responsive'] ?? null ) ? $ds_cfg['responsive'] : array();

$card_opts = array(
    'show_thumb'   => (bool) ( $ds_cards['show_thumb'] ?? 1 ),
    'show_excerpt' => (bool) ( $ds_cards['show_excerpt'] ?? 1 ),
    'show_author'  => (bool) ( $ds_cards['show_author'] ?? 1 ),
    'show_metrics' => (bool) ( $ds_cards['show_metrics'] ?? 1 ),
);

// Section Visibility Switches (DS Config + Legacy Settings Respect)
$vis = static function ( string $key, string $legacy_setting = '' ) use ( $ds_vis ): bool {
    if ( array_key_exists( $key, $ds_vis ) ) {
        return (bool) $ds_vis[ $key ];
    }
    if ( '' !== $legacy_setting ) {
        return (bool) hs_get_setting( $legacy_setting, true );
    }
    return true;
};

$show_hero      = $vis( 'hero_trending', 'home_show_trending_slider' );
$show_notices   = $vis( 'notice_bar' );
$show_spotlight = $vis( 'featured_spotlight' );
$show_latest    = $vis( 'latest_split_hub', 'home_show_latest_feed' );
$show_popular   = (bool) hs_get_setting( 'home_show_popular_posts', true );
$show_qa        = (bool) hs_get_setting( 'home_show_qa_showcase', true );
$show_leader    = (bool) hs_get_setting( 'home_show_community_leaderboard', true );
$show_tools     = $vis( 'tools_showcase', 'home_show_featured_tools' );
$show_courses   = $vis( 'academy_showcase', 'home_show_academy_courses' );
$show_pillars   = $vis( 'pillars_directory', 'home_show_categories' );
$show_pulse     = $vis( 'tech_hardware_pulse' );
$show_tutorials = $vis( 'tutorials_grid', 'home_show_tutorials' );
$show_video     = $vis( 'video_hub', 'home_show_video_hub' );
$show_author    = $vis( 'author_cta', 'home_show_author_cta' );

// Counts
$spotlight_cnt = max( 1, min( 9, (int) ( $ds_counts['featured_spotlight'] ?? 3 ) ) );
$lat_cnt       = max( 2, min( 18, (int) ( $ds_counts['latest_feed'] ?? hs_get_setting( 'latest_posts_count', 6 ) ) ) );
$tools_cnt     = max( 4, min( 16, (int) ( $ds_counts['tools_showcase'] ?? hs_get_setting( 'featured_tools_count', 4 ) ) ) );
$courses_cnt   = max( 2, min( 12, (int) ( $ds_counts['academy_showcase'] ?? hs_get_setting( 'academy_courses_count', 4 ) ) ) );
$pulse_cnt     = max( 2, min( 12, (int) ( $ds_counts['tech_hardware_pulse'] ?? 4 ) ) );
$tutorials_cnt = max( 2, min( 12, (int) ( $ds_counts['tutorials_grid'] ?? hs_get_setting( 'tutorials_count', 4 ) ) ) );
$pop_cnt       = max( 1, min( 10, (int) ( $ds_counts['popular_sidebar'] ?? hs_get_setting( 'popular_posts_count', 5 ) ) ) );
$qa_cnt        = max( 1, min( 8, (int) ( $ds_counts['qa_sidebar'] ?? hs_get_setting( 'qa_showcase_count', 3 ) ) ) );
$contrib_cnt   = max( 1, min( 8, (int) ( $ds_counts['contributors'] ?? hs_get_setting( 'top_contributors_count', 3 ) ) ) );

$w_likes = (float) hs_get_setting( 'popular_weight_likes', 1.0 );
$w_comms = (float) hs_get_setting( 'popular_weight_comments', 1.5 );
$w_views = (float) hs_get_setting( 'popular_weight_views', 0.5 );

// Card Variants per Section
$v_spotlight = (string) ( $ds_cards['featured_spotlight_variant'] ?? 'featured' );
$v_latest    = (string) ( $ds_cards['latest_feed_variant'] ?? 'horizontal' );
$v_tools     = (string) ( $ds_cards['tools_variant'] ?? 'standard' );
$v_academy   = (string) ( $ds_cards['academy_variant'] ?? 'standard' );
$v_pulse     = (string) ( $ds_cards['pulse_variant'] ?? 'compact' );
$v_tutorials = (string) ( $ds_cards['tutorials_variant'] ?? 'standard' );

$sticky_sidebar = ! isset( $ds_resp['sticky_sidebar'] ) || (bool) $ds_resp['sticky_sidebar'];

// Section Order (Honor Design System Order cleanly!)
$default_order = array(
    'hero_trending',
    'notice_bar',
    'featured_spotlight',
    'latest_split_hub',
    'tools_showcase',
    'academy_showcase',
    'pillars_directory',
    'tech_hardware_pulse',
    'tutorials_grid',
    'video_hub',
    'author_cta',
);
$section_order = ! empty( $ds_sections['order'] ) && is_array( $ds_sections['order'] )
    ? $ds_sections['order']
    : $default_order;

// Ensure any new sections are present at the end if missing from stored array
foreach ( $default_order as $dsec ) {
    if ( ! in_array( $dsec, $section_order, true ) ) {
        $section_order[] = $dsec;
    }
}

// -------------------------------------------------------------------------
// 1. Featured Spotlight Posts (Curated IDs + Engagement Score Fallback)
// -------------------------------------------------------------------------
$spotlight_posts = array();
if ( $show_spotlight ) {
    $spot_raw = (string) ( $ds_sections['spotlight_ids'] ?? hs_get_setting( 'home_curated_post_ids', '' ) );
    $spot_ids = array_values( array_filter( array_map( 'intval', explode( ',', $spot_raw ) ), static fn( int $id ): bool => $id > 0 ) );
    $editorial_pts = array( 'post', 'tutorials', 'cyber', 'troubleshooting', 'projects', 'code' );
    if ( ! empty( $spot_ids ) ) {
        $spotlight_posts = get_posts( array(
            'post__in'       => $spot_ids,
            'orderby'        => 'post__in',
            'post_type'      => $editorial_pts,
            'post_status'    => 'publish',
            'posts_per_page' => $spotlight_cnt,
            'no_found_rows'  => true,
        ) );
    }
    if ( count( $spotlight_posts ) < $spotlight_cnt ) {
        $exclude = array_map( static fn( \WP_Post $p ): int => (int) $p->ID, $spotlight_posts );
        $extra   = get_posts( array(
            'post_type'           => $editorial_pts,
            'post_status'         => 'publish',
            'posts_per_page'      => $spotlight_cnt - count( $spotlight_posts ),
            'post__not_in'        => $exclude,
            'orderby'             => 'comment_count',
            'order'               => 'DESC',
            'ignore_sticky_posts' => true,
            'no_found_rows'       => true,
        ) );
        $spotlight_posts = array_merge( $spotlight_posts, $extra );
    }
}

// -------------------------------------------------------------------------
// 2. Popular Articles Pool (Sidebar Engagement Ranked)
// -------------------------------------------------------------------------
$popular_ids = hs_cache_remember(
    'front_popular_ids_' . $pop_cnt,
    static function () use ( $w_likes, $w_comms, $w_views, $pop_cnt ): array {
        $candidate_ids = get_posts( array(
            'post_type'              => array( 'post', 'tutorials', 'cyber', 'device_review', 'tech_news' ),
            'posts_per_page'         => 35,
            'post_status'            => 'publish',
            'fields'                 => 'ids',
            'no_found_rows'          => true,
            'update_post_term_cache' => false,
        ) );
        if ( empty( $candidate_ids ) ) {
            return array();
        }
        update_meta_cache( 'post', $candidate_ids );
        $scores = array();
        foreach ( $candidate_ids as $pid ) {
            $pid            = (int) $pid;
            $scores[ $pid ] = ( (int) get_post_meta( $pid, 'hs_likes_count', true ) * $w_likes )
                + ( (int) get_comments_number( $pid ) * $w_comms )
                + ( (int) get_post_meta( $pid, 'hs_views_count', true ) * $w_views );
        }
        arsort( $scores );
        return array_slice( array_keys( $scores ), 0, $pop_cnt );
    }
);
$popular_posts = ! empty( $popular_ids )
    ? get_posts( array(
        'post__in'       => $popular_ids,
        'orderby'        => 'post__in',
        'post_type'      => array( 'post', 'tutorials', 'cyber', 'device_review', 'tech_news' ),
        'posts_per_page' => $pop_cnt,
        'post_status'    => 'publish',
        'no_found_rows'  => true,
    ) )
    : array();

// -------------------------------------------------------------------------
// 3. Latest Editorial Feed (Independent URL Pagination `?latest_page=N` + Sort)
// -------------------------------------------------------------------------
$latest_paged = max( 1, (int) ( $_GET['latest_page'] ?? 1 ) );
$default_sort = sanitize_key( (string) ( $ds_sections['latest_sort'] ?? 'date' ) );
$active_sort  = isset( $_GET['latest_sort'] ) ? sanitize_key( (string) wp_unslash( $_GET['latest_sort'] ) ) : $default_sort;
if ( ! in_array( $active_sort, array( 'date', 'views', 'likes', 'comments' ), true ) ) {
    $active_sort = 'date';
}

$latest_args = array(
    'post_type'           => array( 'post', 'tutorials', 'cyber', 'troubleshooting', 'projects', 'code', 'device_review', 'tech_news' ),
    'post_status'         => 'publish',
    'posts_per_page'      => $lat_cnt,
    'paged'               => $latest_paged,
    'ignore_sticky_posts' => true,
);
if ( 'views' === $active_sort ) {
    $latest_args['meta_key'] = 'hs_views_count';
    $latest_args['orderby']  = 'meta_value_num';
    $latest_args['order']    = 'DESC';
} elseif ( 'likes' === $active_sort ) {
    $latest_args['meta_key'] = 'hs_likes_count';
    $latest_args['orderby']  = 'meta_value_num';
    $latest_args['order']    = 'DESC';
} elseif ( 'comments' === $active_sort ) {
    $latest_args['orderby'] = 'comment_count';
    $latest_args['order']   = 'DESC';
} else {
    $latest_args['orderby'] = 'date';
    $latest_args['order']   = 'DESC';
}
$latest_query = new \WP_Query( $latest_args );

// -------------------------------------------------------------------------
// 4. Community Q&A Highlights
// -------------------------------------------------------------------------
$qa_questions = array();
if ( $show_qa ) {
    $qa_query     = new \WP_Query( array(
        'post_type'      => 'hs_question',
        'posts_per_page' => $qa_cnt,
        'post_status'    => 'publish',
        'orderby'        => 'date',
        'order'          => 'DESC',
        'no_found_rows'  => true,
    ) );
    $qa_questions = $qa_query->posts;
}

// -------------------------------------------------------------------------
// 5. Verified Tools Pool (Round-Robin Balanced Across Categories)
// -------------------------------------------------------------------------
$tool_cat_defs       = class_exists( '\HackersShikkhok\Theme\Modules\Platform\CategoryArchitecture' )
    ? \HackersShikkhok\Theme\Modules\Platform\CategoryArchitecture::get_tool_category_definitions()
    : array();
$verified_tools      = class_exists( '\HackersShikkhok\Theme\Modules\Tools\UniversalToolRegistry' )
    ? \HackersShikkhok\Theme\Modules\Tools\UniversalToolRegistry::get_verified_tools()
    : array();
$verified_tool_count = count( $verified_tools );

$tools_buckets = array();
foreach ( array_keys( $tool_cat_defs ) as $cat_slug ) {
    $tools_buckets[ $cat_slug ] = array();
}
foreach ( $verified_tools as $vt ) {
    $vt_id = (string) ( $vt['id'] ?? '' );
    if ( '' === $vt_id ) {
        continue;
    }
    $pillar = (string) ( $vt['pillar'] ?? '' );
    if ( '' === $pillar && class_exists( '\HackersShikkhok\Theme\Modules\Tools\VerifiedToolsCatalog' ) ) {
        $pillar = \HackersShikkhok\Theme\Modules\Tools\VerifiedToolsCatalog::resolve_pillar_slug( $vt_id, (string) ( $vt['category'] ?? '' ) );
    }
    if ( '' === $pillar ) {
        $pillar = 'generators-utils';
    }
    $vt['_resolved_pillar'] = $pillar;
    if ( ! isset( $tools_buckets[ $pillar ] ) ) {
        $tools_buckets[ $pillar ] = array();
    }
    if ( count( $tools_buckets[ $pillar ] ) < $tools_cnt ) {
        $tools_buckets[ $pillar ][] = $vt;
    }
}
$tools_pool = array();
for ( $slot = 0; $slot < $tools_cnt; $slot++ ) {
    foreach ( $tools_buckets as $bucket_list ) {
        if ( isset( $bucket_list[ $slot ] ) ) {
            $tools_pool[] = $bucket_list[ $slot ];
        }
    }
}

// -------------------------------------------------------------------------
// 6. Academy Courses Pool (Live CPT + VerifiedCoursesSeed Fallback)
// -------------------------------------------------------------------------
$faculty_defs    = class_exists( '\HackersShikkhok\Theme\Modules\Platform\CategoryArchitecture' )
    ? \HackersShikkhok\Theme\Modules\Platform\CategoryArchitecture::get_faculty_definitions()
    : array();
$academy_courses = array();
if ( $show_courses ) {
    $cpt_courses = get_posts( array(
        'post_type'      => 'hs_course',
        'post_status'    => 'publish',
        'posts_per_page' => 24,
        'orderby'        => 'date',
        'order'          => 'DESC',
        'no_found_rows'  => true,
    ) );
    foreach ( $cpt_courses as $idx => $cp ) {
        $c_slug            = (string) ( get_post_meta( $cp->ID, '_hs_course_slug_id', true ) ?: $cp->post_name );
        $c_fac             = sanitize_key( (string) ( get_post_meta( $cp->ID, '_hs_category_id', true ) ?: 'cyber-defense' ) );
        $academy_courses[] = array(
            'slug'        => $c_slug,
            'url'         => (string) get_permalink( $cp->ID ),
            'title'       => (string) ( get_post_meta( $cp->ID, '_hs_title_en', true ) ?: $cp->post_title ),
            'description' => wp_trim_words( wp_strip_all_tags( $cp->post_excerpt ?: $cp->post_content ), 14, '...' ),
            'level'       => 'Level ' . ( (int) get_post_meta( $cp->ID, '_hs_level', true ) ?: 1 ),
            'lessons_cnt' => (int) get_post_meta( $cp->ID, '_hs_curriculum_total_lessons', true ) ?: 4,
            'faculty'     => $c_fac,
            'thumb'       => (string) ( get_the_post_thumbnail_url( $cp->ID, 'medium' ) ?: '' ),
            'is_free'     => true,
            'is_new'      => ( $idx < 6 ),
            'is_popular'  => ( 0 === $idx % 2 ),
        );
    }
    if ( empty( $academy_courses ) && class_exists( '\HackersShikkhok\Theme\Modules\LMS\VerifiedCoursesSeed' ) ) {
        foreach ( array_slice( \HackersShikkhok\Theme\Modules\LMS\VerifiedCoursesSeed::get_courses(), 0, 24 ) as $idx => $sc ) {
            $les_tot = 0;
            foreach ( (array) ( $sc['modules'] ?? array() ) as $mod ) {
                $les_tot += count( (array) ( $mod['lessons'] ?? array() ) );
            }
            $raw_desc = (string) ( $sc['descriptionEn'] ?? ( $sc['descriptionBn'] ?? 'Interactive curriculum with practical exercises.' ) );
            $academy_courses[] = array(
                'slug'        => (string) $sc['courseId'],
                'url'         => home_url( '/courses/' . rawurlencode( (string) $sc['courseId'] ) . '/' ),
                'title'       => (string) $sc['titleEn'],
                'description' => wp_trim_words( $raw_desc, 14, '...' ),
                'level'       => 'Level ' . (int) ( $sc['level'] ?? 1 ),
                'lessons_cnt' => max( 1, $les_tot ),
                'faculty'     => sanitize_key( (string) ( $sc['categoryId'] ?? 'cyber-defense' ) ),
                'thumb'       => '',
                'is_free'     => true,
                'is_new'      => ( $idx < 6 ),
                'is_popular'  => ( 0 === $idx % 2 ),
            );
        }
    }
}

// -------------------------------------------------------------------------
// 7. Tech & Hardware Pulse + Tutorials Queries
// -------------------------------------------------------------------------
$pulse_posts = array();
if ( $show_pulse ) {
    $pulse_posts = get_posts( array(
        'post_type'      => array( 'tech_news', 'device_review', 'device_price' ),
        'post_status'    => 'publish',
        'posts_per_page' => max( 8, $pulse_cnt * 2 ),
        'orderby'        => 'date',
        'order'          => 'DESC',
        'no_found_rows'  => true,
    ) );
}

$tutorials_query = null;
if ( $show_tutorials ) {
    $tutorials_query = new \WP_Query( array(
        'post_type'      => array( 'tutorials', 'post' ),
        'posts_per_page' => $tutorials_cnt,
        'post_status'    => 'publish',
        'no_found_rows'  => true,
    ) );
}

$home_posts_rest = rest_url( 'hackersshikkhok/v1/home-posts' );
?>

<main id="primary" class="site-main hs-front-page">

<?php
$hs_sections = array();

// SECTION: HERO TRENDING SLIDER
$hs_sections['hero_trending'] = static function () use ( $show_hero ): void {
    if ( $show_hero ) {
        get_template_part( 'template-parts/hero-trending-slider' );
    }
};

// SECTION: OFFICIAL NOTICE & ALERT STRIP
$hs_sections['notice_bar'] = static function () use ( $show_notices ): void {
    if ( $show_notices ) {
        get_template_part( 'template-parts/notice-strip', null, array( 'placement' => 'home_section' ) );
    }
};

// SECTION: FEATURED CURATED SPOTLIGHT
$hs_sections['featured_spotlight'] = static function () use ( $show_spotlight, $spotlight_posts, $v_spotlight, $card_opts ): void {
    if ( ! $show_spotlight || empty( $spotlight_posts ) ) {
        return;
    }
    ?>
    <section class="hs-hub-section hs-sec-featured_spotlight" aria-label="Featured Curated Spotlight">
        <?php hs_render_section_header( 'Featured Spotlight', 'Hand-picked guides, security advisories, and top architecture breakdowns.', home_url( '/categories/' ), 'All Editorial →', 'editorial' ); ?>
        <div class="hs-ds-grid--3">
            <?php foreach ( $spotlight_posts as $idx => $sp ) :
                $opts = $card_opts;
                $opts['show_cta']     = true;
                $opts['priority_img'] = ( 0 === $idx );
                hs_render_card( $sp, $v_spotlight, $opts );
            endforeach; ?>
        </div>
    </section>
    <?php
};

// SECTION: LATEST EDITORIAL FEED + STICKY SIDEBAR
$hs_sections['latest_split_hub'] = static function () use ( $show_latest, $show_popular, $show_qa, $show_leader, $latest_query, $lat_cnt, $latest_paged, $active_sort, $popular_posts, $qa_questions, $contrib_cnt, $home_posts_rest, $v_latest, $card_opts, $sticky_sidebar ): void {
    if ( ! $show_latest && ! $show_popular && ! $show_qa && ! $show_leader ) {
        return;
    }
    $filter_cats = get_categories( array(
        'orderby'    => 'count',
        'order'      => 'DESC',
        'number'     => 6,
        'hide_empty' => true,
    ) );
    $has_more_init = ( (int) $latest_query->max_num_pages > $latest_paged );
    $sidebar_style = $sticky_sidebar ? '' : 'position:static;';
    ?>
    <section id="hs-content-feed-sec" class="hs-hub-section hs-sec-latest_split_hub">
        <div class="hs-editorial-70-30">

            <!-- LEFT: Latest Editorial Feed -->
            <div>
                <?php if ( $show_latest ) : ?>
                    <div class="hs-sec-head-row">
                        <div>
                            <h2 class="hs-sec-title">Latest Articles &amp; Guides</h2>
                            <p class="hs-sec-sub">Cybersecurity writeups, coding tutorials, and practical guides.</p>
                        </div>
                        <a href="<?php echo esc_url( home_url( '/new-post/' ) ); ?>" class="hs-btn-outline-secondary" style="padding:7px 12px; font-size:12px;">
                            + Write
                        </a>
                    </div>

                    <div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:8px;margin-bottom:12px;">
                        <?php if ( ! empty( $filter_cats ) ) : ?>
                        <div class="hs-tab-pills-bar" id="hs-latest-filter-tabs" role="tablist" style="margin-bottom:0;">
                            <button type="button" class="hs-filter-pill is-active" data-post-cat="all" data-cat-url="<?php echo esc_url( home_url( '/categories/' ) ); ?>">All</button>
                            <?php foreach ( $filter_cats as $fc ) :
                                $fc_link = get_category_link( (int) $fc->term_id );
                                if ( is_wp_error( $fc_link ) ) {
                                    $fc_link = home_url( '/category/' . rawurlencode( $fc->slug ) . '/' );
                                }
                            ?>
                                <button type="button" class="hs-filter-pill" data-post-cat="<?php echo esc_attr( $fc->slug ); ?>" data-cat-url="<?php echo esc_url( (string) $fc_link ); ?>">
                                    <?php echo esc_html( $fc->name ); ?>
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
                                        data-post-sort="<?php echo esc_attr( $s_key ); ?>">
                                    <?php echo esc_html( $s_lbl ); ?>
                                </button>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <div class="hs-ds-grid"
                         id="hs-latest-feed-grid"
                         data-endpoint="<?php echo esc_url( $home_posts_rest ); ?>"
                         data-per-page="<?php echo (int) $lat_cnt; ?>"
                         data-variant="<?php echo esc_attr( $v_latest ); ?>"
                         data-sort="<?php echo esc_attr( $active_sort ); ?>">
                        <?php
                        if ( $latest_query->have_posts() ) :
                            while ( $latest_query->have_posts() ) :
                                $latest_query->the_post();
                                hs_render_card( get_post(), $v_latest, $card_opts );
                            endwhile;
                            wp_reset_postdata();
                        else :
                            $starter_guides = array(
                                array(
                                    'badge'   => 'Cybersecurity',
                                    'title'   => 'OWASP Top 10 & Defensive Hardening Roadmap',
                                    'excerpt' => 'Step-by-step defensive security curriculum with practical input validation & header hardening checks.',
                                    'url'     => home_url( '/courses/faculty/cyber-defense/' ),
                                    'cta_label' => 'Open Guide →',
                                    'pillar'  => 'academy',
                                ),
                                array(
                                    'badge'   => 'Browser Tools',
                                    'title'   => 'In-Browser Text File Maker & Markdown Workflow',
                                    'excerpt' => 'Create, edit, and export clean documentation files locally with zero server uploads.',
                                    'url'     => home_url( '/tools/text-to-file/' ),
                                    'cta_label' => 'Open Tool →',
                                    'pillar'  => 'tools',
                                ),
                                array(
                                    'badge'   => 'Web & JSON',
                                    'title'   => 'Validating & Formatting JSON Payloads Securely',
                                    'excerpt' => 'Inspect nested schemas, catch syntax errors early, and minify API responses directly in browser.',
                                    'url'     => home_url( '/tools/json-formatter/' ),
                                    'cta_label' => 'Open Tool →',
                                    'pillar'  => 'tools',
                                ),
                                array(
                                    'badge'   => 'Community Q&A',
                                    'title'   => 'Ask Coding, Linux & Security Questions',
                                    'excerpt' => 'Share debugging logs, architecture questions, or explore peer solutions across all tracks.',
                                    'url'     => home_url( '/forum/' ),
                                    'cta_label' => 'Open Forum →',
                                    'pillar'  => 'community',
                                ),
                            );
                            foreach ( $starter_guides as $sg ) :
                                hs_render_card( $sg, $v_latest, array( 'show_cta' => true ) );
                            endforeach;
                        endif;
                        ?>
                    </div>

                    <?php hs_render_pagination_bar( $latest_paged, (int) $latest_query->max_num_pages, home_url( '/' ), 'latest_page' ); ?>

                    <div style="margin-top:16px; display:flex; justify-content:center; align-items:center; gap:10px; flex-wrap:wrap;">
                        <button type="button"
                                id="hs-load-more-posts-btn"
                                class="hs-btn-solid-primary"
                                data-page="<?php echo (int) $latest_paged; ?>"
                                style="<?php echo $has_more_init ? '' : 'display:none;'; ?>">
                            Load More Articles &darr;
                        </button>
                        <a id="hs-posts-cat-deep-link"
                           href="<?php echo esc_url( home_url( '/categories/' ) ); ?>"
                           class="hs-btn-outline-secondary"
                           style="font-size:13px;">
                            Browse All Articles &rarr;
                        </a>
                    </div>
                <?php endif; ?>
            </div>

            <!-- RIGHT SIDEBAR: Popular Articles, Community Q&A, Top Contributors -->
            <aside class="hs-sticky-sidebar" style="<?php echo esc_attr( $sidebar_style ); ?>" aria-label="Community & Trending Sidebar">
                <?php if ( $show_popular && ! empty( $popular_posts ) ) : ?>
                <div class="hs-side-widget">
                    <h3 class="hs-side-title">
                        <span>🔥 Popular Articles</span>
                    </h3>
                    <div>
                        <?php foreach ( $popular_posts as $p_idx => $pp ) :
                            $pp_id = (int) $pp->ID;
                            $pp_vw = (int) get_post_meta( $pp_id, 'hs_views_count', true );
                            $pp_lk = (int) get_post_meta( $pp_id, 'hs_likes_count', true );
                        ?>
                        <a href="<?php echo esc_url( (string) get_permalink( $pp_id ) ); ?>" class="hs-ranked-row">
                            <span class="hs-rank-num"><?php echo (int) ( $p_idx + 1 ); ?></span>
                            <div style="min-width:0;">
                                <div style="font-size:13px; font-weight:700; color:var(--hs-text-main); line-height:1.35; margin-bottom:2px;"><?php echo esc_html( get_the_title( $pp_id ) ); ?></div>
                                <div style="font-size:11px; color:var(--hs-text-muted); font-family:var(--font-mono);">👁️ <?php echo esc_html( number_format( $pp_vw ) ); ?> · ❤️ <?php echo esc_html( number_format( $pp_lk ) ); ?></div>
                            </div>
                        </a>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>

                <?php if ( $show_qa ) : ?>
                <div class="hs-side-widget">
                    <h3 class="hs-side-title">
                        <span>💬 Community Q&amp;A</span>
                        <a href="<?php echo esc_url( home_url( '/forum/' ) ); ?>" style="font-size:11.5px; color:var(--hs-platform-community); text-decoration:none; font-weight:700;">View All &rarr;</a>
                    </h3>
                    <?php if ( ! empty( $qa_questions ) ) : ?>
                        <div style="display:flex; flex-direction:column; gap:8px;">
                            <?php foreach ( $qa_questions as $q ) :
                                $q_id     = (int) $q->ID;
                                $q_votes  = (int) get_post_meta( $q_id, '_hs_question_votes', true ) ?: 1;
                                $q_ans    = (int) get_comments_number( $q_id );
                                $q_solved = (bool) get_post_meta( $q_id, '_hs_question_solved', true );
                            ?>
                            <a href="<?php echo esc_url( (string) get_permalink( $q_id ) ); ?>" style="display:block; padding:9px 10px; border-radius:10px; background:var(--hs-bg-elevated); border:1px solid var(--hs-border-line); text-decoration:none;">
                                <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:3px; font-size:10.5px; font-family:var(--font-mono);">
                                    <span style="color:<?php echo $q_solved ? 'var(--hs-accent-emerald)' : 'var(--hs-platform-community)'; ?>; font-weight:700;">
                                        <?php echo $q_solved ? 'Solved' : 'Open'; ?>
                                    </span>
                                    <span style="color:var(--hs-text-muted);">▲ <?php echo (int) $q_votes; ?> · 💬 <?php echo (int) $q_ans; ?></span>
                                </div>
                                <div style="font-size:12.5px; font-weight:700; color:var(--hs-text-main); line-height:1.35;"><?php echo esc_html( get_the_title( $q_id ) ); ?></div>
                            </a>
                            <?php endforeach; ?>
                        </div>
                    <?php else : ?>
                        <p style="font-size:12.5px; color:var(--hs-text-muted); margin:0 0 10px;">Ask technical questions on coding, Linux, or defensive security.</p>
                    <?php endif; ?>
                    <div style="margin-top:10px;">
                        <a href="<?php echo esc_url( home_url( '/forum/?action=ask' ) ); ?>" class="hs-btn-pillar hs-btn-pillar--community" style="width:100%;">
                            Ask a Question
                        </a>
                    </div>
                </div>
                <?php endif; ?>

                <?php if ( $show_leader ) :
                    $top_users = get_users( array(
                        'number'  => $contrib_cnt,
                        'orderby' => 'post_count',
                        'order'   => 'DESC',
                    ) );
                    if ( ! empty( $top_users ) ) :
                ?>
                <div class="hs-side-widget">
                    <h3 class="hs-side-title">
                        <span>🏆 Top Contributors</span>
                        <a href="<?php echo esc_url( home_url( '/members/' ) ); ?>" style="font-size:11.5px; color:var(--hs-accent-primary); text-decoration:none; font-weight:700;">Members &rarr;</a>
                    </h3>
                    <div style="display:flex; flex-direction:column; gap:10px;">
                        <?php foreach ( $top_users as $u ) :
                            $u_id    = (int) $u->ID;
                            $u_name  = $u->display_name ?: $u->user_login;
                            $u_posts = (int) count_user_posts( $u_id, array( 'post', 'tutorials', 'tools', 'hs_question' ) );
                            $u_xp    = (int) get_user_meta( $u_id, '_hs_learning_xp', true );
                        ?>
                        <a href="<?php echo esc_url( get_author_posts_url( $u_id ) ); ?>" style="display:flex; align-items:center; gap:10px; text-decoration:none;">
                            <img src="<?php echo esc_url( get_avatar_url( $u_id, array( 'size' => 44 ) ) ); ?>" alt="<?php echo esc_attr( $u_name ); ?>" style="width:36px; height:36px; border-radius:50%; border:2px solid var(--hs-accent-primary); object-fit:cover;" loading="lazy" />
                            <div style="min-width:0;">
                                <div style="font-size:13px; font-weight:700; color:var(--hs-text-main); white-space:nowrap; overflow:hidden; text-overflow:ellipsis;"><?php echo esc_html( $u_name ); ?></div>
                                <div style="font-size:11px; color:var(--hs-text-muted); font-family:var(--font-mono);"><?php echo esc_html( number_format( $u_xp ) ); ?> XP · <?php echo (int) $u_posts; ?> Posts</div>
                            </div>
                        </a>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; endif; ?>
            </aside>

        </div>
    </section>
    <?php
};

// SECTION: VERIFIED BROWSER TOOLS SHOWCASE
$hs_sections['tools_showcase'] = static function () use ( $show_tools, $tools_pool, $tool_cat_defs, $tools_cnt, $verified_tool_count, $v_tools ): void {
    if ( ! $show_tools || empty( $tools_pool ) ) {
        return;
    }
    ?>
    <section id="hs-tools-showcase-sec" class="hs-hub-section hs-sec-tools_showcase">
        <div class="hs-sec-head-row">
            <div>
                <h2 class="hs-sec-title">Verified Browser Tools</h2>
                <p class="hs-sec-sub"><?php echo (int) $verified_tool_count; ?>+ private client-side utilities executed locally in your browser.</p>
            </div>
            <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                <a href="<?php echo esc_url( home_url( '/tools/trending/' ) ); ?>" class="hs-btn-ghost" style="min-height:32px;padding:4px 10px;font-size:12px;">Trending</a>
                <a href="<?php echo esc_url( home_url( '/tools/popular/' ) ); ?>" class="hs-btn-ghost" style="min-height:32px;padding:4px 10px;font-size:12px;">Popular</a>
                <a href="<?php echo esc_url( home_url( '/tools/' ) ); ?>" class="hs-sec-view-link" style="color:var(--hs-platform-tools);">
                    Browse All &rarr;
                </a>
            </div>
        </div>

        <div class="hs-tab-pills-bar" id="hs-home-tool-tabs" role="tablist" aria-label="Filter Verified Tools">
            <button type="button" class="hs-filter-pill is-active" data-tool-cat="all" data-cat-href="<?php echo esc_url( home_url( '/tools/' ) ); ?>">Featured</button>
            <?php foreach ( $tool_cat_defs as $t_slug => $t_cfg ) : ?>
                <button type="button"
                        class="hs-filter-pill"
                        data-tool-cat="<?php echo esc_attr( (string) $t_slug ); ?>"
                        data-cat-href="<?php echo esc_url( home_url( '/tools/category/' . rawurlencode( (string) $t_slug ) . '/' ) ); ?>">
                    <?php echo esc_html( (string) ( $t_cfg['icon'] ?? '⚡' ) . ' ' . ( $t_cfg['name'] ?? $t_slug ) ); ?>
                </button>
            <?php endforeach; ?>
        </div>

        <div class="hs-ds-grid--tools" id="hs-home-tools-grid" data-limit="<?php echo (int) $tools_cnt; ?>" data-total-tools="<?php echo (int) $verified_tool_count; ?>">
            <?php
            $shown_init = 0;
            foreach ( $tools_pool as $tool ) :
                $tid       = (string) ( $tool['id'] ?? '' );
                $pillar    = (string) ( $tool['_resolved_pillar'] ?? 'generators-utils' );
                $cat_info  = $tool_cat_defs[ $pillar ] ?? array( 'icon' => '⚡', 'name' => (string) ( $tool['category'] ?? 'Utility' ) );
                $raw_icon  = (string) ( $tool['icon'] ?? '' );
                $icon      = ( '' !== $raw_icon && ! preg_match( '/^[a-zA-Z0-9_-]+$/', $raw_icon ) )
                    ? $raw_icon
                    : (string) ( $cat_info['icon'] ?? '⚡' );
                $is_hidden = ( $shown_init >= $tools_cnt );
                $shown_init++;
            ?>
                <article class="hs-card hs-card--<?php echo esc_attr( $v_tools ); ?> hs-home-tool-card"
                         data-pillar="tools"
                         data-tool-pillar="<?php echo esc_attr( $pillar ); ?>"
                         style="<?php echo $is_hidden ? 'display:none;' : ''; ?>">
                    <div>
                        <div style="display:flex; justify-content:space-between; align-items:center; gap:8px; margin-bottom:10px;">
                            <span class="hs-icon-badge-box" aria-hidden="true"><?php echo esc_html( $icon ); ?></span>
                            <span class="hs-card__badge"><?php echo esc_html( (string) $cat_info['name'] ); ?></span>
                        </div>
                        <h3 class="hs-card__title">
                            <a href="<?php echo esc_url( home_url( '/tools/' . rawurlencode( $tid ) . '/' ) ); ?>">
                                <?php echo esc_html( (string) ( $tool['name'] ?? $tid ) ); ?>
                            </a>
                        </h3>
                        <?php if ( 'compact' !== $v_tools && 'minimal' !== $v_tools ) : ?>
                        <p class="hs-card__excerpt">
                            <?php echo esc_html( wp_trim_words( (string) ( $tool['short_desc'] ?? '' ), 12, '...' ) ); ?>
                        </p>
                        <?php endif; ?>
                    </div>
                    <a href="<?php echo esc_url( home_url( '/tools/' . rawurlencode( $tid ) . '/' ) ); ?>" class="hs-card__cta" style="color:var(--hs-platform-tools);">
                        Open Tool &rarr;
                    </a>
                </article>
            <?php endforeach; ?>
        </div>

        <div style="margin-top:14px; display:flex; justify-content:center;">
            <a id="hs-tools-cat-deep-link"
               href="<?php echo esc_url( home_url( '/tools/' ) ); ?>"
               data-base-url="<?php echo esc_url( home_url( '/tools/' ) ); ?>"
               class="hs-btn-outline-secondary"
               style="font-size:13px;">
                Browse All Tools (<?php echo (int) $verified_tool_count; ?>+) &rarr;
            </a>
        </div>
    </section>
    <?php
};

// SECTION: CYBER ACADEMY SHOWCASE
$hs_sections['academy_showcase'] = static function () use ( $show_courses, $academy_courses, $faculty_defs, $courses_cnt, $v_academy ): void {
    if ( ! $show_courses || empty( $academy_courses ) ) {
        return;
    }
    $total_courses = count( $academy_courses );
    ?>
    <section id="hs-courses-showcase-sec" class="hs-hub-section hs-sec-academy_showcase">
        <div class="hs-sec-head-row">
            <div>
                <h2 class="hs-sec-title">Free Academy Courses</h2>
                <p class="hs-sec-sub">Structured interactive lessons, security labs, and verified certificates.</p>
            </div>
            <a href="<?php echo esc_url( home_url( '/courses/' ) ); ?>" class="hs-sec-view-link" style="color:var(--hs-platform-academy);">
                Browse All &rarr;
            </a>
        </div>

        <div class="hs-tab-pills-bar" id="hs-home-course-tabs" role="tablist" aria-label="Filter Courses">
            <button type="button" class="hs-filter-pill is-active" data-course-tab="all" data-course-href="<?php echo esc_url( home_url( '/courses/' ) ); ?>">All</button>
            <button type="button" class="hs-filter-pill" data-course-tab="popular" data-course-href="<?php echo esc_url( home_url( '/courses/' ) ); ?>">🔥 Popular</button>
            <button type="button" class="hs-filter-pill" data-course-tab="newest" data-course-href="<?php echo esc_url( home_url( '/courses/?sort=newest' ) ); ?>">✨ New</button>
            <button type="button" class="hs-filter-pill" data-course-tab="free" data-course-href="<?php echo esc_url( home_url( '/courses/?tier=free' ) ); ?>">🆓 Free</button>
            <?php foreach ( $faculty_defs as $f_slug => $f_cfg ) : ?>
                <button type="button"
                        class="hs-filter-pill"
                        data-course-tab="faculty:<?php echo esc_attr( (string) $f_slug ); ?>"
                        data-course-href="<?php echo esc_url( home_url( '/courses/faculty/' . rawurlencode( (string) $f_slug ) . '/' ) ); ?>">
                    <?php echo esc_html( (string) ( $f_cfg['icon'] ?? '🛡️' ) . ' ' . ( $f_cfg['name'] ?? $f_slug ) ); ?>
                </button>
            <?php endforeach; ?>
        </div>

        <div class="hs-ds-grid--academy" id="hs-home-courses-grid" data-limit="<?php echo (int) $courses_cnt; ?>">
            <?php
            $c_init = 0;
            foreach ( $academy_courses as $c ) :
                $c_slug    = (string) ( $c['slug'] ?? 'course' );
                $c_url     = (string) ( $c['url'] ?? home_url( '/courses/' . rawurlencode( $c_slug ) . '/' ) );
                $c_fac     = (string) ( $c['faculty'] ?? 'cyber-defense' );
                $fac_cfg   = $faculty_defs[ $c_fac ] ?? array();
                $fac_icon  = (string) ( $fac_cfg['icon'] ?? '🎓' );
                $is_hidden = ( $c_init >= $courses_cnt );
                $c_init++;
            ?>
                <article class="hs-card hs-card--<?php echo esc_attr( $v_academy ); ?> hs-home-course-card"
                         data-pillar="academy"
                         data-faculty="<?php echo esc_attr( $c_fac ); ?>"
                         data-popular="<?php echo ! empty( $c['is_popular'] ) ? '1' : '0'; ?>"
                         data-new="<?php echo ! empty( $c['is_new'] ) ? '1' : '0'; ?>"
                         data-free="1"
                         style="<?php echo $is_hidden ? 'display:none;' : ''; ?>">
                    <div>
                        <div style="display:flex; justify-content:space-between; align-items:center; gap:8px; margin-bottom:10px;">
                            <span class="hs-icon-badge-box" aria-hidden="true"><?php echo esc_html( $fac_icon ); ?></span>
                            <span class="hs-card__badge"><?php echo esc_html( (string) $c['level'] ); ?> · <?php echo (int) $c['lessons_cnt']; ?> Lessons</span>
                        </div>
                        <h3 class="hs-card__title">
                            <a href="<?php echo esc_url( $c_url ); ?>">
                                <?php echo esc_html( (string) $c['title'] ); ?>
                            </a>
                        </h3>
                        <?php if ( 'compact' !== $v_academy && 'minimal' !== $v_academy ) : ?>
                        <p class="hs-card__excerpt">
                            <?php echo esc_html( (string) $c['description'] ); ?>
                        </p>
                        <?php endif; ?>
                    </div>
                    <div class="hs-card__foot">
                        <span style="font-size:11px; color:var(--hs-accent-emerald); font-weight:700;">Free</span>
                        <a href="<?php echo esc_url( $c_url ); ?>" class="hs-card__cta" style="color:var(--hs-platform-academy);">
                            Start Course &rarr;
                        </a>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>

        <div style="margin-top:14px; display:flex; justify-content:center;">
            <a id="hs-courses-cat-deep-link" href="<?php echo esc_url( home_url( '/courses/' ) ); ?>" class="hs-btn-outline-secondary" style="font-size:13px;">
                Browse All Courses (<?php echo (int) $total_courses; ?>+) &rarr;
            </a>
        </div>
    </section>
    <?php
};

// SECTION: KNOWLEDGE FACULTIES & TOPICS DIRECTORY
$hs_sections['pillars_directory'] = static function () use ( $show_pillars, $faculty_defs ): void {
    if ( ! $show_pillars ) {
        return;
    }
    $cat_list = class_exists( '\HackersShikkhok\Theme\Modules\Platform\CategoryArchitecture' )
        ? \HackersShikkhok\Theme\Modules\Platform\CategoryArchitecture::get_pillar_categories( false )
        : array();
    if ( empty( $cat_list ) && empty( $faculty_defs ) ) {
        return;
    }
    ?>
    <section class="hs-hub-section hs-sec-pillars_directory">
        <?php hs_render_section_header( 'Knowledge Faculties & Topics', 'Explore structured engineering tracks and curated editorial archives.', home_url( '/categories/' ), 'All Topics →', 'editorial' ); ?>

        <div class="hs-topic-pill-grid">
            <?php foreach ( $faculty_defs as $f_slug => $f_cfg ) : ?>
                <a href="<?php echo esc_url( home_url( '/courses/faculty/' . rawurlencode( (string) $f_slug ) . '/' ) ); ?>" class="hs-topic-pill-card">
                    <span class="hs-icon-badge-box" aria-hidden="true"><?php echo esc_html( (string) ( $f_cfg['icon'] ?? '🎓' ) ); ?></span>
                    <div style="min-width:0;">
                        <div style="font-size:13px; font-weight:700; color:var(--hs-text-main); white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">
                            <?php echo esc_html( (string) ( $f_cfg['name'] ?? $f_slug ) ); ?>
                        </div>
                        <div style="font-size:11px; color:var(--hs-platform-academy); font-family:var(--font-mono);">Academy Track →</div>
                    </div>
                </a>
            <?php endforeach; ?>
            <?php foreach ( array_slice( $cat_list, 0, 8 ) as $c ) : ?>
                <a href="<?php echo esc_url( (string) $c['url'] ); ?>" class="hs-topic-pill-card">
                    <span class="hs-icon-badge-box" aria-hidden="true"><?php echo esc_html( (string) $c['icon'] ); ?></span>
                    <div style="min-width:0;">
                        <div style="font-size:13px; font-weight:700; color:var(--hs-text-main); white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">
                            <?php echo esc_html( (string) $c['name'] ); ?>
                        </div>
                        <div style="font-size:11px; color:var(--hs-text-muted); font-family:var(--font-mono);">
                            <?php echo (int) $c['count'] > 0 ? (int) $c['count'] . ' Articles' : 'Explore Topic'; ?>
                        </div>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>
    </section>
    <?php
};

// SECTION: TECH NEWS, DEVICE REVIEWS & BD PRICES PULSE
$hs_sections['tech_hardware_pulse'] = static function () use ( $show_pulse, $pulse_posts, $pulse_cnt, $v_pulse, $card_opts ): void {
    if ( ! $show_pulse || empty( $pulse_posts ) ) {
        return;
    }
    ?>
    <section class="hs-hub-section hs-sec-tech_hardware_pulse" aria-label="Tech News, Reviews and BD Prices">
        <div class="hs-sec-head-row">
            <div>
                <h2 class="hs-sec-title">Tech News, Device Reviews &amp; BD Prices</h2>
                <p class="hs-sec-sub">Latest security dispatches, lab hardware benchmarks, and Bangladesh gadget pricing.</p>
            </div>
            <div style="display:flex;gap:8px;flex-wrap:wrap;">
                <a href="<?php echo esc_url( home_url( '/tech-news/' ) ); ?>" class="hs-btn-ghost" style="min-height:32px;padding:4px 10px;font-size:12px;">News</a>
                <a href="<?php echo esc_url( home_url( '/device-reviews/' ) ); ?>" class="hs-btn-ghost" style="min-height:32px;padding:4px 10px;font-size:12px;">Reviews</a>
                <a href="<?php echo esc_url( home_url( '/device-prices/' ) ); ?>" class="hs-btn-ghost" style="min-height:32px;padding:4px 10px;font-size:12px;">BD Prices</a>
            </div>
        </div>

        <div class="hs-tab-pills-bar" id="hs-pulse-filter-tabs" role="tablist">
            <button type="button" class="hs-filter-pill is-active" data-pulse-pt="all">All Updates</button>
            <button type="button" class="hs-filter-pill" data-pulse-pt="tech_news">📰 Tech News</button>
            <button type="button" class="hs-filter-pill" data-pulse-pt="device_review">🔬 Reviews</button>
            <button type="button" class="hs-filter-pill" data-pulse-pt="device_price">📱 BD Prices</button>
        </div>

        <div class="hs-ds-grid" id="hs-pulse-grid" data-limit="<?php echo (int) $pulse_cnt; ?>">
            <?php
            $p_shown = 0;
            foreach ( $pulse_posts as $pp ) :
                $opts = $card_opts;
                $opts['show_cta']   = true;
                $opts['class']      = 'hs-pulse-card';
                $opts['data_attrs'] = array( 'pulse_type' => $pp->post_type );
                if ( $p_shown >= $pulse_cnt ) {
                    echo '<div class="hs-pulse-wrap" data-pulse-type="' . esc_attr( $pp->post_type ) . '" style="display:none;">';
                } else {
                    echo '<div class="hs-pulse-wrap" data-pulse-type="' . esc_attr( $pp->post_type ) . '">';
                }
                hs_render_card( $pp, $v_pulse, $opts );
                echo '</div>';
                $p_shown++;
            endforeach;
            ?>
        </div>
    </section>
    <?php
};

// SECTION: STEP-BY-STEP TUTORIALS
$hs_sections['tutorials_grid'] = static function () use ( $show_tutorials, $tutorials_query, $v_tutorials, $card_opts ): void {
    if ( ! $show_tutorials || ! $tutorials_query || ! $tutorials_query->have_posts() ) {
        return;
    }
    ?>
    <section class="hs-hub-section hs-sec-tutorials_grid">
        <?php hs_render_section_header( 'Step-by-Step Tutorials', 'Practical lab walkthroughs, code snippets, and server hardening guides.', home_url( '/tutorials/' ), 'All Tutorials →', 'editorial' ); ?>
        <div class="hs-ds-grid--tools">
            <?php while ( $tutorials_query->have_posts() ) : $tutorials_query->the_post();
                $opts = $card_opts;
                $opts['show_cta'] = true;
                hs_render_card( get_post(), $v_tutorials, $opts );
            endwhile; wp_reset_postdata(); ?>
        </div>
    </section>
    <?php
};

// SECTION: VIDEO LEARNING CENTER
$hs_sections['video_hub'] = static function () use ( $show_video ): void {
    if ( ! $show_video || ! hs_is_module_enabled( 'mod_youtube' ) || ! class_exists( '\HackersShikkhok\Theme\Modules\Platform\YouTubeManager' ) ) {
        return;
    }
    echo '<section class="hs-hub-section hs-sec-video_hub">' . \HackersShikkhok\Theme\Modules\Platform\YouTubeManager::render_channel_hub() . '</section>';
};

// SECTION: COMMUNITY / AUTHOR CTA BANNER
$hs_sections['author_cta'] = static function () use ( $show_author ): void {
    if ( ! $show_author ) {
        return;
    }
    ?>
    <section class="hs-hub-section hs-sec-author_cta" aria-label="Community Call to Action">
        <div class="hs-surface-card" style="padding:22px 24px; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:16px;">
            <div style="max-width:640px;">
                <div style="font-size:11px; font-weight:800; color:var(--hs-platform-community); font-family:var(--font-mono); margin-bottom:4px; letter-spacing:0.5px;">
                    OPEN COMMUNITY · CONTRIBUTE &amp; LEARN
                </div>
                <h2 style="font-size:clamp(1.1rem, 2.2vw, 1.4rem); font-weight:800; color:var(--hs-text-main); margin:0 0 6px;">
                    Share Your Technical Guides With the Community
                </h2>
                <p style="font-size:13px; color:var(--hs-text-muted); margin:0; line-height:1.55;">
                    Publish engineering tutorials, propose useful browser utilities, or answer peer questions on our Q&amp;A forum.
                </p>
            </div>
            <div style="display:flex; gap:10px; flex-wrap:wrap;">
                <a href="<?php echo esc_url( home_url( '/new-post/' ) ); ?>" class="hs-btn-pillar">Write an Article</a>
                <a href="<?php echo esc_url( home_url( '/forum/?action=ask' ) ); ?>" class="hs-btn-ghost">Ask a Question</a>
            </div>
        </div>
    </section>
    <?php
};

// Render strictly in DesignSystemManager configured section order!
foreach ( $section_order as $sec_key ) {
    if ( isset( $hs_sections[ $sec_key ] ) ) {
        $hs_sections[ $sec_key ]();
    }
}

// Guarded AdSense Footer Slot (renders nothing unless publisher + unit slot ID are both configured)
if ( class_exists( '\HackersShikkhok\Theme\Modules\Monetization\AdSenseAutomationEngine' ) ) {
    echo '<div class="hs-hub-section" style="margin-bottom:32px;">';
    \HackersShikkhok\Theme\Modules\Monetization\AdSenseAutomationEngine::render_ad_slot_guarded( 'homepage_footer_banner' );
    echo '</div>';
}
?>

</main>

<script>
// Interactive Tools Category Tabs + Deep-Link Sync
(function() {
    var tabBar = document.getElementById('hs-home-tool-tabs');
    var grid = document.getElementById('hs-home-tools-grid');
    var deepLink = document.getElementById('hs-tools-cat-deep-link');
    if (!tabBar || !grid) return;
    var limit = parseInt(grid.getAttribute('data-limit') || '4', 10);
    var totalTools = grid.getAttribute('data-total-tools') || '100';
    var cards = Array.from(grid.querySelectorAll('.hs-home-tool-card'));

    tabBar.addEventListener('click', function(e) {
        var btn = e.target.closest('[data-tool-cat]');
        if (!btn) return;
        var cat = btn.getAttribute('data-tool-cat') || 'all';
        tabBar.querySelectorAll('[data-tool-cat]').forEach(function(b) { b.classList.toggle('is-active', b === btn); });

        var shown = 0;
        cards.forEach(function(card) {
            var match = (cat === 'all' || card.getAttribute('data-tool-pillar') === cat);
            if (match && shown < limit) {
                card.style.display = '';
                shown++;
            } else {
                card.style.display = 'none';
            }
        });

        if (deepLink) {
            var base = deepLink.getAttribute('data-base-url') || '/tools/';
            var href = btn.getAttribute('data-cat-href') || base;
            if (cat === 'all') {
                deepLink.href = base;
                deepLink.textContent = 'Browse All Tools (' + totalTools + '+) →';
            } else {
                deepLink.href = href;
                deepLink.textContent = 'View All ' + btn.textContent.trim() + ' →';
            }
        }
    });
})();

// Interactive Courses Tabs + Deep-Link Sync
(function() {
    var tabBar = document.getElementById('hs-home-course-tabs');
    var grid = document.getElementById('hs-home-courses-grid');
    var deepLink = document.getElementById('hs-courses-cat-deep-link');
    if (!tabBar || !grid) return;
    var limit = parseInt(grid.getAttribute('data-limit') || '4', 10);
    var cards = Array.from(grid.querySelectorAll('.hs-home-course-card'));

    tabBar.addEventListener('click', function(e) {
        var btn = e.target.closest('[data-course-tab]');
        if (!btn) return;
        var tab = btn.getAttribute('data-course-tab') || 'all';
        tabBar.querySelectorAll('[data-course-tab]').forEach(function(b) { b.classList.toggle('is-active', b === btn); });

        var shown = 0;
        cards.forEach(function(card) {
            var match = false;
            if (tab === 'all') match = true;
            else if (tab === 'popular') match = (card.getAttribute('data-popular') === '1');
            else if (tab === 'newest') match = (card.getAttribute('data-new') === '1');
            else if (tab === 'free') match = (card.getAttribute('data-free') === '1');
            else if (tab.indexOf('faculty:') === 0) match = (card.getAttribute('data-faculty') === tab.slice(8));

            if (match && shown < limit) {
                card.style.display = '';
                shown++;
            } else {
                card.style.display = 'none';
            }
        });

        if (deepLink) {
            var targetHref = btn.getAttribute('data-course-href') || '/courses/';
            deepLink.href = targetHref;
            deepLink.textContent = (tab === 'all')
                ? 'Browse All Courses →'
                : 'View ' + btn.textContent.trim() + ' Courses →';
        }
    });
})();

// Tech & Hardware Pulse Filter Tabs
(function() {
    var tabBar = document.getElementById('hs-pulse-filter-tabs');
    var grid = document.getElementById('hs-pulse-grid');
    if (!tabBar || !grid) return;
    var limit = parseInt(grid.getAttribute('data-limit') || '4', 10);
    var items = Array.from(grid.querySelectorAll('.hs-pulse-wrap'));

    tabBar.addEventListener('click', function(e) {
        var btn = e.target.closest('[data-pulse-pt]');
        if (!btn) return;
        var pt = btn.getAttribute('data-pulse-pt') || 'all';
        tabBar.querySelectorAll('[data-pulse-pt]').forEach(function(b) { b.classList.toggle('is-active', b === btn); });
        var shown = 0;
        items.forEach(function(el) {
            var match = (pt === 'all' || el.getAttribute('data-pulse-type') === pt);
            if (match && shown < limit) {
                el.style.display = '';
                shown++;
            } else {
                el.style.display = 'none';
            }
        });
    });
})();

// Blog Category Filter + Sort + AJAX Load More
(function() {
    var tabBar = document.getElementById('hs-latest-filter-tabs');
    var sortBar = document.getElementById('hs-latest-sort-tabs');
    var grid = document.getElementById('hs-latest-feed-grid');
    var loadBtn = document.getElementById('hs-load-more-posts-btn');
    var deepLink = document.getElementById('hs-posts-cat-deep-link');
    if (!grid) return;

    var endpoint = grid.getAttribute('data-endpoint') || '';
    var perPage = parseInt(grid.getAttribute('data-per-page') || '6', 10);
    var variant = grid.getAttribute('data-variant') || 'horizontal';
    var activeCat = 'all';
    var activeSort = grid.getAttribute('data-sort') || 'date';
    var currentPage = parseInt((loadBtn && loadBtn.getAttribute('data-page')) || '1', 10);

    function esc(s) {
        var d = document.createElement('div');
        d.textContent = s == null ? '' : String(s);
        return d.innerHTML;
    }

    function renderPostCard(p) {
        var showMedia = (variant !== 'compact' && variant !== 'minimal' && p.thumb);
        var imgHtml = showMedia
            ? '<a href="' + esc(p.url) + '" class="hs-card__media" aria-label="' + esc(p.title) + '"><img src="' + esc(p.thumb) + '" alt="' + esc(p.title) + '" loading="lazy" decoding="async" /></a>'
            : '';
        var excerptHtml = (variant !== 'compact' && variant !== 'minimal' && p.excerpt)
            ? '<p class="hs-card__excerpt">' + esc(p.excerpt) + '</p>'
            : '';
        var authorHtml = p.author_url
            ? '<a href="' + esc(p.author_url) + '" class="hs-card__author"><span style="overflow:hidden;text-overflow:ellipsis;white-space:nowrap;max-width:120px;">' + esc(p.author) + '</span></a>'
            : '<span class="hs-card__author">' + esc(p.author) + '</span>';

        return '<article class="hs-card hs-card--' + esc(variant) + '" data-pillar="editorial">' +
            imgHtml +
            '<div class="hs-card__main" style="display:flex;flex-direction:column;justify-content:space-between;flex:1;min-width:0;gap:6px;">' +
                '<div>' +
                    '<div class="hs-card__top">' +
                        '<span class="hs-card__badge">' + esc(p.category) + '</span>' +
                        '<span class="hs-card__type-tag">' + parseInt(p.read_min || 2, 10) + 'm</span>' +
                    '</div>' +
                    '<h3 class="hs-card__title"><a href="' + esc(p.url) + '">' + esc(p.title) + '</a></h3>' +
                    excerptHtml +
                '</div>' +
                '<div class="hs-card__foot">' +
                    authorHtml +
                    '<div style="display:inline-flex;align-items:center;gap:8px;margin-left:auto;">' +
                        '<span>👁 ' + parseInt(p.views || 0, 10) + '</span>' +
                        '<span>♥ ' + parseInt(p.likes || 0, 10) + '</span>' +
                    '</div>' +
                '</div>' +
            '</div>' +
        '</article>';
    }

    function fetchHomePosts(page, replace) {
        if (!endpoint) return;
        if (loadBtn) {
            loadBtn.disabled = true;
            loadBtn.textContent = 'Loading...';
        }
        if (replace) {
            grid.innerHTML = '<div class="hs-skeleton" style="height:170px;"></div><div class="hs-skeleton" style="height:170px;"></div>';
        }
        var qs = '?page=' + page + '&per_page=' + perPage + '&cat=' + encodeURIComponent(activeCat) + '&sort=' + encodeURIComponent(activeSort);
        fetch(endpoint + qs)
            .then(function(r) { return r.json(); })
            .then(function(data) {
                var posts = (data && Array.isArray(data.posts)) ? data.posts : [];
                var html = posts.map(renderPostCard).join('');
                if (replace) {
                    grid.innerHTML = html || '<div class="hs-surface-card" style="grid-column:1/-1;text-align:center;">No articles found in this filter yet.</div>';
                } else {
                    grid.insertAdjacentHTML('beforeend', html);
                }
                currentPage = page;
                if (loadBtn) {
                    loadBtn.disabled = false;
                    loadBtn.textContent = 'Load More Articles ↓';
                    loadBtn.style.display = (data && data.has_more) ? '' : 'none';
                }
            })
            .catch(function() {
                if (loadBtn) {
                    loadBtn.disabled = false;
                    loadBtn.textContent = 'Try Again';
                }
            });
    }

    if (tabBar) {
        tabBar.addEventListener('click', function(e) {
            var btn = e.target.closest('[data-post-cat]');
            if (!btn) return;
            activeCat = btn.getAttribute('data-post-cat') || 'all';
            tabBar.querySelectorAll('[data-post-cat]').forEach(function(b) { b.classList.toggle('is-active', b === btn); });
            if (deepLink) {
                deepLink.href = btn.getAttribute('data-cat-url') || '/categories/';
                deepLink.textContent = (activeCat === 'all')
                    ? 'Browse All Articles →'
                    : 'All in ' + btn.textContent.trim() + ' →';
            }
            fetchHomePosts(1, true);
        });
    }

    if (sortBar) {
        sortBar.addEventListener('click', function(e) {
            var btn = e.target.closest('[data-post-sort]');
            if (!btn) return;
            activeSort = btn.getAttribute('data-post-sort') || 'date';
            sortBar.querySelectorAll('[data-post-sort]').forEach(function(b) { b.classList.toggle('is-active', b === btn); });
            fetchHomePosts(1, true);
        });
    }

    if (loadBtn) {
        loadBtn.addEventListener('click', function() {
            fetchHomePosts(currentPage + 1, false);
        });
    }
})();

// Full-Page TTS Audio Reader
document.addEventListener('DOMContentLoaded', function() {
    var speakBtn = document.getElementById('hs-fullpage-speak-btn');
    if (speakBtn && 'speechSynthesis' in window) {
        var isSpeaking = false;
        speakBtn.addEventListener('click', function() {
            if (isSpeaking) {
                window.speechSynthesis.cancel();
                isSpeaking = false;
                speakBtn.setAttribute('aria-pressed', 'false');
                return;
            }
            var headings = Array.from(document.querySelectorAll('main h1, main h2, main h3')).map(function(el) { return el.innerText; }).slice(0, 12).join('. ');
            var paragraphs = Array.from(document.querySelectorAll('main p')).map(function(el) { return el.innerText; }).slice(0, 8).join('. ');
            var utterance = new SpeechSynthesisUtterance('HackersShikkhok. ' + headings + '. ' + paragraphs);
            utterance.rate = 1.0;
            utterance.onstart = function() {
                isSpeaking = true;
                speakBtn.setAttribute('aria-pressed', 'true');
            };
            utterance.onend = function() {
                isSpeaking = false;
                speakBtn.setAttribute('aria-pressed', 'false');
            };
            utterance.onerror = utterance.onend;
            window.speechSynthesis.speak(utterance);
        });
    }
});
</script>

<?php
get_footer();
