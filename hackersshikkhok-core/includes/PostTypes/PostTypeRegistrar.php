<?php
declare(strict_types=1);

namespace HackersShikkhok\Core\PostTypes;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Consolidated Custom Post Type Registrar for HackersShikkhok Ecosystem.
 * Registers all active platform CPTs cleanly while keeping legacy `hs_tech_question`
 * rewrite active exclusively for 301 consolidation redirects into `hs_question`.
 */
final class PostTypeRegistrar {
    public static function register(): void {
        add_action( 'init', array( self::class, 'register_now' ), 5 );
    }

    public static function register_now(): void {
        $cpts = array(
            'tutorials'          => array(
                'label'   => 'Tutorials',
                'rewrite' => array( 'slug' => 'tutorials', 'with_front' => false ),
                'icon'    => 'dashicons-welcome-learn-more',
            ),
            'code'               => array(
                'label'   => 'Code Library',
                'rewrite' => array( 'slug' => 'code', 'with_front' => false ),
                'icon'    => 'dashicons-editor-code',
            ),
            'tools'              => array(
                'label'   => 'Developer Tools',
                'rewrite' => array( 'slug' => 'tools', 'with_front' => false ),
                'icon'    => 'dashicons-hammer',
            ),
            'projects'           => array(
                'label'   => 'Projects',
                'rewrite' => array( 'slug' => 'projects', 'with_front' => false ),
                'icon'    => 'dashicons-portfolio',
            ),
            'cyber'              => array(
                'label'   => 'Cyber Guides',
                'rewrite' => array( 'slug' => 'cyber', 'with_front' => false ),
                'icon'    => 'dashicons-shield-alt',
            ),
            'troubleshooting'    => array(
                'label'   => 'Troubleshooting',
                'rewrite' => array( 'slug' => 'troubleshooting', 'with_front' => false ),
                'icon'    => 'dashicons-sos',
            ),
            'hs_question'        => array(
                'label'       => 'Forum Q&A',
                'has_archive' => 'forum',
                'rewrite'     => array( 'slug' => 'forum', 'with_front' => false ),
                'icon'        => 'dashicons-format-chat',
            ),
            'hs_video'           => array(
                'label'   => 'YouTube Resources',
                'rewrite' => array( 'slug' => 'videos', 'with_front' => false ),
                'icon'    => 'dashicons-video-alt3',
            ),
            'hs_course'          => array(
                'label'   => 'Academy Courses',
                'rewrite' => array( 'slug' => 'courses', 'with_front' => false ),
                'icon'    => 'dashicons-welcome-learn-more',
            ),
            'hs_resource'        => array(
                'label'   => 'Resources',
                'rewrite' => array( 'slug' => 'resources', 'with_front' => false ),
                'icon'    => 'dashicons-media-document',
            ),
            'device_review'      => array(
                'label'   => 'Device Reviews',
                'rewrite' => array( 'slug' => 'device-reviews', 'with_front' => false ),
                'icon'    => 'dashicons-smartphone',
            ),
            'device_price'       => array(
                'label'   => 'Device Prices & Specs',
                'rewrite' => array( 'slug' => 'device-prices', 'with_front' => false ),
                'icon'    => 'dashicons-tag',
            ),
            'tech_news'          => array(
                'label'   => 'Tech News',
                'rewrite' => array( 'slug' => 'tech-news', 'with_front' => false ),
                'icon'    => 'dashicons-megaphone',
            ),
            'hs_cyber_lab'       => array(
                'label'   => 'Cyber Labs',
                'rewrite' => array( 'slug' => 'cyber-labs', 'with_front' => false ),
                'icon'    => 'dashicons-shield',
            ),
            'hs_elite_challenge' => array(
                'label'       => 'Elite Challenges',
                'has_archive' => 'challenges',
                'rewrite'     => array( 'slug' => 'challenges', 'with_front' => false ),
                'icon'        => 'dashicons-awards',
            ),
            // Legacy Q&A alias kept hidden & excluded from search/archives so 301 consolidation redirects work cleanly.
            'hs_tech_question'   => array(
                'label'               => 'Q&A Archive (Consolidated)',
                'public'              => false,
                'publicly_queryable'  => false,
                'has_archive'         => false,
                'rewrite'             => array( 'slug' => 'questions', 'with_front' => false ),
                'icon'                => 'dashicons-editor-help',
                'exclude_from_search' => true,
                'show_ui'             => false,
                'show_in_menu'        => false,
                'show_in_nav_menus'   => false,
            ),
            'hs_platform_center' => array(
                'label'               => 'Platform Centers',
                'public'              => false,
                'publicly_queryable'  => false,
                'has_archive'         => false,
                'exclude_from_search' => true,
                'show_in_nav_menus'   => false,
                'rewrite'             => false,
                'icon'                => 'dashicons-superhero',
            ),
            'hs_generated_app'   => array(
                'label'               => 'Generated Apps & Tools',
                'public'              => false,
                'publicly_queryable'  => false,
                'has_archive'         => false,
                'exclude_from_search' => true,
                'show_in_nav_menus'   => false,
                'rewrite'             => false,
                'icon'                => 'dashicons-smartphone',
            ),
            'hs_notice'          => array(
                'label'       => 'Platform Notices',
                'has_archive' => 'notices',
                'rewrite'     => array( 'slug' => 'notices', 'with_front' => false ),
                'icon'        => 'dashicons-megaphone',
            ),
        );

        foreach ( $cpts as $slug => $cfg ) {
            if ( post_type_exists( $slug ) ) {
                continue;
            }
            $is_public = $cfg['public'] ?? true;
            register_post_type( $slug, array(
                'label'               => $cfg['label'],
                'labels'              => array(
                    'name'          => $cfg['label'],
                    'singular_name' => $cfg['label'],
                    'add_new'       => 'Add New ' . $cfg['label'],
                    'add_new_item'  => 'Add New ' . $cfg['label'],
                    'edit_item'     => 'Edit ' . $cfg['label'],
                ),
                'public'              => $is_public,
                'publicly_queryable'  => $cfg['publicly_queryable'] ?? $is_public,
                'show_ui'             => $cfg['show_ui'] ?? true,
                'show_in_menu'        => $cfg['show_in_menu'] ?? true,
                'show_in_nav_menus'   => $cfg['show_in_nav_menus'] ?? $is_public,
                'exclude_from_search' => $cfg['exclude_from_search'] ?? ( ! $is_public ),
                'show_in_rest'        => true,
                'has_archive'         => $cfg['has_archive'] ?? $is_public,
                'rewrite'             => $cfg['rewrite'],
                'menu_icon'           => $cfg['icon'] ?? 'dashicons-admin-post',
                'supports'            => array( 'title', 'editor', 'excerpt', 'thumbnail', 'author', 'revisions', 'custom-fields', 'comments' ),
            ) );
        }
    }
}
