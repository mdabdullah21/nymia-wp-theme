<?php
/**
 * Marketplace WooCommerce Order Lifecycle Manager
 *
 * Implements 6 custom WooCommerce order statuses, strict state transitions,
 * countdown timers, 3-day review auto-completion, and revision limits.
 *
 * Order Statuses:
 * 1. wc-in-queue     : In Queue (countdown clock paused, awaiting client brief)
 * 2. wc-in-progress  : In Progress (requirements submitted, countdown clock running)
 * 3. wc-delivered    : Delivered (team submitted work, starts 3-day review window)
 * 4. wc-revision     : Revision Requested (auto-complete paused, package revision decremented)
 * 5. wc-completed    : Completed (approved/auto-completed, starts escrow clearance)
 * 6. wc-cancelled    : Cancelled (mutual cancellation or resolution center)
 *
 * @package Nymia_Marketplace
 */

if (!defined('ABSPATH')) {
    exit;
}

class Nymia_Marketplace_Order_Lifecycle {

    const STATUS_IN_QUEUE    = 'wc-in-queue';
    const STATUS_IN_PROGRESS = 'wc-in-progress';
    const STATUS_DELIVERED   = 'wc-delivered';
    const STATUS_REVISION    = 'wc-revision';
    const STATUS_COMPLETED   = 'wc-completed';
    const STATUS_CANCELLED   = 'wc-cancelled';

    /**
     * Boot order lifecycle hooks.
     */
    public static function init() {
        // Register WooCommerce order statuses
        add_action('init', array(__CLASS__, 'register_custom_order_statuses'));
        add_filter('wc_order_statuses', array(__CLASS__, 'add_custom_statuses_to_order_list'));
        add_filter('woocommerce_reports_order_statuses', array(__CLASS__, 'include_in_reports'));

        // Cron schedule for 3-day auto-completion
        add_action('nymia_marketplace_hourly_cron', array(__CLASS__, 'process_auto_completions'));
        if (!wp_next_scheduled('nymia_marketplace_hourly_cron')) {
            wp_schedule_event(time(), 'hourly', 'nymia_marketplace_hourly_cron');
        }

        // AJAX handlers for order actions
        add_action('wp_ajax_nymia_order_submit_brief', array(__CLASS__, 'ajax_submit_brief'));
        add_action('wp_ajax_nymia_order_submit_delivery', array(__CLASS__, 'ajax_submit_delivery'));
        add_action('wp_ajax_nymia_order_request_revision', array(__CLASS__, 'ajax_request_revision'));
        add_action('wp_ajax_nymia_order_approve_delivery', array(__CLASS__, 'ajax_approve_delivery'));
    }

    /**
     * Register 6 custom WooCommerce post statuses.
     */
    public static function register_custom_order_statuses() {
        register_post_status(self::STATUS_IN_QUEUE, array(
            'label'                     => _x('In Queue', 'Order status', 'nymia'),
            'public'                    => true,
            'exclude_from_search'       => false,
            'show_in_admin_all_list'    => true,
            'show_in_admin_status_list' => true,
            'label_count'               => _n_noop('In Queue <span class="count">(%s)</span>', 'In Queue <span class="count">(%s)</span>', 'nymia'),
        ));

        register_post_status(self::STATUS_IN_PROGRESS, array(
            'label'                     => _x('In Progress', 'Order status', 'nymia'),
            'public'                    => true,
            'exclude_from_search'       => false,
            'show_in_admin_all_list'    => true,
            'show_in_admin_status_list' => true,
            'label_count'               => _n_noop('In Progress <span class="count">(%s)</span>', 'In Progress <span class="count">(%s)</span>', 'nymia'),
        ));

        register_post_status(self::STATUS_DELIVERED, array(
            'label'                     => _x('Delivered', 'Order status', 'nymia'),
            'public'                    => true,
            'exclude_from_search'       => false,
            'show_in_admin_all_list'    => true,
            'show_in_admin_status_list' => true,
            'label_count'               => _n_noop('Delivered <span class="count">(%s)</span>', 'Delivered <span class="count">(%s)</span>', 'nymia'),
        ));

        register_post_status(self::STATUS_REVISION, array(
            'label'                     => _x('Revision Requested', 'Order status', 'nymia'),
            'public'                    => true,
            'exclude_from_search'       => false,
            'show_in_admin_all_list'    => true,
            'show_in_admin_status_list' => true,
            'label_count'               => _n_noop('Revision Requested <span class="count">(%s)</span>', 'Revision Requested <span class="count">(%s)</span>', 'nymia'),
        ));
    }

