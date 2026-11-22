<?php
/**
 * Dedicated Verified Tool Workspace & SEO Technical Guide Template Part
 * Mobile-First Runner Stage above the fold + Light/Dark CSS tokens + Guarded AdSense.
 *
 * @package HackersShikkhok
 */
declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

use HackersShikkhok\Theme\Modules\Tools\VerifiedToolsCatalog;
use HackersShikkhok\Theme\Modules\Tools\ToolFactory;
use HackersShikkhok\Theme\Modules\Monetization\AdSenseAutomationEngine;

$tool           = isset( $args['tool'] ) && is_array( $args['tool'] ) ? $args['tool'] : array();
$verified_tools = isset( $args['verified_tools'] ) && is_array( $args['verified_tools'] ) ? $args['verified_tools'] : array();
$tool_slug      = sanitize_key( (string) ( $args['tool_slug'] ?? ( $tool['id'] ?? '' ) ) );

if ( '' === $tool_slug || empty( $tool ) ) {
    return;
}

$tool_id       = (string) ( $tool['id'] ?? $tool_slug );
$tool_name     = (string) ( $tool['name'] ?? ucwords( str_replace( '-', ' ', $tool_id ) ) );
$tool_pillar   = (string) ( $tool['pillar'] ?? VerifiedToolsCatalog::resolve_pillar_slug( $tool_id, (string) ( $tool['category'] ?? '' ) ) );
$tool_cat      = VerifiedToolsCatalog::get_pillar_label( $tool_pillar );
$tool_cat_url  = home_url( '/tools/category/' . rawurlencode( $tool_pillar ) . '/' );
$tool_desc     = (string) ( $tool['short_desc'] ?? 'Deterministic privacy-first browser developer utility.' );
$ext_url       = (string) ( $tool['tool_url'] ?? '' );
$post_id       = (int) ( $args['post_id'] ?? 0 );
$canonical_url = home_url( '/tools/' . rawurlencode( $tool_id ) . '/' );

$sample_val  = VerifiedToolsCatalog::get_sample_payload( $tool_id );
$docs        = VerifiedToolsCatalog::get_tool_documentation( $tool );
$rev_summary = class_exists( ToolFactory::class )
    ? ToolFactory::get_tool_reviews( $tool_id )
    : array( 'avg_rating' => 0.0, 'review_count' => 0, 'reviews' => array() );

$is_logged_in   = is_user_logged_in();
$current_uid    = get_current_user_id();
$rest_nonce     = wp_create_nonce( 'wp_rest' );
$rest_base      = esc_url_raw( rest_url( 'hackersshikkhok/v1' ) );
$login_url      = wp_login_url( $canonical_url );
$user_bookmarks = $is_logged_in ? get_user_meta( $current_uid, '_hs_user_bookmarks', true ) : array();
if ( ! is_array( $user_bookmarks ) ) {
    $user_bookmarks = array();
}
$is_saved = isset( $user_bookmarks[ 'tool_' . $tool_id ] ) || isset( $user_bookmarks[ $tool_id ] );

$is_txt_maker = ( 'text-to-file' === $tool_id );
$is_pass_gen  = ( 'password-generator' === $tool_id );
$is_case_conv = ( 'case-converter' === $tool_id );
$specs        = isset( $docs['specs'] ) && is_array( $docs['specs'] ) ? $docs['specs'] : array( '100% Free Utility', 'Zero Server Uploads', 'UTF-8 Ready' );
$audiences    = isset( $docs['audiences'] ) && is_array( $docs['audiences'] ) ? $docs['audiences'] : array();
$comparison   = isset( $docs['comparison'] ) && is_array( $docs['comparison'] ) ? $docs['comparison'] : array();
$faqs         = isset( $docs['faqs'] ) && is_array( $docs['faqs'] ) ? $docs['faqs'] : array();
?>

