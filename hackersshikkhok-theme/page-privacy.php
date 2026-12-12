<?php
/**
 * Template Name: Privacy Policy & Data Protection
 * Description: AdSense, GDPR & CCPA compliant privacy policy with browser sandbox zero-telemetry guarantee.
 * Package: HackersShikkhok Theme
 */
declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

get_header();
?>
<main id="primary" class="hs-legal-shell">
    <div class="hs-legal-container">

        <nav class="hs-breadcrumb" aria-label="Breadcrumb">
            <a href="<?php echo esc_url( home_url( '/' ) ); ?>">Home</a>
            <span aria-hidden="true">/</span>
            <span style="color:var(--hs-text-main);font-weight:700;">Privacy Policy</span>
        </nav>

        <article class="hs-legal-card" style="border-top:3px solid var(--hs-platform-tools);">
            <header class="hs-legal-head">
                <span class="hs-legal-kicker">Official Legal &amp; Data Protection Charter</span>
                <h1 class="hs-legal-title">Privacy Policy &amp; Data Protection</h1>
                <p class="hs-legal-meta">
                    Last Updated: December 2026 · Google AdSense, GDPR &amp; CCPA Compliant
                </p>
            </header>

            <div class="hs-legal-body">
                <section>
                    <h2>1. Introduction &amp; Privacy Commitment</h2>
                    <p>
                        At <strong style="color:var(--hs-text-main);">HackersShikkhok (hackersshikkhok.com)</strong>, your data privacy and digital sovereignty come first. We follow a Zero-Trust privacy model and never sell, harvest, or broker personal identifying information from visitors, Academy learners, or tool users.
                    </p>
                </section>

                <section>
                    <h2>2. Client-Side Browser Sandbox Execution</h2>
                    <p>
                        Our online developer utilities, cryptographic encoders/decoders, CSS generators, JSON validators, and network calculators execute locally inside your browser runtime via client-side JavaScript, Web Workers, and WebAssembly. Your text inputs, hashes, certificates, and source code never leave your device or upload to our servers.
                    </p>
                </section>

                <section>
                    <h2>3. Cookies, Local Storage &amp; Google AdSense</h2>
                    <p>
                        To sustain free open-access tutorials, developer tools, and cybersecurity education, we partner with verified advertising providers including Google AdSense. Third-party vendors, including Google, use cookies (such as the DART cookie) to serve ads based on prior visits to this site or other sites across the web.
                    </p>
                    <p>
                        You can inspect or clear locally stored UI keys anytime via our <a href="<?php echo esc_url( home_url( '/cookie-policy/' ) ); ?>">Cookie &amp; Browser Storage Manager</a> or manage ad personalization directly in <a href="https://myadcenter.google.com/" target="_blank" rel="noopener noreferrer">Google My Ad Center</a>.
                    </p>
                </section>

                <section>
                    <h2>4. Student Accounts, Certificates &amp; Ledger Security</h2>
                    <p>
                        Registered learner accounts, course completion records, and HMAC-SHA256 certificate verifications store only minimal profile metadata needed to preserve your learning progress and validate issued credentials. Registered users retain the right to export or request account deletion anytime in accordance with GDPR and CCPA standards.
                    </p>
                </section>

                <section>
                    <h2>5. Contact Dispatch &amp; Server Logs</h2>
                    <p>
                        Messages submitted through our <a href="<?php echo esc_url( home_url( '/contact-us/' ) ); ?>">Contact Page</a> are used strictly to answer editorial inquiries, technical bug reports, or legal requests. Routine web server security logs (IP rate-limiting transients to stop spam or brute-force traffic) rotate automatically and are never shared with marketing brokers.
                    </p>
                </section>

                <section>
                    <h2>6. Data Protection Officer (DPO) Contact</h2>
                    <p>
                        For data access requests, erasure inquiries, or privacy questions, contact our security compliance desk:<br />
                        <strong style="color:var(--hs-text-main);">HackersShikkhok Security &amp; Privacy Governance</strong><br />
                        Email: <a href="mailto:hshikkhok@gmail.com">hshikkhok@gmail.com</a> / <a href="mailto:support@hackersshikkhok.com">support@hackersshikkhok.com</a>
                    </p>
                </section>
            </div>

            <?php get_template_part( 'template-parts/sections/trust-governance-nav', null, array( 'active' => 'privacy' ) ); ?>
        </article>
    </div>
</main>
<?php get_footer(); ?>
