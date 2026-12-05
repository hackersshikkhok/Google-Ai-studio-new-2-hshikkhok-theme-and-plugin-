<?php
/**
 * Template Name: HackersShikkhok Verified Tools Lab & Developer Directory
 * Brand: HackersShikkhok (https://hackersshikkhok.com | YouTube: @HackersShikkhok)
 *
 * Delegates cleanly to `template-parts/tools-hub-directory.php` (or `tool-single-workspace.php` if ?tool= passed).
 */
declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

use HackersShikkhok\Theme\Modules\Tools\UniversalToolRegistry;

$requested_slug = sanitize_key( (string) get_query_var( 'hs_tool' ) );
if ( '' === $requested_slug && isset( $_GET['tool'] ) ) {
    $requested_slug = sanitize_key( wp_unslash( (string) $_GET['tool'] ) );
}
$requested_cat = isset( $_GET['cat'] ) ? sanitize_key( wp_unslash( (string) $_GET['cat'] ) ) : 'all';
$action_param  = isset( $_GET['action'] ) ? sanitize_key( wp_unslash( (string) $_GET['action'] ) ) : '';

$verified_tools = class_exists( UniversalToolRegistry::class )
    ? array_values( UniversalToolRegistry::get_verified_tools() )
    : array();

$active_tool = null;
if ( '' !== $requested_slug ) {
    foreach ( $verified_tools as $t ) {
        if ( (string) ( $t['id'] ?? '' ) === $requested_slug ) {
            $active_tool = $t;
            break;
        }
    }
}

get_header();
?>

<main id="primary" class="site-main hs-tools-super-platform" style="background:var(--hs-bg); min-height:100vh;">
    <?php
    if ( $active_tool ) {
        get_template_part( 'template-parts/tool-single-workspace', null, array(
            'tool'           => $active_tool,
            'verified_tools' => $verified_tools,
            'tool_slug'      => $requested_slug,
        ) );
    } else {
        get_template_part( 'template-parts/tools-hub-directory', null, array(
            'verified_tools' => $verified_tools,
            'is_quarantined' => false,
            'requested_cat'  => $requested_cat,
            'action_param'   => $action_param,
        ) );
    }
    ?>
</main>

<?php
get_footer();
