<?php
/**
 * Master Academy Courses Archive Template - HackersShikkhok
 * Supports `/courses/`, `/courses/faculty/{slug}/`, `hs_faculty` taxonomy, and `?faculty=...`
 * Adaptive Light/Dark token design with `--hs-platform-academy`.
 */
declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

get_header();

$faculty_filter = sanitize_key( (string) get_query_var( 'hs_faculty_slug' ) );
if ( '' === $faculty_filter && is_tax( 'hs_faculty' ) ) {
    $q_term = get_queried_object();
    if ( $q_term instanceof \WP_Term ) {
        $faculty_filter = sanitize_key( $q_term->slug );
    }
}
if ( '' === $faculty_filter ) {
    $faculty_filter = sanitize_key( (string) ( $_GET['faculty'] ?? ( $_GET['cat'] ?? 'all' ) ) );
}
if ( '' === $faculty_filter ) {
    $faculty_filter = 'all';
}

$tier_filter = sanitize_key( (string) ( $_GET['tier'] ?? 'all' ) );
$sort_filter = sanitize_key( (string) ( $_GET['sort'] ?? 'default' ) );

$faculty_defs = class_exists( '\HackersShikkhok\Theme\Modules\Platform\CategoryArchitecture' )
    ? \HackersShikkhok\Theme\Modules\Platform\CategoryArchitecture::get_faculty_definitions()
    : array(
        'cyber-defense'       => array( 'name' => 'Cyber Defense & Ethical Hacking', 'icon' => '🛡️', 'desc' => 'Network defense, OWASP Top 10, defensive hardening & ethical testing.' ),
        'fullstack-wordpress' => array( 'name' => 'WordPress & Full-Stack Engineering', 'icon' => '⚙️', 'desc' => 'Secure WordPress plugins, PHP 8.2+, REST APIs & modern JS.' ),
        'python-automation'   => array( 'name' => 'Python, Linux & DevSecOps', 'icon' => '🐍', 'desc' => 'Linux server hardening, Bash scripting, Python security tools & Docker.' ),
        'ai-systems'          => array( 'name' => 'Applied AI & Prompt Security', 'icon' => '🧠', 'desc' => 'Reliable AI workflows, LLM safety, structured extraction & local automation.' ),
    );

$courses_list = array();
$courses_q    = new \WP_Query( array(
    'post_type'      => 'hs_course',
    'post_status'    => 'publish',
    'posts_per_page' => 100,
    'orderby'        => 'date',
    'order'          => 'ASC',
    'no_found_rows'  => true,
) );

if ( $courses_q->have_posts() ) {
    while ( $courses_q->have_posts() ) {
        $courses_q->the_post();
        $cid      = get_the_ID();
        $cslug    = (string) ( get_post_meta( $cid, '_hs_course_slug_id', true ) ?: get_post_field( 'post_name', $cid ) );
        $cfac     = sanitize_key( (string) ( get_post_meta( $cid, '_hs_category_id', true ) ?: 'cyber-defense' ) );
        $title_en = (string) ( get_post_meta( $cid, '_hs_title_en', true ) ?: get_the_title( $cid ) );
        $title_bn = (string) get_post_meta( $cid, '_hs_title_bn', true );
        $desc     = wp_trim_words( wp_strip_all_tags( get_the_excerpt( $cid ) ?: get_the_content( null, false, $cid ) ), 24, '...' );

        $cover_url = (string) ( get_the_post_thumbnail_url( $cid, 'medium_large' ) ?: '' );
        if ( '' === $cover_url && class_exists( '\\HackersShikkhok\\Theme\\Modules\\SEO\\SocialShareImageEngine' ) ) {
            $og_arr    = \HackersShikkhok\Theme\Modules\SEO\SocialShareImageEngine::resolve_post_og_image( (int) $cid );
            $cover_url = (string) ( $og_arr['url'] ?? '' );
        }

        $courses_list[] = array(
            'id'            => (int) $cid,
            'slug'          => $cslug,
            'title'         => $title_en,
            'title_bn'      => $title_bn,
            'faculty'       => $cfac,
            'level'         => (int) get_post_meta( $cid, '_hs_level', true ) ?: 1,
            'duration'      => (int) get_post_meta( $cid, '_hs_duration_weeks', true ) ?: 4,
            'total_lessons' => (int) get_post_meta( $cid, '_hs_curriculum_total_lessons', true ) ?: 4,
            'total_labs'    => (int) get_post_meta( $cid, '_hs_curriculum_total_labs', true ) ?: 1,
            'desc'          => $desc,
            'thumb'         => $cover_url,
            'player_url'    => home_url( '/academy/?course_id=' . rawurlencode( $cslug ) ),
            'detail_url'    => (string) get_permalink( $cid ),
        );
    }
    wp_reset_postdata();
}

