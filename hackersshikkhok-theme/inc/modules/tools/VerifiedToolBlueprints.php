<?php
declare(strict_types=1);

namespace HackersShikkhok\Theme\Modules\Tools;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Handcrafted Per-Tool Blueprints (Samples, AI-Overview Quick Answers, Bilingual Search Aliases,
 * Tool-Specific FAQs, Troubleshooting Edge Cases, Companions & Algorithmic Code Recipes)
 * covering all 118 Verified Working Tools on HackersShikkhok.com.
 */
final class VerifiedToolBlueprints {

    /**
     * Resolve complete per-tool SEO & Interactive Workspace blueprint.
     *
     * @param array<string,mixed> $tool
     * @return array<string,mixed>
     */
    public static function get_blueprint( string $tool_id, array $tool = array() ): array {
        $id   = sanitize_key( $tool_id );
        $name = (string) ( $tool['name'] ?? ucwords( str_replace( '-', ' ', $id ) ) );
        $desc = (string) ( $tool['short_desc'] ?? 'Deterministic in-browser developer and cybersecurity utility.' );

        $tools = self::get_all_tool_specs();
        $spec  = $tools[ $id ] ?? array();

        $family_key = (string) ( $spec['family'] ?? self::infer_family( $id ) );
        $family     = self::get_family_profile( $family_key, $id, $name, $desc );

        $samples = isset( $spec['samples'] ) && is_array( $spec['samples'] ) && ! empty( $spec['samples'] )
            ? $spec['samples']
            : $family['samples'];

        $aliases = isset( $spec['aliases'] ) && is_array( $spec['aliases'] )
            ? $spec['aliases']
            : $family['aliases'];

        $faqs = isset( $spec['faqs'] ) && is_array( $spec['faqs'] ) && ! empty( $spec['faqs'] )
            ? $spec['faqs']
            : $family['faqs'];

        $steps = isset( $spec['steps'] ) && is_array( $spec['steps'] ) && ! empty( $spec['steps'] )
            ? $spec['steps']
            : $family['steps'];

        $troubleshooting = isset( $spec['troubleshooting'] ) && is_array( $spec['troubleshooting'] ) && ! empty( $spec['troubleshooting'] )
            ? $spec['troubleshooting']
            : $family['troubleshooting'];

        $companions = isset( $spec['companions'] ) && is_array( $spec['companions'] ) && ! empty( $spec['companions'] )
            ? $spec['companions']
            : $family['companions'];

        $companions = array_values( array_filter( $companions, static fn( string $s ): bool => $s !== $id ) );

        $quick_answer = (string) ( $spec['quick_answer'] ?? $family['quick_answer'] );
        $why_matter   = (string) ( $spec['why_matter'] ?? $family['why_matter'] );
        $headline     = (string) ( $spec['headline'] ?? $name );

        return array(
            'id'              => $id,
            'family'          => $family_key,
            'diagram_kind'    => (string) ( $spec['diagram_kind'] ?? $family['diagram_kind'] ),
            'headline'        => $headline,
            'aliases'         => $aliases,
            'quick_answer'    => $quick_answer,
            'why_matter'      => $why_matter,
            'samples'         => $samples,
            'steps'           => $steps,
            'faqs'            => $faqs,
            'troubleshooting' => $troubleshooting,
            'personas'        => $family['personas'],
            'comparison'      => $family['comparison'],
            'glossary'        => $family['glossary'],
            'companions'      => array_slice( $companions, 0, 6 ),
            'rfc'             => (string) ( $spec['rfc'] ?? $family['rfc'] ),
            'spec_badges'     => isset( $spec['specs'] ) && is_array( $spec['specs'] ) ? $spec['specs'] : $family['specs'],
            'worked_output'   => isset( $spec['worked_output'] ) ? (string) $spec['worked_output'] : '',
        );
    }

