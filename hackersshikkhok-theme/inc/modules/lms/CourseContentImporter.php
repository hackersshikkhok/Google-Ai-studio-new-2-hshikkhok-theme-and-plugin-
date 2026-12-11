<?php
declare(strict_types=1);

namespace HackersShikkhok\Theme\Modules\LMS;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

use WP_REST_Request;
use WP_REST_Response;

/**
 * Course Content Importer & Schema Synchronizer
 * 
 * Safely, idempotently imports the 80 Master Courses and their substantive modules,
 * lessons, quizzes, labs, and assignments into WordPress CPTs ('hs_course') and PostMeta.
 * Brand: HackersShikkhok (https://hackersshikkhok.com)
 */
final class CourseContentImporter {

    public static function register(): void {
        add_action( 'rest_api_init', array( self::class, 'register_admin_rest_routes' ) );
    }

    public static function register_admin_rest_routes(): void {
        register_rest_route( 'hackersshikkhok/v1', '/academy/import-courses', array(
            'methods'             => 'POST',
            'permission_callback' => static fn() => current_user_can( 'manage_options' ),
            'callback'            => array( self::class, 'handle_admin_import_request' ),
        ) );

        register_rest_route( 'hackersshikkhok/v1', '/academy/courses', array(
            'methods'             => 'GET',
            'permission_callback' => '__return_true',
            'callback'            => array( self::class, 'get_public_courses_catalog' ),
        ) );

        register_rest_route( 'hackersshikkhok/v1', '/academy/course/(?P<id>[a-zA-Z0-9_\-]+)', array(
            'methods'             => 'GET',
            'permission_callback' => '__return_true',
            'callback'            => array( self::class, 'get_single_course_detail' ),
        ) );
    }

    /**
     * Get JSON package path
     */
    private static function get_package_path(): string {
        $upload_dir = wp_upload_dir();
        $custom_path = $upload_dir['basedir'] . '/hackersshikkhok/full-courses-content-package.json';
        if ( file_exists( $custom_path ) ) {
            return $custom_path;
        }

        // Default plugin bundled package location
        return HS_THEME_DIR . '/assets/data/full-courses-content-package.json';
    }

    /**
     * Admin REST Handler to trigger chunked batch course import
     */
    public static function handle_admin_import_request( WP_REST_Request $request ): WP_REST_Response {
        $package_path = self::get_package_path();

        if ( ! file_exists( $package_path ) ) {
            return new WP_REST_Response( array( 'success' => false, 'message' => 'Package not found' ), 404 );
        }

        $batch_size = 50;
        $offset     = (int) $request->get_param( 'offset' ) ?: 0;
        
        // This is a naive implementation; for real streaming large JSONs, 
        // a streaming parser is better. But given the constraints:
        $raw_data = file_get_contents( $package_path );
        $courses  = json_decode( (string) $raw_data, true );
        
        if ( ! is_array( $courses ) ) {
            return new WP_REST_Response( array( 'success' => false, 'message' => 'Malformed JSON' ), 400 );
        }

        $chunk = array_slice( $courses, $offset, $batch_size );
        $imported_count = 0;
        $updated_count  = 0;
        $errors         = array();

        foreach ( $chunk as $course_data ) {
            $res = self::import_single_course( $course_data );
            if ( $res['status'] === 'created' ) {
                $imported_count++;
            } elseif ( $res['status'] === 'updated' ) {
                $updated_count++;
            } else {
                $errors[] = $res['error'] ?? 'Unknown error';
            }
        }

        return new WP_REST_Response( array(
            'success'        => true,
            'imported_new'   => $imported_count,
            'updated'        => $updated_count,
            'next_offset'    => count( $chunk ) === $batch_size ? $offset + $batch_size : -1,
            'errors'         => $errors,
        ), 200 );
    }

    /**
     * Validate that an imported course contains real readable text and non-empty curriculum modules.
     */
    public static function has_valid_course_content( array $data ): bool {
        $raw_desc   = trim( wp_strip_all_tags( (string) ( $data['descriptionBn'] ?? ( $data['descriptionEn'] ?? '' ) ) ) );
        $alnum_only = preg_replace( '/[^\p{L}\p{N}]+/u', '', $raw_desc );
        if ( null === $alnum_only || mb_strlen( $alnum_only, 'UTF-8' ) < 60 ) {
            return false;
        }
        $modules = is_array( $data['modules'] ?? null ) ? $data['modules'] : array();
        if ( empty( $modules ) ) {
            return false;
        }
        return true;
    }

