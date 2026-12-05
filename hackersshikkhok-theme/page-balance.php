<?php
/**
 * Template Name: User Balance & Points Breakdown
 * Description: Clean, transparent Balance (BDT / ৳) & Points (XP) ledger with clickable activity links.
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
$current_user    = $is_logged_in ? wp_get_current_user() : null;
$u_name          = $is_logged_in ? ( $current_user->display_name ?: $current_user->user_login ) : '';

$wallet_summary = class_exists( '\HackersShikkhok\Theme\Modules\Platform\UserEcosystem' )
    ? \HackersShikkhok\Theme\Modules\Platform\UserEcosystem::get_wallet_summary( $current_user_id )
    : array( 'balance_bdt' => 0.0, 'points' => 0 );

$balance = (float) ( $wallet_summary['balance_bdt'] ?? 0.0 );
$xp      = (int) ( $wallet_summary['points'] ?? 0 );

$tier_info = class_exists( '\HackersShikkhok\Theme\Modules\LMS\Wallet_Economy' )
    ? \HackersShikkhok\Theme\Modules\LMS\Wallet_Economy::resolve_rank_for_xp( $xp )
    : array( 'level' => max( 1, (int) floor( $xp / 500 ) + 1 ), 'rank_title' => 'Cyber Cadet' );

$ledger_entries = ( $is_logged_in && class_exists( '\HackersShikkhok\Theme\Modules\Platform\UserEcosystem' ) )
    ? \HackersShikkhok\Theme\Modules\Platform\UserEcosystem::get_user_ledger_with_links( $current_user_id, 100 )
    : array();

$total_bdt_earned    = 0.0;
$total_bdt_withdrawn = 0.0;
$total_xp_earned     = 0;

foreach ( $ledger_entries as $entry ) {
    if ( ! empty( $entry['is_debit'] ) ) {
        $total_bdt_withdrawn += (float) $entry['amount_bdt'];
    } else {
        $total_bdt_earned += (float) $entry['amount_bdt'];
    }
    if ( (int) $entry['points_delta'] > 0 ) {
        $total_xp_earned += (int) $entry['points_delta'];
    }
}

// Also fetch pending PPC earnings if available
global $wpdb;
$pending_ppc = array();
if ( $is_logged_in && $current_user_id > 0 && $wpdb ) {
    $ppc_table = $wpdb->prefix . 'hs_ppc_earnings';
    if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $ppc_table ) ) === $ppc_table ) {
        $pending_rows = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT id, post_id, earning_type, amount, created_at FROM {$ppc_table} WHERE user_id = %d AND status = 'pending' ORDER BY id DESC LIMIT 20",
                $current_user_id
            ),
            ARRAY_A
        );
        foreach ( (array) $pending_rows as $pr ) {
            $pid  = (int) ( $pr['post_id'] ?? 0 );
            $url  = $pid > 0 ? ( get_permalink( $pid ) ?: home_url( '/dashboard/?tab=posts' ) ) : home_url( '/dashboard/?tab=wallet' );
            $title = $pid > 0 ? ( get_the_title( $pid ) ?: 'Post #' . $pid ) : 'Activity Earning';
            $pending_ppc[] = array(
                'type'   => strtoupper( (string) ( $pr['earning_type'] ?? 'post' ) ),
                'amount' => (float) ( $pr['amount'] ?? 0 ),
                'title'  => $title,
                'url'    => $url,
                'date'   => gmdate( 'M d, Y', strtotime( (string) ( $pr['created_at'] ?? 'now' ) ) ),
            );
        }
    }
}

$ppc_settings = class_exists( '\HackersShikkhok\Theme\Modules\Monetization\PostPayCounterEngine' )
    ? \HackersShikkhok\Theme\Modules\Monetization\PostPayCounterEngine::get_settings()
    : array( 'min_payout' => 500.00, 'rate_publish' => 50.00, 'rate_view' => 0.10, 'rate_comment' => 2.00 );
?>

<main id="primary" class="hs-balance-page">
    <div class="hs-balance-shell">

        <nav class="hs-balance-crumbs" aria-label="Breadcrumb">
            <a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="hs-tap-red">Home</a>
            <span aria-hidden="true">/</span>
            <span>Balance &amp; Points Breakdown</span>
        </nav>

        <?php if ( ! $is_logged_in ) : ?>
            <section class="hs-bal-guest-card">
                <div class="hs-bal-taka-hero" aria-hidden="true">৳</div>
                <h1>Your Balance &amp; Points Ledger</h1>
                <p>
                    Sign in to view your live BDT monetary balance, Scholar XP points, and a detailed clickable breakdown of every reward you earned across articles, Q&amp;A solutions, tools, and Academy courses.
                </p>
                <div class="hs-bal-guest-actions">
                    <button type="button" class="hs-btn-solid-primary hs-tap-red" onclick="if(window.openHsAuthModal) openHsAuthModal('login');">
                        Sign In to View Balance
                    </button>
                    <button type="button" class="hs-btn-outline-secondary hs-tap-red" onclick="if(window.openHsAuthModal) openHsAuthModal('register');">
                        Create Free Account
                    </button>
                </div>
            </section>
        <?php else : ?>
            <!-- Top Balance Hero Overview -->
            <section class="hs-bal-hero-card">
                <div class="hs-bal-hero-top">
                    <div class="hs-bal-user-block">
                        <div class="hs-bal-taka-hero" aria-hidden="true">৳</div>
                        <div>
                            <div class="hs-bal-eyebrow">Authoritative Wallet · <?php echo esc_html( $u_name ); ?></div>
                            <h1 class="hs-bal-title">Balance &amp; Points Details</h1>
                            <div class="hs-bal-sub">
                                Every BDT payout and Scholar XP reward is itemized below — click any entry to visit the source content directly.
                            </div>
                        </div>
                    </div>

                    <div class="hs-bal-cta-cluster">
                        <a href="<?php echo esc_url( home_url( '/withdraw/' ) ); ?>" class="hs-btn-solid-primary hs-tap-red">
                            💸 Withdraw BDT
                        </a>
                        <a href="<?php echo esc_url( home_url( '/new-post/' ) ); ?>" class="hs-btn-outline-secondary hs-tap-red">
                            ✍️ Write &amp; Earn
                        </a>
                    </div>
                </div>

                <div class="hs-bal-kpi-grid">
                    <div class="hs-bal-kpi-box hs-bal-kpi-box--primary">
                        <span class="hs-bal-kpi-label">Available Balance</span>
                        <div class="hs-bal-kpi-value hs-tabular">৳ <?php echo esc_html( number_format( $balance, 2 ) ); ?></div>
                        <span class="hs-bal-kpi-meta">BDT <?php echo esc_html( number_format( $balance, 2 ) ); ?> · Min Payout BDT <?php echo esc_html( number_format( (float) ( $ppc_settings['min_payout'] ?? 500 ), 0 ) ); ?></span>
                    </div>

                    <div class="hs-bal-kpi-box hs-bal-kpi-box--xp">
                        <span class="hs-bal-kpi-label">Total Points (XP)</span>
                        <div class="hs-bal-kpi-value hs-tabular"><?php echo esc_html( number_format( (float) $xp ) ); ?> XP</div>
                        <span class="hs-bal-kpi-meta">Lv.<?php echo (int) ( $tier_info['level'] ?? 1 ); ?> · <?php echo esc_html( (string) ( $tier_info['rank_title'] ?? 'Cyber Cadet' ) ); ?></span>
                    </div>

                    <div class="hs-bal-kpi-box">
                        <span class="hs-bal-kpi-label">Lifetime Credited</span>
                        <div class="hs-bal-kpi-value hs-tabular">+৳ <?php echo esc_html( number_format( $total_bdt_earned, 2 ) ); ?></div>
                        <span class="hs-bal-kpi-meta">Withdrawn: ৳ <?php echo esc_html( number_format( $total_bdt_withdrawn, 2 ) ); ?></span>
                    </div>
                </div>
            </section>

            <?php if ( ! empty( $pending_ppc ) ) : ?>
            <section class="hs-bal-section-card hs-bal-pending-card">
                <div class="hs-bal-sec-head">
                    <div>
                        <h2>⏳ Pending Earnings Review (<?php echo count( $pending_ppc ); ?>)</h2>
                        <p>Click any post below to review it while awaiting moderation approval.</p>
                    </div>
                </div>
                <div class="hs-bal-tx-list">
                    <?php foreach ( $pending_ppc as $pp ) : ?>
                        <a href="<?php echo esc_url( $pp['url'] ); ?>" class="hs-bal-tx-item hs-tap-red">
                            <div class="hs-bal-tx-icon" aria-hidden="true">⏳</div>
                            <div class="hs-bal-tx-main">
                                <div class="hs-bal-tx-title"><?php echo esc_html( $pp['title'] ); ?></div>
                                <div class="hs-bal-tx-meta">
                                    <span><?php echo esc_html( $pp['type'] ); ?></span>
                                    <span>·</span>
                                    <span><?php echo esc_html( $pp['date'] ); ?></span>
                                    <span class="hs-bal-tx-visit">Open Post →</span>
                                </div>
                            </div>
                            <div class="hs-bal-tx-amounts">
                                <span class="hs-bal-chip hs-bal-chip--pending">+৳ <?php echo esc_html( number_format( $pp['amount'], 2 ) ); ?> Pending</span>
                            </div>
                        </a>
                    <?php endforeach; ?>
                </div>
            </section>
            <?php endif; ?>

            <!-- Full Clickable Earnings & Points Breakdown -->
            <section class="hs-bal-section-card">
                <div class="hs-bal-sec-head">
                    <div>
                        <h2>📋 Earnings &amp; Points Breakdown (<?php echo count( $ledger_entries ); ?>)</h2>
                        <p>See exact BDT &amp; XP earned per article, Q&amp;A solution, tool usage, or course — tap any item to visit directly.</p>
                    </div>
                    <div class="hs-bal-filter-bar" role="tablist" aria-label="Filter transactions">
                        <button type="button" class="hs-bal-filter-btn is-active hs-tap-red" role="tab" aria-selected="true" data-bal-filter="all">All</button>
                        <button type="button" class="hs-bal-filter-btn hs-tap-red" role="tab" aria-selected="false" data-bal-filter="bdt">BDT (৳)</button>
                        <button type="button" class="hs-bal-filter-btn hs-tap-red" role="tab" aria-selected="false" data-bal-filter="xp">Points (XP)</button>
                        <button type="button" class="hs-bal-filter-btn hs-tap-red" role="tab" aria-selected="false" data-bal-filter="debit">Withdrawals</button>
                    </div>
                </div>

                <?php if ( empty( $ledger_entries ) ) : ?>
                    <div class="hs-bal-empty">
                        <p>No balance or point transactions recorded yet.</p>
                        <div style="display:flex; gap:10px; justify-content:center; flex-wrap:wrap;">
                            <a href="<?php echo esc_url( home_url( '/new-post/' ) ); ?>" class="hs-btn-solid-primary hs-tap-red">Publish a Tutorial (+BDT / +100 XP)</a>
                            <a href="<?php echo esc_url( home_url( '/forum/' ) ); ?>" class="hs-btn-outline-secondary hs-tap-red">Answer Q&amp;A (+XP / BDT)</a>
                        </div>
                    </div>
                <?php else : ?>
                    <div class="hs-bal-tx-list" id="hs-bal-tx-list">
                        <?php foreach ( $ledger_entries as $entry ) :
                            $amt       = (float) $entry['amount_bdt'];
                            $pts       = (int) $entry['points_delta'];
                            $is_debit  = ! empty( $entry['is_debit'] );
                            $ref_upper = strtoupper( (string) $entry['reference_id'] );

                            $icon = '⚡';
                            if ( $is_debit ) {
                                $icon = '💸';
                            } elseif ( str_starts_with( $ref_upper, 'POST-' ) || str_starts_with( $ref_upper, 'PPC-' ) ) {
                                $icon = '✍️';
                            } elseif ( str_starts_with( $ref_upper, 'SOL-' ) || str_starts_with( $ref_upper, 'ANS-' ) || str_starts_with( $ref_upper, 'Q-' ) ) {
                                $icon = '💬';
                            } elseif ( str_starts_with( $ref_upper, 'LESSON-' ) || str_starts_with( $ref_upper, 'QUIZ-' ) ) {
                                $icon = '🎓';
                            } elseif ( str_starts_with( $ref_upper, 'TOOL' ) ) {
                                $icon = '🛠️';
                            } elseif ( str_starts_with( $ref_upper, 'CTF-' ) ) {
                                $icon = '🚩';
                            }

                            $filter_tags = array( 'all' );
                            if ( $amt > 0 && ! $is_debit ) {
                                $filter_tags[] = 'bdt';
                            }
                            if ( 0 !== $pts ) {
                                $filter_tags[] = 'xp';
                            }
                            if ( $is_debit ) {
                                $filter_tags[] = 'debit';
                            }
                        ?>
                            <a href="<?php echo esc_url( (string) $entry['target_url'] ); ?>"
                               class="hs-bal-tx-item hs-tap-red"
                               data-bal-tags="<?php echo esc_attr( implode( ' ', $filter_tags ) ); ?>">
                                <div class="hs-bal-tx-icon" aria-hidden="true"><?php echo esc_html( $icon ); ?></div>
                                <div class="hs-bal-tx-main">
                                    <div class="hs-bal-tx-title"><?php echo esc_html( (string) $entry['description'] ); ?></div>
                                    <div class="hs-bal-tx-meta">
                                        <span><?php echo esc_html( (string) $entry['date_label'] ); ?></span>
                                        <span>·</span>
                                        <span class="hs-bal-tx-ref"><?php echo esc_html( (string) $entry['reference_id'] ); ?></span>
                                        <span>·</span>
                                        <span><?php echo esc_html( (string) $entry['status'] ); ?></span>
                                        <span class="hs-bal-tx-visit"><?php echo esc_html( (string) $entry['target_label'] ); ?></span>
                                    </div>
                                </div>
                                <div class="hs-bal-tx-amounts">
                                    <?php if ( $amt > 0 ) : ?>
                                        <span class="hs-bal-chip hs-tabular <?php echo $is_debit ? 'hs-bal-chip--debit' : 'hs-bal-chip--credit'; ?>">
                                            <?php echo $is_debit ? '-৳ ' : '+৳ '; ?><?php echo esc_html( number_format( $amt, 2 ) ); ?>
                                        </span>
                                    <?php endif; ?>
                                    <?php if ( 0 !== $pts ) : ?>
                                        <span class="hs-bal-chip hs-bal-chip--xp hs-tabular">
                                            <?php echo $pts > 0 ? '+' . $pts : $pts; ?> XP
                                        </span>
                                    <?php endif; ?>
                                    <?php if ( 0.0 === $amt && 0 === $pts ) : ?>
                                        <span class="hs-bal-chip hs-tabular">৳ 0.00</span>
                                    <?php endif; ?>
                                </div>
                            </a>
                        <?php endforeach; ?>
                    </div>
                    <div id="hs-bal-filter-empty" class="hs-bal-empty" style="display:none;">
                        <p>No matching transactions in this category.</p>
                    </div>
                <?php endif; ?>
            </section>
        <?php endif; ?>
    </div>
</main>

<style>
.hs-balance-page {
    background: var(--hs-bg);
    color: var(--hs-text-main);
    min-height: 78vh;
    padding: 20px 14px 80px;
}
.hs-balance-shell {
    max-width: 1080px;
    margin: 0 auto;
    display: flex;
    flex-direction: column;
    gap: 16px;
}
.hs-balance-crumbs {
    display: flex;
    align-items: center;
    gap: 8px;
    font-size: 12.5px;
    color: var(--hs-text-muted);
    font-family: var(--font-mono);
}
.hs-balance-crumbs a {
    color: var(--hs-accent-primary);
    font-weight: 700;
    text-decoration: none;
    padding: 3px 7px;
    border-radius: 6px;
}
.hs-bal-hero-card,
.hs-bal-section-card,
.hs-bal-guest-card {
    background: var(--hs-card-bg);
    border: 1px solid var(--hs-border-line);
    border-radius: 16px;
    padding: 20px;
    box-shadow: var(--hs-shadow-card);
}
.hs-bal-guest-card {
    text-align: center;
    max-width: 580px;
    margin: 24px auto;
    padding: 32px 22px;
}
.hs-bal-guest-card h1 {
    margin: 12px 0 8px;
    font-size: 1.45rem;
    font-weight: 800;
}
.hs-bal-guest-card p {
    color: var(--hs-text-muted);
    font-size: 13.5px;
    line-height: 1.6;
    margin: 0 0 20px;
}
.hs-bal-guest-actions {
    display: flex;
    justify-content: center;
    gap: 10px;
    flex-wrap: wrap;
}
.hs-bal-hero-top {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 14px;
    margin-bottom: 18px;
}
.hs-bal-user-block {
    display: flex;
    align-items: center;
    gap: 14px;
    min-width: 0;
}
.hs-bal-taka-hero {
    width: 48px;
    height: 48px;
    border-radius: 50%;
    background: linear-gradient(135deg, #2563EB 0%, #4F46E5 100%);
    color: #FFFFFF;
    font-size: 24px;
    font-weight: 900;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
    box-shadow: 0 6px 16px rgba(37, 99, 235, 0.28);
}
.hs-bal-eyebrow {
    font-size: 11px;
    font-family: var(--font-mono);
    font-weight: 700;
    color: var(--hs-accent-primary);
    text-transform: uppercase;
    letter-spacing: 0.04em;
    margin-bottom: 2px;
}
.hs-bal-title {
    margin: 0;
    font-size: clamp(1.25rem, 2.5vw, 1.7rem);
    font-weight: 800;
    line-height: 1.2;
}
.hs-bal-sub {
    margin-top: 4px;
    font-size: 12.5px;
    color: var(--hs-text-muted);
}
.hs-bal-cta-cluster {
    display: flex;
    align-items: center;
    gap: 8px;
    flex-wrap: wrap;
}
.hs-bal-kpi-grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 12px;
}
.hs-bal-kpi-box {
    background: var(--hs-bg-elevated);
    border: 1px solid var(--hs-border-line);
    border-radius: 12px;
    padding: 14px 16px;
}
.hs-bal-kpi-box--primary {
    border-color: rgba(37, 99, 235, 0.35);
}
.hs-bal-kpi-box--xp {
    border-color: rgba(79, 70, 229, 0.35);
}
.hs-bal-kpi-label {
    display: block;
    font-size: 11px;
    font-weight: 700;
    color: var(--hs-text-muted);
    text-transform: uppercase;
    letter-spacing: 0.04em;
}
.hs-bal-kpi-value {
    font-size: clamp(1.3rem, 2.4vw, 1.75rem);
    font-weight: 900;
    margin: 4px 0 3px;
    color: var(--hs-text-main);
}
.hs-bal-kpi-box--primary .hs-bal-kpi-value {
    color: var(--hs-accent-emerald);
}
.hs-bal-kpi-box--xp .hs-bal-kpi-value {
    color: var(--hs-accent-indigo);
}
.hs-bal-kpi-meta {
    display: block;
    font-size: 11.5px;
    color: var(--hs-text-muted);
    font-family: var(--font-mono);
}
.hs-bal-sec-head {
    display: flex;
    justify-content: space-between;
    align-items: flex-end;
    flex-wrap: wrap;
    gap: 12px;
    margin-bottom: 14px;
    padding-bottom: 12px;
    border-bottom: 1px solid var(--hs-border-line);
}
.hs-bal-sec-head h2 {
    margin: 0 0 3px;
    font-size: 1.08rem;
    font-weight: 800;
}
.hs-bal-sec-head p {
    margin: 0;
    font-size: 12.5px;
    color: var(--hs-text-muted);
}
.hs-bal-filter-bar {
    display: flex;
    gap: 6px;
    flex-wrap: wrap;
}
.hs-bal-filter-btn {
    padding: 6px 12px;
    border-radius: 8px;
    border: 1px solid var(--hs-border-line);
    background: var(--hs-bg-elevated);
    color: var(--hs-text-main);
    font-size: 12px;
    font-weight: 700;
    cursor: pointer;
}
.hs-bal-filter-btn.is-active {
    background: var(--hs-accent-primary);
    border-color: var(--hs-accent-primary);
    color: #FFFFFF;
}
.hs-bal-tx-list {
    display: flex;
    flex-direction: column;
    gap: 9px;
}
.hs-bal-tx-item {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    padding: 12px 14px;
    border-radius: 12px;
    background: var(--hs-bg-elevated);
    border: 1px solid var(--hs-border-line);
    color: var(--hs-text-main);
    text-decoration: none;
    transition: border-color 0.15s ease, transform 0.15s ease;
}
.hs-bal-tx-item:hover {
    border-color: var(--hs-accent-primary);
    transform: translateY(-1px);
}
.hs-bal-tx-icon {
    width: 38px;
    height: 38px;
    border-radius: 10px;
    background: var(--hs-card-bg);
    border: 1px solid var(--hs-border-line);
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 17px;
    flex-shrink: 0;
}
.hs-bal-tx-main {
    flex: 1;
    min-width: 0;
}
.hs-bal-tx-title {
    font-size: 13.5px;
    font-weight: 700;
    color: var(--hs-text-main);
    line-height: 1.38;
    margin-bottom: 4px;
}
.hs-bal-tx-meta {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 6px;
    font-size: 11.5px;
    color: var(--hs-text-muted);
}
.hs-bal-tx-ref {
    font-family: var(--font-mono);
    font-size: 11px;
}
.hs-bal-tx-visit {
    color: var(--hs-accent-primary);
    font-weight: 700;
}
.hs-bal-tx-amounts {
    display: flex;
    align-items: center;
    justify-content: flex-end;
    flex-wrap: wrap;
    gap: 6px;
    flex-shrink: 0;
}
.hs-bal-chip {
    display: inline-flex;
    align-items: center;
    padding: 4px 9px;
    border-radius: 7px;
    font-family: var(--font-mono);
    font-size: 12px;
    font-weight: 800;
    background: var(--hs-card-bg);
    border: 1px solid var(--hs-border-line);
    white-space: nowrap;
}
.hs-bal-chip--credit {
    color: var(--hs-accent-emerald);
    border-color: rgba(5, 150, 105, 0.35);
}
.hs-bal-chip--debit {
    color: var(--hs-accent-red);
    border-color: rgba(220, 38, 38, 0.35);
}
.hs-bal-chip--xp {
    color: var(--hs-accent-indigo);
    border-color: rgba(79, 70, 229, 0.35);
}
.hs-bal-chip--pending {
    color: var(--hs-accent-amber);
    border-color: rgba(217, 119, 6, 0.35);
}
.hs-bal-empty {
    text-align: center;
    padding: 26px 14px;
    color: var(--hs-text-muted);
    font-size: 13px;
}
@media (max-width: 768px) {
    .hs-bal-kpi-grid {
        grid-template-columns: 1fr;
        gap: 10px;
    }
    .hs-bal-hero-card,
    .hs-bal-section-card {
        padding: 15px;
        border-radius: 14px;
    }
    .hs-bal-tx-item {
        flex-wrap: wrap;
        padding: 11px 12px;
        gap: 8px 10px;
    }
    .hs-bal-tx-amounts {
        width: 100%;
        justify-content: flex-start;
        padding-left: 48px;
    }
}
</style>

<script>
(function() {
    var btns = document.querySelectorAll('.hs-bal-filter-btn');
    var items = document.querySelectorAll('#hs-bal-tx-list .hs-bal-tx-item');
    var emptyBox = document.getElementById('hs-bal-filter-empty');
    if (!btns.length || !items.length) return;

    btns.forEach(function(btn) {
        btn.addEventListener('click', function() {
            var filter = btn.getAttribute('data-bal-filter') || 'all';
            btns.forEach(function(b) {
                var isAct = (b === btn);
                b.classList.toggle('is-active', isAct);
                b.setAttribute('aria-selected', isAct ? 'true' : 'false');
            });
            var shown = 0;
            items.forEach(function(item) {
                var tags = (item.getAttribute('data-bal-tags') || '').split(/\s+/);
                var match = (filter === 'all') || (tags.indexOf(filter) !== -1);
                item.style.display = match ? 'flex' : 'none';
                if (match) shown++;
            });
            if (emptyBox) emptyBox.style.display = (shown === 0) ? 'block' : 'none';
        });
    });
})();
</script>

<?php get_footer(); ?>