    /**
     * Add custom statuses to WooCommerce order dropdown.
     */
    public static function add_custom_statuses_to_order_list($order_statuses) {
        $new_order_statuses = array();

        foreach ($order_statuses as $key => $status) {
            $new_order_statuses[$key] = $status;
            if ('wc-processing' === $key) {
                $new_order_statuses[self::STATUS_IN_QUEUE]    = _x('In Queue', 'Order status', 'nymia');
                $new_order_statuses[self::STATUS_IN_PROGRESS] = _x('In Progress', 'Order status', 'nymia');
                $new_order_statuses[self::STATUS_DELIVERED]   = _x('Delivered', 'Order status', 'nymia');
                $new_order_statuses[self::STATUS_REVISION]    = _x('Revision Requested', 'Order status', 'nymia');
            }
        }

        return $new_order_statuses;
    }

    /**
     * Include completed orders in sales reports.
     */
    public static function include_in_reports($statuses) {
        $statuses[] = 'completed';
        return $statuses;
    }

    /**
     * Get requirements schema (form builder questions) for an order.
     *
     * @param int $order_id
     * @return array Array of requirement question objects
     */
    public static function get_order_requirements_schema($order_id) {
        $custom_schema = get_post_meta($order_id, '_nymia_order_requirements_schema', true);
        if (!empty($custom_schema) && is_array($custom_schema)) {
            return $custom_schema;
        }

        // Check associated gig
        $gig_id = (int) get_post_meta($order_id, '_nymia_gig_id', true);
        if ($gig_id > 0) {
            global $wpdb;
            $table_gigs = $wpdb->prefix . 'marketplace_gigs';
            $req_json = $wpdb->get_var($wpdb->prepare("SELECT requirements_json FROM {$table_gigs} WHERE id = %d", $gig_id));
            if (!empty($req_json)) {
                $decoded = json_decode($req_json, true);
                if (is_array($decoded) && !empty($decoded)) {
                    return $decoded;
                }
            }
        }

        // Check associated custom offer
        $offer_id = (int) get_post_meta($order_id, '_nymia_custom_offer_id', true);
        if ($offer_id > 0) {
            global $wpdb;
            $table_offers = $wpdb->prefix . 'marketplace_custom_offers';
            $req_json = $wpdb->get_var($wpdb->prepare("SELECT requirements_json FROM {$table_offers} WHERE id = %d", $offer_id));
            if (!empty($req_json)) {
                $decoded = json_decode($req_json, true);
                if (is_array($decoded) && !empty($decoded)) {
                    return $decoded;
                }
            }
        }

        // Default Production-Grade Requirement Questions
        return array(
            array(
                'id'          => 'target_audience',
                'label'       => __('Project Goals & Target Audience *', 'nymia'),
                'type'        => 'textarea',
                'placeholder' => __('Describe who your target users are and what business goals success looks like...', 'nymia'),
                'required'    => true,
            ),
            array(
                'id'          => 'asset_links',
                'label'       => __('Brand Assets, Figma & Media Links *', 'nymia'),
                'type'        => 'text',
                'placeholder' => 'https://www.figma.com/file/... or Google Drive link',
                'required'    => true,
            ),
            array(
                'id'          => 'reference_links',
                'label'       => __('Reference Websites / Competitor Inspirations', 'nymia'),
                'type'        => 'textarea',
                'placeholder' => 'https://example.com, https://linear.app',
                'required'    => false,
            ),
            array(
                'id'          => 'credentials_notes',
                'label'       => __('Access / Hosting Details (Optional & Encrypted)', 'nymia'),
                'type'        => 'textarea',
                'placeholder' => __('Staging URL, CMS or environment notes if applicable...', 'nymia'),
                'required'    => false,
            ),
        );
    }

