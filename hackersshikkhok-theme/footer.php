<?php
/**
 * Master Pro Responsive Footer Template - HackersShikkhok (v7.9.2)
 * Clean Light/Dark Contrast, 4-Column Desktop Grid & Balanced Symmetric Mobile Layout
 */
declare(strict_types=1);

$hs_verified_tools_count = 35;
if ( function_exists( 'hs_get_tools_catalog_summary_cached' ) ) {
    $hs_tools_summary = hs_get_tools_catalog_summary_cached();
    if ( ! empty( $hs_tools_summary['verified_count'] ) ) {
        $hs_verified_tools_count = (int) $hs_tools_summary['verified_count'];
    }
}
?>

<footer class="hs-site-footer" role="contentinfo">
    <div class="hs-footer-container">

        <!-- Column 1: Brand & Defensive Cyber Mission -->
        <div class="hs-footer-col hs-footer-brand-col">
            <div class="hs-footer-brand">
                <span class="hs-brand-mark hs-brand-mark--sm" aria-hidden="true">
                    <svg viewBox="0 0 28 32" width="16" height="19" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M14 2.5L24 6.6v8.1c0 6.7-4.3 12.2-10 14.8C8.3 26.9 4 21.4 4 14.7V6.6L14 2.5z" fill="currentColor" fill-opacity="0.16"/>
                        <path d="M10.5 12.6L7.8 15.5l2.7 2.9"/>
                        <path d="M17.5 12.6L20.2 15.5l-2.7 2.9"/>
                        <path d="M15.1 11.4l-2.2 8.2"/>
                    </svg>
                </span>
                <span class="hs-logo-text" style="color:var(--hs-text-main);">Hackers<span class="hs-brand-accent">Shikkhok</span></span>
            </div>
            <p class="hs-footer-desc" data-i18n="footer_about_desc">
                Practical Cybersecurity research, free engineering courses, and <?php echo esc_html( (string) $hs_verified_tools_count ); ?>+ privacy-first browser utilities built for learners &amp; practitioners.
            </p>
            <div class="hs-footer-meta-row">
                <span class="hs-footer-trust-line">100% Client-Side Tools · <?php echo esc_html( (string) $hs_verified_tools_count ); ?>+ Utilities · Global</span>
                <a href="https://youtube.com/@HackersShikkhok" target="_blank" rel="noopener noreferrer" class="hs-yt-sub-cta">
                    ▶ Follow @HackersShikkhok
                </a>
            </div>
        </div>

        <!-- Column 2: Knowledge & Academy Tracks -->
        <div class="hs-footer-col">
            <h2 class="hs-footer-heading" data-i18n="footer_faculties_title">Academy &amp; Topics</h2>
            <ul class="hs-footer-links">
                <li><a href="<?php echo esc_url( home_url( '/courses/faculty/cyber-defense/' ) ); ?>">Cybersecurity &amp; Defense</a></li>
                <li><a href="<?php echo esc_url( home_url( '/courses/faculty/fullstack-wordpress/' ) ); ?>">WordPress &amp; Full-Stack</a></li>
                <li><a href="<?php echo esc_url( home_url( '/courses/faculty/python-automation/' ) ); ?>">Python, Linux &amp; DevSecOps</a></li>
                <li><a href="<?php echo esc_url( home_url( '/courses/faculty/ai-systems/' ) ); ?>">Applied AI &amp; Safety</a></li>
                <li><a href="<?php echo esc_url( home_url( '/categories/' ) ); ?>">All Article Categories</a></li>
                <li><a href="<?php echo esc_url( home_url( '/tutorials/' ) ); ?>">Step-by-Step Tutorials</a></li>
            </ul>
        </div>

        <!-- Column 3: Platform Hubs & Tools -->
        <div class="hs-footer-col">
            <h2 class="hs-footer-heading" data-i18n="footer_platform_title">Platform Hubs</h2>
            <ul class="hs-footer-links">
                <li><a href="<?php echo esc_url( home_url( '/tools/' ) ); ?>" class="hs-footer-link-accent">Verified Tools (<?php echo esc_html( (string) $hs_verified_tools_count ); ?>+)</a></li>
                <li><a href="<?php echo esc_url( home_url( '/courses/' ) ); ?>">Cyber Academy Courses</a></li>
                <li><a href="<?php echo esc_url( home_url( '/forum/' ) ); ?>">Community Q&amp;A Forum</a></li>
                <li><a href="<?php echo esc_url( home_url( '/notices/' ) ); ?>">Official Notices</a></li>
                <li><a href="<?php echo esc_url( home_url( '/verify-certificate/' ) ); ?>">Verify Certificate</a></li>
                <li><a href="<?php echo esc_url( home_url( '/dashboard/' ) ); ?>">Member Dashboard</a></li>
            </ul>
        </div>

        <!-- Column 4: Legal & Trust Governance -->
        <div class="hs-footer-col hs-footer-legal-col">
            <h2 class="hs-footer-heading" data-i18n="footer_legal_title">Trust &amp; Governance</h2>
            <ul class="hs-footer-links hs-footer-links--legal">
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
    <div class="hs-footer-bottom">
        <div class="hs-footer-bottom-inner">
            <div class="hs-copyright-text">
                &copy; <?php echo esc_html( date( 'Y' ) ); ?> <strong>HackersShikkhok</strong>. All Rights Reserved.
            </div>
            <div class="hs-footer-bottom-links">
                <a href="<?php echo esc_url( home_url( '/privacy/' ) ); ?>">Privacy</a>
                <a href="<?php echo esc_url( home_url( '/terms/' ) ); ?>">Terms</a>
                <a href="<?php echo esc_url( home_url( '/cookie-policy/' ) ); ?>">Cookies</a>
                <a href="<?php echo esc_url( home_url( '/editorial-guidelines/' ) ); ?>">Editorial</a>
                <a href="<?php echo esc_url( home_url( '/disclaimer/' ) ); ?>">Disclaimer</a>
                <a href="<?php echo esc_url( home_url( '/sitemap/' ) ); ?>">Sitemap</a>
            </div>
        </div>
    </div>
</footer>

<!-- Cyber AI Chatbot Drawer / Modal (Lazy-rendered on logged-in / academy / assistant routes) -->
<?php
if ( hs_is_module_enabled( 'enable_ai_tutor' )
    && ( is_user_logged_in() || is_singular( array( 'hs_course', 'hs_cyber_lab' ) ) || is_page( array( 'academy', 'dashboard', 'ai-assistant' ) ) )
) {
    get_template_part( 'template-parts/ai-chatbot-modal' );
}
?>

<!-- Unified Mobile App Bottom Navigation Dock -->
<?php get_template_part( 'template-parts/mobile-nav' ); ?>

<?php wp_footer(); ?>
</body>
</html>
