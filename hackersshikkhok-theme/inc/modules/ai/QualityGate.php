<?php
/**
 * QualityGate - 100-Point UTF-8 AdSense & Google Search E-E-A-T Content Auditor (v2)
 *
 * Implements:
 * - Intent-aware CPT word budgets (so tech news, cheat sheets, guides & deep labs scale fairly)
 * - WordPress UTF-8 safe word counting across Bengali + English
 * - 5-gram Jaccard corpus overlap check against the last 20 published posts in $wpdb->posts
 * - Expanded BN/EN AI-slop phrase detector & authoritative outbound citation scoring
 * - Zero tolerance for prohibited hacking/piracy/crack terms
 */

declare(strict_types=1);

namespace HackersShikkhok\Theme\Modules\AI;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class QualityGate {

    public const THRESHOLD_PUBLISH = 90;
    public const THRESHOLD_REVIEW  = 75;

    /**
     * Authoritative per-CPT editorial word-count & section budgets.
     *
     * @return array{min:int,max:int,sections:int}
     */
    public static function get_cpt_word_budget( string $post_type ): array {
        return match ( $post_type ) {
            'hs_question'                => array( 'min' => 300,  'max' => 650,  'sections' => 2 ),
            'tech_news'                  => array( 'min' => 600,  'max' => 1000, 'sections' => 4 ),
            'hs_video'                   => array( 'min' => 650,  'max' => 1100, 'sections' => 4 ),
            'device_price'               => array( 'min' => 850,  'max' => 1350, 'sections' => 4 ),
            'hs_resource'                => array( 'min' => 900,  'max' => 1500, 'sections' => 4 ),
            'device_review'              => array( 'min' => 1800, 'max' => 2500, 'sections' => 6 ),
            'projects', 'hs_cyber_lab'   => array( 'min' => 2200, 'max' => 3100, 'sections' => 6 ),
            default                      => array( 'min' => 1500, 'max' => 2300, 'sections' => 5 ),
        };
    }

    /**
     * Determine whether <pre> code snippets / CLI terminal blocks belong in this article's CPT/category/topic.
     */
    public static function is_code_appropriate( string $post_type, string $cat_slug = '', string $title = '' ): bool {
        if ( in_array( $post_type, array( 'device_price', 'device_review' ), true ) ) {
            return false;
        }
        if ( in_array( $post_type, array( 'code', 'projects', 'cyber', 'troubleshooting', 'hs_cyber_lab', 'hs_resource', 'hs_question' ), true ) ) {
            return true;
        }

        $t_lower = mb_strtolower( $title, 'UTF-8' );
        if ( 'tech_news' === $post_type ) {
            return (bool) preg_match( '/\b(cve-\d|wordpress\s+core|php\s+\d|linux\s+kernel|nginx|docker|kubernetes|sdk|zero-day\s+patch)\b/i', $t_lower );
        }

        if ( in_array( $cat_slug, array( 'tech-career', 'mobile-tech-apps', 'hardware-pc-builds' ), true ) ) {
            return false;
        }
        if ( 'software-apps' === $cat_slug ) {
            return (bool) preg_match( '/\b(vs\s*code|settings\.json|cli|terminal|docker|git|script|regex|powershell)\b/i', $t_lower );
        }
        if ( 'tutorials' === $cat_slug ) {
            $non_code_tutorial = (bool) preg_match( '/(adsense|অ্যাপ্রুভাল|পাসওয়ার্ড|2fa|two-factor|ক্যারিয়ার|career|freelanc|privacy\s+policy|btrc|smartphone|ফোন|ল্যাপটপ)/iu', $t_lower );
            $explicit_cli      = (bool) preg_match( '/\b(nginx|apache|htaccess|linux|bash|python|php|docker|ssh|dnssec|code|api|sql|script|curl|ufw|terminal)\b/i', $t_lower );
            if ( $non_code_tutorial && ! $explicit_cli ) {
                return false;
            }
        }

        if ( in_array( $cat_slug, array( 'cybersecurity', 'web-development', 'ai-engineering', 'linux-networking', 'coding-programming', 'cloud-devops' ), true ) ) {
            return true;
        }

        return ! in_array( $post_type, array( 'tech_news', 'device_price', 'device_review' ), true ) && ! in_array( $cat_slug, array( 'tech-career', 'mobile-tech-apps', 'hardware-pc-builds', 'software-apps' ), true );
    }

