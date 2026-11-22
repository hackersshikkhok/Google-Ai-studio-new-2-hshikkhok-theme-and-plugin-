<?php
/**
 * HackersShikkhok — Global Technical SEO & Schema Verification Engine
 *
 * Implements strict Google Rich Result compliant Structured Data:
 * - Device Reviews: Product + Review Schema with ratings, pros/cons, and specs
 * - Device Prices: Product + Offer Schema with BDT currency, variants, and stock
 * - Tech News: Google NewsArticle Schema with publisher, author, and timestamp
 * - Verified Tools (/tools/{slug}/ & /tools/): SoftwareApplication + HowTo + FAQPage + CollectionPage
 * - Community Forum (hs_question): QAPage Schema with acceptedAnswer & suggestedAnswers
 * - Academy Courses (hs_course): Course + EducationalOccupationalCredential
 * - Editorial Articles & Tutorials: TechArticle Schema
 * - Automatic BreadcrumbList schema across all content layers
 * - Valid Canonical & Reciprocal hreflang tags (en-BD, bn-BD, en, x-default)
 *
 * @package HackersShikkhok\Theme\Modules\SEO
 */

declare(strict_types=1);

namespace HackersShikkhok\Theme\Modules\SEO;

use HackersShikkhok\Theme\Modules\Tools\ToolFactory;
use HackersShikkhok\Theme\Modules\Tools\UniversalToolRegistry;
use HackersShikkhok\Theme\Modules\Tools\VerifiedToolsCatalog;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class GlobalTechnicalSeoEngine {

    public static function register(): void {
        add_action( 'wp_head', array( self::class, 'render_canonical_and_hreflang' ), 2 );
        add_action( 'wp_head', array( self::class, 'render_meta_and_opengraph' ), 3 );
        add_action( 'wp_head', array( self::class, 'render_google_compliant_schema' ), 4 );
        add_filter( 'document_title_parts', array( self::class, 'optimize_high_intent_search_title' ) );
    }

    /**
     * Resolve whether current request targets a dedicated tool workspace, Tools Hub, or quarantined slug.
     *
     * @return array{is_hub:bool,is_single_tool:bool,is_quarantined:bool,slug:string,tool:array<string,mixed>|null,url:string}
     */
    private static function resolve_active_tool_context(): array {
        $ctx = array(
            'is_hub'         => false,
            'is_single_tool' => false,
            'is_quarantined' => false,
            'hub_view'       => '',
            'hub_cat'        => '',
            'slug'           => '',
            'tool'           => null,
            'url'            => '',
        );

        $uri_path = '';
        if ( isset( $_SERVER['REQUEST_URI'] ) ) {
            $uri_path = trim( (string) wp_parse_url( sanitize_text_field( wp_unslash( (string) $_SERVER['REQUEST_URI'] ) ), PHP_URL_PATH ), '/' );
        }

        // Check Tools sub-views (/tools/trending|popular|latest/) & category routes (/tools/category/{slug}/)
        $hub_view = sanitize_key( (string) get_query_var( 'hs_tools_view' ) );
        $hub_cat  = sanitize_key( (string) get_query_var( 'hs_tools_cat' ) );
        if ( '' === $hub_view && preg_match( '#^tools/(trending|popular|latest)$#', $uri_path, $tvm ) ) {
            $hub_view = sanitize_key( (string) $tvm[1] );
        }
        if ( '' === $hub_cat && preg_match( '#^tools/category/([^/]+)$#', $uri_path, $tcm ) ) {
            $hub_cat = sanitize_key( (string) $tcm[1] );
        }
        if ( '' !== $hub_view ) {
            $ctx['is_hub']   = true;
            $ctx['hub_view'] = $hub_view;
            $ctx['url']      = home_url( '/tools/' . $hub_view . '/' );
            return $ctx;
        }
        if ( '' !== $hub_cat ) {
            $ctx['is_hub']  = true;
            $ctx['hub_cat'] = $hub_cat;
            $ctx['url']     = home_url( '/tools/category/' . rawurlencode( $hub_cat ) . '/' );
            return $ctx;
        }

        $requested_slug = sanitize_key( (string) get_query_var( 'hs_tool' ) );
        if ( '' === $requested_slug && isset( $_GET['tool'] ) ) {
            $requested_slug = sanitize_key( wp_unslash( (string) $_GET['tool'] ) );
        }
        if ( '' === $requested_slug && preg_match( '#^tools/([^/]+)$#', $uri_path, $m ) ) {
            if ( ! in_array( $m[1], array( 'trending', 'popular', 'latest', 'category' ), true ) ) {
                $requested_slug = sanitize_key( (string) $m[1] );
            }
        }
        if ( '' === $requested_slug && is_singular( 'tools' ) ) {
            $requested_slug = sanitize_key( (string) get_post_field( 'post_name', get_the_ID() ) );
        }

        $verified = class_exists( UniversalToolRegistry::class )
            ? UniversalToolRegistry::get_verified_tools()
            : array();

        if ( '' !== $requested_slug ) {
            if ( isset( $verified[ $requested_slug ] ) ) {
                $ctx['is_single_tool'] = true;
                $ctx['slug']           = $requested_slug;
                $ctx['tool']           = $verified[ $requested_slug ];
                $ctx['url']            = home_url( '/tools/' . rawurlencode( $requested_slug ) . '/' );
                return $ctx;
            }
            foreach ( $verified as $vt ) {
                $vid = (string) ( $vt['id'] ?? '' );
                if ( $vid === $requested_slug || sanitize_title( (string) ( $vt['name'] ?? '' ) ) === $requested_slug ) {
                    $ctx['is_single_tool'] = true;
                    $ctx['slug']           = $vid;
                    $ctx['tool']           = $vt;
                    $ctx['url']            = home_url( '/tools/' . rawurlencode( $vid ) . '/' );
                    return $ctx;
                }
            }
            if ( is_singular( 'tools' ) ) {
                $pid  = (int) get_the_ID();
                $name = (string) get_the_title( $pid );
                $desc = wp_strip_all_tags( (string) get_the_excerpt( $pid ) );
                $ctx['is_single_tool'] = true;
                $ctx['slug']           = $requested_slug;
                $ctx['tool']           = array(
                    'id'         => $requested_slug,
                    'name'       => $name,
                    'short_desc' => $desc ?: 'In-browser engineering utility by HackersShikkhok.',
                    'category'   => (string) ( get_post_meta( $pid, '_hs_tool_category', true ) ?: 'Developer Utilities' ),
                );
                $ctx['url'] = home_url( '/tools/' . rawurlencode( $requested_slug ) . '/' );
                return $ctx;
            }
            $ctx['is_quarantined'] = true;
            $ctx['slug']           = $requested_slug;
            $ctx['url']            = home_url( '/tools/' );
            return $ctx;
        }

        if ( 'tools' === $uri_path || 'tools-lab' === $uri_path || is_post_type_archive( 'tools' ) || is_page( array( 'tools', 'tools-lab' ) ) ) {
            $ctx['is_hub'] = true;
            $ctx['url']    = home_url( '/tools/' );
        }

        return $ctx;
    }

    /**
     * Render verified canonical, robots, Google Search Console verification, and valid hreflang tags.
     */
    public static function render_canonical_and_hreflang(): void {
        if ( is_admin() || is_feed() || is_trackback() ) {
            return;
        }
        if ( class_exists( __NAMESPACE__ . '\SeoEngine' ) && SeoEngine::has_external_seo_plugin() ) {
            return;
        }

        $gsc_token = trim( (string) get_option( 'hs_gsc_verification_token', '' ) );
        if ( '' === $gsc_token && function_exists( 'hs_get_setting' ) ) {
            $gsc_token = trim( (string) hs_get_setting( 'gsc_verification_token', '' ) );
        }
        if ( '' !== $gsc_token ) {
            echo '<meta name="google-site-verification" content="' . esc_attr( $gsc_token ) . '" />' . "\n";
        }

        $post_id  = is_singular() ? (int) get_the_ID() : 0;
        $tool_ctx = self::resolve_active_tool_context();

        $is_private = is_search() || is_404() || is_page( array( 'dashboard', 'messages', 'notifications', 'auth', 'withdraw', 'new-post' ) );
        $noindex    = $post_id ? ( '1' === (string) get_post_meta( $post_id, '_hs_seo_noindex', true ) ) : false;

        if ( $noindex || $is_private || $tool_ctx['is_quarantined'] ) {
            echo '<meta name="robots" content="noindex, follow, noarchive" />' . "\n";
            if ( $noindex ) {
                return;
            }
        } else {
            echo '<meta name="robots" content="index, follow, max-image-preview:large" />' . "\n";
        }

        $current_url = '';
        if ( $tool_ctx['is_single_tool'] || $tool_ctx['is_hub'] ) {
            $current_url = $tool_ctx['url'];
        } else {
            $req_path    = trim( (string) ( $GLOBALS['wp']->request ?? '' ), '/' );
            $current_url = '' !== $req_path ? home_url( '/' . $req_path . '/' ) : home_url( '/' );
            if ( $post_id ) {
                $custom_canonical = get_post_meta( $post_id, '_hs_seo_canonical_url', true );
                if ( ! empty( $custom_canonical ) ) {
                    $current_url = (string) $custom_canonical;
                } else {
                    $permalink = get_permalink( $post_id );
                    if ( $permalink ) {
                        $current_url = (string) $permalink;
                    }
                }
            }
        }

        echo '<link rel="canonical" href="' . esc_url( $current_url ) . '" />' . "\n";

        if ( is_singular() && $post_id && class_exists( TranslationLedger::class ) ) {
            $alternates = TranslationLedger::get_translation_alternates( $post_id );
            if ( ! empty( $alternates ) ) {
                foreach ( $alternates as $lang => $url ) {
                    $hreflang_code = TranslationLedger::SUPPORTED_LANGUAGES[ $lang ]['locale'] ?? $lang;
                    $rfc_code      = str_replace( '_', '-', $hreflang_code );
                    echo '<link rel="alternate" hreflang="' . esc_attr( $rfc_code ) . '" href="' . esc_url( $url ) . '" />' . "\n";
                }
                $x_default = $alternates['en'] ?? ( $alternates['bn'] ?? $current_url );
                echo '<link rel="alternate" hreflang="x-default" href="' . esc_url( $x_default ) . '" />' . "\n";
                return;
            }
        }

        // Clean Bangladesh + Global International targeting without fake 404 prefixes
        echo '<link rel="alternate" hreflang="en-BD" href="' . esc_url( $current_url ) . '" />' . "\n";
        echo '<link rel="alternate" hreflang="bn-BD" href="' . esc_url( $current_url ) . '" />' . "\n";
        echo '<link rel="alternate" hreflang="en" href="' . esc_url( $current_url ) . '" />' . "\n";
        echo '<link rel="alternate" hreflang="x-default" href="' . esc_url( $current_url ) . '" />' . "\n";
    }

    /**
     * Render Google Rich-Result compliant JSON-LD schemas (Single Source of Truth in `<head>`).
     */
    public static function render_google_compliant_schema(): void {
        if ( is_admin() || is_feed() || is_trackback() ) {
            return;
        }
        if ( class_exists( __NAMESPACE__ . '\SeoEngine' ) && SeoEngine::has_external_seo_plugin() ) {
            return;
        }

        $site_url = home_url( '/' );
        $tool_ctx = self::resolve_active_tool_context();
        $schemas  = array();

        // 1. Organization Schema
        $schemas[] = array(
            '@context'      => 'https://schema.org',
            '@type'         => 'Organization',
            'name'          => 'HackersShikkhok',
            'alternateName' => 'HackersShikkhok Cybersecurity Academy & Developer Tools',
            'url'           => $site_url,
            'logo'          => home_url( '/wp-content/plugins/hackersshikkhok-core/assets/images/icon-256x256.png' ),
            'sameAs'        => array(
                'https://youtube.com/@HackersShikkhok',
                'https://github.com/HackersShikkhok',
                'https://facebook.com/HackersShikkhokOfficial',
            ),
            'contactPoint'  => array(
                '@type'       => 'ContactPoint',
                'email'       => 'hshikkhok@gmail.com',
                'contactType' => 'customer support',
            ),
        );

        // 2. WebSite Schema with SearchAction
        $schemas[] = array(
            '@context'        => 'https://schema.org',
            '@type'           => 'WebSite',
            'name'            => 'HackersShikkhok',
            'url'             => $site_url,
            'potentialAction' => array(
                '@type'       => 'SearchAction',
                'target'      => array(
                    '@type'       => 'EntryPoint',
                    'urlTemplate' => $site_url . '?s={search_term_string}',
                ),
                'query-input' => 'required name=search_term_string',
            ),
        );

        // 3. BreadcrumbList Schema
        $breadcrumbs = self::build_breadcrumbs_schema( $tool_ctx );
        if ( ! empty( $breadcrumbs ) ) {
            $schemas[] = $breadcrumbs;
        }

        $post_id = is_singular() ? (int) get_the_ID() : 0;

        // 4. Device Review: Product + Review Schema
        if ( is_singular( 'device_review' ) && $post_id ) {
            $device_name = get_post_meta( $post_id, '_hs_device_name', true ) ?: get_the_title( $post_id );
            $verdict     = get_post_meta( $post_id, '_hs_review_verdict', true ) ?: wp_strip_all_tags( get_the_excerpt( $post_id ) );
            $score       = (float) ( get_post_meta( $post_id, '_hs_score_overall', true ) ?: 8.8 );
            $pros_raw    = (string) get_post_meta( $post_id, '_hs_review_pros', true );
            $cons_raw    = (string) get_post_meta( $post_id, '_hs_review_cons', true );

            $pros_items = array_filter( array_map( 'trim', explode( "\n", $pros_raw ) ) );
            $cons_items = array_filter( array_map( 'trim', explode( "\n", $cons_raw ) ) );

            $brands     = get_the_terms( $post_id, 'device_brand' );
            $brand_name = ( ! empty( $brands ) && ! is_wp_error( $brands ) ) ? $brands[0]->name : 'Technology';
            $author_name = get_the_author_meta( 'display_name', (int) get_post_field( 'post_author', $post_id ) ) ?: 'HackersShikkhok Editorial Team';

            $schemas[] = array(
                '@context'    => 'https://schema.org',
                '@type'       => 'Product',
                'name'        => $device_name,
                'brand'       => array( '@type' => 'Brand', 'name' => $brand_name ),
                'description' => $verdict ?: "In-depth review of {$device_name} by HackersShikkhok.",
                'image'       => get_the_post_thumbnail_url( $post_id, 'large' ) ?: ( $site_url . 'wp-content/plugins/hackersshikkhok-core/assets/images/icon-256x256.png' ),
                'review'      => array(
                    '@type'         => 'Review',
                    'reviewRating'  => array( '@type' => 'Rating', 'ratingValue' => (string) $score, 'bestRating' => '10', 'worstRating' => '1' ),
                    'author'        => array( '@type' => 'Person', 'name' => $author_name ),
                    'publisher'     => array( '@type' => 'Organization', 'name' => 'HackersShikkhok', 'url' => $site_url ),
                    'datePublished' => get_the_date( 'c', $post_id ),
                    'dateModified'  => get_the_modified_date( 'c', $post_id ),
                    'reviewBody'    => $verdict ?: wp_strip_all_tags( get_the_content( null, false, $post_id ) ),
                    'positiveNotes' => array(
                        '@type'           => 'ItemList',
                        'itemListElement' => array_values( array_map( static fn( $text, $idx ) => array( '@type' => 'ListItem', 'position' => $idx + 1, 'name' => $text ), $pros_items, array_keys( $pros_items ) ) ),
                    ),
                    'negativeNotes' => array(
                        '@type'           => 'ItemList',
                        'itemListElement' => array_values( array_map( static fn( $text, $idx ) => array( '@type' => 'ListItem', 'position' => $idx + 1, 'name' => $text ), $cons_items, array_keys( $cons_items ) ) ),
                    ),
                ),
            );
        }

        // 5. Device Price: Product + Offer Schema
        if ( is_singular( 'device_price' ) && $post_id ) {
            $device_name   = get_post_meta( $post_id, '_hs_price_device_name', true ) ?: get_the_title( $post_id );
            $raw_bdt       = (string) get_post_meta( $post_id, '_hs_price_bdt', true );
            $clean_price   = preg_replace( '/[^0-9]/', '', $raw_bdt ) ?: '0';
            $availability  = (string) get_post_meta( $post_id, '_hs_price_availability', true );
            $verified_date = (string) get_post_meta( $post_id, '_hs_price_last_verified', true ) ?: current_time( 'Y-m-d' );
            $source_note   = (string) get_post_meta( $post_id, '_hs_price_source', true ) ?: 'Official Brand Retail Outlets';
            $quick_specs   = (string) get_post_meta( $post_id, '_hs_price_quick_specs', true );

            $brands       = get_the_terms( $post_id, 'device_brand' );
            $brand_name   = ( ! empty( $brands ) && ! is_wp_error( $brands ) ) ? $brands[0]->name : 'Technology';
            $stock_schema = ( false !== stripos( $availability, 'out of stock' ) ) ? 'https://schema.org/OutOfStock' : 'https://schema.org/InStock';

            $schemas[] = array(
                '@context'    => 'https://schema.org',
                '@type'       => 'Product',
                'name'        => $device_name . ' Price in Bangladesh',
                'brand'       => array( '@type' => 'Brand', 'name' => $brand_name ),
                'description' => $quick_specs ?: "Verified price for {$device_name} in Bangladesh.",
                'image'       => get_the_post_thumbnail_url( $post_id, 'large' ) ?: ( $site_url . 'wp-content/plugins/hackersshikkhok-core/assets/images/icon-256x256.png' ),
                'offers'      => array(
                    '@type'           => 'Offer',
                    'price'           => $clean_price,
                    'priceCurrency'   => 'BDT',
                    'priceValidUntil' => gmdate( 'Y-m-d', strtotime( '+30 days' ) ),
                    'availability'    => $stock_schema,
                    'itemCondition'   => 'https://schema.org/NewCondition',
                    'url'             => get_permalink( $post_id ),
                    'description'     => "Verified price: {$raw_bdt} as of {$verified_date} via {$source_note}.",
                ),
            );
        }

        // 6. Tech News: NewsArticle Schema
        if ( is_singular( 'tech_news' ) && $post_id ) {
            $headline    = get_post_meta( $post_id, '_hs_news_headline', true ) ?: get_the_title( $post_id );
            $subheadline = get_post_meta( $post_id, '_hs_news_subheadline', true ) ?: wp_strip_all_tags( get_the_excerpt( $post_id ) );
            $author_name = get_the_author_meta( 'display_name', (int) get_post_field( 'post_author', $post_id ) ) ?: 'HackersShikkhok Tech Intelligence';

            $schemas[] = array(
                '@context'         => 'https://schema.org',
                '@type'            => 'NewsArticle',
                'headline'         => $headline,
                'description'      => $subheadline,
                'image'            => array( get_the_post_thumbnail_url( $post_id, 'large' ) ?: ( $site_url . 'wp-content/plugins/hackersshikkhok-core/assets/images/icon-256x256.png' ) ),
                'datePublished'    => get_the_date( 'c', $post_id ),
                'dateModified'     => get_the_modified_date( 'c', $post_id ),
                'mainEntityOfPage' => array( '@type' => 'WebPage', '@id' => get_permalink( $post_id ) ),
                'author'           => array( '@type' => 'Person', 'name' => $author_name ),
                'publisher'        => array(
                    '@type' => 'Organization',
                    'name'  => 'HackersShikkhok',
                    'logo'  => array( '@type' => 'ImageObject', 'url' => $site_url . 'wp-content/plugins/hackersshikkhok-core/assets/images/icon-256x256.png' ),
                ),
            );
        }

        // 7A. Single Dedicated Tool Schema (SoftwareApplication + HowTo + FAQPage)
        if ( $tool_ctx['is_single_tool'] && ! empty( $tool_ctx['tool'] ) ) {
            $tool       = $tool_ctx['tool'];
            $tool_slug  = $tool_ctx['slug'];
            $tool_name  = (string) ( $tool['name'] ?? 'Developer Tool' );
            $tool_desc  = (string) ( $tool['short_desc'] ?? 'Privacy-first browser tool by HackersShikkhok.' );
            $docs       = VerifiedToolsCatalog::get_tool_documentation( $tool );
            $svg_banner = home_url( '/wp-json/hackersshikkhok/v1/tools/banner/' . sanitize_key( $tool_slug ) );
            $rev        = class_exists( ToolFactory::class ) ? ToolFactory::get_tool_reviews( $tool_slug ) : array( 'avg_rating' => 0, 'review_count' => 0 );

            $app_schema = array(
                '@context'               => 'https://schema.org',
                '@type'                  => 'SoftwareApplication',
                'name'                   => (string) ( $docs['hero_title'] ?? $tool_name ),
                'url'                    => $tool_ctx['url'],
                'applicationCategory'    => 'DeveloperApplication',
                'applicationSubCategory' => VerifiedToolsCatalog::get_pillar_label( VerifiedToolsCatalog::resolve_pillar_slug( $tool_slug, (string) ( $tool['category'] ?? '' ) ) ),
                'operatingSystem'        => 'All Modern Web Browsers (Android, iOS, Windows, macOS, Linux)',
                'browserRequirements'    => 'Requires JavaScript and HTML5.',
                'description'            => $tool_desc,
                'image'                  => $svg_banner,
                'screenshot'             => $svg_banner,
                'featureList'            => (array) ( $docs['specs'] ?? array( '100% Free Online Utility', 'Zero Server Uploads', 'UTF-8 Supported' ) ),
                'offers'                 => array(
                    '@type'         => 'Offer',
                    'price'         => '0',
                    'priceCurrency' => 'USD',
                    'availability'  => 'https://schema.org/InStock',
                ),
                'author'                 => array(
                    '@type' => 'Organization',
                    'name'  => 'HackersShikkhok',
                    'url'   => $site_url,
                ),
            );
            if ( ! empty( $rev['review_count'] ) && (int) $rev['review_count'] > 0 ) {
                $app_schema['aggregateRating'] = array(
                    '@type'       => 'AggregateRating',
                    'ratingValue' => (string) $rev['avg_rating'],
                    'reviewCount' => (string) $rev['review_count'],
                    'bestRating'  => '5',
                    'worstRating' => '1',
                );
            }
            $schemas[] = $app_schema;

            if ( ! empty( $docs['how_to_steps'] ) && is_array( $docs['how_to_steps'] ) ) {
                $steps = array();
                foreach ( array_values( $docs['how_to_steps'] ) as $s_i => $step_txt ) {
                    $steps[] = array(
                        '@type'    => 'HowToStep',
                        'position' => $s_i + 1,
                        'text'     => $step_txt,
                    );
                }
                $schemas[] = array(
                    '@context'    => 'https://schema.org',
                    '@type'       => 'HowTo',
                    'name'        => 'How to Use ' . $tool_name,
                    'description' => $tool_desc,
                    'step'        => $steps,
                );
            }

            if ( ! empty( $docs['faqs'] ) && is_array( $docs['faqs'] ) ) {
                $schemas[] = array(
                    '@context'   => 'https://schema.org',
                    '@type'      => 'FAQPage',
                    'mainEntity' => array_map( static fn( array $fq ) => array(
                        '@type'          => 'Question',
                        'name'           => $fq['q'],
                        'acceptedAnswer' => array( '@type' => 'Answer', 'text' => $fq['a'] ),
                    ), $docs['faqs'] ),
                );
            }
        }

        // 7B. Tools Hub Directory Schema (CollectionPage + ItemList + FAQPage)
        if ( $tool_ctx['is_hub'] ) {
            $verified   = class_exists( UniversalToolRegistry::class ) ? UniversalToolRegistry::get_verified_tools() : array();
            $tool_count = count( $verified );
            $list_items = array();
            $pos        = 1;
            foreach ( VerifiedToolsCatalog::get_most_used_ids() as $mid ) {
                if ( isset( $verified[ $mid ] ) ) {
                    $list_items[] = array(
                        '@type'    => 'ListItem',
                        'position' => $pos++,
                        'name'     => (string) ( $verified[ $mid ]['name'] ?? $mid ),
                        'url'      => home_url( '/tools/' . rawurlencode( $mid ) . '/' ),
                    );
                }
            }

            $schemas[] = array(
                '@context'    => 'https://schema.org',
                '@type'       => 'CollectionPage',
                'name'        => "HackersShikkhok Tools — {$tool_count} Free Online Developer & Security Utilities",
                'url'         => home_url( '/tools/' ),
                'description' => "Bangladesh's largest free online developer and cybersecurity toolbox with {$tool_count} browser-native utilities, zero signup, and UTF-8 support.",
                'mainEntity'  => array(
                    '@type'           => 'ItemList',
                    'numberOfItems'   => $tool_count,
                    'itemListElement' => $list_items,
                ),
            );

            $schemas[] = array(
                '@context'   => 'https://schema.org',
                '@type'      => 'FAQPage',
                'mainEntity' => array(
                    array( '@type' => 'Question', 'name' => 'Are HackersShikkhok tools completely free to use?', 'acceptedAnswer' => array( '@type' => 'Answer', 'text' => "Yes. All {$tool_count} verified tools are 100% free with unlimited runs and zero paywalls." ) ),
                    array( '@type' => 'Question', 'name' => 'Does HackersShikkhok upload my files or text to any server?', 'acceptedAnswer' => array( '@type' => 'Answer', 'text' => 'No. Text, JSON, passwords, hashes, Base64, CIDR subnets, and .txt creation execute locally in browser RAM.' ) ),
                    array( '@type' => 'Question', 'name' => 'Do these tools support Bengali text and Unicode?', 'acceptedAnswer' => array( '@type' => 'Answer', 'text' => 'Yes. All text and file creation tools support full UTF-8 across English and Bengali.' ) ),
                ),
            );
        }

        // 8. Community Forum Q&A: QAPage Schema
        if ( is_singular( 'hs_question' ) && $post_id ) {
            $q_title    = get_the_title( $post_id );
            $q_body     = wp_strip_all_tags( (string) get_post_field( 'post_content', $post_id ) );
            $q_votes    = (int) ( get_post_meta( $post_id, '_hs_question_votes', true ) ?: 0 );
            $accepted   = (int) get_post_meta( $post_id, '_hs_accepted_answer_id', true );
            $author_n   = get_the_author_meta( 'display_name', (int) get_post_field( 'post_author', $post_id ) ) ?: 'Member';
            $comments   = get_comments( array( 'post_id' => $post_id, 'status' => 'approve', 'orderby' => 'comment_date', 'order' => 'ASC' ) );

            $accepted_schema  = null;
            $suggested_schema = array();
            foreach ( $comments as $cm ) {
                $ans = array(
                    '@type'       => 'Answer',
                    'text'        => wp_strip_all_tags( (string) $cm->comment_content ),
                    'dateCreated' => gmdate( 'c', strtotime( (string) $cm->comment_date_gmt ) ),
                    'upvoteCount' => (int) ( get_comment_meta( (int) $cm->comment_ID, '_hs_answer_votes', true ) ?: 0 ),
                    'url'         => get_comment_link( $cm ),
                    'author'      => array( '@type' => 'Person', 'name' => $cm->comment_author ?: 'Community Member' ),
                );
                if ( (int) $cm->comment_ID === $accepted && null === $accepted_schema ) {
                    $accepted_schema = $ans;
                } else {
                    $suggested_schema[] = $ans;
                }
            }

            $main_q = array(
                '@type'       => 'Question',
                'name'        => $q_title,
                'text'        => $q_body ?: $q_title,
                'answerCount' => count( $comments ),
                'upvoteCount' => max( 0, $q_votes ),
                'dateCreated' => get_the_date( 'c', $post_id ),
                'author'      => array( '@type' => 'Person', 'name' => $author_n ),
            );
            if ( null !== $accepted_schema ) {
                $main_q['acceptedAnswer'] = $accepted_schema;
            }
            if ( ! empty( $suggested_schema ) ) {
                $main_q['suggestedAnswer'] = array_slice( $suggested_schema, 0, 8 );
            }

            $schemas[] = array(
                '@context'   => 'https://schema.org',
                '@type'      => 'QAPage',
                'mainEntity' => $main_q,
            );
        }

        // 9. Course Schema (Academy)
        if ( is_singular( 'hs_course' ) && $post_id ) {
            $course_name = get_the_title( $post_id );
            $course_desc = wp_strip_all_tags( get_the_excerpt( $post_id ) )
                ?: 'Hands-on practical ethical hacking and cybersecurity course with interactive labs by HackersShikkhok.';

            $schemas[] = array(
                '@context'                     => 'https://schema.org',
                '@type'                        => 'Course',
                'name'                         => $course_name,
                'description'                  => $course_desc,
                'provider'                     => array( '@type' => 'Organization', 'name' => 'HackersShikkhok Cyber Academy', 'sameAs' => $site_url ),
                'educationalCredentialAwarded' => 'HackersShikkhok Certified Ethical Hacker & Security Engineer Certificate',
                'educationalLevel'             => 'Beginner to Advanced Professional',
                'inLanguage'                   => array( 'bn', 'en' ),
                'offers'                       => array(
                    '@type'         => 'Offer',
                    'price'         => '0',
                    'priceCurrency' => 'BDT',
                    'availability'  => 'https://schema.org/InStock',
                ),
            );
        }

        // 10. TechArticle Schema (editorial posts, tutorials, cyber labs, troubleshooting, projects)
        if ( is_singular( array( 'post', 'tutorials', 'cyber', 'troubleshooting', 'projects' ) ) && $post_id ) {
            $author_name    = get_the_author_meta( 'display_name', (int) get_post_field( 'post_author', $post_id ) ) ?: 'HackersShikkhok Editorial';
            $article_schema = array(
                '@context'         => 'https://schema.org',
                '@type'            => 'TechArticle',
                'headline'         => get_the_title( $post_id ),
                'description'      => wp_strip_all_tags( get_the_excerpt( $post_id ) ) ?: get_the_title( $post_id ),
                'datePublished'    => get_the_date( 'c', $post_id ),
                'dateModified'     => get_the_modified_date( 'c', $post_id ),
                'mainEntityOfPage' => array( '@type' => 'WebPage', '@id' => get_permalink( $post_id ) ),
                'author'           => array( '@type' => 'Person', 'name' => $author_name ),
                'publisher'        => array( '@type' => 'Organization', 'name' => 'HackersShikkhok', 'url' => $site_url ),
            );
            $a_avg   = (float) get_post_meta( $post_id, '_hs_article_rating_avg', true );
            $a_count = (int) get_post_meta( $post_id, '_hs_article_rating_count', true );
            if ( $a_count > 0 && $a_avg > 0 ) {
                $article_schema['aggregateRating'] = array(
                    '@type'       => 'AggregateRating',
                    'ratingValue' => number_format( $a_avg, 2, '.', '' ),
                    'ratingCount' => (string) $a_count,
                    'bestRating'  => '5',
                    'worstRating' => '1',
                );
            }
            $schemas[] = $article_schema;
        }

        foreach ( $schemas as $item ) {
            echo '<script type="application/ld+json">' . wp_json_encode( $item, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . "</script>\n";
        }
    }

    /**
     * Build Google BreadcrumbList Schema
     *
     * @param array<string,mixed> $tool_ctx
     */
    private static function build_breadcrumbs_schema( array $tool_ctx ): array {
        $site_url = home_url( '/' );
        $items    = array(
            array(
                '@type'    => 'ListItem',
                'position' => 1,
                'name'     => 'Home',
                'item'     => $site_url,
            ),
        );

        if ( ! empty( $tool_ctx['is_single_tool'] ) && ! empty( $tool_ctx['tool'] ) ) {
            $t_id   = (string) $tool_ctx['slug'];
            $t_name = (string) ( $tool_ctx['tool']['name'] ?? $t_id );
            $pillar = VerifiedToolsCatalog::resolve_pillar_slug( $t_id, (string) ( $tool_ctx['tool']['category'] ?? '' ) );
            $p_lbl  = VerifiedToolsCatalog::get_pillar_label( $pillar );

            $items[] = array( '@type' => 'ListItem', 'position' => 2, 'name' => 'Tools', 'item' => $site_url . 'tools/' );
            $items[] = array( '@type' => 'ListItem', 'position' => 3, 'name' => $p_lbl, 'item' => $site_url . 'tools/?cat=' . rawurlencode( $pillar ) );
            $items[] = array( '@type' => 'ListItem', 'position' => 4, 'name' => $t_name, 'item' => $tool_ctx['url'] );
        } elseif ( ! empty( $tool_ctx['is_hub'] ) ) {
            $items[] = array( '@type' => 'ListItem', 'position' => 2, 'name' => 'Tools', 'item' => $site_url . 'tools/' );
        } elseif ( is_singular( 'device_review' ) ) {
            $items[] = array( '@type' => 'ListItem', 'position' => 2, 'name' => 'Device Reviews', 'item' => $site_url . 'device-reviews/' );
            $items[] = array( '@type' => 'ListItem', 'position' => 3, 'name' => get_the_title(), 'item' => get_permalink() );
        } elseif ( is_singular( 'device_price' ) ) {
            $items[] = array( '@type' => 'ListItem', 'position' => 2, 'name' => 'Device Prices', 'item' => $site_url . 'device-prices/' );
            $items[] = array( '@type' => 'ListItem', 'position' => 3, 'name' => get_the_title(), 'item' => get_permalink() );
        } elseif ( is_singular( 'tech_news' ) ) {
            $items[] = array( '@type' => 'ListItem', 'position' => 2, 'name' => 'Tech News', 'item' => $site_url . 'tech-news/' );
            $items[] = array( '@type' => 'ListItem', 'position' => 3, 'name' => get_the_title(), 'item' => get_permalink() );
        } elseif ( is_singular( 'hs_course' ) ) {
            $items[] = array( '@type' => 'ListItem', 'position' => 2, 'name' => 'Academy Courses', 'item' => $site_url . 'academy/' );
            $items[] = array( '@type' => 'ListItem', 'position' => 3, 'name' => get_the_title(), 'item' => get_permalink() );
        } elseif ( is_singular( 'hs_question' ) ) {
            $items[] = array( '@type' => 'ListItem', 'position' => 2, 'name' => 'Community Q&A', 'item' => $site_url . 'forum/' );
            $items[] = array( '@type' => 'ListItem', 'position' => 3, 'name' => get_the_title(), 'item' => get_permalink() );
        }

        if ( count( $items ) <= 1 ) {
            return array();
        }

        return array(
            '@context'        => 'https://schema.org',
            '@type'           => 'BreadcrumbList',
            'itemListElement' => $items,
        );
    }

    /**
     * Render OpenGraph, Twitter & Meta Description Tags
     */
    public static function render_meta_and_opengraph(): void {
        if ( is_admin() || is_feed() || is_trackback() ) {
            return;
        }
        if ( class_exists( __NAMESPACE__ . '\SeoEngine' ) && SeoEngine::has_external_seo_plugin() ) {
            return;
        }

        $tool_count = class_exists( UniversalToolRegistry::class )
            ? max( 1, count( UniversalToolRegistry::get_verified_tools() ) )
            : 118;

        $tool_ctx    = self::resolve_active_tool_context();
        $post_id     = is_singular() ? (int) get_the_ID() : 0;
        $site_name   = 'HackersShikkhok';
        $og_title    = wp_get_document_title();
        $og_type     = 'website';
        $meta_desc   = "HackersShikkhok — Bangladesh's Cybersecurity Academy, Community Q&A, Device Reviews, and {$tool_count} Free Browser Developer Tools.";
        $og_image    = home_url( '/wp-content/plugins/hackersshikkhok-core/assets/images/og-preview.png' );
        $req_path    = trim( (string) ( $GLOBALS['wp']->request ?? '' ), '/' );
        $current_url = '' !== $req_path ? home_url( '/' . $req_path . '/' ) : home_url( '/' );

        if ( $tool_ctx['is_single_tool'] && ! empty( $tool_ctx['tool'] ) ) {
            $slug        = $tool_ctx['slug'];
            $t_name      = (string) ( $tool_ctx['tool']['name'] ?? $slug );
            $t_desc      = (string) ( $tool_ctx['tool']['short_desc'] ?? '' );
            $current_url = $tool_ctx['url'];
            $og_image    = home_url( '/wp-json/hackersshikkhok/v1/tools/banner/' . sanitize_key( $slug ) );
            if ( 'text-to-file' === $slug ) {
                $meta_desc = 'Make and download a .txt file online directly in your browser. Zero server uploads, auto-saved drafts, full UTF-8 Bengali & English support.';
            } else {
                $meta_desc = $t_desc ?: "Use {$t_name} online for free inside your browser with zero uploads and instant deterministic results on HackersShikkhok.";
            }
        } elseif ( $tool_ctx['is_hub'] ) {
            $current_url = home_url( '/tools/' );
            $meta_desc   = "Explore {$tool_count} free online developer, text, encoding, network, and cybersecurity tools on HackersShikkhok. Runs locally in your browser with zero uploads.";
        } elseif ( $post_id ) {
            $custom_desc = get_post_meta( $post_id, '_hs_seo_custom_desc', true );
            if ( ! empty( $custom_desc ) ) {
                $meta_desc = (string) $custom_desc;
            } elseif ( has_excerpt( $post_id ) ) {
                $meta_desc = wp_strip_all_tags( (string) get_the_excerpt( $post_id ) );
            }
            $permalink = get_permalink( $post_id );
            if ( $permalink ) {
                $current_url = (string) $permalink;
            }
            if ( has_post_thumbnail( $post_id ) ) {
                $thumb = get_the_post_thumbnail_url( $post_id, 'large' );
                if ( $thumb ) {
                    $og_image = $thumb;
                }
            }
            if ( is_singular( 'device_review' ) || is_singular( 'tech_news' ) ) {
                $og_type = 'article';
            } elseif ( is_singular( 'device_price' ) ) {
                $og_type = 'product';
            }
        }

        echo '<meta name="description" content="' . esc_attr( wp_trim_words( $meta_desc, 28, '...' ) ) . '" />' . "\n";
        echo '<meta property="og:type" content="' . esc_attr( $og_type ) . '" />' . "\n";
        echo '<meta property="og:title" content="' . esc_attr( $og_title ) . '" />' . "\n";
        echo '<meta property="og:description" content="' . esc_attr( wp_trim_words( $meta_desc, 28, '...' ) ) . '" />' . "\n";
        echo '<meta property="og:url" content="' . esc_url( $current_url ) . '" />' . "\n";
        echo '<meta property="og:site_name" content="' . esc_attr( $site_name ) . '" />' . "\n";
        echo '<meta property="og:image" content="' . esc_url( $og_image ) . '" />' . "\n";
        echo '<meta name="twitter:card" content="summary_large_image" />' . "\n";
        echo '<meta name="twitter:site" content="@HackersShikkhok" />' . "\n";
        echo '<meta name="twitter:title" content="' . esc_attr( $og_title ) . '" />' . "\n";
        echo '<meta name="twitter:description" content="' . esc_attr( wp_trim_words( $meta_desc, 28, '...' ) ) . '" />' . "\n";
        echo '<meta name="twitter:image" content="' . esc_url( $og_image ) . '" />' . "\n";
    }

    /**
     * High-Intent SEO Title Optimizer
     */
    public static function optimize_high_intent_search_title( array $title_parts ): array {
        $site_name = 'HackersShikkhok';
        $tool_ctx  = self::resolve_active_tool_context();

        if ( $tool_ctx['is_single_tool'] && ! empty( $tool_ctx['tool'] ) ) {
            $slug = $tool_ctx['slug'];
            if ( 'text-to-file' === $slug ) {
                $title_parts['title'] = 'Make a TXT File in Your Browser — Free Online TXT File Maker | ' . $site_name;
            } else {
                $docs  = VerifiedToolsCatalog::get_tool_documentation( $tool_ctx['tool'] );
                $ht    = (string) ( $docs['hero_title'] ?? ( $tool_ctx['tool']['name'] ?? 'Developer Tool' ) );
                $title_parts['title'] = $ht . ' — Free Online Tool (100% Browser Privacy) | ' . $site_name;
            }
            unset( $title_parts['site'] );
            return $title_parts;
        }

        if ( $tool_ctx['is_hub'] ) {
            $tool_count = class_exists( UniversalToolRegistry::class )
                ? max( 1, count( UniversalToolRegistry::get_verified_tools() ) )
                : 118;
            if ( ! empty( $tool_ctx['hub_view'] ) ) {
                $view_label = ucfirst( (string) $tool_ctx['hub_view'] );
                $title_parts['title'] = "{$view_label} Online Developer Tools ({$tool_count}+) | " . $site_name;
            } elseif ( ! empty( $tool_ctx['hub_cat'] ) ) {
                $cat_label = ucwords( str_replace( array( '-', '_' ), ' ', (string) $tool_ctx['hub_cat'] ) );
                $title_parts['title'] = "{$cat_label} — Free Online Browser Tools | " . $site_name;
            } else {
                $title_parts['title'] = "HackersShikkhok Tools — {$tool_count} Free Online Tools (Bangladesh & Global) | " . $site_name;
            }
            unset( $title_parts['site'] );
            return $title_parts;
        }

        $fac_slug = sanitize_key( (string) get_query_var( 'hs_faculty_slug' ) );
        if ( '' !== $fac_slug ) {
            $fac_label = ucwords( str_replace( array( '-', '_' ), ' ', $fac_slug ) );
            $title_parts['title'] = "{$fac_label} Courses — Cybersecurity Academy | " . $site_name;
            unset( $title_parts['site'] );
            return $title_parts;
        }

        $post_id = is_singular() ? (int) get_the_ID() : 0;

        if ( $post_id ) {
            $custom_title = get_post_meta( $post_id, '_hs_seo_custom_title', true );
            if ( ! empty( $custom_title ) ) {
                $title_parts['title'] = (string) $custom_title;
                unset( $title_parts['site'] );
                return $title_parts;
            }
        }

        if ( is_singular( 'device_review' ) && $post_id ) {
            $dev_name             = get_post_meta( $post_id, '_hs_device_name', true ) ?: get_the_title( $post_id );
            $tpl                  = get_option( 'hs_seo_title_review', '{name} Review: Features, Pros, Cons & Verdict | ' . $site_name );
            $title_parts['title'] = str_replace( array( '{name}', '{site_name}' ), array( $dev_name, $site_name ), $tpl );
            unset( $title_parts['site'] );
        } elseif ( is_singular( 'device_price' ) && $post_id ) {
            $dev_name             = get_post_meta( $post_id, '_hs_price_device_name', true ) ?: get_the_title( $post_id );
            $bdt                  = (string) get_post_meta( $post_id, '_hs_price_bdt', true ) ?: '';
            $tpl                  = get_option( 'hs_seo_title_price', '{name} Price in Bangladesh: Variants & Specs | ' . $site_name );
            $title_parts['title'] = str_replace( array( '{name}', '{price}', '{site_name}' ), array( $dev_name, $bdt, $site_name ), $tpl );
            unset( $title_parts['site'] );
        } elseif ( is_singular( 'tech_news' ) && $post_id ) {
            $headline             = get_the_title( $post_id );
            $tpl                  = get_option( 'hs_seo_title_news', '{title}: Features & Launch Details | ' . $site_name );
            $title_parts['title'] = str_replace( array( '{title}', '{site_name}' ), array( $headline, $site_name ), $tpl );
            unset( $title_parts['site'] );
        } elseif ( is_singular( 'tutorials' ) && $post_id ) {
            $t                    = get_the_title( $post_id );
            $tpl                  = get_option( 'hs_seo_title_tutorial', '{title}: Beginner\'s Guide | ' . $site_name );
            $title_parts['title'] = str_replace( array( '{title}', '{site_name}' ), array( $t, $site_name ), $tpl );
            unset( $title_parts['site'] );
        } elseif ( is_singular( 'hs_course' ) ) {
            $title_parts['title'] = ( $title_parts['title'] ?? '' ) . ' — Free Cybersecurity Academy Course';
        } elseif ( is_singular( 'hs_question' ) ) {
            $title_parts['title'] = ( $title_parts['title'] ?? '' ) . ' — Community Q&A | ' . $site_name;
            unset( $title_parts['site'] );
        }

        return $title_parts;
    }
}