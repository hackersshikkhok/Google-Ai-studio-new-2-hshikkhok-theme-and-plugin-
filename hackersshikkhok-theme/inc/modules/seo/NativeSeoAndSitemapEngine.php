<?php
/**
 * Native Image SEO & CLS Dimensions Engine
 * Brand: HackersShikkhok (https://hackersshikkhok.com)
 *
 * Note: Meta robots/canonical/schema are handled by GlobalTechnicalSeoEngine,
 * and XML sitemaps + robots.txt are handled by MultilingualSitemapEngine & GoogleSearchConsoleAndSitemapManager.
 */

declare(strict_types=1);

namespace HackersShikkhok\Theme\Modules\SEO;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class NativeSeoAndSitemapEngine {

    public static function register(): void {
        add_filter( 'wp_get_attachment_image_attributes', array( self::class, 'enforce_image_seo_and_cls_dimensions' ), 10, 2 );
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
}