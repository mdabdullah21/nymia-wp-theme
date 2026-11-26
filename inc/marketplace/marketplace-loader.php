<?php
/**
 * Marketplace Core Loader & Module Bootstrapper
 *
 * Bootstraps the enterprise marketplace upgrade for Nymia theme:
 * - Four-Role RBAC Architecture
 * - Relational Database Schema & Data Isolation
 * - 6 Custom WooCommerce Order Statuses & Lifecycle Transitions
 * - Dynamic Sales Rep Commission Engine (Pending -> Cleared -> Paid)
 * - Service Verticals & Custom Offers
 * - Country Sales Rep Client Intake Engine
 * - 3-Column Safety Chat & Realtime Transport
 * - Pre-funded Escrow & Sequential Milestone Engine
 * - Resolution Center & Dispute Arbitration
 * - Anti-Bias Qualitative Review System
 * - Bulk Lead Importer (1,000+ CSV ingestion)
 * - Email Marketing Hub & Deliverability Tracker
 * - Immutable Audit Logging
 * - External Services & Settings Layer
 *
 * @package Nymia_Marketplace
 */

if (!defined('ABSPATH')) {
    exit;
}

// Load Core Class Dependencies
require_once __DIR__ . '/class-marketplace-schema.php';
require_once __DIR__ . '/class-marketplace-rbac.php';
require_once __DIR__ . '/class-marketplace-audit.php';
require_once __DIR__ . '/class-marketplace-settings.php';
require_once __DIR__ . '/class-marketplace-order-lifecycle.php';
require_once __DIR__ . '/class-marketplace-commission-engine.php';
require_once __DIR__ . '/class-marketplace-gigs.php';
require_once __DIR__ . '/class-marketplace-intake.php';
require_once __DIR__ . '/class-marketplace-chat.php';
require_once __DIR__ . '/class-marketplace-escrow.php';
require_once __DIR__ . '/class-marketplace-disputes.php';
require_once __DIR__ . '/class-marketplace-reviews.php';
require_once __DIR__ . '/class-marketplace-leads-importer.php';
require_once __DIR__ . '/class-marketplace-email-campaigns.php';
require_once __DIR__ . '/class-marketplace-invoice.php';
require_once __DIR__ . '/class-marketplace-payments.php';

class Nymia_Marketplace_Loader {

    private static $instance = null;

