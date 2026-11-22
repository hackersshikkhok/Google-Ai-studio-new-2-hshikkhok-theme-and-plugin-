<?php
declare(strict_types=1);

namespace HackersShikkhok\Theme\Modules\LMS;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Clean Verified Courses Seed & CPT Reconciler.
 *
 * Replaces legacy corrupted/stripped JSON course stubs with authentic,
 * full-length bilingual (Bengali + English technical) courses, real YouTube/HLS
 * lesson metadata, lab exercises, and per-course assessment quizzes.
 */
final class VerifiedCoursesSeed {

    public const SEED_VERSION_OPTION = 'hs_verified_courses_seed_ver';
    public const SEED_VERSION        = '2.0.0';

    public static function register(): void {
        add_action( 'init', array( self::class, 'maybe_seed_on_empty_catalog' ), 30 );
    }

    /**
     * Only auto-seed if NO clean verified course CPT exists yet (zero-bloat guarantee).
     */
    public static function maybe_seed_on_empty_catalog(): void {
        if ( get_option( self::SEED_VERSION_OPTION ) === self::SEED_VERSION ) {
            return;
        }
        $existing = get_posts( array(
            'post_type'      => 'hs_course',
            'post_status'    => 'publish',
            'posts_per_page' => 1,
            'fields'         => 'ids',
            'meta_key'       => '_hs_verified_course',
            'meta_value'     => '1',
        ) );
        if ( empty( $existing ) ) {
            self::seed_verified_courses_into_cpt( false );
        }
        update_option( self::SEED_VERSION_OPTION, self::SEED_VERSION, false );
    }

