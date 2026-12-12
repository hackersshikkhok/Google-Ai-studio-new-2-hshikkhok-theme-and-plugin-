<?php
/**
 * Master Single Course Template - HackersShikkhok
 * CPT: hs_course
 * Full Curriculum, Outcomes, Dynamic Diagram, Practice Quiz, Terminal/CTF Lab, Certificate Explainer, Related Courses & FAQs.
 */
declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

get_header();

global $wpdb;
$course_id        = get_the_ID();
$course_slug      = (string) ( get_post_meta( $course_id, '_hs_course_slug_id', true ) ?: ( get_post_field( 'post_name', $course_id ) ?: 'course' ) );
$title            = get_the_title( $course_id ) ?: 'Advanced Cybersecurity & Defensive Principles';
$title_bn         = (string) get_post_meta( $course_id, '_hs_title_bn', true );
$category         = sanitize_key( (string) ( get_post_meta( $course_id, '_hs_category_id', true ) ?: 'cyber-defense' ) );
$level            = (int) get_post_meta( $course_id, '_hs_level', true ) ?: 1;
$duration         = (int) get_post_meta( $course_id, '_hs_duration_weeks', true ) ?: 6;
$lessons_count    = (int) get_post_meta( $course_id, '_hs_curriculum_total_lessons', true ) ?: 6;
$labs_count       = (int) get_post_meta( $course_id, '_hs_curriculum_total_labs', true ) ?: 2;
$price_bdt        = (float) get_post_meta( $course_id, '_hs_price_bdt', true );
$course_video_url = trim( (string) get_post_meta( $course_id, '_hs_course_video_url', true ) );
$author_id        = (int) get_post_field( 'post_author', $course_id );
$author_name      = get_the_author_meta( 'display_name', $author_id ) ?: 'HackersShikkhok Faculty';
$author_bio       = get_the_author_meta( 'description', $author_id ) ?: 'Cybersecurity Architect & Defensive Engineering Instructor';
$author_url       = get_author_posts_url( $author_id );
$faculty_url      = home_url( '/courses/faculty/' . rawurlencode( $category ) . '/' );

$current_user_id = get_current_user_id();
$is_logged_in    = is_user_logged_in();
$rest_nonce      = wp_create_nonce( 'wp_rest' );
$rest_base       = esc_url_raw( rest_url( 'hackersshikkhok/v1' ) );
$login_url       = wp_login_url( get_permalink( $course_id ) ?: home_url( '/academy/' ) );

$modules  = array();
$raw_mods = get_post_meta( $course_id, '_hs_modules_json', true );
if ( ! empty( $raw_mods ) ) {
    $decoded = json_decode( (string) $raw_mods, true );
    if ( is_array( $decoded ) ) {
        $modules = $decoded;
    }
}
$seed_course = class_exists( '\HackersShikkhok\Theme\Modules\LMS\VerifiedCoursesSeed' )
    ? \HackersShikkhok\Theme\Modules\LMS\VerifiedCoursesSeed::get_course_by_slug( $course_slug )
    : null;

if ( empty( $modules ) && class_exists( '\HackersShikkhok\Theme\Modules\LMS\Course_Manager' ) ) {
    $cm_course = \HackersShikkhok\Theme\Modules\LMS\Course_Manager::get_course_by_slug( $course_slug );
    if ( $cm_course && ! empty( $cm_course['curriculum'] ) ) {
        foreach ( $cm_course['curriculum'] as $m_idx => $cm ) {
            $modules[] = array(
                'moduleNumber'  => $m_idx + 1,
                'moduleTitleEn' => $cm['title'] ?? 'Module ' . ( $m_idx + 1 ),
                'lessons'       => array_map( static fn( $l ) => array(
                    'id'         => (string) ( $l['slug'] ?? $l['id'] ),
                    'titleEn'    => (string) ( $l['title'] ?? 'Lesson' ),
                    'duration'   => ( (int) ( $l['duration_mins'] ?? 15 ) ) . 'm',
                    'type'       => ! empty( $l['svg_diagram_key'] ) ? 'Lab' : 'Video',
                    'diagramKey' => (string) ( $l['svg_diagram_key'] ?? '' ),
                ), (array) ( $cm['lessons'] ?? array() ) ),
            );
        }
    }
}
if ( empty( $modules ) && is_array( $seed_course ) && ! empty( $seed_course['modules'] ) ) {
    $modules = (array) $seed_course['modules'];
}
if ( empty( $modules ) ) {
    $modules = array(
        array(
            'moduleNumber'  => 1,
            'moduleTitleEn' => 'Module 1: Security Foundations & Architecture',
            'lessons'       => array(
                array( 'id' => 'm1_l1', 'titleEn' => '1.1 Core Threat Modeling & Defensive Principles', 'duration' => '14m', 'type' => 'Reading', 'diagramKey' => 'network_dmz_defense' ),
                array( 'id' => 'm1_l2', 'titleEn' => '1.2 Sandboxed Linux Terminal & Reconnaissance', 'duration' => '18m', 'type' => 'Lab', 'diagramKey' => 'sqli_prevention' ),
            ),
        ),
        array(
            'moduleNumber'  => 2,
            'moduleTitleEn' => 'Module 2: OWASP Mitigations & CTF Verification',
            'lessons'       => array(
                array( 'id' => 'm2_l1', 'titleEn' => '2.1 Parameterized Queries & Zero-Trust Auth', 'duration' => '22m', 'type' => 'Reading', 'diagramKey' => 'jwt_auth_flow' ),
                array( 'id' => 'm2_l2', 'titleEn' => '2.2 Practical CTF Lab: Capture Root Token', 'duration' => '25m', 'type' => 'CTF Lab', 'diagramKey' => 'xss_defense' ),
            ),
        ),
    );
}

// Resolve course-specific SVG diagram dynamically from modules or faculty fallback
$faculty_diagram_map = array(
    'cyber-defense'       => 'sqli_prevention',
    'fullstack-wordpress' => 'xss_defense',
    'python-automation'   => 'network_dmz_defense',
    'ai-systems'          => 'jwt_auth_flow',
);
$active_diag_key = '';
foreach ( $modules as $m ) {
    foreach ( (array) ( $m['lessons'] ?? array() ) as $les ) {
        if ( ! empty( $les['diagramKey'] ) ) {
            $active_diag_key = sanitize_key( (string) $les['diagramKey'] );
            break 2;
        }
    }
}
if ( '' === $active_diag_key ) {
    $active_diag_key = $faculty_diagram_map[ $category ] ?? 'sqli_prevention';
}