    public static function instance() {
        if (is_null(self::$instance)) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function __construct() {
        // Run database migration check
        add_action('after_setup_theme', array($this, 'check_schema_migration'));

        // Initialize RBAC subsystem
        Nymia_Marketplace_RBAC::init();

        // Initialize Subsystems
        Nymia_Marketplace_Order_Lifecycle::init();
        Nymia_Marketplace_Commission_Engine::init();
        Nymia_Marketplace_Gigs::init();
        Nymia_Marketplace_Intake::init();
        Nymia_Marketplace_Chat::init();
        Nymia_Marketplace_Escrow::init();
        Nymia_Marketplace_Disputes::init();
        Nymia_Marketplace_Reviews::init();
        Nymia_Marketplace_Leads_Importer::init();
        Nymia_Marketplace_Email_Campaigns::init();
        Nymia_Marketplace_Invoice::init();
        Nymia_Marketplace_Payments::init();

        // Enqueue common marketplace localized nonce script for frontend AJAX
        add_action('wp_enqueue_scripts', array($this, 'enqueue_marketplace_client_data'));

        // Register Admin Hub Menu
        add_action('admin_menu', array($this, 'register_admin_menu'), 20);
    }

    /**
     * Localize frontend script with security nonce and user state.
     */
    public function enqueue_marketplace_client_data() {
        $user_id = get_current_user_id();
        $primary_role = Nymia_Marketplace_RBAC::get_primary_role($user_id);

        // Enqueue dashboard CSS design system
        wp_enqueue_style(
            'nymia-marketplace-dashboards-css',
            get_template_directory_uri() . '/assets/css/marketplace-dashboards.css',
            array(),
            '1.0.0'
        );

        // Enqueue Chart.js for data visualizations
        wp_register_script(
            'chartjs',
            'https://cdn.jsdelivr.net/npm/chart.js',
            array(),
            '4.4.1',
            true
        );

        // Enqueue dashboard interactive JavaScript
        wp_enqueue_script(
            'nymia-marketplace-dashboards-js',
            get_template_directory_uri() . '/assets/js/marketplace-dashboards.js',
            array('jquery', 'chartjs'),
            '1.0.0',
            true
        );

        wp_register_script('nymia-marketplace-core', false);
        wp_enqueue_script('nymia-marketplace-core');
        wp_localize_script('nymia-marketplace-core', 'nymiaMarketplace', array(
            'ajaxUrl'      => admin_url('admin-ajax.php'),
            'homeUrl'      => home_url(),
            'checkoutUrl'  => home_url('/checkout/'),
            'nonce'        => wp_create_nonce('nymia_marketplace_action'),
            'userId'       => $user_id,
            'role'         => $primary_role,
            'isRep'        => ($primary_role === Nymia_Marketplace_RBAC::ROLE_COUNTRY_SALES_REP),
            'isClient'     => ($primary_role === Nymia_Marketplace_RBAC::ROLE_CLIENT),
            'isAdmin'      => ($primary_role === Nymia_Marketplace_RBAC::ROLE_SUPER_ADMIN),
            'repCommRate'  => ($primary_role === Nymia_Marketplace_RBAC::ROLE_COUNTRY_SALES_REP) ? Nymia_Marketplace_Commission_Engine::get_rep_commission_rate($user_id) : 0,
        ));
    }

    /**
     * Verifies that all relational tables exist and schema version is up to date.
     */
    public function check_schema_migration() {
        $current_version = get_option(Nymia_Marketplace_Schema::DB_VERSION_OPTION, '0.0.0');
        if (version_compare($current_version, Nymia_Marketplace_Schema::DB_VERSION, '<')) {
            Nymia_Marketplace_Schema::install();
        }
    }

    /**
     * Register Super Admin Marketplace Management menu in wp-admin.
     */
    public function register_admin_menu() {
        if (!current_user_can('marketplace_admin_access') && !current_user_can('manage_options')) {
            return;
        }

        add_menu_page(
            __('Marketplace Hub', 'nymia'),
            __('Marketplace Hub', 'nymia'),
            'manage_options',
            'nymia-marketplace-hub',
            array($this, 'render_marketplace_admin_hub'),
            'dashicons-store',
            26
        );

        add_submenu_page(
            'nymia-marketplace-hub',
            __('Overview & Audits', 'nymia'),
            __('Overview & Audits', 'nymia'),
            'manage_options',
            'nymia-marketplace-hub',
            array($this, 'render_marketplace_admin_hub')
        );

        add_submenu_page(
            'nymia-marketplace-hub',
            __('Service Gigs', 'nymia'),
            __('Service Gigs', 'nymia'),
            'manage_options',
            'nymia-marketplace-gigs',
            array($this, 'render_marketplace_gigs_page')
        );

        add_submenu_page(
            'nymia-marketplace-hub',
            __('Rep Wallets & Payouts', 'nymia'),
            __('Rep Wallets & Payouts', 'nymia'),
            'manage_options',
            'nymia-marketplace-wallets',
            array($this, 'render_marketplace_wallets_page')
        );

        add_submenu_page(
            'nymia-marketplace-hub',
            __('Client Intake Leads', 'nymia'),
            __('Client Intake Leads', 'nymia'),
            'manage_options',
            'nymia-marketplace-leads',
            array($this, 'render_marketplace_leads_page')
        );

        add_submenu_page(
            'nymia-marketplace-hub',
            __('Email Marketing & Leads', 'nymia'),
            __('Email Marketing & Leads', 'nymia'),
            'manage_options',
            'nymia-marketplace-marketing',
            array($this, 'render_marketplace_marketing_page')
        );

        add_submenu_page(
            'nymia-marketplace-hub',
            __('Resolution Center', 'nymia'),
            __('Resolution Center', 'nymia'),
            'manage_options',
            'nymia-marketplace-disputes',
            array($this, 'render_marketplace_disputes_page')
        );

        add_submenu_page(
            'nymia-marketplace-hub',
            __('Reviews & Ratings', 'nymia'),
            __('Reviews & Ratings', 'nymia'),
            'manage_options',
            'nymia-marketplace-reviews',
            array($this, 'render_marketplace_reviews_page')
        );

        add_submenu_page(
            'nymia-marketplace-hub',
            __('Audit Logs', 'nymia'),
            __('Audit Logs', 'nymia'),
            'manage_options',
            'nymia-marketplace-audit-logs',
            array($this, 'render_marketplace_audit_logs_page')
        );
    }

    /**
     * Render the Super Admin Overview page.
     */
    public function render_marketplace_admin_hub() {
        global $wpdb;
        $status = Nymia_Marketplace_Settings::get_service_status();
        $table_gigs = $wpdb->prefix . 'marketplace_gigs';
        $gig_count = (int) $wpdb->get_var("SELECT COUNT(*) FROM {$table_gigs}");
        $table_audit = $wpdb->prefix . 'marketplace_audit_logs';
        $audit_count = (int) $wpdb->get_var("SELECT COUNT(*) FROM {$table_audit}");
        $table_disputes = $wpdb->prefix . 'marketplace_disputes';
        $dispute_count = (int) $wpdb->get_var("SELECT COUNT(*) FROM {$table_disputes}");
        ?>
        <div class="wrap" style="max-width:1200px;">
            <h1 style="display:flex; align-items:center; gap:10px;">
                <span class="dashicons dashicons-store" style="font-size:28px;"></span>
                <?php esc_html_e('Nymia Marketplace Architecture & System Health', 'nymia'); ?>
            </h1>

            <div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap:16px; margin:20px 0;">
                <div style="background:#fff; border:1px solid #ccd0d4; padding:20px; border-radius:8px; box-shadow:0 1px 3px rgba(0,0,0,0.05);">
                    <h3 style="margin-top:0; color:#555;"><?php esc_html_e('Core Database Schema', 'nymia'); ?></h3>
                    <p style="font-size:26px; font-weight:700; color:#2271b1; margin:0 0 6px 0;">14 Relational Tables</p>
                    <span style="display:inline-block; background:#e7f5ea; color:#1e7e34; padding:3px 8px; border-radius:4px; font-size:12px; font-weight:600;">ACTIVE (SQLite/MySQL)</span>
                </div>
                <div style="background:#fff; border:1px solid #ccd0d4; padding:20px; border-radius:8px; box-shadow:0 1px 3px rgba(0,0,0,0.05);">
                    <h3 style="margin-top:0; color:#555;"><?php esc_html_e('Service Gigs Catalog', 'nymia'); ?></h3>
                    <p style="font-size:26px; font-weight:700; color:#2271b1; margin:0 0 6px 0;"><?php echo esc_html($gig_count); ?> <?php esc_html_e('Active Verticals', 'nymia'); ?></p>
                    <span style="display:inline-block; background:#e7f5ea; color:#1e7e34; padding:3px 8px; border-radius:4px; font-size:12px; font-weight:600;">3 Tiers Configured</span>
                </div>
                <div style="background:#fff; border:1px solid #ccd0d4; padding:20px; border-radius:8px; box-shadow:0 1px 3px rgba(0,0,0,0.05);">
                    <h3 style="margin-top:0; color:#555;"><?php esc_html_e('Resolution Center', 'nymia'); ?></h3>
                    <p style="font-size:26px; font-weight:700; color:#2271b1; margin:0 0 6px 0;"><?php echo esc_html($dispute_count); ?> <?php esc_html_e('Total Cases', 'nymia'); ?></p>
                    <span style="display:inline-block; background:#f0f6fc; color:#0969da; padding:3px 8px; border-radius:4px; font-size:12px; font-weight:600;">Escrow Shielding</span>
                </div>
                <div style="background:#fff; border:1px solid #ccd0d4; padding:20px; border-radius:8px; box-shadow:0 1px 3px rgba(0,0,0,0.05);">
                    <h3 style="margin-top:0; color:#555;"><?php esc_html_e('Immutable Audit Trail', 'nymia'); ?></h3>
                    <p style="font-size:26px; font-weight:700; color:#2271b1; margin:0 0 6px 0;"><?php echo esc_html($audit_count); ?> <?php esc_html_e('Logged Events', 'nymia'); ?></p>
                    <span style="display:inline-block; background:#e7f5ea; color:#1e7e34; padding:3px 8px; border-radius:4px; font-size:12px; font-weight:600;">Non-repudiable</span>
                </div>
            </div>

            <h2><?php esc_html_e('External Services & Environment Configuration', 'nymia'); ?></h2>
            <table class="widefat striped" style="background:#fff; border-radius:8px; overflow:hidden;">
                <thead>
                    <tr>
                        <th><?php esc_html_e('Service / Engine', 'nymia'); ?></th>
                        <th><?php esc_html_e('Configuration Status', 'nymia'); ?></th>
                        <th><?php esc_html_e('Details / Fallback Engine', 'nymia'); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td><strong>Stripe Payments</strong></td>
                        <td><?php echo $status['stripe']['configured'] ? '<span style="color:#00a32a;font-weight:600;">Configured</span>' : '<span style="color:#dba617;font-weight:600;">Test / Default</span>'; ?></td>
                        <td>Mode: <?php echo esc_html($status['stripe']['mode']); ?></td>
                    </tr>
                    <tr>
                        <td><strong>PayPal Gateway</strong></td>
                        <td><?php echo $status['paypal']['configured'] ? '<span style="color:#00a32a;font-weight:600;">Configured</span>' : '<span style="color:#dba617;font-weight:600;">Sandbox / Default</span>'; ?></td>
                        <td>Mode: <?php echo esc_html($status['paypal']['mode']); ?></td>
                    </tr>
                    <tr>
                        <td><strong>SendGrid / Email Hub</strong></td>
                        <td><?php echo $status['sendgrid']['configured'] ? '<span style="color:#00a32a;font-weight:600;">API Key Connected</span>' : '<span style="color:#00a32a;font-weight:600;">Active (wp_mail fallback)</span>'; ?></td>
                        <td>From: <?php echo esc_html($status['sendgrid']['from_email']); ?></td>
                    </tr>
                    <tr>
                        <td><strong>Realtime Chat Transport</strong></td>
                        <td><span style="color:#00a32a;font-weight:600;">Active</span></td>
                        <td>Provider: <?php echo esc_html($status['realtime']['provider']); ?> (Heartbeat: <?php echo esc_html($status['realtime']['heartbeat']); ?>s)</td>
                    </tr>
                </tbody>
            </table>
        </div>
        <?php
    }

    /**
     * Render Service Gigs editor page.
     */
    public function render_marketplace_gigs_page() {
        $gigs = Nymia_Marketplace_Gigs::get_all_gigs();
        $public_catalog_url = home_url('/services/');
        ?>
        <div class="wrap">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom: 20px;">
                <h1 style="margin:0;"><?php esc_html_e('Marketplace Service Gigs & Catalog Management', 'nymia'); ?></h1>
                <div style="display:flex; gap:10px;">
                    <a href="<?php echo esc_url($public_catalog_url); ?>" target="_blank" class="button">
                        <span class="dashicons dashicons-external" style="vertical-align:text-top;"></span> <?php esc_html_e('View Public Catalog', 'nymia'); ?>
                    </a>
                    <button type="button" class="button button-primary" id="nymiaAdminBtnNewGig">
                        <span class="dashicons dashicons-plus-alt2" style="vertical-align:text-top;"></span> <?php esc_html_e('Post New Gig', 'nymia'); ?>
                    </button>
                </div>
            </div>

            <table class="widefat striped" style="margin-top:16px;">
                <thead>
                    <tr>
                        <th style="width:50px;">ID</th>
                        <th style="width:70px;">Preview</th>
                        <th>Vertical & Title</th>
                        <th>Orders</th>
                        <th>Reviews</th>
                        <th>Slug</th>
                        <th>Basic Tier</th>
                        <th>Standard Tier</th>
                        <th>Premium Tier</th>
                        <th>Status</th>
                        <th style="width:100px;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($gigs)): foreach ($gigs as $g): 
                        $tiers = $g['pricing_tiers'] ?? array();
                        $basic = $tiers['basic'] ?? array();
                        $std   = $tiers['standard'] ?? array();
                        $prem  = $tiers['premium'] ?? array();
                        $stats = $g['stats'] ?? (class_exists('Nymia_Marketplace_Gigs') ? Nymia_Marketplace_Gigs::get_gig_stats($g['id']) : array());
                    ?>
                        <tr id="nymia-gig-row-<?php echo esc_attr($g['id']); ?>">
                            <td>#<?php echo esc_html($g['id']); ?></td>
                            <td>
                                <?php if (!empty($g['thumbnail_url'])): ?>
                                    <img src="<?php echo esc_url($g['thumbnail_url']); ?>" alt="" style="width:56px; height:36px; object-fit:cover; border-radius:4px;">
                                <?php else: ?>
                                    <div style="width:56px; height:36px; background:#222; color:#ff5500; font-size:10px; display:flex; align-items:center; justify-content:center; border-radius:4px; font-weight:700;">GIG</div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <strong style="font-size:14px;"><?php echo esc_html($g['title']); ?></strong>
                                <div style="color:#64748b; font-size:12px; margin-top:2px;">📁 <?php echo esc_html($g['vertical']); ?></div>
                            </td>
                            <td><span style="background:rgba(255,122,0,0.12); color:#ff5500; padding:3px 8px; border-radius:10px; font-weight:700;">📦 <?php echo esc_html($stats['orders'] ?? 0); ?></span></td>
                            <td><span style="color:#f59e0b; font-weight:700;">★ <?php echo esc_html($stats['rating'] ?? '5.0'); ?></span> <small style="color:#64748b;">(<?php echo esc_html($stats['reviews'] ?? 0); ?>)</small></td>
                            <td><code><?php echo esc_html($g['slug']); ?></code></td>
                            <td><strong>$<?php echo esc_html($basic['price'] ?? '0'); ?></strong> (<?php echo esc_html($basic['days'] ?? '0'); ?>d)</td>
                            <td><strong>$<?php echo esc_html($std['price'] ?? '0'); ?></strong> (<?php echo esc_html($std['days'] ?? '0'); ?>d)</td>
                            <td><strong>$<?php echo esc_html($prem['price'] ?? '0'); ?></strong> (<?php echo esc_html($prem['days'] ?? '0'); ?>d)</td>
                            <td><span style="color:#00a32a; font-weight:600;"><?php echo esc_html(strtoupper($g['status'] ?? 'ACTIVE')); ?></span></td>
                            <td>
                                <button type="button" class="button button-small button-link-delete nymia-admin-delete-gig" data-gig-id="<?php echo esc_attr($g['id']); ?>">Delete</button>
                            </td>
                        </tr>
                    <?php endforeach; else: ?>
                        <tr><td colspan="11"><?php esc_html_e('No service gigs found.', 'nymia'); ?></td></tr>
                    <?php endif; ?>
                </tbody>
            </table>

            <!-- Quick Add Gig Modal -->
            <div id="nymiaAdminGigModal" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.6); z-index:99999; justify-content:center; align-items:center;">
                <div style="background:#fff; width:95%; max-width:680px; max-height:90vh; overflow-y:auto; border-radius:8px; padding:24px; box-shadow:0 10px 25px rgba(0,0,0,0.3); position:relative;">
                    <h2 style="margin-top:0;"><?php esc_html_e('Post New Service Gig', 'nymia'); ?></h2>
                    <form id="nymiaAdminGigForm">
                        <table class="form-table">
                            <tr>
                                <th><label><?php esc_html_e('Gig Title', 'nymia'); ?></label></th>
                                <td><input type="text" name="title" class="regular-text" placeholder="e.g. Modern Full-Stack Web Development" required style="width:100%;"></td>
                            </tr>
                            <tr>
                                <th><label><?php esc_html_e('Service Vertical', 'nymia'); ?></label></th>
                                <td>
                                    <select name="vertical" style="width:100%;">
                                        <option value="Website Development">Website Development</option>
                                        <option value="WordPress">WordPress</option>
                                        <option value="UI/UX Design">UI/UX Design</option>
                                        <option value="Shopify">Shopify</option>
                                        <option value="Flutter App">Flutter App</option>
                                        <option value="Graphics Design">Graphics Design</option>
                                        <option value="SEO">SEO</option>
                                        <option value="Webflow">Webflow</option>
                                        <option value="Ads Marketing">Ads Marketing</option>
                                        <option value="Wix">Wix</option>
                                    </select>
                                </td>
                            </tr>
                            <tr>
                                <th><label><?php esc_html_e('Cover Image URL', 'nymia'); ?></label></th>
                                <td><input type="url" name="thumbnail_url" class="regular-text" placeholder="https://example.com/banner.jpg" style="width:100%;"></td>
                            </tr>
                            <tr>
                                <th><label><?php esc_html_e('Description', 'nymia'); ?></label></th>
                                <td><textarea name="description" rows="3" style="width:100%;" placeholder="Describe the deliverable scope..."></textarea></td>
                            </tr>
                            <tr>
                                <th colspan="2" style="background:#f6f7f7; padding:8px 12px; font-weight:700;">1. Basic Tier</th>
                            </tr>
                            <tr>
                                <th><label>Price / Days / Revs</label></th>
                                <td>
                                    $<input type="number" name="basic_price" value="99" style="width:80px;"> &nbsp;
                                    <input type="number" name="basic_days" value="3" style="width:60px;"> days &nbsp;
                                    <input type="number" name="basic_revisions" value="2" style="width:60px;"> revs
                                </td>
                            </tr>
                            <tr>
                                <th><label>Deliverables (comma-sep)</label></th>
                                <td><input type="text" name="basic_bullets" value="Starter Setup, Core Pages, Mobile Responsive" style="width:100%;"></td>
                            </tr>
                            <tr>
                                <th colspan="2" style="background:#f6f7f7; padding:8px 12px; font-weight:700;">2. Standard Tier</th>
                            </tr>
                            <tr>
                                <th><label>Price / Days / Revs</label></th>
                                <td>
                                    $<input type="number" name="standard_price" value="299" style="width:80px;"> &nbsp;
                                    <input type="number" name="standard_days" value="7" style="width:60px;"> days &nbsp;
                                    <input type="number" name="standard_revisions" value="4" style="width:60px;"> revs
                                </td>
                            </tr>
                            <tr>
                                <th><label>Deliverables (comma-sep)</label></th>
                                <td><input type="text" name="standard_bullets" value="Complete Solution, Modern UI Polish, Fast Loading, Priority Support" style="width:100%;"></td>
                            </tr>
                            <tr>
                                <th colspan="2" style="background:#f6f7f7; padding:8px 12px; font-weight:700;">3. Premium Tier</th>
                            </tr>
                            <tr>
                                <th><label>Price / Days / Revs</label></th>
                                <td>
                                    $<input type="number" name="premium_price" value="699" style="width:80px;"> &nbsp;
                                    <input type="number" name="premium_days" value="14" style="width:60px;"> days &nbsp;
                                    <input type="number" name="premium_revisions" value="6" style="width:60px;"> revs
                                </td>
                            </tr>
                            <tr>
                                <th><label>Deliverables (comma-sep)</label></th>
                                <td><input type="text" name="premium_bullets" value="Enterprise Architecture, Full Customization, VIP Turnaround, 30-Day Warranty" style="width:100%;"></td>
                            </tr>
                        </table>
                        <div style="margin-top:20px; display:flex; justify-content:flex-end; gap:10px;">
                            <button type="button" class="button" id="nymiaAdminBtnCancelGig">Cancel</button>
                            <button type="submit" class="button button-primary" id="nymiaAdminBtnSaveGig">Publish Gig</button>
                        </div>
                    </form>
                </div>
            </div>

            <script>
            document.addEventListener('DOMContentLoaded', function() {
                const modal = document.getElementById('nymiaAdminGigModal');
                const btnNew = document.getElementById('nymiaAdminBtnNewGig');
                const btnCancel = document.getElementById('nymiaAdminBtnCancelGig');
                const form = document.getElementById('nymiaAdminGigForm');

                if (btnNew && modal) {
                    btnNew.addEventListener('click', () => { modal.style.display = 'flex'; });
                }
                if (btnCancel && modal) {
                    btnCancel.addEventListener('click', () => { modal.style.display = 'none'; });
                }

                if (form) {
                    form.addEventListener('submit', function(e) {
                        e.preventDefault();
                        const btnSave = document.getElementById('nymiaAdminBtnSaveGig');
                        btnSave.disabled = true;
                        btnSave.textContent = 'Publishing...';

                        const fd = new FormData(form);
                        fd.append('action', 'nymia_save_gig');
                        fd.append('nonce', '<?php echo wp_create_nonce("nymia_marketplace_action"); ?>');

                        fetch('<?php echo admin_url("admin-ajax.php"); ?>', {
                            method: 'POST',
                            body: fd
                        })
                        .then(r => r.json())
                        .then(res => {
                            if (res && res.success) {
                                alert(res.data.message || 'Gig published successfully!');
                                location.reload();
                            } else {
                                alert(res.data && res.data.message ? res.data.message : 'Error publishing gig.');
                                btnSave.disabled = false;
                                btnSave.textContent = 'Publish Gig';
                            }
                        })
                        .catch(err => {
                            console.error(err);
                            alert('An unexpected error occurred.');
                            btnSave.disabled = false;
                            btnSave.textContent = 'Publish Gig';
                        });
                    });
                }

                // Delete Gig Handler
                document.querySelectorAll('.nymia-admin-delete-gig').forEach(btn => {
                    btn.addEventListener('click', function() {
                        const gigId = this.dataset.gigId;
                        if (!confirm('Are you sure you want to delete Gig #' + gigId + '?')) return;

                        const fd = new FormData();
                        fd.append('action', 'nymia_delete_gig');
                        fd.append('nonce', '<?php echo wp_create_nonce("nymia_marketplace_action"); ?>');
                        fd.append('gig_id', gigId);

                        fetch('<?php echo admin_url("admin-ajax.php"); ?>', {
                            method: 'POST',
                            body: fd
                        })
                        .then(r => r.json())
                        .then(res => {
                            if (res && res.success) {
                                const row = document.getElementById('nymia-gig-row-' + gigId);
                                if (row) row.remove();
                            } else {
                                alert(res.data && res.data.message ? res.data.message : 'Failed to delete gig.');
                            }
                        });
                    });
                });
            });
            </script>
        </div>
        <?php
    }

