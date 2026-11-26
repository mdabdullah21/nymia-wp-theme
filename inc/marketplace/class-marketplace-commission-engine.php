<?php
/**
 * Marketplace Dynamic Commission & Wallet Ledger Engine
 *
 * Manages Country Sales Rep commission rates, calculates order shares,
 * and maintains auditable 3-state financial wallets:
 * 1. Pending  (Order active / in-progress / in clearance window)
 * 2. Cleared  (Order completed + 14-day escrow window elapsed)
 * 3. Paid     (Disbursed to sales rep via payout approval)
 *
 * @package Nymia_Marketplace
 */

if (!defined('ABSPATH')) {
    exit;
}

class Nymia_Marketplace_Commission_Engine {

    const STATUS_PENDING = 'pending';
    const STATUS_CLEARED = 'cleared';
    const STATUS_PAID    = 'paid';

    /**
     * Boot commission engine hooks.
     */
    public static function init() {
        // Cron to clear eligible pending funds
        add_action('nymia_marketplace_daily_cron', array(__CLASS__, 'process_cleared_funds'));
        if (!wp_next_scheduled('nymia_marketplace_daily_cron')) {
            wp_schedule_event(time(), 'daily', 'nymia_marketplace_daily_cron');
        }

        // AJAX handlers
        add_action('wp_ajax_nymia_admin_update_rep_commission', array(__CLASS__, 'ajax_update_commission_rate'));
        add_action('wp_ajax_nymia_admin_approve_rep_payout', array(__CLASS__, 'ajax_approve_payout'));
    }

    /**
     * Get effective commission percentage for a specific sales rep.
     *
     * @param int $rep_id
     * @return float
     */
    public static function get_rep_commission_rate($rep_id) {
        $rate = get_user_meta($rep_id, '_nymia_rep_commission_pct', true);
        if ($rate !== '' && is_numeric($rate)) {
            return (float) $rate;
        }

        // Fallback to global setting or 15% default
        return (float) Nymia_Marketplace_Settings::get('default_rep_commission_pct', 15.0);
    }

    /**
     * Set a sales rep's custom commission rate (Super Admin only).
     *
     * @param int   $rep_id
     * @param float $rate
     * @return bool
     */
    public static function set_rep_commission_rate($rep_id, $rate) {
        $clean_rate = max(0.0, min(100.0, (float) $rate));
        $old_rate = self::get_rep_commission_rate($rep_id);

        update_user_meta($rep_id, '_nymia_rep_commission_pct', $clean_rate);

        // Audit Log
        Nymia_Marketplace_Audit::log(
            get_current_user_id(),
            'rep_commission_rate_updated',
            'user',
            $rep_id,
            array('old_rate' => $old_rate, 'new_rate' => $clean_rate)
        );

        return true;
    }

    /**
     * Calculate and record commission ledger entry when an order is created.
     * Initial wallet status is always 'pending'.
     *
     * @param int   $order_id
     * @param int   $rep_id
     * @param float $order_total
     * @return int|false Ledger ID
     */
    public static function record_order_commission($order_id, $rep_id, $order_total) {
        global $wpdb;
        $table_wallets = $wpdb->prefix . 'marketplace_rep_wallets';

        $rate = self::get_rep_commission_rate($rep_id);
        $order_total = (float) $order_total;
        $commission_amount = round(($order_total * ($rate / 100.0)), 2);

        $inserted = $wpdb->insert(
            $table_wallets,
            array(
                'rep_id'                => absint($rep_id),
                'wc_order_id'           => absint($order_id),
                'order_total'           => $order_total,
                'commission_percentage' => $rate,
                'commission_amount'     => $commission_amount,
                'payout_status'         => self::STATUS_PENDING,
                'created_at'            => current_time('mysql'),
                'updated_at'            => current_time('mysql'),
            ),
            array('%d', '%d', '%f', '%f', '%f', '%s', '%s', '%s')
        );

        if ($inserted) {
            $ledger_id = $wpdb->insert_id;
            update_post_meta($order_id, '_nymia_rep_commission_amount', $commission_amount);
            update_post_meta($order_id, '_nymia_rep_commission_rate', $rate);
            update_post_meta($order_id, '_nymia_rep_wallet_ledger_id', $ledger_id);

            // Audit log
            Nymia_Marketplace_Audit::log(
                $rep_id,
                'commission_ledger_created',
                'rep_wallet',
                $ledger_id,
                array(
                    'order_id'          => $order_id,
                    'order_total'       => $order_total,
                    'commission_rate'   => $rate,
                    'commission_amount' => $commission_amount,
                )
            );

            return $ledger_id;
        }

        return false;
    }

