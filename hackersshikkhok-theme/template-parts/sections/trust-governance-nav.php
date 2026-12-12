<?php
/**
 * Shared Trust & Governance Navigation Partial
 * Cross-links all 8 AdSense trust pages cleanly with active route state.
 *
 * @var array<string,mixed> $args
 */
declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

$active_slug = sanitize_key( (string) ( $args['active'] ?? '' ) );

$trust_pages = array(
    'about-us'             => array( 'label' => 'About Us', 'path' => '/about-us/' ),
    'contact-us'           => array( 'label' => 'Contact Dispatch', 'path' => '/contact-us/' ),
    'editorial-guidelines' => array( 'label' => 'Editorial & Corrections Policy', 'path' => '/editorial-guidelines/' ),
    'privacy'              => array( 'label' => 'Privacy Policy', 'path' => '/privacy/' ),
    'cookie-policy'        => array( 'label' => 'Cookie & Storage Policy', 'path' => '/cookie-policy/' ),
    'terms'                => array( 'label' => 'Terms of Service', 'path' => '/terms/' ),
    'disclaimer'           => array( 'label' => 'Ethical Disclaimer', 'path' => '/disclaimer/' ),
    'dmca'                 => array( 'label' => 'DMCA & Copyright', 'path' => '/dmca/' ),
);
?>
<nav class="hs-trust-nav" aria-label="Platform Trust and Legal Directory">
    <div class="hs-trust-nav-label">Platform Trust &amp; Compliance Directory</div>
    <div class="hs-trust-nav-grid">
        <?php foreach ( $trust_pages as $slug => $item ) :
            $is_active = ( $slug === $active_slug );
        ?>
            <a href="<?php echo esc_url( home_url( $item['path'] ) ); ?>"
               class="hs-trust-link<?php echo $is_active ? ' is-active' : ''; ?>"
               <?php echo $is_active ? 'aria-current="page"' : ''; ?>>
                <?php echo esc_html( $item['label'] ); ?>
            </a>
        <?php endforeach; ?>
    </div>
</nav>
