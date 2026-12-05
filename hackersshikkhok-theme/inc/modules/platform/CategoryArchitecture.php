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
    public const SEED_VERSION        = '2.1.0';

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
            'notice' => array(
                'name'     => 'Platform Notices',
                'icon'     => '📢',
                'desc'     => 'Official HackersShikkhok announcements, system releases, and community updates.',
                'keywords' => array( 'notice', 'announcement', 'update', 'release', 'changelog' ),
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
     * Full multi-CPT directory groups for `/categories/`.
     *
     * @return array<string,array{title:string,subtitle:string,items:array<int,array<string,mixed>>}>
     */
    public static function get_all_directory_groups(): array {
        $groups = array();

        $groups['pillars'] = array(
            'title'    => 'Knowledge Pillars & Articles',
            'subtitle' => 'Core cybersecurity, web engineering, AI automation, Linux, and coding categories.',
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
                'url'   => home_url( '/tools/?cat=' . rawurlencode( $slug ) ),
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
                'url'   => home_url( '/academy/?faculty=' . rawurlencode( $slug ) ),
            );
        }
        $groups['academy'] = array(
            'title'    => 'Cyber Academy Faculties',
            'subtitle' => 'Structured video + markdown curricula, per-course quizzes, and verified certificates.',
            'items'    => $fac_items,
        );

        return $groups;
    }
}