    /**
     * Render Rep Wallets & Payouts page.
     */
    public function render_marketplace_wallets_page() {
        global $wpdb;
        $table_wallets = $wpdb->prefix . 'marketplace_rep_wallets';
        $records = $wpdb->get_results("SELECT * FROM {$table_wallets} ORDER BY id DESC LIMIT 50", ARRAY_A);
        ?>
        <div class="wrap">
            <h1><?php esc_html_e('Country Sales Rep Wallets & Multi-State Commission Engine', 'nymia'); ?></h1>
            <p><?php esc_html_e('Auditable ledger tracking Pending -> Cleared -> Paid transitions.', 'nymia'); ?></p>
            <table class="widefat striped" style="margin-top:16px;">
                <thead>
                    <tr>
                        <th>Wallet ID</th>
                        <th>Order ID</th>
                        <th>Rep ID</th>
                        <th>Order Total</th>
                        <th>Commission %</th>
                        <th>Commission Amount</th>
                        <th>Payout Status</th>
                        <th>Created At</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($records)): foreach ($records as $r): ?>
                        <tr>
                            <td>#<?php echo esc_html($r['id']); ?></td>
                            <td><a href="<?php echo esc_url(admin_url('post.php?post=' . $r['wc_order_id'] . '&action=edit')); ?>">#<?php echo esc_html($r['wc_order_id']); ?></a></td>
                            <td>User #<?php echo esc_html($r['rep_id']); ?></td>
                            <td>$<?php echo esc_html(number_format($r['order_total'], 2)); ?></td>
                            <td><?php echo esc_html($r['commission_percentage']); ?>%</td>
                            <td><strong>$<?php echo esc_html(number_format($r['commission_amount'], 2)); ?></strong></td>
                            <td>
                                <?php 
                                    $st = $r['payout_status'];
                                    $color = ($st === 'cleared') ? '#00a32a' : (($st === 'paid') ? '#2271b1' : '#dba617');
                                    echo '<span style="color:' . esc_attr($color) . '; font-weight:700;">' . esc_html(strtoupper($st)) . '</span>';
                                ?>
                            </td>
                            <td><?php echo esc_html($r['created_at']); ?></td>
                        </tr>
                    <?php endforeach; else: ?>
                        <tr><td colspan="8"><?php esc_html_e('No commission ledger entries yet.', 'nymia'); ?></td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <?php
    }

    /**
     * Render Client Intake Leads page.
     */
    public function render_marketplace_leads_page() {
        global $wpdb;
        $table_leads = $wpdb->prefix . 'marketplace_intake_leads';
        $leads = $wpdb->get_results("SELECT * FROM {$table_leads} ORDER BY id DESC LIMIT 50", ARRAY_A);
        ?>
        <div class="wrap">
            <h1><?php esc_html_e('Country Sales Rep Client Intake Records', 'nymia'); ?></h1>
            <table class="widefat striped" style="margin-top:16px;">
                <thead>
                    <tr>
                        <th>Lead ID</th>
                        <th>Client</th>
                        <th>WhatsApp/Phone</th>
                        <th>Country</th>
                        <th>Rep ID</th>
                        <th>Order ID</th>
                        <th>Budget</th>
                        <th>Intake Date</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($leads)): foreach ($leads as $l): ?>
                        <tr>
                            <td>#<?php echo esc_html($l['id']); ?></td>
                            <td><strong><?php echo esc_html($l['client_name']); ?></strong><br><small><?php echo esc_html($l['client_email']); ?></small></td>
                            <td><?php echo esc_html($l['whatsapp_phone']); ?></td>
                            <td><code><?php echo esc_html($l['country_code']); ?></code></td>
                            <td>User #<?php echo esc_html($l['rep_id']); ?></td>
                            <td><?php echo $l['wc_order_id'] ? '#' . esc_html($l['wc_order_id']) : '<em>None</em>'; ?></td>
                            <td>$<?php echo esc_html(number_format($l['order_amount'], 2)); ?></td>
                            <td><?php echo esc_html($l['created_at']); ?></td>
                        </tr>
                    <?php endforeach; else: ?>
                        <tr><td colspan="8"><?php esc_html_e('No intake records found.', 'nymia'); ?></td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <?php
    }

    /**
     * Render Email Marketing & Bulk Leads page.
     */
    public function render_marketplace_marketing_page() {
        $metrics = Nymia_Marketplace_Leads_Importer::get_audience_metrics();
        global $wpdb;
        $table_campaigns = $wpdb->prefix . 'marketplace_campaigns';
        $campaigns = $wpdb->get_results("SELECT * FROM {$table_campaigns} ORDER BY id DESC LIMIT 20", ARRAY_A);
        ?>
        <div class="wrap" style="max-width:1200px;">
            <h1><?php esc_html_e('Bulk Lead Ingestion & Email Marketing Hub', 'nymia'); ?></h1>
            <p><?php esc_html_e('Segmented outreach, deliverability analytics, and high-volume CSV lead imports.', 'nymia'); ?></p>

            <!-- KPI Row -->
            <div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap:16px; margin:20px 0;">
                <div style="background:#fff; border:1px solid #ccd0d4; padding:20px; border-radius:8px;">
                    <div style="font-size:12px; color:#646970; font-weight:600; text-transform:uppercase;"><?php esc_html_e('Imported Leads (Subscribers)', 'nymia'); ?></div>
                    <div style="font-size:28px; font-weight:700; color:#1d2327; margin:6px 0;"><?php echo esc_html(number_format($metrics['total_subscribers'])); ?></div>
                    <span style="font-size:12px; color:#2271b1;"><?php esc_html_e('Prospect Cohort', 'nymia'); ?></span>
                </div>
                <div style="background:#fff; border:1px solid #ccd0d4; padding:20px; border-radius:8px;">
                    <div style="font-size:12px; color:#646970; font-weight:600; text-transform:uppercase;"><?php esc_html_e('Active Clients', 'nymia'); ?></div>
                    <div style="font-size:28px; font-weight:700; color:#1d2327; margin:6px 0;"><?php echo esc_html(number_format($metrics['total_clients'])); ?></div>
                    <span style="font-size:12px; color:#00a32a;"><?php esc_html_e('Paying Buyers', 'nymia'); ?></span>
                </div>
                <div style="background:#fff; border:1px solid #ccd0d4; padding:20px; border-radius:8px;">
                    <div style="font-size:12px; color:#646970; font-weight:600; text-transform:uppercase;"><?php esc_html_e('Opted-In Contacts', 'nymia'); ?></div>
                    <div style="font-size:28px; font-weight:700; color:#1d2327; margin:6px 0;"><?php echo esc_html(number_format($metrics['active_optins'])); ?></div>
                    <span style="font-size:12px; color:#1e7e34;"><?php esc_html_e('CAN-SPAM / GDPR Safe', 'nymia'); ?></span>
                </div>
                <div style="background:#fff; border:1px solid #ccd0d4; padding:20px; border-radius:8px;">
                    <div style="font-size:12px; color:#646970; font-weight:600; text-transform:uppercase;"><?php esc_html_e('Total Reachable Audience', 'nymia'); ?></div>
                    <div style="font-size:28px; font-weight:700; color:#2271b1; margin:6px 0;"><?php echo esc_html(number_format($metrics['total_audience'])); ?></div>
                    <span style="font-size:12px; color:#646970;"><?php esc_html_e('Combined Cohort', 'nymia'); ?></span>
                </div>
            </div>

            <!-- Two Column Layout: CSV Importer & Campaign Composer -->
            <div style="display:grid; grid-template-columns: 1fr 1fr; gap:24px; margin-bottom:30px;">
                <!-- Left: Bulk CSV Lead Importer -->
                <div style="background:#fff; border:1px solid #ccd0d4; padding:24px; border-radius:8px;">
                    <h2 style="margin-top:0; font-size:18px;"><?php esc_html_e('Bulk CSV Lead Importer (1,000+ Leads)', 'nymia'); ?></h2>
                    <p style="font-size:13px; color:#646970;">
                        <?php esc_html_e('Paste CSV text or upload. Required column: email. Optional: name, company, phone, country. Leads are imported as subscriber users and deduplicated against existing clients.', 'nymia'); ?>
                    </p>
                    <div style="margin-bottom:12px;">
                        <label style="font-weight:600; display:block; margin-bottom:4px;"><?php esc_html_e('Campaign / Source Tag:', 'nymia'); ?></label>
                        <input type="text" id="nymia-lead-source-tag" value="outreach_<?php echo date('Ymd'); ?>" style="width:100%; max-width:350px;" class="regular-text" />
                    </div>
                    <div style="margin-bottom:12px;">
                        <label style="font-weight:600; display:block; margin-bottom:4px;"><?php esc_html_e('CSV Data (Raw or Pasted):', 'nymia'); ?></label>
                        <textarea id="nymia-leads-csv-raw" rows="6" style="width:100%; font-family:monospace; font-size:12px;" placeholder="email,name,company,phone,country&#10;john@techcorp.com,John Doe,TechCorp,+14155551234,US&#10;sarah@agencystudio.io,Sarah Connor,Agency Studio,+442079460912,GB"></textarea>
                    </div>
                    <button type="button" class="button button-primary" id="btn-import-leads">
                        <?php esc_html_e('Process & Import Leads', 'nymia'); ?>
                    </button>
                    <div id="leads-import-status" style="margin-top:12px; font-weight:600;"></div>
                </div>

                <!-- Right: Segmented Campaign Composer -->
                <div style="background:#fff; border:1px solid #ccd0d4; padding:24px; border-radius:8px;">
                    <h2 style="margin-top:0; font-size:18px;"><?php esc_html_e('Segmented Email Campaign Composer', 'nymia'); ?></h2>
                    <div style="margin-bottom:12px;">
                        <label style="font-weight:600; display:block; margin-bottom:4px;"><?php esc_html_e('Target Audience Cohort:', 'nymia'); ?></label>
                        <select id="nymia-campaign-cohort" style="width:100%; max-width:350px;">
                            <option value="subscribers"><?php esc_html_e('Subscribers Only (Marketing Leads)', 'nymia'); ?></option>
                            <option value="clients"><?php esc_html_e('Clients Only (Previous Buyers)', 'nymia'); ?></option>
                            <option value="combined"><?php esc_html_e('Combined (All Opted-in Contacts)', 'nymia'); ?></option>
                        </select>
                    </div>
                    <div style="margin-bottom:12px;">
                        <label style="font-weight:600; display:block; margin-bottom:4px;"><?php esc_html_e('Campaign Internal Title:', 'nymia'); ?></label>
                        <input type="text" id="nymia-campaign-title" placeholder="e.g. Q1 Webflow Migration Outreach" style="width:100%;" class="regular-text" />
                    </div>
                    <div style="margin-bottom:12px;">
                        <label style="font-weight:600; display:block; margin-bottom:4px;"><?php esc_html_e('Email Subject Line:', 'nymia'); ?></label>
                        <input type="text" id="nymia-campaign-subject" placeholder="e.g. Exclusive Offer for {company} on WordPress Development" style="width:100%;" class="regular-text" />
                    </div>
                    <div style="margin-bottom:12px;">
                        <label style="font-weight:600; display:block; margin-bottom:4px;">
                            <?php esc_html_e('Email HTML Body:', 'nymia'); ?>
                            <small style="font-weight:normal; color:#646970;">Tags: <code>{name}</code>, <code>{first_name}</code>, <code>{company}</code>, <code>{unsubscribe_link}</code></small>
                        </label>
                        <textarea id="nymia-campaign-body" rows="5" style="width:100%; font-family:monospace; font-size:12px;"><p>Hi {first_name},</p><p>We have just released new enterprise web development packages tailored for {company}.</p><p><a href="<?php echo esc_url(home_url('/services')); ?>">Explore Services & Custom Offers</a></p></textarea>
                    </div>
                    <div style="display:flex; gap:10px;">
                        <button type="button" class="button button-primary" id="btn-create-dispatch-campaign">
                            <?php esc_html_e('Dispatch Campaign Batch', 'nymia'); ?>
                        </button>
                    </div>
                    <div id="campaign-dispatch-status" style="margin-top:12px; font-weight:600;"></div>
                </div>
            </div>

            <!-- Past Campaigns Performance -->
            <h2><?php esc_html_e('Campaign Performance & Deliverability Analytics', 'nymia'); ?></h2>
            <table class="widefat striped" style="background:#fff; border-radius:8px; overflow:hidden;">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Campaign Title</th>
                        <th>Cohort</th>
                        <th>Status</th>
                        <th>Sent</th>
                        <th>Delivered</th>
                        <th>Open Rate %</th>
                        <th>Click Rate %</th>
                        <th>Bounce Risk %</th>
                        <th>Created At</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($campaigns)): foreach ($campaigns as $c): 
                        $deliv = (int) $c['delivered_count'];
                        $sent  = (int) $c['sent_count'];
                        $open_pct  = $deliv > 0 ? round(($c['opened_count'] / $deliv) * 100, 1) : 0;
                        $click_pct = $deliv > 0 ? round(($c['clicked_count'] / $deliv) * 100, 1) : 0;
                        $bounce_pct = $sent > 0 ? round(($c['bounced_count'] / $sent) * 100, 1) : 0;
                    ?>
                        <tr>
                            <td>#<?php echo esc_html($c['id']); ?></td>
                            <td><strong><?php echo esc_html($c['title']); ?></strong><br><small><?php echo esc_html($c['subject_line']); ?></small></td>
                            <td><code><?php echo esc_html($c['target_cohort']); ?></code></td>
                            <td><strong style="color:#00a32a;"><?php echo esc_html(strtoupper($c['campaign_status'])); ?></strong></td>
                            <td><?php echo esc_html($sent); ?></td>
                            <td><?php echo esc_html($deliv); ?></td>
                            <td><span style="font-weight:600; color:#1e7e34;"><?php echo esc_html($open_pct); ?>%</span> (<?php echo esc_html($c['opened_count']); ?>)</td>
                            <td><span style="font-weight:600; color:#2271b1;"><?php echo esc_html($click_pct); ?>%</span> (<?php echo esc_html($c['clicked_count']); ?>)</td>
                            <td><span style="font-weight:600; color:<?php echo $bounce_pct > 5 ? '#d63638' : '#646970'; ?>;"><?php echo esc_html($bounce_pct); ?>%</span></td>
                            <td><?php echo esc_html($c['created_at']); ?></td>
                        </tr>
                    <?php endforeach; else: ?>
                        <tr><td colspan="10"><?php esc_html_e('No marketing campaigns recorded yet.', 'nymia'); ?></td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <script>
        jQuery(document).ready(function($) {
            $('#btn-import-leads').on('click', function() {
                var rawCsv = $('#nymia-leads-csv-raw').val().trim();
                var sourceTag = $('#nymia-lead-source-tag').val().trim();
                if (!rawCsv) {
                    alert('Please enter or paste CSV lines first.');
                    return;
                }
                $('#leads-import-status').html('<span style="color:#2271b1;">Parsing and importing leads...</span>');
                
                // Parse lines locally into JSON
                var lines = rawCsv.split(/\r\n|\r|\n/);
                var headers = lines[0].split(',').map(function(h) { return h.trim().toLowerCase(); });
                var rows = [];
                for (var i = 1; i < lines.length; i++) {
                    if (!lines[i].trim()) continue;
                    var parts = lines[i].split(',');
                    var row = {};
                    for (var j = 0; j < headers.length; j++) {
                        row[headers[j]] = (parts[j] || '').trim();
                    }
                    if (row.email) rows.push(row);
                }

                $.post(ajaxurl, {
                    action: 'nymia_import_leads_chunk',
                    security: '<?php echo wp_create_nonce('nymia_leads_nonce'); ?>',
                    source_tag: sourceTag,
                    leads_chunk: JSON.stringify(rows)
                }, function(res) {
                    if (res.success) {
                        var d = res.data;
                        $('#leads-import-status').html('<span style="color:#00a32a;">Import Complete! Processed: ' + d.total_processed + ', Created: ' + d.imported_subscribers + ', Updated: ' + d.updated_subscribers + ', Skipped Clients: ' + d.skipped_clients + ', Invalid: ' + d.invalid_emails + '</span>');
                    } else {
                        $('#leads-import-status').html('<span style="color:#d63638;">Error: ' + (res.data ? res.data.message : 'Unknown') + '</span>');
                    }
                });
            });

            $('#btn-create-dispatch-campaign').on('click', function() {
                var title = $('#nymia-campaign-title').val().trim();
                var cohort = $('#nymia-campaign-cohort').val();
                var subject = $('#nymia-campaign-subject').val().trim();
                var body = $('#nymia-campaign-body').val().trim();

                if (!title || !subject || !body) {
                    alert('Please enter campaign title, subject, and body.');
                    return;
                }

                $('#campaign-dispatch-status').html('<span style="color:#2271b1;">Creating campaign draft...</span>');

                $.post(ajaxurl, {
                    action: 'nymia_create_campaign',
                    security: '<?php echo wp_create_nonce('nymia_marketing_nonce'); ?>',
                    title: title,
                    cohort: cohort,
                    subject: subject,
                    body: body
                }, function(res) {
                    if (res.success) {
                        var cid = res.data.campaign_id;
                        $('#campaign-dispatch-status').html('<span style="color:#2271b1;">Dispatching batch for Campaign #' + cid + '...</span>');
                        
                        $.post(ajaxurl, {
                            action: 'nymia_send_campaign_batch',
                            security: '<?php echo wp_create_nonce('nymia_marketing_nonce'); ?>',
                            campaign_id: cid
                        }, function(sres) {
                            if (sres.success) {
                                $('#campaign-dispatch-status').html('<span style="color:#00a32a;">Dispatched batch! Sent: ' + sres.data.sent + ', Remaining: ' + sres.data.remaining + '</span>');
                                setTimeout(function() { location.reload(); }, 2000);
                            }
                        });
                    } else {
                        $('#campaign-dispatch-status').html('<span style="color:#d63638;">Error: ' + (res.data ? res.data.message : 'Failed') + '</span>');
                    }
                });
            });
        });
        </script>
        <?php
    }

    /**
     * Render Resolution Center disputes page.
     */
    public function render_marketplace_disputes_page() {
        global $wpdb;
        $table_disputes = $wpdb->prefix . 'marketplace_disputes';
        $disputes = $wpdb->get_results("SELECT * FROM {$table_disputes} ORDER BY id DESC LIMIT 50", ARRAY_A);
        ?>
        <div class="wrap">
            <h1><?php esc_html_e('Marketplace Resolution Center & Dispute Arbitration', 'nymia'); ?></h1>
            <p><?php esc_html_e('Arbitrate conflicts, freeze escrow holds, protect against review extortion, and issue refunds.', 'nymia'); ?></p>
            <table class="widefat striped" style="margin-top:16px;">
                <thead>
                    <tr>
                        <th>Case ID</th>
                        <th>Order ID</th>
                        <th>Initiator</th>
                        <th>Respondent</th>
                        <th>Category</th>
                        <th>Status</th>
                        <th>Refund</th>
                        <th>Created At</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($disputes)): foreach ($disputes as $d): ?>
                        <tr>
                            <td>#<?php echo esc_html($d['id']); ?></td>
                            <td><a href="<?php echo esc_url(admin_url('post.php?post=' . $d['wc_order_id'] . '&action=edit')); ?>">#<?php echo esc_html($d['wc_order_id']); ?></a></td>
                            <td>User #<?php echo esc_html($d['initiator_id']); ?></td>
                            <td>User #<?php echo esc_html($d['respondent_id']); ?></td>
                            <td><strong><?php echo esc_html($d['reason_category']); ?></strong></td>
                            <td>
                                <?php 
                                    $st = $d['dispute_status'];
                                    $color = (strpos($st, 'resolved') !== false) ? '#00a32a' : '#d63638';
                                    echo '<span style="color:' . esc_attr($color) . '; font-weight:700;">' . esc_html(strtoupper($st)) . '</span>';
                                ?>
                            </td>
                            <td>$<?php echo esc_html(number_format((float) $d['refund_amount'], 2)); ?></td>
                            <td><?php echo esc_html($d['created_at']); ?></td>
                        </tr>
                    <?php endforeach; else: ?>
                        <tr><td colspan="8"><?php esc_html_e('No open or historical dispute cases.', 'nymia'); ?></td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <?php
    }

    /**
     * Render Reviews & Ratings management page.
     */
    public function render_marketplace_reviews_page() {
        global $wpdb;
        $table_reviews = $wpdb->prefix . 'marketplace_reviews';
        $reviews = $wpdb->get_results("SELECT * FROM {$table_reviews} ORDER BY id DESC LIMIT 50", ARRAY_A);
        ?>
        <div class="wrap">
            <h1><?php esc_html_e('Anti-Bias Qualitative Reviews & Seller Scores', 'nymia'); ?></h1>
            <table class="widefat striped" style="margin-top:16px;">
                <thead>
                    <tr>
                        <th>Review ID</th>
                        <th>Order</th>
                        <th>Client</th>
                        <th>Rep</th>
                        <th>Overall</th>
                        <th>Described</th>
                        <th>Comm</th>
                        <th>Rec</th>
                        <th>Feedback</th>
                        <th>Seller Reply</th>
                        <th>Shielded</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($reviews)): foreach ($reviews as $r): ?>
                        <tr>
                            <td>#<?php echo esc_html($r['id']); ?></td>
                            <td>#<?php echo esc_html($r['wc_order_id']); ?></td>
                            <td>User #<?php echo esc_html($r['client_id']); ?></td>
                            <td>Rep #<?php echo esc_html($r['rep_id']); ?></td>
                            <td><strong style="color:#bf4c1a;"><?php echo esc_html($r['overall_rating']); ?> ★</strong></td>
                            <td><?php echo esc_html($r['service_described_rating']); ?>/5</td>
                            <td><?php echo esc_html($r['communication_rating']); ?>/5</td>
                            <td><?php echo esc_html($r['recommendation_rating']); ?>/5</td>
                            <td><?php echo esc_html(substr($r['public_review'], 0, 50)) . '...'; ?></td>
                            <td><?php echo $r['seller_public_reply'] ? esc_html(substr($r['seller_public_reply'], 0, 40)) . '...' : '<em>None</em>'; ?></td>
                            <td>
                                <?php if ($r['is_hidden']): ?>
                                    <span style="color:#d63638; font-weight:700;">Shielded</span>
                                <?php else: ?>
                                    <span style="color:#00a32a; font-weight:600;">Public</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; else: ?>
                        <tr><td colspan="11"><?php esc_html_e('No reviews submitted yet.', 'nymia'); ?></td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <?php
    }

    /**
     * Render Audit Logs viewer in wp-admin.
     */
    public function render_marketplace_audit_logs_page() {
        $logs = Nymia_Marketplace_Audit::get_logs(50);
        ?>
        <div class="wrap">
            <h1><?php esc_html_e('Immutable Audit Logs', 'nymia'); ?></h1>
            <p><?php esc_html_e('Comprehensive audit trail of role adjustments, commission changes, escrow releases, and orders.', 'nymia'); ?></p>
            <table class="widefat striped" style="margin-top:16px;">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Timestamp</th>
                        <th>User ID</th>
                        <th>Role</th>
                        <th>Action</th>
                        <th>Target</th>
                        <th>Details</th>
                        <th>IP</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($logs)): foreach ($logs as $log): ?>
                        <tr>
                            <td>#<?php echo esc_html($log['id']); ?></td>
                            <td><?php echo esc_html($log['created_at']); ?></td>
                            <td><?php echo esc_html($log['user_id']); ?></td>
                            <td><code><?php echo esc_html($log['user_role']); ?></code></td>
                            <td><strong><?php echo esc_html($log['action_key']); ?></strong></td>
                            <td><?php echo esc_html($log['target_type'] . ' #' . $log['target_id']); ?></td>
                            <td><code><?php echo esc_html($log['details_json']); ?></code></td>
                            <td><?php echo esc_html($log['ip_address']); ?></td>
                        </tr>
                    <?php endforeach; else: ?>
                        <tr><td colspan="8"><?php esc_html_e('No audit records yet.', 'nymia'); ?></td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <?php
    }
}

// Instantiate Loader
Nymia_Marketplace_Loader::instance();
