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
 * Normalize a WP_Post or associative array into a unified card model.
 *
 * @param int|\WP_Post|array<string,mixed> $source
 * @return array<string,mixed>
 */
function hs_normalize_card_item( int|\WP_Post|array $source ): array {
    if ( is_array( $source ) ) {
        return wp_parse_args( $source, array(
            'id'        => 0,
            'post_type' => 'post',
            'pillar'    => 'editorial',
            'title'     => '',
            'url'       => '#',
            'excerpt'   => '',
            'thumb'     => '',
            'badge'     => 'Article',
            'type_tag'  => '',
            'author'    => 'HackersShikkhok',
            'author_url'=> '',
            'avatar'    => '',
            'date'      => '',
            'read_min'  => 0,
            'views'     => 0,
            'likes'     => 0,
            'comments'  => 0,
            'cta_label' => 'Read →',
            'extra'     => array(),
        ) );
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

    $badge = ( ! empty( $cats ) && ! is_wp_error( $cats ) )
        ? (string) $cats[0]->name
        : ( $type_labels[ $post_type ] ?? 'Article' );

    $thumb = get_the_post_thumbnail_url( $pid, 'medium_large' ) ?: '';
    $words = str_word_count( wp_strip_all_tags( (string) $post->post_content ) );
    $uid   = (int) $post->post_author;
    $auth  = get_userdata( $uid );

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
        'excerpt'    => wp_trim_words( wp_strip_all_tags( $post->post_excerpt ?: $post->post_content ), 16, '...' ),
        'thumb'      => $thumb,
        'badge'      => $badge,
        'type_tag'   => $type_labels[ $post_type ] ?? '',
        'author'     => $auth ? $auth->display_name : 'HackersShikkhok',
        'author_url' => (string) get_author_posts_url( $uid ),
        'avatar'     => (string) get_avatar_url( $uid, array( 'size' => 36 ) ),
        'date'       => get_the_date( 'M j, Y', $pid ),
        'read_min'   => max( 1, (int) ceil( $words / 200 ) ),
        'views'      => (int) get_post_meta( $pid, 'hs_views_count', true ),
        'likes'      => (int) get_post_meta( $pid, 'hs_likes_count', true ),
        'comments'   => (int) get_comments_number( $pid ),
        'cta_label'  => 'hs_course' === $post_type ? 'Start →' : ( 'tools' === $post_type ? 'Open →' : 'Read →' ),
        'extra'      => $extra,
    );
}

/**
 * Render any of the 7 reusable card variants cleanly.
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
 * Render consistent platform section header.
 */
function hs_render_section_header( string $title, string $subtitle = '', string $link_url = '', string $link_label = 'View All →', string $pillar = 'editorial' ): void {
    get_template_part(
        'template-parts/components/section-header',
        null,
        array(
            'title'      => $title,
            'subtitle'   => $subtitle,
            'link_url'   => $link_url,
            'link_label' => $link_label,
            'pillar'     => $pillar,
        )
    );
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
