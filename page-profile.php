<?php
/**
 * ========================================
 * NYMIA THEME - USER PROFILE PAGE
 * ========================================
 * User profile page template
 * Displays: User info, avatar, cover image, stats, social links
 * Features: Dynamic user data, profile editing, image uploads
 * Includes: Email verification status and alert
 * 
 * @package Nymia
 * @version 1.0
 */

// ========================================
// GET USER DATA (Current or Target User)
// ========================================

// CHECK: If user is logged in
if (!is_user_logged_in()) {
    wp_redirect(home_url('/'));
    exit;
}

// GET: Current logged-in user
$current_logged_in_user = wp_get_current_user();

// GET: Target user from URL parameter (prioritize username, fallback to user_id for backward compatibility)
$viewed_username = isset($_GET['username']) ? sanitize_text_field($_GET['username']) : '';
$viewed_user_id = isset($_GET['user_id']) ? intval($_GET['user_id']) : 0;

// VALIDATE: If viewing another user's profile, check if user exists
if (!empty($viewed_username)) {
    // Try to get user by username (preferred method)
    $target_user = get_user_by('login', $viewed_username);
    if (!$target_user) {
        // User doesn't exist, redirect to own profile
        wp_redirect(home_url('/profile/'));
        exit;
    }
    $profile_user = $target_user;
} elseif ($viewed_user_id > 0) {
    // Fallback: Try to get user by ID (backward compatibility)
    $target_user = get_user_by('ID', $viewed_user_id);
    if (!$target_user) {
        // User doesn't exist, redirect to own profile
        wp_redirect(home_url('/profile/'));
        exit;
    }
    $profile_user = $target_user;
    // REDIRECT: Update URL to use username instead of user_id
    $username = $profile_user->user_login;
    wp_redirect(home_url('/profile/?username=' . urlencode($username)));
    exit;
} else {
    // Viewing own profile
    $profile_user = $current_logged_in_user;
}

// CHECK: If profile user data is valid
if (!$profile_user || !$profile_user->ID) {
    wp_redirect(home_url('/'));
    exit;
}

get_header();

// GET: Basic user information
$full_name = $profile_user->display_name;
$user_login = $profile_user->user_login;
$user_email = $profile_user->user_email;
$user_website = $profile_user->user_url;

// ========================================
// FETCH CUSTOM USER META DATA
// ========================================

// CHECK: If viewing own profile (for editing capabilities)
$is_own_profile = ($profile_user->ID === $current_logged_in_user->ID);

// Resolve phone number dynamically across multiple possible keys
$user_phone = get_user_meta($profile_user->ID, '_nymia_whatsapp_phone', true)
    ?: get_user_meta($profile_user->ID, 'phone', true)
    ?: get_user_meta($profile_user->ID, 'whatsapp', true)
    ?: get_user_meta($profile_user->ID, 'billing_phone', true)
    ?: '';

// Backfill 'phone' if empty but found in other keys
if (!empty($user_phone) && empty(get_user_meta($profile_user->ID, 'phone', true))) {
    update_user_meta($profile_user->ID, 'phone', $user_phone);
}

$user_location = get_user_meta($profile_user->ID, 'location', true) ?: 'Not specified';
$user_description = get_user_meta($profile_user->ID, 'description', true) ?: get_user_meta($profile_user->ID, 'bio', true) ?: 'No bio yet.' . ($is_own_profile ? ' Click "Edit Profile" to add one!' : '');

// Get registration date
$user_registered_date = get_userdata($profile_user->ID)->user_registered;
$user_registered = date_i18n('F j, Y', strtotime($user_registered_date));

// Get user roles
$user_roles_array = $profile_user->roles;
$user_roles = !empty($user_roles_array) ? implode(', ', array_map(function($role) {
    return ucfirst($role);
}, $user_roles_array)) : 'User';

// Get avatar
$user_avatar = get_avatar_url($profile_user->ID, array('size' => 120));
$custom_avatar = get_user_meta($profile_user->ID, 'custom_avatar', true);
if ($custom_avatar) {
    $user_avatar = esc_url($custom_avatar);
}

// Get cover image
$user_cover_image = get_user_meta($profile_user->ID, 'cover_image', true);
$cover_image_style = '';
if ($user_cover_image) {
    $cover_image_style = 'background-image: url(' . esc_url($user_cover_image) . ');';
}

// Get social links
$facebook_url = get_user_meta($profile_user->ID, 'facebook', true);
$twitter_url = get_user_meta($profile_user->ID, 'twitter', true);
$linkedin_url = get_user_meta($profile_user->ID, 'linkedin', true);
$github_url = get_user_meta($profile_user->ID, 'github', true);

// Check email verification status
$email_verified_meta = get_user_meta($profile_user->ID, 'email_verified', true);
$email_verified = ($email_verified_meta === '1' || $email_verified_meta === 1 || $email_verified_meta === true || $email_verified_meta === 'true');
$is_unverified = ($is_own_profile && !$email_verified);

// Check phone verification status
$phone_verified_meta = get_user_meta($profile_user->ID, 'phone_verified', true);
$phone_verified = ($phone_verified_meta === '1' || $phone_verified_meta === 1 || $phone_verified_meta === true || get_user_meta($profile_user->ID, '_nymia_phone_verified', true) === '1');
$is_phone_unverified = ($is_own_profile && !empty($user_phone) && !$phone_verified);

$verification_code = get_user_meta($profile_user->ID, 'verification_code', true);
$verification_expiry = get_user_meta($profile_user->ID, 'verification_expiry', true);

$creator_verified = nymia_is_creator_verified($profile_user->ID);
?>

