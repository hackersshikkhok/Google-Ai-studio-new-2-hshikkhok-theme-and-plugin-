<?php
/**
 * Modular Tools Center Showcase Section
 * Features a clickable Tools Center Banner Card (/tools/) + clean verified browser tools cards.
 *
 * @var array<string,mixed> $args
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

$tools_pool          = is_array( $args['tools_pool'] ?? null ) ? $args['tools_pool'] : array();
$tool_cat_defs       = is_array( $args['tool_cat_defs'] ?? null ) ? $args['tool_cat_defs'] : array();
$tools_cnt           = max( 1, (int) ( $args['tools_cnt'] ?? 4 ) );
$verified_tool_count = (int) ( $args['verified_tool_count'] ?? count( $tools_pool ) );
$v_tools             = (string) ( $args['variant'] ?? 'standard' );
$show_tabs           = ! empty( $args['show_tabs'] );

$banner_title = (string) hs_get_setting( 'tools_center_banner_title', 'Tools Center' );
$banner_desc  = (string) hs_get_setting( 'tools_center_banner_desc', 'Explore 100% browser-private security, crypto, DNS, JSON & coding utilities.' );

if ( empty( $tools_pool ) ) {
    return;
}
?>
<section id="hs-tools-showcase-sec" class="hs-hub-section hs-sec-tools_showcase" aria-label="Tools Center">
    <div class="hs-sec-shell hs-sec-shell--tools">
        <div class="hs-sec-head-row" data-pillar="tools">
            <div class="hs-sec-head-left">
                <h2 class="hs-sec-title">
                    <span class="hs-sec-title-icon" aria-hidden="true">⚡</span>
                    <span class="hs-sec-title-text"><?php echo esc_html( $banner_title ?: 'Tools Center' ); ?></span>
                    <span class="hs-sec-head-count hs-tabular"><?php echo esc_html( number_format( $verified_tool_count ) ); ?>+ Tools</span>
                </h2>
                <?php if ( '' !== trim( $banner_desc ) ) : ?>
                    <p class="hs-sec-sub"><?php echo esc_html( $banner_desc ); ?></p>
                <?php endif; ?>
            </div>
        </div>

        <?php if ( $show_tabs && ! empty( $tool_cat_defs ) ) : ?>
            <div class="hs-tab-pills-bar" id="hs-home-tool-tabs" role="tablist" aria-label="Filter Verified Tools">
                <button type="button" class="hs-filter-pill is-active" role="tab" aria-selected="true" data-tool-cat="all" data-cat-href="<?php echo esc_url( home_url( '/tools/' ) ); ?>">Featured</button>
                <?php foreach ( $tool_cat_defs as $t_slug => $t_cfg ) : ?>
                    <button type="button"
                            class="hs-filter-pill"
                            role="tab"
                            aria-selected="false"
                            data-tool-cat="<?php echo esc_attr( (string) $t_slug ); ?>"
                            data-cat-href="<?php echo esc_url( home_url( '/tools/category/' . rawurlencode( (string) $t_slug ) . '/' ) ); ?>">
                        <?php echo esc_html( (string) ( $t_cfg['icon'] ?? '⚡' ) . ' ' . ( $t_cfg['name'] ?? $t_slug ) ); ?>
                    </button>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <div class="hs-ds-grid--tools" id="hs-home-tools-grid" data-limit="<?php echo (int) $tools_cnt; ?>" data-total-tools="<?php echo (int) $verified_tool_count; ?>">
            <?php
            $shown_init = 0;
            foreach ( $tools_pool as $tool ) :
                $tid       = (string) ( $tool['id'] ?? '' );
                $pillar    = (string) ( $tool['_resolved_pillar'] ?? 'generators-utils' );
                $cat_info  = $tool_cat_defs[ $pillar ] ?? array( 'icon' => '⚡', 'name' => (string) ( $tool['category'] ?? 'Utility' ) );
                $raw_icon  = (string) ( $tool['icon'] ?? '' );
                $icon      = ( '' !== $raw_icon && ! preg_match( '/^[a-zA-Z0-9_-]+$/', $raw_icon ) )
                    ? $raw_icon
                    : (string) ( $cat_info['icon'] ?? '⚡' );
                $is_hidden = ( $shown_init >= $tools_cnt );
                $shown_init++;
                $t_url     = home_url( '/tools/' . rawurlencode( $tid ) . '/' );
            ?>
                <article class="hs-card hs-card--<?php echo esc_attr( $v_tools ); ?> hs-home-tool-card hs-pro-tool-card"
                         data-pillar="tools"
                         data-tool-pillar="<?php echo esc_attr( $pillar ); ?>"
                         style="<?php echo $is_hidden ? 'display:none;' : ''; ?>">
                    <div class="hs-pro-card-body">
                        <div class="hs-pro-card-top">
                            <span class="hs-icon-badge-box hs-icon-badge-box--sm" aria-hidden="true"><?php echo esc_html( $icon ); ?></span>
                            <span class="hs-pro-meta-label"><?php echo esc_html( (string) $cat_info['name'] ); ?></span>
                        </div>
                        <h3 class="hs-card__title">
                            <a href="<?php echo esc_url( $t_url ); ?>">
                                <?php echo esc_html( (string) ( $tool['name'] ?? $tid ) ); ?>
                            </a>
                        </h3>
                        <?php if ( 'compact' !== $v_tools && 'minimal' !== $v_tools ) : ?>
                            <p class="hs-card__excerpt">
                                <?php echo esc_html( wp_trim_words( (string) ( $tool['short_desc'] ?? '' ), 11, '...' ) ); ?>
                            </p>
                        <?php endif; ?>
                    </div>
                    <div class="hs-card__foot hs-pro-card-foot">
                        <span class="hs-pro-foot-tag">Browser-Private</span>
                        <a href="<?php echo esc_url( $t_url ); ?>"
                           class="hs-card__cta"
                           aria-label="Open Tool: <?php echo esc_attr( (string) ( $tool['name'] ?? $tid ) ); ?>"
                           style="color:var(--hs-platform-tools);">
                            Open Tool &rarr;
                        </a>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>

        <div class="hs-sec-footer-cta">
            <a href="<?php echo esc_url( home_url( '/tools/' ) ); ?>" class="hs-sec-footer-btn hs-sec-footer-btn--tools">
                Go to Tools Center (<?php echo esc_html( number_format( $verified_tool_count ) ); ?>+ Tools) &rarr;
            </a>
        </div>
    </div>
</section>
