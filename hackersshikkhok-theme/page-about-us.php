<?php
/**
 * Template Name: About HackersShikkhok & Mission
 * Description: E-E-A-T Platform Overview, Live Catalog Footprint, Editorial Standards & Organizational Accountability.
 * Package: HackersShikkhok Theme
 */
declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

get_header();

$tool_count = 118;
if ( function_exists( 'hs_get_tools_catalog_summary_cached' ) ) {
    $summary    = hs_get_tools_catalog_summary_cached();
    $tool_count = max( 1, (int) ( $summary['verified_count'] ?? 118 ) );
}
$course_count = max( 8, (int) ( wp_count_posts( 'hs_course' )->publish ?? 8 ) );
?>
<main id="primary" class="hs-legal-shell">
    <div class="hs-legal-container">

        <nav class="hs-breadcrumb" aria-label="Breadcrumb">
            <a href="<?php echo esc_url( home_url( '/' ) ); ?>">Home</a>
            <span aria-hidden="true">/</span>
            <span style="color:var(--hs-text-main);font-weight:700;">About Us</span>
        </nav>

        <article class="hs-legal-card" style="border-top:3px solid var(--hs-platform-tools);">
            <header class="hs-legal-head">
                <span class="hs-legal-kicker">Official Platform &amp; Editorial Overview</span>
                <h1 class="hs-legal-title">About HackersShikkhok (hackersshikkhok.com)</h1>
                <p class="hs-legal-meta">
                    Last Updated: December 2026 · Independent Defensive Cybersecurity Academy, Open Developer Utilities &amp; Engineering Community
                </p>
            </header>

            <div class="hs-legal-body">
                <section>
                    <h2>1. Mission &amp; Origin</h2>
                    <p>
                        <strong style="color:var(--hs-text-main);">HackersShikkhok</strong> exists to equip students, software engineers, WordPress builders, and security researchers across Bangladesh and worldwide with rigorous, ethical cybersecurity education in both Bengali and English—alongside fast, zero-telemetry developer utilities that run strictly in your browser.
                    </p>
                    <p>
                        Operating in conjunction with the HackersShikkhok technical education initiative, our curriculum focuses exclusively on defensive hardening, secure architecture design, vulnerability prevention, and verifiable software reliability.
                    </p>
                </section>

                <section>
                    <h2>2. Live Platform Architecture</h2>
                    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,210px),1fr));gap:12px;margin-top:8px;">
                        <div class="hs-surface-sub">
                            <div class="hs-tabular" style="font-size:1.25rem;font-weight:900;color:var(--hs-platform-tools);font-family:var(--font-mono);"><?php echo (int) $tool_count; ?>+</div>
                            <strong style="display:block;font-size:13.5px;color:var(--hs-text-main);margin:2px 0;">Verified Browser Tools</strong>
                            <span style="font-size:12.5px;color:var(--hs-text-muted);">100% client-side execution with zero server payload uploads.</span>
                        </div>
                        <div class="hs-surface-sub">
                            <div class="hs-tabular" style="font-size:1.25rem;font-weight:900;color:var(--hs-platform-academy);font-family:var(--font-mono);"><?php echo (int) $course_count; ?> Tracks</div>
                            <strong style="display:block;font-size:13.5px;color:var(--hs-text-main);margin:2px 0;">Cyber Academy Courses</strong>
                            <span style="font-size:12.5px;color:var(--hs-text-muted);">Bilingual written guides, SVG schematics &amp; HMAC-SHA256 certificates.</span>
                        </div>
                        <div class="hs-surface-sub">
                            <div class="hs-tabular" style="font-size:1.25rem;font-weight:900;color:var(--hs-platform-editorial);font-family:var(--font-mono);">4 Pillars</div>
                            <strong style="display:block;font-size:13.5px;color:var(--hs-text-main);margin:2px 0;">Engineering Knowledge Base</strong>
                            <span style="font-size:12.5px;color:var(--hs-text-muted);">Tutorials, code library, hardware reviews &amp; Bangladesh market specs.</span>
                        </div>
                        <div class="hs-surface-sub">
                            <div class="hs-tabular" style="font-size:1.25rem;font-weight:900;color:var(--hs-platform-community);font-family:var(--font-mono);">Open Q&amp;A</div>
                            <strong style="display:block;font-size:13.5px;color:var(--hs-text-main);margin:2px 0;">Peer Troubleshooting Forum</strong>
                            <span style="font-size:12.5px;color:var(--hs-text-muted);">Structured debugging help with accepted solution indexing.</span>
                        </div>
                    </div>
                </section>

                <section>
                    <h2>3. Editorial &amp; Engineering Oversight</h2>
                    <p>
                        Every technical guide, course module, and developer tool published on HackersShikkhok is authored and verified against concrete engineering standards before release. Code samples use parameterized database queries, context-aware output escaping, and constant-time cryptographic verification. Read our <a href="<?php echo esc_url( home_url( '/editorial-guidelines/' ) ); ?>">Editorial Guidelines &amp; Corrections Policy</a> for complete methodology details.
                    </p>
                </section>

                <section>
                    <h2>4. Ethics, Sustainability &amp; Contact</h2>
                    <p>
                        HackersShikkhok keeps its tools and Academy curriculum free by sustaining infrastructure through transparent contextual advertising (Google AdSense) rather than paywalls. We never publish unauthorized attack guides, malware kits, or cracked software.
                    </p>
                    <p>
                        Questions, corrections, or responsible vulnerability reports may be sent anytime through our <a href="<?php echo esc_url( home_url( '/contact-us/' ) ); ?>">Contact Dispatch</a> or directly to <a href="mailto:hshikkhok@gmail.com">hshikkhok@gmail.com</a>.
                    </p>
                </section>
            </div>

            <?php get_template_part( 'template-parts/sections/trust-governance-nav', null, array( 'active' => 'about-us' ) ); ?>
        </article>
    </div>
</main>
<?php get_footer(); ?>