<div class="nymia-container">
    <?php get_sidebar(); ?>
    
    <div class="nymia-main">
        <?php get_template_part('template-parts/header'); ?>
        
        <div class="nymia-profile-container">
            <!-- Profile Header -->
            <div class="nymia-profile-header">
                <div class="nymia-profile-cover" style="<?php echo $cover_image_style; ?> position: relative; overflow: hidden;">
                    <?php if ($user_cover_image): ?>
                        <img src="<?php echo esc_url($user_cover_image); ?>" alt="<?php echo esc_attr($full_name); ?> Cover" style="width: 100%; height: 100%; object-fit: cover;" />
                    <?php endif; ?>
                    <?php if ($is_own_profile): ?>
                    <input type="file" id="cover_image_upload_profile" accept="image/*" style="display: none;" />
                    <button type="button" class="nymia-cover-upload-btn" onclick="document.getElementById('cover_image_upload_profile').click();" title="<?php esc_attr_e('Change Cover Image', 'nymia'); ?>" style="position: absolute; bottom: 15px; right: 15px; background: rgba(191, 76, 26, 0.9); border: none; color: white; padding: 10px; border-radius: 50%; width: 40px; height: 40px; display: flex; align-items: center; justify-content: center; cursor: pointer; transition: all 0.3s ease; box-shadow: 0 4px 12px rgba(0,0,0,0.3);">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="width: 20px; height: 20px;">
                            <circle cx="12" cy="12" r="3"></circle>
                            <path d="M12 1v6m0 6v6"></path>
                            <path d="m4.93 4.93 4.24 4.24m5.66 5.66 4.24 4.24"></path>
                            <path d="M1 12h6m6 0h6"></path>
                            <path d="m4.93 19.07 4.24-4.24m5.66-5.66 4.24-4.24"></path>
                        </svg>
                    </button>
                    <?php endif; ?>
                </div>
                <div class="nymia-profile-info-header">
                    <div class="nymia-profile-avatar-wrap <?php echo nymia_is_creator_verified($profile_user->ID) ? 'has-creator-badge' : ''; ?>">
                    <img src="<?php echo esc_url($user_avatar); ?>" 
                         alt="<?php echo esc_attr($full_name); ?>" 
                         class="nymia-profile-avatar" 
                         width="120" 
                         height="120"
                         onerror="this.onerror=null; this.src='<?php echo get_template_directory_uri(); ?>/assets/images/profile.png';" />
                    </div>
                    <div class="nymia-profile-name-section">
                        <h1><?php echo esc_html($full_name); ?></h1>
                        <div class="nymia-username-section">
                            <p class="nymia-profile-username">@<?php echo esc_html($user_login); ?></p>
                            <?php if ($email_verified): ?>
                                <div class="nymia-verification-badge nymia-verification-verified" title="<?php esc_attr_e('Email verified', 'nymia'); ?>">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                                        <polyline points="22 4 12 14.01 9 11.01"></polyline>
                                    </svg>
                                    <span><?php esc_html_e('Email verified', 'nymia'); ?></span>
                                </div>
                            <?php elseif ($is_unverified): ?>
                                <div class="nymia-verification-badge nymia-verification-pending" title="<?php esc_attr_e('Email not verified', 'nymia'); ?>">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <circle cx="12" cy="12" r="10"></circle>
                                        <line x1="12" y1="8" x2="12" y2="12"></line>
                                        <line x1="12" y1="16" x2="12.01" y2="16"></line>
                                    </svg>
                                    <span><?php esc_html_e('Email not verified', 'nymia'); ?></span>
                                </div>
                            <?php endif; ?>

                            <?php if (!empty($user_phone)): ?>
                                <?php if ($phone_verified): ?>
                                    <div class="nymia-verification-badge nymia-verification-verified" title="<?php esc_attr_e('Phone verified', 'nymia'); ?>">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                                            <polyline points="22 4 12 14.01 9 11.01"></polyline>
                                        </svg>
                                        <span><?php esc_html_e('Phone verified', 'nymia'); ?></span>
                                    </div>
                                <?php elseif ($is_own_profile): ?>
                                    <div class="nymia-verification-badge nymia-verification-pending" title="<?php esc_attr_e('Phone not verified - click to verify', 'nymia'); ?>" style="cursor: pointer;" onclick="nymia_focus_phone_verification();">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"></path>
                                        </svg>
                                        <span><?php esc_html_e('Phone not verified', 'nymia'); ?></span>
                                    </div>
                                <?php endif; ?>
                            <?php endif; ?>
                            <?php
                            $creator_badge_markup = nymia_get_creator_badge_markup($profile_user->ID, null, 'nymia-creator-badge--inline');
                            if ($creator_badge_markup) {
                                echo wp_kses_post($creator_badge_markup);
                            }
                            ?>
                        </div>
                        
                        <?php
                        // Get follower and following counts
                        $followers_count = nymia_get_followers_count($profile_user->ID);
                        $following_count = nymia_get_following_count($profile_user->ID);
                        ?>
                        
                        <!-- Follower/Following Counts -->
                        <div class="nymia-profile-follow-stats" style="display: flex; gap: 20px; margin-top: 15px;">
                            <div class="nymia-follow-stat" style="cursor: pointer;" onclick="nymiaShowUserList(<?php echo $profile_user->ID; ?>, 'followers', <?php echo $is_own_profile ? 'true' : 'false'; ?>);">
                                <span class="nymia-follow-count" style="font-weight: 600; color: white;"><?php echo number_format($followers_count); ?></span>
                                <span class="nymia-follow-label" style="color: white; font-size: 14px;"><?php esc_html_e('Followers', 'nymia'); ?></span>
                            </div>
                            <div class="nymia-follow-stat" style="cursor: pointer;" onclick="nymiaShowUserList(<?php echo $profile_user->ID; ?>, 'following', <?php echo $is_own_profile ? 'true' : 'false'; ?>);">
                                <span class="nymia-follow-count" style="font-weight: 600; color: white;"><?php echo number_format($following_count); ?></span>
                                <span class="nymia-follow-label" style="color: white; font-size: 14px;"><?php esc_html_e('Following', 'nymia'); ?></span>
                            </div>
                        </div>
                    </div>
                    <div class="nymia-profile-action-buttons">
                        <?php if (!$is_own_profile): ?>
                        <button type="button" class="nymia-messenger-btn" title="Message" onclick="openChat(<?php echo $profile_user->ID; ?>, '<?php echo esc_js($full_name); ?>', '<?php echo esc_js($user_avatar); ?>');">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="width: 20px; height: 20px;">
                                <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path>
                                <line x1="9" y1="10" x2="15" y2="10"></line>
                                <line x1="9" y1="14" x2="15" y2="14"></line>
                            </svg>
                        </button>
                        <?php 
                        // Check if current user is following this profile user
                        $is_following = nymia_is_following($current_logged_in_user->ID, $profile_user->ID);
                        $follow_btn_text = $is_following ? __('Following', 'nymia') : __('Follow', 'nymia');
                        $follow_btn_class = $is_following ? 'following' : '';
                        $profile_username = $profile_user->user_login;
                        ?>
                        <button type="button" class="nymia-follow-btn <?php echo esc_attr($follow_btn_class); ?>" id="followBtn" data-username="<?php echo esc_attr($profile_username); ?>"><?php echo esc_html($follow_btn_text); ?></button>
                        <?php else: ?>
                        <button type="button" class="nymia-edit-profile-btn" id="openEditModal"><?php esc_html_e('Edit Profile', 'nymia'); ?></button>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
            <?php if ($is_own_profile && $is_unverified): ?>
                <!-- Email Verification Alert -->
                <div class="nymia-verify-alert" id="nymia-verify-alert">
                    <div class="nymia-verify-alert-icon">
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                            <polyline points="17 8 12 3 7 8"></polyline>
                            <line x1="12" y1="3" x2="12" y2="15"></line>
                        </svg>
                    </div>
                    <div class="nymia-verify-alert-content">
                        <h3><?php esc_html_e('Verify Your Email Address', 'nymia'); ?></h3>
                        <p><?php printf(esc_html__('We\'ve sent a verification code to %s. Please check your inbox and enter the code below.', 'nymia'), '<strong>' . esc_html($user_email) . '</strong>'); ?></p>
                        
                        <form id="nymia-verify-email-form" method="post" action="<?php echo admin_url('admin-post.php'); ?>">
                            <?php wp_nonce_field('nymia_verify_profile_email', 'nymia_verify_profile_nonce'); ?>
                            <input type="hidden" name="action" value="nymia_verify_profile_email">
                            <input type="hidden" name="user_id" value="<?php echo esc_attr($profile_user->ID); ?>">
                            
                            <div class="nymia-verify-input-group">
                                <input type="text" id="profile_verification_code" name="verification_code" placeholder="<?php esc_attr_e('Enter 6-digit code', 'nymia'); ?>" maxlength="6" pattern="[0-9]{6}" required autocomplete="off">
                                <button type="submit" class="nymia-verify-btn"><?php esc_html_e('Verify Email', 'nymia'); ?></button>
                            </div>
                            
                            <button type="button" class="nymia-resend-code-btn" onclick="nymia_resend_profile_code()">
                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <polyline points="23 4 23 10 17 10"></polyline>
                                    <polyline points="1 20 1 14 7 14"></polyline>
                                    <path d="M20.49 9A9 9 0 0 0 5.64 5.64L1 10m22 4-4.64 4.36A9 9 0 0 1 3.51 15"></path>
                                </svg>
                                <?php esc_html_e('Resend Code', 'nymia'); ?>
                            </button>
                        </form>
                    </div>
                    <button class="nymia-verify-alert-close" onclick="document.getElementById('nymia-verify-alert').remove()">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <line x1="18" y1="6" x2="6" y2="18"></line>
                            <line x1="6" y1="6" x2="18" y2="18"></line>
                        </svg>
                    </button>
                </div>
            <?php endif; ?>

            <?php if ($is_own_profile && $is_phone_unverified && !empty($user_phone)): ?>
                <!-- Phone / WhatsApp Verification Alert -->
                <div class="nymia-verify-alert nymia-verify-alert-phone" id="nymia-verify-phone-alert">
                    <div class="nymia-verify-alert-icon">
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"></path>
                        </svg>
                    </div>
                    <div class="nymia-verify-alert-content">
                        <h3><?php esc_html_e('Verify Your WhatsApp / Phone Number', 'nymia'); ?></h3>
                        <p><?php printf(esc_html__('Verify your number %s. Click "Send Verification Code" to receive your 6-digit code, then enter it below.', 'nymia'), '<strong>' . esc_html($user_phone) . '</strong>'); ?></p>
                        
                        <form id="nymia-verify-phone-form" method="post" action="<?php echo admin_url('admin-ajax.php'); ?>">
                            <input type="hidden" name="action" value="nymia_verify_profile_phone">
                            <input type="hidden" name="user_id" value="<?php echo esc_attr($profile_user->ID); ?>">
                            <input type="hidden" name="nonce" value="<?php echo wp_create_nonce('nymia_verify_phone_action'); ?>">
                            
                            <div class="nymia-verify-input-group">
                                <input type="text" id="profile_phone_verification_code" name="phone_code" placeholder="<?php esc_attr_e('Enter 6-digit code', 'nymia'); ?>" maxlength="6" pattern="[0-9]{6}" required autocomplete="off">
                                <button type="submit" class="nymia-verify-btn" id="nymia-verify-phone-btn"><?php esc_html_e('Verify Phone', 'nymia'); ?></button>
                            </div>
                            
                            <button type="button" class="nymia-resend-code-btn" id="nymia-send-phone-code-btn" onclick="nymia_send_phone_code()">
                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <polyline points="23 4 23 10 17 10"></polyline>
                                    <polyline points="1 20 1 14 7 14"></polyline>
                                    <path d="M20.49 9A9 9 0 0 0 5.64 5.64L1 10m22 4-4.64 4.36A9 9 0 0 1 3.51 15"></path>
                                </svg>
                                <span><?php esc_html_e('Send Verification Code', 'nymia'); ?></span>
                            </button>
                        </form>
                    </div>
                    <button class="nymia-verify-alert-close" onclick="document.getElementById('nymia-verify-phone-alert').remove()">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <line x1="18" y1="6" x2="6" y2="18"></line>
                            <line x1="6" y1="6" x2="18" y2="18"></line>
                        </svg>
                    </button>
                </div>
            <?php endif; ?>

            <!-- Profile Content -->
            <div class="nymia-profile-content">
                <!-- About Section -->
                <div class="nymia-profile-card">
                    <h2><?php esc_html_e('About', 'nymia'); ?></h2>
                    <div class="nymia-profile-about">
                        <p><?php echo esc_html($user_description); ?></p>
                    </div>
                </div>

                <!-- Personal Information -->
                <div class="nymia-profile-card">
                    <h2><?php esc_html_e('Personal Information', 'nymia'); ?></h2>
                    <div class="nymia-profile-details">
                        <div class="nymia-profile-detail-item">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                                <circle cx="12" cy="7" r="4"></circle>
                            </svg>
                            <div>
                                <span class="nymia-detail-label"><?php esc_html_e('Full Name', 'nymia'); ?></span>
                                <span class="nymia-detail-value"><?php echo esc_html($full_name); ?></span>
                            </div>
                        </div>

                        <div class="nymia-profile-detail-item">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"></path>
                                <circle cx="9" cy="7" r="4"></circle>
                                <path d="M22 21v-2a4 4 0 0 0-3-3.87"></path>
                                <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
                            </svg>
                            <div>
                                <span class="nymia-detail-label"><?php esc_html_e('Username', 'nymia'); ?></span>
                                <span class="nymia-detail-value"><?php echo esc_html($user_login); ?></span>
                            </div>
                        </div>

                        <div class="nymia-profile-detail-item">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"></path>
                                <polyline points="22,6 12,13 2,6"></polyline>
                            </svg>
                            <div style="flex: 1; min-width: 0;">
                                <span class="nymia-detail-label"><?php esc_html_e('Email', 'nymia'); ?></span>
                                <div style="display: flex; align-items: center; justify-content: space-between; gap: 8px; flex-wrap: wrap; margin-top: 2px;">
                                    <span class="nymia-detail-value" style="word-break: break-all;"><?php echo esc_html($user_email); ?></span>
                                    <?php if ($email_verified): ?>
                                        <span class="nymia-badge-status-pill nymia-pill-green">✓ <?php esc_html_e('Verified', 'nymia'); ?></span>
                                    <?php elseif ($is_own_profile): ?>
                                        <button type="button" class="nymia-btn-verify-trigger" onclick="document.getElementById('profile_verification_code')?.focus(); document.getElementById('nymia-verify-alert')?.scrollIntoView({behavior: 'smooth'});">
                                            <?php esc_html_e('Verify Email', 'nymia'); ?>
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>

                        <div class="nymia-profile-detail-item">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"></path>
                            </svg>
                            <div style="flex: 1; min-width: 0;">
                                <span class="nymia-detail-label"><?php esc_html_e('Phone / WhatsApp', 'nymia'); ?></span>
                                <div style="display: flex; align-items: center; justify-content: space-between; gap: 8px; flex-wrap: wrap; margin-top: 2px;">
                                    <span class="nymia-detail-value"><?php echo !empty($user_phone) ? esc_html($user_phone) : esc_html__('No phone added', 'nymia'); ?></span>
                                    <?php if (!empty($user_phone) && $phone_verified): ?>
                                        <span class="nymia-badge-status-pill nymia-pill-green">✓ <?php esc_html_e('Verified', 'nymia'); ?></span>
                                    <?php elseif (!empty($user_phone) && $is_own_profile): ?>
                                        <button type="button" class="nymia-btn-verify-trigger" onclick="nymia_focus_phone_verification();">
                                            <?php esc_html_e('Verify Phone', 'nymia'); ?>
                                        </button>
                                    <?php elseif (empty($user_phone) && $is_own_profile): ?>
                                        <button type="button" class="nymia-btn-verify-trigger" onclick="document.getElementById('openEditModal')?.click();">
                                            <?php esc_html_e('+ Add Phone', 'nymia'); ?>
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>

                        <div class="nymia-profile-detail-item">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path>
                                <circle cx="12" cy="10" r="3"></circle>
                            </svg>
                            <div>
                                <span class="nymia-detail-label"><?php esc_html_e('Location', 'nymia'); ?></span>
                                <span class="nymia-detail-value"><?php echo esc_html($user_location); ?></span>
                            </div>
                        </div>

                        <div class="nymia-profile-detail-item">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                                <line x1="16" y1="2" x2="16" y2="6"></line>
                                <line x1="8" y1="2" x2="8" y2="6"></line>
                                <line x1="3" y1="10" x2="21" y2="10"></line>
                            </svg>
                            <div>
                                <span class="nymia-detail-label"><?php esc_html_e('Joined', 'nymia'); ?></span>
                                <span class="nymia-detail-value"><?php echo esc_html($user_registered); ?></span>
                            </div>
                        </div>

                        <div class="nymia-profile-detail-item">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
                            </svg>
                            <div>
                                <span class="nymia-detail-label"><?php esc_html_e('Role', 'nymia'); ?></span>
                                <span class="nymia-detail-value"><?php echo esc_html($user_roles); ?></span>
                            </div>
                        </div>

                        <?php if ($user_website): ?>
                        <div class="nymia-profile-detail-item">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <circle cx="12" cy="12" r="10"></circle>
                                <line x1="2" y1="12" x2="22" y2="12"></line>
                                <path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"></path>
                            </svg>
                            <div>
                                <span class="nymia-detail-label"><?php esc_html_e('Website', 'nymia'); ?></span>
                                <span class="nymia-detail-value"><a href="<?php echo esc_url($user_website); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html($user_website); ?></a></span>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Stats Section -->
                <div class="nymia-profile-card">
                    <h2><?php esc_html_e('Statistics', 'nymia'); ?></h2>
                    <div class="nymia-profile-stats">
                        <div class="nymia-stat-item" style="cursor: pointer;" onclick="nymiaShowUserList(<?php echo $profile_user->ID; ?>, 'followers', <?php echo $is_own_profile ? 'true' : 'false'; ?>);">
                            <div class="nymia-stat-icon">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"></path>
                                    <circle cx="9" cy="7" r="4"></circle>
                                    <path d="M22 21v-2a4 4 0 0 0-3-3.87"></path>
                                    <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
                                </svg>
                            </div>
                            <div class="nymia-stat-content">
                                <?php
                                // Get real follower count
                                $followers_count = nymia_get_followers_count($profile_user->ID);
                                ?>
                                <span class="nymia-stat-value"><?php echo number_format($followers_count); ?></span>
                                <span class="nymia-stat-label"><?php esc_html_e('Followers', 'nymia'); ?></span>
                            </div>
                        </div>

                        <div class="nymia-stat-item" style="cursor: pointer;" onclick="nymiaShowUserList(<?php echo $profile_user->ID; ?>, 'following', <?php echo $is_own_profile ? 'true' : 'false'; ?>);">
                            <div class="nymia-stat-icon">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                                    <circle cx="9" cy="7" r="4"></circle>
                                    <path d="M23 21v-2a4 4 0 0 0-3-3.87"></path>
                                    <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
                                </svg>
                            </div>
                            <div class="nymia-stat-content">
                                <?php
                                // Get real following count
                                $following_count = nymia_get_following_count($profile_user->ID);
                                ?>
                                <span class="nymia-stat-value" style="cursor: pointer;" onclick="nymiaShowUserList(<?php echo $profile_user->ID; ?>, 'following', <?php echo $is_own_profile ? 'true' : 'false'; ?>);"><?php echo number_format($following_count); ?></span>
                                <span class="nymia-stat-label" style="cursor: pointer;" onclick="nymiaShowUserList(<?php echo $profile_user->ID; ?>, 'following', <?php echo $is_own_profile ? 'true' : 'false'; ?>);"><?php esc_html_e('Following', 'nymia'); ?></span>
                            </div>
                        </div>

                        <?php
                        // Get Posts Count (social posts by this user)
                        $posts_count = 0;
                        $posts_query = new WP_Query(array(
                            'post_type' => 'nymia_social_post',
                            'post_status' => 'publish',
                            'author' => $profile_user->ID,
                            'posts_per_page' => -1,
                            'fields' => 'ids'
                        ));
                        if ($posts_query) {
                            $posts_count = $posts_query->found_posts;
                        }
                        
                        // Get Favorites Count (liked posts + bookmarked ebooks)
                        $favorites_count = 0;
                        $liked_posts = get_user_meta($profile_user->ID, '_nymia_liked_posts', true);
                        if (is_array($liked_posts)) {
                            $favorites_count += count($liked_posts);
                        }
                        $bookmarked_ebooks = get_user_meta($profile_user->ID, '_nymia_ebook_bookmarks', true);
                        if (is_array($bookmarked_ebooks)) {
                            $favorites_count += count($bookmarked_ebooks);
                        }
                        ?>
                        <div class="nymia-stat-item">
                            <div class="nymia-stat-icon">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                                    <polyline points="14,2 14,8 20,8"></polyline>
                                </svg>
                            </div>
                            <div class="nymia-stat-content">
                                <span class="nymia-stat-value"><?php echo number_format($posts_count); ?></span>
                                <span class="nymia-stat-label"><?php esc_html_e('Posts', 'nymia'); ?></span>
                            </div>
                        </div>

                        <div class="nymia-stat-item">
                            <div class="nymia-stat-icon">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"></polygon>
                                </svg>
                            </div>
                            <div class="nymia-stat-content">
                                <span class="nymia-stat-value"><?php echo number_format($favorites_count); ?></span>
                                <span class="nymia-stat-label"><?php esc_html_e('Favorites', 'nymia'); ?></span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Social Links -->
                <div class="nymia-profile-card">
                    <h2><?php esc_html_e('Social Links', 'nymia'); ?></h2>
                    <div class="nymia-profile-social">
                        <?php if ($facebook_url): ?>
                        <a href="<?php echo esc_url($facebook_url); ?>" target="_blank" class="nymia-social-link">
                            <svg viewBox="0 0 24 24" fill="currentColor">
                                <path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z"/>
                            </svg>
                            <span>Facebook</span>
                        </a>
                        <?php endif; ?>
                        
                        <?php if ($twitter_url): ?>
                        <a href="<?php echo esc_url($twitter_url); ?>" target="_blank" class="nymia-social-link">
                            <svg viewBox="0 0 24 24" fill="currentColor">
                                <path d="M23.953 4.57a10 10 0 01-2.825.775 4.958 4.958 0 002.163-2.723c-.951.555-2.005.959-3.127 1.184a4.92 4.92 0 00-8.384 4.482C7.69 8.095 4.067 6.13 1.64 3.162a4.822 4.822 0 00-.666 2.475c0 1.71.87 3.213 2.188 4.096a4.904 4.904 0 01-2.228-.616v.06a4.923 4.923 0 003.946 4.827 4.996 4.996 0 01-2.212.085 4.936 4.936 0 004.604 3.417 9.867 9.867 0 01-6.102 2.105c-.39 0-.779-.023-1.17-.067a13.995 13.995 0 007.557 2.209c9.053 0 13.998-7.496 13.998-13.985 0-.21 0-.42-.015-.63A9.935 9.935 0 0024 4.59z"/>
                            </svg>
                            <span>Twitter</span>
                        </a>
                        <?php endif; ?>
                        
                        <?php if ($linkedin_url): ?>
                        <a href="<?php echo esc_url($linkedin_url); ?>" target="_blank" class="nymia-social-link">
                            <svg viewBox="0 0 24 24" fill="currentColor">
                                <path d="M20.447 20.452h-3.554v-5.569c0-1.328-.027-3.037-1.852-3.037-1.853 0-2.136 1.445-2.136 2.939v5.667H9.351V9h3.414v1.561h.046c.477-.9 1.637-1.85 3.37-1.85 3.601 0 4.267 2.37 4.267 5.455v6.286zM5.337 7.433c-1.144 0-2.063-.926-2.063-2.065 0-1.138.92-2.063 2.063-2.063 1.14 0 2.064.925 2.064 2.063 0 1.139-.925 2.065-2.064 2.065zm1.782 13.019H3.555V9h3.564v11.452zM22.225 0H1.771C.792 0 0 .774 0 1.729v20.542C0 23.227.792 24 1.771 24h20.451C23.2 24 24 23.227 24 22.271V1.729C24 .774 23.2 0 22.222 0h.003z"/>
                            </svg>
                            <span>LinkedIn</span>
                        </a>
                        <?php endif; ?>
                        
                        <?php if ($github_url): ?>
                        <a href="<?php echo esc_url($github_url); ?>" target="_blank" class="nymia-social-link">
                            <svg viewBox="0 0 24 24" fill="currentColor">
                                <path d="M12 0c-6.626 0-12 5.373-12 12 0 5.302 3.438 9.8 8.207 11.387.599.111.793-.261.793-.577v-2.234c-3.338.726-4.033-1.416-4.033-1.416-.546-1.387-1.333-1.756-1.333-1.756-1.089-.745.083-.729.083-.729 1.205.084 1.839 1.237 1.839 1.237 1.07 1.834 2.807 1.304 3.492.997.107-.775.418-1.305.762-1.604-2.665-.305-5.467-1.334-5.467-5.931 0-1.311.469-2.381 1.236-3.221-.124-.303-.535-1.524.117-3.176 0 0 1.008-.322 3.301 1.23.957-.266 1.983-.399 3.003-.404 1.02.005 2.047.138 3.006.404 2.291-1.552 3.297-1.23 3.297-1.23.653 1.653.242 2.874.118 3.176.77.84 1.235 1.911 1.235 3.221 0 4.609-2.807 5.624-5.479 5.921.43.372.823 1.102.823 2.222v3.293c0 .319.192.694.801.576 4.765-1.589 8.199-6.086 8.199-11.386 0-6.627-5.373-12-12-12z"/>
                            </svg>
                            <span>GitHub</span>
                        </a>
                        <?php endif; ?>
                        
                        <?php if (!$facebook_url && !$twitter_url && !$linkedin_url && !$github_url): ?>
                        <p style="color: #999; margin: 0;"><?php esc_html_e('No social links added yet.', 'nymia'); ?></p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- ======================================== -->