    /**
     * Called when order is completed: sets the clearance timestamp for the commission.
     *
     * @param int $order_id
     * @param int $clearance_timestamp
     */
    public static function handle_order_completed($order_id, $clearance_timestamp) {
        global $wpdb;
        $table_wallets = $wpdb->prefix . 'marketplace_rep_wallets';

        $cleared_datetime = gmdate('Y-m-d H:i:s', $clearance_timestamp);
        $wpdb->update(
            $table_wallets,
            array(
                'cleared_at' => $cleared_datetime,
                'updated_at' => current_time('mysql'),
            ),
            array('wc_order_id' => absint($order_id)),
            array('%s', '%s'),
            array('%d')
        );
    }

    /**
     * Clear an order's sales rep commission immediately upon completion or auto-approval.
     * Moves wallet ledger payout_status from 'pending' to 'cleared'.
     *
     * @param int $order_id
     * @return bool
     */
    public static function clear_order_commission($order_id) {
        global $wpdb;
        $table_wallets = $wpdb->prefix . 'marketplace_rep_wallets';
        $order_id = absint($order_id);

        $ledger = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$table_wallets} WHERE wc_order_id = %d", $order_id), ARRAY_A);
        if (!$ledger) {
            return false;
        }

        $old_status = $ledger['payout_status'];
        if ($old_status === self::STATUS_PAID) {
            return true; // Already paid
        }

        $updated = $wpdb->update(
            $table_wallets,
            array(
                'payout_status' => self::STATUS_CLEARED,
                'cleared_at'    => current_time('mysql'),
                'updated_at'    => current_time('mysql'),
            ),
            array('id' => $ledger['id']),
            array('%s', '%s', '%s'),
            array('%d')
        );

        if ($updated !== false) {
            Nymia_Marketplace_Audit::log(
                get_current_user_id() ?: $ledger['rep_id'],
                'rep_commission_cleared',
                'rep_wallet',
                $ledger['id'],
                array(
                    'order_id'          => $order_id,
                    'rep_id'            => $ledger['rep_id'],
                    'old_status'        => $old_status,
                    'commission_amount' => $ledger['commission_amount'],
                ),
                $old_status,
                self::STATUS_CLEARED,
                'system'
            );
            return true;
        }

