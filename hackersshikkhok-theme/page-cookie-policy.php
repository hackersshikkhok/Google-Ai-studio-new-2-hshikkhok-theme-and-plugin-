<?php
/**
 * Template Name: Cookie Policy & Browser Storage Manager
 * Description: Transparent disclosure of essential functional cookies, Google AdSense cookies & interactive local storage controls.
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
            <span style="color:var(--hs-text-main);font-weight:700;">Cookie &amp; Storage Policy</span>
        </nav>

        <article class="hs-legal-card" style="border-top:3px solid var(--hs-platform-tools);">
            <header class="hs-legal-head">
                <span class="hs-legal-kicker">Browser Storage &amp; Advertising Transparency</span>
                <h1 class="hs-legal-title">Cookie &amp; Local Storage Policy</h1>
                <p class="hs-legal-meta">
                    Last Updated: December 2026 · Essential Functional Cookies, Google AdSense &amp; Client-Side Privacy Controls
                </p>
            </header>

            <div class="hs-legal-body">
                <section>
                    <h2>1. Essential Functional Cookies &amp; Local Browser Storage</h2>
                    <p>
                        HackersShikkhok uses strictly necessary WordPress session cookies only when you sign in to save Academy progress or post in the Q&amp;A Forum. For everyday preferences, our interface relies on device-local <code style="font-family:var(--font-mono);">localStorage</code> to remember your Light/Dark theme selection, dismissed notices, and tool drafts without sending extra cookies on network requests.
                    </p>
                </section>

                <section>
                    <h2>2. Google AdSense &amp; Advertising Cookies</h2>
                    <p>
                        Third-party vendors, including Google, use cookies (such as the DART cookie) to serve ads based on your prior visits to this website or other sites on the Internet. Users may opt out of personalized advertising anytime through <a href="https://myadcenter.google.com/" target="_blank" rel="noopener noreferrer">Google My Ad Center</a> or review the <a href="https://www.aboutads.info/choices/" target="_blank" rel="noopener noreferrer">Digital Advertising Alliance opt-out page</a>.
                    </p>
                </section>

                <section>
                    <h2>3. Zero-Cookie Guarantee Inside Browser Tools</h2>
                    <p>
                        Text strings, hashes, JSON documents, or code snippets analyzed inside our Tools Hub stay inside browser memory during processing and are never written to third-party tracking cookies.
                    </p>
                </section>

                <!-- Interactive Browser Storage & Preference Inspector -->
                <section class="hs-surface-sub" style="padding:18px;" aria-label="Interactive Local Storage Privacy Manager">
                    <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;margin-bottom:10px;">
                        <div>
                            <h2 style="margin:0 0 2px;font-size:1.05rem;">Interactive Browser Storage Manager</h2>
                            <p style="margin:0;font-size:12.5px;">Inspect or clear HackersShikkhok entries currently stored in your browser on this device.</p>
                        </div>
                        <button type="button" id="hs-clear-all-storage-btn" class="hs-btn-ghost" style="min-height:36px;padding:6px 12px;font-size:12px;">
                            Clear All Site Storage
                        </button>
                    </div>
                    <div id="hs-storage-inspector-list" style="display:flex;flex-direction:column;gap:8px;margin-top:10px;"></div>
                    <div id="hs-storage-status-msg" role="status" aria-live="polite" style="display:none;margin-top:10px;font-size:12.5px;font-weight:700;color:var(--hs-platform-tools);"></div>
                </section>
            </div>

            <?php get_template_part( 'template-parts/sections/trust-governance-nav', null, array( 'active' => 'cookie-policy' ) ); ?>
        </article>
    </div>
</main>
<script>
(function() {
    'use strict';
    const listEl   = document.getElementById('hs-storage-inspector-list');
    const clearBtn = document.getElementById('hs-clear-all-storage-btn');
    const msgEl    = document.getElementById('hs-storage-status-msg');
    if (!listEl) return;

    function esc(s) {
        return String(s || '').replace(/[&<>"']/g, function(c) {
            return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c];
        });
    }

    function renderStorageKeys() {
        const rows = [];
        try {
            for (let i = 0; i < window.localStorage.length; i++) {
                const k = window.localStorage.key(i);
                if (k && (k.indexOf('hs') === 0 || k.indexOf('theme') !== -1)) {
                    const v = window.localStorage.getItem(k) || '';
                    rows.push({ key: k, preview: v.length > 48 ? v.slice(0, 48) + '...' : v });
                }
            }
        } catch (e) {
            listEl.innerHTML = '<div style="font-size:13px;color:var(--hs-text-muted);">Local storage access is restricted by browser privacy settings.</div>';
            return;
        }

        if (!rows.length) {
            listEl.innerHTML = '<div style="padding:10px 12px;border-radius:8px;background:var(--hs-card-bg);border:1px solid var(--hs-border-line);font-size:13px;color:var(--hs-text-muted);">No HackersShikkhok preferences or local drafts are currently saved in this browser.</div>';
            return;
        }

        listEl.innerHTML = rows.map(function(item) {
            return '<div style="display:flex;justify-content:space-between;align-items:center;gap:10px;padding:9px 12px;border-radius:8px;background:var(--hs-card-bg);border:1px solid var(--hs-border-line);flex-wrap:wrap;">' +
                '<div style="min-width:0;"><code style="font-family:var(--font-mono);font-size:12px;color:var(--hs-platform-tools);font-weight:700;">' + esc(item.key) + '</code>' +
                '<span style="display:block;font-size:11.5px;color:var(--hs-text-muted);overflow-wrap:anywhere;">' + esc(item.preview) + '</span></div>' +
                '<button type="button" class="hs-btn-ghost hs-rm-storage-key" data-key="' + esc(item.key) + '" style="min-height:32px;padding:4px 10px;font-size:11.5px;">Remove</button>' +
                '</div>';
        }).join('');

        listEl.querySelectorAll('.hs-rm-storage-key').forEach(function(btn) {
            btn.addEventListener('click', function() {
                const k = btn.getAttribute('data-key');
                if (k) {
                    window.localStorage.removeItem(k);
                    if (msgEl) {
                        msgEl.style.display = 'block';
                        msgEl.textContent = 'Removed local storage entry: ' + k;
                    }
                    renderStorageKeys();
                }
            });
        });
    }

    if (clearBtn) {
        clearBtn.addEventListener('click', function() {
            try {
                const toDelete = [];
                for (let i = 0; i < window.localStorage.length; i++) {
                    const k = window.localStorage.key(i);
                    if (k && (k.indexOf('hs') === 0 || k.indexOf('theme') !== -1)) toDelete.push(k);
                }
                toDelete.forEach(function(k) { window.localStorage.removeItem(k); });
                if (msgEl) {
                    msgEl.style.display = 'block';
                    msgEl.textContent = toDelete.length ? ('Cleared ' + toDelete.length + ' local storage item(s).') : 'Storage is already clean.';
                }
            } catch (e) {}
            renderStorageKeys();
        });
    }

    renderStorageKeys();
})();
</script>
<?php get_footer(); ?>
