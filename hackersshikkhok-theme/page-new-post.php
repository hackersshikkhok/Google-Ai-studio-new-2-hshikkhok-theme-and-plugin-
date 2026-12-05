<?php
/**
 * Template Name: WordPress Admin Classic Editor - Add New Post
 * Description: Production Content Editor wired to WordPress REST API & Media Library
 * Package: HackersShikkhok Theme
 * Brand: HackersShikkhok (https://hackersshikkhok.com)
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

get_header();

$current_user_id = get_current_user_id();
$is_logged_in    = is_user_logged_in();
$rest_nonce      = wp_create_nonce( 'wp_rest' );
$edit_post_id    = isset( $_GET['edit'] ) ? (int) $_GET['edit'] : 0;
$editing_post    = null;

if ( $edit_post_id > 0 && $is_logged_in ) {
    $candidate = get_post( $edit_post_id );
    if ( $candidate && ( (int) $candidate->post_author === $current_user_id || current_user_can( 'edit_others_posts' ) ) ) {
        $editing_post = $candidate;
    } else {
        $edit_post_id = 0;
    }
}

$init_title   = $editing_post ? $editing_post->post_title : '';
$init_slug    = $editing_post ? $editing_post->post_name : '';
$init_content = $editing_post ? $editing_post->post_content : '';
$init_excerpt = $editing_post ? $editing_post->post_excerpt : '';
$init_type    = $editing_post ? $editing_post->post_type : 'tutorials';
$init_status  = $editing_post ? $editing_post->post_status : 'draft';
$init_format  = $editing_post ? ( (string) get_post_meta( $edit_post_id, '_hs_post_format', true ) ?: 'standard' ) : 'standard';
$init_kw      = $editing_post ? (string) get_post_meta( $edit_post_id, '_hs_focus_keyword', true ) : '';
$init_thumb_id = $editing_post ? (int) get_post_thumbnail_id( $edit_post_id ) : 0;
$init_thumb_url = $init_thumb_id > 0 ? (string) wp_get_attachment_url( $init_thumb_id ) : '';
$init_cat_ids = $editing_post ? wp_get_post_categories( $edit_post_id ) : array();
$init_tags    = $editing_post ? wp_get_post_tags( $edit_post_id, array( 'fields' => 'names' ) ) : array();

$wp_categories = get_categories( array( 'hide_empty' => false, 'orderby' => 'name', 'order' => 'ASC' ) );
$fallback_cats = array(
    array( 'id' => 'cybersecurity', 'name' => 'Cyber Security & Ethical Hacking' ),
    array( 'id' => 'web-dev',       'name' => 'Full-Stack Web Development' ),
    array( 'id' => 'programming',   'name' => 'Programming & Scripts' ),
    array( 'id' => 'ai-ml',         'name' => 'AI & Machine Learning' ),
    array( 'id' => 'device-reviews','name' => 'Gadget & Hardware Reviews' ),
    array( 'id' => 'tech-news',     'name' => 'Global Technology News' ),
);
?>

<style>
.hs-editor-grid {
    display: grid;
    grid-template-columns: 1fr 340px;
    gap: 24px;
    align-items: start;
}
.hs-editor-meta-2col {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 14px;
    font-size: 12px;
}
.hs-mce-btn {
    background: var(--hs-bg-elevated);
    border: 1px solid var(--hs-border-line);
    color: var(--hs-text-main);
    font-size: 12px;
    padding: 5px 9px;
    border-radius: 5px;
    cursor: pointer;
}
.hs-mce-btn:hover {
    border-color: var(--hs-accent-primary);
    color: var(--hs-accent-primary);
}
.hs-publish-btn {
    background: var(--hs-accent-primary);
    color: #FFFFFF;
    border: none;
    font-weight: 800;
    font-size: 13px;
    padding: 9px 18px;
    border-radius: 6px;
    cursor: pointer;
}
.hs-publish-btn:hover {
    filter: brightness(1.08);
}
@media (max-width: 900px) {
    .hs-editor-grid {
        grid-template-columns: 1fr;
    }
    .hs-editor-meta-2col {
        grid-template-columns: 1fr;
    }
}
</style>

<div class="hs-wp-classic-editor-wrapper" style="background:var(--hs-bg); color:var(--hs-text-main); min-height:100vh; padding:24px 16px 90px;">
    <div style="max-width:1380px; margin:0 auto;">

        <!-- Header Strip -->
        <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px; margin-bottom:16px; border-bottom:1px solid var(--hs-border-line); padding-bottom:12px;">
            <div style="display:flex; align-items:center; gap:12px; flex-wrap:wrap;">
                <h1 style="font-size:22px; font-weight:800; color:var(--hs-text-main); margin:0; display:flex; align-items:center; gap:8px;">
                    <span style="color:var(--hs-accent-primary);">✍️</span> <?php echo $edit_post_id > 0 ? 'Edit Article' : 'Add New Post'; ?>
                </h1>
                <span style="font-size:11px; background:var(--hs-platform-tools-soft); color:var(--hs-platform-tools); border:1px solid var(--hs-border-line); padding:2px 8px; border-radius:4px; font-family:var(--font-mono);">
                    Creator Studio Editor
                </span>
            </div>
            <div style="display:flex; align-items:center; gap:10px; flex-wrap:wrap;">
                <a href="<?php echo esc_url( home_url( '/dashboard/?tab=posts' ) ); ?>" style="font-size:12px; color:var(--hs-text-main); text-decoration:none; padding:6px 12px; background:var(--hs-card-bg); border-radius:6px; border:1px solid var(--hs-border-line);">
                    ← Return to Dashboard
                </a>
                <span style="font-size:12px; color:var(--hs-accent-emerald); font-weight:700;">
                    Reward: +5.00 BDT &amp; +100 XP
                </span>
            </div>
        </div>

        <?php if ( ! $is_logged_in ) : ?>
            <div style="background:var(--hs-card-bg); border:1px solid var(--hs-accent-amber); border-radius:12px; padding:18px 20px; margin-bottom:20px; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px; box-shadow:var(--hs-shadow-card);">
                <div>
                    <strong style="color:var(--hs-accent-amber); font-size:14px;">Sign in required to publish</strong>
                    <p style="color:var(--hs-text-muted); font-size:13px; margin:4px 0 0;">Please sign in or register an account to save drafts, upload images, and earn publishing rewards.</p>
                </div>
                <a href="<?php echo esc_url( wp_login_url( home_url( '/new-post/' ) ) ); ?>" style="padding:9px 18px; background:var(--hs-accent-primary); color:#FFFFFF; font-weight:800; border-radius:8px; text-decoration:none; font-size:13px;">Sign In to Write ➔</a>
            </div>
        <?php endif; ?>

        <!-- Alert Notice Box -->
        <div id="hs-editor-alert" style="display:none; padding:12px 16px; border-radius:8px; margin-bottom:18px; font-size:13px; font-weight:600;"></div>

        <!-- Two Column Post Screen -->
        <div class="hs-editor-grid">

            <!-- LEFT MAIN COLUMN -->
            <div class="hs-editor-main-col" style="display:flex; flex-direction:column; gap:20px; min-width:0;">

                <!-- Post Title Input -->
                <div style="background:var(--hs-card-bg); border:1px solid var(--hs-border-line); border-radius:10px; padding:14px; box-shadow:var(--hs-shadow-card);">
                    <input type="text" id="hs-classic-title" value="<?php echo esc_attr( $init_title ); ?>" placeholder="Enter post title here..."
                           style="width:100%; box-sizing:border-box; background:var(--hs-bg); border:1px solid var(--hs-border-line); color:var(--hs-text-main); font-size:18px; font-weight:700; padding:12px 16px; border-radius:8px; outline:none;" />
                    <div style="font-size:11px; color:var(--hs-text-muted); margin-top:8px; font-family:var(--font-mono); display:flex; align-items:center; gap:6px; flex-wrap:wrap;">
                        <span>Slug:</span>
                        <span style="color:var(--hs-accent-primary);"><?php echo esc_url( home_url( '/' ) ); ?></span>
                        <input type="text" id="hs-classic-slug" value="<?php echo esc_attr( $init_slug ); ?>" placeholder="post-slug" style="background:var(--hs-bg); border:1px solid var(--hs-border-line); color:var(--hs-accent-primary); font-size:11px; padding:3px 8px; border-radius:4px; min-width:160px;" />
                    </div>
                </div>

                <!-- Add Media & Editor Controls -->
                <div style="background:var(--hs-card-bg); border:1px solid var(--hs-border-line); border-radius:10px; overflow:hidden; box-shadow:var(--hs-shadow-card);">

                    <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:8px; padding:10px 14px; background:var(--hs-bg-elevated); border-bottom:1px solid var(--hs-border-line);">
                        <div style="display:flex; align-items:center; gap:8px;">
                            <input type="file" id="hs-inline-media-file" accept="image/*" style="display:none;" />
                            <button type="button" id="hs-btn-add-media" style="background:var(--hs-card-bg); border:1px solid var(--hs-border-line); color:var(--hs-text-main); font-size:12px; font-weight:700; padding:6px 14px; border-radius:6px; display:inline-flex; align-items:center; gap:6px; cursor:pointer;">
                                <span>📷</span>
                                <span id="hs-media-btn-label">Add Media</span>
                            </button>
                        </div>
                        <div style="display:flex; gap:4px;">
                            <button type="button" class="hs-editor-mode-tab active" data-mode="visual" style="background:var(--hs-card-bg); border:1px solid var(--hs-accent-primary); color:var(--hs-accent-primary); font-size:12px; font-weight:700; padding:6px 14px; border-radius:6px; cursor:pointer;">
                                Visual
                            </button>
                            <button type="button" class="hs-editor-mode-tab" data-mode="text" style="background:var(--hs-bg-elevated); border:1px solid var(--hs-border-line); color:var(--hs-text-muted); font-size:12px; font-weight:700; padding:6px 14px; border-radius:6px; cursor:pointer;">
                                Text (HTML)
                            </button>
                        </div>
                    </div>

                    <!-- Formatting Toolbar Row 1 -->
                    <div style="display:flex; flex-wrap:wrap; gap:4px; padding:8px 12px; background:var(--hs-bg); border-bottom:1px solid var(--hs-border-line);">
                        <button type="button" class="hs-mce-btn" data-cmd="bold" title="Bold"><b>B</b></button>
                        <button type="button" class="hs-mce-btn" data-cmd="italic" title="Italic"><i>I</i></button>
                        <button type="button" class="hs-mce-btn" data-cmd="underline" title="Underline"><u>U</u></button>
                        <button type="button" class="hs-mce-btn" data-cmd="strikeThrough" title="Strikethrough"><s>S</s></button>
                        <button type="button" class="hs-mce-btn" data-cmd="insertUnorderedList" title="Bulleted list">• List</button>
                        <button type="button" class="hs-mce-btn" data-cmd="insertOrderedList" title="Numbered list">1. List</button>
                        <button type="button" class="hs-mce-btn" data-cmd="formatBlock" data-val="blockquote" title="Blockquote">❝ Quote</button>
                        <button type="button" class="hs-mce-btn" data-cmd="justifyLeft" title="Align left">Left</button>
                        <button type="button" class="hs-mce-btn" data-cmd="justifyCenter" title="Align center">Center</button>
                        <button type="button" class="hs-mce-btn" id="hs-cmd-link" title="Insert link">🔗 Link</button>
                        <button type="button" class="hs-mce-btn" data-cmd="unlink" title="Remove link">Unlink</button>
                        <button type="button" class="hs-mce-btn" id="hs-cmd-code" title="Insert Code Block">&lt;/&gt; Code</button>
                        <select id="hs-format-dropdown" style="background:var(--hs-card-bg); border:1px solid var(--hs-border-line); color:var(--hs-text-main); font-size:11px; padding:4px 8px; border-radius:4px;">
                            <option value="p">Paragraph</option>
                            <option value="h2">Heading 2</option>
                            <option value="h3">Heading 3</option>
                            <option value="h4">Heading 4</option>
                            <option value="pre">Preformatted Code</option>
                        </select>
                        <button type="button" class="hs-mce-btn" data-cmd="undo" title="Undo">↩</button>
                        <button type="button" class="hs-mce-btn" data-cmd="redo" title="Redo">↪</button>
                    </div>

                    <!-- Editable Visual Area -->
                    <div id="hs-visual-canvas" contenteditable="true"
                         style="min-height:360px; padding:18px; background:var(--hs-card-bg); color:var(--hs-text-main); font-size:14px; line-height:1.75; outline:none; border:none; overflow-y:auto;">
                        <?php echo $init_content ? wp_kses_post( $init_content ) : '<p>Start writing your technical tutorial, cybersecurity research, or engineering documentation...</p>'; ?>
                    </div>

                    <!-- Raw Text / HTML Canvas (Intentionally dark terminal surface) -->
                    <textarea id="hs-raw-canvas" style="display:none; width:100%; box-sizing:border-box; min-height:360px; padding:18px; background:var(--hs-surface-code); color:var(--hs-code-ink); font-family:var(--font-mono); font-size:13px; line-height:1.6; border:none; outline:none; resize:vertical;"></textarea>

                    <!-- Status Bar -->
                    <div style="display:flex; justify-content:space-between; align-items:center; padding:8px 14px; background:var(--hs-bg-elevated); border-top:1px solid var(--hs-border-line); font-size:11px; color:var(--hs-text-muted); font-family:var(--font-mono);">
                        <span id="hs-word-count">Word count: 0</span>
                        <span>Autosave ready</span>
                    </div>
                </div>

                <!-- Excerpt Meta Box -->
                <div style="background:var(--hs-card-bg); border:1px solid var(--hs-border-line); border-radius:10px; padding:16px; box-shadow:var(--hs-shadow-card);">
                    <h3 style="font-size:13px; font-weight:700; color:var(--hs-text-main); margin:0 0 8px; text-transform:uppercase; letter-spacing:0.5px;">
                        Post Excerpt
                    </h3>
                    <textarea id="hs-classic-excerpt" rows="3" placeholder="Write a short summary (1-2 sentences) of this article for search snippets and feeds..."
                              style="width:100%; box-sizing:border-box; background:var(--hs-bg); border:1px solid var(--hs-border-line); color:var(--hs-text-main); padding:10px; border-radius:6px; font-size:13px;"><?php echo esc_textarea( $init_excerpt ); ?></textarea>
                </div>

                <!-- SEO & Post Type Meta Box -->
                <div style="background:var(--hs-card-bg); border:1px solid var(--hs-border-line); border-radius:10px; padding:16px; box-shadow:var(--hs-shadow-card);">
                    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px;">
                        <h3 style="font-size:13px; font-weight:700; color:var(--hs-platform-tools); margin:0; text-transform:uppercase;">
                            🛡️ SEO &amp; Classification
                        </h3>
                    </div>
                    <div class="hs-editor-meta-2col">
                        <div>
                            <label style="display:block; color:var(--hs-text-muted); margin-bottom:4px; font-weight:600;">Focus Keyword:</label>
                            <input type="text" id="hs-meta-keyword" value="<?php echo esc_attr( $init_kw ); ?>" placeholder="e.g. linux hardening, owasp" style="width:100%; box-sizing:border-box; background:var(--hs-bg); border:1px solid var(--hs-border-line); color:var(--hs-text-main); padding:8px 10px; border-radius:6px;" />
                        </div>
                        <div>
                            <label style="display:block; color:var(--hs-text-muted); margin-bottom:4px; font-weight:600;">Post Type:</label>
                            <select id="hs-meta-type" style="width:100%; box-sizing:border-box; background:var(--hs-bg); border:1px solid var(--hs-border-line); color:var(--hs-text-main); padding:8px 10px; border-radius:6px;">
                                <option value="tutorials" <?php selected( $init_type, 'tutorials' ); ?>>Cyber Security Tutorial</option>
                                <option value="post" <?php selected( $init_type, 'post' ); ?>>Standard Article</option>
                                <option value="code" <?php selected( $init_type, 'code' ); ?>>Code Library &amp; Script</option>
                                <option value="cyber" <?php selected( $init_type, 'cyber' ); ?>>Cybersecurity Guide</option>
                                <option value="troubleshooting" <?php selected( $init_type, 'troubleshooting' ); ?>>Troubleshooting Fix</option>
                                <option value="projects" <?php selected( $init_type, 'projects' ); ?>>Project Build</option>
                                <option value="tools" <?php selected( $init_type, 'tools' ); ?>>Tool Entry</option>
                                <option value="device_review" <?php selected( $init_type, 'device_review' ); ?>>Device Review</option>
                                <option value="device_price" <?php selected( $init_type, 'device_price' ); ?>>Device Price</option>
                                <option value="tech_news" <?php selected( $init_type, 'tech_news' ); ?>>Tech News</option>
                            </select>
                        </div>
                    </div>
                </div>

            </div>

            <!-- RIGHT SIDEBAR -->
            <div class="hs-editor-sidebar-col" style="display:flex; flex-direction:column; gap:18px; min-width:0;">

                <!-- 1. PUBLISH META BOX -->
                <div style="background:var(--hs-card-bg); border:1px solid var(--hs-border-line); border-radius:10px; overflow:hidden; box-shadow:var(--hs-shadow-card);">
                    <div style="padding:10px 14px; background:var(--hs-bg-elevated); border-bottom:1px solid var(--hs-border-line); font-size:13px; font-weight:700; color:var(--hs-text-main);">
                        Publish
                    </div>
                    <div style="padding:14px; font-size:12px; color:var(--hs-text-muted); display:flex; flex-direction:column; gap:10px;">
                        <div style="display:flex; justify-content:space-between; gap:10px;">
                            <button type="button" id="hs-btn-save-draft" style="flex:1; background:var(--hs-bg); border:1px solid var(--hs-border-line); color:var(--hs-text-main); font-size:12px; font-weight:600; padding:8px; border-radius:6px; cursor:pointer;">
                                Save Draft
                            </button>
                            <button type="button" id="hs-btn-preview" style="flex:1; background:var(--hs-bg); border:1px solid var(--hs-border-line); color:var(--hs-accent-primary); font-size:12px; font-weight:600; padding:8px; border-radius:6px; cursor:pointer;">
                                Preview ↗
                            </button>
                        </div>
                        <div style="border-top:1px solid var(--hs-border-line); padding-top:10px; display:flex; flex-direction:column; gap:6px;">
                            <div>Status: <strong id="hs-status-label" style="color:var(--hs-accent-amber);"><?php echo esc_html( ucfirst( $init_status ) ); ?></strong></div>
                            <div>Visibility: <strong style="color:var(--hs-accent-emerald);">Public</strong></div>
                        </div>
                    </div>
                    <div style="padding:12px 14px; background:var(--hs-bg-elevated); border-top:1px solid var(--hs-border-line); display:flex; justify-content:space-between; align-items:center; gap:6px; flex-wrap:wrap;">
                        <button type="button" id="hs-btn-trash" style="background:none; border:none; color:var(--hs-accent-red); font-size:12px; cursor:pointer; padding:0;">Move to Trash</button>
                        <div style="display:flex; gap:6px; align-items:center;">
                            <button type="button" id="hs-btn-save-pending" style="background:var(--hs-bg); border:1px solid var(--hs-accent-amber); color:var(--hs-accent-amber); font-size:11.5px; font-weight:700; padding:7px 10px; border-radius:6px; cursor:pointer;">
                                Save Pending
                            </button>
                            <button type="button" id="hs-btn-publish" class="hs-publish-btn">
                                <?php echo $edit_post_id > 0 ? 'Update &amp; Publish' : 'Publish'; ?>
                            </button>
                        </div>
                    </div>
                </div>

                <!-- 2. FORMAT META BOX -->
                <div style="background:var(--hs-card-bg); border:1px solid var(--hs-border-line); border-radius:10px; overflow:hidden; box-shadow:var(--hs-shadow-card);">
                    <div style="padding:10px 14px; background:var(--hs-bg-elevated); border-bottom:1px solid var(--hs-border-line); font-size:13px; font-weight:700; color:var(--hs-text-main);">
                        Format
                    </div>
                    <div style="padding:14px; font-size:12px; display:flex; flex-direction:column; gap:8px; color:var(--hs-text-main);">
                        <label style="display:flex; align-items:center; gap:8px; cursor:pointer;">
                            <input type="radio" name="hs_format" value="standard" <?php checked( $init_format, 'standard' ); ?> /> Standard
                        </label>
                        <label style="display:flex; align-items:center; gap:8px; cursor:pointer;">
                            <input type="radio" name="hs_format" value="code" <?php checked( $init_format, 'code' ); ?> /> Code &amp; Script
                        </label>
                        <label style="display:flex; align-items:center; gap:8px; cursor:pointer;">
                            <input type="radio" name="hs_format" value="video" <?php checked( $init_format, 'video' ); ?> /> Video Walkthrough
                        </label>
                    </div>
                </div>

                <!-- 3. CATEGORIES META BOX -->
                <div style="background:var(--hs-card-bg); border:1px solid var(--hs-border-line); border-radius:10px; overflow:hidden; box-shadow:var(--hs-shadow-card);">
                    <div style="padding:10px 14px; background:var(--hs-bg-elevated); border-bottom:1px solid var(--hs-border-line); font-size:13px; font-weight:700; color:var(--hs-text-main);">
                        Categories
                    </div>
                    <div id="hs-categories-checklist" style="padding:14px; max-height:200px; overflow-y:auto; font-size:12px; display:flex; flex-direction:column; gap:8px; color:var(--hs-text-main);">
                        <?php if ( ! empty( $wp_categories ) ) : ?>
                            <?php foreach ( $wp_categories as $idx => $wc ) :
                                $is_checked = in_array( (int) $wc->term_id, $init_cat_ids, true ) || ( empty( $init_cat_ids ) && 0 === $idx );
                            ?>
                                <label style="display:flex; align-items:center; gap:8px; cursor:pointer;">
                                    <input type="checkbox" name="hs_cats[]" value="<?php echo (int) $wc->term_id; ?>" <?php checked( $is_checked ); ?> />
                                    <span><?php echo esc_html( $wc->name ); ?></span>
                                </label>
                            <?php endforeach; ?>
                        <?php else : ?>
                            <?php foreach ( $fallback_cats as $idx => $cat ) : ?>
                                <label style="display:flex; align-items:center; gap:8px; cursor:pointer;">
                                    <input type="checkbox" name="hs_cats[]" value="<?php echo esc_attr( $cat['id'] ); ?>" <?php echo ( 0 === $idx ) ? 'checked' : ''; ?> />
                                    <span><?php echo esc_html( $cat['name'] ); ?></span>
                                </label>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                    <div style="padding:10px 14px; background:var(--hs-bg-elevated); border-top:1px solid var(--hs-border-line);">
                        <button type="button" id="hs-add-cat-toggle" style="background:none; border:none; color:var(--hs-accent-primary); font-size:12px; cursor:pointer; padding:0; font-weight:600;">+ Add New Category</button>
                        <div id="hs-new-cat-row" style="display:none; margin-top:8px; gap:6px;">
                            <input type="text" id="hs-new-cat-input" placeholder="Category name..." style="flex:1; background:var(--hs-bg); border:1px solid var(--hs-border-line); color:var(--hs-text-main); padding:5px 8px; border-radius:4px; font-size:12px;" />
                            <button type="button" id="hs-new-cat-add-btn" style="background:var(--hs-accent-primary); color:#FFFFFF; border:none; padding:5px 10px; border-radius:4px; font-weight:700; font-size:11px; cursor:pointer;">Add</button>
                        </div>
                    </div>
                </div>

                <!-- 4. TAGS META BOX -->
                <div style="background:var(--hs-card-bg); border:1px solid var(--hs-border-line); border-radius:10px; overflow:hidden; box-shadow:var(--hs-shadow-card);">
                    <div style="padding:10px 14px; background:var(--hs-bg-elevated); border-bottom:1px solid var(--hs-border-line); font-size:13px; font-weight:700; color:var(--hs-text-main);">
                        Tags
                    </div>
                    <div style="padding:14px; font-size:12px;">
                        <div style="display:flex; gap:6px; margin-bottom:8px;">
                            <input type="text" id="hs-tag-input" placeholder="e.g. linux, bash, python" style="flex:1; min-width:0; background:var(--hs-bg); border:1px solid var(--hs-border-line); color:var(--hs-text-main); padding:6px 10px; border-radius:4px; font-size:12px;" />
                            <button type="button" id="hs-tag-add-btn" style="background:var(--hs-bg-elevated); border:1px solid var(--hs-border-line); color:var(--hs-text-main); padding:6px 12px; border-radius:4px; font-weight:600; cursor:pointer;">
                                Add
                            </button>
                        </div>
                        <p style="color:var(--hs-text-muted); font-size:11px; margin:0 0 8px;">Separate tags with commas or press Enter.</p>
                        <div id="hs-tags-list" style="display:flex; flex-wrap:wrap; gap:6px;">
                            <?php foreach ( $init_tags as $tg ) : ?>
                                <span class="hs-tag-chip" data-tag="<?php echo esc_attr( $tg ); ?>" style="background:var(--hs-platform-tools-soft); border:1px solid var(--hs-platform-tools); color:var(--hs-platform-tools); padding:3px 8px; border-radius:5px; font-size:11px; display:inline-flex; align-items:center; gap:5px; font-weight:600;">
                                    <span><?php echo esc_html( $tg ); ?></span>
                                    <button type="button" class="hs-tag-remove" style="background:none; border:none; color:var(--hs-text-muted); cursor:pointer; padding:0; font-size:11px;">✕</button>
                                </span>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>

                <!-- 5. FEATURED IMAGE META BOX -->
                <div style="background:var(--hs-card-bg); border:1px solid var(--hs-border-line); border-radius:10px; overflow:hidden; box-shadow:var(--hs-shadow-card);">
                    <div style="padding:10px 14px; background:var(--hs-bg-elevated); border-bottom:1px solid var(--hs-border-line); font-size:13px; font-weight:700; color:var(--hs-text-main);">
                        Featured Image
                    </div>
                    <div style="padding:14px; font-size:12px; text-align:center;">
                        <input type="file" id="hs-featured-file-input" accept="image/*" style="display:none;" />
                        <input type="hidden" id="hs-featured-image-id" value="<?php echo (int) $init_thumb_id; ?>" />
                        <div id="hs-featured-preview" style="border:2px dashed var(--hs-border-line); border-radius:8px; padding:18px 12px; cursor:pointer; background:var(--hs-bg);">
                            <?php if ( $init_thumb_url ) : ?>
                                <img src="<?php echo esc_url( $init_thumb_url ); ?>" alt="Featured preview" style="max-width:100%; max-height:180px; border-radius:6px; object-fit:cover;" />
                                <p style="color:var(--hs-accent-primary); font-size:11px; margin:8px 0 0;">Click to replace featured image</p>
                            <?php else : ?>
                                <span style="font-size:28px; display:block; margin-bottom:6px;">🖼️</span>
                                <span style="color:var(--hs-accent-primary); font-weight:600; text-decoration:underline;">Set featured image</span>
                                <p style="color:var(--hs-text-muted); font-size:11px; margin:4px 0 0;">Upload JPG, PNG, or WebP (max 5MB)</p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

            </div>

        </div>

    </div>
</div>

<!-- Preview Modal -->
<div id="hs-preview-modal" style="display:none; position:fixed; inset:0; background:rgba(15,23,42,0.75); backdrop-filter:blur(4px); z-index:10000; overflow-y:auto; padding:32px 16px;">
    <div style="max-width:860px; margin:0 auto; background:var(--hs-card-bg); border:1px solid var(--hs-border-line); border-radius:16px; padding:26px; color:var(--hs-text-main); box-shadow:var(--hs-shadow-card);">
        <div style="display:flex; justify-content:space-between; align-items:center; border-bottom:1px solid var(--hs-border-line); padding-bottom:12px; margin-bottom:18px;">
            <span style="font-size:12px; font-weight:800; color:var(--hs-accent-primary); text-transform:uppercase;">Live Article Preview</span>
            <button type="button" id="hs-preview-close" style="background:var(--hs-bg-elevated); border:1px solid var(--hs-border-line); color:var(--hs-text-main); padding:5px 12px; border-radius:6px; cursor:pointer;">✕ Close</button>
        </div>
        <h2 id="hs-preview-title" style="font-size:1.8rem; font-weight:900; color:var(--hs-text-main); margin:0 0 14px;"></h2>
        <div id="hs-preview-body" style="line-height:1.8; color:var(--hs-text-main); font-size:15px;"></div>
    </div>
</div>

<script>
(function() {
    var restNonce   = '<?php echo esc_js( $rest_nonce ); ?>';
    var currentPid  = <?php echo (int) $edit_post_id; ?>;
    var visualCanvas = document.getElementById('hs-visual-canvas');
    var rawCanvas    = document.getElementById('hs-raw-canvas');
    var modeTabs     = document.querySelectorAll('.hs-editor-mode-tab');
    var wordCountEl  = document.getElementById('hs-word-count');
    var alertBox     = document.getElementById('hs-editor-alert');
    var statusLabel  = document.getElementById('hs-status-label');
    var titleInput   = document.getElementById('hs-classic-title');
    var slugInput    = document.getElementById('hs-classic-slug');

    function showNotice(msg, isErr) {
        if (!alertBox) return;
        alertBox.style.display = 'block';
        alertBox.style.background = isErr ? 'rgba(220,38,38,0.12)' : 'rgba(5,150,105,0.12)';
        alertBox.style.border = '1px solid ' + (isErr ? 'var(--hs-accent-red)' : 'var(--hs-accent-emerald)');
        alertBox.style.color = isErr ? 'var(--hs-accent-red)' : 'var(--hs-accent-emerald)';
        alertBox.textContent = msg;
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }

    // Mode Switching
    modeTabs.forEach(function(tab) {
        tab.addEventListener('click', function() {
            var mode = this.getAttribute('data-mode');
            modeTabs.forEach(function(t) {
                t.style.background = 'var(--hs-bg-elevated)';
                t.style.borderColor = 'var(--hs-border-line)';
                t.style.color = 'var(--hs-text-muted)';
            });
            this.style.background = 'var(--hs-card-bg)';
            this.style.borderColor = 'var(--hs-accent-primary)';
            this.style.color = 'var(--hs-accent-primary)';

            if (mode === 'text') {
                rawCanvas.value = visualCanvas.innerHTML;
                visualCanvas.style.display = 'none';
                rawCanvas.style.display = 'block';
            } else {
                visualCanvas.innerHTML = rawCanvas.value;
                rawCanvas.style.display = 'none';
                visualCanvas.style.display = 'block';
            }
        });
    });

    function updateWordCount() {
        var text = visualCanvas.innerText || visualCanvas.textContent || '';
        var words = text.trim().split(/\s+/).filter(function(w) { return w.length > 0; });
        if (wordCountEl) wordCountEl.textContent = 'Word count: ' + words.length;
    }
    visualCanvas.addEventListener('input', updateWordCount);
    updateWordCount();

    document.querySelectorAll('.hs-mce-btn').forEach(function(btn) {
        btn.addEventListener('click', function(e) {
            e.preventDefault();
            var cmd = this.getAttribute('data-cmd');
            var val = this.getAttribute('data-val') || null;
            if (cmd) {
                document.execCommand(cmd, false, val);
                visualCanvas.focus();
            }
        });
    });

    var formatDropdown = document.getElementById('hs-format-dropdown');
    if (formatDropdown) {
        formatDropdown.addEventListener('change', function() {
            document.execCommand('formatBlock', false, this.value);
            visualCanvas.focus();
        });
    }

    var linkBtn = document.getElementById('hs-cmd-link');
    if (linkBtn) {
        linkBtn.addEventListener('click', function() {
            var url = window.prompt('Enter URL:', 'https://');
            if (url) document.execCommand('createLink', false, url);
        });
    }

    var codeBtn = document.getElementById('hs-cmd-code');
    if (codeBtn) {
        codeBtn.addEventListener('click', function() {
            var code = window.prompt('Enter code / script block:', 'sudo apt update && sudo apt upgrade -y');
            if (code) {
                var safe = code.replace(/</g, '&lt;').replace(/>/g, '&gt;');
                document.execCommand('insertHTML', false, '<pre style="background:var(--hs-surface-code); border:1px solid var(--hs-border-line); padding:10px; border-radius:6px; color:var(--hs-code-ink); font-family:monospace;">' + safe + '</pre><p></p>');
            }
        });
    }

    if (titleInput && slugInput) {
        titleInput.addEventListener('input', function() {
            if (!currentPid) {
                slugInput.value = this.value.toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/(^-|-$)+/g, '');
            }
        });
    }

    // Tags Management
    var tagInput = document.getElementById('hs-tag-input');
    var tagAddBtn = document.getElementById('hs-tag-add-btn');
    var tagsList = document.getElementById('hs-tags-list');

    function addTagsFromString(str) {
        if (!tagsList || !str) return;
        str.split(',').map(function(s) { return s.trim(); }).filter(Boolean).forEach(function(tag) {
            if (tagsList.querySelector('[data-tag="' + CSS.escape(tag) + '"]')) return;
            var chip = document.createElement('span');
            chip.className = 'hs-tag-chip';
            chip.setAttribute('data-tag', tag);
            chip.style.cssText = 'background:var(--hs-platform-tools-soft); border:1px solid var(--hs-platform-tools); color:var(--hs-platform-tools); padding:3px 8px; border-radius:5px; font-size:11px; display:inline-flex; align-items:center; gap:5px; font-weight:600;';
            var lbl = document.createElement('span');
            lbl.textContent = tag;
            var rm = document.createElement('button');
            rm.type = 'button';
            rm.className = 'hs-tag-remove';
            rm.textContent = '✕';
            rm.style.cssText = 'background:none; border:none; color:var(--hs-text-muted); cursor:pointer; padding:0; font-size:11px;';
            chip.appendChild(lbl);
            chip.appendChild(rm);
            tagsList.appendChild(chip);
        });
    }

    if (tagAddBtn && tagInput) {
        tagAddBtn.addEventListener('click', function() {
            addTagsFromString(tagInput.value);
            tagInput.value = '';
        });
        tagInput.addEventListener('keydown', function(e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                addTagsFromString(tagInput.value);
                tagInput.value = '';
            }
        });
    }
    if (tagsList) {
        tagsList.addEventListener('click', function(e) {
            if (e.target.classList.contains('hs-tag-remove')) {
                var chip = e.target.closest('.hs-tag-chip');
                if (chip) chip.remove();
            }
        });
    }

    // Inline Category Addition
    var addCatToggle = document.getElementById('hs-add-cat-toggle');
    var newCatRow    = document.getElementById('hs-new-cat-row');
    var newCatInput  = document.getElementById('hs-new-cat-input');
    var newCatBtn    = document.getElementById('hs-new-cat-add-btn');
    var catChecklist = document.getElementById('hs-categories-checklist');
    if (addCatToggle && newCatRow) {
        addCatToggle.addEventListener('click', function() {
            newCatRow.style.display = newCatRow.style.display === 'flex' ? 'none' : 'flex';
        });
    }
    if (newCatBtn && newCatInput && catChecklist) {
        newCatBtn.addEventListener('click', function() {
            var val = newCatInput.value.trim();
            if (!val) return;
            var lbl = document.createElement('label');
            lbl.style.cssText = 'display:flex; align-items:center; gap:8px; cursor:pointer;';
            var cb = document.createElement('input');
            cb.type = 'checkbox';
            cb.name = 'hs_cats[]';
            cb.value = val;
            cb.checked = true;
            var span = document.createElement('span');
            span.textContent = val;
            lbl.appendChild(cb);
            lbl.appendChild(span);
            catChecklist.appendChild(lbl);
            newCatInput.value = '';
        });
    }

    var uploadUrl   = '<?php echo esc_js( rest_url( 'hackersshikkhok/v1/user/media/upload' ) ); ?>';
    var createUrl   = '<?php echo esc_js( rest_url( 'hackersshikkhok/v1/user/post/create' ) ); ?>';

    // Real Media Upload (Inline & Featured Image)
    function uploadImageFile(file, cb) {
        var fd = new FormData();
        fd.append('file', file);
        fetch(uploadUrl, {
            method: 'POST',
            credentials: 'same-origin',
            headers: { 'X-WP-Nonce': restNonce },
            body: fd
        })
        .then(function(r) { return r.json(); })
        .then(cb)
        .catch(function() { showNotice('Upload error. Make sure you are signed in.', true); });
    }

    function insertHtmlSafely(htmlSnippet) {
        var isRawMode = rawCanvas && rawCanvas.style.display !== 'none';
        if (isRawMode) {
            var start = rawCanvas.selectionStart || rawCanvas.value.length;
            var end   = rawCanvas.selectionEnd || rawCanvas.value.length;
            rawCanvas.value = rawCanvas.value.slice(0, start) + '\n' + htmlSnippet + '\n' + rawCanvas.value.slice(end);
            visualCanvas.innerHTML = rawCanvas.value;
        } else {
            visualCanvas.focus();
            var inserted = false;
            try {
                inserted = document.execCommand('insertHTML', false, htmlSnippet);
            } catch (err) {
                inserted = false;
            }
            if (!inserted) {
                var tmp = document.createElement('div');
                tmp.innerHTML = htmlSnippet;
                while (tmp.firstChild) {
                    visualCanvas.appendChild(tmp.firstChild);
                }
            }
            if (rawCanvas) rawCanvas.value = visualCanvas.innerHTML;
        }
        updateWordCount();
    }

    var addMediaBtn = document.getElementById('hs-btn-add-media');
    var mediaFileInput = document.getElementById('hs-inline-media-file');
    var mediaLabel = document.getElementById('hs-media-btn-label');
    if (addMediaBtn && mediaFileInput) {
        addMediaBtn.addEventListener('click', function() { mediaFileInput.click(); });
        mediaFileInput.addEventListener('change', function() {
            var f = this.files && this.files[0];
            if (!f) return;
            if (mediaLabel) mediaLabel.textContent = 'Uploading...';
            uploadImageFile(f, function(res) {
                if (mediaLabel) mediaLabel.textContent = 'Add Media';
                if (res && res.success && res.url) {
                    insertHtmlSafely('<p><img src="' + res.url + '" alt="" style="max-width:100%; border-radius:8px;" /></p>');
                    showNotice('✓ Image uploaded and inserted into article.', false);
                } else {
                    showNotice((res && res.message) ? res.message : 'Image upload failed.', true);
                }
                mediaFileInput.value = '';
            });
        });
    }

    var featPreview = document.getElementById('hs-featured-preview');
    var featInput   = document.getElementById('hs-featured-file-input');
    var featIdEl    = document.getElementById('hs-featured-image-id');
    if (featPreview && featInput) {
        featPreview.addEventListener('click', function() { featInput.click(); });
        featInput.addEventListener('change', function() {
            var f = this.files && this.files[0];
            if (!f) return;
            featPreview.innerHTML = '<span style="color:var(--hs-accent-primary);">Uploading image...</span>';
            uploadImageFile(f, function(res) {
                if (res && res.success && res.attachment_id) {
                    featIdEl.value = res.attachment_id;
                    featPreview.innerHTML = '<img src="' + res.url + '" alt="Featured" style="max-width:100%; max-height:180px; border-radius:6px; object-fit:cover;" /><p style="color:var(--hs-accent-primary); font-size:11px; margin:8px 0 0;">Click to change</p>';
                } else {
                    featPreview.innerHTML = '<span style="color:var(--hs-accent-red);">' + ((res && res.message) ? res.message : 'Upload failed. Sign in & try again.') + '</span>';
                }
                featInput.value = '';
            });
        });
    }

    // Preview Modal
    var previewBtn   = document.getElementById('hs-btn-preview');
    var previewModal = document.getElementById('hs-preview-modal');
    var previewClose = document.getElementById('hs-preview-close');
    if (previewBtn && previewModal) {
        previewBtn.addEventListener('click', function() {
            var content = (visualCanvas.style.display !== 'none') ? visualCanvas.innerHTML : rawCanvas.value;
            document.getElementById('hs-preview-title').textContent = titleInput.value || '(Untitled Article)';
            document.getElementById('hs-preview-body').innerHTML = content;
            previewModal.style.display = 'block';
        });
        if (previewClose) {
            previewClose.addEventListener('click', function() { previewModal.style.display = 'none'; });
        }
    }

    // Real Save / Publish / Pending / Trash via REST
    var publishBtn     = document.getElementById('hs-btn-publish');
    var saveDraftBtn   = document.getElementById('hs-btn-save-draft');
    var savePendingBtn = document.getElementById('hs-btn-save-pending');
    var trashBtn       = document.getElementById('hs-btn-trash');

    function savePost(status) {
        var title   = (titleInput || {}).value || '';
        var slug    = (slugInput || {}).value || '';
        var isRaw   = rawCanvas && rawCanvas.style.display !== 'none';
        if (isRaw) {
            visualCanvas.innerHTML = rawCanvas.value;
        }
        var content = isRaw ? rawCanvas.value : visualCanvas.innerHTML;
        var excerpt = (document.getElementById('hs-classic-excerpt') || {}).value || '';
        var type    = (document.getElementById('hs-meta-type') || {}).value || 'tutorials';
        var kw      = (document.getElementById('hs-meta-keyword') || {}).value || '';
        var thumbId = parseInt((featIdEl || {}).value || '0', 10) || 0;
        var fmtEl   = document.querySelector('input[name="hs_format"]:checked');
        var format  = fmtEl ? fmtEl.value : 'standard';
        var cats    = Array.from(document.querySelectorAll('input[name="hs_cats[]"]:checked')).map(function(cb) { return cb.value; });
        var tags    = Array.from(document.querySelectorAll('#hs-tags-list .hs-tag-chip')).map(function(c) { return c.getAttribute('data-tag'); }).join(',');

        if (status !== 'trash' && !title.trim()) {
            showNotice('Please enter a post title before saving.', true);
            return;
        }

        if (publishBtn) publishBtn.disabled = true;
        if (saveDraftBtn) saveDraftBtn.disabled = true;
        if (savePendingBtn) savePendingBtn.disabled = true;

        fetch(createUrl, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'Content-Type': 'application/json',
                'X-WP-Nonce': restNonce
            },
            body: JSON.stringify({
                post_id: currentPid,
                title: title,
                slug: slug,
                content: content,
                excerpt: excerpt,
                type: type,
                status: status,
                tags: tags,
                categories: cats,
                format: format,
                focus_keyword: kw,
                featured_image_id: thumbId
            })
        })
        .then(function(r) { return r.json(); })
        .then(function(res) {
            if (publishBtn) publishBtn.disabled = false;
            if (saveDraftBtn) saveDraftBtn.disabled = false;
            if (savePendingBtn) savePendingBtn.disabled = false;
            if (res && res.success) {
                currentPid = res.post_id || currentPid;
                if (statusLabel) {
                    statusLabel.textContent = status === 'trash' ? 'Trashed' : (status === 'publish' ? 'Published' : (status === 'pending' ? 'Pending' : 'Draft'));
                    statusLabel.style.color = status === 'publish' ? 'var(--hs-accent-emerald)' : 'var(--hs-accent-amber)';
                }
                showNotice(res.message || 'Saved successfully!', false);
                if (status === 'publish' && res.permalink) {
                    setTimeout(function() { window.location.href = res.permalink; }, 1200);
                } else if (status === 'trash') {
                    setTimeout(function() { window.location.href = '<?php echo esc_url( home_url( '/dashboard/?tab=posts' ) ); ?>'; }, 1000);
                }
            } else {
                showNotice((res && res.message) ? res.message : 'Unable to save post. Please make sure you are signed in.', true);
            }
        })
        .catch(function() {
            if (publishBtn) publishBtn.disabled = false;
            if (saveDraftBtn) saveDraftBtn.disabled = false;
            if (savePendingBtn) savePendingBtn.disabled = false;
            showNotice('Network error saving post. Please try again.', true);
        });
    }

    if (publishBtn) publishBtn.addEventListener('click', function() { savePost('publish'); });
    if (saveDraftBtn) saveDraftBtn.addEventListener('click', function() { savePost('draft'); });
    if (savePendingBtn) savePendingBtn.addEventListener('click', function() { savePost('pending'); });
    if (trashBtn) {
        trashBtn.addEventListener('click', function() {
            if (!currentPid) {
                visualCanvas.innerHTML = '<p></p>';
                titleInput.value = '';
                showNotice('Editor cleared.', false);
                return;
            }
            savePost('trash');
        });
    }
})();
</script>

<?php get_footer(); ?>
