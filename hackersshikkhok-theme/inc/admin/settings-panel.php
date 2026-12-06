<?php
/**
 * Unified Tabbed WordPress Admin Settings Panel for HackersShikkhok.
 * Centralizes every migrated theme module, UI preset, AI API key, SEO/AdSense setting,
 * security limit, and performance/cache control using WordPress Settings API + Nonces + manage_options.
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

add_action( 'admin_menu', static function (): void {
    add_menu_page(
        __( 'HackersShikkhok Theme & System Settings', 'hackersshikkhok-theme' ),
        __( 'HS Theme Settings', 'hackersshikkhok-theme' ),
        'manage_options',
        'hs-theme-settings',
        'hs_render_unified_settings_page',
        'dashicons-admin-generic',
        2
    );
}, 5 );

add_action( 'admin_init', static function (): void {
    register_setting(
        'hs_theme_master_group',
        HS_MASTER_SETTINGS_OPTION,
        array(
            'type'              => 'array',
            'sanitize_callback' => 'hs_sanitize_master_settings',
            'default'           => hs_get_default_settings(),
        )
    );
} );

/**
 * Strict sanitization callback preserving values from tabs not currently submitted.
 */
function hs_sanitize_master_settings( mixed $input ): array {
    if ( ! current_user_can( 'manage_options' ) ) {
        return hs_get_all_settings();
    }

    $current  = hs_get_all_settings( true );
    $defaults = hs_get_default_settings();
    $raw      = is_array( $input ) ? $input : array();
    $tab      = isset( $raw['_active_tab'] ) ? sanitize_key( (string) $raw['_active_tab'] ) : 'general';

    $tab_checkboxes = array(
        'general'        => array(
            'top_notice_enabled',
            'enable_ai_voice_reader', 'enable_stories_bar', 'enable_notifications_bell',
            'home_show_hero_shortcuts', 'home_show_ecosystem_bar', 'home_show_search_bar',
            'home_show_trending_slider', 'home_show_featured_notices',
            'home_show_categories', 'home_show_latest_feed', 'home_show_popular_posts',
            'home_show_qa_showcase', 'home_show_featured_tools', 'home_show_tools_gateway',
            'home_show_academy_courses', 'home_show_tutorials', 'home_show_video_hub',
            'home_show_community_leaderboard', 'home_show_leaderboard_section', 'home_show_author_cta',
            'latest_show_filter_bar', 'tools_show_filter_tabs', 'courses_show_filter_tabs',
        ),
        'content_single' => array(
            'enable_toc', 'enable_sticky_action_bar', 'enable_author_box',
            'enable_related_posts', 'enable_code_copy_button', 'enable_report_modal',
            'enable_mid_article_ad',
        ),
        'modules'        => array(
            'mod_tools_engine', 'mod_css_rgb_lab', 'mod_live_demo', 'mod_code_library',
            'mod_academy_lms', 'mod_ctf_engine', 'mod_wallet_economy', 'mod_post_pay_counter',
            'mod_community_social', 'mod_security_saas', 'mod_device_games_lab', 'mod_platform_centers',
            'mod_youtube', 'mod_github', 'mod_downloads', 'mod_user_submissions',
        ),
        'ai'             => array( 'emergency_kill_switch', 'enable_ai_autopilot', 'enable_ai_tutor' ),
        'seo'            => array( 'enable_schema_jsonld', 'enable_og_meta', 'enable_xml_sitemap', 'enable_auto_linking', 'enable_auto_ads_txt' ),
        'security'       => array( 'enable_content_lock', 'enable_video_shield', 'enable_branded_auth', 'enable_branded_email', 'enable_passkey_geo', 'smtp_enabled' ),
        'performance'    => array( 'enable_transient_cache', 'conditional_assets_only', 'defer_non_critical_js', 'disable_wp_emojis' ),
    );

    $updated = $current;

    // Reset only the checkboxes belonging to the submitted tab, then set checked ones to 1
    foreach ( $tab_checkboxes[ $tab ] ?? array() as $cb_key ) {
        $updated[ $cb_key ] = isset( $raw[ $cb_key ] ) ? 1 : 0;
    }

    // Text, Select, Color & Numeric fields
    $text_fields = array(
        'brand_name', 'brand_tagline', 'color_preset', 'default_color_mode', 'header_search_position',
        'card_layout_desktop', 'card_layout_mobile',
        'card_layout_popular_desktop', 'card_layout_popular_mobile',
        'card_layout_latest_desktop', 'card_layout_latest_mobile',
        'card_layout_featured_desktop', 'card_layout_featured_mobile',
        'card_layout_tutorials_desktop', 'card_layout_tutorials_mobile',
        'card_layout_pulse_desktop', 'card_layout_pulse_mobile',
        'top_notice_badge', 'top_notice_text', 'top_notice_cta', 'top_notice_url',
        'home_hero_kicker', 'home_hero_title', 'home_hero_subtitle',
        'featured_category', 'home_curated_post_ids', 'categories_selected_slugs',
        'tools_center_banner_title', 'tools_center_banner_desc',
        'trending_slider_source', 'trending_slider_category', 'trending_slider_post_ids', 'trending_slider_post_types',
        'autopilot_publishing_mode', 'gsc_verification_token', 'indexnow_api_key',
        'adsense_publisher_id', 'gemini_api_key', 'openai_api_key', 'claude_api_key',
        'smtp_host', 'smtp_encryption', 'smtp_username', 'smtp_from_email', 'smtp_from_name',
    );
    foreach ( $text_fields as $key ) {
        if ( array_key_exists( $key, $raw ) ) {
            $updated[ $key ] = sanitize_text_field( wp_unslash( (string) $raw[ $key ] ) );
        }
    }
    if ( 'security' === $tab ) {
        if ( ! empty( $raw['smtp_clear_password'] ) ) {
            $updated['smtp_password'] = '';
        } elseif ( isset( $raw['smtp_password'] ) && '' !== trim( (string) $raw['smtp_password'] ) ) {
            $updated['smtp_password'] = (string) wp_unslash( (string) $raw['smtp_password'] );
        }
    }

    if ( array_key_exists( 'home_section_order', $raw ) ) {
        $allowed_sections = (array) ( $defaults['home_section_order'] ?? array() );
        $raw_order = is_array( $raw['home_section_order'] )
            ? $raw['home_section_order']
            : explode( ',', (string) $raw['home_section_order'] );
        $clean_order = array();
        foreach ( $raw_order as $sec ) {
            $sec_key = sanitize_key( (string) $sec );
            if ( in_array( $sec_key, $allowed_sections, true ) && ! in_array( $sec_key, $clean_order, true ) ) {
                $clean_order[] = $sec_key;
            }
        }
        foreach ( $allowed_sections as $sec_key ) {
            if ( ! in_array( $sec_key, $clean_order, true ) ) {
                $clean_order[] = $sec_key;
            }
        }
        $updated['home_section_order'] = $clean_order;
    }

    foreach ( array( 'primary_color', 'secondary_color', 'accent_color' ) as $color_key ) {
        if ( array_key_exists( $color_key, $raw ) ) {
            $hex = sanitize_hex_color( wp_unslash( (string) $raw[ $color_key ] ) );
            $updated[ $color_key ] = $hex ?: (string) $defaults[ $color_key ];
        }
    }

    foreach ( array( 'popular_weight_likes', 'popular_weight_comments', 'popular_weight_views' ) as $float_key ) {
        if ( array_key_exists( $float_key, $raw ) ) {
            $updated[ $float_key ] = max( 0.0, (float) $raw[ $float_key ] );
        }
    }

    $int_bounds = array(
        'featured_notices_count' => array( 1, 12 ),
        'featured_posts_count'   => array( 1, 12 ),
        'popular_posts_count'          => array( 1, 24 ),
        'latest_posts_count'           => array( 1, 30 ),
        'categories_count'             => array( 2, 24 ),
        'trending_posts_count'         => array( 1, 12 ),
        'trending_slider_autoplay_sec' => array( 2, 20 ),
        'featured_tools_count'         => array( 2, 24 ),
        'qa_showcase_count'      => array( 1, 12 ),
        'academy_courses_count'  => array( 1, 12 ),
        'tutorials_count'        => array( 1, 12 ),
        'top_contributors_count' => array( 1, 10 ),
        'related_posts_count'    => array( 1, 9 ),
        'autopilot_min_quality'  => array( 50, 100 ),
        'autopilot_max_retries'  => array( 0, 5 ),
        'ai_daily_request_limit' => array( 10, 10000 ),
        'rest_rate_limit_rpm'    => array( 10, 5000 ),
        'smtp_port'              => array( 1, 65535 ),
        'cache_ttl_seconds'      => array( 60, 86400 ),
    );
    foreach ( $int_bounds as $int_key => list( $min, $max ) ) {
        if ( array_key_exists( $int_key, $raw ) ) {
            $updated[ $int_key ] = max( $min, min( $max, (int) $raw[ $int_key ] ) );
        }
    }

    if ( 'general' === $tab && class_exists( '\HackersShikkhok\Theme\Core\DesignSystemManager' ) ) {
        $ds_vis_map = array(
            'enable_stories_bar'            => 'stories_bar',
            'home_show_trending_slider'     => 'hero_trending',
            'home_show_search_bar'          => 'search_bar',
            'home_show_featured_notices'    => 'featured_spotlight',
            'home_show_popular_posts'       => 'popular_posts',
            'home_show_latest_feed'         => 'latest_split_hub',
            'home_show_featured_tools'      => 'tools_showcase',
            'home_show_academy_courses'     => 'academy_showcase',
            'home_show_leaderboard_section' => 'community_leaderboard',
            'home_show_qa_showcase'         => 'community_forum',
            'home_show_categories'          => 'pillars_directory',
            'home_show_tutorials'           => 'tutorials_grid',
            'home_show_video_hub'           => 'video_hub',
            'home_show_author_cta'          => 'author_cta',
        );
        $sync_ds = static function ( array $cfg ) use ( $updated, $raw, $ds_vis_map ): array {
            if ( ! isset( $cfg['tokens'] ) || ! is_array( $cfg['tokens'] ) ) {
                $cfg['tokens'] = array();
            }
            $cfg['tokens']['color_mode'] = (string) ( $updated['default_color_mode'] ?? 'system' );
            $cfg['tokens']['primary']    = (string) ( $updated['primary_color'] ?? '#2563EB' );
            $cfg['tokens']['secondary']  = (string) ( $updated['secondary_color'] ?? '#4F46E5' );

            if ( ! isset( $cfg['cards'] ) || ! is_array( $cfg['cards'] ) ) {
                $cfg['cards'] = array();
            }
            $cfg['cards']['desktop_layout'] = (string) ( $updated['card_layout_desktop'] ?? 'vertical_top' );
            $cfg['cards']['mobile_layout']  = (string) ( $updated['card_layout_mobile'] ?? 'horizontal_left' );
            foreach ( array( 'popular', 'latest', 'featured', 'tutorials', 'pulse' ) as $sec_k ) {
                if ( isset( $updated[ 'card_layout_' . $sec_k . '_desktop' ] ) ) {
                    $cfg['cards'][ $sec_k . '_desktop_layout' ] = (string) $updated[ 'card_layout_' . $sec_k . '_desktop' ];
                }
                if ( isset( $updated[ 'card_layout_' . $sec_k . '_mobile' ] ) ) {
                    $cfg['cards'][ $sec_k . '_mobile_layout' ] = (string) $updated[ 'card_layout_' . $sec_k . '_mobile' ];
                }
            }

            if ( ! isset( $cfg['hero'] ) || ! is_array( $cfg['hero'] ) ) {
                $cfg['hero'] = array();
            }
            $cfg['hero']['count']         = (int) ( $updated['trending_posts_count'] ?? 6 );
            $cfg['hero']['autoplay_sec']  = (int) ( $updated['trending_slider_autoplay_sec'] ?? 5 );
            $cfg['hero']['curated_ids']   = (string) ( $updated['trending_slider_post_ids'] ?? '' );
            $cfg['hero']['category_slug'] = (string) ( $updated['trending_slider_category'] ?? '' );

            if ( ! isset( $cfg['sections'] ) || ! is_array( $cfg['sections'] ) ) {
                $cfg['sections'] = array();
            }
            if ( ! isset( $cfg['sections']['counts'] ) || ! is_array( $cfg['sections']['counts'] ) ) {
                $cfg['sections']['counts'] = array();
            }
            $cfg['sections']['counts']['featured_spotlight'] = (int) ( $updated['featured_posts_count'] ?? 3 );
            $cfg['sections']['counts']['latest_feed']        = (int) ( $updated['latest_posts_count'] ?? 6 );
            $cfg['sections']['counts']['categories_grid']    = (int) ( $updated['categories_count'] ?? 8 );
            $cfg['sections']['counts']['tools_showcase']     = (int) ( $updated['featured_tools_count'] ?? 4 );
            $cfg['sections']['counts']['academy_showcase']   = (int) ( $updated['academy_courses_count'] ?? 4 );
            $cfg['sections']['counts']['tutorials_grid']     = (int) ( $updated['tutorials_count'] ?? 4 );
            $cfg['sections']['counts']['popular_sidebar']    = (int) ( $updated['popular_posts_count'] ?? 4 );
            $cfg['sections']['counts']['qa_sidebar']         = (int) ( $updated['qa_showcase_count'] ?? 3 );
            $cfg['sections']['counts']['contributors']       = (int) ( $updated['top_contributors_count'] ?? 5 );
            $cfg['sections']['spotlight_ids']                = (string) ( $updated['home_curated_post_ids'] ?? '' );
            $cfg['sections']['featured_category']            = (string) ( $updated['featured_category'] ?? '' );
            $cfg['sections']['categories_slugs']             = (string) ( $updated['categories_selected_slugs'] ?? '' );

            if ( ! isset( $cfg['sections']['visibility'] ) || ! is_array( $cfg['sections']['visibility'] ) ) {
                $cfg['sections']['visibility'] = array();
            }
            foreach ( $ds_vis_map as $m_key => $ds_sec ) {
                $cfg['sections']['visibility'][ $ds_sec ] = ! empty( $updated[ $m_key ] ) ? 1 : 0;
            }
            if ( array_key_exists( 'home_section_order', $raw ) && is_array( $updated['home_section_order'] ?? null ) ) {
                $cfg['sections']['order'] = $updated['home_section_order'];
            }
            return $cfg;
        };

        $live_ds = \HackersShikkhok\Theme\Core\DesignSystemManager::get_live();
        update_option( \HackersShikkhok\Theme\Core\DesignSystemManager::OPT_LIVE, $sync_ds( $live_ds ), true );

        $draft_raw = get_option( \HackersShikkhok\Theme\Core\DesignSystemManager::OPT_DRAFT, array() );
        if ( is_array( $draft_raw ) && ! empty( $draft_raw ) ) {
            $draft_ds = \HackersShikkhok\Theme\Core\DesignSystemManager::get_draft();
            update_option( \HackersShikkhok\Theme\Core\DesignSystemManager::OPT_DRAFT, $sync_ds( $draft_ds ), false );
        }
    }

    hs_sync_legacy_options( $updated );
    hs_purge_all_caches();

    return $updated;
}

