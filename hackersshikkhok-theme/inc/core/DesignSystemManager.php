<?php
/**
 * Design System Draft/Live/Snapshot Manager for HackersShikkhok Ecosystem.
 * Stores non-destructive presentation & layout rules independently of CPT/post content.
 *
 * @package HackersShikkhok\Theme\Core
 */

declare(strict_types=1);

namespace HackersShikkhok\Theme\Core;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class DesignSystemManager {

    public const OPT_DRAFT     = 'hs_design_system_draft';
    public const OPT_LIVE      = 'hs_design_system_live';
    public const OPT_SNAPSHOTS = 'hs_design_system_snapshots';
    public const MAX_SNAPSHOTS = 15;

    /**
     * Allowed section card variants.
     *
     * @return array<int,string>
     */
    public static function get_card_variants(): array {
        return array( 'compact', 'standard', 'large', 'horizontal', 'vertical', 'featured', 'minimal' );
    }

    /**
     * Curated multi-platform theme palettes.
     *
     * @return array<string,array<string,string>>
     */
    public static function get_presets(): array {
        return array(
            'cyber_pro' => array(
                'label'            => 'Cyber Pro (Default)',
                'primary'          => '#1D4ED8',
                'secondary'        => '#4338CA',
                'editorial_accent' => '#1D4ED8',
                'tools_accent'     => '#0F766E',
                'academy_accent'   => '#4338CA',
                'community_accent' => '#9A3412',
            ),
            'midnight_cyan' => array(
                'label'            => 'Midnight Matrix Cyan',
                'primary'          => '#0369A1',
                'secondary'        => '#4338CA',
                'editorial_accent' => '#0369A1',
                'tools_accent'     => '#0F766E',
                'academy_accent'   => '#4338CA',
                'community_accent' => '#9A3412',
            ),
            'emerald_sec' => array(
                'label'            => 'Emerald Defense Terminal',
                'primary'          => '#047857',
                'secondary'        => '#0F766E',
                'editorial_accent' => '#047857',
                'tools_accent'     => '#0369A1',
                'academy_accent'   => '#6D28D9',
                'community_accent' => '#9A3412',
            ),
            'crimson_redteam' => array(
                'label'            => 'Crimson Red Team',
                'primary'          => '#B91C1C',
                'secondary'        => '#7E22CE',
                'editorial_accent' => '#B91C1C',
                'tools_accent'     => '#0F766E',
                'academy_accent'   => '#6D28D9',
                'community_accent' => '#9A3412',
            ),
        );
    }

    /**
     * Master Homepage section registry with human labels and pillar ownership.
     *
     * @return array<string,array<string,string>>
     */
    public static function get_section_registry(): array {
        return array(
            'hero_search_command'   => array( 'label' => 'Authority Hero & Live Search', 'pillar' => 'editorial' ),
            'featured_spotlight'    => array( 'label' => 'Featured Posts', 'pillar' => 'editorial' ),
            'popular_posts'         => array( 'label' => 'Popular Posts', 'pillar' => 'editorial' ),
            'latest_split_hub'      => array( 'label' => 'Latest Posts', 'pillar' => 'editorial' ),
            'pillars_directory'     => array( 'label' => 'Categories Grid', 'pillar' => 'editorial' ),
            'community_forum'       => array( 'label' => 'Community Q&A Forum', 'pillar' => 'community' ),
            'tools_showcase'        => array( 'label' => 'Tools Center', 'pillar' => 'tools' ),
            'academy_showcase'      => array( 'label' => 'Courses', 'pillar' => 'academy' ),
            'tech_hardware_pulse'   => array( 'label' => 'Tech & Hardware Pulse', 'pillar' => 'editorial' ),
            'tutorials_grid'        => array( 'label' => 'Step-by-Step Tutorials', 'pillar' => 'editorial' ),
            'community_leaderboard' => array( 'label' => 'Points & Level Leaderboard', 'pillar' => 'community' ),
            'stories_bar'           => array( 'label' => 'Member Stories Strip (Optional)', 'pillar' => 'community' ),
            'hero_trending'         => array( 'label' => 'Hero Trending Slider (Optional)', 'pillar' => 'editorial' ),
            'search_bar'            => array( 'label' => 'Search Bar Card (Optional)', 'pillar' => 'editorial' ),
            'notice_bar'            => array( 'label' => 'Platform Notice Strip (Optional)', 'pillar' => 'editorial' ),
            'video_hub'             => array( 'label' => 'Video Learning Center (Optional)', 'pillar' => 'academy' ),
            'author_cta'            => array( 'label' => 'Contributor CTA Banner (Optional)', 'pillar' => 'community' ),
        );
    }

    /**
     * Sidebar widget registry with human labels.
     *
     * @return array<string,string>
     */
    public static function get_sidebar_registry(): array {
        return array(
            'sidebar_categories'  => 'Categories Card (Icons & Post Counts)',
            'sidebar_leaderboard' => 'User Points Leaderboard (Ranked 1, 2, 3... by XP)',
            'sidebar_popular'     => 'Sidebar Popular Articles Digest',
            'sidebar_qa'          => 'Sidebar Community Q&A Highlight',
        );
    }

    /**
     * Allowed Desktop & Mobile post card layout options.
     *
     * @return array<string,string>
     */
    public static function get_card_layout_options(): array {
        return array(
            'vertical_top'    => 'Vertical Card (Top Thumbnail + Category Overlay)',
            'horizontal_left' => 'Horizontal Compact (Left Thumbnail + Title & Bottom Meta)',
            'spotlight_left'  => 'Hero Spotlight Card — Left Thumbnail (Spacious + Excerpt & Author Chip)',
            'spotlight_right' => 'Hero Spotlight Card — Right Thumbnail (Hero Slider Proportions)',
            'compact'         => 'Compact Text Card (No Thumbnail)',
            'minimal'         => 'Minimal Editorial List Card',
            'featured'        => 'Featured Accent Card',
        );
    }