    /**
     * Idempotently insert or update a single course and its full curriculum
     */
    public static function import_single_course( array $data ): array {
        $course_slug = sanitize_title( (string) ( $data['courseId'] ?? '' ) );
        if ( empty( $course_slug ) ) {
            return array( 'status' => 'error', 'error' => 'Missing courseId' );
        }

        if ( ! self::has_valid_course_content( $data ) ) {
            return array(
                'status'      => 'skipped',
                'course_slug' => $course_slug,
                'error'       => 'Rejected empty or corrupted course shell to prevent thin content.',
            );
        }

        // Query existing post by slug
        $existing     = get_page_by_path( $course_slug, OBJECT, 'hs_course' );
        $post_title   = sanitize_text_field( (string) ( $data['titleEn'] ?? $data['titleBn'] ?? 'Course' ) );
        $post_content = wp_kses_post( (string) ( $data['descriptionBn'] ?? '' ) );
        $target_stat  = ! empty( $data['allow_publish'] ) ? 'publish' : ( $existing ? $existing->post_status : 'draft' );

        $post_data = array(
            'post_title'   => $post_title,
            'post_name'    => $course_slug,
            'post_content' => $post_content,
            'post_type'    => 'hs_course',
            'post_status'  => $target_stat,
            'post_author'  => get_current_user_id() ?: 1,
        );

        $is_new = false;
        if ( $existing ) {
            $post_data['ID'] = $existing->ID;
            $post_id = wp_update_post( $post_data );
            $status = 'updated';
        } else {
            $post_id = wp_insert_post( $post_data );
            $is_new = true;
            $status = 'created';
        }

        if ( is_wp_error( $post_id ) || ! $post_id ) {
            return array( 'status' => 'error', 'error' => 'Failed to save course post.' );
        }

        // Attach complete course metadata
        update_post_meta( $post_id, '_hs_course_slug_id', $course_slug );
        update_post_meta( $post_id, '_hs_title_en', sanitize_text_field( (string) ( $data['titleEn'] ?? '' ) ) );
        
        $category_id = sanitize_text_field( (string) ( $data['categoryId'] ?? '' ) );
        $category_name = sanitize_text_field( (string) ( $data['categoryNameEn'] ?? $data['categoryNameBn'] ?? $category_id ) );
        if ( ! empty( $category_id ) ) {
            update_post_meta( $post_id, '_hs_category_id', $category_id );
            $term = term_exists( $category_id, 'hs_faculty' );
            if ( ! $term ) {
                $term = wp_insert_term( $category_name, 'hs_faculty', array( 'slug' => $category_id ) );
            }
            if ( ! is_wp_error( $term ) ) {
                $term_id = is_array( $term ) ? $term['term_id'] : $term;
                wp_set_object_terms( $post_id, array( (int) $term_id ), 'hs_faculty', false );
            }
        }

        update_post_meta( $post_id, '_hs_level', (int) ( $data['level'] ?? 1 ) );
        update_post_meta( $post_id, '_hs_duration_weeks', (int) ( $data['durationWeeks'] ?? 4 ) );
        update_post_meta( $post_id, '_hs_curriculum_total_lessons', (int) ( $data['totalLessonCount'] ?? 12 ) );
        update_post_meta( $post_id, '_hs_curriculum_total_labs', (int) ( $data['totalLabCount'] ?? 2 ) );
        update_post_meta( $post_id, '_hs_curriculum_total_quizzes', count( $data['quizzes'] ?? array() ) );

        // Store substantive module & lesson structure JSON
        if ( ! empty( $data['modules'] ) ) {
            update_post_meta( $post_id, '_hs_modules_json', wp_json_encode( $data['modules'] ) );
        }
        if ( ! empty( $data['quizzes'] ) ) {
            update_post_meta( $post_id, '_hs_quizzes_json', wp_json_encode( $data['quizzes'] ) );
        }
        if ( ! empty( $data['labs'] ) ) {
            update_post_meta( $post_id, '_hs_labs_json', wp_json_encode( $data['labs'] ) );
        }
        if ( ! empty( $data['assignments'] ) ) {
            update_post_meta( $post_id, '_hs_assignments_json', wp_json_encode( $data['assignments'] ) );
        }
        if ( ! empty( $data['completionRequirements'] ) ) {
            update_post_meta( $post_id, '_hs_completion_rules_json', wp_json_encode( $data['completionRequirements'] ) );
        }

        return array( 'status' => $status, 'post_id' => $post_id, 'course_slug' => $course_slug );
    }

