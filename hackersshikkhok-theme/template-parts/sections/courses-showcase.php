<?php
/**
 * Modular Courses Showcase Section
 * Clean Academy Courses cards with direct click-through to /courses/ (optional filter tabs controlled from Admin).
 *
 * @var array<string,mixed> $args
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

$academy_courses = is_array( $args['academy_courses'] ?? null ) ? $args['academy_courses'] : array();
$faculty_defs    = is_array( $args['faculty_defs'] ?? null ) ? $args['faculty_defs'] : array();
$courses_cnt     = max( 1, (int) ( $args['courses_cnt'] ?? 4 ) );
$v_academy       = (string) ( $args['variant'] ?? 'standard' );
$show_tabs       = ! empty( $args['show_tabs'] );

if ( empty( $academy_courses ) ) {
    return;
}
?>
<section id="hs-courses-showcase-sec" class="hs-hub-section hs-sec-academy_showcase" aria-label="Courses">
    <div class="hs-sec-shell hs-sec-shell--academy">
        <div class="hs-sec-head-row" data-pillar="academy">
            <div class="hs-sec-head-left">
                <h2 class="hs-sec-title">
                    <span class="hs-sec-title-icon" aria-hidden="true">🎓</span>
                    <span class="hs-sec-title-text">Courses</span>
                    <span class="hs-sec-head-count hs-sec-head-count--academy">Free Tracks</span>
                </h2>
                <p class="hs-sec-sub">Hands-on cybersecurity, AI &amp; engineering tracks with interactive lessons.</p>
            </div>
        </div>

        <?php if ( $show_tabs ) : ?>
            <div class="hs-tab-pills-bar" id="hs-home-course-tabs" role="tablist" aria-label="Filter Courses">
                <button type="button" class="hs-filter-pill is-active" role="tab" aria-selected="true" data-course-tab="all" data-course-href="<?php echo esc_url( home_url( '/courses/' ) ); ?>">All</button>
                <button type="button" class="hs-filter-pill" role="tab" aria-selected="false" data-course-tab="popular" data-course-href="<?php echo esc_url( home_url( '/courses/' ) ); ?>">🔥 Popular</button>
                <button type="button" class="hs-filter-pill" role="tab" aria-selected="false" data-course-tab="newest" data-course-href="<?php echo esc_url( home_url( '/courses/?sort=newest' ) ); ?>">✨ New</button>
                <button type="button" class="hs-filter-pill" role="tab" aria-selected="false" data-course-tab="free" data-course-href="<?php echo esc_url( home_url( '/courses/?tier=free' ) ); ?>">🆓 Free</button>
                <?php foreach ( $faculty_defs as $f_slug => $f_cfg ) : ?>
                    <button type="button"
                            class="hs-filter-pill"
                            role="tab"
                            aria-selected="false"
                            data-course-tab="faculty:<?php echo esc_attr( (string) $f_slug ); ?>"
                            data-course-href="<?php echo esc_url( home_url( '/courses/faculty/' . rawurlencode( (string) $f_slug ) . '/' ) ); ?>">
                        <?php echo esc_html( (string) ( $f_cfg['icon'] ?? '🛡️' ) . ' ' . ( $f_cfg['name'] ?? $f_slug ) ); ?>
                    </button>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <div class="hs-ds-grid--academy" id="hs-home-courses-grid" data-limit="<?php echo (int) $courses_cnt; ?>">
            <?php
            $c_init = 0;
            foreach ( $academy_courses as $c ) :
                $c_slug    = (string) ( $c['slug'] ?? 'course' );
                $c_url     = (string) ( $c['url'] ?? home_url( '/courses/' . rawurlencode( $c_slug ) . '/' ) );
                $c_fac     = (string) ( $c['faculty'] ?? 'cyber-defense' );
                $fac_cfg   = $faculty_defs[ $c_fac ] ?? array();
                $fac_icon  = (string) ( $fac_cfg['icon'] ?? '🎓' );
                $les_num   = max( 1, (int) ( $c['lessons_cnt'] ?? 1 ) );
                $les_label = 1 === $les_num ? '1 Lesson' : $les_num . ' Lessons';
                $is_hidden = ( $c_init >= $courses_cnt );
                $c_init++;
            ?>
                <article class="hs-card hs-card--<?php echo esc_attr( $v_academy ); ?> hs-home-course-card hs-pro-course-card"
                         data-pillar="academy"
                         data-faculty="<?php echo esc_attr( $c_fac ); ?>"
                         data-popular="<?php echo ! empty( $c['is_popular'] ) ? '1' : '0'; ?>"
                         data-new="<?php echo ! empty( $c['is_new'] ) ? '1' : '0'; ?>"
                         data-free="1"
                         style="<?php echo $is_hidden ? 'display:none;' : ''; ?>">
                    <div class="hs-pro-card-body">
                        <div class="hs-pro-card-top">
                            <span class="hs-icon-badge-box hs-icon-badge-box--sm" aria-hidden="true"><?php echo esc_html( $fac_icon ); ?></span>
                            <span class="hs-pro-meta-label hs-tabular"><?php echo esc_html( (string) $c['level'] . ' · ' . $les_label ); ?></span>
                        </div>
                        <h3 class="hs-card__title">
                            <a href="<?php echo esc_url( $c_url ); ?>">
                                <?php echo esc_html( (string) $c['title'] ); ?>
                            </a>
                        </h3>
                        <?php if ( 'compact' !== $v_academy && 'minimal' !== $v_academy ) : ?>
                            <p class="hs-card__excerpt">
                                <?php echo esc_html( wp_trim_words( (string) ( $c['description'] ?? '' ), 11, '...' ) ); ?>
                            </p>
                        <?php endif; ?>
                    </div>
                    <div class="hs-card__foot hs-pro-card-foot">
                        <span class="hs-course-free-tag">Free</span>
                        <a href="<?php echo esc_url( $c_url ); ?>"
                           class="hs-card__cta"
                           aria-label="Start Course: <?php echo esc_attr( (string) $c['title'] ); ?>"
                           style="color:var(--hs-platform-academy);">
                            Start Course &rarr;
                        </a>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>

        <div class="hs-sec-footer-cta">
            <a href="<?php echo esc_url( home_url( '/courses/' ) ); ?>" class="hs-sec-footer-btn hs-sec-footer-btn--academy">
                Go to All Courses &rarr;
            </a>
        </div>
    </div>
</section>