<article class="hs-standalone-tool-container hs-portal-container" style="max-width:1180px;padding-bottom:64px;color:var(--hs-text-main);">

    <!-- Breadcrumbs -->
    <nav class="hs-breadcrumbs hs-breadcrumb" aria-label="Breadcrumb">
        <a href="<?php echo esc_url( home_url( '/' ) ); ?>">Home</a>
        <span aria-hidden="true">/</span>
        <a href="<?php echo esc_url( home_url( '/tools/' ) ); ?>">Tools</a>
        <span aria-hidden="true">/</span>
        <a href="<?php echo esc_url( $tool_cat_url ); ?>"><?php echo esc_html( $tool_cat ); ?></a>
        <span aria-hidden="true">/</span>
        <span style="color:var(--hs-text-main);font-weight:700;"><?php echo esc_html( $tool_name ); ?></span>
    </nav>

    <div class="hs-tool-single-flow">
        <!-- Mobile-First Primary Stage: Tool Compact Header + Immediate Runner -->
        <div class="hs-tool-stage-primary">
            <header class="hs-portal-hero" style="padding:20px 22px;margin-bottom:16px;border-top:3px solid var(--hs-platform-tools);">
                <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:10px;margin-bottom:10px;">
                    <div style="font-size:12px;color:var(--hs-text-muted);font-family:var(--font-mono);display:flex;flex-wrap:wrap;gap:8px;align-items:center;">
                        <a href="<?php echo esc_url( $tool_cat_url ); ?>" class="hs-portal-kicker hs-portal-kicker--tools" style="text-decoration:none;"><?php echo esc_html( $tool_cat ); ?></a>
                        <span aria-hidden="true">·</span>
                        <span>Browser-Native Engine</span>
                        <span aria-hidden="true">·</span>
                        <span class="hs-tabular" style="color:var(--hs-platform-community);font-weight:700;">
                            <?php echo $rev_summary['review_count'] > 0
                                ? esc_html( 'Rating ' . $rev_summary['avg_rating'] . '/5 (' . $rev_summary['review_count'] . ')' )
                                : 'Free &amp; Ready'; ?>
                        </span>
                    </div>

                    <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                        <button type="button" id="hs-single-bookmark-btn"
                                class="hs-btn-ghost"
                                style="min-height:36px;padding:6px 12px;font-size:12px;color:<?php echo $is_saved ? 'var(--hs-platform-community)' : 'var(--hs-text-main)'; ?>;"
                                onclick="HS_SINGLE_WS.toggleBookmark()">
                            <?php echo $is_saved ? '★ Bookmarked' : 'Bookmark'; ?>
                        </button>
                        <button type="button"
                                class="hs-btn-ghost"
                                style="min-height:36px;padding:6px 12px;font-size:12px;color:#f43f5e;border-color:rgba(244,63,94,0.35);"
                                onclick="HS_SINGLE_WS.openReportModal()">
                            Report Issue
                        </button>
                        <a href="<?php echo esc_url( home_url( '/tools/' ) ); ?>" class="hs-btn-ghost" style="min-height:36px;padding:6px 12px;font-size:12px;">
                            &larr; All Tools
                        </a>
                    </div>
                </div>

                <h1 class="hs-portal-title" style="margin:4px 0 8px;">
                    <?php echo esc_html( (string) ( $docs['hero_title'] ?? $tool_name ) ); ?>
                </h1>

                <p class="hs-portal-subtitle" style="margin-bottom:10px;max-width:860px;">
                    <?php echo esc_html( (string) ( $docs['hero_subtitle'] ?? $tool_desc ) ); ?>
                </p>

                <div style="font-size:11.5px;color:var(--hs-text-muted);font-family:var(--font-mono);display:flex;flex-wrap:wrap;gap:8px;align-items:center;">
                    <?php foreach ( $specs as $s_idx => $spec_label ) : ?>
                        <?php if ( $s_idx > 0 ) : ?><span aria-hidden="true">·</span><?php endif; ?>
                        <span><?php echo esc_html( $spec_label ); ?></span>
                    <?php endforeach; ?>
                    <?php if ( '' !== $ext_url ) : ?>
                        <span aria-hidden="true">·</span>
                        <a href="<?php echo esc_url( $ext_url ); ?>" target="_blank" rel="noopener noreferrer" style="color:var(--hs-platform-tools);text-decoration:none;font-weight:700;">Official Reference &#8599;</a>
                    <?php endif; ?>
                </div>
            </header>

            <!-- Immediate Above-the-Fold Interactive Workspace -->
            <section class="hs-surface-card hs-tool-runner-card" style="padding:20px;border-color:var(--hs-platform-tools);">

                <?php if ( $is_txt_maker ) : ?>
                    <div style="display:flex;justify-content:space-between;align-items:flex-end;flex-wrap:wrap;gap:14px;margin-bottom:16px;padding-bottom:16px;border-bottom:1px solid var(--hs-border-line);">
                        <div style="flex:1;min-width:240px;max-width:440px;">
                            <label for="hs-txt-filename" style="display:block;color:var(--hs-text-main);font-weight:700;font-size:12px;margin-bottom:6px;">
                                File Name (.txt added automatically)
                            </label>
                            <div class="hs-code-surface" style="display:flex;align-items:center;border-radius:10px;overflow:hidden;">
                                <input type="text" id="hs-txt-filename" value="note" placeholder="note"
                                       style="flex:1;min-width:0;background:transparent;border:none;padding:11px 14px;color:var(--hs-code-ink);font-family:var(--font-mono);font-size:14px;outline:none;" />
                                <span style="padding:11px 14px;background:rgba(255,255,255,0.06);color:#20DCC5;font-family:var(--font-mono);font-size:13px;font-weight:700;border-left:1px solid rgba(255,255,255,0.12);">.txt</span>
                            </div>
                        </div>

                        <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;">
                            <button type="button" onclick="HS_SINGLE_WS.loadSample()" class="hs-btn-ghost" style="min-height:40px;padding:8px 12px;font-size:12px;">Load Sample</button>
                            <button type="button" onclick="HS_SINGLE_WS.copyInputText()" class="hs-btn-ghost" style="min-height:40px;padding:8px 12px;font-size:12px;">Copy Text</button>
                            <button type="button" onclick="HS_SINGLE_WS.clearAll()" class="hs-btn-ghost" style="min-height:40px;padding:8px 12px;font-size:12px;color:#f43f5e;border-color:rgba(244,63,94,0.35);">Clear</button>
                            <button type="button" onclick="HS_SINGLE_WS.downloadTxtDirect()" class="hs-btn-pillar hs-btn-pillar--tools">Download .txt File</button>
                        </div>
                    </div>

                    <label for="hs-single-input" class="screen-reader-text" style="position:absolute;left:-9999px;">Plain Text Editor</label>
                    <textarea id="hs-single-input" rows="11"
                              placeholder="Start typing or paste your notes, code snippets, .env rules, or plain text here..."
                              class="hs-code-surface"
                              style="width:100%;box-sizing:border-box;padding:14px;font-family:var(--font-mono);font-size:14px;line-height:1.65;resize:vertical;outline:none;margin-bottom:12px;"></textarea>

                    <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;font-size:12px;font-family:var(--font-mono);color:var(--hs-text-muted);margin-bottom:16px;">
                        <div id="hs-live-metrics" class="hs-tabular">
                            0 chars · 0 words · 0 lines · 0 UTF-8 bytes
                        </div>
                        <div id="hs-single-status" style="color:var(--hs-platform-tools);font-weight:700;">
                            Auto-saved in browser storage
                        </div>
                    </div>

                <?php else : ?>
                    <?php if ( $is_pass_gen ) : ?>
                        <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:14px;margin-bottom:16px;padding-bottom:14px;border-bottom:1px solid var(--hs-border-line);">
                            <div style="display:flex;align-items:center;gap:14px;flex:1;min-width:240px;">
                                <label for="hs-pw-len-range" style="font-size:13px;font-weight:700;color:var(--hs-text-main);white-space:nowrap;">
                                    Password Length: <span id="hs-pw-len-val" class="hs-tabular" style="color:var(--hs-platform-tools);">18</span>
                                </label>
                                <input type="range" id="hs-pw-len-range" min="8" max="64" value="18"
                                       oninput="HS_SINGLE_WS.syncPasswordLen(this.value)"
                                       style="flex:1;max-width:260px;accent-color:var(--hs-platform-tools);cursor:pointer;" />
                            </div>
                            <button type="button" onclick="HS_SINGLE_WS.execute()" class="hs-btn-pillar hs-btn-pillar--tools">
                                Generate Passwords
                            </button>
                        </div>
                    <?php elseif ( $is_case_conv ) : ?>
                        <div style="display:flex;flex-wrap:wrap;gap:8px;margin-bottom:14px;padding-bottom:14px;border-bottom:1px solid var(--hs-border-line);">
                            <button type="button" onclick="HS_SINGLE_WS.applyQuickCase('upper')" class="hs-btn-ghost" style="min-height:36px;padding:6px 12px;font-size:12px;">UPPERCASE</button>
                            <button type="button" onclick="HS_SINGLE_WS.applyQuickCase('lower')" class="hs-btn-ghost" style="min-height:36px;padding:6px 12px;font-size:12px;">lowercase</button>
                            <button type="button" onclick="HS_SINGLE_WS.applyQuickCase('title')" class="hs-btn-ghost" style="min-height:36px;padding:6px 12px;font-size:12px;">Title Case</button>
                            <button type="button" onclick="HS_SINGLE_WS.applyQuickCase('camel')" class="hs-btn-ghost" style="min-height:36px;padding:6px 12px;font-size:12px;">camelCase</button>
                            <button type="button" onclick="HS_SINGLE_WS.applyQuickCase('snake')" class="hs-btn-ghost" style="min-height:36px;padding:6px 12px;font-size:12px;">snake_case</button>
                            <button type="button" onclick="HS_SINGLE_WS.applyQuickCase('kebab')" class="hs-btn-ghost" style="min-height:36px;padding:6px 12px;font-size:12px;">kebab-case</button>
                        </div>
                    <?php endif; ?>

                    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px;flex-wrap:wrap;gap:10px;">
                        <label for="hs-single-input" style="color:var(--hs-platform-tools);font-weight:800;font-size:13px;">
                            <?php echo $is_pass_gen ? 'Password Length / Entropy Seed' : 'Source Input'; ?>
                        </label>
                        <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
                            <span id="hs-live-metrics" class="hs-tabular" style="font-size:12px;color:var(--hs-text-muted);font-family:var(--font-mono);">0 chars · 0 lines</span>
                            <button type="button" onclick="HS_SINGLE_WS.loadSample()" class="hs-btn-ghost" style="min-height:34px;padding:5px 10px;font-size:12px;">Load Sample</button>
                            <button type="button" onclick="HS_SINGLE_WS.clearAll()" class="hs-btn-ghost" style="min-height:34px;padding:5px 10px;font-size:12px;color:#f43f5e;border-color:rgba(244,63,94,0.35);">Clear</button>
                        </div>
                    </div>

                    <textarea id="hs-single-input" rows="<?php echo $is_pass_gen ? '2' : '6'; ?>"
                              placeholder="<?php echo $is_pass_gen ? '18' : 'Paste or type your input here...'; ?>"
                              class="hs-code-surface"
                              style="width:100%;box-sizing:border-box;padding:14px;font-family:var(--font-mono);font-size:13px;line-height:1.6;resize:vertical;outline:none;margin-bottom:14px;"><?php echo $is_pass_gen ? '18' : ''; ?></textarea>

                    <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;margin-bottom:16px;">
                        <button type="button" onclick="HS_SINGLE_WS.execute()" class="hs-btn-pillar hs-btn-pillar--tools">
                            Process Result
                        </button>
                        <span id="hs-single-status" style="font-size:12px;font-weight:700;color:var(--hs-platform-tools);font-family:var(--font-mono);">
                            Ready · Client-Side Processing
                        </span>
                    </div>

                    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px;flex-wrap:wrap;gap:10px;">
                        <label for="hs-single-output" style="color:var(--hs-platform-academy);font-weight:800;font-size:13px;">
                            Output Result
                        </label>
                        <div style="display:flex;gap:8px;">
                            <button type="button" onclick="HS_SINGLE_WS.copyOutput()" class="hs-btn-ghost" style="min-height:34px;padding:5px 10px;font-size:12px;">Copy Output</button>
                            <button type="button" onclick="HS_SINGLE_WS.downloadOutput()" class="hs-btn-ghost" style="min-height:34px;padding:5px 10px;font-size:12px;color:var(--hs-platform-tools);">Download .txt</button>
                        </div>
                    </div>

                    <textarea id="hs-single-output" rows="6" readonly
                              placeholder="Processed result will appear here..."
                              class="hs-code-surface"
                              style="width:100%;box-sizing:border-box;padding:14px;color:#20DCC5;font-family:var(--font-mono);font-size:13px;line-height:1.6;resize:vertical;outline:none;margin-bottom:16px;"></textarea>
                <?php endif; ?>

                <!-- Daily Practice XP Reward Bar -->
                <div class="hs-surface-sub" style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;">
                    <div>
                        <div style="color:var(--hs-platform-tools);font-weight:800;font-size:13px;">Daily Practice Reward</div>
                        <div style="color:var(--hs-text-muted);font-size:12px;">Use this utility and claim +10 Scholar XP toward your academy rank once per day.</div>
                    </div>
                    <?php if ( $is_logged_in ) : ?>
                        <button type="button" id="hs-archive-reward-btn" onclick="HS_SINGLE_WS.claimDailyReward(this)" class="hs-btn-pillar hs-btn-pillar--tools">
                            Claim +10 Scholar XP
                        </button>
                    <?php else : ?>
                        <a href="<?php echo esc_url( $login_url ); ?>" class="hs-btn-ghost" style="border-color:var(--hs-platform-tools);color:var(--hs-platform-tools);">
                            Sign In to Earn XP &rarr;
                        </a>
                    <?php endif; ?>
                </div>
            </section>
        </div>

        <!-- Secondary Docs, AdSense (Guarded), Reviews, Related Tools -->
        <div class="hs-tool-docs-secondary">
            <?php
            if ( class_exists( AdSenseAutomationEngine::class ) ) {
                AdSenseAutomationEngine::render_ad_slot_guarded( 'tool_after_runner' );
            }
            ?>

            <!-- Technical Guide & Collapsible Reference Specs -->
            <section class="hs-surface-card" style="padding:24px;line-height:1.7;">
                <h2 style="font-size:1.3rem;font-weight:800;color:var(--hs-text-main);margin:0 0 10px;">
                    Technical Guide: <?php echo esc_html( $tool_name ); ?>
                </h2>
                <p style="color:var(--hs-text-muted);font-size:14px;margin:0 0 20px;max-width:75ch;">
                    <?php echo esc_html( (string) ( $docs['overview'] ?? '' ) ); ?>
                </p>

                <div style="display:grid;grid-template-columns:repeat(auto-fit, minmax(min(100%, 280px), 1fr));gap:14px;margin-bottom:20px;">
                    <div class="hs-surface-sub">
                        <h3 style="color:var(--hs-platform-tools);font-size:1rem;font-weight:800;margin:0 0 8px;">
                            <?php echo esc_html( (string) ( $docs['architecture_title'] ?? 'Browser-Native Execution Architecture' ) ); ?>
                        </h3>
                        <p style="color:var(--hs-text-muted);font-size:13px;margin:0;line-height:1.6;">
                            <?php echo esc_html( (string) ( $docs['architecture_body'] ?? '' ) ); ?>
                        </p>
                    </div>

                    <div class="hs-surface-sub">
                        <h3 style="color:var(--hs-platform-academy);font-size:1rem;font-weight:800;margin:0 0 8px;">
                            <?php echo esc_html( (string) ( $docs['standards_title'] ?? 'UTF-8 Fidelity & Engineering Standards' ) ); ?>
                        </h3>
                        <p style="color:var(--hs-text-muted);font-size:13px;margin:0;line-height:1.6;">
                            <?php echo esc_html( (string) ( $docs['standards_body'] ?? '' ) ); ?>
                        </p>
                    </div>
                </div>

                <div style="display:grid;gap:12px;margin-bottom:20px;">
                    <details class="hs-accordion" open>
                        <summary>How to Use This Tool &amp; Practical Use Cases</summary>
                        <div style="display:grid;grid-template-columns:repeat(auto-fit, minmax(min(100%, 260px), 1fr));gap:16px;margin-top:12px;">
                            <div>
                                <h4 style="color:var(--hs-text-main);font-size:13.5px;font-weight:800;margin:0 0 8px;">How to Use</h4>
                                <ol style="margin:0;padding-left:18px;color:var(--hs-text-muted);font-size:13px;">
                                    <?php foreach ( (array) ( $docs['how_to_steps'] ?? array() ) as $step ) : ?>
                                        <li style="margin-bottom:6px;"><?php echo esc_html( $step ); ?></li>
                                    <?php endforeach; ?>
                                </ol>
                            </div>
                            <div>
                                <h4 style="color:var(--hs-text-main);font-size:13.5px;font-weight:800;margin:0 0 8px;">Common Practical Use Cases</h4>
                                <ul style="margin:0;padding-left:18px;color:var(--hs-text-muted);font-size:13px;">
                                    <?php foreach ( (array) ( $docs['use_cases'] ?? array() ) as $uc ) : ?>
                                        <li style="margin-bottom:6px;"><?php echo esc_html( $uc ); ?></li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                        </div>
                    </details>

                    <?php if ( ! empty( $audiences ) ) : ?>
                        <details class="hs-accordion">
                            <summary>Who Can Use This Tool? (4 Roles)</summary>
                            <div style="display:grid;grid-template-columns:repeat(auto-fit, minmax(min(100%, 220px), 1fr));gap:12px;margin-top:12px;">
                                <?php foreach ( $audiences as $aud ) : ?>
                                    <div class="hs-surface-card" style="padding:14px;">
                                        <h4 style="color:var(--hs-platform-tools);font-size:13.5px;font-weight:800;margin:0 0 5px;"><?php echo esc_html( (string) ( $aud['title'] ?? '' ) ); ?></h4>
                                        <p style="color:var(--hs-text-muted);font-size:12px;margin:0;line-height:1.5;"><?php echo esc_html( (string) ( $aud['desc'] ?? '' ) ); ?></p>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </details>
                    <?php endif; ?>

                    <?php if ( ! empty( $comparison ) ) : ?>
                        <details class="hs-accordion">
                            <summary>Online Browser Tool vs. Desktop Software</summary>
                            <div style="overflow-x:auto;margin-top:12px;">
                                <table class="hs-specs-table">
                                    <thead>
                                        <tr>
                                            <th>Feature</th>
                                            <th style="color:var(--hs-platform-tools);">HackersShikkhok Browser Tool</th>
                                            <th>Desktop Software</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ( $comparison as $row ) : ?>
                                            <tr>
                                                <td><?php echo esc_html( (string) ( $row['feature'] ?? '' ) ); ?></td>
                                                <td><?php echo esc_html( (string) ( $row['browser'] ?? '' ) ); ?></td>
                                                <td style="color:var(--hs-text-muted);"><?php echo esc_html( (string) ( $row['desktop'] ?? '' ) ); ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </details>
                    <?php endif; ?>
                </div>

                <!-- Privacy Guarantee Notice -->
                <div class="hs-surface-sub" style="border-color:var(--hs-platform-tools);font-size:13px;margin-bottom:18px;">
                    <strong style="color:var(--hs-platform-tools);">Privacy &amp; Data Handling Guarantee:</strong>
                    <span style="color:var(--hs-text-main);"><?php echo esc_html( (string) ( $docs['security_guarantee'] ?? '' ) ); ?></span>
                </div>

                <!-- FAQ Accordion -->
                <?php if ( ! empty( $faqs ) ) : ?>
                    <h3 style="font-size:1.1rem;font-weight:800;color:var(--hs-text-main);margin:0 0 10px;">Frequently Asked Questions</h3>
                    <div style="display:grid;gap:8px;">
                        <?php foreach ( $faqs as $fq ) : ?>
                            <details class="hs-accordion">
                                <summary><?php echo esc_html( (string) ( $fq['q'] ?? '' ) ); ?></summary>
                                <p style="color:var(--hs-text-muted);font-size:13px;margin:8px 0 0;line-height:1.6;"><?php echo esc_html( (string) ( $fq['a'] ?? '' ) ); ?></p>
                            </details>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </section>

            <!-- Persistent Community Ratings & Reviews -->
            <section class="hs-surface-card" style="padding:22px;">
                <h2 style="font-size:1.2rem;font-weight:800;color:var(--hs-text-main);margin:0 0 4px;">Community Ratings &amp; Reviews</h2>
                <p id="hs-review-summary-line" class="hs-tabular" style="color:var(--hs-text-muted);font-size:13px;margin:0 0 14px;">
                    <?php echo $rev_summary['review_count'] > 0
                        ? esc_html( $rev_summary['avg_rating'] . ' / 5.0 average from ' . $rev_summary['review_count'] . ' verified user(s)' )
                        : 'No reviews yet. Share your feedback and earn +15 Scholar XP.'; ?>
                </p>

                <?php if ( $is_logged_in ) : ?>
                    <form id="hs-tool-review-form" onsubmit="return HS_SINGLE_WS.submitReview(event)" class="hs-surface-sub" style="padding:16px;margin-bottom:18px;">
                        <div style="display:flex;gap:12px;align-items:center;flex-wrap:wrap;margin-bottom:10px;">
                            <label for="hs-rev-rating" style="font-size:13px;font-weight:700;color:var(--hs-text-main);">Your Rating:</label>
                            <select id="hs-rev-rating" style="background:var(--hs-card-bg);color:var(--hs-platform-community);border:1px solid var(--hs-border-line);border-radius:8px;padding:7px 12px;font-weight:700;">
                                <option value="5">5 / 5 - Excellent</option>
                                <option value="4">4 / 5 - Very Good</option>
                                <option value="3">3 / 5 - Good</option>
                                <option value="2">2 / 5 - Fair</option>
                                <option value="1">1 / 5 - Needs Work</option>
                            </select>
                        </div>
                        <textarea id="hs-rev-text" rows="3" placeholder="How helpful and accurate was this tool in your workflow?" style="width:100%;box-sizing:border-box;background:var(--hs-card-bg);border:1px solid var(--hs-border-line);border-radius:10px;padding:12px;color:var(--hs-text-main);font-size:13px;margin-bottom:10px;outline:none;"></textarea>
                        <button type="submit" class="hs-btn-pillar hs-btn-pillar--tools">Submit Review (+15 XP)</button>
                    </form>
                <?php else : ?>
                    <p style="font-size:13px;color:var(--hs-text-muted);margin-bottom:14px;"><a href="<?php echo esc_url( $login_url ); ?>" style="color:var(--hs-platform-tools);font-weight:700;">Sign in</a> to rate this tool and submit a review.</p>
                <?php endif; ?>

                <div id="hs-tool-reviews-list" style="display:flex;flex-direction:column;gap:10px;">
                    <?php foreach ( $rev_summary['reviews'] as $rev ) : ?>
                        <div class="hs-surface-sub">
                            <div style="display:flex;justify-content:space-between;font-size:12px;margin-bottom:4px;">
                                <strong style="color:var(--hs-text-main);"><?php echo esc_html( (string) ( $rev['author_name'] ?? 'Member' ) ); ?></strong>
                                <span style="color:var(--hs-platform-community);"><?php echo str_repeat( '★', (int) ( $rev['rating'] ?? 5 ) ); ?></span>
                            </div>
                            <p style="margin:0;color:var(--hs-text-muted);font-size:13px;line-height:1.5;"><?php echo esc_html( (string) ( $rev['review'] ?? '' ) ); ?></p>
                        </div>
                    <?php endforeach; ?>
                </div>
            </section>

            <!-- Related Verified Tools -->
            <section>
                <?php
                if ( function_exists( 'hs_render_section_header' ) ) {
                    hs_render_section_header( 'Related Verified Tools in ' . $tool_cat, '', $tool_cat_url, 'Browse All ' . $tool_cat . ' →', 'tools' );
                }
                ?>
                <div class="hs-ds-grid--tools">
                    <?php
                    $rel_count = 0;
                    foreach ( $verified_tools as $rt ) :
                        $rt_id     = (string) ( $rt['id'] ?? '' );
                        $rt_pillar = (string) ( $rt['pillar'] ?? VerifiedToolsCatalog::resolve_pillar_slug( $rt_id ) );
                        if ( $rt_id !== $tool_id && $rt_pillar === $tool_pillar && $rel_count < 4 ) :
                            $rel_count++;
                            $rt_url = home_url( '/tools/' . rawurlencode( $rt_id ) . '/' );
                            ?>
                            <a href="<?php echo esc_url( $rt_url ); ?>" class="hs-card hs-card--compact" data-pillar="tools" style="text-decoration:none;">
                                <div class="hs-card__body">
                                    <span class="hs-card__badge" style="color:var(--hs-platform-tools);background:var(--hs-platform-tools-soft);"><?php echo esc_html( (string) ( $rt['category'] ?? $tool_cat ) ); ?></span>
                                    <h3 class="hs-card__title" style="margin-top:6px;"><?php echo esc_html( (string) ( $rt['name'] ?? '' ) ); ?></h3>
                                    <p class="hs-card__excerpt"><?php echo esc_html( (string) ( $rt['short_desc'] ?? '' ) ); ?></p>
                                </div>
                                <span style="color:var(--hs-platform-tools);font-weight:700;font-size:12.5px;">Open Workspace &rarr;</span>
                            </a>
                        <?php endif;
                    endforeach;
                    ?>
                </div>
            </section>
        </div>
    </div>

