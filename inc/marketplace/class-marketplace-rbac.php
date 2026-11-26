<?php
/**
 * Marketplace Four-Role RBAC Architecture
 *
 * Implements strict role-based access control, least privilege principle,
 * capability isolation, data access barriers, and automatic subscriber-to-client upgrade.
 *
 * Roles:
 * 1. super_admin (Administrator)
 * 2. country_sales_rep
 * 3. client
 * 4. subscriber
 *
 * @package Nymia_Marketplace
 */

if (!defined('ABSPATH')) {
    exit;
}

class Nymia_Marketplace_RBAC {

    const ROLE_SUPER_ADMIN        = 'super_admin';
    const ROLE_COUNTRY_SALES_REP  = 'country_sales_rep';
    const ROLE_GLOBAL_SALES_REP   = 'global_sales_rep';
    const ROLE_REGIONAL_SALES_REP = 'regional_sales_rep';
    const ROLE_CLIENT             = 'client';
    const ROLE_SUBSCRIBER         = 'subscriber';

    const SCOPE_GLOBAL   = 'global';
    const SCOPE_COUNTRY  = 'country';
    const SCOPE_REGIONAL = 'regional';

    /**
     * Boot RBAC hooks.
     */
    public static function init() {
        add_action('init', array(__CLASS__, 'register_roles_and_capabilities'));
        add_action('admin_init', array(__CLASS__, 'enforce_admin_least_privilege'));
        add_filter('show_admin_bar', array(__CLASS__, 'control_admin_bar_visibility'));
        add_action('show_user_profile', array(__CLASS__, 'render_user_sales_territory_fields'));
        add_action('edit_user_profile', array(__CLASS__, 'render_user_sales_territory_fields'));
        add_action('personal_options_update', array(__CLASS__, 'save_user_sales_territory_fields'));
        add_action('edit_user_profile_update', array(__CLASS__, 'save_user_sales_territory_fields'));
        add_action('wp_ajax_nymia_admin_update_rep_territory', array(__CLASS__, 'ajax_update_rep_territory'));
    }

    /**
     * Register custom roles and assign granular capabilities.
     */
    public static function register_roles_and_capabilities() {
        // 1. Client Role
        $client_caps = array(
            'read'                       => true,
            'upload_files'               => true,
            'marketplace_client_access'  => true,
            'marketplace_chat'           => true,
            'marketplace_submit_brief'   => true,
            'marketplace_approve_order'  => true,
            'marketplace_request_rev'    => true,
            'marketplace_post_review'    => true,
            'marketplace_rehire'         => true,
            // Explicitly NO rep or admin caps
            'marketplace_rep_access'     => false,
            'marketplace_view_margins'   => false,
            'marketplace_admin_access'   => false,
        );

        if (!get_role(self::ROLE_CLIENT)) {
            add_role(self::ROLE_CLIENT, __('Marketplace Client', 'nymia'), $client_caps);
        } else {
            $role = get_role(self::ROLE_CLIENT);
            foreach ($client_caps as $cap => $grant) {
                $role->add_cap($cap, $grant);
            }
        }

        // 2. Country Sales Rep Role
        $rep_caps = array(
            'read'                       => true,
            'upload_files'               => true,
            'marketplace_rep_access'     => true,
            'marketplace_chat'           => true,
            'marketplace_intake_entry'   => true,
            'marketplace_custom_offers'  => true,
            'marketplace_view_wallet'    => true,
            // Strictly blocked from viewing other reps or global revenue or editing commission %
            'marketplace_client_access'  => false,
            'marketplace_global_revenue' => false,
            'marketplace_edit_comm_rate' => false,
            'marketplace_admin_access'   => false,
        );

        // 2. Sales Rep Roles (Global, Specific Country, Regional)
        $sales_roles = array(
            self::ROLE_GLOBAL_SALES_REP   => __('Global Sales Rep', 'nymia'),
            self::ROLE_COUNTRY_SALES_REP  => __('Country Sales Rep', 'nymia'),
            self::ROLE_REGIONAL_SALES_REP => __('Regional Sales Rep', 'nymia'),
        );

        foreach ($sales_roles as $role_key => $role_label) {
            if (!get_role($role_key)) {
                add_role($role_key, $role_label, $rep_caps);
            } else {
                $role = get_role($role_key);
                foreach ($rep_caps as $cap => $grant) {
                    $role->add_cap($cap, $grant);
                }
            }
        }

        // 3. Super Admin Role
        $super_admin_caps = array(
            'read'                       => true,
            'upload_files'               => true,
            'edit_posts'                 => true,
            'manage_options'             => true,
            'marketplace_admin_access'   => true,
            'marketplace_rep_access'     => true,
            'marketplace_client_access'  => true,
            'marketplace_chat'           => true,
            'marketplace_global_revenue' => true,
            'marketplace_edit_comm_rate' => true,
            'marketplace_view_margins'   => true,
            'marketplace_audit_logs'     => true,
            'marketplace_disputes'       => true,
            'marketplace_campaigns'      => true,
            'marketplace_payout_approve' => true,
        );

        if (!get_role(self::ROLE_SUPER_ADMIN)) {
            add_role(self::ROLE_SUPER_ADMIN, __('Marketplace Super Admin', 'nymia'), $super_admin_caps);
        }

        // Also grant all marketplace capabilities to the standard WordPress administrator role
        $admin_role = get_role('administrator');
        if ($admin_role) {
            foreach ($super_admin_caps as $cap => $grant) {
                $admin_role->add_cap($cap, $grant);
            }
        }
    }

