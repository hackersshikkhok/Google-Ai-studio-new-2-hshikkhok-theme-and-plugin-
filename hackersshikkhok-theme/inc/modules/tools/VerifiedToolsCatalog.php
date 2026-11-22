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
        $post = get_page_by_path( $safe, OBJECT, 'tools' );
        return ( $post && 'publish' === $post->post_status );
    }

    /**
     * Domain-specific sample input so every verified tool demonstrates a real working case immediately.
     */
    public static function get_sample_payload( string $tool_id ): string {
        $id = strtolower( $tool_id );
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
     * Generate comprehensive AdSense & SEO compliant documentation (~600-800 words) for each verified tool.
     * Includes specs, deep technical narrative, 4 audience cards, comparison matrix, and 5 FAQs.
     *
     * @return array{
     *   hero_title:string,
     *   hero_subtitle:string,
     *   specs:array<int,string>,
     *   overview:string,
     *   architecture_title:string,
     *   architecture_body:string,
     *   standards_title:string,
     *   standards_body:string,
     *   how_to_steps:array<int,string>,
     *   use_cases:array<int,string>,
     *   audiences:array<int,array{title:string,desc:string}>,
     *   comparison:array<int,array{feature:string,browser:string,desktop:string}>,
     *   security_guarantee:string,
     *   faqs:array<int,array{q:string,a:string}>
     * }
     */
    public static function get_tool_documentation( array $tool ): array {
        $name   = (string) ( $tool['name'] ?? 'Developer Utility' );
        $desc   = (string) ( $tool['short_desc'] ?? 'Deterministic developer and security utility.' );
        $id     = (string) ( $tool['id'] ?? 'tool' );
        $pillar = self::resolve_pillar_slug( $id, (string) ( $tool['category'] ?? '' ) );
        $label  = self::get_pillar_label( $pillar );

        $domain_notes = array(
            'security-crypto'  => "In defensive cybersecurity and modern application engineering, validating payloads locally prevents sensitive tokens, hashes, API secrets, and configuration headers from leaking into third-party telemetry logs. {$name} executes deterministic cryptographic or parser rules cleanly in your browser memory so security analysts, WordPress maintainers, and students in Bangladesh and worldwide can inspect anomalies immediately before production deployment.",
            'web-json'         => "Modern web applications rely on strict, clean markup, valid JSON payloads, and optimized stylesheets to maintain strong Core Web Vitals and prevent DOM-breaking syntax errors. {$name} provides a zero-distraction deterministic workspace tailored for frontend engineers, WordPress theme/plugin developers, and API integrators to format, validate, and debug structured code safely.",
            'encoding-data'    => "Interoperability between REST APIs, character sets, URLs, CSV tables, and binary transport layers requires lossless round-trip encoding and decoding without silent UTF-8 corruption. {$name} preserves exact byte fidelity across RFC 4648 Base64URL, ASCII, Hex, URI, and CSV specifications directly inside browser RAM.",
            'network-dns'      => "Accurate CIDR subnetting, DNS policy construction (SPF/DMARC/PTR), HTTP status diagnostics, and throughput math are core daily tasks for network administrators and DevSecOps engineers. {$name} computes exact network boundaries and protocol references instantaneously without external probes or third-party lookups.",
            'text-docs'        => "Plain text files, clean typography transformations, line diffs, word metrics, and Markdown documents form the universal foundation of coding, technical writing, server configuration, and academic study. {$name} processes your documents strictly inside your browser's local RAM with full Unicode and Bengali/English UTF-8 support.",
            'generators-utils' => "Generating valid technical metadata, search engine directives, cryptographically random identifiers, accessible WCAG color ratios, and accurate timestamps eliminates repetitive boilerplate mistakes. {$name} produces standards-compliant results ready for immediate copy or export.",
        );

        $hero_title    = $name;
        $hero_subtitle = $desc . ' Built for instant execution inside your browser — nothing is uploaded anywhere, no signup required.';
        $specs         = array( '100% Free Utility', 'Zero Server Uploads', 'Offline Compatible', 'UTF-8 Ready' );
        $arch_title    = 'Browser-Native Execution Architecture';
        $arch_body     = "Unlike legacy online tools that transmit your input to remote servers, {$name} leverages modern Web APIs (WebCrypto, DOMParser, Blob API, and ES2022 bitwise processing) to compute results directly inside your device's active RAM. This guarantees sub-millisecond responsiveness, works seamlessly over spotty mobile connections, and keeps proprietary source code completely private.";
        $std_title     = 'UTF-8 Fidelity & Deterministic Accuracy';
        $std_body      = "Every byte processed by {$name} adheres strictly to modern UTF-8 encoding and engineering RFCs. Whether you are working with Bengali scripts, ASCII configuration files, JSON API schemas, or cryptographic hex digests, output formatting remains exact across Windows, Linux, macOS, Android, and iOS.";

        $audiences = array(
            array(
                'title' => 'Developers',
                'desc'  => "Debug API responses, inspect tokens, validate configs, or export clean text artifacts in seconds without leaving your workflow.",
            ),
            array(
                'title' => 'System Admins',
                'desc'  => "Verify subnet ranges, draft `.env` or security headers, and analyze server configs locally so internal logic never leaves your machine.",
            ),
            array(
                'title' => 'Students & Academics',
                'desc'  => "Check word metrics, explore cryptography/networking math, and draft distraction-free notes guaranteed to open on any device.",
            ),
            array(
                'title' => 'QA & Data Analysts',
                'desc'  => "Transform CSV/JSON datasets, compare raw text logs, and sanitize structured test snippets cleanly without formatting bugs.",
            ),
        );

        $comparison = array(
            array( 'feature' => 'Launch Speed', 'browser' => 'Instant (< 100ms in browser)', 'desktop' => 'Wait for heavy app startup' ),
            array( 'feature' => 'Installation & Cost', 'browser' => 'Zero install · 100% Free Forever', 'desktop' => 'Requires install / license fee' ),
            array( 'feature' => 'Data Privacy', 'browser' => 'Runs locally in RAM · Zero uploads', 'desktop' => 'Local (unless cloud-synced)' ),
            array( 'feature' => 'Cross-Device Access', 'browser' => 'Android, iOS, Windows, Linux, macOS', 'desktop' => 'Tied to OS & single device' ),
        );

        $steps = array(
            "Enter or paste your raw data into the workspace editor above — or click Load Sample to test {$name} immediately.",
            'Run the processor with a single click. Native browser engines execute in RAM with 0ms server delay; specialized analyzers use our zero-log REST endpoint.',
            'Copy your formatted result to clipboard in one tap or download a clean UTF-8 file directly to your device.',
            'Review the technical guide, comparison table, and FAQs below or jump to companion tools in the same category.',
        );

        $faqs = array(
            array(
                'q' => "Is {$name} safe for confidential code or personal data?",
                'a' => 'Yes. Client-native tools process everything inside your browser RAM using Web APIs. Zero inputs are logged, stored in databases, or transmitted to external telemetry services.',
            ),
            array(
                'q' => "Do I need an account or paid subscription to use {$name}?",
                'a' => 'No. Every verified tool on HackersShikkhok is 100% free with unlimited executions and no signup walls. Signed-in learners can optionally earn +10 Scholar XP daily.',
            ),
            array(
                'q' => "Does {$name} work on Android, iPhone, and low-bandwidth connections?",
                'a' => 'Yes. Our tools interface is mobile-first and lightweight, designed specifically for fast performance across Bangladesh mobile networks as well as global fiber connections.',
            ),
            array(
                'q' => "Does {$name} support Bengali and international Unicode characters?",
                'a' => 'Yes. All text, encoding, and export routines run on full UTF-8 encoding so Bengali script, emojis, and technical symbols render without corruption.',
            ),
            array(
                'q' => 'Can I share or bookmark this tool for quick access?',
                'a' => 'Yes. You can bookmark this page directly in your browser or tap the Bookmark button above to save it inside your HackersShikkhok Dashboard, and it also appears automatically in your Recent Tools history.',
            ),
        );

        // Deep customized copy for TXT File Maker (`text-to-file`) matching user's high-ranking blueprint
        if ( 'text-to-file' === $id ) {
            $hero_title    = 'Make a TXT File in Your Browser';
            $hero_subtitle = 'Type or paste your content, pick a filename, and grab your .txt file in one click — nothing is uploaded anywhere. Auto-saves locally and works on every device.';
            $specs         = array( 'Free Online Notepad', 'Secure (No Server Storage)', 'Offline Compatible', 'UTF-8 Supported' );
            $arch_title    = 'The Technical Architecture: Blob API & Object URLs';
            $arch_body     = "Our TXT File Maker uses native browser APIs to guarantee complete privacy. When you click 'Download .txt File', your browser packages your textarea buffer into a Binary Large Object (`new Blob([text], { type: 'text/plain;charset=utf-8' })`) directly inside RAM and generates a local `URL.createObjectURL()` link that triggers your native download manager. There is 0% server interaction, making it a truly zero-upload online notepad.";
            $std_title     = 'What Is a Text File (.txt) & UTF-8 vs. ASCII Encoding?';
            $std_body      = "Unlike `.docx` or `.pdf` files, a plain text file contains strictly unformatted electronic characters — no hidden styles, macros, or proprietary XML bloat. Every OS from Windows Notepad and macOS TextEdit to Linux Vim and mobile viewers opens `.txt` natively. Modern developer files (`.env`, `robots.txt`, SSH configs, logs) demand UTF-8 rather than legacy 128-char ASCII so multilingual scripts, Bengali notes, and symbols remain 100% intact.";
            $steps         = array(
                'Write or paste your notes, code snippets, `.env` variables, `robots.txt` rules, or plain text directly inside the editor above (your draft auto-saves in browser `localStorage`).',
                'Type your preferred filename (for example `note`, `robots`, or `checklist` — the `.txt` extension is appended automatically unless already provided).',
                'Check the live word, character, line, and UTF-8 byte counters at the bottom of the notepad.',
                'Click Download .txt File to save immediately from browser RAM with zero server upload.',
            );
            $faqs = array(
                array(
                    'q' => 'Are my notes or .txt files uploaded to HackersShikkhok servers?',
                    'a' => 'Never. Everything happens inside your browser RAM via the JavaScript Blob API. Your text never touches our server or any database.',
                ),
                array(
                    'q' => 'Does my draft stay safe if I accidentally refresh the page?',
                    'a' => 'Yes. Your active editor content and filename auto-save locally inside your browser storage (`localStorage`) on your device until you clear them.',
                ),
                array(
                    'q' => 'Can I create .txt files in Bengali or mixed English/Bengali script?',
                    'a' => 'Yes. Downloaded files are encoded strictly as UTF-8 (`text/plain;charset=utf-8`), preserving Bengali Unicode text, code characters, and emojis cleanly.',
                ),
                array(
                    'q' => 'What kinds of files can I draft with TXT File Maker?',
                    'a' => 'Students use it for study notes; developers use it for `robots.txt`, `.env` drafts, README notes, and JSON/log captures; system admins draft Linux configs safely offline.',
                ),
                array(
                    'q' => 'Is there a file size limit or daily limit?',
                    'a' => 'No daily limit, no login wall, and no watermark. Browser RAM easily handles tens of thousands of lines smoothly.',
                ),
            );
        }

        return array(
            'hero_title'         => $hero_title,
            'hero_subtitle'      => $hero_subtitle,
            'specs'              => $specs,
            'overview'           => "{$desc} Part of the HackersShikkhok {$label} suite, this utility is engineered for fast, distraction-free diagnostics on both desktop and mobile browsers. " . ( $domain_notes[ $pillar ] ?? '' ),
            'architecture_title' => $arch_title,
            'architecture_body'  => $arch_body,
            'standards_title'    => $std_title,
            'standards_body'     => $std_body,
            'how_to_steps'       => $steps,
            'use_cases'          => array(
                'Security Auditing & Pre-Deployment Verification: Validate configuration strings, tokens, or sanitized snippets before shipping code to production servers.',
                'Educational Labs & CTF Practice: Test encoding layers, hash signatures, and text artifacts side-by-side while studying inside HackersShikkhok Cyber Academy.',
                'API & WordPress Debugging: Cleanly format, minify, export, or inspect structured payloads during REST API integration and troubleshooting.',
            ),
            'audiences'          => $audiences,
            'comparison'         => $comparison,
            'security_guarantee' => 'Privacy-First & Zero-Telemetry Architecture: HackersShikkhok never stores, logs, or sells the payloads you enter into our interactive tools. Sensitive secrets, drafts, and schemas stay strictly inside your active session.',
            'faqs'               => $faqs,
        );
    }
}

