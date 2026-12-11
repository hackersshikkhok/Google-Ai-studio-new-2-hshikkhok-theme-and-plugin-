<?php
declare(strict_types=1);

namespace HackersShikkhok\Theme\Modules\Tools;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Verified Working Tools Catalog & AdSense/SEO Documentation Engine.
 *
 * Ensures ONLY tools backed by 100% genuine client-side WebCrypto/JS or verified
 * REST algorithmic execution appear in public listings, homepage, and XML sitemaps.
 * Thin/templated clones from legacy suites are quarantined (`noindex`) cleanly.
 */
final class VerifiedToolsCatalog {

    /**
     * Exact list of bespoke, verified working tool IDs backed by real algorithmic processors.
     *
     * @return array<int,string>
     */
    public static function get_verified_ids(): array {
        return array(
            // Security & Cryptography
            'password-entropy-calculator', 'password-strength-meter', 'passphrase-generator',
            'hash-generator', 'md5-hash-generator', 'sha1-hash-generator', 'sha256-hash-generator', 'sha512-hash-generator',
            'hmac-sha256-generator', 'hash-identifier-tool', 'bcrypt-hash-inspector', 'bcrypt-cost-calculator',
            'argon2-hash-identifier', 'jwt-inspector-tool', 'totp-secret-key-inspector', 'js-sri-hash-generator',
            'security-headers-audit', 'hsts-header-builder', 'referrer-policy-builder', 'permissions-policy-builder',
            'cors-header-generator', 'cors-preflight-guide', 'security-txt-builder', 'xss-payload-sanitizer',
            'sqli-prevention-escaper', 'owasp-top-10-reference', 'url-security-analyzer', 'steganography-exif-checker',
            'webauthn-passkey-guide', 'client-fingerprint-detector', 'user-agent-parser-tool',

            // Web & JSON / Frontend Lab
            'json-formatter', 'json-validator',
            'html-beautifier', 'html-minifier', 'html-validator', 'html-table-generator',
            'html-entity-encoder', 'html-entity-decoder', 'html-tag-stripper', 'html-link-extractor',
            'css-minifier', 'css-beautifier', 'css-gradient-generator', 'css-box-shadow-generator',
            'css-glassmorphism-generator', 'css-border-radius-generator', 'css-flexbox-playground',
            'css-grid-generator', 'css-button-generator', 'css-animation-generator', 'css-text-shadow-generator',
            'css-font-loader-generator', 'css-units-converter', 'css-clamp-calculator',
            'js-beautifier', 'js-minifier', 'js-event-keycode-inspector', 'js-cookie-parser',
            'js-storage-helper', 'js-ast-token-counter', 'svg-path-optimizer', 'svg-to-css-datauri',
            'favicon-ico-generator',

            // Encoders, Ciphers & Data Parsers
            'base64-url-safe-codec', 'base32-encoder-decoder', 'uri-component-encoder', 'uri-component-decoder',
            'url-parser-tool', 'ascii-entity-converter', 'hex-string-converter', 'data-uri-generator',
            'binary-to-text-converter', 'text-to-binary-converter', 'morse-code-generator',
            'caesar-cipher-tool', 'rot13-encoder-decoder', 'atbash-cipher-tool', 'vigenere-cipher-tool',

            // Networking & DNS
            'cidr-subnet-calculator', 'ipv4-to-binary-converter', 'ipv6-address-parser', 'mac-address-formatter',
            'port-directory-reference', 'dns-record-types-guide', 'dns-spf-record-builder', 'dns-dmarc-record-builder',
            'ssl-tls-cipher-suite-guide', 'reverse-dns-ptr-guide', 'ip-geolocation-guide',
            'ping-latency-estimator', 'bandwidth-transfer-calculator', 'packet-loss-explainer',
            'http-status-directory', 'http-headers-inspector',

            // Text & Document Tools
            'text-to-file', 'word-counter', 'case-converter', 'text-diff-checker', 'markdown-to-html',

            // SEO, Generators & Engineering Utilities
            'uuid-generator', 'password-generator', 'unix-timestamp-converter', 'color-contrast-checker',
            'csv-json-converter', 'regex-tester', 'slug-generator',
            'meta-tag-generator', 'meta-heading-auditor', 'meta-canonical-checker',
            'open-graph-generator', 'twitter-card-generator', 'robots-txt-builder', 'sitemap-xml-validator',
            'web-vitals-calculator', 'ohms-law-calculator', 'resistor-color-code', 'gcode-stats',
        );
    }

