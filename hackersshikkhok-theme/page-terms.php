<?php
/**
 * Template Name: Terms of Service & Ethical Charter
 * Description: White-hat ethical cybersecurity terms, user charter & AdSense compliance.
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
            <span style="color:var(--hs-text-main);font-weight:700;">Terms of Service</span>
        </nav>

        <article class="hs-legal-card" style="border-top:3px solid var(--hs-platform-academy);">
            <header class="hs-legal-head">
                <span class="hs-legal-kicker">White-Hat Defense &amp; User Agreement</span>
                <h1 class="hs-legal-title">Terms of Service &amp; Ethical Charter</h1>
                <p class="hs-legal-meta">
                    Last Updated: December 2026 · Applicable to hackersshikkhok.com Courses, Tools &amp; Forum
                </p>
            </header>

            <div class="hs-legal-body">
                <section>
                    <h2>1. Educational &amp; Defensive Purpose</h2>
                    <p>
                        All courses, sandboxed interactive labs, practice quizzes, code tutorials, and developer utilities provided on <strong style="color:var(--hs-text-main);">HackersShikkhok (hackersshikkhok.com)</strong> are published strictly for defensive engineering, software security auditing, and authorized education. Conducting unconsented scanning, unauthorized intrusion, or disruption against third-party systems is strictly prohibited.
                    </p>
                </section>

                <section>
                    <h2>2. User Responsibility &amp; Acceptable Conduct</h2>
                    <p>
                        You agree to apply technical concepts, diagnostic utilities, and configuration guides solely within environments you own or hold explicit written authorization to test. Automated scraping, abusive endpoint flooding, spam submissions, or attempts to compromise student accounts are grounds for immediate access termination.
                    </p>
                </section>

                <section>
                    <h2>3. Academy Certificates &amp; Credential Integrity</h2>
                    <p>
                        Completion certificates issued by the Cyber Academy are cryptographically signed with HMAC-SHA256 and tied to verified quiz and lesson completion records. Falsifying certificate identifiers, sharing quiz bypass scripts, or misrepresenting issued credentials invalidates verification status on <a href="<?php echo esc_url( home_url( '/verify-certificate/' ) ); ?>">/verify-certificate/</a>.
                    </p>
                </section>

                <section>
                    <h2>4. Intellectual Property &amp; Open Licensing</h2>
                    <p>
                        Original educational curricula, vector diagrams, verified course copy, and brand assets belong to HackersShikkhok unless explicitly marked under GPLv2+ or MIT open-source licenses. Code snippets included inside tutorials may be adapted into personal or commercial engineering projects in good faith.
                    </p>
                </section>

                <section>
                    <h2>5. Availability, Warranty &amp; Policy Updates</h2>
                    <p>
                        Platform tools and educational content are delivered &ldquo;as is&rdquo; without express or implied warranties regarding uninterrupted uptime or production suitability without independent review. Questions regarding these terms may be sent via our <a href="<?php echo esc_url( home_url( '/contact-us/' ) ); ?>">Contact Dispatch</a> or <a href="mailto:hshikkhok@gmail.com">hshikkhok@gmail.com</a>.
                    </p>
                </section>
            </div>

            <?php get_template_part( 'template-parts/sections/trust-governance-nav', null, array( 'active' => 'terms' ) ); ?>
        </article>
    </div>
</main>
<?php get_footer(); ?>
