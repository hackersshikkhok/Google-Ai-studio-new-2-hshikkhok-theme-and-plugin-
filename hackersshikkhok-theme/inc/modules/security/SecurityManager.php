<?php
declare(strict_types=1);

namespace HackersShikkhok\Theme\Modules\Security;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class SecurityManager {

    private const HTACCESS_MARKER = 'HackersShikkhok Hardening';

    public static function register(): void {
        add_filter( 'upload_mimes', array( self::class, 'restrict_executable_mimes' ) );
        add_action( 'send_headers', array( self::class, 'emit_security_headers' ), 5 );
        add_action( 'template_redirect', array( self::class, 'block_sensitive_file_requests' ), 0 );
    }

    public static function restrict_executable_mimes( array $mimes ): array {
        unset( $mimes['exe'], $mimes['sh'], $mimes['bat'], $mimes['phar'] );
        return $mimes;
    }

    public static function emit_security_headers(): void {
        if ( is_admin() || headers_sent() ) {
            return;
        }
        header( 'X-Content-Type-Options: nosniff' );
        header( 'Referrer-Policy: strict-origin-when-cross-origin' );
        header( 'X-Frame-Options: SAMEORIGIN' );
        header( 'X-XSS-Protection: 1; mode=block' );
    }

    /**
     * Immediately terminate and de-index accidental crawls against sensitive logs, backups, or php-ai-client listings.
     */
    public static function block_sensitive_file_requests(): void {
        if ( is_admin() || wp_doing_ajax() || wp_doing_cron() ) {
            return;
        }
        $raw_uri = isset( $_SERVER['REQUEST_URI'] ) ? sanitize_text_field( wp_unslash( (string) $_SERVER['REQUEST_URI'] ) ) : '';
        $path    = strtolower( (string) wp_parse_url( $raw_uri, PHP_URL_PATH ) );
        if ( '' === $path ) {
            return;
        }

        $is_sensitive = str_contains( $path, '/wp-includes/php-ai-client' )
            || preg_match( '#(?:^|/)error_log(?:\.txt)?$#i', $path )
            || preg_match( '#\.(?:sql|bak|env|ini|dist|sh|log)$#i', $path )
            || preg_match( '#^/wp-config#i', $path );

        if ( $is_sensitive ) {
            status_header( 410 );
            nocache_headers();
            if ( ! headers_sent() ) {
                header( 'X-Robots-Tag: noindex, noarchive, nosnippet' );
                header( 'Content-Type: text/plain; charset=utf-8' );
            }
            echo '410 Gone — Resource permanently removed.';
            exit;
        }
    }

    /**
     * Authoritative LiteSpeed / Apache `.htaccess` hardening rules.
     *
     * @return array<int,string>
     */
    public static function get_htaccess_hardening_lines(): array {
        return array(
            '# Disable directory browsing across LiteSpeed / Apache (prevents Index of /wp-includes/... leaks)',
            'Options -Indexes',
            '',
            '# Block public web access to error logs, backups, SQL dumps, and environment files',
            '<FilesMatch "(?i)(^error_log$|\.(log|sql|bak|env|ini|dist|sh)$)">',
            '    Require all denied',
            '</FilesMatch>',
            '',
            '<IfModule mod_rewrite.c>',
            'RewriteEngine On',
            '# Permanently return 410 Gone for leaked WordPress php-ai-client directory/file URLs',
            'RewriteRule ^wp-includes/php-ai-client(/.*)?$ - [G,L]',
            '</IfModule>',
        );
    }

    /**
     * Return formatted `.htaccess` snippet for manual copy/paste or inspection.
     */
    public static function get_htaccess_hardening_snippet(): string {
        return "# BEGIN " . self::HTACCESS_MARKER . "\n"
            . implode( "\n", self::get_htaccess_hardening_lines() )
            . "\n# END " . self::HTACCESS_MARKER;
    }

    /**
     * Safely back up root `.htaccess` and inject hardening rules via WP `insert_with_markers()`.
     *
     * @return array{success:bool,message:string,backup:string}
     */
    public static function apply_htaccess_hardening(): array {
        $htaccess_path = ABSPATH . '.htaccess';
        if ( ! file_exists( $htaccess_path ) ) {
            return array(
                'success' => false,
                'message' => '.htaccess file not found at WordPress root. Copy the hardening snippet manually.',
                'backup'  => '',
            );
        }
        if ( ! is_writable( $htaccess_path ) ) {
            return array(
                'success' => false,
                'message' => '.htaccess is not writable by PHP. Copy and paste the snippet manually via Hostinger/cPanel File Manager.',
                'backup'  => '',
            );
        }

        // Create timestamped backup in wp-content/uploads/hs-backups/
        $upload_dir  = wp_upload_dir();
        $backup_dir  = trailingslashit( (string) ( $upload_dir['basedir'] ?? WP_CONTENT_DIR . '/uploads' ) ) . 'hs-backups';
        $backup_file = '';
        if ( wp_mkdir_p( $backup_dir ) ) {
            $backup_file = trailingslashit( $backup_dir ) . 'htaccess-backup-' . gmdate( 'Ymd-His' ) . '.txt';
            $raw_curr    = @file_get_contents( $htaccess_path );
            if ( false !== $raw_curr ) {
                @file_put_contents( $backup_file, $raw_curr );
            }
        }

        if ( ! function_exists( 'insert_with_markers' ) ) {
            require_once ABSPATH . 'wp-admin/includes/misc.php';
        }
        $written = insert_with_markers( $htaccess_path, self::HTACCESS_MARKER, self::get_htaccess_hardening_lines() );
        if ( ! $written ) {
            return array(
                'success' => false,
                'message' => 'Failed to write hardening markers to .htaccess. Backup saved safely.',
                'backup'  => $backup_file,
            );
        }

        return array(
            'success' => true,
            'message' => 'LiteSpeed/.htaccess hardening applied (Options -Indexes, error_log deny, 410 php-ai-client).',
            'backup'  => $backup_file,
        );
    }
}