    /**
     * Allowed section-level layout overrides (allows inheriting global default).
     *
     * @return array<string,string>
     */
    public static function get_section_card_layout_options(): array {
        return array_merge(
            array( 'inherit' => 'Use Global Default Layout' ),
            self::get_card_layout_options()
        );
    }

    /**
     * Default complete Design System schema.
     *
     * @return array<string,mixed>
     */
    public static function get_schema_defaults(): array {
        return array(
            'version' => '3.1.0',
            'tokens'  => array(
                'preset'           => 'cyber_pro',
                'color_mode'       => (string) hs_get_setting( 'default_color_mode', 'system' ),
                'primary'          => (string) hs_get_setting( 'primary_color', '#1D4ED8' ),
                'secondary'        => (string) hs_get_setting( 'secondary_color', '#4338CA' ),
                'editorial_accent' => '#1D4ED8',
                'tools_accent'     => '#0F766E',
                'academy_accent'   => '#4338CA',
                'community_accent' => '#9A3412',
                'radius_card'      => 14,
                'density'          => 'comfortable', // compact | comfortable | spacious
                'font_scale'       => 100, // 90..115 (%)
            ),
            'hero' => array(
                'source'         => 'curated_fallback', // curated_fallback | score | views | comments | likes | latest | category
                'curated_ids'    => (string) hs_get_setting( 'trending_slider_post_ids', '' ),
                'category_slug'  => (string) hs_get_setting( 'trending_slider_category', '' ),
                'count'          => (int) hs_get_setting( 'trending_posts_count', 6 ),
                'autoplay_sec'   => (int) hs_get_setting( 'trending_slider_autoplay_sec', 5 ),
                'show_excerpt'   => 1,
                'show_metrics'   => 1,
            ),
            'cards' => array(
                'desktop_layout'             => (string) hs_get_setting( 'card_layout_desktop', 'vertical_top' ),
                'mobile_layout'              => in_array( (string) hs_get_setting( 'card_layout_mobile', 'spotlight_right' ), array( '', 'horizontal_left', 'spotlight_left' ), true ) ? 'spotlight_right' : (string) hs_get_setting( 'card_layout_mobile', 'spotlight_right' ),
                'popular_desktop_layout'     => (string) hs_get_setting( 'card_layout_popular_desktop', 'inherit' ),
                'popular_mobile_layout'      => in_array( (string) hs_get_setting( 'card_layout_popular_mobile', 'spotlight_right' ), array( '', 'horizontal_left', 'spotlight_left', 'inherit' ), true ) ? 'spotlight_right' : (string) hs_get_setting( 'card_layout_popular_mobile', 'spotlight_right' ),
                'latest_desktop_layout'      => (string) hs_get_setting( 'card_layout_latest_desktop', 'inherit' ),
                'latest_mobile_layout'       => in_array( (string) hs_get_setting( 'card_layout_latest_mobile', 'spotlight_right' ), array( '', 'horizontal_left', 'spotlight_left', 'inherit' ), true ) ? 'spotlight_right' : (string) hs_get_setting( 'card_layout_latest_mobile', 'spotlight_right' ),
                'featured_desktop_layout'    => (string) hs_get_setting( 'card_layout_featured_desktop', 'inherit' ),
                'featured_mobile_layout'     => (string) hs_get_setting( 'card_layout_featured_mobile', 'inherit' ),
                'tutorials_desktop_layout'   => (string) hs_get_setting( 'card_layout_tutorials_desktop', 'inherit' ),
                'tutorials_mobile_layout'    => (string) hs_get_setting( 'card_layout_tutorials_mobile', 'inherit' ),
                'pulse_desktop_layout'       => (string) hs_get_setting( 'card_layout_pulse_desktop', 'inherit' ),
                'pulse_mobile_layout'        => (string) hs_get_setting( 'card_layout_pulse_mobile', 'inherit' ),
                'featured_spotlight_variant' => 'featured',
                'latest_feed_variant'        => 'standard',
                'tools_variant'              => 'standard',
                'academy_variant'            => 'standard',
                'tutorials_variant'          => 'standard',
                'pulse_variant'              => 'compact',
                'show_thumb'                 => 1,
                'show_excerpt'               => 1,
                'show_author'                => 1,
                'show_metrics'               => 1,
            ),
            'sections' => array(
                'order' => array_keys( self::get_section_registry() ),
                'visibility' => array(
                    'hero_search_command'   => 1,
                    'featured_spotlight'    => 1,
                    'popular_posts'         => 1,
                    'latest_split_hub'      => 1,
                    'pillars_directory'     => 1,
                    'community_forum'       => 1,
                    'tools_showcase'        => 1,
                    'academy_showcase'      => 1,
                    'tech_hardware_pulse'   => 1,
                    'tutorials_grid'        => 1,
                    'community_leaderboard' => 0,
                    'stories_bar'           => 0,
                    'hero_trending'         => 0,
                    'search_bar'            => 0,
                    'notice_bar'            => 0,
                    'video_hub'             => 0,
                    'author_cta'            => 0,
                ),
                'counts' => array(
                    'featured_spotlight' => (int) hs_get_setting( 'featured_posts_count', 3 ),
                    'popular_sidebar'    => (int) hs_get_setting( 'popular_posts_count', 4 ),
                    'latest_feed'        => (int) hs_get_setting( 'latest_posts_count', 6 ),
                    'categories_grid'    => (int) hs_get_setting( 'categories_count', 8 ),
                    'qa_sidebar'         => (int) hs_get_setting( 'qa_showcase_count', 3 ),
                    'tools_showcase'     => (int) hs_get_setting( 'featured_tools_count', 4 ),
                    'academy_showcase'   => (int) hs_get_setting( 'academy_courses_count', 4 ),
                    'tech_hardware_pulse'=> 4,
                    'tutorials_grid'     => (int) hs_get_setting( 'tutorials_count', 4 ),
                    'contributors'       => (int) hs_get_setting( 'top_contributors_count', 5 ),
                ),
                'spotlight_ids'     => (string) hs_get_setting( 'home_curated_post_ids', '' ),
                'featured_category' => (string) hs_get_setting( 'featured_category', '' ),
                'categories_slugs'  => (string) hs_get_setting( 'categories_selected_slugs', '' ),
                'latest_sort'       => 'date', // date | views | likes | comments
            ),
            'sidebar' => array(
                'order'      => array_keys( self::get_sidebar_registry() ),
                'visibility' => array(
                    'sidebar_categories'  => 0,
                    'sidebar_leaderboard' => 0,
                    'sidebar_popular'     => 0,
                    'sidebar_qa'          => 0,
                ),
            ),
            'responsive' => array(
                'desktop_grid_cols'   => 2,
                'tablet_grid_cols'    => 2,
                'mobile_grid_cols'    => 1,
                'mobile_tools_cols'   => 2,
                'mobile_academy_cols' => 2,
                'mobile_compact_hero' => 1,
                'sticky_sidebar'      => 1,
                'hidden_on_mobile'    => array(),
            ),
            'meta' => array(
                'updated_at' => '',
                'updated_by' => 0,
                'has_draft'  => false,
            ),
        );
    }

