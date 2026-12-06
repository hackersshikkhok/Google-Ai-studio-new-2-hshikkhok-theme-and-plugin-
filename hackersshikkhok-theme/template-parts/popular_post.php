<?php
/**
 * Modular Popular Posts Section & Card Delegate
 * Renders ranked popular editorial cards with tabular rank indicator.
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
        hs_render_card( $pid, 'compact', $opts );
    }
    return;
}

$posts     = is_array( $args['posts'] ?? null ) ? $args['posts'] : array();
$variant   = (string) ( $args['variant'] ?? 'standard' );
$card_opts = is_array( $args['card_opts'] ?? null ) ? $args['card_opts'] : array();
if ( empty( $posts ) ) {
    return;
}

$layouts = function_exists( 'hs_get_section_card_layout_settings' )
    ? hs_get_section_card_layout_settings( 'popular' )
    : array( 'desktop' => 'vertical_top', 'mobile' => 'spotlight_right' );

$card_opts['section_key']    = 'popular';
$card_opts['desktop_layout'] = $layouts['desktop'];
$card_opts['mobile_layout']  = $layouts['mobile'];
?>
<section id="hs-popular-posts-sec" class="hs-hub-section hs-sec-popular_posts" aria-label="Popular Posts">
    <div class="hs-sec-shell hs-sec-shell--editorial">
        <?php
        if ( function_exists( 'hs_render_section_header' ) ) {
            hs_render_section_header( 'Popular Posts', '', '', '', 'editorial', '🔥' );
        }
        ?>
        <div class="hs-ds-grid hs-popular-grid">
            <?php foreach ( $posts as $p_idx => $pp ) :
                $opts                 = $card_opts;
                $opts['priority_img'] = ( 0 === $p_idx && empty( $GLOBALS['hs_lcp_card_marked'] ) );
                $opts['class']        = trim( (string) ( $opts['class'] ?? '' ) . ' hs-popular-card-item' );
                if ( function_exists( 'hs_render_card' ) ) {
                    hs_render_card( $pp, $variant, $opts );
                }
            endforeach; ?>
        </div>
    </div>
</section>
