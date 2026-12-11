<?php
declare(strict_types=1);

namespace HackersShikkhok\Theme\Modules\Platform;

use WP_Term;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Modular Category & Taxonomy Architecture.
 *
 * Unifies all platform content pillars (Articles, Tutorials, Tools, Academy Faculties,
 * Tech News, Devices, Forum Topics) into a dynamic, extensible registry so adding new
 * categories automatically updates Homepage Filters, /categories/, Breadcrumbs, and Sitemaps.
 */
final class CategoryArchitecture {

    public const SEED_VERSION_OPTION = 'hs_category_architecture_seed_ver';
    public const SEED_VERSION        = '3.0.0';

    public static function register(): void {
        add_action( 'init', array( self::class, 'ensure_default_taxonomy_terms' ), 25 );
        add_filter( 'get_terms_args', array( self::class, 'filter_frontend_category_lists' ), 10, 2 );
    }

    /**
     * Authoritative Core Pillar Categories (`category` taxonomy).
     *
     * @return array<string,array{name:string,icon:string,desc:string,keywords:array<int,string>}>
     */
    public static function get_pillar_definitions(): array {
        return array(
            'cybersecurity' => array(
                'name'     => 'Cybersecurity',
                'icon'     => '🛡️',
                'desc'     => 'Defensive security, OWASP, penetration testing, vulnerability research & incident response.',
                'keywords' => array( 'security', 'cyber', 'hack', 'xss', 'sqli', 'waf', 'owasp', 'exploit', 'pentest', 'metasploit', 'firewall', 'malware', 'cve', 'zero-day', 'zero trust', 'forensic', 'ctf' ),
            ),
            'web-development' => array(
                'name'     => 'Web & WordPress',
                'icon'     => '💻',
                'desc'     => 'Full-stack PHP, WordPress engineering, JavaScript, TypeScript, REST APIs, and modern UI systems.',
                'keywords' => array( 'wordpress', 'php', 'html', 'css', 'javascript', 'react', 'node', 'api', 'plugin', 'theme', 'web', 'frontend', 'backend', 'sql', 'database' ),
            ),
            'ai-engineering' => array(
                'name'     => 'AI & Automation',
                'icon'     => '🤖',
                'desc'     => 'LLMs, prompt engineering, Python ML workflows, RAG architectures, and secure automation.',
                'keywords' => array( 'ai', 'llm', 'gemini', 'openai', 'gpt', 'claude', 'machine learning', 'neural', 'automation', 'agent', 'rag' ),
            ),
            'linux-networking' => array(
                'name'     => 'Linux & Networking',
                'icon'     => '🐧',
                'desc'     => 'Linux kernel hardening, server administration, TCP/IP networking, DNS, Docker & DevOps.',
                'keywords' => array( 'linux', 'ubuntu', 'debian', 'kernel', 'bash', 'shell', 'ssh', 'nginx', 'apache', 'docker', 'network', 'dns', 'tcp', 'vpn', 'cloud', 'server' ),
            ),
            'coding-programming' => array(
                'name'     => 'Coding & Dev',
                'icon'     => '⚡',
                'desc'     => 'Python, Go, Rust, C/C++, data structures, clean architecture, and developer workflows.',
                'keywords' => array( 'python', 'rust', 'golang', 'c++', 'java', 'algorithm', 'git', 'code', 'programming', 'debug', 'refactor' ),
            ),
            'tutorials' => array(
                'name'     => 'Tutorials & Guides',
                'icon'     => '📘',
                'desc'     => 'Step-by-step hands-on walkthroughs, checklists, and beginner-to-pro implementation guides.',
                'keywords' => array( 'tutorial', 'guide', 'how to', 'step-by-step', 'walkthrough', 'checklist' ),
            ),
            'software-apps' => array(
                'name'     => 'Software & Apps',
                'icon'     => '🧩',
                'desc'     => 'Official open-source software guides, developer utilities, browser privacy tools, and productivity workflows.',
                'keywords' => array( 'software', 'app', 'desktop', 'android', 'windows', 'open source', 'browser', 'extension', 'utility', 'vscode', 'productivity' ),
            ),
            'tech-career' => array(
                'name'     => 'Career & Freelancing',
                'icon'     => '🎯',
                'desc'     => 'Tech roadmaps, certifications, bug bounty guidance, portfolios, and engineering interviews.',
                'keywords' => array( 'career', 'job', 'freelanc', 'bounty', 'interview', 'roadmap', 'certificate', 'portfolio' ),
            ),
            'cloud-devops' => array(
                'name'     => 'Cloud & DevOps',
                'icon'     => '☁️',
                'desc'     => 'Docker, Kubernetes, Cloudflare Workers, CI/CD pipelines, Nginx, and cloud security infrastructure.',
                'keywords' => array( 'cloud', 'devops', 'kubernetes', 'k8s', 'docker', 'terraform', 'cloudflare', 'aws', 'gcp', 'ci/cd', 'github actions', 'nginx', 'vps' ),
            ),
            'mobile-tech-apps' => array(
                'name'     => 'Mobile Tech & Apps',
                'icon'     => '📱',
                'desc'     => 'Android privacy, iOS security, mobile benchmarks, APKs, and smartphone productivity workflows.',
                'keywords' => array( 'android', 'ios', 'iphone', 'smartphone', 'mobile', 'apk', 'play store', 'termux', 'snapdragon', 'dimensity', '5g' ),
            ),
            'hardware-pc-builds' => array(
                'name'     => 'Hardware & PC Builds',
                'icon'     => '🖥️',
                'desc'     => 'Laptop engineering, desktop PC builds, GPUs, NVMe SSD benchmarks, routers, and home lab hardware.',
                'keywords' => array( 'hardware', 'laptop', 'pc build', 'gpu', 'rtx', 'cpu', 'ryzen', 'intel', 'nvme', 'ssd', 'ram', 'router', 'mikrotik', 'raspberry pi', 'iot' ),
            ),
            'notice' => array(
                'name'     => 'Platform Notices',
                'icon'     => '📢',
                'desc'     => 'Official HackersShikkhok announcements, system releases, and community updates.',
                'keywords' => array( 'notice', 'announcement', 'update', 'release', 'changelog' ),
            ),
        );
    }

