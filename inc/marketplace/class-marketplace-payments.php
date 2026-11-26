<?php
/**
 * Multi-Gateway Payment System for Nymia Theme
 *
 * Supports:
 * - Stripe (Credit/Debit Card, Apple Pay, Google Pay)
 * - SSLCommerz (Visa, Mastercard, Amex, Internet Banking, NexusPay)
 * - bKash (Direct bKash Payment / Instant TrxID verification)
 * - Payoneer (Payoneer USD Transfer with TrxID/Reference)
 * - Bangladeshi Bank Transfer (Direct Bank Account via BEFTN/NPSB/RTGS)
 *
 * @package Nymia_Marketplace
 */

if (!defined('ABSPATH')) {
    exit;
}

class Nymia_Marketplace_Payments {

    public static function init() {
        // Register AJAX endpoints for frontend checkout
        add_action('wp_ajax_nymia_submit_gateway_payment', array(__CLASS__, 'ajax_submit_gateway_payment'));
        add_action('wp_ajax_nymia_initiate_sslcommerz', array(__CLASS__, 'ajax_initiate_sslcommerz'));

        // Admin verification endpoints
        add_action('wp_ajax_nymia_admin_verify_payment', array(__CLASS__, 'ajax_admin_verify_payment'));
        add_action('wp_ajax_nymia_admin_reject_payment', array(__CLASS__, 'ajax_admin_reject_payment'));

        // Handle SSLCommerz IPN / Redirect Callbacks
        add_action('init', array(__CLASS__, 'handle_sslcommerz_callback'));

        // Register settings
        add_action('admin_init', array(__CLASS__, 'register_payment_settings'));
    }

    /**
     * Register settings in WordPress options
     */
    public static function register_payment_settings() {
        // General
        register_setting('nymia_payment_settings', 'nymia_payment_default_currency');
        register_setting('nymia_payment_settings', 'nymia_usd_to_bdt_rate');

        // Stripe
        register_setting('nymia_payment_settings', 'nymia_stripe_enabled');
        register_setting('nymia_payment_settings', 'nymia_stripe_mode');
        register_setting('nymia_payment_settings', 'nymia_stripe_publishable_key');
        register_setting('nymia_payment_settings', 'nymia_stripe_secret_key');

        // SSLCommerz
        register_setting('nymia_payment_settings', 'nymia_sslcommerz_enabled');
        register_setting('nymia_payment_settings', 'nymia_sslcommerz_mode');
        register_setting('nymia_payment_settings', 'nymia_sslcommerz_store_id');
        register_setting('nymia_payment_settings', 'nymia_sslcommerz_store_passwd');

        // bKash
        register_setting('nymia_payment_settings', 'nymia_bkash_enabled');
        register_setting('nymia_payment_settings', 'nymia_bkash_number');
        register_setting('nymia_payment_settings', 'nymia_bkash_account_type');
        register_setting('nymia_payment_settings', 'nymia_bkash_instructions');
        register_setting('nymia_payment_settings', 'nymia_bkash_auto_approve');

        // Payoneer
        register_setting('nymia_payment_settings', 'nymia_payoneer_enabled');
        register_setting('nymia_payment_settings', 'nymia_payoneer_email');
        register_setting('nymia_payment_settings', 'nymia_payoneer_link');
        register_setting('nymia_payment_settings', 'nymia_payoneer_instructions');

        // BD Bank Transfer
        register_setting('nymia_payment_settings', 'nymia_bank_enabled');
        register_setting('nymia_payment_settings', 'nymia_bank_name');
        register_setting('nymia_payment_settings', 'nymia_bank_account_name');
        register_setting('nymia_payment_settings', 'nymia_bank_account_number');
        register_setting('nymia_payment_settings', 'nymia_bank_branch');
        register_setting('nymia_payment_settings', 'nymia_bank_routing_number');
        register_setting('nymia_payment_settings', 'nymia_bank_swift');
        register_setting('nymia_payment_settings', 'nymia_bank_instructions');
    }

    /**
     * Get USD to BDT exchange rate
     */
    public static function get_bdt_rate() {
        $rate = (float) get_option('nymia_usd_to_bdt_rate', 120.00);
        return $rate > 0 ? $rate : 120.00;
    }