    /**
     * Public REST API: Get all published courses
     */
    public static function get_public_courses_catalog( WP_REST_Request $request ): WP_REST_Response {
        $posts = get_posts( array(
            'post_type'      => 'hs_course',
            'post_status'    => 'publish',
            'posts_per_page' => 450,
            'orderby'        => 'date',
            'order'          => 'ASC',
        ) );

        $catalog = array();
        if ( empty( $posts ) && class_exists( '\\HackersShikkhok\\Theme\\Modules\\LMS\\VerifiedCoursesSeed' ) ) {
            foreach ( VerifiedCoursesSeed::get_courses() as $c_item ) {
                $lesson_count = 0;
                $lab_count    = 0;
                foreach ( (array) ( $c_item['modules'] ?? array() ) as $mod ) {
                    foreach ( (array) ( $mod['lessons'] ?? array() ) as $les ) {
                        $lesson_count++;
                        if ( str_contains( strtolower( (string) ( $les['type'] ?? '' ) ), 'lab' ) ) {
                            $lab_count++;
                        }
                    }
                }
                $catalog[] = array(
                    'id'            => $c_item['courseId'],
                    'post_id'       => 0,
                    'titleBn'       => $c_item['titleBn'] ?? $c_item['titleEn'],
                    'titleEn'       => $c_item['titleEn'] ?? '',
                    'categoryId'    => $c_item['categoryId'] ?? 'cyber-defense',
                    'level'         => (int) ( $c_item['level'] ?? 1 ),
                    'durationWeeks' => (int) ( $c_item['durationWeeks'] ?? 4 ),
                    'lessonCount'   => max( 1, $lesson_count ),
                    'labCount'      => $lab_count,
                );
            }
            return new WP_REST_Response( array(
                'count'   => count( $catalog ),
                'courses' => $catalog,
            ), 200 );
        }
        foreach ( $posts as $p ) {
            $slug_id = get_post_meta( $p->ID, '_hs_course_slug_id', true ) ?: $p->post_name;
            $catalog[] = array(
                'id'            => $slug_id,
                'post_id'       => $p->ID,
                'titleBn'       => get_post_meta( $p->ID, '_hs_title_bn', true ) ?: $p->post_title,
                'titleEn'       => get_post_meta( $p->ID, '_hs_title_en', true ) ?: $p->post_title,
                'categoryId'    => get_post_meta( $p->ID, '_hs_category_id', true ) ?: 'cyber-defense',
                'level'         => (int) get_post_meta( $p->ID, '_hs_level', true ) ?: 1,
                'durationWeeks' => (int) get_post_meta( $p->ID, '_hs_duration_weeks', true ) ?: 4,
                'lessonCount'   => (int) get_post_meta( $p->ID, '_hs_curriculum_total_lessons', true ) ?: 4,
                'labCount'      => (int) get_post_meta( $p->ID, '_hs_curriculum_total_labs', true ) ?: 1,
            );
        }

        return new WP_REST_Response( array(
            'count'   => count( $catalog ),
            'courses' => $catalog,
        ), 200 );
    }

    /**
     * Public REST API: Get full course detail with modules & lessons
     */
    public static function get_single_course_detail( WP_REST_Request $request ): WP_REST_Response {
        $id_or_slug = sanitize_text_field( (string) $request->get_param( 'id' ) );

        $post = is_numeric( $id_or_slug )
            ? get_post( (int) $id_or_slug )
            : get_page_by_path( $id_or_slug, OBJECT, 'hs_course' );

        if ( ! $post || $post->post_type !== 'hs_course' ) {
            if ( class_exists( '\\HackersShikkhok\\Theme\\Modules\\LMS\\VerifiedCoursesSeed' ) ) {
                $seed = VerifiedCoursesSeed::get_course_by_slug( $id_or_slug );
                if ( $seed ) {
                    return new WP_REST_Response( array(
                        'id'            => $seed['courseId'],
                        'post_id'       => 0,
                        'titleBn'       => $seed['titleBn'],
                        'titleEn'       => $seed['titleEn'],
                        'categoryId'    => $seed['categoryId'],
                        'level'         => (int) $seed['level'],
                        'durationWeeks' => (int) $seed['durationWeeks'],
                        'descriptionBn' => $seed['descriptionBn'],
                        'modules'       => $seed['modules'],
                        'quizzes'       => $seed['quizzes'],
                    ), 200 );
                }
            }
            return new WP_REST_Response( array( 'error' => 'Course not found' ), 404 );
        }

        $modules     = json_decode( (string) get_post_meta( $post->ID, '_hs_modules_json', true ), true ) ?: array();
        $quizzes     = json_decode( (string) get_post_meta( $post->ID, '_hs_quizzes_json', true ), true ) ?: array();
        $labs        = json_decode( (string) get_post_meta( $post->ID, '_hs_labs_json', true ), true ) ?: array();
        $assignments = json_decode( (string) get_post_meta( $post->ID, '_hs_assignments_json', true ), true ) ?: array();
        $rules       = json_decode( (string) get_post_meta( $post->ID, '_hs_completion_rules_json', true ), true ) ?: array();

        return new WP_REST_Response( array(
            'id'                     => get_post_meta( $post->ID, '_hs_course_slug_id', true ) ?: $post->post_name,
            'post_id'                => $post->ID,
            'titleBn'                => get_post_meta( $post->ID, '_hs_title_bn', true ) ?: $post->post_title,
            'titleEn'                => get_post_meta( $post->ID, '_hs_title_en', true ) ?: $post->post_title,
            'categoryId'             => get_post_meta( $post->ID, '_hs_category_id', true ),
            'level'                  => (int) get_post_meta( $post->ID, '_hs_level', true ),
            'durationWeeks'          => (int) get_post_meta( $post->ID, '_hs_duration_weeks', true ),
            'descriptionBn'          => $post->post_content,
            'completionRequirements' => $rules,
            'modules'                => $modules,
            'quizzes'                => $quizzes,
            'labs'                   => $labs,
            'assignments'            => $assignments,
        ), 200 );
    }
}