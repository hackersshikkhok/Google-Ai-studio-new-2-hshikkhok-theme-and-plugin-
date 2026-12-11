<?php
/**
 * HackersShikkhok — Instant Live Omnibox Search Engine & Unified WP Search Scoping
 *
 * Searches across Verified Browser Tools, Knowledge Pillars/Categories, Courses,
 * Technical Articles & Tutorials, Tech News & Device Reviews, and Community Q&A.
 */

declare(strict_types=1);

namespace HackersShikkhok\Theme\Modules\Platform;

use HackersShikkhok\Theme\Modules\LMS\VerifiedCoursesSeed;
use HackersShikkhok\Theme\Modules\Tools\UniversalToolRegistry;
use WP_Post;
use WP_Query;
use WP_REST_Request;
use WP_REST_Response;
use WP_Term;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class InstantSearchEngine {

    public static function register(): void {
        add_action( 'pre_get_posts', array( self::class, 'adjust_main_search_query' ) );
    }

    /**
     * Public indexable post types exposed to search queries.
     *
     * @return array<int,string>
     */
    public static function get_searchable_post_types( string $scope = 'all' ): array {
        return match ( $scope ) {
            'courses'  => array( 'hs_course', 'hs_cyber_lab' ),
            'news'     => array( 'tech_news', 'device_review', 'device_price' ),
            'qa'       => array( 'hs_question' ),
            'articles' => array( 'post', 'tutorials', 'cyber', 'troubleshooting', 'projects', 'code', 'hs_video', 'hs_resource', 'hs_elite_challenge' ),
            default    => array(
                'post',
                'tutorials',
                'cyber',
                'troubleshooting',
                'projects',
                'code',
                'device_review',
                'device_price',
                'tech_news',
                'hs_course',
                'hs_question',
                'hs_video',
                'hs_resource',
                'hs_cyber_lab',
                'hs_elite_challenge',
            ),
        };
    }

    /**
     * Ensure main WordPress `/search` (`?s=...`) covers all real content CPTs and excludes internal wrappers.
     */
    public static function adjust_main_search_query( WP_Query $query ): void {
        if ( is_admin() || ! $query->is_main_query() || ! $query->is_search() ) {
            return;
        }

        $scope = isset( $_GET['type'] ) ? sanitize_key( wp_unslash( (string) $_GET['type'] ) ) : 'all';
        if ( ! in_array( $scope, array( 'all', 'tools', 'courses', 'articles', 'news', 'qa' ), true ) ) {
            $scope = 'all';
        }

        if ( 'tools' === $scope ) {
            // Verified tools are catalog-rendered on search.php; return empty CPT match without querying internal shells.
            $query->set( 'post__in', array( 0 ) );
            return;
        }

        $query->set( 'post_type', self::get_searchable_post_types( $scope ) );
        $query->set( 'post_status', 'publish' );
        $query->set( 'posts_per_page', 12 );
    }

    /**
     * REST handler for `/wp-json/hackersshikkhok/v1/search/instant`.
     */
    public static function rest_instant_search( WP_REST_Request $request ): WP_REST_Response {
        $q     = trim( sanitize_text_field( (string) $request->get_param( 'q' ) ) );
        $scope = sanitize_key( (string) ( $request->get_param( 'scope' ) ?: 'all' ) );
        $limit = max( 1, min( 12, (int) ( $request->get_param( 'limit' ) ?: 6 ) ) );

        $grouped = self::search_grouped( $q, $scope, $limit );

        return new WP_REST_Response( array(
            'success' => true,
            'query'   => $q,
            'scope'   => $scope,
            'groups'  => $grouped['groups'],
            'total'   => $grouped['total'],
            'all_url' => '' !== $q ? add_query_arg( 's', $q, home_url( '/' ) ) : home_url( '/explore/' ),
        ), 200 );
    }

    /**
     * Execute grouped search across Verified Tools, Categories, Courses, Articles, News/Reviews & Q&A.
     *
     * @return array{total:int,groups:array<string,array<int,array<string,string>>>}
     */
    public static function search_grouped( string $query, string $scope = 'all', int $limit = 6 ): array {
        $q_clean = trim( $query );
        $q_lower = mb_strtolower( $q_clean, 'UTF-8' );
        $groups  = array(
            'tools'        => array(),
            'categories'   => array(),
            'courses'      => array(),
            'articles'     => array(),
            'news_reviews' => array(),
            'qa'           => array(),
        );

        if ( '' === $q_clean ) {
            if ( class_exists( UniversalToolRegistry::class ) ) {
                foreach ( array_slice( array_values( UniversalToolRegistry::get_verified_tools() ), 0, 4 ) as $t ) {
                    $tid = (string) ( $t['id'] ?? '' );
                    if ( '' === $tid ) {
                        continue;
                    }
                    $groups['tools'][] = array(
                        'badge' => 'Tool',
                        'icon'  => (string) ( $t['icon'] ?? '⚡' ),
                        'title' => (string) ( $t['name'] ?? $tid ),
                        'sub'   => (string) ( $t['category'] ?? 'Browser Tool' ),
                        'url'   => home_url( '/tools/' . rawurlencode( $tid ) . '/' ),
                    );
                }
            }
            $total = count( $groups['tools'] );
            return array( 'total' => $total, 'groups' => $groups );
        }

        // 1. Verified Browser Tools
        if ( ( 'all' === $scope || 'tools' === $scope ) && class_exists( UniversalToolRegistry::class ) ) {
            $verified = UniversalToolRegistry::get_verified_tools();
            foreach ( $verified as $t ) {
                $tid   = (string) ( $t['id'] ?? '' );
                $tname = (string) ( $t['name'] ?? '' );
                $tdesc = (string) ( $t['short_desc'] ?? '' );
                $tcat  = (string) ( $t['category'] ?? '' );
                $hay   = mb_strtolower( $tid . ' ' . $tname . ' ' . $tdesc . ' ' . $tcat, 'UTF-8' );
                if ( '' !== $tid && str_contains( $hay, $q_lower ) ) {
                    $groups['tools'][] = array(
                        'badge' => 'Tool',
                        'icon'  => (string) ( $t['icon'] ?? '⚡' ),
                        'title' => $tname,
                        'sub'   => $tcat . ' · ' . wp_trim_words( $tdesc, 10, '...' ),
                        'url'   => home_url( '/tools/' . rawurlencode( $tid ) . '/' ),
                        'id'    => $tid,
                    );
                    if ( count( $groups['tools'] ) >= $limit ) {
                        break;
                    }
                }
            }
        }

        // 2. Categories & Taxonomies
        if ( 'all' === $scope || 'categories' === $scope ) {
            $terms = get_terms( array(
                'taxonomy'   => array( 'category', 'hs_tool_type', 'hs_faculty', 'hs_forum_category', 'news_category', 'device_category' ),
                'hide_empty' => false,
                'name__like' => $q_clean,
                'number'     => $limit,
            ) );
            if ( is_array( $terms ) && ! is_wp_error( $terms ) ) {
                foreach ( $terms as $term ) {
                    if ( ! $term instanceof WP_Term || 'uncategorized' === $term->slug ) {
                        continue;
                    }
                    $link = 'hs_tool_type' === $term->taxonomy
                        ? home_url( '/tools/category/' . rawurlencode( $term->slug ) . '/' )
                        : get_term_link( $term );
                    if ( is_wp_error( $link ) || ! is_string( $link ) ) {
                        continue;
                    }
                    $groups['categories'][] = array(
                        'badge' => 'Category',
                        'icon'  => '📂',
                        'title' => $term->name,
                        'sub'   => $term->count > 0 ? ( $term->count . ' Items' ) : 'Knowledge Pillar',
                        'url'   => $link,
                    );
                    if ( count( $groups['categories'] ) >= $limit ) {
                        break;
                    }
                }
            }
        }

        // 3. Courses (`hs_course` CPT + VerifiedCoursesSeed fallback)
        if ( 'all' === $scope || 'courses' === $scope ) {
            $cq = new WP_Query( array(
                's'              => $q_clean,
                'post_type'      => array( 'hs_course', 'hs_cyber_lab' ),
                'post_status'    => 'publish',
                'posts_per_page' => $limit,
                'no_found_rows'  => true,
            ) );
            foreach ( $cq->posts as $cp ) {
                if ( ! $cp instanceof WP_Post ) {
                    continue;
                }
                $cslug = (string) ( get_post_meta( $cp->ID, '_hs_course_slug_id', true ) ?: $cp->post_name );
                $groups['courses'][] = array(
                    'badge' => 'Course',
                    'icon'  => '🎓',
                    'title' => get_the_title( $cp ),
                    'sub'   => 'Free Academy Track · Interactive Lessons',
                    'url'   => (string) ( get_permalink( $cp ) ?: home_url( '/courses/' . rawurlencode( $cslug ) . '/' ) ),
                );
            }
            if ( empty( $groups['courses'] ) && class_exists( VerifiedCoursesSeed::class ) ) {
                foreach ( VerifiedCoursesSeed::get_courses() as $sc ) {
                    $hay = mb_strtolower( (string) ( ( $sc['titleEn'] ?? '' ) . ' ' . ( $sc['titleBn'] ?? '' ) . ' ' . ( $sc['categoryId'] ?? '' ) ), 'UTF-8' );
                    if ( str_contains( $hay, $q_lower ) ) {
                        $sc_slug = sanitize_title( (string) ( $sc['courseId'] ?? ( $sc['titleEn'] ?? '' ) ) );
                        $groups['courses'][] = array(
                            'badge' => 'Course',
                            'icon'  => '🎓',
                            'title' => (string) ( $sc['titleEn'] ?? $sc_slug ),
                            'sub'   => ucwords( str_replace( '-', ' ', (string) ( $sc['categoryId'] ?? 'Academy' ) ) ),
                            'url'   => home_url( '/courses/' . rawurlencode( $sc_slug ) . '/' ),
                        );
                        if ( count( $groups['courses'] ) >= $limit ) {
                            break;
                        }
                    }
                }
            }
        }

        // 4. Editorial Articles & Tutorials
        if ( 'all' === $scope || 'articles' === $scope ) {
            $aq = new WP_Query( array(
                's'              => $q_clean,
                'post_type'      => array( 'post', 'tutorials', 'cyber', 'troubleshooting', 'projects', 'code', 'hs_resource', 'hs_video' ),
                'post_status'    => 'publish',
                'posts_per_page' => $limit,
                'no_found_rows'  => true,
            ) );
            foreach ( $aq->posts as $ap ) {
                if ( ! $ap instanceof WP_Post ) {
                    continue;
                }
                $groups['articles'][] = array(
                    'badge' => 'Article',
                    'icon'  => '📘',
                    'title' => get_the_title( $ap ),
                    'sub'   => wp_trim_words( wp_strip_all_tags( $ap->post_excerpt ?: $ap->post_content ), 11, '...' ),
                    'url'   => (string) get_permalink( $ap ),
                );
            }
        }

        // 5. Tech News, Reviews & BD Prices
        if ( 'all' === $scope || 'news' === $scope ) {
            $nq = new WP_Query( array(
                's'              => $q_clean,
                'post_type'      => array( 'tech_news', 'device_review', 'device_price' ),
                'post_status'    => 'publish',
                'posts_per_page' => $limit,
                'no_found_rows'  => true,
            ) );
            foreach ( $nq->posts as $np ) {
                if ( ! $np instanceof WP_Post ) {
                    continue;
                }
                $badge = match ( $np->post_type ) {
                    'device_review' => 'Review',
                    'device_price'  => 'BD Price',
                    default         => 'News',
                };
                $groups['news_reviews'][] = array(
                    'badge' => $badge,
                    'icon'  => '📰',
                    'title' => get_the_title( $np ),
                    'sub'   => wp_trim_words( wp_strip_all_tags( $np->post_excerpt ?: $np->post_content ), 10, '...' ),
                    'url'   => (string) get_permalink( $np ),
                );
            }
        }

        // 6. Community Q&A Forum
        if ( 'all' === $scope || 'qa' === $scope ) {
            $qq = new WP_Query( array(
                's'              => $q_clean,
                'post_type'      => 'hs_question',
                'post_status'    => 'publish',
                'posts_per_page' => $limit,
                'no_found_rows'  => true,
            ) );
            foreach ( $qq->posts as $qp ) {
                if ( ! $qp instanceof WP_Post ) {
                    continue;
                }
                $ans = (int) get_comments_number( $qp->ID );
                $groups['qa'][] = array(
                    'badge' => 'Q&A',
                    'icon'  => '💬',
                    'title' => get_the_title( $qp ),
                    'sub'   => $ans . ' Answers · Community Forum',
                    'url'   => (string) get_permalink( $qp ),
                );
            }
        }

        $total = 0;
        foreach ( $groups as $items ) {
            $total += count( $items );
        }

        return array(
            'total'  => $total,
            'groups' => $groups,
        );
    }
}