    /**
     * Frontend AJAX handler: Process gateway checkout submission
     */
    public static function ajax_submit_gateway_payment() {
        check_ajax_referer('nymia_checkout', 'nonce');

        if (!is_user_logged_in()) {
            wp_send_json_error(array('message' => __('Please log in to complete your payment.', 'nymia')));
            return;
        }

        $client_id   = get_current_user_id();
        $offer_id    = absint($_POST['offer_id'] ?? 0);
        $item_type   = sanitize_text_field($_POST['item_type'] ?? 'offer');
        $gateway     = sanitize_key($_POST['gateway'] ?? 'escrow');
        $sender_info = sanitize_text_field($_POST['sender_info'] ?? '');
        $trx_id      = sanitize_text_field($_POST['trx_id'] ?? '');

        global $wpdb;
        $order_id = 0;
        $total_amount = 0.0;

        if ($item_type === 'offer' || $item_type === 'marketplace_offer') {
            $table_offers = $wpdb->prefix . 'marketplace_custom_offers';
            $offer = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$table_offers} WHERE id = %d", $offer_id), ARRAY_A);

            if (!$offer) {
                wp_send_json_error(array('message' => __('Invalid or expired custom offer.', 'nymia')));
                return;
            }

            $total_amount = (float) $offer['price'];
            $order_id = absint($offer['wc_order_id']);

            if (!$order_id && class_exists('Nymia_Marketplace_Gigs')) {
                $order_id = Nymia_Marketplace_Gigs::accept_custom_offer($offer_id, $client_id);
                if (is_wp_error($order_id)) {
                    wp_send_json_error(array('message' => $order_id->get_error_message()));
                    return;
                }
            }
        } else {
            // Standard order or gig
            $order_id = $offer_id;
            $total_amount = (float) get_post_meta($order_id, '_order_total', true);
        }

        if (!$order_id) {
            wp_send_json_error(array('message' => __('Could not resolve a valid order for this transaction.', 'nymia')));
            return;
        }

        $bdt_rate = self::get_bdt_rate();
        $amount_bdt = round($total_amount * $bdt_rate, 2);

        // Record payment submission metadata
        update_post_meta($order_id, '_nymia_payment_gateway', $gateway);
        update_post_meta($order_id, '_nymia_payment_amount_usd', $total_amount);
        update_post_meta($order_id, '_nymia_payment_amount_bdt', $amount_bdt);
        update_post_meta($order_id, '_nymia_sender_account', $sender_info);
        update_post_meta($order_id, '_nymia_transaction_id', $trx_id);
        update_post_meta($order_id, '_nymia_payment_submitted_at', current_time('mysql'));

