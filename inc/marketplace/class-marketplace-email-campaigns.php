<?php
/**
 * Marketplace Email Marketing Hub & Deliverability Engine
 *
 * Implements:
 * - Segmented Campaign targeting: 'subscribers' only, 'clients' only, or 'combined' cohorts
 * - Deliverability-first transactional & campaign dispatcher (SendGrid API or SMTP / wp_mail fallback)
 * - Dynamic Template variable replacement: {name}, {first_name}, {company}, {unsubscribe_link}
 * - Real-time tracking: Open tracking pixel + Click redirect tracker + 1-Click Unsubscribe
 * - Campaign performance analytics: Sent, Delivered, Bounce Risk %, Open Rate %, Click Rate %
 * - Immutable Audit Logging
 *
 * @package Nymia_Marketplace
 */

if (!defined('ABSPATH')) {
    exit;
}

class Nymia_Marketplace_Email_Campaigns {

    const COHORT_SUBSCRIBERS = 'subscribers';
    const COHORT_CLIENTS     = 'clients';
    const COHORT_COMBINED    = 'combined';

    const STATUS_DRAFT     = 'draft';
    const STATUS_SENDING   = 'sending';
    const STATUS_COMPLETED = 'completed';
    const STATUS_FAILED    = 'failed';

    /**
     * Boot email campaign hooks and public tracking routes.
     */
    public static function init() {
        // Public tracking endpoints
        add_action('init', array(__CLASS__, 'handle_tracking_requests'));

        // Admin AJAX endpoints
        add_action('wp_ajax_nymia_create_campaign', array(__CLASS__, 'ajax_create_campaign'));
        add_action('wp_ajax_nymia_send_campaign_batch', array(__CLASS__, 'ajax_send_batch'));
        add_action('wp_ajax_nymia_send_test_email', array(__CLASS__, 'ajax_send_test_email'));
        add_action('wp_ajax_nymia_get_campaigns_list', array(__CLASS__, 'ajax_get_campaigns'));
    }

    /**
     * Intercept tracking pixel, link click redirects, and 1-click unsubscriptions.
     */
    public static function handle_tracking_requests() {
        // 1. Open tracking pixel
        if (isset($_GET['nymia_track']) && $_GET['nymia_track'] === 'open') {
            $cid = absint($_GET['cid'] ?? 0);
            $lid = absint($_GET['lid'] ?? 0);

            if ($lid > 0 && $cid > 0) {
                self::record_open_event($cid, $lid);
            }

            // Output 1x1 transparent GIF
            header('Content-Type: image/gif');
            header('Cache-Control: no-cache, no-store, must-revalidate');
            header('Pragma: no-cache');
            header('Expires: 0');
            echo base64_decode('R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7');
            exit;
        }

        // 2. Click tracking redirect
        if (isset($_GET['nymia_track']) && $_GET['nymia_track'] === 'click') {
            $cid = absint($_GET['cid'] ?? 0);
            $lid = absint($_GET['lid'] ?? 0);
            $target_url = esc_url_raw($_GET['url'] ?? home_url());

            if ($lid > 0 && $cid > 0) {
                self::record_click_event($cid, $lid);
            }

            wp_safe_redirect($target_url);
            exit;
        }

        // 3. 1-Click Unsubscribe
        if (isset($_GET['nymia_action']) && $_GET['nymia_action'] === 'unsubscribe') {
            $user_id = absint($_GET['uid'] ?? 0);
            $token   = sanitize_text_field($_GET['token'] ?? '');

            if ($user_id > 0 && wp_verify_nonce($token, 'nymia_unsub_' . $user_id)) {
                update_user_meta($user_id, '_nymia_marketing_optin', '0');
                wp_die(
                    '<h2>' . esc_html__('Successfully Unsubscribed', 'nymia') . '</h2><p>' . 
                    esc_html__('You have been unsubscribed from our marketing updates. You will still receive essential order-related notifications.', 'nymia') . 
                    '</p><p><a href="' . esc_url(home_url()) . '">' . esc_html__('Return to Marketplace', 'nymia') . '</a></p>',
                    esc_html__('Unsubscribed', 'nymia'),
                    array('response' => 200)
                );
            } else {
                wp_die(esc_html__('Invalid or expired unsubscribe link.', 'nymia'), 400);
            }
        }
    }

