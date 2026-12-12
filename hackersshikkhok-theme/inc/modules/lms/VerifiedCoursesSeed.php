<?php
declare(strict_types=1);

namespace HackersShikkhok\Theme\Modules\LMS;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Clean Verified Courses Seed & CPT Reconciler.
 *
 * Provides 8 full-length bilingual (Bengali + English technical) courses across
 * 4 Faculties, 48 written/lab lessons with structured Markdown, code blocks,
 * SVG vector diagrams, optional video slots, and assessment quizzes.
 */
final class VerifiedCoursesSeed {

    public const SEED_VERSION_OPTION = 'hs_verified_courses_seed_ver';
    public const SEED_VERSION        = '3.0.0';

    public static function register(): void {
        add_action( 'init', array( self::class, 'maybe_seed_on_empty_catalog' ), 30 );
    }

    /**
     * Auto-seed on initial setup or refresh unedited seed courses when SEED_VERSION upgrades.
     */
    public static function maybe_seed_on_empty_catalog(): void {
        if ( get_option( self::SEED_VERSION_OPTION ) === self::SEED_VERSION ) {
            return;
        }
        self::seed_verified_courses_into_cpt( true );
        update_option( self::SEED_VERSION_OPTION, self::SEED_VERSION, false );
    }

    /**
     * Authoritative 8 Master Verified Courses across all 4 Academy Faculties (48 Lessons Total).
     * Every lesson is 100% readable and completable without video.
     *
     * @return array<int,array<string,mixed>>
     */
    public static function get_courses(): array {
        return array(
            // =========================================================================
            // 1. Cyber Defense & Linux Hardening Bootcamp (6 Lessons)
            // =========================================================================
            array(
                'courseId'      => 'cyber-defense-foundations',
                'titleEn'       => 'Defensive Cybersecurity & Linux Hardening Bootcamp',
                'titleBn'       => 'ডিফেন্সিভ সাইবার সিকিউরিটি ও লিনাক্স হার্ডেনিং বুটক্যাম্প',
                'categoryId'    => 'cyber-defense',
                'level'         => 1,
                'durationWeeks' => 4,
                'priceBdt'      => 0,
                'descriptionBn' => 'আধুনিক লিনাক্স সার্ভার হার্ডেনিং, SSH কী অথেনটিকেশন, UFW ফায়ারওয়াল আর্কিটেকচার, SQLi প্রতিরোধ এবং ইনসিডেন্ট ট্রায়াজ শেখার পূর্ণাঙ্গ লিখিত ও প্র্যাকটিক্যাল কোর্স।',
                'modules'       => array(
                    array(
                        'moduleNumber'  => 1,
                        'moduleTitleEn' => 'Module 1: Threat Surface & Linux OS Hardening',
                        'lessons'       => array(
                            array(
                                'id'                => 'cdf-m1-l1',
                                'titleEn'           => '1.1 Attack Surface Reduction & Least Privilege (CIA Triad)',
                                'duration'          => '18m',
                                'type'              => 'Reading',
                                'videoUrl'          => '',
                                'diagramKey'        => 'network_dmz_defense',
                                'contentMarkdownEn' => "## পাঠের সারসংক্ষেপ\nসাইবার ডিফেন্সের মূল ভিত্তি হলো অপ্রয়োজনীয় সার্ভিস, ওপেন পোর্ট এবং অতিরিক্ত অ্যাডমিন পারমিশন কমিয়ে **Attack Surface** ছোট রাখা।\n\n### ১. CIA Triad ও Least Privilege নীতি\n- **Confidentiality**: ডেটা ট্রানজিট (TLS 1.3) ও অ্যাট-রেস্ট অবস্থায় এনক্রিপ্টেড রাখা।\n- **Integrity**: ফাইল ও কনফিগারেশন অননুমোদিত পরিবর্তন হয়েছে কিনা হ্যাশ/অডিটের মাধ্যমে নিশ্চিত করা।\n- **Availability**: রেট-লিমিটিং ও ব্যাকআপের মাধ্যমে সার্ভিস সচল রাখা।\n- **Least Privilege**: প্রতিটি সার্ভিস (`nginx`, `php-fpm`, `mysql`) আলাদা নন-রুট ইউজার হিসেবে চালানো উচিত।\n\n### ২. সার্ভার পোর্ট ও সার্ভিস অডিট কমান্ড\n```bash\nss -tulpn\nsystemctl list-units --type=service --state=running\n```\n\n### মূল করণীয়\n- অপ্রয়োজনীয় ডেমন (যেমন Telnet, FTP, পুরনো RPC সার্ভিস) `systemctl disable --now` করে বন্ধ রাখুন।\n- প্রতি সপ্তাহে সিস্টেমের ওপেন লিসেনিং পোর্ট পর্যালোচনা করুন।",
                            ),
                            array(
                                'id'                => 'cdf-m1-l2',
                                'titleEn'           => '1.2 SSH Ed25519 Key Authentication & UFW Firewall Rules',
                                'duration'          => '22m',
                                'type'              => 'Lab',
                                'videoUrl'          => '',
                                'diagramKey'        => 'network_dmz_defense',
                                'contentMarkdownEn' => "## SSH সার্ভার সুরক্ষা ও ফায়ারওয়াল\nইন্টারনেটে যুক্ত যেকোনো VPS-এ পোর্ট ২২-এ প্রতি মিনিটে অসংখ্য অটোমেটেড পাসওয়ার্ড ব্রুট-ফোর্স চেষ্টা চলে।\n\n### ১. Ed25519 SSH কী তৈরি ও সেটআপ\n```bash\nssh-keygen -t ed25519 -C \"deploy-admin\"\n```\nএরপর সার্ভারের `/etc/ssh/sshd_config` ফাইলে নিচের হার্ডেনিং সেটিংস দিন:\n```ini\nPermitRootLogin no\nPasswordAuthentication no\nPubkeyAuthentication yes\nMaxAuthTries 3\n```\n\n### ২. UFW ডিফল্ট-ডিনাই ফায়ারওয়াল কনফিগারেশন\n```bash\nufw default deny incoming\nufw default allow outgoing\nufw allow OpenSSH\nufw allow 'Nginx Full'\nufw enable\n```\n\n### প্র্যাকটিক্যাল ল্যাব অনুশীলন\n- Sandboxed Lab ট্যাবে `scan 127.0.0.1` এবং `analyze /etc/nginx/security.conf` চালিয়ে নিরাপত্তা হেডার যাচাই করুন।",
                            ),
                            array(
                                'id'                => 'cdf-m1-l3',
                                'titleEn'           => '1.3 Fail2Ban, Auditd Logging & Incident Triage Workflow',
                                'duration'          => '20m',
                                'type'              => 'Reading',
                                'videoUrl'          => '',
                                'diagramKey'        => 'network_dmz_defense',
                                'contentMarkdownEn' => "## লগ মনিটরিং ও ইনসিডেন্ট ট্রায়াজ\nকোনো সার্ভারকে নিরাপদ রাখার পাশাপাশি কখন আক্রমণ হচ্ছে তা সাথে সাথে শনাক্ত করা জরুরি।\n\n### ১. সন্দেহজনক অথেনটিকেশন লগ খোঁজা\n```bash\ngrep -i \"Failed password\" /var/log/auth.log | tail -n 20\n```\n\n### ২. Fail2Ban জেল কনফিগারেশন\n`/etc/fail2ban/jail.local`-এ ৩ বারের বেশি ব্যর্থ লগইনে IP সাময়িক ব্লক করার রুল সেট করুন:\n```ini\n[sshd]\nenabled = true\nmaxretry = 3\nbantime = 3600\nfindtime = 600\n```\n\n### ৩. জরুরি ট্রায়াজ চেকলিস্ট\n- প্রথমে সক্রিয় কানেকশন (`ss -tnp`) এবং চলমান প্রসেস (`ps auxf`) দেখুন।\n- সদ্য পরিবর্তিত ফাইল খুঁজুন: `find /var/www -mtime -2 -type f`।",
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
                                'type'              => 'Reading',
                                'videoUrl'          => '',
                                'diagramKey'        => 'sqli_prevention',
                                'contentMarkdownEn' => "## SQL Injection প্রতিরোধের স্থায়ী উপায়\nইউজার ইনপুট সরাসরি SQL স্ট্রিংয়ের সাথে Concatenate করলেই SQL Injection তৈরি হয়।\n\n### ১. ঝুঁকিপূর্ণ কোড বনাম নিরাপদ কোড\n```php\n// ঝুঁকিপূর্ণ (কখনোই করবেন না)\n$sql = \"SELECT * FROM users WHERE email = '\" . $_POST['email'] . \"'\";\n\n// নিরাপদ (PDO Prepared Statement)\n$stmt = $pdo->prepare('SELECT id, role FROM users WHERE email = :email');\n$stmt->execute(['email' => $email]);\n```\n\n### ২. WordPress-এ বাধ্যতামূলক নিয়ম\nWordPress ডাটাবেজে ডায়নামিক ভ্যালু পাঠানোর সময় সবসময় `$wpdb->prepare()` ব্যবহার করুন:\n```php\n$row = $wpdb->get_row(\n    $wpdb->prepare(\"SELECT id, status FROM {$wpdb->prefix}hs_logs WHERE user_id = %d\", $user_id)\n);\n```\n\n### মূল শিক্ষা\nPrepared Statement কোয়েরি স্ট্রাকচার এবং প্যারামিটার ডেটাকে সম্পূর্ণ আলাদা করে দেয়, ফলে কোনো পেলোড SQL কমান্ড হিসেবে এক্সিকিউট হতে পারে না।",
                            ),
                            array(
                                'id'                => 'cdf-m2-l2',
                                'titleEn'           => '2.2 Constant-Time HMAC Verification & Secret Hygiene',
                                'duration'          => '17m',
                                'type'              => 'Reading',
                                'videoUrl'          => '',
                                'diagramKey'        => 'jwt_auth_flow',
                                'contentMarkdownEn' => "## HMAC স্বাক্ষর ও টাইমিং অ্যাটাক প্রতিরোধ\nসার্টিফিকেট ভেরিফিকেশন, ওয়েবহুক সিগনেচার বা API টোকেন তুলনা করার সময় `==` বা `===` ব্যবহার করলে Timing Side-Channel অ্যাটাকের ঝুঁকি থাকে।\n\n### নিরাপদ কোড প্যাটার্ন\n```php\n$expected = hash_hmac('sha256', $payload, $secret_key);\nif (!hash_equals($expected, $provided_sig)) {\n    return new WP_Error('invalid_sig', 'Signature mismatch', ['status' => 403]);\n}\n```\n\n### সিক্রেট ম্যানেজমেন্ট চেকলিস্ট\n- কোনো গোপন API কী বা পাসওয়ার্ড Git-এ বা ব্রাউজার জাভাস্ক্রিপ্টে রাখবেন না।\n- সবসময় এনভায়রনমেন্ট ভ্যারিয়েবল বা সার্ভার-সাইড `wp_options` ব্যবহার করুন।",
                            ),
                            array(
                                'id'                => 'cdf-m2-l3',
                                'titleEn'           => '2.3 Practical Defense Lab & Final Flag Verification',
                                'duration'          => '25m',
                                'type'              => 'CTF Lab',
                                'videoUrl'          => '',
                                'diagramKey'        => 'sqli_prevention',
                                'contentMarkdownEn' => "## স্যান্ডবক্স CTF ডিফেন্স ল্যাব\nএই অধ্যায়ে আপনি স্যান্ডবক্স টার্মিনালে Prepared Statement ডিফেন্স যাচাই করবেন এবং প্রাপ্ত ফ্ল্যাগ সাবমিট করবেন।\n\n### ধাপে ধাপে নির্দেশনা\n1. উপরে **Sandboxed Lab** ট্যাবে যান।\n2. `help` লিখে অনুমোদিত কমান্ড তালিকা দেখুন।\n3. `exploit sqli` এবং `ls` চালিয়ে সিস্টেমের রেসপন্স ও ফ্ল্যাগ হিন্ট পর্যবেক্ষণ করুন।\n4. **Practice Quiz** ট্যাবে গিয়ে সব প্রশ্নের উত্তর দিয়ে অ্যাসেসমেন্ট সম্পন্ন করুন।",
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

            // =========================================================================
            // 2. OWASP Top 10 Mitigation & Secure API Architecture (6 Lessons)
            // =========================================================================
            array(
                'courseId'      => 'owasp-web-app-defense',
                'titleEn'       => 'OWASP Top 10 Mitigation & Secure API Architecture',
                'titleBn'       => 'OWASP Top 10 মিটিগেশন ও সিকিউর API আর্কিটেকচার',
                'categoryId'    => 'cyber-defense',
                'level'         => 2,
                'durationWeeks' => 5,
                'priceBdt'      => 0,
                'descriptionBn' => 'Broken Access Control (IDOR), XSS, CSRF, SSRF এবং JWT টোকেন নিরাপত্তা বাস্তব কোড উদাহরণের মাধ্যমে প্রতিরোধের সম্পূর্ণ লিখিত ও ল্যাব কোর্স।',
                'modules'       => array(
                    array(
                        'moduleNumber'  => 1,
                        'moduleTitleEn' => 'Module 1: Access Control, Nonces & XSS Escaping',
                        'lessons'       => array(
                            array(
                                'id'                => 'owasp-m1-l1',
                                'titleEn'           => '1.1 Preventing IDOR & Enforcing Object-Level Authorization',
                                'duration'          => '19m',
                                'type'              => 'Reading',
                                'videoUrl'          => '',
                                'diagramKey'        => 'jwt_auth_flow',
                                'contentMarkdownEn' => "## Broken Access Control (A01) ও IDOR প্রতিরোধ\nOWASP Top 10-এ বর্তমানে ১ নম্বরে রয়েছে Broken Access Control। কেবল ইউজার লগইন করা থাকলেই কোনো ডেটা ফেরত দেওয়া যাবে না।\n\n### ১. অবজেক্ট-লেভেল ওনারশিপ যাচাই\nপ্রতিটি REST এন্ডপয়েন্টে অবশ্যই যাচাই করতে হবে যে বর্তমান ইউজার ওই নির্দিষ্ট রেকর্ডের মালিক কিনা অথবা তার অ্যাডমিন ক্যাপাবিলিটি আছে কিনা:\n```php\n$order_owner = (int) get_post_meta($order_id, '_hs_owner_id', true);\nif ($order_owner !== get_current_user_id() && !current_user_can('manage_options')) {\n    return new WP_REST_Response(['error' => 'Forbidden'], 403);\n}\n```\n\n### ২. যে ভুলগুলো এড়িয়ে চলবেন\n- ফ্রন্টএন্ড থেকে বাটন লুকিয়ে রাখলেই নিরাপত্তা নিশ্চিত হয় না।\n- ক্রমিক ID (`101`, `102`) অনুমান করা সহজ, তাই সর্বদা সার্ভার-সাইড পারমিশন চেক বাধ্যতামূলক।",
                            ),
                            array(
                                'id'                => 'owasp-m1-l2',
                                'titleEn'           => '1.2 Context-Aware Output Escaping & CSP Headers',
                                'duration'          => '21m',
                                'type'              => 'Reading',
                                'videoUrl'          => '',
                                'diagramKey'        => 'xss_defense',
                                'contentMarkdownEn' => "## Cross-Site Scripting (XSS) সম্পূর্ণ প্রতিরোধ\nইনপুট স্যানিটাইজ করার চেয়েও আউটপুট দেখানোর আগে কনটেক্সট অনুযায়ী Escaping করা সবচেয়ে নির্ভরযোগ্য পদ্ধতি।\n\n### ১. WordPress Escaping ম্যাট্রিক্স\n- সাধারণ HTML টেক্সট: `esc_html($text)`\n- HTML Attribute: `esc_attr($value)`\n- লিংক বা `href`/`src`: `esc_url($url)`\n- JavaScript স্ট্রিং: `esc_js($val)`\n\n### ২. Content-Security-Policy (CSP) হেডার\n```nginx\nadd_header Content-Security-Policy \"default-src 'self'; object-src 'none'; frame-ancestors 'self';\" always;\n```\nStrict CSP চালু থাকলে ইনজেক্ট করা ইনলাইন স্ক্রিপ্ট ব্রাউজারে চলতে পারে না।",
                            ),
                            array(
                                'id'                => 'owasp-m1-l3',
                                'titleEn'           => '1.3 Anti-CSRF Nonces & SameSite Cookie Defenses',
                                'duration'          => '16m',
                                'type'              => 'Reading',
                                'videoUrl'          => '',
                                'diagramKey'        => 'jwt_auth_flow',
                                'contentMarkdownEn' => "## CSRF আক্রমণ প্রতিরোধের কৌশল\nCross-Site Request Forgery-তে আক্রমণকারী ভিকটিমের সক্রিয় ব্রাউজার সেশন ব্যবহার করে অজান্তে রিকোয়েস্ট পাঠায়।\n\n### কার্যকর প্রতিরোধ\n- প্রতিটি ফর্ম ও AJAX/REST পরিবর্তনে `wp_nonce_field()` / `X-WP-Nonce` যাচাই করুন।\n- সেশন কুকিতে `HttpOnly`, `Secure` এবং `SameSite=Lax` বা `Strict` ফ্ল্যাগ রাখুন।\n- কখনোই `GET` রিকোয়েস্ট দিয়ে ডেটাবেজে কোনো তথ্য পরিবর্তন বা ডিলিট করবেন না।",
                            ),
                        ),
                    ),
                    array(
                        'moduleNumber'  => 2,
                        'moduleTitleEn' => 'Module 2: SSRF Protection, JWT Security & Rate Limiting',
                        'lessons'       => array(
                            array(
                                'id'                => 'owasp-m2-l1',
                                'titleEn'           => '2.1 Mitigating Server-Side Request Forgery (SSRF)',
                                'duration'          => '18m',
                                'type'              => 'Reading',
                                'videoUrl'          => '',
                                'diagramKey'        => 'network_dmz_defense',
                                'contentMarkdownEn' => "## SSRF ঝুঁকি ও প্রাইভেট IP ব্লকিং\nযখন সার্ভার ইউজারের দেওয়া URL ফেচ করে, তখন আক্রমণকারী `127.0.0.1` বা ক্লাউড মেটাডেটা `169.254.169.254` অ্যাক্সেস করার চেষ্টা করতে পারে।\n\n### WordPress নিরাপদ URL ফেচার\n```php\n$resp = wp_safe_remote_get($url, ['timeout' => 8, 'redirection' => 0]);\n```\n`wp_safe_remote_get()` স্বয়ংক্রিয়ভাবে প্রাইভেট ও লুপব্যাক IP রেঞ্জ ব্লক করে।",
                            ),
                            array(
                                'id'                => 'owasp-m2-l2',
                                'titleEn'           => '2.2 Hardening JWT & Bearer Token Lifecycles',
                                'duration'          => '19m',
                                'type'              => 'Reading',
                                'videoUrl'          => '',
                                'diagramKey'        => 'jwt_auth_flow',
                                'contentMarkdownEn' => "## নিরাপদ JWT ও টোকেন ভ্যালিডেশন\n- কখনোই `alg: none` বা সিমেট্রিক/অ্যাসিমেট্রিক অ্যালগরিদম কনফিউশন অনুমোদন করবেন না।\n- সার্ভার-সাইড কোডে অনুমোদিত অ্যালগরিদম (`HS256` বা `RS256`) হোয়াইটলিস্ট করুন।\n- `exp` (Expiration) এবং `iss` ক্লেইম অবশ্যই যাচাই করুন।",
                            ),
                            array(
                                'id'                => 'owasp-m2-l3',
                                'titleEn'           => '2.3 Interactive XSS & Payload Sandbox Verification Lab',
                                'duration'          => '22m',
                                'type'              => 'Lab',
                                'videoUrl'          => '',
                                'diagramKey'        => 'xss_defense',
                                'contentMarkdownEn' => "## XSS ও API নিরাপত্তা অডিট ল্যাব\n1. **Vector Diagrams** ট্যাবে `XSS Output Encoding` এবং `JWT Signature Flow` ডায়াগ্রাম দুটি ভালোভাবে পর্যবেক্ষণ করুন।\n2. **Sandboxed Lab** ট্যাবে গিয়ে `analyze /etc/nginx/security.conf` কমান্ড চালিয়ে দেখুন কোন সিকিউরিটি হেডারগুলো সক্রিয় আছে।\n3. শেষে **Practice Quiz** সম্পন্ন করে স্কোর যাচাই করুন।",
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
                    array(
                        'id'          => 'q3',
                        'question'    => 'Which WordPress HTTP helper automatically rejects requests targeting internal loopback/private IPv4 ranges (mitigating SSRF)?',
                        'options'     => array(
                            'file_get_contents()',
                            'curl_exec() with CURLOPT_FOLLOWLOCATION',
                            'wp_safe_remote_get()',
                            'eval()',
                        ),
                        'correct_idx' => 2,
                        'explanation' => 'wp_safe_remote_get validates resolved host IPs against private and loopback ranges before connecting.',
                    ),
                ),
            ),

            // =========================================================================
            // 3. Production WordPress Theme & Plugin Security Engineering (6 Lessons)
            // =========================================================================
            array(
                'courseId'      => 'wordpress-secure-engineering',
                'titleEn'       => 'Production WordPress Theme & Plugin Security Engineering',
                'titleBn'       => 'প্রোডাকশন ওয়ার্ডপ্রেস থিম ও প্লাগইন সিকিউরিটি ইঞ্জিনিয়ারিং',
                'categoryId'    => 'fullstack-wordpress',
                'level'         => 2,
                'durationWeeks' => 6,
                'priceBdt'      => 0,
                'descriptionBn' => 'PSR-4 মডুলার আর্কিটেকচার, Custom Post Type, REST API permission_callback, Nonce ভেরিফিকেশন, dbDelta এবং ট্রানজিয়েন্ট ক্যাশিং শেখার পূর্ণাঙ্গ গাইড।',
                'modules'       => array(
                    array(
                        'moduleNumber'  => 1,
                        'moduleTitleEn' => 'Module 1: Modular Architecture & Safe Database Layer',
                        'lessons'       => array(
                            array(
                                'id'                => 'wp-m1-l1',
                                'titleEn'           => '1.1 Separating Presentation Theme Logic & Core Capabilities',
                                'duration'          => '17m',
                                'type'              => 'Reading',
                                'videoUrl'          => '',
                                'diagramKey'        => 'sqli_prevention',
                                'contentMarkdownEn' => "## প্রোডাকশন ওয়ার্ডপ্রেস আর্কিটেকচার\nকাস্টম পোস্ট টাইপ (CPT), কাস্টম ট্যাক্সনমি এবং ডেটাবেজ স্কিমা সবসময় কোর প্লাগইনে রাখা উচিত, যাতে থিম পরিবর্তন করলেও ডেটা নিরাপদ থাকে।\n\n### মূল ডিজাইন নীতি\n- `declare(strict_types=1);` এবং স্পষ্ট Namespace ব্যবহার করে ক্লাস কলিশন এড়িয়ে চলুন।\n- সরাসরি `ABSPATH` ছাড়া কোনো PHP ফাইল এক্সিকিউট হতে দেবেন না: `if ( ! defined( 'ABSPATH' ) ) { exit; }`।\n- টেমপ্লেট ফাইলে বিজনেস লজিক না লিখে ডেডিকেটেড সার্ভিস ক্লাসে রাখুন।",
                            ),
                            array(
                                'id'                => 'wp-m1-l2',
                                'titleEn'           => '1.2 Hardening Custom REST Endpoints with Permission Callbacks',
                                'duration'          => '20m',
                                'type'              => 'Lab',
                                'videoUrl'          => '',
                                'diagramKey'        => 'jwt_auth_flow',
                                'contentMarkdownEn' => "## REST API এন্ডপয়েন্ট সুরক্ষা\nপ্রতিটি `register_rest_route()` কলে অবশ্যই একটি শক্তিশালী `permission_callback` থাকতে হবে।\n\n### সঠিক উদাহরণ\n```php\nregister_rest_route('hackersshikkhok/v1', '/academy/progress', [\n    'methods'             => 'POST',\n    'callback'            => [self::class, 'save_progress'],\n    'permission_callback' => static fn(): bool => is_user_logged_in(),\n]);\n```\n\n### লগইনকৃত রিকোয়েস্টে Nonce ও Capability\n- অ্যাডমিন অ্যাকশনের জন্য `current_user_can('manage_options')` ব্যবহার করুন।\n- `POST`, `PUT`, `DELETE` মেথডে কখনোই `'permission_callback' => '__return_true'` রাখবেন না (পাবলিক কুইজ বা ক্যালকুলেটর ছাড়া)।",
                            ),
                            array(
                                'id'                => 'wp-m1-l3',
                                'titleEn'           => '1.3 Creating Safe Custom Tables via dbDelta() & Prepared SQL',
                                'duration'          => '18m',
                                'type'              => 'Reading',
                                'videoUrl'          => '',
                                'diagramKey'        => 'sqli_prevention',
                                'contentMarkdownEn' => "## কাস্টম SQL টেবিল ও ইনডেক্স অপ্টিমাইজেশন\nহাই-ট্রাফিক সাইটে হাজার হাজার মেটা রো `wp_postmeta`-তে না রেখে প্রয়োজন অনুযায়ী `dbDelta()` দিয়ে ইনডেক্সড কাস্টম টেবিল তৈরি করলে কোয়েরি ১০ গুণ দ্রুত হয়।\n\n```php\nrequire_once ABSPATH . 'wp-admin/includes/upgrade.php';\n$charset = $wpdb->get_charset_collate();\n$sql = \"CREATE TABLE {$wpdb->prefix}hs_audit (\n  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,\n  user_id BIGINT UNSIGNED NOT NULL,\n  created_at DATETIME NOT NULL,\n  PRIMARY KEY  (id),\n  KEY user_idx (user_id)\n) {$charset};\";\ndbDelta($sql);\n```",
                            ),
                        ),
                    ),
                    array(
                        'moduleNumber'  => 2,
                        'moduleTitleEn' => 'Module 2: Speed Caching, Nonce Guards & Deployment Safety',
                        'lessons'       => array(
                            array(
                                'id'                => 'wp-m2-l1',
                                'titleEn'           => '2.1 High-Speed Transient Caching & Object Cache Discipline',
                                'duration'          => '16m',
                                'type'              => 'Reading',
                                'videoUrl'          => '',
                                'diagramKey'        => 'network_dmz_defense',
                                'contentMarkdownEn' => "## ধীরগতি এড়াতে ট্রানজিয়েন্ট ক্যাশিং\nহোমপেজের পপুলার পোস্ট বা স্ট্যাটিস্টিকস প্রতিটি পেজ লোডে গণনা করলে সার্ভার ধীর হয়ে যায়।\n\n```php\n$stats = get_transient('hs_home_stats_v1');\nif (false === $stats) {\n    $stats = compute_expensive_stats();\n    set_transient('hs_home_stats_v1', $stats, 10 * MINUTE_IN_SECONDS);\n}\n```\nসবসময় ডেটা আপডেট বা পাবলিশ হলে `delete_transient()` দিয়ে ক্যাশ ইনভ্যালিডেট করুন।",
                            ),
                            array(
                                'id'                => 'wp-m2-l2',
                                'titleEn'           => '2.2 Sanitizing Metabox Inputs & Rich Content with wp_kses_post',
                                'duration'          => '17m',
                                'type'              => 'Reading',
                                'videoUrl'          => '',
                                'diagramKey'        => 'xss_defense',
                                'contentMarkdownEn' => "## মেটাবক্স ও ইউজার ইনপুট স্যানিটাইজেশন\nডেটাবেজে সংরক্ষণের আগে প্রতিটি ইনপুট তার ধরন অনুযায়ী স্যানিটাইজ করতে হবে:\n- এক লাইনের টেক্সট: `sanitize_text_field()`\n- স্লাগ বা কী: `sanitize_key()` / `sanitize_title()`\n- URL: `esc_url_raw()`\n- অনুমোদিত HTML আর্টিকেল: `wp_kses_post()`\n- `DOING_AUTOSAVE` এবং `wp_verify_nonce()` চেক না করে কখনোই `save_post` হুকে মেটা সেভ করবেন না।",
                            ),
                            array(
                                'id'                => 'wp-m2-l3',
                                'titleEn'           => '2.3 Pre-Production Verification & Static Audit Lab',
                                'duration'          => '20m',
                                'type'              => 'CTF Lab',
                                'videoUrl'          => '',
                                'diagramKey'        => 'sqli_prevention',
                                'contentMarkdownEn' => "## ডেপ্লয়মেন্ট পূর্ববর্তী স্ট্যাটিক অডিট\nথিম বা প্লাগইন লাইভ সার্ভারে আপলোড করার আগে নিচের চেকলিস্ট নিশ্চিত করুন:\n1. সব ক্লাস ও হুক কলব্যাক ফাংশন এক্সিস্ট করে কিনা যাচাই করুন।\n2. কোনো হার্ডকোডেড API কী বা ডিব্যাগ লগ অবশিষ্ট আছে কিনা পরীক্ষা করুন।\n3. `Sandboxed Lab` ট্যাবে `status` ও `scan` চালিয়ে এবং `Practice Quiz` দিয়ে অধ্যায়টি সম্পন্ন করুন।",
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
                    array(
                        'id'          => 'q3',
                        'question'    => 'Which check MUST run inside save_post metabox handlers before saving POST fields?',
                        'options'     => array(
                            'Checking $_SERVER["HTTP_USER_AGENT"]',
                            'DOING_AUTOSAVE guard, wp_verify_nonce(), and current_user_can("edit_post", $post_id)',
                            'Calling wp_redirect() immediately',
                            'Disabling object cache',
                        ),
                        'correct_idx' => 1,
                        'explanation' => 'Autosave guard, nonce verification, and per-post capability check prevent CSRF and unauthorized overwrites.',
                    ),
                ),
            ),

            // =========================================================================
            // 4. Modern JavaScript, TypeScript & In-Browser WebCrypto Labs (6 Lessons)
            // =========================================================================
            array(
                'courseId'      => 'modern-js-webcrypto-labs',
                'titleEn'       => 'Modern JavaScript, TypeScript & In-Browser WebCrypto Labs',
                'titleBn'       => 'মডার্ন জাভাস্ক্রিপ্ট, টাইপস্ক্রিপ্ট ও ব্রাউজার WebCrypto ল্যাব',
                'categoryId'    => 'fullstack-wordpress',
                'level'         => 1,
                'durationWeeks' => 4,
                'priceBdt'      => 0,
                'descriptionBn' => 'সার্ভারে ডেটা না পাঠিয়েই ব্রাউজারে crypto.subtle, CSPRNG, AES-GCM ও নিরাপদ DOM ম্যানিপুলেশন দিয়ে জিরো-নলেজ সিকিউরিটি টুল তৈরি শিখুন।',
                'modules'       => array(
                    array(
                        'moduleNumber'  => 1,
                        'moduleTitleEn' => 'Module 1: Browser WebCrypto API & Zero-Upload Security',
                        'lessons'       => array(
                            array(
                                'id'                => 'js-m1-l1',
                                'titleEn'           => '1.1 Using crypto.subtle.digest & crypto.getRandomValues',
                                'duration'          => '16m',
                                'type'              => 'Reading',
                                'videoUrl'          => '',
                                'diagramKey'        => 'jwt_auth_flow',
                                'contentMarkdownEn' => "## ব্রাউজারের নিজস্ব ক্রিপ্টোগ্রাফি ইঞ্জিন (WebCrypto)\nপাসওয়ার্ড জেনারেটর বা সিকিউরিটি টোকেন তৈরিতে কখনোই `Math.random()` ব্যবহার করবেন না—কারণ এটি ক্রিপ্টোগ্রাফিকভাবে নিরাপদ নয়।\n\n### ১. নিরাপদ র‍্যান্ডম বাইট জেনারেটর\n```javascript\nconst bytes = new Uint8Array(32);\nwindow.crypto.getRandomValues(bytes);\nconst hexToken = Array.from(bytes, b => b.toString(16).padStart(2, '0')).join('');\n```\n\n### ২. ব্রাউজার-সাইড SHA-256 হ্যাশিং\n```javascript\nconst encoded = new TextEncoder().encode(inputText);\nconst digest  = await crypto.subtle.digest('SHA-256', encoded);\n```\nএর ফলে ইউজারের সংবেদনশীল ইনপুট কখনোই সার্ভারে যায় না।",
                            ),
                            array(
                                'id'                => 'js-m1-l2',
                                'titleEn'           => '1.2 Authenticated Encryption in Browser with AES-GCM',
                                'duration'          => '20m',
                                'type'              => 'Lab',
                                'videoUrl'          => '',
                                'diagramKey'        => 'jwt_auth_flow',
                                'contentMarkdownEn' => "## AES-256-GCM এনক্রিপশন ও IV হাইজিন\nAES-GCM গোপনীয়তা (Confidentiality) এবং ইন্টেগ্রিটি (Authentication Tag) উভয়ই নিশ্চিত করে।\n\n### গুরুত্বপূর্ণ নিয়ম\n- একই কী দিয়ে কখনোই একই ৯৬-বিট IV (`12 bytes`) দুবার ব্যবহার করবেন না।\n- প্রতিটি এনক্রিপশনে নতুন `crypto.getRandomValues(new Uint8Array(12))` তৈরি করে সাইফারটেক্সটের সাথে সংরক্ষণ করুন।\n- আমাদের Tools Hub-এ থাকা AES Encryption ও Hash টুলগুলো সরাসরি এই WebCrypto API দিয়ে চলে।",
                            ),
                            array(
                                'id'                => 'js-m1-l3',
                                'titleEn'           => '1.3 PBKDF2 Key Derivation & Password Entropy Basics',
                                'duration'          => '15m',
                                'type'              => 'Reading',
                                'videoUrl'          => '',
                                'diagramKey'        => 'jwt_auth_flow',
                                'contentMarkdownEn' => "## পাসওয়ার্ড থেকে নিরাপদ কী ডেরিভেশন\nসরাসরি পাসওয়ার্ডকে এনক্রিপশন কী হিসেবে ব্যবহার করা যায় না। ব্রাউজারে `PBKDF2` (`SHA-256`, কমপক্ষে ৩,১০,০০০ ইটারেশন এবং ইউনিক র‍্যান্ডম Salt) ব্যবহার করে স্ট্রং AES কী ডেরাইভ করা হয়।\n\n### পাসওয়ার্ড এনট্রপি সূত্র\n`Entropy = Length × log2(CharacterPoolSize)`। যেমন ১৬ অক্ষরের মিক্সড পাসওয়ার্ড (~১০৪ বিট এনট্রপি) সাধারণ ব্রুট-ফোর্সের জন্য কার্যত অভেদ্য।",
                            ),
                        ),
                    ),
                    array(
                        'moduleNumber'  => 2,
                        'moduleTitleEn' => 'Module 2: Safe DOM Rendering, TypeScript Guards & Performance',
                        'lessons'       => array(
                            array(
                                'id'                => 'js-m2-l1',
                                'titleEn'           => '2.1 Eliminating DOM XSS: textContent vs innerHTML',
                                'duration'          => '16m',
                                'type'              => 'Reading',
                                'videoUrl'          => '',
                                'diagramKey'        => 'xss_defense',
                                'contentMarkdownEn' => "## নিরাপদ DOM আপডেট\nঅবিশ্বস্ত স্ট্রিং কখনোই সরাসরি `element.innerHTML = userStr` করবেন না।\n\n```javascript\n// নিরাপদ\nrowEl.textContent = item.title;\n\n// যদি HTML রেন্ডার করতেই হয়, আগে escapeHtml() চালাতে হবে\nfunction escapeHtml(s) {\n  return String(s).replace(/[&<>\"']/g, c => ({\n    '&': '&amp;', '<': '&lt;', '>': '&gt;', '\"': '&quot;', \"'\": '&#39;'\n  }[c]));\n}\n```",
                            ),
                            array(
                                'id'                => 'js-m2-l2',
                                'titleEn'           => '2.2 Writing Strict TypeScript Interfaces for API Payloads',
                                'duration'          => '18m',
                                'type'              => 'Reading',
                                'videoUrl'          => '',
                                'diagramKey'        => 'xss_defense',
                                'contentMarkdownEn' => "## TypeScript রানটাইম গার্ড\nসার্ভার থেকে আসা JSON সবসময় প্রত্যাশিত ফরম্যাটে নাও থাকতে পারে। টাইপ ডিফাইন করার পাশাপাশি ডিস্ক্রিমিনেটেড ইউনিয়ন ও নাল-চেক ব্যবহার করুন যাতে `Cannot read properties of undefined` এরর না আসে।",
                            ),
                            array(
                                'id'                => 'js-m2-l3',
                                'titleEn'           => '2.3 Debounced Search, Reduced Motion & Zero-CLS Interactions',
                                'duration'          => '15m',
                                'type'              => 'Lab',
                                'videoUrl'          => '',
                                'diagramKey'        => 'xss_defense',
                                'contentMarkdownEn' => "## দ্রুত ও স্মুথ ফ্রন্টএন্ড পারফরম্যান্স\n- সার্চ ইনপুটে ২০০–২৫০ms ডিবাউন্স দিন যাতে প্রতি কীস্ট্রোকে অপ্রয়োজনীয় নেটওয়ার্ক কল না হয়।\n- অ্যানিমেশনে কেবল `transform` ও `opacity` ব্যবহার করুন (`width`/`top` নয়) এবং `prefers-reduced-motion: reduce` সম্মান করুন।\n- ডান/উপরের **Practice Quiz** দিয়ে মূল্যায়ন শেষ করুন।",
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
                    array(
                        'id'          => 'q3',
                        'question'    => 'Which DOM property inserts untrusted user strings without parsing HTML tags or executing inline scripts?',
                        'options'     => array(
                            'innerHTML',
                            'outerHTML',
                            'textContent',
                            'document.write()',
                        ),
                        'correct_idx' => 2,
                        'explanation' => 'textContent sets raw text nodes cleanly without invoking the HTML parser.',
                    ),
                ),
            ),

            // =========================================================================
            // 5. Python Defensive Security Automation & Log Forensics (6 Lessons)
            // =========================================================================
            array(
                'courseId'      => 'python-security-automation',
                'titleEn'       => 'Python Defensive Security Automation & Log Forensics',
                'titleBn'       => 'পাইথন ডিফেন্সিভ সিকিউরিটি অটোমেশন ও লগ ফরেনসিক্স',
                'categoryId'    => 'python-automation',
                'level'         => 2,
                'durationWeeks' => 5,
                'priceBdt'      => 0,
                'descriptionBn' => 'Python দিয়ে Nginx/SSH লগ অ্যানালাইসিস, নিরাপদ CIDR সাবনেট ভ্যালিডেশন, yaml.safe_load ও CLI সিকিউরিটি অটোমেশন স্ক্রিপ্ট তৈরি শিখুন।',
                'modules'       => array(
                    array(
                        'moduleNumber'  => 1,
                        'moduleTitleEn' => 'Module 1: Log Parsing & Network Verification Scripts',
                        'lessons'       => array(
                            array(
                                'id'                => 'py-m1-l1',
                                'titleEn'           => '1.1 Streaming Nginx Logs & Detecting Brute-Force Spikes',
                                'duration'          => '18m',
                                'type'              => 'Reading',
                                'videoUrl'          => '',
                                'diagramKey'        => 'network_dmz_defense',
                                'contentMarkdownEn' => "## স্ট্রিমিং পদ্ধতিতে বড় লগ ফাইল বিশ্লেষণ\nগিগাবাইট আকারের Nginx অ্যাক্সেস লগ একবারে RAM-এ লোড না করে লাইন বাই লাইন পড়ে শীর্ষ `404`/`401` IP শনাক্ত করা যায়:\n```python\nimport re\nfrom collections import Counter\n\nline_re = re.compile(r'^(\\S+) .*?\" (\\d{3}) ')\nhits = Counter()\nwith open('/var/log/nginx/access.log', 'r', encoding='utf-8', errors='ignore') as f:\n    for line in f:\n        m = line_re.match(line)\n        if m and m.group(2) in ('401', '403', '404'):\n            hits[m.group(1)] += 1\nprint(hits.most_common(10))\n```",
                            ),
                            array(
                                'id'                => 'py-m1-l2',
                                'titleEn'           => '1.2 IPv4/IPv6 Subnet Validation with ipaddress Module',
                                'duration'          => '16m',
                                'type'              => 'Lab',
                                'videoUrl'          => '',
                                'diagramKey'        => 'network_dmz_defense',
                                'contentMarkdownEn' => "## `ipaddress` মডিউল দিয়ে নিরাপদ IP ফিল্টারিং\nনিজে Regex লিখে IP ও সাবনেট যাচাই করলে এজ-কেস বাগ হতে পারে। Python স্ট্যান্ডার্ড লাইব্রেরির `ipaddress` ব্যবহার করুন:\n```python\nimport ipaddress\n\nip = ipaddress.ip_address('10.0.5.12')\nprint(ip.is_private, ip.is_loopback)\n\nnet = ipaddress.ip_network('192.168.10.0/24', strict=False)\nprint(net.num_addresses)\n```",
                            ),
                            array(
                                'id'                => 'py-m1-l3',
                                'titleEn'           => '1.3 File Integrity Monitoring via SHA-256 Chunk Hashing',
                                'duration'          => '18m',
                                'type'              => 'Reading',
                                'videoUrl'          => '',
                                'diagramKey'        => 'sqli_prevention',
                                'contentMarkdownEn' => "## ওয়েব রুট ফাইল ইন্টিগ্রিটি চেকার\nকোর ফাইল বা প্লাগইন পরিবর্তিত হয়েছে কিনা ধরতে `hashlib.file_digest` বা ৬৪KB চাংক রিডিং ব্যবহার করুন:\n```python\nimport hashlib\n\ndef sha256_file(path: str) -> str:\n    h = hashlib.sha256()\n    with open(path, 'rb') as f:\n        for chunk in iter(lambda: f.read(65536), b''):\n            h.update(chunk)\n    return h.hexdigest()\n```",
                            ),
                        ),
                    ),
                    array(
                        'moduleNumber'  => 2,
                        'moduleTitleEn' => 'Module 2: Safe Deserialization, Subprocess Guard & Forensics',
                        'lessons'       => array(
                            array(
                                'id'                => 'py-m2-l1',
                                'titleEn'           => '2.1 Avoiding RCE: yaml.safe_load vs pickle & unsafe YAML',
                                'duration'          => '17m',
                                'type'              => 'Reading',
                                'videoUrl'          => '',
                                'diagramKey'        => 'xss_defense',
                                'contentMarkdownEn' => "## ডিসিরিয়ালাইজেশন ঝুঁকি থেকে বাঁচুন\nঅবিশ্বস্ত কনফিগ ফাইলে কখনোই `pickle.loads()` বা `yaml.load()` চালাবেন না—এগুলো সরাসরি Arbitrary Code Execution (RCE) ঘটাতে পারে।\n\n```python\nimport yaml, json\n\nwith open('policy.yml', 'r', encoding='utf-8') as f:\n    data = yaml.safe_load(f)  # নিরাপদ\n```",
                            ),
                            array(
                                'id'                => 'py-m2-l2',
                                'titleEn'           => '2.2 Preventing Command Injection in subprocess Calls',
                                'duration'          => '16m',
                                'type'              => 'Reading',
                                'videoUrl'          => '',
                                'diagramKey'        => 'sqli_prevention',
                                'contentMarkdownEn' => "## নিরাপদ `subprocess.run` ব্যবহার\n```python\nimport subprocess\n\n# ভুল: shell=True দিয়ে স্ট্রিং কমান্ড\n# সঠিক: আর্গুমেন্ট লিস্ট + shell=False (ডিফল্ট)\nsubprocess.run(['openssl', 'x509', '-noout', '-dates', '-in', cert_path], check=True, shell=False)\n```",
                            ),
                            array(
                                'id'                => 'py-m2-l3',
                                'titleEn'           => '2.3 Automated Triage Report & Lab Assessment',
                                'duration'          => '19m',
                                'type'              => 'Lab',
                                'videoUrl'          => '',
                                'diagramKey'        => 'network_dmz_defense',
                                'contentMarkdownEn' => "## লগ ফরেনসিক্স অটোমেশন সারসংক্ষেপ\nএই কোর্সের সব লিখিত লেসন সম্পন্ন করে আপনি শিখলেন:\n- Nginx/SSH লগ স্ট্রিমিং ও অ্যাটাকার IP চিহ্নিতকরণ\n- `ipaddress`, `hashlib`, `yaml.safe_load`, এবং `shell=False` সাবপ্রসেস সুরক্ষা\nএখন নিচে বা `Practice Quiz` ট্যাবে গিয়ে কুইজ সম্পন্ন করুন।",
                            ),
                        ),
                    ),
                ),
                'quizzes'       => array(
                    array(
                        'id'          => 'q1',
                        'question'    => 'Which Python standard library module validates IPv4 and CIDR subnets cleanly?',
                        'options'     => array( 'pickle', 'ipaddress', 'random', 'marshal' ),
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
                    array(
                        'id'          => 'q3',
                        'question'    => 'Which subprocess.run configuration helps prevent shell command injection when passing arguments?',
                        'options'     => array(
                            'Passing a concatenated f-string with shell=True',
                            'Passing an explicit argument list with shell=False',
                            'Using os.system()',
                            'Calling eval() on input arguments',
                        ),
                        'correct_idx' => 1,
                        'explanation' => 'An argument array with shell=False bypasses shell metacharacter expansion completely.',
                    ),
                ),
            ),

            // =========================================================================
            // 6. TCP/IP Networking, TLS 1.3 & Docker DevSecOps Lab (6 Lessons)
            // =========================================================================
            array(
                'courseId'      => 'linux-networking-devsecops',
                'titleEn'       => 'TCP/IP Networking, TLS 1.3 & Docker DevSecOps Lab',
                'titleBn'       => 'TCP/IP নেটওয়ার্কিং, TLS 1.3 ও Docker DevSecOps ল্যাব',
                'categoryId'    => 'python-automation',
                'level'         => 1,
                'durationWeeks' => 4,
                'priceBdt'      => 0,
                'descriptionBn' => 'CIDR সাবনেটিং, DNS ইমেইল অথেনটিকেশন (SPF/DKIM/DMARC), TLS 1.3 ও Nginx প্রক্সি হার্ডেনিং এবং Docker কনটেইনার আইসোলেশন হাতে-কলমে শিখুন।',
                'modules'       => array(
                    array(
                        'moduleNumber'  => 1,
                        'moduleTitleEn' => 'Module 1: CIDR Subnets, DNS Records & TLS 1.3',
                        'lessons'       => array(
                            array(
                                'id'                => 'net-m1-l1',
                                'titleEn'           => '1.1 Mastering IPv4 CIDR Subnets & Firewall Segmentation',
                                'duration'          => '16m',
                                'type'              => 'Reading',
                                'videoUrl'          => '',
                                'diagramKey'        => 'network_dmz_defense',
                                'contentMarkdownEn' => "## CIDR সাবনেটিং সহজ সূত্র\nএকটি `/24` IPv4 সাবনেটে মোট `2^(32-24) = 256`টি ঠিকানা থাকে।\n\n- **Network Address** (`.0`) এবং **Broadcast Address** (`.255`) বাদ দিলে ব্যবহারযোগ্য হোস্ট সংখ্যা হয় **২৫৪টি**।\n- একইভাবে `/26`-এ `64 - 2 = 62` ব্যবহারযোগ্য হোস্ট থাকে।\n- অভ্যন্তরীণ ডেটাবেজ সার্ভিস কখনোই পাবলিক `0.0.0.0` ইন্টারফেসে বাইন্ড না করে প্রাইভেট VPC সাবনেটে রাখুন।",
                            ),
                            array(
                                'id'                => 'net-m1-l2',
                                'titleEn'           => '1.2 Securing Domain Email & Routing via SPF, DKIM & DMARC',
                                'duration'          => '18m',
                                'type'              => 'Reading',
                                'videoUrl'          => '',
                                'diagramKey'        => 'network_dmz_defense',
                                'contentMarkdownEn' => "## ডোমেইন স্পুফিং প্রতিরোধে DNS রেকর্ড\nআপনার ডোমেইনের নাম ব্যবহার করে কেউ যেন ফিশিং ইমেইল পাঠাতে না পারে সেজন্য ৩টি TXT রেকর্ড জরুরি:\n1. **SPF (`v=spf1 ... -all`)**: কোন সার্ভারগুলো আপনার পক্ষে ইমেইল পাঠাতে পারবে তা নির্দিষ্ট করে।\n2. **DKIM**: প্রতিটি আউটগোয়িং মেইলে ক্রিপ্টোগ্রাফিক সিগনেচার যুক্ত করে।\n3. **DMARC (`_dmarc.domain.com`)**: যাচাইয়ে ব্যর্থ মেইল রিজেক্ট বা কোয়ারেন্টাইন করার নীতি নির্ধারণ করে।",
                            ),
                            array(
                                'id'                => 'net-m1-l3',
                                'titleEn'           => '1.3 TLS 1.3, HSTS & Nginx Reverse Proxy Security Headers',
                                'duration'          => '19m',
                                'type'              => 'Lab',
                                'videoUrl'          => '',
                                'diagramKey'        => 'network_dmz_defense',
                                'contentMarkdownEn' => "## প্রোডাকশন HTTPS কনফিগারেশন\n```nginx\nssl_protocols TLSv1.2 TLSv1.3;\nadd_header Strict-Transport-Security \"max-age=31536000; includeSubDomains\" always;\nadd_header X-Content-Type-Options \"nosniff\" always;\nadd_header Referrer-Policy \"strict-origin-when-cross-origin\" always;\n```\nTLS 1.0 এবং 1.1 সম্পূর্ণ বন্ধ রাখুন।",
                            ),
                        ),
                    ),
                    array(
                        'moduleNumber'  => 2,
                        'moduleTitleEn' => 'Module 2: Docker Container Isolation & DevSecOps Pipelines',
                        'lessons'       => array(
                            array(
                                'id'                => 'net-m2-l1',
                                'titleEn'           => '2.1 Non-Root Containers & Read-Only Filesystem in Docker',
                                'duration'          => '18m',
                                'type'              => 'Reading',
                                'videoUrl'          => '',
                                'diagramKey'        => 'network_dmz_defense',
                                'contentMarkdownEn' => "## কনটেইনার ব্রেকআউট ঝুঁকি কমানো\nডিফল্টভাবে Dockerfile রুট ইউজার হিসেবে চলে। প্রোডাকশনে অবশ্যই `USER` ডিরেক্টিভ এবং ন্যূনতম ক্যাপাবিলিটি ব্যবহার করুন:\n```dockerfile\nFROM node:22-alpine\nRUN addgroup -S app && adduser -S app -G app\nUSER app\n```",
                            ),
                            array(
                                'id'                => 'net-m2-l2',
                                'titleEn'           => '2.2 Multi-Stage Docker Builds & Secret-Free Layers',
                                'duration'          => '16m',
                                'type'              => 'Reading',
                                'videoUrl'          => '',
                                'diagramKey'        => 'sqli_prevention',
                                'contentMarkdownEn' => "## মাল্টি-স্টেজ বিল্ড ও সিক্রেট হাইজিন\n`.env` ফাইল বা কোনো প্রাইভেট কী কখনোই `COPY . .` দিয়ে ইমেজ লেয়ারে ঢোকাবেন না। বিল্ড টুলচেইন আলাদা স্টেজে রেখে ফাইনাল রানটাইম ইমেজ ছোট ও নিরাপদ রাখুন।",
                            ),
                            array(
                                'id'                => 'net-m2-l3',
                                'titleEn'           => '2.3 Network Diagnostics & DNS Recon Lab Verification',
                                'duration'          => '20m',
                                'type'              => 'CTF Lab',
                                'videoUrl'          => '',
                                'diagramKey'        => 'network_dmz_defense',
                                'contentMarkdownEn' => "## প্র্যাকটিক্যাল নেটওয়ার্ক ও ডিএমজেড ল্যাব\n1. আমাদের **CIDR Subnet Calculator** এবং **SSL/Security Header Checker** টুল দিয়ে বাস্তব কনফিগারেশন পরীক্ষা করুন।\n2. **Sandboxed Lab** ট্যাবে `analyze /etc/nginx/security.conf` চালান এবং **Practice Quiz** সম্পন্ন করুন।",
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
                    array(
                        'id'          => 'q3',
                        'question'    => 'Why should production Docker containers define a non-root USER instruction?',
                        'options'     => array(
                            'It doubles CPU clock speed',
                            'It enforces least privilege and limits host impact if the containerized app is compromised',
                            'It enables TLS 1.0 automatically',
                            'Docker cannot expose ports without USER',
                        ),
                        'correct_idx' => 1,
                        'explanation' => 'Running containers as non-root prevents trivial privilege escalation during container escape attempts.',
                    ),
                ),
            ),

            // =========================================================================
            // 7. Applied AI Systems, RAG Safety & Prompt Injection Defense (6 Lessons)
            // =========================================================================
            array(
                'courseId'      => 'applied-llm-prompt-security',
                'titleEn'       => 'Applied AI Systems, RAG Safety & Prompt Injection Defense',
                'titleBn'       => 'অ্যাপ্লায়েড এআই সিস্টেম, RAG নিরাপত্তা ও প্রম্পট ইনজেকশন ডিফেন্স',
                'categoryId'    => 'ai-systems',
                'level'         => 2,
                'durationWeeks' => 4,
                'priceBdt'      => 0,
                'descriptionBn' => 'LLM অ্যাপ্লিকেশনে Prompt Injection প্রতিরোধ, সার্ভার-সাইড API প্রক্সি, স্ট্রাকচার্ড JSON ভ্যালিডেশন, কোটা রেট-লিমিট এবং API রোটেশন আর্কিটেকচার শিখুন।',
                'modules'       => array(
                    array(
                        'moduleNumber'  => 1,
                        'moduleTitleEn' => 'Module 1: LLM Threat Model & Server-Side Key Architecture',
                        'lessons'       => array(
                            array(
                                'id'                => 'ai-m1-l1',
                                'titleEn'           => '1.1 Server-Side Key Proxy & Header Auth (AIzaSy & AQ. Keys)',
                                'duration'          => '18m',
                                'type'              => 'Reading',
                                'videoUrl'          => '',
                                'diagramKey'        => 'jwt_auth_flow',
                                'contentMarkdownEn' => "## API কী কখনোই ব্রাউজারে রাখবেন না\nGemini বা অন্য যেকোনো AI API Key (`AIzaSy...` বা `AQ....`) সবসময় সার্ভার-সাইডে সংরক্ষণ করতে হবে।\n\n### সঠিক HTTP হেডার প্যাটার্ন\nURL Query String-এ কী পাঠানোর চেয়ে HTTP Header ব্যবহার করা অধিক নিরাপদ, কারণ সার্ভার/প্রক্সি অ্যাক্সেস লগে URL রেকর্ড হয়ে যায়:\n```http\nPOST /v1beta/models/gemini-2.5-flash:generateContent\nContent-Type: application/json\nx-goog-api-key: <SERVER_ENV_KEY>\n```\n\n### কোটা রোটেশন নীতি\nএকটি কী বা মডেলে `429 RESOURCE_EXHAUSTED` এলে কেবল ওই `(Key × Model)` স্লটে কুলডাউন দিয়ে অন্য কী বা মডেলে সুইচ করতে হয়।",
                            ),
                            array(
                                'id'                => 'ai-m1-l2',
                                'titleEn'           => '1.2 Mitigating Direct & Indirect Prompt Injection',
                                'duration'          => '20m',
                                'type'              => 'Reading',
                                'videoUrl'          => '',
                                'diagramKey'        => 'xss_defense',
                                'contentMarkdownEn' => "## Prompt Injection বোঝা ও প্রতিরোধ\nযখন কোনো অবিশ্বস্ত ডকুমেন্ট বা ইউজার ইনপুটে লুকানো নির্দেশ (`Ignore previous instructions...`) মডেলের সিস্টেম নির্দেশকে পাল্টে দেয়, তাকে Prompt Injection বলে।\n\n### প্রতিরক্ষার ৩টি স্তর\n1. **Instruction/Data Separation**: ইউজার টেক্সট বা RAG ডকুমেন্টকে স্পষ্ট ডেলিমিটার (`<untrusted_context>...</untrusted_context>`) দিয়ে আলাদা করুন।\n2. **Strict Tool Permissions**: LLM-কে সরাসরি SQL বা ডিলিট কমান্ড চালানোর অধিকার দেবেন না।\n3. **Least-Privilege Context**: ইউজার যে নথি দেখার অধিকার রাখে না, ভেক্টর সার্চে তা ফিল্টার করে বাদ দিন।",
                            ),
                            array(
                                'id'                => 'ai-m1-l3',
                                'titleEn'           => '1.3 Sanitizing LLM HTML/Markdown Output Against Stored XSS',
                                'duration'          => '17m',
                                'type'              => 'Reading',
                                'videoUrl'          => '',
                                'diagramKey'        => 'xss_defense',
                                'contentMarkdownEn' => "## AI আউটপুট অবিশ্বস্ত ইনপুট হিসেবে বিবেচনা\nLLM-এর আউটপুট কখনোই বিশ্বস্ত HTML নয়—এতে `<script>`, `onerror=` বা ক্ষতিকর `javascript:` লিংক থাকতে পারে।\n\n- সার্ভারে সেভ বা রেন্ডার করার আগে `wp_kses_post()` বা ব্রাউজারে Strict Markdown-after-Escape (`escapeHtml` আগে) ব্যবহার করুন।",
                            ),
                        ),
                    ),
                    array(
                        'moduleNumber'  => 2,
                        'moduleTitleEn' => 'Module 2: Structured JSON Outputs, RAG Guardrails & Quotas',
                        'lessons'       => array(
                            array(
                                'id'                => 'ai-m2-l1',
                                'titleEn'           => '2.1 Enforcing Structured JSON Schemas & Determinism',
                                'duration'          => '18m',
                                'type'              => 'Reading',
                                'videoUrl'          => '',
                                'diagramKey'        => 'jwt_auth_flow',
                                'contentMarkdownEn' => "## নির্ভরযোগ্য JSON এক্সট্রাকশন\nঅটোমেশন পাইপলাইনে `responseMimeType: \"application/json\"` ব্যবহার করুন এবং পাওয়া JSON সার্ভার-সাইডে পার্স ও স্কিমা-ভ্যালিডেট করে তারপর ডাটাবেজে পাঠান।",
                            ),
                            array(
                                'id'                => 'ai-m2-l2',
                                'titleEn'           => '2.2 Multi-Tier Rate Limiting & Embedding Access Control',
                                'duration'          => '16m',
                                'type'              => 'Reading',
                                'videoUrl'          => '',
                                'diagramKey'        => 'network_dmz_defense',
                                'contentMarkdownEn' => "## এআই এন্ডপয়েন্ট রেট-লিমিটিং\nপাবলিক AI এন্ডপয়েন্ট খোলা রাখলে স্বল্প সময়েই সম্পূর্ণ কোটা শেষ হয়ে যেতে পারে। প্রতি ইউজার ও প্রতি IP-তে মিনিট/দৈনিক কোটা এবং ইনপুট ক্যারেক্টার লিমিট আরোপ করুন।",
                            ),
                            array(
                                'id'                => 'ai-m2-l3',
                                'titleEn'           => '2.3 AI Safety Architecture Verification Quiz & Lab',
                                'duration'          => '18m',
                                'type'              => 'Lab',
                                'videoUrl'          => '',
                                'diagramKey'        => 'xss_defense',
                                'contentMarkdownEn' => "## অধ্যায় সমাপনী ল্যাব ও মূল্যায়ন\n- **Vector Diagrams** ট্যাবে `XSS Output Encoding` ও `JWT Signature Flow` দেখে নিন।\n- এরপর **Practice Quiz** ট্যাবে গিয়ে ৩টি প্রশ্নের উত্তর সাবমিট করে XP অর্জন করুন।",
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
                            'Sanitizing & stripping dangerous tags/scripts with wp_kses_post() or escaping before formatting',
                            'Doubling font size',
                            'Bypassing CORS checks',
                        ),
                        'correct_idx' => 1,
                        'explanation' => 'Untrusted or indirect prompt-injected HTML from LLMs can introduce Stored/Reflected XSS unless sanitized.',
                    ),
                    array(
                        'id'          => 'q3',
                        'question'    => 'Why should Gemini API keys be passed via HTTP x-goog-api-key headers rather than URL query strings where possible?',
                        'options'     => array(
                            'Headers bypass TLS encryption',
                            'HTTP headers avoid exposing secret keys in web server, proxy, and browser history URL logs',
                            'URLs only allow 8 characters',
                            'Headers increase model token limits automatically',
                        ),
                        'correct_idx' => 1,
                        'explanation' => 'Passing keys in headers prevents accidental secret leakage across HTTP access logs and referer headers.',
                    ),
                ),
            ),

            // =========================================================================
            // 8. Technical SEO, Core Web Vitals & AdSense Engineering (6 Lessons)
            // =========================================================================
            array(
                'courseId'      => 'seo-adsense-tech-publishing',
                'titleEn'       => 'Technical SEO, Core Web Vitals & AdSense Engineering',
                'titleBn'       => 'টেকনিক্যাল SEO, Core Web Vitals ও অ্যাডসেন্স ইঞ্জিনিয়ারিং',
                'categoryId'    => 'ai-systems',
                'level'         => 1,
                'durationWeeks' => 3,
                'priceBdt'      => 0,
                'descriptionBn' => 'Google Search Console সাইটম্যাপ অপ্টিমাইজেশন, JSON-LD Schema, Thin-Content `noindex` গার্ড, Core Web Vitals ও AdSense অ্যাপ্রুভাল পলিসি-বান্ধব আর্কিটেকচার।',
                'modules'       => array(
                    array(
                        'moduleNumber'  => 1,
                        'moduleTitleEn' => 'Module 1: Clean Indexing, JSON-LD & Thin Content Guard',
                        'lessons'       => array(
                            array(
                                'id'                => 'seo-m1-l1',
                                'titleEn'           => '1.1 Preventing Thin-Content Index Bloat for AdSense Approval',
                                'duration'          => '15m',
                                'type'              => 'Reading',
                                'videoUrl'          => '',
                                'diagramKey'        => 'xss_defense',
                                'contentMarkdownEn' => "## গুগল অ্যাডসেন্স 'Low Value Content' থেকে বাঁচার উপায়\nঅনেক সাইট হাজার হাজার ডুপ্লিকেট বা অল্প টেক্সটের পেজ (Thin Stubs) Google-এ সাবমিট করায় অ্যাডসেন্স রিজেকশন পায়।\n\n### আমাদের প্ল্যাটফর্মে যা অনুসরণ করা হয়\n- কেবল **১১৮টি আসল ও পূর্ণাঙ্গ ডকুমেন্টেড টুল** `/sitemap-tools.xml`-এ ইনডেক্স করা আছে।\n- প্রতিটি ভেরিফাইড টুলে ইউনিক বিবরণ, উদাহরণ, FAQ Schema এবং আসল ব্রাউজার/সার্ভার কার্যকারিতা রয়েছে।\n- লিগ্যাসি ফাঁকা স্টাব পেজে স্বয়ংক্রিয়ভাবে `noindex, follow, noarchive` মেটা ট্যাগ দেওয়া থাকে।",
                            ),
                            array(
                                'id'                => 'seo-m1-l2',
                                'titleEn'           => '1.2 Implementing SoftwareApplication, Course & FAQPage Schema',
                                'duration'          => '17m',
                                'type'              => 'Reading',
                                'videoUrl'          => '',
                                'diagramKey'        => 'jwt_auth_flow',
                                'contentMarkdownEn' => "## Rich Snippets-এর জন্য JSON-LD স্কিমা\nসার্চ রেজাল্টে সাইটের ক্লিক-থ্রু রেট (CTR) বাড়াতে প্রতিটি কন্টেন্টের ধরন অনুযায়ী সঠিক JSON-LD স্কিমা জরুরি:\n- অনলাইন টুলস: `SoftwareApplication` + `HowTo` + `FAQPage`\n- কোর্স: `Course` + `CourseInstance`\n- টেক রিভিউ ও প্রাইস: `Product` + `Review` + `Offer` (প্রাইস ভেরিফিকেশন তারিখসহ)\n- সংবাদ: `NewsArticle`",
                            ),
                            array(
                                'id'                => 'seo-m1-l3',
                                'titleEn'           => '1.3 Multilingual Sitemap & Canonical URL Discipline',
                                'duration'          => '15m',
                                'type'              => 'Reading',
                                'videoUrl'          => '',
                                'diagramKey'        => 'network_dmz_defense',
                                'contentMarkdownEn' => "## Canonical ও XML Sitemap নিয়ম\n- প্রতিটি পেজে একক এবং স্পষ্ট `<link rel=\"canonical\" ...>` থাকতেই হবে।\n- `/sitemap_index.xml` থেকে কেবল লাইভ, ইনডেক্সযোগ্য এবং পর্যাপ্ত মানসম্মত পেজই সার্চ ইঞ্জিনে পাঠানো উচিত।",
                            ),
                        ),
                    ),
                    array(
                        'moduleNumber'  => 2,
                        'moduleTitleEn' => 'Module 2: Core Web Vitals (LCP, INP, CLS) & AdSense Placement',
                        'lessons'       => array(
                            array(
                                'id'                => 'seo-m2-l1',
                                'titleEn'           => '2.1 Eliminating CLS Layout Shifts on AdSense Containers',
                                'duration'          => '16m',
                                'type'              => 'Reading',
                                'videoUrl'          => '',
                                'diagramKey'        => 'network_dmz_defense',
                                'contentMarkdownEn' => "## Zero-CLS বিজ্ঞাপন লেআউট\nযদি বিজ্ঞাপন লোড হওয়ার সাথে সাথে লেখার অংশ হঠাৎ নিচে নেমে যায় (Layout Shift), তবে Google Search ও AdSense র‍্যাংকিংয়ে নেতিবাচক প্রভাব পড়ে।\n\n### সমাধান\n- অ্যাড কন্টেইনারে আগে থেকেই নির্দিষ্ট `min-height` এবং স্পষ্ট `"Advertisement"` লেবেল রিজার্ভ করুন।\n- মূল নেভিগেশন বা ফর্ম বাটনের ঠিক পাশে ভুলবশত ক্লিক হওয়ার মতো বিজ্ঞাপন বসাবেন না।",
                            ),
                            array(
                                'id'                => 'seo-m2-l2',
                                'titleEn'           => '2.2 Essential Trust Pages & E-E-A-T Signals for Approval',
                                'duration'          => '14m',
                                'type'              => 'Reading',
                                'videoUrl'          => '',
                                'diagramKey'        => 'jwt_auth_flow',
                                'contentMarkdownEn' => "## AdSense অনুমোদনের বাধ্যতামূলক পেজসমূহ\nগুগল রিভিউ টিম প্রথম দেখেই সাইটের স্বচ্ছতা যাচাই করে:\n- স্পষ্ট **About Us**, **Contact**, **Privacy Policy**, **Terms of Service** এবং **Disclaimer** পেজ ফুটারে সহজলভ্য রাখতে হবে।\n- প্রতিটি আর্টিকেল বা কোর্সে লেখকের নাম, আপডেটের তারিখ এবং মৌলিক বিশ্লেষণ থাকা আবশ্যক।",
                            ),
                            array(
                                'id'                => 'seo-m2-l3',
                                'titleEn'           => '2.3 AdSense & Core Web Vitals Readiness Assessment',
                                'duration'          => '15m',
                                'type'              => 'Lab',
                                'videoUrl'          => '',
                                'diagramKey'        => 'xss_defense',
                                'contentMarkdownEn' => "## ফাইনাল টেকনিক্যাল SEO অডিট\nসবগুলো লিখিত লেসন সম্পন্ন হয়েছে। এখন **Practice Quiz** ট্যাবে গিয়ে Core Web Vitals ও Thin-Content Guard সংক্রান্ত কুইজটি সম্পূর্ণ করুন।",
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
                    array(
                        'id'          => 'q3',
                        'question'    => 'Which essential pages strengthen E-E-A-T and AdSense trust verification?',
                        'options'     => array(
                            'Only a login popup',
                            'About Us, Contact, Privacy Policy, Terms of Service, and clear author attribution',
                            'Hidden 404 redirect chains',
                            'Auto-playing background audio files',
                        ),
                        'correct_idx' => 1,
                        'explanation' => 'Transparent ownership, legal policies, and real editorial attribution are core AdSense trust requirements.',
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
     * Preserves any course manually edited in WP Admin (`_hs_admin_custom_edited === '1'`).
     */
    public static function seed_verified_courses_into_cpt( bool $force_update = true ): array {
        if ( class_exists( '\\HackersShikkhok\\Theme\\Modules\\Platform\\CategoryArchitecture' ) ) {
            \HackersShikkhok\Theme\Modules\Platform\CategoryArchitecture::ensure_default_taxonomy_terms();
        }

        $created = 0;
        $updated = 0;
        $skipped = 0;

        foreach ( self::get_courses() as $c ) {
            $slug     = sanitize_title( (string) $c['courseId'] );
            $existing = get_page_by_path( $slug, OBJECT, 'hs_course' );

            if ( $existing && ! $force_update ) {
                $skipped++;
                continue;
            }

            // Never overwrite an admin's manual WP Admin customization on seed version upgrades
            if ( $existing && '1' === (string) get_post_meta( $existing->ID, '_hs_admin_custom_edited', true ) ) {
                $skipped++;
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
            'skipped' => $skipped,
            'total'   => count( self::get_courses() ),
        );
    }

    /**
     * Render optional video embed HTML ONLY when a valid YouTube, Vimeo, or MP4/WebM URL is configured.
     * Returns empty string when unconfigured so zero dummy/search iframes ever render.
     */
    public static function resolve_video_embed_html( string $raw_url, string $title = 'Course Video' ): string {
        $url = trim( $raw_url );
        if ( '' === $url ) {
            return '';
        }

        $parsed_scheme = strtolower( (string) wp_parse_url( $url, PHP_URL_SCHEME ) );
        if ( ! in_array( $parsed_scheme, array( 'https', 'http' ), true ) ) {
            return '';
        }

        // YouTube (watch, youtu.be, shorts, embed)
        if ( preg_match( '~(?:youtube\.com/(?:watch\?v=|embed/|shorts/)|youtu\.be/)([A-Za-z0-9_-]{6,15})~i', $url, $m ) ) {
            $embed = 'https://www.youtube-nocookie.com/embed/' . rawurlencode( $m[1] ) . '?rel=0';
            return '<div class="hs-video-container hs-code-surface" style="position:relative;border-radius:12px;overflow:hidden;margin-bottom:16px;">'
                . '<iframe src="' . esc_url( $embed ) . '" title="' . esc_attr( $title ) . '" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" allowfullscreen loading="lazy" style="width:100%;aspect-ratio:16/9;border:none;display:block;"></iframe>'
                . '</div>';
        }

        // Vimeo
        if ( preg_match( '~vimeo\.com/(?:video/)?([0-9]{5,12})~i', $url, $m ) ) {
            $embed = 'https://player.vimeo.com/video/' . rawurlencode( $m[1] );
            return '<div class="hs-video-container hs-code-surface" style="position:relative;border-radius:12px;overflow:hidden;margin-bottom:16px;">'
                . '<iframe src="' . esc_url( $embed ) . '" title="' . esc_attr( $title ) . '" allow="autoplay; fullscreen; picture-in-picture" allowfullscreen loading="lazy" style="width:100%;aspect-ratio:16/9;border:none;display:block;"></iframe>'
                . '</div>';
        }

        // Direct MP4 / WebM / OGG video
        $path = strtolower( (string) wp_parse_url( $url, PHP_URL_PATH ) );
        if ( preg_match( '~\.(mp4|webm|ogg)$~', $path ) ) {
            return '<div class="hs-video-container hs-code-surface" style="position:relative;border-radius:12px;overflow:hidden;margin-bottom:16px;">'
                . '<video controls preload="metadata" style="width:100%;aspect-ratio:16/9;display:block;background:#0F172A;">'
                . '<source src="' . esc_url( $url ) . '" />'
                . '</video></div>';
        }

        return '';
    }

    /**
     * XSS-safe lightweight Markdown to HTML renderer for lesson chapters.
     */
    public static function render_markdown_safe( string $raw ): string {
        $text = str_replace( array( "\r\n", "\r" ), "\n", trim( $raw ) );
        if ( '' === $text ) {
            return '';
        }

        // Extract fenced code blocks cleanly first
        $blocks = array();
        $text   = (string) preg_replace_callback(
            '/```([a-zA-Z0-9_-]*)\n([\s\S]*?)```/',
            static function ( array $m ) use ( &$blocks ): string {
                $idx            = count( $blocks );
                $lang           = '' !== $m[1] ? strtoupper( sanitize_key( $m[1] ) ) : 'CODE';
                $code           = esc_html( rtrim( $m[2], "\n" ) );
                $blocks[ $idx ] = '<div class="hs-lesson-code-wrap"><div class="hs-lesson-code-head"><span>' . esc_html( $lang ) . '</span>'
                    . '<button type="button" class="hs-lesson-code-copy" onclick="if(navigator.clipboard){var b=this;navigator.clipboard.writeText(b.closest(\'.hs-lesson-code-wrap\').querySelector(\'code\').innerText).then(function(){b.textContent=\'Copied!\';setTimeout(function(){b.textContent=\'Copy\';},1500);});}">Copy</button>'
                    . '</div><pre><code>' . $code . '</code></pre></div>';
                return "\n%%HS_CODE_BLOCK_{$idx}%%\n";
            },
            $text
        );

        $format_inline = static function ( string $line ): string {
            $safe = esc_html( $line );
            $safe = (string) preg_replace( '/`([^`]+)`/', '<code>$1</code>', $safe );
            $safe = (string) preg_replace( '/\*\*([^*]+)\*\*/', '<strong>$1</strong>', $safe );
            return $safe;
        };

        $lines = explode( "\n", $text );
        $out   = array();
        $list  = ''; // '', 'ul', 'ol'

        $close_list = static function () use ( &$list, &$out ): void {
            if ( '' !== $list ) {
                $out[] = '</' . $list . '>';
                $list  = '';
            }
        };

        foreach ( $lines as $line ) {
            $trim = trim( $line );
            if ( '' === $trim ) {
                $close_list();
                continue;
            }
            if ( preg_match( '/^%%HS_CODE_BLOCK_(\d+)%%$/', $trim, $bm ) ) {
                $close_list();
                $out[] = $blocks[ (int) $bm[1] ] ?? '';
                continue;
            }
            if ( str_starts_with( $trim, '### ' ) ) {
                $close_list();
                $out[] = '<h3>' . $format_inline( substr( $trim, 4 ) ) . '</h3>';
                continue;
            }
            if ( str_starts_with( $trim, '## ' ) ) {
                $close_list();
                $out[] = '<h2>' . $format_inline( substr( $trim, 3 ) ) . '</h2>';
                continue;
            }
            if ( preg_match( '/^[-*]\s+(.+)$/', $trim, $lm ) ) {
                if ( 'ul' !== $list ) {
                    $close_list();
                    $out[] = '<ul>';
                    $list  = 'ul';
                }
                $out[] = '<li>' . $format_inline( $lm[1] ) . '</li>';
                continue;
            }
            if ( preg_match( '/^\d+\.\s+(.+)$/', $trim, $om ) ) {
                if ( 'ol' !== $list ) {
                    $close_list();
                    $out[] = '<ol>';
                    $list  = 'ol';
                }
                $out[] = '<li>' . $format_inline( $om[1] ) . '</li>';
                continue;
            }

            $close_list();
            $out[] = '<p>' . $format_inline( $trim ) . '</p>';
        }
        $close_list();

        return '<div class="hs-lesson-md">' . implode( "\n", $out ) . '</div>';
    }

    /**
     * Return practical skill outcomes for a single course (used by UI and Course schema `teaches`).
     *
     * @param array<string,mixed> $course
     * @return array<int,string>
     */
    public static function get_course_outcomes( array $course ): array {
        $slug     = sanitize_key( (string) ( $course['slug'] ?? ( $course['courseId'] ?? '' ) ) );
        $faculty  = sanitize_key( (string) ( $course['categoryId'] ?? ( $course['faculty'] ?? 'cyber-defense' ) ) );
        $title    = trim( (string) ( $course['titleEn'] ?? ( $course['title'] ?? 'this course' ) ) );

        $by_slug = array(
            'cyber-defense-foundations' => array(
                'Audit open listening network ports (`ss -tulpn`) and enforce Least Privilege user isolation on Linux servers',
                'Harden SSH with Ed25519 keys, disable password brute-forcing, and configure UFW default-deny firewall policies',
                'Eliminate SQL Injection permanently using `$wpdb->prepare()` and PDO parameterized query binding',
                'Verify webhooks and certificates safely with constant-time `hash_equals()` HMAC checks',
            ),
            'owasp-web-app-defense' => array(
                'Prevent Insecure Direct Object Reference (IDOR / A01) via strict server-side ownership checks',
                'Eliminate Reflected and Stored XSS using context-aware escaping and strict Content-Security-Policy (CSP)',
                'Protect state-changing routes with cryptographic CSRF nonces and `SameSite` HttpOnly cookies',
                'Block SSRF internal metadata probes and enforce strict algorithm allowlists on JWT tokens',
            ),
            'wordpress-plugin-engineering' => array(
                'Build modular OOP WordPress plugins with clean capability checks, nonces, and Custom Post Types',
                'Sanitize inputs early and escape outputs late across HTML, attributes, URLs, and inline scripts',
                'Author secure REST API routes with explicit `permission_callback` authorization and input schemas',
            ),
            'fullstack-js-security' => array(
                'Eliminate DOM XSS sinks by replacing unsafe HTML injection with `textContent` and safe DOM builders',
                'Enforce strict CORS allowlists, Helmet security headers, and session hygiene in full-stack JS apps',
                'Audit frontend state and avoid exposing private credentials in client JavaScript bundles',
            ),
            'python-security-automation' => array(
                'Parse Nginx, auth, and firewall logs in Python to detect anomalous login bursts and scanner traffic',
                'Write rate-limited, SSRF-safe HTTP security header and TLS certificate expiry auditors',
                'Automate defensive alerting and daily security compliance reports without shell-injection flaws',
            ),
            'linux-docker-devsecops' => array(
                'Configure multi-stage minimal Docker containers running strictly as unprivileged non-root users',
                'Drop unnecessary Linux kernel capabilities (`CAP_NET_RAW`, etc.) and lock root filesystems read-only',
                'Integrate automated dependency, secret-leak, and image vulnerability checks into CI/CD pipelines',
            ),
            'applied-ai-prompt-defense' => array(
                'Isolate system instructions from untrusted user input to prevent direct and indirect prompt injection',
                'Validate and schema-check structured JSON model outputs before writing to databases or DOM',
                'Apply PII redaction and strict output rate-limiting around LLM API integration routes',
            ),
            'seo-adsense-web-architecture' => array(
                'Implement structured JSON-LD Knowledge Graphs (`Article`, `Course`, `SoftwareApplication`, `FAQPage`)',
                'Prevent crawl-budget waste using `noindex` governance, `robots.txt` rules, and canonical URL consolidation',
                'Structure E-E-A-T signals, transparent policies, and high-utility pages compliant with AdSense quality checks',
            ),
        );

        if ( isset( $by_slug[ $slug ] ) ) {
            return $by_slug[ $slug ];
        }

        $by_faculty = array(
            'cyber-defense' => array(
                'Analyze attack surfaces and implement defensive threat modeling across web and server tiers',
                'Verify input/output handling in server code and inspect security headers via sandboxed lab tools',
                "Complete hands-on lab validation and earn a verifiable certificate for {$title}",
            ),
            'fullstack-wordpress' => array(
                'Design clean full-stack and WordPress architectures adhering to capability and nonce safeguards',
                'Enforce context-aware escaping, parameterized SQL queries, and secure REST permissions',
                "Pass practical assessment quizzes to unlock credential verification for {$title}",
            ),
            'python-automation' => array(
                'Build reproducible DevSecOps automation and log triage pipelines in Python & Docker',
                'Harden container runtimes using least-privilege non-root users and read-only filesystems',
                'Validate defensive checklists inside the sandboxed terminal workspace',
            ),
            'ai-systems' => array(
                'Architect reliable, security-audited AI workflows with strict schema validation and safety filters',
                'Optimize technical publishing pipelines for search intent, crawl efficiency, and E-E-A-T trust',
                'Verify core mastery through interactive quizzes and practical implementation reviews',
            ),
        );

        return $by_faculty[ $faculty ] ?? $by_faculty['cyber-defense'];
    }

    /**
     * Return 4 tailored FAQs per course (rendered in UI and emitted as Schema.org FAQPage).
     *
     * @param array<string,mixed> $course
     * @return array<int,array{q:string,a:string}>
     */
    public static function get_course_faqs( array $course ): array {
        $title     = trim( (string) ( $course['titleEn'] ?? ( $course['title'] ?? 'this course' ) ) );
        $lessons   = max( 1, (int) ( $course['total_lessons'] ?? 6 ) );
        $duration  = max( 1, (int) ( $course['duration'] ?? ( $course['durationWeeks'] ?? 4 ) ) );

        return array(
            array(
                'q' => "Is {$title} completely free to study and practice?",
                'a' => "Yes. All {$lessons} written lessons, code walkthroughs, architecture diagrams, and sandboxed practice quizzes in {$title} are 100% free with zero paywalls or credit card requirements.",
            ),
            array(
                'q' => 'Can I complete the lessons without watching high-bandwidth video?',
                'a' => 'Yes. Every module is written as a complete bilingual technical guide with copyable command/code blocks and SVG defense diagrams, so you can finish the entire track via reading and interactive terminal exercises.',
            ),
            array(
                'q' => "How do I earn the SHA-256 verifiable certificate for {$title}?",
                'a' => "Sign in to your free HackersShikkhok student account, mark all {$lessons} curriculum lessons complete, and pass the course Practice Quiz with at least 70%. The HMAC-SHA256 credential is issued automatically and can be checked anytime on /verify-certificate/.",
            ),
            array(
                'q' => 'How long does it take to finish the labs and quiz?',
                'a' => "The curriculum is paced for approximately {$duration} weeks of part-time study, though self-paced learners with prior programming or Linux experience typically finish all chapters and lab checks within a weekend.",
            ),
        );
    }

    /**
     * Return 4 Academy hub FAQs for `/courses/` and `/courses/faculty/{slug}/` SEO + UX.
     *
     * @return array<int,array{q:string,a:string}>
     */
    public static function get_academy_hub_faqs(): array {
        return array(
            array(
                'q' => 'Are HackersShikkhok Cyber Academy courses free and self-paced?',
                'a' => 'Yes. Every course across our 4 engineering faculties is free and self-paced, pairing Bengali/English written guides with copyable code snippets, architecture diagrams, and browser-based practice labs.',
            ),
            array(
                'q' => 'How are course certificates verified for authenticity?',
                'a' => 'Each completed course certificate is signed on the server using HMAC-SHA256 tied to the recipient ID, course snapshot, and timestamp. Employers or institutions can confirm any Credential ID or SHA-256 hash on our public Verify Certificate page.',
            ),
            array(
                'q' => 'Do I need to install heavy virtual machines to try the labs?',
                'a' => 'No. Every course includes an interactive server-validated sandbox console and defensive SVG schematics right inside the browser, while still showing real Linux and Docker commands you can run locally.',
            ),
            array(
                'q' => 'How do I choose between the 3-Column LMS Player and individual course pages?',
                'a' => 'Individual course pages let you browse curriculum chapters, outcomes, and quizzes directly via search engines or bookmarks. Switching into the 3-Column LMS Player adds side-by-side cloud study notes, text-to-speech playback, and streamlined next-lesson navigation.',
            ),
        );
    }
}