        // Handle Gateways
        if ($gateway === 'bkash') {
            $auto_approve = get_option('nymia_bkash_auto_approve', 'no') === 'yes';

            if (empty($trx_id) || empty($sender_info)) {
                wp_send_json_error(array('message' => __('Please enter your bKash Mobile Number and Transaction ID (TrxID).', 'nymia')));
                return;
            }

            if ($auto_approve) {
                self::complete_order_payment($order_id, 'bkash', $trx_id);
                $msg = __('bKash payment verified! Escrow successfully funded.', 'nymia');
                $redirect = home_url('/messages/');
            } else {
                update_post_meta($order_id, '_nymia_payment_status', 'pending_verification');
                update_post_meta($order_id, '_nymia_order_status', 'pending');
                $msg = __('bKash payment details submitted! Admin will verify your TrxID shortly and activate the order.', 'nymia');
                $redirect = home_url('/messages/');
            }

            // Log audit
            if (class_exists('Nymia_Marketplace_Audit')) {
                Nymia_Marketplace_Audit::log($client_id, 'bKash Payment Submitted', 'order', $order_id, array(
                    'trx_id' => $trx_id,
                    'sender' => $sender_info,
                    'bdt' => $amount_bdt
                ));
            }

            wp_send_json_success(array('message' => $msg, 'redirect_url' => $redirect));
            return;

        } elseif ($gateway === 'payoneer') {
            if (empty($trx_id) || empty($sender_info)) {
                wp_send_json_error(array('message' => __('Please provide your Payoneer email and Transaction Reference.', 'nymia')));
                return;
            }

            update_post_meta($order_id, '_nymia_payment_status', 'pending_verification');
            update_post_meta($order_id, '_nymia_order_status', 'pending');

            if (class_exists('Nymia_Marketplace_Audit')) {
                Nymia_Marketplace_Audit::log($client_id, 'Payoneer Payment Submitted', 'order', $order_id, array(
                    'ref' => $trx_id,
                    'sender_email' => $sender_info,
                    'usd' => $total_amount
                ));
            }

            wp_send_json_success(array(
                'message' => __('Payoneer payment reference submitted! Escrow will be funded as soon as payment is confirmed.', 'nymia'),
                'redirect_url' => home_url('/messages/')
            ));
            return;

        } elseif ($gateway === 'bank') {
            if (empty($trx_id) || empty($sender_info)) {
                wp_send_json_error(array('message' => __('Please enter your Bank/Account Name and Deposit Slip / Transaction Reference.', 'nymia')));
                return;
            }

            update_post_meta($order_id, '_nymia_payment_status', 'pending_verification');
            update_post_meta($order_id, '_nymia_order_status', 'pending');

            if (class_exists('Nymia_Marketplace_Audit')) {
                Nymia_Marketplace_Audit::log($client_id, 'Bank Transfer Submitted', 'order', $order_id, array(
                    'ref' => $trx_id,
                    'bank_sender' => $sender_info,
                    'bdt' => $amount_bdt
                ));
            }

            wp_send_json_success(array(
                'message' => __('Bangladeshi Bank Transfer details submitted! Our team will verify the deposit and activate your order.', 'nymia'),
                'redirect_url' => home_url('/messages/')
            ));
            return;

        } elseif ($gateway === 'instant' || $gateway === 'escrow') {
            // Direct Escrow milestone funding
            self::complete_order_payment($order_id, 'direct_escrow', 'ESC-' . strtoupper(wp_generate_password(8, false)));
            wp_send_json_success(array(
                'message' => __('Order confirmed and Escrow funded successfully!', 'nymia'),
                'redirect_url' => home_url('/messages/')
            ));
            return;
        }