    /**
     * Create a new marketing campaign draft.
     *
     * @param string $title
     * @param string $cohort ('subscribers', 'clients', 'combined')
     * @param string $subject
     * @param string $body_html
     * @param int    $author_id
     * @return int|WP_Error Campaign ID
     */
    public static function create_campaign($title, $cohort, $subject, $body_html, $author_id = 0) {
        global $wpdb;
        $table_campaigns = $wpdb->prefix . 'marketplace_campaigns';

        $clean_title   = sanitize_text_field($title);
        $clean_cohort  = in_array($cohort, array(self::COHORT_SUBSCRIBERS, self::COHORT_CLIENTS, self::COHORT_COMBINED), true) ? $cohort : self::COHORT_SUBSCRIBERS;
        $clean_subject = sanitize_text_field($subject);
        $clean_body    = wp_kses_post($body_html);

        if (empty($clean_title) || empty($clean_subject) || empty($clean_body)) {
            return new WP_Error('empty_fields', __('Campaign title, subject line, and body are required.', 'nymia'));
        }

        // Calculate recipients count in selected cohort
        $recipients = self::get_cohort_recipients($clean_cohort);
        $total_count = count($recipients);

        $inserted = $wpdb->insert(
            $table_campaigns,
            array(
                'title'            => $clean_title,
                'target_cohort'    => $clean_cohort,
                'subject_line'     => $clean_subject,
                'email_body'       => $clean_body,
                'campaign_status'  => self::STATUS_DRAFT,
                'total_recipients' => $total_count,
                'sent_count'       => 0,
                'delivered_count'  => 0,
                'opened_count'     => 0,
                'clicked_count'    => 0,
                'bounced_count'    => 0,
                'created_by'       => absint($author_id),
                'created_at'       => current_time('mysql'),
            ),
            array('%s', '%s', '%s', '%s', '%s', '%d', '%d', '%d', '%d', '%d', '%d', '%d', '%s')
        );

        if ($inserted) {
            $campaign_id = $wpdb->insert_id;

            Nymia_Marketplace_Audit::log(
                $author_id,
                'email_campaign_created',
                'campaign',
                $campaign_id,
                array(
                    'title'      => $clean_title,
                    'cohort'     => $clean_cohort,
                    'recipients' => $total_count,
                )
            );

            return $campaign_id;
        }

        return new WP_Error('db_insert_failed', __('Failed to create campaign draft.', 'nymia'));
    }

    /**
     * Dispatch a batch of emails for a campaign.
     *
     * @param int $campaign_id
     * @param int $limit Batch chunk size
     * @return array Results summary
     */
    public static function send_campaign_batch($campaign_id, $limit = 50) {
        global $wpdb;
        $table_campaigns = $wpdb->prefix . 'marketplace_campaigns';
        $table_logs      = $wpdb->prefix . 'marketplace_email_logs';

        $campaign = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$table_campaigns} WHERE id = %d", absint($campaign_id)), ARRAY_A);
        if (!$campaign) {
            return array('error' => __('Campaign not found.', 'nymia'));
        }

        // Set status to sending if draft
        if ($campaign['campaign_status'] === self::STATUS_DRAFT) {
            $wpdb->update($table_campaigns, array('campaign_status' => self::STATUS_SENDING), array('id' => $campaign_id));
        }

        // Fetch all recipients for cohort
        $recipients = self::get_cohort_recipients($campaign['target_cohort']);

