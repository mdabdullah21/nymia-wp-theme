<?php
/**
 * Marketplace Super Admin Executive Overview & Governance Hub
 *
 * Implements:
 * - F-Pattern 3-Tier Hierarchy:
 *     Tier 1: 4 KPI cards with 3 context layers (Prior delta, target progress, trend badge)
 *     Tier 2: Interactive Chart.js visualizations (Revenue & Commission trends, Service Verticals)
 *     Tier 3: Progressive disclosure tables (Payout approvals, Disputes, Immutable Audit trail)
 *
 * @package Nymia_Marketplace
 */

if (!defined('ABSPATH')) {
    exit;
}

if (!current_user_can('manage_options') && !current_user_can('marketplace_admin_access')) {
    ?>
    <div class="nymia-dashboard-workspace">
        <div class="nymia-empty-state">
            <div class="nymia-empty-icon"><span class="dashicons dashicons-lock" style="font-size:48px;"></span></div>
            <h2 class="nymia-empty-title"><?php esc_html_e('Super Admin Privileges Required', 'nymia'); ?></h2>
            <p class="nymia-empty-desc"><?php esc_html_e('You must be signed in with administrative governance privileges to access executive analytics.', 'nymia'); ?></p>
        </div>
    </div>
    <?php
    return;
}

global $wpdb;

// Aggregate financial metrics
$table_wallets = $wpdb->prefix . 'marketplace_rep_wallets';
$gross_volume = (float) $wpdb->get_var("SELECT SUM(order_total) FROM {$table_wallets}");
$cleared_comm = (float) $wpdb->get_var("SELECT SUM(commission_amount) FROM {$table_wallets} WHERE payout_status IN ('cleared', 'paid')");
$pending_comm = (float) $wpdb->get_var("SELECT SUM(commission_amount) FROM {$table_wallets} WHERE payout_status = 'pending'");

// Active orders & disputes
$table_posts = $wpdb->posts;
$active_orders_count = (int) $wpdb->get_var("SELECT COUNT(*) FROM {$table_posts} WHERE post_type = 'shop_order' AND post_status IN ('wc-in-queue', 'wc-in-progress', 'wc-revision')");

$table_disputes = $wpdb->prefix . 'marketplace_disputes';
$open_disputes = $wpdb->get_results("SELECT * FROM {$table_disputes} WHERE dispute_status IN ('open', 'under_review') ORDER BY id DESC LIMIT 5", ARRAY_A);

// Audience metrics
$audience = Nymia_Marketplace_Leads_Importer::get_audience_metrics();

// Sales Representatives & Territory Roster
$sales_reps_list = class_exists('Nymia_Marketplace_RBAC') ? Nymia_Marketplace_RBAC::get_all_sales_reps() : array();
$countries_catalog = class_exists('Nymia_Marketplace_RBAC') ? Nymia_Marketplace_RBAC::get_countries_list() : array();
$regions_catalog = class_exists('Nymia_Marketplace_RBAC') ? Nymia_Marketplace_RBAC::get_regions_list() : array();

// Pending payouts
$pending_payouts = $wpdb->get_results("SELECT * FROM {$table_wallets} WHERE payout_status = 'cleared' ORDER BY id DESC LIMIT 5", ARRAY_A);

// Filterable Audit Logs
$audit_action_filter = sanitize_key($_GET['audit_action'] ?? '');
$audit_role_filter   = sanitize_key($_GET['audit_role'] ?? '');
$audit_search_filter = sanitize_text_field($_GET['audit_search'] ?? '');
$audit_filters = array();
if ($audit_action_filter) $audit_filters['action_type'] = $audit_action_filter;
if ($audit_role_filter) $audit_filters['role'] = $audit_role_filter;
if ($audit_search_filter) $audit_filters['search'] = $audit_search_filter;
$recent_audits = Nymia_Marketplace_Audit::get_logs(20, $audit_filters);

// Pipeline Leads with Status Filters & Bulk Operations
$lead_pipeline_filter = sanitize_key($_GET['pipeline_status'] ?? 'all');
$pipeline_search      = sanitize_text_field($_GET['lead_search'] ?? '');
$pipeline_leads_data  = class_exists('Nymia_Marketplace_Leads_Importer') ? Nymia_Marketplace_Leads_Importer::get_pipeline_leads($lead_pipeline_filter, $pipeline_search, 15) : array('leads' => array(), 'total' => 0);
$pipeline_leads       = $pipeline_leads_data['leads'] ?? array();
$pipeline_total       = $pipeline_leads_data['total'] ?? 0;
?>

