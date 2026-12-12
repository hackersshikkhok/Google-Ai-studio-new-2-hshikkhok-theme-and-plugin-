<?php
/**
 * Template Name: Legal Disclaimer & Fair Use
 * Description: AdSense-compliant disclaimer, educational fair use, non-liability statement.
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
            <span style="color:var(--hs-text-main);font-weight:700;">Legal Disclaimer</span>
        </nav>

        <article class="hs-legal-card" style="border-top:3px solid var(--hs-accent-red);">
            <header class="hs-legal-head">
                <span class="hs-legal-kicker" style="color:var(--hs-accent-red);">Ethical Defense &amp; Non-Liability Disclosure</span>
                <h1 class="hs-legal-title">Legal Disclaimer &amp; Fair Use Policy</h1>
                <p class="hs-legal-meta">
                    Last Updated: December 2026 · Defensive Research Standard &amp; AdSense Compliance
                </p>
            </header>

            <div class="hs-legal-body">
                <section>
                    <h2>1. Defensive Cybersecurity &amp; Educational Scope</h2>
                    <p>
                        <strong style="color:var(--hs-text-main);">HackersShikkhok.com</strong> is an educational publishing platform, open developer utility hub, and technical academy dedicated exclusively to defensive security, hardened software development, and verifiable engineering workflows. We do not host malware, illegal cracking utilities, stolen credentials, or unauthorized attack kits.
                    </p>
                </section>

                <section>
                    <h2>2. Zero Tolerance for Unauthorized Access</h2>
                    <p>
                        Using technical knowledge, security checklists, or diagnostic utilities against any network, server, API, or digital system without explicit written permission from the rightful owner is strictly prohibited and punishable under applicable cybercrime statutes including the Computer Misuse Act and Bangladesh Cyber Security laws.
                    </p>
                </section>

                <section>
                    <h2>3. Hardware Pricing, Reviews &amp; Editorial Accuracy</h2>
                    <p>
                        Device benchmarks, reviews, and Bangladesh BDT price guides reflect verified market data available on their publication date. Local retail stock, exchange rates, and hardware pricing fluctuate continuously—always confirm current prices and warranties with official brand distributors before making purchase decisions.
                    </p>
                </section>

                <section>
                    <h2>4. Sandbox Testing Before Production Deployment</h2>
                    <p>
                        Although tutorials and scripts follow secure coding practices (including parameterized queries, escaping, and strict headers), every server configuration or snippet should be tested inside an isolated staging environment prior to production deployment. HackersShikkhok assumes no liability for operational issues arising from independent modifications.
                    </p>
                </section>
            </div>

            <?php get_template_part( 'template-parts/sections/trust-governance-nav', null, array( 'active' => 'disclaimer' ) ); ?>
        </article>
    </div>
</main>
<?php get_footer(); ?>
