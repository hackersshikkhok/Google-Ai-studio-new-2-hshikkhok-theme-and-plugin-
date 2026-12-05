<?php
/**
 * Native Local GD/Imagick WebP Image Optimizer, EXIF Stripper, Lazy Loader & LCP Enhancer.
 * Zero external cloud API required.
 *
 * @package HackersShikkhok\Core\LiteSpeed
 */

declare(strict_types=1);

namespace HackersShikkhok\Core\LiteSpeed;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class MediaOptimizer {

    public static function register(): void {
        if ( ! (bool) Options::get( 'enabled', true ) ) {
            return;
        }
        if ( (bool) Options::get( 'img_webp_upload', true ) ) {
            add_filter( 'wp_generate_attachment_metadata', array( self::class, 'on_upload_generate_metadata' ), 20, 2 );
            add_action( 'delete_attachment', array( self::class, 'on_delete_attachment' ), 20 );
        }
    }

    public static function supports_webp(): bool {
        if ( function_exists( 'imagewebp' ) ) {
            return true;
        }
        if ( class_exists( '\Imagick' ) ) {
            try {
                return in_array( 'WEBP', \Imagick::queryFormats( 'WEBP' ), true );
            } catch ( \Throwable $e ) {
                return false;
            }
        }
        return false;
    }

    /**
     * Automatically optimize and create .webp variants on media upload.
     *
     * @param array<string,mixed> $metadata
     * @return array<string,mixed>
     */
    public static function on_upload_generate_metadata( array $metadata, int $attachment_id ): array {
        self::optimize_attachment( $attachment_id, $metadata );
        return $metadata;
    }

    public static function on_delete_attachment( int $attachment_id ): void {
        $file = get_attached_file( $attachment_id );
        if ( is_string( $file ) && '' !== $file && file_exists( $file . '.webp' ) ) {
            @unlink( $file . '.webp' );
        }
        $meta = wp_get_attachment_metadata( $attachment_id );
        if ( is_array( $meta ) && ! empty( $meta['sizes'] ) && is_string( $file ) ) {
            $dir = dirname( $file );
            foreach ( $meta['sizes'] as $sz ) {
                if ( ! empty( $sz['file'] ) && file_exists( $dir . '/' . $sz['file'] . '.webp' ) ) {
                    @unlink( $dir . '/' . $sz['file'] . '.webp' );
                }
            }
        }
    }

    /**
     * Generate WebP siblings & strip EXIF for an attachment and its thumbnails.
     *
     * @param array<string,mixed>|null $meta
     * @return array<string,mixed>
     */
    public static function optimize_attachment( int $attachment_id, ?array $meta = null ): array {
        $file = get_attached_file( $attachment_id );
        if ( ! is_string( $file ) || '' === $file || ! file_exists( $file ) ) {
            return array( 'ok' => false, 'saved_bytes' => 0 );
        }

        $quality    = max( 50, min( 98, (int) Options::get( 'img_quality', 82 ) ) );
        $strip_exif = (bool) Options::get( 'img_strip_exif', true );
        $orig_total = 0;
        $webp_total = 0;
        $files      = array( $file );

        if ( null === $meta ) {
            $m    = wp_get_attachment_metadata( $attachment_id );
            $meta = is_array( $m ) ? $m : array();
        }
        if ( ! empty( $meta['sizes'] ) && is_array( $meta['sizes'] ) ) {
            $dir = dirname( $file );
            foreach ( $meta['sizes'] as $sz ) {
                if ( ! empty( $sz['file'] ) ) {
                    $p = $dir . '/' . $sz['file'];
                    if ( file_exists( $p ) ) {
                        $files[] = $p;
                    }
                }
            }
        }

        $converted = 0;
        foreach ( $files as $src_path ) {
            $ext = strtolower( pathinfo( $src_path, PATHINFO_EXTENSION ) );
            if ( ! in_array( $ext, array( 'jpg', 'jpeg', 'png' ), true ) ) {
                continue;
            }
            $orig_size   = (int) @filesize( $src_path );
            $orig_total += $orig_size;
            $webp_path   = $src_path . '.webp';

            if ( self::convert_file_to_webp( $src_path, $webp_path, $quality, $strip_exif ) && file_exists( $webp_path ) ) {
                $wsize       = (int) @filesize( $webp_path );
                $webp_total += $wsize;
                $converted++;
            } else {
                $webp_total += $orig_size;
            }
        }

        $saved = max( 0, $orig_total - $webp_total );
        if ( $converted > 0 ) {
            update_post_meta( $attachment_id, '_hs_lscache_webp', 1 );
            update_post_meta( $attachment_id, '_hs_lscache_saved_bytes', $saved );
        }

        return array(
            'ok'          => $converted > 0,
            'converted'   => $converted,
            'saved_bytes' => $saved,
        );
    }

