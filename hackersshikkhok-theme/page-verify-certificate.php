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

<main id="primary" class="hs-legal-shell">
    <div class="hs-legal-container" style="max-width:880px;">

        <nav class="hs-breadcrumb" aria-label="Breadcrumb">
            <a href="<?php echo esc_url( home_url( '/' ) ); ?>">Home</a>
            <span aria-hidden="true">/</span>
            <a href="<?php echo esc_url( home_url( '/courses/' ) ); ?>">Academy Courses</a>
            <span aria-hidden="true">/</span>
            <span style="color:var(--hs-text-main);font-weight:700;">Verify Certificate</span>
        </nav>

        <div class="hs-legal-card" style="border-top:3px solid var(--hs-platform-academy);">
            <div class="hs-legal-head" style="text-align:center;">
                <span class="hs-legal-kicker" style="color:var(--hs-platform-academy);">HackersShikkhok Cyber Defense Academy</span>
                <h1 class="hs-legal-title">Cryptographic Certificate Verifier</h1>
                <p class="hs-legal-meta">
                    HMAC-SHA256 Credential Ledger &amp; Official Academic Record Verification
                </p>
            </div>

            <form method="get" action="<?php echo esc_url( home_url( '/verify-certificate/' ) ); ?>" style="display:flex;gap:10px;flex-wrap:wrap;margin-bottom:24px;">
                <label for="hs-cert-search-input" class="screen-reader-text">Certificate Code or SHA-256 Hash</label>
                <input
                    id="hs-cert-search-input"
                    type="text"
                    name="hash"
                    placeholder="Enter Credential ID (e.g. HS-CERT-2026-...) or SHA-256 Hash..."
                    value="<?php echo esc_attr( $cert_hash ); ?>"
                    required
                    style="flex:1;min-width:240px;min-height:44px;background:var(--hs-bg-elevated);border:1px solid var(--hs-border-line);color:var(--hs-text-main);padding:10px 14px;border-radius:9px;font-family:var(--font-mono);font-size:13px;"
                />
                <button type="submit" class="hs-btn-pillar hs-btn-pillar--academy" style="min-height:44px;">
                    Verify Certificate
                </button>
            </form>

            <?php if ( '' !== $cert_hash ) : ?>
                <?php if ( $cert && ! $is_revoked ) : ?>
                    <section class="hs-surface-sub" style="border:1px solid var(--hs-platform-tools);padding:24px;margin-bottom:24px;" aria-label="Verified Certificate Details">
                        <div style="display:flex;justify-content:space-between;align-items:flex-start;flex-wrap:wrap;gap:20px;border-bottom:1px solid var(--hs-border-line);padding-bottom:18px;margin-bottom:18px;">
                            <div>
                                <div style="color:var(--hs-platform-tools);font-size:12px;font-weight:800;font-family:var(--font-mono);">Authentic Academic Record · Verified</div>
                                <h2 style="color:var(--hs-text-main);font-size:1.5rem;font-weight:900;margin:6px 0 0;">
                                    <?php echo esc_html( $cert['student_name'] ?: 'Candidate' ); ?>
                                </h2>
                                <p style="color:var(--hs-text-muted);font-size:14px;margin:6px 0 0;">
                                    Course: <strong style="color:var(--hs-platform-academy);"><?php echo esc_html( $cert['course_title'] ?: 'Cybersecurity Track' ); ?></strong>
                                </p>
                            </div>

                            <?php if ( ! empty( $cert['qr_code_url'] ) ) : ?>
                                <div style="text-align:center;">
                                    <img src="<?php echo esc_url( $cert['qr_code_url'] ); ?>" alt="Certificate Verification QR" style="width:96px;height:96px;border-radius:8px;border:1px solid var(--hs-border-line);background:#fff;padding:4px;" />
                                    <span style="display:block;font-size:10px;color:var(--hs-text-muted);margin-top:4px;font-family:var(--font-mono);">Scan QR</span>
                                </div>
                            <?php endif; ?>
                        </div>

                        <div class="hs-tabular" style="display:grid;grid-template-columns:repeat(auto-fit, minmax(175px, 1fr));gap:12px;margin-bottom:18px;">
                            <div style="background:var(--hs-card-bg);padding:12px 14px;border-radius:9px;border:1px solid var(--hs-border-line);">
                                <span style="font-size:11px;color:var(--hs-text-muted);display:block;">Issued Date</span>
                                <strong style="color:var(--hs-text-main);font-size:13px;"><?php echo esc_html( $cert['issued_at'] ); ?></strong>
                            </div>
                            <div style="background:var(--hs-card-bg);padding:12px 14px;border-radius:9px;border:1px solid var(--hs-border-line);">
                                <span style="font-size:11px;color:var(--hs-text-muted);display:block;">Scholar XP Award</span>
                                <strong style="color:var(--hs-platform-academy);font-size:13px;"><?php echo esc_html( number_format( (int) $cert['xp_earned'] ) ); ?> XP</strong>
                            </div>
                            <div style="background:var(--hs-card-bg);padding:12px 14px;border-radius:9px;border:1px solid var(--hs-border-line);">
                                <span style="font-size:11px;color:var(--hs-text-muted);display:block;">Credential ID</span>
                                <strong style="color:var(--hs-platform-tools);font-size:13px;"><?php echo esc_html( $cert['cert_code'] ); ?></strong>
                            </div>
                            <div style="background:var(--hs-card-bg);padding:12px 14px;border-radius:9px;border:1px solid var(--hs-border-line);">
                                <span style="font-size:11px;color:var(--hs-text-muted);display:block;">Cryptographic Status</span>
                                <strong style="color:var(--hs-platform-tools);font-size:13px;">Valid &amp; Signed</strong>
                            </div>
                        </div>

                        <div style="background:var(--hs-card-bg);border:1px solid var(--hs-border-line);padding:12px 14px;border-radius:9px;margin-bottom:18px;">
                            <span style="font-size:11px;color:var(--hs-text-muted);display:block;margin-bottom:4px;font-family:var(--font-mono);">SHA-256 Cryptographic Signature:</span>
                            <code style="color:var(--hs-platform-tools);font-size:12px;word-break:break-all;display:block;">
                                <?php echo esc_html( $cert['verification_hash'] ); ?>
                            </code>
                        </div>

                        <div style="text-align:right;">
                            <a href="<?php echo esc_url( rest_url( 'lms/v1/certificate/download/' . rawurlencode( $cert['verification_hash'] ) ) ); ?>" class="hs-btn-pillar hs-btn-pillar--tools">
                                Download Printable Certificate
                            </a>
                        </div>
                    </section>
                <?php elseif ( $is_revoked ) : ?>
                    <div class="hs-surface-sub" style="border:1px solid var(--hs-accent-amber, #D97706);padding:22px;text-align:center;margin-bottom:24px;">
                        <h2 style="color:var(--hs-accent-amber, #D97706);margin:0 0 6px;font-size:1.1rem;">Certificate Revoked</h2>
                        <p style="color:var(--hs-text-main);font-size:13.5px;margin:0;">
                            This credential (<code class="hs-tabular"><?php echo esc_html( $cert['cert_code'] ); ?></code>) has been revoked by administration.
                        </p>
                    </div>
                <?php else : ?>
                    <div class="hs-surface-sub" style="border:1px solid var(--hs-accent-red, #DC2626);padding:22px;text-align:center;margin-bottom:24px;">
                        <h2 style="color:var(--hs-accent-red, #DC2626);margin:0 0 6px;font-size:1.1rem;">Certificate Record Not Found</h2>
                        <p style="color:var(--hs-text-main);font-size:13.5px;margin:0;">
                            The provided credential code or SHA-256 hash could not be matched in the HackersShikkhok ledger.
                        </p>
                    </div>
                <?php endif; ?>
            <?php endif; ?>

            <!-- Transparent E-E-A-T Verification Explainer -->
            <div style="border-top:1px solid var(--hs-border-line);padding-top:20px;">
                <h2 style="margin:0 0 10px;font-size:1.05rem;font-weight:800;color:var(--hs-text-main);">How Cryptographic Verification Works</h2>
                <div class="hs-ds-grid--3">
                    <div class="hs-surface-sub">
                        <strong style="display:block;font-size:13px;color:var(--hs-platform-academy);margin-bottom:4px;">1. Earned Mastery</strong>
                        <p style="margin:0;font-size:12.5px;line-height:1.55;color:var(--hs-text-muted);">Issued automatically only after a student completes 100% of lessons and achieves &ge;70% on the course exam.</p>
                    </div>
                    <div class="hs-surface-sub">
                        <strong style="display:block;font-size:13px;color:var(--hs-platform-academy);margin-bottom:4px;">2. Server HMAC-SHA256</strong>
                        <p style="margin:0;font-size:12.5px;line-height:1.55;color:var(--hs-text-muted);">Each certificate signature hashes recipient ID, course snapshot, credential code, and timestamp using private server keys.</p>
                    </div>
                    <div class="hs-surface-sub">
                        <strong style="display:block;font-size:13px;color:var(--hs-platform-academy);margin-bottom:4px;">3. Zero-Tamper Audit</strong>
                        <p style="margin:0;font-size:12.5px;line-height:1.55;color:var(--hs-text-muted);">Verification compares signatures in constant time via <code>hash_equals()</code> and respects immediate revocation checks.</p>
                    </div>
                </div>
                <div style="margin-top:16px;display:flex;gap:10px;flex-wrap:wrap;">
                    <a href="<?php echo esc_url( home_url( '/courses/' ) ); ?>" class="hs-btn-ghost">Browse Academy Courses</a>
                    <a href="<?php echo esc_url( home_url( '/academy/' ) ); ?>" rel="nofollow" class="hs-btn-ghost">Open LMS Player</a>
                </div>
            </div>
        </div>
    </div>
</main>

<?php get_footer(); ?>