        return false;
    }

    /**
     * Handle partial or full refund synchronization for commission ledger.
     * Recalculates or voids the sales rep commission proportionally.
     *
     * @param int   $order_id
     * @param float $refund_amount
     * @param float $order_total
     * @return bool
     */
    public static function handle_order_refund($order_id, $refund_amount, $order_total = 0.0) {
        global $wpdb;
        $table_wallets = $wpdb->prefix . 'marketplace_rep_wallets';
        $order_id = absint($order_id);
        $refund_amount = round(max(0.0, (float) $refund_amount), 2);

        $ledger = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$table_wallets} WHERE wc_order_id = %d", $order_id), ARRAY_A);
        if (!$ledger) {
            return false;
        }

        if ($order_total <= 0.0) {
            $order_total = (float) $ledger['order_total'];
        }

        $rate = (float) $ledger['commission_percentage'];
        $old_comm = (float) $ledger['commission_amount'];
        $old_status = $ledger['payout_status'];

        if ($refund_amount >= $order_total) {
            // Full refund -> void commission
            $wpdb->update(
                $table_wallets,
                array(
                    'commission_amount' => 0.00,
                    'payout_status'     => 'voided',
                    'notes'             => sprintf(__('Full refund issued ($%0.2f). Commission voided.', 'nymia'), $refund_amount),
                    'updated_at'        => current_time('mysql'),
                ),
                array('id' => $ledger['id']),
                array('%f', '%s', '%s', '%s'),
                array('%d')
            );

            Nymia_Marketplace_Audit::log(
                get_current_user_id() ?: 0,
                'commission_voided_refund',
                'rep_wallet',
                $ledger['id'],
                array('order_id' => $order_id, 'refund_amount' => $refund_amount, 'previous_commission' => $old_comm),
                $old_status,
                'voided',
                'super_admin'
            );
            return true;
        }

        // Partial refund -> recalculate commission proportionally
        $net_order_total = max(0.0, $order_total - $refund_amount);
        $new_comm = round($net_order_total * ($rate / 100.0), 2);

        $wpdb->update(
            $table_wallets,
            array(
                'order_total'       => $net_order_total,
                'commission_amount' => $new_comm,
                'notes'             => sprintf(__('Partial refund of $%0.2f applied. Net order total: $%0.2f. Adjusted commission: $%0.2f.', 'nymia'), $refund_amount, $net_order_total, $new_comm),
                'updated_at'        => current_time('mysql'),
            ),
            array('id' => $ledger['id']),
            array('%f', '%f', '%s', '%s'),
            array('%d')
        );

        update_post_meta($order_id, '_nymia_rep_commission_amount', $new_comm);
        update_post_meta($order_id, '_order_total', $net_order_total);

        Nymia_Marketplace_Audit::log(
            get_current_user_id() ?: 0,
            'commission_adjusted_partial_refund',
            'rep_wallet',
            $ledger['id'],
            array(
                'order_id'           => $order_id,
                'refund_amount'      => $refund_amount,
                'old_commission'     => $old_comm,
                'new_commission'     => $new_comm,
                'net_order_total'    => $net_order_total,
            ),
            (string) $old_comm,
            (string) $new_comm,
            'super_admin'
        );

        return true;
    }

    /**
     * Cron Job: Transition pending funds to cleared when the escrow clearance window has elapsed.
     */
    public static function process_cleared_funds() {
        global $wpdb;
        $table_wallets = $wpdb->prefix . 'marketplace_rep_wallets';
        $now = current_time('mysql');

        // Update pending items whose clearance timestamp is in the past
        $wpdb->query($wpdb->prepare("
            UPDATE {$table_wallets}
            SET payout_status = %s, updated_at = %s
            WHERE payout_status = %s
            AND cleared_at IS NOT NULL
            AND cleared_at <= %s
        ", self::STATUS_CLEARED, $now, self::STATUS_PENDING, $now));
    }

    /**
     * Super Admin approves and marks commission as paid.
     *
     * @param int    $ledger_id
     * @param string $payout_method (PayPal, Payoneer, Wise, Wire)
     * @param string $payout_reference
     * @param string $notes
     * @return bool
     */
    public static function mark_as_paid($ledger_id, $payout_method = 'Bank Wire', $payout_reference = '', $notes = '') {
        global $wpdb;
        $table_wallets = $wpdb->prefix . 'marketplace_rep_wallets';

        $updated = $wpdb->update(
            $table_wallets,
            array(
                'payout_status'    => self::STATUS_PAID,
                'paid_at'          => current_time('mysql'),
                'payout_method'    => sanitize_text_field($payout_method),
                'payout_reference' => sanitize_text_field($payout_reference),
                'notes'            => sanitize_textarea_field($notes),
                'updated_at'       => current_time('mysql'),
            ),
            array('id' => absint($ledger_id)),
            array('%s', '%s', '%s', '%s', '%s', '%s'),
            array('%d')
        );

        if ($updated) {
            Nymia_Marketplace_Audit::log(
                get_current_user_id(),
                'rep_payout_disbursed',
                'rep_wallet',
                $ledger_id,
                array(
                    'method'    => $payout_method,
                    'reference' => $payout_reference,
                )
            );
            return true;
        }

        return false;
    }

    /**
     * Retrieve wallet totals for a specific sales rep.
     *
     * @param int $rep_id
     * @return array
     */
    public static function get_rep_wallet_balance($rep_id) {
        global $wpdb;
        $table_wallets = $wpdb->prefix . 'marketplace_rep_wallets';
        $clean_rep_id = absint($rep_id);

        $results = $wpdb->get_results($wpdb->prepare("
            SELECT payout_status, SUM(commission_amount) as total_amount, COUNT(id) as count
            FROM {$table_wallets}
            WHERE rep_id = %d
            GROUP BY payout_status
        ", $clean_rep_id), ARRAY_A);

        $balance = array(
            'pending'       => 0.00,
            'cleared'       => 0.00,
            'paid'          => 0.00,
            'pending_count' => 0,
            'cleared_count' => 0,
            'paid_count'    => 0,
            'lifetime'      => 0.00,
        );

        if (!empty($results)) {
            foreach ($results as $row) {
                $status = $row['payout_status'];
                $amount = (float) $row['total_amount'];
                $count  = (int) $row['count'];

                if (isset($balance[$status])) {
                    $balance[$status] = $amount;
                    $balance[$status . '_count'] = $count;
                }
                $balance['lifetime'] += $amount;
            }
        }

        $balance['commission_rate'] = self::get_rep_commission_rate($rep_id);
        return $balance;
    }

    /**
     * Retrieve recent ledger transactions for a sales rep.
     *
     * @param int $rep_id
     * @param int $limit
     * @return array
     */
    public static function get_rep_transactions($rep_id, $limit = 20) {
        global $wpdb;
        $table_wallets = $wpdb->prefix . 'marketplace_rep_wallets';

        return $wpdb->get_results($wpdb->prepare("
            SELECT * FROM {$table_wallets}
            WHERE rep_id = %d
            ORDER BY id DESC
            LIMIT %d
        ", absint($rep_id), absint($limit)), ARRAY_A);
    }

    /**
     * AJAX: Super Admin updates a sales rep's commission rate.
     */
    public static function ajax_update_commission_rate() {
        check_ajax_referer('nymia_marketplace_action', 'nonce');
        if (!current_user_can('marketplace_edit_comm_rate') && !current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('Unauthorized permission.', 'nymia')));
        }

        $rep_id = isset($_POST['rep_id']) ? absint($_POST['rep_id']) : 0;
        $rate   = isset($_POST['commission_rate']) ? (float) $_POST['commission_rate'] : 0.0;

        if (!$rep_id || $rate < 0.0 || $rate > 100.0) {
            wp_send_json_error(array('message' => __('Please provide a valid rep ID and percentage between 0 and 100.', 'nymia')));
        }

        self::set_rep_commission_rate($rep_id, $rate);
        wp_send_json_success(array('message' => sprintf(__('Commission rate updated to %.1f%% for Rep #%d', 'nymia'), $rate, $rep_id)));
    }

    /**
     * AJAX: Super Admin approves payout disbursement.
     */
    public static function ajax_approve_payout() {
        check_ajax_referer('nymia_marketplace_action', 'nonce');
        if (!current_user_can('marketplace_payout_approve') && !current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('Unauthorized permission.', 'nymia')));
        }

        $ledger_id = isset($_POST['ledger_id']) ? absint($_POST['ledger_id']) : 0;
        $method    = isset($_POST['payout_method']) ? sanitize_text_field($_POST['payout_method']) : 'Bank Transfer';
        $reference = isset($_POST['payout_reference']) ? sanitize_text_field($_POST['payout_reference']) : '';
        $notes     = isset($_POST['notes']) ? sanitize_textarea_field($_POST['notes']) : '';

        if (!$ledger_id) {
            wp_send_json_error(array('message' => __('Invalid ledger record.', 'nymia')));
        }

        $res = self::mark_as_paid($ledger_id, $method, $reference, $notes);
        if ($res) {
            wp_send_json_success(array('message' => __('Payout approved and marked as Paid.', 'nymia')));
        }

        wp_send_json_error(array('message' => __('Failed to update payout ledger.', 'nymia')));
    }
}