    /**
     * Deep-merge saved config over defaults cleanly.
     *
     * @param array<string,mixed> $saved
     * @return array<string,mixed>
     */
    private static function merge_with_defaults( array $saved ): array {
        $defaults = self::get_schema_defaults();
        foreach ( array( 'tokens', 'hero', 'cards', 'sections', 'sidebar', 'responsive', 'meta' ) as $group ) {
            if ( isset( $saved[ $group ] ) && is_array( $saved[ $group ] ) ) {
                if ( 'sections' === $group ) {
                    $defaults['sections']['order'] = ! empty( $saved['sections']['order'] ) && is_array( $saved['sections']['order'] )
                        ? $saved['sections']['order']
                        : $defaults['sections']['order'];
                    foreach ( array_keys( self::get_section_registry() ) as $reg_key ) {
                        if ( ! in_array( $reg_key, $defaults['sections']['order'], true ) ) {
                            $defaults['sections']['order'][] = $reg_key;
                        }
                    }
                    if ( ! empty( $saved['sections']['visibility'] ) && is_array( $saved['sections']['visibility'] ) ) {
                        $defaults['sections']['visibility'] = array_merge( $defaults['sections']['visibility'], $saved['sections']['visibility'] );
                    }
                    if ( ! empty( $saved['sections']['counts'] ) && is_array( $saved['sections']['counts'] ) ) {
                        $defaults['sections']['counts'] = array_merge( $defaults['sections']['counts'], $saved['sections']['counts'] );
                    }
                    if ( isset( $saved['sections']['spotlight_ids'] ) ) {
                        $defaults['sections']['spotlight_ids'] = (string) $saved['sections']['spotlight_ids'];
                    }
                    if ( isset( $saved['sections']['featured_category'] ) ) {
                        $defaults['sections']['featured_category'] = (string) $saved['sections']['featured_category'];
                    }
                    if ( isset( $saved['sections']['categories_slugs'] ) ) {
                        $defaults['sections']['categories_slugs'] = (string) $saved['sections']['categories_slugs'];
                    }
                    if ( isset( $saved['sections']['latest_sort'] ) ) {
                        $defaults['sections']['latest_sort'] = (string) $saved['sections']['latest_sort'];
                    }
                } elseif ( 'sidebar' === $group ) {
                    $defaults['sidebar']['order'] = ! empty( $saved['sidebar']['order'] ) && is_array( $saved['sidebar']['order'] )
                        ? $saved['sidebar']['order']
                        : $defaults['sidebar']['order'];
                    foreach ( array_keys( self::get_sidebar_registry() ) as $sb_key ) {
                        if ( ! in_array( $sb_key, $defaults['sidebar']['order'], true ) ) {
                            $defaults['sidebar']['order'][] = $sb_key;
                        }
                    }
                    if ( ! empty( $saved['sidebar']['visibility'] ) && is_array( $saved['sidebar']['visibility'] ) ) {
                        $defaults['sidebar']['visibility'] = array_merge( $defaults['sidebar']['visibility'], $saved['sidebar']['visibility'] );
                    }
                } else {
                    $defaults[ $group ] = array_merge( $defaults[ $group ], $saved[ $group ] );
                }
            }
        }
        return $defaults;
    }

