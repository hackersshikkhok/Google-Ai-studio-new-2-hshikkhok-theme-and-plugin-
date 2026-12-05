<?php
/**
 * Native Branded HTML Email & Safe SMTP Transport Engine
 * Prevents PHPMailer `Call to undefined function mail()` fatals on hosts where PHP mail() is disabled,
 * and routes transactional WordPress emails via configured SMTP when enabled.
 * Sender fallback: admin@hackersshikkhok.com
 */

declare(strict_types=1);

namespace HackersShikkhok\Theme\Modules\Platform;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class NativeBrandedEmailEngine {
    public static function register(): void {
        // Always guard PHPMailer against disabled PHP mail() + wire SMTP when configured
        add_filter( 'pre_wp_mail', array( self::class, 'guard_missing_mail_transport' ), 10, 2 );
        add_action( 'phpmailer_init', array( self::class, 'configure_smtp_transport' ), 20 );

        // Apply branded sender & HTML content type only when enabled
        if ( function_exists( 'hs_is_module_enabled' ) ? hs_is_module_enabled( 'enable_branded_email' ) : true ) {
            add_filter( 'wp_mail_from', array( self::class, 'filter_mail_from' ) );
            add_filter( 'wp_mail_from_name', array( self::class, 'filter_mail_from_name' ) );
            add_filter( 'wp_mail_content_type', static fn(): string => 'text/html' );
        }
    }

    /**
     * Resolve sanitized SMTP config from unified theme settings.
     *
     * @return array<string,mixed>
     */
    public static function get_smtp_config(): array {
        $all = function_exists( 'hs_get_all_settings' ) ? hs_get_all_settings() : array();
        return array(
            'enabled'    => ! empty( $all['smtp_enabled'] ),
            'host'       => trim( (string) ( $all['smtp_host'] ?? '' ) ),
            'port'       => max( 1, min( 65535, (int) ( $all['smtp_port'] ?? 587 ) ) ),
            'encryption' => in_array( (string) ( $all['smtp_encryption'] ?? 'tls' ), array( 'tls', 'ssl', 'none' ), true )
                ? (string) ( $all['smtp_encryption'] ?? 'tls' )
                : 'tls',
            'username'   => trim( (string) ( $all['smtp_username'] ?? '' ) ),
            'password'   => (string) ( $all['smtp_password'] ?? '' ),
            'from_email' => sanitize_email( (string) ( $all['smtp_from_email'] ?? '' ) ) ?: 'admin@hackersshikkhok.com',
            'from_name'  => sanitize_text_field( (string) ( $all['smtp_from_name'] ?? '' ) ) ?: 'HackersShikkhok (HackersShikkhok.com)',
        );
    }

    public static function filter_mail_from( string $original ): string {
        $cfg = self::get_smtp_config();
        return is_email( $cfg['from_email'] ) ? $cfg['from_email'] : $original;
    }

    public static function filter_mail_from_name( string $original ): string {
        $cfg = self::get_smtp_config();
        return '' !== $cfg['from_name'] ? $cfg['from_name'] : $original;
    }

    /**
     * Prevent fatal `Call to undefined function PHPMailer\PHPMailer\mail()` when host disables mail() and SMTP is not active.
     *
     * @param null|bool $return
     * @param array<string,mixed> $atts
     * @return null|bool
     */
    public static function guard_missing_mail_transport( mixed $return, mixed $atts ): mixed {
        if ( null !== $return ) {
            return $return;
        }
        $cfg      = self::get_smtp_config();
        $has_smtp = $cfg['enabled'] && '' !== $cfg['host'];
        if ( ! $has_smtp && ! function_exists( 'mail' ) ) {
            if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
                error_log( '[HackersShikkhok Mailer] Skipped wp_mail(): PHP mail() is disabled on this server and SMTP is not configured.' );
            }
            return false;
        }
        return null;
    }

    /**
     * Configure PHPMailer to send via authenticated SMTP when enabled in Theme Settings -> Security & Email.
     */
    public static function configure_smtp_transport( mixed $phpmailer ): void {
        if ( ! is_object( $phpmailer ) ) {
            return;
        }
        $cfg = self::get_smtp_config();
        if ( ! $cfg['enabled'] || '' === $cfg['host'] ) {
            return;
        }

        if ( method_exists( $phpmailer, 'isSMTP' ) ) {
            $phpmailer->isSMTP();
        }
        $phpmailer->Host       = $cfg['host'];
        $phpmailer->Port       = (int) $cfg['port'];
        $phpmailer->SMTPSecure = ( 'none' === $cfg['encryption'] ) ? '' : $cfg['encryption'];
        $phpmailer->SMTPAutoTLS = ( 'none' !== $cfg['encryption'] );

        if ( '' !== $cfg['username'] ) {
            $phpmailer->SMTPAuth = true;
            $phpmailer->Username = $cfg['username'];
            $phpmailer->Password = $cfg['password'];
        } else {
            $phpmailer->SMTPAuth = false;
        }

        if ( is_email( $cfg['from_email'] ) && method_exists( $phpmailer, 'setFrom' ) ) {
            try {
                $phpmailer->setFrom( $cfg['from_email'], $cfg['from_name'], false );
            } catch ( \Throwable $e ) {
                // Keep WordPress default sender on exception
            }
        }
    }

    public static function build_branded_html_email( string $title, string $message_html, string $cta_label, string $cta_url ): string {
        $safe_title = esc_html( $title );
        $safe_body  = wp_kses_post( $message_html );
        $safe_label = esc_html( $cta_label );
        $safe_url   = esc_url( $cta_url );
        $year       = gmdate( 'Y' );

        return <<<HTML
<!doctype html>
<html lang="bn">
<body style="margin:0;padding:24px;background-color:#050811;color:#e2e8f0;font-family:'Hind Siliguri',system-ui,sans-serif;">
  <div style="max-width:600px;margin:0 auto;background-color:#0b1120;border:2px solid #00f5d4;border-radius:16px;overflow:hidden;">
    <div style="padding:20px 24px;background-color:#050811;border-bottom:1px solid #1e293b;">
      <strong style="color:#00f5d4;font-size:20px;">HackersShikkhok</strong>
      <span style="color:#94a3b8;font-size:12px;margin-left:8px;">HackersShikkhok.com · @HackersShikkhok</span>
    </div>
    <div style="padding:28px 24px;">
      <h1 style="margin:0 0 14px;color:#ffffff;font-size:22px;">{$safe_title}</h1>
      <div style="color:#cbd5e1;font-size:15px;line-height:1.7;margin-bottom:24px;">{$safe_body}</div>
      <a href="{$safe_url}" style="display:inline-block;padding:12px 24px;background-color:#00f5d4;color:#050811;font-weight:800;text-decoration:none;border-radius:10px;">{$safe_label}</a>
    </div>
    <div style="padding:16px 24px;background-color:#050811;border-top:1px solid #1e293b;font-size:12px;color:#64748b;">
      © {$year} HackersShikkhok (https://hackersshikkhok.com) · Sender: admin@hackersshikkhok.com · Privacy &amp; Terms
    </div>
  </div>
</body>
</html>
HTML;
    }
}