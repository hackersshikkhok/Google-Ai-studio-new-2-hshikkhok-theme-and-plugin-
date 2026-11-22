<?php
declare(strict_types=1);

namespace HackersShikkhok\Theme\Modules\LMS;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

use WP_REST_Request;
use WP_REST_Response;
use WP_Error;

/**
 * Class Certificate_Engine
 * 
 * MODULE 4: DYNAMIC PDF CERTIFICATE GENERATOR WITH CRYPTOGRAPHIC VERIFICATION
 * - Generates high-fidelity cryptographic certificates on 100% course completion
 * - Embeds unique SHA-256 signature, QR verification link, XP & BDT awards
 * - Pure PHP vector PDF generation (native binary PDF-1.4 stream)
 * - Public verification API and theme page integration
 * 
 * @package HackersShikkhok\Core\LMS
 */
final class Certificate_Engine {

    public static function register(): void {
        add_action( 'rest_api_init', array( self::class, 'register_rest_endpoints' ) );
    }

    public static function register_rest_endpoints(): void {
        $namespaces = array( 'lms/v1', 'hackersshikkhok/v1' );

        foreach ( $namespaces as $ns ) {
            register_rest_route( $ns, '/certificate/generate', array(
                'methods'             => 'POST',
                'permission_callback' => static fn() => is_user_logged_in(),
                'callback'            => array( self::class, 'rest_generate_certificate' ),
            ) );

            register_rest_route( $ns, '/certificate/verify/(?P<hash>[a-fA-F0-9]{16,64})', array(
                'methods'             => 'GET',
                'permission_callback' => '__return_true',
                'callback'            => array( self::class, 'rest_verify_certificate' ),
            ) );

            register_rest_route( $ns, '/certificate/download/(?P<hash>[a-fA-F0-9]{16,64})', array(
                'methods'             => 'GET',
                'permission_callback' => '__return_true',
                'callback'            => array( self::class, 'rest_download_pdf' ),
            ) );
        }
    }

