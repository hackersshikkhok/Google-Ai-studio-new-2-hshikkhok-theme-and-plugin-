<?php
/**
 * Clean Numbered Pagination Bar Component
 *
 * @var array<string,mixed> $args
 */

declare(strict_types=1);

$current   = max( 1, (int) ( $args['current'] ?? 1 ) );
$total     = max( 1, (int) ( $args['total'] ?? 1 ) );
$base_url  = (string) ( $args['base_url'] ?? '' );
$query_arg = sanitize_key( (string) ( $args['query_arg'] ?? 'paged' ) );

if ( $total <= 1 ) {
    return;
}

$make_url = static function ( int $p ) use ( $base_url, $query_arg ): string {
    if ( '' !== $base_url ) {
        return $p <= 1 ? $base_url : add_query_arg( $query_arg, $p, $base_url );
    }
    return (string) get_pagenum_link( $p );
};

$start = max( 1, $current - 2 );
$end   = min( $total, $current + 2 );
?>
<nav class="hs-pagination-bar" aria-label="Pagination">
    <?php if ( $current > 1 ) : ?>
        <a href="<?php echo esc_url( $make_url( $current - 1 ) ); ?>" class="hs-page-pill">&larr; Prev</a>
    <?php endif; ?>

    <?php if ( $start > 1 ) : ?>
        <a href="<?php echo esc_url( $make_url( 1 ) ); ?>" class="hs-page-pill">1</a>
        <?php if ( $start > 2 ) : ?>
            <span class="hs-page-pill" aria-hidden="true">…</span>
        <?php endif; ?>
    <?php endif; ?>

    <?php for ( $i = $start; $i <= $end; $i++ ) : ?>
        <?php if ( $i === $current ) : ?>
            <span class="hs-page-pill is-current" aria-current="page"><?php echo (int) $i; ?></span>
        <?php else : ?>
            <a href="<?php echo esc_url( $make_url( $i ) ); ?>" class="hs-page-pill"><?php echo (int) $i; ?></a>
        <?php endif; ?>
    <?php endfor; ?>

    <?php if ( $end < $total ) : ?>
        <?php if ( $end < $total - 1 ) : ?>
            <span class="hs-page-pill" aria-hidden="true">…</span>
        <?php endif; ?>
        <a href="<?php echo esc_url( $make_url( $total ) ); ?>" class="hs-page-pill"><?php echo (int) $total; ?></a>
    <?php endif; ?>

    <?php if ( $current < $total ) : ?>
        <a href="<?php echo esc_url( $make_url( $current + 1 ) ); ?>" class="hs-page-pill">Next &rarr;</a>
    <?php endif; ?>
</nav>