    /**
     * Authoritative Tech News Categories (`news_category`).
     *
     * @return array<string,array{name:string,icon:string,desc:string,keywords:array<int,string>}>
     */
    public static function get_news_category_definitions(): array {
        return array(
            'cyber-alerts' => array(
                'name'     => 'Cyber Alerts & CVEs',
                'icon'     => '🚨',
                'desc'     => 'Zero-day patches, CVE advisories, ransomware alerts, and Bangladesh CERT notices.',
                'keywords' => array( 'cve', 'zero-day', 'breach', 'ransomware', 'patch', 'vulnerability', 'exploit', 'malware', 'phishing', 'cert' ),
            ),
            'ai-releases' => array(
                'name'     => 'AI Releases & Models',
                'icon'     => '🧠',
                'desc'     => 'Gemini, Claude, GPT, open-weights LLMs, benchmarks, and developer AI SDK updates.',
                'keywords' => array( 'ai', 'gemini', 'claude', 'gpt', 'llm', 'open-weight', 'llama', 'deepseek', 'model', 'inference', 'agent' ),
            ),
            'gadgets-launches' => array(
                'name'     => 'Gadgets & Phone Launches',
                'icon'     => '📱',
                'desc'     => 'New smartphone announcements, chipsets, laptops, wearables, and hardware releases.',
                'keywords' => array( 'launch', 'phone', 'smartphone', 'laptop', 'chipset', 'snapdragon', 'samsung', 'xiaomi', 'apple', 'pixel', 'gadget' ),
            ),
            'bd-tech-telecom' => array(
                'name'     => 'BD Tech & Telecom',
                'icon'     => '🇧🇩',
                'desc'     => 'Bangladesh 5G, ISP peering, fintech, digital startups, and BTRC telecom policy updates.',
                'keywords' => array( 'bangladesh', 'dhaka', 'btrc', 'bkash', 'nagad', 'grameenphone', 'robi', 'banglalink', 'starlink', 'bd', 'isp', 'startup' ),
            ),
            'software-updates' => array(
                'name'     => 'Software & Framework Releases',
                'icon'     => '🚀',
                'desc'     => 'WordPress core releases, PHP/Node/Python updates, browser security patches, and DevOps tools.',
                'keywords' => array( 'wordpress', 'php', 'python', 'node', 'linux', 'kernel', 'chrome', 'firefox', 'vscode', 'docker', 'release' ),
            ),
        );
    }

