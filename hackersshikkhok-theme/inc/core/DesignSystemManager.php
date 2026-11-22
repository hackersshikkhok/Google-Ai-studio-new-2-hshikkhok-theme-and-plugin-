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
                'primary'          => '#2563EB',
                'secondary'        => '#4F46E5',
                'editorial_accent' => '#2563EB',
                'tools_accent'     => '#0D9488',
                'academy_accent'   => '#4F46E5',
                'community_accent' => '#D97706',
            ),
            'midnight_cyan' => array(
                'label'            => 'Midnight Matrix Cyan',
                'primary'          => '#0EA5E9',
                'secondary'        => '#6366F1',
                'editorial_accent' => '#0284C7',
                'tools_accent'     => '#00F5D4',
                'academy_accent'   => '#818CF8',
                'community_accent' => '#F59E0B',
            ),
            'emerald_sec' => array(
                'label'            => 'Emerald Defense Terminal',
                'primary'          => '#059669',
                'secondary'        => '#0D9488',
                'editorial_accent' => '#059669',
                'tools_accent'     => '#0284C7',
                'academy_accent'   => '#7C3AED',
                'community_accent' => '#EA580C',
            ),
            'crimson_redteam' => array(
                'label'            => 'Crimson Red Team',
                'primary'          => '#DC2626',
                'secondary'        => '#9333EA',
                'editorial_accent' => '#DC2626',
                'tools_accent'     => '#0D9488',
                'academy_accent'   => '#7C3AED',
                'community_accent' => '#D97706',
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
            'hero_trending'       => array( 'label' => 'Hero Trending Slider (Curated / Auto)', 'pillar' => 'editorial' ),
            'notice_bar'          => array( 'label' => 'Platform Notice & Alert Strip', 'pillar' => 'editorial' ),
            'featured_spotlight'  => array( 'label' => 'Featured Curated Spotlight Grid', 'pillar' => 'editorial' ),
            'latest_split_hub'    => array( 'label' => 'Latest Articles + Sticky Sidebar (Popular, Q&A, Contributors)', 'pillar' => 'editorial' ),
            'tools_showcase'      => array( 'label' => 'Verified Browser Tools Hub Showcase', 'pillar' => 'tools' ),
            'academy_showcase'    => array( 'label' => 'Cyber Academy Free Courses Showcase', 'pillar' => 'academy' ),
            'pillars_directory'   => array( 'label' => 'Knowledge Faculties & Topics Directory', 'pillar' => 'editorial' ),
            'tech_hardware_pulse' => array( 'label' => 'Tech News, Device Reviews & BD Prices Pulse', 'pillar' => 'editorial' ),
            'tutorials_grid'      => array( 'label' => 'Step-by-Step Engineering Tutorials', 'pillar' => 'editorial' ),
            'video_hub'           => array( 'label' => 'Video Learning Center (@HackersShikkhok)', 'pillar' => 'academy' ),
            'author_cta'          => array( 'label' => 'Community & Contributor CTA Banner', 'pillar' => 'community' ),
        );
    }

    /**
     * Default complete Design System schema.
     *
     * @return array<string,mixed>
     */
    public static function get_schema_defaults(): array {
        return array(
            'version' => '2.0.0',
            'tokens'  => array(
                'preset'           => 'cyber_pro',
                'color_mode'       => (string) hs_get_setting( 'default_color_mode', 'system' ),
                'primary'          => (string) hs_get_setting( 'primary_color', '#2563EB' ),
                'secondary'        => (string) hs_get_setting( 'secondary_color', '#4F46E5' ),
                'editorial_accent' => '#2563EB',
                'tools_accent'     => '#0D9488',
                'academy_accent'   => '#4F46E5',
                'community_accent' => '#D97706',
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
                'featured_spotlight_variant' => 'featured',
                'latest_feed_variant'        => 'horizontal',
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
                    'hero_trending'       => 1,
                    'notice_bar'          => 1,
                    'featured_spotlight'  => 1,
                    'latest_split_hub'    => 1,
                    'tools_showcase'      => 1,
                    'academy_showcase'    => 1,
                    'pillars_directory'   => 1,
                    'tech_hardware_pulse' => 1,
                    'tutorials_grid'      => 1,
                    'video_hub'           => 1,
                    'author_cta'          => 1,
                ),
                'counts' => array(
                    'featured_spotlight' => 3,
                    'latest_feed'        => (int) hs_get_setting( 'latest_posts_count', 6 ),
                    'tools_showcase'     => (int) hs_get_setting( 'featured_tools_count', 4 ),
                    'academy_showcase'   => (int) hs_get_setting( 'academy_courses_count', 4 ),
                    'tech_hardware_pulse'=> 4,
                    'tutorials_grid'     => (int) hs_get_setting( 'tutorials_count', 4 ),
                    'popular_sidebar'    => (int) hs_get_setting( 'popular_posts_count', 5 ),
                    'qa_sidebar'         => (int) hs_get_setting( 'qa_showcase_count', 3 ),
                    'contributors'       => (int) hs_get_setting( 'top_contributors_count', 3 ),
                ),
                'spotlight_ids' => (string) hs_get_setting( 'home_curated_post_ids', '' ),
                'latest_sort'   => 'date', // date | views | likes | comments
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
        foreach ( array( 'tokens', 'hero', 'cards', 'sections', 'responsive', 'meta' ) as $group ) {
            if ( isset( $saved[ $group ] ) && is_array( $saved[ $group ] ) ) {
                if ( 'sections' === $group ) {
                    $defaults['sections']['order'] = ! empty( $saved['sections']['order'] ) && is_array( $saved['sections']['order'] )
                        ? $saved['sections']['order']
                        : $defaults['sections']['order'];
                    if ( ! empty( $saved['sections']['visibility'] ) && is_array( $saved['sections']['visibility'] ) ) {
                        $defaults['sections']['visibility'] = array_merge( $defaults['sections']['visibility'], $saved['sections']['visibility'] );
                    }
                    if ( ! empty( $saved['sections']['counts'] ) && is_array( $saved['sections']['counts'] ) ) {
                        $defaults['sections']['counts'] = array_merge( $defaults['sections']['counts'], $saved['sections']['counts'] );
                    }
                    if ( isset( $saved['sections']['spotlight_ids'] ) ) {
                        $defaults['sections']['spotlight_ids'] = (string) $saved['sections']['spotlight_ids'];
                    }
                    if ( isset( $saved['sections']['latest_sort'] ) ) {
                        $defaults['sections']['latest_sort'] = (string) $saved['sections']['latest_sort'];
                    }
                } else {
                    $defaults[ $group ] = array_merge( $defaults[ $group ], $saved[ $group ] );
                }
            }
        }
        return $defaults;
    }

    public static function get_live(): array {
        $saved = get_option( self::OPT_LIVE, array() );
        if ( ! is_array( $saved ) ) {
            $saved = array();
        }
        return self::merge_with_defaults( $saved );
    }

    public static function get_draft(): array {
        $saved = get_option( self::OPT_DRAFT, array() );
        if ( ! is_array( $saved ) || empty( $saved ) ) {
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
            $c = $raw['cards'];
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
                $order_raw = is_array( $s['order'] ) ? $s['order'] : explode( ',', (string) $s['order'] );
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
            if ( isset( $s['latest_sort'] ) ) {
                $ls = sanitize_key( (string) $s['latest_sort'] );
                $base['sections']['latest_sort'] = in_array( $ls, array( 'date', 'views', 'likes', 'comments' ), true ) ? $ls : 'date';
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

            $hidden_raw = isset( $r['hidden_on_mobile'] ) && is_array( $r['hidden_on_mobile'] ) ? $r['hidden_on_mobile'] : array();
            $hidden_clean = array();
            foreach ( $hidden_raw as $hsec ) {
                $hsec = sanitize_key( (string) $hsec );
                if ( in_array( $hsec, $allowed_sections, true ) ) {
                    $hidden_clean[] = $hsec;
                }
            }
            $base['responsive']['hidden_on_mobile'] = array_values( array_unique( $hidden_clean ) );
        }

        $base['meta'] = array(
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

        // Snapshot previous live config before overwriting
        if ( ! empty( $live['meta']['updated_at'] ) ) {
            self::create_snapshot( 'Auto Backup Before Publish', $live );
        }

        $draft['meta']['has_draft']  = false;
        $draft['meta']['updated_at'] = gmdate( 'c' );
        $draft['meta']['updated_by'] = get_current_user_id();

        update_option( self::OPT_LIVE, $draft, true );
        delete_option( self::OPT_DRAFT );

        // Synchronize relevant theme master settings seamlessly
        $master = hs_get_all_settings( true );
        $master['default_color_mode']           = $draft['tokens']['color_mode'];
        $master['primary_color']                = $draft['tokens']['primary'];
        $master['secondary_color']              = $draft['tokens']['secondary'];
        $master['trending_posts_count']         = $draft['hero']['count'];
        $master['trending_slider_autoplay_sec'] = $draft['hero']['autoplay_sec'];
        $master['trending_slider_post_ids']     = $draft['hero']['curated_ids'];
        $master['trending_slider_category']     = $draft['hero']['category_slug'];
        $master['latest_posts_count']           = $draft['sections']['counts']['latest_feed'];
        $master['featured_tools_count']         = $draft['sections']['counts']['tools_showcase'];
        $master['academy_courses_count']        = $draft['sections']['counts']['academy_showcase'];
        $master['tutorials_count']              = $draft['sections']['counts']['tutorials_grid'];
        $master['popular_posts_count']          = $draft['sections']['counts']['popular_sidebar'];
        $master['qa_showcase_count']            = $draft['sections']['counts']['qa_sidebar'];
        $master['top_contributors_count']       = $draft['sections']['counts']['contributors'];
        $master['home_curated_post_ids']        = $draft['sections']['spotlight_ids'];
        $master['home_section_order']           = $draft['sections']['order'];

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
     * Build inline CSS variable string injected on :root / html[data-theme].
     */
    public static function get_inline_css_variables(): string {
        $cfg     = self::get_active();
        $tokens  = $cfg['tokens'];
        $resp    = $cfg['responsive'];
        $primary = sanitize_hex_color( (string) $tokens['primary'] ) ?: '#2563EB';
        $sec     = sanitize_hex_color( (string) $tokens['secondary'] ) ?: '#4F46E5';
        $ed      = sanitize_hex_color( (string) $tokens['editorial_accent'] ) ?: '#2563EB';
        $tl      = sanitize_hex_color( (string) $tokens['tools_accent'] ) ?: '#0D9488';
        $ac      = sanitize_hex_color( (string) $tokens['academy_accent'] ) ?: '#4F46E5';
        $cm      = sanitize_hex_color( (string) $tokens['community_accent'] ) ?: '#D97706';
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
            ':root{--hs-neon:%s;--hs-secondary:%s;--hs-neon-blue:%s;--hs-accent-primary:%s;--hs-platform-editorial:%s;--hs-platform-tools:%s;--hs-platform-academy:%s;--hs-platform-community:%s;--hs-radius-card:%dpx;--hs-card-pad:%s;--hs-font-scale:%d%%;--hs-grid-desktop:%d;--hs-grid-tablet:%d;--hs-grid-mobile:%d;--hs-tools-mobile:%d;--hs-academy-mobile:%d;}',
            $primary,
            $sec,
            $tl,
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
