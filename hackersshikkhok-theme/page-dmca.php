<?php
/**
 * Template Name: DMCA & Copyright Policy
 * Description: Intellectual property rights, DMCA takedown notice protocol.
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
            <span style="color:var(--hs-text-main);font-weight:700;">DMCA &amp; Copyright</span>
        </nav>

        <article class="hs-legal-card" style="border-top:3px solid var(--hs-accent-emerald);">
            <header class="hs-legal-head">
                <span class="hs-legal-kicker" style="color:var(--hs-accent-emerald);">Intellectual Property Governance</span>
                <h1 class="hs-legal-title">DMCA &amp; Copyright Compliance Policy</h1>
                <p class="hs-legal-meta">
                    Last Updated: December 2026 · Digital Millennium Copyright Act Notice Protocol
                </p>
            </header>

            <div class="hs-legal-body">
                <section>
                    <h2>1. Respect for Intellectual Property</h2>
                    <p>
                        <strong style="color:var(--hs-text-main);">HackersShikkhok</strong> respects intellectual property rights, software licenses, and original authorship. Original technical diagrams, course lessons, and utilities are authored in-house or built atop permissively licensed open-source packages. If you believe content published on hackersshikkhok.com infringes upon a protected work, please notify us immediately.
                    </p>
                </section>

                <section>
                    <h2>2. Required Elements of a Valid DMCA Takedown Notice</h2>
                    <p>
                        To process a copyright claim promptly under 17 U.S.C. &sect; 512(c)(3), please include:
                    </p>
                    <ul>
                        <li>Clear identification of the copyrighted material claimed to have been infringed.</li>
                        <li>The exact URL(s) on hackersshikkhok.com where the material in question appears.</li>
                        <li>Your full legal name, organization (if representing an entity), email address, and phone number.</li>
                        <li>A good-faith statement affirming the disputed use is not authorized by the copyright owner, agent, or law.</li>
                        <li>A declaration under penalty of perjury that the notification is accurate and signed physically or electronically by the owner or authorized representative.</li>
                    </ul>
                </section>

                <section>
                    <h2>3. 24&ndash;48 Hour Review &amp; Remediation SLA</h2>
                    <p>
                        Upon receiving a complete DMCA notice, our editorial compliance team reviews and removes or disables access to confirmed infringing material within 24 to 48 hours.<br />
                        <strong style="color:var(--hs-text-main);">Designated Copyright Desk:</strong> <a href="mailto:hshikkhok@gmail.com?subject=DMCA%20Notice">hshikkhok@gmail.com</a> / <a href="mailto:support@hackersshikkhok.com?subject=DMCA%20Notice">support@hackersshikkhok.com</a> · Or submit via our <a href="<?php echo esc_url( home_url( '/contact-us/' ) ); ?>">Contact Dispatch</a>.
                    </p>
                </section>
            </div>

            <?php get_template_part( 'template-parts/sections/trust-governance-nav', null, array( 'active' => 'dmca' ) ); ?>
        </article>
    </div>
</main>
<?php get_footer(); ?>