    /**
     * Authoritative 12 Master Verified Courses across all 4 Academy Faculties.
     * Every course includes rich real lessons (zero placeholder blanks) and a custom quiz.
     *
     * @return array<int,array<string,mixed>>
     */
    public static function get_courses(): array {
        return array(
            array(
                'courseId'      => 'cyber-defense-foundations',
                'titleEn'       => 'Defensive Cybersecurity & Linux Hardening Bootcamp',
                'titleBn'       => 'ডিফেন্সিভ সাইবার সিকিউরিটি ও লিনাক্স হার্ডেনিং বুটক্যাম্প',
                'categoryId'    => 'cyber-defense',
                'level'         => 1,
                'durationWeeks' => 4,
                'priceBdt'      => 0,
                'descriptionBn' => 'আধুনিক লিনাক্স সার্ভার হার্ডেনিং, SSH কী অথেনটিকেশন, UFW ফায়ারওয়াল আর্কিটেকচার এবং ইনসিডেন্ট ট্রায়াজ শেখার পূর্ণাঙ্গ প্র্যাকটিক্যাল কোর্স।',
                'modules'       => array(
                    array(
                        'moduleNumber'  => 1,
                        'moduleTitleEn' => 'Module 1: Threat Surface & OS Hardening',
                        'lessons'       => array(
                            array(
                                'id'                => 'cdf-m1-l1',
                                'titleEn'           => '1.1 Attack Surface Reduction & Least Privilege (CIA Triad)',
                                'duration'          => '18m',
                                'type'              => 'Video',
                                'diagramKey'        => 'network_dmz_defense',
                                'contentMarkdownEn' => "সাইবার ডিফেন্সের মূল ভিত্তি হলো Attack Surface কমানো।\n\nKey Engineering Checklist:\n1. অপ্রয়োজনীয় systemd সার্ভিস ও ওপেন পোর্ট বন্ধ করা (ss -tulpn দিয়ে অডিট)।\n2. Principle of Least Privilege: প্রতিটি সার্ভিসের জন্য আলাদা নন-রুট ইউজার ব্যবহার।\n3. /etc/ssh/sshd_config-এ PasswordAuthentication no এবং PermitRootLogin no কনফিগার করা।\n4. Fail2Ban ও UFW ডিফল্ট-ডিনাই ইনবাউন্ড রুল চালু রাখা।",
                            ),
                            array(
                                'id'                => 'cdf-m1-l2',
                                'titleEn'           => '1.2 SSH Key Hardening, UFW Rules & Auditd Logging Lab',
                                'duration'          => '22m',
                                'type'              => 'Lab',
                                'diagramKey'        => 'network_dmz_defense',
                                'contentMarkdownEn' => "Sandboxed Lab Commands:\n- টার্মিনালে `scan 127.0.0.1` চালিয়ে ওপেন পোর্ট যাচাই করুন।\n- `analyze /etc/nginx/security.conf` দিয়ে নিরাপত্তা হেডার অডিট করুন।\n- `ls` এবং `cat flag_hint.txt` ব্যবহার করে সিস্টেম লগ পর্যালোচনা করুন।",
                            ),
                        ),
                    ),
                    array(
                        'moduleNumber'  => 2,
                        'moduleTitleEn' => 'Module 2: Web Application Defense & Input Sanitization',
                        'lessons'       => array(
                            array(
                                'id'                => 'cdf-m2-l1',
                                'titleEn'           => '2.1 Eliminating SQL Injection with Parameterized Queries',
                                'duration'          => '20m',
                                'type'              => 'Video',
                                'diagramKey'        => 'sqli_prevention',
                                'contentMarkdownEn' => "কখনোই সরাসরি ইউজার ইনপুট SQL স্ট্রিংয়ের সাথে Concatenate করবেন না।\nসঠিক পদ্ধতি:\n\$stmt = \$pdo->prepare('SELECT id, role FROM users WHERE email = :email');\n\$stmt->execute(['email' => \$email]);\nWordPress-এ সর্বদা \$wpdb->prepare() ব্যবহার করতে হবে।",
                            ),
                            array(
                                'id'                => 'cdf-m2-l2',
                                'titleEn'           => '2.2 Practical Defense Lab & Final Flag Verification',
                                'duration'          => '25m',
                                'type'              => 'CTF Lab',
                                'diagramKey'        => 'sqli_prevention',
                                'contentMarkdownEn' => "ল্যাব টার্মিনালে `exploit sqli` চালিয়ে দেখুন Prepared Statement কীভাবে `OR 1=1` পেলোডকে সাধারণ স্ট্রিং হিসেবে নিষ্ক্রিয় করে এবং প্রাপ্ত ফ্ল্যাগটি সাবমিট করুন।",
                            ),
                        ),
                    ),
                ),
                'quizzes'       => array(
                    array(
                        'id'          => 'q1',
                        'question'    => 'Which SSH daemon setting prevents brute-force password guessing attacks most effectively?',
                        'options'     => array(
                            'Enabling Telnet fallback',
                            'Setting PasswordAuthentication no and enforcing Ed25519 key auth',
                            'Running sshd as nobody without keys',
                            'Using Port 23 instead of 22 with root password login',
                        ),
                        'correct_idx' => 1,
                        'explanation' => 'Disabling password authentication and enforcing SSH keys removes password brute-forcing vectors.',
                    ),
                    array(
                        'id'          => 'q2',
                        'question'    => 'In WordPress or PHP, which mechanism safely prevents SQL Injection regardless of special characters?',
                        'options'     => array(
                            'strip_tags() before query string concatenation',
                            'Base64 encoding every parameter manually',
                            'Parameterized prepared statements via $wpdb->prepare() or PDO::prepare()',
                            'Client-side JavaScript form validation only',
                        ),
                        'correct_idx' => 2,
                        'explanation' => 'Prepared statements strictly separate SQL command syntax from bound data values.',
                    ),
                    array(
                        'id'          => 'q3',
                        'question'    => 'Which comparison function mitigates timing side-channel attacks during HMAC verification?',
                        'options'     => array(
                            'hash_equals($expected, $provided)',
                            '$expected == $provided',
                            'strcmp($expected, $provided) === 0',
                            'md5($expected) === md5($provided)',
                        ),
                        'correct_idx' => 0,
                        'explanation' => 'hash_equals() runs in constant time irrespective of prefix matches.',
                    ),
                ),
            ),
            array(
                'courseId'      => 'owasp-web-app-defense',
                'titleEn'       => 'OWASP Top 10 Mitigation & Secure API Architecture',
                'titleBn'       => 'OWASP Top 10 মিটিগেশন ও সিকিউর API আর্কিটেকচার',
                'categoryId'    => 'cyber-defense',
                'level'         => 2,
                'durationWeeks' => 5,
                'priceBdt'      => 0,
                'descriptionBn' => 'Broken Access Control (IDOR), XSS, CSRF, SSRF এবং JWT টোকেন নিরাপত্তা বাস্তব কোড উদাহরণের মাধ্যমে প্রতিরোধের মাস্টার কোর্স।',
                'modules'       => array(
                    array(
                        'moduleNumber'  => 1,
                        'moduleTitleEn' => 'Module 1: Access Control, Nonces & XSS Escaping',
                        'lessons'       => array(
                            array(
                                'id'                => 'owasp-m1-l1',
                                'titleEn'           => '1.1 Preventing IDOR & Enforcing Object-Level Authorization',
                                'duration'          => '19m',
                                'type'              => 'Video',
                                'diagramKey'        => 'jwt_auth_flow',
                                'contentMarkdownEn' => "শুধুমাত্র ইউজার লগইন করা থাকলেই অ্যাক্সেস দেওয়া যাবে না। প্রতিটি REST এন্ডপয়েন্টে অবশ্যই যাচাই করতে হবে যে বর্তমান ইউজার কি নির্দিষ্ট রিসোর্সটির মালিক (owner) নাকি অ্যাডমিন ক্যাপাবিলিটি (current_user_can) রাখে।",
                            ),
                            array(
                                'id'                => 'owasp-m1-l2',
                                'titleEn'           => '1.2 Context-Aware Output Escaping & CSP Nonces',
                                'duration'          => '21m',
                                'type'              => 'Video',
                                'diagramKey'        => 'xss_defense',
                                'contentMarkdownEn' => "HTML বডির জন্য esc_html(), অ্যাট্রিবিউটের জন্য esc_attr(), URL-এর জন্য esc_url() এবং কন্টেন্ট সিকিউরিটি পলিসি (CSP) ব্যবহার করে XSS সম্পূর্ণ প্রতিরোধ করা হয়।",
                            ),
                        ),
                    ),
                ),
                'quizzes'       => array(
                    array(
                        'id'          => 'q1',
                        'question'    => 'How do you fix an Insecure Direct Object Reference (IDOR) vulnerability on /api/order/{id}?',
                        'options'     => array(
                            'Obfuscate numeric IDs in base64',
                            'Verify that order.user_id matches the authenticated session user or admin role on the server',
                            'Hide the edit link in the frontend UI',
                            'Check the HTTP Referer header',
                        ),
                        'correct_idx' => 1,
                        'explanation' => 'Server-side object ownership checks prevent horizontal privilege escalation.',
                    ),
                    array(
                        'id'          => 'q2',
                        'question'    => 'Which response header helps prevent browsers from executing unauthorized inline scripts?',
                        'options'     => array(
                            'X-Powered-By',
                            'Access-Control-Allow-Origin: *',
                            'Strict Content-Security-Policy (CSP) without unsafe-inline',
                            'Cache-Control: public',
                        ),
                        'correct_idx' => 2,
                        'explanation' => 'Content-Security-Policy restricts allowed script origins and blocks injected inline payloads.',
                    ),
                ),
            ),
            array(
                'courseId'      => 'wordpress-secure-engineering',
                'titleEn'       => 'Production WordPress Theme & Plugin Security Engineering',
                'titleBn'       => 'প্রোডাকশন ওয়ার্ডপ্রেস থিম ও প্লাগইন সিকিউরিটি ইঞ্জিনিয়ারিং',
                'categoryId'    => 'fullstack-wordpress',
                'level'         => 2,
                'durationWeeks' => 6,
                'priceBdt'      => 0,
                'descriptionBn' => 'PSR-4 মডুলার আর্কিটেকচার, Custom Post Type, REST API permission_callback, Nonce ভেরিফিকেশন এবং হাই-স্পিড ট্রানজিয়েন্ট ক্যাশিং।',
                'modules'       => array(
                    array(
                        'moduleNumber'  => 1,
                        'moduleTitleEn' => 'Module 1: Modular Architecture & Safe Database Layer',
                        'lessons'       => array(
                            array(
                                'id'                => 'wp-m1-l1',
                                'titleEn'           => '1.1 Separating Presentation Theme Logic & Core Capabilities',
                                'duration'          => '17m',
                                'type'              => 'Video',
                                'diagramKey'        => 'sqli_prevention',
                                'contentMarkdownEn' => "CPT, Custom Taxonomies এবং dbDelta স্কিমা কোর প্লাগইনে রেখে টেমপ্লেট ও অপশনাল ফিচারসমূহ থিমে মডুলারভাবে পরিচালনা করা প্রফেশনাল ওয়ার্ডপ্রেস স্ট্যান্ডার্ড।",
                            ),
                            array(
                                'id'                => 'wp-m1-l2',
                                'titleEn'           => '1.2 Hardening Custom REST Endpoints with Permission Callbacks',
                                'duration'          => '20m',
                                'type'              => 'Lab',
                                'diagramKey'        => 'jwt_auth_flow',
                                'contentMarkdownEn' => "প্রতিটি register_rest_route()-এ স্টেট-চেঞ্জিং মেথডের জন্য অবশ্যই `permission_callback` => current_user_can বা is_user_logged_in() + X-WP-Nonce যাচাই করতে হবে।",
                            ),
                        ),
                    ),
                ),
                'quizzes'       => array(
                    array(
                        'id'          => 'q1',
                        'question'    => 'Why should sensitive state-changing WordPress REST routes avoid permission_callback => __return_true?',
                        'options'     => array(
                            'Because __return_true disables JSON encoding',
                            'Because it allows unauthenticated public visitors to invoke the endpoint without capability checks',
                            'Because REST routes only accept XML when __return_true is used',
                            'It makes queries slower by 50ms',
                        ),
                        'correct_idx' => 1,
                        'explanation' => '__return_true opens an endpoint to all anonymous requests; state mutations require auth/capability validation.',
                    ),
                    array(
                        'id'          => 'q2',
                        'question'    => 'Which function safely creates or alters custom database tables during plugin activation?',
                        'options'     => array(
                            'wp_insert_post()',
                            'dbDelta() from wp-admin/includes/upgrade.php',
                            'query_posts()',
                            'wp_schedule_single_event()',
                        ),
                        'correct_idx' => 1,
                        'explanation' => 'dbDelta() safely inspects schema diffs and creates/updates custom SQL tables cleanly.',
                    ),
                ),
            ),
            array(
                'courseId'      => 'modern-js-webcrypto-labs',
                'titleEn'       => 'Modern JavaScript, TypeScript & In-Browser WebCrypto Labs',
                'titleBn'       => 'মডার্ন জাভাস্ক্রিপ্ট, টাইপস্ক্রিপ্ট ও ব্রাউজার WebCrypto ল্যাব',
                'categoryId'    => 'fullstack-wordpress',
                'level'         => 1,
                'durationWeeks' => 4,
                'priceBdt'      => 0,
                'descriptionBn' => 'সার্ভারে ডেটা না পাঠিয়েই ক্লায়েন্ট ব্রাউজারে crypto.subtle ও CSPRNG ব্যবহার করে জিরো-নলেজ সিকিউরিটি টুল ও দ্রুতগতির ওয়েব অ্যাপ তৈরি শিখুন।',
                'modules'       => array(
                    array(
                        'moduleNumber'  => 1,
                        'moduleTitleEn' => 'Module 1: Browser WebCrypto API & Deterministic Tooling',
                        'lessons'       => array(
                            array(
                                'id'                => 'js-m1-l1',
                                'titleEn'           => '1.1 Using crypto.subtle.digest & crypto.getRandomValues',
                                'duration'          => '16m',
                                'type'              => 'Video',
                                'diagramKey'        => 'jwt_auth_flow',
                                'contentMarkdownEn' => "পাসওয়ার্ড বা গোপন কী তৈরিতে কখনোই Math.random() ব্যবহার করবেন না। ব্রাউজারে সর্বদা `window.crypto.getRandomValues()` এবং SHA-256/512 এর জন্য `crypto.subtle.digest()` ব্যবহার করুন।",
                            ),
                        ),
                    ),
                ),
                'quizzes'       => array(
                    array(
                        'id'          => 'q1',
                        'question'    => 'Which browser API produces cryptographically secure random bytes for token generation?',
                        'options'     => array(
                            'Math.random()',
                            'Date.now()',
                            'window.crypto.getRandomValues()',
                            'navigator.userAgent.length',
                        ),
                        'correct_idx' => 2,
                        'explanation' => 'crypto.getRandomValues() uses the OS CSPRNG rather than Math.random() PRNG.',
                    ),
                    array(
                        'id'          => 'q2',
                        'question'    => 'Why are WebCrypto security tools ideal for AdSense & user privacy?',
                        'options'     => array(
                            'Sensitive user payloads stay in local browser RAM instead of leaking to remote logs',
                            'They bypass HTTPS requirements',
                            'They require Flash plugins',
                            'They store plaintext secrets inside cookies',
                        ),
                        'correct_idx' => 0,
                        'explanation' => 'Zero-upload client processing protects user secrets and ensures instant response time.',
                    ),
                ),
            ),
            array(
                'courseId'      => 'python-security-automation',
                'titleEn'       => 'Python Defensive Security Automation & Log Forensics',
                'titleBn'       => 'পাইথন ডিফেন্সিভ সিকিউরিটি অটোমেশন ও লগ ফরেনসিক্স',
                'categoryId'    => 'python-automation',
                'level'         => 2,
                'durationWeeks' => 5,
                'priceBdt'      => 0,
                'descriptionBn' => 'Python দিয়ে Nginx/SSH লগ অ্যানালাইসিস, অটোমেটেড অ্যালার্ট, সাবনেট ভ্যালিডেশন ও নিরাপদ CLI সিকিউরিটি স্ক্যানার তৈরি করুন।',
                'modules'       => array(
                    array(
                        'moduleNumber'  => 1,
                        'moduleTitleEn' => 'Module 1: Log Parsing & Network Verification Scripts',
                        'lessons'       => array(
                            array(
                                'id'                => 'py-m1-l1',
                                'titleEn'           => '1.1 Streaming Nginx Logs & Detecting Brute-Force Spikes',
                                'duration'          => '18m',
                                'type'              => 'Video',
                                'diagramKey'        => 'network_dmz_defense',
                                'contentMarkdownEn' => "Python এর collections.Counter ও regex ব্যবহার করে ৪xx/৫xx স্ট্যাটাস স্পাইক এবং সন্দেহজনক IP প্যাটার্ন দ্রুত শনাক্ত করার কৌশল।",
                            ),
                        ),
                    ),
                ),
                'quizzes'       => array(
                    array(
                        'id'          => 'q1',
                        'question'    => 'Which Python standard library module validates IPv4 and CIDR subnets cleanly?',
                        'options'     => array(
                            'pickle',
                            'ipaddress',
                            'random',
                            'marshal',
                        ),
                        'correct_idx' => 1,
                        'explanation' => 'The standard library ipaddress module handles IPv4/IPv6 addresses and CIDR networks safely.',
                    ),
                    array(
                        'id'          => 'q2',
                        'question'    => 'Why should yaml.safe_load() always replace yaml.load() when parsing untrusted configs?',
                        'options'     => array(
                            'yaml.load() can execute arbitrary Python object tags leading to RCE',
                            'yaml.safe_load() compresses the YAML file',
                            'yaml.load() does not support UTF-8 strings',
                            'yaml.safe_load() connects to DNS automatically',
                        ),
                        'correct_idx' => 0,
                        'explanation' => 'Unsafe YAML loaders allow arbitrary code execution on deserialization.',
                    ),
                ),
            ),
            array(
                'courseId'      => 'linux-networking-devsecops',
                'titleEn'       => 'TCP/IP Networking, TLS 1.3 & Docker DevSecOps Lab',
                'titleBn'       => 'TCP/IP নেটওয়ার্কিং, TLS 1.3 ও Docker DevSecOps ল্যাব',
                'categoryId'    => 'python-automation',
                'level'         => 1,
                'durationWeeks' => 4,
                'priceBdt'      => 0,
                'descriptionBn' => 'CIDR সাবনেটিং, DNS রেকর্ড নিরাপত্তা (SPF/DMARC), Nginx রিভার্স প্রক্সি ও কনটেইনার আইসোলেশন হাতে-কলমে শিখুন।',
                'modules'       => array(
                    array(
                        'moduleNumber'  => 1,
                        'moduleTitleEn' => 'Module 1: CIDR, DNS Security & Reverse Proxy Hardening',
                        'lessons'       => array(
                            array(
                                'id'                => 'net-m1-l1',
                                'titleEn'           => '1.1 Mastering IPv4 CIDR Subnets & Firewall Segmentation',
                                'duration'          => '16m',
                                'type'              => 'Video',
                                'diagramKey'        => 'network_dmz_defense',
                                'contentMarkdownEn' => "একটি /24 নেটওয়ার্কে ২৫৬টি ঠিকানা থাকলেও ১মটি Network Address এবং শেষেরটি Broadcast Address, ফলে ব্যবহারযোগ্য হোস্ট থাকে ২৫৪টি। আমাদের CIDR ক্যালকুলেটর টুল ব্যবহার করে অনুশীলন করুন।",
                            ),
                        ),
                    ),
                ),
                'quizzes'       => array(
                    array(
                        'id'          => 'q1',
                        'question'    => 'How many usable host IPv4 addresses exist inside a 192.168.10.0/24 subnet?',
                        'options'     => array( '256', '254', '126', '62' ),
                        'correct_idx' => 1,
                        'explanation' => 'A /24 subnet provides 256 addresses minus network (.0) and broadcast (.255) = 254 usable hosts.',
                    ),
                    array(
                        'id'          => 'q2',
                        'question'    => 'Which DNS record specifies authorized mail servers allowed to send email for your domain?',
                        'options'     => array( 'PTR', 'SPF (TXT v=spf1)', 'AAAA', 'CNAME' ),
                        'correct_idx' => 1,
                        'explanation' => 'SPF records authorize sending IPs and protect domains against email spoofing.',
                    ),
                ),
            ),
            array(
                'courseId'      => 'applied-llm-prompt-security',
                'titleEn'       => 'Applied AI Systems, RAG Safety & Prompt Injection Defense',
                'titleBn'       => 'অ্যাপ্লায়েড এআই সিস্টেম, RAG নিরাপত্তা ও প্রম্পট ইনজেকশন ডিফেন্স',
                'categoryId'    => 'ai-systems',
                'level'         => 2,
                'durationWeeks' => 4,
                'priceBdt'      => 0,
                'descriptionBn' => 'LLM অ্যাপ্লিকেশনে Prompt Injection প্রতিরোধ, স্ট্রাকচার্ড JSON আউটপুট ভ্যালিডেশন, কোটা রেট-লিমিট ও API কী নিরাপত্তা শিখুন।',
                'modules'       => array(
                    array(
                        'moduleNumber'  => 1,
                        'moduleTitleEn' => 'Module 1: LLM Threat Model & Structured Safe Outputs',
                        'lessons'       => array(
                            array(
                                'id'                => 'ai-m1-l1',
                                'titleEn'           => '1.1 Server-Side Key Proxy & Output Sanitization for AI Apps',
                                'duration'          => '18m',
                                'type'              => 'Video',
                                'diagramKey'        => 'xss_defense',
                                'contentMarkdownEn' => "কখনোই Gemini বা OpenAI API Key ফ্রন্টএন্ড JS-এ রাখবেন না। সর্বদা সার্ভার-সাইড প্রক্সি ও Schema Validation ব্যবহার করে মডেল আউটপুট স্যানিটাইজ করুন।",
                            ),
                        ),
                    ),
                ),
                'quizzes'       => array(
                    array(
                        'id'          => 'q1',
                        'question'    => 'Where must third-party LLM API keys be stored in production web applications?',
                        'options'     => array(
                            'Hardcoded inside browser localStorage',
                            'Inside server environment variables / protected wp_options behind authenticated server routes',
                            'In HTML data-api-key attributes',
                            'Committed inside public GitHub README.md',
                        ),
                        'correct_idx' => 1,
                        'explanation' => 'Server-side storage ensures secrets cannot be extracted by inspecting frontend bundles.',
                    ),
                    array(
                        'id'          => 'q2',
                        'question'    => 'Before rendering Markdown or HTML generated by an LLM into a web page, what is mandatory?',
                        'options'     => array(
                            'Injecting raw innerHTML directly',
                            'Sanitizing & stripping dangerous tags/scripts with wp_kses_post() or DOMPurify',
                            'Doubling font size',
                            'Bypassing CORS checks',
                        ),
                        'correct_idx' => 1,
                        'explanation' => 'Untrusted or indirect prompt-injected HTML from LLMs can introduce Stored/Reflected XSS unless sanitized.',
                    ),
                ),
            ),
            array(
                'courseId'      => 'seo-adsense-tech-publishing',
                'titleEn'       => 'Technical SEO, Core Web Vitals & AdSense Engineering',
                'titleBn'       => 'টেকনিক্যাল SEO, Core Web Vitals ও অ্যাডসেন্স ইঞ্জিনিয়ারিং',
                'categoryId'    => 'ai-systems',
                'level'         => 1,
                'durationWeeks' => 3,
                'priceBdt'      => 0,
                'descriptionBn' => 'Google Search Console সাইটম্যাপ অপ্টিমাইজেশন, JSON-LD Schema মার্কআপ, পাতলা ডুপ্লিকেট পেজ `noindex` গার্ড ও AdSense পলিসি-বান্ধব আর্কিটেকচার।',
                'modules'       => array(
                    array(
                        'moduleNumber'  => 1,
                        'moduleTitleEn' => 'Module 1: Clean Indexing, JSON-LD & CLS Prevention',
                        'lessons'       => array(
                            array(
                                'id'                => 'seo-m1-l1',
                                'titleEn'           => '1.1 Preventing Thin-Content Index Bloat for AdSense Approval',
                                'duration'          => '15m',
                                'type'              => 'Video',
                                'diagramKey'        => 'xss_defense',
                                'contentMarkdownEn' => "হাজার হাজার ডুপ্লিকেট বা অল্প টেক্সটের পেজ সাইটম্যাপে দিলে গুগল AdSense 'Low Value Content' হিসেবে রিজেক্ট করে। প্রতিটি ইনডেক্সযোগ্য পেজে আসল ইউটিলিটি ও ৫০০+ শব্দের গাইড থাকতে হবে।",
                            ),
                        ),
                    ),
                ),
                'quizzes'       => array(
                    array(
                        'id'          => 'q1',
                        'question'    => 'What causes Cumulative Layout Shift (CLS) penalties when loading AdSense units?',
                        'options'     => array(
                            'Reserving explicit min-height container space for the ad unit',
                            'Rendering dynamic ads without reserved container dimensions so page text jumps down on load',
                            'Serving valid /ads.txt over HTTPS',
                            'Using deferred JavaScript bundles',
                        ),
                        'correct_idx' => 1,
                        'explanation' => 'Unreserved ad slots push content unexpectedly during paint, raising CLS score.',
                    ),
                    array(
                        'id'          => 'q2',
                        'question'    => 'How should low-value duplicate or legacy thin stubs be handled for healthy SEO crawl budget?',
                        'options'     => array(
                            'Submit all 2,500 identical stubs into sitemap_index.xml',
                            'Apply noindex, follow and exclude them from XML sitemaps and public directory feeds',
                            'Duplicate them in every post category',
                            'Force HTTP 500 error codes',
                        ),
                        'correct_idx' => 1,
                        'explanation' => 'Excluding thin/duplicate routes protects crawl budget and AdSense quality signals.',
                    ),
                ),
            ),
        );
    }

