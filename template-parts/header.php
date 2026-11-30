<?php
/**
 * ========================================
 * NYMIA THEME - HEADER TEMPLATE
 * ========================================
 * Displays the main header with:
 * - Page title
 * - Search bar
 * - User actions (Create, Notifications, Profile)
 * 
 * @package Nymia
 * @version 1.0
 */

// ========================================
// GET CURRENT USER DATA
// ========================================
$current_user = wp_get_current_user();
$user_avatar = get_template_directory_uri() . '/assets/images/profile.png';
$user_name = 'Guest';

// CHECK: If user is logged in, get their avatar and name
if (is_user_logged_in() && $current_user->ID) {
    // GET: User avatar from Gravatar or custom meta
    $avatar_url = get_avatar_url($current_user->ID, array('size' => 40));
    
    // CHECK: If user has uploaded a custom avatar
    $custom_avatar = get_user_meta($current_user->ID, 'custom_avatar', true);
    if ($custom_avatar) {
        $user_avatar = esc_url($custom_avatar);
    } else {
        $user_avatar = $avatar_url;
    }
    
    // GET: User's display name
    $user_name = esc_html($current_user->display_name);
}
?>

<?php
$default_page_title = (is_front_page() || is_page('dashboard')) ? __('Home', 'nymia') : get_the_title();
$page_title = apply_filters('nymia_header_page_title', $default_page_title);
$show_page_title = apply_filters('nymia_show_header_page_title', true, $page_title);
$is_creator_role = current_user_can('edit_posts') || current_user_can('manage_options');
?>

