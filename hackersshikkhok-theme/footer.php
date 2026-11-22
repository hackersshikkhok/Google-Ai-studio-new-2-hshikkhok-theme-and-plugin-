<?php
/**
 * Master Pro Responsive Footer Template - HackersShikkhok (v6.0.0)
 * Brand: HackersShikkhok (https://hackersshikkhok.com)
 * Clean Theme-Aware Light/Dark Contrast, 2-Col Mobile Footer Grid, Zero Broken Colors
 */
declare(strict_types=1);

$hs_verified_tools_count = 35;
if ( class_exists( '\HackersShikkhok\Theme\Modules\Tools\UniversalToolRegistry' ) ) {
    $hs_tool_stats = \HackersShikkhok\Theme\Modules\Tools\UniversalToolRegistry::get_quarantine_stats();
    if ( ! empty( $hs_tool_stats['verified_active'] ) ) {
        $hs_verified_tools_count = (int) $hs_tool_stats['verified_active'];
    }
}
?>

<footer class="hs-site-footer">
    <div class="hs-footer-container">

        <!-- Column 1: Brand & Defensive Cyber Mission -->
        <div class="hs-footer-col hs-footer-brand-col">
            <div class="hs-footer-brand">
                <span class="hs-logo-icon" aria-hidden="true">🛡️</span>
                <span class="hs-logo-text" style="color:var(--hs-text-main);">Hackers<span style="color:var(--hs-accent-primary);">Shikkhok</span></span>
            </div>
            <p class="hs-footer-desc" data-i18n="footer_about_desc">
                Open-access platform for practical Cybersecurity guides, free interactive engineering courses, and <?php echo esc_html( (string) $hs_verified_tools_count ); ?>+ verified client-side browser utilities.
            </p>
            <div class="hs-footer-trust-line" style="display:flex;flex-wrap:wrap;gap:8px 12px;font-size:12px;color:var(--hs-text-muted);font-family:var(--font-mono);margin:10px 0 14px;">
                <span>100% Browser Private</span>
                <span aria-hidden="true">·</span>
                <span><?php echo esc_html( (string) $hs_verified_tools_count ); ?>+ Verified Tools</span>
                <span aria-hidden="true">·</span>
                <span>Bangladesh &amp; Global</span>
            </div>
            <div class="hs-footer-yt-card" style="background:var(--hs-bg-elevated);border:1px solid var(--hs-border-line);">
                <div style="font-size:12px;font-weight:700;color:var(--hs-text-main);margin-bottom:6px;">Official Video Channel</div>
                <a href="https://youtube.com/@HackersShikkhok" target="_blank" rel="noopener noreferrer" class="hs-yt-sub-cta">
                    ▶ @HackersShikkhok
                </a>
            </div>
        </div>

        <!-- Column 2: Knowledge & Academy Tracks -->
        <div class="hs-footer-col">
            <h3 class="hs-footer-heading" data-i18n="footer_faculties_title">Academy &amp; Topics</h3>
            <ul class="hs-footer-links">
                <li><a href="<?php echo esc_url( home_url( '/courses/faculty/cyber-defense/' ) ); ?>">Cybersecurity &amp; Defense</a></li>
                <li><a href="<?php echo esc_url( home_url( '/courses/faculty/fullstack-wordpress/' ) ); ?>">WordPress &amp; Full-Stack</a></li>
                <li><a href="<?php echo esc_url( home_url( '/courses/faculty/python-automation/' ) ); ?>">Python, Linux &amp; DevSecOps</a></li>
                <li><a href="<?php echo esc_url( home_url( '/courses/faculty/ai-systems/' ) ); ?>">Applied AI &amp; Prompt Safety</a></li>
                <li><a href="<?php echo esc_url( home_url( '/categories/' ) ); ?>">All Article Categories</a></li>
                <li><a href="<?php echo esc_url( home_url( '/tutorials/' ) ); ?>">Step-by-Step Tutorials</a></li>
            </ul>
        </div>

        <!-- Column 3: Platform Hubs & Tools -->
        <div class="hs-footer-col">
            <h3 class="hs-footer-heading" data-i18n="footer_platform_title">Platform Hubs</h3>
            <ul class="hs-footer-links">
                <li><a href="<?php echo esc_url( home_url( '/tools/' ) ); ?>" style="color:var(--hs-accent-primary) !important;font-weight:700;">Verified Tools (<?php echo esc_html( (string) $hs_verified_tools_count ); ?>+)</a></li>
                <li><a href="<?php echo esc_url( home_url( '/courses/' ) ); ?>">Cyber Academy Courses</a></li>
                <li><a href="<?php echo esc_url( home_url( '/forum/' ) ); ?>">Community Q&amp;A Forum</a></li>
                <li><a href="<?php echo esc_url( home_url( '/notices/' ) ); ?>">Official Notices</a></li>
                <li><a href="<?php echo esc_url( home_url( '/verify-certificate/' ) ); ?>">Verify Certificate</a></li>
                <li><a href="<?php echo esc_url( home_url( '/dashboard/' ) ); ?>">Member Dashboard</a></li>
            </ul>
        </div>

        <!-- Column 4: Legal & Trust Governance -->
        <div class="hs-footer-col">
            <h3 class="hs-footer-heading" data-i18n="footer_legal_title">Trust &amp; Governance</h3>
            <ul class="hs-footer-links">
                <li><a href="<?php echo esc_url( home_url( '/about-us/' ) ); ?>">About Us</a></li>
                <li><a href="<?php echo esc_url( home_url( '/contact-us/' ) ); ?>">Contact Us</a></li>
                <li><a href="<?php echo esc_url( home_url( '/privacy/' ) ); ?>">Privacy Policy</a></li>
                <li><a href="<?php echo esc_url( home_url( '/terms/' ) ); ?>">Terms of Service</a></li>
                <li><a href="<?php echo esc_url( home_url( '/disclaimer/' ) ); ?>">Disclaimer</a></li>
                <li><a href="<?php echo esc_url( home_url( '/dmca/' ) ); ?>">DMCA Policy</a></li>
            </ul>
        </div>

    </div>

    <!-- Bottom Copyright & Attributions Bar -->
    <div class="hs-footer-bottom" style="border-top:1px solid var(--hs-border-line);">
        <div class="hs-footer-bottom-inner">
            <div class="hs-copyright-text">
                &copy; <?php echo esc_html( date( 'Y' ) ); ?> <strong>HackersShikkhok</strong>. All Rights Reserved.
            </div>
            <div class="hs-footer-bottom-links">
                <a href="<?php echo esc_url( home_url( '/privacy/' ) ); ?>">Privacy</a>
                <span>·</span>
                <a href="<?php echo esc_url( home_url( '/terms/' ) ); ?>">Terms</a>
                <span>·</span>
                <a href="<?php echo esc_url( home_url( '/cookie-policy/' ) ); ?>">Cookies</a>
                <span>·</span>
                <a href="<?php echo esc_url( home_url( '/editorial-guidelines/' ) ); ?>">Editorial</a>
                <span>·</span>
                <a href="<?php echo esc_url( home_url( '/disclaimer/' ) ); ?>">Disclaimer</a>
                <span>·</span>
                <a href="<?php echo esc_url( home_url( '/sitemap/' ) ); ?>">Sitemap</a>
            </div>
        </div>
    </div>
</footer>

<!-- Cyber AI Chatbot Drawer / Modal -->
<?php get_template_part( 'template-parts/ai-chatbot-modal' ); ?>

<!-- Unified Mobile App Bottom Navigation Dock -->
<?php get_template_part( 'template-parts/mobile-nav' ); ?>

<?php wp_footer(); ?>
</body>
</html>
