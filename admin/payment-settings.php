<?php
/**
 * Multi-Gateway Payment Settings & Transaction Management Admin Page
 */

if (!defined('ABSPATH')) {
    exit;
}

function nymia_payment_settings_page() {
    if (!current_user_can('manage_options')) {
        return;
    }

    // Save settings if form submitted
    $saved_notice = false;
    if (isset($_POST['nymia_save_payment_settings']) && check_admin_referer('nymia_save_payments_nonce')) {
        // General
        update_option('nymia_payment_default_currency', sanitize_text_field($_POST['nymia_payment_default_currency'] ?? 'USD'));
        update_option('nymia_usd_to_bdt_rate', (float)($_POST['nymia_usd_to_bdt_rate'] ?? 120.00));

        // Stripe
        update_option('nymia_stripe_enabled', isset($_POST['nymia_stripe_enabled']) ? 1 : 0);
        update_option('nymia_stripe_mode', sanitize_text_field($_POST['nymia_stripe_mode'] ?? 'test'));
        update_option('nymia_stripe_publishable_key', sanitize_text_field($_POST['nymia_stripe_publishable_key'] ?? ''));
        update_option('nymia_stripe_secret_key', sanitize_text_field($_POST['nymia_stripe_secret_key'] ?? ''));

        // SSLCommerz
        update_option('nymia_sslcommerz_enabled', isset($_POST['nymia_sslcommerz_enabled']) ? 1 : 0);
        update_option('nymia_sslcommerz_mode', sanitize_text_field($_POST['nymia_sslcommerz_mode'] ?? 'sandbox'));
        update_option('nymia_sslcommerz_store_id', sanitize_text_field($_POST['nymia_sslcommerz_store_id'] ?? ''));
        update_option('nymia_sslcommerz_store_passwd', sanitize_text_field($_POST['nymia_sslcommerz_store_passwd'] ?? ''));

        // bKash
        update_option('nymia_bkash_enabled', isset($_POST['nymia_bkash_enabled']) ? 1 : 0);
        update_option('nymia_bkash_number', sanitize_text_field($_POST['nymia_bkash_number'] ?? ''));
        update_option('nymia_bkash_account_type', sanitize_text_field($_POST['nymia_bkash_account_type'] ?? 'Personal'));
        update_option('nymia_bkash_instructions', sanitize_textarea_field($_POST['nymia_bkash_instructions'] ?? ''));
        update_option('nymia_bkash_auto_approve', isset($_POST['nymia_bkash_auto_approve']) ? 'yes' : 'no');

        // Payoneer
        update_option('nymia_payoneer_enabled', isset($_POST['nymia_payoneer_enabled']) ? 1 : 0);
        update_option('nymia_payoneer_email', sanitize_email($_POST['nymia_payoneer_email'] ?? ''));
        update_option('nymia_payoneer_link', esc_url_raw($_POST['nymia_payoneer_link'] ?? ''));
        update_option('nymia_payoneer_instructions', sanitize_textarea_field($_POST['nymia_payoneer_instructions'] ?? ''));

        // BD Bank
        update_option('nymia_bank_enabled', isset($_POST['nymia_bank_enabled']) ? 1 : 0);
        update_option('nymia_bank_name', sanitize_text_field($_POST['nymia_bank_name'] ?? ''));
        update_option('nymia_bank_account_name', sanitize_text_field($_POST['nymia_bank_account_name'] ?? ''));
        update_option('nymia_bank_account_number', sanitize_text_field($_POST['nymia_bank_account_number'] ?? ''));
        update_option('nymia_bank_branch', sanitize_text_field($_POST['nymia_bank_branch'] ?? ''));
        update_option('nymia_bank_routing_number', sanitize_text_field($_POST['nymia_bank_routing_number'] ?? ''));
        update_option('nymia_bank_swift', sanitize_text_field($_POST['nymia_bank_swift'] ?? ''));
        update_option('nymia_bank_instructions', sanitize_textarea_field($_POST['nymia_bank_instructions'] ?? ''));

        $saved_notice = true;
    }

    nymia_render_admin_settings_styles();

    $active_tab = isset($_GET['tab']) ? sanitize_key($_GET['tab']) : 'gateways';
    $bdt_rate = (float) get_option('nymia_usd_to_bdt_rate', 120.00);

    // Fetch payments requiring review or recent transactions
    $orders_query = new WP_Query(array(
        'post_type'      => array('shop_order', 'nymia_order'),
        'post_status'    => 'any',
        'posts_per_page' => 50,
        'meta_query'     => array(
            array(
                'key'     => '_nymia_payment_gateway',
                'compare' => 'EXISTS'
            )
        ),
        'orderby'        => 'date',
        'order'          => 'DESC'
    ));
    ?>
    <div class="wrap nymia-stripe-wrap nymia-dashboard-overview">
        <div class="nymia-stripe-header">
            <div>
                <h1><?php esc_html_e('Multi-Gateway Payment Center', 'nymia'); ?></h1>
                <p><?php esc_html_e('Manage Stripe, SSLCommerz, bKash, Payoneer, and Direct Bangladeshi Bank Account payments with automated Escrow milestone funding.', 'nymia'); ?></p>
            </div>
            <div class="nymia-stripe-actions">
                <a class="nymia-secondary-btn" href="?page=nymia-payment-settings&tab=approvals">
                    📋 <?php esc_html_e('Transaction Approvals Hub', 'nymia'); ?>
                </a>
            </div>
        </div>

        <?php if ($saved_notice): ?>
            <div class="notice notice-success is-dismissible" style="background:#064e3b; border-color:#10b981; color:#ecfdf5; padding:12px 18px; border-radius:8px; margin-bottom:24px;">
                <p><strong>✓ <?php esc_html_e('Payment gateway configurations saved successfully!', 'nymia'); ?></strong></p>
            </div>
        <?php endif; ?>

        <!-- Navigation Tabs -->
        <nav class="nymia-dashboard-nav" style="margin-bottom:28px;">
            <a class="<?php echo $active_tab === 'gateways' ? 'active' : ''; ?>" href="?page=nymia-payment-settings&tab=gateways">
                💳 <?php esc_html_e('Gateway Credentials & Toggles', 'nymia'); ?>
            </a>
            <a class="<?php echo $active_tab === 'approvals' ? 'active' : ''; ?>" href="?page=nymia-payment-settings&tab=approvals">
                ⚡ <?php esc_html_e('Payment Approvals & TrxID Verification', 'nymia'); ?>
            </a>
        </nav>

        <?php if ($active_tab === 'gateways'): ?>
            <form method="post" action="">
                <?php wp_nonce_field('nymia_save_payments_nonce'); ?>

                <!-- General & Exchange Rate -->
                <div class="nymia-card" style="margin-bottom:24px; padding:24px; background:#141418; border-radius:12px; border:1px solid rgba(255,255,255,0.08);">
                    <h2 style="color:#BF4C1A; font-size:1.3rem; margin:0 0 16px 0;">⚙️ <?php esc_html_e('Global Currency & Exchange Rate', 'nymia'); ?></h2>
                    <div style="display:grid; grid-template-columns:1fr 1fr; gap:20px;">
                        <div>
                            <label style="display:block; color:#ccc; margin-bottom:8px; font-weight:600;"><?php esc_html_e('Default Currency', 'nymia'); ?></label>
                            <input type="text" name="nymia_payment_default_currency" value="<?php echo esc_attr(get_option('nymia_payment_default_currency', 'USD')); ?>" class="regular-text" style="width:100%; background:#1c1c24; border:1px solid #333; color:#fff; padding:10px; border-radius:6px;">
                        </div>
                        <div>
                            <label style="display:block; color:#ccc; margin-bottom:8px; font-weight:600;"><?php esc_html_e('1 USD = BDT Exchange Rate', 'nymia'); ?></label>
                            <input type="number" step="0.01" name="nymia_usd_to_bdt_rate" value="<?php echo esc_attr($bdt_rate); ?>" class="regular-text" style="width:100%; background:#1c1c24; border:1px solid #333; color:#fff; padding:10px; border-radius:6px;">
                            <span style="font-size:0.85rem; color:#888;"><?php esc_html_e('Used to convert USD gig/offer prices to BDT for bKash and SSLCommerz.', 'nymia'); ?></span>
                        </div>
                    </div>
                </div>

                <!-- 1. Stripe -->
                <div class="nymia-card" style="margin-bottom:24px; padding:24px; background:#141418; border-radius:12px; border:1px solid rgba(255,255,255,0.08);">
                    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:16px;">
                        <h2 style="color:#6366f1; font-size:1.3rem; margin:0;">💳 <?php esc_html_e('Stripe (Cards / Apple Pay / Google Pay)', 'nymia'); ?></h2>
                        <label style="display:flex; align-items:center; gap:8px; color:#fff; cursor:pointer;">
                            <input type="checkbox" name="nymia_stripe_enabled" value="1" <?php checked(get_option('nymia_stripe_enabled', 1), 1); ?>>
                            <span><?php esc_html_e('Enable Stripe', 'nymia'); ?></span>
                        </label>
                    </div>
                    <div style="display:grid; grid-template-columns:1fr 1fr; gap:20px;">
                        <div>
                            <label style="display:block; color:#ccc; margin-bottom:8px; font-weight:600;"><?php esc_html_e('Stripe Mode', 'nymia'); ?></label>
                            <select name="nymia_stripe_mode" style="width:100%; background:#1c1c24; border:1px solid #333; color:#fff; padding:10px; border-radius:6px;">
                                <option value="test" <?php selected(get_option('nymia_stripe_mode', 'test'), 'test'); ?>>Test Mode (Sandbox)</option>
                                <option value="live" <?php selected(get_option('nymia_stripe_mode', 'test'), 'live'); ?>>Live Mode (Production)</option>
                            </select>
                        </div>
                        <div>
                            <label style="display:block; color:#ccc; margin-bottom:8px; font-weight:600;"><?php esc_html_e('Publishable Key', 'nymia'); ?></label>
                            <input type="text" name="nymia_stripe_publishable_key" value="<?php echo esc_attr(get_option('nymia_stripe_publishable_key', '')); ?>" style="width:100%; background:#1c1c24; border:1px solid #333; color:#fff; padding:10px; border-radius:6px;">
                        </div>
                        <div style="grid-column: span 2;">
                            <label style="display:block; color:#ccc; margin-bottom:8px; font-weight:600;"><?php esc_html_e('Secret Key', 'nymia'); ?></label>
                            <input type="password" name="nymia_stripe_secret_key" value="<?php echo esc_attr(get_option('nymia_stripe_secret_key', '')); ?>" style="width:100%; background:#1c1c24; border:1px solid #333; color:#fff; padding:10px; border-radius:6px;">
                        </div>
                    </div>
                </div>

                <!-- 2. SSLCommerz -->
                <div class="nymia-card" style="margin-bottom:24px; padding:24px; background:#141418; border-radius:12px; border:1px solid rgba(255,255,255,0.08);">
                    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:16px;">
                        <h2 style="color:#0ea5e9; font-size:1.3rem; margin:0;">🇧🇩 <?php esc_html_e('SSLCommerz (All BD Cards & Internet Banking)', 'nymia'); ?></h2>
                        <label style="display:flex; align-items:center; gap:8px; color:#fff; cursor:pointer;">
                            <input type="checkbox" name="nymia_sslcommerz_enabled" value="1" <?php checked(get_option('nymia_sslcommerz_enabled', 1), 1); ?>>
                            <span><?php esc_html_e('Enable SSLCommerz', 'nymia'); ?></span>
                        </label>
                    </div>
                    <div style="display:grid; grid-template-columns:1fr 1fr; gap:20px;">
                        <div>
                            <label style="display:block; color:#ccc; margin-bottom:8px; font-weight:600;"><?php esc_html_e('SSLCommerz Mode', 'nymia'); ?></label>
                            <select name="nymia_sslcommerz_mode" style="width:100%; background:#1c1c24; border:1px solid #333; color:#fff; padding:10px; border-radius:6px;">
                                <option value="sandbox" <?php selected(get_option('nymia_sslcommerz_mode', 'sandbox'), 'sandbox'); ?>>Sandbox (Testing)</option>
                                <option value="live" <?php selected(get_option('nymia_sslcommerz_mode', 'sandbox'), 'live'); ?>>Live (Production)</option>
                            </select>
                        </div>
                        <div>
                            <label style="display:block; color:#ccc; margin-bottom:8px; font-weight:600;"><?php esc_html_e('Store ID', 'nymia'); ?></label>
                            <input type="text" name="nymia_sslcommerz_store_id" value="<?php echo esc_attr(get_option('nymia_sslcommerz_store_id', '')); ?>" placeholder="e.g. testbox" style="width:100%; background:#1c1c24; border:1px solid #333; color:#fff; padding:10px; border-radius:6px;">
                        </div>
                        <div style="grid-column: span 2;">
                            <label style="display:block; color:#ccc; margin-bottom:8px; font-weight:600;"><?php esc_html_e('Store Password', 'nymia'); ?></label>
                            <input type="password" name="nymia_sslcommerz_store_passwd" value="<?php echo esc_attr(get_option('nymia_sslcommerz_store_passwd', '')); ?>" placeholder="e.g. testbox@ssl" style="width:100%; background:#1c1c24; border:1px solid #333; color:#fff; padding:10px; border-radius:6px;">
                        </div>
                    </div>
                </div>

                <!-- 3. bKash -->
                <div class="nymia-card" style="margin-bottom:24px; padding:24px; background:#141418; border-radius:12px; border:1px solid rgba(255,255,255,0.08);">
                    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:16px;">
                        <h2 style="color:#e11d48; font-size:1.3rem; margin:0;">📱 <?php esc_html_e('bKash (বিকাশ - Merchant / Personal / TrxID)', 'nymia'); ?></h2>
                        <label style="display:flex; align-items:center; gap:8px; color:#fff; cursor:pointer;">
                            <input type="checkbox" name="nymia_bkash_enabled" value="1" <?php checked(get_option('nymia_bkash_enabled', 1), 1); ?>>
                            <span><?php esc_html_e('Enable bKash', 'nymia'); ?></span>
                        </label>
                    </div>
                    <div style="display:grid; grid-template-columns:1fr 1fr; gap:20px;">
                        <div>
                            <label style="display:block; color:#ccc; margin-bottom:8px; font-weight:600;"><?php esc_html_e('Account Type', 'nymia'); ?></label>
                            <select name="nymia_bkash_account_type" style="width:100%; background:#1c1c24; border:1px solid #333; color:#fff; padding:10px; border-radius:6px;">
                                <option value="Merchant" <?php selected(get_option('nymia_bkash_account_type', 'Personal'), 'Merchant'); ?>>Merchant (Make Payment)</option>
                                <option value="Personal" <?php selected(get_option('nymia_bkash_account_type', 'Personal'), 'Personal'); ?>>Personal (Send Money)</option>
                                <option value="Agent" <?php selected(get_option('nymia_bkash_account_type', 'Personal'), 'Agent'); ?>>Agent (Cash Out)</option>
                            </select>
                        </div>
                        <div>
                            <label style="display:block; color:#ccc; margin-bottom:8px; font-weight:600;"><?php esc_html_e('bKash Wallet / Mobile Number', 'nymia'); ?></label>
                            <input type="text" name="nymia_bkash_number" value="<?php echo esc_attr(get_option('nymia_bkash_number', '01700000000')); ?>" placeholder="01XXXXXXXXX" style="width:100%; background:#1c1c24; border:1px solid #333; color:#fff; padding:10px; border-radius:6px;">
                        </div>
                        <div style="grid-column: span 2;">
                            <label style="display:flex; align-items:center; gap:8px; color:#fff; margin-bottom:12px; cursor:pointer;">
                                <input type="checkbox" name="nymia_bkash_auto_approve" value="yes" <?php checked(get_option('nymia_bkash_auto_approve', 'no'), 'yes'); ?>>
                                <span><?php esc_html_e('Instant Escrow Lock (Auto-Approve order immediately upon TrxID submission; verify offline)', 'nymia'); ?></span>
                            </label>
                            <label style="display:block; color:#ccc; margin-bottom:8px; font-weight:600;"><?php esc_html_e('Client Payment Instructions', 'nymia'); ?></label>
                            <textarea name="nymia_bkash_instructions" rows="3" style="width:100%; background:#1c1c24; border:1px solid #333; color:#fff; padding:10px; border-radius:6px;"><?php echo esc_textarea(get_option('nymia_bkash_instructions', "1. Go to your bKash Mobile App or dial *247#.\n2. Choose 'Send Money' / 'Payment' to the number shown.\n3. Enter the exact BDT amount and your Order Reference.\n4. Enter the Sender bKash Number and Transaction ID (TrxID) below.")); ?></textarea>
                        </div>
                    </div>
                </div>

                <!-- 4. Payoneer -->
                <div class="nymia-card" style="margin-bottom:24px; padding:24px; background:#141418; border-radius:12px; border:1px solid rgba(255,255,255,0.08);">
                    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:16px;">
                        <h2 style="color:#ff6800; font-size:1.3rem; margin:0;">🌐 <?php esc_html_e('Payoneer (USD Direct Transfer)', 'nymia'); ?></h2>
                        <label style="display:flex; align-items:center; gap:8px; color:#fff; cursor:pointer;">
                            <input type="checkbox" name="nymia_payoneer_enabled" value="1" <?php checked(get_option('nymia_payoneer_enabled', 1), 1); ?>>
                            <span><?php esc_html_e('Enable Payoneer', 'nymia'); ?></span>
                        </label>
                    </div>
                    <div style="display:grid; grid-template-columns:1fr 1fr; gap:20px;">
                        <div>
                            <label style="display:block; color:#ccc; margin-bottom:8px; font-weight:600;"><?php esc_html_e('Payoneer Account Email', 'nymia'); ?></label>
                            <input type="email" name="nymia_payoneer_email" value="<?php echo esc_attr(get_option('nymia_payoneer_email', '')); ?>" placeholder="account@example.com" style="width:100%; background:#1c1c24; border:1px solid #333; color:#fff; padding:10px; border-radius:6px;">
                        </div>
                        <div>
                            <label style="display:block; color:#ccc; margin-bottom:8px; font-weight:600;"><?php esc_html_e('Payoneer Payment / Request URL (Optional)', 'nymia'); ?></label>
                            <input type="url" name="nymia_payoneer_link" value="<?php echo esc_attr(get_option('nymia_payoneer_link', '')); ?>" placeholder="https://..." style="width:100%; background:#1c1c24; border:1px solid #333; color:#fff; padding:10px; border-radius:6px;">
                        </div>
                        <div style="grid-column: span 2;">
                            <label style="display:block; color:#ccc; margin-bottom:8px; font-weight:600;"><?php esc_html_e('Payoneer Instructions', 'nymia'); ?></label>
                            <textarea name="nymia_payoneer_instructions" rows="2" style="width:100%; background:#1c1c24; border:1px solid #333; color:#fff; padding:10px; border-radius:6px;"><?php echo esc_textarea(get_option('nymia_payoneer_instructions', "Please send the exact USD balance to our Payoneer address and submit your transaction ID / sender email below.")); ?></textarea>
                        </div>
                    </div>
                </div>

                <!-- 5. BD Bank Account -->
                <div class="nymia-card" style="margin-bottom:28px; padding:24px; background:#141418; border-radius:12px; border:1px solid rgba(255,255,255,0.08);">
                    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:16px;">
                        <h2 style="color:#10b981; font-size:1.3rem; margin:0;">🏦 <?php esc_html_e('Bangladeshi Bank Account (Direct Transfer / BEFTN / NPSB)', 'nymia'); ?></h2>
                        <label style="display:flex; align-items:center; gap:8px; color:#fff; cursor:pointer;">
                            <input type="checkbox" name="nymia_bank_enabled" value="1" <?php checked(get_option('nymia_bank_enabled', 1), 1); ?>>
                            <span><?php esc_html_e('Enable Bank Transfer', 'nymia'); ?></span>
                        </label>
                    </div>
                    <div style="display:grid; grid-template-columns:1fr 1fr; gap:20px;">
                        <div>
                            <label style="display:block; color:#ccc; margin-bottom:8px; font-weight:600;"><?php esc_html_e('Bank Name', 'nymia'); ?></label>
                            <input type="text" name="nymia_bank_name" value="<?php echo esc_attr(get_option('nymia_bank_name', 'BRAC Bank PLC')); ?>" style="width:100%; background:#1c1c24; border:1px solid #333; color:#fff; padding:10px; border-radius:6px;">
                        </div>
                        <div>
                            <label style="display:block; color:#ccc; margin-bottom:8px; font-weight:600;"><?php esc_html_e('Account Holder Name', 'nymia'); ?></label>
                            <input type="text" name="nymia_bank_account_name" value="<?php echo esc_attr(get_option('nymia_bank_account_name', '')); ?>" style="width:100%; background:#1c1c24; border:1px solid #333; color:#fff; padding:10px; border-radius:6px;">
                        </div>
                        <div>
                            <label style="display:block; color:#ccc; margin-bottom:8px; font-weight:600;"><?php esc_html_e('Account Number', 'nymia'); ?></label>
                            <input type="text" name="nymia_bank_account_number" value="<?php echo esc_attr(get_option('nymia_bank_account_number', '')); ?>" style="width:100%; background:#1c1c24; border:1px solid #333; color:#fff; padding:10px; border-radius:6px;">
                        </div>
                        <div>
                            <label style="display:block; color:#ccc; margin-bottom:8px; font-weight:600;"><?php esc_html_e('Branch Name', 'nymia'); ?></label>
                            <input type="text" name="nymia_bank_branch" value="<?php echo esc_attr(get_option('nymia_bank_branch', '')); ?>" style="width:100%; background:#1c1c24; border:1px solid #333; color:#fff; padding:10px; border-radius:6px;">
                        </div>
                        <div>
                            <label style="display:block; color:#ccc; margin-bottom:8px; font-weight:600;"><?php esc_html_e('Routing Number', 'nymia'); ?></label>
                            <input type="text" name="nymia_bank_routing_number" value="<?php echo esc_attr(get_option('nymia_bank_routing_number', '')); ?>" style="width:100%; background:#1c1c24; border:1px solid #333; color:#fff; padding:10px; border-radius:6px;">
                        </div>
                        <div>
                            <label style="display:block; color:#ccc; margin-bottom:8px; font-weight:600;"><?php esc_html_e('SWIFT / BIC Code (Optional for International Wire)', 'nymia'); ?></label>
                            <input type="text" name="nymia_bank_swift" value="<?php echo esc_attr(get_option('nymia_bank_swift', '')); ?>" style="width:100%; background:#1c1c24; border:1px solid #333; color:#fff; padding:10px; border-radius:6px;">
                        </div>
                        <div style="grid-column: span 2;">
                            <label style="display:block; color:#ccc; margin-bottom:8px; font-weight:600;"><?php esc_html_e('Bank Deposit Instructions for Client', 'nymia'); ?></label>
                            <textarea name="nymia_bank_instructions" rows="2" style="width:100%; background:#1c1c24; border:1px solid #333; color:#fff; padding:10px; border-radius:6px;"><?php echo esc_textarea(get_option('nymia_bank_instructions', "Transfer the equivalent BDT or USD amount via Internet Banking, BEFTN, or NPSB. Enter the Bank Reference / Deposit slip ID below.")); ?></textarea>
                        </div>
                    </div>
                </div>

                <button type="submit" name="nymia_save_payment_settings" class="nymia-secondary-btn" style="padding:14px 36px; font-size:1.05rem; cursor:pointer;">
                    💾 <?php esc_html_e('Save All Gateway Settings', 'nymia'); ?>
                </button>
            </form>

        <?php elseif ($active_tab === 'approvals'): ?>
            <!-- Tab 2: Approvals Hub -->
            <div class="nymia-card" style="padding:24px; background:#141418; border-radius:12px; border:1px solid rgba(255,255,255,0.08);">
                <h2 style="color:#fff; font-size:1.3rem; margin:0 0 20px 0;">⚡ <?php esc_html_e('Transactions & Payment Approvals Hub', 'nymia'); ?></h2>
                <div class="nymia-table-wrap">
                    <table class="nymia-table" style="width:100%; text-align:left; border-collapse:collapse;">
                        <thead>
                            <tr style="border-bottom:1px solid rgba(255,255,255,0.1); color:#aaa;">
                                <th style="padding:12px;"><?php esc_html_e('Order', 'nymia'); ?></th>
                                <th style="padding:12px;"><?php esc_html_e('Gateway', 'nymia'); ?></th>
                                <th style="padding:12px;"><?php esc_html_e('Amount', 'nymia'); ?></th>
                                <th style="padding:12px;"><?php esc_html_e('Sender / TrxID', 'nymia'); ?></th>
                                <th style="padding:12px;"><?php esc_html_e('Date', 'nymia'); ?></th>
                                <th style="padding:12px;"><?php esc_html_e('Status', 'nymia'); ?></th>
                                <th style="padding:12px; text-align:right;"><?php esc_html_e('Action', 'nymia'); ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($orders_query->have_posts()): while ($orders_query->have_posts()): $orders_query->the_post(); 
                                $oid = get_the_ID();
                                $gw = get_post_meta($oid, '_nymia_payment_gateway', true);
                                $trx = get_post_meta($oid, '_nymia_transaction_id', true);
                                $sender = get_post_meta($oid, '_nymia_sender_account', true);
                                $pstatus = get_post_meta($oid, '_nymia_payment_status', true);
                                $usd = get_post_meta($oid, '_nymia_payment_amount_usd', true);
                                $bdt = get_post_meta($oid, '_nymia_payment_amount_bdt', true);
                                $sub_date = get_post_meta($oid, '_nymia_payment_submitted_at', true) ?: get_the_date('M j, Y H:i');
                            ?>
                                <tr style="border-bottom:1px solid rgba(255,255,255,0.05); color:#eee;">
                                    <td style="padding:14px 12px;"><strong>#<?php echo esc_html($oid); ?></strong></td>
                                    <td style="padding:14px 12px;">
                                        <span class="nymia-status-pill is-info" style="text-transform:uppercase; font-size:0.8rem;">
                                            <?php echo esc_html($gw ?: 'Manual'); ?>
                                        </span>
                                    </td>
                                    <td style="padding:14px 12px;">
                                        <strong style="color:#ff7a00;">$<?php echo number_format((float)$usd, 2); ?> USD</strong>
                                        <?php if ($bdt): ?>
                                            <span style="font-size:0.85rem; color:#aaa; display:block;">≈ ৳<?php echo number_format((float)$bdt, 2); ?> BDT</span>
                                        <?php endif; ?>
                                    </td>
                                    <td style="padding:14px 12px;">
                                        <?php if ($trx): ?>
                                            <code style="background:#222; padding:3px 6px; border-radius:4px; color:#10b981;"><?php echo esc_html($trx); ?></code>
                                        <?php else: ?>
                                            <span style="color:#666;">—</span>
                                        <?php endif; ?>
                                        <?php if ($sender): ?>
                                            <div style="font-size:0.85rem; color:#aaa; margin-top:4px;">From: <?php echo esc_html($sender); ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td style="padding:14px 12px; color:#888; font-size:0.9rem;"><?php echo esc_html($sub_date); ?></td>
                                    <td style="padding:14px 12px;">
                                        <?php if ($pstatus === 'paid'): ?>
                                            <span style="color:#10b981; font-weight:700;">✓ Verified & Funded</span>
                                        <?php elseif ($pstatus === 'pending_verification'): ?>
                                            <span style="color:#fbbf24; font-weight:700;">⏳ Pending Approval</span>
                                        <?php elseif ($pstatus === 'rejected'): ?>
                                            <span style="color:#ef4444; font-weight:700;">✗ Rejected</span>
                                        <?php else: ?>
                                            <span style="color:#999;"><?php echo esc_html($pstatus ?: 'Unpaid'); ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td style="padding:14px 12px; text-align:right;">
                                        <?php if ($pstatus === 'pending_verification'): ?>
                                            <button type="button" class="nymia-admin-approve-btn" data-order="<?php echo esc_attr($oid); ?>" style="background:#059669; color:#fff; border:none; padding:8px 14px; border-radius:6px; font-weight:600; cursor:pointer; margin-right:6px;">
                                                ✓ Approve
                                            </button>
                                            <button type="button" class="nymia-admin-reject-btn" data-order="<?php echo esc_attr($oid); ?>" style="background:#dc2626; color:#fff; border:none; padding:8px 14px; border-radius:6px; font-weight:600; cursor:pointer;">
                                                ✗ Reject
                                            </button>
                                        <?php else: ?>
                                            <span style="color:#555; font-size:0.85rem;">Processed</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endwhile; wp_reset_postdata(); else: ?>
                                <tr>
                                    <td colspan="7" style="padding:24px; text-align:center; color:#888;">
                                        <?php esc_html_e('No transaction records found.', 'nymia'); ?>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <script>
            document.addEventListener('DOMContentLoaded', function() {
                const nonce = '<?php echo wp_create_nonce("nymia_admin_payments"); ?>';

                document.querySelectorAll('.nymia-admin-approve-btn').forEach(btn => {
                    btn.addEventListener('click', function() {
                        const orderId = this.dataset.order;
                        if (!confirm('Approve payment for Order #' + orderId + ' and fund Escrow milestone?')) return;

                        this.disabled = true;
                        this.innerText = 'Approving...';

                        const fd = new FormData();
                        fd.append('action', 'nymia_admin_verify_payment');
                        fd.append('nonce', nonce);
                        fd.append('order_id', orderId);

                        fetch(ajaxurl, { method: 'POST', body: fd })
                        .then(r => r.json())
                        .then(res => {
                            if (res && res.success) {
                                alert(res.data.message);
                                window.location.reload();
                            } else {
                                alert(res.data && res.data.message ? res.data.message : 'Error approving payment.');
                            }
                        });
                    });
                });

                document.querySelectorAll('.nymia-admin-reject-btn').forEach(btn => {
                    btn.addEventListener('click', function() {
                        const orderId = this.dataset.order;
                        const reason = prompt('Please enter a rejection reason:', 'Transaction ID could not be verified.');
                        if (!reason) return;

                        this.disabled = true;
                        this.innerText = 'Rejecting...';

                        const fd = new FormData();
                        fd.append('action', 'nymia_admin_reject_payment');
                        fd.append('nonce', nonce);
                        fd.append('order_id', orderId);
                        fd.append('reason', reason);

                        fetch(ajaxurl, { method: 'POST', body: fd })
                        .then(r => r.json())
                        .then(res => {
                            if (res && res.success) {
                                alert(res.data.message);
                                window.location.reload();
                            } else {
                                alert(res.data && res.data.message ? res.data.message : 'Error rejecting payment.');
                            }
                        });
                    });
                });
            });
            </script>
        <?php endif; ?>
    </div>
    <?php
}
