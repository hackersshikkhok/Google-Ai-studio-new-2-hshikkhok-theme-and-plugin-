<?php
/**
 * Template Name: Editorial Guidelines & Quality Policy
 * Description: Publishing Standards, 100% Hand-Reviewed Tool & Course Charter, Corrections & Transparency Policy.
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
            <span style="color:var(--hs-text-main);font-weight:700;">Editorial Guidelines</span>
        </nav>

        <article class="hs-legal-card" style="border-top:3px solid var(--hs-platform-editorial);">
            <header class="hs-legal-head">
                <span class="hs-legal-kicker" style="color:var(--hs-platform-editorial);">Publishing &amp; Verification Standards</span>
                <h1 class="hs-legal-title">Editorial Guidelines, Security Ethics &amp; Corrections Policy</h1>
                <p class="hs-legal-meta">
                    Last Updated: December 2026 · Verified Standards Across Articles, Courses, Developer Tools &amp; Community Q&amp;A
                </p>
            </header>

            <div class="hs-legal-body">
                <section>
                    <h2>1. Original, Tested Engineering Content</h2>
                    <p>
                        Every tutorial, Academy lesson, code snippet, and browser utility on HackersShikkhok is authored for technical accuracy and practical clarity. We prohibit scraped content, thin placeholder pages, or unverified tool wrappers. Every utility in our <a href="<?php echo esc_url( home_url( '/tools/' ) ); ?>">Verified Tools Hub</a> must execute deterministically in browser runtime with documented real-world samples and FAQs.
                    </p>
                </section>

                <section>
                    <h2>2. Strictly Defensive Security Charter</h2>
                    <p>
                        Cybersecurity curricula and code examples are framed exclusively around defense, mitigation, auditing, and authorized lab validation. We prohibit exploit weapons, credential-harvesting kits, unauthorized intrusion scripts, or piracy material across all publishing channels and community threads.
                    </p>
                </section>

                <section>
                    <h2>3. Author Attribution &amp; Fact-Checking</h2>
                    <p>
                        Guides, hardware reviews, and Academy courses attribute clear author and faculty metadata, publication dates, and update timestamps. Hardware price trackers indicate Bangladesh market currency and update verification context so readers understand the scope of every figure.
                    </p>
                </section>

                <section id="corrections">
                    <h2>4. Corrections, Updates &amp; Advertising Independence</h2>
                    <p>
                        Technology evolves rapidly. When a reader identifies an outdated command, broken browser behavior, or factual error, our editors review the report and publish transparent revisions to the affected page. Editorial reviews and Academy rankings remain strictly independent from contextual Google AdSense placements.
                    </p>
                    <p>
                        Report any technical correction or documentation gap via our <a href="<?php echo esc_url( home_url( '/contact-us/' ) ); ?>">Contact Dispatch</a> or email <a href="mailto:hshikkhok@gmail.com">hshikkhok@gmail.com</a>.
                    </p>
                </section>
            </div>

            <?php get_template_part( 'template-parts/sections/trust-governance-nav', null, array( 'active' => 'editorial-guidelines' ) ); ?>
        </article>
    </div>
</main>
<?php get_footer(); ?>
