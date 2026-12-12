<?php
/**
 * Template Name: Contact Us & Security Dispatch
 * Description: Interactive Contact Dispatch Form (REST-backed), Direct Support Channels & Response SLAs.
 * Package: HackersShikkhok Theme
 */
declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

get_header();

$contact_rest_url = esc_url_raw( rest_url( 'hackersshikkhok/v1/contact/submit' ) );
?>
<main id="primary" class="hs-legal-shell">
    <div class="hs-legal-container">

        <nav class="hs-breadcrumb" aria-label="Breadcrumb">
            <a href="<?php echo esc_url( home_url( '/' ) ); ?>">Home</a>
            <span aria-hidden="true">/</span>
            <span style="color:var(--hs-text-main);font-weight:700;">Contact Us</span>
        </nav>

        <article class="hs-legal-card" style="border-top:3px solid var(--hs-platform-tools);">
            <header class="hs-legal-head">
                <span class="hs-legal-kicker">Direct Communication Channels</span>
                <h1 class="hs-legal-title">Contact HackersShikkhok</h1>
                <p class="hs-legal-meta">
                    Last Updated: December 2026 · Editorial Inquiries, Bug Reports, Security Disclosures &amp; Academic Support
                </p>
            </header>

            <div class="hs-legal-body">
                <!-- Department Contact Cards -->
                <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,250px),1fr));gap:14px;">
                    <div class="hs-surface-sub">
                        <h2 style="font-size:1rem;color:var(--hs-platform-tools);margin:0 0 6px;">General &amp; Course Support</h2>
                        <p style="font-size:13px;margin:0 0 8px;">Questions about Academy lessons, certificate checks, or tool suggestions:</p>
                        <a href="mailto:support@hackersshikkhok.com">support@hackersshikkhok.com</a>
                    </div>
                    <div class="hs-surface-sub">
                        <h2 style="font-size:1rem;color:var(--hs-platform-editorial);margin:0 0 6px;">Editorial &amp; Security Desk</h2>
                        <p style="font-size:13px;margin:0 0 8px;">Responsible vulnerability disclosures, DMCA notices, or article corrections:</p>
                        <a href="mailto:hshikkhok@gmail.com">hshikkhok@gmail.com</a>
                    </div>
                    <div class="hs-surface-sub">
                        <h2 style="font-size:1rem;color:var(--hs-platform-academy);margin:0 0 6px;">Response Windows</h2>
                        <ul class="hs-tabular" style="font-size:12.5px;margin:0;padding-left:18px;color:var(--hs-text-main);">
                            <li>General inquiries: 24–48 business hours</li>
                            <li>DMCA / Legal: Within 24–48 hours</li>
                            <li>Security reports: Prioritized triage</li>
                        </ul>
                    </div>
                </div>

                <!-- Interactive Contact Form -->
                <section class="hs-surface-sub" style="padding:20px;" aria-label="Send a Direct Message">
                    <h2 style="margin:0 0 6px;">Send a Verified Inquiry</h2>
                    <p style="font-size:13px;margin:0 0 14px;">Messages are validated on our server and dispatched directly to the HackersShikkhok team with a confirmation ticket ID.</p>

                    <form id="hs-contact-dispatch-form" style="display:flex;flex-direction:column;gap:12px;">
                        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,240px),1fr));gap:12px;">
                            <div>
                                <label for="hs-contact-name" style="display:block;font-size:12px;font-weight:700;color:var(--hs-text-main);margin-bottom:4px;">Your Name</label>
                                <input type="text" id="hs-contact-name" name="name" required minlength="2" maxlength="120" placeholder="e.g. Tariq Hasan"
                                       style="width:100%;min-height:42px;padding:8px 12px;border-radius:9px;border:1px solid var(--hs-border-line);background:var(--hs-card-bg);color:var(--hs-text-main);font-size:13.5px;box-sizing:border-box;" />
                            </div>
                            <div>
                                <label for="hs-contact-email" style="display:block;font-size:12px;font-weight:700;color:var(--hs-text-main);margin-bottom:4px;">Reply Email</label>
                                <input type="email" id="hs-contact-email" name="email" required placeholder="you@example.com"
                                       style="width:100%;min-height:42px;padding:8px 12px;border-radius:9px;border:1px solid var(--hs-border-line);background:var(--hs-card-bg);color:var(--hs-text-main);font-size:13.5px;box-sizing:border-box;" />
                            </div>
                        </div>

                        <div>
                            <label for="hs-contact-topic" style="display:block;font-size:12px;font-weight:700;color:var(--hs-text-main);margin-bottom:4px;">Department / Topic</label>
                            <select id="hs-contact-topic" name="topic"
                                    style="width:100%;min-height:42px;padding:8px 12px;border-radius:9px;border:1px solid var(--hs-border-line);background:var(--hs-card-bg);color:var(--hs-text-main);font-size:13.5px;box-sizing:border-box;">
                                <option value="General Support">General Support</option>
                                <option value="Course &amp; Certificate Help">Course &amp; Certificate Help</option>
                                <option value="Security Disclosure / Bug Report">Security Disclosure / Bug Report</option>
                                <option value="Editorial Correction / DMCA">Editorial Correction / DMCA</option>
                                <option value="Partnership &amp; Advertising">Partnership &amp; Advertising</option>
                            </select>
                        </div>

                        <!-- Hidden spam honeypot -->
                        <div style="position:absolute;left:-9999px;width:1px;height:1px;overflow:hidden;" aria-hidden="true">
                            <label for="hs-contact-website">Website</label>
                            <input type="text" id="hs-contact-website" name="website" tabindex="-1" autocomplete="off" />
                        </div>

                        <div>
                            <label for="hs-contact-message" style="display:block;font-size:12px;font-weight:700;color:var(--hs-text-main);margin-bottom:4px;">Message Details</label>
                            <textarea id="hs-contact-message" name="message" rows="5" required minlength="12" maxlength="4000" placeholder="Include relevant URLs, credential IDs, or steps to reproduce..."
                                      style="width:100%;padding:10px 12px;border-radius:9px;border:1px solid var(--hs-border-line);background:var(--hs-card-bg);color:var(--hs-text-main);font-size:13.5px;box-sizing:border-box;resize:vertical;"></textarea>
                        </div>

                        <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;">
                            <button type="submit" id="hs-contact-submit-btn" class="hs-btn-pillar hs-btn-pillar--tools">
                                Send Inquiry →
                            </button>
                            <span style="font-size:12px;color:var(--hs-text-muted);">
                                Need troubleshooting help? Ask in the <a href="<?php echo esc_url( home_url( '/forum/' ) ); ?>">Community Q&amp;A Forum</a>.
                            </span>
                        </div>
                    </form>
                    <div id="hs-contact-status" role="status" aria-live="polite" style="display:none;margin-top:12px;padding:12px 14px;border-radius:9px;font-size:13px;font-weight:700;"></div>
                </section>
            </div>

            <?php get_template_part( 'template-parts/sections/trust-governance-nav', null, array( 'active' => 'contact-us' ) ); ?>
        </article>
    </div>