    /**
     * Check if a user has a specific marketplace role.
     *
     * @param int|WP_User $user User ID or object.
     * @param string      $role Target role.
     * @return bool
     */
    public static function user_has_role($user, $role) {
        if (is_numeric($user)) {
            $user = get_userdata($user);
        }
        if (!$user || !isset($user->roles)) {
            return false;
        }

        if ($role === self::ROLE_SUPER_ADMIN) {
            return in_array(self::ROLE_SUPER_ADMIN, $user->roles, true) || in_array('administrator', $user->roles, true);
        }

        return in_array($role, $user->roles, true);
    }

    /**
     * Get user primary marketplace role.
     *
     * @param int|WP_User|null $user
     * @return string
     */
    public static function get_primary_role($user = null) {
        if ($user === null) {
            $user = wp_get_current_user();
        } elseif (is_numeric($user)) {
            $user = get_userdata($user);
        }

        if (!$user || !$user->exists()) {
            return 'guest';
        }

        if (self::user_has_role($user, self::ROLE_SUPER_ADMIN)) {
            return self::ROLE_SUPER_ADMIN;
        }

        if (in_array(self::ROLE_GLOBAL_SALES_REP, $user->roles, true)) {
            return self::ROLE_GLOBAL_SALES_REP;
        }

        if (in_array(self::ROLE_COUNTRY_SALES_REP, $user->roles, true)) {
            return self::ROLE_COUNTRY_SALES_REP;
        }

        if (in_array(self::ROLE_REGIONAL_SALES_REP, $user->roles, true)) {
            return self::ROLE_REGIONAL_SALES_REP;
        }

        if (in_array(self::ROLE_CLIENT, $user->roles, true)) {
            return self::ROLE_CLIENT;
        }

        return self::ROLE_SUBSCRIBER;
    }

