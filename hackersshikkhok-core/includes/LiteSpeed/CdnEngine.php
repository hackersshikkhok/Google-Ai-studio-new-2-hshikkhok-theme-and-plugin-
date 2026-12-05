<?php
/**
 * CDN URL Rewriter & Native Cloudflare Zone Purge Client.
 *
 * @package HackersShikkhok\Core\LiteSpeed
 */

declare(strict_types=1);

namespace HackersShikkhok\Core\LiteSpeed;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class CdnEngine {

    public static function rewrite_html( string $html ): string {
        if ( ! (bool) Options::get( 'cdn_enabled', false ) ) {
            return $html;
        }
        $cdn_url = rtrim( (string) Options::get( 'cdn_url', '' ), '/' );
        if ( '' === $cdn_url ) {
            return $html;
        }

        $orig_urls = Options::get_lines( 'cdn_orig_urls' );
        if ( empty( $orig_urls ) ) {
            $orig_urls = array( rtrim( home_url(), '/' ) );
        }

        $inc_dirs = Options::get_lines( 'cdn_inc_dirs' );
        $inc_exts = Options::get_lines( 'cdn_inc_exts' );
        $excludes = Options::get_lines( 'cdn_exclude_paths' );

        if ( empty( $inc_dirs ) || empty( $inc_exts ) ) {
            return $html;
        }

        $dirs_pattern = implode( '|', array_map( static fn( string $d ): string => preg_quote( trim( $d, '/' ), '#' ), $inc_dirs ) );
        $exts_pattern = implode( '|', array_map( static fn( string $e ): string => preg_quote( ltrim( $e, '.' ), '#' ), $inc_exts ) );

        foreach ( $orig_urls as $orig ) {
            $orig = rtrim( $orig, '/' );
            if ( '' === $orig ) {
                continue;
            }
            $regex = '#' . preg_quote( $orig, '#' ) . '/((' . $dirs_pattern . ')/[^"\'\s\)]+\.(' . $exts_pattern . ')(?:\?[^"\'\s\)]*)?)#i';
            $html  = preg_replace_callback(
                $regex,
                static function ( array $m ) use ( $cdn_url, $excludes ): string {
                    $rel_path = $m[1];
                    foreach ( $excludes as $ex ) {
                        if ( '' !== $ex && str_contains( $rel_path, $ex ) ) {
                            return $m[0];
                        }
                    }
                    return $cdn_url . '/' . ltrim( $rel_path, '/' );
                },
                $html
            ) ?? $html;
        }

        return $html;
    }

    /**
     * Purge entire Cloudflare Zone via REST API v4.
     *
     * @return array<string,mixed>
     */
    public static function purge_cloudflare_all(): array {
        return self::cloudflare_request( array( 'purge_everything' => true ) );
    }

    /**
     * Purge specific URLs on Cloudflare.
     *
     * @param array<int,string> $urls
     * @return array<string,mixed>
     */
    public static function purge_cloudflare_urls( array $urls ): array {
        $clean = array_values( array_filter( array_map( 'esc_url_raw', $urls ) ) );
        if ( empty( $clean ) ) {
            return array( 'success' => false, 'message' => 'No valid URLs.' );
        }
        return self::cloudflare_request( array( 'files' => array_slice( $clean, 0, 30 ) ) );
    }

    /**
     * @param array<string,mixed> $body
     * @return array<string,mixed>
     */
    private static function cloudflare_request( array $body ): array {
        $zone_id = trim( (string) Options::get( 'cf_zone_id', '' ) );
        $api_key = trim( (string) Options::get( 'cf_api_key', '' ) );
        $email   = trim( (string) Options::get( 'cf_email', '' ) );

        if ( '' === $zone_id || '' === $api_key ) {
            return array( 'success' => false, 'message' => 'Cloudflare Zone ID or API Key/Token is not configured.' );
        }

        $headers = array( 'Content-Type' => 'application/json' );
        if ( '' !== $email ) {
            $headers['X-Auth-Email'] = $email;
            $headers['X-Auth-Key']   = $api_key;
        } else {
            $headers['Authorization'] = 'Bearer ' . $api_key;
        }

        $resp = wp_remote_post(
            'https://api.cloudflare.com/client/v4/zones/' . rawurlencode( $zone_id ) . '/purge_cache',
            array(
                'timeout' => 12,
                'headers' => $headers,
                'body'    => wp_json_encode( $body ),
            )
        );

        if ( is_wp_error( $resp ) ) {
            Logger::add( 'CDN', 'Cloudflare API error: ' . $resp->get_error_message() );
            return array( 'success' => false, 'message' => $resp->get_error_message() );
        }

        $code = (int) wp_remote_retrieve_response_code( $resp );
        $data = json_decode( (string) wp_remote_retrieve_body( $resp ), true );
        $ok   = $code >= 200 && $code < 300 && ! empty( $data['success'] );
        Logger::add( 'CDN', $ok ? 'Cloudflare cache purged successfully.' : 'Cloudflare purge rejected (HTTP ' . $code . ').' );

        return array(
            'success' => $ok,
            'message' => $ok ? 'Cloudflare cache purged!' : ( $data['errors'][0]['message'] ?? 'HTTP ' . $code ),
        );
    }
}