    /**
     * Curated High-Demand Tools featured in Most Used & Sitemap priority.
     *
     * @return array<int,string>
     */
    public static function get_most_used_ids(): array {
        return array(
            'text-to-file',
            'word-counter',
            'json-formatter',
            'password-generator',
            'hash-generator',
            'case-converter',
            'cidr-subnet-calculator',
            'jwt-inspector-tool',
            'base64-url-safe-codec',
            'meta-tag-generator',
        );
    }

    /**
     * Map any tool ID or raw category string to one of the 6 clean Tool Pillars.
     */
    public static function resolve_pillar_slug( string $tool_id, string $raw_category = '' ): string {
        $id = strtolower( $tool_id );
        if ( in_array( $id, array( 'text-to-file', 'word-counter', 'case-converter', 'text-diff-checker', 'markdown-to-html' ), true ) ) {
            return 'text-docs';
        }
        if ( str_contains( $id, 'password' ) || str_contains( $id, 'hash' ) || str_contains( $id, 'hmac' ) || str_contains( $id, 'bcrypt' ) || str_contains( $id, 'argon' ) || str_contains( $id, 'jwt' ) || str_contains( $id, 'xss' ) || str_contains( $id, 'sqli' ) || str_contains( $id, 'security' ) || str_contains( $id, 'owasp' ) || str_contains( $id, 'hsts' ) || str_contains( $id, 'cors' ) || str_contains( $id, 'totp' ) || str_contains( $id, 'sri' ) || str_contains( $id, 'passkey' ) || str_contains( $id, 'fingerprint' ) || str_contains( $id, 'exif' ) || str_contains( $id, 'passphrase' ) ) {
            return 'security-crypto';
        }
        if ( str_contains( $id, 'cidr' ) || str_contains( $id, 'ipv' ) || str_contains( $id, 'mac-' ) || str_contains( $id, 'port-' ) || str_contains( $id, 'dns' ) || str_contains( $id, 'ssl-' ) || str_contains( $id, 'ping-' ) || str_contains( $id, 'bandwidth' ) || str_contains( $id, 'packet' ) || str_contains( $id, 'http-' ) ) {
            return 'network-dns';
        }
        if ( str_contains( $id, 'base64' ) || str_contains( $id, 'base32' ) || str_contains( $id, 'uri-' ) || str_contains( $id, 'url-' ) || str_contains( $id, 'ascii' ) || str_contains( $id, 'hex-' ) || str_contains( $id, 'binary' ) || str_contains( $id, 'morse' ) || str_contains( $id, 'cipher' ) || str_contains( $id, 'rot13' ) || str_contains( $id, 'data-uri' ) || str_contains( $id, 'csv-json' ) ) {
            return 'encoding-data';
        }
        if ( str_contains( $id, 'html' ) || str_contains( $id, 'css' ) || str_contains( $id, 'js-' ) || str_contains( $id, 'json' ) || str_contains( $id, 'svg' ) || str_contains( $id, 'favicon' ) || str_contains( $id, 'regex' ) ) {
            return 'web-json';
        }
        $cat = strtolower( $raw_category );
        if ( str_contains( $cat, 'text' ) || str_contains( $cat, 'doc' ) ) {
            return 'text-docs';
        }
        if ( str_contains( $cat, 'security' ) || str_contains( $cat, 'crypto' ) ) {
            return 'security-crypto';
        }
        if ( str_contains( $cat, 'network' ) || str_contains( $cat, 'dns' ) ) {
            return 'network-dns';
        }
        return 'generators-utils';
    }

    /**
     * Friendly Pillar Label.
     */
    public static function get_pillar_label( string $pillar_slug ): string {
        $map = array(
            'security-crypto'  => 'Security & Crypto',
            'web-json'         => 'Web & JSON Lab',
            'encoding-data'    => 'Encoders & Parsers',
            'network-dns'      => 'Network & IP',
            'text-docs'        => 'Text & Docs',
            'generators-utils' => 'Generators & Utils',
        );
        return $map[ $pillar_slug ] ?? 'Developer Utilities';
    }