    /**
     * Transition 1: Client submits Requirement Brief.
     * Starts delivery countdown clock.
     *
     * @param int   $order_id
     * @param array $brief_data
     * @return bool|WP_Error
     */
    public static function transition_to_in_progress($order_id, $brief_data) {
        $current_status = self::get_order_status($order_id);
        if ($current_status !== self::STATUS_IN_QUEUE && $current_status !== 'in-queue') {
            return new WP_Error('invalid_status', __('Order must be In Queue (Awaiting Requirements) to submit requirements.', 'nymia'));
        }

        $turnaround_days = (int) get_post_meta($order_id, '_nymia_turnaround_days', true);
        if ($turnaround_days <= 0) {
            $turnaround_days = 3;
        }

        $now = current_time('timestamp');
        $deadline = $now + ($turnaround_days * DAY_IN_SECONDS);

        update_post_meta($order_id, '_nymia_requirement_brief', $brief_data);
        update_post_meta($order_id, '_nymia_order_requirements_answers', $brief_data);
        update_post_meta($order_id, '_nymia_requirements_submitted', 1);
        update_post_meta($order_id, '_nymia_requirements_submitted_at', current_time('mysql'));
        update_post_meta($order_id, '_nymia_countdown_started_at', $now);
        update_post_meta($order_id, '_nymia_deadline_timestamp', $deadline);

        self::set_order_status($order_id, self::STATUS_IN_PROGRESS, __('Client submitted requirements brief. Countdown clock started.', 'nymia'));

        // Post automated update into chat thread if thread exists
        $client_id = (int) get_post_meta($order_id, '_nymia_client_id', true);
        $rep_id    = (int) get_post_meta($order_id, '_nymia_rep_id', true);
        if ($client_id && $rep_id && class_exists('Nymia_Marketplace_Chat')) {
            $thread_id = Nymia_Marketplace_Chat::get_or_create_thread($client_id, $rep_id, $order_id);
            if ($thread_id) {
                Nymia_Marketplace_Chat::send_message(
                    $thread_id,
                    $client_id,
                    sprintf(__('📋 Requirements Submitted: Mandatory project brief submitted. Production countdown has started (%d days).', 'nymia'), $turnaround_days),
                    array(),
                    'system'
                );
            }
        }

        // Audit log
        Nymia_Marketplace_Audit::log(
            get_current_user_id() ?: $client_id,
            'order_requirements_submitted',
            'order',
            $order_id,
            array('turnaround_days' => $turnaround_days, 'deadline' => gmdate('Y-m-d H:i:s', $deadline)),
            'in-queue',
            'in-progress'
        );

        return true;
    }

    /**
     * Transition 2: Team submits Deliverables.
     * Starts 3-day client review window.
     *
     * @param int   $order_id
     * @param array $delivery_data
     * @return bool|WP_Error
     */
    public static function transition_to_delivered($order_id, $delivery_data) {
        $current_status = self::get_order_status($order_id);
        if (!in_array($current_status, array(self::STATUS_IN_PROGRESS, 'in-progress', self::STATUS_REVISION, 'revision'), true)) {
            return new WP_Error('invalid_status', __('Order must be In Progress or Revision to submit delivery.', 'nymia'));
        }

        $review_window_days = (int) Nymia_Marketplace_Settings::get('client_review_window_days', 3);
        $auto_complete_at = current_time('timestamp') + ($review_window_days * DAY_IN_SECONDS);

        // Append to deliveries history
        $deliveries = get_post_meta($order_id, '_nymia_delivery_history', true);
        if (!is_array($deliveries)) {
            $deliveries = array();
        }
        $delivery_data['submitted_at'] = current_time('mysql');
        $delivery_data['submitted_by'] = get_current_user_id();
        $deliveries[] = $delivery_data;

        update_post_meta($order_id, '_nymia_delivery_history', $deliveries);
        update_post_meta($order_id, '_nymia_last_delivery', $delivery_data);
        update_post_meta($order_id, '_nymia_auto_complete_timestamp', $auto_complete_at);

        self::set_order_status($order_id, self::STATUS_DELIVERED, __('Deliverables submitted. 3-day client review window initiated.', 'nymia'));

        // Audit log
        Nymia_Marketplace_Audit::log(
            get_current_user_id(),
            'order_delivered',
            'order',
            $order_id,
            array('review_window_days' => $review_window_days, 'auto_complete_at' => gmdate('Y-m-d H:i:s', $auto_complete_at))
        );

        return true;
    }

