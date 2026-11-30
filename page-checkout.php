<?php
/**
 * Template Name: Checkout
 * 
 * Multi-Gateway Checkout Page for Marketplace Custom Offers, Services Gigs, Audio, and Ebooks.
 * Supports: Stripe, SSLCommerz, bKash, Payoneer, and Bangladeshi Bank Transfer.
 */

// Check if user is logged in
if (!is_user_logged_in()) {
    $redirect_target = home_url($_SERVER['REQUEST_URI'] ?? '/checkout/');
    $login_target = function_exists('nymia_get_login_url') ? nymia_get_login_url($redirect_target) : home_url('/login/?redirect_to=' . urlencode($redirect_target));
    wp_redirect($login_target);
    exit;
}

// Get item type and ID from URL
$item_type = isset($_GET['type']) ? sanitize_text_field($_GET['type']) : '';
$item_id   = isset($_GET['id']) ? sanitize_text_field($_GET['id']) : '';

// Validate item type
if (!in_array($item_type, array('audio', 'ebook', 'offer', 'marketplace_offer', 'gig'), true)) {
    wp_redirect(home_url('/'));
    exit;
}

$item = null;
$item_title = '';
$item_author = '';
$item_image = '';
$item_price = 0.0;
$current_user_id = get_current_user_id();
$redirect_url = home_url('/');
$is_marketplace = false;
$offer_scope = '';
$offer_days = 3;
$offer_revs = 2;

// 1. EBOOK CHECKOUT
if ($item_type === 'ebook') {
    $all_ebooks = function_exists('nymia_get_all_ebooks') ? nymia_get_all_ebooks() : array();
    foreach ($all_ebooks as $ebook_item) {
        if (!empty($ebook_item['id']) && (string)$ebook_item['id'] === (string)$item_id) {
            $item = $ebook_item;
            break;
        }
    }
    if (!$item) {
        wp_redirect(home_url('/ebook'));
        exit;
    }
    $item_title = $item['title'] ?? 'Ebook';
    $item_author = $item['author'] ?? 'Creator';
    $item_image = $item['thumbnail'] ?? $item['image'] ?? '';
    $item_price = (float)($item['price'] ?? 0);
    $redirect_url = home_url('/single-ebook?ebook=' . urlencode($item_id));

// 2. AUDIO CHECKOUT
} elseif ($item_type === 'audio') {
    $all_audio = get_transient('nymia_all_audio');
    if ($all_audio && is_array($all_audio)) {
        foreach ($all_audio as $audio_item) {
            if (!empty($audio_item['id']) && (string)$audio_item['id'] === (string)$item_id) {
                $item = $audio_item;
                break;
            }
        }
    }
    if (!$item) {
        wp_redirect(home_url('/audio'));
        exit;
    }
    $item_title = $item['title'] ?? 'Audio Track';
    $item_author = $item['artist'] ?? $item['author'] ?? 'Artist';
    $item_image = $item['thumbnail'] ?? $item['image'] ?? '';
    $item_price = (float)($item['price'] ?? 0);
    $redirect_url = home_url('/single-audio?audio=' . urlencode($item_id));

// 3. MARKETPLACE OFFER / CUSTOM OFFER / GIG
} elseif ($item_type === 'offer' || $item_type === 'marketplace_offer') {
    $is_marketplace = true;
    global $wpdb;
    $table_offers = $wpdb->prefix . 'marketplace_custom_offers';
    $offer = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$table_offers} WHERE id = %d", absint($item_id)), ARRAY_A);

    if (!$offer) {
        wp_redirect(home_url('/messages/'));
        exit;
    }

    $item_title = !empty($offer['title']) ? $offer['title'] : __('Custom Service Deliverable', 'nymia');
    $item_author = !empty($offer['sender_name']) ? $offer['sender_name'] : __('Specialist Rep', 'nymia');
    $item_price = (float)($offer['price'] ?? 0);
    $offer_scope = !empty($offer['scope']) ? $offer['scope'] : '';
    $offer_days = !empty($offer['delivery_days']) ? absint($offer['delivery_days']) : 3;
    $offer_revs = isset($offer['revisions']) ? absint($offer['revisions']) : 2;
    $redirect_url = home_url('/messages/');

} elseif ($item_type === 'gig') {
    $is_marketplace = true;
    global $wpdb;
    $table_gigs = $wpdb->prefix . 'marketplace_gigs';
    $gig = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$table_gigs} WHERE id = %d", absint($item_id)), ARRAY_A);

    if (!$gig) {
        wp_redirect(home_url('/services/'));
        exit;
    }

    $selected_tier = isset($_GET['tier']) ? sanitize_key($_GET['tier']) : 'basic';
    $tiers = !empty($gig['pricing_tiers']) ? (is_array($gig['pricing_tiers']) ? $gig['pricing_tiers'] : json_decode($gig['pricing_tiers'], true)) : array();
    $tier_data = $tiers[$selected_tier] ?? ($tiers['basic'] ?? array());

    $item_title = $gig['title'] ?? __('Marketplace Service Gig', 'nymia');
    if (!empty($tier_data['name'])) {
        $item_title .= ' (' . $tier_data['name'] . ')';
    }
    $item_author = __('Verified Specialist', 'nymia');
    $item_price = (float)($tier_data['price'] ?? ($gig['price'] ?? 0));
    $offer_scope = $gig['description'] ?? '';
    if (!empty($tier_data['bullets']) && is_array($tier_data['bullets'])) {
        $offer_scope .= "\n\nPackage Features:\n• " . implode("\n• ", $tier_data['bullets']);
    }
    $offer_days = absint($tier_data['days'] ?? ($gig['delivery_days'] ?? 3));
    $offer_revs = absint($tier_data['revisions'] ?? 2);
    $item_image = $gig['thumbnail_url'] ?? '';
    $redirect_url = home_url('/services/' . ($gig['slug'] ?? ''));
}

