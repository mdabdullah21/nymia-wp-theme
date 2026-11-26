<?php
/**
 * Marketplace Resolution Center & Dispute Arbitration Engine
 *
 * Implements:
 * - On-platform dispute escalation linked to Order ID + Evidence
 * - Automatic escrow freezing & timer halting on dispute filing
 * - Super Admin resolution workflows: Full Refund, Partial Compromise, Dispute Dismissal
 * - Anti-extortion review shielding (hides retaliatory feedback pending investigation)
 *
 * @package Nymia_Marketplace
 */

if (!defined('ABSPATH')) {
    exit;
}

class Nymia_Marketplace_Disputes {

    const STATUS_OPEN               = 'open';
    const STATUS_UNDER_REVIEW       = 'under_review';
    const STATUS_RESOLVED_REFUND    = 'resolved_refund';
    const STATUS_RESOLVED_PARTIAL   = 'resolved_partial';
    const STATUS_RESOLVED_DISMISSED = 'resolved_dismissed';

    /**
     * Boot dispute hooks.
     */
    public static function init() {
        add_action('wp_ajax_nymia_open_dispute', array(__CLASS__, 'ajax_open_dispute'));
        add_action('wp_ajax_nymia_admin_resolve_dispute', array(__CLASS__, 'ajax_admin_resolve_dispute'));
        add_action('wp_ajax_nymia_flag_review_extortion', array(__CLASS__, 'ajax_flag_review_extortion'));
    }

