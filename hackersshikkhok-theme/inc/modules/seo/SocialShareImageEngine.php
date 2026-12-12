<?php
/**
 * HackersShikkhok — Universal 1200x630 Raster PNG Social Share & OpenGraph Card Engine
 *
 * Ensures Facebook, TikTok, WhatsApp, Messenger, LinkedIn, Telegram, Discord & X/Twitter
 * ALWAYS receive a valid, high-contrast, static-cached 1200x630 PNG (`image/png`) card for
 * EVERY URL across the platform: Homepage, Articles, Tutorials, Courses, Course Center,
 * Tools Hub, Individual Tools, Forum Center, Q&A Threads, Categories, Archives, Pages & CVEs.
 *
 * @package HackersShikkhok\Theme\Modules\SEO
 */

declare(strict_types=1);

namespace HackersShikkhok\Theme\Modules\SEO;

use HackersShikkhok\Theme\Modules\Platform\CategoryArchitecture;
use HackersShikkhok\Theme\Modules\Tools\ToolSeoContentEngine;
use HackersShikkhok\Theme\Modules\Tools\UniversalToolRegistry;
use HackersShikkhok\Theme\Modules\Tools\VerifiedToolsCatalog;
use WP_Post;
use WP_REST_Request;
use WP_REST_Server;
use WP_Term;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class SocialShareImageEngine {

	public const CACHE_SUBDIR     = 'hs-og-cache';
	public const CARD_WIDTH       = 1200;
	public const CARD_HEIGHT      = 630;
	public const VERSION_TAG      = 'v3';
	public const OVERRIDES_OPTION = 'hs_social_image_overrides';
	public const TERM_IMAGE_META  = '_hs_term_image_id';

	private const TAXONOMY_IMAGE_TARGETS = array(
		'category',
		'hs_faculty',
		'hs_topic',
		'hs_tool_type',
		'news_category',
		'device_brand',
		'device_category',
	);

	private const FEATURED_IMAGE_CPTS = array(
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
		'hs_cyber_lab',
		'hs_elite_challenge',
		'hs_question',
		'hs_tech_question',
		'hs_video',
		'hs_resource',
		'hs_notice',
	);

	public static function register(): void {
		add_action( 'rest_api_init', array( self::class, 'register_rest_routes' ) );
		add_action( 'save_post', array( self::class, 'invalidate_post_cache' ), 20 );
		add_action( 'before_delete_post', array( self::class, 'invalidate_post_cache' ), 20 );
		add_action( 'edited_term', array( self::class, 'invalidate_all_cache' ), 20 );
		add_action( 'set_object_terms', array( self::class, 'invalidate_post_cache' ), 20 );
		add_action( 'transition_post_status', array( self::class, 'maybe_auto_assign_featured_image_on_publish' ), 25, 3 );
		add_action( 'init', array( self::class, 'register_taxonomy_image_hooks' ), 30 );
		add_action( 'admin_enqueue_scripts', array( self::class, 'enqueue_taxonomy_media_scripts' ) );
	}

	public static function register_rest_routes(): void {
		register_rest_route( 'hackersshikkhok/v1', '/og/post/(?P<id>\d+)', array(
			'methods'             => WP_REST_Server::READABLE,
			'callback'            => array( self::class, 'rest_serve_post_card' ),
			'permission_callback' => '__return_true',
		) );

		register_rest_route( 'hackersshikkhok/v1', '/og/term/(?P<slug>[a-zA-Z0-9_-]+)', array(
			'methods'             => WP_REST_Server::READABLE,
			'callback'            => array( self::class, 'rest_serve_term_card' ),
			'permission_callback' => '__return_true',
		) );

		register_rest_route( 'hackersshikkhok/v1', '/og/hub/(?P<hub>[a-zA-Z0-9_-]+)(?:/(?P<sub>[a-zA-Z0-9_-]+))?', array(
			'methods'             => WP_REST_Server::READABLE,
			'callback'            => array( self::class, 'rest_serve_hub_card' ),
			'permission_callback' => '__return_true',
		) );
	}

	/**
	 * Retrieve Admin-configured per-hub / brand logo attachment IDs.
	 *
	 * @return array<string,int>
	 */
	public static function get_image_overrides(): array {
		$raw = get_option( self::OVERRIDES_OPTION, array() );
		if ( ! is_array( $raw ) ) {
			return array();
		}
		$clean = array();
		foreach ( $raw as $k => $v ) {
			$key = sanitize_key( (string) $k );
			$id  = absint( $v );
			if ( '' !== $key && $id > 0 ) {
				$clean[ $key ] = $id;
			}
		}
		return $clean;
	}

	public static function save_image_overrides( array $map ): void {
		$clean = array();
		foreach ( $map as $k => $v ) {
			$key = sanitize_key( (string) $k );
			$id  = absint( $v );
			if ( '' !== $key && $id > 0 ) {
				$clean[ $key ] = $id;
			}
		}
		update_option( self::OVERRIDES_OPTION, $clean, true );
		self::invalidate_all_cache();
	}

	/**
	 * Resolve Admin attachment override for a key (`brand_logo`, `home`, `tools`, `tools_security-crypto`, `courses_cyber-defense`, etc.).
	 *
	 * @return array{id:int,url:string,width:int,height:int,mime:string}|null
	 */
	public static function resolve_override_attachment( string $key ): ?array {
		$overrides = self::get_image_overrides();
		$att_id    = (int) ( $overrides[ sanitize_key( $key ) ] ?? 0 );
		if ( $att_id <= 0 ) {
			return null;
		}
		return self::attachment_to_og_array( $att_id );
	}

	/**
	 * Resolve attachment metadata array if valid raster image.
	 *
	 * @return array{id:int,url:string,width:int,height:int,mime:string}|null
	 */
	public static function attachment_to_og_array( int $att_id ): ?array {
		if ( $att_id <= 0 ) {
			return null;
		}
		$mime = strtolower( (string) get_post_mime_type( $att_id ) );
		if ( ! in_array( $mime, array( 'image/png', 'image/jpeg', 'image/jpg', 'image/webp' ), true ) ) {
			return null;
		}
		$src = wp_get_attachment_image_src( $att_id, 'full' );
		if ( ! is_array( $src ) || empty( $src[0] ) ) {
			return null;
		}
		return array(
			'id'     => $att_id,
			'url'    => (string) $src[0],
			'width'  => max( 256, (int) ( $src[1] ?? 1200 ) ),
			'height' => max( 200, (int) ( $src[2] ?? 630 ) ),
			'mime'   => $mime,
		);
	}

	/**
	 * Default brand 1200x630 PNG URL guaranteed to return 200 OK.
	 */
	public static function get_default_brand_og_url(): string {
		$override = self::resolve_override_attachment( 'home' );
		if ( is_array( $override ) && ! empty( $override['url'] ) ) {
			return (string) $override['url'];
		}
		$theme_rel = '/assets/images/og-preview.png';
		if ( file_exists( HS_THEME_DIR . $theme_rel ) ) {
			return HS_THEME_URI . $theme_rel;
		}
		return home_url( '/wp-content/themes/hackersshikkhok-theme/assets/images/og-preview.png' );
	}

	/**
	 * Dedicated static 1200x630 PNG fallback per Hub so different platform areas never collapse to one thumbnail.
	 */
	public static function get_hub_static_fallback_url( string $hub, string $sub = '' ): string {
		$hub_clean = sanitize_key( $hub ?: 'home' );
		$map       = array(
			'tools'           => '/assets/images/hub-tools-og.png',
			'courses'         => '/assets/images/hub-courses-og.png',
			'academy'         => '/assets/images/hub-courses-og.png',
			'hs_course'       => '/assets/images/hub-courses-og.png',
			'hs_cyber_lab'    => '/assets/images/hub-courses-og.png',
			'forum'           => '/assets/images/hub-forum-og.png',
			'questions'       => '/assets/images/hub-forum-og.png',
			'hs_question'     => '/assets/images/hub-forum-og.png',
			'categories'      => '/assets/images/hub-categories-og.png',
			'category'        => '/assets/images/hub-categories-og.png',
			'tutorials'       => '/assets/images/hub-categories-og.png',
			'code'            => '/assets/images/hub-tools-og.png',
			'projects'        => '/assets/images/hub-tools-og.png',
			'troubleshooting' => '/assets/images/hub-forum-og.png',
		);
		$rel = $map[ $hub_clean ] ?? '';
		if ( '' !== $rel && file_exists( HS_THEME_DIR . $rel ) ) {
			return HS_THEME_URI . $rel;
		}
		return self::get_default_brand_og_url();
	}

	/**
	 * Local filesystem path to bespoke 1200x630 artwork for GD compositor embedding.
	 */
	private static function get_hub_feature_artwork_path( string $hub ): string {
		$hub_clean = sanitize_key( $hub ?: 'home' );
		$map       = array(
			'tools'           => '/assets/images/hub-tools-og.png',
			'courses'         => '/assets/images/hub-courses-og.png',
			'academy'         => '/assets/images/hub-courses-og.png',
			'forum'           => '/assets/images/hub-forum-og.png',
			'categories'      => '/assets/images/hub-categories-og.png',
			'home'            => '/assets/images/og-preview.png',
			'cyber'           => '/assets/images/og-preview.png',
			'tutorials'       => '/assets/images/hub-categories-og.png',
			'code'            => '/assets/images/hub-tools-og.png',
			'projects'        => '/assets/images/hub-categories-og.png',
			'troubleshooting' => '/assets/images/hub-forum-og.png',
		);
		$rel  = $map[ $hub_clean ] ?? '';
		$path = '' !== $rel ? HS_THEME_DIR . $rel : '';
		return ( '' !== $path && file_exists( $path ) && is_readable( $path ) ) ? $path : '';
	}

	/**
	 * Site logo PNG URL guaranteed to return 200 OK (prefers Admin override, then 512x512 crisp icon, then 256x256).
	 */
	public static function get_brand_logo_url(): string {
		$obj = self::get_brand_logo_object();
		return $obj['url'];
	}

	/**
	 * @return array{url:string,width:int,height:int,mime:string}
	 */
	public static function get_brand_logo_object(): array {
		$override = self::resolve_override_attachment( 'brand_logo' );
		if ( is_array( $override ) ) {
			return array(
				'url'    => $override['url'],
				'width'  => $override['width'],
				'height' => $override['height'],
				'mime'   => $override['mime'],
			);
		}
		if ( file_exists( HS_THEME_DIR . '/assets/images/icon-512x512.png' ) ) {
			return array(
				'url'    => HS_THEME_URI . '/assets/images/icon-512x512.png',
				'width'  => 512,
				'height' => 512,
				'mime'   => 'image/png',
			);
		}
		if ( file_exists( HS_THEME_DIR . '/assets/images/icon-256x256.png' ) ) {
			return array(
				'url'    => HS_THEME_URI . '/assets/images/icon-256x256.png',
				'width'  => 256,
				'height' => 256,
				'mime'   => 'image/png',
			);
		}
		return array(
			'url'    => home_url( '/wp-content/themes/hackersshikkhok-theme/assets/images/icon-256x256.png' ),
			'width'  => 256,
			'height' => 256,
			'mime'   => 'image/png',
		);
	}

	/**
	 * Resolve public 1200x630 raster PNG URL for any Tool (`/tools/{slug}/`).
	 */
	public static function get_tool_banner_url( string $slug ): string {
		$safe = sanitize_key( $slug );
		if ( '' === $safe ) {
			return self::get_default_brand_og_url();
		}
		$cache_name = 'hackersshikkhok-tool-' . $safe . '-' . self::VERSION_TAG . '.png';
		$cached_url = self::get_cached_url_if_exists( $cache_name );
		if ( '' !== $cached_url ) {
			return $cached_url;
		}
		if ( self::is_gd_available() ) {
			$binary = self::render_tool_card_png( $safe );
			if ( '' !== $binary ) {
				self::prune_prefix_cache( 'hackersshikkhok-tool-' . $safe . '-', $cache_name );
				$saved_url = self::write_cache_file( $cache_name, $binary );
				if ( '' !== $saved_url ) {
					return $saved_url;
				}
			}
		}
		return home_url( '/wp-json/hackersshikkhok/v1/tools/banner/' . $safe );
	}

	/**
	 * Serve Tool Banner as 1200x630 PNG (default for Facebook/TikTok/Google Image) or SVG (?format=svg).
	 */
	public static function serve_tool_banner( string $slug, string $format = 'png' ): void {
		$safe = sanitize_key( $slug );
		if ( 'svg' === strtolower( $format ) ) {
			$svg = self::build_tool_svg_markup( $safe );
			header( 'Content-Type: image/svg+xml; charset=utf-8' );
			header( 'Cache-Control: public, max-age=86400' );
			header( 'Access-Control-Allow-Origin: *' );
			echo $svg;
			exit;
		}

		$cache_name = 'hackersshikkhok-tool-' . $safe . '-' . self::VERSION_TAG . '.png';
		$cache_path = self::get_cache_file_path( $cache_name );
		if ( '' !== $cache_path && file_exists( $cache_path ) && filesize( $cache_path ) > 1000 ) {
			$bin = (string) @file_get_contents( $cache_path );
			if ( '' !== $bin ) {
				self::output_png_binary( $bin, 'hackersshikkhok-tool-' . $safe . '.png' );
			}
		}

		if ( self::is_gd_available() ) {
			$binary = self::render_tool_card_png( $safe );
			if ( '' !== $binary ) {
				self::write_cache_file( $cache_name, $binary );
				self::output_png_binary( $binary, 'hackersshikkhok-tool-' . $safe . '.png' );
			}
		}

		self::serve_static_fallback_png();
	}

	/**
	 * Resolve public 1200x630 raster PNG URL for any singular WP_Post (Article, Course, Q&A, Review, Price, News, Page).
	 *
	 * @return array{url:string,width:int,height:int,mime:string}
	 */
	public static function resolve_post_og_image( int $post_id ): array {
		$post = get_post( $post_id );
		if ( ! $post instanceof WP_Post ) {
			return array(
				'url'    => self::get_default_brand_og_url(),
				'width'  => self::CARD_WIDTH,
				'height' => self::CARD_HEIGHT,
				'mime'   => 'image/png',
			);
		}

		$thumb_id = (int) get_post_thumbnail_id( $post_id );
		$mod_hash = substr( md5( $post->post_title . '|' . $post->post_modified_gmt . '|' . $thumb_id . '|' . self::VERSION_TAG ), 0, 8 );
		$slug_seg = sanitize_title( (string) $post->post_name ) ?: ( 'id-' . $post_id );
		$slug_seg = substr( $slug_seg, 0, 48 );
		$filename = 'hackersshikkhok-' . sanitize_key( (string) $post->post_type ) . '-' . $slug_seg . '-' . $post_id . '-' . $mod_hash . '.png';

		$cached_url = self::get_cached_url_if_exists( $filename );
		if ( '' !== $cached_url ) {
			return array(
				'url'    => $cached_url,
				'width'  => self::CARD_WIDTH,
				'height' => self::CARD_HEIGHT,
				'mime'   => 'image/png',
			);
		}

		if ( self::is_gd_available() ) {
			$binary = self::render_post_card_png( $post );
			if ( '' !== $binary ) {
				self::prune_prefix_cache( 'hackersshikkhok-' . sanitize_key( (string) $post->post_type ) . '-' . $slug_seg . '-' . $post_id . '-', $filename );
				self::prune_prefix_cache( 'post-' . $post_id . '-', $filename );
				$saved_url = self::write_cache_file( $filename, $binary );
				if ( '' !== $saved_url ) {
					return array(
						'url'    => $saved_url,
						'width'  => self::CARD_WIDTH,
						'height' => self::CARD_HEIGHT,
						'mime'   => 'image/png',
					);
				}
			}
			return array(
				'url'    => home_url( '/wp-json/hackersshikkhok/v1/og/post/' . $post_id ),
				'width'  => self::CARD_WIDTH,
				'height' => self::CARD_HEIGHT,
				'mime'   => 'image/png',
			);
		}

		// No GD: return direct non-SVG attachment if valid JPEG/PNG/WebP, else static PNG fallback
		if ( $thumb_id > 0 ) {
			$att_data = self::attachment_to_og_array( $thumb_id );
			if ( is_array( $att_data ) && $att_data['width'] >= 300 ) {
				return array(
					'url'    => $att_data['url'],
					'width'  => $att_data['width'],
					'height' => $att_data['height'],
					'mime'   => $att_data['mime'],
				);
			}
		}

		$cpt_fallback_hub = match ( (string) $post->post_type ) {
			'hs_course', 'hs_cyber_lab', 'hs_elite_challenge' => 'courses',
			'hs_question', 'hs_tech_question', 'troubleshooting' => 'forum',
			'tools', 'code', 'projects' => 'tools',
			default => 'categories',
		};
		return array(
			'url'    => self::get_hub_static_fallback_url( $cpt_fallback_hub ),
			'width'  => self::CARD_WIDTH,
			'height' => self::CARD_HEIGHT,
			'mime'   => 'image/png',
		);
	}

	/**
	 * Resolve 1200x630 PNG URL for Categories, Tags, Faculties, Tool Categories, and Topics.
	 * Prioritizes Admin custom term image (`_hs_term_image_id`) when uploaded.
	 */
	public static function resolve_term_og_image( WP_Term $term ): array {
		$custom_att_id = (int) get_term_meta( $term->term_id, self::TERM_IMAGE_META, true );
		if ( $custom_att_id > 0 ) {
			$att_data = self::attachment_to_og_array( $custom_att_id );
			if ( is_array( $att_data ) ) {
				return array(
					'url'    => $att_data['url'],
					'width'  => $att_data['width'],
					'height' => $att_data['height'],
					'mime'   => $att_data['mime'],
				);
			}
		}

		$slug     = sanitize_key( $term->slug );
		$mod_hash = substr( md5( $term->taxonomy . '|' . $term->name . '|' . $term->count . '|' . self::VERSION_TAG ), 0, 8 );
		$filename = 'hackersshikkhok-cat-' . $slug . '-' . $term->term_id . '-' . $mod_hash . '.png';

		$cached_url = self::get_cached_url_if_exists( $filename );
		if ( '' !== $cached_url ) {
			return array(
				'url'    => $cached_url,
				'width'  => self::CARD_WIDTH,
				'height' => self::CARD_HEIGHT,
				'mime'   => 'image/png',
			);
		}

		if ( self::is_gd_available() ) {
			$binary = self::render_term_card_png( $term );
			if ( '' !== $binary ) {
				self::prune_prefix_cache( 'hackersshikkhok-cat-' . $slug . '-' . $term->term_id . '-', $filename );
				self::prune_prefix_cache( 'term-' . $term->term_id . '-', $filename );
				$saved_url = self::write_cache_file( $filename, $binary );
				if ( '' !== $saved_url ) {
					return array(
						'url'    => $saved_url,
						'width'  => self::CARD_WIDTH,
						'height' => self::CARD_HEIGHT,
						'mime'   => 'image/png',
					);
				}
			}
			return array(
				'url'    => home_url( '/wp-json/hackersshikkhok/v1/og/term/' . rawurlencode( $slug ) ),
				'width'  => self::CARD_WIDTH,
				'height' => self::CARD_HEIGHT,
				'mime'   => 'image/png',
			);
		}

		$tax_hub = match ( (string) $term->taxonomy ) {
			'hs_faculty'   => 'courses',
			'hs_tool_type' => 'tools',
			'hs_topic'     => 'forum',
			default        => 'categories',
		};
		return array(
			'url'    => self::get_hub_static_fallback_url( $tax_hub, $slug ),
			'width'  => self::CARD_WIDTH,
			'height' => self::CARD_HEIGHT,
			'mime'   => 'image/png',
		);
	}

	/**
	 * Resolve 1200x630 PNG URL for Hubs, Tool Categories, Course Faculties & Archives.
	 * Checks Admin overrides first (`hs_social_image_overrides`), then term meta for `hs_tool_type`/`hs_faculty`.
	 */
	public static function resolve_hub_og_image( string $hub, string $sub = '' ): array {
		$hub_clean = sanitize_key( $hub ?: 'home' );
		$sub_clean = sanitize_key( $sub );

		if ( '' !== $sub_clean ) {
			$sub_override = self::resolve_override_attachment( $hub_clean . '_' . $sub_clean );
			if ( is_array( $sub_override ) ) {
				return array(
					'url'    => $sub_override['url'],
					'width'  => $sub_override['width'],
					'height' => $sub_override['height'],
					'mime'   => $sub_override['mime'],
				);
			}
			// Also respect direct taxonomy term custom image if this tool category or course faculty has one
			if ( 'tools' === $hub_clean ) {
				$t_term = get_term_by( 'slug', $sub_clean, 'hs_tool_type' );
				if ( $t_term instanceof WP_Term ) {
					$c_att = (int) get_term_meta( $t_term->term_id, self::TERM_IMAGE_META, true );
					if ( $c_att > 0 && is_array( $att_data = self::attachment_to_og_array( $c_att ) ) ) {
						return array(
							'url'    => $att_data['url'],
							'width'  => $att_data['width'],
							'height' => $att_data['height'],
							'mime'   => $att_data['mime'],
						);
					}
				}
			} elseif ( 'courses' === $hub_clean ) {
				$f_term = get_term_by( 'slug', $sub_clean, 'hs_faculty' );
				if ( $f_term instanceof WP_Term ) {
					$c_att = (int) get_term_meta( $f_term->term_id, self::TERM_IMAGE_META, true );
					if ( $c_att > 0 && is_array( $att_data = self::attachment_to_og_array( $c_att ) ) ) {
						return array(
							'url'    => $att_data['url'],
							'width'  => $att_data['width'],
							'height' => $att_data['height'],
							'mime'   => $att_data['mime'],
						);
					}
				}
			}
		} else {
			$hub_override = self::resolve_override_attachment( $hub_clean );
			if ( is_array( $hub_override ) ) {
				return array(
					'url'    => $hub_override['url'],
					'width'  => $hub_override['width'],
					'height' => $hub_override['height'],
					'mime'   => $hub_override['mime'],
				);
			}
		}

		if ( 'home' === $hub_clean && '' === $sub_clean && file_exists( HS_THEME_DIR . '/assets/images/og-preview.png' ) ) {
			return array(
				'url'    => self::get_default_brand_og_url(),
				'width'  => self::CARD_WIDTH,
				'height' => self::CARD_HEIGHT,
				'mime'   => 'image/png',
			);
		}

		$key_base = 'hackersshikkhok-hub-' . $hub_clean . ( '' !== $sub_clean ? '-' . $sub_clean : '' );
		$day_tag  = gmdate( 'Ymd' ); // Daily freshness for live counts
		$filename = $key_base . '-' . self::VERSION_TAG . '-' . $day_tag . '.png';

		$cached_url = self::get_cached_url_if_exists( $filename );
		if ( '' !== $cached_url ) {
			return array(
				'url'    => $cached_url,
				'width'  => self::CARD_WIDTH,
				'height' => self::CARD_HEIGHT,
				'mime'   => 'image/png',
			);
		}

		if ( self::is_gd_available() ) {
			$binary = self::render_hub_card_png( $hub_clean, $sub_clean );
			if ( '' !== $binary ) {
				self::prune_prefix_cache( $key_base . '-', $filename );
				self::prune_prefix_cache( 'hub-' . $hub_clean . ( '' !== $sub_clean ? '-' . $sub_clean : '' ) . '-', $filename );
				$saved_url = self::write_cache_file( $filename, $binary );
				if ( '' !== $saved_url ) {
					return array(
						'url'    => $saved_url,
						'width'  => self::CARD_WIDTH,
						'height' => self::CARD_HEIGHT,
						'mime'   => 'image/png',
					);
				}
			}
			$endpoint = '/wp-json/hackersshikkhok/v1/og/hub/' . $hub_clean . ( '' !== $sub_clean ? '/' . $sub_clean : '' );
			return array(
				'url'    => home_url( $endpoint ),
				'width'  => self::CARD_WIDTH,
				'height' => self::CARD_HEIGHT,
				'mime'   => 'image/png',
			);
		}

		return array(
			'url'    => self::get_hub_static_fallback_url( $hub_clean, $sub_clean ),
			'width'  => self::CARD_WIDTH,
			'height' => self::CARD_HEIGHT,
			'mime'   => 'image/png',
		);
	}

	/**
	 * REST Handler: /og/post/{id}
	 */
	public static function rest_serve_post_card( WP_REST_Request $request ): void {
		$id   = absint( $request->get_param( 'id' ) );
		$post = $id > 0 ? get_post( $id ) : null;
		if ( $post instanceof WP_Post && self::is_gd_available() ) {
			$bin = self::render_post_card_png( $post );
			if ( '' !== $bin ) {
				self::output_png_binary( $bin, 'post-' . $id . '.png' );
			}
		}
		$post_hub = ( $post instanceof WP_Post ) ? match ( (string) $post->post_type ) {
			'hs_course', 'hs_cyber_lab', 'hs_elite_challenge' => 'courses',
			'hs_question', 'hs_tech_question', 'troubleshooting' => 'forum',
			'tools', 'code', 'projects' => 'tools',
			default => 'categories',
		} : 'home';
		self::serve_static_fallback_png( $post_hub );
	}

	/**
	 * REST Handler: /og/term/{slug}
	 */
	public static function rest_serve_term_card( WP_REST_Request $request ): void {
		$slug = sanitize_key( (string) $request->get_param( 'slug' ) );
		$term = null;
		foreach ( self::TAXONOMY_IMAGE_TARGETS as $tax ) {
			$found = get_term_by( 'slug', $slug, $tax );
			if ( $found instanceof WP_Term ) {
				$term = $found;
				break;
			}
		}
		if ( ! $term instanceof WP_Term ) {
			$found = get_term_by( 'slug', $slug, 'post_tag' );
			if ( $found instanceof WP_Term ) {
				$term = $found;
			}
		}
		if ( $term instanceof WP_Term && self::is_gd_available() ) {
			$bin = self::render_term_card_png( $term );
			if ( '' !== $bin ) {
				self::output_png_binary( $bin, 'hackersshikkhok-category-' . $slug . '.png' );
			}
		}
		$term_hub = ( $term instanceof WP_Term ) ? match ( (string) $term->taxonomy ) {
			'hs_faculty'   => 'courses',
			'hs_tool_type' => 'tools',
			'hs_topic'     => 'forum',
			default        => 'categories',
		} : 'categories';
		self::serve_static_fallback_png( $term_hub );
	}

	/**
	 * REST Handler: /og/hub/{hub}/{sub}
	 */
	public static function rest_serve_hub_card( WP_REST_Request $request ): void {
		$hub = sanitize_key( (string) ( $request->get_param( 'hub' ) ?: 'home' ) );
		$sub = sanitize_key( (string) ( $request->get_param( 'sub' ) ?: '' ) );
		if ( self::is_gd_available() ) {
			$bin = self::render_hub_card_png( $hub, $sub );
			if ( '' !== $bin ) {
				self::output_png_binary( $bin, 'hackersshikkhok-' . $hub . ( $sub ? '-' . $sub : '' ) . '.png' );
			}
		}
		self::serve_static_fallback_png( $hub );
	}

	/**
	 * Automatically generate & attach a real WordPress Featured Image (`_thumbnail_id`) when
	 * any article, course, Q&A, review, price, or news item is published without one.
	 */
	public static function maybe_auto_assign_featured_image_on_publish( string $new_status, string $old_status, mixed $post ): void {
		static $running = false;
		if ( $running || 'publish' !== $new_status || ! ( $post instanceof WP_Post ) ) {
			return;
		}
		if ( wp_is_post_revision( $post->ID ) || wp_is_post_autosave( $post->ID ) ) {
			return;
		}
		if ( ! in_array( (string) $post->post_type, self::FEATURED_IMAGE_CPTS, true ) ) {
			return;
		}
		if ( function_exists( 'hs_get_setting' ) && ! (bool) hs_get_setting( 'auto_featured_image_on_publish', true ) ) {
			return;
		}
		if ( has_post_thumbnail( (int) $post->ID ) ) {
			return;
		}

		$running = true;
		try {
			self::ensure_post_featured_image( (int) $post->ID, false );
		} finally {
			$running = false;
		}
	}

	/**
	 * Ensure a real Media Library Featured Image (`_thumbnail_id`) is attached to `$post_id`.
	 */
	public static function ensure_post_featured_image( int $post_id, bool $force = false ): int {
		$post = get_post( $post_id );
		if ( ! $post instanceof WP_Post ) {
			return 0;
		}
		$existing = (int) get_post_thumbnail_id( $post_id );
		if ( ! $force && $existing > 0 ) {
			return $existing;
		}

		if ( class_exists( '\\HackersShikkhok\\Theme\\Modules\\AI\\VisualAssetFactory' ) ) {
			$cat_key = method_exists( '\\HackersShikkhok\\Theme\\Modules\\AI\\VisualAssetFactory', 'resolve_palette_key_for_post' )
				? \HackersShikkhok\Theme\Modules\AI\VisualAssetFactory::resolve_palette_key_for_post( $post )
				: 'tutorials';
			$label   = (string) get_post_meta( $post_id, '_hs_english_visual_label', true );
			$att_id  = \HackersShikkhok\Theme\Modules\AI\VisualAssetFactory::generate_and_attach_thumbnail(
				$post_id,
				(string) $post->post_title,
				$cat_key,
				$label,
				$force,
				true
			);
			if ( $att_id > 0 ) {
				return $att_id;
			}
		}

		// Guaranteed GD PNG fallback stored directly inside WordPress Media Library
		if ( self::is_gd_available() ) {
			$binary = self::render_post_card_png( $post );
			if ( '' !== $binary ) {
				$uploads = wp_upload_dir();
				if ( empty( $uploads['error'] ) && ! empty( $uploads['path'] ) ) {
					$slug_base = sanitize_title( (string) $post->post_name ) ?: ( 'post-' . $post_id );
					$fname     = wp_unique_filename( $uploads['path'], 'hackersshikkhok-' . substr( $slug_base, 0, 44 ) . '-cover.png' );
					$fpath     = trailingslashit( (string) $uploads['path'] ) . $fname;
					if ( false !== @file_put_contents( $fpath, $binary ) ) {
						require_once ABSPATH . 'wp-admin/includes/image.php';
						$att_id = wp_insert_attachment( array(
							'post_mime_type' => 'image/png',
							'post_title'     => sanitize_text_field( (string) $post->post_title ),
							'post_content'   => '',
							'post_status'    => 'inherit',
							'post_parent'    => $post_id,
						), $fpath, $post_id );
						if ( ! is_wp_error( $att_id ) && $att_id > 0 ) {
							$meta = wp_generate_attachment_metadata( (int) $att_id, $fpath );
							if ( is_array( $meta ) ) {
								wp_update_attachment_metadata( (int) $att_id, $meta );
							}
							update_post_meta( (int) $att_id, '_wp_attachment_image_alt', sanitize_text_field( (string) $post->post_title ) . ' — HackersShikkhok' );
							update_post_meta( (int) $att_id, '_hs_auto_cover_att', '1' );
							set_post_thumbnail( $post_id, (int) $att_id );
							return (int) $att_id;
						}
					}
				}
			}
		}

		return 0;
	}

	/**
	 * Register WP Admin taxonomy term custom image hooks on Categories, Faculties, Tool Types, Topics & Brands.
	 */
	public static function register_taxonomy_image_hooks(): void {
		foreach ( self::TAXONOMY_IMAGE_TARGETS as $tax ) {
			if ( taxonomy_exists( $tax ) ) {
				add_action( "{$tax}_add_form_fields", array( self::class, 'render_term_add_image_field' ), 20 );
				add_action( "{$tax}_edit_form_fields", array( self::class, 'render_term_edit_image_field' ), 20, 2 );
				add_action( "created_{$tax}", array( self::class, 'save_term_image_meta' ), 20 );
				add_action( "edited_{$tax}", array( self::class, 'save_term_image_meta' ), 20 );
			}
		}
	}

	public static function enqueue_taxonomy_media_scripts( string $hook_suffix ): void {
		if ( in_array( $hook_suffix, array( 'edit-tags.php', 'term.php' ), true ) ) {
			wp_enqueue_media();
		}
	}

	public static function render_term_add_image_field(): void {
		wp_nonce_field( 'hs_term_image_nonce', '_hs_term_image_nonce' );
		?>
		<div class="form-field term-group">
			<label for="hs_term_image_id">SEO &amp; Social Share Featured Image (1200×630)</label>
			<input type="hidden" id="hs_term_image_id" name="hs_term_image_id" value="0" />
			<div id="hs-term-img-preview" style="margin:8px 0;"></div>
			<button type="button" class="button hs-term-upload-btn" data-target="#hs_term_image_id" data-preview="#hs-term-img-preview">Select / Upload Category Image</button>
			<button type="button" class="button hs-term-clear-btn" data-target="#hs_term_image_id" data-preview="#hs-term-img-preview" style="margin-left:6px;">Use Auto-Generated Card</button>
			<p class="description">Optional: Upload a custom 1200×630 image. Leave blank to auto-generate a distinct category card.</p>
		</div>
		<?php
		self::print_term_media_inline_js();
	}

	public static function render_term_edit_image_field( WP_Term $term ): void {
		$att_id   = (int) get_term_meta( $term->term_id, self::TERM_IMAGE_META, true );
		$auto_og  = self::resolve_term_og_image( $term );
		$prev_url = $att_id > 0 ? ( wp_get_attachment_image_url( $att_id, 'medium' ) ?: $auto_og['url'] ) : $auto_og['url'];
		wp_nonce_field( 'hs_term_image_nonce', '_hs_term_image_nonce' );
		?>
		<tr class="form-field term-group-wrap">
			<th scope="row"><label for="hs_term_image_id">SEO &amp; Social Featured Image</label></th>
			<td>
				<input type="hidden" id="hs_term_image_id" name="hs_term_image_id" value="<?php echo (int) $att_id; ?>" />
				<div id="hs-term-img-preview" style="margin-bottom:10px;">
					<img src="<?php echo esc_url( (string) $prev_url ); ?>" alt="<?php echo esc_attr( $term->name ); ?>" style="max-width:320px;height:auto;border-radius:8px;border:1px solid #cbd5e1;display:block;" />
					<small style="color:#64748b;display:block;margin-top:4px;"><?php echo $att_id > 0 ? 'Custom Uploaded Image Active' : 'Auto-Generated Unique Category Card Active'; ?></small>
				</div>
				<button type="button" class="button button-secondary hs-term-upload-btn" data-target="#hs_term_image_id" data-preview="#hs-term-img-preview">Choose Custom Image</button>
				<button type="button" class="button hs-term-clear-btn" data-target="#hs_term_image_id" data-preview="#hs-term-img-preview" style="margin-left:6px;">Reset to Auto-Generated Card</button>
				<p class="description">Used as OpenGraph, Google Images &amp; Category Hero Banner across Facebook, TikTok &amp; Search.</p>
			</td>
		</tr>
		<?php
		self::print_term_media_inline_js();
	}

	public static function save_term_image_meta( int $term_id ): void {
		if ( ! current_user_can( 'edit_term', $term_id ) && ! current_user_can( 'manage_categories' ) ) {
			return;
		}
		if ( ! isset( $_POST['_hs_term_image_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_hs_term_image_nonce'] ) ), 'hs_term_image_nonce' ) ) {
			return;
		}
		$att_id = isset( $_POST['hs_term_image_id'] ) ? absint( $_POST['hs_term_image_id'] ) : 0;
		if ( $att_id > 0 ) {
			update_term_meta( $term_id, self::TERM_IMAGE_META, $att_id );
		} else {
			delete_term_meta( $term_id, self::TERM_IMAGE_META );
		}
		self::invalidate_all_cache();
	}

	private static function print_term_media_inline_js(): void {
		static $printed = false;
		if ( $printed ) {
			return;
		}
		$printed = true;
		?>
		<script>
		jQuery(function($){
			$(document).on('click', '.hs-term-upload-btn', function(e){
				e.preventDefault();
				var btn = $(this), target = $(btn.data('target')), preview = $(btn.data('preview'));
				if (typeof wp === 'undefined' || !wp.media) return;
				var frame = wp.media({ title: 'Select SEO & Social Image (1200x630)', button: { text: 'Use Selected Image' }, multiple: false, library: { type: 'image' } });
				frame.on('select', function(){
					var att = frame.state().get('selection').first().toJSON();
					target.val(att.id);
					preview.html('<img src="' + att.url + '" style="max-width:320px;height:auto;border-radius:8px;border:1px solid #cbd5e1;display:block;" /><small style="color:#059669;display:block;margin-top:4px;">Custom Image Selected (Save term to apply)</small>');
				});
				frame.open();
			});
			$(document).on('click', '.hs-term-clear-btn', function(e){
				e.preventDefault();
				var btn = $(this), target = $(btn.data('target')), preview = $(btn.data('preview'));
				target.val('0');
				preview.html('<small style="color:#0284c7;">Reset to Auto-Generated Bespoke Card (Save term to apply)</small>');
			});
		});
		</script>
		<?php
	}

	/**
	 * Clear cached PNG cards cleanly (single post or full cache purge).
	 */
	public static function invalidate_post_cache( int $post_id ): void {
		if ( $post_id <= 0 ) {
			return;
		}
		self::prune_prefix_cache( 'post-' . $post_id . '-', '' );
		$slug_seg = sanitize_title( (string) get_post_field( 'post_name', $post_id ) );
		$ptype    = sanitize_key( (string) get_post_type( $post_id ) );
		if ( '' !== $ptype ) {
			self::prune_prefix_cache( 'hackersshikkhok-' . $ptype . '-' . substr( $slug_seg ?: ( 'id-' . $post_id ), 0, 48 ) . '-' . $post_id . '-', '' );
		}
	}

	public static function invalidate_all_cache(): int {
		$dir = self::get_cache_dir();
		if ( '' === $dir || ! is_dir( $dir ) ) {
			return 0;
		}
		$files = glob( trailingslashit( $dir ) . '*.png' );
		if ( ! is_array( $files ) ) {
			return 0;
		}
		$removed = 0;
		foreach ( $files as $file ) {
			if ( is_file( $file ) && @unlink( $file ) ) {
				$removed++;
			}
		}
		return $removed;
	}

	/**
	 * Count cached social PNG cards for Admin Control Center diagnostics.
	 */
	public static function get_cache_stats(): array {
		$dir = self::get_cache_dir();
		if ( '' === $dir || ! is_dir( $dir ) ) {
			return array( 'count' => 0, 'bytes' => 0 );
		}
		$files = glob( trailingslashit( $dir ) . '*.png' );
		if ( ! is_array( $files ) ) {
			return array( 'count' => 0, 'bytes' => 0 );
		}
		$bytes = 0;
		foreach ( $files as $f ) {
			$bytes += (int) @filesize( $f );
		}
		return array( 'count' => count( $files ), 'bytes' => $bytes );
	}

	/**
	 * Build 1200x630 PNG social card for a single Tool.
	 */
	private static function render_tool_card_png( string $slug ): string {
		$all  = class_exists( UniversalToolRegistry::class ) ? UniversalToolRegistry::get_verified_tools() : array();
		$tool = $all[ $slug ] ?? array(
			'id'         => $slug,
			'name'       => ucwords( str_replace( '-', ' ', $slug ) ),
			'category'   => 'Developer Utilities',
			'short_desc' => 'Free client-side developer and cybersecurity utility with zero server uploads.',
		);

		$cls = class_exists( ToolSeoContentEngine::class )
			? ToolSeoContentEngine::classify_tool( $tool )
			: array(
				'accent'       => '#00f5d4',
				'accent2'      => '#38bdf8',
				'pillar_label' => 'DEVELOPER TOOL',
				'rfc'          => 'UTF-8 · Deterministic Engine',
				'input_spec'   => 'UTF-8 Payload',
				'output_spec'  => 'Verified Output',
				'complexity'   => 'RAM-Only',
			);

		$title    = self::clean_gd_ascii( (string) ( $tool['name'] ?? ucwords( str_replace( '-', ' ', $slug ) ) ), 'Free Online Developer Tool' );
		$badge    = strtoupper( self::clean_gd_ascii( (string) ( $cls['pillar_label'] ?? 'DEVELOPER TOOL' ), 'VERIFIED TOOL' ) );
		$desc     = self::clean_gd_ascii( (string) ( $tool['short_desc'] ?? ( $tool['description'] ?? 'Instant privacy-first utility running in browser RAM.' ) ), '100% browser-native execution with zero server uploads.' );
		$rfc_spec = self::clean_gd_ascii( (string) ( $cls['rfc'] ?? 'UTF-8 · Client-Native Web API' ), 'UTF-8 · Deterministic Browser Engine' );

		$accent_rgb  = self::hex_to_rgb( (string) ( $cls['accent'] ?? '#00f5d4' ), array( 0, 245, 212 ) );
		$accent2_rgb = self::hex_to_rgb( (string) ( $cls['accent2'] ?? '#38bdf8' ), array( 56, 189, 248 ) );

		$pillar_slug = class_exists( VerifiedToolsCatalog::class )
			? VerifiedToolsCatalog::resolve_pillar_slug( $slug, (string) ( $tool['category'] ?? '' ) )
			: 'generators-utils';
		$scene_map = array(
			'security-crypto'  => 'shield',
			'web-json'         => 'code',
			'encoding-data'    => 'tool_pipeline',
			'network-dns'      => 'neural',
			'text-docs'        => 'cards',
			'generators-utils' => 'chart',
		);
		$palette = array(
			'bg1'     => array( 7, 13, 28 ),
			'bg2'     => array( max( 8, (int) ( $accent2_rgb[0] * 0.28 ) ), max( 24, (int) ( $accent2_rgb[1] * 0.34 ) ), max( 48, (int) ( $accent2_rgb[2] * 0.45 ) ) ),
			'accent'  => $accent_rgb,
			'accent2' => $accent2_rgb,
			'scene'   => $scene_map[ $pillar_slug ] ?? 'tool_pipeline',
		);

		return self::compose_pro_social_card_png( array(
			'badge'       => $badge . '  ·  FREE ONLINE TOOL',
			'headline'    => $title,
			'subtitle'    => $desc,
			'meta_left'   => $rfc_spec . '  ·  RAM-Only Privacy',
			'meta_right'  => 'hackersshikkhok.com/tools/' . $slug,
			'pill_items'  => array(
				'Zero Server Upload',
				self::clean_gd_ascii( (string) ( $cls['input_spec'] ?? 'Instant Input' ), 'Instant Input' ),
				self::clean_gd_ascii( (string) ( $cls['output_spec'] ?? 'Clean Output' ), 'Clean Output' ),
			),
			'palette'     => $palette,
			'feature_img' => '',
		) );
	}

	/**
	 * Build 1200x630 PNG social card for any Post / Course / Q&A / Review / Price / News / Page.
	 */
	private static function render_post_card_png( WP_Post $post ): string {
		$post_id = (int) $post->ID;
		$pt      = (string) $post->post_type;

		$badge_map = array(
			'post'             => 'TECH ARTICLE',
			'tutorials'        => 'PRACTICAL TUTORIAL',
			'cyber'            => 'CYBERSECURITY GUIDE',
			'troubleshooting'  => 'ROOT CAUSE FIX',
			'projects'         => 'OPEN SOURCE PROJECT',
			'code'             => 'VERIFIED CODE VAULT',
			'device_review'    => 'EXPERT DEVICE REVIEW',
			'device_price'     => 'DEVICE PRICE BD',
			'tech_news'        => 'TECH NEWS PULSE',
			'hs_course'        => 'ACADEMY COURSE',
			'hs_cyber_lab'     => 'HANDS-ON CYBER LAB',
			'hs_elite_challenge' => 'ELITE CTF CHALLENGE',
			'hs_question'      => 'COMMUNITY Q&A',
			'hs_tech_question' => 'TECH DISCUSSION',
			'hs_video'         => 'VIDEO BRIEFING',
			'hs_resource'      => 'FREE DOWNLOAD RESOURCE',
			'hs_notice'        => 'OFFICIAL NOTICE',
			'page'             => 'HACKERSSHIKKHOK PORTAL',
		);

		$palette_map = array(
			'cyber'         => array( 'bg1' => array( 6, 30, 34 ), 'bg2' => array( 10, 88, 76 ), 'accent' => array( 16, 185, 129 ), 'accent2' => array( 110, 231, 183 ), 'scene' => 'shield' ),
			'hs_course'     => array( 'bg1' => array( 15, 20, 48 ), 'bg2' => array( 67, 56, 202 ), 'accent' => array( 167, 139, 250 ), 'accent2' => array( 56, 189, 248 ), 'scene' => 'academy' ),
			'hs_question'   => array( 'bg1' => array( 17, 24, 56 ), 'bg2' => array( 37, 99, 235 ), 'accent' => array( 56, 189, 248 ), 'accent2' => array( 0, 245, 212 ), 'scene' => 'forum' ),
			'device_review' => array( 'bg1' => array( 36, 11, 28 ), 'bg2' => array( 136, 19, 55 ), 'accent' => array( 251, 113, 133 ), 'accent2' => array( 251, 191, 36 ), 'scene' => 'review' ),
			'device_price'  => array( 'bg1' => array( 7, 36, 28 ), 'bg2' => array( 5, 110, 78 ), 'accent' => array( 52, 211, 153 ), 'accent2' => array( 251, 191, 36 ), 'scene' => 'chart' ),
			'tech_news'     => array( 'bg1' => array( 38, 14, 18 ), 'bg2' => array( 154, 52, 18 ), 'accent' => array( 251, 146, 60 ), 'accent2' => array( 253, 224, 71 ), 'scene' => 'pulse' ),
			'code'          => array( 'bg1' => array( 10, 22, 48 ), 'bg2' => array( 14, 116, 144 ), 'accent' => array( 34, 211, 238 ), 'accent2' => array( 52, 211, 153 ), 'scene' => 'code' ),
		);

		$palette = $palette_map[ $pt ] ?? array(
			'bg1'     => array( 8, 15, 32 ),
			'bg2'     => array( 20, 62, 118 ),
			'accent'  => array( 0, 245, 212 ),
			'accent2' => array( 56, 189, 248 ),
			'scene'   => 'shield',
		);

		$cat_name = '';
		foreach ( array( 'category', 'news_category', 'hs_faculty', 'hs_topic', 'device_brand' ) as $tax ) {
			$terms = get_the_terms( $post_id, $tax );
			if ( ! empty( $terms ) && ! is_wp_error( $terms ) && isset( $terms[0] ) && 'uncategorized' !== $terms[0]->slug ) {
				$cat_name = self::clean_gd_ascii( (string) $terms[0]->name, '' );
				if ( '' !== $cat_name ) {
					break;
				}
			}
		}

		$base_badge = $badge_map[ $pt ] ?? 'FEATURED RESOURCE';
		$badge      = '' !== $cat_name ? strtoupper( $cat_name ) . '  ·  ' . $base_badge : $base_badge;

		$headline = self::pick_post_gd_headline( $post, $base_badge );
		$author   = self::clean_gd_ascii( (string) get_the_author_meta( 'display_name', (int) $post->post_author ), 'HackersShikkhok Editorial' );
		$excerpt  = self::pick_post_gd_subtitle( $post, $cat_name ?: 'HackersShikkhok Knowledge Portal' );

		$pills = array();
		if ( 'hs_course' === $pt ) {
			$wks     = max( 1, (int) ( get_post_meta( $post_id, '_hs_duration_weeks', true ) ?: 4 ) );
			$price   = (float) get_post_meta( $post_id, '_hs_price_bdt', true );
			$pills   = array( $wks . ' Weeks Track', $price <= 0 ? 'Free Access' : 'BDT ' . number_format( $price ), 'Verified Cert' );
		} elseif ( 'hs_question' === $pt || 'hs_tech_question' === $pt ) {
			$ans   = (int) get_comments_number( $post_id );
			$pills = array( $ans . ' Answers', 'Community Verified', 'Security Q&A' );
		} else {
			$wc    = max( 150, str_word_count( wp_strip_all_tags( (string) $post->post_content ) ) );
			$mins  = max( 1, (int) round( $wc / 200 ) );
			$pills = array( $mins . ' Min Read', 'Verified Guide', 'HackersShikkhok' );
		}

		// Locate local thumbnail file (supports PNG, JPG, WebP!) so custom photos/AI covers show clearly
		$feature_img_path = '';
		$thumb_id         = (int) get_post_thumbnail_id( $post_id );
		if ( $thumb_id > 0 ) {
			$file_path = (string) get_attached_file( $thumb_id );
			if ( '' !== $file_path && file_exists( $file_path ) && is_readable( $file_path ) ) {
				$mime = strtolower( (string) get_post_mime_type( $thumb_id ) );
				if ( in_array( $mime, array( 'image/jpeg', 'image/jpg', 'image/png', 'image/webp' ), true ) ) {
					$feature_img_path = $file_path;
				}
			}
		}

		return self::compose_pro_social_card_png( array(
			'badge'       => $badge,
			'headline'    => $headline,
			'subtitle'    => $excerpt,
			'meta_left'   => 'By ' . $author . '  ·  ' . get_the_date( 'M j, Y', $post_id ),
			'meta_right'  => 'hackersshikkhok.com',
			'pill_items'  => $pills,
			'palette'     => $palette,
			'feature_img' => $feature_img_path,
		) );
	}

	/**
	 * Build 1200x630 PNG social card for Category, Tag, Faculty, Tool Type, News Cat & Topic archives.
	 * Each slug receives its OWN vivid jewel gradient + bespoke showcase vector icon so no two categories share the same visual.
	 */
	private static function render_term_card_png( WP_Term $term ): string {
		$tax       = (string) $term->taxonomy;
		$slug      = sanitize_key( $term->slug );
		$term_name = self::clean_gd_ascii( (string) $term->name, ucwords( str_replace( '-', ' ', $slug ) ) );
		$raw_desc  = wp_strip_all_tags( (string) term_description( $term->term_id, $tax ) );
		$desc      = self::clean_gd_ascii( $raw_desc, '' );

		if ( '' === $desc && class_exists( CategoryArchitecture::class ) ) {
			$defs = array_merge(
				CategoryArchitecture::get_pillar_definitions(),
				CategoryArchitecture::get_tool_category_definitions(),
				CategoryArchitecture::get_faculty_definitions()
			);
			if ( isset( $defs[ $slug ]['desc'] ) ) {
				$desc = self::clean_gd_ascii( (string) $defs[ $slug ]['desc'], '' );
			}
		}
		if ( '' === $desc ) {
			$desc = "Curated tutorials, defensive engineering guides, and practical labs in {$term_name} on HackersShikkhok.";
		}

		$kicker_map = array(
			'hs_faculty'      => 'ACADEMY FACULTY TRACK',
			'hs_topic'        => 'COMMUNITY FORUM TOPIC',
			'hs_tool_type'    => 'DEVELOPER TOOL CATEGORY',
			'news_category'   => 'TECH NEWS CATEGORY',
			'device_brand'    => 'HARDWARE BRAND INTELLIGENCE',
			'device_category' => 'DEVICE CATEGORY',
		);
		$kicker = $kicker_map[ $tax ] ?? 'KNOWLEDGE CATEGORY ARCHIVE';

		$term_palettes = array(
			'cybersecurity'        => array( 'bg1' => array( 6, 48, 38 ), 'bg2' => array( 13, 148, 136 ), 'accent' => array( 110, 231, 183 ), 'accent2' => array( 56, 189, 248 ), 'scene' => 'shield', 'pills' => array( 'OWASP Top 10', 'Pentest Labs', 'Zero-Trust Defense' ) ),
			'web-development'      => array( 'bg1' => array( 23, 37, 84 ), 'bg2' => array( 37, 99, 235 ), 'accent' => array( 147, 197, 253 ), 'accent2' => array( 0, 245, 212 ), 'scene' => 'code', 'pills' => array( 'WordPress & PHP', 'TypeScript & APIs', 'Clean UI Systems' ) ),
			'ai-engineering'       => array( 'bg1' => array( 59, 7, 100 ), 'bg2' => array( 124, 58, 237 ), 'accent' => array( 216, 180, 254 ), 'accent2' => array( 244, 114, 182 ), 'scene' => 'neural', 'pills' => array( 'LLM Workflows', 'Prompt Security', 'Python Automation' ) ),
			'linux-networking'     => array( 'bg1' => array( 12, 45, 72 ), 'bg2' => array( 2, 132, 199 ), 'accent' => array( 125, 211, 252 ), 'accent2' => array( 253, 224, 71 ), 'scene' => 'tool_pipeline', 'pills' => array( 'Linux Hardening', 'DNS & TCP/IP', 'Docker & DevOps' ) ),
			'coding-programming'   => array( 'bg1' => array( 17, 62, 58 ), 'bg2' => array( 15, 118, 110 ), 'accent' => array( 94, 234, 212 ), 'accent2' => array( 96, 165, 250 ), 'scene' => 'code', 'pills' => array( 'Python & Go', 'Algorithms', 'Clean Architecture' ) ),
			'tutorials'            => array( 'bg1' => array( 18, 42, 92 ), 'bg2' => array( 14, 116, 144 ), 'accent' => array( 56, 189, 248 ), 'accent2' => array( 52, 211, 153 ), 'scene' => 'academy', 'pills' => array( 'Step-by-Step', 'Verified Code', 'Beginner to Pro' ) ),
			'software-apps'        => array( 'bg1' => array( 74, 20, 108 ), 'bg2' => array( 168, 85, 247 ), 'accent' => array( 240, 171, 252 ), 'accent2' => array( 56, 189, 248 ), 'scene' => 'cards', 'pills' => array( 'Open Source Apps', 'Dev Utilities', 'Privacy Workflows' ) ),
			'tech-career'          => array( 'bg1' => array( 82, 34, 8 ), 'bg2' => array( 217, 119, 6 ), 'accent' => array( 253, 224, 71 ), 'accent2' => array( 251, 146, 60 ), 'scene' => 'chart', 'pills' => array( 'Career Roadmaps', 'Bug Bounty', 'Tech Interviews' ) ),
			'notice'               => array( 'bg1' => array( 92, 18, 36 ), 'bg2' => array( 190, 24, 93 ), 'accent' => array( 253, 164, 175 ), 'accent2' => array( 253, 224, 71 ), 'scene' => 'pulse', 'pills' => array( 'Official Updates', 'Platform Releases', 'Community Alerts' ) ),
			'cyber-defense'        => array( 'bg1' => array( 6, 48, 38 ), 'bg2' => array( 5, 150, 105 ), 'accent' => array( 110, 231, 183 ), 'accent2' => array( 0, 245, 212 ), 'scene' => 'shield', 'pills' => array( 'Blue Team', 'OWASP Labs', 'Verified Certificate' ) ),
			'fullstack-wordpress'  => array( 'bg1' => array( 23, 37, 84 ), 'bg2' => array( 29, 78, 216 ), 'accent' => array( 147, 197, 253 ), 'accent2' => array( 0, 245, 212 ), 'scene' => 'code', 'pills' => array( 'PHP 8.2+', 'REST APIs', 'Verified Certificate' ) ),
			'python-automation'    => array( 'bg1' => array( 12, 48, 66 ), 'bg2' => array( 14, 116, 144 ), 'accent' => array( 103, 232, 249 ), 'accent2' => array( 253, 224, 71 ), 'scene' => 'tool_pipeline', 'pills' => array( 'Python & Bash', 'DevSecOps', 'Verified Certificate' ) ),
			'ai-systems'           => array( 'bg1' => array( 62, 12, 104 ), 'bg2' => array( 147, 51, 234 ), 'accent' => array( 233, 213, 255 ), 'accent2' => array( 56, 189, 248 ), 'scene' => 'neural', 'pills' => array( 'AI Engineering', 'Prompt Safety', 'Verified Certificate' ) ),
		);

		$fallback_cycle = array(
			array( 'bg1' => array( 9, 28, 58 ), 'bg2' => array( 37, 99, 235 ), 'accent' => array( 0, 245, 212 ), 'accent2' => array( 56, 189, 248 ), 'scene' => 'cards' ),
			array( 'bg1' => array( 6, 42, 44 ), 'bg2' => array( 13, 148, 136 ), 'accent' => array( 110, 231, 183 ), 'accent2' => array( 125, 211, 252 ), 'scene' => 'shield' ),
			array( 'bg1' => array( 52, 16, 84 ), 'bg2' => array( 124, 58, 237 ), 'accent' => array( 216, 180, 254 ), 'accent2' => array( 244, 114, 182 ), 'scene' => 'neural' ),
			array( 'bg1' => array( 68, 28, 12 ), 'bg2' => array( 217, 119, 6 ), 'accent' => array( 253, 224, 71 ), 'accent2' => array( 251, 146, 60 ), 'scene' => 'chart' ),
			array( 'bg1' => array( 64, 14, 34 ), 'bg2' => array( 225, 29, 72 ), 'accent' => array( 253, 164, 175 ), 'accent2' => array( 251, 191, 36 ), 'scene' => 'pulse' ),
		);
		$picked = $term_palettes[ $slug ] ?? $fallback_cycle[ abs( crc32( $tax . ':' . $slug ) ) % count( $fallback_cycle ) ];

		return self::compose_pro_social_card_png( array(
			'badge'       => $kicker,
			'headline'    => $term_name,
			'subtitle'    => $desc,
			'meta_left'   => max( 1, (int) $term->count ) . ' Published Resources  ·  Updated Daily',
			'meta_right'  => 'hackersshikkhok.com/' . ( 'category' === $tax ? 'category/' . $slug : $slug ),
			'pill_items'  => $picked['pills'] ?? array( 'Deep Tutorials', 'Hands-On Labs', 'Free Access' ),
			'palette'     => $picked,
			'feature_img' => '',
		) );
	}

	/**
	 * Build 1200x630 PNG social card for Platform Hubs, Individual Tool Categories, Course Faculties & Archives.
	 */
	private static function render_hub_card_png( string $hub, string $sub ): string {
		$tools_cnt   = 118;
		$cat_counts  = array();
		if ( function_exists( 'hs_get_tools_catalog_summary_cached' ) ) {
			$summary    = hs_get_tools_catalog_summary_cached();
			$tools_cnt  = max( 118, (int) ( $summary['verified_count'] ?? 118 ) );
			$cat_counts = is_array( $summary['pillar_counts'] ?? null ) ? $summary['pillar_counts'] : array();
		}
		$course_cnt = max( 1, (int) ( wp_count_posts( 'hs_course' )->publish ?? 0 ) );
		$qa_cnt     = max( 1, (int) ( wp_count_posts( 'hs_question' )->publish ?? 0 ) );
		$post_cnt   = max( 1, (int) ( wp_count_posts( 'post' )->publish ?? 0 ) );

		// Per-Tool Category distinct bespoke artwork (`/tools/category/{slug}/` & `/tools/{popular|trending|latest}/`)
		if ( 'tools' === $hub && '' !== $sub ) {
			$tool_cat_designs = array(
				'security-crypto' => array(
					'badge'    => 'TOOL CATEGORY  ·  SECURITY & CRYPTOGRAPHY',
					'headline' => 'Security, Hashing & Crypto Tools',
					'subtitle' => 'Password strength & CSPRNG generators, HMAC/SHA hashing, JWT token decoders, CSP builders & security audits in RAM.',
					'pills'    => array( 'CSPRNG Crypto', 'JWT & HMAC', 'Zero Upload' ),
					'palette'  => array( 'bg1' => array( 6, 48, 38 ), 'bg2' => array( 13, 148, 136 ), 'accent' => array( 110, 231, 183 ), 'accent2' => array( 0, 245, 212 ), 'scene' => 'shield' ),
				),
				'web-json' => array(
					'badge'    => 'TOOL CATEGORY  ·  WEB & JSON ENGINEERING',
					'headline' => 'Web, JSON, CSS & Regex Tools',
					'subtitle' => 'JSON/YAML formatters, code diff checkers, CSS/RGB labs, HTML sanitizers & live Regex evaluators inside browser RAM.',
					'pills'    => array( 'JSON & Regex', 'CSS / RGB Lab', 'Instant Format' ),
					'palette'  => array( 'bg1' => array( 23, 37, 84 ), 'bg2' => array( 37, 99, 235 ), 'accent' => array( 147, 197, 253 ), 'accent2' => array( 56, 189, 248 ), 'scene' => 'code' ),
				),
				'encoding-data' => array(
					'badge'    => 'TOOL CATEGORY  ·  ENCODERS & PARSERS',
					'headline' => 'Base64, Hex, UTF-8 & Data Parsers',
					'subtitle' => 'Deterministic encoders & converters for Base64, URL, Hex, Binary, Unicode, CSV/JSON & Unix timestamps.',
					'pills'    => array( 'Base64 & Hex', 'Full UTF-8', 'Zero Server' ),
					'palette'  => array( 'bg1' => array( 59, 7, 100 ), 'bg2' => array( 124, 58, 237 ), 'accent' => array( 216, 180, 254 ), 'accent2' => array( 244, 114, 182 ), 'scene' => 'tool_pipeline' ),
				),
				'network-dns' => array(
					'badge'    => 'TOOL CATEGORY  ·  NETWORK, IP & DNS',
					'headline' => 'IPv4, CIDR Subnet & DNS Lab Tools',
					'subtitle' => 'Instant CIDR subnet calculators, IP range splitters, DNS lookup syntax generators & network port references.',
					'pills'    => array( 'IPv4 & CIDR', 'DNS Syntax', 'Port Reference' ),
					'palette'  => array( 'bg1' => array( 12, 48, 72 ), 'bg2' => array( 2, 132, 199 ), 'accent' => array( 125, 211, 252 ), 'accent2' => array( 253, 224, 71 ), 'scene' => 'neural' ),
				),
				'text-docs' => array(
					'badge'    => 'TOOL CATEGORY  ·  TEXT & DOCUMENTS',
					'headline' => 'TXT File Maker, Word Counter & Docs',
					'subtitle' => 'Online .txt file creator with auto-saved drafts, word & Bengali character counter, case converter & Markdown helpers.',
					'pills'    => array( 'TXT File Maker', 'Bengali & EN', 'Word Counter' ),
					'palette'  => array( 'bg1' => array( 78, 34, 10 ), 'bg2' => array( 217, 119, 6 ), 'accent' => array( 253, 224, 71 ), 'accent2' => array( 251, 146, 60 ), 'scene' => 'cards' ),
				),
				'generators-utils' => array(
					'badge'    => 'TOOL CATEGORY  ·  GENERATORS & UTILS',
					'headline' => 'UUID, Password, Contrast & SEO Tools',
					'subtitle' => 'UUID v4 generators, WCAG color contrast checkers, QR/slug builders, timestamps & developer productivity utilities.',
					'pills'    => array( 'UUID & Keys', 'WCAG Contrast', 'SEO Utilities' ),
					'palette'  => array( 'bg1' => array( 68, 12, 42 ), 'bg2' => array( 219, 39, 119 ), 'accent' => array( 249, 168, 212 ), 'accent2' => array( 56, 189, 248 ), 'scene' => 'chart' ),
				),
			);

			if ( isset( $tool_cat_designs[ $sub ] ) ) {
				$tcd   = $tool_cat_designs[ $sub ];
				$c_cnt = max( 8, (int) ( $cat_counts[ $sub ] ?? 16 ) );
				return self::compose_pro_social_card_png( array(
					'badge'       => $tcd['badge'],
					'headline'    => $tcd['headline'],
					'subtitle'    => $tcd['subtitle'],
					'meta_left'   => $c_cnt . ' Verified Browser Tools  ·  RAM-Only Privacy',
					'meta_right'  => 'hackersshikkhok.com/tools/category/' . $sub,
					'pill_items'  => $tcd['pills'],
					'palette'     => $tcd['palette'],
					'feature_img' => '',
				) );
			}
		}

		// Per-Course Faculty & Seed Course distinct bespoke artwork (`/courses/faculty/{slug}/` & `/academy/?course_id=...`)
		if ( 'courses' === $hub && '' !== $sub ) {
			$fac_designs = array(
				'cyber-defense' => array(
					'badge'    => 'ACADEMY FACULTY  ·  CYBER DEFENSE',
					'headline' => 'Cyber Defense & Ethical Hacking',
					'subtitle' => 'Network defense, OWASP Top 10, defensive hardening, SIEM workflows & hands-on ethical security labs with SHA-256 certificates.',
					'pills'    => array( 'OWASP Defense', 'CTF Labs', 'Verified Cert' ),
					'palette'  => array( 'bg1' => array( 6, 48, 42 ), 'bg2' => array( 13, 148, 136 ), 'accent' => array( 110, 231, 183 ), 'accent2' => array( 0, 245, 212 ), 'scene' => 'shield' ),
				),
				'fullstack-wordpress' => array(
					'badge'    => 'ACADEMY FACULTY  ·  FULL-STACK & WP',
					'headline' => 'WordPress & Full-Stack Engineering',
					'subtitle' => 'Master secure PHP 8.2+, WordPress plugin/theme architecture, REST APIs, database hardening & modern TypeScript interfaces.',
					'pills'    => array( 'PHP & WP Core', 'REST Security', 'Verified Cert' ),
					'palette'  => array( 'bg1' => array( 23, 37, 84 ), 'bg2' => array( 37, 99, 235 ), 'accent' => array( 147, 197, 253 ), 'accent2' => array( 56, 189, 248 ), 'scene' => 'code' ),
				),
				'python-automation' => array(
					'badge'    => 'ACADEMY FACULTY  ·  DEVSECOPS',
					'headline' => 'Python, Linux & DevSecOps Track',
					'subtitle' => 'Linux server hardening, Bash automation, Python defensive security tools, Docker containers & CI/CD security gates.',
					'pills'    => array( 'Linux & Bash', 'Python Tools', 'Docker Security' ),
					'palette'  => array( 'bg1' => array( 12, 48, 68 ), 'bg2' => array( 8, 145, 178 ), 'accent' => array( 103, 232, 249 ), 'accent2' => array( 253, 224, 71 ), 'scene' => 'tool_pipeline' ),
				),
				'ai-systems' => array(
					'badge'    => 'ACADEMY FACULTY  ·  APPLIED AI',
					'headline' => 'Applied AI & Prompt Security',
					'subtitle' => 'Reliable LLM architectures, prompt injection defense, RAG pipelines, JSON structured extraction & local AI automation.',
					'pills'    => array( 'LLM Security', 'AI Pipelines', 'Verified Cert' ),
					'palette'  => array( 'bg1' => array( 59, 7, 100 ), 'bg2' => array( 124, 58, 237 ), 'accent' => array( 216, 180, 254 ), 'accent2' => array( 244, 114, 182 ), 'scene' => 'neural' ),
				),
			);

			if ( isset( $fac_designs[ $sub ] ) ) {
				$fd = $fac_designs[ $sub ];
				return self::compose_pro_social_card_png( array(
					'badge'       => $fd['badge'],
					'headline'    => $fd['headline'],
					'subtitle'    => $fd['subtitle'],
					'meta_left'   => 'Free Practical Modules  ·  Interactive CTF  ·  Academy',
					'meta_right'  => 'hackersshikkhok.com/courses/faculty/' . $sub,
					'pill_items'  => $fd['pills'],
					'palette'     => $fd['palette'],
					'feature_img' => '',
				) );
			}

			if ( class_exists( '\\HackersShikkhok\\Theme\\Modules\\LMS\\VerifiedCoursesSeed' ) ) {
				foreach ( \HackersShikkhok\Theme\Modules\LMS\VerifiedCoursesSeed::get_courses() as $sc ) {
					if ( sanitize_title( (string) ( $sc['courseId'] ?? '' ) ) === $sub ) {
						$c_title  = self::clean_gd_ascii( (string) ( $sc['titleEn'] ?? ucwords( str_replace( '-', ' ', $sub ) ) ), 'Academy Course' );
						$c_fac    = sanitize_key( (string) ( $sc['categoryId'] ?? 'cyber-defense' ) );
						$c_wks    = max( 1, (int) ( $sc['durationWeeks'] ?? 4 ) );
						$c_price  = (float) ( $sc['priceBdt'] ?? 0 );
						$c_pal    = $fac_designs[ $c_fac ]['palette'] ?? array( 'bg1' => array( 17, 15, 48 ), 'bg2' => array( 79, 70, 229 ), 'accent' => array( 167, 139, 250 ), 'accent2' => array( 0, 245, 212 ), 'scene' => 'academy' );
						return self::compose_pro_social_card_png( array(
							'badge'       => 'ACADEMY COURSE  ·  ' . strtoupper( str_replace( '-', ' ', $c_fac ) ),
							'headline'    => $c_title,
							'subtitle'    => 'Structured hands-on video modules, practical security labs & verifiable HMAC-SHA256 certificate.',
							'meta_left'   => $c_wks . ' Weeks Track  ·  Verified Certificate',
							'meta_right'  => 'hackersshikkhok.com/courses/' . $sub,
							'pill_items'  => array( $c_wks . ' Weeks', $c_price <= 0 ? 'Free Track' : 'BDT ' . number_format( $c_price ), 'Verified Cert' ),
							'palette'     => $c_pal,
							'feature_img' => '',
						) );
					}
				}
			}
		}

		$cards = array(
			'tools' => array(
				'badge'    => 'BROWSER DEVELOPER SUITE  ·  ZERO UPLOADS',
				'headline' => '' !== $sub ? ucwords( str_replace( '-', ' ', $sub ) ) . ' Tools' : $tools_cnt . '+ Free Online Developer & Cyber Tools',
				'subtitle' => 'Privacy-first browser utilities for JSON, JWT, Hashing, CIDR Networking, Encoding & Security Audits — instant client-side execution.',
				'meta'     => $tools_cnt . '+ Active Tools  ·  Zero Server Upload',
				'pills'    => array( 'Client-Side Privacy', 'UTF-8 & Bengali', 'Unlimited Free' ),
				'palette'  => array( 'bg1' => array( 6, 20, 34 ), 'bg2' => array( 13, 112, 110 ), 'accent' => array( 0, 245, 212 ), 'accent2' => array( 56, 189, 248 ), 'scene' => 'tool_pipeline' ),
			),
			'courses' => array(
				'badge'    => 'HACKERSSHIKKHOK CYBER ACADEMY',
				'headline' => '' !== $sub ? ucwords( str_replace( '-', ' ', $sub ) ) . ' Track' : 'Cybersecurity & Engineering Academy',
				'subtitle' => 'Structured hands-on video courses, practical defensive cyber labs, CTF challenges & verifiable digital completion certificates.',
				'meta'     => $course_cnt . ' Live Tracks  ·  Free & Pro Mentorship',
				'pills'    => array( 'Practical Labs', 'Interactive CTF', 'Verified Certificate' ),
				'palette'  => array( 'bg1' => array( 17, 15, 48 ), 'bg2' => array( 79, 70, 229 ), 'accent' => array( 167, 139, 250 ), 'accent2' => array( 0, 245, 212 ), 'scene' => 'academy' ),
			),
			'forum' => array(
				'badge'    => 'COMMUNITY Q&A & TECH FORUM',
				'headline' => 'Security & Developer Q&A Community',
				'subtitle' => 'Ask technical questions, debug code issues, share cybersecurity insights, and earn reputation XP from verified solutions.',
				'meta'     => $qa_cnt . '+ Community Threads  ·  Verified Solutions',
				'pills'    => array( 'Peer Reviewed', 'Fast Solutions', 'Scholar XP Rewards' ),
				'palette'  => array( 'bg1' => array( 12, 24, 52 ), 'bg2' => array( 37, 99, 235 ), 'accent' => array( 56, 189, 248 ), 'accent2' => array( 0, 245, 212 ), 'scene' => 'forum' ),
			),
			'categories' => array(
				'badge'    => 'KNOWLEDGE PILLARS & TOPIC DIRECTORY',
				'headline' => 'All Engineering Categories & Guides',
				'subtitle' => 'Explore curated cybersecurity advisories, Linux tutorials, coding patterns, troubleshooting playbooks & AI workflows.',
				'meta'     => $post_cnt . '+ Published Guides Across All Pillars',
				'pills'    => array( 'Cybersecurity', 'Web & WordPress', 'AI & Linux' ),
				'palette'  => array( 'bg1' => array( 9, 17, 38 ), 'bg2' => array( 14, 116, 144 ), 'accent' => array( 0, 245, 212 ), 'accent2' => array( 167, 139, 250 ), 'scene' => 'cards' ),
			),
			'tutorials' => array(
				'badge'    => 'STEP-BY-STEP ENGINEERING GUIDES',
				'headline' => 'Practical Linux, Cyber & Dev Tutorials',
				'subtitle' => 'Production-grade walkthroughs, command references, secure configurations & verified code labs.',
				'meta'     => 'Verified Technical Playbooks',
				'pills'    => array( 'Command Labs', 'Security Hardening', 'Copy-Ready Code' ),
				'palette'  => array( 'bg1' => array( 12, 32, 74 ), 'bg2' => array( 14, 116, 144 ), 'accent' => array( 56, 189, 248 ), 'accent2' => array( 0, 245, 212 ), 'scene' => 'academy' ),
			),
			'cyber' => array(
				'badge'    => 'DEFENSIVE CYBERSECURITY RESEARCH',
				'headline' => 'Defensive Security & Ethical Hacking Hub',
				'subtitle' => 'OWASP Top 10 defenses, incident response playbooks, SIEM rules & vulnerability analysis.',
				'meta'     => 'White-Hat Defensive Intelligence',
				'pills'    => array( 'OWASP Defense', 'SOC Playbooks', 'Zero-Trust' ),
				'palette'  => array( 'bg1' => array( 6, 36, 32 ), 'bg2' => array( 13, 148, 136 ), 'accent' => array( 110, 231, 183 ), 'accent2' => array( 56, 189, 248 ), 'scene' => 'shield' ),
			),
			'code' => array(
				'badge'    => 'VERIFIED CODE SNIPPETS & PATTERNS',
				'headline' => 'Secure Code Vault & Engineering Snippets',
				'subtitle' => 'Hardened PHP, WordPress, Python, Bash & TypeScript patterns reviewed for production safety.',
				'meta'     => 'Clean Audited Snippets',
				'pills'    => array( 'PHP & Python', 'TypeScript APIs', 'Audited Patterns' ),
				'palette'  => array( 'bg1' => array( 14, 24, 54 ), 'bg2' => array( 37, 99, 235 ), 'accent' => array( 147, 197, 253 ), 'accent2' => array( 0, 245, 212 ), 'scene' => 'code' ),
			),
			'projects' => array(
				'badge'    => 'OPEN SOURCE SECURITY & DEV BUILDS',
				'headline' => 'Real-World Open Source Engineering Projects',
				'subtitle' => 'Full architecture breakdowns, defensive tools & practical capstone builds for modern engineers.',
				'meta'     => 'End-to-End Architecture',
				'pills'    => array( 'Open Source', 'Architecture', 'Practical Builds' ),
				'palette'  => array( 'bg1' => array( 28, 22, 68 ), 'bg2' => array( 79, 70, 229 ), 'accent' => array( 199, 210, 254 ), 'accent2' => array( 56, 189, 248 ), 'scene' => 'cards' ),
			),
			'troubleshooting' => array(
				'badge'    => 'ROOT CAUSE & SERVER DIAGNOSTICS',
				'headline' => 'Linux, WordPress & Network Troubleshooting',
				'subtitle' => 'Step-by-step error fixes, database recovery checklists, SSL/DNS debugging & server stability guides.',
				'meta'     => 'Rapid Incident Resolution',
				'pills'    => array( 'Root Cause Fix', 'Linux & Nginx', 'WP Diagnostics' ),
				'palette'  => array( 'bg1' => array( 54, 24, 8 ), 'bg2' => array( 180, 83, 9 ), 'accent' => array( 253, 224, 71 ), 'accent2' => array( 251, 146, 60 ), 'scene' => 'tool_pipeline' ),
			),
			'author' => array(
				'badge'    => 'INSTRUCTOR & CONTRIBUTOR PROFILE',
				'headline' => '' !== $sub ? ucwords( str_replace( '-', ' ', $sub ) ) . ' — Author' : 'HackersShikkhok Instructor Profile',
				'subtitle' => 'Verified published tutorials, security advisories, open engineering solutions & academy contributions.',
				'meta'     => 'Verified Platform Contributor',
				'pills'    => array( 'Verified Author', 'Peer Reviewed', 'Technical Guides' ),
				'palette'  => array( 'bg1' => array( 10, 24, 50 ), 'bg2' => array( 30, 64, 175 ), 'accent' => array( 56, 189, 248 ), 'accent2' => array( 0, 245, 212 ), 'scene' => 'academy' ),
			),
			'reviews' => array(
				'badge'    => 'INDEPENDENT HARDWARE BENCHMARKS',
				'headline' => 'Laptops, Phones & Tech Device Reviews',
				'subtitle' => 'Real-world thermal tests, display metrics, pros/cons breakdowns & developer-ready hardware verdicts.',
				'meta'     => 'HackersShikkhok Hardware Lab',
				'pills'    => array( 'Verified Scores', 'Pros & Cons', 'Real Benchmarks' ),
				'palette'  => array( 'bg1' => array( 36, 11, 28 ), 'bg2' => array( 159, 18, 57 ), 'accent' => array( 251, 113, 133 ), 'accent2' => array( 251, 191, 36 ), 'scene' => 'review' ),
			),
			'prices' => array(
				'badge'    => 'BANGLADESH VERIFIED TECH PRICING',
				'headline' => 'Official Device Prices & Specs in BD',
				'subtitle' => 'Up-to-date BDT pricing, official retail availability, RAM/storage variants & technical specifications across Bangladesh.',
				'meta'     => 'Live BDT Price Tracker',
				'pills'    => array( 'Verified BDT', 'Full Specs', 'Variant Compare' ),
				'palette'  => array( 'bg1' => array( 6, 36, 28 ), 'bg2' => array( 5, 110, 78 ), 'accent' => array( 52, 211, 153 ), 'accent2' => array( 251, 191, 36 ), 'scene' => 'chart' ),
			),
			'news' => array(
				'badge'    => 'CYBER & TECH INTELLIGENCE DESK',
				'headline' => 'Latest Tech News & Security Alerts',
				'subtitle' => 'Breaking vulnerability disclosures, software releases, AI engineering updates & global cybersecurity briefings.',
				'meta'     => 'HackersShikkhok Newsroom',
				'pills'    => array( 'Zero-Day Briefs', 'Tech Updates', 'Daily Coverage' ),
				'palette'  => array( 'bg1' => array( 36, 14, 18 ), 'bg2' => array( 180, 83, 9 ), 'accent' => array( 251, 146, 60 ), 'accent2' => array( 253, 224, 71 ), 'scene' => 'pulse' ),
			),
			'cve' => array(
				'badge'    => 'VULNERABILITY & THREAT INTELLIGENCE',
				'headline' => '' !== $sub ? strtoupper( $sub ) . ' Security Advisory' : 'CVE & Defensive Security Advisory',
				'subtitle' => 'Technical root-cause analysis, affected software versions, defensive patches & mitigation playbooks on HackersShikkhok.',
				'meta'     => 'HackersShikkhok Threat Intelligence',
				'pills'    => array( 'CVE Analysis', 'Patch Guidance', 'Defensive Defense' ),
				'palette'  => array( 'bg1' => array( 35, 10, 20 ), 'bg2' => array( 153, 27, 27 ), 'accent' => array( 248, 113, 113 ), 'accent2' => array( 251, 191, 36 ), 'scene' => 'shield' ),
			),
		);

		$cfg = $cards[ $hub ] ?? array(
			'badge'    => 'HACKERSSHIKKHOK ECOSYSTEM',
			'headline' => '' !== $sub ? ucwords( str_replace( '-', ' ', $sub ) ) : 'HackersShikkhok Cyber & Dev Platform',
			'subtitle' => 'Bangladesh\'s interactive cybersecurity academy, verified free developer tools, Q&A forum & technical engineering guides.',
			'meta'     => 'HackersShikkhok Official Portal',
			'pills'    => array( 'Cyber Academy', $tools_cnt . '+ Tools', 'Tech Forum' ),
			'palette'  => array( 'bg1' => array( 7, 13, 28 ), 'bg2' => array( 14, 88, 118 ), 'accent' => array( 0, 245, 212 ), 'accent2' => array( 56, 189, 248 ), 'scene' => 'shield' ),
		);

		$hub_artwork = '' === $sub ? self::get_hub_feature_artwork_path( $hub ) : '';

		return self::compose_pro_social_card_png( array(
			'badge'       => $cfg['badge'],
			'headline'    => $cfg['headline'],
			'subtitle'    => $cfg['subtitle'],
			'meta_left'   => $cfg['meta'],
			'meta_right'  => 'hackersshikkhok.com/' . ( 'home' === $hub ? '' : $hub . ( '' !== $sub ? '/' . $sub : '' ) ),
			'pill_items'  => $cfg['pills'],
			'palette'     => $cfg['palette'],
			'feature_img' => $hub_artwork,
		) );
	}

	/**
	 * Core 1200x630 Anti-Aliased PNG Studio Compositor (GD + Bundled TTF Fonts).
	 *
	 * @param array<string,mixed> $spec
	 */
	private static function compose_pro_social_card_png( array $spec ): string {
		if ( ! self::is_gd_available() ) {
			return '';
		}

		$w  = self::CARD_WIDTH;
		$h  = self::CARD_HEIGHT;
		$im = imagecreatetruecolor( $w, $h );
		if ( ! $im ) {
			return '';
		}
		imagealphablending( $im, true );
		imagesavealpha( $im, true );

		$pal    = is_array( $spec['palette'] ?? null ) ? $spec['palette'] : array();
		$bg1    = $pal['bg1'] ?? array( 6, 12, 26 );
		$bg2    = $pal['bg2'] ?? array( 14, 78, 110 );
		$acc    = $pal['accent'] ?? array( 0, 245, 212 );
		$acc2   = $pal['accent2'] ?? array( 56, 189, 248 );
		$scene  = (string) ( $pal['scene'] ?? 'shield' );

		// 1. Diagonal Jewel Gradient Background
		for ( $y = 0; $y < $h; $y += 2 ) {
			$t = $y / $h;
			$r = (int) round( $bg1[0] * ( 1 - $t ) + $bg2[0] * $t );
			$g = (int) round( $bg1[1] * ( 1 - $t ) + $bg2[1] * $t );
			$b = (int) round( $bg1[2] * ( 1 - $t ) + $bg2[2] * $t );
			$c = imagecolorallocate( $im, max( 0, min( 255, $r ) ), max( 0, min( 255, $g ) ), max( 0, min( 255, $b ) ) );
			imagefilledrectangle( $im, 0, $y, $w, $y + 2, $c );
		}

		// 2. Soft Ambient Glow Orbs + Dot Matrix Texture
		for ( $step = 10; $step >= 1; $step-- ) {
			$alpha = min( 125, 112 + $step );
			$g1    = imagecolorallocatealpha( $im, $acc[0], $acc[1], $acc[2], $alpha );
			imagefilledellipse( $im, 980, 170, $step * 56, $step * 56, $g1 );
			$g2 = imagecolorallocatealpha( $im, $acc2[0], $acc2[1], $acc2[2], $alpha );
			imagefilledellipse( $im, 210, 520, $step * 46, $step * 46, $g2 );
		}

		$dot_c = imagecolorallocatealpha( $im, 255, 255, 255, 114 );
		for ( $gx = 48; $gx < $w; $gx += 56 ) {
			for ( $gy = 48; $gy < $h; $gy += 56 ) {
				imagefilledellipse( $im, $gx, $gy, 3, 3, $dot_c );
			}
		}

		// 3. Main Obsidian Glass Card Shell
		$card_bg     = imagecolorallocatealpha( $im, 7, 12, 24, 24 );
		$card_border = imagecolorallocatealpha( $im, $acc[0], $acc[1], $acc[2], 62 );
		$acc_col     = imagecolorallocate( $im, $acc[0], $acc[1], $acc[2] );
		$acc2_col    = imagecolorallocate( $im, $acc2[0], $acc2[1], $acc2[2] );
		$white       = imagecolorallocate( $im, 255, 255, 255 );
		$slate_text  = imagecolorallocate( $im, 203, 213, 225 );
		$muted_text  = imagecolorallocate( $im, 148, 163, 184 );
		$pill_bg     = imagecolorallocatealpha( $im, $acc[0], $acc[1], $acc[2], 106 );
		$chip_bg     = imagecolorallocatealpha( $im, 15, 23, 42, 20 );
		$chip_border = imagecolorallocatealpha( $im, 148, 163, 184, 86 );
		$line_div    = imagecolorallocatealpha( $im, 148, 163, 184, 92 );

		self::draw_rounded_rect( $im, 28, 28, $w - 28, $h - 28, 24, $card_bg );
		self::stroke_rounded_rect( $im, 28, 28, $w - 28, $h - 28, 24, 2, $card_border );

		// 4. Right Side Showcase Panel (Real Featured Artwork OR Vector Scene)
		$rv_x1 = 746;
		$rv_y1 = 76;
		$rv_x2 = 1134;
		$rv_y2 = 492;
		$rv_w  = $rv_x2 - $rv_x1;
		$rv_h  = $rv_y2 - $rv_y1;

		$feat_path = (string) ( $spec['feature_img'] ?? '' );
		$drew_img  = false;
		if ( '' !== $feat_path ) {
			$src_img = self::load_gd_image_from_path( $feat_path );
			if ( $src_img ) {
				$sw = imagesx( $src_img );
				$sh = imagesy( $src_img );
				if ( $sw > 0 && $sh > 0 ) {
					// Draw backdrop panel & place cover-cropped featured artwork cleanly on the right
					self::draw_rounded_rect( $im, $rv_x1 - 4, $rv_y1 - 4, $rv_x2 + 4, $rv_y2 + 4, 20, $acc_col );
					$scale  = max( $rv_w / $sw, $rv_h / $sh );
					$crop_w = (int) round( $rv_w / $scale );
					$crop_h = (int) round( $rv_h / $scale );
					$src_x  = max( 0, (int) floor( ( $sw - $crop_w ) / 2 ) );
					$src_y  = max( 0, (int) floor( ( $sh - $crop_h ) / 2 ) );
					imagecopyresampled( $im, $src_img, $rv_x1, $rv_y1, $src_x, $src_y, $rv_w, $rv_h, $crop_w, $crop_h );
					self::stroke_rounded_rect( $im, $rv_x1, $rv_y1, $rv_x2, $rv_y2, 16, 3, $card_border );
					imagedestroy( $src_img );
					$drew_img = true;
				}
			}
		}

		if ( ! $drew_img ) {
			$panel_fill = imagecolorallocatealpha( $im, 10, 20, 42, 22 );
			self::draw_rounded_rect( $im, $rv_x1, $rv_y1, $rv_x2, $rv_y2, 22, $panel_fill );
			self::stroke_rounded_rect( $im, $rv_x1, $rv_y1, $rv_x2, $rv_y2, 22, 2, $card_border );
			self::draw_showcase_vector( $im, $scene, (int) ( ( $rv_x1 + $rv_x2 ) / 2 ), (int) ( ( $rv_y1 + $rv_y2 ) / 2 ), $acc_col, $acc2_col, $white );
		}

		// 5. Left Column Typography (Zero overflow, crisp TTF fonts)
		$font_sans = self::resolve_font( 'sans' );
		$font_mono = self::resolve_font( 'mono' );

		$left_x     = 68;
		$max_left_w = 640;

		// Top Category / Context Pill
		$badge_txt = substr( strtoupper( (string) ( $spec['badge'] ?? 'HACKERSSHIKKHOK' ) ), 0, 44 );
		$pill_w    = 460;
		if ( '' !== $font_mono ) {
			$bbox   = @imagettfbbox( 12, 0, $font_mono, $badge_txt );
			$pill_w = is_array( $bbox ) ? min( $max_left_w, abs( $bbox[4] - $bbox[0] ) + 44 ) : 420;
		}
		self::draw_rounded_rect( $im, $left_x, 76, $left_x + $pill_w, 114, 19, $pill_bg );
		self::stroke_rounded_rect( $im, $left_x, 76, $left_x + $pill_w, 114, 19, 1, $card_border );
		imagefilledellipse( $im, $left_x + 20, 95, 9, 9, $acc_col );
		self::draw_text( $im, $font_mono, 12, $left_x + 34, 100, $acc_col, $badge_txt );

		// Bold Multi-Line Headline (up to 3 crisp lines)
		$headline   = (string) ( $spec['headline'] ?? 'HackersShikkhok Platform' );
		$h_lines    = self::wrap_lines( $headline, 24, 3 );
		$font_sz    = count( $h_lines ) >= 3 ? 33 : 38;
		$line_step  = count( $h_lines ) >= 3 ? 48 : 54;
		$hy         = 182;
		foreach ( $h_lines as $hl ) {
			self::draw_text( $im, $font_sans, $font_sz, $left_x, $hy, $white, $hl );
			$hy += $line_step;
		}

		// Clean 2-line Subtitle / Description
		$sub_lines = self::wrap_lines( (string) ( $spec['subtitle'] ?? '' ), 52, 2 );
		$sy        = max( 320, $hy + 12 );
		foreach ( $sub_lines as $sl ) {
			self::draw_text( $im, $font_sans, 16, $left_x, $sy, $slate_text, $sl );
			$sy += 28;
		}

		// Highlight Feature Chips (3 concise pills)
		$pills  = array_slice( (array) ( $spec['pill_items'] ?? array() ), 0, 3 );
		$chip_x = $left_x;
		$chip_y = 446;
		foreach ( $pills as $ptxt ) {
			$ptxt_clean = substr( self::clean_gd_ascii( (string) $ptxt, 'Verified' ), 0, 22 );
			$cw         = 160;
			if ( '' !== $font_mono ) {
				$cb = @imagettfbbox( 12, 0, $font_mono, $ptxt_clean );
				$cw = is_array( $cb ) ? abs( $cb[4] - $cb[0] ) + 30 : 150;
			}
			if ( $chip_x + $cw > 720 ) {
				break;
			}
			self::draw_rounded_rect( $im, $chip_x, $chip_y, $chip_x + $cw, $chip_y + 38, 10, $chip_bg );
			self::stroke_rounded_rect( $im, $chip_x, $chip_y, $chip_x + $cw, $chip_y + 38, 10, 1, $chip_border );
			self::draw_text( $im, $font_mono, 12, $chip_x + 14, $chip_y + 24, $acc2_col, $ptxt_clean );
			$chip_x += $cw + 12;
		}

		// 6. Footer Brand Bar (HackersShikkhok Logo + Meta + Canonical Domain)
		imageline( $im, $left_x, 524, $w - $left_x, 524, $line_div );

		$meta_left  = substr( (string) ( $spec['meta_left'] ?? 'HackersShikkhok Cyber & Dev Platform' ), 0, 56 );
		$meta_right = substr( (string) ( $spec['meta_right'] ?? 'hackersshikkhok.com' ), 0, 44 );
		self::draw_text( $im, $font_sans, 15, $left_x, 568, $muted_text, $meta_left );

		$rx = $w - $left_x - 240;
		if ( '' !== $font_mono ) {
			$rb = @imagettfbbox( 15, 0, $font_mono, $meta_right );
			if ( is_array( $rb ) ) {
				$rx = ( $w - $left_x ) - abs( $rb[4] - $rb[0] );
			}
		}
		self::draw_text( $im, $font_mono, 15, max( 620, $rx ), 568, $acc_col, $meta_right );

		ob_start();
		imagepng( $im, null, 7 );
		$png_binary = (string) ob_get_clean();
		imagedestroy( $im );

		return $png_binary;
	}

	/**
	 * Draw showcase vector artwork inside the right panel when no photo attachment exists.
	 */
	private static function draw_showcase_vector( \GdImage $im, string $scene, int $cx, int $cy, int $acc, int $acc2, int $white ): void {
		$slate     = imagecolorallocate( $im, 15, 23, 42 );
		$slate_mid = imagecolorallocate( $im, 30, 41, 59 );
		$soft_ring = imagecolorallocatealpha( $im, 255, 255, 255, 96 );
		$emerald   = imagecolorallocate( $im, 16, 185, 129 );
		$amber     = imagecolorallocate( $im, 251, 191, 36 );
		$rose      = imagecolorallocate( $im, 244, 63, 94 );

		imagesetthickness( $im, 2 );
		imageellipse( $im, $cx, $cy, 290, 290, $soft_ring );
		imageellipse( $im, $cx, $cy, 220, 220, $soft_ring );

		if ( 'tool_pipeline' === $scene || 'code' === $scene ) {
			// Terminal / Code Execution Box
			self::draw_rounded_rect( $im, $cx - 140, $cy - 102, $cx + 140, $cy + 102, 16, $slate );
			self::stroke_rounded_rect( $im, $cx - 140, $cy - 102, $cx + 140, $cy + 102, 16, 2, $acc );
			self::draw_rounded_rect( $im, $cx - 140, $cy - 102, $cx + 140, $cy - 68, 14, $slate_mid );
			imagefilledellipse( $im, $cx - 116, $cy - 85, 10, 10, $rose );
			imagefilledellipse( $im, $cx - 98, $cy - 85, 10, 10, $amber );
			imagefilledellipse( $im, $cx - 80, $cy - 85, 10, 10, $emerald );
			self::draw_rounded_rect( $im, $cx - 114, $cy - 40, $cx + 80, $cy - 22, 6, $acc );
			self::draw_rounded_rect( $im, $cx - 114, $cy - 4, $cx + 106, $cy + 14, 6, $acc2 );
			self::draw_rounded_rect( $im, $cx - 114, $cy + 32, $cx + 46, $cy + 50, 6, $white );
			self::draw_rounded_rect( $im, $cx - 114, $cy + 66, $cx + 90, $cy + 82, 6, $emerald );
		} elseif ( 'academy' === $scene ) {
			// Certificate / Academy Shield Badge
			self::draw_rounded_rect( $im, $cx - 132, $cy - 96, $cx + 132, $cy + 96, 18, $slate );
			self::stroke_rounded_rect( $im, $cx - 132, $cy - 96, $cx + 132, $cy + 96, 18, 2, $acc );
			imagefilledellipse( $im, $cx, $cy - 16, 84, 84, $acc );
			imagefilledellipse( $im, $cx, $cy - 16, 62, 62, $slate );
			imagesetthickness( $im, 7 );
			imageline( $im, $cx - 16, $cy - 14, $cx - 3, $cy - 1, $emerald );
			imageline( $im, $cx - 3, $cy - 1, $cx + 20, $cy - 28, $emerald );
			self::draw_rounded_rect( $im, $cx - 86, $cy + 46, $cx + 86, $cy + 62, 6, $white );
			self::draw_rounded_rect( $im, $cx - 56, $cy + 72, $cx + 56, $cy + 82, 4, $acc2 );
		} elseif ( 'forum' === $scene || 'cards' === $scene ) {
			// Layered Q&A Discussion Cards
			self::draw_rounded_rect( $im, $cx - 130, $cy - 102, $cx + 86, $cy + 42, 16, $slate_mid );
			self::draw_rounded_rect( $im, $cx - 86, $cy - 46, $cx + 130, $cy + 102, 16, $slate );
			self::stroke_rounded_rect( $im, $cx - 86, $cy - 46, $cx + 130, $cy + 102, 16, 2, $acc );
			imagefilledellipse( $im, $cx - 48, $cy - 8, 22, 22, $emerald );
			self::draw_rounded_rect( $im, $cx - 24, $cy - 18, $cx + 96, $cy + 2, 6, $white );
			self::draw_rounded_rect( $im, $cx - 58, $cy + 24, $cx + 96, $cy + 40, 6, $acc2 );
			self::draw_rounded_rect( $im, $cx - 58, $cy + 58, $cx + 48, $cy + 74, 6, $acc );
		} elseif ( 'chart' === $scene || 'review' === $scene || 'pulse' === $scene ) {
			// Analytics / Review Score Card
			self::draw_rounded_rect( $im, $cx - 134, $cy - 96, $cx + 134, $cy + 96, 18, $slate );
			self::stroke_rounded_rect( $im, $cx - 134, $cy - 96, $cx + 134, $cy + 96, 18, 2, $acc );
			$heights = array( 62, 98, 78, 126, 146 );
			foreach ( $heights as $i => $hv ) {
				$bx = $cx - 106 + ( $i * 44 );
				self::draw_rounded_rect( $im, $bx, $cy + 68 - $hv, $bx + 28, $cy + 68, 6, 4 === $i ? $emerald : $acc2 );
			}
		} elseif ( 'neural' === $scene ) {
			// Connected AI / Network Mesh Graph
			self::draw_rounded_rect( $im, $cx - 138, $cy - 102, $cx + 138, $cy + 102, 18, $slate );
			self::stroke_rounded_rect( $im, $cx - 138, $cy - 102, $cx + 138, $cy + 102, 18, 2, $acc );
			$nodes = array(
				array( $cx - 86, $cy - 48 ),
				array( $cx - 86, $cy + 48 ),
				array( $cx, $cy - 68 ),
				array( $cx, $cy ),
				array( $cx, $cy + 68 ),
				array( $cx + 86, $cy - 36 ),
				array( $cx + 86, $cy + 36 ),
			);
			imagesetthickness( $im, 3 );
			foreach ( array( array( 0, 2 ), array( 0, 3 ), array( 1, 3 ), array( 1, 4 ), array( 2, 5 ), array( 3, 5 ), array( 3, 6 ), array( 4, 6 ) ) as $edge ) {
				imageline( $im, $nodes[ $edge[0] ][0], $nodes[ $edge[0] ][1], $nodes[ $edge[1] ][0], $nodes[ $edge[1] ][1], $acc2 );
			}
			foreach ( $nodes as $ni => $nd ) {
				$ncol = ( 3 === $ni ) ? $emerald : ( $ni < 2 ? $white : $acc );
				imagefilledellipse( $im, $nd[0], $nd[1], 3 === $ni ? 34 : 24, 3 === $ni ? 34 : 24, $ncol );
				imagefilledellipse( $im, $nd[0], $nd[1], 10, 10, $slate );
			}
		} else {
			// Default Cybersecurity Shield
			$pts = array(
				$cx, $cy - 116,
				$cx + 104, $cy - 76,
				$cx + 92, $cy + 36,
				$cx, $cy + 122,
				$cx - 92, $cy + 36,
				$cx - 104, $cy - 76,
			);
			imagefilledpolygon( $im, $pts, $slate );
			imagesetthickness( $im, 6 );
			imagepolygon( $im, $pts, $acc );
			imagesetthickness( $im, 10 );
			imageline( $im, $cx - 32, $cy + 4, $cx - 6, $cy + 32, $white );
			imageline( $im, $cx - 6, $cy + 32, $cx + 42, $cy - 24, $acc );
		}
		imagesetthickness( $im, 1 );
	}

	/**
	 * Build SVG fallback for Tool (?format=svg).
	 */
	private static function build_tool_svg_markup( string $slug ): string {
		$all  = class_exists( UniversalToolRegistry::class ) ? UniversalToolRegistry::get_verified_tools() : array();
		$tool = $all[ $slug ] ?? array(
			'id'         => $slug,
			'name'       => ucwords( str_replace( '-', ' ', $slug ) ),
			'category'   => 'Developer Utilities',
			'short_desc' => 'Free client-side developer and cybersecurity utility with zero server uploads.',
		);

		$cls = class_exists( ToolSeoContentEngine::class )
			? ToolSeoContentEngine::classify_tool( $tool )
			: array(
				'accent'       => '#20dcc5',
				'accent2'      => '#38bdf8',
				'bg'           => '#071324',
				'badge'        => 'VERIFIED TOOL',
				'pillar_label' => 'Developer Lab',
				'rfc'          => 'UTF-8 · Deterministic Engine',
				'input_spec'   => 'UTF-8 Payload',
				'output_spec'  => 'Verified Output',
				'complexity'   => 'RAM-Only',
			);

		$sample_in = class_exists( VerifiedToolsCatalog::class )
			? VerifiedToolsCatalog::get_sample_payload( $slug )
			: 'Input payload';
		$icon_svg  = class_exists( ToolSeoContentEngine::class )
			? ToolSeoContentEngine::get_tool_icon_svg( $tool, 44 )
			: '';

		$title_en = esc_html( wp_html_excerpt( (string) ( $tool['name'] ?? $slug ), 52, '...' ) );
		$desc     = esc_html( wp_html_excerpt( (string) ( $tool['short_desc'] ?? ( $tool['description'] ?? 'Zero-upload browser developer utility.' ) ), 110, '...' ) );
		$accent   = esc_attr( (string) ( $cls['accent'] ?? '#20dcc5' ) );
		$acc2     = esc_attr( (string) ( $cls['accent2'] ?? '#38bdf8' ) );
		$bg_tint  = esc_attr( (string) ( $cls['bg'] ?? '#071324' ) );
		$badge    = esc_html( strtoupper( (string) ( $cls['pillar_label'] ?? $cls['badge'] ) ) );
		$rfc      = esc_html( wp_html_excerpt( (string) ( $cls['rfc'] ?? 'UTF-8 Spec' ), 46, '' ) );
		$input    = esc_html( wp_html_excerpt( (string) ( $cls['input_spec'] ?? 'Input Payload' ), 32, '' ) );
		$output   = esc_html( wp_html_excerpt( (string) ( $cls['output_spec'] ?? 'Verified Result' ), 32, '' ) );
		$sample_1 = esc_html( wp_html_excerpt( preg_replace( '/\s+/', ' ', trim( $sample_in ) ), 34, '...' ) );

		return '<?xml version="1.0" encoding="UTF-8"?>' . "\n" .
'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1200 630" width="1200" height="630">' . "\n" .
'  <defs>' . "\n" .
'    <linearGradient id="bgGrad" x1="0%" y1="0%" x2="100%" y2="100%">' . "\n" .
'      <stop offset="0%" stop-color="#050811" /><stop offset="55%" stop-color="' . $bg_tint . '" /><stop offset="100%" stop-color="#080d17" />' . "\n" .
'    </linearGradient>' . "\n" .
'    <linearGradient id="accentGrad" x1="0%" y1="0%" x2="100%" y2="0%">' . "\n" .
'      <stop offset="0%" stop-color="' . $accent . '" /><stop offset="100%" stop-color="' . $acc2 . '" />' . "\n" .
'    </linearGradient>' . "\n" .
'    <marker id="arr" viewBox="0 0 10 10" refX="7" refY="5" markerWidth="7" markerHeight="7" orient="auto"><path d="M 0 1 L 8 5 L 0 9 z" fill="' . $accent . '" /></marker>' . "\n" .
'  </defs>' . "\n" .
'  <rect width="1200" height="630" fill="url(#bgGrad)" />' . "\n" .
'  <rect x="28" y="28" width="1144" height="574" rx="20" fill="none" stroke="' . $accent . '" stroke-opacity="0.35" stroke-width="2" />' . "\n" .
'  <rect x="58" y="56" width="250" height="32" rx="16" fill="' . $accent . '" fill-opacity="0.14" stroke="' . $accent . '" stroke-opacity="0.45" />' . "\n" .
'  <text x="183" y="77" fill="' . $accent . '" font-size="13" font-family="ui-monospace,monospace" font-weight="bold" text-anchor="middle">' . $badge . '</text>' . "\n" .
'  <text x="1140" y="77" fill="#34d399" font-size="13" font-family="ui-monospace,monospace" font-weight="bold" text-anchor="end">FREE · ZERO SERVER UPLOADS</text>' . "\n" .
'  <g transform="translate(58, 114)">' . "\n" .
'    <rect x="0" y="0" width="76" height="76" rx="16" fill="#0f172a" stroke="url(#accentGrad)" stroke-width="2" /><g transform="translate(16, 16)">' . $icon_svg . '</g>' . "\n" .
'    <text x="98" y="34" fill="#ffffff" font-size="36" font-family="system-ui,-apple-system,sans-serif" font-weight="800">' . $title_en . '</text>' . "\n" .
'    <text x="98" y="66" fill="' . $acc2 . '" font-size="18" font-family="ui-monospace,monospace">' . $rfc . '</text>' . "\n" .
'  </g>' . "\n" .
'  <text x="58" y="226" fill="#cbd5e1" font-size="18" font-family="system-ui,-apple-system,sans-serif">' . $desc . '</text>' . "\n" .
'  <g transform="translate(58, 266)">' . "\n" .
'    <rect x="0" y="0" width="320" height="210" rx="14" fill="#0b1120" stroke="#334155" stroke-width="1.5" />' . "\n" .
'    <text x="22" y="36" fill="' . $acc2 . '" font-size="13" font-family="ui-monospace,monospace" font-weight="bold">1. INPUT BUFFER</text>' . "\n" .
'    <text x="22" y="68" fill="#f8fafc" font-size="15" font-family="system-ui,sans-serif">' . $input . '</text>' . "\n" .
'    <rect x="20" y="92" width="280" height="58" rx="8" fill="#020617" stroke="#1e293b" />' . "\n" .
'    <text x="32" y="126" fill="#94a3b8" font-size="13" font-family="ui-monospace,monospace">' . $sample_1 . '</text>' . "\n" .
'    <path d="M 332 105 L 382 105" stroke="' . $accent . '" stroke-width="3.5" marker-end="url(#arr)" />' . "\n" .
'    <rect x="394" y="0" width="330" height="210" rx="14" fill="#091526" stroke="url(#accentGrad)" stroke-width="2" />' . "\n" .
'    <text x="416" y="36" fill="' . $accent . '" font-size="13" font-family="ui-monospace,monospace" font-weight="bold">2. BROWSER ENGINE</text>' . "\n" .
'    <text x="416" y="72" fill="#ffffff" font-size="18" font-family="system-ui,sans-serif" font-weight="bold">Deterministic Sandbox</text>' . "\n" .
'    <path d="M 736 105 L 786 105" stroke="' . $accent . '" stroke-width="3.5" marker-end="url(#arr)" />' . "\n" .
'    <rect x="798" y="0" width="286" height="210" rx="14" fill="#0b1120" stroke="#10b981" stroke-width="1.5" />' . "\n" .
'    <text x="820" y="36" fill="#34d399" font-size="13" font-family="ui-monospace,monospace" font-weight="bold">3. VERIFIED RESULT</text>' . "\n" .
'    <text x="820" y="70" fill="#f8fafc" font-size="15" font-family="system-ui,sans-serif">' . $output . '</text>' . "\n" .
'  </g>' . "\n" .
'  <line x1="58" y1="518" x2="1142" y2="518" stroke="#1e293b" stroke-width="1" />' . "\n" .
'  <text x="58" y="558" fill="#e2e8f0" font-size="15" font-family="system-ui,sans-serif" font-weight="700">HackersShikkhok Cyber Academy &amp; Free Developer Tools</text>' . "\n" .
'  <text x="1142" y="558" fill="' . $accent . '" font-size="15" font-family="ui-monospace,monospace" font-weight="bold" text-anchor="end">hackersshikkhok.com/tools/' . esc_html( $slug ) . '/</text>' . "\n" .
'</svg>';
	}

	/**
	 * Resolve readable GD headline (avoids broken unshaped Bengali conjuncts while preserving technical context).
	 */
	private static function pick_post_gd_headline( WP_Post $post, string $fallback ): string {
		$en_meta = (string) ( get_post_meta( $post->ID, '_hs_seo_en_title', true ) ?: get_post_meta( $post->ID, '_hs_seo_custom_title', true ) );
		if ( '' !== trim( $en_meta ) && ! preg_match( '/[\x{0980}-\x{09FF}]/u', $en_meta ) ) {
			return self::clean_gd_ascii( $en_meta, $fallback );
		}

		$raw_title = html_entity_decode( wp_strip_all_tags( (string) $post->post_title ), ENT_QUOTES, 'UTF-8' );
		if ( '' !== $raw_title && ! preg_match( '/[\x{0980}-\x{09FF}]/u', $raw_title ) ) {
			return self::clean_gd_ascii( $raw_title, $fallback );
		}

		// Extract ASCII keywords if mixed Bengali+English headline exists (e.g. "PHP 8 & OWASP IDOR Security...")
		$ascii_clean = trim( (string) preg_replace( '/[^\x20-\x7E]+/', ' ', $raw_title ) );
		$ascii_clean = trim( (string) preg_replace( '/^[:\-\|\s]+|[:\-\|\s]+$/', '', (string) preg_replace( '/\s{2,}/', ' ', $ascii_clean ) ) );
		if ( strlen( $ascii_clean ) >= 14 ) {
			return $ascii_clean;
		}

		// Clean readable slug headline
		$from_slug = ucwords( str_replace( '-', ' ', (string) $post->post_name ) );
		if ( strlen( trim( $from_slug ) ) >= 6 ) {
			return substr( $from_slug, 0, 72 );
		}

		return ucwords( strtolower( $fallback ) ) . ' — HackersShikkhok';
	}

	private static function pick_post_gd_subtitle( WP_Post $post, string $fallback ): string {
		$raw_desc = (string) ( get_post_meta( $post->ID, '_hs_seo_custom_desc', true ) ?: $post->post_excerpt );
		if ( '' !== trim( $raw_desc ) && ! preg_match( '/[\x{0980}-\x{09FF}]/u', $raw_desc ) ) {
			return self::clean_gd_ascii( $raw_desc, $fallback );
		}
		return 'Complete technical guide, code examples & practical analysis published by ' . $fallback . ' on HackersShikkhok.';
	}

	private static function clean_gd_ascii( string $text, string $fallback = '' ): string {
		$decoded = html_entity_decode( wp_strip_all_tags( $text ), ENT_QUOTES, 'UTF-8' );
		$ascii   = trim( (string) preg_replace( '/[^\x20-\x7E]/', ' ', $decoded ) );
		$ascii   = trim( (string) preg_replace( '/\s{2,}/', ' ', $ascii ) );
		return strlen( $ascii ) >= 3 ? $ascii : $fallback;
	}

	private static function load_gd_image_from_path( string $path ): ?\GdImage {
		$ext = strtolower( (string) pathinfo( $path, PATHINFO_EXTENSION ) );
		$im  = false;
		if ( 'webp' === $ext && function_exists( 'imagecreatefromwebp' ) ) {
			$im = @imagecreatefromwebp( $path );
		} elseif ( ( 'jpg' === $ext || 'jpeg' === $ext ) && function_exists( 'imagecreatefromjpeg' ) ) {
			$im = @imagecreatefromjpeg( $path );
		} elseif ( 'png' === $ext && function_exists( 'imagecreatefrompng' ) ) {
			$im = @imagecreatefrompng( $path );
		}
		return ( $im instanceof \GdImage ) ? $im : null;
	}

	private static function is_gd_available(): bool {
		return function_exists( 'imagecreatetruecolor' ) && function_exists( 'imagepng' );
	}

	private static function get_cache_dir(): string {
		$uploads = wp_upload_dir();
		if ( ! empty( $uploads['error'] ) || empty( $uploads['basedir'] ) ) {
			return '';
		}
		return trailingslashit( (string) $uploads['basedir'] ) . self::CACHE_SUBDIR;
	}

	private static function get_cache_file_path( string $filename ): string {
		$dir = self::get_cache_dir();
		return '' !== $dir ? trailingslashit( $dir ) . $filename : '';
	}

	private static function get_cached_url_if_exists( string $filename ): string {
		$uploads = wp_upload_dir();
		if ( ! empty( $uploads['error'] ) || empty( $uploads['basedir'] ) || empty( $uploads['baseurl'] ) ) {
			return '';
		}
		$path = trailingslashit( (string) $uploads['basedir'] ) . self::CACHE_SUBDIR . '/' . $filename;
		if ( file_exists( $path ) && filesize( $path ) > 1000 ) {
			return trailingslashit( (string) $uploads['baseurl'] ) . self::CACHE_SUBDIR . '/' . $filename;
		}
		return '';
	}

	private static function write_cache_file( string $filename, string $binary ): string {
		$uploads = wp_upload_dir();
		if ( ! empty( $uploads['error'] ) || empty( $uploads['basedir'] ) || empty( $uploads['baseurl'] ) ) {
			return '';
		}
		$dir = trailingslashit( (string) $uploads['basedir'] ) . self::CACHE_SUBDIR;
		if ( ! is_dir( $dir ) && ! wp_mkdir_p( $dir ) ) {
			return '';
		}
		$path = trailingslashit( $dir ) . $filename;
		if ( false !== @file_put_contents( $path, $binary, LOCK_EX ) && file_exists( $path ) && filesize( $path ) > 1000 ) {
			return trailingslashit( (string) $uploads['baseurl'] ) . self::CACHE_SUBDIR . '/' . $filename;
		}
		return '';
	}

	private static function prune_prefix_cache( string $prefix, string $keep_filename ): void {
		$dir = self::get_cache_dir();
		if ( '' === $dir || ! is_dir( $dir ) ) {
			return;
		}
		$files = glob( trailingslashit( $dir ) . $prefix . '*.png' );
		if ( ! is_array( $files ) ) {
			return;
		}
		foreach ( $files as $file ) {
			if ( '' !== $keep_filename && basename( $file ) === $keep_filename ) {
				continue;
			}
			if ( is_file( $file ) ) {
				@unlink( $file );
			}
		}
	}

	private static function output_png_binary( string $binary, string $filename ): void {
		if ( ob_get_level() > 0 ) {
			@ob_end_clean();
		}
		status_header( 200 );
		header( 'Content-Type: image/png' );
		header( 'Content-Length: ' . strlen( $binary ) );
		header( 'Content-Disposition: inline; filename="' . sanitize_file_name( $filename ) . '"' );
		header( 'Cache-Control: public, max-age=604800, immutable' );
		header( 'Access-Control-Allow-Origin: *' );
		header( 'X-Robots-Tag: all' );
		echo $binary;
		exit;
	}

	private static function serve_static_fallback_png( string $hub = 'home' ): void {
		$path = self::get_hub_feature_artwork_path( $hub );
		if ( '' === $path ) {
			$path = HS_THEME_DIR . '/assets/images/og-preview.png';
		}
		if ( file_exists( $path ) ) {
			$bin = (string) @file_get_contents( $path );
			if ( '' !== $bin ) {
				self::output_png_binary( $bin, basename( $path ) );
			}
		}
		status_header( 404 );
		exit;
	}

	private static function resolve_font( string $kind ): string {
		$paths = 'mono' === $kind ? array(
			HS_THEME_DIR . '/assets/fonts/JetBrainsMono-Bold.ttf',
			HS_THEME_DIR . '/assets/fonts/DejaVuSans-Bold.ttf',
			'/usr/share/fonts/truetype/dejavu/DejaVuSansMono-Bold.ttf',
		) : array(
			HS_THEME_DIR . '/assets/fonts/DejaVuSans-Bold.ttf',
			HS_THEME_DIR . '/assets/fonts/JetBrainsMono-Bold.ttf',
			'/usr/share/fonts/truetype/dejavu/DejaVuSans-Bold.ttf',
			'/usr/share/fonts/truetype/liberation/LiberationSans-Bold.ttf',
		);
		foreach ( $paths as $p ) {
			if ( file_exists( $p ) && is_readable( $p ) ) {
				return $p;
			}
		}
		return '';
	}

	private static function draw_text( \GdImage $im, string $font_path, int $size, int $x, int $y, int $color, string $text ): void {
		if ( '' !== $font_path && function_exists( 'imagettftext' ) ) {
			@imagettftext( $im, $size, 0, $x, $y, $color, $font_path, $text );
			return;
		}
		$gd_size = $size >= 24 ? 5 : ( $size >= 14 ? 4 : 3 );
		imagestring( $im, $gd_size, $x, max( 0, $y - 14 ), $text, $color );
	}

	private static function wrap_lines( string $text, int $max_chars, int $max_lines ): array {
		$words = preg_split( '/\s+/', trim( $text ) ) ?: array();
		$lines = array();
		$curr  = '';
		foreach ( $words as $word ) {
			$try = '' === $curr ? $word : $curr . ' ' . $word;
			if ( strlen( $try ) <= $max_chars ) {
				$curr = $try;
			} else {
				if ( '' !== $curr ) {
					$lines[] = $curr;
				}
				$curr = $word;
				if ( count( $lines ) >= $max_lines - 1 ) {
					break;
				}
			}
		}
		if ( '' !== $curr && count( $lines ) < $max_lines ) {
			$lines[] = $curr;
		}
		if ( count( $lines ) === $max_lines && strlen( $lines[ $max_lines - 1 ] ) > $max_chars ) {
			$lines[ $max_lines - 1 ] = substr( $lines[ $max_lines - 1 ], 0, $max_chars - 3 ) . '...';
		}
		return $lines ?: array( 'HackersShikkhok' );
	}

	private static function hex_to_rgb( string $hex, array $fallback ): array {
		$clean = ltrim( trim( $hex ), '#' );
		if ( 6 === strlen( $clean ) && ctype_xdigit( $clean ) ) {
			return array(
				hexdec( substr( $clean, 0, 2 ) ),
				hexdec( substr( $clean, 2, 2 ) ),
				hexdec( substr( $clean, 4, 2 ) ),
			);
		}
		return $fallback;
	}

	private static function draw_rounded_rect( \GdImage $im, int $x1, int $y1, int $x2, int $y2, int $r, int $color ): void {
		$r = max( 0, min( $r, (int) ( ( $x2 - $x1 ) / 2 ), (int) ( ( $y2 - $y1 ) / 2 ) ) );
		imagefilledrectangle( $im, $x1 + $r, $y1, $x2 - $r, $y2, $color );
		imagefilledrectangle( $im, $x1, $y1 + $r, $x2, $y2 - $r, $color );
		if ( $r > 0 ) {
			$d = $r * 2;
			imagefilledellipse( $im, $x1 + $r, $y1 + $r, $d, $d, $color );
			imagefilledellipse( $im, $x2 - $r, $y1 + $r, $d, $d, $color );
			imagefilledellipse( $im, $x1 + $r, $y2 - $r, $d, $d, $color );
			imagefilledellipse( $im, $x2 - $r, $y2 - $r, $d, $d, $color );
		}
	}

	private static function stroke_rounded_rect( \GdImage $im, int $x1, int $y1, int $x2, int $y2, int $r, int $thick, int $color ): void {
		imagesetthickness( $im, $thick );
		imageline( $im, $x1 + $r, $y1, $x2 - $r, $y1, $color );
		imageline( $im, $x1 + $r, $y2, $x2 - $r, $y2, $color );
		imageline( $im, $x1, $y1 + $r, $x1, $y2 - $r, $color );
		imageline( $im, $x2, $y1 + $r, $x2, $y2 - $r, $color );
		if ( $r > 0 ) {
			$d = $r * 2;
			imagearc( $im, $x1 + $r, $y1 + $r, $d, $d, 180, 270, $color );
			imagearc( $im, $x2 - $r, $y1 + $r, $d, $d, 270, 360, $color );
			imagearc( $im, $x1 + $r, $y2 - $r, $d, $d, 90, 180, $color );
			imagearc( $im, $x2 - $r, $y2 - $r, $d, $d, 0, 90, $color );
		}
		imagesetthickness( $im, 1 );
	}
}
