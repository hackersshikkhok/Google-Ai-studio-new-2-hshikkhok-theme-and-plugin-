<?php
/**
 * Dedicated Global Search Results Template (`search.php`)
 * Supports scoped tabs (`?s=...&type=all|tools|courses|articles|news|qa`),
 * verified browser tools, courses, categories, WordPress posts, pagination, and zero-result recovery.
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

get_header();

$query_str = trim( get_search_query( false ) );
$scope     = isset( $_GET['type'] ) ? sanitize_key( wp_unslash( (string) $_GET['type'] ) ) : 'all';
if ( ! in_array( $scope, array( 'all', 'tools', 'courses', 'articles', 'news', 'qa' ), true ) ) {
    $scope = 'all';
}

$grouped = class_exists( '\HackersShikkhok\Theme\Modules\Platform\InstantSearchEngine' )
    ? \HackersShikkhok\Theme\Modules\Platform\InstantSearchEngine::search_grouped( $query_str, $scope, 8 )
    : array( 'total' => 0, 'groups' => array() );

$groups       = is_array( $grouped['groups'] ?? null ) ? $grouped['groups'] : array();
$matched_tools = is_array( $groups['tools'] ?? null ) ? $groups['tools'] : array();
$matched_cats  = is_array( $groups['categories'] ?? null ) ? $groups['categories'] : array();
$matched_courses = is_array( $groups['courses'] ?? null ) ? $groups['courses'] : array();

global $wp_query;
$wp_found     = ( 'tools' === $scope || 'courses' === $scope ) ? 0 : (int) $wp_query->found_posts;
$total_hits   = $wp_found + count( $matched_tools ) + count( $matched_courses ) + count( $matched_cats );

$base_search_url = '' !== $query_str
    ? add_query_arg( 's', $query_str, home_url( '/' ) )
    : home_url( '/?s=' );

$tabs = array(
    'all'      => 'All Results',
    'tools'    => '⚡ Tools',
    'courses'  => '🎓 Courses',
    'articles' => '📘 Articles & Guides',
    'news'     => '📰 News & Reviews',
    'qa'       => '💬 Q&A Forum',
);
?>
<main id="primary" class="site-main hs-search-results-page">
    <section class="hs-hub-section hs-search-hero-wrap">
        <div class="hs-sec-shell hs-sec-shell--editorial">
            <div class="hs-search-hero-head">
                <span class="hs-search-kicker">UNIFIED PLATFORM SEARCH</span>
                <h1 class="hs-search-title">
                    <?php if ( '' !== $query_str ) : ?>
                        Search results for &ldquo;<?php echo esc_html( $query_str ); ?>&rdquo;
                    <?php else : ?>
                        Search HackersShikkhok Library
                    <?php endif; ?>
                </h1>
                <p class="hs-search-summary">
                    <?php
                    printf(
                        esc_html( _n( '%s matching result across Verified Tools, Academy Courses, Articles & Community Q&A.', '%s matching results across Verified Tools, Academy Courses, Articles & Community Q&A.', $total_hits, 'hackersshikkhok' ) ),
                        '<strong>' . esc_html( number_format( $total_hits ) ) . '</strong>'
                    );
                    ?>
                </p>
            </div>

            <div class="hs-search-hero-box">
                <?php get_template_part( 'template-parts/search-box', null, array( 'mode' => 'home_card' ) ); ?>
            </div>

            <nav class="hs-tab-pills-bar hs-search-tabs" aria-label="Filter search results by type">
                <?php foreach ( $tabs as $tab_key => $tab_label ) :
                    $tab_url = 'all' === $tab_key
                        ? $base_search_url
                        : add_query_arg( 'type', $tab_key, $base_search_url );
                ?>
                    <a href="<?php echo esc_url( $tab_url ); ?>"
                       class="hs-filter-pill <?php echo $scope === $tab_key ? 'is-active' : ''; ?>">
                        <?php echo esc_html( $tab_label ); ?>
                    </a>
                <?php endforeach; ?>
            </nav>
        </div>
    </section>

    <?php if ( '' !== $query_str && ! empty( $matched_cats ) && 'all' === $scope ) : ?>
        <section class="hs-hub-section" aria-label="Matching Knowledge Pillars">
            <div class="hs-sec-shell hs-sec-shell--categories">
                <?php hs_render_section_header( 'Matching Categories & Pillars', '', home_url( '/categories/' ), 'All Pillars →', 'categories', '📂' ); ?>
                <div class="hs-cat-cards-grid">
                    <?php foreach ( $matched_cats as $cat_hit ) : ?>
                        <a href="<?php echo esc_url( $cat_hit['url'] ); ?>" class="hs-cat-card">
                            <span class="hs-cat-card__icon" aria-hidden="true"><?php echo esc_html( $cat_hit['icon'] ); ?></span>
                            <div class="hs-cat-card__body">
                                <div class="hs-cat-card__title"><?php echo esc_html( $cat_hit['title'] ); ?></div>
                                <div class="hs-cat-card__meta"><?php echo esc_html( $cat_hit['sub'] ); ?></div>
                            </div>
                            <span class="hs-cat-card__arrow" aria-hidden="true">→</span>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>
    <?php endif; ?>

    <?php if ( ! empty( $matched_tools ) && ( 'all' === $scope || 'tools' === $scope ) ) : ?>
        <section class="hs-hub-section" aria-label="Verified Browser Tools">
            <div class="hs-sec-shell hs-sec-shell--tools">
                <?php hs_render_section_header( 'Verified Browser Tools', 'Runs 100% locally in your browser with zero uploads', home_url( '/tools/' ), 'Tools Center →', 'tools', '⚡' ); ?>
                <div class="hs-ds-grid--tools">
                    <?php foreach ( $matched_tools as $tool ) : ?>
                        <article class="hs-card hs-card--standard hs-pro-tool-card" data-pillar="tools">
                            <div class="hs-pro-card-body">
                                <div class="hs-pro-card-top">
                                    <span class="hs-icon-badge-box hs-icon-badge-box--sm" aria-hidden="true"><?php echo esc_html( $tool['icon'] ?: '⚡' ); ?></span>
                                    <span class="hs-pro-meta-label"><?php echo esc_html( $tool['badge'] ); ?></span>
                                </div>
                                <h2 class="hs-card__title">
                                    <a href="<?php echo esc_url( $tool['url'] ); ?>"><?php echo esc_html( $tool['title'] ); ?></a>
                                </h2>
                                <p class="hs-card__excerpt"><?php echo esc_html( $tool['sub'] ); ?></p>
                            </div>
                            <div class="hs-card__foot hs-pro-card-foot">
                                <span class="hs-pro-foot-tag">Browser-Private</span>
                                <a href="<?php echo esc_url( $tool['url'] ); ?>" class="hs-card__cta" style="color:var(--hs-platform-tools);">Open Tool &rarr;</a>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>
    <?php endif; ?>

    <?php if ( ! empty( $matched_courses ) && ( 'all' === $scope || 'courses' === $scope ) ) : ?>
        <section class="hs-hub-section" aria-label="Academy Courses">
            <div class="hs-sec-shell hs-sec-shell--academy">
                <?php hs_render_section_header( 'Cybersecurity & Engineering Courses', '', home_url( '/courses/' ), 'All Courses →', 'academy', '🎓' ); ?>
                <div class="hs-ds-grid--academy">
                    <?php foreach ( $matched_courses as $course ) : ?>
                        <article class="hs-card hs-card--standard hs-pro-course-card" data-pillar="academy">
                            <div class="hs-pro-card-body">
                                <div class="hs-pro-card-top">
                                    <span class="hs-icon-badge-box hs-icon-badge-box--sm" aria-hidden="true">🎓</span>
                                    <span class="hs-pro-meta-label"><?php echo esc_html( $course['badge'] ); ?></span>
                                </div>
                                <h2 class="hs-card__title">
                                    <a href="<?php echo esc_url( $course['url'] ); ?>"><?php echo esc_html( $course['title'] ); ?></a>
                                </h2>
                                <p class="hs-card__excerpt"><?php echo esc_html( $course['sub'] ); ?></p>
                            </div>
                            <div class="hs-card__foot hs-pro-card-foot">
                                <span class="hs-course-free-tag">Free</span>
                                <a href="<?php echo esc_url( $course['url'] ); ?>" class="hs-card__cta" style="color:var(--hs-platform-academy);">Start Course &rarr;</a>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>
    <?php endif; ?>

    <?php if ( ! in_array( $scope, array( 'tools', 'courses' ), true ) && have_posts() ) : ?>
        <section class="hs-hub-section" aria-label="Editorial and Community Results">
            <div class="hs-sec-shell hs-sec-shell--editorial">
                <?php hs_render_section_header( 'Articles, Tutorials, News & Q&A Discussions', '', '', '', 'editorial', '📘' ); ?>
                <div class="hs-ds-grid">
                    <?php
                    $card_opts = array(
                        'show_thumb'     => true,
                        'show_excerpt'   => true,
                        'show_author'    => true,
                        'show_metrics'   => true,
                        'desktop_layout' => 'vertical_top',
                        'mobile_layout'  => 'spotlight_right',
                    );
                    while ( have_posts() ) :
                        the_post();
                        hs_render_card( get_post(), 'standard', $card_opts );
                    endwhile;
                    ?>
                </div>
                <div class="hs-search-pagination">
                    <?php
                    the_posts_pagination( array(
                        'mid_size'  => 2,
                        'prev_text' => '&larr; Previous',
                        'next_text' => 'Next &rarr;',
                    ) );
                    ?>
                </div>
            </div>
        </section>
    <?php elseif ( 0 === $total_hits ) : ?>
        <section class="hs-hub-section" aria-label="Popular Verified Tools and Knowledge Pillars">
            <div class="hs-sec-shell hs-sec-shell--editorial">
                <div class="hs-search-empty-box">
                    <h2>No direct matches found<?php echo '' !== $query_str ? ' for &ldquo;' . esc_html( $query_str ) . '&rdquo;' : ''; ?></h2>
                    <p>Try shorter keywords like <code>password</code>, <code>json</code>, <code>wordpress</code>, <code>linux</code>, or jump straight into our most-used Verified Tools and Pillars below:</p>
                </div>

                <?php
                $fallback_tools = class_exists( '\HackersShikkhok\Theme\Modules\Tools\UniversalToolRegistry' )
                    ? array_slice( array_values( \HackersShikkhok\Theme\Modules\Tools\UniversalToolRegistry::get_verified_tools() ), 0, 8 )
                    : array();
                if ( ! empty( $fallback_tools ) ) :
                ?>
                    <div class="hs-ds-grid--tools" style="margin-top:14px;">
                        <?php foreach ( $fallback_tools as $ft ) :
                            $fid = (string) ( $ft['id'] ?? '' );
                            $furl = home_url( '/tools/' . rawurlencode( $fid ) . '/' );
                        ?>
                            <article class="hs-card hs-card--standard hs-pro-tool-card" data-pillar="tools">
                                <div class="hs-pro-card-body">
                                    <div class="hs-pro-card-top">
                                        <span class="hs-icon-badge-box hs-icon-badge-box--sm" aria-hidden="true">⚡</span>
                                        <span class="hs-pro-meta-label"><?php echo esc_html( (string) ( $ft['category'] ?? 'Utility' ) ); ?></span>
                                    </div>
                                    <h3 class="hs-card__title"><a href="<?php echo esc_url( $furl ); ?>"><?php echo esc_html( (string) ( $ft['name'] ?? $fid ) ); ?></a></h3>
                                    <p class="hs-card__excerpt"><?php echo esc_html( wp_trim_words( (string) ( $ft['short_desc'] ?? '' ), 11, '...' ) ); ?></p>
                                </div>
                                <div class="hs-card__foot hs-pro-card-foot">
                                    <span class="hs-pro-foot-tag">Browser-Private</span>
                                    <a href="<?php echo esc_url( $furl ); ?>" class="hs-card__cta" style="color:var(--hs-platform-tools);">Open Tool &rarr;</a>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </section>
    <?php endif; ?>
</main>
<?php
get_footer();
