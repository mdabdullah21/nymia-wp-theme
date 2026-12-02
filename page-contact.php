<?php
/**
 * Template Name: Contact Us & Support
 * Description: Dedicated Contact and Report Issue form for Aanur Marketplace.
 *
 * @package Nymia
 */

get_header(); 

$current_user = wp_get_current_user();
$default_name = $current_user->ID ? $current_user->display_name : '';
$default_email = $current_user->ID ? $current_user->user_email : '';

$message_sent = false;
$error_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['aanur_contact_nonce'])) {
    if (wp_verify_nonce($_POST['aanur_contact_nonce'], 'aanur_contact_submit')) {
        $name    = sanitize_text_field($_POST['contact_name'] ?? '');
        $email   = sanitize_email($_POST['contact_email'] ?? '');
        $subject = sanitize_text_field($_POST['contact_subject'] ?? 'General Support');
        $order_id= sanitize_text_field($_POST['contact_order_id'] ?? '');
        $msg     = sanitize_textarea_field($_POST['contact_message'] ?? '');

        if (!empty($name) && is_email($email) && !empty($msg)) {
            $admin_email = get_option('admin_email');
            $headers = array('Content-Type: text/html; charset=UTF-8', 'Reply-To: ' . $name . ' <' . $email . '>');
            $body = "<h2>New Support Inquiry from {$name}</h2>";
            $body .= "<p><strong>Email:</strong> {$email}</p>";
            $body .= "<p><strong>Subject:</strong> {$subject}</p>";
            if (!empty($order_id)) {
                $body .= "<p><strong>Order ID:</strong> {$order_id}</p>";
            }
            $body .= "<p><strong>Message:</strong><br>" . nl2br($msg) . "</p>";

            wp_mail($admin_email, "[Aanur Marketplace Support] " . $subject, $body, $headers);
            $message_sent = true;
        } else {
            $error_message = __('Please provide a valid name, email address, and message.', 'nymia');
        }
    }
}
?>

