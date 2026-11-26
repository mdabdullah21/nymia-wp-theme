<?php
/**
 * Template Name: Earnings
 * Description: Earnings dashboard with revenue overview and transaction history
 */

get_header();

$current_user_id = get_current_user_id();
$earnings_currency = strtoupper(get_option('nymia_stripe_currency', 'USD'));
$now_gmt = current_time('timestamp', true);

$lifetime_totals = nymia_collect_creator_charges($current_user_id);
$monthly_totals = nymia_collect_creator_charges($current_user_id, $now_gmt - 30 * DAY_IN_SECONDS, $now_gmt);
$recent_totals = nymia_collect_creator_charges($current_user_id, $now_gmt - 7 * DAY_IN_SECONDS, $now_gmt);

$total_amount = isset($lifetime_totals['amount']) ? (float) $lifetime_totals['amount'] : 0.0;
$monthly_amount = isset($monthly_totals['amount']) ? (float) $monthly_totals['amount'] : 0.0;
$pending_amount = isset($recent_totals['amount']) ? (float) $recent_totals['amount'] : 0.0;
$pending_amount = min($pending_amount, $total_amount);

$creator_share_percent = nymia_get_creator_share_percentage();
$creator_summary = nymia_get_creator_payout_summary($current_user_id, array(
    'lifetime'       => $lifetime_totals,
    'pending_window' => $recent_totals,
));
$monthly_share = isset($monthly_totals['share_amount']) ? (float) $monthly_totals['share_amount'] : nymia_calculate_creator_share($monthly_amount);

$total_earnings = nymia_format_currency_for_display($creator_summary['total_share'], $earnings_currency);
$this_month = nymia_format_currency_for_display($monthly_share, $earnings_currency);
$pending = nymia_format_currency_for_display($creator_summary['pending_window'], $earnings_currency);
$available = nymia_format_currency_for_display($creator_summary['available'], $earnings_currency);
$pending_requests_display = nymia_format_currency_for_display($creator_summary['pending_requests'], $earnings_currency);
$paid_total_display = nymia_format_currency_for_display($creator_summary['paid_total'], $earnings_currency);

$default_chart_period = 30;
$chart_data = nymia_get_creator_chart_data($current_user_id, $default_chart_period);
$currency_symbol_hint = preg_replace('/[0-9\.,\s]/', '', nymia_format_currency_for_display(0, $earnings_currency));
$chart_payload = array(
    'labels'         => $chart_data['labels'],
    'amounts'        => $chart_data['amounts'],
    'currency'       => isset($chart_data['currency']) ? $chart_data['currency'] : $earnings_currency,
    'currencySymbol' => $currency_symbol_hint ? $currency_symbol_hint : '$',
    'ajaxUrl'        => admin_url('admin-ajax.php'),
    'nonce'          => wp_create_nonce('nymia_creator_earnings_chart'),
    'defaultPeriod'  => $default_chart_period,
);
$transactions = nymia_get_creator_transactions($current_user_id, 10);
$breakdown_data = nymia_get_creator_breakdown($current_user_id);
$breakdown_segments = isset($breakdown_data['segments']) ? $breakdown_data['segments'] : array();

$stripe_profile = function_exists('nymia_get_creator_stripe_profile') ? nymia_get_creator_stripe_profile($current_user_id) : array();
$stripe_profile = wp_parse_args($stripe_profile, array(
    'email'              => '',
    'account_id'         => '',
    'status'             => 'not_connected',
    'status_label'       => __('Not Connected', 'nymia'),
    'status_description' => __('Add your Stripe details to start receiving payouts.', 'nymia'),
    'last_updated'       => 0,
));
$stripe_status_class = 'is-' . str_replace('_', '-', $stripe_profile['status']);
$stripe_last_updated = !empty($stripe_profile['last_updated'])
    ? date_i18n(get_option('date_format') . ' ' . get_option('time_format'), $stripe_profile['last_updated'])
    : __('Not updated yet', 'nymia');
$stripe_nonce = wp_create_nonce('nymia_save_stripe_payout');
$stripe_ajax_url = admin_url('admin-ajax.php');
$payout_history = nymia_prepare_payout_history_payload($current_user_id);
$payout_config = array(
    'ajaxUrl'      => admin_url('admin-ajax.php'),
    'nonce'        => wp_create_nonce('nymia_request_payout'),
    'currency'     => $earnings_currency,
    'minAmount'    => (float) apply_filters('nymia_minimum_payout_amount', 10.0),
    'sharePercent' => $creator_share_percent,
    'summary'      => $creator_summary,
    'history'      => $payout_history,
);
?>