    /**
     * Authoritative Device & Hardware Categories (`device_category`).
     *
     * @return array<string,array{name:string,icon:string,desc:string,keywords:array<int,string>}>
     */
    public static function get_device_category_definitions(): array {
        return array(
            'smartphones' => array(
                'name'     => 'Smartphones BD',
                'icon'     => '📱',
                'desc'     => 'Official & unofficial smartphone prices in Bangladesh, camera tests, and gaming reviews.',
                'keywords' => array( 'phone', 'smartphone', 'samsung', 'xiaomi', 'redmi', 'realme', 'vivo', 'oppo', 'iphone', 'pixel', 'poco', 'tecno', 'infinix', '5g' ),
            ),
            'laptops' => array(
                'name'     => 'Laptops & Ultrabooks',
                'icon'     => '💻',
                'desc'     => 'Programming laptops, student notebooks, MacBooks, and gaming laptop benchmarks in BD.',
                'keywords' => array( 'laptop', 'macbook', 'thinkpad', 'asus', 'lenovo', 'hp', 'dell', 'msi', 'acer', 'ultrabook', 'notebook' ),
            ),
            'routers-networking' => array(
                'name'     => 'Routers & Networking Gear',
                'icon'     => '📡',
                'desc'     => 'Wi-Fi 6/7 routers, MikroTik, TP-Link, ONUs, and fiber networking hardware guides.',
                'keywords' => array( 'router', 'wifi', 'wi-fi', 'mikrotik', 'tp-link', 'asus', 'mesh', 'onu', 'switch', 'modem', 'networking' ),
            ),
            'accessories-audio' => array(
                'name'     => 'Audio & Smart Accessories',
                'icon'     => '🎧',
                'desc'     => 'TWS earbuds, mechanical keyboards, smartwatches, SSDs, and power banks.',
                'keywords' => array( 'earbud', 'tws', 'headphone', 'watch', 'smartwatch', 'keyboard', 'mouse', 'ssd', 'power bank', 'charger', 'microphone' ),
            ),
            'monitors-peripherals' => array(
                'name'     => 'Monitors & Workstation Gear',
                'icon'     => '🖥️',
                'desc'     => 'IPS/OLED coding monitors, webcams, UPS, and ergonomic desk hardware reviews.',
                'keywords' => array( 'monitor', 'display', 'oled', 'ips', '144hz', 'ups', 'webcam', 'gpu', 'graphics card', 'workstation' ),
            ),
        );
    }

    /**
     * Difficulty taxonomy definitions (`hs_difficulty`).
     *
     * @return array<string,array{name:string,desc:string,keywords:array<int,string>}>
     */
    public static function get_difficulty_definitions(): array {
        return array(
            'beginner' => array(
                'name'     => 'Beginner',
                'desc'     => 'Foundational concepts and guided step-by-step walkthroughs.',
                'keywords' => array( 'beginner', 'basic', 'intro', 'getting started', 'fundamental', '101', 'প্রাথমিক', 'শুরু' ),
            ),
            'intermediate' => array(
                'name'     => 'Intermediate',
                'desc'     => 'Production patterns, practical debugging, and hands-on configuration.',
                'keywords' => array( 'intermediate', 'practical', 'setup', 'configure', 'workflow', 'checklist', 'audit' ),
            ),
            'advanced' => array(
                'name'     => 'Advanced',
                'desc'     => 'Deep kernel, architecture, exploit defense, and enterprise hardening.',
                'keywords' => array( 'advanced', 'deep dive', 'enterprise', 'architecture', 'kernel', 'zero-day', 'forensic', 'reverse', 'exploit' ),
            ),
        );
    }

    /**
     * Security Domain taxonomy definitions (`hs_security_domain`).
     *
     * @return array<string,array{name:string,desc:string,keywords:array<int,string>}>
     */
    public static function get_security_domain_definitions(): array {
        return array(
            'appsec-owasp' => array(
                'name'     => 'AppSec & OWASP',
                'desc'     => 'XSS, SQLi, CSRF, SSRF, CSP, and secure coding standards.',
                'keywords' => array( 'xss', 'sqli', 'sql injection', 'csrf', 'ssrf', 'owasp', 'csp', 'jwt', 'auth', 'wordpress' ),
            ),
            'network-defense' => array(
                'name'     => 'Network & Firewall Defense',
                'desc'     => 'TCP/IP inspection, Wireshark, nftables, DNSSEC, VPN, and intrusion prevention.',
                'keywords' => array( 'firewall', 'nftables', 'ufw', 'wireshark', 'dns', 'tls', 'ssl', 'vpn', 'port', 'ssh', 'network' ),
            ),
            'blue-team-soc' => array(
                'name'     => 'Blue Team & Incident Response',
                'desc'     => 'SIEM telemetry, log forensics, malware triage, and threat hunting.',
                'keywords' => array( 'siem', 'wazuh', 'log', 'forensic', 'soc', 'incident', 'ransomware', 'malware', 'triage', 'hardening' ),
            ),
            'privacy-opsec' => array(
                'name'     => 'Privacy, Crypto & OPSEC',
                'desc'     => 'End-to-end encryption, MFA/passkeys, browser isolation, and credential hygiene.',
                'keywords' => array( 'encrypt', 'aes', 'sha', 'password', 'passkey', '2fa', 'mfa', 'privacy', 'opsec', 'pgp', 'zero trust' ),
            ),
        );
    }