    private static function convert_file_to_webp( string $src, string $dest, int $quality, bool $strip_exif ): bool {
        if ( class_exists( '\Imagick' ) ) {
            try {
                $img = new \Imagick( $src );
                if ( $strip_exif ) {
                    $img->stripImage();
                }
                $img->setImageFormat( 'webp' );
                $img->setImageCompressionQuality( $quality );
                $ok = $img->writeImage( $dest );
                $img->clear();
                if ( $ok ) {
                    return true;
                }
            } catch ( \Throwable $e ) {
                // fallback to GD
            }
        }

        $ext = strtolower( pathinfo( $src, PATHINFO_EXTENSION ) );
        $gd  = null;
        if ( ( 'jpg' === $ext || 'jpeg' === $ext ) && function_exists( 'imagecreatefromjpeg' ) ) {
            $gd = @imagecreatefromjpeg( $src );
        } elseif ( 'png' === $ext && function_exists( 'imagecreatefrompng' ) ) {
            $gd = @imagecreatefrompng( $src );
            if ( $gd ) {
                imagepalettetotruecolor( $gd );
                imagealphablending( $gd, true );
                imagesavealpha( $gd, true );
            }
        }

        if ( $gd && function_exists( 'imagewebp' ) ) {
            $ok = @imagewebp( $gd, $dest, $quality );
            imagedestroy( $gd );
            return (bool) $ok;
        }
        return false;
    }

