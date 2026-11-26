<?php
/**
 * Marketplace Bulk Lead Importer
 *
 * Implements:
 * - Batch CSV / lead ingestion for 1,000+ prospective clients
 * - Auto-provisions leads as 'subscriber' role with secure random passwords
 * - Smart Deduplication:
 *     - Skips existing 'client', 'country_sales_rep', and 'super_admin' accounts (never overwrites or downgrades active clients)
 *     - Updates metadata for existing 'subscriber' records
 * - Chunked processing to prevent server timeout
 * - Immutable Audit Logging
 *
 * @package Nymia_Marketplace
 */

if (!defined('ABSPATH')) {
    exit;
}

class Nymia_Marketplace_Leads_Importer {

    /**
     * Boot hooks.
     */
    public static function init() {
        add_action('wp_ajax_nymia_import_leads_chunk', array(__CLASS__, 'ajax_import_chunk'));
        add_action('wp_ajax_nymia_get_leads_metrics', array(__CLASS__, 'ajax_get_metrics'));
        add_action('wp_ajax_nymia_bulk_leads_action', array(__CLASS__, 'ajax_bulk_leads_action'));
    }

    /**
     * Process an array of lead rows.
     *
     * @param array  $rows       List of assoc arrays: ['email', 'name', 'company', 'phone', 'country']
     * @param string $source_tag Source identifier (e.g. 'q1_outreach_csv')
     * @param int    $actor_id   Admin executing import
     * @return array Results summary
     */
    public static function process_leads_batch($rows, $source_tag = 'bulk_csv_import', $actor_id = 0) {
        $stats = array(
            'total_processed'      => 0,
            'imported_subscribers' => 0,
            'updated_subscribers'  => 0,
            'skipped_clients'      => 0,
            'skipped_staff'        => 0,
            'invalid_emails'       => 0,
        );

        if (empty($rows) || !is_array($rows)) {
            return $stats;
        }

        foreach ($rows as $row) {
            $stats['total_processed']++;

            $raw_email = trim($row['email'] ?? '');
            $email = sanitize_email($raw_email);

            if (empty($email) || !is_email($email)) {
                $stats['invalid_emails']++;
                continue;
            }

            $name    = sanitize_text_field($row['name'] ?? '');
            $company = sanitize_text_field($row['company'] ?? ($row['brand'] ?? ''));
            $phone   = sanitize_text_field($row['phone'] ?? ($row['whatsapp'] ?? ''));
            $country = sanitize_text_field($row['country'] ?? '');

            // Split name into first/last
            $first_name = '';
            $last_name  = '';
            if (!empty($name)) {
                $parts = explode(' ', $name, 2);
                $first_name = $parts[0];
                $last_name  = $parts[1] ?? '';
            }

            // Check if user already exists
            $existing_user = get_user_by('email', $email);

            if ($existing_user) {
                $roles = (array) $existing_user->roles;

                // RULE: If user is client, NEVER downgrade or overwrite role
                if (in_array(Nymia_Marketplace_RBAC::ROLE_CLIENT, $roles, true)) {
                    $stats['skipped_clients']++;
                    continue;
                }

                // RULE: If user is staff (admin or rep), skip
                if (in_array('administrator', $roles, true) || 
                    in_array(Nymia_Marketplace_RBAC::ROLE_SUPER_ADMIN, $roles, true) || 
                    in_array(Nymia_Marketplace_RBAC::ROLE_REP, $roles, true)) {
                    $stats['skipped_staff']++;
                    continue;
                }

                // If user is subscriber, update metadata if missing
                if (in_array('subscriber', $roles, true)) {
                    if (!empty($company)) {
                        update_user_meta($existing_user->ID, '_nymia_company', $company);
                    }
                    if (!empty($phone)) {
                        update_user_meta($existing_user->ID, '_nymia_whatsapp_phone', $phone);
                    }
                    if (!empty($country)) {
                        update_user_meta($existing_user->ID, '_nymia_country_code', $country);
                    }
                    update_user_meta($existing_user->ID, '_nymia_lead_source', sanitize_key($source_tag));
                    $stats['updated_subscribers']++;
                    continue;
                }

                // Any other role, keep safe
                $stats['skipped_clients']++;
                continue;
            }

            // Auto-provision brand new subscriber
            $username = self::generate_unique_username($email);
            $random_pass = wp_generate_password(20, true);

            $user_id = wp_insert_user(array(
                'user_login'   => $username,
                'user_pass'    => $random_pass,
                'user_email'   => $email,
                'display_name' => !empty($name) ? $name : $username,
                'first_name'   => $first_name,
                'last_name'    => $last_name,
                'role'         => 'subscriber',
            ));

            if (!is_wp_error($user_id)) {
                update_user_meta($user_id, '_nymia_lead_source', sanitize_key($source_tag));
                update_user_meta($user_id, '_nymia_company', $company);
                update_user_meta($user_id, '_nymia_whatsapp_phone', $phone);
                update_user_meta($user_id, '_nymia_country_code', $country);
                update_user_meta($user_id, '_nymia_marketing_optin', '1');
                update_user_meta($user_id, '_nymia_imported_at', current_time('mysql'));

                $stats['imported_subscribers']++;
            } else {
                $stats['invalid_emails']++;
            }
        }

        // Record audit log entry
        if ($actor_id > 0) {
            Nymia_Marketplace_Audit::log(
                $actor_id,
                'bulk_leads_imported',
                'lead_import',
                $source_tag,
                $stats
            );
        }

        return $stats;
    }