    /**
     * Community Forum Category definitions (`hs_forum_category`).
     *
     * @return array<string,array{name:string,icon:string,desc:string,keywords:array<int,string>}>
     */
    public static function get_forum_category_definitions(): array {
        return array(
            'cybersecurity-help' => array(
                'name'     => 'Cybersecurity Help',
                'icon'     => '🛡️',
                'desc'     => 'Help with OWASP vulnerabilities, hardening, malware cleanup, and security headers.',
                'keywords' => array( 'security', 'xss', 'sqli', 'hack', 'cve', 'malware', 'firewall', 'ssl', 'csp' ),
            ),
            'web-wordpress-qa' => array(
                'name'     => 'Web & WordPress Q&A',
                'icon'     => '⚡',
                'desc'     => 'WordPress errors, PHP debugging, REST APIs, database queries, and Core Web Vitals.',
                'keywords' => array( 'wordpress', 'php', 'html', 'css', 'javascript', 'react', 'plugin', 'theme', 'mysql', 'nginx' ),
            ),
            'linux-devops-qa' => array(
                'name'     => 'Linux & DevOps Q&A',
                'icon'     => '🐧',
                'desc'     => 'Ubuntu, Docker, SSH permissions, systemd services, and server configuration.',
                'keywords' => array( 'linux', 'ubuntu', 'docker', 'ssh', 'bash', 'nginx', 'apache', 'systemd', 'vps' ),
            ),
            'ctf-labs-help' => array(
                'name'     => 'CTF & Lab Walkthroughs',
                'icon'     => '🚩',
                'desc'     => 'Ethical CTF challenges, lab methodologies, and defensive analysis hints.',
                'keywords' => array( 'ctf', 'lab', 'challenge', 'flag', 'wireshark', 'burp', 'nmap' ),
            ),
            'tools-career-qa' => array(
                'name'     => 'Tools & Tech Career',
                'icon'     => '🎯',
                'desc'     => 'Career roadmaps, freelancing guidance, device recommendations, and tool troubleshooting.',
                'keywords' => array( 'career', 'job', 'freelanc', 'laptop', 'phone', 'tool', 'roadmap', 'price' ),
            ),
        );
    }

    /**
     * Authoritative Working Tool Categories (`hs_tool_type`).
     *
     * @return array<string,array{name:string,icon:string,desc:string}>
     */
    public static function get_tool_category_definitions(): array {
        return array(
            'security-crypto' => array(
                'name' => 'Security & Crypto',
                'icon' => '🔐',
                'desc' => 'Password entropy, HMAC/SHA hashing, JWT inspection, CSP builders, and security header labs.',
            ),
            'web-json' => array(
                'name' => 'Web & JSON Lab',
                'icon' => '🧩',
                'desc' => 'JSON/XML/YAML formatters, diff checkers, CSS/RGB generators, Regex testers, and HTML sanitizers.',
            ),
            'encoding-data' => array(
                'name' => 'Encoders & Parsers',
                'icon' => '🔄',
                'desc' => 'Base64, URL, Hex, Binary, Unicode, Timestamp, and CSV/JSON deterministic converters.',
            ),
            'network-dns' => array(
                'name' => 'Network & IP',
                'icon' => '📡',
                'desc' => 'IPv4/CIDR subnet calculators, DNS lookup syntax, port reference, and latency analyzers.',
            ),
            'text-docs' => array(
                'name' => 'Text & Docs',
                'icon' => '📝',
                'desc' => 'In-browser TXT file maker, word & character counter, case converter, line diff, and Markdown tools.',
            ),
            'generators-utils' => array(
                'name' => 'Generators & Utils',
                'icon' => '⚡',
                'desc' => 'UUID v4, CSPRNG passwords, contrast checkers, Unix timestamps, Regex testers, and SEO builders.',
            ),
        );
    }

    /**
     * Authoritative Academy Faculties (`hs_faculty`).
     *
     * @return array<string,array{name:string,icon:string,desc:string}>
     */
    public static function get_faculty_definitions(): array {
        return array(
            'cyber-defense' => array(
                'name' => 'Cyber Defense & Ethical Hacking',
                'icon' => '🛡️',
                'desc' => 'Network defense, OWASP Top 10, defensive hardening, SIEM, and ethical security testing.',
            ),
            'fullstack-wordpress' => array(
                'name' => 'WordPress & Full-Stack Engineering',
                'icon' => '⚙️',
                'desc' => 'Secure WordPress plugin/theme architecture, PHP 8.2+, REST APIs, and modern JS.',
            ),
            'python-automation' => array(
                'name' => 'Python, Linux & DevSecOps',
                'icon' => '🐍',
                'desc' => 'Linux server hardening, Bash scripting, Python security tools, Docker, and CI/CD.',
            ),
            'ai-systems' => array(
                'name' => 'Applied AI & Prompt Security',
                'icon' => '🧠',
                'desc' => 'Building reliable AI workflows, LLM safety, structured extraction, and local automation.',
            ),
        );
    }