    /**
     * Compute exact live verified tool counts per pillar category.
     *
     * @param array<int|string,array<string,mixed>> $verified_tools
     * @return array<string,int>
     */
    public static function get_category_counts( array $verified_tools ): array {
        $counts = array(
            'security-crypto'  => 0,
            'web-json'         => 0,
            'encoding-data'    => 0,
            'network-dns'      => 0,
            'text-docs'        => 0,
            'generators-utils' => 0,
        );
        foreach ( $verified_tools as $tool ) {
            $tid    = (string) ( $tool['id'] ?? '' );
            $pillar = (string) ( $tool['pillar'] ?? self::resolve_pillar_slug( $tid, (string) ( $tool['category'] ?? '' ) ) );
            if ( ! isset( $counts[ $pillar ] ) ) {
                $counts[ $pillar ] = 0;
            }
            $counts[ $pillar ]++;
        }
        return $counts;
    }

    /**
     * Determine whether a tool slug is verified & indexable (not a thin/broken clone).
     */
    public static function is_verified_tool( string $tool_id ): bool {
        $safe = sanitize_key( $tool_id );
        if ( '' === $safe ) {
            return false;
        }
        $manual_quarantine = get_option( 'hs_quarantined_tool_ids', array() );
        if ( is_array( $manual_quarantine ) && in_array( $safe, $manual_quarantine, true ) ) {
            return false;
        }
        if ( in_array( $safe, self::get_verified_ids(), true ) ) {
            return true;
        }
        $extra_pub = get_option( 'hs_published_extra_tools', array() );
        if ( is_array( $extra_pub ) && in_array( $safe, $extra_pub, true ) ) {
            return true;
        }
        $post = get_page_by_path( $safe, OBJECT, 'tools' );
        return ( $post && 'publish' === $post->post_status );
    }

    /**
     * Domain-specific clickable preset samples (up to 3 real workflows per verified tool).
     *
     * @return array<int,array{label:string,payload:string}>
     */
    public static function get_sample_presets( string $tool_id ): array {
        $id = sanitize_key( $tool_id );
        if ( class_exists( VerifiedToolBlueprints::class ) ) {
            $bp = VerifiedToolBlueprints::get_blueprint( $id );
            if ( ! empty( $bp['samples'] ) && is_array( $bp['samples'] ) ) {
                return array_values( array_slice( $bp['samples'], 0, 3 ) );
            }
        }
        return array(
            array(
                'label'   => 'Default Sample',
                'payload' => self::get_sample_payload( $id ),
            ),
        );
    }

