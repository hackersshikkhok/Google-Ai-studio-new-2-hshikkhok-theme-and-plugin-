<?php
/**
 * Modular Pro Categories Grid Section
 * Clean 2-col mobile / 4-col desktop category cards with icon, accent tint & live article count.
 *
 * @var array<string,mixed> $args
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

$limit          = max( 2, min( 24, (int) ( $args['limit'] ?? 8 ) ) );
$selected_raw   = trim( (string) ( $args['selected_slugs'] ?? '' ) );
$selected_slugs = '' !== $selected_raw
    ? array_values( array_filter( array_map( 'sanitize_title', explode( ',', $selected_raw ) ) ) )
    : array();

$cat_list = class_exists( '\HackersShikkhok\Theme\Modules\Platform\CategoryArchitecture' )
    ? \HackersShikkhok\Theme\Modules\Platform\CategoryArchitecture::get_pillar_categories( false )
    : array();

// Fallback to WP categories if CategoryArchitecture returned empty
if ( empty( $cat_list ) ) {
    $wp_cats = get_categories( array( 'orderby' => 'count', 'order' => 'DESC', 'hide_empty' => false, 'number' => 24 ) );
    foreach ( $wp_cats as $wc ) {
        if ( 'uncategorized' === $wc->slug ) {
            continue;
        }
        $vis   = function_exists( 'hs_get_category_visual' ) ? hs_get_category_visual( $wc->slug ) : array( 'icon' => '📂', 'color' => '#2563EB' );
        $clink = get_category_link( (int) $wc->term_id );
        $cat_list[] = array(
            'slug'  => $wc->slug,
            'name'  => $wc->name,
            'icon'  => $vis['icon'],
            'url'   => is_wp_error( $clink ) ? home_url( '/category/' . rawurlencode( $wc->slug ) . '/' ) : (string) $clink,
            'count' => (int) $wc->count,
        );
    }
}

if ( ! empty( $selected_slugs ) ) {
    $indexed  = array();
    foreach ( $cat_list as $item ) {
        $indexed[ (string) ( $item['slug'] ?? '' ) ] = $item;
    }
    $filtered = array();
    foreach ( $selected_slugs as $slug ) {
        if ( isset( $indexed[ $slug ] ) ) {
            $filtered[] = $indexed[ $slug ];
        } else {
            $term = get_category_by_slug( $slug );
            if ( $term instanceof \WP_Term ) {
                $vis   = function_exists( 'hs_get_category_visual' ) ? hs_get_category_visual( $term->slug ) : array( 'icon' => '📂', 'color' => '#2563EB' );
                $clink = get_category_link( (int) $term->term_id );
                $filtered[] = array(
                    'slug'  => $term->slug,
                    'name'  => $term->name,
                    'icon'  => $vis['icon'],
                    'url'   => is_wp_error( $clink ) ? home_url( '/category/' . rawurlencode( $term->slug ) . '/' ) : (string) $clink,
                    'count' => (int) $term->count,
                );
            }
        }
    }
    if ( ! empty( $filtered ) ) {
        $cat_list = $filtered;
    }
}

$cat_list = array_slice( $cat_list, 0, $limit );
if ( empty( $cat_list ) ) {
    return;
}
?>
<section id="hs-categories-grid-sec" class="hs-hub-section hs-sec-pillars_directory" aria-label="Categories">
    <div class="hs-sec-shell hs-sec-shell--categories">
        <?php
        if ( function_exists( 'hs_render_section_header' ) ) {
            hs_render_section_header( 'Categories', '', '', '', 'editorial', '🗂️' );
        }
        ?>
        <div class="hs-cat-cards-grid">
            <?php foreach ( $cat_list as $c ) :
                $slug  = (string) ( $c['slug'] ?? '' );
                $vis   = function_exists( 'hs_get_category_visual' ) ? hs_get_category_visual( $slug ) : array( 'icon' => '📂', 'color' => '#2563EB' );
                $icon  = (string) ( $c['icon'] ?? $vis['icon'] );
                $color = (string) ( $vis['color'] ?? '#2563EB' );
                $cnt   = (int) ( $c['count'] ?? 0 );
            ?>
                <a href="<?php echo esc_url( (string) $c['url'] ); ?>"
                   class="hs-cat-card"
                   style="--hs-cat-tint: <?php echo esc_attr( $color ); ?>;">
                    <span class="hs-cat-card__icon" aria-hidden="true"><?php echo esc_html( $icon ); ?></span>
                    <div class="hs-cat-card__body">
                        <div class="hs-cat-card__title"><?php echo esc_html( (string) $c['name'] ); ?></div>
                        <div class="hs-cat-card__meta hs-tabular">
                            <?php echo $cnt > 0 ? esc_html( number_format( $cnt ) . ' Articles' ) : 'Explore'; ?>
                        </div>
                    </div>
                    <span class="hs-cat-card__arrow" aria-hidden="true">&rarr;</span>
                </a>
            <?php endforeach; ?>
        </div>
        <div class="hs-sec-footer-cta">
            <a href="<?php echo esc_url( home_url( '/categories/' ) ); ?>" class="hs-sec-footer-btn hs-sec-footer-btn--editorial">
                Explore All Categories &rarr;
            </a>
        </div>
    </div>
</section>