    /**
     * Automatically upgrade a subscriber to a full client.
     * Preserves all lead tracking and logs an immutable audit event.
     *
     * @param int    $user_id User ID to upgrade.
     * @param string $reason Trigger reason (e.g. 'first_chat_message', 'order_placed').
     * @return bool
     */
    public static function upgrade_subscriber_to_client($user_id, $reason = 'first_interaction') {
        $user = get_userdata($user_id);
        if (!$user) {
            return false;
        }

        // Only upgrade if current role is subscriber or empty
        if (!in_array(self::ROLE_SUBSCRIBER, $user->roles, true) && !empty($user->roles)) {
            // Already has another role (client, rep, or admin)
            return false;
        }

        $user_obj = new WP_User($user_id);
        $user_obj->set_role(self::ROLE_CLIENT);

        // Update meta flag
        update_user_meta($user_id, '_nymia_upgraded_to_client_at', current_time('mysql'));
        update_user_meta($user_id, '_nymia_upgrade_reason', sanitize_text_field($reason));

        // Write immutable audit log
        if (class_exists('Nymia_Marketplace_Audit')) {
            Nymia_Marketplace_Audit::log(
                $user_id,
                'role_upgraded',
                'user',
                $user_id,
                array(
                    'from'   => self::ROLE_SUBSCRIBER,
                    'to'     => self::ROLE_CLIENT,
                    'reason' => $reason,
                )
            );
        }

        return true;
    }

    /**
     * Restrict wp-admin access for non-administrators.
     */
    public static function enforce_admin_least_privilege() {
        if (wp_doing_ajax() || wp_doing_cron()) {
            return;
        }

        $user = wp_get_current_user();
        if (!$user || !$user->exists()) {
            return;
        }

        // Allow administrators and super admins full wp-admin access
        if (self::user_has_role($user, self::ROLE_SUPER_ADMIN)) {
            return;
        }

        // Sales reps (Global, Country, or Regional) are directed to their frontend workspace
        if (self::is_sales_rep($user)) {
            wp_safe_redirect(home_url('/rep-dashboard/'));
            exit;
        }

        // Clients and subscribers are directed to client portal or home
        if (self::user_has_role($user, self::ROLE_CLIENT)) {
            wp_safe_redirect(home_url('/client-portal/'));
            exit;
        }

        wp_safe_redirect(home_url('/'));
        exit;
    }

    /**
     * Hide admin bar for clients, reps, and subscribers to maintain clean application UI.
     */
    public static function control_admin_bar_visibility($show) {
        if (!is_user_logged_in()) {
            return false;
        }

        if (self::user_has_role(get_current_user_id(), self::ROLE_SUPER_ADMIN)) {
            return true;
        }

        return false;
    }

    /**
     * Enforce strict rep data barrier:
     * Returns a SQL WHERE clause ensuring sales reps can ONLY see their assigned records.
     *
     * @param string $rep_column_name Column name representing rep ID in the target table.
     * @param int|null $user_id Optional user ID, defaults to current user.
     * @return string
     */
    public static function get_rep_sql_barrier($rep_column_name = 'rep_id', $user_id = null) {
        if ($user_id === null) {
            $user_id = get_current_user_id();
        }

        // Super admins have unrestricted global visibility
        if (self::user_has_role($user_id, self::ROLE_SUPER_ADMIN)) {
            return ' 1=1 ';
        }

        // Sales reps are strictly isolated to their own ID
        $clean_rep_id = absint($user_id);
        return " {$rep_column_name} = {$clean_rep_id} ";
    }

    /**
     * Check if a user is a Sales Representative (Global, Country, or Regional).
     *
     * @param int|WP_User|null $user
     * @return bool
     */
    public static function is_sales_rep($user = null) {
        if ($user === null) {
            $user = wp_get_current_user();
        } elseif (is_numeric($user)) {
            $user = get_userdata($user);
        }
        if (!$user || !isset($user->roles)) {
            return false;
        }

        $rep_roles = array(
            self::ROLE_GLOBAL_SALES_REP,
            self::ROLE_COUNTRY_SALES_REP,
            self::ROLE_REGIONAL_SALES_REP,
        );

        foreach ($rep_roles as $r) {
            if (in_array($r, (array) $user->roles, true)) {
                return true;
            }
        }

        return (bool) get_user_meta($user->ID, '_nymia_is_sales_rep', true);
    }

