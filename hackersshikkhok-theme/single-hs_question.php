<?php
/**
 * Single Question & Discussion Template (hs_question)
 * Mobile-First · Light/Dark Auto Parity · Community Pillar Accents · Guarded AdSense
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

get_header();

while ( have_posts() ) :
    the_post();
    $qid           = (int) get_the_ID();
    $author_id     = (int) get_the_author_meta( 'ID' );
    $author_name   = get_the_author();
    $q_cat         = (string) ( get_post_meta( $qid, '_hs_question_category', true ) ?: 'General Security' );
    $q_type        = (string) ( get_post_meta( $qid, '_hs_question_type', true ) ?: 'question' );
    $q_votes       = (int) ( get_post_meta( $qid, '_hs_question_votes', true ) ?: 1 );
    $accepted_id   = (int) get_post_meta( $qid, '_hs_accepted_answer_id', true );
    $is_solved     = ( $accepted_id > 0 ) || ( (bool) get_post_meta( $qid, '_hs_question_solved', true ) );
    $followers_cnt = (int) get_post_meta( $qid, '_hs_question_followers', true );
    $views_cnt     = (int) get_post_meta( $qid, 'hs_views_count', true );
    $uid           = get_current_user_id();
    $is_logged_in  = is_user_logged_in();
    $can_accept    = $is_logged_in && ( $uid === $author_id || current_user_can( 'manage_options' ) || current_user_can( 'hs_moderate_forum' ) );
    $followed_qs   = $is_logged_in ? get_user_meta( $uid, '_hs_followed_questions', true ) : array();
    $is_following  = is_array( $followed_qs ) && in_array( $qid, array_map( 'intval', $followed_qs ), true );
    $rest_nonce    = wp_create_nonce( 'wp_rest' );

    $comments = get_comments( array(
        'post_id' => $qid,
        'status'  => 'approve',
        'orderby' => 'comment_date',
        'order'   => 'ASC',
    ) );
    if ( $accepted_id > 0 && ! empty( $comments ) ) {
        usort( $comments, static function ( $a, $b ) use ( $accepted_id ): int {
            if ( (int) $a->comment_ID === $accepted_id ) return -1;
            if ( (int) $b->comment_ID === $accepted_id ) return 1;
            $va = (int) get_comment_meta( (int) $a->comment_ID, '_hs_answer_votes', true );
            $vb = (int) get_comment_meta( (int) $b->comment_ID, '_hs_answer_votes', true );
            return $vb <=> $va;
        } );
    }
?>

<main id="primary" class="site-main hs-portal-shell">
    <div class="hs-portal-container">

        <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; margin-bottom:16px; font-size:12.5px;">
            <a href="<?php echo esc_url( home_url( '/forum/' ) ); ?>" style="color:var(--hs-platform-community); text-decoration:none; font-weight:700;">← Back to Community Q&amp;A</a>
            <div style="display:flex; gap:8px; align-items:center; flex-wrap:wrap;">
                <span class="hs-portal-kicker hs-portal-kicker--community"><?php echo esc_html( $q_cat ); ?></span>
                <span class="hs-portal-kicker hs-portal-kicker--academy"><?php echo 'discussion' === $q_type ? '💬 Discussion' : '❓ Question'; ?></span>
                <?php if ( $is_solved ) : ?>
                    <span style="padding:3px 10px; border-radius:7px; background:rgba(16,185,129,0.14); color:#10b981; font-size:11px; font-weight:800;">✓ Solved</span>
                <?php endif; ?>
            </div>
        </div>

        <div id="hs-qa-toast" style="display:none; padding:12px 16px; border-radius:10px; margin-bottom:16px; font-size:13px; font-weight:700;"></div>

        <div class="hs-portal-split">
            <div style="min-width:0;">
                <article class="hs-surface-card" style="padding:clamp(18px, 3vw, 26px); margin-bottom:22px; <?php echo $is_solved ? 'border-color:rgba(16,185,129,0.5);' : ''; ?>">
                    <div style="display:flex; gap:16px; align-items:flex-start; flex-wrap:wrap;">
                        <div class="hs-surface-sub" style="display:flex; flex-direction:column; align-items:center; gap:5px; padding:10px; min-width:54px;">
                            <button type="button" onclick="hsQaVote('question', <?php echo $qid; ?>, 'up', this)" style="background:none; border:none; color:var(--hs-platform-community); font-size:16px; cursor:pointer; padding:4px 8px;" title="Upvote">▲</button>
                            <strong id="hs-q-vote-count" class="hs-tabular" style="font-size:18px; color:var(--hs-text-main);"><?php echo esc_html( (string) $q_votes ); ?></strong>
                            <button type="button" onclick="hsQaVote('question', <?php echo $qid; ?>, 'down', this)" style="background:none; border:none; color:var(--hs-text-muted); font-size:16px; cursor:pointer; padding:4px 8px;" title="Downvote">▼</button>
                        </div>

                        <div style="flex:1; min-width:240px;">
                            <h1 class="hs-portal-title" style="margin:0 0 10px; font-size:clamp(1.35rem, 2.8vw, 1.85rem);">
                                <?php the_title(); ?>
                            </h1>

                            <div style="display:flex; align-items:center; gap:12px; flex-wrap:wrap; font-size:12px; color:var(--hs-text-muted); margin-bottom:16px; padding-bottom:12px; border-bottom:1px solid var(--hs-border-line);">
                                <a href="<?php echo esc_url( get_author_posts_url( $author_id ) ); ?>" style="display:inline-flex; align-items:center; gap:7px; color:var(--hs-text-main); text-decoration:none; font-weight:700;">
                                    <img src="<?php echo esc_url( get_avatar_url( $author_id, array( 'size' => 28 ) ) ); ?>" alt="<?php echo esc_attr( $author_name ); ?>" width="24" height="24" loading="lazy" decoding="async" style="width:24px; height:24px; border-radius:50%; object-fit:cover;" />
                                    <span><?php echo esc_html( $author_name ); ?></span>
                                </a>
                                <span>• <?php echo esc_html( human_time_diff( get_the_time( 'U' ), current_time( 'timestamp' ) ) ); ?> ago</span>
                                <span class="hs-tabular">• 👁 <?php echo number_format( $views_cnt ); ?> views</span>
                                <span class="hs-tabular">• 💬 <?php echo count( $comments ); ?> answers</span>
                            </div>

                            <div class="hs-article-body" style="font-size:15px; line-height:1.75; margin-bottom:18px;">
                                <?php the_content(); ?>
                            </div>

                            <?php
                            $q_topics = get_the_terms( $qid, 'hs_topic' );
                            $q_tags   = get_the_terms( $qid, 'post_tag' );
                            if ( ( ! empty( $q_topics ) && ! is_wp_error( $q_topics ) ) || ( ! empty( $q_tags ) && ! is_wp_error( $q_tags ) ) ) :
                            ?>
                            <div style="display:flex; gap:8px; flex-wrap:wrap; align-items:center; margin-bottom:16px;">
                                <?php if ( ! empty( $q_topics ) && ! is_wp_error( $q_topics ) ) : foreach ( $q_topics as $tp ) :
                                    $t_link = get_term_link( $tp );
                                    if ( ! is_wp_error( $t_link ) ) : ?>
                                    <a href="<?php echo esc_url( $t_link ); ?>" style="padding:3px 10px; border-radius:6px; background:var(--hs-platform-community-soft); color:var(--hs-platform-community); font-size:11.5px; font-weight:700; text-decoration:none;">
                                        # <?php echo esc_html( $tp->name ); ?>
                                    </a>
                                <?php endif; endforeach; endif; ?>
                                <?php if ( ! empty( $q_tags ) && ! is_wp_error( $q_tags ) ) : foreach ( $q_tags as $tg ) :
                                    $tg_link = get_term_link( $tg );
                                    if ( ! is_wp_error( $tg_link ) ) : ?>
                                    <a href="<?php echo esc_url( $tg_link ); ?>" style="padding:3px 9px; border-radius:6px; background:var(--hs-surface-sub, rgba(148,163,184,0.12)); color:var(--hs-text-muted); font-size:11.5px; font-weight:600; text-decoration:none;">
                                        🏷️ <?php echo esc_html( $tg->name ); ?>
                                    </a>
                                <?php endif; endforeach; endif; ?>
                            </div>
                            <?php endif; ?>

                            <div style="display:flex; gap:10px; flex-wrap:wrap; align-items:center;">
                                <button type="button" id="hs-follow-q-btn" onclick="hsFollowQuestion(<?php echo $qid; ?>)" class="hs-btn-ghost <?php echo $is_following ? 'is-following' : ''; ?>" style="min-height:36px; padding:6px 14px; font-size:12px; <?php echo $is_following ? 'background:var(--hs-platform-community);color:#FFFFFF;border-color:var(--hs-platform-community);' : 'color:var(--hs-platform-community);'; ?>">
                                    <?php echo $is_following ? '✓ Following Thread' : '🔔 Follow Thread'; ?> (<span id="hs-q-followers"><?php echo (int) $followers_cnt; ?></span>)
                                </button>
                                <button type="button" onclick="hsToggleReportModal(true)" class="hs-btn-ghost" style="min-height:36px; padding:6px 12px; font-size:12px; color:#e11d48; border-color:rgba(225,29,72,0.3);">
                                    🚩 Report
                                </button>
                            </div>
                        </div>
                    </div>
                </article>

                <section style="margin-bottom:24px;">
                    <h2 style="font-size:1.2rem; font-weight:800; color:var(--hs-text-main); margin:0 0 14px;">
                        💬 Community Answers &amp; Responses (<?php echo count( $comments ); ?>)
                    </h2>

                    <?php if ( empty( $comments ) ) : ?>
                        <div class="hs-surface-card" style="border-style:dashed; text-align:center; color:var(--hs-text-muted); padding:24px;">
                            No answers posted yet. Share your solution below and earn +10 XP (+25 XP if accepted)!
                        </div>
                    <?php else : ?>
                        <div style="display:flex; flex-direction:column; gap:14px;">
                            <?php foreach ( $comments as $c ) :
                                $cid     = (int) $c->comment_ID;
                                $c_uid   = (int) $c->user_id;
                                $c_votes = (int) get_comment_meta( $cid, '_hs_answer_votes', true );
                                $is_acc  = ( $cid === $accepted_id );
                            ?>
                                <article id="answer-<?php echo $cid; ?>" class="hs-surface-card" style="<?php echo $is_acc ? 'border-color:#10b981; border-left:4px solid #10b981;' : ''; ?>">
                                    <?php if ( $is_acc ) : ?>
                                        <div style="display:inline-block; background:rgba(16,185,129,0.14); color:#10b981; border:1px solid rgba(16,185,129,0.4); font-size:11px; font-weight:800; padding:3px 10px; border-radius:6px; margin-bottom:10px;">
                                            ✓ ACCEPTED SOLUTION
                                        </div>
                                    <?php endif; ?>

                                    <div style="display:flex; gap:14px; align-items:flex-start; flex-wrap:wrap;">
                                        <div class="hs-surface-sub" style="display:flex; flex-direction:column; align-items:center; gap:4px; padding:8px; min-width:46px;">
                                            <button type="button" onclick="hsQaVote('comment', <?php echo $cid; ?>, 'up', this)" style="background:none; border:none; color:var(--hs-platform-community); cursor:pointer; font-size:14px;">▲</button>
                                            <strong id="hs-ans-vote-<?php echo $cid; ?>" class="hs-tabular" style="font-size:15px; color:var(--hs-text-main);"><?php echo (int) $c_votes; ?></strong>
                                            <button type="button" onclick="hsQaVote('comment', <?php echo $cid; ?>, 'down', this)" style="background:none; border:none; color:var(--hs-text-muted); cursor:pointer; font-size:14px;">▼</button>
                                        </div>

                                        <div style="flex:1; min-width:220px;">
                                            <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; margin-bottom:8px;">
                                                <div style="display:flex; align-items:center; gap:8px; font-size:12px;">
                                                    <img src="<?php echo esc_url( get_avatar_url( $c_uid > 0 ? $c_uid : $c->comment_author_email, array( 'size' => 28 ) ) ); ?>" alt="" width="24" height="24" loading="lazy" decoding="async" style="width:24px; height:24px; border-radius:50%;" />
                                                    <strong style="color:var(--hs-text-main);"><?php echo esc_html( $c->comment_author ); ?></strong>
                                                    <span style="color:var(--hs-text-muted);">• <?php echo esc_html( human_time_diff( strtotime( $c->comment_date_gmt ), time() ) ); ?> ago</span>
                                                </div>

                                                <?php if ( $can_accept && ! $is_acc ) : ?>
                                                    <button type="button" onclick="hsAcceptSolution(<?php echo $qid; ?>, <?php echo $cid; ?>)" style="padding:5px 12px; border-radius:7px; border:1px solid #10b981; background:rgba(16,185,129,0.12); color:#10b981; font-size:11px; font-weight:800; cursor:pointer;">
                                                        ✓ Mark as Accepted Solution
                                                    </button>
                                                <?php endif; ?>
                                            </div>

                                            <div class="hs-article-body" style="font-size:14.5px; line-height:1.7;">
                                                <?php echo wpautop( wp_kses_post( $c->comment_content ) ); ?>
                                            </div>
                                        </div>
                                    </div>
                                </article>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </section>

                <section class="hs-surface-card" style="padding:22px; margin-bottom:24px;">
                    <h3 style="font-size:1.1rem; font-weight:800; color:var(--hs-text-main); margin:0 0 12px;">✍️ Your Answer / Contribution</h3>
                    <?php if ( $is_logged_in ) : ?>
                        <form onsubmit="hsSubmitAnswer(event, <?php echo $qid; ?>)">
                            <textarea id="hs-answer-input" rows="5" required placeholder="Write a clear technical explanation, steps, or code snippet..." style="width:100%; box-sizing:border-box; background:var(--hs-bg-elevated); border:1px solid var(--hs-border-line); border-radius:10px; padding:12px 14px; color:var(--hs-text-main); font-size:14px; margin-bottom:12px;"></textarea>
                            <button type="submit" id="hs-answer-submit-btn" class="hs-btn-pillar hs-btn-pillar--community">
                                🚀 Submit Answer (+10 XP)
                            </button>
                        </form>
                    <?php else : ?>
                        <p style="color:var(--hs-text-muted); font-size:13px; margin:0 0 14px;">Sign in to post an answer, vote, or earn contributor reputation points.</p>
                        <a href="<?php echo esc_url( wp_login_url( get_permalink( $qid ) ) ); ?>" class="hs-btn-pillar hs-btn-pillar--community">🔑 Sign In to Answer</a>
                    <?php endif; ?>
                </section>

                <?php if ( class_exists( '\HackersShikkhok\Theme\Modules\Monetization\AdSenseAutomationEngine' ) ) : ?>
                    <?php \HackersShikkhok\Theme\Modules\Monetization\AdSenseAutomationEngine::render_ad_slot_guarded( 'single_article_bottom' ); ?>
                <?php endif; ?>
            </div>

            <?php get_sidebar(); ?>
        </div>

    </div>
</main>

<!-- Report Modal -->
<div id="hs-qa-report-modal" style="display:none; position:fixed; inset:0; background:rgba(8,13,23,0.75); backdrop-filter:blur(6px); z-index:9999; align-items:center; justify-content:center; padding:16px;">
    <div class="hs-surface-card" style="border-color:rgba(225,29,72,0.45); border-radius:14px; padding:22px; width:min(94vw, 440px);">
        <h3 style="margin:0 0 10px; font-size:16px; color:var(--hs-text-main);">🚩 Report Topic</h3>
        <select id="hs-qa-report-reason" style="width:100%; background:var(--hs-bg-elevated); border:1px solid var(--hs-border-line); color:var(--hs-text-main); padding:9px; border-radius:8px; margin-bottom:10px;">
            <option value="Spam or Promotion">Spam or Promotion</option>
            <option value="Abusive or Unsafe Content">Abusive or Unsafe Content</option>
            <option value="Duplicate Question">Duplicate Question</option>
            <option value="Misleading Technical Info">Misleading Technical Info</option>
        </select>
        <textarea id="hs-qa-report-details" rows="3" placeholder="Additional details..." style="width:100%; box-sizing:border-box; background:var(--hs-bg-elevated); border:1px solid var(--hs-border-line); color:var(--hs-text-main); padding:9px; border-radius:8px; margin-bottom:12px;"></textarea>
        <div style="display:flex; justify-content:flex-end; gap:8px;">
            <button type="button" onclick="hsToggleReportModal(false)" class="hs-btn-ghost" style="min-height:36px; padding:6px 14px;">Cancel</button>
            <button type="button" onclick="hsSubmitTopicReport(<?php echo $qid; ?>)" style="padding:7px 14px; background:#e11d48; border:none; color:#fff; font-weight:700; border-radius:8px; cursor:pointer;">Submit Report</button>
        </div>
    </div>
</div>

<script>
var hsQaNonce = '<?php echo esc_js( $rest_nonce ); ?>';

function hsShowQaToast(msg, isErr) {
    var box = document.getElementById('hs-qa-toast');
    if (!box) return;
    box.style.display = 'block';
    box.style.background = isErr ? 'rgba(225,29,72,0.12)' : 'var(--hs-platform-tools-soft)';
    box.style.border = '1px solid ' + (isErr ? '#e11d48' : 'var(--hs-platform-tools)');
    box.style.color = isErr ? '#e11d48' : 'var(--hs-platform-tools)';
    box.textContent = msg;
}

function hsQaVote(type, targetId, dir) {
    fetch('/wp-json/hackersshikkhok/v1/forum/vote', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': hsQaNonce },
        body: JSON.stringify({ target_type: type, target_id: targetId, direction: dir })
    })
    .then(function(r) { return r.json(); })
    .then(function(res) {
        if (res && res.success) {
            var el = document.getElementById(type === 'question' ? 'hs-q-vote-count' : ('hs-ans-vote-' + targetId));
            if (el) el.textContent = res.votes;
        } else {
            hsShowQaToast((res && res.message) ? res.message : 'Please sign in to vote.', true);
        }
    })
    .catch(function() { hsShowQaToast('Sign in required to vote.', true); });
}

function hsAcceptSolution(qid, cid) {
    fetch('/wp-json/hackersshikkhok/v1/forum/accept-solution', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': hsQaNonce },
        body: JSON.stringify({ question_id: qid, comment_id: cid })
    })
    .then(function(r) { return r.json(); })
    .then(function(res) {
        if (res && res.success) {
            hsShowQaToast(res.message, false);
            setTimeout(function() { window.location.reload(); }, 900);
        } else {
            hsShowQaToast((res && res.message) ? res.message : 'Could not accept solution.', true);
        }
    });
}

function hsFollowQuestion(qid) {
    fetch('/wp-json/hackersshikkhok/v1/forum/follow-question', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': hsQaNonce },
        body: JSON.stringify({ question_id: qid })
    })
    .then(function(r) { return r.json(); })
    .then(function(res) {
        if (res && res.success) {
            var btn = document.getElementById('hs-follow-q-btn');
            if (btn) {
                btn.style.background = res.following ? 'var(--hs-platform-community)' : '';
                btn.style.color = res.following ? '#FFFFFF' : 'var(--hs-platform-community)';
                btn.innerHTML = (res.following ? '✓ Following Thread' : '🔔 Follow Thread') + ' (<span id="hs-q-followers">' + res.followers + '</span>)';
            }
            hsShowQaToast(res.message, false);
        } else {
            hsShowQaToast('Sign in required to follow threads.', true);
        }
    });
}

function hsSubmitAnswer(e, qid) {
    e.preventDefault();
    var txt = document.getElementById('hs-answer-input');
    var btn = document.getElementById('hs-answer-submit-btn');
    if (!txt || !txt.value.trim()) return;
    btn.disabled = true;
    btn.textContent = 'Posting...';

    fetch('/wp-json/hackersshikkhok/v1/forum/answer', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': hsQaNonce },
        body: JSON.stringify({ question_id: qid, content: txt.value.trim() })
    })
    .then(function(r) { return r.json(); })
    .then(function(res) {
        btn.disabled = false;
        btn.textContent = '🚀 Submit Answer (+10 XP)';
        if (res && res.success) {
            hsShowQaToast(res.message, false);
            setTimeout(function() { window.location.reload(); }, 800);
        } else {
            hsShowQaToast((res && res.message) ? res.message : 'Unable to post answer.', true);
        }
    })
    .catch(function() {
        btn.disabled = false;
        btn.textContent = '🚀 Submit Answer (+10 XP)';
        hsShowQaToast('Network error submitting answer.', true);
    });
}

function hsToggleReportModal(show) {
    var m = document.getElementById('hs-qa-report-modal');
    if (m) m.style.display = show ? 'flex' : 'none';
}

function hsSubmitTopicReport(qid) {
    var reason = document.getElementById('hs-qa-report-reason').value;
    var details = document.getElementById('hs-qa-report-details').value;
    fetch('/wp-json/hackersshikkhok/v1/forum/report', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': hsQaNonce },
        body: JSON.stringify({ question_id: qid, reason: reason, details: details })
    })
    .then(function(r) { return r.json(); })
    .then(function(res) {
        hsToggleReportModal(false);
        hsShowQaToast((res && res.message) ? res.message : 'Report submitted.', !(res && res.success));
    });
}
</script>

<?php
endwhile;
get_footer();