<div class="nymia-container">
    <?php get_sidebar(); ?>

    <div class="nymia-main">
        <?php get_template_part('template-parts/header'); ?>

        <div class="nymia-content-wrapper">
            <div class="nymia-content">

                <div class="nymia-contact-wrap" style="max-width: 980px; margin: 0 auto; padding-bottom: 60px; color: #fff;">
                    <!-- Hero Header -->
                    <div style="text-align: center; margin-bottom: 36px;">
                        <span style="display: inline-block; background: rgba(255, 122, 0, 0.15); border: 1px solid rgba(255, 122, 0, 0.35); padding: 4px 14px; border-radius: 20px; font-size: 12px; font-weight: 700; color: #ff7a00; text-transform: uppercase; margin-bottom: 12px;">
                            ✦ <?php esc_html_e('24/7 Dedicated Support', 'nymia'); ?>
                        </span>
                        <h1 style="font-size: clamp(26px, 4vw, 38px); font-weight: 800; margin: 0 0 10px 0; color: #fff;">
                            <?php esc_html_e('Contact Us & Report an Issue', 'nymia'); ?>
                        </h1>
                        <p style="font-size: 15px; color: rgba(255, 255, 255, 0.7); max-width: 620px; margin: 0 auto;">
                            <?php esc_html_e('Have questions regarding a service, escrow milestone, or platform issue? Submit your request below and our team will get back to you promptly.', 'nymia'); ?>
                        </p>
                    </div>

                    <?php if ($message_sent): ?>
                        <div style="background: rgba(16, 185, 129, 0.15); border: 1px solid rgba(16, 185, 129, 0.35); border-radius: 12px; padding: 20px; text-align: center; margin-bottom: 30px;">
                            <h3 style="margin: 0 0 6px 0; color: #10b981; font-size: 18px; font-weight: 700;">✓ <?php esc_html_e('Thank you! Your message has been sent.', 'nymia'); ?></h3>
                            <p style="margin: 0; color: rgba(255,255,255,0.8); font-size: 14px;"><?php esc_html_e('Our support specialists will review your inquiry and respond to your email shortly.', 'nymia'); ?></p>
                        </div>
                    <?php elseif (!empty($error_message)): ?>
                        <div style="background: rgba(239, 68, 68, 0.15); border: 1px solid rgba(239, 68, 68, 0.35); border-radius: 12px; padding: 16px; margin-bottom: 24px; color: #f87171; font-size: 14px;">
                            <?php echo esc_html($error_message); ?>
                        </div>
                    <?php endif; ?>

                    <div class="nymia-contact-grid">
                        <!-- Contact Form -->
                        <div class="nymia-contact-card" style="background: #15151c; border: 1px solid rgba(255,255,255,0.08); border-radius: 16px; padding: 32px;">
                            <form method="post" action="">
                                <?php wp_nonce_field('aanur_contact_submit', 'aanur_contact_nonce'); ?>

                                <div class="nymia-contact-row">
                                    <div>
                                        <label for="contact_name" style="display: block; font-size: 13px; font-weight: 600; color: rgba(255,255,255,0.8); margin-bottom: 6px;"><?php esc_html_e('Your Full Name *', 'nymia'); ?></label>
                                        <input type="text" id="contact_name" name="contact_name" value="<?php echo esc_attr($default_name); ?>" required style="width: 100%; background: #0f0f14; border: 1px solid rgba(255,255,255,0.12); border-radius: 8px; padding: 12px 14px; color: #fff; font-size: 14px; outline: none; box-sizing: border-box;" />
                                    </div>
                                    <div>
                                        <label for="contact_email" style="display: block; font-size: 13px; font-weight: 600; color: rgba(255,255,255,0.8); margin-bottom: 6px;"><?php esc_html_e('Email Address *', 'nymia'); ?></label>
                                        <input type="email" id="contact_email" name="contact_email" value="<?php echo esc_attr($default_email); ?>" required style="width: 100%; background: #0f0f14; border: 1px solid rgba(255,255,255,0.12); border-radius: 8px; padding: 12px 14px; color: #fff; font-size: 14px; outline: none; box-sizing: border-box;" />
                                    </div>
                                </div>

                                <div class="nymia-contact-row">
                                    <div>
                                        <label for="contact_subject" style="display: block; font-size: 13px; font-weight: 600; color: rgba(255,255,255,0.8); margin-bottom: 6px;"><?php esc_html_e('Inquiry Topic *', 'nymia'); ?></label>
                                        <select id="contact_subject" name="contact_subject" style="width: 100%; background: #0f0f14; border: 1px solid rgba(255,255,255,0.12); border-radius: 8px; padding: 12px 14px; color: #fff; font-size: 14px; outline: none; box-sizing: border-box;">
                                            <option value="General Inquiry"><?php esc_html_e('General Inquiry', 'nymia'); ?></option>
                                            <option value="Order & Turnaround Support"><?php esc_html_e('Order & Turnaround Support', 'nymia'); ?></option>
                                            <option value="Escrow & Payment Question"><?php esc_html_e('Escrow & Payment Question', 'nymia'); ?></option>
                                            <option value="Report an Issue or Dispute"><?php esc_html_e('Report an Issue or Dispute', 'nymia'); ?></option>
                                            <option value="Custom Quote Request"><?php esc_html_e('Custom Quote Request', 'nymia'); ?></option>
                                        </select>
                                    </div>
                                    <div>
                                        <label for="contact_order_id" style="display: block; font-size: 13px; font-weight: 600; color: rgba(255,255,255,0.8); margin-bottom: 6px;"><?php esc_html_e('Order ID (Optional)', 'nymia'); ?></label>
                                        <input type="text" id="contact_order_id" name="contact_order_id" placeholder="e.g. ORD-9821" style="width: 100%; background: #0f0f14; border: 1px solid rgba(255,255,255,0.12); border-radius: 8px; padding: 12px 14px; color: #fff; font-size: 14px; outline: none; box-sizing: border-box;" />
                                    </div>
                                </div>

                                <div style="margin-bottom: 22px;">
                                    <label for="contact_message" style="display: block; font-size: 13px; font-weight: 600; color: rgba(255,255,255,0.8); margin-bottom: 6px;"><?php esc_html_e('Detailed Message *', 'nymia'); ?></label>
                                    <textarea id="contact_message" name="contact_message" rows="6" required placeholder="<?php esc_attr_e('Describe your question or issue in detail...', 'nymia'); ?>" style="width: 100%; background: #0f0f14; border: 1px solid rgba(255,255,255,0.12); border-radius: 8px; padding: 14px; color: #fff; font-size: 14px; outline: none; box-sizing: border-box; line-height: 1.6;"></textarea>
                                </div>

                                <button type="submit" class="nymia-btn-gradient" style="border: none; padding: 14px 28px; border-radius: 8px; font-weight: 700; font-size: 15px; color: #fff; cursor: pointer; display: inline-flex; align-items: center; gap: 8px;">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width: 18px; height: 18px;"><line x1="22" y1="2" x2="11" y2="13"></line><polygon points="22 2 15 22 11 13 2 9 22 2"></polygon></svg>
                                    <?php esc_html_e('Submit Inquiry', 'nymia'); ?>
                                </button>
                            </form>
                        </div>

                        <!-- Sidebar Info -->
                        <div style="background: #15151c; border: 1px solid rgba(255,255,255,0.08); border-radius: 16px; padding: 24px;">
                            <h3 style="margin: 0 0 16px 0; font-size: 18px; font-weight: 700; color: #fff;"><?php esc_html_e('Support Channels', 'nymia'); ?></h3>

                            <div style="margin-bottom: 20px;">
                                <div style="font-weight: 700; font-size: 14px; color: #ff7a00; margin-bottom: 4px;">📧 <?php esc_html_e('Email Support', 'nymia'); ?></div>
                                <p style="margin: 0; font-size: 13px; color: rgba(255,255,255,0.7); line-height: 1.5;">
                                    <a href="mailto:aanursoft@gmail.com" style="color: #FF8A65; text-decoration: none; font-weight: 600;">aanursoft@gmail.com</a>
                                </p>
                            </div>

                            <div style="margin-bottom: 20px;">
                                <div style="font-weight: 700; font-size: 14px; color: #ff7a00; margin-bottom: 4px;">💬 <?php esc_html_e('Direct Chat', 'nymia'); ?></div>
                                <p style="margin: 0; font-size: 13px; color: rgba(255,255,255,0.7); line-height: 1.5;">
                                    <?php esc_html_e('Logged-in clients can message their specialists directly within each active order workspace.', 'nymia'); ?>
                                </p>
                            </div>

                            <div style="margin-bottom: 20px;">
                                <div style="font-weight: 700; font-size: 14px; color: #10b981; margin-bottom: 4px;">🛡️ <?php esc_html_e('Dispute Resolution', 'nymia'); ?></div>
                                <p style="margin: 0; font-size: 13px; color: rgba(255,255,255,0.7); line-height: 1.5;">
                                    <?php esc_html_e('All orders are escrow secured. If a disagreement arises, our dispute mediation team steps in within 12 hours.', 'nymia'); ?>
                                </p>
                            </div>

                            <div>
                                <div style="font-weight: 700; font-size: 14px; color: #3b82f6; margin-bottom: 4px;">📚 <?php esc_html_e('Help Center & FAQs', 'nymia'); ?></div>
                                <p style="margin: 0 0 10px 0; font-size: 13px; color: rgba(255,255,255,0.7); line-height: 1.5;">
                                    <?php esc_html_e('Check our knowledge base for instant answers to frequently asked questions.', 'nymia'); ?>
                                </p>
                                <a href="<?php echo esc_url(home_url('/help/')); ?>" style="color: #ff7a00; font-size: 13px; font-weight: 700; text-decoration: none;">
                                    <?php esc_html_e('Browse Knowledge Base', 'nymia'); ?> &rarr;
                                </a>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </div>
</div>

<style>
.nymia-contact-grid {
    display: grid;
    grid-template-columns: 1fr 340px;
    gap: 32px;
    align-items: start;
}
.nymia-contact-row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 16px;
    margin-bottom: 18px;
}
@media (max-width: 900px) {
    .nymia-contact-grid {
        grid-template-columns: 1fr;
        gap: 24px;
    }
}
@media (max-width: 600px) {
    .nymia-contact-row {
        grid-template-columns: 1fr;
    }
    .nymia-contact-card {
        padding: 20px !important;
    }
}
</style>

<?php get_footer(); ?>