</main>
<script>
(function() {
    'use strict';
    const form      = document.getElementById('hs-contact-dispatch-form');
    const submitBtn = document.getElementById('hs-contact-submit-btn');
    const statusBox = document.getElementById('hs-contact-status');
    const endpoint  = '<?php echo esc_js( $contact_rest_url ); ?>';
    if (!form) return;

    form.addEventListener('submit', function(e) {
        e.preventDefault();
        if (submitBtn) {
            submitBtn.disabled = true;
            submitBtn.textContent = 'Sending...';
        }
        if (statusBox) statusBox.style.display = 'none';

        const payload = {
            name: (document.getElementById('hs-contact-name')?.value || '').trim(),
            email: (document.getElementById('hs-contact-email')?.value || '').trim(),
            topic: document.getElementById('hs-contact-topic')?.value || 'General Support',
            message: (document.getElementById('hs-contact-message')?.value || '').trim(),
            website: document.getElementById('hs-contact-website')?.value || ''
        };

        fetch(endpoint, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(payload)
        })
        .then(function(r) { return r.json(); })
        .then(function(data) {
            if (!statusBox) return;
            statusBox.style.display = 'block';
            if (data && data.success) {
                statusBox.style.background = 'var(--hs-platform-tools-soft, rgba(15,118,110,0.12))';
                statusBox.style.border = '1px solid var(--hs-platform-tools)';
                statusBox.style.color = 'var(--hs-text-main)';
                statusBox.textContent = data.message || 'Your message has been submitted.';
                form.reset();
            } else {
                statusBox.style.background = 'rgba(220,38,38,0.10)';
                statusBox.style.border = '1px solid var(--hs-accent-red, #DC2626)';
                statusBox.style.color = 'var(--hs-text-main)';
                statusBox.textContent = (data && data.error) ? data.error : 'Could not send inquiry. Please verify your inputs.';
            }
        })
        .catch(function() {
            if (statusBox) {
                statusBox.style.display = 'block';
                statusBox.style.background = 'rgba(220,38,38,0.10)';
                statusBox.style.border = '1px solid var(--hs-accent-red, #DC2626)';
                statusBox.style.color = 'var(--hs-text-main)';
                statusBox.textContent = 'Network error sending message. You can email hshikkhok@gmail.com directly.';
            }
        })
        .finally(function() {
            if (submitBtn) {
                submitBtn.disabled = false;
                submitBtn.textContent = 'Send Inquiry →';
            }
        });
    });
})();
</script>
<?php get_footer(); ?>
