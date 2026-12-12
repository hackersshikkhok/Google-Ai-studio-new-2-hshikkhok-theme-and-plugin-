<?php
/**
 * Reusable UI Component Helpers for HackersShikkhok Ecosystem.
 * Delegates rendering cleanly to modular template-parts/components/*.php files.
 *
 * @package HackersShikkhok\Theme\Core
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Return active Desktop & Mobile card layout settings managed in Admin.
 *
 * @return array{desktop:string,mobile:string}
 */
function hs_get_card_layout_settings(): array {
    $desktop = 'vertical_top';
    $mobile  = 'spotlight_right';

    if ( class_exists( '\\HackersShikkhok\\Theme\\Core\\DesignSystemManager' ) ) {
        $cfg = \HackersShikkhok\Theme\Core\DesignSystemManager::get_active();
        if ( ! empty( $cfg['cards']['desktop_layout'] ) ) {
            $desktop = (string) $cfg['cards']['desktop_layout'];
        }
        if ( ! empty( $cfg['cards']['mobile_layout'] ) ) {
            $mobile = (string) $cfg['cards']['mobile_layout'];
        }
    } elseif ( function_exists( 'hs_get_setting' ) ) {
        $d_opt = (string) hs_get_setting( 'card_layout_desktop', '' );
        $m_opt = (string) hs_get_setting( 'card_layout_mobile', '' );
        if ( '' !== $d_opt ) {
            $desktop = $d_opt;
        }
        if ( '' !== $m_opt && ! in_array( $m_opt, array( 'horizontal_left', 'spotlight_left' ), true ) ) {
            $mobile = $m_opt;
        }
    }

    $allowed = array( 'vertical_top', 'horizontal_left', 'spotlight_left', 'spotlight_right', 'compact', 'minimal', 'featured' );
    return array(
        'desktop' => in_array( $desktop, $allowed, true ) ? $desktop : 'vertical_top',
        'mobile'  => in_array( $mobile, $allowed, true ) ? $mobile : 'spotlight_right',
    );
}

/**
 * Resolve Desktop & Mobile card layouts for a specific homepage section,
 * falling back to global layouts when set to 'inherit'.
 *
 * @return array{desktop:string,mobile:string}
 */
function hs_get_section_card_layout_settings( string $section ): array {
    $global  = hs_get_card_layout_settings();
    $section = sanitize_key( $section );
    $allowed = array( 'vertical_top', 'horizontal_left', 'spotlight_left', 'spotlight_right', 'compact', 'minimal', 'featured' );

    $desktop = '';
    $mobile  = '';

    if ( class_exists( '\\HackersShikkhok\\Theme\\Core\\DesignSystemManager' ) ) {
        $cfg     = \HackersShikkhok\Theme\Core\DesignSystemManager::get_active();
        $desktop = (string) ( $cfg['cards'][ $section . '_desktop_layout' ] ?? '' );
        $mobile  = (string) ( $cfg['cards'][ $section . '_mobile_layout' ] ?? '' );
    }

    if ( ( '' === $desktop || 'inherit' === $desktop ) && function_exists( 'hs_get_setting' ) ) {
        $s_d = (string) hs_get_setting( 'card_layout_' . $section . '_desktop', '' );
        if ( '' !== $s_d && 'inherit' !== $s_d ) {
            $desktop = $s_d;
        }
    }
    if ( ( '' === $mobile || 'inherit' === $mobile ) && function_exists( 'hs_get_setting' ) ) {
        $s_m = (string) hs_get_setting( 'card_layout_' . $section . '_mobile', '' );
        if ( '' !== $s_m && 'inherit' !== $s_m ) {
            $mobile = $s_m;
        }
    }

    return array(
        'desktop' => ( 'inherit' !== $desktop && in_array( $desktop, $allowed, true ) ) ? $desktop : $global['desktop'],
        'mobile'  => ( 'inherit' !== $mobile && in_array( $mobile, $allowed, true ) ) ? $mobile : $global['mobile'],
    );
}

/**
 * Return icon & accent color for a category or pillar slug.
 *
 * @return array{icon:string,color:string}
 */
