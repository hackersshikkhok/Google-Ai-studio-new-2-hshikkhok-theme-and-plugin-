<?php
/**
 * Dedicated Verified Tool Workspace & Long-Form Technical SEO Guide Template Part
 * Mobile-First Runner Stage above the fold + 2,200+ word unique per-tool technical guide,
 * custom vector icon, interactive pipeline diagram, Google Image Search thumbnail figure,
 * Likes + Reviews + Comments + Issue Reports, and 5-Axis Cross-Ecosystem Internal Linking.
 *
 * @package HackersShikkhok
 */
declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

use HackersShikkhok\Theme\Modules\LMS\VerifiedCoursesSeed;
use HackersShikkhok\Theme\Modules\Monetization\AdSenseAutomationEngine;
use HackersShikkhok\Theme\Modules\Platform\CategoryArchitecture;
use HackersShikkhok\Theme\Modules\Tools\ToolFactory;
use HackersShikkhok\Theme\Modules\Tools\ToolSeoContentEngine;
use HackersShikkhok\Theme\Modules\Tools\VerifiedToolsCatalog;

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
$banner_url    = class_exists( '\\HackersShikkhok\\Theme\\Modules\\SEO\\SocialShareImageEngine' )
    ? \HackersShikkhok\Theme\Modules\SEO\SocialShareImageEngine::get_tool_banner_url( $tool_id )
    : home_url( '/wp-json/hackersshikkhok/v1/tools/banner/' . rawurlencode( $tool_id ) );

$sample_val     = VerifiedToolsCatalog::get_sample_payload( $tool_id );
$sample_presets = VerifiedToolsCatalog::get_sample_presets( $tool_id );
$docs           = VerifiedToolsCatalog::get_tool_documentation( $tool );
$deep_guide     = isset( $docs['deep_guide'] ) && is_array( $docs['deep_guide'] ) ? $docs['deep_guide'] : array();
$companions     = isset( $docs['companions'] ) && is_array( $docs['companions'] ) ? $docs['companions'] : array();
$quick_answer   = (string) ( $docs['quick_answer'] ?? ( $deep_guide['quick_answer'] ?? '' ) );

$rev_summary = class_exists( ToolFactory::class )
    ? ToolFactory::get_tool_reviews( $tool_id )
    : array( 'avg_rating' => 0.0, 'review_count' => 0, 'reviews' => array() );
$like_count  = class_exists( ToolFactory::class ) ? ToolFactory::get_tool_likes( $tool_id ) : 0;
$is_liked    = class_exists( ToolFactory::class ) ? ToolFactory::is_tool_liked_by_visitor( $tool_id ) : false;
$comments    = class_exists( ToolFactory::class ) ? ToolFactory::get_tool_comments( $tool_id ) : array();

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

$is_txt_maker   = ( 'text-to-file' === $tool_id );
$is_pass_gen    = ( 'password-generator' === $tool_id );
$is_case_conv   = ( 'case-converter' === $tool_id );
$is_visual_tool = in_array( $tool_id, array(
    'color-contrast-checker',
    'css-gradient-generator',
    'css-box-shadow-generator',
    'css-glassmorphism-generator',
    'css-border-radius-generator',
    'css-button-generator',
    'css-text-shadow-generator',
), true );
$is_swap_tool   = ( 'encoding-data' === $tool_pillar ) || in_array( $tool_id, array(
    'csv-json-converter',
    'html-entity-encoder',
    'html-entity-decoder',
    'case-converter',
    'markdown-to-html',
), true );
$specs        = isset( $docs['specs'] ) && is_array( $docs['specs'] ) ? $docs['specs'] : array( '100% Free Utility', 'Zero Server Uploads', 'UTF-8 Ready' );
$faqs         = isset( $docs['faqs'] ) && is_array( $docs['faqs'] ) ? $docs['faqs'] : array();
$icon_svg     = ! empty( $deep_guide['icon_svg'] )
    ? (string) $deep_guide['icon_svg']
    : ( class_exists( ToolSeoContentEngine::class ) ? ToolSeoContentEngine::get_tool_icon_svg( $tool, 28 ) : '' );
$diagram_svg  = (string) ( $deep_guide['diagram_svg'] ?? '' );

// Keyword extract for 5-axis ecosystem matching
$kw_list = array_filter( array_map( 'trim', explode( ' ', preg_replace( '/[^a-zA-Z0-9\s]/', ' ', strtolower( $tool_name . ' ' . $tool_id ) ) ) ), static fn( string $w ): bool => strlen( $w ) >= 3 && ! in_array( $w, array( 'tool', 'pro', 'free', 'and', 'for', 'the', 'online', 'generator', 'converter' ), true ) );
$search_seed_kw = implode( ' ', array_slice( array_values( $kw_list ), 0, 3 ) );

// Related Articles & Tutorials (Query matched + recent fallback)
$rel_articles = get_posts( array(
    'post_type'      => array( 'post', 'tutorials', 'cyber', 'troubleshooting' ),
    'post_status'    => 'publish',
    'posts_per_page' => 4,
    's'              => $search_seed_kw,
    'no_found_rows'  => true,
) );
if ( empty( $rel_articles ) ) {
    $rel_articles = get_posts( array(
        'post_type'      => array( 'post', 'tutorials', 'cyber' ),
        'post_status'    => 'publish',
        'posts_per_page' => 4,
        'orderby'        => 'date',
        'order'          => 'DESC',
        'no_found_rows'  => true,
    ) );
}

// Related Forum Q&A
$rel_questions = get_posts( array(
    'post_type'      => 'hs_question',
    'post_status'    => 'publish',
    'posts_per_page' => 4,
    's'              => $search_seed_kw,
    'no_found_rows'  => true,
) );
if ( empty( $rel_questions ) ) {
    $rel_questions = get_posts( array(
        'post_type'      => 'hs_question',
        'post_status'    => 'publish',
        'posts_per_page' => 4,
        'orderby'        => 'date',
        'order'          => 'DESC',
        'no_found_rows'  => true,
    ) );
}