    /**
     * Upgrade older saved DB schemas (< 3.0.0) cleanly to the streamlined 7-section homepage.
     * Preserves curated spotlight IDs, selected categories, tokens, and counts.
     *
     * @param array<string,mixed> $saved
     * @return array<string,mixed>
     */
    private static function migrate_schema_if_needed( array $saved, bool $is_draft = false ): array {
        if ( ! $is_draft && '1' !== (string) get_option( 'hs_ds_v304_migrated', '' ) ) {
            update_option( 'hs_ds_v304_migrated', '1', true );
            if ( defined( 'HS_MASTER_SETTINGS_OPTION' ) && function_exists( 'hs_get_all_settings' ) ) {
                $master = hs_get_all_settings( true );
                if ( is_array( $master ) ) {
                    $dirty = false;
                    foreach ( array( 'card_layout_mobile', 'card_layout_popular_mobile', 'card_layout_latest_mobile', 'card_layout_featured_mobile' ) as $mk ) {
                        $cur_m = (string) ( $master[ $mk ] ?? '' );
                        if ( '' === $cur_m || 'horizontal_left' === $cur_m || 'spotlight_left' === $cur_m ) {
                            $master[ $mk ] = ( 'card_layout_featured_mobile' === $mk ) ? 'inherit' : 'spotlight_right';
                            $dirty = true;
                        }
                    }
                    if ( $dirty ) {
                        update_option( HS_MASTER_SETTINGS_OPTION, $master );
                    }
                }
            }
        }
        if ( empty( $saved ) ) {
            return $saved;
        }
        $ver = (string) ( $saved['version'] ?? '' );
        if ( '3.1.0' === $ver ) {
            return $saved;
        }

        // Non-destructive upgrade from 3.0.x -> 3.1.0: preserve user order, counts, curated IDs, and tokens,
        // and prepend Authority Hero & Live Search cleanly.
        if ( in_array( $ver, array( '3.0.0', '3.0.1', '3.0.2', '3.0.3', '3.0.4' ), true ) ) {
            $saved['version'] = '3.1.0';
            if ( isset( $saved['cards'] ) && is_array( $saved['cards'] ) ) {
                foreach ( array( 'mobile_layout', 'popular_mobile_layout', 'latest_mobile_layout', 'featured_mobile_layout' ) as $ck ) {
                    $cur_val = (string) ( $saved['cards'][ $ck ] ?? '' );
                    if ( '' === $cur_val || 'horizontal_left' === $cur_val || 'spotlight_left' === $cur_val ) {
                        $saved['cards'][ $ck ] = ( 'featured_mobile_layout' === $ck ) ? 'inherit' : 'spotlight_right';
                    }
                }
            }
            if ( ! isset( $saved['sections'] ) || ! is_array( $saved['sections'] ) ) {
                $saved['sections'] = array();
            }
            $curr_order = is_array( $saved['sections']['order'] ?? null ) ? $saved['sections']['order'] : array_keys( self::get_section_registry() );
            if ( ! in_array( 'hero_search_command', $curr_order, true ) ) {
                array_unshift( $curr_order, 'hero_search_command' );
            }
            $saved['sections']['order'] = $curr_order;
            if ( ! isset( $saved['sections']['visibility'] ) || ! is_array( $saved['sections']['visibility'] ) ) {
                $saved['sections']['visibility'] = array();
            }
            $saved['sections']['visibility']['hero_search_command'] = 1;
            $saved['sections']['visibility']['search_bar']          = 0;

            update_option( $is_draft ? self::OPT_DRAFT : self::OPT_LIVE, $saved, ! $is_draft );
            return $saved;
        }

        if ( $is_draft ) {
            delete_option( self::OPT_DRAFT );
            return array();
        }

        $defaults = self::get_schema_defaults();
        $merged   = self::merge_with_defaults( $saved );
        $merged['version']                        = '3.1.0';
        $merged['sections']['order']              = $defaults['sections']['order'];
        $merged['sections']['visibility']         = $defaults['sections']['visibility'];
        $merged['sidebar']['visibility']          = $defaults['sidebar']['visibility'];
        $merged['meta']['has_draft']              = false;

        update_option( self::OPT_LIVE, $merged, true );
        delete_option( self::OPT_DRAFT );

        $master = function_exists( 'hs_get_all_settings' ) ? hs_get_all_settings( true ) : array();
        if ( is_array( $master ) ) {
            $master['home_section_order']              = $defaults['sections']['order'];
            $master['home_show_community_leaderboard'] = 0;
            $master['home_show_trending_slider']       = 0;
            $master['home_show_search_bar']            = 0;
            $master['enable_stories_bar']              = 0;
            $master['top_notice_enabled']              = 0;
            $master['home_show_tutorials']             = 0;
            $master['home_show_video_hub']             = 0;
            $master['home_show_author_cta']            = 0;
            $master['home_show_featured_notices']      = 1;
            $master['home_show_popular_posts']         = 1;
            $master['home_show_latest_feed']           = 1;
            $master['home_show_categories']            = 1;
            $master['home_show_qa_showcase']           = 1;
            $master['home_show_featured_tools']        = 1;
            $master['home_show_academy_courses']       = 1;
            if ( defined( 'HS_MASTER_SETTINGS_OPTION' ) ) {
                update_option( HS_MASTER_SETTINGS_OPTION, $master );
            }
        }

        return $merged;
    }

    public static function get_live(): array {
        $saved = get_option( self::OPT_LIVE, array() );
        if ( ! is_array( $saved ) ) {
            $saved = array();
        }
        $saved = self::migrate_schema_if_needed( $saved, false );
        return self::merge_with_defaults( $saved );
    }

    public static function get_draft(): array {
        $saved = get_option( self::OPT_DRAFT, array() );
        if ( ! is_array( $saved ) || empty( $saved ) ) {
            return self::get_live();
        }
        $saved = self::migrate_schema_if_needed( $saved, true );
        if ( empty( $saved ) ) {
            return self::get_live();
        }
        $merged = self::merge_with_defaults( $saved );
        $merged['meta']['has_draft'] = true;
        return $merged;
    }

    public static function is_preview_mode(): bool {
        if ( ! is_user_logged_in() || ! current_user_can( 'manage_options' ) ) {
            return false;
        }
        $flag = isset( $_GET['hs_preview'] ) ? sanitize_key( wp_unslash( (string) $_GET['hs_preview'] ) ) : '';
        if ( 'draft' === $flag ) {
            return true;
        }
        if ( ! empty( $_COOKIE['hs_design_preview'] ) && 'draft' === sanitize_key( (string) wp_unslash( $_COOKIE['hs_design_preview'] ) ) ) {
            return true;
        }
        return false;
    }

    public static function get_active(): array {
        return self::is_preview_mode() ? self::get_draft() : self::get_live();
    }

