<?php
/**
 * Template Name: Contact Us & Security Dispatch
 * Package: HackersShikkhok Theme
 */
declare(strict_types=1);

get_header();
?>
<main id="primary" class="hs-legal-page" style="background:var(--hs-bg,#080D17); color:var(--hs-text,#E8EEF7); min-height:100vh; padding:48px 20px;">
    <div style="margin:0 auto; max-width:920px; background:var(--hs-card-bg,#101827); border:1px solid var(--hs-border-subtle,#232E47); border-radius:20px; padding:38px;">
        <div style="border-bottom:1px solid var(--hs-border-subtle,#232E47); padding-bottom:20px; margin-bottom:28px;">
            <span style="font-size:12px; color:#20DCC5; font-family:var(--font-mono); text-transform:uppercase; letter-spacing:1px;">✉️ Direct Communication Channels</span>
            <h1 style="font-size:clamp(1.75rem,3vw,2.25rem); font-weight:900; margin:10px 0;">Contact HackersShikkhok</h1>
            <p style="font-size:14px; color:var(--hs-text-muted,#94a3b8); margin:0;">Editorial inquiries, bug reports, security disclosures, and academic support.</p>
        </div>

        <div style="display:grid; grid-template-columns:repeat(auto-fit,minmax(min(100%,260px),1fr)); gap:18px; margin-bottom:26px;">
            <div style="background:var(--hs-bg,#0B0F19); border:1px solid var(--hs-border-subtle,#232E47); border-radius:14px; padding:20px;">
                <h2 style="font-size:1rem; color:#20DCC5; margin:0 0 8px;">General &amp; Editorial Support</h2>
                <p style="font-size:13px; color:var(--hs-text-muted,#94a3b8); margin:0 0 8px;">Questions about courses, certificates, tool suggestions, or advertising compliance:</p>
                <a href="mailto:support@hackersshikkhok.com" style="font-weight:700; color:#20DCC5;">support@hackersshikkhok.com</a>
            </div>
            <div style="background:var(--hs-bg,#0B0F19); border:1px solid var(--hs-border-subtle,#232E47); border-radius:14px; padding:20px;">
                <h2 style="font-size:1rem; color:#20DCC5; margin:0 0 8px;">Founder &amp; Security Desk</h2>
                <p style="font-size:13px; color:var(--hs-text-muted,#94a3b8); margin:0 0 8px;">Direct outreach, DMCA notices, and responsible vulnerability disclosures:</p>
                <a href="mailto:hshikkhok@gmail.com" style="font-weight:700; color:#20DCC5;">hshikkhok@gmail.com</a>
            </div>
        </div>

        <p style="font-size:14px; color:var(--hs-text-muted,#94a3b8); margin:0;">
            Need quick technical help from the community? Post your question on our <a href="<?php echo esc_url( home_url( '/forum/' ) ); ?>" style="color:#20DCC5; font-weight:700;">Q&amp;A Community Forum</a>.
        </p>
    </div>
</main>
<?php get_footer();
