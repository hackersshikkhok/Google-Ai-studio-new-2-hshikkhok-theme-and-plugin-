<?php
/**
 * Master Academy Courses Archive Template - HackersShikkhok
 * Supports `/courses/`, `/courses/faculty/{slug}/`, `hs_faculty` taxonomy, `?faculty=...`, `?tier=free`, `?sort=newest`
 * Adaptive Light/Dark token design, live search/difficulty filter, HMAC Certification explainer & Academy FAQs.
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
        $price    = (float) get_post_meta( $cid, '_hs_price_bdt', true );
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
            'price_bdt'     => $price,
            'total_lessons' => (int) get_post_meta( $cid, '_hs_curriculum_total_lessons', true ) ?: 4,
            'total_labs'    => (int) get_post_meta( $cid, '_hs_curriculum_total_labs', true ) ?: 1,
            'desc'          => $desc,
            'thumb'         => $cover_url,
            'player_url'    => (string) get_permalink( $cid ) . '#hs-course-player',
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
            'price_bdt'     => (float) ( $sc['priceBdt'] ?? 0 ),
            'total_lessons' => max( 1, $lessons_sum ),
            'total_labs'    => $labs_sum,
            'desc'          => wp_trim_words( (string) ( $sc['descriptionBn'] ?? '' ), 24, '...' ),
            'thumb'         => $seed_thumb,
            'player_url'    => home_url( '/courses/' . rawurlencode( $slug ) . '/' ),
            'detail_url'    => home_url( '/courses/' . rawurlencode( $slug ) . '/' ),
        );
    }
}

$filtered_courses = array_values( array_filter( $courses_list, static function ( array $c ) use ( $faculty_filter, $tier_filter ): bool {
    if ( 'free' === $tier_filter && (float) ( $c['price_bdt'] ?? 0 ) > 0 ) {
        return false;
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

$academy_faqs = class_exists( '\HackersShikkhok\Theme\Modules\LMS\VerifiedCoursesSeed' )
    ? \HackersShikkhok\Theme\Modules\LMS\VerifiedCoursesSeed::get_academy_hub_faqs()
    : array();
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
                    <div class="hs-legal-kicker" style="color:var(--hs-platform-academy);">
                        Academy Catalog · <span class="hs-tabular"><?php echo esc_html( (string) count( $courses_list ) ); ?></span> Courses · <span class="hs-tabular"><?php echo esc_html( (string) count( $faculty_defs ) ); ?></span> Engineering Faculties
                    </div>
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
                    <a href="<?php echo esc_url( home_url( '/academy/' ) ); ?>" rel="nofollow" class="hs-btn-pillar hs-btn-pillar--academy">
                        Open 3-Column LMS Player
                    </a>
                    <a href="<?php echo esc_url( home_url( '/verify-certificate/' ) ); ?>" class="hs-btn-ghost">
                        Verify Certificate
                    </a>
                </div>
            </div>
        </header>

        <!-- Faculty Links & Live Level/Keyword Filter Bar -->
        <section class="hs-surface-card" style="margin-bottom:22px;padding:14px 16px;" aria-label="Course Filters">
            <nav aria-label="Course Faculties" style="display:flex;gap:8px;flex-wrap:wrap;padding-bottom:12px;border-bottom:1px solid var(--hs-border-line);">
                <a href="<?php echo esc_url( home_url( '/courses/' ) ); ?>"
                   class="<?php echo ( 'all' === $faculty_filter || '' === $faculty_filter ) ? 'hs-btn-pillar hs-btn-pillar--academy' : 'hs-btn-ghost'; ?>"
                   style="min-height:36px;padding:6px 14px;font-size:12.5px;">
                    All Courses (<?php echo (int) count( $courses_list ); ?>)
                </a>
                <?php foreach ( $faculty_defs as $f_slug => $f_cfg ) :
                    $is_active   = ( $faculty_filter === $f_slug );
                    $faculty_url = home_url( '/courses/faculty/' . rawurlencode( $f_slug ) . '/' );
                ?>
                    <a href="<?php echo esc_url( $faculty_url ); ?>"
                       class="<?php echo $is_active ? 'hs-btn-pillar hs-btn-pillar--academy' : 'hs-btn-ghost'; ?>"
                       style="min-height:36px;padding:6px 14px;font-size:12.5px;">
                        <?php echo esc_html( $f_cfg['icon'] . ' ' . $f_cfg['name'] ); ?>
                    </a>
                <?php endforeach; ?>
            </nav>

            <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;padding-top:12px;">
                <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;" role="group" aria-label="Filter by Difficulty Level">
                    <button type="button" class="hs-btn-ghost hs-course-lvl-btn is-active" data-level="all" style="min-height:34px;padding:5px 12px;font-size:12px;border-color:var(--hs-platform-academy);color:var(--hs-platform-academy);">All Levels</button>
                    <button type="button" class="hs-btn-ghost hs-course-lvl-btn" data-level="1" style="min-height:34px;padding:5px 12px;font-size:12px;">Level 1 Foundation</button>
                    <button type="button" class="hs-btn-ghost hs-course-lvl-btn" data-level="2+" style="min-height:34px;padding:5px 12px;font-size:12px;">Level 2+ Pro</button>
                    <span id="hs-course-match-count" class="hs-tabular" style="font-size:12px;color:var(--hs-text-muted);font-family:var(--font-mono);margin-left:4px;">
                        <?php echo (int) count( $filtered_courses ); ?> shown
                    </span>
                </div>

                <div style="display:flex;align-items:center;gap:8px;flex:1 1 240px;max-width:340px;">
                    <label for="hs-course-archive-search" class="screen-reader-text">Search courses</label>
                    <input type="search"
                           id="hs-course-archive-search"
                           placeholder="Search courses, Docker, OWASP, Python..."
                           style="width:100%;min-height:38px;padding:7px 12px;border-radius:9px;border:1px solid var(--hs-border-line);background:var(--hs-bg-elevated);color:var(--hs-text-main);font-size:13px;" />
                </div>
            </div>
        </section>

        <!-- Verified Courses Grid -->
        <section aria-label="Verified Courses">
            <?php if ( empty( $filtered_courses ) ) : ?>
                <div class="hs-surface-card" style="padding:32px;text-align:center;">
                    <p style="color:var(--hs-text-muted);margin:0 0 12px;">No published courses matched this faculty filter yet.</p>
                    <a href="<?php echo esc_url( home_url( '/courses/' ) ); ?>" class="hs-btn-pillar hs-btn-pillar--academy">Show All Courses →</a>
                </div>
            <?php else : ?>
                <div class="hs-ds-grid--3" id="hs-course-archive-grid">
                    <?php foreach ( $filtered_courses as $c ) :
                        $fac_name   = $faculty_defs[ $c['faculty'] ]['name'] ?? ucwords( str_replace( '-', ' ', $c['faculty'] ) );
                        $fac_link   = home_url( '/courses/faculty/' . rawurlencode( $c['faculty'] ) . '/' );
                        $search_str = strtolower( $c['title'] . ' ' . $c['title_bn'] . ' ' . $fac_name . ' ' . $c['desc'] );
                    ?>
                        <article class="hs-card hs-card--standard hs-archive-course-item"
                                 data-pillar="academy"
                                 data-level="<?php echo (int) $c['level']; ?>"
                                 data-search="<?php echo esc_attr( $search_str ); ?>">
                            <?php if ( ! empty( $c['thumb'] ) ) : ?>
                                <a href="<?php echo esc_url( $c['detail_url'] ); ?>" style="display:block;border-radius:12px;overflow:hidden;margin-bottom:4px;border:1px solid var(--hs-border-line);">
                                    <img src="<?php echo esc_url( (string) $c['thumb'] ); ?>"
                                         alt="<?php echo esc_attr( $c['title'] ); ?>"
                                         width="1200" height="630"
                                         loading="lazy" decoding="async"
                                         style="width:100%;height:auto;aspect-ratio:1200/630;object-fit:cover;display:block;" />
                                </a>
                            <?php endif; ?>
                            <div class="hs-card__body">
                                <div class="hs-meta-inline-row">
                                    <a href="<?php echo esc_url( $fac_link ); ?>" style="color:var(--hs-platform-academy);font-weight:800;text-decoration:none;">
                                        <?php echo esc_html( $fac_name ); ?>
                                    </a>
                                    <span class="hs-tabular" style="font-weight:700;">
                                        Lv.<?php echo (int) $c['level']; ?> · <?php echo ( (float) $c['price_bdt'] > 0 ) ? 'BDT ' . esc_html( number_format( (float) $c['price_bdt'], 0 ) ) : 'Free Track'; ?>
                                    </span>
                                </div>

                                <h2 class="hs-card__title" style="margin-top:8px;">
                                    <a href="<?php echo esc_url( $c['detail_url'] ); ?>"><?php echo esc_html( $c['title'] ); ?></a>
                                </h2>

                                <?php if ( '' !== $c['title_bn'] ) : ?>
                                    <div style="font-size:13px;color:var(--hs-platform-academy);font-weight:600;margin:4px 0 6px;line-height:1.45;">
                                        <?php echo esc_html( $c['title_bn'] ); ?>
                                    </div>
                                <?php endif; ?>

                                <p class="hs-card__excerpt"><?php echo esc_html( $c['desc'] ); ?></p>
                            </div>

                            <div class="hs-card__foot">
                                <span class="hs-tabular">
                                    <?php echo (int) $c['total_lessons']; ?> Lessons · <?php echo (int) $c['total_labs']; ?> Labs · <?php echo (int) $c['duration']; ?>W
                                </span>
                                <a href="<?php echo esc_url( $c['player_url'] ); ?>" class="hs-btn-pillar hs-btn-pillar--academy" style="min-height:34px;padding:6px 12px;font-size:12px;">
                                    Start Course →
                                </a>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
                <div id="hs-course-filter-empty" class="hs-surface-card" style="display:none;padding:28px;text-align:center;margin-top:16px;">
                    <p style="margin:0 0 10px;color:var(--hs-text-muted);">No matching courses found for that search query.</p>
                    <button type="button" id="hs-course-reset-btn" class="hs-btn-ghost">Reset Filters</button>
                </div>
            <?php endif; ?>
        </section>

        <!-- How Certification & Sandboxed Labs Work (E-E-A-T Explainer) -->
        <section class="hs-surface-card" style="margin-top:26px;" aria-label="How Certification Works">
            <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;margin-bottom:16px;">
                <div>
                    <div class="hs-legal-kicker" style="color:var(--hs-platform-academy);">Credential Standards</div>
                    <h2 style="margin:0;font-size:1.25rem;font-weight:800;color:var(--hs-text-main);">How Sandboxed Labs &amp; HMAC Certification Work</h2>
                </div>
                <a href="<?php echo esc_url( home_url( '/verify-certificate/' ) ); ?>" class="hs-btn-ghost">Open Certificate Verifier →</a>
            </div>
            <div class="hs-ds-grid--3">
                <div class="hs-surface-sub">
                    <div class="hs-tabular" style="font-size:12px;font-weight:800;color:var(--hs-platform-academy);margin-bottom:4px;">01 · Complete Curriculum</div>
                    <h3 style="margin:0 0 6px;font-size:14.5px;font-weight:800;color:var(--hs-text-main);">Written Guides &amp; Vector Flows</h3>
                    <p style="margin:0;font-size:13px;line-height:1.6;color:var(--hs-text-muted);">Study bilingual lessons directly in your browser with copyable commands and SVG security diagrams.</p>
                </div>
                <div class="hs-surface-sub">
                    <div class="hs-tabular" style="font-size:12px;font-weight:800;color:var(--hs-platform-academy);margin-bottom:4px;">02 · Pass Lab &amp; Quiz</div>
                    <h3 style="margin:0 0 6px;font-size:14.5px;font-weight:800;color:var(--hs-text-main);">Server-Graded Assessment (70%+)</h3>
                    <p style="margin:0;font-size:13px;line-height:1.6;color:var(--hs-text-muted);">Validate practical understanding in the interactive sandbox terminal and pass the course quiz to unlock Scholar XP.</p>
                </div>
                <div class="hs-surface-sub">
                    <div class="hs-tabular" style="font-size:12px;font-weight:800;color:var(--hs-platform-academy);margin-bottom:4px;">03 · Verify Anywhere</div>
                    <h3 style="margin:0 0 6px;font-size:14.5px;font-weight:800;color:var(--hs-text-main);">HMAC-SHA256 Public Ledger</h3>
                    <p style="margin:0;font-size:13px;line-height:1.6;color:var(--hs-text-muted);">Completed tracks issue a unique signed credential ID verifiable publicly by employers without exposing private data.</p>
                </div>
            </div>
        </section>

        <?php if ( ! empty( $academy_faqs ) ) : ?>
            <section class="hs-surface-card" style="margin-top:22px;" aria-label="Academy Frequently Asked Questions">
                <h2 style="margin:0 0 14px;font-size:1.2rem;font-weight:800;color:var(--hs-text-main);">Academy &amp; Certificate FAQ</h2>
                <div style="display:flex;flex-direction:column;gap:10px;">
                    <?php foreach ( $academy_faqs as $idx => $faq ) : ?>
                        <details class="hs-course-faq-item" <?php echo 0 === $idx ? 'open' : ''; ?>>
                            <summary><?php echo esc_html( $faq['q'] ); ?></summary>
                            <p><?php echo esc_html( $faq['a'] ); ?></p>
                        </details>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endif; ?>

        <?php
        if ( class_exists( '\HackersShikkhok\Theme\Modules\Monetization\AdSenseAutomationEngine' ) ) {
            \HackersShikkhok\Theme\Modules\Monetization\AdSenseAutomationEngine::render_ad_slot_guarded( 'archive_footer' );
        }
        ?>

    </div>
</main>
<script>
(function() {
    'use strict';
    const searchInput = document.getElementById('hs-course-archive-search');
    const levelBtns   = document.querySelectorAll('.hs-course-lvl-btn');
    const items       = document.querySelectorAll('.hs-archive-course-item');
    const countEl     = document.getElementById('hs-course-match-count');
    const emptyEl     = document.getElementById('hs-course-filter-empty');
    const resetBtn    = document.getElementById('hs-course-reset-btn');
    let activeLevel   = 'all';

    function applyFilter() {
        const q = (searchInput ? searchInput.value : '').trim().toLowerCase();
        let visible = 0;
        items.forEach(function(card) {
            const lvl = parseInt(card.getAttribute('data-level') || '1', 10);
            const txt = card.getAttribute('data-search') || '';
            let ok = true;
            if (activeLevel === '1' && lvl !== 1) ok = false;
            if (activeLevel === '2+' && lvl < 2) ok = false;
            if (q && !txt.includes(q)) ok = false;
            card.style.display = ok ? '' : 'none';
            if (ok) visible++;
        });
        if (countEl) countEl.textContent = visible + ' shown';
        if (emptyEl) emptyEl.style.display = visible === 0 ? 'block' : 'none';
    }

    levelBtns.forEach(function(btn) {
        btn.addEventListener('click', function() {
            activeLevel = btn.getAttribute('data-level') || 'all';
            levelBtns.forEach(function(b) {
                b.classList.remove('is-active');
                b.style.borderColor = '';
                b.style.color = '';
            });
            btn.classList.add('is-active');
            btn.style.borderColor = 'var(--hs-platform-academy)';
            btn.style.color = 'var(--hs-platform-academy)';
            applyFilter();
        });
    });

    if (searchInput) {
        searchInput.addEventListener('input', applyFilter);
    }
    if (resetBtn) {
        resetBtn.addEventListener('click', function() {
            activeLevel = 'all';
            if (searchInput) searchInput.value = '';
            if (levelBtns[0]) levelBtns[0].click();
            else applyFilter();
        });
    }
})();
</script>
<?php
get_footer();