// Related Academy Courses
$rel_courses = get_posts( array(
    'post_type'      => 'hs_course',
    'post_status'    => 'publish',
    'posts_per_page' => 4,
    'no_found_rows'  => true,
) );
$cat_suites  = class_exists( CategoryArchitecture::class ) ? CategoryArchitecture::get_tool_category_definitions() : array();
$cat_counts  = VerifiedToolsCatalog::get_category_counts( $verified_tools );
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
                        <button type="button" id="hs-single-like-btn"
                                class="hs-btn-ghost"
                                aria-pressed="<?php echo $is_liked ? 'true' : 'false'; ?>"
                                style="min-height:36px;padding:6px 12px;font-size:12px;color:<?php echo $is_liked ? '#f43f5e' : 'var(--hs-text-main)'; ?>;border-color:<?php echo $is_liked ? 'rgba(244,63,94,0.45)' : 'var(--hs-border-line)'; ?>;"
                                onclick="HS_SINGLE_WS.toggleLike(this)">
                            <?php echo $is_liked ? '♥ Liked' : '♡ Like'; ?> (<span id="hs-single-like-count" class="hs-tabular"><?php echo (int) $like_count; ?></span>)
                        </button>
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

                <h1 class="hs-portal-title" style="margin:4px 0 8px;display:flex;align-items:center;gap:12px;flex-wrap:wrap;">
                    <span style="display:inline-flex;align-items:center;justify-content:center;width:44px;height:44px;border-radius:12px;background:var(--hs-bg-elevated);border:1px solid var(--hs-border-line);flex-shrink:0;">
                        <?php echo $icon_svg; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                    </span>
                    <span><?php echo esc_html( (string) ( $docs['hero_title'] ?? $tool_name ) ); ?></span>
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
                    <?php if ( ! empty( $sample_presets ) ) : ?>
                        <div class="hs-tool-presets-bar">
                            <span class="hs-tool-presets-label">Presets:</span>
                            <?php foreach ( $sample_presets as $p_idx => $preset ) : ?>
                                <button type="button" onclick="HS_SINGLE_WS.applyPreset(<?php echo (int) $p_idx; ?>)" class="hs-btn-ghost hs-tool-preset-btn">
                                    <?php echo esc_html( (string) ( $preset['label'] ?? ( 'Preset ' . ( $p_idx + 1 ) ) ) ); ?>
                                </button>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>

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

                    <?php if ( ! empty( $sample_presets ) ) : ?>
                        <div class="hs-tool-presets-bar">
                            <span class="hs-tool-presets-label">Sample Presets:</span>
                            <?php foreach ( $sample_presets as $p_idx => $preset ) : ?>
                                <button type="button" onclick="HS_SINGLE_WS.applyPreset(<?php echo (int) $p_idx; ?>)" class="hs-btn-ghost hs-tool-preset-btn">
                                    <?php echo esc_html( (string) ( $preset['label'] ?? ( 'Preset ' . ( $p_idx + 1 ) ) ) ); ?>
                                </button>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>

                    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px;flex-wrap:wrap;gap:10px;">
                        <label for="hs-single-input" style="color:var(--hs-platform-tools);font-weight:800;font-size:13px;">
                            <?php echo $is_pass_gen ? 'Password Length / Entropy Seed' : 'Source Input'; ?>
                        </label>
                        <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
                            <span id="hs-live-metrics" class="hs-tabular" style="font-size:12px;color:var(--hs-text-muted);font-family:var(--font-mono);">0 chars · 0 lines</span>
                            <button type="button" onclick="HS_SINGLE_WS.loadSample()" class="hs-btn-ghost" style="min-height:36px;padding:5px 10px;font-size:12px;">Load Sample</button>
                            <button type="button" onclick="HS_SINGLE_WS.clearAll()" class="hs-btn-ghost" style="min-height:36px;padding:5px 10px;font-size:12px;color:#f43f5e;border-color:rgba(244,63,94,0.35);">Clear</button>
                        </div>
                    </div>

                    <textarea id="hs-single-input" rows="<?php echo $is_pass_gen ? '2' : '6'; ?>"
                              placeholder="<?php echo $is_pass_gen ? '18' : 'Paste or type your input here, or click a preset above...'; ?>"
                              class="hs-code-surface"
                              style="width:100%;box-sizing:border-box;padding:14px;font-family:var(--font-mono);font-size:13px;line-height:1.6;resize:vertical;outline:none;margin-bottom:14px;"><?php echo $is_pass_gen ? '18' : ''; ?></textarea>

                    <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;margin-bottom:16px;">
                        <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                            <button type="button" onclick="HS_SINGLE_WS.execute()" class="hs-btn-pillar hs-btn-pillar--tools">
                                Process Result
                            </button>
                            <?php if ( $is_swap_tool ) : ?>
                                <button type="button" onclick="HS_SINGLE_WS.swapIO()" class="hs-btn-ghost" style="min-height:40px;padding:8px 12px;font-size:12px;" title="Copy output back into input">
                                    &#8645; Swap I/O
                                </button>
                            <?php endif; ?>
                        </div>
                        <span id="hs-single-status" style="font-size:12px;font-weight:700;color:var(--hs-platform-tools);font-family:var(--font-mono);">
                            Ready · Client-Side Processing
                        </span>
                    </div>

                    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px;flex-wrap:wrap;gap:10px;">
                        <label for="hs-single-output" style="color:var(--hs-platform-academy);font-weight:800;font-size:13px;">
                            Output Result
                        </label>
                        <div style="display:flex;gap:8px;">
                            <button type="button" onclick="HS_SINGLE_WS.copyOutput()" class="hs-btn-ghost" style="min-height:36px;padding:5px 10px;font-size:12px;">Copy Output</button>
                            <button type="button" onclick="HS_SINGLE_WS.downloadOutput()" class="hs-btn-ghost" style="min-height:36px;padding:5px 10px;font-size:12px;color:var(--hs-platform-tools);">Download .txt</button>
                        </div>
                    </div>

                    <textarea id="hs-single-output" rows="6" readonly
                              placeholder="Processed result will appear here..."
                              class="hs-code-surface"
                              style="width:100%;box-sizing:border-box;padding:14px;color:#20DCC5;font-family:var(--font-mono);font-size:13px;line-height:1.6;resize:vertical;outline:none;margin-bottom:14px;"></textarea>

                    <?php if ( $is_visual_tool ) : ?>
                        <div id="hs-tool-live-preview" class="hs-tool-live-preview" aria-live="polite" style="display:none;margin-bottom:16px;">
                            <div class="hs-tool-preview-head">Live Visual Render</div>
                            <div id="hs-tool-preview-stage" class="hs-tool-preview-stage"></div>
                        </div>
                    <?php endif; ?>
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

        <!-- Secondary Docs, Google Image Search Showcase, Architecture Diagram, Deep SEO Manual, AdSense (Guarded), Comments/Reviews, 5-Axis Links -->
        <div class="hs-tool-docs-secondary">
            <?php
            if ( class_exists( AdSenseAutomationEngine::class ) ) {
                AdSenseAutomationEngine::render_ad_slot_guarded( 'tool_after_runner' );
            }
            ?>

            <!-- Google Image Search SEO Thumbnail Figure & Quick Technical Summary -->
            <section class="hs-surface-card" style="padding:22px;margin-bottom:20px;">
                <div style="display:grid;grid-template-columns:repeat(auto-fit, minmax(min(100%, 300px), 1fr));gap:20px;align-items:center;">
                    <figure style="margin:0;">
                        <img src="<?php echo esc_url( $banner_url ); ?>"
                             alt="<?php echo esc_attr( $tool_name . ' — Free Online ' . $tool_cat . ' Browser Utility Preview & Architecture Card on HackersShikkhok' ); ?>"
                             width="1200"
                             height="630"
                             loading="lazy"
                             decoding="async"
                             style="width:100%;height:auto;border-radius:12px;border:1px solid var(--hs-border-line);display:block;" />
                        <figcaption style="font-size:11.5px;color:var(--hs-text-muted);margin-top:8px;text-align:center;">
                            Visual overview of <?php echo esc_html( $tool_name ); ?> (<?php echo esc_html( $tool_cat ); ?>) — deterministic browser execution with zero server storage.
                        </figcaption>
                    </figure>

                    <?php if ( ! empty( $deep_guide['quick_facts'] ) && is_array( $deep_guide['quick_facts'] ) ) : ?>
                        <div class="hs-tool-quick-facts">
                            <h2 style="font-size:1.1rem;font-weight:800;color:var(--hs-text-main);margin:0 0 10px;">
                                Tool Specifications &amp; Technical Profile
                            </h2>
                            <table class="hs-specs-table" style="width:100%;">
                                <tbody>
                                    <?php foreach ( $deep_guide['quick_facts'] as $fact_k => $fact_v ) : ?>
                                        <tr>
                                            <th style="text-align:left;color:var(--hs-text-muted);font-weight:700;font-size:12px;padding:7px 8px;"><?php echo esc_html( (string) $fact_k ); ?></th>
                                            <td style="color:var(--hs-text-main);font-size:12.5px;padding:7px 8px;font-family:var(--font-mono);"><?php echo esc_html( (string) $fact_v ); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </section>

            <!-- Comprehensive 2,200+ Word Bespoke Engineering Guide -->
            <section class="hs-surface-card" style="padding:24px;line-height:1.75;">
                <!-- Quick Navigation ToC -->
                <nav aria-label="Guide Sections" class="hs-surface-sub" style="margin-bottom:22px;padding:12px 16px;">
                    <div style="font-size:11.5px;font-weight:800;color:var(--hs-platform-tools);text-transform:uppercase;letter-spacing:0.05em;margin-bottom:8px;">
                        In This Technical Guide
                    </div>
                    <div style="display:flex;flex-wrap:wrap;gap:10px 16px;font-size:12.5px;">
                        <a href="#hs-what-is" style="color:var(--hs-text-main);text-decoration:none;">1. What It Is</a>
                        <a href="#hs-why-used" style="color:var(--hs-text-main);text-decoration:none;">2. Why It Matters</a>
                        <a href="#hs-diagram" style="color:var(--hs-text-main);text-decoration:none;">3. Visual Pipeline</a>
                        <a href="#hs-who-uses" style="color:var(--hs-text-main);text-decoration:none;">4. Who Uses It</a>
                        <a href="#hs-why-hs" style="color:var(--hs-text-main);text-decoration:none;">5. Why HackersShikkhok</a>
                        <a href="#hs-how-to" style="color:var(--hs-text-main);text-decoration:none;">6. Step-by-Step Usage</a>
                        <a href="#hs-internals" style="color:var(--hs-text-main);text-decoration:none;">7. Engineering Internals</a>
                        <a href="#hs-automation" style="color:var(--hs-text-main);text-decoration:none;">8. CLI &amp; Code Examples</a>
                        <a href="#hs-troubleshooting" style="color:var(--hs-text-main);text-decoration:none;">9. Troubleshooting</a>
                        <a href="#hs-faqs" style="color:var(--hs-text-main);text-decoration:none;">10. FAQs</a>
                    </div>
                </nav>

                <?php if ( '' !== $quick_answer ) : ?>
                    <div class="hs-tool-answer-box hs-tool-what-is" style="margin-bottom:22px;">
                        <div class="hs-tool-answer-label">Quick Technical Summary</div>
                        <p style="margin:0;color:var(--hs-text-main);font-size:14.5px;line-height:1.65;max-width:78ch;">
                            <?php echo esc_html( $quick_answer ); ?>
                        </p>
                    </div>
                <?php endif; ?>

                <!-- 1. What Is This Tool? -->
                <div id="hs-what-is" style="margin-bottom:24px;">
                    <h2 style="font-size:1.35rem;font-weight:800;color:var(--hs-text-main);margin:0 0 10px;">
                        What Is <?php echo esc_html( $tool_name ); ?>?
                    </h2>
                    <p style="color:var(--hs-text-muted);font-size:14.5px;margin:0;max-width:78ch;">
                        <?php echo esc_html( (string) ( $deep_guide['what_is'] ?? ( $docs['overview'] ?? '' ) ) ); ?>
                    </p>
                </div>

                <!-- 2. Why Is This Tool Used? -->
                <?php if ( ! empty( $deep_guide['why_used'] ) && is_array( $deep_guide['why_used'] ) ) : ?>
                    <div id="hs-why-used" style="margin-bottom:24px;">
                        <h2 style="font-size:1.25rem;font-weight:800;color:var(--hs-text-main);margin:0 0 10px;">
                            Why <?php echo esc_html( $tool_name ); ?> Is Used in Modern Engineering
                        </h2>
                        <?php foreach ( $deep_guide['why_used'] as $wy_p ) : ?>
                            <p style="color:var(--hs-text-muted);font-size:14px;margin:0 0 12px;max-width:78ch;">
                                <?php echo esc_html( (string) $wy_p ); ?>
                            </p>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <!-- 3. Interactive Visual Pipeline Architecture Diagram + Worked Sample IO -->
                <?php if ( '' !== $diagram_svg ) : ?>
                    <div id="hs-diagram" style="margin-bottom:26px;">
                        <h2 style="font-size:1.25rem;font-weight:800;color:var(--hs-text-main);margin:0 0 10px;">
                            Interactive System Architecture &amp; Data Flow Diagram
                        </h2>
                        <div style="margin-bottom:14px;">
                            <?php echo $diagram_svg; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                        </div>
                        <div style="display:grid;grid-template-columns:repeat(auto-fit, minmax(min(100%, 280px), 1fr));gap:12px;">
                            <div class="hs-code-surface" style="padding:14px;border-radius:10px;">
                                <div style="font-size:11px;font-weight:800;color:var(--hs-platform-tools);font-family:var(--font-mono);margin-bottom:6px;">WORKED SAMPLE INPUT</div>
                                <pre style="margin:0;white-space:pre-wrap;word-break:break-word;font-size:12px;line-height:1.5;color:#cbd5e1;font-family:var(--font-mono);"><?php echo esc_html( (string) ( $deep_guide['worked_input'] ?? $sample_val ) ); ?></pre>
                            </div>
                            <div class="hs-code-surface" style="padding:14px;border-radius:10px;">
                                <div style="font-size:11px;font-weight:800;color:#34d399;font-family:var(--font-mono);margin-bottom:6px;">EXPECTED DETERMINISTIC OUTPUT</div>
                                <pre style="margin:0;white-space:pre-wrap;word-break:break-word;font-size:12px;line-height:1.5;color:#34d399;font-family:var(--font-mono);"><?php echo esc_html( (string) ( $deep_guide['worked_output'] ?? '' ) ); ?></pre>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- 4. Who Should Use This Tool? -->
                <?php if ( ! empty( $deep_guide['who_uses'] ) && is_array( $deep_guide['who_uses'] ) ) : ?>
                    <div id="hs-who-uses" style="margin-bottom:26px;">
                        <h2 style="font-size:1.25rem;font-weight:800;color:var(--hs-text-main);margin:0 0 12px;">
                            Who Should Use <?php echo esc_html( $tool_name ); ?>?
                        </h2>
                        <div style="display:grid;grid-template-columns:repeat(auto-fit, minmax(min(100%, 260px), 1fr));gap:12px;">
                            <?php foreach ( $deep_guide['who_uses'] as $role_item ) : ?>
                                <div class="hs-surface-sub" style="padding:14px;">
                                    <h3 style="color:var(--hs-platform-tools);font-size:14px;font-weight:800;margin:0 0 6px;">
                                        <?php echo esc_html( (string) ( $role_item['role'] ?? '' ) ); ?>
                                    </h3>
                                    <p style="color:var(--hs-text-muted);font-size:12.5px;margin:0;line-height:1.55;">
                                        <?php echo esc_html( (string) ( $role_item['why'] ?? '' ) ); ?>
                                    </p>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- 5. Why Choose HackersShikkhok? -->
                <?php if ( ! empty( $deep_guide['why_hs'] ) && is_array( $deep_guide['why_hs'] ) ) : ?>
                    <div id="hs-why-hs" style="margin-bottom:26px;">
                        <h2 style="font-size:1.25rem;font-weight:800;color:var(--hs-text-main);margin:0 0 12px;">
                            Why Choose HackersShikkhok's <?php echo esc_html( $tool_name ); ?> Over Alternatives?
                        </h2>
                        <div style="overflow-x:auto;">
                            <table class="hs-specs-table">
                                <thead>
                                    <tr>
                                        <th>Evaluation Criterion</th>
                                        <th style="color:var(--hs-platform-tools);">HackersShikkhok Utility</th>
                                        <th>Legacy Web Converters</th>
                                        <th>Installed Desktop Apps</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ( $deep_guide['why_hs'] as $cmp ) : ?>
                                        <tr>
                                            <td style="font-weight:700;"><?php echo esc_html( (string) ( $cmp['feature'] ?? '' ) ); ?></td>
                                            <td style="color:#10b981;font-weight:600;"><?php echo esc_html( (string) ( $cmp['hs'] ?? '' ) ); ?></td>
                                            <td style="color:var(--hs-text-muted);"><?php echo esc_html( (string) ( $cmp['others'] ?? '' ) ); ?></td>
                                            <td style="color:var(--hs-text-muted);"><?php echo esc_html( (string) ( $cmp['desktop'] ?? '' ) ); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- 6. How to Use Step-by-Step -->
                <div id="hs-how-to" style="margin-bottom:26px;">
                    <h2 style="font-size:1.25rem;font-weight:800;color:var(--hs-text-main);margin:0 0 12px;">
                        How to Use <?php echo esc_html( $tool_name ); ?> Step-by-Step
                    </h2>
                    <div class="hs-surface-sub" style="padding:16px 20px;">
                        <ol style="margin:0;padding-left:20px;color:var(--hs-text-muted);font-size:13.5px;">
                            <?php foreach ( (array) ( $docs['how_to_steps'] ?? array() ) as $step ) : ?>
                                <li style="margin-bottom:10px;line-height:1.6;"><?php echo esc_html( $step ); ?></li>
                            <?php endforeach; ?>
                        </ol>
                    </div>
                </div>

                <!-- 7. Deep Engineering Internals & Protocol Behavior -->
                <?php if ( ! empty( $deep_guide['deep_sections'] ) && is_array( $deep_guide['deep_sections'] ) ) : ?>
                    <div id="hs-internals" style="margin-bottom:26px;">
                        <?php foreach ( $deep_guide['deep_sections'] as $ds ) : ?>
                            <div style="margin-bottom:20px;">
                                <h2 style="font-size:1.2rem;font-weight:800;color:var(--hs-text-main);margin:0 0 8px;">
                                    <?php echo esc_html( (string) ( $ds['heading'] ?? '' ) ); ?>
                                </h2>
                                <?php foreach ( (array) ( $ds['paragraphs'] ?? array() ) as $p_txt ) : ?>
                                    <p style="color:var(--hs-text-muted);font-size:14px;margin:0 0 10px;max-width:78ch;">
                                        <?php echo esc_html( (string) $p_txt ); ?>
                                    </p>
                                <?php endforeach; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <!-- 8. CLI, Python, Node.js & PHP Automation Equivalents -->
                <?php if ( ! empty( $deep_guide['code_examples'] ) && is_array( $deep_guide['code_examples'] ) ) : ?>
                    <div id="hs-automation" style="margin-bottom:26px;">
                        <h2 style="font-size:1.25rem;font-weight:800;color:var(--hs-text-main);margin:0 0 12px;">
                            Automating <?php echo esc_html( $tool_name ); ?> via CLI, Python, Node.js &amp; PHP
                        </h2>
                        <div style="display:grid;grid-template-columns:repeat(auto-fit, minmax(min(100%, 320px), 1fr));gap:14px;">
                            <?php foreach ( $deep_guide['code_examples'] as $ce ) : ?>
                                <div class="hs-code-surface" style="padding:14px;border-radius:10px;">
                                    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px;gap:8px;">
                                        <div>
                                            <strong style="color:var(--hs-platform-tools);font-size:12px;font-family:var(--font-mono);"><?php echo esc_html( (string) ( $ce['lang'] ?? '' ) ); ?></strong>
                                            <span style="display:block;color:#94a3b8;font-size:11px;margin-top:2px;"><?php echo esc_html( (string) ( $ce['title'] ?? '' ) ); ?></span>
                                        </div>
                                        <button type="button" onclick="HS_SINGLE_WS.copyCodeCard(this)" class="hs-btn-ghost" style="min-height:30px;padding:4px 9px;font-size:11px;">Copy</button>
                                    </div>
                                    <pre style="margin:0;white-space:pre-wrap;word-break:break-word;font-size:12px;line-height:1.55;color:#e2e8f0;font-family:var(--font-mono);"><code><?php echo esc_html( (string) ( $ce['code'] ?? '' ) ); ?></code></pre>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- 9. Common Errors & Troubleshooting Playbook -->
                <?php if ( ! empty( $deep_guide['troubleshooting'] ) && is_array( $deep_guide['troubleshooting'] ) ) : ?>
                    <div id="hs-troubleshooting" style="margin-bottom:26px;">
                        <h2 style="font-size:1.25rem;font-weight:800;color:var(--hs-text-main);margin:0 0 12px;">
                            Common Errors, Edge Cases &amp; Troubleshooting Playbook
                        </h2>
                        <div style="overflow-x:auto;">
                            <table class="hs-specs-table">
                                <thead>
                                    <tr>
                                        <th>Observed Symptom</th>
                                        <th>Root Engineering Cause</th>
                                        <th style="color:var(--hs-platform-tools);">Recommended Fix</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ( $deep_guide['troubleshooting'] as $tr ) : ?>
                                        <tr>
                                            <td style="font-weight:700;"><?php echo esc_html( (string) ( $tr['symptom'] ?? '' ) ); ?></td>
                                            <td style="color:var(--hs-text-muted);"><?php echo esc_html( (string) ( $tr['cause'] ?? '' ) ); ?></td>
                                            <td><?php echo esc_html( (string) ( $tr['fix'] ?? '' ) ); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Security, Threat Model, Regional Localization & Glossary -->
                <?php if ( ! empty( $deep_guide['security_privacy'] ) ) : ?>
                    <div style="margin-bottom:24px;">
                        <h2 style="font-size:1.2rem;font-weight:800;color:var(--hs-text-main);margin:0 0 8px;">
                            Security Boundaries, Threat Model &amp; Privacy Architecture
                        </h2>
                        <?php foreach ( (array) $deep_guide['security_privacy'] as $sp_txt ) : ?>
                            <p style="color:var(--hs-text-muted);font-size:14px;margin:0 0 10px;max-width:78ch;">
                                <?php echo esc_html( (string) $sp_txt ); ?>
                            </p>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <?php if ( ! empty( $deep_guide['regional_global'] ) ) : ?>
                    <div style="margin-bottom:24px;">
                        <h2 style="font-size:1.2rem;font-weight:800;color:var(--hs-text-main);margin:0 0 8px;">
                            Built for Bangladesh Developers &amp; Global Engineering Teams
                        </h2>
                        <p style="color:var(--hs-text-muted);font-size:14px;margin:0;max-width:78ch;">
                            <?php echo esc_html( (string) $deep_guide['regional_global'] ); ?>
                        </p>
                    </div>
                <?php endif; ?>

                <?php if ( ! empty( $deep_guide['glossary'] ) && is_array( $deep_guide['glossary'] ) ) : ?>
                    <div style="margin-bottom:24px;">
                        <h2 style="font-size:1.2rem;font-weight:800;color:var(--hs-text-main);margin:0 0 10px;">
                            Key Technical Definitions &amp; Reference Glossary
                        </h2>
                        <div style="display:grid;grid-template-columns:repeat(auto-fit, minmax(min(100%, 250px), 1fr));gap:10px;">
                            <?php foreach ( $deep_guide['glossary'] as $gl ) : ?>
                                <div class="hs-surface-sub" style="padding:12px 14px;">
                                    <strong style="display:block;color:var(--hs-platform-tools);font-size:13px;margin-bottom:4px;"><?php echo esc_html( (string) ( $gl['term'] ?? '' ) ); ?></strong>
                                    <span style="color:var(--hs-text-muted);font-size:12.5px;line-height:1.5;display:block;"><?php echo esc_html( (string) ( $gl['def'] ?? '' ) ); ?></span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Privacy Guarantee Notice -->
                <div class="hs-surface-sub" style="border-color:var(--hs-platform-tools);font-size:13px;margin-bottom:22px;">
                    <strong style="color:var(--hs-platform-tools);">Privacy &amp; Data Handling Guarantee:</strong>
                    <span style="color:var(--hs-text-main);"><?php echo esc_html( (string) ( $docs['security_guarantee'] ?? '' ) ); ?></span>
                </div>

                <!-- 10. FAQ Accordion -->
                <?php if ( ! empty( $faqs ) ) : ?>
                    <h2 id="hs-faqs" style="font-size:1.25rem;font-weight:800;color:var(--hs-text-main);margin:0 0 12px;">
                        Frequently Asked Questions About <?php echo esc_html( $tool_name ); ?>
                    </h2>
                    <div style="display:grid;gap:8px;">
                        <?php foreach ( $faqs as $f_idx => $fq ) : ?>
                            <details class="hs-accordion" <?php echo 0 === $f_idx ? 'open' : ''; ?>>
                                <summary><?php echo esc_html( (string) ( $fq['q'] ?? '' ) ); ?></summary>
                                <p style="color:var(--hs-text-muted);font-size:13.5px;margin:8px 0 0;line-height:1.65;"><?php echo esc_html( (string) ( $fq['a'] ?? '' ) ); ?></p>
                            </details>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </section>

            <!-- Community Ratings, Star Reviews & Open Discussion Comments -->
            <div style="display:grid;grid-template-columns:repeat(auto-fit, minmax(min(100%, 340px), 1fr));gap:18px;margin-top:20px;margin-bottom:28px;">
                <!-- Verified Star Reviews -->
                <section class="hs-surface-card" style="padding:22px;">
                    <h2 style="font-size:1.2rem;font-weight:800;color:var(--hs-text-main);margin:0 0 4px;">Ratings &amp; Verified Reviews</h2>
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
                        <p style="font-size:13px;color:var(--hs-text-muted);margin-bottom:14px;"><a href="<?php echo esc_url( $login_url ); ?>" style="color:var(--hs-platform-tools);font-weight:700;">Sign in</a> to rate this tool and earn +15 Scholar XP.</p>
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

                <!-- Community Discussion & Comments -->
                <section class="hs-surface-card" style="padding:22px;">
                    <h2 style="font-size:1.2rem;font-weight:800;color:var(--hs-text-main);margin:0 0 4px;">Comments &amp; Developer Notes (<span id="hs-cmt-count"><?php echo count( $comments ); ?></span>)</h2>
                    <p style="color:var(--hs-text-muted);font-size:13px;margin:0 0 14px;">Ask questions, share edge cases, or help fellow engineers using <?php echo esc_html( $tool_name ); ?>.</p>

                    <form id="hs-tool-comment-form" onsubmit="return HS_SINGLE_WS.submitComment(event)" class="hs-surface-sub" style="padding:16px;margin-bottom:18px;">
                        <?php if ( ! $is_logged_in ) : ?>
                            <input type="text" id="hs-cmt-author" maxlength="50" required placeholder="Your Name (e.g. Nafis Rahman)"
                                   style="width:100%;box-sizing:border-box;background:var(--hs-card-bg);border:1px solid var(--hs-border-line);border-radius:8px;padding:9px 12px;color:var(--hs-text-main);font-size:13px;margin-bottom:10px;outline:none;" />
                        <?php endif; ?>
                        <textarea id="hs-cmt-text" rows="3" maxlength="1200" required placeholder="Write a helpful question, tip, or comment..."
                                  style="width:100%;box-sizing:border-box;background:var(--hs-card-bg);border:1px solid var(--hs-border-line);border-radius:10px;padding:12px;color:var(--hs-text-main);font-size:13px;margin-bottom:10px;outline:none;"></textarea>
                        <button type="submit" class="hs-btn-ghost" style="border-color:var(--hs-platform-tools);color:var(--hs-platform-tools);">
                            <?php echo $is_logged_in ? 'Post Comment (+5 XP)' : 'Post Comment'; ?>
                        </button>
                    </form>

                    <div id="hs-tool-comments-list" style="display:flex;flex-direction:column;gap:10px;max-height:420px;overflow-y:auto;">
                        <?php if ( empty( $comments ) ) : ?>
                            <p id="hs-cmt-empty" style="font-size:13px;color:var(--hs-text-muted);margin:0;">No comments yet. Start the discussion!</p>
                        <?php else : ?>
                            <?php foreach ( $comments as $cmt ) : ?>
                                <div class="hs-surface-sub">
                                    <div style="display:flex;justify-content:space-between;align-items:center;font-size:12px;margin-bottom:4px;gap:8px;">
                                        <strong style="color:var(--hs-text-main);">
                                            <?php echo esc_html( (string) ( $cmt['author_name'] ?? 'Visitor' ) ); ?>
                                            <?php if ( ! empty( $cmt['is_verified'] ) ) : ?>
                                                <span style="color:var(--hs-platform-tools);font-size:10.5px;">· Member</span>
                                            <?php endif; ?>
                                        </strong>
                                        <span style="color:var(--hs-text-muted);font-size:11px;"><?php echo esc_html( (string) ( $cmt['created_at'] ?? '' ) ); ?></span>
                                    </div>
                                    <p style="margin:0;color:var(--hs-text-muted);font-size:13px;line-height:1.55;"><?php echo esc_html( (string) ( $cmt['comment'] ?? '' ) ); ?></p>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </section>
            </div>

            <?php if ( ! empty( $companions ) ) : ?>
                <!-- Semantic Companion Workflows -->
                <section style="margin-bottom:26px;">
                    <?php
                    if ( function_exists( 'hs_render_section_header' ) ) {
                        hs_render_section_header( 'Companion Workflows Paired With ' . $tool_name, 'Recommended next steps in your technical workflow', '', '', 'tools' );
                    }
                    ?>
                    <div class="hs-ds-grid--tools">
                        <?php
                        foreach ( array_slice( $companions, 0, 6 ) as $comp_slug ) :
                            if ( isset( $verified_tools[ $comp_slug ] ) && $comp_slug !== $tool_id ) :
                                $ct      = $verified_tools[ $comp_slug ];
                                $ct_url  = home_url( '/tools/' . rawurlencode( $comp_slug ) . '/' );
                                $ct_icon = class_exists( ToolSeoContentEngine::class ) ? ToolSeoContentEngine::get_tool_icon_svg( $ct, 20 ) : '';
                                ?>
                                <a href="<?php echo esc_url( $ct_url ); ?>" class="hs-card hs-card--compact" data-pillar="tools" style="text-decoration:none;">
                                    <div class="hs-card__body">
                                        <h3 class="hs-card__title" style="margin-top:2px;display:flex;align-items:center;gap:8px;">
                                            <?php echo $ct_icon; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                                            <span><?php echo esc_html( (string) ( $ct['name'] ?? $comp_slug ) ); ?></span>
                                        </h3>
                                        <p class="hs-card__excerpt"><?php echo esc_html( (string) ( $ct['short_desc'] ?? '' ) ); ?></p>
                                    </div>
                                    <span style="color:var(--hs-platform-tools);font-weight:700;font-size:12.5px;">Open Companion &rarr;</span>
                                </a>
                            <?php endif;
                        endforeach;
                        ?>
                    </div>
                </section>
            <?php endif; ?>

            <!-- 5-Axis Internal Linking: 1. Related Verified Tools -->
            <section style="margin-bottom:28px;">
                <?php
                if ( function_exists( 'hs_render_section_header' ) ) {
                    hs_render_section_header( 'More Verified Tools in ' . $tool_cat, '', $tool_cat_url, 'Browse All ' . $tool_cat . ' →', 'tools' );
                }
                ?>
                <div class="hs-ds-grid--tools">
                    <?php
                    $rel_count = 0;
                    foreach ( $verified_tools as $rt ) :
                        $rt_id     = (string) ( $rt['id'] ?? '' );
                        $rt_pillar = (string) ( $rt['pillar'] ?? VerifiedToolsCatalog::resolve_pillar_slug( $rt_id ) );
                        if ( $rt_id !== $tool_id && $rt_pillar === $tool_pillar && ! in_array( $rt_id, $companions, true ) && $rel_count < 6 ) :
                            $rel_count++;
                            $rt_url  = home_url( '/tools/' . rawurlencode( $rt_id ) . '/' );
                            $rt_icon = class_exists( ToolSeoContentEngine::class ) ? ToolSeoContentEngine::get_tool_icon_svg( $rt, 20 ) : '';
                            ?>
                            <a href="<?php echo esc_url( $rt_url ); ?>" class="hs-card hs-card--compact" data-pillar="tools" style="text-decoration:none;">
                                <div class="hs-card__body">
                                    <span class="hs-card__badge" style="color:var(--hs-platform-tools);background:var(--hs-platform-tools-soft);"><?php echo esc_html( (string) ( $rt['category'] ?? $tool_cat ) ); ?></span>
                                    <h3 class="hs-card__title" style="margin-top:6px;display:flex;align-items:center;gap:8px;">
                                        <?php echo $rt_icon; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                                        <span><?php echo esc_html( (string) ( $rt['name'] ?? '' ) ); ?></span>
                                    </h3>
                                    <p class="hs-card__excerpt"><?php echo esc_html( (string) ( $rt['short_desc'] ?? '' ) ); ?></p>
                                </div>
                                <span style="color:var(--hs-platform-tools);font-weight:700;font-size:12.5px;">Open Workspace &rarr;</span>
                            </a>
                        <?php endif;
                    endforeach;
                    ?>
                </div>
            </section>

            <!-- 5-Axis Internal Linking: 2. Related Tool Categories -->
            <?php if ( ! empty( $cat_suites ) ) : ?>
                <section style="margin-bottom:28px;">
                    <h2 style="font-size:1.15rem;font-weight:800;color:var(--hs-text-main);margin:0 0 12px;">Explore Tool Suites by Category</h2>
                    <div style="display:grid;grid-template-columns:repeat(auto-fit, minmax(min(100%, 175px), 1fr));gap:10px;">
                        <?php foreach ( $cat_suites as $cs_slug => $cs_def ) : ?>
                            <a href="<?php echo esc_url( home_url( '/tools/category/' . rawurlencode( $cs_slug ) . '/' ) ); ?>"
                               class="hs-surface-card" style="padding:12px 14px;text-decoration:none;border-color:<?php echo $cs_slug === $tool_pillar ? 'var(--hs-platform-tools)' : 'var(--hs-border-line)'; ?>;">
                                <div style="font-size:13px;font-weight:800;color:var(--hs-text-main);"><?php echo esc_html( (string) ( ( $cs_def['icon'] ?? '' ) . ' ' . ( $cs_def['name'] ?? $cs_slug ) ) ); ?></div>
                                <div class="hs-tabular" style="font-size:11.5px;color:var(--hs-platform-tools);font-family:var(--font-mono);margin-top:3px;">
                                    <?php echo (int) ( $cat_counts[ $cs_slug ] ?? 0 ); ?> Tools &rarr;
                                </div>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </section>
            <?php endif; ?>

            <!-- 5-Axis Internal Linking: 3, 4, 5 -> Related Articles, Forum Q&A & Academy Courses -->
            <div style="display:grid;grid-template-columns:repeat(auto-fit, minmax(min(100%, 300px), 1fr));gap:16px;">
                <!-- 3. Related Blog & Tutorials -->
                <section class="hs-surface-card" style="padding:18px;">
                    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px;">
                        <h2 style="font-size:1.05rem;font-weight:800;color:var(--hs-text-main);margin:0;">Related Articles &amp; Guides</h2>
                        <a href="<?php echo esc_url( home_url( '/categories/' ) ); ?>" style="font-size:12px;color:var(--hs-platform-tools);text-decoration:none;font-weight:700;">All &rarr;</a>
                    </div>
                    <?php if ( ! empty( $rel_articles ) ) : ?>
                        <ul style="margin:0;padding-left:16px;display:grid;gap:8px;font-size:13px;">
                            <?php foreach ( $rel_articles as $art ) : ?>
                                <li><a href="<?php echo esc_url( (string) get_permalink( $art->ID ) ); ?>" style="color:var(--hs-text-main);text-decoration:none;font-weight:600;"><?php echo esc_html( get_the_title( $art->ID ) ); ?></a></li>
                            <?php endforeach; ?>
                        </ul>
                    <?php else : ?>
                        <p style="font-size:12.5px;color:var(--hs-text-muted);margin:0;"><a href="<?php echo esc_url( home_url( '/categories/' ) ); ?>" style="color:var(--hs-platform-tools);">Browse engineering tutorials &rarr;</a></p>
                    <?php endif; ?>
                </section>

                <!-- 4. Related Forum Q&A -->
                <section class="hs-surface-card" style="padding:18px;">
                    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px;">
                        <h2 style="font-size:1.05rem;font-weight:800;color:var(--hs-text-main);margin:0;">Related Community Q&amp;A</h2>
                        <a href="<?php echo esc_url( home_url( '/forum/' ) ); ?>" style="font-size:12px;color:var(--hs-platform-community);text-decoration:none;font-weight:700;">Forum &rarr;</a>
                    </div>
                    <?php if ( ! empty( $rel_questions ) ) : ?>
                        <ul style="margin:0;padding-left:16px;display:grid;gap:8px;font-size:13px;">
                            <?php foreach ( $rel_questions as $qq ) : ?>
                                <li><a href="<?php echo esc_url( (string) get_permalink( $qq->ID ) ); ?>" style="color:var(--hs-text-main);text-decoration:none;font-weight:600;"><?php echo esc_html( get_the_title( $qq->ID ) ); ?></a></li>
                            <?php endforeach; ?>
                        </ul>
                    <?php else : ?>
                        <p style="font-size:12.5px;color:var(--hs-text-muted);margin:0;"><a href="<?php echo esc_url( home_url( '/forum/' ) ); ?>" style="color:var(--hs-platform-community);">Ask a question in Forum &rarr;</a></p>
                    <?php endif; ?>
                </section>

                <!-- 5. Related Academy Courses -->
                <section class="hs-surface-card" style="padding:18px;">
                    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px;">
                        <h2 style="font-size:1.05rem;font-weight:800;color:var(--hs-text-main);margin:0;">Related Academy Courses</h2>
                        <a href="<?php echo esc_url( home_url( '/courses/' ) ); ?>" style="font-size:12px;color:var(--hs-platform-academy);text-decoration:none;font-weight:700;">Courses &rarr;</a>
                    </div>
                    <ul style="margin:0;padding-left:16px;display:grid;gap:8px;font-size:13px;">
                        <?php if ( ! empty( $rel_courses ) ) : ?>
                            <?php foreach ( $rel_courses as $rc ) : ?>
                                <li><a href="<?php echo esc_url( (string) get_permalink( $rc->ID ) ); ?>" style="color:var(--hs-text-main);text-decoration:none;font-weight:600;"><?php echo esc_html( get_the_title( $rc->ID ) ); ?></a></li>
                            <?php endforeach; ?>
                        <?php elseif ( class_exists( VerifiedCoursesSeed::class ) ) : ?>
                            <?php foreach ( array_slice( VerifiedCoursesSeed::get_courses(), 0, 4 ) as $sc ) :
                                $c_slug = sanitize_title( (string) ( $sc['courseId'] ?? ( $sc['titleEn'] ?? '' ) ) );
                                ?>
                                <li><a href="<?php echo esc_url( home_url( '/courses/' . rawurlencode( $c_slug ) . '/' ) ); ?>" style="color:var(--hs-text-main);text-decoration:none;font-weight:600;"><?php echo esc_html( (string) ( $sc['titleEn'] ?? $c_slug ) ); ?></a></li>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </ul>
                </section>
            </div>
        </div>
    </div>

