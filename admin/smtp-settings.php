<?php
/**
 * Nymia SMTP & Email Settings Page
 *
 * Provides full SMTP configuration and test email delivery capability.
 *
 * @package Nymia
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Render SMTP Settings Admin Page
 */
function nymia_smtp_settings_page() {
    if (!current_user_can('manage_options')) {
        wp_die(esc_html__('You do not have sufficient permissions to access this page.', 'nymia'));
    }

    $saved = false;
    if (isset($_POST['nymia_save_smtp_settings']) && check_admin_referer('nymia_smtp_settings_action', 'nymia_smtp_nonce')) {
        $enabled = isset($_POST['nymia_smtp_enabled']) ? '1' : '0';
        $host = sanitize_text_field($_POST['nymia_smtp_host'] ?? '');
        $port = intval($_POST['nymia_smtp_port'] ?? 587);
        $encryption = sanitize_key($_POST['nymia_smtp_encryption'] ?? 'tls');
        $auth = isset($_POST['nymia_smtp_auth']) ? '1' : '0';
        $username = sanitize_text_field($_POST['nymia_smtp_username'] ?? '');
        $from_email = sanitize_email($_POST['nymia_smtp_from_email'] ?? '');
        $from_name = sanitize_text_field($_POST['nymia_smtp_from_name'] ?? '');

        update_option('nymia_smtp_enabled', $enabled);
        update_option('nymia_smtp_host', $host);
        update_option('nymia_smtp_port', $port);
        update_option('nymia_smtp_encryption', $encryption);
        update_option('nymia_smtp_auth', $auth);
        update_option('nymia_smtp_username', $username);
        update_option('nymia_smtp_from_email', $from_email);
        update_option('nymia_smtp_from_name', $from_name);

        // Only update password if a new one was provided
        if (!empty($_POST['nymia_smtp_password'])) {
            update_option('nymia_smtp_password', trim(wp_unslash($_POST['nymia_smtp_password'])));
        }

        $saved = true;
    }

    $enabled = get_option('nymia_smtp_enabled', '0');
    $host = get_option('nymia_smtp_host', '');
    $port = get_option('nymia_smtp_port', 587);
    $encryption = get_option('nymia_smtp_encryption', 'tls');
    $auth = get_option('nymia_smtp_auth', '1');
    $username = get_option('nymia_smtp_username', '');
    $password = get_option('nymia_smtp_password', '');
    $from_email = get_option('nymia_smtp_from_email', get_option('admin_email'));
    $from_name = get_option('nymia_smtp_from_name', get_bloginfo('name'));

    if (function_exists('nymia_render_admin_settings_styles')) {
        nymia_render_admin_settings_styles();
    }
    ?>
    <div class="wrap nymia-stripe-wrap nymia-smtp-settings">
        <div class="nymia-stripe-header">
            <div>
                <h1><?php esc_html_e('SMTP & Email Delivery Settings', 'nymia'); ?></h1>
                <p><?php esc_html_e('Configure custom SMTP credentials so signup verification codes, notifications, and alerts are reliably delivered without getting lost or marked as spam.', 'nymia'); ?></p>
            </div>
        </div>

        <?php if ($saved): ?>
            <div class="notice notice-success is-dismissible" style="margin: 15px 0 25px;">
                <p><strong><?php esc_html_e('SMTP settings saved successfully!', 'nymia'); ?></strong></p>
            </div>
        <?php endif; ?>

        <nav class="nymia-dashboard-nav">
            <a href="?page=nymia-theme-settings"><?php esc_html_e('Dashboard Overview', 'nymia'); ?></a>
            <a href="?page=nymia-general-settings"><?php esc_html_e('General Settings', 'nymia'); ?></a>
            <a class="active" href="?page=nymia-smtp-settings"><?php esc_html_e('SMTP Email', 'nymia'); ?></a>
            <a href="?page=nymia-social-login-settings"><?php esc_html_e('Social Login', 'nymia'); ?></a>
            <a href="?page=nymia-zegocloud-settings"><?php esc_html_e('ZEGO Cloud', 'nymia'); ?></a>
            <a href="?page=nymia-stripe-settings"><?php esc_html_e('Stripe Payments', 'nymia'); ?></a>
        </nav>

        <div class="nymia-grid nymia-stripe-grid">
            <!-- SMTP Configuration Form -->
            <form method="post" action="" class="nymia-smtp-form">
                <?php wp_nonce_field('nymia_smtp_settings_action', 'nymia_smtp_nonce'); ?>
                <input type="hidden" name="nymia_save_smtp_settings" value="1">

                <section class="nymia-card">
                    <header class="nymia-card-header">
                        <h2><?php esc_html_e('SMTP Server Configuration', 'nymia'); ?></h2>
                        <p><?php esc_html_e('Route all outgoing WordPress emails through a dedicated SMTP relay server (Gmail, SendGrid, Mailgun, Brevo, AWS SES, or custom host).', 'nymia'); ?></p>
                    </header>

                    <div class="nymia-form-field">
                        <label class="nymia-toggle">
                            <input type="checkbox" name="nymia_smtp_enabled" id="nymia_smtp_enabled" value="1" <?php checked($enabled, '1'); ?>>
                            <span><strong><?php esc_html_e('Enable SMTP Delivery', 'nymia'); ?></strong></span>
                        </label>
                        <p class="description"><?php esc_html_e('When checked, all emails sent via wp_mail() will use these SMTP credentials instead of the default PHP mail() function.', 'nymia'); ?></p>
                    </div>

                    <div class="nymia-form-field">
                        <label for="nymia_smtp_host"><?php esc_html_e('SMTP Host / Server', 'nymia'); ?></label>
                        <input type="text" id="nymia_smtp_host" name="nymia_smtp_host" class="regular-text" placeholder="e.g. smtp.gmail.com or smtp.mailgun.org" value="<?php echo esc_attr($host); ?>">
                    </div>

                    <div style="display: flex; gap: 15px; flex-wrap: wrap;">
                        <div class="nymia-form-field" style="flex: 1; min-width: 140px;">
                            <label for="nymia_smtp_port"><?php esc_html_e('SMTP Port', 'nymia'); ?></label>
                            <input type="number" id="nymia_smtp_port" name="nymia_smtp_port" class="small-text" style="width: 100%;" placeholder="587" value="<?php echo esc_attr($port); ?>">
                            <p class="description"><?php esc_html_e('Common: 587 (TLS), 465 (SSL), 25', 'nymia'); ?></p>
                        </div>

                        <div class="nymia-form-field" style="flex: 1; min-width: 160px;">
                            <label for="nymia_smtp_encryption"><?php esc_html_e('Encryption Type', 'nymia'); ?></label>
                            <select id="nymia_smtp_encryption" name="nymia_smtp_encryption" style="width: 100%; padding: 6px 10px;">
                                <option value="tls" <?php selected($encryption, 'tls'); ?>>TLS (Recommended)</option>
                                <option value="ssl" <?php selected($encryption, 'ssl'); ?>>SSL</option>
                                <option value="none" <?php selected($encryption, 'none'); ?>>None / Plain</option>
                            </select>
                        </div>
                    </div>

                    <div class="nymia-form-field">
                        <label class="nymia-toggle">
                            <input type="checkbox" name="nymia_smtp_auth" id="nymia_smtp_auth" value="1" <?php checked($auth, '1'); ?>>
                            <span><?php esc_html_e('SMTP Authentication Required (Username & Password)', 'nymia'); ?></span>
                        </label>
                    </div>

                    <div class="nymia-form-field">
                        <label for="nymia_smtp_username"><?php esc_html_e('SMTP Username / Email', 'nymia'); ?></label>
                        <input type="text" id="nymia_smtp_username" name="nymia_smtp_username" class="regular-text" placeholder="e.g. your-email@gmail.com" value="<?php echo esc_attr($username); ?>" autocomplete="off">
                    </div>

                    <div class="nymia-form-field">
                        <label for="nymia_smtp_password"><?php esc_html_e('SMTP Password / App Password', 'nymia'); ?></label>
                        <div style="position: relative; max-width: 350px;">
                            <input type="password" id="nymia_smtp_password" name="nymia_smtp_password" class="regular-text" style="width: 100%; padding-right: 40px;" placeholder="<?php echo !empty($password) ? '••••••••••••••••' : 'Enter SMTP password'; ?>" autocomplete="new-password">
                            <button type="button" id="toggleSmtpPass" style="position: absolute; right: 8px; top: 50%; transform: translateY(-50%); background: none; border: none; cursor: pointer; color: #666;" title="Show/Hide Password">👁</button>
                        </div>
                        <p class="description"><?php esc_html_e('For Gmail, use a 16-character Google "App Password" rather than your normal account password.', 'nymia'); ?></p>
                    </div>
                </section>

                <section class="nymia-card" style="margin-top: 20px;">
                    <header class="nymia-card-header">
                        <h2><?php esc_html_e('Sender Identity', 'nymia'); ?></h2>
                        <p><?php esc_html_e('Configure the sender name and email displayed in user inboxes.', 'nymia'); ?></p>
                    </header>

                    <div class="nymia-form-field">
                        <label for="nymia_smtp_from_email"><?php esc_html_e('From Email Address', 'nymia'); ?></label>
                        <input type="email" id="nymia_smtp_from_email" name="nymia_smtp_from_email" class="regular-text" placeholder="aanursoft@gmail.com" value="<?php echo esc_attr($from_email); ?>">
                    </div>

                    <div class="nymia-form-field">
                        <label for="nymia_smtp_from_name"><?php esc_html_e('From Name', 'nymia'); ?></label>
                        <input type="text" id="nymia_smtp_from_name" name="nymia_smtp_from_name" class="regular-text" placeholder="Aanur" value="<?php echo esc_attr($from_name); ?>">
                    </div>
                </section>

                <div style="margin-top: 20px;">
                    <button type="submit" class="button button-primary nymia-primary-btn" style="padding: 10px 24px; height: auto; font-size: 15px;"><?php esc_html_e('Save SMTP Settings', 'nymia'); ?></button>
                </div>
            </form>

            <!-- Test Email Delivery Card -->
            <section class="nymia-card" style="height: fit-content;">
                <header class="nymia-card-header">
                    <h2><?php esc_html_e('Test Email Delivery', 'nymia'); ?></h2>
                    <p><?php esc_html_e('Verify whether your SMTP configuration can successfully deliver emails to an actual inbox.', 'nymia'); ?></p>
                </header>

                <div class="nymia-form-field">
                    <label for="nymia_test_email_recipient"><?php esc_html_e('Send Test Email To:', 'nymia'); ?></label>
                    <input type="email" id="nymia_test_email_recipient" class="regular-text" style="width: 100%; margin-bottom: 12px;" placeholder="recipient@example.com" value="<?php echo esc_attr(wp_get_current_user()->user_email); ?>">
                    <button type="button" id="nymia_send_test_email_btn" class="button button-secondary" style="padding: 6px 18px; font-weight: 600;">
                        <?php esc_html_e('Send Test Email Now', 'nymia'); ?>
                    </button>
                    <span id="nymia_test_email_spinner" class="spinner" style="float: none; margin-top: 0; vertical-align: middle;"></span>
                </div>

                <div id="nymia_test_email_result" style="display: none; margin-top: 20px; padding: 14px; border-radius: 8px; font-size: 13px; line-height: 1.6;"></div>

                <div style="margin-top: 25px; border-top: 1px solid rgba(255,255,255,0.08); padding-top: 15px;">
                    <h3 style="font-size: 14px; margin-bottom: 8px;"><?php esc_html_e('Common SMTP Host Settings:', 'nymia'); ?></h3>
                    <ul class="nymia-guide-list" style="font-size: 12px; color: #a0a0a0;">
                        <li><strong>Gmail:</strong> smtp.gmail.com | Port: 587 (TLS) or 465 (SSL) | Use App Password</li>
                        <li><strong>Brevo (Sendinblue):</strong> smtp-relay.brevo.com | Port: 587</li>
                        <li><strong>Mailgun:</strong> smtp.mailgun.org | Port: 587</li>
                        <li><strong>SendGrid:</strong> smtp.sendgrid.net | Port: 587 | User: apikey</li>
                    </ul>
                </div>
            </section>
        </div>
    </div>

    <script>
    jQuery(document).ready(function($) {
        // Toggle password visibility
        $('#toggleSmtpPass').on('click', function(e) {
            e.preventDefault();
            const passInput = $('#nymia_smtp_password');
            const type = passInput.attr('type') === 'password' ? 'text' : 'password';
            passInput.attr('type', type);
        });

        // AJAX Send Test Email
        $('#nymia_send_test_email_btn').on('click', function(e) {
            e.preventDefault();
            const recipient = $('#nymia_test_email_recipient').val().trim();
            const resultBox = $('#nymia_test_email_result');
            const spinner = $('#nymia_test_email_spinner');
            const btn = $(this);

            if (!recipient) {
                alert('Please enter a recipient email address.');
                return;
            }

            btn.prop('disabled', true);
            spinner.addClass('is-active');
            resultBox.hide().empty();

            $.ajax({
                url: ajaxurl,
                type: 'POST',
                data: {
                    action: 'nymia_send_test_email',
                    recipient: recipient,
                    nonce: '<?php echo esc_js(wp_create_nonce('nymia_send_test_email_nonce')); ?>'
                },
                success: function(response) {
                    spinner.removeClass('is-active');
                    btn.prop('disabled', false);
                    resultBox.show();

                    if (response.success) {
                        resultBox.css({
                            'background': 'rgba(40, 167, 69, 0.15)',
                            'border': '1px solid #28a745',
                            'color': '#28a745'
                        }).html('<strong>✓ Success!</strong> ' + (response.data.message || 'Test email was delivered successfully! Check your inbox or spam folder.'));
                    } else {
                        resultBox.css({
                            'background': 'rgba(220, 53, 69, 0.15)',
                            'border': '1px solid #dc3545',
                            'color': '#dc3545'
                        }).html('<strong>✕ Delivery Failed:</strong><br>' + (response.data.message || 'Unknown error occurred.') + (response.data.debug ? '<pre style="margin-top:10px; padding:10px; background:#111; color:#eee; border-radius:4px; max-height:200px; overflow:auto;">' + response.data.debug + '</pre>' : ''));
                    }
                },
                error: function(xhr, status, error) {
                    spinner.removeClass('is-active');
                    btn.prop('disabled', false);
                    resultBox.show().css({
                        'background': 'rgba(220, 53, 69, 0.15)',
                        'border': '1px solid #dc3545',
                        'color': '#dc3545'
                    }).html('<strong>✕ Server Error:</strong> ' + error);
                }
            });
        });
    });
    </script>
    <?php
}