    /**
     * File an official dispute in the Resolution Center.
     * Freezes auto-completion and marks order disputed.
     *
     * @param int    $order_id
     * @param int    $initiator_id
     * @param string $category
     * @param string $explanation
     * @param array  $evidence_files
     * @return int|WP_Error Dispute ID
     */
    public static function open_dispute($order_id, $initiator_id, $category, $explanation, $evidence_files = array()) {
        global $wpdb;
        $table_disputes = $wpdb->prefix . 'marketplace_disputes';
        $order_id = absint($order_id);

        $client_id = (int) get_post_meta($order_id, '_nymia_client_id', true);
        $rep_id    = (int) get_post_meta($order_id, '_nymia_rep_id', true);

        if (!$client_id || !$rep_id) {
            return new WP_Error('invalid_order', __('Order participants not found.', 'nymia'));
        }

        $respondent_id = ($initiator_id === $client_id) ? $rep_id : $client_id;
        $clean_category = sanitize_text_field($category);
        $clean_explanation = wp_kses_post($explanation);
        $evidence_json = !empty($evidence_files) ? wp_json_encode($evidence_files) : null;

        // Check for existing open dispute
        $existing = $wpdb->get_var($wpdb->prepare("
            SELECT id FROM {$table_disputes} 
            WHERE wc_order_id = %d AND dispute_status IN ('open', 'under_review')
        ", $order_id));

        if ($existing) {
            return new WP_Error('dispute_already_open', __('An active dispute is already open for this order.', 'nymia'));
        }

        $inserted = $wpdb->insert(
            $table_disputes,
            array(
                'wc_order_id'      => $order_id,
                'initiator_id'     => absint($initiator_id),
                'respondent_id'    => $respondent_id,
                'reason_category'  => $clean_category,
                'explanation'      => $clean_explanation,
                'evidence_json'    => $evidence_json,
                'dispute_status'   => self::STATUS_OPEN,
                'created_at'       => current_time('mysql'),
            ),
            array('%d', '%d', '%d', '%s', '%s', '%s', '%s', '%s')
        );

        if ($inserted) {
            $dispute_id = $wpdb->insert_id;

            // Freeze order timers and update order status to Disputed
            delete_post_meta($order_id, '_nymia_auto_complete_timestamp'); // halt review window
            update_post_meta($order_id, '_nymia_dispute_active', 1);
            update_post_meta($order_id, '_nymia_active_dispute_id', $dispute_id);
            update_post_meta($order_id, '_nymia_order_status', 'disputed');

            // Freeze escrow milestones
            $table_escrow = $wpdb->prefix . 'marketplace_escrow_milestones';
            $wpdb->update(
                $table_escrow,
                array('status' => Nymia_Marketplace_Escrow::STATUS_DISPUTED),
                array('wc_order_id' => $order_id, 'status' => Nymia_Marketplace_Escrow::STATUS_SUBMITTED)
            );

            // Audit log
            Nymia_Marketplace_Audit::log(
                $initiator_id,
                'order_dispute_opened',
                'dispute',
                $dispute_id,
                array(
                    'order_id' => $order_id,
                    'category' => $clean_category,
                )
            );

            return $dispute_id;
        }

        return new WP_Error('db_insert_failed', __('Failed to create dispute case.', 'nymia'));
    }

    /**
     * Super Admin resolves an open dispute.
     *
     * @param int    $dispute_id
     * @param int    $admin_id
     * @param string $resolution_type ('refund_client', 'partial_compromise', 'dismiss_release_seller')
     * @param float  $refund_amount
     * @param string $admin_notes
     * @return bool|WP_Error
     */
    public static function resolve_dispute($dispute_id, $admin_id, $resolution_type, $refund_amount = 0.00, $admin_notes = '') {
        global $wpdb;
        $table_disputes = $wpdb->prefix . 'marketplace_disputes';
        $table_escrow = $wpdb->prefix . 'marketplace_escrow_milestones';

        $dispute = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$table_disputes} WHERE id = %d", absint($dispute_id)), ARRAY_A);
        if (!$dispute) {
            return new WP_Error('dispute_not_found', __('Dispute case not found.', 'nymia'));
        }

        $order_id = absint($dispute['wc_order_id']);
        $order_total = (float) get_post_meta($order_id, '_order_total', true);
        $new_dispute_status = '';

        if ($resolution_type === 'refund_client') {
            // Full refund to client, cancel order
            $new_dispute_status = self::STATUS_RESOLVED_REFUND;
            $refund_amount = $order_total;
            Nymia_Marketplace_Order_Lifecycle::set_order_status($order_id, Nymia_Marketplace_Order_Lifecycle::STATUS_CANCELLED, __('Dispute resolved: Full refund granted to client.', 'nymia'));

            // Synchronize Commission ledger and Escrow for full refund
            if (class_exists('Nymia_Marketplace_Commission_Engine')) {
                Nymia_Marketplace_Commission_Engine::handle_order_refund($order_id, $refund_amount, $order_total);
            }
            if (class_exists('Nymia_Marketplace_Escrow')) {
                Nymia_Marketplace_Escrow::handle_order_refund($order_id, $refund_amount);
            }

        } elseif ($resolution_type === 'partial_compromise') {
            // Partial refund + partial release
            $new_dispute_status = self::STATUS_RESOLVED_PARTIAL;
            $refund_amount = max(0.00, min($order_total, (float) $refund_amount));
            $seller_share = $order_total - $refund_amount;

            // Synchronize Commission ledger and Escrow for partial refund
            if (class_exists('Nymia_Marketplace_Commission_Engine')) {
                Nymia_Marketplace_Commission_Engine::handle_order_refund($order_id, $refund_amount, $order_total);
            }
            if (class_exists('Nymia_Marketplace_Escrow')) {
                Nymia_Marketplace_Escrow::handle_order_refund($order_id, $refund_amount);
            }

            Nymia_Marketplace_Order_Lifecycle::transition_to_completed($order_id, 'dispute_partial_compromise');

        } elseif ($resolution_type === 'dismiss_release_seller') {
            // Dismiss dispute, release all held funds to seller
            $new_dispute_status = self::STATUS_RESOLVED_DISMISSED;
            $refund_amount = 0.00;
            Nymia_Marketplace_Order_Lifecycle::transition_to_completed($order_id, 'dispute_dismissed_released');
        }

        // Update dispute record
        $wpdb->update(
            $table_disputes,
            array(
                'dispute_status'   => $new_dispute_status,
                'resolution_notes' => sanitize_textarea_field($admin_notes),
                'refund_amount'    => $refund_amount,
                'resolved_by'      => absint($admin_id),
                'resolved_at'      => current_time('mysql'),
            ),
            array('id' => $dispute_id),
            array('%s', '%s', '%f', '%d', '%s'),
            array('%d')
        );

        delete_post_meta($order_id, '_nymia_dispute_active');

        // Audit log
        Nymia_Marketplace_Audit::log(
            $admin_id,
            'dispute_arbitrated',
            'dispute',
            $dispute_id,
            array(
                'order_id'   => $order_id,
                'resolution' => $resolution_type,
                'refund'     => $refund_amount,
            )
        );

        return true;
    }

    /**
     * Flag a review for extortion/retaliation:
     * Hides the review from public calculations pending admin inspection.
     *
     * @param int    $review_id
     * @param int    $reporter_id
     * @param string $evidence_notes
     * @return bool
     */
    public static function flag_review_extortion($review_id, $reporter_id, $evidence_notes = '') {
        global $wpdb;
        $table_reviews = $wpdb->prefix . 'marketplace_reviews';

        $updated = $wpdb->update(
            $table_reviews,
            array(
                'is_hidden'     => 1,
                'hidden_reason' => __('Under Admin Review: Review Extortion / Retaliation Flagged', 'nymia'),
            ),
            array('id' => absint($review_id)),
            array('%d', '%s'),
            array('%d')
        );

        if ($updated) {
            Nymia_Marketplace_Audit::log(
                $reporter_id,
                'review_extortion_flagged',
                'review',
                $review_id,
                array('evidence' => substr($evidence_notes, 0, 100))
            );
            return true;
        }

        return false;
    }

    /**
     * AJAX: Client or Rep files a dispute.
     */
    public static function ajax_open_dispute() {
        check_ajax_referer('nymia_marketplace_action', 'nonce');
        $order_id = absint($_POST['order_id'] ?? 0);
        $category = sanitize_text_field($_POST['category'] ?? '');
        $explanation = wp_kses_post($_POST['explanation'] ?? '');
        $evidence = !empty($_POST['evidence_files']) ? (array) $_POST['evidence_files'] : array();

        if (!$order_id || empty($category) || empty($explanation)) {
            wp_send_json_error(array('message' => __('Please provide all dispute details.', 'nymia')));
        }

        $res = self::open_dispute($order_id, get_current_user_id(), $category, $explanation, $evidence);
        if (is_wp_error($res)) {
            wp_send_json_error(array('message' => $res->get_error_message()));
        }

        wp_send_json_success(array(
            'message'    => __('Dispute filed. Escrow funds frozen and escalated to Resolution Center.', 'nymia'),
            'dispute_id' => $res,
        ));
    }

    /**
     * AJAX: Super Admin arbitrates a dispute.
     */
    public static function ajax_admin_resolve_dispute() {
        check_ajax_referer('nymia_marketplace_action', 'nonce');
        if (!current_user_can('marketplace_disputes') && !current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('Unauthorized permission.', 'nymia')));
        }

        $dispute_id = absint($_POST['dispute_id'] ?? 0);
        $resolution = sanitize_key($_POST['resolution_type'] ?? '');
        $refund     = floatval($_POST['refund_amount'] ?? 0);
        $notes      = sanitize_textarea_field($_POST['notes'] ?? '');

        $res = self::resolve_dispute($dispute_id, get_current_user_id(), $resolution, $refund, $notes);
        if (is_wp_error($res)) {
            wp_send_json_error(array('message' => $res->get_error_message()));
        }

        wp_send_json_success(array('message' => __('Dispute resolved and funds processed according to arbitration.', 'nymia')));
    }

    /**
     * AJAX: Flag review extortion.
     */
    public static function ajax_flag_review_extortion() {
        check_ajax_referer('nymia_marketplace_action', 'nonce');
        $review_id = absint($_POST['review_id'] ?? 0);
        $notes     = sanitize_textarea_field($_POST['evidence_notes'] ?? '');

        $res = self::flag_review_extortion($review_id, get_current_user_id(), $notes);
        if ($res) {
            wp_send_json_success(array('message' => __('Review hidden and queued for administrative inspection.', 'nymia')));
        }

        wp_send_json_error(array('message' => __('Failed to flag review.', 'nymia')));
    }
}