    /**
     * Sanitize incoming configuration payload safely.
     *
     * @param array<string,mixed> $raw
     * @return array<string,mixed>
     */
    public static function sanitize_config( array $raw ): array {
        $base     = self::get_draft();
        $variants = self::get_card_variants();
        $presets  = self::get_presets();
        $allowed_sections = array_keys( self::get_section_registry() );

        if ( isset( $raw['tokens'] ) && is_array( $raw['tokens'] ) ) {
            $t = $raw['tokens'];
            $preset = sanitize_key( (string) ( $t['preset'] ?? $base['tokens']['preset'] ) );
            $base['tokens']['preset'] = isset( $presets[ $preset ] ) ? $preset : 'cyber_pro';

            $mode = sanitize_key( (string) ( $t['color_mode'] ?? $base['tokens']['color_mode'] ) );
            $base['tokens']['color_mode'] = in_array( $mode, array( 'system', 'light', 'dark' ), true ) ? $mode : 'system';

            foreach ( array( 'primary', 'secondary', 'editorial_accent', 'tools_accent', 'academy_accent', 'community_accent' ) as $ck ) {
                if ( isset( $t[ $ck ] ) ) {
                    $hex = sanitize_hex_color( (string) $t[ $ck ] );
                    if ( $hex ) {
                        $base['tokens'][ $ck ] = $hex;
                    }
                }
            }
            if ( isset( $t['radius_card'] ) ) {
                $base['tokens']['radius_card'] = max( 4, min( 28, (int) $t['radius_card'] ) );
            }
            if ( isset( $t['density'] ) ) {
                $d = sanitize_key( (string) $t['density'] );
                $base['tokens']['density'] = in_array( $d, array( 'compact', 'comfortable', 'spacious' ), true ) ? $d : 'comfortable';
            }
            if ( isset( $t['font_scale'] ) ) {
                $base['tokens']['font_scale'] = max( 88, min( 116, (int) $t['font_scale'] ) );
            }
        }

        if ( isset( $raw['hero'] ) && is_array( $raw['hero'] ) ) {
            $h = $raw['hero'];
            if ( isset( $h['source'] ) ) {
                $src = sanitize_key( (string) $h['source'] );
                $allowed_src = array( 'curated_fallback', 'score', 'views', 'comments', 'likes', 'latest', 'category', 'curated' );
                $base['hero']['source'] = in_array( $src, $allowed_src, true ) ? $src : 'curated_fallback';
            }
            if ( isset( $h['curated_ids'] ) ) {
                $ids = preg_replace( '/[^0-9, ]/', '', (string) $h['curated_ids'] );
                $base['hero']['curated_ids'] = trim( (string) $ids );
            }
            if ( isset( $h['category_slug'] ) ) {
                $base['hero']['category_slug'] = sanitize_key( (string) $h['category_slug'] );
            }
            if ( isset( $h['count'] ) ) {
                $base['hero']['count'] = max( 1, min( 12, (int) $h['count'] ) );
            }
            if ( isset( $h['autoplay_sec'] ) ) {
                $base['hero']['autoplay_sec'] = max( 2, min( 20, (int) $h['autoplay_sec'] ) );
            }
            $base['hero']['show_excerpt'] = ! empty( $h['show_excerpt'] ) ? 1 : 0;
            $base['hero']['show_metrics'] = ! empty( $h['show_metrics'] ) ? 1 : 0;
        }

        if ( isset( $raw['cards'] ) && is_array( $raw['cards'] ) ) {
            $c               = $raw['cards'];
            $allowed_layouts = array_keys( self::get_card_layout_options() );
            foreach ( array( 'desktop_layout', 'mobile_layout' ) as $lk ) {
                if ( isset( $c[ $lk ] ) ) {
                    $lv = sanitize_key( (string) $c[ $lk ] );
                    if ( in_array( $lv, $allowed_layouts, true ) ) {
                        $base['cards'][ $lk ] = $lv;
                    }
                }
            }
            $allowed_sec_layouts = array_keys( self::get_section_card_layout_options() );
            foreach ( array(
                'popular_desktop_layout', 'popular_mobile_layout',
                'latest_desktop_layout', 'latest_mobile_layout',
                'featured_desktop_layout', 'featured_mobile_layout',
                'tutorials_desktop_layout', 'tutorials_mobile_layout',
                'pulse_desktop_layout', 'pulse_mobile_layout',
            ) as $slk ) {
                if ( isset( $c[ $slk ] ) ) {
                    $lv = sanitize_key( (string) $c[ $slk ] );
                    if ( in_array( $lv, $allowed_sec_layouts, true ) ) {
                        $base['cards'][ $slk ] = $lv;
                    }
                }
            }
            foreach ( array( 'featured_spotlight_variant', 'latest_feed_variant', 'tools_variant', 'academy_variant', 'tutorials_variant', 'pulse_variant' ) as $vk ) {
                if ( isset( $c[ $vk ] ) ) {
                    $v = sanitize_key( (string) $c[ $vk ] );
                    if ( in_array( $v, $variants, true ) ) {
                        $base['cards'][ $vk ] = $v;
                    }
                }
            }
            foreach ( array( 'show_thumb', 'show_excerpt', 'show_author', 'show_metrics' ) as $bk ) {
                if ( array_key_exists( $bk, $c ) ) {
                    $base['cards'][ $bk ] = ! empty( $c[ $bk ] ) ? 1 : 0;
                }
            }
        }

        if ( isset( $raw['sections'] ) && is_array( $raw['sections'] ) ) {
            $s = $raw['sections'];
            if ( isset( $s['order'] ) ) {
                $order_raw   = is_array( $s['order'] ) ? $s['order'] : explode( ',', (string) $s['order'] );
                $clean_order = array();
                foreach ( $order_raw as $sec ) {
                    $sec = sanitize_key( (string) $sec );
                    if ( in_array( $sec, $allowed_sections, true ) && ! in_array( $sec, $clean_order, true ) ) {
                        $clean_order[] = $sec;
                    }
                }
                foreach ( $allowed_sections as $sec ) {
                    if ( ! in_array( $sec, $clean_order, true ) ) {
                        $clean_order[] = $sec;
                    }
                }
                $base['sections']['order'] = $clean_order;
            }
            if ( isset( $s['visibility'] ) && is_array( $s['visibility'] ) ) {
                foreach ( $allowed_sections as $sec ) {
                    $base['sections']['visibility'][ $sec ] = ! empty( $s['visibility'][ $sec ] ) ? 1 : 0;
                }
            }
            if ( isset( $s['counts'] ) && is_array( $s['counts'] ) ) {
                foreach ( $base['sections']['counts'] as $ck => $default_cnt ) {
                    if ( isset( $s['counts'][ $ck ] ) ) {
                        $base['sections']['counts'][ $ck ] = max( 1, min( 24, (int) $s['counts'][ $ck ] ) );
                    }
                }
            }
            if ( isset( $s['spotlight_ids'] ) ) {
                $base['sections']['spotlight_ids'] = trim( (string) preg_replace( '/[^0-9, ]/', '', (string) $s['spotlight_ids'] ) );
            }
            if ( isset( $s['featured_category'] ) ) {
                $base['sections']['featured_category'] = sanitize_text_field( (string) $s['featured_category'] );
            }
            if ( isset( $s['categories_slugs'] ) ) {
                $base['sections']['categories_slugs'] = sanitize_text_field( (string) $s['categories_slugs'] );
            }
            if ( isset( $s['latest_sort'] ) ) {
                $ls = sanitize_key( (string) $s['latest_sort'] );
                $base['sections']['latest_sort'] = in_array( $ls, array( 'date', 'views', 'likes', 'comments' ), true ) ? $ls : 'date';
            }
        }

        if ( isset( $raw['sidebar'] ) && is_array( $raw['sidebar'] ) ) {
            $sb             = $raw['sidebar'];
            $allowed_sb     = array_keys( self::get_sidebar_registry() );
            if ( isset( $sb['order'] ) ) {
                $sb_order_raw   = is_array( $sb['order'] ) ? $sb['order'] : explode( ',', (string) $sb['order'] );
                $sb_clean_order = array();
                foreach ( $sb_order_raw as $w ) {
                    $w = sanitize_key( (string) $w );
                    if ( in_array( $w, $allowed_sb, true ) && ! in_array( $w, $sb_clean_order, true ) ) {
                        $sb_clean_order[] = $w;
                    }
                }
                foreach ( $allowed_sb as $w ) {
                    if ( ! in_array( $w, $sb_clean_order, true ) ) {
                        $sb_clean_order[] = $w;
                    }
                }
                $base['sidebar']['order'] = $sb_clean_order;
            }
            if ( isset( $sb['visibility'] ) && is_array( $sb['visibility'] ) ) {
                foreach ( $allowed_sb as $w ) {
                    $base['sidebar']['visibility'][ $w ] = ! empty( $sb['visibility'][ $w ] ) ? 1 : 0;
                }
            }
        }

        if ( isset( $raw['responsive'] ) && is_array( $raw['responsive'] ) ) {
            $r = $raw['responsive'];
            if ( isset( $r['desktop_grid_cols'] ) ) {
                $base['responsive']['desktop_grid_cols'] = max( 1, min( 4, (int) $r['desktop_grid_cols'] ) );
            }
            if ( isset( $r['tablet_grid_cols'] ) ) {
                $base['responsive']['tablet_grid_cols'] = max( 1, min( 3, (int) $r['tablet_grid_cols'] ) );
            }
            if ( isset( $r['mobile_grid_cols'] ) ) {
                $base['responsive']['mobile_grid_cols'] = max( 1, min( 2, (int) $r['mobile_grid_cols'] ) );
            }
            if ( isset( $r['mobile_tools_cols'] ) ) {
                $base['responsive']['mobile_tools_cols'] = max( 1, min( 2, (int) $r['mobile_tools_cols'] ) );
            }
            if ( isset( $r['mobile_academy_cols'] ) ) {
                $base['responsive']['mobile_academy_cols'] = max( 1, min( 2, (int) $r['mobile_academy_cols'] ) );
            }
            $base['responsive']['mobile_compact_hero'] = ! empty( $r['mobile_compact_hero'] ) ? 1 : 0;
            $base['responsive']['sticky_sidebar']      = ! empty( $r['sticky_sidebar'] ) ? 1 : 0;

            $hidden_raw   = isset( $r['hidden_on_mobile'] ) && is_array( $r['hidden_on_mobile'] ) ? $r['hidden_on_mobile'] : array();
            $hidden_clean = array();
            foreach ( $hidden_raw as $hsec ) {
                $hsec = sanitize_key( (string) $hsec );
                if ( in_array( $hsec, $allowed_sections, true ) ) {
                    $hidden_clean[] = $hsec;
                }
            }
            $base['responsive']['hidden_on_mobile'] = array_values( array_unique( $hidden_clean ) );
        }

        $base['version'] = '3.1.0';
        $base['meta']    = array(
            'updated_at' => gmdate( 'c' ),
            'updated_by' => get_current_user_id(),
            'has_draft'  => true,
        );

        return $base;
    }

