<?php
/**
 * Template Name: Cookie Policy
 * Package: HackersShikkhok Theme
 */
declare(strict_types=1);

get_header();
?>
<main id="primary" class="hs-legal-page" style="background:var(--hs-bg,#080D17); color:var(--hs-text,#E8EEF7); min-height:100vh; padding:48px 20px;">
    <div style="margin:0 auto; max-width:920px; background:var(--hs-card-bg,#101827); border:1px solid var(--hs-border-subtle,#232E47); border-radius:20px; padding:38px;">
        <div style="border-bottom:1px solid var(--hs-border-subtle,#232E47); padding-bottom:20px; margin-bottom:28px;">
            <span style="font-size:12px; color:#20DCC5; font-family:var(--font-mono); text-transform:uppercase; letter-spacing:1px;">🍪 Browser Storage &amp; Advertising Policy</span>
            <h1 style="font-size:clamp(1.75rem,3vw,2.25rem); font-weight:900; margin:10px 0;">Cookie &amp; Local Storage Policy</h1>
            <p style="font-size:14px; color:var(--hs-text-muted,#94a3b8); margin:0;">Transparent explanation of essential cookies, theme preferences, and third-party advertising cookies.</p>
        </div>

        <div style="font-size:14px; line-height:1.8; color:var(--hs-text-muted,#cbd5e1); display:flex; flex-direction:column; gap:18px;">
            <section>
                <h2 style="color:#20DCC5; font-size:1.1rem; margin:0 0 6px;">1. Essential Functional Cookies &amp; Local Storage</h2>
                <p style="margin:0;">We use essential session cookies for authenticated academy accounts and local browser storage (`localStorage`) strictly on your device to remember your Dark/Light theme mode, notice dismissal state, and recently used tools.</p>
            </section>
            <section>
                <h2 style="color:#20DCC5; font-size:1.1rem; margin:0 0 6px;">2. Google AdSense &amp; Third-Party Vendors</h2>
                <p style="margin:0;">Third-party vendors, including Google, use cookies to serve ads based on a user's prior visits to HackersShikkhok or other websites. You may opt out of personalized advertising by visiting <a href="https://myadcenter.google.com/" target="_blank" rel="noopener noreferrer" style="color:#20DCC5;">Google Ads Settings</a>.</p>
            </section>
            <section>
                <h2 style="color:#20DCC5; font-size:1.1rem; margin:0 0 6px;">3. Tool Input Zero-Cookie Guarantee</h2>
                <p style="margin:0;">Text, code, or cryptographic strings processed inside our Verified Tools Hub are never stored in cookies or transmitted to external tracking servers.</p>
            </section>
        </div>
    </div>
</main>
<?php get_footer();
