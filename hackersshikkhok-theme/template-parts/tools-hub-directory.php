<?php
/**
 * Master Tools Hub & Verified Utilities Directory Template Part
 * Supports /tools/, /tools/trending/, /tools/popular/, /tools/latest/, /tools/category/{slug}/
 * Adaptive Light/Dark token architecture with Mobile-First responsive grids.
 *
 * @package HackersShikkhok
 */
declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

use HackersShikkhok\Theme\Modules\Monetization\AdSenseAutomationEngine;
use HackersShikkhok\Theme\Modules\Platform\CategoryArchitecture;
use HackersShikkhok\Theme\Modules\Tools\ToolFactory;
use HackersShikkhok\Theme\Modules\Tools\UniversalToolRegistry;
use HackersShikkhok\Theme\Modules\Tools\VerifiedToolsCatalog;

$verified_tools = isset( $args['verified_tools'] ) && is_array( $args['verified_tools'] )
    ? $args['verified_tools']
    : ( class_exists( UniversalToolRegistry::class ) ? array_values( UniversalToolRegistry::get_verified_tools() ) : array() );

$is_quarantined = ! empty( $args['is_quarantined'] );
$requested_cat  = sanitize_key( (string) ( $args['requested_cat'] ?? 'all' ) );
if ( '' === $requested_cat ) {
    $requested_cat = 'all';
}
$active_view = sanitize_key( (string) ( $args['active_view'] ?? 'all' ) );
if ( ! in_array( $active_view, array( 'all', 'trending', 'popular', 'latest' ), true ) ) {
    $active_view = 'all';
}
$initial_query = sanitize_text_field( (string) ( $args['initial_query'] ?? '' ) );
$action_param  = sanitize_key( (string) ( $args['action_param'] ?? '' ) );

$suites     = class_exists( CategoryArchitecture::class ) ? CategoryArchitecture::get_tool_category_definitions() : array();
$cat_counts = VerifiedToolsCatalog::get_category_counts( $verified_tools );

$is_logged_in = is_user_logged_in();
$current_uid  = get_current_user_id();
$rest_nonce   = wp_create_nonce( 'wp_rest' );
$rest_base    = esc_url_raw( rest_url( 'hackersshikkhok/v1' ) );
$login_url    = wp_login_url( home_url( '/tools/' ) );

$user_bookmarks = $is_logged_in ? get_user_meta( $current_uid, '_hs_user_bookmarks', true ) : array();
if ( ! is_array( $user_bookmarks ) ) {
    $user_bookmarks = array();
}
$usage_counts = get_option( '_hs_tool_usage_counts', array() );
if ( ! is_array( $usage_counts ) ) {
    $usage_counts = array();
}

$catalog_items = array();
$tools_by_id   = array();
$idx           = 0;
foreach ( $verified_tools as $t ) {
    $tid     = (string) ( $t['id'] ?? '' );
    $tname   = (string) ( $t['name'] ?? 'Developer Tool' );
    $pillar  = (string) ( $t['pillar'] ?? VerifiedToolsCatalog::resolve_pillar_slug( $tid, (string) ( $t['category'] ?? '' ) ) );
    $tcat    = VerifiedToolsCatalog::get_pillar_label( $pillar );
    $tdesc   = (string) ( $t['short_desc'] ?? 'Verified deterministic developer utility.' );
    $tcenter = (string) ( $t['center'] ?? '' );
    $pricing = (string) ( $t['pricing'] ?? 'free' );
    $tmode   = ( 'server' === strtolower( (string) ( $t['processor_type'] ?? 'client' ) ) ) ? 'REST Analyzer' : 'Browser RAM';
    $saved   = isset( $user_bookmarks[ 'tool_' . $tid ] ) || isset( $user_bookmarks[ $tid ] );
    $pop     = (int) ( $usage_counts[ $tid ] ?? 0 );
    $rev     = class_exists( ToolFactory::class )
        ? ToolFactory::get_tool_reviews( $tid )
        : array( 'avg_rating' => 0, 'review_count' => 0 );

    $clean_url = home_url( '/tools/' . rawurlencode( $tid ) . '/' );

    $item = array(
        'id'       => $tid,
        'name'     => $tname,
        'cat'      => $tcat,
        'pillar'   => $pillar,
        'center'   => $tcenter,
        'desc'     => $tdesc,
        'mode'     => $tmode,
        'pricing'  => $pricing,
        'featured' => $idx < 18,
        'popular'  => $pop,
        'saved'    => $saved,
        'rating'   => $rev['avg_rating'],
        'revCount' => $rev['review_count'],
        'url'      => $clean_url,
        'idx'      => $idx,
    );
    $catalog_items[]     = $item;
    $tools_by_id[ $tid ] = $item;
    $idx++;
}

$total_verified = count( $catalog_items );

// Apply server-side ordering/filtering for initial SSR batch
$ssr_items = $catalog_items;
if ( 'all' !== $requested_cat ) {
    $ssr_items = array_values( array_filter( $ssr_items, static function ( array $it ) use ( $requested_cat ): bool {
        return $it['pillar'] === $requested_cat || str_contains( strtolower( $it['cat'] ), $requested_cat );
    } ) );
}
if ( 'popular' === $active_view || 'trending' === $active_view ) {
    usort( $ssr_items, static function ( array $a, array $b ): int {
        return ( $b['popular'] + $b['revCount'] * 5 ) <=> ( $a['popular'] + $a['revCount'] * 5 );
    } );
} elseif ( 'latest' === $active_view ) {
    $ssr_items = array_reverse( $ssr_items );
}

$initial_batch = array_slice( $ssr_items, 0, 24 );

$most_used_tools = array();
foreach ( VerifiedToolsCatalog::get_most_used_ids() as $mid ) {
    if ( isset( $tools_by_id[ $mid ] ) ) {
        $most_used_tools[] = $tools_by_id[ $mid ];
    }
}

$spotlight_ids   = array( 'text-to-file', 'word-counter', 'password-generator', 'json-formatter', 'cidr-subnet-calculator', 'color-contrast-checker' );
$spotlight_tools = array();
foreach ( $spotlight_ids as $sid ) {
    if ( isset( $tools_by_id[ $sid ] ) ) {
        $spotlight_tools[] = $tools_by_id[ $sid ];
    }
}

$active_cat_def = ( 'all' !== $requested_cat && isset( $suites[ $requested_cat ] ) ) ? $suites[ $requested_cat ] : null;
$view_labels    = array(
    'trending' => 'Trending Tools',
    'popular'  => 'Most Popular Tools',
    'latest'   => 'Latest Verified Tools',
);
$initial_js_mode = ( 'popular' === $active_view || 'trending' === $active_view ) ? 'popular' : ( 'latest' === $active_view ? 'latest' : 'all' );

$hub_faqs = array(
    array(
        'q' => 'Are HackersShikkhok tools completely free to use?',
        'a' => 'Yes. All ' . $total_verified . ' verified tools on HackersShikkhok are 100% free with unlimited runs, no signup gates, and zero paywalls.',
    ),
    array(
        'q' => 'Does HackersShikkhok upload my files or text to any server?',
        'a' => 'No. Text, JSON, passwords, hashes, Base64, CIDR subnet calculations, and .txt file creation run locally inside your browser RAM via native Web APIs.',
    ),
    array(
        'q' => 'Do these tools support Bengali text and Unicode?',
        'a' => 'Yes. Our TXT File Maker, Word Counter, Case Tools, Encoders, and Converters process full UTF-8 Unicode cleanly across English and Bengali.',
    ),
    array(
        'q' => 'Can I use these tools on my phone without installing an app?',
        'a' => 'Yes. Every tool workspace adapts cleanly to mobile browsers on Android and iOS, and loads rapidly even on mobile networks across Bangladesh.',
    ),
    array(
        'q' => 'Can I track recently used tools or bookmark favorites?',
        'a' => 'Yes. Your device saves your recently used tools privately in browser localStorage for instant access, and signed-in members can bookmark tools across devices.',
    ),
    array(
        'q' => 'Do signed-in students earn XP for practicing with tools?',
        'a' => 'Yes. Each verified tool includes a +10 Scholar XP daily practice reward for HackersShikkhok Academy learners.',
    ),
);
?>