    /**
     * Exact per-tool definitions for all 118 verified tools.
     *
     * @return array<string,array<string,mixed>>
     */
    private static function get_all_tool_specs(): array {
        return array(
            // =================================================================
            // TEXT & DOCUMENT LAB
            // =================================================================
            'text-to-file' => array(
                'family'       => 'text_docs',
                'diagram_kind' => 'ram_sandbox',
                'headline'     => 'Make a TXT File Online in Your Browser',
                'rfc'          => 'UTF-8 Plain Text (RFC 3629) & W3C File/Blob API',
                'aliases'      => array( 'make txt file online', 'online notepad download txt', 'text to file converter', 'free browser text editor', 'টেক্সট ফাইল তৈরি', 'অনলাইন নোটপ্যাড' ),
                'specs'        => array( 'Free Online Notepad', 'Zero Server Upload (Blob API)', 'Auto-Saved Locally', 'UTF-8 Bengali & English Ready' ),
                'quick_answer' => 'A browser-based TXT File Maker packages your typed notes, .env settings, robots.txt rules, or JSON captures into an exact UTF-8 plain text Blob directly inside browser memory (RAM) and triggers an instant local .txt download without touching any remote server.',
                'why_matter'   => 'Cloud document editors bloat plain files with hidden XML styling, tracking cookies, and login walls—while pasting confidential environment variables or server notes into third-party pastebins risks permanent leakage. Using the native JavaScript Blob API inside volatile RAM lets developers, sysadmins, and students save pure, uncorrupted UTF-8 .txt files even on slow mobile networks.',
                'samples'      => array(
                    array( 'label' => 'Security Checklist (.txt)', 'payload' => "# HackersShikkhok Production Checklist\nEnvironment: production\nSSL/HSTS: enabled\nBackups: encrypted-daily\n\nNotes:\n- Verify HTTP Strict-Transport-Security headers\n- Validate JSON payloads locally before deploy" ),
                    array( 'label' => '.env Draft Template', 'payload' => "APP_NAME=HackersShikkhok\nAPP_ENV=staging\nDB_CONNECTION=mysql\nCACHE_DRIVER=litespeed\nLOG_LEVEL=warning" ),
                    array( 'label' => 'বাংলা ও ইউনিকোড নোট', 'payload' => "হ্যাকার্সশিক্ষক ডেইলি স্টাডি নোট (UTF-8)\n১. আজকের টপিক: নেটওয়ার্ক সাবনেটিং ও JWT সিকিউরিটি\n২. ব্রাউজার র‍্যাম থেকে সরাসরি .txt সেভ — কোনো সার্ভারে আপলোড হয় না।" ),
                ),
                'steps'        => array(
                    'Type or paste notes, code snippets, .env drafts, or Bengali/English text directly into the notepad editor above (drafts auto-save in browser localStorage).',
                    'Enter your desired filename (e.g. robots, env-backup, study-notes) — the .txt extension attaches automatically if omitted.',
                    'Confirm character, word, line, and exact UTF-8 byte counts on the live telemetry strip.',
                    'Click Download .txt File to save immediately from your browser RAM via URL.createObjectURL().',
                ),
                'companions'   => array( 'word-counter', 'case-converter', 'text-diff-checker', 'markdown-to-html', 'slug-generator', 'robots-txt-builder' ),
                'faqs'         => array(
                    array( 'q' => 'Are my notes or downloaded .txt files sent to HackersShikkhok servers?', 'a' => 'Never. Packaging happens locally inside browser RAM via `new Blob([text], { type: "text/plain;charset=utf-8" })`. Zero bytes are uploaded to our backend.' ),
                    array( 'q' => 'Does my draft survive an accidental page reload?', 'a' => 'Yes. Your active editor text and filename continuously auto-save to browser localStorage on your device until you clear or overwrite them.' ),
                    array( 'q' => 'Can I save Bengali or mixed Unicode text cleanly inside .txt files?', 'a' => 'Yes. The Blob declares UTF-8 encoding, keeping Bengali letters (বাংলার বর্ণমালা), emojis, and code punctuation intact across Windows Notepad, macOS TextEdit, Linux Vim, and Android.' ),
                    array( 'q' => 'What files can developers draft here?', 'a' => 'Anything plain-text: robots.txt, .env configs, README notes, changelog summaries, SSH checklists, and structured log excerpts.' ),
                ),
            ),
            'word-counter' => array(
                'family'       => 'text_docs',
                'diagram_kind' => 'ram_sandbox',
                'headline'     => 'Word, Character, Sentence & Reading Time Counter',
                'rfc'          => 'Unicode UAX #29 Word Segmentation & UTF-8 Byte Counting',
                'aliases'      => array( 'online word counter', 'character count without spaces', 'reading time calculator', 'bangla word counter', 'ওয়ার্ড কাউন্টার বাংলা' ),
                'specs'        => array( 'Exact UTF-8 Byte Size', 'Bangla & English Sentence Split', 'Reading Time Estimate', 'Zero Uploads' ),
                'quick_answer' => 'This Word & Character Counter computes total words, characters with and without whitespace, paragraphs, Bengali/English sentences, exact UTF-8 byte payload size, and average speaking/reading time locally inside your browser.',
                'why_matter'   => 'SEO meta tags truncate strictly by character/pixel limits, SMS gateways and database VARCHAR columns enforce strict UTF-8 byte bounds (where one Bengali letter takes 3 bytes instead of 1!), and academic essays require exact word caps. Counting both characters and raw UTF-8 bytes prevents silent database truncation and SERP snippet cutoffs.',
                'samples'      => array(
                    array( 'label' => 'SEO Snippet Audit', 'payload' => "HackersShikkhok helps developers and cybersecurity students master Linux, networking, and secure engineering with zero-upload browser tools." ),
                    array( 'label' => 'Bengali Unicode Test', 'payload' => "বাংলা ভাষায় প্রতিটি ইউনিকোড বর্ণ সাধারণত ৩ বাইট জায়গা নেয়। এই টুলটি শব্দ, অক্ষর এবং আসল UTF-8 বাইট হিসাব করে দেখায়।" ),
                    array( 'label' => 'Multi-Paragraph Essay', 'payload' => "Defense in depth starts with input validation.\n\nSecond, output encoding protects browsers against reflected XSS.\n\nFinally, principle of least privilege limits blast radius." ),
                ),
                'companions'   => array( 'text-to-file', 'case-converter', 'text-diff-checker', 'slug-generator', 'meta-tag-generator' ),
                'faqs'         => array(
                    array( 'q' => 'Why does UTF-8 byte size exceed character count for Bengali or emojis?', 'a' => 'Standard ASCII characters occupy 1 byte in UTF-8, whereas Bengali Unicode code points (`U+0980–U+09FF`) occupy 3 bytes each and emojis occupy 4 bytes. Database columns (`VARCHAR`) and SMS segments often count bytes or UTF-16 code units.' ),
                    array( 'q' => 'How is estimated reading time calculated?', 'a' => 'Reading duration divides word count by an average technical reading speed of 200 words per minute cleanly rounded to seconds/minutes.' ),
                    array( 'q' => 'Does it count Bengali Dari (`।`) as a sentence terminator?', 'a' => 'Yes! Our sentence splitter recognizes `.`, `!`, `?`, and the Bengali Dari (`।`) punctuation mark.' ),
                ),
            ),
            'case-converter' => array(
                'family'       => 'text_docs',
                'diagram_kind' => 'codec_matrix',
                'headline'     => 'Text Case Converter (UPPER, lower, Title, camelCase, snake_case)',
                'rfc'          => 'Unicode Case Mapping & Programming Identifier Naming Conventions',
                'aliases'      => array( 'camelCase converter', 'snake_case to kebab-case', 'title case generator online', 'uppercase to lowercase tool' ),
                'quick_answer' => 'Text Case Converter instantly transforms headlines, code identifiers, and pasted paragraphs simultaneously into UPPERCASE, lowercase, Title Case, camelCase (JavaScript/Java), snake_case (Python/SQL), and kebab-case (CSS/URLs) without server transmission.',
                'why_matter'   => 'API integrations and full-stack refactoring force engineers to switch between JSON camelCase keys, PostgreSQL/Python snake_case columns, and CSS/URL kebab-case tokens constantly—plus accidentally typing an email with Caps Lock on wastes time rewriting manually.',
                'samples'      => array(
                    array( 'label' => 'API Endpoint Title', 'payload' => 'Security Audit Report Endpoint Handler' ),
                    array( 'label' => 'SQL Column List', 'payload' => 'user_session_token_expires_at' ),
                    array( 'label' => 'ALL CAPS DRAFT', 'payload' => 'CONVERT THIS ACCIDENTAL CAPS LOCK PARAGRAPH CLEANLY' ),
                ),
                'companions'   => array( 'slug-generator', 'text-to-file', 'word-counter', 'text-diff-checker', 'js-beautifier' ),
                'faqs'         => array(
                    array( 'q' => 'When should I use camelCase vs snake_case vs kebab-case?', 'a' => 'Use `camelCase` for JavaScript/TypeScript variables & JSON properties, `snake_case` for Python variables & SQL table columns, and `kebab-case` for CSS classes, HTML attributes, and SEO URLs.' ),
                    array( 'q' => 'Can I convert a single mode with one click?', 'a' => 'Yes! Use the quick toolbar buttons (`UPPERCASE`, `lowercase`, `Title Case`, `camelCase`, `snake_case`, `kebab-case`) above the editor, or click Process Result to see all formats at once.' ),
                ),
            ),
            'text-diff-checker' => array(
                'family'       => 'text_docs',
                'diagram_kind' => 'ast_transform',
                'headline'     => 'Line-by-Line Text, Code & Config Diff Checker',
                'rfc'          => 'Unified Line Comparison (`-` Removed / `+` Added)',
                'aliases'      => array( 'compare two text files online', 'env diff checker', 'online diff viewer', 'json config compare' ),
                'quick_answer' => 'A browser-private Line Diff Checker compares an original text/config block against an updated version separated by `---SPLIT---` and highlights exact added (`+`) and removed (`-`) lines inside RAM—safe for `.env`, Nginx, and code reviews.',
                'why_matter'   => 'Before deploying changes to `.env` variables, WordPress `wp-config.php`, firewall rules, or Nginx virtual hosts, visually spotting one changed port or toggled debug flag prevents production outages.',
                'samples'      => array(
                    array( 'label' => 'Staging vs Prod .env', 'payload' => "APP_ENV=staging\nDEBUG=true\nAPI_URL=https://staging.hackersshikkhok.com\n---SPLIT---\nAPP_ENV=production\nDEBUG=false\nAPI_URL=https://hackersshikkhok.com" ),
                    array( 'label' => 'Robots.txt Policy Change', 'payload' => "User-agent: *\nAllow: /wp-includes/\n---SPLIT---\nUser-agent: *\nDisallow: /wp-includes/\nAllow: /wp-includes/js/\nAllow: /wp-includes/css/" ),
                    array( 'label' => 'JSON Config Diff', 'payload' => "{\"timeout\": 3000, \"retries\": 1}\n---SPLIT---\n{\"timeout\": 5000, \"retries\": 3}" ),
                ),
                'companions'   => array( 'text-to-file', 'json-formatter', 'robots-txt-builder', 'word-counter' ),
                'faqs'         => array(
                    array( 'q' => 'How do I separate the old text and new text?', 'a' => 'Place your original block first, add a line containing `---SPLIT---`, and paste the updated block immediately below it.' ),
                    array( 'q' => 'Is comparing production `.env` secrets safe here?', 'a' => 'Yes—our diff algorithm runs strictly in JavaScript RAM without network transmission.' ),
                ),
            ),
            'markdown-to-html' => array(
                'family'       => 'web_html',
                'diagram_kind' => 'ast_transform',
                'headline'     => 'Markdown to Clean Sanitized HTML5 Converter',
                'rfc'          => 'CommonMark Specification & XSS-Escaped HTML5',
                'aliases'      => array( 'markdown to html online', 'convert readme md to html', 'safe markdown renderer' ),
                'quick_answer' => 'Markdown to HTML converts headings (`#`, `##`, `###`), bold/italic emphasis, inline code, bullet lists, and HTTPS links into clean HTML5 tags while automatically escaping unsafe raw script characters.',
                'samples'      => array(
                    array( 'label' => 'Security Advisory MD', 'payload' => "# Defensive Advisory\n\nValidate **all input** before SQL execution.\n\n- Use parameterized queries\n- Escape HTML output cleanly\n- Read [Security Docs](https://hackersshikkhok.com/tools/)" ),
                    array( 'label' => 'README Snippet', 'payload' => "## Quick Install\n\nRun `npm run build` then copy `dist/` cleanly." ),
                    array( 'label' => 'XSS Escape Verification', 'payload' => "# Safe Test\n\nThis **bold** line safely neutralizes <script>alert(1)</script> inline." ),
                ),
                'companions'   => array( 'html-beautifier', 'html-minifier', 'html-tag-stripper', 'text-to-file' ),
            ),

            // =================================================================
            // SECURITY & CRYPTOGRAPHY (31 TOOLS)
            // =================================================================
            'password-entropy-calculator' => array(
                'family'       => 'password_crypto',
                'diagram_kind' => 'crypto_stage',
                'headline'     => 'Password Information Entropy Calculator (Bits & Crack Time)',
                'rfc'          => 'Shannon Entropy H = L × log2(R) & NIST SP 800-63B',
                'aliases'      => array( 'password entropy bits calculator', 'nist 800-63b password entropy', 'check password randomness bits' ),
                'quick_answer' => 'Calculates the true cryptographic randomness of any password in Shannon bits (`L × log2(poolSize)`) purely in client memory—showing character pool breadth, exact bit-entropy, and practical brute-force resistance.',
                'why_matter'   => 'A 16-character lowercase word feels long to humans, yet carries far fewer combinations than a 16-character mixed passphrase. Quantifying bit entropy (`>= 80 bits` for admin vaults, `>= 128 bits` for encryption keys) replaces guesswork with real math.',
                'samples'      => array(
                    array( 'label' => 'High-Entropy Mixed', 'payload' => 'K9#vQ2!mZ8$pX4@nR7' ),
                    array( 'label' => 'Weak Pattern Example', 'payload' => 'Password123!' ),
                    array( 'label' => 'Diceware Passphrase', 'payload' => 'amber-socket-harbor-photon-quiver' ),
                ),
                'companions'   => array( 'password-generator', 'password-strength-meter', 'passphrase-generator', 'bcrypt-cost-calculator' ),
                'faqs'         => array(
                    array( 'q' => 'How many bits of entropy is considered uncrackable offline?', 'a' => 'Aim for at least 75–80+ bits for sensitive logins backed by strong KDFs (Argon2/Bcrypt), and 128+ bits for master encryption or API keys.' ),
                    array( 'q' => 'Is it safe to paste my real password here?', 'a' => 'Entropy calculation executes 100% inside browser JavaScript without network requests—though we still recommend testing an analogous structure rather than an active live banking credential.' ),
                ),
            ),
            'password-strength-meter' => array(
                'family'       => 'password_crypto',
                'diagram_kind' => 'crypto_stage',
                'headline'     => 'Offline Password Strength & Composition Auditor',
                'aliases'      => array( 'check password strength offline', 'password tester no upload' ),
                'samples'      => array(
                    array( 'label' => 'Strong Admin Key', 'payload' => 'H@ck3rSh1kkh0k#2026!Cyber' ),
                    array( 'label' => 'Weak Short String', 'payload' => 'dhaka123' ),
                    array( 'label' => 'Long Numeric PIN', 'payload' => '8492017463829104' ),
                ),
                'companions'   => array( 'password-entropy-calculator', 'password-generator', 'passphrase-generator' ),
            ),
            'passphrase-generator' => array(
                'family'       => 'password_crypto',
                'diagram_kind' => 'crypto_stage',
                'headline'     => 'Diceware Cryptographic Passphrase Generator (CSPRNG)',
                'rfc'          => 'EFF Diceware Word Selection via window.crypto.getRandomValues()',
                'aliases'      => array( 'memorable passphrase generator', 'diceware generator online', 'strong word password' ),
                'quick_answer' => 'Generates high-entropy multi-word passphrases using unbiased OS kernel randomness (`window.crypto.getRandomValues()`)—making master passwords easy to type on mobile phones while resisting brute-force cracking.',
                'samples'      => array(
                    array( 'label' => 'Generate New Batch', 'payload' => 'generate-diceware-batch' ),
                    array( 'label' => 'Custom Separator Seed', 'payload' => 'cyber-vault-seed' ),
                ),
                'companions'   => array( 'password-generator', 'password-entropy-calculator', 'uuid-generator' ),
            ),
            'password-generator' => array(
                'family'       => 'password_crypto',
                'diagram_kind' => 'crypto_stage',
                'headline'     => 'Cryptographic Password Generator (WebCrypto CSPRNG)',
                'rfc'          => 'W3C WebCrypto getRandomValues() Uniform Sampling',
                'aliases'      => array( 'random password generator', 'secure password maker csprng', 'পাসওয়ার্ড জেনারেটর' ),
                'quick_answer' => 'Creates batches of 5 unguessable random passwords directly in browser memory via `window.crypto.getRandomValues()`, computing exact Shannon entropy (8 to 64 chars) with zero server logs or storage.',
                'samples'      => array(
                    array( 'label' => '18 Chars (Standard)', 'payload' => '18' ),
                    array( 'label' => '24 Chars (Root / DB)', 'payload' => '24' ),
                    array( 'label' => '48 Chars (API Secret)', 'payload' => '48' ),
                ),
                'companions'   => array( 'passphrase-generator', 'password-entropy-calculator', 'uuid-generator', 'hmac-sha256-generator' ),
            ),
            'hash-generator' => array(
                'family'       => 'hashing',
                'diagram_kind' => 'crypto_stage',
                'headline'     => 'Multi-Algorithm Hash Generator (SHA-1, SHA-256, SHA-512)',
                'rfc'          => 'FIPS 180-4 Secure Hash Standard (WebCrypto SubtleCrypto)',
                'aliases'      => array( 'sha256 hash online', 'multi hash generator', 'checksum text online' ),
                'quick_answer' => 'Computes SHA-1 (160-bit), SHA-256 (256-bit), and SHA-512 (512-bit) hexadecimal digests simultaneously using native WebCrypto hardware-accelerated `crypto.subtle.digest()` directly in browser RAM.',
                'samples'      => array(
                    array( 'label' => 'Sample Payload', 'payload' => 'HackersShikkhok Security Verification 2026' ),
                    array( 'label' => 'JSON API Integrity', 'payload' => '{"event":"invoice.paid","amount":1500}' ),
                    array( 'label' => 'Bengali UTF-8 Hash', 'payload' => 'নিরাপদ বাংলাদেশ সাইবার ল্যাব' ),
                ),
                'companions'   => array( 'sha256-hash-generator', 'sha512-hash-generator', 'hmac-sha256-generator', 'hash-identifier-tool', 'js-sri-hash-generator' ),
            ),
            'md5-hash-generator' => array(
                'family'       => 'hashing',
                'diagram_kind' => 'crypto_stage',
                'headline'     => 'MD5 Hash Digest Generator (128-Bit Checksum)',
                'rfc'          => 'RFC 1321 MD5 Message-Digest Algorithm',
                'aliases'      => array( 'md5 generator online', 'md5 checksum calculator' ),
                'quick_answer' => 'Produces the exact 32-hex-character (128-bit) RFC 1321 MD5 digest for legacy file verification, cache keys, or database checksum parity—note MD5 is NOT collision-resistant and must never hash passwords or digital signatures.',
                'samples'      => array(
                    array( 'label' => 'Standard String', 'payload' => 'hackersshikkhok.com' ),
                    array( 'label' => 'Empty Checksum Test', 'payload' => 'check-digest-sample' ),
                ),
                'companions'   => array( 'sha256-hash-generator', 'hash-generator', 'hash-identifier-tool' ),
            ),
            'sha1-hash-generator' => array(
                'family'       => 'hashing',
                'diagram_kind' => 'crypto_stage',
                'headline'     => 'SHA-1 160-Bit Cryptographic Digest Generator',
                'rfc'          => 'FIPS 180-4 / Git Object Checksum (160-Bit)',
                'aliases'      => array( 'sha1 hash online', '40 char hex digest' ),
                'samples'      => array(
                    array( 'label' => 'Git-Style Blob Input', 'payload' => 'hackersshikkhok-commit-verification' ),
                    array( 'label' => 'Webhook Payload', 'payload' => 'event_id=98123&status=verified' ),
                ),
                'companions'   => array( 'sha256-hash-generator', 'hash-generator', 'hmac-sha256-generator' ),
            ),
            'sha256-hash-generator' => array(
                'family'       => 'hashing',
                'diagram_kind' => 'crypto_stage',
                'headline'     => 'SHA-256 Digest Calculator (FIPS 180-4 WebCrypto)',
                'rfc'          => 'FIPS 180-4 SHA-256 (64 Hex Characters / 256 Bits)',
                'aliases'      => array( 'sha256 generator', 'sha256 checksum online', 'শা-২৫৬ হ্যাশ' ),
                'quick_answer' => 'Generates collision-resistant 256-bit (64 hexadecimal char) SHA-256 digests locally via native browser `SubtleCrypto`, ideal for file integrity attestation, webhook signatures, and Content-Addressable IDs.',
                'samples'      => array(
                    array( 'label' => 'Verify String Digest', 'payload' => 'hello@hackersshikkhok.com' ),
                    array( 'label' => 'Config Checksum', 'payload' => 'HSTS=31536000;CSP=strict' ),
                ),
                'companions'   => array( 'hash-generator', 'sha512-hash-generator', 'hmac-sha256-generator', 'js-sri-hash-generator' ),
            ),
            'sha512-hash-generator' => array(
                'family'       => 'hashing',
                'diagram_kind' => 'crypto_stage',
                'headline'     => 'SHA-512 Digest Generator (512-Bit / 128 Hex)',
                'rfc'          => 'FIPS 180-4 SHA-512 (64-Bit Word Compression)',
                'aliases'      => array( 'sha512 hash generator online', '128 hex checksum' ),
                'samples'      => array(
                    array( 'label' => 'Artifact Integrity String', 'payload' => 'release-v5.1-verified-binary' ),
                    array( 'label' => 'Bengali UTF-8 Text', 'payload' => 'তথ্য নিরাপত্তা ও ক্রিপ্টোগ্রাফি' ),
                ),
                'companions'   => array( 'sha256-hash-generator', 'hash-generator', 'js-sri-hash-generator' ),
            ),
            'hmac-sha256-generator' => array(
                'family'       => 'hashing',
                'diagram_kind' => 'crypto_stage',
                'headline'     => 'HMAC-SHA256 Keyed Message Authentication Generator',
                'rfc'          => 'RFC 2104 Keyed-Hashing for Message Authentication',
                'aliases'      => array( 'hmac sha256 online', 'webhook signature generator', 'github stripe signature test' ),
                'quick_answer' => 'Computes RFC 2104 HMAC-SHA256 keyed digests for webhook signing (Stripe, GitHub, bKash/SSLCommerz callbacks) and API request authentication. Supply payload text or JSON `{ "key": "...", "text": "..." }`.',
                'samples'      => array(
                    array( 'label' => 'Default Key Signature', 'payload' => 'order_id=HS2026&amount=1500&currency=BDT' ),
                    array( 'label' => 'JSON Payload + Secret', 'payload' => '{"key":"whsec_demo_secret","text":"{\"event\":\"payment.success\",\"id\":42}"}' ),
                ),
                'companions'   => array( 'sha256-hash-generator', 'jwt-inspector-tool', 'js-sri-hash-generator' ),
            ),
            'hash-identifier-tool' => array(
                'family'       => 'hashing',
                'diagram_kind' => 'crypto_stage',
                'headline'     => 'Cryptographic Hash Format & Algorithm Identifier',
                'aliases'      => array( 'identify unknown hash', 'hash analyzer online', 'what hash type is this' ),
                'quick_answer' => 'Inspects unknown digest length, character alphabet, and modular crypt prefixes (`$2b$`, `$argon2id$`, hex length 32/40/64/128) to identify likely algorithms such as MD5, NTLM, SHA-1, SHA-256, SHA-512, or Bcrypt.',
                'samples'      => array(
                    array( 'label' => 'SHA-256 (64 Hex)', 'payload' => 'e3b0c44298fc1c149afbf4c8996fb92427ae41e4649b934ca495991b7852b855' ),
                    array( 'label' => 'MD5 / NTLM (32 Hex)', 'payload' => '5d41402abc4b2a76b9719d911017c592' ),
                    array( 'label' => 'Bcrypt MCF String', 'payload' => '$2y$12$R9h/cIPz0gi.URNNX3kh2OPST9/PgBkqquzi.Ss7KIUgO2t0jWMUW' ),
                ),
                'companions'   => array( 'bcrypt-hash-inspector', 'argon2-hash-identifier', 'hash-generator' ),
            ),
            'bcrypt-hash-inspector' => array(
                'family'       => 'hashing',
                'diagram_kind' => 'crypto_stage',
                'headline'     => 'Bcrypt Modular Crypt Hash Structure & Cost Inspector',
                'rfc'          => 'OpenBSD Eksblowfish Modular Crypt Format (`$2a$` / `$2b$` / `$2y$`)',
                'aliases'      => array( 'bcrypt decoder format check', 'check bcrypt cost rounds', 'inspect $2y$12$ hash' ),
                'samples'      => array(
                    array( 'label' => 'PHP $2y$ Cost 12', 'payload' => '$2y$12$R9h/cIPz0gi.URNNX3kh2OPST9/PgBkqquzi.Ss7KIUgO2t0jWMUW' ),
                    array( 'label' => 'Node $2b$ Cost 10', 'payload' => '$2b$10$N9qo8uLOickgx2ZMRZoMyeIjZAgcfl7p92ldGxad68LJZdL17lhWy' ),
                ),
                'companions'   => array( 'bcrypt-cost-calculator', 'argon2-hash-identifier', 'hash-identifier-tool' ),
            ),
            'bcrypt-cost-calculator' => array(
                'family'       => 'hashing',
                'diagram_kind' => 'crypto_stage',
                'headline'     => 'Bcrypt Work Factor (Cost) & Key-Stretching Iteration Calculator',
                'rfc'          => '2^cost Key Schedule Rounds (OWASP recommends Cost >= 10–12)',
                'aliases'      => array( 'bcrypt rounds calculator', 'bcrypt log_rounds latency', 'password kdf cost' ),
                'samples'      => array(
                    array( 'label' => 'Cost 12 (Recommended)', 'payload' => 'cost=12' ),
                    array( 'label' => 'Cost 10 (Fast API)', 'payload' => 'cost=10' ),
                    array( 'label' => 'Cost 14 (High Security)', 'payload' => 'cost=14' ),
                ),
                'companions'   => array( 'bcrypt-hash-inspector', 'argon2-hash-identifier', 'password-entropy-calculator' ),
            ),
            'argon2-hash-identifier' => array(
                'family'       => 'hashing',
                'diagram_kind' => 'crypto_stage',
                'headline'     => 'Argon2id / Argon2i / Argon2d Hash Parameter Inspector',
                'rfc'          => 'RFC 9106 Memory-Hard Key Derivation (PHC Format)',
                'aliases'      => array( 'parse argon2id hash string', 'inspect m= t= p= argon2' ),
                'samples'      => array(
                    array( 'label' => 'Argon2id OWASP Sample', 'payload' => '$argon2id$v=19$m=65536,t=3,p=4$c29tZXNhbHQ$RdescudvJCsgt3ub+b+dWRWJTmaaJObG' ),
                    array( 'label' => 'Argon2i Legacy Format', 'payload' => '$argon2i$v=19$m=16384,t=2,p=1$YWJjZGVmZ2g$1234567890abcdef' ),
                ),
                'companions'   => array( 'bcrypt-hash-inspector', 'bcrypt-cost-calculator', 'hash-identifier-tool' ),
            ),
            'jwt-inspector-tool' => array(
                'family'       => 'jwt',
                'diagram_kind' => 'crypto_stage',
                'headline'     => 'JWT Decoder & Claims Inspector (100% Offline in Browser)',
                'rfc'          => 'RFC 7519 JSON Web Token / RFC 7515 JWS',
                'aliases'      => array( 'jwt decoder online offline', 'decode bearer token', 'json web token debugger', 'জেডব্লিউটি টোকেন ডিকোডার' ),
                'quick_answer' => 'Splits dot-delimited JSON Web Tokens (`header.payload.signature`), decodes Base64URL claims directly inside browser JavaScript without network calls, displays token expiry timestamps, and highlights header algorithm posture safely.',
                'why_matter'   => 'Pasting live production OAuth `Authorization: Bearer` tokens or user session cookies into random cloud JWT websites leaks active credentials into third-party logs. Client-side decoding inspects claims safely with zero token exposure.',
                'samples'      => array(
                    array( 'label' => 'HS256 Auth Token', 'payload' => 'eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9.eyJzdWIiOiIxMDQ2MiIsIm5hbWUiOiJIYWNrZXJzU2hpa2tob2siLCJyb2xlIjoic2VjdXJpdHlfZW5naW5lZXIiLCJpYXQiOjE3MzAwMDAwMDB9.demo_signature_verify_offline' ),
                    array( 'label' => 'Alg:none Audit Vector', 'payload' => 'eyJhbGciOiJub25lIiwidHlwIjoiSldUIn0.eyJzdWIiOiJhZG1pbiIsIndhcm5pbmciOiJzaWduYXR1cmVfYnlwYXNzX3Rlc3QifQ.unsigned' ),
                ),
                'companions'   => array( 'base64-url-safe-codec', 'hmac-sha256-generator', 'json-formatter', 'unix-timestamp-converter', 'totp-secret-key-inspector' ),
                'faqs'         => array(
                    array( 'q' => 'Does decoding a JWT verify its cryptographic signature?', 'a' => 'No. Decoding only Base64URL-parses the Header and Payload claims. Signature verification always requires the server secret (`HS256`) or public key (`RS256`/`EdDSA`) on the verifying backend.' ),
                    array( 'q' => 'Why should I never put passwords inside JWT payloads?', 'a' => 'Standard signed JWTs (JWS) are Base64URL encoded, NOT encrypted. Anyone intercepting the token can read every claim in plaintext.' ),
                    array( 'q' => 'What is the `alg: none` JWT vulnerability?', 'a' => 'Legacy JWT libraries sometimes accepted `"alg":"none"` headers and skipped signature verification. Always enforce a strict server-side algorithm allowlist.' ),
                ),
            ),
            'totp-secret-key-inspector' => array(
                'family'       => 'jwt',
                'diagram_kind' => 'crypto_stage',
                'headline'     => 'TOTP 2FA Secret Key & otpauth:// URI Inspector',
                'rfc'          => 'RFC 6238 TOTP & Base32 Key Provisioning URI Spec',
                'aliases'      => array( 'otpauth uri parser', '2fa base32 secret checker', 'totp key length analyzer' ),
                'samples'      => array(
                    array( 'label' => 'Base32 Secret Key', 'payload' => 'JBSWY3DPEHPK3PXP' ),
                    array( 'label' => 'Full otpauth:// URI', 'payload' => 'otpauth://totp/HackersShikkhok:admin@hackersshikkhok.com?secret=JBSWY3DPEHPK3PXP&issuer=HackersShikkhok&digits=6&period=30' ),
                ),
                'companions'   => array( 'base32-encoder-decoder', 'jwt-inspector-tool', 'webauthn-passkey-guide' ),
            ),
            'js-sri-hash-generator' => array(
                'family'       => 'hashing',
                'diagram_kind' => 'crypto_stage',
                'headline'     => 'Subresource Integrity (SRI) Hash & CDN Script Tag Builder',
                'rfc'          => 'W3C Subresource Integrity (`sha256-`, `sha384-`, `sha512-`)',
                'aliases'      => array( 'sri hash generator online', 'cdn integrity attribute builder' ),
                'samples'      => array(
                    array( 'label' => 'JS Snippet Digest', 'payload' => "window.hsBoot=function(){return 'ok';};" ),
                    array( 'label' => 'CSS Token Payload', 'payload' => ":root{--brand:#0f766e;}" ),
                ),
                'companions'   => array( 'sha256-hash-generator', 'sha512-hash-generator', 'security-headers-audit' ),
            ),
            'security-headers-audit' => array(
                'family'       => 'web_security',
                'diagram_kind' => 'seo_crawler',
                'headline'     => 'HTTP Security Headers & Hardening Baseline Builder',
                'rfc'          => 'OWASP Secure Headers Project (CSP / HSTS / XFO / Referrer / Permissions)',
                'aliases'      => array( 'http security headers generator', 'owasp headers apache nginx' ),
                'samples'      => array(
                    array( 'label' => 'Strict Production Profile', 'payload' => "Strict-Transport-Security: max-age=31536000; includeSubDomains\nX-Frame-Options: SAMEORIGIN\nX-Content-Type-Options: nosniff" ),
                ),
                'companions'   => array( 'hsts-header-builder', 'referrer-policy-builder', 'permissions-policy-builder', 'http-headers-inspector', 'cors-header-generator' ),
            ),
            'hsts-header-builder' => array(
                'family'       => 'web_security',
                'diagram_kind' => 'seo_crawler',
                'headline'     => 'HSTS (Strict-Transport-Security) Header & Preload Builder',
                'rfc'          => 'RFC 6797 HTTP Strict Transport Security',
                'aliases'      => array( 'hsts preload generator', 'strict transport security header builder' ),
                'samples'      => array(
                    array( 'label' => '1-Year Preload Ready', 'payload' => 'max_age=31536000' ),
                    array( 'label' => '5-Minute Rollout Test', 'payload' => 'max_age=300' ),
                ),
                'companions'   => array( 'security-headers-audit', 'referrer-policy-builder', 'ssl-tls-cipher-suite-guide' ),
            ),
            'referrer-policy-builder' => array(
                'family'       => 'web_security',
                'diagram_kind' => 'seo_crawler',
                'headline'     => 'Referrer-Policy Privacy Header Configurator',
                'rfc'          => 'W3C Referrer Policy Spec (`strict-origin-when-cross-origin`)',
                'aliases'      => array( 'referrer policy generator', 'prevent url token leak header' ),
                'samples'      => array(
                    array( 'label' => 'Recommended Balanced', 'payload' => 'policy=strict-origin-when-cross-origin' ),
                    array( 'label' => 'Strict Same-Origin', 'payload' => 'policy=same-origin' ),
                    array( 'label' => 'Zero Referrer Leak', 'payload' => 'policy=no-referrer' ),
                ),
                'companions'   => array( 'security-headers-audit', 'permissions-policy-builder', 'hsts-header-builder' ),
            ),
            'permissions-policy-builder' => array(
                'family'       => 'web_security',
                'diagram_kind' => 'seo_crawler',
                'headline'     => 'Permissions-Policy Browser API Lock Header Builder',
                'rfc'          => 'W3C Permissions Policy Spec (Camera / Mic / Geo / Payment)',
                'aliases'      => array( 'permissions policy header generator', 'feature policy replacement' ),
                'samples'      => array(
                    array( 'label' => 'Lock Hardware APIs', 'payload' => 'camera=(), microphone=(), geolocation=(), payment=()' ),
                ),
                'companions'   => array( 'security-headers-audit', 'referrer-policy-builder', 'hsts-header-builder' ),
            ),
            'cors-header-generator' => array(
                'family'       => 'web_security',
                'diagram_kind' => 'seo_crawler',
                'headline'     => 'CORS Access-Control Response Header Generator',
                'rfc'          => 'WHATWG Fetch Standard CORS Protocol',
                'aliases'      => array( 'cors header generator nginx apache', 'access control allow origin builder' ),
                'samples'      => array(
                    array( 'label' => 'Exact Origin (Secure)', 'payload' => 'origin=https://hackersshikkhok.com&methods=GET,POST,OPTIONS' ),
                    array( 'label' => 'Public Read-Only API', 'payload' => 'origin=*&methods=GET,HEAD' ),
                ),
                'companions'   => array( 'cors-preflight-guide', 'security-headers-audit', 'http-headers-inspector' ),
            ),
            'cors-preflight-guide' => array(
                'family'       => 'web_security',
                'diagram_kind' => 'network_alu',
                'headline'     => 'CORS OPTIONS Preflight Diagnostics & Solver',
                'rfc'          => 'Fetch Spec Section 4.6 CORS-preflight (`OPTIONS` 204)',
                'aliases'      => array( 'fix cors preflight options error', 'blocked by cors policy solver' ),
                'samples'      => array(
                    array( 'label' => 'POST JSON Preflight', 'payload' => 'OPTIONS /wp-json/hackersshikkhok/v1/tools/execute Origin: https://app.hackersshikkhok.com' ),
                ),
                'companions'   => array( 'cors-header-generator', 'http-status-directory', 'http-headers-inspector' ),
            ),
            'security-txt-builder' => array(
                'family'       => 'web_security',
                'diagram_kind' => 'seo_crawler',
                'headline'     => 'RFC 9116 security.txt Vulnerability Disclosure File Builder',
                'rfc'          => 'IETF RFC 9116 (`/.well-known/security.txt`)',
                'aliases'      => array( 'security.txt generator rfc 9116', 'bug bounty contact file builder' ),
                'samples'      => array(
                    array( 'label' => 'Domain Security Desk', 'payload' => 'contact=mailto:security@hackersshikkhok.com' ),
                    array( 'label' => 'Custom Bug Portal', 'payload' => 'contact=https://hackersshikkhok.com/contact-us/' ),
                ),
                'companions'   => array( 'robots-txt-builder', 'security-headers-audit', 'owasp-top-10-reference' ),
            ),
            'xss-payload-sanitizer' => array(
                'family'       => 'web_security',
                'diagram_kind' => 'ast_transform',
                'headline'     => 'XSS HTML Context Escaper & Script Neutralization Tester',
                'rfc'          => 'OWASP XSS Prevention Cheat Sheet (Context Encoding)',
                'aliases'      => array( 'xss sanitizer test online', 'escape script tag html entity test' ),
                'samples'      => array(
                    array( 'label' => 'Event Handler Vector', 'payload' => '<img src=x onerror="alert(1)"><script>document.cookie</script>' ),
                    array( 'label' => 'SVG Onload Vector', 'payload' => '<svg onload="fetch(\'//evil.test\')">' ),
                ),
                'companions'   => array( 'html-entity-encoder', 'sqli-prevention-escaper', 'owasp-top-10-reference', 'security-headers-audit' ),
            ),
            'sqli-prevention-escaper' => array(
                'family'       => 'web_security',
                'diagram_kind' => 'ast_transform',
                'headline'     => 'SQL Injection (SQLi) Parameterized Query Escaping Reference',
                'rfc'          => 'OWASP A03 Injection Defense (Prepared Statements / Bind Params)',
                'aliases'      => array( 'prevent sql injection php pdo wpdb', 'prepared statement examples' ),
                'samples'      => array(
                    array( 'label' => 'Tautology Probe String', 'payload' => "admin' OR '1'='1' -- " ),
                    array( 'label' => 'UNION Test Input', 'payload' => "1 UNION SELECT username,password FROM users--" ),
                ),
                'companions'   => array( 'xss-payload-sanitizer', 'owasp-top-10-reference', 'url-security-analyzer' ),
            ),
            'owasp-top-10-reference' => array(
                'family'       => 'web_security',
                'diagram_kind' => 'seo_crawler',
                'headline'     => 'OWASP Top 10 Application Security Risks Quick Directory',
                'rfc'          => 'OWASP Top 10 Security Risk Standard (A01–A10)',
                'aliases'      => array( 'owasp top 10 cheatsheet', 'broken access control ssrf injection guide' ),
                'samples'      => array(
                    array( 'label' => 'Lookup Top 10 Matrix', 'payload' => 'OWASP Top 10 Checklist' ),
                ),
                'companions'   => array( 'xss-payload-sanitizer', 'sqli-prevention-escaper', 'security-headers-audit', 'jwt-inspector-tool' ),
            ),
            'url-security-analyzer' => array(
                'family'       => 'web_security',
                'diagram_kind' => 'seo_crawler',
                'headline'     => 'Phishing URL, IP Obfuscation & Open-Redirect Vector Inspector',
                'rfc'          => 'RFC 3986 URI Authority vs UserInfo Spoofing Audit',
                'aliases'      => array( 'check suspicious url phishing', 'inspect url open redirect @ symbol' ),
                'samples'      => array(
                    array( 'label' => 'UserInfo Spoof URL', 'payload' => 'https://hackersshikkhok.com@198.51.100.42/login?redirect=http://bad.example' ),
                    array( 'label' => 'Clean Verified URL', 'payload' => 'https://hackersshikkhok.com/tools/jwt-inspector-tool/' ),
                ),
                'companions'   => array( 'url-parser-tool', 'uri-component-decoder', 'xss-payload-sanitizer' ),
            ),
            'steganography-exif-checker' => array(
                'family'       => 'web_security',
                'diagram_kind' => 'codec_matrix',
                'headline'     => 'EXIF Comment & Embedded Payload Marker Inspector',
                'rfc'          => 'EXIF 2.32 / PNG tEXt Chunk Metadata Hygiene',
                'aliases'      => array( 'check hidden exif comment markers', 'image metadata privacy inspect' ),
                'samples'      => array(
                    array( 'label' => 'Header Marker Check', 'payload' => 'JPEG APP1 Exif GPSLatitude Comment=author' ),
                ),
                'companions'   => array( 'hex-string-converter', 'hash-generator', 'client-fingerprint-detector' ),
            ),
            'webauthn-passkey-guide' => array(
                'family'       => 'web_security',
                'diagram_kind' => 'crypto_stage',
                'headline'     => 'WebAuthn & FIDO2 Passwordless Passkey Architecture Reference',
                'rfc'          => 'W3C WebAuthn Level 3 & CTAP2 Hardware Authenticator Spec',
                'aliases'      => array( 'webauthn fido2 passkey spec', 'publickey credential creation options' ),
                'samples'      => array(
                    array( 'label' => 'Passkey Attestation Ref', 'payload' => 'WebAuthn FIDO2 public-key ECDSA P-256' ),
                ),
                'companions'   => array( 'totp-secret-key-inspector', 'jwt-inspector-tool', 'security-headers-audit' ),
            ),
            'client-fingerprint-detector' => array(
                'family'       => 'web_security',
                'diagram_kind' => 'ram_sandbox',
                'headline'     => 'Browser Privacy Entropy & Client Feature Surface Reference',
                'rfc'          => 'Privacy-Preserving Surface Entropy Model (Canvas / WebGL / Timezone)',
                'aliases'      => array( 'browser fingerprint vectors list', 'canvas audio entropy privacy' ),
                'samples'      => array(
                    array( 'label' => 'Entropy Factors List', 'payload' => 'Inspect browser fingerprint vectors' ),
                ),
                'companions'   => array( 'user-agent-parser-tool', 'referrer-policy-builder', 'permissions-policy-builder' ),
            ),
            'user-agent-parser-tool' => array(
                'family'       => 'web_security',
                'diagram_kind' => 'ast_transform',
                'headline'     => 'HTTP User-Agent String & Engine Classification Parser',
                'rfc'          => 'HTTP User-Agent Token Structure (RFC 9110)',
                'aliases'      => array( 'parse user agent string online', 'detect chrome mobile bot ua' ),
                'samples'      => array(
                    array( 'label' => 'Android Mobile Chrome', 'payload' => 'Mozilla/5.0 (Linux; Android 15; Pixel 9) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Mobile Safari/537.36' ),
                    array( 'label' => 'Desktop Firefox Linux', 'payload' => 'Mozilla/5.0 (X11; Ubuntu; Linux x86_64; rv:133.0) Gecko/20100101 Firefox/133.0' ),
                ),
                'companions'   => array( 'http-headers-inspector', 'client-fingerprint-detector', 'url-parser-tool' ),
            ),

            // =================================================================
            // WEB, JSON, HTML, CSS, JS, SVG (33 TOOLS)
            // =================================================================
            'json-formatter' => array(
                'family'       => 'json_data',
                'diagram_kind' => 'ast_transform',
                'headline'     => 'JSON Formatter, Pretty-Printer & Syntax Beautifier',
                'rfc'          => 'IETF RFC 8259 JSON Interchange Specification',
                'aliases'      => array( 'json formatter online', 'json beautifier utf8', 'pretty print json free', 'জেএসওন ফরম্যাটার' ),
                'quick_answer' => 'Formats compressed or single-line JSON payloads into cleanly indented, color-readable trees inside browser memory using native `JSON.parse()` + `JSON.stringify(obj, null, 2)` while flagging exact line/character syntax errors immediately.',
                'why_matter'   => 'API responses, package.json manifests, and database JSON columns ship minified without whitespace. Pretty-printing locally exposes missing commas, broken UTF-8 escapes, and nested array mistakes without pasting proprietary company JSON onto public servers.',
                'samples'      => array(
                    array( 'label' => 'Minified API Response', 'payload' => '{"platform":"HackersShikkhok","env":"production","zero_telemetry":true,"pillars":["tools","academy","forum"],"latency_ms":12}' ),
                    array( 'label' => 'Nested Course Schema', 'payload' => '{"course":{"id":"cyber-101","modules":[{"title":"Linux CLI","lessons":8},{"title":"Network Subnetting","lessons":6}]}}' ),
                    array( 'label' => 'Trailing Comma Error Test', 'payload' => "{\n  \"test\": true,\n}" ),
                ),
                'companions'   => array( 'json-validator', 'csv-json-converter', 'jwt-inspector-tool', 'text-diff-checker', 'html-beautifier' ),
                'faqs'         => array(
                    array( 'q' => 'Why does JSON reject trailing commas (`{"a":1,}`) when JavaScript allows them?', 'a' => 'RFC 8259 strictly forbids trailing commas and single-quoted keys (`\'a\'`) inside valid JSON documents. Remove the final comma before the closing `}` or `]` bracket.' ),
                    array( 'q' => 'Does JSON Formatter preserve Bengali text without converting to `\\u09ac` escapes?', 'a' => 'Yes! Native browser serialization keeps Bengali and international UTF-8 characters crisp and directly readable.' ),
                ),
            ),
            'json-validator' => array(
                'family'       => 'json_data',
                'diagram_kind' => 'ast_transform',
                'headline'     => 'Strict RFC 8259 JSON Syntax & Key-Count Validator',
                'rfc'          => 'RFC 8259 Strict JSON Grammar',
                'aliases'      => array( 'validate json syntax online', 'json lint free browser' ),
                'samples'      => array(
                    array( 'label' => 'Valid Object', 'payload' => '{"status":"ok","verified":true,"items":[1,2,3]}' ),
                    array( 'label' => 'Invalid Unquoted Key', 'payload' => '{status: "missing_quotes"}' ),
                ),
                'companions'   => array( 'json-formatter', 'csv-json-converter', 'sitemap-xml-validator' ),
            ),
            'html-beautifier' => array(
                'family'       => 'web_html',
                'diagram_kind' => 'ast_transform',
                'headline'     => 'HTML5 Beautifier & Semantic Indentation Formatter',
                'aliases'      => array( 'format messy html online', 'html pretty print dom' ),
                'samples'      => array(
                    array( 'label' => 'Compressed Card HTML', 'payload' => '<section class="card"><h2>HackersShikkhok Lab</h2><p>Clean &amp; semantic HTML5 markup example.</p><a href="https://hackersshikkhok.com/tools/">Open Tools</a></section>' ),
                ),
                'companions'   => array( 'html-minifier', 'html-validator', 'css-beautifier', 'js-beautifier' ),
            ),
            'html-minifier' => array(
                'family'       => 'web_html',
                'diagram_kind' => 'ast_transform',
                'headline'     => 'HTML Payload Minifier & Whitespace Compressor',
                'aliases'      => array( 'minify html online', 'compress html bytes' ),
                'samples'      => array(
                    array( 'label' => 'Multi-Line Markup', 'payload' => "<!-- Comment removed -->\n<div class=\"box\">\n  <h1>  Clean   Title  </h1>\n  <p>Compact output.</p>\n</div>" ),
                ),
                'companions'   => array( 'html-beautifier', 'css-minifier', 'js-minifier', 'web-vitals-calculator' ),
            ),
            'html-validator' => array(
                'family'       => 'web_html',
                'diagram_kind' => 'ast_transform',
                'headline'     => 'HTML5 Unclosed Tag & Nesting Structural Validator',
                'aliases'      => array( 'check unclosed html tags', 'html syntax auditor' ),
                'samples'      => array(
                    array( 'label' => 'Valid HTML5 Section', 'payload' => '<article><h1>Security Guide</h1><p>Valid nested block.<br><img src="/img.png" alt="Demo"></p></article>' ),
                    array( 'label' => 'Unclosed Div Bug', 'payload' => '<section><div class="broken"><p>Missing closing div!</p></section>' ),
                ),
                'companions'   => array( 'html-beautifier', 'meta-heading-auditor', 'html-link-extractor' ),
            ),
            'html-table-generator' => array(
                'family'       => 'web_html',
                'diagram_kind' => 'ast_transform',
                'headline'     => 'CSV / Pipe-Delimited Data to Accessible HTML Table Generator',
                'aliases'      => array( 'csv to html table online', 'generate escaped html table' ),
                'samples'      => array(
                    array( 'label' => 'CSV Rows', 'payload' => "Tool,Category,Privacy\nTXT Maker,Text & Docs,Browser RAM\nJWT Inspector,Security,Offline\nCIDR Calc,Network,Bitwise" ),
                    array( 'label' => 'Pipe-Separated Table', 'payload' => "Port | Protocol | Usage\n443 | HTTPS | TLS Web\n22 | SSH | Encrypted Shell" ),
                ),
                'companions'   => array( 'csv-json-converter', 'html-beautifier', 'html-entity-encoder' ),
            ),
            'html-entity-encoder' => array(
                'family'       => 'web_html',
                'diagram_kind' => 'codec_matrix',
                'headline'     => 'HTML Special Character Entity Encoder (&lt; &gt; &amp;)',
                'aliases'      => array( 'escape html code entities', 'convert angle brackets to &lt;' ),
                'samples'      => array(
                    array( 'label' => 'HTML Code Snippet', 'payload' => '<script>const tag = "HackersShikkhok & Labs";</script>' ),
                ),
                'companions'   => array( 'html-entity-decoder', 'xss-payload-sanitizer', 'ascii-entity-converter' ),
            ),
            'html-entity-decoder' => array(
                'family'       => 'web_html',
                'diagram_kind' => 'codec_matrix',
                'headline'     => 'HTML Entity Decoder (&amp;lt; &amp;#39; to Plain Characters)',
                'aliases'      => array( 'decode html entities online', 'unescape &amp; &quot;' ),
                'samples'      => array(
                    array( 'label' => 'Escaped Markup', 'payload' => '&lt;h2&gt;HackersShikkhok &amp; &quot;Cyber Lab&quot;&lt;/h2&gt;' ),
                ),
                'companions'   => array( 'html-entity-encoder', 'uri-component-decoder', 'html-tag-stripper' ),
            ),
            'html-tag-stripper' => array(
                'family'       => 'web_html',
                'diagram_kind' => 'ast_transform',
                'headline'     => 'HTML Tag Stripper & Clean Plain-Text Extractor',
                'aliases'      => array( 'remove html tags extract text', 'strip tags online' ),
                'samples'      => array(
                    array( 'label' => 'Rich HTML Markup', 'payload' => '<div class="post"><h2>Title</h2><p>Keep <strong>only clean text</strong> from rich HTML.</p></div>' ),
                ),
                'companions'   => array( 'html-link-extractor', 'html-entity-decoder', 'word-counter', 'text-to-file' ),
            ),
            'html-link-extractor' => array(
                'family'       => 'web_html',
                'diagram_kind' => 'ast_transform',
                'headline'     => 'HTML Anchor & Hyperlink URL Extractor (DOMParser)',
                'aliases'      => array( 'extract all href links from html', 'anchor text url scraper' ),
                'samples'      => array(
                    array( 'label' => 'Page Anchor HTML', 'payload' => '<nav><a href="https://hackersshikkhok.com/">Home</a> <a href="https://hackersshikkhok.com/tools/">Tools</a> <a href="/courses/">Courses</a></nav>' ),
                ),
                'companions'   => array( 'html-tag-stripper', 'meta-heading-auditor', 'url-parser-tool' ),
            ),
            'css-minifier' => array(
                'family'       => 'web_css',
                'diagram_kind' => 'ast_transform',
                'headline'     => 'CSS Minifier & Stylesheet Byte Compressor',
                'aliases'      => array( 'minify css online free', 'compress stylesheet whitespace' ),
                'samples'      => array(
                    array( 'label' => 'Theme Card Stylesheet', 'payload' => "/* Card Surface */\n.hs-card {\n  background: #0f172a;\n  border: 1px solid #1e293b;\n  border-radius: 12px;\n  padding: 20px;\n}" ),
                ),
                'companions'   => array( 'css-beautifier', 'html-minifier', 'js-minifier', 'web-vitals-calculator' ),
            ),
            'css-beautifier' => array(
                'family'       => 'web_css',
                'diagram_kind' => 'ast_transform',
                'headline'     => 'Minified CSS Unpacker & Stylesheet Beautifier',
                'aliases'      => array( 'format minified css', 'unminify css readable' ),
                'samples'      => array(
                    array( 'label' => 'Compressed CSS Rule', 'payload' => '.btn{display:inline-flex;align-items:center;padding:10px 18px;border-radius:8px;color:#fff;background:#0f766e}' ),
                ),
                'companions'   => array( 'css-minifier', 'html-beautifier', 'js-beautifier' ),
            ),
            'css-gradient-generator' => array(
                'family'       => 'web_css',
                'diagram_kind' => 'ast_transform',
                'headline'     => 'CSS Linear Gradient Studio & Live Color Preview',
                'aliases'      => array( 'css gradient generator online', 'linear gradient code builder' ),
                'samples'      => array(
                    array( 'label' => 'Teal -> Indigo Accent', 'payload' => 'color1=#0F766E&color2=#4338CA&angle=135' ),
                    array( 'label' => 'Dark Slate Hero', 'payload' => 'color1=#0F172A&color2=#1E293B&angle=180' ),
                ),
                'companions'   => array( 'color-contrast-checker', 'css-box-shadow-generator', 'css-glassmorphism-generator' ),
            ),
            'css-box-shadow-generator' => array(
                'family'       => 'web_css',
                'diagram_kind' => 'ast_transform',
                'headline'     => 'CSS Box Shadow & Card Elevation Builder',
                'aliases'      => array( 'css box shadow generator', 'elevation shadow css preview' ),
                'samples'      => array(
                    array( 'label' => 'Soft Card Elevation', 'payload' => 'x=0&y=12&blur=28&spread=-6&color=rgba(15,23,42,0.18)' ),
                    array( 'label' => 'Subtle Focus Ring', 'payload' => 'x=0&y=4&blur=14&spread=0&color=rgba(15,118,110,0.28)' ),
                ),
                'companions'   => array( 'css-border-radius-generator', 'css-glassmorphism-generator', 'css-gradient-generator' ),
            ),
            'css-glassmorphism-generator' => array(
                'family'       => 'web_css',
                'diagram_kind' => 'ast_transform',
                'headline'     => 'CSS Backdrop-Filter Glassmorphism UI Generator',
                'aliases'      => array( 'css glassmorphism generator', 'backdrop filter blur rgba' ),
                'samples'      => array(
                    array( 'label' => 'Frosted Header Card', 'payload' => 'blur=16&opacity=0.22' ),
                    array( 'label' => 'Subtle Light Overlay', 'payload' => 'blur=10&opacity=0.65' ),
                ),
                'companions'   => array( 'css-box-shadow-generator', 'css-gradient-generator', 'css-border-radius-generator' ),
            ),
            'css-border-radius-generator' => array(
                'family'       => 'web_css',
                'diagram_kind' => 'ast_transform',
                'headline'     => 'CSS Asymmetric Corner & Border-Radius Shaper',
                'aliases'      => array( 'css border radius generator', 'rounded corner css builder' ),
                'samples'      => array(
                    array( 'label' => 'Asymmetric Card', 'payload' => 'tl=16&tr=8&br=24&bl=12' ),
                    array( 'label' => 'Uniform 14px Radius', 'payload' => 'tl=14&tr=14&br=14&bl=14' ),
                ),
                'companions'   => array( 'css-box-shadow-generator', 'css-button-generator', 'css-glassmorphism-generator' ),
            ),
            'css-flexbox-playground' => array(
                'family'       => 'web_css',
                'diagram_kind' => 'ast_transform',
                'headline'     => 'CSS Flexbox Layout & Alignment Code Generator',
                'aliases'      => array( 'flexbox css generator', 'justify content align items helper' ),
                'samples'      => array(
                    array( 'label' => 'Header Nav Row', 'payload' => 'dir=row&justify=space-between&align=center&gap=20' ),
                    array( 'label' => 'Centered Stack', 'payload' => 'dir=column&justify=center&align=center&gap=12' ),
                ),
                'companions'   => array( 'css-grid-generator', 'css-button-generator', 'css-clamp-calculator' ),
            ),
            'css-grid-generator' => array(
                'family'       => 'web_css',
                'diagram_kind' => 'ast_transform',
                'headline'     => 'CSS Grid Responsive Columns & Gap Generator',
                'aliases'      => array( 'css grid generator minmax', 'grid-template-columns calculator' ),
                'samples'      => array(
                    array( 'label' => '3-Column Bento Grid', 'payload' => 'cols=3&gap=20' ),
                    array( 'label' => '4-Column Card Strip', 'payload' => 'cols=4&gap=16' ),
                ),
                'companions'   => array( 'css-flexbox-playground', 'css-units-converter', 'css-clamp-calculator' ),
            ),
            'css-button-generator' => array(
                'family'       => 'web_css',
                'diagram_kind' => 'ast_transform',
                'headline'     => 'Accessible CSS Button Style & Hover State Builder',
                'aliases'      => array( 'css button generator', 'accessible button css code' ),
                'samples'      => array(
                    array( 'label' => 'Teal Primary CTA', 'payload' => 'bg=#0F766E&color=#FFFFFF&radius=8' ),
                    array( 'label' => 'Indigo Academy CTA', 'payload' => 'bg=#4338CA&color=#FFFFFF&radius=10' ),
                ),
                'companions'   => array( 'color-contrast-checker', 'css-border-radius-generator', 'css-flexbox-playground' ),
            ),
            'css-animation-generator' => array(
                'family'       => 'web_css',
                'diagram_kind' => 'ast_transform',
                'headline'     => 'CSS Keyframes & GPU-Composited Animation Generator',
                'aliases'      => array( 'css keyframes generator', 'smooth transform opacity animation' ),
                'samples'      => array(
                    array( 'label' => 'Subtle Settle Fade', 'payload' => 'name=subtle-settle&duration=0.4' ),
                    array( 'label' => 'Slow Pulse Cycle', 'payload' => 'name=pulse-ring&duration=1.8' ),
                ),
                'companions'   => array( 'css-beautifier', 'css-minifier', 'web-vitals-calculator' ),
            ),
            'css-text-shadow-generator' => array(
                'family'       => 'web_css',
                'diagram_kind' => 'ast_transform',
                'headline'     => 'CSS Multi-Layer Text-Shadow Builder',
                'aliases'      => array( 'css text shadow generator', 'layered text shadow code' ),
                'samples'      => array(
                    array( 'label' => 'Subtle Readability Lift', 'payload' => 'color=rgba(15,23,42,0.35)' ),
                    array( 'label' => 'Teal Highlight', 'payload' => 'color=#14B8A6' ),
                ),
                'companions'   => array( 'css-box-shadow-generator', 'color-contrast-checker', 'css-font-loader-generator' ),
            ),
            'css-font-loader-generator' => array(
                'family'       => 'web_css',
                'diagram_kind' => 'ast_transform',
                'headline'     => 'CSS @font-face WOFF2 Rule & font-display: swap Builder',
                'aliases'      => array( 'css font-face generator woff2', 'zero cls font swap css' ),
                'samples'      => array(
                    array( 'label' => 'Plus Jakarta Sans WOFF2', 'payload' => 'family=Plus Jakarta Sans&url=/assets/fonts/plus-jakarta-sans.woff2' ),
                    array( 'label' => 'JetBrains Mono Code Font', 'payload' => 'family=JetBrains Mono&url=/assets/fonts/jetbrains-mono.woff2' ),
                ),
                'companions'   => array( 'web-vitals-calculator', 'css-clamp-calculator', 'css-units-converter' ),
            ),
            'css-units-converter' => array(
                'family'       => 'web_css',
                'diagram_kind' => 'ram_sandbox',
                'headline'     => 'CSS PX to REM, EM, % & PT Unit Converter',
                'aliases'      => array( 'px to rem converter', 'css font unit calculator' ),
                'samples'      => array(
                    array( 'label' => '18px Body -> REM', 'payload' => '18' ),
                    array( 'label' => '24px Heading -> REM', 'payload' => '24' ),
                    array( 'label' => '14px Base 16 -> REM', 'payload' => '14' ),
                ),
                'companions'   => array( 'css-clamp-calculator', 'css-font-loader-generator', 'css-grid-generator' ),
            ),
            'css-clamp-calculator' => array(
                'family'       => 'web_css',
                'diagram_kind' => 'ram_sandbox',
                'headline'     => 'Fluid CSS clamp() Responsive Typography Slope Calculator',
                'rfc'          => 'CSS Values Level 4 `clamp(min, yIntercept + slope*vw, max)`',
                'aliases'      => array( 'css clamp calculator fluid font', 'responsive font size clamp rem vw' ),
                'samples'      => array(
                    array( 'label' => 'Hero Title (32px -> 56px)', 'payload' => 'min_px=32&max_px=56&min_vw=360&max_vw=1280' ),
                    array( 'label' => 'Article H2 (20px -> 32px)', 'payload' => 'min_px=20&max_px=32&min_vw=375&max_vw=1200' ),
                ),
                'companions'   => array( 'css-units-converter', 'css-font-loader-generator', 'css-grid-generator' ),
            ),
            'js-beautifier' => array(
                'family'       => 'web_js',
                'diagram_kind' => 'ast_transform',
                'headline'     => 'JavaScript Code Beautifier & Indentation Cleaner',
                'aliases'      => array( 'format minified javascript online', 'js unminify indent' ),
                'samples'      => array(
                    array( 'label' => 'Single-Line JS Helper', 'payload' => "function verifyToken(t){if(!t||t.length<16){return false;}return t.split('.').length===3;}" ),
                ),
                'companions'   => array( 'js-minifier', 'js-ast-token-counter', 'json-formatter', 'html-beautifier' ),
            ),
            'js-minifier' => array(
                'family'       => 'web_js',
                'diagram_kind' => 'ast_transform',
                'headline'     => 'JavaScript Comment Stripper & Size Minifier',
                'aliases'      => array( 'minify js online', 'strip javascript comments compress' ),
                'samples'      => array(
                    array( 'label' => 'Commented Function', 'payload' => "// Strip inline comments\nfunction sum(a, b) {\n  /* return total */\n  return a + b;\n}" ),
                ),
                'companions'   => array( 'js-beautifier', 'css-minifier', 'html-minifier', 'js-sri-hash-generator' ),
            ),
            'js-event-keycode-inspector' => array(
                'family'       => 'web_js',
                'diagram_kind' => 'ram_sandbox',
                'headline'     => 'JavaScript KeyboardEvent key / code / which Inspector',
                'aliases'      => array( 'javascript keycode finder', 'keyboard event code lookup' ),
                'samples'      => array(
                    array( 'label' => 'Key A', 'payload' => 'A' ),
                    array( 'label' => 'Enter Key', 'payload' => 'Enter' ),
                ),
                'companions'   => array( 'ascii-entity-converter', 'js-cookie-parser', 'js-storage-helper' ),
            ),
            'js-cookie-parser' => array(
                'family'       => 'web_js',
                'diagram_kind' => 'ast_transform',
                'headline'     => 'HTTP & document.cookie Key-Value Header Parser',
                'aliases'      => array( 'parse cookie header string', 'document.cookie to json' ),
                'samples'      => array(
                    array( 'label' => 'Sample Session Cookies', 'payload' => 'hs_theme=dark; wordpress_test_cookie=WP%20Cookie%20check; hs_lang=en' ),
                ),
                'companions'   => array( 'http-headers-inspector', 'js-storage-helper', 'uri-component-decoder' ),
            ),
            'js-storage-helper' => array(
                'family'       => 'web_js',
                'diagram_kind' => 'ram_sandbox',
                'headline'     => 'Browser localStorage Payload Size & 5MB Quota Estimator',
                'aliases'      => array( 'check localstorage quota usage', 'validate storage json' ),
                'samples'      => array(
                    array( 'label' => 'Draft State JSON', 'payload' => '{"theme":"light","recent":["text-to-file","json-formatter"]}' ),
                ),
                'companions'   => array( 'json-validator', 'js-cookie-parser', 'text-to-file' ),
            ),
            'js-ast-token-counter' => array(
                'family'       => 'web_js',
                'diagram_kind' => 'ast_transform',
                'headline'     => 'JavaScript Lexical Token & Unique Identifier Counter',
                'aliases'      => array( 'count javascript tokens', 'js lexical analyzer online' ),
                'samples'      => array(
                    array( 'label' => 'Auth Helper Code', 'payload' => 'const calc = (x, y) => { const total = x + y; return total * 2; };' ),
                ),
                'companions'   => array( 'js-beautifier', 'js-minifier', 'word-counter' ),
            ),
            'svg-path-optimizer' => array(
                'family'       => 'web_html',
                'diagram_kind' => 'ast_transform',
                'headline'     => 'Inline SVG Markup Whitespace & Path Optimizer',
                'aliases'      => array( 'optimize svg code online', 'shrink inline svg size' ),
                'samples'      => array(
                    array( 'label' => 'Verbose Vector Path', 'payload' => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24"><path   d="M 12  2 L 20  7 V 17 L 12  22 L 4 17 V 7 Z"  /></svg>' ),
                ),
                'companions'   => array( 'svg-to-css-datauri', 'data-uri-generator', 'html-minifier' ),
            ),
            'svg-to-css-datauri' => array(
                'family'       => 'web_css',
                'diagram_kind' => 'codec_matrix',
                'headline'     => 'Inline SVG to URL-Encoded CSS background-image Converter',
                'aliases'      => array( 'svg to css background url', 'encode svg data uri css' ),
                'samples'      => array(
                    array( 'label' => 'Simple Checkmark SVG', 'payload' => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24"><path fill="none" stroke="#0F766E" stroke-width="2" d="M5 13l4 4L19 7"/></svg>' ),
                ),
                'companions'   => array( 'svg-path-optimizer', 'data-uri-generator', 'css-minifier' ),
            ),
            'favicon-ico-generator' => array(
                'family'       => 'web_html',
                'diagram_kind' => 'seo_crawler',
                'headline'     => 'Multi-Device Favicon & Apple Touch Icon <link> Tag Generator',
                'aliases'      => array( 'favicon html head tags generator', 'apple-touch-icon link builder' ),
                'samples'      => array(
                    array( 'label' => 'Standard Head Suite', 'payload' => 'Generate complete desktop/iOS/Android favicon tags' ),
                ),
                'companions'   => array( 'meta-tag-generator', 'open-graph-generator', 'svg-path-optimizer' ),
            ),

            // =================================================================
            // ENCODERS, CIPHERS & DATA PARSERS (15 TOOLS)
            // =================================================================
            'base64-url-safe-codec' => array(
                'family'       => 'encoding',
                'diagram_kind' => 'codec_matrix',
                'headline'     => 'Base64URL Safe Encoder & Decoder (RFC 4648 §5)',
                'rfc'          => 'IETF RFC 4648 Section 5 (`-` / `_` URL-Safe Alphabet)',
                'aliases'      => array( 'base64url encode decode online', 'jwt base64url decoder', 'url safe base64 utf8' ),
                'quick_answer' => 'Encodes and decodes URL-safe RFC 4648 Base64 strings (`+` mapped to `-`, `/` mapped to `_`, padding `=` trimmed) cleanly across multi-byte UTF-8 text without corrupting URL query strings, OAuth state tokens, or JWT segments.',
                'samples'      => array(
                    array( 'label' => 'Encode UTF-8 JSON', 'payload' => '{"user":"hackersshikkhok","scope":"read:tools"}' ),
                    array( 'label' => 'Decode Base64URL Token', 'payload' => 'eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9' ),
                    array( 'label' => 'Bengali UTF-8 String', 'payload' => 'হ্যাকার্সশিক্ষক সিকিউর কোডেক' ),
                ),
                'companions'   => array( 'jwt-inspector-tool', 'base32-encoder-decoder', 'uri-component-encoder', 'hex-string-converter' ),
            ),
            'base32-encoder-decoder' => array(
                'family'       => 'encoding',
                'diagram_kind' => 'codec_matrix',
                'headline'     => 'RFC 4648 Base32 Encoder & Decoder (TOTP 2FA Format)',
                'rfc'          => 'IETF RFC 4648 Base32 (`A-Z`, `2-7` Case-Insensitive Alphabet)',
                'aliases'      => array( 'base32 encode decode online', 'totp base32 decoder' ),
                'samples'      => array(
                    array( 'label' => 'Encode Secret String', 'payload' => 'Hello!Hackers' ),
                    array( 'label' => 'Decode TOTP Key', 'payload' => 'JBSWY3DPEHPK3PXP' ),
                ),
                'companions'   => array( 'totp-secret-key-inspector', 'base64-url-safe-codec', 'hex-string-converter' ),
            ),
            'uri-component-encoder' => array(
                'family'       => 'encoding',
                'diagram_kind' => 'codec_matrix',
                'headline'     => 'JavaScript encodeURIComponent() Query String Encoder',
                'rfc'          => 'RFC 3986 Percent-Encoding (`%XX` Hex Octets)',
                'aliases'      => array( 'url encode online percent encoding', 'encodeuricomponent tester' ),
                'samples'      => array(
                    array( 'label' => 'Redirect URL Parameter', 'payload' => 'https://hackersshikkhok.com/search?q=json & jwt' ),
                    array( 'label' => 'Bengali Search Query', 'payload' => 'সাইবার সিকিউরিটি কোর্স' ),
                ),
                'companions'   => array( 'uri-component-decoder', 'url-parser-tool', 'base64-url-safe-codec' ),
            ),
            'uri-component-decoder' => array(
                'family'       => 'encoding',
                'diagram_kind' => 'codec_matrix',
                'headline'     => 'Percent-Encoded URL & Query String Decoder',
                'rfc'          => 'RFC 3986 UTF-8 Percent-Decoding',
                'aliases'      => array( 'url decode online', 'decode %20 %3F bangla url' ),
                'samples'      => array(
                    array( 'label' => 'Encoded URL String', 'payload' => 'https%3A%2F%2Fhackersshikkhok.com%2F%3Fs%3Djson%2Bformatter' ),
                ),
                'companions'   => array( 'uri-component-encoder', 'url-parser-tool', 'url-security-analyzer' ),
            ),
            'url-parser-tool' => array(
                'family'       => 'encoding',
                'diagram_kind' => 'ast_transform',
                'headline'     => 'URL Scheme, Authority, Path & Query Parameter Breakdown Parser',
                'rfc'          => 'WHATWG URL Living Standard / RFC 3986',
                'aliases'      => array( 'parse url query params json', 'inspect tracking parameters' ),
                'samples'      => array(
                    array( 'label' => 'Tracked URL', 'payload' => 'https://hackersshikkhok.com:443/tools/text-to-file/?utm_source=google&ref=search#hs-diagram' ),
                ),
                'companions'   => array( 'url-security-analyzer', 'uri-component-decoder', 'meta-canonical-checker' ),
            ),
            'ascii-entity-converter' => array(
                'family'       => 'encoding',
                'diagram_kind' => 'codec_matrix',
                'headline'     => 'ASCII Character Code Decimal & Hexadecimal Table Converter',
                'aliases'      => array( 'text to ascii code decimal hex', 'charcode converter online' ),
                'samples'      => array(
                    array( 'label' => 'Code Characters', 'payload' => '<script>HS2026</script>' ),
                ),
                'companions'   => array( 'hex-string-converter', 'html-entity-encoder', 'text-to-binary-converter' ),
            ),
            'hex-string-converter' => array(
                'family'       => 'encoding',
                'diagram_kind' => 'codec_matrix',
                'headline'     => 'UTF-8 Text <-> Hexadecimal Byte Stream Converter',
                'aliases'      => array( 'hex to text decoder', 'string to hex utf8 bytes' ),
                'samples'      => array(
                    array( 'label' => 'Text -> Hex Bytes', 'payload' => 'HackersShikkhok' ),
                    array( 'label' => 'Hex -> UTF-8 Text', 'payload' => '48 61 63 6b 65 72 73 53 68 69 6b 6b 68 6f 6b' ),
                ),
                'companions'   => array( 'text-to-binary-converter', 'binary-to-text-converter', 'ascii-entity-converter', 'base64-url-safe-codec' ),
            ),
            'data-uri-generator' => array(
                'family'       => 'encoding',
                'diagram_kind' => 'codec_matrix',
                'headline'     => 'Base64 Data URI Builder (`data:text/html;base64,...`)',
                'rfc'          => 'RFC 2397 The "data" URL scheme',
                'aliases'      => array( 'convert text or svg to data uri', 'base64 data url generator' ),
                'samples'      => array(
                    array( 'label' => 'Inline HTML Snippet', 'payload' => '<h1>HackersShikkhok Test Payload</h1>' ),
                ),
                'companions'   => array( 'svg-to-css-datauri', 'base64-url-safe-codec', 'html-entity-encoder' ),
            ),
            'binary-to-text-converter' => array(
                'family'       => 'encoding',
                'diagram_kind' => 'codec_matrix',
                'headline'     => '8-Bit Binary Byte Sequence to ASCII / UTF-8 Text Decoder',
                'aliases'      => array( 'binary to text translator', '01001000 binary decoder' ),
                'samples'      => array(
                    array( 'label' => 'Hello in 8-Bit Binary', 'payload' => '01001000 01100101 01101100 01101100 01101111' ),
                ),
                'companions'   => array( 'text-to-binary-converter', 'hex-string-converter', 'ipv4-to-binary-converter' ),
            ),
            'text-to-binary-converter' => array(
                'family'       => 'encoding',
                'diagram_kind' => 'codec_matrix',
                'headline'     => 'Plain Text to 8-Bit Binary Bits Encoder',
                'aliases'      => array( 'text to binary converter online', 'ascii to 01 bits' ),
                'samples'      => array(
                    array( 'label' => 'Standard Word', 'payload' => 'Cyber' ),
                    array( 'label' => 'Network Prefix', 'payload' => 'HS-2026' ),
                ),
                'companions'   => array( 'binary-to-text-converter', 'hex-string-converter', 'ascii-entity-converter' ),
            ),
            'morse-code-generator' => array(
                'family'       => 'encoding',
                'diagram_kind' => 'codec_matrix',
                'headline'     => 'ITU International Morse Code Dots & Dashes Translator',
                'rfc'          => 'ITU-R M.1677-1 International Morse Code Standard',
                'aliases'      => array( 'text to morse code translator', 'sos morse code online' ),
                'samples'      => array(
                    array( 'label' => 'SOS Distress', 'payload' => 'SOS HACKERS SHIKKHOK' ),
                ),
                'companions'   => array( 'caesar-cipher-tool', 'rot13-encoder-decoder', 'text-to-binary-converter' ),
            ),
            'caesar-cipher-tool' => array(
                'family'       => 'encoding',
                'diagram_kind' => 'codec_matrix',
                'headline'     => 'Caesar Shift Substitution Cipher Encoder & Brute-Force Lab',
                'aliases'      => array( 'caesar cipher shift decoder', 'rot shift cipher ctf' ),
                'samples'      => array(
                    array( 'label' => 'Shift +3 Standard', 'payload' => 'HackersShikkhok Defense Lab' ),
                    array( 'label' => 'Negative Shift (-3 Decode)', 'payload' => 'shift=-3&text=KdfnhuvVklkknrn' ),
                ),
                'companions'   => array( 'rot13-encoder-decoder', 'atbash-cipher-tool', 'vigenere-cipher-tool' ),
            ),
            'rot13-encoder-decoder' => array(
                'family'       => 'encoding',
                'diagram_kind' => 'codec_matrix',
                'headline'     => 'Symmetric ROT13 Alphabetical Rotation Encoder & Decoder',
                'aliases'      => array( 'rot13 decoder online', 'ctf rot13 solver' ),
                'samples'      => array(
                    array( 'label' => 'ROT13 Decode Sample', 'payload' => 'UnpxrefFuvxxubx Plore Yno' ),
                ),
                'companions'   => array( 'caesar-cipher-tool', 'atbash-cipher-tool', 'base64-url-safe-codec' ),
            ),
            'atbash-cipher-tool' => array(
                'family'       => 'encoding',
                'diagram_kind' => 'codec_matrix',
                'headline'     => 'Atbash Alphabet Reversal Monoalphabetic Cipher',
                'aliases'      => array( 'atbash cipher decoder online', 'a-z reverse cipher ctf' ),
                'samples'      => array(
                    array( 'label' => 'Symmetric Mirror Test', 'payload' => 'SzxpvihHsroolp' ),
                ),
                'companions'   => array( 'caesar-cipher-tool', 'rot13-encoder-decoder', 'vigenere-cipher-tool' ),
            ),
            'vigenere-cipher-tool' => array(
                'family'       => 'encoding',
                'diagram_kind' => 'codec_matrix',
                'headline'     => 'Vigenère Polyalphabetic Keyword Cipher Tool',
                'aliases'      => array( 'vigenere cipher encoder with key', 'polyalphabetic ctf cipher' ),
                'samples'      => array(
                    array( 'label' => 'Encrypt With Key CYBER', 'payload' => 'key=CYBER&text=ATTACKATDAWN' ),
                    array( 'label' => 'Simple Message (Default Key)', 'payload' => 'DEFEND THE NETWORK PERIMETER' ),
                ),
                'companions'   => array( 'caesar-cipher-tool', 'atbash-cipher-tool', 'rot13-encoder-decoder' ),
            ),

            // =================================================================
            // NETWORK & DNS (16 TOOLS)
            // =================================================================
            'cidr-subnet-calculator' => array(
                'family'       => 'network',
                'diagram_kind' => 'network_alu',
                'headline'     => 'IPv4 CIDR Subnet Mask, Broadcast & Usable Host Range Calculator',
                'rfc'          => 'IETF RFC 4632 CIDR / RFC 3021 Point-to-Point `/31`',
                'aliases'      => array( 'cidr subnet calculator', 'ip subnet mask host range', 'vlsm calculator online', 'সাবনেট ক্যালকুলেটর' ),
                'quick_answer' => 'Computes exact Network ID, dotted subnet mask, broadcast address, first/last usable host IPs, and total assignable hosts for any IPv4 CIDR block (`/0` through `/32`) via unsigned 32-bit bitwise ALU math inside browser memory.',
                'samples'      => array(
                    array( 'label' => 'Standard LAN (/24)', 'payload' => '192.168.10.0/24' ),
                    array( 'label' => 'Point-to-Point (/30)', 'payload' => '10.255.1.4/30' ),
                    array( 'label' => 'Cloud VPC Block (/20)', 'payload' => '172.16.0.0/20' ),
                ),
                'companions'   => array( 'ipv4-to-binary-converter', 'ipv6-address-parser', 'reverse-dns-ptr-guide', 'bandwidth-transfer-calculator' ),
                'faqs'         => array(
                    array( 'q' => 'Why are 2 IP addresses subtracted from usable hosts in /24 or /26 subnets?', 'a' => 'The first address in the block is reserved as the Network Identifier (`all-0 host bits`) and the last address is reserved as the Directed Broadcast address (`all-1 host bits`), leaving `2^(32 - prefix) - 2` host-assignable IPs.' ),
                    array( 'q' => 'How many usable IPs does a /31 point-to-point router subnet provide?', 'a' => 'Under RFC 3021, a `/31` subnet allocates both addresses (2 usable hosts) strictly for point-to-point router links without broadcast waste.' ),
                ),
            ),
            'ipv4-to-binary-converter' => array(
                'family'       => 'network',
                'diagram_kind' => 'network_alu',
                'headline'     => 'IPv4 Dot-Decimal to 32-Bit Binary & Hexadecimal Converter',
                'aliases'      => array( 'ip address to binary converter', 'ipv4 hex integer convert' ),
                'samples'      => array(
                    array( 'label' => 'Gateway IP (192.168.1.1)', 'payload' => '192.168.1.1' ),
                    array( 'label' => 'Subnet Mask (255.255.240.0)', 'payload' => '255.255.240.0' ),
                ),
                'companions'   => array( 'cidr-subnet-calculator', 'ipv6-address-parser', 'binary-to-text-converter' ),
            ),
            'ipv6-address-parser' => array(
                'family'       => 'network',
                'diagram_kind' => 'network_alu',
                'headline'     => 'IPv6 Zero-Compression & Address Validator (RFC 4291)',
                'rfc'          => 'IETF RFC 4291 & RFC 5952 Canonical IPv6 Representation',
                'aliases'      => array( 'expand compress ipv6 address', 'validate ipv6 syntax online' ),
                'samples'      => array(
                    array( 'label' => 'Compress Zeroes', 'payload' => '2001:0db8:85a3:0000:0000:8a2e:0370:7334' ),
                    array( 'label' => 'Loopback Check (::1)', 'payload' => '::1' ),
                ),
                'companions'   => array( 'cidr-subnet-calculator', 'ipv4-to-binary-converter', 'mac-address-formatter' ),
            ),
            'mac-address-formatter' => array(
                'family'       => 'network',
                'diagram_kind' => 'network_alu',
                'headline'     => 'MAC Address Normalizer (Colon, Hyphen & Cisco Dotted Formats)',
                'rfc'          => 'IEEE 802 EUI-48 Hardware Address Notation',
                'aliases'      => array( 'convert mac address cisco dot format', 'mac address hyphen colon converter' ),
                'samples'      => array(
                    array( 'label' => 'Colon MAC', 'payload' => '00:1A:2B:3C:4D:5E' ),
                    array( 'label' => 'Raw Hex MAC', 'payload' => 'A4B1C2D3E4F5' ),
                ),
                'companions'   => array( 'ipv4-to-binary-converter', 'cidr-subnet-calculator', 'port-directory-reference' ),
            ),
            'port-directory-reference' => array(
                'family'       => 'network',
                'diagram_kind' => 'network_alu',
                'headline'     => 'TCP & UDP Network Port Service Lookup Directory',
                'rfc'          => 'IANA Service Name & Transport Protocol Port Registry',
                'aliases'      => array( 'lookup tcp udp port number', 'common firewall ports 22 443 3306 5432' ),
                'samples'      => array(
                    array( 'label' => 'HTTPS (443)', 'payload' => '443' ),
                    array( 'label' => 'SSH (22)', 'payload' => '22' ),
                    array( 'label' => 'PostgreSQL (5432)', 'payload' => '5432' ),
                ),
                'companions'   => array( 'cidr-subnet-calculator', 'ssl-tls-cipher-suite-guide', 'http-status-directory' ),
            ),
            'dns-record-types-guide' => array(
                'family'       => 'dns',
                'diagram_kind' => 'seo_crawler',
                'headline'     => 'DNS Record Types Reference (A, AAAA, MX, CNAME, TXT, NS, PTR)',
                'rfc'          => 'IETF RFC 1035 / RFC 3596 DNS Resource Records',
                'aliases'      => array( 'dns record types explained', 'cname vs a record vs mx' ),
                'samples'      => array(
                    array( 'label' => 'View DNS Registry', 'payload' => 'A AAAA CNAME MX TXT NS PTR' ),
                ),
                'companions'   => array( 'dns-spf-record-builder', 'dns-dmarc-record-builder', 'reverse-dns-ptr-guide' ),
            ),
            'dns-spf-record-builder' => array(
                'family'       => 'dns',
                'diagram_kind' => 'seo_crawler',
                'headline'     => 'DNS SPF TXT Record Builder (Prevent Email Spoofing)',
                'rfc'          => 'IETF RFC 7208 Sender Policy Framework (Max 10 DNS Lookups)',
                'aliases'      => array( 'spf record generator online', 'google workspace spf txt record' ),
                'quick_answer' => 'Builds valid RFC 7208 `v=spf1` DNS TXT policy strings authorizing MX servers, web hosts, or IPv4 blocks while keeping recursive DNS lookups safely under the mandatory 10-lookup limit.',
                'samples'      => array(
                    array( 'label' => 'Google Workspace + MX', 'payload' => 'v=spf1 mx a include:_spf.google.com ~all' ),
                ),
                'companions'   => array( 'dns-dmarc-record-builder', 'dns-record-types-guide', 'security-txt-builder' ),
            ),
            'dns-dmarc-record-builder' => array(
                'family'       => 'dns',
                'diagram_kind' => 'seo_crawler',
                'headline'     => 'DNS DMARC (`_dmarc`) Policy TXT Record Builder',
                'rfc'          => 'IETF RFC 7489 DMARC (`p=none|quarantine|reject`)',
                'aliases'      => array( 'dmarc record generator', 'create _dmarc txt dns record' ),
                'samples'      => array(
                    array( 'label' => 'Enforced Reject Policy', 'payload' => 'v=DMARC1; p=reject; rua=mailto:dmarc@hackersshikkhok.com; pct=100; aspf=r' ),
                ),
                'companions'   => array( 'dns-spf-record-builder', 'dns-record-types-guide', 'reverse-dns-ptr-guide' ),
            ),
            'ssl-tls-cipher-suite-guide' => array(
                'family'       => 'dns',
                'diagram_kind' => 'crypto_stage',
                'headline'     => 'TLS 1.3 / TLS 1.2 Forward-Secrecy Cipher Suite Reference',
                'rfc'          => 'IETF RFC 8446 TLS 1.3 AEAD Suites',
                'aliases'      => array( 'recommended tls 1.3 cipher suites', 'ecdhe aead openssl nginx config' ),
                'samples'      => array(
                    array( 'label' => 'TLS 1.3 Cipher Profile', 'payload' => 'TLS 1.3 AEAD Suites' ),
                ),
                'companions'   => array( 'hsts-header-builder', 'security-headers-audit', 'port-directory-reference' ),
            ),
            'reverse-dns-ptr-guide' => array(
                'family'       => 'dns',
                'diagram_kind' => 'network_alu',
                'headline'     => 'Reverse DNS (`in-addr.arpa`) PTR Hostname Builder',
                'rfc'          => 'RFC 1035 Reverse Lookup Zone Reversal',
                'aliases'      => array( 'ip to in-addr.arpa ptr converter', 'reverse dns email verification' ),
                'samples'      => array(
                    array( 'label' => 'Public Resolver (8.8.8.8)', 'payload' => '8.8.8.8' ),
                    array( 'label' => 'Cloudflare DNS (1.1.1.1)', 'payload' => '1.1.1.1' ),
                ),
                'companions'   => array( 'dns-spf-record-builder', 'dns-dmarc-record-builder', 'ip-geolocation-guide' ),
            ),
            'ip-geolocation-guide' => array(
                'family'       => 'network',
                'diagram_kind' => 'network_alu',
                'headline'     => 'IPv4/IPv6 Public vs Private RFC 1918 Address Classifier',
                'rfc'          => 'RFC 1918 Private Internets & RFC 6598 CGNAT Ranges',
                'aliases'      => array( 'check if ip is private or public', 'rfc 1918 loopback detector' ),
                'samples'      => array(
                    array( 'label' => 'Private LAN IP', 'payload' => '192.168.10.25' ),
                    array( 'label' => 'Public DNS IP', 'payload' => '1.1.1.1' ),
                ),
                'companions'   => array( 'cidr-subnet-calculator', 'reverse-dns-ptr-guide', 'ipv4-to-binary-converter' ),
            ),
            'ping-latency-estimator' => array(
                'family'       => 'network',
                'diagram_kind' => 'network_alu',
                'headline'     => 'Fiber Speed-of-Light RTT & Network Latency Estimator',
                'aliases'      => array( 'fiber optic latency physics calculator', 'distance rtt milliseconds' ),
                'samples'      => array(
                    array( 'label' => 'Dhaka <-> Singapore (~2,900km)', 'payload' => '2900' ),
                ),
                'companions'   => array( 'bandwidth-transfer-calculator', 'packet-loss-explainer', 'web-vitals-calculator' ),
            ),
            'bandwidth-transfer-calculator' => array(
                'family'       => 'network',
                'diagram_kind' => 'network_alu',
                'headline'     => 'File Download & Upload Time Calculator (MB/GB at Mbps/Gbps)',
                'aliases'      => array( 'download time calculator mb mbps', 'transfer speed bits to bytes' ),
                'samples'      => array(
                    array( 'label' => '1,000 MB ISO Backup', 'payload' => '1000' ),
                    array( 'label' => '250 MB App Bundle', 'payload' => '250' ),
                ),
                'companions'   => array( 'ping-latency-estimator', 'packet-loss-explainer', 'cidr-subnet-calculator' ),
            ),
            'packet-loss-explainer' => array(
                'family'       => 'network',
                'diagram_kind' => 'network_alu',
                'headline'     => 'TCP Packet Loss, Jitter & Retransmission Diagnostics Guide',
                'aliases'      => array( 'tcp packet loss throughput impact', 'mtr mtu fragmentation guide' ),
                'samples'      => array(
                    array( 'label' => 'TCP Congestion Diagnostic', 'payload' => 'loss=1.5%&rtt=45ms' ),
                ),
                'companions'   => array( 'ping-latency-estimator', 'bandwidth-transfer-calculator', 'port-directory-reference' ),
            ),
            'http-status-directory' => array(
                'family'       => 'dns',
                'diagram_kind' => 'seo_crawler',
                'headline'     => 'HTTP Response Status Code Lookup (2xx, 3xx, 4xx, 5xx & SEO Impact)',
                'rfc'          => 'IETF RFC 9110 HTTP Semantics (301/410/503 Crawl Signals)',
                'aliases'      => array( 'http status code meaning seo', '301 vs 302 vs 410 gone' ),
                'samples'      => array(
                    array( 'label' => '410 Gone (Index Detox)', 'payload' => '410' ),
                    array( 'label' => '301 Moved Permanently', 'payload' => '301' ),
                    array( 'label' => '503 Service Unavailable', 'payload' => '503' ),
                ),
                'companions'   => array( 'http-headers-inspector', 'cors-preflight-guide', 'meta-canonical-checker' ),
            ),
            'http-headers-inspector' => array(
                'family'       => 'web_security',
                'diagram_kind' => 'seo_crawler',
                'headline'     => 'Raw HTTP Response Headers & Security Posture Inspector',
                'aliases'      => array( 'parse http headers online', 'audit cache-control hsts headers' ),
                'samples'      => array(
                    array( 'label' => 'Hardened LiteSpeed Headers', 'payload' => "HTTP/2 200\nContent-Type: text/html; charset=UTF-8\nStrict-Transport-Security: max-age=31536000; includeSubDomains\nX-Frame-Options: SAMEORIGIN\nX-Content-Type-Options: nosniff\nReferrer-Policy: strict-origin-when-cross-origin" ),
                ),
                'companions'   => array( 'security-headers-audit', 'http-status-directory', 'cors-header-generator' ),
            ),

            // =================================================================
            // GENERATORS, SEO & ENGINEERING UTILITIES (18 TOOLS)
            // =================================================================
            'uuid-generator' => array(
                'family'       => 'password_crypto',
                'diagram_kind' => 'crypto_stage',
                'headline'     => 'Cryptographic RFC 4122 UUID v4 Generator (WebCrypto)',
                'rfc'          => 'IETF RFC 4122 / RFC 9562 Version 4 Random UUID (122 Random Bits)',
                'aliases'      => array( 'uuid v4 generator online batch', 'crypto randomuuid free' ),
                'samples'      => array(
                    array( 'label' => 'Generate 5 Fresh UUIDs', 'payload' => 'batch=5' ),
                ),
                'companions'   => array( 'password-generator', 'passphrase-generator', 'hash-generator' ),
            ),
            'unix-timestamp-converter' => array(
                'family'       => 'json_data',
                'diagram_kind' => 'ram_sandbox',
                'headline'     => 'Unix Epoch Seconds/ms to ISO-8601 UTC & Asia/Dhaka (BDT) Converter',
                'rfc'          => 'POSIX Epoch (Seconds Since 1970-01-01T00:00:00Z) & ISO 8601',
                'aliases'      => array( 'unix timestamp to date dhaka bdt', 'epoch converter seconds milliseconds' ),
                'samples'      => array(
                    array( 'label' => 'Epoch Seconds (1763356800)', 'payload' => '1763356800' ),
                    array( 'label' => 'ISO-8601 String -> Epoch', 'payload' => '2026-12-11T14:30:00Z' ),
                ),
                'companions'   => array( 'jwt-inspector-tool', 'json-formatter', 'sitemap-xml-validator' ),
            ),
            'color-contrast-checker' => array(
                'family'       => 'web_css',
                'diagram_kind' => 'ram_sandbox',
                'headline'     => 'WCAG 2.1 AA/AAA Foreground-Background Color Contrast Checker',
                'rfc'          => 'W3C WCAG 2.1 Relative Luminance Contrast `(L1 + 0.05) / (L2 + 0.05)`',
                'aliases'      => array( 'wcag contrast checker aa aaa', 'accessible text color ratio hex' ),
                'samples'      => array(
                    array( 'label' => 'Teal on Dark Slate (PASS)', 'payload' => '#20DCC5 on #080D17' ),
                    array( 'label' => 'Teal-700 on White (PASS)', 'payload' => '#0F766E on #FFFFFF' ),
                    array( 'label' => 'Low-Contrast Gray Test (FAIL)', 'payload' => '#94A3B8 on #E2E8F0' ),
                ),
                'companions'   => array( 'css-button-generator', 'css-gradient-generator', 'css-clamp-calculator' ),
            ),
            'csv-json-converter' => array(
                'family'       => 'json_data',
                'diagram_kind' => 'codec_matrix',
                'headline'     => 'Bidirectional CSV <-> JSON Dataset Converter (UTF-8 Safe)',
                'rfc'          => 'RFC 4180 Comma-Separated Values <-> RFC 8259 JSON Array',
                'aliases'      => array( 'csv to json online utf8', 'json array to csv export' ),
                'samples'      => array(
                    array( 'label' => 'CSV Table -> JSON', 'payload' => "id,name,role,city\n101,Nafis,Security Engineer,Dhaka\n102,Ayesha,Full-Stack Dev,Chattogram" ),
                    array( 'label' => 'JSON Array -> CSV', 'payload' => '[{"id":1,"tool":"JSON Formatter","free":true},{"id":2,"tool":"TXT Maker","free":true}]' ),
                ),
                'companions'   => array( 'json-formatter', 'html-table-generator', 'text-to-file' ),
            ),
            'regex-tester' => array(
                'family'       => 'web_js',
                'diagram_kind' => 'ast_transform',
                'headline'     => 'JavaScript RegExp Pattern, Flags & Capture Index Tester',
                'rfc'          => 'ECMA-262 Regular Expression Engine',
                'aliases'      => array( 'javascript regex tester online', 'test pattern match offsets' ),
                'samples'      => array(
                    array( 'label' => 'Email Extractor Pattern', 'payload' => "/\\b[A-Za-z0-9._%+-]+@[A-Za-z0-9.-]+\\.[A-Za-z]{2,}\\b/g\n---TEST---\nContact security@hackersshikkhok.com or support@example.org today." ),
                    array( 'label' => 'IPv4 Match Pattern', 'payload' => "/\\b(?:\\d{1,3}\\.){3}\\d{1,3}\\b/g\n---TEST---\nBlocked SSH brute-force from 203.0.113.42 and 198.51.100.9." ),
                ),
                'companions'   => array( 'js-ast-token-counter', 'slug-generator', 'text-diff-checker' ),
            ),
            'slug-generator' => array(
                'family'       => 'seo_meta',
                'diagram_kind' => 'seo_crawler',
                'headline'     => 'Clean Lowercase SEO URL Slug & Hyphenated Filename Maker',
                'aliases'      => array( 'title to url slug converter', 'seo permalink cleaner' ),
                'samples'      => array(
                    array( 'label' => 'Long Article Headline', 'payload' => 'Complete Guide: How to Make a TXT File Online (100% Private & Free!)' ),
                ),
                'companions'   => array( 'meta-tag-generator', 'meta-canonical-checker', 'case-converter' ),
            ),
            'meta-tag-generator' => array(
                'family'       => 'seo_meta',
                'diagram_kind' => 'seo_crawler',
                'headline'     => 'SEO <title> & Meta Description Tag Builder with Length Audit',
                'rfc'          => 'Google Search Snippet Guidelines (Title <= 60ch, Description <= 155ch)',
                'aliases'      => array( 'seo meta tag generator', 'google serp snippet meta builder' ),
                'samples'      => array(
                    array( 'label' => 'Tool Page Meta Config', 'payload' => 'title=JSON Formatter Online — Free RFC 8259 Pretty Print | HackersShikkhok&desc=Format, validate, and minify JSON payloads locally inside your browser with zero server uploads.' ),
                ),
                'companions'   => array( 'open-graph-generator', 'twitter-card-generator', 'meta-canonical-checker', 'robots-txt-builder' ),
            ),
            'meta-heading-auditor' => array(
                'family'       => 'seo_meta',
                'diagram_kind' => 'ast_transform',
                'headline'     => 'HTML H1–H6 Document Outline & Accessibility Hierarchy Auditor',
                'rfc'          => 'HTML5 Heading Hierarchy & WCAG 1.3.1 Info & Relationships',
                'aliases'      => array( 'check page h1 h2 h3 outline seo', 'multiple h1 tag checker' ),
                'samples'      => array(
                    array( 'label' => 'Clean Single-H1 Page', 'payload' => '<main><h1>Make a TXT File</h1><section><h2>How It Works</h2><h3>Blob API</h3></section></main>' ),
                    array( 'label' => 'Multiple H1 SEO Bug', 'payload' => '<h1>Hero</h1><h1>Duplicate H1 Warning</h1><h3>Skipped H2 Level</h3>' ),
                ),
                'companions'   => array( 'html-validator', 'meta-tag-generator', 'html-link-extractor' ),
            ),
            'meta-canonical-checker' => array(
                'family'       => 'seo_meta',
                'diagram_kind' => 'seo_crawler',
                'headline'     => 'rel="canonical" HTTPS URL Validator & Tag Generator',
                'rfc'          => 'RFC 6596 Link Relation `canonical` (Prevents Duplicate Indexing)',
                'aliases'      => array( 'canonical tag checker online', 'prevent duplicate url seo' ),
                'samples'      => array(
                    array( 'label' => 'HTTPS Canonical Link', 'payload' => 'https://hackersshikkhok.com/tools/text-to-file/' ),
                ),
                'companions'   => array( 'meta-tag-generator', 'robots-txt-builder', 'sitemap-xml-validator', 'url-parser-tool' ),
            ),
            'open-graph-generator' => array(
                'family'       => 'seo_meta',
                'diagram_kind' => 'seo_crawler',
                'headline'     => 'Facebook, LinkedIn & Discord OpenGraph (`og:*`) Meta Generator',
                'rfc'          => 'Open Graph Protocol (1200×630 Large Summary Card)',
                'aliases'      => array( 'open graph og image generator', 'facebook link preview meta tags' ),
                'samples'      => array(
                    array( 'label' => 'Tool Share Preview', 'payload' => 'title=HackersShikkhok Free Online Tools&desc=118 zero-upload browser utilities for developers and cybersecurity engineers.&image=https://hackersshikkhok.com/wp-json/hackersshikkhok/v1/tools/banner/text-to-file&url=https://hackersshikkhok.com/tools/' ),
                ),
                'companions'   => array( 'twitter-card-generator', 'meta-tag-generator', 'meta-canonical-checker' ),
            ),
            'twitter-card-generator' => array(
                'family'       => 'seo_meta',
                'diagram_kind' => 'seo_crawler',
                'headline'     => 'X / Twitter Card (`summary_large_image`) Meta Tag Generator',
                'aliases'      => array( 'twitter card meta tag generator', 'summary_large_image html tags' ),
                'samples'      => array(
                    array( 'label' => 'Large Image Card', 'payload' => 'card=summary_large_image&site=@HackersShikkhok&title=Zero-Upload Developer & Cyber Tools' ),
                ),
                'companions'   => array( 'open-graph-generator', 'meta-tag-generator', 'favicon-ico-generator' ),
            ),
            'robots-txt-builder' => array(
                'family'       => 'seo_meta',
                'diagram_kind' => 'seo_crawler',
                'headline'     => 'robots.txt Crawler Allow/Disallow & XML Sitemap Directive Builder',
                'rfc'          => 'RFC 9309 Robots Exclusion Protocol',
                'aliases'      => array( 'robots.txt generator wordpress', 'disallow wp-includes googlebot' ),
                'samples'      => array(
                    array( 'label' => 'Clean Sitemap Config', 'payload' => 'sitemap=https://hackersshikkhok.com/sitemap_index.xml' ),
                ),
                'companions'   => array( 'sitemap-xml-validator', 'meta-canonical-checker', 'security-txt-builder', 'http-status-directory' ),
            ),
            'sitemap-xml-validator' => array(
                'family'       => 'seo_meta',
                'diagram_kind' => 'seo_crawler',
                'headline'     => 'XML Sitemap (`sitemap_index.xml` / `<urlset>`) Syntax Validator',
                'rfc'          => 'Sitemaps.org 0.9 Protocol (`<urlset>` / `<sitemapindex>`)',
                'aliases'      => array( 'validate sitemap xml online', 'check loc lastmod sitemap syntax' ),
                'samples'      => array(
                    array( 'label' => 'Valid UrlSet XML', 'payload' => "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n<urlset xmlns=\"http://www.sitemaps.org/schemas/sitemap/0.9\">\n  <url><loc>https://hackersshikkhok.com/tools/</loc><lastmod>2026-12-11</lastmod></url>\n  <url><loc>https://hackersshikkhok.com/tools/text-to-file/</loc><lastmod>2026-12-11</lastmod></url>\n</urlset>" ),
                ),
                'companions'   => array( 'robots-txt-builder', 'meta-canonical-checker', 'http-status-directory' ),
            ),
            'web-vitals-calculator' => array(
                'family'       => 'seo_meta',
                'diagram_kind' => 'ram_sandbox',
                'headline'     => 'Google Core Web Vitals Threshold Auditor (LCP, INP/FID, CLS)',
                'rfc'          => 'Google Search Ranking Core Web Vitals Thresholds',
                'aliases'      => array( 'core web vitals calculator lcp cls', 'google pagespeed thresholds check' ),
                'samples'      => array(
                    array( 'label' => 'Passing Fast Site', 'payload' => 'lcp=1.8&fid=45&cls=0.04' ),
                    array( 'label' => 'Needs Improvement Profile', 'payload' => 'lcp=3.4&fid=140&cls=0.18' ),
                ),
                'companions'   => array( 'css-font-loader-generator', 'html-minifier', 'css-minifier', 'ping-latency-estimator' ),
            ),
            'ohms-law-calculator' => array(
                'family'       => 'electronics',
                'diagram_kind' => 'ram_sandbox',
                'headline'     => 'Ohm’s Law Voltage, Current, Resistance & Wattage Solver (V = I × R)',
                'rfc'          => 'Georg Ohm Electrical Circuit Law & Joule Power (`P = V × I`)',
                'aliases'      => array( 'ohms law calculator volts amps ohms watts', 'led resistor wattage formula' ),
                'quick_answer' => 'Applies `V = I × R` and `P = V × I` to compute voltage (Volts), current (Amperes / mA), resistance (Ohms), and dissipated heat wattage instantaneously—preventing fried GPIO pins and undersized resistors in Arduino, ESP32, and hardware labs.',
                'samples'      => array(
                    array( 'label' => '12V Circuit / 470Ω', 'payload' => 'V=12, R=470' ),
                    array( 'label' => '5V Arduino / 220Ω LED', 'payload' => 'V=5, R=220' ),
                    array( 'label' => '3.3V Sensor / 20mA', 'payload' => 'V=3.3, I=0.02' ),
                ),
                'companions'   => array( 'resistor-color-code', 'gcode-stats', 'bandwidth-transfer-calculator' ),
                'faqs'         => array(
                    array( 'q' => 'What wattage resistor should I pick after calculating power (`P = V × I`)?', 'a' => 'Always select a resistor rated for at least 2× your calculated wattage (`P`) so it does not overheat—for example, if dissipation is `0.15 W`, use a standard `0.25 W` or `0.5 W` resistor rather than `1/8 W`.' ),
                    array( 'q' => 'How do I limit LED current safely on a 5V microcontroller pin?', 'a' => 'Subtract the LED forward voltage (~2V for red) from 5V (`3V`), divide by desired current (`0.015A`), giving `200–220 Ohms`.' ),
                ),
            ),
            'resistor-color-code' => array(
                'family'       => 'electronics',
                'diagram_kind' => 'ram_sandbox',
                'headline'     => '4-Band Axial Resistor Color Code Decoder (Ω / kΩ / MΩ)',
                'rfc'          => 'IEC 60062 Marking Codes for Resistors & Capacitors',
                'aliases'      => array( '4 band resistor color code calculator', 'red violet orange gold resistor' ),
                'quick_answer' => 'Decodes IEC 60062 4-band resistor color stripes (`Digit 1`, `Digit 2`, `Multiplier ×10^n`, `Tolerance`) directly into exact Ohms, kilo-Ohms, or Mega-Ohms so hardware tinkerers verify component values accurately before soldering.',
                'samples'      => array(
                    array( 'label' => '27 kΩ (Red-Violet-Orange-Gold)', 'payload' => 'red, violet, orange, gold' ),
                    array( 'label' => '1 kΩ (Brown-Black-Red-Gold)', 'payload' => 'brown, black, red, gold' ),
                    array( 'label' => '220 Ω (Red-Red-Brown-Gold)', 'payload' => 'red, red, brown, gold' ),
                ),
                'companions'   => array( 'ohms-law-calculator', 'gcode-stats', 'color-contrast-checker' ),
                'faqs'         => array(
                    array( 'q' => 'Which end of an axial resistor do you read first?', 'a' => 'Hold the resistor so the metallic tolerance band (`Gold ±5%` or `Silver ±10%`) sits on the RIGHT side, and read the tightly grouped significant digit bands from LEFT to RIGHT.' ),
                    array( 'q' => 'What does a Gold 3rd multiplier band mean?', 'a' => 'A Gold third band multiplies the two significant digits by `0.1` (`10^-1`), producing fractional values like `4.7 Ω` (`Yellow-Violet-Gold-Gold`).' ),
                ),
            ),
            'gcode-stats' => array(
                'family'       => 'electronics',
                'diagram_kind' => 'ast_transform',
                'headline'     => 'CNC & 3D Printer RS-274 G-Code Motion Block Analyzer',
                'rfc'          => 'ISO 6983 / RS-274D G-Code (`G0`, `G1`, `G2/G3` Moves)',
                'aliases'      => array( 'gcode analyzer stats g0 g1', 'cnc 3d print toolpath line counter' ),
                'samples'      => array(
                    array( 'label' => 'Sample Toolpath Block', 'payload' => "G21 G90\nG0 X0 Y0 Z5\nG1 Z-1.5 F300\nG1 X50 Y0 F800\nG2 X50 Y50 I0 J25\nG0 Z15" ),
                ),
                'companions'   => array( 'ohms-law-calculator', 'resistor-color-code', 'word-counter' ),
            ),
        );
    }

    private static function infer_family( string $id ): string {
        if ( str_contains( $id, 'jwt' ) || str_contains( $id, 'totp' ) ) return 'jwt';
        if ( str_contains( $id, 'hash' ) || str_contains( $id, 'hmac' ) || str_contains( $id, 'bcrypt' ) || str_contains( $id, 'argon' ) || str_contains( $id, 'sri' ) ) return 'hashing';
        if ( str_contains( $id, 'password' ) || str_contains( $id, 'passphrase' ) || str_contains( $id, 'uuid' ) ) return 'password_crypto';
        if ( str_contains( $id, 'cidr' ) || str_contains( $id, 'ipv' ) || str_contains( $id, 'mac-' ) || str_contains( $id, 'port-' ) || str_contains( $id, 'latency' ) || str_contains( $id, 'bandwidth' ) || str_contains( $id, 'packet' ) ) return 'network';
        if ( str_contains( $id, 'dns' ) || str_contains( $id, 'spf' ) || str_contains( $id, 'dmarc' ) || str_contains( $id, 'ssl' ) || str_contains( $id, 'http-status' ) ) return 'dns';
        if ( str_contains( $id, 'header' ) || str_contains( $id, 'hsts' ) || str_contains( $id, 'cors' ) || str_contains( $id, 'referrer' ) || str_contains( $id, 'permissions' ) || str_contains( $id, 'security' ) || str_contains( $id, 'xss' ) || str_contains( $id, 'sqli' ) || str_contains( $id, 'owasp' ) || str_contains( $id, 'exif' ) || str_contains( $id, 'passkey' ) || str_contains( $id, 'fingerprint' ) || str_contains( $id, 'user-agent' ) ) return 'web_security';
        if ( str_contains( $id, 'json' ) || str_contains( $id, 'csv' ) || str_contains( $id, 'unix' ) ) return 'json_data';
        if ( str_contains( $id, 'css' ) || str_contains( $id, 'color' ) ) return 'web_css';
        if ( str_contains( $id, 'html' ) || str_contains( $id, 'svg' ) || str_contains( $id, 'favicon' ) || str_contains( $id, 'markdown' ) ) return 'web_html';
        if ( str_contains( $id, 'js-' ) || str_contains( $id, 'regex' ) ) return 'web_js';
        if ( str_contains( $id, 'meta-' ) || str_contains( $id, 'open-graph' ) || str_contains( $id, 'twitter' ) || str_contains( $id, 'robots' ) || str_contains( $id, 'sitemap' ) || str_contains( $id, 'web-vitals' ) || str_contains( $id, 'slug' ) ) return 'seo_meta';
        if ( str_contains( $id, 'ohms' ) || str_contains( $id, 'resistor' ) || str_contains( $id, 'gcode' ) ) return 'electronics';
        if ( str_contains( $id, 'text' ) || str_contains( $id, 'word' ) || str_contains( $id, 'case' ) ) return 'text_docs';
        return 'encoding';
    }

    /**
     * Domain-tailored baseline profiles ensuring zero mismatched content across unrelated domains.
     *
     * @return array<string,mixed>
     */
    private static function get_family_profile( string $family_key, string $id, string $name, string $desc ): array {
        $profiles = array(
            'text_docs' => array(
                'diagram_kind'    => 'ram_sandbox',
                'rfc'             => 'Unicode UTF-8 (RFC 3629) & W3C File/Blob API',
                'specs'           => array( '100% Free Utility', 'Zero Server Upload', 'UTF-8 Bengali & English', 'Instant Export' ),
                'aliases'         => array( $id, strtolower( $name ), 'free utf8 browser text tool' ),
                'quick_answer'    => "{$name} executes {$desc} completely inside volatile browser memory with strict UTF-8 encoding support for both English and Bengali text.",
                'why_matter'      => "Daily writing, `.env` editing, and README creation fail silently when editors strip line breaks or corrupt multi-byte UTF-8 glyphs. {$name} preserves exact bytes locally.",
                'samples'         => array( array( 'label' => 'Standard Sample', 'payload' => 'HackersShikkhok UTF-8 Sample Document 2026' ) ),
                'steps'           => array( "Paste or type plain UTF-8 text into {$name}.", 'Select any quick transform or preset.', 'Copy output or download a clean `.txt` file locally.' ),
                'personas'        => array(
                    array( 'role' => 'Technical Writers & Students', 'why' => "Draft and audit essays, notes, and UTF-8 documents quickly with {$name}." ),
                    array( 'role' => 'Backend & Linux Administrators', 'why' => 'Prepare config drafts cleanly without exposing secrets to cloud docs.' ),
                    array( 'role' => 'SEO Content Editors', 'why' => 'Audit character lengths, line breaks, and clean formatting prior to publishing.' ),
                    array( 'role' => 'QA Engineers', 'why' => 'Validate Bengali and Unicode string behavior before committing fixtures.' ),
                ),
                'comparison'      => array(
                    array( 'feature' => 'Privacy', 'hs' => 'Browser RAM only', 'others' => 'Often logs submitted text', 'desktop' => 'Local file save' ),
                    array( 'feature' => 'Bangla UTF-8 Support', 'hs' => 'Lossless UTF-8 BOM-free', 'others' => 'Often mangles multi-byte text', 'desktop' => 'Depends on editor settings' ),
                    array( 'feature' => 'Startup & Cost', 'hs' => 'Instant · Free Forever', 'others' => 'Popup-heavy pages', 'desktop' => 'Requires install' ),
                ),
                'glossary'        => array(
                    array( 'term' => 'UTF-8 Multi-Byte Text', 'def' => 'Universal variable-width encoding supporting ASCII (1 byte) and Bengali Unicode (3 bytes per character).' ),
                    array( 'term' => 'JavaScript Blob API', 'def' => 'Browser-native binary buffer packaging typed text into downloadable files with zero server requests.' ),
                    array( 'term' => 'LF vs CRLF Line Endings', 'def' => 'Linux/macOS (`\\n`) vs Windows (`\\r\\n`) newline markers handled cleanly during diff and count checks.' ),
                ),
                'troubleshooting' => array(
                    array( 'symptom' => 'Bengali text looks broken inside legacy Windows tools', 'cause' => 'Export opened with Windows-1252 ANSI encoding instead of UTF-8.', 'fix' => 'Re-open the downloaded `.txt` choosing UTF-8 encoding in Notepad/VS Code.' ),
                    array( 'symptom' => 'Word count slightly differs from MS Word', 'cause' => 'Hyphenated or emoji-delimited tokens counted differently.', 'fix' => 'Check both whitespace-delimited words and exact UTF-8 byte count displayed above.' ),
                ),
                'companions'      => array( 'text-to-file', 'word-counter', 'case-converter', 'text-diff-checker', 'slug-generator' ),
                'faqs'            => array(
                    array( 'q' => "Does {$name} keep my text private?", 'a' => 'Yes. All calculations execute locally inside your active browser tab without saving anything remotely.' ),
                    array( 'q' => "Can I copy or download the processed text from {$name}?", 'a' => 'Yes, every workspace ships one-tap Copy and UTF-8 `.txt` export buttons.' ),
                ),
            ),
            'password_crypto' => array(
                'diagram_kind'    => 'crypto_stage',
                'rfc'             => 'NIST SP 800-63B & W3C WebCrypto getRandomValues()',
                'specs'           => array( 'WebCrypto CSPRNG', 'Zero Server Transmission', 'Shannon Entropy Math', '100% Free' ),
                'aliases'         => array( $id, strtolower( $name ), 'webcrypto browser csprng' ),
                'quick_answer'    => "{$name} implements {$desc} using hardware-seeded OS randomness (`window.crypto.getRandomValues()`) and NIST entropy formulas directly in client memory.",
                'why_matter'      => 'Predictable keys generated by `Math.random()` or weak human habits crack within seconds under modern GPU rigs. CSPRNG randomness ensures unbiased uniform key selection.',
                'samples'         => array( array( 'label' => 'Run Default Generation', 'payload' => '18' ) ),
                'steps'           => array( "Adjust target length or paste a candidate secret into {$name}.", 'Run the CSPRNG / entropy routine in browser RAM.', 'Copy the generated secret straight into your password manager or `.env` vault.' ),
                'personas'        => array(
                    array( 'role' => 'Security Engineers', 'why' => 'Generate unbiased API secrets, database passwords, and RFC 4122 UUIDs.' ),
                    array( 'role' => 'DevOps & Cloud Admins', 'why' => 'Verify password strength policy compliance against NIST SP 800-63B.' ),
                    array( 'role' => 'Software Developers', 'why' => 'Seed test fixtures and authentication tokens reliably without external CLI tools.' ),
                    array( 'role' => 'Everyday Privacy Users', 'why' => 'Create memorable multi-word passphrases immune to dictionary leaks.' ),
                ),
                'comparison'      => array(
                    array( 'feature' => 'Randomness Source', 'hs' => 'OS CSPRNG (WebCrypto)', 'others' => 'Often predictable PRNG / logged remotely', 'desktop' => 'Password manager generator' ),
                    array( 'feature' => 'Network Exposure', 'hs' => 'Zero HTTP requests on generation', 'others' => 'Many fetch secrets from PHP server', 'desktop' => 'Offline' ),
                    array( 'feature' => 'Cost & Limits', 'hs' => 'Unlimited & Free', 'others' => 'Signup nags', 'desktop' => 'Subscription often required' ),
                ),
                'glossary'        => array(
                    array( 'term' => 'CSPRNG', 'def' => 'Cryptographically Secure Pseudo-Random Number Generator backed by OS kernel entropy pools.' ),
                    array( 'term' => 'Shannon Entropy (`H = L·log2(R)`)', 'def' => 'Mathematical bit uncertainty quantifying total brute-force guesses needed.' ),
                    array( 'term' => 'Rejection Sampling', 'def' => 'Bias-free mapping from uniform 32-bit integers into smaller character alphabets.' ),
                ),
                'troubleshooting' => array(
                    array( 'symptom' => 'Generated secret contains characters rejected by old portal', 'cause' => 'Legacy web forms sometimes block symbols like quotes or backslashes.', 'fix' => 'Use Diceware passphrases or re-generate cleanly and store inside a password manager.' ),
                    array( 'symptom' => 'Entropy score reads lower than expected', 'cause' => 'Password relies on lowercase letters only without length >= 14.', 'fix' => 'Increase length to 16–24 characters across mixed pools or 5+ random words.' ),
                ),
                'companions'      => array( 'password-generator', 'password-entropy-calculator', 'passphrase-generator', 'uuid-generator' ),
                'faqs'            => array(
                    array( 'q' => 'Does HackersShikkhok log generated passwords or UUIDs?', 'a' => 'Never. Generation occurs inside local WebCrypto memory (`window.crypto`) with zero telemetry or server recording.' ),
                    array( 'q' => 'Why is WebCrypto superior to `Math.random()`?', 'a' => '`Math.random()` is deterministic and predictable across seeds; WebCrypto reads true cryptographic entropy directly from your OS.' ),
                ),
            ),
            'hashing' => array(
                'diagram_kind'    => 'crypto_stage',
                'rfc'             => 'FIPS 180-4 SHA Family / RFC 2104 HMAC / RFC 9106 Argon2',
                'specs'           => array( 'SubtleCrypto Engine', 'Deterministic Digest', 'UTF-8 Byte Exact', 'Zero Logging' ),
                'aliases'         => array( $id, strtolower( $name ), 'cryptographic digest online' ),
                'quick_answer'    => "{$name} performs {$desc} following FIPS/IETF specifications so engineers can compute, identify, or audit fixed-width cryptographic digests and integrity attributes.",
                'why_matter'      => 'Checksum mismatches, insecure unsalted user password hashing, or missing CDN Subresource Integrity attributes expose applications to tampering and credential breaches.',
                'samples'         => array( array( 'label' => 'Sample Payload', 'payload' => 'HackersShikkhok Digest Check' ) ),
                'steps'           => array( "Enter your UTF-8 string or digest string into {$name}.", 'Execute the digest/inspection pass.', 'Copy exact hexadecimal or SRI integrity strings safely.' ),
                'personas'        => array(
                    array( 'role' => 'AppSec & Backend Engineers', 'why' => 'Audit password KDF formats ($2y$, $argon2id$) and compute HMAC webhook signatures.' ),
                    array( 'role' => 'Frontend Performance Engineers', 'why' => 'Generate `integrity="sha384-..."` SRI tags blocking compromised third-party CDNs.' ),
                    array( 'role' => 'Incident Responders & CTF Players', 'why' => 'Classify unknown digest formats and verify indicator checksums cleanly.' ),
                    array( 'role' => 'Build / CI Maintainers', 'why' => 'Double-check release artifact digests across scripts and local environments.' ),
                ),
                'comparison'      => array(
                    array( 'feature' => 'Native WebCrypto Speed', 'hs' => 'Hardware-accelerated SubtleCrypto', 'others' => 'Slow pure-JS loops or server POST', 'desktop' => 'OpenSSL CLI' ),
                    array( 'feature' => 'Algorithm Transparency', 'hs' => 'Documents FIPS/KDF safety boundaries', 'others' => 'Raw unlabeled boxes', 'desktop' => 'Manpages' ),
                ),
                'glossary'        => array(
                    array( 'term' => 'Collision Resistance', 'def' => 'Property making it infeasible to find two distinct inputs sharing the same cryptographic digest (broken in MD5/SHA-1).' ),
                    array( 'term' => 'Memory-Hard KDF', 'def' => 'Algorithms (Argon2id, Bcrypt) intentionally consuming RAM/CPU cycles to throttle GPU password cracking.' ),
                    array( 'term' => 'Subresource Integrity (SRI)', 'def' => 'Browser check comparing downloaded script bytes against a Base64 cryptographic digest in HTML.' ),
                ),
                'troubleshooting' => array(
                    array( 'symptom' => 'Computed digest differs from Linux `sha256sum file.txt`', 'cause' => 'Trailing newline (`\\n`) or CRLF difference at end of file.', 'fix' => 'Run `printf %s "string" | sha256sum` without trailing newline to match raw UTF-8 string digests.' ),
                    array( 'symptom' => 'Confused MD5 vs NTLM both showing 32 hex chars', 'cause' => 'Both algorithms output identical 128-bit (32 hex) digest widths.', 'fix' => 'Inspect source system context (Windows SAM = NTLM vs legacy web DB = MD5).' ),
                ),
                'companions'      => array( 'hash-generator', 'sha256-hash-generator', 'hash-identifier-tool', 'hmac-sha256-generator', 'js-sri-hash-generator' ),
                'faqs'            => array(
                    array( 'q' => 'Can a SHA-256 or Bcrypt hash be decrypted back into plaintext?', 'a' => 'No. Cryptographic hashes are one-way mathematical functions; hashes can only be tested via dictionary/brute-force guessing, never reversed.' ),
                    array( 'q' => 'Should MD5 or SHA-256 be used to store account passwords?', 'a' => 'Neither! Raw fast digests crack at billions of guesses/second on GPUs. Always use Argon2id or Bcrypt (cost >= 12) for passwords.' ),
                ),
            ),
            'jwt' => array(
                'diagram_kind'    => 'crypto_stage',
                'rfc'             => 'RFC 7519 JWT / RFC 7515 JWS / RFC 6238 TOTP',
                'specs'           => array( 'Offline Token Parse', 'Zero Server Transmission', 'Base64URL Native', '100% Free' ),
                'aliases'         => array( $id, strtolower( $name ), 'offline jwt inspector' ),
                'quick_answer'    => "{$name} handles {$desc} locally inside your browser tab so sensitive authentication claims or 2FA provisioning secrets are inspected with zero network exposure.",
                'why_matter'      => 'Authentication tokens carry identity, permissions, and session validity timestamps. Sending tokens across third-party web tools risks immediate account hijacking.',
                'samples'         => array( array( 'label' => 'Sample Token', 'payload' => 'eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9.eyJzdWIiOiIxMDQ2MiIsIm5hbWUiOiJIYWNrZXJzU2hpa2tob2sifQ.sig' ) ),
                'steps'           => array( 'Paste compact Base64URL token or `otpauth://` string above.', 'Click Process Result to parse header, claims, and parameters cleanly.', 'Verify expiry timestamps and algorithm safety rules before shipping auth fixes.' ),
                'personas'        => array(
                    array( 'role' => 'API & OAuth2 Developers', 'why' => 'Debug token `aud`, `iss`, `scope`, and `exp` claims during integration.' ),
                    array( 'role' => 'Penetration Testers & Bug Hunters', 'why' => 'Spot weak HMAC secrets, missing expiry, or `alg: none` vulnerabilities locally.' ),
                    array( 'role' => 'IAM & Auth Architects', 'why' => 'Validate Base32 TOTP secret keys and passkey attestation options cleanly.' ),
                    array( 'role' => 'Full-Stack Learners', 'why' => 'See clearly how 3-part JWS compact encoding differs from encryption.' ),
                ),
                'comparison'      => array(
                    array( 'feature' => 'Credential Privacy', 'hs' => 'Stays in client browser RAM', 'others' => 'Logs sent tokens in access logs', 'desktop' => 'Local CLI script' ),
                    array( 'feature' => 'RFC 6238 / 7519 Audit', 'hs' => 'Inspects headers, expiry & parameters', 'others' => 'Raw string dump only', 'desktop' => 'Manual `jq` pipelines' ),
                ),
                'glossary'        => array(
                    array( 'term' => 'Base64URL', 'def' => 'URL-safe variant replacing `+` and `/` with `-` and `_` while stripping `=` padding.' ),
                    array( 'term' => 'Registered Claims (`exp`, `iss`, `sub`)', 'def' => 'Standard RFC 7519 fields controlling expiration Unix timestamp, issuer, and subject identity.' ),
                ),
                'troubleshooting' => array(
                    array( 'symptom' => 'Parser rejects token for invalid segment count', 'cause' => 'Input includes `Bearer ` prefix or whitespace/newlines.', 'fix' => 'Strip the leading `Bearer ` label so only `header.payload.signature` remains.' ),
                ),
                'companions'      => array( 'jwt-inspector-tool', 'base64-url-safe-codec', 'hmac-sha256-generator', 'unix-timestamp-converter' ),
                'faqs'            => array(
                    array( 'q' => 'Does HackersShikkhok ever see or store pasted JWT tokens?', 'a' => 'No. Base64URL splitting and JSON parsing execute directly inside local browser JavaScript.' ),
                ),
            ),
            'web_security' => array(
                'diagram_kind'    => 'seo_crawler',
                'rfc'             => 'OWASP Top 10 / RFC 6797 / Fetch CORS / RFC 9116',
                'specs'           => array( 'OWASP Aligned', 'Copy-Ready Headers', 'Zero-Log Sandbox', '100% Free' ),
                'aliases'         => array( $id, strtolower( $name ), 'website security header builder' ),
                'quick_answer'    => "{$name} implements {$desc} using OWASP and W3C/IETF hardening rules to generate copy-ready server headers, neutralize injection vectors, or diagnose client policies cleanly.",
                'why_matter'      => 'Even bug-free backend code gets exposed to clickjacking, MIME sniffing, cross-origin credential leaks, or XSS if HTTP edge headers and context escaping are misconfigured.',
                'samples'         => array( array( 'label' => 'Baseline Policy Sample', 'payload' => 'https://hackersshikkhok.com' ) ),
                'steps'           => array( 'Customize parameters or paste untrusted headers/strings into the workspace.', 'Run the policy builder or sanitizer.', 'Deploy generated headers into Nginx, Apache/LiteSpeed `.htaccess`, or Cloudflare Rules.' ),
                'personas'        => array(
                    array( 'role' => 'WordPress & Web Hosting Admins', 'why' => 'Generate tested LiteSpeed, Apache, and Nginx security headers cleanly.' ),
                    array( 'role' => 'Blue-Team AppSec Analysts', 'why' => 'Verify HSTS preload, CSP, CORS, and OWASP A03 sanitization posture.' ),
                    array( 'role' => 'Frontend & API Integrators', 'why' => 'Diagnose `OPTIONS` preflight blocks and strict referrer rules quickly.' ),
                    array( 'role' => 'Students & Security Learners', 'why' => 'Observe context-aware escaping and real HTTP response policies side-by-side.' ),
                ),
                'comparison'      => array(
                    array( 'feature' => 'Server Compatibility', 'hs' => 'Works on Nginx, Apache, LiteSpeed, Cloudflare', 'others' => 'Vendor-locked snippets', 'desktop' => 'Requires curl flags' ),
                    array( 'feature' => 'OWASP Best Practices', 'hs' => 'Safe defaults (no blind wildcards)', 'others' => 'Often insecure examples', 'desktop' => 'Manual configuration' ),
                ),
                'glossary'        => array(
                    array( 'term' => 'Preflight `OPTIONS` Request', 'def' => 'Browser check confirming `Access-Control-Allow-Origin` and methods before sending cross-origin JSON POSTs.' ),
                    array( 'term' => 'HSTS Preload', 'def' => 'Hardcoding HTTPS-only domain rules directly into browser source lists (`max-age >= 31536000`).' ),
                ),
                'troubleshooting' => array(
                    array( 'symptom' => 'HSTS header breaks staging subdomain without SSL', 'cause' => '`includeSubDomains` forces HTTPS across all child hosts.', 'fix' => 'Ensure every subdomain holds valid TLS before adding `includeSubDomains; preload`.' ),
                    array( 'symptom' => 'CORS still fails with credentials enabled', 'cause' => 'Browsers forbid `Access-Control-Allow-Origin: *` alongside `Access-Control-Allow-Credentials: true`.', 'fix' => 'Return an explicit allowlisted origin URL instead of `*`.' ),
                ),
                'companions'      => array( 'security-headers-audit', 'hsts-header-builder', 'cors-header-generator', 'http-headers-inspector', 'xss-payload-sanitizer' ),
                'faqs'            => array(
                    array( 'q' => 'Where do I add generated HTTP security headers on LiteSpeed or Apache?', 'a' => 'Add them inside your root `.htaccess` `<IfModule mod_headers.c>` block or via HackersShikkhok Security & Sitemaps `.htaccess` hardening.' ),
                ),
            ),
            'json_data' => array(
                'diagram_kind'    => 'ast_transform',
                'rfc'             => 'RFC 8259 JSON / RFC 4180 CSV / ISO 8601',
                'specs'           => array( 'RFC 8259 Strict', 'Client Memory Only', 'UTF-8 Lossless', '100% Free' ),
                'aliases'         => array( $id, strtolower( $name ), 'offline data formatter' ),
                'quick_answer'    => "{$name} handles {$desc} inside browser RAM with zero server transmission, strict RFC validation, and instant UTF-8 preservation.",
                'why_matter'      => 'Malformed JSON trailing commas, timezone-ambiguous Unix integers, and broken CSV quotes cause silent API crashes across microservices and mobile clients.',
                'samples'         => array( array( 'label' => 'Structured Sample', 'payload' => '{"ok":true,"platform":"HackersShikkhok"}' ) ),
                'steps'           => array( 'Paste raw JSON, CSV rows, or Unix epoch digits above.', 'Run validation/conversion in browser memory.', 'Copy formatted artifacts or export cleanly to `.txt`.' ),
                'personas'        => array(
                    array( 'role' => 'Backend & REST API Engineers', 'why' => 'Inspect API payloads, timestamps, and JSON trees cleanly in browser.' ),
                    array( 'role' => 'Data & BI Analysts', 'why' => 'Transform CSV datasets to JSON arrays without spreadsheet encoding corruption.' ),
                    array( 'role' => 'Mobile App Developers', 'why' => 'Audit Android/iOS response payloads and Asia/Dhaka timestamps accurately.' ),
                    array( 'role' => 'QA Automation Engineers', 'why' => 'Validate schema structure and boundary payloads before writing assertions.' ),
                ),
                'comparison'      => array(
                    array( 'feature' => 'Payload Confidentiality', 'hs' => 'Never leaves browser RAM', 'others' => 'Often sent to analytics backends', 'desktop' => 'Requires heavy IDE' ),
                    array( 'feature' => 'Error Diagnostics', 'hs' => 'Pinpoints parse failures clearly', 'others' => 'Silent failures', 'desktop' => 'Plugin dependent' ),
                ),
                'glossary'        => array(
                    array( 'term' => 'Strict JSON Serialization', 'def' => 'Formatting requiring double-quoted keys, UTF-8 strings, and zero trailing commas.' ),
                    array( 'term' => 'POSIX Epoch', 'def' => 'Elapsed seconds since January 1, 1970 UTC unaffected by local daylight savings.' ),
                ),
                'troubleshooting' => array(
                    array( 'symptom' => 'Parse fails on single-quoted JSON `{ \'a\': 1 }`', 'cause' => 'JavaScript object literals permit single quotes; standard JSON does not.', 'fix' => 'Wrap all property names and string values in double quotes (`"`).' ),
                ),
                'companions'      => array( 'json-formatter', 'json-validator', 'csv-json-converter', 'unix-timestamp-converter' ),
                'faqs'            => array(
                    array( 'q' => 'How big of a JSON/CSV payload can I process safely?', 'a' => 'Payloads up to several megabytes parse smoothly inside desktop/mobile browser memory in single-digit milliseconds.' ),
                ),
            ),
            'web_html' => array(
                'diagram_kind'    => 'ast_transform',
                'rfc'             => 'WHATWG HTML5 / W3C SVG 2.0 / CommonMark',
                'specs'           => array( 'Native DOMParser', 'XSS-Safe Output', 'Zero Uploads', 'Copy & Download' ),
                'aliases'         => array( $id, strtolower( $name ), 'html developer tool online' ),
                'quick_answer'    => "{$name} provides {$desc} using browser-native DOM parsing and clean markup normalization without injecting tracking bloat.",
                'why_matter'      => 'Unclosed HTML tags, unescaped angle brackets, bloated SVG path strings, and missing favicon declarations break accessibility, page speed, and search snippets.',
                'samples'         => array( array( 'label' => 'HTML Snippet', 'payload' => '<section><h2>Sample Markup</h2><p>Clean semantic content.</p></section>' ) ),
                'steps'           => array( 'Paste raw HTML, Markdown, or SVG XML above.', 'Click Process Result to execute the clean parser.', 'Copy verified output directly into your theme, template, or CMS block.' ),
                'personas'        => array(
                    array( 'role' => 'Frontend & WordPress Developers', 'why' => 'Clean template fragments, optimize inline SVG icons, and extract links fast.' ),
                    array( 'role' => 'Technical Content Authors', 'why' => 'Convert Markdown notes into clean HTML5 or strip messy Word markup.' ),
                    array( 'role' => 'Security Engineers', 'why' => 'Verify entity encoding behavior against raw HTML tags.' ),
                    array( 'role' => 'UI Designers', 'why' => 'Compact inline vector SVGs for razor-sharp lightweight pages.' ),
                ),
                'comparison'      => array(
                    array( 'feature' => 'Markup Purity', 'hs' => 'Clean semantic output, zero injected ads', 'others' => 'Adds tracking spans or old XHTML tags', 'desktop' => 'Requires Prettier/SVGO CLI' ),
                ),
                'glossary'        => array(
                    array( 'term' => 'DOMParser Tree', 'def' => 'Browser API parsing HTML/SVG strings into an inspectable element hierarchy.' ),
                    array( 'term' => 'Void Elements', 'def' => 'Self-contained HTML tags (`<br>`, `<img>`, `<meta>`, `<link>`) that require no closing tag.' ),
                ),
                'troubleshooting' => array(
                    array( 'symptom' => 'Inline `<script>` removed or escaped cleanly', 'cause' => 'Sanitization intentionally prevents executable script injection.', 'fix' => 'Use `html-entity-encoder` when displaying code safely inside `<pre>` blocks.' ),
                ),
                'companions'      => array( 'html-beautifier', 'html-minifier', 'html-validator', 'svg-path-optimizer' ),
                'faqs'            => array(
                    array( 'q' => 'Does minifying HTML break accessibility or SEO?', 'a' => 'No. Removing redundant whitespace and HTML comments shrinks byte transfer while keeping semantic headings, alt text, and structured landmarks intact.' ),
                ),
            ),
            'web_css' => array(
                'diagram_kind'    => 'ast_transform',
                'rfc'             => 'W3C CSS Color 4 / CSS Grid & Flexbox / WCAG 2.1 Luminance',
                'specs'           => array( 'WCAG AA Checked', 'GPU-Safe Rules', 'Live CSS Code', '100% Free' ),
                'aliases'         => array( $id, strtolower( $name ), 'css layout & ui generator' ),
                'quick_answer'    => "{$name} delivers {$desc} outputting clean, dependency-free modern CSS code ready to drop straight into Tailwind/vanilla stylesheets.",
                'why_matter'      => 'Hand-calculating fluid typography slopes, multi-layer shadows, flexbox alignment tokens, and WCAG luminance contrast ratios slows down frontend sprints.',
                'samples'         => array( array( 'label' => 'Default CSS Sample', 'payload' => '.card{padding:20px;border-radius:12px;}' ) ),
                'steps'           => array( 'Paste CSS rules or `key=value` parameters into the input workspace.', 'Run Process Result to generate clean modern CSS or accessibility ratios.', 'Inspect live swatch preview (where applicable) and copy into your stylesheet.' ),
                'personas'        => array(
                    array( 'role' => 'UI Engineers & Design Systems Leads', 'why' => 'Compute fluid `clamp()` scales, accessible color pairs, and elevation shadows.' ),
                    array( 'role' => 'WordPress & React Frontend Builders', 'why' => 'Generate crisp responsive CSS Grid and Flexbox layouts in seconds.' ),
                    array( 'role' => 'Accessibility Auditors', 'why' => 'Verify AA (4.5:1) and AAA (7.0:1) contrast compliance before deployment.' ),
                    array( 'role' => 'CS / Web Design Students', 'why' => 'Learn rem/vw scaling math and box-model syntax hands-on.' ),
                ),
                'comparison'      => array(
                    array( 'feature' => 'Generated CSS Cleanliness', 'hs' => 'Minimal standard CSS3/4 properties', 'others' => 'Bloated obsolete `-moz-/-webkit-` prefixes', 'desktop' => 'DevTools trial-and-error' ),
                ),
                'glossary'        => array(
                    array( 'term' => 'Relative Luminance (`L`)', 'def' => 'Linearized sRGB brightness weighted by human eye sensitivity (`0.2126R + 0.7152G + 0.0722B`).' ),
                    array( 'term' => 'Root EM (`rem`)', 'def' => 'CSS unit scaled relative to `<html>` font size (16px default) so user browser zoom works accessibly.' ),
                ),
                'troubleshooting' => array(
                    array( 'symptom' => '`backdrop-filter` blur appears flat white', 'cause' => 'Parent container has opaque background instead of `rgba(..., 0.25)` alpha transparency.', 'fix' => 'Keep glass panel background alpha between `0.12` and `0.35` over textured/colored backgrounds.' ),
                ),
                'companions'      => array( 'color-contrast-checker', 'css-clamp-calculator', 'css-units-converter', 'css-grid-generator', 'css-flexbox-playground' ),
                'faqs'            => array(
                    array( 'q' => 'Do modern browsers require vendor prefixes for Grid, Flexbox, or clamp()?', 'a' => 'No. Chrome, Edge, Safari, and Firefox natively support unprefixed Flexbox, Grid, CSS custom properties, and `clamp()` cleanly.' ),
                ),
            ),
            'web_js' => array(
                'diagram_kind'    => 'ast_transform',
                'rfc'             => 'ECMA-262 (ES2023) & Browser Web Storage/RegExp APIs',
                'specs'           => array( 'ES2023 Compliant', 'Client-Side Safe', 'Zero Eval', 'Instant Output' ),
                'aliases'         => array( $id, strtolower( $name ), 'javascript developer utility' ),
                'quick_answer'    => "{$name} executes {$desc} safely inside sandboxed parsing logic without executing untrusted `eval()` code.",
                'why_matter'      => 'Debugging minified scripts, complex RegExp capture patterns, HTTP cookie strings, and Storage quotas locally avoids trial-and-error inside live production sessions.',
                'samples'         => array( array( 'label' => 'JS Snippet', 'payload' => 'const ok = true;' ) ),
                'steps'           => array( 'Paste JavaScript code, cookie string, or `/regex/flags` + `---TEST---` pattern.', 'Click Process Result to parse cleanly without running unsafe `eval()`.', 'Copy output or diagnostics straight back into your codebase.' ),
                'personas'        => array(
                    array( 'role' => 'JavaScript & TypeScript Developers', 'why' => 'Test regex captures, inspect Storage sizes, and format scripts immediately.' ),
                    array( 'role' => 'Security Researchers', 'why' => 'Safely unpack minified scripts and inspect cookie flags visually.' ),
                    array( 'role' => 'QA Automation Writers', 'why' => 'Verify keyboard event identifiers (`e.key` vs `e.code`) for Playwright/Cypress tests.' ),
                ),
                'comparison'      => array(
                    array( 'feature' => 'Execution Safety', 'hs' => 'Static / safe lexical parsing (no unsafe eval)', 'others' => 'Heavy bundlers or risky sandboxes', 'desktop' => 'Node REPL' ),
                ),
                'glossary'        => array(
                    array( 'term' => 'ReDoS Guard', 'def' => 'Avoiding nested greedy quantifiers like `(a+)+` that stall regex backtracking.' ),
                    array( 'term' => 'HttpOnly Flag', 'def' => 'Cookie attribute hiding sensitive session cookies from JavaScript `document.cookie` reads.' ),
                ),
                'troubleshooting' => array(
                    array( 'symptom' => 'Regex matches whole line instead of shortest substring', 'cause' => 'Greedy quantifier (`.*`) without non-greedy modifier (`.*?`).', 'fix' => 'Add `?` after `+` or `*` (`.*?`) to match lazily.' ),
                ),
                'companions'      => array( 'regex-tester', 'js-beautifier', 'js-minifier', 'js-cookie-parser', 'js-event-keycode-inspector' ),
                'faqs'            => array(
                    array( 'q' => 'Does HackersShikkhok ever `eval()` pasted JavaScript snippets?', 'a' => 'Never. Formatters, minifiers, and AST token counters use static string/lexical passes so malicious code cannot execute.' ),
                ),
            ),
            'encoding' => array(
                'diagram_kind'    => 'codec_matrix',
                'rfc'             => 'RFC 4648 (Base64/32) / RFC 3986 (URI) / ITU-R M.1677',
                'specs'           => array( 'Lossless Round-Trip', 'UTF-8 Multi-Byte', 'Zero Uploads', 'Swap I/O Ready' ),
                'aliases'         => array( $id, strtolower( $name ), 'utf8 encoder decoder online' ),
                'quick_answer'    => "{$name} executes {$desc} deterministically inside browser RAM with strict UTF-8 multi-byte parity so characters never break on encode/decode round-trips.",
                'why_matter'      => 'Legacy `btoa()` calls crash immediately on Bengali or emoji input (`InvalidCharacterError`). Proper `TextEncoder` UTF-8 encoding guarantees zero data corruption across APIs and CTF decoding challenges.',
                'samples'         => array( array( 'label' => 'Encode/Decode Test', 'payload' => 'HackersShikkhok Security & Code' ) ),
                'steps'           => array( 'Paste plaintext or encoded payload into the editor above.', 'Click Process Result to transform via strict RFC byte streams.', 'Use Swap Input/Output or Copy Output to test round-trip parity immediately.' ),
                'personas'        => array(
                    array( 'role' => 'API & Integration Engineers', 'why' => 'Verify query URL encoding, hex payloads, and Base64URL secrets accurately.' ),
                    array( 'role' => 'CTF & Cryptography Students', 'why' => 'Analyze Caesar shifts, ROT13, Atbash, Vigenère, Morse, and binary frames quickly.' ),
                    array( 'role' => 'Systems Programmers', 'why' => 'Translate byte sequences seamlessly between binary, hex, ASCII, and UTF-8.' ),
                ),
                'comparison'      => array(
                    array( 'feature' => 'Unicode/Bangla Safety', 'hs' => 'Full UTF-8 TextEncoder round-trip', 'others' => 'Crashes on non-Latin1 `btoa()` calls', 'desktop' => 'Python/CyberChef' ),
                ),
                'glossary'        => array(
                    array( 'term' => 'Percent-Encoding (`%XX`)', 'def' => 'Replacing reserved URL symbols with `%` followed by two uppercase hex nibbles.' ),
                    array( 'term' => 'Monoalphabetic Substitution', 'def' => 'Fixed alphabet letter shifts (Caesar, ROT13, Atbash) vulnerable to frequency analysis.' ),
                ),
                'troubleshooting' => array(
                    array( 'symptom' => 'Base64 decode rejects URL-safe `-` or `_` tokens', 'cause' => 'Strict standard decoders reject URL-safe alphabet characters.', 'fix' => 'Use our `base64-url-safe-codec` which automatically normalizes `-`/`_` and missing `=` padding.' ),
                ),
                'companions'      => array( 'base64-url-safe-codec', 'hex-string-converter', 'uri-component-encoder', 'caesar-cipher-tool', 'rot13-encoder-decoder' ),
                'faqs'            => array(
                    array( 'q' => 'Is Base64 or Caesar cipher secure encryption?', 'a' => 'Never! Encodings (Base64, Hex, Binary) and historical ciphers (Caesar, ROT13, Atbash) provide zero secrecy and are instantly reversible by anyone.' ),
                ),
            ),
            'network' => array(
                'diagram_kind'    => 'network_alu',
                'rfc'             => 'RFC 4632 (CIDR) / RFC 4291 (IPv6) / IEEE 802 / IANA Ports',
                'specs'           => array( '32-Bit Unsigned Bitwise', 'ISP & Cloud Ready', 'Zero Probes Sent', '100% Free' ),
                'aliases'         => array( $id, strtolower( $name ), 'network subnet ip calculator' ),
                'quick_answer'    => "{$name} performs {$desc} mathematically without scanning external networks—providing exact subnet ranges, binary masks, throughput math, and IANA references.",
                'why_matter'      => 'A single off-by-one CIDR prefix calculation or bandwidth bit/byte mix-up causes overlapping cloud VPCs, broken MikroTik firewall ACLs, or under-provisioned backup links.',
                'samples'         => array( array( 'label' => 'LAN Sample', 'payload' => '192.168.10.0/24' ) ),
                'steps'           => array( 'Enter IP, CIDR prefix, MAC address, or port/size value above.', 'Run bitwise calculation cleanly inside browser memory.', 'Verify usable host boundaries or port metadata before applying router/firewall rules.' ),
                'personas'        => array(
                    array( 'role' => 'ISP, MikroTik & Cisco Network Admins', 'why' => 'Divide VLSM allocations and normalize MAC formats cleanly.' ),
                    array( 'role' => 'Cloud / Kubernetes Architects', 'why' => 'Plan non-overlapping VPC CIDR ranges across availability zones.' ),
                    array( 'role' => 'Networking Students (CCNA / CSE)', 'why' => 'Inspect 32-bit binary IP octets and broadcast boundaries step-by-step.' ),
                ),
                'comparison'      => array(
                    array( 'feature' => 'Zero External Scanning', 'hs' => 'Pure math in RAM (safe for internal IPs)', 'others' => 'Logs queried internal topologies', 'desktop' => '`ipcalc` CLI' ),
                ),
                'glossary'        => array(
                    array( 'term' => 'Mbps vs MB/s (Bits vs Bytes)', 'def' => 'Network speeds are measured in Megabits/sec (divide by 8 to obtain Megabytes/sec file transfer rate).' ),
                    array( 'term' => 'Network ID & Broadcast IP', 'def' => 'Lowest and highest addresses inside a CIDR range reserved by routing protocols.' ),
                ),
                'troubleshooting' => array(
                    array( 'symptom' => 'Router rejects assigned host IP inside `/24` block', 'cause' => 'Address picked matches `.0` Network ID or `.255` Broadcast IP.', 'fix' => 'Assign interfaces strictly inside the First Usable to Last Usable range shown.' ),
                ),
                'companions'      => array( 'cidr-subnet-calculator', 'ipv4-to-binary-converter', 'ipv6-address-parser', 'port-directory-reference', 'bandwidth-transfer-calculator' ),
                'faqs'            => array(
                    array( 'q' => 'Does entering private `10.x.x.x` or `192.168.x.x` office IPs scan my router?', 'a' => 'No. All calculations run mathematically from the address bits without opening network sockets or scanning hosts.' ),
                ),
            ),
            'dns' => array(
                'diagram_kind'    => 'seo_crawler',
                'rfc'             => 'RFC 1035 / RFC 7208 (SPF) / RFC 7489 (DMARC) / RFC 8446 (TLS)',
                'specs'           => array( 'IETF RFC Compliant', 'Email & TLS Hygiene', 'Copy-Ready DNS TXT', 'Free Utility' ),
                'aliases'         => array( $id, strtolower( $name ), 'dns spf dmarc tls helper' ),
                'quick_answer'    => "{$name} builds and documents {$desc} aligned with strict IETF email authentication, reverse DNS, TLS 1.3 security, and HTTP semantics.",
                'why_matter'      => 'Misconfigured SPF/DMARC DNS records cause legitimate transactional emails to bounce or land in spam, while weak TLS cipher configurations fail PCI/browser security checks.',
                'samples'         => array( array( 'label' => 'Domain Reference', 'payload' => 'hackersshikkhok.com' ) ),
                'steps'           => array( 'Review or enter your host parameters above.', 'Generate or inspect the standards-verified DNS/TLS policy.', 'Publish the TXT/status configuration to your DNS provider and test propagation.' ),
                'personas'        => array(
                    array( 'role' => 'Domain & Mail Server Admins', 'why' => 'Prevent domain spoofing and keep Gmail/Outlook inbox placement clean.' ),
                    array( 'role' => 'DevSecOps & TLS Maintainers', 'why' => 'Standardize forward-secrecy AEAD cipher suites across Nginx/LiteSpeed.' ),
                ),
                'comparison'      => array(
                    array( 'feature' => 'RFC 7208/7489 Alignment', 'hs' => 'Copy-ready verified TXT strings', 'others' => 'Outdated insecure `+all` advice', 'desktop' => '`dig` lookups' ),
                ),
                'glossary'        => array(
                    array( 'term' => 'SPF 10-Lookup Cap', 'def' => 'RFC 7208 strict limit above which `include:` redirects fail with PermError.' ),
                    array( 'term' => 'Forward Secrecy (ECDHE)', 'def' => 'Key exchange protecting past recorded traffic even if server private key is later leaked.' ),
                ),
                'troubleshooting' => array(
                    array( 'symptom' => 'Multiple SPF TXT records break Gmail delivery', 'cause' => 'Domain has two separate `v=spf1` records instead of one merged line.', 'fix' => 'Merge all authorized mail senders into a single `v=spf1 ... ~all` TXT record.' ),
                ),
                'companions'      => array( 'dns-spf-record-builder', 'dns-dmarc-record-builder', 'dns-record-types-guide', 'reverse-dns-ptr-guide', 'http-status-directory' ),
                'faqs'            => array(
                    array( 'q' => 'Should new domains start DMARC with `p=none` or `p=reject`?', 'a' => 'Start briefly with `p=none` while reviewing `rua=` reports to confirm legitimate senders pass SPF/DKIM, then tighten to `p=quarantine` and `p=reject`.' ),
                ),
            ),
            'seo_meta' => array(
                'diagram_kind'    => 'seo_crawler',
                'rfc'             => 'Google Search Essentials / RFC 9309 (Robots) / OpenGraph',
                'specs'           => array( 'Google Rich Result Safe', 'Zero Bloated Scripts', 'Instant Markup', '100% Free' ),
                'aliases'         => array( $id, strtolower( $name ), 'technical seo builder' ),
                'quick_answer'    => "{$name} assists website owners and engineers with {$desc} adhering strictly to Google Search Essentials, canonical consolidation, and Core Web Vitals thresholds.",
                'why_matter'      => 'Duplicate canonicals, bloated H1 outlines, broken XML sitemaps, and poorly configured `robots.txt` waste crawl budget and prevent Google from indexing your core pages.',
                'samples'         => array( array( 'label' => 'Site Metadata Sample', 'payload' => 'https://hackersshikkhok.com/' ) ),
                'steps'           => array( 'Enter your page title, URL, HTML headings, or sitemap XML above.', 'Run validation or generate crawl-ready tags.', 'Verify with Google Search Console URL Inspection after deploying.' ),
                'personas'        => array(
                    array( 'role' => 'Technical SEO Specialists', 'why' => 'Audit heading outlines, canonical URLs, sitemaps, and robots directives.' ),
                    array( 'role' => 'Bloggers & WordPress Publishers', 'why' => 'Craft crisp 1200×630 OpenGraph and X Cards so social links always render thumbnails.' ),
                    array( 'role' => 'Web Performance Engineers', 'why' => 'Benchmark LCP, INP, and CLS scores cleanly against Google ranking targets.' ),
                ),
                'comparison'      => array(
                    array( 'feature' => 'Search Console Alignment', 'hs' => 'Follows RFC 9309, Sitemaps 0.9 & CWV', 'others' => 'Outdated meta-keywords bloat', 'desktop' => 'Paid crawlers' ),
                ),
                'glossary'        => array(
                    array( 'term' => 'Crawl Budget', 'def' => 'Number of URLs Googlebot crawls before stopping—wasted by infinite parameters or `/wp-includes/` indexes.' ),
                    array( 'term' => 'CLS (Cumulative Layout Shift)', 'def' => 'Visual stability score (< 0.1) checking whether elements jump while loading.' ),
                ),
                'troubleshooting' => array(
                    array( 'symptom' => 'Updated OpenGraph image still missing when shared on Facebook', 'cause' => 'Social platforms aggressively cache fetched link cards.', 'fix' => 'Clear cache and re-scrape using Facebook Sharing Debugger after verifying `og:image:secure_url`.' ),
                ),
                'companions'      => array( 'meta-tag-generator', 'open-graph-generator', 'meta-canonical-checker', 'robots-txt-builder', 'sitemap-xml-validator' ),
                'faqs'            => array(
                    array( 'q' => 'Does adding `<meta name="keywords">` alone rank a page?', 'a' => 'Google ignores `meta keywords` spam; ranking comes from unique topical depth, clear H1/H2 hierarchy, fast Core Web Vitals, accurate Schema JSON-LD, and helpful content.' ),
                ),
            ),
            'electronics' => array(
                'diagram_kind'    => 'ram_sandbox',
                'rfc'             => 'IEC 60062 Color Code / Ohm’s Law / ISO 6983 G-Code',
                'specs'           => array( 'Deterministic Physics Math', 'Lab & Maker Ready', 'Zero Uploads', '100% Free' ),
                'aliases'         => array( $id, strtolower( $name ), 'electronics hardware lab calculator' ),
                'quick_answer'    => "{$name} computes {$desc} directly from electrical and CNC standards cleanly inside your browser without clunky desktop simulators.",
                'why_matter'      => 'Misreading a resistor multiplier band or underestimating power dissipation (`P = V²/R`) burns components instantly during prototyping.',
                'samples'         => array( array( 'label' => 'Hardware Test', 'payload' => 'V=12, R=470' ) ),
                'steps'           => array( 'Enter circuit parameters, band colors, or G-code toolpath lines above.', 'Run deterministic engineering calculations.', 'Verify power wattage / feed counts before powering your circuit or CNC spindle.' ),
                'personas'        => array(
                    array( 'role' => 'Embedded / Arduino / ESP32 Makers', 'why' => 'Calculate current-limiting resistors and inspect breadboard values fast.' ),
                    array( 'role' => 'EEE & Robotics Students', 'why' => 'Verify lab bench measurements against theoretical IEC/Ohm values.' ),
                    array( 'role' => 'CNC & 3D Printing Operators', 'why' => 'Audit rapid G0 moves vs linear G1 cuts before starting jobs.' ),
                ),
                'comparison'      => array(
                    array( 'feature' => 'Bench Speed on Phone', 'hs' => 'Opens cleanly next to soldering iron', 'others' => 'Ad-cluttered calculators', 'desktop' => 'Heavy CAD/SPICE suites' ),
                ),
                'glossary'        => array(
                    array( 'term' => 'Power Dissipation (`P = V × I`)', 'def' => 'Heat generated by current flowing through resistance, measured in Watts.' ),
                    array( 'term' => 'Tolerance Band', 'def' => 'Final resistor stripe (`Gold ±5%`, `Brown ±1%`) defining maximum real deviation.' ),
                ),
                'troubleshooting' => array(
                    array( 'symptom' => 'Resistors overheat despite correct voltage division', 'cause' => 'Exceeded quarter-watt (`0.25W`) power rating.', 'fix' => 'Check `P = V × I` above and step up to a `0.5W`, `1W`, or ceramic power resistor.' ),
                ),
                'companions'      => array( 'ohms-law-calculator', 'resistor-color-code', 'gcode-stats', 'color-contrast-checker' ),
                'faqs'            => array(
                    array( 'q' => 'Can I test both Volts/Ohms and Amps inputs?', 'a' => 'Yes. Provide any two known parameters (`V=12, R=470` or `V=5, I=0.02`) cleanly to solve the remaining circuit values.' ),
                ),
            ),
        );

        return $profiles[ $family_key ] ?? $profiles['encoding'];
    }
}