    /**
     * Get territory scope for a sales rep ('global', 'country', 'regional').
     *
     * @param int $user_id
     * @return string
     */
    public static function get_rep_sales_scope($user_id) {
        $user = get_userdata($user_id);
        if (!$user) {
            return self::SCOPE_COUNTRY;
        }

        if (in_array(self::ROLE_GLOBAL_SALES_REP, (array) $user->roles, true)) {
            return self::SCOPE_GLOBAL;
        }
        if (in_array(self::ROLE_REGIONAL_SALES_REP, (array) $user->roles, true)) {
            return self::SCOPE_REGIONAL;
        }

        $meta_scope = get_user_meta($user_id, '_nymia_rep_scope', true);
        if (in_array($meta_scope, array(self::SCOPE_GLOBAL, self::SCOPE_COUNTRY, self::SCOPE_REGIONAL), true)) {
            return $meta_scope;
        }

        return self::SCOPE_COUNTRY;
    }

    /**
     * Get assigned country for a sales rep.
     *
     * @param int $user_id
     * @return array Array with 'code' and 'name'.
     */
    public static function get_rep_assigned_country($user_id) {
        $code = get_user_meta($user_id, '_nymia_rep_country_code', true);
        $name = get_user_meta($user_id, '_nymia_rep_country_name', true);

        if (empty($code) && empty($name)) {
            $code = 'US';
            $name = 'United States';
        }

        $countries = self::get_countries_list();
        if (empty($name) && !empty($code) && isset($countries[$code])) {
            $name = $countries[$code];
        }

        return array(
            'code' => strtoupper($code),
            'name' => $name,
        );
    }

    /**
     * Get assigned region for a regional sales rep.
     */
    public static function get_rep_assigned_region($user_id) {
        $region = get_user_meta($user_id, '_nymia_rep_region', true);
        return !empty($region) ? $region : 'North America';
    }

    /**
     * Set sales scope and assigned country/region for a rep.
     */
    public static function set_rep_scope_and_country($user_id, $scope, $country_code = '', $region = '') {
        $user = get_userdata($user_id);
        if (!$user) {
            return false;
        }

        $user_obj = new WP_User($user_id);
        $scope = in_array($scope, array(self::SCOPE_GLOBAL, self::SCOPE_COUNTRY, self::SCOPE_REGIONAL), true) ? $scope : self::SCOPE_COUNTRY;

        // Remove old rep roles first
        $user_obj->remove_role(self::ROLE_GLOBAL_SALES_REP);
        $user_obj->remove_role(self::ROLE_COUNTRY_SALES_REP);
        $user_obj->remove_role(self::ROLE_REGIONAL_SALES_REP);

        if ($scope === self::SCOPE_GLOBAL) {
            $user_obj->add_role(self::ROLE_GLOBAL_SALES_REP);
        } elseif ($scope === self::SCOPE_REGIONAL) {
            $user_obj->add_role(self::ROLE_REGIONAL_SALES_REP);
        } else {
            $user_obj->add_role(self::ROLE_COUNTRY_SALES_REP);
        }

        update_user_meta($user_id, '_nymia_is_sales_rep', 1);
        update_user_meta($user_id, '_nymia_rep_scope', $scope);

        if (!empty($country_code)) {
            $countries = self::get_countries_list();
            $country_code = strtoupper(sanitize_text_field($country_code));
            $country_name = isset($countries[$country_code]) ? $countries[$country_code] : $country_code;
            update_user_meta($user_id, '_nymia_rep_country_code', $country_code);
            update_user_meta($user_id, '_nymia_rep_country_name', $country_name);
        }

        if (!empty($region)) {
            update_user_meta($user_id, '_nymia_rep_region', sanitize_text_field($region));
        }

        return true;
    }

