<?php
/**
 * Modular Sidebar Cards: Categories Card (1st) + Points Leaderboard Card (2nd) + Optional Widgets
 * Shared cleanly between Homepage Sidebar & Global Sidebar, honoring Admin order & visibility.
 *
 * @var array<string,mixed> $args
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

$widget_order = is_array( $args['order'] ?? null )
    ? $args['order']
    : array( 'sidebar_categories', 'sidebar_leaderboard', 'sidebar_popular', 'sidebar_qa' );

$widget_vis = is_array( $args['visibility'] ?? null )
    ? $args['visibility']
    : array(
        'sidebar_categories'  => 1,
        'sidebar_leaderboard' => 0,
        'sidebar_popular'     => 0,
        'sidebar_qa'          => 0,
    );

$popular_posts = is_array( $args['popular_posts'] ?? null ) ? $args['popular_posts'] : array();
$qa_questions  = is_array( $args['qa_questions'] ?? null ) ? $args['qa_questions'] : array();
$leader_limit  = max( 1, min( 15, (int) ( $args['leader_limit'] ?? 5 ) ) );

$renderers = array();

// 1. CATEGORIES CARD (Always 1st by default)
$renderers['sidebar_categories'] = static function (): void {
    $cats = get_categories( array(
        'orderby'    => 'count',
        'order'      => 'DESC',
        'hide_empty' => false,
        'number'     => 12,
    ) );
    $items = array();
    foreach ( $cats as $c ) {
        if ( 'uncategorized' === $c->slug ) {
            continue;
        }
        $items[] = $c;
    }
    if ( empty( $items ) ) {
        return;
    }
    ?>
    <div class="hs-side-widget hs-sidebar-widget hs-cyber-card">
        <h3 class="hs-side-title">
            <span>📂 Categories</span>
            <a href="<?php echo esc_url( home_url( '/categories/' ) ); ?>" style="font-size:11.5px; color:var(--hs-accent-primary); text-decoration:none; font-weight:700;">All &rarr;</a>
        </h3>
        <div class="hs-cat-widget-list">
            <?php foreach ( array_slice( $items, 0, 8 ) as $cat ) :
                $vis   = function_exists( 'hs_get_category_visual' ) ? hs_get_category_visual( $cat->slug ) : array( 'icon' => '📂' );
                $clink = get_category_link( (int) $cat->term_id );
                if ( is_wp_error( $clink ) ) {
                    $clink = home_url( '/category/' . rawurlencode( $cat->slug ) . '/' );
                }
            ?>
                <a href="<?php echo esc_url( (string) $clink ); ?>" class="hs-cat-widget-item">
                    <span class="hs-cat-widget-left">
                        <span aria-hidden="true"><?php echo esc_html( $vis['icon'] ); ?></span>
                        <span class="hs-cat-widget-name"><?php echo esc_html( $cat->name ); ?></span>
                    </span>
                    <span class="hs-cat-widget-count hs-tabular"><?php echo (int) $cat->count; ?></span>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
    <?php
};

// 2. POINTS LEADERBOARD CARD (Always 2nd directly below Categories, ranked 1, 2, 3... by _hs_learning_xp)
$renderers['sidebar_leaderboard'] = static function () use ( $leader_limit ): void {
    if ( ! function_exists( 'hs_get_points_leaderboard' ) ) {
        return;
    }
    $leaders = hs_get_points_leaderboard( $leader_limit );
    if ( empty( $leaders ) ) {
        return;
    }
    ?>
    <div class="hs-side-widget hs-sidebar-widget hs-cyber-card">
        <h3 class="hs-side-title">
            <span>🏆 Leaderboard</span>
            <a href="<?php echo esc_url( home_url( '/members/' ) ); ?>" style="font-size:11.5px; color:var(--hs-accent-primary); text-decoration:none; font-weight:700;">View All &rarr;</a>
        </h3>
        <div class="hs-leaderboard-list">
            <?php foreach ( $leaders as $row ) :
                $rank_class = $row['rank'] <= 3 ? 'is-rank-' . (int) $row['rank'] : '';
                $lv_badge   = (string) ( $row['level_badge'] ?? 'Lv.1' );
                $lv_color   = (string) ( $row['level_color'] ?? '#059669' );
                $lv_title   = (string) ( $row['rank_title'] ?? 'Cyber Cadet' );
            ?>
                <a href="<?php echo esc_url( $row['url'] ); ?>" class="hs-leaderboard-row">
                    <span class="hs-lb-rank <?php echo esc_attr( $rank_class ); ?>"><?php echo (int) $row['rank']; ?></span>
                    <img src="<?php echo esc_url( $row['avatar'] ); ?>" alt="<?php echo esc_attr( $row['name'] ); ?>" class="hs-lb-avatar" loading="lazy" />
                    <div class="hs-lb-meta">
                        <div class="hs-lb-name"><?php echo esc_html( $row['name'] ); ?></div>
                        <div class="hs-lb-level-line">
                            <span class="hs-lb-lv-badge" style="--hs-lv-color:<?php echo esc_attr( $lv_color ); ?>;"><?php echo esc_html( $lv_badge . ' · ' . $lv_title ); ?></span>
                        </div>
                    </div>
                    <span class="hs-lb-xp hs-tabular"><?php echo esc_html( number_format( (int) $row['xp'] ) ); ?> PTS</span>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
    <?php
};

// 3. POPULAR ARTICLES COMPACT LIST (Optional sidebar widget)
$renderers['sidebar_popular'] = static function () use ( $popular_posts ): void {
    if ( empty( $popular_posts ) ) {
        return;
    }
    ?>
    <div class="hs-side-widget hs-sidebar-widget hs-cyber-card">
        <h3 class="hs-side-title">
            <span>🔥 Popular Articles</span>
        </h3>
        <div>
            <?php foreach ( $popular_posts as $p_idx => $pp ) :
                $pp_id = (int) $pp->ID;
                $pp_vw = (int) get_post_meta( $pp_id, 'hs_views_count', true );
                $pp_lk = (int) get_post_meta( $pp_id, 'hs_likes_count', true );
            ?>
                <a href="<?php echo esc_url( (string) get_permalink( $pp_id ) ); ?>" class="hs-ranked-row">
                    <span class="hs-rank-num"><?php echo (int) ( $p_idx + 1 ); ?></span>
                    <div style="min-width:0;">
                        <div style="font-size:13px; font-weight:700; color:var(--hs-text-main); line-height:1.35; margin-bottom:2px;"><?php echo esc_html( get_the_title( $pp_id ) ); ?></div>
                        <div style="font-size:11px; color:var(--hs-text-muted); font-family:var(--font-mono);">👁️ <?php echo esc_html( number_format( $pp_vw ) ); ?> · ❤️ <?php echo esc_html( number_format( $pp_lk ) ); ?></div>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
    <?php
};

// 4. COMMUNITY Q&A COMPACT WIDGET
$renderers['sidebar_qa'] = static function () use ( $qa_questions ): void {
    ?>
    <div class="hs-side-widget hs-sidebar-widget hs-cyber-card">
        <h3 class="hs-side-title">
            <span>💬 Community Q&amp;A</span>
            <a href="<?php echo esc_url( home_url( '/forum/' ) ); ?>" style="font-size:11.5px; color:var(--hs-platform-community); text-decoration:none; font-weight:700;">View All &rarr;</a>
        </h3>
        <?php if ( ! empty( $qa_questions ) ) : ?>
            <div style="display:flex; flex-direction:column; gap:8px;">
                <?php foreach ( $qa_questions as $q ) :
                    $q_id     = (int) $q->ID;
                    $q_votes  = (int) get_post_meta( $q_id, '_hs_question_votes', true ) ?: 1;
                    $q_ans    = (int) get_comments_number( $q_id );
                    $q_solved = (bool) get_post_meta( $q_id, '_hs_question_solved', true );
                ?>
                    <a href="<?php echo esc_url( (string) get_permalink( $q_id ) ); ?>" style="display:block; padding:9px 10px; border-radius:10px; background:var(--hs-bg-elevated); border:1px solid var(--hs-border-line); text-decoration:none;">
                        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:3px; font-size:10.5px; font-family:var(--font-mono);">
                            <span style="color:<?php echo $q_solved ? 'var(--hs-accent-emerald)' : 'var(--hs-platform-community)'; ?>; font-weight:700;">
                                <?php echo $q_solved ? 'Solved' : 'Open'; ?>
                            </span>
                            <span style="color:var(--hs-text-muted);">▲ <?php echo (int) $q_votes; ?> · 💬 <?php echo (int) $q_ans; ?></span>
                        </div>
                        <div style="font-size:12.5px; font-weight:700; color:var(--hs-text-main); line-height:1.35;"><?php echo esc_html( get_the_title( $q_id ) ); ?></div>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php else : ?>
            <p style="font-size:12.5px; color:var(--hs-text-muted); margin:0 0 10px;">Ask technical questions on coding, Linux, or defensive security.</p>
        <?php endif; ?>
        <div style="margin-top:10px;">
            <a href="<?php echo esc_url( home_url( '/forum/?action=ask' ) ); ?>" class="hs-btn-pillar hs-btn-pillar--community" style="width:100%;">
                Ask a Question
            </a>
        </div>
    </div>
    <?php
};

foreach ( $widget_order as $wkey ) {
    if ( ! empty( $widget_vis[ $wkey ] ) && isset( $renderers[ $wkey ] ) ) {
        $renderers[ $wkey ]();
    }
}
