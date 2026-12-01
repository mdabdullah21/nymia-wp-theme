<?php
/**
 * Marketplace Client Portal - Simplified 4-Step Client UX
 *
 * Implements:
 * 1. Discover / Accept Offer
 * 2. 1-Page Requirement Brief submission (pauses countdown timer until submitted)
 * 3. Track Live Progress (live countdown clock, sequential milestone cards, inline chat)
 * 4. Delivery Approval / Revision Request (prevents unpaid scope creep with Revision Add-on) + 1-Click "Work together again" rehire button
 *
 * @package Nymia_Marketplace
 */

if (!defined('ABSPATH')) {
    exit;
}

$client_id = get_current_user_id();
if (!$client_id) {
    ?>
    <div class="nymia-dashboard-workspace">
        <div class="nymia-empty-state">
            <div class="nymia-empty-icon"><span class="dashicons dashicons-lock" style="font-size:48px;"></span></div>
            <h2 class="nymia-empty-title"><?php esc_html_e('Client Authentication Required', 'nymia'); ?></h2>
            <p class="nymia-empty-desc"><?php esc_html_e('Please sign in to access your order tracker, milestone deliverables, and client portal.', 'nymia'); ?></p>
            <a href="<?php echo esc_url(function_exists('nymia_get_login_url') ? nymia_get_login_url() : home_url('/login/')); ?>" class="nymia-btn nymia-btn-primary"><?php esc_html_e('Sign In', 'nymia'); ?></a>
        </div>
    </div>
    <?php
    return;
}