    /**
     * Seed core taxonomy terms idempotently so category links never 404.
     */
    public static function ensure_default_taxonomy_terms(): void {
        if ( get_option( self::SEED_VERSION_OPTION ) === self::SEED_VERSION ) {
            return;
        }

        if ( taxonomy_exists( 'category' ) ) {
            foreach ( self::get_pillar_definitions() as $slug => $cfg ) {
                if ( ! term_exists( $slug, 'category' ) ) {
                    wp_insert_term( $cfg['name'], 'category', array(
                        'slug'        => $slug,
                        'description' => $cfg['desc'],
                    ) );
                }
            }
        }

        if ( taxonomy_exists( 'hs_tool_type' ) ) {
            foreach ( self::get_tool_category_definitions() as $slug => $cfg ) {
                if ( ! term_exists( $slug, 'hs_tool_type' ) ) {
                    wp_insert_term( $cfg['name'], 'hs_tool_type', array(
                        'slug'        => $slug,
                        'description' => $cfg['desc'],
                    ) );
                }
            }
        }

        if ( taxonomy_exists( 'hs_faculty' ) ) {
            foreach ( self::get_faculty_definitions() as $slug => $cfg ) {
                if ( ! term_exists( $slug, 'hs_faculty' ) ) {
                    wp_insert_term( $cfg['name'], 'hs_faculty', array(
                        'slug'        => $slug,
                        'description' => $cfg['desc'],
                    ) );
                }
            }
        }

        $extra_seed_maps = array(
            'news_category'      => self::get_news_category_definitions(),
            'device_category'    => self::get_device_category_definitions(),
            'hs_difficulty'      => self::get_difficulty_definitions(),
            'hs_security_domain' => self::get_security_domain_definitions(),
            'hs_forum_category'  => self::get_forum_category_definitions(),
        );
        foreach ( $extra_seed_maps as $tax => $defs ) {
            if ( ! taxonomy_exists( $tax ) ) {
                continue;
            }
            foreach ( $defs as $slug => $cfg ) {
                if ( ! term_exists( $slug, $tax ) ) {
                    wp_insert_term( $cfg['name'], $tax, array(
                        'slug'        => $slug,
                        'description' => $cfg['desc'] ?? '',
                    ) );
                }
            }
        }

        update_option( self::SEED_VERSION_OPTION, self::SEED_VERSION, false );
    }

    /**
     * Hide `Uncategorized` from public frontend term queries unless explicitly requested in admin.
     * Guarded against re-entrancy because get_term_by() invokes WP_Term_Query -> get_terms_args.
     */
    public static function filter_frontend_category_lists( mixed $args, mixed $taxonomies = array() ): array {
        static $in_filter       = false;
        static $cached_uncat_id = null;

        if ( ! is_array( $args ) ) {
            return array();
        }
        if ( $in_filter || is_admin() || ! is_array( $taxonomies ) || ! in_array( 'category', $taxonomies, true ) ) {
            return $args;
        }
        if ( ! empty( $args['slug'] ) || ! empty( $args['include'] ) || ! empty( $args['name'] ) ) {
            return $args;
        }

        if ( null === $cached_uncat_id ) {
            $in_filter = true;
            try {
                $uncat           = get_term_by( 'slug', 'uncategorized', 'category' );
                $cached_uncat_id = ( $uncat instanceof WP_Term ) ? (int) $uncat->term_id : 0;
            } finally {
                $in_filter = false;
            }
        }

        if ( $cached_uncat_id > 0 ) {
            $excluded        = isset( $args['exclude'] ) ? wp_parse_id_list( $args['exclude'] ) : array();
            $excluded[]      = $cached_uncat_id;
            $args['exclude'] = array_values( array_unique( $excluded ) );
        }
        return $args;
    }