<div class="nymia-container">
    <?php get_sidebar(); ?>
    
    <div class="nymia-main">
        <?php get_template_part('template-parts/header'); ?>
        
        <div class="nymia-earnings-container">
            <!-- Earnings Header -->
            <div class="nymia-earnings-header">
                <div>
                    <h1><?php esc_html_e('Earnings Dashboard', 'nymia'); ?></h1>
                    <p class="nymia-earnings-subtitle"><?php esc_html_e('Track your revenue and manage payouts', 'nymia'); ?></p>
                    <p class="nymia-earnings-note"><?php printf(esc_html__('All amounts include your %s%% share after the platform commission.', 'nymia'), esc_html($creator_share_percent)); ?></p>
                </div>
                <button type="button" class="nymia-btn-gradient" id="requestPayout">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                        <polyline points="7 10 12 15 17 10"></polyline>
                        <line x1="12" y1="15" x2="12" y2="3"></line>
                    </svg>
                    <?php esc_html_e('Request Payout', 'nymia'); ?>
                </button>
            </div>

            <!-- Stats Cards -->
            <div class="nymia-earnings-stats">
                <div class="nymia-stat-card">
                    <div class="nymia-stat-card-icon total">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <line x1="12" y1="1" x2="12" y2="23"></line>
                            <path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"></path>
                        </svg>
                    </div>
                    <div class="nymia-stat-card-content">
                        <p class="nymia-stat-label"><?php esc_html_e('Total Earnings', 'nymia'); ?></p>
                        <h3 class="nymia-stat-value" id="nymia-total-earnings" data-amount="<?php echo esc_attr($creator_summary['total_share']); ?>"><?php echo esc_html($total_earnings); ?></h3>
                        <span class="nymia-stat-change positive">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <polyline points="23 6 13.5 15.5 8.5 10.5 1 18"></polyline>
                                <polyline points="17 6 23 6 23 12"></polyline>
                            </svg>
                            +12.5%
                        </span>
                    </div>
                </div>

                <div class="nymia-stat-card">
                    <div class="nymia-stat-card-icon month">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                            <line x1="16" y1="2" x2="16" y2="6"></line>
                            <line x1="8" y1="2" x2="8" y2="6"></line>
                            <line x1="3" y1="10" x2="21" y2="10"></line>
                        </svg>
                    </div>
                    <div class="nymia-stat-card-content">
                        <p class="nymia-stat-label"><?php esc_html_e('This Month', 'nymia'); ?></p>
                        <h3 class="nymia-stat-value" id="nymia-monthly-earnings" data-amount="<?php echo esc_attr($monthly_share); ?>"><?php echo esc_html($this_month); ?></h3>
                        <span class="nymia-stat-change positive">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <polyline points="23 6 13.5 15.5 8.5 10.5 1 18"></polyline>
                                <polyline points="17 6 23 6 23 12"></polyline>
                            </svg>
                            +8.2%
                        </span>
                    </div>
                </div>

                <div class="nymia-stat-card">
                    <div class="nymia-stat-card-icon pending">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="12" r="10"></circle>
                            <polyline points="12 6 12 12 16 14"></polyline>
                        </svg>
                    </div>
                    <div class="nymia-stat-card-content">
                        <p class="nymia-stat-label"><?php esc_html_e('Pending', 'nymia'); ?></p>
                        <h3 class="nymia-stat-value" id="nymia-pending-window" data-amount="<?php echo esc_attr($creator_summary['pending_window']); ?>"><?php echo esc_html($pending); ?></h3>
                        <span class="nymia-stat-info"><?php esc_html_e('Processing', 'nymia'); ?></span>
                    </div>
                </div>

                <div class="nymia-stat-card">
                    <div class="nymia-stat-card-icon available">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <polyline points="9 11 12 14 22 4"></polyline>
                            <path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"></path>
                        </svg>
                    </div>
                    <div class="nymia-stat-card-content">
                        <p class="nymia-stat-label"><?php esc_html_e('Available', 'nymia'); ?></p>
                        <h3 class="nymia-stat-value" id="nymia-available-earnings" data-amount="<?php echo esc_attr($creator_summary['available']); ?>"><?php echo esc_html($available); ?></h3>
                        <span class="nymia-stat-info"><?php esc_html_e('Ready to withdraw', 'nymia'); ?></span>
                    </div>
                </div>
            </div>

            <!-- Chart and Breakdown -->
            <div class="nymia-earnings-grid">
                <!-- Earnings Chart -->
                <div class="nymia-earnings-card">
                    <div class="nymia-earnings-card-header">
                        <h2><?php esc_html_e('Revenue Overview', 'nymia'); ?></h2>
                        <select class="nymia-period-select">
                            <option value="7"><?php esc_html_e('Last 7 days', 'nymia'); ?></option>
                            <option value="30" selected><?php esc_html_e('Last 30 days', 'nymia'); ?></option>
                            <option value="90"><?php esc_html_e('Last 3 months', 'nymia'); ?></option>
                            <option value="365"><?php esc_html_e('Last year', 'nymia'); ?></option>
                        </select>
                    </div>
                    <div class="nymia-chart-container">
                        <canvas id="earningsChart"></canvas>
                    </div>
                </div>

                <!-- Earnings Breakdown -->
                <div class="nymia-earnings-card">
                    <div class="nymia-earnings-card-header">
                        <h2><?php esc_html_e('Earnings Breakdown', 'nymia'); ?></h2>
                    </div>
                    <div class="nymia-breakdown-list">
                        <?php if (!empty($breakdown_segments)) : ?>
                            <?php foreach ($breakdown_segments as $segment) : ?>
                                <div class="nymia-breakdown-item">
                                    <div class="nymia-breakdown-icon <?php echo esc_attr($segment['icon']); ?>">
                                        <?php
                                        switch ($segment['icon']) :
                                            case 'live':
                                                ?>
                                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                    <path d="M12 2a3 3 0 0 0-3 3v7a3 3 0 0 0 6 0V5a3 3 0 0 0-3-3Z"></path>
                                                    <path d="M19 10v2a7 7 0 0 1-14 0v-2"></path>
                                                </svg>
                                                <?php
                                                break;
                                            case 'tips':
                                                ?>
                                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                    <path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"></path>
                                                </svg>
                                                <?php
                                                break;
                                            case 'ebook':
                                                ?>
                                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                    <path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"></path>
                                                    <path d="M4 4.5A2.5 2.5 0 0 1 6.5 7H20"></path>
                                                    <path d="M6.5 7v10"></path>
                                                    <path d="M20 22V2"></path>
                                                </svg>
                                                <?php
                                                break;
                                            case 'payout':
                                                ?>
                                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                    <path d="M5 22h14"></path>
                                                    <path d="M5 2h14"></path>
                                                    <path d="M5 6h14"></path>
                                                    <path d="M5 18h14"></path>
                                                    <path d="M5 10h14"></path>
                                                    <path d="M5 14h14"></path>
                                                </svg>
                                                <?php
                                                break;
                                            case 'audio':
                                            default:
                                                ?>
                                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                    <path d="M3 18v-6a9 9 0 0 1 18 0v6"></path>
                                                    <path d="M21 19a2 2 0 0 1-2 2h-1a2 2 0 0 1-2-2v-3a2 2 0 0 1 2-2h3zM3 19a2 2 0 0 0 2 2h1a2 2 0 0 0 2-2v-3a2 2 0 0 0-2-2H3z"></path>
                                                </svg>
                                                <?php
                                                break;
                                        endswitch;
                                        ?>
                                    </div>
                                    <div class="nymia-breakdown-content">
                                        <span class="nymia-breakdown-label"><?php echo esc_html($segment['label']); ?></span>
                                        <span class="nymia-breakdown-value"><?php echo esc_html($segment['amount_display']); ?></span>
                                    </div>
                                    <div class="nymia-breakdown-percent"><?php echo esc_html($segment['percent']); ?>%</div>
                                </div>
                            <?php endforeach; ?>
                        <?php else : ?>
                            <div class="nymia-empty-state">
                                <p><?php esc_html_e('No earnings recorded yet. Once you make sales, you’ll see how they break down here.', 'nymia'); ?></p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Transaction History -->
            <div class="nymia-earnings-card">
                <div class="nymia-earnings-card-header">
                    <h2><?php esc_html_e('Recent Transactions', 'nymia'); ?></h2>
                    <button type="button" class="nymia-btn-outline-small" id="nymia-view-all-transactions" data-transactions-nonce="<?php echo esc_attr(wp_create_nonce('nymia_creator_transactions')); ?>">
                        <?php esc_html_e('View All', 'nymia'); ?>
                    </button>
                </div>
                <div class="nymia-transactions-table">
                    <table>
                        <thead>
                            <tr>
                                <th><?php esc_html_e('Date', 'nymia'); ?></th>
                                <th><?php esc_html_e('Description', 'nymia'); ?></th>
                                <th><?php esc_html_e('Type', 'nymia'); ?></th>
                                <th><?php esc_html_e('Status', 'nymia'); ?></th>
                                <th class="text-right"><?php esc_html_e('Amount', 'nymia'); ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($transactions)) : ?>
                                <?php foreach ($transactions as $transaction) : ?>
                                    <tr>
                                        <td>
                                            <span class="nymia-date" title="<?php echo esc_attr($transaction['datetime']); ?>">
                                                <?php echo esc_html($transaction['date_display']); ?>
                                            </span>
                                        </td>
                                        <td><?php echo esc_html($transaction['description']); ?></td>
                                        <td>
                                            <span class="nymia-badge <?php echo esc_attr($transaction['type_slug']); ?>">
                                                <?php echo esc_html($transaction['type_label']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <span class="nymia-status <?php echo esc_attr($transaction['status_slug']); ?>">
                                                <?php echo esc_html($transaction['status_label']); ?>
                                            </span>
                                        </td>
                                        <td class="text-right amount-<?php echo esc_attr($transaction['amount_sign']); ?>">
                                            <?php echo $transaction['amount_sign'] === 'positive' ? '+' : '-'; ?>
                                            <?php echo esc_html($transaction['amount_display']); ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else : ?>
                                <tr>
                                    <td colspan="5">
                                        <div class="nymia-empty-state">
                                            <p><?php esc_html_e('No transactions found yet. Complete a sale to see it here.', 'nymia'); ?></p>
                                        </div>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Payout Methods -->
            <div class="nymia-earnings-card">
                <div class="nymia-earnings-card-header">
                    <h2><?php esc_html_e('Payout Methods', 'nymia'); ?></h2>
                </div>
                <div class="nymia-payout-methods">
                    <?php
                    $stripe_email_display = !empty($stripe_profile['email']) ? $stripe_profile['email'] : __('Not set', 'nymia');
                    $stripe_account_display = !empty($stripe_profile['account_id']) ? $stripe_profile['account_id'] : __('Not set', 'nymia');
                    ?>
                    <div class="nymia-payout-method <?php echo $stripe_profile['status'] === 'connected' ? 'active' : ''; ?>">
                        <div class="nymia-payout-method-icon">
                            <svg viewBox="0 0 32 32" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M5 16c0-6.075 4.925-11 11-11s11 4.925 11 11-4.925 11-11 11" stroke="currentColor"></path>
                                <path d="M13 20.5c.7.9 1.8 1.5 3 1.5 2.2 0 4-1.8 4-4s-1.8-4-4-4c-1.2 0-2.3.6-3 1.5" stroke="currentColor"></path>
                                <path d="M13 12.5v7m0-3.5h2.5" stroke="currentColor"></path>
                            </svg>
                        </div>
                        <div class="nymia-payout-method-content">
                            <div class="nymia-stripe-method-head">
                                <h4>Stripe</h4>
                                <span id="nymia-stripe-status-pill" class="nymia-stripe-status-pill <?php echo esc_attr($stripe_status_class); ?>" data-status="<?php echo esc_attr($stripe_profile['status']); ?>">
                                    <?php echo esc_html($stripe_profile['status_label']); ?>
                                </span>
                            </div>
                            <p class="nymia-stripe-status-text" id="nymia-stripe-status-description"><?php echo esc_html($stripe_profile['status_description']); ?></p>
                            <ul class="nymia-stripe-details">
                                <li>
                                    <span><?php esc_html_e('Stripe Email', 'nymia'); ?></span>
                                    <strong id="nymia-stripe-email-display"><?php echo esc_html($stripe_email_display); ?></strong>
                                </li>
                                <li>
                                    <span><?php esc_html_e('Account ID', 'nymia'); ?></span>
                                    <strong id="nymia-stripe-account-display"><?php echo esc_html($stripe_account_display); ?></strong>
                                </li>
                            </ul>
                            <p class="nymia-stripe-updated">
                                <span><?php esc_html_e('Last updated', 'nymia'); ?>:</span>
                                <strong id="nymia-stripe-last-updated"><?php echo esc_html($stripe_last_updated); ?></strong>
                            </p>
                        </div>
                        <button type="button" class="nymia-payout-method-action" aria-label="<?php esc_attr_e('Manage Stripe payout method', 'nymia'); ?>">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <circle cx="12" cy="12" r="1"></circle>
                                <circle cx="12" cy="5" r="1"></circle>
                                <circle cx="12" cy="19" r="1"></circle>
                            </svg>
                        </button>
                    </div>
                </div>

                <div class="nymia-stripe-payout-panel">
                    <div class="nymia-stripe-panel-head">
                        <div>
                            <h3><?php esc_html_e('Update Stripe payout profile', 'nymia'); ?></h3>
                            <p class="nymia-stripe-helper">
                                <?php esc_html_e('Provide the email attached to your Stripe account and (optionally) your Stripe Connect account ID so the admin can release payouts.', 'nymia'); ?>
                            </p>
                        </div>
                        <div class="nymia-stripe-panel-meta">
                            <span><?php esc_html_e('Only administrators can initiate transfers.', 'nymia'); ?></span>
                        </div>
                    </div>
                    <form id="nymia-stripe-payout-form" class="nymia-stripe-form" data-ajax-url="<?php echo esc_url($stripe_ajax_url); ?>">
                        <input type="hidden" name="nonce" value="<?php echo esc_attr($stripe_nonce); ?>">
                        <div class="nymia-stripe-form-grid">
                            <div class="nymia-form-group">
                                <label for="nymia-stripe-email"><?php esc_html_e('Stripe Account Email', 'nymia'); ?></label>
                                <input type="email" id="nymia-stripe-email" name="stripe_email" placeholder="<?php esc_attr_e('you@example.com', 'nymia'); ?>" value="<?php echo esc_attr($stripe_profile['email']); ?>">
                            </div>
                            <div class="nymia-form-group">
                                <label for="nymia-stripe-account-id"><?php esc_html_e('Stripe Account ID (acct_)', 'nymia'); ?></label>
                                <input type="text" id="nymia-stripe-account-id" name="stripe_account_id" placeholder="acct_123ABC456" value="<?php echo esc_attr($stripe_profile['account_id']); ?>">
                            </div>
                        </div>
                        <div class="nymia-stripe-actions">
                            <button type="submit" class="nymia-btn-gradient">
                                <?php esc_html_e('Save Stripe Details', 'nymia'); ?>
                            </button>
                            <div id="nymia-stripe-payout-message" class="nymia-stripe-message" role="status" aria-live="polite"></div>
                        </div>
                        <p class="nymia-stripe-note">
                            <?php esc_html_e('Stripe Connect account IDs always start with acct_. If you do not have one yet, create a free Stripe account and share the email so the admin team can invite you.', 'nymia'); ?>
                        </p>
                    </form>
                    <div class="nymia-payout-balance">
                        <div>
                            <span><?php esc_html_e('Available to request', 'nymia'); ?></span>
                            <strong id="nymia-balance-available" data-amount="<?php echo esc_attr($creator_summary['available']); ?>"><?php echo esc_html($available); ?></strong>
                        </div>
                        <div>
                            <span><?php esc_html_e('Pending approval', 'nymia'); ?></span>
                            <strong id="nymia-balance-pending" data-amount="<?php echo esc_attr($creator_summary['pending_requests']); ?>"><?php echo esc_html($pending_requests_display); ?></strong>
                        </div>
                        <div>
                            <span><?php esc_html_e('Paid out to date', 'nymia'); ?></span>
                            <strong id="nymia-balance-paid" data-amount="<?php echo esc_attr($creator_summary['paid_total']); ?>"><?php echo esc_html($paid_total_display); ?></strong>
                        </div>
                    </div>
                </div>

                <div class="nymia-payout-history-card">
                    <div class="nymia-payout-history-head">
                        <div>
                            <h3><?php esc_html_e('Recent payout requests', 'nymia'); ?></h3>
                            <p><?php esc_html_e('Track submitted, approved, or rejected payouts.', 'nymia'); ?></p>
                        </div>
                        <button type="button" class="nymia-btn-outline-small" id="nymia-refresh-payouts">
                            <?php esc_html_e('Refresh', 'nymia'); ?>
                        </button>
                    </div>
                    <div class="nymia-payout-history" id="nymia-payout-history">
                        <?php if (!empty($payout_history)) : ?>
                            <?php foreach ($payout_history as $entry) :
                                $history_amount = nymia_format_currency_for_display($entry['amount'], $entry['currency']);
                                $status_class = 'is-info';
                                if ($entry['status'] === 'publish') {
                                    $status_class = 'is-success';
                                } elseif ($entry['status'] === 'draft') {
                                    $status_class = 'is-warning';
                                }
                            ?>
                                <div class="nymia-payout-history-item" data-request-id="<?php echo esc_attr($entry['id']); ?>">
                                    <div>
                                        <strong><?php echo esc_html($history_amount); ?></strong>
                                        <p><?php echo esc_html($entry['submitted']); ?></p>
                                    </div>
                                    <div class="nymia-payout-history-meta">
                                        <span class="nymia-status-pill <?php echo esc_attr($status_class); ?>"><?php echo esc_html($entry['status_label']); ?></span>
                                        <?php if (!empty($entry['note'])) : ?>
                                            <p><?php echo esc_html($entry['note']); ?></p>
                                        <?php endif; ?>
                                        <?php if (!empty($entry['transfer'])) : ?>
                                            <code><?php echo esc_html($entry['transfer']); ?></code>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php else : ?>
                            <div class="nymia-empty-state" id="nymia-payout-history-empty">
                                <p><?php esc_html_e('No payout requests yet. Submit your first request to see it here.', 'nymia'); ?></p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="nymia-transactions-modal" id="nymia-transactions-modal" aria-hidden="true" role="dialog">
    <div class="nymia-transactions-modal-overlay" data-transactions-dismiss></div>
    <div class="nymia-transactions-modal-card" role="document">
        <div class="nymia-transactions-modal-head">
            <div>
                <h2><?php esc_html_e('All Transactions', 'nymia'); ?></h2>
                <p><?php esc_html_e('Review your full transaction history without leaving the dashboard.', 'nymia'); ?></p>
            </div>
            <button type="button" class="nymia-transactions-modal-close" data-transactions-dismiss aria-label="<?php esc_attr_e('Close transactions modal', 'nymia'); ?>">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <line x1="18" y1="6" x2="6" y2="18"></line>
                    <line x1="6" y1="6" x2="18" y2="18"></line>
                </svg>
            </button>
        </div>
        <div class="nymia-transactions-modal-body" id="nymia-transactions-modal-body">
            <div class="nymia-transactions-modal-loading" id="nymia-transactions-loading">
                <span class="nymia-spinner"></span>
                <p><?php esc_html_e('Fetching your transactions…', 'nymia'); ?></p>
            </div>
        </div>
    </div>
</div>

<div class="nymia-payout-modal" id="nymia-payout-modal" aria-hidden="true" role="dialog">
    <div class="nymia-payout-modal-overlay" data-payout-dismiss></div>
    <div class="nymia-payout-modal-card" role="document">
        <div class="nymia-payout-modal-head">
            <h3><?php esc_html_e('Request Payout', 'nymia'); ?></h3>
            <button type="button" class="nymia-payout-modal-close" data-payout-dismiss aria-label="<?php esc_attr_e('Close payout modal', 'nymia'); ?>">×</button>
        </div>
        <form id="nymia-payout-form" class="nymia-payout-form">
            <div class="nymia-form-group">
                <label for="nymia-payout-amount"><?php esc_html_e('Amount', 'nymia'); ?></label>
                <input type="number" step="0.01" min="0" id="nymia-payout-amount" name="amount" required placeholder="<?php esc_attr_e('Enter amount', 'nymia'); ?>">
            </div>
            <div class="nymia-form-group">
                <label for="nymia-payout-note"><?php esc_html_e('Note to admin', 'nymia'); ?> <span style="opacity:0.6;"><?php esc_html_e('(Optional)', 'nymia'); ?></span></label>
                <textarea id="nymia-payout-note" name="note" rows=    "3" placeholder="<?php esc_attr_e('Add context or instructions...', 'nymia'); ?>"></textarea>
            </div>
            <div class="nymia-payout-modal-actions">
                <button type="submit" class="nymia-btn-gradient"><?php esc_html_e('Submit Request', 'nymia'); ?></button>
                <button type="button" class="nymia-btn-outline-small" data-payout-dismiss><?php esc_html_e('Cancel', 'nymia'); ?></button>
            </div>
            <p class="nymia-payout-modal-hint"><?php esc_html_e('Requests are reviewed by the admin team. Funds are transferred to your connected Stripe account once approved.', 'nymia'); ?></p>
            <div class="nymia-payout-message" id="nymia-payout-message" role="status" aria-live="polite"></div>
        </form>
    </div>
</div>

<!-- Simple Chart using Chart.js -->
<script>
window.nymiaPayoutConfig = <?php echo wp_json_encode($payout_config); ?>;
</script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script>
const nymiaEarningsChartConfig = <?php echo wp_json_encode($chart_payload); ?>;
</script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    let earningsChartInstance = null;
    const chartConfig = typeof nymiaEarningsChartConfig !== 'undefined' ? nymiaEarningsChartConfig : null;
    // Earnings Chart
    const ctx = document.getElementById('earningsChart');
    if (ctx && chartConfig) {
        const formatCurrency = (value) => {
            const symbol = chartConfig.currencySymbol || '$';
            return `${symbol}${Number(value).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;
        };

        earningsChartInstance = new Chart(ctx, {
            type: 'line',
            data: {
                labels: chartConfig.labels || [],
                datasets: [{
                    label: '<?php echo esc_js(__('Earnings', 'nymia')); ?>',
                    data: chartConfig.amounts || [],
                    borderColor: '#C7541A',
                    backgroundColor: 'rgba(199, 84, 26, 0.12)',
                    tension: 0.4,
                    fill: true,
                    borderWidth: 2,
                    pointRadius: 4,
                    pointBackgroundColor: '#C7541A',
                    pointBorderColor: '#fff',
                    pointBorderWidth: 2
                }]
            },
            options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: false
                },
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            return formatCurrency(context.parsed.y || 0);
                        }
                    }
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    grid: {
                        color: 'rgba(255, 255, 255, 0.05)'
                    },
                    ticks: {
                        color: '#999',
                        callback: function(value) {
                            return formatCurrency(value);
                        }
                    }
                },
                x: {
                    grid: {
                        display: false
                    },
                    ticks: {
                        color: '#999'
                    }
                }
            }
        }
        });

        const periodSelect = document.querySelector('.nymia-period-select');
        if (periodSelect) {
            periodSelect.addEventListener('change', function() {
                const period = parseInt(this.value, 10) || chartConfig.defaultPeriod || 30;
                const formData = new FormData();
                formData.append('action', 'nymia_get_creator_earnings_chart');
                formData.append('nonce', chartConfig.nonce);
                formData.append('period', period);

                fetch(chartConfig.ajaxUrl, {
                    method: 'POST',
                    body: formData,
                    credentials: 'same-origin'
                })
                .then(response => response.json())
                .then(data => {
                    if (data && data.success && data.data) {
                        const payload = data.data;
                        earningsChartInstance.data.labels = payload.labels || [];
                        earningsChartInstance.data.datasets[0].data = payload.amounts || [];
                        if (payload.currency && payload.currency !== chartConfig.currency) {
                            chartConfig.currency = payload.currency;
                        }
                        if (payload.currencySymbol) {
                            chartConfig.currencySymbol = payload.currencySymbol;
                        }
                        earningsChartInstance.update();
                    }
                })
                .catch(() => {
                    console.warn('Unable to fetch earnings data.');
                });
            });
        }
    }

    const payoutConfig = typeof window.nymiaPayoutConfig !== 'undefined' ? window.nymiaPayoutConfig : null;
    const requestPayoutBtn = document.getElementById('requestPayout');
    const payoutModal = document.getElementById('nymia-payout-modal');
    const payoutForm = document.getElementById('nymia-payout-form');
    const payoutAmountInput = document.getElementById('nymia-payout-amount');
    const payoutNoteInput = document.getElementById('nymia-payout-note');
    const payoutMessageEl = document.getElementById('nymia-payout-message');
    const payoutHistoryEl = document.getElementById('nymia-payout-history');
    let payoutHistoryEmpty = document.getElementById('nymia-payout-history-empty');
    const payoutAvailableEl = document.getElementById('nymia-balance-available');
    const payoutPendingEl = document.getElementById('nymia-balance-pending');
    const payoutPaidEl = document.getElementById('nymia-balance-paid');
    const totalEarningsEl = document.getElementById('nymia-total-earnings');
    const pendingWindowEl = document.getElementById('nymia-pending-window');
    const availableEarningsEl = document.getElementById('nymia-available-earnings');
    const refreshPayoutBtn = document.getElementById('nymia-refresh-payouts');

    const payoutFormatter = (value) => {
        const amount = Number(value || 0);
        try {
            return new Intl.NumberFormat(undefined, {
                style: 'currency',
                currency: (payoutConfig && payoutConfig.currency) || 'USD',
                minimumFractionDigits: 2,
                maximumFractionDigits: 2,
            }).format(amount);
        } catch (err) {
            return ((payoutConfig && payoutConfig.currency) || '$') + amount.toFixed(2);
        }
    };

    function updateAmountElement(element, value) {
        if (!element) {
            return;
        }
        element.dataset.amount = value;
        element.textContent = payoutFormatter(value);
    }

    function updatePayoutSummary(summary) {
        if (!summary) {
            return;
        }
        if (payoutConfig) {
            payoutConfig.summary = summary;
        }
        updateAmountElement(totalEarningsEl, summary.total_share);
        updateAmountElement(pendingWindowEl, summary.pending_window);
        updateAmountElement(availableEarningsEl, summary.available);
        updateAmountElement(payoutAvailableEl, summary.available);
        updateAmountElement(payoutPendingEl, summary.pending_requests);
        updateAmountElement(payoutPaidEl, summary.paid_total);
    }

    function renderPayoutHistory(items) {
        if (!payoutHistoryEl) {
            return;
        }
        payoutHistoryEl.innerHTML = '';
        if (!items || !items.length) {
            if (payoutHistoryEmpty) {
                payoutHistoryEmpty.style.display = 'block';
            } else {
                const empty = document.createElement('div');
                empty.className = 'nymia-empty-state';
                empty.id = 'nymia-payout-history-empty';
                empty.innerHTML = '<p><?php echo esc_js(__('No payout requests yet. Submit your first request to see it here.', 'nymia')); ?></p>';
                payoutHistoryEl.appendChild(empty);
                payoutHistoryEmpty = empty;
            }
            return;
        }
        if (payoutHistoryEmpty) {
            payoutHistoryEmpty.style.display = 'none';
        }
        items.forEach((entry) => {
            const statusClass = entry.status === 'publish' ? 'is-success' : (entry.status === 'draft' ? 'is-warning' : 'is-info');
            const item = document.createElement('div');
            item.className = 'nymia-payout-history-item';
            item.dataset.requestId = entry.id;
            item.innerHTML = `
                <div>
                    <strong>${payoutFormatter(entry.amount)}</strong>
                    <p>${entry.submitted || ''}</p>
                </div>
                <div class="nymia-payout-history-meta">
                    <span class="nymia-status-pill ${statusClass}">${entry.status_label || ''}</span>
                    ${entry.note ? `<p>${entry.note}</p>` : ''}
                    ${entry.transfer ? `<code>${entry.transfer}</code>` : ''}
                </div>
            `;
            payoutHistoryEl.appendChild(item);
        });
    }

    function openPayoutModal() {
        if (!payoutModal) {
            return;
        }
        payoutModal.setAttribute('aria-hidden', 'false');
        payoutModal.classList.add('is-visible');
        if (payoutAmountInput && payoutAvailableEl) {
            const available = parseFloat(payoutAvailableEl.dataset.amount || '0');
            payoutAmountInput.value = available > 0 ? available.toFixed(2) : '';
        }
        if (payoutMessageEl) {
            payoutMessageEl.textContent = '';
            payoutMessageEl.classList.remove('is-error', 'is-success');
        }
    }

    function closePayoutModal() {
        if (!payoutModal) {
            return;
        }
        payoutModal.setAttribute('aria-hidden', 'true');
        payoutModal.classList.remove('is-visible');
    }

    if (requestPayoutBtn && payoutConfig) {
        requestPayoutBtn.addEventListener('click', function() {
            if (!payoutConfig) {
                alert('<?php echo esc_js(__('Payout configuration missing. Please contact support.', 'nymia')); ?>');
                return;
            }
            openPayoutModal();
        });
    }

    document.querySelectorAll('[data-payout-dismiss]').forEach((trigger) => {
        trigger.addEventListener('click', closePayoutModal);
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            closePayoutModal();
        }
    });

    async function submitPayoutRequest(formData) {
        const response = await fetch(payoutConfig.ajaxUrl, {
            method: 'POST',
            body: formData,
            credentials: 'same-origin'
        });
        const data = await response.json();
        if (!data || !data.success) {
            const message = data && data.data && data.data.message ? data.data.message : '<?php echo esc_js(__('Unable to submit payout request.', 'nymia')); ?>';
            throw new Error(message);
        }
        return data.data;
    }

    if (payoutForm && payoutConfig) {
        payoutForm.addEventListener('submit', function(event) {
            event.preventDefault();
            if (!payoutAmountInput) {
                return;
            }
            const amountValue = parseFloat(payoutAmountInput.value || '0');
            if (Number.isNaN(amountValue) || amountValue <= 0) {
                if (payoutMessageEl) {
                    payoutMessageEl.textContent = '<?php echo esc_js(__('Enter a valid payout amount.', 'nymia')); ?>';
                    payoutMessageEl.classList.add('is-error');
                }
                return;
            }
            const submitBtn = payoutForm.querySelector('button[type="submit"]');
            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.dataset.originalText = submitBtn.textContent;
                submitBtn.textContent = '<?php echo esc_js(__('Submitting…', 'nymia')); ?>';
            }
            if (payoutMessageEl) {
                payoutMessageEl.textContent = '';
                payoutMessageEl.classList.remove('is-error', 'is-success');
            }
            const formData = new FormData();
            formData.append('action', 'nymia_request_payout');
            formData.append('nonce', payoutConfig.nonce);
            formData.append('amount', amountValue);
            formData.append('note', payoutNoteInput ? payoutNoteInput.value : '');

            submitPayoutRequest(formData)
                .then((payload) => {
                    updatePayoutSummary(payload.summary);
                    renderPayoutHistory(payload.history);
                    if (payoutMessageEl) {
                        payoutMessageEl.textContent = '<?php echo esc_js(__('Payout request submitted.', 'nymia')); ?>';
                        payoutMessageEl.classList.add('is-success');
                    }
                    payoutForm.reset();
                    setTimeout(closePayoutModal, 800);
                })
                .catch((error) => {
                    if (payoutMessageEl) {
                        payoutMessageEl.textContent = error.message || '<?php echo esc_js(__('Unable to submit payout request.', 'nymia')); ?>';
                        payoutMessageEl.classList.add('is-error');
                    }
                })
                .finally(() => {
                    if (submitBtn) {
                        submitBtn.disabled = false;
                        submitBtn.textContent = submitBtn.dataset.originalText || '<?php echo esc_js(__('Submit Request', 'nymia')); ?>';
                    }
                });
        });
    }

    function refreshPayoutHistory() {
        if (!payoutConfig) {
            return;
        }
        const button = refreshPayoutBtn;
        if (button) {
            button.disabled = true;
        }
        const formData = new FormData();
        formData.append('action', 'nymia_get_payout_history');
        formData.append('nonce', payoutConfig.nonce);
        fetch(payoutConfig.ajaxUrl, {
            method: 'POST',
            body: formData,
            credentials: 'same-origin'
        })
            .then((res) => res.json())
            .then((data) => {
                if (!data || !data.success) {
                    throw new Error((data && data.data && data.data.message) || '<?php echo esc_js(__('Unable to refresh payouts.', 'nymia')); ?>');
                }
                updatePayoutSummary(data.data.summary);
                renderPayoutHistory(data.data.history);
            })
            .catch(() => {})
            .finally(() => {
                if (button) {
                    button.disabled = false;
                }
            });
    }

    if (refreshPayoutBtn && payoutConfig) {
        refreshPayoutBtn.addEventListener('click', refreshPayoutHistory);
    }

    // Add Payout Method Button
    const addPayoutBtn = document.getElementById('addPayoutMethod');
    if (addPayoutBtn) {
        addPayoutBtn.addEventListener('click', function() {
            alert('Add payout method functionality!\n\nThis would open a form to add a new bank account or payment method.');
        });
    }

    const viewAllBtn = document.getElementById('nymia-view-all-transactions');
    const transactionsModal = document.getElementById('nymia-transactions-modal');
    const transactionsBody = document.getElementById('nymia-transactions-modal-body');
    const transactionsLoading = document.getElementById('nymia-transactions-loading');

    function closeTransactionsModal() {
        if (transactionsModal) {
            transactionsModal.setAttribute('aria-hidden', 'true');
            transactionsModal.classList.remove('is-visible');
        }
    }

    function renderTransactionsTable(transactions) {
        if (!transactionsBody) {
            return;
        }

        if (!transactions || !transactions.length) {
            transactionsBody.innerHTML = `
                <div class="nymia-empty-state">
                    <p><?php echo esc_js(__('No transactions found yet. Complete a sale to see it here.', 'nymia')); ?></p>
                </div>
            `;
            return;
        }

        const rows = transactions.map(item => {
            const amountSign = item.amount_sign === 'positive' ? 'positive' : 'negative';
            const amountPrefix = amountSign === 'positive' ? '+' : '-';
            const typeClass = item.type_slug ? ` ${item.type_slug}` : '';
            const statusClass = item.status_slug ? ` ${item.status_slug}` : '';
            const dateTitle = item.datetime ? ` title="${item.datetime.replace(/"/g, '&quot;')}"` : '';
            return `
                <tr>
                    <td${dateTitle}><span class="nymia-date">${item.date_display}</span></td>
                    <td>${item.description}</td>
                    <td><span class="nymia-badge${typeClass}">${item.type_label}</span></td>
                    <td><span class="nymia-status${statusClass}">${item.status_label}</span></td>
                    <td class="text-right amount-${amountSign}">${amountPrefix}${item.amount_display}</td>
                </tr>
            `;
        }).join('');

        transactionsBody.innerHTML = `
            <div class="nymia-transactions-modal-table">
                <table>
                    <thead>
                        <tr>
                            <th><?php echo esc_js(__('Date', 'nymia')); ?></th>
                            <th><?php echo esc_js(__('Description', 'nymia')); ?></th>
                            <th><?php echo esc_js(__('Type', 'nymia')); ?></th>
                            <th><?php echo esc_js(__('Status', 'nymia')); ?></th>
                            <th class="text-right"><?php echo esc_js(__('Amount', 'nymia')); ?></th>
                        </tr>
                    </thead>
                    <tbody>${rows}</tbody>
                </table>
            </div>
        `;
    }

    if (viewAllBtn && transactionsModal && transactionsBody && transactionsLoading) {
        viewAllBtn.addEventListener('click', function() {
            const nonce = this.getAttribute('data-transactions-nonce') || '';

            transactionsModal.setAttribute('aria-hidden', 'false');
            transactionsModal.classList.add('is-visible');
            transactionsBody.innerHTML = '';
            transactionsLoading.style.display = 'flex';

            const formData = new FormData();
            formData.append('action', 'nymia_get_creator_transactions');
            formData.append('nonce', nonce);
            formData.append('limit', 100);

            fetch(earningsChartConfig.ajaxUrl, {
                method: 'POST',
                body: formData,
                credentials: 'same-origin'
            })
            .then(response => response.json())
            .then(data => {
                transactionsLoading.style.display = 'none';
                if (data && data.success && data.data && Array.isArray(data.data.transactions)) {
                    renderTransactionsTable(data.data.transactions);
                } else {
                    transactionsBody.innerHTML = `
                        <div class="nymia-empty-state">
                            <p><?php echo esc_js(__('Unable to load transactions right now. Please try again later.', 'nymia')); ?></p>
                        </div>
                    `;
                }
            })
            .catch(() => {
                transactionsLoading.style.display = 'none';
                transactionsBody.innerHTML = `
                    <div class="nymia-empty-state">
                        <p><?php echo esc_js(__('Unable to load transactions right now. Please try again later.', 'nymia')); ?></p>
                    </div>
                `;
            });
        });

        transactionsModal.addEventListener('click', function(event) {
            if (event.target && event.target.hasAttribute('data-transactions-dismiss')) {
                closeTransactionsModal();
            }
        });

        document.addEventListener('keydown', function(event) {
            if (event.key === 'Escape') {
                closeTransactionsModal();
            }
        });
    }

    const stripeForm = document.getElementById('nymia-stripe-payout-form');
    if (stripeForm) {
        const stripeMessage = document.getElementById('nymia-stripe-payout-message');
        const stripeStatusPill = document.getElementById('nymia-stripe-status-pill');
        const stripeStatusDescription = document.getElementById('nymia-stripe-status-description');
        const stripeEmailDisplay = document.getElementById('nymia-stripe-email-display');
        const stripeAccountDisplay = document.getElementById('nymia-stripe-account-display');
        const stripeUpdatedDisplay = document.getElementById('nymia-stripe-last-updated');
        const notSetText = '<?php echo esc_js(__('Not set', 'nymia')); ?>';
        const notUpdatedText = '<?php echo esc_js(__('Not updated yet', 'nymia')); ?>';
        const fallbackAjaxUrl = '<?php echo esc_url($stripe_ajax_url); ?>';

        const removeStatusClasses = (element) => {
            if (!element) {
                return;
            }
            element.classList.remove('is-connected', 'is-pending', 'is-not-connected', 'is-disabled');
        };

        const formatTimestamp = (timestamp) => {
            if (!timestamp) {
                return '';
            }
            const date = new Date(Number(timestamp) * 1000);
            if (Number.isNaN(date.getTime())) {
                return '';
            }
            return date.toLocaleString();
        };

        stripeForm.addEventListener('submit', function(event) {
            event.preventDefault();

            if (typeof stripeForm.reportValidity === 'function' && !stripeForm.reportValidity()) {
                return;
            }

            const ajaxUrl = stripeForm.dataset.ajaxUrl || fallbackAjaxUrl;
            const formData = new FormData(stripeForm);
            formData.append('action', 'nymia_save_stripe_payout_method');

            const submitBtn = stripeForm.querySelector('button[type="submit"]');
            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.dataset.originalText = submitBtn.dataset.originalText || submitBtn.textContent;
                submitBtn.textContent = '<?php echo esc_js(__('Saving…', 'nymia')); ?>';
            }

            if (stripeMessage) {
                stripeMessage.textContent = '';
                stripeMessage.classList.remove('is-error', 'is-success');
            }

            fetch(ajaxUrl, {
                method: 'POST',
                body: formData,
                credentials: 'same-origin'
            })
            .then(response => response.json())
            .then(data => {
                if (!data || !data.success) {
                    const errorMessage = (data && data.data && data.data.message) || (data && data.message) || '';
                    throw new Error(errorMessage);
                }

                if (stripeMessage) {
                    const successMessage = (data.data && data.data.message) ? data.data.message : '<?php echo esc_js(__('Stripe payout details saved.', 'nymia')); ?>';
                    stripeMessage.textContent = successMessage;
                    stripeMessage.classList.add('is-success');
                }

                if (!data.data || !data.data.profile) {
                    return;
                }

                const profile = data.data.profile;
                const statusKey = (profile.status || 'not_connected').replace(/_/g, '-');

                if (stripeStatusPill) {
                    removeStatusClasses(stripeStatusPill);
                    stripeStatusPill.classList.add('is-' + statusKey);
                    stripeStatusPill.dataset.status = profile.status || 'not_connected';
                    stripeStatusPill.textContent = profile.status_label || '<?php echo esc_js(__('Not Connected', 'nymia')); ?>';
                }

                if (stripeStatusDescription && profile.status_description) {
                    stripeStatusDescription.textContent = profile.status_description;
                }

                if (stripeEmailDisplay) {
                    stripeEmailDisplay.textContent = profile.email || notSetText;
                }

                if (stripeAccountDisplay) {
                    stripeAccountDisplay.textContent = profile.account_id || notSetText;
                }

                if (stripeUpdatedDisplay) {
                    const formatted = profile.last_updated ? formatTimestamp(profile.last_updated) : '';
                    stripeUpdatedDisplay.textContent = formatted || notUpdatedText;
                }
            })
            .catch(error => {
                if (!stripeMessage) {
                    return;
                }
                stripeMessage.textContent = (error && error.message) ? error.message : '<?php echo esc_js(__('Unable to save Stripe details right now. Please try again later.', 'nymia')); ?>';
                stripeMessage.classList.remove('is-success');
                stripeMessage.classList.add('is-error');
            })
            .finally(() => {
                if (submitBtn) {
                    submitBtn.disabled = false;
                    submitBtn.textContent = submitBtn.dataset.originalText || '<?php echo esc_js(__('Save Stripe Details', 'nymia')); ?>';
                }
            });
        });
    }
});
</script>

<?php get_footer(); ?>