    /**
     * Transition 3: Client requests a Revision.
     * Pauses auto-completion, decrements remaining package revisions.
     *
     * @param int    $order_id
     * @param string $revision_notes
     * @return bool|WP_Error
     */
    public static function transition_to_revision($order_id, $revision_notes) {
        $current_status = self::get_order_status($order_id);
        if ($current_status !== self::STATUS_DELIVERED && $current_status !== 'delivered') {
            return new WP_Error('invalid_status', __('Order must be Delivered to request revisions.', 'nymia'));
        }

        $remaining_revisions = (int) get_post_meta($order_id, '_nymia_remaining_revisions', true);
        if ($remaining_revisions <= 0) {
            update_post_meta($order_id, '_nymia_revisions_exhausted', 1);
            return new WP_Error(
                'revisions_exhausted',
                __('Package revisions are exhausted. Please purchase a Revision Add-on to proceed.', 'nymia')
            );
        }

        $remaining_revisions--;
        update_post_meta($order_id, '_nymia_remaining_revisions', $remaining_revisions);
        delete_post_meta($order_id, '_nymia_auto_complete_timestamp'); // Clear auto-complete timer

        // Append to revision notes
        $history = get_post_meta($order_id, '_nymia_revision_history', true);
        if (!is_array($history)) {
            $history = array();
        }
        $history[] = array(
            'notes'               => sanitize_textarea_field($revision_notes),
            'requested_at'        => current_time('mysql'),
            'requested_by'        => get_current_user_id(),
            'remaining_revisions' => $remaining_revisions,
        );
        update_post_meta($order_id, '_nymia_revision_history', $history);

        self::set_order_status($order_id, self::STATUS_REVISION, sprintf(__('Client requested revision. Remaining revisions: %d', 'nymia'), $remaining_revisions));

        // Audit log
        Nymia_Marketplace_Audit::log(
            get_current_user_id(),
            'order_revision_requested',
            'order',
            $order_id,
            array('remaining_revisions' => $remaining_revisions, 'notes' => substr($revision_notes, 0, 100))
        );

        return true;
    }

    /**
     * Transition 4: Order Completion (Client Approval or Auto-Complete).
     * Releases held Escrow funds and clears the Sales Representative commission.
     * Unlocks 10-day review form.
     *
     * @param int    $order_id
     * @param string $completion_type ('manual_approval' or 'auto_completed')
     * @return bool
     */
    public static function transition_to_completed($order_id, $completion_type = 'manual_approval') {
        $clearance_days = (int) Nymia_Marketplace_Settings::get('escrow_clearance_days', 14);
        $clearance_timestamp = current_time('timestamp') + ($clearance_days * DAY_IN_SECONDS);

        $old_status = self::get_order_status($order_id);

        update_post_meta($order_id, '_nymia_completed_at', current_time('mysql'));
        update_post_meta($order_id, '_nymia_completion_type', $completion_type);
        update_post_meta($order_id, '_nymia_escrow_clearance_timestamp', $clearance_timestamp);
        update_post_meta($order_id, '_nymia_review_eligible', 1);
        update_post_meta($order_id, '_nymia_review_expires_at', current_time('timestamp') + (10 * DAY_IN_SECONDS));

        self::set_order_status($order_id, self::STATUS_COMPLETED, sprintf(__('Order completed (%s). Escrow released and commission cleared.', 'nymia'), $completion_type));

        // Release all held Escrow funds for this order
        if (class_exists('Nymia_Marketplace_Escrow')) {
            Nymia_Marketplace_Escrow::release_order_escrow($order_id);
        }

        // Move Sales Representative commission from Pending to Cleared
        if (class_exists('Nymia_Marketplace_Commission_Engine')) {
            Nymia_Marketplace_Commission_Engine::clear_order_commission($order_id);
        }

        // Post completion message to chat thread
        $client_id = (int) get_post_meta($order_id, '_nymia_client_id', true);
        $rep_id    = (int) get_post_meta($order_id, '_nymia_rep_id', true);
        if ($client_id && $rep_id && class_exists('Nymia_Marketplace_Chat')) {
            $thread_id = Nymia_Marketplace_Chat::get_or_create_thread($client_id, $rep_id, $order_id);
            if ($thread_id) {
                Nymia_Marketplace_Chat::send_message(
                    $thread_id,
                    0,
                    sprintf(__('🎉 Order #%d Completed: Escrow released. Please leave your review within the next 10 days.', 'nymia'), $order_id),
                    array(),
                    'system'
                );
            }
        }

        // Audit log
        Nymia_Marketplace_Audit::log(
            get_current_user_id() ?: 0,
            'order_completed',
            'order',
            $order_id,
            array('type' => $completion_type, 'clearance_days' => $clearance_days),
            $old_status,
            'completed'
        );

        return true;
    }

