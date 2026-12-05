<?php
/**
 * Template Name: Wallet Ledger & Withdrawal Hub
 * Description: Transparent Points & BDT Reward Ledger with Instant bKash / Nagad Cashout
 * Package: HackersShikkhok Theme
 * Brand: HackersShikkhok (https://hackersshikkhok.com)
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

get_header();

$current_user_id = get_current_user_id();
$is_logged_in    = is_user_logged_in();
$user            = wp_get_current_user();

$wallet = class_exists( '\HackersShikkhok\Theme\Modules\LMS\Wallet_Economy' )
    ? \HackersShikkhok\Theme\Modules\LMS\Wallet_Economy::get_wallet( $current_user_id )
    : array(
        'balance_bdt' => 0.00,
        'xp_points'   => 0,
    );

$balance      = (float) ( $wallet['balance_bdt'] ?? 0.00 );
$xp           = (int) ( $wallet['xp_points'] ?? 0 );
$ppc_settings = class_exists( '\HackersShikkhok\Theme\Modules\Monetization\PostPayCounterEngine' )
    ? \HackersShikkhok\Theme\Modules\Monetization\PostPayCounterEngine::get_settings()
    : array( 'min_payout' => 100.00, 'rate_publish' => 50.00 );
$min_payout   = max( 100.0, (float) ( $ppc_settings['min_payout'] ?? 100.0 ) );

// Live SQL Wallet Ledger entries for logged-in user
global $wpdb;
$ledger_entries = array();
if ( $is_logged_in && $current_user_id > 0 && $wpdb ) {
    $ledger_table = $wpdb->prefix . 'hs_wallet_ledger';
    $raw_rows     = $wpdb->get_results(
        $wpdb->prepare(
            "SELECT tx_id, tx_type, amount_bdt, balance_after, points_delta, description, reference_id, created_at FROM {$ledger_table} WHERE user_id = %d ORDER BY tx_id DESC LIMIT 30",
            $current_user_id
        ),
        ARRAY_A
    );
    if ( is_array( $raw_rows ) ) {
        $wdr_queue  = get_option( 'hs_pending_withdrawals_queue', array() );
        $wdr_status = array();
        if ( is_array( $wdr_queue ) ) {
            foreach ( $wdr_queue as $wq ) {
                if ( ! empty( $wq['ref_id'] ) ) {
                    $wdr_status[ (string) $wq['ref_id'] ] = (string) ( $wq['status'] ?? 'pending' );
                }
            }
        }
        foreach ( $raw_rows as $r ) {
            $tx_type   = (string) ( $r['tx_type'] ?? 'credit' );
            $is_debit  = in_array( $tx_type, array( 'debit', 'withdrawal', 'fee', 'purchase', 'payout' ), true );
            $amt       = (float) ( $r['amount_bdt'] ?? 0 );
            $pts       = (int) ( $r['points_delta'] ?? 0 );
            $ref       = (string) ( $r['reference_id'] ?? 'TXN-' . $r['tx_id'] );
            $st_label  = $wdr_status[ $ref ] ?? ( $is_debit ? 'Processed' : 'Verified' );
            $ledger_entries[] = array(
                'date'     => gmdate( 'M d, Y H:i', strtotime( (string) ( $r['created_at'] ?? 'now' ) ) ),
                'reason'   => (string) ( $r['description'] ?: 'Platform Transaction' ),
                'category' => strtoupper( str_replace( '_', ' ', $tx_type ) ),
                'ref_id'   => $ref,
                'xp'       => 0 === $pts ? '—' : ( ( $pts > 0 ? '+' : '' ) . $pts . ' XP' ),
                'amount'   => 0.0 === $amt ? 'BDT 0.00' : ( ( $is_debit ? '-BDT ' : '+BDT ' ) . number_format( $amt, 2 ) ),
                'status'   => ucfirst( $st_label ),
                'color'    => $is_debit ? 'var(--hs-accent-red, #DC2626)' : 'var(--hs-platform-tools, #0D9488)',
            );
        }
    }
}
?>

<main id="primary" class="hs-withdraw-ledger-page" style="background:var(--hs-bg); color:var(--hs-text-main); min-height:100vh; padding:32px 16px 80px;">
    <div style="max-width:1280px; margin:0 auto;">

        <!-- Breadcrumbs -->
        <nav class="hs-breadcrumbs" aria-label="Breadcrumb" style="display:flex; align-items:center; gap:8px; font-size:13px; color:var(--hs-text-muted); margin-bottom:24px; font-family:var(--font-mono);">
            <a href="<?php echo esc_url( home_url( '/' ) ); ?>" style="color:var(--hs-accent-primary); text-decoration:none;">Home</a>
            <span>/</span>
            <a href="<?php echo esc_url( home_url( '/dashboard/' ) ); ?>" style="color:var(--hs-accent-primary); text-decoration:none;">Dashboard</a>
            <span>/</span>
            <span style="color:var(--hs-text-main); font-weight:700;">Wallet Ledger &amp; Cashout</span>
        </nav>

        <!-- Hero Header -->
        <header style="background:var(--hs-card-bg); border:1px solid var(--hs-border-line); border-radius:20px; padding:28px; margin-bottom:28px; box-shadow:var(--hs-shadow-card);">
            <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:20px;">
                <div>
                    <div style="font-size:11px; color:var(--hs-platform-tools, #0D9488); font-weight:700; letter-spacing:0.08em; text-transform:uppercase; margin-bottom:8px; font-family:var(--font-mono);">
                        Authoritative SQL Earnings &amp; Scholar Ledger
                    </div>
                    <h1 style="font-size:clamp(1.7rem, 4vw, 2.4rem); font-weight:800; margin:0 0 8px; color:var(--hs-text-main); line-height:1.2;">
                        Cyber Wallet &amp; Cashout Portal
                    </h1>
                    <p style="color:var(--hs-text-muted); font-size:14px; margin:0; max-width:680px; line-height:1.6;">
                        Approved creator PPC earnings credit withdrawable BDT to your cryptographic SQL ledger. Academy lessons, Q&amp;A answers, and CTF solves accumulate Scholar XP.
                    </p>
                </div>

                <!-- Live Quick Balance Display -->
                <div style="background:var(--hs-bg-elevated); border:1px solid var(--hs-platform-tools, #0D9488); border-radius:16px; padding:18px 24px; text-align:right; font-variant-numeric:tabular-nums;">
                    <div style="font-size:11px; color:var(--hs-text-muted); text-transform:uppercase; font-weight:700; margin-bottom:4px;">Available Balance</div>
                    <div id="hs-live-balance-val" style="font-size:2.1rem; font-weight:800; color:var(--hs-platform-tools, #0D9488); font-family:var(--font-mono); line-height:1;">
                        BDT <?php echo number_format( $balance, 2 ); ?>
                    </div>
                    <div style="font-size:12px; color:var(--hs-platform-academy, #4F46E5); font-weight:700; margin-top:6px; font-family:var(--font-mono);">
                        ⚡ <?php echo number_format( (float) $xp ); ?> Scholar XP
                    </div>
                </div>
            </div>
        </header>

        <!-- Responsive Two Columns: Cashout Form (Left) & Ledger (Right) -->
        <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(min(100%, 340px), 1fr)); gap:24px; align-items:start;">

            <!-- LEFT: Cashout Request Form -->
            <div style="background:var(--hs-card-bg); border:1px solid var(--hs-border-line); border-radius:20px; padding:24px; box-shadow:var(--hs-shadow-card);">
                <div style="display:flex; align-items:center; gap:10px; margin-bottom:16px;">
                    <span style="font-size:24px;">💸</span>
                    <div>
                        <h2 style="color:var(--hs-text-main); font-size:1.2rem; font-weight:800; margin:0;">Cashout Request</h2>
                        <span style="font-size:12px; color:var(--hs-platform-tools, #0D9488); font-weight:600;">bKash / Nagad / Rocket / Upay</span>
                    </div>
                </div>

                <div id="hs-payout-alert" style="display:none; padding:12px; border-radius:8px; margin-bottom:16px; font-size:13px; font-weight:600;"></div>

                <?php if ( ! $is_logged_in ) : ?>
                    <div style="padding:18px; background:var(--hs-bg-elevated); border:1px solid var(--hs-border-line); border-radius:12px; text-align:center;">
                        <p style="color:var(--hs-text-muted); font-size:13px; margin:0 0 14px;">Sign in to access your real-time ledger and submit BDT withdrawal requests.</p>
                        <button type="button" onclick="if(window.openHsAuthModal) openHsAuthModal('login');" style="background:var(--hs-accent-primary); color:#FFFFFF; border:none; padding:10px 20px; border-radius:8px; font-weight:800; cursor:pointer;">Sign In / Join</button>
                    </div>
                <?php else : ?>
                <form id="hs-payout-form" style="display:flex; flex-direction:column; gap:14px;">
                    <div>
                        <label style="display:block; font-size:12px; font-weight:700; color:var(--hs-text-main); margin-bottom:6px;">Select Payment Method:</label>
                        <select id="hs-method" style="width:100%; box-sizing:border-box; background:var(--hs-bg-elevated); border:1px solid var(--hs-border-line); color:var(--hs-text-main); padding:11px 14px; border-radius:8px; font-size:13px;">
                            <option value="bKash">bKash</option>
                            <option value="Nagad">Nagad</option>
                            <option value="Rocket">Rocket</option>
                            <option value="Upay">Upay</option>
                        </select>
                    </div>

                    <div>
                        <label style="display:block; font-size:12px; font-weight:700; color:var(--hs-text-main); margin-bottom:6px;">Account Type:</label>
                        <div style="display:flex; gap:14px; font-size:13px;">
                            <label style="display:flex; align-items:center; gap:6px; cursor:pointer;">
                                <input type="radio" name="acc_type" value="personal" checked /> Personal
                            </label>
                            <label style="display:flex; align-items:center; gap:6px; cursor:pointer;">
                                <input type="radio" name="acc_type" value="agent" /> Agent
                            </label>
                        </div>
                    </div>

                    <div>
                        <label style="display:block; font-size:12px; font-weight:700; color:var(--hs-text-main); margin-bottom:6px;">11-Digit Mobile Wallet Number:</label>
                        <input type="tel" id="hs-phone" placeholder="017XXXXXXXX" pattern="01[3-9][0-9]{8}" required
                               style="width:100%; box-sizing:border-box; background:var(--hs-bg-elevated); border:1px solid var(--hs-border-line); color:var(--hs-text-main); padding:11px 14px; border-radius:8px; font-size:14px; font-family:var(--font-mono);" />
                    </div>

                    <div>
                        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:6px;">
                            <label style="font-size:12px; font-weight:700; color:var(--hs-text-main);">Withdrawal Amount (BDT):</label>
                            <span style="font-size:11px; color:var(--hs-text-muted);">Min BDT <?php echo number_format( $min_payout, 0 ); ?></span>
                        </div>
                        <input type="number" id="hs-amount" min="<?php echo esc_attr( (string) $min_payout ); ?>" max="50000" step="0.01" value="<?php echo esc_attr( (string) $min_payout ); ?>" required
                               style="width:100%; box-sizing:border-box; background:var(--hs-bg-elevated); border:1px solid var(--hs-platform-tools, #0D9488); color:var(--hs-platform-tools, #0D9488); font-size:18px; font-weight:800; padding:10px 14px; border-radius:8px; font-family:var(--font-mono);" />

                        <div style="display:flex; gap:6px; margin-top:8px;">
                            <button type="button" class="hs-quick-amt" data-amt="100" style="flex:1; background:var(--hs-bg-elevated); border:1px solid var(--hs-border-line); color:var(--hs-text-main); font-size:11px; padding:6px 0; border-radius:6px; cursor:pointer; font-weight:600;">BDT 100</button>
                            <button type="button" class="hs-quick-amt" data-amt="250" style="flex:1; background:var(--hs-bg-elevated); border:1px solid var(--hs-border-line); color:var(--hs-text-main); font-size:11px; padding:6px 0; border-radius:6px; cursor:pointer; font-weight:600;">BDT 250</button>
                            <button type="button" class="hs-quick-amt" data-amt="500" style="flex:1; background:var(--hs-bg-elevated); border:1px solid var(--hs-border-line); color:var(--hs-text-main); font-size:11px; padding:6px 0; border-radius:6px; cursor:pointer; font-weight:600;">BDT 500</button>
                            <button type="button" class="hs-quick-amt" data-amt="<?php echo esc_attr( number_format( $balance, 2, '.', '' ) ); ?>" style="flex:1; background:var(--hs-platform-tools-soft, rgba(13,148,136,0.12)); border:1px solid var(--hs-platform-tools, #0D9488); color:var(--hs-platform-tools, #0D9488); font-size:11px; padding:6px 0; border-radius:6px; cursor:pointer; font-weight:700;">Max</button>
                        </div>
                    </div>

                    <button type="submit" id="hs-payout-submit" style="background:var(--hs-accent-primary); color:#FFFFFF; border:none; padding:13px; border-radius:10px; font-weight:800; font-size:14px; cursor:pointer; margin-top:4px;">
                        Submit Cashout Request ➔
                    </button>

                    <div style="font-size:11px; color:var(--hs-text-muted); line-height:1.5; text-align:center;">
                        🔒 Recorded atomically in the SQL wallet ledger and queued for admin settlement.
                    </div>
                </form>
                <?php endif; ?>
            </div>

            <!-- RIGHT: Detailed Earnings & Reward Ledger Table -->
            <div style="background:var(--hs-card-bg); border:1px solid var(--hs-border-line); border-radius:20px; padding:24px; box-shadow:var(--hs-shadow-card);">
                <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:20px; flex-wrap:wrap; gap:12px;">
                    <div>
                        <h2 style="color:var(--hs-text-main); font-size:1.25rem; font-weight:800; margin:0 0 4px;">
                            📋 Earnings &amp; Points Ledger History
                        </h2>
                        <p style="color:var(--hs-text-muted); font-size:13px; margin:0;">
                            Real-time verified BDT transactions and Scholar XP credits from your database ledger:
                        </p>
                    </div>
                    <span style="font-size:11px; font-family:var(--font-mono); color:var(--hs-platform-tools, #0D9488); background:var(--hs-platform-tools-soft, rgba(13,148,136,0.1)); padding:4px 10px; border-radius:6px; border:1px solid var(--hs-border-line);">
                        Immutable SQL Ledger
                    </span>
                </div>

                <div style="overflow-x:auto;">
                    <table style="width:100%; border-collapse:collapse; font-size:13px; font-variant-numeric:tabular-nums;">
                        <thead>
                            <tr style="border-bottom:1px solid var(--hs-border-line); color:var(--hs-text-muted); text-align:left;">
                                <th style="padding:12px 10px;">Date</th>
                                <th style="padding:12px 10px;">Activity Description</th>
                                <th style="padding:12px 10px;">Transaction ID</th>
                                <th style="padding:12px 10px;">XP</th>
                                <th style="padding:12px 10px;">Amount (BDT)</th>
                                <th style="padding:12px 10px; text-align:right;">Status</th>
                            </tr>
                        </thead>
                        <tbody id="hs-ledger-tbody">
                            <?php if ( empty( $ledger_entries ) ) : ?>
                                <tr>
                                    <td colspan="6" style="padding:28px 14px; text-align:center; color:var(--hs-text-muted);">
                                        <?php echo $is_logged_in ? 'No transactions recorded yet. Publish approved articles or solve Academy challenges to build your ledger.' : 'Sign in to view your cryptographic wallet ledger.'; ?>
                                    </td>
                                </tr>
                            <?php else : ?>
                                <?php foreach ( $ledger_entries as $entry ) : ?>
                                    <tr style="border-bottom:1px solid var(--hs-border-line);">
                                        <td style="padding:12px 10px; color:var(--hs-text-muted); font-family:var(--font-mono); font-size:12px; white-space:nowrap;">
                                            <?php echo esc_html( $entry['date'] ); ?>
                                        </td>
                                        <td style="padding:12px 10px; max-width:300px;">
                                            <strong style="color:var(--hs-text-main); display:block; margin-bottom:2px; font-size:13px;">
                                                <?php echo esc_html( $entry['reason'] ); ?>
                                            </strong>
                                            <span style="font-size:11px; color:var(--hs-text-muted); font-family:var(--font-mono);">
                                                <?php echo esc_html( $entry['category'] ); ?>
                                            </span>
                                        </td>
                                        <td style="padding:12px 10px; font-family:var(--font-mono); color:var(--hs-accent-primary); font-size:12px;">
                                            <?php echo esc_html( $entry['ref_id'] ); ?>
                                        </td>
                                        <td style="padding:12px 10px; font-family:var(--font-mono); color:var(--hs-platform-academy, #4F46E5); font-weight:700;">
                                            <?php echo esc_html( $entry['xp'] ); ?>
                                        </td>
                                        <td style="padding:12px 10px; font-family:var(--font-mono); color:<?php echo esc_attr( $entry['color'] ); ?>; font-weight:800;">
                                            <?php echo esc_html( $entry['amount'] ); ?>
                                        </td>
                                        <td style="padding:12px 10px; text-align:right; color:var(--hs-accent-emerald, #059669); font-size:12px; font-weight:700;">
                                            ✓ <?php echo esc_html( $entry['status'] ); ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <!-- Reward Rates Legend -->
                <div style="margin-top:24px; padding:16px; background:var(--hs-bg-elevated); border-radius:12px; border:1px solid var(--hs-border-line); display:grid; grid-template-columns:repeat(auto-fit, minmax(190px, 1fr)); gap:12px; font-size:12px;">
                    <div>✍️ Approved PPC Article: <strong style="color:var(--hs-platform-tools, #0D9488);">Up to BDT <?php echo number_format( (float) ( $ppc_settings['rate_publish'] ?? 50 ), 2 ); ?></strong> (+100 XP)</div>
                    <div>🚩 CTF Lab Solves: <strong style="color:var(--hs-platform-academy, #4F46E5);">+50–150 Scholar XP</strong></div>
                    <div>❓ Q&amp;A &amp; Comments: <strong style="color:var(--hs-platform-academy, #4F46E5);">+10–50 Scholar XP</strong></div>
                    <div>⚡ Daily Challenges: <strong style="color:var(--hs-platform-academy, #4F46E5);">+30–50 Scholar XP</strong></div>
                </div>
            </div>
        </div>
    </div>
</main>

<script>
(function() {
    document.querySelectorAll('.hs-quick-amt').forEach(function(btn) {
        btn.addEventListener('click', function() {
            var amt = this.getAttribute('data-amt');
            var amtInput = document.getElementById('hs-amount');
            if (amtInput && amt) {
                amtInput.value = amt;
            }
        });
    });

    var form = document.getElementById('hs-payout-form');
    var alertBox = document.getElementById('hs-payout-alert');
    var submitBtn = document.getElementById('hs-payout-submit');

    function showAlert(ok, html) {
        if (!alertBox) return;
        alertBox.style.display = 'block';
        alertBox.style.background = ok ? 'var(--hs-platform-tools-soft, rgba(13,148,136,0.12))' : 'rgba(220,38,38,0.12)';
        alertBox.style.border = ok ? '1px solid var(--hs-platform-tools, #0D9488)' : '1px solid var(--hs-accent-red, #DC2626)';
        alertBox.style.color = ok ? 'var(--hs-platform-tools, #0D9488)' : 'var(--hs-accent-red, #DC2626)';
        alertBox.innerHTML = html;
    }

    if (form) {
        form.addEventListener('submit', function(e) {
            e.preventDefault();
            var method = document.getElementById('hs-method').value;
            var accTypeEl = form.querySelector('input[name="acc_type"]:checked');
            var accType = accTypeEl ? accTypeEl.value : 'personal';
            var phone = (document.getElementById('hs-phone').value || '').trim();
            var amount = parseFloat(document.getElementById('hs-amount').value || '0');

            if (!phone || phone.length < 11) {
                showAlert(false, 'Please enter a valid 11-digit mobile wallet number.');
                return;
            }

            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.textContent = 'Submitting...';
            }

            fetch('<?php echo esc_url_raw( rest_url( 'hackersshikkhok/v1/user/withdraw' ) ); ?>', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-WP-Nonce': '<?php echo esc_js( wp_create_nonce( 'wp_rest' ) ); ?>'
                },
                body: JSON.stringify({
                    method: method,
                    acc_type: accType,
                    account_number: phone,
                    amount: amount
                })
            })
            .then(function(r) { return r.json().then(function(d) { return { ok: r.ok, data: d }; }); })
            .then(function(res) {
                if (res.ok && res.data && res.data.success) {
                    showAlert(true, res.data.message);
                    var balEl = document.getElementById('hs-live-balance-val');
                    if (balEl && typeof res.data.balance !== 'undefined') {
                        balEl.textContent = 'BDT ' + Number(res.data.balance).toFixed(2);
                    }
                    form.reset();
                } else {
                    showAlert(false, (res.data && res.data.message) ? res.data.message : 'Unable to submit withdrawal request.');
                }
            })
            .catch(function() {
                showAlert(false, 'Network error while communicating with payout gateway.');
            })
            .finally(function() {
                if (submitBtn) {
                    submitBtn.disabled = false;
                    submitBtn.textContent = 'Submit Cashout Request ➔';
                }
            });
        });
    }
})();
</script>

<?php get_footer(); ?>
