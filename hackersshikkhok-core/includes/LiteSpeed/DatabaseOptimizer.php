<?php
/**
 * WordPress Database Optimizer & Bloat Cleanup Engine.
 *
 * @package HackersShikkhok\Core\LiteSpeed
 */

declare(strict_types=1);

namespace HackersShikkhok\Core\LiteSpeed;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class DatabaseOptimizer {

    public const CRON_EXPIRED_TRANSIENTS = 'hs_lscache_clean_transients';

    public static function register(): void {
        add_filter( 'wp_revisions_to_keep', array( self::class, 'filter_revisions_limit' ), 20, 2 );
        add_action( self::CRON_EXPIRED_TRANSIENTS, array( self::class, 'cron_clean_expired' ) );
    }

    public static function filter_revisions_limit( int $num, \WP_Post $post ): int {
        $max = (int) Options::get( 'db_revisions_max', 10 );
        return $max >= 0 ? $max : $num;
    }

    public static function cron_clean_expired(): void {
        if ( (bool) Options::get( 'db_auto_clean_transients', true ) ) {
            PurgeEngine::purge_object_transients( false, true );
        }
    }

    /**
     * Live audit of database bloat metrics.
     *
     * @return array<string,int|float>
     */
    public static function get_audit_counts(): array {
        global $wpdb;
        if ( ! $wpdb ) {
            return array();
        }
        $now = time();

        $revisions       = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_type = 'revision'" );
        $auto_drafts     = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_status = 'auto-draft'" );
        $trashed_posts   = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_status = 'trash'" );
        $spam_comments   = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->comments} WHERE comment_approved = 'spam'" );
        $trashed_comms   = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->comments} WHERE comment_approved = 'trash'" );
        $trackbacks      = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->comments} WHERE comment_type IN ('trackback','pingback')" );
        $all_transients  = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->options} WHERE option_name LIKE '\_transient\_%' AND option_name NOT LIKE '\_transient\_timeout\_%'" );
        $exp_transients  = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->options} WHERE option_name LIKE '\_transient\_timeout\_%' AND CAST(option_value AS UNSIGNED) < %d", $now ) );
        $orphan_postmeta = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->postmeta} pm LEFT JOIN {$wpdb->posts} p ON p.ID = pm.post_id WHERE p.ID IS NULL" );
        $orphan_commmeta = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->commentmeta} cm LEFT JOIN {$wpdb->comments} c ON c.comment_ID = cm.comment_id WHERE c.comment_ID IS NULL" );

        $overhead_kb = 0.0;
        $tables      = $wpdb->get_results( $wpdb->prepare( 'SHOW TABLE STATUS LIKE %s', $wpdb->esc_like( $wpdb->prefix ) . '%' ), ARRAY_A );
        if ( is_array( $tables ) ) {
            foreach ( $tables as $tbl ) {
                $overhead_kb += ( (float) ( $tbl['Data_free'] ?? 0 ) ) / 1024;
            }
        }

        return array(
            'revisions'          => $revisions,
            'auto_drafts'        => $auto_drafts,
            'trashed_posts'      => $trashed_posts,
            'spam_comments'      => $spam_comments,
            'trashed_comments'   => $trashed_comms,
            'trackbacks'         => $trackbacks,
            'expired_transients' => $exp_transients,
            'all_transients'     => $all_transients,
            'orphan_postmeta'    => $orphan_postmeta,
            'orphan_commentmeta' => $orphan_commmeta,
            'overhead_kb'        => round( $overhead_kb, 1 ),
        );
    }

    /**
     * Execute cleanups safely.
     */
    public static function clean( string $type ): string {
        global $wpdb;
        if ( ! $wpdb ) {
            return 'Database unavailable.';
        }

        $affected = 0;
        switch ( $type ) {
            case 'revisions':
                $affected = (int) $wpdb->query( "DELETE FROM {$wpdb->posts} WHERE post_type = 'revision'" );
                $wpdb->query( "DELETE pm FROM {$wpdb->postmeta} pm LEFT JOIN {$wpdb->posts} p ON p.ID = pm.post_id WHERE p.ID IS NULL" );
                break;

            case 'auto_drafts':
                $affected = (int) $wpdb->query( "DELETE FROM {$wpdb->posts} WHERE post_status = 'auto-draft'" );
                break;

            case 'trashed_posts':
                $affected = (int) $wpdb->query( "DELETE FROM {$wpdb->posts} WHERE post_status = 'trash'" );
                break;

            case 'spam_comments':
                $affected = (int) $wpdb->query( "DELETE FROM {$wpdb->comments} WHERE comment_approved = 'spam'" );
                break;

            case 'trashed_comments':
                $affected = (int) $wpdb->query( "DELETE FROM {$wpdb->comments} WHERE comment_approved = 'trash'" );
                break;

            case 'trackbacks':
                $affected = (int) $wpdb->query( "DELETE FROM {$wpdb->comments} WHERE comment_type IN ('trackback','pingback')" );
                break;

            case 'expired_transients':
                $affected = PurgeEngine::purge_object_transients( false, true );
                break;

            case 'all_transients':
                $affected = PurgeEngine::purge_object_transients( false, false );
                break;

            case 'orphan_postmeta':
                $affected = (int) $wpdb->query( "DELETE pm FROM {$wpdb->postmeta} pm LEFT JOIN {$wpdb->posts} p ON p.ID = pm.post_id WHERE p.ID IS NULL" );
                break;

            case 'orphan_commentmeta':
                $affected = (int) $wpdb->query( "DELETE cm FROM {$wpdb->commentmeta} cm LEFT JOIN {$wpdb->comments} c ON c.comment_ID = cm.comment_id WHERE c.comment_ID IS NULL" );
                break;

            case 'optimize_tables':
                $tables = $wpdb->get_col( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $wpdb->prefix ) . '%' ) );
                foreach ( $tables as $t ) {
                    $safe_table = preg_replace( '/[^A-Za-z0-9_]/', '', (string) $t );
                    if ( '' !== $safe_table ) {
                        $wpdb->query( "OPTIMIZE TABLE `{$safe_table}`" );
                        $affected++;
                    }
                }
                break;

            case 'all':
                foreach ( array( 'revisions', 'auto_drafts', 'trashed_posts', 'spam_comments', 'trashed_comments', 'trackbacks', 'expired_transients', 'orphan_postmeta', 'orphan_commentmeta', 'optimize_tables' ) as $sub ) {
                    self::clean( $sub );
                }
                Logger::add( 'DB', 'Completed full database cleanup & table optimization.' );
                return 'Full database cleanup & table optimization completed.';
        }

        Logger::add( 'DB', "Database cleanup [{$type}]: {$affected} items processed." );
        return "Cleaned [{$type}]: {$affected} items processed.";
    }
}