function hs_get_category_visual( string $slug = '' ): array {
    $slug = sanitize_key( $slug );
    $icon = '📂';

    $color_map = array(
        'cybersecurity'      => '#DC2626',
        'web-development'    => '#2563EB',
        'ai-engineering'     => '#7C3AED',
        'linux-networking'   => '#0F766E',
        'coding-programming' => '#4F46E5',
        'tutorials'          => '#0369A1',
        'tech-career'        => '#92400E',
        'notice'             => '#C2410C',
    );

    if ( class_exists( '\\HackersShikkhok\\Theme\\Modules\\Platform\\CategoryArchitecture' ) ) {
        $defs = \HackersShikkhok\Theme\Modules\Platform\CategoryArchitecture::get_pillar_definitions();
        if ( isset( $defs[ $slug ]['icon'] ) ) {
            $icon = (string) $defs[ $slug ]['icon'];
        }
    }

    return array(
        'icon'  => $icon,
        'color' => $color_map[ $slug ] ?? '#2563EB',
    );
}

/**
 * Check if current visitor/user already liked a post.
 */
function hs_is_post_liked_by_visitor( int $pid ): bool {
    if ( $pid <= 0 ) {
        return false;
    }
    if ( is_user_logged_in() ) {
        $liked = get_user_meta( get_current_user_id(), '_hs_liked_posts', true );
        if ( is_array( $liked ) && in_array( $pid, array_map( 'intval', $liked ), true ) ) {
            return true;
        }
    }
    return isset( $_COOKIE[ 'hs_liked_' . $pid ] );
}

/**
 * UTF-8 safe word counter (handles Bengali Unicode + English words accurately).
 */
function hs_count_utf8_words( string $html_or_text ): int {
    $plain = trim( wp_strip_all_tags( $html_or_text ) );
    if ( '' === $plain ) {
        return 0;
    }
    $count = preg_match_all( '/[\p{L}\p{N}\p{M}_-]+/u', $plain );
    return is_int( $count ) ? $count : 0;
}

/**
 * Calculate estimated reading time in minutes for both Bengali and English posts.
 */
function hs_calculate_reading_minutes( string $html_or_text, int $wpm = 200 ): int {
    $words = hs_count_utf8_words( $html_or_text );
    return max( 1, (int) ceil( $words / max( 120, $wpm ) ) );
}

/**
 * Format compact relative time (e.g. 5m ago, 1h ago, 2d ago) so mobile cards stay single-row.
 */
function hs_format_compact_time_ago( int $post_ts, int $now_ts = 0, int $post_id = 0 ): string {
    if ( $post_ts <= 0 ) {
        return $post_id > 0 ? get_the_date( 'M j', $post_id ) : '';
    }
    if ( $now_ts <= 0 ) {
        $now_ts = (int) current_time( 'timestamp' );
    }
    $diff = max( 0, $now_ts - $post_ts );
    if ( $diff < 60 ) {
        return '1m ago';
    }
    if ( $diff < 3600 ) {
        return (int) floor( $diff / 60 ) . 'm ago';
    }
    if ( $diff < 86400 ) {
        return (int) floor( $diff / 3600 ) . 'h ago';
    }
    if ( $diff < ( 30 * 86400 ) ) {
        return (int) floor( $diff / 86400 ) . 'd ago';
    }
    return $post_id > 0 ? get_the_date( 'M j', $post_id ) : gmdate( 'M j', $post_ts );
}

/**
 * Clean a single excerpt or content candidate, stripping JSON wrappers, code fences, HTML, and Markdown artifacts.
 */
