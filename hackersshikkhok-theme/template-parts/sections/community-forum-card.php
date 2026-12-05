<?php
/**
 * Modular Community Q&A Forum Showcase Card Section
 * Clean header with Visit Forum & Ask Question CTA + sleek status-coded Q&A cards.
 *
 * @var array<string,mixed> $args
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

$qa_questions = is_array( $args['qa_questions'] ?? null ) ? $args['qa_questions'] : array();
?>
<section id="hs-community-forum-sec" class="hs-hub-section hs-sec-community_forum" aria-label="Community Q&amp;A Forum">
    <div class="hs-sec-shell hs-sec-shell--community">
        <?php
        if ( function_exists( 'hs_render_section_header' ) ) {
            hs_render_section_header( 'Community Q&A Forum', '', '', '', 'community', '💬' );
        }
        ?>

        <?php if ( ! empty( $qa_questions ) ) : ?>
            <div class="hs-3col-grid hs-qa-cards-grid">
                <?php foreach ( $qa_questions as $q ) :
                    $q_id     = (int) $q->ID;
                    $q_votes  = (int) get_post_meta( $q_id, '_hs_question_votes', true ) ?: 1;
                    $q_ans    = (int) get_comments_number( $q_id );
                    $q_solved = (bool) get_post_meta( $q_id, '_hs_question_solved', true );
                    $q_auth   = get_userdata( (int) $q->post_author );
                    $q_url    = (string) get_permalink( $q_id );
                ?>
                    <article class="hs-hub-card hs-qa-card" data-pillar="community">
                        <div>
                            <div class="hs-qa-card__meta">
                                <span class="hs-qa-status <?php echo $q_solved ? 'is-solved' : 'is-open'; ?>">
                                    <?php echo $q_solved ? '✓ Solved' : '● Open'; ?>
                                </span>
                                <span class="hs-qa-counts hs-tabular">
                                    ▲ <?php echo (int) $q_votes; ?> · 💬 <?php echo (int) $q_ans; ?>
                                </span>
                            </div>
                            <h3 class="hs-card-title">
                                <a href="<?php echo esc_url( $q_url ); ?>" style="color:inherit;text-decoration:none;">
                                    <?php echo esc_html( get_the_title( $q_id ) ); ?>
                                </a>
                            </h3>
                        </div>
                        <div class="hs-card__foot">
                            <span><?php echo esc_html( $q_auth ? $q_auth->display_name : 'Member' ); ?></span>
                            <a href="<?php echo esc_url( $q_url ); ?>" class="hs-card__cta" aria-label="Answer question: <?php echo esc_attr( get_the_title( $q_id ) ); ?>" style="color:var(--hs-platform-community);">Answer &rarr;</a>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
            <div class="hs-sec-footer-cta hs-sec-footer-cta--pair">
                <a href="<?php echo esc_url( home_url( '/forum/?action=ask' ) ); ?>" class="hs-sec-footer-btn hs-sec-footer-btn--community">
                    Ask a Question &rarr;
                </a>
                <a href="<?php echo esc_url( home_url( '/forum/' ) ); ?>" class="hs-sec-footer-btn hs-sec-footer-btn--outline">
                    Visit Forum &rarr;
                </a>
            </div>
        <?php else : ?>
            <div class="hs-hub-card hs-qa-empty-banner">
                <div>
                    <div style="font-size:14.5px;font-weight:800;color:var(--hs-text-main);margin-bottom:3px;">Have a Technical Question?</div>
                    <span style="font-size:12.5px;color:var(--hs-text-muted);">Ask on our Community Q&amp;A Forum on coding, Linux, or defensive security.</span>
                </div>
                <div class="hs-sec-footer-cta hs-sec-footer-cta--pair" style="margin-top:0;">
                    <a href="<?php echo esc_url( home_url( '/forum/?action=ask' ) ); ?>" class="hs-sec-footer-btn hs-sec-footer-btn--community">Ask a Question &rarr;</a>
                    <a href="<?php echo esc_url( home_url( '/forum/' ) ); ?>" class="hs-sec-footer-btn hs-sec-footer-btn--outline">Visit Forum &rarr;</a>
                </div>
            </div>
        <?php endif; ?>
    </div>
</section>