    /**
     * Country catalog (ISO code => Name).
     */
    public static function get_countries_list() {
        return array(
            'US' => 'United States',
            'GB' => 'United Kingdom',
            'BD' => 'Bangladesh',
            'CA' => 'Canada',
            'AU' => 'Australia',
            'DE' => 'Germany',
            'FR' => 'France',
            'AE' => 'United Arab Emirates',
            'SA' => 'Saudi Arabia',
            'SG' => 'Singapore',
            'IN' => 'India',
            'PK' => 'Pakistan',
            'IT' => 'Italy',
            'ES' => 'Spain',
            'NL' => 'Netherlands',
            'SE' => 'Sweden',
            'CH' => 'Switzerland',
            'BR' => 'Brazil',
            'MX' => 'Mexico',
            'ZA' => 'South Africa',
            'NZ' => 'New Zealand',
            'IE' => 'Ireland',
            'MY' => 'Malaysia',
            'ID' => 'Indonesia',
            'TR' => 'Turkey',
            'PH' => 'Philippines',
            'JP' => 'Japan',
            'KR' => 'South Korea',
            'EG' => 'Egypt',
            'NG' => 'Nigeria',
            'QA' => 'Qatar',
            'KW' => 'Kuwait',
            'OM' => 'Oman',
            'BH' => 'Bahrain',
            'NO' => 'Norway',
            'DK' => 'Denmark',
            'FI' => 'Finland',
            'PL' => 'Poland',
            'BE' => 'Belgium',
            'AT' => 'Austria',
            'PT' => 'Portugal',
        );
    }

    /**
     * Region catalog.
     */
    public static function get_regions_list() {
        return array(
            'North America',
            'Europe & UK',
            'Asia-Pacific',
            'Middle East & Gulf',
            'South Asia',
            'Latin America',
            'Australia & Oceania',
            'Africa',
        );
    }

