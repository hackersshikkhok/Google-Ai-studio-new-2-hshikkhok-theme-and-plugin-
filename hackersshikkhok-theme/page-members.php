<?php
/**
 * Template Name: Community Member Directory
 * Mobile-First · Light/Dark Auto Parity · Community Pillar Accents
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

get_header();

$search_q   = isset( $_GET['mq'] ) ? sanitize_text_field( wp_unslash( $_GET['mq'] ) ) : '';
$sort_by    = isset( $_GET['sort'] ) ? sanitize_key( (string) wp_unslash( $_GET['sort'] ) ) : 'xp';
$current_id = get_current_user_id();
$following  = $current_id > 0 ? get_user_meta( $current_id, '_hs_following_ids', true ) : array();
$following  = is_array( $following ) ? array_map( 'intval', $following ) : array();
$rest_nonce = wp_create_nonce( 'wp_rest' );

$user_args = array(
    'number' => 60,
);
if ( '' !== $search_q ) {
    $user_args['search']         = '*' . $search_q . '*';
    $user_args['search_columns'] = array( 'user_login', 'display_name' );
}
$raw_users = get_users( $user_args );

$members = array();
foreach ( $raw_users as $u ) {
    $uid       = (int) $u->ID;
    $xp        = (int) get_user_meta( $uid, '_hs_learning_xp', true );
    $posts_cnt = (int) count_user_posts( $uid, array( 'post', 'tutorials', 'code', 'tools', 'hs_question' ), true );
    $ans_cnt   = (int) get_comments( array( 'user_id' => $uid, 'count' => true, 'status' => 'approve' ) );
    $bio       = (string) get_user_meta( $uid, 'description', true );
    $loc       = (string) get_user_meta( $uid, '_hs_user_location', true );

    $rank_title = 'Apprentice';
    if ( $xp >= 2000 ) $rank_title = 'Principal Architect';
    elseif ( $xp >= 800 ) $rank_title = 'Senior Researcher';
    elseif ( $xp >= 250 ) $rank_title = 'Cyber Operative';

    $members[] = array(
        'id'         => $uid,
        'name'       => $u->display_name ?: $u->user_login,
        'login'      => $u->user_login,
        'avatar'     => get_avatar_url( $uid, array( 'size' => 72 ) ),
        'url'        => get_author_posts_url( $uid ),
        'xp'         => $xp,
        'posts'      => $posts_cnt,
        'answers'    => $ans_cnt,
        'rank'       => $rank_title,
        'bio'        => $bio ?: 'HackersShikkhok contributor & security learner.',
        'location'   => $loc,
        'registered' => strtotime( $u->user_registered ),
    );
}

usort( $members, static function ( array $a, array $b ) use ( $sort_by ): int {
    if ( 'posts' === $sort_by ) return $b['posts'] <=> $a['posts'];
    if ( 'answers' === $sort_by ) return $b['answers'] <=> $a['answers'];
    if ( 'newest' === $sort_by ) return $b['registered'] <=> $a['registered'];
    return $b['xp'] <=> $a['xp'];
} );
?>

<main id="primary" class="site-main hs-portal-shell">
    <div class="hs-portal-container">

        <header class="hs-portal-hero" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:18px;">
            <div>
                <span class="hs-portal-kicker hs-portal-kicker--community">👥 COMMUNITY DIRECTORY</span>
                <h1 class="hs-portal-title">Researchers, Contributors &amp; Mentors</h1>
                <p class="hs-portal-subtitle">Discover security analysts, full-stack authors, and top Q&amp;A problem solvers.</p>
            </div>

            <form method="get" action="<?php echo esc_url( home_url( '/members/' ) ); ?>" style="display:flex; gap:8px; flex-wrap:wrap;">
                <input type="search" name="mq" value="<?php echo esc_attr( $search_q ); ?>" placeholder="Search members..." style="background:var(--hs-bg-elevated); border:1px solid var(--hs-border-line); color:var(--hs-text-main); padding:9px 14px; border-radius:9px; font-size:13px; min-width:210px;" />
                <input type="hidden" name="sort" value="<?php echo esc_attr( $sort_by ); ?>" />
                <button type="submit" class="hs-btn-pillar hs-btn-pillar--community">Search</button>
            </form>
        </header>

        <div class="hs-forum-tabs" style="margin-bottom:22px;">
            <a href="<?php echo esc_url( add_query_arg( array( 'sort' => 'xp', 'mq' => $search_q ?: false ) ) ); ?>" class="hs-forum-tab-btn <?php echo 'xp' === $sort_by ? 'is-active' : ''; ?>">⚡ Top XP</a>
            <a href="<?php echo esc_url( add_query_arg( array( 'sort' => 'posts', 'mq' => $search_q ?: false ) ) ); ?>" class="hs-forum-tab-btn <?php echo 'posts' === $sort_by ? 'is-active' : ''; ?>">📝 Most Articles</a>
            <a href="<?php echo esc_url( add_query_arg( array( 'sort' => 'answers', 'mq' => $search_q ?: false ) ) ); ?>" class="hs-forum-tab-btn <?php echo 'answers' === $sort_by ? 'is-active' : ''; ?>">💬 Most Answers</a>
            <a href="<?php echo esc_url( add_query_arg( array( 'sort' => 'newest', 'mq' => $search_q ?: false ) ) ); ?>" class="hs-forum-tab-btn <?php echo 'newest' === $sort_by ? 'is-active' : ''; ?>">🆕 Newest Members</a>
        </div>

        <?php if ( empty( $members ) ) : ?>
            <div class="hs-surface-card" style="border-style:dashed; padding:36px; text-align:center; color:var(--hs-text-muted);">
                No matching members found for "<?php echo esc_html( $search_q ); ?>".
            </div>
        <?php else : ?>
            <div class="hs-ds-grid hs-ds-grid--3">
                <?php foreach ( $members as $m ) :
                    $is_fol = in_array( $m['id'], $following, true );
                ?>
                    <article class="hs-card hs-card--standard" data-pillar="community">
                        <div>
                            <div style="display:flex; align-items:center; gap:12px; margin-bottom:10px;">
                                <img src="<?php echo esc_url( $m['avatar'] ); ?>" alt="<?php echo esc_attr( $m['name'] ); ?>" style="width:52px; height:52px; border-radius:50%; border:2px solid var(--hs-platform-community); object-fit:cover; flex-shrink:0;" loading="lazy" />
                                <div style="min-width:0;">
                                    <h3 class="hs-card__title" style="margin:0 0 2px;">
                                        <a href="<?php echo esc_url( $m['url'] ); ?>"><?php echo esc_html( $m['name'] ); ?></a>
                                    </h3>
                                    <span class="hs-card__badge"><?php echo esc_html( $m['rank'] ); ?></span>
                                </div>
                            </div>
                            <p class="hs-card__excerpt" style="margin:0 0 10px;">
                                <?php echo esc_html( wp_trim_words( $m['bio'], 18, '...' ) ); ?>
                            </p>
                        </div>

                        <div>
                            <div class="hs-surface-sub hs-tabular" style="display:grid; grid-template-columns:repeat(3, 1fr); gap:8px; padding:9px; text-align:center; font-size:11px; margin-bottom:12px;">
                                <div><strong style="display:block; color:var(--hs-platform-community); font-size:14px;"><?php echo number_format( $m['xp'] ); ?></strong><span style="color:var(--hs-text-muted);">XP</span></div>
                                <div><strong style="display:block; color:var(--hs-text-main); font-size:14px;"><?php echo (int) $m['posts']; ?></strong><span style="color:var(--hs-text-muted);">Posts</span></div>
                                <div><strong style="display:block; color:var(--hs-platform-editorial); font-size:14px;"><?php echo (int) $m['answers']; ?></strong><span style="color:var(--hs-text-muted);">Answers</span></div>
                            </div>

                            <div style="display:flex; gap:8px;">
                                <a href="<?php echo esc_url( $m['url'] ); ?>" class="hs-btn-ghost" style="flex:1; min-height:36px; padding:6px; font-size:12px;">Profile</a>
                                <?php if ( $current_id > 0 && $current_id !== $m['id'] ) : ?>
                                    <button type="button" onclick="hsMemberFollow(<?php echo (int) $m['id']; ?>, this)" style="flex:1; min-height:36px; padding:6px; border-radius:9px; border:1px solid var(--hs-platform-community); background:<?php echo $is_fol ? 'var(--hs-platform-community)' : 'transparent'; ?>; color:<?php echo $is_fol ? '#FFFFFF' : 'var(--hs-platform-community)'; ?>; font-size:12px; font-weight:700; cursor:pointer;">
                                        <?php echo $is_fol ? '✓ Following' : '+ Follow'; ?>
                                    </button>
                                <?php endif; ?>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</main>

<script>
function hsMemberFollow(targetId, btn) {
    fetch('/wp-json/hackersshikkhok/v1/user/follow', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': '<?php echo esc_js( $rest_nonce ); ?>' },
        body: JSON.stringify({ target_user_id: targetId })
    })
    .then(function(r) { return r.json(); })
    .then(function(res) {
        if (res && res.success) {
            btn.textContent = res.followed ? '✓ Following' : '+ Follow';
            btn.style.background = res.followed ? 'var(--hs-platform-community)' : 'transparent';
            btn.style.color = res.followed ? '#FFFFFF' : 'var(--hs-platform-community)';
        }
    });
}
</script>

<?php
get_footer();
