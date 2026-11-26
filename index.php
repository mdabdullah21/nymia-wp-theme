<?php
/**
 * ========================================
 * NYMIA THEME - INDEX TEMPLATE (Main)
 * ========================================
 * Main template file that handles:
 * - User authentication check
 * - Redirects to login if not logged in
 * - Displays dashboard or page content based on route
 * - Includes sidebar navigation
 * - Handles @username search to redirect to user profile
 * 
 * @package Nymia
 * @version 4.0.3
 */

// ========================================
// CHECK: User authentication
// ========================================
// Allow non-logged-in users to see public home page
// They will see subscriber/public content instead of being forced to login

// ========================================
// HANDLE: @username Search
// ========================================
// Check if search query starts with "@" (user search)
$search_query = isset($_GET['s']) ? trim($_GET['s']) : '';
if (!empty($search_query) && strpos($search_query, '@') === 0) {
    // Extract username (remove "@" prefix)
    $username = substr($search_query, 1);
    $username = sanitize_user($username);
    
    if (!empty($username)) {
        // Try to find user by username
        $user = get_user_by('login', $username);
        
        if ($user) {
            // User found - redirect to their profile
            $profile_url = home_url('/profile/?username=' . urlencode($username));
            wp_redirect($profile_url);
            exit;
        } else {
            // User not found - show search results page with message
            // We'll pass a flag to show "User not found" message
            $_GET['user_not_found'] = $username;
        }
    }
}

// ========================================
// DISPLAY CONTENT (Logged in or Public)
// ========================================
get_header(); ?>

<!-- ======================================== -->
<!-- MAIN CONTAINER -->
<!-- ======================================== -->
<div class="nymia-container">
    <?php get_sidebar(); ?>
    
    <div class="nymia-main">
        <?php get_template_part('template-parts/header'); ?>
        
        <div class="nymia-content-wrapper">
            <div class="nymia-content">
                <?php
                // Display dashboard for front page, home, dashboard page or root URL
                $site_path = trim(parse_url(home_url(), PHP_URL_PATH) ?: '', '/');
                $request_uri = isset($_SERVER['REQUEST_URI']) ? $_SERVER['REQUEST_URI'] : '';
                $path = trim(parse_url($request_uri, PHP_URL_PATH) ?: '', '/');
                if ($site_path && strpos($path, $site_path) === 0) {
                    $path = trim(substr($path, strlen($site_path)), '/');
                }
                $is_home_or_dash = is_front_page() || is_home() || is_page('dashboard') || $path === '' || $path === 'dashboard' || $path === 'index.php';

                if ($is_home_or_dash) {
                    if (is_user_logged_in()) {
                        get_template_part('template-parts/dashboard');
                    } else {
                        get_template_part('template-parts/landing-marketplace');
                    }
                } else {
                    // Regular post or page content
                    if (have_posts()) :
                        while (have_posts()) : the_post();
                            get_template_part('template-parts/content', get_post_type());
                        endwhile;
                    else :
                        if (is_user_logged_in()) {
                            get_template_part('template-parts/dashboard');
                        } else {
                            get_template_part('template-parts/landing-marketplace');
                        }
                    endif;
                }
                ?>
            </div>
            
            <?php get_template_part('template-parts/sidebar-right'); ?>
        </div>
    </div>
</div>

<?php get_footer(); ?>