    /**
     * Render user profile settings for Sales Rep Role & Territory.
     */
    public static function render_user_sales_territory_fields($user) {
        if (!current_user_can('manage_options') && !current_user_can('edit_user', $user->ID)) {
            return;
        }

        $is_rep = self::is_sales_rep($user->ID);
        $scope = self::get_rep_sales_scope($user->ID);
        $country_info = self::get_rep_assigned_country($user->ID);
        $region = self::get_rep_assigned_region($user->ID);
        $countries = self::get_countries_list();
        $regions = self::get_regions_list();
        $comm_rate = class_exists('Nymia_Marketplace_Commission_Engine') ? Nymia_Marketplace_Commission_Engine::get_rep_commission_rate($user->ID) : 15.0;
        ?>
        <h2 style="margin-top: 30px;"><?php esc_html_e('Marketplace Sales Representative & Territory Configuration', 'nymia'); ?></h2>
        <table class="form-table" style="max-width: 800px;">
            <tr>
                <th><label for="nymia_enable_sales_rep"><?php esc_html_e('Sales Representative Status', 'nymia'); ?></label></th>
                <td>
                    <label>
                        <input type="checkbox" name="nymia_enable_sales_rep" id="nymia_enable_sales_rep" value="1" <?php checked($is_rep, true); ?> />
                        <?php esc_html_e('Designate this user as a Marketplace Sales Representative', 'nymia'); ?>
                    </label>
                    <p class="description"><?php esc_html_e('Grants access to the Sales Rep Workspace, custom proposals, and commission tracking.', 'nymia'); ?></p>
                </td>
            </tr>
            <tr class="nymia-rep-scope-row" style="<?php echo $is_rep ? '' : 'display:none;'; ?>">
                <th><label for="nymia_rep_scope"><?php esc_html_e('Sales Role & Scope Option', 'nymia'); ?></label></th>
                <td>
                    <select name="nymia_rep_scope" id="nymia_rep_scope" style="min-width: 280px; padding: 6px;">
                        <option value="<?php echo self::SCOPE_GLOBAL; ?>" <?php selected($scope, self::SCOPE_GLOBAL); ?>>🌐 <?php esc_html_e('Global Sales Rep (Worldwide Scope)', 'nymia'); ?></option>
                        <option value="<?php echo self::SCOPE_COUNTRY; ?>" <?php selected($scope, self::SCOPE_COUNTRY); ?>>📍 <?php esc_html_e('Country-Specific Sales Rep (Specific Country)', 'nymia'); ?></option>
                        <option value="<?php echo self::SCOPE_REGIONAL; ?>" <?php selected($scope, self::SCOPE_REGIONAL); ?>>🗺️ <?php esc_html_e('Regional / Multi-Country Territory Rep', 'nymia'); ?></option>
                    </select>
                    <p class="description"><?php esc_html_e('Choose whether this representative operates globally across all markets, handles one specific country, or covers a regional territory.', 'nymia'); ?></p>
                </td>
            </tr>
            <tr class="nymia-rep-country-row" style="<?php echo ($is_rep && $scope === self::SCOPE_COUNTRY) ? '' : 'display:none;'; ?>">
                <th><label for="nymia_rep_country_code"><?php esc_html_e('Assigned Specific Country', 'nymia'); ?></label></th>
                <td>
                    <select name="nymia_rep_country_code" id="nymia_rep_country_code" style="min-width: 280px; padding: 6px;">
                        <?php foreach ($countries as $c_code => $c_name): ?>
                            <option value="<?php echo esc_attr($c_code); ?>" <?php selected($country_info['code'], $c_code); ?>>
                                <?php echo esc_html($c_name . ' (' . $c_code . ')'); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <p class="description"><?php esc_html_e('Select the designated country this representative manages. Leads from this country route to this rep.', 'nymia'); ?></p>
                </td>
            </tr>
            <tr class="nymia-rep-region-row" style="<?php echo ($is_rep && $scope === self::SCOPE_REGIONAL) ? '' : 'display:none;'; ?>">
                <th><label for="nymia_rep_region"><?php esc_html_e('Assigned Region / Territory', 'nymia'); ?></label></th>
                <td>
                    <select name="nymia_rep_region" id="nymia_rep_region" style="min-width: 280px; padding: 6px;">
                        <?php foreach ($regions as $r_name): ?>
                            <option value="<?php echo esc_attr($r_name); ?>" <?php selected($region, $r_name); ?>>
                                <?php echo esc_html($r_name); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <p class="description"><?php esc_html_e('Select the regional market this representative oversees.', 'nymia'); ?></p>
                </td>
            </tr>
            <tr class="nymia-rep-comm-row" style="<?php echo $is_rep ? '' : 'display:none;'; ?>">
                <th><label for="nymia_rep_commission_pct"><?php esc_html_e('Commission Rate (%)', 'nymia'); ?></label></th>
                <td>
                    <input type="number" step="0.5" min="0" max="100" name="nymia_rep_commission_pct" id="nymia_rep_commission_pct" value="<?php echo esc_attr($comm_rate); ?>" style="width: 100px;" /> %
                    <p class="description"><?php esc_html_e('Base commission percentage earned on delivered orders.', 'nymia'); ?></p>
                </td>
            </tr>
        </table>
        <script>
        document.addEventListener('DOMContentLoaded', function() {
            var enableCheck = document.getElementById('nymia_enable_sales_rep');
            var scopeSelect = document.getElementById('nymia_rep_scope');
            var scopeRow = document.querySelector('.nymia-rep-scope-row');
            var countryRow = document.querySelector('.nymia-rep-country-row');
            var regionRow = document.querySelector('.nymia-rep-region-row');
            var commRow = document.querySelector('.nymia-rep-comm-row');

            function syncDisplay() {
                var isEnabled = enableCheck && enableCheck.checked;
                if (scopeRow) scopeRow.style.display = isEnabled ? '' : 'none';
                if (commRow) commRow.style.display = isEnabled ? '' : 'none';

                var scope = scopeSelect ? scopeSelect.value : 'country';
                if (countryRow) countryRow.style.display = (isEnabled && scope === 'country') ? '' : 'none';
                if (regionRow) regionRow.style.display = (isEnabled && scope === 'regional') ? '' : 'none';
            }

            if (enableCheck) enableCheck.addEventListener('change', syncDisplay);
            if (scopeSelect) scopeSelect.addEventListener('change', syncDisplay);
        });
        </script>
        <?php
    }

