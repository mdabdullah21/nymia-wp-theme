<?php
/**
 * Marketplace 3-Column Safety Chat Workspace Template
 *
 * Implements:
 * - Top Nav: Dashboard, My Business, Growth & Marketing, Analytics, Profile
 * - Left Column: Search, filters (All, Unread, Active Orders, Starred), thread list
 * - Center Column: Participant header with local time, persistent safety banner, message feed, quick replies, composer
 * - Right Column: Client Context & Activity Sidebar / Rep Performance Matrix
 * - Modals: First-Message Pre-Chat Onboarding Gate, Custom Offer Builder
 *
 * @package Nymia_Marketplace
 */

if (!defined('ABSPATH')) {
    exit;
}

$current_user = wp_get_current_user();
$is_logged_in = is_user_logged_in();
$user_id = $is_logged_in ? $current_user->ID : 0;
$primary_role = Nymia_Marketplace_RBAC::get_primary_role($user_id);
$is_rep = ($primary_role === Nymia_Marketplace_RBAC::ROLE_COUNTRY_SALES_REP || current_user_can('manage_options'));

// Enqueue Chat Assets with version cache-busting
$theme_ver = defined('NYMIA_THEME_VERSION') ? NYMIA_THEME_VERSION : '4.0.3';
wp_enqueue_style('nymia-marketplace-chat', get_template_directory_uri() . '/assets/css/marketplace-chat.css', array(), $theme_ver);
wp_enqueue_script('nymia-marketplace-chat', get_template_directory_uri() . '/assets/js/marketplace-chat.js', array('jquery', 'nymia-marketplace-core'), $theme_ver, true);
?>