// Gateway Settings
$stripe_enabled      = get_option('nymia_stripe_enabled', 1);
$stripe_pub_key      = get_option('nymia_stripe_publishable_key', '');
$sslcz_enabled       = get_option('nymia_sslcommerz_enabled', 1);
$sslcz_store_id      = get_option('nymia_sslcommerz_store_id', '');
$bkash_enabled       = get_option('nymia_bkash_enabled', 1);
$bkash_number        = get_option('nymia_bkash_number', '01700000000');
$bkash_type          = get_option('nymia_bkash_account_type', 'Personal');
$bkash_instructions  = get_option('nymia_bkash_instructions', "1. Go to your bKash Mobile App or dial *247#.\n2. Choose 'Send Money' / 'Payment' to the number shown.\n3. Enter the exact BDT amount and your Order Reference.\n4. Enter the Sender bKash Number and Transaction ID (TrxID) below.");
$payoneer_enabled    = get_option('nymia_payoneer_enabled', 1);
$payoneer_email      = get_option('nymia_payoneer_email', 'billing@aanur.com');
$payoneer_link       = get_option('nymia_payoneer_link', '');
$payoneer_inst       = get_option('nymia_payoneer_instructions', "Please send the exact USD balance to our Payoneer address and submit your transaction ID / sender email below.");
$bank_enabled        = get_option('nymia_bank_enabled', 1);
$bank_name           = get_option('nymia_bank_name', 'BRAC Bank PLC');
$bank_acc_name       = get_option('nymia_bank_account_name', 'Aanur Technologies');
$bank_acc_no         = get_option('nymia_bank_account_number', '150120XXXXXXXXX');
$bank_branch         = get_option('nymia_bank_branch', 'Gulshan Branch, Dhaka');
$bank_routing        = get_option('nymia_bank_routing_number', '06026XXXX');
$bank_swift          = get_option('nymia_bank_swift', 'BRAKBDDH');
$bank_inst           = get_option('nymia_bank_instructions', "Transfer the equivalent BDT or USD amount via Internet Banking, BEFTN, or NPSB. Enter the Bank Reference / Deposit slip ID below.");

$bdt_rate            = class_exists('Nymia_Marketplace_Payments') ? Nymia_Marketplace_Payments::get_bdt_rate() : 120.00;
$item_price_bdt      = round($item_price * $bdt_rate, 2);

// Safely call get_header()
get_header(); 
get_sidebar();
?>

