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

        if ( '' !== $requested_slug ) {
            $verified = class_exists( UniversalToolRegistry::class )
                ? UniversalToolRegistry::get_verified_tools()
                : array();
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
     * Render Google Rich-Result compliant JSON-LD schemas (Single Unified @graph in `<head>`).
     */
    public static function render_google_compliant_schema(): void {
        if ( is_admin() || is_feed() || is_trackback() ) {
            return;
        }
        if ( class_exists( __NAMESPACE__ . '\SeoEngine' ) && SeoEngine::has_external_seo_plugin() ) {
            return;
        }

        $site_url   = home_url( '/' );
        $logo_url   = $site_url . 'wp-content/plugins/hackersshikkhok-core/assets/images/icon-256x256.png';
        $og_default = $site_url . 'wp-content/plugins/hackersshikkhok-core/assets/images/og-preview.png';
        $tool_ctx   = self::resolve_active_tool_context();
        $post_id    = is_singular() ? (int) get_the_ID() : 0;

        $org_id       = $site_url . '#organization';
        $website_id   = $site_url . '#website';
        $current_url  = self::resolve_current_canonical_url( $tool_ctx, $post_id, $site_url );
        $webpage_id   = $current_url . '#webpage';
        $breadcrumb_id = $current_url . '#breadcrumb';

        $graph = array();

        // 1. Organization Node
        $graph[] = array(
            '@type'         => 'Organization',
            '@id'           => $org_id,
            'name'          => 'HackersShikkhok',
            'alternateName' => 'HackersShikkhok Cybersecurity Academy & Developer Tools',
            'url'           => $site_url,
            'logo'          => array(
                '@type'      => 'ImageObject',
                '@id'        => $site_url . '#logo',
                'url'        => $logo_url,
                'contentUrl' => $logo_url,
                'width'      => 256,
                'height'     => 256,
                'caption'    => 'HackersShikkhok Logo',
            ),
            'image'         => array( '@id' => $site_url . '#logo' ),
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

        // 2. WebSite Node with SearchAction
        $graph[] = array(
            '@type'           => 'WebSite',
            '@id'             => $website_id,
            'url'             => $site_url,
            'name'            => 'HackersShikkhok',
            'inLanguage'      => array( 'en', 'bn' ),
            'publisher'       => array( '@id' => $org_id ),
            'potentialAction' => array(
                '@type'       => 'SearchAction',
                'target'      => array(
                    '@type'       => 'EntryPoint',
                    'urlTemplate' => $site_url . '?s={search_term_string}',
                ),
                'query-input' => 'required name=search_term_string',
            ),
        );

        // 3. BreadcrumbList Node
        $breadcrumbs = self::build_breadcrumbs_schema( $tool_ctx, $breadcrumb_id );
        if ( ! empty( $breadcrumbs ) ) {
            unset( $breadcrumbs['@context'] );
            $graph[] = $breadcrumbs;
        }

        // 4. WebPage / CollectionPage / AboutPage / ContactPage Node
        $webpage_type = 'WebPage';
        if ( is_page( 'about-us' ) ) {
            $webpage_type = 'AboutPage';
        } elseif ( is_page( 'contact-us' ) ) {
            $webpage_type = 'ContactPage';
        } elseif ( ! empty( $tool_ctx['is_hub'] ) || is_front_page() || is_home() || is_archive() || is_category() || is_tag() || is_tax() ) {
            $webpage_type = 'CollectionPage';
        }

        $webpage_node = array(
            '@type'      => $webpage_type,
            '@id'        => $webpage_id,
            'url'        => $current_url,
            'name'       => wp_get_document_title(),
            'isPartOf'   => array( '@id' => $website_id ),
            'inLanguage' => self::detect_content_language( $post_id ),
        );
        if ( ! empty( $breadcrumbs ) ) {
            $webpage_node['breadcrumb'] = array( '@id' => $breadcrumb_id );
        }
        if ( 'AboutPage' === $webpage_type || 'ContactPage' === $webpage_type ) {
            $webpage_node['mainEntity'] = array( '@id' => $org_id );
        }
        if ( $post_id ) {
            $webpage_node['datePublished'] = get_the_date( 'c', $post_id );
            $webpage_node['dateModified']  = get_the_modified_date( 'c', $post_id );
        }

        // 5. Device Review: Product + Review Schema
        if ( is_singular( 'device_review' ) && $post_id ) {
            $device_name = (string) ( get_post_meta( $post_id, '_hs_device_name', true ) ?: get_the_title( $post_id ) );
            $verdict     = (string) ( get_post_meta( $post_id, '_hs_review_verdict', true ) ?: wp_strip_all_tags( get_the_excerpt( $post_id ) ) );
            $score       = (float) ( get_post_meta( $post_id, '_hs_score_overall', true ) ?: 8.8 );
            $pros_raw    = (string) get_post_meta( $post_id, '_hs_review_pros', true );
            $cons_raw    = (string) get_post_meta( $post_id, '_hs_review_cons', true );

            $pros_items = array_values( array_filter( array_map( 'trim', explode( "\n", $pros_raw ) ) ) );
            $cons_items = array_values( array_filter( array_map( 'trim', explode( "\n", $cons_raw ) ) ) );

            $brands     = get_the_terms( $post_id, 'device_brand' );
            $brand_name = ( ! empty( $brands ) && ! is_wp_error( $brands ) ) ? (string) $brands[0]->name : 'Technology';
            $author_id  = (int) get_post_field( 'post_author', $post_id );
            $img_obj    = self::resolve_post_image_object( $post_id, $og_default );

            $review_node = array(
                '@type'         => 'Review',
                '@id'           => $current_url . '#review',
                'name'          => get_the_title( $post_id ),
                'reviewRating'  => array(
                    '@type'       => 'Rating',
                    'ratingValue' => number_format( max( 1.0, min( 10.0, $score ) ), 1, '.', '' ),
                    'bestRating'  => '10',
                    'worstRating' => '1',
                ),
                'author'        => self::resolve_person_node( $author_id, 'HackersShikkhok Editorial Team', $site_url ),
                'publisher'     => array( '@id' => $org_id ),
                'datePublished' => get_the_date( 'c', $post_id ),
                'dateModified'  => get_the_modified_date( 'c', $post_id ),
                'reviewBody'    => $verdict ?: wp_strip_all_tags( get_the_content( null, false, $post_id ) ),
            );
            if ( ! empty( $pros_items ) ) {
                $review_node['positiveNotes'] = array(
                    '@type'           => 'ItemList',
                    'itemListElement' => array_map(
                        static fn( string $text, int $idx ): array => array( '@type' => 'ListItem', 'position' => $idx + 1, 'name' => $text ),
                        $pros_items,
                        array_keys( $pros_items )
                    ),
                );
            }
            if ( ! empty( $cons_items ) ) {
                $review_node['negativeNotes'] = array(
                    '@type'           => 'ItemList',
                    'itemListElement' => array_map(
                        static fn( string $text, int $idx ): array => array( '@type' => 'ListItem', 'position' => $idx + 1, 'name' => $text ),
                        $cons_items,
                        array_keys( $cons_items )
                    ),
                );
            }

            $product_id = $current_url . '#product';
            $graph[]    = array(
                '@type'       => 'Product',
                '@id'         => $product_id,
                'name'        => $device_name,
                'brand'       => array( '@type' => 'Brand', 'name' => $brand_name ),
                'category'    => self::resolve_article_section( $post_id, 'Consumer Electronics' ),
                'description' => $verdict ?: "In-depth technical review of {$device_name} by HackersShikkhok.",
                'image'       => $img_obj['url'],
                'url'         => $current_url,
                'review'      => $review_node,
            );
            $webpage_node['mainEntity'] = array( '@id' => $product_id );
        }

        // 6. Device Price: Product + Offer Schema
        elseif ( is_singular( 'device_price' ) && $post_id ) {
            $device_name   = (string) ( get_post_meta( $post_id, '_hs_price_device_name', true ) ?: get_the_title( $post_id ) );
            $raw_bdt       = (string) get_post_meta( $post_id, '_hs_price_bdt', true );
            $clean_price   = preg_replace( '/[^0-9]/', '', $raw_bdt ) ?: '0';
            $availability  = (string) get_post_meta( $post_id, '_hs_price_availability', true );
            $verified_date = (string) ( get_post_meta( $post_id, '_hs_price_last_verified', true ) ?: current_time( 'Y-m-d' ) );
            $source_note   = (string) ( get_post_meta( $post_id, '_hs_price_source', true ) ?: 'Official Brand Retail Outlets' );
            $quick_specs   = (string) get_post_meta( $post_id, '_hs_price_quick_specs', true );

            $brands       = get_the_terms( $post_id, 'device_brand' );
            $brand_name   = ( ! empty( $brands ) && ! is_wp_error( $brands ) ) ? (string) $brands[0]->name : 'Technology';
            $stock_schema = ( false !== stripos( $availability, 'out of stock' ) ) ? 'https://schema.org/OutOfStock' : 'https://schema.org/InStock';
            $img_obj      = self::resolve_post_image_object( $post_id, $og_default );
            $product_id   = $current_url . '#product';

            $offer = array(
                '@type'           => 'Offer',
                'price'           => $clean_price,
                'priceCurrency'   => 'BDT',
                'priceValidUntil' => gmdate( 'Y-m-d', strtotime( '+30 days' ) ),
                'availability'    => $stock_schema,
                'itemCondition'   => 'https://schema.org/NewCondition',
                'url'             => $current_url,
                'seller'          => array( '@type' => 'Organization', 'name' => $source_note ),
                'description'     => "Verified price: {$raw_bdt} as of {$verified_date} via {$source_note}.",
            );

            $graph[] = array(
                '@type'       => 'Product',
                '@id'         => $product_id,
                'name'        => $device_name . ' Price in Bangladesh',
                'brand'       => array( '@type' => 'Brand', 'name' => $brand_name ),
                'category'    => self::resolve_article_section( $post_id, 'Device Pricing' ),
                'description' => $quick_specs ?: "Verified price for {$device_name} in Bangladesh.",
                'image'       => $img_obj['url'],
                'url'         => $current_url,
                'offers'      => $offer,
            );
            $webpage_node['mainEntity'] = array( '@id' => $product_id );
        }

        // 7. Tech News: NewsArticle Schema
        elseif ( is_singular( 'tech_news' ) && $post_id ) {
            $headline    = (string) ( get_post_meta( $post_id, '_hs_news_headline', true ) ?: get_the_title( $post_id ) );
            $subheadline = (string) ( get_post_meta( $post_id, '_hs_news_subheadline', true ) ?: wp_strip_all_tags( get_the_excerpt( $post_id ) ) );
            $author_id   = (int) get_post_field( 'post_author', $post_id );
            $img_obj     = self::resolve_post_image_object( $post_id, $og_default );
            $news_id     = $current_url . '#newsarticle';

            $graph[] = array(
                '@type'               => 'NewsArticle',
                '@id'                 => $news_id,
                'headline'            => wp_html_excerpt( $headline, 110, '' ),
                'description'         => $subheadline ?: $headline,
                'image'               => array( $img_obj ),
                'datePublished'       => get_the_date( 'c', $post_id ),
                'dateModified'        => get_the_modified_date( 'c', $post_id ),
                'articleSection'      => self::resolve_article_section( $post_id, 'Tech News' ),
                'wordCount'           => str_word_count( wp_strip_all_tags( (string) get_post_field( 'post_content', $post_id ) ) ),
                'inLanguage'          => self::detect_content_language( $post_id ),
                'isAccessibleForFree' => true,
                'mainEntityOfPage'    => array( '@id' => $webpage_id ),
                'author'              => self::resolve_person_node( $author_id, 'HackersShikkhok Tech Intelligence', $site_url ),
                'publisher'           => array( '@id' => $org_id ),
            );
            $webpage_node['mainEntity'] = array( '@id' => $news_id );
        }

        // 8A. Single Dedicated Tool Schema (SoftwareApplication + HowTo + FAQPage)
        elseif ( ! empty( $tool_ctx['is_single_tool'] ) && ! empty( $tool_ctx['tool'] ) ) {
            $tool       = $tool_ctx['tool'];
            $tool_slug  = (string) $tool_ctx['slug'];
            $tool_name  = (string) ( $tool['name'] ?? 'Developer Tool' );
            $tool_desc  = (string) ( $tool['short_desc'] ?? 'Privacy-first browser tool by HackersShikkhok.' );
            $docs       = VerifiedToolsCatalog::get_tool_documentation( $tool );
            $svg_banner = home_url( '/wp-json/hackersshikkhok/v1/tools/banner/' . sanitize_key( $tool_slug ) );
            $rev        = class_exists( ToolFactory::class ) ? ToolFactory::get_tool_reviews( $tool_slug ) : array( 'avg_rating' => 0, 'review_count' => 0 );
            $app_id     = $tool_ctx['url'] . '#software';

            $app_schema = array(
                '@type'                  => array( 'SoftwareApplication', 'WebApplication' ),
                '@id'                    => $app_id,
                'name'                   => (string) ( $docs['hero_title'] ?? $tool_name ),
                'url'                    => $tool_ctx['url'],
                'applicationCategory'    => 'DeveloperApplication',
                'applicationSubCategory' => VerifiedToolsCatalog::get_pillar_label( VerifiedToolsCatalog::resolve_pillar_slug( $tool_slug, (string) ( $tool['category'] ?? '' ) ) ),
                'operatingSystem'        => 'All Modern Web Browsers (Android, iOS, Windows, macOS, Linux)',
                'browserRequirements'    => 'Requires JavaScript and HTML5.',
                'description'            => $tool_desc,
                'isAccessibleForFree'    => true,
                'image'                  => $svg_banner,
                'screenshot'             => $svg_banner,
                'featureList'            => (array) ( $docs['specs'] ?? array( '100% Free Online Utility', 'Zero Server Uploads', 'UTF-8 Supported' ) ),
                'offers'                 => array(
                    '@type'         => 'Offer',
                    'price'         => '0',
                    'priceCurrency' => 'USD',
                    'availability'  => 'https://schema.org/InStock',
                ),
                'author'                 => array( '@id' => $org_id ),
                'publisher'              => array( '@id' => $org_id ),
                'mainEntityOfPage'       => array( '@id' => $webpage_id ),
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
            $graph[]                    = $app_schema;
            $webpage_node['mainEntity'] = array( '@id' => $app_id );

            if ( ! empty( $docs['how_to_steps'] ) && is_array( $docs['how_to_steps'] ) ) {
                $steps = array();
                foreach ( array_values( $docs['how_to_steps'] ) as $s_i => $step_txt ) {
                    $steps[] = array(
                        '@type'    => 'HowToStep',
                        'position' => $s_i + 1,
                        'text'     => $step_txt,
                    );
                }
                $graph[] = array(
                    '@type'       => 'HowTo',
                    '@id'         => $tool_ctx['url'] . '#howto',
                    'name'        => 'How to Use ' . $tool_name,
                    'description' => $tool_desc,
                    'step'        => $steps,
                );
            }

            if ( ! empty( $docs['faqs'] ) && is_array( $docs['faqs'] ) ) {
                $graph[] = array(
                    '@type'      => 'FAQPage',
                    '@id'        => $tool_ctx['url'] . '#faq',
                    'mainEntity' => array_map( static fn( array $fq ) => array(
                        '@type'          => 'Question',
                        'name'           => $fq['q'],
                        'acceptedAnswer' => array( '@type' => 'Answer', 'text' => $fq['a'] ),
                    ), $docs['faqs'] ),
                );
            }
        }

        // 8B. Tools Hub Directory Schema (CollectionPage + ItemList + FAQPage)
        elseif ( ! empty( $tool_ctx['is_hub'] ) ) {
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

            $webpage_node['name']        = "HackersShikkhok Tools — {$tool_count} Free Online Developer & Security Utilities";
            $webpage_node['description'] = "Free online developer and cybersecurity toolbox with {$tool_count} browser-native utilities, zero signup, and UTF-8 support.";
            $webpage_node['mainEntity']  = array(
                '@type'           => 'ItemList',
                'numberOfItems'   => $tool_count,
                'itemListElement' => $list_items,
            );

            $graph[] = array(
                '@type'      => 'FAQPage',
                '@id'        => $current_url . '#faq',
                'mainEntity' => array(
                    array( '@type' => 'Question', 'name' => 'Are HackersShikkhok tools completely free to use?', 'acceptedAnswer' => array( '@type' => 'Answer', 'text' => "Yes. All {$tool_count} verified tools are 100% free with unlimited runs and zero paywalls." ) ),
                    array( '@type' => 'Question', 'name' => 'Does HackersShikkhok upload my files or text to any server?', 'acceptedAnswer' => array( '@type' => 'Answer', 'text' => 'No. Text, JSON, passwords, hashes, Base64, CIDR subnets, and .txt creation execute locally in browser RAM.' ) ),
                    array( '@type' => 'Question', 'name' => 'Do these tools support Bengali text and Unicode?', 'acceptedAnswer' => array( '@type' => 'Answer', 'text' => 'Yes. All text and file creation tools support full UTF-8 across English and Bengali.' ) ),
                ),
            );
        }

        // 8C. Generated Apps & Browser Projects CPT (WebApplication)
        elseif ( is_singular( 'hs_generated_app' ) && $post_id ) {
            $author_id = (int) get_post_field( 'post_author', $post_id );
            $img_obj   = self::resolve_post_image_object( $post_id, $og_default );
            $app_id    = $current_url . '#webapp';

            $graph[] = array(
                '@type'               => 'WebApplication',
                '@id'                 => $app_id,
                'name'                => get_the_title( $post_id ),
                'url'                 => $current_url,
                'description'         => wp_strip_all_tags( get_the_excerpt( $post_id ) ) ?: get_the_title( $post_id ),
                'applicationCategory' => 'UtilitiesApplication',
                'operatingSystem'     => 'All Modern Web Browsers',
                'isAccessibleForFree' => true,
                'image'               => $img_obj['url'],
                'datePublished'       => get_the_date( 'c', $post_id ),
                'dateModified'        => get_the_modified_date( 'c', $post_id ),
                'offers'              => array(
                    '@type'         => 'Offer',
                    'price'         => '0',
                    'priceCurrency' => 'USD',
                    'availability'  => 'https://schema.org/InStock',
                ),
                'author'              => self::resolve_person_node( $author_id, 'HackersShikkhok App Studio', $site_url ),
                'publisher'           => array( '@id' => $org_id ),
            );
            $webpage_node['mainEntity'] = array( '@id' => $app_id );
        }

        // 9. Community Forum Discussions & Q&A (DiscussionForumPosting + QAPage for answers)
        elseif ( is_singular( array( 'hs_question', 'hs_tech_question' ) ) && $post_id ) {
            $q_title   = get_the_title( $post_id );
            $q_body    = wp_strip_all_tags( (string) get_post_field( 'post_content', $post_id ) );
            $q_votes   = (int) ( get_post_meta( $post_id, '_hs_question_votes', true ) ?: 0 );
            $q_views   = (int) ( get_post_meta( $post_id, 'hs_views_count', true ) ?: 0 );
            $q_type    = (string) ( get_post_meta( $post_id, '_hs_question_type', true ) ?: 'question' );
            $q_cat     = (string) ( get_post_meta( $post_id, '_hs_question_category', true ) ?: self::resolve_article_section( $post_id, 'Community Forum' ) );
            $accepted  = (int) get_post_meta( $post_id, '_hs_accepted_answer_id', true );
            $author_id = (int) get_post_field( 'post_author', $post_id );
            $comments  = get_comments( array(
                'post_id' => $post_id,
                'status'  => 'approve',
                'orderby' => 'comment_date',
                'order'   => 'ASC',
            ) );

            $discussion_comments = array();
            $accepted_schema     = null;
            $suggested_schema    = array();

            foreach ( $comments as $cm ) {
                $cm_id      = (int) $cm->comment_ID;
                $cm_uid     = (int) $cm->user_id;
                $cm_author  = $cm->comment_author ?: 'Community Member';
                $cm_votes   = max( 0, (int) ( get_comment_meta( $cm_id, '_hs_answer_votes', true ) ?: 0 ) );
                $cm_url     = get_comment_link( $cm );
                $cm_date    = gmdate( 'c', strtotime( (string) ( $cm->comment_date_gmt ?: $cm->comment_date ) ) ?: time() );
                $cm_text    = wp_strip_all_tags( (string) $cm->comment_content );
                $cm_person  = self::resolve_person_node( $cm_uid, $cm_author, $site_url );
                if ( $cm_uid <= 0 && ! empty( $cm->comment_author_url ) ) {
                    $cm_person['url'] = esc_url_raw( (string) $cm->comment_author_url );
                }

                $discussion_comments[] = array(
                    '@type'                => 'Comment',
                    'url'                  => $cm_url,
                    'text'                 => $cm_text,
                    'datePublished'        => $cm_date,
                    'author'               => $cm_person,
                    'interactionStatistic' => array(
                        '@type'                => 'InteractionCounter',
                        'interactionType'      => 'https://schema.org/LikeAction',
                        'userInteractionCount' => $cm_votes,
                    ),
                );

                $ans = array(
                    '@type'       => 'Answer',
                    'text'        => $cm_text,
                    'dateCreated' => $cm_date,
                    'upvoteCount' => $cm_votes,
                    'url'         => $cm_url,
                    'author'      => $cm_person,
                );
                if ( $cm_id === $accepted && null === $accepted_schema ) {
                    $accepted_schema = $ans;
                } else {
                    $suggested_schema[] = $ans;
                }
            }

            // Always emit Google DiscussionForumPosting for community threads/questions
            $forum_id   = $current_url . '#discussion';
            $forum_node = array(
                '@type'                => 'DiscussionForumPosting',
                '@id'                  => $forum_id,
                'headline'             => $q_title,
                'text'                 => $q_body ?: $q_title,
                'url'                  => $current_url,
                'datePublished'        => get_the_date( 'c', $post_id ),
                'dateModified'         => get_the_modified_date( 'c', $post_id ),
                'articleSection'       => $q_cat,
                'inLanguage'           => self::detect_content_language( $post_id ),
                'isAccessibleForFree'  => true,
                'author'               => self::resolve_person_node( $author_id, 'Community Member', $site_url ),
                'publisher'            => array( '@id' => $org_id ),
                'mainEntityOfPage'     => array( '@id' => $webpage_id ),
                'interactionStatistic' => array(
                    array(
                        '@type'                => 'InteractionCounter',
                        'interactionType'      => 'https://schema.org/LikeAction',
                        'userInteractionCount' => max( 0, $q_votes ),
                    ),
                    array(
                        '@type'                => 'InteractionCounter',
                        'interactionType'      => 'https://schema.org/CommentAction',
                        'userInteractionCount' => count( $comments ),
                    ),
                    array(
                        '@type'                => 'InteractionCounter',
                        'interactionType'      => 'https://schema.org/WatchAction',
                        'userInteractionCount' => max( 0, $q_views ),
                    ),
                ),
            );
            if ( has_post_thumbnail( $post_id ) ) {
                $forum_node['image'] = self::resolve_post_image_object( $post_id, $og_default );
            }
            if ( ! empty( $discussion_comments ) ) {
                $forum_node['comment'] = array_slice( $discussion_comments, 0, 15 );
            }
            $graph[]                    = $forum_node;
            $webpage_node['mainEntity'] = array( '@id' => $forum_id );

            // Emit QAPage -> Question + Answer schema strictly when answers exist (avoids GSC "Missing acceptedAnswer/suggestedAnswer" error on unanswered questions)
            if ( 'discussion' !== $q_type && ( null !== $accepted_schema || ! empty( $suggested_schema ) ) ) {
                $qa_id  = $current_url . '#qapage';
                $main_q = array(
                    '@type'       => 'Question',
                    'name'        => $q_title,
                    'text'        => $q_body ?: $q_title,
                    'url'         => $current_url,
                    'answerCount' => count( $comments ),
                    'upvoteCount' => max( 0, $q_votes ),
                    'dateCreated' => get_the_date( 'c', $post_id ),
                    'dateModified'=> get_the_modified_date( 'c', $post_id ),
                    'author'      => self::resolve_person_node( $author_id, 'Community Member', $site_url ),
                );
                if ( null !== $accepted_schema ) {
                    $main_q['acceptedAnswer'] = $accepted_schema;
                }
                if ( ! empty( $suggested_schema ) ) {
                    $main_q['suggestedAnswer'] = array_slice( $suggested_schema, 0, 8 );
                }
                $graph[] = array(
                    '@type'      => 'QAPage',
                    '@id'        => $qa_id,
                    'url'        => $current_url,
                    'mainEntity' => $main_q,
                );
            }
        }

        // 10. Academy Courses, Cyber Labs & Challenges (Course + required CourseInstance + Offer)
        elseif ( is_singular( array( 'hs_course', 'hs_cyber_lab', 'hs_elite_challenge' ) ) && $post_id ) {
            $pt          = (string) get_post_type( $post_id );
            $course_name = get_the_title( $post_id );
            $course_desc = wp_strip_all_tags( get_the_excerpt( $post_id ) )
                ?: 'Hands-on practical cybersecurity, coding & defensive engineering track by HackersShikkhok.';
            $duration_wk = max( 1, (int) ( get_post_meta( $post_id, '_hs_duration_weeks', true ) ?: 4 ) );
            $price_bdt   = (float) get_post_meta( $post_id, '_hs_price_bdt', true );
            $author_id   = (int) get_post_field( 'post_author', $post_id );
            $img_obj     = self::resolve_post_image_object( $post_id, $og_default );
            $course_id   = $current_url . '#course';

            $course_node = array(
                '@type'                        => 'Course',
                '@id'                          => $course_id,
                'name'                         => $course_name,
                'description'                  => $course_desc,
                'url'                          => $current_url,
                'image'                        => $img_obj['url'],
                'provider'                     => array( '@id' => $org_id ),
                'educationalCredentialAwarded' => 'hs_course' === $pt ? 'HackersShikkhok Certified Academy Completion Certificate' : 'HackersShikkhok Practical Lab Achievement',
                'educationalLevel'             => 'Beginner to Advanced Professional',
                'inLanguage'                   => array( 'bn', 'en' ),
                'isAccessibleForFree'          => $price_bdt <= 0,
                'hasCourseInstance'            => array(
                    '@type'          => 'CourseInstance',
                    'courseMode'     => 'online',
                    'courseWorkload' => 'P' . $duration_wk . 'W',
                    'instructor'     => self::resolve_person_node( $author_id, 'HackersShikkhok Faculty', $site_url ),
                ),
                'offers'                       => array(
                    '@type'         => 'Offer',
                    'category'      => $price_bdt <= 0 ? 'Free' : 'Paid',
                    'price'         => $price_bdt > 0 ? number_format( $price_bdt, 2, '.', '' ) : '0',
                    'priceCurrency' => 'BDT',
                    'availability'  => 'https://schema.org/InStock',
                ),
            );

            $raw_mods = get_post_meta( $post_id, '_hs_modules_json', true );
            if ( ! empty( $raw_mods ) ) {
                $mods = json_decode( (string) $raw_mods, true );
                if ( is_array( $mods ) && ! empty( $mods ) ) {
                    $syllabus = array();
                    foreach ( array_slice( $mods, 0, 12 ) as $mod ) {
                        $m_title = (string) ( $mod['moduleTitleEn'] ?? ( $mod['title'] ?? '' ) );
                        if ( '' !== $m_title ) {
                            $syllabus[] = array(
                                '@type' => 'Syllabus',
                                'name'  => $m_title,
                            );
                        }
                    }
                    if ( ! empty( $syllabus ) ) {
                        $course_node['syllabusSections'] = $syllabus;
                    }
                }
            }

            $graph[]                    = $course_node;
            $webpage_node['mainEntity'] = array( '@id' => $course_id );
        }

        // 11. Video Resources (VideoObject Schema)
        elseif ( is_singular( 'hs_video' ) && $post_id ) {
            $video_url  = (string) get_post_meta( $post_id, '_hs_video_url', true );
            $youtube_id = (string) get_post_meta( $post_id, '_hs_youtube_id', true );
            if ( '' === $youtube_id && '' !== $video_url && preg_match( '#(?:youtube\.com/watch\?v=|youtu\.be/|youtube\.com/embed/)([A-Za-z0-9_-]{11})#', $video_url, $vm ) ) {
                $youtube_id = $vm[1];
            }
            $duration_raw = (string) ( get_post_meta( $post_id, '_hs_video_duration', true ) ?: '10:00' );
            $iso_duration = self::to_iso8601_duration( $duration_raw );
            $img_obj      = self::resolve_post_image_object( $post_id, '' !== $youtube_id ? "https://i.ytimg.com/vi/{$youtube_id}/hqdefault.jpg" : $og_default );
            $video_id     = $current_url . '#video';

            $video_node = array(
                '@type'                => 'VideoObject',
                '@id'                  => $video_id,
                'name'                 => get_the_title( $post_id ),
                'description'          => wp_strip_all_tags( get_the_excerpt( $post_id ) ) ?: get_the_title( $post_id ),
                'thumbnailUrl'         => array( $img_obj['url'] ),
                'uploadDate'           => get_the_date( 'c', $post_id ),
                'duration'             => $iso_duration,
                'isAccessibleForFree'  => true,
                'publisher'            => array( '@id' => $org_id ),
                'interactionStatistic' => array(
                    '@type'                => 'InteractionCounter',
                    'interactionType'      => array( '@type' => 'WatchAction' ),
                    'userInteractionCount' => max( 0, (int) get_post_meta( $post_id, 'hs_views_count', true ) ),
                ),
            );
            if ( '' !== $youtube_id ) {
                $video_node['embedUrl'] = 'https://www.youtube-nocookie.com/embed/' . $youtube_id;
            }
            if ( '' !== $video_url ) {
                $video_node['contentUrl'] = esc_url_raw( $video_url );
            }
            $graph[]                    = $video_node;
            $webpage_node['mainEntity'] = array( '@id' => $video_id );
        }

        // 12. Downloadable Resources (DigitalDocument + Free Offer)
        elseif ( is_singular( 'hs_resource' ) && $post_id ) {
            $format    = (string) ( get_post_meta( $post_id, '_hs_resource_format', true ) ?: 'PDF / Archive' );
            $file_size = (string) get_post_meta( $post_id, '_hs_file_size', true );
            $version   = (string) ( get_post_meta( $post_id, '_hs_version', true ) ?: 'v1.0' );
            $license   = (string) ( get_post_meta( $post_id, '_hs_license', true ) ?: 'MIT / Educational' );
            $author_id = (int) get_post_field( 'post_author', $post_id );
            $img_obj   = self::resolve_post_image_object( $post_id, $og_default );
            $doc_id    = $current_url . '#resource';

            $doc_node = array(
                '@type'               => 'DigitalDocument',
                '@id'                 => $doc_id,
                'name'                => get_the_title( $post_id ),
                'description'         => wp_strip_all_tags( get_the_excerpt( $post_id ) ) ?: get_the_title( $post_id ),
                'url'                 => $current_url,
                'image'               => $img_obj['url'],
                'encodingFormat'      => $format,
                'version'             => $version,
                'license'             => $license,
                'datePublished'       => get_the_date( 'c', $post_id ),
                'dateModified'        => get_the_modified_date( 'c', $post_id ),
                'isAccessibleForFree' => true,
                'offers'              => array(
                    '@type'         => 'Offer',
                    'price'         => '0',
                    'priceCurrency' => 'USD',
                    'availability'  => 'https://schema.org/InStock',
                ),
                'author'              => self::resolve_person_node( $author_id, 'HackersShikkhok Resources', $site_url ),
                'publisher'           => array( '@id' => $org_id ),
            );
            if ( '' !== $file_size ) {
                $doc_node['contentSize'] = $file_size;
            }
            $graph[]                    = $doc_node;
            $webpage_node['mainEntity'] = array( '@id' => $doc_id );
        }

        // 13. Editorial Articles, Code Snippets, Tutorials, Cyber Guides, Troubleshooting, Projects & Notices
        elseif ( is_singular( array( 'post', 'tutorials', 'cyber', 'troubleshooting', 'projects', 'code', 'hs_notice', 'hs_platform_center' ) ) && $post_id ) {
            $pt          = (string) get_post_type( $post_id );
            $author_id   = (int) get_post_field( 'post_author', $post_id );
            $img_obj     = self::resolve_post_image_object( $post_id, $og_default );
            $article_id  = $current_url . '#article';
            $schema_type = in_array( $pt, array( 'tutorials', 'cyber', 'troubleshooting', 'projects', 'code' ), true ) ? 'TechArticle' : 'Article';
            $raw_content = (string) get_post_field( 'post_content', $post_id );

            $article_schema = array(
                '@type'               => $schema_type,
                '@id'                 => $article_id,
                'headline'            => wp_html_excerpt( get_the_title( $post_id ), 110, '' ),
                'description'         => wp_strip_all_tags( get_the_excerpt( $post_id ) ) ?: get_the_title( $post_id ),
                'image'               => array( $img_obj ),
                'datePublished'       => get_the_date( 'c', $post_id ),
                'dateModified'        => get_the_modified_date( 'c', $post_id ),
                'articleSection'      => self::resolve_article_section( $post_id, 'hs_notice' === $pt ? 'Official Notice' : 'Cybersecurity & Engineering' ),
                'wordCount'           => str_word_count( wp_strip_all_tags( $raw_content ) ),
                'inLanguage'          => self::detect_content_language( $post_id ),
                'isAccessibleForFree' => true,
                'mainEntityOfPage'    => array( '@id' => $webpage_id ),
                'author'              => self::resolve_person_node( $author_id, 'HackersShikkhok Editorial', $site_url ),
                'publisher'           => array( '@id' => $org_id ),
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
            $graph[]                    = $article_schema;
            $webpage_node['mainEntity'] = array( '@id' => $article_id );

            if ( 'code' === $pt ) {
                $graph[] = array(
                    '@type'               => 'SoftwareSourceCode',
                    '@id'                 => $current_url . '#sourcecode',
                    'name'                => get_the_title( $post_id ),
                    'description'         => wp_strip_all_tags( get_the_excerpt( $post_id ) ) ?: get_the_title( $post_id ),
                    'codeRepository'      => $current_url,
                    'programmingLanguage' => self::resolve_article_section( $post_id, 'Multi-Language' ),
                    'isAccessibleForFree' => true,
                    'author'              => self::resolve_person_node( $author_id, 'HackersShikkhok Code Library', $site_url ),
                );
            }
        }

        // 14. Archives, Category Hubs & Homepage ItemList (when not already populated)
        elseif ( empty( $webpage_node['mainEntity'] ) && ( is_front_page() || is_home() || is_archive() || is_category() || is_tag() || is_tax() ) ) {
            global $wp_query;
            $list_items = array();
            if ( $wp_query instanceof \WP_Query && ! empty( $wp_query->posts ) ) {
                $pos = 1;
                foreach ( array_slice( $wp_query->posts, 0, 12 ) as $qp ) {
                    if ( $qp instanceof \WP_Post ) {
                        $list_items[] = array(
                            '@type'    => 'ListItem',
                            'position' => $pos++,
                            'name'     => get_the_title( $qp->ID ),
                            'url'      => get_permalink( $qp->ID ),
                        );
                    }
                }
            }
            if ( ! empty( $list_items ) ) {
                $webpage_node['mainEntity'] = array(
                    '@type'           => 'ItemList',
                    'numberOfItems'   => count( $list_items ),
                    'itemListElement' => $list_items,
                );
            }
        }

        // Insert WebPage node cleanly right after Organization/WebSite
        array_splice( $graph, 2, 0, array( $webpage_node ) );

        $payload = array(
            '@context' => 'https://schema.org',
            '@graph'   => $graph,
        );

        echo '<script type="application/ld+json">' . wp_json_encode( $payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . "</script>\n";
    }

    private static function resolve_current_canonical_url( array $tool_ctx, int $post_id, string $site_url ): string {
        if ( ! empty( $tool_ctx['is_single_tool'] ) || ! empty( $tool_ctx['is_hub'] ) ) {
            return (string) $tool_ctx['url'];
        }
        if ( $post_id ) {
            $custom = (string) get_post_meta( $post_id, '_hs_seo_canonical_url', true );
            if ( '' !== $custom ) {
                return $custom;
            }
            $permalink = get_permalink( $post_id );
            if ( $permalink ) {
                return (string) $permalink;
            }
        }
        $req_path = trim( (string) ( $GLOBALS['wp']->request ?? '' ), '/' );
        return '' !== $req_path ? home_url( '/' . $req_path . '/' ) : $site_url;
    }

    private static function resolve_post_image_object( int $post_id, string $fallback_url ): array {
        $thumb_id = $post_id ? (int) get_post_thumbnail_id( $post_id ) : 0;
        if ( $thumb_id > 0 ) {
            $src = wp_get_attachment_image_src( $thumb_id, 'large' );
            if ( is_array( $src ) && ! empty( $src[0] ) ) {
                return array(
                    '@type'  => 'ImageObject',
                    'url'    => (string) $src[0],
                    'width'  => max( 1, (int) ( $src[1] ?? 1200 ) ),
                    'height' => max( 1, (int) ( $src[2] ?? 630 ) ),
                );
            }
        }
        return array(
            '@type'  => 'ImageObject',
            'url'    => $fallback_url,
            'width'  => 1200,
            'height' => 630,
        );
    }

    private static function resolve_person_node( int $author_id, string $fallback_name, string $site_url ): array {
        $name = $author_id > 0 ? (string) get_the_author_meta( 'display_name', $author_id ) : '';
        if ( '' === $name ) {
            $name = $fallback_name;
        }
        $url = $author_id > 0 ? (string) get_author_posts_url( $author_id ) : $site_url;
        return array(
            '@type' => 'Person',
            'name'  => $name,
            'url'   => $url ?: $site_url,
        );
    }

    private static function resolve_article_section( int $post_id, string $default_section ): string {
        if ( ! $post_id ) {
            return $default_section;
        }
        foreach ( array( 'category', 'news_category', 'hs_faculty', 'hs_topic', 'device_brand' ) as $tax ) {
            $terms = get_the_terms( $post_id, $tax );
            if ( ! empty( $terms ) && ! is_wp_error( $terms ) && isset( $terms[0] ) && 'uncategorized' !== $terms[0]->slug ) {
                return (string) $terms[0]->name;
            }
        }
        return $default_section;
    }

    private static function detect_content_language( int $post_id ): string {
        if ( ! $post_id ) {
            return 'en';
        }
        $lang = (string) get_post_meta( $post_id, '_hs_language', true );
        if ( '' !== $lang ) {
            return $lang;
        }
        $title = (string) get_the_title( $post_id );
        return preg_match( '/[\x{0980}-\x{09FF}]/u', $title ) ? 'bn' : 'en';
    }

    private static function to_iso8601_duration( string $raw ): string {
        $raw = trim( $raw );
        if ( '' === $raw ) {
            return 'PT10M';
        }
        if ( str_starts_with( strtoupper( $raw ), 'PT' ) ) {
            return strtoupper( $raw );
        }
        $parts = array_map( 'intval', explode( ':', $raw ) );
        if ( 3 === count( $parts ) ) {
            return sprintf( 'PT%dH%dM%dS', max( 0, $parts[0] ), max( 0, $parts[1] ), max( 0, $parts[2] ) );
        }
        if ( 2 === count( $parts ) ) {
            return sprintf( 'PT%dM%dS', max( 0, $parts[0] ), max( 0, $parts[1] ) );
        }
        $mins = max( 1, (int) preg_replace( '/[^0-9]/', '', $raw ) );
        return 'PT' . $mins . 'M';
    }

    /**
     * Build Google BreadcrumbList Schema across ALL CPTs, tools, archives & taxonomies.
     *
     * @param array<string,mixed> $tool_ctx
     */
    private static function build_breadcrumbs_schema( array $tool_ctx, string $breadcrumb_id = '' ): array {
        $site_url = home_url( '/' );
        $items    = array(
            array(
                '@type'    => 'ListItem',
                'position' => 1,
                'name'     => 'Home',
                'item'     => $site_url,
            ),
        );

        $cpt_hubs = array(
            'device_review'      => array( 'Device Reviews', 'device-reviews/' ),
            'device_price'       => array( 'Device Prices', 'device-prices/' ),
            'tech_news'          => array( 'Tech News', 'tech-news/' ),
            'hs_course'          => array( 'Academy Courses', 'courses/' ),
            'hs_cyber_lab'       => array( 'Cyber Labs', 'cyber-labs/' ),
            'hs_elite_challenge' => array( 'Elite Challenges', 'challenges/' ),
            'hs_question'        => array( 'Community Forum', 'forum/' ),
            'hs_tech_question'   => array( 'Community Q&A', 'questions/' ),
            'tutorials'          => array( 'Tutorials', 'tutorials/' ),
            'cyber'              => array( 'Cyber Guides', 'cyber/' ),
            'troubleshooting'    => array( 'Troubleshooting', 'troubleshooting/' ),
            'projects'           => array( 'Projects', 'projects/' ),
            'code'               => array( 'Code Library', 'code/' ),
            'hs_video'           => array( 'Video Briefings', 'videos/' ),
            'hs_resource'        => array( 'Resources', 'resources/' ),
            'hs_notice'          => array( 'Notices', 'notices/' ),
            'hs_generated_app'   => array( 'App Studio', 'app-project/' ),
        );

        if ( ! empty( $tool_ctx['is_single_tool'] ) && ! empty( $tool_ctx['tool'] ) ) {
            $t_id   = (string) $tool_ctx['slug'];
            $t_name = (string) ( $tool_ctx['tool']['name'] ?? $t_id );
            $pillar = VerifiedToolsCatalog::resolve_pillar_slug( $t_id, (string) ( $tool_ctx['tool']['category'] ?? '' ) );
            $p_lbl  = VerifiedToolsCatalog::get_pillar_label( $pillar );

            $items[] = array( '@type' => 'ListItem', 'position' => 2, 'name' => 'Tools', 'item' => $site_url . 'tools/' );
            $items[] = array( '@type' => 'ListItem', 'position' => 3, 'name' => $p_lbl, 'item' => $site_url . 'tools/category/' . rawurlencode( $pillar ) . '/' );
            $items[] = array( '@type' => 'ListItem', 'position' => 4, 'name' => $t_name, 'item' => $tool_ctx['url'] );
        } elseif ( ! empty( $tool_ctx['is_hub'] ) ) {
            $items[] = array( '@type' => 'ListItem', 'position' => 2, 'name' => 'Tools', 'item' => $site_url . 'tools/' );
            if ( ! empty( $tool_ctx['hub_cat'] ) ) {
                $items[] = array( '@type' => 'ListItem', 'position' => 3, 'name' => ucwords( str_replace( '-', ' ', (string) $tool_ctx['hub_cat'] ) ), 'item' => $tool_ctx['url'] );
            } elseif ( ! empty( $tool_ctx['hub_view'] ) ) {
                $items[] = array( '@type' => 'ListItem', 'position' => 3, 'name' => ucfirst( (string) $tool_ctx['hub_view'] ), 'item' => $tool_ctx['url'] );
            }
        } elseif ( is_singular() ) {
            $pid = (int) get_the_ID();
            $pt  = (string) get_post_type( $pid );
            if ( isset( $cpt_hubs[ $pt ] ) ) {
                $items[] = array( '@type' => 'ListItem', 'position' => 2, 'name' => $cpt_hubs[ $pt ][0], 'item' => $site_url . $cpt_hubs[ $pt ][1] );
                $items[] = array( '@type' => 'ListItem', 'position' => 3, 'name' => get_the_title( $pid ), 'item' => get_permalink( $pid ) );
            } elseif ( 'post' === $pt ) {
                $cats = get_the_category( $pid );
                $pos  = 2;
                if ( ! empty( $cats ) && ! is_wp_error( $cats[0] ) && 'uncategorized' !== $cats[0]->slug ) {
                    $c_link = get_category_link( (int) $cats[0]->term_id );
                    if ( ! is_wp_error( $c_link ) ) {
                        $items[] = array( '@type' => 'ListItem', 'position' => $pos++, 'name' => $cats[0]->name, 'item' => (string) $c_link );
                    }
                }
                $items[] = array( '@type' => 'ListItem', 'position' => $pos, 'name' => get_the_title( $pid ), 'item' => get_permalink( $pid ) );
            } elseif ( 'page' === $pt && ! is_front_page() ) {
                $ancestors = array_reverse( get_post_ancestors( $pid ) );
                $pos       = 2;
                foreach ( $ancestors as $anc_id ) {
                    $items[] = array( '@type' => 'ListItem', 'position' => $pos++, 'name' => get_the_title( $anc_id ), 'item' => get_permalink( $anc_id ) );
                }
                $items[] = array( '@type' => 'ListItem', 'position' => $pos, 'name' => get_the_title( $pid ), 'item' => get_permalink( $pid ) );
            }
        } elseif ( is_category() || is_tag() || is_tax() ) {
            $term = get_queried_object();
            if ( $term instanceof \WP_Term ) {
                $tlink   = get_term_link( $term );
                $items[] = array( '@type' => 'ListItem', 'position' => 2, 'name' => 'Categories', 'item' => $site_url . 'categories/' );
                if ( ! is_wp_error( $tlink ) ) {
                    $items[] = array( '@type' => 'ListItem', 'position' => 3, 'name' => $term->name, 'item' => (string) $tlink );
                }
            }
        } elseif ( is_post_type_archive() ) {
            $pt_obj = get_queried_object();
            $pt_key = ( $pt_obj instanceof \WP_Post_Type ) ? $pt_obj->name : '';
            if ( '' !== $pt_key && isset( $cpt_hubs[ $pt_key ] ) ) {
                $items[] = array( '@type' => 'ListItem', 'position' => 2, 'name' => $cpt_hubs[ $pt_key ][0], 'item' => $site_url . $cpt_hubs[ $pt_key ][1] );
            }
        }

        if ( count( $items ) <= 1 ) {
            return array();
        }

        $schema = array(
            '@type'           => 'BreadcrumbList',
            'itemListElement' => $items,
        );
        if ( '' !== $breadcrumb_id ) {
            $schema['@id'] = $breadcrumb_id;
        }
        return $schema;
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

        $tool_count = 118;
        if ( function_exists( 'hs_get_tools_catalog_summary_cached' ) ) {
            $summary    = hs_get_tools_catalog_summary_cached();
            $tool_count = max( 1, (int) ( $summary['verified_count'] ?? 118 ) );
        } elseif ( class_exists( UniversalToolRegistry::class ) && ( '' !== get_query_var( 'hs_tool' ) || str_starts_with( ltrim( (string) ( $GLOBALS['wp']->request ?? '' ), '/' ), 'tools' ) ) ) {
            $tool_count = max( 1, count( UniversalToolRegistry::get_verified_tools() ) );
        }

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
        } elseif ( is_singular( array( 'hs_question', 'hs_tech_question' ) ) ) {
            $title_parts['title'] = ( $title_parts['title'] ?? '' ) . ' — Community Q&A | ' . $site_name;
            unset( $title_parts['site'] );
        }

        return $title_parts;
    }
}