</article>

<!-- Report Issue Modal -->
<div id="hs-report-tool-modal" style="display:none;position:fixed;inset:0;z-index:9999;background:rgba(8,13,23,0.75);align-items:center;justify-content:center;padding:16px;">
    <div class="hs-surface-card" style="border-color:rgba(244,63,94,0.45);max-width:480px;width:100%;padding:24px;">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:14px;">
            <h3 style="margin:0;color:var(--hs-text-main);font-size:1.15rem;">Report Tool Issue</h3>
            <button type="button" onclick="HS_SINGLE_WS.closeReportModal()" style="background:transparent;border:none;color:var(--hs-text-muted);font-size:18px;cursor:pointer;">✕</button>
        </div>
        <form onsubmit="return HS_SINGLE_WS.submitReport(event)" style="display:flex;flex-direction:column;gap:12px;">
            <select id="hs-rep-reason" style="padding:10px;background:var(--hs-bg-elevated);border:1px solid var(--hs-border-line);color:var(--hs-text-main);border-radius:8px;">
                <option value="Incorrect Output / Bug">Incorrect Output / Bug</option>
                <option value="Broken Link / UI Issue">Broken Link / UI Issue</option>
                <option value="Outdated Specification">Outdated Specification</option>
                <option value="Security Concern">Security / Safety Concern</option>
            </select>
            <textarea id="hs-rep-details" rows="3" required placeholder="Describe the issue briefly..." style="padding:10px;background:var(--hs-bg-elevated);border:1px solid var(--hs-border-line);color:var(--hs-text-main);border-radius:8px;"></textarea>
            <button type="submit" style="min-height:42px;background:#f43f5e;color:#fff;font-weight:800;border:none;border-radius:8px;cursor:pointer;">Send Report</button>
        </form>
    </div>