    /**
     * Return live DB-backed Pillar Categories for Homepage / Categories Directory / Filter Tabs.
     *
     * @return array<int,array{term_id:int,slug:string,name:string,icon:string,desc:string,count:int,url:string}>
     */
    public static function get_pillar_categories( bool $only_non_empty = false ): array {
        $defs  = self::get_pillar_definitions();
        $terms = get_terms( array(
            'taxonomy'   => 'category',
            'hide_empty' => $only_non_empty,
            'orderby'    => 'count',
            'order'      => 'DESC',
        ) );

        $items = array();
        if ( is_array( $terms ) ) {
            foreach ( $terms as $term ) {
                if ( ! ( $term instanceof WP_Term ) || 'uncategorized' === $term->slug ) {
                    continue;
                }
                $def  = $defs[ $term->slug ] ?? null;
                $link = get_term_link( $term );
                if ( is_wp_error( $link ) ) {
                    continue;
                }
                $items[] = array(
                    'term_id' => (int) $term->term_id,
                    'slug'    => $term->slug,
                    'name'    => $term->name,
                    'icon'    => $def['icon'] ?? '📁',
                    'desc'    => '' !== trim( $term->description ) ? $term->description : ( $def['desc'] ?? 'Explore tutorials, security guides, and practical resources.' ),
                    'count'   => (int) $term->count,
                    'url'     => (string) $link,
                );
            }
        }

        // Guarantee pillars appear even before first DB seed completes
        if ( empty( $items ) ) {
            foreach ( $defs as $slug => $def ) {
                $items[] = array(
                    'term_id' => 0,
                    'slug'    => $slug,
                    'name'    => $def['name'],
                    'icon'    => $def['icon'],
                    'desc'    => $def['desc'],
                    'count'   => 0,
                    'url'     => home_url( '/category/' . $slug . '/' ),
                );
            }
        }

        return $items;
    }

    /**
     * Auto-classify posts stuck in `Uncategorized` into real Pillar Categories by keyword heuristics.
     * Used cleanly by Admin Taxonomy Governance Studio.
     */
    public static function auto_classify_uncategorized_posts( int $limit = 150 ): array {
        self::ensure_default_taxonomy_terms();
        $uncat = get_category_by_slug( 'uncategorized' );
        if ( ! ( $uncat instanceof WP_Term ) ) {
            return array( 'processed' => 0, 'reassigned' => 0 );
        }

        $post_ids = get_posts( array(
            'post_type'      => array( 'post', 'tutorials' ),
            'post_status'    => array( 'publish', 'draft', 'pending' ),
            'posts_per_page' => max( 1, min( 300, $limit ) ),
            'fields'         => 'ids',
            'category__in'   => array( (int) $uncat->term_id ),
        ) );

        $defs       = self::get_pillar_definitions();
        $reassigned = 0;

        foreach ( $post_ids as $pid ) {
            $post = get_post( (int) $pid );
            if ( ! $post ) {
                continue;
            }
            $haystack    = strtolower( $post->post_title . ' ' . wp_strip_all_tags( (string) $post->post_content ) );
            $best_slug   = 'tutorials';
            $best_score  = 0;

            foreach ( $defs as $slug => $cfg ) {
                if ( 'notice' === $slug ) {
                    continue;
                }
                $score = 0;
                foreach ( $cfg['keywords'] as $kw ) {
                    if ( str_contains( $haystack, $kw ) ) {
                        $score++;
                    }
                }
                if ( $score > $best_score ) {
                    $best_score = $score;
                    $best_slug  = $slug;
                }
            }

            $target_term = get_category_by_slug( $best_slug );
            if ( $target_term instanceof WP_Term ) {
                wp_set_post_categories( (int) $pid, array( (int) $target_term->term_id ), false );
                $reassigned++;
            }
        }

        return array(
            'processed'  => count( $post_ids ),
            'reassigned' => $reassigned,
        );
    }

    /**
     * Auto-assign a clean Pillar category to a newly created post or autopilot article.
     */
    public static function auto_categorize_post( int $post_id, string $hint_slug = '' ): void {
        if ( $post_id <= 0 ) {
            return;
        }
        self::ensure_default_taxonomy_terms();
        $defs = self::get_pillar_definitions();

        if ( '' !== $hint_slug ) {
            $hint_clean = sanitize_title( $hint_slug );
            foreach ( $defs as $slug => $cfg ) {
                if ( str_contains( $hint_clean, $slug ) || str_contains( $slug, $hint_clean ) ) {
                    $term = get_category_by_slug( $slug );
                    if ( $term instanceof WP_Term ) {
                        wp_set_post_categories( $post_id, array( (int) $term->term_id ), false );
                        return;
                    }
                }
            }
        }

        $post = get_post( $post_id );
        if ( ! $post ) {
            return;
        }

        $haystack   = strtolower( $post->post_title . ' ' . wp_strip_all_tags( (string) $post->post_content ) );
        $best_slug  = 'tutorials';
        $best_score = 0;

        foreach ( $defs as $slug => $cfg ) {
            if ( 'notice' === $slug ) {
                continue;
            }
            $score = 0;
            foreach ( $cfg['keywords'] as $kw ) {
                if ( str_contains( $haystack, $kw ) ) {
                    $score++;
                }
            }
            if ( $score > $best_score ) {
                $best_score = $score;
                $best_slug  = $slug;
            }
        }

        $target_term = get_category_by_slug( $best_slug );
        if ( $target_term instanceof WP_Term ) {
            wp_set_post_categories( $post_id, array( (int) $target_term->term_id ), false );
        }
    }

