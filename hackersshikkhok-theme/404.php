<?php
declare(strict_types=1);
get_header();
?>
<main class="hs-404-recovery" style="max-width:720px;margin:48px auto;padding:36px 24px;background:#101827;border:1px solid rgba(255,255,255,0.08);border-radius:20px;text-align:center;color:#f8fafc;">
    <h1 style="margin:0 0 12px;font-size:2rem;font-weight:900;">404 — Resource Not Found</h1>
    <p style="color:#94a3b8;margin:0 0 24px;line-height:1.6;">Explore our Platform Centers, Cyber Academy, Code Library, or Verified Browser Tools Lab below.</p>
    <div style="margin-bottom:24px;"><?php get_search_form(); ?></div>
    <div style="display:flex;justify-content:center;gap:12px;flex-wrap:wrap;">
        <a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="hs-btn-primary">🏠 Home</a>
        <a href="<?php echo esc_url( home_url( '/academy/' ) ); ?>" class="hs-btn-secondary">🎓 Academy</a>
        <a href="<?php echo esc_url( home_url( '/tools/' ) ); ?>" class="hs-btn-secondary">⚡ Verified Tools</a>
    </div>
</main>
<?php
get_footer();
