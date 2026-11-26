<?php
/**
 * Marketplace Escrow & Sequential Milestone Engine
 *
 * Implements:
 * - Upfront escrow hold for single-tier gigs
 * - Sequential Milestone-based funding & release for complex deliverables
 * - Milestone states: pending -> funded -> submitted -> released / disputed
 * - Sequential release enforcement (Milestone N must be released before N+1 can be submitted)
 *
 * @package Nymia_Marketplace
 */

if (!defined('ABSPATH')) {
    exit;
}

class Nymia_Marketplace_Escrow {

    const STATUS_PENDING   = 'pending';
    const STATUS_FUNDED    = 'funded';
    const STATUS_SUBMITTED = 'submitted';
    const STATUS_RELEASED  = 'released';
    const STATUS_DISPUTED  = 'disputed';

    /**
     * Boot escrow hooks.
     */
    public static function init() {
        add_action('wp_ajax_nymia_fund_milestone', array(__CLASS__, 'ajax_fund_milestone'));
        add_action('wp_ajax_nymia_submit_milestone', array(__CLASS__, 'ajax_submit_milestone'));
        add_action('wp_ajax_nymia_release_milestone', array(__CLASS__, 'ajax_release_milestone'));
        add_action('wp_ajax_nymia_get_order_milestones', array(__CLASS__, 'ajax_get_milestones'));
    }

    /**
     * Generate sequential milestone records for an order.
     *
     * @param int   $order_id
     * @param array $milestones Array of items: array('title', 'summary', 'amount')
     * @return bool
     */
    public static function create_order_milestones($order_id, $milestones) {
        global $wpdb;
        $table_escrow = $wpdb->prefix . 'marketplace_escrow_milestones';
        $order_id = absint($order_id);

        if (empty($milestones) || !is_array($milestones)) {
            // Default single upfront escrow milestone
            $total = (float) get_post_meta($order_id, '_order_total', true);
            $milestones = array(
                array(
                    'title'     => __('Full Project Deliverable', 'nymia'),
                    'summary'   => __('Complete scope deliverables as agreed upon in the project specifications.', 'nymia'),
                    'amount'    => $total,
                )
            );
        }

        $seq = 1;
        foreach ($milestones as $m) {
            $title = sanitize_text_field($m['title'] ?? sprintf(__('Milestone #%d', 'nymia'), $seq));
            $summary = sanitize_textarea_field($m['summary'] ?? '');
            $amount = round((float) ($m['amount'] ?? 0), 2);

            $wpdb->insert(
                $table_escrow,
                array(
                    'wc_order_id'         => $order_id,
                    'sequence_num'        => $seq,
                    'title'               => $title,
                    'deliverable_summary' => $summary,
                    'amount'              => $amount,
                    'status'              => ($seq === 1) ? self::STATUS_FUNDED : self::STATUS_PENDING,
                    'funded_at'           => ($seq === 1) ? current_time('mysql') : null,
                    'created_at'          => current_time('mysql'),
                ),
                array('%d', '%d', '%s', '%s', '%f', '%s', '%s', '%s')
            );
            $seq++;
        }

        // Store flag on order
        update_post_meta($order_id, '_nymia_has_milestones', 1);
        update_post_meta($order_id, '_nymia_milestones_count', $seq - 1);

        return true;
    }

    /**
     * Fund a specific milestone (Escrow Hold).
     *
     * @param int $milestone_id
     * @param int $client_id
     * @return bool|WP_Error
     */
    public static function fund_milestone($milestone_id, $client_id) {
        global $wpdb;
        $table_escrow = $wpdb->prefix . 'marketplace_escrow_milestones';

        $m = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$table_escrow} WHERE id = %d", absint($milestone_id)), ARRAY_A);
        if (!$m) {
            return new WP_Error('milestone_not_found', __('Milestone not found.', 'nymia'));
        }

        if ($m['status'] !== self::STATUS_PENDING) {
            return new WP_Error('invalid_status', __('Milestone is already funded or completed.', 'nymia'));
        }

        $wpdb->update(
            $table_escrow,
            array(
                'status'    => self::STATUS_FUNDED,
                'funded_at' => current_time('mysql'),
            ),
            array('id' => $milestone_id),
            array('%s', '%s'),
            array('%d')
        );

        Nymia_Marketplace_Audit::log(
            $client_id,
            'escrow_milestone_funded',
            'escrow_milestone',
            $milestone_id,
            array('order_id' => $m['wc_order_id'], 'amount' => $m['amount'], 'title' => $m['title'])
        );

