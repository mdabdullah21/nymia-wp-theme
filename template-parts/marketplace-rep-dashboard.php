<?php
/**
 * Marketplace Sales Rep Workspace (Global, Country-Specific, and Regional)
 *
 * Implements:
 * - Operational dashboard: active clocks, assigned chat threads, action-needed items
 * - Dynamic Sales Role & Territory badge (Global, Country-Specific with Flag/ISO, or Regional)
 * - Fast Client Intake & Manual Order Entry modal
 * - Personal Commission Wallet (Pending, Cleared, Paid)
 * - Strict Data Isolation: strictly blocked from seeing other reps' leads or global revenue
 *
 * @package Nymia_Marketplace
 * @version 4.0.3
 */

if (!defined('ABSPATH')) {
    exit;
}

$user_id = get_current_user_id();
$is_rep = class_exists('Nymia_Marketplace_RBAC') && Nymia_Marketplace_RBAC::is_sales_rep($user_id);
$is_admin = current_user_can('manage_options') || (class_exists('Nymia_Marketplace_RBAC') && Nymia_Marketplace_RBAC::user_has_role($user_id, Nymia_Marketplace_RBAC::ROLE_SUPER_ADMIN));

if (!$is_rep && !$is_admin) {
    ?>
    <div class="nymia-dashboard-workspace">
        <div class="nymia-empty-state">
            <div class="nymia-empty-icon"><span class="dashicons dashicons-lock" style="font-size:48px;"></span></div>
            <h2 class="nymia-empty-title"><?php esc_html_e('Unauthorized Representative Access', 'nymia'); ?></h2>
            <p class="nymia-empty-desc"><?php esc_html_e('This workspace is restricted to authorized Sales Representatives.', 'nymia'); ?></p>
            <a href="<?php echo esc_url(home_url('/')); ?>" class="nymia-btn nymia-btn-primary"><?php esc_html_e('Return to Home', 'nymia'); ?></a>
        </div>
    </div>
    <?php
    return;
}

global $wpdb;

// Detect Rep Scope & Territory
$rep_scope = class_exists('Nymia_Marketplace_RBAC') ? Nymia_Marketplace_RBAC::get_rep_sales_scope($user_id) : 'country';
$rep_country = class_exists('Nymia_Marketplace_RBAC') ? Nymia_Marketplace_RBAC::get_rep_assigned_country($user_id) : array('code' => 'US', 'name' => 'United States');
$rep_region = class_exists('Nymia_Marketplace_RBAC') ? Nymia_Marketplace_RBAC::get_rep_assigned_region($user_id) : 'North America';

if ($rep_scope === 'global') {
    $role_badge_title = __('Global Sales Representative', 'nymia');
    $role_badge_territory = __('Worldwide Scope', 'nymia');
    $role_badge_icon = '🌐';
} elseif ($rep_scope === 'regional') {
    $role_badge_title = __('Regional Sales Representative', 'nymia');
    $role_badge_territory = sprintf(__('%s Territory', 'nymia'), esc_html($rep_region));
    $role_badge_icon = '🗺️';
} else {
    $role_badge_title = __('Country Sales Representative', 'nymia');
    $role_badge_territory = sprintf(__('%s (%s)', 'nymia'), esc_html($rep_country['name']), esc_html($rep_country['code']));
    $role_badge_icon = '📍';
}

// Operational Metrics for this rep
$table_posts = $wpdb->posts;
$table_pm    = $wpdb->postmeta;

