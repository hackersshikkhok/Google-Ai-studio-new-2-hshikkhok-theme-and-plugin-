<?php
/**
 * Modular Homepage Sections Manager, Separate Submenus & WP Dashboard Widgets.
 * Provides dedicated, non-cluttered admin screens and Dashboard widgets for:
 *  - Numeric Homepage Section Ordering (1, 2, 3...) & Show/Hide Toggles
 *  - Featured Posts (Category Selector + Interactive Post Picker)
 *  - Popular Posts, Latest Posts, Categories Grid, Community Q&A, Tools Center, Courses
 *
 * Syncs cleanly with hs_theme_master_settings, DesignSystemManager (Live + Draft), and cache purger.
 *
 * @package HackersShikkhok\Theme\Admin
 */

declare(strict_types=1);

namespace HackersShikkhok\Theme\Admin;

use HackersShikkhok\Theme\Core\DesignSystemManager;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class HomepageModularAdmin {

    public const NONCE_ACTION = 'hs_modular_homepage_save';
    public const AJAX_ACTION  = 'hs_get_posts_by_category';

    /**
     * Register admin menus, dashboard widgets, post handlers, and AJAX endpoints.
     */
    public static function register(): void {
        add_action( 'admin_menu', array( self::class, 'register_menus' ), 9 );
        add_action( 'wp_dashboard_setup', array( self::class, 'register_dashboard_widgets' ) );
        add_action( 'admin_post_hs_save_modular_section', array( self::class, 'handle_save' ) );
        add_action( 'wp_ajax_' . self::AJAX_ACTION, array( self::class, 'ajax_get_posts_by_category' ) );
    }

    /**
     * Register dedicated Homepage Builder top-level menu with separate clean submenus per section.
     */
    public static function register_menus(): void {
        add_menu_page(
            __( 'Homepage Sections & Order', 'hackersshikkhok-theme' ),
            __( 'Homepage Builder', 'hackersshikkhok-theme' ),
            'manage_options',
            'hs-homepage-manager',
            array( self::class, 'render_sections_order_page' ),
            'dashicons-layout',
            3
        );

        add_submenu_page(
            'hs-homepage-manager',
            __( 'Section Order (1, 2, 3...)', 'hackersshikkhok-theme' ),
            __( '1. Section Order (1,2,3)', 'hackersshikkhok-theme' ),
            'manage_options',
            'hs-homepage-manager',
            array( self::class, 'render_sections_order_page' )
        );

        add_submenu_page(
            'hs-homepage-manager',
            __( 'Featured Posts Selector', 'hackersshikkhok-theme' ),
            __( '2. Featured Posts', 'hackersshikkhok-theme' ),
            'manage_options',
            'hs-sec-featured',
            array( self::class, 'render_featured_page' )
        );

        add_submenu_page(
            'hs-homepage-manager',
            __( 'Popular Posts Settings', 'hackersshikkhok-theme' ),
            __( '3. Popular Posts', 'hackersshikkhok-theme' ),
            'manage_options',
            'hs-sec-popular',
            array( self::class, 'render_popular_page' )
        );

        add_submenu_page(
            'hs-homepage-manager',
            __( 'Latest Posts Settings', 'hackersshikkhok-theme' ),
            __( '4. Latest Posts', 'hackersshikkhok-theme' ),
            'manage_options',
            'hs-sec-latest',
            array( self::class, 'render_latest_page' )
        );

        add_submenu_page(
            'hs-homepage-manager',
            __( 'Categories Grid Settings', 'hackersshikkhok-theme' ),
            __( '5. Categories Cards', 'hackersshikkhok-theme' ),
            'manage_options',
            'hs-sec-categories',
            array( self::class, 'render_categories_page' )
        );

        add_submenu_page(
            'hs-homepage-manager',
            __( 'Community Q&A Settings', 'hackersshikkhok-theme' ),
            __( '6. Community Q&A', 'hackersshikkhok-theme' ),
            'manage_options',
            'hs-sec-qa',
            array( self::class, 'render_qa_page' )
        );

        add_submenu_page(
            'hs-homepage-manager',
            __( 'Tools Center Settings', 'hackersshikkhok-theme' ),
            __( '7. Tools Center', 'hackersshikkhok-theme' ),
            'manage_options',
            'hs-sec-tools',
            array( self::class, 'render_tools_page' )
        );

        add_submenu_page(
            'hs-homepage-manager',
            __( 'Courses Showcase Settings', 'hackersshikkhok-theme' ),
            __( '8. Courses', 'hackersshikkhok-theme' ),
            'manage_options',
            'hs-sec-courses',
            array( self::class, 'render_courses_page' )
        );

        add_submenu_page(
            'hs-homepage-manager',
            __( 'Leaderboard Section Settings', 'hackersshikkhok-theme' ),
            __( '9. Leaderboard (Up/Down)', 'hackersshikkhok-theme' ),
            'manage_options',
            'hs-sec-leaderboard',
            array( self::class, 'render_leaderboard_page' )
        );
    }

    /**
     * Register separate modular WordPress Dashboard widgets.
     */
    public static function register_dashboard_widgets(): void {
        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }

        wp_add_dashboard_widget(
            'hs_dash_homepage_order',
            __( 'Homepage Sections & Order (1, 2, 3...)', 'hackersshikkhok-theme' ),
            array( self::class, 'render_dash_order_widget' )
        );

        wp_add_dashboard_widget(
            'hs_dash_featured_posts',
            __( 'Featured Posts (Category & Post Picker)', 'hackersshikkhok-theme' ),
            array( self::class, 'render_dash_featured_widget' )
        );

        wp_add_dashboard_widget(
            'hs_dash_editorial_feeds',
            __( 'Popular, Latest & Categories Controls', 'hackersshikkhok-theme' ),
            array( self::class, 'render_dash_feeds_widget' )
        );

        wp_add_dashboard_widget(
            'hs_dash_community_tools_courses',
            __( 'Community Q&A, Tools Center & Courses', 'hackersshikkhok-theme' ),
            array( self::class, 'render_dash_hubs_widget' )
        );
    }

    /**
     * Map section key => dedicated submenu page slug & master setting key.
     *
     * @return array<string,array{page:string,vis_key:string,title:string,icon:string}>
     */
    public static function get_section_meta_map(): array {
        return array(
            'featured_spotlight'  => array( 'page' => 'hs-sec-featured', 'vis_key' => 'home_show_featured_notices', 'title' => 'Featured Posts', 'icon' => '⭐' ),
            'popular_posts'       => array( 'page' => 'hs-sec-popular', 'vis_key' => 'home_show_popular_posts', 'title' => 'Popular Posts', 'icon' => '🔥' ),
            'latest_split_hub'    => array( 'page' => 'hs-sec-latest', 'vis_key' => 'home_show_latest_feed', 'title' => 'Latest Posts', 'icon' => '📰' ),
            'pillars_directory'   => array( 'page' => 'hs-sec-categories', 'vis_key' => 'home_show_categories', 'title' => 'Categories Cards', 'icon' => '🗂️' ),
            'community_forum'     => array( 'page' => 'hs-sec-qa', 'vis_key' => 'home_show_qa_showcase', 'title' => 'Community Q&A Forum', 'icon' => '💬' ),
            'tools_showcase'        => array( 'page' => 'hs-sec-tools', 'vis_key' => 'home_show_featured_tools', 'title' => 'Tools Center', 'icon' => '⚡' ),
            'academy_showcase'      => array( 'page' => 'hs-sec-courses', 'vis_key' => 'home_show_academy_courses', 'title' => 'Courses', 'icon' => '🎓' ),
            'community_leaderboard' => array( 'page' => 'hs-sec-leaderboard', 'vis_key' => 'home_show_leaderboard_section', 'title' => 'Points & Level Leaderboard', 'icon' => '🏆' ),
            'stories_bar'           => array( 'page' => 'hs-homepage-manager', 'vis_key' => 'enable_stories_bar', 'title' => 'Member Stories Strip', 'icon' => '⭕' ),
            'hero_trending'         => array( 'page' => 'hs-homepage-manager', 'vis_key' => 'home_show_trending_slider', 'title' => 'Hero Trending Slider', 'icon' => '🚀' ),
            'search_bar'            => array( 'page' => 'hs-homepage-manager', 'vis_key' => 'home_show_search_bar', 'title' => 'Search Bar Card', 'icon' => '🔍' ),
            'notice_bar'            => array( 'page' => 'hs-homepage-manager', 'vis_key' => 'top_notice_enabled', 'title' => 'Notice Strip', 'icon' => '📢' ),
            'tech_hardware_pulse'   => array( 'page' => 'hs-homepage-manager', 'vis_key' => 'home_show_tutorials', 'title' => 'Tech & Hardware Pulse', 'icon' => '📱' ),
            'tutorials_grid'        => array( 'page' => 'hs-homepage-manager', 'vis_key' => 'home_show_tutorials', 'title' => 'Tutorials Grid', 'icon' => '📘' ),
            'video_hub'             => array( 'page' => 'hs-homepage-manager', 'vis_key' => 'home_show_video_hub', 'title' => 'Video Hub', 'icon' => '▶️' ),
            'author_cta'            => array( 'page' => 'hs-homepage-manager', 'vis_key' => 'home_show_author_cta', 'title' => 'Author CTA Banner', 'icon' => '✍️' ),
        );
    }

    /**
     * Helper to update DesignSystemManager live + draft (if active) + master settings cleanly.
     *
     * @param callable(array<string,mixed>,array<string,mixed>):array{0:array<string,mixed>,1:array<string,mixed>} $mutator
     */
    private static function update_all_stores( callable $mutator ): void {
        $master = function_exists( 'hs_get_all_settings' ) ? hs_get_all_settings( true ) : array();
        $ds     = DesignSystemManager::get_live();

        list( $master, $ds ) = $mutator( $master, $ds );

        update_option( HS_MASTER_SETTINGS_OPTION, $master );
        update_option( DesignSystemManager::OPT_LIVE, $ds, true );

        $draft_raw = get_option( DesignSystemManager::OPT_DRAFT, array() );
        if ( is_array( $draft_raw ) && ! empty( $draft_raw ) ) {
            $draft = DesignSystemManager::get_draft();
            list( , $draft_updated ) = $mutator( $master, $draft );
            update_option( DesignSystemManager::OPT_DRAFT, $draft_updated, false );
        }

        if ( function_exists( 'hs_sync_legacy_options' ) ) {
            hs_sync_legacy_options( $master );
        }
        if ( function_exists( 'hs_purge_all_caches' ) ) {
            hs_purge_all_caches();
        }
    }

    /**
     * Move a section to a 1-based numeric position cleanly inside ordered array.
     *
     * @param array<int,string> $order
     * @return array<int,string>
     */
    private static function apply_single_section_position( array $order, string $section_key, int $desired_pos ): array {
        $filtered = array_values( array_filter( $order, static fn( string $k ): bool => $k !== $section_key ) );
        $idx      = max( 0, min( count( $filtered ), $desired_pos - 1 ) );
        array_splice( $filtered, $idx, 0, array( $section_key ) );
        return $filtered;
    }

    /**
     * Unified POST save handler for all Homepage Builder subpages & Dashboard widgets.
     */
    public static function handle_save(): void {
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( esc_html__( 'Unauthorized access.', 'hackersshikkhok-theme' ) );
        }
        check_admin_referer( self::NONCE_ACTION, 'hs_modular_nonce' );

        $scope       = isset( $_POST['hs_scope'] ) ? sanitize_key( (string) wp_unslash( $_POST['hs_scope'] ) ) : 'order';
        $redirect    = isset( $_POST['redirect_to'] ) ? (string) wp_unslash( $_POST['redirect_to'] ) : admin_url( 'admin.php?page=hs-homepage-manager' );
        $fallback    = admin_url( 'admin.php?page=hs-homepage-manager' );
        $safe_target = wp_validate_redirect( $redirect, $fallback );

        $meta_map     = self::get_section_meta_map();
        $allowed_keys = array_keys( DesignSystemManager::get_section_registry() );

        if ( 'reset_default_order' === $scope ) {
            self::update_all_stores( static function ( array $master, array $ds ) use ( $allowed_keys, $meta_map ): array {
                $default_vis = array(
                    'featured_spotlight'  => 1,
                    'popular_posts'       => 1,
                    'latest_split_hub'    => 1,
                    'pillars_directory'   => 1,
                    'community_forum'     => 1,
                    'tools_showcase'        => 1,
                    'academy_showcase'      => 1,
                    'community_leaderboard' => 1,
                    'stories_bar'           => 0,
                    'hero_trending'         => 0,
                    'search_bar'            => 0,
                    'notice_bar'            => 0,
                    'tech_hardware_pulse'   => 0,
                    'tutorials_grid'        => 0,
                    'video_hub'             => 0,
                    'author_cta'            => 0,
                );
                $ds['version']                                  = '3.0.0';
                $ds['sections']['order']                        = $allowed_keys;
                $ds['sections']['visibility']                   = $default_vis;
                $ds['sidebar']['visibility']['sidebar_leaderboard'] = 0;
                $ds['sidebar']['visibility']['sidebar_categories']  = 0;
                $master['home_section_order']                   = $allowed_keys;
                $master['home_show_community_leaderboard']      = 0;
                foreach ( $default_vis as $sk => $sv ) {
                    if ( isset( $meta_map[ $sk ]['vis_key'] ) ) {
                        $master[ $meta_map[ $sk ]['vis_key'] ] = $sv;
                    }
                }
                return array( $master, $ds );
            } );

            wp_safe_redirect( add_query_arg( 'hs_saved', '1', $safe_target ) );
            exit;
        }

        if ( 'order' === $scope ) {
            $raw_nums = isset( $_POST['order_num'] ) && is_array( $_POST['order_num'] ) ? $_POST['order_num'] : array();
            $raw_vis  = isset( $_POST['vis'] ) && is_array( $_POST['vis'] ) ? $_POST['vis'] : array();

            $pairs = array();
            $pos   = 1;
            foreach ( $allowed_keys as $sk ) {
                $num        = isset( $raw_nums[ $sk ] ) ? max( 1, min( 99, (int) $raw_nums[ $sk ] ) ) : ( 50 + $pos );
                $pairs[]    = array( 'key' => $sk, 'num' => $num, 'orig' => $pos );
                $pos++;
            }
            usort( $pairs, static function ( array $a, array $b ): int {
                if ( $a['num'] === $b['num'] ) {
                    return $a['orig'] <=> $b['orig'];
                }
                return $a['num'] <=> $b['num'];
            } );
            $new_order = array_map( static fn( array $p ): string => $p['key'], $pairs );

            self::update_all_stores( static function ( array $master, array $ds ) use ( $new_order, $allowed_keys, $raw_vis, $meta_map ): array {
                $ds['sections']['order']      = $new_order;
                $master['home_section_order'] = $new_order;
                foreach ( $allowed_keys as $sk ) {
                    $is_on = ! empty( $raw_vis[ $sk ] ) ? 1 : 0;
                    $ds['sections']['visibility'][ $sk ] = $is_on;
                    if ( isset( $meta_map[ $sk ]['vis_key'] ) ) {
                        $master[ $meta_map[ $sk ]['vis_key'] ] = $is_on;
                    }
                }
                return array( $master, $ds );
            } );
        } elseif ( 'featured' === $scope ) {
            $is_on   = ! empty( $_POST['is_visible'] ) ? 1 : 0;
            $pos_num = max( 1, min( 15, (int) ( $_POST['section_pos'] ?? 1 ) ) );
            $count   = max( 1, min( 12, (int) ( $_POST['featured_posts_count'] ?? 3 ) ) );
            $cat     = isset( $_POST['featured_category'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['featured_category'] ) ) : '';
            $raw_ids = isset( $_POST['featured_post_ids'] ) && is_array( $_POST['featured_post_ids'] )
                ? array_values( array_unique( array_filter( array_map( 'intval', $_POST['featured_post_ids'] ), static fn( int $id ): bool => $id > 0 ) ) )
                : array();
            $ids_str = implode( ',', $raw_ids );
            $sec_opts  = DesignSystemManager::get_section_card_layout_options();
            $d_layout  = isset( $_POST['card_layout_desktop'] ) ? sanitize_key( (string) wp_unslash( $_POST['card_layout_desktop'] ) ) : 'inherit';
            $m_layout  = isset( $_POST['card_layout_mobile'] ) ? sanitize_key( (string) wp_unslash( $_POST['card_layout_mobile'] ) ) : 'inherit';
            $d_layout  = array_key_exists( $d_layout, $sec_opts ) ? $d_layout : 'inherit';
            $m_layout  = array_key_exists( $m_layout, $sec_opts ) ? $m_layout : 'inherit';

            self::update_all_stores( static function ( array $master, array $ds ) use ( $is_on, $pos_num, $count, $cat, $ids_str, $d_layout, $m_layout ): array {
                $ds['sections']['visibility']['featured_spotlight'] = $is_on;
                $ds['sections']['counts']['featured_spotlight']     = $count;
                $ds['sections']['featured_category']                = $cat;
                $ds['sections']['spotlight_ids']                    = $ids_str;
                $ds['sections']['order']                            = self::apply_single_section_position( (array) ( $ds['sections']['order'] ?? array() ), 'featured_spotlight', $pos_num );
                $ds['cards']['featured_desktop_layout']             = $d_layout;
                $ds['cards']['featured_mobile_layout']              = $m_layout;

                $master['home_show_featured_notices']   = $is_on;
                $master['featured_posts_count']         = $count;
                $master['featured_notices_count']       = $count;
                $master['featured_category']            = $cat;
                $master['home_curated_post_ids']        = $ids_str;
                $master['card_layout_featured_desktop'] = $d_layout;
                $master['card_layout_featured_mobile']  = $m_layout;
                $master['home_section_order']           = $ds['sections']['order'];
                return array( $master, $ds );
            } );
        } elseif ( 'popular' === $scope ) {
            $is_on   = ! empty( $_POST['is_visible'] ) ? 1 : 0;
            $pos_num = max( 1, min( 15, (int) ( $_POST['section_pos'] ?? 2 ) ) );
            $count   = max( 1, min( 24, (int) ( $_POST['popular_posts_count'] ?? 4 ) ) );
            $w_likes = max( 0.0, (float) ( $_POST['popular_weight_likes'] ?? 1.0 ) );
            $w_comms = max( 0.0, (float) ( $_POST['popular_weight_comments'] ?? 1.5 ) );
            $w_views = max( 0.0, (float) ( $_POST['popular_weight_views'] ?? 0.5 ) );
            $sec_opts = DesignSystemManager::get_section_card_layout_options();
            $d_layout = isset( $_POST['card_layout_desktop'] ) ? sanitize_key( (string) wp_unslash( $_POST['card_layout_desktop'] ) ) : 'inherit';
            $m_layout = isset( $_POST['card_layout_mobile'] ) ? sanitize_key( (string) wp_unslash( $_POST['card_layout_mobile'] ) ) : 'spotlight_right';
            $d_layout = array_key_exists( $d_layout, $sec_opts ) ? $d_layout : 'inherit';
            $m_layout = array_key_exists( $m_layout, $sec_opts ) ? $m_layout : 'spotlight_right';

            self::update_all_stores( static function ( array $master, array $ds ) use ( $is_on, $pos_num, $count, $w_likes, $w_comms, $w_views, $d_layout, $m_layout ): array {
                $ds['sections']['visibility']['popular_posts'] = $is_on;
                $ds['sections']['counts']['popular_sidebar']   = $count;
                $ds['sections']['order']                       = self::apply_single_section_position( (array) ( $ds['sections']['order'] ?? array() ), 'popular_posts', $pos_num );
                $ds['cards']['popular_desktop_layout']         = $d_layout;
                $ds['cards']['popular_mobile_layout']          = $m_layout;

                $master['home_show_popular_posts']     = $is_on;
                $master['popular_posts_count']         = $count;
                $master['popular_weight_likes']        = $w_likes;
                $master['popular_weight_comments']     = $w_comms;
                $master['popular_weight_views']        = $w_views;
                $master['card_layout_popular_desktop'] = $d_layout;
                $master['card_layout_popular_mobile']  = $m_layout;
                $master['home_section_order']          = $ds['sections']['order'];
                return array( $master, $ds );
            } );
        } elseif ( 'latest' === $scope ) {
            $is_on       = ! empty( $_POST['is_visible'] ) ? 1 : 0;
            $pos_num     = max( 1, min( 15, (int) ( $_POST['section_pos'] ?? 3 ) ) );
            $count       = max( 2, min( 30, (int) ( $_POST['latest_posts_count'] ?? 6 ) ) );
            $sort        = isset( $_POST['latest_sort'] ) ? sanitize_key( (string) wp_unslash( $_POST['latest_sort'] ) ) : 'date';
            $sort        = in_array( $sort, array( 'date', 'views', 'likes', 'comments' ), true ) ? $sort : 'date';
            $show_filter = ! empty( $_POST['latest_show_filter_bar'] ) ? 1 : 0;
            $show_lb     = ! empty( $_POST['show_sidebar_leaderboard'] ) ? 1 : 0;
            $sec_opts    = DesignSystemManager::get_section_card_layout_options();
            $d_layout    = isset( $_POST['card_layout_desktop'] ) ? sanitize_key( (string) wp_unslash( $_POST['card_layout_desktop'] ) ) : 'inherit';
            $m_layout    = isset( $_POST['card_layout_mobile'] ) ? sanitize_key( (string) wp_unslash( $_POST['card_layout_mobile'] ) ) : 'spotlight_right';
            $d_layout    = array_key_exists( $d_layout, $sec_opts ) ? $d_layout : 'inherit';
            $m_layout    = array_key_exists( $m_layout, $sec_opts ) ? $m_layout : 'spotlight_right';

            self::update_all_stores( static function ( array $master, array $ds ) use ( $is_on, $pos_num, $count, $sort, $show_filter, $show_lb, $d_layout, $m_layout ): array {
                $ds['sections']['visibility']['latest_split_hub']   = $is_on;
                $ds['sections']['counts']['latest_feed']            = $count;
                $ds['sections']['latest_sort']                      = $sort;
                $ds['sidebar']['visibility']['sidebar_leaderboard'] = $show_lb;
                $ds['sections']['order']                            = self::apply_single_section_position( (array) ( $ds['sections']['order'] ?? array() ), 'latest_split_hub', $pos_num );
                $ds['cards']['latest_desktop_layout']               = $d_layout;
                $ds['cards']['latest_mobile_layout']                = $m_layout;

                $master['home_show_latest_feed']           = $is_on;
                $master['latest_posts_count']              = $count;
                $master['latest_show_filter_bar']          = $show_filter;
                $master['home_show_community_leaderboard'] = $show_lb;
                $master['card_layout_latest_desktop']      = $d_layout;
                $master['card_layout_latest_mobile']       = $m_layout;
                $master['home_section_order']              = $ds['sections']['order'];
                return array( $master, $ds );
            } );
        } elseif ( 'categories' === $scope ) {
            $is_on     = ! empty( $_POST['is_visible'] ) ? 1 : 0;
            $pos_num   = max( 1, min( 15, (int) ( $_POST['section_pos'] ?? 4 ) ) );
            $count     = max( 2, min( 24, (int) ( $_POST['categories_count'] ?? 8 ) ) );
            $raw_slugs = isset( $_POST['categories_selected_slugs'] ) && is_array( $_POST['categories_selected_slugs'] )
                ? array_values( array_unique( array_filter( array_map( 'sanitize_title', wp_unslash( $_POST['categories_selected_slugs'] ) ) ) ) )
                : array();
            $slugs_str = implode( ',', $raw_slugs );

            self::update_all_stores( static function ( array $master, array $ds ) use ( $is_on, $pos_num, $count, $slugs_str ): array {
                $ds['sections']['visibility']['pillars_directory'] = $is_on;
                $ds['sections']['counts']['categories_grid']       = $count;
                $ds['sections']['categories_slugs']                = $slugs_str;
                $ds['sections']['order']                           = self::apply_single_section_position( (array) ( $ds['sections']['order'] ?? array() ), 'pillars_directory', $pos_num );

                $master['home_show_categories']      = $is_on;
                $master['categories_count']          = $count;
                $master['categories_selected_slugs'] = $slugs_str;
                $master['home_section_order']        = $ds['sections']['order'];
                return array( $master, $ds );
            } );
        } elseif ( 'qa' === $scope ) {
            $is_on   = ! empty( $_POST['is_visible'] ) ? 1 : 0;
            $pos_num = max( 1, min( 15, (int) ( $_POST['section_pos'] ?? 5 ) ) );
            $count   = max( 1, min( 12, (int) ( $_POST['qa_showcase_count'] ?? 3 ) ) );

            self::update_all_stores( static function ( array $master, array $ds ) use ( $is_on, $pos_num, $count ): array {
                $ds['sections']['visibility']['community_forum'] = $is_on;
                $ds['sections']['counts']['qa_sidebar']          = $count;
                $ds['sections']['order']                         = self::apply_single_section_position( (array) ( $ds['sections']['order'] ?? array() ), 'community_forum', $pos_num );

                $master['home_show_qa_showcase'] = $is_on;
                $master['qa_showcase_count']     = $count;
                $master['home_section_order']    = $ds['sections']['order'];
                return array( $master, $ds );
            } );
        } elseif ( 'tools' === $scope ) {
            $is_on       = ! empty( $_POST['is_visible'] ) ? 1 : 0;
            $pos_num     = max( 1, min( 15, (int) ( $_POST['section_pos'] ?? 6 ) ) );
            $count       = max( 2, min( 24, (int) ( $_POST['featured_tools_count'] ?? 4 ) ) );
            $show_tabs   = ! empty( $_POST['tools_show_filter_tabs'] ) ? 1 : 0;
            $banner_ttl  = sanitize_text_field( wp_unslash( (string) ( $_POST['tools_center_banner_title'] ?? 'Tools Center' ) ) );
            $banner_desc = sanitize_text_field( wp_unslash( (string) ( $_POST['tools_center_banner_desc'] ?? '' ) ) );

            self::update_all_stores( static function ( array $master, array $ds ) use ( $is_on, $pos_num, $count, $show_tabs, $banner_ttl, $banner_desc ): array {
                $ds['sections']['visibility']['tools_showcase'] = $is_on;
                $ds['sections']['counts']['tools_showcase']     = $count;
                $ds['sections']['order']                        = self::apply_single_section_position( (array) ( $ds['sections']['order'] ?? array() ), 'tools_showcase', $pos_num );

                $master['home_show_featured_tools']  = $is_on;
                $master['featured_tools_count']      = $count;
                $master['tools_show_filter_tabs']    = $show_tabs;
                $master['tools_center_banner_title'] = $banner_ttl ?: 'Tools Center';
                $master['tools_center_banner_desc']  = $banner_desc;
                $master['home_section_order']        = $ds['sections']['order'];
                return array( $master, $ds );
            } );
        } elseif ( 'courses' === $scope ) {
            $is_on     = ! empty( $_POST['is_visible'] ) ? 1 : 0;
            $pos_num   = max( 1, min( 15, (int) ( $_POST['section_pos'] ?? 7 ) ) );
            $count     = max( 1, min( 12, (int) ( $_POST['academy_courses_count'] ?? 4 ) ) );
            $show_tabs = ! empty( $_POST['courses_show_filter_tabs'] ) ? 1 : 0;

            self::update_all_stores( static function ( array $master, array $ds ) use ( $is_on, $pos_num, $count, $show_tabs ): array {
                $ds['sections']['visibility']['academy_showcase'] = $is_on;
                $ds['sections']['counts']['academy_showcase']     = $count;
                $ds['sections']['order']                          = self::apply_single_section_position( (array) ( $ds['sections']['order'] ?? array() ), 'academy_showcase', $pos_num );

                $master['home_show_academy_courses'] = $is_on;
                $master['academy_courses_count']     = $count;
                $master['courses_show_filter_tabs']  = $show_tabs;
                $master['home_section_order']        = $ds['sections']['order'];
                return array( $master, $ds );
            } );
        } elseif ( 'leaderboard' === $scope ) {
            $is_on   = ! empty( $_POST['is_visible'] ) ? 1 : 0;
            $pos_num = max( 1, min( 16, (int) ( $_POST['section_pos'] ?? 8 ) ) );
            $count   = max( 3, min( 12, (int) ( $_POST['top_contributors_count'] ?? 5 ) ) );

            self::update_all_stores( static function ( array $master, array $ds ) use ( $is_on, $pos_num, $count ): array {
                $ds['sections']['visibility']['community_leaderboard'] = $is_on;
                $ds['sections']['counts']['contributors']              = $count;
                $ds['sections']['order']                               = self::apply_single_section_position( (array) ( $ds['sections']['order'] ?? array() ), 'community_leaderboard', $pos_num );

                $master['home_show_leaderboard_section'] = $is_on;
                $master['top_contributors_count']        = $count;
                $master['home_section_order']            = $ds['sections']['order'];
                return array( $master, $ds );
            } );
        }

        wp_safe_redirect( add_query_arg( 'hs_saved', '1', $safe_target ) );
        exit;
    }

    /**
     * AJAX endpoint: Return published posts filtered by category slug (for Featured Posts picker).
     */
    public static function ajax_get_posts_by_category(): void {
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => 'Unauthorized' ), 403 );
        }
        check_ajax_referer( self::AJAX_ACTION, 'nonce' );

        $cat_slug = isset( $_GET['category'] ) ? sanitize_text_field( wp_unslash( (string) $_GET['category'] ) ) : '';
        $search   = isset( $_GET['q'] ) ? sanitize_text_field( wp_unslash( (string) $_GET['q'] ) ) : '';

        $args = array(
            'post_type'      => array( 'post', 'tutorials', 'cyber', 'troubleshooting', 'projects', 'code', 'tech_news', 'device_review' ),
            'post_status'    => 'publish',
            'posts_per_page' => 60,
            'orderby'        => 'date',
            'order'          => 'DESC',
            'no_found_rows'  => true,
        );
        if ( '' !== $cat_slug && 'all' !== $cat_slug ) {
            $args['category_name'] = $cat_slug;
        }
        if ( '' !== $search ) {
            $args['s'] = $search;
        }

        $posts = get_posts( $args );
        $out   = array();
        foreach ( $posts as $p ) {
            $cats    = get_the_category( (int) $p->ID );
            $cat_lbl = ( ! empty( $cats ) && isset( $cats[0] ) ) ? (string) $cats[0]->name : ucfirst( (string) $p->post_type );
            $out[]   = array(
                'id'    => (int) $p->ID,
                'title' => html_entity_decode( wp_strip_all_tags( get_the_title( (int) $p->ID ) ), ENT_QUOTES, 'UTF-8' ),
                'cat'   => $cat_lbl,
                'date'  => get_the_date( 'M j, Y', (int) $p->ID ),
                'views' => (int) get_post_meta( (int) $p->ID, 'hs_views_count', true ),
                'thumb' => (string) ( get_the_post_thumbnail_url( (int) $p->ID, 'thumbnail' ) ?: '' ),
            );
        }

        wp_send_json_success( array( 'posts' => $out ) );
    }

    /**
     * Render common admin header + section navigation strip.
     */
    private static function render_shell_start( string $title, string $subtitle, string $active_page ): void {
        $saved = ! empty( $_GET['hs_saved'] );
        $tabs  = array(
            'hs-homepage-manager' => '1. Section Order (1,2,3)',
            'hs-sec-featured'     => '⭐ Featured Posts',
            'hs-sec-popular'      => '🔥 Popular Posts',
            'hs-sec-latest'       => '📰 Latest Posts',
            'hs-sec-categories'   => '🗂️ Categories',
            'hs-sec-qa'           => '💬 Community Q&A',
            'hs-sec-tools'        => '⚡ Tools Center',
            'hs-sec-courses'      => '🎓 Courses',
            'hs-sec-leaderboard'  => '🏆 Leaderboard',
        );
        ?>
        <style>
            .hs-mod-wrap{max-width:1100px;margin:20px 20px 40px 0;font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,sans-serif;}
            .hs-mod-hero{background:linear-gradient(135deg,#0f172a 0%,#1e293b 100%);color:#f8fafc;padding:22px 24px;border-radius:14px;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:14px;margin-bottom:16px;border:1px solid #334155;}
            .hs-mod-hero h1{margin:0 0 4px;font-size:21px;font-weight:800;color:#fff;}
            .hs-mod-hero p{margin:0;color:#cbd5e1;font-size:13px;}
            .hs-mod-tabs{display:flex;flex-wrap:wrap;gap:6px;margin-bottom:18px;background:#fff;padding:10px;border-radius:12px;border:1px solid #e2e8f0;}
            .hs-mod-tab{display:inline-flex;align-items:center;gap:5px;padding:7px 12px;border-radius:8px;font-size:12.5px;font-weight:700;text-decoration:none;color:#334155;background:#f8fafc;border:1px solid #e2e8f0;}
            .hs-mod-tab:hover{border-color:#2563eb;color:#2563eb;}
            .hs-mod-tab.is-active{background:#2563eb;color:#fff;border-color:#2563eb;}
            .hs-mod-card{background:#fff;border:1px solid #e2e8f0;border-radius:14px;padding:20px 22px;margin-bottom:16px;box-shadow:0 1px 3px rgba(15,23,42,.04);}
            .hs-mod-card h2{margin:0 0 12px;font-size:16px;font-weight:800;color:#0f172a;display:flex;align-items:center;justify-content:space-between;gap:10px;}
            .hs-mod-row{display:grid;grid-template-columns:240px 1fr;gap:14px;align-items:start;padding:12px 0;border-bottom:1px solid #f1f5f9;}
            .hs-mod-row:last-child{border-bottom:none;}
            .hs-mod-label{font-weight:700;color:#1e293b;font-size:13.5px;}
            .hs-mod-help{font-size:12px;color:#64748b;margin-top:4px;line-height:1.45;}
            .hs-order-table{width:100%;border-collapse:collapse;}
            .hs-order-table th,.hs-order-table td{padding:10px 12px;border-bottom:1px solid #f1f5f9;text-align:left;vertical-align:middle;}
            .hs-order-table th{font-size:11.5px;text-transform:uppercase;letter-spacing:.4px;color:#64748b;background:#f8fafc;}
            .hs-order-num{width:68px !important;text-align:center;font-weight:800;font-size:14px !important;border-radius:8px !important;}
            .hs-toggle-lbl{display:inline-flex;align-items:center;gap:7px;font-weight:700;font-size:13px;cursor:pointer;}
            .hs-post-picker-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(290px,1fr));gap:10px;max-height:430px;overflow-y:auto;padding:4px;border:1px solid #e2e8f0;border-radius:10px;background:#f8fafc;}
            .hs-pick-item{display:flex;align-items:flex-start;gap:10px;padding:10px;border-radius:10px;background:#fff;border:1.5px solid #e2e8f0;cursor:pointer;transition:border-color .15s ease,background .15s ease;}
            .hs-pick-item.is-picked{border-color:#2563eb;background:#eff6ff;}
            .hs-pick-thumb{width:46px;height:46px;border-radius:7px;object-fit:cover;background:#e2e8f0;flex-shrink:0;display:flex;align-items:center;justify-content:center;font-size:18px;}
            .hs-pick-title{font-size:13px;font-weight:700;color:#0f172a;line-height:1.35;margin-bottom:3px;}
            .hs-pick-meta{font-size:11px;color:#64748b;}
            @media(max-width:782px){.hs-mod-row{grid-template-columns:1fr;gap:6px;}}
        </style>
        <div class="wrap hs-mod-wrap">
            <div class="hs-mod-hero">
                <div>
                    <h1><?php echo esc_html( $title ); ?></h1>
                    <p><?php echo esc_html( $subtitle ); ?></p>
                </div>
                <div style="display:flex;gap:8px;flex-wrap:wrap;">
                    <a href="<?php echo esc_url( home_url( '/' ) ); ?>" target="_blank" rel="noopener noreferrer" class="button button-secondary">↗ View Live Homepage</a>
                    <a href="<?php echo esc_url( admin_url( 'index.php' ) ); ?>" class="button button-secondary">Dashboard Widgets</a>
                </div>
            </div>

            <?php if ( $saved ) : ?>
                <div class="notice notice-success is-dismissible" style="margin:0 0 14px;border-radius:10px;">
                    <p><strong>Saved!</strong> Homepage settings updated and cache cleared.</p>
                </div>
            <?php endif; ?>

            <nav class="hs-mod-tabs" aria-label="Homepage Section Navigation">
                <?php foreach ( $tabs as $slug => $lbl ) : ?>
                    <a href="<?php echo esc_url( admin_url( 'admin.php?page=' . $slug ) ); ?>"
                       class="hs-mod-tab <?php echo $active_page === $slug ? 'is-active' : ''; ?>">
                        <?php echo esc_html( $lbl ); ?>
                    </a>
                <?php endforeach; ?>
            </nav>
        <?php
    }

    private static function render_shell_end(): void {
        echo '</div>';
    }

    /**
     * Get 1-based position of a section inside active order.
     */
    private static function get_section_position( string $section_key ): int {
        $ds    = DesignSystemManager::get_live();
        $order = (array) ( $ds['sections']['order'] ?? array_keys( DesignSystemManager::get_section_registry() ) );
        $idx   = array_search( $section_key, $order, true );
        return ( false !== $idx ) ? ( (int) $idx + 1 ) : 99;
    }

    /**
     * Page 1: Numeric Section Order (1, 2, 3...) & Show/Hide Toggles.
     */
    public static function render_sections_order_page(): void {
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( esc_html__( 'Unauthorized access.', 'hackersshikkhok-theme' ) );
        }
        $ds       = DesignSystemManager::get_live();
        $registry = DesignSystemManager::get_section_registry();
        $meta_map = self::get_section_meta_map();
        $order    = (array) ( $ds['sections']['order'] ?? array_keys( $registry ) );
        $vis      = (array) ( $ds['sections']['visibility'] ?? array() );

        foreach ( array_keys( $registry ) as $rk ) {
            if ( ! in_array( $rk, $order, true ) ) {
                $order[] = $rk;
            }
        }

        self::render_shell_start(
            'Homepage Sections Order (1, 2, 3...) & Visibility',
            'Assign position numbers (1, 2, 3...) and toggle Show/Hide for every homepage section independently.',
            'hs-homepage-manager'
        );
        ?>
        <div class="hs-mod-card">
            <h2>
                <span>All Homepage Sections</span>
                <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="margin:0;">
                    <?php wp_nonce_field( self::NONCE_ACTION, 'hs_modular_nonce' ); ?>
                    <input type="hidden" name="action" value="hs_save_modular_section" />
                    <input type="hidden" name="hs_scope" value="reset_default_order" />
                    <input type="hidden" name="redirect_to" value="<?php echo esc_url( admin_url( 'admin.php?page=hs-homepage-manager' ) ); ?>" />
                    <button type="submit" class="button button-secondary">↺ Restore Recommended Order (1–7)</button>
                </form>
            </h2>

            <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
                <?php wp_nonce_field( self::NONCE_ACTION, 'hs_modular_nonce' ); ?>
                <input type="hidden" name="action" value="hs_save_modular_section" />
                <input type="hidden" name="hs_scope" value="order" />
                <input type="hidden" name="redirect_to" value="<?php echo esc_url( admin_url( 'admin.php?page=hs-homepage-manager' ) ); ?>" />

                <table class="hs-order-table">
                    <thead>
                        <tr>
                            <th style="width:95px;">Order #</th>
                            <th>Section</th>
                            <th style="width:130px;">Show / Hide</th>
                            <th style="width:180px;">Quick Move</th>
                            <th style="width:160px;">Configure</th>
                        </tr>
                    </thead>
                    <tbody id="hs-order-tbody">
                        <?php $idx = 1; foreach ( $order as $sk ) :
                            if ( ! isset( $registry[ $sk ] ) ) {
                                continue;
                            }
                            $info    = $meta_map[ $sk ] ?? array( 'page' => 'hs-homepage-manager', 'title' => $registry[ $sk ]['label'], 'icon' => '📌' );
                            $is_on   = ! empty( $vis[ $sk ] );
                            $is_core = in_array( $sk, array( 'featured_spotlight', 'popular_posts', 'latest_split_hub', 'pillars_directory', 'community_forum', 'tools_showcase', 'academy_showcase', 'community_leaderboard' ), true );
                        ?>
                            <tr data-sec-row="<?php echo esc_attr( $sk ); ?>">
                                <td>
                                    <input type="number"
                                           min="1"
                                           max="99"
                                           name="order_num[<?php echo esc_attr( $sk ); ?>]"
                                           value="<?php echo (int) $idx; ?>"
                                           class="hs-order-num" />
                                </td>
                                <td>
                                    <div style="font-weight:800;font-size:14px;color:#0f172a;">
                                        <span aria-hidden="true"><?php echo esc_html( $info['icon'] ); ?></span>
                                        <?php echo esc_html( $registry[ $sk ]['label'] ); ?>
                                        <?php if ( $is_core ) : ?>
                                            <span style="font-size:10px;background:#dbeafe;color:#1d4ed8;padding:2px 6px;border-radius:4px;margin-left:6px;font-weight:700;">CORE</span>
                                        <?php endif; ?>
                                    </div>
                                    <div style="font-size:11.5px;color:#64748b;">Key: <code><?php echo esc_html( $sk ); ?></code></div>
                                </td>
                                <td>
                                    <label class="hs-toggle-lbl">
                                        <input type="checkbox" name="vis[<?php echo esc_attr( $sk ); ?>]" value="1" <?php checked( $is_on ); ?> />
                                        <span><?php echo $is_on ? 'Visible' : 'Hidden'; ?></span>
                                    </label>
                                </td>
                                <td>
                                    <button type="button" class="button button-small" onclick="hsMoveSectionRow(this, -1)">▲ Up</button>
                                    <button type="button" class="button button-small" onclick="hsMoveSectionRow(this, 1)">▼ Down</button>
                                </td>
                                <td>
                                    <?php if ( 'hs-homepage-manager' !== $info['page'] ) : ?>
                                        <a href="<?php echo esc_url( admin_url( 'admin.php?page=' . $info['page'] ) ); ?>" class="button button-small">Edit Section →</a>
                                    <?php else : ?>
                                        <a href="<?php echo esc_url( admin_url( 'admin.php?page=hs-theme-settings' ) ); ?>" class="button button-small">General Settings</a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php $idx++; endforeach; ?>
                    </tbody>
                </table>

                <div style="margin-top:16px;display:flex;align-items:center;gap:12px;">
                    <button type="submit" class="button button-primary button-large">💾 Save Section Order &amp; Visibility</button>
                    <span class="description">Tip: Set numbers 1, 2, 3... or use Up/Down arrows, then click Save.</span>
                </div>
            </form>
        </div>
        <script>
        function hsMoveSectionRow(btn, dir) {
            var row = btn.closest('tr');
            var tbody = row && row.parentNode;
            if (!row || !tbody) return;
            if (dir < 0 && row.previousElementSibling) {
                tbody.insertBefore(row, row.previousElementSibling);
            } else if (dir > 0 && row.nextElementSibling) {
                tbody.insertBefore(row.nextElementSibling, row);
            }
            var rows = tbody.querySelectorAll('tr');
            rows.forEach(function(r, i) {
                var inp = r.querySelector('.hs-order-num');
                if (inp) inp.value = (i + 1);
            });
        }
        </script>
        <?php
        self::render_shell_end();
    }

    /**
     * Page 2: Featured Posts (Category Selector + Interactive Post Picker).
     */
    public static function render_featured_page(): void {
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( esc_html__( 'Unauthorized access.', 'hackersshikkhok-theme' ) );
        }
        $ds          = DesignSystemManager::get_live();
        $is_on       = ! empty( $ds['sections']['visibility']['featured_spotlight'] );
        $pos_num     = self::get_section_position( 'featured_spotlight' );
        $count       = (int) ( $ds['sections']['counts']['featured_spotlight'] ?? hs_get_setting( 'featured_posts_count', 3 ) );
        $sel_cat     = (string) ( $ds['sections']['featured_category'] ?? hs_get_setting( 'featured_category', '' ) );
        $raw_ids     = (string) ( $ds['sections']['spotlight_ids'] ?? hs_get_setting( 'home_curated_post_ids', '' ) );
        $picked_ids  = array_values( array_filter( array_map( 'intval', explode( ',', $raw_ids ) ), static fn( int $id ): bool => $id > 0 ) );
        $cats        = get_categories( array( 'orderby' => 'count', 'order' => 'DESC', 'hide_empty' => false ) );
        $ajax_nonce  = wp_create_nonce( self::AJAX_ACTION );

        $init_args = array(
            'post_type'      => array( 'post', 'tutorials', 'cyber', 'troubleshooting', 'projects', 'code', 'tech_news', 'device_review' ),
            'post_status'    => 'publish',
            'posts_per_page' => 60,
            'orderby'        => 'date',
            'order'          => 'DESC',
            'no_found_rows'  => true,
        );
        if ( '' !== $sel_cat && 'all' !== $sel_cat ) {
            $init_args['category_name'] = $sel_cat;
        }
        $init_posts = get_posts( $init_args );

        // Ensure already-picked posts remain visible in a top summary even if switching categories
        $picked_posts = ! empty( $picked_ids )
            ? get_posts( array(
                'post__in'       => $picked_ids,
                'orderby'        => 'post__in',
                'post_type'      => 'any',
                'post_status'    => 'publish',
                'posts_per_page' => 30,
                'no_found_rows'  => true,
            ) )
            : array();

        self::render_shell_start(
            '⭐ Featured Posts Manager',
            'Choose which Category to feature and tick the exact Posts from that category to display right below the Header.',
            'hs-sec-featured'
        );
        ?>
        <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" id="hs-featured-form">
            <?php wp_nonce_field( self::NONCE_ACTION, 'hs_modular_nonce' ); ?>
            <input type="hidden" name="action" value="hs_save_modular_section" />
            <input type="hidden" name="hs_scope" value="featured" />
            <input type="hidden" name="redirect_to" value="<?php echo esc_url( admin_url( 'admin.php?page=hs-sec-featured' ) ); ?>" />

            <div class="hs-mod-card">
                <h2>Visibility, Order &amp; Category Source</h2>

                <div class="hs-mod-row">
                    <div>
                        <div class="hs-mod-label">Show Featured Posts</div>
                        <div class="hs-mod-help">Toggle ON/OFF on the homepage.</div>
                    </div>
                    <div>
                        <label class="hs-toggle-lbl">
                            <input type="checkbox" name="is_visible" value="1" <?php checked( $is_on ); ?> />
                            <span>Enable Featured Posts Section</span>
                        </label>
                    </div>
                </div>

                <div class="hs-mod-row">
                    <div>
                        <div class="hs-mod-label">Section Order Number</div>
                        <div class="hs-mod-help">Set to <code>1</code> to show directly below the header.</div>
                    </div>
                    <div>
                        <input type="number" name="section_pos" min="1" max="15" value="<?php echo (int) $pos_num; ?>" class="hs-order-num" />
                    </div>
                </div>

                <div class="hs-mod-row">
                    <div>
                        <div class="hs-mod-label">Number of Posts to Show</div>
                        <div class="hs-mod-help">How many Featured cards appear on the homepage (1–12).</div>
                    </div>
                    <div>
                        <input type="number" name="featured_posts_count" min="1" max="12" value="<?php echo (int) $count; ?>" class="small-text" />
                    </div>
                </div>

                <div class="hs-mod-row">
                    <div>
                        <div class="hs-mod-label">Select Category</div>
                        <div class="hs-mod-help">Pick a category to filter posts below and auto-fill remaining featured slots.</div>
                    </div>
                    <div style="display:flex;gap:10px;align-items:center;flex-wrap:wrap;">
                        <select name="featured_category" id="hs-featured-cat-select" style="min-width:260px;">
                            <option value="">All Categories (Latest / Pinned)</option>
                            <?php foreach ( $cats as $c ) :
                                if ( 'uncategorized' === $c->slug ) {
                                    continue;
                                }
                            ?>
                                <option value="<?php echo esc_attr( $c->slug ); ?>" <?php selected( $sel_cat, $c->slug ); ?>>
                                    <?php echo esc_html( $c->name . ' (' . (int) $c->count . ')' ); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <input type="search" id="hs-featured-post-search" placeholder="Search posts in category..." style="min-width:220px;" />
                    </div>
                </div>

                <?php
                $sec_layouts = DesignSystemManager::get_section_card_layout_options();
                $feat_d      = (string) ( $ds['cards']['featured_desktop_layout'] ?? hs_get_setting( 'card_layout_featured_desktop', 'inherit' ) );
                $feat_m      = (string) ( $ds['cards']['featured_mobile_layout'] ?? hs_get_setting( 'card_layout_featured_mobile', 'inherit' ) );
                ?>
                <div class="hs-mod-row">
                    <div>
                        <div class="hs-mod-label">Featured Card Design (Desktop / Mobile)</div>
                        <div class="hs-mod-help">Choose classic cards, Hero-Spotlight proportions (Left/Right thumb), or inherit global default.</div>
                    </div>
                    <div style="display:flex;gap:14px;flex-wrap:wrap;">
                        <label>Desktop:
                            <select name="card_layout_desktop">
                                <?php foreach ( $sec_layouts as $lk => $llbl ) : ?>
                                    <option value="<?php echo esc_attr( $lk ); ?>" <?php selected( $feat_d, $lk ); ?>><?php echo esc_html( $llbl ); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </label>
                        <label>Mobile:
                            <select name="card_layout_mobile">
                                <?php foreach ( $sec_layouts as $lk => $llbl ) : ?>
                                    <option value="<?php echo esc_attr( $lk ); ?>" <?php selected( $feat_m, $lk ); ?>><?php echo esc_html( $llbl ); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </label>
                    </div>
                </div>
            </div>

            <div class="hs-mod-card">
                <h2>
                    <span>Pick Specific Posts (<span id="hs-picked-count"><?php echo count( $picked_ids ); ?></span> selected)</span>
                    <button type="button" class="button button-small" onclick="hsClearAllPickedPosts()">Clear Selected</button>
                </h2>

                <?php if ( ! empty( $picked_posts ) ) : ?>
                    <div style="margin-bottom:12px;padding:10px 12px;background:#eff6ff;border:1px solid #bfdbfe;border-radius:10px;">
                        <div style="font-size:12px;font-weight:800;color:#1e40af;margin-bottom:6px;">Currently Selected Featured Posts:</div>
                        <div id="hs-picked-chips" style="display:flex;flex-wrap:wrap;gap:6px;">
                            <?php foreach ( $picked_posts as $pp ) : ?>
                                <label style="display:inline-flex;align-items:center;gap:5px;padding:4px 9px;background:#fff;border:1px solid #93c5fd;border-radius:6px;font-size:12px;font-weight:600;">
                                    <input type="checkbox" name="featured_post_ids[]" value="<?php echo (int) $pp->ID; ?>" checked="checked" class="hs-picked-sync-cb" data-pid="<?php echo (int) $pp->ID; ?>" />
                                    <span><?php echo esc_html( wp_trim_words( get_the_title( (int) $pp->ID ), 7, '...' ) ); ?></span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php else : ?>
                    <div id="hs-picked-chips" style="display:none;"></div>
                <?php endif; ?>

                <div class="hs-post-picker-grid" id="hs-featured-picker-grid">
                    <?php if ( ! empty( $init_posts ) ) : ?>
                        <?php foreach ( $init_posts as $p ) :
                            $pid     = (int) $p->ID;
                            $checked = in_array( $pid, $picked_ids, true );
                            $thumb   = (string) ( get_the_post_thumbnail_url( $pid, 'thumbnail' ) ?: '' );
                            $pcats   = get_the_category( $pid );
                            $cat_lbl = ( ! empty( $pcats ) && isset( $pcats[0] ) ) ? (string) $pcats[0]->name : ucfirst( (string) $p->post_type );
                            $views   = (int) get_post_meta( $pid, 'hs_views_count', true );
                        ?>
                            <label class="hs-pick-item <?php echo $checked ? 'is-picked' : ''; ?>">
                                <input type="checkbox"
                                       class="hs-pick-cb"
                                       data-pid="<?php echo $pid; ?>"
                                       <?php if ( ! $checked ) : ?>name="featured_post_ids[]"<?php endif; ?>
                                       value="<?php echo $pid; ?>"
                                       <?php checked( $checked ); ?> />
                                <?php if ( '' !== $thumb ) : ?>
                                    <img src="<?php echo esc_url( $thumb ); ?>" alt="" class="hs-pick-thumb" />
                                <?php else : ?>
                                    <span class="hs-pick-thumb" aria-hidden="true">📄</span>
                                <?php endif; ?>
                                <div style="min-width:0;">
                                    <div class="hs-pick-title"><?php echo esc_html( get_the_title( $pid ) ); ?></div>
                                    <div class="hs-pick-meta"><?php echo esc_html( $cat_lbl . ' · ' . get_the_date( 'M j, Y', $pid ) . ' · ' . $views . ' views' ); ?></div>
                                </div>
                            </label>
                        <?php endforeach; ?>
                    <?php else : ?>
                        <div style="padding:20px;color:#64748b;">No published posts found in this category yet.</div>
                    <?php endif; ?>
                </div>

                <div style="margin-top:16px;">
                    <button type="submit" class="button button-primary button-large">💾 Save Featured Posts</button>
                </div>
            </div>
        </form>

        <script>
        (function() {
            var catSel = document.getElementById('hs-featured-cat-select');
            var searchInp = document.getElementById('hs-featured-post-search');
            var grid = document.getElementById('hs-featured-picker-grid');
            var countEl = document.getElementById('hs-picked-count');
            var form = document.getElementById('hs-featured-form');
            var ajaxUrl = '<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>';
            var nonce = '<?php echo esc_js( $ajax_nonce ); ?>';

            var pickedSet = new Set(<?php echo wp_json_encode( $picked_ids ); ?>);

            function syncCountsAndInputs() {
                if (countEl) countEl.textContent = String(pickedSet.size);
                // Ensure each picked ID submits once inside form
                form.querySelectorAll('input.hs-hidden-picked-id').forEach(function(el) { el.remove(); });
                form.querySelectorAll('input[name="featured_post_ids[]"]').forEach(function(el) {
                    if (!el.classList.contains('hs-hidden-picked-id')) {
                        el.removeAttribute('name');
                    }
                });
                pickedSet.forEach(function(id) {
                    var hid = document.createElement('input');
                    hid.type = 'hidden';
                    hid.name = 'featured_post_ids[]';
                    hid.value = String(id);
                    hid.className = 'hs-hidden-picked-id';
                    form.appendChild(hid);
                });
            }

            function escHtml(s) {
                var d = document.createElement('div');
                d.textContent = s == null ? '' : String(s);
                return d.innerHTML;
            }

            function bindCheckboxes() {
                grid.querySelectorAll('.hs-pick-cb').forEach(function(cb) {
                    cb.addEventListener('change', function() {
                        var id = parseInt(cb.getAttribute('data-pid') || '0', 10);
                        var card = cb.closest('.hs-pick-item');
                        if (cb.checked && id > 0) {
                            pickedSet.add(id);
                            if (card) card.classList.add('is-picked');
                        } else {
                            pickedSet.delete(id);
                            if (card) card.classList.remove('is-picked');
                        }
                        syncCountsAndInputs();
                    });
                });
                document.querySelectorAll('.hs-picked-sync-cb').forEach(function(cb) {
                    cb.addEventListener('change', function() {
                        var id = parseInt(cb.getAttribute('data-pid') || '0', 10);
                        if (!cb.checked) {
                            pickedSet.delete(id);
                            var match = grid.querySelector('.hs-pick-cb[data-pid="' + id + '"]');
                            if (match) {
                                match.checked = false;
                                var card = match.closest('.hs-pick-item');
                                if (card) card.classList.remove('is-picked');
                            }
                        } else if (id > 0) {
                            pickedSet.add(id);
                        }
                        syncCountsAndInputs();
                    });
                });
            }

            function loadPosts() {
                var cat = catSel ? catSel.value : '';
                var q = searchInp ? searchInp.value : '';
                grid.innerHTML = '<div style="padding:18px;color:#64748b;">Loading posts...</div>';
                var url = ajaxUrl + '?action=<?php echo esc_js( self::AJAX_ACTION ); ?>&nonce=' + encodeURIComponent(nonce) + '&category=' + encodeURIComponent(cat) + '&q=' + encodeURIComponent(q);
                fetch(url)
                    .then(function(r) { return r.json(); })
                    .then(function(res) {
                        var posts = (res && res.success && res.data && Array.isArray(res.data.posts)) ? res.data.posts : [];
                        if (!posts.length) {
                            grid.innerHTML = '<div style="padding:20px;color:#64748b;">No published posts found in this category.</div>';
                            return;
                        }
                        grid.innerHTML = posts.map(function(p) {
                            var isPicked = pickedSet.has(p.id);
                            var thumb = p.thumb
                                ? '<img src="' + escHtml(p.thumb) + '" alt="" class="hs-pick-thumb" />'
                                : '<span class="hs-pick-thumb" aria-hidden="true">📄</span>';
                            return '<label class="hs-pick-item ' + (isPicked ? 'is-picked' : '') + '">' +
                                '<input type="checkbox" class="hs-pick-cb" data-pid="' + p.id + '" value="' + p.id + '" ' + (isPicked ? 'checked="checked"' : '') + ' />' +
                                thumb +
                                '<div style="min-width:0;">' +
                                    '<div class="hs-pick-title">' + escHtml(p.title) + '</div>' +
                                    '<div class="hs-pick-meta">' + escHtml(p.cat + ' · ' + p.date + ' · ' + p.views + ' views') + '</div>' +
                                '</div>' +
                            '</label>';
                        }).join('');
                        bindCheckboxes();
                    })
                    .catch(function() {
                        grid.innerHTML = '<div style="padding:18px;color:#dc2626;">Could not load posts. Please retry.</div>';
                    });
            }

            window.hsClearAllPickedPosts = function() {
                pickedSet.clear();
                grid.querySelectorAll('.hs-pick-cb').forEach(function(cb) {
                    cb.checked = false;
                    var card = cb.closest('.hs-pick-item');
                    if (card) card.classList.remove('is-picked');
                });
                document.querySelectorAll('.hs-picked-sync-cb').forEach(function(cb) { cb.checked = false; });
                syncCountsAndInputs();
            };

            if (catSel) catSel.addEventListener('change', loadPosts);
            var timer = null;
            if (searchInp) {
                searchInp.addEventListener('input', function() {
                    if (timer) clearTimeout(timer);
                    timer = setTimeout(loadPosts, 260);
                });
            }
            bindCheckboxes();
            syncCountsAndInputs();
        })();
        </script>
        <?php
        self::render_shell_end();
    }

    /**
     * Page 3: Popular Posts Settings.
     */
    public static function render_popular_page(): void {
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( esc_html__( 'Unauthorized access.', 'hackersshikkhok-theme' ) );
        }
        $ds      = DesignSystemManager::get_live();
        $is_on   = ! empty( $ds['sections']['visibility']['popular_posts'] );
        $pos_num = self::get_section_position( 'popular_posts' );
        $count   = (int) ( $ds['sections']['counts']['popular_sidebar'] ?? hs_get_setting( 'popular_posts_count', 4 ) );
        $w_likes = (float) hs_get_setting( 'popular_weight_likes', 1.0 );
        $w_comms = (float) hs_get_setting( 'popular_weight_comments', 1.5 );
        $w_views = (float) hs_get_setting( 'popular_weight_views', 0.5 );

        self::render_shell_start(
            '🔥 Popular Posts Settings',
            'Control visibility, position number, post count, and ranking algorithm weights for Popular Posts.',
            'hs-sec-popular'
        );
        ?>
        <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
            <?php wp_nonce_field( self::NONCE_ACTION, 'hs_modular_nonce' ); ?>
            <input type="hidden" name="action" value="hs_save_modular_section" />
            <input type="hidden" name="hs_scope" value="popular" />
            <input type="hidden" name="redirect_to" value="<?php echo esc_url( admin_url( 'admin.php?page=hs-sec-popular' ) ); ?>" />

            <div class="hs-mod-card">
                <h2>Popular Posts Configuration</h2>

                <div class="hs-mod-row">
                    <div><div class="hs-mod-label">Show Popular Posts</div><div class="hs-mod-help">Toggle ON/OFF on the homepage.</div></div>
                    <div><label class="hs-toggle-lbl"><input type="checkbox" name="is_visible" value="1" <?php checked( $is_on ); ?> /> <span>Enable Popular Posts Section</span></label></div>
                </div>

                <div class="hs-mod-row">
                    <div><div class="hs-mod-label">Section Order Number</div><div class="hs-mod-help">Recommended: <code>2</code> (right below Featured Posts).</div></div>
                    <div><input type="number" name="section_pos" min="1" max="15" value="<?php echo (int) $pos_num; ?>" class="hs-order-num" /></div>
                </div>

                <div class="hs-mod-row">
                    <div><div class="hs-mod-label">Posts Count</div><div class="hs-mod-help">Number of Popular cards shown (1–24).</div></div>
                    <div><input type="number" name="popular_posts_count" min="1" max="24" value="<?php echo (int) $count; ?>" class="small-text" /></div>
                </div>

                <div class="hs-mod-row">
                    <div><div class="hs-mod-label">Ranking Weights</div><div class="hs-mod-help">Score = (Likes × W₁) + (Comments × W₂) + (Views × W₃).</div></div>
                    <div style="display:flex;gap:14px;flex-wrap:wrap;">
                        <label>Likes Weight: <input type="number" step="0.1" min="0" name="popular_weight_likes" value="<?php echo esc_attr( (string) $w_likes ); ?>" class="small-text" /></label>
                        <label>Comments Weight: <input type="number" step="0.1" min="0" name="popular_weight_comments" value="<?php echo esc_attr( (string) $w_comms ); ?>" class="small-text" /></label>
                        <label>Views Weight: <input type="number" step="0.1" min="0" name="popular_weight_views" value="<?php echo esc_attr( (string) $w_views ); ?>" class="small-text" /></label>
                    </div>
                </div>

                <?php
                $sec_layouts = DesignSystemManager::get_section_card_layout_options();
                $pop_d       = (string) ( $ds['cards']['popular_desktop_layout'] ?? hs_get_setting( 'card_layout_popular_desktop', 'inherit' ) );
                $pop_m       = (string) ( $ds['cards']['popular_mobile_layout'] ?? hs_get_setting( 'card_layout_popular_mobile', 'spotlight_right' ) );
                ?>
                <div class="hs-mod-row">
                    <div><div class="hs-mod-label">Popular Card Design (Desktop / Mobile)</div><div class="hs-mod-help">Hero Spotlight Right Thumbnail is recommended on Mobile for rich readability &amp; visual polish.</div></div>
                    <div style="display:flex;gap:14px;flex-wrap:wrap;">
                        <label>Desktop:
                            <select name="card_layout_desktop">
                                <?php foreach ( $sec_layouts as $lk => $llbl ) : ?>
                                    <option value="<?php echo esc_attr( $lk ); ?>" <?php selected( $pop_d, $lk ); ?>><?php echo esc_html( $llbl ); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </label>
                        <label>Mobile:
                            <select name="card_layout_mobile">
                                <?php foreach ( $sec_layouts as $lk => $llbl ) : ?>
                                    <option value="<?php echo esc_attr( $lk ); ?>" <?php selected( $pop_m, $lk ); ?>><?php echo esc_html( $llbl ); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </label>
                    </div>
                </div>

                <div style="margin-top:16px;">
                    <button type="submit" class="button button-primary button-large">💾 Save Popular Posts Settings</button>
                </div>
            </div>
        </form>
        <?php
        self::render_shell_end();
    }

    /**
     * Page 4: Latest Posts Settings.
     */
    public static function render_latest_page(): void {
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( esc_html__( 'Unauthorized access.', 'hackersshikkhok-theme' ) );
        }
        $ds          = DesignSystemManager::get_live();
        $is_on       = ! empty( $ds['sections']['visibility']['latest_split_hub'] );
        $pos_num     = self::get_section_position( 'latest_split_hub' );
        $count       = (int) ( $ds['sections']['counts']['latest_feed'] ?? hs_get_setting( 'latest_posts_count', 6 ) );
        $sort        = (string) ( $ds['sections']['latest_sort'] ?? 'date' );
        $show_filter = (int) hs_get_setting( 'latest_show_filter_bar', 0 );
        $show_lb     = ! empty( $ds['sidebar']['visibility']['sidebar_leaderboard'] );

        self::render_shell_start(
            '📰 Latest Posts Settings',
            'Manage Latest Posts visibility, position number, post count, sort order, and optional filter bar.',
            'hs-sec-latest'
        );
        ?>
        <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
            <?php wp_nonce_field( self::NONCE_ACTION, 'hs_modular_nonce' ); ?>
            <input type="hidden" name="action" value="hs_save_modular_section" />
            <input type="hidden" name="hs_scope" value="latest" />
            <input type="hidden" name="redirect_to" value="<?php echo esc_url( admin_url( 'admin.php?page=hs-sec-latest' ) ); ?>" />

            <div class="hs-mod-card">
                <h2>Latest Posts Configuration</h2>

                <div class="hs-mod-row">
                    <div><div class="hs-mod-label">Show Latest Posts</div><div class="hs-mod-help">Toggle ON/OFF on the homepage.</div></div>
                    <div><label class="hs-toggle-lbl"><input type="checkbox" name="is_visible" value="1" <?php checked( $is_on ); ?> /> <span>Enable Latest Posts Section</span></label></div>
                </div>

                <div class="hs-mod-row">
                    <div><div class="hs-mod-label">Section Order Number</div><div class="hs-mod-help">Recommended: <code>3</code> (right below Popular Posts).</div></div>
                    <div><input type="number" name="section_pos" min="1" max="15" value="<?php echo (int) $pos_num; ?>" class="hs-order-num" /></div>
                </div>

                <div class="hs-mod-row">
                    <div><div class="hs-mod-label">Posts Per Page</div><div class="hs-mod-help">Number of cards before "Load More" button (2–30).</div></div>
                    <div><input type="number" name="latest_posts_count" min="2" max="30" value="<?php echo (int) $count; ?>" class="small-text" /></div>
                </div>

                <div class="hs-mod-row">
                    <div><div class="hs-mod-label">Default Feed Sort</div><div class="hs-mod-help">Initial order of Latest Posts feed.</div></div>
                    <div>
                        <select name="latest_sort">
                            <option value="date" <?php selected( $sort, 'date' ); ?>>Newest First</option>
                            <option value="views" <?php selected( $sort, 'views' ); ?>>Most Viewed</option>
                            <option value="likes" <?php selected( $sort, 'likes' ); ?>>Top Liked</option>
                            <option value="comments" <?php selected( $sort, 'comments' ); ?>>Most Discussed</option>
                        </select>
                    </div>
                </div>

                <div class="hs-mod-row">
                    <div><div class="hs-mod-label">Clean Header Option</div><div class="hs-mod-help">Keep OFF for clean card feed without category/sort pill clutter.</div></div>
                    <div style="display:flex;flex-direction:column;gap:8px;">
                        <label class="hs-toggle-lbl"><input type="checkbox" name="latest_show_filter_bar" value="1" <?php checked( $show_filter, 1 ); ?> /> <span>Show Category &amp; Sort Pill Filter Bar above cards</span></label>
                        <label class="hs-toggle-lbl"><input type="checkbox" name="show_sidebar_leaderboard" value="1" <?php checked( $show_lb ); ?> /> <span>Show Points Leaderboard beside Latest Posts (Desktop)</span></label>
                    </div>
                </div>

                <?php
                $sec_layouts = DesignSystemManager::get_section_card_layout_options();
                $lat_d       = (string) ( $ds['cards']['latest_desktop_layout'] ?? hs_get_setting( 'card_layout_latest_desktop', 'inherit' ) );
                $lat_m       = (string) ( $ds['cards']['latest_mobile_layout'] ?? hs_get_setting( 'card_layout_latest_mobile', 'spotlight_right' ) );
                ?>
                <div class="hs-mod-row">
                    <div><div class="hs-mod-label">Latest Card Design (Desktop / Mobile)</div><div class="hs-mod-help">Applies to initial feed cards and AJAX Load More articles.</div></div>
                    <div style="display:flex;gap:14px;flex-wrap:wrap;">
                        <label>Desktop:
                            <select name="card_layout_desktop">
                                <?php foreach ( $sec_layouts as $lk => $llbl ) : ?>
                                    <option value="<?php echo esc_attr( $lk ); ?>" <?php selected( $lat_d, $lk ); ?>><?php echo esc_html( $llbl ); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </label>
                        <label>Mobile:
                            <select name="card_layout_mobile">
                                <?php foreach ( $sec_layouts as $lk => $llbl ) : ?>
                                    <option value="<?php echo esc_attr( $lk ); ?>" <?php selected( $lat_m, $lk ); ?>><?php echo esc_html( $llbl ); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </label>
                    </div>
                </div>

                <div style="margin-top:16px;">
                    <button type="submit" class="button button-primary button-large">💾 Save Latest Posts Settings</button>
                </div>
            </div>
        </form>
        <?php
        self::render_shell_end();
    }

    /**
     * Page 5: Categories Cards Settings.
     */
    public static function render_categories_page(): void {
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( esc_html__( 'Unauthorized access.', 'hackersshikkhok-theme' ) );
        }
        $ds          = DesignSystemManager::get_live();
        $is_on       = ! empty( $ds['sections']['visibility']['pillars_directory'] );
        $pos_num     = self::get_section_position( 'pillars_directory' );
        $count       = (int) ( $ds['sections']['counts']['categories_grid'] ?? hs_get_setting( 'categories_count', 8 ) );
        $sel_raw     = (string) ( $ds['sections']['categories_slugs'] ?? hs_get_setting( 'categories_selected_slugs', '' ) );
        $sel_slugs   = array_values( array_filter( array_map( 'trim', explode( ',', $sel_raw ) ) ) );
        $all_cats    = get_categories( array( 'orderby' => 'count', 'order' => 'DESC', 'hide_empty' => false ) );

        self::render_shell_start(
            '🗂️ Categories Cards Settings',
            'Configure the modern Categories card grid shown on the homepage.',
            'hs-sec-categories'
        );
        ?>
        <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
            <?php wp_nonce_field( self::NONCE_ACTION, 'hs_modular_nonce' ); ?>
            <input type="hidden" name="action" value="hs_save_modular_section" />
            <input type="hidden" name="hs_scope" value="categories" />
            <input type="hidden" name="redirect_to" value="<?php echo esc_url( admin_url( 'admin.php?page=hs-sec-categories' ) ); ?>" />

            <div class="hs-mod-card">
                <h2>Categories Grid Configuration</h2>

                <div class="hs-mod-row">
                    <div><div class="hs-mod-label">Show Categories Cards</div><div class="hs-mod-help">Toggle ON/OFF on the homepage.</div></div>
                    <div><label class="hs-toggle-lbl"><input type="checkbox" name="is_visible" value="1" <?php checked( $is_on ); ?> /> <span>Enable Categories Section</span></label></div>
                </div>

                <div class="hs-mod-row">
                    <div><div class="hs-mod-label">Section Order Number</div><div class="hs-mod-help">Recommended: <code>4</code> (right below Latest Posts).</div></div>
                    <div><input type="number" name="section_pos" min="1" max="15" value="<?php echo (int) $pos_num; ?>" class="hs-order-num" /></div>
                </div>

                <div class="hs-mod-row">
                    <div><div class="hs-mod-label">Max Category Cards</div><div class="hs-mod-help">Maximum number of category cards to display (2–24).</div></div>
                    <div><input type="number" name="categories_count" min="2" max="24" value="<?php echo (int) $count; ?>" class="small-text" /></div>
                </div>

                <div class="hs-mod-row">
                    <div><div class="hs-mod-label">Select Specific Categories</div><div class="hs-mod-help">Leave all unchecked to automatically show top categories by article count.</div></div>
                    <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(210px,1fr));gap:8px;">
                        <?php foreach ( $all_cats as $cat ) :
                            if ( 'uncategorized' === $cat->slug ) {
                                continue;
                            }
                            $checked = in_array( $cat->slug, $sel_slugs, true );
                        ?>
                            <label style="display:flex;align-items:center;gap:6px;padding:7px 10px;border:1px solid #e2e8f0;border-radius:8px;background:#f8fafc;">
                                <input type="checkbox" name="categories_selected_slugs[]" value="<?php echo esc_attr( $cat->slug ); ?>" <?php checked( $checked ); ?> />
                                <span style="font-weight:600;"><?php echo esc_html( $cat->name ); ?></span>
                                <span style="margin-left:auto;color:#64748b;font-size:11px;">(<?php echo (int) $cat->count; ?>)</span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div style="margin-top:16px;">
                    <button type="submit" class="button button-primary button-large">💾 Save Categories Settings</button>
                </div>
            </div>
        </form>
        <?php
        self::render_shell_end();
    }

    /**
     * Page 6: Community Q&A Settings.
     */
    public static function render_qa_page(): void {
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( esc_html__( 'Unauthorized access.', 'hackersshikkhok-theme' ) );
        }
        $ds      = DesignSystemManager::get_live();
        $is_on   = ! empty( $ds['sections']['visibility']['community_forum'] );
        $pos_num = self::get_section_position( 'community_forum' );
        $count   = (int) ( $ds['sections']['counts']['qa_sidebar'] ?? hs_get_setting( 'qa_showcase_count', 3 ) );

        self::render_shell_start(
            '💬 Community Q&A Forum Settings',
            'Control the Community Q&A section below Categories on the homepage.',
            'hs-sec-qa'
        );
        ?>
        <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
            <?php wp_nonce_field( self::NONCE_ACTION, 'hs_modular_nonce' ); ?>
            <input type="hidden" name="action" value="hs_save_modular_section" />
            <input type="hidden" name="hs_scope" value="qa" />
            <input type="hidden" name="redirect_to" value="<?php echo esc_url( admin_url( 'admin.php?page=hs-sec-qa' ) ); ?>" />

            <div class="hs-mod-card">
                <h2>Community Q&amp;A Configuration</h2>

                <div class="hs-mod-row">
                    <div><div class="hs-mod-label">Show Community Q&amp;A</div><div class="hs-mod-help">Toggle ON/OFF on the homepage.</div></div>
                    <div><label class="hs-toggle-lbl"><input type="checkbox" name="is_visible" value="1" <?php checked( $is_on ); ?> /> <span>Enable Community Q&amp;A Section</span></label></div>
                </div>

                <div class="hs-mod-row">
                    <div><div class="hs-mod-label">Section Order Number</div><div class="hs-mod-help">Recommended: <code>5</code> (right below Categories).</div></div>
                    <div><input type="number" name="section_pos" min="1" max="15" value="<?php echo (int) $pos_num; ?>" class="hs-order-num" /></div>
                </div>

                <div class="hs-mod-row">
                    <div><div class="hs-mod-label">Questions to Display</div><div class="hs-mod-help">Number of recent forum questions shown (1–12).</div></div>
                    <div><input type="number" name="qa_showcase_count" min="1" max="12" value="<?php echo (int) $count; ?>" class="small-text" /></div>
                </div>

                <div style="margin-top:16px;display:flex;gap:10px;align-items:center;">
                    <button type="submit" class="button button-primary button-large">💾 Save Community Q&amp;A Settings</button>
                    <a href="<?php echo esc_url( admin_url( 'edit.php?post_type=hs_question' ) ); ?>" class="button button-secondary">Manage Q&amp;A Questions →</a>
                </div>
            </div>
        </form>
        <?php
        self::render_shell_end();
    }

    /**
     * Page 7: Tools Center Settings.
     */
    public static function render_tools_page(): void {
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( esc_html__( 'Unauthorized access.', 'hackersshikkhok-theme' ) );
        }
        $ds          = DesignSystemManager::get_live();
        $is_on       = ! empty( $ds['sections']['visibility']['tools_showcase'] );
        $pos_num     = self::get_section_position( 'tools_showcase' );
        $count       = (int) ( $ds['sections']['counts']['tools_showcase'] ?? hs_get_setting( 'featured_tools_count', 4 ) );
        $show_tabs   = (int) hs_get_setting( 'tools_show_filter_tabs', 0 );
        $banner_ttl  = (string) hs_get_setting( 'tools_center_banner_title', 'Tools Center' );
        $banner_desc = (string) hs_get_setting( 'tools_center_banner_desc', 'Explore 100% browser-private security, crypto, DNS, JSON & coding utilities.' );

        self::render_shell_start(
            '⚡ Tools Center Settings',
            'Customize the Tools Center showcase card and quick-launch tool cards on the homepage.',
            'hs-sec-tools'
        );
        ?>
        <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
            <?php wp_nonce_field( self::NONCE_ACTION, 'hs_modular_nonce' ); ?>
            <input type="hidden" name="action" value="hs_save_modular_section" />
            <input type="hidden" name="hs_scope" value="tools" />
            <input type="hidden" name="redirect_to" value="<?php echo esc_url( admin_url( 'admin.php?page=hs-sec-tools' ) ); ?>" />

            <div class="hs-mod-card">
                <h2>Tools Center Configuration</h2>

                <div class="hs-mod-row">
                    <div><div class="hs-mod-label">Show Tools Center</div><div class="hs-mod-help">Toggle ON/OFF on the homepage.</div></div>
                    <div><label class="hs-toggle-lbl"><input type="checkbox" name="is_visible" value="1" <?php checked( $is_on ); ?> /> <span>Enable Tools Center Section</span></label></div>
                </div>

                <div class="hs-mod-row">
                    <div><div class="hs-mod-label">Section Order Number</div><div class="hs-mod-help">Recommended: <code>6</code> (right below Community Q&amp;A).</div></div>
                    <div><input type="number" name="section_pos" min="1" max="15" value="<?php echo (int) $pos_num; ?>" class="hs-order-num" /></div>
                </div>

                <div class="hs-mod-row">
                    <div><div class="hs-mod-label">Tool Cards Count</div><div class="hs-mod-help">Number of verified tools cards shown (2–24).</div></div>
                    <div><input type="number" name="featured_tools_count" min="2" max="24" value="<?php echo (int) $count; ?>" class="small-text" /></div>
                </div>

                <div class="hs-mod-row">
                    <div><div class="hs-mod-label">Tools Center Title</div><div class="hs-mod-help">Heading displayed on the Tools Center card &amp; section.</div></div>
                    <div><input type="text" name="tools_center_banner_title" value="<?php echo esc_attr( $banner_ttl ); ?>" class="regular-text" /></div>
                </div>

                <div class="hs-mod-row">
                    <div><div class="hs-mod-label">Tools Center Subtitle</div><div class="hs-mod-help">Short description inside the Tools Center hub banner.</div></div>
                    <div><input type="text" name="tools_center_banner_desc" value="<?php echo esc_attr( $banner_desc ); ?>" class="large-text" /></div>
                </div>

                <div class="hs-mod-row">
                    <div><div class="hs-mod-label">Category Filter Tabs</div><div class="hs-mod-help">Keep OFF for clean uncluttered layout; turn ON to show horizontal category tabs.</div></div>
                    <div><label class="hs-toggle-lbl"><input type="checkbox" name="tools_show_filter_tabs" value="1" <?php checked( $show_tabs, 1 ); ?> /> <span>Show Tool Category Tabs on Homepage</span></label></div>
                </div>

                <div style="margin-top:16px;">
                    <button type="submit" class="button button-primary button-large">💾 Save Tools Center Settings</button>
                </div>
            </div>
        </form>
        <?php
        self::render_shell_end();
    }

    /**
     * Page 8: Courses Settings.
     */
    public static function render_courses_page(): void {
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( esc_html__( 'Unauthorized access.', 'hackersshikkhok-theme' ) );
        }
        $ds        = DesignSystemManager::get_live();
        $is_on     = ! empty( $ds['sections']['visibility']['academy_showcase'] );
        $pos_num   = self::get_section_position( 'academy_showcase' );
        $count     = (int) ( $ds['sections']['counts']['academy_showcase'] ?? hs_get_setting( 'academy_courses_count', 4 ) );
        $show_tabs = (int) hs_get_setting( 'courses_show_filter_tabs', 0 );

        self::render_shell_start(
            '🎓 Courses Section Settings',
            'Control the Courses showcase displayed right above the Footer.',
            'hs-sec-courses'
        );
        ?>
        <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
            <?php wp_nonce_field( self::NONCE_ACTION, 'hs_modular_nonce' ); ?>
            <input type="hidden" name="action" value="hs_save_modular_section" />
            <input type="hidden" name="hs_scope" value="courses" />
            <input type="hidden" name="redirect_to" value="<?php echo esc_url( admin_url( 'admin.php?page=hs-sec-courses' ) ); ?>" />

            <div class="hs-mod-card">
                <h2>Courses Showcase Configuration</h2>

                <div class="hs-mod-row">
                    <div><div class="hs-mod-label">Show Courses</div><div class="hs-mod-help">Toggle ON/OFF on the homepage.</div></div>
                    <div><label class="hs-toggle-lbl"><input type="checkbox" name="is_visible" value="1" <?php checked( $is_on ); ?> /> <span>Enable Courses Section</span></label></div>
                </div>

                <div class="hs-mod-row">
                    <div><div class="hs-mod-label">Section Order Number</div><div class="hs-mod-help">Recommended: <code>7</code> (below Tools Center, above Footer).</div></div>
                    <div><input type="number" name="section_pos" min="1" max="15" value="<?php echo (int) $pos_num; ?>" class="hs-order-num" /></div>
                </div>

                <div class="hs-mod-row">
                    <div><div class="hs-mod-label">Courses to Display</div><div class="hs-mod-help">Number of Course cards shown (1–12).</div></div>
                    <div><input type="number" name="academy_courses_count" min="1" max="12" value="<?php echo (int) $count; ?>" class="small-text" /></div>
                </div>

                <div class="hs-mod-row">
                    <div><div class="hs-mod-label">Faculty Filter Tabs</div><div class="hs-mod-help">Keep OFF for clean uncluttered layout; turn ON to show filter pills.</div></div>
                    <div><label class="hs-toggle-lbl"><input type="checkbox" name="courses_show_filter_tabs" value="1" <?php checked( $show_tabs, 1 ); ?> /> <span>Show Course Filter Tabs on Homepage</span></label></div>
                </div>

                <div style="margin-top:16px;display:flex;gap:10px;align-items:center;">
                    <button type="submit" class="button button-primary button-large">💾 Save Courses Settings</button>
                    <a href="<?php echo esc_url( admin_url( 'edit.php?post_type=hs_course' ) ); ?>" class="button button-secondary">Manage All Courses →</a>
                </div>
            </div>
        </form>
        <?php
        self::render_shell_end();
    }

    /**
     * Page 9: Points & Level Leaderboard Settings (Up/Down Orderable).
     */
    public static function render_leaderboard_page(): void {
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( esc_html__( 'Unauthorized access.', 'hackersshikkhok-theme' ) );
        }
        $ds      = DesignSystemManager::get_live();
        $is_on   = ! empty( $ds['sections']['visibility']['community_leaderboard'] );
        $pos_num = self::get_section_position( 'community_leaderboard' );
        $count   = (int) ( $ds['sections']['counts']['contributors'] ?? hs_get_setting( 'top_contributors_count', 5 ) );

        self::render_shell_start(
            '🏆 Points & Level Leaderboard Settings',
            'Control the homepage Leaderboard placement (bottom by default, or move Up/Down to any position) and how many top members display.',
            'hs-sec-leaderboard'
        );
        ?>
        <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
            <?php wp_nonce_field( self::NONCE_ACTION, 'hs_modular_nonce' ); ?>
            <input type="hidden" name="action" value="hs_save_modular_section" />
            <input type="hidden" name="hs_scope" value="leaderboard" />
            <input type="hidden" name="redirect_to" value="<?php echo esc_url( admin_url( 'admin.php?page=hs-sec-leaderboard' ) ); ?>" />

            <div class="hs-mod-card">
                <h2>Leaderboard Configuration</h2>

                <div class="hs-mod-row">
                    <div><div class="hs-mod-label">Show Leaderboard Section</div><div class="hs-mod-help">Displays ranked members with Points (PTS) and Level badges on the homepage.</div></div>
                    <div><label class="hs-toggle-lbl"><input type="checkbox" name="is_visible" value="1" <?php checked( $is_on ); ?> /> <span>Enable Homepage Leaderboard Section</span></label></div>
                </div>

                <div class="hs-mod-row">
                    <div><div class="hs-mod-label">Section Order Number</div><div class="hs-mod-help">Set <code>8</code> for bottom of homepage (default), or <code>1</code>–<code>7</code> to move higher.</div></div>
                    <div><input type="number" name="section_pos" min="1" max="16" value="<?php echo (int) $pos_num; ?>" class="hs-order-num" /></div>
                </div>

                <div class="hs-mod-row">
                    <div><div class="hs-mod-label">Members to Display</div><div class="hs-mod-help">Number of top ranked contributors shown (3–12).</div></div>
                    <div><input type="number" name="top_contributors_count" min="3" max="12" value="<?php echo (int) $count; ?>" class="small-text" /></div>
                </div>

                <div style="margin-top:16px;display:flex;gap:10px;align-items:center;">
                    <button type="submit" class="button button-primary button-large">💾 Save Leaderboard Settings</button>
                    <a href="<?php echo esc_url( admin_url( 'admin.php?page=hs-points-rewards' ) ); ?>" class="button button-secondary">Manage Points &amp; Levels →</a>
                </div>
            </div>
        </form>
        <?php
        self::render_shell_end();
    }

    /**
     * Dashboard Widget 1: Quick Section Order (1, 2, 3...) + Show/Hide.
     */
    public static function render_dash_order_widget(): void {
        $ds       = DesignSystemManager::get_live();
        $order    = (array) ( $ds['sections']['order'] ?? array() );
        $vis      = (array) ( $ds['sections']['visibility'] ?? array() );
        $meta_map = self::get_section_meta_map();
        $core_set = array( 'featured_spotlight', 'popular_posts', 'latest_split_hub', 'pillars_directory', 'community_forum', 'tools_showcase', 'academy_showcase', 'community_leaderboard' );
        ?>
        <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
            <?php wp_nonce_field( self::NONCE_ACTION, 'hs_modular_nonce' ); ?>
            <input type="hidden" name="action" value="hs_save_modular_section" />
            <input type="hidden" name="hs_scope" value="order" />
            <input type="hidden" name="redirect_to" value="<?php echo esc_url( admin_url( 'index.php' ) ); ?>" />
            <p style="margin:0 0 8px;color:#475569;font-size:12px;">Change <strong>1, 2, 3...</strong> order or toggle Show/Hide directly from your Dashboard:</p>
            <table class="widefat striped" style="margin-bottom:10px;">
                <thead><tr><th style="width:58px;">#</th><th>Section</th><th style="width:65px;">Show</th></tr></thead>
                <tbody>
                <?php $i = 1; foreach ( $order as $sk ) :
                    if ( ! isset( $meta_map[ $sk ] ) ) {
                        continue;
                    }
                    $info  = $meta_map[ $sk ];
                    $is_on = ! empty( $vis[ $sk ] );
                    if ( ! $is_on && ! in_array( $sk, $core_set, true ) ) {
                        // Keep hidden optional inputs preserved via hidden number
                        echo '<input type="hidden" name="order_num[' . esc_attr( $sk ) . ']" value="' . (int) $i . '" />';
                        $i++;
                        continue;
                    }
                ?>
                    <tr>
                        <td><input type="number" name="order_num[<?php echo esc_attr( $sk ); ?>]" value="<?php echo (int) $i; ?>" min="1" max="99" style="width:52px;text-align:center;font-weight:700;" /></td>
                        <td>
                            <a href="<?php echo esc_url( admin_url( 'admin.php?page=' . $info['page'] ) ); ?>" style="font-weight:700;text-decoration:none;">
                                <?php echo esc_html( $info['icon'] . ' ' . $info['title'] ); ?>
                            </a>
                        </td>
                        <td><input type="checkbox" name="vis[<?php echo esc_attr( $sk ); ?>]" value="1" <?php checked( $is_on ); ?> /></td>
                    </tr>
                <?php $i++; endforeach; ?>
                </tbody>
            </table>
            <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;">
                <button type="submit" class="button button-primary">Save Order</button>
                <a href="<?php echo esc_url( admin_url( 'admin.php?page=hs-homepage-manager' ) ); ?>" class="button button-secondary">Full Section Manager →</a>
            </div>
        </form>
        <?php
    }

    /**
     * Dashboard Widget 2: Featured Posts Quick Category & Count Control.
     */
    public static function render_dash_featured_widget(): void {
        $ds         = DesignSystemManager::get_live();
        $is_on      = ! empty( $ds['sections']['visibility']['featured_spotlight'] );
        $pos_num    = self::get_section_position( 'featured_spotlight' );
        $count      = (int) ( $ds['sections']['counts']['featured_spotlight'] ?? hs_get_setting( 'featured_posts_count', 3 ) );
        $sel_cat    = (string) ( $ds['sections']['featured_category'] ?? hs_get_setting( 'featured_category', '' ) );
        $raw_ids    = (string) ( $ds['sections']['spotlight_ids'] ?? hs_get_setting( 'home_curated_post_ids', '' ) );
        $picked_cnt = count( array_filter( array_map( 'intval', explode( ',', $raw_ids ) ) ) );
        $cats       = get_categories( array( 'orderby' => 'count', 'order' => 'DESC', 'hide_empty' => false ) );
        ?>
        <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
            <?php wp_nonce_field( self::NONCE_ACTION, 'hs_modular_nonce' ); ?>
            <input type="hidden" name="action" value="hs_save_modular_section" />
            <input type="hidden" name="hs_scope" value="featured" />
            <input type="hidden" name="section_pos" value="<?php echo (int) $pos_num; ?>" />
            <?php foreach ( array_filter( array_map( 'intval', explode( ',', $raw_ids ) ) ) as $pid ) : ?>
                <input type="hidden" name="featured_post_ids[]" value="<?php echo (int) $pid; ?>" />
            <?php endforeach; ?>
            <input type="hidden" name="redirect_to" value="<?php echo esc_url( admin_url( 'index.php' ) ); ?>" />

            <p style="margin:0 0 10px;">
                <label style="font-weight:700;"><input type="checkbox" name="is_visible" value="1" <?php checked( $is_on ); ?> /> Show Featured Posts (Order #<?php echo (int) $pos_num; ?>)</label>
            </p>
            <p style="margin:0 0 10px;">
                <label style="display:block;font-weight:600;margin-bottom:4px;">Category Source:</label>
                <select name="featured_category" style="width:100%;">
                    <option value="">All Categories (Auto / Selected)</option>
                    <?php foreach ( $cats as $c ) :
                        if ( 'uncategorized' === $c->slug ) {
                            continue;
                        }
                    ?>
                        <option value="<?php echo esc_attr( $c->slug ); ?>" <?php selected( $sel_cat, $c->slug ); ?>>
                            <?php echo esc_html( $c->name . ' (' . (int) $c->count . ')' ); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </p>
            <p style="margin:0 0 12px;display:flex;justify-content:space-between;align-items:center;">
                <label>Count: <input type="number" name="featured_posts_count" min="1" max="12" value="<?php echo (int) $count; ?>" style="width:60px;" /></label>
                <span style="color:#2563eb;font-weight:700;"><?php echo (int) $picked_cnt; ?> specific posts picked</span>
            </p>
            <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;">
                <button type="submit" class="button button-primary">Save</button>
                <a href="<?php echo esc_url( admin_url( 'admin.php?page=hs-sec-featured' ) ); ?>" class="button button-secondary">Pick Category &amp; Posts →</a>
            </div>
        </form>
        <?php
    }

    /**
     * Dashboard Widget 3: Popular Posts, Latest Posts & Categories Status & Quick Links.
     */
    public static function render_dash_feeds_widget(): void {
        $ds    = DesignSystemManager::get_live();
        $vis   = (array) ( $ds['sections']['visibility'] ?? array() );
        $cnt   = (array) ( $ds['sections']['counts'] ?? array() );
        $items = array(
            array( 'key' => 'popular_posts', 'title' => '🔥 Popular Posts', 'count' => (int) ( $cnt['popular_sidebar'] ?? 4 ), 'page' => 'hs-sec-popular' ),
            array( 'key' => 'latest_split_hub', 'title' => '📰 Latest Posts', 'count' => (int) ( $cnt['latest_feed'] ?? 6 ), 'page' => 'hs-sec-latest' ),
            array( 'key' => 'pillars_directory', 'title' => '🗂️ Categories Cards', 'count' => (int) ( $cnt['categories_grid'] ?? 8 ), 'page' => 'hs-sec-categories' ),
        );
        ?>
        <table class="widefat striped">
            <thead><tr><th>Section</th><th>Order</th><th>Items</th><th>Action</th></tr></thead>
            <tbody>
            <?php foreach ( $items as $it ) :
                $on  = ! empty( $vis[ $it['key'] ] );
                $pos = self::get_section_position( $it['key'] );
            ?>
                <tr>
                    <td>
                        <strong><?php echo esc_html( $it['title'] ); ?></strong>
                        <span style="display:inline-block;margin-left:4px;font-size:11px;color:<?php echo $on ? '#059669' : '#dc2626'; ?>;font-weight:700;">
                            (<?php echo $on ? 'ON' : 'OFF'; ?>)
                        </span>
                    </td>
                    <td>#<?php echo (int) $pos; ?></td>
                    <td><?php echo (int) $it['count']; ?></td>
                    <td><a href="<?php echo esc_url( admin_url( 'admin.php?page=' . $it['page'] ) ); ?>" class="button button-small">Edit →</a></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?php
    }

    /**
     * Dashboard Widget 4: Community Q&A, Tools Center & Courses Status & Quick Links.
     */
    public static function render_dash_hubs_widget(): void {
        $ds    = DesignSystemManager::get_live();
        $vis   = (array) ( $ds['sections']['visibility'] ?? array() );
        $cnt   = (array) ( $ds['sections']['counts'] ?? array() );
        $items = array(
            array( 'key' => 'community_forum', 'title' => '💬 Community Q&A', 'count' => (int) ( $cnt['qa_sidebar'] ?? 3 ), 'page' => 'hs-sec-qa' ),
            array( 'key' => 'tools_showcase', 'title' => '⚡ Tools Center', 'count' => (int) ( $cnt['tools_showcase'] ?? 4 ), 'page' => 'hs-sec-tools' ),
            array( 'key' => 'academy_showcase', 'title' => '🎓 Courses', 'count' => (int) ( $cnt['academy_showcase'] ?? 4 ), 'page' => 'hs-sec-courses' ),
            array( 'key' => 'community_leaderboard', 'title' => '🏆 Leaderboard', 'count' => (int) ( $cnt['contributors'] ?? 5 ), 'page' => 'hs-sec-leaderboard' ),
        );
        ?>
        <table class="widefat striped">
            <thead><tr><th>Section</th><th>Order</th><th>Items</th><th>Action</th></tr></thead>
            <tbody>
            <?php foreach ( $items as $it ) :
                $on  = ! empty( $vis[ $it['key'] ] );
                $pos = self::get_section_position( $it['key'] );
            ?>
                <tr>
                    <td>
                        <strong><?php echo esc_html( $it['title'] ); ?></strong>
                        <span style="display:inline-block;margin-left:4px;font-size:11px;color:<?php echo $on ? '#059669' : '#dc2626'; ?>;font-weight:700;">
                            (<?php echo $on ? 'ON' : 'OFF'; ?>)
                        </span>
                    </td>
                    <td>#<?php echo (int) $pos; ?></td>
                    <td><?php echo (int) $it['count']; ?></td>
                    <td><a href="<?php echo esc_url( admin_url( 'admin.php?page=' . $it['page'] ) ); ?>" class="button button-small">Edit →</a></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?php
    }
}