    /**
     * Primary sample input so every verified tool demonstrates a real working case immediately.
     */
    public static function get_sample_payload( string $tool_id ): string {
        $id = sanitize_key( $tool_id );
        if ( class_exists( VerifiedToolBlueprints::class ) ) {
            $bp = VerifiedToolBlueprints::get_blueprint( $id );
            if ( ! empty( $bp['samples'][0]['payload'] ) ) {
                return (string) $bp['samples'][0]['payload'];
            }
        }
        if ( 'text-to-file' === $id ) {
            return "# HackersShikkhok Security Checklist (.txt)\nEnvironment: production\nServer-Uploads: disabled\nEncoding: UTF-8\n\nNotes:\n- Verify HTTP Strict-Transport-Security headers\n- Validate JSON payloads locally before deployment\n- Keep automated database backups encrypted\n";
        }
        if ( 'word-counter' === $id ) {
            return "HackersShikkhok is Bangladesh's premier open-access cybersecurity academy and browser developer toolbox.\nStudents, software engineers, and analysts use deterministic client-side utilities every day without sacrificing privacy.";
        }
        if ( 'case-converter' === $id ) {
            return 'HackersShikkhok Cybersecurity Academy & Developer Tools Hub';
        }
        if ( 'text-diff-checker' === $id ) {
            return "APP_ENV=staging\nDEBUG=true\nAPI_URL=https://staging.hackersshikkhok.com\n---SPLIT---\nAPP_ENV=production\nDEBUG=false\nAPI_URL=https://hackersshikkhok.com";
        }
        if ( 'markdown-to-html' === $id ) {
            return "# Defensive Security Guide\n\nAlways validate **untrusted user input** before database execution.\n\n- Use parameterized SQL queries\n- Sanitize HTML outputs cleanly\n- Audit headers with [HackersShikkhok Tools](https://hackersshikkhok.com/tools/)";
        }
        if ( 'csv-json-converter' === $id ) {
            return "id,name,role,country\n101,Nafis,Security Engineer,Bangladesh\n102,Ayesha,Full-Stack Dev,Bangladesh\n103,Tariq,Network Admin,Global";
        }
        if ( 'regex-tester' === $id ) {
            return "/\\b[A-Za-z0-9._%+-]+@[A-Za-z0-9.-]+\\.[A-Za-z]{2,}\\b/g\n---TEST---\nContact admin@hackersshikkhok.com or security@example.org for advisories.";
        }
        if ( 'unix-timestamp-converter' === $id ) {
            return '1763356800';
        }
        if ( 'color-contrast-checker' === $id ) {
            return '#20DCC5 on #080D17';
        }
        if ( 'slug-generator' === $id ) {
            return 'Complete Guide: How to Make a TXT File Online (100% Private)';
        }
        if ( str_contains( $id, 'json' ) ) {
            return "{\n  \"platform\": \"HackersShikkhok\",\n  \"environment\": \"production\",\n  \"security_mode\": \"zero-telemetry\",\n  \"features\": [\"text-to-file\", \"jwt-inspector\", \"cidr-calc\", \"hash-suite\"]\n}";
        }
        if ( str_contains( $id, 'html' ) ) {
            return "<section class=\"card\"><h2>HackersShikkhok Lab</h2><p>Clean &amp; semantic HTML5 markup example.</p><a href=\"https://hackersshikkhok.com\">Visit Hub</a></section>";
        }
        if ( str_contains( $id, 'css' ) ) {
            return ".hs-card {\n  background: #101827;\n  border: 1px solid rgba(32, 220, 197, 0.35);\n  border-radius: 16px;\n  padding: 24px;\n}";
        }
        if ( str_contains( $id, 'js-' ) ) {
            return "function verifyToken(token) {\n  if (!token || token.length < 16) return false;\n  return token.split('.').length === 3;\n}";
        }
        if ( str_contains( $id, 'jwt' ) ) {
            return 'eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9.eyJzdWIiOiIxMDQ2MiIsIm5hbWUiOiJIYWNrZXJzU2hpa2tob2siLCJyb2xlIjoic2VjdXJpdHlfZW5naW5lZXIiLCJpYXQiOjE3MzAwMDAwMDB9.demo_signature_verify_offline';
        }
        if ( str_contains( $id, 'cidr' ) || str_contains( $id, 'ipv4' ) || str_contains( $id, 'subnet' ) ) {
            return '192.168.10.0/24';
        }
        if ( str_contains( $id, 'ipv6' ) ) {
            return '2001:0db8:85a3:0000:0000:8a2e:0370:7334';
        }
        if ( str_contains( $id, 'mac-' ) ) {
            return '00:1A:2B:3C:4D:5E';
        }
        if ( 'password-generator' === $id ) {
            return '18';
        }
        if ( str_contains( $id, 'password' ) || str_contains( $id, 'passphrase' ) ) {
            return 'H@ck3rSh1kkh0k#2026!Cyber';
        }
        if ( str_contains( $id, 'xss' ) ) {
            return '<img src=x onerror="alert(1)"><script>document.cookie</script>';
        }
        if ( str_contains( $id, 'sqli' ) ) {
            return "admin' OR '1'='1' -- ";
        }
        if ( str_contains( $id, 'url' ) || str_contains( $id, 'uri' ) || str_contains( $id, 'robots' ) || str_contains( $id, 'sitemap' ) ) {
            return 'https://hackersshikkhok.com/tools/text-to-file/?utm_source=academy';
        }
        if ( str_contains( $id, 'resistor' ) ) {
            return 'red, violet, orange, gold';
        }
        if ( str_contains( $id, 'ohms' ) ) {
            return 'V=12, R=470';
        }
        return 'HackersShikkhok Defensive Security & Developer Engineering Suite 2026';
    }