    /**
     * Match best term slug from a definition array by haystack + optional hint.
     *
     * @param array<string,array<string,mixed>> $defs
     */
    private static function match_definition_slug( array $defs, string $haystack, string $hint = '', string $fallback = '' ): string {
        if ( '' !== $hint ) {
            $hint_clean = sanitize_title( $hint );
            foreach ( $defs as $slug => $cfg ) {
                if ( str_contains( $hint_clean, $slug ) || str_contains( $slug, $hint_clean ) ) {
                    return $slug;
                }
            }
        }
        $best_slug  = $fallback ?: (string) array_key_first( $defs );
        $best_score = 0;
        foreach ( $defs as $slug => $cfg ) {
            $score = 0;
            foreach ( (array) ( $cfg['keywords'] ?? array() ) as $kw ) {
                if ( '' !== $kw && str_contains( $haystack, strtolower( (string) $kw ) ) ) {
                    $score++;
                }
            }
            if ( $score > $best_score ) {
                $best_score = $score;
                $best_slug  = $slug;
            }
        }
        return $best_slug;
    }

    /**
     * Assign the full multi-taxonomy matrix (`category`, `news_category`, `device_category`,
     * `hs_difficulty`, `hs_language`, `hs_security_domain`, `hs_forum_category`) cleanly per CPT.
     *
     * @param array<string,mixed> $meta
     */
    public static function auto_assign_full_taxonomy_matrix( int $post_id, string $hint_slug = '', array $meta = array() ): void {
        if ( $post_id <= 0 ) {
            return;
        }
        self::ensure_default_taxonomy_terms();
        $post = get_post( $post_id );
        if ( ! $post ) {
            return;
        }

        $pt       = (string) $post->post_type;
        $haystack = strtolower( $post->post_title . ' ' . wp_strip_all_tags( (string) $post->post_content ) );

        // 1. Primary Pillar Category where supported
        if ( is_object_in_taxonomy( $pt, 'category' ) ) {
            self::auto_categorize_post( $post_id, $hint_slug );
        }

        // 2. Tech News sub-taxonomy
        if ( 'tech_news' === $pt && taxonomy_exists( 'news_category' ) ) {
            $news_slug = self::match_definition_slug( self::get_news_category_definitions(), $haystack, (string) ( $meta['news_category'] ?? $hint_slug ), 'software-updates' );
            wp_set_object_terms( $post_id, array( $news_slug ), 'news_category', false );
        }

        // 3. Device Category for device_review / device_price
        if ( in_array( $pt, array( 'device_review', 'device_price' ), true ) && taxonomy_exists( 'device_category' ) ) {
            $dev_slug = self::match_definition_slug( self::get_device_category_definitions(), $haystack, (string) ( $meta['device_category'] ?? $hint_slug ), 'smartphones' );
            wp_set_object_terms( $post_id, array( $dev_slug ), 'device_category', false );
        }

        // 4. Difficulty level
        if ( is_object_in_taxonomy( $pt, 'hs_difficulty' ) && taxonomy_exists( 'hs_difficulty' ) ) {
            $diff_slug = self::match_definition_slug( self::get_difficulty_definitions(), $haystack, (string) ( $meta['difficulty'] ?? '' ), 'intermediate' );
            wp_set_object_terms( $post_id, array( $diff_slug ), 'hs_difficulty', false );
        }

        // 5. Security Domain
        if ( is_object_in_taxonomy( $pt, 'hs_security_domain' ) && taxonomy_exists( 'hs_security_domain' ) ) {
            $sec_slug = self::match_definition_slug( self::get_security_domain_definitions(), $haystack, '', 'appsec-owasp' );
            wp_set_object_terms( $post_id, array( $sec_slug ), 'hs_security_domain', false );
        }

        // 6. Programming / Script Language detection
        if ( is_object_in_taxonomy( $pt, 'hs_language' ) && taxonomy_exists( 'hs_language' ) ) {
            $langs = array();
            $lang_map = array(
                'Python'     => array( 'python', 'pip ', 'pytest', 'fastapi', 'django' ),
                'PHP'        => array( 'php', 'wordpress', 'wp_', 'laravel', 'composer' ),
                'JavaScript' => array( 'javascript', 'node.js', 'nodejs', 'npm ', 'react', 'next.js' ),
                'TypeScript' => array( 'typescript', 'tsconfig', 'tsx' ),
                'Bash'       => array( 'bash', 'shell script', '#!/bin/bash', 'systemctl', 'nftables' ),
                'SQL'        => array( 'mysql', 'postgresql', 'sqlite', 'select ', 'sql ' ),
                'Go'         => array( 'golang', 'go mod', 'go build' ),
            );
            foreach ( $lang_map as $label => $kws ) {
                foreach ( $kws as $kw ) {
                    if ( str_contains( $haystack, $kw ) ) {
                        $langs[] = $label;
                        break;
                    }
                }
            }
            if ( ! empty( $langs ) ) {
                wp_set_object_terms( $post_id, array_slice( $langs, 0, 2 ), 'hs_language', false );
            }
        }

        // 7. Forum Category
        if ( 'hs_question' === $pt && taxonomy_exists( 'hs_forum_category' ) ) {
            $f_slug = self::match_definition_slug( self::get_forum_category_definitions(), $haystack, (string) ( $meta['question_category'] ?? '' ), 'cybersecurity-help' );
            wp_set_object_terms( $post_id, array( $f_slug ), 'hs_forum_category', false );
        }
    }