<div class="nm-chat-wrapper">
    <!-- 1. Top Navigation Bar -->
    <header class="nm-chat-topnav">
        <a href="<?php echo esc_url(home_url('/')); ?>" class="nm-chat-topnav-brand">
            <?php 
            $custom_logo_id = get_theme_mod('custom_logo');
            $site_name = get_bloginfo('name') ?: 'Aanur';
            $first_letter = strtoupper(substr($site_name, 0, 1));
            if ($custom_logo_id && ($logo_img = wp_get_attachment_image_src($custom_logo_id, 'full'))): ?>
                <img src="<?php echo esc_url($logo_img[0]); ?>" alt="<?php echo esc_attr($site_name); ?>" style="max-height: 28px; width: auto;" />
            <?php else: ?>
                <span style="background:var(--nm-accent-primary); width:28px; height:28px; border-radius:6px; display:inline-flex; align-items:center; justify-content:center; font-weight:800; font-size:14px; color:#fff;"><?php echo esc_html($first_letter); ?></span>
            <?php endif; ?>
            <span><?php echo esc_html($site_name); ?> Marketplace</span>
        </a>

        <ul class="nm-chat-topnav-navs">
            <li><a href="<?php echo esc_url(home_url('/')); ?>"><?php esc_html_e('Dashboard', 'nymia'); ?></a></li>
            <li><a href="<?php echo esc_url(home_url('/messages/')); ?>" class="active"><?php esc_html_e('Messages', 'nymia'); ?></a></li>
            <?php if ($is_rep): ?>
                <li><a href="<?php echo esc_url(home_url('/rep-dashboard/')); ?>"><?php esc_html_e('My Business', 'nymia'); ?></a></li>
                <li><a href="<?php echo esc_url(admin_url('admin.php?page=nymia-marketplace-leads')); ?>"><?php esc_html_e('Growth & Marketing', 'nymia'); ?></a></li>
                <li><a href="<?php echo esc_url(admin_url('admin.php?page=nymia-marketplace-hub')); ?>"><?php esc_html_e('Analytics', 'nymia'); ?></a></li>
            <?php else: ?>
                <li><a href="<?php echo esc_url(home_url('/client-portal/')); ?>"><?php esc_html_e('My Orders', 'nymia'); ?></a></li>
            <?php endif; ?>
        </ul>

        <div class="nm-chat-topnav-user">
            <?php if ($is_logged_in): ?>
                <img src="<?php echo esc_url(get_avatar_url($user_id, array('size' => 72))); ?>" alt="<?php echo esc_attr($current_user->display_name); ?>">
                <span style="font-weight:600; font-size:0.92rem; color:#fff;"><?php echo esc_html($current_user->display_name); ?></span>
            <?php else: ?>
                <button type="button" class="nm-filter-tab active" onclick="document.getElementById('nmOnboardingModal').classList.add('is-open')">
                    <?php esc_html_e('Sign In / Connect', 'nymia'); ?>
                </button>
            <?php endif; ?>
        </div>
    </header>

    <!-- 2. Main 3-Column Workspace -->
    <main class="nm-chat-workspace" id="nmChatWorkspace">
        
        <!-- Column 1: Left Threads List -->
        <aside class="nm-threads-column">
            <div class="nm-threads-header">
                <div class="nm-threads-search-box">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <circle cx="11" cy="11" r="8"></circle>
                        <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                    </svg>
                    <input type="text" id="nmThreadsSearch" placeholder="<?php esc_attr_e('Search conversations or keywords...', 'nymia'); ?>">
                </div>

                <div class="nm-threads-filters">
                    <button type="button" class="nm-filter-tab active" data-filter="all"><?php esc_html_e('All', 'nymia'); ?></button>
                    <button type="button" class="nm-filter-tab" data-filter="unread"><?php esc_html_e('Unread', 'nymia'); ?></button>
                    <button type="button" class="nm-filter-tab" data-filter="active_orders"><?php esc_html_e('Active Orders', 'nymia'); ?></button>
                    <button type="button" class="nm-filter-tab" data-filter="starred"><?php esc_html_e('Starred', 'nymia'); ?></button>
                </div>
            </div>

            <ul class="nm-threads-list" id="nmThreadsList">
                <li style="padding:24px; text-align:center; color:#6b7280;"><?php esc_html_e('Loading conversations...', 'nymia'); ?></li>
            </ul>
        </aside>

        <!-- Column 2: Center Safety Chat Feed & Composer -->
        <section class="nm-chat-column">
            <!-- Participant Header -->
            <div class="nm-chat-header">
                <button type="button" class="nm-btn-back-to-threads" id="nmBtnBackToThreads" style="display:none; background:none; border:none; color:#fff; font-size:1.4rem; padding:4px 10px 4px 0; cursor:pointer;" title="Back to conversations">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                        <line x1="19" y1="12" x2="5" y2="12"></line>
                        <polyline points="12 19 5 12 12 5"></polyline>
                    </svg>
                </button>
                <div class="nm-chat-participant-info">
                    <img id="nmParticipantAvatar" src="<?php echo esc_url(get_template_directory_uri() . '/assets/images/profile.png'); ?>" alt="Avatar">
                    <div>
                        <div class="nm-chat-name-row">
                            <h2 class="nm-chat-participant-name" id="nmParticipantName"><?php esc_html_e('Select a conversation', 'nymia'); ?></h2>
                        </div>
                        <div class="nm-chat-submeta">
                            <span id="nmParticipantLocalTime"><?php esc_html_e('Local time: --', 'nymia'); ?></span>
                        </div>
                    </div>
                </div>

                <div class="nm-chat-actions">
                    <button type="button" class="nm-icon-btn" id="nmBtnStarThread" title="Star conversation">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"></polygon>
                        </svg>
                    </button>
                </div>
            </div>

            <!-- Persistent Safety Reminder Policy Banner -->
            <div class="nm-safety-policy-banner">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
                </svg>
                <span>
                    <strong><?php esc_html_e('Persistent Safety Policy:', 'nymia'); ?></strong>
                    <?php esc_html_e('Keep all discussions, files, and payments strictly on-platform. Off-platform contact voids Escrow and dispute protections.', 'nymia'); ?>
                </span>
            </div>

            <!-- Messages Feed -->
            <div class="nm-messages-feed" id="nmMessagesFeed">
                <!-- Dynamically populated via marketplace-chat.js -->
            </div>

            <!-- Quick Replies Bar -->
            <div class="nm-quick-replies-bar">
                <span style="font-size:0.75rem; color:#6b7280; align-self:center;"><?php esc_html_e('Quick Replies:', 'nymia'); ?></span>
                <button type="button" class="nm-quick-reply-pill"><?php esc_html_e('Hello! How can I assist with your project?', 'nymia'); ?></button>
                <button type="button" class="nm-quick-reply-pill"><?php esc_html_e('Could you share the brand assets and reference links?', 'nymia'); ?></button>
                <button type="button" class="nm-quick-reply-pill"><?php esc_html_e('I have reviewed the scope. Generating a custom offer now.', 'nymia'); ?></button>
                <button type="button" class="nm-quick-reply-pill"><?php esc_html_e('The deliverables are ready for review!', 'nymia'); ?></button>
            </div>

            <!-- Chat Composer -->
            <div class="nm-chat-composer" id="nmChatComposer">
                <!-- Dropzone Overlay for Drag & Drop -->
                <div class="nm-composer-dropzone-overlay" id="nmComposerDropzoneOverlay" style="display:none;">
                    <div class="nm-dropzone-inner">
                        <svg width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                            <polyline points="17 8 12 3 7 8"></polyline>
                            <line x1="12" y1="3" x2="12" y2="15"></line>
                        </svg>
                        <p><?php esc_html_e('Drop files or images here to attach', 'nymia'); ?></p>
                    </div>
                </div>

                <!-- Attachments Preview Tray -->
                <div class="nm-composer-attachments-tray" id="nmComposerAttachmentsTray" style="display:none;"></div>

                <div class="nm-composer-inner-bar">
                    <!-- Hidden File Input for Paperclip Attachments -->
                    <input type="file" id="nmFileInput" multiple accept="image/*,.pdf,.doc,.docx,.zip,.txt,.rar,.csv,.psd,.ai,.fig" style="display:none;">

                    <button type="button" class="nm-btn-attach" id="nmBtnAttach" title="<?php esc_attr_e('Attach file or image (or drag & drop, paste with Ctrl+V)', 'nymia'); ?>">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M21.44 11.05l-9.19 9.19a6 6 0 0 1-8.49-8.49l9.19-9.19a4 4 0 0 1 5.66 5.66l-9.2 9.19a2 2 0 0 1-2.83-2.83l8.49-8.48"></path>
                        </svg>
                    </button>

                    <?php if ($is_rep): ?>
                        <button type="button" class="nm-btn-offer-trigger" id="nmBtnCreateOffer" title="<?php esc_attr_e('Create Custom Offer', 'nymia'); ?>">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <rect x="2" y="7" width="20" height="14" rx="2" ry="2"></rect>
                                <path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"></path>
                            </svg>
                            <span><?php esc_html_e('Offer', 'nymia'); ?></span>
                        </button>
                    <?php endif; ?>

                    <textarea class="nm-composer-input" id="nmComposerText" placeholder="<?php esc_attr_e('Type a message... (Press Enter to send, paste image with Ctrl+V)', 'nymia'); ?>"></textarea>

                    <button type="button" class="nm-btn-send" id="nmBtnSend">
                        <span><?php esc_html_e('Send', 'nymia'); ?></span>
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <line x1="22" y1="2" x2="11" y2="13"></line>
                            <polygon points="22 2 15 22 11 13 2 9 22 2"></polygon>
                        </svg>
                    </button>
                </div>
            </div>
        </section>

        <!-- Column 3: Right Context Sidebar -->
        <aside class="nm-context-column" id="nmRightContext">
            <div style="text-align:center; padding:40px 10px; color:#6b7280;">
                <?php esc_html_e('Select a conversation to inspect client activity or specialist metrics.', 'nymia'); ?>
            </div>
        </aside>

    </main>