    /**
     * Parse raw CSV text content into an array of associative lead rows.
     *
     * @param string $csv_text
     * @return array
     */
    public static function parse_csv_string($csv_text) {
        $lines = preg_split('/\r\n|\r|\n/', trim($csv_text));
        if (empty($lines)) {
            return array();
        }

        $header_line = array_shift($lines);
        $raw_headers = str_getcsv($header_line);
        $headers = array();

        // Normalize header keys
        foreach ($raw_headers as $h) {
            $h_clean = strtolower(trim(str_replace(array(' ', '-', '_'), '', $h)));
            if (in_array($h_clean, array('email', 'mail', 'emailaddress'), true)) {
                $headers[] = 'email';
            } elseif (in_array($h_clean, array('name', 'fullname', 'clientname', 'leadname'), true)) {
                $headers[] = 'name';
            } elseif (in_array($h_clean, array('company', 'brand', 'organization', 'business'), true)) {
                $headers[] = 'company';
            } elseif (in_array($h_clean, array('phone', 'whatsapp', 'tel', 'mobile'), true)) {
                $headers[] = 'phone';
            } elseif (in_array($h_clean, array('country', 'countrycode', 'nation', 'region'), true)) {
                $headers[] = 'country';
            } else {
                $headers[] = sanitize_key($h);
            }
        }

        $rows = array();
        foreach ($lines as $line) {
            $line = trim($line);
            if (empty($line)) {
                continue;
            }

            $fields = str_getcsv($line);
            $row = array();
            foreach ($headers as $idx => $key) {
                $row[$key] = $fields[$idx] ?? '';
            }

            if (!empty($row['email'])) {
                $rows[] = $row;
            }
        }

        return $rows;
    }

    /**
     * Generate a unique username from email address.
     *
     * @param string $email
     * @return string
     */
    private static function generate_unique_username($email) {
        $prefix = sanitize_user(strstr($email, '@', true), true);
        if (empty($prefix)) {
            $prefix = 'lead';
        }

        $username = $prefix;
        $counter = 1;
        while (username_exists($username)) {
            $username = $prefix . '_' . wp_rand(100, 9999);
            $counter++;
            if ($counter > 20) {
                $username = 'lead_' . wp_generate_password(8, false);
                break;
            }
        }

        return $username;
    }