if ( empty( $courses_list ) && class_exists( '\HackersShikkhok\Theme\Modules\LMS\VerifiedCoursesSeed' ) ) {
    foreach ( \HackersShikkhok\Theme\Modules\LMS\VerifiedCoursesSeed::get_courses() as $sc ) {
        $lessons_sum = 0;
        $labs_sum    = 0;
        foreach ( (array) ( $sc['modules'] ?? array() ) as $m ) {
            foreach ( (array) ( $m['lessons'] ?? array() ) as $les ) {
                $lessons_sum++;
                if ( str_contains( strtolower( (string) ( $les['type'] ?? '' ) ), 'lab' ) ) {
                    $labs_sum++;
                }
            }
        }
        $slug           = (string) $sc['courseId'];
        $fac_slug_seed  = (string) ( $sc['categoryId'] ?? 'cyber-defense' );
        $seed_thumb     = class_exists( '\\HackersShikkhok\\Theme\\Modules\\SEO\\SocialShareImageEngine' )
            ? (string) ( \HackersShikkhok\Theme\Modules\SEO\SocialShareImageEngine::resolve_hub_og_image( 'courses', $slug )['url'] ?? '' )
            : '';
        $courses_list[] = array(
            'id'            => 0,
            'slug'          => $slug,
            'title'         => (string) $sc['titleEn'],
            'title_bn'      => (string) ( $sc['titleBn'] ?? '' ),
            'faculty'       => $fac_slug_seed,
            'level'         => (int) ( $sc['level'] ?? 1 ),
            'duration'      => (int) ( $sc['durationWeeks'] ?? 4 ),
            'total_lessons' => max( 1, $lessons_sum ),
            'total_labs'    => $labs_sum,
            'desc'          => wp_trim_words( (string) ( $sc['descriptionBn'] ?? '' ), 24, '...' ),
            'thumb'         => $seed_thumb,
            'player_url'    => home_url( '/academy/?course_id=' . rawurlencode( $slug ) ),
            'detail_url'    => home_url( '/academy/?course_id=' . rawurlencode( $slug ) ),
        );
    }
}

$filtered_courses = array_values( array_filter( $courses_list, static function ( array $c ) use ( $faculty_filter, $tier_filter ): bool {
    if ( 'free' === $tier_filter ) {
        // Free scholar tracks
    }
    if ( 'all' === $faculty_filter || '' === $faculty_filter ) {
        return true;
    }
    return $c['faculty'] === $faculty_filter;
} ) );
if ( 'newest' === $sort_filter ) {
    $filtered_courses = array_reverse( $filtered_courses );
}

$active_fac_def = ( 'all' !== $faculty_filter && isset( $faculty_defs[ $faculty_filter ] ) )
    ? $faculty_defs[ $faculty_filter ]
    : null;