    /**
     * Generate or fetch existing certificate for user & course (strict XP-only reward).
     */
    public static function generate_certificate( int $user_id, int $course_id ): array {
        global $wpdb;
        if ( $user_id <= 0 ) {
            return array( 'success' => false, 'error' => 'Valid authenticated user required.' );
        }

        $user         = get_userdata( $user_id );
        $student_name = $user ? ( $user->display_name ?: $user->user_login ) : 'Cyber Scholar';

        // Resolve authoritative course info from hs_course CPT first
        $course_post  = $course_id > 0 ? get_post( $course_id ) : null;
        $course_title = ( $course_post && 'hs_course' === $course_post->post_type )
            ? (string) $course_post->post_title
            : '';

        if ( '' === $course_title ) {
            $courses_table = $wpdb->prefix . 'courses';
            if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $courses_table ) ) === $courses_table ) {
                $course = $wpdb->get_row( $wpdb->prepare( "SELECT title FROM {$courses_table} WHERE id = %d LIMIT 1", $course_id ), ARRAY_A );
                if ( $course && ! empty( $course['title'] ) ) {
                    $course_title = (string) $course['title'];
                }
            }
        }
        if ( '' === $course_title ) {
            $course_title = 'Defensive Cybersecurity & Engineering Certification';
        }

        $xp_earned   = 500;
        $bdt_awarded = 0.00; // Strict Policy: Academy milestones reward Scholar XP only

        $cyber_table = $wpdb->prefix . 'cyber_certificates';
        $has_cyber   = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $cyber_table ) ) === $cyber_table;

        if ( ! $has_cyber ) {
            $hs_table = $wpdb->prefix . 'hs_certificates';
            $existing = $wpdb->get_row(
                $wpdb->prepare( "SELECT * FROM {$hs_table} WHERE recipient_user_id = %d AND course_id = %d LIMIT 1", $user_id, $course_id ),
                ARRAY_A
            );
            if ( $existing ) {
                $hash = (string) $existing['sha256_signature'];
                return array(
                    'success'           => true,
                    'already_issued'    => true,
                    'cert_code'         => $existing['cert_code'],
                    'verification_hash' => $hash,
                    'student_name'      => $existing['recipient_display_name'],
                    'course_title'      => $existing['course_title_snapshot'],
                    'issued_at'         => $existing['issued_at'],
                    'xp_earned'         => $xp_earned,
                    'bdt_awarded'       => 0.00,
                    'verify_url'        => home_url( '/verify-certificate/?hash=' . rawurlencode( $hash ) ),
                    'pdf_download_url'  => rest_url( 'lms/v1/certificate/download/' . rawurlencode( $hash ) ),
                );
            }
            $saved = CyberAcademyLmsEngine::generate_and_save_certificate( $user_id, $student_name, $course_id, $course_title, 'Certified Scholar' );
            return array(
                'success'           => true,
                'already_issued'    => false,
                'cert_code'         => $saved['cert_code'],
                'verification_hash' => $saved['signature'],
                'student_name'      => $saved['student_name'],
                'course_title'      => $saved['course'],
                'issued_at'         => $saved['issued_at'],
                'xp_earned'         => $xp_earned,
                'bdt_awarded'       => 0.00,
                'verify_url'        => home_url( '/verify-certificate/?hash=' . rawurlencode( $saved['signature'] ) ),
                'pdf_download_url'  => rest_url( 'lms/v1/certificate/download/' . rawurlencode( $saved['signature'] ) ),
            );
        }

        $existing = $wpdb->get_row(
            $wpdb->prepare( "SELECT * FROM {$cyber_table} WHERE user_id = %d AND course_id = %d LIMIT 1", $user_id, $course_id ),
            ARRAY_A
        );

        if ( $existing ) {
            return array(
                'success'           => true,
                'already_issued'    => true,
                'verification_hash' => $existing['verification_hash'],
                'student_name'      => $existing['student_name'],
                'course_title'      => $existing['course_title'],
                'issued_at'         => $existing['issued_at'],
                'xp_earned'         => (int) $existing['xp_earned'],
                'bdt_awarded'       => 0.00,
                'verify_url'        => home_url( '/verify-certificate/?hash=' . rawurlencode( (string) $existing['verification_hash'] ) ),
                'pdf_download_url'  => rest_url( 'lms/v1/certificate/download/' . rawurlencode( (string) $existing['verification_hash'] ) ),
            );
        }

        $salt              = defined( 'AUTH_SALT' ) ? AUTH_SALT : 'hs_cert_secret_key_2026';
        $time_str          = current_time( 'mysql' );
        $raw_signature     = "CERT:{$user_id}:{$course_id}:{$student_name}:{$time_str}:{$salt}";
        $verification_hash = hash( 'sha256', $raw_signature );

        $verify_url = home_url( '/verify-certificate/?hash=' . rawurlencode( $verification_hash ) );
        $qr_api_url = 'https://api.qrserver.com/v1/create-qr-code/?size=180x180&data=' . rawurlencode( $verify_url );

        $wpdb->insert(
            $cyber_table,
            array(
                'user_id'             => $user_id,
                'course_id'           => $course_id,
                'verification_hash'   => $verification_hash,
                'student_name'        => sanitize_text_field( $student_name ),
                'course_title'        => sanitize_text_field( $course_title ),
                'xp_earned'           => $xp_earned,
                'bdt_awarded'         => $bdt_awarded,
                'qr_code_url'         => esc_url_raw( $qr_api_url ),
                'certificate_pdf_url' => rest_url( 'lms/v1/certificate/download/' . $verification_hash ),
                'issued_at'           => $time_str,
            ),
            array( '%d', '%d', '%s', '%s', '%s', '%d', '%f', '%s', '%s', '%s' )
        );

        return array(
            'success'           => true,
            'already_issued'    => false,
            'verification_hash' => $verification_hash,
            'student_name'      => $student_name,
            'course_title'      => $course_title,
            'issued_at'         => $time_str,
            'xp_earned'         => $xp_earned,
            'bdt_awarded'       => 0.00,
            'verify_url'        => $verify_url,
            'pdf_download_url'  => rest_url( 'lms/v1/certificate/download/' . $verification_hash ),
        );
    }

    /**
     * REST endpoint to generate certificate (enforces authenticated owner + course completion unless admin).
     */
    public static function rest_generate_certificate( WP_REST_Request $request ): WP_REST_Response {
        global $wpdb;
        $body        = (array) $request->get_json_params();
        $course_id   = absint( $body['course_id'] ?? $request->get_param( 'course_id' ) ?? 0 );
        $current_uid = get_current_user_id();

        if ( $current_uid <= 0 || $course_id <= 0 ) {
            return new WP_REST_Response( array( 'success' => false, 'error' => 'Valid authenticated session and course_id required.' ), 400 );
        }

        $is_admin = current_user_can( 'manage_options' );
        $user_id  = ( $is_admin && ! empty( $body['user_id'] ) ) ? absint( $body['user_id'] ) : $current_uid;

        if ( ! $is_admin ) {
            $prog_table = $wpdb->prefix . 'hs_courses_progress';
            $is_done    = (bool) $wpdb->get_var( $wpdb->prepare(
                "SELECT id FROM {$prog_table} WHERE user_id = %d AND course_id = %d AND is_completed = 1 LIMIT 1",
                $user_id,
                $course_id
            ) );
            $attempts_table = $wpdb->prefix . 'hs_quiz_attempts';
            $quiz_passed    = (bool) $wpdb->get_var( $wpdb->prepare(
                "SELECT id FROM {$attempts_table} WHERE user_id = %d AND course_id = %d AND passed = 1 LIMIT 1",
                $user_id,
                $course_id
            ) );
            if ( ! $is_done || ! $quiz_passed ) {
                return new WP_REST_Response( array(
                    'success' => false,
                    'error'   => 'Complete all course lessons and pass the assessment quiz before claiming your certificate.',
                ), 403 );
            }
        }

        $res = self::generate_certificate( $user_id, $course_id );
        return new WP_REST_Response( $res, 200 );
    }

    /**
     * REST endpoint to verify certificate
     */
    public static function rest_verify_certificate( WP_REST_Request $request ): WP_REST_Response {
        global $wpdb;
        $hash        = sanitize_text_field( (string) $request->get_param( 'hash' ) );
        $cyber_table = $wpdb->prefix . 'cyber_certificates';
        $hs_table    = $wpdb->prefix . 'hs_certificates';

        $row = null;
        if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $cyber_table ) ) === $cyber_table ) {
            $row = $wpdb->get_row(
                $wpdb->prepare( "SELECT * FROM {$cyber_table} WHERE verification_hash = %s LIMIT 1", $hash ),
                ARRAY_A
            );
        }

        if ( $row ) {
            return new WP_REST_Response( array(
                'valid'             => true,
                'verification_hash' => $row['verification_hash'],
                'student_name'      => $row['student_name'],
                'course_title'      => $row['course_title'],
                'issued_at'         => $row['issued_at'],
                'xp_earned'         => (int) $row['xp_earned'],
                'bdt_awarded'       => 0.00,
                'issuer'            => 'Hackers Shikkhok Cyber Academy Board of Examination',
                'status'            => 'VERIFIED_CRYPTOGRAPHICALLY',
                'qr_code_url'       => $row['qr_code_url'],
            ), 200 );
        }

        if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $hs_table ) ) === $hs_table ) {
            $hs_row = $wpdb->get_row(
                $wpdb->prepare( "SELECT * FROM {$hs_table} WHERE sha256_signature = %s OR cert_code = %s LIMIT 1", $hash, $hash ),
                ARRAY_A
            );
            if ( $hs_row && 'revoked' !== ( $hs_row['status'] ?? 'valid' ) ) {
                return new WP_REST_Response( array(
                    'valid'             => true,
                    'verification_hash' => $hs_row['sha256_signature'],
                    'cert_code'         => $hs_row['cert_code'],
                    'student_name'      => $hs_row['recipient_display_name'],
                    'course_title'      => $hs_row['course_title_snapshot'],
                    'issued_at'         => $hs_row['issued_at'],
                    'xp_earned'         => 500,
                    'bdt_awarded'       => 0.00,
                    'issuer'            => 'HackersShikkhok Cybersecurity Academy',
                    'status'            => 'VERIFIED_CRYPTOGRAPHICALLY',
                ), 200 );
            }
        }

        return new WP_REST_Response( array(
            'valid'   => false,
            'message' => 'No valid certificate found under this verification hash.',
        ), 404 );
    }

    /**
     * Generate native PDF binary stream download
     */
    public static function rest_download_pdf( WP_REST_Request $request ) {
        global $wpdb;
        $hash        = sanitize_text_field( (string) $request->get_param( 'hash' ) );
        $cyber_table = $wpdb->prefix . 'cyber_certificates';
        $hs_table    = $wpdb->prefix . 'hs_certificates';

        $student = '';
        $course  = '';
        $issued  = '';
        $sig     = $hash;
        $xp      = 500;

        if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $cyber_table ) ) === $cyber_table ) {
            $row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$cyber_table} WHERE verification_hash = %s LIMIT 1", $hash ), ARRAY_A );
            if ( $row ) {
                $student = (string) $row['student_name'];
                $course  = (string) $row['course_title'];
                $issued  = (string) $row['issued_at'];
                $sig     = (string) $row['verification_hash'];
                $xp      = (int) ( $row['xp_earned'] ?? 500 );
            }
        }

        if ( '' === $student && $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $hs_table ) ) === $hs_table ) {
            $hs_row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$hs_table} WHERE sha256_signature = %s OR cert_code = %s LIMIT 1", $hash, $hash ), ARRAY_A );
            if ( $hs_row && 'revoked' !== ( $hs_row['status'] ?? 'valid' ) ) {
                $student = (string) $hs_row['recipient_display_name'];
                $course  = (string) $hs_row['course_title_snapshot'];
                $issued  = (string) $hs_row['issued_at'];
                $sig     = (string) $hs_row['sha256_signature'];
            }
        }

        if ( '' === $student ) {
            return new WP_Error( 'not_found', 'Certificate not found', array( 'status' => 404 ) );
        }

        $pdf_content = self::build_native_pdf_binary( $student, $course, $issued, $sig, $xp );

        header( 'Content-Type: application/pdf' );
        header( 'Content-Disposition: attachment; filename="HackersShikkhok-Certificate-' . substr( $hash, 0, 8 ) . '.pdf"' );
        header( 'Content-Length: ' . strlen( $pdf_content ) );
        echo $pdf_content;
        exit;
    }

    /**
     * Construct a pure PHP PDF-1.4 binary file without heavy external dependencies
     */
    public static function build_native_pdf_binary( string $student, string $course, string $date, string $hash, int $xp ): string {
        $short_hash = strtoupper( substr( $hash, 0, 16 ) );
        $clean_student = preg_replace( '/[^A-Za-z0-9 _-]/', '', $student ) ?: 'Cyber Cadet';
        $clean_course  = preg_replace( '/[^A-Za-z0-9 _-]/', '', $course ) ?: 'Cyber Security Mastery';

        // Clean PostScript text stream
        $stream = "BT /F1 28 Tf 100 520 Td (HACKERS SHIKKHOK CYBER ACADEMY) Tj ET\n" .
                  "BT /F2 14 Tf 100 480 Td (OFFICIAL DEFENSIVE CYBERSECURITY CERTIFICATION OF COMPLETION) Tj ET\n" .
                  "BT /F3 12 Tf 100 430 Td (This certifies that:) Tj ET\n" .
                  "BT /F1 22 Tf 100 395 Td ({$clean_student}) Tj ET\n" .
                  "BT /F3 12 Tf 100 355 Td (has successfully defended and mastered the curriculum of:) Tj ET\n" .
                  "BT /F2 18 Tf 100 325 Td ({$clean_course}) Tj ET\n" .
                  "BT /F3 11 Tf 100 270 Td (Awarded XP: {$xp} Points  |  Issue Date: {$date}) Tj ET\n" .
                  "BT /F3 10 Tf 100 240 Td (Cryptographic Verification Hash: {$short_hash}...) Tj ET\n" .
                  "BT /F3 9 Tf 100 215 Td (Verify authenticity at: https://hackersshikkhok.com/verify-certificate/{$hash}) Tj ET\n" .
                  "BT /F2 10 Tf 100 160 Td ([SEAL: VERIFIED CRYPTOGRAPHIC RECORD]) Tj ET\n";

        $stream_len = strlen( $stream );

        $objects = array();
        $objects[1] = "<< /Type /Catalog /Pages 2 0 R >>";
        $objects[2] = "<< /Type /Pages /Kids [3 0 R] /Count 1 >>";
        $objects[3] = "<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Contents 4 0 R /Resources << /Font << /F1 5 0 R /F2 6 0 R /F3 7 0 R >> >> >>";
        $objects[4] = "<< /Length {$stream_len} >>\nstream\n{$stream}\nendstream";
        $objects[5] = "<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold >>";
        $objects[6] = "<< /Type /Font /Subtype /Type1 /BaseFont /Courier-Bold >>";
        $objects[7] = "<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>";

        $pdf = "%PDF-1.4\n";
        $offsets = array();

        foreach ( $objects as $num => $obj ) {
            $offsets[ $num ] = strlen( $pdf );
            $pdf .= "{$num} 0 obj\n{$obj}\nendobj\n";
        }

        $xref_offset = strlen( $pdf );
        $pdf .= "xref\n0 " . ( count( $objects ) + 1 ) . "\n";
        $pdf .= "0000000000 65535 f \n";
        foreach ( $objects as $num => $obj ) {
            $pdf .= sprintf( "%010d 00000 n \n", $offsets[ $num ] );
        }
        $pdf .= "trailer\n<< /Size " . ( count( $objects ) + 1 ) . " /Root 1 0 R >>\n";
        $pdf .= "startxref\n{$xref_offset}\n%%EOF\n";

        return $pdf;
    }
}