</div>

<!-- 3. First-Message Pre-Chat Onboarding Modal Gate -->
<div class="nm-modal-overlay" id="nmOnboardingModal">
    <div class="nm-modal-card">
        <h3 class="nm-modal-title"><?php esc_html_e('Connect with a Specialist', 'nymia'); ?></h3>
        <p class="nm-modal-subtitle"><?php esc_html_e('Enter your details to initiate a direct workspace with our authorized Country Sales Representatives.', 'nymia'); ?></p>

        <form id="nmOnboardingForm">
            <div class="nm-form-group">
                <label for="nmGateFullName"><?php esc_html_e('Full Name', 'nymia'); ?> *</label>
                <input type="text" id="nmGateFullName" required placeholder="John Doe">
            </div>

            <div class="nm-form-group">
                <label for="nmGateEmail"><?php esc_html_e('Business Email', 'nymia'); ?> *</label>
                <input type="email" id="nmGateEmail" required placeholder="john@company.com">
            </div>

            <div class="nm-form-group">
                <label for="nmGateWhatsApp"><?php esc_html_e('WhatsApp / Phone Number', 'nymia'); ?> *</label>
                <input type="text" id="nmGateWhatsApp" required placeholder="+1 234 567 8900">
            </div>

            <div class="nm-form-group">
                <label for="nmGateInitialMsg"><?php esc_html_e('Project Description / Initial Question', 'nymia'); ?> *</label>
                <textarea id="nmGateInitialMsg" rows="3" required placeholder="I need a modern website redesign with WooCommerce..."></textarea>
            </div>

            <button type="submit" class="nm-modal-btn-submit" id="nmGateSubmitBtn"><?php esc_html_e('Start Discussion & Connect', 'nymia'); ?></button>
        </form>
    </div>
