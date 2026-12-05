<?php
/**
 * Plugin Name:       HackersShikkhok Core Engine
 * Plugin URI:        https://hackersshikkhok.com
 * Description:       Ultra-lightweight Core Data Layer & Native LiteSpeed-Grade Cache/Optimization Engine for HackersShikkhok.com. Registers Custom Post Types, Taxonomies, Database Tables, Roles/Capabilities, Background Cron Workers, and the full Native LiteSpeed Cache Suite.
 * Version:           6.4.1
 * Requires at least: 6.4
 * Requires PHP:      8.2
 * Author:            HackersShikkhok
 * Author URI:        https://hackersshikkhok.com
 * Text Domain:       hackersshikkhok-core
 * License:           GPL v2 or later
 */

declare(strict_types=1);

namespace HackersShikkhok\Core;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

define( 'HS_CORE_VERSION', '6.4.1' );
define( 'HS_CORE_PATH', plugin_dir_path( __FILE__ ) );
define( 'HS_CORE_BASENAME', plugin_basename( __FILE__ ) );

/**
 * Prevent WordPress wp_ob_end_flush_all() PHP Notice on hosts with zlib.output_compression enabled.
 */
function hs_core_install_zlib_safe_flusher(): void {
    if ( ! function_exists( 'remove_action' ) ) {
        return;
    }
    remove_action( 'shutdown', 'wp_ob_end_flush_all', 1 );
    if ( ! has_action( 'shutdown', __NAMESPACE__ . '\\hs_core_safe_ob_end_flush_all' ) ) {
        add_action( 'shutdown', __NAMESPACE__ . '\\hs_core_safe_ob_end_flush_all', 1 );
    }
}

function hs_core_safe_ob_end_flush_all(): void {
    if ( ! function_exists( 'ob_get_status' ) || ! function_exists( 'ob_end_flush' ) ) {
        return;
    }
    $safety = 32;
    while ( $safety-- > 0 ) {
        $statuses = ob_get_status( true );
        if ( empty( $statuses ) || ! is_array( $statuses ) ) {
            break;
        }
        $top  = end( $statuses );
        $name = is_array( $top ) ? (string) ( $top['name'] ?? '' ) : '';
        $flags = is_array( $top ) ? (int) ( $top['flags'] ?? 0 ) : 0;
        if ( stripos( $name, 'zlib' ) !== false ) {
            break;
        }
        if ( defined( 'PHP_OUTPUT_HANDLER_REMOVABLE' ) && 0 === ( $flags & PHP_OUTPUT_HANDLER_REMOVABLE ) ) {
            break;
        }
        if ( ! @ob_end_flush() ) {
            break;
        }
    }
}

add_action( 'plugins_loaded', __NAMESPACE__ . '\\hs_core_install_zlib_safe_flusher', 0 );
add_action( 'init', __NAMESPACE__ . '\\hs_core_install_zlib_safe_flusher', 0 );
add_action( 'admin_init', __NAMESPACE__ . '\\hs_core_install_zlib_safe_flusher', 0 );

spl_autoload_register( static function ( string $class ): void {
    $prefix = 'HackersShikkhok\\Core\\';
    if ( strncmp( $prefix, $class, strlen( $prefix ) ) !== 0 ) {
        return;
    }

    $relative_class = substr( $class, strlen( $prefix ) );
    $file           = HS_CORE_PATH . 'includes/' . str_replace( '\\', '/', $relative_class ) . '.php';

    if ( file_exists( $file ) ) {
        require_once $file;
    }
} );

register_activation_hook( __FILE__, array( Core\Activator::class, 'activate' ) );
register_deactivation_hook( __FILE__, array( Core\Deactivator::class, 'deactivate' ) );

add_action( 'plugins_loaded', static function (): void {
    Core\Plugin::instance()->boot();
}, 5 );
