<?php
/**
 * Master Context-Aware Cyber Sidebar Template - HackersShikkhok
 * Brand: HackersShikkhok (https://hackersshikkhok.com)
 * Respects Light/Dark Auto tokens & routes faculty links cleanly to /courses/faculty/{slug}/.
 */
declare(strict_types=1);

$sidebar_tools = array();
if ( hs_is_module_enabled( 'mod_tools_engine' ) && class_exists( '\HackersShikkhok\Theme\Modules\Tools\UniversalToolRegistry' ) ) {
    $sidebar_tools = hs_cache_remember(
        'sidebar_featured_tools_6',
        static fn(): array => array_slice( \HackersShikkhok\Theme\Modules\Tools\UniversalToolRegistry::get_verified_tools(), 0, 6 ),
        3600
    );
}

$faculties = array(
    array( 'slug' => 'cyber-defense',       'icon' => '🛡️', 'name' => 'Cybersecurity & Ethical Hacking' ),
    array( 'slug' => 'fullstack-wordpress',  'icon' => '💻', 'name' => 'WordPress & Full-Stack Web' ),
    array( 'slug' => 'python-automation',    'icon' => '⚡', 'name' => 'Python, Linux & DevSecOps' ),
    array( 'slug' => 'ai-systems',           'icon' => '🤖', 'name' => 'Applied AI & Prompt Safety' ),
    array( 'slug' => 'network-defense',      'icon' => '📡', 'name' => 'Networking, OSINT & Hardware' ),
    array( 'slug' => 'cloud-sec',            'icon' => '☁️', 'name' => 'Cloud Security & Hardening' ),
);