function hs_clean_excerpt_candidate( string $raw ): string {
    $txt = trim( $raw );
    if ( '' === $txt ) {
        return '';
    }

    // Remove UTF-8 BOM, fenced markdown blocks (e.g., ```json ... ```), HTML tags, and decode entities.
    $txt = (string) preg_replace( '/^\xEF\xBB\xBF/u', '', $txt );
    $txt = (string) preg_replace( '/^\s*```[a-zA-Z0-9_-]*\s*/u', '', $txt );
    $txt = (string) preg_replace( '/\s*```\s*$/u', '', $txt );
    $txt = wp_strip_all_tags( $txt, true );
    $txt = html_entity_decode( $txt, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
    $txt = str_replace( array( "''", "\\'", '\\"' ), array( "'", "'", '"' ), $txt );
    $txt = trim( $txt );

    if ( '' === $txt ) {
        return '';
    }

    // Normalize smart quotes in case wptexturize encoded JSON quotes before storage.
    $txt_ascii_q = str_replace( array( "\xE2\x80\x9C", "\xE2\x80\x9D", '“', '”' ), '"', $txt );

    // Detect raw JSON payload (e.g., AI structured JSON accidentally saved into excerpt/content)
    $looks_json = str_starts_with( $txt_ascii_q, '{' )
        || str_starts_with( $txt_ascii_q, '[' )
        || 1 === preg_match( '/[\{\[]\s*"(?:title|slug|excerpt|meta_description|summary|sections|content|body)"\s*:/iu', $txt_ascii_q );

    if ( $looks_json ) {
        $decoded = json_decode( $txt_ascii_q, true );
        if ( is_array( $decoded ) ) {
            $priority_keys = array(
                'excerpt', 'meta_description', 'summary', 'description', 'subtitle',
                'subheadline', 'lead', 'intro', 'introduction', 'post_excerpt',
                'article_summary', 'tldr', 'content', 'post_content', 'body_html',
                'html', 'body', 'text',
            );
            foreach ( $priority_keys as $k ) {
                if ( ! empty( $decoded[ $k ] ) && is_string( $decoded[ $k ] ) ) {
                    $cleaned = hs_clean_excerpt_candidate( $decoded[ $k ] );
                    if ( '' !== $cleaned ) {
                        return $cleaned;
                    }
                }
            }
            foreach ( array( 'sections', 'blocks', 'paragraphs', 'chapters' ) as $arr_key ) {
                if ( ! empty( $decoded[ $arr_key ] ) && is_array( $decoded[ $arr_key ] ) ) {
                    foreach ( $decoded[ $arr_key ] as $sec ) {
                        if ( is_string( $sec ) ) {
                            $cleaned = hs_clean_excerpt_candidate( $sec );
                            if ( '' !== $cleaned ) {
                                return $cleaned;
                            }
                        } elseif ( is_array( $sec ) ) {
                            foreach ( array( 'content', 'body', 'text', 'summary', 'paragraph', 'description' ) as $sk ) {
                                if ( ! empty( $sec[ $sk ] ) && is_string( $sec[ $sk ] ) ) {
                                    $cleaned = hs_clean_excerpt_candidate( $sec[ $sk ] );
                                    if ( '' !== $cleaned ) {
                                        return $cleaned;
                                    }
                                }
                            }
                        }
                    }
                }
            }
            return '';
        }

        // Truncated/malformed JSON: extract nested prose field (excluding title/slug/keywords) if present.
        if ( preg_match( '/"(?:excerpt|meta_description|summary|description|subtitle|subheadline|lead|intro|introduction|content|body|text|paragraph)"\s*:\s*"((?:\\\\.|[^"\\\\]){18,})"/iu', $txt_ascii_q, $m ) ) {
            $inner = stripcslashes( $m[1] );
            return hs_clean_excerpt_candidate( $inner );
        }
        return '';
    }

    // Strip residual Markdown headings/emphasis/backticks & collapse whitespace.
    $txt = (string) preg_replace( '/^#{1,6}\s+/mu', '', $txt );
    $txt = (string) preg_replace( '/[*_`~]+/u', '', $txt );
    $txt = (string) preg_replace( '/\s+/u', ' ', $txt );
    $txt = trim( $txt );

    // Absolute safety guard against stray JSON tokens.
    if ( str_starts_with( $txt, '{' ) || str_starts_with( $txt, '[' ) || 1 === preg_match( '/^\s*"[a-z0-9_]+"\s*:/i', $txt ) ) {
        return '';
    }
    return $txt;
}

/**
 * Extract a clean human-readable excerpt from raw excerpt + raw post content.
 */
function hs_extract_clean_excerpt( string $raw_excerpt, string $raw_content, int $word_limit = 16 ): string {
    $candidate = hs_clean_excerpt_candidate( $raw_excerpt );
    if ( '' === $candidate ) {
        $candidate = hs_clean_excerpt_candidate( $raw_content );
    }
    if ( '' === $candidate ) {
        return '';
    }
    return wp_trim_words( $candidate, $word_limit, '...' );
}

/**
 * Normalize a WP_Post or associative array into a unified card model.
 *
 * @param int|\WP_Post|array<string,mixed> $source
 * @return array<string,mixed>
 */
function hs_normalize_card_item( int|\WP_Post|array $source ): array {
    if ( is_array( $source ) ) {
        $parsed = wp_parse_args( $source, array(
            'id'         => 0,
            'post_type'  => 'post',
            'pillar'     => 'editorial',
            'title'      => '',
            'url'        => '#',
            'excerpt'    => '',
            'thumb'      => '',
            'thumb_id'   => 0,
            'badge'      => 'Article',
            'cat_slug'   => '',
            'cat_url'    => home_url( '/categories/' ),
            'cat_icon'   => '📂',
            'cat_color'  => '#2563EB',
            'type_tag'   => '',
            'author'     => 'HackersShikkhok',
            'author_url' => '',
            'avatar'     => '',
            'date'       => '',
            'time_ago'   => '',
            'read_min'   => 0,
            'views'      => 0,
            'likes'      => 0,
            'is_liked'   => false,
            'comments'   => 0,
            'cta_label'  => 'Read →',
            'extra'      => array(),
        ) );
        $parsed['excerpt'] = hs_extract_clean_excerpt( (string) ( $parsed['excerpt'] ?? '' ), '', 16 );
        return $parsed;
    }

    $post = is_int( $source ) ? get_post( $source ) : $source;
    if ( ! $post instanceof \WP_Post ) {
        return array();
    }

    $pid       = (int) $post->ID;
    $post_type = (string) $post->post_type;

    $pillar_map = array(
        'tools'              => 'tools',
        'hs_course'          => 'academy',
        'hs_cyber_lab'       => 'academy',
        'hs_elite_challenge' => 'academy',
        'hs_video'           => 'academy',
        'hs_question'        => 'community',
        'hs_tech_question'   => 'community',
    );
    $pillar = $pillar_map[ $post_type ] ?? 'editorial';

    $type_labels = array(
        'post'            => 'Article',
        'tutorials'       => 'Tutorial',
        'cyber'           => 'Cyber Guide',
        'troubleshooting' => 'Fix Guide',
        'projects'        => 'Project',
        'code'            => 'Code',
        'tech_news'       => 'Tech News',
        'device_review'   => 'Review',
        'device_price'    => 'BD Price',
        'hs_video'        => 'Video',
        'hs_resource'     => 'Resource',
        'hs_course'       => 'Course',
        'hs_question'     => 'Q&A',
        'tools'           => 'Tool',
        'hs_notice'       => 'Notice',
    );

    $cats = get_the_category( $pid );
    if ( empty( $cats ) && 'tech_news' === $post_type ) {
        $cats = get_the_terms( $pid, 'news_category' );
    } elseif ( empty( $cats ) && 'hs_course' === $post_type ) {
        $cats = get_the_terms( $pid, 'hs_faculty' );
    } elseif ( empty( $cats ) && 'hs_question' === $post_type ) {
        $cats = get_the_terms( $pid, 'hs_topic' );
    }

    $cat_slug = '';
    $cat_url  = (string) home_url( '/categories/' );
    $badge    = $type_labels[ $post_type ] ?? 'Article';

    if ( ! empty( $cats ) && ! is_wp_error( $cats ) && isset( $cats[0] ) && $cats[0] instanceof \WP_Term ) {
        $badge    = (string) $cats[0]->name;
        $cat_slug = (string) $cats[0]->slug;
        $tlink    = get_term_link( $cats[0] );
        if ( ! is_wp_error( $tlink ) ) {
            $cat_url = (string) $tlink;
        }
    }

    $visual = hs_get_category_visual( $cat_slug );

    $thumb_id = (int) get_post_thumbnail_id( $pid );
    $thumb    = get_the_post_thumbnail_url( $pid, 'medium' ) ?: '';
    if ( '' === $thumb && class_exists( '\\HackersShikkhok\\Theme\\Modules\\SEO\\SocialShareImageEngine' ) ) {
        $og_card = \HackersShikkhok\Theme\Modules\SEO\SocialShareImageEngine::resolve_post_og_image( $pid );
        if ( ! empty( $og_card['url'] ) ) {
            $thumb = (string) $og_card['url'];
        }
    }
    $read_min = hs_calculate_reading_minutes( (string) $post->post_content );
    $uid      = (int) $post->post_author;
    $auth     = get_userdata( $uid );

    $post_ts  = (int) get_post_time( 'U', false, $pid );
    $now_ts   = (int) current_time( 'timestamp' );
    $time_ago = hs_format_compact_time_ago( $post_ts, $now_ts, $pid );

    $extra = array();
    if ( 'device_review' === $post_type ) {
        $sc = get_post_meta( $pid, '_hs_score_overall', true );
        if ( '' !== $sc ) {
            $extra['score'] = number_format( (float) $sc, 1 ) . '/10';
        }
    } elseif ( 'device_price' === $post_type ) {
        $pr = get_post_meta( $pid, '_hs_price_bdt', true );
        if ( '' !== $pr ) {
            $extra['price'] = (string) $pr;
        }
    }

    return array(
        'id'         => $pid,
        'post_type'  => $post_type,
        'pillar'     => $pillar,
        'title'      => get_the_title( $pid ),
        'url'        => (string) get_permalink( $pid ),
        'excerpt'    => hs_extract_clean_excerpt( (string) $post->post_excerpt, (string) $post->post_content, 16 ),
        'thumb'      => $thumb,
        'thumb_id'   => $thumb_id,
        'badge'      => $badge,
        'cat_slug'   => $cat_slug,
        'cat_url'    => $cat_url,
        'cat_icon'   => $visual['icon'],
        'cat_color'  => $visual['color'],
        'type_tag'   => $type_labels[ $post_type ] ?? '',
        'author'     => $auth ? $auth->display_name : 'HackersShikkhok',
        'author_url' => (string) get_author_posts_url( $uid ),
        'avatar'     => (string) get_avatar_url( $uid, array( 'size' => 36 ) ),
        'date'       => get_the_date( 'M j, Y', $pid ),
        'time_ago'   => $time_ago,
        'read_min'   => $read_min,
        'views'      => (int) get_post_meta( $pid, 'hs_views_count', true ),
        'likes'      => (int) get_post_meta( $pid, 'hs_likes_count', true ),
        'is_liked'   => hs_is_post_liked_by_visitor( $pid ),
        'comments'   => (int) get_comments_number( $pid ),
        'cta_label'  => 'hs_course' === $post_type ? 'Start →' : ( 'tools' === $post_type ? 'Open →' : 'Read →' ),
        'extra'      => $extra,
    );
}

/**
 * Render any reusable card cleanly with dual responsive desktop/mobile layout support.
 *
 * @param int|\WP_Post|array<string,mixed> $source
 * @param string $variant compact|standard|large|horizontal|vertical|featured|minimal
 * @param array<string,mixed> $opts
 */
function hs_render_card( int|\WP_Post|array $source, string $variant = 'standard', array $opts = array() ): void {
    $item = hs_normalize_card_item( $source );
    if ( empty( $item ) || empty( $item['title'] ) ) {
        return;
    }

    $allowed = array( 'compact', 'standard', 'large', 'horizontal', 'vertical', 'featured', 'minimal' );
    $variant = in_array( $variant, $allowed, true ) ? $variant : 'standard';

    $layouts = ! empty( $opts['section_key'] )
        ? hs_get_section_card_layout_settings( (string) $opts['section_key'] )
        : hs_get_card_layout_settings();

    $desktop_explicit = ! empty( $opts['desktop_layout'] ) ? (string) $opts['desktop_layout'] : $layouts['desktop'];
    $mobile_explicit  = ! empty( $opts['mobile_layout'] ) ? (string) $opts['mobile_layout'] : $layouts['mobile'];

    $opts['desktop_layout'] = ( 'compact' === $variant || 'minimal' === $variant ) && empty( $opts['section_key'] ) && empty( $opts['desktop_layout'] )
        ? $variant
        : $desktop_explicit;
    $opts['mobile_layout']  = ( 'compact' === $variant || 'minimal' === $variant ) && empty( $opts['section_key'] ) && empty( $opts['mobile_layout'] )
        ? $variant
        : $mobile_explicit;

    // Automatically mark the first above-the-fold card thumbnail as LCP priority (eager + fetchpriority=high)
    $will_render_media = (bool) ( $opts['show_thumb'] ?? true )
        && ( ( 'minimal' !== $variant && 'compact' !== $variant ) || in_array( $opts['desktop_layout'], array( 'spotlight_left', 'spotlight_right' ), true ) || in_array( $opts['mobile_layout'], array( 'spotlight_left', 'spotlight_right' ), true ) )
        && ( ! empty( $item['thumb_id'] ) || ! empty( $item['thumb'] ) );
    if ( $will_render_media && empty( $GLOBALS['hs_lcp_card_marked'] ) ) {
        $opts['priority_img']          = true;
        $GLOBALS['hs_lcp_card_marked'] = true;
    }

    get_template_part(
        'template-parts/components/card',
        null,
        array(
            'item'    => $item,
            'variant' => $variant,
            'opts'    => $opts,
        )
    );
}

/**
 * Render consistent single-line platform section header with optional leading icon.
 */
function hs_render_section_header( string $title, string $subtitle = '', string $link_url = '', string $link_label = 'View All →', string $pillar = 'editorial', string $icon = '' ): void {
    get_template_part(
        'template-parts/components/section-header',
        null,
        array(
            'title'      => $title,
            'subtitle'   => $subtitle,
            'link_url'   => $link_url,
            'link_label' => $link_label,
            'pillar'     => $pillar,
            'icon'       => $icon,
        )
    );
}

/**
 * Resolve user level & rank badge cleanly from accumulated Scholar XP (_hs_learning_xp).
 *
 * @return array{level:int,title:string,badge:string,color:string}
 */
function hs_resolve_user_level( int $xp ): array {
    if ( $xp >= 5000 ) {
        return array( 'level' => 5, 'title' => 'Master Overlord', 'badge' => 'Lv.5', 'color' => '#92400E' );
    }
    if ( $xp >= 2500 ) {
        return array( 'level' => 4, 'title' => 'Red Team Specialist', 'badge' => 'Lv.4', 'color' => '#DC2626' );
    }
    if ( $xp >= 1000 ) {
        return array( 'level' => 3, 'title' => 'Cyber Operative', 'badge' => 'Lv.3', 'color' => '#6D28D9' );
    }
    if ( $xp >= 500 ) {
        return array( 'level' => 2, 'title' => 'Junior Defender', 'badge' => 'Lv.2', 'color' => '#0369A1' );
    }
    return array( 'level' => 1, 'title' => 'Cyber Cadet', 'badge' => 'Lv.1', 'color' => '#047857' );
}

/**
 * Fetch top users ranked strictly descending by Points/XP (_hs_learning_xp).
 *
 * @return array<int,array{rank:int,id:int,name:string,avatar:string,url:string,xp:int,posts:int,level:int,rank_title:string,level_badge:string,level_color:string}>
 */
function hs_get_points_leaderboard( int $limit = 5 ): array {
    $limit = max( 1, min( 20, $limit ) );

    $xp_users = get_users( array(
        'meta_key' => '_hs_learning_xp',
        'orderby'  => 'meta_value_num',
        'order'    => 'DESC',
        'number'   => $limit,
    ) );

    $collected = array();
    $seen_ids  = array();

    foreach ( $xp_users as $u ) {
        if ( ! $u instanceof \WP_User ) {
            continue;
        }
        $uid         = (int) $u->ID;
        $seen_ids[]  = $uid;
        $xp          = max( 0, (int) get_user_meta( $uid, '_hs_learning_xp', true ) );
        $lv          = hs_resolve_user_level( $xp );
        $collected[] = array(
            'id'          => $uid,
            'name'        => (string) $u->display_name,
            'avatar'      => (string) get_avatar_url( $uid, array( 'size' => 64 ) ),
            'url'         => (string) get_author_posts_url( $uid ),
            'xp'          => $xp,
            'posts'       => (int) count_user_posts( $uid, array( 'post', 'tutorials', 'cyber', 'device_review' ) ),
            'level'       => $lv['level'],
            'rank_title'  => $lv['title'],
            'level_badge' => $lv['badge'],
            'level_color' => $lv['color'],
        );
    }

    if ( count( $collected ) < $limit ) {
        $extra_users = get_users( array(
            'exclude' => $seen_ids,
            'orderby' => 'post_count',
            'order'   => 'DESC',
            'number'  => $limit - count( $collected ),
        ) );
        foreach ( $extra_users as $u ) {
            if ( ! $u instanceof \WP_User ) {
                continue;
            }
            $uid         = (int) $u->ID;
            $xp          = max( 0, (int) get_user_meta( $uid, '_hs_learning_xp', true ) );
            $lv          = hs_resolve_user_level( $xp );
            $collected[] = array(
                'id'          => $uid,
                'name'        => (string) $u->display_name,
                'avatar'      => (string) get_avatar_url( $uid, array( 'size' => 64 ) ),
                'url'         => (string) get_author_posts_url( $uid ),
                'xp'          => $xp,
                'posts'       => (int) count_user_posts( $uid, array( 'post', 'tutorials', 'cyber', 'device_review' ) ),
                'level'       => $lv['level'],
                'rank_title'  => $lv['title'],
                'level_badge' => $lv['badge'],
                'level_color' => $lv['color'],
            );
        }
    }

    usort( $collected, static function ( array $a, array $b ): int {
        if ( $a['xp'] !== $b['xp'] ) {
            return $b['xp'] <=> $a['xp'];
        }
        if ( $a['posts'] !== $b['posts'] ) {
            return $b['posts'] <=> $a['posts'];
        }
        return $a['id'] <=> $b['id'];
    } );

    $ranked = array();
    $rank   = 1;
    foreach ( array_slice( $collected, 0, $limit ) as $row ) {
        $row['rank'] = $rank++;
        $ranked[]    = $row;
    }

    return $ranked;
}

/**
 * Render numbered clean pagination bar.
 */
function hs_render_pagination_bar( int $current, int $total, string $base_url = '', string $query_arg = 'paged' ): void {
    if ( $total <= 1 ) {
        return;
    }
    get_template_part(
        'template-parts/components/pagination-bar',
        null,
        array(
            'current'   => $current,
            'total'     => $total,
            'base_url'  => $base_url,
            'query_arg' => $query_arg,
        )
    );
}

/**
 * Balance unclosed HTML wrappers inside singular post_content so malformed
 * AI/editor markup cannot swallow sidebar or footer elements into the article body.
 */
function hs_balance_singular_content_html( string $content ): string {
    if ( is_admin() || ! is_singular() || ! in_the_loop() || ! is_main_query() || '' === trim( $content ) ) {
        return $content;
    }
    if ( ! function_exists( 'force_balance_tags' ) ) {
        return $content;
    }

    $preserved = array();
    $masked    = preg_replace_callback(
        '/<(pre|code|svg|script|style)\b[^>]*>.*?<\/\1>/is',
        static function ( array $m ) use ( &$preserved ): string {
            $token               = '%%HS_BLOCK_' . count( $preserved ) . '%%';
            $preserved[ $token ] = $m[0];
            return $token;
        },
        $content
    );

    if ( ! is_string( $masked ) ) {
        return $content;
    }

    $balanced = force_balance_tags( $masked );
    if ( ! empty( $preserved ) ) {
        $balanced = strtr( $balanced, $preserved );
    }
    return $balanced;
}
add_filter( 'the_content', 'hs_balance_singular_content_html', 99 );

/**
 * Cached lightweight Tools Catalog summary (avoids loading 420KB UniversalToolRegistry on homepage/articles/header/footer).
 *
 * @return array{verified_count:int,pillar_counts:array<string,int>,mega_quick_tools:array<int,array<string,mixed>>,home_pool_by_pillar:array<string,array<int,array<string,mixed>>>}
 */
function hs_get_tools_catalog_summary_cached(): array {
    $cache_key = 'tools_summary_v2';
    if ( function_exists( 'hs_cache_remember' ) ) {
        return hs_cache_remember(
            $cache_key,
            static function (): array {
                return hs_build_tools_catalog_summary();
            },
            6 * HOUR_IN_SECONDS
        );
    }
    return hs_build_tools_catalog_summary();
}

/**
 * Build lightweight Tools Catalog summary cleanly from UniversalToolRegistry (runs once per 6 hours).
 *
 * @return array{verified_count:int,pillar_counts:array<string,int>,mega_quick_tools:array<int,array<string,mixed>>,home_pool_by_pillar:array<string,array<int,array<string,mixed>>>}
 */
function hs_build_tools_catalog_summary(): array {
    $verified = class_exists( '\HackersShikkhok\Theme\Modules\Tools\UniversalToolRegistry' )
        ? \HackersShikkhok\Theme\Modules\Tools\UniversalToolRegistry::get_verified_tools()
        : array();

    $tool_cat_defs = class_exists( '\HackersShikkhok\Theme\Modules\Platform\CategoryArchitecture' )
        ? \HackersShikkhok\Theme\Modules\Platform\CategoryArchitecture::get_tool_category_definitions()
        : array();

    $pillar_counts      = array();
    $mega_quick_tools   = array();
    $home_pool_by_pillar = array();

    foreach ( array_keys( $tool_cat_defs ) as $cat_slug ) {
        $pillar_counts[ (string) $cat_slug ]      = 0;
        $home_pool_by_pillar[ (string) $cat_slug ] = array();
    }

    foreach ( $verified as $vt ) {
        $vt_id = (string) ( $vt['id'] ?? '' );
        if ( '' === $vt_id ) {
            continue;
        }
        $pillar = (string) ( $vt['pillar'] ?? '' );
        if ( '' === $pillar && class_exists( '\HackersShikkhok\Theme\Modules\Tools\VerifiedToolsCatalog' ) ) {
            $pillar = \HackersShikkhok\Theme\Modules\Tools\VerifiedToolsCatalog::resolve_pillar_slug( $vt_id, (string) ( $vt['category'] ?? '' ) );
        }
        if ( '' === $pillar ) {
            $pillar = 'generators-utils';
        }
        $pillar_counts[ $pillar ] = ( $pillar_counts[ $pillar ] ?? 0 ) + 1;

        $lite = array(
            'id'               => $vt_id,
            'name'             => (string) ( $vt['name'] ?? $vt_id ),
            'short_desc'       => (string) ( $vt['short_desc'] ?? '' ),
            'category'         => (string) ( $vt['category'] ?? '' ),
            'pillar'           => $pillar,
            '_resolved_pillar' => $pillar,
            'icon'             => (string) ( $vt['icon'] ?? '⚡' ),
        );

        if ( count( $mega_quick_tools ) < 4 ) {
            $mega_quick_tools[] = $lite;
        }
        if ( ! isset( $home_pool_by_pillar[ $pillar ] ) ) {
            $home_pool_by_pillar[ $pillar ] = array();
        }
        if ( count( $home_pool_by_pillar[ $pillar ] ) < 12 ) {
            $home_pool_by_pillar[ $pillar ][] = $lite;
        }
    }

    return array(
        'verified_count'      => count( $verified ),
        'pillar_counts'       => $pillar_counts,
        'mega_quick_tools'    => $mega_quick_tools,
        'home_pool_by_pillar' => $home_pool_by_pillar,
    );
}