        // Find already sent emails for this campaign
        $already_sent = $wpdb->get_col($wpdb->prepare("
            SELECT recipient_email FROM {$table_logs} WHERE campaign_id = %d
        ", $campaign_id));

        $already_sent_map = array_flip($already_sent);

        // Filter un-sent recipients
        $pending_recipients = array();
        foreach ($recipients as $r) {
            if (!isset($already_sent_map[$r['email']])) {
                $pending_recipients[] = $r;
            }
        }

        $batch = array_slice($pending_recipients, 0, $limit);
        $sent_in_batch = 0;
        $failed_in_batch = 0;

        foreach ($batch as $target) {
            $user_id = $target['user_id'];
            $email   = $target['email'];
            $name    = $target['name'];
            $company = $target['company'];

            // Log entry first to acquire log ID for tracking pixel
            $wpdb->insert(
                $table_logs,
                array(
                    'campaign_id'       => $campaign_id,
                    'recipient_email'   => $email,
                    'recipient_user_id' => $user_id,
                    'status'            => 'queued',
                    'sent_at'           => current_time('mysql'),
                ),
                array('%d', '%s', '%d', '%s', '%s')
            );
            $log_id = $wpdb->insert_id;

            // Generate personalization
            $personalized_html = self::render_email_body($campaign['email_body'], $target, $campaign_id, $log_id);
            $subject = self::render_subject($campaign['subject_line'], $target);

            // Send via configured transport
            $sent = self::dispatch_single_email($email, $subject, $personalized_html);

            if ($sent) {
                $wpdb->update($table_logs, array('status' => 'delivered'), array('id' => $log_id));
                $sent_in_batch++;
            } else {
                $wpdb->update($table_logs, array('status' => 'failed', 'error_message' => 'Mailer dispatch error'), array('id' => $log_id));
                $failed_in_batch++;
            }
        }

        // Update campaign counts
        $wpdb->query($wpdb->prepare("
            UPDATE {$table_campaigns}
            SET sent_count = sent_count + %d,
                delivered_count = delivered_count + %d,
                bounced_count = bounced_count + %d
            WHERE id = %d
        ", ($sent_in_batch + $failed_in_batch), $sent_in_batch, $failed_in_batch, $campaign_id));

        $remaining = count($pending_recipients) - count($batch);

        if ($remaining <= 0) {
            $wpdb->update(
                $table_campaigns,
                array(
                    'campaign_status' => self::STATUS_COMPLETED,
                    'sent_at'         => current_time('mysql'),
                ),
                array('id' => $campaign_id)
            );

            Nymia_Marketplace_Audit::log(
                0,
                'email_campaign_completed',
                'campaign',
                $campaign_id,
                array('total_delivered' => $campaign['delivered_count'] + $sent_in_batch)
            );
        }

        return array(
            'success'   => true,
            'sent'      => $sent_in_batch,
            'failed'    => $failed_in_batch,
            'remaining' => max(0, $remaining),
            'completed' => ($remaining <= 0),
        );
    }

    /**
     * Dispatch a single HTML email via SendGrid API or wp_mail fallback.
     *
     * @param string $to
     * @param string $subject
     * @param string $html_body
     * @return bool
     */
    public static function dispatch_single_email($to, $subject, $html_body) {
        $sendgrid_key = Nymia_Marketplace_Settings::get('sendgrid_api_key');
        $from_email   = Nymia_Marketplace_Settings::get('mail_from_email', get_option('admin_email'));
        $from_name    = Nymia_Marketplace_Settings::get('mail_from_name', get_bloginfo('name'));

        // If SendGrid API is configured, use official API v3
        if (!empty($sendgrid_key)) {
            $payload = array(
                'personalizations' => array(
                    array(
                        'to' => array(array('email' => $to)),
                        'subject' => $subject,
                    )
                ),
                'from' => array(
                    'email' => $from_email,
                    'name'  => $from_name,
                ),
                'content' => array(
                    array(
                        'type'  => 'text/html',
                        'value' => $html_body,
                    )
                ),
            );

            $response = wp_remote_post('https://api.sendgrid.com/v3/mail/send', array(
                'headers' => array(
                    'Authorization' => 'Bearer ' . $sendgrid_key,
                    'Content-Type'  => 'application/json',
                ),
                'body'    => wp_json_encode($payload),
                'timeout' => 15,
            ));

            if (!is_wp_error($response)) {
                $code = wp_remote_retrieve_response_code($response);
                if ($code >= 200 && $code < 300) {
                    return true;
                }
            }
        }

        // Fallback to standard WordPress HTML mail
        $headers = array(
            'Content-Type: text/html; charset=UTF-8',
            'From: ' . $from_name . ' <' . $from_email . '>',
        );

        return (bool) wp_mail($to, $subject, $html_body, $headers);
    }

    /**
     * Personalize email content with tracking pixel and click wrapping.
     *
     * @param string $template_html
     * @param array  $recipient
     * @param int    $campaign_id
     * @param int    $log_id
     * @return string
     */
    public static function render_email_body($template_html, $recipient, $campaign_id, $log_id) {
        $user_id = $recipient['user_id'];
        $name    = !empty($recipient['name']) ? $recipient['name'] : 'Valued Client';
        $parts   = explode(' ', $name);
        $first_name = $parts[0];
        $company = !empty($recipient['company']) ? $recipient['company'] : __('your business', 'nymia');

        // Unsubscribe link
        $unsub_token = wp_create_nonce('nymia_unsub_' . $user_id);
        $unsub_url = add_query_arg(array(
            'nymia_action' => 'unsubscribe',
            'uid'          => $user_id,
            'token'        => $unsub_token,
        ), home_url('/'));

        $body = str_replace(
            array('{name}', '{first_name}', '{company}', '{unsubscribe_link}'),
            array(esc_html($name), esc_html($first_name), esc_html($company), esc_url($unsub_url)),
            $template_html
        );

        // Wrap links with click tracker
        $body = preg_replace_callback('/<a\s+[^>]*href=["\']([^"\']+)["\'][^>]*>/i', function($matches) use ($campaign_id, $log_id) {
            $original_url = $matches[1];
            // Don't wrap unsubscribe or anchors
            if (strpos($original_url, 'nymia_action=unsubscribe') !== false || strpos($original_url, '#') === 0) {
                return $matches[0];
            }
            $tracked_url = add_query_arg(array(
                'nymia_track' => 'click',
                'cid'         => $campaign_id,
                'lid'         => $log_id,
                'url'         => urlencode($original_url),
            ), home_url('/'));
            return str_replace($original_url, esc_url($tracked_url), $matches[0]);
        }, $body);

        // Append 1x1 transparent tracking pixel
        $pixel_url = add_query_arg(array(
            'nymia_track' => 'open',
            'cid'         => $campaign_id,
            'lid'         => $log_id,
        ), home_url('/'));

        $body .= "\n" . '<img src="' . esc_url($pixel_url) . '" alt="" width="1" height="1" style="display:none;border:none;outline:none;" />';

        // Add standardized footer
        $body .= '
        <div style="margin-top:32px;padding-top:16px;border-top:1px solid #e2e8f0;font-size:12px;color:#718096;font-family:sans-serif;line-height:1.5;">
            <p>' . sprintf(esc_html__('Sent by %s Marketplace.', 'nymia'), esc_html(get_bloginfo('name'))) . ' ' .
            '<a href="' . esc_url($unsub_url) . '" style="color:#4a5568;text-decoration:underline;">' . esc_html__('Unsubscribe', 'nymia') . '</a></p>
        </div>';

        return $body;
    }

    /**
     * Personalize subject line.
     */
    public static function render_subject($subject, $recipient) {
        $name    = !empty($recipient['name']) ? $recipient['name'] : 'there';
        $parts   = explode(' ', $name);
        $first_name = $parts[0];
        $company = !empty($recipient['company']) ? $recipient['company'] : '';

        return str_replace(
            array('{name}', '{first_name}', '{company}'),
            array($name, $first_name, $company),
            $subject
        );
    }

    /**
     * Get recipients query for selected cohort.
     *
     * @param string $cohort
     * @return array Array of ['user_id', 'email', 'name', 'company']
     */
    public static function get_cohort_recipients($cohort) {
        global $wpdb;

        $roles_filter = array();
        if ($cohort === self::COHORT_SUBSCRIBERS) {
            $roles_filter = array('subscriber');
        } elseif ($cohort === self::COHORT_CLIENTS) {
            $roles_filter = array(Nymia_Marketplace_RBAC::ROLE_CLIENT);
        } else {
            $roles_filter = array('subscriber', Nymia_Marketplace_RBAC::ROLE_CLIENT);
        }

        $roles_sql = implode('|', array_map('preg_quote', $roles_filter));

        $results = $wpdb->get_results($wpdb->prepare("
            SELECT u.ID, u.user_email, u.display_name
            FROM {$wpdb->users} u
            INNER JOIN {$wpdb->usermeta} um ON um.user_id = u.ID AND um.meta_key = '{$wpdb->prefix}capabilities'
            LEFT JOIN {$wpdb->usermeta} opt ON opt.user_id = u.ID AND opt.meta_key = '_nymia_marketing_optin'
            WHERE (opt.meta_value IS NULL OR opt.meta_value != '0')
            ORDER BY u.ID ASC
        "), ARRAY_A);

        $recipients = array();
        foreach ($results as $row) {
            $user = get_userdata($row['ID']);
            if (!$user) {
                continue;
            }

            $user_roles = (array) $user->roles;
            $matches = false;
            foreach ($roles_filter as $rf) {
                if (in_array($rf, $user_roles, true)) {
                    $matches = true;
                    break;
                }
            }

            if ($matches && is_email($row['user_email'])) {
                $company = get_user_meta($row['ID'], '_nymia_company', true);
                $recipients[] = array(
                    'user_id' => (int) $row['ID'],
                    'email'   => $row['user_email'],
                    'name'    => $row['display_name'],
                    'company' => $company ?: '',
                );
            }
        }

        return $recipients;
    }

    /**
     * Record an email open event.
     */
    public static function record_open_event($campaign_id, $log_id) {
        global $wpdb;
        $table_logs      = $wpdb->prefix . 'marketplace_email_logs';
        $table_campaigns = $wpdb->prefix . 'marketplace_campaigns';

        $opened = $wpdb->get_var($wpdb->prepare("SELECT opened_at FROM {$table_logs} WHERE id = %d", $log_id));
        if ($opened === null) {
            $wpdb->update($table_logs, array('opened_at' => current_time('mysql')), array('id' => $log_id));
            $wpdb->query($wpdb->prepare("UPDATE {$table_campaigns} SET opened_count = opened_count + 1 WHERE id = %d", $campaign_id));
        }
    }

    /**
     * Record a link click event.
     */
    public static function record_click_event($campaign_id, $log_id) {
        global $wpdb;
        $table_logs      = $wpdb->prefix . 'marketplace_email_logs';
        $table_campaigns = $wpdb->prefix . 'marketplace_campaigns';

        $clicked = $wpdb->get_var($wpdb->prepare("SELECT clicked_at FROM {$table_logs} WHERE id = %d", $log_id));
        if ($clicked === null) {
            $wpdb->update($table_logs, array('clicked_at' => current_time('mysql')), array('id' => $log_id));
            $wpdb->query($wpdb->prepare("UPDATE {$table_campaigns} SET clicked_count = clicked_count + 1 WHERE id = %d", $campaign_id));
        }
    }

    /**
     * Get deliverability performance metrics for a campaign.
     *
     * @param int $campaign_id
     * @return array
     */
    public static function get_campaign_metrics($campaign_id) {
        global $wpdb;
        $table_campaigns = $wpdb->prefix . 'marketplace_campaigns';

        $c = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$table_campaigns} WHERE id = %d", absint($campaign_id)), ARRAY_A);
        if (!$c) {
            return array();
        }

        $sent      = (int) $c['sent_count'];
        $delivered = (int) $c['delivered_count'];
        $opened    = (int) $c['opened_count'];
        $clicked   = (int) $c['clicked_count'];
        $bounced   = (int) $c['bounced_count'];

        $open_rate  = $delivered > 0 ? round(($opened / $delivered) * 100, 1) : 0.0;
        $click_rate = $delivered > 0 ? round(($clicked / $delivered) * 100, 1) : 0.0;
        $bounce_risk = $sent > 0 ? round(($bounced / $sent) * 100, 1) : 0.0;

        return array(
            'id'          => $c['id'],
            'title'       => $c['title'],
            'cohort'      => $c['target_cohort'],
            'status'      => $c['campaign_status'],
            'sent'        => $sent,
            'delivered'   => $delivered,
            'opened'      => $opened,
            'clicked'     => $clicked,
            'bounced'     => $bounced,
            'open_rate'   => $open_rate,
            'click_rate'  => $click_rate,
            'bounce_risk' => $bounce_risk,
            'created_at'  => $c['created_at'],
        );
    }

    /**
     * AJAX handler to create campaign.
     */
    public static function ajax_create_campaign() {
        check_ajax_referer('nymia_marketing_nonce', 'security');

        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('Unauthorized.', 'nymia')));
        }

        $title   = sanitize_text_field($_POST['title'] ?? '');
        $cohort  = sanitize_key($_POST['cohort'] ?? 'subscribers');
        $subject = sanitize_text_field($_POST['subject'] ?? '');
        $body    = wp_kses_post($_POST['body'] ?? '');

        $cid = self::create_campaign($title, $cohort, $subject, $body, get_current_user_id());
        if (is_wp_error($cid)) {
            wp_send_json_error(array('message' => $cid->get_error_message()));
        }

        wp_send_json_success(array('campaign_id' => $cid));
    }

    /**
     * AJAX handler to send batch.
     */
    public static function ajax_send_batch() {
        check_ajax_referer('nymia_marketing_nonce', 'security');

        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('Unauthorized.', 'nymia')));
        }

        $cid = absint($_POST['campaign_id'] ?? 0);
        $res = self::send_campaign_batch($cid, 50);

        wp_send_json_success($res);
    }

    /**
     * AJAX handler to send test email.
     */
    public static function ajax_send_test_email() {
        check_ajax_referer('nymia_marketing_nonce', 'security');

        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('Unauthorized.', 'nymia')));
        }

        $target_email = sanitize_email($_POST['test_email'] ?? '');
        $subject      = sanitize_text_field($_POST['subject'] ?? 'Test Campaign Preview');
        $body         = wp_kses_post($_POST['body'] ?? '<p>Hello {name}, this is a test email preview from Aanur.</p>');

        if (!is_email($target_email)) {
            wp_send_json_error(array('message' => __('Invalid test email address.', 'nymia')));
        }

        $dummy_user = array(
            'user_id' => get_current_user_id(),
            'name'    => 'Preview Recipient',
            'company' => 'Acme Test Corp',
        );

        $rendered_body = self::render_email_body($body, $dummy_user, 0, 0);
        $sent = self::dispatch_single_email($target_email, '[TEST PREVIEW] ' . $subject, $rendered_body);

        if ($sent) {
            wp_send_json_success(array('message' => __('Test email dispatched successfully!', 'nymia')));
        }

        wp_send_json_error(array('message' => __('Failed to dispatch test email via mailer.', 'nymia')));
    }

    /**
     * AJAX handler to list past campaigns.
     */
    public static function ajax_get_campaigns() {
        check_ajax_referer('nymia_marketing_nonce', 'security');

        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('Unauthorized.', 'nymia')));
        }

        global $wpdb;
        $table_campaigns = $wpdb->prefix . 'marketplace_campaigns';
        $campaigns = $wpdb->get_results("SELECT id FROM {$table_campaigns} ORDER BY id DESC LIMIT 20", ARRAY_A);

        $data = array();
        foreach ($campaigns as $row) {
            $data[] = self::get_campaign_metrics($row['id']);
        }

        wp_send_json_success($data);
    }
}
