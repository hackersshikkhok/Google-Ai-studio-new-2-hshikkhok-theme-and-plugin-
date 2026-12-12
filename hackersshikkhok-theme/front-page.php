<?php
/**
 * Master Architecture Front Page Template - HackersShikkhok (v8.0.0)
 * Modular Orchestrator: Delegates cards & sections cleanly to template-parts/*.php
 * Honors DesignSystemManager section order, visibility, desktop/mobile card layouts & sidebar cards.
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
$ds_sidebar  = is_array( $ds_cfg['sidebar'] ?? null ) ? $ds_cfg['sidebar'] : array();

$card_opts = array(
    'show_thumb'     => (bool) ( $ds_cards['show_thumb'] ?? 1 ),
    'show_excerpt'   => (bool) ( $ds_cards['show_excerpt'] ?? 1 ),
    'show_author'    => (bool) ( $ds_cards['show_author'] ?? 1 ),
    'show_metrics'   => (bool) ( $ds_cards['show_metrics'] ?? 1 ),
    'desktop_layout' => (string) ( $ds_cards['desktop_layout'] ?? 'vertical_top' ),
    'mobile_layout'  => (string) ( $ds_cards['mobile_layout'] ?? 'spotlight_right' ),
);

$section_card_opts = static function ( string $sec_key ) use ( $card_opts ): array {
    $opts                = $card_opts;
    $opts['section_key'] = $sec_key;
    if ( function_exists( 'hs_get_section_card_layout_settings' ) ) {
        $sec_layouts            = hs_get_section_card_layout_settings( $sec_key );
        $opts['desktop_layout'] = $sec_layouts['desktop'];
        $opts['mobile_layout']  = $sec_layouts['mobile'];
    }
    return $opts;
};

$vis = static function ( string $key, string $legacy_setting = '' ) use ( $ds_vis ): bool {
    if ( array_key_exists( $key, $ds_vis ) ) {
        return (bool) $ds_vis[ $key ];
    }
    if ( '' !== $legacy_setting ) {
        return (bool) hs_get_setting( $legacy_setting, true );
    }
    return true;
};

$show_hero_cmd    = $vis( 'hero_search_command' );
$show_stories     = $vis( 'stories_bar', 'enable_stories_bar' );
$show_hero        = $vis( 'hero_trending', 'home_show_trending_slider' );
$show_search      = $vis( 'search_bar', 'home_show_search_bar' );
$show_notices     = $vis( 'notice_bar' );
$show_spotlight   = $vis( 'featured_spotlight' );
$show_popular     = $vis( 'popular_posts', 'home_show_popular_posts' );
$show_latest      = $vis( 'latest_split_hub', 'home_show_latest_feed' );
$show_tools       = $vis( 'tools_showcase', 'home_show_featured_tools' );
$show_courses     = $vis( 'academy_showcase', 'home_show_academy_courses' );
$show_forum       = $vis( 'community_forum', 'home_show_qa_showcase' );
$show_pillars     = $vis( 'pillars_directory', 'home_show_categories' );
$show_pulse       = $vis( 'tech_hardware_pulse' );
$show_tutorials   = $vis( 'tutorials_grid', 'home_show_tutorials' );
$show_video       = $vis( 'video_hub', 'home_show_video_hub' );
$show_leaderboard = $vis( 'community_leaderboard', 'home_show_leaderboard_section' );
$show_author      = $vis( 'author_cta', 'home_show_author_cta' );

$sb_order = is_array( $ds_sidebar['order'] ?? null )
    ? $ds_sidebar['order']
    : array( 'sidebar_categories', 'sidebar_leaderboard', 'sidebar_popular', 'sidebar_qa' );
$sb_vis   = is_array( $ds_sidebar['visibility'] ?? null )
    ? $ds_sidebar['visibility']
    : array(
        'sidebar_categories'  => 0,
        'sidebar_leaderboard' => 0,
        'sidebar_popular'     => 0,
        'sidebar_qa'          => 0,
    );
// Hide duplicate Categories sidebar card on homepage when Categories Grid section is enabled
if ( $show_pillars ) {
    $sb_vis['sidebar_categories'] = 0;
}
if ( $show_forum ) {
    $sb_vis['sidebar_qa'] = 0;
}
if ( ! array_key_exists( 'sidebar_leaderboard', $sb_vis ) ) {
    $sb_vis['sidebar_leaderboard'] = (int) hs_get_setting( 'home_show_community_leaderboard', 0 );
}

// Counts & Modular Section Options
$spotlight_cnt     = max( 1, min( 12, (int) ( $ds_counts['featured_spotlight'] ?? hs_get_setting( 'featured_posts_count', 3 ) ) ) );
$pop_cnt           = max( 1, min( 24, (int) ( $ds_counts['popular_sidebar'] ?? hs_get_setting( 'popular_posts_count', 4 ) ) ) );
$lat_cnt           = max( 2, min( 30, (int) ( $ds_counts['latest_feed'] ?? hs_get_setting( 'latest_posts_count', 6 ) ) ) );
$cats_cnt          = max( 2, min( 24, (int) ( $ds_counts['categories_grid'] ?? hs_get_setting( 'categories_count', 8 ) ) ) );
$qa_cnt            = max( 1, min( 12, (int) ( $ds_counts['qa_sidebar'] ?? hs_get_setting( 'qa_showcase_count', 3 ) ) ) );
$tools_cnt         = max( 2, min( 24, (int) ( $ds_counts['tools_showcase'] ?? hs_get_setting( 'featured_tools_count', 4 ) ) ) );
$courses_cnt       = max( 1, min( 12, (int) ( $ds_counts['academy_showcase'] ?? hs_get_setting( 'academy_courses_count', 4 ) ) ) );
$pulse_cnt         = max( 2, min( 12, (int) ( $ds_counts['tech_hardware_pulse'] ?? 4 ) ) );
$tutorials_cnt     = max( 2, min( 12, (int) ( $ds_counts['tutorials_grid'] ?? hs_get_setting( 'tutorials_count', 4 ) ) ) );
$contrib_cnt       = max( 1, min( 12, (int) ( $ds_counts['contributors'] ?? hs_get_setting( 'top_contributors_count', 5 ) ) ) );
$latest_show_tabs  = (bool) hs_get_setting( 'latest_show_filter_bar', 0 );
$tools_show_tabs   = (bool) hs_get_setting( 'tools_show_filter_tabs', 0 );
$courses_show_tabs = (bool) hs_get_setting( 'courses_show_filter_tabs', 0 );
$featured_cat_slug = sanitize_text_field( (string) ( $ds_sections['featured_category'] ?? hs_get_setting( 'featured_category', '' ) ) );
$cats_slugs_raw    = (string) ( $ds_sections['categories_slugs'] ?? hs_get_setting( 'categories_selected_slugs', '' ) );

$w_likes = (float) hs_get_setting( 'popular_weight_likes', 1.0 );
$w_comms = (float) hs_get_setting( 'popular_weight_comments', 1.5 );
$w_views = (float) hs_get_setting( 'popular_weight_views', 0.5 );

$v_spotlight = (string) ( $ds_cards['featured_spotlight_variant'] ?? 'featured' );
$v_latest    = (string) ( $ds_cards['latest_feed_variant'] ?? 'standard' );
$v_tools     = (string) ( $ds_cards['tools_variant'] ?? 'standard' );
$v_academy   = (string) ( $ds_cards['academy_variant'] ?? 'standard' );
$v_pulse     = (string) ( $ds_cards['pulse_variant'] ?? 'compact' );
$v_tutorials = (string) ( $ds_cards['tutorials_variant'] ?? 'standard' );

$sticky_sidebar = ! isset( $ds_resp['sticky_sidebar'] ) || (bool) $ds_resp['sticky_sidebar'];

$default_order = array(
    'hero_search_command',
    'featured_spotlight',
    'popular_posts',
    'latest_split_hub',
    'pillars_directory',
    'community_forum',
    'tools_showcase',
    'academy_showcase',
    'tech_hardware_pulse',
    'tutorials_grid',
    'community_leaderboard',
    'stories_bar',
    'hero_trending',
    'search_bar',
    'notice_bar',
    'video_hub',
    'author_cta',
);
$section_order = ! empty( $ds_sections['order'] ) && is_array( $ds_sections['order'] )
    ? $ds_sections['order']
    : $default_order;

foreach ( $default_order as $dsec ) {
    if ( ! in_array( $dsec, $section_order, true ) ) {
        $section_order[] = $dsec;
    }
}

// Track all rendered editorial IDs across homepage sections so zero posts repeat across sections
$hs_rendered_post_ids = array();

// 1. Featured Spotlight Posts (Honors Selected Category + Pinned Post IDs from Admin)
$spotlight_posts  = array();
$featured_cat_url = home_url( '/categories/' );
if ( $show_spotlight ) {
    $spot_raw      = (string) ( $ds_sections['spotlight_ids'] ?? hs_get_setting( 'home_curated_post_ids', '' ) );
    $spot_ids      = array_values( array_filter( array_map( 'intval', explode( ',', $spot_raw ) ), static fn( int $id ): bool => $id > 0 ) );
    $editorial_pts = array( 'post', 'tutorials', 'cyber', 'troubleshooting', 'projects', 'code', 'tech_news', 'device_review' );

    if ( '' !== $featured_cat_slug && 'all' !== $featured_cat_slug ) {
        $f_term = get_category_by_slug( $featured_cat_slug );
        if ( $f_term instanceof \WP_Term ) {
            $tlink = get_category_link( (int) $f_term->term_id );
            if ( ! is_wp_error( $tlink ) ) {
                $featured_cat_url = (string) $tlink;
            }
        }
    }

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

    if ( count( $spotlight_posts ) < $spotlight_cnt && '' !== $featured_cat_slug && 'all' !== $featured_cat_slug ) {
        $exclude   = array_map( static fn( \WP_Post $p ): int => (int) $p->ID, $spotlight_posts );
        $cat_extra = get_posts( array(
            'post_type'           => $editorial_pts,
            'post_status'         => 'publish',
            'category_name'       => $featured_cat_slug,
            'posts_per_page'      => $spotlight_cnt - count( $spotlight_posts ),
            'post__not_in'        => $exclude,
            'orderby'             => 'date',
            'order'               => 'DESC',
            'ignore_sticky_posts' => true,
            'no_found_rows'       => true,
        ) );
        $spotlight_posts = array_merge( $spotlight_posts, $cat_extra );
    }

    if ( count( $spotlight_posts ) < $spotlight_cnt ) {
        $exclude = array_map( static fn( \WP_Post $p ): int => (int) $p->ID, $spotlight_posts );
        $extra   = get_posts( array(
            'post_type'           => $editorial_pts,
            'post_status'         => 'publish',
            'posts_per_page'      => $spotlight_cnt - count( $spotlight_posts ),
            'post__not_in'        => $exclude,
            'orderby'             => 'date',
            'order'               => 'DESC',
            'ignore_sticky_posts' => true,
            'no_found_rows'       => true,
        ) );
        $spotlight_posts = array_merge( $spotlight_posts, $extra );
    }

    foreach ( $spotlight_posts as $sp ) {
        $hs_rendered_post_ids[] = (int) $sp->ID;
    }
}

// 2. Popular Articles Pool (deduplicated against Spotlight)
$popular_posts = array();
if ( $show_popular || ! empty( $sb_vis['sidebar_popular'] ) ) {
    $popular_pool_ids = hs_cache_remember(
        'front_popular_pool_v2',
        static function () use ( $w_likes, $w_comms, $w_views ): array {
            $candidate_ids = get_posts( array(
                'post_type'              => array( 'post', 'tutorials', 'cyber', 'device_review', 'tech_news' ),
                'posts_per_page'         => 40,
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
            return array_slice( array_keys( $scores ), 0, 20 );
        }
    );
    $deduped_pop_ids = array_values( array_diff( array_map( 'intval', (array) $popular_pool_ids ), $hs_rendered_post_ids ) );
    $popular_ids     = array_slice( ! empty( $deduped_pop_ids ) ? $deduped_pop_ids : (array) $popular_pool_ids, 0, $pop_cnt );
    if ( ! empty( $popular_ids ) ) {
        $popular_posts = get_posts( array(
            'post__in'       => $popular_ids,
            'orderby'        => 'post__in',
            'post_type'      => array( 'post', 'tutorials', 'cyber', 'device_review', 'tech_news' ),
            'posts_per_page' => $pop_cnt,
            'post_status'    => 'publish',
            'no_found_rows'  => true,
        ) );
        foreach ( $popular_posts as $pp_item ) {
            $hs_rendered_post_ids[] = (int) $pp_item->ID;
        }
    }
}

// 3. Latest Editorial Feed (deduplicated against Spotlight & Popular)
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
if ( ! empty( $hs_rendered_post_ids ) ) {
    $latest_args['post__not_in'] = array_values( array_unique( $hs_rendered_post_ids ) );
}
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
foreach ( (array) $latest_query->posts as $lp_item ) {
    if ( $lp_item instanceof \WP_Post ) {
        $hs_rendered_post_ids[] = (int) $lp_item->ID;
    }
}

// 4. Community Q&A Highlights
$qa_questions = array();
if ( $show_forum || ! empty( $sb_vis['sidebar_qa'] ) ) {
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

// 5. Verified Tools Pool (cached lightweight summary avoids loading 420KB registry on homepage)
$tool_cat_defs       = class_exists( '\HackersShikkhok\Theme\Modules\Platform\CategoryArchitecture' )
    ? \HackersShikkhok\Theme\Modules\Platform\CategoryArchitecture::get_tool_category_definitions()
    : array();
$tools_summary       = function_exists( 'hs_get_tools_catalog_summary_cached' )
    ? hs_get_tools_catalog_summary_cached()
    : array( 'verified_count' => 0, 'home_pool_by_pillar' => array() );
$verified_tool_count = (int) ( $tools_summary['verified_count'] ?? 0 );
$cached_buckets      = is_array( $tools_summary['home_pool_by_pillar'] ?? null ) ? $tools_summary['home_pool_by_pillar'] : array();

$tools_buckets = array();
foreach ( array_keys( $tool_cat_defs ) as $cat_slug ) {
    $tools_buckets[ $cat_slug ] = array_slice( (array) ( $cached_buckets[ $cat_slug ] ?? array() ), 0, $tools_cnt );
}
foreach ( $cached_buckets as $cat_slug => $bucket_items ) {
    if ( ! isset( $tools_buckets[ $cat_slug ] ) && is_array( $bucket_items ) ) {
        $tools_buckets[ $cat_slug ] = array_slice( $bucket_items, 0, $tools_cnt );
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

// 6. Academy Courses Pool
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

// 7. Tech & Hardware Pulse + Tutorials Queries (deduplicated)
$pulse_posts = array();
if ( $show_pulse ) {
    $pulse_args = array(
        'post_type'      => array( 'tech_news', 'device_review', 'device_price' ),
        'post_status'    => 'publish',
        'posts_per_page' => max( 8, $pulse_cnt * 2 ),
        'orderby'        => 'date',
        'order'          => 'DESC',
        'no_found_rows'  => true,
    );
    if ( ! empty( $hs_rendered_post_ids ) ) {
        $pulse_args['post__not_in'] = array_values( array_unique( $hs_rendered_post_ids ) );
    }
    $pulse_posts = get_posts( $pulse_args );
    foreach ( $pulse_posts as $p_item ) {
        $hs_rendered_post_ids[] = (int) $p_item->ID;
    }
}

$tutorials_query = null;
if ( $show_tutorials ) {
    $tut_args = array(
        'post_type'      => array( 'tutorials', 'post' ),
        'posts_per_page' => $tutorials_cnt,
        'post_status'    => 'publish',
        'no_found_rows'  => true,
    );
    if ( ! empty( $hs_rendered_post_ids ) ) {
        $tut_args['post__not_in'] = array_values( array_unique( $hs_rendered_post_ids ) );
    }
    $tutorials_query = new \WP_Query( $tut_args );
}

$home_posts_rest   = rest_url( 'hackersshikkhok/v1/home-posts' );
$courses_published = count( $academy_courses );
$hero_kicker       = (string) hs_get_setting( 'home_hero_kicker', 'CYBERSECURITY · DEV TOOLS · ACADEMY' );
$hero_title        = (string) hs_get_setting( 'home_hero_title', 'Cybersecurity Research, Verified Browser Tools & Free Courses' );
$hero_subtitle     = (string) hs_get_setting( 'home_hero_subtitle', 'Practical engineering articles, free interactive courses, peer Q&A, and 100% browser-private developer utilities.' );
?>

<main id="primary" class="site-main hs-front-page">
<?php if ( ! $show_hero_cmd ) : ?>
    <h1 class="screen-reader-text">HackersShikkhok — Cybersecurity Research, Free Courses, Community Q&amp;A &amp; Browser Developer Tools</h1>
<?php endif; ?>

<?php
$hs_sections = array();

$hs_sections['hero_search_command'] = static function () use ( $show_hero_cmd, $hero_kicker, $hero_title, $hero_subtitle, $verified_tool_count, $courses_published ): void {
    if ( ! $show_hero_cmd ) {
        return;
    }
    $tools_display = $verified_tool_count > 0 ? number_format( $verified_tool_count ) . '+ Tools' : 'Verified Tools';
    $courses_disp  = $courses_published > 0 ? number_format( $courses_published ) . '+ Free Courses' : 'Free Courses';
    ?>
    <section id="hs-hero-command-sec" class="hs-hub-section hs-sec-hero_search_command" aria-label="Platform Authority Hero and Live Search">
        <div class="hs-hero-authority">
            <div class="hs-hero-auth-head">
                <div class="hs-hero-auth-copy">
                    <div class="hs-hero-auth-kicker"><?php echo esc_html( $hero_kicker ); ?></div>
                    <h1 class="hs-hero-auth-title"><?php echo esc_html( $hero_title ); ?></h1>
                    <p class="hs-hero-auth-sub"><?php echo esc_html( $hero_subtitle ); ?></p>
                </div>
                <div class="hs-hero-auth-stats" aria-label="Platform Trust Metrics">
                    <span class="hs-hero-stat-chip">⚡ <?php echo esc_html( $tools_display ); ?> · Zero Server Upload</span>
                    <span class="hs-hero-stat-chip">🎓 <?php echo esc_html( $courses_disp ); ?></span>
                    <span class="hs-hero-stat-chip">💬 Verified Q&amp;A</span>
                </div>
            </div>

            <div class="hs-hero-auth-search">
                <?php get_template_part( 'template-parts/search-box', null, array( 'mode' => 'home_card' ) ); ?>
            </div>

            <nav class="hs-hero-quick-links" aria-label="Quick Platform Hubs">
                <a href="<?php echo esc_url( home_url( '/tools/' ) ); ?>" class="hs-hero-qlink hs-hero-qlink--tools">⚡ Explore Tools</a>
                <a href="<?php echo esc_url( home_url( '/courses/' ) ); ?>" class="hs-hero-qlink hs-hero-qlink--academy">🎓 Free Courses</a>
                <a href="<?php echo esc_url( home_url( '/categories/' ) ); ?>" class="hs-hero-qlink hs-hero-qlink--editorial">📘 Knowledge Pillars</a>
                <a href="<?php echo esc_url( home_url( '/forum/' ) ); ?>" class="hs-hero-qlink hs-hero-qlink--community">💬 Community Q&amp;A</a>
            </nav>
        </div>
    </section>
    <?php
};

$hs_sections['stories_bar'] = static function () use ( $show_stories ): void {
    if ( $show_stories && is_user_logged_in() ) {
        get_template_part( 'template-parts/stories-bar' );
    }
};

$hs_sections['hero_trending'] = static function () use ( $show_hero ): void {
    if ( $show_hero ) {
        get_template_part( 'template-parts/hero-trending-slider' );
    }
};

$hs_sections['search_bar'] = static function () use ( $show_search ): void {
    if ( $show_search ) {
        get_template_part( 'template-parts/sections/search-bar-card' );
    }
};

$hs_sections['notice_bar'] = static function () use ( $show_notices ): void {
    if ( $show_notices ) {
        get_template_part( 'template-parts/notice-strip', null, array( 'placement' => 'home_section' ) );
    }
};

$hs_sections['featured_spotlight'] = static function () use ( $show_spotlight, $spotlight_posts, $v_spotlight, $card_opts, $featured_cat_url ): void {
    if ( $show_spotlight && ! empty( $spotlight_posts ) ) {
        get_template_part(
            'template-parts/featured_post',
            null,
            array(
                'mode'      => 'section',
                'posts'     => $spotlight_posts,
                'variant'   => $v_spotlight,
                'card_opts' => $card_opts,
                'more_url'  => $featured_cat_url,
            )
        );
    }
};

$hs_sections['popular_posts'] = static function () use ( $show_popular, $popular_posts, $card_opts ): void {
    if ( $show_popular && ! empty( $popular_posts ) ) {
        get_template_part(
            'template-parts/popular_post',
            null,
            array(
                'mode'      => 'section',
                'posts'     => $popular_posts,
                'variant'   => 'standard',
                'card_opts' => $card_opts,
            )
        );
    }
};

$hs_sections['latest_split_hub'] = static function () use (
    $show_latest,
    $latest_query,
    $lat_cnt,
    $latest_paged,
    $active_sort,
    $latest_show_tabs,
    $popular_posts,
    $qa_questions,
    $contrib_cnt,
    $home_posts_rest,
    $v_latest,
    $card_opts,
    $sticky_sidebar,
    $sb_order,
    $sb_vis
): void {
    $has_sidebar_cards = ! empty( array_filter( $sb_vis ) );
    if ( ! $show_latest && ! $has_sidebar_cards ) {
        return;
    }
    $sidebar_style = $sticky_sidebar ? '' : 'position:static;';
    $wrapper_class = $has_sidebar_cards ? 'hs-editorial-70-30' : 'hs-editorial-full';
    ?>
    <section id="hs-content-feed-sec" class="hs-hub-section hs-sec-latest_split_hub">
        <div class="<?php echo esc_attr( $wrapper_class ); ?>">
            <div>
                <?php
                if ( $show_latest ) {
                    get_template_part(
                        'template-parts/latest_post',
                        null,
                        array(
                            'mode'          => 'section',
                            'query'         => $latest_query,
                            'per_page'      => $lat_cnt,
                            'paged'         => $latest_paged,
                            'active_sort'   => $active_sort,
                            'show_filters'  => $latest_show_tabs,
                            'rest_endpoint' => $home_posts_rest,
                            'variant'       => $v_latest,
                            'card_opts'     => $card_opts,
                        )
                    );
                }
                ?>
            </div>

            <?php if ( $has_sidebar_cards ) : ?>
                <aside class="hs-sticky-sidebar" style="<?php echo esc_attr( $sidebar_style ); ?>" aria-label="Leaderboard &amp; Highlights">
                    <?php
                    get_template_part(
                        'template-parts/sidebar-cards',
                        null,
                        array(
                            'order'         => $sb_order,
                            'visibility'    => $sb_vis,
                            'popular_posts' => $popular_posts,
                            'qa_questions'  => $qa_questions,
                            'leader_limit'  => $contrib_cnt,
                        )
                    );
                    ?>
                </aside>
            <?php endif; ?>
        </div>
    </section>
    <?php
};

$hs_sections['tools_showcase'] = static function () use ( $show_tools, $tools_pool, $tool_cat_defs, $tools_cnt, $verified_tool_count, $v_tools, $tools_show_tabs ): void {
    if ( $show_tools && ! empty( $tools_pool ) ) {
        get_template_part(
            'template-parts/sections/tools-showcase',
            null,
            array(
                'tools_pool'          => $tools_pool,
                'tool_cat_defs'       => $tool_cat_defs,
                'tools_cnt'           => $tools_cnt,
                'verified_tool_count' => $verified_tool_count,
                'variant'             => $v_tools,
                'show_tabs'           => $tools_show_tabs,
            )
        );
    }
};

$hs_sections['academy_showcase'] = static function () use ( $show_courses, $academy_courses, $faculty_defs, $courses_cnt, $v_academy, $courses_show_tabs ): void {
    if ( $show_courses && ! empty( $academy_courses ) ) {
        get_template_part(
            'template-parts/sections/courses-showcase',
            null,
            array(
                'academy_courses' => $academy_courses,
                'faculty_defs'    => $faculty_defs,
                'courses_cnt'     => $courses_cnt,
                'variant'         => $v_academy,
                'show_tabs'       => $courses_show_tabs,
            )
        );
    }
};

$hs_sections['community_forum'] = static function () use ( $show_forum, $qa_questions ): void {
    if ( $show_forum ) {
        get_template_part(
            'template-parts/sections/community-forum-card',
            null,
            array( 'qa_questions' => $qa_questions )
        );
    }
};

$hs_sections['pillars_directory'] = static function () use ( $show_pillars, $cats_cnt, $cats_slugs_raw ): void {
    if ( $show_pillars ) {
        get_template_part(
            'template-parts/sections/categories-grid',
            null,
            array(
                'limit'          => $cats_cnt,
                'selected_slugs' => $cats_slugs_raw,
            )
        );
    }
};

$hs_sections['tech_hardware_pulse'] = static function () use ( $show_pulse, $pulse_posts, $pulse_cnt, $v_pulse, $section_card_opts ): void {
    if ( ! $show_pulse || empty( $pulse_posts ) ) {
        return;
    }
    $pulse_opts = $section_card_opts( 'pulse' );
    ?>
    <section class="hs-hub-section hs-sec-tech_hardware_pulse" aria-label="Tech News, Reviews and BD Prices">
        <?php hs_render_section_header( 'Tech & Hardware Pulse', '', home_url( '/tech-news/' ), 'All News →', 'editorial', '📱' ); ?>
        <div class="hs-tab-pills-bar" id="hs-pulse-filter-tabs" role="tablist" aria-label="Filter Tech and Hardware Updates">
            <button type="button" class="hs-filter-pill is-active" role="tab" aria-selected="true" data-pulse-pt="all">All Updates</button>
            <button type="button" class="hs-filter-pill" role="tab" aria-selected="false" data-pulse-pt="tech_news">📰 Tech News</button>
            <button type="button" class="hs-filter-pill" role="tab" aria-selected="false" data-pulse-pt="device_review">🔬 Reviews</button>
            <button type="button" class="hs-filter-pill" role="tab" aria-selected="false" data-pulse-pt="device_price">📱 BD Prices</button>
        </div>

        <div class="hs-ds-grid" id="hs-pulse-grid" data-limit="<?php echo (int) $pulse_cnt; ?>">
            <?php
            $p_shown = 0;
            foreach ( $pulse_posts as $pp ) :
                $opts               = $pulse_opts;
                $opts['class']      = 'hs-pulse-card';
                $opts['data_attrs'] = array( 'pulse_type' => $pp->post_type );
                echo '<div class="hs-pulse-wrap" data-pulse-type="' . esc_attr( $pp->post_type ) . '"' . ( $p_shown >= $pulse_cnt ? ' style="display:none;"' : '' ) . '>';
                hs_render_card( $pp, $v_pulse, $opts );
                echo '</div>';
                $p_shown++;
            endforeach;
            ?>
        </div>
    </section>
    <?php
};

$hs_sections['tutorials_grid'] = static function () use ( $show_tutorials, $tutorials_query, $v_tutorials, $section_card_opts ): void {
    if ( ! $show_tutorials || ! $tutorials_query || ! $tutorials_query->have_posts() ) {
        return;
    }
    $tut_opts = $section_card_opts( 'tutorials' );
    ?>
    <section class="hs-hub-section hs-sec-tutorials_grid">
        <?php hs_render_section_header( 'Step-by-Step Tutorials', '', home_url( '/tutorials/' ), 'All Tutorials →', 'editorial', '📘' ); ?>
        <div class="hs-ds-grid">
            <?php while ( $tutorials_query->have_posts() ) : $tutorials_query->the_post();
                hs_render_card( get_post(), $v_tutorials, $tut_opts );
            endwhile; wp_reset_postdata(); ?>
        </div>
    </section>
    <?php
};

$hs_sections['video_hub'] = static function () use ( $show_video ): void {
    if ( ! $show_video || ! hs_is_module_enabled( 'mod_youtube' ) || ! class_exists( '\HackersShikkhok\Theme\Modules\Platform\YouTubeManager' ) ) {
        return;
    }
    echo '<section class="hs-hub-section hs-sec-video_hub">' . \HackersShikkhok\Theme\Modules\Platform\YouTubeManager::render_channel_hub() . '</section>';
};

$hs_sections['community_leaderboard'] = static function () use ( $show_leaderboard, $contrib_cnt ): void {
    if ( ! $show_leaderboard || ! function_exists( 'hs_get_points_leaderboard' ) ) {
        return;
    }
    $leaders = hs_get_points_leaderboard( max( 3, $contrib_cnt ) );
    if ( empty( $leaders ) ) {
        return;
    }
    ?>
    <section class="hs-hub-section hs-sec-community_leaderboard" aria-label="Community Points & Level Leaderboard">
        <div class="hs-sec-shell hs-sec-shell--community hs-lb-compact-shell">
            <div class="hs-sec-head-row hs-lb-head-row">
                <div class="hs-sec-head-left">
                    <h2 class="hs-sec-title">
                        <span class="hs-sec-title-icon" aria-hidden="true">🏆</span>
                        <span class="hs-sec-title-text">Leaderboard</span>
                    </h2>
                </div>
                <a href="<?php echo esc_url( home_url( '/members/' ) ); ?>" class="hs-lb-view-all-link">View All →</a>
            </div>

            <div class="hs-leaderboard-home-grid">
                <?php foreach ( $leaders as $row ) :
                    $rank_class = $row['rank'] <= 3 ? 'is-rank-' . (int) $row['rank'] : '';
                    $lv_badge   = (string) ( $row['level_badge'] ?? 'Lv.1' );
                    $lv_color   = (string) ( $row['level_color'] ?? '#059669' );
                    $lv_title   = (string) ( $row['rank_title'] ?? 'Cyber Cadet' );
                ?>
                    <a href="<?php echo esc_url( $row['url'] ); ?>" class="hs-leaderboard-home-card">
                        <div class="hs-lb-home-left">
                            <span class="hs-lb-rank <?php echo esc_attr( $rank_class ); ?>"><?php echo (int) $row['rank']; ?></span>
                            <img src="<?php echo esc_url( $row['avatar'] ); ?>" alt="<?php echo esc_attr( $row['name'] ); ?>" class="hs-lb-avatar" width="32" height="32" loading="lazy" decoding="async" />
                            <div class="hs-lb-meta">
                                <div class="hs-lb-name"><?php echo esc_html( $row['name'] ); ?></div>
                                <div class="hs-lb-level-line">
                                    <span class="hs-lb-lv-badge" style="--hs-lv-color:<?php echo esc_attr( $lv_color ); ?>;"><?php echo esc_html( $lv_badge . ' · ' . $lv_title ); ?></span>
                                </div>
                            </div>
                        </div>
                        <span class="hs-lb-xp hs-tabular"><?php echo esc_html( number_format( (int) $row['xp'] ) ); ?> PTS</span>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
    <?php
};

$hs_sections['author_cta'] = static function () use ( $show_author ): void {
    if ( ! $show_author ) {
        return;
    }
    ?>
    <section class="hs-hub-section hs-sec-author_cta" aria-label="Community Call to Action">
        <div class="hs-surface-card" style="padding:20px 22px; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:14px;">
            <div style="max-width:640px;">
                <h2 style="font-size:clamp(1.05rem, 2vw, 1.32rem); font-weight:800; color:var(--hs-text-main); margin:0 0 4px;">
                    ✍️ Share Your Technical Guides With the Community
                </h2>
                <p style="font-size:13px; color:var(--hs-text-muted); margin:0; line-height:1.5;">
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

foreach ( $section_order as $sec_key ) {
    if ( isset( $hs_sections[ $sec_key ] ) ) {
        $hs_sections[ $sec_key ]();
    }
}

if ( class_exists( '\HackersShikkhok\Theme\Modules\Monetization\AdSenseAutomationEngine' ) ) {
    echo '<div class="hs-hub-section" style="margin-bottom:28px;">';
    \HackersShikkhok\Theme\Modules\Monetization\AdSenseAutomationEngine::render_ad_slot_guarded( 'homepage_footer_banner' );
    echo '</div>';
}
?>

</main>

<script>
// Interactive Tools Category Tabs
(function() {
    var tabBar = document.getElementById('hs-home-tool-tabs');
    var grid = document.getElementById('hs-home-tools-grid');
    if (!tabBar || !grid) return;
    var limit = parseInt(grid.getAttribute('data-limit') || '4', 10);
    var cards = Array.from(grid.querySelectorAll('.hs-home-tool-card'));

    tabBar.addEventListener('click', function(e) {
        var btn = e.target.closest('[data-tool-cat]');
        if (!btn) return;
        var cat = btn.getAttribute('data-tool-cat') || 'all';
        tabBar.querySelectorAll('[data-tool-cat]').forEach(function(b) {
            var isAct = (b === btn);
            b.classList.toggle('is-active', isAct);
            b.setAttribute('aria-selected', isAct ? 'true' : 'false');
        });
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
    });
})();

// Interactive Courses Tabs
(function() {
    var tabBar = document.getElementById('hs-home-course-tabs');
    var grid = document.getElementById('hs-home-courses-grid');
    if (!tabBar || !grid) return;
    var limit = parseInt(grid.getAttribute('data-limit') || '4', 10);
    var cards = Array.from(grid.querySelectorAll('.hs-home-course-card'));

    tabBar.addEventListener('click', function(e) {
        var btn = e.target.closest('[data-course-tab]');
        if (!btn) return;
        var tab = btn.getAttribute('data-course-tab') || 'all';
        tabBar.querySelectorAll('[data-course-tab]').forEach(function(b) {
            var isAct = (b === btn);
            b.classList.toggle('is-active', isAct);
            b.setAttribute('aria-selected', isAct ? 'true' : 'false');
        });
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
        tabBar.querySelectorAll('[data-pulse-pt]').forEach(function(b) {
            var isAct = (b === btn);
            b.classList.toggle('is-active', isAct);
            b.setAttribute('aria-selected', isAct ? 'true' : 'false');
        });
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

// Blog Category Filter + Sort + Dual-Responsive AJAX Load More
(function() {
    var tabBar = document.getElementById('hs-latest-filter-tabs');
    var sortBar = document.getElementById('hs-latest-sort-tabs');
    var grid = document.getElementById('hs-latest-feed-grid');
    var loadBtn = document.getElementById('hs-load-more-posts-btn');
    if (!grid) return;

    var endpoint = grid.getAttribute('data-endpoint') || '';
    var perPage = parseInt(grid.getAttribute('data-per-page') || '6', 10);
    var variant = grid.getAttribute('data-variant') || 'standard';
    var desktopLayout = grid.getAttribute('data-desktop-layout') || 'vertical_top';
    var mobileLayout = grid.getAttribute('data-mobile-layout') || 'spotlight_right';
    var activeCat = 'all';
    var activeSort = grid.getAttribute('data-sort') || 'date';
    var currentPage = parseInt((loadBtn && loadBtn.getAttribute('data-page')) || '1', 10);

    function esc(s) {
        var d = document.createElement('div');
        d.textContent = s == null ? '' : String(s);
        return d.innerHTML;
    }

    function renderPostCard(p) {
        var catIcon = p.cat_icon || '📂';
        var catTint = p.cat_color || '#2563EB';
        var catUrl = p.cat_url || '#';
        var catName = p.category || 'Article';
        var ctaLabel = p.cta_label || 'Read →';
        var usesSpotlight = (desktopLayout === 'spotlight_left' || desktopLayout === 'spotlight_right' || mobileLayout === 'spotlight_left' || mobileLayout === 'spotlight_right');
        var renderMedia = (variant !== 'compact' && variant !== 'minimal') || usesSpotlight;

        var mediaInner = p.thumb
            ? '<img src="' + esc(p.thumb) + '" alt="' + esc(p.title) + '" width="1200" height="630" loading="lazy" decoding="async" />'
            : '<div class="hs-card__thumb-fallback"><span class="hs-card__thumb-fallback-icon" aria-hidden="true">' + esc(catIcon) + '</span><span class="hs-card__thumb-fallback-label">' + esc(catName) + '</span></div>';

        var mediaCls = 'hs-card__media' + ((variant === 'compact' || variant === 'minimal') ? ' hs-card__media--spotlight-only' : '');
        var mediaHtml = renderMedia
            ? '<a href="' + esc(p.url) + '" class="' + mediaCls + '" aria-label="' + esc(p.title) + '">' +
                mediaInner +
                '<span class="hs-card__cat-overlay"><span aria-hidden="true">' + esc(catIcon) + '</span><span>' + esc(catName) + '</span></span>' +
              '</a>'
            : '';

        var topCls = 'hs-card__top' + (renderMedia ? ' hs-card__top--spotlight-only' : '');
        var badgeCls = 'hs-card__badge' + (renderMedia ? ' hs-card__badge--spotlight-only' : '');
        var topHtml = '<div class="' + topCls + '"><a href="' + esc(catUrl) + '" class="' + badgeCls + '"><span aria-hidden="true">' + esc(catIcon) + '</span> ' + esc(catName) + '</a></div>';

        var excerptCls = 'hs-card__excerpt' + ((variant === 'compact' || variant === 'minimal') ? ' hs-card__excerpt--spotlight-only' : '');
        var excerptHtml = (((variant !== 'compact' && variant !== 'minimal') || usesSpotlight) && p.excerpt)
            ? '<p class="' + excerptCls + '">' + esc(p.excerpt) + '</p>'
            : '';

        var avatarHtml = p.avatar
            ? '<img src="' + esc(p.avatar) + '" alt="' + esc(p.author) + '" class="hs-card__avatar" width="20" height="20" loading="lazy" decoding="async" />'
            : '';

        var authorHtml = p.author_url
            ? '<a href="' + esc(p.author_url) + '" class="hs-card__author">' + avatarHtml + '<span class="hs-card__author-name">' + esc(p.author) + '</span></a>'
            : '<span class="hs-card__author"><span class="hs-card__author-name">' + esc(p.author) + '</span></span>';

        var likedCls = p.is_liked ? ' is-liked' : '';
        var pressed = p.is_liked ? 'true' : 'false';
        var dateHtml = p.date_human ? '<span class="hs-card__date hs-card__date--spotlight-only" title="Published Date"><span aria-hidden="true">📅</span><span>' + esc(p.date_human) + '</span></span>' : '';
        var timeHtml = p.time_ago ? '<span class="hs-card__time"><span class="hs-card__time-ico" aria-hidden="true">🕒</span><span>' + esc(p.time_ago) + '</span></span>' : '';
        var readMinHtml = p.read_min ? '<span class="hs-card__read-time">⏱ ' + parseInt(p.read_min, 10) + ' min read</span>' : '';
        var ctaBarHtml = '<div class="hs-card__cta-bar hs-card__cta--spotlight-only"><a href="' + esc(p.url) + '" class="hs-card__cta" aria-label="' + esc(ctaLabel + ': ' + (p.title || 'article')) + '">' + esc(ctaLabel) + '</a>' + readMinHtml + '</div>';

        return '<article class="hs-card hs-post-card hs-card--' + esc(variant) + '" data-pillar="editorial" data-desktop-layout="' + esc(desktopLayout) + '" data-mobile-layout="' + esc(mobileLayout) + '" style="--hs-cat-tint:' + esc(catTint) + ';">' +
            mediaHtml +
            '<div class="hs-card__main">' +
                '<div class="hs-card__content-top">' +
                    topHtml +
                    '<h3 class="hs-card__title"><a href="' + esc(p.url) + '">' + esc(p.title) + '</a></h3>' +
                    excerptHtml +
                '</div>' +
                '<div class="hs-card__foot">' +
                    '<div class="hs-card__byline">' +
                        authorHtml +
                        dateHtml +
                        timeHtml +
                    '</div>' +
                    '<div class="hs-card__metrics">' +
                        '<button type="button" class="hs-like-btn hs-card__like-btn' + likedCls + '" data-post-id="' + parseInt(p.id || 0, 10) + '" aria-pressed="' + pressed + '" aria-label="Like ' + esc(p.title || 'article') + ' (' + parseInt(p.likes || 0, 10) + ')" title="Like"><span aria-hidden="true">❤️</span> <span class="hs-likes-count hs-tabular">' + parseInt(p.likes || 0, 10) + '</span></button>' +
                        '<span class="hs-card__stat hs-tabular" title="Views">👁 ' + parseInt(p.views || 0, 10) + '</span>' +
                        '<span class="hs-card__stat hs-tabular" title="Comments">💬 ' + parseInt(p.comments || 0, 10) + '</span>' +
                    '</div>' +
                    ctaBarHtml +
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
            grid.innerHTML = '<div class="hs-skeleton" style="height:140px;"></div><div class="hs-skeleton" style="height:140px;"></div>';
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
            tabBar.querySelectorAll('[data-post-cat]').forEach(function(b) {
                var isAct = (b === btn);
                b.classList.toggle('is-active', isAct);
                b.setAttribute('aria-selected', isAct ? 'true' : 'false');
            });
            fetchHomePosts(1, true);
        });
    }

    if (sortBar) {
        sortBar.addEventListener('click', function(e) {
            var btn = e.target.closest('[data-post-sort]');
            if (!btn) return;
            activeSort = btn.getAttribute('data-post-sort') || 'date';
            sortBar.querySelectorAll('[data-post-sort]').forEach(function(b) {
                var isAct = (b === btn);
                b.classList.toggle('is-active', isAct);
                b.setAttribute('aria-selected', isAct ? 'true' : 'false');
            });
            fetchHomePosts(1, true);
        });
    }

    if (loadBtn) {
        loadBtn.addEventListener('click', function() {
            fetchHomePosts(currentPage + 1, false);
        });
    }
})();
</script>

<?php
get_footer();