        return true;
    }

    /**
     * Team/Seller submits a milestone deliverable for review.
     * Enforces sequential progression: prior milestone must be released.
     *
     * @param int    $milestone_id
     * @param int    $seller_id
     * @param string $notes
     * @return bool|WP_Error
     */
    public static function submit_milestone_deliverable($milestone_id, $seller_id, $notes = '') {
        global $wpdb;
        $table_escrow = $wpdb->prefix . 'marketplace_escrow_milestones';

        $m = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$table_escrow} WHERE id = %d", absint($milestone_id)), ARRAY_A);
        if (!$m) {
            return new WP_Error('milestone_not_found', __('Milestone not found.', 'nymia'));
        }

        if ($m['status'] !== self::STATUS_FUNDED) {
            return new WP_Error('milestone_not_funded', __('Milestone must be funded before submission.', 'nymia'));
        }

        // Sequential Check: Verify prior sequence milestone is released
        if ($m['sequence_num'] > 1) {
            $prior_seq = $m['sequence_num'] - 1;
            $prior_status = $wpdb->get_var($wpdb->prepare("
                SELECT status FROM {$table_escrow} 
                WHERE wc_order_id = %d AND sequence_num = %d
            ", $m['wc_order_id'], $prior_seq));

            if ($prior_status !== self::STATUS_RELEASED) {
                return new WP_Error('sequential_order_violation', sprintf(__('Milestone #%d must be approved and released before Milestone #%d can be submitted.', 'nymia'), $prior_seq, $m['sequence_num']));
            }
        }

        $wpdb->update(
            $table_escrow,
            array(
                'status'       => self::STATUS_SUBMITTED,
                'submitted_at' => current_time('mysql'),
            ),
            array('id' => $milestone_id),
            array('%s', '%s'),
            array('%d')
        );

        Nymia_Marketplace_Audit::log(
            $seller_id,
            'escrow_milestone_submitted',
            'escrow_milestone',
            $milestone_id,
            array('order_id' => $m['wc_order_id'], 'sequence' => $m['sequence_num'])
        );

        return true;
    }

    /**
     * Client approves and releases milestone funds from escrow hold.
     *
     * @param int $milestone_id
     * @param int $client_id
     * @return bool|WP_Error
     */
    public static function release_milestone($milestone_id, $client_id) {
        global $wpdb;
        $table_escrow = $wpdb->prefix . 'marketplace_escrow_milestones';

        $m = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$table_escrow} WHERE id = %d", absint($milestone_id)), ARRAY_A);
        if (!$m) {
            return new WP_Error('milestone_not_found', __('Milestone not found.', 'nymia'));
        }

        if ($m['status'] !== self::STATUS_SUBMITTED && $m['status'] !== self::STATUS_FUNDED) {
            return new WP_Error('invalid_release_state', __('Milestone cannot be released in current state.', 'nymia'));
        }

        $wpdb->update(
            $table_escrow,
            array(
                'status'      => self::STATUS_RELEASED,
                'released_at' => current_time('mysql'),
            ),
            array('id' => $milestone_id),
            array('%s', '%s'),
            array('%d')
        );

        // Check if all milestones for this order are released -> complete order!
        $unreleased = (int) $wpdb->get_var($wpdb->prepare("
            SELECT COUNT(id) FROM {$table_escrow} 
            WHERE wc_order_id = %d AND status != %s
        ", $m['wc_order_id'], self::STATUS_RELEASED));

        if ($unreleased === 0) {
            Nymia_Marketplace_Order_Lifecycle::transition_to_completed($m['wc_order_id'], 'all_milestones_released');
        }

        Nymia_Marketplace_Audit::log(
            $client_id,
            'escrow_funds_released',
            'escrow_milestone',
            $milestone_id,
            array(
                'order_id' => $m['wc_order_id'],
                'amount'   => $m['amount'],
                'all_done' => ($unreleased === 0),
            )
        );

        return true;
    }

    /**
     * Retrieve all milestones and escrow status for an order.
     *
     * @param int $order_id
     * @return array
     */
    public static function get_order_milestones($order_id) {
        global $wpdb;
        $table_escrow = $wpdb->prefix . 'marketplace_escrow_milestones';

        $rows = $wpdb->get_results($wpdb->prepare("
            SELECT * FROM {$table_escrow} 
            WHERE wc_order_id = %d 
            ORDER BY sequence_num ASC
        ", absint($order_id)), ARRAY_A);

        $total_escrow = 0.0;
        $released_escrow = 0.0;

        if (!empty($rows)) {
            foreach ($rows as $r) {
                $amt = (float) $r['amount'];
                $total_escrow += $amt;
                if ($r['status'] === self::STATUS_RELEASED) {
                    $released_escrow += $amt;
                }
            }
        }

        return array(
            'order_id'        => absint($order_id),
            'milestones'      => $rows ?: array(),
            'total_escrow'    => $total_escrow,
            'released_escrow' => $released_escrow,
            'held_escrow'     => max(0.0, $total_escrow - $released_escrow),
            'percent_released'=> $total_escrow > 0 ? round(($released_escrow / $total_escrow) * 100) : 0,
        );
    }

    /**
     * AJAX: Client funds next milestone.
     */
    public static function ajax_fund_milestone() {
        check_ajax_referer('nymia_marketplace_action', 'nonce');
        $milestone_id = absint($_POST['milestone_id'] ?? 0);
        $client_id = get_current_user_id();

        $res = self::fund_milestone($milestone_id, $client_id);
        if (is_wp_error($res)) {
            wp_send_json_error(array('message' => $res->get_error_message()));
        }

        wp_send_json_success(array('message' => __('Milestone funded in escrow successfully.', 'nymia')));
    }

    /**
     * AJAX: Seller submits milestone deliverable.
     */
    public static function ajax_submit_milestone() {
        check_ajax_referer('nymia_marketplace_action', 'nonce');
        $milestone_id = absint($_POST['milestone_id'] ?? 0);
        $notes = sanitize_textarea_field($_POST['notes'] ?? '');
        $seller_id = get_current_user_id();

        $res = self::submit_milestone_deliverable($milestone_id, $seller_id, $notes);
        if (is_wp_error($res)) {
            wp_send_json_error(array('message' => $res->get_error_message()));
        }

        wp_send_json_success(array('message' => __('Milestone deliverables submitted for client approval.', 'nymia')));
    }

    /**
     * AJAX: Client releases milestone funds.
     */
    public static function ajax_release_milestone() {
        check_ajax_referer('nymia_marketplace_action', 'nonce');
        $milestone_id = absint($_POST['milestone_id'] ?? 0);
        $client_id = get_current_user_id();

        $res = self::release_milestone($milestone_id, $client_id);
        if (is_wp_error($res)) {
            wp_send_json_error(array('message' => $res->get_error_message()));
        }

        wp_send_json_success(array('message' => __('Escrow funds released for milestone.', 'nymia')));
    }

    /**
     * Release all held Escrow funds for an order upon manual or auto completion.
     * Transitions all pending/funded/submitted milestones to 'released'.
     *
     * @param int $order_id
     * @return bool
     */
    public static function release_order_escrow($order_id) {
        global $wpdb;
        $table_escrow = $wpdb->prefix . 'marketplace_escrow_milestones';
        $order_id = absint($order_id);

        $now = current_time('mysql');
        $updated = $wpdb->query($wpdb->prepare("
            UPDATE {$table_escrow}
            SET status = %s, released_at = %s
            WHERE wc_order_id = %d AND status != %s
        ", self::STATUS_RELEASED, $now, $order_id, self::STATUS_RELEASED));

        if ($updated !== false) {
            $total = (float) get_post_meta($order_id, '_order_total', true);
            Nymia_Marketplace_Audit::log(
                get_current_user_id() ?: 0,
                'order_escrow_released',
                'order',
                $order_id,
                array(
                    'order_id'       => $order_id,
                    'milestones_num' => $updated,
                    'total_amount'   => $total,
                ),
                'held',
                'released',
                'system'
            );
            return true;
        }

        return false;
    }

    /**
     * Handle partial or full escrow refund for an order.
     *
     * @param int   $order_id
     * @param float $refund_amount
     * @return bool
     */
    public static function handle_order_refund($order_id, $refund_amount) {
        global $wpdb;
        $table_escrow = $wpdb->prefix . 'marketplace_escrow_milestones';
        $order_id = absint($order_id);
        $refund_amount = round(max(0.0, (float) $refund_amount), 2);

        $milestones = $wpdb->get_results($wpdb->prepare("
            SELECT * FROM {$table_escrow} 
            WHERE wc_order_id = %d 
            ORDER BY sequence_num DESC
        ", $order_id), ARRAY_A);

        if (empty($milestones)) {
            return false;
        }

        $remaining_to_deduct = $refund_amount;
        foreach ($milestones as $m) {
            if ($remaining_to_deduct <= 0) break;
            $amt = (float) $m['amount'];
            if ($m['status'] === self::STATUS_RELEASED) {
                // Already released, can't alter milestone record directly
                continue;
            }

            if ($remaining_to_deduct >= $amt) {
                // Void this milestone
                $wpdb->update(
                    $table_escrow,
                    array('status' => 'refunded', 'amount' => 0.00),
                    array('id' => $m['id']),
                    array('%s', '%f'),
                    array('%d')
                );
                $remaining_to_deduct -= $amt;
            } else {
                // Partial deduct from milestone
                $new_amt = round($amt - $remaining_to_deduct, 2);
                $wpdb->update(
                    $table_escrow,
                    array('amount' => $new_amt),
                    array('id' => $m['id']),
                    array('%f'),
                    array('%d')
                );
                $remaining_to_deduct = 0;
            }
        }

        Nymia_Marketplace_Audit::log(
            get_current_user_id() ?: 0,
            'escrow_refund_applied',
            'order',
            $order_id,
            array('order_id' => $order_id, 'refund_amount' => $refund_amount),
            'held',
            'refunded',
            'super_admin'
        );

        return true;
    }

    /**
     * AJAX: Get order milestone summary.
     */
    public static function ajax_get_milestones() {
        check_ajax_referer('nymia_marketplace_action', 'nonce');
        $order_id = absint($_GET['order_id'] ?? 0);
        $summary = self::get_order_milestones($order_id);
        wp_send_json_success(array('escrow' => $summary));
    }
}