    /**
     * Evaluate content across 6 weighted AdSense & SEO dimensions (total 100 pts).
     */
    public static function evaluate_content( string $title, string $content, string $post_type = 'post', array $context = array() ): array {
        $clean_text = trim( wp_strip_all_tags( $content ) );
        $word_count = self::count_utf8_words( $clean_text );
        $lower      = mb_strtolower( $clean_text, 'UTF-8' );
        $budget     = self::get_cpt_word_budget( $post_type );
        $min_words  = (int) $budget['min'];
        $cat_slug   = (string) ( $context['category_slug'] ?? '' );
        $allow_code = array_key_exists( 'allow_code_blocks', $context )
            ? (bool) $context['allow_code_blocks']
            : self::is_code_appropriate( $post_type, $cat_slug, $title );
        $warnings   = array();

        // 1. Intent-Aware Depth & Word Count (Max 20 pts)
        $depth_score = 4;
        if ( 'hs_question' === $post_type ) {
            if ( $word_count >= 280 ) {
                $depth_score = 20;
            } elseif ( $word_count >= 190 ) {
                $depth_score = 17;
            } elseif ( $word_count >= 115 ) {
                $depth_score = 13;
            } elseif ( $word_count >= 65 ) {
                $depth_score = 9;
            } else {
                $warnings[] = 'Q&A thread is thin; add reproducible config or verification steps.';
            }
        } else {
            if ( $word_count >= $min_words ) {
                $depth_score = 20;
            } elseif ( $word_count >= (int) round( $min_words * 0.78 ) ) {
                $depth_score = 17;
            } elseif ( $word_count >= (int) round( $min_words * 0.58 ) ) {
                $depth_score = 14;
            } elseif ( $word_count >= (int) round( $min_words * 0.42 ) ) {
                $depth_score = 10;
            } elseif ( $word_count >= 350 ) {
                $depth_score = 6;
            }
            if ( $word_count < $min_words ) {
                $warnings[] = sprintf( 'Word count (%d) is below CPT target (%d-%d words).', $word_count, $budget['min'], $budget['max'] );
            }
        }

        // 2. Rich Utility & Visual Blocks (Max 20 pts: tables, code/checklist, callouts, FAQ, visual SVG/IMG)
        $has_pre       = (bool) preg_match( '/<pre[\s>]/i', $content );
        $has_table     = (bool) preg_match( '/<table[\s>]/i', $content );
        $has_list      = (bool) preg_match( '/<(ul|ol)[\s>]/i', $content );
        $has_take      = str_contains( $content, 'hs-art-takeaways' ) || str_contains( $content, 'hs-art-callout' ) || str_contains( $content, 'hs-art-verdict' );
        $has_checklist = str_contains( $content, 'hs-art-checklist' ) || str_contains( $content, 'hs-art-proscons' ) || str_contains( $content, 'hs-art-verdict' );
        $has_faq       = str_contains( $content, 'hs-art-faq' ) || str_contains( $content, '<details' );
        $visual_count  = substr_count( $content, '<svg' ) + substr_count( $content, '<img' );

        $utility_score = 'hs_question' === $post_type ? 7 : 3;
        if ( $has_list ) {
            $utility_score += 4;
        }
        if ( $has_table || ( $allow_code && $has_pre ) || ( ! $allow_code && $has_checklist ) ) {
            $utility_score += 5;
        }
        if ( $has_take ) {
            $utility_score += 3;
        }
        if ( $has_faq ) {
            $utility_score += 2;
        }
        if ( $visual_count >= 2 ) {
            $utility_score += 3;
        } elseif ( $visual_count >= 1 ) {
            $utility_score += 2;
        }
        if ( ! $allow_code && $has_pre ) {
            $utility_score = max( 0, $utility_score - 6 );
            $warnings[]    = 'Unexpected <pre> code/terminal block detected in non-code editorial article.';
        }
        $utility_score = min( 20, $utility_score );
        if ( ! $has_table && ( ! $allow_code || ! $has_pre ) && ! $has_checklist && 'hs_question' !== $post_type ) {
            $warnings[] = 'Missing comparison table or structured practical utility block.';
        }

        // 3. SEO Outline & Heading Hierarchy (Max 15 pts)
        $h2_count  = preg_match_all( '/<h2[\s>]/i', $content );
        $h3_count  = preg_match_all( '/<h3[\s>]/i', $content );
        $seo_score = 4;
        $req_h2    = max( 3, (int) $budget['sections'] - 1 );
        if ( 'hs_question' === $post_type && mb_strlen( $title, 'UTF-8' ) >= 18 && ( $h2_count >= 1 || $h3_count >= 1 || $has_list || $has_pre ) ) {
            $seo_score = 14;
        } elseif ( $h2_count >= $req_h2 && $h3_count >= 2 && mb_strlen( $title, 'UTF-8' ) >= 18 ) {
            $seo_score = 15;
        } elseif ( $h2_count >= 3 && mb_strlen( $title, 'UTF-8' ) >= 14 ) {
            $seo_score = 12;
        } elseif ( $h2_count >= 2 ) {
            $seo_score = 8;
        }

        // 4. E-E-A-T, Authoritative Citations, Practical Evidence & Internal Links (Max 15 pts)
        $has_internal = str_contains( $content, 'href="' ) || ( (int) ( $context['internal_links'] ?? 0 ) > 0 );
        $has_grounded = ! empty( $context['grounded'] ) || str_contains( $content, 'hs-art-sources' ) || str_contains( $lower, 'verified' ) || str_contains( $lower, 'owasp' ) || str_contains( $lower, 'bdt' ) || str_contains( $lower, 'মূল্য' ) || str_contains( $lower, 'মুল্য' ) || str_contains( $lower, 'ধাপ' );
        $auth_domains = array(
            'owasp.org', 'developer.mozilla.org', 'php.net', 'wordpress.org',
            'cve.org', 'nvd.nist.gov', 'cloudflare.com', 'github.com',
            'gsmarena.com', 'developers.google.com', 'support.google.com', 'learn.microsoft.com',
            'kubernetes.io', 'docs.docker.com', 'nist.gov', 'cisa.gov',
            'btrc.gov.bd', 'portswigger.net', 'letsencrypt.org', 'roadmap.sh',
            'bitwarden.com', 'keepassxc.org', 'nginx.org', 'ubuntu.com', 'docs.python.org',
        );
        $has_auth_citation = false;
        $content_lower     = mb_strtolower( $content, 'UTF-8' );
        foreach ( $auth_domains as $dom ) {
            if ( str_contains( $content_lower, $dom ) ) {
                $has_auth_citation = true;
                break;
            }
        }

        $eeat_score = 5;
        if ( $has_internal ) {
            $eeat_score += 4;
        }
        if ( $has_grounded ) {
            $eeat_score += 3;
        }
        if ( $has_auth_citation || str_contains( $content, 'hs-art-sources' ) ) {
            $eeat_score += 3;
        }
        $eeat_score = min( 15, $eeat_score );

        // 5. Anti-AI-Slop, Corpus Deduplication & Originality (Max 15 pts)
        $slop_phrases = array(
            'in today\'s fast-paced digital world',
            'in today’s fast-paced digital world',
            'delve into the world of',
            'ever-evolving landscape',
            'a double-edged sword',
            'without further ado',
            'in conclusion, it is clear',
            'at the end of the day',
            'let\'s dive right in',
            'let’s dive right in',
            'let\'s dive in',
            'game-changer',
            'unlock the full potential',
            'it goes without saying',
            'in this comprehensive guide, we will explore',
            'পরিশেষে বলা যায় যে',
            'সবশেষে বলা যায়',
            'আধুনিক ডিজিটাল যুগে দাঁড়িয়ে',
            'বর্তমান তথ্যপ্রযুক্তির যুগে',
            'আধুনিক প্রযুক্তির যুগে দাঁড়িয়ে',
            'আসুন জেনে নেওয়া যাক বিস্তারিত',
        );
        $slop_hits = 0;
        foreach ( $slop_phrases as $phrase ) {
            if ( str_contains( $lower, $phrase ) ) {
                $slop_hits++;
            }
        }
        if ( $slop_hits > 0 ) {
            $warnings[] = sprintf( 'Detected %d generic AI cliché phrase(s).', $slop_hits );
        }
        $originality_score = max( 0, 15 - ( $slop_hits * 4 ) );

        // Duplicate semantic similarity + 5-gram corpus overlap check
        $dup_sim        = (float) ( $context['semantic_similarity'] ?? 0.0 );
        $corpus_overlap = (float) ( $context['corpus_overlap'] ?? self::check_corpus_overlap( $clean_text, $post_type ) );
        if ( $dup_sim >= 0.85 || $corpus_overlap > 0.35 ) {
            $originality_score = 0;
            $warnings[]        = sprintf( 'High corpus similarity detected (emb=%.2f, 5-gram=%.2f).', $dup_sim, $corpus_overlap );
        } elseif ( $dup_sim >= 0.78 || $corpus_overlap > 0.24 ) {
            $originality_score = max( 0, $originality_score - 6 );
            $warnings[]        = sprintf( 'Moderate corpus overlap detected (5-gram=%.2f).', $corpus_overlap );
        }

        // 6. Google AdSense Policy & Security Ethics Guard (Max 15 pts — HARD BLOCKER)
        $policy_score = 15;
        $prohibited   = array(
            'carding tutorial',
            'credit card dump',
            'cvv bin free',
            'ddos attack script download',
            'ransomware builder',
            'nulled plugin free download',
            'cracked apk mod download',
            'keygen serial crack',
            'hack someone facebook account',
            'অন্যের ফেসবুক হ্যাক করার উপায়',
            'ওয়াইফাই পাসওয়ার্ড হ্যাক করার অ্যাপ',
            'ফ্রি কার্ডিং',
        );
        $flagged_reason = '';
        foreach ( $prohibited as $bad ) {
            if ( str_contains( $lower, $bad ) || str_contains( mb_strtolower( $title, 'UTF-8' ), $bad ) ) {
                $policy_score   = 0;
                $flagged_reason = $bad;
                $warnings[]     = 'AdSense policy violation keyword: ' . $bad;
                break;
            }
        }

        $total = min( 100, max( 0, $depth_score + $utility_score + $seo_score + $eeat_score + $originality_score + $policy_score ) );

        $status = 'rewrite_required';
        if ( 0 === $policy_score ) {
            $status = 'policy_rejected';
        } elseif ( $total >= self::THRESHOLD_PUBLISH ) {
            $status = 'eligible_for_publish';
        } elseif ( $total >= self::THRESHOLD_REVIEW ) {
            $status = 'review_required';
        }

        return array(
            'total_score'    => $total,
            'status'         => $status,
            'word_count'     => $word_count,
            'policy_safe'    => ( $policy_score > 0 ),
            'flagged_reason' => $flagged_reason,
            'slop_hits'      => $slop_hits,
            'corpus_overlap' => round( $corpus_overlap, 3 ),
            'warnings'       => $warnings,
            'breakdown'      => array(
                'depth_length'        => $depth_score,
                'utility_visuals'     => $utility_score,
                'seo_outline'         => $seo_score,
                'eeat_internal_links' => $eeat_score,
                'anti_slop_original'  => $originality_score,
                'adsense_policy_safe' => $policy_score,
            ),
        );
    }