    /**
     * Cron Job: Auto-completes delivered orders where the review window (default: 72 hours / 3 days) has elapsed
     * with no active revision requests or disputes.
     */
    public static function process_auto_completions() {
        global $wpdb;
        $now = current_time('timestamp');

        // Find delivered orders past their auto-complete threshold
        $query = "
            SELECT post_id FROM {$wpdb->postmeta} 
            WHERE meta_key = '_nymia_auto_complete_timestamp' 
            AND meta_value <= %d
        ";
        $order_ids = $wpdb->get_col($wpdb->prepare($query, $now));

        if (!empty($order_ids)) {
            foreach ($order_ids as $order_id) {
                $status = self::get_order_status($order_id);
                $is_disputed = (bool) get_post_meta($order_id, '_nymia_dispute_active', true);

                // Strictly check that order is delivered and has NO active dispute or revisions in-flight
                if (($status === self::STATUS_DELIVERED || $status === 'delivered') && !$is_disputed) {
                    self::transition_to_completed($order_id, 'auto_completed');
                    delete_post_meta($order_id, '_nymia_auto_complete_timestamp');

                    // Audit auto-approval
                    Nymia_Marketplace_Audit::log(
                        0,
                        'auto_approval_escrow_released',
                        'order',
                        $order_id,
                        array('reason' => '72h_review_window_elapsed_no_disputes'),
                        'delivered',
                        'completed',
                        'system'
                    );
                }
            }
        }
    }

    /**
     * Compute real-time delivery countdown clock stats for frontend rendering.
     *
     * @param int $order_id
     * @return array
     */
    public static function get_countdown_stats($order_id) {
        $status = self::get_order_status($order_id);
        $deadline = (int) get_post_meta($order_id, '_nymia_deadline_timestamp', true);
        $started = (int) get_post_meta($order_id, '_nymia_countdown_started_at', true);
        $now = current_time('timestamp');

        $is_running = ($status === self::STATUS_IN_PROGRESS || $status === 'in-progress' || $status === self::STATUS_REVISION || $status === 'revision');
        $is_paused  = ($status === self::STATUS_IN_QUEUE || $status === 'in-queue');
        $remaining_seconds = max(0, $deadline - $now);
        $is_overdue = ($now > $deadline && $deadline > 0 && $is_running);

        $days    = floor($remaining_seconds / DAY_IN_SECONDS);
        $hours   = floor(($remaining_seconds % DAY_IN_SECONDS) / HOUR_IN_SECONDS);
        $minutes = floor(($remaining_seconds % HOUR_IN_SECONDS) / MINUTE_IN_SECONDS);
        $seconds = $remaining_seconds % 60;

        $total_duration = max(1, $deadline - $started);
        $elapsed_seconds = max(0, $now - $started);
        $percent_elapsed = min(100, round(($elapsed_seconds / $total_duration) * 100));

        return array(
            'status'            => $status,
            'is_running'        => $is_running,
            'is_paused'         => $is_paused,
            'is_overdue'        => $is_overdue,
            'remaining_seconds' => $remaining_seconds,
            'days'              => (int) $days,
            'hours'             => (int) $hours,
            'minutes'           => (int) $minutes,
            'seconds'           => (int) $seconds,
            'percent_elapsed'   => $percent_elapsed,
            'deadline_iso'      => $deadline ? gmdate('c', $deadline) : '',
        );
    }

    /**
     * Helper to set order status across WooCommerce or internal meta.
     */
    public static function set_order_status($order_id, $new_status, $note = '') {
        $clean_status = str_replace('wc-', '', $new_status);

        if (function_exists('wc_get_order')) {
            $order = wc_get_order($order_id);
            if ($order && is_a($order, 'WC_Order')) {
                $order->update_status($clean_status, $note);
                update_post_meta($order_id, '_nymia_order_status', $clean_status);
                return;
            }
        }

        // Standalone fallback
        update_post_meta($order_id, '_nymia_order_status', $clean_status);
        wp_update_post(array(
            'ID'          => $order_id,
            'post_status' => 'wc-' . $clean_status,
        ));
    }

