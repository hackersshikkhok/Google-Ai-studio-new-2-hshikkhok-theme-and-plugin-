<?php
declare(strict_types=1);

namespace HackersShikkhok\Theme\Modules\Tools;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use HackersShikkhok\Theme\Modules\SEO\InstantIndexingEngine;
use HackersShikkhok\Theme\Modules\SEO\MultilingualSitemapEngine;

/**
 * Automated Tools Publishing & SEO Drip Scheduler.
 *
 * Manages controlled, search-engine-friendly rollout of the full 2,539+ tool catalog:
 * - Tracks baseline verified tools (118+), drip-published extra tools (`hs_published_extra_tools`),
 *   unpublished backlog, and manually quarantined tools (`hs_quarantined_tool_ids`).
 * - Schedules daily WP-Cron batches (default 5 or 10 tools/day) with automatic sitemap purge
 *   and IndexNow ping to avoid sudden thin/programmatic crawl spikes during AdSense review.
 */
final class ToolsPublishingScheduler {

	public const CRON_HOOK               = 'hs_daily_tools_drip_publish';
	public const OPT_PUBLISHED_EXTRA     = 'hs_published_extra_tools';
	public const OPT_QUARANTINED         = 'hs_quarantined_tool_ids';
	public const OPT_DRIP_ENABLED        = 'hs_tools_drip_enabled';
	public const OPT_DRIP_RATE           = 'hs_tools_drip_per_day';
	public const OPT_DRIP_LAST_RUN       = 'hs_tools_drip_last_run';
	public const OPT_PUBLISH_ORDER_CACHE = 'hs_tools_publish_queue_cache';

	public static function register(): void {
		add_action( self::CRON_HOOK, array( self::class, 'run_daily_drip' ) );
		add_action( 'init', array( self::class, 'ensure_cron_scheduled' ), 30 );
	}

	/**
	 * Ensure WP-Cron runs daily when drip mode is enabled.
	 */
	public static function ensure_cron_scheduled(): void {
		$enabled = (bool) get_option( self::OPT_DRIP_ENABLED, false );
		$next    = wp_next_scheduled( self::CRON_HOOK );
		if ( $enabled && ! $next ) {
			wp_schedule_event( time() + 3600, 'daily', self::CRON_HOOK );
		} elseif ( ! $enabled && $next ) {
			wp_unschedule_event( $next, self::CRON_HOOK );
		}
	}

	/**
	 * Return list of extra tool slugs explicitly published via drip or Admin Publisher.
	 *
	 * @return array<int,string>
	 */
	public static function get_published_extra_ids(): array {
		$raw = get_option( self::OPT_PUBLISHED_EXTRA, array() );
		if ( ! is_array( $raw ) ) {
			return array();
		}
		return array_values( array_unique( array_filter( array_map( 'sanitize_key', $raw ) ) ) );
	}

	/**
	 * Return list of quarantined tool slugs excluded from public listings & sitemaps.
	 *
	 * @return array<int,string>
	 */
	public static function get_quarantined_ids(): array {
		$raw = get_option( self::OPT_QUARANTINED, array() );
		if ( ! is_array( $raw ) ) {
			return array();
		}
		return array_values( array_unique( array_filter( array_map( 'sanitize_key', $raw ) ) ) );
	}

