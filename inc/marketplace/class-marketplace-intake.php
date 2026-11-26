<?php
/**
 * Country Sales Rep Client Intake & Manual Order Engine
 *
 * Fast intake form processor for sales reps to register new clients,
 * capture brand requirements, and generate an instant order with pending commission.
 *
 * @package Nymia_Marketplace
 */

if (!defined('ABSPATH')) {
    exit;
}

class Nymia_Marketplace_Intake {

    /**
     * Boot intake hooks.
     */
    public static function init() {
        add_action('wp_ajax_nymia_submit_client_intake', array(__CLASS__, 'ajax_submit_intake'));
    }

    /**
     * Process intake submission and spawn order + commission ledger entry.
     *
     * @param array $data Intake form fields.
     * @return array|WP_Error
     */
    public static function process_intake($data) {
        global $wpdb;
        $table_leads = $wpdb->prefix . 'marketplace_intake_leads';

        $rep_id       = get_current_user_id();
        $client_name  = sanitize_text_field($data['client_name'] ?? '');
        $client_email = sanitize_email($data['client_email'] ?? '');
        $client_phone = sanitize_text_field($data['client_phone'] ?? '');
        $country_code = strtoupper(sanitize_text_field($data['country_code'] ?? ''));
        $brand_name   = sanitize_text_field($data['brand_name'] ?? '');
        $vertical     = sanitize_text_field($data['service_vertical'] ?? 'Website Development');
        $project_brief= wp_kses_post($data['project_brief'] ?? '');
        $budget       = round((float) ($data['budget'] ?? 0), 2);
        $turnaround   = max(1, absint($data['turnaround_days'] ?? 7));
        $revisions    = max(0, absint($data['revisions'] ?? 3));
        $files        = !empty($data['file_attachments']) ? sanitize_textarea_field($data['file_attachments']) : '';

        // Validation
        if (empty($client_name) || !is_email($client_email) || empty($client_phone) || $budget <= 0 || empty($project_brief)) {
            return new WP_Error('missing_intake_fields', __('Please complete all required fields (Name, Valid Email, Phone/WhatsApp, Amount, Brief).', 'nymia'));
        }

        // 1. Resolve or Auto-Provision Client Account
        $client_user = get_user_by('email', $client_email);
        $client_id   = 0;
        $is_new_user = false;

        if ($client_user) {
            $client_id = $client_user->ID;
            // Upgrade if currently subscriber
            Nymia_Marketplace_RBAC::upgrade_subscriber_to_client($client_id, 'rep_intake_lead');
        } else {
            // Auto-create user
            $username = sanitize_user(current(explode('@', $client_email)));
            if (username_exists($username)) {
                $username .= '_' . wp_rand(100, 999);
            }
            $random_password = wp_generate_password(14, true);
            $client_id = wp_create_user($username, $random_password, $client_email);

            if (is_wp_error($client_id)) {
                return new WP_Error('user_creation_failed', __('Failed to provision client account.', 'nymia'));
            }

            $is_new_user = true;
            $user_obj = new WP_User($client_id);
            $user_obj->set_role(Nymia_Marketplace_RBAC::ROLE_CLIENT);
            wp_update_user(array('ID' => $client_id, 'display_name' => $client_name));

            // Notify user of account creation
            wp_new_user_notification($client_id, null, 'user');
        }

        // Save client profile metadata
        update_user_meta($client_id, '_nymia_whatsapp_phone', $client_phone);
        update_user_meta($client_id, '_nymia_country_code', $country_code);
        update_user_meta($client_id, '_nymia_brand_name', $brand_name);
        update_user_meta($client_id, '_nymia_assigned_rep_id', $rep_id);

        // 2. Create Marketplace Order (status: wc-in-queue)
        $order_post = array(
            'post_title'   => sprintf(__('Order #%s - %s (%s)', 'nymia'), time(), $vertical, $brand_name ?: $client_name),
            'post_content' => $project_brief,
            'post_status'  => Nymia_Marketplace_Order_Lifecycle::STATUS_IN_QUEUE,
            'post_author'  => $client_id,
            'post_type'    => 'shop_order',
        );

        $order_id = wp_insert_post($order_post);
        if (!$order_id || is_wp_error($order_id)) {
            return new WP_Error('order_creation_failed', __('Failed to create order record.', 'nymia'));
        }

        update_post_meta($order_id, '_nymia_order_type', 'intake_entry');
        update_post_meta($order_id, '_nymia_rep_id', $rep_id);
        update_post_meta($order_id, '_nymia_client_id', $client_id);
        update_post_meta($order_id, '_order_total', $budget);
        update_post_meta($order_id, '_nymia_service_vertical', $vertical);
        update_post_meta($order_id, '_nymia_turnaround_days', $turnaround);
        update_post_meta($order_id, '_nymia_total_revisions', $revisions);
        update_post_meta($order_id, '_nymia_remaining_revisions', $revisions);
        update_post_meta($order_id, '_nymia_order_status', 'in-queue');
        update_post_meta($order_id, '_nymia_requirement_brief', array('brief' => $project_brief, 'files' => $files));

        // Sync with WooCommerce if active
        if (function_exists('wc_get_order')) {
            $wc_order = wc_get_order($order_id);
            if ($wc_order && is_a($wc_order, 'WC_Order')) {
                $wc_order->set_total($budget);
                $wc_order->set_customer_id($client_id);
                $wc_order->update_status('in-queue', __('Order entered by Country Sales Rep.', 'nymia'));
                $wc_order->save();
            }
        }

        // 3. Record Sales Rep Commission in Pending Wallet Status
        $ledger_id = Nymia_Marketplace_Commission_Engine::record_order_commission(
            $order_id,
            $rep_id,
            $budget
        );

        // 4. Save Lead Record in wp_marketplace_intake_leads
        $wpdb->insert(
            $table_leads,
            array(
                'rep_id'              => $rep_id,
                'client_name'         => $client_name,
                'client_email'        => $client_email,
                'client_phone'        => $client_phone,
                'country_code'        => $country_code,
                'brand_name'          => $brand_name,
                'service_vertical'    => $vertical,
                'project_brief'       => $project_brief,
                'budget'              => $budget,
                'file_attachments'    => $files,
                'lead_status'         => 'converted',
                'converted_client_id' => $client_id,
                'wc_order_id'         => $order_id,
                'created_at'          => current_time('mysql'),
                'updated_at'          => current_time('mysql'),
            ),
            array('%d', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%f', '%s', '%s', '%d', '%d', '%s', '%s')
        );
        $lead_id = $wpdb->insert_id;

        // 5. Establish Chat Thread between Rep & Client
        self::ensure_chat_thread($rep_id, $client_id, $order_id, sprintf(__('Order created for %s', 'nymia'), $vertical));

        // 6. Audit Log
        Nymia_Marketplace_Audit::log(
            $rep_id,
            'client_intake_converted',
            'order',
            $order_id,
            array(
                'client_id' => $client_id,
                'is_new'    => $is_new_user,
                'budget'    => $budget,
                'vertical'  => $vertical,
                'ledger_id' => $ledger_id,
            )
        );

        return array(
            'order_id'    => $order_id,
            'client_id'   => $client_id,
            'lead_id'     => $lead_id,
            'ledger_id'   => $ledger_id,
            'is_new_user' => $is_new_user,
        );
    }

    /**
     * Ensure a chat thread exists between rep and client for the order.
     *
     * @param int    $rep_id
     * @param int    $client_id
     * @param int    $order_id
     * @param string $initial_preview
     * @return int Thread ID
     */
    private static function ensure_chat_thread($rep_id, $client_id, $order_id, $initial_preview = '') {
        global $wpdb;
        $table_threads = $wpdb->prefix . 'marketplace_chat_threads';

        $thread = $wpdb->get_row($wpdb->prepare(
            "SELECT id FROM {$table_threads} WHERE rep_id = %d AND client_id = %d LIMIT 1",
            $rep_id,
            $client_id
        ), ARRAY_A);

        if ($thread) {
            $wpdb->update(
                $table_threads,
                array(
                    'active_order_id'      => $order_id,
                    'last_message_preview' => $initial_preview,
                    'last_message_at'      => current_time('mysql'),
                ),
                array('id' => $thread['id']),
                array('%d', '%s', '%s'),
                array('%d')
            );
            return $thread['id'];
        }

        $wpdb->insert(
            $table_threads,
            array(
                'client_id'            => $client_id,
                'rep_id'               => $rep_id,
                'active_order_id'      => $order_id,
                'thread_status'        => 'active',
                'last_message_preview' => $initial_preview,
                'last_message_at'      => current_time('mysql'),
                'created_at'           => current_time('mysql'),
            ),
            array('%d', '%d', '%d', '%s', '%s', '%s', '%s')
        );

        return $wpdb->insert_id;
    }

    /**
     * AJAX handler for Rep Client Intake Submission.
     */
    public static function ajax_submit_intake() {
        check_ajax_referer('nymia_marketplace_action', 'nonce');
        if (!current_user_can('marketplace_intake_entry') && !current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('Unauthorized permission.', 'nymia')));
        }

        $result = self::process_intake($_POST);
        if (is_wp_error($result)) {
            wp_send_json_error(array('message' => $result->get_error_message()));
        }

        wp_send_json_success(array(
            'message'  => __('Client intake successful! Order placed in In Queue status with pending commission registered.', 'nymia'),
            'order_id' => $result['order_id'],
        ));
    }
}