<!-- EDIT PROFILE MODAL (Only for own profile) -->
<!-- ======================================== -->
<?php if ($is_own_profile): ?>
<div id="editProfileModal" class="nymia-modal">
    <div class="nymia-modal-content">
        <div class="nymia-modal-header">
            <h2><?php esc_html_e('Edit Profile', 'nymia'); ?></h2>
            <button type="button" class="nymia-modal-close" id="closeEditModal">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <line x1="18" y1="6" x2="6" y2="18"></line>
                    <line x1="6" y1="6" x2="18" y2="18"></line>
                </svg>
            </button>
        </div>
        
        <form id="editProfileForm" class="nymia-edit-profile-form">
            <!-- Profile Picture Upload -->
            <div class="nymia-form-group">
                <label><?php esc_html_e('Profile Picture', 'nymia'); ?></label>
                <div style="display: flex; align-items: center; gap: 15px;">
                    <img id="profile_preview" src="<?php echo esc_url($user_avatar); ?>" alt="Profile Preview" style="width: 80px; height: 80px; border-radius: 50%; object-fit: cover; border: 2px solid rgba(255,255,255,0.1);" />
                    <div>
                        <input type="file" id="profile_avatar" name="profile_avatar" accept="image/*" style="display: none;" />
                        <button type="button" class="nymia-btn-outline" onclick="document.getElementById('profile_avatar').click();">
                            <?php esc_html_e('Change Picture', 'nymia'); ?>
                        </button>
                        <p class="description" style="margin-top: 5px; color: #999; font-size: 0.9rem;">JPG, PNG or GIF (max. 2MB)</p>
                    </div>
                </div>
            </div>
            
            <!-- Cover Picture Upload -->
            <div class="nymia-form-group">
                <label><?php esc_html_e('Cover Picture', 'nymia'); ?></label>
                <div style="position: relative;">
                    <div id="cover_preview" style="width: 100%; height: 200px; background: <?php echo $user_cover_image ? 'url(' . esc_url($user_cover_image) . ')' : 'linear-gradient(135deg, #1E1E1E 0%, #141414 100%)'; ?>; background-size: cover; background-position: center; border-radius: 8px; border: 2px dashed rgba(255,255,255,0.2); display: flex; align-items: center; justify-content: center; cursor: pointer;" onclick="document.getElementById('cover_image').click();">
                        <?php if ($user_cover_image): ?>
                            <img src="<?php echo esc_url($user_cover_image); ?>" alt="Cover Preview" style="width: 100%; height: 100%; object-fit: cover; border-radius: 6px;" />
                        <?php else: ?>
                            <div style="text-align: center; color: #999;">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width: 48px; height: 48px; margin: 0 auto 10px;">
                                    <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                                    <polyline points="17 8 12 3 7 8"></polyline>
                                    <line x1="12" y1="3" x2="12" y2="15"></line>
                                </svg>
                                <p><?php esc_html_e('Click to upload cover image', 'nymia'); ?></p>
                            </div>
                        <?php endif; ?>
                    </div>
                    <input type="file" id="cover_image" name="cover_image" accept="image/*" style="display: none;" />
                    <?php if ($user_cover_image): ?>
                        <button type="button" class="nymia-btn-outline" style="margin-top: 10px; width: 100%;" onclick="document.getElementById('cover_image').click();">
                            <?php esc_html_e('Change Cover Image', 'nymia'); ?>
                        </button>
                    <?php endif; ?>
                </div>
            </div>
            
            <div class="nymia-form-row">
                <div class="nymia-form-group">
                    <label for="edit_full_name"><?php esc_html_e('Full Name', 'nymia'); ?></label>
                    <input type="text" id="edit_full_name" name="display_name" value="<?php echo esc_attr($full_name); ?>" required />
                </div>
                
                <div class="nymia-form-group">
                    <label for="edit_username"><?php esc_html_e('Username', 'nymia'); ?></label>
                    <input type="text" id="edit_username" name="user_login" value="<?php echo esc_attr($user_login); ?>" disabled />
                    <p class="description" style="margin-top: 5px; color: #999; font-size: 0.9rem;"><?php esc_html_e('Username cannot be changed', 'nymia'); ?></p>
                </div>
            </div>
            
            <div class="nymia-form-row">
                <div class="nymia-form-group">
                    <label for="edit_email"><?php esc_html_e('Email', 'nymia'); ?></label>
                    <input type="email" id="edit_email" name="user_email" value="<?php echo esc_attr($user_email); ?>" required />
                </div>
                
                <div class="nymia-form-group">
                    <label for="edit_phone"><?php esc_html_e('Phone / WhatsApp', 'nymia'); ?></label>
                    <input type="tel" id="edit_phone" name="phone" value="<?php echo esc_attr($user_phone); ?>" placeholder="+1234567890" />
                </div>
            </div>
            
            <div class="nymia-form-row">
                <div class="nymia-form-group">
                    <label for="edit_location"><?php esc_html_e('Location', 'nymia'); ?></label>
                    <input type="text" id="edit_location" name="location" value="<?php echo esc_attr($user_location); ?>" />
                </div>
                
                <div class="nymia-form-group">
                    <label for="edit_website"><?php esc_html_e('Website', 'nymia'); ?></label>
                    <input type="url" id="edit_website" name="user_url" value="<?php echo esc_attr($user_website); ?>" />
                </div>
            </div>
            
            <div class="nymia-form-group">
                <label for="edit_bio"><?php esc_html_e('Bio', 'nymia'); ?></label>
                <textarea id="edit_bio" name="description" rows="4"><?php echo esc_textarea($user_description); ?></textarea>
            </div>
            
            <div class="nymia-form-row">
                <div class="nymia-form-group">
                    <label for="edit_facebook"><?php esc_html_e('Facebook URL', 'nymia'); ?></label>
                    <input type="url" id="edit_facebook" name="facebook" value="<?php echo esc_attr($facebook_url); ?>" placeholder="https://facebook.com/username" />
                </div>
                
                <div class="nymia-form-group">
                    <label for="edit_twitter"><?php esc_html_e('Twitter URL', 'nymia'); ?></label>
                    <input type="url" id="edit_twitter" name="twitter" value="<?php echo esc_attr($twitter_url); ?>" placeholder="https://twitter.com/username" />
                </div>
            </div>
            
            <div class="nymia-form-row">
                <div class="nymia-form-group">
                    <label for="edit_linkedin"><?php esc_html_e('LinkedIn URL', 'nymia'); ?></label>
                    <input type="url" id="edit_linkedin" name="linkedin" value="<?php echo esc_attr($linkedin_url); ?>" placeholder="https://linkedin.com/in/username" />
                </div>
                
                <div class="nymia-form-group">
                    <label for="edit_github"><?php esc_html_e('GitHub URL', 'nymia'); ?></label>
                    <input type="url" id="edit_github" name="github" value="<?php echo esc_attr($github_url); ?>" placeholder="https://github.com/username" />
                </div>
            </div>
            
            <div class="nymia-modal-footer">
                <button type="button" class="nymia-btn-outline" id="cancelEdit"><?php esc_html_e('Cancel', 'nymia'); ?></button>
                <button type="submit" class="nymia-btn-gradient"><?php esc_html_e('Save Changes', 'nymia'); ?></button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const modal = document.getElementById('editProfileModal');
    const openBtn = document.getElementById('openEditModal');
    const closeBtn = document.getElementById('closeEditModal');
    const cancelBtn = document.getElementById('cancelEdit');
    const form = document.getElementById('editProfileForm');
    
    // Edit Profile button handler
    if (openBtn) {
        openBtn.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            
            if (modal) {
                modal.classList.add('active');
                document.body.style.overflow = 'hidden';
            } else {
                console.error('Edit Profile modal not found');
                alert('Edit Profile modal not found. Please refresh the page.');
            }
        });
    }
    
    if (modal) {
        
        // Close modal function
        function closeModal() {
            modal.classList.remove('active');
            document.body.style.overflow = '';
        }
        
        // Close button
        if (closeBtn) {
            closeBtn.addEventListener('click', closeModal);
        }
        
        // Cancel button
        if (cancelBtn) {
            cancelBtn.addEventListener('click', closeModal);
        }
        
        // Close on outside click
        modal.addEventListener('click', function(e) {
            if (e.target === modal) {
                closeModal();
            }
        });
        
        // Profile picture preview
        const profileAvatar = document.getElementById('profile_avatar');
        const profilePreview = document.getElementById('profile_preview');
        
        if (profileAvatar && profilePreview) {
            profileAvatar.addEventListener('change', function(e) {
                const file = e.target.files[0];
                if (file) {
                    const reader = new FileReader();
                    reader.onload = function(e) {
                        profilePreview.src = e.target.result;
                    };
                    reader.readAsDataURL(file);
                }
            });
        }
        
        // Cover image preview in modal
        const coverImage = document.getElementById('cover_image');
        const coverPreview = document.getElementById('cover_preview');
        
        if (coverImage && coverPreview) {
            coverImage.addEventListener('change', function(e) {
                const file = e.target.files[0];
                if (file) {
                    const reader = new FileReader();
                    reader.onload = function(e) {
                        coverPreview.innerHTML = '<img src="' + e.target.result + '" alt="Cover Preview" style="width: 100%; height: 100%; object-fit: cover; border-radius: 6px;" />';
                    };
                    reader.readAsDataURL(file);
                }
            });
        }
        
        // Cover image upload from profile page
        const coverImageUploadProfile = document.getElementById('cover_image_upload_profile');
        
        if (coverImageUploadProfile) {
            coverImageUploadProfile.addEventListener('change', function(e) {
                const file = e.target.files[0];
                if (file) {
                    // Upload immediately
                    const formData = new FormData();
                    formData.append('action', 'nymia_update_profile');
                    formData.append('nonce', '<?php echo wp_create_nonce("nymia_profile_update"); ?>');
                    formData.append('cover_image', file);
                    
                    fetch('<?php echo admin_url('admin-ajax.php'); ?>', {
                        method: 'POST',
                        body: formData
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            location.reload();
                        } else {
                            alert('Failed to upload cover image. Please try again.');
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        alert('An error occurred. Please try again.');
                    });
                }
            });
        }
        
        // Handle form submission
        if (form) {
            form.addEventListener('submit', function(e) {
                e.preventDefault();
                
                // Get form data
                const formData = new FormData(form);
                formData.append('action', 'nymia_update_profile');
                formData.append('nonce', '<?php echo wp_create_nonce("nymia_profile_update"); ?>');
                
                // Disable submit button
                const submitBtn = form.querySelector('button[type="submit"]');
                const originalText = submitBtn.textContent;
                submitBtn.disabled = true;
                submitBtn.textContent = '<?php esc_html_e('Saving...', 'nymia'); ?>';
                
                // Send AJAX request
                fetch('<?php echo admin_url('admin-ajax.php'); ?>', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        // Show success message
                        alert('<?php esc_html_e('Profile updated successfully!', 'nymia'); ?>');
                        
                        // Close modal
                        closeModal();
                        
                        // Reload page to show updated data
                        location.reload();
                    } else {
                        alert(data.data.message || '<?php esc_html_e('Failed to update profile', 'nymia'); ?>');
                        submitBtn.disabled = false;
                        submitBtn.textContent = originalText;
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('<?php esc_html_e('An error occurred. Please try again.', 'nymia'); ?>');
                    submitBtn.disabled = false;
                    submitBtn.textContent = originalText;
                });
            });
        }
    }
    
    // Email verification functionality
    const verifyEmailForm = document.getElementById('nymia-verify-email-form');
    if (verifyEmailForm) {
        verifyEmailForm.addEventListener('submit', function(e) {
            e.preventDefault();
            
            const codeInput = document.getElementById('profile_verification_code');
            if (!codeInput || codeInput.value.trim().length !== 6) {
                alert('<?php esc_html_e('Please enter a valid 6-digit verification code.', 'nymia'); ?>');
                return;
            }
            
            const submitBtn = this.querySelector('button[type="submit"]');
            const originalText = submitBtn.textContent;
            submitBtn.disabled = true;
            submitBtn.textContent = '<?php esc_html_e('Verifying...', 'nymia'); ?>';
            
            const formData = new FormData(this);
            formData.append('action', 'nymia_verify_profile_email');
            
            fetch('<?php echo admin_url("admin-ajax.php"); ?>', {
                method: 'POST',
                body: formData,
                headers: {
                    'Accept': 'application/json'
                }
            })
            .then(response => response.json())
            .then(data => {
                if (data && data.success) {
                    alert(data.data && data.data.message ? data.data.message : '<?php esc_html_e('Email verified successfully!', 'nymia'); ?>');
                    location.reload();
                } else {
                    const msg = (data && data.data && data.data.message) ? data.data.message : '<?php esc_html_e('Invalid or expired verification code. Please try again.', 'nymia'); ?>';
                    alert(msg);
                    submitBtn.disabled = false;
                    submitBtn.textContent = originalText;
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('<?php esc_html_e('An error occurred during verification. Please try again.', 'nymia'); ?>');
                submitBtn.disabled = false;
                submitBtn.textContent = originalText;
            });
        });
    }

    // Phone / WhatsApp verification functionality
    const verifyPhoneForm = document.getElementById('nymia-verify-phone-form');
    if (verifyPhoneForm) {
        verifyPhoneForm.addEventListener('submit', function(e) {
            e.preventDefault();
            
            const codeInput = document.getElementById('profile_phone_verification_code');
            if (!codeInput || codeInput.value.trim().length !== 6) {
                alert('<?php esc_html_e('Please enter the 6-digit phone verification code.', 'nymia'); ?>');
                return;
            }
            
            const submitBtn = document.getElementById('nymia-verify-phone-btn') || this.querySelector('button[type="submit"]');
            const originalText = submitBtn.textContent;
            submitBtn.disabled = true;
            submitBtn.textContent = '<?php esc_html_e('Verifying...', 'nymia'); ?>';
            
            const formData = new FormData(this);
            formData.append('action', 'nymia_verify_profile_phone');
            formData.append('nonce', '<?php echo wp_create_nonce("nymia_verify_phone_action"); ?>');
            formData.append('user_id', '<?php echo esc_js($profile_user->ID); ?>');
            
            fetch('<?php echo admin_url("admin-ajax.php"); ?>', {
                method: 'POST',
                body: formData,
                headers: {
                    'Accept': 'application/json'
                }
            })
            .then(response => response.json())
            .then(data => {
                if (data && data.success) {
                    alert(data.data && data.data.message ? data.data.message : '<?php esc_html_e('Phone number verified successfully!', 'nymia'); ?>');
                    location.reload();
                } else {
                    const msg = (data && data.data && data.data.message) ? data.data.message : '<?php esc_html_e('Invalid or expired phone verification code.', 'nymia'); ?>';
                    alert(msg);
                    submitBtn.disabled = false;
                    submitBtn.textContent = originalText;
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('<?php esc_html_e('An error occurred during phone verification.', 'nymia'); ?>');
                submitBtn.disabled = false;
                submitBtn.textContent = originalText;
            });
        });
    }
});