    /**
     * Filter HTML for WebP replacement, Lazy Load, Iframe Lazy Load, and LCP fetchpriority.
     */
    public static function filter_html( string $html ): string {
        $lazy_img    = (bool) Options::get( 'img_lazy_load', true );
        $lazy_iframe = (bool) Options::get( 'media_lazy_iframes', true );
        $lcp_prio    = (bool) Options::get( 'img_lcp_priority', true );
        $fill_dims   = (bool) Options::get( 'img_missing_dims', true );
        $webp_serve  = (bool) Options::get( 'img_webp_serve', true )
            && isset( $_SERVER['HTTP_ACCEPT'] )
            && str_contains( (string) $_SERVER['HTTP_ACCEPT'], 'image/webp' );

        if ( $lazy_img || $lcp_prio || $webp_serve || $fill_dims ) {
            $img_index   = 0;
            $upload_dir  = wp_upload_dir();
            $base_url    = rtrim( (string) ( $upload_dir['baseurl'] ?? '' ), '/' );
            $base_dir    = rtrim( (string) ( $upload_dir['basedir'] ?? '' ), '/\\' );
            $home_url    = rtrim( home_url(), '/' );
            $abs_dir     = rtrim( ABSPATH, '/\\' );
            static $dim_cache = array();

            $html = preg_replace_callback(
                '/<img\b([^>]*)>/i',
                static function ( array $m ) use ( &$img_index, &$dim_cache, $lazy_img, $lcp_prio, $webp_serve, $fill_dims, $base_url, $base_dir, $home_url, $abs_dir ): string {
                    $attrs = $m[1];
                    $img_index++;

                    $orig_src = '';
                    if ( preg_match( '/\bsrc=(["\'])([^"\']+)\1/i', $attrs, $src_m ) ) {
                        $orig_src = $src_m[2];
                    }

                    if ( $webp_serve && '' !== $base_url && '' !== $base_dir ) {
                        $attrs = preg_replace_callback(
                            '/\bsrc=(["\'])(' . preg_quote( $base_url, '#' ) . '\/[^"\']+\.(?:jpe?g|png)(?:\?[^"\']*)?)\1/i',
                            static function ( array $sm ) use ( $base_url, $base_dir ): string {
                                $clean_url = (string) strtok( $sm[2], '?' );
                                $rel       = substr( $clean_url, strlen( $base_url ) );
                                $webp_disk = $base_dir . $rel . '.webp';
                                if ( file_exists( $webp_disk ) ) {
                                    return 'src=' . $sm[1] . str_replace( $clean_url, $clean_url . '.webp', $sm[2] ) . $sm[1];
                                }
                                return $sm[0];
                            },
                            $attrs
                        ) ?? $attrs;

                        if ( str_contains( $attrs, 'srcset=' ) ) {
                            $attrs = preg_replace_callback(
                                '/\bsrcset=(["\'])([^"\']+)\1/i',
                                static function ( array $ssm ) use ( $base_url, $base_dir ): string {
                                    $parts = explode( ',', $ssm[2] );
                                    $out   = array();
                                    foreach ( $parts as $entry ) {
                                        $trimmed = trim( $entry );
                                        if ( '' === $trimmed ) {
                                            continue;
                                        }
                                        $tokens    = preg_split( '/\s+/', $trimmed, 2 ) ?: array( $trimmed );
                                        $cand_url  = $tokens[0];
                                        $desc      = isset( $tokens[1] ) ? ' ' . $tokens[1] : '';
                                        $clean_url = (string) strtok( $cand_url, '?' );
                                        if ( str_starts_with( $clean_url, $base_url . '/' ) && preg_match( '/\.(?:jpe?g|png)$/i', $clean_url ) ) {
                                            $rel       = substr( $clean_url, strlen( $base_url ) );
                                            $webp_disk = $base_dir . $rel . '.webp';
                                            if ( file_exists( $webp_disk ) ) {
                                                $cand_url = str_replace( $clean_url, $clean_url . '.webp', $cand_url );
                                            }
                                        }
                                        $out[] = $cand_url . $desc;
                                    }
                                    return 'srcset=' . $ssm[1] . implode( ', ', $out ) . $ssm[1];
                                },
                                $attrs
                            ) ?? $attrs;
                        }
                    }

                    if ( $fill_dims && '' !== $orig_src ) {
                        $has_w = (bool) preg_match( '/\bwidth\s*=/i', $attrs );
                        $has_h = (bool) preg_match( '/\bheight\s*=/i', $attrs );
                        if ( ! $has_w || ! $has_h ) {
                            $clean_src = (string) strtok( $orig_src, '?' );
                            $disk_path = '';
                            if ( '' !== $base_url && '' !== $base_dir && str_starts_with( $clean_src, $base_url . '/' ) ) {
                                $disk_path = $base_dir . substr( $clean_src, strlen( $base_url ) );
                            } elseif ( '' !== $home_url && str_starts_with( $clean_src, $home_url . '/' ) ) {
                                $disk_path = $abs_dir . substr( $clean_src, strlen( $home_url ) );
                            }
                            if ( '' !== $disk_path && file_exists( $disk_path ) && is_file( $disk_path ) ) {
                                if ( ! isset( $dim_cache[ $disk_path ] ) ) {
                                    $sz = @getimagesize( $disk_path );
                                    $dim_cache[ $disk_path ] = ( is_array( $sz ) && ! empty( $sz[0] ) && ! empty( $sz[1] ) )
                                        ? array( (int) $sz[0], (int) $sz[1] )
                                        : null;
                                }
                                if ( is_array( $dim_cache[ $disk_path ] ) ) {
                                    if ( ! $has_w ) {
                                        $attrs .= ' width="' . $dim_cache[ $disk_path ][0] . '"';
                                    }
                                    if ( ! $has_h ) {
                                        $attrs .= ' height="' . $dim_cache[ $disk_path ][1] . '"';
                                    }
                                }
                            }
                        }
                    }

                    if ( $lcp_prio && 1 === $img_index ) {
                        if ( stripos( $attrs, 'fetchpriority=' ) === false ) {
                            $attrs .= ' fetchpriority="high"';
                        }
                    } elseif ( $lazy_img ) {
                        if ( stripos( $attrs, 'loading=' ) === false ) {
                            $attrs .= ' loading="lazy"';
                        }
                        if ( stripos( $attrs, 'decoding=' ) === false ) {
                            $attrs .= ' decoding="async"';
                        }
                    }

                    return '<img' . $attrs . '>';
                },
                $html
            ) ?? $html;
        }

        if ( $lazy_iframe ) {
            $html = preg_replace_callback(
                '/<iframe\b([^>]*)>/i',
                static function ( array $m ): string {
                    $attrs = $m[1];
                    if ( stripos( $attrs, 'loading=' ) === false ) {
                        $attrs .= ' loading="lazy"';
                    }
                    return '<iframe' . $attrs . '>';
                },
                $html
            ) ?? $html;
        }

        return $html;
    }