    /**
     * Full multi-CPT directory groups for `/categories/`.
     *
     * @return array<string,array{title:string,subtitle:string,items:array<int,array<string,mixed>>}>
     */
    public static function get_all_directory_groups(): array {
        $groups = array();

        $groups['pillars'] = array(
            'title'    => 'Knowledge Pillars & Articles',
            'subtitle' => 'Cybersecurity, Web Engineering, AI Automation, Cloud & DevOps, Linux, Hardware, and Mobile Tech.',
            'items'    => self::get_pillar_categories( false ),
        );

        $tool_defs  = self::get_tool_category_definitions();
        $tool_items = array();
        foreach ( $tool_defs as $slug => $def ) {
            $tool_items[] = array(
                'slug'  => $slug,
                'name'  => $def['name'],
                'icon'  => $def['icon'],
                'desc'  => $def['desc'],
                'count' => 0,
                'url'   => home_url( '/tools/category/' . rawurlencode( $slug ) . '/' ),
            );
        }
        $groups['tools'] = array(
            'title'    => 'Interactive Tool Suites',
            'subtitle' => '100% browser-executed security, encoding, networking, and developer utilities.',
            'items'    => $tool_items,
        );

        $fac_defs  = self::get_faculty_definitions();
        $fac_items = array();
        foreach ( $fac_defs as $slug => $def ) {
            $term = get_term_by( 'slug', $slug, 'hs_faculty' );
            $fac_items[] = array(
                'slug'  => $slug,
                'name'  => $def['name'],
                'icon'  => $def['icon'],
                'desc'  => $def['desc'],
                'count' => ( $term instanceof WP_Term ) ? (int) $term->count : 0,
                'url'   => home_url( '/courses/faculty/' . rawurlencode( $slug ) . '/' ),
            );
        }
        $groups['academy'] = array(
            'title'    => 'Cyber Academy Faculties',
            'subtitle' => 'Structured video + markdown curricula, per-course quizzes, and verified certificates.',
            'items'    => $fac_items,
        );

        $news_items = array();
        foreach ( self::get_news_category_definitions() as $slug => $def ) {
            $term = get_term_by( 'slug', $slug, 'news_category' );
            $link = ( $term instanceof WP_Term ) ? get_term_link( $term ) : home_url( '/news-category/' . rawurlencode( $slug ) . '/' );
            $news_items[] = array(
                'slug'  => $slug,
                'name'  => $def['name'],
                'icon'  => $def['icon'],
                'desc'  => $def['desc'],
                'count' => ( $term instanceof WP_Term ) ? (int) $term->count : 0,
                'url'   => is_string( $link ) ? $link : home_url( '/tech-news/' ),
            );
        }
        $groups['news'] = array(
            'title'    => 'Tech News Desks',
            'subtitle' => 'Breaking CVE advisories, AI releases, Bangladesh telecom updates, and gadget launches.',
            'items'    => $news_items,
        );

        $dev_items = array();
        foreach ( self::get_device_category_definitions() as $slug => $def ) {
            $term = get_term_by( 'slug', $slug, 'device_category' );
            $link = ( $term instanceof WP_Term ) ? get_term_link( $term ) : home_url( '/device-category/' . rawurlencode( $slug ) . '/' );
            $dev_items[] = array(
                'slug'  => $slug,
                'name'  => $def['name'],
                'icon'  => $def['icon'],
                'desc'  => $def['desc'],
                'count' => ( $term instanceof WP_Term ) ? (int) $term->count : 0,
                'url'   => is_string( $link ) ? $link : home_url( '/device-prices/' ),
            );
        }
        $groups['devices'] = array(
            'title'    => 'Devices & BD Price Hubs',
            'subtitle' => 'Smartphones, coding laptops, routers, monitors, and workstation hardware guides.',
            'items'    => $dev_items,
        );

        return $groups;
    }
}
