<?php
/**
 * Plugin Name: Calendar Access Popup
 * Description: Shows a click-triggered access popup on Events Calendar pages
 *              with a YouTube video embed and login/subscribe buttons.
 *              Admins and allowed emails bypass the popup automatically.
 * Version: 1.0.0
 * Author: Angelo Gabriel M. De Guzman
 * Text Domain: calendar-access-popup
 *
 * ============================================================================
 * HOW TO USE THIS PLUGIN
 * ============================================================================
 *
 * 1. INSTALL
 *    WP Admin -> Plugins -> Add New -> Upload Plugin -> Activate
 *
 * 2. CONFIGURE (edit the CONFIG section below)
 *    - Set which pages show the popup (page slugs)
 *    - Set your YouTube video URL
 *    - Set your login and subscribe page URLs
 *    - Add any email addresses that should bypass the popup
 *
 * 3. HOW IT WORKS
 *    When a non-admin guest clicks anywhere on the event calendar,
 *    a popup appears with a video and signup/login buttons.
 *    The calendar is locked behind a dark overlay until the popup is closed.
 *    Closing the popup restores full calendar interaction.
 *
 * ============================================================================
 * FINDING YOUR PAGE SLUG
 * ============================================================================
 *    A slug is the URL-friendly name of your page.
 *    Example: https://yoursite.com/event-calendar/ -> slug is "event-calendar"
 *    Find it: WP Admin -> Pages -> hover over page -> check URL in browser bar
 */

if ( ! defined( 'ABSPATH' ) ) exit;

// =============================================================================
// !! CONFIG — EDIT THIS SECTION !!
// =============================================================================

/**
 * PAGE SLUGS WHERE THE POPUP SHOULD APPEAR
 *
 * Add the slug of each page where you want the calendar popup to show.
 * HOW TO ADD:  'your-page-slug',
 * HOW TO REMOVE: Delete the line with that slug.
 */
define( 'CAP_PAGE_SLUGS', serialize( array(
    'subscribe',        // Replace with your actual page slugs
    'home-light-2',
    'event-calendar',
    // 'your-other-page',
) ) );

/**
 * YOUR YOUTUBE VIDEO EMBED URL
 *
 * Shown inside the popup to explain what subscribers get.
 * Get your embed URL: YouTube video -> Share -> Embed -> copy src="..." value
 *
 * Replace the URL below with your own:
 */
define( 'CAP_VIDEO_URL', 'https://www.youtube-nocookie.com/embed/EbyN0zMBVIs?rel=0' );

/**
 * YOUR LOGIN PAGE URL
 *
 * Where the "Already a Member? Log In" button sends users.
 */
define( 'CAP_LOGIN_URL', 'https://vault.taxlienschool.com/login' );

/**
 * YOUR SUBSCRIBE PAGE URL (for logged-OUT users)
 *
 * Where the "Subscribe now" button sends guests who are not logged in.
 */
define( 'CAP_SUBSCRIBE_URL', 'https://vault.taxlienschool.com/registration/' );

/**
 * YOUR UPGRADE PAGE URL (for logged-IN users without access)
 *
 * Where the "Subscribe now" button sends users who are already logged in
 * but don't have the required subscription level.
 */
define( 'CAP_UPGRADE_URL', 'https://vault.taxlienschool.com/upgrade-subscription' );

/**
 * POPUP HEADING TEXT
 */
define( 'CAP_POPUP_HEADING', 'Access Restricted' );

/**
 * POPUP BODY TEXT
 */
define( 'CAP_POPUP_BODY', 'Subscribe now and unlock full access to our exclusive, year-round auction calendar with a powerful search feature. Stay ahead by tracking and listing the auctions that matter most to you. Don\'t miss out\xe2\x80\x94secure your subscription today and take control of your auction planning!' );

/**
 * ALLOWED EMAIL ADDRESSES (bypass the popup even if not admin)
 *
 * Add email addresses of users who should always skip the popup.
 * HOW TO ADD:  'user@example.com',
 * HOW TO REMOVE: Delete the line with that email.
 */
