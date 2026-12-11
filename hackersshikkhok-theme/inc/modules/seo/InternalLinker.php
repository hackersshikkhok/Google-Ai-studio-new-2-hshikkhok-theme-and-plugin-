<?php
/**
 * InternalLinker - Semantic & Keyword Internal Link Engine for Google SEO & AdSense
 *
 * Automatically connects newly generated or existing articles with:
 * - Related published posts / device reviews / device prices
 * - Matching interactive browser tools from UniversalToolRegistry (/tools/{slug}/)
 * - Matching Academy Courses (/courses/{slug}/)
 * Zero frontend performance overhead: links are injected at generation/save time, not per page view.
 */

declare(strict_types=1);

namespace HackersShikkhok\Theme\Modules\SEO;

use HackersShikkhok\Theme\Modules\AI\ApiRotationManager;
use HackersShikkhok\Theme\Modules\Tools\UniversalToolRegistry;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class InternalLinker {

    private const OPTION_EMBED_CACHE = 'hs_seo_embedding_index_v1';

    public static function register(): void {
        add_action( 'admin_post_hs_scan_orphan_links', array( self::class, 'handle_admin_orphan_scan' ) );
    }

    /**
     * Enrich HTML content with 2-4 contextual internal links (Articles + Tools + Courses) before publishing.
     *
     * @return array{html:string,links_added:int,matched_urls:array<int,string>}
     */
    public static function inject_contextual_links( string $html, string $title, int $exclude_post_id = 0, string $topic_hint = '' ): array {
        $matches = self::find_relevant_targets( $title . ' ' . $topic_hint . ' ' . wp_strip_all_tags( substr( $html, 0, 1200 ) ), $exclude_post_id, 4 );
        if ( empty( $matches ) ) {
            return array( 'html' => $html, 'links_added' => 0, 'matched_urls' => array() );
        }

        $links_added  = 0;
        $matched_urls = array();
        $list_items   = '';

        foreach ( $matches as $item ) {
            $url   = esc_url( $item['url'] );
            $label = esc_html( $item['title'] );
            $badge = esc_html( $item['badge'] );
            if ( str_contains( $html, $url ) ) {
                continue;
            }
            $matched_urls[] = $url;
            $links_added++;
            $list_items .= sprintf(
                '<li><span class="hs-art-link-tag">%s</span> <a href="%s">%s</a></li>',
                $badge,
                $url,
                $label
            );
        }

        if ( 0 === $links_added ) {
            return array( 'html' => $html, 'links_added' => 0, 'matched_urls' => array() );
        }

        $related_block = sprintf(
            '<aside class="hs-art-related-box" aria-label="Recommended Reading and Tools">' .
            '<div class="hs-art-related-head">🔗 Related Guides &amp; Interactive Tools</div>' .
            '<ul class="hs-art-related-list">%s</ul></aside>',
            $list_items
        );

        // Insert cleanly before the FAQ section or at ~65% of the article (before final H2)
        if ( str_contains( $html, 'class="hs-art-faq"' ) ) {
            $html = (string) preg_replace( '/(<section[^>]*class="[^"]*hs-art-faq[^"]*"[^>]*>)/i', $related_block . "\n$1", $html, 1 );
        } else {
            $h2_positions = array();
            if ( preg_match_all( '/<h2[\s>]/i', $html, $m, PREG_OFFSET_CAPTURE ) && count( $m[0] ) >= 3 ) {
                $target_idx = (int) floor( count( $m[0] ) * 0.65 );
                $pos        = (int) $m[0][ $target_idx ][1];
                $html       = substr( $html, 0, $pos ) . $related_block . "\n" . substr( $html, $pos );
            } else {
                $html .= "\n" . $related_block;
            }
        }

        return array(
            'html'         => $html,
            'links_added'  => $links_added,
            'matched_urls' => $matched_urls,
        );
    }

    /**
     * Find top matching internal targets (Posts + CPTs + Browser Tools) using token & embedding similarity.
     */
    public static function find_relevant_targets( string $query_text, int $exclude_post_id = 0, int $limit = 4 ): array {
        $tokens = self::extract_keywords( $query_text );
        $scored = array();

        $candidates = get_posts( array(
            'post_type'      => array( 'post', 'tutorials', 'cyber', 'device_review', 'device_price', 'tech_news', 'hs_course' ),
            'post_status'    => 'publish',
            'posts_per_page' => 60,
            'orderby'        => 'date',
            'order'          => 'DESC',
            'post__not_in'   => $exclude_post_id > 0 ? array( $exclude_post_id ) : array(),
        ) );

        foreach ( $candidates as $p ) {
            $p_text = strtolower( $p->post_title . ' ' . $p->post_name );
            $score  = 0;
            foreach ( $tokens as $tok ) {
                if ( str_contains( $p_text, $tok ) ) {
                    $score += 3;
                }
            }
            if ( $score > 0 ) {
                $type_map = array(
                    'device_review' => 'Review',
                    'device_price'  => 'Price',
                    'tech_news'     => 'News',
                    'hs_course'     => 'Course',
                    'cyber'         => 'Security',
                    'tutorials'     => 'Tutorial',
                    'post'          => 'Guide',
                );
                $scored[] = array(
                    'score' => $score,
                    'url'   => (string) get_permalink( $p->ID ),
                    'title' => (string) $p->post_title,
                    'badge' => $type_map[ $p->post_type ] ?? 'Guide',
                );
            }
        }

        // Match top 1-2 working interactive tools from UniversalToolRegistry (boosts dwell time & AdSense utility)
        if ( class_exists( UniversalToolRegistry::class ) ) {
            $tools = UniversalToolRegistry::get_verified_tools();
            $tool_hits = 0;
            foreach ( $tools as $tool ) {
                if ( empty( $tool['slug'] ) || empty( $tool['name'] ) ) {
                    continue;
                }
                $t_hay = strtolower( (string) $tool['name'] . ' ' . (string) ( $tool['category'] ?? '' ) . ' ' . (string) ( $tool['description'] ?? '' ) );
                $score = 0;
                foreach ( $tokens as $tok ) {
                    if ( str_contains( $t_hay, $tok ) ) {
                        $score += 2;
                    }
                }
                if ( $score >= 4 ) {
                    $scored[] = array(
                        'score' => $score + 1,
                        'url'   => home_url( '/tools/' . rawurlencode( (string) $tool['slug'] ) . '/' ),
                        'title' => (string) $tool['name'] . ' (Free Online Tool)',
                        'badge' => 'Tool',
                    );
                    $tool_hits++;
                    if ( $tool_hits >= 2 ) {
                        break;
                    }
                }
            }
        }

        usort( $scored, static fn( array $a, array $b ): int => $b['score'] <=> $a['score'] );
        return array_slice( $scored, 0, max( 1, $limit ) );
    }

    /**
     * Semantic Similarity Duplicate Guard using fast local UTF-8 token check + capped Gemini Embedding.
     * Returns highest cosine/lexical similarity (0.0 to 1.0) against recent post titles.
     */
    public static function compute_semantic_similarity( string $new_title, array $existing_titles ): float {
        if ( empty( $existing_titles ) ) {
            return 0.0;
        }

        // 1. Instant 0ms local lexical / Jaccard similarity check before spending any API quota
        $max_local = 0.0;
        foreach ( array_slice( $existing_titles, 0, 15 ) as $old_title ) {
            $lsim = self::local_title_similarity( $new_title, (string) $old_title );
            if ( $lsim > $max_local ) {
                $max_local = $lsim;
            }
        }
        if ( $max_local >= 0.72 ) {
            return 0.90;
        }

        // 2. Semantic embedding comparison (cap uncached network fetches to max 2 per cycle to protect RPM & TTFB)
        $api_fetches = 0;
        $vec_new     = self::get_cached_embedding( $new_title, $api_fetches, 1 );
        if ( empty( $vec_new ) ) {
            return $max_local;
        }

        $max_sim = $max_local;
        foreach ( array_slice( $existing_titles, 0, 12 ) as $old_title ) {
            $vec_old = self::get_cached_embedding( (string) $old_title, $api_fetches, 2 );
            if ( empty( $vec_old ) ) {
                continue;
            }
            $sim = self::cosine_similarity( $vec_new, $vec_old );
            if ( $sim > $max_sim ) {
                $max_sim = $sim;
            }
        }
        return $max_sim;
    }

    private static function local_title_similarity( string $a, string $b ): float {
        $ta = self::extract_keywords( $a );
        $tb = self::extract_keywords( $b );
        if ( empty( $ta ) || empty( $tb ) ) {
            return 0.0;
        }
        $inter = count( array_intersect( $ta, $tb ) );
        $union = count( array_unique( array_merge( $ta, $tb ) ) );
        return $union > 0 ? ( $inter / $union ) : 0.0;
    }

    private static function get_cached_embedding( string $text, int &$api_fetches = 0, int $max_fetches = 2 ): array {
        $hash  = md5( strtolower( trim( $text ) ) );
        $cache = get_option( self::OPTION_EMBED_CACHE, array() );
        if ( is_array( $cache ) && isset( $cache[ $hash ] ) && is_array( $cache[ $hash ] ) ) {
            return $cache[ $hash ];
        }

        if ( $api_fetches >= $max_fetches ) {
            return array();
        }
        $api_fetches++;

        $res = ApiRotationManager::execute_with_failover( $text, array(
            'task'                 => 'embedding',
            'allow_local_fallback' => false,
        ) );

        if ( ! empty( $res['success'] ) && ! empty( $res['vector'] ) && is_array( $res['vector'] ) ) {
            if ( ! is_array( $cache ) ) {
                $cache = array();
            }
            // Cap cache at 150 vectors to keep DB tiny
            if ( count( $cache ) >= 150 ) {
                $cache = array_slice( $cache, -120, 120, true );
            }
            $cache[ $hash ] = $res['vector'];
            update_option( self::OPTION_EMBED_CACHE, $cache, false );
            return $res['vector'];
        }

        return array();
    }

    private static function cosine_similarity( array $a, array $b ): float {
        $len = min( count( $a ), count( $b ) );
        if ( 0 === $len ) {
            return 0.0;
        }
        $dot = 0.0;
        $na  = 0.0;
        $nb  = 0.0;
        for ( $i = 0; $i < $len; $i++ ) {
            $va = (float) $a[ $i ];
            $vb = (float) $b[ $i ];
            $dot += $va * $vb;
            $na  += $va * $va;
            $nb  += $vb * $vb;
        }
        if ( $na <= 0.0 || $nb <= 0.0 ) {
            return 0.0;
        }
        return $dot / ( sqrt( $na ) * sqrt( $nb ) );
    }

    private static function extract_keywords( string $text ): array {
        $clean = strtolower( wp_strip_all_tags( $text ) );
        $words = preg_split( '/[\s,;:.!?()\[\]"\'\/]+/u', $clean ) ?: array();
        $stop  = array( 'the', 'and', 'for', 'with', 'that', 'this', 'from', 'your', 'into', 'what', 'when', 'how', 'guide', 'best', '2025', '2026', 'complete', 'review', 'price', 'bangladesh' );
        $freq  = array();
        foreach ( $words as $w ) {
            if ( mb_strlen( $w, 'UTF-8' ) < 4 || in_array( $w, $stop, true ) ) {
                continue;
            }
            $freq[ $w ] = ( $freq[ $w ] ?? 0 ) + 1;
        }
        arsort( $freq );
        return array_slice( array_keys( $freq ), 0, 12 );
    }

    public static function get_orphan_audit_stats(): array {
        global $wpdb;
        $total_pub = (int) $wpdb->get_var( "SELECT COUNT(ID) FROM {$wpdb->posts} WHERE post_type = 'post' AND post_status = 'publish'" );
        $no_links  = (int) $wpdb->get_var(
            "SELECT COUNT(ID) FROM {$wpdb->posts}
             WHERE post_type = 'post' AND post_status = 'publish'
             AND post_content NOT LIKE '%href=\"%'"
        );
        return array(
            'published_posts' => $total_pub,
            'posts_no_links'  => $no_links,
        );
    }

    public static function handle_admin_orphan_scan(): void {
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( 'Unauthorized' );
        }
        check_admin_referer( 'hs_orphan_scan_nonce' );
        wp_safe_redirect( admin_url( 'admin.php?page=hs-autopilot-bots&orphan_scanned=1' ) );
        exit;
    }
}