// Load per-course quizzes
$quizzes      = array();
$raw_quizzes  = get_post_meta( $course_id, '_hs_quizzes_json', true );
if ( ! empty( $raw_quizzes ) ) {
    $q_decoded = json_decode( (string) $raw_quizzes, true );
    if ( is_array( $q_decoded ) ) {
        $quizzes = $q_decoded;
    }
}
if ( empty( $quizzes ) && is_array( $seed_course ) && ! empty( $seed_course['quizzes'] ) ) {
    $quizzes = (array) $seed_course['quizzes'];
}
if ( empty( $quizzes ) ) {
    $quizzes = array(
        array(
            'id'       => 'q1',
            'question' => 'Which comparison function mitigates timing side-channel attacks during HMAC validation?',
            'options'  => array( '$a == $b', 'hash_equals($a, $b)', 'strcmp($a, $b)', 'md5($a) === md5($b)' ),
        ),
        array(
            'id'       => 'q2',
            'question' => 'What is required for every protected state-changing REST API endpoint?',
            'options'  => array( 'Hidden UI button only', 'Referrer check only', 'Authentication + object-level ownership & nonce checks', 'Client-side validation only' ),
        ),
    );
}

$course_ctx = array(
    'slug'          => $course_slug,
    'categoryId'    => $category,
    'titleEn'       => $title,
    'total_lessons' => $lessons_count,
    'duration'      => $duration,
);
$course_outcomes = class_exists( '\HackersShikkhok\Theme\Modules\LMS\VerifiedCoursesSeed' )
    ? \HackersShikkhok\Theme\Modules\LMS\VerifiedCoursesSeed::get_course_outcomes( $course_ctx )
    : array();
$course_faqs = class_exists( '\HackersShikkhok\Theme\Modules\LMS\VerifiedCoursesSeed' )
    ? \HackersShikkhok\Theme\Modules\LMS\VerifiedCoursesSeed::get_course_faqs( $course_ctx )
    : array();

$is_enrolled       = false;
$completed_lessons = array();
$overall_percent   = 0;
if ( $is_logged_in ) {
    $enrolled_meta = get_user_meta( $current_user_id, '_hs_enrolled_courses', true );
    if ( is_array( $enrolled_meta ) && in_array( $course_id, array_map( 'intval', $enrolled_meta ), true ) ) {
        $is_enrolled = true;
    }
    $prog_table = $wpdb->prefix . 'hs_courses_progress';
    if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $prog_table ) ) === $prog_table ) {
        $row = $wpdb->get_row( $wpdb->prepare( "SELECT completed_lessons, overall_percent FROM {$prog_table} WHERE user_id = %d AND course_id = %d LIMIT 1", $current_user_id, $course_id ), ARRAY_A );
        if ( $row ) {
            $is_enrolled = true;
            $dec         = json_decode( (string) $row['completed_lessons'], true );
            if ( is_array( $dec ) ) {
                $completed_lessons = $dec;
            }
            $overall_percent = (int) $row['overall_percent'];
        }
    }
}

// Related faculty courses (same faculty preferred, fallback recent courses)
$related_courses = get_posts( array(
    'post_type'      => 'hs_course',
    'post_status'    => 'publish',
    'posts_per_page' => 3,
    'post__not_in'   => array( (int) $course_id ),
    'meta_key'       => '_hs_category_id',
    'meta_value'     => $category,
    'no_found_rows'  => true,
) );
if ( count( $related_courses ) < 2 ) {
    $related_courses = get_posts( array(
        'post_type'      => 'hs_course',
        'post_status'    => 'publish',
        'posts_per_page' => 3,
        'post__not_in'   => array( (int) $course_id ),
        'no_found_rows'  => true,
    ) );
}
?>

<style>
.hs-course-workspace-grid {
    display: grid;
    grid-template-columns: minmax(0, 1fr) 430px;
    gap: 24px;
    align-items: start;
}
@media (max-width: 1023px) {
    .hs-course-workspace-grid {
        grid-template-columns: minmax(0, 1fr) !important;
    }
}
</style>