</div>

<script src="<?php echo esc_url( HS_THEME_URI . '/assets/js/hs-verified-tools-runtime.js?ver=' . HS_THEME_VERSION ); ?>" defer></script>
<script>
window.HS_SINGLE_WS = (function() {
    'use strict';

    const cfg = {
        id: <?php echo wp_json_encode( $tool_id ); ?>,
        name: <?php echo wp_json_encode( $tool_name ); ?>,
        cat: <?php echo wp_json_encode( $tool_cat ); ?>,
        url: <?php echo wp_json_encode( $canonical_url ); ?>,
        postId: <?php echo (int) $post_id; ?>,
        sample: <?php echo wp_json_encode( $sample_val ); ?>,
        isTxtMaker: <?php echo $is_txt_maker ? 'true' : 'false'; ?>,
        isLoggedIn: <?php echo $is_logged_in ? 'true' : 'false'; ?>,
        loginUrl: <?php echo wp_json_encode( $login_url ); ?>,
        restBase: <?php echo wp_json_encode( $rest_base ); ?>,
        nonce: <?php echo wp_json_encode( $rest_nonce ); ?>
    };

    function toast(msg, isErr) {
        let el = document.getElementById('hs-global-toast');
        if (!el) {
            el = document.createElement('div');
            el.id = 'hs-global-toast';
            el.style.cssText = 'position:fixed;bottom:80px;right:20px;z-index:10000;padding:12px 18px;border-radius:10px;font-size:13px;font-weight:700;box-shadow:0 10px 30px rgba(0,0,0,0.45);';
            document.body.appendChild(el);
        }
        el.style.background = isErr ? '#991b1b' : '#0f766e';
        el.style.border = isErr ? '1px solid #f43f5e' : '1px solid #20DCC5';
        el.style.color = '#ffffff';
        el.textContent = msg;
        el.style.display = 'block';
        clearTimeout(toast._t);
        toast._t = setTimeout(() => { el.style.display = 'none'; }, 3500);
    }

    function escapeHtml(s) {
        return String(s || '').replace(/[&<>"']/g, ch => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[ch]));
    }

    function recordRecentTool() {
        try {
            const key = 'hs_recent_tools';
            const existing = JSON.parse(localStorage.getItem(key) || '[]');
            const list = Array.isArray(existing) ? existing.filter(x => x && x.id !== cfg.id) : [];
            list.unshift({ id: cfg.id, name: cfg.name, cat: cfg.cat, url: cfg.url });
            localStorage.setItem(key, JSON.stringify(list.slice(0, 6)));
        } catch (e) {}
    }

    function updateMetrics() {
        const inputEl = document.getElementById('hs-single-input');
        const metricsEl = document.getElementById('hs-live-metrics');
        if (!inputEl || !metricsEl) return;
        const val = inputEl.value || '';
        const chars = val.length;
        const words = val.trim() ? val.trim().split(/\s+/).length : 0;
        const lines = val ? val.split(/\r\n|\r|\n/).length : 0;
        if (cfg.isTxtMaker) {
            const bytes = new Blob([val]).size;
            metricsEl.textContent = `${chars} chars · ${words} words · ${lines} lines · ${bytes} UTF-8 bytes`;
            try {
                localStorage.setItem('hs_txt_maker_draft', val);
                const fnEl = document.getElementById('hs-txt-filename');
                if (fnEl) localStorage.setItem('hs_txt_maker_filename', fnEl.value);
            } catch (e) {}
        } else {
            metricsEl.textContent = `${chars} chars · ${lines} lines`;
        }
    }

    document.addEventListener('DOMContentLoaded', function() {
        recordRecentTool();
        const inputEl = document.getElementById('hs-single-input');
        const fnEl    = document.getElementById('hs-txt-filename');
        if (cfg.isTxtMaker && inputEl) {
            try {
                const savedText = localStorage.getItem('hs_txt_maker_draft');
                const savedName = localStorage.getItem('hs_txt_maker_filename');
                if (savedText !== null && !inputEl.value) inputEl.value = savedText;
                if (fnEl && savedName) fnEl.value = savedName;
            } catch (e) {}
        }
        if (inputEl) {
            inputEl.addEventListener('input', updateMetrics);
        }
        if (fnEl) {
            fnEl.addEventListener('input', updateMetrics);
        }
        updateMetrics();
    });

    return {
        loadSample: function() {
            const inputEl = document.getElementById('hs-single-input');
            if (inputEl) {
                inputEl.value = cfg.sample;
                updateMetrics();
            }
        },
        clearAll: function() {
            const inputEl = document.getElementById('hs-single-input');
            const outEl   = document.getElementById('hs-single-output');
            if (inputEl) inputEl.value = '';
            if (outEl) outEl.value = '';
            if (cfg.isTxtMaker) {
                try { localStorage.removeItem('hs_txt_maker_draft'); } catch (e) {}
            }
            updateMetrics();
        },
        copyInputText: function() {
            const inputEl = document.getElementById('hs-single-input');
            if (!inputEl || !inputEl.value) return;
            navigator.clipboard.writeText(inputEl.value).then(() => toast('Copied text to clipboard.'));
        },
        downloadTxtDirect: function() {
            const inputEl = document.getElementById('hs-single-input');
            const fnEl    = document.getElementById('hs-txt-filename');
            const status  = document.getElementById('hs-single-status');
            const content = inputEl ? inputEl.value : '';
            if (!content.trim()) {
                toast('Write or paste some text first before downloading.', true);
                return;
            }
            let rawName = (fnEl ? fnEl.value.trim() : 'note') || 'note';
            rawName = rawName.replace(/[<>:"/\\|?*\x00-\x1F]/g, '_');
            const fileName = /\.txt$/i.test(rawName) ? rawName : rawName + '.txt';
            const blob = new Blob([content], { type: 'text/plain;charset=utf-8' });
            const url  = URL.createObjectURL(blob);
            const a    = document.createElement('a');
            a.href = url;
            a.download = fileName;
            document.body.appendChild(a);
            a.click();
            document.body.removeChild(a);
            URL.revokeObjectURL(url);
            recordRecentTool();
            if (status) status.textContent = `Downloaded ${fileName} (${blob.size} bytes) locally`;
            toast(`Downloaded ${fileName}`);
        },
        syncPasswordLen: function(v) {
            const valEl = document.getElementById('hs-pw-len-val');
            const inputEl = document.getElementById('hs-single-input');
            if (valEl) valEl.textContent = v;
            if (inputEl) { inputEl.value = String(v); updateMetrics(); }
        },
        applyQuickCase: function(mode) {
            const inputEl = document.getElementById('hs-single-input');
            const outEl   = document.getElementById('hs-single-output');
            const status  = document.getElementById('hs-single-status');
            if (!inputEl || !outEl) return;
            const raw = inputEl.value || cfg.sample;
            if (!inputEl.value) { inputEl.value = raw; updateMetrics(); }
            const words = raw.trim().split(/[\s_-]+/).filter(Boolean);
            let res = raw;
            if (mode === 'upper') res = raw.toUpperCase();
            else if (mode === 'lower') res = raw.toLowerCase();
            else if (mode === 'title') res = raw.replace(/\w\S*/g, w => w.charAt(0).toUpperCase() + w.slice(1).toLowerCase());
            else if (mode === 'camel') res = words.map((w, i) => i === 0 ? w.toLowerCase() : w.charAt(0).toUpperCase() + w.slice(1).toLowerCase()).join('');
            else if (mode === 'snake') res = words.map(w => w.toLowerCase()).join('_');
            else if (mode === 'kebab') res = words.map(w => w.toLowerCase()).join('-');
            outEl.value = res;
            if (status) status.textContent = 'Converted to ' + mode + ' locally';
        },
        execute: async function() {
            const inputEl = document.getElementById('hs-single-input');
            const outEl   = document.getElementById('hs-single-output');
            const status  = document.getElementById('hs-single-status');
            if (status) status.textContent = 'Processing...';
            if (!window.HS_VERIFIED_TOOLS_RUNTIME) {
                toast('Runtime engine loading, please try again.', true);
                return;
            }
            const res = await window.HS_VERIFIED_TOOLS_RUNTIME.execute(cfg.id, inputEl ? inputEl.value : '', cfg.restBase, cfg.nonce);
            if (outEl) outEl.value = res.output;
            if (status) status.textContent = (res.success ? 'Completed · ' : 'Notice · ') + res.mode;
            recordRecentTool();
        },
        copyOutput: function() {
            const outEl = document.getElementById('hs-single-output');
            if (!outEl || !outEl.value) return;
            navigator.clipboard.writeText(outEl.value).then(() => toast('Copied output to clipboard.'));
        },
        downloadOutput: function() {
            const outEl = document.getElementById('hs-single-output');
            if (!outEl || !outEl.value) return;
            const blob = new Blob([outEl.value], { type: 'text/plain;charset=utf-8' });
            const url  = URL.createObjectURL(blob);
            const a    = document.createElement('a');
            a.href = url;
            a.download = cfg.id + '-output.txt';
            document.body.appendChild(a);
            a.click();
            document.body.removeChild(a);
            URL.revokeObjectURL(url);
        },
        toggleBookmark: function() {
            if (!cfg.isLoggedIn) { window.location.href = cfg.loginUrl; return; }
            const btn = document.getElementById('hs-single-bookmark-btn');
            fetch(cfg.restBase + '/library/bookmarks/toggle', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': cfg.nonce },
                body: JSON.stringify({ item_id: 'tool_' + cfg.id, item_type: 'tool', title: cfg.name, url: cfg.url })
            })
            .then(r => r.json())
            .then(d => {
                if (d.success && btn) {
                    const saved = !!d.is_bookmarked;
                    btn.textContent = saved ? '★ Bookmarked' : 'Bookmark';
                    btn.style.color = saved ? 'var(--hs-platform-community)' : 'var(--hs-text-main)';
                    toast(saved ? 'Saved to Dashboard bookmarks.' : 'Removed from bookmarks.');
                }
            })
            .catch(() => toast('Network error updating bookmark.', true));
        },
        claimDailyReward: function(btn) {
            if (!cfg.isLoggedIn) { window.location.href = cfg.loginUrl; return; }
            btn.disabled = true;
            btn.textContent = 'Crediting...';
            fetch(cfg.restBase + '/tools/usage-reward', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': cfg.nonce },
                body: JSON.stringify({ tool_slug: cfg.id })
            })
            .then(r => r.json())
            .then(d => {
                toast(d.message || 'Done.', !d.success);
                btn.textContent = d.awarded ? 'Claimed +10 Scholar XP' : 'Claimed Today';
                btn.style.background = '#10b981';
            })
            .catch(() => {
                btn.disabled = false;
                btn.textContent = 'Claim +10 Scholar XP';
                toast('Failed to claim reward.', true);
            });
        },
        submitReview: function(e) {
            e.preventDefault();
            const rating = parseInt(document.getElementById('hs-rev-rating').value, 10) || 5;
            const review = document.getElementById('hs-rev-text').value.trim();
            if (!review) return false;
            fetch(cfg.restBase + '/tools/review', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': cfg.nonce },
                body: JSON.stringify({ tool_slug: cfg.id, rating, review })
            })
            .then(r => r.json())
            .then(d => {
                if (!d.success) { toast(d.message || 'Could not save review.', true); return; }
                toast(d.message);
                const sumEl = document.getElementById('hs-review-summary-line');
                if (sumEl) sumEl.textContent = `${d.avg_rating} / 5.0 average from ${d.review_count} verified user(s)`;
                const listEl = document.getElementById('hs-tool-reviews-list');
                if (listEl && Array.isArray(d.reviews)) {
                    listEl.innerHTML = d.reviews.map(r => `<div class="hs-surface-sub"><div style="display:flex;justify-content:space-between;font-size:12px;margin-bottom:4px;"><strong style="color:var(--hs-text-main);">${escapeHtml(r.author_name)}</strong><span style="color:var(--hs-platform-community);">${'★'.repeat(r.rating || 5)}</span></div><p style="margin:0;color:var(--hs-text-muted);font-size:13px;line-height:1.5;">${escapeHtml(r.review)}</p></div>`).join('');
                }
                document.getElementById('hs-rev-text').value = '';
            })
            .catch(() => toast('Network error submitting review.', true));
            return false;
        },
        openReportModal: function() {
            if (!cfg.isLoggedIn) { toast('Please sign in to report a tool issue.', true); return; }
            const m = document.getElementById('hs-report-tool-modal');
            if (m) m.style.display = 'flex';
        },
        closeReportModal: function() {
            const m = document.getElementById('hs-report-tool-modal');
            if (m) m.style.display = 'none';
        },
        submitReport: function(e) {
            e.preventDefault();
            fetch(cfg.restBase + '/tools/report', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': cfg.nonce },
                body: JSON.stringify({
                    tool_slug: cfg.id,
                    tool_name: cfg.name,
                    post_id: cfg.postId,
                    reason: document.getElementById('hs-rep-reason').value,
                    details: document.getElementById('hs-rep-details').value.trim()
                })
            })
            .then(r => r.json())
            .then(d => {
                toast(d.message || 'Reported.', !d.success);
                if (d.success) HS_SINGLE_WS.closeReportModal();
            })
            .catch(() => toast('Failed to send report.', true));
            return false;
        }
    };
})();
</script>
