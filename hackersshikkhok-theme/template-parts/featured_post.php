<?php
/**
 * Modular Featured Posts Spotlight Section & Card Delegate
 * Supports curated category + pinned post selection from Homepage Builder.
 *
 * @var array<string,mixed> $args
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

$mode = (string) ( $args['mode'] ?? '' );
if ( 'section' !== $mode && empty( $args['posts'] ) ) {
    $pid  = get_the_ID();
    $opts = is_array( $args['opts'] ?? null ) ? $args['opts'] : array();
    if ( $pid && function_exists( 'hs_render_card' ) ) {
        hs_render_card( $pid, 'featured', $opts );
    }
    return;
}

$posts     = is_array( $args['posts'] ?? null ) ? $args['posts'] : array();
$variant   = (string) ( $args['variant'] ?? 'featured' );
$card_opts = is_array( $args['card_opts'] ?? null ) ? $args['card_opts'] : array();
$more_url  = (string) ( $args['more_url'] ?? home_url( '/categories/' ) );
if ( empty( $posts ) ) {
    return;
}

$layouts = function_exists( 'hs_get_section_card_layout_settings' )
    ? hs_get_section_card_layout_settings( 'featured' )
    : array( 'desktop' => 'vertical_top', 'mobile' => 'spotlight_right' );

$card_opts['section_key']    = 'featured';
$card_opts['desktop_layout'] = $layouts['desktop'];
$card_opts['mobile_layout']  = $layouts['mobile'];

$grid_cls = in_array( $layouts['desktop'], array( 'spotlight_left', 'spotlight_right', 'horizontal_left' ), true )
    ? 'hs-ds-grid hs-featured-grid hs-featured-grid--wide'
    : 'hs-ds-grid--3 hs-featured-grid';
?>
<section id="hs-featured-posts-sec" class="hs-hub-section hs-sec-featured_spotlight" aria-label="Featured Posts">
    <div class="hs-sec-shell hs-sec-shell--editorial">
        <?php
        if ( function_exists( 'hs_render_section_header' ) ) {
            hs_render_section_header( 'Featured Posts', '', '', '', 'editorial', '⭐' );
        }
        ?>
        <div class="<?php echo esc_attr( $grid_cls ); ?>">
            <?php foreach ( $posts as $idx => $sp ) :
                $opts                 = $card_opts;
                $opts['priority_img'] = ( 0 === $idx && empty( $GLOBALS['hs_lcp_card_marked'] ) );
                $opts['class']        = trim( (string) ( $opts['class'] ?? '' ) . ' hs-featured-card-item' . ( 0 === $idx ? ' is-lead-featured' : '' ) );
                if ( function_exists( 'hs_render_card' ) ) {
                    hs_render_card( $sp, $variant, $opts );
                }
            endforeach; ?>
        </div>
    </div>
</section>
