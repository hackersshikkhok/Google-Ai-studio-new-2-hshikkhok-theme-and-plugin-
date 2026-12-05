<?php
/**
 * Master Single Tool Dedicated Template - HackersShikkhok
 * CPT: tools
 * Delegates cleanly to `template-parts/tool-single-workspace.php`.
 */
declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

use HackersShikkhok\Theme\Modules\Tools\UniversalToolRegistry;
use HackersShikkhok\Theme\Modules\Tools\VerifiedToolsCatalog;

get_header();

$post_id   = (int) get_the_ID();
$tool_slug = sanitize_key( (string) ( get_post_field( 'post_name', $post_id ) ?: 'tool' ) );
$tool_name = (string) get_the_title();
$tool_desc = wp_strip_all_tags( (string) ( get_the_excerpt() ?: 'Privacy-first in-browser developer and cybersecurity utility built by HackersShikkhok.' ) );

$verified_tools = class_exists( UniversalToolRegistry::class )
    ? array_values( UniversalToolRegistry::get_verified_tools() )
    : array();

$matched_tool = null;
foreach ( $verified_tools as $t ) {
    $t_id = (string) ( $t['id'] ?? ( $t['tool_id'] ?? '' ) );
    if ( $t_id === $tool_slug || sanitize_title( (string) ( $t['name'] ?? '' ) ) === $tool_slug ) {
        $matched_tool = $t;
        break;
    }
}

if ( null === $matched_tool ) {
    $raw_cat = (string) ( get_post_meta( $post_id, '_hs_tool_category', true ) ?: 'Developer Utilities' );
    $pillar  = VerifiedToolsCatalog::resolve_pillar_slug( $tool_slug, $raw_cat );
    $matched_tool = array(
        'id'         => $tool_slug,
        'name'       => $tool_name,
        'short_desc' => $tool_desc,
        'category'   => VerifiedToolsCatalog::get_pillar_label( $pillar ),
        'pillar'     => $pillar,
        'pricing'    => (string) ( get_post_meta( $post_id, '_hs_tool_pricing', true ) ?: 'free' ),
        'tool_url'   => (string) ( get_post_meta( $post_id, '_hs_tool_url', true ) ?: '' ),
    );
}
?>

<main id="primary" class="site-main hs-single-tool-page" style="background:var(--hs-bg); min-height:100vh;">
    <?php
    get_template_part( 'template-parts/tool-single-workspace', null, array(
        'tool'           => $matched_tool,
        'verified_tools' => $verified_tools,
        'tool_slug'      => $tool_slug,
        'post_id'        => $post_id,
    ) );
    ?>
</main>

<?php
get_footer();
