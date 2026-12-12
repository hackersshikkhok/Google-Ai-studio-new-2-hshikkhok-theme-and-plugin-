<?php
declare(strict_types=1);
get_header();
?>
<main id="primary" class="site-main hs-portal-shell hs-404-recovery">
    <div class="hs-portal-container" style="max-width:740px; padding-top:42px; padding-bottom:56px;">
        <section class="hs-surface-card" style="padding:clamp(26px, 4vw, 42px); border-radius:20px; text-align:center;">
            <span class="hs-portal-kicker hs-portal-kicker--tools">404 · PAGE NOT FOUND</span>
            <h1 class="hs-portal-title" style="margin:14px 0 10px; font-size:clamp(1.65rem, 4vw, 2.2rem);">Resource Not Found</h1>
            <p class="hs-portal-subtitle" style="margin:0 auto 24px; max-width:520px;">Explore our Cybersecurity Academy, Community Q&amp;A Forum, Knowledge Categories, or Verified Browser Tools Lab below.</p>
            <div style="margin-bottom:24px; max-width:520px; margin-left:auto; margin-right:auto;"><?php get_search_form(); ?></div>
            <div style="display:flex; justify-content:center; gap:10px; flex-wrap:wrap;">
                <a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="hs-btn-pillar">🏠 Home</a>
                <a href="<?php echo esc_url( home_url( '/courses/' ) ); ?>" class="hs-btn-pillar hs-btn-pillar--academy">🎓 Academy Courses</a>
                <a href="<?php echo esc_url( home_url( '/tools/' ) ); ?>" class="hs-btn-pillar hs-btn-pillar--tools">⚡ Verified Tools</a>
                <a href="<?php echo esc_url( home_url( '/forum/' ) ); ?>" class="hs-btn-ghost">💬 Community Forum</a>
            </div>
        </section>
    </div>
</main>
<?php
get_footer();