    /**
     * Generate comprehensive AdSense & SEO compliant documentation (~2,200+ words) for each verified tool.
     * Merges bespoke VerifiedToolBlueprints specs, bilingual search aliases, AI-Overview quick answers,
     * interactive SVG workflows, companion link graphs, and tool-specific FAQs cleanly.
     *
     * @return array<string,mixed>
     */
    public static function get_tool_documentation( array $tool ): array {
        $name   = (string) ( $tool['name'] ?? 'Developer Utility' );
        $desc   = (string) ( $tool['short_desc'] ?? 'Deterministic developer and security utility.' );
        $id     = sanitize_key( (string) ( $tool['id'] ?? 'tool' ) );
        $pillar = self::resolve_pillar_slug( $id, (string) ( $tool['category'] ?? '' ) );
        $label  = self::get_pillar_label( $pillar );

        $bp = class_exists( VerifiedToolBlueprints::class )
            ? VerifiedToolBlueprints::get_blueprint( $id, $tool )
            : array();

        $hero_title    = ! empty( $bp['headline'] ) ? (string) $bp['headline'] : $name;
        $hero_subtitle = $desc . ' Runs deterministically inside your browser — zero signup, UTF-8 accurate, built for fast execution.';
        $specs         = ! empty( $bp['spec_badges'] ) && is_array( $bp['spec_badges'] )
            ? $bp['spec_badges']
            : array( '100% Free Utility', 'Zero Server Uploads', 'Offline Compatible', 'UTF-8 Ready' );

        if ( 'text-to-file' === $id ) {
            $hero_title    = 'Make a TXT File in Your Browser';
            $hero_subtitle = 'Type or paste your content, pick a filename, and download a UTF-8 .txt file in one click — nothing is uploaded anywhere. Auto-saves locally and works on every device.';
        }

        $sample_payload = self::get_sample_payload( $id );
        $deep_guide     = class_exists( ToolSeoContentEngine::class )
            ? ToolSeoContentEngine::build_deep_guide( $tool, $sample_payload )
            : array();

        $faqs  = ! empty( $deep_guide['faqs'] ) && is_array( $deep_guide['faqs'] ) ? $deep_guide['faqs'] : array();
        $steps = ! empty( $deep_guide['how_to_steps'] ) && is_array( $deep_guide['how_to_steps'] ) ? $deep_guide['how_to_steps'] : array();

        return array(
            'hero_title'         => $hero_title,
            'hero_subtitle'      => $hero_subtitle,
            'specs'              => $specs,
            'aliases'            => (array) ( $bp['aliases'] ?? array() ),
            'quick_answer'       => (string) ( $bp['quick_answer'] ?? $desc ),
            'why_matter'         => (string) ( $bp['why_matter'] ?? '' ),
            'samples'            => (array) ( $bp['samples'] ?? self::get_sample_presets( $id ) ),
            'companions'         => (array) ( $bp['companions'] ?? array() ),
            'rfc'                => (string) ( $bp['rfc'] ?? '' ),
            'overview'           => ! empty( $deep_guide['what_is'] ) ? (string) $deep_guide['what_is'] : ( "{$desc} Part of the HackersShikkhok {$label} suite." ),
            'architecture_title' => 'Browser-Native Execution Architecture',
            'architecture_body'  => (string) ( $deep_guide['quick_answer'] ?? $hero_subtitle ),
            'standards_title'    => 'UTF-8 Fidelity & Engineering Specification',
            'standards_body'     => (string) ( $bp['rfc'] ?? 'Strict UTF-8 / Modern RFC parity' ),
            'how_to_steps'       => $steps,
            'audiences'          => (array) ( $deep_guide['who_uses'] ?? array() ),
            'comparison'         => (array) ( $deep_guide['why_hs'] ?? array() ),
            'security_guarantee' => 'Privacy-First & Zero-Telemetry Architecture: HackersShikkhok never stores, logs, or sells the payloads you enter into our interactive tools. Sensitive secrets, drafts, and schemas stay strictly inside your active session.',
            'faqs'               => $faqs,
            'deep_guide'         => $deep_guide,
        );
    }
}

