<?php
/**
 * Template Name: Editorial Guidelines & Quality Policy
 * Package: HackersShikkhok Theme
 */
declare(strict_types=1);

get_header();
?>
<main id="primary" class="hs-legal-page" style="background:var(--hs-bg,#080D17); color:var(--hs-text,#E8EEF7); min-height:100vh; padding:48px 20px;">
    <div style="margin:0 auto; max-width:920px; background:var(--hs-card-bg,#101827); border:1px solid var(--hs-border-subtle,#232E47); border-radius:20px; padding:38px;">
        <div style="border-bottom:1px solid var(--hs-border-subtle,#232E47); padding-bottom:20px; margin-bottom:28px;">
            <span style="font-size:12px; color:#20DCC5; font-family:var(--font-mono); text-transform:uppercase; letter-spacing:1px;">📘 Publishing Standards</span>
            <h1 style="font-size:clamp(1.75rem,3vw,2.25rem); font-weight:900; margin:10px 0;">Editorial Guidelines &amp; Security Ethics</h1>
            <p style="font-size:14px; color:var(--hs-text-muted,#94a3b8); margin:0;">Quality standards enforced across articles, courses, Q&amp;A discussions, and developer utilities.</p>
        </div>

        <div style="font-size:14px; line-height:1.8; color:var(--hs-text-muted,#cbd5e1); display:flex; flex-direction:column; gap:18px;">
            <section>
                <h2 style="color:#20DCC5; font-size:1.1rem; margin:0 0 6px;">1. Original &amp; Practical Engineering Content</h2>
                <p style="margin:0;">All tutorials, cybersecurity walkthroughs, and tool guides must provide original explanations, accurate code examples, and real defensive or educational value without automated spam or scraped filler.</p>
            </section>
            <section>
                <h2 style="color:#20DCC5; font-size:1.1rem; margin:0 0 6px;">2. Defensive-Only Security Policy</h2>
                <p style="margin:0;">HackersShikkhok strictly prohibits publishing live malware payloads, unauthorized intrusion guides, or credential harvesting material. All security education is framed around authorized auditing, prevention, and hardening.</p>
            </section>
            <section>
                <h2 style="color:#20DCC5; font-size:1.1rem; margin:0 0 6px;">3. Verification &amp; Community Review</h2>
                <p style="margin:0;">Every tool listed in `/tools/` undergoes functional determinism verification, and community-submitted posts may be flagged for editorial review through our moderation controls.</p>
            </section>
        </div>
    </div>
</main>
<?php get_footer();