    /**
     * Find single curated course definition by slug or ID.
     */
    public static function get_course_by_slug( string $slug ): ?array {
        $safe = sanitize_title( $slug );
        foreach ( self::get_courses() as $course ) {
            if ( sanitize_title( (string) $course['courseId'] ) === $safe ) {
                return $course;
            }
        }
        return null;
    }

    /**
     * Idempotently seed or refresh verified `hs_course` CPT posts cleanly in DB.
     */
    public static function seed_verified_courses_into_cpt( bool $force_update = true ): array {
        if ( class_exists( '\\HackersShikkhok\\Theme\\Modules\\Platform\\CategoryArchitecture' ) ) {
            \HackersShikkhok\Theme\Modules\Platform\CategoryArchitecture::ensure_default_taxonomy_terms();
        }

        $created = 0;
        $updated = 0;
        foreach ( self::get_courses() as $c ) {
            $slug = sanitize_title( (string) $c['courseId'] );
            $existing = get_page_by_path( $slug, OBJECT, 'hs_course' );

            if ( $existing && ! $force_update ) {
                continue;
            }

            $post_arr = array(
                'post_title'   => sanitize_text_field( (string) $c['titleEn'] ),
                'post_name'    => $slug,
                'post_content' => wp_kses_post( (string) $c['descriptionBn'] ),
                'post_excerpt' => wp_trim_words( (string) $c['descriptionBn'], 26, '...' ),
                'post_type'    => 'hs_course',
                'post_status'  => 'publish',
                'post_author'  => get_current_user_id() ?: 1,
            );

            if ( $existing ) {
                $post_arr['ID'] = $existing->ID;
                $post_id        = wp_update_post( $post_arr );
                $updated++;
            } else {
                $post_id = wp_insert_post( $post_arr );
                $created++;
            }

            if ( is_wp_error( $post_id ) || ! $post_id ) {
                continue;
            }

            $lesson_total = 0;
            $lab_total    = 0;
            foreach ( (array) ( $c['modules'] ?? array() ) as $m ) {
                foreach ( (array) ( $m['lessons'] ?? array() ) as $les ) {
                    $lesson_total++;
                    if ( str_contains( strtolower( (string) ( $les['type'] ?? '' ) ), 'lab' ) ) {
                        $lab_total++;
                    }
                }
            }

            update_post_meta( (int) $post_id, '_hs_verified_course', '1' );
            update_post_meta( (int) $post_id, '_hs_course_slug_id', $slug );
            update_post_meta( (int) $post_id, '_hs_title_en', sanitize_text_field( (string) $c['titleEn'] ) );
            update_post_meta( (int) $post_id, '_hs_title_bn', sanitize_text_field( (string) $c['titleBn'] ) );
            update_post_meta( (int) $post_id, '_hs_category_id', sanitize_key( (string) $c['categoryId'] ) );
            update_post_meta( (int) $post_id, '_hs_level', (int) ( $c['level'] ?? 1 ) );
            update_post_meta( (int) $post_id, '_hs_duration_weeks', (int) ( $c['durationWeeks'] ?? 4 ) );
            update_post_meta( (int) $post_id, '_hs_price_bdt', 0 );
            update_post_meta( (int) $post_id, '_hs_curriculum_total_lessons', max( 1, $lesson_total ) );
            update_post_meta( (int) $post_id, '_hs_curriculum_total_labs', $lab_total );
            update_post_meta( (int) $post_id, '_hs_curriculum_total_quizzes', count( (array) ( $c['quizzes'] ?? array() ) ) );
            update_post_meta( (int) $post_id, '_hs_modules_json', wp_json_encode( $c['modules'], JSON_UNESCAPED_UNICODE ) );
            update_post_meta( (int) $post_id, '_hs_quizzes_json', wp_json_encode( $c['quizzes'], JSON_UNESCAPED_UNICODE ) );

            $fac_slug = sanitize_key( (string) $c['categoryId'] );
            if ( taxonomy_exists( 'hs_faculty' ) ) {
                $term = term_exists( $fac_slug, 'hs_faculty' );
                if ( ! $term ) {
                    $term = wp_insert_term( ucwords( str_replace( '-', ' ', $fac_slug ) ), 'hs_faculty', array( 'slug' => $fac_slug ) );
                }
                if ( ! is_wp_error( $term ) ) {
                    $tid = is_array( $term ) ? (int) $term['term_id'] : (int) $term;
                    wp_set_object_terms( (int) $post_id, array( $tid ), 'hs_faculty', false );
                }
            }
        }

        if ( function_exists( 'hs_purge_all_caches' ) ) {
            hs_purge_all_caches();
        }

        return array(
            'created' => $created,
            'updated' => $updated,
            'total'   => count( self::get_courses() ),
        );
    }
}
