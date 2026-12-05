<?php
/**
 * HackersShikkhok - Mobile Bottom App Navigation Dock (5-Tab Clean Architecture)
 * Brand: HackersShikkhok (https://hackersshikkhok.com)
 *
 * Exact 5 Slots:
 * 1. Home
 * 2. Tools
 * 3. Courses
 * 4. Q&A (Community Forum)
 * 5. Profile (Avatar / Login)
 */
declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

$is_logged_in = is_user_logged_in();
$current_uid  = get_current_user_id();
$noti_count   = $is_logged_in && class_exists( '\HackersShikkhok\Theme\Modules\Community\NotificationEngine' )
    ? \HackersShikkhok\Theme\Modules\Community\NotificationEngine::get_unread_count( $current_uid )
    : 0;

$curr_uri   = isset( $_SERVER['REQUEST_URI'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '/';
$is_home    = is_front_page() || is_home();
$is_tools   = str_contains( $curr_uri, '/tools' );
$is_courses = str_contains( $curr_uri, '/courses' ) || str_contains( $curr_uri, '/academy' );
$is_qa      = str_contains( $curr_uri, '/forum' ) || str_contains( $curr_uri, '/community' ) || str_contains( $curr_uri, '/qa' ) || is_post_type_archive( 'hs_question' ) || is_singular( 'hs_question' );
$is_profile = str_contains( $curr_uri, '/profile' ) || is_author() || str_contains( $curr_uri, '/dashboard' );
?>
<nav class="mobile-nav hs-bottom-dock-5" aria-label="Primary Mobile Navigation">
    <!-- 1. Home -->
    <a href="<?php echo esc_url( home_url( '/' ) ); ?>"
       class="m-nav-item hs-tap-red <?php echo $is_home ? 'active' : ''; ?>"
       aria-current="<?php echo $is_home ? 'page' : 'false'; ?>">
        <span class="m-nav-svg-wrap" aria-hidden="true">
            <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                <path d="M3 10.5L12 3l9 7.5"/>
                <path d="M5 9.8V20a1 1 0 0 0 1 1h4.5v-5.5h3V21H18a1 1 0 0 0 1-1V9.8"/>
            </svg>
        </span>
        <small>Home</small>
    </a>

    <!-- 2. Tools -->
    <a href="<?php echo esc_url( home_url( '/tools/' ) ); ?>"
       class="m-nav-item hs-tap-red <?php echo ( $is_tools && ! $is_home ) ? 'active' : ''; ?>"
       aria-current="<?php echo ( $is_tools && ! $is_home ) ? 'page' : 'false'; ?>">
        <span class="m-nav-svg-wrap" aria-hidden="true">
            <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                <path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"/>
            </svg>
        </span>
        <small>Tools</small>
    </a>

    <!-- 3. Courses -->
    <a href="<?php echo esc_url( home_url( '/courses/' ) ); ?>"
       class="m-nav-item hs-tap-red <?php echo $is_courses ? 'active' : ''; ?>"
       aria-current="<?php echo $is_courses ? 'page' : 'false'; ?>">
        <span class="m-nav-svg-wrap" aria-hidden="true">
            <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                <path d="M22 10L12 5 2 10l10 5 10-5z"/>
                <path d="M6 12.5v5.2c0 1.7 2.7 3.3 6 3.3s6-1.6 6-3.3v-5.2"/>
                <path d="M22 10v6"/>
            </svg>
        </span>
        <small>Courses</small>
    </a>

    <!-- 4. Q&A -->
    <a href="<?php echo esc_url( home_url( '/forum/' ) ); ?>"
       class="m-nav-item hs-tap-red <?php echo $is_qa ? 'active' : ''; ?>"
       aria-current="<?php echo $is_qa ? 'page' : 'false'; ?>">
        <span class="m-nav-svg-wrap" aria-hidden="true">
            <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                <path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"/>
            </svg>
        </span>
        <small>Q&amp;A</small>
    </a>

    <!-- 5. Profile / Login -->
    <?php if ( $is_logged_in ) : ?>
        <a href="<?php echo esc_url( home_url( '/profile/' ) ); ?>"
           class="m-nav-item m-nav-profile hs-tap-red <?php echo $is_profile ? 'active' : ''; ?>"
           title="My Profile"
           aria-current="<?php echo $is_profile ? 'page' : 'false'; ?>">
            <span class="m-nav-svg-wrap m-nav-avatar-wrap">
                <?php echo get_avatar( $current_uid, 22 ); ?>
                <?php if ( $noti_count > 0 ) : ?>
                    <span class="m-noti-badge"><?php echo (int) $noti_count; ?></span>
                <?php endif; ?>
            </span>
            <small>Profile</small>
        </a>
    <?php else : ?>
        <button type="button"
                class="m-nav-item m-nav-item--btn hs-tap-red"
                onclick="openHsAuthModal('login')"
                title="Profile / Login">
            <span class="m-nav-svg-wrap" aria-hidden="true">
                <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/>
                    <circle cx="12" cy="7" r="4"/>
                </svg>
            </span>
            <small>Profile</small>
        </button>
    <?php endif; ?>
</nav>