<div class="nymia-container">
    <main class="nymia-main">
        <?php get_template_part('template-parts/header'); ?>
        
        <div class="nymia-checkout-page" style="max-width:860px; margin:0 auto; padding:40px 20px;">
            <!-- Back Button -->
            <a href="<?php echo esc_url($redirect_url); ?>" style="display:inline-flex; align-items:center; gap:8px; color:#fff; text-decoration:none; margin-bottom:28px; opacity:0.8; transition:opacity 0.2s;">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="width:20px; height:20px;">
                    <line x1="19" y1="12" x2="5" y2="12"></line>
                    <polyline points="12 19 5 12 12 5"></polyline>
                </svg>
                <span><?php echo $is_marketplace ? esc_html__('Back to Workspace', 'nymia') : esc_html__('Back', 'nymia'); ?></span>
            </a>

            <!-- Header -->
            <div style="text-align:center; margin-bottom:32px;">
                <h1 style="margin:0 0 10px 0; font-size:2.2rem; color:#fff; font-weight:800;">
                    <?php echo $is_marketplace ? esc_html__('Multi-Gateway Secure Checkout', 'nymia') : esc_html__('Checkout', 'nymia'); ?>
                </h1>
                <p style="margin:0; color:#9ca3af; font-size:1rem;">
                    <?php esc_html_e('Select your preferred local or international payment method to fund escrow safely.', 'nymia'); ?>
                </p>
            </div>

            <!-- Item Summary -->
            <div style="background:#1a1a20; border:1px solid rgba(255,255,255,0.1); border-radius:12px; padding:24px; margin-bottom:28px;">
                <div style="display:flex; gap:20px; align-items:center;">
                    <div style="width:100px; height:90px; background:#23242b; border-radius:10px; display:flex; align-items:center; justify-content:center; color:#BF4C1A; font-size:2.2rem;">
                        💼
                    </div>
                    <div style="flex:1;">
                        <h2 style="margin:0 0 6px 0; font-size:1.35rem; color:#fff; font-weight:700;"><?php echo esc_html($item_title); ?></h2>
                        <p style="margin:0 0 8px 0; color:#9ca3af; font-size:0.9rem;">Specialist: <strong style="color:#eee;"><?php echo esc_html($item_author); ?></strong></p>
                        <?php if (!empty($offer_scope)): ?>
                            <p style="margin:0 0 10px 0; color:#d1d5db; font-size:0.86rem; line-height:1.4;">
                                <?php echo esc_html(wp_strip_all_tags($offer_scope)); ?>
                            </p>
                        <?php endif; ?>
                        <div style="display:flex; align-items:baseline; gap:12px;">
                            <span style="font-size:1.75rem; font-weight:800; color:#BF4C1A;">
                                $<?php echo number_format($item_price, 2); ?> <span style="font-size:0.85rem; color:#9ca3af; font-weight:normal;">USD</span>
                            </span>
                            <span style="font-size:1.15rem; font-weight:700; color:#10b981;">
                                ≈ ৳<?php echo number_format($item_price_bdt, 2); ?> <span style="font-size:0.8rem; color:#9ca3af; font-weight:normal;">BDT</span>
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Multi-Gateway Payment Box -->
            <div style="background:#1a1a20; border:1px solid rgba(255,255,255,0.1); border-radius:14px; padding:32px;">
                <h3 style="margin:0 0 20px 0; font-size:1.3rem; color:#fff; font-weight:700; text-align:center;">
                    💳 <?php esc_html_e('Choose Payment Method', 'nymia'); ?>
                </h3>

                <!-- Gateway Selection Pills -->
                <div class="nymia-gateway-selector" style="display:grid; grid-template-columns:repeat(auto-fit, minmax(140px, 1fr)); gap:12px; margin-bottom:28px;">
                    <?php if ($stripe_enabled): ?>
                        <button type="button" class="gw-tab active" data-target="gw-stripe" style="background:#252530; border:2px solid #BF4C1A; color:#fff; padding:14px 10px; border-radius:10px; cursor:pointer; font-weight:600; font-size:0.92rem; text-align:center; transition:all 0.2s;">
                            <div style="font-size:1.4rem; margin-bottom:4px;">💳</div>
                            <span>Stripe / Cards</span>
                        </button>
                    <?php endif; ?>

                    <?php if ($sslcz_enabled): ?>
                        <button type="button" class="gw-tab" data-target="gw-sslcommerz" style="background:#16161d; border:2px solid transparent; color:#ccc; padding:14px 10px; border-radius:10px; cursor:pointer; font-weight:600; font-size:0.92rem; text-align:center; transition:all 0.2s;">
                            <div style="font-size:1.4rem; margin-bottom:4px;">🇧🇩</div>
                            <span>SSLCommerz</span>
                        </button>
                    <?php endif; ?>

                    <?php if ($bkash_enabled): ?>
                        <button type="button" class="gw-tab" data-target="gw-bkash" style="background:#16161d; border:2px solid transparent; color:#ccc; padding:14px 10px; border-radius:10px; cursor:pointer; font-weight:600; font-size:0.92rem; text-align:center; transition:all 0.2s;">
                            <div style="font-size:1.4rem; margin-bottom:4px;">📱</div>
                            <span>bKash (বিকাশ)</span>
                        </button>
                    <?php endif; ?>

                    <?php if ($payoneer_enabled): ?>
                        <button type="button" class="gw-tab" data-target="gw-payoneer" style="background:#16161d; border:2px solid transparent; color:#ccc; padding:14px 10px; border-radius:10px; cursor:pointer; font-weight:600; font-size:0.92rem; text-align:center; transition:all 0.2s;">
                            <div style="font-size:1.4rem; margin-bottom:4px;">🌐</div>
                            <span>Payoneer</span>
                        </button>
                    <?php endif; ?>

                    <?php if ($bank_enabled): ?>
                        <button type="button" class="gw-tab" data-target="gw-bank" style="background:#16161d; border:2px solid transparent; color:#ccc; padding:14px 10px; border-radius:10px; cursor:pointer; font-weight:600; font-size:0.92rem; text-align:center; transition:all 0.2s;">
                            <div style="font-size:1.4rem; margin-bottom:4px;">🏦</div>
                            <span>BD Bank Wire</span>
                        </button>
                    <?php endif; ?>
                </div>

                <!-- Terms agreement -->
                <div style="display:flex; align-items:start; gap:12px; margin-bottom:24px; padding:14px; background:#121217; border-radius:8px;">
                    <input type="checkbox" name="agree" id="checkout_agree" checked required style="margin-top:4px; width:18px; height:18px; cursor:pointer;">
                    <label for="checkout_agree" style="margin:0; color:#bbb; font-size:0.9rem; cursor:pointer; line-height:1.4;">
                        I agree to the <a href="<?php echo esc_url(home_url('/policies')); ?>" target="_blank" style="color:#BF4C1A; text-decoration:underline;">Escrow Milestone Agreement and Buyer Protection Guarantee</a>.
                    </label>
                </div>

                <!-- 1. Stripe Tab Content -->
                <div id="gw-stripe" class="gw-content" style="display:block;">
                    <div style="background:#15151c; border-radius:10px; padding:20px; margin-bottom:20px; border:1px solid rgba(99,102,241,0.2);">
                        <div style="display:flex; justify-content:space-between; align-items:center;">
                            <div>
                                <h4 style="margin:0 0 4px 0; color:#fff; font-size:1.05rem;">Credit / Debit Card (Stripe)</h4>
                                <p style="margin:0; color:#9ca3af; font-size:0.86rem;">Visa, MasterCard, American Express, Apple Pay, Google Pay</p>
                            </div>
                            <span style="font-size:1.4rem; font-weight:800; color:#6366f1;">$<?php echo number_format($item_price, 2); ?> USD</span>
                        </div>
                    </div>
                    <?php if (!empty($stripe_pub_key)): ?>
                        <button type="button" id="nymiaCheckoutBtn" class="nymia-btn-gradient" style="width:100%; padding:16px; border-radius:10px; border:none; background:linear-gradient(135deg,#BF4C1A,#9F2B1A); color:#fff; font-weight:700; font-size:1.1rem; cursor:pointer; display:flex; align-items:center; justify-content:center; gap:8px;">
                            <span id="checkoutBtnText">Pay $<?php echo number_format($item_price, 2); ?> via Stripe</span>
                            <span id="checkoutBtnLoading" style="display:none;">Connecting Stripe...</span>
                        </button>
                    <?php else: ?>
                        <!-- Fallback Instant Escrow Funding Button -->
                        <button type="button" id="nymiaFundEscrowBtn" class="nymia-btn-gradient" style="width:100%; padding:16px; border-radius:10px; border:none; background:linear-gradient(135deg,#BF4C1A,#9F2B1A); color:#fff; font-weight:700; font-size:1.1rem; cursor:pointer; display:flex; align-items:center; justify-content:center; gap:8px;">
                            <span id="fundBtnText">💳 Complete Card Payment & Fund Escrow ($<?php echo number_format($item_price, 2); ?>)</span>
                            <span id="fundBtnLoading" style="display:none;">Processing Payment...</span>
                        </button>
                    <?php endif; ?>
                </div>

                <!-- 2. SSLCommerz Tab Content -->
                <div id="gw-sslcommerz" class="gw-content" style="display:none;">
                    <div style="background:#15151c; border-radius:10px; padding:20px; margin-bottom:20px; border:1px solid rgba(14,165,233,0.2);">
                        <div style="display:flex; justify-content:space-between; align-items:center;">
                            <div>
                                <h4 style="margin:0 0 4px 0; color:#fff; font-size:1.05rem;">SSLCommerz Payment Gateway</h4>
                                <p style="margin:0; color:#9ca3af; font-size:0.86rem;">All Bangladesh Visa/Mastercard, NexusPay, City Touch, Internet Banking</p>
                            </div>
                            <span style="font-size:1.4rem; font-weight:800; color:#0ea5e9;">৳<?php echo number_format($item_price_bdt, 2); ?> BDT</span>
                        </div>
                    </div>
                    <button type="button" id="sslczPayBtn" class="nymia-btn-gradient" style="width:100%; padding:16px; border-radius:10px; border:none; background:linear-gradient(135deg,#0284c7,#0369a1); color:#fff; font-weight:700; font-size:1.1rem; cursor:pointer; display:flex; align-items:center; justify-content:center; gap:8px;">
                        <span id="sslczBtnText">🇧🇩 Pay ৳<?php echo number_format($item_price_bdt, 2); ?> BDT with SSLCommerz</span>
                        <span id="sslczBtnLoading" style="display:none;">Opening SSLCommerz Gateway...</span>
                    </button>
                </div>

                <!-- 3. bKash Tab Content -->
                <div id="gw-bkash" class="gw-content" style="display:none;">
                    <div style="background:#15151c; border-radius:10px; padding:20px; margin-bottom:20px; border:1px solid rgba(225,29,72,0.25);">
                        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px;">
                            <div>
                                <h4 style="margin:0; color:#fff; font-size:1.1rem;">📱 bKash <?php echo esc_html($bkash_type); ?> Payment</h4>
                                <div style="color:#aaa; font-size:0.85rem; margin-top:2px;">Account Number: <strong style="color:#e11d48; font-size:1.05rem;"><?php echo esc_html($bkash_number); ?></strong></div>
                            </div>
                            <span style="font-size:1.4rem; font-weight:800; color:#e11d48;">৳<?php echo number_format($item_price_bdt, 2); ?> BDT</span>
                        </div>
                        <div style="background:#111; padding:12px 14px; border-radius:6px; color:#ccc; font-size:0.88rem; white-space:pre-line; line-height:1.5;">
                            <?php echo esc_html($bkash_instructions); ?>
                        </div>
                    </div>

                    <div style="display:grid; grid-template-columns:1fr 1fr; gap:16px; margin-bottom:20px;">
                        <div>
                            <label style="display:block; color:#ddd; font-size:0.88rem; margin-bottom:6px; font-weight:600;">Sender bKash Number *</label>
                            <input type="text" id="bkash_sender_number" placeholder="01XXXXXXXXX" style="width:100%; background:#14141a; border:1px solid #374151; color:#fff; padding:12px; border-radius:8px;">
                        </div>
                        <div>
                            <label style="display:block; color:#ddd; font-size:0.88rem; margin-bottom:6px; font-weight:600;">Transaction ID (TrxID) *</label>
                            <input type="text" id="bkash_trx_id" placeholder="e.g. BL9A7XYZ" style="width:100%; background:#14141a; border:1px solid #374151; color:#fff; padding:12px; border-radius:8px; text-transform:uppercase;">
                        </div>
                    </div>

                    <button type="button" id="bkashSubmitBtn" style="width:100%; padding:16px; border-radius:10px; border:none; background:linear-gradient(135deg,#e11d48,#be123c); color:#fff; font-weight:700; font-size:1.1rem; cursor:pointer;">
                        <span id="bkashBtnText">Confirm bKash Payment & Lock Escrow</span>
                        <span id="bkashBtnLoading" style="display:none;">Verifying bKash TrxID...</span>
                    </button>
                </div>

                <!-- 4. Payoneer Tab Content -->
                <div id="gw-payoneer" class="gw-content" style="display:none;">
                    <div style="background:#15151c; border-radius:10px; padding:20px; margin-bottom:20px; border:1px solid rgba(255,104,0,0.25);">
                        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px;">
                            <div>
                                <h4 style="margin:0; color:#fff; font-size:1.1rem;">🌐 Payoneer USD Transfer</h4>
                                <div style="color:#aaa; font-size:0.88rem; margin-top:2px;">Pay to: <strong style="color:#ff7a00; font-size:1.05rem;"><?php echo esc_html($payoneer_email); ?></strong></div>
                            </div>
                            <span style="font-size:1.4rem; font-weight:800; color:#ff7a00;">$<?php echo number_format($item_price, 2); ?> USD</span>
                        </div>
                        <?php if (!empty($payoneer_link)): ?>
                            <div style="margin-bottom:12px;">
                                <a href="<?php echo esc_url($payoneer_link); ?>" target="_blank" style="color:#ff7a00; text-decoration:underline; font-size:0.9rem;">
                                    ↗ Open Payoneer Payment Link / Invoice
                                </a>
                            </div>
                        <?php endif; ?>
                        <div style="background:#111; padding:12px 14px; border-radius:6px; color:#ccc; font-size:0.88rem; line-height:1.5;">
                            <?php echo esc_html($payoneer_inst); ?>
                        </div>
                    </div>

                    <div style="display:grid; grid-template-columns:1fr 1fr; gap:16px; margin-bottom:20px;">
                        <div>
                            <label style="display:block; color:#ddd; font-size:0.88rem; margin-bottom:6px; font-weight:600;">Your Payoneer Email *</label>
                            <input type="email" id="payoneer_sender_email" placeholder="you@example.com" style="width:100%; background:#14141a; border:1px solid #374151; color:#fff; padding:12px; border-radius:8px;">
                        </div>
                        <div>
                            <label style="display:block; color:#ddd; font-size:0.88rem; margin-bottom:6px; font-weight:600;">Payment Reference / Transaction ID *</label>
                            <input type="text" id="payoneer_trx_id" placeholder="Transaction Reference" style="width:100%; background:#14141a; border:1px solid #374151; color:#fff; padding:12px; border-radius:8px;">
                        </div>
                    </div>

                    <button type="button" id="payoneerSubmitBtn" style="width:100%; padding:16px; border-radius:10px; border:none; background:linear-gradient(135deg,#ff6800,#d95500); color:#fff; font-weight:700; font-size:1.1rem; cursor:pointer;">
                        <span id="payoneerBtnText">Submit Payoneer Payment Proof</span>
                        <span id="payoneerBtnLoading" style="display:none;">Recording Submission...</span>
                    </button>
                </div>

                <!-- 5. BD Bank Tab Content -->
                <div id="gw-bank" class="gw-content" style="display:none;">
                    <div style="background:#15151c; border-radius:10px; padding:20px; margin-bottom:20px; border:1px solid rgba(16,185,129,0.25);">
                        <h4 style="margin:0 0 12px 0; color:#fff; font-size:1.1rem;">🏦 Bangladeshi Bank Account Details</h4>
                        <div style="display:grid; grid-template-columns:1fr 1fr; gap:12px; font-size:0.9rem; color:#ccc; background:#111; padding:16px; border-radius:8px;">
                            <div>Bank Name: <strong style="color:#fff;"><?php echo esc_html($bank_name); ?></strong></div>
                            <div>Account Holder: <strong style="color:#fff;"><?php echo esc_html($bank_acc_name); ?></strong></div>
                            <div>Account Number: <strong style="color:#10b981; font-size:1.05rem;"><?php echo esc_html($bank_acc_no); ?></strong></div>
                            <div>Branch: <strong style="color:#fff;"><?php echo esc_html($bank_branch); ?></strong></div>
                            <div>Routing Number: <strong style="color:#fff;"><?php echo esc_html($bank_routing); ?></strong></div>
                            <div>SWIFT / BIC: <strong style="color:#fff;"><?php echo esc_html($bank_swift); ?></strong></div>
                        </div>
                        <div style="margin-top:12px; color:#aaa; font-size:0.86rem;">
                            <?php echo esc_html($bank_inst); ?>
                        </div>
                    </div>

                    <div style="display:grid; grid-template-columns:1fr 1fr; gap:16px; margin-bottom:20px;">
                        <div>
                            <label style="display:block; color:#ddd; font-size:0.88rem; margin-bottom:6px; font-weight:600;">Depositor / Sender Account Name *</label>
                            <input type="text" id="bank_sender_name" placeholder="Name on Bank Account" style="width:100%; background:#14141a; border:1px solid #374151; color:#fff; padding:12px; border-radius:8px;">
                        </div>
                        <div>
                            <label style="display:block; color:#ddd; font-size:0.88rem; margin-bottom:6px; font-weight:600;">Deposit Slip / Transaction Reference *</label>
                            <input type="text" id="bank_trx_id" placeholder="Bank Reference No." style="width:100%; background:#14141a; border:1px solid #374151; color:#fff; padding:12px; border-radius:8px;">
                        </div>
                    </div>

                    <button type="button" id="bankSubmitBtn" style="width:100%; padding:16px; border-radius:10px; border:none; background:linear-gradient(135deg,#10b981,#059669); color:#fff; font-weight:700; font-size:1.1rem; cursor:pointer;">
                        <span id="bankBtnText">Submit Bank Wire Details & Lock Escrow</span>
                        <span id="bankBtnLoading" style="display:none;">Recording Deposit...</span>
                    </button>
                </div>

                <div style="text-align:center; margin-top:24px;">
                    <p style="margin:0; font-size:0.85rem; color:#888; display:flex; align-items:center; justify-content:center; gap:8px;">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width:18px; height:18px; color:#10b981;">
                            <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
                        </svg>
                        <span>100% Encrypted Escrow Milestone Guarantee • Multi-Currency BDT & USD Protection</span>
                    </p>
                </div>
            </div>

            <!-- Scripts -->
            <script>
            document.addEventListener('DOMContentLoaded', function() {
                const agreeCheckbox = document.getElementById('checkout_agree');
                const ajaxUrl = '<?php echo admin_url("admin-ajax.php"); ?>';
                const checkoutNonce = '<?php echo wp_create_nonce("nymia_checkout"); ?>';
                const offerId = '<?php echo esc_js($item_id); ?>';
                const itemType = '<?php echo esc_js($item_type); ?>';

                // Tab Switcher
                const tabs = document.querySelectorAll('.gw-tab');
                const contents = document.querySelectorAll('.gw-content');
                tabs.forEach(tab => {
                    tab.addEventListener('click', function() {
                        tabs.forEach(t => {
                            t.classList.remove('active');
                            t.style.borderColor = 'transparent';
                            t.style.background = '#16161d';
                            t.style.color = '#ccc';
                        });
                        contents.forEach(c => c.style.display = 'none');

                        this.classList.add('active');
                        this.style.borderColor = '#BF4C1A';
                        this.style.background = '#252530';
                        this.style.color = '#fff';

                        const target = document.getElementById(this.dataset.target);
                        if (target) target.style.display = 'block';
                    });
                });

                function validateAgreement() {
                    if (!agreeCheckbox || !agreeCheckbox.checked) {
                        alert('<?php echo esc_js(__('Please agree to the Escrow Milestone Agreement to continue.', 'nymia')); ?>');
                        return false;
                    }
                    return true;
                }

                // Generic Gateway Payment Submitter
                function submitGatewayPayment(gateway, senderInfo, trxId, btn, btnText, btnLoading) {
                    if (!validateAgreement()) return;

                    btn.disabled = true;
                    if (btnText) btnText.style.display = 'none';
                    if (btnLoading) btnLoading.style.display = 'inline-flex';

                    const fd = new FormData();
                    fd.append('action', 'nymia_submit_gateway_payment');
                    fd.append('nonce', checkoutNonce);
                    fd.append('offer_id', offerId);
                    fd.append('item_type', itemType);
                    fd.append('gateway', gateway);
                    fd.append('sender_info', senderInfo);
                    fd.append('trx_id', trxId);

                    fetch(ajaxUrl, { method: 'POST', body: fd })
                    .then(r => r.json())
                    .then(res => {
                        if (res && res.success) {
                            alert(res.data.message || 'Payment confirmed! Escrow funded.');
                            window.location.href = res.data.redirect_url || '<?php echo esc_url(home_url("/messages/")); ?>';
                        } else {
                            alert(res.data && res.data.message ? res.data.message : 'Payment error.');
                            btn.disabled = false;
                            if (btnText) btnText.style.display = 'inline';
                            if (btnLoading) btnLoading.style.display = 'none';
                        }
                    })
                    .catch(err => {
                        console.error(err);
                        alert('Network connection error.');
                        btn.disabled = false;
                        if (btnText) btnText.style.display = 'inline';
                        if (btnLoading) btnLoading.style.display = 'none';
                    });
                }

                // 1. Fallback Escrow Button
                const fundBtn = document.getElementById('nymiaFundEscrowBtn');
                if (fundBtn) {
                    fundBtn.addEventListener('click', function() {
                        submitGatewayPayment('escrow', '', '', fundBtn, document.getElementById('fundBtnText'), document.getElementById('fundBtnLoading'));
                    });
                }

                // 2. SSLCommerz Button
                const sslczBtn = document.getElementById('sslczPayBtn');
                if (sslczBtn) {
                    sslczBtn.addEventListener('click', function() {
                        if (!validateAgreement()) return;

                        sslczBtn.disabled = true;
                        document.getElementById('sslczBtnText').style.display = 'none';
                        document.getElementById('sslczBtnLoading').style.display = 'inline-flex';

                        const fd = new FormData();
                        fd.append('action', 'nymia_initiate_sslcommerz');
                        fd.append('nonce', checkoutNonce);
                        fd.append('offer_id', offerId);
                        fd.append('item_type', itemType);

                        fetch(ajaxUrl, { method: 'POST', body: fd })
                        .then(r => r.json())
                        .then(res => {
                            if (res && res.success && res.data.gateway_url) {
                                window.location.href = res.data.gateway_url;
                            } else {
                                alert(res.data && res.data.message ? res.data.message : 'Could not initiate SSLCommerz gateway.');
                                sslczBtn.disabled = false;
                                document.getElementById('sslczBtnText').style.display = 'inline';
                                document.getElementById('sslczBtnLoading').style.display = 'none';
                            }
                        })
                        .catch(err => {
                            console.error(err);
                            alert('Network error connecting to SSLCommerz.');
                            sslczBtn.disabled = false;
                            document.getElementById('sslczBtnText').style.display = 'inline';
                            document.getElementById('sslczBtnLoading').style.display = 'none';
                        });
                    });
                }

                // 3. bKash Submit Button
                const bkashBtn = document.getElementById('bkashSubmitBtn');
                if (bkashBtn) {
                    bkashBtn.addEventListener('click', function() {
                        const senderNo = document.getElementById('bkash_sender_number').value.trim();
                        const trxId = document.getElementById('bkash_trx_id').value.trim();

                        if (!senderNo || !trxId) {
                            alert('Please enter your Sender bKash Number and Transaction ID (TrxID).');
                            return;
                        }

                        submitGatewayPayment('bkash', senderNo, trxId, bkashBtn, document.getElementById('bkashBtnText'), document.getElementById('bkashBtnLoading'));
                    });
                }

                // 4. Payoneer Submit Button
                const payoneerBtn = document.getElementById('payoneerSubmitBtn');
                if (payoneerBtn) {
                    payoneerBtn.addEventListener('click', function() {
                        const email = document.getElementById('payoneer_sender_email').value.trim();
                        const trxId = document.getElementById('payoneer_trx_id').value.trim();

                        if (!email || !trxId) {
                            alert('Please enter your Payoneer email and Transaction Reference.');
                            return;
                        }

                        submitGatewayPayment('payoneer', email, trxId, payoneerBtn, document.getElementById('payoneerBtnText'), document.getElementById('payoneerBtnLoading'));
                    });
                }

                // 5. BD Bank Wire Submit Button
                const bankBtn = document.getElementById('bankSubmitBtn');
                if (bankBtn) {
                    bankBtn.addEventListener('click', function() {
                        const senderName = document.getElementById('bank_sender_name').value.trim();
                        const trxId = document.getElementById('bank_trx_id').value.trim();

                        if (!senderName || !trxId) {
                            alert('Please enter your Bank/Sender Name and Deposit Reference ID.');
                            return;
                        }

                        submitGatewayPayment('bank', senderName, trxId, bankBtn, document.getElementById('bankBtnText'), document.getElementById('bankBtnLoading'));
                    });
                }
            });
            </script>

            <?php if (!empty($stripe_pub_key)): ?>
                <!-- Load Stripe.js for Card Checkout -->
                <script src="https://js.stripe.com/v3/"></script>
                <script>
                (function(){
                    var stripe = Stripe('<?php echo esc_js($stripe_pub_key); ?>');
                    var checkoutBtn = document.getElementById('nymiaCheckoutBtn');
                    var checkoutBtnText = document.getElementById('checkoutBtnText');
                    var checkoutBtnLoading = document.getElementById('checkoutBtnLoading');
                    var agreeCheckbox = document.getElementById('checkout_agree');
                    
                    if (checkoutBtn) {
                        checkoutBtn.addEventListener('click', function(e){
                            e.preventDefault();
                            if (!agreeCheckbox || !agreeCheckbox.checked) {
                                alert('<?php echo esc_js(__('Please agree to the Terms to continue.', 'nymia')); ?>');
                                return;
                            }
                            
                            checkoutBtn.disabled = true;
                            if (checkoutBtnText) checkoutBtnText.style.display = 'none';
                            if (checkoutBtnLoading) checkoutBtnLoading.style.display = 'inline';
                            
                            var formData = new FormData();
                            formData.append('action', 'nymia_create_checkout_session');
                            formData.append('item_type', '<?php echo esc_js($item_type); ?>');
                            formData.append('item_id', '<?php echo esc_js($item_id); ?>');
                            formData.append('nonce', '<?php echo wp_create_nonce("nymia_checkout"); ?>');
                            
                            fetch('<?php echo admin_url("admin-ajax.php"); ?>', {
                                method: 'POST',
                                body: formData
                            })
                            .then(r => r.json())
                            .then(data => {
                                if (data && data.success && data.data && data.data.sessionId) {
                                    return stripe.redirectToCheckout({
                                        sessionId: data.data.sessionId
                                    });
                                } else {
                                    throw new Error(data.data && data.data.message ? data.data.message : 'Failed to create checkout session');
                                }
                            })
                            .catch(error => {
                                checkoutBtn.disabled = false;
                                if (checkoutBtnText) checkoutBtnText.style.display = 'inline';
                                if (checkoutBtnLoading) checkoutBtnLoading.style.display = 'none';
                                console.error('Checkout error:', error);
                                alert(error.message || '<?php echo esc_js(__('An error occurred. Please try again.', 'nymia')); ?>');
                            });
                        });
                    }
                })();
                </script>
            <?php endif; ?>
        </div>
    </main>
</div>

<?php get_footer(); ?>