    public static function save_draft( array $raw ): array {
        $clean = self::sanitize_config( $raw );
        update_option( self::OPT_DRAFT, $clean, false );
        return $clean;
    }

    public static function publish_draft( string $label = 'Published Config' ): array {
        $draft = self::get_draft();
        $live  = self::get_live();

        if ( ! empty( $live['meta']['updated_at'] ) ) {
            self::create_snapshot( 'Auto Backup Before Publish', $live );
        }

        $draft['meta']['has_draft']  = false;
        $draft['meta']['updated_at'] = gmdate( 'c' );
        $draft['meta']['updated_by'] = get_current_user_id();

        update_option( self::OPT_LIVE, $draft, true );
        delete_option( self::OPT_DRAFT );

        $master                                 = hs_get_all_settings( true );
        $master['default_color_mode']           = $draft['tokens']['color_mode'];
        $master['primary_color']                = $draft['tokens']['primary'];
        $master['secondary_color']              = $draft['tokens']['secondary'];
        $master['card_layout_desktop']           = $draft['cards']['desktop_layout'] ?? 'vertical_top';
        $master['card_layout_mobile']            = $draft['cards']['mobile_layout'] ?? 'spotlight_right';
        $master['card_layout_popular_desktop']   = $draft['cards']['popular_desktop_layout'] ?? 'inherit';
        $master['card_layout_popular_mobile']    = $draft['cards']['popular_mobile_layout'] ?? 'spotlight_right';
        $master['card_layout_latest_desktop']    = $draft['cards']['latest_desktop_layout'] ?? 'inherit';
        $master['card_layout_latest_mobile']     = $draft['cards']['latest_mobile_layout'] ?? 'spotlight_right';
        $master['card_layout_featured_desktop']  = $draft['cards']['featured_desktop_layout'] ?? 'inherit';
        $master['card_layout_featured_mobile']   = $draft['cards']['featured_mobile_layout'] ?? 'inherit';
        $master['card_layout_tutorials_desktop'] = $draft['cards']['tutorials_desktop_layout'] ?? 'inherit';
        $master['card_layout_tutorials_mobile']  = $draft['cards']['tutorials_mobile_layout'] ?? 'inherit';
        $master['card_layout_pulse_desktop']     = $draft['cards']['pulse_desktop_layout'] ?? 'inherit';
        $master['card_layout_pulse_mobile']      = $draft['cards']['pulse_mobile_layout'] ?? 'inherit';
        $master['trending_posts_count']         = $draft['hero']['count'];
        $master['trending_slider_autoplay_sec'] = $draft['hero']['autoplay_sec'];
        $master['trending_slider_post_ids']     = $draft['hero']['curated_ids'];
        $master['trending_slider_category']     = $draft['hero']['category_slug'];
        $master['featured_posts_count']         = $draft['sections']['counts']['featured_spotlight'];
        $master['latest_posts_count']           = $draft['sections']['counts']['latest_feed'];
        $master['categories_count']             = $draft['sections']['counts']['categories_grid'];
        $master['featured_tools_count']         = $draft['sections']['counts']['tools_showcase'];
        $master['academy_courses_count']        = $draft['sections']['counts']['academy_showcase'];
        $master['tutorials_count']              = $draft['sections']['counts']['tutorials_grid'];
        $master['popular_posts_count']          = $draft['sections']['counts']['popular_sidebar'];
        $master['qa_showcase_count']            = $draft['sections']['counts']['qa_sidebar'];
        $master['top_contributors_count']       = $draft['sections']['counts']['contributors'];
        $master['home_curated_post_ids']        = $draft['sections']['spotlight_ids'];
        $master['featured_category']            = $draft['sections']['featured_category'];
        $master['categories_selected_slugs']    = $draft['sections']['categories_slugs'];
        $master['home_section_order']           = $draft['sections']['order'];

        $vis_map = array(
            'stories_bar'        => 'enable_stories_bar',
            'hero_trending'      => 'home_show_trending_slider',
            'search_bar'         => 'home_show_search_bar',
            'featured_spotlight' => 'home_show_featured_notices',
            'popular_posts'      => 'home_show_popular_posts',
            'latest_split_hub'   => 'home_show_latest_feed',
            'tools_showcase'        => 'home_show_featured_tools',
            'academy_showcase'      => 'home_show_academy_courses',
            'community_leaderboard' => 'home_show_leaderboard_section',
            'community_forum'       => 'home_show_qa_showcase',
            'pillars_directory'     => 'home_show_categories',
            'tutorials_grid'        => 'home_show_tutorials',
            'video_hub'             => 'home_show_video_hub',
            'author_cta'            => 'home_show_author_cta',
        );
        $draft_vis = is_array( $draft['sections']['visibility'] ?? null ) ? $draft['sections']['visibility'] : array();
        foreach ( $vis_map as $sec_key => $master_key ) {
            if ( array_key_exists( $sec_key, $draft_vis ) ) {
                $master[ $master_key ] = ! empty( $draft_vis[ $sec_key ] ) ? 1 : 0;
            }
        }

        update_option( HS_MASTER_SETTINGS_OPTION, $master );
        if ( function_exists( 'hs_sync_legacy_options' ) ) {
            hs_sync_legacy_options( $master );
        }
        if ( function_exists( 'hs_purge_all_caches' ) ) {
            hs_purge_all_caches();
        }

        return $draft;
    }