	/**
	 * Return exact prioritized list of all unpublished tool IDs ready for drip activation.
	 * Order: Remaining UniversalToolRegistry (bespoke + 420 domain patterns) -> Extra (500) -> NextGen (498) -> Master1000 (1,000).
	 *
	 * @return array<int,string>
	 */
	public static function get_unpublished_queue(): array {
		$all         = UniversalToolRegistry::get_all_tools();
		$verified    = UniversalToolRegistry::get_verified_tools();
		$quarantined = array_flip( self::get_quarantined_ids() );

		$priority_pattern = array();
		$priority_extra   = array();
		$priority_ng      = array();
		$priority_m1k     = array();

		foreach ( $all as $slug => $tool ) {
			$key = sanitize_key( (string) $slug );
			if ( '' === $key || isset( $verified[ $key ] ) || isset( $quarantined[ $key ] ) ) {
				continue;
			}
			$ver = (string) ( $tool['version'] ?? '1.0.0' );
			if ( '2.0.0' === $ver ) {
				$priority_extra[] = $key;
			} elseif ( '3.0.0' === $ver ) {
				$priority_ng[] = $key;
			} elseif ( '2.5.0' === $ver ) {
				$priority_m1k[] = $key;
			} else {
				$priority_pattern[] = $key;
			}
		}

		return array_merge( $priority_pattern, $priority_extra, $priority_ng, $priority_m1k );
	}

	/**
	 * Comprehensive breakdown counts for Admin Tools Publisher & Overview.
	 *
	 * @return array<string,mixed>
	 */
	public static function get_inventory_summary(): array {
		$all         = UniversalToolRegistry::get_all_tools();
		$verified    = UniversalToolRegistry::get_verified_tools();
		$quarantined = self::get_quarantined_ids();
		$extra_pub   = self::get_published_extra_ids();
		$base_count  = count( VerifiedToolsCatalog::get_verified_ids() );
		$raw_total   = count( $all );
		$live_count  = count( $verified );
		$quar_count  = count( $quarantined );
		$unpublished = max( 0, $raw_total - $live_count - $quar_count );

		return array(
			'raw_registry_total'  => $raw_total,
			'file_raw_counts'     => array(
				'core_registry'  => 541,
				'extra_500'      => 500,
				'master_1000'    => 1000,
				'nextgen_498'    => 498,
				'raw_sum'        => 2539,
			),
			'baseline_verified'   => $base_count,
			'drip_extra_active'   => count( $extra_pub ),
			'published_live'      => $live_count,
			'unpublished_backlog' => $unpublished,
			'quarantined_manual'  => $quar_count,
			'drip_enabled'        => (bool) get_option( self::OPT_DRIP_ENABLED, false ),
			'drip_rate'           => max( 1, min( 200, (int) get_option( self::OPT_DRIP_RATE, 10 ) ) ),
			'next_cron_ts'        => wp_next_scheduled( self::CRON_HOOK ) ?: 0,
			'last_run'            => get_option( self::OPT_DRIP_LAST_RUN, array() ),
		);
	}

	/**
	 * Execute scheduled daily drip batch.
	 */
	public static function run_daily_drip(): array {
		$rate = max( 1, min( 200, (int) get_option( self::OPT_DRIP_RATE, 10 ) ) );
		return self::publish_batch( $rate, 'cron' );
	}

	/**
	 * Publish next $count tools from the prioritized backlog and notify sitemaps/IndexNow.
	 *
	 * @return array{published_count:int,slugs:array<int,string>,remaining:int}
	 */
	public static function publish_batch( int $count, string $source = 'manual' ): array {
		$count = max( 1, min( 3000, $count ) );
		$queue = self::get_unpublished_queue();
		if ( empty( $queue ) ) {
			return array(
				'published_count' => 0,
				'slugs'           => array(),
				'remaining'       => 0,
			);
		}

		$batch = array_slice( $queue, 0, $count );
		$extra = self::get_published_extra_ids();
		$extra = array_values( array_unique( array_merge( $extra, $batch ) ) );
		update_option( self::OPT_PUBLISHED_EXTRA, $extra, false );

		// Ensure newly published items are not sitting in manual quarantine
		$quar = array_diff( self::get_quarantined_ids(), $batch );
		update_option( self::OPT_QUARANTINED, array_values( $quar ), false );

		update_option(
			self::OPT_DRIP_LAST_RUN,
			array(
				'at'     => current_time( 'mysql' ),
				'source' => $source,
				'count'  => count( $batch ),
				'sample' => array_slice( $batch, 0, 5 ),
			),
			false
		);

		self::refresh_caches_and_ping( $batch );

		return array(
			'published_count' => count( $batch ),
			'slugs'           => $batch,
			'remaining'       => max( 0, count( $queue ) - count( $batch ) ),
		);
	}