    /**
     * @return array<string,mixed>
     */
    public static function get_stats(): array {
        global $wpdb;
        $total_images = 0;
        $optimized    = 0;
        $saved_bytes  = 0;

        if ( $wpdb ) {
            $total_images = (int) $wpdb->get_var(
                "SELECT COUNT(*) FROM {$wpdb->posts}
                 WHERE post_type = 'attachment' AND post_mime_type IN ('image/jpeg','image/png')"
            );
            $optimized = (int) $wpdb->get_var(
                "SELECT COUNT(*) FROM {$wpdb->postmeta} WHERE meta_key = '_hs_lscache_webp' AND meta_value = '1'"
            );
            $saved_bytes = (int) $wpdb->get_var(
                "SELECT COALESCE(SUM(CAST(meta_value AS UNSIGNED)),0) FROM {$wpdb->postmeta} WHERE meta_key = '_hs_lscache_saved_bytes'"
            );
        }

        return array(
            'supports_webp' => self::supports_webp(),
            'total_images'  => $total_images,
            'optimized'     => $optimized,
            'pending'       => max( 0, $total_images - $optimized ),
            'saved_kb'      => round( $saved_bytes / 1024, 1 ),
        );
    }

    /**
     * @return array<string,mixed>
     */
    public static function optimize_batch( int $limit = 10 ): array {
        global $wpdb;
        if ( ! $wpdb ) {
            return array( 'processed' => 0, 'saved_bytes' => 0 );
        }
        $ids = $wpdb->get_col(
            $wpdb->prepare(
                "SELECT p.ID FROM {$wpdb->posts} p
                 LEFT JOIN {$wpdb->postmeta} pm ON pm.post_id = p.ID AND pm.meta_key = '_hs_lscache_webp'
                 WHERE p.post_type = 'attachment'
                   AND p.post_mime_type IN ('image/jpeg','image/png')
                   AND pm.meta_id IS NULL
                 ORDER BY p.ID DESC
                 LIMIT %d",
                $limit
            )
        );
        $processed   = 0;
        $saved_bytes = 0;
        foreach ( $ids as $aid ) {
            $res = self::optimize_attachment( (int) $aid );
            if ( ! empty( $res['ok'] ) ) {
                $processed++;
                $saved_bytes += (int) ( $res['saved_bytes'] ?? 0 );
            } else {
                update_post_meta( (int) $aid, '_hs_lscache_webp', 1 );
            }
        }
        if ( $processed > 0 ) {
            Logger::add( 'IMG', "WebP batch optimized {$processed} images (" . round( $saved_bytes / 1024, 1 ) . ' KB saved).' );
        }
        return array( 'processed' => $processed, 'saved_bytes' => $saved_bytes );
    }
}