$is_qa_ctx    = is_singular( 'hs_question' ) || is_post_type_archive( 'hs_question' );
$is_tools_ctx = is_singular( 'tools' ) || is_post_type_archive( 'tools' ) || '' !== (string) get_query_var( 'hs_tool' );
?>
<aside class="hs-site-sidebar" aria-label="Platform Sidebar">

    <!-- Quick Search -->
    <div class="hs-sidebar-widget hs-cyber-card">
        <h3 class="hs-widget-title">🔍 Quick Search</h3>
        <form role="search" method="get" class="hs-sidebar-search-form" action="<?php echo esc_url( home_url( '/' ) ); ?>">
            <div class="hs-search-input-group">
                <input type="search" name="s" class="hs-sidebar-search-input" placeholder="Search tutorials, tools, Q&amp;A..." value="<?php echo esc_attr( get_search_query() ); ?>" />
                <button type="submit" class="hs-btn-pillar" style="min-height:38px;padding:6px 14px;">Go</button>
            </div>
        </form>
    </div>

    <?php if ( $is_qa_ctx ) : ?>
        <div class="hs-sidebar-widget hs-cyber-card" style="border-left:3px solid var(--hs-platform-community);">
            <h3 class="hs-widget-title">💬 Community Forum Actions</h3>
            <p style="font-size:12.5px;color:var(--hs-text-muted);margin:0 0 12px;line-height:1.5;">Have a defensive security, Linux, or coding question? Get peer-verified answers.</p>
            <a href="<?php echo esc_url( home_url( '/forum/?action=ask' ) ); ?>" class="hs-btn-pillar hs-btn-pillar--community" style="width:100%;box-sizing:border-box;">Ask a Question &rarr;</a>
        </div>
    <?php endif; ?>

    <!-- Academy Faculties (Fixed to /courses/faculty/{slug}/) -->
    <div class="hs-sidebar-widget hs-cyber-card">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px;">
            <h3 class="hs-widget-title" style="margin-bottom:0;border:none;padding:0;">🎓 Academy Faculties</h3>
            <a href="<?php echo esc_url( home_url( '/courses/' ) ); ?>" class="hs-card__cta">All &rarr;</a>
        </div>
        <ul class="hs-sidebar-faculties-list">
            <?php foreach ( $faculties as $fac ) : ?>
                <li>
                    <a href="<?php echo esc_url( home_url( '/courses/faculty/' . rawurlencode( $fac['slug'] ) . '/' ) ); ?>">
                        <span class="hs-fac-icon"><?php echo esc_html( $fac['icon'] ); ?></span>
                        <span class="hs-fac-title"><?php echo esc_html( $fac['name'] ); ?></span>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
    </div>

    <!-- Verified Tools Quick Access -->
    <?php if ( ! empty( $sidebar_tools ) ) : ?>
        <div class="hs-sidebar-widget hs-cyber-card">
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px;">
                <h3 class="hs-widget-title" style="margin-bottom:0;border:none;padding:0;">⚡ Popular Tools</h3>
                <a href="<?php echo esc_url( home_url( '/tools/' ) ); ?>" class="hs-card__cta" style="color:var(--hs-platform-tools);">All Tools &rarr;</a>
            </div>
            <ul class="hs-sidebar-tools-list">
                <?php foreach ( $sidebar_tools as $t ) :
                    $tid = (string) ( $t['id'] ?? ( $t['tool_id'] ?? '' ) );
                ?>
                    <li>
                        <a href="<?php echo esc_url( home_url( '/tools/' . rawurlencode( $tid ) . '/' ) ); ?>">
                            <span class="hs-tool-bullet">⚡</span>
                            <span class="hs-tool-name"><?php echo esc_html( (string) ( $t['name'] ?? 'Developer Tool' ) ); ?></span>
                            <span class="hs-tool-tag"><?php echo esc_html( (string) ( $t['category'] ?? 'Tool' ) ); ?></span>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <!-- Academy Promo Card -->
    <div class="hs-sidebar-widget hs-cyber-card" style="border-left:3px solid var(--hs-platform-academy);">
        <span class="hs-portal-kicker hs-portal-kicker--academy" style="margin-bottom:8px;">CYBER ACADEMY</span>
        <h4 style="margin:6px 0;font-size:15px;font-weight:800;color:var(--hs-text-main);">Learn Hands-On Ethical Hacking</h4>
        <p style="font-size:12.5px;color:var(--hs-text-muted);line-height:1.55;margin:0 0 12px;">Master defensive cybersecurity, Linux terminal operations, and CTF labs with verifiable certificates.</p>
        <a href="<?php echo esc_url( home_url( '/academy/' ) ); ?>" class="hs-btn-pillar hs-btn-pillar--academy" style="width:100%;box-sizing:border-box;">
            Explore Academy &rarr;
        </a>
    </div>

    <!-- Official YouTube Channel Card -->
    <div class="hs-sidebar-widget hs-cyber-card">
        <div style="display:flex;align-items:center;gap:8px;margin-bottom:8px;">
            <span style="font-size:20px;color:#ef4444;" aria-hidden="true">▶</span>
            <strong style="color:var(--hs-text-main);font-size:13.5px;">Official YouTube Channel</strong>
        </div>
        <p style="color:var(--hs-text-muted);font-size:12px;margin:0 0 12px;line-height:1.5;">Subscribe to @HackersShikkhok for practical walkthroughs and security tutorials.</p>
        <a href="https://youtube.com/@HackersShikkhok" target="_blank" rel="noopener noreferrer" class="hs-yt-sub-cta" style="display:block;text-align:center;">
            Subscribe @HackersShikkhok
        </a>
    </div>

    <?php
    if ( $is_qa_ctx && is_active_sidebar( 'hs-sidebar-community' ) ) {
        dynamic_sidebar( 'hs-sidebar-community' );
    } elseif ( $is_tools_ctx && is_active_sidebar( 'hs-sidebar-tools' ) ) {
        dynamic_sidebar( 'hs-sidebar-tools' );
    } elseif ( is_singular() && is_active_sidebar( 'hs-sidebar-editorial' ) ) {
        dynamic_sidebar( 'hs-sidebar-editorial' );
    }
    if ( is_active_sidebar( 'cyber-primary-sidebar' ) ) {
        dynamic_sidebar( 'cyber-primary-sidebar' );
    }
    ?>

</aside>