</div>

<!-- 4. Custom Offer Modal (for Sales Reps) -->
<div class="nm-modal-overlay" id="nmCustomOfferModal">
    <div class="nm-modal-card">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:14px;">
            <h3 class="nm-modal-title" style="margin:0;"><?php esc_html_e('Create Custom Offer', 'nymia'); ?></h3>
            <button type="button" id="nmCloseOfferModal" style="background:none; border:none; color:#9ca3af; font-size:1.5rem; cursor:pointer;">&times;</button>
        </div>

        <form id="nmCustomOfferForm">
            <div class="nm-form-group">
                <label for="nmOfferGig"><?php esc_html_e('Select Associated Gig / Service', 'nymia'); ?> *</label>
                <select id="nmOfferGig" required style="width:100%; padding:10px 12px; background:#1b1c22; border:1px solid #374151; color:#fff; border-radius:8px; font-size:0.95rem; margin-top:4px;">
                    <option value=""><?php esc_html_e('-- Choose a Gig to Associate Order --', 'nymia'); ?></option>
                    <?php 
                    $catalog_gigs = class_exists('Nymia_Marketplace_Gigs') ? Nymia_Marketplace_Gigs::get_all_gigs() : array();
                    foreach ($catalog_gigs as $cg): 
                    ?>
                        <option value="<?php echo esc_attr($cg['id']); ?>" data-title="<?php echo esc_attr($cg['title']); ?>" data-vertical="<?php echo esc_attr($cg['vertical']); ?>">
                            <?php echo esc_html($cg['title']); ?> (<?php echo esc_html($cg['vertical']); ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="nm-form-group">
                <label for="nmOfferTitle"><?php esc_html_e('Offer Title', 'nymia'); ?> *</label>
                <input type="text" id="nmOfferTitle" required placeholder="Full WordPress Redesign & Speed Optimization">
            </div>

            <div class="nm-form-group">
                <label for="nmOfferAmount"><?php esc_html_e('Total Amount ($ USD)', 'nymia'); ?> *</label>
                <input type="number" step="0.01" id="nmOfferAmount" required placeholder="500.00">
            </div>

            <div style="display:grid; grid-template-columns:1fr 1fr; gap:12px;">
                <div class="nm-form-group">
                    <label for="nmOfferDays"><?php esc_html_e('Turnaround (Days)', 'nymia'); ?> *</label>
                    <input type="number" id="nmOfferDays" required value="5" min="1">
                </div>
                <div class="nm-form-group">
                    <label for="nmOfferRevisions"><?php esc_html_e('Revisions Included', 'nymia'); ?> *</label>
                    <input type="number" id="nmOfferRevisions" required value="3" min="0">
                </div>
            </div>

            <div class="nm-form-group">
                <label for="nmOfferScope"><?php esc_html_e('Scope of Work & Deliverables', 'nymia'); ?> *</label>
                <textarea id="nmOfferScope" rows="4" required placeholder="Detailed deliverables, milestone breakdowns, and requirements..."></textarea>
            </div>

            <button type="submit" class="nm-modal-btn-submit"><?php esc_html_e('Send Custom Offer in Chat', 'nymia'); ?></button>
        </form>
    </div>
</div>