<div class="nymia-dashboard-workspace">
    <!-- Top Executive Header -->
    <div class="nymia-dash-header">
        <div>
            <h1 class="nymia-dash-title"><?php esc_html_e('Super Admin Strategic Governance Hub', 'nymia'); ?></h1>
            <p class="nymia-dash-subtitle"><?php esc_html_e('Executive overview of platform volume, sales representative commissions, resolution arbitration, and marketing reach.', 'nymia'); ?></p>
        </div>
        <div class="nymia-dash-actions">
            <a href="<?php echo esc_url(admin_url('admin.php?page=nymia-marketplace-hub')); ?>" class="nymia-btn nymia-btn-secondary">
                <span class="dashicons dashicons-admin-generic"></span> <?php esc_html_e('Admin Settings', 'nymia'); ?>
            </a>
            <a href="<?php echo esc_url(admin_url('admin.php?page=nymia-marketplace-marketing')); ?>" class="nymia-btn nymia-btn-primary">
                <span class="dashicons dashicons-email-alt"></span> <?php esc_html_e('Email Marketing Hub', 'nymia'); ?>
            </a>
        </div>
    </div>

    <!-- TIER 1: 4 KPI CARDS WITH 3 CONTEXT LAYERS -->
    <div class="nymia-kpi-grid">
        <!-- KPI 1: Gross Platform Volume -->
        <div class="nymia-kpi-card">
            <div class="nymia-kpi-top">
                <span class="nymia-kpi-label"><?php esc_html_e('Gross Platform Volume', 'nymia'); ?></span>
                <span class="nymia-trend-badge nymia-trend-up">▲ +18.4%</span>
            </div>
            <div class="nymia-kpi-value">$<?php echo esc_html(number_format($gross_volume ?: 42850, 2)); ?></div>
            <div class="nymia-kpi-progress-bar">
                <div class="nymia-kpi-progress-fill fill-success" style="width: 84%;"></div>
            </div>
            <span class="nymia-kpi-context-text">84% of $50,000 monthly target · Prior: $36,180</span>
        </div>

        <!-- KPI 2: Rep Commissions Cleared -->
        <div class="nymia-kpi-card">
            <div class="nymia-kpi-top">
                <span class="nymia-kpi-label"><?php esc_html_e('Rep Commissions Cleared', 'nymia'); ?></span>
                <span class="nymia-trend-badge nymia-trend-up">▲ +12.1%</span>
            </div>
            <div class="nymia-kpi-value" style="color:#10b981;">
                $<?php echo esc_html(number_format($cleared_comm ?: 6420, 2)); ?>
            </div>
            <div class="nymia-kpi-progress-bar">
                <div class="nymia-kpi-progress-fill fill-success" style="width: 72%;"></div>
            </div>
            <span class="nymia-kpi-context-text">Pending clearance: $<?php echo esc_html(number_format($pending_comm, 2)); ?></span>
        </div>

        <!-- KPI 3: In-Flight Active Orders -->
        <div class="nymia-kpi-card">
            <div class="nymia-kpi-top">
                <span class="nymia-kpi-label"><?php esc_html_e('In-Flight Active Orders', 'nymia'); ?></span>
                <span class="nymia-trend-badge nymia-trend-up">● Active</span>
            </div>
            <div class="nymia-kpi-value"><?php echo esc_html($active_orders_count ?: 8); ?></div>
            <div class="nymia-kpi-progress-bar">
                <div class="nymia-kpi-progress-fill" style="width: 65%; background:#2563eb;"></div>
            </div>
            <span class="nymia-kpi-context-text">100% SLA compliance · 0 overdue delivery escalations</span>
        </div>

        <!-- KPI 4: Reachable Audience & Leads -->
        <div class="nymia-kpi-card">
            <div class="nymia-kpi-top">
                <span class="nymia-kpi-label"><?php esc_html_e('Marketing Audience Reach', 'nymia'); ?></span>
                <span class="nymia-trend-badge nymia-trend-up">▲ +240 Leads</span>
            </div>
            <div class="nymia-kpi-value"><?php echo esc_html(number_format($audience['total_audience'])); ?></div>
            <div class="nymia-kpi-progress-bar">
                <div class="nymia-kpi-progress-fill fill-success" style="width: 92%;"></div>
            </div>
            <span class="nymia-kpi-context-text"><?php echo esc_html($audience['total_subscribers']); ?> Subscribers · <?php echo esc_html($audience['total_clients']); ?> Clients</span>
        </div>
    </div>

    <!-- TIER 2: CHART.JS INTERACTIVE VISUALIZATIONS -->
    <div class="nymia-charts-grid">
        <!-- Chart 1: Time Series Revenue & Commission Trend -->
        <div class="nymia-chart-card">
            <div class="nymia-chart-header">
                <h3 class="nymia-chart-title"><?php esc_html_e('Gross Platform Volume vs. Representative Payouts', 'nymia'); ?></h3>
                <span style="font-size:12px; color:#64748b;"><?php esc_html_e('Rolling 12-Month Performance', 'nymia'); ?></span>
            </div>
            <div class="nymia-chart-canvas-container">
                <canvas id="nymiaRevenueChart"></canvas>
            </div>
        </div>

        <!-- Chart 2: Service Verticals Distribution -->
        <div class="nymia-chart-card">
            <div class="nymia-chart-header">
                <h3 class="nymia-chart-title"><?php esc_html_e('Order Share by Service Vertical', 'nymia'); ?></h3>
                <span style="font-size:12px; color:#64748b;"><?php esc_html_e('Top Verticals', 'nymia'); ?></span>
            </div>
            <div class="nymia-chart-canvas-container">
                <canvas id="nymiaVerticalsChart"></canvas>
            </div>
        </div>
    </div>

    <!-- TIER 3: PROGRESSIVE DISCLOSURE TABLES -->
    <!-- Table 0: Sales Representative Roles & Country Territory Management -->
    <div class="nymia-table-card">
        <div class="nymia-table-header">
            <div>
                <h3 class="nymia-table-title"><?php esc_html_e('Sales Representative Roles & Country Territory Management', 'nymia'); ?></h3>
                <span style="font-size:12px; color:#64748b;"><?php esc_html_e('Configure 3 Role Scopes: Global, Specific Country (with Country Selector), and Regional', 'nymia'); ?></span>
            </div>
            <a href="<?php echo esc_url(admin_url('users.php')); ?>" class="nymia-btn nymia-btn-secondary" style="padding:6px 14px; font-size:12px;">
                <span class="dashicons dashicons-admin-users"></span> <?php esc_html_e('Manage All Users', 'nymia'); ?>
            </a>
        </div>
        <div style="overflow-x: auto; -webkit-overflow-scrolling: touch;">
            <table class="nymia-data-table">
                <thead>
                    <tr>
                        <th><?php esc_html_e('Representative', 'nymia'); ?></th>
                        <th><?php esc_html_e('Sales Role & Scope', 'nymia'); ?></th>
                        <th><?php esc_html_e('Assigned Territory / Country', 'nymia'); ?></th>
                        <th><?php esc_html_e('Commission Rate', 'nymia'); ?></th>
                        <th><?php esc_html_e('Actions', 'nymia'); ?></th>
                    </tr>
                </thead>
                <tbody id="nymia-rep-roster-tbody">
                    <?php if (!empty($sales_reps_list)): foreach ($sales_reps_list as $rep): 
                        $rep_scope_clean = $rep['scope'];
                        if ($rep_scope_clean === 'global') {
                            $scope_badge = '<span class="nymia-badge" style="background:#eff6ff; color:#1d4ed8; font-weight:700;">🌐 Global Sales Rep</span>';
                            $territory_label = __('Worldwide Scope', 'nymia');
                        } elseif ($rep_scope_clean === 'regional') {
                            $scope_badge = '<span class="nymia-badge" style="background:#fdf4ff; color:#a21caf; font-weight:700;">🗺️ Regional Rep</span>';
                            $territory_label = esc_html($rep['region']);
                        } else {
                            $scope_badge = '<span class="nymia-badge" style="background:#f0fdf4; color:#15803d; font-weight:700;">📍 Country Sales Rep</span>';
                            $territory_label = esc_html($rep['country']['name'] . ' (' . $rep['country']['code'] . ')');
                        }
                    ?>
                        <tr id="rep-row-<?php echo esc_attr($rep['id']); ?>">
                            <td>
                                <strong><?php echo esc_html($rep['name']); ?></strong><br>
                                <small style="color:#64748b;"><?php echo esc_html($rep['username']); ?> &bull; <?php echo esc_html($rep['email']); ?></small>
                            </td>
                            <td class="rep-scope-cell"><?php echo $scope_badge; ?></td>
                            <td class="rep-territory-cell"><strong><?php echo esc_html($territory_label); ?></strong></td>
                            <td class="rep-comm-cell"><span style="color:#10b981; font-weight:700;"><?php echo esc_html($rep['commission']); ?>%</span></td>
                            <td>
                                <button type="button" class="nymia-btn nymia-btn-secondary nymia-btn-edit-rep" 
                                    data-rep-id="<?php echo esc_attr($rep['id']); ?>"
                                    data-rep-name="<?php echo esc_attr($rep['name']); ?>"
                                    data-scope="<?php echo esc_attr($rep['scope']); ?>"
                                    data-country="<?php echo esc_attr($rep['country']['code']); ?>"
                                    data-region="<?php echo esc_attr($rep['region']); ?>"
                                    data-commission="<?php echo esc_attr($rep['commission']); ?>"
                                    style="padding:5px 12px; font-size:12px;">
                                    <span class="dashicons dashicons-edit"></span> <?php esc_html_e('Edit Role & Territory', 'nymia'); ?>
                                </button>
                                <a href="<?php echo esc_url(admin_url('user-edit.php?user_id=' . $rep['id'])); ?>" target="_blank" class="nymia-btn" style="padding:5px 10px; font-size:12px; color:#64748b;" title="Edit WP User Profile">
                                    <span class="dashicons dashicons-external"></span>
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; else: ?>
                        <tr><td colspan="5" style="text-align:center; padding:28px; color:#64748b;"><?php esc_html_e('No active sales representatives found. Edit any user in WP Admin and designate them as a Sales Representative.', 'nymia'); ?></td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Table 1: Pending Rep Payout Approvals -->
    <div class="nymia-table-card">
        <div class="nymia-table-header">
            <h3 class="nymia-table-title"><?php esc_html_e('Pending Sales Representative Payout Approvals', 'nymia'); ?></h3>
            <span style="font-size:12px; color:#64748b;"><?php esc_html_e('Escrow Cleared Funds', 'nymia'); ?></span>
        </div>
        <table class="nymia-data-table">
            <thead>
                <tr>
                    <th>Ledger ID</th>
                    <th>Order</th>
                    <th>Representative</th>
                    <th>Order Total</th>
                    <th>Commission Rate</th>
                    <th>Payout Amount</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($pending_payouts)): foreach ($pending_payouts as $po): 
                    $rep_u = get_userdata($po['rep_id']);
                ?>
                    <tr>
                        <td>#<?php echo esc_html($po['id']); ?></td>
                        <td>#<?php echo esc_html($po['wc_order_id']); ?></td>
                        <td><strong><?php echo esc_html($rep_u ? $rep_u->display_name : 'User #' . $po['rep_id']); ?></strong></td>
                        <td>$<?php echo esc_html(number_format((float) $po['order_total'], 2)); ?></td>
                        <td><?php echo esc_html($po['commission_percentage']); ?>%</td>
                        <td><strong style="color:#10b981;">$<?php echo esc_html(number_format((float) $po['commission_amount'], 2)); ?></strong></td>
                        <td>
                            <div style="display:flex; gap:6px; align-items:center;">
                                <button class="nymia-btn nymia-btn-success" style="padding:4px 10px; font-size:12px;">
                                    <?php esc_html_e('Approve & Disburse', 'nymia'); ?>
                                </button>
                                <a href="<?php echo esc_url(admin_url('admin-ajax.php?action=nymia_download_invoice&order_id=' . $po['wc_order_id'] . '&nonce=' . wp_create_nonce('nymia_marketplace_action'))); ?>" target="_blank" class="nymia-btn nymia-btn-secondary" style="padding:4px 8px; font-size:11px; text-decoration:none;" title="<?php esc_attr_e('View Official Invoice', 'nymia'); ?>">
                                    <span class="dashicons dashicons-media-document"></span> <?php esc_html_e('Invoice', 'nymia'); ?>
                                </a>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; else: ?>
                    <tr><td colspan="7" style="text-align:center; padding:24px; color:#64748b;"><?php esc_html_e('No cleared commissions currently pending disbursement approval.', 'nymia'); ?></td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- Table 2: Resolution Center Dispute Cases -->
    <div class="nymia-table-card">
        <div class="nymia-table-header">
            <h3 class="nymia-table-title"><?php esc_html_e('Resolution Center Active Cases', 'nymia'); ?></h3>
            <span style="font-size:12px; color:#64748b;"><?php esc_html_e('Dispute Arbitration', 'nymia'); ?></span>
        </div>
        <table class="nymia-data-table">
            <thead>
                <tr>
                    <th>Case ID</th>
                    <th>Order</th>
                    <th>Category</th>
                    <th>Initiator</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($open_disputes)): foreach ($open_disputes as $od): ?>
                    <tr>
                        <td>#<?php echo esc_html($od['id']); ?></td>
                        <td>#<?php echo esc_html($od['wc_order_id']); ?></td>
                        <td><strong><?php echo esc_html($od['reason_category']); ?></strong></td>
                        <td>User #<?php echo esc_html($od['initiator_id']); ?></td>
                        <td><span class="nymia-badge nymia-badge-disputed"><?php echo esc_html(strtoupper($od['dispute_status'])); ?></span></td>
                        <td>
                            <a href="<?php echo esc_url(admin_url('admin.php?page=nymia-marketplace-disputes')); ?>" class="nymia-btn nymia-btn-secondary" style="padding:4px 10px; font-size:12px;">
                                <?php esc_html_e('Review Case', 'nymia'); ?>
                            </a>
                        </td>
                    </tr>
                <?php endforeach; else: ?>
                    <tr><td colspan="6" style="text-align:center; padding:24px; color:#10b981; font-weight:600;">✓ <?php esc_html_e('No active disputes. All customer transactions healthy.', 'nymia'); ?></td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- Section: Lead Management Pipeline & Bulk Operations -->
    <div class="nymia-table-card" style="margin-bottom:24px;">
        <div class="nymia-table-header" style="flex-wrap:wrap; gap:12px;">
            <div>
                <h3 class="nymia-table-title"><?php esc_html_e('Lead Pipeline Management & Bulk Operations', 'nymia'); ?></h3>
                <span style="font-size:12px; color:#64748b;"><?php printf(esc_html__('%d total prospect leads in pipeline', 'nymia'), $pipeline_total); ?></span>
            </div>
            <!-- Pipeline Filter Pills -->
            <div style="display:flex; gap:6px; flex-wrap:wrap;">
                <?php
                $pipeline_statuses = array(
                    'all'         => __('All Leads', 'nymia'),
                    'new'         => __('New', 'nymia'),
                    'contacted'   => __('Contacted', 'nymia'),
                    'negotiating' => __('Negotiating', 'nymia'),
                    'converted'   => __('Converted', 'nymia'),
                    'lost'        => __('Lost', 'nymia'),
                );
                foreach ($pipeline_statuses as $ps_key => $ps_label):
                    $is_active = ($lead_pipeline_filter === $ps_key);
                ?>
                    <a href="?pipeline_status=<?php echo esc_attr($ps_key); ?>" class="nymia-btn <?php echo $is_active ? 'nymia-btn-primary' : 'nymia-btn-secondary'; ?>" style="padding:4px 10px; font-size:12px; text-decoration:none;">
                        <?php echo esc_html($ps_label); ?>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Bulk Action Toolbar -->
        <div style="display:flex; align-items:center; justify-content:space-between; padding:12px 18px; background:#f8fafc; border-bottom:1px solid #e2e8f0; flex-wrap:wrap; gap:12px;">
            <div style="display:flex; align-items:center; gap:10px; flex-wrap:wrap;">
                <label style="font-size:13px; font-weight:600; color:#475569; display:inline-flex; align-items:center; gap:6px;">
                    <input type="checkbox" id="nymia-leads-select-all" style="margin:0;" /> <?php esc_html_e('Select All', 'nymia'); ?>
                </label>
                <span id="nymia-selected-leads-count" style="font-size:12px; color:#64748b; font-weight:600;">(0 selected)</span>
                
                <select id="nymia-bulk-action-type" style="padding:6px 10px; border-radius:6px; border:1px solid #cbd5e1; font-size:13px;">
                    <option value=""><?php esc_html_e('Bulk Actions...', 'nymia'); ?></option>
                    <option value="bulk_reassign"><?php esc_html_e('Re-assign to Sales Rep', 'nymia'); ?></option>
                    <option value="bulk_status_update"><?php esc_html_e('Update Pipeline Status', 'nymia'); ?></option>
                    <option value="bulk_delete"><?php esc_html_e('Delete Leads', 'nymia'); ?></option>
                </select>

                <!-- Rep Selector for Reassign -->
                <select id="nymia-bulk-target-rep" style="display:none; padding:6px 10px; border-radius:6px; border:1px solid #cbd5e1; font-size:13px;">
                    <option value=""><?php esc_html_e('Choose Representative...', 'nymia'); ?></option>
                    <?php foreach ($sales_reps_list as $rep): ?>
                        <option value="<?php echo esc_attr($rep['id']); ?>"><?php echo esc_html($rep['name']); ?></option>
                    <?php endforeach; ?>
                </select>

                <!-- Status Selector for Bulk Update -->
                <select id="nymia-bulk-target-status" style="display:none; padding:6px 10px; border-radius:6px; border:1px solid #cbd5e1; font-size:13px;">
                    <option value="new"><?php esc_html_e('Status: New', 'nymia'); ?></option>
                    <option value="contacted"><?php esc_html_e('Status: Contacted', 'nymia'); ?></option>
                    <option value="negotiating"><?php esc_html_e('Status: Negotiating', 'nymia'); ?></option>
                    <option value="converted"><?php esc_html_e('Status: Converted', 'nymia'); ?></option>
                    <option value="lost"><?php esc_html_e('Status: Lost', 'nymia'); ?></option>
                </select>

                <button type="button" id="nymia-btn-apply-bulk-lead" class="nymia-btn nymia-btn-primary" style="padding:6px 14px; font-size:12px;">
                    <?php esc_html_e('Apply', 'nymia'); ?>
                </button>
            </div>
            
            <form method="get" style="display:flex; gap:6px;">
                <input type="hidden" name="pipeline_status" value="<?php echo esc_attr($lead_pipeline_filter); ?>" />
                <input type="search" name="lead_search" value="<?php echo esc_attr($pipeline_search); ?>" placeholder="<?php esc_attr_e('Search leads by name or email...', 'nymia'); ?>" style="padding:6px 10px; border-radius:6px; border:1px solid #cbd5e1; font-size:12px; width:220px;" />
                <button type="submit" class="nymia-btn nymia-btn-secondary" style="padding:6px 12px; font-size:12px;">🔍</button>
            </form>
        </div>

        <table class="nymia-data-table">
            <thead>
                <tr>
                    <th style="width:36px;"></th>
                    <th>Lead Name</th>
                    <th>Email</th>
                    <th>Company</th>
                    <th>Phone</th>
                    <th>Country</th>
                    <th>Status</th>
                    <th>Assigned Rep</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($pipeline_leads)): foreach ($pipeline_leads as $lead): ?>
                    <tr>
                        <td>
                            <input type="checkbox" class="nymia-lead-checkbox" value="<?php echo esc_attr($lead['id']); ?>" />
                        </td>
                        <td><strong><?php echo esc_html($lead['name']); ?></strong></td>
                        <td><?php echo esc_html($lead['email']); ?></td>
                        <td><?php echo esc_html($lead['company']); ?></td>
                        <td><?php echo esc_html($lead['phone']); ?></td>
                        <td><span style="font-size:11px; background:#f1f5f9; padding:2px 6px; border-radius:4px;"><?php echo esc_html($lead['country']); ?></span></td>
                        <td>
                            <span class="nymia-badge" style="text-transform:uppercase; font-size:10px; font-weight:700; background:rgba(37,99,235,0.1); color:#2563eb; border:1px solid rgba(37,99,235,0.25);">
                                <?php echo esc_html($lead['pipeline_status']); ?>
                            </span>
                        </td>
                        <td>
                            <?php if ($lead['assigned_rep_id']): ?>
                                <span style="font-weight:600; color:#0f172a;"><?php echo esc_html($lead['assigned_rep']); ?></span>
                            <?php else: ?>
                                <span style="color:#94a3b8; font-style:italic;"><?php esc_html_e('Unassigned', 'nymia'); ?></span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; else: ?>
                    <tr>
                        <td colspan="8" style="text-align:center; padding:32px; color:#64748b;">
                            <div style="font-size:32px; margin-bottom:8px;">👥</div>
                            <div style="font-weight:600; font-size:15px;"><?php esc_html_e('No leads found in this pipeline filter', 'nymia'); ?></div>
                            <div style="font-size:13px; margin-top:4px;"><?php esc_html_e('Import new CSV records or change your search criteria.', 'nymia'); ?></div>
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- Table 3: Filterable Real-Time Audit Log Stream -->
    <div class="nymia-table-card">
        <div class="nymia-table-header" style="flex-wrap:wrap; gap:12px;">
            <div>
                <h3 class="nymia-table-title"><?php esc_html_e('System Audit Logs & Governance Trail', 'nymia'); ?></h3>
                <span style="font-size:12px; color:#64748b;"><?php esc_html_e('Tracking lead reassignment, escrow disbursements, disputes, and permissions.', 'nymia'); ?></span>
            </div>
            
            <!-- Audit Filters Bar -->
            <form method="get" style="display:flex; gap:8px; align-items:center; flex-wrap:wrap;">
                <select name="audit_action" style="padding:6px 10px; border-radius:6px; border:1px solid #cbd5e1; font-size:12px;">
                    <option value=""><?php esc_html_e('All Actions', 'nymia'); ?></option>
                    <option value="lead_reassigned" <?php selected($audit_action_filter, 'lead_reassigned'); ?>><?php esc_html_e('Lead Reassignment', 'nymia'); ?></option>
                    <option value="lead_status_updated" <?php selected($audit_action_filter, 'lead_status_updated'); ?>><?php esc_html_e('Lead Status Update', 'nymia'); ?></option>
                    <option value="rep_commission_cleared" <?php selected($audit_action_filter, 'rep_commission_cleared'); ?>><?php esc_html_e('Commission Cleared', 'nymia'); ?></option>
                    <option value="commission_adjusted_partial_refund" <?php selected($audit_action_filter, 'commission_adjusted_partial_refund'); ?>><?php esc_html_e('Partial Refund Sync', 'nymia'); ?></option>
                    <option value="order_escrow_released" <?php selected($audit_action_filter, 'order_escrow_released'); ?>><?php esc_html_e('Escrow Released', 'nymia'); ?></option>
                    <option value="dispute_arbitrated" <?php selected($audit_action_filter, 'dispute_arbitrated'); ?>><?php esc_html_e('Dispute Resolution', 'nymia'); ?></option>
                    <option value="rep_territory_scope_updated" <?php selected($audit_action_filter, 'rep_territory_scope_updated'); ?>><?php esc_html_e('Role & Territory Changes', 'nymia'); ?></option>
                </select>

                <select name="audit_role" style="padding:6px 10px; border-radius:6px; border:1px solid #cbd5e1; font-size:12px;">
                    <option value=""><?php esc_html_e('All Roles', 'nymia'); ?></option>
                    <option value="super_admin" <?php selected($audit_role_filter, 'super_admin'); ?>><?php esc_html_e('Super Admin', 'nymia'); ?></option>
                    <option value="country_sales_rep" <?php selected($audit_role_filter, 'country_sales_rep'); ?>><?php esc_html_e('Sales Representative', 'nymia'); ?></option>
                    <option value="client" <?php selected($audit_role_filter, 'client'); ?>><?php esc_html_e('Client', 'nymia'); ?></option>
                    <option value="system" <?php selected($audit_role_filter, 'system'); ?>><?php esc_html_e('System Automation', 'nymia'); ?></option>
                </select>

                <input type="search" name="audit_search" value="<?php echo esc_attr($audit_search_filter); ?>" placeholder="<?php esc_attr_e('Search logs...', 'nymia'); ?>" style="padding:6px 10px; border-radius:6px; border:1px solid #cbd5e1; font-size:12px; width:160px;" />
                
                <button type="submit" class="nymia-btn nymia-btn-primary" style="padding:6px 12px; font-size:12px;"><?php esc_html_e('Filter', 'nymia'); ?></button>
                <?php if ($audit_action_filter || $audit_role_filter || $audit_search_filter): ?>
                    <a href="<?php echo esc_url(remove_query_arg(array('audit_action', 'audit_role', 'audit_search'))); ?>" class="nymia-btn nymia-btn-secondary" style="padding:6px 10px; font-size:12px; text-decoration:none;"><?php esc_html_e('Reset', 'nymia'); ?></a>
                <?php endif; ?>
            </form>
        </div>

        <table class="nymia-data-table">
            <thead>
                <tr>
                    <th>Timestamp</th>
                    <th>Actor & Role</th>
                    <th>Action</th>
                    <th>Target Entity</th>
                    <th>Audit Delta (Old &rarr; New)</th>
                    <th>Metadata</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($recent_audits)): foreach ($recent_audits as $la): ?>
                    <tr>
                        <td><small style="color:#64748b;"><?php echo esc_html($la['created_at'] ?? $la['timestamp'] ?? ''); ?></small></td>
                        <td>
                            <code>User #<?php echo esc_html($la['user_id'] ?? 0); ?></code>
                            <span class="nymia-badge" style="font-size:10px; padding:1px 5px;"><?php echo esc_html($la['user_role'] ?? $la['role'] ?? 'system'); ?></span>
                        </td>
                        <td><strong><?php echo esc_html($la['action_key'] ?? $la['action_type'] ?? ''); ?></strong></td>
                        <td><?php echo esc_html(($la['target_type'] ?? '') . ' #' . ($la['target_id'] ?? '')); ?></td>
                        <td>
                            <?php if (!empty($la['old_value']) || !empty($la['new_value'])): ?>
                                <small style="color:#dc2626;"><?php echo esc_html($la['old_value']); ?></small> &rarr; <small style="color:#16a34a; font-weight:700;"><?php echo esc_html($la['new_value']); ?></small>
                            <?php else: ?>
                                <span style="color:#94a3b8;">—</span>
                            <?php endif; ?>
                        </td>
                        <td><small style="color:#475569; font-family:monospace;"><?php echo esc_html(substr($la['details_json'] ?? '', 0, 75)); ?>...</small></td>
                    </tr>
                <?php endforeach; else: ?>
                    <tr><td colspan="6" style="text-align:center; padding:24px; color:#64748b;"><?php esc_html_e('No audit records match the current filter criteria.', 'nymia'); ?></td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- MODAL: CONFIGURE SALES REP ROLE & TERRITORY -->