<style>
.hs-tools-hub-wrap .hs-filter-chip {
    background: var(--hs-card-bg);
    color: var(--hs-text-main);
    border: 1px solid var(--hs-border-line);
    transition: all 0.15s ease;
}
.hs-tools-hub-wrap .hs-filter-chip:hover {
    border-color: var(--hs-platform-tools);
    color: var(--hs-platform-tools);
}
.hs-tools-hub-wrap .hs-filter-chip.hs-filter-active {
    background: var(--hs-platform-tools) !important;
    border-color: var(--hs-platform-tools) !important;
    color: #ffffff !important;
}
.hs-tools-hub-wrap .hs-tool-box:hover {
    border-color: var(--hs-platform-tools);
    transform: translateY(-2px);
    box-shadow: var(--hs-shadow-hover);
}
.hs-tools-hub-wrap .hs-tool-modal {
    background: var(--hs-card-bg);
    border: 1px solid var(--hs-border-line);
    color: var(--hs-text-main);
}
.hs-tools-hub-wrap .hs-modal-header {
    border-bottom: 1px solid var(--hs-border-line);
}
.hs-tools-hub-wrap .hs-modal-title {
    color: var(--hs-text-main);
}
.hs-tools-hub-wrap .hs-modal-desc,
.hs-tools-hub-wrap .hs-group-label {
    color: var(--hs-text-muted);
}
.hs-tools-hub-wrap .hs-modal-textarea {
    background: var(--hs-surface-code);
    color: var(--hs-code-ink);
    border: 1px solid var(--hs-border-line);
}
</style>

