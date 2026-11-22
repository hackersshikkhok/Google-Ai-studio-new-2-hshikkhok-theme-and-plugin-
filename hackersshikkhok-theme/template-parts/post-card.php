<?php
/**
 * Backward-compatible post card delegate using the 7-variant card engine.
 */

declare(strict_types=1);

$variant = isset( $args['variant'] ) ? (string) $args['variant'] : 'standard';
$opts    = isset( $args['opts'] ) && is_array( $args['opts'] ) ? $args['opts'] : array();
$pid     = get_the_ID();

if ( $pid && function_exists( 'hs_render_card' ) ) {
    hs_render_card( $pid, $variant, $opts );
}