// Fetch active orders for this client
global $wpdb;
$active_orders = $wpdb->get_results($wpdb->prepare("
    SELECT p.ID, p.post_status, p.post_date 
    FROM {$wpdb->posts} p
    INNER JOIN {$wpdb->postmeta} pm ON pm.post_id = p.ID AND pm.meta_key = '_nymia_client_id' AND pm.meta_value = %d
    WHERE p.post_type = 'shop_order'
    ORDER BY p.ID DESC
", $client_id), ARRAY_A);

$selected_order_id = absint($_GET['order_id'] ?? ($active_orders[0]['ID'] ?? 0));
?>

<div class="nymia-dashboard-workspace">
    <!-- Header -->
    <div class="nymia-dash-header">
        <div>
            <h1 class="nymia-dash-title"><?php esc_html_e('Client Order Workspace', 'nymia'); ?></h1>
            <p class="nymia-dash-subtitle"><?php esc_html_e('Track active deliverables, submit requirements, approve milestones, and collaborate in real-time.', 'nymia'); ?></p>
        </div>
        <div class="nymia-dash-actions">
            <a href="<?php echo esc_url(home_url('/messages')); ?>" class="nymia-btn nymia-btn-secondary">
                <span class="dashicons dashicons-format-chat"></span> <?php esc_html_e('Live Chat Thread', 'nymia'); ?>
            </a>
            <a href="<?php echo esc_url(home_url('/')); ?>" class="nymia-btn nymia-btn-primary">
                <span class="dashicons dashicons-plus"></span> <?php esc_html_e('New Project', 'nymia'); ?>
            </a>
        </div>
    </div>

    <?php if (empty($active_orders)): ?>
        <div class="nymia-card nymia-empty-state" style="background:#fff; border-radius:12px; border:1px solid #e2e8f0;">
            <div class="nymia-empty-icon"><span class="dashicons dashicons-cart" style="font-size:48px;"></span></div>
            <h2 class="nymia-empty-title"><?php esc_html_e('No Active Orders Yet', 'nymia'); ?></h2>
            <p class="nymia-empty-desc"><?php esc_html_e('You have no active projects running. Browse our 10 core service verticals or chat with a sales representative to get a custom offer.', 'nymia'); ?></p>
            <a href="<?php echo esc_url(home_url('/')); ?>" class="nymia-btn nymia-btn-primary"><?php esc_html_e('Explore Service Catalog', 'nymia'); ?></a>
        </div>
    <?php else: 
        // Order details
        $order_status   = Nymia_Marketplace_Order_Lifecycle::get_order_status($selected_order_id);
        $deadline       = (int) get_post_meta($selected_order_id, '_nymia_deadline_timestamp', true);
        $rep_id         = (int) get_post_meta($selected_order_id, '_nymia_rep_id', true);
        $rep_user       = get_userdata($rep_id);
        $rep_name       = $rep_user ? $rep_user->display_name : __('Assigned Representative', 'nymia');
        $order_total    = (float) get_post_meta($selected_order_id, '_order_total', true);
        $gig_title      = get_post_meta($selected_order_id, '_nymia_gig_title', true) ?: __('Custom Solution Scope', 'nymia');
        $revs_left      = (int) get_post_meta($selected_order_id, '_nymia_revisions_remaining', true);
        $requirements   = get_post_meta($selected_order_id, '_nymia_order_requirements', true);
        $is_disputed    = (bool) get_post_meta($selected_order_id, '_nymia_dispute_active', true);
        $is_reviewed    = (bool) get_post_meta($selected_order_id, '_nymia_reviewed', true);

        // Map status to 4-Step Stepper
        // Step 1: Offer Accepted (Always completed)
        // Step 2: Requirements Brief Submitted
        // Step 3: In Production & Milestones
        // Step 4: Final Inspection & Review
        $step1_done = true;
        $step2_done = !empty($requirements) || in_array($order_status, array('wc-in-progress', 'wc-delivered', 'wc-revision', 'wc-completed'));
        $step3_done = in_array($order_status, array('wc-delivered', 'wc-completed'));
        $step4_done = ($order_status === 'wc-completed');

        $active_step = 1;
        if ($order_status === 'wc-in-queue') {
            $active_step = 2;
        } elseif (in_array($order_status, array('wc-in-progress', 'wc-revision'))) {
            $active_step = 3;
        } elseif ($order_status === 'wc-delivered') {
            $active_step = 4;
        } elseif ($order_status === 'wc-completed') {
            $active_step = 4;
        }
    ?>

        <!-- Multiple Orders Pill Switcher (if client has > 1 order) -->
        <?php if (count($active_orders) > 1): ?>
            <div style="display:flex; gap:10px; margin-bottom:24px; overflow-x:auto; padding-bottom:6px;">
                <?php foreach ($active_orders as $ao): ?>
                    <a href="?order_id=<?php echo esc_attr($ao['ID']); ?>" 
                       class="nymia-btn <?php echo ($ao['ID'] == $selected_order_id) ? 'nymia-btn-primary' : 'nymia-btn-secondary'; ?>" 
                       style="padding:6px 14px; font-size:13px; border-radius:20px;">
                        Order #<?php echo esc_html($ao['ID']); ?> (<?php echo esc_html(str_replace('wc-', '', $ao['post_status'])); ?>)
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <!-- 4-STEP CLIENT UX STEPPER -->
        <div class="nymia-client-stepper">
            <div class="nymia-step-item <?php echo $step1_done ? 'completed' : ''; ?> <?php echo ($active_step === 1) ? 'active' : ''; ?>">
                <div class="nymia-step-circle"><?php echo $step1_done ? '✓' : '1'; ?></div>
                <div class="nymia-step-title"><?php esc_html_e('1. Offer Accepted', 'nymia'); ?></div>
            </div>
            <div class="nymia-step-item <?php echo $step2_done ? 'completed' : ''; ?> <?php echo ($active_step === 2) ? 'active' : ''; ?>">
                <div class="nymia-step-circle"><?php echo $step2_done ? '✓' : '2'; ?></div>
                <div class="nymia-step-title"><?php esc_html_e('2. 1-Page Brief', 'nymia'); ?></div>
            </div>
            <div class="nymia-step-item <?php echo $step3_done ? 'completed' : ''; ?> <?php echo ($active_step === 3) ? 'active' : ''; ?>">
                <div class="nymia-step-circle"><?php echo $step3_done ? '✓' : '3'; ?></div>
                <div class="nymia-step-title"><?php esc_html_e('3. Live Production', 'nymia'); ?></div>
            </div>
            <div class="nymia-step-item <?php echo $step4_done ? 'completed' : ''; ?> <?php echo ($active_step === 4) ? 'active' : ''; ?>">
                <div class="nymia-step-circle"><?php echo $step4_done ? '✓' : '4'; ?></div>
                <div class="nymia-step-title"><?php esc_html_e('4. Approvals & Review', 'nymia'); ?></div>
            </div>
        </div>

        <!-- LIVE DELIVERY COUNTDOWN TIMER CLOCK -->
        <div class="nymia-countdown-banner">
            <div>
                <div style="font-size:12px; color:#94a3b8; font-weight:600; text-transform:uppercase; letter-spacing:0.05em;">
                    <?php esc_html_e('Order Delivery SLA Countdown', 'nymia'); ?>
                </div>
                <h3 style="margin:4px 0 0 0; font-size:18px; color:#ffffff;">
                    Order #<?php echo esc_html($selected_order_id); ?>: <?php echo esc_html($gig_title); ?>
                </h3>
                <span class="nymia-countdown-status-text" style="font-size:13px; color:#a7f3d0; margin-top:4px; display:inline-block;">
                    <?php 
                        if ($order_status === 'wc-in-queue') {
                            echo __('Clock Paused: Awaiting Requirement Brief', 'nymia');
                        } elseif ($order_status === 'wc-delivered') {
                            echo __('Delivered: 3-Day Inspection Window Running', 'nymia');
                        } elseif ($order_status === 'wc-completed') {
                            echo __('Order Completed & Approved', 'nymia');
                        } elseif ($is_disputed) {
                            echo __('Clock Paused: Resolution Center Review Active', 'nymia');
                        } else {
                            echo __('Live Production Timer Active', 'nymia');
                        }
                    ?>
                </span>
            </div>
            <div class="nymia-countdown-timer nymia-countdown-digits" 
                 data-deadline="<?php echo esc_attr($deadline); ?>" 
                 data-paused="<?php echo ($order_status === 'wc-in-queue' || $is_disputed || $order_status === 'wc-completed') ? '1' : '0'; ?>">
                <div class="nymia-digit-block">
                    <span class="nymia-digit-num digit-days">--</span>
                    <span class="nymia-digit-label"><?php esc_html_e('Days', 'nymia'); ?></span>
                </div>
                <div class="nymia-digit-block">
                    <span class="nymia-digit-num digit-hours">--</span>
                    <span class="nymia-digit-label"><?php esc_html_e('Hours', 'nymia'); ?></span>
                </div>
                <div class="nymia-digit-block">
                    <span class="nymia-digit-num digit-mins">--</span>
                    <span class="nymia-digit-label"><?php esc_html_e('Mins', 'nymia'); ?></span>
                </div>
                <div class="nymia-digit-block">
                    <span class="nymia-digit-num digit-secs">--</span>
                    <span class="nymia-digit-label"><?php esc_html_e('Secs', 'nymia'); ?></span>
                </div>
            </div>
        </div>

        <!-- MAIN 2-COLUMN VIEW: Active Step Work Area + Right Sidebar Context -->
        <div style="display:grid; grid-template-columns: 2fr 1fr; gap:24px;">
            <!-- Left Column: Step-specific interaction -->
            <div>
                <?php if ($order_status === 'wc-in-queue'): ?>
                    <!-- STEP 2 WORK AREA: 1-PAGE REQUIREMENT BRIEF SUBMISSION -->
                    <div style="background:#fff; border:1px solid #e2e8f0; border-radius:12px; padding:28px; box-shadow:0 1px 3px rgba(0,0,0,0.05);">
                        <h2 style="margin-top:0; font-size:20px; font-weight:700;">
                            <?php esc_html_e('Step 2: Submit 1-Page Requirement Brief', 'nymia'); ?>
                        </h2>
                        <p style="color:#64748b; font-size:14px; margin-bottom:20px;">
                            <?php esc_html_e('To protect your project schedule and ensure seamless execution, our team requires your specifications before the production delivery countdown timer starts.', 'nymia'); ?>
                        </p>

                        <form id="nymia-requirement-brief-form">
                            <input type="hidden" name="order_id" value="<?php echo esc_attr($selected_order_id); ?>" />
                            <?php 
                            $req_schema = class_exists('Nymia_Marketplace_Order_Lifecycle') ? Nymia_Marketplace_Order_Lifecycle::get_order_requirements_schema($selected_order_id) : array();
                            if (!empty($req_schema)):
                                foreach ($req_schema as $q):
                                    $q_key = sanitize_key($q['id'] ?? 'q_' . rand(100, 999));
                                    $q_type = $q['type'] ?? 'textarea';
                                    $is_req = !empty($q['required']);
                            ?>
                                <div style="margin-bottom:16px;">
                                    <label style="display:block; font-weight:600; margin-bottom:6px; font-size:13px;">
                                        <?php echo esc_html($q['question']); ?> <?php if ($is_req) echo '<span style="color:#ef4444;">*</span>'; ?>
                                    </label>
                                    <?php if ($q_type === 'textarea'): ?>
                                        <textarea name="req_answers[<?php echo esc_attr($q_key); ?>]" rows="3" style="width:100%; border:1px solid #cbd5e1; border-radius:6px; padding:10px; font-size:13px;" placeholder="<?php echo esc_attr($q['placeholder'] ?? ''); ?>" <?php if ($is_req) echo 'required'; ?>></textarea>
                                    <?php else: ?>
                                        <input type="<?php echo esc_attr($q_type); ?>" name="req_answers[<?php echo esc_attr($q_key); ?>]" style="width:100%; border:1px solid #cbd5e1; border-radius:6px; padding:10px; font-size:13px;" placeholder="<?php echo esc_attr($q['placeholder'] ?? ''); ?>" <?php if ($is_req) echo 'required'; ?> />
                                    <?php endif; ?>
                                </div>
                            <?php 
                                endforeach;
                            else: 
                            ?>
                                <div style="margin-bottom:16px;">
                                    <label style="display:block; font-weight:600; margin-bottom:6px; font-size:13px;"><?php esc_html_e('Target Audience & Business Goals:', 'nymia'); ?> *</label>
                                    <textarea name="target_audience" rows="3" style="width:100%; border:1px solid #cbd5e1; border-radius:6px; padding:10px; font-size:13px;" placeholder="<?php esc_attr_e('Describe who your target users are and what success looks like...', 'nymia'); ?>" required></textarea>
                                </div>
                                <div style="margin-bottom:16px;">
                                    <label style="display:block; font-weight:600; margin-bottom:6px; font-size:13px;"><?php esc_html_e('Brand Assets & Guidelines Links (Figma, Drive, Dropbox):', 'nymia'); ?></label>
                                    <input type="url" name="asset_links" style="width:100%; border:1px solid #cbd5e1; border-radius:6px; padding:10px; font-size:13px;" placeholder="https://www.figma.com/file/..." />
                                </div>
                                <div style="margin-bottom:16px;">
                                    <label style="display:block; font-weight:600; margin-bottom:6px; font-size:13px;"><?php esc_html_e('Reference Websites or Inspirational Links:', 'nymia'); ?></label>
                                    <textarea name="reference_links" rows="2" style="width:100%; border:1px solid #cbd5e1; border-radius:6px; padding:10px; font-size:13px;" placeholder="https://stripe.com, https://linear.app"></textarea>
                                </div>
                            <?php endif; ?>
                            <button type="submit" class="nymia-btn nymia-btn-primary" style="padding:12px 24px;">
                                <?php esc_html_e('Submit Brief & Start Production Timer', 'nymia'); ?>
                            </button>
                        </form>
                    </div>

                <?php elseif ($order_status === 'wc-delivered'): ?>
                    <!-- STEP 4 WORK AREA: DELIVERABLE INSPECTION & APPROVALS -->
                    <div style="background:#fff; border:1px solid #e2e8f0; border-radius:12px; padding:28px; box-shadow:0 1px 3px rgba(0,0,0,0.05); margin-bottom:24px;">
                        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:16px;">
                            <h2 style="margin:0; font-size:20px; font-weight:700;">
                                <?php esc_html_e('Deliverable Submitted for Inspection', 'nymia'); ?>
                            </h2>
                            <span class="nymia-badge nymia-badge-delivered"><?php esc_html_e('3-Day Review Window', 'nymia'); ?></span>
                        </div>
                        <p style="color:#64748b; font-size:14px;">
                            <?php esc_html_e('Your assigned team has uploaded the completed project files. Please review the deliverables thoroughly.', 'nymia'); ?>
                        </p>
                        
                        <div style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:8px; padding:16px; margin:20px 0;">
                            <h4 style="margin:0 0 8px 0;"><?php esc_html_e('Submission Deliverables Package', 'nymia'); ?></h4>
                            <p style="font-size:13px; color:#475569; margin:0;">
                                <?php echo esc_html(get_post_meta($selected_order_id, '_nymia_deliverable_notes', true) ?: __('Full source files and production assets uploaded to your workspace thread.', 'nymia')); ?>
                            </p>
                        </div>

                        <div style="display:flex; gap:16px; align-items:center;">
                            <button class="nymia-btn nymia-btn-success btn-approve-delivery" data-order-id="<?php echo esc_attr($selected_order_id); ?>">
                                <span class="dashicons dashicons-yes-alt"></span> <?php esc_html_e('Approve & Complete Order', 'nymia'); ?>
                            </button>
                            <button class="nymia-btn nymia-btn-secondary" data-open-modal="modal-revision-request">
                                <span class="dashicons dashicons-update"></span> <?php esc_html_e('Request Revision', 'nymia'); ?> (<?php echo esc_html($revs_left); ?> left)
                            </button>
                        </div>
                    </div>

                <?php elseif ($order_status === 'wc-completed'): ?>
                    <!-- COMPLETED ORDER WORK AREA: REVIEW & 1-CLICK REHIRE -->
                    <div style="background:#fff; border:1px solid #e2e8f0; border-radius:12px; padding:28px; box-shadow:0 1px 3px rgba(0,0,0,0.05); margin-bottom:24px;">
                        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:16px;">
                            <h2 style="margin:0; font-size:20px; font-weight:700; color:#10b981;">
                                ✓ <?php esc_html_e('Project Completed Successfully!', 'nymia'); ?>
                            </h2>
                            <div style="display:flex; gap:10px; align-items:center;">
                                <a href="<?php echo esc_url(admin_url('admin-ajax.php?action=nymia_download_invoice&order_id=' . $selected_order_id . '&nonce=' . wp_create_nonce('nymia_marketplace_action'))); ?>" target="_blank" class="nymia-btn nymia-btn-secondary" style="display:inline-flex; align-items:center; gap:6px;">
                                    <span class="dashicons dashicons-media-document"></span> <?php esc_html_e('Download Invoice', 'nymia'); ?>
                                </a>
                                <!-- 1-Click "Work together again" rehire button -->
                                <button class="nymia-btn nymia-btn-primary btn-rehire-rep" data-rep-id="<?php echo esc_attr($rep_id); ?>" data-gig-id="1">
                                    <span class="dashicons dashicons-controls-repeat"></span> <?php esc_html_e('Work Together Again', 'nymia'); ?>
                                </button>
                            </div>
                        </div>
                        <p style="color:#64748b; font-size:14px; margin-bottom:20px;">
                            <?php esc_html_e('Thank you for partnering with Aanur. You can re-hire this representative instantly or download your verified invoice.', 'nymia'); ?>
                        </p>

                        <!-- Review Submission Section -->
                        <?php if (!$is_reviewed): ?>
                            <div style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:8px; padding:20px;">
                                <h3 style="margin-top:0; font-size:16px;"><?php esc_html_e('Leave an Anti-Bias Verified Review', 'nymia'); ?></h3>
                                <form id="nymia-order-review-form">
                                    <input type="hidden" name="order_id" value="<?php echo esc_attr($selected_order_id); ?>" />
                                    <div style="display:grid; grid-template-columns: repeat(3, 1fr); gap:16px; margin-bottom:16px;">
                                        <div>
                                            <label style="font-size:12px; font-weight:600; display:block; margin-bottom:4px;"><?php esc_html_e('Service as Described:', 'nymia'); ?></label>
                                            <select name="rating_described" style="width:100%; padding:6px; border-radius:4px; border:1px solid #cbd5e1;">
                                                <option value="5">5 ★ - Exactly as promised</option>
                                                <option value="4">4 ★ - Very good</option>
                                                <option value="3">3 ★ - Acceptable</option>
                                                <option value="2">2 ★ - Subpar</option>
                                                <option value="1">1 ★ - Misleading</option>
                                            </select>
                                        </div>
                                        <div>
                                            <label style="font-size:12px; font-weight:600; display:block; margin-bottom:4px;"><?php esc_html_e('Communication:', 'nymia'); ?></label>
                                            <select name="rating_communication" style="width:100%; padding:6px; border-radius:4px; border:1px solid #cbd5e1;">
                                                <option value="5">5 ★ - Responsive & Clear</option>
                                                <option value="4">4 ★ - Good updates</option>
                                                <option value="3">3 ★ - Average</option>
                                                <option value="2">2 ★ - Delayed</option>
                                                <option value="1">1 ★ - Unresponsive</option>
                                            </select>
                                        </div>
                                        <div>
                                            <label style="font-size:12px; font-weight:600; display:block; margin-bottom:4px;"><?php esc_html_e('Recommendation:', 'nymia'); ?></label>
                                            <select name="rating_recommendation" style="width:100%; padding:6px; border-radius:4px; border:1px solid #cbd5e1;">
                                                <option value="5">5 ★ - Highly recommend</option>
                                                <option value="4">4 ★ - Yes, recommend</option>
                                                <option value="3">3 ★ - Maybe</option>
                                                <option value="2">2 ★ - Reluctant</option>
                                                <option value="1">1 ★ - Would not recommend</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div style="margin-bottom:16px;">
                                        <label style="font-size:12px; font-weight:600; display:block; margin-bottom:4px;"><?php esc_html_e('Public Written Feedback:', 'nymia'); ?></label>
                                        <textarea name="public_review" rows="3" style="width:100%; border:1px solid #cbd5e1; border-radius:6px; padding:10px; font-size:13px;" placeholder="<?php esc_attr_e('Highlight key strengths of the deliverable and seller collaboration...', 'nymia'); ?>" required></textarea>
                                    </div>
                                    <button type="submit" class="nymia-btn nymia-btn-primary"><?php esc_html_e('Submit Verified Review', 'nymia'); ?></button>
                                </form>
                            </div>
                        <?php else: ?>
                            <div style="padding:12px 16px; background:#ecfdf5; border-radius:6px; color:#065f46; font-size:13px; font-weight:600;">
                                ✓ <?php esc_html_e('Your verified review has been published on the platform.', 'nymia'); ?>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php else: ?>
                    <!-- IN PROGRESS / REVISION: SHOW MILESTONES -->
                    <div style="background:#fff; border:1px solid #e2e8f0; border-radius:12px; padding:28px; box-shadow:0 1px 3px rgba(0,0,0,0.05); margin-bottom:24px;">
                        <h2 style="margin-top:0; font-size:20px; font-weight:700;">
                            <?php esc_html_e('Project Milestones & Deliverables', 'nymia'); ?>
                        </h2>
                        <p style="color:#64748b; font-size:14px;">
                            <?php esc_html_e('Sequential milestone releases ensure work is verified before funds unlock.', 'nymia'); ?>
                        </p>

                        <?php
                            $table_milestones = $wpdb->prefix . 'marketplace_escrow_milestones';
                            $milestones = $wpdb->get_results($wpdb->prepare("
                                SELECT * FROM {$table_milestones} WHERE wc_order_id = %d ORDER BY sequence_num ASC
                            ", $selected_order_id), ARRAY_A);
                        ?>

                        <div style="margin-top:20px;">
                            <?php if (!empty($milestones)): foreach ($milestones as $m): ?>
                                <div style="display:flex; justify-content:space-between; align-items:center; padding:16px; border:1px solid #e2e8f0; border-radius:8px; margin-bottom:12px; background:#ffffff;">
                                    <div>
                                        <h4 style="margin:0 0 4px 0; font-size:15px;"><?php echo esc_html($m['title']); ?></h4>
                                        <p style="margin:0; font-size:13px; color:#64748b;"><?php echo esc_html($m['deliverable_summary']); ?></p>
                                    </div>
                                    <div style="text-align:right;">
                                        <div style="font-size:16px; font-weight:700; color:#0f172a; margin-bottom:4px;">$<?php echo esc_html(number_format((float) $m['amount'], 2)); ?></div>
                                        <span class="nymia-badge nymia-badge-<?php echo esc_attr($m['status']); ?>">
                                            <?php echo esc_html(strtoupper($m['status'])); ?>
                                        </span>
                                    </div>
                                </div>
                            <?php endforeach; else: ?>
                                <p style="font-size:13px; color:#64748b;"><?php esc_html_e('Full Upfront Escrow Hold Active.', 'nymia'); ?></p>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Right Column: Sidebar Order Context & Representative Card -->
            <div>
                <!-- Rep Card -->
                <div style="background:#fff; border:1px solid #e2e8f0; border-radius:12px; padding:24px; box-shadow:0 1px 3px rgba(0,0,0,0.05); margin-bottom:20px;">
                    <div style="font-size:12px; color:#646970; font-weight:600; text-transform:uppercase; margin-bottom:12px;">
                        <?php esc_html_e('Assigned Sales Representative', 'nymia'); ?>
                    </div>
                    <div style="display:flex; gap:12px; align-items:center; margin-bottom:16px;">
                        <div style="width:48px; height:48px; border-radius:50%; background:#0f172a; color:#fff; display:flex; align-items:center; justify-content:center; font-weight:700; font-size:18px;">
                            <?php echo esc_html(strtoupper(substr($rep_name, 0, 1))); ?>
                        </div>
                        <div>
                            <h3 style="margin:0; font-size:16px;"><?php echo esc_html($rep_name); ?></h3>
                            <span style="font-size:12px; color:#10b981; font-weight:600;">● Online</span>
                        </div>
                    </div>
                    <div style="font-size:13px; color:#475569; margin-bottom:16px;">
                        <p style="margin:4px 0;"><strong>24h Response Rate:</strong> 100%</p>
                        <p style="margin:4px 0;"><strong>Average Response Time:</strong> &lt; 15 mins</p>
                    </div>
                    <a href="<?php echo esc_url(home_url('/messages?rep_id=' . $rep_id)); ?>" class="nymia-btn nymia-btn-primary" style="width:100%; justify-content:center;">
                        <span class="dashicons dashicons-email-alt"></span> <?php esc_html_e('Open Chat Thread', 'nymia'); ?>
                    </a>
                </div>

                <!-- Order Summary Card -->
                <div style="background:#fff; border:1px solid #e2e8f0; border-radius:12px; padding:24px; box-shadow:0 1px 3px rgba(0,0,0,0.05);">
                    <div style="font-size:12px; color:#646970; font-weight:600; text-transform:uppercase; margin-bottom:12px;">
                        <?php esc_html_e('Escrow Summary', 'nymia'); ?>
                    </div>
                    <div style="display:flex; justify-content:space-between; margin-bottom:8px; font-size:14px;">
                        <span><?php esc_html_e('Order Total:', 'nymia'); ?></span>
                        <strong style="font-size:16px;">$<?php echo esc_html(number_format($order_total, 2)); ?></strong>
                    </div>
                    <div style="display:flex; justify-content:space-between; margin-bottom:8px; font-size:14px;">
                        <span><?php esc_html_e('Escrow Status:', 'nymia'); ?></span>
                        <span style="color:#10b981; font-weight:600;"><?php printf(esc_html__('Protected by %s Escrow', 'nymia'), esc_html(get_bloginfo('name') ?: 'Aanur')); ?></span>
                    </div>
                    <div style="display:flex; justify-content:space-between; margin-bottom:8px; font-size:14px;">
                        <span><?php esc_html_e('Revisions Left:', 'nymia'); ?></span>
                        <strong><?php echo esc_html($revs_left); ?></strong>
                    </div>

                    <!-- Safety Reminder Notice -->
                    <div style="margin-top:20px; padding:12px; background:#fef2f2; border:1px solid #fecaca; border-radius:6px; font-size:12px; color:#991b1b; line-height:1.4;">
                        <strong><?php esc_html_e('Anti-Fraud Protection:', 'nymia'); ?></strong>
                        <?php printf(esc_html__('Always keep payments, requirements, and messages inside %s to preserve your pre-funded escrow guarantee.', 'nymia'), esc_html(get_bloginfo('name') ?: 'Aanur')); ?>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<!-- MODAL: REQUEST REVISION -->
<div class="nymia-modal-backdrop" id="modal-revision-request">
    <div class="nymia-modal-box">
        <h2 style="margin-top:0; font-size:20px;"><?php esc_html_e('Request Deliverable Revision', 'nymia'); ?></h2>
        <?php if ($revs_left > 0): ?>
            <p style="font-size:14px; color:#64748b;">
                <?php printf(esc_html__('You have %d included revision round(s) remaining on your package.', 'nymia'), $revs_left); ?>
            </p>
            <form id="nymia-revision-submit-form">
                <input type="hidden" name="order_id" value="<?php echo esc_attr($selected_order_id); ?>" />
                <div style="margin-bottom:16px;">
                    <label style="display:block; font-weight:600; font-size:13px; margin-bottom:4px;"><?php esc_html_e('Specific Modifications Required:', 'nymia'); ?></label>
                    <textarea name="revision_notes" rows="4" style="width:100%; border:1px solid #cbd5e1; border-radius:6px; padding:10px; font-size:13px;" placeholder="<?php esc_attr_e('Itemize the exact adjustments required...', 'nymia'); ?>" required></textarea>
                </div>
                <div style="display:flex; justify-content:flex-end; gap:12px;">
                    <button type="button" class="nymia-btn nymia-btn-secondary" data-close-modal><?php esc_html_e('Cancel', 'nymia'); ?></button>
                    <button type="submit" class="nymia-btn nymia-btn-primary"><?php esc_html_e('Submit Revision Request', 'nymia'); ?></button>
                </div>
            </form>
        <?php else: ?>
            <!-- Revision Add-on Prompt when exhausted to prevent unpaid scope creep -->
            <div style="padding:16px; background:#fffbeb; border:1px solid #fef3c7; border-radius:8px; margin-bottom:20px;">
                <h4 style="margin:0 0 6px 0; color:#b45309;"><?php esc_html_e('Included Package Revisions Exhausted', 'nymia'); ?></h4>
                <p style="font-size:13px; color:#92400e; margin:0;">
                    <?php esc_html_e('All package-included revision rounds have been used. To prevent unpaid scope creep, you can purchase an official Revision Add-on.', 'nymia'); ?>
                </p>
            </div>
            <div style="display:flex; justify-content:space-between; align-items:center; padding:16px; border:1px solid #e2e8f0; border-radius:8px; margin-bottom:20px;">
                <div>
                    <h4 style="margin:0 0 4px 0;"><?php esc_html_e('Extra Revision Round (1 Day Turnaround)', 'nymia'); ?></h4>
                    <span style="font-size:12px; color:#64748b;"><?php esc_html_e('Covers 1 additional comprehensive iteration pass.', 'nymia'); ?></span>
                </div>
                <div style="font-size:18px; font-weight:800;">$50.00</div>
            </div>
            <div style="display:flex; justify-content:flex-end; gap:12px;">
                <button type="button" class="nymia-btn nymia-btn-secondary" data-close-modal><?php esc_html_e('Close', 'nymia'); ?></button>
                <a href="<?php echo esc_url(home_url('/checkout?add_revision=' . $selected_order_id)); ?>" class="nymia-btn nymia-btn-primary">
                    <?php esc_html_e('Purchase Revision Add-on', 'nymia'); ?>
                </a>
            </div>
        <?php endif; ?>
    </div>
</div>