// Handle maintenance POST actions (Purge Cache / One-Time Page Sync) securely
add_action( 'admin_post_hs_maintenance_action', static function (): void {
    if ( ! current_user_can( 'manage_options' ) ) {
        wp_die( esc_html__( 'Unauthorized access.', 'hackersshikkhok-theme' ) );
    }
    check_admin_referer( 'hs_maintenance_nonce_action', 'hs_maintenance_nonce' );

    $action_type = isset( $_POST['hs_action'] ) ? sanitize_key( wp_unslash( (string) $_POST['hs_action'] ) ) : '';
    $notice      = 'done';
    $redirect_tab = 'performance';

    if ( 'purge_cache' === $action_type ) {
        hs_purge_all_caches();
        $notice = 'cache_purged';
    } elseif ( 'sync_pages' === $action_type ) {
        hs_run_one_time_theme_provisioning( true );
        $notice = 'pages_synced';
    } elseif ( 'test_smtp' === $action_type ) {
        $redirect_tab = 'security';
        $to           = sanitize_email( (string) ( $_POST['hs_test_email_to'] ?? get_option( 'admin_email' ) ) );
        if ( ! is_email( $to ) ) {
            $notice = 'smtp_invalid_to';
        } else {
            $sent = wp_mail(
                $to,
                'HackersShikkhok SMTP & Email Transport Verification',
                '<p>Hello,</p><p>Your WordPress email delivery and SMTP transport test from <strong>HackersShikkhok</strong> succeeded cleanly without PHPMailer errors.</p>'
            );
            $notice = $sent ? 'smtp_test_ok' : 'smtp_test_fail';
        }
    }

    wp_safe_redirect(
        add_query_arg(
            array(
                'page'      => 'hs-theme-settings',
                'tab'       => $redirect_tab,
                'hs_notice' => $notice,
            ),
            admin_url( 'admin.php' )
        )
    );
    exit;
} );

/**
 * Render the Unified 6-Tab Settings Interface.
 */
