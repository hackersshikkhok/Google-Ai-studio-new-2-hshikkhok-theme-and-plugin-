<?php
/**
 * QualityGate - 100-Point UTF-8 AdSense & Google Search E-E-A-T Content Auditor
 *
 * Fixes critical Bengali UTF-8 word-counting bug (PHP str_word_count fails on Bengali Unicode!)
 * and enforces strict AdSense approval safety:
 * - Zero tolerance for prohibited hacking/piracy/crack terms
 * - Anti-AI-Slop cliché detector
 * - Depth, heading hierarchy, visual utility (tables/code/takeaways/FAQ), and internal link checks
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
     * Evaluate content across 6 weighted AdSense & SEO dimensions (total 100 pts).
     */
    public static function evaluate_content( string $title, string $content, string $post_type = 'post', array $context = array() ): array {
        $clean_text = trim( wp_strip_all_tags( $content ) );
        $word_count = self::count_utf8_words( $clean_text );
        $lower      = mb_strtolower( $clean_text, 'UTF-8' );

        // 1. Depth & Word Count (Max 20 pts; Q&A threads scored proportionally for focused technical clarity)
        $depth_score = 4;
        if ( 'hs_question' === $post_type ) {
            if ( $word_count >= 260 ) {
                $depth_score = 20;
            } elseif ( $word_count >= 180 ) {
                $depth_score = 17;
            } elseif ( $word_count >= 110 ) {
                $depth_score = 13;
            } elseif ( $word_count >= 60 ) {
                $depth_score = 9;
            }
        } elseif ( $word_count >= 1950 ) {
            $depth_score = 20;
        } elseif ( $word_count >= 1500 ) {
            $depth_score = 17;
        } elseif ( $word_count >= 1150 ) {
            $depth_score = 14;
        } elseif ( $word_count >= 800 ) {
            $depth_score = 10;
        } elseif ( $word_count >= 450 ) {
            $depth_score = 6;
        }

        // 2. Rich Utility & Visual Blocks (Max 20 pts: tables, code/terminal, callouts, FAQ, multi-visual SVG/IMG)
        $has_pre      = (bool) preg_match( '/<pre[\s>]/i', $content );
        $has_table    = (bool) preg_match( '/<table[\s>]/i', $content );
        $has_list     = (bool) preg_match( '/<(ul|ol)[\s>]/i', $content );
        $has_take     = str_contains( $content, 'hs-art-takeaways' ) || str_contains( $content, 'hs-art-callout' );
        $has_faq      = str_contains( $content, 'hs-art-faq' ) || str_contains( $content, '<details' );
        $visual_count = substr_count( $content, '<svg' ) + substr_count( $content, '<img' );

        $utility_score = 'hs_question' === $post_type ? 7 : 3;
        if ( $has_list ) {
            $utility_score += 4;
        }
        if ( $has_pre || $has_table ) {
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
        $utility_score = min( 20, $utility_score );

        // 3. SEO Outline & Heading Hierarchy (Max 15 pts)
        $h2_count = preg_match_all( '/<h2[\s>]/i', $content );
        $h3_count = preg_match_all( '/<h3[\s>]/i', $content );
        $seo_score = 4;
        if ( 'hs_question' === $post_type && mb_strlen( $title, 'UTF-8' ) >= 18 && ( $h2_count >= 1 || $h3_count >= 1 || $has_list || $has_pre ) ) {
            $seo_score = 14;
        } elseif ( $h2_count >= 4 && $h3_count >= 2 && mb_strlen( $title, 'UTF-8' ) >= 18 ) {
            $seo_score = 15;
        } elseif ( $h2_count >= 3 && mb_strlen( $title, 'UTF-8' ) >= 14 ) {
            $seo_score = 12;
        } elseif ( $h2_count >= 2 ) {
            $seo_score = 8;
        }

        // 4. E-E-A-T, Practical Evidence & Internal Links (Max 15 pts)
        $has_internal = str_contains( $content, 'href="' ) || ( (int) ( $context['internal_links'] ?? 0 ) > 0 );
        $has_grounded = ! empty( $context['grounded'] ) || str_contains( $content, 'hs-art-sources' ) || str_contains( $lower, 'verified' ) || str_contains( $lower, 'owasp' ) || str_contains( $lower, 'bdt' ) || str_contains( $lower, 'মুল্য' ) || str_contains( $lower, 'ধাপ' );
        $eeat_score   = 6;
        if ( $has_internal ) {
            $eeat_score += 5;
        }
        if ( $has_grounded ) {
            $eeat_score += 4;
        }
        $eeat_score = min( 15, $eeat_score );

        // 5. Anti-AI-Slop & Originality (Max 15 pts)
        $slop_phrases = array(
            'in today\'s fast-paced digital world',
            'in today’s fast-paced digital world',
            'delve into the world of',
            'ever-evolving landscape',
            'a double-edged sword',
            'without further ado',
            'in conclusion, it is clear',
            'পরিশেষে বলা যায় যে',
            'আধুনিক ডিজিটাল যুগে দাঁড়িয়ে',
            'আসুন জেনে নেওয়া যাক বিস্তারিত',
        );
        $slop_hits = 0;
        foreach ( $slop_phrases as $phrase ) {
            if ( str_contains( $lower, $phrase ) ) {
                $slop_hits++;
            }
        }
        $originality_score = max( 0, 15 - ( $slop_hits * 5 ) );

        // Duplicate semantic check penalty if provided
        $dup_sim = (float) ( $context['semantic_similarity'] ?? 0.0 );
        if ( $dup_sim >= 0.85 ) {
            $originality_score = 0;
        } elseif ( $dup_sim >= 0.78 ) {
            $originality_score = max( 0, $originality_score - 6 );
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
            'In today\'s fast-paced digital world, '  => '',
            'In today’s fast-paced digital world, '  => '',
            'Without further ado, '                  => '',
            'In conclusion, '                        => 'To summarize, ',
            'আধুনিক ডিজিটাল যুগে '                  => '',
            'পরিশেষে বলা যায় যে, '                  => 'সংক্ষেপে, ',
            'পরিশেষে বলা যায় যে '                   => 'সংক্ষেপে ',
        );
        return str_ireplace( array_keys( $replacements ), array_values( $replacements ), $html );
    }
}