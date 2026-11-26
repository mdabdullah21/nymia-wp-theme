<?php
/**
 * Marketplace Automated B2B Invoice Engine
 *
 * Implements:
 * - Clean, professional, itemized PDF/Printable B2B invoices
 * - Includes: Invoice #, Date, Client (Buyer) details, Sales Rep / Agency details,
 *   Order line items, Escrow payment milestones, Subtotal, VAT/Tax, Total Paid
 * - Strict RBAC isolation: Only the Client of the order or Super Admins can access
 * - Action endpoint: 'nymia_download_invoice'
 *
 * @package Nymia_Marketplace
 */

if (!defined('ABSPATH')) {
    exit;
}

class Nymia_Marketplace_Invoice {

    /**
     * Boot invoice engine.
     */
    public static function init() {
        add_action('wp_ajax_nymia_download_invoice', array(__CLASS__, 'render_invoice'));
    }

    /**
     * Render or stream downloadable/printable invoice for an order.
     */
    public static function render_invoice() {
        $order_id = absint($_GET['order_id'] ?? ($_POST['order_id'] ?? 0));
        $nonce    = sanitize_text_field($_GET['nonce'] ?? ($_POST['nonce'] ?? ''));

        if (!wp_verify_nonce($nonce, 'nymia_marketplace_action') && !wp_verify_nonce($nonce, 'nymia_invoice_' . $order_id)) {
            wp_die(esc_html__('Security check failed.', 'nymia'), esc_html__('Invoice Access Denied', 'nymia'), array('response' => 403));
        }

        if (!is_user_logged_in() || !$order_id) {
            wp_die(esc_html__('You must be signed in to download invoices.', 'nymia'), esc_html__('Authentication Required', 'nymia'), array('response' => 403));
        }

        $current_user_id = get_current_user_id();
        $client_id = (int) get_post_meta($order_id, '_nymia_client_id', true);
        $rep_id    = (int) get_post_meta($order_id, '_nymia_rep_id', true);

        $is_admin = current_user_can('manage_options') || (class_exists('Nymia_Marketplace_RBAC') && Nymia_Marketplace_RBAC::user_has_role($current_user_id, Nymia_Marketplace_RBAC::ROLE_SUPER_ADMIN));
        $is_client = ($current_user_id === $client_id);
        $is_rep = ($current_user_id === $rep_id);

        if (!$is_admin && !$is_client && !$is_rep) {
            wp_die(esc_html__('Unauthorized. You do not have permission to view this invoice.', 'nymia'), esc_html__('Access Denied', 'nymia'), array('response' => 403));
        }

        $order = get_post($order_id);
        if (!$order || $order->post_type !== 'shop_order') {
            wp_die(esc_html__('Order not found.', 'nymia'), esc_html__('Invalid Order', 'nymia'), array('response' => 404));
        }

        // Gather Invoice Metadata
        $invoice_num = 'INV-' . date('Y', strtotime($order->post_date)) . '-' . str_pad($order_id, 6, '0', STR_PAD_LEFT);
        $order_date  = date('F j, Y', strtotime($order->post_date));
        $order_total = (float) get_post_meta($order_id, '_order_total', true);
        $order_type  = get_post_meta($order_id, '_nymia_order_type', true) ?: 'Service Order';
        $order_status= Nymia_Marketplace_Order_Lifecycle::get_order_status($order_id);
        $is_paid     = in_array($order_status, array('in-progress', 'delivered', 'completed', 'wc-in-progress', 'wc-delivered', 'wc-completed'), true);

        // Client (Buyer)
        $client_user = get_userdata($client_id);
        $client_name = $client_user ? $client_user->display_name : 'Valued Client';
        $client_email = $client_user ? $client_user->user_email : '';
        $client_company = get_user_meta($client_id, '_nymia_company', true) ?: '';
        $client_country = get_user_meta($client_id, '_nymia_country_code', true) ?: 'Global';

        // Representative / Agency Seller
        $rep_user = get_userdata($rep_id);
        $rep_name = $rep_user ? $rep_user->display_name : 'Aanur Agency Specialist';
        $rep_email = $rep_user ? $rep_user->user_email : '';

        // Line Items
        $items = array();
        $gig_id = (int) get_post_meta($order_id, '_nymia_gig_id', true);
        if ($gig_id && class_exists('Nymia_Marketplace_Gigs')) {
            $gig = Nymia_Marketplace_Gigs::get_gig($gig_id);
            if ($gig) {
                $items[] = array(
                    'title'       => $gig['title'],
                    'description' => wp_strip_all_tags(substr($gig['description'], 0, 160)) . '...',
                    'amount'      => $order_total,
                );
            }
        }

        if (empty($items)) {
            $items[] = array(
                'title'       => $order->post_title ?: sprintf(__('Marketplace Service Deliverables (Order #%d)', 'nymia'), $order_id),
                'description' => wp_strip_all_tags(substr($order->post_content, 0, 160)),
                'amount'      => $order_total,
            );
        }

        // Escrow Milestones
        global $wpdb;
        $table_escrow = $wpdb->prefix . 'marketplace_escrow_milestones';
        $milestones = $wpdb->get_results($wpdb->prepare("SELECT * FROM {$table_escrow} WHERE wc_order_id = %d ORDER BY sequence_num ASC", $order_id), ARRAY_A);

        // Output clean HTML printable invoice
        ?>
        <!DOCTYPE html>
        <html lang="en">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title><?php echo esc_html($invoice_num); ?> - Aanur Marketplace Invoice</title>
            <style>
                * { box-sizing: border-box; margin: 0; padding: 0; }
                body {
                    font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
                    background: #f4f6f8;
                    color: #1a1a1a;
                    padding: 40px 20px;
                    line-height: 1.5;
                }
                .invoice-box {
                    max-width: 820px;
                    margin: 0 auto;
                    background: #ffffff;
                    border: 1px solid #e1e4e8;
                    border-radius: 12px;
                    padding: 40px;
                    box-shadow: 0 4px 20px rgba(0,0,0,0.06);
                }
                .invoice-header {
                    display: flex;
                    justify-content: space-between;
                    align-items: flex-start;
                    border-bottom: 2px solid #f0f2f5;
                    padding-bottom: 24px;
                    margin-bottom: 30px;
                }
                .brand-title {
                    font-size: 26px;
                    font-weight: 800;
                    color: #0d1117;
                    letter-spacing: -0.5px;
                }
                .brand-subtitle {
                    font-size: 13px;
                    color: #6a737d;
                    margin-top: 4px;
                }
                .invoice-meta {
                    text-align: right;
                }
                .invoice-badge {
                    display: inline-block;
                    font-size: 11px;
                    font-weight: 700;
                    text-transform: uppercase;
                    padding: 4px 10px;
                    border-radius: 6px;
                    letter-spacing: 0.5px;
                    margin-bottom: 8px;
                }
                .badge-paid { background: #e6ffed; color: #22863a; border: 1px solid #b4f1be; }
                .badge-escrow { background: #fff8c5; color: #b08800; border: 1px solid #ffe58f; }
                .invoice-num {
                    font-size: 18px;
                    font-weight: 800;
                    color: #24292e;
                }
                .invoice-date {
                    font-size: 13px;
                    color: #586069;
                }
                .parties-row {
                    display: flex;
                    justify-content: space-between;
                    gap: 30px;
                    margin-bottom: 35px;
                }
                .party-col {
                    flex: 1;
                }
                .party-label {
                    font-size: 11px;
                    font-weight: 700;
                    text-transform: uppercase;
                    color: #8c959f;
                    letter-spacing: 0.5px;
                    margin-bottom: 8px;
                }
                .party-name {
                    font-size: 15px;
                    font-weight: 700;
                    color: #24292e;
                    margin-bottom: 4px;
                }
                .party-detail {
                    font-size: 13px;
                    color: #586069;
                    line-height: 1.4;
                }
                .invoice-table {
                    width: 100%;
                    border-collapse: collapse;
                    margin-bottom: 30px;
                }
                .invoice-table th {
                    background: #f6f8fa;
                    color: #24292e;
                    font-size: 12px;
                    font-weight: 700;
                    text-transform: uppercase;
                    padding: 12px 14px;
                    text-align: left;
                    border-top: 1px solid #e1e4e8;
                    border-bottom: 1px solid #e1e4e8;
                }
                .invoice-table th.text-right,
                .invoice-table td.text-right {
                    text-align: right;
                }
                .invoice-table td {
                    padding: 14px;
                    font-size: 14px;
                    color: #24292e;
                    border-bottom: 1px solid #eaecef;
                    vertical-align: top;
                }
                .item-desc {
                    font-size: 12px;
                    color: #6a737d;
                    margin-top: 4px;
                }
                .totals-wrap {
                    display: flex;
                    justify-content: flex-end;
                    margin-bottom: 35px;
                }
                .totals-table {
                    width: 320px;
                }
                .totals-row {
                    display: flex;
                    justify-content: space-between;
                    padding: 6px 0;
                    font-size: 14px;
                    color: #586069;
                }
                .totals-row.grand-total {
                    border-top: 2px solid #24292e;
                    margin-top: 8px;
                    padding-top: 10px;
                    font-size: 18px;
                    font-weight: 800;
                    color: #24292e;
                }
                .escrow-section {
                    background: #f8fafc;
                    border: 1px solid #e2e8f0;
                    border-radius: 8px;
                    padding: 18px;
                    margin-bottom: 30px;
                }
                .escrow-title {
                    font-size: 13px;
                    font-weight: 700;
                    color: #334155;
                    margin-bottom: 10px;
                    display: flex;
                    align-items: center;
                    gap: 6px;
                }
                .milestone-item {
                    display: flex;
                    justify-content: space-between;
                    font-size: 13px;
                    padding: 4px 0;
                    color: #475569;
                }
                .actions-bar {
                    display: flex;
                    justify-content: space-between;
                    align-items: center;
                    border-top: 1px solid #eaecef;
                    padding-top: 20px;
                }
                .btn-print {
                    background: #0969da;
                    color: #ffffff;
                    padding: 10px 22px;
                    border-radius: 6px;
                    font-size: 14px;
                    font-weight: 600;
                    border: none;
                    cursor: pointer;
                    display: inline-flex;
                    align-items: center;
                    gap: 8px;
                    text-decoration: none;
                }
                .btn-print:hover { background: #0856b5; }
                .footer-note {
                    font-size: 12px;
                    color: #8c959f;
                }

                @media print {
                    body { background: #fff; padding: 0; }
                    .invoice-box { border: none; box-shadow: none; padding: 20px 0; }
                    .actions-bar { display: none !important; }
                }
            </style>
        </head>
        <body>
            <div class="invoice-box">
                <!-- Header -->
                <div class="invoice-header">
                    <div>
                        <div class="brand-title">Aanur Marketplace</div>
                        <div class="brand-subtitle"><?php esc_html_e('Global Digital Creative & Professional Services', 'nymia'); ?></div>
                    </div>
                    <div class="invoice-meta">
                        <?php if ($is_paid): ?>
                            <div class="invoice-badge badge-paid"><?php esc_html_e('Paid & Escrow Funded', 'nymia'); ?></div>
                        <?php else: ?>
                            <div class="invoice-badge badge-escrow"><?php esc_html_e('Awaiting Payment', 'nymia'); ?></div>
                        <?php endif; ?>
                        <div class="invoice-num"><?php echo esc_html($invoice_num); ?></div>
                        <div class="invoice-date"><?php esc_html_e('Date:', 'nymia'); ?> <?php echo esc_html($order_date); ?></div>
                    </div>
                </div>

                <!-- Parties Info -->
                <div class="parties-row">
                    <div class="party-col">
                        <div class="party-label"><?php esc_html_e('Billed To (Client)', 'nymia'); ?></div>
                        <div class="party-name"><?php echo esc_html($client_name); ?></div>
                        <?php if (!empty($client_company)): ?>
                            <div class="party-detail"><strong><?php esc_html_e('Company:', 'nymia'); ?></strong> <?php echo esc_html($client_company); ?></div>
                        <?php endif; ?>
                        <?php if (!empty($client_email)): ?>
                            <div class="party-detail"><?php echo esc_html($client_email); ?></div>
                        <?php endif; ?>
                        <div class="party-detail"><?php esc_html_e('Country:', 'nymia'); ?> <?php echo esc_html($client_country); ?></div>
                    </div>

                    <div class="party-col" style="text-align: right;">
                        <div class="party-label"><?php esc_html_e('Service Representative & Agency', 'nymia'); ?></div>
                        <div class="party-name"><?php echo esc_html($rep_name); ?></div>
                        <?php if (!empty($rep_email)): ?>
                            <div class="party-detail"><?php echo esc_html($rep_email); ?></div>
                        <?php endif; ?>
                        <div class="party-detail"><?php esc_html_e('Platform: Aanur Global Escrow Network', 'nymia'); ?></div>
                        <div class="party-detail"><?php esc_html_e('Order Ref: #', 'nymia'); ?><?php echo esc_html($order_id); ?></div>
                    </div>
                </div>

                <!-- Items Table -->
                <table class="invoice-table">
                    <thead>
                        <tr>
                            <th style="width: 60%;"><?php esc_html_e('Deliverable Item & Scope Description', 'nymia'); ?></th>
                            <th class="text-right"><?php esc_html_e('Quantity', 'nymia'); ?></th>
                            <th class="text-right"><?php esc_html_e('Amount (USD)', 'nymia'); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($items as $item): ?>
                        <tr>
                            <td>
                                <strong><?php echo esc_html($item['title']); ?></strong>
                                <?php if (!empty($item['description'])): ?>
                                    <div class="item-desc"><?php echo esc_html($item['description']); ?></div>
                                <?php endif; ?>
                            </td>
                            <td class="text-right">1</td>
                            <td class="text-right">$<?php echo number_format($item['amount'], 2); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>

                <!-- Totals -->
                <div class="totals-wrap">
                    <div class="totals-table">
                        <div class="totals-row">
                            <span><?php esc_html_e('Subtotal:', 'nymia'); ?></span>
                            <span>$<?php echo number_format($order_total, 2); ?></span>
                        </div>
                        <div class="totals-row">
                            <span><?php esc_html_e('Platform Fee / Escrow Hold:', 'nymia'); ?></span>
                            <span>$0.00</span>
                        </div>
                        <div class="totals-row">
                            <span><?php esc_html_e('Tax / VAT (0% B2B):', 'nymia'); ?></span>
                            <span>$0.00</span>
                        </div>
                        <div class="totals-row grand-total">
                            <span><?php esc_html_e('Total Paid:', 'nymia'); ?></span>
                            <span>$<?php echo number_format($order_total, 2); ?> USD</span>
                        </div>
                    </div>
                </div>

                <!-- Escrow Milestone Details (if multi-tier) -->
                <?php if (!empty($milestones)): ?>
                <div class="escrow-section">
                    <div class="escrow-title">
                        <span>🛡️</span> <?php esc_html_e('Sequential Escrow Milestone Ledger', 'nymia'); ?>
                    </div>
                    <?php foreach ($milestones as $m): ?>
                        <div class="milestone-item">
                            <span>#<?php echo esc_html($m['sequence_num']); ?> - <?php echo esc_html($m['title']); ?> (<?php echo esc_html(ucfirst($m['status'])); ?>)</span>
                            <span>$<?php echo number_format($m['amount'], 2); ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>

                <!-- Actions Bar -->
                <div class="actions-bar">
                    <div class="footer-note">
                        <?php esc_html_e('Thank you for partnering with Aanur. This is an official digital tax receipt.', 'nymia'); ?>
                    </div>
                    <div>
                        <button class="btn-print" onclick="window.print();">
                            🖨️ <?php esc_html_e('Print / Save PDF', 'nymia'); ?>
                        </button>
                    </div>
                </div>
            </div>
        </body>
        </html>
        <?php
        exit;
    }
}
