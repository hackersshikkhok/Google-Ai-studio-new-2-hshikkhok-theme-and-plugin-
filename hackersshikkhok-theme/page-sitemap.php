<?php
/**
 * Template Name: HTML Master Sitemap & Architecture Directory
 * Description: Dynamic SEO-grade Master HTML Sitemap & XML Sitemap Index Hub linking every CPT hub, courses, tools, categories, topics, tags, authors, news, reviews, videos & forum threads.
 * Package: HackersShikkhok Theme
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

get_header();

$xml_sitemaps = array(
    'sitemap_index.xml'      => 'Master XML Sitemap Index',
    'sitemap-posts.xml'      => 'Articles & Guides XML',
    'sitemap-tutorials.xml'  => 'Tutorials XML',
    'sitemap-courses.xml'    => 'Courses & Labs XML',
    'sitemap-tools.xml'      => 'Verified Tools XML',
    'sitemap-forum.xml'      => 'Q&A & Forum XML',
    'sitemap-news.xml'       => 'Google News XML',
    'sitemap-videos.xml'     => 'Video Schema XML',
    'sitemap-reviews.xml'    => 'Device Reviews XML',
    'sitemap-prices.xml'     => 'Device Prices XML',
    'sitemap-categories.xml' => 'Categories XML',
    'sitemap-tags.xml'       => 'Tags & Topics XML',
    'sitemap-authors.xml'    => 'Authors & Faculty XML',
);

$cpt_hubs = array(
    array( 'slug' => 'post', 'label' => 'Blog Posts & Guides', 'url' => home_url( '/articles/' ), 'icon' => '📰' ),
    array( 'slug' => 'tutorials', 'label' => 'Tutorials', 'url' => home_url( '/tutorials/' ), 'icon' => '📘' ),
    array( 'slug' => 'cyber', 'label' => 'Cybersecurity Guides', 'url' => home_url( '/cyber/' ), 'icon' => '🛡️' ),
    array( 'slug' => 'code', 'label' => 'Code Library', 'url' => home_url( '/code/' ), 'icon' => '💻' ),
    array( 'slug' => 'projects', 'label' => 'Engineering Projects', 'url' => home_url( '/projects/' ), 'icon' => '🚀' ),
    array( 'slug' => 'troubleshooting', 'label' => 'Troubleshooting', 'url' => home_url( '/troubleshooting/' ), 'icon' => '🔧' ),
    array( 'slug' => 'hs_course', 'label' => 'Academy Courses', 'url' => home_url( '/courses/' ), 'icon' => '🎓' ),
    array( 'slug' => 'hs_question', 'label' => 'Community Q&A & Forum', 'url' => home_url( '/forum/' ), 'icon' => '💬' ),
    array( 'slug' => 'tech_news', 'label' => 'Tech Newsroom', 'url' => home_url( '/tech-news/' ), 'icon' => '⚡' ),
    array( 'slug' => 'device_review', 'label' => 'Device Reviews', 'url' => home_url( '/device-reviews/' ), 'icon' => '📱' ),
    array( 'slug' => 'device_price', 'label' => 'Device Prices BD', 'url' => home_url( '/device-prices/' ), 'icon' => '🏷️' ),
    array( 'slug' => 'hs_video', 'label' => 'Video Briefings', 'url' => home_url( '/videos/' ), 'icon' => '🎬' ),
    array( 'slug' => 'hs_resource', 'label' => 'Resources & Docs', 'url' => home_url( '/resources/' ), 'icon' => '📄' ),
    array( 'slug' => 'hs_cyber_lab', 'label' => 'Cyber Labs', 'url' => home_url( '/cyber-labs/' ), 'icon' => '🧪' ),
    array( 'slug' => 'hs_elite_challenge', 'label' => 'CTF Challenges', 'url' => home_url( '/challenges/' ), 'icon' => '🚩' ),
    array( 'slug' => 'hs_notice', 'label' => 'Platform Notices', 'url' => home_url( '/notices/' ), 'icon' => '📢' ),
);

$courses = get_posts( array(
    'post_type'      => 'hs_course',
    'post_status'    => 'publish',
    'posts_per_page' => 24,
    'orderby'        => 'date',
    'order'          => 'DESC',
    'no_found_rows'  => true,
) );

$categories = get_terms( array(
    'taxonomy'   => 'category',
    'hide_empty' => true,
    'number'     => 30,
) );

$topics = taxonomy_exists( 'hs_topic' ) ? get_terms( array(
    'taxonomy'   => 'hs_topic',
    'hide_empty' => true,
    'number'     => 24,
) ) : array();

$tags = get_terms( array(
    'taxonomy'   => 'post_tag',
    'hide_empty' => true,
    'orderby'    => 'count',
    'order'      => 'DESC',
    'number'     => 30,
) );

$recent_editorial = get_posts( array(
    'post_type'      => array( 'post', 'tutorials', 'cyber', 'code', 'projects', 'troubleshooting', 'tech_news', 'device_review', 'device_price', 'hs_video', 'hs_resource' ),
    'post_status'    => 'publish',
    'posts_per_page' => 24,
    'orderby'        => 'date',
    'order'          => 'DESC',
    'no_found_rows'  => true,
) );

$recent_forum = get_posts( array(
    'post_type'      => 'hs_question',
    'post_status'    => 'publish',
    'posts_per_page' => 16,
    'orderby'        => 'date',
    'order'          => 'DESC',
    'no_found_rows'  => true,
) );

$tool_categories = class_exists( '\\HackersShikkhok\\Theme\\Modules\\Platform\\CategoryArchitecture' )
    ? \HackersShikkhok\Theme\Modules\Platform\CategoryArchitecture::get_tool_category_definitions()
    : array();

$faculty_defs = class_exists( '\\HackersShikkhok\\Theme\\Modules\\Platform\\CategoryArchitecture' )
    ? \HackersShikkhok\Theme\Modules\Platform\CategoryArchitecture::get_faculty_definitions()
    : array();
?>
<main id="primary" class="hs-sitemap-page" style="background:var(--hs-bg); color:var(--hs-text-main); min-height:100vh; padding:40px 16px;">
    <div style="margin:0 auto; max-width:1240px;">
        <header style="text-align:center; margin-bottom:36px;">
            <span class="hs-portal-kicker hs-portal-kicker--tools">🗺️ FULL ARCHITECTURE &amp; CRAWL DIRECTORY</span>
            <h1 style="font-size:clamp(1.75rem, 4vw, 2.4rem); font-weight:900; color:var(--hs-text-main); margin:12px 0;">
                Master Sitemap &amp; Platform Index
            </h1>
            <p style="font-size:15px; color:var(--hs-text-muted); max-width:740px; margin:0 auto;">
                Complete structural index of all HackersShikkhok tutorials, academy courses, developer tools, tech news, reviews, community Q&amp;A threads, categories, and XML sitemaps.
            </p>
        </header>

        <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(min(100%, 300px), 1fr)); gap:20px; margin-bottom:24px;">
            <!-- Content Hubs -->
            <section class="hs-surface-card" style="padding:22px; border-radius:16px;">
                <h2 style="font-size:17px; font-weight:800; color:var(--hs-platform-tools); margin:0 0 14px; border-bottom:1px solid var(--hs-border-line); padding-bottom:10px;">
                    📚 Content &amp; Platform Hubs
                </h2>
                <ul style="list-style:none; padding:0; margin:0; display:grid; gap:8px; font-size:14px;">
                    <?php foreach ( $cpt_hubs as $hub ) :
                        $cnt_obj = post_type_exists( $hub['slug'] ) ? wp_count_posts( $hub['slug'] ) : null;
                        $pub_cnt = ( $cnt_obj && isset( $cnt_obj->publish ) ) ? (int) $cnt_obj->publish : 0;
                    ?>
                        <li style="display:flex; justify-content:space-between; align-items:center; gap:8px;">
                            <a href="<?php echo esc_url( $hub['url'] ); ?>" style="color:var(--hs-text-main); text-decoration:none; font-weight:600;">
                                <?php echo esc_html( $hub['icon'] . ' ' . $hub['label'] ); ?>
                            </a>
                            <span style="font-size:12px; color:var(--hs-text-muted); font-weight:700;"><?php echo number_format( $pub_cnt ); ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </section>

            <!-- Core Centers & Legal -->
            <section class="hs-surface-card" style="padding:22px; border-radius:16px;">
                <h2 style="font-size:17px; font-weight:800; color:var(--hs-platform-academy); margin:0 0 14px; border-bottom:1px solid var(--hs-border-line); padding-bottom:10px;">
                    🎯 Academy Faculties &amp; Tool Suites
                </h2>
                <ul style="list-style:none; padding:0; margin:0 0 16px; display:grid; gap:8px; font-size:14px;">
                    <li><a href="<?php echo esc_url( home_url( '/courses/' ) ); ?>" style="color:var(--hs-platform-academy); text-decoration:none; font-weight:700;">🎓 Cyber Defense Academy &amp; Courses</a></li>
                    <li><a href="<?php echo esc_url( home_url( '/tools/' ) ); ?>" style="color:var(--hs-platform-tools); text-decoration:none; font-weight:700;">🧪 Verified Browser Developer Tools</a></li>
                    <?php foreach ( $faculty_defs as $fslug => $fdef ) : ?>
                        <li><a href="<?php echo esc_url( home_url( '/courses/faculty/' . rawurlencode( (string) $fslug ) . '/' ) ); ?>" style="color:var(--hs-text-main); text-decoration:none;"><?php echo esc_html( ( $fdef['icon'] ?? '📚' ) . ' ' . ( $fdef['name'] ?? $fslug ) ); ?></a></li>
                    <?php endforeach; ?>
                    <?php foreach ( $tool_categories as $tslug => $tdef ) : ?>
                        <li><a href="<?php echo esc_url( home_url( '/tools/category/' . rawurlencode( (string) $tslug ) . '/' ) ); ?>" style="color:var(--hs-text-main); text-decoration:none;"><?php echo esc_html( ( $tdef['icon'] ?? '🛠️' ) . ' ' . ( $tdef['name'] ?? $tslug ) ); ?></a></li>
                    <?php endforeach; ?>
                </ul>
                <h3 style="font-size:14px; font-weight:800; color:var(--hs-text-main); margin:12px 0 8px;">⚖️ Policies &amp; Official Pages</h3>
                <div style="display:flex; flex-wrap:wrap; gap:10px; font-size:13px;">
                    <a href="<?php echo esc_url( home_url( '/about-us/' ) ); ?>" style="color:var(--hs-text-muted); text-decoration:none;">About Us</a>
                    <a href="<?php echo esc_url( home_url( '/contact-us/' ) ); ?>" style="color:var(--hs-text-muted); text-decoration:none;">Contact</a>
                    <a href="<?php echo esc_url( home_url( '/services/' ) ); ?>" style="color:var(--hs-text-muted); text-decoration:none;">Security Services</a>
                    <a href="<?php echo esc_url( home_url( '/verify-certificate/' ) ); ?>" style="color:var(--hs-text-muted); text-decoration:none;">Verify Certificate</a>
                    <a href="<?php echo esc_url( home_url( '/editorial-guidelines/' ) ); ?>" style="color:var(--hs-text-muted); text-decoration:none;">Editorial Guidelines</a>
                    <a href="<?php echo esc_url( home_url( '/privacy/' ) ); ?>" style="color:var(--hs-text-muted); text-decoration:none;">Privacy Policy</a>
                    <a href="<?php echo esc_url( home_url( '/terms/' ) ); ?>" style="color:var(--hs-text-muted); text-decoration:none;">Terms</a>
                    <a href="<?php echo esc_url( home_url( '/cookie-policy/' ) ); ?>" style="color:var(--hs-text-muted); text-decoration:none;">Cookie Policy</a>
                    <a href="<?php echo esc_url( home_url( '/disclaimer/' ) ); ?>" style="color:var(--hs-text-muted); text-decoration:none;">Disclaimer</a>
                    <a href="<?php echo esc_url( home_url( '/dmca/' ) ); ?>" style="color:var(--hs-text-muted); text-decoration:none;">DMCA</a>
                </div>
            </section>

            <!-- XML Sitemaps -->
            <section class="hs-surface-card" style="padding:22px; border-radius:16px;">
                <h2 style="font-size:17px; font-weight:800; color:var(--hs-accent-emerald); margin:0 0 14px; border-bottom:1px solid var(--hs-border-line); padding-bottom:10px;">
                    🤖 XML Sitemap Endpoints
                </h2>
                <ul style="list-style:none; padding:0; margin:0; display:grid; gap:8px; font-size:13.5px;">
                    <?php foreach ( $xml_sitemaps as $file => $label ) : ?>
                        <li>
                            <a href="<?php echo esc_url( home_url( '/' . $file ) ); ?>" style="color:var(--hs-text-main); text-decoration:none; display:flex; justify-content:space-between; gap:8px;">
                                <span><?php echo esc_html( $label ); ?></span>
                                <code style="font-size:11.5px; color:var(--hs-platform-tools);">/<?php echo esc_html( $file ); ?></code>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </section>
        </div>

        <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(min(100%, 300px), 1fr)); gap:20px;">
            <?php if ( ! empty( $courses ) ) : ?>
            <section class="hs-surface-card" style="padding:22px; border-radius:16px;">
                <h2 style="font-size:17px; font-weight:800; color:var(--hs-text-main); margin:0 0 14px; border-bottom:1px solid var(--hs-border-line); padding-bottom:10px;">
                    🎓 Academy Courses (<?php echo count( $courses ); ?>)
                </h2>
                <ul style="list-style:none; padding:0; margin:0; display:grid; gap:8px; font-size:13.5px;">
                    <?php foreach ( $courses as $cp ) : ?>
                        <li>
                            <a href="<?php echo esc_url( get_permalink( $cp ) ); ?>" style="color:var(--hs-text-main); text-decoration:none;">
                                <?php echo esc_html( get_the_title( $cp ) ); ?>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </section>
            <?php endif; ?>

            <?php if ( ! empty( $recent_editorial ) ) : ?>
            <section class="hs-surface-card" style="padding:22px; border-radius:16px;">
                <h2 style="font-size:17px; font-weight:800; color:var(--hs-text-main); margin:0 0 14px; border-bottom:1px solid var(--hs-border-line); padding-bottom:10px;">
                    📝 Latest Tutorials, Reviews, News &amp; Guides
                </h2>
                <ul style="list-style:none; padding:0; margin:0; display:grid; gap:8px; font-size:13.5px;">
                    <?php foreach ( $recent_editorial as $ep ) : ?>
                        <li>
                            <a href="<?php echo esc_url( get_permalink( $ep ) ); ?>" style="color:var(--hs-text-main); text-decoration:none;">
                                <?php echo esc_html( get_the_title( $ep ) ); ?>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </section>
            <?php endif; ?>

            <section class="hs-surface-card" style="padding:22px; border-radius:16px;">
                <?php if ( ! empty( $recent_forum ) ) : ?>
                <h2 style="font-size:17px; font-weight:800; color:var(--hs-text-main); margin:0 0 14px; border-bottom:1px solid var(--hs-border-line); padding-bottom:10px;">
                    💬 Recent Forum Q&amp;A Threads
                </h2>
                <ul style="list-style:none; padding:0; margin:0 0 18px; display:grid; gap:8px; font-size:13.5px;">
                    <?php foreach ( $recent_forum as $fp ) : ?>
                        <li>
                            <a href="<?php echo esc_url( get_permalink( $fp ) ); ?>" style="color:var(--hs-text-main); text-decoration:none;">
                                <?php echo esc_html( get_the_title( $fp ) ); ?>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
                <?php endif; ?>

                <h3 style="font-size:15px; font-weight:800; color:var(--hs-text-main); margin:0 0 10px;">📂 Categories, Topics &amp; Tags</h3>
                <div style="display:flex; flex-wrap:wrap; gap:7px;">
                    <?php
                    if ( ! empty( $categories ) && ! is_wp_error( $categories ) ) {
                        foreach ( $categories as $cat ) {
                            if ( 'uncategorized' === $cat->slug ) {
                                continue;
                            }
                            $link = get_term_link( $cat );
                            if ( ! is_wp_error( $link ) ) {
                                echo '<a href="' . esc_url( $link ) . '" style="padding:4px 9px; border-radius:6px; background:var(--hs-platform-tools-soft); color:var(--hs-platform-tools); font-size:12px; font-weight:700; text-decoration:none;">' . esc_html( $cat->name ) . '</a>';
                            }
                        }
                    }
                    if ( ! empty( $topics ) && ! is_wp_error( $topics ) ) {
                        foreach ( $topics as $tp ) {
                            $link = get_term_link( $tp );
                            if ( ! is_wp_error( $link ) ) {
                                echo '<a href="' . esc_url( $link ) . '" style="padding:4px 9px; border-radius:6px; background:var(--hs-platform-community-soft); color:var(--hs-platform-community); font-size:12px; font-weight:700; text-decoration:none;">#' . esc_html( $tp->name ) . '</a>';
                            }
                        }
                    }
                    if ( ! empty( $tags ) && ! is_wp_error( $tags ) ) {
                        foreach ( $tags as $tg ) {
                            $link = get_term_link( $tg );
                            if ( ! is_wp_error( $link ) ) {
                                echo '<a href="' . esc_url( $link ) . '" style="padding:4px 9px; border-radius:6px; background:rgba(148,163,184,0.14); color:var(--hs-text-muted); font-size:12px; font-weight:600; text-decoration:none;">' . esc_html( $tg->name ) . '</a>';
                            }
                        }
                    }
                    ?>
                </div>
            </section>
        </div>
    </div>
</main>
<?php get_footer(); ?>