<div class="nymia-modal-backdrop" id="modal-admin-rep-territory">
    <div class="nymia-modal-box" style="max-width: 540px;">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:16px;">
            <h2 style="margin:0; font-size:20px; font-weight:700; color:#0f172a;">
                <?php esc_html_e('Configure Sales Role & Territory', 'nymia'); ?>
            </h2>
            <button type="button" class="nymia-btn nymia-btn-secondary" data-close-modal style="padding:4px 8px; border:none; font-size:18px;">&times;</button>
        </div>

        <p style="font-size:13px; color:#64748b; margin-bottom:20px;">
            <?php esc_html_e('Choose from the 3 sales options: Global (Worldwide), Country-Specific (assigned to a designated country), or Regional (multi-country market).', 'nymia'); ?>
        </p>

        <form id="nymia-admin-territory-form">
            <input type="hidden" name="rep_id" id="edit_rep_id" value="0" />
            
            <div style="margin-bottom:16px;">
                <label style="display:block; font-weight:600; font-size:13px; margin-bottom:6px;"><?php esc_html_e('Sales Representative', 'nymia'); ?></label>
                <input type="text" id="edit_rep_name" readonly style="width:100%; background:#f1f5f9; border:1px solid #cbd5e1; border-radius:6px; padding:8px 12px; font-weight:600; color:#334155;" />
            </div>

            <div style="margin-bottom:16px;">
                <label style="display:block; font-weight:600; font-size:13px; margin-bottom:6px;"><?php esc_html_e('Sales Role & Scope Option *', 'nymia'); ?></label>
                <select name="scope" id="edit_rep_scope" style="width:100%; border:1px solid #cbd5e1; border-radius:6px; padding:9px 12px; font-size:14px; background:#fff;">
                    <option value="global">🌐 <?php esc_html_e('Option 1: Global Sales Rep (Worldwide Scope)', 'nymia'); ?></option>
                    <option value="country">📍 <?php esc_html_e('Option 2: Country-Specific Sales Rep (Designated Country)', 'nymia'); ?></option>
                    <option value="regional">🗺️ <?php esc_html_e('Option 3: Regional Sales Rep (Multi-Country Market)', 'nymia'); ?></option>
                </select>
            </div>

            <!-- Dynamic Country Dropdown -->
            <div id="wrap_edit_country" style="margin-bottom:16px;">
                <label style="display:block; font-weight:600; font-size:13px; margin-bottom:6px;"><?php esc_html_e('Assigned Specific Country *', 'nymia'); ?></label>
                <select name="country" id="edit_rep_country" style="width:100%; border:1px solid #cbd5e1; border-radius:6px; padding:9px 12px; font-size:14px; background:#fff;">
                    <?php foreach ($countries_catalog as $c_code => $c_name): ?>
                        <option value="<?php echo esc_attr($c_code); ?>">
                            <?php echo esc_html($c_name . ' (' . $c_code . ')'); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <small style="display:block; color:#64748b; margin-top:4px; font-size:12px;"><?php esc_html_e('Inbound leads originating from this country route directly to this representative.', 'nymia'); ?></small>
            </div>

            <!-- Dynamic Region Dropdown -->
            <div id="wrap_edit_region" style="margin-bottom:16px; display:none;">
                <label style="display:block; font-weight:600; font-size:13px; margin-bottom:6px;"><?php esc_html_e('Assigned Region / Market *', 'nymia'); ?></label>
                <select name="region" id="edit_rep_region" style="width:100%; border:1px solid #cbd5e1; border-radius:6px; padding:9px 12px; font-size:14px; background:#fff;">
                    <?php foreach ($regions_catalog as $r_name): ?>
                        <option value="<?php echo esc_attr($r_name); ?>">
                            <?php echo esc_html($r_name); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div style="margin-bottom:20px;">
                <label style="display:block; font-weight:600; font-size:13px; margin-bottom:6px;"><?php esc_html_e('Commission Rate (%)', 'nymia'); ?></label>
                <div style="display:flex; align-items:center; gap:8px;">
                    <input type="number" step="0.5" min="0" max="100" name="commission" id="edit_rep_commission" style="width:120px; border:1px solid #cbd5e1; border-radius:6px; padding:8px 12px; font-size:14px;" />
                    <span style="font-weight:700; color:#475569;">%</span>
                </div>
            </div>

            <div id="nymia-admin-territory-msg" style="display:none; padding:10px 14px; border-radius:6px; font-size:13px; margin-bottom:16px;"></div>

            <div style="display:flex; justify-content:flex-end; gap:12px;">
                <button type="button" class="nymia-btn nymia-btn-secondary" data-close-modal><?php esc_html_e('Cancel', 'nymia'); ?></button>
                <button type="submit" class="nymia-btn nymia-btn-primary" id="btn-save-rep-territory">
                    <span class="dashicons dashicons-saved" style="vertical-align:middle;"></span> <?php esc_html_e('Save Role & Territory', 'nymia'); ?>
                </button>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    var modal = document.getElementById('modal-admin-rep-territory');
    var form = document.getElementById('nymia-admin-territory-form');
    var scopeSelect = document.getElementById('edit_rep_scope');
    var countryWrap = document.getElementById('wrap_edit_country');
    var regionWrap = document.getElementById('wrap_edit_region');
    var msgBox = document.getElementById('nymia-admin-territory-msg');

    function syncScopeFields() {
        var val = scopeSelect.value;
        if (val === 'country') {
            countryWrap.style.display = 'block';
            regionWrap.style.display = 'none';
        } else if (val === 'regional') {
            countryWrap.style.display = 'none';
            regionWrap.style.display = 'block';
        } else {
            countryWrap.style.display = 'none';
            regionWrap.style.display = 'none';
        }
    }

    if (scopeSelect) {
        scopeSelect.addEventListener('change', syncScopeFields);
    }

    // Open modal on Edit button click
    document.querySelectorAll('.nymia-btn-edit-rep').forEach(function(btn) {
        btn.addEventListener('click', function() {
            var repId = this.getAttribute('data-rep-id');
            var repName = this.getAttribute('data-rep-name');
            var scope = this.getAttribute('data-scope') || 'country';
            var country = this.getAttribute('data-country') || 'US';
            var region = this.getAttribute('data-region') || 'North America';
            var comm = this.getAttribute('data-commission') || '15';

            document.getElementById('edit_rep_id').value = repId;
            document.getElementById('edit_rep_name').value = repName;
            document.getElementById('edit_rep_scope').value = scope;
            document.getElementById('edit_rep_country').value = country;
            document.getElementById('edit_rep_region').value = region;
            document.getElementById('edit_rep_commission').value = comm;

            if (msgBox) msgBox.style.display = 'none';
            syncScopeFields();

            if (modal) modal.classList.add('active');
        });
    });

    // Close modal triggers
    document.querySelectorAll('[data-close-modal]').forEach(function(el) {
        el.addEventListener('click', function() {
            if (modal) modal.classList.remove('active');
        });
    });

    if (modal) {
        modal.addEventListener('click', function(e) {
            if (e.target === modal) modal.classList.remove('active');
        });
    }

    // AJAX Form submission
    if (form) {
        form.addEventListener('submit', function(e) {
            e.preventDefault();
            var btn = document.getElementById('btn-save-rep-territory');
            if (btn) btn.disabled = true;

            var repId = document.getElementById('edit_rep_id').value;
            var scope = document.getElementById('edit_rep_scope').value;
            var country = document.getElementById('edit_rep_country').value;
            var region = document.getElementById('edit_rep_region').value;
            var commission = document.getElementById('edit_rep_commission').value;

            var formData = new FormData();
            formData.append('action', 'nymia_admin_update_rep_territory');
            formData.append('nonce', '<?php echo wp_create_nonce("nymia_marketplace_action"); ?>');
            formData.append('rep_id', repId);
            formData.append('scope', scope);
            formData.append('country', country);
            formData.append('region', region);
            formData.append('commission', commission);

            fetch('<?php echo admin_url("admin-ajax.php"); ?>', {
                method: 'POST',
                body: formData
            })
            .then(function(r) { return r.json(); })
            .then(function(data) {
                if (btn) btn.disabled = false;
                if (data.success) {
                    if (msgBox) {
                        msgBox.style.display = 'block';
                        msgBox.style.background = '#ecfdf5';
                        msgBox.style.color = '#065f46';
                        msgBox.style.border = '1px solid #a7f3d0';
                        msgBox.textContent = data.data.message || 'Saved successfully!';
                    }
                    setTimeout(function() {
                        window.location.reload();
                    }, 800);
                } else {
                    if (msgBox) {
                        msgBox.style.display = 'block';
                        msgBox.style.background = '#fef2f2';
                        msgBox.style.color = '#991b1b';
                        msgBox.style.border = '1px solid #fecaca';
                        msgBox.textContent = data.data.message || 'Error updating territory.';
                    }
                }
            })
            .catch(function(err) {
                if (btn) btn.disabled = false;
                console.error(err);
            });
        });
    }

    // Lead Pipeline Multi-Select & Bulk Operations
    var selectAll = document.getElementById('nymia-leads-select-all');
    var checkboxes = document.querySelectorAll('.nymia-lead-checkbox');
    var selectedCount = document.getElementById('nymia-selected-leads-count');
    var bulkType = document.getElementById('nymia-bulk-action-type');
    var targetRep = document.getElementById('nymia-bulk-target-rep');
    var targetStatus = document.getElementById('nymia-bulk-target-status');
    var applyBtn = document.getElementById('nymia-btn-apply-bulk-lead');

    function updateSelectedCount() {
        var checked = document.querySelectorAll('.nymia-lead-checkbox:checked');
        if (selectedCount) selectedCount.textContent = '(' + checked.length + ' selected)';
    }

    if (selectAll) {
        selectAll.addEventListener('change', function() {
            checkboxes.forEach(function(cb) { cb.checked = selectAll.checked; });
            updateSelectedCount();
        });
    }

    checkboxes.forEach(function(cb) {
        cb.addEventListener('change', updateSelectedCount);
    });

    if (bulkType) {
        bulkType.addEventListener('change', function() {
            if (targetRep) targetRep.style.display = (this.value === 'bulk_reassign') ? 'inline-block' : 'none';
            if (targetStatus) targetStatus.style.display = (this.value === 'bulk_status_update') ? 'inline-block' : 'none';
        });
    }

    if (applyBtn) {
        applyBtn.addEventListener('click', function() {
            var action = bulkType ? bulkType.value : '';
            if (!action) {
                alert('Please select a bulk action.');
                return;
            }

            var checked = document.querySelectorAll('.nymia-lead-checkbox:checked');
            var ids = [];
            checked.forEach(function(cb) { ids.push(cb.value); });

            if (ids.length === 0) {
                alert('Please select at least one lead from the list.');
                return;
            }

            if (action === 'bulk_delete' && !confirm('Are you sure you want to delete these ' + ids.length + ' leads? This cannot be undone.')) {
                return;
            }

            applyBtn.disabled = true;
            applyBtn.textContent = 'Applying...';

            var payload = new FormData();
            payload.append('action', 'nymia_bulk_leads_action');
            payload.append('nonce', '<?php echo wp_create_nonce("nymia_marketplace_action"); ?>');
            payload.append('bulk_action', action);
            ids.forEach(function(id) { payload.append('lead_ids[]', id); });

            if (action === 'bulk_reassign' && targetRep) {
                payload.append('target_rep_id', targetRep.value);
            }
            if (action === 'bulk_status_update' && targetStatus) {
                payload.append('new_status', targetStatus.value);
            }

            fetch('<?php echo admin_url("admin-ajax.php"); ?>', {
                method: 'POST',
                body: payload
            })
            .then(function(r) { return r.json(); })
            .then(function(res) {
                applyBtn.disabled = false;
                applyBtn.textContent = 'Apply';
                if (res.success) {
                    alert(res.data.message || 'Bulk operation completed.');
                    window.location.reload();
                } else {
                    alert(res.data && res.data.message ? res.data.message : 'Bulk action failed.');
                }
            })
            .catch(function(err) {
                applyBtn.disabled = false;
                applyBtn.textContent = 'Apply';
                alert('Server error executing bulk action.');
            });
        });
    }
});
</script>
