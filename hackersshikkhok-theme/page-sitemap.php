<?php
/**
 * Template Name: HTML Master Sitemap & Architecture Directory
 * Description: Human-friendly and AI-readable comprehensive directory of all tools, courses, centers and hubs.
 * Package: HackersShikkhok Theme
 */

declare(strict_types=1);

get_header();
?>
<main id="primary" class="hs-sitemap-page" style="background:var(--hs-bg); color:var(--hs-text-main); min-height:100vh; padding:50px 20px;">
    <div style="margin:0 auto; max-width:1200px;">
        <div style="text-align:center; margin-bottom:50px;">
            <div style="display:inline-block; padding:6px 16px; border-radius:9999px; background:var(--hs-platform-tools-soft); border:1px solid var(--hs-platform-tools); color:var(--hs-platform-tools); font-size:12px; font-weight:800; text-transform:uppercase; letter-spacing:1px; margin-bottom:15px;">
                🗺️ Full Architecture &amp; Crawl Directory
            </div>
            <h1 style="font-size:36px; font-weight:900; color:var(--hs-text-main); margin-bottom:15px;">
                Master Sitemap &amp; Index Directory
            </h1>
            <p style="font-size:15px; color:var(--hs-text-muted); max-width:700px; margin:0 auto;">
                Comprehensive structural directory of all platforms, academic faculties, security centers, and developer utilities for visitors, search engines, and AI agents.
            </p>
        </div>

        <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(280px, 1fr)); gap:24px;">
            <!-- Category 1 -->
            <div style="background:var(--hs-card-bg); border:1px solid var(--hs-border-line); border-radius:16px; padding:24px; box-shadow:var(--hs-shadow-card);">
                <h3 style="font-size:18px; font-weight:800; color:var(--hs-platform-tools); margin-bottom:15px; border-bottom:1px solid var(--hs-border-line); padding-bottom:10px;">
                    🎯 Core Centers &amp; Academy
                </h3>
                <ul style="list-style:none; padding:0; margin:0; line-height:2.2; font-size:14px; color:var(--hs-text-muted);">
                    <li><a href="<?php echo esc_url( home_url('/') ); ?>" style="color:var(--hs-text-main); text-decoration:none;">🏠 Homepage &amp; Threat Portal</a></li>
                    <li><a href="<?php echo esc_url( home_url('/academy/') ); ?>" style="color:var(--hs-platform-tools); text-decoration:none; font-weight:600;">🎓 Cyber Defense Academy &amp; CTF</a></li>
                    <li><a href="<?php echo esc_url( home_url('/cyber-command/') ); ?>" style="color:var(--hs-text-main); text-decoration:none;">⚡ Cyber Command Center &amp; Threat Feed</a></li>
                    <li><a href="<?php echo esc_url( home_url('/tools/') ); ?>" style="color:var(--hs-text-main); text-decoration:none;">🧪 Verified Developer Tools Lab</a></li>
                    <li><a href="<?php echo esc_url( home_url('/platform-center/') ); ?>" style="color:var(--hs-platform-tools); text-decoration:none; font-weight:600;">🚀 Platform Center &amp; Studio Hub</a></li>
                    <li><a href="<?php echo esc_url( home_url('/app-maker/') ); ?>" style="color:var(--hs-text-main); text-decoration:none;">📱 Website to Android APK Maker</a></li>
                    <li><a href="<?php echo esc_url( home_url('/verify-certificate/') ); ?>" style="color:var(--hs-text-main); text-decoration:none;">📜 Certificate Verification Portal</a></li>
                </ul>
            </div>

            <!-- Category 2 -->
            <div style="background:var(--hs-card-bg); border:1px solid var(--hs-border-line); border-radius:16px; padding:24px; box-shadow:var(--hs-shadow-card);">
                <h3 style="font-size:18px; font-weight:800; color:var(--hs-platform-academy); margin-bottom:15px; border-bottom:1px solid var(--hs-border-line); padding-bottom:10px;">
                    💼 Services &amp; Advisory
                </h3>
                <ul style="list-style:none; padding:0; margin:0; line-height:2.2; font-size:14px; color:var(--hs-text-muted);">
                    <li><a href="<?php echo esc_url( home_url('/services/') ); ?>" style="color:var(--hs-platform-academy); text-decoration:none; font-weight:600;">🛡️ Professional Security Services</a></li>
                    <li><a href="<?php echo esc_url( home_url('/services/#vapt') ); ?>" style="color:var(--hs-text-main); text-decoration:none;">🔍 VAPT &amp; Penetration Testing Audit</a></li>
                    <li><a href="<?php echo esc_url( home_url('/services/#malware') ); ?>" style="color:var(--hs-text-main); text-decoration:none;">🧹 WordPress Malware Recovery</a></li>
                    <li><a href="<?php echo esc_url( home_url('/services/#hardening') ); ?>" style="color:var(--hs-text-main); text-decoration:none;">☁️ Cloud Server Hardening</a></li>
                    <li><a href="<?php echo esc_url( home_url('/advisory/') ); ?>" style="color:var(--hs-platform-academy); text-decoration:none; font-weight:600;">💡 Strategic Advisory &amp; Mentorship</a></li>
                    <li><a href="<?php echo esc_url( home_url('/advisory/#join') ); ?>" style="color:var(--hs-text-main); text-decoration:none;">🤝 Join as Faculty Advisor</a></li>
                </ul>
            </div>

            <!-- Category 3 -->
            <div style="background:var(--hs-card-bg); border:1px solid var(--hs-border-line); border-radius:16px; padding:24px; box-shadow:var(--hs-shadow-card);">
                <h3 style="font-size:18px; font-weight:800; color:var(--hs-accent-red); margin-bottom:15px; border-bottom:1px solid var(--hs-border-line); padding-bottom:10px;">
                    ⚖️ Legal, Policy &amp; Compliance
                </h3>
                <ul style="list-style:none; padding:0; margin:0; line-height:2.2; font-size:14px; color:var(--hs-text-muted);">
                    <li><a href="<?php echo esc_url( home_url('/privacy-policy/') ); ?>" style="color:var(--hs-accent-red); text-decoration:none; font-weight:600;">🔒 Privacy Policy (GDPR/CCPA)</a></li>
                    <li><a href="<?php echo esc_url( home_url('/terms-of-service/') ); ?>" style="color:var(--hs-text-main); text-decoration:none;">⚖️ Terms of Service &amp; Ethical Charter</a></li>
                    <li><a href="<?php echo esc_url( home_url('/disclaimer/') ); ?>" style="color:var(--hs-text-main); text-decoration:none;">⚠️ Legal Disclaimer &amp; Fair Use</a></li>
                    <li><a href="<?php echo esc_url( home_url('/dmca/') ); ?>" style="color:var(--hs-text-main); text-decoration:none;">🛡️ DMCA &amp; Copyright Policy</a></li>
                    <li><a href="<?php echo esc_url( home_url('/sitemap/') ); ?>" style="color:var(--hs-accent-red); text-decoration:none; font-weight:600;">🗺️ HTML Master Sitemap</a></li>
                </ul>
            </div>

            <!-- Category 4 -->
            <div style="background:var(--hs-card-bg); border:1px solid var(--hs-border-line); border-radius:16px; padding:24px; box-shadow:var(--hs-shadow-card);">
                <h3 style="font-size:18px; font-weight:800; color:var(--hs-accent-emerald); margin-bottom:15px; border-bottom:1px solid var(--hs-border-line); padding-bottom:10px;">
                    ⚡ Academic Faculties
                </h3>
                <ul style="list-style:none; padding:0; margin:0; line-height:2.2; font-size:14px; color:var(--hs-text-muted);">
                    <li><a href="<?php echo esc_url( home_url('/academy/?cat=cybersecurity') ); ?>" style="color:var(--hs-accent-emerald); text-decoration:none; font-weight:600;">🛡️ Cybersecurity &amp; Ethical Hacking</a></li>
                    <li><a href="<?php echo esc_url( home_url('/academy/?cat=web-dev') ); ?>" style="color:var(--hs-text-main); text-decoration:none;">💻 Full-Stack Web &amp; Software Systems</a></li>
                    <li><a href="<?php echo esc_url( home_url('/academy/?cat=ai-ml') ); ?>" style="color:var(--hs-text-main); text-decoration:none;">🤖 Artificial Intelligence &amp; Autonomous Bots</a></li>
                    <li><a href="<?php echo esc_url( home_url('/academy/?cat=networking') ); ?>" style="color:var(--hs-text-main); text-decoration:none;">🌐 Cloud Infrastructure &amp; Linux Hardening</a></li>
                    <li><a href="<?php echo esc_url( home_url('/academy/?cat=reverse-eng') ); ?>" style="color:var(--hs-text-main); text-decoration:none;">🔬 Reverse Engineering &amp; Binary Analysis</a></li>
                </ul>
            </div>
        </div>
    </div>
</main>
<?php get_footer(); ?>