define( 'CAP_ALLOWED_EMAILS', serialize( array(
    // 'yourteam@example.com',
    // 'partner@example.com',
) ) );

/**
 * BRAND COLOR (hex)
 * Used for the Subscribe and Login buttons.
 */
define( 'CAP_BRAND_COLOR', '#06429e' );

// =============================================================================
// !! END OF CONFIG !!
// =============================================================================


// =============================================================================
// HELPERS
// =============================================================================

/**
 * Returns true if the current user should see the popup.
 * Admins and allowed emails are always exempt.
 */
function cap_should_show_popup() {
    // Admins never see the popup
    if ( current_user_can( 'administrator' ) ) return false;

    // Check allowed emails list
    $allowed_emails = maybe_unserialize( CAP_ALLOWED_EMAILS );
    if ( ! empty( $allowed_emails ) && is_user_logged_in() ) {
        $current_user = wp_get_current_user();
        if ( in_array( $current_user->user_email, $allowed_emails, true ) ) return false;
    }

    // Check if current page is in the popup pages list
    if ( ! is_page( maybe_unserialize( CAP_PAGE_SLUGS ) ) ) return false;

    return true;
}

// =============================================================================
// POPUP OUTPUT
// =============================================================================
add_action( 'wp_footer', 'cap_render_popup' );

