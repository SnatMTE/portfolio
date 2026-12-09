<?php
/**
 * admin/auth.php
 *
 * Authentication helper for the Calendar admin panel.
 * Included at the top of every admin page.
 *
 * Handles both standalone (admin_id session) and CMS-integrated
 * (user_id + role session) modes.
 *
 * @author  M. Terra Ellis
 * @link    https://terra.me.uk
 */

require_once dirname(__DIR__) . '/functions.php';

// ---------------------------------------------------------------------------
// Access control
// ---------------------------------------------------------------------------

/**
 * Redirects unauthenticated visitors to the login page.
 * In CMS mode, redirects to the shared CMS login.
 *
 * @return void
 */
function requireLogin(): void
{
    if (!isLoggedIn()) {
        if (defined('CMS_URL')) {
            redirect(CMS_URL . '/login.php');
        } else {
            redirect(SITE_URL . '/login.php');
        }
    }
    // CMS roles: plain users only get public features
    if (defined('CMS_ROOT') && !in_array($_SESSION['role'] ?? '', ['admin', 'editor'], true)) {
        http_response_code(403);
        exit('Access denied: editor privileges required.');
    }
}

// ---------------------------------------------------------------------------
// Flash message helpers (aliases for admin pages)
// ---------------------------------------------------------------------------

// Immediately require a valid login for any file that requires this one.
requireLogin();