$assigned_orders = $wpdb->get_results($wpdb->prepare("
    SELECT p.ID, p.post_status, p.post_date 
    FROM {$table_posts} p
    INNER JOIN {$table_pm} pm ON pm.post_id = p.ID AND pm.meta_key = '_nymia_rep_id' AND pm.meta_value = %d
    WHERE p.post_type = 'shop_order'
    ORDER BY p.ID DESC
", $user_id), ARRAY_A);

$active_orders_count = 0;
$action_needed_count = 0;
foreach ($assigned_orders as $ord) {
    if (in_array($ord['post_status'], array('wc-in-queue', 'wc-in-progress', 'wc-revision'), true)) {
        $active_orders_count++;
    }
    if (in_array($ord['post_status'], array('wc-revision', 'wc-delivered'), true)) {
        $action_needed_count++;
    }
}

// Wallet Balances
$wallet = class_exists('Nymia_Marketplace_Commission_Engine') ? Nymia_Marketplace_Commission_Engine::get_rep_wallet_balance($user_id) : array('pending' => 0, 'cleared' => 0, 'paid' => 0);
$comm_rate = class_exists('Nymia_Marketplace_Commission_Engine') ? Nymia_Marketplace_Commission_Engine::get_rep_commission_rate($user_id) : 15.0;

// Dynamic Trust Metrics
$trust = class_exists('Nymia_Marketplace_Reviews') ? Nymia_Marketplace_Reviews::get_rep_trust_metrics($user_id) : array();
?>

<div class="nymia-dashboard-workspace">
    <!-- Top Header -->
    <div class="nymia-dash-header">
        <div>
            <div style="display:inline-flex; align-items:center; gap:8px; flex-wrap:wrap; margin-bottom:8px;">
                <div style="display:inline-flex; align-items:center; gap:6px; background:#eff6ff; border:1px solid #bfdbfe; color:#1e40af; padding:4px 12px; border-radius:20px; font-size:12px; font-weight:700;">
                    <span><?php echo esc_html($role_badge_icon); ?></span>
                    <span><?php echo esc_html($role_badge_title); ?> &bull; <?php echo esc_html($role_badge_territory); ?></span>
                </div>
                <!-- Trust Metrics Badges -->
                <div style="display:inline-flex; align-items:center; gap:6px; background:rgba(245,158,11,0.1); border:1px solid rgba(245,158,11,0.3); color:#d97706; padding:4px 10px; border-radius:20px; font-size:12px; font-weight:700;">
                    <span>★ <?php echo esc_html($trust['avg_rating'] ?? '5.0'); ?></span>
                    <span style="color:#64748b; font-weight:500;">(<?php echo esc_html($trust['total_reviews'] ?? 0); ?> reviews)</span>
                </div>
                <div style="display:inline-flex; align-items:center; gap:6px; background:rgba(16,185,129,0.1); border:1px solid rgba(16,185,129,0.3); color:#059669; padding:4px 10px; border-radius:20px; font-size:12px; font-weight:700;">
                    <span>⚡ <?php echo esc_html($trust['avg_response_time'] ?? '< 1h'); ?> avg response</span>
                </div>
                <div style="display:inline-flex; align-items:center; gap:6px; background:rgba(99,102,241,0.1); border:1px solid rgba(99,102,241,0.3); color:#4f46e5; padding:4px 10px; border-radius:20px; font-size:12px; font-weight:700;">
                    <span>🎯 <?php echo esc_html($trust['completion_rate'] ?? '100%'); ?> completion</span>
                </div>
            </div>
            <h1 class="nymia-dash-title"><?php echo esc_html($role_badge_title); ?> <?php esc_html_e('Workspace', 'nymia'); ?></h1>
            <p class="nymia-dash-subtitle"><?php printf(esc_html__('Welcome back, %s. Manage client intake, active orders, and personal commission payouts for your assigned territory (%s).', 'nymia'), esc_html(wp_get_current_user()->display_name), esc_html($role_badge_territory)); ?></p>
        </div>
        <div class="nymia-dash-actions">
            <button class="nymia-btn nymia-btn-primary" data-open-modal="modal-rep-intake">
                <span class="dashicons dashicons-plus-alt2"></span> <?php esc_html_e('New Client & Order Intake', 'nymia'); ?>
            </button>
            <a href="<?php echo esc_url(home_url('/messages')); ?>" class="nymia-btn nymia-btn-secondary">
                <span class="dashicons dashicons-format-chat"></span> <?php esc_html_e('Assigned Chat Threads', 'nymia'); ?>
            </a>
        </div>
    </div>

    <!-- Top Row: Operational KPI Cards with 3 Context Layers -->
    <div class="nymia-kpi-grid">
        <!-- Card 1: Active In-Flight Orders -->
        <div class="nymia-kpi-card">
            <div class="nymia-kpi-top">
                <span class="nymia-kpi-label"><?php esc_html_e('Active Production Orders', 'nymia'); ?></span>
                <span class="nymia-trend-badge nymia-trend-up">● <?php echo esc_html($active_orders_count); ?> Active</span>
            </div>
            <div class="nymia-kpi-value"><?php echo esc_html($active_orders_count); ?></div>
            <div class="nymia-kpi-progress-bar">
                <div class="nymia-kpi-progress-fill fill-success" style="width: <?php echo min(100, $active_orders_count * 20); ?>%;"></div>
            </div>
            <span class="nymia-kpi-context-text"><?php esc_html_e('All orders currently in production countdown', 'nymia'); ?></span>
        </div>

        <!-- Card 2: Action Needed (Revisions / Overdue) -->
        <div class="nymia-kpi-card">
            <div class="nymia-kpi-top">
                <span class="nymia-kpi-label"><?php esc_html_e('Action-Needed Items', 'nymia'); ?></span>
                <span class="nymia-trend-badge <?php echo $action_needed_count > 0 ? 'nymia-trend-down' : 'nymia-trend-neutral'; ?>">
                    <?php echo $action_needed_count > 0 ? 'Priority Attention' : 'All Clear'; ?>
                </span>
            </div>
            <div class="nymia-kpi-value" style="color: <?php echo $action_needed_count > 0 ? '#b45309' : '#0f172a'; ?>;">
                <?php echo esc_html($action_needed_count); ?>
            </div>
            <div class="nymia-kpi-progress-bar">
                <div class="nymia-kpi-progress-fill" style="width: <?php echo $action_needed_count > 0 ? '100' : '0'; ?>%; background: #f59e0b;"></div>
            </div>
            <span class="nymia-kpi-context-text"><?php esc_html_e('Revisions requested or pending inspection', 'nymia'); ?></span>
        </div>

        <!-- Card 3: Cleared Commission Wallet -->
        <div class="nymia-kpi-card">
            <div class="nymia-kpi-top">
                <span class="nymia-kpi-label"><?php esc_html_e('Cleared Wallet Balance', 'nymia'); ?></span>
                <span class="nymia-trend-badge nymia-trend-up"><?php echo esc_html($comm_rate); ?>% Rate</span>
            </div>
            <div class="nymia-kpi-value" style="color:#10b981;">
                $<?php echo esc_html(number_format($wallet['cleared'], 2)); ?>
            </div>
            <div class="nymia-kpi-progress-bar">
                <div class="nymia-kpi-progress-fill fill-success" style="width: 100%;"></div>
            </div>
            <span class="nymia-kpi-context-text">
                Pending Clearance: $<?php echo esc_html(number_format($wallet['pending'], 2)); ?>
            </span>
        </div>

        <!-- Card 4: 90-Day Response Health -->
        <div class="nymia-kpi-card">
            <div class="nymia-kpi-top">
                <span class="nymia-kpi-label"><?php esc_html_e('24h Response Rate', 'nymia'); ?></span>
                <span class="nymia-trend-badge nymia-trend-up">Top Tier</span>
            </div>
            <div class="nymia-kpi-value">100%</div>
            <div class="nymia-kpi-progress-bar">
                <div class="nymia-kpi-progress-fill fill-success" style="width: 100%;"></div>
            </div>
            <span class="nymia-kpi-context-text"><?php esc_html_e('Avg response time: < 15 mins across 90 days', 'nymia'); ?></span>
        </div>
    </div>

    <!-- Assigned Orders Table -->
    <div class="nymia-table-card">
        <div class="nymia-table-header">
            <h2 class="nymia-table-title"><?php esc_html_e('My Assigned Client Orders', 'nymia'); ?></h2>
            <button class="nymia-btn nymia-btn-secondary" data-open-modal="modal-rep-intake" style="padding:6px 12px; font-size:12px;">
                + <?php esc_html_e('Add Client Order', 'nymia'); ?>
            </button>
        </div>
        <table class="nymia-data-table">
            <thead>
                <tr>
                    <th><?php esc_html_e('Order ID', 'nymia'); ?></th>
                    <th><?php esc_html_e('Client', 'nymia'); ?></th>
                    <th><?php esc_html_e('Service Solution', 'nymia'); ?></th>
                    <th><?php esc_html_e('Status', 'nymia'); ?></th>
                    <th><?php esc_html_e('Order Total', 'nymia'); ?></th>
                    <th><?php esc_html_e('Your Commission', 'nymia'); ?></th>
                    <th><?php esc_html_e('Actions', 'nymia'); ?></th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($assigned_orders)): foreach ($assigned_orders as $ord): 
                    $oid       = $ord['ID'];
                    $cid       = (int) get_post_meta($oid, '_nymia_client_id', true);
                    $cuser     = get_userdata($cid);
                    $cname     = $cuser ? $cuser->display_name : __('Client #' . $cid, 'nymia');
                    $gtitle    = get_post_meta($oid, '_nymia_gig_title', true) ?: __('Custom Scope', 'nymia');
                    $total     = (float) get_post_meta($oid, '_order_total', true);
                    $comm_amt  = (float) get_post_meta($oid, '_nymia_rep_commission_amount', true);
                    $st_clean  = str_replace('wc-', '', $ord['post_status']);
                ?>
                    <tr>
                        <td><strong>#<?php echo esc_html($oid); ?></strong></td>
                        <td>
                            <strong><?php echo esc_html($cname); ?></strong><br>
                            <small style="color:#64748b;"><?php echo esc_html($cuser ? $cuser->user_email : ''); ?></small>
                        </td>
                        <td><?php echo esc_html($gtitle); ?></td>
                        <td>
                            <span class="nymia-badge nymia-badge-<?php echo esc_attr($st_clean); ?>">
                                <?php echo esc_html(strtoupper($st_clean)); ?>
                            </span>
                        </td>
                        <td>$<?php echo esc_html(number_format($total, 2)); ?></td>
                        <td><strong style="color:#10b981;">$<?php echo esc_html(number_format($comm_amt, 2)); ?></strong></td>
                        <td>
                            <a href="<?php echo esc_url(home_url('/messages?client_id=' . $cid)); ?>" class="nymia-btn nymia-btn-secondary" style="padding:4px 10px; font-size:12px;">
                                <span class="dashicons dashicons-format-chat"></span> <?php esc_html_e('Chat', 'nymia'); ?>
                            </a>
                        </td>
                    </tr>
                <?php endforeach; else: ?>
                    <tr><td colspan="7" style="text-align:center; padding:32px; color:#64748b;"><?php esc_html_e('No assigned orders found. Click "New Client & Order Intake" to onboard your first client.', 'nymia'); ?></td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- Personal Commission Wallet Section -->
    <div style="background:#fff; border:1px solid #e2e8f0; border-radius:12px; padding:28px; box-shadow:0 1px 3px rgba(0,0,0,0.05);">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:20px;">
            <div>
                <h2 style="margin:0; font-size:18px; font-weight:700;"><?php esc_html_e('Personal Commission Wallet & Payout Engine', 'nymia'); ?></h2>
                <p style="margin:4px 0 0 0; color:#64748b; font-size:13px;"><?php esc_html_e('Transparent 3-state earnings ledger: Pending -> Cleared (14-day clearance) -> Paid.', 'nymia'); ?></p>
            </div>
            <button class="nymia-btn nymia-btn-success" data-open-modal="modal-rep-payout" <?php echo ($wallet['cleared'] <= 0) ? 'disabled style="opacity:0.5;"' : ''; ?>>
                <span class="dashicons dashicons-money-alt"></span> <?php esc_html_e('Request Payout', 'nymia'); ?>
            </button>
        </div>

        <div style="display:grid; grid-template-columns: repeat(3, 1fr); gap:16px;">
            <div style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:8px; padding:18px;">
                <span style="font-size:12px; color:#646970; font-weight:600; text-transform:uppercase;"><?php esc_html_e('Pending Clearance', 'nymia'); ?></span>
                <div style="font-size:24px; font-weight:800; color:#b45309; margin-top:6px;">$<?php echo esc_html(number_format($wallet['pending'], 2)); ?></div>
                <small style="color:#92400e;"><?php esc_html_e('Held in escrow until order completion + window', 'nymia'); ?></small>
            </div>
            <div style="background:#ecfdf5; border:1px solid #a7f3d0; border-radius:8px; padding:18px;">
                <span style="font-size:12px; color:#065f46; font-weight:600; text-transform:uppercase;"><?php esc_html_e('Available Cleared', 'nymia'); ?></span>
                <div style="font-size:24px; font-weight:800; color:#10b981; margin-top:6px;">$<?php echo esc_html(number_format($wallet['cleared'], 2)); ?></div>
                <small style="color:#047857;"><?php esc_html_e('Ready for immediate withdrawal', 'nymia'); ?></small>
            </div>
            <div style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:8px; padding:18px;">
                <span style="font-size:12px; color:#646970; font-weight:600; text-transform:uppercase;"><?php esc_html_e('Total Paid to Date', 'nymia'); ?></span>
                <div style="font-size:24px; font-weight:800; color:#0f172a; margin-top:6px;">$<?php echo esc_html(number_format($wallet['paid'], 2)); ?></div>
                <small style="color:#64748b;"><?php esc_html_e('Successfully disbursed to your accounts', 'nymia'); ?></small>
            </div>
        </div>
    </div>
</div>

<!-- MODAL: FAST CLIENT INTAKE & MANUAL ORDER ENTRY -->
<div class="nymia-modal-backdrop" id="modal-rep-intake">
    <div class="nymia-modal-box">
        <h2 style="margin-top:0; font-size:20px;"><?php esc_html_e('New Client & Order Intake', 'nymia'); ?></h2>
        <p style="font-size:13px; color:#64748b; margin-bottom:20px;">
            <?php esc_html_e('Fast onboarding form. Automatically provisions client account, calculates your commission, and launches the order escrow hold.', 'nymia'); ?>
        </p>

        <form id="nymia-rep-intake-form">
            <div style="display:grid; grid-template-columns: 1fr 1fr; gap:14px; margin-bottom:14px;">
                <div>
                    <label style="display:block; font-weight:600; font-size:12px; margin-bottom:4px;"><?php esc_html_e('Client Full Name *', 'nymia'); ?></label>
                    <input type="text" name="client_name" class="regular-text" style="width:100%; border:1px solid #cbd5e1; border-radius:6px; padding:8px;" required />
                </div>
                <div>
                    <label style="display:block; font-weight:600; font-size:12px; margin-bottom:4px;"><?php esc_html_e('Valid Email Address *', 'nymia'); ?></label>
                    <input type="email" name="client_email" class="regular-text" style="width:100%; border:1px solid #cbd5e1; border-radius:6px; padding:8px;" required />
                </div>
            </div>

            <div style="display:grid; grid-template-columns: 1fr 1fr; gap:14px; margin-bottom:14px;">
                <div>
                    <label style="display:block; font-weight:600; font-size:12px; margin-bottom:4px;"><?php esc_html_e('WhatsApp / Phone *', 'nymia'); ?></label>
                    <input type="text" name="whatsapp_phone" placeholder="+1..." style="width:100%; border:1px solid #cbd5e1; border-radius:6px; padding:8px;" required />
                </div>
                <div>
                    <label style="display:block; font-weight:600; font-size:12px; margin-bottom:4px;"><?php esc_html_e('Country Code *', 'nymia'); ?></label>
                    <input type="text" name="country_code" value="<?php echo esc_attr($rep_scope === 'country' ? $rep_country['code'] : ''); ?>" placeholder="US, GB, BD, DE..." style="width:100%; border:1px solid #cbd5e1; border-radius:6px; padding:8px;" required />
                </div>
            </div>

            <div style="display:grid; grid-template-columns: 2fr 1fr; gap:14px; margin-bottom:14px;">
                <div>
                    <label style="display:block; font-weight:600; font-size:12px; margin-bottom:4px;"><?php esc_html_e('Service Vertical / Scope *', 'nymia'); ?></label>
                    <select name="gig_id" style="width:100%; border:1px solid #cbd5e1; border-radius:6px; padding:8px;">
                        <option value="1">Website Development (WordPress / Webflow)</option>
                        <option value="2">UI/UX Design & High-Fidelity Prototype</option>
                        <option value="3">Flutter Mobile Application</option>
                        <option value="4">Graphics Design & Brand Identity</option>
                        <option value="5">Shopify / E-Commerce Build</option>
                    </select>
                </div>
                <div>
                    <label style="display:block; font-weight:600; font-size:12px; margin-bottom:4px;"><?php esc_html_e('Order Amount ($) *', 'nymia'); ?></label>
                    <input type="number" step="0.01" name="order_amount" placeholder="500.00" style="width:100%; border:1px solid #cbd5e1; border-radius:6px; padding:8px;" required />
                </div>
            </div>

            <div style="margin-bottom:16px;">
                <label style="display:block; font-weight:600; font-size:12px; margin-bottom:4px;"><?php esc_html_e('Project Scope & Client Brief:', 'nymia'); ?></label>
                <textarea name="project_brief" rows="3" style="width:100%; border:1px solid #cbd5e1; border-radius:6px; padding:8px; font-size:12px;" placeholder="<?php esc_attr_e('Summary of deliverables agreed with client...', 'nymia'); ?>" required></textarea>
            </div>

            <div style="display:flex; justify-content:flex-end; gap:12px;">
                <button type="button" class="nymia-btn nymia-btn-secondary" data-close-modal><?php esc_html_e('Cancel', 'nymia'); ?></button>
                <button type="submit" class="nymia-btn nymia-btn-primary"><?php esc_html_e('Submit & Launch Order', 'nymia'); ?></button>
            </div>
        </form>
    </div>
</div>
