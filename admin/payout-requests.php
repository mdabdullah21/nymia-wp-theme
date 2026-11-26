<?php
if (!defined('ABSPATH')) {
    exit;
}

function nymia_payout_requests_page() {
    if (!current_user_can('manage_options')) {
        return;
    }

    nymia_render_admin_settings_styles();

    $notice = isset($_GET['nymia_payout_notice']) ? sanitize_key($_GET['nymia_payout_notice']) : '';
    $currency = strtoupper(get_option('nymia_stripe_currency', 'USD'));

    $pending_requests = new WP_Query(array(
        'post_type'      => 'nymia_payout_request',
        'post_status'    => array('pending'),
        'posts_per_page' => 20,
        'orderby'        => 'date',
        'order'          => 'ASC',
    ));

    $recent_requests = new WP_Query(array(
        'post_type'      => 'nymia_payout_request',
        'post_status'    => array('publish', 'draft'),
        'posts_per_page' => 20,
        'orderby'        => 'date',
        'order'          => 'DESC',
    ));
    ?>
    <div class="wrap nymia-stripe-wrap nymia-dashboard-overview">
        <div class="nymia-stripe-header">
            <div>
                <h1><?php esc_html_e('Payout Requests', 'nymia'); ?></h1>
                <p><?php esc_html_e('Review, approve, or reject creator payout requests. Approved payouts will automatically transfer to the creator’s connected Stripe account.', 'nymia'); ?></p>
            </div>
        </div>

        <?php if ($notice === 'updated') : ?>
            <div class="notice notice-success is-dismissible"><p><?php esc_html_e('Payout request updated successfully.', 'nymia'); ?></p></div>
        <?php elseif ($notice === 'failed') : ?>
            <div class="notice notice-error is-dismissible"><p><?php esc_html_e('Stripe transfer failed. Please review the request for details.', 'nymia'); ?></p></div>
        <?php elseif ($notice === 'invalid') : ?>
            <div class="notice notice-error is-dismissible"><p><?php esc_html_e('Invalid payout request action.', 'nymia'); ?></p></div>
        <?php endif; ?>

        <div class="nymia-card">
            <div class="nymia-card-header">
                <h2><?php esc_html_e('Pending Requests', 'nymia'); ?></h2>
                <p><?php esc_html_e('Approve requests to release funds via Stripe, or reject with an explanation.', 'nymia'); ?></p>
            </div>
            <div class="nymia-table-wrap">
                <table class="nymia-table">
                    <thead>
                        <tr>
                            <th><?php esc_html_e('Creator', 'nymia'); ?></th>
                            <th><?php esc_html_e('Amount', 'nymia'); ?></th>
                            <th><?php esc_html_e('Stripe Account', 'nymia'); ?></th>
                            <th><?php esc_html_e('Requested', 'nymia'); ?></th>
                            <th><?php esc_html_e('Actions', 'nymia'); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($pending_requests->have_posts()) : ?>
                            <?php while ($pending_requests->have_posts()) : $pending_requests->the_post(); ?>
                                <?php
                                $request_id = get_the_ID();
                                $creator_id = (int) get_post_meta($request_id, '_creator_id', true);
                                $creator = $creator_id ? get_user_by('id', $creator_id) : null;
                                $amount = (float) get_post_meta($request_id, '_amount', true);
                                $request_currency = get_post_meta($request_id, '_currency', true) ?: $currency;
                                $account_id = $creator_id ? get_user_meta($creator_id, 'nymia_stripe_account_id', true) : '';
                                $payout_note = get_post_meta($request_id, '_note', true);
                                ?>
                                <tr>
                                    <td>
                                        <strong><?php echo esc_html($creator ? ($creator->display_name ?: $creator->user_login) : __('Unknown', 'nymia')); ?></strong><br>
                                        <span class="nymia-meta-label">#<?php echo esc_html($creator_id); ?></span>
                                        <?php if (!empty($payout_note)) : ?>
                                            <p style="margin:6px 0 0;color:rgba(255,255,255,0.6);"><?php echo esc_html($payout_note); ?></p>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo esc_html(nymia_format_currency_for_display($amount, $request_currency)); ?></td>
                                    <td>
                                        <?php if ($account_id) : ?>
                                            <code><?php echo esc_html($account_id); ?></code>
                                        <?php else : ?>
                                            <span class="nymia-status-pill is-warning"><?php esc_html_e('Not Connected', 'nymia'); ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo esc_html(get_the_date() . ' ' . get_the_time()); ?></td>
                                    <td>
                                        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" style="display:flex;gap:8px;flex-direction:column;">
                                            <?php wp_nonce_field('nymia_payout_action'); ?>
                                            <input type="hidden" name="action" value="nymia_handle_payout_action">
                                            <input type="hidden" name="request_id" value="<?php echo esc_attr($request_id); ?>">
                                            <textarea name="admin_note" rows="2" placeholder="<?php esc_attr_e('Admin note (optional)', 'nymia'); ?>" style="width:100%;"></textarea>
                                            <div style="display:flex;gap:8px;">
                                                <button class="button button-primary" type="submit" name="payout_action" value="approve"><?php esc_html_e('Approve & Transfer', 'nymia'); ?></button>
                                                <button class="button" type="submit" name="payout_action" value="reject"><?php esc_html_e('Reject', 'nymia'); ?></button>
                                            </div>
                                        </form>
                                    </td>
                                </tr>
                            <?php endwhile; wp_reset_postdata(); ?>
                        <?php else : ?>
                            <tr>
                                <td colspan="5">
                                    <div class="nymia-empty-state">
                                        <p><?php esc_html_e('No pending payout requests at this time.', 'nymia'); ?></p>
                                    </div>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="nymia-card" style="margin-top:24px;">
            <div class="nymia-card-header">
                <h2><?php esc_html_e('Recent Payout Activity', 'nymia'); ?></h2>
                <p><?php esc_html_e('Track paid or rejected payout requests for auditing.', 'nymia'); ?></p>
            </div>
            <div class="nymia-table-wrap">
                <table class="nymia-table">
                    <thead>
                        <tr>
                            <th><?php esc_html_e('Creator', 'nymia'); ?></th>
                            <th><?php esc_html_e('Amount', 'nymia'); ?></th>
                            <th><?php esc_html_e('Status', 'nymia'); ?></th>
                            <th><?php esc_html_e('Processed', 'nymia'); ?></th>
                            <th><?php esc_html_e('Notes', 'nymia'); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($recent_requests->have_posts()) : ?>
                            <?php while ($recent_requests->have_posts()) : $recent_requests->the_post(); ?>
                                <?php
                                $request_id = get_the_ID();
                                $creator_id = (int) get_post_meta($request_id, '_creator_id', true);
                                $creator = $creator_id ? get_user_by('id', $creator_id) : null;
                                $amount = (float) get_post_meta($request_id, '_amount', true);
                                $request_currency = get_post_meta($request_id, '_currency', true) ?: $currency;
                                $status = get_post_status($request_id);
                                $status_label = $status === 'publish' ? __('Paid', 'nymia') : __('Rejected', 'nymia');
                                $status_class = $status === 'publish' ? 'is-success' : 'is-warning';
                                $admin_note = get_post_meta($request_id, '_admin_note', true);
                                $transfer_id = get_post_meta($request_id, '_transfer_id', true);
                                ?>
                                <tr>
                                    <td>
                                        <strong><?php echo esc_html($creator ? ($creator->display_name ?: $creator->user_login) : __('Unknown', 'nymia')); ?></strong><br>
                                        <span class="nymia-meta-label">#<?php echo esc_html($creator_id); ?></span>
                                    </td>
                                    <td><?php echo esc_html(nymia_format_currency_for_display($amount, $request_currency)); ?></td>
                                    <td><span class="nymia-status-pill <?php echo esc_attr($status_class); ?>"><?php echo esc_html($status_label); ?></span></td>
                                    <td><?php echo esc_html(get_post_time(get_option('date_format') . ' ' . get_option('time_format'))); ?></td>
                                    <td>
                                        <?php if ($admin_note) : ?>
                                            <p style="margin:0;"><?php echo esc_html($admin_note); ?></p>
                                        <?php endif; ?>
                                        <?php if ($transfer_id) : ?>
                                            <code><?php echo esc_html($transfer_id); ?></code>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endwhile; wp_reset_postdata(); ?>
                        <?php else : ?>
                            <tr>
                                <td colspan="5">
                                    <div class="nymia-empty-state">
                                        <p><?php esc_html_e('No recent payout activity.', 'nymia'); ?></p>
                                    </div>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <?php
}