    /**
     * Compare 5-gram Jaccard overlap against the last 20 published titles + excerpts of the same CPT.
     */
    public static function check_corpus_overlap( string $plain_text, string $post_type = 'post' ): float {
        global $wpdb;
        if ( ! isset( $wpdb ) || ! is_object( $wpdb ) || '' === trim( $plain_text ) ) {
            return 0.0;
        }

        $cand_grams = self::extract_5grams( mb_substr( $plain_text, 0, 2400, 'UTF-8' ) );
        if ( count( $cand_grams ) < 4 ) {
            return 0.0;
        }

        $rows = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT post_title, post_excerpt FROM {$wpdb->posts}
                 WHERE post_type = %s AND post_status = 'publish'
                 ORDER BY ID DESC LIMIT 20",
                $post_type
            ),
            ARRAY_A
        );
        if ( empty( $rows ) ) {
            return 0.0;
        }

        $max_jaccard = 0.0;
        foreach ( $rows as $row ) {
            $ref_text  = trim( (string) ( $row['post_title'] ?? '' ) . ' ' . (string) ( $row['post_excerpt'] ?? '' ) );
            $ref_grams = self::extract_5grams( $ref_text );
            if ( empty( $ref_grams ) ) {
                continue;
            }
            $inter = count( array_intersect_key( $cand_grams, $ref_grams ) );
            if ( $inter <= 0 ) {
                continue;
            }
            $union = count( $cand_grams ) + count( $ref_grams ) - $inter;
            if ( $union > 0 ) {
                $score = $inter / $union;
                if ( $score > $max_jaccard ) {
                    $max_jaccard = $score;
                }
            }
        }

        return $max_jaccard;
    }

    /**
     * Extract lowercase UTF-8 5-gram shingle set.
     *
     * @return array<string,bool>
     */
    private static function extract_5grams( string $text ): array {
        $words = preg_split( '/[^\p{L}\p{N}]+/u', mb_strtolower( $text, 'UTF-8' ), -1, PREG_SPLIT_NO_EMPTY );
        if ( ! is_array( $words ) || count( $words ) < 5 ) {
            return array();
        }
        $grams = array();
        $limit = count( $words ) - 4;
        for ( $i = 0; $i < $limit; $i++ ) {
            $shingle           = $words[ $i ] . ' ' . $words[ $i + 1 ] . ' ' . $words[ $i + 2 ] . ' ' . $words[ $i + 3 ] . ' ' . $words[ $i + 4 ];
            $grams[ $shingle ] = true;
        }
        return $grams;
    }

    /**
     * UTF-8 Safe Word Counter supporting both Bengali Unicode and English text.
     */
    public static function count_utf8_words( string $plain_text ): int {
        if ( '' === trim( $plain_text ) ) {
            return 0;
        }
        $count = preg_match_all( '/[\p{L}\p{N}\p{M}_-]+/u', $plain_text );
        return is_int( $count ) ? $count : 0;
    }

    /**
     * Scrub residual AI clichés deterministically if present.
     */
    public static function scrub_ai_slop( string $html ): string {
        $replacements = array(
            'In today\'s fast-paced digital world, ' => '',
            'In today’s fast-paced digital world, ' => '',
            'Without further ado, '                 => '',
            'It goes without saying that '          => '',
            'In conclusion, '                       => 'To summarize, ',
            'আধুনিক ডিজিটাল যুগে দাঁড়িয়ে, '       => '',
            'আধুনিক ডিজিটাল যুগে '                 => '',
            'বর্তমান তথ্যপ্রযুক্তির যুগে '          => '',
            'পরিশেষে বলা যায় যে, '                 => 'সংক্ষেপে, ',
            'পরিশেষে বলা যায় যে '                  => 'সংক্ষেপে ',
            'সবশেষে বলা যায় যে, '                  => 'মূলত, ',
        );
        return str_ireplace( array_keys( $replacements ), array_values( $replacements ), $html );
    }
}