    public static function discard_draft(): array {
        delete_option( self::OPT_DRAFT );
        return self::get_live();
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    public static function get_snapshots(): array {
        $snaps = get_option( self::OPT_SNAPSHOTS, array() );
        return is_array( $snaps ) ? $snaps : array();
    }

    /**
     * @param array<string,mixed>|null $config
     * @return array<string,mixed>
     */
    public static function create_snapshot( string $label = 'Manual Snapshot', ?array $config = null ): array {
        $snaps = self::get_snapshots();
        $cfg   = $config ?? self::get_live();
        $user  = wp_get_current_user();

        $snap = array(
            'id'         => 'snap_' . gmdate( 'Ymd_His' ) . '_' . wp_rand( 100, 999 ),
            'label'      => sanitize_text_field( $label ?: 'Snapshot' ),
            'created_at' => gmdate( 'c' ),
            'author'     => $user && $user->exists() ? $user->display_name : 'System',
            'config'     => $cfg,
        );

        array_unshift( $snaps, $snap );
        $snaps = array_slice( $snaps, 0, self::MAX_SNAPSHOTS );
        update_option( self::OPT_SNAPSHOTS, $snaps, false );

        return $snap;
    }

    public static function restore_snapshot( string $id, bool $publish_immediately = false ): ?array {
        $snaps = self::get_snapshots();
        foreach ( $snaps as $snap ) {
            if ( isset( $snap['id'] ) && (string) $snap['id'] === $id && isset( $snap['config'] ) && is_array( $snap['config'] ) ) {
                $clean = self::sanitize_config( $snap['config'] );
                update_option( self::OPT_DRAFT, $clean, false );
                if ( $publish_immediately ) {
                    return self::publish_draft( 'Restored: ' . (string) ( $snap['label'] ?? $id ) );
                }
                return $clean;
            }
        }
        return null;
    }

    public static function export_json( bool $use_draft = false ): string {
        $data = $use_draft ? self::get_draft() : self::get_live();
        return (string) wp_json_encode( $data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
    }

    public static function import_json( string $json ): ?array {
        $decoded = json_decode( $json, true );
        if ( ! is_array( $decoded ) ) {
            return null;
        }
        return self::save_draft( $decoded );
    }

    /**
     * Guarantee a hex color has >= $min_ratio WCAG 2.1 contrast against #FFFFFF
     * (protects both white text on solid buttons and colored links on light cards).
     */
    private static function ensure_wcag_aa_on_white( string $hex, float $min_ratio = 4.75 ): string {
        $clean = sanitize_hex_color( $hex );
        if ( ! $clean || 7 !== strlen( $clean ) ) {
            return '#1D4ED8';
        }
        $r = hexdec( substr( $clean, 1, 2 ) );
        $g = hexdec( substr( $clean, 3, 2 ) );
        $b = hexdec( substr( $clean, 5, 2 ) );

        $calc_lum = static function ( int $c_r, int $c_g, int $c_b ): float {
            $lin = static function ( int $ch ): float {
                $s = $ch / 255.0;
                return ( $s <= 0.03928 ) ? ( $s / 12.92 ) : pow( ( $s + 0.055 ) / 1.055, 2.4 );
            };
            return 0.2126 * $lin( $c_r ) + 0.7152 * $lin( $c_g ) + 0.0722 * $lin( $c_b );
        };

        $ratio = 1.05 / ( $calc_lum( $r, $g, $b ) + 0.05 );
        if ( $ratio >= $min_ratio ) {
            return strtoupper( $clean );
        }

        // Proportionally scale RGB down via binary search to preserve hue while hitting target ratio
        $lo = 0.0;
        $hi = 1.0;
        for ( $i = 0; $i < 16; $i++ ) {
            $mid = ( $lo + $hi ) * 0.5;
            $tr  = (int) round( $r * $mid );
            $tg  = (int) round( $g * $mid );
            $tb  = (int) round( $b * $mid );
            $mr  = 1.05 / ( $calc_lum( $tr, $tg, $tb ) + 0.05 );
            if ( $mr >= $min_ratio ) {
                $lo = $mid;
            } else {
                $hi = $mid;
            }
        }
        $fr = max( 0, min( 255, (int) round( $r * $lo ) ) );
        $fg = max( 0, min( 255, (int) round( $g * $lo ) ) );
        $fb = max( 0, min( 255, (int) round( $b * $lo ) ) );
        return sprintf( '#%02X%02X%02X', $fr, $fg, $fb );
    }

    /**
     * Build inline CSS variable string injected on :root / html[data-theme].
     */
    public static function get_inline_css_variables(): string {
        $cfg     = self::get_active();
        $tokens  = $cfg['tokens'];
        $resp    = $cfg['responsive'];
        $primary = self::ensure_wcag_aa_on_white( sanitize_hex_color( (string) $tokens['primary'] ) ?: '#1D4ED8', 4.8 );
        $sec     = self::ensure_wcag_aa_on_white( sanitize_hex_color( (string) $tokens['secondary'] ) ?: '#4338CA', 4.8 );
        $ed      = self::ensure_wcag_aa_on_white( sanitize_hex_color( (string) $tokens['editorial_accent'] ) ?: '#1D4ED8', 4.8 );
        $tl      = self::ensure_wcag_aa_on_white( sanitize_hex_color( (string) $tokens['tools_accent'] ) ?: '#0F766E', 4.8 );
        $ac      = self::ensure_wcag_aa_on_white( sanitize_hex_color( (string) $tokens['academy_accent'] ) ?: '#4338CA', 4.8 );
        $cm      = self::ensure_wcag_aa_on_white( sanitize_hex_color( (string) $tokens['community_accent'] ) ?: '#9A3412', 4.8 );
        $radius  = (int) ( $tokens['radius_card'] ?? 14 );
        $scale   = (int) ( $tokens['font_scale'] ?? 100 );

        $pad = '14px';
        if ( 'compact' === $tokens['density'] ) {
            $pad = '11px';
        } elseif ( 'spacious' === $tokens['density'] ) {
            $pad = '18px';
        }

        $d_cols  = (int) ( $resp['desktop_grid_cols'] ?? 2 );
        $t_cols  = (int) ( $resp['tablet_grid_cols'] ?? 2 );
        $m_cols  = (int) ( $resp['mobile_grid_cols'] ?? 1 );
        $mt_cols = (int) ( $resp['mobile_tools_cols'] ?? 2 );
        $ma_cols = (int) ( $resp['mobile_academy_cols'] ?? 2 );

        $css = sprintf(
            ':root{--hs-neon:%s;--hs-secondary:%s;--hs-neon-blue:%s;--hs-accent-primary:%s;--hs-platform-editorial:%s;--hs-platform-tools:%s;--hs-platform-academy:%s;--hs-platform-community:%s;--hs-btn-primary-bg:%s;--hs-btn-editorial-bg:%s;--hs-btn-tools-bg:%s;--hs-btn-academy-bg:%s;--hs-btn-community-bg:%s;--hs-radius-card:%dpx;--hs-card-pad:%s;--hs-font-scale:%d%%;--hs-grid-desktop:%d;--hs-grid-tablet:%d;--hs-grid-mobile:%d;--hs-tools-mobile:%d;--hs-academy-mobile:%d;}',
            $primary,
            $sec,
            $tl,
            $primary,
            $ed,
            $tl,
            $ac,
            $cm,
            $primary,
            $ed,
            $tl,
            $ac,
            $cm,
            $radius,
            $pad,
            $scale,
            $d_cols,
            $t_cols,
            $m_cols,
            $mt_cols,
            $ma_cols
        );

        // Preserve bright text accents on dark surfaces while keeping solid button fills high-contrast for #FFFFFF text
        $css .= sprintf(
            'html[data-theme="dark"]{--hs-accent-primary:#60A5FA;--hs-platform-editorial:#60A5FA;--hs-platform-tools:#2DD4BF;--hs-platform-academy:#A5B4FC;--hs-platform-community:#FBBF24;--hs-btn-primary-bg:%s;--hs-btn-editorial-bg:%s;--hs-btn-tools-bg:%s;--hs-btn-academy-bg:%s;--hs-btn-community-bg:%s;}',
            $primary,
            $ed,
            $tl,
            $ac,
            $cm
        );

        if ( ! empty( $resp['hidden_on_mobile'] ) && is_array( $resp['hidden_on_mobile'] ) ) {
            $selectors = array();
            foreach ( $resp['hidden_on_mobile'] as $hsec ) {
                $selectors[] = '.hs-sec-' . sanitize_html_class( (string) $hsec );
            }
            if ( ! empty( $selectors ) ) {
                $css .= '@media(max-width:767px){' . implode( ',', $selectors ) . '{display:none !important;}}';
            }
        }

        return $css;
    }
}