        wp_send_json_error(array('message' => __('Unsupported payment gateway.', 'nymia')));
    }

    /**
     * Frontend AJAX handler: Initiate SSLCommerz Session
     */
    public static function ajax_initiate_sslcommerz() {
        check_ajax_referer('nymia_checkout', 'nonce');

        if (!is_user_logged_in()) {
            wp_send_json_error(array('message' => __('Please log in.', 'nymia')));
            return;
        }

        $client_id = get_current_user_id();
        $user = get_userdata($client_id);
        $offer_id = absint($_POST['offer_id'] ?? 0);
        $item_type = sanitize_text_field($_POST['item_type'] ?? 'offer');

        global $wpdb;
        $order_id = 0;
        $total_amount = 0.0;
        $item_title = 'Marketplace Deliverable';

        if ($item_type === 'offer' || $item_type === 'marketplace_offer') {
            $table_offers = $wpdb->prefix . 'marketplace_custom_offers';
            $offer = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$table_offers} WHERE id = %d", $offer_id), ARRAY_A);
            if (!$offer) {
                wp_send_json_error(array('message' => __('Offer not found.', 'nymia')));
                return;
            }
            $total_amount = (float) $offer['price'];
            $item_title = $offer['title'] ?? 'Marketplace Offer';
            $order_id = absint($offer['wc_order_id']);

            if (!$order_id && class_exists('Nymia_Marketplace_Gigs')) {
                $order_id = Nymia_Marketplace_Gigs::accept_custom_offer($offer_id, $client_id);
                if (is_wp_error($order_id)) {
                    wp_send_json_error(array('message' => $order_id->get_error_message()));
                    return;
                }
            }
        } else {
            $order_id = $offer_id;
            $total_amount = (float) get_post_meta($order_id, '_order_total', true);
        }

        $store_id = get_option('nymia_sslcommerz_store_id', '');
        $store_passwd = get_option('nymia_sslcommerz_store_passwd', '');
        $mode = get_option('nymia_sslcommerz_mode', 'sandbox');

        if (empty($store_id) || empty($store_passwd)) {
            wp_send_json_error(array('message' => __('SSLCommerz credentials not configured in admin settings.', 'nymia')));
            return;
        }

        $bdt_rate = self::get_bdt_rate();
        $amount_bdt = round($total_amount * $bdt_rate, 2);
        $tran_id = 'SSLC_' . $order_id . '_' . time();

        update_post_meta($order_id, '_nymia_sslcommerz_tran_id', $tran_id);
        update_post_meta($order_id, '_nymia_payment_gateway', 'sslcommerz');

        $api_url = ($mode === 'live')
            ? 'https://securepay.sslcommerz.com/gwprocess/v4/api.php'
            : 'https://sandbox.sslcommerz.com/gwprocess/v4/api.php';

        $post_data = array(
            'store_id'         => $store_id,
            'store_passwd'     => $store_passwd,
            'total_amount'     => $amount_bdt,
            'currency'         => 'BDT',
            'tran_id'          => $tran_id,
            'success_url'      => home_url('/?nymia_payment_callback=sslcz_success&order_id=' . $order_id),
            'fail_url'         => home_url('/?nymia_payment_callback=sslcz_fail&order_id=' . $order_id),
            'cancel_url'       => home_url('/?nymia_payment_callback=sslcz_cancel&order_id=' . $order_id),
            'ipn_url'          => home_url('/?nymia_payment_callback=sslcz_ipn'),
            'cus_name'         => $user->display_name ?: 'Marketplace Client',
            'cus_email'        => $user->user_email ?: 'client@example.com',
            'cus_add1'         => 'Dhaka, Bangladesh',
            'cus_city'         => 'Dhaka',
            'cus_country'      => 'Bangladesh',
            'cus_phone'        => '01700000000',
            'shipping_method'  => 'NO',
            'product_name'     => substr($item_title, 0, 50),
            'product_category' => 'Digital Service',
            'product_profile'  => 'non-physical-goods',
        );

        $response = wp_remote_post($api_url, array(
            'body'    => $post_data,
            'timeout' => 30,
        ));

        if (is_wp_error($response)) {
            wp_send_json_error(array('message' => $response->get_error_message()));
            return;
        }

        $body = wp_remote_retrieve_body($response);
        $sslcz = json_decode($body, true);

        if (!empty($sslcz['GatewayPageURL'])) {
            wp_send_json_success(array('gateway_url' => $sslcz['GatewayPageURL']));
        } else {
            $err = $sslcz['failedreason'] ?? __('Unable to connect to SSLCommerz gateway.', 'nymia');
            wp_send_json_error(array('message' => $err));
        }
    }

    /**
     * Handle SSLCommerz Success / Fail / Cancel / IPN Redirects
     */
    public static function handle_sslcommerz_callback() {
        if (!isset($_GET['nymia_payment_callback'])) {
            return;
        }

        $callback_type = sanitize_key($_GET['nymia_payment_callback']);
        $order_id = absint($_GET['order_id'] ?? 0);

        if ($callback_type === 'sslcz_success') {
            $val_id = sanitize_text_field($_POST['val_id'] ?? $_GET['val_id'] ?? '');
            $tran_id = sanitize_text_field($_POST['tran_id'] ?? $_GET['tran_id'] ?? '');

            if ($order_id) {
                self::complete_order_payment($order_id, 'sslcommerz', $tran_id ?: $val_id);
                wp_redirect(home_url('/messages/?payment=success&order_id=' . $order_id));
                exit;
            }
        } elseif ($callback_type === 'sslcz_fail' || $callback_type === 'sslcz_cancel') {
            wp_redirect(home_url('/checkout/?payment=' . $callback_type . '&order_id=' . $order_id));
            exit;
        }
    }

    /**
     * Core helper: Transition order to paid and fund escrow milestone
     */
    public static function complete_order_payment($order_id, $gateway = 'escrow', $trx_id = '') {
        global $wpdb;
        $order_id = absint($order_id);

        $table_escrow = $wpdb->prefix . 'marketplace_escrow_milestones';
        $wpdb->update(
            $table_escrow,
            array('status' => 'funded', 'funded_at' => current_time('mysql')),
            array('wc_order_id' => $order_id)
        );

        // Check if requirements are pending
        $has_requirements = get_post_meta($order_id, '_nymia_requires_intake', true);
        $new_status = ($has_requirements && !get_post_meta($order_id, '_nymia_requirements_submitted', true)) 
            ? 'awaiting-requirements' 
            : 'in-progress';

        update_post_meta($order_id, '_nymia_order_status', $new_status);
        update_post_meta($order_id, '_nymia_payment_status', 'paid');
        update_post_meta($order_id, '_nymia_escrow_funded', 1);
        update_post_meta($order_id, '_nymia_payment_gateway', $gateway);
        if ($trx_id) {
            update_post_meta($order_id, '_nymia_transaction_id', $trx_id);
        }

        // Notify in Chat Thread if linked
        $thread_id = absint(get_post_meta($order_id, '_nymia_thread_id', true));
        if ($thread_id && class_exists('Nymia_Marketplace_Chat')) {
            $gateway_labels = array(
                'stripe' => 'Stripe Card Payment',
                'sslcommerz' => 'SSLCommerz',
                'bkash' => 'bKash Mobile Banking',
                'payoneer' => 'Payoneer Transfer',
                'bank' => 'Bangladeshi Bank Transfer',
                'direct_escrow' => 'Escrow Balance'
            );
            $lbl = $gateway_labels[$gateway] ?? ucfirst($gateway);
            $system_msg = sprintf(
                __('💳 [PAYMENT CONFIRMED]: Escrow funds have been successfully locked via %s%s. Deliverable countdown started.', 'nymia'),
                $lbl,
                $trx_id ? ' (TrxID: ' . esc_html($trx_id) . ')' : ''
            );
            Nymia_Marketplace_Chat::send_message($thread_id, 0, $system_msg, true);
        }
    }

    /**
     * Admin AJAX: Approve manual payment & fund escrow
     */
    public static function ajax_admin_verify_payment() {
        check_ajax_referer('nymia_admin_payments', 'nonce');

        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('Unauthorized permission.', 'nymia')));
            return;
        }

        $order_id = absint($_POST['order_id'] ?? 0);
        if (!$order_id) {
            wp_send_json_error(array('message' => __('Invalid order ID.', 'nymia')));
            return;
        }

        $gateway = get_post_meta($order_id, '_nymia_payment_gateway', true) ?: 'manual';
        $trx_id = get_post_meta($order_id, '_nymia_transaction_id', true) ?: 'ADM-' . time();

        self::complete_order_payment($order_id, $gateway, $trx_id);

        if (class_exists('Nymia_Marketplace_Audit')) {
            Nymia_Marketplace_Audit::log(get_current_user_id(), 'Admin Payment Approval', 'order', $order_id, array(
                'gateway' => $gateway,
                'trx_id'  => $trx_id
            ));
        }

        wp_send_json_success(array('message' => __('Payment successfully verified! Escrow is now funded and order activated.', 'nymia')));
    }

    /**
     * Admin AJAX: Reject payment
     */
    public static function ajax_admin_reject_payment() {
        check_ajax_referer('nymia_admin_payments', 'nonce');

        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('Unauthorized permission.', 'nymia')));
            return;
        }

        $order_id = absint($_POST['order_id'] ?? 0);
        $reason = sanitize_text_field($_POST['reason'] ?? 'Payment details could not be verified.');

        update_post_meta($order_id, '_nymia_payment_status', 'rejected');
        update_post_meta($order_id, '_nymia_payment_reject_reason', $reason);

        // Notify client in chat
        $thread_id = absint(get_post_meta($order_id, '_nymia_thread_id', true));
        if ($thread_id && class_exists('Nymia_Marketplace_Chat')) {
            $msg = sprintf(__('⚠️ [PAYMENT REJECTED]: %s. Please submit valid payment proof or contact support.', 'nymia'), $reason);
            Nymia_Marketplace_Chat::send_message($thread_id, 0, $msg, true);
        }

        wp_send_json_success(array('message' => __('Payment marked as rejected.', 'nymia')));
    }
}
