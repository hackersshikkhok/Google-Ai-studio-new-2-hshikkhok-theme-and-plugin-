<?php
/**
 * Master Discussion & Threaded Comments Template - HackersShikkhok
 * Responsive 2-Col Desktop / Stacked 44px+ Mobile Inputs & Bounded Nested Indentation
 */

declare(strict_types=1);

if ( post_password_required() ) {
    return;
}

$comm_count = (int) get_comments_number();
?>

<section id="comments" class="hs-comments-area">

    <div class="hs-comments-head">
        <div class="hs-comments-head-title">
            <span class="hs-comments-head-icon" aria-hidden="true">💬</span>
            <h2>Discussion &amp; Reader Feedback</h2>
            <span class="hs-comments-count hs-tabular"><?php echo esc_html( number_format( $comm_count ) ); ?></span>
        </div>
        <div class="hs-comments-note">Community Guidelines Apply</div>
    </div>

    <!-- 1. Responsive Comment Form -->
    <?php if ( comments_open() ) : ?>
        <div class="hs-comment-form-box">
            <?php
            $commenter = wp_get_current_commenter();

            add_action( 'comment_form_before_fields', static function (): void {
                echo '<div class="hs-comment-fields-grid">';
            } );
            add_action( 'comment_form_after_fields', static function (): void {
                echo '</div>';
            } );

            comment_form( array(
                'title_reply'          => is_user_logged_in() ? 'Leave a Comment' : 'Join the Discussion',
                'title_reply_to'       => 'Reply to %s',
                'cancel_reply_link'    => 'Cancel Reply ✕',
                'title_reply_before'   => '<h3 class="hs-comment-reply-heading">',
                'title_reply_after'    => '</h3>',
                'comment_notes_before' => '<p class="hs-comment-form-hint">Tip: Wrap code in backticks (<code>`code`</code>) for clean technical formatting.</p>',
                'comment_field'        => '<div class="hs-comment-field-wrap">
                    <label for="comment" class="hs-comment-label">Your Technical Comment / Question</label>
                    <textarea id="comment" name="comment" class="hs-comment-textarea" cols="45" rows="4" required placeholder="Share your insight, question, or verified solution..."></textarea>
                </div>',
                'fields'               => array(
                    'author' => '<div class="hs-comment-field-wrap">
                        <label for="author" class="hs-comment-label">Display Name *</label>
                        <input id="author" name="author" class="hs-comment-input" type="text" value="' . esc_attr( $commenter['comment_author'] ) . '" required placeholder="Your name or handle" />
                    </div>',
                    'email'  => '<div class="hs-comment-field-wrap">
                        <label for="email" class="hs-comment-label">Email Address * <span>(kept private)</span></label>
                        <input id="email" name="email" class="hs-comment-input" type="email" value="' . esc_attr( $commenter['comment_author_email'] ) . '" required placeholder="you@domain.com" />
                    </div>',
                ),
                'class_submit'         => 'hs-comment-submit-btn hs-btn-pillar',
                'submit_button'        => '<button type="submit" id="%2$s" class="%3$s">%4$s ➔</button>',
                'label_submit'         => 'Post Comment',
            ) );
            ?>
        </div>
    <?php else : ?>
        <p class="hs-comments-closed">
            🔒 Comments on this publication are currently closed.
        </p>
    <?php endif; ?>

    <!-- 2. Threaded Comments List -->
    <?php if ( have_comments() ) : ?>
        <div class="hs-comments-list">
            <?php
            wp_list_comments( array(
                'style'       => 'div',
                'short_ping'  => true,
                'avatar_size' => 40,
                'callback'    => static function ( $comment, $args, $depth ): void {
                    $tag          = ( 'div' === $args['style'] ) ? 'div' : 'li';
                    $author_name  = get_comment_author( $comment );
                    $comment_date = get_comment_date( 'M d, Y · H:i', $comment );
                    $depth_idx    = max( 0, (int) $depth - 1 );
                    $nested_class = $depth_idx > 0 ? 'hs-comment-row is-nested' : 'hs-comment-row';
                    ?>
                    <<?php echo $tag; ?> id="comment-<?php comment_ID(); ?>" <?php comment_class( $nested_class, $comment ); ?> style="--hs-depth:<?php echo (int) $depth_idx; ?>;">
                        <div class="hs-comment-meta-bar">
                            <div class="hs-comment-author-wrap">
                                <?php echo get_avatar( $comment, 38, '', $author_name, array( 'class' => 'hs-comment-avatar' ) ); ?>
                                <div class="hs-comment-author-info">
                                    <div class="hs-comment-author-name"><?php echo esc_html( $author_name ); ?></div>
                                    <div class="hs-comment-date hs-tabular"><?php echo esc_html( $comment_date ); ?></div>
                                </div>
                            </div>

                            <div class="hs-comment-reply-wrap">
                                <?php
                                comment_reply_link( array_merge( $args, array(
                                    'depth'      => $depth,
                                    'max_depth'  => $args['max_depth'],
                                    'reply_text' => '↩ Reply',
                                ) ) );
                                ?>
                            </div>
                        </div>

                        <div class="hs-comment-text">
                            <?php if ( '0' === (string) $comment->comment_approved ) : ?>
                                <p class="hs-comment-moderation-note">Your technical comment is awaiting operative moderation.</p>
                            <?php endif; ?>
                            <?php comment_text(); ?>
                        </div>
                    </<?php echo $tag; ?>>
                    <?php
                },
            ) );
            ?>
        </div>

        <?php the_comments_navigation( array(
            'prev_text' => '← Older Comments',
            'next_text' => 'Newer Comments →',
        ) ); ?>

    <?php else : ?>
        <?php if ( comments_open() ) : ?>
            <div class="hs-comment-empty">
                Be the first to share an analysis or question on this topic!
            </div>
        <?php endif; ?>
    <?php endif; ?>

</section>
