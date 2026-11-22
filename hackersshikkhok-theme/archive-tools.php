<?php
/**
 * Master Verified Tools Directory & Clean URL Standalone Workspace - HackersShikkhok
 * Brand: HackersShikkhok (https://hackersshikkhok.com)
 *
 * Routes `/tools/`, `/tools/trending|popular|latest/`, `/tools/category/{slug}/`,
 * `/tools/{slug}/`, and `/tools/?tool={slug}` cleanly to either:
 * - Dedicated single tool workspace (`template-parts/tool-single-workspace.php`)
 * - Master Tools Hub directory (`template-parts/tools-hub-directory.php`)
 */
declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

use HackersShikkhok\Theme\Modules\Tools\UniversalToolRegistry;

$active_view    = sanitize_key( (string) get_query_var( 'hs_tools_view' ) );
$requested_cat  = sanitize_key( (string) get_query_var( 'hs_tools_cat' ) );
$requested_slug = sanitize_key( (string) get_query_var( 'hs_tool' ) );

if ( '' === $requested_slug && isset( $_GET['tool'] ) ) {
    $requested_slug = sanitize_key( wp_unslash( (string) $_GET['tool'] ) );
}
if ( '' === $requested_cat ) {
    $raw_cat       = $_GET['cat'] ?? ( $_GET['category'] ?? 'all' );
    $requested_cat = sanitize_key( wp_unslash( (string) $raw_cat ) );
}
if ( '' === $requested_slug && '' === $active_view && 'all' === $requested_cat && isset( $_SERVER['REQUEST_URI'] ) ) {
    $uri_path = trim( (string) wp_parse_url( sanitize_text_field( wp_unslash( (string) $_SERVER['REQUEST_URI'] ) ), PHP_URL_PATH ), '/' );
    if ( preg_match( '#^tools/(trending|popular|latest)$#', $uri_path, $vm ) ) {
        $active_view = sanitize_key( (string) $vm[1] );
    } elseif ( preg_match( '#^tools/category/([^/]+)$#', $uri_path, $cm ) ) {
        $requested_cat = sanitize_key( (string) $cm[1] );
    } elseif ( preg_match( '#^tools/([^/]+)$#', $uri_path, $m ) ) {
        $requested_slug = sanitize_key( (string) $m[1] );
    }
}

$initial_query = isset( $_GET['q'] ) ? sanitize_text_field( wp_unslash( (string) $_GET['q'] ) ) : '';
$action_param  = isset( $_GET['action'] ) ? sanitize_key( wp_unslash( (string) $_GET['action'] ) ) : '';

$verified_tools = class_exists( UniversalToolRegistry::class )
    ? array_values( UniversalToolRegistry::get_verified_tools() )
    : array();

$active_tool    = null;
$is_quarantined = false;

if ( '' !== $requested_slug && ! in_array( $requested_slug, array( 'trending', 'popular', 'latest', 'category' ), true ) ) {
    foreach ( $verified_tools as $t ) {
        $t_id = (string) ( $t['id'] ?? '' );
        if ( $t_id === $requested_slug || sanitize_title( (string) ( $t['name'] ?? '' ) ) === $requested_slug ) {
            $active_tool = $t;
            break;
        }
    }
    if ( null === $active_tool ) {
        $is_quarantined = true;
        add_action( 'wp_head', static function (): void {
            echo '<meta name="robots" content="noindex,follow" />' . "\n";
        }, 1 );
    }
}

get_header();
?>

<main id="primary" class="site-main hs-portal-shell hs-tools-archive-wrap">
    <?php
    if ( $active_tool ) {
        get_template_part( 'template-parts/tool-single-workspace', null, array(
            'tool'           => $active_tool,
            'verified_tools' => $verified_tools,
            'tool_slug'      => (string) ( $active_tool['id'] ?? $requested_slug ),
        ) );
    } else {
        get_template_part( 'template-parts/tools-hub-directory', null, array(
            'verified_tools' => $verified_tools,
            'is_quarantined' => $is_quarantined,
            'requested_cat'  => '' !== $requested_cat ? $requested_cat : 'all',
            'active_view'    => '' !== $active_view ? $active_view : 'all',
            'initial_query'  => $initial_query,
            'action_param'   => $action_param,
        ) );
    }
    ?>
</main>

<?php
get_footer();
