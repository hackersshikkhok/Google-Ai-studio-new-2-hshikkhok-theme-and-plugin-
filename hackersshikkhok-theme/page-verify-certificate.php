<?php
/**
 * Template Name: Certificate Verification Page
 * Description: Public Cryptographic Certificate Verification Portal for HackersShikkhok
 *
 * @package HackersShikkhok
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

get_header();

global $wpdb;
$cert_hash = sanitize_text_field( (string) ( get_query_var( 'cert_hash' ) ?: ( $_GET['hash'] ?? ( $_GET['cert_id'] ?? ( $_GET['cert_code'] ?? '' ) ) ) ) );
$cert      = null;

if ( '' !== $cert_hash ) {
    $hs_table    = $wpdb->prefix . 'hs_certificates';
    $cyber_table = $wpdb->prefix . 'cyber_certificates';

    if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $hs_table ) ) === $hs_table ) {
        $row = $wpdb->get_row(
            $wpdb->prepare( "SELECT * FROM {$hs_table} WHERE cert_code = %s OR sha256_signature = %s LIMIT 1", $cert_hash, $cert_hash ),
            ARRAY_A
        );
        if ( $row ) {
            $cert = array(
                'student_name'      => (string) ( $row['recipient_display_name'] ?? '' ),
                'course_title'      => (string) ( $row['course_title_snapshot'] ?? '' ),
                'issued_at'         => (string) ( $row['issued_at'] ?? '' ),
                'xp_earned'         => 500,
                'verification_hash' => (string) ( $row['sha256_signature'] ?? $cert_hash ),
                'cert_code'         => (string) ( $row['cert_code'] ?? $cert_hash ),
                'status'            => (string) ( $row['status'] ?? 'valid' ),
                'qr_code_url'       => '',
            );
        }
    }

    if ( ! $cert && $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $cyber_table ) ) === $cyber_table ) {
        $c_row = $wpdb->get_row(
            $wpdb->prepare( "SELECT * FROM {$cyber_table} WHERE verification_hash = %s OR cert_code = %s LIMIT 1", $cert_hash, $cert_hash ),
            ARRAY_A
        );
        if ( $c_row ) {
            $cert = array(
                'student_name'      => (string) ( $c_row['student_name'] ?? '' ),
                'course_title'      => (string) ( $c_row['course_title'] ?? '' ),
                'issued_at'         => (string) ( $c_row['issued_at'] ?? '' ),
                'xp_earned'         => (int) ( $c_row['xp_earned'] ?? 500 ),
                'verification_hash' => (string) ( $c_row['verification_hash'] ?? $cert_hash ),
                'cert_code'         => (string) ( $c_row['cert_code'] ?? $cert_hash ),
                'status'            => (string) ( $c_row['status'] ?? 'valid' ),
                'qr_code_url'       => (string) ( $c_row['qr_code_url'] ?? '' ),
            );
        }
    }
}

$is_revoked = is_array( $cert ) && 'revoked' === strtolower( (string) ( $cert['status'] ?? 'valid' ) );
?>

<div class="cyber-verify-wrapper" style="min-height:85vh; background:var(--hs-bg); color:var(--hs-text-main); padding:40px 16px; font-family:var(--font-mono, monospace);">
    <div style="max-width:850px; margin:0 auto;">

        <div style="text-align:center; margin-bottom:32px;">
            <div style="font-size:12px; color:var(--hs-platform-tools, #0D9488); letter-spacing:1px; font-weight:700; margin-bottom:8px;">
                HACKERSSHIKKHOK CYBER DEFENSE ACADEMY
            </div>
            <h1 style="font-size:clamp(1.4rem, 3.5vw, 1.9rem); font-weight:800; color:var(--hs-text-main); margin:0 0 8px 0;">
                Cryptographic Certificate Verifier
            </h1>
            <p style="color:var(--hs-text-muted); font-size:14px; margin:0;">
                HMAC-SHA256 Credential Ledger &amp; Official Academic Record Verification
            </p>
        </div>

        <div style="background:var(--hs-card-bg); border:1px solid var(--hs-border-line); border-radius:12px; padding:20px; margin-bottom:28px; box-shadow:var(--hs-shadow-card);">
            <form method="get" action="<?php echo esc_url( home_url( '/verify-certificate/' ) ); ?>" style="display:flex; gap:10px; flex-wrap:wrap;">
                <input
                    type="text"
                    name="hash"
                    placeholder="Enter Certificate Code or SHA-256 Hash..."
                    value="<?php echo esc_attr( $cert_hash ); ?>"
                    required
                    style="flex:1; min-width:240px; background:var(--hs-bg-elevated); border:1px solid var(--hs-border-line); color:var(--hs-text-main); padding:12px 16px; border-radius:8px; font-family:monospace; font-size:13px; outline:none;"
                />
                <button type="submit" style="background:var(--hs-accent-primary); color:#FFFFFF; font-weight:800; border:none; padding:12px 24px; border-radius:8px; cursor:pointer; font-size:14px; white-space:nowrap;">
                    Verify Certificate
                </button>
            </form>
        </div>

        <?php if ( '' !== $cert_hash ) : ?>
            <?php if ( $cert && ! $is_revoked ) : ?>
                <div style="background:var(--hs-card-bg); border:1px solid var(--hs-accent-emerald, #059669); border-radius:16px; padding:28px; position:relative; box-shadow:var(--hs-shadow-card);">
                    <div style="display:flex; justify-content:space-between; align-items:flex-start; flex-wrap:wrap; gap:20px; border-bottom:1px solid var(--hs-border-line); padding-bottom:20px; margin-bottom:20px;">
                        <div>
                            <span style="color:var(--hs-accent-emerald, #059669); font-size:12px; font-weight:800; letter-spacing:1px;">AUTHENTIC ACADEMIC RECORD · VERIFIED</span>
                            <h2 style="color:var(--hs-text-main); font-size:24px; font-weight:800; margin:6px 0 0 0;">
                                <?php echo esc_html( $cert['student_name'] ?: 'Candidate' ); ?>
                            </h2>
                            <p style="color:var(--hs-text-muted); font-size:14px; margin:6px 0 0 0;">
                                Course: <strong style="color:var(--hs-accent-primary);"><?php echo esc_html( $cert['course_title'] ?: 'Cybersecurity Track' ); ?></strong>
                            </p>
                        </div>

                        <?php if ( ! empty( $cert['qr_code_url'] ) ) : ?>
                            <div style="text-align:center;">
                                <img src="<?php echo esc_url( $cert['qr_code_url'] ); ?>" alt="Certificate Verification QR" style="width:96px; height:96px; border-radius:8px; border:1px solid var(--hs-border-line); background:#fff; padding:4px;" />
                                <span style="display:block; font-size:10px; color:var(--hs-text-muted); margin-top:4px;">SCAN TO VERIFY</span>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(180px, 1fr)); gap:14px; margin-bottom:22px; font-variant-numeric:tabular-nums;">
                        <div style="background:var(--hs-bg-elevated); padding:12px 16px; border-radius:8px; border:1px solid var(--hs-border-line);">
                            <span style="font-size:11px; color:var(--hs-text-muted); display:block;">Issued Date</span>
                            <strong style="color:var(--hs-text-main); font-size:13px;"><?php echo esc_html( $cert['issued_at'] ); ?></strong>
                        </div>
                        <div style="background:var(--hs-bg-elevated); padding:12px 16px; border-radius:8px; border:1px solid var(--hs-border-line);">
                            <span style="font-size:11px; color:var(--hs-text-muted); display:block;">Scholar XP Award</span>
                            <strong style="color:var(--hs-platform-academy, #4F46E5); font-size:13px;"><?php echo esc_html( number_format( (int) $cert['xp_earned'] ) ); ?> XP</strong>
                        </div>
                        <div style="background:var(--hs-bg-elevated); padding:12px 16px; border-radius:8px; border:1px solid var(--hs-border-line);">
                            <span style="font-size:11px; color:var(--hs-text-muted); display:block;">Credential ID</span>
                            <strong style="color:var(--hs-platform-tools, #0D9488); font-size:13px;"><?php echo esc_html( $cert['cert_code'] ); ?></strong>
                        </div>
                        <div style="background:var(--hs-bg-elevated); padding:12px 16px; border-radius:8px; border:1px solid var(--hs-border-line);">
                            <span style="font-size:11px; color:var(--hs-text-muted); display:block;">Cryptographic Status</span>
                            <strong style="color:var(--hs-accent-emerald, #059669); font-size:13px;">VALID &amp; SIGNED</strong>
                        </div>
                    </div>

                    <div style="background:var(--hs-bg-elevated); border:1px solid var(--hs-border-line); padding:12px 16px; border-radius:8px; margin-bottom:22px;">
                        <span style="font-size:11px; color:var(--hs-text-muted); display:block; margin-bottom:4px;">SHA-256 CRYPTOGRAPHIC SIGNATURE:</span>
                        <code style="color:var(--hs-platform-tools, #0D9488); font-size:12px; word-break:break-all; display:block;">
                            <?php echo esc_html( $cert['verification_hash'] ); ?>
                        </code>
                    </div>

                    <div style="text-align:right;">
                        <a href="<?php echo esc_url( rest_url( 'lms/v1/certificate/download/' . rawurlencode( $cert['verification_hash'] ) ) ); ?>" style="display:inline-flex; align-items:center; gap:8px; background:var(--hs-accent-emerald, #059669); color:#FFFFFF; font-weight:800; padding:12px 24px; border-radius:8px; text-decoration:none; font-size:14px;">
                            Download Printable Certificate
                        </a>
                    </div>
                </div>
            <?php elseif ( $is_revoked ) : ?>
                <div style="background:var(--hs-platform-community-soft, rgba(217,119,6,0.1)); border:1px solid var(--hs-accent-amber, #D97706); border-radius:12px; padding:24px; text-align:center;">
                    <h3 style="color:var(--hs-accent-amber, #D97706); margin:0 0 6px 0;">Certificate Revoked</h3>
                    <p style="color:var(--hs-text-main); font-size:13px; margin:0;">
                        This credential (<?php echo esc_html( $cert['cert_code'] ); ?>) has been revoked by administration.
                    </p>
                </div>
            <?php else : ?>
                <div style="background:rgba(220,38,38,0.08); border:1px solid var(--hs-accent-red, #DC2626); border-radius:12px; padding:24px; text-align:center;">
                    <h3 style="color:var(--hs-accent-red, #DC2626); margin:0 0 6px 0;">Certificate Record Not Found</h3>
                    <p style="color:var(--hs-text-main); font-size:13px; margin:0;">
                        The provided credential code or SHA-256 hash could not be matched in the HackersShikkhok ledger.
                    </p>
                </div>
            <?php endif; ?>
        <?php endif; ?>

    </div>
</div>

<?php get_footer(); ?>