?>
<main id="primary" class="site-main hs-portal-shell hs-academy-archive-wrap">
    <div class="hs-portal-container">

        <header class="hs-portal-hero" style="border-top: 3px solid var(--hs-platform-academy);">
            <nav class="hs-breadcrumb" aria-label="Breadcrumb">
                <a href="<?php echo esc_url( home_url( '/' ) ); ?>">Home</a>
                <span aria-hidden="true">/</span>
                <?php if ( $active_fac_def ) : ?>
                    <a href="<?php echo esc_url( home_url( '/courses/' ) ); ?>">Academy Courses</a>
                    <span aria-hidden="true">/</span>
                    <span style="color:var(--hs-text-main);font-weight:700;"><?php echo esc_html( (string) $active_fac_def['name'] ); ?></span>
                <?php else : ?>
                    <span style="color:var(--hs-text-main);font-weight:700;">Cyber Defense Academy</span>
                <?php endif; ?>
            </nav>

            <div style="display:flex;justify-content:space-between;align-items:flex-end;flex-wrap:wrap;gap:18px;">
                <div style="max-width:760px;">
                    <span class="hs-portal-kicker hs-portal-kicker--academy">
                        🎓 Academy Catalog · <?php echo esc_html( (string) count( $courses_list ) ); ?> Courses · <?php echo esc_html( (string) count( $faculty_defs ) ); ?> Faculties
                    </span>
                    <h1 class="hs-portal-title">
                        <?php echo $active_fac_def ? esc_html( $active_fac_def['icon'] . ' ' . $active_fac_def['name'] ) : 'HackersShikkhok Cyber Academy &amp; Engineering Tracks'; ?>
                    </h1>
                    <p class="hs-portal-subtitle">
                        <?php echo $active_fac_def
                            ? esc_html( (string) $active_fac_def['desc'] )
                            : 'Bilingual curricula covering Defensive Security, WordPress Engineering, Linux/Python DevSecOps, and AI Safety with interactive diagrams, quizzes, and SHA-256 verified certificates.'; ?>
                    </p>
                </div>

                <div style="display:flex;gap:10px;flex-wrap:wrap;align-items:center;">
                    <a href="<?php echo esc_url( home_url( '/academy/' ) ); ?>" class="hs-btn-pillar hs-btn-pillar--academy">
                        Open 3-Column LMS Player
                    </a>
                    <a href="<?php echo esc_url( home_url( '/verify-certificate/' ) ); ?>" class="hs-btn-ghost">
                        Verify Certificate
                    </a>
                </div>
            </div>
            <?php
            if ( class_exists( '\\HackersShikkhok\\Theme\\Modules\\SEO\\SocialShareImageEngine' ) ) :
                $hero_sub = ( 'all' !== $faculty_filter && '' !== $faculty_filter ) ? $faculty_filter : '';
                $hero_og  = \HackersShikkhok\Theme\Modules\SEO\SocialShareImageEngine::resolve_hub_og_image( 'courses', $hero_sub );
                if ( ! empty( $hero_og['url'] ) ) :
            ?>
                <figure style="margin:16px 0 0;max-width:400px;">
                    <img src="<?php echo esc_url( (string) $hero_og['url'] ); ?>"
                         alt="<?php echo esc_attr( $active_fac_def ? (string) $active_fac_def['name'] : 'HackersShikkhok Cyber Academy & Courses Center' ); ?>"
                         width="<?php echo (int) ( $hero_og['width'] ?? 1200 ); ?>"
                         height="<?php echo (int) ( $hero_og['height'] ?? 630 ); ?>"
                         decoding="async"
                         style="width:100%;height:auto;aspect-ratio:1200/630;border-radius:14px;object-fit:cover;display:block;border:1px solid var(--hs-border-line);" />
                </figure>
            <?php
                endif;
            endif;
            ?>
        </header>

        <!-- Interactive Faculty Filter Bar (Clean /courses/faculty/{slug}/ routes) -->
        <nav aria-label="Course Faculties" class="hs-surface-card" style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:22px;padding:8px;">
            <a href="<?php echo esc_url( home_url( '/courses/' ) ); ?>"
               class="<?php echo ( 'all' === $faculty_filter || '' === $faculty_filter ) ? 'hs-btn-pillar hs-btn-pillar--academy' : 'hs-btn-ghost'; ?>"
               style="min-height:36px;padding:7px 14px;font-size:12.5px;">
                All Courses (<?php echo (int) count( $courses_list ); ?>)
            </a>
            <?php foreach ( $faculty_defs as $f_slug => $f_cfg ) :
                $is_active   = ( $faculty_filter === $f_slug );
                $faculty_url = home_url( '/courses/faculty/' . rawurlencode( $f_slug ) . '/' );
            ?>
                <a href="<?php echo esc_url( $faculty_url ); ?>"
                   class="<?php echo $is_active ? 'hs-btn-pillar hs-btn-pillar--academy' : 'hs-btn-ghost'; ?>"
                   style="min-height:36px;padding:7px 14px;font-size:12.5px;">
                    <?php echo esc_html( $f_cfg['icon'] . ' ' . $f_cfg['name'] ); ?>
                </a>
            <?php endforeach; ?>
        </nav>

        <!-- Verified Courses Grid -->
        <section aria-label="Verified Courses">
            <?php if ( empty( $filtered_courses ) ) : ?>
                <div class="hs-surface-card" style="padding:32px;text-align:center;">
                    <p style="color:var(--hs-text-muted);margin:0 0 12px;">No published courses matched this faculty filter yet.</p>
                    <a href="<?php echo esc_url( home_url( '/courses/' ) ); ?>" class="hs-btn-pillar hs-btn-pillar--academy">Show All Courses →</a>
                </div>
            <?php else : ?>
                <div class="hs-ds-grid--3">
                    <?php foreach ( $filtered_courses as $c ) :
                        $fac_name = $faculty_defs[ $c['faculty'] ]['name'] ?? ucwords( str_replace( '-', ' ', $c['faculty'] ) );
                        $fac_link = home_url( '/courses/faculty/' . rawurlencode( $c['faculty'] ) . '/' );
                    ?>
                        <article class="hs-card hs-card--standard" data-pillar="academy">
                            <?php if ( ! empty( $c['thumb'] ) ) : ?>
                                <a href="<?php echo esc_url( $c['detail_url'] ); ?>" style="display:block;border-radius:12px;overflow:hidden;margin-bottom:12px;border:1px solid var(--hs-border-line);">
                                    <img src="<?php echo esc_url( (string) $c['thumb'] ); ?>"
                                         alt="<?php echo esc_attr( $c['title'] ); ?>"
                                         width="1200" height="630"
                                         loading="lazy" decoding="async"
                                         style="width:100%;height:auto;aspect-ratio:1200/630;object-fit:cover;display:block;" />
                                </a>
                            <?php endif; ?>
                            <div class="hs-card__body">
                                <div class="hs-card__top">
                                    <a href="<?php echo esc_url( $fac_link ); ?>" class="hs-card__badge" style="color:var(--hs-platform-academy);background:var(--hs-platform-academy-soft);text-decoration:none;">
                                        <?php echo esc_html( $fac_name ); ?>
                                    </a>
                                    <span style="font-size:11px;font-family:var(--font-mono);color:var(--hs-text-muted);font-weight:700;">
                                        Lv.<?php echo (int) $c['level']; ?> · Free Scholar
                                    </span>
                                </div>

                                <h2 class="hs-card__title" style="margin-top:8px;">
                                    <a href="<?php echo esc_url( $c['detail_url'] ); ?>"><?php echo esc_html( $c['title'] ); ?></a>
                                </h2>

                                <?php if ( '' !== $c['title_bn'] ) : ?>
                                    <div style="font-size:13px;color:var(--hs-platform-academy);font-weight:600;margin-bottom:6px;line-height:1.45;">
                                        <?php echo esc_html( $c['title_bn'] ); ?>
                                    </div>
                                <?php endif; ?>

                                <p class="hs-card__excerpt"><?php echo esc_html( $c['desc'] ); ?></p>
                            </div>

                            <div class="hs-card__meta" style="padding-top:12px;border-top:1px solid var(--hs-border-line);">
                                <span style="font-size:12px;color:var(--hs-text-muted);font-family:var(--font-mono);font-variant-numeric:tabular-nums;">
                                    <?php echo (int) $c['total_lessons']; ?> Lessons · <?php echo (int) $c['total_labs']; ?> Labs · <?php echo (int) $c['duration']; ?>W
                                </span>
                                <a href="<?php echo esc_url( $c['player_url'] ); ?>" class="hs-btn-pillar hs-btn-pillar--academy" style="min-height:34px;padding:6px 12px;font-size:12px;">
                                    Launch Course →
                                </a>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>

        <?php
        if ( class_exists( '\HackersShikkhok\Theme\Modules\Monetization\AdSenseAutomationEngine' ) ) {
            \HackersShikkhok\Theme\Modules\Monetization\AdSenseAutomationEngine::render_ad_slot_guarded( 'archive_footer' );
        }
        ?>

    </div>
</main>
<?php
get_footer();
