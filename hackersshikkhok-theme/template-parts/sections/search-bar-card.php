<?php
/**
 * Modular Homepage Search Bar Card Section
 * Placed above Featured/Latest Posts (order & visibility controlled from Admin).
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
?>
<section id="hs-home-search-sec" class="hs-hub-section hs-sec-search_bar" aria-label="Search Platform">
    <div class="hs-home-search-card">
        <?php get_template_part( 'template-parts/search-box', null, array( 'mode' => 'home_card' ) ); ?>
    </div>
</section>