	/**
	 * Publish a single tool or specific list of tool slugs immediately.
	 *
	 * @param array<int,string> $slugs
	 */
	public static function publish_tools( array $slugs ): int {
		$clean = array_values( array_unique( array_filter( array_map( 'sanitize_key', $slugs ) ) ) );
		if ( empty( $clean ) ) {
			return 0;
		}
		$extra = array_values( array_unique( array_merge( self::get_published_extra_ids(), $clean ) ) );
		update_option( self::OPT_PUBLISHED_EXTRA, $extra, false );

		$quar = array_values( array_diff( self::get_quarantined_ids(), $clean ) );
		update_option( self::OPT_QUARANTINED, $quar, false );

		self::refresh_caches_and_ping( $clean );
		return count( $clean );
	}

	/**
	 * Quarantine / unpublish specific tool slugs cleanly (`noindex` + removed from sitemap).
	 *
	 * @param array<int,string> $slugs
	 */
	public static function quarantine_tools( array $slugs ): int {
		$clean = array_values( array_unique( array_filter( array_map( 'sanitize_key', $slugs ) ) ) );
		if ( empty( $clean ) ) {
			return 0;
		}
		$quar = array_values( array_unique( array_merge( self::get_quarantined_ids(), $clean ) ) );
		update_option( self::OPT_QUARANTINED, $quar, false );

		$extra = array_values( array_diff( self::get_published_extra_ids(), $clean ) );
		update_option( self::OPT_PUBLISHED_EXTRA, $extra, false );

		self::refresh_caches_and_ping( array() );
		return count( $clean );
	}

	/**
	 * Restore a quarantined tool back to public visibility.
	 */
	public static function restore_tool( string $slug ): bool {
		$key = sanitize_key( $slug );
		if ( '' === $key ) {
			return false;
		}
		$quar = array_values( array_diff( self::get_quarantined_ids(), array( $key ) ) );
		update_option( self::OPT_QUARANTINED, $quar, false );

		if ( ! in_array( $key, VerifiedToolsCatalog::get_verified_ids(), true ) ) {
			$extra = self::get_published_extra_ids();
			if ( ! in_array( $key, $extra, true ) ) {
				$extra[] = $key;
				update_option( self::OPT_PUBLISHED_EXTRA, $extra, false );
			}
		}

		self::refresh_caches_and_ping( array( $key ) );
		return true;
	}

	/**
	 * Purge cached catalog summary & XML sitemaps and notify IndexNow for new URLs.
	 *
	 * @param array<int,string> $newly_published_slugs
	 */
	public static function refresh_caches_and_ping( array $newly_published_slugs ): void {
		delete_transient( 'hs_tools_catalog_summary_v1' );
		delete_transient( 'hs_sitemap_counts_v3' );
		delete_transient( 'hs_llms_txt_cache_v1' );

		if ( class_exists( MultilingualSitemapEngine::class ) && method_exists( MultilingualSitemapEngine::class, 'purge_cache' ) ) {
			MultilingualSitemapEngine::purge_cache();
		}

		if ( ! empty( $newly_published_slugs ) && class_exists( InstantIndexingEngine::class ) && method_exists( InstantIndexingEngine::class, 'ping_indexnow_urls' ) ) {
			$urls = array();
			foreach ( array_slice( $newly_published_slugs, 0, 50 ) as $sl ) {
				$urls[] = home_url( '/tools/' . rawurlencode( $sl ) . '/' );
			}
			InstantIndexingEngine::ping_indexnow_urls( $urls );
		}
	}
}