    /**
     * Get aggregate audience metrics for dashboard.
     *
     * @return array
     */
    public static function get_audience_metrics() {
        global $wpdb;

        // Count subscribers
        $subscribers = (int) $wpdb->get_var("
            SELECT COUNT(u.ID) FROM {$wpdb->users} u
            INNER JOIN {$wpdb->usermeta} um ON um.user_id = u.ID AND um.meta_key = '{$wpdb->prefix}capabilities'
            WHERE um.meta_value LIKE '%\"subscriber\"%'
        ");

        // Count clients
        $clients = (int) $wpdb->get_var("
            SELECT COUNT(u.ID) FROM {$wpdb->users} u
            INNER JOIN {$wpdb->usermeta} um ON um.user_id = u.ID AND um.meta_key = '{$wpdb->prefix}capabilities'
            WHERE um.meta_value LIKE '%\"client\"%'
        ");

        // Count opt-in subscribers
        $optin_count = (int) $wpdb->get_var("
            SELECT COUNT(u.ID) FROM {$wpdb->users} u
            INNER JOIN {$wpdb->usermeta} um ON um.user_id = u.ID AND um.meta_key = '_nymia_marketing_optin' AND um.meta_value = '1'
        ");

        return array(
            'total_subscribers' => $subscribers,
            'total_clients'     => $clients,
            'active_optins'     => $optin_count,
            'total_audience'    => $subscribers + $clients,
        );
    }

    /**
     * AJAX handler for batch lead chunk import.
     */
    public static function ajax_import_chunk() {
        check_ajax_referer('nymia_leads_nonce', 'security');

        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('Unauthorized access.', 'nymia')));
        }

        $source_tag = sanitize_text_field($_POST['source_tag'] ?? 'csv_import_' . date('Ymd'));
        $raw_json   = wp_unslash($_POST['leads_chunk'] ?? '[]');
        $rows       = json_decode($raw_json, true);

        if (!is_array($rows) || empty($rows)) {
            wp_send_json_error(array('message' => __('No valid lead records received.', 'nymia')));
        }

        $result = self::process_leads_batch($rows, $source_tag, get_current_user_id());

        wp_send_json_success($result);
    }