<div class="hs-tools-hub-wrap" style="color:var(--hs-text-main); padding-bottom:64px;">

    <?php if ( $is_quarantined ) : ?>
        <div class="hs-portal-container" style="margin-bottom:14px;">
            <div class="hs-surface-sub" style="border-color:var(--hs-platform-community);color:var(--hs-text-main);font-size:13px;">
                That legacy utility was consolidated into our Verified Tools Directory below so every active tool runs cleanly.
            </div>
        </div>
    <?php endif; ?>

    <!-- 1. Hero & Instant Search Hub -->
    <div class="hs-portal-container">
        <section class="hs-portal-hero" style="border-top:3px solid var(--hs-platform-tools);">
            <nav class="hs-breadcrumb" aria-label="Breadcrumb">
                <a href="<?php echo esc_url( home_url( '/' ) ); ?>">Home</a>
                <span aria-hidden="true">/</span>
                <?php if ( $active_cat_def || isset( $view_labels[ $active_view ] ) ) : ?>
                    <a href="<?php echo esc_url( home_url( '/tools/' ) ); ?>">Tools Hub</a>
                    <span aria-hidden="true">/</span>
                    <span style="color:var(--hs-text-main);font-weight:700;">
                        <?php echo esc_html( $active_cat_def ? (string) $active_cat_def['name'] : $view_labels[ $active_view ] ); ?>
                    </span>
                <?php else : ?>
                    <span style="color:var(--hs-text-main);font-weight:700;">Tools Hub</span>
                <?php endif; ?>
            </nav>

            <div style="display:flex;justify-content:space-between;align-items:flex-start;flex-wrap:wrap;gap:18px;margin-bottom:20px;">
                <div style="max-width:780px;">
                    <span class="hs-portal-kicker hs-portal-kicker--tools">
                        🛠️ Bangladesh's Biggest Free Online Tool Hub · <?php echo (int) $total_verified; ?> Verified Tools
                    </span>
                    <h1 class="hs-portal-title">
                        <?php
                        if ( $active_cat_def ) {
                            echo esc_html( ( $active_cat_def['icon'] ?? '' ) . ' ' . $active_cat_def['name'] );
                        } elseif ( isset( $view_labels[ $active_view ] ) ) {
                            echo esc_html( $view_labels[ $active_view ] );
                        } else {
                            echo 'HackersShikkhok Tools Center';
                        }
                        ?>
                    </h1>
                    <p class="hs-portal-subtitle">
                        <?php echo $active_cat_def
                            ? esc_html( (string) $active_cat_def['desc'] )
                            : 'Fast, private, browser-native utilities for developers, cybersecurity students, writers, and analysts in Bangladesh and worldwide. Zero uploads, zero signup walls.'; ?>
                    </p>
                </div>

                <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;">
                    <a href="#hs-tools-catalog-section" class="hs-btn-pillar hs-btn-pillar--tools">
                        Explore Tools
                    </a>
                    <a href="<?php echo esc_url( home_url( '/tools/popular/' ) ); ?>" class="hs-btn-ghost">
                        Popular Tools
                    </a>
                    <button type="button" onclick="HS_TOOL_RUNNER.openSubmitModal()" class="hs-btn-ghost">
                        + Submit Tool
                    </button>
                </div>
            </div>
            <?php
            if ( class_exists( '\\HackersShikkhok\\Theme\\Modules\\SEO\\SocialShareImageEngine' ) ) :
                $tools_sub = ( 'all' !== $requested_cat && '' !== $requested_cat )
                    ? $requested_cat
                    : ( ( 'all' !== $active_view ) ? $active_view : '' );
                $tools_og  = \HackersShikkhok\Theme\Modules\SEO\SocialShareImageEngine::resolve_hub_og_image( 'tools', $tools_sub );
                if ( ! empty( $tools_og['url'] ) ) :
            ?>
                <figure style="margin:0 0 18px;max-width:380px;">
                    <img src="<?php echo esc_url( (string) $tools_og['url'] ); ?>"
                         alt="<?php echo esc_attr( $active_cat_def ? (string) $active_cat_def['name'] . ' — Online Developer Tools' : 'HackersShikkhok Free Online Tools Center' ); ?>"
                         width="<?php echo (int) ( $tools_og['width'] ?? 1200 ); ?>"
                         height="<?php echo (int) ( $tools_og['height'] ?? 630 ); ?>"
                         decoding="async"
                         style="width:100%;height:auto;aspect-ratio:1200/630;border-radius:14px;object-fit:cover;display:block;border:1px solid var(--hs-border-line);" />
                </figure>
            <?php
                endif;
            endif;
            ?>

            <!-- Route Sub-Navigation -->
            <div style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:16px;">
                <a href="<?php echo esc_url( home_url( '/tools/' ) ); ?>"
                   class="<?php echo ( 'all' === $active_view && 'all' === $requested_cat ) ? 'hs-btn-pillar hs-btn-pillar--tools' : 'hs-btn-ghost'; ?>"
                   style="min-height:34px;padding:6px 12px;font-size:12px;">All Tools</a>
                <a href="<?php echo esc_url( home_url( '/tools/trending/' ) ); ?>"
                   class="<?php echo 'trending' === $active_view ? 'hs-btn-pillar hs-btn-pillar--tools' : 'hs-btn-ghost'; ?>"
                   style="min-height:34px;padding:6px 12px;font-size:12px;">🔥 Trending</a>
                <a href="<?php echo esc_url( home_url( '/tools/popular/' ) ); ?>"
                   class="<?php echo 'popular' === $active_view ? 'hs-btn-pillar hs-btn-pillar--tools' : 'hs-btn-ghost'; ?>"
                   style="min-height:34px;padding:6px 12px;font-size:12px;">⭐ Most Popular</a>
                <a href="<?php echo esc_url( home_url( '/tools/latest/' ) ); ?>"
                   class="<?php echo 'latest' === $active_view ? 'hs-btn-pillar hs-btn-pillar--tools' : 'hs-btn-ghost'; ?>"
                   style="min-height:34px;padding:6px 12px;font-size:12px;">✨ Latest</a>
            </div>

            <!-- Instant Search Input -->
            <div style="max-width:760px;position:relative;margin-bottom:14px;">
                <label for="hs-tool-live-search" style="position:absolute;left:-9999px;">Search verified tools</label>
                <input type="text" id="hs-tool-live-search"
                       value="<?php echo esc_attr( $initial_query ); ?>"
                       placeholder="Search <?php echo (int) $total_verified; ?> tools (e.g. txt file maker, json formatter, password, word counter, hash, subnet)..."
                       autocomplete="off"
                       style="width:100%;box-sizing:border-box;padding:13px 120px 13px 40px;border-radius:11px;background:var(--hs-bg-elevated);border:1px solid var(--hs-border-line);color:var(--hs-text-main);font-size:14px;font-family:var(--font-mono);outline:none;" />
                <span aria-hidden="true" style="position:absolute;left:14px;top:50%;transform:translateY(-50%);color:var(--hs-platform-tools);font-size:16px;pointer-events:none;">⌕</span>
                <span id="hs-tool-search-count" class="hs-tabular"
                      style="position:absolute;right:14px;top:50%;transform:translateY(-50%);font-size:12px;font-family:var(--font-mono);color:var(--hs-text-muted);font-weight:700;">
                    <?php echo count( $ssr_items ); ?> Tools
                </span>
            </div>

            <!-- Frequently / Recently Used Strip (localStorage backed) -->
            <div id="hs-recent-tools-bar" style="display:flex;flex-wrap:wrap;align-items:center;gap:10px;font-size:12px;margin-bottom:20px;">
                <span style="color:var(--hs-text-muted);font-weight:700;font-family:var(--font-mono);">Recent &amp; Quick Access:</span>
                <div id="hs-recent-tools-links" style="display:flex;flex-wrap:wrap;gap:12px;align-items:center;">
                    <a href="<?php echo esc_url( home_url( '/tools/text-to-file/' ) ); ?>" style="color:var(--hs-platform-tools);text-decoration:none;font-weight:700;">TXT File Maker</a>
                    <a href="<?php echo esc_url( home_url( '/tools/word-counter/' ) ); ?>" style="color:var(--hs-text-main);text-decoration:none;font-weight:600;">Word Counter</a>
                    <a href="<?php echo esc_url( home_url( '/tools/json-formatter/' ) ); ?>" style="color:var(--hs-text-main);text-decoration:none;font-weight:600;">JSON Formatter</a>
                    <a href="<?php echo esc_url( home_url( '/tools/password-generator/' ) ); ?>" style="color:var(--hs-text-main);text-decoration:none;font-weight:600;">Password Generator</a>
                </div>
            </div>

            <!-- 4 Highlight Value Stat Cards -->
            <div style="display:grid;grid-template-columns:repeat(auto-fit, minmax(min(100%, 210px), 1fr));gap:12px;">
                <div class="hs-surface-sub">
                    <div style="font-size:14.5px;font-weight:800;color:var(--hs-text-main);margin-bottom:3px;">Bangladesh's Largest</div>
                    <div style="font-size:12px;color:var(--hs-text-muted);">Free security &amp; productivity utility platform</div>
                </div>
                <div class="hs-surface-sub">
                    <div class="hs-tabular" style="font-size:14.5px;font-weight:800;color:var(--hs-platform-tools);margin-bottom:3px;"><?php echo (int) $total_verified; ?> Verified Tools</div>
                    <div style="font-size:12px;color:var(--hs-text-muted);">Zero broken clones across 6 categories</div>
                </div>
                <div class="hs-surface-sub">
                    <div style="font-size:14.5px;font-weight:800;color:var(--hs-text-main);margin-bottom:3px;">No Signup</div>
                    <div style="font-size:12px;color:var(--hs-text-muted);">Open any workspace and process immediately</div>
                </div>
                <div class="hs-surface-sub">
                    <div class="hs-tabular" style="font-size:14.5px;font-weight:800;color:var(--hs-text-main);margin-bottom:3px;">0ms Delay</div>
                    <div style="font-size:12px;color:var(--hs-text-muted);">Runs locally inside browser RAM</div>
                </div>
            </div>
        </section>

        <!-- 2. Most Used Tools Grid -->
        <?php if ( ! empty( $most_used_tools ) && 'all' === $requested_cat && 'all' === $active_view ) : ?>
            <section id="hs-most-used-section" style="margin-bottom:36px;">
                <?php
                if ( function_exists( 'hs_render_section_header' ) ) {
                    hs_render_section_header( 'Most Used Tools', 'High-demand daily utilities built for speed, zero-upload privacy, and instant downloads.', home_url( '/tools/popular/' ), 'View Popular →', 'tools' );
                }
                ?>
                <div class="hs-ds-grid--tools">
                    <?php foreach ( $most_used_tools as $mt ) : ?>
                        <a href="<?php echo esc_url( $mt['url'] ); ?>"
                           class="hs-card hs-card--compact" data-pillar="tools" style="text-decoration:none;">
                            <div class="hs-card__body">
                                <span class="hs-card__badge" style="color:var(--hs-platform-tools);background:var(--hs-platform-tools-soft);"><?php echo esc_html( $mt['cat'] ); ?></span>
                                <h3 class="hs-card__title" style="margin-top:6px;"><?php echo esc_html( $mt['name'] ); ?></h3>
                                <p class="hs-card__excerpt"><?php echo esc_html( $mt['desc'] ); ?></p>
                            </div>
                            <span style="font-size:12px;font-weight:800;color:var(--hs-platform-tools);">Open Tool &rarr;</span>
                        </a>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endif; ?>

        <!-- 3. Browse by Category (Clean /tools/category/{slug}/ links + instant filter) -->
        <section id="hs-categories-section" style="margin-bottom:36px;">
            <?php
            if ( function_exists( 'hs_render_section_header' ) ) {
                hs_render_section_header( 'Browse by Category', 'Select any suite to filter the live directory by engineering discipline.', '', '', 'tools' );
            }
            ?>
            <div class="hs-ds-grid--3">
                <?php foreach ( $suites as $slug => $cfg ) :
                    $cnt      = (int) ( $cat_counts[ $slug ] ?? 0 );
                    $cat_link = home_url( '/tools/category/' . rawurlencode( $slug ) . '/' );
                    ?>
                    <div class="hs-surface-card" style="display:flex;flex-direction:column;justify-content:space-between;gap:10px;padding:16px 18px;">
                        <div>
                            <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;margin-bottom:6px;">
                                <a href="<?php echo esc_url( $cat_link ); ?>" style="font-size:1rem;font-weight:800;color:var(--hs-text-main);text-decoration:none;">
                                    <?php echo esc_html( $cfg['icon'] . ' ' . $cfg['name'] ); ?>
                                </a>
                                <span class="hs-tabular" style="font-size:11.5px;font-family:var(--font-mono);color:var(--hs-platform-tools);font-weight:800;white-space:nowrap;"><?php echo $cnt; ?> Tools</span>
                            </div>
                            <p style="color:var(--hs-text-muted);font-size:12.5px;margin:0;line-height:1.5;"><?php echo esc_html( $cfg['desc'] ); ?></p>
                        </div>
                        <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;padding-top:8px;border-top:1px solid var(--hs-border-line);">
                            <a href="<?php echo esc_url( $cat_link ); ?>" aria-label="Browse <?php echo esc_attr( $cfg['name'] ); ?> category tools" style="font-size:12px;font-weight:700;color:var(--hs-platform-tools);text-decoration:none;">Category Page &rarr;</a>
                            <button type="button" onclick="HS_TOOL_RUNNER.selectCategoryAndScroll('<?php echo esc_attr( $slug ); ?>')"
                                    style="background:transparent;border:none;color:var(--hs-text-muted);font-size:12px;font-weight:700;cursor:pointer;padding:0;">
                                Quick Filter &darr;
                            </button>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>

        <!-- 4. Who Is This For? Interactive Audience Tabs -->
        <section class="hs-surface-card" style="padding:22px;margin-bottom:36px;">
            <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:14px;margin-bottom:16px;">
                <h2 style="font-size:1.25rem;font-weight:800;color:var(--hs-text-main);margin:0;">Who Is HackersShikkhok Tools For?</h2>
                <div role="tablist" aria-label="Target Audiences" style="display:flex;flex-wrap:wrap;gap:6px;padding:4px;background:var(--hs-bg-elevated);border:1px solid var(--hs-border-line);border-radius:10px;">
                    <button type="button" class="hs-aud-tab is-active" role="tab" aria-selected="true" data-aud="students" onclick="HS_TOOL_RUNNER.switchAudience('students', this)"
                            style="padding:7px 14px;font-size:12px;font-weight:700;border:none;border-radius:7px;cursor:pointer;background:var(--hs-platform-tools);color:#ffffff;white-space:nowrap;">Students</button>
                    <button type="button" class="hs-aud-tab" role="tab" aria-selected="false" data-aud="developers" onclick="HS_TOOL_RUNNER.switchAudience('developers', this)"
                            style="padding:7px 14px;font-size:12px;font-weight:700;border:none;border-radius:7px;cursor:pointer;background:transparent;color:var(--hs-text-muted);white-space:nowrap;">Developers</button>
                    <button type="button" class="hs-aud-tab" role="tab" aria-selected="false" data-aud="security" onclick="HS_TOOL_RUNNER.switchAudience('security', this)"
                            style="padding:7px 14px;font-size:12px;font-weight:700;border:none;border-radius:7px;cursor:pointer;background:transparent;color:var(--hs-text-muted);white-space:nowrap;">Security Analysts</button>
                    <button type="button" class="hs-aud-tab" role="tab" aria-selected="false" data-aud="creators" onclick="HS_TOOL_RUNNER.switchAudience('creators', this)"
                            style="padding:7px 14px;font-size:12px;font-weight:700;border:none;border-radius:7px;cursor:pointer;background:transparent;color:var(--hs-text-muted);white-space:nowrap;">Content Creators</button>
                </div>
            </div>

            <div id="hs-aud-panel-students" class="hs-aud-panel" style="display:grid;grid-template-columns:repeat(auto-fit, minmax(min(100%, 260px), 1fr));gap:16px;">
                <div>
                    <h3 style="color:var(--hs-platform-tools);font-size:1rem;font-weight:800;margin:0 0 6px;">Study Notes, Assignment Prep &amp; Exam Practice</h3>
                    <p style="color:var(--hs-text-muted);font-size:13px;margin:0;line-height:1.6;">Create instant .txt study sheets, check essay word counts, practice binary/subnet math, and build strong CS fundamentals directly from your phone or laptop.</p>
                </div>
                <div style="display:flex;flex-wrap:wrap;gap:8px;align-items:center;">
                    <a href="<?php echo esc_url( home_url( '/tools/text-to-file/' ) ); ?>" class="hs-btn-ghost" style="min-height:36px;padding:6px 12px;font-size:12px;">TXT File Maker &rarr;</a>
                    <a href="<?php echo esc_url( home_url( '/tools/word-counter/' ) ); ?>" class="hs-btn-ghost" style="min-height:36px;padding:6px 12px;font-size:12px;">Word Counter &rarr;</a>
                    <a href="<?php echo esc_url( home_url( '/tools/binary-to-text-converter/' ) ); ?>" class="hs-btn-ghost" style="min-height:36px;padding:6px 12px;font-size:12px;">Binary Converter &rarr;</a>
                </div>
            </div>

            <div id="hs-aud-panel-developers" class="hs-aud-panel" style="display:none;grid-template-columns:repeat(auto-fit, minmax(min(100%, 260px), 1fr));gap:16px;">
                <div>
                    <h3 style="color:var(--hs-platform-tools);font-size:1rem;font-weight:800;margin:0 0 6px;">APIs, Config Drafting &amp; Code Cleanup</h3>
                    <p style="color:var(--hs-text-muted);font-size:13px;margin:0;line-height:1.6;">Format nested JSON payloads, convert CSV to JSON, test Regex expressions, inspect JWT claims, and draft robots.txt or .env configs offline without telemetry.</p>
                </div>
                <div style="display:flex;flex-wrap:wrap;gap:8px;align-items:center;">
                    <a href="<?php echo esc_url( home_url( '/tools/json-formatter/' ) ); ?>" class="hs-btn-ghost" style="min-height:36px;padding:6px 12px;font-size:12px;">JSON Formatter &rarr;</a>
                    <a href="<?php echo esc_url( home_url( '/tools/regex-tester/' ) ); ?>" class="hs-btn-ghost" style="min-height:36px;padding:6px 12px;font-size:12px;">Regex Tester &rarr;</a>
                    <a href="<?php echo esc_url( home_url( '/tools/csv-json-converter/' ) ); ?>" class="hs-btn-ghost" style="min-height:36px;padding:6px 12px;font-size:12px;">CSV to JSON &rarr;</a>
                </div>
            </div>

            <div id="hs-aud-panel-security" class="hs-aud-panel" style="display:none;grid-template-columns:repeat(auto-fit, minmax(min(100%, 260px), 1fr));gap:16px;">
                <div>
                    <h3 style="color:var(--hs-platform-tools);font-size:1rem;font-weight:800;margin:0 0 6px;">Zero-Leak Cryptographic &amp; Header Diagnostics</h3>
                    <p style="color:var(--hs-text-muted);font-size:13px;margin:0;line-height:1.6;">Compute SHA-256/512 and HMAC signatures via WebCrypto, verify bcrypt/Argon2 patterns, build strict HSTS &amp; CORS policies, and calculate IPv4 CIDR ranges securely.</p>
                </div>
                <div style="display:flex;flex-wrap:wrap;gap:8px;align-items:center;">
                    <a href="<?php echo esc_url( home_url( '/tools/hash-generator/' ) ); ?>" class="hs-btn-ghost" style="min-height:36px;padding:6px 12px;font-size:12px;">Hash Generator &rarr;</a>
                    <a href="<?php echo esc_url( home_url( '/tools/jwt-inspector-tool/' ) ); ?>" class="hs-btn-ghost" style="min-height:36px;padding:6px 12px;font-size:12px;">JWT Inspector &rarr;</a>
                    <a href="<?php echo esc_url( home_url( '/tools/cidr-subnet-calculator/' ) ); ?>" class="hs-btn-ghost" style="min-height:36px;padding:6px 12px;font-size:12px;">CIDR Subnet Calc &rarr;</a>
                </div>
            </div>

            <div id="hs-aud-panel-creators" class="hs-aud-panel" style="display:none;grid-template-columns:repeat(auto-fit, minmax(min(100%, 260px), 1fr));gap:16px;">
                <div>
                    <h3 style="color:var(--hs-platform-tools);font-size:1rem;font-weight:800;margin:0 0 6px;">Publishing, SEO Metadata &amp; Clean Copy</h3>
                    <p style="color:var(--hs-text-muted);font-size:13px;margin:0;line-height:1.6;">Generate URL-friendly slugs, audit OpenGraph tags and WCAG contrast ratios, convert Markdown to clean HTML, and verify exact reading time in Bengali and English.</p>
                </div>
                <div style="display:flex;flex-wrap:wrap;gap:8px;align-items:center;">
                    <a href="<?php echo esc_url( home_url( '/tools/slug-generator/' ) ); ?>" class="hs-btn-ghost" style="min-height:36px;padding:6px 12px;font-size:12px;">Slug Generator &rarr;</a>
                    <a href="<?php echo esc_url( home_url( '/tools/markdown-to-html/' ) ); ?>" class="hs-btn-ghost" style="min-height:36px;padding:6px 12px;font-size:12px;">Markdown to HTML &rarr;</a>
                    <a href="<?php echo esc_url( home_url( '/tools/meta-tag-generator/' ) ); ?>" class="hs-btn-ghost" style="min-height:36px;padding:6px 12px;font-size:12px;">Meta Tag Builder &rarr;</a>
                </div>
            </div>
        </section>

        <!-- 5. Full Live-Filterable Verified Catalog -->
        <section id="hs-tools-catalog-section" style="margin-bottom:40px;">
            <?php
            if ( function_exists( 'hs_render_section_header' ) ) {
                hs_render_section_header( 'Complete Verified Tools Catalog', 'Filter by mode or discipline, launch directly into a full tool workspace, or open a Quick Run drawer.', '', '', 'tools' );
            }
            ?>

            <!-- Segmented Mode Controls -->
            <div style="display:flex;flex-wrap:wrap;gap:8px;margin-bottom:10px;">
                <button type="button" class="hs-filter-chip <?php echo 'all' === $initial_js_mode ? 'hs-filter-active' : ''; ?>" data-mode="all"
                        style="min-height:36px;padding:6px 14px;border-radius:8px;cursor:pointer;font-size:12px;font-weight:700;">
                    All Verified (<?php echo (int) $total_verified; ?>)
                </button>
                <button type="button" class="hs-filter-chip" data-mode="featured"
                        style="min-height:36px;padding:6px 14px;border-radius:8px;cursor:pointer;font-size:12px;font-weight:700;">
                    Featured
                </button>
                <button type="button" class="hs-filter-chip <?php echo 'popular' === $initial_js_mode ? 'hs-filter-active' : ''; ?>" data-mode="popular"
                        style="min-height:36px;padding:6px 14px;border-radius:8px;cursor:pointer;font-size:12px;font-weight:700;">
                    Popular / Trending
                </button>
                <button type="button" class="hs-filter-chip <?php echo 'latest' === $initial_js_mode ? 'hs-filter-active' : ''; ?>" data-mode="latest"
                        style="min-height:36px;padding:6px 14px;border-radius:8px;cursor:pointer;font-size:12px;font-weight:700;">
                    Latest Added
                </button>
                <button type="button" class="hs-filter-chip" data-mode="favorites"
                        style="min-height:36px;padding:6px 14px;border-radius:8px;cursor:pointer;font-size:12px;font-weight:700;">
                    My Favorites
                </button>
            </div>

            <!-- Segmented Category Filter Controls -->
            <div style="display:flex;flex-wrap:wrap;gap:8px;margin-bottom:20px;">
                <button type="button" class="hs-filter-chip hs-cat-chip <?php echo 'all' === $requested_cat ? 'hs-filter-active' : ''; ?>" data-cat="all"
                        style="min-height:36px;padding:6px 14px;border-radius:8px;cursor:pointer;font-size:12px;font-weight:700;">
                    All Categories (<?php echo (int) $total_verified; ?>)
                </button>
                <?php foreach ( $suites as $p_slug => $p_def ) :
                    $c_num = (int) ( $cat_counts[ $p_slug ] ?? 0 );
                    ?>
                    <button type="button" class="hs-filter-chip hs-cat-chip <?php echo $requested_cat === $p_slug ? 'hs-filter-active' : ''; ?>" data-cat="<?php echo esc_attr( $p_slug ); ?>"
                            style="min-height:36px;padding:6px 14px;border-radius:8px;cursor:pointer;font-size:12px;font-weight:700;">
                        <?php echo esc_html( $p_def['icon'] . ' ' . $p_def['name'] . ' (' . $c_num . ')' ); ?>
                    </button>
                <?php endforeach; ?>
            </div>

            <div id="hs-tools-cards-container" class="hs-ds-grid--tools">
                <?php foreach ( $initial_batch as $tool ) : ?>
                    <div class="hs-tool-box hs-card hs-card--standard" data-pillar="tools" data-tool-id="<?php echo esc_attr( $tool['id'] ); ?>">
                        <div class="hs-card__body">
                            <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;margin-bottom:6px;">
                                <span style="font-size:11px;font-family:var(--font-mono);color:var(--hs-text-muted);">
                                    <span style="color:var(--hs-platform-tools);font-weight:800;"><?php echo esc_html( $tool['cat'] ); ?></span>
                                    <span aria-hidden="true"> · </span>
                                    <span><?php echo esc_html( $tool['mode'] ); ?></span>
                                </span>
                                <button type="button" class="hs-tool-fav-btn" title="Bookmark Tool"
                                        onclick="HS_TOOL_RUNNER.toggleBookmark('<?php echo esc_attr( $tool['id'] ); ?>', '<?php echo esc_attr( $tool['name'] ); ?>', this)"
                                        style="background:transparent;border:none;cursor:pointer;font-size:16px;color:<?php echo $tool['saved'] ? 'var(--hs-platform-community)' : 'var(--hs-text-muted)'; ?>;">
                                    <?php echo $tool['saved'] ? '★' : '☆'; ?>
                                </button>
                            </div>
                            <h3 class="hs-card__title" style="display:flex;align-items:center;gap:8px;">
                                <?php
                                if ( class_exists( '\\HackersShikkhok\\Theme\\Modules\\Tools\\ToolSeoContentEngine' ) ) {
                                    echo \HackersShikkhok\Theme\Modules\Tools\ToolSeoContentEngine::get_tool_icon_svg( $tool, 20 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
                                }
                                ?>
                                <a href="<?php echo esc_url( $tool['url'] ); ?>"><?php echo esc_html( $tool['name'] ); ?></a>
                            </h3>
                            <p class="hs-card__excerpt"><?php echo esc_html( $tool['desc'] ); ?></p>
                        </div>

                        <div class="hs-card__meta" style="padding-top:10px;border-top:1px solid var(--hs-border-line);">
                            <a href="<?php echo esc_url( $tool['url'] ); ?>" aria-label="Open Workspace: <?php echo esc_attr( $tool['name'] ); ?>" style="color:var(--hs-platform-tools);font-size:12px;font-weight:800;text-decoration:none;white-space:nowrap;">
                                Open Workspace &rarr;
                            </a>
                            <button type="button"
                                    onclick="HS_TOOL_RUNNER.openTool('<?php echo esc_attr( $tool['id'] ); ?>', '<?php echo esc_attr( addslashes( $tool['name'] ) ); ?>', '<?php echo esc_attr( addslashes( $tool['desc'] ) ); ?>')"
                                    class="hs-btn-ghost"
                                    style="min-height:32px;padding:4px 10px;font-size:11.5px;white-space:nowrap;">
                                Quick Run
                            </button>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <div id="hs-tools-pagination-bar" style="text-align:center;margin-top:24px;">
                <button type="button" id="hs-load-more-tools-btn" onclick="HS_TOOL_RUNNER.loadMore()"
                        class="hs-btn-ghost"
                        style="min-height:44px;padding:10px 24px;border-color:var(--hs-platform-tools);color:var(--hs-platform-tools);<?php echo count( $ssr_items ) <= count( $initial_batch ) ? 'display:none;' : ''; ?>">
                    Load More Tools (Showing <span id="hs-showing-count" class="hs-tabular"><?php echo count( $initial_batch ); ?></span> of <span id="hs-filtered-total" class="hs-tabular"><?php echo count( $ssr_items ); ?></span>)
                </button>
            </div>
        </section>

        <?php
        if ( class_exists( AdSenseAutomationEngine::class ) ) {
            AdSenseAutomationEngine::render_ad_slot_guarded( 'archive_footer' );
        }
        ?>

        <!-- 6. Why Users Choose HackersShikkhok + Expandable SEO Summary -->
        <section class="hs-surface-card" style="padding:24px;margin-bottom:32px;">
            <h2 style="font-size:1.25rem;font-weight:800;color:var(--hs-text-main);margin:0 0 14px;">Why Users Choose HackersShikkhok Tools</h2>
            <div style="display:grid;grid-template-columns:repeat(auto-fit, minmax(min(100%, 230px), 1fr));gap:12px;margin-bottom:16px;">
                <div class="hs-surface-sub">
                    <h3 style="color:var(--hs-platform-tools);font-size:14px;font-weight:800;margin:0 0 5px;">Browser-Only Privacy</h3>
                    <p style="color:var(--hs-text-muted);font-size:12px;margin:0;line-height:1.55;">Sensitive notes, tokens, JSON schemas, and passwords stay exclusively inside your local browser memory.</p>
                </div>
                <div class="hs-surface-sub">
                    <h3 style="color:var(--hs-platform-tools);font-size:14px;font-weight:800;margin:0 0 5px;">Lightweight for Any Network</h3>
                    <p style="color:var(--hs-text-muted);font-size:12px;margin:0;line-height:1.55;">Built with minimal payload weight so tools launch instantly across Bangladesh mobile data and fiber links.</p>
                </div>
                <div class="hs-surface-sub">
                    <h3 style="color:var(--hs-platform-tools);font-size:14px;font-weight:800;margin:0 0 5px;">Full UTF-8 &amp; Bengali Ready</h3>
                    <p style="color:var(--hs-text-muted);font-size:12px;margin:0;line-height:1.55;">Download plain .txt files, calculate word metrics, and convert encodings with zero Unicode character corruption.</p>
                </div>
                <div class="hs-surface-sub">
                    <h3 style="color:var(--hs-platform-tools);font-size:14px;font-weight:800;margin:0 0 5px;">Dedicated Guides &amp; Examples</h3>
                    <p style="color:var(--hs-text-muted);font-size:12px;margin:0;line-height:1.55;">Every tool page ships with real sample inputs, technical specifications, architecture notes, and FAQs.</p>
                </div>
            </div>

            <div style="border-top:1px solid var(--hs-border-line);padding-top:14px;">
                <p style="color:var(--hs-text-muted);font-size:13px;margin:0;line-height:1.7;">
                    HackersShikkhok Tools brings together <?php echo (int) $total_verified; ?> audited browser-native and REST utilities under one fast, distraction-free platform tailored for Bangladesh and the global developer community.
                    <span id="hs-hub-seo-more" style="display:none;"> Whether you need an instant in-browser TXT File Maker (Blob API + UTF-8 download), a cryptographic SHA/HMAC digest calculator, JSON schema validator, IPv4 CIDR subnet planner, WCAG contrast analyzer, or Markdown-to-HTML converter, every workspace loads immediately without signups or upload limits. Every listed utility links cleanly to its dedicated canonical workspace at /tools/{slug}/ and pairs practical execution with transparent engineering documentation.</span>
                </p>
                <button type="button" id="hs-hub-readmore-btn" onclick="HS_TOOL_RUNNER.toggleSeoReadMore(this)"
                        style="margin-top:8px;background:transparent;border:none;color:var(--hs-platform-tools);font-size:13px;font-weight:800;cursor:pointer;padding:0;">
                    Read more &rarr;
                </button>
            </div>
        </section>

        <!-- 7. You Might Need These Tools Spotlight -->
        <?php if ( ! empty( $spotlight_tools ) ) : ?>
            <section style="margin-bottom:32px;">
                <h2 style="font-size:1.2rem;font-weight:800;color:var(--hs-text-main);margin:0 0 12px;">You Might Need These Tools</h2>
                <div style="display:grid;grid-template-columns:repeat(auto-fit, minmax(min(100%, 230px), 1fr));gap:12px;">
                    <?php foreach ( $spotlight_tools as $st ) : ?>
                        <a href="<?php echo esc_url( $st['url'] ); ?>"
                           class="hs-surface-card" style="padding:14px 16px;text-decoration:none;display:flex;justify-content:space-between;align-items:center;gap:10px;">
                            <div>
                                <div style="color:var(--hs-text-main);font-weight:700;font-size:14px;"><?php echo esc_html( $st['name'] ); ?></div>
                                <div style="color:var(--hs-text-muted);font-size:11px;font-family:var(--font-mono);"><?php echo esc_html( $st['cat'] ); ?></div>
                            </div>
                            <span style="color:var(--hs-platform-tools);font-weight:800;font-size:14px;">&rarr;</span>
                        </a>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endif; ?>

        <!-- 8. Hub FAQ Accordion -->
        <section class="hs-surface-card" style="padding:22px;">
            <h2 style="font-size:1.25rem;font-weight:800;color:var(--hs-text-main);margin:0 0 14px;">Frequently Asked Questions</h2>
            <div style="display:grid;gap:10px;">
                <?php foreach ( $hub_faqs as $fq ) : ?>
                    <details class="hs-accordion">
                        <summary><?php echo esc_html( $fq['q'] ); ?></summary>
                        <p style="color:var(--hs-text-muted);font-size:13px;margin:10px 0 0;line-height:1.6;"><?php echo esc_html( $fq['a'] ); ?></p>
                    </details>
                <?php endforeach; ?>
            </div>
        </section>

    </div>
</div>

<!-- Quick Run Modal -->
<div id="hs-tool-modal-overlay" class="hs-modal-overlay" style="display:none;" onclick="HS_TOOL_RUNNER.closeModal()"></div>
<div id="hs-tool-modal" class="hs-tool-modal" style="display:none;" role="dialog" aria-modal="true" aria-labelledby="hs-modal-tool-title">
    <div class="hs-modal-header">
        <div class="hs-modal-title-wrap">
            <div>
                <h3 id="hs-modal-tool-title" class="hs-modal-title">Tool Workspace</h3>
                <p id="hs-modal-tool-desc" class="hs-modal-desc"></p>
            </div>
        </div>
        <button type="button" class="hs-modal-close-btn" onclick="HS_TOOL_RUNNER.closeModal()">✕</button>
    </div>

    <div style="display:flex;gap:8px;padding:10px 20px;background:var(--hs-bg-elevated);border-bottom:1px solid var(--hs-border-line);flex-wrap:wrap;align-items:center;">
        <span style="font-size:12px;font-weight:700;color:var(--hs-platform-tools);">Quick Runner</span>
        <a id="hs-modal-fullpage-link" href="#" style="margin-left:auto;font-size:12px;font-weight:700;text-decoration:none;color:var(--hs-platform-tools);">Open Dedicated Tool Page &#8599;</a>
    </div>

    <div class="hs-modal-body">
        <div class="hs-modal-group">
            <div class="hs-group-header">
                <label for="hs-tool-input-area" class="hs-group-label">Input Data / Payload:</label>
                <div class="hs-group-actions">
                    <button type="button" class="hs-mini-btn" onclick="HS_TOOL_RUNNER.loadSample()">Sample Data</button>
                    <button type="button" class="hs-mini-btn" onclick="HS_TOOL_RUNNER.clearInput()">Clear</button>
                </div>
            </div>
            <textarea id="hs-tool-input-area" class="hs-modal-textarea" rows="5" placeholder="Paste or type text, JSON, code, or payload here..."></textarea>
        </div>

        <div class="hs-modal-actions-bar">
            <button type="button" id="hs-tool-execute-btn" class="hs-btn-pillar hs-btn-pillar--tools" onclick="HS_TOOL_RUNNER.executeCurrent()">
                Process Input
            </button>
            <span id="hs-tool-status-badge" class="hs-status-ready">Ready</span>
        </div>

        <div class="hs-modal-group">
            <div class="hs-group-header">
                <label for="hs-tool-output-area" class="hs-group-label">Computed Result / Output:</label>
                <div class="hs-group-actions">
                    <button type="button" class="hs-mini-btn" onclick="HS_TOOL_RUNNER.copyOutput()">Copy</button>
                    <button type="button" class="hs-mini-btn" onclick="HS_TOOL_RUNNER.downloadOutput()">Download .txt</button>
                </div>
            </div>
            <textarea id="hs-tool-output-area" class="hs-modal-textarea hs-output-area" rows="6" readonly placeholder="Output will appear here immediately..."></textarea>
        </div>
    </div>
</div>

<!-- Submit Tool Modal -->
<div id="hs-submit-tool-modal" style="display:none;position:fixed;inset:0;z-index:9999;background:rgba(8,13,23,0.75);align-items:center;justify-content:center;padding:16px;">
    <div class="hs-surface-card" style="max-width:560px;width:100%;padding:24px;">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:16px;">
            <h3 style="margin:0;color:var(--hs-text-main);font-size:1.2rem;">Submit a Developer or Security Tool</h3>
            <button type="button" onclick="HS_TOOL_RUNNER.closeSubmitModal()" style="background:transparent;border:none;color:var(--hs-text-muted);font-size:18px;cursor:pointer;">✕</button>
        </div>
        <?php if ( ! $is_logged_in ) : ?>
            <p style="color:var(--hs-text-muted);font-size:14px;">Please sign in to submit a community tool for review.</p>
            <a href="<?php echo esc_url( wp_login_url( home_url( '/tools/?action=submit' ) ) ); ?>" class="hs-btn-pillar hs-btn-pillar--tools">Sign In to Submit &rarr;</a>
        <?php else : ?>
            <form onsubmit="return HS_TOOL_RUNNER.submitNewTool(event)" style="display:flex;flex-direction:column;gap:12px;">
                <input type="text" id="hs-sub-name" required placeholder="Tool Name (e.g. JWT Signature Inspector)" style="padding:11px 14px;background:var(--hs-bg-elevated);border:1px solid var(--hs-border-line);color:var(--hs-text-main);border-radius:10px;" />
                <input type="url" id="hs-sub-url" placeholder="Reference / Repository / Live URL (optional)" style="padding:11px 14px;background:var(--hs-bg-elevated);border:1px solid var(--hs-border-line);color:var(--hs-text-main);border-radius:10px;" />
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;">
                    <select id="hs-sub-cat" style="padding:11px;background:var(--hs-bg-elevated);border:1px solid var(--hs-border-line);color:var(--hs-text-main);border-radius:10px;">
                        <?php foreach ( $suites as $s_def ) : ?>
                            <option value="<?php echo esc_attr( $s_def['name'] ); ?>"><?php echo esc_html( $s_def['name'] ); ?></option>
                        <?php endforeach; ?>
                    </select>
                    <select id="hs-sub-pricing" style="padding:11px;background:var(--hs-bg-elevated);border:1px solid var(--hs-border-line);color:var(--hs-text-main);border-radius:10px;">
                        <option value="free">Free / Open Source</option>
                        <option value="freemium">Freemium</option>
                        <option value="paid">Commercial</option>
                    </select>
                </div>
                <textarea id="hs-sub-desc" rows="4" required placeholder="Describe what this tool does and how developers use it..." style="padding:11px 14px;background:var(--hs-bg-elevated);border:1px solid var(--hs-border-line);color:var(--hs-text-main);border-radius:10px;"></textarea>
                <button type="submit" class="hs-btn-pillar hs-btn-pillar--tools">Submit for Moderation Review</button>
            </form>
        <?php endif; ?>
    </div>
</div>

<script>
window.HS_TOOLS_CATALOG = <?php echo wp_json_encode( $catalog_items ); ?>;
</script>
<script src="<?php echo esc_url( HS_THEME_URI . '/assets/js/hs-verified-tools-runtime.js?ver=' . HS_THEME_VERSION ); ?>" defer></script>
<script>
window.HS_TOOL_RUNNER = {
    restBase: <?php echo wp_json_encode( $rest_base ); ?>,
    nonce: <?php echo wp_json_encode( $rest_nonce ); ?>,
    isLoggedIn: <?php echo $is_logged_in ? 'true' : 'false'; ?>,
    loginUrl: <?php echo wp_json_encode( $login_url ); ?>,
    toolsBaseUrl: <?php echo wp_json_encode( trailingslashit( home_url( '/tools/' ) ) ); ?>,
    currentToolId: '',
    currentToolName: '',
    filteredTools: Array.isArray(window.HS_TOOLS_CATALOG) ? window.HS_TOOLS_CATALOG : [],
    pageSize: 24,
    renderedCount: 24,
    activeMode: <?php echo wp_json_encode( $initial_js_mode ); ?>,
    activeCat: <?php echo wp_json_encode( '' !== $requested_cat ? $requested_cat : 'all' ); ?>,
    searchQuery: <?php echo wp_json_encode( $initial_query ); ?>,

    toast: function(msg, isErr) {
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
        clearTimeout(this._toastTimer);
        this._toastTimer = setTimeout(() => { el.style.display = 'none'; }, 3500);
    },

    escapeHtml: function(str) {
        return String(str || '').replace(/[&<>"']/g, s => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[s]));
    },

    cleanToolUrl: function(id) {
        return this.toolsBaseUrl + encodeURIComponent(id) + '/';
    },

    toggleSeoReadMore: function(btn) {
        const more = document.getElementById('hs-hub-seo-more');
        if (!more) return;
        const expanded = more.style.display !== 'none';
        more.style.display = expanded ? 'none' : 'inline';
        btn.textContent = expanded ? 'Read more →' : 'Show less ↑';
    },

    switchAudience: function(audKey, btn) {
        document.querySelectorAll('.hs-aud-tab').forEach(function(b) {
            b.style.background = 'transparent';
            b.style.color = 'var(--hs-text-muted)';
            b.setAttribute('aria-selected', 'false');
        });
        if (btn) {
            btn.style.background = 'var(--hs-platform-tools)';
            btn.style.color = '#ffffff';
            btn.setAttribute('aria-selected', 'true');
        }
        document.querySelectorAll('.hs-aud-panel').forEach(function(p) {
            p.style.display = 'none';
        });
        const active = document.getElementById('hs-aud-panel-' + audKey);
        if (active) active.style.display = 'grid';
    },

    selectCategoryAndScroll: function(catSlug) {
        this.activeCat = catSlug || 'all';
        document.querySelectorAll('.hs-cat-chip').forEach(b => {
            if ((b.getAttribute('data-cat') || '') === this.activeCat) {
                b.classList.add('hs-filter-active');
            } else {
                b.classList.remove('hs-filter-active');
            }
        });
        this.applyFilters();
        const target = document.getElementById('hs-tools-catalog-section');
        if (target) target.scrollIntoView({ behavior: 'smooth', block: 'start' });
    },

    applyFilters: function() {
        const all = Array.isArray(window.HS_TOOLS_CATALOG) ? window.HS_TOOLS_CATALOG : [];
        const q = this.searchQuery.toLowerCase();
        const cat = (this.activeCat || 'all').toLowerCase();
        const mode = this.activeMode;

        let list = all.filter(t => {
            if (mode === 'featured' && !t.featured) return false;
            if (mode === 'favorites' && !t.saved) return false;
            if (cat !== 'all' && t.pillar !== cat && !(t.cat || '').toLowerCase().includes(cat)) return false;
            if (q && !(t.name + ' ' + t.cat + ' ' + t.desc + ' ' + t.id).toLowerCase().includes(q)) return false;
            return true;
        });

        if (mode === 'popular') {
            list = list.slice().sort((a, b) => (b.popular + b.revCount * 5) - (a.popular + a.revCount * 5));
        } else if (mode === 'latest') {
            list = list.slice().reverse();
        }

        this.filteredTools = list;
        this.renderedCount = Math.min(this.pageSize, list.length);
        this.renderGrid();
    },

    renderGrid: function() {
        const grid = document.getElementById('hs-tools-cards-container');
        if (!grid) return;
        const slice = this.filteredTools.slice(0, this.renderedCount);
        if (slice.length === 0) {
            grid.innerHTML = '<div class="hs-surface-card" style="grid-column:1/-1;padding:32px;text-align:center;color:var(--hs-text-muted);">No matching verified tools found. Try clearing your filter or search query.</div>';
        } else {
            grid.innerHTML = slice.map(t => {
                const safeId = this.escapeHtml(t.id);
                const safeName = this.escapeHtml(t.name);
                const safeDesc = this.escapeHtml(t.desc);
                const safeUrl = this.escapeHtml(t.url || this.cleanToolUrl(t.id));
                const jsName = String(t.name || '').replace(/\\/g, '\\\\').replace(/'/g, "\\'");
                const jsDesc = String(t.desc || '').replace(/\\/g, '\\\\').replace(/'/g, "\\'");
                return `<div class="hs-tool-box hs-card hs-card--standard" data-pillar="tools" data-tool-id="${safeId}">
                    <div class="hs-card__body">
                        <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;margin-bottom:6px;">
                            <span style="font-size:11px;font-family:var(--font-mono);color:var(--hs-text-muted);">
                                <span style="color:var(--hs-platform-tools);font-weight:800;">${this.escapeHtml(t.cat)}</span>
                                <span aria-hidden="true"> · </span>
                                <span>${this.escapeHtml(t.mode || 'Browser RAM')}</span>
                            </span>
                            <button type="button" class="hs-tool-fav-btn" title="Bookmark Tool" onclick="HS_TOOL_RUNNER.toggleBookmark('${safeId}', '${jsName}', this)" style="background:transparent;border:none;cursor:pointer;font-size:16px;color:${t.saved ? 'var(--hs-platform-community)' : 'var(--hs-text-muted)'};">${t.saved ? '★' : '☆'}</button>
                        </div>
                        <h3 class="hs-card__title">
                            <a href="${safeUrl}">${safeName}</a>
                        </h3>
                        <p class="hs-card__excerpt">${safeDesc}</p>
                    </div>
                    <div class="hs-card__meta" style="padding-top:10px;border-top:1px solid var(--hs-border-line);">
                        <a href="${safeUrl}" aria-label="Open Workspace: ${safeName}" style="color:var(--hs-platform-tools);font-size:12px;font-weight:800;text-decoration:none;white-space:nowrap;">Open Workspace &rarr;</a>
                        <button type="button" onclick="HS_TOOL_RUNNER.openTool('${safeId}', '${jsName}', '${jsDesc}')" class="hs-btn-ghost" style="min-height:32px;padding:4px 10px;font-size:11.5px;white-space:nowrap;">Quick Run</button>
                    </div>
                </div>`;
            }).join('');
        }

        const countBadge = document.getElementById('hs-tool-search-count');
        const showingEl  = document.getElementById('hs-showing-count');
        const totalEl    = document.getElementById('hs-filtered-total');
        const moreBtn    = document.getElementById('hs-load-more-tools-btn');
        if (countBadge) countBadge.textContent = this.filteredTools.length + ' Tools';
        if (showingEl) showingEl.textContent = slice.length;
        if (totalEl) totalEl.textContent = this.filteredTools.length;
        if (moreBtn) moreBtn.style.display = (this.renderedCount < this.filteredTools.length) ? 'inline-flex' : 'none';
    },

    loadMore: function() {
        this.renderedCount = Math.min(this.filteredTools.length, this.renderedCount + 24);
        this.renderGrid();
    },

    toggleBookmark: function(toolId, toolName, btnEl) {
        if (!this.isLoggedIn) { this.toast('Sign in to bookmark tools.', true); return; }
        fetch(this.restBase + '/library/bookmarks/toggle', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': this.nonce },
            body: JSON.stringify({
                item_id: 'tool_' + toolId,
                item_type: 'tool',
                title: toolName,
                url: this.cleanToolUrl(toolId)
            })
        })
        .then(r => r.json())
        .then(d => {
            if (d.success) {
                const saved = !!d.is_bookmarked;
                if (Array.isArray(window.HS_TOOLS_CATALOG)) {
                    const found = window.HS_TOOLS_CATALOG.find(x => x.id === toolId);
                    if (found) found.saved = saved;
                }
                if (btnEl) {
                    btnEl.textContent = saved ? '★' : '☆';
                    btnEl.style.color = saved ? 'var(--hs-platform-community)' : 'var(--hs-text-muted)';
                }
                this.toast(saved ? 'Tool saved to Bookmarks.' : 'Removed from Bookmarks.');
            }
        })
        .catch(() => this.toast('Network error updating bookmark.', true));
    },

    openSubmitModal: function() { const m = document.getElementById('hs-submit-tool-modal'); if (m) m.style.display = 'flex'; },
    closeSubmitModal: function() { const m = document.getElementById('hs-submit-tool-modal'); if (m) m.style.display = 'none'; },
    submitNewTool: function(e) {
        e.preventDefault();
        fetch(this.restBase + '/tools/submit', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': this.nonce },
            body: JSON.stringify({
                tool_name: document.getElementById('hs-sub-name').value.trim(),
                tool_url: document.getElementById('hs-sub-url').value.trim(),
                category: document.getElementById('hs-sub-cat').value,
                pricing: document.getElementById('hs-sub-pricing').value,
                description: document.getElementById('hs-sub-desc').value.trim()
            })
        })
        .then(r => r.json())
        .then(d => {
            this.toast(d.message || 'Submitted.', !d.success);
            if (d.success) { this.closeSubmitModal(); e.target.reset(); }
        })
        .catch(() => this.toast('Submission failed.', true));
        return false;
    },

    openTool: function(id, name, desc) {
        this.currentToolId = id;
        this.currentToolName = name;
        document.getElementById('hs-modal-tool-title').textContent = name;
        document.getElementById('hs-modal-tool-desc').textContent = desc;
        document.getElementById('hs-tool-input-area').value = '';
        document.getElementById('hs-tool-output-area').value = '';
        document.getElementById('hs-tool-status-badge').textContent = 'Ready';
        const fullLink = document.getElementById('hs-modal-fullpage-link');
        if (fullLink) fullLink.href = this.cleanToolUrl(id);
        document.getElementById('hs-tool-modal-overlay').style.display = 'block';
        document.getElementById('hs-tool-modal').style.display = 'flex';
        document.body.style.overflow = 'hidden';
    },
    closeModal: function() {
        document.getElementById('hs-tool-modal-overlay').style.display = 'none';
        document.getElementById('hs-tool-modal').style.display = 'none';
        document.body.style.overflow = '';
    },
    clearInput: function() {
        document.getElementById('hs-tool-input-area').value = '';
        document.getElementById('hs-tool-output-area').value = '';
    },
    loadSample: function() {
        const id = String(this.currentToolId || '').toLowerCase();
        const el = document.getElementById('hs-tool-input-area');
        if (!el) return;
        if (id === 'text-to-file') el.value = '# Security Checklist\nEnvironment: production\nUTF-8: enabled';
        else if (id === 'password-generator') el.value = '18';
        else if (id.includes('json')) el.value = '{\n  "platform": "HackersShikkhok",\n  "mode": "verified"\n}';
        else if (id.includes('jwt')) el.value = 'eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9.eyJzdWIiOiIxMDQ2MiIsIm5hbWUiOiJIYWNrZXJzU2hpa2tob2sifQ.demo';
        else if (id.includes('cidr') || id.includes('ipv4')) el.value = '192.168.10.0/24';
        else if (id.includes('html')) el.value = '<div class="hs-box"><p>HackersShikkhok</p></div>';
        else el.value = 'HackersShikkhok Defensive Security & Engineering Suite';
    },
    executeCurrent: async function() {
        const input = document.getElementById('hs-tool-input-area').value;
        const output = document.getElementById('hs-tool-output-area');
        const badge = document.getElementById('hs-tool-status-badge');
        badge.textContent = 'Processing...';
        const res = await window.HS_VERIFIED_TOOLS_RUNTIME.execute(this.currentToolId, input, this.restBase, this.nonce);
        output.value = res.output;
        badge.textContent = (res.success ? 'Done · ' : 'Notice · ') + res.mode;
    },
    copyOutput: function() {
        const out = document.getElementById('hs-tool-output-area');
        if (!out || !out.value) return;
        navigator.clipboard.writeText(out.value).then(() => this.toast('Copied output to clipboard.'));
    },
    downloadOutput: function() {
        const out = document.getElementById('hs-tool-output-area');
        if (!out || !out.value) return;
        const blob = new Blob([out.value], { type: 'text/plain;charset=utf-8' });
        const url = URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url; a.download = (this.currentToolId || 'result') + '-output.txt';
        document.body.appendChild(a); a.click(); document.body.removeChild(a);
        URL.revokeObjectURL(url);
    }
};

document.addEventListener('DOMContentLoaded', function() {
    try {
        const raw = JSON.parse(localStorage.getItem('hs_recent_tools') || '[]');
        if (Array.isArray(raw) && raw.length > 0) {
            const container = document.getElementById('hs-recent-tools-links');
            if (container) {
                container.innerHTML = raw.slice(0, 5).map(item =>
                    `<a href="${HS_TOOL_RUNNER.escapeHtml(item.url || HS_TOOL_RUNNER.cleanToolUrl(item.id))}" style="color:var(--hs-platform-tools);text-decoration:none;font-weight:700;">${HS_TOOL_RUNNER.escapeHtml(item.name || item.id)}</a>`
                ).join('<span style="color:var(--hs-border-line);">·</span>');
            }
        }
    } catch (e) {}

    if ((HS_TOOL_RUNNER.activeCat && HS_TOOL_RUNNER.activeCat !== 'all') || HS_TOOL_RUNNER.searchQuery || (HS_TOOL_RUNNER.activeMode && HS_TOOL_RUNNER.activeMode !== 'all')) {
        HS_TOOL_RUNNER.applyFilters();
        if (HS_TOOL_RUNNER.searchQuery) {
            const catalogEl = document.getElementById('hs-tools-catalog-section');
            if (catalogEl) catalogEl.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
    }

    const searchInput = document.getElementById('hs-tool-live-search');
    if (searchInput) {
        let timer;
        searchInput.addEventListener('input', function() {
            clearTimeout(timer);
            timer = setTimeout(() => {
                HS_TOOL_RUNNER.searchQuery = searchInput.value.trim();
                HS_TOOL_RUNNER.applyFilters();
            }, 120);
        });
    }

    document.querySelectorAll('.hs-filter-chip[data-mode]').forEach(btn => {
        btn.addEventListener('click', function() {
            document.querySelectorAll('.hs-filter-chip[data-mode]').forEach(b => b.classList.remove('hs-filter-active'));
            btn.classList.add('hs-filter-active');
            HS_TOOL_RUNNER.activeMode = btn.getAttribute('data-mode') || 'all';
            HS_TOOL_RUNNER.applyFilters();
        });
    });

    document.querySelectorAll('.hs-cat-chip').forEach(btn => {
        btn.addEventListener('click', function() {
            document.querySelectorAll('.hs-cat-chip').forEach(b => b.classList.remove('hs-filter-active'));
            btn.classList.add('hs-filter-active');
            HS_TOOL_RUNNER.activeCat = btn.getAttribute('data-cat') || 'all';
            HS_TOOL_RUNNER.applyFilters();
        });
    });

    <?php if ( 'submit' === $action_param ) : ?>
    HS_TOOL_RUNNER.openSubmitModal();
    <?php endif; ?>
});
</script>
