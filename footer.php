<?php
// Hide entire footer and floating widgets on /messages or messages template
if (is_page('messages') || is_page_template('page-messages.php') || (isset($_SERVER['REQUEST_URI']) && strpos($_SERVER['REQUEST_URI'], '/messages') !== false)) {
    wp_footer();
    echo "\n</body>\n</html>";
    return;
}
?>
<!-- ======================================== -->
<!-- NYMIA THEME - FOOTER TEMPLATE -->
<!-- ========================================
 * Displays the site footer with:
 * - Logo and description
 * - Footer navigation (Platform, Categories, Support, Legal)
 * - Social media links
 * - Copyright information
 * 
 * @package Nymia
 * @version 1.0
 ========================================== -->

<footer class="nymia-footer">
    <div class="nymia-footer-content">
        <!-- Main Navigation Links -->
        <div class="nymia-footer-navigation">
            <!-- Logo and Description -->
            <div class="nymia-footer-brand">
                <div class="nymia-footer-logo">
                    <a href="<?php echo esc_url(home_url('/')); ?>">
                        <?php 
                        $custom_logo_id = get_theme_mod('custom_logo');
                        if ($custom_logo_id && function_exists('wp_get_attachment_image_src')) {
                            $logo_img = wp_get_attachment_image_src($custom_logo_id, 'full');
                            if ($logo_img) {
                                echo '<img src="' . esc_url($logo_img[0]) . '" alt="Aanur Logo" width="140" height="42" loading="lazy" style="max-height: 42px; width: auto;" />';
                            } else {
                                echo '<img src="' . esc_url(get_template_directory_uri() . '/assets/images/nymia-logo.jpg') . '" alt="Aanur Logo" width="140" height="42" loading="lazy" onerror="this.onerror=null; this.src=\'' . esc_url(get_template_directory_uri() . '/assets/images/dashboardLogo-Bt6G_8pS.png') . '\';" />';
                            }
                        } else {
                            echo '<img src="' . esc_url(get_template_directory_uri() . '/assets/images/nymia-logo.jpg') . '" alt="Aanur Logo" width="140" height="42" loading="lazy" onerror="this.onerror=null; this.src=\'' . esc_url(get_template_directory_uri() . '/assets/images/dashboardLogo-Bt6G_8pS.png') . '\';" />';
                        }
                        ?>
                    </a>
                </div>
                <p class="nymia-footer-description"><?php esc_html_e('Connect with vetted top-tier talent, browse professional gigs, and scale your business on Aanur.', 'nymia'); ?></p>
                <?php
                $admin_email_footer = get_option('admin_email', 'support@aanur.com');
                $support_email_footer = (strpos($admin_email_footer, 'aanur') !== false) ? $admin_email_footer : 'support@aanur.com';
                ?>
                <div style="margin-top: 12px; font-size: 13px; color: rgba(255,255,255,0.68); display: flex; flex-direction: column; gap: 4px;">
                    <span>📧 <a href="mailto:<?php echo esc_attr($support_email_footer); ?>" style="color: #FF8A65; text-decoration: none;"><?php echo esc_html($support_email_footer); ?></a></span>
                    <span>🛡️ <?php esc_html_e('100% Escrow-Protected Service Orders', 'nymia'); ?></span>
                </div>
            </div>
            
            <!-- Navigation Columns -->
            <div class="nymia-footer-nav-columns">
                <div class="nymia-footer-nav-column">
                    <h3 class="nymia-footer-column-title">Platform</h3>
                    <ul class="nymia-footer-links">
                        <li><a href="<?php echo home_url('/'); ?>">Home</a></li>
                        <li><a href="<?php echo home_url('/services/'); ?>">Services & Gigs</a></li>
                        <li><a href="<?php echo home_url('/ebook/'); ?>">E-Books</a></li>
                        <li><a href="<?php echo home_url('/create/'); ?>">Create Content</a></li>
                        <li><a href="<?php echo home_url('/profile/'); ?>">My Profile</a></li>
                        <?php if (is_user_logged_in()): ?>
                        <li><a href="<?php echo home_url('/earnings/'); ?>">Earnings</a></li>
                        <?php endif; ?>
                    </ul>
                </div>
                
                <div class="nymia-footer-nav-column">
                    <h3 class="nymia-footer-column-title"><?php esc_html_e('Categories', 'nymia'); ?></h3>
                    <?php if (has_nav_menu('footer-categories')): ?>
                        <?php wp_nav_menu(array('theme_location' => 'footer-categories', 'container' => false, 'menu_class' => 'nymia-footer-links')); ?>
                    <?php else: ?>
                    <ul class="nymia-footer-links">
                        <li><a href="<?php echo esc_url(add_query_arg('category', 'website-development', home_url('/services/'))); ?>"><?php esc_html_e('Web Development', 'nymia'); ?></a></li>
                        <li><a href="<?php echo esc_url(add_query_arg('category', 'wordpress', home_url('/services/'))); ?>"><?php esc_html_e('WordPress & CMS', 'nymia'); ?></a></li>
                        <li><a href="<?php echo esc_url(add_query_arg('category', 'speed-optimization', home_url('/services/'))); ?>"><?php esc_html_e('Speed Optimization', 'nymia'); ?></a></li>
                        <li><a href="<?php echo esc_url(add_query_arg('category', 'ui-ux-design', home_url('/services/'))); ?>"><?php esc_html_e('UI/UX & Branding', 'nymia'); ?></a></li>
                        <li><a href="<?php echo esc_url(add_query_arg('category', 'shopify', home_url('/services/'))); ?>"><?php esc_html_e('Shopify & eCommerce', 'nymia'); ?></a></li>
                        <li><a href="<?php echo esc_url(home_url('/ebook/')); ?>"><?php esc_html_e('E-Books & Guides', 'nymia'); ?></a></li>
                    </ul>
                    <?php endif; ?>
                </div>
                
                <div class="nymia-footer-nav-column">
                    <h3 class="nymia-footer-column-title"><?php esc_html_e('Support', 'nymia'); ?></h3>
                    <?php if (has_nav_menu('footer-support')): ?>
                        <?php wp_nav_menu(array('theme_location' => 'footer-support', 'container' => false, 'menu_class' => 'nymia-footer-links')); ?>
                    <?php else: ?>
                    <ul class="nymia-footer-links">
                        <li><a href="<?php echo esc_url(home_url('/help/')); ?>"><?php esc_html_e('Help Center', 'nymia'); ?></a></li>
                        <li><a href="<?php echo esc_url(home_url('/contact/')); ?>"><?php esc_html_e('Contact Us', 'nymia'); ?></a></li>
                        <li><a href="<?php echo esc_url(home_url('/help/#faq')); ?>"><?php esc_html_e('FAQ', 'nymia'); ?></a></li>
                        <li><a href="<?php echo esc_url(home_url('/policies/#community')); ?>"><?php esc_html_e('Community Guidelines', 'nymia'); ?></a></li>
                        <li><a href="<?php echo esc_url(home_url('/contact/?topic=issue')); ?>"><?php esc_html_e('Report Issue', 'nymia'); ?></a></li>
                    </ul>
                    <?php endif; ?>
                </div>
                
                <div class="nymia-footer-nav-column">
                    <h3 class="nymia-footer-column-title"><?php esc_html_e('Legal', 'nymia'); ?></h3>
                    <ul class="nymia-footer-links">
                        <li><a href="<?php echo esc_url(home_url('/policies/#privacy')); ?>"><?php esc_html_e('Privacy Policy', 'nymia'); ?></a></li>
                        <li><a href="<?php echo esc_url(home_url('/policies/#terms')); ?>"><?php esc_html_e('Terms & Conditions', 'nymia'); ?></a></li>
                        <li><a href="<?php echo esc_url(home_url('/policies/#cookies')); ?>"><?php esc_html_e('Cookie Policy', 'nymia'); ?></a></li>
                        <li><a href="<?php echo esc_url(home_url('/policies/#terms')); ?>"><?php esc_html_e('DMCA Policy', 'nymia'); ?></a></li>
                        <li><a href="<?php echo esc_url(home_url('/policies/#refund')); ?>"><?php esc_html_e('Refund Policy', 'nymia'); ?></a></li>
                    </ul>
                </div>
            </div>
        </div>
        
        <!-- Copyright and Social Icons -->
        <div class="nymia-footer-bottom">
            <p class="nymia-footer-copyright">&copy; <?php echo date('Y'); ?> <?php echo esc_html(get_bloginfo('name') ?: 'Aanur'); ?>. <?php esc_html_e('All rights reserved.', 'nymia'); ?></p>
            <?php
            $social_twitter  = get_theme_mod('aanur_social_twitter');
            $social_linkedin = get_theme_mod('aanur_social_linkedin');
            $social_facebook = get_theme_mod('aanur_social_facebook');
            $social_github   = get_theme_mod('aanur_social_github');
            $social_dribbble = get_theme_mod('aanur_social_dribbble');
            ?>
            <div class="nymia-footer-social-icons">
                <?php if (!empty($social_twitter)): ?>
                <a href="<?php echo esc_url($social_twitter); ?>" target="_blank" rel="noopener noreferrer" class="nymia-social-icon" aria-label="Twitter">
                    <svg viewBox="0 0 24 24" fill="currentColor">
                        <path d="M23 3a10.9 10.9 0 01-3.14 1.53 4.48 4.48 0 00-7.86 3v1A10.66 10.66 0 013 4s-4 9 5 13a11.64 11.64 0 01-7 2c9 5 20 0 20-11.5a4.5 4.5 0 00-.08-.83A7.72 7.72 0 0023 3z"/>
                    </svg>
                </a>
                <?php endif; ?>
                <?php if (!empty($social_linkedin)): ?>
                <a href="<?php echo esc_url($social_linkedin); ?>" target="_blank" rel="noopener noreferrer" class="nymia-social-icon" aria-label="LinkedIn">
                    <svg viewBox="0 0 24 24" fill="currentColor">
                        <path d="M16 8a6 6 0 016 6v7h-4v-7a2 2 0 00-2-2 2 2 0 00-2 2v7h-4v-7a6 6 0 016-6zM2 9h4v12H2z"/>
                        <circle cx="4" cy="4" r="2"/>
                    </svg>
                </a>
                <?php endif; ?>
                <?php if (!empty($social_facebook)): ?>
                <a href="<?php echo esc_url($social_facebook); ?>" target="_blank" rel="noopener noreferrer" class="nymia-social-icon" aria-label="Facebook">
                    <svg viewBox="0 0 24 24" fill="currentColor">
                        <path d="M18 2h-3a5 5 0 00-5 5v3H7v4h3v8h4v-8h3l1-4h-4V7a1 1 0 011-1h3z"/>
                    </svg>
                </a>
                <?php endif; ?>
                <?php if (!empty($social_github)): ?>
                <a href="<?php echo esc_url($social_github); ?>" target="_blank" rel="noopener noreferrer" class="nymia-social-icon" aria-label="GitHub">
                    <svg viewBox="0 0 24 24" fill="currentColor">
                        <path d="M9 19c-5 1.5-5-2.5-7-3m14 6v-3.87a3.37 3.37 0 00-.94-2.61c3.14-.35 6.44-1.54 6.44-7A5.44 5.44 0 0020 4.77 5.07 5.07 0 0019.91 1S18.73.65 16 2.48a13.38 13.38 0 00-7 0C6.27.65 5.09 1 5.09 1A5.07 5.07 0 005 4.77a5.44 5.44 0 00-1.5 3.78c0 5.42 3.3 6.61 6.44 7A3.37 3.37 0 009 18.13V22"/>
                    </svg>
                </a>
                <?php endif; ?>
                <?php if (!empty($social_dribbble)): ?>
                <a href="<?php echo esc_url($social_dribbble); ?>" target="_blank" rel="noopener noreferrer" class="nymia-social-icon" aria-label="Dribbble">
                    <svg viewBox="0 0 24 24" fill="currentColor">
                        <path d="M12 2C6.477 2 2 6.477 2 12s4.477 10 10 10 10-4.477 10-10S17.523 2 12 2zm0 18c-4.418 0-8-3.582-8-8s3.582-8 8-8 8 3.582 8 8-3.582 8-8 8z"/>
                        <path d="M12 6c-3.314 0-6 2.686-6 6s2.686 6 6 6 6-2.686 6-6-2.686-6-6-6zm0 10c-2.209 0-4-1.791-4-4s1.791-4 4-4 4 1.791 4 4-1.791 4-4 4z"/>
                    </svg>
                </a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</footer>

<?php 
// Include followers popup modal if on a page that uses it
if (is_page('profile') || is_page('dashboard') || is_page('audio')) {
    require_once(get_template_directory() . '/followers/templates/followers-popup.php');
}

// Include chat modal (only for logged-in users)
if (is_user_logged_in()) {
    get_template_part('template-parts/chat-modal');
}

// Include become creator modal only for logged-in non-creator users (never expose KYC fields in public HTML)
if (is_user_logged_in() && !current_user_can('edit_posts') && !current_user_can('manage_options')) {
    get_template_part('template-parts/become-creator-modal');
}
?>

<?php wp_footer(); ?>
</body>
</html>