    /**
     * Save user profile sales territory configuration.
     */
    public static function save_user_sales_territory_fields($user_id) {
        if (!current_user_can('manage_options') && !current_user_can('edit_user', $user_id)) {
            return;
        }

        $enable = !empty($_POST['nymia_enable_sales_rep']);
        if (!$enable) {
            delete_user_meta($user_id, '_nymia_is_sales_rep');
            $user_obj = new WP_User($user_id);
            $user_obj->remove_role(self::ROLE_GLOBAL_SALES_REP);
            $user_obj->remove_role(self::ROLE_COUNTRY_SALES_REP);
            $user_obj->remove_role(self::ROLE_REGIONAL_SALES_REP);
            return;
        }

        $scope = isset($_POST['nymia_rep_scope']) ? sanitize_text_field($_POST['nymia_rep_scope']) : self::SCOPE_COUNTRY;
        $country = isset($_POST['nymia_rep_country_code']) ? sanitize_text_field($_POST['nymia_rep_country_code']) : 'US';
        $region = isset($_POST['nymia_rep_region']) ? sanitize_text_field($_POST['nymia_rep_region']) : 'North America';

        self::set_rep_scope_and_country($user_id, $scope, $country, $region);

        if (isset($_POST['nymia_rep_commission_pct'])) {
            $comm = floatval($_POST['nymia_rep_commission_pct']);
            update_user_meta($user_id, '_nymia_rep_commission_rate', max(0, min(100, $comm)));
        }
    }

    /**
     * AJAX: Live Super Admin update of Sales Rep scope, country, and commission.
     */
    public static function ajax_update_rep_territory() {
        check_ajax_referer('nymia_marketplace_action', 'nonce');
        if (!current_user_can('manage_options') && !self::user_has_role(get_current_user_id(), self::ROLE_SUPER_ADMIN)) {
            wp_send_json_error(array('message' => 'Unauthorized permissions.'));
        }

        $rep_id = isset($_POST['rep_id']) ? absint($_POST['rep_id']) : 0;
        $scope = isset($_POST['scope']) ? sanitize_text_field($_POST['scope']) : self::SCOPE_COUNTRY;
        $country = isset($_POST['country']) ? sanitize_text_field($_POST['country']) : 'US';
        $region = isset($_POST['region']) ? sanitize_text_field($_POST['region']) : 'North America';

        if (!$rep_id) {
            wp_send_json_error(array('message' => 'Invalid representative ID.'));
        }

        self::set_rep_scope_and_country($rep_id, $scope, $country, $region);

        if (isset($_POST['commission'])) {
            $comm = floatval($_POST['commission']);
            update_user_meta($rep_id, '_nymia_rep_commission_rate', max(0, min(100, $comm)));
        }

        $country_info = self::get_rep_assigned_country($rep_id);

        wp_send_json_success(array(
            'message' => __('Sales role and territory updated successfully!', 'nymia'),
            'scope' => $scope,
            'country' => $country_info,
            'region' => self::get_rep_assigned_region($rep_id),
        ));
    }

    /**
     * Retrieve all active sales representatives with their scope and territory.
     */
    public static function get_all_sales_reps() {
        $reps = get_users(array(
            'role__in' => array(
                self::ROLE_COUNTRY_SALES_REP,
                self::ROLE_GLOBAL_SALES_REP,
                self::ROLE_REGIONAL_SALES_REP,
            ),
        ));

        $meta_reps = get_users(array(
            'meta_key' => '_nymia_is_sales_rep',
            'meta_value' => '1',
        ));

        $all = array();
        $seen = array();

        foreach (array_merge($reps, $meta_reps) as $u) {
            if (isset($seen[$u->ID])) continue;
            $seen[$u->ID] = true;

            $scope = self::get_rep_sales_scope($u->ID);
            $country = self::get_rep_assigned_country($u->ID);
            $region = self::get_rep_assigned_region($u->ID);
            $comm = class_exists('Nymia_Marketplace_Commission_Engine') ? Nymia_Marketplace_Commission_Engine::get_rep_commission_rate($u->ID) : 15.0;

            $all[] = array(
                'id' => $u->ID,
                'name' => $u->display_name ?: $u->user_login,
                'username' => '@' . $u->user_login,
                'email' => $u->user_email,
                'scope' => $scope,
                'country' => $country,
                'region' => $region,
                'commission' => $comm,
            );
        }

        return $all;
    }
}