</article>

<!-- Report Issue Modal -->
<div id="hs-report-tool-modal" style="display:none;position:fixed;inset:0;z-index:9999;background:rgba(8,13,23,0.75);align-items:center;justify-content:center;padding:16px;">
    <div class="hs-surface-card" style="border-color:rgba(244,63,94,0.45);max-width:480px;width:100%;padding:24px;">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:14px;">
            <h3 style="margin:0;color:var(--hs-text-main);font-size:1.15rem;">Report Issue on <?php echo esc_html( $tool_name ); ?></h3>
            <button type="button" onclick="HS_SINGLE_WS.closeReportModal()" style="background:transparent;border:none;color:var(--hs-text-muted);font-size:18px;cursor:pointer;">✕</button>
        </div>
        <form onsubmit="return HS_SINGLE_WS.submitReport(event)" style="display:flex;flex-direction:column;gap:12px;">
            <select id="hs-rep-reason" style="padding:10px;background:var(--hs-bg-elevated);border:1px solid var(--hs-border-line);color:var(--hs-text-main);border-radius:8px;">
                <option value="Incorrect Output / Bug">Incorrect Output / Bug</option>
                <option value="Broken Link / UI Issue">Broken Link / UI Issue</option>
                <option value="Outdated Specification">Outdated Specification</option>
                <option value="Security Concern">Security / Safety Concern</option>
            </select>
            <textarea id="hs-rep-details" rows="3" required placeholder="Describe what happened cleanly so admins can verify at <?php echo esc_attr( $canonical_url ); ?>..." style="padding:10px;background:var(--hs-bg-elevated);border:1px solid var(--hs-border-line);color:var(--hs-text-main);border-radius:8px;"></textarea>
            <button type="submit" style="min-height:42px;background:#f43f5e;color:#fff;font-weight:800;border:none;border-radius:8px;cursor:pointer;">Send Report to Admin</button>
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
        presets: <?php echo wp_json_encode( $sample_presets ); ?>,
        isTxtMaker: <?php echo $is_txt_maker ? 'true' : 'false'; ?>,
        isVisualTool: <?php echo $is_visual_tool ? 'true' : 'false'; ?>,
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
        if (inputEl) inputEl.addEventListener('input', updateMetrics);
        if (fnEl) fnEl.addEventListener('input', updateMetrics);
        updateMetrics();
    });

    function renderVisualPreview(rawIn, outStr) {
        const box = document.getElementById('hs-tool-live-preview');
        const stage = document.getElementById('hs-tool-preview-stage');
        if (!box || !stage) return;

        const combined = String(outStr || '') + '\n' + String(rawIn || '');
        const hexMatches = combined.match(/#[0-9a-fA-F]{3,8}\b/g) || [];
        let html = '';

        if (cfg.id === 'color-contrast-checker') {
            const fg = hexMatches[0] || '#FFFFFF';
            const bg = hexMatches[1] || '#0F172A';
            const ratioMatch = String(outStr || '').match(/(\d+(?:\.\d+)?)\s*:\s*1/i);
            const ratioTxt = ratioMatch ? `${ratioMatch[1]}:1` : 'Preview';
            html = `<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,180px),1fr));gap:12px;align-items:stretch;">
                <div style="display:flex;gap:10px;align-items:center;padding:10px 12px;background:var(--hs-bg-elevated);border:1px solid var(--hs-border-line);border-radius:10px;">
                    <span style="width:28px;height:28px;border-radius:6px;border:1px solid var(--hs-border-line);background:${escapeHtml(fg)};flex-shrink:0;"></span>
                    <div><div style="font-size:11px;color:var(--hs-text-muted);font-weight:700;">Foreground</div><code style="font-size:12.5px;color:var(--hs-text-main);">${escapeHtml(fg.toUpperCase())}</code></div>
                    <span style="width:28px;height:28px;border-radius:6px;border:1px solid var(--hs-border-line);background:${escapeHtml(bg)};flex-shrink:0;margin-left:auto;"></span>
                    <div><div style="font-size:11px;color:var(--hs-text-muted);font-weight:700;">Background</div><code style="font-size:12.5px;color:var(--hs-text-main);">${escapeHtml(bg.toUpperCase())}</code></div>
                </div>
                <div style="padding:14px 16px;border-radius:10px;border:1px solid var(--hs-border-line);background:${escapeHtml(bg)};color:${escapeHtml(fg)};display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;">
                    <div><div style="font-size:15px;font-weight:800;">Sample Contrast Heading</div><div style="font-size:12.5px;opacity:0.92;">Normal body copy readability test at 14px.</div></div>
                    <span class="hs-tabular" style="font-family:var(--font-mono);font-size:13px;font-weight:800;padding:4px 10px;border-radius:6px;border:1px solid currentColor;">${escapeHtml(ratioTxt)}</span>
                </div>
            </div>`;
        } else if (cfg.id === 'css-gradient-generator') {
            const gradMatch = combined.match(/((?:linear|radial|conic)-gradient\([^;{}]+\))/i);
            const c1 = hexMatches[0] || '#0D9488';
            const c2 = hexMatches[1] || '#1D4ED8';
            const bgCss = gradMatch ? gradMatch[1] : `linear-gradient(135deg, ${c1}, ${c2})`;
            html = `<div style="height:96px;border-radius:12px;border:1px solid var(--hs-border-line);background:${escapeHtml(bgCss)};display:flex;align-items:flex-end;justify-content:flex-end;padding:10px;">
                <span style="background:rgba(15,23,42,0.78);color:#fff;font-family:var(--font-mono);font-size:11.5px;padding:4px 10px;border-radius:6px;">${escapeHtml(bgCss)}</span>
            </div>`;
        } else if (cfg.id === 'css-box-shadow-generator') {
            const shMatch = String(outStr || '').match(/box-shadow\s*:\s*([^;\n]+)/i);
            const shadowCss = shMatch ? shMatch[1].trim() : '0 14px 30px -6px rgba(13, 148, 136, 0.35)';
            html = `<div style="padding:26px;display:flex;justify-content:center;align-items:center;background:var(--hs-bg-elevated);border-radius:10px;">
                <div style="width:180px;height:78px;border-radius:12px;background:var(--hs-card-bg);border:1px solid var(--hs-border-line);box-shadow:${escapeHtml(shadowCss)};display:flex;align-items:center;justify-content:center;font-size:12.5px;font-weight:700;color:var(--hs-text-main);">Shadow Preview Card</div>
            </div>`;
        } else if (cfg.id === 'css-glassmorphism-generator') {
            const blurMatch = combined.match(/blur\(\s*(\d+px)\s*\)/i);
            const blurCss = blurMatch ? `blur(${blurMatch[1]})` : 'blur(12px)';
            html = `<div style="position:relative;padding:26px;border-radius:12px;background:linear-gradient(135deg,#0D9488 0%,#2563EB 100%);display:flex;justify-content:center;align-items:center;overflow:hidden;">
                <div style="width:240px;padding:18px;border-radius:14px;background:rgba(255,255,255,0.16);backdrop-filter:${escapeHtml(blurCss)};-webkit-backdrop-filter:${escapeHtml(blurCss)};border:1px solid rgba(255,255,255,0.34);color:#ffffff;text-align:center;">
                    <div style="font-size:13.5px;font-weight:800;">Glassmorphism Panel</div>
                    <div style="font-size:11.5px;opacity:0.9;margin-top:4px;font-family:var(--font-mono);">${escapeHtml(blurCss)}</div>
                </div>
            </div>`;
        } else if (cfg.id === 'css-border-radius-generator') {
            const brMatch = String(outStr || '').match(/border-radius\s*:\s*([^;\n]+)/i);
            const brCss = brMatch ? brMatch[1].trim() : '20px 6px 20px 6px';
            html = `<div style="padding:22px;display:flex;justify-content:center;align-items:center;background:var(--hs-bg-elevated);border-radius:10px;">
                <div style="width:150px;height:86px;background:var(--hs-platform-tools);color:#ffffff;border-radius:${escapeHtml(brCss)};display:flex;align-items:center;justify-content:center;font-family:var(--font-mono);font-size:12px;font-weight:700;padding:8px;text-align:center;">${escapeHtml(brCss)}</div>
            </div>`;
        } else if (cfg.id === 'css-button-generator') {
            const bgMatch = String(outStr || '').match(/background(?:-color)?\s*:\s*([^;\n]+)/i);
            const colMatch = String(outStr || '').match(/(?:^|[;\s])color\s*:\s*([^;\n]+)/i);
            const brMatch = String(outStr || '').match(/border-radius\s*:\s*([^;\n]+)/i);
            const bgBtn = bgMatch ? bgMatch[1].trim() : 'var(--hs-platform-tools)';
            const colBtn = colMatch ? colMatch[1].trim() : '#ffffff';
            const brBtn = brMatch ? brMatch[1].trim() : '10px';
            html = `<div style="padding:22px;display:flex;justify-content:center;align-items:center;background:var(--hs-bg-elevated);border-radius:10px;">
                <button type="button" style="background:${escapeHtml(bgBtn)};color:${escapeHtml(colBtn)};border-radius:${escapeHtml(brBtn)};border:none;padding:11px 22px;font-weight:800;font-size:14px;cursor:default;">Preview Action Button</button>
            </div>`;
        } else if (cfg.id === 'css-text-shadow-generator') {
            const tsMatch = String(outStr || '').match(/text-shadow\s*:\s*([^;\n]+)/i);
            const tsCss = tsMatch ? tsMatch[1].trim() : '2px 3px 6px rgba(13,148,136,0.45)';
            html = `<div style="padding:22px;text-align:center;background:var(--hs-bg-elevated);border-radius:10px;">
                <div style="font-size:1.45rem;font-weight:900;color:var(--hs-text-main);text-shadow:${escapeHtml(tsCss)};">HackersShikkhok</div>
            </div>`;
        }

        if (html) {
            stage.innerHTML = html;
            box.style.display = 'block';
        } else {
            box.style.display = 'none';
        }
    }

    return {
        loadSample: function() {
            const inputEl = document.getElementById('hs-single-input');
            if (inputEl) {
                inputEl.value = cfg.sample;
                updateMetrics();
            }
        },
        applyPreset: function(idx) {
            const inputEl = document.getElementById('hs-single-input');
            const p = Array.isArray(cfg.presets) ? cfg.presets[idx] : null;
            if (!inputEl || !p) return;
            inputEl.value = p.payload || cfg.sample;
            updateMetrics();
            if (!cfg.isTxtMaker) {
                this.execute();
            }
        },
        swapIO: function() {
            const inputEl = document.getElementById('hs-single-input');
            const outEl   = document.getElementById('hs-single-output');
            if (!inputEl || !outEl || !outEl.value.trim()) return;
            inputEl.value = outEl.value.trim();
            updateMetrics();
            this.execute();
        },
        copyCodeCard: function(btn) {
            const card = btn ? btn.closest('.hs-code-surface') : null;
            const codeEl = card ? card.querySelector('pre code, pre') : null;
            if (!codeEl) return;
            navigator.clipboard.writeText(codeEl.textContent || '').then(() => {
                toast('Code snippet copied.');
            });
        },
        clearAll: function() {
            const inputEl = document.getElementById('hs-single-input');
            const outEl   = document.getElementById('hs-single-output');
            const prevEl  = document.getElementById('hs-tool-live-preview');
            if (inputEl) inputEl.value = '';
            if (outEl) outEl.value = '';
            if (prevEl) prevEl.style.display = 'none';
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
            const rawIn = inputEl ? inputEl.value : '';
            const res = await window.HS_VERIFIED_TOOLS_RUNTIME.execute(cfg.id, rawIn, cfg.restBase, cfg.nonce);
            if (outEl) outEl.value = res.output;
            if (status) status.textContent = (res.success ? 'Completed · ' : 'Notice · ') + res.mode;
            if (cfg.isVisualTool) renderVisualPreview(rawIn, res.output);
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
        toggleLike: function(btn) {
            if (btn) btn.disabled = true;
            fetch(cfg.restBase + '/tools/like', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': cfg.nonce },
                body: JSON.stringify({ tool_slug: cfg.id })
            })
            .then(r => r.json())
            .then(d => {
                if (d.success && btn) {
                    const liked = !!d.liked;
                    btn.setAttribute('aria-pressed', liked ? 'true' : 'false');
                    btn.style.color = liked ? '#f43f5e' : 'var(--hs-text-main)';
                    btn.style.borderColor = liked ? 'rgba(244,63,94,0.45)' : 'var(--hs-border-line)';
                    btn.innerHTML = `${liked ? '♥ Liked' : '♡ Like'} (<span id="hs-single-like-count" class="hs-tabular">${Number(d.like_count || 0)}</span>)`;
                    toast(d.message || 'Updated.');
                }
            })
            .catch(() => toast('Could not update like right now.', true))
            .finally(() => { if (btn) btn.disabled = false; });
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
        submitComment: function(e) {
            e.preventDefault();
            const txtEl  = document.getElementById('hs-cmt-text');
            const authEl = document.getElementById('hs-cmt-author');
            const comment = txtEl ? txtEl.value.trim() : '';
            if (!comment) return false;
            const author_name = authEl ? authEl.value.trim() : '';
            fetch(cfg.restBase + '/tools/comment', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': cfg.nonce },
                body: JSON.stringify({ tool_slug: cfg.id, comment, author_name })
            })
            .then(r => r.json())
            .then(d => {
                toast(d.message || 'Done.', !d.success);
                if (!d.success) return;
                const cntEl = document.getElementById('hs-cmt-count');
                if (cntEl) cntEl.textContent = String(d.count || 0);
                const listEl = document.getElementById('hs-tool-comments-list');
                if (listEl && Array.isArray(d.comments)) {
                    listEl.innerHTML = d.comments.map(c => `<div class="hs-surface-sub"><div style="display:flex;justify-content:space-between;align-items:center;font-size:12px;margin-bottom:4px;gap:8px;"><strong style="color:var(--hs-text-main);">${escapeHtml(c.author_name)}${c.is_verified ? ' <span style="color:var(--hs-platform-tools);font-size:10.5px;">· Member</span>' : ''}</strong><span style="color:var(--hs-text-muted);font-size:11px;">${escapeHtml(c.created_at)}</span></div><p style="margin:0;color:var(--hs-text-muted);font-size:13px;line-height:1.55;">${escapeHtml(c.comment)}</p></div>`).join('');
                }
                if (txtEl) txtEl.value = '';
            })
            .catch(() => toast('Failed to post comment.', true));
            return false;
        },
        openReportModal: function() {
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
                if (d.success) {
                    document.getElementById('hs-rep-details').value = '';
                    HS_SINGLE_WS.closeReportModal();
                }
            })
            .catch(() => toast('Failed to send report.', true));
            return false;
        }
    };
})();
</script>
