<?php
/**
 * Native Zero-Dependency SEO, XML Sitemap, Robots.txt, Indexation & Image SEO Engine
 * Brand: HackersShikkhok (https://hackersshikkhok.com)
 */

declare(strict_types=1);

namespace HackersShikkhok\Theme\Modules\SEO;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class NativeSeoAndSitemapEngine {
    private static bool $schema_rendered = false;

    public static function register(): void {
        // Meta robots and GSC verification are emitted authoritatively by GlobalTechnicalSeoEngine.
        add_filter( 'robots_txt', array( self::class, 'filter_native_robots_txt' ), 20, 2 );
        add_filter( 'wp_get_attachment_image_attributes', array( self::class, 'enforce_image_seo_and_cls_dimensions' ), 10, 2 );
    }

    public static function render_native_meta_and_verification(): void {
        // Maintained for backward compatibility; handled in GlobalTechnicalSeoEngine.
    }

    public static function filter_native_robots_txt( string $output, mixed $public ): string {
        if ( ! (bool) $public ) {
            return "User-agent: *\nDisallow: /\n";
        }
        $lines = array(
            'User-agent: *',
            'Allow: /',
            'Disallow: /wp-admin/',
            'Allow: /wp-admin/admin-ajax.php',
            'Disallow: /dashboard/',
            'Disallow: /messages/',
            'Disallow: /?s=',
            'Sitemap: ' . esc_url( home_url( '/sitemap_index.xml' ) ),
        );
        return implode( "\n", $lines ) . "\n";
    }

    public static function enforce_image_seo_and_cls_dimensions( array $attr, mixed $attachment = null ): array {
        if ( empty( $attr['alt'] ) && ( $attachment instanceof \WP_Post ) ) {
            $attr['alt'] = sanitize_text_field( get_the_title( $attachment->ID ) . ' — HackersShikkhok' );
        }
        $attr['loading'] = $attr['loading'] ?? 'lazy';
        if ( empty( $attr['decoding'] ) ) {
            $attr['decoding'] = ( isset( $attr['fetchpriority'] ) && 'high' === $attr['fetchpriority'] ) ? 'sync' : 'async';
        }
        return $attr;
    }

    public static function register_sitemap_rewrite(): void {
        add_rewrite_rule( '^sitemap_index\.xml$', 'index.php?hs_native_sitemap=index', 'top' );
    }

    public static function register_query_vars( array $vars ): array {
        $vars[] = 'hs_native_sitemap';
        return $vars;
    }

    public static function render_native_sitemap_xml(): void {
        if ( 'index' !== get_query_var( 'hs_native_sitemap' ) ) {
            return;
        }
        header( 'Content-Type: application/xml; charset=utf-8' );
        echo '<?xml version="1.0" encoding="UTF-8"?>' . "
";
        echo '<sitemapindex xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "
";
        $types = array( 'post', 'tutorials', 'code', 'tools', 'projects', 'cyber', 'hs_course' );
        foreach ( $types as $type ) {
            echo '  <sitemap><loc>' . esc_url( home_url( "/{$type}-sitemap.xml" ) ) . "</loc></sitemap>
";
        }
        echo '</sitemapindex>';
        exit;
    }
}