// Function to focus on phone verification
function nymia_focus_phone_verification() {
    const alertBox = document.getElementById('nymia-verify-phone-alert');
    if (alertBox) {
        alertBox.scrollIntoView({ behavior: 'smooth' });
        document.getElementById('profile_phone_verification_code')?.focus();
    } else {
        nymia_send_phone_code();
    }
}

// Function to send phone verification code
function nymia_send_phone_code() {
    const sendBtn = document.getElementById('nymia-send-phone-code-btn');
    const originalHtml = sendBtn ? sendBtn.innerHTML : '';
    if (sendBtn) {
        sendBtn.disabled = true;
        sendBtn.innerHTML = '<span><?php esc_html_e('Sending Code...', 'nymia'); ?></span>';
    }
    
    const formData = new FormData();
    formData.append('action', 'nymia_send_profile_phone_code');
    formData.append('nonce', '<?php echo wp_create_nonce("nymia_verify_phone_action"); ?>');
    formData.append('user_id', '<?php echo esc_js($profile_user->ID); ?>');
    
    fetch('<?php echo admin_url("admin-ajax.php"); ?>', {
        method: 'POST',
        body: formData,
        headers: {
            'Accept': 'application/json'
        }
    })
    .then(r => r.json())
    .then(data => {
        if (data && data.success) {
            alert(data.data && data.data.message ? data.data.message : '<?php esc_html_e('Verification code sent!', 'nymia'); ?>');
            const alertBox = document.getElementById('nymia-verify-phone-alert');
            if (alertBox) {
                alertBox.scrollIntoView({ behavior: 'smooth' });
                document.getElementById('profile_phone_verification_code')?.focus();
            } else {
                location.reload();
            }
        } else {
            alert(data && data.data && data.data.message ? data.data.message : '<?php esc_html_e('Failed to send phone code.', 'nymia'); ?>');
        }
    })
    .catch(err => {
        console.error(err);
        alert('<?php esc_html_e('Failed to send phone verification code. Please try again.', 'nymia'); ?>');
    })
    .finally(() => {
        if (sendBtn) {
            sendBtn.disabled = false;
            sendBtn.innerHTML = originalHtml || '<span><?php esc_html_e('Send Verification Code', 'nymia'); ?></span>';
        }
    });
}