<main id="primary" class="hs-portal-shell hs-single-course-page">
    <div class="hs-portal-container" style="max-width:1300px;">

        <nav class="hs-breadcrumb" aria-label="Breadcrumb">
            <a href="<?php echo esc_url( home_url( '/' ) ); ?>">Home</a>
            <span aria-hidden="true">/</span>
            <a href="<?php echo esc_url( home_url( '/courses/' ) ); ?>">Academy Courses</a>
            <span aria-hidden="true">/</span>
            <a href="<?php echo esc_url( $faculty_url ); ?>"><?php echo esc_html( ucwords( str_replace( '-', ' ', $category ) ) ); ?></a>
            <span aria-hidden="true">/</span>
            <span style="color:var(--hs-text-main);font-weight:700;"><?php echo esc_html( $title ); ?></span>
        </nav>

        <!-- Course Hero Card -->
        <header class="hs-portal-hero" style="border-top:3px solid var(--hs-platform-academy);">
            <div style="display:flex;justify-content:space-between;align-items:flex-start;flex-wrap:wrap;gap:22px;">
                <div style="max-width:780px;">
                    <div style="display:flex;align-items:center;gap:8px;margin-bottom:8px;flex-wrap:wrap;font-size:12px;font-family:var(--font-mono);">
                        <a href="<?php echo esc_url( $faculty_url ); ?>" style="color:var(--hs-platform-academy);font-weight:800;text-decoration:none;text-transform:uppercase;letter-spacing:0.04em;">
                            <?php echo esc_html( str_replace( '-', ' ', $category ) ); ?>
                        </a>
                        <span aria-hidden="true" style="color:var(--hs-text-muted);">·</span>
                        <span style="font-weight:700;color:var(--hs-text-main);">Level <?php echo esc_html( (string) $level ); ?></span>
                        <span aria-hidden="true" style="color:var(--hs-text-muted);">·</span>
                        <span style="color:var(--hs-platform-tools);font-weight:700;">
                            <?php echo $price_bdt > 0 ? esc_html( 'BDT ' . number_format( $price_bdt, 0 ) ) : 'Free Access · Certificate Eligible'; ?>
                        </span>
                    </div>

                    <h1 class="hs-portal-title"><?php echo esc_html( $title ); ?></h1>
                    <?php if ( '' !== $title_bn ) : ?>
                        <div style="font-size:15px;font-weight:700;color:var(--hs-platform-academy);margin:0 0 8px;">
                            <?php echo esc_html( $title_bn ); ?>
                        </div>
                    <?php endif; ?>
                    <p class="hs-portal-subtitle" style="margin-bottom:16px;">
                        <?php echo esc_html( get_the_excerpt() ?: 'Hands-on cybersecurity and engineering course featuring structured modules, sandboxed terminal labs, quizzes, and HMAC-verified certification.' ); ?>
                    </p>

                    <div class="hs-tabular" style="display:flex;align-items:center;gap:16px;flex-wrap:wrap;font-size:13px;color:var(--hs-text-main);font-family:var(--font-mono);">
                        <span>⏱️ <?php echo (int) $duration; ?> Weeks</span>
                        <span>📚 <?php echo (int) $lessons_count; ?> Lessons</span>
                        <span>🧪 <?php echo (int) $labs_count; ?> Labs</span>
                        <span>📊 Progress: <strong id="hs-hero-prog-pct" style="color:var(--hs-platform-academy);"><?php echo (int) $overall_percent; ?>%</strong></span>
                    </div>
                </div>

                <!-- Right Enrollment Card -->
                <div class="hs-surface-sub" style="min-width:250px;flex:0 1 300px;text-align:center;padding:20px;border-radius:14px;">
                    <div style="font-size:11px;color:var(--hs-text-muted);text-transform:uppercase;font-weight:700;margin-bottom:4px;font-family:var(--font-mono);">Completion Credential</div>
                    <div class="hs-tabular" style="font-size:1.45rem;font-weight:900;color:var(--hs-platform-academy);font-family:var(--font-mono);margin-bottom:4px;">+500 Scholar XP</div>
                    <div style="font-size:12px;color:var(--hs-platform-tools);font-weight:700;margin-bottom:14px;">HMAC Certificate at 100% + Quiz</div>

                    <?php if ( $is_logged_in ) : ?>
                        <button type="button" id="hs-enroll-btn" data-enrolled="<?php echo $is_enrolled ? '1' : '0'; ?>"
                                class="hs-btn-pillar hs-btn-pillar--academy"
                                style="width:100%;<?php echo $is_enrolled ? 'background:#10b981;' : ''; ?>">
                            <?php echo $is_enrolled ? '✓ Enrolled in Course' : '🚀 Enroll & Track Progress'; ?>
                        </button>
                    <?php else : ?>
                        <a href="<?php echo esc_url( $login_url ); ?>" class="hs-btn-pillar hs-btn-pillar--academy" style="width:100%;box-sizing:border-box;">
                            Sign In to Enroll →
                        </a>
                    <?php endif; ?>

                    <a href="<?php echo esc_url( home_url( '/academy/' ) ); ?>"
                       rel="nofollow"
                       style="display:block;margin-top:10px;color:var(--hs-platform-academy);font-size:12px;font-weight:700;text-decoration:none;">
                        Open Full 3-Column LMS Player ↗
                    </a>
                </div>
            </div>
        </header>

        <?php
        $course_cover_url = (string) ( get_the_post_thumbnail_url( $course_id, 'large' ) ?: '' );
        $course_cover_w   = 1200;
        $course_cover_h   = 630;
        if ( '' === $course_cover_url && class_exists( '\\HackersShikkhok\\Theme\\Modules\\SEO\\SocialShareImageEngine' ) ) {
            $c_og = \HackersShikkhok\Theme\Modules\SEO\SocialShareImageEngine::resolve_post_og_image( (int) $course_id );
            if ( ! empty( $c_og['url'] ) ) {
                $course_cover_url = (string) $c_og['url'];
                $course_cover_w   = (int) ( $c_og['width'] ?? 1200 );
                $course_cover_h   = (int) ( $c_og['height'] ?? 630 );
            }
        }
        if ( '' !== $course_cover_url ) :
        ?>
            <figure class="hs-featured-media-frame" style="margin:0 0 22px;border-radius:14px;overflow:hidden;border:1px solid var(--hs-border-line);max-width:680px;">
                <img src="<?php echo esc_url( $course_cover_url ); ?>"
                     alt="<?php echo esc_attr( $title . ' — HackersShikkhok Cybersecurity Academy Course' ); ?>"
                     width="<?php echo $course_cover_w; ?>"
                     height="<?php echo $course_cover_h; ?>"
                     fetchpriority="high" decoding="async"
                     style="width:100%;height:auto;aspect-ratio:1200/630;object-fit:cover;display:block;" />
            </figure>
        <?php endif; ?>

        <?php if ( ! empty( $course_outcomes ) ) : ?>
            <section class="hs-surface-card" style="margin-bottom:22px;" aria-label="What You Will Learn">
                <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;margin-bottom:12px;">
                    <h2 style="margin:0;font-size:1.12rem;font-weight:800;color:var(--hs-text-main);">What You Will Build &amp; Verify</h2>
                    <span style="font-size:11.5px;color:var(--hs-text-muted);font-family:var(--font-mono);">Practical Outcomes</span>
                </div>
                <ul class="hs-course-outcomes-list">
                    <?php foreach ( $course_outcomes as $outcome ) : ?>
                        <li>✓ <?php echo esc_html( $outcome ); ?></li>
                    <?php endforeach; ?>
                </ul>
            </section>
        <?php endif; ?>

        <!-- Mobile-First Stage Switcher Tabs (Visible on <1024px) -->
        <div class="hs-lms-mobile-tabs" role="tablist" aria-label="Course Workspace Views">
            <button type="button" class="hs-lms-tab-btn is-active" role="tab" aria-selected="true" data-course-pane="syllabus">📚 Curriculum &amp; Quiz</button>
            <button type="button" class="hs-lms-tab-btn" role="tab" aria-selected="false" data-course-pane="lab">💻 Lab Terminal &amp; CTF</button>
            <button type="button" class="hs-lms-tab-btn" role="tab" aria-selected="false" data-course-pane="arch">🛡️ Diagram &amp; Assignment</button>
        </div>

        <!-- Architecture Diagram Pane -->
        <section class="hs-surface-card hs-lms-pane is-mobile-hidden" data-pane-group="arch" style="margin-bottom:24px;">
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:14px;flex-wrap:wrap;gap:10px;">
                <h2 style="color:var(--hs-text-main);font-size:1.1rem;font-weight:800;margin:0;">🛡️ Defensive Execution Architecture Flow</h2>
                <span style="font-size:11.5px;color:var(--hs-platform-academy);font-family:var(--font-mono);font-weight:700;">Schematic: <?php echo esc_html( str_replace( '_', ' ', $active_diag_key ) ); ?></span>
            </div>
            <div class="hs-code-surface" style="padding:14px;overflow-x:auto;">
                <?php echo class_exists( '\HackersShikkhok\Theme\Modules\LMS\SVG_Annotator' )
                    ? \HackersShikkhok\Theme\Modules\LMS\SVG_Annotator::render_diagram( $active_diag_key )
                    : '<p style="margin:0;">Interactive SVG workflow enabled in Academy Player.</p>'; ?>
            </div>
        </section>

        <!-- Two Columns: Syllabus, Practice Quiz, Instructor & Assignment (Left) + Sandbox Terminal & CTF & Certificate Info (Right) -->
        <div class="hs-course-workspace-grid">

            <!-- LEFT: Dynamic Syllabus, Practice Quiz, Instructor & Assignment -->
            <div style="display:flex;flex-direction:column;gap:22px;">
                <section class="hs-surface-card hs-lms-pane" data-pane-group="syllabus">
                    <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;margin-bottom:18px;">
                        <h2 style="color:var(--hs-text-main);font-size:1.2rem;font-weight:800;margin:0;">📚 Course Curriculum</h2>
                        <span id="hs-syllabus-prog-pill" class="hs-tabular"
                              style="color:var(--hs-platform-academy);font-size:12.5px;font-weight:800;font-family:var(--font-mono);">
                            <?php echo (int) $overall_percent; ?>% Completed
                        </span>
                    </div>

                    <?php
                    $course_vid_html = ( '' !== $course_video_url && class_exists( '\HackersShikkhok\Theme\Modules\LMS\VerifiedCoursesSeed' ) )
                        ? \HackersShikkhok\Theme\Modules\LMS\VerifiedCoursesSeed::resolve_video_embed_html( $course_video_url, $title )
                        : '';
                    if ( '' !== $course_vid_html ) :
                        echo $course_vid_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
                    endif;
                    ?>

                    <?php foreach ( $modules as $m_idx => $mod ) :
                        $m_title     = (string) ( $mod['moduleTitleEn'] ?? ( $mod['moduleTitleBn'] ?? ( 'Module ' . ( $m_idx + 1 ) ) ) );
                        $mod_lessons = (array) ( $mod['lessons'] ?? array() );
                    ?>
                        <div style="border:1px solid var(--hs-border-line);border-radius:12px;margin-bottom:14px;overflow:hidden;">
                            <div style="padding:12px 16px;background:var(--hs-bg-elevated);display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap;">
                                <strong style="color:var(--hs-text-main);font-size:14px;"><?php echo esc_html( $m_title ); ?></strong>
                                <span class="hs-tabular" style="font-size:12px;color:var(--hs-platform-academy);font-family:var(--font-mono);font-weight:700;"><?php echo count( $mod_lessons ); ?> Lessons</span>
                            </div>
                            <div style="padding:12px 14px;background:var(--hs-card-bg);display:flex;flex-direction:column;gap:10px;">
                                <?php foreach ( $mod_lessons as $l_idx => $les ) :
                                    $lid        = (string) ( $les['id'] ?? ( 'm' . ( $m_idx + 1 ) . '_l' . ( $l_idx + 1 ) ) );
                                    $ltitle     = (string) ( $les['titleEn'] ?? ( $les['titleBn'] ?? 'Lesson' ) );
                                    $ltype      = (string) ( $les['type'] ?? 'Reading' );
                                    $ldur       = (string) ( $les['duration'] ?? '15m' );
                                    $lmd_raw    = (string) ( $les['contentMarkdownEn'] ?? ( $les['contentMarkdownBn'] ?? '' ) );
                                    $lvid_url   = trim( (string) ( $les['videoUrl'] ?? '' ) );
                                    $is_done    = in_array( $lid, $completed_lessons, true );
                                    $is_first   = ( 0 === $m_idx && 0 === $l_idx );
                                    $lbody_html = ( '' !== $lmd_raw && class_exists( '\HackersShikkhok\Theme\Modules\LMS\VerifiedCoursesSeed' ) )
                                        ? \HackersShikkhok\Theme\Modules\LMS\VerifiedCoursesSeed::render_markdown_safe( $lmd_raw )
                                        : '<p style="margin:0;color:var(--hs-text-muted);">Open the full 3-column LMS player to run this chapter lab.</p>';
                                    $lvid_html = ( '' !== $lvid_url && class_exists( '\HackersShikkhok\Theme\Modules\LMS\VerifiedCoursesSeed' ) )
                                        ? \HackersShikkhok\Theme\Modules\LMS\VerifiedCoursesSeed::resolve_video_embed_html( $lvid_url, $ltitle )
                                        : '';
                                ?>
                                    <details class="hs-inline-lesson-item" <?php echo $is_first ? 'open' : ''; ?>>
                                        <summary class="hs-inline-lesson-summary">
                                            <div style="min-width:0;">
                                                <div style="color:var(--hs-text-main);font-weight:700;font-size:13.5px;line-height:1.4;"><?php echo esc_html( $ltitle ); ?></div>
                                                <div class="hs-tabular" style="color:var(--hs-text-muted);font-size:11.5px;font-family:var(--font-mono);margin-top:2px;">
                                                    <?php echo esc_html( ucfirst( strtolower( $ltype ) ) . ' · ' . $ldur ); ?>
                                                </div>
                                            </div>
                                            <div style="display:flex;align-items:center;gap:8px;flex-shrink:0;">
                                                <?php if ( $is_logged_in ) : ?>
                                                    <button type="button" class="hs-lesson-done-btn" data-lesson-id="<?php echo esc_attr( $lid ); ?>"
                                                            style="padding:5px 11px;border-radius:7px;font-size:11px;font-weight:800;cursor:pointer;border:1px solid var(--hs-platform-academy);background:<?php echo $is_done ? '#10b981' : 'var(--hs-bg-elevated)'; ?>;color:<?php echo $is_done ? '#ffffff' : 'var(--hs-platform-academy)'; ?>;white-space:nowrap;">
                                                        <?php echo $is_done ? '✓ Done' : 'Mark Complete'; ?>
                                                    </button>
                                                <?php else : ?>
                                                    <span style="color:var(--hs-platform-academy);font-size:11.5px;font-weight:700;">Read ▾</span>
                                                <?php endif; ?>
                                            </div>
                                        </summary>
                                        <div class="hs-inline-lesson-body">
                                            <?php
                                            if ( '' !== $lvid_html ) {
                                                echo $lvid_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
                                            }
                                            echo $lbody_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
                                            ?>
                                        </div>
                                    </details>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>

                    <!-- Interactive Course Practice Quiz -->
                    <div style="margin-top:22px;padding-top:18px;border-top:1px solid var(--hs-border-line);" id="hs-course-quiz-section">
                        <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px;margin-bottom:10px;">
                            <h3 style="margin:0;font-size:1.1rem;font-weight:800;color:var(--hs-text-main);">📝 Course Assessment Quiz</h3>
                            <span class="hs-tabular" style="font-size:12px;color:var(--hs-platform-tools);font-family:var(--font-mono);font-weight:700;">Pass Threshold: 70% (+50 XP)</span>
                        </div>
                        <p style="margin:0 0 14px;font-size:13px;color:var(--hs-text-muted);">
                            Answers are graded on the server. Pass both curriculum completion and this quiz to unlock your verifiable HMAC certificate.
                        </p>

                        <form id="hs-single-course-quiz-form">
                            <?php foreach ( $quizzes as $q_idx => $q_obj ) :
                                $qid     = (string) ( $q_obj['id'] ?? ( 'q' . ( $q_idx + 1 ) ) );
                                $qprompt = (string) ( $q_obj['question'] ?? 'Question' );
                                $qopts   = (array) ( $q_obj['options'] ?? array() );
                            ?>
                                <fieldset class="hs-single-quiz-q" data-qid="<?php echo esc_attr( $qid ); ?>" style="margin:0 0 12px;padding:14px;background:var(--hs-bg-elevated);border:1px solid var(--hs-border-line);border-radius:10px;">
                                    <legend style="font-weight:800;font-size:13.5px;color:var(--hs-text-main);padding:0 4px;">
                                        <?php echo (int) ( $q_idx + 1 ); ?>. <?php echo esc_html( $qprompt ); ?>
                                    </legend>
                                    <div style="display:flex;flex-direction:column;gap:4px;margin-top:6px;">
                                        <?php foreach ( $qopts as $opt_i => $opt_text ) : ?>
                                            <label class="hs-quiz-option-row">
                                                <input type="radio" name="hs_single_q_<?php echo esc_attr( $qid ); ?>" value="<?php echo (int) $opt_i; ?>" style="margin-top:2px;" />
                                                <span><?php echo esc_html( (string) $opt_text ); ?></span>
                                            </label>
                                        <?php endforeach; ?>
                                    </div>
                                </fieldset>
                            <?php endforeach; ?>

                            <?php if ( $is_logged_in ) : ?>
                                <button type="submit" id="hs-single-quiz-submit" class="hs-btn-pillar hs-btn-pillar--academy">
                                    Grade Quiz Answers
                                </button>
                            <?php else : ?>
                                <a href="<?php echo esc_url( $login_url ); ?>" class="hs-btn-pillar hs-btn-pillar--academy">
                                    Sign In to Grade &amp; Earn Certificate →
                                </a>
                            <?php endif; ?>
                        </form>
                        <div id="hs-single-quiz-result" style="display:none;margin-top:14px;padding:14px;border-radius:10px;"></div>
                    </div>

                    <!-- Real Instructor Card -->
                    <div class="hs-surface-sub" style="margin-top:20px;display:flex;align-items:center;gap:14px;">
                        <?php echo get_avatar( $author_id, 54, '', $author_name, array( 'style' => 'border-radius:50%;border:2px solid var(--hs-platform-academy);' ) ); ?>
                        <div>
                            <div style="font-weight:800;font-size:14px;">
                                <a href="<?php echo esc_url( $author_url ); ?>" style="color:var(--hs-text-main);text-decoration:none;"><?php echo esc_html( $author_name ); ?></a>
                            </div>
                            <div style="color:var(--hs-text-muted);font-size:12px;margin:2px 0 6px;"><?php echo esc_html( $author_bio ); ?></div>
                            <a href="<?php echo esc_url( $author_url ); ?>" style="color:var(--hs-platform-academy);font-weight:700;font-size:12px;text-decoration:none;">View Instructor Profile →</a>
                        </div>
                    </div>
                </section>

                <!-- Assignment Submission Box -->
                <section class="hs-surface-card hs-lms-pane is-mobile-hidden" data-pane-group="arch">
                    <h2 style="color:var(--hs-text-main);font-size:1.15rem;font-weight:800;margin:0 0 8px;">📝 Lab Assignment Submission</h2>
                    <p style="color:var(--hs-text-muted);font-size:13px;margin:0 0 14px;">Submit your mitigation write-up, proof-of-concept patch, or GitHub gist URL for evaluation.</p>
                    <?php if ( $is_logged_in ) : ?>
                        <form id="hs-assignment-form" style="display:flex;flex-direction:column;gap:10px;">
                            <textarea id="hs-assignment-text" rows="4" required placeholder="Paste your analysis, patch diff, or repository URL..."
                                      style="width:100%;box-sizing:border-box;background:var(--hs-bg-elevated);border:1px solid var(--hs-border-line);border-radius:10px;padding:12px;color:var(--hs-text-main);font-size:13px;"></textarea>
                            <button type="submit" class="hs-btn-pillar hs-btn-pillar--academy" style="align-self:flex-start;">Submit Lab Assignment</button>
                        </form>
                        <div id="hs-assignment-msg" style="display:none;margin-top:10px;font-size:12px;font-weight:700;"></div>
                    <?php else : ?>
                        <a href="<?php echo esc_url( $login_url ); ?>" style="color:var(--hs-platform-academy);font-weight:700;font-size:13px;">Sign in to submit assignments →</a>
                    <?php endif; ?>
                </section>

                <?php if ( ! empty( $course_faqs ) ) : ?>
                    <section class="hs-surface-card" aria-label="Course FAQ">
                        <h2 style="margin:0 0 14px;font-size:1.15rem;font-weight:800;color:var(--hs-text-main);">Frequently Asked Questions</h2>
                        <div style="display:flex;flex-direction:column;gap:10px;">
                            <?php foreach ( $course_faqs as $idx => $faq ) : ?>
                                <details class="hs-course-faq-item" <?php echo 0 === $idx ? 'open' : ''; ?>>
                                    <summary><?php echo esc_html( $faq['q'] ); ?></summary>
                                    <p><?php echo esc_html( $faq['a'] ); ?></p>
                                </details>
                            <?php endforeach; ?>
                        </div>
                    </section>
                <?php endif; ?>
            </div>

            <!-- RIGHT: Server-Validated CTF Box, Web Terminal & Certificate Eligibility -->
            <div class="hs-lms-pane is-mobile-hidden" data-pane-group="lab" style="display:flex;flex-direction:column;gap:20px;">
                <div class="hs-surface-card" style="border-color:rgba(244,63,94,0.4);">
                    <div style="display:flex;align-items:center;gap:8px;margin-bottom:10px;">
                        <span style="font-size:20px;">🚩</span>
                        <h3 style="color:var(--hs-text-main);font-size:1.1rem;font-weight:800;margin:0;">Server-Validated CTF Flag</h3>
                    </div>
                    <p style="color:var(--hs-text-muted);font-size:12.5px;margin:0 0 14px;line-height:1.5;">
                        Explore the sandbox terminal below (try <code>help</code>, <code>ls</code>, <code>cat flag.txt</code>, or <code>exploit sqli</code>) to discover the flag token, then verify it server-side.
                    </p>

                    <div id="hs-flag-alert" style="display:none;padding:10px 14px;border-radius:8px;margin-bottom:12px;font-size:12px;font-weight:700;"></div>

                    <div style="display:flex;gap:8px;margin-bottom:12px;">
                        <input type="text" id="hs-ctf-flag-input" placeholder="FLAG{...} or HS{...}"
                               class="hs-code-surface"
                               style="flex:1;min-width:0;font-family:var(--font-mono);font-size:13px;padding:10px 12px;border-radius:8px;outline:none;" />
                        <button type="button" id="hs-ctf-submit-btn" style="background:#f43f5e;color:#ffffff;border:none;padding:10px 16px;border-radius:8px;font-weight:800;font-size:13px;cursor:pointer;">Verify</button>
                    </div>

                    <div class="hs-tabular" style="display:flex;justify-content:space-between;font-size:11px;font-family:var(--font-mono);color:var(--hs-text-muted);">
                        <span>HMAC &amp; Rate-Limit Protected</span>
                        <span style="color:var(--hs-platform-tools);font-weight:700;">Reward: +150 Scholar XP</span>
                    </div>
                </div>

                <!-- Server-Side Web Terminal -->
                <div class="hs-code-surface" style="border:1px solid var(--hs-platform-tools);overflow:hidden;">
                    <div style="background:rgba(15,23,42,0.9);padding:10px 14px;display:flex;justify-content:space-between;align-items:center;border-bottom:1px solid rgba(255,255,255,0.08);">
                        <span style="font-size:11px;font-family:var(--font-mono);color:#94a3b8;">bash — sandbox@hackersshikkhok:~</span>
                        <span style="font-size:10px;font-family:var(--font-mono);color:#20DCC5;">SERVER SANDBOX</span>
                    </div>

                    <div id="hs-terminal-output" style="height:250px;overflow-y:auto;padding:14px;font-family:var(--font-mono);font-size:12px;line-height:1.6;color:#20DCC5;">
                        <div>HackersShikkhok Cyber Lab Environment</div>
                        <div>Type <span style="color:#EABF57;">'help'</span> or <span style="color:#EABF57;">'ls'</span> to begin reconnaissance.</div>
                        <div style="color:#94a3b8;margin-bottom:8px;">----------------------------------------</div>
                    </div>

                    <form id="hs-terminal-form" style="display:flex;background:rgba(15,23,42,0.9);border-top:1px solid rgba(255,255,255,0.08);padding:8px 12px;align-items:center;">
                        <span style="color:#20DCC5;font-family:var(--font-mono);font-size:12px;margin-right:8px;">operative@hs:~$</span>
                        <input type="text" id="hs-terminal-input" placeholder="help, ls, scan, exploit sqli, clear" autocomplete="off" style="flex:1;background:transparent;border:none;outline:none;color:#E8EEF7;font-family:var(--font-mono);font-size:12px;" />
                    </form>
                </div>

                <!-- HMAC Certificate Eligibility Card -->
                <div class="hs-surface-card">
                    <div class="hs-legal-kicker" style="color:var(--hs-platform-academy);">Credential Ledger</div>
                    <h3 style="margin:0 0 8px;font-size:1.05rem;font-weight:800;color:var(--hs-text-main);">HMAC-SHA256 Certificate</h3>
                    <p style="margin:0 0 12px;font-size:13px;line-height:1.6;color:var(--hs-text-muted);">
                        Mark all <strong class="hs-tabular"><?php echo (int) $lessons_count; ?></strong> lessons completed and pass the Practice Quiz (&ge; 70%) to unlock your signed certificate.
                    </p>
                    <div style="display:flex;gap:8px;flex-wrap:wrap;">
                        <a href="<?php echo esc_url( home_url( '/verify-certificate/' ) ); ?>" class="hs-btn-ghost" style="min-height:36px;padding:6px 12px;font-size:12.5px;">Verify Certificate</a>
                        <a href="#hs-course-quiz-section" class="hs-btn-pillar hs-btn-pillar--academy" style="min-height:36px;padding:6px 12px;font-size:12.5px;">Take Quiz</a>
                    </div>
                </div>
            </div>
        </div>

        <?php if ( ! empty( $related_courses ) ) : ?>
            <section style="margin-top:28px;" aria-label="Related Academy Courses">
                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:14px;flex-wrap:wrap;gap:10px;">
                    <h2 style="margin:0;font-size:1.2rem;font-weight:800;color:var(--hs-text-main);">Continue Learning in This Track</h2>
                    <a href="<?php echo esc_url( home_url( '/courses/' ) ); ?>" style="color:var(--hs-platform-academy);font-size:13px;font-weight:700;text-decoration:none;">Browse All Courses →</a>
                </div>
                <div class="hs-ds-grid--3">
                    <?php foreach ( $related_courses as $rc ) :
                        $rc_id      = (int) $rc->ID;
                        $rc_fac     = sanitize_key( (string) ( get_post_meta( $rc_id, '_hs_category_id', true ) ?: 'cyber-defense' ) );
                        $rc_level   = (int) get_post_meta( $rc_id, '_hs_level', true ) ?: 1;
                        $rc_lessons = (int) get_post_meta( $rc_id, '_hs_curriculum_total_lessons', true ) ?: 6;
                        $rc_weeks   = (int) get_post_meta( $rc_id, '_hs_duration_weeks', true ) ?: 4;
                    ?>
                        <article class="hs-card hs-card--standard" data-pillar="academy">
                            <div>
                                <div class="hs-meta-inline-row">
                                    <span style="color:var(--hs-platform-academy);font-weight:800;"><?php echo esc_html( ucwords( str_replace( '-', ' ', $rc_fac ) ) ); ?></span>
                                    <span class="hs-tabular">Lv.<?php echo (int) $rc_level; ?> · Free</span>
                                </div>
                                <h3 class="hs-card__title" style="margin-top:8px;">
                                    <a href="<?php echo esc_url( (string) get_permalink( $rc_id ) ); ?>"><?php echo esc_html( get_the_title( $rc_id ) ); ?></a>
                                </h3>
                                <p class="hs-card__excerpt"><?php echo esc_html( wp_trim_words( wp_strip_all_tags( get_the_excerpt( $rc_id ) ?: get_post_field( 'post_content', $rc_id ) ), 18, '...' ) ); ?></p>
                            </div>
                            <div class="hs-card__foot">
                                <span class="hs-tabular"><?php echo (int) $rc_lessons; ?> Lessons · <?php echo (int) $rc_weeks; ?>W</span>
                                <a href="<?php echo esc_url( (string) get_permalink( $rc_id ) ); ?>" class="hs-card__cta" style="color:var(--hs-platform-academy);">Open Track →</a>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endif; ?>

    </div>