<header class="nymia-header">
    <!-- Mobile Menu Toggle (Header button) -->
    <button type="button" class="nymia-mobile-menu-toggle-header" id="nymiaMobileMenuToggleHeader" aria-label="<?php esc_attr_e('Toggle Menu', 'nymia'); ?>">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="width: 24px; height: 24px;">
            <line x1="3" y1="12" x2="21" y2="12"></line>
            <line x1="3" y1="6" x2="21" y2="6"></line>
            <line x1="3" y1="18" x2="21" y2="18"></line>
        </svg>
    </button>

    <!-- Mobile Site Logo (Shown when sidebar is hidden on tablet/mobile) -->
    <div class="nymia-header-mobile-brand">
        <a href="<?php echo esc_url(home_url('/')); ?>" title="<?php echo esc_attr(get_bloginfo('name', 'display')); ?>" style="display: flex; align-items: center;">
            <?php
            $custom_logo_id = get_theme_mod('custom_logo');
            if ($custom_logo_id && function_exists('wp_get_attachment_image_src')) {
                $logo_img = wp_get_attachment_image_src($custom_logo_id, 'full');
                if ($logo_img) {
                    echo '<img src="' . esc_url($logo_img[0]) . '" alt="' . esc_attr(get_bloginfo('name')) . '" style="max-height: 32px; width: auto;" />';
                } else {
                    echo '<img src="' . esc_url(get_template_directory_uri() . '/assets/images/nymia-logo.jpg') . '" alt="' . esc_attr(get_bloginfo('name')) . '" style="max-height: 32px; width: auto;" onerror="this.onerror=null; this.src=\'' . esc_url(get_template_directory_uri() . '/assets/images/dashboardLogo-Bt6G_8pS.png') . '\';" />';
                }
            } else {
                echo '<img src="' . esc_url(get_template_directory_uri() . '/assets/images/nymia-logo.jpg') . '" alt="' . esc_attr(get_bloginfo('name')) . '" style="max-height: 32px; width: auto;" onerror="this.onerror=null; this.src=\'' . esc_url(get_template_directory_uri() . '/assets/images/dashboardLogo-Bt6G_8pS.png') . '\';" />';
            }
            ?>
        </a>
    </div>

    <!-- Page Title (Desktop only, non-heading element for clean SEO hierarchy) -->
    <?php if ($show_page_title): ?>
        <div class="nymia-page-title nymia-desktop-title"><?php echo esc_html($page_title); ?></div>
    <?php endif; ?>
    
    <!-- Mobile Search Toggle Button -->
    <button type="button" class="nymia-header-search-toggle-btn" id="nymiaSearchToggleBtn" aria-label="<?php esc_attr_e('Open Search', 'nymia'); ?>">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="width: 20px; height: 20px;">
            <circle cx="11" cy="11" r="8"></circle>
            <path d="m21 21-4.35-4.35"></path>
        </svg>
    </button>

    <!-- Search with Live Results -->
    <div class="nymia-header-search-wrapper" id="nymiaHeaderSearchWrapper">
        <form role="search" method="get" class="nymia-header-search" action="<?php echo esc_url(home_url('/')); ?>">
            <label for="nymia-header-search" class="screen-reader-text"><?php esc_html_e('Search', 'nymia'); ?></label>
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <circle cx="11" cy="11" r="8"></circle>
                <path d="m21 21-4.35-4.35"></path>
            </svg>
            <input type="search" id="nymia-header-search" name="s" placeholder="<?php esc_attr_e('Search or @username', 'nymia'); ?>" value="<?php echo get_search_query(); ?>" autocomplete="off" />
        </form>
        <!-- Live Search Results Dropdown -->
        <div id="nymia-live-search-results" class="nymia-live-search-dropdown" style="display: none;">
            <div class="nymia-live-search-loading" style="display: none; padding: 20px; text-align: center; color: rgba(255,255,255,0.6);">
                <?php esc_html_e('Searching...', 'nymia'); ?>
            </div>
            <div class="nymia-live-search-content"></div>
        </div>
    </div>
    
    <!-- Right Actions -->
    <div class="nymia-header-actions">
        <!-- Creator CTA -->
        <?php if (is_user_logged_in()): ?>
            <?php if (current_user_can('edit_posts') || current_user_can('manage_options')): ?>
                <a href="<?php echo esc_url(home_url('/create')); ?>" class="nymia-btn-gradient" aria-label="<?php esc_attr_e('Create new content', 'nymia'); ?>">
                    <?php esc_html_e('Create', 'nymia'); ?>
                </a>
            <?php else: ?>
                <button type="button" class="nymia-btn-gradient" id="nymia-become-creator-btn" aria-label="<?php esc_attr_e('Become a creator', 'nymia'); ?>">
                    <?php esc_html_e('Become a Creator', 'nymia'); ?>
                </button>
            <?php endif; ?>
        <?php endif; ?>
        
        <!-- Notifications (only for logged-in users) -->
        <?php if (is_user_logged_in()): ?>
            <?php get_template_part('notifications/templates/notification-panel'); ?>
        <?php endif; ?>
        
        <!-- Profile / Login -->
        <?php if (is_user_logged_in()): ?>
            <?php $is_subscriber_only = in_array('subscriber', (array) $current_user->roles); ?>
            <?php if ($is_subscriber_only): ?>
            <div class="nymia-profile-menu" style="position: relative;">
                <button type="button" class="nymia-profile-btn" id="nymiaProfileMenuBtn" aria-label="<?php esc_attr_e('Open profile menu', 'nymia'); ?>" title="<?php echo esc_attr($user_name); ?>" style="display: inline-flex; align-items: center; justify-content: center;">
                    <img src="<?php echo esc_url($user_avatar); ?>" alt="<?php echo esc_attr($user_name); ?>" class="nymia-profile-avatar" onerror="this.onerror=null; this.src='<?php echo get_template_directory_uri(); ?>/assets/images/profile.png';" />
                </button>
                <div id="nymiaProfileMenu" class="nymia-profile-dropdown" style="display: none; position: absolute; right: 0; top: calc(100% + 8px); background: #1E1E1E; border: 1px solid rgba(255,255,255,0.1); border-radius: 10px; min-width: 180px; box-shadow: 0 12px 32px rgba(0,0,0,0.3); overflow: hidden; z-index: 1000;">
                    <a href="<?php echo esc_url(home_url('/profile')); ?>" style="display: block; padding: 10px 14px; color: #fff; text-decoration: none; border-bottom: 1px solid rgba(255,255,255,0.08);"><?php esc_html_e('Profile', 'nymia'); ?></a>
                    <a href="<?php echo esc_url(wp_logout_url(home_url('/'))); ?>" style="display: block; padding: 10px 14px; color: #fff; text-decoration: none;"><?php esc_html_e('Logout', 'nymia'); ?></a>
                </div>
            </div>
            <script>
            document.addEventListener('DOMContentLoaded', function() {
                var btn = document.getElementById('nymiaProfileMenuBtn');
                var menu = document.getElementById('nymiaProfileMenu');
                if (!btn || !menu) return;
                btn.addEventListener('click', function(e) {
                    e.stopPropagation();
                    menu.style.display = (menu.style.display === 'none' || menu.style.display === '') ? 'block' : 'none';
                });
                document.addEventListener('click', function(e) {
                    if (menu.style.display === 'block' && !btn.contains(e.target) && !menu.contains(e.target)) {
                        menu.style.display = 'none';
                    }
                });
            });
            </script>
            <?php else: ?>
                <a href="<?php echo esc_url(home_url('/profile')); ?>" class="nymia-profile-btn" aria-label="<?php esc_attr_e('View Profile', 'nymia'); ?>" title="<?php echo esc_attr($user_name); ?>">
                    <img src="<?php echo esc_url($user_avatar); ?>" alt="<?php echo esc_attr($user_name); ?>" class="nymia-profile-avatar" onerror="this.onerror=null; this.src='<?php echo get_template_directory_uri(); ?>/assets/images/profile.png';" />
                </a>
            <?php endif; ?>
        <?php else: ?>
            <!-- Non-logged-in users see login button -->
            <a href="<?php echo esc_url(function_exists('nymia_get_login_url') ? nymia_get_login_url() : home_url('/login/')); ?>" class="nymia-btn-gradient" style="text-decoration: none; display: inline-block; padding: 10px 20px; border-radius: 8px; font-weight: 600;">
                <?php esc_html_e('Sign In', 'nymia'); ?>
            </a>
        <?php endif; ?>
    </div>
</header>

<script>
document.addEventListener('DOMContentLoaded', function() {
    var menuToggle = document.getElementById('nymiaMobileMenuToggleHeader');
    var searchToggle = document.getElementById('nymiaSearchToggleBtn');
    var searchWrapper = document.getElementById('nymiaHeaderSearchWrapper');
    var sidebar = document.querySelector('.nymia-sidebar');

    if (menuToggle && sidebar) {
        menuToggle.addEventListener('click', function(e) {
            e.stopPropagation();
            sidebar.classList.toggle('open');
            document.body.style.overflow = sidebar.classList.contains('open') ? 'hidden' : '';
        });
    }

    if (searchToggle && searchWrapper) {
        searchToggle.addEventListener('click', function(e) {
            e.stopPropagation();
            searchWrapper.classList.toggle('active-mobile-search');
            var searchInput = searchWrapper.querySelector('input[type="search"]');
            if (searchInput && searchWrapper.classList.contains('active-mobile-search')) {
                searchInput.focus();
            }
        });
    }
});
</script>