    /**
     * Helper to retrieve order status cleanly.
     */
    public static function get_order_status($order_id) {
        if (function_exists('wc_get_order')) {
            $order = wc_get_order($order_id);
            if ($order && is_a($order, 'WC_Order')) {
                return 'wc-' . $order->get_status();
            }
        }

        $meta_status = get_post_meta($order_id, '_nymia_order_status', true);
        if ($meta_status) {
            return strpos($meta_status, 'wc-') === 0 ? $meta_status : 'wc-' . $meta_status;
        }

        $post = get_post($order_id);
        return $post ? $post->post_status : 'wc-in-queue';
    }

    /**
     * AJAX: Client submits requirement brief.
     */
    public static function ajax_submit_brief() {
        check_ajax_referer('nymia_marketplace_action', 'nonce');
        $order_id = isset($_POST['order_id']) ? absint($_POST['order_id']) : 0;
        $brief = isset($_POST['brief']) ? wp_kses_post($_POST['brief']) : '';
        $assets = isset($_POST['asset_links']) ? sanitize_textarea_field($_POST['asset_links']) : '';

        if (!$order_id || empty($brief)) {
            wp_send_json_error(array('message' => __('Please complete all required fields in the brief.', 'nymia')));
        }

        $res = self::transition_to_in_progress($order_id, array('brief' => $brief, 'assets' => $assets));
        if (is_wp_error($res)) {
            wp_send_json_error(array('message' => $res->get_error_message()));
        }

        wp_send_json_success(array('message' => __('Requirements submitted! Delivery countdown has started.', 'nymia')));
    }

    /**
     * AJAX: Team submits delivery.
     */
    public static function ajax_submit_delivery() {
        check_ajax_referer('nymia_marketplace_action', 'nonce');
        $order_id = isset($_POST['order_id']) ? absint($_POST['order_id']) : 0;
        $notes = isset($_POST['delivery_notes']) ? wp_kses_post($_POST['delivery_notes']) : '';
        $files = isset($_POST['delivery_files']) ? sanitize_textarea_field($_POST['delivery_files']) : '';

        if (!$order_id || empty($notes)) {
            wp_send_json_error(array('message' => __('Delivery notes are required.', 'nymia')));
        }

        $res = self::transition_to_delivered($order_id, array('notes' => $notes, 'files' => $files));
        if (is_wp_error($res)) {
            wp_send_json_error(array('message' => $res->get_error_message()));
        }

        wp_send_json_success(array('message' => __('Deliverables submitted! 3-day review window started.', 'nymia')));
    }

    /**
     * AJAX: Client requests revision.
     */
    public static function ajax_request_revision() {
        check_ajax_referer('nymia_marketplace_action', 'nonce');
        $order_id = isset($_POST['order_id']) ? absint($_POST['order_id']) : 0;
        $notes = isset($_POST['revision_notes']) ? sanitize_textarea_field($_POST['revision_notes']) : '';

        if (!$order_id || empty($notes)) {
            wp_send_json_error(array('message' => __('Please describe the requested changes.', 'nymia')));
        }

        $res = self::transition_to_revision($order_id, $notes);
        if (is_wp_error($res)) {
            wp_send_json_error(array(
                'message'   => $res->get_error_message(),
                'code'      => $res->get_error_code(),
                'exhausted' => ($res->get_error_code() === 'revisions_exhausted'),
            ));
        }

        wp_send_json_success(array('message' => __('Revision requested successfully.', 'nymia')));
    }

    /**
     * AJAX: Client approves delivery & completes order.
     */
    public static function ajax_approve_delivery() {
        check_ajax_referer('nymia_marketplace_action', 'nonce');
        $order_id = isset($_POST['order_id']) ? absint($_POST['order_id']) : 0;

        if (!$order_id) {
            wp_send_json_error(array('message' => __('Invalid order identifier.', 'nymia')));
        }

        self::transition_to_completed($order_id, 'manual_approval');
        wp_send_json_success(array('message' => __('Order approved! Thank you for working with us.', 'nymia')));
    }
}