</main>

<script>
(function() {
    'use strict';
    const restBase   = '<?php echo esc_js( $rest_base ); ?>';
    const nonce      = '<?php echo esc_js( $rest_nonce ); ?>';
    const courseId   = <?php echo (int) $course_id; ?>;
    const courseSlug = '<?php echo esc_js( $course_slug ); ?>';
    const isLoggedIn = <?php echo $is_logged_in ? 'true' : 'false'; ?>;
    const loginUrl   = '<?php echo esc_js( $login_url ); ?>';

    function escHtml(s) {
        return String(s || '').replace(/[&<>"']/g, function(c) {
            return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c];
        });
    }

    // Mobile-First Stage Tab Switcher
    document.querySelectorAll('.hs-lms-tab-btn[data-course-pane]').forEach(function(btn) {
        btn.addEventListener('click', function() {
            const pane = btn.getAttribute('data-course-pane');
            document.querySelectorAll('.hs-lms-tab-btn[data-course-pane]').forEach(function(b) {
                b.classList.remove('is-active');
                b.setAttribute('aria-selected', 'false');
            });
            btn.classList.add('is-active');
            btn.setAttribute('aria-selected', 'true');
            document.querySelectorAll('.hs-lms-pane[data-pane-group]').forEach(function(el) {
                if (el.getAttribute('data-pane-group') === pane) {
                    el.classList.remove('is-mobile-hidden');
                } else {
                    el.classList.add('is-mobile-hidden');
                }
            });
        });
    });

    const termOutput = document.getElementById('hs-terminal-output');
    const termInput  = document.getElementById('hs-terminal-input');
    const termForm   = document.getElementById('hs-terminal-form');

    if (termForm) {
        termForm.addEventListener('submit', function(e) {
            e.preventDefault();
            const cmd = (termInput.value || '').trim();
            if (!cmd) return;
            termInput.value = '';

            if (cmd === 'clear') {
                termOutput.innerHTML = '';
                return;
            }
            const userLine = document.createElement('div');
            userLine.innerHTML = '<span style="color:#20DCC5;">operative@hs:~$</span> ' + cmd.replace(/</g, '&lt;');
            termOutput.appendChild(userLine);

            fetch(restBase + '/terminal/exec', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': nonce },
                body: JSON.stringify({ command: cmd, lesson_id: courseId })
            })
            .then(function(r) { return r.json(); })
            .then(function(d) {
                const respLine = document.createElement('div');
                respLine.style.color = d.status === 'error' ? '#fb7185' : '#E8EEF7';
                respLine.style.whiteSpace = 'pre-wrap';
                respLine.textContent = d.output || '';
                termOutput.appendChild(respLine);
                termOutput.scrollTop = termOutput.scrollHeight;
            })
            .catch(function() {
                const errLine = document.createElement('div');
                errLine.style.color = '#fb7185';
                errLine.textContent = 'Terminal server error.';
                termOutput.appendChild(errLine);
            });
        });
    }

    const flagInput = document.getElementById('hs-ctf-flag-input');
    const flagBtn   = document.getElementById('hs-ctf-submit-btn');
    const flagAlert = document.getElementById('hs-flag-alert');

    if (flagBtn) {
        flagBtn.addEventListener('click', function() {
            const val = (flagInput.value || '').trim();
            if (!val) return;
            if (!isLoggedIn) { window.location.href = loginUrl; return; }
            flagBtn.disabled = true;
            flagBtn.textContent = 'Checking...';
            fetch(restBase + '/ctf/verify', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': nonce },
                body: JSON.stringify({ flag_id: 1, flag: val })
            })
            .then(function(r) { return r.json(); })
            .then(function(d) {
                flagAlert.style.display = 'block';
                if (d.is_correct) {
                    flagAlert.style.background = 'rgba(16,185,129,0.14)';
                    flagAlert.style.border = '1px solid #10b981';
                    flagAlert.style.color = '#10b981';
                } else {
                    flagAlert.style.background = 'rgba(244,63,94,0.14)';
                    flagAlert.style.border = '1px solid #f43f5e';
                    flagAlert.style.color = '#f43f5e';
                }
                flagAlert.textContent = d.message || 'Verification complete.';
            })
            .catch(function() {
                flagAlert.style.display = 'block';
                flagAlert.textContent = 'Server error verifying flag.';
            })
            .finally(function() {
                flagBtn.disabled = false;
                flagBtn.textContent = 'Verify';
            });
        });
    }

    const enrollBtn = document.getElementById('hs-enroll-btn');
    if (enrollBtn) {
        enrollBtn.addEventListener('click', function() {
            if (enrollBtn.getAttribute('data-enrolled') === '1') return;
            enrollBtn.disabled = true;
            enrollBtn.textContent = 'Enrolling...';
            fetch(restBase + '/academy/enroll', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': nonce },
                body: JSON.stringify({ course_id: courseId })
            })
            .then(function(r) { return r.json(); })
            .then(function(d) {
                if (d.success) {
                    enrollBtn.setAttribute('data-enrolled', '1');
                    enrollBtn.textContent = '✓ Enrolled in Course';
                    enrollBtn.style.background = '#10b981';
                }
            })
            .finally(function() { enrollBtn.disabled = false; });
        });
    }

    document.querySelectorAll('.hs-lesson-done-btn').forEach(function(btn) {
        btn.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            const lid = btn.getAttribute('data-lesson-id');
            btn.disabled = true;
            fetch(restBase + '/academy/progress', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': nonce },
                body: JSON.stringify({ course_id: courseId, course_slug: courseSlug, lesson_id: lid })
            })
            .then(function(r) { return r.json(); })
            .then(function(d) {
                if (d.success) {
                    btn.textContent = '✓ Done';
                    btn.style.background = '#10b981';
                    btn.style.color = '#ffffff';
                    const pct = d.overall_percent + '%';
                    const heroP = document.getElementById('hs-hero-prog-pct');
                    const pillP = document.getElementById('hs-syllabus-prog-pill');
                    if (heroP) heroP.textContent = pct;
                    if (pillP) pillP.textContent = pct + ' Completed';
                }
            })
            .finally(function() { btn.disabled = false; });
        });
    });

    const singleQuizForm = document.getElementById('hs-single-course-quiz-form');
    const singleQuizRes  = document.getElementById('hs-single-quiz-result');
    const singleQuizBtn  = document.getElementById('hs-single-quiz-submit');
    if (singleQuizForm) {
        singleQuizForm.addEventListener('submit', function(e) {
            e.preventDefault();
            if (!isLoggedIn) { window.location.href = loginUrl; return; }
            const qBlocks = singleQuizForm.querySelectorAll('.hs-single-quiz-q[data-qid]');
            const answers = [];
            qBlocks.forEach(function(blk) {
                const qid = blk.getAttribute('data-qid');
                const checked = blk.querySelector('input[type="radio"]:checked');
                answers.push({
                    question_id: qid,
                    selected_option: checked ? parseInt(checked.value, 10) : -1
                });
            });
            if (singleQuizBtn) {
                singleQuizBtn.disabled = true;
                singleQuizBtn.textContent = 'Grading...';
            }
            fetch(restBase + '/academy/quiz/attempt', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': nonce },
                body: JSON.stringify({
                    course_id: courseId,
                    course_slug: courseSlug,
                    quiz_id: 'quiz_' + courseSlug,
                    answers: answers
                })
            })
            .then(function(r) { return r.json(); })
            .then(function(data) {
                if (!singleQuizRes) return;
                singleQuizRes.style.display = 'block';
                singleQuizRes.style.background = data.passed ? 'var(--hs-platform-tools-soft, rgba(13,148,136,0.12))' : 'rgba(220,38,38,0.10)';
                singleQuizRes.style.border = data.passed ? '1px solid var(--hs-platform-tools, #0D9488)' : '1px solid var(--hs-accent-red, #DC2626)';
                singleQuizRes.style.color = 'var(--hs-text-main)';
                let details = '';
                if (Array.isArray(data.feedback) && data.feedback.length) {
                    details = '<ul style="margin:10px 0 0;padding-left:18px;font-size:13px;color:var(--hs-text-main);">' +
                        data.feedback.map(function(f) {
                            const ok = (f.is_correct !== undefined) ? f.is_correct : f.correct;
                            return '<li style="margin-bottom:4px;">' + (ok ? '✓' : '✗') + ' ' + escHtml(f.explanation || f.question_id || f.id) + '</li>';
                        }).join('') +
                        '</ul>';
                }
                singleQuizRes.innerHTML = data.success
                    ? '<strong>Score: ' + escHtml(data.score_percent) + '% (' + escHtml(data.correct_count || 0) + '/' + escHtml(data.total_questions || answers.length) + ')</strong> · ' + (data.passed ? 'PASSED ✓' : 'Try Again') + ' (+' + escHtml(data.xp_awarded || 0) + ' XP)' + details
                    : escHtml(data.error || 'Could not evaluate answers.');
            })
            .catch(function() {
                if (singleQuizRes) {
                    singleQuizRes.style.display = 'block';
                    singleQuizRes.textContent = 'Network error grading quiz.';
                }
            })
            .finally(function() {
                if (singleQuizBtn) {
                    singleQuizBtn.disabled = false;
                    singleQuizBtn.textContent = 'Grade Quiz Answers';
                }
            });
        });
    }

    const assignForm = document.getElementById('hs-assignment-form');
    const assignMsg  = document.getElementById('hs-assignment-msg');
    if (assignForm) {
        assignForm.addEventListener('submit', function(e) {
            e.preventDefault();
            const content = document.getElementById('hs-assignment-text').value.trim();
            if (!content) return;
            fetch(restBase + '/academy/assignment/submit', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': nonce },
                body: JSON.stringify({ course_id: courseId, assignment_id: 'lab_task_1', content: content })
            })
            .then(function(r) { return r.json(); })
            .then(function(d) {
                if (assignMsg) {
                    assignMsg.style.display = 'block';
                    assignMsg.style.color = d.success ? '#10b981' : '#f43f5e';
                    assignMsg.textContent = d.message || d.error || 'Submitted.';
                }
            });
        });
    }
})();
</script>

<?php get_footer(); ?>