function cap_render_popup() {
    if ( ! cap_should_show_popup() ) return;

    $is_logged_in  = is_user_logged_in();
    $video_url     = esc_url( CAP_VIDEO_URL );
    $login_url     = esc_url( CAP_LOGIN_URL );
    $subscribe_url = esc_url( $is_logged_in ? CAP_UPGRADE_URL : CAP_SUBSCRIBE_URL );
    $heading       = esc_html( CAP_POPUP_HEADING );
    $body_text     = esc_html( CAP_POPUP_BODY );
    $brand         = esc_attr( CAP_BRAND_COLOR );
    $show_login    = $is_logged_in ? 'false' : 'true';
    $subscribe_btn = $is_logged_in ? 'Upgrade for FULL Access' : 'Subscribe now for FULL Access';
    ?>
    <style id="cap-styles">
        /* Popup card */
        #cap-popup {
            position: fixed;
            top: 50%; left: 50%;
            transform: translate(-50%, -50%);
            padding: 20px;
            background: #fff;
            border-radius: 10px;
            box-shadow: 0 4px 8px rgba(0,0,0,0.2);
            z-index: 99999;
            display: none;
            text-align: center;
            width: 90%; max-width: 500px;
            pointer-events: auto;
        }
        /* Close button */
        #cap-close-btn {
            position: absolute; top: 10px; right: 10px;
            background: transparent; border: none;
            font-size: 20px; cursor: pointer; z-index: 100000;
        }
        /* 16:9 video embed */
        .cap-video-wrap {
            position: relative; padding-bottom: 56.25%;
            height: 0; overflow: hidden;
            border-radius: 8px; margin-bottom: 20px;
        }
        .cap-video-wrap iframe {
            position: absolute; inset: 0;
            width: 100%; height: 100%; border: none;
        }
        /* CTA buttons */
        .cap-btn-group { display: flex; flex-direction: column; align-items: center; gap: 10px; }
        .cap-btn {
            padding: 12px 24px;
            background: <?php echo $brand; ?>;
            color: #fff; border: none;
            border-radius: 5px; cursor: pointer;
            font-size: 16px; width: 100%; max-width: 320px;
            text-decoration: none; display: inline-block;
            transition: opacity 0.2s ease;
        }
        .cap-btn:hover { opacity: 0.85; color: #fff; }

        /* Dark overlay */
        #cap-overlay {
            position: fixed; inset: 0;
            background: rgba(0,0,0,0.8);
            z-index: 99998; display: none;
            pointer-events: auto;
        }

        /* Keep calendar tooltips below the overlay */
        .tribe-events-tooltip,
        .fc-popover, .tippy-box, .tooltipster-base {
            z-index: 99997 !important;
        }

        /* Mobile */
        @media (max-width: 768px) {
            #cap-popup { max-width: 350px; padding: 15px; }
            #cap-popup h2 { font-size: 18px; }
            #cap-popup p  { font-size: 14px; }
            .cap-btn      { font-size: 14px; padding: 10px 20px; }
        }
        @media (max-width: 480px) {
            #cap-popup { max-width: 300px; }
        }
    </style>

    <!-- Dark overlay (blocks calendar interaction) -->
    <div id="cap-overlay"></div>

    <!-- Popup card -->
    <div id="cap-popup" role="dialog" aria-modal="true" aria-labelledby="cap-heading">
        <button id="cap-close-btn" aria-label="Close popup">&times;</button>
        <h2 id="cap-heading"><?php echo $heading; ?></h2>
        <p><?php echo $body_text; ?></p>
        <div class="cap-video-wrap">
            <iframe src="<?php echo $video_url; ?>" allowfullscreen loading="lazy"></iframe>
        </div>
        <div class="cap-btn-group">
            <?php if ( ! $is_logged_in ) : ?>
            <a href="<?php echo $login_url; ?>" class="cap-btn">Already a Member? Log In</a>
            <?php endif; ?>
            <a href="<?php echo $subscribe_url; ?>" class="cap-btn"><?php echo esc_html( $subscribe_btn ); ?></a>
        </div>
    </div>

    <script id="cap-scripts">
    (function () {
        'use strict';

        var overlay  = document.getElementById('cap-overlay');
        var popup    = document.getElementById('cap-popup');
        var closeBtn = document.getElementById('cap-close-btn');
        var calendar = document.querySelector('.event-calendar');

        if ( ! overlay || ! popup ) return;

        /** Hides all calendar tooltips and popovers */
        function hideTooltips() {
            var selectors = '.tribe-events-tooltip, .fc-popover, .tippy-box, [data-tippy-content], .tooltipster-base';
            document.querySelectorAll( selectors ).forEach(function(el) {
                el.style.display = 'none';
            });
        }

        /** Opens the popup and locks the calendar */
        function openPopup() {
            hideTooltips();
            overlay.style.display = 'block';
            popup.style.display   = 'block';
            if ( calendar ) calendar.style.pointerEvents = 'none';
        }

        /** Closes the popup and restores the calendar */
        function closePopup() {
            overlay.style.display = 'none';
            popup.style.display   = 'none';
            if ( calendar ) calendar.style.pointerEvents = 'auto';
        }

        // Trigger popup when calendar is clicked
        if ( calendar ) {
            calendar.addEventListener('click', function(e) {
                e.preventDefault();
                e.stopPropagation();
                openPopup();
            });
        }

        // Close button
        if ( closeBtn ) {
            closeBtn.addEventListener('click', closePopup );
        }

        // Overlay click does nothing (popup stays open)
        overlay.addEventListener('click', function(e) {
            e.stopPropagation();
        });

    }());
    </script>
    <?php
}

// =============================================================================
// RESTRICT UPGRADE PAGE TO LOGGED-IN USERS
// =============================================================================
/**
 * Redirects guests who try to access the upgrade page directly.
 * Sends them to the WordPress login page with a redirect back after login.
 */
add_action( 'template_redirect', 'cap_restrict_upgrade_page' );

function cap_restrict_upgrade_page() {
    if ( is_user_logged_in() ) return;

    $current_url    = trailingslashit( home_url( add_query_arg( array(), $_SERVER['REQUEST_URI'] ) ) );
    $restricted_url = trailingslashit( esc_url_raw( CAP_UPGRADE_URL ) );

    if ( $current_url === $restricted_url ) {
        wp_redirect(
            wp_login_url() . '?login_message=' . urlencode( 'You need to log in to access this page.' )
            . '&redirect_to=' . urlencode( $current_url )
        );
        exit;
    }
}