    /**
     * AJAX handler to get lead metrics.
     */
    public static function ajax_get_metrics() {
        check_ajax_referer('nymia_leads_nonce', 'security');

        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('Unauthorized.', 'nymia')));
        }

        wp_send_json_success(self::get_audience_metrics());
    }

    /**
     * Get leads filtered by pipeline status and search query.
     *
     * @param string $status ('all', 'new', 'contacted', 'negotiating', 'converted', 'lost')
     * @param string $search
     * @param int    $limit
     * @param int    $offset
     * @return array
     */
    public static function get_pipeline_leads($status = 'all', $search = '', $limit = 50, $offset = 0) {
        global $wpdb;

        $meta_query = array();
        if ($status !== 'all' && in_array($status, array('new', 'contacted', 'negotiating', 'converted', 'lost'), true)) {
            $meta_query[] = array(
                'key'     => '_nymia_lead_pipeline_status',
                'value'   => $status,
                'compare' => '=',
            );
        }

        $args = array(
            'role'       => 'subscriber',
            'number'     => absint($limit),
            'offset'     => absint($offset),
            'orderby'    => 'registered',
            'order'      => 'DESC',
            'meta_query' => $meta_query,
        );

        if (!empty($search)) {
            $args['search'] = '*' . esc_attr($search) . '*';
            $args['search_columns'] = array('user_login', 'user_email', 'display_name');
        }

        $user_query = new WP_User_Query($args);
        $results = array();

        if (!empty($user_query->get_results())) {
            foreach ($user_query->get_results() as $u) {
                $uid = $u->ID;
                $pipeline_status = get_user_meta($uid, '_nymia_lead_pipeline_status', true) ?: 'new';
                $assigned_rep = (int) get_user_meta($uid, '_nymia_assigned_rep_id', true);
                $rep_name = 'Unassigned';
                if ($assigned_rep) {
                    $rep_user = get_userdata($assigned_rep);
                    if ($rep_user) {
                        $rep_name = $rep_user->display_name;
                    }
                }

                $results[] = array(
                    'id'              => $uid,
                    'name'            => $u->display_name ?: $u->user_login,
                    'email'           => $u->user_email,
                    'company'         => get_user_meta($uid, '_nymia_company', true) ?: '—',
                    'phone'           => get_user_meta($uid, '_nymia_whatsapp_phone', true) ?: '—',
                    'country'         => get_user_meta($uid, '_nymia_country_code', true) ?: 'Global',
                    'pipeline_status' => $pipeline_status,
                    'assigned_rep_id' => $assigned_rep,
                    'assigned_rep'    => $rep_name,
                    'registered'      => date('M j, Y', strtotime($u->user_registered)),
                );
            }
        }

        return array(
            'leads' => $results,
            'total' => $user_query->get_total(),
        );
    }

    /**
     * AJAX handler for Bulk Actions on Leads:
     * - bulk_reassign: Reassign selected leads to another sales rep
     * - bulk_status_update: Update pipeline status
     * - bulk_delete: Delete subscriber leads safely
     */
    public static function ajax_bulk_leads_action() {
        if (!check_ajax_referer('nymia_marketplace_action', 'nonce', false) && !check_ajax_referer('nymia_leads_nonce', 'security', false)) {
            wp_send_json_error(array('message' => __('Invalid security token.', 'nymia')));
        }

        if (!current_user_can('manage_options') && !current_user_can('marketplace_admin_access')) {
            wp_send_json_error(array('message' => __('Unauthorized access.', 'nymia')));
        }

        $bulk_action = sanitize_key($_POST['bulk_action'] ?? '');
        $lead_ids    = array_map('absint', (array) ($_POST['lead_ids'] ?? array()));
        $lead_ids    = array_filter($lead_ids);

        if (empty($lead_ids)) {
            wp_send_json_error(array('message' => __('No leads selected.', 'nymia')));
        }

        $admin_id = get_current_user_id();
        $processed = 0;

        switch ($bulk_action) {
            case 'bulk_reassign':
                $target_rep_id = absint($_POST['target_rep_id'] ?? 0);
                if (!$target_rep_id) {
                    wp_send_json_error(array('message' => __('Please select a target Sales Representative.', 'nymia')));
                }
                $rep_user = get_userdata($target_rep_id);
                $rep_name = $rep_user ? $rep_user->display_name : 'Rep #' . $target_rep_id;

                foreach ($lead_ids as $uid) {
                    $old_rep = (int) get_user_meta($uid, '_nymia_assigned_rep_id', true);
                    update_user_meta($uid, '_nymia_assigned_rep_id', $target_rep_id);
                    $processed++;

                    Nymia_Marketplace_Audit::log(
                        $admin_id,
                        'lead_reassigned',
                        'user',
                        $uid,
                        array('target_rep_id' => $target_rep_id, 'rep_name' => $rep_name),
                        (string) $old_rep,
                        (string) $target_rep_id,
                        'super_admin'
                    );
                }

                wp_send_json_success(array(
                    'message'   => sprintf(__('Successfully reassigned %d leads to %s.', 'nymia'), $processed, $rep_name),
                    'processed' => $processed,
                ));
                break;

            case 'bulk_status_update':
                $new_status = sanitize_key($_POST['new_status'] ?? '');
                $valid_statuses = array('new', 'contacted', 'negotiating', 'converted', 'lost');
                if (!in_array($new_status, $valid_statuses, true)) {
                    wp_send_json_error(array('message' => __('Invalid pipeline status selected.', 'nymia')));
                }

                foreach ($lead_ids as $uid) {
                    $old_status = get_user_meta($uid, '_nymia_lead_pipeline_status', true) ?: 'new';
                    update_user_meta($uid, '_nymia_lead_pipeline_status', $new_status);
                    $processed++;

                    Nymia_Marketplace_Audit::log(
                        $admin_id,
                        'lead_status_updated',
                        'user',
                        $uid,
                        array('new_status' => $new_status),
                        $old_status,
                        $new_status,
                        'super_admin'
                    );
                }

                wp_send_json_success(array(
                    'message'   => sprintf(__('Successfully updated %d leads to status: %s.', 'nymia'), $processed, strtoupper($new_status)),
                    'processed' => $processed,
                ));
                break;

            case 'bulk_delete':
                if (!current_user_can('delete_users')) {
                    wp_send_json_error(array('message' => __('You do not have permission to delete users.', 'nymia')));
                }

                require_once ABSPATH . 'wp-admin/includes/user.php';

                foreach ($lead_ids as $uid) {
                    $u = get_userdata($uid);
                    if (!$u) continue;

                    // Safety Barrier: NEVER delete administrators, super admins, or clients with active orders
                    if (in_array('administrator', (array) $u->roles, true) || 
                        in_array(Nymia_Marketplace_RBAC::ROLE_SUPER_ADMIN, (array) $u->roles, true) ||
                        in_array(Nymia_Marketplace_RBAC::ROLE_REP, (array) $u->roles, true) ||
                        in_array(Nymia_Marketplace_RBAC::ROLE_CLIENT, (array) $u->roles, true)) {
                        continue;
                    }

                    if (wp_delete_user($uid)) {
                        $processed++;
                        Nymia_Marketplace_Audit::log(
                            $admin_id,
                            'lead_deleted',
                            'user',
                            $uid,
                            array('deleted_email' => $u->user_email),
                            'active',
                            'deleted',
                            'super_admin'
                        );
                    }
                }

                wp_send_json_success(array(
                    'message'   => sprintf(__('Successfully deleted %d leads.', 'nymia'), $processed),
                    'processed' => $processed,
                ));
                break;

            default:
                wp_send_json_error(array('message' => __('Unrecognized bulk action.', 'nymia')));
                break;
        }
    }
}