function hs_render_unified_settings_page(): void {
    if ( ! current_user_can( 'manage_options' ) ) {
        wp_die( esc_html__( 'Unauthorized access.', 'hackersshikkhok-theme' ) );
    }

    $tabs = array(
        'design'         => '🎛️ Design & Layout Studio',
        'notices'        => '📢 Notices Manager',
        'general'        => '🎨 General & Homepage',
        'content_single' => '📝 Single Post & Reading',
        'modules'        => '🧩 Modules & Features',
        'ai'             => '🤖 AI & API Keys',
        'seo'            => '📡 SEO, Sitemaps & AdSense',
        'security'       => '🛡️ Security, Auth & Limits',
        'performance'    => '⚡ Performance & Cache',
    );

    $active_tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( (string) $_GET['tab'] ) ) : 'design';
    if ( ! isset( $tabs[ $active_tab ] ) ) {
        $active_tab = 'design';
    }

    $s      = hs_get_all_settings( true );
    $notice = isset( $_GET['hs_notice'] ) ? sanitize_key( wp_unslash( (string) $_GET['hs_notice'] ) ) : '';
    ?>
    <div class="wrap hs-admin-shell">
        <div class="hs-admin-hero">
            <div>
                <h1>🛡️ HackersShikkhok Ecosystem Control Center</h1>
                <p>Progressive-disclosure Design Studio (Draft/Live Preview &amp; Snapshots), Decoupled Platform Notices, AI Governance, SEO/AdSense automation, security policies, and performance controls.</p>
                <div class="hs-admin-hero-actions" style="margin-top:8px;">
                    <a class="button button-secondary" href="<?php echo esc_url( admin_url( 'admin.php?page=hs-control-center' ) ); ?>">🛡️ Control Overview</a>
                    <a class="button button-secondary" href="<?php echo esc_url( admin_url( 'admin.php?page=hs-autopilot-bots' ) ); ?>">🤖 Autopilots &amp; Bots</a>
                    <a class="button button-secondary" href="<?php echo esc_url( admin_url( 'admin.php?page=hs-api-rotator' ) ); ?>">🔑 API Rotation</a>
                    <a class="button button-secondary" href="<?php echo esc_url( admin_url( 'admin.php?page=hs-ppc-calculator' ) ); ?>">💰 PPC Payouts</a>
                </div>
            </div>
            <span class="hs-admin-badge">Theme v<?php echo esc_html( HS_THEME_VERSION ); ?> · PHP <?php echo esc_html( PHP_VERSION ); ?></span>
        </div>

        <?php if ( 'cache_purged' === $notice ) : ?>
            <div class="notice notice-success is-dismissible"><p>✅ All theme transients and object caches have been purged.</p></div>
        <?php elseif ( 'pages_synced' === $notice ) : ?>
            <div class="notice notice-success is-dismissible"><p>✅ Permanent platform pages, legal pages, and rewrite rules synchronized.</p></div>
        <?php elseif ( 'smtp_test_ok' === $notice ) : ?>
            <div class="notice notice-success is-dismissible"><p>✅ Test email dispatched cleanly!</p></div>
        <?php elseif ( 'smtp_test_fail' === $notice ) : ?>
            <div class="notice notice-error is-dismissible"><p>⚠️ Email transport did not send. If PHP <code>mail()</code> is disabled on your host, enable SMTP below and enter valid SMTP credentials.</p></div>
        <?php elseif ( 'smtp_invalid_to' === $notice ) : ?>
            <div class="notice notice-warning is-dismissible"><p>Please enter a valid recipient email address for the test email.</p></div>
        <?php endif; ?>

        <?php settings_errors(); ?>

        <nav class="hs-admin-tabs" aria-label="Settings Tabs">
            <?php foreach ( $tabs as $slug => $label ) : ?>
                <a class="hs-admin-tab <?php echo $active_tab === $slug ? 'is-active' : ''; ?>"
                   href="<?php echo esc_url( admin_url( 'admin.php?page=hs-theme-settings&tab=' . $slug ) ); ?>">
                    <?php echo esc_html( $label ); ?>
                </a>
            <?php endforeach; ?>
        </nav>

        <?php if ( 'design' === $active_tab && class_exists( '\HackersShikkhok\Theme\Core\DesignSystemManager' ) ) :
            $ds_draft   = \HackersShikkhok\Theme\Core\DesignSystemManager::get_draft();
            $ds_presets = \HackersShikkhok\Theme\Core\DesignSystemManager::get_presets();
            $ds_reg     = \HackersShikkhok\Theme\Core\DesignSystemManager::get_section_registry();
            $ds_snaps   = \HackersShikkhok\Theme\Core\DesignSystemManager::get_snapshots();
            $ds_vars    = \HackersShikkhok\Theme\Core\DesignSystemManager::get_card_variants();
            $has_draft  = ! empty( $ds_draft['meta']['has_draft'] );
            $t          = $ds_draft['tokens'];
            $h          = $ds_draft['hero'];
            $c          = $ds_draft['cards'];
            $sec        = $ds_draft['sections'];
            $resp       = $ds_draft['responsive'];
        ?>
            <div id="hs-ds-studio-app" data-presets="<?php echo esc_attr( (string) wp_json_encode( $ds_presets ) ); ?>">
                <div id="hs-ds-toast" class="hs-ds-toast" role="status"></div>

                <div class="hs-ds-toolbar">
                    <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
                        <span id="hs-ds-status-badge" class="hs-ds-status-pill <?php echo $has_draft ? 'is-draft' : 'is-live'; ?>">
                            <?php echo $has_draft ? '● Unpublished Draft Changes' : '✓ Live &amp; Synced'; ?>
                        </span>
                        <a class="button button-secondary" target="_blank" rel="noopener" href="<?php echo esc_url( add_query_arg( 'hs_preview', 'draft', home_url( '/' ) ) ); ?>">
                            ↗ Open Draft Fullscreen
                        </a>
                    </div>
                    <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                        <button type="button" id="hs-ds-discard" class="button button-secondary">Discard Draft</button>
                        <button type="button" id="hs-ds-save-draft" class="button button-secondary">💾 Save Draft &amp; Preview</button>
                        <button type="button" id="hs-ds-publish" class="button button-primary">🚀 Publish Live</button>
                    </div>
                </div>

                <div class="hs-ds-mode-bar" id="hs-ds-mode-switcher" role="tablist">
                    <button type="button" class="hs-ds-mode-btn is-active" role="tab" aria-selected="true" data-ds-pane="basic">1. Basic (Quick Setup)</button>
                    <button type="button" class="hs-ds-mode-btn" role="tab" aria-selected="false" data-ds-pane="advanced">2. Advanced (Sections, Variants &amp; Sorting)</button>
                    <button type="button" class="hs-ds-mode-btn" role="tab" aria-selected="false" data-ds-pane="responsive">3. Responsive Grid &amp; Mobile Rules</button>
                    <button type="button" class="hs-ds-mode-btn" role="tab" aria-selected="false" data-ds-pane="snapshots">4. Snapshots &amp; JSON Export</button>
                </div>

                <div class="hs-ds-studio-grid">
                    <!-- LEFT: CONTROL PANELS -->
                    <div>
                        <!-- BASIC PANE -->
                        <div class="hs-admin-card" data-ds-panel="basic">
                            <h2>Theme Tokens &amp; Platform Accents</h2>
                            <div class="hs-field-grid">
                                <div class="hs-field-box">
                                    <label for="ds_preset">Curated Palette Preset</label>
                                    <select id="ds_preset">
                                        <?php foreach ( $ds_presets as $pk => $pv ) : ?>
                                            <option value="<?php echo esc_attr( $pk ); ?>" <?php selected( $t['preset'], $pk ); ?>><?php echo esc_html( $pv['label'] ); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="hs-field-box">
                                    <label for="ds_color_mode">Visitor Color Mode</label>
                                    <select id="ds_color_mode">
                                        <option value="system" <?php selected( $t['color_mode'], 'system' ); ?>>Auto (System Light/Dark)</option>
                                        <option value="light" <?php selected( $t['color_mode'], 'light' ); ?>>Light Default</option>
                                        <option value="dark" <?php selected( $t['color_mode'], 'dark' ); ?>>Dark Default</option>
                                    </select>
                                </div>
                                <div class="hs-field-box"><label for="ds_color_primary">Primary Brand Color</label><input type="color" id="ds_color_primary" value="<?php echo esc_attr( (string) $t['primary'] ); ?>" /></div>
                                <div class="hs-field-box"><label for="ds_color_secondary">Secondary Color</label><input type="color" id="ds_color_secondary" value="<?php echo esc_attr( (string) $t['secondary'] ); ?>" /></div>
                                <div class="hs-field-box"><label for="ds_color_editorial">Editorial Pillar Accent</label><input type="color" id="ds_color_editorial" value="<?php echo esc_attr( (string) $t['editorial_accent'] ); ?>" /></div>
                                <div class="hs-field-box"><label for="ds_color_tools">Tools Center Accent</label><input type="color" id="ds_color_tools" value="<?php echo esc_attr( (string) $t['tools_accent'] ); ?>" /></div>
                                <div class="hs-field-box"><label for="ds_color_academy">Academy LMS Accent</label><input type="color" id="ds_color_academy" value="<?php echo esc_attr( (string) $t['academy_accent'] ); ?>" /></div>
                                <div class="hs-field-box"><label for="ds_color_community">Community Q&amp;A Accent</label><input type="color" id="ds_color_community" value="<?php echo esc_attr( (string) $t['community_accent'] ); ?>" /></div>
                                <div class="hs-field-box">
                                    <label for="ds_density">Spacing Density</label>
                                    <select id="ds_density">
                                        <option value="compact" <?php selected( $t['density'], 'compact' ); ?>>Compact</option>
                                        <option value="comfortable" <?php selected( $t['density'], 'comfortable' ); ?>>Comfortable (Recommended)</option>
                                        <option value="spacious" <?php selected( $t['density'], 'spacious' ); ?>>Spacious</option>
                                    </select>
                                </div>
                                <div class="hs-field-box"><label for="ds_radius_card">Card Corner Radius (px)</label><input type="number" id="ds_radius_card" min="4" max="28" value="<?php echo (int) $t['radius_card']; ?>" /></div>
                                <div class="hs-field-box"><label for="ds_font_scale">Base Typography Scale (%)</label><input type="number" id="ds_font_scale" min="88" max="116" value="<?php echo (int) $t['font_scale']; ?>" /></div>
                            </div>

                            <h2 style="margin-top:22px;">Hero Trending Slider Configuration</h2>
                            <div class="hs-field-grid">
                                <div class="hs-field-box">
                                    <label for="ds_hero_source">Hero Slide Selection</label>
                                    <select id="ds_hero_source">
                                        <option value="curated_fallback" <?php selected( $h['source'], 'curated_fallback' ); ?>>Manual Curated + Auto Fallback (Recommended)</option>
                                        <option value="score" <?php selected( $h['source'], 'score' ); ?>>Auto Engagement Score</option>
                                        <option value="views" <?php selected( $h['source'], 'views' ); ?>>Most Viewed</option>
                                        <option value="likes" <?php selected( $h['source'], 'likes' ); ?>>Most Liked</option>
                                        <option value="comments" <?php selected( $h['source'], 'comments' ); ?>>Most Discussed</option>
                                        <option value="latest" <?php selected( $h['source'], 'latest' ); ?>>Latest Published</option>
                                        <option value="category" <?php selected( $h['source'], 'category' ); ?>>Specific Category Slug</option>
                                        <option value="curated" <?php selected( $h['source'], 'curated' ); ?>>Curated Post IDs Only</option>
                                    </select>
                                </div>
                                <div class="hs-field-box"><label for="ds_hero_curated_ids">Curated Post IDs (comma separated)</label><input type="text" id="ds_hero_curated_ids" value="<?php echo esc_attr( (string) $h['curated_ids'] ); ?>" placeholder="e.g. 12, 45, 89" /></div>
                                <div class="hs-field-box"><label for="ds_hero_cat_slug">Priority Category Slug</label><input type="text" id="ds_hero_cat_slug" value="<?php echo esc_attr( (string) $h['category_slug'] ); ?>" placeholder="e.g. cybersecurity" /></div>
                                <div class="hs-field-box"><label for="ds_hero_count">Slide Count (1–12)</label><input type="number" id="ds_hero_count" min="1" max="12" value="<?php echo (int) $h['count']; ?>" /></div>
                                <div class="hs-field-box"><label for="ds_hero_autoplay">Auto-Advance Seconds</label><input type="number" id="ds_hero_autoplay" min="2" max="20" value="<?php echo (int) $h['autoplay_sec']; ?>" /></div>
                            </div>
                            <div style="display:flex;gap:18px;margin-top:14px;">
                                <label><input type="checkbox" id="ds_hero_show_excerpt" <?php checked( ! empty( $h['show_excerpt'] ) ); ?> /> Show Hero Excerpt (Desktop)</label>
                                <label><input type="checkbox" id="ds_hero_show_metrics" <?php checked( ! empty( $h['show_metrics'] ) ); ?> /> Show Author &amp; Metrics Bar</label>
                            </div>
                        </div>

                        <!-- ADVANCED PANE -->
                        <div class="hs-admin-card" data-ds-panel="advanced" style="display:none;">
                            <h2>Homepage Section Order &amp; Visibility</h2>
                            <p style="font-size:12.5px;color:#64748b;margin-top:0;">Reorder homepage blocks non-destructively without touching CPT or post data.</p>
                            <div id="hs-ds-section-order-list">
                                <?php foreach ( $sec['order'] as $sec_key ) :
                                    if ( ! isset( $ds_reg[ $sec_key ] ) ) { continue; }
                                    $is_vis = ! empty( $sec['visibility'][ $sec_key ] );
                                    $is_mob_hide = in_array( $sec_key, (array) ( $resp['hidden_on_mobile'] ?? array() ), true );
                                ?>
                                    <div class="hs-ds-section-row" data-section-key="<?php echo esc_attr( $sec_key ); ?>">
                                        <div style="min-width:0;">
                                            <strong style="font-size:13px;color:#0f172a;"><?php echo esc_html( $ds_reg[ $sec_key ]['label'] ); ?></strong><br>
                                            <label style="font-size:11.5px;margin-right:10px;"><input type="checkbox" data-sec-vis="1" <?php checked( $is_vis ); ?> /> Visible</label>
                                            <label style="font-size:11.5px;color:#b45309;"><input type="checkbox" data-sec-mob-hide="1" <?php checked( $is_mob_hide ); ?> /> Hide on Mobile</label>
                                        </div>
                                        <div style="display:flex;gap:4px;flex-shrink:0;">
                                            <button type="button" class="button button-small" data-move="up" title="Move Up">▲</button>
                                            <button type="button" class="button button-small" data-move="down" title="Move Down">▼</button>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>

                            <?php
                            $ds_sb_reg   = \HackersShikkhok\Theme\Core\DesignSystemManager::get_sidebar_registry();
                            $ds_sb_cfg   = is_array( $ds_draft['sidebar'] ?? null ) ? $ds_draft['sidebar'] : array();
                            $ds_sb_order = is_array( $ds_sb_cfg['order'] ?? null ) ? $ds_sb_cfg['order'] : array_keys( $ds_sb_reg );
                            $ds_sb_vis   = is_array( $ds_sb_cfg['visibility'] ?? null ) ? $ds_sb_cfg['visibility'] : array();
                            ?>
                            <h2 style="margin-top:22px;">Sidebar Cards Order &amp; Visibility (Categories &amp; Leaderboard)</h2>
                            <div id="hs-ds-sidebar-order-list">
                                <?php foreach ( $ds_sb_order as $sb_key ) :
                                    if ( ! isset( $ds_sb_reg[ $sb_key ] ) ) { continue; }
                                    $is_sb_vis = ! empty( $ds_sb_vis[ $sb_key ] );
                                ?>
                                    <div class="hs-ds-section-row" data-sidebar-key="<?php echo esc_attr( $sb_key ); ?>">
                                        <div style="min-width:0;">
                                            <strong style="font-size:13px;color:#0f172a;"><?php echo esc_html( $ds_sb_reg[ $sb_key ] ); ?></strong><br>
                                            <label style="font-size:11.5px;"><input type="checkbox" data-sb-vis="1" <?php checked( $is_sb_vis ); ?> /> Visible in Sidebar</label>
                                        </div>
                                        <div style="display:flex;gap:4px;flex-shrink:0;">
                                            <button type="button" class="button button-small" data-move="up" title="Move Up">▲</button>
                                            <button type="button" class="button button-small" data-move="down" title="Move Down">▼</button>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>

                            <h2 style="margin-top:22px;">Dual Responsive Card Layouts (Desktop vs Mobile)</h2>
                            <?php
                            $ds_layout_opts     = \HackersShikkhok\Theme\Core\DesignSystemManager::get_card_layout_options();
                            $ds_sec_layout_opts = \HackersShikkhok\Theme\Core\DesignSystemManager::get_section_card_layout_options();
                            ?>
                            <div class="hs-field-grid" style="margin-bottom:14px;">
                                <div class="hs-field-box">
                                    <label for="ds_card_desktop_layout">Global Desktop Card Design</label>
                                    <select id="ds_card_desktop_layout">
                                        <?php foreach ( $ds_layout_opts as $lk => $llbl ) : ?>
                                            <option value="<?php echo esc_attr( $lk ); ?>" <?php selected( (string) ( $c['desktop_layout'] ?? 'vertical_top' ), $lk ); ?>><?php echo esc_html( $llbl ); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="hs-field-box">
                                    <label for="ds_card_mobile_layout">Global Mobile Card Design</label>
                                    <select id="ds_card_mobile_layout">
                                        <?php foreach ( $ds_layout_opts as $lk => $llbl ) : ?>
                                            <option value="<?php echo esc_attr( $lk ); ?>" <?php selected( (string) ( $c['mobile_layout'] ?? 'spotlight_right' ), $lk ); ?>><?php echo esc_html( $llbl ); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>

                            <h2 style="margin-top:18px;">Per-Section Card Design Overrides (Desktop &amp; Mobile)</h2>
                            <div class="hs-field-grid" style="margin-bottom:14px;">
                                <?php
                                $ds_sec_card_fields = array(
                                    'popular'   => array( 'Popular Posts', 'inherit', 'spotlight_right' ),
                                    'latest'    => array( 'Latest Posts Feed', 'inherit', 'spotlight_right' ),
                                    'featured'  => array( 'Featured Posts', 'inherit', 'inherit' ),
                                    'tutorials' => array( 'Tutorials Grid', 'inherit', 'inherit' ),
                                    'pulse'     => array( 'Tech & Hardware Pulse', 'inherit', 'inherit' ),
                                );
                                foreach ( $ds_sec_card_fields as $sk => list( $slbl, $def_d, $def_m ) ) :
                                    $cur_d = (string) ( $c[ $sk . '_desktop_layout' ] ?? $def_d );
                                    $cur_m = (string) ( $c[ $sk . '_mobile_layout' ] ?? $def_m );
                                ?>
                                    <div class="hs-field-box">
                                        <label for="ds_card_<?php echo esc_attr( $sk ); ?>_desktop"><?php echo esc_html( $slbl ); ?> — Desktop</label>
                                        <select id="ds_card_<?php echo esc_attr( $sk ); ?>_desktop">
                                            <?php foreach ( $ds_sec_layout_opts as $lk => $llbl ) : ?>
                                                <option value="<?php echo esc_attr( $lk ); ?>" <?php selected( $cur_d, $lk ); ?>><?php echo esc_html( $llbl ); ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="hs-field-box">
                                        <label for="ds_card_<?php echo esc_attr( $sk ); ?>_mobile"><?php echo esc_html( $slbl ); ?> — Mobile</label>
                                        <select id="ds_card_<?php echo esc_attr( $sk ); ?>_mobile">
                                            <?php foreach ( $ds_sec_layout_opts as $lk => $llbl ) : ?>
                                                <option value="<?php echo esc_attr( $lk ); ?>" <?php selected( $cur_m, $lk ); ?>><?php echo esc_html( $llbl ); ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                <?php endforeach; ?>
                            </div>

                            <h2 style="margin-top:22px;">Section Card Variants</h2>
                            <div class="hs-field-grid">
                                <?php
                                $variant_fields = array(
                                    'ds_v_spotlight' => array( 'Featured Spotlight Variant', $c['featured_spotlight_variant'] ),
                                    'ds_v_latest'    => array( 'Latest Editorial Feed Variant', $c['latest_feed_variant'] ),
                                    'ds_v_tools'     => array( 'Tools Center Cards Variant', $c['tools_variant'] ),
                                    'ds_v_academy'   => array( 'Academy Courses Variant', $c['academy_variant'] ),
                                    'ds_v_pulse'     => array( 'Tech/Reviews/BD Prices Pulse', $c['pulse_variant'] ),
                                    'ds_v_tutorials' => array( 'Tutorials Grid Variant', $c['tutorials_variant'] ),
                                );
                                foreach ( $variant_fields as $vf_id => list( $vf_lbl, $vf_val ) ) : ?>
                                    <div class="hs-field-box">
                                        <label for="<?php echo esc_attr( $vf_id ); ?>"><?php echo esc_html( $vf_lbl ); ?></label>
                                        <select id="<?php echo esc_attr( $vf_id ); ?>">
                                            <?php foreach ( $ds_vars as $vr ) : ?>
                                                <option value="<?php echo esc_attr( $vr ); ?>" <?php selected( $vf_val, $vr ); ?>><?php echo esc_html( ucfirst( $vr ) ); ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                            <div style="display:flex;gap:16px;flex-wrap:wrap;margin-top:12px;">
                                <label><input type="checkbox" id="ds_card_thumb" <?php checked( ! empty( $c['show_thumb'] ) ); ?> /> Show Thumbnails</label>
                                <label><input type="checkbox" id="ds_card_excerpt" <?php checked( ! empty( $c['show_excerpt'] ) ); ?> /> Show Excerpts</label>
                                <label><input type="checkbox" id="ds_card_author" <?php checked( ! empty( $c['show_author'] ) ); ?> /> Show Author</label>
                                <label><input type="checkbox" id="ds_card_metrics" <?php checked( ! empty( $c['show_metrics'] ) ); ?> /> Show Views/Likes</label>
                            </div>

                            <h2 style="margin-top:22px;">Item Counts, Curated Spotlight &amp; Sorting</h2>
                            <div class="hs-field-grid">
                                <div class="hs-field-box"><label for="ds_spotlight_ids">Spotlight Post IDs (comma separated)</label><input type="text" id="ds_spotlight_ids" value="<?php echo esc_attr( (string) $sec['spotlight_ids'] ); ?>" placeholder="Auto top posts if empty" /></div>
                                <div class="hs-field-box">
                                    <label for="ds_latest_sort">Default Latest Feed Sort</label>
                                    <select id="ds_latest_sort">
                                        <option value="date" <?php selected( $sec['latest_sort'], 'date' ); ?>>Newest First</option>
                                        <option value="views" <?php selected( $sec['latest_sort'], 'views' ); ?>>Most Viewed</option>
                                        <option value="likes" <?php selected( $sec['latest_sort'], 'likes' ); ?>>Most Liked</option>
                                        <option value="comments" <?php selected( $sec['latest_sort'], 'comments' ); ?>>Most Discussed</option>
                                    </select>
                                </div>
                                <div class="hs-field-box"><label for="ds_cnt_spotlight">Spotlight Items</label><input type="number" id="ds_cnt_spotlight" min="1" max="9" value="<?php echo (int) $sec['counts']['featured_spotlight']; ?>" /></div>
                                <div class="hs-field-box"><label for="ds_cnt_latest">Latest Feed Items</label><input type="number" id="ds_cnt_latest" min="2" max="18" value="<?php echo (int) $sec['counts']['latest_feed']; ?>" /></div>
                                <div class="hs-field-box"><label for="ds_cnt_tools">Tools Showcase Items</label><input type="number" id="ds_cnt_tools" min="4" max="16" value="<?php echo (int) $sec['counts']['tools_showcase']; ?>" /></div>
                                <div class="hs-field-box"><label for="ds_cnt_academy">Academy Courses Items</label><input type="number" id="ds_cnt_academy" min="2" max="12" value="<?php echo (int) $sec['counts']['academy_showcase']; ?>" /></div>
                                <div class="hs-field-box"><label for="ds_cnt_pulse">Tech/Reviews Pulse Items</label><input type="number" id="ds_cnt_pulse" min="2" max="12" value="<?php echo (int) $sec['counts']['tech_hardware_pulse']; ?>" /></div>
                                <div class="hs-field-box"><label for="ds_cnt_tutorials">Tutorials Items</label><input type="number" id="ds_cnt_tutorials" min="2" max="12" value="<?php echo (int) $sec['counts']['tutorials_grid']; ?>" /></div>
                                <div class="hs-field-box"><label for="ds_cnt_popular">Sidebar Popular Items</label><input type="number" id="ds_cnt_popular" min="1" max="10" value="<?php echo (int) $sec['counts']['popular_sidebar']; ?>" /></div>
                                <div class="hs-field-box"><label for="ds_cnt_qa">Sidebar Q&amp;A Items</label><input type="number" id="ds_cnt_qa" min="1" max="8" value="<?php echo (int) $sec['counts']['qa_sidebar']; ?>" /></div>
                                <div class="hs-field-box"><label for="ds_cnt_contrib">Top Contributors</label><input type="number" id="ds_cnt_contrib" min="1" max="8" value="<?php echo (int) $sec['counts']['contributors']; ?>" /></div>
                            </div>
                        </div>

                        <!-- RESPONSIVE PANE -->
                        <div class="hs-admin-card" data-ds-panel="responsive" style="display:none;">
                            <h2>Responsive Breakpoints &amp; Mobile Ergonomics</h2>
                            <div class="hs-field-grid">
                                <div class="hs-field-box"><label for="ds_resp_desktop">Desktop Editorial Grid Columns (1–4)</label><input type="number" id="ds_resp_desktop" min="1" max="4" value="<?php echo (int) $resp['desktop_grid_cols']; ?>" /></div>
                                <div class="hs-field-box"><label for="ds_resp_tablet">Tablet Grid Columns (1–3)</label><input type="number" id="ds_resp_tablet" min="1" max="3" value="<?php echo (int) $resp['tablet_grid_cols']; ?>" /></div>
                                <div class="hs-field-box"><label for="ds_resp_mobile">Mobile Editorial Columns (1–2)</label><input type="number" id="ds_resp_mobile" min="1" max="2" value="<?php echo (int) $resp['mobile_grid_cols']; ?>" /></div>
                                <div class="hs-field-box"><label for="ds_resp_mobile_tools">Mobile Tools Grid Columns (1–2)</label><input type="number" id="ds_resp_mobile_tools" min="1" max="2" value="<?php echo (int) $resp['mobile_tools_cols']; ?>" /></div>
                                <div class="hs-field-box"><label for="ds_resp_mobile_academy">Mobile Academy Grid Columns (1–2)</label><input type="number" id="ds_resp_mobile_academy" min="1" max="2" value="<?php echo (int) $resp['mobile_academy_cols']; ?>" /></div>
                            </div>
                            <div style="display:flex;gap:18px;margin-top:14px;">
                                <label><input type="checkbox" id="ds_resp_compact_hero" <?php checked( ! empty( $resp['mobile_compact_hero'] ) ); ?> /> Compact Mobile Hero Slider</label>
                                <label><input type="checkbox" id="ds_resp_sticky_sidebar" <?php checked( ! empty( $resp['sticky_sidebar'] ) ); ?> /> Sticky Desktop Sidebar</label>
                            </div>
                        </div>

                        <!-- SNAPSHOTS & JSON PANE -->
                        <div class="hs-admin-card" data-ds-panel="snapshots" style="display:none;">
                            <h2>Configuration Snapshots &amp; Safe Rollback</h2>
                            <div style="display:flex;gap:8px;margin-bottom:14px;">
                                <input type="text" id="hs_ds_snap_label" placeholder="Snapshot label (e.g. Pre-Redesign Backup)" style="flex:1;" />
                                <button type="button" id="hs-ds-create-snap" class="button button-secondary">📸 Take Snapshot</button>
                            </div>
                            <div id="hs-ds-snapshots-list">
                                <?php if ( empty( $ds_snaps ) ) : ?>
                                    <p style="color:#64748b;font-size:13px;">No snapshots recorded yet. Publishing automatically creates a backup snapshot.</p>
                                <?php else : foreach ( $ds_snaps as $sn ) : ?>
                                    <div class="hs-ds-snap-row">
                                        <div>
                                            <strong><?php echo esc_html( (string) ( $sn['label'] ?? 'Snapshot' ) ); ?></strong><br>
                                            <small style="color:#64748b;"><?php echo esc_html( (string) ( $sn['created_at'] ?? '' ) ); ?> · <?php echo esc_html( (string) ( $sn['author'] ?? 'Admin' ) ); ?></small>
                                        </div>
                                        <div style="display:flex;gap:6px;">
                                            <button type="button" class="button button-secondary hs-ds-restore-btn" data-snap-id="<?php echo esc_attr( (string) $sn['id'] ); ?>" data-publish="0">Load to Draft</button>
                                            <button type="button" class="button button-primary hs-ds-restore-btn" data-snap-id="<?php echo esc_attr( (string) $sn['id'] ); ?>" data-publish="1">Restore Live</button>
                                        </div>
                                    </div>
                                <?php endforeach; endif; ?>
                            </div>

                            <h2 style="margin-top:22px;">JSON Schema Export / Import</h2>
                            <div class="hs-field-box">
                                <textarea id="hs_ds_json_box" rows="6" placeholder="Export current settings or paste JSON config to load into Draft..."></textarea>
                            </div>
                            <div style="display:flex;gap:8px;margin-top:10px;">
                                <button type="button" id="hs-ds-export-json" class="button button-secondary">⬇ Export Current JSON</button>
                                <button type="button" id="hs-ds-import-json" class="button button-secondary">⬆ Import JSON to Draft</button>
                            </div>
                        </div>
                    </div>

                    <!-- RIGHT: LIVE VIEWPORT PREVIEW -->
                    <div class="hs-ds-preview-frame-wrap">
                        <div class="hs-ds-preview-bar">
                            <span>Live Draft Viewport Preview</span>
                            <div style="display:flex;gap:6px;">
                                <button type="button" class="hs-ds-viewport-btn is-active" data-viewport-w="100%">Desktop</button>
                                <button type="button" class="hs-ds-viewport-btn" data-viewport-w="768px">Tablet</button>
                                <button type="button" class="hs-ds-viewport-btn" data-viewport-w="390px">Mobile</button>
                            </div>
                        </div>
                        <div class="hs-ds-iframe-stage">
                            <iframe id="hs-ds-preview-iframe"
                                    title="HackersShikkhok Draft Preview"
                                    src="<?php echo esc_url( add_query_arg( 'hs_preview', 'draft', home_url( '/' ) ) ); ?>"></iframe>
                        </div>
                    </div>
                </div>
            </div>

        <?php elseif ( 'notices' === $active_tab && class_exists( '\HackersShikkhok\Theme\Modules\Platform\NoticeManager' ) ) :
            $saved_notices = get_option( \HackersShikkhok\Theme\Modules\Platform\NoticeManager::OPTION_CUSTOM_NOTICES, array() );
            if ( ! is_array( $saved_notices ) ) {
                $saved_notices = array();
            }
        ?>
            <div id="hs-notices-composer-app" class="hs-admin-card">
                <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;margin-bottom:14px;">
                    <div>
                        <h2 style="margin:0;border:none;padding:0;">Official Platform Notices Composer</h2>
                        <p style="margin:4px 0 0;color:#64748b;font-size:13px;">Strictly separated from Blog Categories. Notices appear on the Homepage Notice Strip, Global Top Bar, or <code>/notices/</code> archive (also supports native <a href="<?php echo esc_url( admin_url( 'edit.php?post_type=hs_notice' ) ); ?>">Platform Notices CPT</a>).</p>
                    </div>
                    <div style="display:flex;gap:8px;">
                        <button type="button" id="hs-notice-add-row" class="button button-secondary">+ Add Quick Notice</button>
                        <button type="button" id="hs-notices-save-all" class="button button-primary">💾 Save Notices</button>
                    </div>
                </div>

                <div id="hs-notices-toast" class="hs-ds-toast" role="status"></div>

                <div id="hs-notices-rows">
                    <?php if ( empty( $saved_notices ) ) : ?>
                        <div class="hs-notice-editor-row" data-notice-id="n_sample_1">
                            <div class="hs-field-grid" style="gap:10px;">
                                <div class="hs-field-box"><label>Notice Headline</label><input type="text" class="hs-n-title" value="" placeholder="e.g. New Defensive Security Labs &amp; Verified Tools Released!" /></div>
                                <div class="hs-field-box"><label>Target URL</label><input type="text" class="hs-n-url" value="/tools/" placeholder="https://... or /tools/" /></div>
                                <div class="hs-field-box"><label>Urgency</label><select class="hs-n-urgency"><option value="info">Info / Update</option><option value="release" selected>New Release</option><option value="warning">Warning / Maintenance</option><option value="urgent">Urgent Alert</option></select></div>
                                <div class="hs-field-box"><label>Placement</label><select class="hs-n-placement"><option value="home_section" selected>Homepage Notice Strip</option><option value="top_bar">Global Top Bar</option><option value="archive">Notices Archive Only</option></select></div>
                                <div class="hs-field-box"><label>CTA Label</label><input type="text" class="hs-n-cta" value="Explore →" /></div>
                                <div class="hs-field-box"><label>Expires At (Optional)</label><input type="date" class="hs-n-exp" value="" /></div>
                            </div>
                            <div style="display:flex;justify-content:space-between;align-items:center;margin-top:10px;padding-top:10px;border-top:1px solid #e2e8f0;">
                                <div style="display:flex;gap:16px;">
                                    <label style="font-weight:600;font-size:12px;"><input type="checkbox" class="hs-n-enabled"> Active</label>
                                    <label style="font-weight:600;font-size:12px;"><input type="checkbox" class="hs-n-pinned"> Pin to Top</label>
                                </div>
                                <button type="button" class="button button-link-delete hs-n-remove">Remove</button>
                            </div>
                        </div>
                    <?php else : foreach ( $saved_notices as $sn ) : ?>
                        <div class="hs-notice-editor-row" data-notice-id="<?php echo esc_attr( (string) ( $sn['id'] ?? '' ) ); ?>">
                            <div class="hs-field-grid" style="gap:10px;">
                                <div class="hs-field-box"><label>Notice Headline</label><input type="text" class="hs-n-title" value="<?php echo esc_attr( (string) ( $sn['title'] ?? '' ) ); ?>" /></div>
                                <div class="hs-field-box"><label>Target URL</label><input type="text" class="hs-n-url" value="<?php echo esc_attr( (string) ( $sn['url'] ?? '' ) ); ?>" /></div>
                                <div class="hs-field-box">
                                    <label>Urgency</label>
                                    <select class="hs-n-urgency">
                                        <option value="info" <?php selected( $sn['urgency'] ?? 'info', 'info' ); ?>>Info / Update</option>
                                        <option value="release" <?php selected( $sn['urgency'] ?? 'info', 'release' ); ?>>New Release</option>
                                        <option value="warning" <?php selected( $sn['urgency'] ?? 'info', 'warning' ); ?>>Warning / Maintenance</option>
                                        <option value="urgent" <?php selected( $sn['urgency'] ?? 'info', 'urgent' ); ?>>Urgent Alert</option>
                                    </select>
                                </div>
                                <div class="hs-field-box">
                                    <label>Placement</label>
                                    <select class="hs-n-placement">
                                        <option value="home_section" <?php selected( $sn['placement'] ?? 'home_section', 'home_section' ); ?>>Homepage Notice Strip</option>
                                        <option value="top_bar" <?php selected( $sn['placement'] ?? 'home_section', 'top_bar' ); ?>>Global Top Bar</option>
                                        <option value="archive" <?php selected( $sn['placement'] ?? 'home_section', 'archive' ); ?>>Notices Archive Only</option>
                                    </select>
                                </div>
                                <div class="hs-field-box"><label>CTA Label</label><input type="text" class="hs-n-cta" value="<?php echo esc_attr( (string) ( $sn['cta_label'] ?? 'Details →' ) ); ?>" /></div>
                                <div class="hs-field-box"><label>Expires At (Optional)</label><input type="date" class="hs-n-exp" value="<?php echo esc_attr( (string) ( $sn['expires_at'] ?? '' ) ); ?>" /></div>
                            </div>
                            <div style="display:flex;justify-content:space-between;align-items:center;margin-top:10px;padding-top:10px;border-top:1px solid #e2e8f0;">
                                <div style="display:flex;gap:16px;">
                                    <label style="font-weight:600;font-size:12px;"><input type="checkbox" class="hs-n-enabled" <?php checked( ! empty( $sn['enabled'] ) ); ?>> Active</label>
                                    <label style="font-weight:600;font-size:12px;"><input type="checkbox" class="hs-n-pinned" <?php checked( ! empty( $sn['pinned'] ) ); ?>> Pin to Top</label>
                                </div>
                                <button type="button" class="button button-link-delete hs-n-remove">Remove</button>
                            </div>
                        </div>
                    <?php endforeach; endif; ?>
                </div>
            </div>

        <?php else : ?>
        <form method="post" action="options.php">
            <?php settings_fields( 'hs_theme_master_group' ); ?>
            <input type="hidden" name="<?php echo esc_attr( HS_MASTER_SETTINGS_OPTION ); ?>[_active_tab]" value="<?php echo esc_attr( $active_tab ); ?>" />

            <?php if ( 'general' === $active_tab ) : ?>
                <div class="hs-admin-card">
                    <h2>Brand Identity, UI Colors &amp; Ranking Weights</h2>
                    <div class="hs-field-grid">
                        <div class="hs-field-box">
                            <label for="hs_brand_name">Brand Name</label>
                            <input type="text" id="hs_brand_name" name="<?php echo esc_attr( HS_MASTER_SETTINGS_OPTION ); ?>[brand_name]" value="<?php echo esc_attr( (string) $s['brand_name'] ); ?>" />
                        </div>
                        <div class="hs-field-box">
                            <label for="hs_brand_tagline">Global SEO Tagline</label>
                            <input type="text" id="hs_brand_tagline" name="<?php echo esc_attr( HS_MASTER_SETTINGS_OPTION ); ?>[brand_tagline]" value="<?php echo esc_attr( (string) $s['brand_tagline'] ); ?>" />
                        </div>
                        <div class="hs-field-box">
                            <label for="hs_color_preset">Theme Visual Preset</label>
                            <select id="hs_color_preset" name="<?php echo esc_attr( HS_MASTER_SETTINGS_OPTION ); ?>[color_preset]">
                                <?php foreach ( array( 'cyber_cyan' => 'Cyber Cyan (Default)', 'neon_purple' => 'Neon Purple Matrix', 'emerald_terminal' => 'Emerald Terminal', 'crimson_shield' => 'Crimson Red Team' ) as $val => $lbl ) : ?>
                                    <option value="<?php echo esc_attr( $val ); ?>" <?php selected( $s['color_preset'], $val ); ?>><?php echo esc_html( $lbl ); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="hs-field-box">
                            <label for="hs_header_search_pos">Header Search Box Placement</label>
                            <select id="hs_header_search_pos" name="<?php echo esc_attr( HS_MASTER_SETTINGS_OPTION ); ?>[header_search_position]">
                                <?php foreach ( array(
                                    'below_header' => 'Below Header Bar (Full-Width Voice Search)',
                                    'top_inline'   => 'Top Header Bar Inline (Facebook-Style)',
                                ) as $val => $lbl ) : ?>
                                    <option value="<?php echo esc_attr( $val ); ?>" <?php selected( $s['header_search_position'] ?? 'below_header', $val ); ?>><?php echo esc_html( $lbl ); ?></option>
                                <?php endforeach; ?>
                            </select>
                            <small>Switch between compact top-bar search (like Facebook) or the dedicated bar below header.</small>
                        </div>
                        <div class="hs-field-box">
                            <label for="hs_primary_color">Primary Neon Color</label>
                            <input type="color" id="hs_primary_color" name="<?php echo esc_attr( HS_MASTER_SETTINGS_OPTION ); ?>[primary_color]" value="<?php echo esc_attr( (string) $s['primary_color'] ); ?>" />
                        </div>
                        <div class="hs-field-box">
                            <label for="hs_secondary_color">Secondary Color</label>
                            <input type="color" id="hs_secondary_color" name="<?php echo esc_attr( HS_MASTER_SETTINGS_OPTION ); ?>[secondary_color]" value="<?php echo esc_attr( (string) $s['secondary_color'] ); ?>" />
                        </div>
                        <div class="hs-field-box">
                            <label for="hs_accent_color">Accent Color</label>
                            <input type="color" id="hs_accent_color" name="<?php echo esc_attr( HS_MASTER_SETTINGS_OPTION ); ?>[accent_color]" value="<?php echo esc_attr( (string) $s['accent_color'] ); ?>" />
                        </div>
                        <div class="hs-field-box">
                            <label for="hs_default_color_mode">Default Theme Mode</label>
                            <select id="hs_default_color_mode" name="<?php echo esc_attr( HS_MASTER_SETTINGS_OPTION ); ?>[default_color_mode]">
                                <option value="system" <?php selected( $s['default_color_mode'] ?? 'system', 'system' ); ?>>📱 Auto (Match Visitor Device Light/Dark)</option>
                                <option value="light" <?php selected( $s['default_color_mode'] ?? 'system', 'light' ); ?>>☀️ Light Mode Default</option>
                                <option value="dark" <?php selected( $s['default_color_mode'] ?? 'system', 'dark' ); ?>>🌙 Dark Mode Default</option>
                            </select>
                            <small>In Auto mode, phones on normal/light mode get clean white UI; phones in dark mode get dark UI.</small>
                        </div>
                        <?php
                        $layout_choices     = class_exists( '\HackersShikkhok\Theme\Core\DesignSystemManager' ) ? \HackersShikkhok\Theme\Core\DesignSystemManager::get_card_layout_options() : array( 'vertical_top' => 'Vertical Card', 'horizontal_left' => 'Horizontal Card' );
                        $sec_layout_choices = class_exists( '\HackersShikkhok\Theme\Core\DesignSystemManager' ) ? \HackersShikkhok\Theme\Core\DesignSystemManager::get_section_card_layout_options() : array( 'inherit' => 'Use Global Default Layout' ) + $layout_choices;
                        ?>
                        <div class="hs-field-box">
                            <label for="hs_card_layout_desktop">Global Desktop Post Card Design</label>
                            <select id="hs_card_layout_desktop" name="<?php echo esc_attr( HS_MASTER_SETTINGS_OPTION ); ?>[card_layout_desktop]">
                                <?php foreach ( $layout_choices as $lk => $llbl ) : ?>
                                    <option value="<?php echo esc_attr( $lk ); ?>" <?php selected( $s['card_layout_desktop'] ?? 'vertical_top', $lk ); ?>><?php echo esc_html( $llbl ); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="hs-field-box">
                            <label for="hs_card_layout_mobile">Global Mobile Post Card Design</label>
                            <select id="hs_card_layout_mobile" name="<?php echo esc_attr( HS_MASTER_SETTINGS_OPTION ); ?>[card_layout_mobile]">
                                <?php foreach ( $layout_choices as $lk => $llbl ) : ?>
                                    <option value="<?php echo esc_attr( $lk ); ?>" <?php selected( $s['card_layout_mobile'] ?? 'spotlight_right', $lk ); ?>><?php echo esc_html( $llbl ); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <?php
                        $gen_sec_cards = array(
                            'popular'   => array( 'Popular Posts', 'inherit', 'spotlight_right' ),
                            'latest'    => array( 'Latest Posts', 'inherit', 'spotlight_right' ),
                            'featured'  => array( 'Featured Posts', 'inherit', 'inherit' ),
                            'tutorials' => array( 'Tutorials Grid', 'inherit', 'inherit' ),
                            'pulse'     => array( 'Tech & Hardware Pulse', 'inherit', 'inherit' ),
                        );
                        foreach ( $gen_sec_cards as $sk => list( $slbl, $def_d, $def_m ) ) :
                            $d_name = 'card_layout_' . $sk . '_desktop';
                            $m_name = 'card_layout_' . $sk . '_mobile';
                        ?>
                            <div class="hs-field-box">
                                <label for="hs_<?php echo esc_attr( $d_name ); ?>"><?php echo esc_html( $slbl ); ?> — Desktop Card</label>
                                <select id="hs_<?php echo esc_attr( $d_name ); ?>" name="<?php echo esc_attr( HS_MASTER_SETTINGS_OPTION ); ?>[<?php echo esc_attr( $d_name ); ?>]">
                                    <?php foreach ( $sec_layout_choices as $lk => $llbl ) : ?>
                                        <option value="<?php echo esc_attr( $lk ); ?>" <?php selected( (string) ( $s[ $d_name ] ?? $def_d ), $lk ); ?>><?php echo esc_html( $llbl ); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="hs-field-box">
                                <label for="hs_<?php echo esc_attr( $m_name ); ?>"><?php echo esc_html( $slbl ); ?> — Mobile Card</label>
                                <select id="hs_<?php echo esc_attr( $m_name ); ?>" name="<?php echo esc_attr( HS_MASTER_SETTINGS_OPTION ); ?>[<?php echo esc_attr( $m_name ); ?>]">
                                    <?php foreach ( $sec_layout_choices as $lk => $llbl ) : ?>
                                        <option value="<?php echo esc_attr( $lk ); ?>" <?php selected( (string) ( $s[ $m_name ] ?? $def_m ), $lk ); ?>><?php echo esc_html( $llbl ); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        <?php endforeach; ?>
                        <div class="hs-field-box">
                            <label for="hs_featured_category">Featured Notice Category Slug</label>
                            <input type="text" id="hs_featured_category" name="<?php echo esc_attr( HS_MASTER_SETTINGS_OPTION ); ?>[featured_category]" value="<?php echo esc_attr( (string) $s['featured_category'] ); ?>" />
                        </div>
                        <div class="hs-field-box">
                            <label for="hs_featured_notices_count">Pinned Featured Notices Count</label>
                            <input type="number" min="1" max="8" id="hs_featured_notices_count" name="<?php echo esc_attr( HS_MASTER_SETTINGS_OPTION ); ?>[featured_notices_count]" value="<?php echo esc_attr( (string) ( $s['featured_notices_count'] ?? 2 ) ); ?>" />
                        </div>
                        <div class="hs-field-box">
                            <label for="hs_featured_tools_count">Homepage Tools Showcase Count</label>
                            <input type="number" min="4" max="24" id="hs_featured_tools_count" name="<?php echo esc_attr( HS_MASTER_SETTINGS_OPTION ); ?>[featured_tools_count]" value="<?php echo esc_attr( (string) ( $s['featured_tools_count'] ?? 8 ) ); ?>" />
                        </div>
                        <div class="hs-field-box">
                            <label for="hs_popular_posts_count">Sidebar Popular Posts Count</label>
                            <input type="number" min="1" max="24" id="hs_popular_posts_count" name="<?php echo esc_attr( HS_MASTER_SETTINGS_OPTION ); ?>[popular_posts_count]" value="<?php echo esc_attr( (string) $s['popular_posts_count'] ); ?>" />
                        </div>
                        <div class="hs-field-box">
                            <label for="hs_latest_posts_count">Latest Posts Initial Count</label>
                            <input type="number" min="1" max="30" id="hs_latest_posts_count" name="<?php echo esc_attr( HS_MASTER_SETTINGS_OPTION ); ?>[latest_posts_count]" value="<?php echo esc_attr( (string) $s['latest_posts_count'] ); ?>" />
                        </div>
                        <div class="hs-field-box">
                            <label for="hs_trending_posts_count">Trending Slider Posts Count</label>
                            <input type="number" min="1" max="12" id="hs_trending_posts_count" name="<?php echo esc_attr( HS_MASTER_SETTINGS_OPTION ); ?>[trending_posts_count]" value="<?php echo esc_attr( (string) ( $s['trending_posts_count'] ?? 6 ) ); ?>" />
                            <small>Number of posts rotating in the Homepage Trending Hero Slider (1–12).</small>
                        </div>
                        <div class="hs-field-box">
                            <label for="hs_qa_showcase_count">Sidebar Q&amp;A Count</label>
                            <input type="number" min="1" max="12" id="hs_qa_showcase_count" name="<?php echo esc_attr( HS_MASTER_SETTINGS_OPTION ); ?>[qa_showcase_count]" value="<?php echo esc_attr( (string) ( $s['qa_showcase_count'] ?? 4 ) ); ?>" />
                        </div>
                        <div class="hs-field-box">
                            <label for="hs_academy_courses_count">Academy Courses Showcase Count</label>
                            <input type="number" min="1" max="12" id="hs_academy_courses_count" name="<?php echo esc_attr( HS_MASTER_SETTINGS_OPTION ); ?>[academy_courses_count]" value="<?php echo esc_attr( (string) ( $s['academy_courses_count'] ?? 6 ) ); ?>" />
                        </div>
                        <div class="hs-field-box">
                            <label for="hs_top_contributors_count">Top Contributors Sidebar Count</label>
                            <input type="number" min="1" max="10" id="hs_top_contributors_count" name="<?php echo esc_attr( HS_MASTER_SETTINGS_OPTION ); ?>[top_contributors_count]" value="<?php echo esc_attr( (string) ( $s['top_contributors_count'] ?? 3 ) ); ?>" />
                        </div>
                        <div class="hs-field-box">
                            <label for="hs_tutorials_count">Latest Tutorials Count</label>
                            <input type="number" min="1" max="12" id="hs_tutorials_count" name="<?php echo esc_attr( HS_MASTER_SETTINGS_OPTION ); ?>[tutorials_count]" value="<?php echo esc_attr( (string) ( $s['tutorials_count'] ?? 4 ) ); ?>" />
                        </div>
                        <div class="hs-field-box">
                            <label for="hs_w_likes">Popular Score Weight: Likes</label>
                            <input type="number" step="0.1" min="0" id="hs_w_likes" name="<?php echo esc_attr( HS_MASTER_SETTINGS_OPTION ); ?>[popular_weight_likes]" value="<?php echo esc_attr( (string) $s['popular_weight_likes'] ); ?>" />
                        </div>
                        <div class="hs-field-box">
                            <label for="hs_w_comms">Popular Score Weight: Comments</label>
                            <input type="number" step="0.1" min="0" id="hs_w_comms" name="<?php echo esc_attr( HS_MASTER_SETTINGS_OPTION ); ?>[popular_weight_comments]" value="<?php echo esc_attr( (string) $s['popular_weight_comments'] ); ?>" />
                        </div>
                        <div class="hs-field-box">
                            <label for="hs_w_views">Popular Score Weight: Views</label>
                            <input type="number" step="0.1" min="0" id="hs_w_views" name="<?php echo esc_attr( HS_MASTER_SETTINGS_OPTION ); ?>[popular_weight_views]" value="<?php echo esc_attr( (string) $s['popular_weight_views'] ); ?>" />
                        </div>
                    </div>

                    <h3 class="hs-admin-subhead">🔥 Trending Hero Slider Management</h3>
                    <div class="hs-field-grid">
                        <div class="hs-field-box">
                            <label for="hs_trending_slider_source">Slide Content Source</label>
                            <select id="hs_trending_slider_source" name="<?php echo esc_attr( HS_MASTER_SETTINGS_OPTION ); ?>[trending_slider_source]">
                                <?php foreach ( array(
                                    'score'    => '🌐 Global Engagement Score (Views + Likes + Comments)',
                                    'views'    => '👁️ Most Viewed Posts',
                                    'comments' => '💬 Most Commented Discussions',
                                    'likes'    => '❤️ Most Liked Articles',
                                    'latest'   => '🕒 Latest Published Articles',
                                    'category' => '📁 Specific Category Slug',
                                    'curated'  => '📌 Specific Curated Post IDs',
                                ) as $src_val => $src_lbl ) : ?>
                                    <option value="<?php echo esc_attr( $src_val ); ?>" <?php selected( $s['trending_slider_source'] ?? 'score', $src_val ); ?>><?php echo esc_html( $src_lbl ); ?></option>
                                <?php endforeach; ?>
                            </select>
                            <small>Choose where Trending Slider posts are pulled from automatically.</small>
                        </div>
                        <div class="hs-field-box">
                            <label for="hs_trending_slider_post_types">Post Types Included</label>
                            <select id="hs_trending_slider_post_types" name="<?php echo esc_attr( HS_MASTER_SETTINGS_OPTION ); ?>[trending_slider_post_types]">
                                <?php foreach ( array(
                                    'all_editorial'  => 'All Editorial Content (Blog, Tutorials, Cyber, Reviews, News)',
                                    'post_only'      => 'Standard Blog Posts Only',
                                    'tutorials_only' => 'Tutorials Only',
                                ) as $pt_val => $pt_lbl ) : ?>
                                    <option value="<?php echo esc_attr( $pt_val ); ?>" <?php selected( $s['trending_slider_post_types'] ?? 'all_editorial', $pt_val ); ?>><?php echo esc_html( $pt_lbl ); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="hs-field-box">
                            <label for="hs_trending_slider_category">Priority Category Slug</label>
                            <input type="text" id="hs_trending_slider_category" name="<?php echo esc_attr( HS_MASTER_SETTINGS_OPTION ); ?>[trending_slider_category]" value="<?php echo esc_attr( (string) ( $s['trending_slider_category'] ?? '' ) ); ?>" placeholder="e.g. cybersecurity or notice" />
                            <small>Used when Source is Specific Category Slug.</small>
                        </div>
                        <div class="hs-field-box">
                            <label for="hs_trending_slider_post_ids">Pinned / Curated Post IDs</label>
                            <input type="text" id="hs_trending_slider_post_ids" name="<?php echo esc_attr( HS_MASTER_SETTINGS_OPTION ); ?>[trending_slider_post_ids]" value="<?php echo esc_attr( (string) ( $s['trending_slider_post_ids'] ?? '' ) ); ?>" placeholder="e.g. 101, 205, 318" />
                            <small>Comma-separated Post IDs to pin first (or exclusively in Curated mode).</small>
                        </div>
                        <div class="hs-field-box">
                            <label for="hs_trending_slider_autoplay_sec">Auto-Slide Duration (Seconds)</label>
                            <input type="number" min="2" max="20" id="hs_trending_slider_autoplay_sec" name="<?php echo esc_attr( HS_MASTER_SETTINGS_OPTION ); ?>[trending_slider_autoplay_sec]" value="<?php echo esc_attr( (string) ( $s['trending_slider_autoplay_sec'] ?? 5 ) ); ?>" />
                            <small>Seconds before bottom progress bar fills and advances to next slide.</small>
                        </div>
                    </div>

                    <h3 class="hs-admin-subhead">Top Urgent Notice Bar &amp; Homepage Hero Copy</h3>
                    <div class="hs-field-grid">
                        <div class="hs-field-box">
                            <label for="hs_top_notice_badge">Top Notice Badge</label>
                            <input type="text" id="hs_top_notice_badge" name="<?php echo esc_attr( HS_MASTER_SETTINGS_OPTION ); ?>[top_notice_badge]" value="<?php echo esc_attr( (string) ( $s['top_notice_badge'] ?? 'LIVE' ) ); ?>" />
                        </div>
                        <div class="hs-field-box">
                            <label for="hs_top_notice_text">Top Notice Message</label>
                            <input type="text" id="hs_top_notice_text" name="<?php echo esc_attr( HS_MASTER_SETTINGS_OPTION ); ?>[top_notice_text]" value="<?php echo esc_attr( (string) ( $s['top_notice_text'] ?? '' ) ); ?>" />
                        </div>
                        <div class="hs-field-box">
                            <label for="hs_top_notice_cta">Top Notice Button Text</label>
                            <input type="text" id="hs_top_notice_cta" name="<?php echo esc_attr( HS_MASTER_SETTINGS_OPTION ); ?>[top_notice_cta]" value="<?php echo esc_attr( (string) ( $s['top_notice_cta'] ?? 'এক্সপ্লোর করুন →' ) ); ?>" />
                        </div>
                        <div class="hs-field-box">
                            <label for="hs_top_notice_url">Top Notice Link URL</label>
                            <input type="text" id="hs_top_notice_url" name="<?php echo esc_attr( HS_MASTER_SETTINGS_OPTION ); ?>[top_notice_url]" value="<?php echo esc_attr( (string) ( $s['top_notice_url'] ?? '/tools/' ) ); ?>" />
                        </div>
                        <div class="hs-field-box">
                            <label for="hs_hero_kicker">Hero Kicker Badge</label>
                            <input type="text" id="hs_hero_kicker" name="<?php echo esc_attr( HS_MASTER_SETTINGS_OPTION ); ?>[home_hero_kicker]" value="<?php echo esc_attr( (string) ( $s['home_hero_kicker'] ?? '' ) ); ?>" />
                        </div>
                        <div class="hs-field-box">
                            <label for="hs_hero_title">Hero Headline (H1)</label>
                            <input type="text" id="hs_hero_title" name="<?php echo esc_attr( HS_MASTER_SETTINGS_OPTION ); ?>[home_hero_title]" value="<?php echo esc_attr( (string) ( $s['home_hero_title'] ?? '' ) ); ?>" />
                        </div>
                        <div class="hs-field-box">
                            <label for="hs_hero_subtitle">Hero Subtitle</label>
                            <input type="text" id="hs_hero_subtitle" name="<?php echo esc_attr( HS_MASTER_SETTINGS_OPTION ); ?>[home_hero_subtitle]" value="<?php echo esc_attr( (string) ( $s['home_hero_subtitle'] ?? '' ) ); ?>" />
                        </div>
                    </div>

                    <h3 class="hs-admin-subhead">Homepage Section Switches (4 Pillars Architecture)</h3>
                    <div class="hs-toggle-grid">
                        <?php
                        hs_render_toggle_card( 'top_notice_enabled', 'Top Urgent Notice Bar', 'Displays the dismissible announcement bar above the header with pulsing live dot.', $s );
                        hs_render_toggle_card( 'home_show_search_bar', 'Homepage Search Box Card', 'Displays the sleek elevated voice & instant Search Card on homepage above Featured/Latest Posts.', $s );
                        hs_render_toggle_card( 'home_show_hero_shortcuts', 'Hero Quick Navigation & Action Grid', 'Shows the Hero CTAs, Scoped Search Bar, Featured Pinned Notices & Trending Carousel.', $s );
                        hs_render_toggle_card( 'home_show_ecosystem_bar', '4-Card Ecosystem Stat Strip', 'Shows the 4 interactive pillar cards (Courses, Tools, Articles, Q&A) below the Hero.', $s );
                        hs_render_toggle_card( 'home_show_trending_slider', 'Hero Trending Posts Slider', 'Displays high-velocity trending posts carousel with pause-on-hover inside Hero.', $s );
                        hs_render_toggle_card( 'home_show_featured_notices', 'Admin Pinned Featured Notices', 'Shows admin-curated bulletins and priority editorial notices in Hero.', $s );
                        hs_render_toggle_card( 'home_show_featured_tools', 'Tool Hub Showcase (Category Tabs)', 'Shows top verified browser tools with live category tabs and deep linking to /tools/.', $s );
                        hs_render_toggle_card( 'home_show_academy_courses', 'Academy Courses Showcase (Tabs)', 'Shows interactive LMS courses grid with filter tabs and deep linking to /courses/.', $s );
                        hs_render_toggle_card( 'home_show_latest_feed', '70% Left Column: Latest Posts Feed', 'Displays chronological posts feed with category tabs and AJAX Load More.', $s );
                        hs_render_toggle_card( 'home_show_popular_posts', '30% Sidebar: Top Popular Posts', 'Shows ranked high-engagement posts inside the sticky right sidebar.', $s );
                        hs_render_toggle_card( 'home_show_qa_showcase', '30% Sidebar: Community Q&A Highlight', 'Shows recent forum questions, solved badges, and Ask Question button.', $s );
                        hs_render_toggle_card( 'home_show_community_leaderboard', '30% Sidebar: Top Contributors', 'Shows top community researchers, writers, and XP leaders.', $s );
                        hs_render_toggle_card( 'home_show_categories', 'Knowledge Faculties & Categories Grid', 'Shows live DB-backed technology pillars (excludes Uncategorized).', $s );
                        hs_render_toggle_card( 'home_show_tutorials', 'Latest Tutorials & Engineering Guides', 'Shows in-depth technical guides with read-time metrics.', $s );
                        hs_render_toggle_card( 'home_show_video_hub', 'Video Learning Center', 'Displays @HackersShikkhok video lessons & tutorials hub.', $s );
                        hs_render_toggle_card( 'home_show_author_cta', 'Bottom Author & Community CTA Banner', 'Shows the writer recruitment banner above the footer.', $s );
                        hs_render_toggle_card( 'enable_ai_voice_reader', 'AI Voice Master Reader', 'Shows full-page speech synthesis bar in homepage hero.', $s );
                        hs_render_toggle_card( 'enable_stories_bar', '24h Cyber Stories Bar', 'Displays ephemeral member stories bar in header for logged-in members on Home.', $s );
                        hs_render_toggle_card( 'enable_notifications_bell', 'Real-Time Notification Bell', 'Enables live AJAX notification drawer in header.', $s );
                        ?>
                    </div>
                </div>

            <?php elseif ( 'content_single' === $active_tab ) : ?>
                <div class="hs-admin-card">
                    <h2>Single Post &amp; Reading Experience Controls</h2>
                    <p style="color:#94a3b8; font-size:13px; margin-bottom:18px;">Fine-tune single article cards, interactive table of contents, floating engagement buttons, author profiles, and AdSense placement.</p>
                    
                    <div class="hs-field-grid" style="margin-bottom:20px;">
                        <div class="hs-field-box">
                            <label for="hs_related_posts_count">Related Articles Count</label>
                            <input type="number" min="1" max="9" id="hs_related_posts_count" name="<?php echo esc_attr( HS_MASTER_SETTINGS_OPTION ); ?>[related_posts_count]" value="<?php echo esc_attr( (string) ( $s['related_posts_count'] ?? 3 ) ); ?>" />
                            <small>Recommended: 3 to 6 articles.</small>
                        </div>
                    </div>

                    <div class="hs-toggle-grid">
                        <?php
                        hs_render_toggle_card( 'enable_toc', 'Interactive Table of Contents (ToC)', 'Automatically generates collapsible table of contents from article headings (H2, H3) with smooth scrolling.', $s );
                        hs_render_toggle_card( 'enable_sticky_action_bar', 'Sticky / Floating Engagement Dock', 'Provides Like (❤️), Bookmark (🔖), Views (👁️), Comments (💬), Share (🔗), and Report (⚠️) actions.', $s );
                        hs_render_toggle_card( 'enable_author_box', 'Author Profile Showcase Box', 'Displays author avatar, operative badge, bio, social profiles, and follow button below content.', $s );
                        hs_render_toggle_card( 'enable_related_posts', 'Related Articles Recommendation Grid', 'Recommends contextually relevant articles based on categories and tags.', $s );
                        hs_render_toggle_card( 'enable_code_copy_button', '1-Click Code Copy Button & Header', 'Enriches code blocks with programming language badge, terminal dots, and 1-click clipboard copy with feedback.', $s );
                        hs_render_toggle_card( 'enable_report_modal', 'Content Report & Moderation Modal', 'Allows users to report spam, inaccurate information, or broken code directly to moderators.', $s );
                        hs_render_toggle_card( 'enable_mid_article_ad', 'Mid-Article In-Content AdSense Slot', 'Injects a policy-compliant responsive AdSense display unit between paragraphs.', $s );
                        ?>
                    </div>
                </div>

            <?php elseif ( 'modules' === $active_tab ) : ?>
                <div class="hs-admin-card">
                    <h2>Modular Feature Switches (Disable Unused Modules for Zero Overhead)</h2>
                    <div class="hs-toggle-grid">
                        <?php
                        $modules_meta = array(
                            'mod_tools_engine'     => array( 'Verified Developer Tools Engine', 'AdSense-safe verified algorithmic/WebCrypto tool directory & quarantine engine.' ),
                            'mod_css_rgb_lab'      => array( 'CSS / RGB Neon Lab', 'Interactive CSS gradient, shadow & neon generators.' ),
                            'mod_live_demo'        => array( 'Live Sandbox Preview', 'Sandboxed HTML/CSS/JS live demo runner.' ),
                            'mod_code_library'     => array( 'Code Library & Editor', 'Syntax highlighted snippets & code validator.' ),
                            'mod_academy_lms'      => array( 'Cyber Academy LMS', 'Courses, lessons, progress tracking, certificates & SVG diagrams.' ),
                            'mod_ctf_engine'       => array( 'CTF Flag & Lab Engine', 'Capture-the-Flag server verification & Scholar XP rewards.' ),
                            'mod_wallet_economy'   => array( 'Wallet & Payment Webhooks', 'BDT ledger, XP ranks, bKash/Nagad/SSLCommerz HMAC webhooks.' ),
                            'mod_post_pay_counter' => array( 'PostPay Author Earnings', 'Author view/engagement payout calculations.' ),
                            'mod_community_social' => array( 'Universal Social & Stories', 'Follow, like, bookmarks, Q&A forum, gamification & stories.' ),
                            'mod_security_saas'    => array( 'Cyber Command & Security SaaS', 'Passive auditor, CVE intelligence & red team portal.' ),
                            'mod_device_games_lab' => array( 'Device, IoT & Games Lab', 'Hardware/IoT telemetry, CNC lab & interactive browser games.' ),
                            'mod_platform_centers' => array( 'Platform Centers & App Maker', 'Multi-studio creator hub & generated app CPT integration.' ),
                            'mod_youtube'          => array( 'YouTube Academy Companion', '@HackersShikkhok channel hub & post companion video box.' ),
                            'mod_github'           => array( 'GitHub Sync Integration', 'Repository metadata & snippet integration.' ),
                            'mod_downloads'        => array( 'Secure Download Manager', 'Protected asset & tool package delivery.' ),
                            'mod_user_submissions' => array( 'User Content Submissions', 'Frontend contributor post & tool submission flow.' ),
                        );
                        foreach ( $modules_meta as $key => list( $title, $desc ) ) {
                            hs_render_toggle_card( $key, $title, $desc, $s );
                        }
                        ?>
                    </div>
                </div>

            <?php elseif ( 'ai' === $active_tab ) : ?>
                <div class="hs-admin-card">
                    <h2>AI Engines, API Keys &amp; Autopilot Governance</h2>
                    <div class="hs-danger-zone">
                        <?php hs_render_toggle_card( 'emergency_kill_switch', '🚨 Global Emergency Kill Switch', 'Immediately halts all AI Autopilots, AI Tutor & automated content generation.', $s ); ?>
                    </div>
                    <div class="hs-toggle-grid" style="margin-bottom:20px;">
                        <?php
                        hs_render_toggle_card( 'enable_ai_autopilot', 'AI Autopilot Pipeline', 'Enables automated curriculum, article & quality-gated content generation.', $s );
                        hs_render_toggle_card( 'enable_ai_tutor', 'AI Cyber Tutor REST Assistant', 'Enables interactive AI tutor endpoint in Academy & Tools.', $s );
                        ?>
                    </div>
                    <div class="hs-field-grid">
                        <div class="hs-field-box">
                            <label for="hs_gemini_key">Gemini API Key (Supports AQ. &amp; AIzaSy)</label>
                            <input type="password" id="hs_gemini_key" name="<?php echo esc_attr( HS_MASTER_SETTINGS_OPTION ); ?>[gemini_api_key]" value="<?php echo esc_attr( (string) $s['gemini_api_key'] ); ?>" autocomplete="off" />
                            <?php $pool_cnt = class_exists( '\\HackersShikkhok\\Theme\\Modules\\AI\\ApiRotationManager' ) ? \HackersShikkhok\Theme\Modules\AI\ApiRotationManager::count_total_active_keys() : 0; ?>
                            <small>Stored securely &amp; auto-synced into 2D Rotation Pool (<?php echo (int) $pool_cnt; ?> active key(s) loaded). <a href="<?php echo esc_url( admin_url( 'admin.php?page=hs-api-rotator' ) ); ?>">Manage 10+ Rotation Keys →</a></small>
                        </div>
                        <div class="hs-field-box">
                            <label for="hs_openai_key">OpenAI API Key (Fallback)</label>
                            <input type="password" id="hs_openai_key" name="<?php echo esc_attr( HS_MASTER_SETTINGS_OPTION ); ?>[openai_api_key]" value="<?php echo esc_attr( (string) $s['openai_api_key'] ); ?>" autocomplete="off" />
                        </div>
                        <div class="hs-field-box">
                            <label for="hs_claude_key">Anthropic Claude API Key (Fallback)</label>
                            <input type="password" id="hs_claude_key" name="<?php echo esc_attr( HS_MASTER_SETTINGS_OPTION ); ?>[claude_api_key]" value="<?php echo esc_attr( (string) $s['claude_api_key'] ); ?>" autocomplete="off" />
                        </div>
                        <div class="hs-field-box">
                            <label for="hs_pub_mode">Autopilot Publishing Mode</label>
                            <select id="hs_pub_mode" name="<?php echo esc_attr( HS_MASTER_SETTINGS_OPTION ); ?>[autopilot_publishing_mode]">
                                <?php foreach ( array( 'draft_first' => 'Draft First (Safest)', 'review_required' => 'Pending Review', 'auto_publish' => 'Auto Publish if Quality Gate Passes' ) as $val => $lbl ) : ?>
                                    <option value="<?php echo esc_attr( $val ); ?>" <?php selected( $s['autopilot_publishing_mode'], $val ); ?>><?php echo esc_html( $lbl ); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="hs-field-box">
                            <label for="hs_min_qual">Minimum Quality Gate Score (50–100)</label>
                            <input type="number" min="50" max="100" id="hs_min_qual" name="<?php echo esc_attr( HS_MASTER_SETTINGS_OPTION ); ?>[autopilot_min_quality]" value="<?php echo esc_attr( (string) $s['autopilot_min_quality'] ); ?>" />
                        </div>
                        <div class="hs-field-box">
                            <label for="hs_ai_limit">Daily AI Request Cap</label>
                            <input type="number" min="10" max="10000" id="hs_ai_limit" name="<?php echo esc_attr( HS_MASTER_SETTINGS_OPTION ); ?>[ai_daily_request_limit]" value="<?php echo esc_attr( (string) $s['ai_daily_request_limit'] ); ?>" />
                        </div>
                    </div>
                </div>

            <?php elseif ( 'seo' === $active_tab ) : ?>
                <div class="hs-admin-card">
                    <h2>Technical SEO, Sitemaps, Instant Indexing &amp; AdSense</h2>
                    <div class="hs-toggle-grid" style="margin-bottom:20px;">
                        <?php
                        hs_render_toggle_card( 'enable_schema_jsonld', 'Schema.org JSON-LD', 'Outputs structured WebSite, SoftwareApplication & Course schemas.', $s );
                        hs_render_toggle_card( 'enable_og_meta', 'OpenGraph & Meta Descriptions', 'Outputs clean social cards and dynamic descriptions in wp_head.', $s );
                        hs_render_toggle_card( 'enable_xml_sitemap', 'Native XML Sitemaps & Indexing', 'Enables multilingual XML sitemaps and IndexNow/GSC ping engine.', $s );
                        hs_render_toggle_card( 'enable_auto_linking', 'Internal Auto-Linker', 'Automatically links relevant tutorials, tools, and courses.', $s );
                        hs_render_toggle_card( 'enable_auto_ads_txt', 'Auto /ads.txt Endpoint', 'Serves verified AdSense publisher line at /ads.txt automatically.', $s );
                        ?>
                    </div>
                    <div class="hs-field-grid">
                        <div class="hs-field-box">
                            <label for="hs_gsc_token">Google Search Console Verification Token</label>
                            <input type="text" id="hs_gsc_token" name="<?php echo esc_attr( HS_MASTER_SETTINGS_OPTION ); ?>[gsc_verification_token]" value="<?php echo esc_attr( (string) $s['gsc_verification_token'] ); ?>" placeholder="google-site-verification token" />
                        </div>
                        <div class="hs-field-box">
                            <label for="hs_indexnow_key">IndexNow API Key</label>
                            <input type="text" id="hs_indexnow_key" name="<?php echo esc_attr( HS_MASTER_SETTINGS_OPTION ); ?>[indexnow_api_key]" value="<?php echo esc_attr( (string) $s['indexnow_api_key'] ); ?>" />
                        </div>
                        <div class="hs-field-box">
                            <label for="hs_adsense_id">Google AdSense Publisher ID</label>
                            <input type="text" id="hs_adsense_id" name="<?php echo esc_attr( HS_MASTER_SETTINGS_OPTION ); ?>[adsense_publisher_id]" value="<?php echo esc_attr( (string) $s['adsense_publisher_id'] ); ?>" placeholder="pub-xxxxxxxxxxxxxxxx" />
                        </div>
                    </div>
                </div>

            <?php elseif ( 'security' === $active_tab ) : ?>
                <div class="hs-admin-card">
                    <h2>Security Hardening, Branded Auth &amp; API Rate Limits</h2>
                    <div class="hs-toggle-grid" style="margin-bottom:20px;">
                        <?php
                        hs_render_toggle_card( 'enable_content_lock', 'Content Protection Lock', 'Protects premium academy & course materials.', $s );
                        hs_render_toggle_card( 'enable_video_shield', 'Video Stream Shield', 'Secures course video embeds and token verification.', $s );
                        hs_render_toggle_card( 'enable_branded_auth', 'Native Branded Auth Pages', 'Customizes WordPress login & registration UI.', $s );
                        hs_render_toggle_card( 'enable_branded_email', 'Native Branded HTML Emails', 'Wraps transactional WordPress emails in HackersShikkhok template.', $s );
                        hs_render_toggle_card( 'enable_passkey_geo', 'Passkey & Geo Security', 'Enables WebAuthn passkeys & Bangladesh 64-district geo profile mapping.', $s );
                        hs_render_toggle_card( 'smtp_enabled', 'Use Authenticated SMTP Transport', 'Recommended on hosts where PHP mail() is disabled. Routes wp_mail() cleanly through SMTP without fatals.', $s );
                        ?>
                    </div>
                    <div class="hs-field-grid">
                        <div class="hs-field-box">
                            <label for="hs_rate_limit">REST API Rate Limit (Requests / Minute)</label>
                            <input type="number" min="10" max="5000" id="hs_rate_limit" name="<?php echo esc_attr( HS_MASTER_SETTINGS_OPTION ); ?>[rest_rate_limit_rpm]" value="<?php echo esc_attr( (string) $s['rest_rate_limit_rpm'] ); ?>" />
                        </div>
                        <div class="hs-field-box">
                            <label for="hs_smtp_host">SMTP Host</label>
                            <input type="text" id="hs_smtp_host" name="<?php echo esc_attr( HS_MASTER_SETTINGS_OPTION ); ?>[smtp_host]" value="<?php echo esc_attr( (string) ( $s['smtp_host'] ?? '' ) ); ?>" placeholder="smtp.gmail.com or mail.yourdomain.com" />
                        </div>
                        <div class="hs-field-box">
                            <label for="hs_smtp_port">SMTP Port</label>
                            <input type="number" min="1" max="65535" id="hs_smtp_port" name="<?php echo esc_attr( HS_MASTER_SETTINGS_OPTION ); ?>[smtp_port]" value="<?php echo esc_attr( (string) ( $s['smtp_port'] ?? 587 ) ); ?>" />
                        </div>
                        <div class="hs-field-box">
                            <label for="hs_smtp_enc">Encryption</label>
                            <select id="hs_smtp_enc" name="<?php echo esc_attr( HS_MASTER_SETTINGS_OPTION ); ?>[smtp_encryption]">
                                <option value="tls" <?php selected( (string) ( $s['smtp_encryption'] ?? 'tls' ), 'tls' ); ?>>STARTTLS (Port 587)</option>
                                <option value="ssl" <?php selected( (string) ( $s['smtp_encryption'] ?? 'tls' ), 'ssl' ); ?>>SSL/TLS (Port 465)</option>
                                <option value="none" <?php selected( (string) ( $s['smtp_encryption'] ?? 'tls' ), 'none' ); ?>>None</option>
                            </select>
                        </div>
                        <div class="hs-field-box">
                            <label for="hs_smtp_user">SMTP Username</label>
                            <input type="text" id="hs_smtp_user" name="<?php echo esc_attr( HS_MASTER_SETTINGS_OPTION ); ?>[smtp_username]" value="<?php echo esc_attr( (string) ( $s['smtp_username'] ?? '' ) ); ?>" autocomplete="off" />
                        </div>
                        <div class="hs-field-box">
                            <label for="hs_smtp_pass">SMTP Password / App Password</label>
                            <input type="password" id="hs_smtp_pass" name="<?php echo esc_attr( HS_MASTER_SETTINGS_OPTION ); ?>[smtp_password]" value="" placeholder="<?php echo ! empty( $s['smtp_password'] ) ? '•••••••• (Saved — leave blank to keep)' : 'Enter SMTP password'; ?>" autocomplete="new-password" />
                            <?php if ( ! empty( $s['smtp_password'] ) ) : ?>
                                <label style="display:inline-flex;align-items:center;gap:5px;margin-top:5px;font-size:11.5px;color:#b45309;">
                                    <input type="checkbox" name="<?php echo esc_attr( HS_MASTER_SETTINGS_OPTION ); ?>[smtp_clear_password]" value="1" /> Clear saved SMTP password
                                </label>
                            <?php endif; ?>
                        </div>
                        <div class="hs-field-box">
                            <label for="hs_smtp_from_email">From Email</label>
                            <input type="email" id="hs_smtp_from_email" name="<?php echo esc_attr( HS_MASTER_SETTINGS_OPTION ); ?>[smtp_from_email]" value="<?php echo esc_attr( (string) ( $s['smtp_from_email'] ?? 'admin@hackersshikkhok.com' ) ); ?>" />
                        </div>
                        <div class="hs-field-box">
                            <label for="hs_smtp_from_name">From Name</label>
                            <input type="text" id="hs_smtp_from_name" name="<?php echo esc_attr( HS_MASTER_SETTINGS_OPTION ); ?>[smtp_from_name]" value="<?php echo esc_attr( (string) ( $s['smtp_from_name'] ?? 'HackersShikkhok' ) ); ?>" />
                        </div>
                    </div>
                </div>

            <?php elseif ( 'performance' === $active_tab ) : ?>
                <div class="hs-admin-card">
                    <h2>Speed, Transient Caching &amp; Core Web Vitals</h2>
                    <div class="hs-toggle-grid" style="margin-bottom:20px;">
                        <?php
                        hs_render_toggle_card( 'enable_transient_cache', 'Transient Query Caching', 'Caches homepage queries, popular scores, and tool catalogs for ultra-fast TTFB.', $s );
                        hs_render_toggle_card( 'conditional_assets_only', 'Strict Conditional Asset Loading', 'Enqueues Tools, Code, Live Demo & LMS CSS/JS only on active routes.', $s );
                        hs_render_toggle_card( 'defer_non_critical_js', 'Defer Non-Critical JavaScript', 'Adds HTML defer strategy to reduce render-blocking JS.', $s );
                        hs_render_toggle_card( 'disable_wp_emojis', 'Disable Core WP Emoji Bloat', 'Removes extra emoji JS/CSS requests on every page.', $s );
                        ?>
                    </div>
                    <div class="hs-field-grid">
                        <div class="hs-field-box">
                            <label for="hs_cache_ttl">Transient Cache TTL (Seconds)</label>
                            <input type="number" min="60" max="86400" id="hs_cache_ttl" name="<?php echo esc_attr( HS_MASTER_SETTINGS_OPTION ); ?>[cache_ttl_seconds]" value="<?php echo esc_attr( (string) $s['cache_ttl_seconds'] ); ?>" />
                            <small>Recommended: 300 to 1800 seconds. Automatically purged on post save.</small>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

            <?php submit_button( '💾 Save Settings' ); ?>
        </form>
        <?php endif; ?>

        <?php if ( 'security' === $active_tab ) : ?>
            <div class="hs-admin-card">
                <h2>✉️ Test Email &amp; SMTP Delivery</h2>
                <p style="font-size:13px;color:#64748b;margin-top:0;">Verify email delivery cleanly without triggering server <code>mail()</code> errors.</p>
                <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:flex;gap:10px;flex-wrap:wrap;align-items:center;">
                    <input type="hidden" name="action" value="hs_maintenance_action" />
                    <input type="hidden" name="hs_action" value="test_smtp" />
                    <?php wp_nonce_field( 'hs_maintenance_nonce_action', 'hs_maintenance_nonce' ); ?>
                    <input type="email" name="hs_test_email_to" value="<?php echo esc_attr( (string) get_option( 'admin_email' ) ); ?>" class="regular-text" required />
                    <button type="submit" class="button button-primary">✉️ Send Test Email</button>
                </form>
            </div>
        <?php endif; ?>

        <?php if ( 'performance' === $active_tab ) : ?>
            <div class="hs-admin-card">
                <h2>One-Click Maintenance Actions</h2>
                <div style="display:flex;gap:12px;flex-wrap:wrap;">
                    <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
                        <input type="hidden" name="action" value="hs_maintenance_action" />
                        <input type="hidden" name="hs_action" value="purge_cache" />
                        <?php wp_nonce_field( 'hs_maintenance_nonce_action', 'hs_maintenance_nonce' ); ?>
                        <button type="submit" class="button button-secondary">🧹 Purge All Theme Transients &amp; Cache</button>
                    </form>
                    <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
                        <input type="hidden" name="action" value="hs_maintenance_action" />
                        <input type="hidden" name="hs_action" value="sync_pages" />
                        <?php wp_nonce_field( 'hs_maintenance_nonce_action', 'hs_maintenance_nonce' ); ?>
                        <button type="submit" class="button button-primary">🔄 Sync Permanent Pages &amp; Flush Rewrite Rules</button>
                    </form>
                </div>
            </div>
        <?php endif; ?>
    </div>
    <?php
}

function hs_render_toggle_card( string $key, string $title, string $desc, array $settings ): void {
    $checked = ! empty( $settings[ $key ] );
    $id      = 'hs_toggle_' . $key;
    ?>
    <div class="hs-toggle-item">
        <div>
            <label for="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $title ); ?></label>
            <small><?php echo esc_html( $desc ); ?></small>
        </div>
        <input type="checkbox"
               id="<?php echo esc_attr( $id ); ?>"
               name="<?php echo esc_attr( HS_MASTER_SETTINGS_OPTION . '[' . $key . ']' ); ?>"
               value="1"
               <?php checked( $checked ); ?> />
    </div>
    <?php
}
