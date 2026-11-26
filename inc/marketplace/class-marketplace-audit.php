<?php
/**
 * Marketplace Immutable Audit Log Manager
 *
 * Records an immutable audit trail for all critical administrative, financial,
 * role escalation, escrow release, and order modification events.
 *
 * @package Nymia_Marketplace
 */

if (!defined('ABSPATH')) {
    exit;
}

class Nymia_Marketplace_Audit {

    /**
     * Record an immutable audit log entry.
     *
     * @param int          $user_id     Actor user ID.
     * @param string       $action_key  Event identifier (e.g. 'commission_updated', 'escrow_released').
     * @param string       $target_type Entity type (e.g. 'order', 'user', 'rep_wallet', 'milestone', 'lead').
     * @param string|int   $target_id   Entity identifier.
     * @param array|string $details     Contextual payload or changes.
     * @param mixed        $old_value   Previous state or value.
     * @param mixed        $new_value   New state or value.
     * @param string|null  $role        User role override.
     * @param string|null  $ip          Optional client IP.
     * @return int|false Inserted log ID or false on failure.
     */
    public static function log($user_id, $action_key, $target_type, $target_id, $details = array(), $old_value = null, $new_value = null, $role = null, $ip = null) {
        global $wpdb;

        $table_audit = $wpdb->prefix . 'marketplace_audit_logs';
        $table_nymia_audit = $wpdb->prefix . 'nymia_audit_logs';

        if ($ip === null) {
            $ip = self::get_client_ip();
        }

        $user_role = $role ? sanitize_text_field($role) : '';
        if (empty($user_role) && $user_id > 0) {
            $user_obj = get_userdata($user_id);
            if ($user_obj && !empty($user_obj->roles)) {
                $user_role = implode(',', $user_obj->roles);
            }
        } elseif (empty($user_role)) {
            $user_role = 'system';
        }

        $details_json = is_array($details) || is_object($details)
            ? wp_json_encode($details)
            : sanitize_text_field((string) $details);

        $old_val_str = is_array($old_value) || is_object($old_value) ? wp_json_encode($old_value) : ($old_value !== null ? (string) $old_value : null);
        $new_val_str = is_array($new_value) || is_object($new_value) ? wp_json_encode($new_value) : ($new_value !== null ? (string) $new_value : null);

        $now = current_time('mysql');

        // Write to primary audit logs table
        $inserted = $wpdb->insert(
            $table_audit,
            array(
                'user_id'      => absint($user_id),
                'user_role'    => sanitize_text_field($user_role),
                'role'         => sanitize_text_field($user_role),
                'action_key'   => sanitize_key($action_key),
                'action_type'  => sanitize_key($action_key),
                'target_type'  => sanitize_key($target_type),
                'target_id'    => sanitize_text_field((string) $target_id),
                'old_value'    => $old_val_str,
                'new_value'    => $new_val_str,
                'details_json' => $details_json,
                'ip_address'   => sanitize_text_field($ip),
                'created_at'   => $now,
                'timestamp'    => $now,
            ),
            array('%d', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s')
        );

        // Also write to wp_nymia_audit_logs table if it exists
        if ($wpdb->get_var("SHOW TABLES LIKE '{$table_nymia_audit}'") === $table_nymia_audit) {
            $wpdb->insert(
                $table_nymia_audit,
                array(
                    'user_id'      => absint($user_id),
                    'role'         => sanitize_text_field($user_role),
                    'action_type'  => sanitize_key($action_key),
                    'target_type'  => sanitize_key($target_type),
                    'target_id'    => sanitize_text_field((string) $target_id),
                    'old_value'    => $old_val_str,
                    'new_value'    => $new_val_str,
                    'details_json' => $details_json,
                    'ip_address'   => sanitize_text_field($ip),
                    'timestamp'    => $now,
                ),
                array('%d', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s')
            );
        }

        return $inserted ? $wpdb->insert_id : false;
    }

    /**
     * Retrieve audit log entries with optional filters and pagination.
     *
     * @param int   $limit
     * @param int   $offset
     * @param array $filters (action_key, target_type, user_id)
     * @return array
     */
    public static function get_logs($limit = 50, $offset = 0, $filters = array()) {
        global $wpdb;

        $table_audit = $wpdb->prefix . 'marketplace_audit_logs';
        $where = array('1=1');
        $params = array();

        if (!empty($filters['action_key'])) {
            $where[] = '(action_key = %s OR action_type = %s)';
            $params[] = sanitize_key($filters['action_key']);
            $params[] = sanitize_key($filters['action_key']);
        } elseif (!empty($filters['action_type'])) {
            $where[] = '(action_key = %s OR action_type = %s)';
            $params[] = sanitize_key($filters['action_type']);
            $params[] = sanitize_key($filters['action_type']);
        }

        if (!empty($filters['role'])) {
            $where[] = '(role LIKE %s OR user_role LIKE %s)';
            $role_term = '%' . $wpdb->esc_like(sanitize_text_field($filters['role'])) . '%';
            $params[] = $role_term;
            $params[] = $role_term;
        }

        if (!empty($filters['target_type'])) {
            $where[] = 'target_type = %s';
            $params[] = sanitize_key($filters['target_type']);
        }

        if (!empty($filters['user_id'])) {
            $where[] = 'user_id = %d';
            $params[] = absint($filters['user_id']);
        }

        if (!empty($filters['search'])) {
            $search_term = '%' . $wpdb->esc_like(sanitize_text_field($filters['search'])) . '%';
            $where[] = '(details_json LIKE %s OR target_id LIKE %s OR action_key LIKE %s)';
            $params[] = $search_term;
            $params[] = $search_term;
            $params[] = $search_term;
        }

        $where_sql = implode(' AND ', $where);
        $limit = absint($limit);
        $offset = absint($offset);

        if (!empty($params)) {
            $sql = $wpdb->prepare(
                "SELECT * FROM {$table_audit} WHERE {$where_sql} ORDER BY id DESC LIMIT %d OFFSET %d",
                array_merge($params, array($limit, $offset))
            );
        } else {
            $sql = $wpdb->prepare(
                "SELECT * FROM {$table_audit} WHERE {$where_sql} ORDER BY id DESC LIMIT %d OFFSET %d",
                $limit,
                $offset
            );
        }

        return $wpdb->get_results($sql, ARRAY_A);
    }

    /**
     * Get client IP safely.
     *
     * @return string
     */
    private static function get_client_ip() {
        $ip = '127.0.0.1';
        if (!empty($_SERVER['HTTP_CF_CONNECTING_IP'])) {
            $ip = $_SERVER['HTTP_CF_CONNECTING_IP'];
        } elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
            $parts = explode(',', $_SERVER['HTTP_X_FORWARDED_FOR']);
            $ip = trim($parts[0]);
        } elseif (!empty($_SERVER['REMOTE_ADDR'])) {
            $ip = $_SERVER['REMOTE_ADDR'];
        }
        return filter_var($ip, FILTER_VALIDATE_IP) ? $ip : '127.0.0.1';
    }
}