// Function to resend verification code
function nymia_resend_profile_code() {
    if (confirm('<?php esc_html_e('Resend verification code to your email?', 'nymia'); ?>')) {
        const formData = new FormData();
        formData.append('action', 'nymia_resend_profile_code');
        formData.append('nymia_resend_profile_nonce', '<?php echo wp_create_nonce("nymia_resend_profile_code"); ?>');
        formData.append('user_id', '<?php echo esc_js($profile_user->ID); ?>');
        
        fetch('<?php echo admin_url('admin-ajax.php'); ?>', {
            method: 'POST',
            body: formData,
            headers: {
                'Accept': 'application/json'
            }
        })
        .then(response => {
            console.log('Response status:', response.status);
            return response.text();
        })
        .then(text => {
            console.log('Response text:', text);
            try {
                const data = JSON.parse(text);
                if (data.success) {
                    alert('<?php esc_html_e('Verification code has been resent to your email!', 'nymia'); ?>');
                } else {
                    alert('<?php esc_html_e('Failed to resend code: ', 'nymia'); ?>' + (data.data?.message || '<?php esc_html_e('Please try again.', 'nymia'); ?>'));
                }
            } catch (e) {
                console.error('JSON parse error:', e);
                console.error('Response was:', text);
                alert('<?php esc_html_e('Invalid response from server. Please try again.', 'nymia'); ?>');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('<?php esc_html_e('An error occurred. Please try again.', 'nymia'); ?>');
        });
    }
}

// ========================================
// FOLLOW BUTTON FUNCTIONALITY
// ========================================
document.addEventListener('DOMContentLoaded', function() {
    const followBtn = document.getElementById('followBtn');
    
    if (followBtn) {
        const profileUsername = followBtn.getAttribute('data-username');
        
        if (profileUsername) {
            followBtn.addEventListener('click', function(e) {
                e.preventDefault();
                e.stopPropagation();
                
                const currentText = followBtn.textContent.trim();
                const isFollowing = currentText === 'Following' || followBtn.classList.contains('following');
                
                const ajaxConfig = window.nymiaAjax || (typeof nymiaAjax !== 'undefined' ? nymiaAjax : null);
                
                if (!ajaxConfig || !ajaxConfig.followNonce) {
                    alert('Configuration error. Please refresh the page.');
                    console.error('AJAX config missing:', ajaxConfig);
                    return;
                }
                
                followBtn.disabled = true;
                followBtn.textContent = isFollowing ? 'Unfollowing...' : 'Following...';
                
                const formData = new FormData();
                formData.append('action', 'nymia_toggle_follow');
                formData.append('username', profileUsername);
                formData.append('nonce', ajaxConfig.followNonce);
                
                fetch(ajaxConfig.ajaxurl, {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    followBtn.disabled = false;
                    
                    if (data.success) {
                        if (data.data.is_following) {
                            followBtn.textContent = 'Following';
                            followBtn.classList.add('following');
                        } else {
                            followBtn.textContent = 'Follow';
                            followBtn.classList.remove('following');
                        }
                        
                        const followersStat = document.querySelector('.nymia-follow-stat:first-child .nymia-follow-count');
                        if (followersStat && data.data.followers_count !== undefined) {
                            followersStat.textContent = parseInt(data.data.followers_count).toLocaleString();
                        }
                    } else {
                        followBtn.textContent = isFollowing ? 'Following' : 'Follow';
                        if (isFollowing) {
                            followBtn.classList.add('following');
                        } else {
                            followBtn.classList.remove('following');
                        }
                        alert(data.data?.message || 'Something went wrong. Please try again.');
                    }
                })
                .catch(error => {
                    console.error('Follow toggle error:', error);
                    followBtn.disabled = false;
                    followBtn.textContent = isFollowing ? 'Following' : 'Follow';
                    if (isFollowing) {
                        followBtn.classList.add('following');
                    } else {
                        followBtn.classList.remove('following');
                    }
                    alert('Network error. Please try again.');
                });
            });
        } else {
            console.error('Profile username not found on Follow button');
        }
    } else {
        console.log('Follow button not found (this is normal for own profile)');
    }
});
</script>

<style>
/* Profile Action Buttons */
.nymia-edit-profile-btn {
    background: linear-gradient(135deg, #BF4C1A 0%, #9F2B1A 100%);
    border: none;
    border-radius: 12px;
    padding: 14px 28px;
    font-size: 15px;
    font-weight: 600;
    color: #ffffff;
    cursor: pointer;
    transition: all 0.3s ease;
    white-space: nowrap;
}

.nymia-edit-profile-btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 20px rgba(191, 76, 26, 0.4);
}

.nymia-edit-profile-btn:active {
    transform: translateY(0);
}

.nymia-follow-btn {
    background: rgba(255, 255, 255, 0.1);
    border: 2px solid rgba(255, 255, 255, 0.3);
    border-radius: 12px;
    padding: 14px 28px;
    font-size: 15px;
    font-weight: 600;
    color: #ffffff;
    cursor: pointer;
    transition: all 0.3s ease;
    white-space: nowrap;
}

.nymia-follow-btn:hover {
    background: rgba(255, 255, 255, 0.15);
    border-color: rgba(255, 255, 255, 0.4);
    transform: translateY(-2px);
}

.nymia-follow-btn:active {
    transform: translateY(0);
}

.nymia-follow-btn.following {
    background: linear-gradient(135deg, #BF4C1A 0%, #9F2B1A 100%);
    border-color: transparent;
}

.nymia-follow-btn.following:hover {
    background: linear-gradient(135deg, #9F2B1A 0%, #7F1B0A 100%);
    box-shadow: 0 8px 20px rgba(191, 76, 26, 0.4);
}

.nymia-follow-btn:disabled {
    opacity: 0.6;
    cursor: not-allowed;
    transform: none !important;
}

/* Username Section with Badge Alignment */
.nymia-username-section {
    display: flex;
    align-items: flex-start;
    gap: 12px;
    flex-wrap: wrap;
    padding-top: 0;
}

@media (min-width: 768px) {
    .nymia-username-section {
        padding-top: 12px;
    }
}

.nymia-profile-username {
    margin: 0;
    display: block;
    line-height: 1.5;
}

/* Verification Badge Styles */
.nymia-verification-badge {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    padding: 3px 10px;
    border-radius: 16px;
    font-size: 11px;
    font-weight: 500;
    background: rgba(230, 116, 68, 0.12);
    border: 1px solid rgba(230, 116, 68, 0.28);
    color: #e67444;
    white-space: nowrap;
    align-self: flex-start;
    margin-top: 2px;
}

.nymia-verification-badge.nymia-verification-pending {
    background: rgba(239, 68, 68, 0.12);
    border-color: rgba(239, 68, 68, 0.28);
    color: #f87171;
}

.nymia-verification-badge.nymia-verification-verified {
    background: rgba(16, 185, 129, 0.12);
    border-color: rgba(16, 185, 129, 0.35);
    color: #10b981;
}

.nymia-verification-badge svg {
    width: 13px;
    height: 13px;
    flex-shrink: 0;
}

/* Detail status pills and triggers */
.nymia-badge-status-pill {
    display: inline-flex;
    align-items: center;
    font-size: 11px;
    font-weight: 600;
    padding: 2px 8px;
    border-radius: 12px;
    line-height: 1.4;
}

.nymia-badge-status-pill.nymia-pill-green {
    background: rgba(16, 185, 129, 0.15);
    color: #10b981;
    border: 1px solid rgba(16, 185, 129, 0.3);
}

.nymia-btn-verify-trigger {
    background: rgba(230, 116, 68, 0.15);
    border: 1px solid rgba(230, 116, 68, 0.35);
    color: #e67444;
    padding: 2px 10px;
    border-radius: 12px;
    font-size: 11px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.2s ease;
}

.nymia-btn-verify-trigger:hover {
    background: #e67444;
    color: #ffffff;
}

/* Phone Alert specific styles */
.nymia-verify-alert.nymia-verify-alert-phone {
    background: linear-gradient(135deg, rgba(230, 116, 68, 0.08) 0%, rgba(20, 22, 28, 0.95) 100%);
    border-color: rgba(230, 116, 68, 0.35);
}

/* Verification Alert Styles */
.nymia-verify-alert {
    position: relative;
    background: linear-gradient(135deg, rgba(191, 76, 26, 0.1) 0%, rgba(25, 25, 30, 0.95) 100%);
    border: 1px solid rgba(191, 76, 26, 0.3);
    border-radius: 16px;
    padding: 24px;
    margin-bottom: 24px;
    display: flex;
    gap: 20px;
    align-items: flex-start;
}

.nymia-verify-alert-icon {
    color: #BF4C1A;
    flex-shrink: 0;
}

.nymia-verify-alert-content {
    flex: 1;
}

.nymia-verify-alert-content h3 {
    font-size: 18px;
    font-weight: 600;
    margin-bottom: 8px;
    color: #ffffff;
}

.nymia-verify-alert-content p {
    font-size: 14px;
    color: #a0a0a0;
    margin-bottom: 20px;
}

.nymia-verify-input-group {
    display: flex;
    gap: 12px;
    margin-bottom: 12px;
}

.nymia-verify-input-group input {
    flex: 1;
    background: rgba(255, 255, 255, 0.05);
    border: 1px solid rgba(255, 255, 255, 0.1);
    border-radius: 10px;
    padding: 12px 16px;
    font-size: 16px;
    color: #ffffff;
    text-align: center;
    letter-spacing: 4px;
    font-family: 'Courier New', monospace;
}

.nymia-verify-input-group input:focus {
    outline: none;
    border-color: #BF4C1A;
    box-shadow: 0 0 0 3px rgba(191, 76, 26, 0.2);
}

.nymia-verify-btn {
    background: linear-gradient(135deg, #BF4C1A 0%, #9F2B1A 100%);
    border: none;
    border-radius: 10px;
    padding: 12px 24px;
    font-size: 14px;
    font-weight: 600;
    color: #ffffff;
    cursor: pointer;
    transition: all 0.3s ease;
    white-space: nowrap;
}

.nymia-verify-btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 20px rgba(191, 76, 26, 0.4);
}

.nymia-resend-code-btn {
    background: transparent;
    border: 1px solid rgba(255, 255, 255, 0.2);
    border-radius: 8px;
    padding: 8px 16px;
    font-size: 13px;
    color: #BF4C1A;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    gap: 6px;
    transition: all 0.3s ease;
}

.nymia-resend-code-btn:hover {
    background: rgba(191, 76, 26, 0.1);
    border-color: #BF4C1A;
}

.nymia-verify-alert-close {
    position: absolute;
    top: 16px;
    right: 16px;
    background: transparent;
    border: none;
    color: #a0a0a0;
    cursor: pointer;
    padding: 4px;
    transition: color 0.3s ease;
}

.nymia-verify-alert-close:hover {
    color: #ffffff;
}
</style>

<?php get_footer();?>

