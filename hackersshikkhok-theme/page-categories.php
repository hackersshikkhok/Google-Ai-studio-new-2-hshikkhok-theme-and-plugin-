<?php
/**
 * Template Name: HackersShikkhok Unified Categories Directory
 * Route: /categories/
 * Mobile-First · Light/Dark Auto Parity · Unified Design System
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

get_header();

$groups = class_exists( '\\HackersShikkhok\\Theme\\Modules\\Platform\\CategoryArchitecture' )
    ? \HackersShikkhok\Theme\Modules\Platform\CategoryArchitecture::get_all_directory_groups()
    : array();
?>

<main id="primary" class="site-main hs-categories-directory hs-portal-shell">
    <div class="hs-portal-container">

        <nav class="hs-breadcrumb" aria-label="Breadcrumb">
            <a href="<?php echo esc_url( home_url( '/' ) ); ?>">Home</a>
            <span>/</span>
            <span style="color:var(--hs-text-main);font-weight:700;">Categories Directory</span>
        </nav>

        <header class="hs-portal-hero" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:18px;">
            <div style="max-width:720px;">
                <span class="hs-portal-kicker">TAXONOMY ARCHITECTURE · KNOWLEDGE &amp; LABS</span>
                <h1 class="hs-portal-title">All Knowledge Pillars, Tool Suites &amp; Academy Tracks</h1>
                <p class="hs-portal-subtitle">
                    Navigate structured tutorials, verified browser engineering tools, and defensive cybersecurity courses curated cleanly across all four pillars.
                </p>
            </div>
            <div style="display:flex; gap:10px; flex-wrap:wrap; align-items:center;">
                <a href="<?php echo esc_url( home_url( '/tools/' ) ); ?>" class="hs-btn-pillar hs-btn-pillar--tools">⚡ Verified Tools</a>
                <a href="<?php echo esc_url( home_url( '/academy/' ) ); ?>" class="hs-btn-pillar hs-btn-pillar--academy">🎓 Open Academy</a>
            </div>
            <?php
            $has_og_eng = class_exists( '\\HackersShikkhok\\Theme\\Modules\\SEO\\SocialShareImageEngine' );
            if ( $has_og_eng ) :
                $dir_banner = \HackersShikkhok\Theme\Modules\SEO\SocialShareImageEngine::resolve_hub_og_image( 'categories' );
                if ( ! empty( $dir_banner['url'] ) ) :
            ?>
                <figure style="margin:6px 0 0; max-width:340px; flex:0 1 340px;">
                    <img src="<?php echo esc_url( (string) $dir_banner['url'] ); ?>"
                         alt="HackersShikkhok Categories, Tool Suites &amp; Academy Directory"
                         width="<?php echo (int) ( $dir_banner['width'] ?? 1200 ); ?>"
                         height="<?php echo (int) ( $dir_banner['height'] ?? 630 ); ?>"
                         decoding="async"
                         style="width:100%; height:auto; aspect-ratio:1200/630; border-radius:12px; object-fit:cover; display:block; border:1px solid var(--hs-border-line);" />
                </figure>
            <?php endif; endif; ?>
        </header>

        <?php foreach ( $groups as $group_key => $group ) : ?>
            <section style="margin-bottom:34px;" aria-labelledby="hs-dir-<?php echo esc_attr( $group_key ); ?>">
                <div style="display:flex; justify-content:space-between; align-items:flex-end; flex-wrap:wrap; gap:10px; margin-bottom:16px; padding-bottom:10px; border-bottom:1px solid var(--hs-border-line);">
                    <div>
                        <h2 id="hs-dir-<?php echo esc_attr( $group_key ); ?>" style="margin:0 0 4px; font-size:1.3rem; font-weight:800; color:var(--hs-text-main);">
                            <?php echo esc_html( (string) $group['title'] ); ?>
                        </h2>
                        <p style="margin:0; font-size:13px; color:var(--hs-text-muted);">
                            <?php echo esc_html( (string) $group['subtitle'] ); ?>
                        </p>
                    </div>
                    <span style="font-size:12px; font-family:var(--font-mono); color:var(--hs-text-muted); font-variant-numeric:tabular-nums;">
                        <?php echo count( $group['items'] ); ?> Tracks
                    </span>
                </div>

                <div class="hs-ds-grid hs-ds-grid--3">
                    <?php foreach ( $group['items'] as $item ) :
                        $cnt        = (int) ( $item['count'] ?? 0 );
                        $item_slug  = sanitize_key( (string) ( $item['slug'] ?? '' ) );
                        $item_thumb = '';
                        if ( $has_og_eng && '' !== $item_slug ) {
                            if ( 'tools' === $group_key ) {
                                $item_thumb = (string) ( \HackersShikkhok\Theme\Modules\SEO\SocialShareImageEngine::resolve_hub_og_image( 'tools', $item_slug )['url'] ?? '' );
                            } elseif ( 'academy' === $group_key ) {
                                $item_thumb = (string) ( \HackersShikkhok\Theme\Modules\SEO\SocialShareImageEngine::resolve_hub_og_image( 'courses', $item_slug )['url'] ?? '' );
                            } else {
                                $p_term = get_term_by( 'slug', $item_slug, 'category' );
                                $item_thumb = ( $p_term instanceof \WP_Term )
                                    ? (string) ( \HackersShikkhok\Theme\Modules\SEO\SocialShareImageEngine::resolve_term_og_image( $p_term )['url'] ?? '' )
                                    : (string) ( \HackersShikkhok\Theme\Modules\SEO\SocialShareImageEngine::resolve_hub_og_image( 'categories', $item_slug )['url'] ?? '' );
                            }
                        }
                    ?>
                        <a href="<?php echo esc_url( (string) $item['url'] ); ?>" class="hs-card hs-card--standard" style="text-decoration:none;">
                            <div>
                                <?php if ( '' !== $item_thumb ) : ?>
                                    <div style="border-radius:10px; overflow:hidden; margin-bottom:10px; border:1px solid var(--hs-border-line);">
                                        <img src="<?php echo esc_url( $item_thumb ); ?>"
                                             alt="<?php echo esc_attr( (string) $item['name'] ); ?>"
                                             width="1200" height="630"
                                             loading="lazy" decoding="async"
                                             style="width:100%; height:auto; aspect-ratio:1200/630; object-fit:cover; display:block;" />
                                    </div>
                                <?php endif; ?>
                                <div class="hs-card__top" style="margin-bottom:8px;">
                                    <span style="font-size:22px;" aria-hidden="true"><?php echo esc_html( (string) $item['icon'] ); ?></span>
                                    <?php if ( $cnt > 0 ) : ?>
                                        <span class="hs-card__badge"><?php echo number_format( $cnt ); ?> items</span>
                                    <?php else : ?>
                                        <span class="hs-card__type-tag">Active Track</span>
                                    <?php endif; ?>
                                </div>
                                <h3 class="hs-card__title" style="margin:0 0 6px;">
                                    <?php echo esc_html( (string) $item['name'] ); ?>
                                </h3>
                                <p class="hs-card__excerpt" style="-webkit-line-clamp:3;">
                                    <?php echo esc_html( (string) $item['desc'] ); ?>
                                </p>
                            </div>
                            <div class="hs-card__foot">
                                <span>Explore Track</span>
                                <span class="hs-card__cta" aria-hidden="true">Browse →</span>
                            </div>
                        </a>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endforeach; ?>

    </div>
</main>

<?php
get_footer();
