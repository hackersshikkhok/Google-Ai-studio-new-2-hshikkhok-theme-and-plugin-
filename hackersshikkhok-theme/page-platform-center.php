<?php
/**
 * Template Name: Platform Center & Creator Studio Hub
 * Package: HackersShikkhok Theme
 * Brand: HackersShikkhok (https://hackersshikkhok.com)
 * 
 * Master Hub for 38 Technology Centers and 6 Creator Studios:
 * Web to APK, PWA Studio, Cyber Card Maker, 3D Gift Unit, Canvas Games, Cyber Command Matrix.
 */

declare(strict_types=1);

get_header();

$centers = class_exists( '\HackersShikkhok\Theme\Modules\Tools\UniversalToolRegistry' )
    ? \HackersShikkhok\Theme\Modules\Tools\UniversalToolRegistry::get_centers()
    : array();

$studios = class_exists( '\HackersShikkhok\Theme\Modules\Platform\PlatformHubEngine' )
    ? \HackersShikkhok\Theme\Modules\Platform\PlatformHubEngine::get_studios_data()
    : array();
?>

<main id="primary" class="hs-platform-center-page" style="background:var(--hs-bg); color:var(--hs-text-main); min-height:100vh; padding:40px 16px 80px;">
    <div style="max-width:1280px; margin:0 auto;">

        <!-- Breadcrumb Navigation -->
        <nav class="hs-breadcrumbs" aria-label="Breadcrumb" style="display:flex; align-items:center; gap:8px; font-size:13px; color:var(--hs-text-muted); margin-bottom:24px; font-family:var(--font-mono);">
            <a href="<?php echo esc_url( home_url( '/' ) ); ?>" style="color:var(--hs-accent-primary); text-decoration:none;">Home</a>
            <span>/</span>
            <span style="color:var(--hs-text-main); font-weight:700;">Platform Centers &amp; Creator Studios Hub</span>
        </nav>

        <!-- Hero Header -->
        <?php $hs_centers_count = count( $centers ); $hs_studios_count = count( $studios ); ?>
        <header style="background:var(--hs-card-bg); border:1px solid var(--hs-border-line); border-radius:20px; padding:36px; margin-bottom:36px; text-align:center; position:relative; overflow:hidden; box-shadow:var(--hs-shadow-card);">
            <div style="display:inline-block; padding:6px 18px; border-radius:8px; background:var(--hs-platform-tools-soft, rgba(13,148,136,0.1)); border:1px solid var(--hs-border-line); color:var(--hs-platform-tools, #0D9488); font-size:12px; font-weight:800; text-transform:uppercase; letter-spacing:1px; margin-bottom:16px;">
                🚀 <?php echo esc_html( (string) $hs_centers_count ); ?> Specialized Centers &amp; Creator Studios
            </div>
            <h1 style="font-size:clamp(2rem, 4.5vw, 3rem); font-weight:900; margin:0 0 16px; color:var(--hs-text-main); line-height:1.2;">
                Platform Center &amp; Creator Studio Hub
            </h1>
            <p style="color:var(--hs-text-muted); font-size:15px; max-width:800px; margin:0 auto 20px; line-height:1.6;">
                Welcome to HackersShikkhok's modular engineering ecosystem. Each platform center is dedicated to a distinct technical discipline — from Android APK and PWA creation to cybersecurity matrices and interactive browser labs.
            </p>
            <div style="display:flex; justify-content:center; gap:12px; flex-wrap:wrap;">
                <a href="#creator-studios" style="padding:10px 22px; background:var(--hs-accent-primary); color:#FFFFFF; font-weight:800; font-size:13px; border-radius:10px; text-decoration:none;">
                    🛠️ Explore <?php echo esc_html( (string) $hs_studios_count ); ?> Creator Studios
                </a>
                <a href="#technology-centers" style="padding:10px 22px; background:var(--hs-bg-elevated); border:1px solid var(--hs-border-line); color:var(--hs-text-main); font-weight:700; font-size:13px; border-radius:10px; text-decoration:none;">
                    🌐 Browse <?php echo esc_html( (string) $hs_centers_count ); ?> Centers
                </a>
            </div>
        </header>

        <!-- Section 1: 6 Autonomous Creator Studios -->
        <section id="creator-studios" style="margin-bottom:48px;">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:20px; flex-wrap:wrap; gap:10px;">
                <div>
                    <h2 style="font-size:1.5rem; font-weight:800; color:var(--hs-text-main); margin:0 0 4px; display:flex; align-items:center; gap:8px;">
                        <span style="color:var(--hs-platform-tools, #0D9488);">🛠️</span> Multi-Platform Creator Studios
                    </h2>
                    <p style="color:var(--hs-text-muted); font-size:13px; margin:0;">
                        Build real applications, digital assets, and interactive systems directly inside your browser.
                    </p>
                </div>
                <span style="font-size:12px; font-weight:700; color:var(--hs-accent-emerald, #059669); background:var(--hs-platform-tools-soft, rgba(13,148,136,0.1)); padding:4px 12px; border-radius:999px; border:1px solid var(--hs-border-line);">
                    ● 6 Active Web Studios
                </span>
            </div>

            <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(min(100%, 300px), 1fr)); gap:22px;">
                <?php foreach ( $studios as $s ) : 
                    $s_color = (string) ( $s['color'] ?? '#0D9488' );
                ?>
                    <div class="hs-studio-feature-card" style="background:var(--hs-card-bg); border:1px solid var(--hs-border-line); border-top:3px solid <?php echo esc_attr( $s_color ); ?>; border-radius:18px; padding:26px; display:flex; flex-direction:column; justify-content:space-between; box-shadow:var(--hs-shadow-card); transition:transform 0.2s, border-color 0.2s;">
                        <div>
                            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:16px;">
                                <span style="font-size:36px;"><?php echo esc_html( $s['icon'] ); ?></span>
                                <span style="background:var(--hs-bg-elevated); color:var(--hs-text-main); border:1px solid <?php echo esc_attr( $s_color ); ?>; font-size:11px; font-weight:800; padding:3px 10px; border-radius:6px; letter-spacing:0.5px;">
                                    <?php echo esc_html( $s['badge'] ); ?>
                                </span>
                            </div>
                            <h3 style="color:var(--hs-text-main); font-size:1.25rem; font-weight:800; margin:0 0 6px; line-height:1.3;">
                                <?php echo esc_html( $s['title'] ); ?>
                            </h3>
                            <div style="color:var(--hs-accent-primary); font-size:13px; font-weight:700; margin-bottom:12px;">
                                <?php echo esc_html( $s['title_bn'] ); ?>
                            </div>
                            <p style="color:var(--hs-text-muted); font-size:13px; line-height:1.6; margin:0 0 24px;">
                                <?php echo esc_html( $s['description'] ); ?>
                            </p>
                        </div>
                        <a href="<?php echo esc_url( $s['url'] ); ?>" style="display:inline-flex; align-items:center; justify-content:center; gap:8px; padding:12px 20px; background:var(--hs-accent-primary); color:#FFFFFF; font-weight:800; font-size:13px; border-radius:10px; text-decoration:none;">
                            <span><?php echo esc_html( $s['btn_text'] ); ?></span>
                            <span>➔</span>
                        </a>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>

        <!-- Section 2: Specialized Technology Centers -->
        <section id="technology-centers" style="background:var(--hs-card-bg); border:1px solid var(--hs-border-line); border-radius:20px; padding:32px; margin-bottom:48px; box-shadow:var(--hs-shadow-card);">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:24px; flex-wrap:wrap; gap:12px;">
                <div>
                    <h2 style="font-size:1.4rem; font-weight:800; color:var(--hs-text-main); margin:0 0 4px; display:flex; align-items:center; gap:8px;">
                        <span style="color:var(--hs-platform-tools, #0D9488);">🌐</span> <?php echo esc_html( (string) $hs_centers_count ); ?> Technology Centers
                    </h2>
                    <p style="color:var(--hs-text-muted); font-size:13px; margin:0;">
                        Deep-dive into individual engineering disciplines with dedicated tools, simulators, and calculators.
                    </p>
                </div>
                <a href="<?php echo esc_url( home_url( '/tools/' ) ); ?>" style="color:var(--hs-platform-tools, #0D9488); font-weight:700; font-size:13px; text-decoration:none;">
                    View All Verified Tools ➔
                </a>
            </div>

            <div style="display:grid; grid-template-columns:repeat(auto-fill, minmax(min(100%, 260px), 1fr)); gap:16px;">
                <?php foreach ( $centers as $c ) : 
                    $c_slug = (string) ( $c['slug'] ?? 'center' );
                    $c_accent = (string) ( $c['accent'] ?? '#0D9488' );
                    $c_tools_url = home_url( '/tools/?center=' . urlencode( $c_slug ) );
                ?>
                    <a href="<?php echo esc_url( $c_tools_url ); ?>" style="background:var(--hs-bg-elevated); border:1px solid var(--hs-border-line); border-radius:14px; padding:18px; text-decoration:none; display:flex; align-items:center; justify-content:space-between; transition:transform 0.2s, border-color 0.2s;" class="hs-center-link-box">
                        <div style="display:flex; align-items:center; gap:14px;">
                            <span style="width:40px; height:40px; border-radius:10px; background:var(--hs-card-bg); display:flex; align-items:center; justify-content:center; font-size:18px; border:1px solid <?php echo esc_attr( $c_accent ); ?>;">
                                ⚡
                            </span>
                            <div>
                                <h4 style="color:var(--hs-text-main); font-size:14px; font-weight:800; margin:0 0 2px; line-height:1.2;">
                                    <?php echo esc_html( $c['name_bn'] ?? ($c['name'] ?? 'Center') ); ?>
                                </h4>
                                <div style="color:var(--hs-text-muted); font-size:11px;">
                                    <?php echo esc_html( $c['name'] ?? '' ); ?>
                                </div>
                            </div>
                        </div>
                        <span style="font-size:11px; font-family:var(--font-mono); font-weight:800; background:var(--hs-platform-tools-soft, rgba(13,148,136,0.1)); color:var(--hs-platform-tools, #0D9488); padding:3px 8px; border-radius:6px; border:1px solid var(--hs-border-line);">
                            <?php echo esc_html( (string) ($c['count'] ?? 15) ); ?> Tools
                        </span>
                    </a>
                <?php endforeach; ?>
            </div>
        </section>

        <!-- Cross Link: Clear Separation from Cyber Academy -->
        <section style="background:var(--hs-card-bg); border:1px solid var(--hs-platform-academy, #4F46E5); border-radius:18px; padding:28px; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:16px; box-shadow:var(--hs-shadow-card);">
            <div>
                <div style="color:var(--hs-platform-academy, #4F46E5); font-weight:800; font-size:12px; text-transform:uppercase; letter-spacing:0.5px;">ACADEMIC FACULTY &amp; LMS HUB</div>
                <h3 style="color:var(--hs-text-main); font-size:1.3rem; font-weight:800; margin:4px 0;">Looking for Structured Courses &amp; Certifications?</h3>
                <p style="color:var(--hs-text-muted); font-size:13px; margin:0;">
                    Visit the dedicated HackersShikkhok Cyber Academy for 8 engineering faculties, live CTF terminal flags, and cryptographic certificates.
                </p>
            </div>
            <a href="<?php echo esc_url( home_url( '/courses/' ) ); ?>" style="padding:12px 24px; background:var(--hs-platform-academy, #4F46E5); color:#FFFFFF; font-weight:800; font-size:13px; border-radius:10px; text-decoration:none;">
                Explore Cyber Academy ➔
            </a>
        </section>

    </div>
</main>

<?php
get_footer();
